@push('scripts')
<script>
(() => {
    'use strict';
    const root = document.getElementById('pit-roles');
    if (!root) return;
    const name = root.querySelector('#pr-name');
    const slug = root.querySelector('#pr-slug');
    if (name && slug && !slug.readOnly) {
        let manual = Boolean(slug.value);
        slug.addEventListener('input', () => { manual = true; });
        name.addEventListener('input', () => {
            if (!manual) slug.value = name.value.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/[^a-z0-9]+/g, '_').replace(/^_+|_+$/g, '').slice(0, 100);
        });
    }
    const matrix = root.querySelector('[data-pr-matrix]');
    if (!matrix) return;
    const checks = [...matrix.querySelectorAll('[data-pr-permission]')];
    const original = matrix.dataset.prOriginal ?? checks.filter(c => c.defaultChecked).map(c => c.value).sort().join('|');
    const originalSet = new Set(original.split('|').filter(Boolean));
    const max = Number(matrix.dataset.prMax);
    const active = root.querySelector('#pr-activate');
    const count = root.querySelector('[data-pr-selected]');
    const text = (selector, value) => {
        const el = root.querySelector(selector);
        if (el) el.textContent = value;
    };
    function refresh(){
        const picked = checks.filter(c => c.checked);
        const views = picked.filter(c => c.dataset.prAction === 'view').length;
        if (count) count.textContent = picked.length + ' dari ' + max + ' izin dipilih';
        if (active) {
            active.disabled = views === 0;
            if (active.disabled) active.checked = false;
        }
        const admin = Number(root.dataset.prAdminCount || 0);
        const available = max + Number(root.dataset.prAdminAvailable || 0);
        text('[data-pr-summary-total]', picked.length + admin);
        text('[data-pr-summary-views]', views + ' / 6');
        text('[data-pr-summary-manage]', picked.filter(c => !['view','download'].includes(c.dataset.prAction)).length);
        text('[data-pr-summary-download]', picked.filter(c => c.dataset.prAction === 'download').length);
        const track = root.querySelector('[data-pr-track]');
        if (track) track.style.width = (available ? 100 * (picked.length + admin) / available : 0) + '%';
        const changed = picked.map(c => c.value).sort().join('|') !== original;
        text('[data-pr-changes]', changed ? 'Ada perubahan yang belum disimpan.' : 'Belum ada perubahan');
        const save = root.querySelector('[data-pr-matrix-save]');
        if (save) save.disabled = !changed;
        const reset = root.querySelector('[data-pr-reset]');
        if (reset) reset.disabled = !changed;
    }
    matrix.addEventListener('change', event => {
        const c = event.target;
        if (!checks.includes(c) || c.disabled) return;
        const group = checks.filter(x => x.dataset.prModule === c.dataset.prModule);
        if (c.checked && c.dataset.prAction !== 'view') {
            const view = group.find(x => x.dataset.prAction === 'view');
            if (view && !view.disabled) view.checked = true;
        }
        if (!c.checked && c.dataset.prAction === 'view') {
            group.forEach(x => { if (!x.disabled) x.checked = false; });
        }
        refresh();
    });
    const reset = root.querySelector('[data-pr-reset]');
    if (reset) reset.addEventListener('click', () => {
        checks.forEach(c => { if (!c.disabled) c.checked = originalSet.has(c.value); });
        refresh();
    });
    refresh();
})();
</script>
@endpush
