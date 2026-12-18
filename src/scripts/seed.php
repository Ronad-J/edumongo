<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';

$db = getMongoDatabase();

foreach (['users', 'students', 'trainers', 'courses', 'enrollments'] as $name) {
    $db->dropCollection($name);
}

$now = new MongoDB\BSON\UTCDateTime();

$db->users->createIndex(['email' => 1], ['unique' => true]);
$db->students->createIndex(['email' => 1], ['unique' => true]);
$db->trainers->createIndex(['email' => 1], ['unique' => true]);
$db->courses->createIndex(['code' => 1], ['unique' => true]);
$db->enrollments->createIndex(['student_id' => 1, 'course_id' => 1], ['unique' => true]);

$demoUsers = [
    [
        'email' => 'admin@edumongo.local',
        'password_hash' => password_hash('Admin123!', PASSWORD_BCRYPT),
        'role' => 'admin',
        'name' => 'Admin EduMongo',
        'created_at' => $now,
    ],
    [
        'email' => 'formateur@edumongo.local',
        'password_hash' => password_hash('Formateur123!', PASSWORD_BCRYPT),
        'role' => 'trainer',
        'name' => 'Formateur Démo',
        'created_at' => $now,
    ],
    [
        'email' => 'etudiant@edumongo.local',
        'password_hash' => password_hash('Etudiant123!', PASSWORD_BCRYPT),
        'role' => 'student',
        'name' => 'Étudiant Démo',
        'created_at' => $now,
    ],
];
$db->users->insertMany($demoUsers);

$firstNames = ['Lucas', 'Emma', 'Chloé', 'Nathan', 'Léa', 'Enzo', 'Camille', 'Hugo', 'Manon', 'Théo', 'Sarah', 'Maxime', 'Inès', 'Arthur', 'Zoé'];
$lastNames  = ['Martin', 'Bernard', 'Thomas', 'Petit', 'Robert', 'Richard', 'Durand', 'Dubois', 'Moreau', 'Laurent', 'Simon', 'Michel', 'Lefebvre', 'Leroy', 'Roux'];
$domains    = ['Développement', 'Réseaux & Sécurité', 'Data & IA', 'Cloud & DevOps', 'Gestion de projet'];
$levels     = ['Initiation', 'Intermédiaire', 'Avancé'];

$trainers = [];
for ($i = 1; $i <= 20; $i++) {
    $trainers[] = [
        'trainer_code' => sprintf('TR-%03d', $i),
        'name' => $firstNames[$i % count($firstNames)] . ' ' . $lastNames[($i * 3) % count($lastNames)],
        'email' => sprintf('trainer%02d@edumongo.local', $i),
        'specialty' => $domains[$i % count($domains)],
        'hourly_rate' => 55 + ($i % 6) * 10,
        'created_at' => $now,
    ];
}
$trainerIds = array_values($db->trainers->insertMany($trainers)->getInsertedIds());

$students = [];
for ($i = 1; $i <= 100; $i++) {
    $students[] = [
        'student_code' => sprintf('STU-%04d', $i),
        'name' => $firstNames[$i % count($firstNames)] . ' ' . $lastNames[($i * 7) % count($lastNames)],
        'email' => sprintf('student%03d@edumongo.local', $i),
        'cohort' => 'Promo ' . (2025 + ($i % 2)),
        'status' => ($i % 12 === 0) ? 'suspended' : 'active',
        'created_at' => $now,
    ];
}
$studentIds = array_values($db->students->insertMany($students)->getInsertedIds());

$courses = [];
for ($i = 1; $i <= 30; $i++) {
    $domain = $domains[$i % count($domains)];
    $courses[] = [
        'code' => sprintf('CRS-%03d', $i),
        'title' => sprintf('%s — Module %02d', $domain, $i),
        'domain' => $domain,
        'level' => $levels[$i % count($levels)],
        'hours' => 20 + ($i % 5) * 10,
        'trainer_id' => $trainerIds[$i % count($trainerIds)],
        'created_at' => $now,
    ];
}
$courseIds = array_values($db->courses->insertMany($courses)->getInsertedIds());

$enrollments = [];
$seenPairs = [];
$statuses = ['enrolled', 'in_progress', 'completed'];

while (count($enrollments) < 200) {
    $sIdx = random_int(0, count($studentIds) - 1);
    $cIdx = random_int(0, count($courseIds) - 1);
    $pairKey = $sIdx . ':' . $cIdx;

    if (isset($seenPairs[$pairKey])) {
        continue;
    }
    $seenPairs[$pairKey] = true;

    $status = $statuses[array_rand($statuses)];
    $progress = match ($status) {
        'completed' => 100,
        'in_progress' => random_int(15, 90),
        default => 0,
    };

    $enrollments[] = [
        'student_id' => $studentIds[$sIdx],
        'course_id' => $courseIds[$cIdx],
        'status' => $status,
        'progress' => $progress,
        'enrolled_at' => $now,
    ];
}
$db->enrollments->insertMany($enrollments);

echo "Seed terminé :\n";
echo " - users       : " . $db->users->countDocuments() . "\n";
echo " - trainers    : " . $db->trainers->countDocuments() . "\n";
echo " - students    : " . $db->students->countDocuments() . "\n";
echo " - courses     : " . $db->courses->countDocuments() . "\n";
echo " - enrollments : " . $db->enrollments->countDocuments() . "\n";
