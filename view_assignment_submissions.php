<?php
session_start();
include 'db_config.php';

// Only teachers can view submissions
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'teacher') {
    header("Location: login.php?role=teacher");
    exit();
}

$teacher_id = $_SESSION['user_id'];

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: assignment_upload.php");
    exit();
}

$assignment_id = (int) $_GET['id'];

// Verify this assignment belongs to the logged-in teacher
$assignment_sql = "SELECT * FROM assignments WHERE id = ? AND uploaded_by = ?";
$assignment_stmt = $conn->prepare($assignment_sql);
$assignment_stmt->bind_param("ii", $assignment_id, $teacher_id);
$assignment_stmt->execute();
$assignment = $assignment_stmt->get_result()->fetch_assoc();

if (!$assignment) {
    header("Location: assignment_upload.php");
    exit();
}

// Fetch submissions for this assignment with student names
$submissions_sql = "SELECT s.*, u.name AS student_name, u.student_id AS student_roll
                    FROM assignment_submissions s
                    JOIN users u ON u.id = s.student_id
                    WHERE s.assignment_id = ?
                    ORDER BY s.submitted_at DESC";
$submissions_stmt = $conn->prepare($submissions_sql);
$submissions_stmt->bind_param("i", $assignment_id);
$submissions_stmt->execute();
$submissions = $submissions_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Assignment Submissions - FocusBridge</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/remixicon/fonts/remixicon.css" rel="stylesheet">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background-color: #f8fafc;
        }
        .wrapper {
            max-width: 1100px;
            margin: 40px auto;
        }
        .card {
            border-radius: 16px;
            border: none;
            box-shadow: 0 4px 10px rgba(0,0,0,0.06);
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm">
        <div class="container">
            <a class="navbar-brand fw-bold" href="teacher_dashboard.php">
                <i class="ri-graduation-cap-line me-2"></i>FocusBridge
            </a>
            <div class="ms-auto">
                <a href="assignment_upload.php" class="btn btn-outline-secondary btn-sm me-2">
                    <i class="ri-arrow-left-line me-1"></i>Back to Assignments
                </a>
                <a href="logout.php" class="btn btn-danger btn-sm">
                    <i class="ri-logout-box-line me-1"></i>Logout
                </a>
            </div>
        </div>
    </nav>

    <main class="wrapper">
        <div class="card mb-4">
            <div class="card-header bg-white">
                <h5 class="mb-0">
                    <i class="ri-file-text-line me-2"></i>
                    Submissions for: <?php echo htmlspecialchars($assignment['title']); ?>
                </h5>
            </div>
            <div class="card-body">
                <div class="mb-2">
                    <strong>Subject:</strong>
                    <?php echo htmlspecialchars($assignment['subject']); ?>
                </div>
                <div class="mb-1 text-muted small">
                    <strong>Due Date:</strong>
                    <?php echo date('M j, Y', strtotime($assignment['due_date'])); ?>
                    &nbsp;|&nbsp;
                    <strong>Max Marks:</strong> <?php echo (int) $assignment['max_marks']; ?>
                </div>
                <?php if (!empty($assignment['description'])): ?>
                    <p class="text-muted small mb-0">
                        <?php echo htmlspecialchars($assignment['description']); ?>
                    </p>
                <?php endif; ?>
            </div>
        </div>

        <div class="card">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <h6 class="mb-0"><i class="ri-user-line me-2"></i>Student Submissions</h6>
                <span class="text-muted small">
                    Total: <?php echo count($submissions); ?>
                </span>
            </div>
            <div class="card-body">
                <?php if (empty($submissions)): ?>
                    <div class="text-center text-muted py-4">
                        <i class="ri-inbox-line fs-1 mb-3 d-block"></i>
                        <p class="mb-0">No submissions received yet.</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>#</th>
                                    <th>Student Name</th>
                                    <th>Student ID</th>
                                    <th>File</th>
                                    <th>Size</th>
                                    <th>Submitted At</th>
                                    <th>Download</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $i = 1; ?>
                                <?php foreach ($submissions as $submission): ?>
                                    <tr>
                                        <td><?php echo $i++; ?></td>
                                        <td><?php echo htmlspecialchars($submission['student_name']); ?></td>
                                        <td><?php echo htmlspecialchars($submission['student_roll']); ?></td>
                                        <td><?php echo htmlspecialchars($submission['file_name']); ?></td>
                                        <td><?php echo number_format($submission['file_size'] / 1024, 1); ?> KB</td>
                                        <td><?php echo date('M j, Y g:i A', strtotime($submission['submitted_at'])); ?></td>
                                        <td>
                                            <a href="<?php echo htmlspecialchars($submission['file_path']); ?>" class="btn btn-sm btn-outline-primary" download>
                                                <i class="ri-download-line"></i>
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>


