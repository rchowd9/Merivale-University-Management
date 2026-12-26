<?php
// Registration rules. Both functions return a message for the student.

function reg_query(PDO $pdo, string $sql, array $params): PDOStatement
{
    $statement = $pdo->prepare($sql);
    $statement->execute($params);
    return $statement;
}

function reg_transaction(PDO $pdo, int $studentId, int $sectionId, callable $work): string
{
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->exec('SET TRANSACTION ISOLATION LEVEL READ COMMITTED');
    $pdo->beginTransaction();
    try {
        // Lock the student (one change at a time), then the section (no overfilling).
        $student = reg_query($pdo, 'SELECT * FROM Student WHERE user_ID = ? FOR UPDATE', [$studentId])->fetch(PDO::FETCH_ASSOC);
        $section = reg_query($pdo, 'SELECT * FROM Section WHERE section_ID = ? FOR UPDATE', [$sectionId])->fetch(PDO::FETCH_ASSOC);
        if (!$student || !$section) {
            $message = 'That section or student record was not found.';
        } else {
            $term = reg_query($pdo, 'SELECT * FROM Term WHERE term_ID = ?', [$section['term_ID']])->fetch(PDO::FETCH_ASSOC);
            $mine = reg_query($pdo, 'SELECT status FROM Enrollment WHERE student_ID = ? AND section_ID = ?', [$studentId, $sectionId])->fetchColumn();
            $message = $work($student, $section, $term, $mine);
        }
        $pdo->commit();
        return $message;
    } catch (Throwable $error) {
        $pdo->rollBack();
        throw $error;
    }
}

function register_section(PDO $pdo, int $studentId, int $sectionId, string $now): string
{
    return reg_transaction($pdo, $studentId, $sectionId, function ($student, $section, $term, $mine) use ($pdo, $studentId, $sectionId, $now) {
        $value = fn(string $sql, array $p) => reg_query($pdo, $sql, $p)->fetchColumn();

        if ($now < $term['registration_Opens'] || $now > $term['registration_Closes']) return 'Registration is not open for this term.';
        if ($section['status'] !== 'Open') return 'This section is not open.';
        if ($mine === 'Enrolled' || $mine === 'Completed') return 'You have already taken or joined this section.';
        if ($value('SELECT COUNT(*) FROM Hold WHERE student_ID = ? AND released_At IS NULL', [$studentId])) return 'You have a hold on your account.';

        if ($value("SELECT COUNT(*) FROM Enrollment e JOIN Section s ON s.section_ID = e.section_ID
                    WHERE e.student_ID = ? AND s.course_ID = ? AND s.term_ID = ? AND s.section_ID <> ?
                    AND e.status IN ('Enrolled','Waitlisted')",
            [$studentId, $section['course_ID'], $section['term_ID'], $sectionId])) return 'You are already in another section of this course.';

        // Grades are ENUMs: A=1 ... F=5, so a lower number is a better grade.
        if ($value("SELECT COUNT(*) FROM Course_Prerequisite p WHERE p.course_ID = ? AND NOT EXISTS (
                      SELECT 1 FROM Enrollment e JOIN Section s ON s.section_ID = e.section_ID
                      WHERE e.student_ID = ? AND s.course_ID = p.prerequisite_ID
                      AND e.status = 'Completed' AND e.grade + 0 <= p.min_Grade + 0)",
            [$section['course_ID'], $studentId])) return 'You have not met the prerequisites.';

        if ($value("SELECT COUNT(*) FROM Enrollment e
                    JOIN Section s ON s.section_ID = e.section_ID
                    JOIN Section_Meeting a ON a.section_ID = s.section_ID
                    JOIN Section_Meeting b ON b.section_ID = ? AND b.day_Of_Week = a.day_Of_Week
                      AND a.start_Time < b.end_Time AND b.start_Time < a.end_Time
                    WHERE e.student_ID = ? AND e.status = 'Enrolled' AND s.term_ID = ?",
            [$sectionId, $studentId, $section['term_ID']])) return 'This section conflicts with your schedule.';

        $credits = (float) $value("SELECT COALESCE(SUM(c.credits),0) FROM Enrollment e
                    JOIN Section s ON s.section_ID = e.section_ID JOIN Course c ON c.course_ID = s.course_ID
                    WHERE e.student_ID = ? AND e.status = 'Enrolled' AND s.term_ID = ?", [$studentId, $section['term_ID']]);
        $adding = (float) $value('SELECT credits FROM Course WHERE course_ID = ?', [$section['course_ID']]);
        if ($credits + $adding > (float) $student['max_Credits']) return 'This would exceed your credit limit.';

        $enrolled = (int) $value("SELECT COUNT(*) FROM Enrollment WHERE section_ID = ? AND status = 'Enrolled'", [$sectionId]);
        $first = (int) $value("SELECT student_ID FROM Enrollment WHERE section_ID = ? AND status = 'Waitlisted'
                    ORDER BY status_At, enrollment_ID LIMIT 1", [$sectionId]);
        $status = ($enrolled < (int) $section['capacity'] && ($first === 0 || $first === $studentId)) ? 'Enrolled' : 'Waitlisted';
        if ($status === 'Waitlisted' && $mine === 'Waitlisted') return 'You are still on the waitlist.';

        reg_query($pdo, 'INSERT INTO Enrollment (student_ID, section_ID, status) VALUES (?,?,?)
                         ON DUPLICATE KEY UPDATE status = VALUES(status)', [$studentId, $sectionId, $status]);
        return $status === 'Enrolled' ? 'You are enrolled.' : 'The section is full or has a line. You are on the waitlist.';
    });
}

function drop_section(PDO $pdo, int $studentId, int $sectionId, string $now): string
{
    return reg_transaction($pdo, $studentId, $sectionId, function ($student, $section, $term, $mine) use ($pdo, $studentId, $sectionId, $now) {
        if ($mine !== 'Enrolled' && $mine !== 'Waitlisted') return 'You are not in this section.';
        if ($now > $term['drop_Deadline']) return 'The drop deadline has passed.';
        reg_query($pdo, "UPDATE Enrollment SET status = 'Dropped' WHERE student_ID = ? AND section_ID = ?", [$studentId, $sectionId]);
        return 'Section dropped.';
    });
}