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

// --- Event Notes ---

function getEventNotes(int $eventId): array
{
    $stmt = getDb()->prepare("SELECT * FROM event_notes WHERE event_id = ? ORDER BY created_at DESC");
    $stmt->execute([$eventId]);
    return $stmt->fetchAll();
}

function addEventNote(int $eventId, string $text): int
{
    $stmt = getDb()->prepare("INSERT INTO event_notes (event_id, note_text) VALUES (?, ?)");
    $stmt->execute([$eventId, $text]);
    return (int) getDb()->lastInsertId();
}

function deleteEventNote(int $noteId): void
{
    getDb()->prepare("DELETE FROM event_notes WHERE id = ?")->execute([$noteId]);
}

// --- Recurring Events ---

function expandRecurringEvents(array $events, string $rangeStart, string $rangeEnd): array
{
    $expanded = [];
    $rangeStartTs = strtotime($rangeStart);
    $rangeEndTs = strtotime($rangeEnd);
    $currentYear = (int) date('Y', $rangeStartTs);
    $endYear = (int) date('Y', $rangeEndTs);

    foreach ($events as $evt) {
        $recurrence = $evt['recurrence'] ?? 'none';

        if ($recurrence === 'none' || $recurrence === '') {
            $expanded[] = $evt;
            continue;
        }

        $origYear = (int) date('Y', strtotime($evt['event_date']));
        $origMonth = (int) date('m', strtotime($evt['event_date']));
        $origDay = (int) date('d', strtotime($evt['event_date']));
        $duration = 0;
        if ($evt['end_date']) {
            $duration = (strtotime($evt['end_date']) - strtotime($evt['event_date'])) / 86400;
        }

        for ($y = $currentYear; $y <= $endYear; $y++) {
            $newDate = null;

            if ($recurrence === 'yearly_fixed') {
                $newDate = sprintf('%04d-%02d-%02d', $y, $origMonth, min($origDay, (int) date('t', mktime(0, 0, 0, $origMonth, 1, $y))));
            } elseif ($recurrence === 'yearly_floating' && $evt['recurrence_rule']) {
                $newDate = resolveFloatingDate($evt['recurrence_rule'], $y);
            } elseif ($recurrence === 'custom' && $evt['recurrence_rule']) {
                $newDate = resolveFloatingDate($evt['recurrence_rule'], $y);
            }

            if (!$newDate) continue;

            $newDateTs = strtotime($newDate);
            $newEndDate = $duration > 0 ? date('Y-m-d', $newDateTs + ($duration * 86400)) : null;
            $newEndTs = $newEndDate ? strtotime($newEndDate) : $newDateTs;

            if ($newEndTs >= $rangeStartTs && $newDateTs <= $rangeEndTs) {
                $instance = $evt;
                $instance['event_date'] = $newDate;
                $instance['end_date'] = $newEndDate;
                $instance['year'] = $y;
                $expanded[] = $instance;
            }
        }
    }

    return $expanded;
}

// --- Brief History ---

function getAllBriefs(int $limit = 50): array
{
    $stmt = getDb()->prepare("SELECT cb.id, cb.event_id, cb.category_id, cb.campaign_theme, cb.is_saved, cb.generated_at,
            e.title as event_title, e.event_date, cat.name as category_name, cat.color as category_color
        FROM content_briefs cb
        JOIN events e ON cb.event_id = e.id
        JOIN categories cat ON cb.category_id = cat.id
        ORDER BY cb.generated_at DESC
        LIMIT ?");
    $stmt->execute([$limit]);
    return $stmt->fetchAll();
}

// --- Analytics ---

function getEventCountsByType(): array
{
    return getDb()->query("SELECT event_type, COUNT(*) as count FROM events WHERE is_active = 1 GROUP BY event_type ORDER BY count DESC")->fetchAll();
}

function getEventCountsByMonth(int $year): array
{
    $stmt = getDb()->prepare("SELECT MONTH(event_date) as month, COUNT(*) as count FROM events WHERE is_active = 1 AND YEAR(event_date) = ? GROUP BY MONTH(event_date) ORDER BY month");
    $stmt->execute([$year]);
    return $stmt->fetchAll();
}

function getPotentialDistribution(): array
{
    return getDb()->query("SELECT marketing_potential, COUNT(*) as count FROM events WHERE is_active = 1 GROUP BY marketing_potential")->fetchAll();
}

function getBriefsGeneratedCount(): int
{
    return (int) getDb()->query("SELECT COUNT(*) as cnt FROM content_briefs")->fetch()['cnt'];
}

function getBriefCountsByMonth(int $year): array
{
    $stmt = getDb()->prepare("SELECT MONTH(generated_at) as month, COUNT(*) as count FROM content_briefs WHERE YEAR(generated_at) = ? GROUP BY MONTH(generated_at) ORDER BY month");
    $stmt->execute([$year]);
    return $stmt->fetchAll();
}

function getCampaignCountsByStatus(): array
{
    return getDb()->query("SELECT status, COUNT(*) as count FROM campaigns GROUP BY status")->fetchAll();
}

function getCampaignsByStatus(): array
{
    $stmt = getDb()->query("SELECT c.*, e.title as event_title, cat.name as category_name
        FROM campaigns c
        LEFT JOIN events e ON c.event_id = e.id
        LEFT JOIN categories cat ON c.category_id = cat.id
        ORDER BY c.start_date ASC");
    $result = [];
    foreach ($stmt->fetchAll() as $row) {
        $result[$row['status']][] = $row;
    }
    return $result;
}

// --- CSV Import/Export ---

function exportEventsAsCsv(): void
{
    $events = getDb()->query("SELECT id, title, description, event_date, end_date, event_type, recurrence, recurrence_rule, hashtags, marketing_potential, prep_days_before, is_system, is_active FROM events ORDER BY event_date ASC")->fetchAll();

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=marketing-events-' . date('Y-m-d') . '.csv');

    $out = fopen('php://output', 'w');
    fputcsv($out, ['title', 'description', 'event_date', 'end_date', 'event_type', 'recurrence', 'recurrence_rule', 'hashtags', 'marketing_potential', 'prep_days_before']);

    foreach ($events as $evt) {
        fputcsv($out, [
            $evt['title'],
            $evt['description'],
            $evt['event_date'],
            $evt['end_date'],
            $evt['event_type'],
            $evt['recurrence'],
            $evt['recurrence_rule'],
            $evt['hashtags'],
            $evt['marketing_potential'],
            $evt['prep_days_before'],
        ]);
    }
    fclose($out);
}

function parseCsvImport(string $filePath): array
{
    $rows = [];
    $errors = [];
    $handle = fopen($filePath, 'r');
    if (!$handle) {
        return ['rows' => [], 'errors' => ['Could not open uploaded file.']];
    }

    $header = fgetcsv($handle);
    if (!$header) {
        fclose($handle);
        return ['rows' => [], 'errors' => ['CSV file is empty.']];
    }

    $header = array_map('strtolower', array_map('trim', $header));
    $required = ['title', 'event_date', 'event_type'];
    foreach ($required as $col) {
        if (!in_array($col, $header)) {
            fclose($handle);
            return ['rows' => [], 'errors' => ["Missing required column: $col"]];
        }
    }

    $lineNum = 1;
    while (($data = fgetcsv($handle)) !== false) {
        $lineNum++;
        $row = array_combine($header, array_pad($data, count($header), ''));
        $rowErrors = validateEventRow($row, $lineNum);
        if (!empty($rowErrors)) {
            $errors = array_merge($errors, $rowErrors);
        }
        $rows[] = $row;
    }
    fclose($handle);

    return ['rows' => $rows, 'errors' => $errors];
}

function validateEventRow(array $row, int $line): array
{
    $errors = [];
    if (empty(trim($row['title'] ?? ''))) {
        $errors[] = "Row $line: Title is required.";
    }
    if (empty(trim($row['event_date'] ?? '')) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', trim($row['event_date']))) {
        $errors[] = "Row $line: Valid event_date (YYYY-MM-DD) is required.";
    }
    $validTypes = ['holiday', 'shopping', 'social_media_day', 'awareness_month', 'seasonal', 'custom'];
    if (!in_array(trim($row['event_type'] ?? ''), $validTypes)) {
        $errors[] = "Row $line: Invalid event_type. Must be one of: " . implode(', ', $validTypes);
    }
    return $errors;
}

function importEvents(array $rows): int
{
    $db = getDb();
    $stmt = $db->prepare("INSERT INTO events (title, slug, description, event_date, end_date, event_type, recurrence, recurrence_rule, hashtags, marketing_potential, prep_days_before, is_system) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0)");

    $count = 0;
    foreach ($rows as $row) {
        $title = trim($row['title'] ?? '');
        $eventDate = trim($row['event_date'] ?? '');
        $endDate = trim($row['end_date'] ?? '') ?: null;
        $eventType = trim($row['event_type'] ?? 'custom');
        $recurrence = trim($row['recurrence'] ?? 'none');
        $recurrenceRule = trim($row['recurrence_rule'] ?? '') ?: null;
        $hashtags = trim($row['hashtags'] ?? '[]');
        $potential = trim($row['marketing_potential'] ?? 'medium');
        $prepDays = (int) ($row['prep_days_before'] ?? 14) ?: 14;

        if (!$title || !$eventDate) continue;

        // Ensure hashtags is valid JSON
        if ($hashtags && $hashtags[0] !== '[') {
            $hashtags = json_encode(array_map('trim', explode(',', $hashtags)));
        }

        $stmt->execute([
            $title, slugify($title), trim($row['description'] ?? ''),
            $eventDate, $endDate, $eventType, $recurrence, $recurrenceRule,
            $hashtags, $potential, $prepDays
        ]);
        $count++;
    }
    return $count;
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
