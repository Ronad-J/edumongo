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

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $role === 'admin') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $error = 'Jeton CSRF invalide ou expiré.';
    } else {

        $action = (string)($_POST['action'] ?? '');

        if ($action === 'create') {
            $code = strtoupper(trim((string)($_POST['code'] ?? '')));
            $title = trim((string)($_POST['title'] ?? ''));
            $domain = trim((string)($_POST['domain'] ?? 'Développement'));
            $level = trim((string)($_POST['level'] ?? 'Initiation'));
            $hours = max(1, (int)($_POST['hours'] ?? 20));

            if ($code === '' || $title === '') {
                $error = 'Code et titre sont obligatoires.';
            } else {
                try {
                    $db->courses->insertOne([
                        'code' => $code,
                        'title' => $title,
                        'domain' => $domain,
                        'level' => $level,
                        'hours' => $hours,
                        'created_at' => new MongoDB\BSON\UTCDateTime(),
                    ]);
                    $message = 'Formation ajoutée.';
                } catch (Throwable $e) {
                    $error = 'Code de formation déjà existant.';
                }
            }
        } elseif ($action === 'delete') {
            $id = (string)($_POST['id'] ?? '');
            try {
                $db->courses->deleteOne(['_id' => new MongoDB\BSON\ObjectId($id)]);
                $message = 'Formation supprimée.';
            } catch (Throwable $e) {
                $error = 'Suppression impossible.';
            }
        }
    }
}

$courses = $db->courses->find([], ['sort' => ['code' => 1]]);

$pageTitle = 'Formations — EduMongo';
require __DIR__ . '/partials/layout_head.php';
require __DIR__ . '/partials/nav.php';
?>
<main class="container pb-5">
  <h1 class="h3 mb-4">Formations</h1>

  <?php if ($message !== null): ?>
    <div class="alert alert-success py-2"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></div>
  <?php endif; ?>
  <?php if ($error !== null): ?>
    <div class="alert alert-danger py-2"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
  <?php endif; ?>

  <?php if ($role === 'admin'): ?>
    <form method="post" class="glass-card p-3 mb-4 row g-2 align-items-end">
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8') ?>">
      <input type="hidden" name="action" value="create">
      <div class="col-md-2">
        <label class="form-label small">Code</label>
        <input class="form-control form-control-sm" name="code" placeholder="CRS-099" required>
      </div>
      <div class="col-md-4">
        <label class="form-label small">Titre</label>
        <input class="form-control form-control-sm" name="title" required>
      </div>
      <div class="col-md-2">
        <label class="form-label small">Domaine</label>
        <input class="form-control form-control-sm" name="domain" value="Développement">
      </div>
      <div class="col-md-2">
        <label class="form-label small">Volume (h)</label>
        <input class="form-control form-control-sm" type="number" name="hours" value="30" min="1">
      </div>
      <div class="col-md-2">
        <button class="btn btn-sm btn-primary w-100" type="submit">Ajouter</button>
      </div>
    </form>
  <?php endif; ?>

  <div class="glass-card p-3 table-responsive">
    <table class="table table-dark table-hover align-middle mb-0">
      <thead>
        <tr>
          <th>Code</th>
          <th>Titre</th>
          <th>Domaine</th>
          <th>Niveau</th>
          <th>Volume</th>
          <?php if ($role === 'admin'): ?><th class="text-end">Action</th><?php endif; ?>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($courses as $c): ?>
          <tr>
            <td><code><?= htmlspecialchars((string)($c['code'] ?? ''), ENT_QUOTES, 'UTF-8') ?></code></td>
            <td><?= htmlspecialchars((string)($c['title'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
            <td><?= htmlspecialchars((string)($c['domain'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
            <td><?= htmlspecialchars((string)($c['level'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
            <td><?= (int)($c['hours'] ?? 0) ?> h</td>
            <?php if ($role === 'admin'): ?>
              <td class="text-end">
                <form method="post" class="d-inline" onsubmit="return confirm('Supprimer cette formation ?');">
                  <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8') ?>">
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="id" value="<?= htmlspecialchars((string)$c['_id'], ENT_QUOTES, 'UTF-8') ?>">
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
