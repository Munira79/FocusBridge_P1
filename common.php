<?php
session_start();

// Change these according to your XAMPP MySQL credentials
$DB_HOST = '127.0.0.1';
$DB_NAME = 'fbridge_sql';
$DB_USER = 'root';
$DB_PASS = '';

function get_db_connection(): PDO {
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }
    global $DB_HOST, $DB_NAME, $DB_USER, $DB_PASS;
    $dsn = "mysql:host={$DB_HOST};dbname={$DB_NAME};charset=utf8mb4";
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];
    try {
        $pdo = new PDO($dsn, $DB_USER, $DB_PASS, $options);
    } catch (Throwable $e) {
        http_response_code(500);
        echo '<h2>Database connection failed.</h2>';
        echo '<pre>' . htmlspecialchars($e->getMessage()) . '</pre>';
        exit;
    }
    return $pdo;
}

function is_logged_in(): bool {
    return isset($_SESSION['user']);
}

function current_user() {
    return $_SESSION['user'] ?? null;
}

function require_login(): void {
    if (!is_logged_in()) {
        header('Location: login.php');
        exit;
    }
}

function require_role($roles): void {
    require_login();
    $user = current_user();
    $roles = is_array($roles) ? $roles : [$roles];
    if (!$user || !in_array($user['role'], $roles, true)) {
        http_response_code(403);
        echo '<h2>Forbidden</h2><p>You do not have permission to access this page.</p>';
        echo '<p><a href="index.php">Back to Home</a></p>';
        exit;
    }
}

function sanitize($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function handle_post_csrf(): void {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!isset($_POST['csrf_token'], $_SESSION['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
            http_response_code(400);
            echo '<h2>Invalid CSRF token</h2>';
            exit;
        }
    }
}

function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf_token'];
}

function render_header($title = 'Focus Bridge') {
    $user = current_user();
    $isLogged = is_logged_in();
    $role = $user['role'] ?? '';
    $homeTarget = 'index.php';
    $dashTarget = $role === 'cr' ? 'admin_dashboard.php' : ($role === 'student' ? 'student_dashboard.php' : 'index.php');
    echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">';
    echo '<title>' . sanitize($title) . '</title>';
    echo '<link rel="preconnect" href="https://fonts.googleapis.com">';
    echo '<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>'; 
    echo '<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">';
    echo '<style>
:root { --bg:#0b1220; --panel:#121a2a; --text:#e5e7eb; --muted:#9aa4b2; --primary:#5b8def; --accent:#22c55e; --danger:#ef4444; --warning:#f59e0b; --card:#0f1725; }
.light { --bg:#f5f7fb; --panel:#ffffff; --text:#0b1220; --muted:#667085; --primary:#3b82f6; --accent:#16a34a; --danger:#dc2626; --warning:#d97706; --card:#ffffff; }
*{box-sizing:border-box}html,body{height:100%}body{margin:0;font-family:Inter,system-ui,-apple-system,Segoe UI,Roboto,Arial,sans-serif;background:var(--bg) radial-gradient(1200px 600px at 80% -10%, rgba(91,141,239,0.15), transparent 60%) no-repeat,color-mix(in oklab, var(--bg) 96%, #000 4%);color:var(--text);}
a{color:inherit;text-decoration:none}
.container{max-width:1100px;margin:0 auto;padding:16px}
.navbar{position:sticky;top:0;z-index:50;background:color-mix(in oklab,var(--panel) 92%, transparent 8%);backdrop-filter: blur(8px);border-bottom:1px solid color-mix(in oklab, var(--panel) 60%, #fff 40%)}
.nav-inner{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:10px 16px}
.brand{display:flex;align-items:center;gap:10px;font-weight:700}
.brand .logo{width:28px;height:28px;border-radius:8px;background:linear-gradient(135deg,var(--primary),#8b5bfd);display:inline-grid;place-items:center;color:white;font-size:14px}
.nav-links{display:flex;flex-wrap:wrap;align-items:center;gap:8px}
.nav-links a,.nav-links button{padding:8px 12px;border-radius:8px;border:1px solid color-mix(in oklab, var(--panel) 60%, #fff 40%);background:var(--card);color:var(--text);font-weight:600;cursor:pointer}
.nav-links a[aria-disabled="true"],.nav-links button[aria-disabled="true"]{opacity:.5;cursor:not-allowed}
.nav-right{display:flex;align-items:center;gap:8px}
.btn-primary{background:linear-gradient(180deg, color-mix(in oklab, var(--primary) 80%, #fff 20%), color-mix(in oklab, var(--primary) 70%, #000 30%));border-color:color-mix(in oklab, var(--primary) 60%, #000 40%)}
.btn-accent{background:linear-gradient(180deg, color-mix(in oklab, var(--accent) 80%, #fff 20%), color-mix(in oklab, var(--accent) 70%, #000 30%));border-color:color-mix(in oklab, var(--accent) 60%, #000 40%)}
.btn-danger{background:linear-gradient(180deg, color-mix(in oklab, var(--danger) 80%, #fff 20%), color-mix(in oklab, var(--danger) 70%, #000 30%));border-color:color-mix(in oklab, var(--danger) 60%, #000 40%)}
.page{padding:24px}
.grid{display:grid;grid-template-columns:repeat(12,1fr);gap:16px}
.card{background:var(--panel);border:1px solid color-mix(in oklab, var(--panel) 60%, #fff 40%);border-radius:14px;padding:16px}
.hero{display:grid;place-items:center;min-height:52vh;background:radial-gradient(650px 300px at 20% 10%, rgba(59,130,246,0.15), transparent 60%), radial-gradient(700px 300px at 80% 0%, rgba(34,197,94,0.12), transparent 60%)}
.hero h1{font-size:clamp(28px, 4vw, 44px);margin:0 0 12px;font-weight:800;letter-spacing:-.02em}
.hero p{color:var(--muted);margin:0 0 16px}
.footer{margin-top:32px;padding:24px 16px;border-top:1px dashed color-mix(in oklab, var(--panel) 60%, #fff 40%);color:var(--muted);text-align:center}
.section-title{margin:0 0 10px;font-size:18px}
.pill{display:inline-flex;align-items:center;gap:8px;padding:6px 10px;border-radius:999px;background:var(--card);border:1px solid color-mix(in oklab, var(--panel) 60%, #fff 40%);color:var(--muted);font-weight:600}
.list{display:grid;gap:10px}
.list-item{display:flex;justify-content:space-between;align-items:center;gap:10px;padding:10px 12px;border-radius:10px;background:var(--card);border:1px solid color-mix(in oklab, var(--panel) 60%, #fff 40%)}
.kbd{font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", "Courier New", monospace; font-size:12px; padding:2px 6px; border-radius:6px; background:color-mix(in oklab, var(--panel) 80%, #fff 20%); border:1px solid color-mix(in oklab, var(--panel) 60%, #fff 40%)}
.input, select, textarea{width:100%;padding:10px;border-radius:10px;border:1px solid color-mix(in oklab, var(--panel) 60%, #fff 40%);background:var(--card);color:var(--text)}
.row{display:flex;gap:10px;flex-wrap:wrap}
.row .col{flex:1 1 200px}
.table{width:100%;border-collapse:separate;border-spacing:0 8px}
.table th,.table td{padding:10px 12px}
.table tr{background:var(--card)}
@media (max-width: 720px){.nav-links{display:none}.nav-right{flex-wrap:wrap}} 
    </style>';
    echo '<script>try{document.documentElement.classList.toggle("light", localStorage.getItem("theme") === "light");}catch(e){}</script>';
    echo '</head><body>';
    echo '<div class="navbar"><div class="nav-inner container">';
    echo '<a class="brand" href="' . ($isLogged ? $dashTarget : $homeTarget) . '"><span class="logo">FB</span> Focus Bridge</a>';
    echo '<nav class="nav-links" role="navigation">';
    $links = [
        ['Work Tracker','#'],
        ['Exam Schedule','#'],
        ['Motivational Quotes','#'],
        ['Notes','#'],
        ['Profile','#'],
    ];
    foreach ($links as $link) {
        $label = $link[0];
        if ($isLogged) {
            $target = ($role === 'cr') ? 'admin_dashboard.php' : ($role === 'student' ? 'student_dashboard.php' : 'index.php');
            $map = [
                'Work Tracker' => $target . '?tab=work',
                'Exam Schedule' => $target . '?tab=exams',
                'Motivational Quotes' => $target . '?tab=quotes',
                'Notes' => $target . '?tab=notes',
                'Profile' => 'profile.php',
            ];
            echo '<a href="' . $map[$label] . '">' . $label . '</a>';
        } else {
            echo '<a href="#" aria-disabled="true" onclick="alert(\'Login first\')">' . $label . '</a>';
        }
    }
    echo '</nav>';
    echo '<div class="nav-right">';
    echo '<button class="btn-accent" onclick="toggleTheme()">Toggle Theme</button>';
    if ($isLogged) {
        echo '<a class="btn-danger" href="logout.php">Logout</a>';
    } else {
        echo '<a class="btn-primary" href="choose_role.php">Login</a>';
    }
    echo '</div></div></div>';
    echo '<script>
function toggleTheme(){
  const isLight = document.documentElement.classList.toggle("light");
  try{localStorage.setItem("theme", isLight?"light":"dark");}catch(e){}
}
    </script>';
}

function render_footer() {
    echo '<div class="footer">© ' . date('Y') . ' Focus Bridge. Study smart. Achieve more.</div>';
    echo '</body></html>';
}
?>


