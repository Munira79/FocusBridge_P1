<?php
session_start();
include 'db_config.php';

// Only students (and CRs, who are also students) can submit assignments
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['user_role'], ['student', 'cr'], true)) {
    header("Location: login.php");
    exit();
}

$user_id   = $_SESSION['user_id'];
$user_role = $_SESSION['user_role'];

// Assignment id from query string
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: view_assignments.php");
    exit();
}

$assignment_id = (int) $_GET['id'];

// Verify that this assignment is visible to this student (matches department/batch/section)
$assignment_sql = "SELECT a.*
                   FROM assignments a
                   INNER JOIN assignment_targets at ON at.assignment_id = a.id
                   INNER JOIN users u ON u.id = ?
                   WHERE a.id = ?
                     AND at.department = u.department
                     AND at.batch = u.batch
                     AND at.section = u.section";
$assignment_stmt = $conn->prepare($assignment_sql);
$assignment_stmt->bind_param("ii", $user_id, $assignment_id);
$assignment_stmt->execute();
$assignment = $assignment_stmt->get_result()->fetch_assoc();

if (!$assignment) {
    // Assignment not found or not for this student's class
    header("Location: view_assignments.php");
    exit();
}

$error = '';
$success = '';

// Handle submission upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'submit_assignment') {
    if (isset($_FILES['submission_file']) && $_FILES['submission_file']['error'] === 0) {
        $file      = $_FILES['submission_file'];
        $file_name = $file['name'];
        $file_tmp  = $file['tmp_name'];
        $file_size = $file['size'];
        $file_type = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

        // Allow common document types
        $allowed_types = ['pdf', 'doc', 'docx', 'txt'];

        if (!in_array($file_type, $allowed_types, true)) {
            $error = "Invalid file type. Allowed types: " . implode(', ', $allowed_types);
        } else {
            // Create upload directory if needed
            $upload_dir = 'uploads/assignment_submissions/';
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }

            $unique_filename = uniqid() . '_' . $file_name;
            $file_path       = $upload_dir . $unique_filename;

            if (move_uploaded_file($file_tmp, $file_path)) {
                // Insert or update submission for this assignment + student
                $sql = "INSERT INTO assignment_submissions (assignment_id, student_id, file_path, file_name, file_type, file_size, submitted_at)
                        VALUES (?, ?, ?, ?, ?, ?, NOW())
                        ON DUPLICATE KEY UPDATE
                            file_path = VALUES(file_path),
                            file_name = VALUES(file_name),
                            file_type = VALUES(file_type),
                            file_size = VALUES(file_size),
                            submitted_at = VALUES(submitted_at)";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("iisssi", $assignment_id, $user_id, $file_path, $file_name, $file_type, $file_size);

                if ($stmt->execute()) {
                    $success = "Assignment submitted successfully.";
                } else {
                    $error = "Failed to save submission. Please try again.";
                }
            } else {
                $error = "Failed to upload file. Please try again.";
            }
        }
    } else {
        $error = "Please choose a file to upload.";
    }
}

// Fetch any existing submission for this assignment and student
$submission_sql = "SELECT * FROM assignment_submissions WHERE assignment_id = ? AND student_id = ?";
$submission_stmt = $conn->prepare($submission_sql);
$submission_stmt->bind_param("ii", $assignment_id, $user_id);
$submission_stmt->execute();
$submission = $submission_stmt->get_result()->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Submit Assignment - FocusBridge</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link href="https://cdn.jsdelivr.net/npm/remixicon/fonts/remixicon.css" rel="stylesheet" />
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background-color: #f8fafc;
        }
        .wrapper {
            max-width: 900px;
            margin: 40px auto;
        }
        .card {
            border-radius: 16px;
            border: none;
            box-shadow: 0 4px 10px rgba(0,0,0,0.06);
        }
        .badge-submitted {
            background-color: #22c55e;
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm">
        <div class="container">
            <a class="navbar-brand fw-bold" href="student_dashboard.php">
                <i class="ri-graduation-cap-line me-2"></i>Focus Bridge
            </a>
            <div class="ms-auto">
                <a href="view_assignments.php" class="btn btn-outline-secondary btn-sm me-2">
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
                    Submit Assignment
                </h5>
            </div>
            <div class="card-body">
                <h6 class="fw-bold mb-1"><?php echo htmlspecialchars($assignment['title']); ?></h6>
                <p class="text-muted mb-2"><?php echo htmlspecialchars($assignment['subject']); ?></p>
                <?php if (!empty($assignment['description'])): ?>
                    <p class="text-muted small mb-2"><?php echo htmlspecialchars($assignment['description']); ?></p>
                <?php endif; ?>
                <div class="small text-muted mb-2">
                    <strong>Due Date:</strong>
                    <?php echo date('M j, Y', strtotime($assignment['due_date'])); ?>
                    &nbsp;|&nbsp;
                    <strong>Max Marks:</strong> <?php echo (int)$assignment['max_marks']; ?>
                </div>
                <?php if ($submission): ?>
                    <div class="alert alert-success py-2 d-flex justify-content-between align-items-center">
                        <div>
                            <span class="badge badge-submitted me-2">Submitted</span>
                            <small>Your last submission:</small>
                            <strong><?php echo htmlspecialchars($submission['file_name']); ?></strong>
                        </div>
                        <small class="text-muted">
                            <?php echo date('M j, Y g:i A', strtotime($submission['submitted_at'])); ?>
                        </small>
                    </div>
                <?php else: ?>
                    <div class="alert alert-info py-2">
                        You have not submitted this assignment yet.
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="card">
            <div class="card-header bg-white">
                <h6 class="mb-0"><i class="ri-upload-line me-2"></i>Upload Your Work</h6>
            </div>
            <div class="card-body">
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>
                <?php if ($success): ?>
                    <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
                <?php endif; ?>

                <form method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="action" value="submit_assignment">
                    <div class="mb-3">
                        <label for="submission_file" class="form-label">Assignment File</label>
                        <input type="file" class="form-control" id="submission_file" name="submission_file" required>
                        <div class="form-text">Allowed file types: PDF, DOC, DOCX, TXT</div>
                    </div>
                    <button type="submit" class="btn btn-primary">
                        <i class="ri-upload-line me-1"></i>
                        <?php echo $submission ? 'Resubmit Assignment' : 'Submit Assignment'; ?>
                    </button>
                </form>
            </div>
        </div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>


