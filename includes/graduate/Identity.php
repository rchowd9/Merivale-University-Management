<?php
declare(strict_types=1);
namespace Merivale\Graduate;

final class Identity
{
    public function __construct(private \PDO $pdo) {}

    public static function exclude(\PDO $pdo, int $studentID): void {}

    public function student(int $studentID, int $term): ?array
    {
        return null;
    }
}
