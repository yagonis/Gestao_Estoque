export function setupInventory() {
    const picker = document.querySelector('[data-product-picker]');
    if (!picker) return;

    const input = picker.querySelector('#product-search');
    const id = picker.querySelector('[data-product-id]');
    const results = picker.querySelector('#product-results');
    const status = picker.querySelector('[role="status"]');
    const selected = picker.querySelector('[data-selected-product]');
    let controller;
    let timer;
    let products = [];
    let active = -1;

    function close() {
        results.hidden = true;
        input.setAttribute('aria-expanded', 'false');
        input.removeAttribute('aria-activedescendant');
        active = -1;
    }

    function highlight(index) {
        active = index;
        [...results.children].forEach((option, position) => option.setAttribute('aria-selected', String(position === index)));
        const option = results.children[index];
        if (option) {
            input.setAttribute('aria-activedescendant', option.id);
            option.scrollIntoView({ block: 'nearest' });
        }
    }

    function select(product) {
        controller?.abort();
        clearTimeout(timer);
        id.value = product.id;
        input.value = '';
        selected.hidden = false;
        picker.querySelector('[data-selected-name]').textContent = product.name;
        picker.querySelector('[data-selected-detail]').textContent = `${product.category || 'Sem categoria'} · ${product.quantity} un. em estoque`;
        status.textContent = 'Produto selecionado. Informe o tipo e a quantidade.';
        close();
        document.getElementById('quantity').focus();
    }

    async function search() {
        const term = input.value.trim();
        if (!term) return;
        controller = new AbortController();
        const current = controller;
        status.textContent = 'Buscando produtos…';
        try {
            const url = new URL(picker.dataset.url);
            url.searchParams.set('q', term);
            const response = await fetch(url, { headers: { Accept: 'application/json' }, signal: current.signal });
            if (!response.ok) throw new Error('Search failed');
            const data = await response.json();
            if (current.signal.aborted || input.value.trim() !== term) return;
            products = data.data;
            results.replaceChildren();
            products.forEach((product, index) => {
                const option = document.createElement('button');
                option.type = 'button';
                option.id = `product-option-${product.id}`;
                option.className = 'product-option';
                option.setAttribute('role', 'option');
                option.setAttribute('aria-selected', 'false');
                option.tabIndex = -1;
                const name = document.createElement('strong');
                name.textContent = product.name;
                const detail = document.createElement('span');
                detail.textContent = `${product.barcode || product.category || 'Sem código'} · ${product.quantity} un. em estoque`;
                option.append(name, detail);
                option.addEventListener('pointerdown', event => event.preventDefault());
                option.addEventListener('pointermove', () => highlight(index));
                option.addEventListener('click', () => select(product));
                results.append(option);
            });
            results.hidden = !products.length || document.activeElement !== input;
            input.setAttribute('aria-expanded', String(!results.hidden));
            status.textContent = products.length
                ? (data.has_more ? 'Mostrando 8 resultados. Refine a busca para encontrar outros.' : `${products.length} produto(s) encontrado(s). Use as setas e Enter para selecionar.`)
                : 'Nenhum produto encontrado. Tente outro nome ou código.';
        } catch (error) {
            if (error.name !== 'AbortError' && current === controller) {
                close();
                status.textContent = 'Não foi possível buscar. Confira sua conexão e tente novamente.';
            }
        }
    }

    input.addEventListener('input', () => {
        controller?.abort();
        clearTimeout(timer);
        id.value = '';
        selected.hidden = true;
        products = [];
        close();
        status.textContent = input.value.trim() ? 'Buscando produtos…' : 'Digite para encontrar um produto.';
        timer = setTimeout(search, 250);
    });
    input.addEventListener('keydown', event => {
        if (event.key === 'Escape') close();
        if (event.key === 'Enter') {
            event.preventDefault();
            if (!results.hidden && active >= 0) select(products[active]);
        }
        if (['ArrowDown', 'ArrowUp'].includes(event.key) && products.length) {
            event.preventDefault();
            results.hidden = false;
            input.setAttribute('aria-expanded', 'true');
            highlight((active + (event.key === 'ArrowDown' ? 1 : -1) + products.length) % products.length);
        }
    });
    input.addEventListener('blur', close);
    input.addEventListener('focus', () => {
        if (input.value.trim() && products.length) {
            results.hidden = false;
            input.setAttribute('aria-expanded', 'true');
        }
    });
    picker.querySelector('[data-clear-product]').addEventListener('click', () => {
        id.value = '';
        selected.hidden = true;
        input.value = '';
        products = [];
        close();
        status.textContent = 'Digite para encontrar um produto.';
        input.focus();
    });
    document.querySelector('[data-stock-form]').addEventListener('submit', event => {
        if (!id.value) {
            event.preventDefault();
            status.textContent = 'Selecione um produto nos resultados antes de registrar.';
            input.focus();
        }
    });
}

export function setupCategories() {
    const dialog = document.getElementById('category-dialog');
    const trigger = document.querySelector('[data-open-category]');
    if (dialog) {
        trigger?.addEventListener('click', event => {
            event.preventDefault();
            dialog.showModal();
        });
        dialog.querySelectorAll('[data-close-category]').forEach(button => button.addEventListener('click', () => dialog.close()));
        dialog.addEventListener('click', event => {
            if (event.target !== dialog) return;
            const rect = dialog.getBoundingClientRect();
            if (event.clientX < rect.left || event.clientX > rect.right || event.clientY < rect.top || event.clientY > rect.bottom) dialog.close();
        });
        dialog.addEventListener('close', () => {
            const url = new URL(window.location.href);
            url.searchParams.delete('create');
            window.history.replaceState(null, '', url);
            trigger?.focus();
        });
        if (dialog.dataset.autoOpen === 'true') dialog.showModal();
    }

    const search = document.querySelector('[data-category-search]');
    if (!search) return;
    const normalize = value => value.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLocaleLowerCase('pt-BR');
    search.addEventListener('input', () => {
        let count = 0;
        document.querySelectorAll('[data-category-name]').forEach(card => {
            card.hidden = !normalize(card.dataset.categoryName).includes(normalize(search.value.trim()));
            if (!card.hidden) count++;
        });
        document.querySelector('[data-category-empty]').hidden = count > 0;
        document.querySelector('[data-category-status]').textContent = `${count} categoria(s) encontrada(s).`;
    });
}
