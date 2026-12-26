<?php
require __DIR__ . '/connect.php';
require __DIR__ . '/function.php';
$errors = [];

$name = '';
$description = '';
$level = '';
$duration = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $name = trim($_POST['course_name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $level = trim($_POST['level'] ?? '');
    $duration = filter_input(
        INPUT_POST,
        'duration_weeks',
        FILTER_VALIDATE_INT
    );

    if ($name === '' || mb_strlen($name) > 100) {
        $errors[] = 'Course name is required (max 100 characters).';
    }

    if (mb_strlen($level) > 30) {
        $errors[] = 'Level must be 30 characters or less.';
    }

    if (!$duration || $duration < 1) {
        $errors[] = 'Duration must be positive.';
    }

    // Image upload settings

    $maxSize = 2 * 1024 * 1024;
    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    $imageFile = null;
    $imagePath = null;
    $mime = null;
    $file = $_FILES['file'] ?? null;

       if ($file !== null && $file['error'] !== UPLOAD_ERR_NO_FILE) {
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'The upload failed. Please try again.';
        } elseif ($file['size'] > $maxSize) {
            
            $errors[] = 'File is too large (maximum 2 MB).';
        } else {
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($file['tmp_name']);
            
            if (!isset($allowed[$mime])) {
                $errors[] = 'Only JPG, PNG or WEBP images are allowed.';
                $mime = null;
            }
        }
    }

    // Save uploaded image

    if (!$errors && $mime !== null) {
        $imageFile = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];
        $imagePath = __DIR__ . '/uploads/' . $imageFile;

        if (!move_uploaded_file($file['tmp_name'], $imagePath)) {
            $errors[] = 'The image could not be saved.';
            $imageFile = null;
            $imagePath = null;
        }
    }

    // Save course in database
    if (!$errors) {
        try {
            $stmt = $pdo->prepare("INSERT INTO Courses (course_name, description, level, duration_weeks, course_image)
                VALUES (:name, :description, :level, :duration, :image)" );
            $stmt->execute([
                'name' => $name,
                'description' => $description,
                'level' => $level,
                'duration' => $duration,
                'image' => $imageFile
            ]);

            header('Location: index.php');
            exit;
        } catch (PDOException $e) {
            if ($imagePath !== null && is_file($imagePath)) {
                unlink($imagePath);
            }
            error_log($e->getMessage());
            $errors[] = 'The record could not be saved. Please try again.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Add Course</title>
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

    <h2>Add Course</h2>

    <?php if ($errors): ?>
        <ul class="errors">
            <?php foreach ($errors as $error): ?>
                <li><?= i($error) ?></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <form method="post" enctype="multipart/form-data">

        <label for="course_name">Course name</label>
        <input type="text" id="course_name" name="course_name"
               value="<?= i($name) ?>">
        <br><br>

        <label for="description">Description</label>
        <textarea id="description" name="description" rows="3"><?= i($description) ?></textarea>
        <br><br>

        <label for="level">Level</label>
        <input type="text" id="level" name="level"
               value="<?= i($level) ?>">
        <br><br>

        <label for="duration_weeks">Duration (weeks)</label>
        <input type="number" id="duration_weeks" name="duration_weeks"
               min="1" value="<?= i((string) ($duration ?: '')) ?>">
        <br><br>

        <label for="file">Image (JPG, PNG or WEBP, maximum 2 MB)</label>
        <input type="file" id="file" name="file"
               accept="image/jpeg,image/png,image/webp">
        <br><br>

        <button type="submit">Add</button>
    </form>
    <a href="index.php">Back to list</a>
</body>
</html>