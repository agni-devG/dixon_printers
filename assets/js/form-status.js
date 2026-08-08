document.addEventListener('DOMContentLoaded', function () {
    console.log('[Quote Form] form-status.js loaded');

    var statusNode = document.getElementById('form-status-message');
    var form = document.getElementById('quote-form');

    if (statusNode) {
        var params = new URLSearchParams(window.location.search);
        var status = params.get('status');

        if (status === 'error') {
            statusNode.textContent = 'There was a problem with your submission. Please check all fields and try again.';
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
        } catch (error) {
            console.error('[Quote Form] Submit failed:', error);
            console.groupEnd();
        }
    });
});
