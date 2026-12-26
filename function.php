<?php
//output for all value
function i($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
// Function1 - Format Duration

function formatDuration($weeks) {
    return $weeks === 1 ? "1 week" : $weeks . " weeks";
}

// Function2 - Get Courses By Level
function getCoursesByLevel($courses, $level) {
    return array_filter(
        $courses,
        fn($course) => $course["category"]["Level"] === $level
    );
}

// Function3 - Get Course Summaries
function getCourseSummaries($courses) {
    return array_map(
        fn($course) => $course["title"] . " (" . formatDuration((int) $course["category"]["Length"]) . ")",
        $courses
    );
}

// Function4 - Get Total Weeks
function getTotalWeeks($courses) {
    return array_reduce(
        $courses,
        fn($total, $course) => $total + (int) $course["category"]["Length"],
        0
    );
}

// Course image helper (shows a placeholder if there is no image)
function courseImage($file) {
    return !empty($file)
        ? 'uploads/' . rawurlencode($file)
        : 'images/placeholder.png';
}

// Get level names from the database
function getLevels($pdo) {
    $stmt = $pdo->prepare('SELECT level_name FROM Levels ORDER BY level_id');
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_COLUMN);
}

// Validate course details. Returns [errors, cleanData]
function validateCourse($pdo, $input) {

    $errors = [];

    $name = trim($input['course_name'] ?? '');
    $description = trim($input['description'] ?? '');
    $level = trim($input['level'] ?? '');
    $duration = filter_var($input['duration_weeks'] ?? '', FILTER_VALIDATE_INT);

    if ($name === '' || mb_strlen($name) > 100) {
        $errors[] = 'Course name is required (max 100 characters).';
    }

    if ($duration === false || $duration < 1 || $duration > 52) {
        $errors[] = 'Duration must be between 1 and 52 weeks.';
    }

    if (!in_array($level, getLevels($pdo), true)) {
        $errors[] = 'Please choose a valid level.';
    }

    return [$errors, [
        'name' => $name,
        'description' => $description,
        'level' => $level,
        'duration' => $duration,
    ]];
}

?>