document.addEventListener('click', (event) => {
    if (event.target.closest('[data-plan-create]')) {
        document.getElementById('plan-chooser')?.showModal();
    }
});
document.addEventListener('change', (event) => {
    if (event.target.matches('[data-habit-frequency]')) {
        const days = event.target.form.querySelector('[data-habit-days]');
        if (days) days.hidden = event.target.value !== 'daily';
    }
});

// Completion feedback must survive background requests consuming session flash data.
const pendingPlanCompletions = new Set();
const completionUrl = form => {
    if (form.method.toLowerCase() !== 'post' || !form.querySelector('input[name="completed"]')) return null;
    const url = new URL(form.action, location.href);
    return url.origin === location.origin && /\/(?:lt|en)\/(?:tasks\/\d+\/toggle-complete|habits\/\d+\/complete)$/.test(url.pathname)
        ? url.href : null;
};

function canPersistPlanFeedback() {
    if (!window.AuroraToast?.persistForReload) return false;
    try {
        const key = 'aurora.plan-feedback.probe';
        sessionStorage.setItem(key, '1');
        sessionStorage.removeItem(key);
        return true;
    } catch { return false; }
}

document.addEventListener('submit', async (event) => {
    const form = event.target;
    if (!form.matches('[data-plan-submit]') || event.defaultPrevented) return;
    const url = completionUrl(form);
    if (form.dataset.busy || (url && pendingPlanCompletions.has(url))) { event.preventDefault(); return; }
    const button = form.querySelector('button');
    if (!button) return;
    // Keep ordinary HTML submission when JavaScript storage is unavailable.
    if (!url || !canPersistPlanFeedback()) {
        form.dataset.busy = '1';
        button.disabled = true;
        return;
    }
    event.preventDefault();
    const data = new FormData(form);
    const matching = [...document.querySelectorAll('form[data-plan-submit]')].filter(item => completionUrl(item) === url);
    pendingPlanCompletions.add(url);
    for (const item of matching) {
        item.dataset.busy = '1';
        item.querySelector('button').disabled = true;
    }
    let reloading = false;
    try {
        const response = await fetch(url, {
            method: 'POST', credentials: 'same-origin', body: data,
            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-Aurora-Plan-Completion': '1' },
        });
        if (!response.ok || response.redirected) throw new Error('Completion request failed');
        const result = await response.json();
        if (result.success !== true || !Object.hasOwn(result, 'completion_notice')) throw new Error('Invalid completion response');
        if (result.completion_notice) window.AuroraToast.persistForReload(result.completion_notice, 'completion');
        reloading = true;
        window.location.reload();
    } catch {
        window.AuroraToast.show(document.body.dataset.planSaveError, 'error');
    } finally {
        if (!reloading) {
            pendingPlanCompletions.delete(url);
            for (const item of matching) {
                delete item.dataset.busy;
                item.querySelector('button').disabled = false;
            }
        }
    }
});
window.addEventListener('pageshow', () => {
    document.querySelectorAll('[data-plan-submit]').forEach(form => {
        if (pendingPlanCompletions.has(completionUrl(form))) return;
        delete form.dataset.busy;
        form.querySelector('button').disabled = false;
    });
});

function enhancePlanEditor(form) {
    if (form.dataset.enhanced) return;
    form.dataset.enhanced = '1';

    // Reveal optional fields before native validation tries to focus them.
    form.addEventListener('invalid', (event) => {
        const details = event.target.closest('details');
        if (details) details.open = true;
    }, true);

    const goal = form.elements.goal_id;
    const category = form.elements.category_id;
    const syncCategory = () => {
        const inherited = goal.selectedOptions[0]?.dataset.categoryId;
        if (inherited) category.value = inherited;
        category.disabled = goal.disabled || Boolean(inherited);
    };
    goal.addEventListener('change', syncCategory);
    window.addEventListener('pageshow', syncCategory);
    syncCategory();

    const habitPresets = form.querySelector('[data-habit-presets]');
    if (habitPresets) {
        const frequency = form.querySelector('[data-habit-frequency]');
        const days = form.querySelector('[data-habit-days]');
        const boxes = [...days.querySelectorAll('input[type="checkbox"]')];
        const summary = form.querySelector('[data-schedule-summary]');
        const radios = [...habitPresets.querySelectorAll('input')];
        const selectedDays = () => boxes.filter(box => box.checked).map(box => Number(box.value));
        const matches = values => values.join(',') === selectedDays().join(',');
        const initial = frequency.value === 'weekly' ? 'weekly'
            : matches([1, 2, 3, 4, 5, 6, 7]) ? 'everyday'
                : matches([1, 2, 3, 4, 5]) ? 'workdays' : 'custom';

        const render = preset => {
            days.hidden = preset !== 'custom';
            summary.textContent = summary.dataset[preset];
            // Native validation ensures a custom daily schedule has a day.
            boxes[0].required = !frequency.disabled && frequency.value === 'daily'
                && selectedDays().length === 0;
        };

        radios.find(radio => radio.value === initial).checked = true;
        render(initial);
        habitPresets.hidden = false;
        form.querySelector('[data-frequency-fallback]').hidden = true;

        habitPresets.addEventListener('change', (event) => {
            if (frequency.disabled || !event.target.matches('input[type="radio"]')) return;
            const preset = event.target.value;
            frequency.value = preset === 'weekly' ? 'weekly' : 'daily';
            if (preset === 'everyday' || preset === 'workdays') {
                boxes.forEach(box => {
                    box.checked = preset === 'everyday' || Number(box.value) <= 5;
                });
            }
            render(preset);
        });
        days.addEventListener('change', () => render('custom'));
    }

    const taskPresets = form.querySelector('[data-task-presets]');
    if (taskPresets) {
        const dateLabel = form.querySelector('[data-task-date]');
        const date = dateLabel.querySelector('input');
        const radios = [...taskPresets.querySelectorAll('input')];
        const initial = !date.value ? 'anytime'
            : date.value === taskPresets.dataset.today ? 'today'
                : date.value === taskPresets.dataset.tomorrow ? 'tomorrow' : 'pick_date';
        radios.find(radio => radio.value === initial).checked = true;
        dateLabel.hidden = initial !== 'pick_date';
        date.required = initial === 'pick_date';
        taskPresets.hidden = false;

        taskPresets.addEventListener('change', (event) => {
            if (!event.target.matches('input[type="radio"]')) return;
            const preset = event.target.value;
            dateLabel.hidden = preset !== 'pick_date';
            date.required = preset === 'pick_date';
            if (preset === 'anytime') date.value = '';
            if (preset === 'today' || preset === 'tomorrow') date.value = taskPresets.dataset[preset];
            if (preset === 'pick_date') date.focus();
        });
    }
}

const initializePlanEditors = () => {
    document.querySelectorAll('[data-plan-editor]').forEach(enhancePlanEditor);
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initializePlanEditors);
} else {
    initializePlanEditors();
}
