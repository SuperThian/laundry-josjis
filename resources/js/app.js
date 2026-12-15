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

Alpine.start();
