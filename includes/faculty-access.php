<?php
function require_faculty_identity(PDO $pdo): void
{
    $s = $pdo->prepare('SELECT 1 FROM Faculty WHERE user_ID = ?');
    $s->execute([(int) $_SESSION['user_id']]);
    if (!$s->fetchColumn()) { http_response_code(403); exit('Faculty record required.'); }
}
function faculty_readonly(): void
{
    if (!in_array($_SERVER['REQUEST_METHOD'], ['GET', 'HEAD'], true)) { http_response_code(405); exit('This page is read-only.'); }
}
