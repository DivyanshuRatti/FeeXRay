(() => {
    function enableFundPicker(fund) {
        const picker = document.getElementById('fund-picker');
        if (!picker) return;

        const search = document.getElementById('fund-search');
        const provider = document.getElementById('fund-provider');
        const category = document.getElementById('fund-category');
        const sort = document.getElementById('fund-sort');
        const status = document.getElementById('fund-result-count');
        const placeholder = fund.options[0];
        const custom = fund.options[fund.options.length - 1];
        const listed = Array.from(fund.querySelectorAll('[data-fund-name]'));
        const byName = (a, b) => a.dataset.fundName.localeCompare(b.dataset.fundName)
            || a.dataset.code.localeCompare(b.dataset.code);
        const comparators = {
            name: byName,
            'mer-asc': (a, b) => Number(a.dataset.mer) - Number(b.dataset.mer) || byName(a, b),
            'mer-desc': (a, b) => Number(b.dataset.mer) - Number(a.dataset.mer) || byName(a, b),
        };

        for (const [select, key] of [[provider, 'provider'], [category, 'category']]) {
            const values = new Set(listed.map(option => option.dataset[key]).filter(Boolean));
            for (const value of Array.from(values).sort((a, b) => a.localeCompare(b))) {
                select.add(new Option(value, value));
            }
        }

        function refreshResults() {
            const terms = search.value.trim().toLowerCase().split(/\s+/).filter(Boolean);
            const selected = fund.selectedOptions[0] ?? placeholder;
            const matches = listed.filter(({ dataset }) => {
                const searchable = (dataset.fundName + ' ' + dataset.code).toLowerCase();
                return terms.every(term => searchable.includes(term))
                    && (!provider.value || dataset.provider === provider.value)
                    && (!category.value || dataset.category === category.value);
            }).sort(comparators[sort.value] ?? byName);
            const keepSelected = listed.includes(selected) && !matches.includes(selected);

            // A search or filter must not silently change the holding being edited.
            fund.replaceChildren(placeholder, ...(keepSelected ? [selected] : []), ...matches, custom);
            fund.value = selected.value;

            const count = matches.length;
            const message = count === 0 ? 'No matching funds.' : `${count} matching fund${count === 1 ? '' : 's'}.`;
            status.textContent = message + (keepSelected ? ' Your selected fund is outside the filters.' : '');
        }

        search.addEventListener('input', refreshResults);
        search.addEventListener('keydown', event => {
            if (event.key === 'Enter') event.preventDefault();
        });
        for (const select of [provider, category, sort, fund]) {
            select.addEventListener('change', refreshResults);
        }
        picker.hidden = false;
        refreshResults();
    }

    const form = document.getElementById('holding-form');
    const success = document.getElementById('holding-success');
    const portfolio = form || success;
    if (!portfolio) return;

    const saveKey = 'feexray-holding-save-' + portfolio.dataset.portfolioId;

    if (form) {
        const fund = document.getElementById('fund_id');
        const customFields = document.getElementById('custom-fields');

        function showCustomFields() {
            const isCustom = fund.value === 'custom';
            customFields.hidden = !isCustom;
            // Only send custom fields when a custom fund is selected.
            customFields.querySelectorAll('input').forEach((input) => {
                input.disabled = !isCustom;
            });
        }

        fund.addEventListener('change', showCustomFields);
        showCustomFields();
        enableFundPicker(fund);

        try {
            // A validation error brings the user back here.
            sessionStorage.removeItem(saveKey);
        } catch {}

        form.addEventListener('submit', () => {
            try {
                sessionStorage.setItem(saveKey, 'pending');
            } catch {}
        });
    }

    if (success) {
        try {
            const pendingSave = sessionStorage.getItem(saveKey) === 'pending';
            sessionStorage.removeItem(saveKey);

            // Show the notice only after the existing save route redirects here.
            const navigation = performance.getEntriesByType('navigation')[0];
            if (pendingSave && navigation?.type === 'navigate' && navigation.redirectCount > 0) {
                success.hidden = false;
            }
        } catch {}
    }
})();
