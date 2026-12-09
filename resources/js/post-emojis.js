document.querySelectorAll('[data-emoji-picker]').forEach((picker) => {
    const field = picker.closest('form')?.querySelector('textarea');
    if (!field) return;

    picker.hidden = false;
    picker.addEventListener('click', (event) => {
        const button = event.target.closest('[data-emoji]');
        if (!button || !picker.contains(button)) return;

        const emoji = button.dataset.emoji;
        const start = field.selectionStart;
        const end = field.selectionEnd;
        if (field.maxLength >= 0 && field.value.length - (end - start) + emoji.length > field.maxLength) {
            picker.open = false;
            field.focus();
            return;
        }
        field.setRangeText(emoji, start, end, 'end');
        field.dispatchEvent(new Event('input', { bubbles: true }));
        picker.open = false;
        field.focus();
    });
    picker.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            picker.open = false;
            picker.querySelector('summary').focus();
        }
    });
    document.addEventListener('click', (event) => {
        if (!picker.contains(event.target)) picker.open = false;
    });
});
