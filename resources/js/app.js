document.addEventListener('DOMContentLoaded', () => {
    const sidebar = document.getElementById('app-sidebar');
    const overlay = document.getElementById('sidebar-overlay');
    const openButton = document.getElementById('sidebar-open');
    const closeButton = document.getElementById('sidebar-close');
    const userMenuButton = document.getElementById('user-menu-button');
    const userMenu = document.getElementById('user-menu');

    const openSidebar = () => {
        sidebar?.classList.remove('-translate-x-full');
        overlay?.classList.remove('hidden');
        document.body.classList.add('overflow-hidden');
        openButton?.setAttribute('aria-expanded', 'true');
    };

    const closeSidebar = () => {
        sidebar?.classList.add('-translate-x-full');
        overlay?.classList.add('hidden');
        document.body.classList.remove('overflow-hidden');
        openButton?.setAttribute('aria-expanded', 'false');
    };

    openButton?.addEventListener('click', openSidebar);
    closeButton?.addEventListener('click', closeSidebar);
    overlay?.addEventListener('click', closeSidebar);

    document.querySelectorAll('[data-close-sidebar]').forEach((link) => {
        link.addEventListener('click', () => {
            if (window.matchMedia('(max-width: 1023px)').matches) {
                closeSidebar();
            }
        });
    });

    const closeUserMenu = () => {
        userMenu?.classList.add('hidden');
        userMenuButton?.setAttribute('aria-expanded', 'false');
    };

    userMenuButton?.addEventListener('click', (event) => {
        event.stopPropagation();
        const isHidden = userMenu?.classList.contains('hidden');
        closeAllActionMenus();
        userMenu?.classList.toggle('hidden');
        userMenuButton?.setAttribute('aria-expanded', isHidden ? 'true' : 'false');
    });

    const MENU_GAP = 6;
    const VIEWPORT_MARGIN = 8;
    let openMenu = null;

    // Place the panel against the viewport (position: fixed) so overflow on tables and cards
    // cannot clip it; open downward when it fits, otherwise flip to whichever side has more room.
    const positionMenu = (root, button, panel) => {
        panel.style.maxHeight = '';
        panel.style.top = '0px';
        panel.style.left = '0px';

        const rect = button.getBoundingClientRect();
        const viewportWidth = document.documentElement.clientWidth;
        const viewportHeight = window.innerHeight;
        const spaceBelow = viewportHeight - rect.bottom - MENU_GAP - VIEWPORT_MARGIN;
        const spaceAbove = rect.top - MENU_GAP - VIEWPORT_MARGIN;
        const panelHeight = panel.offsetHeight;
        const openUp = panelHeight > spaceBelow && spaceAbove > spaceBelow;
        const available = Math.max(0, openUp ? spaceAbove : spaceBelow);
        const height = Math.min(panelHeight, available);

        if (panelHeight > available) {
            panel.style.maxHeight = `${available}px`;
        }

        const panelWidth = panel.offsetWidth;
        const preferredLeft = root.dataset.menuAlign === 'left' ? rect.left : rect.right - panelWidth;
        const maxLeft = Math.max(VIEWPORT_MARGIN, viewportWidth - panelWidth - VIEWPORT_MARGIN);
        const left = Math.min(Math.max(preferredLeft, VIEWPORT_MARGIN), maxLeft);

        panel.style.top = `${openUp ? rect.top - MENU_GAP - height : rect.bottom + MENU_GAP}px`;
        panel.style.left = `${left}px`;
        panel.dataset.placement = openUp ? 'top' : 'bottom';
    };

    const closeAllActionMenus = () => {
        openMenu = null;
        document.querySelectorAll('[data-menu-panel]').forEach((panel) => {
            panel.classList.add('hidden');
        });
        document.querySelectorAll('[data-menu-button]').forEach((button) => {
            button.setAttribute('aria-expanded', 'false');
        });
    };

    document.querySelectorAll('[data-menu]').forEach((root) => {
        const button = root.querySelector('[data-menu-button]');
        const panel = root.querySelector('[data-menu-panel]');

        button?.addEventListener('click', (event) => {
            event.stopPropagation();
            const willOpen = panel?.classList.contains('hidden');
            closeUserMenu();
            closeAllActionMenus();

            if (willOpen && panel) {
                panel.classList.remove('hidden');
                positionMenu(root, button, panel);
                button.setAttribute('aria-expanded', 'true');
                openMenu = panel;
            }
        });

        panel?.addEventListener('click', (event) => {
            event.stopPropagation();
        });
    });

    // A fixed panel would detach from its button once the page or a table scrolls, so close it instead.
    document.addEventListener('scroll', (event) => {
        if (openMenu && !openMenu.contains(event.target)) {
            closeAllActionMenus();
        }
    }, { capture: true, passive: true });

    window.addEventListener('resize', () => {
        if (openMenu) {
            closeAllActionMenus();
        }
    });

    document.addEventListener('click', () => {
        closeUserMenu();
        closeAllActionMenus();
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            closeUserMenu();
            closeAllActionMenus();
            closeSidebar();
        }
    });

    userMenu?.addEventListener('click', (event) => {
        event.stopPropagation();
    });
});
