'use strict';
document.querySelectorAll('[data-service]').forEach((select) => {
    select.addEventListener('change', () => {
        const row = select.closest('tr');
        const option = select.selectedOptions[0];
        if (!option?.value) return;
        row.querySelector('[data-description]').value = option.dataset.name || '';
        row.querySelector('[data-price]').value = option.dataset.price || '';
    });
});
