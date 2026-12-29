@php
    $user = $user ?? Admin::user();
    $passkeys = $passkeys ?? collect();
    $tableExists = $tableExists ?? false;
    $registerOptionsUrl = route('admin.passkeys.register.options');
    $registerVerifyUrl = route('admin.passkeys.register.verify');
    $renameUrlTemplate = route('admin.passkeys.rename', ['id' => '__ID__']);
    $destroyUrlTemplate = route('admin.passkeys.destroy', ['id' => '__ID__']);
@endphp

<div class="card mb-0" id="la-passkeys-card" data-passkeys-initialized="0"
     data-register-options-url="{{ $registerOptionsUrl }}"
     data-register-verify-url="{{ $registerVerifyUrl }}"
     data-rename-url="{{ $renameUrlTemplate }}"
     data-destroy-url="{{ $destroyUrlTemplate }}"
     data-csrf="{{ csrf_token() }}"
     data-added-text="{{ __('admin.passkey_added') }}"
     data-adding-text="{{ __('admin.passkey_adding') }}"
     data-renamed-text="{{ __('admin.passkey_renamed') }}"
     data-deleted-text="{{ __('admin.passkey_deleted') }}"
     data-rename-title="{{ __('admin.passkey_rename_title') }}"
     data-rename-label="{{ __('admin.passkey_name') }}"
     data-save-text="{{ __('admin.save') }}"
     data-delete-confirm="{{ __('admin.passkey_delete_confirm') }}"
     data-delete-text="{{ __('admin.delete') }}"
     data-rename-btn-text="{{ __('admin.passkey_rename') }}"
     data-cancel-text="{{ __('admin.cancel') }}"
     data-cancelled-text="{{ __('admin.passkey_cancelled') }}"
     data-error-text="{{ __('admin.passkey_register_failed') }}"
     data-synced-text="{{ __('admin.passkey_synced') }}"
     data-empty-title="{{ __('admin.passkeys_empty') }}"
     data-empty-hint="{{ __('admin.passkeys_empty_hint') }}">
    <div class="card-header">
        <h5 class="card-title mb-0 d-flex align-items-center gap-2">
            <i class="icon-fingerprint text-muted"></i>
            <span>{{ __('admin.passkeys') }}</span>
            <span class="la-badge la-badge--neutral la-tabular" id="la-passkeys-count">{{ $passkeys->count() }}</span>
        </h5>
        <div class="small text-muted mt-1">{{ __('admin.passkeys_description') }}</div>
    </div>

    @if(!$tableExists)
        <div class="card-body">
            <div class="alert alert-warning mb-0 small">
                <i class="icon-exclamation-triangle me-1"></i>
                {{ __('admin.passkeys_migration_missing') }}
            </div>
        </div>
    @else
        <div class="lavero-screen-panel lavero-screen-panel--muted">
            <div id="la-passkey-unsupported-alert" class="alert alert-warning small mb-3 d-none w-100" role="alert">
                <i class="icon-exclamation-triangle me-1"></i>
                {{ __('admin.passkey_https_required') }}
            </div>

            <form id="la-passkey-register-form" class="row g-2 align-items-end w-100">
                <div class="col-12 col-md-8 col-lg-6">
                    <label for="la-passkey-name" class="form-label small fw-semibold mb-1">{{ __('admin.passkey_name') }}</label>
                    <input type="text" class="form-control form-control-sm" id="la-passkey-name" name="name"
                           maxlength="120" required placeholder="{{ __('admin.passkey_name_placeholder') }}">
                </div>
                <div class="col-12 col-md-4 col-lg-3 d-grid">
                    <button type="submit" class="btn btn-sm btn-primary" id="la-passkey-add-btn">
                        <i class="icon-plus me-1"></i><span>{{ __('admin.passkey_add') }}</span>
                    </button>
                </div>
            </form>
        </div>

        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" id="la-passkeys-table">
                    <thead>
                        <tr>
                            <th class="ps-3">{{ __('admin.passkey_name') }}</th>
                            <th>{{ __('admin.passkey_col_algorithm') }}</th>
                            <th class="text-nowrap">{{ __('admin.passkey_col_last_used') }}</th>
                            <th class="text-nowrap">{{ __('admin.passkey_col_created') }}</th>
                            <th class="text-end pe-3">{{ __('admin.action') }}</th>
                        </tr>
                    </thead>
                    <tbody id="la-passkeys-tbody">
                        @forelse($passkeys as $passkey)
                            <tr data-passkey-id="{{ $passkey->id }}">
                                <td class="ps-3">
                                    <div class="d-flex flex-wrap align-items-center gap-2">
                                        <span class="fw-semibold la-passkey-name-cell">{{ $passkey->name }}</span>
                                        @if($passkey->backup_state)
                                            <span class="la-badge la-badge--info">{{ __('admin.passkey_synced') }}</span>
                                        @endif
                                    </div>
                                </td>
                                <td><code class="la-code">{{ $passkey->algorithm_label }}</code></td>
                                <td class="small text-muted la-tabular text-nowrap">
                                    @if($passkey->last_used_at)
                                        {{ $passkey->last_used_at->format('Y-m-d H:i') }}
                                        @if($passkey->last_used_ip)
                                            <span class="ms-1">({{ $passkey->last_used_ip }})</span>
                                        @endif
                                    @else
                                        —
                                    @endif
                                </td>
                                <td class="small text-muted la-tabular text-nowrap">
                                    {{ $passkey->created_at ? $passkey->created_at->format('Y-m-d H:i') : '—' }}
                                </td>
                                <td class="text-end pe-3">
                                    <div class="la-row-actions justify-content-end">
                                        <button type="button" class="btn btn-xs btn-outline-secondary la-passkey-rename-btn"
                                                data-id="{{ $passkey->id }}">
                                            {{ __('admin.passkey_rename') }}
                                        </button>
                                        <button type="button" class="btn btn-xs btn-soft-danger la-passkey-delete-btn"
                                                data-id="{{ $passkey->id }}">
                                            {{ __('admin.delete') }}
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr id="la-passkeys-empty-row">
                                <td colspan="5" class="p-0 border-0">
                                    <div class="la-empty py-4">
                                        <div class="la-empty__icon"><i class="icon-fingerprint"></i></div>
                                        <div class="la-empty__title">{{ __('admin.passkeys_empty') }}</div>
                                        <div class="la-empty__desc">{{ __('admin.passkeys_empty_hint') }}</div>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>

<script data-exec-on-popstate>
(function () {
    function initPasskeys() {
        var card = document.getElementById('la-passkeys-card');
        if (!card || card.getAttribute('data-passkeys-initialized') === '1') {
            return;
        }
        card.setAttribute('data-passkeys-initialized', '1');

        var form = document.getElementById('la-passkey-register-form');
        var tbody = document.getElementById('la-passkeys-tbody');
        if (!form || !tbody) {
            return;
        }

        var registerOptionsUrl = card.getAttribute('data-register-options-url');
        var registerVerifyUrl = card.getAttribute('data-register-verify-url');
        var renameTpl = card.getAttribute('data-rename-url');
        var destroyTpl = card.getAttribute('data-destroy-url');
        var csrf = card.getAttribute('data-csrf') || (window.LA && LA.token) || (document.querySelector('meta[name="csrf-token"]') || {}).content || '';

        var addedText = card.getAttribute('data-added-text') || 'Passkey added';
        var addingText = card.getAttribute('data-adding-text') || 'Waiting for device...';
        var renamedText = card.getAttribute('data-renamed-text') || 'Passkey renamed';
        var deletedText = card.getAttribute('data-deleted-text') || 'Passkey deleted';
        var renameTitle = card.getAttribute('data-rename-title') || 'Rename passkey';
        var renameLabel = card.getAttribute('data-rename-label') || 'Name';
        var saveText = card.getAttribute('data-save-text') || 'Save';
        var deleteConfirm = card.getAttribute('data-delete-confirm') || 'Delete this passkey?';
        var deleteText = card.getAttribute('data-delete-text') || 'Delete';
        var renameBtnText = card.getAttribute('data-rename-btn-text') || 'Rename';
        var cancelText = card.getAttribute('data-cancel-text') || 'Cancel';
        var cancelledText = card.getAttribute('data-cancelled-text') || 'Cancelled';
        var errorText = card.getAttribute('data-error-text') || 'Operation failed';
        var syncedText = card.getAttribute('data-synced-text') || 'Synced';
        var emptyTitle = card.getAttribute('data-empty-title') || 'No passkeys yet';
        var emptyHint = card.getAttribute('data-empty-hint') || '';

        var nameInput = document.getElementById('la-passkey-name');
        var addBtn = document.getElementById('la-passkey-add-btn');
        var countBadge = document.getElementById('la-passkeys-count');
        var heroCountBadge = document.getElementById('la-hero-passkeys-count');
        var unsupportedAlert = document.getElementById('la-passkey-unsupported-alert');

        var supported = Boolean(window.PublicKeyCredential && window.isSecureContext && navigator.credentials);
        if (!supported) {
            if (unsupportedAlert) unsupportedAlert.classList.remove('d-none');
            if (nameInput) nameInput.disabled = true;
            if (addBtn) addBtn.disabled = true;
        }

        function notifySuccess(msg) {
            if (window.admin && admin.toastr) {
                admin.toastr.success(msg);
            }
        }

        function notifyError(msg) {
            if (window.admin && admin.toastr) {
                admin.toastr.error(msg);
            } else if (window.Swal) {
                Swal.fire({ icon: 'error', title: msg });
            } else {
                window.alert(msg);
            }
        }

        function base64UrlToBuffer(value) {
            var base64 = String(value || '').replace(/-/g, '+').replace(/_/g, '/');
            while (base64.length % 4 !== 0) {
                base64 += '=';
            }
            var raw = window.atob(base64);
            var bytes = new Uint8Array(raw.length);
            for (var i = 0; i < raw.length; i++) {
                bytes[i] = raw.charCodeAt(i);
            }
            return bytes.buffer;
        }

        function bufferToBase64Url(buffer) {
            var bytes = new Uint8Array(buffer);
            var binary = '';
            for (var i = 0; i < bytes.byteLength; i++) {
                binary += String.fromCharCode(bytes[i]);
            }
            return window.btoa(binary).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '');
        }

        function updateCounts() {
            var count = tbody.querySelectorAll('tr[data-passkey-id]').length;
            if (countBadge) countBadge.textContent = String(count);
            if (heroCountBadge) heroCountBadge.textContent = String(count);
        }

        function ensureEmptyRow() {
            if (tbody.querySelectorAll('tr[data-passkey-id]').length > 0) {
                return;
            }
            if (document.getElementById('la-passkeys-empty-row')) {
                return;
            }
            var tr = document.createElement('tr');
            tr.id = 'la-passkeys-empty-row';

            var td = document.createElement('td');
            td.colSpan = 5;
            td.className = 'p-0 border-0';

            var wrap = document.createElement('div');
            wrap.className = 'la-empty py-4';

            var iconWrap = document.createElement('div');
            iconWrap.className = 'la-empty__icon';
            var icon = document.createElement('i');
            icon.className = 'icon-fingerprint';
            iconWrap.appendChild(icon);

            var titleEl = document.createElement('div');
            titleEl.className = 'la-empty__title';
            titleEl.textContent = emptyTitle;

            var descEl = document.createElement('div');
            descEl.className = 'la-empty__desc';
            descEl.textContent = emptyHint;

            wrap.appendChild(iconWrap);
            wrap.appendChild(titleEl);
            wrap.appendChild(descEl);
            td.appendChild(wrap);
            tr.appendChild(td);
            tbody.appendChild(tr);
        }

        function prependPasskeyRow(pk) {
            var emptyRow = document.getElementById('la-passkeys-empty-row');
            if (emptyRow) {
                emptyRow.parentNode.removeChild(emptyRow);
            }

            var tr = document.createElement('tr');
            tr.setAttribute('data-passkey-id', String(pk.id));

            // Name cell
            var tdName = document.createElement('td');
            tdName.className = 'ps-3';
            var nameWrap = document.createElement('div');
            nameWrap.className = 'd-flex flex-wrap align-items-center gap-2';
            var nameSpan = document.createElement('span');
            nameSpan.className = 'fw-semibold la-passkey-name-cell';
            nameSpan.textContent = pk.name || '';
            nameWrap.appendChild(nameSpan);
            if (pk.backup_state) {
                var syncedBadge = document.createElement('span');
                syncedBadge.className = 'la-badge la-badge--info';
                syncedBadge.textContent = syncedText;
                nameWrap.appendChild(syncedBadge);
            }
            tdName.appendChild(nameWrap);

            // Algorithm cell
            var tdAlg = document.createElement('td');
            var codeEl = document.createElement('code');
            codeEl.className = 'la-code';
            codeEl.textContent = pk.algorithm || 'ES256';
            tdAlg.appendChild(codeEl);

            // Last used cell
            var tdLast = document.createElement('td');
            tdLast.className = 'small text-muted la-tabular text-nowrap';
            tdLast.textContent = pk.last_used_at ? (pk.last_used_at + (pk.last_used_ip ? ' (' + pk.last_used_ip + ')' : '')) : '—';

            // Created cell
            var tdCreated = document.createElement('td');
            tdCreated.className = 'small text-muted la-tabular text-nowrap';
            tdCreated.textContent = pk.created_at || '—';

            // Actions cell
            var tdActions = document.createElement('td');
            tdActions.className = 'text-end pe-3';
            var actionsWrap = document.createElement('div');
            actionsWrap.className = 'la-row-actions justify-content-end';

            var btnRename = document.createElement('button');
            btnRename.type = 'button';
            btnRename.className = 'btn btn-xs btn-outline-secondary la-passkey-rename-btn';
            btnRename.setAttribute('data-id', String(pk.id));
            btnRename.textContent = renameBtnText;

            var btnDelete = document.createElement('button');
            btnDelete.type = 'button';
            btnDelete.className = 'btn btn-xs btn-soft-danger la-passkey-delete-btn';
            btnDelete.setAttribute('data-id', String(pk.id));
            btnDelete.textContent = deleteText;

            actionsWrap.appendChild(btnRename);
            actionsWrap.appendChild(btnDelete);
            tdActions.appendChild(actionsWrap);

            tr.appendChild(tdName);
            tr.appendChild(tdAlg);
            tr.appendChild(tdLast);
            tr.appendChild(tdCreated);
            tr.appendChild(tdActions);

            tbody.insertBefore(tr, tbody.firstChild);
            updateCounts();
        }

        function requestRename(id, currentName, nameCell) {
            var submitRename = function (newName) {
                var trimmed = String(newName || '').trim();
                if (!trimmed || trimmed === currentName) return;

                fetch(renameTpl.replace('__ID__', String(id)), {
                    method: 'PUT',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrf
                    },
                    credentials: 'same-origin',
                    body: JSON.stringify({ name: trimmed })
                })
                    .then(function (resp) {
                        return resp.json().then(function (data) {
                            if (!resp.ok || !data || !data.status) {
                                throw new Error((data && data.message) || errorText);
                            }
                            if (nameCell) nameCell.textContent = data.passkey ? data.passkey.name : trimmed;
                            notifySuccess(data.message || renamedText);
                        });
                    })
                    .catch(function (err) {
                        notifyError((err && err.message) || errorText);
                    });
            };

            if (window.Swal) {
                Swal.fire({
                    title: renameTitle,
                    input: 'text',
                    inputLabel: renameLabel,
                    inputValue: currentName,
                    showCancelButton: true,
                    confirmButtonText: saveText,
                    cancelButtonText: cancelText,
                    inputValidator: function (value) {
                        if (!value || !value.trim()) {
                            return renameLabel;
                        }
                    }
                }).then(function (res) {
                    if (res.isConfirmed) {
                        submitRename(res.value);
                    }
                });
            } else {
                var entered = window.prompt(renameTitle, currentName);
                if (entered !== null) {
                    submitRename(entered);
                }
            }
        }

        function requestDelete(id, row) {
            var executeDelete = function () {
                fetch(destroyTpl.replace('__ID__', String(id)), {
                    method: 'DELETE',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrf
                    },
                    credentials: 'same-origin'
                })
                    .then(function (resp) {
                        return resp.json().then(function (data) {
                            if (!resp.ok || !data || !data.status) {
                                throw new Error((data && data.message) || errorText);
                            }
                            if (row && row.parentNode) row.parentNode.removeChild(row);
                            updateCounts();
                            ensureEmptyRow();
                            notifySuccess(data.message || deletedText);
                        });
                    })
                    .catch(function (err) {
                        notifyError((err && err.message) || errorText);
                    });
            };

            if (window.Swal) {
                Swal.fire({
                    title: deleteConfirm,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#dc2626',
                    cancelButtonColor: '#64748b',
                    confirmButtonText: deleteText,
                    cancelButtonText: cancelText
                }).then(function (res) {
                    if (res.isConfirmed) executeDelete();
                });
            } else if (window.confirm(deleteConfirm)) {
                executeDelete();
            }
        }

        tbody.addEventListener('click', function (e) {
            var renameBtn = e.target.closest('.la-passkey-rename-btn');
            if (renameBtn) {
                var rRow = renameBtn.closest('tr[data-passkey-id]');
                var nameCell = rRow ? rRow.querySelector('.la-passkey-name-cell') : null;
                requestRename(renameBtn.getAttribute('data-id'), nameCell ? nameCell.textContent.trim() : '', nameCell);
                return;
            }

            var deleteBtn = e.target.closest('.la-passkey-delete-btn');
            if (deleteBtn) {
                var dRow = deleteBtn.closest('tr[data-passkey-id]');
                requestDelete(deleteBtn.getAttribute('data-id'), dRow);
            }
        });

        form.addEventListener('submit', function (e) {
            e.preventDefault();
            if (!supported) {
                return;
            }

            var deviceName = (nameInput.value || '').trim();
            if (!deviceName) {
                nameInput.focus();
                return;
            }

            var btnSpan = addBtn.querySelector('span');
            var origLabel = btnSpan ? btnSpan.textContent : '';
            addBtn.disabled = true;
            if (btnSpan) btnSpan.textContent = addingText;

            fetch(registerOptionsUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrf
                },
                credentials: 'same-origin',
                body: JSON.stringify({})
            })
                .then(function (resp) {
                    return resp.json().then(function (data) {
                        if (!resp.ok || !data || !data.status || !data.publicKey) {
                            throw new Error((data && data.message) || errorText);
                        }
                        return data.publicKey;
                    });
                })
                .then(function (publicKey) {
                    publicKey.challenge = base64UrlToBuffer(publicKey.challenge);
                    if (publicKey.user && publicKey.user.id) {
                        publicKey.user.id = base64UrlToBuffer(publicKey.user.id);
                    }
                    if (Array.isArray(publicKey.excludeCredentials)) {
                        publicKey.excludeCredentials = publicKey.excludeCredentials.map(function (cred) {
                            return Object.assign({}, cred, { id: base64UrlToBuffer(cred.id) });
                        });
                    }
                    return navigator.credentials.create({ publicKey: publicKey });
                })
                .then(function (credential) {
                    if (!credential || !credential.response) {
                        throw new Error(errorText);
                    }
                    var transports = [];
                    if (typeof credential.response.getTransports === 'function') {
                        try {
                            transports = credential.response.getTransports() || [];
                        } catch (err) {
                            transports = [];
                        }
                    }

                    return fetch(registerVerifyUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrf
                        },
                        credentials: 'same-origin',
                        body: JSON.stringify({
                            name: deviceName,
                            id: credential.id,
                            clientDataJSON: bufferToBase64Url(credential.response.clientDataJSON),
                            attestationObject: bufferToBase64Url(credential.response.attestationObject),
                            transports: transports
                        })
                    });
                })
                .then(function (resp) {
                    return resp.json().then(function (data) {
                        if (!resp.ok || !data || !data.status || !data.passkey) {
                            throw new Error((data && data.message) || errorText);
                        }
                        prependPasskeyRow(data.passkey);
                        nameInput.value = '';
                        notifySuccess(data.message || addedText);
                    });
                })
                .catch(function (err) {
                    if (err && (err.name === 'NotAllowedError' || err.name === 'AbortError')) {
                        notifyError(cancelledText);
                    } else {
                        notifyError((err && err.message) || errorText);
                    }
                })
                .then(function () {
                    addBtn.disabled = false;
                    if (btnSpan) btnSpan.textContent = origLabel;
                });
        });
    }

    initPasskeys();

    if (!window.__laPasskeysPjaxBound) {
        window.__laPasskeysPjaxBound = true;
        document.addEventListener('pjax:end', initPasskeys);
        document.addEventListener('pjax:complete', initPasskeys);
    }
})();
</script>
