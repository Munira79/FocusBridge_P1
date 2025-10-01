<?php
require_once __DIR__ . '/common.php';
require_role('cr');
$pdo = get_db_connection();
handle_post_csrf();

$tab = $_GET['tab'] ?? 'overview';

// CRUD Handlers
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $uid = current_user()['id'];
    // Exams
    if (isset($_POST['add_exam'])) {
        $stmt = $pdo->prepare('INSERT INTO exams (subject, topic, exam_time, created_by) VALUES (?,?,?,?)');
        $stmt->execute([
            trim($_POST['subject'] ?? ''),
            trim($_POST['topic'] ?? ''),
            $_POST['exam_time'] ?? date('Y-m-d H:i:s'),
            $uid
        ]);
        header('Location: admin_dashboard.php?tab=exams'); exit;
    }
    if (isset($_POST['delete_exam'])) {
        $stmt = $pdo->prepare('DELETE FROM exams WHERE id = ? AND created_by = ?');
        $stmt->execute([(int)$_POST['id'],$uid]);
        header('Location: admin_dashboard.php?tab=exams'); exit;
    }
    // Notes
    if (isset($_POST['add_note'])) {
        $title = trim($_POST['title'] ?? '');
        $content = trim($_POST['content'] ?? '');
        $fileName = null; $filePath = null; $mime = null; $size = null;
        if (!empty($_FILES['file']['name']) && is_uploaded_file($_FILES['file']['tmp_name'])) {
            $allowed = ['application/pdf','application/msword','application/vnd.openxmlformats-officedocument.wordprocessingml.document','application/vnd.ms-powerpoint','application/vnd.openxmlformats-officedocument.presentationml.presentation','application/vnd.ms-excel','application/vnd.openxmlformats-officedocument.spreadsheetml.sheet','text/plain'];
            $mime = mime_content_type($_FILES['file']['tmp_name']);
            if (!in_array($mime, $allowed, true)) {
                $mime = 'application/octet-stream';
            }
            $safeBase = preg_replace('/[^a-zA-Z0-9-_\.]/','_', basename($_FILES['file']['name']));
            $storageDir = __DIR__ . '/uploads';
            if (!is_dir($storageDir)) { @mkdir($storageDir, 0775, true); }
            $target = $storageDir . '/' . time() . '_' . $safeBase;
            if (move_uploaded_file($_FILES['file']['tmp_name'], $target)) {
                $fileName = $safeBase;
                $filePath = basename($target); // only store basename
                $size = (int)filesize($target);
            }
        }
        $stmt = $pdo->prepare('INSERT INTO notes (title, content, file_name, file_path, mime_type, file_size, created_by) VALUES (?,?,?,?,?,?,?)');
        $stmt->execute([$title, $content, $fileName, $filePath, $mime, $size, $uid]);
        header('Location: admin_dashboard.php?tab=notes'); exit;
    }
    if (isset($_POST['delete_note'])) {
        // remove file if exists
        $find = $pdo->prepare('SELECT file_path FROM notes WHERE id = ? AND created_by = ?');
        $find->execute([(int)$_POST['id'],$uid]);
        if ($row = $find->fetch()) {
            if (!empty($row['file_path'])) {
                $p = __DIR__ . '/uploads/' . $row['file_path'];
                if (is_file($p)) { @unlink($p); }
            }
        }
        $stmt = $pdo->prepare('DELETE FROM notes WHERE id = ? AND created_by = ?');
        $stmt->execute([(int)$_POST['id'],$uid]);
        header('Location: admin_dashboard.php?tab=notes'); exit;
    }
    // Quotes
    if (isset($_POST['add_quote'])) {
        $stmt = $pdo->prepare('INSERT INTO quotes (content, created_by) VALUES (?,?)');
        $stmt->execute([trim($_POST['content'] ?? ''), $uid]);
        header('Location: admin_dashboard.php?tab=quotes'); exit;
    }
    if (isset($_POST['delete_quote'])) {
        $stmt = $pdo->prepare('DELETE FROM quotes WHERE id = ? AND created_by = ?');
        $stmt->execute([(int)$_POST['id'],$uid]);
        header('Location: admin_dashboard.php?tab=quotes'); exit;
    }
    // Notices
    if (isset($_POST['add_notice'])) {
        $stmt = $pdo->prepare('INSERT INTO notices (title, content, created_by) VALUES (?,?,?)');
        $stmt->execute([trim($_POST['title'] ?? ''), trim($_POST['content'] ?? ''), $uid]);
        header('Location: admin_dashboard.php?tab=notices'); exit;
    }
    if (isset($_POST['delete_notice'])) {
        $stmt = $pdo->prepare('DELETE FROM notices WHERE id = ? AND created_by = ?');
        $stmt->execute([(int)$_POST['id'],$uid]);
        header('Location: admin_dashboard.php?tab=notices'); exit;
    }
    // Tasks (personal)
    if (isset($_POST['add_task'])) {
        $stmt = $pdo->prepare('INSERT INTO tasks (user_id, content) VALUES (?,?)');
        $stmt->execute([$uid, trim($_POST['content'] ?? '')]);
        header('Location: admin_dashboard.php?tab=work'); exit;
    }
    if (isset($_POST['toggle_task'])) {
        $stmt = $pdo->prepare('UPDATE tasks SET is_done = 1 - is_done WHERE id = ? AND user_id = ?');
        $stmt->execute([(int)$_POST['id'],$uid]);
        header('Location: admin_dashboard.php?tab=work'); exit;
    }
    if (isset($_POST['delete_task'])) {
        $stmt = $pdo->prepare('DELETE FROM tasks WHERE id = ? AND user_id = ?');
        $stmt->execute([(int)$_POST['id'],$uid]);
        header('Location: admin_dashboard.php?tab=work'); exit;
    }
}

// Fetch data for widgets
$exams = $pdo->query('SELECT * FROM exams ORDER BY exam_time ASC')->fetchAll();
$notes = $pdo->query('SELECT n.*, u.name as author FROM notes n JOIN users u ON u.id = n.created_by ORDER BY n.created_at DESC')->fetchAll();
$quotes = $pdo->query('SELECT q.*, u.name as author FROM quotes q JOIN users u ON u.id = q.created_by ORDER BY q.created_at DESC')->fetchAll();
$notices = $pdo->query('SELECT no.*, u.name as author FROM notices no JOIN users u ON u.id = no.created_by ORDER BY no.created_at DESC')->fetchAll();
$tasksStmt = $pdo->prepare('SELECT * FROM tasks WHERE user_id = ? ORDER BY created_at DESC');
$tasksStmt->execute([current_user()['id']]);
$tasks = $tasksStmt->fetchAll();

render_header('Admin Dashboard — Focus Bridge');
?>
<div class="page container">
  <div class="hero card">
    <div style="text-align:center;max-width:800px">
      <div class="pill">Welcome back, <?php echo sanitize(current_user()['name']); ?></div>
      <h1>Admin Dashboard</h1>
      <p>Manage exams, notes, quotes, notices, and your personal work tracker.</p>
      <div class="row" style="justify-content:center">
        <a class="btn-primary" href="admin_dashboard.php?tab=exams">Exams</a>
        <a class="btn-primary" href="admin_dashboard.php?tab=notes">Notes</a>
        <a class="btn-primary" href="admin_dashboard.php?tab=quotes">Quotes</a>
        <a class="btn-primary" href="admin_dashboard.php?tab=notices">Notices</a>
        <a class="btn-primary" href="admin_dashboard.php?tab=work">Work Tracker</a>
      </div>
    </div>
  </div>

  <?php if ($tab === 'exams'): ?>
    <div class="card">
      <h3 class="section-title">Add Exam / Assignment / Tutorial</h3>
      <form method="post" class="row">
        <input type="hidden" name="csrf_token" value="<?php echo csrf_token(); ?>">
        <div class="col"><label>Subject<br><input class="input" name="subject" required></label></div>
        <div class="col"><label>Topic<br><input class="input" name="topic" required></label></div>
        <div class="col"><label>Date & Time<br><input class="input" type="datetime-local" name="exam_time" required></label></div>
        <div class="col" style="flex:0 0 auto"><button class="btn-accent" type="submit" name="add_exam">Add</button></div>
      </form>
    </div>
    <div class="card" style="margin-top:12px">
      <h3 class="section-title">Upcoming</h3>
      <table class="table">
        <thead><tr><th>Subject</th><th>Topic</th><th>Time</th><th></th></tr></thead>
        <tbody>
          <?php foreach ($exams as $e): ?>
          <tr>
            <td><?php echo sanitize($e['subject']); ?></td>
            <td><?php echo sanitize($e['topic']); ?></td>
            <td><?php echo sanitize(date('d M Y, h:i A', strtotime($e['exam_time']))); ?></td>
            <td style="text-align:right">
              <form method="post" onsubmit="return confirm('Delete this item?')" style="display:inline">
                <input type="hidden" name="csrf_token" value="<?php echo csrf_token(); ?>">
                <input type="hidden" name="id" value="<?php echo (int)$e['id']; ?>">
                <button class="btn-danger" type="submit" name="delete_exam">Delete</button>
              </form>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php elseif ($tab === 'notes'): ?>
    <div class="card">
      <h3 class="section-title">Upload Note</h3>
      <form method="post" enctype="multipart/form-data">
        <input type="hidden" name="csrf_token" value="<?php echo csrf_token(); ?>">
        <label>Title<br><input class="input" name="title" required></label>
        <label>Content<br><textarea class="input" name="content" rows="6" required></textarea></label>
        <label>Attach file (pdf/doc/ppt/xls/txt)<br><input class="input" type="file" name="file"></label>
        <div class="row" style="justify-content:flex-end"><button class="btn-accent" type="submit" name="add_note">Save</button></div>
      </form>
    </div>
    <div class="card" style="margin-top:12px">
      <h3 class="section-title">All Notes</h3>
      <div class="list">
        <?php foreach ($notes as $n): ?>
        <div class="list-item">
          <div>
            <div style="font-weight:700"><?php echo sanitize($n['title']); ?></div>
            <div style="color:var(--muted);max-width:800px;overflow:auto;max-height:150px"><?php echo nl2br(sanitize($n['content'])); ?></div>
            <div class="pill">By <?php echo sanitize($n['author']); ?> · <?php echo sanitize(date('d M Y h:i A', strtotime($n['created_at']))); ?></div>
            <?php if (!empty($n['file_path'])): ?>
              <div style="margin-top:8px">
                <a class="btn-primary" href="download.php?id=<?php echo (int)$n['id']; ?>">Download attachment</a>
                <span class="pill" style="margin-left:8px"><?php echo sanitize($n['file_name'] . ' · ' . (int)($n['file_size']/1024) . ' KB'); ?></span>
              </div>
            <?php endif; ?>
          </div>
          <form method="post" onsubmit="return confirm('Delete this note?')">
            <input type="hidden" name="csrf_token" value="<?php echo csrf_token(); ?>">
            <input type="hidden" name="id" value="<?php echo (int)$n['id']; ?>">
            <button class="btn-danger" name="delete_note">Delete</button>
          </form>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
  <?php elseif ($tab === 'quotes'): ?>
    <div class="card">
      <h3 class="section-title">Post Motivational Quote</h3>
      <form method="post">
        <input type="hidden" name="csrf_token" value="<?php echo csrf_token(); ?>">
        <label>Quote<br><textarea class="input" name="content" rows="3" required></textarea></label>
        <div class="row" style="justify-content:flex-end"><button class="btn-accent" type="submit" name="add_quote">Post</button></div>
      </form>
    </div>
    <div class="card" style="margin-top:12px">
      <h3 class="section-title">Latest Quotes</h3>
      <div class="list">
        <?php foreach ($quotes as $q): ?>
        <div class="list-item">
          <div>
            <div><?php echo nl2br(sanitize($q['content'])); ?></div>
            <div class="pill">By <?php echo sanitize($q['author']); ?> · <?php echo sanitize(date('d M Y h:i A', strtotime($q['created_at']))); ?></div>
          </div>
          <form method="post" onsubmit="return confirm('Delete this quote?')">
            <input type="hidden" name="csrf_token" value="<?php echo csrf_token(); ?>">
            <input type="hidden" name="id" value="<?php echo (int)$q['id']; ?>">
            <button class="btn-danger" name="delete_quote">Delete</button>
          </form>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
  <?php elseif ($tab === 'notices'): ?>
    <div class="card">
      <h3 class="section-title">New Notice</h3>
      <form method="post">
        <input type="hidden" name="csrf_token" value="<?php echo csrf_token(); ?>">
        <label>Title<br><input class="input" name="title" required></label>
        <label>Content<br><textarea class="input" name="content" rows="4" required></textarea></label>
        <div class="row" style="justify-content:flex-end"><button class="btn-accent" type="submit" name="add_notice">Publish</button></div>
      </form>
    </div>
    <div class="card" style="margin-top:12px">
      <h3 class="section-title">All Notices</h3>
      <div class="list">
        <?php foreach ($notices as $no): ?>
        <div class="list-item">
          <div>
            <div style="font-weight:700"><?php echo sanitize($no['title']); ?></div>
            <div style="color:var(--muted)"><?php echo nl2br(sanitize($no['content'])); ?></div>
            <div class="pill">By <?php echo sanitize($no['author']); ?> · <?php echo sanitize(date('d M Y h:i A', strtotime($no['created_at']))); ?></div>
          </div>
          <form method="post" onsubmit="return confirm('Delete this notice?')">
            <input type="hidden" name="csrf_token" value="<?php echo csrf_token(); ?>">
            <input type="hidden" name="id" value="<?php echo (int)$no['id']; ?>">
            <button class="btn-danger" name="delete_notice">Delete</button>
          </form>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
  <?php elseif ($tab === 'work'): ?>
    <div class="card">
      <h3 class="section-title">Work Tracker</h3>
      <form method="post" class="row">
        <input type="hidden" name="csrf_token" value="<?php echo csrf_token(); ?>">
        <div class="col"><input class="input" name="content" placeholder="Add a task..." required></div>
        <div class="col" style="flex:0 0 auto"><button class="btn-accent" name="add_task">Add</button></div>
      </form>
      <div class="list" style="margin-top:10px">
        <?php foreach ($tasks as $t): ?>
        <div class="list-item">
          <div>
            <div style="<?php echo $t['is_done']? 'text-decoration:line-through;color:var(--muted)':''; ?>"><?php echo sanitize($t['content']); ?></div>
            <div class="pill">Created <?php echo sanitize(date('d M Y h:i A', strtotime($t['created_at']))); ?></div>
          </div>
          <div class="row" style="flex:0 0 auto">
            <form method="post" style="display:inline">
              <input type="hidden" name="csrf_token" value="<?php echo csrf_token(); ?>">
              <input type="hidden" name="id" value="<?php echo (int)$t['id']; ?>">
              <button class="btn-primary" name="toggle_task"><?php echo $t['is_done']? 'Undo':'Done'; ?></button>
            </form>
            <form method="post" style="display:inline" onsubmit="return confirm('Delete this task?')">
              <input type="hidden" name="csrf_token" value="<?php echo csrf_token(); ?>">
              <input type="hidden" name="id" value="<?php echo (int)$t['id']; ?>">
              <button class="btn-danger" name="delete_task">Delete</button>
            </form>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
  <?php else: ?>
    <div class="grid">
      <div class="card" style="grid-column: span 6">
        <h3 class="section-title">Next 3 Events</h3>
        <div class="list">
        <?php foreach (array_slice($exams,0,3) as $e): ?>
          <div class="list-item">
            <div><strong><?php echo sanitize($e['subject']); ?></strong><div style="color:var(--muted)"><?php echo sanitize($e['topic']); ?></div></div>
            <div><?php echo sanitize(date('d M Y, h:i A', strtotime($e['exam_time']))); ?></div>
          </div>
        <?php endforeach; ?>
        </div>
      </div>
      <div class="card" style="grid-column: span 6">
        <h3 class="section-title">Recent Notices</h3>
        <div class="list">
        <?php foreach (array_slice($notices,0,3) as $no): ?>
          <div class="list-item">
            <div><strong><?php echo sanitize($no['title']); ?></strong><div style="color:var(--muted);max-width:600px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap"><?php echo sanitize($no['content']); ?></div></div>
            <div class="pill"><?php echo sanitize(date('d M', strtotime($no['created_at']))); ?></div>
          </div>
        <?php endforeach; ?>
        </div>
      </div>
      <div class="card" style="grid-column: span 12">
        <h3 class="section-title">Latest Quotes</h3>
        <div class="list">
        <?php foreach (array_slice($quotes,0,5) as $q): ?>
          <div class="list-item">
            <div><?php echo nl2br(sanitize($q['content'])); ?></div>
            <div class="pill">By <?php echo sanitize($q['author']); ?></div>
          </div>
        <?php endforeach; ?>
        </div>
      </div>
    </div>
  <?php endif; ?>
</div>
<?php render_footer(); ?>


