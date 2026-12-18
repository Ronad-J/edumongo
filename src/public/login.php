<?php
declare(strict_types=1);

// Chargement de la base MongoDB, de l'authentification et de la protection CSRF
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/csrf.php';

startSecureSession();

/**
 * Détermine la page d'accueil selon le rôle utilisateur.
 * Les étudiants vont sur leur portail dédié ; l'encadrement va sur le tableau de bord.
 */
function redirectAfterLogin(string $role): never
{
    $normalizedRole = strtolower(trim($role));
    $target = $normalizedRole === 'student'
        ? '/student_portal.php'
        : '/index.php';

    header('Location: ' . $target);
    exit;
}

// Si l'utilisateur est déjà connecté, on évite d'afficher le formulaire de login
if (!empty($_SESSION['user']) && is_array($_SESSION['user'])) {
    redirectAfterLogin((string)($_SESSION['user']['role'] ?? 'student'));
}

$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 1. Vérification du jeton CSRF avant tout traitement
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $error = 'Jeton CSRF invalide ou expiré.';
    } else {
        // 2. Normalisation et validation minimale des identifiants
        $email = strtolower(trim((string)($_POST['email'] ?? '')));
        $password = (string)($_POST['password'] ?? '');

        if ($email === '' || $password === '') {
            $error = 'Veuillez renseigner votre e-mail et votre mot de passe.';
        } else {
            // 3. Recherche de l'utilisateur et vérification du hash du mot de passe
            $db = getMongoDatabase();
            $user = $db->users->findOne(['email' => $email]);

            if ($user !== null && password_verify($password, (string)($user['password_hash'] ?? ''))) {
                // Régénération de l'ID de session pour prévenir la fixation de session
                session_regenerate_id(true);

                $role = strtolower(trim((string)($user['role'] ?? 'student')));
                if ($role === '') {
                    $role = 'student';
                }

                // Stockage des informations minimales nécessaires en session
                $_SESSION['user'] = [
                    'id'    => (string)$user['_id'],
                    'email' => (string)$user['email'],
                    'name'  => (string)($user['name'] ?? $user['email']),
                    'role'  => $role,
                ];

                // 4. Redirection adaptée au rôle (évite le 403 sur /index.php pour student)
                redirectAfterLogin($role);
            }

            // Message générique pour ne pas révéler si l'e-mail existe en base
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
      <!-- Comptes de démo : <code>admin@edumongo.local</code> / <code>Admin123!</code> -->
    </div>
  </div>
</main>
</body>
</html>
