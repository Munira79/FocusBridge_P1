<?php
require_once __DIR__ . '/common.php';
$pdo = get_db_connection();
handle_post_csrf();

$role = $_GET['role'] ?? ($_POST['role'] ?? 'student');
if (!in_array($role, ['student','cr','teacher'], true)) { $role = 'student'; }

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ? AND role = ?');
    $stmt->execute([$email, $role]);
    $user = $stmt->fetch();
    if ($user && password_verify($password, $user['password_hash'])) {
        $_SESSION['user'] = [
            'id' => (int)$user['id'],
            'name' => $user['name'],
            'email' => $user['email'],
            'student_id' => $user['student_id'],
            'role' => $user['role'],
        ];
        if ($user['role'] === 'cr') {
            header('Location: admin_dashboard.php');
        } elseif ($user['role'] === 'student') {
            header('Location: student_dashboard.php');
        } else {
            header('Location: index.php');
        }
        exit;
    } else {
        $error = 'Invalid credentials';
    }
}

render_header('Login — Focus Bridge');
?>
<div class="page container">
  <div class="card" style="max-width:720px;margin:0 auto">
    <div class="row" style="justify-content:space-between;align-items:center">
      <h2 class="section-title">Login (<?php echo strtoupper(sanitize($role)); ?>)</h2>
      <a class="pill" href="register.php">Register</a>
    </div>
    <?php if (isset($_GET['registered'])): ?>
      <div class="card" style="background:rgba(34,197,94,.12);border-color:var(--accent)">Registration successful. Please login.</div>
    <?php endif; ?>
    <?php if ($error): ?>
      <div class="card" style="background:rgba(239,68,68,.1);border-color:var(--danger)"><?php echo sanitize($error); ?></div>
    <?php endif; ?>
    <form method="post">
      <input type="hidden" name="csrf_token" value="<?php echo csrf_token(); ?>">
      <input type="hidden" name="role" value="<?php echo sanitize($role); ?>">
      <div class="row">
        <div class="col"><label>Email<br><input class="input" type="email" required name="email"></label></div>
        <div class="col"><label>Password<br><input class="input" type="password" required name="password"></label></div>
      </div>
      <div class="row" style="justify-content:flex-end">
        <button class="btn-primary" type="submit">Login</button>
      </div>
    </form>
    <div style="margin-top:12px">
      <div style="color:var(--muted);margin-bottom:8px">Or continue with</div>
      <div class="row">
        <button class="btn-accent" onclick="alert('Google OAuth placeholder')">Google <span style="margin-left:6px">🔗</span></button>
        <button class="btn-accent" onclick="alert('GitHub OAuth placeholder')">GitHub <span style="margin-left:6px">🐱</span></button>
      </div>
    </div>
    <div style="margin-top:12px">
      <a class="pill" href="choose_role.php">Switch Role</a>
    </div>
  </div>
</div>
<?php render_footer(); ?>


