(() => {
    'use strict';

    const form = document.querySelector('[data-program-create]');
    if (!form) return;

    const groups = form.querySelector('[data-program-groups]');
    const groupTemplate = document.querySelector('#program-group-template');
    const courseTemplate = document.querySelector('#program-course-template');
    if (!groups || !groupTemplate || !courseTemplate) {
        throw new Error('Program requirement templates are missing.');
    }

    const addGroup = () => {
        const index = Math.max(0, ...Array.from(groups.querySelectorAll('[data-group-index]'),
            (group) => Number(group.dataset.groupIndex) + 1));
        const template = groupTemplate.innerHTML
            .replaceAll('__GROUP__', String(index))
            .replaceAll('__COURSE__', '0');
        groups.insertAdjacentHTML('beforeend', template);
    };

    const addCourse = (group) => {
        const courseList = group.querySelector('[data-program-courses]');
        if (!courseList) throw new Error('The course list is missing from a requirement group.');
        const groupIndex = group.dataset.groupIndex;
        const courseIndex = courseList.children.length;
        courseList.insertAdjacentHTML('beforeend', courseTemplate.innerHTML
            .replaceAll('__GROUP__', groupIndex)
            .replaceAll('__COURSE__', String(courseIndex)));
    };

    form.addEventListener('click', (event) => {
        const button = event.target.closest('button');
        if (!button) return;

        if (button.matches('[data-add-group]')) {
            addGroup();
        } else if (button.matches('[data-remove-group]')) {
            button.closest('[data-program-group]')?.remove();
        } else if (button.matches('[data-add-course]')) {
            const group = button.closest('[data-program-group]');
            if (!group) throw new Error('The requirement group could not be found.');
            addCourse(group);
        } else if (button.matches('[data-remove-course]')) {
            button.closest('[data-program-course]')?.remove();
        }
    });
})();
