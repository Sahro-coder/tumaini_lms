/**
 * Client-side helpers: confirmation dialogs and borrow/due date validation.
 */
document.addEventListener('DOMContentLoaded', () => {
    // Confirm destructive or state-changing actions
    document.querySelectorAll('form[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            const message = form.getAttribute('data-confirm') || 'Are you sure?';
            if (!window.confirm(message)) {
                event.preventDefault();
            }
        });
    });

    // Keep due_date >= borrow_date on the borrowing form
    const borrowInput = document.getElementById('borrow_date');
    const dueInput = document.getElementById('due_date');
    if (borrowInput && dueInput) {
        const syncMinDueDate = () => {
            dueInput.min = borrowInput.value;
            if (dueInput.value && dueInput.value < borrowInput.value) {
                dueInput.value = borrowInput.value;
            }
        };
        borrowInput.addEventListener('change', syncMinDueDate);
        syncMinDueDate();
    }
});
