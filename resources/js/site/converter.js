import { convertUnit } from '../calc/engines/units.js';
import { formatNumber, parseNumber } from '../calc/format.js';

/**
 * The small converter in the landing page hero. Units and factors are the same tables the full
 * converters use (config/units.php), passed in data-quantities.
 *
 *   [data-home-converter data-quantities]
 *     button[data-conv-quantity]      one per quantity (Length, Weight, ...)
 *     input[data-conv-value], select[data-conv-from], select[data-conv-to], button[data-conv-swap]
 *     [data-conv-result], [data-conv-unit], [data-conv-equation], a[data-conv-link]
 */
export function initHomeConverter() {
    const root = document.querySelector('[data-home-converter]');

    if (!root) {
        return;
    }

    const quantities = JSON.parse(root.dataset.quantities ?? '[]');
    const tabs = [...root.querySelectorAll('[data-conv-quantity]')];
    const value = root.querySelector('[data-conv-value]');
    const from = root.querySelector('[data-conv-from]');
    const to = root.querySelector('[data-conv-to]');
    const result = root.querySelector('[data-conv-result]');
    const resultUnit = root.querySelector('[data-conv-unit]');
    const equation = root.querySelector('[data-conv-equation]');
    const link = root.querySelector('[data-conv-link]');
    const card = root.querySelector('[data-conv-output]');
    let current = quantities[0];

    if (!current || !value || !from || !to || !result) {
        return;
    }

    const options = (units, selected) => Object.entries(units).map(([key, unit]) => {
        const option = document.createElement('option');
        option.value = key;
        option.textContent = `${unit.name} (${unit.symbol})`;
        option.selected = key === selected;

        return option;
    });

    const calculate = () => {
        const amount = parseNumber(value.value);
        const fromUnit = current.units[from.value];
        const toUnit = current.units[to.value];

        if (Number.isNaN(amount) || !fromUnit || !toUnit) {
            result.textContent = '—';
            resultUnit.textContent = '';
            equation.textContent = 'Enter a number to convert.';

            return;
        }

        const converted = convertUnit(amount, fromUnit, toUnit);

        result.textContent = formatNumber(converted);
        resultUnit.textContent = toUnit.symbol;
        equation.textContent = `${formatNumber(amount)} ${fromUnit.symbol} = ${formatNumber(converted)} ${toUnit.symbol}`;

        // Restart the short highlight so each new answer is noticed.
        if (card) {
            card.classList.remove('conv-flash');
            void card.offsetWidth;
            card.classList.add('conv-flash');
        }
    };

    const select = (quantity) => {
        current = quantity;

        tabs.forEach((tab) => {
            const selected = tab.dataset.convQuantity === quantity.key;
            tab.setAttribute('aria-pressed', selected ? 'true' : 'false');
        });

        value.value = quantity.value;
        from.replaceChildren(...options(quantity.units, quantity.from));
        to.replaceChildren(...options(quantity.units, quantity.to));

        if (link) {
            link.hidden = !quantity.url;
            link.href = quantity.url ?? '#';
            link.querySelector('[data-conv-link-label]').textContent = `Open the full ${quantity.label.toLowerCase()} converter`;
        }

        calculate();
    };

    tabs.forEach((tab) => {
        tab.addEventListener('click', () => {
            const quantity = quantities.find((candidate) => candidate.key === tab.dataset.convQuantity);

            if (quantity) {
                select(quantity);
            }
        });
    });

    [value, from, to].forEach((control) => control.addEventListener('input', calculate));

    root.querySelector('[data-conv-swap]')?.addEventListener('click', () => {
        [from.value, to.value] = [to.value, from.value];
        calculate();
    });

    select(current);
}
