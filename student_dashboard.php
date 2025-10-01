<?php
require_once __DIR__ . '/common.php';
require_role('student');
$pdo = get_db_connection();
handle_post_csrf();

$tab = $_GET['tab'] ?? 'overview';

// Work tracker actions (personal)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $uid = current_user()['id'];
    if (isset($_POST['add_task'])) {
        $stmt = $pdo->prepare('INSERT INTO tasks (user_id, content) VALUES (?,?)');
        $stmt->execute([$uid, trim($_POST['content'] ?? '')]);
        header('Location: student_dashboard.php?tab=work'); exit;
    }
    if (isset($_POST['toggle_task'])) {
        $stmt = $pdo->prepare('UPDATE tasks SET is_done = 1 - is_done WHERE id = ? AND user_id = ?');
        $stmt->execute([(int)$_POST['id'],$uid]);
        header('Location: student_dashboard.php?tab=work'); exit;
    }
    if (isset($_POST['delete_task'])) {
        $stmt = $pdo->prepare('DELETE FROM tasks WHERE id = ? AND user_id = ?');
        $stmt->execute([(int)$_POST['id'],$uid]);
        header('Location: student_dashboard.php?tab=work'); exit;
    }
}

// Fetch widgets
$exams = $pdo->query('SELECT * FROM exams ORDER BY exam_time ASC')->fetchAll();
$notices = $pdo->query('SELECT no.*, u.name as author FROM notices no JOIN users u ON u.id = no.created_by ORDER BY no.created_at DESC')->fetchAll();
$quotes = $pdo->query('SELECT q.*, u.name as author FROM quotes q JOIN users u ON u.id = q.created_by ORDER BY q.created_at DESC')->fetchAll();

// Notes with search
$q = trim($_GET['q'] ?? '');
if ($q !== '') {
    $stmt = $pdo->prepare("SELECT n.*, u.name as author FROM notes n JOIN users u ON u.id = n.created_by WHERE MATCH(title, content) AGAINST(? IN NATURAL LANGUAGE MODE) ORDER BY n.created_at DESC");
    try {
        $stmt->execute([$q]);
        $notes = $stmt->fetchAll();
    } catch (Throwable $e) {
        $stmt = $pdo->prepare("SELECT n.*, u.name as author FROM notes n JOIN users u ON u.id = n.created_by WHERE n.title LIKE ? OR n.content LIKE ? ORDER BY n.created_at DESC");
        $like = "%$q%";
        $stmt->execute([$like,$like]);
        $notes = $stmt->fetchAll();
    }
} else {
    $notes = $pdo->query('SELECT n.*, u.name as author FROM notes n JOIN users u ON u.id = n.created_by ORDER BY n.created_at DESC')->fetchAll();
}

// Personal tasks
$tasksStmt = $pdo->prepare('SELECT * FROM tasks WHERE user_id = ? ORDER BY created_at DESC');
$tasksStmt->execute([current_user()['id']]);
$tasks = $tasksStmt->fetchAll();

render_header('Student Dashboard — Focus Bridge');
?>
<div class="page container">
  <div class="hero card">
    <div style="text-align:center;max-width:800px">
      <div class="pill">Welcome, <?php echo sanitize(current_user()['name']); ?></div>
      <h1>Student Dashboard</h1>
      <p>View schedules, notes, notices, quotes, and track your tasks. Use the stopwatch to focus.</p>
      <div class="row" style="justify-content:center">
        <a class="btn-primary" href="student_dashboard.php?tab=exams">Exams</a>
        <a class="btn-primary" href="student_dashboard.php?tab=notes">Notes</a>
        <a class="btn-primary" href="student_dashboard.php?tab=notices">Notices</a>
        <a class="btn-primary" href="student_dashboard.php?tab=quotes">Quotes</a>
        <a class="btn-primary" href="student_dashboard.php?tab=work">Work Tracker</a>
        <a class="btn-primary" href="student_dashboard.php?tab=timer">Stopwatch</a>
      </div>
    </div>
  </div>

  <?php if ($tab === 'exams'): ?>
    <div class="card">
      <h3 class="section-title">Upcoming Exams</h3>
      <table class="table">
        <thead><tr><th>Subject</th><th>Topic</th><th>Time</th></tr></thead>
        <tbody>
          <?php foreach ($exams as $e): ?>
          <tr>
            <td><?php echo sanitize($e['subject']); ?></td>
            <td><?php echo sanitize($e['topic']); ?></td>
            <td><?php echo sanitize(date('d M Y, h:i A', strtotime($e['exam_time']))); ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php elseif ($tab === 'notes'): ?>
    <div class="card">
      <h3 class="section-title">Notes</h3>
      <form method="get" class="row">
        <div class="col"><input class="input" name="q" value="<?php echo sanitize($q); ?>" placeholder="Search notes..."></div>
        <div class="col" style="flex:0 0 auto"><button class="btn-accent">Search</button></div>
      </form>
      <div class="list" style="margin-top:12px">
        <?php foreach ($notes as $n): ?>
        <div class="list-item">
          <div>
            <div style="font-weight:700"><?php echo sanitize($n['title']); ?></div>
            <div style="color:var(--muted);max-width:800px;overflow:auto;max-height:150px"><?php echo nl2br(sanitize($n['content'])); ?></div>
            <div class="pill">By <?php echo sanitize($n['author']); ?> · <?php echo sanitize(date('d M Y h:i A', strtotime($n['created_at']))); ?></div>
          </div>
          <div>
            <?php if (!empty($n['file_path'])): ?>
              <a class="btn-primary" href="download.php?id=<?php echo (int)$n['id']; ?>">Download attachment</a>
              <span class="pill" style="margin-left:8px"><?php echo sanitize($n['file_name'] . ' · ' . (int)($n['file_size']/1024) . ' KB'); ?></span>
            <?php else: ?>
              <form method="post" action="#" onsubmit="return downloadNote(this)" style="display:inline">
                <input type="hidden" name="title" value="<?php echo sanitize($n['title']); ?>">
                <input type="hidden" name="content" value="<?php echo sanitize($n['content']); ?>">
                <button class="btn-primary" type="submit">Download as .txt</button>
              </form>
            <?php endif; ?>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
    <script>
    function downloadNote(form){
      const title = form.querySelector('[name="title"]').value || 'note';
      const content = form.querySelector('[name="content"]').value || '';
      const blob = new Blob([content], {type:'text/plain;charset=utf-8'});
      const url = URL.createObjectURL(blob);
      const a = document.createElement('a');
      a.href = url; a.download = title.replace(/[^a-z0-9\-\_]+/gi,'_') + '.txt';
      document.body.appendChild(a); a.click(); document.body.removeChild(a);
      setTimeout(()=>URL.revokeObjectURL(url), 1000);
      return false;
    }
    </script>
  <?php elseif ($tab === 'notices'): ?>
    <div class="card">
      <h3 class="section-title">Notices</h3>
      <div class="list">
        <?php foreach ($notices as $no): ?>
        <div class="list-item">
          <div>
            <div style="font-weight:700"><?php echo sanitize($no['title']); ?></div>
            <div style="color:var(--muted)"><?php echo nl2br(sanitize($no['content'])); ?></div>
            <div class="pill">By <?php echo sanitize($no['author']); ?> · <?php echo sanitize(date('d M Y h:i A', strtotime($no['created_at']))); ?></div>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
  <?php elseif ($tab === 'quotes'): ?>
    <div class="card">
      <h3 class="section-title">Motivational Quotes</h3>
      <div class="list">
        <?php foreach ($quotes as $q): ?>
        <div class="list-item">
          <div><?php echo nl2br(sanitize($q['content'])); ?></div>
          <div class="pill">By <?php echo sanitize($q['author']); ?> · <?php echo sanitize(date('d M Y h:i A', strtotime($q['created_at']))); ?></div>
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
  <?php elseif ($tab === 'timer'): ?>
    <div class="card">
      <h3 class="section-title">Stopwatch</h3>
      <div style="display:flex;gap:12px;align-items:center">
        <div id="timerDisplay" style="font-size:36px;font-weight:800">00:00:00</div>
        <button class="btn-accent" onclick="startTimer()">Start</button>
        <button class="btn-primary" onclick="stopTimer()">Stop</button>
        <button class="btn-danger" onclick="resetTimer()">Reset</button>
      </div>
      <div style="margin-top:10px;color:var(--muted)">Use the stopwatch to focus your study sessions.</div>
    </div>
    <script>
    let timerInterval = null; let elapsed = 0;
    function formatTime(ms){
      const total = Math.floor(ms/1000); const h=Math.floor(total/3600); const m=Math.floor((total%3600)/60); const s=total%60;
      return String(h).padStart(2,'0')+':'+String(m).padStart(2,'0')+':'+String(s).padStart(2,'0');
    }
    function tick(){
      elapsed += 1000; document.getElementById('timerDisplay').textContent = formatTime(elapsed);
    }
    function startTimer(){ if (timerInterval) return; timerInterval = setInterval(tick, 1000); }
    function stopTimer(){ if (!timerInterval) return; clearInterval(timerInterval); timerInterval = null; }
    function resetTimer(){ stopTimer(); elapsed = 0; document.getElementById('timerDisplay').textContent = '00:00:00'; }
    </script>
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


