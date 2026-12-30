<?php
declare(strict_types=1);

final class StudentPrograms
{
    public function __construct(
        private PDO $pdo,
        private int $studentID = 0,
        private bool $strict = true
    ) {}

    public function catalog(string $kind): array
    {
        if (!in_array($kind, ['major', 'minor'], true)) {
            throw new InvalidArgumentException('Select a valid program type.');
        }

        $table = $kind === 'major' ? 'Major' : 'Minor';
        $idColumn = $kind === 'major' ? 'major_ID' : 'minor_ID';
        $nameColumn = $kind === 'major' ? 'major_Name' : 'minor_Name';
        $graduateFilter = $kind === 'major'
            ? ' WHERE NOT EXISTS (SELECT 1 FROM NB_GraduateProgramIdentity gi WHERE gi.major_ID=p.major_ID)'
            : '';
        $query = $this->pdo->query(
            "SELECT p.`$idColumn` id,p.`$nameColumn` name,p.dept_ID,d.dept_Name,
                    (SELECT a.definition_JSON FROM NB_AcademicProgram a
                     WHERE a.program_Name=p.`$nameColumn` AND a.program_Kind='$kind'
                     ORDER BY a.catalog_Edition DESC LIMIT 1) definition_JSON
             FROM `$table` p JOIN Department d USING(dept_ID)$graduateFilter
             ORDER BY p.`$nameColumn`,p.`$idColumn`"
        );

        $rows = [];
        $knownNames = [];
        foreach ($query as $row) {
            $definition = $row['definition_JSON'];
            $row['definition'] = is_string($definition)
                ? json_decode($definition, true, 512, JSON_THROW_ON_ERROR)
                : null;
            unset($row['definition_JSON']);
            $row['status'] = $row['definition'] === null ? 'review-required' : 'catalogued';
            $knownNames[$row['name']] = true;
            $rows[] = $row;
        }

        if ($kind === 'major') {
            $pending = require __DIR__ . '/../config/pending-majors.php';
            foreach ($pending as $program) {
                if (isset($knownNames[$program['name']])) {
                    continue;
                }
                $rows[] = [
                    'id' => 'pending-' . $program['key'],
                    'name' => $program['name'],
                    'dept_ID' => null,
                    'dept_Name' => 'Department assignment pending',
                    'definition' => null,
                    'status' => 'review-required',
                ];
            }
        }

        return $rows;
    }
}
