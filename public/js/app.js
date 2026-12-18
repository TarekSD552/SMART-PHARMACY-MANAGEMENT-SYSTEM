/**
 * SMART PHARMACY MANAGEMENT SYSTEM
 * Enterprise Core Application Javascript (Phase 1)
 */

(function () {
    'use strict';

    // 1. THEME MANAGER (Light & Dark Mode with Persistence)
    const THEME_KEY = 'smart_pharmacy_theme';
    const SIDEBAR_KEY = 'smart_pharmacy_sidebar_collapsed';

    const getStoredTheme = () => localStorage.getItem(THEME_KEY);
    const setStoredTheme = (theme) => localStorage.setItem(THEME_KEY, theme);

    const getPreferredTheme = () => {
        const stored = getStoredTheme();
        if (stored) return stored;
        return window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
    };

    const setTheme = (theme) => {
        document.documentElement.setAttribute('data-bs-theme', theme);
        setStoredTheme(theme);
        updateThemeIcons(theme);

        // Notify charts or components of theme change
        window.dispatchEvent(new CustomEvent('themeChanged', { detail: { theme } }));
    };

    const updateThemeIcons = (theme) => {
        const themeToggles = document.querySelectorAll('.theme-toggle-btn');
        themeToggles.forEach(btn => {
            const icon = btn.querySelector('i');
            if (icon) {
                if (theme === 'dark') {
                    icon.className = 'bi bi-sun-fill text-warning';
                    btn.setAttribute('title', 'Switch to Light Mode');
                } else {
                    icon.className = 'bi bi-moon-stars-fill text-secondary';
                    btn.setAttribute('title', 'Switch to Dark Mode');
                }
            }
        });
    };

    // Initialize Theme immediately
    const initialTheme = getPreferredTheme();
    setTheme(initialTheme);

    document.addEventListener('DOMContentLoaded', () => {
        updateThemeIcons(initialTheme);

        // Theme Toggle Button Clicks
        document.querySelectorAll('.theme-toggle-btn').forEach(btn => {
            btn.addEventListener('click', (e) => {
                e.preventDefault();
                const current = document.documentElement.getAttribute('data-bs-theme');
                const nextTheme = current === 'dark' ? 'light' : 'dark';
                setTheme(nextTheme);
            });
        });

        // 2. SIDEBAR MANAGER
        let tooltipInstances = [];
        const initSidebarTooltips = () => {
            if (!window.bootstrap || !bootstrap.Tooltip) return;
            // Clean up existing
            tooltipInstances.forEach(t => t.dispose());
            tooltipInstances = [];

            if (document.body.classList.contains('sidebar-collapsed')) {
                const links = document.querySelectorAll('.app-sidebar .nav-link[data-bs-toggle="tooltip"]');
                links.forEach(el => {
                    tooltipInstances.push(new bootstrap.Tooltip(el, { trigger: 'hover', boundary: 'window' }));
                });
            }
        };

        const isCollapsedStored = localStorage.getItem(SIDEBAR_KEY) === 'true';
        if (isCollapsedStored && window.innerWidth >= 992) {
            document.body.classList.add('sidebar-collapsed');
        }
        initSidebarTooltips();

        const sidebarToggles = document.querySelectorAll('.sidebar-toggle-btn');
        sidebarToggles.forEach(btn => {
            btn.addEventListener('click', (e) => {
                e.preventDefault();
                if (window.innerWidth < 992) {
                    document.body.classList.toggle('sidebar-mobile-show');
                } else {
                    document.body.classList.toggle('sidebar-collapsed');
                    localStorage.setItem(SIDEBAR_KEY, document.body.classList.contains('sidebar-collapsed'));
                    initSidebarTooltips();
                }
            });
        });

        // Close mobile sidebar when clicking backdrop overlay
        const overlay = document.querySelector('.sidebar-overlay');
        if (overlay) {
            overlay.addEventListener('click', () => {
                document.body.classList.remove('sidebar-mobile-show');
            });
        }

        // Close mobile sidebar on navigation
        document.querySelectorAll('.app-sidebar .nav-link').forEach(link => {
            link.addEventListener('click', () => {
                if (window.innerWidth < 992) {
                    document.body.classList.remove('sidebar-mobile-show');
                }
            });
        });

        // 3. FULLSCREEN TOGGLE
        const fullscreenBtn = document.getElementById('fullscreenToggleBtn');
        if (fullscreenBtn) {
            fullscreenBtn.addEventListener('click', (e) => {
                e.preventDefault();
                if (!document.fullscreenElement) {
                    document.documentElement.requestFullscreen().catch(() => {});
                    fullscreenBtn.querySelector('i').className = 'bi bi-fullscreen-exit';
                } else {
                    if (document.exitFullscreen) {
                        document.exitFullscreen();
                        fullscreenBtn.querySelector('i').className = 'bi bi-arrows-fullscreen';
                    }
                }
            });

            document.addEventListener('fullscreenchange', () => {
                const icon = fullscreenBtn.querySelector('i');
                if (icon) {
                    icon.className = document.fullscreenElement ? 'bi bi-fullscreen-exit' : 'bi bi-arrows-fullscreen';
                }
            });
        }

        // 4. COMMAND PALETTE KEYBOARD SHORTCUT (Ctrl + K)
        window.addEventListener('keydown', (e) => {
            if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
                e.preventDefault();
                const searchModal = document.getElementById('globalSearchModal');
                if (searchModal && window.bootstrap) {
                    const modal = bootstrap.Modal.getOrCreateInstance(searchModal);
                    modal.show();
                    setTimeout(() => {
                        const input = document.getElementById('globalSearchModalInput');
                        if (input) input.focus();
                    }, 250);
                }
            }
        });

        // 5. CHART FILTER PILLS INTERACTION (Last 7D, 30D, Quarter)
        document.querySelectorAll('.chart-filter-btn').forEach(btn => {
            btn.addEventListener('click', (e) => {
                e.preventDefault();
                btn.parentElement.querySelectorAll('.chart-filter-btn').forEach(b => b.classList.remove('active'));
                btn.classList.add('active');
            });
        });

        // 6. AUTO DISMISS BOOTSTRAP TOASTS
        const toastElList = [].slice.call(document.querySelectorAll('.toast'));
        toastElList.map(toastEl => {
            const toast = new bootstrap.Toast(toastEl, { delay: 5000 });
            toast.show();
        });
    });
})();
