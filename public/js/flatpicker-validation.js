
// Initialize Flatpickr for the "from" date
const fromDatePicker = flatpickr("#from_date", {
    // minDate: "today",
    dateFormat: "d/m/Y",
    onChange: updateToDateMin // Call updateToDateMin on change
});

// Initialize Flatpickr for the "to" date
const toDatePicker = flatpickr("#to_date", {
    minDate: "today",
    dateFormat: "d/m/Y",
    onChange: checkDates // Call checkDates on change
});

function updateToDateMin(selectedDates) {
    if (selectedDates.length > 0) {
        // Get the selected date (start date)
        const startDate = selectedDates[0];
        // Set the minimum date for the "to" date to the day after the selected start date
        toDatePicker.set('minDate', new Date(startDate.getTime() + 24 * 60 * 60 * 1000)); // +1 day
        toDatePicker.clear(); // Clear the "to" date input
    }
}

function checkDates() {
    const fromDateInput = document.getElementById("from_date");
    const toDateInput = document.getElementById("to_date");

    const fromDate = new Date(fromDateInput.value);
    const toDate = new Date(toDateInput.value);

    // Validate that the end date is greater than the start date
    if (fromDate && toDate && fromDate >= toDate) {
        alert("The end date must be greater than the start date.");
        toDateInput.value = ''; // Clear the to date input
    }
}
