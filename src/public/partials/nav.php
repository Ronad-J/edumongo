<?php
declare(strict_types=1);
$user = currentUser();
$role = $user['role'] ?? '';
$homeUrl = ($role === 'student') ? '/student_portal.php' : '/index.php';
?>
<nav class="navbar navbar-expand-lg border-bottom border-secondary-subtle mb-4">
  <div class="container">
    <a class="navbar-brand fw-semibold" href="<?= htmlspecialchars($homeUrl, ENT_QUOTES, 'UTF-8') ?>">EduMongo</a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav" aria-controls="mainNav" aria-expanded="false" aria-label="Basculer la navigation">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="mainNav">
      <?php if ($user !== null): ?>
        <ul class="navbar-nav me-auto gap-1">
          <?php if (in_array($role, ['admin', 'trainer'], true)): ?>
            <li class="nav-item"><a class="nav-link" href="/index.php">Tableau de bord</a></li>
            <li class="nav-item"><a class="nav-link" href="/students.php">Étudiants</a></li>
            <li class="nav-item"><a class="nav-link" href="/trainers.php">Formateurs</a></li>
          <?php endif; ?>
          <li class="nav-item"><a class="nav-link" href="/courses.php">Formations</a></li>
          <li class="nav-item"><a class="nav-link" href="/enrollments.php">Inscriptions</a></li>
        </ul>
        <div class="d-flex align-items-center gap-3">
          <span class="small text-secondary">
            <?= htmlspecialchars($user['name'] ?? $user['email'], ENT_QUOTES, 'UTF-8') ?>
            <span class="badge text-bg-secondary ms-1"><?= htmlspecialchars($role, ENT_QUOTES, 'UTF-8') ?></span>
          </span>
          <a class="btn btn-sm btn-outline-light" href="/logout.php">Déconnexion</a>
        </div>
      <?php endif; ?>
    </div>
  </div>
</nav>
