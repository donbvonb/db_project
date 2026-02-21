/**
 * Marketing Calendar - Main Application JS (Materialize + Enhancements)
 */
(function () {
    'use strict';

    const CSRF = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const TYPE_COLORS = {
        holiday: '#dc3545',
        shopping: '#198754',
        social_media_day: '#0dcaf0',
        awareness_month: '#6f42c1',
        seasonal: '#fd7e14',
        custom: '#0d6efd'
    };

    let calendar = null;

    // --- Init ---
    document.addEventListener('DOMContentLoaded', function () {
        // Materialize component init
        M.Sidenav.init(document.querySelectorAll('.sidenav'));
        M.Modal.init(document.querySelectorAll('.modal'));
        M.Tooltip.init(document.querySelectorAll('.tooltipped'));
        M.Collapsible.init(document.querySelectorAll('.collapsible'), { accordion: false });
        M.Tabs.init(document.querySelectorAll('.tabs'));

        // Datepicker init (for event form modals)
        M.Datepicker.init(document.querySelectorAll('.datepicker'), {
            format: 'yyyy-mm-dd',
            autoClose: true,
            showClearBtn: true,
            firstDay: 0,
            onSelect: function(date) {
                // Trigger change event for form validation
                this.el.dispatchEvent(new Event('change'));
            }
        });

        // Chips init
        var chipsEls = document.querySelectorAll('.chips-hashtag');
        chipsEls.forEach(function(el) {
            var initialData = [];
            var raw = el.dataset.initial;
            if (raw) {
                try {
                    var tags = JSON.parse(raw);
                    initialData = tags.map(function(t) { return { tag: t.trim() }; });
                } catch(e) {}
            }
            M.Chips.init(el, {
                placeholder: 'Add hashtag',
                secondaryPlaceholder: '+ Tag',
                data: initialData,
                onChipAdd: updateChipsHidden,
                onChipDelete: updateChipsHidden
            });
        });

        // Dark mode icon state
        updateDarkModeIcon();

        initCalendar();
        initFilters();
    });

    // --- Dark Mode ---
    window.toggleDarkMode = function() {
        var html = document.documentElement;
        var isDark = html.classList.toggle('dark-mode');
        localStorage.setItem('mc_dark_mode', isDark ? '1' : '0');
        updateDarkModeIcon();
        // Re-render calendar if present (fixes FC theme)
        if (calendar) {
            setTimeout(function() { calendar.render(); }, 100);
        }
    };

    function updateDarkModeIcon() {
        var icon = document.getElementById('darkModeIcon');
        if (icon) {
            icon.textContent = document.documentElement.classList.contains('dark-mode')
                ? 'brightness_7' : 'brightness_4';
        }
    }

    // --- Chips hidden input sync ---
    function updateChipsHidden() {
        document.querySelectorAll('.chips-hashtag').forEach(function(el) {
            var instance = M.Chips.getInstance(el);
            if (!instance) return;
            var hidden = el.parentElement.querySelector('input[type="hidden"].chips-value');
            if (hidden) {
                var tags = instance.chipsData.map(function(c) { return c.tag; });
                hidden.value = tags.join(', ');
            }
        });
    }

    // --- FullCalendar ---
    function initCalendar() {
        const el = document.getElementById('calendar');
        if (!el) return;

        calendar = new FullCalendar.Calendar(el, {
            initialView: 'dayGridMonth',
            headerToolbar: {
                left: 'prev,next today',
                center: 'title',
                right: 'dayGridMonth,dayGridWeek,listMonth'
            },
            height: 'auto',
            navLinks: true,
            editable: false,
            dayMaxEvents: 4,
            moreLinkClick: 'popover',
            events: function (info, successCallback, failureCallback) {
                const params = new URLSearchParams({
                    action: 'events',
                    start: info.startStr,
                    end: info.endStr,
                    types: getActiveFilters().join(','),
                    category: getSelectedCategory()
                });

                fetch('api.php?' + params.toString())
                    .then(r => r.json())
                    .then(data => successCallback(data))
                    .catch(() => {
                        showToast('Failed to load events', 'red');
                        failureCallback();
                    });
            },
            eventClick: function (info) {
                info.jsEvent.preventDefault();
                openEventModal(info.event);
            },
            eventDidMount: function (info) {
                const desc = info.event.extendedProps.description || '';
                if (desc) {
                    info.el.setAttribute('data-tooltip', desc.substring(0, 120) + (desc.length > 120 ? '...' : ''));
                    info.el.classList.add('tooltipped');
                    info.el.setAttribute('data-position', 'top');
                    M.Tooltip.init(info.el);
                }
            }
        });

        calendar.render();
    }

    // --- Filters ---
    function initFilters() {
        document.querySelectorAll('.filter-type-cb').forEach(cb => {
            cb.addEventListener('change', function () {
                if (calendar) calendar.refetchEvents();
            });
        });

        const catSelect = document.getElementById('categoryFilter');
        if (catSelect) {
            catSelect.addEventListener('change', function () {
                if (calendar) calendar.refetchEvents();
            });
        }
    }

    function getActiveFilters() {
        const checked = [];
        document.querySelectorAll('.filter-type-cb:checked').forEach(cb => {
            checked.push(cb.value);
        });
        return checked;
    }

    function getSelectedCategory() {
        const sel = document.getElementById('categoryFilter');
        return sel ? sel.value : '';
    }

    // --- Event Modal ---
    function openEventModal(event) {
        const modal = document.getElementById('eventModal');
        if (!modal) return;

        const ext = event.extendedProps;

        modal.querySelector('.modal-title-text').textContent = event.title;
        modal.querySelector('#modalEventDate').textContent = formatDate(event.start);
        if (event.end) {
            modal.querySelector('#modalEventDate').textContent += ' - ' + formatDate(event.end);
        }
        modal.querySelector('#modalEventType').textContent = formatType(ext.event_type);
        modal.querySelector('#modalEventType').className = 'badge-' + ext.event_type;
        modal.querySelector('#modalEventType').style.cssText = 'display:inline-block;padding:0.2rem 0.6rem;border-radius:4px;color:#fff;font-size:0.7rem';
        modal.querySelector('#modalEventPotential').textContent = ext.marketing_potential;
        modal.querySelector('#modalEventPotential').className = 'potential-' + ext.marketing_potential;
        modal.querySelector('#modalEventPotential').style.cssText = 'display:inline-block;padding:0.2rem 0.6rem;border-radius:4px;color:#fff;font-size:0.7rem';
        modal.querySelector('#modalEventDesc').textContent = ext.description || 'No description available.';

        const hashtagsEl = modal.querySelector('#modalEventHashtags');
        const hashtags = ext.hashtags || [];
        hashtagsEl.innerHTML = hashtags.map(h => '<span class="hashtag-chip">' + escapeHtml(h) + '</span>').join(' ');

        const prepEl = modal.querySelector('#modalEventPrep');
        prepEl.textContent = ext.prep_days_before ? ext.prep_days_before + ' days before' : '-';

        const genBtn = modal.querySelector('#modalGenBrief');
        if (genBtn) {
            genBtn.href = 'generate.php?event_id=' + ext.id;
        }

        const expBtn = modal.querySelector('#modalExportICS');
        if (expBtn) {
            expBtn.href = 'export.php?scope=event&event_id=' + ext.id;
        }

        var instance = M.Modal.getInstance(modal);
        if (instance) {
            instance.open();
        }
    }

    // --- Toast Notifications ---
    window.showToast = function (message, type = 'blue') {
        var colorMap = {
            'info': 'blue',
            'success': 'green',
            'danger': 'red',
            'warning': 'orange'
        };
        var classes = colorMap[type] || type;
        M.toast({ html: escapeHtml(message), displayLength: 4000, classes: classes });
    };

    // --- Copy to Clipboard ---
    window.copyToClipboard = function (btn) {
        const target = btn.closest('.social-post, .email-subject, .hashtags-container');
        if (!target) return;

        const text = target.querySelector('.post-text, .subject-text, .hashtags-text')?.textContent || '';
        navigator.clipboard.writeText(text.trim()).then(() => {
            btn.classList.add('copied');
            btn.innerHTML = '<i class="material-icons" style="font-size:inherit;vertical-align:middle">check</i> Copied';
            setTimeout(() => {
                btn.classList.remove('copied');
                btn.innerHTML = '<i class="material-icons" style="font-size:inherit;vertical-align:middle">content_copy</i> Copy';
            }, 2000);
        });
    };

    // --- Helpers ---
    function formatDate(date) {
        if (!date) return '';
        const d = date instanceof Date ? date : new Date(date);
        return d.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
    }

    function formatType(type) {
        const labels = {
            holiday: 'Holiday',
            shopping: 'Shopping Event',
            social_media_day: 'Social Media Day',
            awareness_month: 'Awareness Month',
            seasonal: 'Seasonal',
            custom: 'Custom'
        };
        return labels[type] || type;
    }

    function escapeHtml(str) {
        const div = document.createElement('div');
        div.textContent = str;
        return div.innerHTML;
    }
})();
