<?php
// ============================================================
// includes/config.php — Database connection & global settings
// ============================================================

// ── Database credentials ──────────────────────────────────
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'library_db');

// ── App settings ─────────────────────────────────────────
define('APP_NAME',    'Library Management System');
define('APP_URL',     'http://localhost/library');
define('ADMIN_URL',   APP_URL . '/admin');

// ── Mail settings (update with real SMTP for production) ──
define('MAIL_HOST',   'smtp.gmail.com');
define('MAIL_PORT',   587);
define('MAIL_USER',   'your_email@gmail.com');
define('MAIL_PASS',   'your_app_password');
define('MAIL_FROM',   'your_email@gmail.com');
define('MAIL_NAME',   APP_NAME . ' System');

// ── Fine config (fallback if DB unavailable) ──────────────
define('DEFAULT_FINE_PER_DAY', 5.00);
define('DEFAULT_ISSUE_DAYS',   14);

// ── Timezone ─────────────────────────────────────────────
date_default_timezone_set('Asia/Kolkata');

// ── Session start ─────────────────────────────────────────
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => false,   // set true if HTTPS
        'httponly' => true,
        'samesite' => 'Strict',
    ]);
    session_start();
}

// ── PDO connection ────────────────────────────────────────
try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_OBJ,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $e) {
    die('<div style="font-family:sans-serif;padding:2rem;color:#c0392b;">
         <h2>Database Connection Failed</h2>
         <p>' . htmlspecialchars($e->getMessage()) . '</p>
         <p>Please check your config.php settings.</p></div>');
}

// ── CSRF helpers ──────────────────────────────────────────
function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string {
    return '<input type="hidden" name="csrf_token" value="' . csrf_token() . '">';
}

function verify_csrf(): void {
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'])) {
        http_response_code(403);
        die('<p style="color:red;font-family:sans-serif;padding:2rem;">CSRF token mismatch. Please go back and try again.</p>');
    }
}

// ── Flash message helpers ─────────────────────────────────
function set_flash(string $type, string $msg): void {
    $_SESSION['flash'] = ['type' => $type, 'msg' => $msg];
}

function get_flash(): ?array {
    if (!empty($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $f;
    }
    return null;
}

// ── Fine calculator ───────────────────────────────────────
function calculate_fine(PDO $pdo, string $due_date, ?string $return_date = null): float {
    $cfg = $pdo->query("SELECT fine_per_day FROM tbl_fine_config LIMIT 1")->fetch();
    $rate = $cfg ? (float)$cfg->fine_per_day : DEFAULT_FINE_PER_DAY;
    $end  = $return_date ? new DateTime($return_date) : new DateTime();
    $due  = new DateTime($due_date);
    if ($end <= $due) return 0.0;
    $days = (int)$end->diff($due)->days;
    return round($days * $rate, 2);
}

// ── Audit log helper ──────────────────────────────────────
function audit_log(PDO $pdo, int $admin_id, string $action, string $table = '', int $record_id = 0, string $details = ''): void {
    $ip   = $_SERVER['REMOTE_ADDR'] ?? '';
    $stmt = $pdo->prepare("INSERT INTO tbl_audit_log (admin_id,action,table_name,record_id,details,ip_address) VALUES(?,?,?,?,?,?)");
    $stmt->execute([$admin_id, $action, $table, $record_id, $details, $ip]);
}

// ── Generate student ID ───────────────────────────────────
function generate_student_id(PDO $pdo): string {
    $row = $pdo->query("SELECT student_id FROM tblstudents ORDER BY id DESC LIMIT 1")->fetch();
    if (!$row) return 'SID001';
    preg_match('/(\d+)$/', $row->student_id, $m);
    return 'SID' . str_pad((int)($m[1] ?? 0) + 1, 3, '0', STR_PAD_LEFT);
}

// ── Sanitize helper ───────────────────────────────────────
function clean(string $str): string {
    return htmlspecialchars(trim($str), ENT_QUOTES, 'UTF-8');
}

// ── Book cover upload ────────────────────────────────────
function upload_cover(array $file, string $dest_dir): string|false {
    $allowed = ['image/jpeg','image/png','image/gif','image/webp'];
    $ext_map  = ['image/jpeg'=>'jpg','image/png'=>'png','image/gif'=>'gif','image/webp'=>'webp'];
    $mime     = mime_content_type($file['tmp_name']);
    if (!in_array($mime, $allowed)) return false;
    $ext      = $ext_map[$mime];
    $name     = md5(uniqid(rand(), true)) . '.' . $ext;
    if (!is_dir($dest_dir)) mkdir($dest_dir, 0755, true);
    if (move_uploaded_file($file['tmp_name'], $dest_dir . $name)) return $name;
    return false;
}
