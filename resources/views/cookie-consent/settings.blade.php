@php
    $isEnabled = ($settings['enabled'] ?? '1') === '1';
    $isAutoInject = ($settings['auto_inject'] ?? '1') === '1';
    $analyticsActiveCount = count(array_filter($analyticsProviders, static function ($p) {
        return !empty($p['is_active']);
    }));
    $advertisingActiveCount = count(array_filter($advertisingProviders, static function ($p) {
        return !empty($p['is_active']);
    }));

    $curPosition = (string) ($settings['position'] ?? 'bottom-center');
    $curTheme = (string) ($settings['theme'] ?? 'auto');
    $isStyleEnabled = ($settings['style_enabled'] ?? '1') === '1';
    $curShadow = (string) ($settings['style_shadow'] ?? 'medium');
    $curMaxWidth = max(320, min(1200, (int) ($settings['style_max_width'] ?? 680)));
    $curRadius = max(0, min(32, (int) ($settings['style_border_radius'] ?? 16)));
    $curBtnRadius = max(0, min(32, (int) ($settings['style_button_radius'] ?? 9)));
    $curBackdrop = ($settings['style_backdrop'] ?? '0') === '1';

    $multilingualEnabled = !empty($multilingualEnabled) && !empty($contentLocales);
    $defaultLocale = isset($defaultLocale) && $defaultLocale !== '' ? (string) $defaultLocale : 'en';
    $fallbackLocale = isset($fallbackLocale) && $fallbackLocale !== '' ? (string) $fallbackLocale : $defaultLocale;
    $contentLocales = isset($contentLocales) && is_array($contentLocales) ? $contentLocales : [];
    $translationsData = isset($translationsData) && is_array($translationsData) ? $translationsData : [];
    $defaultTextsByLocale = isset($defaultTextsByLocale) && is_array($defaultTextsByLocale) ? $defaultTextsByLocale : [];
    $localesManageUrl = isset($localesManageUrl) ? (string) $localesManageUrl : '';
    $activeDefaultTexts = $multilingualEnabled && isset($defaultTextsByLocale[$defaultLocale])
        ? $defaultTextsByLocale[$defaultLocale]
        : $defaultTexts;
    $initialValues = $multilingualEnabled && isset($translationsData[$defaultLocale])
        ? $translationsData[$defaultLocale]
        : $settings;
    $translatableFields = \LaveroAdmin\Admin\CookieConsent\CookieConsent::TRANSLATABLE_FIELDS;
    $totalTransFields = count($translatableFields);
    $localeOrder = array_keys($contentLocales);
    $localeNames = [];
    foreach ($contentLocales as $locCode => $locMeta) {
        $localeNames[$locCode] = (string) ($locMeta['native_name'] ?? $locMeta['name'] ?? '');
    }
    $langI18n = [
        'copy_from_locale' => trans('lavero-admin::cookie-consent.translations_copy_from_locale'),
        'copy_confirm'     => trans('lavero-admin::cookie-consent.translations_copy_confirm'),
        'copied_notice'    => trans('lavero-admin::cookie-consent.translations_copied_notice'),
        'no_source'        => trans('lavero-admin::cookie-consent.translations_no_source'),
        'clear_confirm'    => trans('lavero-admin::cookie-consent.translations_clear_confirm'),
        'filled_summary'   => trans('lavero-admin::cookie-consent.translations_filled_summary'),
    ];

    $colorFields = [
        ['key' => 'style_bg_color', 'label' => 'color_bg', 'fallback' => '#ffffff', 'cssVar' => '--lcc-prev-bg'],
        ['key' => 'style_text_color', 'label' => 'color_text', 'fallback' => '#1e293b', 'cssVar' => '--lcc-prev-text'],
        ['key' => 'style_border_color', 'label' => 'color_border', 'fallback' => '#e2e8f0', 'cssVar' => '--lcc-prev-border'],
        ['key' => 'style_primary_color', 'label' => 'color_primary', 'fallback' => '#111827', 'cssVar' => '--lcc-prev-primary'],
        ['key' => 'style_primary_text_color', 'label' => 'color_primary_text', 'fallback' => '#ffffff', 'cssVar' => '--lcc-prev-primary-text'],
        ['key' => 'style_secondary_bg_color', 'label' => 'color_secondary_bg', 'fallback' => '#f1f5f9', 'cssVar' => '--lcc-prev-sec-bg'],
        ['key' => 'style_secondary_text_color', 'label' => 'color_secondary_text', 'fallback' => '#0f172a', 'cssVar' => '--lcc-prev-sec-text'],
    ];
@endphp

<style>
    .lcc-admin-wrap {
        display: flex;
        flex-direction: column;
        gap: 1rem;
    }

    .lcc-status-bar {
        display: flex;
        flex-wrap: wrap;
        gap: 0.6rem;
        align-items: center;
    }

    .lcc-pill {
        display: inline-flex;
        align-items: center;
        gap: 0.4rem;
        padding: 0.34rem 0.78rem;
        border-radius: 999px;
        font-size: 0.8rem;
        font-weight: 600;
        border: 1px solid var(--border-color, #e2e8f0);
        background: var(--card-bg, #ffffff);
        color: var(--text-color, #1e293b);
    }

    .lcc-pill--ok {
        background: rgba(16, 185, 129, 0.12);
        color: #047857;
        border-color: rgba(16, 185, 129, 0.3);
    }

    .lcc-pill--muted {
        background: rgba(100, 116, 139, 0.12);
        color: #475569;
        border-color: rgba(100, 116, 139, 0.25);
    }

    .lcc-pill--info {
        background: rgba(59, 130, 246, 0.12);
        color: #1d4ed8;
        border-color: rgba(59, 130, 246, 0.28);
    }

    .lcc-service-badge {
        display: inline-flex;
        align-items: center;
        padding: 0.16rem 0.52rem;
        border-radius: 999px;
        font-size: 0.74rem;
        font-weight: 600;
        background: rgba(16, 185, 129, 0.14);
        color: #047857;
        border: 1px solid rgba(16, 185, 129, 0.32);
    }

    .lcc-card-header {
        padding: 0.75rem 1.25rem 0;
        border-bottom: 1px solid var(--la-border);
        background: transparent;
    }

    .lcc-nav-tabs {
        border-bottom: 0;
    }

    .lcc-lang-toolbar {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 0.6rem 1rem;
        padding: 0.65rem 1.25rem;
        background: var(--la-surface-muted, rgba(148, 163, 184, 0.08));
        border-bottom: 1px solid var(--la-border, var(--border-color, #e2e8f0));
    }

    .lcc-lang-left {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 0.55rem 0.75rem;
        min-width: 0;
    }

    .lcc-lang-title {
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        font-size: 0.78rem;
        font-weight: 600;
        color: var(--text-muted, #64748b);
        white-space: nowrap;
    }

    .lcc-locales {
        display: inline-flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 2px;
        padding: 3px;
        background: var(--la-track-bg, rgba(148, 163, 184, 0.16));
        border: 1px solid var(--la-border, var(--border-color, #e2e8f0));
        border-radius: var(--la-radius-md, 8px);
    }

    .lcc-locale-btn {
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        padding: 0.24rem 0.62rem;
        border-radius: var(--la-radius-sm, 6px);
        border: 1px solid transparent;
        background: transparent;
        color: var(--text-muted, #64748b);
        font-size: 0.78rem;
        font-weight: 600;
        line-height: 1.3;
        cursor: pointer;
        transition: background-color 0.14s ease, border-color 0.14s ease, color 0.14s ease, box-shadow 0.14s ease;
    }

    .lcc-locale-btn:hover {
        color: var(--text-color, #0f172a);
        background: rgba(255, 255, 255, 0.45);
    }

    .lcc-locale-btn.active {
        background: var(--la-track-active-bg, var(--card-bg, #ffffff));
        border-color: var(--la-track-active-border, var(--border-color, #cbd5e1));
        color: var(--text-color, #0f172a);
        box-shadow: 0 1px 2px rgba(15, 23, 42, 0.08);
    }

    .lcc-locale-btn .lcc-dot {
        width: 7px;
        height: 7px;
        border-radius: 50%;
        flex-shrink: 0;
        background: #94a3b8;
    }

    .lcc-locale-btn.is-filled .lcc-dot {
        background: #10b981;
    }

    .lcc-locale-btn.is-partial .lcc-dot {
        background: #f59e0b;
    }

    .lcc-locale-native {
        font-weight: 400;
        font-size: 0.74rem;
        opacity: 0.8;
    }

    .lcc-locale-count {
        font-size: 0.68rem;
        font-weight: 600;
        font-variant-numeric: tabular-nums;
        padding: 1px 5px;
        border-radius: 4px;
        background: rgba(15, 23, 42, 0.06);
        color: var(--text-muted, #64748b);
    }

    .lcc-lang-actions {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 0.45rem;
    }

    .lcc-lang-summary {
        font-size: 0.75rem;
        color: var(--text-muted, #64748b);
        font-variant-numeric: tabular-nums;
        white-space: nowrap;
    }

    .lcc-lang-notice {
        padding: 0.5rem 1.25rem;
        font-size: 0.8rem;
        background: rgba(59, 130, 246, 0.08);
        color: var(--text-color, #1e293b);
        border-bottom: 1px solid rgba(59, 130, 246, 0.25);
    }

    .lcc-lang-notice[hidden] {
        display: none !important;
    }

    .lcc-locale-badge {
        display: inline-flex;
        align-items: center;
        margin-left: 0.35rem;
        padding: 0 0.38rem;
        border-radius: 4px;
        font-size: 0.66rem;
        font-weight: 700;
        letter-spacing: 0.03em;
        line-height: 1.5;
        vertical-align: middle;
        background: rgba(59, 130, 246, 0.12);
        color: #1d4ed8;
        border: 1px solid rgba(59, 130, 246, 0.24);
    }

    .lcc-section-card {
        border: 1px solid var(--border-color, #e2e8f0);
        border-radius: 12px;
        background: var(--card-bg, #ffffff);
        padding: 1.15rem 1.25rem;
        margin-bottom: 1rem;
    }

    .lcc-styles-disabled {
        opacity: 0.45;
        pointer-events: none;
        user-select: none;
        transition: opacity 0.2s ease;
    }

    .lcc-external-css-note {
        border: 1px dashed rgba(59, 130, 246, 0.42);
        background: rgba(59, 130, 246, 0.06);
        border-radius: 10px;
        padding: 0.85rem 1rem;
        margin-top: 0.85rem;
    }

    .lcc-external-css-note[hidden] {
        display: none !important;
    }

    .lcc-external-css-selectors {
        display: flex;
        flex-wrap: wrap;
        gap: 0.35rem;
        margin-top: 0.55rem;
    }

    .lcc-external-css-selectors code {
        font-size: 0.76rem;
        padding: 0.14rem 0.42rem;
        border-radius: 5px;
        background: var(--card-bg, #ffffff);
        border: 1px solid var(--border-color, #cbd5e1);
        color: var(--text-color, #0f172a);
    }

    .lcc-section-card:last-child {
        margin-bottom: 0;
    }

    .lcc-cat-header {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
        margin-bottom: 0.75rem;
    }

    .lcc-provider-box {
        border: 1px dashed rgba(16, 185, 129, 0.45);
        background: rgba(16, 185, 129, 0.06);
        border-radius: 10px;
        padding: 0.85rem 1rem;
        margin-bottom: 0.85rem;
    }

    .lcc-provider-box--empty {
        border-color: var(--border-color, #cbd5e1);
        background: rgba(100, 116, 139, 0.05);
    }

    .lcc-details {
        border: 1px solid var(--border-color, #e2e8f0);
        border-radius: 10px;
        background: var(--code-bg, rgba(15, 23, 42, 0.02));
    }

    .lcc-details summary {
        padding: 0.65rem 0.9rem;
        cursor: pointer;
        font-weight: 600;
        font-size: 0.875rem;
        list-style: none;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }

    .lcc-details summary::-webkit-details-marker {
        display: none;
    }

    .lcc-details summary::after {
        content: "+";
        font-weight: 700;
        color: var(--text-muted, #64748b);
    }

    .lcc-details[open] summary::after {
        content: "−";
    }

    .lcc-details-body {
        padding: 0.9rem 0.95rem 1rem;
        border-top: 1px solid var(--border-color, #e2e8f0);
    }

    .lcc-color-row {
        display: flex;
        align-items: center;
        gap: 0.45rem;
    }

    .lcc-color-row input[type="color"] {
        width: 36px;
        height: 31px;
        padding: 2px;
        border: 1px solid var(--border-color, #cbd5e1);
        border-radius: 6px;
        background: transparent;
        cursor: pointer;
        flex-shrink: 0;
    }

    .lcc-preview-sticky {
        position: sticky;
        top: 76px;
    }

    .lcc-preview-stage {
        position: relative;
        border: 1px dashed var(--border-color, #cbd5e1);
        border-radius: 12px;
        padding: 1.25rem 1rem;
        background: linear-gradient(135deg, rgba(148, 163, 184, 0.1), rgba(59, 130, 246, 0.06));
        display: flex;
        align-items: flex-end;
        justify-content: center;
        min-height: 240px;
        transition: background 0.2s ease;
    }

    .lcc-preview-stage--backdrop::before {
        content: "";
        position: absolute;
        inset: 0;
        border-radius: 11px;
        background: rgba(15, 23, 42, 0.36);
        pointer-events: none;
    }

    .lcc-preview-stage--left { justify-content: flex-start; align-items: flex-end; }
    .lcc-preview-stage--center { justify-content: center; align-items: flex-end; }
    .lcc-preview-stage--right { justify-content: flex-end; align-items: flex-end; }
    .lcc-preview-stage--top { justify-content: center; align-items: flex-start; }
    .lcc-preview-stage--bar { justify-content: stretch; align-items: flex-end; padding-left: 0; padding-right: 0; padding-bottom: 0; }

    .lcc-preview-card {
        position: relative;
        z-index: 1;
        width: 100%;
        --lcc-prev-bg: #ffffff;
        --lcc-prev-text: #1e293b;
        --lcc-prev-border: rgba(15, 23, 42, 0.12);
        --lcc-prev-primary: #111827;
        --lcc-prev-primary-text: #ffffff;
        --lcc-prev-sec-bg: #f1f5f9;
        --lcc-prev-sec-text: #0f172a;
        --lcc-prev-radius: 16px;
        --lcc-prev-btn-radius: 9px;
        max-width: 100%;
        border-radius: var(--lcc-prev-radius);
        padding: 14px 16px;
        border: 1px solid var(--lcc-prev-border);
        background: var(--lcc-prev-bg);
        color: var(--lcc-prev-text);
        box-shadow: 0 18px 42px rgba(15, 23, 42, 0.18), 0 2px 8px rgba(15, 23, 42, 0.06);
        transition: all 0.2s ease;
    }

    .lcc-preview-card--bar {
        border-radius: 0 !important;
        border-left: 0;
        border-right: 0;
        border-bottom: 0;
    }

    .lcc-preview-card--shadow-none { box-shadow: none; }
    .lcc-preview-card--shadow-soft { box-shadow: 0 6px 18px rgba(15, 23, 42, 0.09); }
    .lcc-preview-card--shadow-medium { box-shadow: 0 18px 42px rgba(15, 23, 42, 0.18), 0 2px 8px rgba(15, 23, 42, 0.06); }
    .lcc-preview-card--shadow-strong { box-shadow: 0 24px 60px rgba(0, 0, 0, 0.34), 0 6px 16px rgba(0, 0, 0, 0.16); }

    .lcc-preview-card--dark {
        --lcc-prev-bg: #111827;
        --lcc-prev-text: #f8fafc;
        --lcc-prev-border: rgba(255, 255, 255, 0.14);
        --lcc-prev-primary: #facc15;
        --lcc-prev-primary-text: #111827;
        --lcc-prev-sec-bg: rgba(255, 255, 255, 0.09);
        --lcc-prev-sec-text: #f8fafc;
    }

    .lcc-preview-card--glass {
        --lcc-prev-bg: rgba(255, 255, 255, 0.8);
        backdrop-filter: blur(14px);
        -webkit-backdrop-filter: blur(14px);
    }

    .lcc-preview-cats {
        margin-top: 10px;
        padding-top: 10px;
        border-top: 1px solid var(--lcc-prev-border);
        display: flex;
        flex-direction: column;
        gap: 6px;
    }

    .lcc-preview-cats[hidden] {
        display: none !important;
    }

    .lcc-preview-cat-item {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        padding: 7px 9px;
        border-radius: 8px;
        border: 1px solid var(--lcc-prev-border);
        background: rgba(148, 163, 184, 0.08);
        font-size: 12px;
    }

    .lcc-preview-switch {
        width: 30px;
        height: 16px;
        border-radius: 999px;
        background: #cbd5e1;
        position: relative;
        flex-shrink: 0;
    }

    .lcc-preview-switch::after {
        content: "";
        position: absolute;
        top: 2px;
        left: 2px;
        width: 12px;
        height: 12px;
        border-radius: 50%;
        background: #ffffff;
    }

    .lcc-preview-switch.on {
        background: var(--lcc-prev-primary);
    }

    .lcc-preview-switch.on::after {
        left: 16px;
    }

    .lcc-preview-actions {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
        margin-top: 10px;
        align-items: center;
        justify-content: space-between;
    }

    .lcc-preview-btn {
        border-radius: var(--lcc-prev-btn-radius);
        padding: 5px 11px;
        font-size: 12px;
        font-weight: 600;
        border: 1px solid var(--lcc-prev-border);
        background: transparent;
        color: var(--lcc-prev-text);
    }

    .lcc-preview-btn--secondary {
        background: var(--lcc-prev-sec-bg);
        color: var(--lcc-prev-sec-text);
    }

    .lcc-preview-btn--primary {
        background: var(--lcc-prev-primary);
        color: var(--lcc-prev-primary-text);
        border-color: transparent;
    }

    .lcc-code-block {
        background: var(--code-bg, #f8fafc);
        border: 1px solid var(--border-color, #e2e8f0);
        border-radius: 10px;
        padding: 0.85rem 1rem;
        margin-bottom: 1rem;
    }

    .lcc-code-block pre {
        margin: 0;
        font-size: 0.82rem;
        line-height: 1.5;
        white-space: pre-wrap;
        word-break: break-word;
        color: var(--text-color, #0f172a);
    }

    .lcc-custom-row {
        border: 1px solid var(--border-color, #e2e8f0);
        border-radius: 10px;
        padding: 1rem;
        margin-bottom: 0.85rem;
        background: var(--code-bg, rgba(15, 23, 42, 0.015));
    }

    [data-bs-theme="dark"] .lcc-pill--ok,
    [data-bs-theme="dark"] .lcc-service-badge {
        background: rgba(52, 211, 153, 0.16);
        color: #6ee7b7;
        border-color: rgba(52, 211, 153, 0.32);
    }

    [data-bs-theme="dark"] .lcc-pill--muted {
        background: rgba(148, 163, 184, 0.14);
        color: #cbd5e1;
        border-color: rgba(148, 163, 184, 0.28);
    }

    [data-bs-theme="dark"] .lcc-pill--info {
        background: rgba(96, 165, 250, 0.16);
        color: #93c5fd;
        border-color: rgba(96, 165, 250, 0.32);
    }

    [data-bs-theme="dark"] .lcc-preview-card--auto {
        --lcc-prev-bg: #111827;
        --lcc-prev-text: #f8fafc;
        --lcc-prev-border: rgba(255, 255, 255, 0.14);
        --lcc-prev-primary: #facc15;
        --lcc-prev-primary-text: #111827;
        --lcc-prev-sec-bg: rgba(255, 255, 255, 0.09);
        --lcc-prev-sec-text: #f8fafc;
    }

    [data-bs-theme="dark"] .lcc-code-block {
        background: rgba(0, 0, 0, 0.28);
    }

    [data-bs-theme="dark"] .lcc-external-css-note {
        border-color: rgba(96, 165, 250, 0.42);
        background: rgba(96, 165, 250, 0.1);
    }

    [data-bs-theme="dark"] .lcc-locale-btn:hover {
        background: rgba(255, 255, 255, 0.08);
    }

    [data-bs-theme="dark"] .lcc-locale-count {
        background: rgba(255, 255, 255, 0.08);
        color: var(--text-muted, #94a3b8);
    }

    [data-bs-theme="dark"] .lcc-locale-badge {
        background: rgba(96, 165, 250, 0.16);
        color: #93c5fd;
        border-color: rgba(96, 165, 250, 0.32);
    }

    [data-bs-theme="dark"] .lcc-lang-notice {
        background: rgba(96, 165, 250, 0.12);
        border-bottom-color: rgba(96, 165, 250, 0.3);
    }

    @media (max-width: 767.98px) {
        .lcc-lang-toolbar {
            padding: 0.65rem 0.9rem;
        }
        .lcc-lang-notice {
            padding: 0.5rem 0.9rem;
        }
        .lcc-preview-sticky {
            position: static;
        }
        .lcc-preview-stage {
            justify-content: center;
            padding: 1rem 0.75rem;
        }
        .lcc-section-card {
            padding: 0.95rem;
        }
        .lcc-card-header {
            padding: 0.65rem 0.9rem 0;
        }
    }
</style>

<div class="lcc-admin-wrap" id="lcc-settings-root" data-lcc-initialized="0">
    @if(!$tableExists)
        <div class="alert alert-warning mb-0 d-flex align-items-start gap-2">
            <i class="icon-exclamation-triangle mt-1"></i>
            <div>{{ trans('lavero-admin::cookie-consent.migration_missing') }}</div>
        </div>
    @endif

    @if(!$configEnabled)
        <div class="alert alert-danger mb-0 d-flex align-items-start gap-2">
            <i class="icon-exclamation-triangle mt-1"></i>
            <div>{{ trans('lavero-admin::cookie-consent.config_disabled_warning') }}</div>
        </div>
    @endif

    @if(!$autoMiddleware)
        <div class="alert alert-info mb-0 d-flex align-items-start gap-2">
            <i class="icon-info-circle mt-1"></i>
            <div>{{ trans('lavero-admin::cookie-consent.middleware_disabled_note') }}</div>
        </div>
    @endif

    <div class="lcc-status-bar">
        <span class="lcc-pill {{ ($configEnabled && $isEnabled) ? 'lcc-pill--ok' : 'lcc-pill--muted' }}">
            <i class="icon-cookie"></i>
            {{ ($configEnabled && $isEnabled) ? trans('lavero-admin::cookie-consent.status_active') : trans('lavero-admin::cookie-consent.status_disabled') }}
        </span>
        <span class="lcc-pill {{ ($autoMiddleware && $isAutoInject) ? 'lcc-pill--info' : 'lcc-pill--muted' }}">
            <i class="icon-code"></i>
            {{ ($autoMiddleware && $isAutoInject) ? trans('lavero-admin::cookie-consent.status_auto_inject') : trans('lavero-admin::cookie-consent.status_manual_inject') }}
        </span>
        <span class="lcc-pill {{ $isStyleEnabled ? 'lcc-pill--info' : 'lcc-pill--muted' }}">
            <i class="icon-eye"></i>
            {{ $isStyleEnabled ? trans('lavero-admin::cookie-consent.status_styles_builtin') : trans('lavero-admin::cookie-consent.status_styles_external') }}
        </span>
        <span class="lcc-pill {{ $analyticsActiveCount > 0 ? 'lcc-pill--ok' : 'lcc-pill--muted' }}">
            <i class="icon-chart-bar"></i>
            {{ $analyticsActiveCount > 0 ? trans('lavero-admin::cookie-consent.status_analytics_connected') : trans('lavero-admin::cookie-consent.status_analytics_standby') }}
        </span>
        @if($multilingualEnabled)
            <span class="lcc-pill lcc-pill--ok">
                <i class="icon-globe"></i>
                {{ trans('lavero-admin::cookie-consent.status_translations_connected') }} ({{ count($contentLocales) }})
            </span>
        @endif
        <span class="lcc-pill">
            <i class="icon-lock"></i>
            {{ trans('lavero-admin::cookie-consent.status_cookie_name') }}: <code>{{ $cookieName }}</code>
        </span>
    </div>

    <form method="POST" action="{{ route('admin.cookie-consent.save') }}" class="card">
        @csrf

        <div class="lcc-card-header">
            <ul class="nav nav-tabs lcc-nav-tabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#lcc-tab-general" type="button" role="tab">
                        <i class="icon-sliders me-1"></i>{{ trans('lavero-admin::cookie-consent.tab_general') }}
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" data-bs-toggle="tab" data-bs-target="#lcc-tab-styles" type="button" role="tab">
                        <i class="icon-eye me-1"></i>{{ trans('lavero-admin::cookie-consent.tab_styles') }}
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" data-bs-toggle="tab" data-bs-target="#lcc-tab-categories" type="button" role="tab">
                        <i class="icon-plug me-1"></i>{{ trans('lavero-admin::cookie-consent.tab_categories') }}
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" data-bs-toggle="tab" data-bs-target="#lcc-tab-texts" type="button" role="tab">
                        <i class="icon-code me-1"></i>{{ trans('lavero-admin::cookie-consent.tab_texts') }}
                    </button>
                </li>
            </ul>
        </div>

        @if($multilingualEnabled)
            <div class="lcc-lang-toolbar" id="lcc-lang-toolbar" data-active-locale="{{ $defaultLocale }}">
                <div class="lcc-lang-left">
                    <span class="lcc-lang-title">
                        <i class="icon-globe"></i>
                        <span>{{ trans('lavero-admin::cookie-consent.content_language') }}</span>
                    </span>
                    <div class="lcc-locales" role="tablist" aria-label="{{ trans('lavero-admin::cookie-consent.content_language') }}">
                        @foreach($contentLocales as $code => $meta)
                            @php
                                $filledCnt = 0;
                                foreach ($translatableFields as $fk) {
                                    if (trim((string) ($translationsData[$code][$fk] ?? '')) !== '') {
                                        $filledCnt++;
                                    }
                                }
                                $isAct = $code === $defaultLocale;
                                $native = (string) ($meta['native_name'] ?? $meta['name'] ?? strtoupper($code));
                            @endphp
                            <button type="button"
                                    role="tab"
                                    aria-selected="{{ $isAct ? 'true' : 'false' }}"
                                    class="lcc-locale-btn {{ $isAct ? 'active' : '' }} {{ $filledCnt >= $totalTransFields ? 'is-filled' : ($filledCnt > 0 ? 'is-partial' : '') }}"
                                    data-lcc-locale-btn="{{ $code }}"
                                    title="{{ $native }}">
                                <span class="lcc-dot"></span>
                                <span>{{ strtoupper($code) }}</span>
                                @if(strtoupper($native) !== strtoupper($code))
                                    <span class="lcc-locale-native">{{ $native }}</span>
                                @endif
                                @if($code === $defaultLocale)
                                    <span class="lcc-locale-native">({{ trans('lavero-admin::cookie-consent.translations_default_badge') }})</span>
                                @endif
                                <span class="lcc-locale-count" data-lcc-locale-count>{{ $filledCnt }}/{{ $totalTransFields }}</span>
                            </button>
                        @endforeach
                    </div>
                </div>

                <div class="lcc-lang-actions">
                    <span class="lcc-lang-summary" id="lcc-lang-summary"></span>
                    <div class="dropdown">
                        <button type="button" class="btn btn-sm btn-outline-secondary dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="icon-copy me-1"></i>{{ trans('lavero-admin::cookie-consent.translations_copy_from') }}
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end" id="lcc-copy-locale-menu">
                            <li class="dropdown-item-text text-muted small">{{ trans('lavero-admin::cookie-consent.translations_no_source') }}</li>
                        </ul>
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-secondary" id="lcc-clear-locale-btn" title="{{ trans('lavero-admin::cookie-consent.translations_clear') }}" aria-label="{{ trans('lavero-admin::cookie-consent.translations_clear') }}">
                        <i class="icon-eraser"></i>
                    </button>
                    @if($localesManageUrl !== '')
                        <a href="{{ $localesManageUrl }}" class="btn btn-sm btn-outline-secondary text-nowrap" title="{{ trans('lavero-admin::cookie-consent.locales_manage') }}">
                            <i class="icon-cog"></i>
                        </a>
                    @endif
                </div>
            </div>

            <div class="lcc-lang-notice" id="lcc-lang-notice" role="status" hidden></div>

            <div class="d-none" id="lcc-translations-store">
                @foreach($contentLocales as $code => $meta)
                    @foreach($translatableFields as $fk)
                        <input type="hidden"
                               name="translations[{{ $code }}][{{ $fk }}]"
                               value="{{ $translationsData[$code][$fk] ?? '' }}"
                               data-lcc-store-locale="{{ $code }}"
                               data-lcc-store-field="{{ $fk }}">
                    @endforeach
                @endforeach
            </div>
        @endif

        <div class="card-body">
            <div class="tab-content">
                {{-- TAB 1: General --}}
                <div class="tab-pane fade show active" id="lcc-tab-general" role="tabpanel">
                    <div class="row g-3">
                        <div class="col-12 col-lg-7">
                            <div class="lcc-section-card h-100">
                                <div class="d-flex flex-column gap-3">
                                    <div class="form-check form-switch mb-0">
                                        <input class="form-check-input" type="checkbox" name="enabled" id="lcc_enabled" value="1" {{ $isEnabled ? 'checked' : '' }}>
                                        <label class="form-check-label fw-semibold" for="lcc_enabled">{{ trans('lavero-admin::cookie-consent.field_enabled') }}</label>
                                        <div class="form-text">{{ trans('lavero-admin::cookie-consent.field_enabled_help') }}</div>
                                    </div>
                                    <div class="form-check form-switch mb-0">
                                        <input class="form-check-input" type="checkbox" name="auto_inject" id="lcc_auto_inject" value="1" {{ $isAutoInject ? 'checked' : '' }}>
                                        <label class="form-check-label fw-semibold" for="lcc_auto_inject">{{ trans('lavero-admin::cookie-consent.field_auto_inject') }}</label>
                                        <div class="form-text">{{ trans('lavero-admin::cookie-consent.field_auto_inject_help') }}</div>
                                    </div>
                                    <div class="form-check form-switch mb-0">
                                        <input class="form-check-input" type="checkbox" name="reload_on_change" id="lcc_reload" value="1" {{ ($settings['reload_on_change'] ?? '1') === '1' ? 'checked' : '' }}>
                                        <label class="form-check-label" for="lcc_reload">{{ trans('lavero-admin::cookie-consent.field_reload_on_change') }}</label>
                                        <div class="form-text">{{ trans('lavero-admin::cookie-consent.field_reload_on_change_help') }}</div>
                                    </div>
                                    <div class="form-check form-switch mb-0">
                                        <input class="form-check-input" type="checkbox" name="show_detected_services" id="lcc_show_services" value="1" {{ ($settings['show_detected_services'] ?? '1') === '1' ? 'checked' : '' }}>
                                        <label class="form-check-label" for="lcc_show_services">{{ trans('lavero-admin::cookie-consent.field_show_detected_services') }}</label>
                                        <div class="form-text">{{ trans('lavero-admin::cookie-consent.field_show_detected_help') }}</div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-12 col-lg-5">
                            <div class="lcc-section-card h-100">
                                <div class="row g-3">
                                    <div class="col-12 col-sm-5">
                                        <label class="form-label small fw-semibold" for="lcc_cookie_days">{{ trans('lavero-admin::cookie-consent.field_cookie_days') }}</label>
                                        <input type="number" min="1" max="730" name="cookie_days" id="lcc_cookie_days" class="form-control" value="{{ $settings['cookie_days'] ?? '365' }}">
                                    </div>
                                    <div class="col-12 col-sm-7">
                                        <label class="form-label small fw-semibold" for="lcc_privacy_url">{{ trans('lavero-admin::cookie-consent.field_privacy_url') }}@if($multilingualEnabled)<span class="lcc-locale-badge" data-lcc-locale-badge>{{ strtoupper($defaultLocale) }}</span>@endif</label>
                                        <input type="text" name="privacy_url" id="lcc_privacy_url" class="form-control" placeholder="/privacy" value="{{ $initialValues['privacy_url'] ?? '' }}" data-lcc-trans-field="privacy_url">
                                        <div class="form-text">{{ trans('lavero-admin::cookie-consent.field_privacy_url_help') }}</div>
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label small fw-semibold" for="lcc_exclude_paths">{{ trans('lavero-admin::cookie-consent.field_exclude_paths') }}</label>
                                        <textarea name="exclude_paths" id="lcc_exclude_paths" rows="4" class="form-control font-monospace small">{{ $settings['exclude_paths'] ?? '' }}</textarea>
                                        <div class="form-text">{{ trans('lavero-admin::cookie-consent.field_exclude_paths_help') }}</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- TAB 2: Appearance & Window Styles --}}
                <div class="tab-pane fade" id="lcc-tab-styles" role="tabpanel">
                    <div class="lcc-section-card">
                        <div class="form-check form-switch mb-0">
                            <input class="form-check-input" type="checkbox" name="style_enabled" id="lcc_style_enabled" value="1" {{ $isStyleEnabled ? 'checked' : '' }}>
                            <label class="form-check-label fw-semibold" for="lcc_style_enabled">{{ trans('lavero-admin::cookie-consent.field_style_enabled') }}</label>
                            <div class="form-text">{{ trans('lavero-admin::cookie-consent.field_style_enabled_help') }}</div>
                        </div>

                        <div id="lcc-external-css-note" class="lcc-external-css-note" {{ $isStyleEnabled ? 'hidden' : '' }}>
                            <div class="fw-semibold small mb-1">
                                <i class="icon-code me-1"></i>{{ trans('lavero-admin::cookie-consent.external_css_title') }}
                            </div>
                            <div class="text-muted small">{{ trans('lavero-admin::cookie-consent.external_css_desc') }}</div>
                            <div class="lcc-external-css-selectors">
                                <code>.lavero-cookie-banner</code>
                                <code>.lavero-cookie-banner.is-visible</code>
                                <code>.lavero-cookie-banner__body</code>
                                <code>.lavero-cookie-banner__text</code>
                                <code>.lavero-cookie-banner__link</code>
                                <code>.lavero-cookie-banner__settings</code>
                                <code>.lavero-cookie-banner__option</code>
                                <code>.lavero-cookie-switch</code>
                                <code>.lavero-cookie-banner__actions</code>
                                <code>.lavero-cookie-banner__buttons</code>
                                <code>.lavero-cookie-banner__btn</code>
                                <code>.lavero-cookie-banner__btn--primary</code>
                                <code>.lavero-cookie-banner__btn--secondary</code>
                                <code>.lavero-cookie-banner__btn--ghost</code>
                                <code>.cookie-settings-trigger</code>
                            </div>
                            <div class="text-muted small mt-2">{{ trans('lavero-admin::cookie-consent.external_css_hint') }}</div>
                        </div>
                    </div>

                    <div class="row g-3 {{ $isStyleEnabled ? '' : 'lcc-styles-disabled' }}" id="lcc-style-controls-wrap" aria-disabled="{{ $isStyleEnabled ? 'false' : 'true' }}">
                        <div class="col-12 col-lg-7">
                            <div class="lcc-section-card">
                                <h6 class="fw-semibold mb-3">{{ trans('lavero-admin::cookie-consent.style_layout_title') }}</h6>
                                <div class="row g-3">
                                    <div class="col-12 col-sm-6">
                                        <label class="form-label small fw-semibold" for="lcc_position">{{ trans('lavero-admin::cookie-consent.field_position') }}</label>
                                        <select name="position" id="lcc_position" class="form-select">
                                            <option value="bottom-center" {{ $curPosition === 'bottom-center' ? 'selected' : '' }}>{{ trans('lavero-admin::cookie-consent.pos_bottom_center') }}</option>
                                            <option value="bottom-left" {{ $curPosition === 'bottom-left' ? 'selected' : '' }}>{{ trans('lavero-admin::cookie-consent.pos_bottom_left') }}</option>
                                            <option value="bottom-right" {{ $curPosition === 'bottom-right' ? 'selected' : '' }}>{{ trans('lavero-admin::cookie-consent.pos_bottom_right') }}</option>
                                            <option value="bottom-bar" {{ $curPosition === 'bottom-bar' ? 'selected' : '' }}>{{ trans('lavero-admin::cookie-consent.pos_bottom_bar') }}</option>
                                            <option value="top-bar" {{ $curPosition === 'top-bar' ? 'selected' : '' }}>{{ trans('lavero-admin::cookie-consent.pos_top_bar') }}</option>
                                        </select>
                                    </div>
                                    <div class="col-12 col-sm-6">
                                        <label class="form-label small fw-semibold" for="lcc_theme">{{ trans('lavero-admin::cookie-consent.field_theme') }}</label>
                                        <select name="theme" id="lcc_theme" class="form-select">
                                            <option value="auto" {{ $curTheme === 'auto' ? 'selected' : '' }}>{{ trans('lavero-admin::cookie-consent.theme_auto') }}</option>
                                            <option value="light" {{ $curTheme === 'light' ? 'selected' : '' }}>{{ trans('lavero-admin::cookie-consent.theme_light') }}</option>
                                            <option value="dark" {{ $curTheme === 'dark' ? 'selected' : '' }}>{{ trans('lavero-admin::cookie-consent.theme_dark') }}</option>
                                            <option value="glass" {{ $curTheme === 'glass' ? 'selected' : '' }}>{{ trans('lavero-admin::cookie-consent.theme_glass') }}</option>
                                        </select>
                                    </div>
                                    <div class="col-12 col-sm-6">
                                        <label class="form-label small fw-semibold" for="lcc_shadow">{{ trans('lavero-admin::cookie-consent.style_shadow') }}</label>
                                        <select name="style_shadow" id="lcc_shadow" class="form-select">
                                            <option value="none" {{ $curShadow === 'none' ? 'selected' : '' }}>{{ trans('lavero-admin::cookie-consent.shadow_none') }}</option>
                                            <option value="soft" {{ $curShadow === 'soft' ? 'selected' : '' }}>{{ trans('lavero-admin::cookie-consent.shadow_soft') }}</option>
                                            <option value="medium" {{ $curShadow === 'medium' ? 'selected' : '' }}>{{ trans('lavero-admin::cookie-consent.shadow_medium') }}</option>
                                            <option value="strong" {{ $curShadow === 'strong' ? 'selected' : '' }}>{{ trans('lavero-admin::cookie-consent.shadow_strong') }}</option>
                                        </select>
                                    </div>
                                    <div class="col-12 col-sm-6 d-flex align-items-end">
                                        <div class="form-check form-switch mb-2">
                                            <input class="form-check-input" type="checkbox" name="style_backdrop" id="lcc_backdrop" value="1" {{ $curBackdrop ? 'checked' : '' }}>
                                            <label class="form-check-label" for="lcc_backdrop">{{ trans('lavero-admin::cookie-consent.style_backdrop') }}</label>
                                        </div>
                                    </div>

                                    <div class="col-12 col-sm-4">
                                        <label class="form-label small fw-semibold d-flex justify-content-between" for="lcc_max_width">
                                            <span>{{ trans('lavero-admin::cookie-consent.style_max_width') }}</span>
                                            <code id="lcc_max_width_val">{{ $curMaxWidth }}px</code>
                                        </label>
                                        <input type="range" class="form-range" min="320" max="1200" step="10" id="lcc_max_width_range" value="{{ $curMaxWidth }}">
                                        <input type="number" class="form-control form-control-sm mt-1" min="320" max="1200" name="style_max_width" id="lcc_max_width" value="{{ $curMaxWidth }}">
                                    </div>
                                    <div class="col-12 col-sm-4">
                                        <label class="form-label small fw-semibold d-flex justify-content-between" for="lcc_border_radius">
                                            <span>{{ trans('lavero-admin::cookie-consent.style_border_radius') }}</span>
                                            <code id="lcc_border_radius_val">{{ $curRadius }}px</code>
                                        </label>
                                        <input type="range" class="form-range" min="0" max="32" step="1" id="lcc_border_radius_range" value="{{ $curRadius }}">
                                        <input type="number" class="form-control form-control-sm mt-1" min="0" max="32" name="style_border_radius" id="lcc_border_radius" value="{{ $curRadius }}">
                                    </div>
                                    <div class="col-12 col-sm-4">
                                        <label class="form-label small fw-semibold d-flex justify-content-between" for="lcc_button_radius">
                                            <span>{{ trans('lavero-admin::cookie-consent.style_button_radius') }}</span>
                                            <code id="lcc_button_radius_val">{{ $curBtnRadius }}px</code>
                                        </label>
                                        <input type="range" class="form-range" min="0" max="32" step="1" id="lcc_button_radius_range" value="{{ $curBtnRadius }}">
                                        <input type="number" class="form-control form-control-sm mt-1" min="0" max="32" name="style_button_radius" id="lcc_button_radius" value="{{ $curBtnRadius }}">
                                    </div>
                                </div>
                            </div>

                            <div class="lcc-section-card">
                                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                                    <div>
                                        <h6 class="fw-semibold mb-0">{{ trans('lavero-admin::cookie-consent.style_colors_title') }}</h6>
                                        <div class="text-muted small">{{ trans('lavero-admin::cookie-consent.style_colors_hint') }}</div>
                                    </div>
                                    <button type="button" class="btn btn-sm btn-outline-secondary" id="lcc-reset-colors">
                                        <i class="icon-times me-1"></i>{{ trans('lavero-admin::cookie-consent.style_reset_colors') }}
                                    </button>
                                </div>

                                <div class="row g-3">
                                    @foreach($colorFields as $cf)
                                        @php
                                            $storedHex = (string) ($settings[$cf['key']] ?? '');
                                            $pickerVal = preg_match('/^#[0-9a-fA-F]{6}$/', $storedHex) === 1 ? $storedHex : $cf['fallback'];
                                        @endphp
                                        <div class="col-12 col-sm-6">
                                            <label class="form-label small fw-semibold mb-1" for="lcc_{{ $cf['key'] }}">{{ trans('lavero-admin::cookie-consent.' . $cf['label']) }}</label>
                                            <div class="lcc-color-row">
                                                <input type="color" value="{{ $pickerVal }}" data-lcc-picker-for="lcc_{{ $cf['key'] }}">
                                                <input type="text"
                                                       class="form-control form-control-sm font-monospace"
                                                       name="{{ $cf['key'] }}"
                                                       id="lcc_{{ $cf['key'] }}"
                                                       value="{{ $storedHex }}"
                                                       placeholder="{{ $cf['fallback'] }}"
                                                       data-lcc-color-var="{{ $cf['cssVar'] }}">
                                                <button type="button" class="btn btn-sm btn-outline-secondary px-2" data-lcc-clear-color="lcc_{{ $cf['key'] }}" title="{{ trans('lavero-admin::cookie-consent.style_clear_color') }}">&times;</button>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>

                            <details class="lcc-details">
                                <summary><span><i class="icon-code me-2 text-muted"></i>{{ trans('lavero-admin::cookie-consent.style_custom_css') }}</span></summary>
                                <div class="lcc-details-body">
                                    <textarea name="style_custom_css" id="lcc_custom_css" rows="4" class="form-control font-monospace small" placeholder=".lavero-cookie-banner { /* custom styles */ }">{{ $settings['style_custom_css'] ?? '' }}</textarea>
                                    <div class="form-text">{{ trans('lavero-admin::cookie-consent.style_custom_css_help') }}</div>
                                </div>
                            </details>
                        </div>

                        <div class="col-12 col-lg-5">
                            <div class="lcc-section-card lcc-preview-sticky">
                                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-1">
                                    <div class="d-flex align-items-center gap-2">
                                        <i class="icon-eye text-muted"></i>
                                        <h6 class="mb-0 fw-semibold">{{ trans('lavero-admin::cookie-consent.preview_title') }}</h6>
                                    </div>
                                    <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2" id="lcc-prev-toggle-cats" style="font-size:0.78rem;">
                                        {{ trans('lavero-admin::cookie-consent.preview_toggle_cats') }}
                                    </button>
                                </div>
                                <p class="text-muted small mb-3">{{ trans('lavero-admin::cookie-consent.preview_hint') }}</p>

                                <div id="lcc-preview-stage" class="lcc-preview-stage lcc-preview-stage--center">
                                    <div id="lcc-preview-card" class="lcc-preview-card lcc-preview-card--auto lcc-preview-card--shadow-medium">
                                        <div class="small mb-1">
                                            <span id="lcc-prev-message">{{ ($settings['custom_message'] ?? '') !== '' ? $settings['custom_message'] : $defaultTexts['message'] }}</span>
                                            <a href="#preview" class="fw-semibold text-decoration-underline ms-1" id="lcc-prev-privacy" style="color:inherit;" onclick="return false;">{{ ($settings['custom_privacy_label'] ?? '') !== '' ? $settings['custom_privacy_label'] : $defaultTexts['privacy_link'] }}</a>
                                        </div>

                                        <div class="lcc-preview-cats" id="lcc-prev-cats" hidden>
                                            <div class="lcc-preview-cat-item" id="lcc-prev-cat-necessary">
                                                <span class="fw-semibold" id="lcc-prev-title-necessary">{{ ($settings['custom_necessary_title'] ?? '') !== '' ? $settings['custom_necessary_title'] : $defaultTexts['necessary_title'] }}</span>
                                                <span class="lcc-preview-switch on" style="opacity:0.65;"></span>
                                            </div>
                                            <div class="lcc-preview-cat-item" id="lcc-prev-cat-analytics">
                                                <span class="fw-semibold" id="lcc-prev-title-analytics">{{ ($settings['custom_analytics_title'] ?? '') !== '' ? $settings['custom_analytics_title'] : $defaultTexts['analytics_title'] }}</span>
                                                <span class="lcc-preview-switch {{ ($settings['analytics_default_enabled'] ?? '0') === '1' ? 'on' : '' }}" id="lcc-prev-switch-analytics"></span>
                                            </div>
                                            <div class="lcc-preview-cat-item" id="lcc-prev-cat-advertising" hidden>
                                                <span class="fw-semibold" id="lcc-prev-title-advertising">{{ ($settings['custom_advertising_title'] ?? '') !== '' ? $settings['custom_advertising_title'] : $defaultTexts['advertising_title'] }}</span>
                                                <span class="lcc-preview-switch {{ ($settings['advertising_default_enabled'] ?? '0') === '1' ? 'on' : '' }}" id="lcc-prev-switch-advertising"></span>
                                            </div>
                                        </div>

                                        <div class="lcc-preview-actions">
                                            <span class="lcc-preview-btn" id="lcc-prev-customize">{{ ($settings['custom_customize_label'] ?? '') !== '' ? $settings['custom_customize_label'] : $defaultTexts['customize'] }}</span>
                                            <div class="d-flex gap-1">
                                                <span class="lcc-preview-btn lcc-preview-btn--secondary" id="lcc-prev-reject">{{ ($settings['custom_reject_label'] ?? '') !== '' ? $settings['custom_reject_label'] : $defaultTexts['reject_optional'] }}</span>
                                                <span class="lcc-preview-btn lcc-preview-btn--primary" id="lcc-prev-accept">{{ ($settings['custom_accept_label'] ?? '') !== '' ? $settings['custom_accept_label'] : $defaultTexts['accept_all'] }}</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- TAB 3: Categories & Integrations --}}
                <div class="tab-pane fade" id="lcc-tab-categories" role="tabpanel">
                    {{-- Necessary --}}
                    <div class="lcc-section-card">
                        <div class="lcc-cat-header">
                            <div>
                                <h6 class="mb-0 fw-semibold"><i class="icon-shield text-success me-2"></i>{{ ($settings['custom_necessary_title'] ?? '') !== '' ? $settings['custom_necessary_title'] : $defaultTexts['necessary_title'] }}</h6>
                                <div class="text-muted small mt-1">{{ ($settings['custom_necessary_desc'] ?? '') !== '' ? $settings['custom_necessary_desc'] : $defaultTexts['necessary_desc'] }}</div>
                            </div>
                            <span class="lcc-pill lcc-pill--ok"><i class="icon-lock"></i>{{ trans('lavero-admin::cookie-consent.always_on') }}</span>
                        </div>
                    </div>

                    {{-- Analytics --}}
                    <div class="lcc-section-card">
                        <div class="lcc-cat-header">
                            <div>
                                <h6 class="mb-0 fw-semibold"><i class="icon-chart-bar text-primary me-2"></i>{{ ($settings['custom_analytics_title'] ?? '') !== '' ? $settings['custom_analytics_title'] : $defaultTexts['analytics_title'] }}</h6>
                                <div class="text-muted small mt-1">{{ ($settings['custom_analytics_desc'] ?? '') !== '' ? $settings['custom_analytics_desc'] : $defaultTexts['analytics_desc'] }}</div>
                            </div>
                            @if($analyticsActiveCount > 0)
                                <span class="lcc-pill lcc-pill--ok"><i class="icon-check-circle"></i>{{ trans('lavero-admin::cookie-consent.auto_enabled_badge') }}</span>
                            @endif
                        </div>

                        <div class="mb-3">
                            <div class="small fw-semibold mb-2">{{ trans('lavero-admin::cookie-consent.detected_integrations') }}</div>
                            @if(!empty($analyticsProviders))
                                @foreach($analyticsProviders as $provider)
                                    @php $displayServices = !empty($provider['admin_services']) ? $provider['admin_services'] : ($provider['services'] ?? []); @endphp
                                    <div class="lcc-provider-box {{ !empty($provider['is_active']) ? '' : 'lcc-provider-box--empty' }}">
                                        <div class="d-flex flex-wrap align-items-start justify-content-between gap-2">
                                            <div>
                                                <div class="fw-semibold d-flex flex-wrap align-items-center gap-2">
                                                    <span>{{ $provider['name'] }}</span>
                                                    @if(!empty($provider['is_active']))
                                                        <span class="lcc-pill lcc-pill--ok" style="padding:2px 8px;font-size:0.72rem;">
                                                            <i class="icon-check"></i>{{ trans('lavero-admin::cookie-consent.status_active') }}
                                                        </span>
                                                    @endif
                                                    <span class="lcc-pill {{ !empty($provider['respecting_consent']) ? 'lcc-pill--info' : 'lcc-pill--muted' }}" style="padding:2px 8px;font-size:0.72rem;">
                                                        {{ !empty($provider['respecting_consent']) ? trans('lavero-admin::cookie-consent.respecting_consent_yes') : trans('lavero-admin::cookie-consent.respecting_consent_no') }}
                                                    </span>
                                                </div>
                                                @if(!empty($provider['description']))
                                                    <div class="text-muted small mt-1">{{ $provider['description'] }}</div>
                                                @endif
                                                @if(!empty($displayServices))
                                                    <div class="small mt-2 d-flex flex-wrap align-items-center gap-1">
                                                        <span class="text-muted me-1">{{ trans('lavero-admin::cookie-consent.active_services_label') }}:</span>
                                                        @foreach($displayServices as $service)
                                                            <span class="lcc-service-badge">{{ $service }}</span>
                                                        @endforeach
                                                    </div>
                                                    <div class="text-muted" style="font-size:0.76rem;margin-top:0.35rem;">
                                                        <i class="icon-shield me-1"></i>{{ trans('lavero-admin::cookie-consent.public_ids_hidden_note') }}
                                                    </div>
                                                @endif
                                            </div>
                                            @if(!empty($provider['settings_url']))
                                                <a href="{{ $provider['settings_url'] }}" class="btn btn-sm btn-outline-secondary text-nowrap">
                                                    <i class="icon-cog me-1"></i>{{ trans('lavero-admin::cookie-consent.open_settings') }}
                                                </a>
                                            @endif
                                        </div>
                                    </div>
                                @endforeach
                            @else
                                <div class="lcc-provider-box lcc-provider-box--empty small text-muted">
                                    <i class="icon-info-circle me-1"></i>{{ trans('lavero-admin::cookie-consent.no_analytics_providers') }}
                                </div>
                            @endif
                        </div>

                        <div class="d-flex flex-column gap-2 mb-3">
                            <div class="form-check form-switch mb-0">
                                <input class="form-check-input" type="checkbox" name="show_analytics_category" id="lcc_show_analytics" value="1" {{ ($settings['show_analytics_category'] ?? '1') === '1' ? 'checked' : '' }}>
                                <label class="form-check-label" for="lcc_show_analytics">{{ trans('lavero-admin::cookie-consent.show_analytics_category') }}</label>
                            </div>
                            <div class="form-check form-switch mb-0">
                                <input class="form-check-input" type="checkbox" name="analytics_default_enabled" id="lcc_analytics_default_enabled" value="1" {{ ($settings['analytics_default_enabled'] ?? '0') === '1' ? 'checked' : '' }}>
                                <label class="form-check-label" for="lcc_analytics_default_enabled">{{ trans('lavero-admin::cookie-consent.default_enabled_category') }}</label>
                                <div class="form-text">{{ trans('lavero-admin::cookie-consent.analytics_default_enabled_help') }}</div>
                            </div>
                        </div>

                        <details class="lcc-details">
                            <summary><span><i class="icon-code me-2 text-muted"></i>{{ trans('lavero-admin::cookie-consent.analytics_scripts_summary') }}</span></summary>
                            <div class="lcc-details-body">
                                <div class="mb-3">
                                    <label class="form-label small fw-semibold" for="lcc_analytics_head">{{ trans('lavero-admin::cookie-consent.scripts_head_label') }}</label>
                                    <textarea name="analytics_head_code" id="lcc_analytics_head" rows="4" class="form-control font-monospace small" placeholder="<script>...</script>">{{ $settings['analytics_head_code'] ?? '' }}</textarea>
                                </div>
                                <div>
                                    <label class="form-label small fw-semibold" for="lcc_analytics_body">{{ trans('lavero-admin::cookie-consent.scripts_body_label') }}</label>
                                    <textarea name="analytics_body_code" id="lcc_analytics_body" rows="3" class="form-control font-monospace small" placeholder="<noscript>...</noscript>">{{ $settings['analytics_body_code'] ?? '' }}</textarea>
                                </div>
                            </div>
                        </details>
                    </div>

                    {{-- Advertising --}}
                    <div class="lcc-section-card">
                        <div class="lcc-cat-header">
                            <div>
                                <h6 class="mb-0 fw-semibold"><i class="icon-globe text-warning me-2"></i>{{ ($settings['custom_advertising_title'] ?? '') !== '' ? $settings['custom_advertising_title'] : $defaultTexts['advertising_title'] }}</h6>
                                <div class="text-muted small mt-1">{{ ($settings['custom_advertising_desc'] ?? '') !== '' ? $settings['custom_advertising_desc'] : $defaultTexts['advertising_desc'] }}</div>
                            </div>
                        </div>

                        <div class="d-flex flex-column gap-2 mb-3">
                            <div class="form-check form-switch mb-0">
                                <input class="form-check-input" type="checkbox" name="show_advertising_category" id="lcc_show_ads" value="1" {{ ($settings['show_advertising_category'] ?? '0') === '1' ? 'checked' : '' }}>
                                <label class="form-check-label" for="lcc_show_ads">{{ trans('lavero-admin::cookie-consent.show_advertising_category') }}</label>
                            </div>
                            <div class="form-check form-switch mb-0">
                                <input class="form-check-input" type="checkbox" name="advertising_default_enabled" id="lcc_advertising_default_enabled" value="1" {{ ($settings['advertising_default_enabled'] ?? '0') === '1' ? 'checked' : '' }}>
                                <label class="form-check-label" for="lcc_advertising_default_enabled">{{ trans('lavero-admin::cookie-consent.default_enabled_category') }}</label>
                                <div class="form-text">{{ trans('lavero-admin::cookie-consent.advertising_default_enabled_help') }}</div>
                            </div>
                        </div>

                        <details class="lcc-details">
                            <summary><span><i class="icon-code me-2 text-muted"></i>{{ trans('lavero-admin::cookie-consent.advertising_scripts_summary') }}</span></summary>
                            <div class="lcc-details-body">
                                <div class="mb-3">
                                    <label class="form-label small fw-semibold" for="lcc_ads_head">{{ trans('lavero-admin::cookie-consent.scripts_head_label') }}</label>
                                    <textarea name="advertising_head_code" id="lcc_ads_head" rows="4" class="form-control font-monospace small" placeholder="<script>...</script>">{{ $settings['advertising_head_code'] ?? '' }}</textarea>
                                </div>
                                <div>
                                    <label class="form-label small fw-semibold" for="lcc_ads_body">{{ trans('lavero-admin::cookie-consent.scripts_body_label') }}</label>
                                    <textarea name="advertising_body_code" id="lcc_ads_body" rows="3" class="form-control font-monospace small" placeholder="<noscript>...</noscript>">{{ $settings['advertising_body_code'] ?? '' }}</textarea>
                                </div>
                            </div>
                        </details>
                    </div>

                    {{-- Custom Categories --}}
                    <div class="lcc-section-card">
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                            <div>
                                <h6 class="mb-0 fw-semibold">{{ trans('lavero-admin::cookie-consent.custom_categories_title') }}</h6>
                                <div class="text-muted small">{{ trans('lavero-admin::cookie-consent.custom_categories_desc') }}</div>
                            </div>
                            <button type="button" class="btn btn-sm btn-outline-primary text-nowrap" id="lcc-add-custom-cat">
                                <i class="icon-plus me-1"></i>{{ trans('lavero-admin::cookie-consent.add_category') }}
                            </button>
                        </div>

                        <div id="lcc-custom-categories-list">
                            @foreach($customCategories as $idx => $cat)
                                @php
                                    $patternsVal = is_array($cat['cookie_patterns'] ?? null)
                                        ? implode("\n", $cat['cookie_patterns'])
                                        : (string) ($cat['cookie_patterns'] ?? '');
                                @endphp
                                <div class="lcc-custom-row" data-lcc-row>
                                    <div class="row g-2 align-items-end mb-2">
                                        <div class="col-12 col-sm-4 col-md-3">
                                            <label class="form-label small fw-semibold">{{ trans('lavero-admin::cookie-consent.cat_key') }}</label>
                                            <input type="text" class="form-control form-control-sm font-monospace" name="custom_categories[{{ $idx }}][key]" value="{{ $cat['key'] ?? '' }}" placeholder="functional">
                                        </div>
                                        <div class="col-12 col-sm-5 col-md-7">
                                            <label class="form-label small fw-semibold">{{ trans('lavero-admin::cookie-consent.cat_title') }}@if($multilingualEnabled)<span class="lcc-locale-badge" data-lcc-locale-badge>{{ strtoupper($defaultLocale) }}</span>@endif</label>
                                            <input type="text" class="form-control form-control-sm" name="custom_categories[{{ $idx }}][title]" value="{{ $multilingualEnabled ? ($cat['translations'][$defaultLocale]['title'] ?? $cat['title'] ?? '') : ($cat['title'] ?? '') }}" data-lcc-cat-trans="title">
                                        </div>
                                        <div class="col-12 col-sm-3 col-md-2 text-sm-end">
                                            <button type="button" class="btn btn-sm btn-outline-danger" data-lcc-remove-row>
                                                <i class="icon-trash me-1"></i>{{ trans('lavero-admin::cookie-consent.cat_remove') }}
                                            </button>
                                        </div>
                                    </div>
                                    <div class="d-flex flex-wrap gap-3 mb-2 pt-1">
                                        <div class="form-check form-switch mb-0">
                                            <input class="form-check-input" type="checkbox" id="lcc_cat_enabled_{{ $idx }}" name="custom_categories[{{ $idx }}][enabled]" value="1" {{ (!isset($cat['enabled']) || !empty($cat['enabled'])) ? 'checked' : '' }}>
                                            <label class="form-check-label small" for="lcc_cat_enabled_{{ $idx }}">{{ trans('lavero-admin::cookie-consent.cat_enabled') }}</label>
                                        </div>
                                        <div class="form-check form-switch mb-0">
                                            <input class="form-check-input" type="checkbox" id="lcc_cat_default_{{ $idx }}" name="custom_categories[{{ $idx }}][default_enabled]" value="1" {{ !empty($cat['default_enabled']) ? 'checked' : '' }}>
                                            <label class="form-check-label small" for="lcc_cat_default_{{ $idx }}">{{ trans('lavero-admin::cookie-consent.cat_default_enabled') }}</label>
                                        </div>
                                    </div>
                                    <div class="row g-2">
                                        <div class="col-12 col-md-6">
                                            <label class="form-label small">{{ trans('lavero-admin::cookie-consent.cat_description') }}@if($multilingualEnabled)<span class="lcc-locale-badge" data-lcc-locale-badge>{{ strtoupper($defaultLocale) }}</span>@endif</label>
                                            <input type="text" class="form-control form-control-sm" name="custom_categories[{{ $idx }}][description]" value="{{ $multilingualEnabled ? ($cat['translations'][$defaultLocale]['description'] ?? $cat['description'] ?? '') : ($cat['description'] ?? '') }}" data-lcc-cat-trans="description">
                                        </div>
                                        <div class="col-12 col-md-6">
                                            <label class="form-label small">{{ trans('lavero-admin::cookie-consent.cat_patterns') }}</label>
                                            <input type="text" class="form-control form-control-sm font-monospace" name="custom_categories[{{ $idx }}][cookie_patterns]" value="{{ str_replace("\n", ', ', $patternsVal) }}" placeholder="^chat_, ^widget_">
                                        </div>
                                        <div class="col-12 col-md-6">
                                            <label class="form-label small">{{ trans('lavero-admin::cookie-consent.scripts_head_label') }}</label>
                                            <textarea class="form-control form-control-sm font-monospace" rows="2" name="custom_categories[{{ $idx }}][head_code]">{{ $cat['head_code'] ?? '' }}</textarea>
                                        </div>
                                        <div class="col-12 col-md-6">
                                            <label class="form-label small">{{ trans('lavero-admin::cookie-consent.scripts_body_label') }}</label>
                                            <textarea class="form-control form-control-sm font-monospace" rows="2" name="custom_categories[{{ $idx }}][body_code]">{{ $cat['body_code'] ?? '' }}</textarea>
                                        </div>
                                    </div>
                                    @if($multilingualEnabled)
                                        <div class="d-none" data-lcc-cat-store>
                                            @foreach($contentLocales as $code => $meta)
                                                <input type="hidden" name="custom_categories[{{ $idx }}][translations][{{ $code }}][title]" value="{{ $cat['translations'][$code]['title'] ?? '' }}" data-lcc-cat-store-locale="{{ $code }}" data-lcc-cat-store-field="title">
                                                <input type="hidden" name="custom_categories[{{ $idx }}][translations][{{ $code }}][description]" value="{{ $cat['translations'][$code]['description'] ?? '' }}" data-lcc-cat-store-locale="{{ $code }}" data-lcc-cat-store-field="description">
                                            @endforeach
                                        </div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>

                {{-- TAB 4: Texts & Snippets --}}
                <div class="tab-pane fade" id="lcc-tab-texts" role="tabpanel">
                    <div class="lcc-section-card">
                        <p class="text-muted small mb-3">
                            {{ trans('lavero-admin::cookie-consent.texts_override_hint') }}
                            @if($multilingualEnabled)
                                {{ trans('lavero-admin::cookie-consent.translations_hint') }}
                            @endif
                        </p>
                        <div class="row g-3">
                            <div class="col-12">
                                <label class="form-label small fw-semibold" for="lcc_custom_message">{{ trans('lavero-admin::cookie-consent.text_message') }}@if($multilingualEnabled)<span class="lcc-locale-badge" data-lcc-locale-badge>{{ strtoupper($defaultLocale) }}</span>@endif</label>
                                <textarea name="custom_message" id="lcc_custom_message" rows="2" class="form-control" placeholder="{{ $activeDefaultTexts['message'] }}" data-lcc-trans-field="custom_message" data-lcc-placeholder-key="message">{{ $initialValues['custom_message'] ?? '' }}</textarea>
                            </div>
                            <div class="col-12 col-md-4">
                                <label class="form-label small fw-semibold" for="lcc_custom_privacy_label">{{ trans('lavero-admin::cookie-consent.text_privacy_link') }}@if($multilingualEnabled)<span class="lcc-locale-badge" data-lcc-locale-badge>{{ strtoupper($defaultLocale) }}</span>@endif</label>
                                <input type="text" name="custom_privacy_label" id="lcc_custom_privacy_label" class="form-control" placeholder="{{ $activeDefaultTexts['privacy_link'] }}" value="{{ $initialValues['custom_privacy_label'] ?? '' }}" data-lcc-trans-field="custom_privacy_label" data-lcc-placeholder-key="privacy_link">
                            </div>
                            <div class="col-12 col-md-4">
                                <label class="form-label small fw-semibold" for="lcc_custom_accept_label">{{ trans('lavero-admin::cookie-consent.text_accept_label') }}@if($multilingualEnabled)<span class="lcc-locale-badge" data-lcc-locale-badge>{{ strtoupper($defaultLocale) }}</span>@endif</label>
                                <input type="text" name="custom_accept_label" id="lcc_custom_accept_label" class="form-control" placeholder="{{ $activeDefaultTexts['accept_all'] }}" value="{{ $initialValues['custom_accept_label'] ?? '' }}" data-lcc-trans-field="custom_accept_label" data-lcc-placeholder-key="accept_all">
                            </div>
                            <div class="col-12 col-md-4">
                                <label class="form-label small fw-semibold" for="lcc_custom_reject_label">{{ trans('lavero-admin::cookie-consent.text_reject_label') }}@if($multilingualEnabled)<span class="lcc-locale-badge" data-lcc-locale-badge>{{ strtoupper($defaultLocale) }}</span>@endif</label>
                                <input type="text" name="custom_reject_label" id="lcc_custom_reject_label" class="form-control" placeholder="{{ $activeDefaultTexts['reject_optional'] }}" value="{{ $initialValues['custom_reject_label'] ?? '' }}" data-lcc-trans-field="custom_reject_label" data-lcc-placeholder-key="reject_optional">
                            </div>
                            <div class="col-12 col-md-3">
                                <label class="form-label small fw-semibold" for="lcc_custom_customize_label">{{ trans('lavero-admin::cookie-consent.text_customize_label') }}@if($multilingualEnabled)<span class="lcc-locale-badge" data-lcc-locale-badge>{{ strtoupper($defaultLocale) }}</span>@endif</label>
                                <input type="text" name="custom_customize_label" id="lcc_custom_customize_label" class="form-control" placeholder="{{ $activeDefaultTexts['customize'] }}" value="{{ $initialValues['custom_customize_label'] ?? '' }}" data-lcc-trans-field="custom_customize_label" data-lcc-placeholder-key="customize">
                            </div>
                            <div class="col-12 col-md-3">
                                <label class="form-label small fw-semibold" for="lcc_custom_hide_label">{{ trans('lavero-admin::cookie-consent.text_hide_label') }}@if($multilingualEnabled)<span class="lcc-locale-badge" data-lcc-locale-badge>{{ strtoupper($defaultLocale) }}</span>@endif</label>
                                <input type="text" name="custom_hide_label" id="lcc_custom_hide_label" class="form-control" placeholder="{{ $activeDefaultTexts['hide_settings'] }}" value="{{ $initialValues['custom_hide_label'] ?? '' }}" data-lcc-trans-field="custom_hide_label" data-lcc-placeholder-key="hide_settings">
                            </div>
                            <div class="col-12 col-md-3">
                                <label class="form-label small fw-semibold" for="lcc_custom_save_label">{{ trans('lavero-admin::cookie-consent.text_save_label') }}@if($multilingualEnabled)<span class="lcc-locale-badge" data-lcc-locale-badge>{{ strtoupper($defaultLocale) }}</span>@endif</label>
                                <input type="text" name="custom_save_label" id="lcc_custom_save_label" class="form-control" placeholder="{{ $activeDefaultTexts['save'] }}" value="{{ $initialValues['custom_save_label'] ?? '' }}" data-lcc-trans-field="custom_save_label" data-lcc-placeholder-key="save">
                            </div>
                            <div class="col-12 col-md-3">
                                <label class="form-label small fw-semibold" for="lcc_custom_trigger_label">{{ trans('lavero-admin::cookie-consent.text_trigger_label') }}@if($multilingualEnabled)<span class="lcc-locale-badge" data-lcc-locale-badge>{{ strtoupper($defaultLocale) }}</span>@endif</label>
                                <input type="text" name="custom_trigger_label" id="lcc_custom_trigger_label" class="form-control" placeholder="{{ $activeDefaultTexts['manage_button'] }}" value="{{ $initialValues['custom_trigger_label'] ?? '' }}" data-lcc-trans-field="custom_trigger_label" data-lcc-placeholder-key="manage_button">
                            </div>
                        </div>

                        <hr class="my-3">
                        <h6 class="small fw-semibold mb-3">{{ trans('lavero-admin::cookie-consent.category_texts_title') }}</h6>
                        <div class="row g-3">
                            <div class="col-12 col-md-4">
                                <label class="form-label small" for="lcc_nec_t">{{ $defaultTexts['necessary_title'] }}@if($multilingualEnabled)<span class="lcc-locale-badge" data-lcc-locale-badge>{{ strtoupper($defaultLocale) }}</span>@endif</label>
                                <input type="text" name="custom_necessary_title" id="lcc_nec_t" class="form-control form-control-sm mb-2" placeholder="{{ $activeDefaultTexts['necessary_title'] }}" value="{{ $initialValues['custom_necessary_title'] ?? '' }}" data-lcc-trans-field="custom_necessary_title" data-lcc-placeholder-key="necessary_title">
                                <textarea name="custom_necessary_desc" id="lcc_nec_d" rows="2" class="form-control form-control-sm" placeholder="{{ $activeDefaultTexts['necessary_desc'] }}" data-lcc-trans-field="custom_necessary_desc" data-lcc-placeholder-key="necessary_desc">{{ $initialValues['custom_necessary_desc'] ?? '' }}</textarea>
                            </div>
                            <div class="col-12 col-md-4">
                                <label class="form-label small" for="lcc_anl_t">{{ $defaultTexts['analytics_title'] }}@if($multilingualEnabled)<span class="lcc-locale-badge" data-lcc-locale-badge>{{ strtoupper($defaultLocale) }}</span>@endif</label>
                                <input type="text" name="custom_analytics_title" id="lcc_anl_t" class="form-control form-control-sm mb-2" placeholder="{{ $activeDefaultTexts['analytics_title'] }}" value="{{ $initialValues['custom_analytics_title'] ?? '' }}" data-lcc-trans-field="custom_analytics_title" data-lcc-placeholder-key="analytics_title">
                                <textarea name="custom_analytics_desc" id="lcc_anl_d" rows="2" class="form-control form-control-sm" placeholder="{{ $activeDefaultTexts['analytics_desc'] }}" data-lcc-trans-field="custom_analytics_desc" data-lcc-placeholder-key="analytics_desc">{{ $initialValues['custom_analytics_desc'] ?? '' }}</textarea>
                            </div>
                            <div class="col-12 col-md-4">
                                <label class="form-label small" for="lcc_ads_t">{{ $defaultTexts['advertising_title'] }}@if($multilingualEnabled)<span class="lcc-locale-badge" data-lcc-locale-badge>{{ strtoupper($defaultLocale) }}</span>@endif</label>
                                <input type="text" name="custom_advertising_title" id="lcc_ads_t" class="form-control form-control-sm mb-2" placeholder="{{ $activeDefaultTexts['advertising_title'] }}" value="{{ $initialValues['custom_advertising_title'] ?? '' }}" data-lcc-trans-field="custom_advertising_title" data-lcc-placeholder-key="advertising_title">
                                <textarea name="custom_advertising_desc" id="lcc_ads_d" rows="2" class="form-control form-control-sm" placeholder="{{ $activeDefaultTexts['advertising_desc'] }}" data-lcc-trans-field="custom_advertising_desc" data-lcc-placeholder-key="advertising_desc">{{ $initialValues['custom_advertising_desc'] ?? '' }}</textarea>
                            </div>
                        </div>
                    </div>

                    <div class="lcc-section-card">
                        <h6 class="fw-semibold mb-3">{{ trans('lavero-admin::cookie-consent.snippets_title') }}</h6>

                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="small fw-semibold">{{ trans('lavero-admin::cookie-consent.snippets_blade') }}</span>
                            <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2" style="font-size:0.78rem;" data-lcc-copy="#lcc-snip-blade"><i class="icon-copy me-1"></i>{{ trans('lavero-admin::cookie-consent.copy') }}</button>
                        </div>
                        <div class="lcc-code-block"><pre id="lcc-snip-blade">&lt;head&gt;
    @@cookieConsentHead
&lt;/head&gt;
&lt;body&gt;
    @@cookieConsentBody
    &lt;footer&gt;
        @@cookieSettingsButton
    &lt;/footer&gt;
    @@cookieBanner
&lt;/body&gt;</pre></div>

                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="small fw-semibold">{{ trans('lavero-admin::cookie-consent.snippets_php') }}</span>
                            <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2" style="font-size:0.78rem;" data-lcc-copy="#lcc-snip-php"><i class="icon-copy me-1"></i>{{ trans('lavero-admin::cookie-consent.copy') }}</button>
                        </div>
                        <div class="lcc-code-block"><pre id="lcc-snip-php">use LaveroAdmin\Admin\Facades\CookieConsent;

if (CookieConsent::allowsAnalytics()) {
    // Load analytics code
}
$state = CookieConsent::parse(); // ['decided' =&gt; bool, 'necessary' =&gt; true, 'analytics' =&gt; bool, ...]</pre></div>

                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="small fw-semibold">{{ trans('lavero-admin::cookie-consent.snippets_js') }}</span>
                            <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2" style="font-size:0.78rem;" data-lcc-copy="#lcc-snip-js"><i class="icon-copy me-1"></i>{{ trans('lavero-admin::cookie-consent.copy') }}</button>
                        </div>
                        <div class="lcc-code-block"><pre id="lcc-snip-js">window.addEventListener('cookie-consent-updated', function (e) {
    console.log('Consent updated:', e.detail);
});
window.LaveroCookieConsent.open(true); // Re-open settings panel</pre></div>

                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="small fw-semibold">{{ trans('lavero-admin::cookie-consent.snippets_encrypt') }}</span>
                            <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2" style="font-size:0.78rem;" data-lcc-copy="#lcc-snip-enc"><i class="icon-copy me-1"></i>{{ trans('lavero-admin::cookie-consent.copy') }}</button>
                        </div>
                        <div class="lcc-code-block mb-0"><pre id="lcc-snip-enc">protected $except = [
    '{{ $cookieName }}',
];</pre></div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card-footer d-flex justify-content-end gap-2">
            <button type="submit" class="btn btn-primary" {{ !$tableExists ? 'disabled' : '' }}>
                <i class="icon-save me-1"></i>{{ trans('lavero-admin::cookie-consent.save_settings') }}
            </button>
        </div>
    </form>
</div>

<template id="lcc-custom-row-tpl">
    <div class="lcc-custom-row" data-lcc-row>
        <div class="row g-2 align-items-end mb-2">
            <div class="col-12 col-sm-4 col-md-3">
                <label class="form-label small fw-semibold">{{ trans('lavero-admin::cookie-consent.cat_key') }}</label>
                <input type="text" class="form-control form-control-sm font-monospace" name="custom_categories[__IDX__][key]" placeholder="functional">
            </div>
            <div class="col-12 col-sm-5 col-md-7">
                <label class="form-label small fw-semibold">{{ trans('lavero-admin::cookie-consent.cat_title') }}@if($multilingualEnabled)<span class="lcc-locale-badge" data-lcc-locale-badge>{{ strtoupper($defaultLocale) }}</span>@endif</label>
                <input type="text" class="form-control form-control-sm" name="custom_categories[__IDX__][title]" placeholder="Functional" data-lcc-cat-trans="title">
            </div>
            <div class="col-12 col-sm-3 col-md-2 text-sm-end">
                <button type="button" class="btn btn-sm btn-outline-danger" data-lcc-remove-row>
                    <i class="icon-trash me-1"></i>{{ trans('lavero-admin::cookie-consent.cat_remove') }}
                </button>
            </div>
        </div>
        <div class="d-flex flex-wrap gap-3 mb-2 pt-1">
            <div class="form-check form-switch mb-0">
                <input class="form-check-input" type="checkbox" id="lcc_cat_enabled___IDX__" name="custom_categories[__IDX__][enabled]" value="1" checked>
                <label class="form-check-label small" for="lcc_cat_enabled___IDX__">{{ trans('lavero-admin::cookie-consent.cat_enabled') }}</label>
            </div>
            <div class="form-check form-switch mb-0">
                <input class="form-check-input" type="checkbox" id="lcc_cat_default___IDX__" name="custom_categories[__IDX__][default_enabled]" value="1">
                <label class="form-check-label small" for="lcc_cat_default___IDX__">{{ trans('lavero-admin::cookie-consent.cat_default_enabled') }}</label>
            </div>
        </div>
        <div class="row g-2">
            <div class="col-12 col-md-6">
                <label class="form-label small">{{ trans('lavero-admin::cookie-consent.cat_description') }}@if($multilingualEnabled)<span class="lcc-locale-badge" data-lcc-locale-badge>{{ strtoupper($defaultLocale) }}</span>@endif</label>
                <input type="text" class="form-control form-control-sm" name="custom_categories[__IDX__][description]" data-lcc-cat-trans="description">
            </div>
            <div class="col-12 col-md-6">
                <label class="form-label small">{{ trans('lavero-admin::cookie-consent.cat_patterns') }}</label>
                <input type="text" class="form-control form-control-sm font-monospace" name="custom_categories[__IDX__][cookie_patterns]" placeholder="^chat_, ^widget_">
            </div>
            <div class="col-12 col-md-6">
                <label class="form-label small">{{ trans('lavero-admin::cookie-consent.scripts_head_label') }}</label>
                <textarea class="form-control form-control-sm font-monospace" rows="2" name="custom_categories[__IDX__][head_code]"></textarea>
            </div>
            <div class="col-12 col-md-6">
                <label class="form-label small">{{ trans('lavero-admin::cookie-consent.scripts_body_label') }}</label>
                <textarea class="form-control form-control-sm font-monospace" rows="2" name="custom_categories[__IDX__][body_code]"></textarea>
            </div>
        </div>
        @if($multilingualEnabled)
            <div class="d-none" data-lcc-cat-store>
                @foreach($contentLocales as $code => $meta)
                    <input type="hidden" name="custom_categories[__IDX__][translations][{{ $code }}][title]" value="" data-lcc-cat-store-locale="{{ $code }}" data-lcc-cat-store-field="title">
                    <input type="hidden" name="custom_categories[__IDX__][translations][{{ $code }}][description]" value="" data-lcc-cat-store-locale="{{ $code }}" data-lcc-cat-store-field="description">
                @endforeach
            </div>
        @endif
    </div>
</template>

<script data-exec-on-popstate>
(function () {
    function initCookieConsentAdmin() {
        var root = document.getElementById('lcc-settings-root');
        if (!root || root.getAttribute('data-lcc-initialized') === '1') {
            return;
        }
        root.setAttribute('data-lcc-initialized', '1');

        var stage = document.getElementById('lcc-preview-stage');
        var card = document.getElementById('lcc-preview-card');
        var posSelect = document.getElementById('lcc_position');
        var themeSelect = document.getElementById('lcc_theme');
        var shadowSelect = document.getElementById('lcc_shadow');
        var backdropCheck = document.getElementById('lcc_backdrop');
        var defaults = @json($activeDefaultTexts);
        var defaultTextsByLocale = @json($defaultTextsByLocale);
        var multilingualEnabled = @json($multilingualEnabled);
        var activeLocale = @json($defaultLocale);
        var localeOrder = @json($localeOrder);
        var localeNames = @json($localeNames);
        var totalTransFields = @json($totalTransFields);
        var langI18n = @json($langI18n);
        var hasAnalyticsProvider = @json($analyticsActiveCount > 0);
        var hasAdvertisingProvider = @json($advertisingActiveCount > 0);
        var copiedText = @json(trans('lavero-admin::cookie-consent.copied'));
        var copyText = @json(trans('lavero-admin::cookie-consent.copy'));

        function currentDefaults() {
            if (multilingualEnabled && defaultTextsByLocale && defaultTextsByLocale[activeLocale]) {
                return defaultTextsByLocale[activeLocale];
            }
            return defaults;
        }

        function getStoreInput(locale, field) {
            return root.querySelector('[data-lcc-store-locale="' + locale + '"][data-lcc-store-field="' + field + '"]');
        }

        function getCatStoreInput(row, locale, field) {
            return row.querySelector('[data-lcc-cat-store-locale="' + locale + '"][data-lcc-cat-store-field="' + field + '"]');
        }

        function flushVisibleToStore() {
            if (!multilingualEnabled) {
                return;
            }
            root.querySelectorAll('[data-lcc-trans-field]').forEach(function (inp) {
                var field = inp.getAttribute('data-lcc-trans-field');
                var storeInp = getStoreInput(activeLocale, field);
                if (storeInp) {
                    storeInp.value = inp.value;
                }
            });
            root.querySelectorAll('[data-lcc-row]').forEach(function (row) {
                row.querySelectorAll('[data-lcc-cat-trans]').forEach(function (inp) {
                    var field = inp.getAttribute('data-lcc-cat-trans');
                    var storeInp = getCatStoreInput(row, activeLocale, field);
                    if (storeInp) {
                        storeInp.value = inp.value;
                    }
                });
            });
        }

        function showLangNotice(text) {
            var notice = document.getElementById('lcc-lang-notice');
            if (!notice) {
                return;
            }
            if (!text) {
                notice.hidden = true;
                notice.textContent = '';
                return;
            }
            notice.textContent = text;
            notice.hidden = false;
        }

        function refreshLangStats() {
            if (!multilingualEnabled) {
                return;
            }
            var filledLocales = 0;
            var copyMenu = document.getElementById('lcc-copy-locale-menu');
            var copyItems = [];

            localeOrder.forEach(function (code) {
                var count = 0;
                root.querySelectorAll('[data-lcc-store-locale="' + code + '"]').forEach(function (inp) {
                    if ((inp.value || '').trim() !== '') {
                        count++;
                    }
                });
                if (count > 0) {
                    filledLocales++;
                }

                var btn = root.querySelector('[data-lcc-locale-btn="' + code + '"]');
                if (btn) {
                    btn.classList.toggle('is-filled', count >= totalTransFields);
                    btn.classList.toggle('is-partial', count > 0 && count < totalTransFields);
                    var cntEl = btn.querySelector('[data-lcc-locale-count]');
                    if (cntEl) {
                        cntEl.textContent = count + '/' + totalTransFields;
                    }
                }

                if (code !== activeLocale && count > 0) {
                    var label = langI18n.copy_from_locale.replace(':locale', code.toUpperCase());
                    if (localeNames[code]) {
                        label += ' (' + localeNames[code] + ')';
                    }
                    copyItems.push({ code: code, label: label + ' — ' + count + '/' + totalTransFields });
                }
            });

            var summaryEl = document.getElementById('lcc-lang-summary');
            if (summaryEl) {
                summaryEl.textContent = langI18n.filled_summary
                    .replace(':filled', String(filledLocales))
                    .replace(':total', String(localeOrder.length));
            }

            if (copyMenu) {
                copyMenu.textContent = '';
                if (!copyItems.length) {
                    var emptyLi = document.createElement('li');
                    emptyLi.className = 'dropdown-item-text text-muted small';
                    emptyLi.textContent = langI18n.no_source;
                    copyMenu.appendChild(emptyLi);
                } else {
                    copyItems.forEach(function (item) {
                        var li = document.createElement('li');
                        var btn = document.createElement('button');
                        btn.type = 'button';
                        btn.className = 'dropdown-item';
                        btn.setAttribute('data-lcc-copy-from', item.code);
                        btn.textContent = item.label;
                        li.appendChild(btn);
                        copyMenu.appendChild(li);
                    });
                }
            }
        }

        function loadLocaleIntoVisible(locale) {
            if (!multilingualEnabled) {
                return;
            }
            activeLocale = locale;
            var toolbar = document.getElementById('lcc-lang-toolbar');
            if (toolbar) {
                toolbar.setAttribute('data-active-locale', locale);
            }

            var locDefaults = currentDefaults();

            root.querySelectorAll('[data-lcc-locale-btn]').forEach(function (btn) {
                var isAct = btn.getAttribute('data-lcc-locale-btn') === locale;
                btn.classList.toggle('active', isAct);
                btn.setAttribute('aria-selected', isAct ? 'true' : 'false');
            });

            root.querySelectorAll('[data-lcc-locale-badge]').forEach(function (badge) {
                badge.textContent = locale.toUpperCase();
            });

            root.querySelectorAll('[data-lcc-trans-field]').forEach(function (inp) {
                var field = inp.getAttribute('data-lcc-trans-field');
                var storeInp = getStoreInput(locale, field);
                inp.value = storeInp ? storeInp.value : '';
                var phKey = inp.getAttribute('data-lcc-placeholder-key');
                if (phKey && locDefaults[phKey] !== undefined) {
                    inp.setAttribute('placeholder', locDefaults[phKey]);
                }
            });

            root.querySelectorAll('[data-lcc-row]').forEach(function (row) {
                row.querySelectorAll('[data-lcc-cat-trans]').forEach(function (inp) {
                    var field = inp.getAttribute('data-lcc-cat-trans');
                    var storeInp = getCatStoreInput(row, locale, field);
                    inp.value = storeInp ? storeInp.value : '';
                });
            });

            refreshLangStats();
            syncPreview();
        }

        function bindRangePair(rangeId, numId, labelId) {
            var r = document.getElementById(rangeId);
            var n = document.getElementById(numId);
            var lbl = document.getElementById(labelId);
            if (!r || !n) return;
            r.addEventListener('input', function () {
                n.value = r.value;
                if (lbl) lbl.textContent = r.value + 'px';
                syncPreview();
            });
            n.addEventListener('input', function () {
                r.value = n.value;
                if (lbl) lbl.textContent = n.value + 'px';
                syncPreview();
            });
        }

        function isHex(val) {
            return /^#([0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/.test((val || '').trim());
        }

        function syncPreview() {
            if (!stage || !card || !posSelect || !themeSelect) {
                return;
            }
            var pos = posSelect.value || 'bottom-center';
            stage.className = 'lcc-preview-stage';
            if (pos === 'bottom-left') stage.classList.add('lcc-preview-stage--left');
            else if (pos === 'bottom-right') stage.classList.add('lcc-preview-stage--right');
            else if (pos === 'top-bar') stage.classList.add('lcc-preview-stage--top');
            else if (pos === 'bottom-bar') stage.classList.add('lcc-preview-stage--bar');
            else stage.classList.add('lcc-preview-stage--center');

            if (backdropCheck && backdropCheck.checked) {
                stage.classList.add('lcc-preview-stage--backdrop');
            }

            var theme = themeSelect.value || 'auto';
            var shadow = shadowSelect ? (shadowSelect.value || 'medium') : 'medium';
            card.className = 'lcc-preview-card lcc-preview-card--' + theme + ' lcc-preview-card--shadow-' + shadow;
            if (pos === 'bottom-bar') {
                card.classList.add('lcc-preview-card--bar');
            }

            var radiusInput = document.getElementById('lcc_border_radius');
            var btnRadiusInput = document.getElementById('lcc_button_radius');
            var widthInput = document.getElementById('lcc_max_width');
            card.style.setProperty('--lcc-prev-radius', (radiusInput ? radiusInput.value : 16) + 'px');
            card.style.setProperty('--lcc-prev-btn-radius', (btnRadiusInput ? btnRadiusInput.value : 9) + 'px');
            if (widthInput && pos !== 'bottom-bar') {
                var pct = Math.max(55, Math.min(100, Math.round((Number(widthInput.value || 680) / 760) * 100)));
                card.style.maxWidth = pct + '%';
            } else {
                card.style.maxWidth = '100%';
            }

            root.querySelectorAll('[data-lcc-color-var]').forEach(function (inp) {
                var cssVar = inp.getAttribute('data-lcc-color-var');
                var val = (inp.value || '').trim();
                if (cssVar) {
                    if (isHex(val)) card.style.setProperty(cssVar, val);
                    else card.style.removeProperty(cssVar);
                }
            });

            var msgInput = document.getElementById('lcc_custom_message');
            var privInput = document.getElementById('lcc_custom_privacy_label');
            var accInput = document.getElementById('lcc_custom_accept_label');
            var rejInput = document.getElementById('lcc_custom_reject_label');
            var custInput = document.getElementById('lcc_custom_customize_label');
            var privUrlInput = document.getElementById('lcc_privacy_url');

            var prevMsg = document.getElementById('lcc-prev-message');
            var prevPriv = document.getElementById('lcc-prev-privacy');
            var prevAcc = document.getElementById('lcc-prev-accept');
            var prevRej = document.getElementById('lcc-prev-reject');
            var prevCust = document.getElementById('lcc-prev-customize');

            var activeDefs = currentDefaults();
            if (prevMsg) prevMsg.textContent = (msgInput && msgInput.value.trim()) ? msgInput.value.trim() : activeDefs.message;
            if (prevPriv) {
                prevPriv.textContent = (privInput && privInput.value.trim()) ? privInput.value.trim() : activeDefs.privacy_link;
                prevPriv.style.display = (privUrlInput && privUrlInput.value.trim() === '') ? 'none' : 'inline';
            }
            if (prevAcc) prevAcc.textContent = (accInput && accInput.value.trim()) ? accInput.value.trim() : activeDefs.accept_all;
            if (prevRej) prevRej.textContent = (rejInput && rejInput.value.trim()) ? rejInput.value.trim() : activeDefs.reject_optional;
            if (prevCust) prevCust.textContent = (custInput && custInput.value.trim()) ? custInput.value.trim() : activeDefs.customize;

            var necTitleInput = document.getElementById('lcc_nec_t');
            var anlTitleInput = document.getElementById('lcc_anl_t');
            var adsTitleInput = document.getElementById('lcc_ads_t');
            var prevNecTitle = document.getElementById('lcc-prev-title-necessary');
            var prevAnlTitle = document.getElementById('lcc-prev-title-analytics');
            var prevAdsTitle = document.getElementById('lcc-prev-title-advertising');
            if (prevNecTitle) prevNecTitle.textContent = (necTitleInput && necTitleInput.value.trim()) ? necTitleInput.value.trim() : activeDefs.necessary_title;
            if (prevAnlTitle) prevAnlTitle.textContent = (anlTitleInput && anlTitleInput.value.trim()) ? anlTitleInput.value.trim() : activeDefs.analytics_title;
            if (prevAdsTitle) prevAdsTitle.textContent = (adsTitleInput && adsTitleInput.value.trim()) ? adsTitleInput.value.trim() : activeDefs.advertising_title;

            var showAnlCheck = document.getElementById('lcc_show_analytics');
            var anlDefaultCheck = document.getElementById('lcc_analytics_default_enabled');
            var anlHead = document.getElementById('lcc_analytics_head');
            var anlBody = document.getElementById('lcc_analytics_body');
            var anlVisible = hasAnalyticsProvider
                || Boolean(showAnlCheck && showAnlCheck.checked)
                || Boolean((anlHead && anlHead.value.trim()) || (anlBody && anlBody.value.trim()));
            var prevAnlRow = document.getElementById('lcc-prev-cat-analytics');
            var prevAnlSwitch = document.getElementById('lcc-prev-switch-analytics');
            if (prevAnlRow) prevAnlRow.hidden = !anlVisible;
            if (prevAnlSwitch) prevAnlSwitch.classList.toggle('on', Boolean(anlDefaultCheck && anlDefaultCheck.checked));

            var showAdsCheck = document.getElementById('lcc_show_ads');
            var adsDefaultCheck = document.getElementById('lcc_advertising_default_enabled');
            var adsHead = document.getElementById('lcc_ads_head');
            var adsBody = document.getElementById('lcc_ads_body');
            var adsVisible = hasAdvertisingProvider
                || Boolean(showAdsCheck && showAdsCheck.checked)
                || Boolean((adsHead && adsHead.value.trim()) || (adsBody && adsBody.value.trim()));
            var prevAdsRow = document.getElementById('lcc-prev-cat-advertising');
            var prevAdsSwitch = document.getElementById('lcc-prev-switch-advertising');
            if (prevAdsRow) prevAdsRow.hidden = !adsVisible;
            if (prevAdsSwitch) prevAdsSwitch.classList.toggle('on', Boolean(adsDefaultCheck && adsDefaultCheck.checked));
        }

        bindRangePair('lcc_max_width_range', 'lcc_max_width', 'lcc_max_width_val');
        bindRangePair('lcc_border_radius_range', 'lcc_border_radius', 'lcc_border_radius_val');
        bindRangePair('lcc_button_radius_range', 'lcc_button_radius', 'lcc_button_radius_val');

        root.querySelectorAll('[data-lcc-picker-for]').forEach(function (picker) {
            var targetId = picker.getAttribute('data-lcc-picker-for');
            var textInp = targetId ? document.getElementById(targetId) : null;
            if (!textInp) return;
            picker.addEventListener('input', function () {
                textInp.value = picker.value;
                syncPreview();
            });
            textInp.addEventListener('input', function () {
                if (/^#[0-9a-fA-F]{6}$/.test(textInp.value.trim())) {
                    picker.value = textInp.value.trim();
                }
                syncPreview();
            });
        });

        var resetColorsBtn = document.getElementById('lcc-reset-colors');
        if (resetColorsBtn) {
            resetColorsBtn.addEventListener('click', function () {
                root.querySelectorAll('[data-lcc-color-var]').forEach(function (inp) {
                    inp.value = '';
                });
                syncPreview();
            });
        }

        var toggleCatsBtn = document.getElementById('lcc-prev-toggle-cats');
        var prevCats = document.getElementById('lcc-prev-cats');
        if (toggleCatsBtn && prevCats) {
            toggleCatsBtn.addEventListener('click', function () {
                prevCats.hidden = !prevCats.hidden;
            });
        }

        var styleEnabledCheck = document.getElementById('lcc_style_enabled');
        var styleControlsWrap = document.getElementById('lcc-style-controls-wrap');
        var externalCssNote = document.getElementById('lcc-external-css-note');

        function syncStyleMode() {
            var enabled = !styleEnabledCheck || styleEnabledCheck.checked;
            if (styleControlsWrap) {
                styleControlsWrap.classList.toggle('lcc-styles-disabled', !enabled);
                styleControlsWrap.setAttribute('aria-disabled', enabled ? 'false' : 'true');
            }
            if (externalCssNote) {
                externalCssNote.hidden = enabled;
            }
        }

        if (styleEnabledCheck) {
            styleEnabledCheck.addEventListener('change', syncStyleMode);
        }
        syncStyleMode();

        root.addEventListener('input', function () {
            flushVisibleToStore();
            refreshLangStats();
            syncPreview();
        });
        root.addEventListener('change', function () {
            flushVisibleToStore();
            refreshLangStats();
            syncPreview();
        });
        var formEl = root.querySelector('form');
        if (formEl) {
            formEl.addEventListener('submit', flushVisibleToStore);
        }
        if (multilingualEnabled) {
            refreshLangStats();
        }
        syncPreview();

        var list = document.getElementById('lcc-custom-categories-list');
        var addBtn = document.getElementById('lcc-add-custom-cat');
        var tpl = document.getElementById('lcc-custom-row-tpl');
        var nextIdx = list ? list.querySelectorAll('[data-lcc-row]').length : 0;

        if (addBtn && list && tpl) {
            addBtn.addEventListener('click', function () {
                var html = tpl.innerHTML.replace(/__IDX__/g, String(nextIdx++));
                var wrapper = document.createElement('div');
                wrapper.innerHTML = html.trim();
                var newRow = wrapper.firstElementChild;
                if (newRow) {
                    if (multilingualEnabled) {
                        newRow.querySelectorAll('[data-lcc-locale-badge]').forEach(function (badge) {
                            badge.textContent = activeLocale.toUpperCase();
                        });
                    }
                    list.appendChild(newRow);
                }
            });
        }

        root.addEventListener('click', function (e) {
            var localeBtn = e.target.closest('[data-lcc-locale-btn]');
            if (localeBtn && multilingualEnabled) {
                var nextLocale = localeBtn.getAttribute('data-lcc-locale-btn');
                if (nextLocale && nextLocale !== activeLocale) {
                    flushVisibleToStore();
                    showLangNotice('');
                    loadLocaleIntoVisible(nextLocale);
                }
                return;
            }

            var copyFromBtn = e.target.closest('[data-lcc-copy-from]');
            if (copyFromBtn && multilingualEnabled) {
                var srcLocale = copyFromBtn.getAttribute('data-lcc-copy-from');
                if (!srcLocale || srcLocale === activeLocale) {
                    return;
                }
                flushVisibleToStore();
                var targetHasContent = false;
                root.querySelectorAll('[data-lcc-store-locale="' + activeLocale + '"]').forEach(function (inp) {
                    if ((inp.value || '').trim() !== '') {
                        targetHasContent = true;
                    }
                });
                if (targetHasContent) {
                    var confirmMsg = langI18n.copy_confirm
                        .replace(':source', srcLocale.toUpperCase())
                        .replace(':target', activeLocale.toUpperCase());
                    if (!window.confirm(confirmMsg)) {
                        return;
                    }
                }
                root.querySelectorAll('[data-lcc-store-locale="' + srcLocale + '"]').forEach(function (srcInp) {
                    var field = srcInp.getAttribute('data-lcc-store-field');
                    var dstInp = getStoreInput(activeLocale, field);
                    if (dstInp) {
                        dstInp.value = srcInp.value;
                    }
                });
                root.querySelectorAll('[data-lcc-row]').forEach(function (row) {
                    row.querySelectorAll('[data-lcc-cat-store-locale="' + srcLocale + '"]').forEach(function (srcInp) {
                        var field = srcInp.getAttribute('data-lcc-cat-store-field');
                        var dstInp = getCatStoreInput(row, activeLocale, field);
                        if (dstInp) {
                            dstInp.value = srcInp.value;
                        }
                    });
                });
                loadLocaleIntoVisible(activeLocale);
                showLangNotice(
                    langI18n.copied_notice
                        .replace(':source', srcLocale.toUpperCase())
                        .replace(':target', activeLocale.toUpperCase())
                );
                return;
            }

            var clearLocaleBtn = e.target.closest('#lcc-clear-locale-btn');
            if (clearLocaleBtn && multilingualEnabled) {
                var clearMsg = langI18n.clear_confirm.replace(':locale', activeLocale.toUpperCase());
                if (!window.confirm(clearMsg)) {
                    return;
                }
                root.querySelectorAll('[data-lcc-store-locale="' + activeLocale + '"]').forEach(function (inp) {
                    inp.value = '';
                });
                root.querySelectorAll('[data-lcc-row]').forEach(function (row) {
                    row.querySelectorAll('[data-lcc-cat-store-locale="' + activeLocale + '"]').forEach(function (inp) {
                        inp.value = '';
                    });
                });
                loadLocaleIntoVisible(activeLocale);
                showLangNotice('');
                return;
            }
            var clearColorBtn = e.target.closest('[data-lcc-clear-color]');
            if (clearColorBtn) {
                var cid = clearColorBtn.getAttribute('data-lcc-clear-color');
                var cinp = cid ? document.getElementById(cid) : null;
                if (cinp) {
                    cinp.value = '';
                    syncPreview();
                }
                return;
            }

            var removeBtn = e.target.closest('[data-lcc-remove-row]');
            if (removeBtn) {
                var row = removeBtn.closest('[data-lcc-row]');
                if (row) row.remove();
                return;
            }

            var copyBtn = e.target.closest('[data-lcc-copy]');
            if (copyBtn) {
                var sel = copyBtn.getAttribute('data-lcc-copy');
                var el = sel ? document.querySelector(sel) : null;
                if (!el) return;
                var text = el.textContent || '';
                if (navigator.clipboard && navigator.clipboard.writeText) {
                    navigator.clipboard.writeText(text).then(function () {
                        copyBtn.innerHTML = '<i class="icon-check me-1"></i>' + copiedText;
                        window.setTimeout(function () {
                            copyBtn.innerHTML = '<i class="icon-copy me-1"></i>' + copyText;
                        }, 1600);
                    });
                }
            }
        });
    }

    initCookieConsentAdmin();
    if (!window.__lccPjaxListener) {
        window.__lccPjaxListener = true;
        document.addEventListener('pjax:complete', initCookieConsentAdmin);
        document.addEventListener('pjax:end', initCookieConsentAdmin);
    }
})();
</script>
