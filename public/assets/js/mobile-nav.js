/**
 * Shared mobile navigation controller for AltsCollect.
 *
 * Supports:
 * 1. Slide-out sidebar drawers ([data-nav-drawer], [data-nav-toggle],
 *    [data-nav-close], [data-nav-backdrop]) used by Dashboard and Cashier views.
 * 2. Collapsible header menus ([data-menu-toggle], [data-menu-panel]) used by
 *    public header pages like Development Team and Users.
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
