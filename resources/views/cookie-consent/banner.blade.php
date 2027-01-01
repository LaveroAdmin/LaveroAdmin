@php
    $bannerConfigJson = json_encode(
        $clientConfig,
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
    ) ?: '{}';
    $hideLabel = htmlspecialchars($texts['hide_settings'], ENT_QUOTES, 'UTF-8');
    $customizeLabel = htmlspecialchars($texts['customize'], ENT_QUOTES, 'UTF-8');
    $styleEnabled = isset($styleEnabled) ? (bool) $styleEnabled : (bool) ($styleConfig['enabled'] ?? true);
    $shadowMode = (string) ($styleConfig['shadow'] ?? 'medium');
    $hasBackdrop = $styleEnabled && !empty($styleConfig['backdrop']);
    $inlineStyle = $styleEnabled ? (string) ($styleConfig['inline_style'] ?? '') : '';
    $customCss = $styleEnabled ? trim((string) ($styleConfig['custom_css'] ?? '')) : '';
    $bannerClasses = $styleEnabled
        ? 'lavero-cookie-banner lavero-cookie-banner--' . $position . ' lavero-cookie-banner--' . $theme . ' lavero-cookie-banner--shadow-' . $shadowMode
        : 'lavero-cookie-banner';
@endphp
@if($styleEnabled)
<style id="lavero-cookie-consent-styles">
    .lavero-cookie-banner {
        --lcc-bg: #ffffff;
        --lcc-text: #1e293b;
        --lcc-muted: #64748b;
        --lcc-border: rgba(15, 23, 42, 0.12);
        --lcc-surface: #f8fafc;
        --lcc-primary: #111827;
        --lcc-primary-text: #ffffff;
        --lcc-primary-hover: #000000;
        --lcc-secondary-bg: #f1f5f9;
        --lcc-secondary-text: #0f172a;
        --lcc-secondary-hover: #e2e8f0;
        --lcc-badge-bg: rgba(16, 185, 129, 0.12);
        --lcc-badge-text: #047857;
        --lcc-switch-off: #cbd5e1;
        --lcc-switch-on: #111827;
        --lcc-max-width: 680px;
        --lcc-radius: 16px;
        --lcc-btn-radius: 9px;
        --lcc-shadow: 0 18px 42px rgba(15, 23, 42, 0.18), 0 2px 8px rgba(15, 23, 42, 0.06);

        position: fixed;
        bottom: calc(16px + env(safe-area-inset-bottom, 0px));
        z-index: 1080;
        width: calc(100% - 24px);
        max-width: var(--lcc-max-width);
        background: var(--lcc-bg);
        color: var(--lcc-text);
        border: 1px solid var(--lcc-border);
        border-radius: var(--lcc-radius);
        box-shadow: var(--lcc-shadow);
        padding: 16px 18px;
        font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
        font-size: 14px;
        line-height: 1.5;
        opacity: 0;
        visibility: hidden;
        pointer-events: none;
        transform: translateY(18px);
        transition: opacity 0.25s ease, transform 0.25s ease, visibility 0.25s ease;
        box-sizing: border-box;
    }

    .lavero-cookie-backdrop {
        position: fixed;
        inset: 0;
        z-index: 1079;
        background: rgba(15, 23, 42, 0.42);
        opacity: 0;
        visibility: hidden;
        pointer-events: none;
        transition: opacity 0.25s ease, visibility 0.25s ease;
    }

    .lavero-cookie-backdrop.is-visible {
        opacity: 1;
        visibility: visible;
        pointer-events: auto;
    }

    .lavero-cookie-banner--shadow-none {
        --lcc-shadow: none;
    }

    .lavero-cookie-banner--shadow-soft {
        --lcc-shadow: 0 6px 18px rgba(15, 23, 42, 0.09);
    }

    .lavero-cookie-banner--shadow-medium {
        --lcc-shadow: 0 18px 42px rgba(15, 23, 42, 0.18), 0 2px 8px rgba(15, 23, 42, 0.06);
    }

    .lavero-cookie-banner--shadow-strong {
        --lcc-shadow: 0 24px 60px rgba(0, 0, 0, 0.34), 0 6px 16px rgba(0, 0, 0, 0.16);
    }

    .lavero-cookie-banner *,
    .lavero-cookie-banner *::before,
    .lavero-cookie-banner *::after {
        box-sizing: border-box;
    }

    .lavero-cookie-banner--bottom-center {
        left: 50%;
        transform: translate(-50%, 18px);
    }

    .lavero-cookie-banner--bottom-center.is-visible {
        transform: translate(-50%, 0);
    }

    .lavero-cookie-banner--bottom-left {
        left: 16px;
    }

    .lavero-cookie-banner--bottom-right {
        right: 16px;
    }

    .lavero-cookie-banner--bottom-bar {
        left: 0;
        right: 0;
        bottom: 0;
        width: 100%;
        max-width: none;
        border-radius: 0;
        border-left: 0;
        border-right: 0;
        border-bottom: 0;
        padding-bottom: calc(16px + env(safe-area-inset-bottom, 0px));
        transform: translateY(100%);
    }

    .lavero-cookie-banner--bottom-bar .lavero-cookie-banner__body {
        max-width: var(--lcc-max-width);
        margin: 0 auto;
    }

    .lavero-cookie-banner--top-bar {
        top: calc(16px + env(safe-area-inset-top, 0px));
        bottom: auto;
        left: 50%;
        transform: translate(-50%, -18px);
    }

    .lavero-cookie-banner.is-visible {
        opacity: 1;
        visibility: visible;
        pointer-events: auto;
    }

    .lavero-cookie-banner--bottom-left.is-visible,
    .lavero-cookie-banner--bottom-right.is-visible,
    .lavero-cookie-banner--bottom-bar.is-visible {
        transform: translateY(0);
    }

    .lavero-cookie-banner--top-bar.is-visible {
        transform: translate(-50%, 0);
    }

    .lavero-cookie-banner--dark {
        --lcc-bg: #111827;
        --lcc-text: #f8fafc;
        --lcc-muted: #94a3b8;
        --lcc-border: rgba(255, 255, 255, 0.14);
        --lcc-surface: rgba(255, 255, 255, 0.05);
        --lcc-primary: #facc15;
        --lcc-primary-text: #111827;
        --lcc-primary-hover: #eab308;
        --lcc-secondary-bg: rgba(255, 255, 255, 0.09);
        --lcc-secondary-text: #f8fafc;
        --lcc-secondary-hover: rgba(255, 255, 255, 0.16);
        --lcc-badge-bg: rgba(52, 211, 153, 0.16);
        --lcc-badge-text: #6ee7b7;
        --lcc-switch-off: #475569;
        --lcc-switch-on: #facc15;
        --lcc-shadow: 0 20px 48px rgba(0, 0, 0, 0.5);
    }

    .lavero-cookie-banner--glass {
        --lcc-bg: rgba(255, 255, 255, 0.82);
        --lcc-surface: rgba(255, 255, 255, 0.55);
        backdrop-filter: blur(16px);
        -webkit-backdrop-filter: blur(16px);
    }

    [data-bs-theme="dark"] .lavero-cookie-banner--auto,
    html.dark .lavero-cookie-banner--auto,
    body.dark .lavero-cookie-banner--auto {
        --lcc-bg: #111827;
        --lcc-text: #f8fafc;
        --lcc-muted: #94a3b8;
        --lcc-border: rgba(255, 255, 255, 0.14);
        --lcc-surface: rgba(255, 255, 255, 0.05);
        --lcc-primary: #facc15;
        --lcc-primary-text: #111827;
        --lcc-primary-hover: #eab308;
        --lcc-secondary-bg: rgba(255, 255, 255, 0.09);
        --lcc-secondary-text: #f8fafc;
        --lcc-secondary-hover: rgba(255, 255, 255, 0.16);
        --lcc-badge-bg: rgba(52, 211, 153, 0.16);
        --lcc-badge-text: #6ee7b7;
        --lcc-switch-off: #475569;
        --lcc-switch-on: #facc15;
        --lcc-shadow: 0 20px 48px rgba(0, 0, 0, 0.5);
    }

    [data-bs-theme="dark"] .lavero-cookie-banner--glass,
    html.dark .lavero-cookie-banner--glass {
        --lcc-bg: rgba(17, 24, 39, 0.82);
        --lcc-text: #f8fafc;
        --lcc-muted: #94a3b8;
        --lcc-border: rgba(255, 255, 255, 0.14);
        --lcc-surface: rgba(255, 255, 255, 0.07);
        --lcc-primary: #facc15;
        --lcc-primary-text: #111827;
        --lcc-secondary-bg: rgba(255, 255, 255, 0.1);
        --lcc-secondary-text: #f8fafc;
        --lcc-switch-off: #475569;
        --lcc-switch-on: #facc15;
    }

    @media (prefers-color-scheme: dark) {
        html:not([data-bs-theme="light"]) .lavero-cookie-banner--auto {
            --lcc-bg: #111827;
            --lcc-text: #f8fafc;
            --lcc-muted: #94a3b8;
            --lcc-border: rgba(255, 255, 255, 0.14);
            --lcc-surface: rgba(255, 255, 255, 0.05);
            --lcc-primary: #facc15;
            --lcc-primary-text: #111827;
            --lcc-primary-hover: #eab308;
            --lcc-secondary-bg: rgba(255, 255, 255, 0.09);
            --lcc-secondary-text: #f8fafc;
            --lcc-secondary-hover: rgba(255, 255, 255, 0.16);
            --lcc-badge-bg: rgba(52, 211, 153, 0.16);
            --lcc-badge-text: #6ee7b7;
            --lcc-switch-off: #475569;
            --lcc-switch-on: #facc15;
            --lcc-shadow: 0 20px 48px rgba(0, 0, 0, 0.5);
        }
    }

    .lavero-cookie-banner__body {
        display: flex;
        flex-direction: column;
        gap: 12px;
    }

    .lavero-cookie-banner__text {
        margin: 0;
        color: var(--lcc-text);
        font-size: 13.5px;
        line-height: 1.5;
    }

    .lavero-cookie-banner__link {
        color: inherit;
        font-weight: 600;
        text-decoration: underline;
        text-underline-offset: 2px;
        margin-left: 4px;
    }

    .lavero-cookie-banner__settings {
        display: flex;
        flex-direction: column;
        gap: 8px;
        max-height: min(46vh, 300px);
        overflow-y: auto;
        padding-top: 10px;
        border-top: 1px solid var(--lcc-border);
    }

    .lavero-cookie-banner__settings[hidden] {
        display: none !important;
    }

    .lavero-cookie-banner__option {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 12px;
        padding: 10px 12px;
        border-radius: 10px;
        background: var(--lcc-surface);
        border: 1px solid var(--lcc-border);
    }

    .lavero-cookie-banner__option-info {
        min-width: 0;
        flex: 1;
    }

    .lavero-cookie-banner__option-title {
        display: block;
        font-size: 13.5px;
        font-weight: 600;
        color: var(--lcc-text);
        margin: 0 0 2px;
        cursor: pointer;
    }

    .lavero-cookie-banner__option-desc {
        display: block;
        font-size: 12px;
        line-height: 1.45;
        color: var(--lcc-muted);
    }

    .lavero-cookie-banner__services {
        display: flex;
        flex-wrap: wrap;
        gap: 4px;
        margin-top: 6px;
    }

    .lavero-cookie-banner__service-badge {
        display: inline-flex;
        align-items: center;
        padding: 2px 7px;
        border-radius: 999px;
        font-size: 11px;
        font-weight: 600;
        background: var(--lcc-badge-bg);
        color: var(--lcc-badge-text);
        line-height: 1.3;
    }

    .lavero-cookie-switch {
        position: relative;
        display: inline-flex;
        flex-shrink: 0;
        width: 40px;
        height: 22px;
        margin-top: 2px;
        cursor: pointer;
    }

    .lavero-cookie-switch input {
        position: absolute;
        opacity: 0;
        width: 0;
        height: 0;
    }

    .lavero-cookie-switch__track {
        position: relative;
        width: 40px;
        height: 22px;
        border-radius: 999px;
        background: var(--lcc-switch-off);
        transition: background-color 0.2s ease;
    }

    .lavero-cookie-switch__track::after {
        content: "";
        position: absolute;
        top: 3px;
        left: 3px;
        width: 16px;
        height: 16px;
        border-radius: 50%;
        background: #ffffff;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.25);
        transition: transform 0.2s ease;
    }

    .lavero-cookie-switch input:checked + .lavero-cookie-switch__track {
        background: var(--lcc-switch-on);
    }

    .lavero-cookie-switch input:checked + .lavero-cookie-switch__track::after {
        transform: translateX(18px);
    }

    .lavero-cookie-switch input:focus-visible + .lavero-cookie-switch__track {
        outline: 2px solid var(--lcc-switch-on);
        outline-offset: 2px;
    }

    .lavero-cookie-switch input:disabled + .lavero-cookie-switch__track {
        opacity: 0.65;
        cursor: not-allowed;
    }

    .lavero-cookie-banner__actions {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
    }

    .lavero-cookie-banner__buttons {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 8px;
        margin-left: auto;
    }

    .lavero-cookie-banner__btn {
        appearance: none;
        border: 1px solid transparent;
        border-radius: var(--lcc-btn-radius);
        padding: 8px 14px;
        font-size: 13px;
        font-weight: 600;
        line-height: 1.25;
        cursor: pointer;
        transition: background-color 0.15s ease, color 0.15s ease, border-color 0.15s ease, transform 0.1s ease;
        white-space: nowrap;
    }

    .lavero-cookie-banner__btn:active {
        transform: translateY(1px);
    }

    .lavero-cookie-banner__btn--primary {
        background: var(--lcc-primary);
        color: var(--lcc-primary-text);
    }

    .lavero-cookie-banner__btn--primary:hover {
        background: var(--lcc-primary-hover);
    }

    .lavero-cookie-banner__btn--secondary {
        background: var(--lcc-secondary-bg);
        color: var(--lcc-secondary-text);
        border-color: var(--lcc-border);
    }

    .lavero-cookie-banner__btn--secondary:hover {
        background: var(--lcc-secondary-hover);
    }

    .lavero-cookie-banner__btn--ghost {
        background: transparent;
        color: var(--lcc-muted);
        border-color: var(--lcc-border);
        padding: 8px 12px;
    }

    .lavero-cookie-banner__btn--ghost:hover {
        color: var(--lcc-text);
        background: var(--lcc-surface);
    }

    .lavero-cookie-banner__btn[hidden] {
        display: none !important;
    }

    .cookie-settings-trigger {
        appearance: none;
        background: transparent;
        border: 0;
        padding: 0;
        color: inherit;
        font: inherit;
        text-decoration: underline;
        text-underline-offset: 2px;
        cursor: pointer;
        opacity: 0.85;
    }

    .cookie-settings-trigger:hover {
        opacity: 1;
    }

    @media (max-width: 767.98px) {
        .lavero-cookie-banner,
        .lavero-cookie-banner--bottom-left,
        .lavero-cookie-banner--bottom-right,
        .lavero-cookie-banner--bottom-center {
            left: 12px;
            right: 12px;
            width: auto;
            max-width: none;
            bottom: calc(12px + env(safe-area-inset-bottom, 0px));
            padding: 14px;
            transform: translateY(18px);
        }

        .lavero-cookie-banner.is-visible,
        .lavero-cookie-banner--bottom-left.is-visible,
        .lavero-cookie-banner--bottom-right.is-visible,
        .lavero-cookie-banner--bottom-center.is-visible {
            transform: translateY(0);
        }

        .lavero-cookie-banner--top-bar {
            top: calc(12px + env(safe-area-inset-top, 0px));
            bottom: auto;
            transform: translateY(-18px);
        }

        .lavero-cookie-banner--top-bar.is-visible {
            transform: translateY(0);
        }

        .lavero-cookie-banner--bottom-bar {
            left: 0;
            right: 0;
            bottom: 0;
            border-radius: 0;
            padding-bottom: calc(14px + env(safe-area-inset-bottom, 0px));
        }

        .lavero-cookie-banner__actions {
            flex-direction: column;
            align-items: stretch;
        }

        .lavero-cookie-banner__buttons {
            margin-left: 0;
            width: 100%;
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 8px;
        }

        .lavero-cookie-banner__btn {
            width: 100%;
            text-align: center;
            justify-content: center;
        }
    }
</style>

@if($customCss !== '')
<style id="lavero-cookie-consent-custom-styles">{!! $customCss !!}</style>
@endif
@endif

@if($hasBackdrop)
<div id="laveroCookieBackdrop" class="lavero-cookie-backdrop" hidden></div>
@endif

<div id="laveroCookieBanner"
     class="{{ $bannerClasses }}"
     @if($inlineStyle !== '') style="{{ $inlineStyle }}" @endif
     role="dialog"
     aria-live="polite"
     aria-label="{{ $texts['aria_label'] }}"
     data-cookie-config="{{ $bannerConfigJson }}"
     hidden>
    <div class="lavero-cookie-banner__body">
        <p class="lavero-cookie-banner__text">
            {{ $texts['message'] }}
            @if($privacyUrl !== '')
                <a href="{{ $privacyUrl }}" class="lavero-cookie-banner__link" target="_blank" rel="noopener noreferrer">{{ $texts['privacy_label'] }}</a>
            @endif
        </p>

        <div id="laveroCookieSettingsPanel"
             class="lavero-cookie-banner__settings"
             role="region"
             aria-label="{{ $texts['settings_label'] }}"
             hidden>
            @foreach($categories as $category)
                @php
                    $catKey = (string) $category['key'];
                    $inputId = 'laveroCookieCat_' . $catKey;
                    $isChecked = !empty($category['required']) || !empty($state[$catKey]);
                    $activeServices = (array) ($category['active_services'] ?? []);
                @endphp
                <div class="lavero-cookie-banner__option">
                    <div class="lavero-cookie-banner__option-info">
                        <label class="lavero-cookie-banner__option-title" for="{{ $inputId }}">
                            {{ $category['title'] }}
                        </label>
                        @if(!empty($category['description']))
                            <span class="lavero-cookie-banner__option-desc">{{ $category['description'] }}</span>
                        @endif
                        @if($showDetectedServices && !empty($activeServices))
                            <div class="lavero-cookie-banner__services">
                                @foreach($activeServices as $serviceLabel)
                                    <span class="lavero-cookie-banner__service-badge">{{ $serviceLabel }}</span>
                                @endforeach
                            </div>
                        @endif
                    </div>
                    <label class="lavero-cookie-switch" for="{{ $inputId }}">
                        <input type="checkbox"
                               id="{{ $inputId }}"
                               data-cookie-category="{{ $catKey }}"
                               @if($isChecked) checked @endif
                               @if(!empty($category['required'])) disabled @endif>
                        <span class="lavero-cookie-switch__track" aria-hidden="true"></span>
                    </label>
                </div>
            @endforeach
        </div>

        <div class="lavero-cookie-banner__actions">
            <button type="button"
                    id="laveroCookieToggleBtn"
                    class="lavero-cookie-banner__btn lavero-cookie-banner__btn--ghost"
                    aria-expanded="false"
                    aria-controls="laveroCookieSettingsPanel"
                    data-label-open="{{ $hideLabel }}"
                    data-label-closed="{{ $customizeLabel }}">
                {{ $texts['customize'] }}
            </button>

            <div class="lavero-cookie-banner__buttons">
                <button type="button"
                        id="laveroCookieRejectBtn"
                        class="lavero-cookie-banner__btn lavero-cookie-banner__btn--secondary">
                    {{ $texts['reject_optional'] }}
                </button>
                <button type="button"
                        id="laveroCookieSaveBtn"
                        class="lavero-cookie-banner__btn lavero-cookie-banner__btn--secondary"
                        hidden>
                    {{ $texts['save'] }}
                </button>
                <button type="button"
                        id="laveroCookieAcceptBtn"
                        class="lavero-cookie-banner__btn lavero-cookie-banner__btn--primary">
                    {{ $texts['accept_all'] }}
                </button>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    if (window.__laveroCookieBannerInit) {
        return;
    }
    window.__laveroCookieBannerInit = true;

    function getBanner() {
        return document.getElementById('laveroCookieBanner');
    }

    function readConfig(banner) {
        try {
            return JSON.parse(banner.getAttribute('data-cookie-config') || '{}');
        } catch (err) {
            return {};
        }
    }

    function readCookie(name) {
        var prefix = name + '=';
        var pairs = document.cookie ? document.cookie.split(';') : [];
        for (var i = 0; i < pairs.length; i++) {
            var item = pairs[i].trim();
            if (item.indexOf(prefix) === 0) {
                return item.slice(prefix.length);
            }
        }
        return null;
    }

    function writeCookie(name, value, maxAge) {
        var secure = window.location.protocol === 'https:' ? '; Secure' : '';
        document.cookie = name + '=' + encodeURIComponent(value) +
            '; path=/; max-age=' + maxAge +
            '; SameSite=Lax' + secure;
    }

    function getCandidateDomains() {
        var host = window.location.hostname || '';
        var list = ['', host];
        if (host && host !== 'localhost' && !/^\d+\.\d+\.\d+\.\d+$/.test(host)) {
            list.push('.' + host);
            var parts = host.split('.');
            if (parts.length > 2) {
                list.push('.' + parts.slice(-2).join('.'));
            }
        }
        return list;
    }

    function clearCookiesByPatterns(patterns) {
        if (!Array.isArray(patterns) || !patterns.length || !document.cookie) {
            return;
        }
        var regexes = [];
        for (var i = 0; i < patterns.length; i++) {
            try {
                regexes.push(new RegExp(patterns[i]));
            } catch (err) {
            }
        }
        if (!regexes.length) {
            return;
        }
        var domains = getCandidateDomains();
        var pairs = document.cookie.split(';');
        for (var j = 0; j < pairs.length; j++) {
            var cookieName = (pairs[j].split('=')[0] || '').trim();
            if (!cookieName) {
                continue;
            }
            var matched = false;
            for (var r = 0; r < regexes.length; r++) {
                if (regexes[r].test(cookieName)) {
                    matched = true;
                    break;
                }
            }
            if (!matched) {
                continue;
            }
            for (var d = 0; d < domains.length; d++) {
                var domainAttr = domains[d] ? '; domain=' + domains[d] : '';
                document.cookie = cookieName + '=; path=/; max-age=0; expires=Thu, 01 Jan 1970 00:00:00 GMT' + domainAttr;
            }
        }
    }

    function parseStoredState(cfg) {
        var raw = readCookie(cfg.cookieName || 'cookie_consent');
        if (!raw) {
            return null;
        }
        try {
            var decoded = JSON.parse(decodeURIComponent(raw));
            if (decoded && typeof decoded === 'object') {
                return decoded;
            }
        } catch (err) {
            try {
                var plain = JSON.parse(raw);
                if (plain && typeof plain === 'object') {
                    return plain;
                }
            } catch (e) {
            }
        }
        return null;
    }

    function resolveCurrentState(cfg) {
        var base = Object.assign({ decided: false, necessary: true }, cfg.state || {});
        var stored = parseStoredState(cfg);
        if (!stored) {
            return base;
        }
        return Object.assign({}, base, stored, { decided: true, necessary: true });
    }

    function syncCheckboxes(banner, state) {
        var inputs = banner.querySelectorAll('[data-cookie-category]');
        for (var i = 0; i < inputs.length; i++) {
            var key = inputs[i].getAttribute('data-cookie-category');
            if (key === 'necessary' || inputs[i].disabled) {
                inputs[i].checked = true;
            } else {
                inputs[i].checked = Boolean(state && state[key]);
            }
        }
    }

    function setSettingsExpanded(banner, expanded) {
        var panel = banner.querySelector('#laveroCookieSettingsPanel');
        var toggleBtn = banner.querySelector('#laveroCookieToggleBtn');
        var saveBtn = banner.querySelector('#laveroCookieSaveBtn');
        if (!panel || !toggleBtn || !saveBtn) {
            return;
        }
        panel.hidden = !expanded;
        saveBtn.hidden = !expanded;
        toggleBtn.setAttribute('aria-expanded', expanded ? 'true' : 'false');
        var label = expanded
            ? toggleBtn.getAttribute('data-label-open')
            : toggleBtn.getAttribute('data-label-closed');
        if (label) {
            toggleBtn.textContent = label;
        }
    }

    function showBanner(banner, cfg, openSettings) {
        var current = resolveCurrentState(cfg);
        syncCheckboxes(banner, current);
        setSettingsExpanded(banner, Boolean(openSettings));
        var backdrop = document.getElementById('laveroCookieBackdrop');
        if (backdrop) {
            backdrop.hidden = false;
        }
        banner.hidden = false;
        window.requestAnimationFrame(function () {
            banner.classList.add('is-visible');
            if (backdrop) {
                backdrop.classList.add('is-visible');
            }
        });
    }

    function hideBanner(banner) {
        var backdrop = document.getElementById('laveroCookieBackdrop');
        banner.classList.remove('is-visible');
        if (backdrop) {
            backdrop.classList.remove('is-visible');
        }
        window.setTimeout(function () {
            if (!banner.classList.contains('is-visible')) {
                banner.hidden = true;
                if (backdrop) {
                    backdrop.hidden = true;
                }
            }
        }, 260);
    }

    function applyChoice(banner, cfg, choices) {
        var categories = cfg.categories || {};
        var payload = { necessary: true };
        var shouldReload = false;

        Object.keys(categories).forEach(function (key) {
            var meta = categories[key] || {};
            if (meta.required || key === 'necessary') {
                payload[key] = true;
                return;
            }
            var allowed = Boolean(choices && choices[key]);
            payload[key] = allowed;
            if (!allowed && Array.isArray(meta.patterns) && meta.patterns.length) {
                clearCookiesByPatterns(meta.patterns);
            }
            if (cfg.reloadOnChange && meta.hasScripts && Boolean(meta.initial) !== allowed) {
                shouldReload = true;
            }
        });

        payload.updated_at = Math.floor(Date.now() / 1000);

        var maxAge = Number(cfg.cookieMaxAge) > 0 ? Number(cfg.cookieMaxAge) : 31536000;
        writeCookie(cfg.cookieName || 'cookie_consent', JSON.stringify(payload), maxAge);

        var publicState = Object.assign({ decided: true }, payload);
        window.cookieConsent = publicState;
        cfg.decided = true;
        cfg.state = publicState;
        banner.setAttribute('data-cookie-config', JSON.stringify(cfg));

        try {
            window.dispatchEvent(new CustomEvent('cookie-consent-updated', { detail: publicState }));
        } catch (err) {
        }

        hideBanner(banner);

        if (shouldReload) {
            window.location.reload();
        }
    }

    function buildChoicesFromMode(cfg, value) {
        var map = {};
        Object.keys(cfg.categories || {}).forEach(function (key) {
            map[key] = value;
        });
        return map;
    }

    function buildChoicesFromInputs(banner) {
        var map = {};
        var inputs = banner.querySelectorAll('[data-cookie-category]');
        for (var i = 0; i < inputs.length; i++) {
            var key = inputs[i].getAttribute('data-cookie-category');
            map[key] = key === 'necessary' ? true : Boolean(inputs[i].checked);
        }
        return map;
    }

    function init() {
        var banner = getBanner();
        if (!banner || banner.getAttribute('data-lcc-initialized') === '1') {
            return;
        }
        banner.setAttribute('data-lcc-initialized', '1');

        var cfg = readConfig(banner);
        var stored = parseStoredState(cfg);
        var initial = resolveCurrentState(cfg);
        window.cookieConsent = initial;

        window.LaveroCookieConsent = {
            get: function () {
                return window.cookieConsent || { decided: false, necessary: true };
            },
            open: function (expanded) {
                var liveBanner = getBanner();
                if (!liveBanner) {
                    return;
                }
                showBanner(liveBanner, readConfig(liveBanner), expanded !== false);
            },
            acceptAll: function () {
                var liveBanner = getBanner();
                if (!liveBanner) {
                    return;
                }
                var liveCfg = readConfig(liveBanner);
                applyChoice(liveBanner, liveCfg, buildChoicesFromMode(liveCfg, true));
            },
            rejectOptional: function () {
                var liveBanner = getBanner();
                if (!liveBanner) {
                    return;
                }
                var liveCfg = readConfig(liveBanner);
                applyChoice(liveBanner, liveCfg, buildChoicesFromMode(liveCfg, false));
            },
            save: function (choices) {
                var liveBanner = getBanner();
                if (!liveBanner) {
                    return;
                }
                var liveCfg = readConfig(liveBanner);
                applyChoice(liveBanner, liveCfg, choices || buildChoicesFromInputs(liveBanner));
            }
        };

        banner.addEventListener('click', function (e) {
            var target = e.target;
            if (!target) {
                return;
            }
            var toggle = target.closest('#laveroCookieToggleBtn');
            if (toggle) {
                var expanded = toggle.getAttribute('aria-expanded') === 'true';
                setSettingsExpanded(banner, !expanded);
                return;
            }
            if (target.closest('#laveroCookieAcceptBtn')) {
                var liveCfgAccept = readConfig(banner);
                applyChoice(banner, liveCfgAccept, buildChoicesFromMode(liveCfgAccept, true));
                return;
            }
            if (target.closest('#laveroCookieRejectBtn')) {
                var liveCfgReject = readConfig(banner);
                applyChoice(banner, liveCfgReject, buildChoicesFromMode(liveCfgReject, false));
                return;
            }
            if (target.closest('#laveroCookieSaveBtn')) {
                var liveCfgSave = readConfig(banner);
                applyChoice(banner, liveCfgSave, buildChoicesFromInputs(banner));
            }
        });

        if (!stored && !cfg.decided) {
            window.setTimeout(function () {
                showBanner(banner, readConfig(banner), false);
            }, 180);
        }
    }

    document.addEventListener('click', function (e) {
        if (e.target && e.target.id === 'laveroCookieBackdrop') {
            var bdBanner = getBanner();
            if (bdBanner && !bdBanner.hidden) {
                var bdCfg = readConfig(bdBanner);
                if (bdCfg.decided || parseStoredState(bdCfg)) {
                    hideBanner(bdBanner);
                }
            }
            return;
        }

        var trigger = e.target && e.target.closest
            ? e.target.closest('#openCookieSettingsBtn, [data-cookie-consent-open]')
            : null;
        if (!trigger) {
            return;
        }
        e.preventDefault();
        var banner = getBanner();
        if (banner) {
            showBanner(banner, readConfig(banner), true);
        }
    });

    document.addEventListener('keydown', function (e) {
        if (e.key !== 'Escape') {
            return;
        }
        var banner = getBanner();
        if (!banner || banner.hidden) {
            return;
        }
        var cfg = readConfig(banner);
        if (cfg.decided || parseStoredState(cfg)) {
            hideBanner(banner);
        }
    });

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
</script>
