document.addEventListener('DOMContentLoaded', () => {
    const supportShells = document.querySelectorAll('[data-support-shell]');

    supportShells.forEach((shell) => {
        const toggle = shell.querySelector('[data-support-toggle]');
        const menu = shell.querySelector('[data-support-menu]');
        if (!toggle || !menu) {
            return;
        }

        const closeMenu = () => {
            shell.classList.remove('is-open');
            toggle.setAttribute('aria-expanded', 'false');
        };

        toggle.addEventListener('click', (event) => {
            event.preventDefault();
            event.stopPropagation();
            const isOpen = shell.classList.toggle('is-open');
            toggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        });

        menu.addEventListener('click', (event) => {
            event.stopPropagation();
        });

        document.addEventListener('click', (event) => {
            if (!shell.contains(event.target)) {
                closeMenu();
            }
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') {
                closeMenu();
            }
        });
    });
});
