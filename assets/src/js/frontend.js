import '../scss/frontend.scss';

/**
 * AJAX submit for the payment-slip upload form on the order-received page.
 * See includes/Frontend/SlipUpload.php for the form markup and the
 * wp_ajax_slbp_upload_slip handler this posts to.
 */
function initSlipUpload() {
    const form = document.querySelector('.slbp-slip-upload__form');

    if (!form || typeof window.slbpFrontend === 'undefined') {
        return;
    }

    const status = form.querySelector('.slbp-slip-upload__status');
    const submitButton = form.querySelector('.slbp-slip-upload__submit');

    form.addEventListener('submit', async (event) => {
        event.preventDefault();

        submitButton.disabled = true;
        status.textContent = '';

        const formData = new FormData(form);
        formData.append('action', 'slbp_upload_slip');

        try {
            const response = await fetch(window.slbpFrontend.ajaxUrl, {
                method: 'POST',
                credentials: 'same-origin',
                body: formData,
            });

            const result = await response.json();

            if (result.success) {
                form.replaceWith(document.createTextNode(result.data.message));
            } else {
                status.textContent = result.data?.message || 'Something went wrong.';
                submitButton.disabled = false;
            }
        } catch (error) {
            status.textContent = 'Upload failed, please try again.';
            submitButton.disabled = false;
        }
    });
}

document.addEventListener('DOMContentLoaded', () => {
    initSlipUpload();
});
