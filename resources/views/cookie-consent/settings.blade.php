@php
    $isEnabled = ($settings['enabled'] ?? '1') === '1';
    $isAutoInject = ($settings['auto_inject'] ?? '1') === '1';
    $analyticsActiveCount = count(array_filter($analyticsProviders, static function ($p) {
        return !empty($p['is_active']);
    }));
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
        gap: 0.65rem;
        align-items: center;
    }

    .lcc-pill {
        display: inline-flex;
        align-items: center;
        gap: 0.4rem;
        padding: 0.35rem 0.75rem;
        border-radius: 999px;
        font-size: 0.8rem;
        font-weight: 600;
        border: 1px solid var(--border-color, rgba(0, 0, 0, 0.1));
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

    [data-bs-theme="dark"] .lcc-pill--ok {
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

    .lcc-section-card {
        border: 1px solid var(--border-color, rgba(0, 0, 0, 0.08));
        border-radius: 12px;
        background: var(--card-bg, #ffffff);
        padding: 1.15rem;
        margin-bottom: 1rem;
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
        border-color: var(--border-color, rgba(0, 0, 0, 0.16));
        background: rgba(100, 116, 139, 0.05);
    }

    .lcc-details {
        border: 1px solid var(--border-color, rgba(0, 0, 0, 0.1));
        border-radius: 10px;
        background: var(--body-bg, rgba(0, 0, 0, 0.015));
    }

    .lcc-details summary {
        padding: 0.65rem 0.9rem;
        cursor: pointer;
        font-weight: 600;
        font-size: 0.875rem;
        list-style: none;
    }

    .lcc-details summary::-webkit-details-marker {
        display: none;
    }

    .lcc-details-body {
        padding: 0.85rem 0.9rem 0.95rem;
        border-top: 1px solid var(--border-color, rgba(0, 0, 0, 0.08));
    }

    .lcc-preview-stage {
        border: 1px dashed var(--border-color, rgba(0, 0, 0, 0.18));
        border-radius: 12px;
        padding: 1.5rem 1rem;
        background: linear-gradient(135deg, rgba(148, 163, 184, 0.08), rgba(59, 130, 246, 0.05));
        display: flex;
        align-items: flex-end;
        min-height: 185px;
    }

    .lcc-preview-card {
        width: 100%;
        max-width: 560px;
        border-radius: 14px;
        padding: 14px 16px;
        border: 1px solid rgba(15, 23, 42, 0.12);
        background: #ffffff;
        color: #1e293b;
        box-shadow: 0 12px 28px rgba(15, 23, 42, 0.12);
        transition: all 0.2s ease;
    }

    .lcc-preview-stage--left { justify-content: flex-start; }
    .lcc-preview-stage--center { justify-content: center; }
    .lcc-preview-stage--right { justify-content: flex-end; }

    .lcc-preview-card--dark {
        background: #111827;
        color: #f8fafc;
        border-color: rgba(255, 255, 255, 0.15);
    }

    .lcc-preview-card--glass {
        background: rgba(255, 255, 255, 0.72);
        backdrop-filter: blur(12px);
    }

    [data-bs-theme="dark"] .lcc-preview-card--auto {
        background: #111827;
        color: #f8fafc;
        border-color: rgba(255, 255, 255, 0.15);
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
        border-radius: 8px;
        padding: 5px 11px;
        font-size: 12px;
        font-weight: 600;
        border: 1px solid rgba(100, 116, 139, 0.28);
        background: transparent;
        color: inherit;
    }

    .lcc-preview-btn--primary {
        background: #111827;
        color: #ffffff;
        border-color: #111827;
    }

    .lcc-preview-card--dark .lcc-preview-btn--primary {
        background: #facc15;
        color: #111827;
        border-color: #facc15;
    }

    [data-bs-theme="dark"] .lcc-preview-card--auto .lcc-preview-btn--primary {
        background: #facc15;
        color: #111827;
        border-color: #facc15;
    }

    .lcc-code-block {
        position: relative;
        background: rgba(15, 23, 42, 0.04);
        border: 1px solid var(--border-color, rgba(0, 0, 0, 0.1));
        border-radius: 10px;
        padding: 0.75rem 0.9rem;
        margin-bottom: 0.85rem;
    }

    [data-bs-theme="dark"] .lcc-code-block {
        background: rgba(0, 0, 0, 0.28);
    }

    .lcc-code-block pre {
        margin: 0;
        font-size: 0.8rem;
        white-space: pre-wrap;
        word-break: break-word;
    }

    .lcc-custom-row {
        border: 1px solid var(--border-color, rgba(0, 0, 0, 0.12));
        border-radius: 10px;
        padding: 1rem;
        margin-bottom: 0.85rem;
        background: var(--body-bg, rgba(0, 0, 0, 0.01));
    }

    @media (max-width: 767.98px) {
        .lcc-preview-stage {
            justify-content: center;
            padding: 1rem 0.75rem;
        }

        .lcc-section-card {
            padding: 0.95rem;
        }

        .lcc-nav-tabs {
            flex-wrap: nowrap;
            overflow-x: auto;
            white-space: nowrap;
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
        <span class="lcc-pill {{ $analyticsActiveCount > 0 ? 'lcc-pill--ok' : 'lcc-pill--muted' }}">
            <i class="icon-chart-bar"></i>
            {{ $analyticsActiveCount > 0 ? trans('lavero-admin::cookie-consent.status_analytics_connected') : trans('lavero-admin::cookie-consent.status_analytics_standby') }}
        </span>
        <span class="lcc-pill">
            <i class="icon-lock"></i>
            {{ trans('lavero-admin::cookie-consent.status_cookie_name') }}: <code>{{ $cookieName }}</code>
        </span>
    </div>

    <form method="POST" action="{{ route('admin.cookie-consent.save') }}" class="card">
        @csrf

        <div class="card-header pb-0 border-bottom-0">
            <ul class="nav nav-tabs card-header-tabs lcc-nav-tabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#lcc-tab-general" type="button" role="tab">
                        <i class="icon-sliders me-1"></i>{{ trans('lavero-admin::cookie-consent.tab_general') }}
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

        <div class="card-body">
            <div class="tab-content">
                {{-- TAB 1: General & Appearance --}}
                <div class="tab-pane fade show active" id="lcc-tab-general" role="tabpanel">
                    <div class="row g-3">
                        <div class="col-12 col-lg-7">
                            <div class="lcc-section-card">
                                <div class="d-flex flex-column gap-3">
                                    <div class="form-check form-switch mb-0">
                                        <input class="form-check-input" type="checkbox" name="enabled" id="lcc_enabled" value="1" @checked($isEnabled)>
                                        <label class="form-check-label fw-semibold" for="lcc_enabled">{{ trans('lavero-admin::cookie-consent.field_enabled') }}</label>
                                        <div class="form-text">{{ trans('lavero-admin::cookie-consent.field_enabled_help') }}</div>
                                    </div>
                                    <div class="form-check form-switch mb-0">
                                        <input class="form-check-input" type="checkbox" name="auto_inject" id="lcc_auto_inject" value="1" @checked($isAutoInject)>
                                        <label class="form-check-label fw-semibold" for="lcc_auto_inject">{{ trans('lavero-admin::cookie-consent.field_auto_inject') }}</label>
                                        <div class="form-text">{{ trans('lavero-admin::cookie-consent.field_auto_inject_help') }}</div>
                                    </div>
                                    <div class="form-check form-switch mb-0">
                                        <input class="form-check-input" type="checkbox" name="reload_on_change" id="lcc_reload" value="1" @checked(($settings['reload_on_change'] ?? '1') === '1')>
                                        <label class="form-check-label" for="lcc_reload">{{ trans('lavero-admin::cookie-consent.field_reload_on_change') }}</label>
                                        <div class="form-text">{{ trans('lavero-admin::cookie-consent.field_reload_on_change_help') }}</div>
                                    </div>
                                    <div class="form-check form-switch mb-0">
                                        <input class="form-check-input" type="checkbox" name="show_detected_services" id="lcc_show_services" value="1" @checked(($settings['show_detected_services'] ?? '1') === '1')>
                                        <label class="form-check-label" for="lcc_show_services">{{ trans('lavero-admin::cookie-consent.field_show_detected_services') }}</label>
                                        <div class="form-text">{{ trans('lavero-admin::cookie-consent.field_show_detected_help') }}</div>
                                    </div>
                                </div>
                            </div>

                            <div class="lcc-section-card">
                                <div class="row g-3">
                                    <div class="col-12 col-sm-6">
                                        <label class="form-label small fw-semibold" for="lcc_position">{{ trans('lavero-admin::cookie-consent.field_position') }}</label>
                                        <select name="position" id="lcc_position" class="form-select">
                                            <option value="bottom-center" @selected(($settings['position'] ?? 'bottom-center') === 'bottom-center')>{{ trans('lavero-admin::cookie-consent.pos_bottom_center') }}</option>
                                            <option value="bottom-left" @selected(($settings['position'] ?? '') === 'bottom-left')>{{ trans('lavero-admin::cookie-consent.pos_bottom_left') }}</option>
                                            <option value="bottom-right" @selected(($settings['position'] ?? '') === 'bottom-right')>{{ trans('lavero-admin::cookie-consent.pos_bottom_right') }}</option>
                                        </select>
                                    </div>
                                    <div class="col-12 col-sm-6">
                                        <label class="form-label small fw-semibold" for="lcc_theme">{{ trans('lavero-admin::cookie-consent.field_theme') }}</label>
                                        <select name="theme" id="lcc_theme" class="form-select">
                                            <option value="auto" @selected(($settings['theme'] ?? 'auto') === 'auto')>{{ trans('lavero-admin::cookie-consent.theme_auto') }}</option>
                                            <option value="light" @selected(($settings['theme'] ?? '') === 'light')>{{ trans('lavero-admin::cookie-consent.theme_light') }}</option>
                                            <option value="dark" @selected(($settings['theme'] ?? '') === 'dark')>{{ trans('lavero-admin::cookie-consent.theme_dark') }}</option>
                                            <option value="glass" @selected(($settings['theme'] ?? '') === 'glass')>{{ trans('lavero-admin::cookie-consent.theme_glass') }}</option>
                                        </select>
                                    </div>
                                    <div class="col-12 col-sm-4">
                                        <label class="form-label small fw-semibold" for="lcc_cookie_days">{{ trans('lavero-admin::cookie-consent.field_cookie_days') }}</label>
                                        <input type="number" min="1" max="730" name="cookie_days" id="lcc_cookie_days" class="form-control" value="{{ $settings['cookie_days'] ?? '365' }}">
                                    </div>
                                    <div class="col-12 col-sm-8">
                                        <label class="form-label small fw-semibold" for="lcc_privacy_url">{{ trans('lavero-admin::cookie-consent.field_privacy_url') }}</label>
                                        <input type="text" name="privacy_url" id="lcc_privacy_url" class="form-control" placeholder="/privacy" value="{{ $settings['privacy_url'] ?? '' }}">
                                        <div class="form-text">{{ trans('lavero-admin::cookie-consent.field_privacy_url_help') }}</div>
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label small fw-semibold" for="lcc_exclude_paths">{{ trans('lavero-admin::cookie-consent.field_exclude_paths') }}</label>
                                        <textarea name="exclude_paths" id="lcc_exclude_paths" rows="3" class="form-control font-monospace small">{{ $settings['exclude_paths'] ?? '' }}</textarea>
                                        <div class="form-text">{{ trans('lavero-admin::cookie-consent.field_exclude_paths_help') }}</div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-12 col-lg-5">
                            <div class="lcc-section-card h-100">
                                <div class="d-flex align-items-center gap-2 mb-1">
                                    <i class="icon-eye text-muted"></i>
                                    <h6 class="mb-0 fw-semibold">{{ trans('lavero-admin::cookie-consent.preview_title') }}</h6>
                                </div>
                                <p class="text-muted small mb-3">{{ trans('lavero-admin::cookie-consent.preview_hint') }}</p>

                                <div id="lcc-preview-stage" class="lcc-preview-stage lcc-preview-stage--center">
                                    <div id="lcc-preview-card" class="lcc-preview-card lcc-preview-card--auto">
                                        <div class="small mb-1">
                                            <span id="lcc-prev-message">{{ ($settings['custom_message'] ?? '') !== '' ? $settings['custom_message'] : $defaultTexts['message'] }}</span>
                                            <a href="#preview" class="fw-semibold text-decoration-underline ms-1" id="lcc-prev-privacy" style="color:inherit;" onclick="return false;">{{ ($settings['custom_privacy_label'] ?? '') !== '' ? $settings['custom_privacy_label'] : $defaultTexts['privacy_link'] }}</a>
                                        </div>
                                        <div class="lcc-preview-actions">
                                            <span class="lcc-preview-btn" id="lcc-prev-customize">{{ ($settings['custom_customize_label'] ?? '') !== '' ? $settings['custom_customize_label'] : $defaultTexts['customize'] }}</span>
                                            <div class="d-flex gap-1">
                                                <span class="lcc-preview-btn" id="lcc-prev-reject">{{ ($settings['custom_reject_label'] ?? '') !== '' ? $settings['custom_reject_label'] : $defaultTexts['reject_optional'] }}</span>
                                                <span class="lcc-preview-btn lcc-preview-btn--primary" id="lcc-prev-accept">{{ ($settings['custom_accept_label'] ?? '') !== '' ? $settings['custom_accept_label'] : $defaultTexts['accept_all'] }}</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- TAB 2: Categories & Integrations --}}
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
                                                @if(!empty($provider['services']))
                                                    <div class="small mt-2">
                                                        <span class="text-muted">{{ trans('lavero-admin::cookie-consent.active_services_label') }}:</span>
                                                        @foreach($provider['services'] as $service)
                                                            <span class="badge bg-success-subtle text-success border border-success-subtle ms-1">{{ $service }}</span>
                                                        @endforeach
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

                        <div class="form-check form-switch mb-3">
                            <input class="form-check-input" type="checkbox" name="show_analytics_category" id="lcc_show_analytics" value="1" @checked(($settings['show_analytics_category'] ?? '1') === '1')>
                            <label class="form-check-label" for="lcc_show_analytics">{{ trans('lavero-admin::cookie-consent.show_analytics_category') }}</label>
                        </div>

                        <details class="lcc-details">
                            <summary><i class="icon-code me-2 text-muted"></i>{{ trans('lavero-admin::cookie-consent.analytics_scripts_summary') }}</summary>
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

                        <div class="form-check form-switch mb-3">
                            <input class="form-check-input" type="checkbox" name="show_advertising_category" id="lcc_show_ads" value="1" @checked(($settings['show_advertising_category'] ?? '0') === '1')>
                            <label class="form-check-label" for="lcc_show_ads">{{ trans('lavero-admin::cookie-consent.show_advertising_category') }}</label>
                        </div>

                        <details class="lcc-details">
                            <summary><i class="icon-code me-2 text-muted"></i>{{ trans('lavero-admin::cookie-consent.advertising_scripts_summary') }}</summary>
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
                                        <div class="col-12 col-sm-3">
                                            <label class="form-label small fw-semibold">{{ trans('lavero-admin::cookie-consent.cat_key') }}</label>
                                            <input type="text" class="form-control form-control-sm font-monospace" name="custom_categories[{{ $idx }}][key]" value="{{ $cat['key'] ?? '' }}" placeholder="functional">
                                        </div>
                                        <div class="col-12 col-sm-5">
                                            <label class="form-label small fw-semibold">{{ trans('lavero-admin::cookie-consent.cat_title') }}</label>
                                            <input type="text" class="form-control form-control-sm" name="custom_categories[{{ $idx }}][title]" value="{{ $cat['title'] ?? '' }}">
                                        </div>
                                        <div class="col-6 col-sm-2">
                                            <div class="form-check form-switch mb-1">
                                                <input class="form-check-input" type="checkbox" name="custom_categories[{{ $idx }}][enabled]" value="1" @checked(!isset($cat['enabled']) || !empty($cat['enabled']))>
                                                <label class="form-check-label small">{{ trans('lavero-admin::cookie-consent.cat_enabled') }}</label>
                                            </div>
                                        </div>
                                        <div class="col-6 col-sm-2 text-end">
                                            <button type="button" class="btn btn-sm btn-outline-danger" data-lcc-remove-row>
                                                <i class="icon-trash me-1"></i>{{ trans('lavero-admin::cookie-consent.cat_remove') }}
                                            </button>
                                        </div>
                                    </div>
                                    <div class="row g-2">
                                        <div class="col-12 col-md-6">
                                            <label class="form-label small">{{ trans('lavero-admin::cookie-consent.cat_description') }}</label>
                                            <input type="text" class="form-control form-control-sm" name="custom_categories[{{ $idx }}][description]" value="{{ $cat['description'] ?? '' }}">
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
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>

                {{-- TAB 3: Texts & Snippets --}}
                <div class="tab-pane fade" id="lcc-tab-texts" role="tabpanel">
                    <div class="lcc-section-card">
                        <p class="text-muted small mb-3">{{ trans('lavero-admin::cookie-consent.texts_override_hint') }}</p>
                        <div class="row g-3">
                            <div class="col-12">
                                <label class="form-label small fw-semibold" for="lcc_custom_message">{{ trans('lavero-admin::cookie-consent.text_message') }}</label>
                                <textarea name="custom_message" id="lcc_custom_message" rows="2" class="form-control" placeholder="{{ $defaultTexts['message'] }}">{{ $settings['custom_message'] ?? '' }}</textarea>
                            </div>
                            <div class="col-12 col-md-4">
                                <label class="form-label small fw-semibold" for="lcc_custom_privacy_label">{{ trans('lavero-admin::cookie-consent.text_privacy_link') }}</label>
                                <input type="text" name="custom_privacy_label" id="lcc_custom_privacy_label" class="form-control" placeholder="{{ $defaultTexts['privacy_link'] }}" value="{{ $settings['custom_privacy_label'] ?? '' }}">
                            </div>
                            <div class="col-12 col-md-4">
                                <label class="form-label small fw-semibold" for="lcc_custom_accept_label">{{ trans('lavero-admin::cookie-consent.text_accept_label') }}</label>
                                <input type="text" name="custom_accept_label" id="lcc_custom_accept_label" class="form-control" placeholder="{{ $defaultTexts['accept_all'] }}" value="{{ $settings['custom_accept_label'] ?? '' }}">
                            </div>
                            <div class="col-12 col-md-4">
                                <label class="form-label small fw-semibold" for="lcc_custom_reject_label">{{ trans('lavero-admin::cookie-consent.text_reject_label') }}</label>
                                <input type="text" name="custom_reject_label" id="lcc_custom_reject_label" class="form-control" placeholder="{{ $defaultTexts['reject_optional'] }}" value="{{ $settings['custom_reject_label'] ?? '' }}">
                            </div>
                            <div class="col-12 col-md-4">
                                <label class="form-label small fw-semibold" for="lcc_custom_customize_label">{{ trans('lavero-admin::cookie-consent.text_customize_label') }}</label>
                                <input type="text" name="custom_customize_label" id="lcc_custom_customize_label" class="form-control" placeholder="{{ $defaultTexts['customize'] }}" value="{{ $settings['custom_customize_label'] ?? '' }}">
                            </div>
                            <div class="col-12 col-md-4">
                                <label class="form-label small fw-semibold" for="lcc_custom_save_label">{{ trans('lavero-admin::cookie-consent.text_save_label') }}</label>
                                <input type="text" name="custom_save_label" id="lcc_custom_save_label" class="form-control" placeholder="{{ $defaultTexts['save'] }}" value="{{ $settings['custom_save_label'] ?? '' }}">
                            </div>
                            <div class="col-12 col-md-4">
                                <label class="form-label small fw-semibold" for="lcc_custom_trigger_label">{{ trans('lavero-admin::cookie-consent.text_trigger_label') }}</label>
                                <input type="text" name="custom_trigger_label" id="lcc_custom_trigger_label" class="form-control" placeholder="{{ $defaultTexts['manage_button'] }}" value="{{ $settings['custom_trigger_label'] ?? '' }}">
                            </div>
                        </div>

                        <hr class="my-3">
                        <h6 class="small fw-semibold mb-3">{{ trans('lavero-admin::cookie-consent.category_texts_title') }}</h6>
                        <div class="row g-3">
                            <div class="col-12 col-md-4">
                                <label class="form-label small" for="lcc_nec_t">{{ $defaultTexts['necessary_title'] }}</label>
                                <input type="text" name="custom_necessary_title" id="lcc_nec_t" class="form-control form-control-sm mb-2" placeholder="{{ $defaultTexts['necessary_title'] }}" value="{{ $settings['custom_necessary_title'] ?? '' }}">
                                <textarea name="custom_necessary_desc" rows="2" class="form-control form-control-sm" placeholder="{{ $defaultTexts['necessary_desc'] }}">{{ $settings['custom_necessary_desc'] ?? '' }}</textarea>
                            </div>
                            <div class="col-12 col-md-4">
                                <label class="form-label small" for="lcc_anl_t">{{ $defaultTexts['analytics_title'] }}</label>
                                <input type="text" name="custom_analytics_title" id="lcc_anl_t" class="form-control form-control-sm mb-2" placeholder="{{ $defaultTexts['analytics_title'] }}" value="{{ $settings['custom_analytics_title'] ?? '' }}">
                                <textarea name="custom_analytics_desc" rows="2" class="form-control form-control-sm" placeholder="{{ $defaultTexts['analytics_desc'] }}">{{ $settings['custom_analytics_desc'] ?? '' }}</textarea>
                            </div>
                            <div class="col-12 col-md-4">
                                <label class="form-label small" for="lcc_ads_t">{{ $defaultTexts['advertising_title'] }}</label>
                                <input type="text" name="custom_advertising_title" id="lcc_ads_t" class="form-control form-control-sm mb-2" placeholder="{{ $defaultTexts['advertising_title'] }}" value="{{ $settings['custom_advertising_title'] ?? '' }}">
                                <textarea name="custom_advertising_desc" rows="2" class="form-control form-control-sm" placeholder="{{ $defaultTexts['advertising_desc'] }}">{{ $settings['custom_advertising_desc'] ?? '' }}</textarea>
                            </div>
                        </div>
                    </div>

                    <div class="lcc-section-card">
                        <h6 class="fw-semibold mb-3">{{ trans('lavero-admin::cookie-consent.snippets_title') }}</h6>

                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="small fw-semibold">{{ trans('lavero-admin::cookie-consent.snippets_blade') }}</span>
                            <button type="button" class="btn btn-xs btn-outline-secondary" data-lcc-copy="#lcc-snip-blade"><i class="icon-copy me-1"></i>{{ trans('lavero-admin::cookie-consent.copy') }}</button>
                        </div>
                        <div class="lcc-code-block"><pre id="lcc-snip-blade">&lt;head&gt;
    @cookieConsentHead
&lt;/head&gt;
&lt;body&gt;
    @cookieConsentBody
    &lt;footer&gt;
        @cookieSettingsButton
    &lt;/footer&gt;
    @cookieBanner
&lt;/body&gt;</pre></div>

                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="small fw-semibold">{{ trans('lavero-admin::cookie-consent.snippets_php') }}</span>
                            <button type="button" class="btn btn-xs btn-outline-secondary" data-lcc-copy="#lcc-snip-php"><i class="icon-copy me-1"></i>{{ trans('lavero-admin::cookie-consent.copy') }}</button>
                        </div>
                        <div class="lcc-code-block"><pre id="lcc-snip-php">use LaveroAdmin\Admin\Facades\CookieConsent;

if (CookieConsent::allowsAnalytics()) {
    // Load analytics code
}
$state = CookieConsent::parse(); // ['decided' =&gt; bool, 'necessary' =&gt; true, 'analytics' =&gt; bool, ...]</pre></div>

                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="small fw-semibold">{{ trans('lavero-admin::cookie-consent.snippets_js') }}</span>
                            <button type="button" class="btn btn-xs btn-outline-secondary" data-lcc-copy="#lcc-snip-js"><i class="icon-copy me-1"></i>{{ trans('lavero-admin::cookie-consent.copy') }}</button>
                        </div>
                        <div class="lcc-code-block"><pre id="lcc-snip-js">window.addEventListener('cookie-consent-updated', function (e) {
    console.log('Consent updated:', e.detail);
});
window.LaveroCookieConsent.open(true); // Re-open settings panel</pre></div>

                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="small fw-semibold">{{ trans('lavero-admin::cookie-consent.snippets_encrypt') }}</span>
                            <button type="button" class="btn btn-xs btn-outline-secondary" data-lcc-copy="#lcc-snip-enc"><i class="icon-copy me-1"></i>{{ trans('lavero-admin::cookie-consent.copy') }}</button>
                        </div>
                        <div class="lcc-code-block mb-0"><pre id="lcc-snip-enc">protected $except = [
    '{{ $cookieName }}',
    '{{ config('admin.cookie_consent.legacy_cookie', 'cookie_consent_accepted') }}',
];</pre></div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card-footer d-flex justify-content-end gap-2">
            <button type="submit" class="btn btn-primary" @if(!$tableExists) disabled @endif>
                <i class="icon-save me-1"></i>{{ trans('lavero-admin::cookie-consent.save_settings') }}
            </button>
        </div>
    </form>
</div>

<template id="lcc-custom-row-tpl">
    <div class="lcc-custom-row" data-lcc-row>
        <div class="row g-2 align-items-end mb-2">
            <div class="col-12 col-sm-3">
                <label class="form-label small fw-semibold">{{ trans('lavero-admin::cookie-consent.cat_key') }}</label>
                <input type="text" class="form-control form-control-sm font-monospace" name="custom_categories[__IDX__][key]" placeholder="functional">
            </div>
            <div class="col-12 col-sm-5">
                <label class="form-label small fw-semibold">{{ trans('lavero-admin::cookie-consent.cat_title') }}</label>
                <input type="text" class="form-control form-control-sm" name="custom_categories[__IDX__][title]" placeholder="Functional">
            </div>
            <div class="col-6 col-sm-2">
                <div class="form-check form-switch mb-1">
                    <input class="form-check-input" type="checkbox" name="custom_categories[__IDX__][enabled]" value="1" checked>
                    <label class="form-check-label small">{{ trans('lavero-admin::cookie-consent.cat_enabled') }}</label>
                </div>
            </div>
            <div class="col-6 col-sm-2 text-end">
                <button type="button" class="btn btn-sm btn-outline-danger" data-lcc-remove-row>
                    <i class="icon-trash me-1"></i>{{ trans('lavero-admin::cookie-consent.cat_remove') }}
                </button>
            </div>
        </div>
        <div class="row g-2">
            <div class="col-12 col-md-6">
                <label class="form-label small">{{ trans('lavero-admin::cookie-consent.cat_description') }}</label>
                <input type="text" class="form-control form-control-sm" name="custom_categories[__IDX__][description]">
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
        var defaults = @json($defaultTexts);
        var copiedText = @json(trans('lavero-admin::cookie-consent.copied'));
        var copyText = @json(trans('lavero-admin::cookie-consent.copy'));

        function syncPreview() {
            if (!stage || !card || !posSelect || !themeSelect) {
                return;
            }
            var pos = posSelect.value || 'bottom-center';
            stage.className = 'lcc-preview-stage';
            if (pos === 'bottom-left') stage.classList.add('lcc-preview-stage--left');
            else if (pos === 'bottom-right') stage.classList.add('lcc-preview-stage--right');
            else stage.classList.add('lcc-preview-stage--center');

            var theme = themeSelect.value || 'auto';
            card.className = 'lcc-preview-card lcc-preview-card--' + theme;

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

            if (prevMsg) prevMsg.textContent = (msgInput && msgInput.value.trim()) ? msgInput.value.trim() : defaults.message;
            if (prevPriv) {
                prevPriv.textContent = (privInput && privInput.value.trim()) ? privInput.value.trim() : defaults.privacy_link;
                prevPriv.style.display = (privUrlInput && privUrlInput.value.trim() === '') ? 'none' : 'inline';
            }
            if (prevAcc) prevAcc.textContent = (accInput && accInput.value.trim()) ? accInput.value.trim() : defaults.accept_all;
            if (prevRej) prevRej.textContent = (rejInput && rejInput.value.trim()) ? rejInput.value.trim() : defaults.reject_optional;
            if (prevCust) prevCust.textContent = (custInput && custInput.value.trim()) ? custInput.value.trim() : defaults.customize;
        }

        root.addEventListener('input', syncPreview);
        root.addEventListener('change', syncPreview);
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
                if (wrapper.firstElementChild) {
                    list.appendChild(wrapper.firstElementChild);
                }
            });
        }

        root.addEventListener('click', function (e) {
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
