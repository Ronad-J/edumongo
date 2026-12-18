<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/csrf.php';

requireRole(['admin', 'trainer']);

$db = getMongoDatabase();
$role = currentUser()['role'] ?? 'trainer';
$message = null;
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $error = 'Jeton CSRF invalide ou expiré.';
    } else {

        $action = (string)($_POST['action'] ?? '');

        if ($action === 'create' && $role === 'admin') {
            $code = strtoupper(trim((string)($_POST['student_code'] ?? '')));
            $name = trim((string)($_POST['name'] ?? ''));
            $email = strtolower(trim((string)($_POST['email'] ?? '')));
            $cohort = trim((string)($_POST['cohort'] ?? 'Promo 2026'));

            if ($code === '' || $name === '' || $email === '') {
                $error = 'Code, nom et e-mail sont obligatoires.';
            } else {
                try {
                    $db->students->insertOne([
                        'student_code' => $code,
                        'name' => $name,
                        'email' => $email,
                        'cohort' => $cohort !== '' ? $cohort : 'Promo 2026',
                        'status' => 'active',
                        'created_at' => new MongoDB\BSON\UTCDateTime(),
                    ]);
                    $message = 'Étudiant ajouté.';
                } catch (Throwable $e) {
                    $error = 'Impossible d’ajouter cet étudiant (e-mail ou code déjà utilisé).';
                }
            }
        } elseif ($action === 'delete' && $role === 'admin') {
            $id = (string)($_POST['id'] ?? '');
            try {
                $db->students->deleteOne(['_id' => new MongoDB\BSON\ObjectId($id)]);
                $message = 'Étudiant supprimé.';
            } catch (Throwable $e) {
                $error = 'Suppression impossible.';
            }
        }
    }
}

$q = trim((string)($_GET['q'] ?? ''));
$filter = [];
if ($q !== '') {
    $regex = new MongoDB\BSON\Regex(preg_quote($q, '/'), 'i');
    $filter = ['$or' => [['name' => $regex], ['email' => $regex], ['student_code' => $regex]]];
}

$students = $db->students->find($filter, ['sort' => ['student_code' => 1], 'limit' => 100]);

$pageTitle = 'Étudiants — EduMongo';
require __DIR__ . '/partials/layout_head.php';
require __DIR__ . '/partials/nav.php';
?>
<main class="container pb-5">
  <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <h1 class="h3 mb-0">Étudiants</h1>
    <form class="d-flex gap-2" method="get">
      <input class="form-control form-control-sm" type="search" name="q" value="<?= htmlspecialchars($q, ENT_QUOTES, 'UTF-8') ?>" placeholder="Rechercher...">
      <button class="btn btn-sm btn-outline-light" type="submit">Filtrer</button>
    </form>
  </div>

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
        <input class="form-control form-control-sm" name="student_code" placeholder="STU-9999" required>
      </div>
      <div class="col-md-3">
        <label class="form-label small">Nom complet</label>
        <input class="form-control form-control-sm" name="name" required>
      </div>
      <div class="col-md-3">
        <label class="form-label small">E-mail</label>
        <input class="form-control form-control-sm" type="email" name="email" required>
      </div>
      <div class="col-md-2">
        <label class="form-label small">Promo</label>
        <input class="form-control form-control-sm" name="cohort" value="Promo 2026">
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
          <th>Nom</th>
          <th>E-mail</th>
          <th>Promo</th>
          <th>Statut</th>
          <?php if ($role === 'admin'): ?><th class="text-end">Action</th><?php endif; ?>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($students as $s): ?>
          <tr>
            <td><code><?= htmlspecialchars((string)($s['student_code'] ?? ''), ENT_QUOTES, 'UTF-8') ?></code></td>
            <td><?= htmlspecialchars((string)($s['name'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
            <td><?= htmlspecialchars((string)($s['email'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
            <td><?= htmlspecialchars((string)($s['cohort'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
            <td>
              <?php $st = (string)($s['status'] ?? 'active'); ?>
              <span class="badge <?= $st === 'active' ? 'text-bg-success' : 'text-bg-warning' ?>"><?= htmlspecialchars($st, ENT_QUOTES, 'UTF-8') ?></span>
            </td>
            <?php if ($role === 'admin'): ?>
              <td class="text-end">
                <form method="post" class="d-inline" onsubmit="return confirm('Supprimer cet étudiant ?');">
                  <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8') ?>">
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="id" value="<?= htmlspecialchars((string)$s['_id'], ENT_QUOTES, 'UTF-8') ?>">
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
