<?php
session_start();
include 'db_config.php';

// Fixed admin only
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: login.php?role=admin");
    exit();
}

// Handle approve/reject actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'], $_POST['request_id'])) {
    $action = $_POST['action'];
    $request_id = (int)$_POST['request_id'];

    // Load request + student
    $req_sql = "SELECT r.id, r.student_id, r.status, u.role as user_role
                FROM cr_requests r
                JOIN users u ON u.id = r.student_id
                WHERE r.id = ?";
    $req_stmt = $conn->prepare($req_sql);
    $req_stmt->bind_param("i", $request_id);
    $req_stmt->execute();
    $req = $req_stmt->get_result()->fetch_assoc();

    if (!$req) {
        $_SESSION['admin_error'] = "Request not found.";
        header("Location: admin_dashboard.php");
        exit();
    }

    if ($req['status'] !== 'pending') {
        $_SESSION['admin_error'] = "This request has already been reviewed.";
        header("Location: admin_dashboard.php");
        exit();
    }

    if ($action === 'approve') {
        // Approve request + promote student to CR
        $conn->begin_transaction();
        try {
            $up1 = $conn->prepare("UPDATE cr_requests SET status='approved', reviewed_at=NOW(), reviewed_by='admin' WHERE id=?");
            $up1->bind_param("i", $request_id);
            $up1->execute();

            $up2 = $conn->prepare("UPDATE users SET role='cr' WHERE id=? AND role='student'");
            $up2->bind_param("i", $req['student_id']);
            $up2->execute();

            $conn->commit();
            $_SESSION['admin_success'] = "CR request approved. Student is now a CR.";
        } catch (Throwable $e) {
            $conn->rollback();
            $_SESSION['admin_error'] = "Failed to approve request: " . $e->getMessage();
        }
    } elseif ($action === 'reject') {
        $reason = isset($_POST['reason']) ? trim($_POST['reason']) : null;
        $rej_sql = "UPDATE cr_requests SET status='rejected', reviewed_at=NOW(), reviewed_by='admin', admin_note=? WHERE id=?";
        $rej_stmt = $conn->prepare($rej_sql);
        $rej_stmt->bind_param("si", $reason, $request_id);
        $rej_stmt->execute();
        $_SESSION['admin_success'] = "CR request rejected.";
    } else {
        $_SESSION['admin_error'] = "Invalid action.";
    }

    header("Location: admin_dashboard.php");
    exit();
}

// Fetch pending requests
$pending_sql = "SELECT r.*, u.name, u.email, u.student_id, u.department, u.batch, u.section
                FROM cr_requests r
                JOIN users u ON u.id = r.student_id
                WHERE r.status = 'pending'
                ORDER BY r.requested_at ASC";
$pending = $conn->query($pending_sql)->fetch_all(MYSQLI_ASSOC);

// Fetch recent reviewed
$reviewed_sql = "SELECT r.*, u.name, u.email, u.student_id, u.department, u.batch, u.section
                 FROM cr_requests r
                 JOIN users u ON u.id = r.student_id
                 WHERE r.status IN ('approved','rejected')
                 ORDER BY r.reviewed_at DESC
                 LIMIT 10";
$reviewed = $conn->query($reviewed_sql)->fetch_all(MYSQLI_ASSOC);
?>

<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Admin Dashboard - FocusBridge</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link href="https://cdn.jsdelivr.net/npm/remixicon/fonts/remixicon.css" rel="stylesheet" />
    <style>
        body { font-family: Inter, system-ui, -apple-system, Segoe UI, Roboto, Arial, sans-serif; background: #f8fafc; }
        .hero { background: linear-gradient(135deg, #111827, #1f2937); color: #fff; padding: 40px 0; margin-bottom: 24px; }
        .card { border: none; border-radius: 14px; box-shadow: 0 4px 10px rgba(0,0,0,0.06); }
        .badge-soft { background: #eef2ff; color: #3730a3; }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm">
        <div class="container">
            <a class="navbar-brand fw-bold" href="admin_dashboard.php">FocusBridge Admin</a>
            <div class="ms-auto">
                <a class="btn btn-outline-secondary me-2" href="identify.php">Role Picker</a>
                <a class="btn btn-danger" href="logout.php">Logout</a>
            </div>
        </div>
    </nav>

    <section class="hero">
        <div class="container">
            <h1 class="h3 mb-2">CR Requests</h1>
            <p class="mb-0 text-white-50">Approve or reject Class Representative requests. Admin has no other features.</p>
        </div>
    </section>

    <main class="container pb-5">
        <?php if (isset($_SESSION['admin_success'])): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($_SESSION['admin_success']); unset($_SESSION['admin_success']); ?></div>
        <?php endif; ?>
        <?php if (isset($_SESSION['admin_error'])): ?>
            <div class="alert alert-danger"><?php echo htmlspecialchars($_SESSION['admin_error']); unset($_SESSION['admin_error']); ?></div>
        <?php endif; ?>

        <div class="row g-4">
            <div class="col-lg-7">
                <div class="card">
                    <div class="card-header bg-white">
                        <div class="d-flex align-items-center justify-content-between">
                            <h5 class="mb-0"><i class="ri-inbox-line me-2"></i>Pending Requests</h5>
                            <span class="badge badge-soft"><?php echo count($pending); ?> pending</span>
                        </div>
                    </div>
                    <div class="card-body">
                        <?php if (empty($pending)): ?>
                            <div class="text-muted">No pending requests right now.</div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table align-middle">
                                    <thead>
                                        <tr>
                                            <th>Student</th>
                                            <th>Dept/Batch/Sec</th>
                                            <th>Requested</th>
                                            <th class="text-end">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($pending as $r): ?>
                                            <tr>
                                                <td>
                                                    <div class="fw-semibold"><?php echo htmlspecialchars($r['name']); ?></div>
                                                    <div class="text-muted small"><?php echo htmlspecialchars($r['email']); ?> · <?php echo htmlspecialchars($r['student_id']); ?></div>
                                                </td>
                                                <td class="small">
                                                    <?php echo htmlspecialchars($r['department'] ?? ''); ?> /
                                                    <?php echo htmlspecialchars($r['batch'] ?? ''); ?> /
                                                    <?php echo htmlspecialchars($r['section'] ?? ''); ?>
                                                </td>
                                                <td class="small text-muted"><?php echo htmlspecialchars($r['requested_at']); ?></td>
                                                <td class="text-end">
                                                    <form method="POST" class="d-inline">
                                                        <input type="hidden" name="request_id" value="<?php echo (int)$r['id']; ?>">
                                                        <input type="hidden" name="action" value="approve">
                                                        <button class="btn btn-sm btn-success" type="submit">
                                                            <i class="ri-check-line me-1"></i>Approve
                                                        </button>
                                                    </form>
                                                    <button class="btn btn-sm btn-outline-danger" type="button"
                                                            data-bs-toggle="modal"
                                                            data-bs-target="#rejectModal"
                                                            data-request-id="<?php echo (int)$r['id']; ?>">
                                                        <i class="ri-close-line me-1"></i>Reject
                                                    </button>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="card">
                    <div class="card-header bg-white">
                        <h5 class="mb-0"><i class="ri-history-line me-2"></i>Recently Reviewed</h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($reviewed)): ?>
                            <div class="text-muted">No reviewed requests yet.</div>
                        <?php else: ?>
                            <div class="list-group list-group-flush">
                                <?php foreach ($reviewed as $r): ?>
                                    <div class="list-group-item">
                                        <div class="d-flex justify-content-between align-items-start">
                                            <div>
                                                <div class="fw-semibold"><?php echo htmlspecialchars($r['name']); ?></div>
                                                <div class="text-muted small"><?php echo htmlspecialchars($r['department'] ?? ''); ?> / <?php echo htmlspecialchars($r['batch'] ?? ''); ?> / <?php echo htmlspecialchars($r['section'] ?? ''); ?></div>
                                            </div>
                                            <span class="badge bg-<?php echo $r['status'] === 'approved' ? 'success' : 'danger'; ?>">
                                                <?php echo htmlspecialchars(ucfirst($r['status'])); ?>
                                            </span>
                                        </div>
                                        <div class="text-muted small mt-1">Reviewed: <?php echo htmlspecialchars($r['reviewed_at']); ?></div>
                                        <?php if (!empty($r['admin_note'])): ?>
                                            <div class="small mt-2"><span class="text-muted">Note:</span> <?php echo htmlspecialchars($r['admin_note']); ?></div>
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- Reject Modal -->
    <div class="modal fade" id="rejectModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST">
                    <div class="modal-header">
                        <h5 class="modal-title"><i class="ri-close-line me-2"></i>Reject CR Request</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="request_id" id="rejectRequestId" value="">
                        <input type="hidden" name="action" value="reject">
                        <div class="mb-3">
                            <label class="form-label">Reason (optional)</label>
                            <textarea name="reason" class="form-control" rows="3" placeholder="Why are you rejecting this request?"></textarea>
                        </div>
                        <div class="alert alert-warning mb-0">
                            This will keep the student in the Student Dashboard on next login.
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-danger">Reject</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const rejectModal = document.getElementById('rejectModal');
        rejectModal.addEventListener('show.bs.modal', (event) => {
            const button = event.relatedTarget;
            const requestId = button.getAttribute('data-request-id');
            document.getElementById('rejectRequestId').value = requestId;
        });
    </script>
</body>
</html>


