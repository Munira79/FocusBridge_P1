<?php
require_once __DIR__ . '/common.php';
render_header('Choose Role — Focus Bridge');
?>
<div class="page container">
  <div class="card" style="max-width:700px;margin:0 auto">
    <h2 class="section-title">Login as</h2>
    <div class="row">
      <div class="col">
        <a class="btn-primary" href="login.php?role=student">Student</a>
      </div>
      <div class="col">
        <a class="btn-primary" href="login.php?role=cr">Student (CR)</a>
      </div>
      <div class="col">
        <a class="btn-primary" href="login.php?role=teacher" onclick="alert('Teacher login coming soon'); return true;">Teacher</a>
      </div>
    </div>
    <p style="color:var(--muted);margin-top:12px">New here? Please register first.</p>
  </div>
</div>
<?php render_footer(); ?>


