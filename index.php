<?php
require_once __DIR__ . '/common.php';
render_header('Focus Bridge — Home');
$user = current_user();
?>
<div class="page container">
  <section class="hero card">
    <div style="text-align:center;max-width:800px">
      <div class="pill">Study companion · Organized • Motivated • Productive</div>
      <h1>Welcome to Focus Bridge</h1>
      <p>Bridge your focus and results with schedules, notes, quotes, and a personal work tracker — all in one place.</p>
      <?php if (!$user): ?>
        <div class="row" style="justify-content:center;margin-top:10px">
          <a class="btn-primary" href="choose_role.php">Get Started — Login</a>
          <a class="btn-accent" href="init_db.php" onclick="return confirm('Initialize DB tables now?')">Initialize Database</a>
        </div>
      <?php else: ?>
        <div class="row" style="justify-content:center;margin-top:10px">
          <?php if ($user['role']==='cr'): ?>
            <a class="btn-primary" href="admin_dashboard.php">Go to Admin Dashboard</a>
          <?php elseif ($user['role']==='student'): ?>
            <a class="btn-primary" href="student_dashboard.php">Go to Student Dashboard</a>
          <?php else: ?>
            <a class="btn-primary" href="#" onclick="alert('Teacher section coming soon')">Teacher Area</a>
          <?php endif; ?>
        </div>
      <?php endif; ?>
    </div>
  </section>

  <div class="grid" style="margin-top:16px">
    <div class="card" style="grid-column: span 6; min-height:140px">
      <h3 class="section-title">Why Focus Bridge?</h3>
      <p style="color:var(--muted)">A centralized space to keep your academic life organized: exam schedules, notes, tasks, and daily motivation. Built for students by students.</p>
    </div>
    <div class="card" style="grid-column: span 6; min-height:140px">
      <h3 class="section-title">Dark / Light Mode</h3>
      <p style="color:var(--muted)">Toggle theme anytime. Your preference is saved for your next visit.</p>
    </div>
    <div class="card" style="grid-column: span 12;">
      <h3 class="section-title">Quick Peek</h3>
      <div class="list">
        <div class="list-item"><span>Work Tracker keeps you on task</span><span class="kbd">T</span></div>
        <div class="list-item"><span>Exam Schedule tracks upcoming exams and tutorials</span><span class="kbd">E</span></div>
        <div class="list-item"><span>Notes shared by Student (CR)</span><span class="kbd">N</span></div>
        <div class="list-item"><span>Daily Motivational Quotes</span><span class="kbd">Q</span></div>
      </div>
    </div>
  </div>
</div>
<?php render_footer(); ?>


