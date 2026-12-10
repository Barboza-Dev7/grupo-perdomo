let htmxModule;

function getHtmx() {
    htmxModule ??= import('htmx.org').then(({ default: htmx }) => {
        htmx.config.historyEnabled = false;
        htmx.config.allowScriptTags = false;
        htmx.config.allowEval = false;
        return htmx;
    }).catch((error) => {
        htmxModule = undefined;
        throw error;
    });

    return htmxModule;
}

export default function panelTabs() {
    const pages = new Map();
    const positions = new Map();
    let htmx;
    let storageKey;
    let loginUrl;

    return {
        navigationOpen: false,
        routes: {},
        tabs: [],
        active: null,

        init() {
            storageKey = 'gp:panel-tabs:' + this.$el.dataset.panelStorage;
            loginUrl = new URL(this.$el.dataset.panelLogin);
            this.routes = JSON.parse(this.$el.dataset.panelTabs);
            this.active = this.$el.dataset.panelActive;
            pages.set(this.active, this.$refs.workspace.firstElementChild);
            pages.get(this.active).dataset.state = 'ready';

            let previous = [];
            try {
                const saved = JSON.parse(sessionStorage.getItem(storageKey) ?? '[]');
                previous = Array.isArray(saved) ? saved.filter((id) => typeof id === 'string' && Object.hasOwn(this.routes, id)) : [];
            } catch {
                // The panel can still work with browser storage disabled.
            }

            this.tabs = [...new Set(['home', ...previous, this.active])];
            this.remember();

            const interactive = this.$el.querySelector('[data-panel-htmx]');
            if (interactive) {
                void getHtmx().then((client) => client.process(interactive)).catch(() => {
                    // Links still open their full page when HTMX cannot load.
                });
            }

            if ('scrollRestoration' in history) {
                history.scrollRestoration = 'manual';
            }
        },

        remember() {
            try {
                sessionStorage.setItem(storageKey, JSON.stringify(this.tabs));
            } catch {
                // Keep the open tabs in memory when browser storage is unavailable.
            }
        },

        follow(event) {
            const retry = event.target.closest('[data-panel-retry]');
            if (retry) {
                const page = retry.closest('[data-panel-page]');
                void this.load(page.dataset.panelPage, page);
                return;
            }

            const link = event.target.closest('a[data-panel-open]');
            if (!link || event.defaultPrevented || event.button !== 0 ||
                event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) {
                return;
            }

            event.preventDefault();
            this.navigationOpen = false;
            link.closest('details')?.removeAttribute('open');
            this.activate(link.dataset.panelOpen);
            this.focusTab(link.dataset.panelOpen);
        },

        restoreFromHistory() {
            const route = Object.entries(this.routes).find(([, tab]) => new URL(tab.url).pathname === location.pathname);
            if (route) {
                this.activate(route[0], 'none');
            }
        },

        activate(id, historyMode = 'push') {
            const tab = this.routes[id];
            if (!tab || id === this.active) {
                return;
            }

            positions.set(this.active, window.scrollY);
            const previous = pages.get(this.active);
            if (previous) {
                previous.hidden = true;
            }

            if (!this.tabs.includes(id)) {
                this.tabs.push(id);
            }

            this.active = id;
            this.remember();
            document.title = tab.title + ' | Grupo Perdomo';

            if (historyMode !== 'none' && location.href !== tab.url) {
                if (historyMode === 'replace') {
                    history.replaceState(null, '', tab.url);
                } else {
                    history.pushState(null, '', tab.url);
                }
            }

            let page = pages.get(id);
            if (page) {
                page.hidden = false;
            } else {
                page = document.createElement('section');
                page.className = 'panel-tab-page';
                page.id = 'panel-page-' + id;
                page.dataset.panelPage = id;
                page.tabIndex = 0;
                page.setAttribute('role', 'tabpanel');
                page.setAttribute('aria-labelledby', 'panel-tab-' + id);
                pages.set(id, page);
                this.$refs.workspace.append(page);
                void this.load(id, page);
            }

            this.$nextTick(() => {
                if (this.active === id) {
                    window.scrollTo(0, positions.get(id) ?? 0);
                }
            });
        },

        focusTab(id) {
            this.$nextTick(() => document.getElementById('panel-tab-' + id)?.focus());
        },

        closeTab(id) {
            if (id === 'home') {
                return;
            }

            const page = pages.get(id);
            const fields = page?.querySelectorAll('form[data-panel-draft] input:not([type=hidden]), form[data-panel-draft] textarea, form[data-panel-draft] select');
            const unsaved = fields && Array.from(fields).some((field) => {
                if (field instanceof HTMLSelectElement) {
                    return Array.from(field.options).some((option) => option.selected !== option.defaultSelected);
                }

                if (field.type === 'checkbox' || field.type === 'radio') {
                    return field.checked !== field.defaultChecked;
                }

                return field.value !== field.defaultValue;
            });

            if (unsaved && !window.confirm('Esta pestaña tiene cambios sin guardar. ¿Quieres cerrarla?')) {
                return;
            }

            const fallback = this.tabs[this.tabs.indexOf(id) - 1] ?? 'home';
            this.tabs = this.tabs.filter((tab) => tab !== id);
            if (this.active === id) {
                this.activate(fallback, 'replace');
            } else {
                this.remember();
            }

            if (page) {
                if (page.dataset.state === 'loading') {
                    htmx?.trigger(page, 'htmx:abort');
                }
                page.remove();
                pages.delete(id);
                positions.delete(id);
            }

            this.focusTab(this.active);
        },

        async load(id, page) {
            if (page.dataset.state === 'loading' || page.dataset.state === 'ready') {
                return;
            }

            page.dataset.state = 'loading';
            page.setAttribute('aria-busy', 'true');
            page.replaceChildren(this.$refs.tabLoading.content.cloneNode(true));

            let loaded = false;
            let leaving = false;
            const validateResponse = (event) => {
                const { xhr } = event.detail;
                const responseUrl = xhr.responseURL ? new URL(xhr.responseURL) : null;

                loaded = xhr.status === 200 && xhr.getResponseHeader('X-Panel-Fragment') === 'true';
                if (!loaded) {
                    event.detail.shouldSwap = false;
                    if (responseUrl?.origin === loginUrl.origin && responseUrl.pathname === loginUrl.pathname) {
                        leaving = true;
                        location.assign(loginUrl);
                    }
                }
            };

            try {
                htmx = await getHtmx();
                if (!page.isConnected) {
                    return;
                }

                page.addEventListener('htmx:beforeSwap', validateResponse);
                await htmx.ajax('GET', this.routes[id].url, { source: page, target: page, swap: 'innerHTML' });
            } catch {
                // The status below keeps failures local to the requested tab.
            } finally {
                page.removeEventListener('htmx:beforeSwap', validateResponse);
                page.removeAttribute('aria-busy');

                if (page.isConnected && !leaving) {
                    page.dataset.state = loaded ? 'ready' : 'error';
                    if (!loaded) {
                        page.replaceChildren(this.$refs.tabError.content.cloneNode(true));
                    }
                }
            }
        },
    };
}
