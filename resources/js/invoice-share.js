// "Send on WhatsApp": the invoice PDF goes to the system share sheet, where WhatsApp is one tap away,
// so the admin never saves the file first. Where a browser cannot share files, the button opens the
// WhatsApp chat with a signed link to the PDF instead.
const ui = () => document.querySelector('.zad')?.ZadUI;

const canShareFiles = () => {
    try {
        return typeof navigator.canShare === 'function' && navigator.canShare({ files: [new File([], 'invoice.pdf', { type: 'application/pdf' })] });
    } catch {
        return false;
    }
};

document.addEventListener('click', async (event) => {
    const button = event.target.closest('[data-invoice-share]');

    if (!button) return;

    const { pdfUrl, fileName, whatsappUrl, message, busyText, errorText } = button.dataset;

    // Decided before any await, so the new window is still inside the click that asked for it.
    if (!canShareFiles()) {
        window.open(whatsappUrl, '_blank', 'noopener');

        return;
    }

    const label = button.querySelector('span');
    const idleText = label?.textContent;

    button.disabled = true;
    if (label) label.textContent = busyText;

    try {
        const response = await fetch(pdfUrl, { credentials: 'same-origin' });

        if (!response.ok) throw new Error(String(response.status));

        await navigator.share({ files: [new File([await response.blob()], fileName, { type: 'application/pdf' })], title: fileName, text: message });
    } catch (error) {
        // Closing the share sheet is a choice, not a failure.
        if (error?.name !== 'AbortError') ui()?.toast(errorText, { severity: 'danger' });
    } finally {
        button.disabled = false;
        if (label) label.textContent = idleText;
    }
});
