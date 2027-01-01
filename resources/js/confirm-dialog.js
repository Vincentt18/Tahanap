const dialog = document.querySelector('[data-confirm-dialog]');

/**
 * Shows the site's own dialog instead of the browser's, and answers true only when the person agrees.
 */
export const ask = ({ title, text = '', action = null, isDanger = false }) => new Promise((resolve) => {
    const [heading, details, back, accept] = ['title', 'text', 'back', 'accept'].map((part) => dialog.querySelector(`[data-confirm-${part}]`));
    heading.textContent = title;
    details.textContent = text;
    details.hidden = text === '';
    back.classList.toggle('hidden', action === null);
    accept.textContent = action ?? accept.dataset.okLabel;
    accept.classList.toggle('btn-danger', isDanger);
    accept.classList.toggle('btn-main', !isDanger);

    dialog.returnValue = '';
    dialog.addEventListener('close', () => resolve(dialog.returnValue === 'yes'), { once: true });
    dialog.showModal();
});

dialog?.addEventListener('click', (event) => {
    if (event.target === dialog) {
        dialog.close();
    }
});

/**
 * Forms with data-confirm ask first. The question becomes the heading, and what follows it the explanation.
 */
let confirmedForm = null;
document.addEventListener('submit', async (event) => {
    const form = event.target;
    const message = form.dataset.confirm;
    if (!message || event.defaultPrevented) {
        return;
    }
    if (form === confirmedForm) {
        confirmedForm = null;

        return;
    }

    event.preventDefault();
    const button = event.submitter ?? form.querySelector('[type="submit"]');
    const [, title, text] = message.match(/^(.*?\?)\s*(.*)$/s) ?? [null, message, ''];
    const isDanger = button?.matches('.btn-danger, [class*="text-danger"]') ?? false;

    if (await ask({ title, text, action: button?.textContent.trim() ?? '', isDanger })) {
        confirmedForm = form;
        form.requestSubmit(event.submitter);
        confirmedForm = null;
    }
});
