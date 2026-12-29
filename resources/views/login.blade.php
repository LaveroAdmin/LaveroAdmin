<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
	<head>
		<meta charset="utf-8">
		<meta http-equiv="X-UA-Compatible" content="IE=edge">
		<title>{{ config('admin.title') }} | {{ __('admin.login') }}</title>
		<meta name="viewport" content="width=device-width, initial-scale=1">

		@if(!is_null($favicon = Admin::favicon()))
		<link rel="shortcut icon" href="{{ $favicon }}">
		@endif

		<link rel="stylesheet" href="{{ Admin::asset("lavero-admin/css/styles.css") }}">
		<script src="{{ Admin::asset("bootstrap5/bootstrap.bundle.min.js") }}"></script>
		<style>
			html, body {
				min-height: 100%;
				height: 100%;
			}
			.lavero-login-page {
				min-height: 100vh;
				display: flex;
				align-items: center;
				justify-content: center;
				padding: 1.5rem 1rem;
				background-color: #020617;
				background-image:
					radial-gradient(circle at 18% 18%, rgba(190, 242, 100, 0.12) 0%, transparent 45%),
					radial-gradient(circle at 82% 82%, rgba(30, 41, 59, 0.75) 0%, transparent 50%);
			}
			.lavero-login-page.has-bg-image {
				background-position: center;
				background-repeat: no-repeat;
				background-size: cover;
				position: relative;
			}
			.lavero-login-page.has-bg-image::before {
				content: '';
				position: fixed;
				inset: 0;
				background: rgba(2, 6, 23, 0.65);
				backdrop-filter: blur(4px);
			}
			.lavero-login-container {
				position: relative;
				z-index: 1;
				width: 100%;
				max-width: 420px;
			}
			.lavero-login-card {
				background: #ffffff;
				border: 1px solid rgba(255, 255, 255, 0.08);
				border-radius: 16px;
				overflow: hidden;
				box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.55);
			}
			.lavero-login-header {
				background: #0f172a;
				color: #ffffff;
				padding: 1.75rem 2rem;
				text-align: center;
				border-bottom: 3px solid #bef264;
			}
			.lavero-login-badge {
				width: 48px;
				height: 48px;
				border-radius: 12px;
				background: #bef264;
				color: #0f172a;
				display: inline-flex;
				align-items: center;
				justify-content: center;
				font-size: 1.25rem;
				font-weight: 700;
				margin-bottom: 0.75rem;
				box-shadow: 0 6px 16px rgba(190, 242, 100, 0.25);
			}
			.lavero-login-brand {
				display: block;
				font-size: 1.35rem;
				font-weight: 700;
				color: #ffffff;
				text-decoration: none;
				letter-spacing: -0.01em;
			}
			.lavero-login-brand:hover {
				color: #bef264;
			}
			.lavero-login-subtitle {
				color: #94a3b8;
				font-size: 0.85rem;
				margin-top: 0.25rem;
			}
			.lavero-login-body {
				padding: 2rem;
			}
			.lavero-login-body .form-label {
				font-size: 0.85rem;
				font-weight: 600;
				color: #334155;
				margin-bottom: 0.4rem;
			}
			.lavero-login-body .input-group-text {
				background-color: #f8fafc;
				border-color: #cbd5e1;
				color: #64748b;
			}
			.lavero-login-body .form-control {
				border-color: #cbd5e1;
				padding-top: 0.6rem;
				padding-bottom: 0.6rem;
				font-size: 0.9375rem;
			}
			.lavero-login-body .form-control:focus {
				border-color: #84cc16;
				box-shadow: 0 0 0 0.2rem rgba(190, 242, 100, 0.3);
			}
			.lavero-login-submit {
				width: 100%;
				padding: 0.65rem 1.25rem;
				font-size: 0.95rem;
				font-weight: 600;
				border-radius: 10px;
				transition: transform 0.12s ease, box-shadow 0.15s ease;
			}
			.lavero-login-submit:hover {
				transform: translateY(-1px);
				box-shadow: 0 6px 18px rgba(132, 204, 22, 0.3);
			}
			.lavero-toggle-password {
				border-color: #cbd5e1;
				background: #f8fafc;
				color: #64748b;
			}
			.lavero-toggle-password:hover {
				background: #f1f5f9;
				color: #0f172a;
			}
			.lavero-login-divider {
				display: flex;
				align-items: center;
				gap: 0.75rem;
				margin: 1rem 0;
				color: #94a3b8;
				font-size: 0.75rem;
				text-transform: uppercase;
				letter-spacing: 0.04em;
			}
			.lavero-login-divider::before,
			.lavero-login-divider::after {
				content: '';
				flex: 1;
				height: 1px;
				background: #e2e8f0;
			}
			.lavero-passkey-btn {
				width: 100%;
				padding: 0.62rem 1.25rem;
				font-size: 0.92rem;
				font-weight: 600;
				border-radius: 10px;
				border: 1px solid #cbd5e1;
				background: #f8fafc;
				color: #0f172a;
				display: inline-flex;
				align-items: center;
				justify-content: center;
				gap: 0.5rem;
				transition: background-color 0.14s ease, border-color 0.14s ease, color 0.14s ease;
			}
			.lavero-passkey-btn:hover:not(:disabled) {
				background: #f1f5f9;
				border-color: #94a3b8;
				color: #0f172a;
			}
			.lavero-passkey-btn:disabled {
				opacity: 0.7;
				cursor: not-allowed;
			}
			@media (max-width: 575.98px) {
				.lavero-login-header {
					padding: 1.4rem 1.25rem;
				}
				.lavero-login-body {
					padding: 1.5rem 1.25rem;
				}
			}
		</style>
	</head>
	<body class="lavero-login-page @if(config('admin.login_background_image')) has-bg-image @endif" @if(config('admin.login_background_image'))style="background-image: url({{ config('admin.login_background_image') }});"@endif>
		<div class="lavero-login-container">
			<div class="lavero-login-card">
				<div class="lavero-login-header">
					<div class="lavero-login-badge">
						<i class="icon-shield-alt"></i>
					</div>
					<a class="lavero-login-brand" href="{{ admin_url('/') }}">{{ config('admin.name') }}</a>
					<div class="lavero-login-subtitle">{{ config('admin.title') }}</div>
				</div>

				<div class="lavero-login-body">
					@if($errors->has('attempts'))
						<div class="alert alert-danger m-0 text-center small">{{ $errors->first('attempts') }}</div>
					@else
						<form action="{{ admin_url('auth/login') }}" method="post">
							<input type="hidden" name="_token" value="{{ csrf_token() }}">

							<div class="mb-3">
								@if($errors->has('username'))
									<div class="alert alert-danger py-2 px-3 small mb-2">{{ $errors->first('username') }}</div>
								@endif

								<label for="username" class="form-label">{{ __('admin.username') }}</label>
								<div class="input-group">
									<span class="input-group-text"><i class="icon-user"></i></span>
									<input type="text" class="form-control" placeholder="{{ __('admin.username') }}" name="username" id="username" value="{{ old('username') }}" autocomplete="username" autofocus required>
								</div>
							</div>

							<div class="mb-3">
								<label for="password" class="form-label">{{ __('admin.password') }}</label>
								<div class="input-group">
									<span class="input-group-text"><i class="icon-lock"></i></span>
									<input type="password" class="form-control" placeholder="{{ __('admin.password') }}" name="password" id="password" autocomplete="current-password" required>
									<button type="button" class="btn lavero-toggle-password" id="toggle-login-password" aria-label="Toggle password visibility">
										<i class="icon-eye"></i>
									</button>
								</div>

								@if($errors->has('password'))
									<div class="alert alert-danger py-2 px-3 small mt-2 mb-0">{{ $errors->first('password') }}</div>
								@endif
							</div>

							@if(config('admin.auth.remember'))
							<div class="mb-4 form-check">
								<input type="checkbox" class="form-check-input" name="remember" id="remember" value="1" {{ old('remember') ? 'checked="checked"' : '' }}>
								<label class="form-check-label small text-secondary" for="remember">{{ __('admin.remember_me') }}</label>
							</div>
							@endif

							<button type="submit" class="btn btn-primary lavero-login-submit">
								{{ __('admin.login') }} <i class="icon-arrow-right ms-1"></i>
							</button>

							@if(!empty($passkeysEnabled))
								<div id="la-passkey-login-section" class="d-none"
									 data-options-url="{{ route('admin.passkeys.login.options') }}"
									 data-verify-url="{{ route('admin.passkeys.login.verify') }}"
									 data-csrf="{{ csrf_token() }}"
									 data-loading-text="{{ __('admin.passkey_signing_in') }}"
									 data-cancelled-text="{{ __('admin.passkey_cancelled') }}"
									 data-error-text="{{ __('admin.passkey_verify_failed') }}">
									<div class="lavero-login-divider">{{ __('admin.passkey_or') }}</div>
									<div id="la-passkey-login-error" class="alert alert-danger py-2 px-3 small mb-2 d-none" role="alert"></div>
									<button type="button" class="btn lavero-passkey-btn" id="btn-passkey-login">
										<i class="icon-fingerprint"></i>
										<span>{{ __('admin.passkey_login_button') }}</span>
									</button>
								</div>
							@endif
						</form>
					@endif
				</div>
			</div>
		</div>

		<script>
			(function () {
				var toggleBtn = document.getElementById('toggle-login-password');
				var pwdInput = document.getElementById('password');
				if (toggleBtn && pwdInput) {
					toggleBtn.addEventListener('click', function () {
						var isPwd = pwdInput.type === 'password';
						pwdInput.type = isPwd ? 'text' : 'password';
						var icon = this.querySelector('i');
						if (icon) {
							icon.className = isPwd ? 'icon-eye-slash' : 'icon-eye';
						}
					});
				}

				var passkeySection = document.getElementById('la-passkey-login-section');
				var passkeyBtn = document.getElementById('btn-passkey-login');
				var passkeyError = document.getElementById('la-passkey-login-error');
				if (!passkeySection || !passkeyBtn || !window.PublicKeyCredential || !window.isSecureContext || !navigator.credentials) {
					return;
				}

				passkeySection.classList.remove('d-none');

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

				function showPasskeyError(message) {
					if (!passkeyError) return;
					passkeyError.textContent = message;
					passkeyError.classList.remove('d-none');
				}

				function clearPasskeyError() {
					if (!passkeyError) return;
					passkeyError.textContent = '';
					passkeyError.classList.add('d-none');
				}

				passkeyBtn.addEventListener('click', function () {
					clearPasskeyError();

					var optionsUrl = passkeySection.getAttribute('data-options-url');
					var verifyUrl = passkeySection.getAttribute('data-verify-url');
					var tokenInput = passkeySection.closest('form') ? passkeySection.closest('form').querySelector('input[name="_token"]') : null;
					var csrf = (tokenInput && tokenInput.value) || passkeySection.getAttribute('data-csrf') || '';
					var loadingText = passkeySection.getAttribute('data-loading-text') || 'Signing in...';
					var cancelledText = passkeySection.getAttribute('data-cancelled-text') || 'Passkey sign-in was cancelled.';
					var fallbackError = passkeySection.getAttribute('data-error-text') || 'Passkey verification failed.';
					var rememberInput = document.getElementById('remember');
					var labelSpan = passkeyBtn.querySelector('span');
					var originalLabel = labelSpan ? labelSpan.textContent : '';

					passkeyBtn.disabled = true;
					if (labelSpan) labelSpan.textContent = loadingText;

					fetch(optionsUrl, {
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
									throw new Error((data && data.message) || fallbackError);
								}
								return data.publicKey;
							});
						})
						.then(function (publicKey) {
							publicKey.challenge = base64UrlToBuffer(publicKey.challenge);
							if (Array.isArray(publicKey.allowCredentials)) {
								publicKey.allowCredentials = publicKey.allowCredentials.map(function (cred) {
									return Object.assign({}, cred, { id: base64UrlToBuffer(cred.id) });
								});
							}
							return navigator.credentials.get({ publicKey: publicKey });
						})
						.then(function (assertion) {
							if (!assertion || !assertion.response) {
								throw new Error(fallbackError);
							}
							return fetch(verifyUrl, {
								method: 'POST',
								headers: {
									'Content-Type': 'application/json',
									'Accept': 'application/json',
									'X-CSRF-TOKEN': csrf
								},
								credentials: 'same-origin',
								body: JSON.stringify({
									id: assertion.id,
									clientDataJSON: bufferToBase64Url(assertion.response.clientDataJSON),
									authenticatorData: bufferToBase64Url(assertion.response.authenticatorData),
									signature: bufferToBase64Url(assertion.response.signature),
									remember: rememberInput && rememberInput.checked ? 1 : 0
								})
							});
						})
						.then(function (resp) {
							return resp.json().then(function (data) {
								if (!resp.ok || !data || !data.status) {
									throw new Error((data && data.message) || fallbackError);
								}
								window.location.href = data.redirect || '/';
							});
						})
						.catch(function (err) {
							passkeyBtn.disabled = false;
							if (labelSpan) labelSpan.textContent = originalLabel;
							if (err && (err.name === 'NotAllowedError' || err.name === 'AbortError')) {
								showPasskeyError(cancelledText);
							} else {
								showPasskeyError((err && err.message) || fallbackError);
							}
						});
				});
			})();
		</script>
	</body>
</html>
