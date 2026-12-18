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

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $role === 'admin') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $error = 'Jeton CSRF invalide ou expiré.';
    } else {

        $action = (string)($_POST['action'] ?? '');

        if ($action === 'create') {
            $code = strtoupper(trim((string)($_POST['trainer_code'] ?? '')));
            $name = trim((string)($_POST['name'] ?? ''));
            $email = strtolower(trim((string)($_POST['email'] ?? '')));
            $specialty = trim((string)($_POST['specialty'] ?? 'Développement'));
            $hourlyRate = max(1, (int)($_POST['hourly_rate'] ?? 65));

            if ($code === '' || $name === '' || $email === '') {
                $error = 'Code, nom et e-mail sont obligatoires.';
            } else {
                try {
                    $db->trainers->insertOne([
                        'trainer_code' => $code,
                        'name' => $name,
                        'email' => $email,
                        'specialty' => $specialty,
                        'hourly_rate' => $hourlyRate,
                        'created_at' => new MongoDB\BSON\UTCDateTime(),
                    ]);
                    $message = 'Formateur ajouté.';
                } catch (Throwable $e) {
                    $error = 'Impossible d’ajouter ce formateur (code ou e-mail déjà utilisé).';
                }
            }
        } elseif ($action === 'delete') {
            $id = (string)($_POST['id'] ?? '');
            try {
                $db->trainers->deleteOne(['_id' => new MongoDB\BSON\ObjectId($id)]);
                $message = 'Formateur supprimé.';
            } catch (Throwable $e) {
                $error = 'Suppression impossible.';
            }
        }
    }
}

$trainers = $db->trainers->find([], ['sort' => ['trainer_code' => 1]]);

$pageTitle = 'Formateurs — EduMongo';
require __DIR__ . '/partials/layout_head.php';
require __DIR__ . '/partials/nav.php';
?>
<main class="container pb-5">
  <h1 class="h3 mb-4">Formateurs</h1>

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
        <input class="form-control form-control-sm" name="trainer_code" placeholder="TR-099" required>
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
        <label class="form-label small">Spécialité</label>
        <input class="form-control form-control-sm" name="specialty" value="Développement">
      </div>
      <div class="col-md-1">
        <label class="form-label small">Taux €/h</label>
        <input class="form-control form-control-sm" type="number" name="hourly_rate" value="65" min="1">
      </div>
      <div class="col-md-1">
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
          <th>Spécialité</th>
          <th>Taux</th>
          <?php if ($role === 'admin'): ?><th class="text-end">Action</th><?php endif; ?>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($trainers as $t): ?>
          <tr>
            <td><code><?= htmlspecialchars((string)($t['trainer_code'] ?? ''), ENT_QUOTES, 'UTF-8') ?></code></td>
            <td><?= htmlspecialchars((string)($t['name'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
            <td><?= htmlspecialchars((string)($t['email'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
            <td><?= htmlspecialchars((string)($t['specialty'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
            <td><?= (int)($t['hourly_rate'] ?? 0) ?> €/h</td>
            <?php if ($role === 'admin'): ?>
              <td class="text-end">
                <form method="post" class="d-inline" onsubmit="return confirm('Supprimer ce formateur ?');">
                  <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8') ?>">
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="id" value="<?= htmlspecialchars((string)$t['_id'], ENT_QUOTES, 'UTF-8') ?>">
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
