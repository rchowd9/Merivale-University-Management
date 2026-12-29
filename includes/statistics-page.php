<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/layout.php';
require_role(['StatStaff']);

function statistics_readonly(): void
{
    if (!in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', ['GET', 'HEAD'], true)) {
        header('Allow: GET, HEAD');
        http_response_code(405);
        exit('Statistics reports are read-only.');
    }

    header('Cache-Control: no-store, private');
}

function statistics_get(array $allowed): array
{
    $values = [];
    foreach ($allowed as $key) {
        if (!array_key_exists($key, $_GET)) continue;
        if (!is_string($_GET[$key])) throw new InvalidArgumentException('Invalid report filter.');
        $values[$key] = $_GET[$key];
    }

    return $values;
}

function statistics_error(Throwable $error): string
{
    if ($error instanceof DomainException || $error instanceof InvalidArgumentException) {
        return $error->getMessage();
    }

    error_log('Statistics report failed (' . get_class($error) . ').');
    return 'The report is temporarily unavailable. Please try again later.';
}

function statistics_page_start(string $title, string $current): void
{
    page_start($title, 'StatStaff', $current, (int) $_SESSION['user_id'], true);
}
