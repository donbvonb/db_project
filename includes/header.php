<?php
require_once __DIR__ . '/functions.php';
$flash = getFlash();
$currentPage = basename($_SERVER['SCRIPT_NAME'], '.php');

// Breadcrumb mapping
$breadcrumbMap = [
    'index'      => ['icon' => 'dashboard',     'label' => 'Dashboard'],
    'events'     => ['icon' => 'date_range',    'label' => 'Events'],
    'generate'   => ['icon' => 'auto_fix_high', 'label' => 'Generate Brief'],
    'export'     => ['icon' => 'file_download', 'label' => 'Export'],
    'analytics'  => ['icon' => 'bar_chart',     'label' => 'Analytics'],
    'campaigns'  => ['icon' => 'view_kanban',   'label' => 'Campaigns'],
    'csv'        => ['icon' => 'table_chart',   'label' => 'CSV Import/Export'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($pageTitle) ? htmlspecialchars($pageTitle) . ' - ' : '' ?><?= APP_NAME ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preconnect" href="https://cdnjs.cloudflare.com">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/materialize/1.0.0/css/materialize.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
    <meta name="csrf-token" content="<?= $_SESSION['csrf_token'] ?>">
    <script>
    // Apply dark mode before render to avoid flash
    (function(){
        if (localStorage.getItem('mc_dark_mode') === '1') {
            document.documentElement.classList.add('dark-mode');
        }
    })();
    </script>
</head>
<body>
<nav class="blue-grey darken-3 nav-main">
    <div class="nav-wrapper" style="padding:0 1rem">
        <a href="index.php" class="brand-logo" style="font-size:1.3rem">
            <i class="material-icons left">event</i><?= APP_NAME ?>
        </a>
        <a href="#" data-target="mobile-nav" class="sidenav-trigger"><i class="material-icons">menu</i></a>
        <!-- Nav Search -->
        <div class="nav-search-wrapper hide-on-med-and-down">
            <div style="position:relative;display:inline-block;vertical-align:middle;margin-right:0.5rem">
                <input type="text" id="navSearchInput" placeholder="Search events..." autocomplete="off"
                    style="background:rgba(255,255,255,0.15);border:none;border-radius:4px;padding:0 0.75rem 0 2rem;height:36px;color:#fff;width:200px;font-size:0.85rem;outline:none">
                <i class="material-icons" style="position:absolute;left:0.4rem;top:50%;transform:translateY(-50%);font-size:1.1rem;color:rgba(255,255,255,0.7)">search</i>
                <div id="navSearchResults" class="search-results-dropdown hide"></div>
            </div>
        </div>
        <ul class="right hide-on-med-and-down">
            <li <?= $currentPage === 'index' ? 'class="active"' : '' ?>>
                <a href="index.php"><i class="material-icons left">dashboard</i>Dashboard</a>
            </li>
            <li <?= $currentPage === 'events' ? 'class="active"' : '' ?>>
                <a href="events.php"><i class="material-icons left">date_range</i>Events</a>
            </li>
            <li <?= $currentPage === 'generate' ? 'class="active"' : '' ?>>
                <a href="generate.php"><i class="material-icons left">auto_fix_high</i>Generate Brief</a>
            </li>
            <li <?= $currentPage === 'export' ? 'class="active"' : '' ?>>
                <a href="export.php"><i class="material-icons left">file_download</i>Export</a>
            </li>
            <li <?= $currentPage === 'analytics' ? 'class="active"' : '' ?>>
                <a href="analytics.php"><i class="material-icons left">bar_chart</i>Analytics</a>
            </li>
            <li <?= $currentPage === 'campaigns' ? 'class="active"' : '' ?>>
                <a href="campaigns.php"><i class="material-icons left">view_kanban</i>Campaigns</a>
            </li>
            <li>
                <a href="#!" onclick="toggleDarkMode()" title="Toggle Dark Mode" class="dark-mode-toggle">
                    <i class="material-icons" id="darkModeIcon">brightness_4</i>
                </a>
            </li>
        </ul>
    </div>
</nav>

<!-- Mobile Sidenav -->
<ul class="sidenav" id="mobile-nav">
    <li>
        <div class="user-view" style="padding:1rem;background:#455a64">
            <span class="white-text" style="font-size:1.2rem"><i class="material-icons" style="vertical-align:middle">event</i> <?= APP_NAME ?></span>
        </div>
    </li>
    <li><a href="index.php"><i class="material-icons">dashboard</i>Dashboard</a></li>
    <li><a href="events.php"><i class="material-icons">date_range</i>Events</a></li>
    <li><a href="generate.php"><i class="material-icons">auto_fix_high</i>Generate Brief</a></li>
    <li><a href="export.php"><i class="material-icons">file_download</i>Export</a></li>
    <li><a href="analytics.php"><i class="material-icons">bar_chart</i>Analytics</a></li>
    <li><a href="campaigns.php"><i class="material-icons">view_kanban</i>Campaigns</a></li>
    <li><a href="csv.php"><i class="material-icons">table_chart</i>CSV Import/Export</a></li>
    <li class="divider"></li>
    <li>
        <div style="padding:0 2rem">
            <input type="text" id="sidenavSearchInput" placeholder="Search events..." autocomplete="off"
                style="font-size:0.85rem;height:2rem;margin:0;border:1px solid #ccc;padding:0 0.5rem;border-radius:4px">
        </div>
    </li>
    <li class="divider"></li>
    <li><a href="export.php?scope=all"><i class="material-icons">calendar_today</i>Export to Google Calendar</a></li>
    <li class="divider"></li>
    <li>
        <a href="#!" onclick="toggleDarkMode()"><i class="material-icons">brightness_4</i>Toggle Dark Mode</a>
    </li>
</ul>

<?php if ($currentPage !== 'index'): ?>
<!-- Breadcrumbs -->
<div class="breadcrumb-bar" style="padding:0 1.5rem;background:#f5f5f5">
    <nav style="background:transparent;box-shadow:none;height:auto;line-height:2.5rem">
        <div class="nav-wrapper">
            <div class="col s12">
                <a href="index.php" class="breadcrumb grey-text text-darken-1" style="font-size:0.85rem">
                    <i class="material-icons" style="font-size:1rem;vertical-align:middle">dashboard</i> Dashboard
                </a>
                <?php if (isset($breadcrumbMap[$currentPage])): ?>
                <span class="breadcrumb grey-text text-darken-3" style="font-size:0.85rem">
                    <i class="material-icons" style="font-size:1rem;vertical-align:middle"><?= $breadcrumbMap[$currentPage]['icon'] ?></i>
                    <?= $breadcrumbMap[$currentPage]['label'] ?>
                </span>
                <?php endif; ?>
            </div>
        </div>
    </nav>
</div>
<?php endif; ?>

<?php if ($flash): ?>
<div class="container" style="margin-top:1rem">
    <?php
    $flashColorMap = [
        'success' => 'green lighten-4 green-text text-darken-4',
        'danger'  => 'red lighten-4 red-text text-darken-4',
        'warning' => 'orange lighten-4 orange-text text-darken-4',
        'info'    => 'blue lighten-4 blue-text text-darken-4',
    ];
    $flashClass = $flashColorMap[$flash['type']] ?? 'blue lighten-4 blue-text text-darken-4';
    ?>
    <div class="card-panel <?= $flashClass ?>">
        <?= htmlspecialchars($flash['message']) ?>
    </div>
</div>
<?php endif; ?>
