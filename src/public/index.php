<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';

requireRole(['admin', 'trainer', 'student']);

$db = getMongoDatabase();

$counts = [
    'students' => $db->students->countDocuments(),
    'trainers' => $db->trainers->countDocuments(),
    'courses' => $db->courses->countDocuments(),
    'enrollments' => $db->enrollments->countDocuments(),
];

$statusCursor = $db->enrollments->aggregate([
    ['$group' => ['_id' => '$status', 'total' => ['$sum' => 1]]],
]);

$statusBreakdown = [
    'enrolled' => 0,
    'in_progress' => 0,
    'completed' => 0,
];
foreach ($statusCursor as $row) {
    $key = (string)($row['_id'] ?? '');
    if (array_key_exists($key, $statusBreakdown)) {
        $statusBreakdown[$key] = (int)($row['total'] ?? 0);
    }
}

$pageTitle = 'Tableau de bord — EduMongo';
$includeDashboardBundle = true;
require __DIR__ . '/partials/layout_head.php';
require __DIR__ . '/partials/nav.php';
?>
<main class="container pb-5">
  <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
      <h1 class="h3 mb-1">Tableau de bord</h1>
      <p class="text-secondary mb-0">Vue synthétique des collections MongoDB 7</p>
    </div>
  </div>

  <div class="row g-3 mb-4">
    <div class="col-6 col-lg-3">
      <div class="glass-card p-3">
        <div class="small text-secondary">Étudiants</div>
        <div class="fs-2 fw-bold" data-countup="<?= $counts['students'] ?>"><?= $counts['students'] ?></div>
      </div>
    </div>
    <div class="col-6 col-lg-3">
      <div class="glass-card p-3">
        <div class="small text-secondary">Formateurs</div>
        <div class="fs-2 fw-bold" data-countup="<?= $counts['trainers'] ?>"><?= $counts['trainers'] ?></div>
      </div>
    </div>
    <div class="col-6 col-lg-3">
      <div class="glass-card p-3">
        <div class="small text-secondary">Formations</div>
        <div class="fs-2 fw-bold" data-countup="<?= $counts['courses'] ?>"><?= $counts['courses'] ?></div>
      </div>
    </div>
    <div class="col-6 col-lg-3">
      <div class="glass-card p-3">
        <div class="small text-secondary">Inscriptions</div>
        <div class="fs-2 fw-bold" data-countup="<?= $counts['enrollments'] ?>"><?= $counts['enrollments'] ?></div>
      </div>
    </div>
  </div>

  <div class="glass-card p-4">
    <h2 class="h5 mb-3">Répartition des inscriptions par statut</h2>
    <div style="max-height: 340px;">
      <canvas id="enrollmentsChart"></canvas>
    </div>
  </div>
</main>

<script>
window.addEventListener("DOMContentLoaded", () => {
  const canvas = document.getElementById("enrollmentsChart");
  if (!canvas || !window.EduMongoChart) return;

  const data = <?= json_encode(array_values($statusBreakdown), JSON_THROW_ON_ERROR) ?>;

  new window.EduMongoChart(canvas, {
    type: "bar",
    data: {
      labels: ["Inscrit", "En cours", "Terminé"],
      datasets: [{
        label: "Inscriptions",
        data,
        backgroundColor: ["#6366f1", "#0ea5e9", "#22c55e"],
        borderRadius: 8,
      }],
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: { legend: { display: false } },
      scales: { y: { beginAtZero: true } },
    },
  });
});
</script>
</body>
</html>
