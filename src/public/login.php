<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/csrf.php';

startSecureSession();

if (!empty($_SESSION['user'])) {
    header('Location: /index.php');
    exit;
}

$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $error = 'Jeton CSRF invalide ou expiré.';
    } else {
        $email = strtolower(trim((string)($_POST['email'] ?? '')));
        $password = (string)($_POST['password'] ?? '');

        if ($email === '' || $password === '') {
            $error = 'Veuillez renseigner votre e-mail et votre mot de passe.';
        } else {
            $db = getMongoDatabase();
            $user = $db->users->findOne(['email' => $email]);

            if ($user !== null && password_verify($password, (string)($user['password_hash'] ?? ''))) {
                session_regenerate_id(true);
                $_SESSION['user'] = [
                    'id' => (string)$user['_id'],
                    'email' => (string)$user['email'],
                    'name' => (string)($user['name'] ?? $user['email']),
                    'role' => (string)($user['role'] ?? 'student'),
                ];
                header('Location: /index.php');
                exit;
            }
            $error = 'Identifiants invalides.';
        }
    }
}

$pageTitle = 'Connexion — EduMongo';
require __DIR__ . '/partials/layout_head.php';
require __DIR__ . '/partials/nav.php';
?>
<main class="container py-4" style="max-width: 440px;">
  <div class="glass-card p-4">
    <h1 class="h4 mb-3">Connexion</h1>

    <?php if ($error !== null): ?>
      <div class="alert alert-danger py-2"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>

    <form method="post" class="vstack gap-3">
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8') ?>">
      <div>
        <label class="form-label" for="email">E-mail</label>
        <input class="form-control" id="email" name="email" type="email" required autofocus>
      </div>
      <div>
        <label class="form-label" for="password">Mot de passe</label>
        <input class="form-control" id="password" name="password" type="password" required>
      </div>
      <button class="btn btn-primary w-100" type="submit">Se connecter</button>
    </form>

    <hr class="border-secondary-subtle my-4">
    <div class="small text-secondary">
      Comptes de démo : <code>admin@edumongo.local</code> / <code>Admin123!</code>
    </div>
  </div>
</main>
</body>
</html>
