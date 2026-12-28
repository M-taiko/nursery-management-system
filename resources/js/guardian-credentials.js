// A guardian's credentials are shown once, after the redirect that created the account or reset
// its password: the dialog opens on arrival, and the password can be copied in one keystroke.
const mountGuardianCredentials = () => {
    const mask = document.getElementById('dlg-guardian-credentials');

    if (!mask) return;

    document.querySelector('.zad')?.ZadUI?.dialog.open(mask);

    document.addEventListener('click', async (event) => {
        const button = event.target.closest('[data-copy-password]');

        if (!button) return;

        await navigator.clipboard.writeText(button.dataset.copyPassword);
        document.querySelector('.zad')?.ZadUI?.toast(button.dataset.copiedText, { severity: 'success' });
    });
};

document.addEventListener('DOMContentLoaded', mountGuardianCredentials);
