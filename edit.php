<?php
require __DIR__ . '/connect.php';
require_once __DIR__ . '/function.php';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if ($id === false || $id === null || $id < 1) {
    header('Location: index.php');
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM Courses WHERE course_id = :id");
$stmt->execute(['id' => $id]);
$course = $stmt->fetch();

if (!$course) {
    exit('Course not found');
}

$oldImage = $course['course_image'] ?? null;
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $course_name = trim($_POST['course_name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $level = trim($_POST['level'] ?? '');
    $duration_weeks = filter_input(
        INPUT_POST,
        'duration_weeks',
        FILTER_VALIDATE_INT
    );

    // it will keep what user typed if theres an error
    $course['course_name'] = $course_name;
    $course['description'] = $description;
    $course['level'] = $level;
    $course['duration_weeks'] = $duration_weeks;

    if ($course_name === '' || mb_strlen($course_name) > 100) {
        $errors[] = 'Course name is required (max 100 characters).';
    }

    if (mb_strlen($level) > 30) {
        $errors[] = 'Level must be 30 characters or less.';
    }

    if (!$duration_weeks || $duration_weeks < 1) {
        $errors[] = 'Duration must be positive.';
    }

    //Image upload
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

    // Save the new image file
    if (!$errors && $mime !== null) {
        $imageFile = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];
        $imagePath = __DIR__ . '/uploads/' . $imageFile;

        if (!move_uploaded_file($file['tmp_name'], $imagePath)) {
            $errors[] = 'The image could not be saved.';
            $imageFile = null;
            $imagePath = null;
        }
    }

    // Update the course in the database
    if (!$errors) {
        try {
            $stmt = $pdo->prepare(
                "UPDATE Courses
                 SET course_name = :course_name,
                     description = :description,
                     level = :level,
                     duration_weeks = :duration_weeks,
                     course_image = COALESCE(:image, course_image)
                 WHERE course_id = :id"
            );

            $stmt->execute([
                'course_name' => $course_name,
                'description' => $description,
                'level' => $level,
                'duration_weeks' => $duration_weeks,
                'image' => $imageFile, // NULL keeps the current image
                'id' => $id
            ]);

            //remove the old file after the new one is saved
            if ($imageFile !== null && !empty($oldImage)) {
                $oldPath = __DIR__ . '/uploads/' . basename($oldImage);
                if (is_file($oldPath)) {
                    unlink($oldPath);
                }
            }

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
    <title>Edit Course</title>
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
    <h2>Edit Course</h2>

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
               value="<?= i($course['course_name']) ?>">
        <br><br>

        <label for="description">Description</label>
        <textarea id="description" name="description" rows="3"><?= i($course['description'] ?? '') ?></textarea>
        <br><br>

        <label for="level">Level</label>
        <input type="text" id="level" name="level"
               value="<?= i($course['level'] ?? '') ?>">
        <br><br>

        <label for="duration_weeks">Duration (weeks)</label>
        <input type="number" id="duration_weeks" name="duration_weeks"
               min="1" value="<?= i($course['duration_weeks'] ?? '') ?>">
        <br><br>

        <?php if (!empty($oldImage)): ?>
            <p>Current image:</p>
            <img src="uploads/<?= rawurlencode($oldImage) ?>"
                 alt="<?= i($course['course_name']) ?>" width="150">
            <br><br>
        <?php endif; ?>

        <label for="file">New image (JPG, PNG or WEBP, maximum 2 MB)</label>
        <input type="file" id="file" name="file"
               accept="image/jpeg,image/png,image/webp">
        <br><br>

        <button type="submit">Save changes</button>
        <a href="index.php">Cancel</a>
    </form>
</main>
</body>
</html>