/**
 * Marketing Calendar - Brief Generator Page JS (Materialize + Enhancements)
 */
(function () {
    'use strict';

    let selectedCategory = null;
    let currentBrief = null;
    let progressTimer = null;

    document.addEventListener('DOMContentLoaded', function () {
        initCategoryCards();
        initGenerateButton();
        initPreselection();
    });

    // --- Category Card Selection ---
    function initCategoryCards() {
        document.querySelectorAll('.category-card').forEach(card => {
            card.addEventListener('click', function () {
                document.querySelectorAll('.category-card').forEach(c => c.classList.remove('selected'));
                this.classList.add('selected');
                selectedCategory = this.dataset.categoryId;
                updateGenerateButton();
            });
        });

        const preselected = document.querySelector('.category-card.selected');
        if (preselected) {
            selectedCategory = preselected.dataset.categoryId;
        }
    }

    // --- Event Select ---
    function initPreselection() {
        const eventSelect = document.getElementById('eventSelect');
        eventSelect.addEventListener('change', updateGenerateButton);
        updateGenerateButton();
    }

    function updateGenerateButton() {
        const eventSelect = document.getElementById('eventSelect');
        const btn = document.getElementById('generateBtn');
        btn.disabled = !(eventSelect.value && selectedCategory);
    }

    // --- Staged Progress Animation ---
    function startProgress() {
        var steps = ['step-analyze', 'step-social', 'step-email', 'step-campaign', 'step-finalize'];
        var current = 0;

        // Reset all steps
        steps.forEach(function(id) {
            var el = document.getElementById(id);
            el.classList.remove('active', 'done');
        });
        document.getElementById(steps[0]).classList.add('active');

        progressTimer = setInterval(function() {
            if (current < steps.length - 1) {
                document.getElementById(steps[current]).classList.remove('active');
                document.getElementById(steps[current]).classList.add('done');
                current++;
                document.getElementById(steps[current]).classList.add('active');
            }
        }, 400);
    }

    function stopProgress() {
        if (progressTimer) {
            clearInterval(progressTimer);
            progressTimer = null;
        }
        // Mark all done
        ['step-analyze', 'step-social', 'step-email', 'step-campaign', 'step-finalize'].forEach(function(id) {
            var el = document.getElementById(id);
            el.classList.remove('active');
            el.classList.add('done');
        });
    }

    // --- Generate Brief ---
    function initGenerateButton() {
        document.getElementById('generateBtn').addEventListener('click', generateBrief);
        document.getElementById('regenerateBtn').addEventListener('click', function () {
            if (currentBrief && currentBrief.id) {
                generateBrief(true);
            } else {
                generateBrief();
            }
        });

        document.getElementById('saveBriefBtn').addEventListener('click', saveBrief);
    }

    function generateBrief(regenerate = false) {
        const eventId = document.getElementById('eventSelect').value;
        if (!eventId || !selectedCategory) return;

        // Show loading with staged progress
        document.getElementById('briefLoading').classList.remove('hide');
        document.getElementById('briefOutput').classList.add('hide');
        startProgress();

        const params = new URLSearchParams({
            action: 'generate_brief',
            event_id: eventId,
            category_id: selectedCategory
        });

        const url = regenerate
            ? 'api.php?' + params.toString() + '&regenerate=1'
            : 'api.php?' + params.toString();

        fetch(url)
            .then(r => r.json())
            .then(data => {
                stopProgress();
                // Short delay to show "all done" state
                setTimeout(function() {
                    document.getElementById('briefLoading').classList.add('hide');

                    if (data.error) {
                        showToast(data.error, 'red');
                        return;
                    }

                    currentBrief = data;
                    renderBrief(data);
                    document.getElementById('briefOutput').classList.remove('hide');
                    document.getElementById('regenerateBtn').classList.remove('hide');

                    // Re-initialize tabs after content renders
                    var tabsEl = document.getElementById('socialTabs');
                    if (tabsEl) {
                        M.Tabs.init(tabsEl);
                    }

                    document.getElementById('briefOutput').scrollIntoView({ behavior: 'smooth', block: 'start' });
                }, 500);
            })
            .catch(err => {
                stopProgress();
                document.getElementById('briefLoading').classList.add('hide');
                showToast('Failed to generate brief: ' + err.message, 'red');
            });
    }

    // --- Render Brief ---
    function renderBrief(data) {
        document.getElementById('briefTheme').textContent = data.campaign_theme;
        document.getElementById('briefDescription').textContent = data.campaign_description;

        // Facebook posts
        renderSocialPosts('facebookPosts', data.social_facebook, 'thumb_up', 'color:#1877F2');

        // Instagram posts
        renderSocialPosts('instagramPosts', data.social_instagram, 'photo_camera', 'color:#E1306C');

        // Twitter posts
        renderSocialPosts('twitterPosts', data.social_twitter, 'chat', '');

        // Email subjects
        const emailContainer = document.getElementById('emailSubjects');
        emailContainer.innerHTML = '';
        (data.email_subjects || []).forEach((subject, i) => {
            emailContainer.innerHTML += `
                <div class="email-subject">
                    <div>
                        <span class="new badge grey" data-badge-caption="" style="float:none;margin-right:0.5rem">Option ${i + 1}</span>
                        <span class="subject-text">${escapeHtml(subject)}</span>
                    </div>
                    <button class="btn-flat btn-small waves-effect" onclick="copyText(this, '${escapeAttr(subject)}')">
                        <i class="material-icons" style="font-size:1rem">content_copy</i>
                    </button>
                </div>`;
        });

        // Hashtags
        const hashtags = data.hashtags || [];
        document.getElementById('briefHashtags').innerHTML =
            hashtags.map(h => `<span class="hashtag-chip">${escapeHtml(h)}</span>`).join(' ');

        // Campaign Ideas
        const ideasContainer = document.getElementById('campaignIdeas');
        ideasContainer.innerHTML = '';
        (data.campaign_ideas || []).forEach(idea => {
            ideasContainer.innerHTML += `
                <div class="card mb-1">
                    <div class="card-content" style="padding:0.75rem 1rem">
                        <strong class="small">${escapeHtml(idea.title)}</strong>
                        <p class="small grey-text" style="margin:0">${escapeHtml(idea.description)}</p>
                    </div>
                </div>`;
        });

        // Timeline
        const timeline = data.timeline || {};
        document.getElementById('timelinePrepDate').textContent = formatDate(timeline.prep_date);
        document.getElementById('timelineLaunchDate').textContent = formatDate(timeline.launch_date);
        document.getElementById('timelineFollowupDate').textContent = formatDate(timeline.followup_date);
        document.getElementById('timelineNotes').textContent = timeline.notes || '';

        // Export link
        document.getElementById('exportBriefICS').href =
            'export.php?scope=event&event_id=' + data.event_id + '&include_brief=1';

        // Reset save button
        var saveBtn = document.getElementById('saveBriefBtn');
        saveBtn.disabled = false;
        saveBtn.innerHTML = '<i class="material-icons left">bookmark</i>Save Brief';
    }

    function renderSocialPosts(containerId, posts, iconName, iconStyle) {
        const container = document.getElementById(containerId);
        container.innerHTML = '';
        (posts || []).forEach((post, i) => {
            container.innerHTML += `
                <div class="social-post">
                    <button class="copy-btn" onclick="copyToClipboard(this)">
                        <i class="material-icons" style="font-size:inherit;vertical-align:middle">content_copy</i> Copy
                    </button>
                    <div class="flex-row" style="align-items:flex-start">
                        <i class="material-icons platform-icon" style="${iconStyle}">${iconName}</i>
                        <div class="post-text">${escapeHtml(post)}</div>
                    </div>
                </div>`;
        });
    }

    // --- Save Brief ---
    function saveBrief() {
        if (!currentBrief || !currentBrief.id) {
            showToast('No brief to save', 'orange');
            return;
        }

        const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
        fetch('api.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: new URLSearchParams({
                action: 'save_brief',
                brief_id: currentBrief.id,
                is_saved: 1,
                csrf_token: csrf
            })
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                showToast('Brief saved successfully!', 'green');
                document.getElementById('saveBriefBtn').innerHTML =
                    '<i class="material-icons left">bookmark</i>Saved';
                document.getElementById('saveBriefBtn').disabled = true;
            } else {
                showToast(data.error || 'Failed to save', 'red');
            }
        })
        .catch(() => showToast('Failed to save brief', 'red'));
    }

    // --- Copy Helpers ---
    window.copyText = function (btn, text) {
        navigator.clipboard.writeText(text).then(() => {
            const icon = btn.querySelector('i');
            icon.textContent = 'check';
            setTimeout(() => { icon.textContent = 'content_copy'; }, 2000);
        });
    };

    window.copyHashtags = function () {
        const text = document.getElementById('briefHashtags').textContent.trim();
        navigator.clipboard.writeText(text).then(() => {
            showToast('Hashtags copied to clipboard!', 'green');
        });
    };

    // --- Helpers ---
    function formatDate(dateStr) {
        if (!dateStr) return '-';
        const d = new Date(dateStr + 'T00:00:00');
        return d.toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
    }

    function escapeHtml(str) {
        if (!str) return '';
        const div = document.createElement('div');
        div.textContent = str;
        return div.innerHTML;
    }

    function escapeAttr(str) {
        return (str || '').replace(/'/g, "\\'").replace(/"/g, '&quot;');
    }
})();
