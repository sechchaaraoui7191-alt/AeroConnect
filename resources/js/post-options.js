document.addEventListener('click', (event) => {
    const trigger = event.target.closest('[data-post-options]');
    if (trigger) {
        const dialog = document.getElementById(trigger.dataset.postOptions);
        if (dialog && !dialog.open) dialog.showModal();
        return;
    }
    const close = event.target.closest('[data-close-post-options]');
    if (close) close.closest('dialog').close();
    if (event.target.matches('dialog.ps-options-dialog')) {
        const rect = event.target.getBoundingClientRect();
        if (event.clientX < rect.left || event.clientX > rect.right || event.clientY < rect.top || event.clientY > rect.bottom) event.target.close();
    }
});
