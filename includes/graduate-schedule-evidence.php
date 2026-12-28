<?php
declare(strict_types=1);

/** Keep schedule rendering unchanged while graduate evidence providers are unavailable. */
function graduate_schedule_review_rows(PDO $pdo, array $rows): array
{
    return $rows;
}
