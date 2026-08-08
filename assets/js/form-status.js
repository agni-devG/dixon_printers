document.addEventListener('DOMContentLoaded', function () {
    console.log('[Quote Form] form-status.js loaded');

    var statusNode = document.getElementById('form-status-message');
    var form = document.getElementById('quote-form');
    var waitOverlay = null;

    function createWaitOverlay() {
        if (waitOverlay) {
            return waitOverlay;
        }

        waitOverlay = document.createElement('div');
        waitOverlay.className = 'form-wait-overlay';
        waitOverlay.hidden = true;
        waitOverlay.setAttribute('role', 'alertdialog');
        waitOverlay.setAttribute('aria-live', 'assertive');
        waitOverlay.innerHTML = '<div class="form-wait-dialog"><div class="form-wait-spinner" aria-hidden="true"></div><p>Please wait a moment. We are sending your request.</p></div>';
        document.body.appendChild(waitOverlay);

        return waitOverlay;
    }

    function setFormBusy(isBusy) {
        var overlay = createWaitOverlay();
        var submitButton = form ? form.querySelector('button[type="submit"]') : null;
        var fieldNodes = form ? form.querySelectorAll('input, select, textarea, button') : [];

        if (isBusy) {
            overlay.hidden = false;
            overlay.classList.add('is-active');
            document.body.classList.add('is-form-busy');

            fieldNodes.forEach(function (fieldNode) {
                if (fieldNode !== submitButton && !fieldNode.hasAttribute('data-keep-enabled')) {
                    fieldNode.disabled = true;
                }
            });

            if (submitButton) {
                submitButton.textContent = 'Please wait...';
            }

            if (form) {
                form.setAttribute('aria-busy', 'true');
            }

            return;
        }

        overlay.classList.remove('is-active');
        overlay.hidden = true;
        document.body.classList.remove('is-form-busy');

        fieldNodes.forEach(function (fieldNode) {
            fieldNode.disabled = false;
        });

        if (submitButton) {
            submitButton.textContent = 'Get your Free Quote';
        }

        if (form) {
            form.removeAttribute('aria-busy');
        }
    }

    if (statusNode) {
        var params = new URLSearchParams(window.location.search);
        var status = params.get('status');
        var reason = params.get('reason');

        if (status === 'error') {
            var errorMessage = 'There was a problem with your submission. Please check all fields and try again.';

            if (reason === 'name') {
                errorMessage = 'Please enter your name.';
            } else if (reason === 'whatsapp') {
                errorMessage = 'Please enter a valid WhatsApp number.';
            } else if (reason === 'designs') {
                errorMessage = 'Please select whether you have the designs.';
            } else if (reason === 'quantity') {
                errorMessage = 'Please enter a valid quantity (numbers only).';
            }

            statusNode.textContent = errorMessage;
            statusNode.classList.add('is-error');
            statusNode.hidden = false;
        } else if (status === 'sent') {
            statusNode.textContent = 'Your request was sent successfully. We will reach out to you shortly.';
            statusNode.classList.add('is-success');
            statusNode.hidden = false;
        } else if (status === 'saved') {
            statusNode.textContent = 'Your request was saved, but we could not send it right now. Please try again in a moment.';
            statusNode.classList.add('is-error');
            statusNode.hidden = false;
        }
    }

    if (!form) {
        return;
    }

    form.addEventListener('submit', async function (event) {
        event.preventDefault();

        var formData = new FormData(form);
        var payload = Object.fromEntries(formData.entries());
        setFormBusy(true);

        console.groupCollapsed('[Quote Form] Submit intercepted');
        console.log('Action:', form.action);
        console.log('Method:', form.method);
        console.log('Payload:', payload);

        try {
            console.log('[Quote Form] Sending request...');

            var response = await fetch(form.action, {
                method: (form.method || 'POST').toUpperCase(),
                body: formData,
                credentials: 'same-origin',
                redirect: 'follow'
            });

            console.log('[Quote Form] Response status:', response.status, response.statusText);
            console.log('[Quote Form] Response URL:', response.url);
            console.log('[Quote Form] Redirected:', response.redirected);

            var responseText = await response.text();
            console.log('[Quote Form] Response preview:', responseText.slice(0, 500));
            console.groupEnd();

            if (response.url) {
                window.location.href = response.url;
                return;
            }

            console.warn('[Quote Form] No final URL returned by the server.');
            setFormBusy(false);
        } catch (error) {
            console.error('[Quote Form] Submit failed:', error);
            console.groupEnd();
            setFormBusy(false);
        }
    });
});
