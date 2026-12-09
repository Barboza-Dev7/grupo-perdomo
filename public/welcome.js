const login = document.getElementById('portal-login');

if (login) {
    const home = document.getElementById('portal-home');
    const modules = document.getElementById('modulos');
    const loginTitle = document.getElementById('portal-login-title');
    const homeTitle = document.getElementById('portal-title');
    const currentNav = document.querySelector('.portal-current');
    const hero = document.querySelector('.portal-hero');
    const loginLink = document.querySelector('.portal-session');
    const loginUrl = new URL(loginLink.href);
    const password = document.getElementById('password');
    const passwordToggle = document.querySelector('.portal-password-toggle');

    function showLogin(active, focusHeading = true) {
        login.hidden = !active;
        home.hidden = active;
        modules.hidden = active;
        document.body.classList.toggle('portal--login', active);
        document.title = active ? 'Iniciar sesión | Grupo Perdomo' : 'Portal Interno | Grupo Perdomo';
        hero.setAttribute('aria-labelledby', active ? loginTitle.id : homeTitle.id);

        if (active) {
            currentNav.removeAttribute('aria-current');
        } else {
            currentNav.setAttribute('aria-current', 'page');
            password.type = 'password';
            passwordToggle.setAttribute('aria-pressed', 'false');
        }

        if (focusHeading) {
            window.scrollTo(0, 0);
            (active ? loginTitle : homeTitle).focus({ preventScroll: true });
        }
    }

    for (const link of document.querySelectorAll('[data-portal-view]')) {
        link.addEventListener('click', (event) => {
            if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
                return;
            }

            const url = new URL(link.href);
            if (url.origin !== location.origin) {
                return;
            }

            event.preventDefault();
            if (location.href !== url.href) {
                history.pushState(null, '', url);
            }

            showLogin(link.dataset.portalView === 'login');
        });
    }

    window.addEventListener('popstate', () => {
        showLogin(location.pathname === loginUrl.pathname, !location.hash);
    });

    passwordToggle.hidden = false;
    passwordToggle.addEventListener('click', () => {
        const reveal = password.type === 'password';
        password.type = reveal ? 'text' : 'password';
        passwordToggle.setAttribute('aria-pressed', String(reveal));
    });
}
