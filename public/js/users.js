document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('users-form');
    const selectAll = document.getElementById('select-all');
    const checkboxes = Array.from(
        document.querySelectorAll('.user-checkbox')
    );
    const selectedCount = document.getElementById('selected-count');

    if (!form) {
        return;
    }

    const updateSelectedCount = () => {
        const selected = checkboxes.filter(
            checkbox => checkbox.checked
        );

        if (selectedCount) {
            selectedCount.textContent =
                selected.length === 0
                    ? 'No users selected'
                    : `${selected.length} user(s) selected`;
        }

        if (selectAll) {
            selectAll.checked =
                checkboxes.length > 0 &&
                selected.length === checkboxes.length;

            selectAll.indeterminate =
                selected.length > 0 &&
                selected.length < checkboxes.length;
        }
    };

    if (selectAll) {
        selectAll.addEventListener('change', () => {
            checkboxes.forEach(checkbox => {
                checkbox.checked = selectAll.checked;
            });

            updateSelectedCount();
        });
    }

    checkboxes.forEach(checkbox => {
        checkbox.addEventListener(
            'change',
            updateSelectedCount
        );
    });

    form.addEventListener('submit', event => {
        const submitter = event.submitter;
        if (!submitter) return;

        const action = submitter.value;
        if (action === 'delete_unverified') return;

        const selected = checkboxes.filter(cb => cb.checked);
        if (selected.length > 0) return;
        event.preventDefault();

        let message = document.getElementById('selection-error');
        if (!message) {
            message = document.createElement('div');
            message.id = 'selection-error';
            message.className = 'alert alert-warning mt-3';
            message.textContent = 'Select at least one user.';
            form.prepend(message);
        }

        message.scrollIntoView({ behavior: 'smooth', block: 'center' });
    });

    updateSelectedCount();
});
