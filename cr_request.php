<?php
session_start();
include 'db_config.php';

if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'student') {
    header("Location: login.php?role=student");
    exit();
}

$user_id = (int)$_SESSION['user_id'];

// Fetch latest request
$latest_sql = "SELECT * FROM cr_requests WHERE student_id = ? ORDER BY requested_at DESC LIMIT 1";
$latest_stmt = $conn->prepare($latest_sql);
$latest_stmt->bind_param("i", $user_id);
$latest_stmt->execute();
$latest = $latest_stmt->get_result()->fetch_assoc();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_request'])) {
    $message = isset($_POST['message']) ? trim($_POST['message']) : null;

    // Prevent duplicate pending requests
    if ($latest && $latest['status'] === 'pending') {
        $_SESSION['cr_req_error'] = "You already have a pending CR request.";
        header("Location: cr_request.php");
        exit();
    }

    $ins_sql = "INSERT INTO cr_requests (student_id, status, request_message, requested_at) VALUES (?, 'pending', ?, NOW())";
    $ins_stmt = $conn->prepare($ins_sql);
    $ins_stmt->bind_param("is", $user_id, $message);

    if ($ins_stmt->execute()) {
        $_SESSION['cr_req_success'] = "CR request submitted successfully. Please wait for admin review.";
    } else {
        $_SESSION['cr_req_error'] = "Failed to submit request. Please try again.";
    }
    header("Location: cr_request.php");
    exit();
}
?>

<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>CR Request - FocusBridge</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link href="https://cdn.jsdelivr.net/npm/remixicon/fonts/remixicon.css" rel="stylesheet" />
    <style>
        body { font-family: Inter, system-ui, -apple-system, Segoe UI, Roboto, Arial, sans-serif; background: #f8fafc; }
        .hero { background: linear-gradient(135deg, #10b981, #34d399); color: #fff; padding: 40px 0; margin-bottom: 24px; }
        .card { border: none; border-radius: 14px; box-shadow: 0 4px 10px rgba(0,0,0,0.06); }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm">
        <div class="container">
            <a class="navbar-brand fw-bold" href="student_dashboard.php">FocusBridge</a>
            <div class="ms-auto">
                <a class="btn btn-outline-secondary me-2" href="student_dashboard.php">Back</a>
                <a class="btn btn-danger" href="logout.php">Logout</a>
            </div>
        </div>
    </nav>

    <section class="hero">
        <div class="container">
            <h1 class="h3 mb-2">Request to Become CR</h1>
            <p class="mb-0 text-white-75">Submit a request to become the Class Representative for your department/batch/section.</p>
        </div>
    </section>

    <main class="container pb-5">
        <?php if (isset($_SESSION['cr_req_success'])): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($_SESSION['cr_req_success']); unset($_SESSION['cr_req_success']); ?></div>
        <?php endif; ?>
        <?php if (isset($_SESSION['cr_req_error'])): ?>
            <div class="alert alert-danger"><?php echo htmlspecialchars($_SESSION['cr_req_error']); unset($_SESSION['cr_req_error']); ?></div>
        <?php endif; ?>

        <div class="row g-4">
            <div class="col-lg-6">
                <div class="card">
                    <div class="card-header bg-white">
                        <h5 class="mb-0"><i class="ri-information-line me-2"></i>Your Request Status</h5>
                    </div>
                    <div class="card-body">
                        <?php if (!$latest): ?>
                            <div class="text-muted">You haven’t submitted any CR request yet.</div>
                        <?php else: ?>
                            <div class="mb-2">
                                <span class="badge bg-<?php
                                    echo $latest['status'] === 'pending' ? 'warning' : ($latest['status'] === 'approved' ? 'success' : 'danger');
                                ?>">
                                    <?php echo htmlspecialchars(ucfirst($latest['status'])); ?>
                                </span>
                                <span class="text-muted small ms-2">Requested: <?php echo htmlspecialchars($latest['requested_at']); ?></span>
                            </div>
                            <?php if (!empty($latest['request_message'])): ?>
                                <div class="small"><span class="text-muted">Message:</span> <?php echo htmlspecialchars($latest['request_message']); ?></div>
                            <?php endif; ?>
                            <?php if (!empty($latest['admin_note'])): ?>
                                <div class="small mt-2"><span class="text-muted">Admin note:</span> <?php echo htmlspecialchars($latest['admin_note']); ?></div>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="card">
                    <div class="card-header bg-white">
                        <h5 class="mb-0"><i class="ri-send-plane-2-line me-2"></i>Submit Request</h5>
                    </div>
                    <div class="card-body">
                        <?php if ($latest && $latest['status'] === 'pending'): ?>
                            <div class="alert alert-warning mb-0">You already have a pending request. Please wait for admin review.</div>
                        <?php else: ?>
                            <form method="POST">
                                <div class="mb-3">
                                    <label class="form-label">Message (optional)</label>
                                    <textarea class="form-control" name="message" rows="4" placeholder="Why should you be the CR?"></textarea>
                                </div>
                                <button class="btn btn-success" type="submit" name="submit_request">
                                    <i class="ri-send-plane-2-line me-1"></i>Submit CR Request
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>


