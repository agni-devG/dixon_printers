document.addEventListener('DOMContentLoaded', function () {
    var statusNode = document.getElementById('form-status-message');
    if (!statusNode) {
        return;
    }

    var params = new URLSearchParams(window.location.search);
    var status = params.get('status');

    if (status === 'error') {
        statusNode.textContent = 'There was a problem with your submission. Please check all fields and try again.';
        statusNode.classList.add('is-error');
        statusNode.hidden = false;
    } else if (status === 'saved') {
        statusNode.textContent = 'Your request was saved, but we could not send it right now. Please try again in a moment.';
        statusNode.classList.add('is-error');
        statusNode.hidden = false;
    }
});
