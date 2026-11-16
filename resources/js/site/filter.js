/**
 * In-page filter for a section's tools index.
 *
 *   input[data-tool-filter]            the filter box
 *   [data-filter-group]                one category block, hidden when none of its tools match
 *     [data-filter-item data-filter-text]   one tool card ([data-filter-linked] when it lives in another section)
 *   [data-filter-empty]                shown when nothing matches
 *   [data-filter-count]                "12 of 601 calculators"
 */
export function initToolFilter() {
    const input = document.querySelector('[data-tool-filter]');

    if (!input) {
        return;
    }

    const groups = [...document.querySelectorAll('[data-filter-group]')].map((group) => ({
        group,
        // Tools that live in another section (data-filter-linked) can be found here but are not counted.
        items: [...group.querySelectorAll('[data-filter-item]')].map((item) => ({ item, text: item.dataset.filterText ?? '', counted: !item.hasAttribute('data-filter-linked') })),
    }));
    const total = groups.reduce((sum, { items }) => sum + items.filter((entry) => entry.counted).length, 0);
    const empty = document.querySelector('[data-filter-empty]');
    const count = document.querySelector('[data-filter-count]');
    const noun = total === 1 ? 'calculator' : 'calculators';

    const apply = () => {
        const tokens = input.value.toLowerCase().split(/\s+/).filter(Boolean);
        let shown = 0;

        groups.forEach(({ group, items }) => {
            let groupShown = 0;

            items.forEach(({ item, text, counted }) => {
                const matches = tokens.every((token) => text.includes(token));
                item.hidden = !matches;
                groupShown += matches ? 1 : 0;
                shown += matches && counted ? 1 : 0;
            });

            group.hidden = groupShown === 0;
        });

        if (empty) {
            empty.hidden = groups.some(({ group }) => !group.hidden);
        }

        if (count) {
            count.textContent = tokens.length === 0 ? `${total.toLocaleString('en-US')} ${noun}` : `${shown.toLocaleString('en-US')} of ${total.toLocaleString('en-US')} ${noun}`;
        }
    };

    input.addEventListener('input', apply);
    input.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && input.value !== '') {
            input.value = '';
            apply();
        }
    });

    document.querySelectorAll('[data-filter-clear]').forEach((button) => {
        button.addEventListener('click', () => {
            input.value = '';
            apply();
            input.focus();
        });
    });

    // A value restored by the browser (back navigation) is applied straight away.
    if (input.value !== '') {
        apply();
    }
}

/**
 * "Copy link" buttons (report status page): copy their data-copy-url and confirm on the button.
 */
export function initCopyButtons() {
    document.querySelectorAll('[data-copy-url]').forEach((button) => {
        button.addEventListener('click', async () => {
            const label = button.textContent;

            try {
                await navigator.clipboard.writeText(button.dataset.copyUrl);
                button.textContent = 'Copied';
            } catch {
                button.textContent = 'Select and copy the address';
            }

            window.setTimeout(() => {
                button.textContent = label;
            }, 2000);
        });
    });
}
