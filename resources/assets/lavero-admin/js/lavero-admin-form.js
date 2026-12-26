/*-------------------------------------------------*/
/* forms */
/*-------------------------------------------------*/

admin.form = {
    id: false,
    tabs_ref: false,
    beforeSaveCallbacks: [],

    init: function () {
        this.addAjaxSubmit();
        this.footer();
        this.tabs();
        this.initValidation();
        this.unsavedGuard.init();
        this.initKeyboardShortcuts();
        this.initDoubleSubmitPrevention();
    },

    unsavedGuard: {
        isDirty: false,
        enabled: true,
        bound: false,

        init: function () {
            let self = this;
            self.isDirty = false;

            document.querySelectorAll('form[pjax-container], form.form-horizontal, form.needs-validation').forEach(form => {
                if (form.getAttribute('data-unsaved-guard') === 'false') {
                    return;
                }

                form.addEventListener('input', function () {
                    if (self.enabled) {
                        self.isDirty = true;
                    }
                });

                form.addEventListener('change', function () {
                    if (self.enabled) {
                        self.isDirty = true;
                    }
                });

                form.addEventListener('submit', function () {
                    self.isDirty = false;
                });
            });

            if (!self.bound) {
                self.bound = true;
                window.addEventListener('beforeunload', function (e) {
                    if (self.enabled && self.isDirty) {
                        e.preventDefault();
                        e.returnValue = '';
                        return '';
                    }
                });
            }
        },

        reset: function () {
            this.isDirty = false;
        }
    },

    addSaveCallback: function (callback) {
        this.beforeSaveCallbacks.push(callback);
    },

    beforeSave: function () {
        for (var i = 0; i < this.beforeSaveCallbacks.length; i++) {
            var callback = this.beforeSaveCallbacks[i];
            if (typeof callback === 'function') {
                callback();
            }
        }
    },

    addAjaxSubmit: function () {
        // forms that should be submitted with ajax
        Array.from(document.getElementsByTagName('form')).forEach((form) => {
            if (form.getAttribute('pjax-container') != null && !form.classList.contains('has-ajax-handler')) {
                form.addEventListener('submit', function (event) {
                    admin.form.submit(event.target);

                    event.preventDefault();
                    return false;
                });

                form.classList.add('has-ajax-handler');
            }
        });
    },

    submit: function (form, result_function) {
        let method = form.getAttribute('method').toLowerCase();
        let url = String(form.getAttribute('action')).split('?')[0];
        let obj = {};

        this.beforeSave();

        if (admin.form.validate(form)) {
            if (method === 'post' || method === 'put') {
                obj.data = new FormData(form);
                obj.method = method;
            } else {
                //let data = Object.fromEntries(new FormData(form).entries()); //this doesn't get arrays, not sure why used in the first place
                let data = new FormData(form);
                let searchParams = new URLSearchParams(data);
                let query_str = searchParams.toString();
                url += '?' + query_str;

                if (typeof result_function !== 'function') {
                    admin.ajax.setUrl(url);
                }
            }

            if (typeof result_function === 'function') {
                admin.ajax.request(url, obj, result_function);
            } else {
                admin.ajax.load(url, obj);
            }
        } else {
            console.log('Form still has errors');
        }
    },

    footer: function () {
        document.querySelectorAll('.after-submit').forEach((check) => {
            if (check.dataset.afterSubmitInitialized === '1') {
                return;
            }
            check.dataset.afterSubmitInitialized = '1';
            check.addEventListener('click', function () {
                var current = this;
                document.querySelectorAll('.after-submit').forEach((other) => {
                    if (other !== current) {
                        other.checked = false;
                    }
                });
            });
        });
    },

    tabs: function () {
        var hash = document.location.hash;
        if (hash) {
            var activeTab = null;
            document.querySelectorAll('.nav-tabs a[href]').forEach((a) => {
                if (a.getAttribute('href') === hash) {
                    activeTab = a;
                }
            });
            if (activeTab) {
                new bootstrap.Tab(activeTab).show();
            }
        }

        this.tabs_ref = document.querySelectorAll('.nav-tabs');
        if (this.tabs_ref.length) {
            this.tabs_ref.forEach((tab) => {
                if (tab.dataset.tabHashInitialized === '1') {
                    return;
                }
                tab.dataset.tabHashInitialized = '1';
                tab.addEventListener('shown.bs.tab', function (event) {
                    // replaceState instead of pushState (prevents tab navigation from going into history)
                    if (event.target && event.target.hash) {
                        history.replaceState(null, null, event.target.hash);
                    }
                });
            });
        }
        this.check_tab_errors();
    },

    check_tab_errors() {
        let errors = document.querySelectorAll('.tab-pane .has-error, .was-validated .tab-pane .form-control:invalid');
        if (this.tabs_ref && this.tabs_ref.length && errors.length) {
            let first_tab = false;
            errors.forEach((error) => {
                let pane = error.closest('.tab-pane');
                if (!pane || !pane.getAttribute('id')) {
                    return;
                }
                let tabId = '#' + pane.getAttribute('id');
                document.querySelectorAll('li a[href]').forEach((link) => {
                    if (link.getAttribute('href') === tabId) {
                        let icon = link.querySelector('i');
                        if (icon) {
                            icon.classList.remove('d-none', 'hide');
                        }
                    }
                });
                if (!first_tab) {
                    first_tab = tabId;
                }
            });
            if (first_tab) {
                let errorTab = null;
                document.querySelectorAll('.nav-tabs a[href]').forEach((link) => {
                    if (link.getAttribute('href') === first_tab) {
                        errorTab = link;
                    }
                });
                if (errorTab) {
                    new bootstrap.Tab(errorTab).show();
                }
            }
        }
    },

    disable_cascaded_forms: function (selector) {
        document.querySelector(selector).addEventListener('submit', function (event) {
            let elems = event.target.querySelectorAll('div.cascade-group.d-none input');
            if (elems) {
                elems.forEach((field) => {
                    field.setAttribute('disabled', true);
                });
            }
        });
    },

    initValidation: function () {
        var forms = document.querySelectorAll('.needs-validation');
        forms.forEach(function (form) {
            if (form.dataset.validationInitialized === '1') {
                return;
            }
            form.dataset.validationInitialized = '1';
            form.addEventListener(
                'submit',
                function (event) {
                    if (!admin.form.validate(form)) {
                        event.preventDefault();
                        event.stopPropagation();
                    }
                    return false;
                },
                false
            );
        });
    },

    resetSubmitButtons: function (scope) {
        var root = scope || document;
        root.querySelectorAll('button[type="submit"][disabled], input[type="submit"][disabled]').forEach(function (btn) {
            btn.disabled = false;
            btn.querySelectorAll('.double-submit-spinner').forEach(function (spinner) {
                spinner.remove();
            });
        });
    },

    validate: function (form) {
        let res = true;

        if (form.classList.contains('needs-validation')) {
            res = form.checkValidity();
            form.classList.add('was-validated');
            admin.form.check_tab_errors();

            if (!res) {
                let firstInvalid = form.querySelector(':invalid, .is-invalid');
                if (firstInvalid) {
                    firstInvalid.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    try { firstInvalid.focus(); } catch (e) {}
                }
            }
        }
        return res;
    },

    initDoubleSubmitPrevention: function () {
        document.querySelectorAll('form[pjax-container], form.form-horizontal, form.needs-validation').forEach(form => {
            if (form.dataset.doubleSubmitAttached) return;
            form.dataset.doubleSubmitAttached = 'true';

            form.addEventListener('submit', function (e) {
                if (form.classList.contains('needs-validation') && !form.checkValidity()) {
                    return;
                }
                let submitBtns = form.querySelectorAll('button[type="submit"], input[type="submit"]');
                submitBtns.forEach(btn => {
                    if (btn.disabled) return;
                    btn.disabled = true;
                    if (btn.tagName === 'BUTTON') {
                        let spinner = document.createElement('span');
                        spinner.className = 'spinner-border spinner-border-sm me-1 double-submit-spinner';
                        spinner.setAttribute('role', 'status');
                        spinner.setAttribute('aria-hidden', 'true');
                        btn.prepend(spinner);
                    }
                });
            });
        });
    },

    initKeyboardShortcuts: function () {
        if (this._shortcutsBound) return;
        this._shortcutsBound = true;

        document.addEventListener('keydown', function (e) {
            if ((e.ctrlKey || e.metaKey) && (e.key === 's' || e.key === 'S' || e.code === 'KeyS')) {
                let forms = document.querySelectorAll('form[pjax-container], form.form-horizontal');
                if (forms.length > 0) {
                    let targetForm = null;
                    if (document.activeElement && document.activeElement.closest('form')) {
                        targetForm = document.activeElement.closest('form');
                    } else {
                        targetForm = forms[0];
                    }
                    if (targetForm) {
                        e.preventDefault();
                        let submitBtn = targetForm.querySelector('button[type="submit"]');
                        if (submitBtn) {
                            submitBtn.click();
                        } else {
                            targetForm.requestSubmit ? targetForm.requestSubmit() : targetForm.submit();
                        }
                    }
                }
            }
        });
    },
};
