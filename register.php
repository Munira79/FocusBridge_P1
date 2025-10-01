<?php
require_once __DIR__ . '/common.php';
$pdo = get_db_connection();
handle_post_csrf();

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $student_id = trim($_POST['student_id'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm'] ?? '';
    $role = $_POST['role'] ?? 'student';

    if ($name === '' || $email === '' || $password === '' || $confirm === '') {
        $errors[] = 'All required fields must be filled.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Invalid email address.';
    }
    if ($password !== $confirm) {
        $errors[] = 'Passwords do not match.';
    }
    if (!in_array($role, ['student','cr','teacher'], true)) {
        $errors[] = 'Invalid role.';
    }

    if (!$errors) {
        $stmt = $pdo->prepare('SELECT id FROM users WHERE email = ?');
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $errors[] = 'Email already registered.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare('INSERT INTO users (name,email,student_id,password_hash,role) VALUES (?,?,?,?,?)');
            $stmt->execute([$name,$email,$student_id ?: null,$hash,$role]);
            header('Location: login.php?registered=1&role=' . urlencode($role));
            exit;
        }
    }
}

render_header('Register — Focus Bridge');
?>
<div class="page container">
  <div class="card" style="max-width:720px;margin:0 auto">
    <h2 class="section-title">Create an account</h2>
    <?php if ($errors): ?>
      <div class="card" style="background:rgba(239,68,68,.1);border-color:var(--danger);color:#fecaca">
        <ul style="margin:0 0 0 16px;">
          <?php foreach ($errors as $e): ?><li><?php echo sanitize($e); ?></li><?php endforeach; ?>
        </ul>
      </div>
    <?php endif; ?>
    <form method="post">
      <input type="hidden" name="csrf_token" value="<?php echo csrf_token(); ?>">
      <div class="row">
        <div class="col"><label>Name<br><input class="input" name="name" required></label></div>
        <div class="col"><label>Email<br><input class="input" type="email" name="email" required></label></div>
      </div>
      <div class="row">
        <div class="col"><label>Student ID<br><input class="input" name="student_id" placeholder="Optional"></label></div>
        <div class="col"><label>Role<br>
          <select name="role" class="input">
            <option value="student">Student</option>
            <option value="cr">Student (CR)</option>
            <option value="teacher">Teacher</option>
          </select>
        </label></div>
      </div>
      <div class="row">
        <div class="col"><label>Password<br><input class="input" type="password" name="password" required></label></div>
        <div class="col"><label>Confirm Password<br><input class="input" type="password" name="confirm" required></label></div>
      </div>
      <div class="row" style="justify-content:flex-end">
        <button class="btn-primary" type="submit">Register</button>
      </div>
      <p style="color:var(--muted)">Already have an account? <a href="login.php">Login</a></p>
    </form>
  </div>
</div>
<?php render_footer(); ?>


