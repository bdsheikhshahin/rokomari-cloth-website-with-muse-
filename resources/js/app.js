import Alpine from 'alpinejs';

window.Alpine = Alpine;

function csrf() {
    return document.querySelector('meta[name="csrf-token"]')?.content || '';
}

async function postJson(url, body = {}) {
    const res = await fetch(url, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf(), 'Accept': 'application/json' },
        body: JSON.stringify(body),
    });
    return res.json();
}

function fmtCountdown(expiresAt) {
    const end = new Date(expiresAt).getTime();
    const diff = Math.max(0, end - Date.now());
    const m = Math.floor(diff / 60000);
    const s = Math.floor((diff % 60000) / 1000);
    return m + ':' + String(s).padStart(2, '0');
}

function tickCountdowns() {
    document.querySelectorAll('.countdown').forEach((el) => {
        const exp = el.getAttribute('data-expires');
        if (exp) el.textContent = fmtCountdown(exp);
    });
}
setInterval(tickCountdowns, 1000);
document.addEventListener('DOMContentLoaded', tickCountdowns);

/** Bangla toast (same look as the session toasts in layouts/app). */
function showToast(message, ok = false) {
    let el = document.getElementById('rs-toast');
    if (!el) {
        el = document.createElement('div');
        el.id = 'rs-toast';
        document.body.appendChild(el);
    }
    el.textContent = message;
    el.className = 'fixed top-20 left-1/2 -translate-x-1/2 z-[70] text-white font-bold px-5 py-3 rounded-full shadow-xl text-sm ' + (ok ? 'bg-green-600' : 'bg-red-600');
    el.style.display = 'block';
    clearTimeout(el._t);
    el._t = setTimeout(() => { el.style.display = 'none'; }, 4500);
}

/** Map the API's English failure messages to Bangla for the shopper. */
function friendlyCartError(message) {
    const m = String(message || '');
    if (/no longer available|no longer available in the requested quantity/i.test(m)) {
        return 'দুঃখিত! এই শাড়িটি আরেকজন কাস্টমার এইমাত্র সিলেক্ট করেছেন।';
    }
    if (/not available/i.test(m)) {
        return 'দুঃখিত, এই শাড়িটি এখন আর অ্যাভেইলেবল নেই।';
    }
    return m || 'দুঃখিত, এই শাড়িটি আর নেওয়া যাচ্ছে না।';
}

/**
 * Apply one product's live reservation state to its card / product page.
 * States: free (add button), taken by another shopper (amber badge +
 * disabled button + hold countdown), mine (green badge + "in your cart").
 */
function applyReservationState(root, st) {
    const mine = !!st.is_reserved_by_me;
    const taken = !mine && (st.available ?? 1) <= 0;
    const toggle = (sel, show) => root.querySelectorAll(sel).forEach((el) => el.classList.toggle('hidden', !show));
    toggle('.rs-badge-others', taken);
    toggle('.rs-badge-mine', mine);
    toggle('.rs-add-btn', !taken && !mine);
    toggle('.rs-reserved-btn', taken);
    toggle('.rs-mine-btn', mine);
    toggle('.rs-buy-area', !taken && !mine);
    if (taken && st.others_expires_at) {
        root.querySelectorAll('.rs-badge-others .countdown').forEach((el) => el.setAttribute('data-expires', st.others_expires_at));
        tickCountdowns();
    }
}

window.cartStore = function () {
    return {
        openCart: false,
        helpOpen: false,
        viewer: { open: false, src: '' },
        cart: { count: 0, subtotal: 0, delivery_charge: 0, total: 0, items: [] },
        async initCart() {
            try {
                const data = await fetch('/api/cart', { headers: { Accept: 'application/json' } }).then((r) => r.json());
                if (data.cart) this.cart = data.cart;
            } catch (e) { /* cart loads lazily */ }
            tickCountdowns();
            this.refreshReservationStatus();
            setInterval(() => this.refreshReservationStatus(), 10000);
            // Reservation status polling — frees items whose hold expired.
            setInterval(async () => {
                if (!this.cart.items.length) return;
                try {
                    const data = await postJson('/api/reservations/status', { ids: this.cart.items.map((i) => i.product_id) });
                    const expired = this.cart.items.filter((i) => data[i.product_id] && !data[i.product_id].is_reserved_by_me);
                    if (expired.length) {
                        const fresh = await fetch('/api/cart', { headers: { Accept: 'application/json' } }).then((r) => r.json());
                        if (fresh.cart) this.cart = fresh.cart;
                    }
                } catch (e) { /* ignore */ }
            }, 30000);
        },
        /**
         * Live reservation status — refresh every product card on this page
         * so a shopper sees instantly when another customer selects a piece
         * (amber "someone else selected it" badge + hold countdown).
         */
        async refreshReservationStatus() {
            const roots = [...document.querySelectorAll('[data-product-id]')];
            if (!roots.length) return;
            const ids = [...new Set(roots.map((r) => parseInt(r.dataset.productId, 10)).filter(Boolean))];
            if (!ids.length) return;
            try {
                const data = await postJson('/api/reservations/status', { ids });
                roots.forEach((root) => {
                    const st = data[root.dataset.productId];
                    if (st) applyReservationState(root, st);
                });
            } catch (e) { /* ignore — next poll retries */ }
        },
        async addToCart(productId, qty, event) {
            const btn = event?.currentTarget;
            if (btn) {
                const dot = document.createElement('span');
                dot.className = 'fly-dot';
                const r = btn.getBoundingClientRect();
                dot.style.left = r.left + r.width / 2 + 'px';
                dot.style.top = r.top + 'px';
                document.body.appendChild(dot);
                setTimeout(() => dot.remove(), 750);
                btn.disabled = true;
                btn.textContent = 'যোগ হচ্ছে...';
            }
            try {
                const data = await postJson('/api/cart/add', { product_id: productId, quantity: qty || 1 });
                if (data.ok && data.cart) {
                    this.cart = data.cart;
                    window.dataLayer = window.dataLayer || [];
                    window.dataLayer.push({ event: 'add_to_cart', ecommerce: { items: [{ item_id: String(productId), quantity: qty || 1 }] } });
                    this.openCart = true;
                } else {
                    showToast(friendlyCartError(data.message));
                    this.refreshReservationStatus();
                }
            } catch (e) {
                showToast('নেটওয়ার্ক সমস্যা — আবার চেষ্টা করুন।');
            } finally {
                if (btn) { btn.disabled = false; btn.textContent = '🛒 কার্টে যোগ করুন'; }
            }
        },
        async changeQty(productId, qty) {
            const data = await postJson('/api/cart/update', { product_id: productId, quantity: qty });
            if (data.cart) this.cart = data.cart;
            if (!data.ok) showToast(friendlyCartError(data.message) || 'পরিমাণ পরিবর্তন করা যায়নি।');
        },
        async removeItem(productId) {
            const data = await postJson('/api/cart/remove', { product_id: productId });
            if (data.cart) {
                this.cart = data.cart;
                window.dataLayer = window.dataLayer || [];
                window.dataLayer.push({ event: 'remove_from_cart', ecommerce: { items: [{ item_id: String(productId) }] } });
            }
        },
        async lookupCustomer(phone) {
            const digits = (phone || '').replace(/\D/g, '');
            if (digits.length !== 11) return;
            try {
                const res = await fetch('/api/customer/lookup?phone=' + digits, { headers: { Accept: 'application/json' } });
                const c = await res.json();
                if (c) {
                    const name = document.querySelector('input[name="customer_name"]');
                    const addr = document.querySelector('#address-input');
                    if (name && !name.value) name.value = c.name || '';
                    if (addr && !addr.value) addr.value = c.address || '';
                }
            } catch (e) { /* ignore */ }
        },
    };
};

Alpine.start();
