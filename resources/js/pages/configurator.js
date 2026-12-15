// Konfigurator layanan: aturan harga mengikuti PricingService (min kg, pembulatan, add-on per order/kg/pcs).
export default (Alpine) => {
    Alpine.data('configurator', (cfg) => ({
        cfg,
        variantId: null,
        qty: cfg.defaultQty,
        scent: '',
        extras: {}, // id => qty (add-on non-pewangi yang dicentang)
        date: cfg.date || '',
        time: cfg.time || '',
        slots: [],
        slotsMsg: '',
        loadingSlots: false,
        avail: {}, // variant id => {available, reason}
        submitting: false,

        init() {
            const first = cfg.variants.find((v) => v.isDefault && !v.closed) || cfg.variants.find((v) => !v.closed) || cfg.variants[0];
            this.variantId = first ? first.id : null;
            if (this.date) {
                this.loadSlots(true);
            }
        },

        get isKg() { return cfg.unit === 'kg'; },
        get stepQty() { return this.isKg ? 0.5 : 1; },
        get minInput() { return this.isKg ? 0.5 : 1; },
        get scents() { return cfg.addons.filter((a) => a.group === 'scent'); },
        get others() { return cfg.addons.filter((a) => a.group !== 'scent'); },
        get variant() { return cfg.variants.find((v) => v.id === this.variantId); },

        isAvailable(v) {
            if (v.closed) return false;
            const a = this.avail[v.id];
            return !a || a.available;
        },
        reason(v) {
            if (v.closed) return v.closedNote;
            const a = this.avail[v.id];
            return a && !a.available ? a.reason : null;
        },

        inc() { this.qty = Math.round((Number(this.qty) + this.stepQty) * 100) / 100; },
        dec() { this.qty = Math.max(this.minInput, Math.round((Number(this.qty) - this.stepQty) * 100) / 100); },
        normalize() {
            let q = parseFloat(String(this.qty).replace(',', '.'));
            if (!isFinite(q) || q < this.minInput) q = this.minInput;
            this.qty = this.isKg ? Math.round(q * 2) / 2 : Math.ceil(q);
        },

        get billed() {
            let q = Number(this.qty) || 0;
            if (!this.isKg) return Math.ceil(q);
            if (cfg.step > 0) q = Math.ceil(q / cfg.step - 1e-9) * cfg.step;
            if (cfg.minQty > 0 && q < cfg.minQty) q = cfg.minQty;
            return q;
        },
        get belowMin() { return this.isKg && cfg.minQty > 0 && Number(this.qty) < cfg.minQty; },
        get basePrice() { return this.variant ? Math.round(this.variant.price * this.billed + 1e-9) : 0; },

        toggleExtra(a, on) {
            if (on) this.extras[a.id] = 1; else delete this.extras[a.id];
        },
        setExtraQty(a, n) { this.extras[a.id] = Math.max(1, Math.min(99, n)); },

        // Daftar add-on terpilih: [{addon, qty, total}]
        get selectedAddons() {
            const out = [];
            const ids = Object.keys(this.extras).map(Number);
            if (this.scent) ids.unshift(Number(this.scent));
            ids.forEach((id) => {
                const a = cfg.addons.find((x) => x.id === id);
                if (!a) return;
                const q = a.unit === 'kg' ? this.billed : a.unit === 'pcs' ? (this.extras[id] || 1) : 1;
                out.push({ addon: a, qty: q, total: Math.round(a.price * q + 1e-9) });
            });
            return out;
        },
        get addonsTotal() { return this.selectedAddons.reduce((s, x) => s + x.total, 0); },
        get total() { return this.basePrice + this.addonsTotal; },
        fmt(n) { return window.rupiah(n); },
        qtyLabel(n) { return String(Math.round(n * 100) / 100).replace('.', ','); },

        get canSubmit() {
            return this.variant && this.isAvailable(this.variant) && Number(this.qty) >= this.minInput && !(this.date && !this.time);
        },

        async loadSlots(keepTime = false) {
            this.slots = [];
            this.slotsMsg = '';
            if (!this.date) { this.avail = {}; this.time = ''; return; }
            if (!keepTime) this.time = '';
            this.loadingSlots = true;
            try {
                const r = await fetch(`${cfg.urls.slots}?date=${this.date}`, { headers: { Accept: 'application/json' } });
                const j = await r.json();
                this.slots = j.slots || [];
                this.slotsMsg = j.open ? '' : (j.reason || 'Tidak ada slot tersedia.');
                if (this.time && !this.slots.includes(this.time)) this.time = '';
            } catch (e) {
                this.slotsMsg = 'Gagal memuat jam kedatangan. Coba lagi.';
            }
            this.loadingSlots = false;
            this.checkAvailability();
        },

        pickTime(t) {
            this.time = t;
            this.checkAvailability();
        },

        async checkAvailability() {
            if (!this.date) { this.avail = {}; return; }
            const qs = new URLSearchParams({ service_id: cfg.urls.serviceId, date: this.date, time: this.time || '' });
            try {
                const r = await fetch(`${cfg.urls.check}?${qs}`, { headers: { Accept: 'application/json' } });
                const j = await r.json();
                this.avail = {};
                (j.variants || []).forEach((v) => { this.avail[v.id] = v; });
                if (this.variant && !this.isAvailable(this.variant)) {
                    const alt = cfg.variants.find((v) => this.isAvailable(v));
                    if (alt) this.variantId = alt.id;
                }
            } catch (e) { /* abaikan; server tetap memvalidasi */ }
        },
    }));
};
