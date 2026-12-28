<?php
declare(strict_types=1);
namespace Merivale\Academic;

final class RebuildRegistrar
{
    public function __construct(private \PDO $pdo) {}

    public function student(int $studentID, bool $raw = false): ?array
    {
        return null;
    }

    public function prerequisite(int $studentID, int $courseID, int $term): array
    {
        return ['status' => 'review-required', 'reason' => 'Prerequisite evidence is not configured.'];
    }
}

final class CourseVersions
{
    public function __construct(private \PDO $pdo) {}

    public static function prerequisiteRuleSql(): string
    {
        return "JSON_OBJECT('type','review-required')";
    }

    public function exact(string $code, string $version): ?array
    {
        return null;
    }

    public function program(int $studentID, string $name, string $kind, int $term, bool $preview = false): array
    {
        throw new \DomainException('Catalog program data is not configured.');
    }

    public function scopeStudent(array $student, ?array $rights): array
    {
        return $student;
    }
}

final class CurriculumEvaluator
{
    public function __construct(array $metadata = [], array $programs = []) {}

    public function evaluate(array $program, array $student, array $institutional = []): array
    {
        return ['status' => 'review-required', 'graduationReady' => false, 'selectedCourses' => []];
    }
}
