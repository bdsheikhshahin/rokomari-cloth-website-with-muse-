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
        return 'দুঃখিত! এই শাড়িটি আরেকজন কাস্টমার এইমাত্র পছন্দ করেছেন।';
    }
    if (/not available/i.test(m)) {
        return 'দুঃখিত, এই শাড়িটি এখন আর অ্যাভেইলেবল নেই।';
    }
    return m || 'দুঃখিত, এই শাড়িটি আর নেওয়া যাচ্ছে না।';
}

/**
 * Apply one product's live reservation state to its card / product page.
 * States (same wording as the live site): free ("🟢 অর্ডার করা যাবে" +
 * "❤️ এই শাড়িটি পছন্দ"), taken by another shopper
 * ("⏳ অন্য একজন পছন্দ করেছেন", button disabled), mine
 * ("✓ পছন্দের তালিকায় যোগ হয়েছে", green button).
 */
function applyReservationState(root, st) {
    const mine = !!st.is_reserved_by_me;
    const taken = !mine && (st.available ?? 1) <= 0;
    const toggle = (sel, show) => root.querySelectorAll(sel).forEach((el) => el.classList.toggle('hidden', !show));
    toggle('.rs-status-available', !taken && !mine);
    toggle('.rs-status-reserved', taken);
    toggle('.rs-status-mine', mine);
    toggle('.rs-select-btn', !taken && !mine);
    toggle('.rs-selected-btn', mine);
    toggle('.rs-reserved-btn', taken);
    toggle('.rs-qty', !taken && !mine);
    toggle('.rs-buy-area', !taken && !mine);
}

window.cartStore = function () {
    return {
        helpOpen: false,
        viewer: { open: false, src: '' },
        cart: { count: 0, subtotal: 0, delivery_charge: 0, total: 0, items: [] },
        /** Fixed order box (category/lot/product pages) is shown or not. */
        orderBoxVisible: false,
        /** Measured height of the order box — the help/Messenger floats ride above it. */
        orderBoxHeight: 0,
        async initCart() {
            try {
                const data = await fetch('/api/cart', { headers: { Accept: 'application/json' } }).then((r) => r.json());
                if (data.cart) this.cart = data.cart;
            } catch (e) { /* cart loads lazily */ }
            this.syncOrderBox();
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
                        if (fresh.cart) { this.cart = fresh.cart; this.syncOrderBox(); }
                    }
                } catch (e) { /* ignore */ }
            }, 30000);
            // Advance-payment acknowledgement: hide the error once ticked.
            document.querySelector('.lcm-advance-confirm-input')?.addEventListener('change', (e) => {
                if (e.target.checked) document.querySelector('.lcm-advance-confirm-error')?.classList.add('hidden');
            });
            window.addEventListener('resize', () => this.syncOrderBox());
        },
        /**
         * Show/hide the fixed "আপনার পছন্দের শাড়ি" box, render its chips,
         * and keep the page bottom + floating buttons clear of it
         * (same idea as the live site's floating-box padding logic).
         */
        syncOrderBox() {
            const box = document.getElementById('lcm-order-box');
            if (!box) { this.orderBoxVisible = false; this.orderBoxHeight = 0; return; }
            const show = this.cart.count > 0;
            box.style.display = show ? 'block' : 'none';
            this.orderBoxVisible = show;
            this.renderOrderBox();
            this.$nextTick(() => {
                this.orderBoxHeight = show ? box.offsetHeight : 0;
                const main = document.querySelector('main');
                if (main) main.style.paddingBottom = show ? (box.offsetHeight + 24) + 'px' : '';
            });
        },
        /** Chips inside the order box: code (+ qty) with a remove ✕. */
        renderOrderBox() {
            const wrap = document.getElementById('lcm-selected-products');
            const count = document.getElementById('lcm-selected-count');
            if (count) count.textContent = this.cart.count;
            if (!wrap) return;
            wrap.innerHTML = this.cart.items.map((item) => {
                const code = String(item.code || '').replace(/</g, '&lt;');
                const qty = item.quantity > 1 ? ' × ' + item.quantity : '';
                return '<span style="display:inline-block;padding:5px 8px;margin:5px;background:#f0f0f0;border-radius:4px">' + code + qty + ' <button type="button" data-remove="' + item.product_id + '" style="font-weight:700;color:#b00000" title="বাদ দিন">✕</button></span>';
            }).join('');
            wrap.querySelectorAll('[data-remove]').forEach((btn) => btn.addEventListener('click', () => this.removeItem(parseInt(btn.dataset.remove, 10))));
        },
        /** "🛍️ পছন্দের শাড়ি অর্ডার করুন" — reveal the inline order form. */
        showOrderForm() {
            if (!this.cart.count) { showToast('অর্ডার করতে অন্তত একটি শাড়ি পছন্দ করুন।'); return; }
            const form = document.getElementById('lcm-order-form');
            if (!form) return;
            form.style.display = 'block';
            form.scrollIntoView({ behavior: 'smooth', block: 'start' });
            form.querySelector('input[name="customer_name"]')?.focus({ preventScroll: true });
        },
        /** Inline order form submit guard: needs a selection + advance ack. */
        validateInlineOrder() {
            if (!this.cart.count) { showToast('অর্ডার করতে অন্তত একটি শাড়ি পছন্দ করুন।'); return false; }
            const ack = document.querySelector('.lcm-advance-confirm-input');
            if (ack && !ack.checked) {
                const err = document.querySelector('.lcm-advance-confirm-error');
                if (err) err.classList.remove('hidden');
                ack.focus();
                return false;
            }
            return true;
        },
        /**
         * Live reservation status — refresh every product card on this page
         * so a shopper sees instantly when another customer selects a piece
         * ("⏳ অন্য একজন পছন্দ করেছেন").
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
        /**
         * "❤️ এই শাড়িটি পছন্দ" toggle: select it (reserve) or, if it is
         * already in my list, remove it again.
         */
        async toggleSelect(productId, event, qty) {
            const mine = this.cart.items.some((i) => i.product_id === productId);
            if (mine) { await this.removeItem(productId); return; }
            let q = qty || 1;
            const card = event?.currentTarget?.closest('[data-product-id]');
            const sel = card?.querySelector('.rs-qty');
            if (sel) q = parseInt(sel.value, 10) || 1;
            await this.addToCart(productId, q, event);
        },
        async addToCart(productId, qty, event) {
            const btn = event?.currentTarget;
            const originalText = btn ? btn.textContent : '';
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
                    this.syncOrderBox();
                    this.refreshReservationStatus();
                } else {
                    showToast(friendlyCartError(data.message));
                    this.refreshReservationStatus();
                }
            } catch (e) {
                showToast('নেটওয়ার্ক সমস্যা — আবার চেষ্টা করুন।');
            } finally {
                if (btn) { btn.disabled = false; btn.textContent = originalText; }
            }
        },
        async changeQty(productId, qty) {
            const data = await postJson('/api/cart/update', { product_id: productId, quantity: qty });
            if (data.cart) { this.cart = data.cart; this.syncOrderBox(); }
            if (!data.ok) showToast(friendlyCartError(data.message) || 'পরিমাণ পরিবর্তন করা যায়নি।');
        },
        async removeItem(productId) {
            const data = await postJson('/api/cart/remove', { product_id: productId });
            if (data.cart) {
                this.cart = data.cart;
                window.dataLayer = window.dataLayer || [];
                window.dataLayer.push({ event: 'remove_from_cart', ecommerce: { items: [{ item_id: String(productId) }] } });
                this.syncOrderBox();
                this.refreshReservationStatus();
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
