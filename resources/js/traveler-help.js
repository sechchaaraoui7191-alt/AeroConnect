const helpButton = document.querySelector('[data-traveler-help]');
const helpDialog = document.getElementById('traveler-help-dialog');

if (helpButton && helpDialog) {
    helpButton.addEventListener('click', () => {
        if (!helpDialog.open) helpDialog.showModal();
    });
    helpDialog.querySelector('[data-close-dialog]')?.addEventListener('click', () => helpDialog.close());
    helpDialog.addEventListener('click', (event) => {
        if (event.target !== helpDialog) return;
        const bounds = helpDialog.getBoundingClientRect();
        if (event.clientX < bounds.left || event.clientX > bounds.right || event.clientY < bounds.top || event.clientY > bounds.bottom) helpDialog.close();
    });
}
