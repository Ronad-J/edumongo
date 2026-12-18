<?php
declare(strict_types=1);
$pageTitle = $pageTitle ?? 'EduMongo';
$includeDashboardBundle = $includeDashboardBundle ?? false;
?>
<!doctype html>
<html lang="fr" data-bs-theme="dark">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></title>
  <link rel="icon" href="data:,">
  <link rel="stylesheet" href="/dist/app.bundle.css">
  <script defer src="/dist/app.bundle.js"></script>
  <?php if ($includeDashboardBundle): ?>
    <script defer src="/dist/dashboard.bundle.js"></script>
  <?php endif; ?>
</head>
<body>
