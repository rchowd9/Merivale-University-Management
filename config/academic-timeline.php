<?php

require_once __DIR__ . '/../includes/academic-timeline.php';

// The date is live; exact semester/registration boundaries await the manual.
$timeline = [
    'as_of' => academic_today()->format('Y-m-d'),
    'current_semester' => 'Fall 2026',
    'next_semester' => 'Spring 2027',
];
// A private, exact-person _135/_136 journey simulates future terms without changing
// any real student's calendar or treating future outcomes as completed today.
$academicTimelinePdo = $GLOBALS['pdo'] ?? null;
if ($academicTimelinePdo instanceof PDO && (getenv('MERIVALE_GRADUATE_135_FIXTURES') === '1'||getenv('MERIVALE_GRADUATE_136_FIXTURES') === '1'||getenv('MERIVALE_INTEGRATED_147_FIXTURES') === '1'||getenv('MERIVALE_ENGINEERING_TEST_SCOPE')!==false)) {
    require_once __DIR__.'/../includes/graduate/FixtureScope.php';
    $isolated = \Merivale\Graduate\FixtureScope::timeline135($academicTimelinePdo, (int)($_SESSION['user_id'] ?? 0));
    if ($isolated !== null) return $isolated;
}
return $timeline;