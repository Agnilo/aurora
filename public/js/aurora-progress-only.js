(() => {
    if (document.body?.dataset.gamification !== 'hidden') return;
    const priority = document.body.dataset.defaultTaskPriority;
    const points = document.body.dataset.defaultTaskPoints || '0';

    function prepare(root) {
        const fields = root.querySelectorAll('.gf-task-points');
        fields.forEach(field => {
            const task = field.closest('.gf-task');
            const existing = !!task?.querySelector('input[type="hidden"][name$="[id]"]')?.value;
            const select = field.querySelector('select[name$="[priority_id]"]');
            const input = field.querySelector('input[name$="[points]"]');
            if (select) {
                if (!select.value && (select.required || !existing)) {
                    const option = [...select.options].find(item => item.value && item.value === priority);
                    if (!option) return;
                    select.value = option.value;
                    [...select.options].forEach(item => { item.defaultSelected = item === option; });
                }
                if (select.required && !select.value) return;
                field.hidden = true;
            } else if (input) {
                if (!existing && (!input.value || input.value === '0')) {
                    input.value = points;
                    input.defaultValue = points;
                }
                if (!input.checkValidity()) return;
                field.hidden = true;
            }
        });
    }

    const template = document.getElementById('task-template');
    if (template) prepare(template.content);
    const form = document.querySelector('.goal-form');
    if (form) {
        prepare(form);
        new MutationObserver(() => prepare(form)).observe(form, { childList: true, subtree: true });
    }
})();
