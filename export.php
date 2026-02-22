<?php
/**
 * Marketing Calendar - ICS Export Handler
 *
 * Supports:
 *   ?scope=event&event_id=N       - Export single event
 *   ?scope=month&month=YYYY-MM    - Export all events in a month
 *   ?scope=campaign&campaign_id=N - Export campaign date range
 *   ?scope=all                    - Export full calendar year
 *   (no params)                   - Show export options page
 */
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/ics-generator.php';

$scope = $_GET['scope'] ?? '';
$includeBrief = (bool) ($_GET['include_brief'] ?? false);

if ($scope) {
    handleExport($scope, $includeBrief);
    exit;
}

// Show export options page
$pageTitle = 'Export Calendar';
require_once __DIR__ . '/includes/header.php';

$currentYear = (int) date('Y');
$months = [];
for ($m = 1; $m <= 12; $m++) {
    $months[] = [
        'value' => sprintf('%04d-%02d', $currentYear, $m),
        'label' => date('F Y', mktime(0, 0, 0, $m, 1, $currentYear)),
    ];
}
?>

<div class="container-wide main-content py-4">
    <div class="row">
        <div class="col l8 offset-l2 s12">
            <h5><i class="material-icons" style="vertical-align:middle">file_download</i> Export to Google Calendar</h5>

            <div class="card-panel blue lighten-4 blue-text text-darken-4">
                <i class="material-icons" style="vertical-align:middle;font-size:1.2rem">info</i>
                Export your marketing events as ICS files compatible with Google Calendar, Apple Calendar, and Microsoft Outlook.
                After downloading, open the file or import it into your calendar application.
            </div>

            <div class="row">
                <!-- Full Calendar Export -->
                <div class="col m6 s12">
                    <div class="card" style="height:100%">
                        <div class="card-content center-align">
                            <i class="material-icons blue-text" style="font-size: 3rem">date_range</i>
                            <h5 style="margin-top:1rem">Full Calendar</h5>
                            <p class="grey-text small">Export all <?= $currentYear ?> marketing events in one file.</p>
                            <a href="export.php?scope=all" class="btn waves-effect waves-light">
                                <i class="material-icons left">file_download</i>Export All Events
                            </a>
                            <div style="margin-top:0.75rem">
                                <a href="export.php?scope=all&include_brief=1" class="btn-flat btn-small waves-effect" style="border:1px solid #ccc">
                                    <i class="material-icons left" style="font-size:1rem">description</i>Include Brief Content
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Monthly Export -->
                <div class="col m6 s12">
                    <div class="card" style="height:100%">
                        <div class="card-content center-align">
                            <i class="material-icons green-text" style="font-size: 3rem">calendar_month</i>
                            <h5 style="margin-top:1rem">By Month</h5>
                            <p class="grey-text small">Export events for a specific month.</p>
                            <select id="monthSelect" class="browser-default" style="margin-bottom:0.75rem">
                                <?php foreach ($months as $m): ?>
                                <option value="<?= $m['value'] ?>" <?= $m['value'] === date('Y-m') ? 'selected' : '' ?>>
                                    <?= $m['label'] ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                            <button onclick="exportMonth()" class="btn waves-effect waves-light green">
                                <i class="material-icons left">file_download</i>Export Month
                            </button>
                        </div>
                    </div>
                </div>

                <!-- By Event Type -->
                <div class="col m6 s12">
                    <div class="card" style="height:100%">
                        <div class="card-content center-align">
                            <i class="material-icons orange-text" style="font-size: 3rem">label</i>
                            <h5 style="margin-top:1rem">By Event Type</h5>
                            <p class="grey-text small">Export events filtered by type.</p>
                            <select id="typeSelect" class="browser-default" style="margin-bottom:0.75rem">
                                <?php foreach (EVENT_TYPE_LABELS as $key => $label): ?>
                                <option value="<?= $key ?>"><?= $label ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button onclick="exportType()" class="btn waves-effect waves-light orange">
                                <i class="material-icons left">file_download</i>Export by Type
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Import Instructions -->
                <div class="col m6 s12">
                    <div class="card" style="height:100%">
                        <div class="card-content">
                            <h5><i class="material-icons" style="vertical-align:middle">help</i> How to Import</h5>
                            <div class="small">
                                <strong>Google Calendar:</strong>
                                <ol style="margin:0.5rem 0">
                                    <li>Go to <code>calendar.google.com</code></li>
                                    <li>Click the gear icon > Settings</li>
                                    <li>Select "Import & Export" from the left menu</li>
                                    <li>Click "Select file from your computer"</li>
                                    <li>Choose the downloaded .ics file</li>
                                    <li>Click "Import"</li>
                                </ol>
                                <strong>Apple Calendar:</strong>
                                <ol style="margin:0.5rem 0">
                                    <li>Double-click the .ics file</li>
                                    <li>Choose destination calendar</li>
                                    <li>Click "OK"</li>
                                </ol>
                                <strong>Outlook:</strong>
                                <ol style="margin:0.5rem 0 0 0">
                                    <li>Go to File > Open & Export > Import/Export</li>
                                    <li>Select "Import an iCalendar (.ics)"</li>
                                    <li>Browse to the file and click "OK"</li>
                                </ol>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function exportMonth() {
    const month = document.getElementById('monthSelect').value;
    window.location.href = 'export.php?scope=month&month=' + month;
}
function exportType() {
    const type = document.getElementById('typeSelect').value;
    window.location.href = 'export.php?scope=type&type=' + type;
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
<?php

// --- Export Handler ---
function handleExport(string $scope, bool $includeBrief): void
{
    $db = getDb();
    $ics = new ICSGenerator('Marketing Calendar', getSetting('timezone', 'America/New_York'));
    $filename = 'marketing-calendar';

    switch ($scope) {
        case 'event':
            $eventId = (int) ($_GET['event_id'] ?? 0);
            if ($eventId <= 0) { die('Invalid event ID'); }
            $event = getEventById($eventId);
            if (!$event) { die('Event not found'); }

            addEventToICS($ics, $event, $db, $includeBrief);
            $filename = 'marketing-' . ($event['slug'] ?? 'event');
            break;

        case 'month':
            $month = $_GET['month'] ?? date('Y-m');
            $start = $month . '-01';
            $end = date('Y-m-t', strtotime($start));
            $events = getEventsByDateRange($start, $end);

            foreach ($events as $event) {
                addEventToICS($ics, $event, $db, $includeBrief);
            }
            $filename = 'marketing-' . $month;
            break;

        case 'type':
            $type = $_GET['type'] ?? '';
            $stmt = $db->prepare("SELECT * FROM events WHERE is_active = 1 AND event_type = ? ORDER BY event_date ASC");
            $stmt->execute([$type]);
            $events = $stmt->fetchAll();

            foreach ($events as $event) {
                addEventToICS($ics, $event, $db, $includeBrief);
            }
            $filename = 'marketing-' . ($type ?: 'filtered');
            break;

        case 'campaign':
            $campaignId = (int) ($_GET['campaign_id'] ?? 0);
            $stmt = $db->prepare("SELECT c.*, e.* FROM campaigns c LEFT JOIN events e ON c.event_id = e.id WHERE c.id = ?");
            $stmt->execute([$campaignId]);
            $campaign = $stmt->fetch();

            if ($campaign) {
                $ics->addEvent(
                    'campaign-' . $campaignId . '@marketingcalendar.local',
                    'Campaign: ' . $campaign['title'],
                    $campaign['start_date'],
                    $campaign['end_date'],
                    $campaign['custom_notes'] ?? '',
                    '',
                    7
                );
            }
            $filename = 'marketing-campaign-' . $campaignId;
            break;

        case 'selected':
            $ids = $_GET['ids'] ?? '';
            $idList = array_filter(array_map('intval', explode(',', $ids)));
            if (empty($idList)) { die('No event IDs provided'); }
            $placeholders = implode(',', array_fill(0, count($idList), '?'));
            $stmt = $db->prepare("SELECT * FROM events WHERE id IN ($placeholders) AND is_active = 1 ORDER BY event_date ASC");
            $stmt->execute($idList);
            $events = $stmt->fetchAll();
            foreach ($events as $event) {
                addEventToICS($ics, $event, $db, $includeBrief);
            }
            $filename = 'marketing-selected-' . count($idList);
            break;

        case 'all':
        default:
            $year = (int) ($_GET['year'] ?? date('Y'));
            $events = getEventsByDateRange("$year-01-01", "$year-12-31");

            foreach ($events as $event) {
                addEventToICS($ics, $event, $db, $includeBrief);
            }
            $filename = "marketing-calendar-$year";
            break;
    }

    if ($ics->getEventCount() === 0) {
        die('No events to export');
    }

    $ics->output($filename . '.ics');
}

function addEventToICS(ICSGenerator $ics, array $event, PDO $db, bool $includeBrief): void
{
    $uid = 'event-' . $event['id'] . '-' . date('Y') . '@marketingcalendar.local';

    // Build description
    $desc = $event['description'] ?? '';
    $hashtags = json_decode($event['hashtags'] ?? '[]', true) ?: [];

    if ($includeBrief) {
        // Check for any generated briefs
        $stmt = $db->prepare("SELECT cb.*, cat.name as category_name FROM content_briefs cb JOIN categories cat ON cb.category_id = cat.id WHERE cb.event_id = ? AND cb.is_saved = 1 LIMIT 1");
        $stmt->execute([$event['id']]);
        $brief = $stmt->fetch();

        if ($brief) {
            $desc .= "\n\n--- MARKETING BRIEF ---";
            $desc .= "\nTheme: " . $brief['campaign_theme'];
            $desc .= "\nCategory: " . $brief['category_name'];
            $desc .= "\n\n" . $brief['campaign_description'];

            if ($brief['timeline_notes']) {
                $desc .= "\n\n--- TIMELINE ---\n" . $brief['timeline_notes'];
            }
        }
    }

    if (!empty($hashtags)) {
        $desc .= "\n\nHashtags: " . implode(' ', $hashtags);
    }

    $desc .= "\n\nMarketing Potential: " . ucfirst($event['marketing_potential']);
    $desc .= "\nEvent Type: " . (EVENT_TYPE_LABELS[$event['event_type']] ?? $event['event_type']);

    $ics->addEvent(
        $uid,
        '[MKT] ' . $event['title'],
        $event['event_date'],
        $event['end_date'],
        trim($desc),
        '',
        $event['prep_days_before']
    );
}
