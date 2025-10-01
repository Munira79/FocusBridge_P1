<?php
require_once __DIR__ . '/common.php';
require_login();
$user = current_user();
render_header('Profile — Focus Bridge');
?>
<div class="page container">
  <div class="card" style="max-width:720px;margin:0 auto">
    <h2 class="section-title">Your Profile</h2>
    <div class="list">
      <div class="list-item"><strong>Name</strong><span><?php echo sanitize($user['name']); ?></span></div>
      <div class="list-item"><strong>Email</strong><span><?php echo sanitize($user['email']); ?></span></div>
      <div class="list-item"><strong>Student ID</strong><span><?php echo sanitize($user['student_id'] ?? '—'); ?></span></div>
      <div class="list-item"><strong>Role</strong><span><?php echo strtoupper(sanitize($user['role'])); ?></span></div>
    </div>
  </div>
</div>
<?php render_footer(); ?>


