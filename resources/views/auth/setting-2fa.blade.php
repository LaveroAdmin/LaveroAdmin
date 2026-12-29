@php
    $user = Admin::user();
    $enabled = method_exists($user, 'hasTwoFactorEnabled') && $user->hasTwoFactorEnabled();
    $existingCodesCount = ($enabled && is_array($user->two_factor_recovery_codes))
        ? count($user->two_factor_recovery_codes)
        : 0;
@endphp

<div class="card mb-0" id="la-2fa-card" data-2fa-initialized="0"
     data-setup-url="{{ admin_url('auth/2fa/setup') }}"
     data-confirm-url="{{ admin_url('auth/2fa/confirm') }}"
     data-disable-url="{{ admin_url('auth/2fa/disable') }}"
     data-regen-url="{{ route('admin.2fa.recovery-codes') }}"
     data-csrf="{{ csrf_token() }}"
     data-username="{{ $user->username }}"
     data-copied-text="{{ __('admin.codes_copied') }}"
     data-title-2fa="{{ __('admin.two_factor_auth') }}"
     data-error-text="{{ __('admin.error') }}"
     data-invalid-code="{{ __('admin.invalid_code') }}"
     data-password-label="{{ __('admin.password') }}"
     data-cancel-text="{{ __('admin.cancel') }}"
     data-disable-text="{{ __('admin.disable_2fa') }}"
     data-regen-title="{{ __('admin.setting_2fa_regenerate_codes') }}"
     data-regen-text="{{ __('admin.setting_2fa_regenerate_confirm') }}">
    <div class="card-header">
        <h5 class="card-title mb-0 d-flex align-items-center gap-2">
            <i class="icon-shield-alt text-muted"></i>
            <span>{{ __('admin.two_factor_auth') }}</span>
            <span class="la-badge {{ $enabled ? 'la-badge--success' : 'la-badge--neutral' }}">
                <span class="la-dot {{ $enabled ? 'la-dot--success' : '' }}"></span>
                {{ $enabled ? __('admin.two_factor_enabled') : __('admin.two_factor_disabled') }}
            </span>
        </h5>
        <div class="small text-muted mt-1">{{ __('admin.setting_2fa_desc') }}</div>
    </div>

    <div class="card-body">
        <div class="d-flex align-items-center justify-content-between flex-wrap gap-3">
            <div class="small text-muted">
                @if($enabled && !empty($user->two_factor_confirmed_at))
                    <span class="la-tabular">{{ $user->two_factor_confirmed_at->format('d.m.Y H:i') }}</span> ·
                @endif
                {{ __('admin.scan_qr_code') }}
            </div>

            <div class="d-flex flex-wrap gap-2">
                @if(!$enabled)
                    <button type="button" class="btn btn-sm btn-primary" id="btn-start-2fa">
                        <i class="icon-key me-1"></i>{{ __('admin.enable_2fa') }}
                    </button>
                @else
                    <button type="button" class="btn btn-sm btn-outline-secondary" id="btn-regen-2fa-codes">
                        <i class="icon-sync-alt me-1"></i>{{ __('admin.setting_2fa_regenerate_codes') }}
                    </button>
                    <button type="button" class="btn btn-sm btn-soft-danger" id="btn-disable-2fa">
                        <i class="icon-times me-1"></i>{{ __('admin.disable_2fa') }}
                    </button>
                @endif
            </div>
        </div>

        @if($enabled && $existingCodesCount > 0)
            <div class="mt-3 pt-3 border-top">
                <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-2">
                    <div class="d-flex align-items-center gap-2">
                        <span class="fw-semibold small">{{ __('admin.recovery_codes') }}</span>
                        <span class="la-badge la-badge--neutral la-tabular" id="la-2fa-codes-count">{{ $existingCodesCount }}</span>
                    </div>
                    <span class="text-muted small">{{ __('admin.recovery_codes_hint') }}</span>
                </div>

                <div id="la-2fa-regen-container" class="d-none mt-3">
                    <div class="d-flex flex-wrap align-items-center justify-content-end gap-2 mb-2">
                        <button type="button" class="btn btn-xs btn-outline-secondary" id="btn-copy-regen-codes">
                            <i class="icon-copy me-1"></i><span id="label-copy-regen-codes">{{ __('admin.copy_codes') }}</span>
                        </button>
                        <button type="button" class="btn btn-xs btn-outline-secondary" id="btn-download-regen-codes">
                            <i class="icon-download me-1"></i>{{ __('admin.download_codes') }}
                        </button>
                    </div>
                    <div id="container-regen-codes" class="la-recovery-grid"></div>
                </div>
            </div>
        @endif

        <div id="container-2fa-setup" class="d-none mt-4 pt-3 border-top">
            <div class="row g-4 align-items-center">
                <div class="col-md-4 text-center">
                    <div class="la-qr-frame">
                        <img id="img-2fa-qr" src="" alt="2FA QR Code" width="176" height="176">
                    </div>
                    <div class="mt-2 d-inline-flex align-items-center gap-2 flex-wrap justify-content-center">
                        <code class="la-code text-break" id="text-2fa-secret"></code>
                        <button type="button" class="btn btn-xs btn-outline-secondary" id="btn-copy-2fa-secret" title="{{ __('admin.setting_2fa_copy_secret') }}">
                            <i class="icon-copy"></i>
                        </button>
                    </div>
                </div>

                <div class="col-md-8">
                    <h6 class="fw-bold mb-1">{{ __('admin.scan_qr_code') }}</h6>
                    <p class="text-muted small mb-3">{{ __('admin.recovery_codes_hint') }}</p>

                    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-2">
                        <span class="fw-semibold small text-muted">{{ __('admin.recovery_codes') }}</span>
                        <div class="d-flex gap-2">
                            <button type="button" class="btn btn-xs btn-outline-secondary" id="btn-copy-codes">
                                <i class="icon-copy me-1"></i><span id="label-copy-codes">{{ __('admin.copy_codes') }}</span>
                            </button>
                            <button type="button" class="btn btn-xs btn-outline-secondary" id="btn-download-codes">
                                <i class="icon-download me-1"></i>{{ __('admin.download_codes') }}
                            </button>
                        </div>
                    </div>

                    <div id="container-recovery-codes" class="la-recovery-grid mb-3"></div>

                    <div class="input-group" style="max-width: 300px;">
                        <input type="text" id="input-2fa-verify-code" class="form-control text-center font-monospace la-tabular"
                               placeholder="000000" maxlength="6" autocomplete="one-time-code" inputmode="numeric">
                        <button type="button" class="btn btn-primary" id="btn-confirm-2fa">
                            <i class="icon-check me-1"></i>{{ __('admin.submit') }}
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script data-exec-on-popstate>
(function () {
    function initTwoFactor() {
        var card = document.getElementById('la-2fa-card');
        if (!card || card.getAttribute('data-2fa-initialized') === '1') {
            return;
        }
        card.setAttribute('data-2fa-initialized', '1');

        var setupUrl = card.getAttribute('data-setup-url');
        var confirmUrl = card.getAttribute('data-confirm-url');
        var disableUrl = card.getAttribute('data-disable-url');
        var regenUrl = card.getAttribute('data-regen-url');
        var csrf = card.getAttribute('data-csrf');
        var currentUsername = card.getAttribute('data-username');
        var copiedText = card.getAttribute('data-copied-text');
        var title2fa = card.getAttribute('data-title-2fa');
        var errorText = card.getAttribute('data-error-text');
        var invalidCodeText = card.getAttribute('data-invalid-code');
        var passwordLabel = card.getAttribute('data-password-label');
        var cancelText = card.getAttribute('data-cancel-text');
        var disableText = card.getAttribute('data-disable-text');
        var regenTitle = card.getAttribute('data-regen-title');
        var regenText = card.getAttribute('data-regen-text');

        var btnStart = document.getElementById('btn-start-2fa');
        var btnDisable = document.getElementById('btn-disable-2fa');
        var btnRegen = document.getElementById('btn-regen-2fa-codes');
        var setupContainer = document.getElementById('container-2fa-setup');
        var imgQr = document.getElementById('img-2fa-qr');
        var textSecret = document.getElementById('text-2fa-secret');
        var btnCopySecret = document.getElementById('btn-copy-2fa-secret');
        var recoveryContainer = document.getElementById('container-recovery-codes');
        var inputCode = document.getElementById('input-2fa-verify-code');
        var btnConfirm = document.getElementById('btn-confirm-2fa');
        var btnCopyCodes = document.getElementById('btn-copy-codes');
        var btnDownloadCodes = document.getElementById('btn-download-codes');
        var labelCopyCodes = document.getElementById('label-copy-codes');

        var regenContainer = document.getElementById('la-2fa-regen-container');
        var regenGrid = document.getElementById('container-regen-codes');
        var btnCopyRegen = document.getElementById('btn-copy-regen-codes');
        var btnDownloadRegen = document.getElementById('btn-download-regen-codes');
        var labelCopyRegen = document.getElementById('label-copy-regen-codes');
        var countBadge = document.getElementById('la-2fa-codes-count');

        var currentRecoveryCodes = [];
        var regenRecoveryCodes = [];

        function copyText(text, labelEl) {
            if (!text) return;
            var done = function () {
                if (labelEl) {
                    var orig = labelEl.textContent;
                    labelEl.textContent = copiedText;
                    setTimeout(function () { labelEl.textContent = orig; }, 1800);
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

        function renderCodes(container, codes) {
            container.innerHTML = '';
            codes.forEach(function (code) {
                var div = document.createElement('div');
                div.className = 'la-recovery-code';
                div.textContent = code;
                container.appendChild(div);
            });
        }

        function downloadCodes(codes) {
            if (!codes || !codes.length) return;
            var content = '# LaveroAdmin 2FA Recovery Codes\n# User: ' + currentUsername + '\n# Date: ' + new Date().toLocaleString() + '\n\n' + codes.join('\n') + '\n';
            var blob = new Blob([content], { type: 'text/plain;charset=utf-8' });
            var url = URL.createObjectURL(blob);
            var a = document.createElement('a');
            a.href = url;
            a.download = '2fa-recovery-codes-' + currentUsername + '.txt';
            document.body.appendChild(a);
            a.click();
            document.body.removeChild(a);
            URL.revokeObjectURL(url);
        }

        if (btnCopySecret && textSecret) {
            btnCopySecret.addEventListener('click', function () {
                copyText(textSecret.textContent || '', null);
            });
        }
        if (btnCopyCodes) {
            btnCopyCodes.addEventListener('click', function () {
                copyText(currentRecoveryCodes.join('\n'), labelCopyCodes);
            });
        }
        if (btnDownloadCodes) {
            btnDownloadCodes.addEventListener('click', function () {
                downloadCodes(currentRecoveryCodes);
            });
        }
        if (btnCopyRegen) {
            btnCopyRegen.addEventListener('click', function () {
                copyText(regenRecoveryCodes.join('\n'), labelCopyRegen);
            });
        }
        if (btnDownloadRegen) {
            btnDownloadRegen.addEventListener('click', function () {
                downloadCodes(regenRecoveryCodes);
            });
        }

        if (btnStart) {
            btnStart.addEventListener('click', function () {
                btnStart.disabled = true;
                fetch(setupUrl, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf }
                })
                .then(function (res) { return res.json(); })
                .then(function (data) {
                    btnStart.disabled = false;
                    if (data.status) {
                        currentRecoveryCodes = data.recovery_codes || [];
                        imgQr.src = data.qr_url;
                        textSecret.textContent = data.secret;
                        renderCodes(recoveryContainer, currentRecoveryCodes);
                        setupContainer.classList.remove('d-none');
                        if (inputCode) inputCode.focus();
                    } else if (window.Swal) {
                        Swal.fire({ icon: 'error', title: errorText, text: data.message || errorText, confirmButtonColor: '#0f172a' });
                    }
                })
                .catch(function () { btnStart.disabled = false; });
            });
        }

        function submitConfirm() {
            var code = (inputCode.value || '').trim();
            if (code.length !== 6) {
                inputCode.classList.add('is-invalid');
                return;
            }
            inputCode.classList.remove('is-invalid');
            btnConfirm.disabled = true;

            fetch(confirmUrl, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
                body: JSON.stringify({ code: code })
            })
            .then(function (res) { return res.json(); })
            .then(function (data) {
                btnConfirm.disabled = false;
                if (data.status) {
                    if (window.Swal) {
                        Swal.fire({ icon: 'success', title: title2fa, text: data.message, timer: 1400, showConfirmButton: false })
                            .then(function () { window.location.reload(); });
                    } else {
                        window.location.reload();
                    }
                } else if (window.Swal) {
                    Swal.fire({ icon: 'error', title: errorText, text: data.message || invalidCodeText, confirmButtonColor: '#0f172a' });
                }
            })
            .catch(function () { btnConfirm.disabled = false; });
        }

        if (btnConfirm) {
            btnConfirm.addEventListener('click', submitConfirm);
        }
        if (inputCode) {
            inputCode.addEventListener('keydown', function (e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    submitConfirm();
                }
            });
        }

        if (btnDisable) {
            btnDisable.addEventListener('click', function () {
                if (!window.Swal) return;
                Swal.fire({
                    title: disableText + '?',
                    input: 'password',
                    inputLabel: passwordLabel,
                    inputPlaceholder: passwordLabel,
                    inputAttributes: { autocapitalize: 'off', autocomplete: 'current-password' },
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#dc2626',
                    cancelButtonColor: '#64748b',
                    confirmButtonText: disableText,
                    cancelButtonText: cancelText,
                    preConfirm: function (password) {
                        if (!password) {
                            Swal.showValidationMessage(passwordLabel);
                            return false;
                        }
                        return password;
                    }
                }).then(function (result) {
                    if (!result.isConfirmed || !result.value) return;
                    btnDisable.disabled = true;
                    fetch(disableUrl, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
                        body: JSON.stringify({ password: result.value })
                    })
                    .then(function (res) { return res.json(); })
                    .then(function (data) {
                        btnDisable.disabled = false;
                        if (data.status) {
                            Swal.fire({ icon: 'success', title: title2fa, text: data.message, timer: 1400, showConfirmButton: false })
                                .then(function () { window.location.reload(); });
                        } else {
                            Swal.fire({ icon: 'error', title: errorText, text: data.message || errorText, confirmButtonColor: '#0f172a' });
                        }
                    })
                    .catch(function () { btnDisable.disabled = false; });
                });
            });
        }

        if (btnRegen) {
            btnRegen.addEventListener('click', function () {
                if (!window.Swal) return;
                Swal.fire({
                    title: regenTitle,
                    text: regenText,
                    input: 'password',
                    inputLabel: passwordLabel,
                    inputPlaceholder: passwordLabel,
                    inputAttributes: { autocapitalize: 'off', autocomplete: 'current-password' },
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonColor: '#0f172a',
                    cancelButtonColor: '#64748b',
                    confirmButtonText: regenTitle,
                    cancelButtonText: cancelText,
                    preConfirm: function (password) {
                        if (!password) {
                            Swal.showValidationMessage(passwordLabel);
                            return false;
                        }
                        return password;
                    }
                }).then(function (result) {
                    if (!result.isConfirmed || !result.value) return;
                    btnRegen.disabled = true;
                    fetch(regenUrl, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
                        body: JSON.stringify({ password: result.value })
                    })
                    .then(function (res) { return res.json(); })
                    .then(function (data) {
                        btnRegen.disabled = false;
                        if (data.status && Array.isArray(data.recovery_codes)) {
                            regenRecoveryCodes = data.recovery_codes;
                            renderCodes(regenGrid, regenRecoveryCodes);
                            if (regenContainer) regenContainer.classList.remove('d-none');
                            if (countBadge) countBadge.textContent = String(regenRecoveryCodes.length);
                            if (window.admin && admin.toastr && data.message) admin.toastr.success(data.message);
                        } else {
                            Swal.fire({ icon: 'error', title: errorText, text: data.message || errorText, confirmButtonColor: '#0f172a' });
                        }
                    })
                    .catch(function () { btnRegen.disabled = false; });
                });
            });
        }
    }

    initTwoFactor();
    if (!window.__laTwoFactorPjaxBound) {
        window.__laTwoFactorPjaxBound = true;
        document.addEventListener('pjax:end', initTwoFactor);
    }
})();
</script>
