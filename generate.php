<?php
/**
 * Marketing Calendar - Content Brief Generator Page
 */
$pageTitle = 'Generate Brief';
require_once __DIR__ . '/includes/header.php';

$categories = getCategories();
$events = getAllActiveEvents();

$preselectedEvent = (int) ($_GET['event_id'] ?? 0);
$preselectedCategory = (int) ($_GET['category_id'] ?? 0);
$businessName = getSetting('business_name', 'My Business');
?>

<div class="container-wide main-content py-4">
    <div class="row">
        <div class="col l10 offset-l1 s12">
            <h5><i class="material-icons" style="vertical-align:middle">auto_fix_high</i> Marketing Brief Generator</h5>

            <!-- Step 1 & 2: Selection -->
            <div class="card mb-3">
                <div class="card-content">
                    <div class="row" style="margin-bottom:0">
                        <!-- Event Selection -->
                        <div class="col m6 s12">
                            <h6 class="text-uppercase grey-text small fw-bold mb-1">Step 1: Select Event</h6>
                            <select id="eventSelect" class="browser-default">
                                <option value="">-- Choose an event --</option>
                                <?php
                                $grouped = [];
                                foreach ($events as $e) {
                                    $grouped[$e['event_type']][] = $e;
                                }
                                foreach (EVENT_TYPE_LABELS as $typeKey => $typeLabel):
                                    if (!isset($grouped[$typeKey])) continue;
                                ?>
                                <optgroup label="<?= htmlspecialchars($typeLabel) ?>">
                                    <?php foreach ($grouped[$typeKey] as $e): ?>
                                    <option value="<?= $e['id'] ?>" data-type="<?= $e['event_type'] ?>" <?= $preselectedEvent == $e['id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($e['title']) ?> (<?= date('M j', strtotime($e['event_date'])) ?>)
                                    </option>
                                    <?php endforeach; ?>
                                </optgroup>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <!-- Category Selection -->
                        <div class="col m6 s12">
                            <h6 class="text-uppercase grey-text small fw-bold mb-1">Step 2: Select Category</h6>
                            <div class="row" id="categoryGrid" style="margin-bottom:0">
                                <?php foreach ($categories as $cat): ?>
                                <div class="col s6 l4">
                                    <div class="card category-card center-align p-2 <?= $preselectedCategory == $cat['id'] ? 'selected' : '' ?>"
                                         data-category-id="<?= $cat['id'] ?>" style="height:100%">
                                        <div class="card-icon" style="color: <?= htmlspecialchars($cat['color']) ?>">
                                            <i class="material-icons"><?= htmlspecialchars(mapBiToMaterial($cat['icon'])) ?></i>
                                        </div>
                                        <div class="small fw-bold"><?= htmlspecialchars($cat['name']) ?></div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>

                    <div class="center-align mt-3">
                        <button id="generateBtn" class="btn btn-large waves-effect waves-light px-5" disabled>
                            <i class="material-icons left">auto_fix_high</i>Generate Marketing Brief
                        </button>
                        <button id="regenerateBtn" class="btn-flat btn-large waves-effect hide" style="margin-left:0.5rem">
                            <i class="material-icons left">refresh</i>Regenerate
                        </button>
                    </div>
                </div>
            </div>

            <!-- Loading with staged progress -->
            <div id="briefLoading" class="center-align py-5 hide">
                <div class="generation-progress">
                    <div class="progress-step active" id="step-analyze">
                        <div class="step-icon"><i class="material-icons" style="font-size:1rem">search</i></div>
                        <div class="step-label">Analyzing event data...</div>
                    </div>
                    <div class="progress-step" id="step-social">
                        <div class="step-icon"><i class="material-icons" style="font-size:1rem">share</i></div>
                        <div class="step-label">Generating social media posts...</div>
                    </div>
                    <div class="progress-step" id="step-email">
                        <div class="step-icon"><i class="material-icons" style="font-size:1rem">email</i></div>
                        <div class="step-label">Crafting email subjects & hashtags...</div>
                    </div>
                    <div class="progress-step" id="step-campaign">
                        <div class="step-icon"><i class="material-icons" style="font-size:1rem">lightbulb</i></div>
                        <div class="step-label">Building campaign ideas & timeline...</div>
                    </div>
                    <div class="progress-step" id="step-finalize">
                        <div class="step-icon"><i class="material-icons" style="font-size:1rem">check</i></div>
                        <div class="step-label">Finalizing brief...</div>
                    </div>
                </div>
                <div class="progress" style="width:60%;margin:1.5rem auto 0">
                    <div class="indeterminate"></div>
                </div>
            </div>

            <!-- Generated Brief Output -->
            <div id="briefOutput" class="hide fade-in">
                <!-- Campaign Theme -->
                <div class="brief-section">
                    <h6><i class="material-icons" style="font-size:0.85rem;vertical-align:middle">gps_fixed</i> Campaign Theme</h6>
                    <h4 id="briefTheme" class="mb-1"></h4>
                    <p id="briefDescription" class="grey-text mb-0"></p>
                </div>

                <!-- Social Media Posts (Tabbed) -->
                <div class="brief-section">
                    <h6><i class="material-icons" style="font-size:0.85rem;vertical-align:middle">share</i> Social Media Posts</h6>

                    <div class="row">
                        <div class="col s12">
                            <ul class="tabs" id="socialTabs">
                                <li class="tab col s4">
                                    <a href="#tab-facebook" class="active">
                                        <i class="material-icons" style="font-size:1rem;vertical-align:middle;color:#1877F2">thumb_up</i> Facebook
                                    </a>
                                </li>
                                <li class="tab col s4">
                                    <a href="#tab-instagram">
                                        <i class="material-icons" style="font-size:1rem;vertical-align:middle;color:#E1306C">photo_camera</i> Instagram
                                    </a>
                                </li>
                                <li class="tab col s4">
                                    <a href="#tab-twitter">
                                        <i class="material-icons" style="font-size:1rem;vertical-align:middle">chat</i> Twitter / X
                                    </a>
                                </li>
                            </ul>
                        </div>
                        <div id="tab-facebook" class="col s12" style="padding-top:1rem">
                            <div class="social-view-toggle mb-1 no-print">
                                <button class="btn-flat btn-small waves-effect active" onclick="toggleSocialView('facebook','text',this)">Text</button>
                                <button class="btn-flat btn-small waves-effect" onclick="toggleSocialView('facebook','preview',this)">Preview</button>
                            </div>
                            <div id="facebookPosts"></div>
                            <div id="facebookPreview" class="social-preview-mockup fb-preview hide"></div>
                        </div>
                        <div id="tab-instagram" class="col s12" style="padding-top:1rem">
                            <div class="social-view-toggle mb-1 no-print">
                                <button class="btn-flat btn-small waves-effect active" onclick="toggleSocialView('instagram','text',this)">Text</button>
                                <button class="btn-flat btn-small waves-effect" onclick="toggleSocialView('instagram','preview',this)">Preview</button>
                            </div>
                            <div id="instagramPosts"></div>
                            <div id="instagramPreview" class="social-preview-mockup ig-preview hide"></div>
                        </div>
                        <div id="tab-twitter" class="col s12" style="padding-top:1rem">
                            <div class="social-view-toggle mb-1 no-print">
                                <button class="btn-flat btn-small waves-effect active" onclick="toggleSocialView('twitter','text',this)">Text</button>
                                <button class="btn-flat btn-small waves-effect" onclick="toggleSocialView('twitter','preview',this)">Preview</button>
                            </div>
                            <div id="twitterPosts"></div>
                            <div id="twitterPreview" class="social-preview-mockup tw-preview hide"></div>
                        </div>
                    </div>
                </div>

                <!-- Email Subject Lines -->
                <div class="brief-section">
                    <h6><i class="material-icons" style="font-size:0.85rem;vertical-align:middle">email</i> Email Subject Lines</h6>
                    <div id="emailSubjects"></div>
                </div>

                <!-- Hashtags -->
                <div class="brief-section">
                    <h6><i class="material-icons" style="font-size:0.85rem;vertical-align:middle">tag</i> Recommended Hashtags</h6>
                    <div id="hashtagsContainer" class="hashtags-container">
                        <div class="hashtags-text" id="briefHashtags"></div>
                        <button class="btn-flat btn-small waves-effect mt-1" onclick="copyHashtags()" style="border:1px solid #ccc">
                            <i class="material-icons left" style="font-size:1rem">content_copy</i>Copy All Hashtags
                        </button>
                    </div>
                </div>

                <!-- Campaign Ideas -->
                <div class="brief-section">
                    <h6><i class="material-icons" style="font-size:0.85rem;vertical-align:middle">lightbulb</i> Campaign Ideas</h6>
                    <div id="campaignIdeas"></div>
                </div>

                <!-- Campaign Timeline -->
                <div class="brief-section">
                    <h6><i class="material-icons" style="font-size:0.85rem;vertical-align:middle">history</i> Campaign Timeline</h6>
                    <div class="row center-align mb-2">
                        <div class="col s4">
                            <div class="timeline-dot" style="margin:0 auto"></div>
                            <div class="timeline-label mt-1">Prep Start</div>
                            <div class="timeline-date" id="timelinePrepDate"></div>
                        </div>
                        <div class="col s4">
                            <div class="timeline-dot" style="margin:0 auto;background: var(--mc-shopping)"></div>
                            <div class="timeline-label mt-1">Campaign Launch</div>
                            <div class="timeline-date" id="timelineLaunchDate"></div>
                        </div>
                        <div class="col s4">
                            <div class="timeline-dot" style="margin:0 auto;background: var(--mc-awareness)"></div>
                            <div class="timeline-label mt-1">Follow-Up</div>
                            <div class="timeline-date" id="timelineFollowupDate"></div>
                        </div>
                    </div>
                    <div class="timeline-bar mb-2">
                        <div class="timeline-segment active"></div>
                        <div class="timeline-segment active"></div>
                        <div class="timeline-segment"></div>
                    </div>
                    <div id="timelineNotes" class="small grey-text" style="white-space: pre-line"></div>
                </div>

                <!-- Actions -->
                <div class="flex-row flex-gap-1 mb-4 no-print">
                    <button id="saveBriefBtn" class="btn waves-effect waves-light green">
                        <i class="material-icons left">bookmark</i>Save Brief
                    </button>
                    <a id="exportBriefICS" href="#" class="btn-flat waves-effect green-text" style="border:1px solid #ccc">
                        <i class="material-icons left">file_download</i>Export ICS
                    </a>
                    <button onclick="window.print()" class="btn-flat waves-effect" style="border:1px solid #ccc">
                        <i class="material-icons left">print</i>Print Brief
                    </button>
                </div>
            </div>

            <!-- Brief History Section -->
            <div class="brief-history-section mt-3">
                <ul class="collapsible">
                    <li>
                        <div class="collapsible-header">
                            <i class="material-icons">history</i> Brief History
                            <span class="new badge grey" data-badge-caption="" id="briefHistoryCount">0</span>
                        </div>
                        <div class="collapsible-body" style="padding:0.75rem">
                            <div id="briefHistoryList"></div>
                        </div>
                    </li>
                </ul>
            </div>
        </div>
    </div>
</div>

<script>var BUSINESS_NAME = <?= json_encode($businessName) ?>;</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
