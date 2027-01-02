/*-------------------------------------------------*/
/* main init */
/*-------------------------------------------------*/

window.admin = window.admin || {};
var admin = window.admin;

admin.ajax = admin.ajax || {}; // ajax loading
admin.pages = admin.pages || {}; // shared logic for pages
admin.form = admin.form || {}; // form in page
admin.grid = admin.grid || {}; // grid / lister
admin.action = admin.action || {}; // actions

admin.menu = admin.menu || {}; // menu
admin.theme = admin.theme || {}; // theme switcher

// Direct post/get shortcuts on admin
admin.post = function (url, data, callback) {
    if (admin.ajax && typeof admin.ajax.post === 'function') {
        return admin.ajax.post(url, data, callback);
    }
};
admin.get = function (url, data, callback) {
    if (admin.ajax && typeof admin.ajax.get === 'function') {
        return admin.ajax.get(url, data, callback);
    }
};
admin.delete = function (url, data, callback) {
    if (admin.ajax && typeof admin.ajax.delete === 'function') {
        return admin.ajax.delete(url, data, callback);
    }
};
admin.put = function (url, data, callback) {
    if (admin.ajax && typeof admin.ajax.put === 'function') {
        return admin.ajax.put(url, data, callback);
    }
};

document.addEventListener('DOMContentLoaded', function () {
    admin.init();
});

admin.init = function () {
    admin._collectLoadedScripts();
    admin.theme.init();
    admin.menu.init();
    admin.ajax.init();
    admin.pages.init();
};

admin._loadedScripts = admin._loadedScripts || new Set();
admin._normalizeScriptUrl = function (src) {
    try {
        let u = new URL(src, window.location.href);
        return u.pathname + u.search;
    } catch (e) {
        return String(src || '');
    }
};
admin._collectLoadedScripts = function () {
    document.querySelectorAll('script[src]').forEach(function (el) {
        let s = el.getAttribute('src');
        if (s) {
            admin._loadedScripts.add(admin._normalizeScriptUrl(s));
        }
    });
};

/*-------------------------------------------------*/
/* theme */
/*-------------------------------------------------*/

admin.theme = {
    STORAGE_KEY: 'lavero-admin-theme',
    _initialized: false,
    _mediaQuery: null,

    getPreference: function () {
        try {
            var stored = window.localStorage.getItem(this.STORAGE_KEY);
            if (stored === 'light' || stored === 'dark' || stored === 'auto') {
                return stored;
            }
        } catch (e) {}

        var attr = document.documentElement.getAttribute('data-la-theme-pref');
        if (attr === 'light' || attr === 'dark' || attr === 'auto') {
            return attr;
        }

        return 'light';
    },

    resolve: function (pref) {
        if (pref === 'auto') {
            return (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches) ? 'dark' : 'light';
        }

        return pref === 'dark' ? 'dark' : 'light';
    },

    apply: function (pref, persist) {
        if (pref !== 'light' && pref !== 'dark' && pref !== 'auto') {
            pref = 'light';
        }

        var resolved = this.resolve(pref);
        document.documentElement.setAttribute('data-bs-theme', resolved);
        document.documentElement.setAttribute('data-la-theme-pref', pref);

        if (persist !== false) {
            try {
                window.localStorage.setItem(this.STORAGE_KEY, pref);
            } catch (e) {}
        }

        this.syncUI(pref, resolved);
        document.dispatchEvent(new CustomEvent('lavero:theme-change', {
            detail: { preference: pref, theme: resolved },
        }));
    },

    syncUI: function (pref, resolved) {
        var iconClass = pref === 'dark' ? 'icon-moon' : (pref === 'auto' ? 'icon-desktop' : 'icon-sun');

        document.querySelectorAll('[data-la-theme-icon]').forEach(function (icon) {
            icon.className = iconClass;
        });

        document.querySelectorAll('[data-la-theme-value]').forEach(function (btn) {
            var isActive = btn.getAttribute('data-la-theme-value') === pref;
            btn.classList.toggle('active', isActive);
            btn.setAttribute('aria-pressed', isActive ? 'true' : 'false');
        });
    },

    toggle: function () {
        var current = this.resolve(this.getPreference());
        this.apply(current === 'dark' ? 'light' : 'dark', true);
    },

    init: function () {
        this.apply(this.getPreference(), false);

        if (this._initialized) {
            return;
        }
        this._initialized = true;

        document.addEventListener('click', function (event) {
            var btn = event.target.closest ? event.target.closest('[data-la-theme-value]') : null;
            if (!btn) {
                return;
            }
            admin.theme.apply(btn.getAttribute('data-la-theme-value'), true);
        });

        if (window.matchMedia) {
            this._mediaQuery = window.matchMedia('(prefers-color-scheme: dark)');
            var onSystemChange = function () {
                if (admin.theme.getPreference() === 'auto') {
                    admin.theme.apply('auto', false);
                }
            };
            if (typeof this._mediaQuery.addEventListener === 'function') {
                this._mediaQuery.addEventListener('change', onSystemChange);
            } else if (typeof this._mediaQuery.addListener === 'function') {
                this._mediaQuery.addListener(onSystemChange);
            }
        }

        window.addEventListener('storage', function (event) {
            if (event.key === admin.theme.STORAGE_KEY) {
                admin.theme.apply(admin.theme.getPreference(), false);
            }
        });
    },
};

/*-------------------------------------------------*/
/* menu */
/*-------------------------------------------------*/

admin.menu = {
    _initialized: false,
    init: function () {
        if (this._initialized) {
            return;
        }
        this._initialized = true;
        let menuToggle = document.getElementById('menu-toggle');

        menuToggle.addEventListener('click', function () {
            if (!document.body.classList.contains('side-menu-closed')) {
                admin.menu.close();
            }

            if (window.innerWidth < 768) {
                document.body.classList.toggle('side-menu-open');
                document.body.classList.remove('side-menu-closed');
            } else {
                document.body.classList.toggle('side-menu-closed');
                document.body.classList.remove('side-menu-open');
            }
        });

        window.addEventListener('resize', function () {
            if (window.innerWidth < 768) {
                document.body.classList.remove('side-menu-closed');
            }
        });

        let backdrop = document.getElementById('sidebar-backdrop');
        if (backdrop) {
            backdrop.addEventListener('click', function () {
                document.body.classList.remove('side-menu-open');
            });
        }

        let navLinks = document.querySelectorAll('#menu a:not([data-bs-toggle])');
        navLinks.forEach(link => {
            link.addEventListener('click', function() {
                if (window.innerWidth < 768) {
                    document.body.classList.remove('side-menu-open');
                }
            });
        });

        function removeActiveClass() {
            let activeElements = document.querySelectorAll('.custom-menu li.active');
            for (let j = 0; j < activeElements.length; j++) {
                activeElements[j].classList.remove('active');
            }
        }

        let elements = document.querySelectorAll('.custom-menu > ul > li > a');
        for (let i = 0; i < elements.length; i++) {
            elements[i].addEventListener(
                'click',
                function () {
                    admin.menu.close();
                    removeActiveClass();
                    this.parentNode.classList.add('active');
                },
                false
            );
        }
        this.initSearch();
    },

    close: function () {
        let open_list = document.getElementById('menu').getElementsByClassName('show');
        for (let is_open of open_list) {
            is_open.previousElementSibling.click();
        }
    },

    initSearch: function () {
        let search_menu = document.querySelector('.sidebar-form .dropdown-menu');
        let search_field = document.querySelector('.sidebar-form .autocomplete');
        if (!search_menu || !search_field) {
            return;
        }
        let selectedIndex = -1;

        let searchMenu = function (event) {
            if (event.key === 'ArrowUp' || event.key === 'ArrowDown') {
                let up = event.key === 'ArrowUp';
                menuItemSelect(up);
                event.preventDefault();
                return false;
            } else if (event.key === 'Enter') {
                let targetLink = search_menu.querySelector('a.selected') || search_menu.querySelector('li.shown a');
                if (targetLink) {
                    targetLink.click();
                }
                event.preventDefault();
                return false;
            } else {
                selectedIndex = -1;
                let selectedItems = search_menu.querySelector('a.selected');
                if (selectedItems) {
                    selectedItems.classList.remove('selected');
                }
            }

            let text = this.value.trim();

            if (text === '') {
                hide(search_menu);
                return;
            }

            let escaped = text.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
            let regex = new RegExp(escaped, 'i');
            let matched = false;

            search_menu.querySelectorAll('li').forEach((li) => {
                let a = li.querySelector('a');
                if (!a || !regex.test(a.textContent)) {
                    hide(li);
                    li.classList.remove('shown');
                    if (a) a.classList.remove('selected');
                } else {
                    show(li);
                    li.classList.add('shown');
                    matched = true;
                }
            });

            if (matched) {
                show(search_menu);
            } else {
                hide(search_menu);
            }
        };

        function menuItemSelect(up) {
            let shownItem = search_menu.querySelectorAll('li.shown');
            if (up) {
                selectedIndex--;
            } else {
                selectedIndex++;
            }
            if (selectedIndex > shownItem.length) {
                selectedIndex = 0;
            }
            if (selectedIndex < 0) {
                selectedIndex = shownItem.length;
            }
            let i = 0;

            shownItem.forEach((li) => {
                let a = li.querySelector('a');
                a.classList.remove('selected');
                if (i === selectedIndex) {
                    a.classList.add('selected');
                }
                i++;
            });
        }

        let hideSearchMenu = function () {
            hide(search_menu);
            search_field.value = '';
        };

        if (search_field) {
            search_field.addEventListener('keyup', searchMenu);
            search_field.addEventListener('focus', searchMenu);
            document.addEventListener('click', hideSearchMenu);
        }
    },

    setActivePage: function (url) {
        let allLis = document.querySelectorAll('#menu li');
        allLis.forEach((li) => {
            li.classList.remove('active');
        });

        let targetPath = '';
        try {
            let u = new URL(url, window.location.origin);
            targetPath = u.pathname.replace(/\/+$/, '');
        } catch (e) {
            targetPath = (url || '').split('?')[0].replace(/\/+$/, '');
        }

        let bestMatch = null;
        let menuLinks = document.querySelectorAll('#menu a:not(.has-subs)');
        menuLinks.forEach((a) => {
            a.blur();
            let href = a.getAttribute('href');
            if (!href || href === '#' || href.startsWith('javascript:')) {
                return;
            }
            let linkPath = '';
            try {
                let u = new URL(href, window.location.origin);
                linkPath = u.pathname.replace(/\/+$/, '');
            } catch (e) {
                linkPath = href.split('?')[0].replace(/\/+$/, '');
            }

            if (linkPath && targetPath) {
                if (linkPath === targetPath) {
                    if (!bestMatch || !bestMatch.exact || linkPath.length > bestMatch.path.length) {
                        bestMatch = { link: a, path: linkPath, exact: true };
                    }
                } else if ((!bestMatch || !bestMatch.exact) && targetPath.startsWith(linkPath + '/')) {
                    if (!bestMatch || linkPath.length > bestMatch.path.length) {
                        bestMatch = { link: a, path: linkPath, exact: false };
                    }
                }
            }
        });

        if (bestMatch && bestMatch.link) {
            let activeLi = bestMatch.link.closest('li');
            if (activeLi) {
                activeLi.classList.add('active');

                let current = activeLi.parentElement;
                while (current && current.id !== 'menu') {
                    let treeview = current.closest('.treeview');
                    if (!treeview) {
                        break;
                    }
                    treeview.classList.add('active');
                    let collapseUl = treeview.querySelector(':scope > .btn-toggle-nav');
                    if (collapseUl && !collapseUl.classList.contains('show')) {
                        collapseUl.classList.add('show');
                        let toggleLink = treeview.querySelector(':scope > .has-subs');
                        if (toggleLink) {
                            toggleLink.setAttribute('aria-expanded', 'true');
                        }
                    }
                    current = treeview.parentElement;
                }
            }
        }
    },
};

/*-------------------------------------------------*/
/* page loading */
/*-------------------------------------------------*/

var preventPopState;

admin.ajax = {
    _initialized: false,
    _lastExtractedTitle: null,
    _activeRequests: 0,
    currenTarget: false,
    defaults: {
        headers: { 'X-PJAX': true, 'X-PJAX-CONTAINER': '#pjax-container', 'X-Requested-With': 'XMLHttpRequest', Accept: 'text/html, application/json, text/plain, */*' },
        method: 'get',
    },

    _startProgress: function () {
        this._activeRequests++;
        if (this._activeRequests === 1 && window.BProgress) {
            if (!BProgress.isStarted() && BProgress.isRendered()) {
                BProgress.remove();
            }
            BProgress.start();
        }
    },

    _doneProgress: function () {
        this._activeRequests = Math.max(0, this._activeRequests - 1);
        if (this._activeRequests === 0 && window.BProgress) {
            BProgress.done();
        }
    },

    init: function () {
        if (this._initialized) {
            return;
        }
        this._initialized = true;
        // history back
        window.addEventListener('popstate', function () {
            preventPopState = true;
            admin.ajax.navigate(document.location.href, true);
        });

        // link in content and menu
        document.addEventListener(
            'click',
            function (event) {
                if (
                    event.defaultPrevented ||
                    event.button !== 0 ||
                    event.metaKey ||
                    event.ctrlKey ||
                    event.shiftKey ||
                    event.altKey
                ) {
                    return;
                }

                if (event.target.matches('a[href], a[href] *')) {
                    let a = event.target.closest('a');
                    if (!a) {
                        return;
                    }
                    let url = (a.getAttribute('href') || '').trim();

                    if (
                        url === '' ||
                        url.charAt(0) === '#' ||
                        /^(?:javascript|mailto|tel):/i.test(url) ||
                        a.hasAttribute('download') ||
                        a.classList.contains('no-ajax') ||
                        a.getAttribute('target') === '_blank'
                    ) {
                        return;
                    }

                    try {
                        let parsed = new URL(a.href, window.location.href);
                        if (parsed.origin !== window.location.origin) {
                            return;
                        }
                    } catch (e) {
                        return;
                    }

                    preventPopState = false;
                    admin.ajax.navigate(a.href, false);
                    event.preventDefault();
                }
            },
            false
        );

        if (window.BProgress) {
            BProgress.configure({ parent: 'body' });
        }
    },

    // use navigate when you want history working
    // and the url to be changed
    navigate: function (url, skipPushState) {
        admin.collectGarbage();
        if (window.innerWidth < 540) {
            document.body.classList.remove('side-menu-closed');
            document.body.classList.remove('side-menu-open');
        }

        if (url != document.location.href) {
            if (!skipPushState) {
                this.setUrl(url);
            }
            admin.menu.setActivePage(url);
        }

        this.load(url);
    },

    setUrl: function (url) {
        if (url != document.location.href && !admin.ajax.currenTarget) {
            history.pushState({}, url, url);
        }
    },

    reload: function () {
        preventPopState = true;
        this.navigate(document.location.href, true);
    },

    // use load for loading without history state
    // and don't refresh the url
    load: function (url, obj) {
        this.request(url, obj);
    },

    request: function (url, obj, result_function) {
        if (typeof obj == 'undefined') {
            obj = {};
        }

        this._startProgress();

        obj.url = url;
        let axios_obj = merge_default(this.defaults, obj);
        let isPageNavigation = (typeof result_function === 'undefined' && !admin.ajax.currenTarget);

        axios(axios_obj)
            .then(function (response) {
                if (typeof result_function === 'function') {
                    result_function(response);
                    admin.ajax._doneProgress();
                    return null;
                }
                return Promise.resolve(admin.ajax.done(response)).then(function () {
                    admin.ajax._doneProgress();
                    if (isPageNavigation) {
                        admin.pages.init();
                        admin.ajax._dispatchPjaxEvents(response);
                    }
                });
            })
            .catch(function (error) {
                admin.ajax.error(error);
                admin.ajax._doneProgress();
            });
    },

    _dispatchPjaxEvents: function (response) {
        var detail = {
            url: (response && response.request && response.request.responseURL) ? response.request.responseURL : window.location.href,
            response: response,
        };
        var container = document.getElementById('pjax-container');
        ['pjax:end', 'pjax:complete'].forEach(function (name) {
            var ev = new CustomEvent(name, { bubbles: true, detail: detail });
            if (container) {
                container.dispatchEvent(ev);
            } else {
                document.dispatchEvent(ev);
            }
        });
    },

    _withToken: function (data) {
        var token = (window.LA && LA.token) ? LA.token : '';
        if (typeof FormData !== 'undefined' && data instanceof FormData) {
            if (!data.has('_token') && token) {
                data.append('_token', token);
            }
            return data;
        }
        return Object.assign({}, data || {}, token ? { _token: token } : {});
    },

    // posts and load this into the page
    loadPost: function (url, data) {
        let obj = {
            method: 'post',
            data: this._withToken(data),
        };
        this.request(url, obj);
    },

    post: function (url, data, result_function) {
        let obj = {
            method: 'post',
            data: this._withToken(data),
            url: url,
        };
        this.request(url, obj, result_function);
    },

    get: function (url, data, result_function) {
        let obj = {
            method: 'get',
            params: Object.assign({}, data || {}),
            url: url,
        };
        this.request(url, obj, result_function);
    },

    delete: function (url, data, result_function) {
        let obj = {
            method: 'delete',
            data: this._withToken(data),
            url: url,
        };
        this.request(url, obj, result_function);
    },

    put: function (url, data, result_function) {
        let obj = {
            method: 'put',
            data: this._withToken(data),
            url: url,
        };
        this.request(url, obj, result_function);
    },

    _executeScriptsSequentially: function (main, scriptHost) {
        const scripts = Array.from(main.querySelectorAll('script'));
        const nonExecutableTypes = ['application/json', 'application/ld+json', 'text/template', 'text/x-template'];

        return scripts.reduce(function (chain, script) {
            return chain.then(function () {
                const type = (script.getAttribute('type') || '').trim().toLowerCase();
                if (type && nonExecutableTypes.indexOf(type) !== -1) {
                    return;
                }

                const src = script.getAttribute('src');
                if (src) {
                    const normalizedSrc = admin._normalizeScriptUrl(src);
                    if (admin._loadedScripts.has(normalizedSrc)) {
                        script.remove();
                        return;
                    }
                    admin._loadedScripts.add(normalizedSrc);

                    return new Promise(function (resolve) {
                        const nextScript = document.createElement('script');
                        nextScript.type = type || 'text/javascript';
                        nextScript.async = false;
                        nextScript.src = src;
                        nextScript.onload = resolve;
                        nextScript.onerror = resolve;
                        scriptHost.appendChild(nextScript);
                        script.remove();
                    });
                }

                if (script.textContent.trim() !== '') {
                    const inlineScript = document.createElement('script');
                    if (type) {
                        inlineScript.type = type;
                    }
                    inlineScript.textContent = script.textContent;
                    scriptHost.appendChild(inlineScript);
                    inlineScript.remove();
                }
                script.remove();
            });
        }, Promise.resolve());
    },

    done: function (response) {
        if (response.request && response.request.responseURL && window.location.href !== response.request.responseURL) {
            this.setUrl(response.request.responseURL);
        }

        let main = false;
        if (admin.ajax.currenTarget) {
            main = admin.ajax.currenTarget;
        }
        if (!main) {
            main = document.getElementById('pjax-container') || document.getElementById('main');
        }

        let data = response.data;
        if (typeof data != 'string') {
            data = JSON.stringify(data);
        }

        let extractedTitle = null;
        if (!admin.ajax.currenTarget) {
            const pjaxStart = '<!--start-pjax-container-->';
            const pjaxEnd = '<!--end-pjax-container-->';
            const startIdx = data.indexOf(pjaxStart);
            const endIdx = startIdx !== -1 ? data.indexOf(pjaxEnd, startIdx + pjaxStart.length) : -1;

            const titleMatch = data.match(/<title\b[^>]*>([\s\S]*?)<\/title>/i);
            if (titleMatch && titleMatch[1]) {
                extractedTitle = titleMatch[1].trim();
            }

            if (startIdx !== -1 && endIdx !== -1) {
                data = data.slice(startIdx + pjaxStart.length, endIdx);
            } else if (/<html[\s>]/i.test(data) || /<head[\s>]/i.test(data)) {
                window.location.href = (response.request && response.request.responseURL) ? response.request.responseURL : window.location.href;
                return Promise.resolve();
            }

            if (titleMatch) {
                data = data.replace(/<title\b[^>]*>[\s\S]*?<\/title>/i, '');
            }
        }

        admin._collectLoadedScripts();
        main.innerHTML = data;

        if (!admin.ajax.currenTarget) {
            this._lastExtractedTitle = extractedTitle;
            if (extractedTitle) {
                document.title = extractedTitle;
            }
        }

        const scriptHost = document.getElementById('app') || document.body || main;
        return this._executeScriptsSequentially(main, scriptHost).then(function () {
            if (!admin.ajax.currenTarget) {
                admin.pages.setTitle();
            }
        });
    },

    error: function (error) {
        if (window.admin && admin.form && typeof admin.form.resetSubmitButtons === 'function') {
            admin.form.resetSubmitButtons();
        }

        if (error.response) {
            console.log(error.response.status);
            var status = error.response.status;
            if (status === 401 || status === 419) {
                window.location.reload();
                return;
            }

            var message = 'Request failed (' + status + ')';
            if (error.response.data && typeof error.response.data === 'object' && error.response.data.message) {
                message = error.response.data.message;
            } else if (status === 403) {
                message = 'Access denied (403)';
            } else if (status === 404) {
                message = 'Page not found (404)';
            }

            if (window.admin && admin.toastr && typeof admin.toastr.error === 'function') {
                admin.toastr.error(message);
            }
        } else if (error.request) {
            console.log(error.request);
            if (window.admin && admin.toastr && typeof admin.toastr.error === 'function') {
                admin.toastr.error('Network error');
            }
        } else {
            console.log('An error has occurred:');
            console.log(error);
        }
    },
};

admin.pages = {
    init: function () {
        this.setTitle();
        admin.menu.setActivePage(window.location.href);
        admin.grid.init();
        admin.grid.inline_edit.init();
        admin.form.init();
        this.initBootstrap();
    },

    setTitle: function () {
        if (admin.ajax && admin.ajax._lastExtractedTitle) {
            document.title = admin.ajax._lastExtractedTitle;
            return;
        }
        var h1 = document.querySelector('main h1');
        if (h1 && h1.innerText) {
            document.title = h1.innerText.trim();
        }
    },

    initBootstrap: function () {
        var root = document.getElementById('pjax-container') || document;

        // popovers
        root.querySelectorAll('[data-bs-toggle="popover"]:not(.ie)').forEach(function (popoverTriggerEl) {
            bootstrap.Popover.getOrCreateInstance(popoverTriggerEl);
        });

        // tooltips
        root.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(function (tooltipTriggerEl) {
            bootstrap.Tooltip.getOrCreateInstance(tooltipTriggerEl);
        });
    },
};

admin.collectGarbage = function () {
    var root = document.getElementById('pjax-container') || document;

    if (window.bootstrap) {
        root.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(function (el) {
            var inst = bootstrap.Tooltip.getInstance(el);
            if (inst) {
                try { inst.dispose(); } catch (e) {}
            }
        });
        root.querySelectorAll('[data-bs-toggle="popover"]:not(.ie)').forEach(function (el) {
            var inst = bootstrap.Popover.getInstance(el);
            if (inst) {
                try { inst.dispose(); } catch (e) {}
            }
        });
    }

    if (window.admin && admin.grid && admin.grid.inline_edit && typeof admin.grid.inline_edit.dispose === 'function') {
        admin.grid.inline_edit.dispose();
    }

    if (window.admin && admin.grid && Array.isArray(admin.grid.selected)) {
        admin.grid.selected = [];
    }

    if (window.admin && admin.form) {
        admin.form.beforeSaveCallbacks = [];
    }

    document.querySelectorAll('.flatpickr-calendar, .lavero-image-preview-modal, .context-menu').forEach(function (node) {
        node.remove();
    });
};
