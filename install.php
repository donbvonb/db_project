<?php
/**
 * Marketing Calendar - Database Installer & Seeder
 */
require_once __DIR__ . '/config.php';

// Prevent re-running
$lockFile = __DIR__ . '/.installed';

$messages = [];
$errors = [];

try {
    // Connect without database selected
    $dsn = 'mysql:host=' . DB_HOST . ';charset=' . DB_CHARSET;
    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);

    // Create database
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `" . DB_NAME . "` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo->exec("USE `" . DB_NAME . "`");
    $messages[] = "Database '" . DB_NAME . "' ready.";

    // --- Create Tables ---

    $pdo->exec("CREATE TABLE IF NOT EXISTS `categories` (
        `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        `name` VARCHAR(100) NOT NULL,
        `slug` VARCHAR(100) NOT NULL UNIQUE,
        `description` TEXT,
        `icon` VARCHAR(50) DEFAULT 'work',
        `color` VARCHAR(7) DEFAULT '#6c757d',
        `tone_keywords` TEXT COMMENT 'JSON array of tone descriptors',
        `audience_keywords` TEXT COMMENT 'JSON array of audience descriptors',
        `cta_templates` TEXT COMMENT 'JSON array of CTA templates',
        `is_active` TINYINT(1) DEFAULT 1,
        `sort_order` INT DEFAULT 0,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $messages[] = "Table 'categories' created.";

    $pdo->exec("CREATE TABLE IF NOT EXISTS `events` (
        `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        `title` VARCHAR(255) NOT NULL,
        `slug` VARCHAR(255) NOT NULL,
        `description` TEXT,
        `event_date` DATE NOT NULL,
        `end_date` DATE DEFAULT NULL,
        `event_type` ENUM('holiday','shopping','social_media_day','awareness_month','seasonal','custom') NOT NULL,
        `recurrence` ENUM('none','yearly_fixed','yearly_floating','custom') DEFAULT 'yearly_fixed',
        `recurrence_rule` VARCHAR(255) DEFAULT NULL,
        `hashtags` TEXT COMMENT 'JSON array of hashtags',
        `marketing_potential` ENUM('low','medium','high','critical') DEFAULT 'medium',
        `prep_days_before` INT DEFAULT 14,
        `color` VARCHAR(7) DEFAULT NULL,
        `icon` VARCHAR(50) DEFAULT NULL,
        `is_system` TINYINT(1) DEFAULT 1,
        `is_active` TINYINT(1) DEFAULT 1,
        `year` INT DEFAULT NULL,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX `idx_event_date` (`event_date`),
        INDEX `idx_event_type` (`event_type`),
        INDEX `idx_year` (`year`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $messages[] = "Table 'events' created.";

    $pdo->exec("CREATE TABLE IF NOT EXISTS `content_briefs` (
        `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        `event_id` INT UNSIGNED NOT NULL,
        `category_id` INT UNSIGNED NOT NULL,
        `campaign_theme` VARCHAR(255) NOT NULL,
        `campaign_description` TEXT NOT NULL,
        `social_facebook` TEXT,
        `social_instagram` TEXT,
        `social_twitter` TEXT,
        `email_subjects` TEXT,
        `hashtags` TEXT,
        `campaign_ideas` TEXT,
        `timeline_prep_date` DATE,
        `timeline_launch_date` DATE,
        `timeline_followup_date` DATE,
        `timeline_notes` TEXT,
        `additional_notes` TEXT,
        `is_saved` TINYINT(1) DEFAULT 0,
        `generated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (`event_id`) REFERENCES `events`(`id`) ON DELETE CASCADE,
        FOREIGN KEY (`category_id`) REFERENCES `categories`(`id`) ON DELETE CASCADE,
        UNIQUE KEY `uq_event_category` (`event_id`, `category_id`),
        INDEX `idx_category` (`category_id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $messages[] = "Table 'content_briefs' created.";

    $pdo->exec("CREATE TABLE IF NOT EXISTS `campaigns` (
        `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        `title` VARCHAR(255) NOT NULL,
        `event_id` INT UNSIGNED DEFAULT NULL,
        `category_id` INT UNSIGNED DEFAULT NULL,
        `brief_id` INT UNSIGNED DEFAULT NULL,
        `status` ENUM('draft','planned','active','completed','cancelled') DEFAULT 'draft',
        `start_date` DATE NOT NULL,
        `end_date` DATE NOT NULL,
        `budget_notes` TEXT,
        `channels` TEXT,
        `custom_notes` TEXT,
        `color` VARCHAR(7) DEFAULT '#0d6efd',
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (`event_id`) REFERENCES `events`(`id`) ON DELETE SET NULL,
        FOREIGN KEY (`category_id`) REFERENCES `categories`(`id`) ON DELETE SET NULL,
        FOREIGN KEY (`brief_id`) REFERENCES `content_briefs`(`id`) ON DELETE SET NULL,
        INDEX `idx_status` (`status`),
        INDEX `idx_dates` (`start_date`, `end_date`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $messages[] = "Table 'campaigns' created.";

    $pdo->exec("CREATE TABLE IF NOT EXISTS `event_notes` (
        `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        `event_id` INT UNSIGNED NOT NULL,
        `note_text` TEXT NOT NULL,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (`event_id`) REFERENCES `events`(`id`) ON DELETE CASCADE,
        INDEX `idx_event_id` (`event_id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $messages[] = "Table 'event_notes' created.";

    $pdo->exec("CREATE TABLE IF NOT EXISTS `user_settings` (
        `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        `setting_key` VARCHAR(100) NOT NULL UNIQUE,
        `setting_value` TEXT,
        `setting_type` ENUM('string','integer','boolean','json') DEFAULT 'string',
        `description` VARCHAR(255),
        `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $messages[] = "Table 'user_settings' created.";

    // --- Seed Categories ---
    $catCount = (int) $pdo->query("SELECT COUNT(*) as c FROM categories")->fetch()['c'];
    if ($catCount === 0) {
        $catData = json_decode(file_get_contents(__DIR__ . '/seed/categories.json'), true);
        $catStmt = $pdo->prepare("INSERT INTO categories (name, slug, description, icon, color, tone_keywords, audience_keywords, cta_templates, sort_order) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        foreach ($catData as $i => $cat) {
            $catStmt->execute([
                $cat['name'],
                $cat['slug'],
                $cat['description'],
                $cat['icon'],
                $cat['color'],
                json_encode($cat['tone_keywords']),
                json_encode($cat['audience_keywords']),
                json_encode($cat['cta_templates']),
                $i + 1
            ]);
        }
        $messages[] = "Seeded " . count($catData) . " categories.";
    } else {
        $messages[] = "Categories already seeded ($catCount found), skipping.";
    }

    // --- Seed Events ---
    $evtCount = (int) $pdo->query("SELECT COUNT(*) as c FROM events WHERE is_system = 1")->fetch()['c'];
    if ($evtCount === 0) {
        $evtData = json_decode(file_get_contents(__DIR__ . '/seed/events.json'), true);
        if (!$evtData) {
            $errors[] = "Failed to parse seed/events.json: " . json_last_error_msg();
        } else {
            $evtStmt = $pdo->prepare("INSERT INTO events (title, slug, description, event_date, end_date, event_type, recurrence, recurrence_rule, hashtags, marketing_potential, prep_days_before, is_system) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)");
            foreach ($evtData as $evt) {
                $evtStmt->execute([
                    $evt['title'],
                    $evt['slug'],
                    $evt['description'],
                    $evt['event_date'],
                    $evt['end_date'] ?? null,
                    $evt['event_type'],
                    $evt['recurrence'],
                    $evt['recurrence_rule'] ?? null,
                    json_encode($evt['hashtags']),
                    $evt['marketing_potential'],
                    $evt['prep_days_before']
                ]);
            }
            $messages[] = "Seeded " . count($evtData) . " events.";
        }
    } else {
        $messages[] = "Events already seeded ($evtCount found), skipping.";
    }

    // --- Seed Default Settings ---
    $setCount = (int) $pdo->query("SELECT COUNT(*) as c FROM user_settings")->fetch()['c'];
    if ($setCount === 0) {
        $defaults = [
            ['default_category_id', '1', 'integer', 'Default business category'],
            ['calendar_default_view', 'dayGridMonth', 'string', 'Default calendar view'],
            ['business_name', 'My Business', 'string', 'Your business name'],
            ['timezone', 'America/New_York', 'string', 'Application timezone'],
            ['export_include_briefs', '1', 'boolean', 'Include brief content in ICS exports'],
            ['theme', 'light', 'string', 'UI theme (light/dark)'],
            ['prep_days_default', '14', 'integer', 'Default prep days for custom events'],
        ];
        $setStmt = $pdo->prepare("INSERT INTO user_settings (setting_key, setting_value, setting_type, description) VALUES (?, ?, ?, ?)");
        foreach ($defaults as $s) {
            $setStmt->execute($s);
        }
        $messages[] = "Seeded " . count($defaults) . " default settings.";
    } else {
        $messages[] = "Settings already seeded ($setCount found), skipping.";
    }

    // --- Verification ---
    $counts = [];
    foreach (['categories', 'events', 'content_briefs', 'campaigns', 'event_notes', 'user_settings'] as $table) {
        $counts[$table] = (int) $pdo->query("SELECT COUNT(*) as c FROM `$table`")->fetch()['c'];
    }

    // Write lock file
    file_put_contents($lockFile, date('Y-m-d H:i:s'));
    $messages[] = "Installation complete! Lock file written.";

} catch (PDOException $e) {
    $errors[] = "Database error: " . $e->getMessage();
} catch (Exception $e) {
    $errors[] = "Error: " . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Install - <?= APP_NAME ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/materialize/1.0.0/css/materialize.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
</head>
<body class="grey lighten-4">
<div class="container" style="padding-top:3rem;padding-bottom:3rem">
    <div class="row">
        <div class="col m8 offset-m2 s12">
            <div class="card">
                <div class="card-content blue white-text">
                    <span class="card-title"><i class="material-icons" style="vertical-align:middle">event</i> <?= APP_NAME ?> - Installer</span>
                </div>
                <div class="card-content">
                    <?php if (!empty($errors)): ?>
                        <div class="card-panel red lighten-4 red-text text-darken-4">
                            <h5><i class="material-icons" style="vertical-align:middle">warning</i> Errors</h5>
                            <ul style="margin:0">
                                <?php foreach ($errors as $err): ?>
                                    <li><?= htmlspecialchars($err) ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>

                    <h5>Installation Log</h5>
                    <ul class="collection">
                        <?php foreach ($messages as $msg): ?>
                            <li class="collection-item">
                                <i class="material-icons green-text" style="vertical-align:middle;font-size:1.2rem">check_circle</i>
                                <?= htmlspecialchars($msg) ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>

                    <?php if (isset($counts)): ?>
                        <h5>Database Summary</h5>
                        <table class="bordered">
                            <thead>
                                <tr><th>Table</th><th>Records</th></tr>
                            </thead>
                            <tbody>
                                <?php foreach ($counts as $table => $count): ?>
                                    <tr>
                                        <td><code><?= $table ?></code></td>
                                        <td><span class="new badge blue" data-badge-caption=""><?= $count ?></span></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>

                    <?php if (empty($errors)): ?>
                        <div class="card-panel green lighten-4 green-text text-darken-4" style="margin-top:1.5rem">
                            <i class="material-icons" style="vertical-align:middle">rocket_launch</i>
                            Installation successful! <a href="index.php" class="green-text text-darken-4" style="font-weight:bold">Go to Dashboard</a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>
<script src="https://cdnjs.cloudflare.com/ajax/libs/materialize/1.0.0/js/materialize.min.js" defer></script>
</body>
</html>
