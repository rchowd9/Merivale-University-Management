<?php
declare(strict_types=1);

function student_program_facts(array $facts): void
{
    if (!$facts) {
        return;
    }

    if (array_is_list($facts)) {
        echo '<ul>';
        foreach ($facts as $value) {
            echo '<li>';
            if (is_array($value)) {
                student_program_facts($value);
            } else {
                echo e((string) $value);
            }
            echo '</li>';
        }
        echo '</ul>';
        return;
    }

    echo '<dl class="program-facts">';
    foreach ($facts as $label => $value) {
        echo '<dt>' . e((string) $label) . '</dt><dd>';
        if (is_array($value)) {
            student_program_facts($value);
        } elseif (is_bool($value)) {
            echo $value ? 'Yes' : 'No';
        } else {
            echo e((string) $value);
        }
        echo '</dd>';
    }
    echo '</dl>';
}

function student_program_node(array $node, array $program, Merivale\Academic\DegreeAuditService $service): void
{
    $type = $node['type'] ?? 'review-required';
    echo '<section class="program-requirement"><h4>' . e(ucwords(str_replace('-', ' ', (string) $type))) . '</h4>';

    if (isset($node['minimumCredits'])) {
        echo '<p>Minimum credits: ' . e((string) $node['minimumCredits']) . '</p>';
    }
    if (isset($node['minimumCount'])) {
        echo '<p>Courses required: ' . e((string) $node['minimumCount']) . '</p>';
    }
    if (isset($node['minimumGrade'])) {
        echo '<p>Minimum grade: ' . e((string) $node['minimumGrade']) . '</p>';
    }

    $courses = $node['courses'] ?? $node['eligibleCourses'] ?? [];
    if (is_array($courses) && $courses) {
        echo '<ul>';
        foreach ($courses as $course) {
            if (is_array($course)) {
                $code = $course['courseCode'] ?? '';
                $edition = $course['catalogVersion'] ?? null;
            } else {
                $code = $course;
                $edition = null;
            }
            if (!is_string($code) || $code === '') {
                continue;
            }
            $details = $service->courseDetails($code, is_string($edition) ? $edition : null);
            echo '<li>' . e($code . ' · ' . ($details['title'] ?? 'Course information needs review')) . '</li>';
        }
        echo '</ul>';
    }

    foreach ($node['groups'] ?? [] as $child) {
        if (is_array($child)) {
            student_program_node($child, $program, $service);
        }
    }
    foreach ($node['paths'] ?? [] as $name => $child) {
        if (is_array($child)) {
            echo '<h5>' . e((string) $name) . '</h5>';
            student_program_node($child, $program, $service);
        }
    }
    echo '</section>';
}
