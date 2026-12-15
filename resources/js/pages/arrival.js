// Pemilih jadwal kedatangan (tanggal + slot jam) untuk keranjang & checkout.
export default (Alpine) => {
    Alpine.data('arrivalPicker', (opts) => ({
        date: opts.date || '',
        time: opts.time || '',
        slots: opts.slots || [],
        msg: '',
        loading: false,
        async load() {
            this.slots = [];
            this.msg = '';
            if (!this.date) { this.time = ''; return; }
            this.loading = true;
            try {
                const r = await fetch(`${opts.url}?date=${this.date}`, { headers: { Accept: 'application/json' } });
                const j = await r.json();
                this.slots = j.slots || [];
                this.msg = j.open ? '' : (j.reason || 'Tidak ada slot tersedia.');
                if (!this.slots.includes(this.time)) this.time = '';
            } catch (e) {
                this.msg = 'Gagal memuat jam kedatangan. Coba lagi.';
            }
            this.loading = false;
        },
    }));
};
