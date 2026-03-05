<?php
session_start();
include 'db_config.php';

if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'teacher') {
    header("Location: login.php?role=teacher");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['set_context'])) {
    $department = isset($_POST['department']) ? trim($_POST['department']) : '';
    $batch = isset($_POST['batch']) ? trim($_POST['batch']) : '';
    $section = isset($_POST['section']) ? trim($_POST['section']) : '';

    if ($department === '' || $batch === '' || $section === '') {
        $_SESSION['ctx_error'] = "Please select department, batch, and section.";
        header("Location: teacher_select_context.php");
        exit();
    }

    $_SESSION['teacher_department'] = $department;
    $_SESSION['teacher_batch'] = $batch;
    $_SESSION['teacher_section'] = $section;

    header("Location: teacher_dashboard.php");
    exit();
}

$current_department = $_SESSION['teacher_department'] ?? '';
$current_batch = $_SESSION['teacher_batch'] ?? '';
$current_section = $_SESSION['teacher_section'] ?? '';
?>

<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Select Teaching Context - FocusBridge</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link href="https://cdn.jsdelivr.net/npm/remixicon/fonts/remixicon.css" rel="stylesheet" />
    <style>
        body { font-family: Inter, system-ui, -apple-system, Segoe UI, Roboto, Arial, sans-serif; background: #f8fafc; }
        .card { border: none; border-radius: 16px; box-shadow: 0 4px 10px rgba(0,0,0,0.06); }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm">
        <div class="container">
            <a class="navbar-brand fw-bold" href="teacher_dashboard.php">FocusBridge</a>
            <div class="ms-auto">
                <a class="btn btn-danger" href="logout.php">Logout</a>
            </div>
        </div>
    </nav>

    <main class="container py-5">
        <div class="row justify-content-center">
            <div class="col-lg-7">
                <div class="card p-4">
                    <h3 class="mb-2"><i class="ri-map-pin-user-line me-2"></i>Select Department / Batch / Section</h3>
                    <p class="text-muted mb-4">This sets your active class context (used for attendance and quick defaults).</p>

                    <?php if (isset($_SESSION['ctx_error'])): ?>
                        <div class="alert alert-danger"><?php echo htmlspecialchars($_SESSION['ctx_error']); unset($_SESSION['ctx_error']); ?></div>
                    <?php endif; ?>

                    <form method="POST">
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label">Department</label>
                                <select class="form-select" name="department" required>
                                    <option value="">Select</option>
                                    <?php
                                    $depts = ['CSE','ECE','EEE','ME','CE','IT','AE','CHE','BT','Other'];
                                    foreach ($depts as $d) {
                                        $sel = ($current_department === $d) ? 'selected' : '';
                                        echo "<option value=\"" . htmlspecialchars($d) . "\" $sel>" . htmlspecialchars($d) . "</option>";
                                    }
                                    ?>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Batch</label>
                                <select class="form-select" name="batch" required>
                                    <option value="">Select</option>
                                    <?php
                                    for ($i = 50; $i <= 100; $i++) {
                                        $sel = ((string)$current_batch === (string)$i) ? 'selected' : '';
                                        echo "<option value=\"$i\" $sel>$i</option>";
                                    }
                                    ?>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Section</label>
                                <select class="form-select" name="section" required>
                                    <option value="">Select</option>
                                    <?php
                                    $secs = ['A','B','C','D','E','F','G','H','I','J','Other'];
                                    foreach ($secs as $s) {
                                        $sel = ($current_section === $s) ? 'selected' : '';
                                        echo "<option value=\"" . htmlspecialchars($s) . "\" $sel>" . htmlspecialchars($s) . "</option>";
                                    }
                                    ?>
                                </select>
                            </div>
                        </div>

                        <div class="d-grid mt-4">
                            <button class="btn btn-primary btn-lg" type="submit" name="set_context">
                                <i class="ri-check-line me-1"></i>Continue
                            </button>
                        </div>
                    </form>

                </div>
            </div>
        </div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>


