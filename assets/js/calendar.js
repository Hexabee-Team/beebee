
document.addEventListener("DOMContentLoaded", function () {

    const datePickerButton = document.getElementById("datePickerButton");
    const datePickerPopup = document.getElementById("datePickerPopup");
    const selectedDateText = document.getElementById("selectedDate");
    const eventDateInput = document.getElementById("eventDate");

    const monthTitle = document.getElementById("datePickerMonth");
    const daysContainer = document.getElementById("datePickerDays");

    const previousMonthButton = document.getElementById("previousMonth");
    const nextMonthButton = document.getElementById("nextMonth");

    const todayButton = document.getElementById("todayDate");
    const clearButton = document.getElementById("clearDate");

    const eventForm = document.getElementById("eventForm");

    if (!datePickerButton) {
        return;
    }

    const today = new Date();

    let selectedDate = new Date(
        today.getFullYear(),
        today.getMonth(),
        today.getDate()
    );

    let displayedMonth = new Date(
        today.getFullYear(),
        today.getMonth(),
        1
    );

    const monthNames = [
        "January", "February", "March", "April",
        "May", "June", "July", "August",
        "September", "October", "November", "December"
    ];


    // Date format for PHP
    function formatDate(date) {

        const year = date.getFullYear();
        const month = String(date.getMonth() + 1).padStart(2, "0");
        const day = String(date.getDate()).padStart(2, "0");

        return `${year}-${month}-${day}`;
    }


    // Date format for display
    function displayDate(date) {

        const day = String(date.getDate()).padStart(2, "0");
        const month = String(date.getMonth() + 1).padStart(2, "0");
        const year = date.getFullYear();

        return `${day}/${month}/${year}`;
    }


    // Select date
    function selectDate(date) {

        selectedDate = new Date(
            date.getFullYear(),
            date.getMonth(),
            date.getDate()
        );

        eventDateInput.value = formatDate(selectedDate);

        selectedDateText.textContent = displayDate(selectedDate);

        displayedMonth = new Date(
            selectedDate.getFullYear(),
            selectedDate.getMonth(),
            1
        );

        renderCalendar();

        datePickerPopup.classList.remove("show");
        datePickerButton.classList.remove("active");
    }


    // Display calendar
    function renderCalendar() {

        const year = displayedMonth.getFullYear();
        const month = displayedMonth.getMonth();

        monthTitle.textContent = `${monthNames[month]} ${year}`;

        daysContainer.innerHTML = "";

        const firstDay = new Date(year, month, 1);

        const startDay = (firstDay.getDay() + 6) % 7;

        const calendarStart = new Date(year, month, 1 - startDay);

        for (let i = 0; i < 42; i++) {

            const date = new Date(
                calendarStart.getFullYear(),
                calendarStart.getMonth(),
                calendarStart.getDate() + i
            );

            const button = document.createElement("button");

            button.type = "button";
            button.className = "date-picker-day";
            button.textContent = date.getDate();

            // Days from other months
            if (date.getMonth() !== month) {
                button.classList.add("other-month");
            }

            // Today's date
            if (formatDate(date) === formatDate(today)) {
                button.classList.add("today");
            }

            // Selected date
            if (
                selectedDate &&
                formatDate(date) === formatDate(selectedDate)
            ) {
                button.classList.add("selected");
            }

            button.addEventListener("click", function () {
                selectDate(date);
            });

            daysContainer.appendChild(button);
        }
    }


    // Open and close date picker
    datePickerButton.addEventListener("click", function () {

        datePickerPopup.classList.toggle("show");
        datePickerButton.classList.toggle("active");

    });


    // Previous month
    previousMonthButton.addEventListener("click", function () {

        displayedMonth.setMonth(displayedMonth.getMonth() - 1);

        renderCalendar();

    });


    // Next month
    nextMonthButton.addEventListener("click", function () {

        displayedMonth.setMonth(displayedMonth.getMonth() + 1);

        renderCalendar();

    });


    // Select today
    todayButton.addEventListener("click", function () {

        selectDate(today);

    });


    // Clear selected date
    clearButton.addEventListener("click", function () {

        selectedDate = null;

        eventDateInput.value = "";

        selectedDateText.textContent = "Select date";

        renderCalendar();

        datePickerPopup.classList.remove("show");
        datePickerButton.classList.remove("active");

    });


    // Close when clicking outside
    document.addEventListener("click", function (event) {

        if (!event.target.closest(".date-picker")) {

            datePickerPopup.classList.remove("show");
            datePickerButton.classList.remove("active");

        }

    });


    // Close with Escape
    document.addEventListener("keydown", function (event) {

        if (event.key === "Escape") {

            datePickerPopup.classList.remove("show");
            datePickerButton.classList.remove("active");

        }

    });


    // Check date before submitting
    eventForm.addEventListener("submit", function (event) {

        if (!eventDateInput.value) {

            event.preventDefault();

            datePickerPopup.classList.add("show");
            datePickerButton.classList.add("active");

        }

    });


    // Set today's date by default
    selectDate(today);

});
