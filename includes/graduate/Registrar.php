<?php
declare(strict_types=1);
namespace Merivale\Graduate;

final class Registrar
{
    public function __construct(private \PDO $pdo, private int $studentID) {}

    public function audit(?int $term): ?array
    {
        return null;
    }
}
