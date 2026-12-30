/**
 * demands.js  —  Espace Demandes module
 * All demands-related UI logic: tabs, filters, search, AJAX, toasts.
 */

import { api } from '../modules/api.js';

const cfg = window.demandsConfig || {};

// ─── Toast helper ──────────────────────────────────────────────────────────

function toast(message, success = true) {
    const el = document.getElementById('snackbar');
    if (!el) return;
    el.innerText = message;
    el.style.backgroundColor = success ? '#4cd038' : '#ff6666';
    el.className = 'show';
    setTimeout(() => { el.className = el.className.replace('show', ''); }, 3200);
}

// ─── Main tabs ─────────────────────────────────────────────────────────────

function initMainTabs() {
    const btns  = document.querySelectorAll('.demand-tab-btn');
    const panes = document.querySelectorAll('.demand-tab-pane');

    btns.forEach(btn => {
        btn.addEventListener('click', () => {
            btns.forEach(b => b.classList.remove('active'));
            panes.forEach(p => p.classList.add('d-none'));

            btn.classList.add('active');
            const target = document.getElementById('tab-' + btn.dataset.tab);
            if (target) target.classList.remove('d-none');

            // Gdy użytkownik otwiera zakładkę CRM — załaduj dane natychmiast
            if (btn.dataset.tab === 'crm') {
                loadDemands();
            }
        });
    });
}

// ─── Sub-tabs (in Demandes spécifiques) ────────────────────────────────────

function initSubTabs() {
    const tabs  = document.querySelectorAll('.demand-sub-tab');
    const panes = document.querySelectorAll('.demand-subtab-pane');

    tabs.forEach(tab => {
        tab.addEventListener('click', () => {
            tabs.forEach(t => t.classList.remove('active'));
            panes.forEach(p => p.classList.add('d-none'));

            tab.classList.add('active');
            const target = document.getElementById('subtab-' + tab.dataset.subtab);
            if (target) target.classList.remove('d-none');
        });
    });
}

// ─── File upload previews ──────────────────────────────────────────────────

function initFilePreview() {
    document.querySelectorAll('.demand-file-input').forEach(input => {
        const previewId = input.nextElementSibling?.id;
        const max       = parseInt(input.dataset.max || '10', 10);

        input.addEventListener('change', () => {
            const preview = previewId ? document.getElementById(previewId) : input.nextElementSibling;
            if (!preview) return;

            preview.innerHTML = '';

            if (input.files.length > max) {
                toast(cfg.messages?.maxFilesExceeded || `Maximum ${max} fichiers autorisés.`, false);
                input.value = '';
                return;
            }

            Array.from(input.files).forEach(file => {
                const item = document.createElement('div');
                item.className = 'upload-preview-item';

                const icon = file.type.startsWith('image/') ? 'bi-file-image' :
                             file.type === 'application/pdf' ? 'bi-file-earmark-richtext' :
                             file.type.startsWith('video/')  ? 'bi-file-play' : 'bi-paperclip';

                item.innerHTML = `<i class="bi ${icon}"></i><span>${escapeHtml(file.name)}</span>
                    <span class="text-muted ms-auto">${(file.size / 1024).toFixed(1)} KB</span>`;
                preview.appendChild(item);
            });
        });
    });
}

// ─── CRM: status filter chips ──────────────────────────────────────────────

let currentStatusFilter = '';
let searchTimer         = null;

function initStatusChips() {
    document.querySelectorAll('.status-chip').forEach(chip => {
        chip.addEventListener('click', () => {
            document.querySelectorAll('.status-chip').forEach(c => c.classList.remove('active'));
            chip.classList.add('active');
            currentStatusFilter = chip.dataset.status || '';
            loadDemands();
        });
    });
}

// ─── CRM: search debounce ──────────────────────────────────────────────────

function initSearch() {
    const input = document.getElementById('demandSearch');
    if (!input) return;

    input.addEventListener('input', () => {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(() => loadDemands(), 380);
    });
}

// ─── CRM: load demands via AJAX ────────────────────────────────────────────

async function loadDemands() {
    const search = document.getElementById('demandSearch')?.value?.trim() || '';
    const filters = {};

    if (currentStatusFilter) filters.status = currentStatusFilter;
    if (search)              filters.search = search;

    const resp = await api('/ajax/demands', { method: 'GET', data: filters });

    if (!resp.ok) {
        toast(cfg.messages?.errorLoadingDemands || 'Erreur lors du chargement des demandes.', false);
        return;
    }

    renderTable(resp.data || []);
    renderKpis(resp.stats  || {});
}

function renderTable(rows) {
    const tbody = document.getElementById('demandsTableBody');
    if (!tbody) return;

    if (!rows.length) {
        tbody.innerHTML = `<tr><td colspan="9" class="text-center text-muted py-5">
            <i class="bi bi-inbox fs-2 d-block mb-2"></i>${escapeHtml(cfg.messages?.noDemands || 'Aucune demande trouvée.')}</td></tr>`;
        return;
    }

    tbody.innerHTML = rows.map(d => {
        const date      = d.created_at ? d.created_at.slice(0, 10).split('-').reverse().join('/') : '—';
        const subject   = d.subject ? d.subject.slice(0, 40) + (d.subject.length > 40 ? '…' : '') : '—';
        const typeLabel = (cfg.typeLabels && cfg.typeLabels[d.type]) || d.type_label || d.type || '—';

        return `<tr>
            <td class="fw-semibold font-monospace small">${escapeHtml(d.ref)}</td>
            <td class="text-muted small">${date}</td>
            <td>${escapeHtml(d.requester_name || '—')}</td>
            <td class="text-muted small">${escapeHtml(d.shop_name || d.shop_id || '—')}</td>
            <td>${escapeHtml(subject)}</td>
            <td><span class="badge bg-light text-dark">${escapeHtml(typeLabel)}</span></td>
            <td>${renderStatusBadge(d.status)}</td>
            <td>${renderPriorityBadge(d.priority)}</td>
            <td><a href="${cfg.root}/demands/${d.id}" class="btn btn-sm btn-outline-primary"><i class="bi bi-eye"></i></a></td>
        </tr>`;
    }).join('');
}

function renderKpis(stats) {
    const by = stats.by_status || {};
    const set = (id, val) => {
        const el = document.getElementById(id);
        if (el) el.textContent = val ?? '—';
    };
    set('kpi-total',       stats.total);
    set('kpi-new',         by['NEW']         ?? '—');
    set('kpi-in-progress', by['IN_PROGRESS'] ?? '—');
    set('kpi-published',   by['PUBLISHED']   ?? '—');
}

function renderStatusBadge(status) {
    const classes = {
        NEW:         'badge-new',
        IN_PROGRESS: 'badge-in_progress',
        IN_REVIEW:   'badge-in_review',
        APPROVED:    'badge-approved',
        PUBLISHED:   'badge-published',
        REJECTED:    'badge-rejected',
    };
    const labels = (cfg.statusLabels) || {
        NEW:         'New',
        IN_PROGRESS: 'In Progress',
        IN_REVIEW:   'In Review',
        APPROVED:    'Approved',
        PUBLISHED:   'Published',
        REJECTED:    'Rejected',
    };
    const cls   = classes[status] || 'bg-secondary';
    const label = labels[status]  || status;
    return `<span class="badge rounded-pill px-2 ${cls}">${escapeHtml(label)}</span>`;
}

function renderPriorityBadge(priority) {
    if (!priority) return '';
    const map = {
        CRITICAL: 'danger',
        HIGH:     'warning text-dark',
        MEDIUM:   'info',
        LOW:      'secondary',
    };
    const cls = map[priority] || 'secondary';
    return `<span class="badge bg-${cls}">${priority.toLowerCase()}</span>`;
}

// ─── Show page: status update ──────────────────────────────────────────────

function initStatusForm() {
    const form = document.getElementById('statusForm');
    if (!form || !cfg.demandId) return;

    form.addEventListener('submit', async e => {
        e.preventDefault();

        const status  = document.getElementById('statusSelect')?.value;
        const comment = document.getElementById('statusComment')?.value || null;

        const resp = await api(`/ajax/demands/${cfg.demandId}/status`, {
            method: 'POST',
            data:   { status, comment },
        });

        if (resp.ok) {
            toast(cfg.messages?.statusUpdated || 'Statut mis à jour avec succès.');
            setTimeout(() => location.reload(), 1200);
        } else {
            toast(resp.message || cfg.messages?.errorStatusUpdate || 'Erreur lors de la mise à jour du statut.', false);
        }
    });
}

// ─── Show page: add comment ────────────────────────────────────────────────

function initCommentForm() {
    const form = document.getElementById('addCommentForm');
    if (!form || !cfg.demandId) return;

    form.addEventListener('submit', async e => {
        e.preventDefault();

        const body        = document.getElementById('commentBody')?.value?.trim();
        const is_internal = document.getElementById('isInternal')?.checked ?? true;

        if (!body) return;

        const resp = await api(`/ajax/demands/${cfg.demandId}/comment`, {
            method: 'POST',
            data:   { body, is_internal },
        });

        if (resp.ok) {
            toast(cfg.messages?.commentAdded || 'Commentaire ajouté.');
            setTimeout(() => location.reload(), 1200);
        } else {
            toast(resp.message || cfg.messages?.errorComment || 'Erreur lors de l\'ajout du commentaire.', false);
        }
    });
}

// ─── Form client-side validation ──────────────────────────────────────────

function initFormValidation() {
    document.querySelectorAll('form[novalidate]').forEach(form => {
        form.addEventListener('submit', e => {
            if (!form.checkValidity()) {
                e.preventDefault();
                e.stopPropagation();
                form.classList.add('was-validated');
            }
        });
    });
}

// ─── Helpers ───────────────────────────────────────────────────────────────

function escapeHtml(str) {
    if (!str) return '';
    return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

// ─── Bootstrap ─────────────────────────────────────────────────────────────

document.addEventListener('DOMContentLoaded', () => {
    initMainTabs();
    initSubTabs();
    initFilePreview();
    initStatusChips();
    initSearch();
    initStatusForm();
    initCommentForm();
    initFormValidation();

    // If CRM tab is visible on page load, fetch data
    const crmPane = document.getElementById('tab-crm');
    if (crmPane && !crmPane.classList.contains('d-none')) {
        loadDemands();
    }

    // Auto-open CRM tab if URL has ?tab=crm
    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.get('tab') === 'crm') {
        document.querySelector('[data-tab="crm"]')?.click();
    }
});
