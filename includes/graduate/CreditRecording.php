<?php
declare(strict_types=1);
namespace Merivale\Graduate;

final class CreditRecording
{
    public static function sections(PDO $pdo, array $rows): array { return $rows; }
    public static function attempts(PDO $pdo, array $rows): array { return $rows; }
    public static function enrollments(PDO $pdo, array $rows): array { return $rows; }
}
