import './bootstrap';
import Alpine from 'alpinejs';

window.Alpine = Alpine;

function applyTheme(theme) {
    const dark = theme === 'dark';
    document.documentElement.classList.toggle('dark', dark);
    document.documentElement.style.colorScheme = dark ? 'dark' : 'light';
    return dark;
}

function currentTheme() {
    try {
        const stored = window.localStorage.getItem('smartCafeTheme');
        if (stored === 'dark' || stored === 'light') return stored;
    } catch {
        // Fall back to the operating system preference.
    }

    return window.matchMedia?.('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
}

window.setSmartCafeTheme = (theme) => {
    const normalized = theme === 'dark' ? 'dark' : 'light';
    try {
        window.localStorage.setItem('smartCafeTheme', normalized);
    } catch {
        // Theme still applies when browser storage is unavailable.
    }
    applyTheme(normalized);
    window.dispatchEvent(new CustomEvent('smart-cafe-theme-changed', { detail: normalized }));
    return normalized;
};

window.toggleSmartCafeTheme = () => window.setSmartCafeTheme(
    document.documentElement.classList.contains('dark') ? 'light' : 'dark',
);

applyTheme(currentTheme());

Alpine.data('appLayout', () => ({
    sidebarCollapsed: false,
    adminOpen: false,
    mobileSidebarOpen: false,
    darkMode: document.documentElement.classList.contains('dark'),

    init() {
        this.sidebarCollapsed = this.readStoredBoolean('smartCafeNav');
        this.adminOpen = this.readStoredBoolean('smartCafeAdminMenu');
        this.darkMode = document.documentElement.classList.contains('dark');
        window.addEventListener('smart-cafe-theme-changed', (event) => {
            this.darkMode = event.detail === 'dark';
        });
    },

    readStoredBoolean(key) {
        try {
            return JSON.parse(window.localStorage.getItem(key)) === true;
        } catch {
            window.localStorage.removeItem(key);
            return false;
        }
    },

    toggleSidebar() {
        this.sidebarCollapsed = !this.sidebarCollapsed;
        this.storeBoolean('smartCafeNav', this.sidebarCollapsed);
    },

    toggleAdminMenu() {
        this.adminOpen = !this.adminOpen;
        this.storeBoolean('smartCafeAdminMenu', this.adminOpen);
    },

    toggleTheme() {
        this.darkMode = window.toggleSmartCafeTheme() === 'dark';
    },

    storeBoolean(key, value) {
        try {
            window.localStorage.setItem(key, JSON.stringify(value));
        } catch {
            // The UI remains usable when storage is blocked by the browser.
        }
    },
}));

Alpine.data('orderMenu', (config = {}) => ({
    cart: [],
    activeMenu: null,
    activeQuantity: 1,
    activeNotes: '',
    selectedChips: {},
    showSheet: false,
    showPaymentModal: false,
    showQrisModal: false,
    searchQuery: '',
    orderType: config.orderType ?? 'dine-in',
    customerName: config.customerName ?? '',
    whatsappNumber: config.whatsappNumber ?? '',
    tableNumber: config.tableNumber ?? '',
    paymentMethod: config.paymentMethod ?? '',
    tableLocked: config.tableLocked ?? false,

    openAddSheet(menu) {
        this.activeMenu = menu;
        this.activeQuantity = 1;
        this.activeNotes = '';
        this.selectedChips = {};

        const category = menu.categoryName.toLowerCase();
        if (['coffee', 'kopi', 'teh', 'tea', 'drink'].some((name) => category.includes(name))) {
            this.selectedChips.ice = 'Normal Ice';
            this.selectedChips.sugar = 'Normal Sugar';
        }

        this.showSheet = true;
    },

    selectChip(group, note) {
        this.selectedChips[group] = this.selectedChips[group] === note ? '' : note;
    },

    getFinalNotes() {
        const notes = Object.values(this.selectedChips).filter(Boolean);
        if (this.activeNotes.trim()) notes.push(this.activeNotes.trim());

        return notes.join(', ');
    },

    addToCart() {
        if (!this.activeMenu) return;

        const notes = this.getFinalNotes();
        const existingItem = this.cart.find(
            (item) => item.menuId === this.activeMenu.id && item.notes === notes,
        );

        if (existingItem) {
            existingItem.quantity += this.activeQuantity;
        } else {
            this.cart.push({
                menuId: this.activeMenu.id,
                name: this.activeMenu.name,
                price: this.activeMenu.price,
                quantity: this.activeQuantity,
                notes,
            });
        }

        this.showSheet = false;

        window.Swal?.fire({
            title: 'Berhasil!',
            text: `${this.activeMenu.name} ditambahkan ke keranjang`,
            icon: 'success',
            toast: true,
            position: 'top-end',
            showConfirmButton: false,
            timer: 1800,
            timerProgressBar: true,
        });
    },

    updateQuantity(index, amount) {
        this.cart[index].quantity += amount;
        if (this.cart[index].quantity <= 0) this.cart.splice(index, 1);
    },

    removeFromCart(index) {
        this.cart.splice(index, 1);
    },

    get totalItems() {
        return this.cart.reduce((sum, item) => sum + item.quantity, 0);
    },

    get totalPrice() {
        return this.cart.reduce((sum, item) => sum + item.price * item.quantity, 0);
    },

    formatPrice(price) {
        return new Intl.NumberFormat('id-ID', {
            style: 'currency',
            currency: 'IDR',
            maximumFractionDigits: 0,
        }).format(price);
    },

    alert(title, text) {
        if (window.Swal) {
            window.Swal.fire(title, text, 'warning');
        } else {
            window.alert(`${title}: ${text}`);
        }
    },

    checkout() {
        if (this.cart.length === 0) return this.alert('Keranjang Kosong', 'Silakan pilih menu terlebih dahulu.');
        if (!this.customerName.trim()) return this.alert('Nama Pelanggan', 'Nama wajib diisi.');
        if (!this.whatsappNumber.trim()) return this.alert('Nomor WhatsApp', 'Nomor WhatsApp wajib diisi.');
        if (this.orderType === 'dine-in' && !this.tableNumber.trim()) {
            return this.alert('Nomor Meja', 'Nomor meja wajib diisi untuk dine-in.');
        }

        this.showPaymentModal = true;
    },

    submitOrder(method) {
        this.paymentMethod = method;
        if (method === 'qris') {
            this.showPaymentModal = false;
            this.showQrisModal = true;
        } else {
            this.submitForm();
        }
    },

    verifyQris() {
        this.paymentMethod = 'qris';
        this.showQrisModal = false;
        this.submitForm();
    },

    submitForm() {
        const form = document.getElementById('checkout-form');
        if (!form) return;

        form.querySelectorAll('.dynamic-item-input').forEach((element) => element.remove());

        this.cart.forEach((item, index) => {
            const fields = {
                menu_id: item.menuId,
                quantity: item.quantity,
                ...(item.notes ? { notes_text: item.notes } : {}),
            };

            Object.entries(fields).forEach(([field, value]) => {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = `items[${index}][${field}]`;
                input.value = value;
                input.className = 'dynamic-item-input';
                form.appendChild(input);
            });
        });

        if (this.orderType === 'takeaway') this.tableNumber = '';

        this.$nextTick(() => HTMLFormElement.prototype.submit.call(form));
    },
}));

Alpine.start();
