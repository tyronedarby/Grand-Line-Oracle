export function installSearch() {
    const form = document.querySelector('.global-search');
    const results = document.querySelector('#quick-results');
    const input = form.elements.q;
    let timer;
    let controller;
    function dismiss() {
        clearTimeout(timer);
        controller?.abort();
        results.hidden = true;
    }
    input.addEventListener('input', () => {
        dismiss();
        if (!input.value.trim()) return;
        timer = setTimeout(async () => {
            controller = new AbortController();
            const url = new URL(form.action);
            url.searchParams.set('q',input.value);
            try {
                const response = await fetch(url,{headers:{Accept:'application/json'},signal:controller.signal});
                if (!response.ok) return;
                const matches = await response.json();
                results.replaceChildren();
                for (const item of matches) {
                    const link = document.createElement('a');
                    link.href = item.url;
                    link.textContent = item.title + ' · ' + item.section;
                    results.append(link);
                }
                if (!matches.length) results.textContent = 'No matching public entries.';
                results.hidden = false;
            } catch {
                // Submitting the search form remains available when suggestions fail.
            }
        }, 200);
    });
    form.addEventListener('focusout', e => { if (!form.contains(e.relatedTarget)) dismiss(); });
    form.addEventListener('keydown', e => { if (e.key === 'Escape') dismiss(); });
}
