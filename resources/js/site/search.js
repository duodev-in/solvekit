import { prepare, rank } from './search-rank.js';

/**
 * Site search: an instant, in-browser search over every calculator.
 *
 * Markup (see resources/views/components/tool-search.blade.php):
 *   [data-tool-search data-index-url data-request-url]
 *     input[data-search-input]            the combobox
 *     [data-search-panel]                 dropdown, hidden until there is something to show
 *       ul[data-search-results]           listbox filled here
 *       p[data-search-status]             loading, empty and error messages
 *
 * The index is downloaded once, the first time any search box is focused.
 */

const RESULT_LIMIT = 8;
let indexPromise = null;

function loadIndex(url) {
    indexPromise ??= fetch(url, { headers: { Accept: 'application/json' } })
        .then((response) => {
            if (!response.ok) {
                throw new Error(`Search index returned ${response.status}`);
            }

            return response.json();
        })
        .then(prepare)
        .catch((error) => {
            indexPromise = null;
            throw error;
        });

    return indexPromise;
}

function element(tag, className, text) {
    const node = document.createElement(tag);

    if (className) {
        node.className = className;
    }

    if (text !== undefined) {
        node.textContent = text;
    }

    return node;
}

function resultItem(tool, id) {
    const item = element('li');
    item.id = id;
    item.setAttribute('role', 'option');
    item.setAttribute('aria-selected', 'false');

    const link = element('a', 'flex items-start justify-between gap-3 rounded-lg px-3 py-2 text-left outline-none');
    link.href = tool.path;
    link.tabIndex = -1;

    const text = element('span', 'min-w-0');
    text.append(
        element('span', 'block truncate text-sm font-semibold text-slate-900', tool.title),
        element('span', 'block truncate text-xs text-slate-500', tool.description || tool.category),
    );

    link.append(text, element('span', 'mt-0.5 shrink-0 rounded-md bg-slate-100 px-1.5 py-0.5 text-[11px] font-medium text-slate-600', tool.section));
    item.append(link);

    return item;
}

function initSearch(root, number) {
    const input = root.querySelector('[data-search-input]');
    const panel = root.querySelector('[data-search-panel]');
    const list = root.querySelector('[data-search-results]');
    const status = root.querySelector('[data-search-status]');

    if (!input || !panel || !list || !status) {
        return;
    }

    let tools = null;
    let results = [];
    let active = -1;

    const open = () => {
        panel.hidden = false;
        input.setAttribute('aria-expanded', 'true');
    };

    const close = () => {
        panel.hidden = true;
        input.setAttribute('aria-expanded', 'false');
        input.removeAttribute('aria-activedescendant');
        active = -1;
    };

    const setActive = (index) => {
        active = index;

        [...list.children].forEach((item, position) => {
            const selected = position === active;
            item.setAttribute('aria-selected', selected ? 'true' : 'false');
            item.firstElementChild.classList.toggle('bg-primary-50', selected);

            if (selected) {
                input.setAttribute('aria-activedescendant', item.id);
                item.scrollIntoView({ block: 'nearest' });
            }
        });

        if (active < 0) {
            input.removeAttribute('aria-activedescendant');
        }
    };

    const showStatus = (message, withRequestLink = false) => {
        status.textContent = message;

        if (withRequestLink && root.dataset.requestUrl) {
            const link = element('a', 'ml-1 font-semibold text-primary-700 hover:underline', 'Request it');
            link.href = root.dataset.requestUrl;
            status.append(link);
        }

        status.hidden = message === '';
    };

    const render = () => {
        const query = input.value.trim();
        list.replaceChildren();
        active = -1;

        if (query === '') {
            close();

            return;
        }

        open();

        if (tools === null) {
            showStatus('Loading calculators…');

            return;
        }

        results = rank(tools, query, RESULT_LIMIT);
        list.append(...results.map((tool, position) => resultItem(tool, `tool-search-${number}-option-${position}`)));
        list.hidden = results.length === 0;

        if (results.length === 0) {
            showStatus(`No calculator matches “${query}”.`, true);
        } else {
            showStatus('');
            setActive(0);
        }
    };

    const ensureIndex = () => {
        if (tools !== null) {
            return;
        }

        loadIndex(root.dataset.indexUrl)
            .then((prepared) => {
                tools = prepared;
                render();
            })
            .catch(() => {
                if (input.value.trim() !== '') {
                    open();
                    list.replaceChildren();
                    showStatus('Search could not be loaded. Check your connection and try again.');
                }
            });
    };

    input.addEventListener('focus', () => {
        ensureIndex();
        render();
    });

    input.addEventListener('input', () => {
        ensureIndex();
        render();
    });

    input.addEventListener('keydown', (event) => {
        if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
            if (results.length === 0 || panel.hidden) {
                return;
            }

            event.preventDefault();
            const step = event.key === 'ArrowDown' ? 1 : -1;
            setActive((active + step + results.length) % results.length);
        } else if (event.key === 'Enter') {
            const target = results[active] ?? results[0];

            if (target && !panel.hidden) {
                event.preventDefault();
                window.location.assign(target.path);
            }
        } else if (event.key === 'Escape') {
            if (!panel.hidden) {
                event.stopPropagation();
                close();
            }
        }
    });

    list.addEventListener('mousemove', (event) => {
        const item = event.target.closest('[role="option"]');
        const index = item ? [...list.children].indexOf(item) : -1;

        if (index >= 0 && index !== active) {
            setActive(index);
        }
    });

    document.addEventListener('click', (event) => {
        if (!root.contains(event.target)) {
            close();
        }
    });

    root.addEventListener('focusout', (event) => {
        if (event.relatedTarget && !root.contains(event.relatedTarget)) {
            close();
        }
    });
}

const isVisible = (node) => node.offsetParent !== null;

export function initToolSearch() {
    const roots = [...document.querySelectorAll('[data-tool-search]')];

    roots.forEach((root, number) => initSearch(root, number));

    // Example chips fill the search box they name and run the search.
    document.querySelectorAll('[data-search-example]').forEach((chip) => {
        chip.addEventListener('click', () => {
            const input = document.querySelector(`#${chip.dataset.searchTarget} [data-search-input]`);

            if (input) {
                input.value = chip.dataset.searchExample;
                input.focus();
                input.dispatchEvent(new Event('input', { bubbles: true }));
            }
        });
    });

    // The navbar's search button on small screens shows the search row and focuses it.
    document.querySelectorAll('[data-search-toggle]').forEach((button) => {
        const row = document.getElementById(button.getAttribute('aria-controls'));

        button.addEventListener('click', () => {
            if (!row) {
                return;
            }

            row.hidden = !row.hidden;
            button.setAttribute('aria-expanded', row.hidden ? 'false' : 'true');

            if (!row.hidden) {
                row.querySelector('[data-search-input]')?.focus();
            }
        });
    });

    // "/" focuses the first visible search box unless the visitor is already typing somewhere.
    document.addEventListener('keydown', (event) => {
        const typing = event.target instanceof HTMLElement && (event.target.isContentEditable || ['INPUT', 'TEXTAREA', 'SELECT'].includes(event.target.tagName));

        if (event.key !== '/' || typing || event.ctrlKey || event.metaKey || event.altKey) {
            return;
        }

        const input = roots.map((root) => root.querySelector('[data-search-input]')).find((candidate) => candidate && isVisible(candidate));

        if (input) {
            event.preventDefault();
            input.focus();
            input.select();
        }
    });
}
