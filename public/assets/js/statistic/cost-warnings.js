/* Daily sales: partial figures never replace the complete API values. */
(function (global) {
    'use strict';
    let warningModal;
    function textElement(tag, text, className) {
        const element = document.createElement(tag);
        element.textContent = text;
        if (className) element.className = className;
        return element;
    }
    function create(labels) {
        function showDetails(summary) {
            const body = document.getElementById('sales-cost-warning-body');
            body.replaceChildren();
            body.append(textElement('p', summary.date, 'fw-bold'));
            body.append(textElement('p', labels.explanation));
            body.append(textElement('p', labels.profit_note));
            const details = summary.cost_details || {};
            body.append(textElement('p', `${labels.known_lines}: ${details.known_line_count ?? '—'} / ${details.line_count ?? '—'}. ${labels.missing_lines}: ${details.unknown_line_count ?? '—'}.`));
            const list = document.createElement('ul');
            for (const issue of details.issues || []) {
                const item = document.createElement('li');
                const portion = issue.portion_type || issue.product_portion_id;
                item.append(textElement('strong', `${issue.product_name} (#${issue.product_id})${portion ? ' · ' + labels.portion + ': ' + portion : ''}`));
                item.append(textElement('div', `${labels.missing_lines}: ${issue.line_count} · ${labels.quantity}: ${issue.quantity}`));
                item.append(textElement('div', labels.reasons[issue.reason] || labels.reasons.INCOMPLETE_SNAPSHOT));
                for (const error of issue.configuration_errors || []) {
                    const code = String(error).split(':')[0];
                    const suffix = String(error).includes(':') ? ': ' + String(error).split(':').slice(1).join(':').trim() : '';
                    item.append(textElement('div', (labels.reasons[code] || labels.configuration_error) + suffix + ' (' + error + ')'));
                }
                for (const material of issue.missing_materials || []) {
                    item.append(textElement('div', `${labels.material_missing}: ${material.name} (#${material.material_id})`));
                }
                list.append(item);
            }
            body.append(list);
            if (!(details.issues || []).length) body.append(textElement('p', labels.details_unavailable));
            if (!warningModal) warningModal = new bootstrap.Modal(document.getElementById('sales-cost-warning-modal'));
            warningModal.show();
        }
        function renderCell(cell, summary, metric, suffix) {
            const incomplete = summary.cost_complete === false;
            const value = incomplete ? summary.partial_economics?.[metric] : summary[metric];
            cell.replaceChildren(textElement('span', value == null ? '—' : typeof suffix === 'function' ? suffix(value) : Number(value).toFixed(2) + suffix));
            cell.style.color = '';
            if (incomplete) {
                const button = textElement('button', '⚠', 'btn btn-link btn-sm text-warning p-1');
                button.type = 'button';
                button.title = labels.show_details;
                button.setAttribute('aria-label', labels.show_details + ' · ' + summary.date);
                button.addEventListener('click', () => showDetails(summary));
                cell.append(button);
                const unavailable = summary.partial_economics?.material_cost != null ? labels.percentage_unavailable : labels.unavailable;
                const label = value == null ? unavailable : (metric === 'profit' || metric === 'profit_margin' ? labels.partial_profit : labels.partial_cost);
                cell.append(textElement('small', label, 'd-block text-muted'));
            } else if (metric === 'profit' && value != null) {
                cell.style.color = Number(value) < 0 ? 'red' : 'green';
            }
        }
        return {renderCell, showDetails};
    }
    global.SalesCostWarnings = {create};
})(window);
