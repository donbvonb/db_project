<?php
/**
 * Marketing Calendar - API Router (AJAX Endpoints)
 */
require_once __DIR__ . '/includes/functions.php';

$action = $_GET['action'] ?? $_POST['action'] ?? '';

switch ($action) {
    case 'events':
        handleEvents();
        break;
    case 'event_detail':
        handleEventDetail();
        break;
    case 'generate_brief':
        handleGenerateBrief();
        break;
    case 'save_brief':
        verifyCsrf();
        handleSaveBrief();
        break;
    case 'create_campaign':
        verifyCsrf();
        handleCreateCampaign();
        break;
    case 'update_campaign':
        verifyCsrf();
        handleUpdateCampaign();
        break;
    case 'delete_campaign':
        verifyCsrf();
        handleDeleteCampaign();
        break;
    case 'filter_events':
        handleFilterEvents();
        break;
    case 'settings':
        verifyCsrf();
        handleSettings();
        break;
    case 'get_notes':
        handleGetNotes();
        break;
    case 'add_note':
        verifyCsrf();
        handleAddNote();
        break;
    case 'delete_note':
        verifyCsrf();
        handleDeleteNote();
        break;
    case 'update_event_date':
        verifyCsrf();
        handleUpdateEventDate();
        break;
    case 'brief_history':
        handleBriefHistory();
        break;
    case 'get_campaigns':
        handleGetCampaigns();
        break;
    default:
        jsonResponse(['error' => 'Unknown action'], 400);
}

// --- Event Feed (FullCalendar) ---
function handleEvents(): void
{
    $start = $_GET['start'] ?? date('Y-m-01');
    $end = $_GET['end'] ?? date('Y-m-t');
    $types = array_filter(explode(',', $_GET['types'] ?? ''));

    $db = getDb();
    $sql = "SELECT * FROM events WHERE is_active = 1 AND (
                (event_date BETWEEN ? AND ?) OR
                (end_date IS NOT NULL AND end_date BETWEEN ? AND ?) OR
                (event_date <= ? AND end_date >= ?)
            )";
    $params = [$start, $end, $start, $end, $start, $end];

    if (!empty($types)) {
        $placeholders = implode(',', array_fill(0, count($types), '?'));
        $sql .= " AND event_type IN ($placeholders)";
        $params = array_merge($params, $types);
    }

    $sql .= " ORDER BY event_date ASC";
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $events = $stmt->fetchAll();

    // Expand recurring events into the visible range
    $events = expandRecurringEvents($events, $start, $end);

    $colors = EVENT_TYPE_COLORS;
    $output = [];
    foreach ($events as $evt) {
        $item = [
            'id'    => $evt['id'],
            'title' => $evt['title'],
            'start' => $evt['event_date'],
            'color' => $evt['color'] ?? ($colors[$evt['event_type']] ?? '#6c757d'),
            'allDay' => true,
            'extendedProps' => [
                'id'                 => $evt['id'],
                'description'        => $evt['description'],
                'event_type'         => $evt['event_type'],
                'marketing_potential' => $evt['marketing_potential'],
                'hashtags'           => json_decode($evt['hashtags'] ?? '[]', true) ?: [],
                'prep_days_before'   => $evt['prep_days_before'],
            ]
        ];
        if ($evt['end_date']) {
            // ICS/FullCalendar uses exclusive end date
            $item['end'] = date('Y-m-d', strtotime($evt['end_date'] . ' +1 day'));
        }
        $output[] = $item;
    }

    jsonResponse($output);
}

// --- Single Event Detail ---
function handleEventDetail(): void
{
    $id = (int) ($_GET['event_id'] ?? 0);
    if ($id <= 0) {
        jsonResponse(['error' => 'Invalid event ID'], 400);
    }

    $event = getEventById($id);
    if (!$event) {
        jsonResponse(['error' => 'Event not found'], 404);
    }

    $event['hashtags'] = json_decode($event['hashtags'] ?? '[]', true) ?: [];

    // Fetch related briefs
    $stmt = getDb()->prepare("SELECT cb.*, cat.name as category_name FROM content_briefs cb JOIN categories cat ON cb.category_id = cat.id WHERE cb.event_id = ?");
    $stmt->execute([$id]);
    $event['briefs'] = $stmt->fetchAll();

    jsonResponse($event);
}

// --- Generate Brief ---
function handleGenerateBrief(): void
{
    $eventId = (int) ($_REQUEST['event_id'] ?? 0);
    $categoryId = (int) ($_REQUEST['category_id'] ?? 0);

    if ($eventId <= 0 || $categoryId <= 0) {
        jsonResponse(['error' => 'Event ID and Category ID are required'], 400);
    }

    // Check for existing brief
    $existing = getBriefByEventAndCategory($eventId, $categoryId);
    if ($existing) {
        $existing['hashtags'] = json_decode($existing['hashtags'] ?? '[]', true) ?: [];
        $existing['social_facebook'] = json_decode($existing['social_facebook'] ?? '[]', true) ?: [];
        $existing['social_instagram'] = json_decode($existing['social_instagram'] ?? '[]', true) ?: [];
        $existing['social_twitter'] = json_decode($existing['social_twitter'] ?? '[]', true) ?: [];
        $existing['email_subjects'] = json_decode($existing['email_subjects'] ?? '[]', true) ?: [];
        $existing['campaign_ideas'] = json_decode($existing['campaign_ideas'] ?? '[]', true) ?: [];
        // Reconstruct nested timeline object for JS compatibility
        $existing['timeline'] = [
            'prep_date'    => $existing['timeline_prep_date'] ?? null,
            'launch_date'  => $existing['timeline_launch_date'] ?? null,
            'followup_date'=> $existing['timeline_followup_date'] ?? null,
            'notes'        => $existing['timeline_notes'] ?? '',
        ];
        $existing['is_existing'] = true;
        jsonResponse($existing);
        return;
    }

    require_once __DIR__ . '/includes/content-engine.php';

    $engine = new ContentEngine(getDb());
    $brief = $engine->generate($eventId, $categoryId);

    if (isset($brief['error'])) {
        jsonResponse($brief, 400);
    }

    // Save to database
    $db = getDb();
    $stmt = $db->prepare("INSERT INTO content_briefs
        (event_id, category_id, campaign_theme, campaign_description, social_facebook, social_instagram, social_twitter, email_subjects, hashtags, campaign_ideas, timeline_prep_date, timeline_launch_date, timeline_followup_date, timeline_notes)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

    $stmt->execute([
        $eventId,
        $categoryId,
        $brief['campaign_theme'],
        $brief['campaign_description'],
        json_encode($brief['social_facebook']),
        json_encode($brief['social_instagram']),
        json_encode($brief['social_twitter']),
        json_encode($brief['email_subjects']),
        json_encode($brief['hashtags']),
        json_encode($brief['campaign_ideas']),
        $brief['timeline']['prep_date'],
        $brief['timeline']['launch_date'],
        $brief['timeline']['followup_date'],
        $brief['timeline']['notes'],
    ]);

    $brief['id'] = $db->lastInsertId();
    $brief['is_existing'] = false;

    jsonResponse($brief);
}

// --- Save/Favorite Brief ---
function handleSaveBrief(): void
{
    $briefId = (int) ($_POST['brief_id'] ?? 0);
    $saved = (int) ($_POST['is_saved'] ?? 1);

    if ($briefId <= 0) {
        jsonResponse(['error' => 'Brief ID required'], 400);
    }

    $stmt = getDb()->prepare("UPDATE content_briefs SET is_saved = ? WHERE id = ?");
    $stmt->execute([$saved, $briefId]);

    jsonResponse(['success' => true]);
}

// --- Campaign CRUD ---
function handleCreateCampaign(): void
{
    $title = sanitizeInput($_POST['title'] ?? '');
    $startDate = $_POST['start_date'] ?? '';
    $endDate = $_POST['end_date'] ?? '';
    $eventId = (int) ($_POST['event_id'] ?? 0) ?: null;
    $categoryId = (int) ($_POST['category_id'] ?? 0) ?: null;
    $briefId = (int) ($_POST['brief_id'] ?? 0) ?: null;
    $channels = $_POST['channels'] ?? '[]';
    $notes = sanitizeInput($_POST['custom_notes'] ?? '');
    $color = $_POST['color'] ?? '#0d6efd';

    if (!$title || !$startDate || !$endDate) {
        jsonResponse(['error' => 'Title, start date, and end date are required'], 400);
    }

    $stmt = getDb()->prepare("INSERT INTO campaigns (title, event_id, category_id, brief_id, status, start_date, end_date, channels, custom_notes, color) VALUES (?, ?, ?, ?, 'planned', ?, ?, ?, ?, ?)");
    $stmt->execute([$title, $eventId, $categoryId, $briefId, $startDate, $endDate, $channels, $notes, $color]);

    jsonResponse(['success' => true, 'id' => getDb()->lastInsertId()]);
}

function handleUpdateCampaign(): void
{
    $id = (int) ($_POST['campaign_id'] ?? 0);
    $status = $_POST['status'] ?? '';

    $valid = ['draft', 'planned', 'active', 'completed', 'cancelled'];
    if ($id <= 0 || !in_array($status, $valid)) {
        jsonResponse(['error' => 'Invalid parameters'], 400);
    }

    $stmt = getDb()->prepare("UPDATE campaigns SET status = ? WHERE id = ?");
    $stmt->execute([$status, $id]);

    jsonResponse(['success' => true]);
}

function handleDeleteCampaign(): void
{
    $id = (int) ($_POST['campaign_id'] ?? 0);
    if ($id <= 0) {
        jsonResponse(['error' => 'Campaign ID required'], 400);
    }

    $stmt = getDb()->prepare("DELETE FROM campaigns WHERE id = ?");
    $stmt->execute([$id]);

    jsonResponse(['success' => true]);
}

// --- Filtered Events List ---
function handleFilterEvents(): void
{
    $type = $_GET['type'] ?? '';
    $month = (int) ($_GET['month'] ?? 0);
    $year = (int) ($_GET['year'] ?? date('Y'));
    $search = $_GET['search'] ?? '';

    $sql = "SELECT * FROM events WHERE is_active = 1";
    $params = [];

    if ($type) {
        $sql .= " AND event_type = ?";
        $params[] = $type;
    }

    if ($month > 0) {
        $start = sprintf('%04d-%02d-01', $year, $month);
        $end = date('Y-m-t', strtotime($start));
        $sql .= " AND event_date BETWEEN ? AND ?";
        $params[] = $start;
        $params[] = $end;
    }

    if ($search) {
        $sql .= " AND (title LIKE ? OR description LIKE ?)";
        $params[] = "%$search%";
        $params[] = "%$search%";
    }

    $sql .= " ORDER BY event_date ASC";

    if ($search) {
        $sql .= " LIMIT 10";
    }

    $stmt = getDb()->prepare($sql);
    $stmt->execute($params);

    jsonResponse($stmt->fetchAll());
}

// --- Settings ---
function handleSettings(): void
{
    $key = sanitizeInput($_POST['key'] ?? '');
    $value = sanitizeInput($_POST['value'] ?? '');

    if (!$key) {
        jsonResponse(['error' => 'Setting key required'], 400);
    }

    $stmt = getDb()->prepare("UPDATE user_settings SET setting_value = ? WHERE setting_key = ?");
    $stmt->execute([$value, $key]);

    jsonResponse(['success' => true]);
}

// --- Event Notes ---
function handleGetNotes(): void
{
    $eventId = (int) ($_GET['event_id'] ?? 0);
    if ($eventId <= 0) {
        jsonResponse(['error' => 'Event ID required'], 400);
    }
    jsonResponse(getEventNotes($eventId));
}

function handleAddNote(): void
{
    $eventId = (int) ($_POST['event_id'] ?? 0);
    $text = trim($_POST['note_text'] ?? '');
    if ($eventId <= 0 || !$text) {
        jsonResponse(['error' => 'Event ID and note text required'], 400);
    }
    $id = addEventNote($eventId, sanitizeInput($text));
    jsonResponse(['success' => true, 'id' => $id]);
}

function handleDeleteNote(): void
{
    $noteId = (int) ($_POST['note_id'] ?? 0);
    if ($noteId <= 0) {
        jsonResponse(['error' => 'Note ID required'], 400);
    }
    deleteEventNote($noteId);
    jsonResponse(['success' => true]);
}

// --- Update Event Date (Drag-Drop) ---
function handleUpdateEventDate(): void
{
    $eventId = (int) ($_POST['event_id'] ?? 0);
    $newDate = $_POST['new_date'] ?? '';
    $newEndDate = $_POST['new_end_date'] ?? null;

    if ($eventId <= 0 || !$newDate) {
        jsonResponse(['error' => 'Event ID and new date required'], 400);
    }

    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $newDate)) {
        jsonResponse(['error' => 'Invalid date format'], 400);
    }

    $db = getDb();
    if ($newEndDate && preg_match('/^\d{4}-\d{2}-\d{2}$/', $newEndDate)) {
        // FullCalendar sends exclusive end date, convert to inclusive
        $inclusiveEnd = date('Y-m-d', strtotime($newEndDate . ' -1 day'));
        $stmt = $db->prepare("UPDATE events SET event_date = ?, end_date = ? WHERE id = ?");
        $stmt->execute([$newDate, $inclusiveEnd, $eventId]);
    } else {
        $stmt = $db->prepare("UPDATE events SET event_date = ? WHERE id = ?");
        $stmt->execute([$newDate, $eventId]);
    }

    jsonResponse(['success' => true]);
}

// --- Brief History ---
function handleBriefHistory(): void
{
    $limit = (int) ($_GET['limit'] ?? 50);
    jsonResponse(getAllBriefs(min($limit, 100)));
}

// --- Get Campaigns (for Kanban refresh) ---
function handleGetCampaigns(): void
{
    jsonResponse(getCampaignsByStatus());
}
