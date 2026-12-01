(() => {
    const initialise = () => {
        const form = document.getElementById('goal-form');
        if (!form || form.dataset.initialised) return;
        form.dataset.initialised = '1';

        const wrapper = form.querySelector('#milestones-wrapper');
        const milestoneTemplate = document.getElementById('milestone-template');
        const taskTemplate = document.getElementById('task-template');
        const nextIndex = (indexes) => Math.max(-1, ...indexes) + 1;
        let milestoneIndex = nextIndex(
            [...wrapper.querySelectorAll('.milestone-block')].map(block => Number(block.dataset.index))
        );
        const taskIndexes = new WeakMap();

        const instantiate = (template, replacements) => {
            let html = template.innerHTML;
            Object.entries(replacements).forEach(([key, value]) => {
                html = html.replaceAll(key, String(value));
            });
            const fragment = document.createElement('template');
            fragment.innerHTML = html.trim();
            return fragment.content.firstElementChild;
        };

        form.querySelector('#add-milestone').addEventListener('click', () => {
            const block = instantiate(milestoneTemplate, { '__MILESTONE_INDEX__': milestoneIndex++ });
            wrapper.appendChild(block);
            block.querySelector('input[type="text"]').focus();
        });

        form.addEventListener('click', (event) => {
            const button = event.target.closest('button');
            if (!button) return;

            if (button.classList.contains('add-task')) {
                const block = button.closest('.milestone-block');
                const tasks = block.querySelector('.tasks-wrapper');
                if (!taskIndexes.has(block)) {
                    const indexes = [...tasks.querySelectorAll('input[name$="[title]"]')].map(input => {
                        const match = input.name.match(/\[tasks\]\[(\d+)\]/);
                        return match ? Number(match[1]) : -1;
                    });
                    taskIndexes.set(block, nextIndex(indexes));
                }
                const index = taskIndexes.get(block);
                taskIndexes.set(block, index + 1);
                const task = instantiate(taskTemplate, {
                    '__MILESTONE_INDEX__': block.dataset.index,
                    '__TASK_INDEX__': index,
                });
                tasks.appendChild(task);
                task.querySelector('input[type="text"]').focus();
            }

            if (button.classList.contains('remove-task')) {
                const block = button.closest('.milestone-block');
                if (!taskIndexes.has(block)) {
                    const indexes = [...block.querySelectorAll('.tasks-wrapper input[name$="[title]"]')].map(input => {
                        const match = input.name.match(/\[tasks\]\[(\d+)\]/);
                        return match ? Number(match[1]) : -1;
                    });
                    taskIndexes.set(block, nextIndex(indexes));
                }
                button.closest('.task-block').remove();
                block.querySelector('.add-task').focus();
            }

            if (button.classList.contains('remove-milestone')) {
                button.closest('.milestone-block').remove();
                form.querySelector('#add-milestone').focus();
            }
        });
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initialise, { once: true });
    } else {
        initialise();
    }
})();
