<?php
require_once __DIR__ . '/../includes/layout.php';
require_role(['Admin']);
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/admin.php';
require_admin($pdo);
header('Cache-Control: no-store, private');
$_SESSION['admin_token'] ??= bin2hex(random_bytes(32));

if ($_SERVER['REQUEST_METHOD'] === 'POST'
    && (!is_string($_POST['form_token'] ?? null) || !hash_equals($_SESSION['admin_token'], $_POST['form_token']))) {
    http_response_code(400);
    exit('Please reload the page and try again.');
}

function field(string $name): string { return is_string($_POST[$name] ?? null) ? trim($_POST[$name]) : ''; }
function token_input(): string { return '<input type="hidden" name="form_token" value="' . e($_SESSION['admin_token']) . '">'; }
