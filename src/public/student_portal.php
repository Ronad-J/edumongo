<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/csrf.php';

requireRole(['student']);

$db = getMongoDatabase();
$user = currentUser() ?? [];
$email = (string)($user['email'] ?? '');

$student = $email !== '' ? $db->students->findOne(['email' => $email]) : null;
$message = null;
$error = null;

if ($student === null) {
    http_response_code(403);
    exit('Profil étudiant introuvable.');
}

$studentId = $student['_id'];

// Inscription / annulation encadrée (règles de gestion)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $error = 'Jeton CSRF invalide ou expiré.';
    } else {
        $action = (string)($_POST['action'] ?? '');

        if ($action === 'enroll') {
            $courseIdRaw = (string)($_POST['course_id'] ?? '');
            try {
                $courseId = new MongoDB\BSON\ObjectId($courseIdRaw);
                $course = $db->courses->findOne(['_id' => $courseId]);
                if ($course === null) {
                    $error = 'Formation introuvable.';
                } else {
                    $already = $db->enrollments->findOne([
                        'student_id' => $studentId,
                        'course_id' => $courseId,
                    ]);
                    if ($already !== null) {
                        $error = 'Vous êtes déjà inscrit à cette formation.';
                    } else {
                        $maxCap = (int)($course['max_students'] ?? $course['capacity'] ?? 0);
                        $currentCount = $db->enrollments->countDocuments(['course_id' => $courseId]);
                        if ($maxCap > 0 && $currentCount >= $maxCap) {
                            $error = 'Capacité maximale atteinte pour cette formation.';
                        } else {
                            $db->enrollments->insertOne([
                                'student_id' => $studentId,
                                'course_id' => $courseId,
                                'status' => 'enrolled',
                                'progress' => 0,
                                'grade' => null,
                                'enrolled_at' => new MongoDB\BSON\UTCDateTime(),
                            ]);
                            $message = 'Inscription confirmée.';
                        }
                    }
                }
            } catch (Throwable $e) {
                $error = 'Identifiant de formation invalide.';
            }
        } elseif ($action === 'cancel') {
            $enrollmentIdRaw = (string)($_POST['enrollment_id'] ?? '');
            try {
                $enrollmentId = new MongoDB\BSON\ObjectId($enrollmentIdRaw);
                $enrollment = $db->enrollments->findOne([
                    '_id' => $enrollmentId,
                    'student_id' => $studentId, // IDOR guard
                ]);
                if ($enrollment === null) {
                    $error = 'Inscription introuvable.';
                } elseif (($enrollment['status'] ?? '') !== 'enrolled') {
                    $error = 'Annulation impossible une fois la formation démarrée ou terminée.';
                } else {
                    $db->enrollments->deleteOne(['_id' => $enrollmentId, 'student_id' => $studentId]);
                    $message = 'Inscription annulée.';
                }
            } catch (Throwable $e) {
                $error = 'Action impossible.';
            }
        }
    }
}

$myEnrollments = iterator_to_array($db->enrollments->find(['student_id' => $studentId]));
$coursesCursor = $db->courses->find([], ['sort' => ['start_date' => 1, 'code' => 1]]);
$coursesById = [];
foreach ($coursesCursor as $c) {
    $coursesById[(string)$c['_id']] = $c;
}

// Calcul de la moyenne générale (notes comprises entre 0 et 20)
$grades = [];
foreach ($myEnrollments as $enr) {
    if (isset($enr['grade']) && is_numeric($enr['grade'])) {
        $g = (float)$enr['grade'];
        if ($g >= 0 && $g <= 20) {
            $grades[] = $g;
        }
    }
}
$averageGrade = count($grades) > 0 ? round(array_sum($grades) / count($grades), 2) : null;

$pageTitle = 'Mon espace étudiant — EduMongo';
require __DIR__ . '/partials/layout_head.php';
require __DIR__ . '/partials/nav.php';
?>
<main class="container pb-5">
  <h1 class="h3 mb-3">Mon espace étudiant</h1>
  <p class="text-secondary">
    Moyenne générale : <strong><?= $averageGrade !== null ? $averageGrade . ' / 20' : 'Non noté' ?></strong>
  </p>

  <?php if ($message !== null): ?>
    <div class="alert alert-success"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></div>
  <?php endif; ?>
  <?php if ($error !== null): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
  <?php endif; ?>

  <!-- 1. Cours, notes & annulation -->
  <h2 class="h5 mt-4">Mes cours, notes et inscriptions</h2>
  <!-- Boucle sur $myEnrollments : afficher titre, statut, progression, grade, bouton annuler si status === 'enrolled' -->

  <!-- 2. Planning -->
  <h2 class="h5 mt-4">Mon planning</h2>
  <!-- Trier $myEnrollments par start_date / end_date de $coursesById -->

  <!-- 3. Nouvelle inscription -->
  <h2 class="h5 mt-4">S'inscrire à une formation</h2>
  <form method="post" class="row g-2">
    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8') ?>">
    <input type="hidden" name="action" value="enroll">
    <div class="col-md-8">
      <select name="course_id" class="form-select" required>
        <?php foreach ($coursesById as $id => $c): ?>
          <option value="<?= htmlspecialchars($id, ENT_QUOTES, 'UTF-8') ?>">
            <?= htmlspecialchars(($c['code'] ?? '') . ' — ' . ($c['title'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-4">
      <button class="btn btn-primary w-100" type="submit">S'inscrire</button>
    </div>
  </form>
</main>