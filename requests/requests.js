document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-request-form]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (!form.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
            }
            form.classList.add('was-validated');
        });
    });

    document.querySelectorAll('form[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (!window.confirm(form.dataset.confirm)) event.preventDefault();
        });
    });
    document.querySelectorAll('[data-listing-select]').forEach((select) => {
        const form = select.closest('form');
        const title = form.querySelector('[data-listing-title]');
        const quantityText = form.querySelector('[data-listing-quantity]');
        const location = form.querySelector('[data-listing-location]');
        const expiry = form.querySelector('[data-listing-expiry]');
        const quantityInput = form.querySelector('#quantity_requested');

        const updateListingDetails = () => {
            const option = select.options[select.selectedIndex];
            if (!option || !option.dataset.title) {
                title.textContent = '';
                quantityText.textContent = '';
                location.textContent = '';
                expiry.textContent = '';
                quantityInput.removeAttribute('max');
                return;
            }
            title.textContent = option.dataset.title;
            quantityText.textContent = `Listing quantity: ${option.dataset.quantity}`;
            location.textContent = `Pickup location: ${option.dataset.address}, ${option.dataset.district}`;
            expiry.textContent = `Expires: ${option.dataset.expiry}`;
            quantityInput.max = option.dataset.quantity;
        };

        select.addEventListener('change', updateListingDetails);
        updateListingDetails();
    });
});

