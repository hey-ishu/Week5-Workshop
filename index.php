<?php
require __DIR__ . '/session_config.php';
require_once 'function.php';
require __DIR__ . '/connect.php';

$stmt = $pdo->prepare(
    'SELECT course_id, course_name, description, level, duration_weeks, course_image
     FROM Courses
     ORDER BY course_id DESC'
);
$stmt->execute();
$rows = $stmt->fetchAll();

// Same shape as the old array, so function.php still works
$Courses = [];
foreach ($rows as $row) {
    $Courses[] = [
        "id" => $row['course_id'],
        "title" => $row['course_name'],
        "description" => $row['description'] ?? '',
        "image" => $row['course_image'] ?? '',
        "alt" => $row['course_name'],
        "category" => [
            "Level" => $row['level'] ?? '',
            "Length" => $row['duration_weeks'] . " weeks"
        ]
    ];
}

// Task 4 - Using reusable functions
$beginnerCourses = getCoursesByLevel($Courses, "Beginner");
$courseSummaries = getCourseSummaries($Courses);
$totalWeeks = getTotalWeeks($Courses);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Study Corner</title>
    <link rel="stylesheet" href="style.css">
</head>

<body>
    <header>
        <h1>Study Corner</h1>
        <nav>
          <a href="#courses">Courses</a>
          <a href="#media">Media</a>
          <a href="#tips">Tips</a>
          <a href="add.php">Add Course</a>
            <?php if (isset($_SESSION['user_id'])): ?>
                <a href="logout.php">Logout</a>
            <?php else: ?>
                <a href="login.php">Login</a>
                <a href="register.php">Register</a>
            <?php endif; ?>
        </nav>
    </header>

    <div class="layout">

     <main>
      <!-- Courses Section -->
      <section id="courses">
        <h2>Courses</h2>

        <div class="click">
            <?php if (!$Courses): ?>
              <p>No records found.</p>
            <?php endif; ?>

            <?php foreach ($Courses as $course): ?>
              <article>
                <?php if ($course["image"] !== ''): ?>
                  <img src="uploads/<?= rawurlencode($course["image"]) ?>"
                       alt="<?= i($course["alt"]) ?>">
                <?php endif; ?>
                <h3><?= i($course["title"]) ?></h3>
                <p><?= i($course["description"]) ?></p>
                <p>Level: <?= i($course["category"]["Level"]) ?></p>
                <p>Length: <?= i($course["category"]["Length"]) ?></p>

                <a href="edit.php?id=<?= (int) $course["id"] ?>">Edit</a>
                <a href="delete.php?id=<?= (int) $course["id"] ?>">Delete</a>
              </article>
            <?php endforeach; ?>
        </div>
      </section>

      <!-- Task 3.1 - Beginner Courses -->
      <section>
        <h2>Beginner Courses</h2>
        <div class="click">
          <?php if (!$beginnerCourses): ?>
            <p>No beginner courses found.</p>
          <?php endif; ?>

          <?php foreach ($beginnerCourses as $course): ?>
            <article>
              <?php if ($course["image"] !== ''): ?>
                <img src="uploads/<?= rawurlencode($course["image"]) ?>"
                     alt="<?= i($course["alt"]) ?>">
              <?php endif; ?>
              <h3><?= i($course["title"]) ?></h3>
              <p><?= i($course["description"]) ?></p>
              <p>Level: <?= i($course["category"]["Level"]) ?></p>
              <p>Length: <?= i($course["category"]["Length"]) ?></p>

              <a href="edit.php?id=<?= (int) $course["id"] ?>">Edit</a>
              <a href="delete.php?id=<?= (int) $course["id"] ?>">Delete</a>
            </article>
          <?php endforeach; ?>
        </div>
      </section>

      <!-- Task 3.2 - Course at a Glance -->
      <section>
        <h2>Course at a glance</h2>
        <ul>
          <?php foreach ($courseSummaries as $summary): ?>
            <li><?= i($summary) ?></li>
          <?php endforeach; ?>
        </ul>
      </section>

      <!-- Task 3.3 - Total Study Time -->
      <section>
        <h2>Total Study Time</h2>
        <p>Total study time: <?= i($totalWeeks) ?> weeks</p>
      </section>

      <!-- Media Section -->
      <section id="media">
        <h2>Watch and listen</h2>
        <figure>
          <video controls preload="metadata" poster="webdep.jpg">
            <source src="intro.mp4" type="video/mp4">
          </video>
          <figcaption>
            Video: introduction to the course.
          </figcaption>
        </figure>
      </section>

      <!-- Study Tips Section -->
      <section id="tips">
        <h2>Study tips</h2>
        <ul>
          <li>Study in 35-minute blocks.</li>
          <li>Study hard.</li>
          <li>Stop Doomscrolling</li>
          <li>Drink Enough Water</li>
        </ul>
        <a href="https://www.w3schools.com/" target="_blank">
          More resources
        </a>
      </section>
     </main>

     <!-- Announcements Section -->
     <aside>
       <h2>Announcements</h2>
       <div class="announcement">
         <h3>Reminder</h3>
         <p>Stay consistent with your daily learning goals.</p>
       </div>
       <div class="announcement">
         <h3>New Update</h3>
         <p>Fresh study resources are now available. Explore them today.</p>
       </div>
       <div class="announcement">
         <h3>Keep Learning!</h3>
         <p>Every day is a new opportunity to learn something better.</p>
       </div>
     </aside>
    </div>

    <!-- Footer -->
    <footer>
      <p>&copy; 2026 Study Corner</p>
    </footer>

</body>
</html>