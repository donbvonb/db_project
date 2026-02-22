<?php
/**
 * Marketing Calendar - Event Management (CRUD)
 */
$pageTitle = 'Manage Events';
require_once __DIR__ . '/includes/header.php';

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $postAction = $_POST['form_action'] ?? '';

    if ($postAction === 'create' || $postAction === 'update') {
        $title = sanitizeInput($_POST['title'] ?? '');
        $eventDate = $_POST['event_date'] ?? '';
        $endDate = $_POST['end_date'] ?: null;
        $eventType = $_POST['event_type'] ?? 'custom';
        $description = sanitizeInput($_POST['description'] ?? '');
        $potential = $_POST['marketing_potential'] ?? 'medium';
        $prepDays = (int) ($_POST['prep_days_before'] ?? 14);
        $hashtagsRaw = trim($_POST['hashtags_raw'] ?? '');
        $hashtags = $hashtagsRaw ? json_encode(array_map('trim', explode(',', $hashtagsRaw))) : '[]';
        $recurrence = $_POST['recurrence'] ?? 'none';
        $recurrenceRule = trim($_POST['recurrence_rule'] ?? '') ?: null;

        if (!$title || !$eventDate) {
            flashMessage('danger', 'Title and event date are required.');
        } else {
            $db = getDb();
            if ($postAction === 'create') {
                $stmt = $db->prepare("INSERT INTO events (title, slug, description, event_date, end_date, event_type, recurrence, recurrence_rule, hashtags, marketing_potential, prep_days_before, is_system) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0)");
                $stmt->execute([$title, slugify($title), $description, $eventDate, $endDate, $eventType, $recurrence, $recurrenceRule, $hashtags, $potential, $prepDays]);
                flashMessage('success', "Event '$title' created successfully!");
            } else {
                $id = (int) ($_POST['event_id'] ?? 0);
                $stmt = $db->prepare("UPDATE events SET title = ?, slug = ?, description = ?, event_date = ?, end_date = ?, event_type = ?, recurrence = ?, recurrence_rule = ?, hashtags = ?, marketing_potential = ?, prep_days_before = ? WHERE id = ?");
                $stmt->execute([$title, slugify($title), $description, $eventDate, $endDate, $eventType, $recurrence, $recurrenceRule, $hashtags, $potential, $prepDays, $id]);
                flashMessage('success', "Event '$title' updated successfully!");
            }
        }
        header('Location: events.php');
        exit;
    }

    if ($postAction === 'delete') {
        $id = (int) ($_POST['event_id'] ?? 0);
        $event = getEventById($id);
        if ($event && !$event['is_system']) {
            $db = getDb();
            $db->prepare("DELETE FROM events WHERE id = ? AND is_system = 0")->execute([$id]);
            flashMessage('success', 'Event deleted.');
        } else {
            flashMessage('warning', 'System events cannot be deleted. You can deactivate them instead.');
        }
        header('Location: events.php');
        exit;
    }

    if ($postAction === 'duplicate') {
        $id = (int) ($_POST['event_id'] ?? 0);
        $event = getEventById($id);
        if ($event) {
            $db = getDb();
            $newTitle = $event['title'] . ' (Copy)';
            $stmt = $db->prepare("INSERT INTO events (title, slug, description, event_date, end_date, event_type, recurrence, recurrence_rule, hashtags, marketing_potential, prep_days_before, is_system) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0)");
            $stmt->execute([
                $newTitle, slugify($newTitle), $event['description'],
                $event['event_date'], $event['end_date'], $event['event_type'],
                $event['recurrence'], $event['recurrence_rule'], $event['hashtags'],
                $event['marketing_potential'], $event['prep_days_before']
            ]);
            flashMessage('success', "Event duplicated as '$newTitle'.");
        } else {
            flashMessage('danger', 'Event not found.');
        }
        header('Location: events.php');
        exit;
    }

    if ($postAction === 'toggle') {
        $id = (int) ($_POST['event_id'] ?? 0);
        $active = (int) ($_POST['is_active'] ?? 0);
        getDb()->prepare("UPDATE events SET is_active = ? WHERE id = ?")->execute([$active, $id]);
        flashMessage('success', $active ? 'Event activated.' : 'Event deactivated.');
        header('Location: events.php');
        exit;
    }
}

// Filters
$filterType = $_GET['type'] ?? '';
$filterMonth = $_GET['month'] ?? '';
$searchQuery = $_GET['search'] ?? '';
$showNew = isset($_GET['action']) && $_GET['action'] === 'new';

// Fetch events
$sql = "SELECT * FROM events WHERE 1=1";
$params = [];

if ($filterType) {
    $sql .= " AND event_type = ?";
    $params[] = $filterType;
}

if ($filterMonth) {
    $year = (int) date('Y');
    $month = (int) $filterMonth;
    $start = sprintf('%04d-%02d-01', $year, $month);
    $end = date('Y-m-t', strtotime($start));
    $sql .= " AND event_date BETWEEN ? AND ?";
    $params[] = $start;
    $params[] = $end;
}

if ($searchQuery) {
    $sql .= " AND (title LIKE ? OR description LIKE ?)";
    $params[] = "%$searchQuery%";
    $params[] = "%$searchQuery%";
}

$sql .= " ORDER BY event_date ASC";
$stmt = getDb()->prepare($sql);
$stmt->execute($params);
$events = $stmt->fetchAll();

$typeLabels = EVENT_TYPE_LABELS;
$potentialLabels = POTENTIAL_LABELS;
?>

<div class="container-wide main-content py-4">
    <div class="row">
        <div class="col s6">
            <h5><i class="material-icons" style="vertical-align:middle">date_range</i> Manage Events</h5>
        </div>
        <div class="col s6 hide-on-med-and-down" style="text-align:right">
            <a class="btn waves-effect waves-light modal-trigger" href="#eventFormModal" onclick="resetForm()">
                <i class="material-icons left">add_circle</i>Add Custom Event
            </a>
        </div>
    </div>

    <!-- Filters -->
    <div class="card mb-3">
        <div class="card-content py-2">
            <form method="GET" class="row" style="margin-bottom:0">
                <div class="col l2 m3 s12" style="padding-top:0.5rem">
                    <select name="type" class="browser-default" style="font-size:0.85rem">
                        <option value="">All Types</option>
                        <?php foreach ($typeLabels as $key => $label): ?>
                        <option value="<?= $key ?>" <?= $filterType === $key ? 'selected' : '' ?>><?= $label ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col l2 m3 s12" style="padding-top:0.5rem">
                    <select name="month" class="browser-default" style="font-size:0.85rem">
                        <option value="">All Months</option>
                        <?php for ($m = 1; $m <= 12; $m++): ?>
                        <option value="<?= $m ?>" <?= $filterMonth == $m ? 'selected' : '' ?>><?= date('F', mktime(0,0,0,$m,1)) ?></option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div class="col l3 m3 s12" style="padding-top:0.5rem">
                    <input type="text" name="search" placeholder="Search events..." value="<?= htmlspecialchars($searchQuery) ?>" style="font-size:0.85rem;height:2.2rem;margin:0;border:1px solid #ccc;padding:0 0.5rem;border-radius:4px">
                </div>
                <div class="col l3 m3 s12" style="padding-top:0.5rem;display:flex;gap:0.5rem;align-items:center">
                    <button type="submit" class="btn btn-small waves-effect waves-light">
                        <i class="material-icons left">filter_list</i>Filter
                    </button>
                    <a href="events.php" class="btn-flat btn-small waves-effect">Clear</a>
                    <span class="new badge grey" data-badge-caption="events" style="float:none"><?= count($events) ?></span>
                </div>
            </form>
        </div>
    </div>

    <!-- Events Table -->
    <div class="card">
        <div style="overflow-x:auto">
            <table class="striped highlight">
                <thead>
                    <tr>
                        <th style="width:40px"><label><input type="checkbox" class="filled-in" id="selectAllEvents"><span></span></label></th>
                        <th>Event</th>
                        <th>Date</th>
                        <th>Type</th>
                        <th>Potential</th>
                        <th>Prep Days</th>
                        <th>Status</th>
                        <th style="text-align:right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($events)): ?>
                    <tr><td colspan="8" class="center-align grey-text" style="padding:2rem">No events found.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($events as $evt): ?>
                    <tr class="<?= !$evt['is_active'] ? 'grey lighten-3' : '' ?>">
                        <td><label><input type="checkbox" class="filled-in bulk-select-cb" value="<?= $evt['id'] ?>"><span></span></label></td>
                        <td>
                            <div class="flex-row flex-gap-1">
                                <span class="type-dot type-dot-<?= $evt['event_type'] ?>"></span>
                                <div>
                                    <strong class="small"><?= htmlspecialchars($evt['title']) ?></strong>
                                    <?php if (!$evt['is_system']): ?>
                                        <span class="badge-custom ms-1" style="font-size:0.55rem;padding:0.1rem 0.3rem;border-radius:3px;color:#fff;display:inline-block">Custom</span>
                                    <?php endif; ?>
                                    <?php if ($evt['description']): ?>
                                        <div class="grey-text" style="font-size:0.75rem"><?= htmlspecialchars(mb_substr($evt['description'], 0, 80)) ?><?= mb_strlen($evt['description']) > 80 ? '...' : '' ?></div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </td>
                        <td class="small">
                            <?= date('M j, Y', strtotime($evt['event_date'])) ?>
                            <?php if ($evt['end_date']): ?>
                                <br><span class="grey-text">to <?= date('M j', strtotime($evt['end_date'])) ?></span>
                            <?php endif; ?>
                        </td>
                        <td><span class="badge-<?= $evt['event_type'] ?>" style="font-size:0.7rem;display:inline-block;padding:0.1rem 0.4rem;border-radius:4px;color:#fff"><?= $typeLabels[$evt['event_type']] ?? $evt['event_type'] ?></span></td>
                        <td><span class="potential-<?= $evt['marketing_potential'] ?>" style="font-size:0.7rem;display:inline-block;padding:0.1rem 0.4rem;border-radius:4px;color:#fff"><?= ucfirst($evt['marketing_potential']) ?></span></td>
                        <td class="small"><?= $evt['prep_days_before'] ?> days</td>
                        <td>
                            <form method="POST" style="display:inline">
                                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                                <input type="hidden" name="form_action" value="toggle">
                                <input type="hidden" name="event_id" value="<?= $evt['id'] ?>">
                                <input type="hidden" name="is_active" value="<?= $evt['is_active'] ? 0 : 1 ?>">
                                <button type="submit" class="btn-flat btn-small waves-effect <?= $evt['is_active'] ? 'green-text' : 'grey-text' ?>" style="font-size:0.7rem;padding:0 0.5rem">
                                    <?= $evt['is_active'] ? 'Active' : 'Inactive' ?>
                                </button>
                            </form>
                        </td>
                        <td style="text-align:right;white-space:nowrap">
                            <a href="generate.php?event_id=<?= $evt['id'] ?>" class="btn-flat btn-small waves-effect" title="Generate Brief" style="padding:0 0.5rem">
                                <i class="material-icons" style="font-size:1.2rem">auto_fix_high</i>
                            </a>
                            <a href="export.php?scope=event&event_id=<?= $evt['id'] ?>" class="btn-flat btn-small waves-effect green-text" title="Export ICS" style="padding:0 0.5rem">
                                <i class="material-icons" style="font-size:1.2rem">file_download</i>
                            </a>
                            <form method="POST" style="display:inline">
                                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                                <input type="hidden" name="form_action" value="duplicate">
                                <input type="hidden" name="event_id" value="<?= $evt['id'] ?>">
                                <button type="submit" class="btn-flat btn-small waves-effect" title="Duplicate" style="padding:0 0.5rem">
                                    <i class="material-icons" style="font-size:1.2rem">content_copy</i>
                                </button>
                            </form>
                            <button class="btn-flat btn-small waves-effect" title="Edit" style="padding:0 0.5rem" onclick="editEvent(<?= htmlspecialchars(json_encode($evt), ENT_QUOTES, 'UTF-8') ?>)">
                                <i class="material-icons" style="font-size:1.2rem">edit</i>
                            </button>
                            <?php if (!$evt['is_system']): ?>
                            <form method="POST" style="display:inline" onsubmit="return confirm('Delete this event?')">
                                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                                <input type="hidden" name="form_action" value="delete">
                                <input type="hidden" name="event_id" value="<?= $evt['id'] ?>">
                                <button type="submit" class="btn-flat btn-small waves-effect red-text" title="Delete" style="padding:0 0.5rem">
                                    <i class="material-icons" style="font-size:1.2rem">delete</i>
                                </button>
                            </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Bulk Export Bar -->
<div id="bulkExportBar" class="bulk-export-bar hide">
    <div class="container-wide flex-between">
        <span><strong id="bulkCount">0</strong> events selected</span>
        <button class="btn waves-effect waves-light green" onclick="exportSelected()">
            <i class="material-icons left">file_download</i>Export Selected (ICS)
        </button>
    </div>
</div>

<!-- FAB (Floating Action Button) for mobile -->
<div class="fixed-action-btn">
    <a class="btn-floating btn-large waves-effect waves-light blue modal-trigger" href="#eventFormModal" onclick="resetForm()">
        <i class="material-icons">add</i>
    </a>
    <ul>
        <li><a class="btn-floating green waves-effect waves-light tooltipped" data-position="left" data-tooltip="Export All" href="export.php?scope=all"><i class="material-icons">file_download</i></a></li>
        <li><a class="btn-floating purple waves-effect waves-light tooltipped" data-position="left" data-tooltip="Generate Brief" href="generate.php"><i class="material-icons">auto_fix_high</i></a></li>
    </ul>
</div>

<!-- Event Form Modal -->
<div id="eventFormModal" class="modal">
    <form method="POST">
        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
        <input type="hidden" name="form_action" id="formAction" value="create">
        <input type="hidden" name="event_id" id="formEventId" value="">

        <div class="modal-content">
            <h5 id="formModalTitle">Add Custom Event</h5>
            <div class="row" style="margin-bottom:0">
                <div class="col m8 s12">
                    <div class="input-field compact">
                        <input type="text" name="title" id="formTitle" required>
                        <label for="formTitle">Event Title *</label>
                    </div>
                </div>
                <div class="col m4 s12">
                    <label style="font-size:0.8rem;color:#9e9e9e">Event Type *</label>
                    <select name="event_type" id="formType" class="browser-default">
                        <?php foreach ($typeLabels as $key => $label): ?>
                        <option value="<?= $key ?>"><?= $label ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col m4 s12">
                    <div class="input-field compact">
                        <input type="text" name="event_date" id="formDate" class="datepicker" required>
                        <label for="formDate">Start Date *</label>
                    </div>
                </div>
                <div class="col m4 s12">
                    <div class="input-field compact">
                        <input type="text" name="end_date" id="formEndDate" class="datepicker">
                        <label for="formEndDate">End Date (optional)</label>
                    </div>
                </div>
                <div class="col m4 s12">
                    <div class="input-field compact">
                        <input type="number" name="prep_days_before" id="formPrep" value="14" min="1" max="90">
                        <label for="formPrep" class="active">Prep Days Before</label>
                    </div>
                </div>
                <div class="col m6 s12">
                    <label style="font-size:0.8rem;color:#9e9e9e">Marketing Potential</label>
                    <select name="marketing_potential" id="formPotential" class="browser-default">
                        <option value="low">Low</option>
                        <option value="medium" selected>Medium</option>
                        <option value="high">High</option>
                        <option value="critical">Critical</option>
                    </select>
                </div>
                <div class="col m6 s12">
                    <label style="font-size:0.8rem;color:#9e9e9e">Hashtags</label>
                    <div class="chips-hashtag" id="formChips" data-initial="[]"></div>
                    <input type="hidden" name="hashtags_raw" id="formHashtags" class="chips-value">
                </div>
                <div class="col m6 s12">
                    <label style="font-size:0.8rem;color:#9e9e9e">Recurrence</label>
                    <select name="recurrence" id="formRecurrence" class="browser-default" onchange="toggleRecurrenceRule()">
                        <option value="none">None</option>
                        <option value="yearly_fixed">Yearly (Fixed Date)</option>
                        <option value="yearly_floating">Yearly (Floating)</option>
                        <option value="custom">Custom</option>
                    </select>
                </div>
                <div class="col m6 s12" id="recurrenceRuleWrapper" style="display:none">
                    <div class="input-field compact">
                        <input type="text" name="recurrence_rule" id="formRecurrenceRule" placeholder="e.g. 3rd_monday_january">
                        <label for="formRecurrenceRule" class="active">Recurrence Rule</label>
                    </div>
                </div>
                <div class="col s12">
                    <div class="input-field compact">
                        <textarea name="description" id="formDescription" class="materialize-textarea"></textarea>
                        <label for="formDescription">Description</label>
                    </div>
                </div>
            </div>
        </div>
        <div class="modal-footer">
            <a href="#!" class="modal-close btn-flat waves-effect">Cancel</a>
            <button type="submit" class="btn waves-effect waves-light" id="formSubmitBtn">Create Event</button>
        </div>
    </form>
</div>

<script>
function toggleRecurrenceRule() {
    var val = document.getElementById('formRecurrence').value;
    var wrapper = document.getElementById('recurrenceRuleWrapper');
    wrapper.style.display = (val === 'yearly_floating' || val === 'custom') ? '' : 'none';
}

function resetForm() {
    document.getElementById('formAction').value = 'create';
    document.getElementById('formEventId').value = '';
    document.getElementById('formModalTitle').textContent = 'Add Custom Event';
    document.getElementById('formSubmitBtn').textContent = 'Create Event';
    document.getElementById('formTitle').value = '';
    document.getElementById('formType').value = 'custom';
    document.getElementById('formDate').value = '';
    document.getElementById('formEndDate').value = '';
    document.getElementById('formPrep').value = '14';
    document.getElementById('formPotential').value = 'medium';
    document.getElementById('formHashtags').value = '';
    document.getElementById('formDescription').value = '';
    document.getElementById('formRecurrence').value = 'none';
    document.getElementById('formRecurrenceRule').value = '';
    toggleRecurrenceRule();

    // Reset chips
    var chipsEl = document.getElementById('formChips');
    var instance = M.Chips.getInstance(chipsEl);
    if (instance) {
        while (instance.chipsData.length > 0) {
            instance.deleteChip(0);
        }
    }

    // Reset datepickers
    var dp1 = M.Datepicker.getInstance(document.getElementById('formDate'));
    var dp2 = M.Datepicker.getInstance(document.getElementById('formEndDate'));
    if (dp1) dp1.setDate(null);
    if (dp2) dp2.setDate(null);

    M.updateTextFields();
}

function editEvent(evt) {
    document.getElementById('formAction').value = 'update';
    document.getElementById('formEventId').value = evt.id;
    document.getElementById('formModalTitle').textContent = 'Edit Event';
    document.getElementById('formSubmitBtn').textContent = 'Update Event';
    document.getElementById('formTitle').value = evt.title || '';
    document.getElementById('formType').value = evt.event_type || 'custom';
    document.getElementById('formPrep').value = evt.prep_days_before || 14;
    document.getElementById('formPotential').value = evt.marketing_potential || 'medium';
    document.getElementById('formDescription').value = evt.description || '';
    document.getElementById('formRecurrence').value = evt.recurrence || 'none';
    document.getElementById('formRecurrenceRule').value = evt.recurrence_rule || '';
    toggleRecurrenceRule();

    // Set datepicker values
    document.getElementById('formDate').value = evt.event_date || '';
    document.getElementById('formEndDate').value = evt.end_date || '';
    var dp1 = M.Datepicker.getInstance(document.getElementById('formDate'));
    var dp2 = M.Datepicker.getInstance(document.getElementById('formEndDate'));
    if (dp1 && evt.event_date) dp1.setDate(new Date(evt.event_date + 'T12:00:00'));
    if (dp2 && evt.end_date) dp2.setDate(new Date(evt.end_date + 'T12:00:00'));

    // Set chips from hashtags JSON
    var chipsEl = document.getElementById('formChips');
    var instance = M.Chips.getInstance(chipsEl);
    if (instance) {
        while (instance.chipsData.length > 0) {
            instance.deleteChip(0);
        }
        try {
            var tags = JSON.parse(evt.hashtags || '[]');
            tags.forEach(function(tag) {
                instance.addChip({ tag: tag.trim() });
            });
        } catch(e) {}
    }
    var hidden = document.getElementById('formHashtags');
    if (instance && hidden) {
        hidden.value = instance.chipsData.map(function(c) { return c.tag; }).join(', ');
    }

    M.updateTextFields();
    M.textareaAutoResize(document.getElementById('formDescription'));

    var modal = M.Modal.getInstance(document.getElementById('eventFormModal'));
    if (modal) modal.open();
}

// Bulk select
(function() {
    var selectAll = document.getElementById('selectAllEvents');
    if (!selectAll) return;

    selectAll.addEventListener('change', function() {
        document.querySelectorAll('.bulk-select-cb').forEach(function(cb) {
            cb.checked = selectAll.checked;
        });
        updateBulkBar();
    });

    document.querySelectorAll('.bulk-select-cb').forEach(function(cb) {
        cb.addEventListener('change', updateBulkBar);
    });
})();

function updateBulkBar() {
    var checked = document.querySelectorAll('.bulk-select-cb:checked');
    var bar = document.getElementById('bulkExportBar');
    var count = document.getElementById('bulkCount');
    if (checked.length > 0) {
        bar.classList.remove('hide');
        count.textContent = checked.length;
    } else {
        bar.classList.add('hide');
    }
}

function exportSelected() {
    var ids = [];
    document.querySelectorAll('.bulk-select-cb:checked').forEach(function(cb) {
        ids.push(cb.value);
    });
    if (ids.length === 0) return;
    window.location.href = 'export.php?scope=selected&ids=' + ids.join(',');
}

<?php if ($showNew): ?>
document.addEventListener('DOMContentLoaded', function() {
    resetForm();
    var modal = M.Modal.getInstance(document.getElementById('eventFormModal'));
    if (modal) modal.open();
});
<?php endif; ?>
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
