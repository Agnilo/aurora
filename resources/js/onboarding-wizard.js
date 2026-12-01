(() => {
    const form = document.getElementById('onb-form');
    if (!form) return;
    const steps = [...form.querySelectorAll('[data-step]')];
    if (!steps.length) return;
    const intro = document.getElementById('onb-intro'), start = document.getElementById('onb-start');
    const title = document.getElementById('onb-question-title'), dots = document.getElementById('onb-dots');
    const back = document.getElementById('onb-back'), next = document.getElementById('onb-next'), submit = document.getElementById('onb-submit'), error = document.getElementById('onb-error');
    let current = steps.find(step => step.querySelector('.onb-error')) || steps[0], timer;
    const cancel = () => { clearTimeout(timer); timer = null; };
    const activeSteps = () => { const hidden = form.querySelector('[name="answers[gamification_level]"]:checked')?.value === 'hidden'; return steps.filter(step => { const excluded = hidden && step.hasAttribute('data-dependent'); step.querySelectorAll('input').forEach(input => input.disabled = excluded); return !excluded; }); };
    const answered = step => !!step.querySelector('input:checked');
    function render(focus = false) {
        const active = activeSteps(); if (!active.includes(current)) current = active[0]; const index = active.indexOf(current);
        steps.forEach(step => { step.hidden = step !== current; });
        title.textContent = current.dataset.title; title.hidden = false; dots.hidden = false;
        dots.replaceChildren(...active.map((step, i) => { const dot = document.createElement('li'); dot.className = (answered(step) ? 'is-complete ' : '') + (i === index ? 'is-current' : ''); if (i === index) dot.setAttribute('aria-current', 'step'); return dot; }));
        back.hidden = index === 0; next.hidden = index === active.length - 1; submit.hidden = index !== active.length - 1; error.hidden = true;
        if (focus) { current.tabIndex = -1; current.focus({ preventScroll: true }); }
    }
    function advance() { cancel(); if (!answered(current)) { error.hidden = false; current.querySelector('input')?.focus(); return; } const a = activeSteps(), i = a.indexOf(current); if (i < a.length - 1) { current = a[i + 1]; render(true); } }
    form.classList.add('onb-wizard');
    if (intro) { form.hidden = true; start.addEventListener('click', () => { intro.hidden = true; form.hidden = false; render(true); }); } else render();
    next.addEventListener('click', advance);
    back.addEventListener('click', () => { cancel(); const a = activeSteps(), i = a.indexOf(current); if (i > 0) { current = a[i - 1]; render(true); } });
    form.addEventListener('change', e => {
        cancel(); const input = e.target;
        if (input.name === 'answers[priority_categories][]' && input.checked) form.querySelectorAll('[name="answers[priority_categories][]"]').forEach(other => { if (other !== input && (input.value === 'none' || other.value === 'none')) other.checked = false; });
        render();
        if (input.type === 'radio' && input.checked && current.contains(input) && activeSteps().indexOf(current) < activeSteps().length - 1) { const source = current; timer = setTimeout(() => { if (source === current) advance(); }, 2000); }
    });
    form.querySelectorAll('.onb-info').forEach(info => { info.addEventListener('pointerenter', e => { cancel(); if (e.pointerType === 'mouse') info.open = true; }); info.addEventListener('pointerleave', e => { if (e.pointerType === 'mouse') info.open = false; }); info.addEventListener('toggle', () => { if (info.open) cancel(); }); });
    form.addEventListener('submit', e => { cancel(); const missing = activeSteps().find(step => !answered(step)); if (missing) { e.preventDefault(); current = missing; render(true); error.hidden = false; current.querySelector('input')?.focus(); } else { submit.disabled = true; } });
    window.addEventListener('pagehide', cancel);
})();
