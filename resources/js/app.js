import './bootstrap';

import Alpine from 'alpinejs';
import focus from '@alpinejs/focus';
import { initFlowbite } from 'flowbite';

window.Alpine = Alpine;

Alpine.plugin(focus);

Alpine.data('layoutShell', () => ({
    sidebarOpen: false,
    collapsed: document.documentElement.dataset.sidebarCollapsed === 'true',
    hoveredLabel: null,
    tooltipTop: 0,

    init() {
        window.matchMedia('(min-width: 1280px)').addEventListener('change', (event) => {
            if (event.matches && localStorage.getItem('sidebar-collapsed') === null) {
                this.setCollapsed(false);
            }
        });
    },

    setCollapsed(value) {
        this.collapsed = value;
        document.documentElement.dataset.sidebarCollapsed = value ? 'true' : 'false';
    },

    toggleSidebar() {
        this.setCollapsed(! this.collapsed);
        localStorage.setItem('sidebar-collapsed', this.collapsed ? 'true' : 'false');
    },
}));

Alpine.start();

// Flowbite v4 tidak melakukan inisialisasi otomatis, jadi panggil setelah DOM siap.
const bootFlowbite = () => initFlowbite();

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', bootFlowbite);
} else {
    bootFlowbite();
}
