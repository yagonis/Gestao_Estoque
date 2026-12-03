import { createIcons, ShoppingCart, House, ShoppingBag, Tags, Package, Users, Menu, Search, Plus, Minus, Check, X, PackagePlus, PackageSearch, PackageCheck, CalendarDays, Wallet, TriangleAlert, ChartNoAxesColumnIncreasing } from 'lucide';
import { setupSales } from './sales.js';
import { setupInventory, setupCategories } from './inventory.js';

const sidebar = document.getElementById('sidebar');
const sidebarToggle = document.getElementById('sidebarToggle');

function updateSidebarState() {
    sidebarToggle?.setAttribute('aria-expanded', String(!sidebar?.classList.contains('sidebar--collapsed')));
}

sidebarToggle?.addEventListener('click', () => {
    sidebar?.classList.toggle('sidebar--collapsed');
    updateSidebarState();
});

if (window.matchMedia('(max-width: 800px)').matches) {
    sidebar?.classList.add('sidebar--collapsed');
}
updateSidebarState();

document.addEventListener('click', event => {
    if (window.matchMedia('(max-width: 600px)').matches && !sidebar?.contains(event.target) && !sidebarToggle?.contains(event.target)) {
        sidebar?.classList.add('sidebar--collapsed');
        updateSidebarState();
    }
});
document.addEventListener('keydown', event => {
    if (event.key === 'Escape' && window.matchMedia('(max-width: 600px)').matches) {
        sidebar?.classList.add('sidebar--collapsed');
        updateSidebarState();
    }
});

function setUserFields(form, isAdmin) {
    form.querySelectorAll('[data-user-field]').forEach(group => {
        const active = group.dataset.userField === (isAdmin ? 'email' : 'username');
        const input = group.querySelector('input');
        group.hidden = !active;
        input.disabled = !active;
        input.required = active;
    });
}

const createUser = document.getElementById('createUserForm');

if (createUser) {
    const role = createUser.elements.role;
    const updateFields = () => setUserFields(createUser, role.value === 'admin');
    role.addEventListener('change', updateFields);
    updateFields();
}

function setupEditModal(modalId, formId, triggerSelector, closeIds, fill) {
    const modal = document.getElementById(modalId);
    const form = document.getElementById(formId);

    if (!modal || !form) return;

    const error = form.querySelector('[data-form-error]');
    const submit = form.querySelector('button[type="submit"]');
    const close = () => {
        if (submit.disabled) return;

        modal.classList.add('hidden');
        modal.classList.remove('flex');
    };

    closeIds.forEach(id => document.getElementById(id)?.addEventListener('click', close));

    document.querySelectorAll(triggerSelector).forEach(button => {
        button.addEventListener('click', () => {
            form.reset();
            error.classList.add('hidden');
            form.action = button.dataset.action;
            fill(form, button.dataset);
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            form.elements.name.focus();
        });
    });

    form.addEventListener('submit', async event => {
        event.preventDefault();
        submit.disabled = true;
        error.classList.add('hidden');

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                headers: { Accept: 'application/json' },
                body: new FormData(form),
            });

            if (response.ok) {
                window.location.reload();
                return;
            }

            const data = await response.json();
            error.textContent = Object.values(data.errors ?? {}).flat().join(' ') || data.message || 'Falha ao salvar.';
        } catch {
            error.textContent = 'Não foi possível salvar. Confira se o sistema ainda está aberto.';
        } finally {
            submit.disabled = false;
        }

        error.classList.remove('hidden');
    });
}

setupEditModal('editProductModal', 'editProductForm', '.edit-product', ['closeEditModal', 'cancelEdit'], (form, data) => {
    form.elements.name.value = data.name;
    form.elements.description.value = data.description;
    form.elements.price.value = data.price;
    form.elements.barcode.value = data.barcode;

    const preview = document.getElementById('editImagePreview');
    preview.textContent = 'Sem imagem';

    if (data.image) {
        const image = document.createElement('img');
        image.src = data.image;
        image.alt = 'Imagem atual';
        image.className = 'h-full w-full object-cover';
        preview.replaceChildren(image);
    }
});

setupEditModal('editUserModal', 'editUserForm', '.edit-user', ['closeEditUserModal', 'cancelEditUser'], (form, data) => {
    form.elements.name.value = data.name;
    form.elements.email.value = data.email;
    form.elements.username.value = data.username;
    setUserFields(form, data.admin === 'true');
});

document.querySelectorAll('[data-barcode-input]').forEach(input => {
    input.addEventListener('keydown', event => {
        if (event.key === 'Enter') event.preventDefault();
    });
});

setupSales();
setupInventory();
setupCategories();
createIcons({ icons: { ShoppingCart, House, ShoppingBag, Tags, Package, Users, Menu, Search, Plus, Minus, Check, X, PackagePlus, PackageSearch, PackageCheck, CalendarDays, Wallet, TriangleAlert, ChartNoAxesColumnIncreasing } });
