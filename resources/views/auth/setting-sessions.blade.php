@php
    $sessions = $sessions ?? collect();
    $tableExists = $tableExists ?? false;
    $currentSessionId = $currentSessionId ?? '';
    $destroyUrlTemplate = route('admin.sessions.destroy', ['id' => '__ID__']);
    $destroyOthersUrl = route('admin.sessions.destroy-others');
@endphp

<div class="card mb-0" id="la-sessions-card" data-sessions-initialized="0"
     data-destroy-url="{{ $destroyUrlTemplate }}"
     data-destroy-others-url="{{ $destroyOthersUrl }}"
     data-csrf="{{ csrf_token() }}"
     data-confirm-one="{{ __('admin.session_revoke_confirm') }}"
     data-confirm-others="{{ __('admin.sessions_revoke_others_confirm') }}"
     data-revoke-text="{{ __('admin.session_revoke') }}"
     data-cancel-text="{{ __('admin.cancel') }}"
     data-revoked-text="{{ __('admin.session_revoked') }}"
     data-revoked-others-text="{{ __('admin.sessions_revoked_others') }}"
     data-error-text="{{ __('admin.error') }}">
    <div class="card-header d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div>
            <h5 class="card-title mb-0 d-flex align-items-center gap-2">
                <i class="icon-laptop text-muted"></i>
                <span>{{ __('admin.sessions_title') }}</span>
                <span class="la-badge la-badge--neutral la-tabular" id="la-sessions-count">{{ $sessions->count() }}</span>
            </h5>
            <div class="small text-muted mt-1">{{ __('admin.sessions_description') }}</div>
        </div>
        @if($tableExists)
            <button type="button" class="btn btn-sm btn-soft-danger {{ $sessions->count() > 1 ? '' : 'd-none' }}" id="la-sessions-revoke-others-btn">
                <i class="icon-sign-out-alt me-1"></i>{{ __('admin.sessions_revoke_others') }}
            </button>
        @endif
    </div>

    @if(!$tableExists)
        <div class="card-body">
            <div class="alert alert-warning mb-0 small">
                <i class="icon-exclamation-triangle me-1"></i>
                {{ __('admin.sessions_migration_missing') }}
            </div>
        </div>
    @else
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" id="la-sessions-table">
                    <thead>
                        <tr>
                            <th class="ps-3">{{ __('admin.session_col_device') }}</th>
                            <th>{{ __('admin.session_col_method') }}</th>
                            <th class="text-nowrap">{{ __('admin.session_col_ip') }}</th>
                            <th class="text-nowrap">{{ __('admin.session_col_last_activity') }}</th>
                            <th class="text-end pe-3">{{ __('admin.action') }}</th>
                        </tr>
                    </thead>
                    <tbody id="la-sessions-tbody">
                        @forelse($sessions as $session)
                            @php
                                $info = $session->device_info;
                                $isCurrent = $session->isCurrent($currentSessionId);
                                $method = strtolower((string) ($session->auth_method ?? 'session'));
                                $methodClass = 'la-badge--neutral';
                                $methodLabel = __('admin.session_method_session');
                                if ($method === 'passkey') {
                                    $methodClass = 'la-badge--primary-soft';
                                    $methodLabel = __('admin.session_method_passkey');
                                } elseif ($method === '2fa') {
                                    $methodClass = 'la-badge--info';
                                    $methodLabel = __('admin.session_method_2fa');
                                } elseif ($method === 'password') {
                                    $methodClass = 'la-badge--neutral';
                                    $methodLabel = __('admin.session_method_password');
                                }
                            @endphp
                            <tr data-session-id="{{ $session->id }}" data-is-current="{{ $isCurrent ? '1' : '0' }}">
                                <td class="ps-3">
                                    <div class="d-flex align-items-start gap-2">
                                        <span class="text-muted mt-1 flex-shrink-0"><i class="{{ $info['icon'] }}"></i></span>
                                        <div class="min-w-0">
                                            <div class="d-flex flex-wrap align-items-center gap-2">
                                                <span class="fw-semibold">{{ $info['label'] }}</span>
                                                @if($isCurrent)
                                                    <span class="la-badge la-badge--success">
                                                        <span class="la-dot la-dot--success"></span>{{ __('admin.session_current') }}
                                                    </span>
                                                @endif
                                            </div>
                                            @if(!empty($session->user_agent))
                                                <div class="small text-muted text-truncate" style="max-width: 340px;" title="{{ $session->user_agent }}">
                                                    {{ $session->user_agent }}
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                </td>
                                <td><span class="la-badge {{ $methodClass }}">{{ $methodLabel }}</span></td>
                                <td><code class="la-code">{{ $session->ip_address ?: '—' }}</code></td>
                                <td class="small la-tabular text-nowrap">
                                    <div>{{ $session->last_activity_at ? $session->last_activity_at->format('Y-m-d H:i') : '—' }}</div>
                                    @if($session->created_at)
                                        <div class="text-muted" style="font-size: 0.74rem;">
                                            {{ __('admin.session_signed_in') }}: {{ $session->created_at->format('Y-m-d H:i') }}
                                        </div>
                                    @endif
                                </td>
                                <td class="text-end pe-3 text-nowrap">
                                    @if($isCurrent)
                                        <span class="small text-muted">{{ __('admin.session_this_device') }}</span>
                                    @else
                                        <button type="button" class="btn btn-xs btn-soft-danger la-session-revoke-btn" data-id="{{ $session->id }}">
                                            {{ __('admin.session_revoke') }}
                                        </button>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="p-0 border-0">
                                    <div class="la-empty py-4">
                                        <div class="la-empty__icon"><i class="icon-laptop"></i></div>
                                        <div class="la-empty__title">{{ __('admin.sessions_empty') }}</div>
                                        <div class="la-empty__desc">{{ __('admin.sessions_empty_hint') }}</div>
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
    function initSessions() {
        var card = document.getElementById('la-sessions-card');
        if (!card || card.getAttribute('data-sessions-initialized') === '1') {
            return;
        }
        card.setAttribute('data-sessions-initialized', '1');

        var tbody = document.getElementById('la-sessions-tbody');
        if (!tbody) {
            return;
        }

        var destroyTpl = card.getAttribute('data-destroy-url');
        var destroyOthersUrl = card.getAttribute('data-destroy-others-url');
        var csrf = card.getAttribute('data-csrf') || (window.LA && LA.token) || (document.querySelector('meta[name="csrf-token"]') || {}).content || '';
        var confirmOne = card.getAttribute('data-confirm-one') || 'Revoke this session?';
        var confirmOthers = card.getAttribute('data-confirm-others') || 'Sign out of all other sessions?';
        var revokeText = card.getAttribute('data-revoke-text') || 'Revoke';
        var cancelText = card.getAttribute('data-cancel-text') || 'Cancel';
        var revokedText = card.getAttribute('data-revoked-text') || 'Session revoked.';
        var revokedOthersText = card.getAttribute('data-revoked-others-text') || 'All other sessions revoked.';
        var errorText = card.getAttribute('data-error-text') || 'Error';

        var countBadge = document.getElementById('la-sessions-count');
        var tabCountBadge = document.getElementById('la-tab-sessions-count');
        var heroCountBadge = document.getElementById('la-hero-sessions-count');
        var revokeOthersBtn = document.getElementById('la-sessions-revoke-others-btn');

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

        function updateCounts() {
            var rows = tbody.querySelectorAll('tr[data-session-id]');
            var count = rows.length;
            if (countBadge) countBadge.textContent = String(count);
            if (tabCountBadge) tabCountBadge.textContent = String(count);
            if (heroCountBadge) heroCountBadge.textContent = String(count);
            if (revokeOthersBtn) revokeOthersBtn.classList.toggle('d-none', count <= 1);
        }

        tbody.addEventListener('click', function (e) {
            var btn = e.target.closest('.la-session-revoke-btn');
            if (!btn) return;

            var id = btn.getAttribute('data-id');
            var row = btn.closest('tr[data-session-id]');

            confirmDialog(confirmOne, function () {
                btn.disabled = true;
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
                            notifySuccess(data.message || revokedText);
                        });
                    })
                    .catch(function (err) {
                        btn.disabled = false;
                        notifyError((err && err.message) || errorText);
                    });
            });
        });

        if (revokeOthersBtn) {
            revokeOthersBtn.addEventListener('click', function () {
                confirmDialog(confirmOthers, function () {
                    revokeOthersBtn.disabled = true;
                    fetch(destroyOthersUrl, {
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
                                tbody.querySelectorAll('tr[data-session-id][data-is-current="0"]').forEach(function (row) {
                                    if (row.parentNode) row.parentNode.removeChild(row);
                                });
                                updateCounts();
                                notifySuccess(data.message || revokedOthersText);
                            });
                        })
                        .catch(function (err) {
                            notifyError((err && err.message) || errorText);
                        })
                        .then(function () {
                            revokeOthersBtn.disabled = false;
                        });
                });
            });
        }
    }

    initSessions();

    if (!window.__laSessionsPjaxBound) {
        window.__laSessionsPjaxBound = true;
        document.addEventListener('pjax:end', initSessions);
        document.addEventListener('pjax:complete', initSessions);
    }
})();
</script>
