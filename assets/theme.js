function initThemeToggle() {
    const btn = document.querySelector('[data-theme-toggle]');
    if (!btn) return;
    const icon = btn.querySelector('.bi');
    const update = () => {
        const current = document.documentElement.dataset.theme;
        document.documentElement.dataset.bsTheme = current;
        if (current === 'dark') {
            icon.classList.remove('bi-moon-fill');
            icon.classList.add('bi-sun-fill');
            btn.title = btn.dataset.labelLight;
            btn.setAttribute('aria-label', btn.dataset.labelLight);
        } else {
            icon.classList.remove('bi-sun-fill');
            icon.classList.add('bi-moon-fill');
            btn.title = btn.dataset.labelDark;
            btn.setAttribute('aria-label', btn.dataset.labelDark);
        }
    };
    update();
    btn.addEventListener('click', () => {
        const current = document.documentElement.dataset.theme;
        const next = current === 'dark' ? 'light' : 'dark';
        fetch(`/theme/${next}`, {method: 'POST'})
            .finally(() => {
                document.documentElement.dataset.theme = next;
                document.documentElement.dataset.bsTheme = next;
                update();
            });
    });
}

function disableImageContextMenu() {
    document.querySelectorAll('img').forEach((img) => {
        img.addEventListener('contextmenu', (e) => e.preventDefault());
    });
}

function initNavbarDropdownHover() {
    document.querySelectorAll('.navbar .dropdown').forEach((dropdown) => {
        const toggle = dropdown.querySelector('[data-bs-toggle="dropdown"]');
        if (!toggle) {
            return;
        }
        dropdown.addEventListener('mouseenter', () => {
            const instance = bootstrap.Dropdown.getOrCreateInstance(toggle);
            instance.show();
        });
        dropdown.addEventListener('mouseleave', () => {
            const instance = bootstrap.Dropdown.getOrCreateInstance(toggle);
            instance.hide();
        });
    });
}

function initAll() {
    initThemeToggle();
    disableImageContextMenu();
    initNavbarDropdownHover();
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initAll);
} else {
    initAll();
}
