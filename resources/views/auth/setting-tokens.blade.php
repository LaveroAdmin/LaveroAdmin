@php
    $user = $user ?? Admin::user();
    if (!isset($tableExists)) {
        $tableName = config('admin.database.api_tokens_table', 'admin_api_tokens');
        $connection = config('admin.database.connection') ?: config('database.default');
        $tableExists = \Illuminate\Support\Facades\Schema::connection($connection)->hasTable($tableName);
    }
    if (!isset($tokens)) {
        $tokens = ($tableExists && $user && method_exists($user, 'apiTokens'))
            ? $user->apiTokens()->latest('id')->get()
            : collect();
    }
    $storeUrl = route('admin.tokens.store');
    $destroyUrlTemplate = route('admin.tokens.destroy', ['id' => '__ID__']);
    $destroyAllUrl = route('admin.tokens.destroy-all');
    $mcpEndpointUrl = url('/mcp/admin');
@endphp

<div class="card mb-0" id="la-api-tokens-card" data-tokens-initialized="0"
     data-store-url="{{ $storeUrl }}"
     data-destroy-url="{{ $destroyUrlTemplate }}"
     data-destroy-all-url="{{ $destroyAllUrl }}"
     data-mcp-url="{{ $mcpEndpointUrl }}"
     data-confirm-text="{{ __('admin.api_token_revoke_confirm') }}"
     data-confirm-all-text="{{ __('admin.api_token_revoke_all_confirm') }}"
     data-copied-text="{{ __('admin.api_token_copied') }}"
     data-revoke-text="{{ __('admin.api_token_revoke') }}"
     data-cancel-text="{{ __('admin.cancel') }}"
     data-never-text="{{ __('admin.api_token_never') }}"
     data-empty-title="{{ __('admin.api_tokens_empty') }}"
     data-empty-hint="{{ __('admin.api_tokens_empty_hint') }}">
    <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div>
            <h5 class="card-title mb-0 d-flex align-items-center gap-2">
                <i class="icon-key text-muted"></i>
                <span>{{ __('admin.api_tokens') }}</span>
                <span class="la-badge la-badge--neutral la-tabular" id="la-tokens-count">{{ $tokens->count() }}</span>
            </h5>
            <div class="small text-muted mt-1">{{ __('admin.api_tokens_description') }}</div>
        </div>
        @if($tableExists)
            <button type="button" class="btn btn-sm btn-soft-danger {{ $tokens->count() >= 2 ? '' : 'd-none' }}" id="la-token-revoke-all-btn">
                <i class="icon-trash me-1"></i>{{ __('admin.api_token_revoke_all') }}
            </button>
        @endif
    </div>

    @if(!$tableExists)
        <div class="card-body">
            <div class="alert alert-warning mb-0 small">
                <i class="icon-exclamation-triangle me-1"></i>
                {{ __('admin.api_tokens_migration_missing') }}
            </div>
        </div>
    @else
        <div class="lavero-screen-panel lavero-screen-panel--muted">
            <form id="la-token-create-form" class="row g-2 align-items-end w-100">
                <div class="col-12 col-md-4">
                    <label for="la-token-name" class="form-label small fw-semibold mb-1">{{ __('admin.api_token_name') }}</label>
                    <input type="text" class="form-control form-control-sm" id="la-token-name" name="name"
                           maxlength="120" required placeholder="{{ __('admin.api_token_name_placeholder') }}">
                </div>
                <div class="col-12 col-md-4">
                    <label for="la-token-abilities" class="form-label small fw-semibold mb-1">{{ __('admin.api_token_abilities') }}</label>
                    <input type="text" class="form-control form-control-sm font-monospace" id="la-token-abilities" name="abilities"
                           maxlength="255" value="*" placeholder="*">
                </div>
                <div class="col-6 col-md-2">
                    <label for="la-token-expires" class="form-label small fw-semibold mb-1">{{ __('admin.api_token_expiration') }}</label>
                    <select class="form-select form-select-sm" id="la-token-expires" name="expires_in">
                        <option value="never">{{ __('admin.api_token_never') }}</option>
                        <option value="7">{{ __('admin.api_token_days', ['days' => 7]) }}</option>
                        <option value="30">{{ __('admin.api_token_days', ['days' => 30]) }}</option>
                        <option value="90">{{ __('admin.api_token_days', ['days' => 90]) }}</option>
                        <option value="365">{{ __('admin.api_token_days', ['days' => 365]) }}</option>
                    </select>
                </div>
                <div class="col-6 col-md-2 d-grid">
                    <button type="submit" class="btn btn-sm btn-primary" id="la-token-submit-btn">
                        <i class="icon-plus me-1"></i>{{ __('admin.api_token_create') }}
                    </button>
                </div>
                <div class="col-12 d-flex flex-wrap align-items-center justify-content-between gap-2 pt-1">
                    <div class="la-ability-chips" id="la-ability-chips">
                        <button type="button" class="la-ability-chip is-active" data-ability="*">*</button>
                        <button type="button" class="la-ability-chip" data-ability="mcp:read">mcp:read</button>
                        <button type="button" class="la-ability-chip" data-ability="mcp:write">mcp:write</button>
                        <button type="button" class="la-ability-chip" data-ability="read">read</button>
                        <button type="button" class="la-ability-chip" data-ability="write">write</button>
                    </div>
                    <div class="small text-muted">{{ __('admin.api_token_abilities_hint') }}</div>
                </div>
            </form>
        </div>

        <div id="la-token-reveal" class="lavero-screen-panel lavero-screen-panel--warning d-none">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                <strong class="small"><i class="icon-exclamation-triangle me-1"></i>{{ __('admin.api_token_created_warning') }}</strong>
                <div class="d-flex flex-wrap gap-1">
                    <button type="button" class="btn btn-xs btn-outline-secondary" id="la-token-copy-btn">
                        <i class="icon-copy me-1"></i><span id="la-token-copy-label">{{ __('admin.api_token_copy') }}</span>
                    </button>
                    <button type="button" class="btn btn-xs btn-outline-secondary" id="la-token-copy-header-btn">
                        <i class="icon-copy me-1"></i>{{ __('admin.api_token_copy_header') }}
                    </button>
                    <button type="button" class="btn btn-xs btn-outline-primary" id="la-token-copy-mcp-btn">
                        <i class="icon-code me-1"></i>{{ __('admin.api_token_copy_mcp_json') }}
                    </button>
                </div>
            </div>
            <pre class="la-code-block mb-2" id="la-token-plain-value"></pre>
            <div class="small text-muted mb-2">
                {{ __('admin.api_token_auth_header_hint') }}
                <code class="la-code" id="la-token-header-preview"></code>
            </div>
            <div class="small fw-semibold text-muted mb-1">{{ __('admin.api_token_mcp_config') }}</div>
            <pre class="la-console mb-0" id="la-token-mcp-json"></pre>
        </div>

        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" id="la-tokens-table">
                    <thead>
                        <tr>
                            <th class="ps-3">{{ __('admin.api_token_name') }}</th>
                            <th>{{ __('admin.api_token_col_token') }}</th>
                            <th>{{ __('admin.api_token_col_abilities') }}</th>
                            <th class="text-nowrap">{{ __('admin.api_token_col_last_used') }}</th>
                            <th class="text-nowrap">{{ __('admin.api_token_col_expires') }}</th>
                            <th class="text-end pe-3">{{ __('admin.action') }}</th>
                        </tr>
                    </thead>
                    <tbody id="la-tokens-tbody">
                        @forelse($tokens as $token)
                            @php $isExpired = $token->isExpired(); @endphp
                            <tr data-token-id="{{ $token->id }}">
                                <td class="ps-3 fw-semibold">{{ $token->name }}</td>
                                <td><code class="la-code">{{ $token->masked_token }}</code></td>
                                <td>
                                    @foreach((array) ($token->abilities ?? ['*']) as $ability)
                                        <span class="la-badge la-badge--neutral font-monospace me-1">{{ $ability }}</span>
                                    @endforeach
                                </td>
                                <td class="small text-muted la-tabular text-nowrap">
                                    @if($token->last_used_at)
                                        {{ $token->last_used_at->format('Y-m-d H:i') }}
                                        @if($token->last_used_ip)
                                            <span class="ms-1">({{ $token->last_used_ip }})</span>
                                        @endif
                                    @else
                                        —
                                    @endif
                                </td>
                                <td class="small la-tabular text-nowrap">
                                    @if($token->expires_at)
                                        @if($isExpired)
                                            <span class="la-badge la-badge--danger">{{ __('admin.api_token_expired') }}</span>
                                        @else
                                            {{ $token->expires_at->format('Y-m-d H:i') }}
                                        @endif
                                    @else
                                        <span class="text-muted">{{ __('admin.api_token_never') }}</span>
                                    @endif
                                </td>
                                <td class="text-end pe-3">
                                    <button type="button" class="btn btn-xs btn-soft-danger la-token-revoke-btn" data-id="{{ $token->id }}">
                                        {{ __('admin.api_token_revoke') }}
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr id="la-tokens-empty-row">
                                <td colspan="6" class="p-0 border-0">
                                    <div class="la-empty py-4">
                                        <div class="la-empty__icon"><i class="icon-key"></i></div>
                                        <div class="la-empty__title">{{ __('admin.api_tokens_empty') }}</div>
                                        <div class="la-empty__desc">{{ __('admin.api_tokens_empty_hint') }}</div>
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
    function initApiTokens() {
        var card = document.getElementById('la-api-tokens-card');
        if (!card || card.getAttribute('data-tokens-initialized') === '1') {
            return;
        }
        card.setAttribute('data-tokens-initialized', '1');

        var form = document.getElementById('la-token-create-form');
        if (!form) return;

        var storeUrl = card.getAttribute('data-store-url');
        var destroyTpl = card.getAttribute('data-destroy-url');
        var destroyAllUrl = card.getAttribute('data-destroy-all-url');
        var mcpUrl = card.getAttribute('data-mcp-url');
        var confirmText = card.getAttribute('data-confirm-text');
        var confirmAllText = card.getAttribute('data-confirm-all-text');
        var copiedText = card.getAttribute('data-copied-text');
        var revokeText = card.getAttribute('data-revoke-text');
        var cancelText = card.getAttribute('data-cancel-text');
        var neverText = card.getAttribute('data-never-text');
        var emptyTitle = card.getAttribute('data-empty-title');
        var emptyHint = card.getAttribute('data-empty-hint');

        var tbody = document.getElementById('la-tokens-tbody');
        var countBadge = document.getElementById('la-tokens-count');
        var tabCountBadge = document.getElementById('la-tab-tokens-count');
        var heroCountBadge = document.getElementById('la-hero-tokens-count');
        var revokeAllBtn = document.getElementById('la-token-revoke-all-btn');
        var abilitiesInput = document.getElementById('la-token-abilities');
        var chipsWrap = document.getElementById('la-ability-chips');
        var revealBox = document.getElementById('la-token-reveal');
        var plainEl = document.getElementById('la-token-plain-value');
        var headerEl = document.getElementById('la-token-header-preview');
        var mcpJsonEl = document.getElementById('la-token-mcp-json');
        var copyBtn = document.getElementById('la-token-copy-btn');
        var copyLabel = document.getElementById('la-token-copy-label');
        var copyHeaderBtn = document.getElementById('la-token-copy-header-btn');
        var copyMcpBtn = document.getElementById('la-token-copy-mcp-btn');
        var submitBtn = document.getElementById('la-token-submit-btn');
        var csrfToken = (window.LA && LA.token) || (document.querySelector('meta[name="csrf-token"]') || {}).content || '';

        function esc(value) {
            return String(value == null ? '' : value)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');
        }

        function copyToClip(text, labelNode) {
            if (!text) return;
            var done = function () {
                if (labelNode) {
                    var prev = labelNode.textContent;
                    labelNode.textContent = copiedText;
                    setTimeout(function () { labelNode.textContent = prev; }, 1600);
                } else if (window.admin && admin.toastr) {
                    admin.toastr.success(copiedText);
                }
            };
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(text).then(done).catch(done);
            } else {
                done();
            }
        }

        function confirmDialog(message, onConfirm) {
            if (window.Swal) {
                Swal.fire({
                    title: message,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#dc2626',
                    cancelButtonColor: '#64748b',
                    confirmButtonText: revokeText,
                    cancelButtonText: cancelText
                }).then(function (res) {
                    if (res.isConfirmed) onConfirm();
                });
            } else if (window.confirm(message)) {
                onConfirm();
            }
        }

        function parseAbilities() {
            return (abilitiesInput.value || '')
                .split(',')
                .map(function (s) { return s.trim(); })
                .filter(Boolean);
        }

        function syncChips() {
            if (!chipsWrap || !abilitiesInput) return;
            var current = parseAbilities();
            chipsWrap.querySelectorAll('.la-ability-chip').forEach(function (chip) {
                var ab = chip.getAttribute('data-ability');
                chip.classList.toggle('is-active', current.indexOf(ab) !== -1);
            });
        }

        if (chipsWrap && abilitiesInput) {
            chipsWrap.addEventListener('click', function (e) {
                var chip = e.target.closest('.la-ability-chip');
                if (!chip) return;
                var ab = chip.getAttribute('data-ability');
                if (ab === '*') {
                    abilitiesInput.value = '*';
                } else {
                    var list = parseAbilities().filter(function (x) { return x !== '*'; });
                    var idx = list.indexOf(ab);
                    if (idx === -1) {
                        list.push(ab);
                    } else {
                        list.splice(idx, 1);
                    }
                    abilitiesInput.value = list.length ? list.join(', ') : '*';
                }
                syncChips();
            });
            abilitiesInput.addEventListener('input', syncChips);
        }

        function updateCounts() {
            var count = tbody.querySelectorAll('tr[data-token-id]').length;
            if (countBadge) countBadge.textContent = String(count);
            if (tabCountBadge) tabCountBadge.textContent = String(count);
            if (heroCountBadge) heroCountBadge.textContent = String(count);
            if (revokeAllBtn) revokeAllBtn.classList.toggle('d-none', count < 2);

            if (count === 0 && !document.getElementById('la-tokens-empty-row')) {
                var emptyRow = document.createElement('tr');
                emptyRow.id = 'la-tokens-empty-row';
                emptyRow.innerHTML = '<td colspan="6" class="p-0 border-0"><div class="la-empty py-4">' +
                    '<div class="la-empty__icon"><i class="icon-key"></i></div>' +
                    '<div class="la-empty__title">' + esc(emptyTitle) + '</div>' +
                    '<div class="la-empty__desc">' + esc(emptyHint) + '</div>' +
                    '</div></td>';
                tbody.appendChild(emptyRow);
            }
        }

        function appendRow(token) {
            var emptyRow = document.getElementById('la-tokens-empty-row');
            if (emptyRow) emptyRow.remove();

            var abilities = Array.isArray(token.abilities) ? token.abilities : ['*'];
            var abilitiesHtml = abilities.map(function (ab) {
                return '<span class="la-badge la-badge--neutral font-monospace me-1">' + esc(ab) + '</span>';
            }).join('');

            var expiresHtml = token.expires_at
                ? esc(token.expires_at)
                : '<span class="text-muted">' + esc(neverText) + '</span>';

            var tr = document.createElement('tr');
            tr.setAttribute('data-token-id', String(token.id));
            tr.innerHTML = '<td class="ps-3 fw-semibold">' + esc(token.name) + '</td>' +
                '<td><code class="la-code">' + esc(token.masked_token) + '</code></td>' +
                '<td>' + abilitiesHtml + '</td>' +
                '<td class="small text-muted la-tabular text-nowrap">—</td>' +
                '<td class="small la-tabular text-nowrap">' + expiresHtml + '</td>' +
                '<td class="text-end pe-3"><button type="button" class="btn btn-xs btn-soft-danger la-token-revoke-btn" data-id="' + esc(token.id) + '">' + esc(revokeText) + '</button></td>';
            tbody.insertBefore(tr, tbody.firstChild);
            updateCounts();
        }

        form.addEventListener('submit', function (e) {
            e.preventDefault();
            if (submitBtn) submitBtn.disabled = true;

            var payload = {
                name: (document.getElementById('la-token-name').value || '').trim(),
                abilities: (abilitiesInput.value || '*').trim(),
                expires_in: document.getElementById('la-token-expires').value || 'never'
            };

            fetch(storeUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                },
                body: JSON.stringify(payload)
            })
            .then(function (res) {
                return res.json().then(function (data) { return { ok: res.ok, data: data }; });
            })
            .then(function (result) {
                if (!result.ok || !result.data || !result.data.status) {
                    var msg = (result.data && result.data.message) ? result.data.message : 'Error';
                    if (window.admin && admin.toastr) admin.toastr.error(msg);
                    return;
                }

                var plain = result.data.plain_text_token;
                var mcpJson = JSON.stringify({
                    mcpServers: {
                        'lavero-admin': {
                            url: mcpUrl,
                            headers: {
                                Authorization: 'Bearer ' + plain
                            }
                        }
                    }
                }, null, 2);

                plainEl.textContent = plain;
                headerEl.textContent = 'Authorization: Bearer ' + plain;
                if (mcpJsonEl) mcpJsonEl.textContent = mcpJson;
                revealBox.classList.remove('d-none');

                appendRow(result.data.token);
                form.reset();
                abilitiesInput.value = '*';
                syncChips();

                if (window.admin && admin.toastr && result.data.message) {
                    admin.toastr.success(result.data.message);
                }
            })
            .catch(function () {
                if (window.admin && admin.toastr) admin.toastr.error('Request failed');
            })
            .finally(function () {
                if (submitBtn) submitBtn.disabled = false;
            });
        });

        if (copyBtn) {
            copyBtn.addEventListener('click', function () {
                copyToClip(plainEl.textContent || '', copyLabel);
            });
        }
        if (copyHeaderBtn) {
            copyHeaderBtn.addEventListener('click', function () {
                copyToClip(headerEl.textContent || '', null);
            });
        }
        if (copyMcpBtn && mcpJsonEl) {
            copyMcpBtn.addEventListener('click', function () {
                copyToClip(mcpJsonEl.textContent || '', null);
            });
        }

        if (revokeAllBtn) {
            revokeAllBtn.addEventListener('click', function () {
                confirmDialog(confirmAllText, function () {
                    revokeAllBtn.disabled = true;
                    fetch(destroyAllUrl, {
                        method: 'DELETE',
                        headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken }
                    })
                    .then(function (res) {
                        return res.json().then(function (data) { return { ok: res.ok, data: data }; });
                    })
                    .then(function (result) {
                        if (!result.ok || !result.data || !result.data.status) {
                            if (window.admin && admin.toastr) admin.toastr.error((result.data && result.data.message) || 'Error');
                            return;
                        }
                        tbody.querySelectorAll('tr[data-token-id]').forEach(function (r) { r.remove(); });
                        updateCounts();
                        if (window.admin && admin.toastr && result.data.message) admin.toastr.success(result.data.message);
                    })
                    .finally(function () {
                        revokeAllBtn.disabled = false;
                    });
                });
            });
        }

        tbody.addEventListener('click', function (e) {
            var btn = e.target.closest('.la-token-revoke-btn');
            if (!btn) return;
            var id = btn.getAttribute('data-id');
            if (!id) return;

            confirmDialog(confirmText, function () {
                var url = destroyTpl.replace('__ID__', encodeURIComponent(id));
                btn.disabled = true;

                fetch(url, {
                    method: 'DELETE',
                    headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken }
                })
                .then(function (res) {
                    return res.json().then(function (data) { return { ok: res.ok, data: data }; });
                })
                .then(function (result) {
                    if (!result.ok || !result.data || !result.data.status) {
                        btn.disabled = false;
                        if (window.admin && admin.toastr) admin.toastr.error((result.data && result.data.message) || 'Error');
                        return;
                    }
                    var row = tbody.querySelector('tr[data-token-id="' + id + '"]');
                    if (row) row.remove();
                    updateCounts();
                    if (window.admin && admin.toastr && result.data.message) {
                        admin.toastr.success(result.data.message);
                    }
                })
                .catch(function () {
                    btn.disabled = false;
                    if (window.admin && admin.toastr) admin.toastr.error('Request failed');
                });
            });
        });
    }

    initApiTokens();
    if (!window.__laApiTokensPjaxBound) {
        window.__laApiTokensPjaxBound = true;
        document.addEventListener('pjax:end', initApiTokens);
    }
})();
</script>
