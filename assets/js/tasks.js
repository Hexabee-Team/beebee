(() => {
    const i18n = (window.HEXABEE_TASK_DATA && window.HEXABEE_TASK_DATA.i18n) || {};
    const modal = document.querySelector('[data-task-modal]');
    const openButtons = document.querySelectorAll('[data-open-task]');
    const closeButtons = document.querySelectorAll('[data-close-task]');


    /* create mdoal */
    function openModal() {
        if (!modal) return;
        modal.classList.add('is-open');
        const title = modal.querySelector('input[name="title"]');
        if (title) {
            title.focus();
        }
    }


    /* close modal */

    function closeModal() {
        if (modal) {
            modal.classList.remove('is-open');
        }
    }


    openButtons.forEach(button => {
        button.addEventListener('click', openModal);
    });


    closeButtons.forEach(button => {
        button.addEventListener('click', closeModal);
    });


    if (modal) {
        modal.addEventListener('click', event => {
            if (event.target === modal) {
                closeModal();
            }

        });

    }


    /* auto status update */
    document.querySelectorAll('[data-auto-submit]').forEach(select => {
        select.addEventListener('change', () => {
            select.form.submit();

        });

    });


    /* delete confirmation */
    document.querySelectorAll('[data-confirm-delete]').forEach(form => {
        form.addEventListener('submit', event => {
            const confirmed = window.confirm(
                i18n.delete_confirm || 'Delete this task? This action cannot be undone.'
            );
            if (!confirmed) {
                event.preventDefault();
            }
        });
    });

    const data = window.HEXABEE_TASK_DATA || {
        members: {},
        projects: {}
    };

    const teamSelect = document.querySelector('[data-team-select]');
    const projectSelect = document.querySelector('[data-project-select]');
    const assigneeSelect = document.querySelector('[data-assignee-select]');


    function fillSelect(select, items, placeholder) {

        if (!select) return;
        select.innerHTML = '';
        const empty = document.createElement('option');
        empty.value = '0';
        empty.textContent = placeholder;
        select.appendChild(empty);


        items.forEach(item => {
            const option = document.createElement('option');
            option.value = String(item.id);
            option.textContent = item.name;

            select.appendChild(option);

        });

    }
    function updateTeamOptions() {

        if (!teamSelect) return;

        const id = teamSelect.value;

        fillSelect(
            projectSelect,
            data.projects?.[id] || [],
            i18n.no_project || 'No project'
        );

        fillSelect(
            assigneeSelect,
            data.members?.[id] || [],
            i18n.unassigned || 'Unassigned'
        );

    }


    if (teamSelect) {

        teamSelect.addEventListener('change', updateTeamOptions);

        updateTeamOptions();

    }

/* custom date picker */

const taskDateButton = document.getElementById('taskDateButton');
const taskDatePopup = document.getElementById('taskDatePopup');
const taskDateInput = document.getElementById('taskDueDate');
const taskSelectedDate = document.getElementById('taskSelectedDate');
const taskDateMonth = document.getElementById('taskDateMonth');
const taskDateDays = document.getElementById('taskDateDays');

if (taskDateButton && taskDatePopup) {
    const today = new Date();

    let selectedDate = null;

    let displayedMonth = new Date(
        today.getFullYear(),
        today.getMonth(),
        1
    );

    const monthNames = i18n.months || [
        'January', 'February', 'March', 'April',
        'May', 'June', 'July', 'August',
        'September', 'October', 'November', 'December'
    ];

    function formatTaskDate(date) {
        const year = date.getFullYear();
        const month = String(date.getMonth() + 1).padStart(2, '0');
        const day = String(date.getDate()).padStart(2, '0');

        return `${year}-${month}-${day}`;
    }

    function displayTaskDate(date) {
        const day = String(date.getDate()).padStart(2, '0');
        const month = String(date.getMonth() + 1).padStart(2, '0');
        const year = date.getFullYear();

        return `${day}/${month}/${year}`;
    }

    function renderTaskCalendar() {
        const year = displayedMonth.getFullYear();
        const month = displayedMonth.getMonth();

        taskDateMonth.textContent = `${monthNames[month]} ${year}`;
        taskDateDays.innerHTML = '';

        const firstDay = new Date(year, month, 1);
        const startDay = (firstDay.getDay() + 6) % 7;

        const calendarStart = new Date(year, month, 1 - startDay);

        for (let i = 0; i < 42; i++) {
            const date = new Date(
                calendarStart.getFullYear(),
                calendarStart.getMonth(),
                calendarStart.getDate() + i
            );

            const button = document.createElement('button');

            button.type = 'button';
            button.className = 'date-picker-day';
            button.textContent = date.getDate();

            if (date.getMonth() !== month) {
                button.classList.add('other-month');
            }

            if (formatTaskDate(date) === formatTaskDate(today)) {
                button.classList.add('today');
            }

            if (
                selectedDate &&
                formatTaskDate(date) === formatTaskDate(selectedDate)
            ) {
                button.classList.add('selected');
            }

            button.addEventListener('click', () => {
                selectedDate = new Date(
                    date.getFullYear(),
                    date.getMonth(),
                    date.getDate()
                );

                taskDateInput.value = formatTaskDate(selectedDate);
                taskSelectedDate.textContent = displayTaskDate(selectedDate);

                displayedMonth = new Date(
                    selectedDate.getFullYear(),
                    selectedDate.getMonth(),
                    1
                );

                renderTaskCalendar();
                closeTaskCalendar();
            });

            taskDateDays.appendChild(button);
        }
    }

    function closeTaskCalendar() {
        taskDatePopup.classList.remove('show');
        taskDateButton.classList.remove('active');
    }

    taskDateButton.addEventListener('click', event => {
        event.stopPropagation();

        taskDatePopup.classList.toggle('show');
        taskDateButton.classList.toggle('active');

        renderTaskCalendar();
    });

    document.getElementById('taskPreviousMonth').addEventListener('click', () => {
        displayedMonth.setMonth(displayedMonth.getMonth() - 1);
        renderTaskCalendar();
    });

    document.getElementById('taskNextMonth').addEventListener('click', () => {
        displayedMonth.setMonth(displayedMonth.getMonth() + 1);
        renderTaskCalendar();
    });

    document.getElementById('taskTodayDate').addEventListener('click', () => {
        selectedDate = new Date(
            today.getFullYear(),
            today.getMonth(),
            today.getDate()
        );

        taskDateInput.value = formatTaskDate(selectedDate);
        taskSelectedDate.textContent = displayTaskDate(selectedDate);

        displayedMonth = new Date(
            today.getFullYear(),
            today.getMonth(),
            1
        );

        renderTaskCalendar();
        closeTaskCalendar();
    });

    document.getElementById('taskClearDate').addEventListener('click', () => {
        selectedDate = null;
        taskDateInput.value = '';
        taskSelectedDate.textContent = i18n.select_date || 'Select date';

        renderTaskCalendar();
        closeTaskCalendar();
    });

    document.addEventListener('click', event => {
        if (!event.target.closest('.task-date-picker')) {
            closeTaskCalendar();
        }
    });

    renderTaskCalendar();
}
    /* escape key */

    document.addEventListener('keydown', event => {

        if (event.key === 'Escape') {
            closeModal();
        }

    });

})();
