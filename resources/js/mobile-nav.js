/**
 * Shared mobile navigation controller for AltsCollect.
 *
 * Supports:
 * 1. Slide-out sidebar drawers ([data-nav-drawer], [data-nav-toggle],
 *    [data-nav-close], [data-nav-backdrop]) with swipe-to-close and focus management.
 * 2. Quick-nav pill bar synchronization (.mobile-quick-nav .quick-pill) so the
 *    active pill stays highlighted and centered on hash/page changes.
 * 3. Collapsible header menus ([data-menu-toggle], [data-menu-panel]) used by
 *    public header pages like Development Team.
 */
(() => {
    const drawer = document.querySelector('[data-nav-drawer]');
    const drawerToggles = document.querySelectorAll('[data-nav-toggle]');
    const drawerClosers = document.querySelectorAll('[data-nav-close]');
    const backdrop = document.querySelector('[data-nav-backdrop]');
    const desktopQuery = window.matchMedia('(min-width: 961px)');
    let lastTrigger = null;

    if (drawer && drawerToggles.length > 0) {
        const setDrawerState = (open) => {
            drawer.classList.toggle('is-open', open);
            document.body.classList.toggle('nav-open', open);

            if (backdrop) {
                backdrop.hidden = !open;
                backdrop.classList.toggle('is-open', open);
            }

            drawerToggles.forEach((btn) => {
                btn.setAttribute('aria-expanded', open ? 'true' : 'false');
            });

            if (open) {
                const closeTarget = drawer.querySelector('[data-nav-close]') || drawer.querySelector('a, button');
                if (closeTarget instanceof HTMLElement) {
                    closeTarget.focus({ preventScroll: true });
                }
            } else if (lastTrigger instanceof HTMLElement && !desktopQuery.matches) {
                lastTrigger.focus({ preventScroll: true });
                lastTrigger = null;
            }
        };

        drawerToggles.forEach((btn) => {
            btn.addEventListener('click', () => {
                const isOpen = drawer.classList.contains('is-open');
                if (!isOpen) {
                    lastTrigger = btn;
                }
                setDrawerState(!isOpen);
            });
        });

        drawerClosers.forEach((btn) => {
            btn.addEventListener('click', () => setDrawerState(false));
        });

        if (backdrop) {
            backdrop.addEventListener('click', () => setDrawerState(false));
        }

        drawer.querySelectorAll('a.nav-link').forEach((link) => {
            link.addEventListener('click', () => {
                if (drawer.classList.contains('is-open')) {
                    lastTrigger = null;
                    setDrawerState(false);
                }
            });
        });

        // Support natural leftward swipe gesture on touch devices to close the drawer
        let touchStartX = null;
        let touchStartY = null;

        drawer.addEventListener(
            'touchstart',
            (event) => {
                if (event.touches.length === 1) {
                    touchStartX = event.touches[0].clientX;
                    touchStartY = event.touches[0].clientY;
                }
            },
            { passive: true }
        );

        drawer.addEventListener(
            'touchend',
            (event) => {
                if (touchStartX === null || touchStartY === null || event.changedTouches.length === 0) {
                    return;
                }
                const dx = event.changedTouches[0].clientX - touchStartX;
                const dy = event.changedTouches[0].clientY - touchStartY;
                touchStartX = null;
                touchStartY = null;

                if (dx < -55 && Math.abs(dx) > Math.abs(dy) * 1.4 && drawer.classList.contains('is-open')) {
                    lastTrigger = null;
                    setDrawerState(false);
                }
            },
            { passive: true }
        );

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && drawer.classList.contains('is-open')) {
                setDrawerState(false);
            }
        });

        const handleViewportChange = () => {
            if (desktopQuery.matches && drawer.classList.contains('is-open')) {
                lastTrigger = null;
                setDrawerState(false);
            }
        };

        if (typeof desktopQuery.addEventListener === 'function') {
            desktopQuery.addEventListener('change', handleViewportChange);
        }
    }

    // Smoothly keep the active quick-pill visible & centered on mobile/tablet
    const quickNav = document.querySelector('.mobile-quick-nav');
    if (quickNav) {
        const pills = Array.from(quickNav.querySelectorAll('.quick-pill'));

        const syncQuickPills = () => {
            const hash = window.location.hash;
            const hashPills = pills.filter((pill) => (pill.getAttribute('href') || '').startsWith('#'));

            if (hashPills.length > 0) {
                const matched = hash ? hashPills.find((pill) => pill.getAttribute('href') === hash) : null;
                const targetPill = matched || hashPills[0];
                hashPills.forEach((pill) => {
                    const active = pill === targetPill;
                    pill.classList.toggle('is-active', active);
                    if (active) {
                        pill.setAttribute('aria-current', 'location');
                    } else {
                        pill.removeAttribute('aria-current');
                    }
                });
            }

            const activePill = quickNav.querySelector('.quick-pill.is-active');
            if (activePill && typeof activePill.scrollIntoView === 'function' && window.innerWidth <= 960) {
                activePill.scrollIntoView({ inline: 'center', block: 'nearest', behavior: 'smooth' });
            }
        };

        window.addEventListener('hashchange', syncQuickPills);
        syncQuickPills();
    }

    const menuToggle = document.querySelector('[data-menu-toggle]');
    const menuPanel = document.querySelector('[data-menu-panel]');

    if (menuToggle && menuPanel) {
        const setMenuState = (open) => {
            menuPanel.classList.toggle('is-open', open);
            menuToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        };

        menuToggle.addEventListener('click', () => {
            const isOpen = menuPanel.classList.contains('is-open');
            setMenuState(!isOpen);
        });

        menuPanel.querySelectorAll('a').forEach((link) => {
            link.addEventListener('click', () => setMenuState(false));
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && menuPanel.classList.contains('is-open')) {
                setMenuState(false);
                if (menuToggle instanceof HTMLElement) {
                    menuToggle.focus({ preventScroll: true });
                }
            }
        });
    }
})();
