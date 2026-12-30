(() => {
    'use strict';

    const form = document.querySelector('form[data-program-management]');
    const host = document.querySelector('[data-program-update-requirements]');
    const options = document.querySelector('#program-update-course-options');
    if (!form || !host || !options) return;

    const requirementsInput = form.querySelector('input[name="requirements"]');
    const coursesInput = form.querySelector('input[name="course_refs"]');
    if (!requirementsInput || !coursesInput) {
        throw new Error('Program update data fields are missing.');
    }

    let courseOptions;
    try {
        courseOptions = JSON.parse(options.textContent);
    } catch (error) {
        throw new Error('The program course options are invalid.', { cause: error });
    }

    const createEditor = (labelText, value) => {
        const label = document.createElement('label');
        label.textContent = labelText;
        const textarea = document.createElement('textarea');
        textarea.rows = 14;
        textarea.spellcheck = false;
        textarea.value = JSON.stringify(value, null, 2);
        label.append(textarea);
        host.append(label);
        return textarea;
    };

    const requirementsEditor = createEditor('Reviewed requirement definition (JSON)', JSON.parse(requirementsInput.value));
    const coursesEditor = createEditor('Explicit course associations (JSON)', JSON.parse(coursesInput.value));
    const note = document.createElement('p');
    note.className = 'program-update-search';
    note.textContent = `${courseOptions.courses.length} reviewed courses and ${courseOptions.departments.length} departments are available. Changes must match an approved update.`;
    host.append(note);

    form.addEventListener('submit', (event) => {
        try {
            const requirements = JSON.parse(requirementsEditor.value);
            const courses = JSON.parse(coursesEditor.value);
            if (!requirements || Array.isArray(requirements) || typeof requirements !== 'object'
                || !courses || Array.isArray(courses) || typeof courses !== 'object') {
                throw new Error('Both values must be JSON objects.');
            }
            requirementsInput.value = JSON.stringify(requirements);
            coursesInput.value = JSON.stringify(courses);
        } catch (error) {
            event.preventDefault();
            let alert = host.querySelector('[role="alert"]');
            if (!alert) {
                alert = document.createElement('p');
                alert.setAttribute('role', 'alert');
                host.prepend(alert);
            }
            alert.textContent = `Enter valid JSON for both fields. ${error.message}`;
        }
    });
})();
