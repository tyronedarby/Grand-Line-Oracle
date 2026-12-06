export function installWikiPickers() {
    for (const picker of document.querySelectorAll('[data-wiki-picker]')) {
        const input = picker.querySelector('[name=wiki_title]');
        const button = picker.querySelector('[data-wiki-search]');
        const status = picker.querySelector('[data-wiki-status]');
        const results = picker.querySelector('[data-wiki-results]');
        let pending;

        function clear() {
            pending?.abort();
            results.replaceChildren();
            status.textContent = '';
        }
        button.hidden = false;
        input.addEventListener('input', clear);
        input.addEventListener('keydown', event => {
            if (event.key === 'Enter') {
                event.preventDefault();
                button.click();
            }
        });
        button.addEventListener('click', async () => {
            clear();
            const term = input.value.trim();
            if (!term) {
                input.focus();
                return;
            }
            pending = new AbortController();
            const { signal } = pending;
            const url = new URL(picker.dataset.url);
            url.searchParams.set('q',term);
            status.textContent = 'Searching the wiki…';
            try {
                const response = await fetch(url, { headers: { Accept:'application/json' }, signal });
                if (!response.ok) throw new Error();
                const { pages } = await response.json();
                if (signal.aborted) return;
                status.textContent = pages.length ? 'Choose a source article.' : 'No matching wiki articles.';
                for (const page of pages) {
                    const choice = document.createElement('button');
                    choice.type = 'button';
                    choice.className = 'outline';
                    choice.textContent = page.title;
                    choice.addEventListener('click', () => {
                        input.value = page.title;
                        clear();
                        status.textContent = 'Source selected.';
                        input.focus();
                    });
                    results.append(choice);
                }
            } catch {
                if (!signal.aborted) status.textContent = 'Wiki search is unavailable. Try again later.';
            }
        });
    }
}
