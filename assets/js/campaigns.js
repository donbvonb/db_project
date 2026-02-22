/**
 * Marketing Calendar - Campaign Kanban Drag & Drop
 */
(function() {
    'use strict';

    var CSRF = document.querySelector('meta[name="csrf-token"]')?.content || '';
    var draggedCard = null;

    document.addEventListener('DOMContentLoaded', function() {
        initKanbanDrag();
        initCreateCampaignForm();
    });

    function initKanbanDrag() {
        // Draggable cards
        document.querySelectorAll('.kanban-card').forEach(function(card) {
            card.addEventListener('dragstart', function(e) {
                draggedCard = card;
                card.classList.add('dragging');
                e.dataTransfer.effectAllowed = 'move';
            });
            card.addEventListener('dragend', function() {
                card.classList.remove('dragging');
                document.querySelectorAll('.kanban-column-body').forEach(function(col) {
                    col.classList.remove('drag-over');
                });
                draggedCard = null;
            });
        });

        // Drop targets
        document.querySelectorAll('.kanban-column-body').forEach(function(col) {
            col.addEventListener('dragover', function(e) {
                e.preventDefault();
                e.dataTransfer.dropEffect = 'move';
                col.classList.add('drag-over');
            });
            col.addEventListener('dragleave', function() {
                col.classList.remove('drag-over');
            });
            col.addEventListener('drop', function(e) {
                e.preventDefault();
                col.classList.remove('drag-over');
                if (!draggedCard) return;

                var newStatus = col.dataset.status;
                var campaignId = draggedCard.dataset.campaignId;

                // Move card to new column
                col.appendChild(draggedCard);

                // Update via API
                fetch('api.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: new URLSearchParams({
                        action: 'update_campaign',
                        campaign_id: campaignId,
                        status: newStatus,
                        csrf_token: CSRF
                    })
                })
                .then(function(r) { return r.json(); })
                .then(function(data) {
                    if (data.success) {
                        showToast('Campaign moved to ' + newStatus, 'green');
                        updateColumnCounts();
                    } else {
                        showToast(data.error || 'Failed to update', 'red');
                        location.reload();
                    }
                })
                .catch(function() {
                    showToast('Failed to update campaign', 'red');
                    location.reload();
                });
            });
        });
    }

    function updateColumnCounts() {
        document.querySelectorAll('.kanban-column').forEach(function(col) {
            var body = col.querySelector('.kanban-column-body');
            var badge = col.querySelector('.kanban-column-header .badge');
            if (badge && body) {
                badge.textContent = body.querySelectorAll('.kanban-card').length;
            }
        });
    }

    function initCreateCampaignForm() {
        var form = document.getElementById('createCampaignForm');
        if (!form) return;

        form.addEventListener('submit', function(e) {
            e.preventDefault();

            var title = document.getElementById('campTitle').value.trim();
            var startDate = document.getElementById('campStartDate').value;
            var endDate = document.getElementById('campEndDate').value;
            var eventId = document.getElementById('campEventId').value;
            var categoryId = document.getElementById('campCategoryId').value;
            var notes = document.getElementById('campNotes').value.trim();

            if (!title || !startDate || !endDate) {
                showToast('Title, start date, and end date are required', 'orange');
                return;
            }

            fetch('api.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: new URLSearchParams({
                    action: 'create_campaign',
                    title: title,
                    start_date: startDate,
                    end_date: endDate,
                    event_id: eventId || '0',
                    category_id: categoryId || '0',
                    custom_notes: notes,
                    channels: '[]',
                    color: '#0d6efd',
                    csrf_token: CSRF
                })
            })
            .then(function(r) { return r.json(); })
            .then(function(data) {
                if (data.success) {
                    showToast('Campaign created!', 'green');
                    var modal = M.Modal.getInstance(document.getElementById('createCampaignModal'));
                    if (modal) modal.close();
                    location.reload();
                } else {
                    showToast(data.error || 'Failed to create campaign', 'red');
                }
            })
            .catch(function() {
                showToast('Failed to create campaign', 'red');
            });
        });
    }

    // Delete campaign card
    window.deleteCampaignCard = function(btn) {
        if (!confirm('Delete this campaign?')) return;

        var form = btn.closest('.kanban-delete-form');
        var campaignId = form.querySelector('input[name="campaign_id"]').value;

        fetch('api.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: new URLSearchParams({
                action: 'delete_campaign',
                campaign_id: campaignId,
                csrf_token: CSRF
            })
        })
        .then(function(r) { return r.json(); })
        .then(function(data) {
            if (data.success) {
                var card = btn.closest('.kanban-card');
                if (card) card.remove();
                updateColumnCounts();
                showToast('Campaign deleted', 'green');
            }
        });
    };
})();
