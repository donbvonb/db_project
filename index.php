<?php
/**
 * Marketing Calendar - Dashboard
 */
$pageTitle = 'Dashboard';
require_once __DIR__ . '/includes/header.php';

$categories = getCategories();
$upcoming = getUpcomingEvents(7);
$currentMonth = (int) date('m');
$currentYear = (int) date('Y');
$thisMonthCount = getEventCountByMonth($currentMonth, $currentYear);
$campaignCount = getActiveCampaignCount();
$totalEvents = (int) getDb()->query("SELECT COUNT(*) as c FROM events WHERE is_active = 1")->fetch()['c'];

$typeColors = EVENT_TYPE_COLORS;
$typeLabels = EVENT_TYPE_LABELS;
?>

<!-- Parallax Header -->
<div class="parallax-header">
    <div class="container-wide">
        <div class="row" style="margin-bottom:0">
            <div class="col m6 s12">
                <h4><i class="material-icons" style="vertical-align:middle;font-size:1.8rem">dashboard</i> Marketing Dashboard</h4>
                <p style="margin:0.25rem 0 0 0;opacity:0.8;font-size:0.9rem"><?= date('F Y') ?> Overview</p>
            </div>
            <div class="col m6 s12" style="text-align:right;padding-top:0.5rem">
                <span class="stat-chip"><i class="material-icons">event</i> <?= $thisMonthCount ?> this month</span>
                <span class="stat-chip"><i class="material-icons">campaign</i> <?= $campaignCount ?> campaigns</span>
                <span class="stat-chip"><i class="material-icons">library_books</i> <?= $totalEvents ?> total</span>
            </div>
        </div>
    </div>
</div>

<div class="container-wide main-content">
    <div class="row">
        <!-- Sidebar -->
        <div class="col l3 m4 s12 sidebar">
            <ul class="collapsible" style="margin-top:0.5rem">
                <!-- Quick Stats -->
                <li class="active">
                    <div class="collapsible-header">
                        <i class="material-icons" style="font-size:1.1rem">assessment</i>
                        Quick Stats
                    </div>
                    <div class="collapsible-body">
                        <div class="row" style="margin-bottom:0">
                            <div class="col s6">
                                <div class="card stat-card">
                                    <div class="stat-value" style="color:var(--mc-primary)"><?= $thisMonthCount ?></div>
                                    <div class="stat-label">This Month</div>
                                </div>
                            </div>
                            <div class="col s6">
                                <div class="card stat-card" style="border-left-color: var(--mc-shopping)">
                                    <div class="stat-value" style="color: var(--mc-shopping)"><?= $campaignCount ?></div>
                                    <div class="stat-label">Campaigns</div>
                                </div>
                            </div>
                            <div class="col s6">
                                <div class="card stat-card" style="border-left-color: var(--mc-awareness)">
                                    <div class="stat-value" style="color: var(--mc-awareness)"><?= $totalEvents ?></div>
                                    <div class="stat-label">Total Events</div>
                                </div>
                            </div>
                            <div class="col s6">
                                <div class="card stat-card" style="border-left-color: var(--mc-seasonal)">
                                    <div class="stat-value" style="color: var(--mc-seasonal)"><?= count($categories) ?></div>
                                    <div class="stat-label">Categories</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </li>

                <!-- Filter by Type -->
                <li class="active">
                    <div class="collapsible-header">
                        <i class="material-icons" style="font-size:1.1rem">filter_list</i>
                        Filter by Type
                    </div>
                    <div class="collapsible-body">
                        <div class="filter-group">
                            <?php foreach ($typeLabels as $key => $label): ?>
                            <label style="display:flex;align-items:center;gap:0.25rem;padding:0.25rem 0">
                                <input type="checkbox" class="filled-in filter-type-cb" value="<?= $key ?>" checked>
                                <span style="padding-left:0;display:flex;align-items:center;gap:0.25rem">
                                    <span class="type-dot type-dot-<?= $key ?>"></span>
                                    <?= htmlspecialchars($label) ?>
                                </span>
                            </label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </li>

                <!-- Filter by Category -->
                <li class="active">
                    <div class="collapsible-header">
                        <i class="material-icons" style="font-size:1.1rem">category</i>
                        Category
                    </div>
                    <div class="collapsible-body">
                        <select id="categoryFilter" class="browser-default" style="font-size:0.9rem">
                            <option value="">All Categories</option>
                            <?php foreach ($categories as $cat): ?>
                            <option value="<?= $cat['id'] ?>"><?= htmlspecialchars($cat['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </li>

                <!-- Upcoming Events (Card Reveal) -->
                <li class="active">
                    <div class="collapsible-header">
                        <i class="material-icons" style="font-size:1.1rem">upcoming</i>
                        Upcoming Events
                    </div>
                    <div class="collapsible-body">
                        <?php if (empty($upcoming)): ?>
                            <p class="grey-text small">No upcoming events.</p>
                        <?php else: ?>
                            <?php foreach ($upcoming as $evt): ?>
                            <div class="card event-reveal-card" style="margin:0.25rem 0">
                                <div class="card-content activator" style="padding:0.5rem 0.75rem">
                                    <div class="flex-row flex-gap-1">
                                        <span class="type-dot type-dot-<?= $evt['event_type'] ?>"></span>
                                        <div style="flex:1;min-width:0">
                                            <strong class="small" style="display:block;overflow:hidden;text-overflow:ellipsis;white-space:nowrap"><?= htmlspecialchars($evt['title']) ?></strong>
                                            <span class="event-date"><?= date('M j, Y', strtotime($evt['event_date'])) ?></span>
                                        </div>
                                        <i class="material-icons activator grey-text" style="font-size:1rem;cursor:pointer">more_vert</i>
                                    </div>
                                </div>
                                <div class="card-reveal" style="padding:0.75rem">
                                    <span class="card-title" style="font-size:0.95rem;font-weight:600">
                                        <?= htmlspecialchars($evt['title']) ?>
                                        <i class="material-icons right" style="font-size:1.2rem">close</i>
                                    </span>
                                    <p style="font-size:0.8rem;color:var(--mc-text-muted);margin:0.25rem 0">
                                        <?= date('M j, Y', strtotime($evt['event_date'])) ?>
                                        <?php if ($evt['end_date']): ?> - <?= date('M j', strtotime($evt['end_date'])) ?><?php endif; ?>
                                    </p>
                                    <p style="font-size:0.8rem;margin:0.25rem 0">
                                        <?= htmlspecialchars($evt['description'] ? mb_substr($evt['description'], 0, 120) . (mb_strlen($evt['description']) > 120 ? '...' : '') : 'No description.') ?>
                                    </p>
                                    <div style="margin-top:0.5rem">
                                        <span class="badge-<?= $evt['event_type'] ?>" style="font-size:0.6rem;display:inline-block;padding:0.1rem 0.4rem;border-radius:4px;color:#fff"><?= $typeLabels[$evt['event_type']] ?? $evt['event_type'] ?></span>
                                        <span class="potential-<?= $evt['marketing_potential'] ?>" style="font-size:0.6rem;display:inline-block;padding:0.1rem 0.4rem;border-radius:4px;color:#fff"><?= ucfirst($evt['marketing_potential']) ?></span>
                                    </div>
                                    <div style="margin-top:0.5rem">
                                        <a href="generate.php?event_id=<?= $evt['id'] ?>" class="btn-flat btn-small waves-effect" style="padding:0 0.5rem;font-size:0.75rem">
                                            <i class="material-icons" style="font-size:0.9rem;vertical-align:middle">auto_fix_high</i> Brief
                                        </a>
                                        <a href="export.php?scope=event&event_id=<?= $evt['id'] ?>" class="btn-flat btn-small waves-effect green-text" style="padding:0 0.5rem;font-size:0.75rem">
                                            <i class="material-icons" style="font-size:0.9rem;vertical-align:middle">file_download</i> ICS
                                        </a>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </li>

                <!-- Quick Actions -->
                <li class="active">
                    <div class="collapsible-header">
                        <i class="material-icons" style="font-size:1.1rem">bolt</i>
                        Quick Actions
                    </div>
                    <div class="collapsible-body">
                        <div class="d-grid gap-2">
                            <a href="generate.php" class="btn btn-small waves-effect waves-light" style="width:100%">
                                <i class="material-icons left">auto_fix_high</i>Generate Brief
                            </a>
                            <a href="events.php?action=new" class="btn-flat btn-small waves-effect" style="width:100%;border:1px solid #ccc">
                                <i class="material-icons left">add_circle</i>Add Custom Event
                            </a>
                            <a href="export.php?scope=all" class="btn-flat btn-small waves-effect green-text" style="width:100%;border:1px solid #ccc">
                                <i class="material-icons left">file_download</i>Export All (ICS)
                            </a>
                        </div>
                    </div>
                </li>
            </ul>
        </div>

        <!-- Main Calendar Area -->
        <div class="col l9 m8 s12 py-3">
            <div id="calendar"></div>
        </div>
    </div>
</div>

<!-- Event Detail Modal -->
<div id="eventModal" class="modal">
    <div class="modal-content">
        <h5 class="modal-title-text"></h5>
        <div class="event-detail-header mb-2">
            <span id="modalEventType"></span>
            <span id="modalEventPotential"></span>
            <span class="grey-text"><i class="material-icons" style="font-size:1rem;vertical-align:middle">date_range</i> <span id="modalEventDate"></span></span>
            <span class="grey-text"><i class="material-icons" style="font-size:1rem;vertical-align:middle">schedule</i> Prep: <span id="modalEventPrep"></span></span>
        </div>
        <p id="modalEventDesc" class="mb-2"></p>
        <div id="modalEventHashtags" class="mb-2"></div>

        <!-- Event Notes Section -->
        <div class="event-notes-section mt-2">
            <h6 style="font-size:0.8rem;font-weight:600;text-transform:uppercase;color:var(--mc-text-muted);margin-bottom:0.5rem">
                <i class="material-icons" style="font-size:0.9rem;vertical-align:middle">sticky_note_2</i> Notes
            </h6>
            <div id="eventNotesList"></div>
            <div class="note-input-wrapper mt-1">
                <div class="flex-row flex-gap-1">
                    <input type="text" id="noteInput" placeholder="Add a note..." style="flex:1;font-size:0.85rem;height:2rem;margin:0;border:1px solid var(--mc-border);padding:0 0.5rem;border-radius:4px">
                    <button class="btn btn-small waves-effect waves-light" onclick="addNote()" style="height:2rem;line-height:2rem;padding:0 1rem">
                        <i class="material-icons" style="font-size:1rem">add</i>
                    </button>
                </div>
            </div>
        </div>
    </div>
    <div class="modal-footer">
        <a id="modalExportICS" href="#" class="btn-flat waves-effect green-text">
            <i class="material-icons left">file_download</i>Export ICS
        </a>
        <a id="modalGenBrief" href="#" class="btn waves-effect waves-light btn-small">
            <i class="material-icons left">auto_fix_high</i>Generate Brief
        </a>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
