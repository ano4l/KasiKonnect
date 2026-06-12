<?php
/**
 * Mmogo Marketplace – Utility / helper functions
 */

require_once __DIR__ . '/db.php';

/* ── Output helpers ──────────────────────────────────── */

function e(string $str): string {
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}

function uiIcon(string $name, string $class = 'icon'): string {
    static $cache = [];

    $name = strtolower(preg_replace('/[^a-z0-9-]+/', '', $name));
    $class = trim(preg_replace('/[^a-zA-Z0-9_\-\s]+/', '', $class));
    if ($name === '') return '';

    if (!isset($cache[$name])) {
        $path = dirname(__DIR__) . '/node_modules/lucide-static/icons/' . $name . '.svg';
        $cache[$name] = is_file($path) ? (string)file_get_contents($path) : '';
    }

    if ($cache[$name] === '') return '';

    $svg = preg_replace('/class="([^"]*)"/', 'class="$1 ' . $class . '"', $cache[$name], 1);
    return preg_replace('/<svg\b/', '<svg aria-hidden="true" focusable="false"', $svg, 1) ?? $svg;
}

function flashSuccess(string $msg): void {
    $_SESSION['flash_success'] = $msg;
}

function flashError(string $msg): void {
    $_SESSION['flash_error'] = $msg;
}

function renderFlash(): string {
    $html = '';
    if (!empty($_SESSION['flash_success'])) {
        $html .= '<div class="alert alert-success">' . e($_SESSION['flash_success']) . '</div>';
        unset($_SESSION['flash_success']);
    }
    if (!empty($_SESSION['flash_error'])) {
        $html .= '<div class="alert alert-error">' . e($_SESSION['flash_error']) . '</div>';
        unset($_SESSION['flash_error']);
    }
    return $html;
}

/* ── CSRF protection ─────────────────────────────────── */

function csrfToken(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrfField(): string {
    return '<input type="hidden" name="csrf_token" value="' . csrfToken() . '">';
}

function verifyCsrf(): bool {
    $token = $_POST['csrf_token'] ?? '';
    return hash_equals(csrfToken(), $token);
}

function csrfForm(string $action, array $fields, string $label, string $classes = 'btn btn-sm btn-outline', ?string $confirm = null): string {
    $html = '<form method="POST" action="' . e($action) . '" class="inline-form">';
    $html .= csrfField();
    foreach ($fields as $name => $value) {
        $html .= '<input type="hidden" name="' . e((string)$name) . '" value="' . e((string)$value) . '">';
    }
    $confirmAttr = $confirm ? ' data-confirm="' . e($confirm) . '"' : '';
    $html .= '<button type="submit" class="' . e($classes) . '"' . $confirmAttr . '>' . e($label) . '</button>';
    $html .= '</form>';
    return $html;
}

/* ── Pagination ──────────────────────────────────────── */

function paginate(int $total, int $perPage = 12, int $currentPage = 1): array {
    $totalPages  = max(1, (int)ceil($total / $perPage));
    $currentPage = max(1, min($currentPage, $totalPages));
    $offset      = ($currentPage - 1) * $perPage;
    return [
        'total'       => $total,
        'per_page'    => $perPage,
        'current'     => $currentPage,
        'total_pages' => $totalPages,
        'offset'      => $offset,
    ];
}

function paginationLinks(array $pag, string $baseUrl): string {
    if ($pag['total_pages'] <= 1) return '';
    $html = '<nav class="pagination">';
    $sep  = (strpos($baseUrl, '?') !== false) ? '&' : '?';
    if ($pag['current'] > 1) {
        $html .= '<a href="' . $baseUrl . $sep . 'page=' . ($pag['current'] - 1) . '" class="btn btn-sm">&laquo; Prev</a> ';
    }
    for ($i = 1; $i <= $pag['total_pages']; $i++) {
        $cls = ($i === $pag['current']) ? 'btn btn-sm btn-primary' : 'btn btn-sm';
        $html .= '<a href="' . $baseUrl . $sep . 'page=' . $i . '" class="' . $cls . '">' . $i . '</a> ';
    }
    if ($pag['current'] < $pag['total_pages']) {
        $html .= '<a href="' . $baseUrl . $sep . 'page=' . ($pag['current'] + 1) . '" class="btn btn-sm">Next &raquo;</a>';
    }
    $html .= '</nav>';
    return $html;
}

/* ── Image upload helper ─────────────────────────────── */

function uploadListingImage(array $file): array {
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'error' => 'Upload error.'];
    }
    if ($file['size'] > MAX_FILE_SIZE) {
        return ['success' => false, 'error' => 'File exceeds 2 MB limit.'];
    }
    $mime = mime_content_type($file['tmp_name']);
    if (!in_array($mime, ALLOWED_IMAGE_TYPES, true)) {
        return ['success' => false, 'error' => 'Only JPG, PNG, GIF, and WebP images are allowed.'];
    }
    // Create upload directory if needed
    if (!is_dir(UPLOAD_DIR)) {
        mkdir(UPLOAD_DIR, 0755, true);
    }
    $extensions = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/gif'  => 'gif',
        'image/webp' => 'webp',
    ];
    $filename = uniqid('img_', true) . '.' . $extensions[$mime];
    $dest     = UPLOAD_DIR . $filename;
    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        return ['success' => false, 'error' => 'Failed to save file.'];
    }
    return ['success' => true, 'filename' => $filename, 'path' => 'uploads/listings/' . $filename];
}

/* ── Listing helpers ─────────────────────────────────── */

function getListingPrimaryImage(int $listingId): ?string {
    $stmt = getDB()->prepare(
        'SELECT file_path FROM listing_images WHERE listing_id = ? ORDER BY is_primary DESC, sort_order ASC LIMIT 1'
    );
    $stmt->execute([$listingId]);
    $row = $stmt->fetch();
    return $row ? $row['file_path'] : null;
}

function getListingImages(int $listingId): array {
    $stmt = getDB()->prepare(
        'SELECT * FROM listing_images WHERE listing_id = ? ORDER BY is_primary DESC, sort_order ASC'
    );
    $stmt->execute([$listingId]);
    return $stmt->fetchAll();
}

function formatPrice($amount): string {
    if ($amount === null) return 'N/A';
    return 'R ' . number_format((float)$amount, 2);
}

function listingTypeBadge(string $type): string {
    $map = [
        'SALE'         => '<span class="badge badge-sale">' . uiIcon('tag') . 'For Sale</span>',
        'SWAP'         => '<span class="badge badge-swap">' . uiIcon('repeat-2') . 'Swap</span>',
        'TIME_SERVICE' => '<span class="badge badge-time">' . uiIcon('calendar') . 'TimeBox</span>',
    ];
    return $map[$type] ?? '';
}

function statusBadge(string $status): string {
    $class = 'badge badge-' . strtolower($status);
    return '<span class="' . $class . '">' . uiIcon('circle-dot') . ucfirst($status) . '</span>';
}

/* ── Unread message count ────────────────────────────── */

function unreadMessageCount(?int $userId = null): int {
    $userId = $userId ?? currentUserId();
    if (!$userId) return 0;
    $stmt = getDB()->prepare(
        'SELECT COUNT(*) FROM messages m
         INNER JOIN conversations c ON c.id = m.conversation_id
         WHERE m.is_read = 0 AND m.sender_id != ?
           AND (c.user1_id = ? OR c.user2_id = ?)'
    );
    $stmt->execute([$userId, $userId, $userId]);
    return (int)$stmt->fetchColumn();
}

/* ── Time helpers ────────────────────────────────────── */

function timeAgo(string $datetime): string {
    $now  = new DateTime();
    $then = new DateTime($datetime);
    $diff = $now->diff($then);

    if ($diff->y > 0) return $diff->y . 'y ago';
    if ($diff->m > 0) return $diff->m . 'mo ago';
    if ($diff->d > 0) return $diff->d . 'd ago';
    if ($diff->h > 0) return $diff->h . 'h ago';
    if ($diff->i > 0) return $diff->i . 'm ago';
    return 'Just now';
}
