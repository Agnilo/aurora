(() => {
    const modal = document.querySelector('.motivation-overlay');
    if (!modal) return;
    const dialog = modal.querySelector('.motivation-dialog');
    const invitation = modal.querySelector('.motivation-invitation');
    const questionnaire = modal.querySelector('.motivation-questionnaire');
    const start = modal.querySelector('#motivation-start');

    start.addEventListener('click', event => {
        event.preventDefault();
        invitation.hidden = true;
        questionnaire.hidden = false;
        dialog.classList.add('is-questionnaire');
        modal.setAttribute('aria-labelledby', 'onb-heading');
        const heading = questionnaire.querySelector('#onb-question-title');
        if (heading) { heading.tabIndex = -1; heading.focus({ preventScroll: true }); }
    });

    if (!questionnaire.hidden) {
        const heading = questionnaire.querySelector('#onb-question-title');
        if (heading) { heading.tabIndex = -1; heading.focus({ preventScroll: true }); }
    } else {
        start.focus({ preventScroll: true });
    }

    modal.addEventListener('keydown', event => {
        if (event.key !== 'Tab') return;
        const focusable = [...modal.querySelectorAll('a[href], button:not([disabled]), input:not([disabled]), summary, [tabindex="0"]')]
            .filter(element => element.getClientRects().length && !element.closest('[hidden]'));
        if (!focusable.length) return;
        const first = focusable[0], last = focusable[focusable.length - 1];
        if (event.shiftKey && document.activeElement === first) { event.preventDefault(); last.focus(); }
        else if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first.focus(); }
    });
})();
