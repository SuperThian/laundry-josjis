import Alpine from 'alpinejs';
import Chart from 'chart.js/auto';
import { createIcons } from 'lucide';
import * as icons from './icons.js';

window.Alpine = Alpine;
window.Chart = Chart;

window.rupiah = (n) => 'Rp' + Math.round(Number(n) || 0).toLocaleString('id-ID');

// Modul halaman (Alpine component) didaftarkan dari resources/js/pages/*.js
const pages = import.meta.glob('./pages/*.js', { eager: true });
Object.values(pages).forEach((m) => typeof m.default === 'function' && m.default(Alpine));

// Ikon Lucide: <i data-lucide="nama"></i>; dirender ulang saat DOM berubah (Alpine/AJAX).
let iconTimer;
const renderIcons = () => createIcons({ icons, attrs: { 'stroke-width': 1.8 } });
window.refreshIcons = renderIcons;
document.addEventListener('DOMContentLoaded', () => {
    renderIcons();
    new MutationObserver(() => {
        clearTimeout(iconTimer);
        iconTimer = setTimeout(renderIcons, 30);
    }).observe(document.body, { childList: true, subtree: true });
});

// Toast sederhana: Alpine.store('toast').show('pesan', 'success'|'error')
Alpine.store('toast', {
    items: [],
    show(text, tone = 'success') {
        const id = Date.now() + Math.random();
        this.items.push({ id, text, tone });
        setTimeout(() => { this.items = this.items.filter((t) => t.id !== id); }, 4500);
    },
});

// Scroll reveal (fade + translate) memakai IntersectionObserver; tanpa JS/observer konten tetap terlihat.
document.addEventListener('DOMContentLoaded', () => {
    const els = document.querySelectorAll('[data-reveal]');
    if (!els.length) return;
    if (!('IntersectionObserver' in window) || matchMedia('(prefers-reduced-motion: reduce)').matches) {
        els.forEach((e) => e.classList.add('in'));
        return;
    }
    const io = new IntersectionObserver((entries) => {
        entries.forEach((en) => { if (en.isIntersecting) { en.target.classList.add('in'); io.unobserve(en.target); } });
    }, { rootMargin: '0px 0px -8% 0px', threshold: 0.08 });
    els.forEach((e) => io.observe(e));
});

Alpine.start();
