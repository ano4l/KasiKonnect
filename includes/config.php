<?php
/**
 * Mmogo Marketplace – Configuration
 * Update these values to match your hosting environment.
 */

// ── Database credentials ────────────────────────────────
define('DB_HOST', 'db');                 // Docker service name
define('DB_NAME', 'mmogo_db');           // your database name
define('DB_USER', 'mmogo');             // your MySQL username
define('DB_PASS', 'mmogo');             // your MySQL password
define('DB_CHARSET', 'utf8mb4');

// ── Application settings ────────────────────────────────
define('SITE_NAME', 'KasiKonnect');
define('SITE_TAGLINE', 'Buy, sell, swap, and book across South Africa\'s community market');

function appEnv(string $name, string $default = ''): string {
    $value = getenv($name);
    if ($value !== false && $value !== '') return $value;
    if (!empty($_ENV[$name])) return (string)$_ENV[$name];
    if (!empty($_SERVER[$name])) return (string)$_SERVER[$name];
    return $default;
}

// Auto-detect base URL (works on shared hosting and localhost)
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host     = $_SERVER['HTTP_HOST'] ?? 'localhost';
$script   = $_SERVER['SCRIPT_NAME'] ?? '';
$baseDir  = rtrim(dirname($script), '/\\');
// Walk up to the project root (handles nested pages like /admin/index.php)
// We detect project root by looking for /includes relative to the base
$root = $baseDir;
// If we're in a subfolder like /admin, go up one level
if (basename($root) === 'admin') {
    $root = dirname($root);
}
define('BASE_URL', $protocol . '://' . $host . $root);

// Supabase Auth settings. The publishable key is safe for browser/server OAuth starts.
define('SUPABASE_URL', rtrim(appEnv('SUPABASE_URL', appEnv('NEXT_PUBLIC_SUPABASE_URL', 'https://zmvpuylbcxefrdjxxbvh.supabase.co')), '/'));
define('SUPABASE_PUBLISHABLE_KEY', appEnv('SUPABASE_PUBLISHABLE_KEY', appEnv('SUPABASE_ANON_KEY', appEnv('NEXT_PUBLIC_SUPABASE_PUBLISHABLE_KEY', 'sb_publishable_jp0zKlvQ8F4UcJZSMheHcQ_nsYEqU6-'))));
define('SUPABASE_OAUTH_PROVIDERS', appEnv('SUPABASE_OAUTH_PROVIDERS', 'google'));

// ── File upload settings ────────────────────────────────
define('UPLOAD_DIR', __DIR__ . '/../uploads/listings/');
define('UPLOAD_URL', BASE_URL . '/uploads/listings/');
define('MAX_FILE_SIZE', 2 * 1024 * 1024); // 2 MB
define('ALLOWED_IMAGE_TYPES', ['image/jpeg', 'image/png', 'image/gif', 'image/webp']);
define('MAX_IMAGES_PER_LISTING', 5);

// ── Session / security ──────────────────────────────────
define('SESSION_LIFETIME', 3600); // 1 hour

// ── Timezone ────────────────────────────────────────────
date_default_timezone_set('Africa/Johannesburg');
