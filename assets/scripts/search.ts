interface SearchResult {
    id: number;
    title: string;
    category: string | null;
    url: string;
}

const MIN_LENGTH = 2;
const DEBOUNCE_MS = 250;

/**
 * Live topic search in the header: queries the JSON endpoint while the user types
 * and shows the matching topics in a dropdown.
 *
 * Hooks for end-to-end tests (Panther):
 *  - #search[data-state] is "idle", "loading" or "done"
 *  - each result is an <a data-test="search-result" data-topic-id="…">
 *  - #search-no-result is shown when nothing matches
 */
export function initSearch(): void {
    const container = document.getElementById('search');
    const input = document.getElementById('search-input') as HTMLInputElement | null;
    const results = document.getElementById('search-results');

    if (!container || !input || !results) {
        return;
    }

    const searchUrl = container.dataset.searchUrl as string;
    let timer: number | undefined;
    let controller: AbortController | null = null;
    let activeIndex = -1;

    const setOpen = (open: boolean): void => {
        results.classList.toggle('d-none', !open);
        input.setAttribute('aria-expanded', String(open));
    };

    const reset = (): void => {
        setOpen(false);
        results.replaceChildren();
        activeIndex = -1;
        container.dataset.state = 'idle';
    };

    const links = (): HTMLAnchorElement[] =>
        Array.from(results.querySelectorAll<HTMLAnchorElement>('[data-test="search-result"]'));

    const setActive = (index: number): void => {
        const items = links();
        if (items.length === 0) {
            return;
        }
        activeIndex = (index + items.length) % items.length;
        items.forEach((item, i) => {
            item.classList.toggle('active', i === activeIndex);
            item.setAttribute('aria-selected', String(i === activeIndex));
        });
        items[activeIndex].scrollIntoView({ block: 'nearest' });
    };

    /** Appends `text` to `parent`, wrapping occurrences of `query` in <mark> (no innerHTML). */
    const appendHighlighted = (parent: HTMLElement, text: string, query: string): void => {
        const lower = text.toLowerCase();
        const needle = query.toLowerCase();
        let cursor = 0;
        let index = lower.indexOf(needle);

        while (index !== -1 && needle.length > 0) {
            parent.append(text.slice(cursor, index));
            const mark = document.createElement('mark');
            mark.textContent = text.slice(index, index + needle.length);
            parent.append(mark);
            cursor = index + needle.length;
            index = lower.indexOf(needle, cursor);
        }
        parent.append(text.slice(cursor));
    };

    const render = (items: SearchResult[], query: string): void => {
        results.replaceChildren();
        activeIndex = -1;

        if (items.length === 0) {
            const empty = document.createElement('div');
            empty.className = 'search-empty';
            empty.id = 'search-no-result';
            empty.textContent = 'Aucun topic trouvé';
            results.append(empty);
        }

        for (const item of items) {
            const link = document.createElement('a');
            link.href = item.url;
            link.className = 'search-result';
            link.setAttribute('role', 'option');
            link.dataset.test = 'search-result';
            link.dataset.topicId = String(item.id);

            const title = document.createElement('span');
            title.className = 'search-result-title';
            appendHighlighted(title, item.title, query);
            link.append(title);

            if (item.category) {
                const chip = document.createElement('span');
                chip.className = 'chip';
                chip.textContent = item.category;
                link.append(chip);
            }

            results.append(link);
        }

        setOpen(true);
        container.dataset.state = 'done';
    };

    const search = async (query: string): Promise<void> => {
        controller?.abort();
        controller = new AbortController();
        container.dataset.state = 'loading';

        try {
            const response = await fetch(`${searchUrl}?q=${encodeURIComponent(query)}`, {
                headers: { Accept: 'application/json' },
                signal: controller.signal,
            });
            if (!response.ok) {
                throw new Error(`HTTP ${response.status}`);
            }
            render(await response.json() as SearchResult[], query);
        } catch (error) {
            if ((error as Error).name !== 'AbortError') {
                console.error('Search failed', error);
                reset();
            }
        }
    };

    input.addEventListener('input', () => {
        window.clearTimeout(timer);
        const query = input.value.trim();

        if (query.length < MIN_LENGTH) {
            controller?.abort();
            reset();
            return;
        }

        timer = window.setTimeout(() => search(query), DEBOUNCE_MS);
    });

    input.addEventListener('keydown', (event) => {
        switch (event.key) {
            case 'ArrowDown':
                event.preventDefault();
                setActive(activeIndex + 1);
                break;
            case 'ArrowUp':
                event.preventDefault();
                setActive(activeIndex - 1);
                break;
            case 'Enter': {
                const target = links()[activeIndex] ?? links()[0];
                if (target) {
                    event.preventDefault();
                    window.location.assign(target.href);
                }
                break;
            }
            case 'Escape':
                input.value = '';
                reset();
                input.blur();
                break;
        }
    });

    input.addEventListener('focus', () => {
        if (results.childElementCount > 0) {
            setOpen(true);
        }
    });

    document.addEventListener('click', (event) => {
        if (!container.contains(event.target as Node)) {
            setOpen(false);
        }
    });

    // "/" focuses the search from anywhere (except when already typing in a field)
    document.addEventListener('keydown', (event) => {
        const target = event.target as HTMLElement;
        const typing = target.isContentEditable || ['INPUT', 'TEXTAREA', 'SELECT'].includes(target.tagName);
        if (event.key === '/' && !typing) {
            event.preventDefault();
            input.focus();
        }
    });
}
