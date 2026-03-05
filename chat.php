<?php
session_start();
include 'db_config.php';
include 'helper_functions.php';

// Only students and CRs can access chat
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['user_role'], ['student','cr'], true)) {
    header("Location: login.php");
    exit();
}

$user_id   = $_SESSION['user_id'];
$user_name = isset($_SESSION['user_name']) ? $_SESSION['user_name'] : $_SESSION['user_email'];
$user_role = $_SESSION['user_role'];

// Get user's academic info (department/batch/section)
$user_info = getUserInfo($conn, $user_id);
if (!$user_info || !$user_info['department'] || !$user_info['batch'] || !$user_info['section']) {
    // If academic info is missing, do not allow chat (no group to attach to)
    $_SESSION['chat_error'] = "Chat is only available for users with department, batch and section set.";
    header("Location: " . ($user_role === 'cr' ? 'CR_dashboard.php' : 'student_dashboard.php'));
    exit();
}

$department = $user_info['department'];
$batch      = $user_info['batch'];
$section    = $user_info['section'];

// Handle new message submit
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['message_text'])) {
    $message_text = trim($_POST['message_text']);

    if ($message_text !== '') {
        $sql = "INSERT INTO messages (sender_id, sender_name, sender_role, department, batch, section, message_text, created_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, NOW())";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param(
            "issssss",
            $user_id,
            $user_name,
            $user_role,
            $department,
            $batch,
            $section,
            $message_text
        );
        $stmt->execute();
    }

    header("Location: chat.php");
    exit();
}

// Fetch recent messages for this department/batch/section
// Fetch recent messages for this department/batch/section
$messages_sql = "SELECT id, sender_id, sender_name, sender_role, message_text, created_at
                 FROM messages
                 WHERE department = ? AND batch = ? AND section = ?
                 ORDER BY created_at ASC, id ASC";
$messages_stmt = $conn->prepare($messages_sql);
$messages_stmt->bind_param("sss", $department, $batch, $section);
$messages_stmt->execute();
$messages = $messages_stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Mark all messages from this class as read for the current user (except their own)
// so unread counts clear when chat is opened.
$mark_sql = "INSERT IGNORE INTO message_reads (message_id, user_id, read_at)
             SELECT m.id, ?, NOW()
             FROM messages m
             LEFT JOIN message_reads mr ON mr.message_id = m.id AND mr.user_id = ?
             WHERE m.department = ? AND m.batch = ? AND m.section = ?
               AND m.sender_id <> ?
               AND mr.message_id IS NULL";
$mark_stmt = $conn->prepare($mark_sql);
$mark_stmt->bind_param("iisssi", $user_id, $user_id, $department, $batch, $section, $user_id);
$mark_stmt->execute();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chat - FocusBridge</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link href="https://cdn.jsdelivr.net/npm/remixicon/fonts/remixicon.css" rel="stylesheet" />
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background-color: #f8fafc;
        }
        .chat-wrapper {
            max-width: 900px;
            margin: 40px auto;
        }
        .chat-card {
            border-radius: 16px;
            box-shadow: 0 4px 10px rgba(0,0,0,0.06);
            border: none;
            overflow: hidden;
        }
        .chat-header {
            background: linear-gradient(135deg, #10b981, #34d399);
            color: white;
        }
        .chat-messages {
            height: 420px;
            overflow-y: auto;
            padding: 20px;
            background-color: #eff6ff;
        }
        .message-row {
            margin-bottom: 12px;
        }
        .message-bubble {
            display: inline-block;
            padding: 10px 14px;
            border-radius: 14px;
            max-width: 80%;
        }
        .message-self .message-bubble {
            background-color: #4f46e5;
            color: white;
            border-bottom-right-radius: 4px;
        }
        .message-other .message-bubble {
            background-color: white;
            color: #111827;
            border-bottom-left-radius: 4px;
        }
        .message-meta {
            font-size: 0.75rem;
            color: #6b7280;
        }
        .sender-name {
            font-weight: 600;
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm">
        <div class="container">
            <a class="navbar-brand fw-bold" href="<?php echo $user_role === 'cr' ? 'CR_dashboard.php' : 'student_dashboard.php'; ?>">
                <i class="ri-graduation-cap-line me-2"></i>Focus Bridge
            </a>
            <div class="ms-auto">
                <span class="me-3 text-muted">
                    <i class="ri-user-3-line me-1"></i><?php echo htmlspecialchars($user_name); ?>
                </span>
                <a class="btn btn-outline-secondary btn-sm me-2" href="<?php echo $user_role === 'cr' ? 'CR_dashboard.php' : 'student_dashboard.php'; ?>">
                    <i class="ri-arrow-left-line me-1"></i>Dashboard
                </a>
                <a class="btn btn-danger btn-sm" href="logout.php">
                    <i class="ri-logout-box-line me-1"></i>Logout
                </a>
            </div>
        </div>
    </nav>

    <main class="chat-wrapper">
        <div class="card chat-card">
            <div class="card-header chat-header d-flex justify-content-between align-items-center">
                <div>
                    <h5 class="mb-0"><i class="ri-message-3-line me-2"></i>Class Chat</h5>
                    <small>
                        <?php echo htmlspecialchars($department . ' / Batch ' . $batch . ' / Section ' . $section); ?>
                    </small>
                </div>
                <span class="badge bg-light text-dark">
                    <?php echo $user_role === 'cr' ? 'You are CR' : 'You are Student'; ?>
                </span>
            </div>
            <div class="chat-messages" id="chatMessages">
                <?php if (empty($messages)): ?>
                    <div class="text-center text-muted mt-5">
                        <i class="ri-message-2-line fs-1 mb-3 d-block"></i>
                        <p>No messages yet. Start the conversation!</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($messages as $msg): ?>
                        <?php
                        $is_self = ($msg['sender_id'] == $user_id);
                        $row_class = $is_self ? 'text-end message-self' : 'text-start message-other';
                        ?>
                        <div class="message-row <?php echo $row_class; ?>">
                            <div class="message-bubble">
                                <!-- Chat list: show username of the person who sent the message -->
                                <div class="sender-name">
                                    <?php echo htmlspecialchars($msg['sender_name']); ?>
                                    <?php if ($msg['sender_role'] === 'cr'): ?>
                                        <span class="badge bg-success bg-opacity-75 ms-1">CR</span>
                                    <?php endif; ?>
                                </div>
                                <div class="message-text">
                                    <?php echo nl2br(htmlspecialchars($msg['message_text'])); ?>
                                </div>
                                <div class="message-meta mt-1">
                                    <?php echo date('M j, Y g:i A', strtotime($msg['created_at'])); ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            <div class="card-footer bg-white">
                <form method="POST" class="d-flex gap-2">
                    <textarea
                        name="message_text"
                        class="form-control"
                        rows="1"
                        placeholder="Type your message..."
                        required
                    ></textarea>
                    <button type="submit" class="btn btn-primary">
                        <i class="ri-send-plane-2-line"></i>
                    </button>
                </form>
            </div>
        </div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Scroll to bottom on load
        const chat = document.getElementById('chatMessages');
        if (chat) {
            chat.scrollTop = chat.scrollHeight;
        }
    </script>
</body>
</html>


