export function installAuth() {
    for (const field of document.querySelectorAll('[data-username-url]')) {
        field.addEventListener('blur', async () => {
            const feedback = field.form.querySelector('[data-username-feedback]');
            const value = field.value;
            feedback.textContent = '';
            if (!field.validity.valid) return;
            const url = new URL(field.dataset.usernameUrl);
            url.searchParams.set('username',value);
            try {
                const response = await fetch(url,{headers:{Accept:'application/json'}});
                if (!response.ok) return;
                const result = await response.json();
                if (field.value === value) feedback.textContent = result.available ? 'Username available.' : 'Choose another username.';
            } catch {}
        });
    }
    const dialog = document.querySelector('#auth');
    if (!dialog || typeof dialog.showModal !== 'function') return;
    let origin = null;
    let returnTo = null;
    document.addEventListener('click', event => {
        const link = event.target.closest('[data-auth]');
        if (!link || event.ctrlKey || event.metaKey || event.shiftKey) return;
        event.preventDefault();
        if (!dialog.open) {
            origin = link;
            returnTo = link.dataset.returnTo || link.closest('[data-entry-url]')?.dataset.entryUrl
                || new URL(link.href).searchParams.get('return_to') || location.pathname;
            document.querySelector('#detail[open]')?.close();
        }
        const mode = link.dataset.auth;
        for (const panel of dialog.querySelectorAll('[data-panel]')) {
            panel.hidden = panel.dataset.panel !== mode;
        }
        for (const field of dialog.querySelectorAll('[name=return_to]')) {
            const dest = new URL(returnTo, location.origin);
            field.value = dest.pathname + dest.search;
        }
        if (!dialog.open) dialog.showModal();
        dialog.querySelector('[data-panel]:not([hidden]) :is(input:not([type=hidden]), a, button)')?.focus();
    });
    dialog.addEventListener('close', () => origin?.focus());
    dialog.addEventListener('submit', async event => {
        const form = event.target;
        event.preventDefault();
        const submit = form.querySelector('[type=submit]');
        const errors = form.querySelector('[data-errors]');
        errors.textContent = '';
        submit.disabled = true;
        try {
            const response = await fetch(form.action, {method:'POST', body:new FormData(form), headers:{Accept:'application/json'}});
            const data = await response.json();
            if (response.ok) {
                location.assign(data.destination);
            } else {
                errors.textContent = Object.values(data.errors || {}).flat().join(' ') || data.message || 'Please try again.';
            }
        } catch {
            errors.textContent = 'Could not reach the server. Please try again.';
        } finally {
            submit.disabled = false;
        }
    });
}
