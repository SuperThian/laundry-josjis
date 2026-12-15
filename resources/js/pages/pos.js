// Kasir/POS: perhitungan di sini hanya untuk tampilan; server menghitung ulang seluruh harga.
export default (Alpine) => {
    Alpine.data('pos', (cfg) => ({
        catalog: cfg.catalog,
        shift: cfg.shift,
        activeCat: cfg.catalog[0]?.id ?? null,
        source: 'walk_in',
        customer: null,
        custQuery: '',
        custResults: [],
        name: '', phone: '', email: '', notes: '',
        cart: [],
        payTerm: 'now',
        method: cfg.canPay ? (cfg.shift ? 'cash' : 'transfer') : 'midtrans',
        tendered: '',
        reference: '',
        lookupQ: '',
        lookupMsg: '',
        lookupBusy: false,
        submitting: false,
        timer: null,

        init() {
            if (cfg.restore) {
                try { this.cart = JSON.parse(cfg.restore); } catch (e) { this.cart = []; }
            }
        },

        get services() {
            return this.catalog.find((c) => c.id === this.activeCat)?.services ?? [];
        },
        service(id) {
            for (const c of this.catalog) { const s = c.services.find((x) => x.id === id); if (s) return s; }
            return null;
        },
        num(v) { return parseFloat(String(v).replace(',', '.')) || 0; },

        // ---- keranjang
        inCart(vid) { return this.cart.some((l) => l.variantId === vid); },
        pick(svc, v) {
            if (!v.available) return;
            const i = this.cart.findIndex((l) => l.variantId === v.id);
            if (i >= 0) { this.cart.splice(i, 1); return; }
            this.cart.push({ variantId: v.id, serviceId: svc.id, speed: v.speed, price: v.price, qty: '', addons: {} });
        },
        remove(i) { this.cart.splice(i, 1); },
        toggleAddon(l, a, on) {
            if (a.group === 'scent' && on) {
                this.service(l.serviceId).addons.filter((x) => x.group === 'scent').forEach((x) => delete l.addons[x.id]);
            }
            if (on) l.addons[a.id] = 1; else delete l.addons[a.id];
        },
        billed(l) {
            const s = this.service(l.serviceId); let q = this.num(l.qty);
            if (s.unit === 'pcs') return Math.ceil(q);
            if (s.step > 0) q = Math.ceil(q / s.step) * s.step;
            if (s.min > 0 && q < s.min) q = s.min;
            return q;
        },
        lineCalc() {
            const seen = {};
            return this.cart.map((l) => {
                const s = this.service(l.serviceId); const b = this.num(l.qty) > 0 ? this.billed(l) : 0;
                let add = 0;
                s.addons.forEach((a) => {
                    const on = l.addons[a.id]; if (!on || b <= 0) return;
                    if (a.unit === 'kg') add += Math.round(a.price * b);
                    else if (a.unit === 'pcs') add += a.price * Math.max(1, parseInt(on) || 1);
                    else if (!seen[a.id]) { add += a.price; seen[a.id] = 1; }
                });
                return { billed: b, line: Math.round(l.price * b), add, below: s.min > 0 && this.num(l.qty) > 0 && this.num(l.qty) < s.min };
            });
        },
        get total() { return this.lineCalc().reduce((t, x) => t + x.line + x.add, 0); },
        get change() { const t = this.num(this.tendered); return t > this.total ? t - this.total : 0; },
        get valid() {
            return this.cart.length > 0 && this.cart.every((l) => this.num(l.qty) > 0)
                && (this.payTerm === 'on_pickup' || (this.method === 'cash' ? !!this.shift && (this.tendered === '' || this.num(this.tendered) >= this.total) : this.method === 'transfer' ? this.reference.trim() !== '' : true));
        },
        fmt(n) { return String(Math.round(n * 100) / 100).replace('.', ','); },

        // ---- pelanggan
        searchCustomer() {
            clearTimeout(this.timer);
            if (this.custQuery.trim().length < 2) { this.custResults = []; return; }
            this.timer = setTimeout(async () => {
                const r = await fetch(cfg.customersUrl + '?q=' + encodeURIComponent(this.custQuery), { headers: { Accept: 'application/json' } });
                if (r.ok) this.custResults = await r.json();
            }, 250);
        },
        chooseCustomer(c) { this.customer = c; this.custResults = []; this.custQuery = ''; this.name = ''; this.phone = ''; this.email = ''; },
        clearCustomer() { this.customer = null; },

        // ---- cari booking
        async lookup() {
            if (!this.lookupQ.trim()) return;
            this.lookupBusy = true; this.lookupMsg = '';
            try {
                const r = await fetch(cfg.lookupUrl + '?q=' + encodeURIComponent(this.lookupQ.trim()), { headers: { Accept: 'application/json' } });
                const j = r.ok ? await r.json() : { found: false, message: 'Pencarian gagal. Coba lagi.' };
                if (j.found) { window.location.href = j.url; return; }
                this.lookupMsg = j.message;
            } catch (e) { this.lookupMsg = 'Pencarian gagal. Periksa koneksi.'; }
            this.lookupBusy = false;
        },
    }));
};
