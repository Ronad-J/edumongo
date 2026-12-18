<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/csrf.php';

requireRole(['admin', 'trainer', 'student']);

$db = getMongoDatabase();
$role = currentUser()['role'] ?? 'student';
$message = null;
$error = null;

$studentsList = iterator_to_array($db->students->find([], ['sort' => ['name' => 1]]));
$coursesList = iterator_to_array($db->courses->find([], ['sort' => ['code' => 1]]));

$studentMap = [];
foreach ($studentsList as $s) {
    $studentMap[(string)$s['_id']] = (string)($s['name'] ?? $s['student_code'] ?? '');
}
$courseMap = [];
foreach ($coursesList as $c) {
    $courseMap[(string)$c['_id']] = (string)($c['code'] ?? '') . ' — ' . (string)($c['title'] ?? '');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array($role, ['admin', 'trainer'], true)) {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $error = 'Jeton CSRF invalide ou expiré.';
    } else {

        $action = (string)($_POST['action'] ?? '');

        if ($action === 'create') {
            $studentIdRaw = (string)($_POST['student_id'] ?? '');
            $courseIdRaw = (string)($_POST['course_id'] ?? '');
            $status = (string)($_POST['status'] ?? 'enrolled');
            if (!in_array($status, ['enrolled', 'in_progress', 'completed'], true)) {
                $status = 'enrolled';
            }
            $progress = match ($status) {
                'completed' => 100,
                'in_progress' => max(1, min(99, (int)($_POST['progress'] ?? 25))),
                default => 0,
            };

            try {
                $db->enrollments->insertOne([
                    'student_id' => new MongoDB\BSON\ObjectId($studentIdRaw),
                    'course_id' => new MongoDB\BSON\ObjectId($courseIdRaw),
                    'status' => $status,
                    'progress' => $progress,
                    'enrolled_at' => new MongoDB\BSON\UTCDateTime(),
                ]);
                $message = 'Inscription enregistrée.';
            } catch (Throwable $e) {
                $error = 'Inscription impossible (étudiant déjà inscrit à cette formation).';
            }
        } elseif ($action === 'delete' && $role === 'admin') {
            $id = (string)($_POST['id'] ?? '');
            try {
                $db->enrollments->deleteOne(['_id' => new MongoDB\BSON\ObjectId($id)]);
                $message = 'Inscription supprimée.';
            } catch (Throwable $e) {
                $error = 'Suppression impossible.';
            }
        }
    }
}

$enrollments = $db->enrollments->find([], ['sort' => ['_id' => -1], 'limit' => 200]);

$pageTitle = 'Inscriptions — EduMongo';
require __DIR__ . '/partials/layout_head.php';
require __DIR__ . '/partials/nav.php';
?>
<main class="container pb-5">
  <h1 class="h3 mb-4">Inscriptions</h1>

  <?php if ($message !== null): ?>
    <div class="alert alert-success py-2"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></div>
  <?php endif; ?>
  <?php if ($error !== null): ?>
    <div class="alert alert-danger py-2"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
  <?php endif; ?>

  <?php if (in_array($role, ['admin', 'trainer'], true)): ?>
    <form method="post" class="glass-card p-3 mb-4 row g-2 align-items-end">
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8') ?>">
      <input type="hidden" name="action" value="create">
      <div class="col-md-4">
        <label class="form-label small">Étudiant</label>
        <select class="form-select form-select-sm" name="student_id" required>
          <?php foreach ($studentsList as $s): ?>
            <option value="<?= htmlspecialchars((string)$s['_id'], ENT_QUOTES, 'UTF-8') ?>">
              <?= htmlspecialchars((string)($s['name'] ?? ''), ENT_QUOTES, 'UTF-8') ?> (<?= htmlspecialchars((string)($s['student_code'] ?? ''), ENT_QUOTES, 'UTF-8') ?>)
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-4">
        <label class="form-label small">Formation</label>
        <select class="form-select form-select-sm" name="course_id" required>
          <?php foreach ($coursesList as $c): ?>
            <option value="<?= htmlspecialchars((string)$c['_id'], ENT_QUOTES, 'UTF-8') ?>">
              <?= htmlspecialchars((string)($c['code'] ?? '') . ' — ' . (string)($c['title'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-2">
        <label class="form-label small">Statut</label>
        <select class="form-select form-select-sm" name="status">
          <option value="enrolled">Inscrit</option>
          <option value="in_progress">En cours</option>
          <option value="completed">Terminé</option>
        </select>
      </div>
      <div class="col-md-2">
        <button class="btn btn-sm btn-primary w-100" type="submit">Inscrire</button>
      </div>
    </form>
  <?php endif; ?>

  <div class="glass-card p-3 table-responsive">
    <table class="table table-dark table-hover align-middle mb-0">
      <thead>
        <tr>
          <th>Étudiant</th>
          <th>Formation</th>
          <th>Statut</th>
          <th>Progression</th>
          <?php if ($role === 'admin'): ?><th class="text-end">Action</th><?php endif; ?>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($enrollments as $e): ?>
          <?php
            $sKey = (string)($e['student_id'] ?? '');
            $cKey = (string)($e['course_id'] ?? '');
            $status = (string)($e['status'] ?? 'enrolled');
            $progress = (int)($e['progress'] ?? 0);
          ?>
          <tr>
            <td><?= htmlspecialchars($studentMap[$sKey] ?? $sKey, ENT_QUOTES, 'UTF-8') ?></td>
            <td><?= htmlspecialchars($courseMap[$cKey] ?? $cKey, ENT_QUOTES, 'UTF-8') ?></td>
            <td>
              <span class="badge <?= match ($status) {
                'completed' => 'text-bg-success',
                'in_progress' => 'text-bg-info',
                default => 'text-bg-secondary',
              } ?>"><?= htmlspecialchars($status, ENT_QUOTES, 'UTF-8') ?></span>
            </td>
            <td style="min-width: 140px;">
              <div class="progress" style="height: 8px;">
                <div class="progress-bar" style="width: <?= $progress ?>%;"></div>
              </div>
              <small class="text-secondary"><?= $progress ?> %</small>
            </td>
            <?php if ($role === 'admin'): ?>
              <td class="text-end">
                <form method="post" class="d-inline" onsubmit="return confirm('Supprimer cette inscription ?');">
                  <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8') ?>">
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="id" value="<?= htmlspecialchars((string)$e['_id'], ENT_QUOTES, 'UTF-8') ?>">
                  <button class="btn btn-sm btn-outline-danger" type="submit">Supprimer</button>
                </form>
              </td>
            <?php endif; ?>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</main>
</body>
</html>
