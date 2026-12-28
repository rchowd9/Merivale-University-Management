<?php
declare(strict_types=1);
namespace Merivale\Graduate;

final class Repository
{
    public static function term(string $semesterName): ?int
    {
        if (!preg_match('/^(Spring|Fall)\s+(\d{4})$/', trim($semesterName), $match)) return null;
        return (int) $match[2] * 100 + ($match[1] === 'Fall' ? 9 : 2);
    }
}
