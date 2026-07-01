import '../scss/admin.scss';

/**
 * Tab switching without a page reload. All tab panels already exist in the
 * DOM (see includes/Admin/SettingsPage.php) so this is purely visual — the
 * underlying form still submits every field regardless of which tab is
 * showing.
 */
function initTabs() {
    const nav = document.querySelector('.slbp-settings__nav');

    if (!nav) {
        return;
    }

    nav.addEventListener('click', (event) => {
        const link = event.target.closest('a[data-tab]');

        if (!link) {
            return;
        }

        event.preventDefault();

        const tabId = link.dataset.tab;

        nav.querySelectorAll('a[data-tab]').forEach((tab) => {
            tab.classList.toggle('nav-tab-active', tab === link);
        });

        document.querySelectorAll('.slbp-settings__tab-panel').forEach((panel) => {
            panel.style.display = panel.dataset.tab === tabId ? '' : 'none';
        });

        window.history.replaceState(null, '', link.getAttribute('href'));
    });
}

/**
 * Media library uploader for a bank's custom logo. Populates the hidden
 * input the settings form submits, plus updates the preview in place.
 */
function initLogoUploads() {
    document.querySelectorAll('.slbp-logo-upload').forEach((button) => {
        button.addEventListener('click', (event) => {
            event.preventDefault();

            if (typeof window.wp === 'undefined' || !window.wp.media) {
                return;
            }

            const targetInput = document.querySelector(button.dataset.target);

            if (!targetInput) {
                return;
            }

            const frame = window.wp.media({
                title: button.textContent.trim(),
                multiple: false,
                library: { type: 'image' },
            });

            frame.on('select', () => {
                const attachment = frame.state().get('selection').first().toJSON();

                targetInput.value = attachment.url;

                const preview = button
                    .closest('.slbp-bank-card')
                    ?.querySelector('.slbp-bank-card__logo-preview');

                if (preview) {
                    preview.innerHTML = `<img src="${attachment.url}" alt="" />`;
                }
            });

            frame.open();
        });
    });
}

document.addEventListener('DOMContentLoaded', () => {
    initTabs();
    initLogoUploads();
});
