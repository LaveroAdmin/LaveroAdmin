@php
    $activeTab = $activeTab ?? 'profile';
    $hasCustomAvatar = $hasCustomAvatar ?? false;
    $roles = $roles ?? collect();
    $permissions = $permissions ?? collect();
    $tokens = $tokens ?? collect();
    $apiTokensTableExists = $apiTokensTableExists ?? false;
    $passkeysEnabled = $passkeysEnabled ?? false;
    $passkeysTableExists = $passkeysTableExists ?? false;
    $passkeys = $passkeys ?? collect();
    $sessionsEnabled = $sessionsEnabled ?? false;
    $sessionsTableExists = $sessionsTableExists ?? false;
    $sessions = $sessions ?? collect();
    $currentSessionId = $currentSessionId ?? '';
    $operationLogEnabled = $operationLogEnabled ?? false;
    $operationLogExists = $operationLogExists ?? false;
    $recentLogs = $recentLogs ?? collect();
    $twoFactorEnabled = method_exists($user, 'hasTwoFactorEnabled') && $user->hasTwoFactorEnabled();
    $passwordErrors = ($errors && method_exists($errors, 'getBag')) ? $errors->getBag('password') : null;
    $defaultAvatarUrl = admin_asset(config('admin.default_avatar') ?: '/vendor/lavero-admin/lavero-admin/gfx/user.svg');
@endphp

<div class="la-stack" id="la-account-settings" data-setting-initialized="0"
     data-default-avatar="{{ $defaultAvatarUrl }}"
     data-username-copied="{{ __('admin.setting_username_copied') }}"
     data-pwd-weak="{{ __('admin.setting_password_weak') }}"
     data-pwd-fair="{{ __('admin.setting_password_fair') }}"
     data-pwd-good="{{ __('admin.setting_password_good') }}"
     data-pwd-strong="{{ __('admin.setting_password_strong') }}"
     data-pwd-match="{{ __('admin.setting_password_match') }}"
     data-pwd-mismatch="{{ __('admin.setting_password_mismatch') }}">

    <!-- Profile Hero Card -->
    <div class="card mb-0">
        <div class="la-profile-hero">
            <div class="la-profile-hero__main">
                <div class="la-profile-hero__avatar">
                    <img src="{{ $user->avatar }}" alt="{{ $user->name }}" id="la-hero-avatar-img">
                </div>
                <div class="min-w-0">
                    <div class="la-profile-hero__name text-truncate">{{ $user->name }}</div>
                    <div class="la-profile-hero__meta">
                        <code class="la-code">&#64;{{ $user->username }}</code>
                        @foreach($roles as $role)
                            <span class="la-badge la-badge--primary-soft">{{ $role->name }}</span>
                        @endforeach
                        @if(!empty($user->created_at))
                            <span class="la-tabular">
                                {{ __('admin.setting_member_since') }}: {{ $user->created_at->format('d.m.Y') }}
                            </span>
                        @endif
                    </div>
                </div>
            </div>

            <div class="la-profile-hero__pills">
                @if($passkeysEnabled)
                    <button type="button" class="la-pill la-profile-hero__pill-btn" data-goto-tab="security">
                        <i class="icon-fingerprint"></i>
                        <span>{{ __('admin.passkeys') }}:</span>
                        <span class="la-tabular fw-bold" id="la-hero-passkeys-count">{{ $passkeys->count() }}</span>
                    </button>
                @endif
                <button type="button" class="la-pill la-profile-hero__pill-btn" data-goto-tab="security">
                    <span class="la-dot {{ $twoFactorEnabled ? 'la-dot--success' : '' }}"></span>
                    <span>{{ $twoFactorEnabled ? __('admin.two_factor_enabled') : __('admin.two_factor_disabled') }}</span>
                </button>
                @if($sessionsEnabled)
                    <button type="button" class="la-pill la-profile-hero__pill-btn" data-goto-tab="sessions">
                        <i class="icon-laptop"></i>
                        <span>{{ __('admin.sessions_title') }}:</span>
                        <span class="la-tabular fw-bold" id="la-hero-sessions-count">{{ $sessions->count() }}</span>
                    </button>
                @endif
                <button type="button" class="la-pill la-profile-hero__pill-btn" data-goto-tab="tokens">
                    <i class="icon-key"></i>
                    <span>{{ __('admin.api_tokens') }}:</span>
                    <span class="la-tabular fw-bold" id="la-hero-tokens-count">{{ $tokens->count() }}</span>
                </button>
            </div>
        </div>
    </div>

    <!-- Section Subnav Tabs -->
    <nav class="la-subnav mb-0" role="tablist" aria-label="{{ __('admin.user_setting') }}">
        <button type="button" role="tab"
                class="la-subnav__item {{ $activeTab === 'profile' ? 'is-active' : '' }}"
                data-setting-tab="profile" aria-selected="{{ $activeTab === 'profile' ? 'true' : 'false' }}">
            <i class="icon-user"></i>
            <span>{{ __('admin.setting_tab_profile') }}</span>
        </button>
        <button type="button" role="tab"
                class="la-subnav__item {{ $activeTab === 'security' ? 'is-active' : '' }}"
                data-setting-tab="security" aria-selected="{{ $activeTab === 'security' ? 'true' : 'false' }}">
            <i class="icon-shield-alt"></i>
            <span>{{ __('admin.setting_tab_security') }}</span>
        </button>
        @if($sessionsEnabled)
            <button type="button" role="tab"
                    class="la-subnav__item {{ $activeTab === 'sessions' ? 'is-active' : '' }}"
                    data-setting-tab="sessions" aria-selected="{{ $activeTab === 'sessions' ? 'true' : 'false' }}">
                <i class="icon-laptop"></i>
                <span>{{ __('admin.setting_tab_sessions') }}</span>
                <span class="la-badge la-badge--neutral la-tabular" style="padding:1px 6px;font-size:0.7rem;" id="la-tab-sessions-count">{{ $sessions->count() }}</span>
            </button>
        @endif
        <button type="button" role="tab"
                class="la-subnav__item {{ $activeTab === 'tokens' ? 'is-active' : '' }}"
                data-setting-tab="tokens" aria-selected="{{ $activeTab === 'tokens' ? 'true' : 'false' }}">
            <i class="icon-key"></i>
            <span>{{ __('admin.setting_tab_tokens') }}</span>
            <span class="la-badge la-badge--neutral la-tabular" style="padding:1px 6px;font-size:0.7rem;" id="la-tab-tokens-count">{{ $tokens->count() }}</span>
        </button>
        @if($operationLogEnabled)
            <button type="button" role="tab"
                    class="la-subnav__item {{ $activeTab === 'activity' ? 'is-active' : '' }}"
                    data-setting-tab="activity" aria-selected="{{ $activeTab === 'activity' ? 'true' : 'false' }}">
                <i class="icon-history"></i>
                <span>{{ __('admin.setting_tab_activity') }}</span>
            </button>
        @endif
    </nav>

    <!-- Tab Panel: Profile -->
    <div id="la-setting-panel-profile" class="{{ $activeTab === 'profile' ? '' : 'd-none' }}" data-setting-panel="profile">
        <div class="row g-3">
            <div class="col-12 col-lg-8">
                <form method="POST" action="{{ admin_url('auth/setting') }}" enctype="multipart/form-data" class="card mb-0 no-ajax">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="_section" value="profile">
                    <input type="hidden" name="remove_avatar" id="la-remove-avatar-input" value="0">

                    <div class="card-header">
                        <h5 class="card-title mb-0">{{ __('admin.setting_profile_title') }}</h5>
                        <div class="small text-muted mt-1">{{ __('admin.setting_profile_desc') }}</div>
                    </div>

                    <div class="card-body la-stack">
                        <!-- Avatar Picker -->
                        <div>
                            <label class="form-label small fw-semibold mb-2">{{ __('admin.avatar') }}</label>
                            <div class="la-avatar-picker">
                                <div class="la-avatar-picker__preview">
                                    <img src="{{ $user->avatar }}" alt="{{ $user->name }}" id="la-avatar-preview-img">
                                </div>
                                <div class="d-flex flex-column gap-2">
                                    <div class="d-flex flex-wrap align-items-center gap-2">
                                        <label class="btn btn-sm btn-outline-secondary mb-0" for="la-avatar-file-input" style="cursor: pointer;">
                                            <i class="icon-upload me-1"></i>{{ __('admin.setting_avatar_change') }}
                                        </label>
                                        <input type="file" name="avatar" id="la-avatar-file-input" class="d-none" accept="image/jpeg,image/png,image/webp,image/gif">
                                        <button type="button" class="btn btn-sm btn-soft-danger {{ $hasCustomAvatar ? '' : 'd-none' }}" id="la-avatar-remove-btn">
                                            <i class="icon-trash me-1"></i>{{ __('admin.setting_avatar_remove') }}
                                        </button>
                                    </div>
                                    <div class="small text-muted">{{ __('admin.setting_avatar_hint') }}</div>
                                    @error('avatar')
                                        <div class="small text-danger">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <!-- Name -->
                        <div>
                            <label for="la-profile-name" class="form-label small fw-semibold mb-1">{{ __('admin.name') }}</label>
                            <input type="text" class="form-control @error('name') is-invalid @enderror"
                                   id="la-profile-name" name="name" value="{{ old('name', $user->name) }}" maxlength="255" required>
                            @error('name')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- Username (read-only) -->
                        <div>
                            <label for="la-profile-username" class="form-label small fw-semibold mb-1">{{ __('admin.username') }}</label>
                            <div class="input-group">
                                <input type="text" class="form-control font-monospace" id="la-profile-username" value="{{ $user->username }}" readonly>
                                <button type="button" class="btn btn-outline-secondary" id="la-copy-username-btn" title="{{ __('admin.setting_username_copied') }}">
                                    <i class="icon-copy"></i>
                                </button>
                            </div>
                            <div class="small text-muted mt-1">{{ __('admin.setting_username_hint') }}</div>
                        </div>
                    </div>

                    <div class="card-footer d-flex flex-wrap align-items-center justify-content-between gap-2">
                        <button type="reset" class="btn btn-sm btn-secondary">{{ __('admin.reset') }}</button>
                        <button type="submit" class="btn btn-sm btn-primary px-3">
                            <i class="icon-save me-1"></i>{{ __('admin.setting_save_profile') }}
                        </button>
                    </div>
                </form>
            </div>

            <div class="col-12 col-lg-4">
                <div class="card mb-0 h-100">
                    <div class="card-header">
                        <h5 class="card-title mb-0">{{ __('admin.setting_access_title') }}</h5>
                    </div>
                    <div class="card-body la-stack">
                        <div class="la-meta-list">
                            <div class="la-meta-row">
                                <span class="la-meta-row__label">{{ __('admin.setting_account_id') }}</span>
                                <span class="la-meta-row__value la-tabular">#{{ $user->getAuthIdentifier() }}</span>
                            </div>
                            <div class="la-meta-row">
                                <span class="la-meta-row__label">{{ __('admin.setting_member_since') }}</span>
                                <span class="la-meta-row__value la-tabular">{{ $user->created_at ? $user->created_at->format('Y-m-d H:i') : '—' }}</span>
                            </div>
                            <div class="la-meta-row">
                                <span class="la-meta-row__label">{{ __('admin.setting_last_updated') }}</span>
                                <span class="la-meta-row__value la-tabular">{{ $user->updated_at ? $user->updated_at->format('Y-m-d H:i') : '—' }}</span>
                            </div>
                        </div>

                        <div>
                            <div class="small fw-semibold text-muted mb-2">{{ __('admin.roles') }}</div>
                            <div class="d-flex flex-wrap gap-1">
                                @forelse($roles as $role)
                                    <span class="la-badge la-badge--primary-soft">{{ $role->name }}</span>
                                @empty
                                    <span class="small text-muted">{{ __('admin.none') }}</span>
                                @endforelse
                            </div>
                        </div>

                        <div>
                            <div class="small fw-semibold text-muted mb-2">
                                {{ __('admin.permissions') }}
                                <span class="la-badge la-badge--neutral la-tabular ms-1">{{ $permissions->count() }}</span>
                            </div>
                            <div class="d-flex flex-wrap gap-1">
                                @forelse($permissions->take(12) as $perm)
                                    <span class="la-badge la-badge--neutral">{{ $perm->name }}</span>
                                @empty
                                    <span class="small text-muted">{{ __('admin.none') }}</span>
                                @endforelse
                                @if($permissions->count() > 12)
                                    <span class="la-badge la-badge--neutral la-tabular">+{{ $permissions->count() - 12 }}</span>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Tab Panel: Security & 2FA -->
    <div id="la-setting-panel-security" class="{{ $activeTab === 'security' ? '' : 'd-none' }}" data-setting-panel="security">
        <div class="la-stack">
            <form method="POST" action="{{ route('admin.setting.password') }}" class="card mb-0 no-ajax">
                @csrf
                @method('PUT')

                <div class="card-header">
                    <h5 class="card-title mb-0 d-flex align-items-center gap-2">
                        <i class="icon-lock text-muted"></i>
                        <span>{{ __('admin.setting_password_title') }}</span>
                    </h5>
                    <div class="small text-muted mt-1">{{ __('admin.setting_password_desc') }}</div>
                </div>

                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-12 col-md-4">
                            <label for="la-current-password" class="form-label small fw-semibold mb-1">{{ __('admin.setting_current_password') }}</label>
                            <div class="input-group">
                                <input type="password"
                                       class="form-control {{ $passwordErrors && $passwordErrors->has('current_password') ? 'is-invalid' : '' }}"
                                       id="la-current-password" name="current_password" autocomplete="current-password" required>
                                <button type="button" class="btn btn-outline-secondary la-pwd-toggle" data-target="la-current-password" tabindex="-1">
                                    <i class="icon-eye"></i>
                                </button>
                            </div>
                            @if($passwordErrors && $passwordErrors->has('current_password'))
                                <div class="small text-danger mt-1">{{ $passwordErrors->first('current_password') }}</div>
                            @endif
                        </div>

                        <div class="col-12 col-md-4">
                            <label for="la-new-password" class="form-label small fw-semibold mb-1">{{ __('admin.setting_new_password') }}</label>
                            <div class="input-group">
                                <input type="password"
                                       class="form-control {{ $passwordErrors && $passwordErrors->has('password') ? 'is-invalid' : '' }}"
                                       id="la-new-password" name="password" autocomplete="new-password" minlength="6" required>
                                <button type="button" class="btn btn-outline-secondary la-pwd-toggle" data-target="la-new-password" tabindex="-1">
                                    <i class="icon-eye"></i>
                                </button>
                            </div>
                            <div class="la-password-meter d-none" id="la-password-meter" data-level="0">
                                <div class="la-password-meter__bars">
                                    <span class="la-password-meter__bar"></span>
                                    <span class="la-password-meter__bar"></span>
                                    <span class="la-password-meter__bar"></span>
                                    <span class="la-password-meter__bar"></span>
                                </div>
                                <span class="la-password-meter__label" id="la-password-meter-label"></span>
                            </div>
                            @if($passwordErrors && $passwordErrors->has('password'))
                                <div class="small text-danger mt-1">{{ $passwordErrors->first('password') }}</div>
                            @endif
                        </div>

                        <div class="col-12 col-md-4">
                            <label for="la-confirm-password" class="form-label small fw-semibold mb-1">{{ __('admin.password_confirmation') }}</label>
                            <div class="input-group">
                                <input type="password" class="form-control" id="la-confirm-password"
                                       name="password_confirmation" autocomplete="new-password" minlength="6" required>
                                <button type="button" class="btn btn-outline-secondary la-pwd-toggle" data-target="la-confirm-password" tabindex="-1">
                                    <i class="icon-eye"></i>
                                </button>
                            </div>
                            <div class="small mt-1 d-none" id="la-password-match-label"></div>
                        </div>
                    </div>
                </div>

                <div class="card-footer d-flex justify-content-end">
                    <button type="submit" class="btn btn-sm btn-primary px-3">
                        <i class="icon-save me-1"></i>{{ __('admin.setting_password_save') }}
                    </button>
                </div>
            </form>

            @if($passkeysEnabled)
                @include('admin::auth.setting-passkeys', [
                    'passkeys'    => $passkeys,
                    'tableExists' => $passkeysTableExists,
                ])
            @endif

            @include('admin::auth.setting-2fa')
        </div>
    </div>

    <!-- Tab Panel: Active Sessions -->
    @if($sessionsEnabled)
        <div id="la-setting-panel-sessions" class="{{ $activeTab === 'sessions' ? '' : 'd-none' }}" data-setting-panel="sessions">
            @include('admin::auth.setting-sessions', [
                'sessions'         => $sessions,
                'tableExists'      => $sessionsTableExists,
                'currentSessionId' => $currentSessionId,
            ])
        </div>
    @endif

    <!-- Tab Panel: API Tokens & MCP -->
    <div id="la-setting-panel-tokens" class="{{ $activeTab === 'tokens' ? '' : 'd-none' }}" data-setting-panel="tokens">
        @include('admin::auth.setting-tokens', [
            'tokens'      => $tokens,
            'tableExists' => $apiTokensTableExists,
        ])
    </div>

    <!-- Tab Panel: Recent Activity -->
    @if($operationLogEnabled)
        <div id="la-setting-panel-activity" class="{{ $activeTab === 'activity' ? '' : 'd-none' }}" data-setting-panel="activity">
            <div class="card mb-0">
                <div class="card-header">
                    <h5 class="card-title mb-0 d-flex align-items-center gap-2">
                        <i class="icon-history text-muted"></i>
                        <span>{{ __('admin.setting_activity_title') }}</span>
                    </h5>
                    <div class="small text-muted mt-1">{{ __('admin.setting_activity_desc') }}</div>
                </div>
                @if(!$operationLogExists)
                    <div class="card-body">
                        <div class="alert alert-warning mb-0 small">
                            <i class="icon-exclamation-triangle me-1"></i>{{ __('admin.setting_activity_disabled') }}
                        </div>
                    </div>
                @else
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th class="ps-3" style="width: 100px;">{{ __('admin.setting_activity_method') }}</th>
                                        <th>{{ __('admin.setting_activity_path') }}</th>
                                        <th class="text-nowrap">{{ __('admin.setting_activity_ip') }}</th>
                                        <th class="text-end pe-3 text-nowrap">{{ __('admin.setting_activity_time') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($recentLogs as $log)
                                        @php
                                            $method = strtoupper((string) $log->method);
                                            $badgeClass = 'la-badge--neutral';
                                            if ($method === 'GET') {
                                                $badgeClass = 'la-badge--success';
                                            } elseif ($method === 'POST') {
                                                $badgeClass = 'la-badge--primary-soft';
                                            } elseif ($method === 'PUT' || $method === 'PATCH') {
                                                $badgeClass = 'la-badge--info';
                                            } elseif ($method === 'DELETE') {
                                                $badgeClass = 'la-badge--danger';
                                            }
                                        @endphp
                                        <tr>
                                            <td class="ps-3"><span class="la-badge {{ $badgeClass }} font-monospace">{{ $method }}</span></td>
                                            <td><code class="la-code">{{ $log->path }}</code></td>
                                            <td class="small text-muted la-tabular text-nowrap">{{ $log->ip }}</td>
                                            <td class="text-end pe-3 small text-muted la-tabular text-nowrap">{{ $log->created_at ? $log->created_at->format('Y-m-d H:i:s') : '—' }}</td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="4" class="p-0 border-0">
                                                <div class="la-empty py-4">
                                                    <div class="la-empty__icon"><i class="icon-history"></i></div>
                                                    <div class="la-empty__title">{{ __('admin.setting_activity_empty') }}</div>
                                                    <div class="la-empty__desc">{{ __('admin.setting_activity_empty_hint') }}</div>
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
        </div>
    @endif
</div>

<script data-exec-on-popstate>
(function () {
    function initAccountSettings() {
        var root = document.getElementById('la-account-settings');
        if (!root || root.getAttribute('data-setting-initialized') === '1') {
            return;
        }
        root.setAttribute('data-setting-initialized', '1');

        function activateTab(tabName) {
            if (!tabName) return;
            var targetPanel = root.querySelector('[data-setting-panel="' + tabName + '"]');
            if (!targetPanel) return;

            root.querySelectorAll('[data-setting-tab]').forEach(function (btn) {
                var active = btn.getAttribute('data-setting-tab') === tabName;
                btn.classList.toggle('is-active', active);
                btn.setAttribute('aria-selected', active ? 'true' : 'false');
            });

            root.querySelectorAll('[data-setting-panel]').forEach(function (panel) {
                panel.classList.toggle('d-none', panel.getAttribute('data-setting-panel') !== tabName);
            });

            if (window.history && window.history.replaceState) {
                var url = new URL(window.location.href);
                url.searchParams.set('tab', tabName);
                window.history.replaceState({}, '', url.toString());
            }
        }

        root.querySelectorAll('[data-setting-tab]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                activateTab(btn.getAttribute('data-setting-tab'));
            });
        });

        root.querySelectorAll('[data-goto-tab]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                activateTab(btn.getAttribute('data-goto-tab'));
            });
        });

        // Copy username
        var copyUserBtn = document.getElementById('la-copy-username-btn');
        var usernameInput = document.getElementById('la-profile-username');
        if (copyUserBtn && usernameInput) {
            copyUserBtn.addEventListener('click', function () {
                var val = usernameInput.value || '';
                var msg = root.getAttribute('data-username-copied') || 'Copied!';
                var done = function () {
                    if (window.admin && admin.toastr) admin.toastr.success(msg);
                };
                if (navigator.clipboard && navigator.clipboard.writeText) {
                    navigator.clipboard.writeText(val).then(done).catch(done);
                } else {
                    done();
                }
            });
        }

        // Avatar live preview & remove
        var fileInput = document.getElementById('la-avatar-file-input');
        var previewImg = document.getElementById('la-avatar-preview-img');
        var removeBtn = document.getElementById('la-avatar-remove-btn');
        var removeInput = document.getElementById('la-remove-avatar-input');
        var defaultAvatar = root.getAttribute('data-default-avatar') || '';

        if (fileInput && previewImg) {
            fileInput.addEventListener('change', function () {
                if (!fileInput.files || !fileInput.files[0]) return;
                if (removeInput) removeInput.value = '0';
                var reader = new FileReader();
                reader.onload = function (ev) {
                    previewImg.src = ev.target.result;
                    if (removeBtn) removeBtn.classList.remove('d-none');
                };
                reader.readAsDataURL(fileInput.files[0]);
            });
        }

        if (removeBtn && previewImg && removeInput) {
            removeBtn.addEventListener('click', function () {
                removeInput.value = '1';
                if (fileInput) fileInput.value = '';
                if (defaultAvatar) previewImg.src = defaultAvatar;
                removeBtn.classList.add('d-none');
            });
        }

        // Password show/hide toggles
        root.querySelectorAll('.la-pwd-toggle').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var target = document.getElementById(btn.getAttribute('data-target'));
                if (!target) return;
                var show = target.type === 'password';
                target.type = show ? 'text' : 'password';
                var icon = btn.querySelector('i');
                if (icon) {
                    icon.className = show ? 'icon-eye-slash' : 'icon-eye';
                }
            });
        });

        // Password strength meter & match check
        var newPwd = document.getElementById('la-new-password');
        var confirmPwd = document.getElementById('la-confirm-password');
        var meter = document.getElementById('la-password-meter');
        var meterLabel = document.getElementById('la-password-meter-label');
        var matchLabel = document.getElementById('la-password-match-label');

        function calcStrength(value) {
            var score = 0;
            if (value.length >= 6) score++;
            if (value.length >= 10) score++;
            if (/[A-Z]/.test(value) && /[a-z]/.test(value)) score++;
            if (/\d/.test(value) || /[^A-Za-z0-9]/.test(value)) score++;
            return score;
        }

        function updateMatch() {
            if (!newPwd || !confirmPwd || !matchLabel) return;
            if (!confirmPwd.value) {
                matchLabel.classList.add('d-none');
                return;
            }
            matchLabel.classList.remove('d-none');
            var matched = newPwd.value === confirmPwd.value;
            matchLabel.textContent = root.getAttribute(matched ? 'data-pwd-match' : 'data-pwd-mismatch') || '';
            matchLabel.className = 'small mt-1 ' + (matched ? 'text-success' : 'text-danger');
        }

        if (newPwd && meter && meterLabel) {
            var labels = [
                '',
                root.getAttribute('data-pwd-weak') || 'Weak',
                root.getAttribute('data-pwd-fair') || 'Fair',
                root.getAttribute('data-pwd-good') || 'Good',
                root.getAttribute('data-pwd-strong') || 'Strong'
            ];
            newPwd.addEventListener('input', function () {
                var val = newPwd.value || '';
                if (!val) {
                    meter.classList.add('d-none');
                    updateMatch();
                    return;
                }
                var level = Math.max(1, calcStrength(val));
                meter.classList.remove('d-none');
                meter.setAttribute('data-level', String(level));
                meterLabel.textContent = labels[level];
                updateMatch();
            });
        }

        if (confirmPwd) {
            confirmPwd.addEventListener('input', updateMatch);
        }
    }

    initAccountSettings();
    if (!window.__laAccountSettingsPjaxBound) {
        window.__laAccountSettingsPjaxBound = true;
        document.addEventListener('pjax:end', initAccountSettings);
    }
})();
</script>
