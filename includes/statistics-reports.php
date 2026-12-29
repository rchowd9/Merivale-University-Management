<?php
final class StatisticsReports
{
    private int $minimumGroupSize;

    public function __construct(private PDO $pdo)
    {
        $policy = require __DIR__ . '/../config/statistics.php';
        $minimum = $policy['minimumGradeGroup'] ?? null;
        if (!is_int($minimum) || $minimum < 1) {
            throw new RuntimeException('Statistics privacy threshold is not configured.');
        }
        $this->minimumGroupSize = $minimum;
    }

    public function minimumGroupSize(): int
    {
        return $this->minimumGroupSize;
    }

    public static function id(mixed $value): int
    {
        $id = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id === false) throw new InvalidArgumentException('Choose a valid report filter.');
        return $id;
    }

    public function terms(): array
    {
        return $this->pdo->query(
            'SELECT term_ID AS semester_ID, name AS semester_Name FROM Term ORDER BY term_ID DESC'
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    public function sections(int $termId, int $page): array
    {
        self::id($termId);
        if ($page < 1) throw new InvalidArgumentException('Choose a valid page.');
        $perPage = 25;

        $count = $this->pdo->prepare("SELECT COUNT(*) FROM Section WHERE term_ID=? AND status='Open'");
        $count->execute([$termId]);
        $total = (int) $count->fetchColumn();

        $maxPage = max(1, (int) ceil($total / $perPage));
        if ($page > $maxPage) throw new InvalidArgumentException('Choose a valid page.');
        $query = $this->pdo->prepare(
            "SELECT s.section_ID AS CRN, c.title AS course_Name,
                    COUNT(e.enrollment_ID) AS registered
             FROM Section s
             JOIN Course c ON c.course_ID=s.course_ID
             LEFT JOIN Enrollment e ON e.section_ID=s.section_ID AND e.status='Enrolled'
             WHERE s.term_ID=? AND s.status='Open'
             GROUP BY s.section_ID, c.title
             ORDER BY s.section_ID
             LIMIT {$perPage} OFFSET " . (($page - 1) * $perPage)
        );
        $query->execute([$termId]);
        $rows = $query->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as &$row) {
            $row['registered'] = (int) $row['registered'];
            $row['suppressed'] = $row['registered'] < $this->minimumGroupSize;
            if ($row['suppressed']) $row['registered'] = null;
        }
        unset($row);

        return ['rows' => $rows, 'total' => $total];
    }

    public function enrollment(int $termId, int $sectionId): ?array
    {
        self::id($termId);
        self::id($sectionId);
        $query = $this->pdo->prepare(
            "SELECT c.title AS course_Name, s.section_ID AS CRN,
                    COUNT(e.enrollment_ID) AS registered
             FROM Section s
             JOIN Course c ON c.course_ID=s.course_ID
             LEFT JOIN Enrollment e ON e.section_ID=s.section_ID AND e.status='Enrolled'
             WHERE s.term_ID=? AND s.section_ID=? AND s.status='Open'
             GROUP BY s.section_ID, c.title"
        );
        $query->execute([$termId, $sectionId]);
        $row = $query->fetch(PDO::FETCH_ASSOC);
        if (!$row) return null;

        $count = (int) $row['registered'];
        $row['suppressed'] = $count < $this->minimumGroupSize;
        $row['registered'] = $row['suppressed'] ? null : $count;
        return $row;
    }

    public function userCounts(): array
    {
        $rows = $this->pdo->query(
            'SELECT user_Type AS role, COUNT(*) AS total FROM User GROUP BY user_Type ORDER BY user_Type'
        )->fetchAll(PDO::FETCH_ASSOC);
        $visible = [];
        $suppressed = false;
        foreach ($rows as $row) {
            $row['total'] = (int) $row['total'];
            if ($row['total'] < $this->minimumGroupSize) {
                $suppressed = true;
                continue;
            }
            $visible[] = $row;
        }
        return ['rows' => $visible, 'suppressed' => $suppressed];
    }

    public function summaries(?int $termId = null): array
    {
        $sql = "SELECT t.term_ID AS semester_ID, t.name AS semester_Name,
                       (SELECT COUNT(*) FROM Section s
                        WHERE s.term_ID=t.term_ID AND s.status='Open') AS active_Sections,
                       (SELECT COUNT(*) FROM Enrollment e
                        JOIN Section s ON s.section_ID=e.section_ID
                        WHERE s.term_ID=t.term_ID AND s.status='Open' AND e.status='Enrolled') AS registered
                FROM Term t";
        $params = [];
        if ($termId !== null) {
            self::id($termId);
            $sql .= ' WHERE t.term_ID=?';
            $params[] = $termId;
        }
        $sql .= ' ORDER BY t.term_ID DESC';
        $query = $this->pdo->prepare($sql);
        $query->execute($params);
        $rows = $query->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as &$row) {
            $row['active_Sections'] = (int) $row['active_Sections'];
            $count = (int) $row['registered'];
            $row['suppressed'] = $count < $this->minimumGroupSize;
            $row['registered'] = $row['suppressed'] ? null : $count;
        }
        unset($row);
        return $rows;
    }
}
