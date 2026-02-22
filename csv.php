<?php
/**
 * Marketing Calendar - CSV Import/Export
 */
require_once __DIR__ . '/includes/functions.php';

// Handle CSV Export download
if (isset($_GET['export'])) {
    exportEventsAsCsv();
    exit;
}

// Handle CSV Import
$importResult = null;
$importPreview = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verifyCsrf();
    $step = $_POST['step'] ?? '';

    if ($step === 'upload' && isset($_FILES['csv_file'])) {
        $file = $_FILES['csv_file'];
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $importResult = ['type' => 'danger', 'message' => 'File upload failed.'];
        } elseif (pathinfo($file['name'], PATHINFO_EXTENSION) !== 'csv') {
            $importResult = ['type' => 'danger', 'message' => 'Please upload a CSV file.'];
        } else {
            $parsed = parseCsvImport($file['tmp_name']);
            if (!empty($parsed['errors'])) {
                $importResult = ['type' => 'danger', 'message' => 'Validation errors found: ' . implode(' | ', array_slice($parsed['errors'], 0, 5))];
            } else {
                // Store in session for confirmation step
                $_SESSION['csv_import_rows'] = $parsed['rows'];
                $importPreview = $parsed['rows'];
            }
        }
    }

    if ($step === 'confirm' && isset($_SESSION['csv_import_rows'])) {
        $rows = $_SESSION['csv_import_rows'];
        $count = importEvents($rows);
        unset($_SESSION['csv_import_rows']);
        $importResult = ['type' => 'success', 'message' => "Successfully imported $count events!"];
    }

    if ($step === 'cancel') {
        unset($_SESSION['csv_import_rows']);
        $importResult = ['type' => 'info', 'message' => 'Import cancelled.'];
    }
}

$pageTitle = 'CSV Import/Export';
require_once __DIR__ . '/includes/header.php';
?>

<div class="container-wide main-content py-4">
    <div class="row">
        <div class="col l8 offset-l2 s12">
            <h5><i class="material-icons" style="vertical-align:middle">table_chart</i> CSV Import / Export</h5>

            <?php if ($importResult): ?>
            <div class="card-panel <?= $importResult['type'] === 'success' ? 'green lighten-4 green-text text-darken-4' : ($importResult['type'] === 'danger' ? 'red lighten-4 red-text text-darken-4' : 'blue lighten-4 blue-text text-darken-4') ?>">
                <i class="material-icons" style="vertical-align:middle;font-size:1.2rem"><?= $importResult['type'] === 'success' ? 'check_circle' : ($importResult['type'] === 'danger' ? 'error' : 'info') ?></i>
                <?= htmlspecialchars($importResult['message']) ?>
            </div>
            <?php endif; ?>

            <div class="row">
                <!-- Export Section -->
                <div class="col m6 s12">
                    <div class="card" style="height:100%">
                        <div class="card-content center-align">
                            <i class="material-icons green-text" style="font-size:3rem">file_download</i>
                            <h5 style="margin-top:1rem">Export Events</h5>
                            <p class="grey-text small">Download all events as a CSV file. Compatible with Excel, Google Sheets, and other spreadsheet applications.</p>
                            <a href="csv.php?export=1" class="btn waves-effect waves-light green">
                                <i class="material-icons left">file_download</i>Download CSV
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Import Section -->
                <div class="col m6 s12">
                    <div class="card" style="height:100%">
                        <div class="card-content">
                            <div class="center-align">
                                <i class="material-icons blue-text" style="font-size:3rem">file_upload</i>
                                <h5 style="margin-top:1rem">Import Events</h5>
                            </div>
                            <p class="grey-text small center-align">Upload a CSV with columns: <code>title</code>, <code>event_date</code>, <code>event_type</code> (required). Optional: <code>description</code>, <code>end_date</code>, <code>recurrence</code>, <code>hashtags</code>, <code>marketing_potential</code>, <code>prep_days_before</code>.</p>

                            <?php if ($importPreview): ?>
                            <!-- Preview Step -->
                            <div class="csv-import-preview mt-2">
                                <h6 style="font-size:0.85rem;font-weight:600">Preview (<?= count($importPreview) ?> rows)</h6>
                                <div style="max-height:200px;overflow-y:auto;border:1px solid var(--mc-border);border-radius:4px">
                                    <table class="striped" style="font-size:0.8rem">
                                        <thead>
                                            <tr><th>Title</th><th>Date</th><th>Type</th></tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach (array_slice($importPreview, 0, 20) as $row): ?>
                                            <tr>
                                                <td><?= htmlspecialchars($row['title'] ?? '') ?></td>
                                                <td><?= htmlspecialchars($row['event_date'] ?? '') ?></td>
                                                <td><?= htmlspecialchars($row['event_type'] ?? '') ?></td>
                                            </tr>
                                            <?php endforeach; ?>
                                            <?php if (count($importPreview) > 20): ?>
                                            <tr><td colspan="3" class="grey-text center-align">...and <?= count($importPreview) - 20 ?> more</td></tr>
                                            <?php endif; ?>
                                        </tbody>
                                    </table>
                                </div>
                                <div class="flex-row flex-gap-1 mt-2">
                                    <form method="POST" style="display:inline">
                                        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                                        <input type="hidden" name="step" value="confirm">
                                        <button type="submit" class="btn waves-effect waves-light green">
                                            <i class="material-icons left">check</i>Confirm Import
                                        </button>
                                    </form>
                                    <form method="POST" style="display:inline">
                                        <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                                        <input type="hidden" name="step" value="cancel">
                                        <button type="submit" class="btn-flat waves-effect">Cancel</button>
                                    </form>
                                </div>
                            </div>
                            <?php else: ?>
                            <!-- Upload Step -->
                            <form method="POST" enctype="multipart/form-data" class="mt-2">
                                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                                <input type="hidden" name="step" value="upload">
                                <div class="file-field input-field">
                                    <div class="btn btn-small">
                                        <span>Choose CSV</span>
                                        <input type="file" name="csv_file" accept=".csv" required>
                                    </div>
                                    <div class="file-path-wrapper">
                                        <input class="file-path validate" type="text" placeholder="Select a CSV file">
                                    </div>
                                </div>
                                <button type="submit" class="btn waves-effect waves-light blue" style="width:100%">
                                    <i class="material-icons left">file_upload</i>Upload & Validate
                                </button>
                            </form>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- CSV Format Help -->
            <div class="card">
                <div class="card-content">
                    <span class="card-title" style="font-size:1rem"><i class="material-icons" style="vertical-align:middle">help</i> CSV Format Guide</span>
                    <p class="small">Your CSV should have a header row with column names. Required columns are marked with *.</p>
                    <table class="striped" style="font-size:0.85rem">
                        <thead><tr><th>Column</th><th>Required</th><th>Format</th><th>Example</th></tr></thead>
                        <tbody>
                            <tr><td><code>title</code></td><td>Yes *</td><td>Text</td><td>Valentine's Day</td></tr>
                            <tr><td><code>event_date</code></td><td>Yes *</td><td>YYYY-MM-DD</td><td>2025-02-14</td></tr>
                            <tr><td><code>event_type</code></td><td>Yes *</td><td>holiday, shopping, social_media_day, awareness_month, seasonal, custom</td><td>holiday</td></tr>
                            <tr><td><code>description</code></td><td>No</td><td>Text</td><td>Celebrate love and...</td></tr>
                            <tr><td><code>end_date</code></td><td>No</td><td>YYYY-MM-DD</td><td>2025-02-14</td></tr>
                            <tr><td><code>marketing_potential</code></td><td>No</td><td>low, medium, high, critical</td><td>high</td></tr>
                            <tr><td><code>prep_days_before</code></td><td>No</td><td>Number</td><td>14</td></tr>
                            <tr><td><code>hashtags</code></td><td>No</td><td>JSON array or comma-separated</td><td>#love,#valentines</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
