<?php
/**
 * Shared helper functions
 */
require_once __DIR__ . '/db.php';

function getDb(): PDO
{
    return Database::getInstance();
}

// --- Settings ---

function getSettings(): array
{
    $stmt = getDb()->query("SELECT setting_key, setting_value FROM user_settings");
    $settings = [];
    foreach ($stmt->fetchAll() as $row) {
        $settings[$row['setting_key']] = $row['setting_value'];
    }
    return $settings;
}

function getSetting(string $key, $default = null)
{
    $stmt = getDb()->prepare("SELECT setting_value FROM user_settings WHERE setting_key = ?");
    $stmt->execute([$key]);
    $row = $stmt->fetch();
    return $row ? $row['setting_value'] : $default;
}

// --- Categories ---

function getCategories(bool $activeOnly = true): array
{
    $sql = "SELECT * FROM categories" . ($activeOnly ? " WHERE is_active = 1" : "") . " ORDER BY sort_order, name";
    return getDb()->query($sql)->fetchAll();
}

function getCategoryById(int $id): ?array
{
    $stmt = getDb()->prepare("SELECT * FROM categories WHERE id = ?");
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    return $row ?: null;
}

// --- Events ---

function getEventsByDateRange(string $start, string $end, ?string $type = null): array
{
    $sql = "SELECT * FROM events WHERE is_active = 1 AND (
                (event_date BETWEEN ? AND ?) OR
                (end_date IS NOT NULL AND end_date BETWEEN ? AND ?) OR
                (event_date <= ? AND end_date >= ?)
            )";
    $params = [$start, $end, $start, $end, $start, $end];

    if ($type) {
        $sql .= " AND event_type = ?";
        $params[] = $type;
    }
    $sql .= " ORDER BY event_date ASC";

    $stmt = getDb()->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function getEventById(int $id): ?array
{
    $stmt = getDb()->prepare("SELECT * FROM events WHERE id = ?");
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function getAllActiveEvents(): array
{
    return getDb()->query("SELECT * FROM events WHERE is_active = 1 ORDER BY event_date ASC")->fetchAll();
}

function getUpcomingEvents(int $limit = 5): array
{
    $today = date('Y-m-d');
    $stmt = getDb()->prepare("SELECT * FROM events WHERE is_active = 1 AND event_date >= ? ORDER BY event_date ASC LIMIT ?");
    $stmt->execute([$today, $limit]);
    return $stmt->fetchAll();
}

function getEventCountByMonth(int $month, int $year): int
{
    $start = sprintf('%04d-%02d-01', $year, $month);
    $end = date('Y-m-t', strtotime($start));
    $stmt = getDb()->prepare("SELECT COUNT(*) as cnt FROM events WHERE is_active = 1 AND event_date BETWEEN ? AND ?");
    $stmt->execute([$start, $end]);
    return (int) $stmt->fetch()['cnt'];
}

// --- Campaigns ---

function getCampaigns(?string $status = null): array
{
    $sql = "SELECT c.*, e.title as event_title FROM campaigns c LEFT JOIN events e ON c.event_id = e.id";
    $params = [];
    if ($status) {
        $sql .= " WHERE c.status = ?";
        $params[] = $status;
    }
    $sql .= " ORDER BY c.start_date ASC";
    $stmt = getDb()->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function getActiveCampaignCount(): int
{
    $stmt = getDb()->query("SELECT COUNT(*) as cnt FROM campaigns WHERE status IN ('planned','active')");
    return (int) $stmt->fetch()['cnt'];
}

// --- Content Briefs ---

function getBriefByEventAndCategory(int $eventId, int $categoryId): ?array
{
    $stmt = getDb()->prepare("SELECT * FROM content_briefs WHERE event_id = ? AND category_id = ?");
    $stmt->execute([$eventId, $categoryId]);
    $row = $stmt->fetch();
    return $row ?: null;
}

// --- Date Helpers ---

function resolveFloatingDate(string $rule, int $year): string
{
    $map = [
        '3rd_monday_january'    => "third monday of january $year",
        '3rd_monday_february'   => "third monday of february $year",
        '2nd_sunday_may'        => "second sunday of may $year",
        'last_monday_may'       => "last monday of may $year",
        '3rd_sunday_june'       => "third sunday of june $year",
        '1st_monday_september'  => "first monday of september $year",
        '2nd_monday_october'    => "second monday of october $year",
        '4th_thursday_november' => "fourth thursday of november $year",
        '3rd_sunday_july'       => "third sunday of july $year",
        '1st_friday_june'       => "first friday of june $year",
    ];

    if (isset($map[$rule])) {
        return date('Y-m-d', strtotime($map[$rule]));
    }

    // Try parsing as a generic strtotime expression
    $ts = strtotime(str_replace('_', ' ', $rule) . " $year");
    if ($ts !== false) {
        return date('Y-m-d', $ts);
    }

    return "$year-01-01"; // fallback
}

function getEasterDate(int $year): string
{
    $base = new DateTime("$year-03-21");
    $days = easter_days($year);
    $base->modify("+{$days} days");
    return $base->format('Y-m-d');
}

function formatDateForICS(string $date): string
{
    return date('Ymd', strtotime($date));
}

function escapeICS(string $text): string
{
    $text = str_replace('\\', '\\\\', $text);
    $text = str_replace(';', '\\;', $text);
    $text = str_replace(',', '\\,', $text);
    $text = str_replace("\r\n", '\\n', $text);
    $text = str_replace("\n", '\\n', $text);
    return $text;
}

// --- Icon Mapping ---

function mapBiToMaterial(string $biIcon): string
{
    $map = [
        'bi-cart4'        => 'shopping_cart',
        'bi-laptop'       => 'laptop',
        'bi-cup-hot'      => 'local_cafe',
        'bi-heart-pulse'  => 'favorite',
        'bi-house-door'   => 'home',
        'bi-trophy'       => 'emoji_events',
        'bi-mortarboard'  => 'school',
        'bi-stars'        => 'auto_awesome',
        'bi-bank2'        => 'account_balance',
        'bi-people'       => 'people',
        'bi-briefcase'    => 'work',
    ];
    return $map[$biIcon] ?? $biIcon;
}

// --- Utility ---

function slugify(string $text): string
{
    $text = strtolower(trim($text));
    $text = preg_replace('/[^a-z0-9-]/', '-', $text);
    $text = preg_replace('/-+/', '-', $text);
    return trim($text, '-');
}

function jsonResponse(array $data, int $code = 200): void
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function sanitizeInput(string $input): string
{
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

function verifyCsrf(): void
{
    $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'], $token)) {
        jsonResponse(['error' => 'Invalid CSRF token'], 403);
    }
}

function flashMessage(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function getFlash(): ?array
{
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}
