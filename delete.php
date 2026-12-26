<?php
require __DIR__ . '/connect.php';
require __DIR__ . '/function.php';
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$stmt = $pdo->prepare("SELECT * FROM Courses WHERE course_id = :id");
$stmt->execute(['id' => $id]);
$course = $stmt->fetch();

if (!$course) {
    exit('Course not found');
}
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $del = $pdo->prepare("DELETE FROM Courses WHERE course_id = :id");
        $del->execute(['id' => $id]);

        // remove the image file after the row is deleted
        if (!empty($course['course_image'])) {
            $path = __DIR__ . '/uploads/' . basename($course['course_image']);
            if (is_file($path)) {
                unlink($path);
            }
        }

        header('Location: index.php');
        exit;
    } catch (PDOException $e) {
        error_log($e->getMessage());
        $error = 'This course could not be deleted.';
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= i($pageTiltle ?? 'Study Corner')?></title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<header>
 <h1>Study Corner</h1>
    <nav>
        <a href="index.php#courses">Courses</a>
        <a href="index.php#media">Media</a>
        <a href="index.php#tips">Tips</a>
        <a href="add.php">Add Course</a>
    </nav>
</header>
<main>
    <h2>Delete Course</h2>

    <?php if ($error): ?>
        <p class="error"><?= i($error) ?></p>
    <?php endif; ?>

    <p>Are you sure you want to delete
       <strong><?= i($course['course_name']) ?></strong>?</p>

    <form method="post">
        <button type="submit">Yes, delete</button>
        <a href="index.php">Cancel</a>
    </form>
</main>
</body>
</html>