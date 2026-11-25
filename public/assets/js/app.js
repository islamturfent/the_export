/**
 * THE EXPORT - Vanilla JavaScript Engine
 * Theme switching, dynamic company switching, and interactive UX
 */

document.addEventListener('DOMContentLoaded', () => {
    // 1. Dark/Light Theme Handler
    const savedTheme = localStorage.getItem('theme') || 'light';
    document.documentElement.setAttribute('data-theme', savedTheme);

    const themeToggleBtn = document.getElementById('theme-toggle');
    if (themeToggleBtn) {
        themeToggleBtn.addEventListener('click', () => {
            const current = document.documentElement.getAttribute('data-theme');
            const next = current === 'dark' ? 'light' : 'dark';
            document.documentElement.setAttribute('data-theme', next);
            localStorage.setItem('theme', next);
            updateThemeText(themeToggleBtn, next);
        });
        updateThemeText(themeToggleBtn, savedTheme);
    }

    function updateThemeText(btn, theme) {
        const textSpan = document.getElementById('theme-toggle-text');
        const label = theme === 'dark' ? 'Light' : 'Dark';
        if (textSpan) {
            textSpan.textContent = label;
        } else {
            btn.textContent = label;
        }
        btn.setAttribute('title', theme === 'dark' ? 'Switch to Light Mode' : 'Switch to Dark Mode');
    }

    // 2. Company quick-switcher autosubmit on change
    const companySwitcher = document.getElementById('company-switch-select');
    if (companySwitcher) {
        companySwitcher.addEventListener('change', () => {
            const form = companySwitcher.closest('form');
            if (form) form.submit();
        });
    }

    // 3. Auto dismiss flash alerts after 6 seconds
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(alert => {
        setTimeout(() => {
            alert.style.transition = 'opacity 0.4s ease';
            alert.style.opacity = '0';
            setTimeout(() => alert.remove(), 400);
        }, 6000);
    });

    // 4. Mobile Navigation Drawer Toggle
    const mobileMenuToggle = document.getElementById('mobile-menu-toggle');
    const mobileDrawer = document.getElementById('mobile-drawer');
    const mobileDrawerClose = document.getElementById('mobile-drawer-close');
    const mobileDrawerOverlay = document.getElementById('mobile-drawer-overlay');

    function toggleMobileDrawer(open) {
        if (!mobileDrawer) return;
        if (open) {
            mobileDrawer.classList.add('open');
            if (mobileDrawerOverlay) mobileDrawerOverlay.classList.add('open');
            document.body.style.overflow = 'hidden';
        } else {
            mobileDrawer.classList.remove('open');
            if (mobileDrawerOverlay) mobileDrawerOverlay.classList.remove('open');
            document.body.style.overflow = '';
        }
    }

    if (mobileMenuToggle) {
        mobileMenuToggle.addEventListener('click', () => toggleMobileDrawer(true));
    }
    if (mobileDrawerClose) {
        mobileDrawerClose.addEventListener('click', () => toggleMobileDrawer(false));
    }
    if (mobileDrawerOverlay) {
        mobileDrawerOverlay.addEventListener('click', () => toggleMobileDrawer(false));
    }

    // 5. Register PWA Service Worker
    if ('serviceWorker' in navigator) {
        window.addEventListener('load', () => {
            navigator.serviceWorker.register('./sw.js').catch((err) => {
                console.log('SW registration note:', err);
            });
        });
    }
});
