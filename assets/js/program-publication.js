(() => {
    'use strict';

    const source = document.querySelector('[data-reviewed-program-source]');
    const documentSelect = document.querySelector('[data-reviewed-program-document]');
    if (!source || !documentSelect) return;

    const sync = () => {
        const selected = source.selectedOptions[0];
        const hash = selected?.dataset.sourceSha ?? '';
        for (const option of documentSelect.options) {
            if (!option.value) continue;
            option.hidden = option.dataset.sourceReference !== selected?.value;
            option.disabled = option.hidden;
        }
        if (documentSelect.selectedOptions[0]?.dataset.sourceReference !== selected?.value
            || documentSelect.value !== hash) {
            documentSelect.value = hash;
        }
    };

    source.addEventListener('change', sync);
    sync();
})();
