export function setupSales() {
    const saleForm = document.getElementById('saleForm');
    if (!saleForm) return;

    const barcodeForm = document.getElementById('barcodeForm');
    const barcodeInput = document.getElementById('saleBarcode');
    const search = document.getElementById('saleSearch');
    const feedback = document.getElementById('barcodeFeedback');
    const cartItems = document.getElementById('cartItems');
    const cartTotal = document.getElementById('cartTotal');
    const saleInputs = document.getElementById('saleInputs');
    const finishSale = document.getElementById('finishSale');

    const products = new Map();
    const barcodes = new Map();
    const cart = new Map();
    const formatPrice = new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' });

    document.querySelectorAll('.product-card').forEach(button => {
        const { id, name, barcode, price, stock } = button.dataset;
        const product = { id, name, barcode, cents: Math.round(Number(price) * 100), stock: Number(stock) };
        products.set(id, product);

        if (barcode) barcodes.set(barcode, product);
        button.addEventListener('click', () => addToCart(product));
    });

    barcodeInput.addEventListener('keydown', event => {
        if (event.key === 'Enter' && !event.isComposing) {
            event.preventDefault();
            barcodeForm.requestSubmit();
        }
    });

    barcodeForm.addEventListener('submit', event => {
        event.preventDefault();
        const code = barcodeInput.value.trim();
        const product = barcodes.get(code);

        if (!product) {
            showFeedback(code ? 'Código de barras não cadastrado.' : 'Informe um código de barras.', true);
            barcodeInput.select();
            return;
        }

        if (addToCart(product)) barcodeInput.value = '';
        else barcodeInput.select();
        barcodeInput.focus();
    });

    search.addEventListener('input', () => {
        const term = search.value.trim().toLocaleLowerCase('pt-BR');

        document.querySelectorAll('.product-card').forEach(button => {
            const product = products.get(button.dataset.id);
            button.closest('[data-sale-product]').hidden =
                !product.name.toLocaleLowerCase('pt-BR').includes(term)
                && !product.barcode.toLowerCase().includes(term);
        });
    });

    const oldItems = JSON.parse(saleInputs.dataset.items || '[]');
    if (oldItems && typeof oldItems === 'object') {
        Object.values(oldItems).forEach(item => {
            const product = products.get(String(item?.product_id));
            const quantity = Math.min(product?.stock ?? 0, Number(item?.quantity));
            if (Number.isSafeInteger(quantity) && quantity > 0) cart.set(product.id, quantity);
        });
    }

    saleForm.addEventListener('submit', event => {
        if (!cart.size || finishSale.disabled) {
            event.preventDefault();
            return;
        }

        const fields = [...cart.entries()].flatMap(([id, quantity], index) => {
            return Object.entries({ product_id: id, quantity }).map(([key, value]) => {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = `items[${index}][${key}]`;
                input.value = value;
                return input;
            });
        });
        saleInputs.replaceChildren(...fields);
        finishSale.disabled = true;
    });

    window.addEventListener('pageshow', () => { finishSale.disabled = !cart.size; });

    function showFeedback(message, error = false) {
        feedback.textContent = message;
        feedback.classList.toggle('text-red-700', error);
    }

    function addToCart(product) {
        const quantity = (cart.get(product.id) ?? 0) + 1;

        if (quantity > product.stock) {
            showFeedback(`Estoque insuficiente para ${product.name}.`, true);
            return false;
        }

        cart.set(product.id, quantity);
        showFeedback(`${product.name} adicionado ao carrinho.`);
        renderCart();
        return true;
    }

    function renderCart() {
        cartItems.replaceChildren();
        finishSale.disabled = !cart.size;
        let total = 0;

        if (!cart.size) {
            const message = document.createElement('p');
            message.className = 'my-auto text-center text-slate-400';
            message.textContent = 'Leia um código de barras ou selecione um produto.';
            cartItems.append(message);
        }

        for (const [id, quantity] of cart) {
            const product = products.get(id);
            const subtotal = product.cents * quantity;
            total += subtotal;

            const item = document.createElement('div');
            item.className = 'rounded-2xl bg-slate-700 p-4';
            item.innerHTML = `
                <div class="flex items-start justify-between">
                    <div class="min-w-0">
                        <h3 class="truncate font-semibold"></h3>
                        <p class="mt-1 text-sm text-slate-400" data-price></p>
                    </div>
                    <button type="button" data-remove aria-label="Remover produto" class="ml-3 hover:text-red-400">✕</button>
                </div>
                <div class="mt-4 flex items-center justify-between">
                    <div class="flex items-center gap-2">
                        <button type="button" data-decrease aria-label="Diminuir quantidade" class="h-8 w-8 rounded-lg bg-slate-600">−</button>
                        <span data-quantity class="w-6 text-center"></span>
                        <button type="button" data-increase aria-label="Aumentar quantidade" class="h-8 w-8 rounded-lg bg-slate-600">+</button>
                    </div>
                    <strong data-subtotal></strong>
                </div>`;

            item.querySelector('h3').textContent = product.name;
            item.querySelector('[data-price]').textContent = `${formatPrice.format(product.cents / 100)} cada`;
            item.querySelector('[data-quantity]').textContent = quantity;
            item.querySelector('[data-subtotal]').textContent = formatPrice.format(subtotal);
            item.querySelector('[data-increase]').addEventListener('click', () => addToCart(product));
            item.querySelector('[data-decrease]').addEventListener('click', () => {
                if (quantity === 1) cart.delete(id);
                else cart.set(id, quantity - 1);
                showFeedback('');
                renderCart();
            });
            item.querySelector('[data-remove]').addEventListener('click', () => {
                cart.delete(id);
                showFeedback('');
                renderCart();
            });
            cartItems.append(item);
        }

        cartTotal.textContent = formatPrice.format(total / 100);
    }

    renderCart();
}
