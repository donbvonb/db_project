<?php
/**
 * Marketing Calendar - Campaign Tracker (Kanban Board)
 */
$pageTitle = 'Campaigns';
require_once __DIR__ . '/includes/header.php';

$campaignsByStatus = getCampaignsByStatus();
$statuses = ['draft', 'planned', 'active', 'completed', 'cancelled'];
$statusLabels = [
    'draft' => 'Draft',
    'planned' => 'Planned',
    'active' => 'Active',
    'completed' => 'Completed',
    'cancelled' => 'Cancelled',
];
$statusColors = [
    'draft' => '#6c757d',
    'planned' => '#0d6efd',
    'active' => '#198754',
    'completed' => '#6f42c1',
    'cancelled' => '#dc3545',
];

$events = getAllActiveEvents();
$categories = getCategories();
?>

<div class="container-wide main-content py-4">
    <div class="row">
        <div class="col s6">
            <h5><i class="material-icons" style="vertical-align:middle">view_kanban</i> Campaign Tracker</h5>
        </div>
        <div class="col s6" style="text-align:right">
            <a class="btn waves-effect waves-light modal-trigger" href="#createCampaignModal">
                <i class="material-icons left">add_circle</i>New Campaign
            </a>
        </div>
    </div>

    <div class="kanban-board">
        <?php foreach ($statuses as $status): ?>
        <div class="kanban-column" data-status="<?= $status ?>">
            <div class="kanban-column-header" style="border-top: 3px solid <?= $statusColors[$status] ?>">
                <strong><?= $statusLabels[$status] ?></strong>
                <span class="new badge grey" data-badge-caption="" style="float:none;margin-left:0.5rem"><?= count($campaignsByStatus[$status] ?? []) ?></span>
            </div>
            <div class="kanban-column-body" data-status="<?= $status ?>">
                <?php foreach (($campaignsByStatus[$status] ?? []) as $campaign): ?>
                <div class="kanban-card" draggable="true" data-campaign-id="<?= $campaign['id'] ?>">
                    <div class="kanban-card-title"><?= htmlspecialchars($campaign['title']) ?></div>
                    <?php if ($campaign['event_title']): ?>
                    <div class="grey-text" style="font-size:0.75rem"><i class="material-icons" style="font-size:0.75rem;vertical-align:middle">event</i> <?= htmlspecialchars($campaign['event_title']) ?></div>
                    <?php endif; ?>
                    <?php if ($campaign['category_name']): ?>
                    <div class="grey-text" style="font-size:0.75rem"><i class="material-icons" style="font-size:0.75rem;vertical-align:middle">category</i> <?= htmlspecialchars($campaign['category_name']) ?></div>
                    <?php endif; ?>
                    <div class="grey-text" style="font-size:0.7rem;margin-top:0.25rem">
                        <?= date('M j', strtotime($campaign['start_date'])) ?> - <?= date('M j', strtotime($campaign['end_date'])) ?>
                    </div>
                    <?php if ($campaign['custom_notes']): ?>
                    <div style="font-size:0.75rem;margin-top:0.25rem"><?= htmlspecialchars(mb_substr($campaign['custom_notes'], 0, 80)) ?></div>
                    <?php endif; ?>
                    <div style="margin-top:0.5rem;text-align:right">
                        <form method="POST" action="api.php" style="display:inline" class="kanban-delete-form">
                            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                            <input type="hidden" name="action" value="delete_campaign">
                            <input type="hidden" name="campaign_id" value="<?= $campaign['id'] ?>">
                            <button type="button" class="btn-flat btn-small waves-effect red-text" onclick="deleteCampaignCard(this)" style="padding:0 0.5rem;font-size:0.7rem">
                                <i class="material-icons" style="font-size:0.9rem">delete</i>
                            </button>
                        </form>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>

<!-- Create Campaign Modal -->
<div id="createCampaignModal" class="modal">
    <form id="createCampaignForm">
        <div class="modal-content">
            <h5>Create Campaign</h5>
            <div class="row" style="margin-bottom:0">
                <div class="col s12">
                    <div class="input-field compact">
                        <input type="text" id="campTitle" required>
                        <label for="campTitle">Campaign Title *</label>
                    </div>
                </div>
                <div class="col m6 s12">
                    <div class="input-field compact">
                        <input type="text" id="campStartDate" class="datepicker" required>
                        <label for="campStartDate">Start Date *</label>
                    </div>
                </div>
                <div class="col m6 s12">
                    <div class="input-field compact">
                        <input type="text" id="campEndDate" class="datepicker" required>
                        <label for="campEndDate">End Date *</label>
                    </div>
                </div>
                <div class="col m6 s12">
                    <label style="font-size:0.8rem;color:#9e9e9e">Link to Event (optional)</label>
                    <select id="campEventId" class="browser-default">
                        <option value="">-- None --</option>
                        <?php foreach ($events as $e): ?>
                        <option value="<?= $e['id'] ?>"><?= htmlspecialchars($e['title']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col m6 s12">
                    <label style="font-size:0.8rem;color:#9e9e9e">Category (optional)</label>
                    <select id="campCategoryId" class="browser-default">
                        <option value="">-- None --</option>
                        <?php foreach ($categories as $cat): ?>
                        <option value="<?= $cat['id'] ?>"><?= htmlspecialchars($cat['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col s12">
                    <div class="input-field compact">
                        <textarea id="campNotes" class="materialize-textarea"></textarea>
                        <label for="campNotes">Notes</label>
                    </div>
                </div>
            </div>
        </div>
        <div class="modal-footer">
            <a href="#!" class="modal-close btn-flat waves-effect">Cancel</a>
            <button type="submit" class="btn waves-effect waves-light">Create Campaign</button>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
