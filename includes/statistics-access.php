<?php
function require_statistics_identity(PDO $pdo): void
{
    $s = $pdo->prepare("SELECT 1 FROM User WHERE user_ID = ? AND user_Type = 'StatStaff'");
    $s->execute([(int) $_SESSION['user_id']]);
    if (!$s->fetchColumn()) { http_response_code(403); exit('Statistics staff access required.'); }
}
