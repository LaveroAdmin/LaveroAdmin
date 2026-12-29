<!-- Main Header -->
<header class="custom-navbar navbar navbar-light bg-white p-0 align-items-stretch">
    <!-- Menu toggle button -->
    <button class="flex-shrink valign-header link-secondary menu-toggle-btn border-0 bg-transparent" type="button" id="menu-toggle" aria-controls="menu" aria-expanded="false" aria-label="{{ trans('admin.toggle_navigation') }}">
        <i class="icon-bars"></i>
    </button>

    <!-- Brand / Logo -->
    <a class="navbar-brand menu-width bg-semi-dark text-center" href="{{ admin_url('/') }}">
        <span class="short">{!! config('admin.logo-mini', config('admin.name')) !!}</span><span class="long">{!! config('admin.logo', config('admin.name')) !!}</span>
    </a>

    <!-- Header Items -->
    <div class="d-flex flex-fill header-items align-items-stretch">
        <ul class="nav navbar-nav d-none d-lg-flex">
            {!! Admin::getNavbar()->render('left') !!}
        </ul>

        <div class="flex-fill search" style="display:none;">
            <input class="form-control" type="text" placeholder="{{ trans('admin.search') }}" aria-label="{{ trans('admin.search') }}">
        </div>

        <ul class="nav ms-auto d-flex align-items-center gap-2 pe-2 pe-md-3 header-right-nav">
            {!! Admin::getNavbar()->render() !!}

            @if(config('admin.theme_switcher', true))
            <li class="nav-item dropdown la-theme-switcher">
                <button type="button"
                        class="header-action-btn"
                        id="la-theme-toggle"
                        data-bs-toggle="dropdown"
                        aria-expanded="false"
                        title="{{ trans('admin.theme_switch') }}"
                        aria-label="{{ trans('admin.theme_switch') }}">
                    <i class="icon-sun" data-la-theme-icon></i>
                </button>
                <ul class="dropdown-menu dropdown-menu-end la-theme-menu" aria-labelledby="la-theme-toggle">
                    <li>
                        <button type="button" class="dropdown-item" data-la-theme-value="light" aria-pressed="false">
                            <span class="la-theme-item-label"><i class="icon-sun"></i>{{ trans('admin.theme_light') }}</span>
                            <i class="icon-check la-theme-check"></i>
                        </button>
                    </li>
                    <li>
                        <button type="button" class="dropdown-item" data-la-theme-value="dark" aria-pressed="false">
                            <span class="la-theme-item-label"><i class="icon-moon"></i>{{ trans('admin.theme_dark') }}</span>
                            <i class="icon-check la-theme-check"></i>
                        </button>
                    </li>
                    <li>
                        <button type="button" class="dropdown-item" data-la-theme-value="auto" aria-pressed="false">
                            <span class="la-theme-item-label"><i class="icon-desktop"></i>{{ trans('admin.theme_auto') }}</span>
                            <i class="icon-check la-theme-check"></i>
                        </button>
                    </li>
                </ul>
            </li>
            @endif

            <li class="nav-item">
                <a href="javascript:void(0);" class="header-action-btn" onclick="if (window.admin && admin.ajax) { admin.ajax.reload(); } else { window.location.reload(); }" title="{{ trans('admin.refresh') }}" aria-label="{{ trans('admin.refresh') }}">
                    <i class="icon-sync-alt"></i>
                </a>
            </li>

            <li class="nav-item">
                <a href="{{ url('/') }}" target="_blank" rel="noopener" class="header-action-btn" title="{{ config('app.name', 'Site') }}" aria-label="{{ config('app.name', 'Site') }}">
                    <i class="icon-external-link-alt"></i>
                </a>
            </li>

            <li class="nav-item dropdown">
                <div class="user-menu user-menu-trigger d-flex align-items-center" tabindex="0" role="button" id="user-menu-link" data-bs-toggle="dropdown" aria-expanded="false">
                    <span class="bg-light inline rounded-circle user-image">
                        <img src="{{ Admin::user()->avatar }}" alt="User Image">
                    </span>
                    <span class="d-none d-md-inline fw-semibold user-menu-name small">{{ Admin::user()->name }}</span>
                    <i class="icon-chevron-down d-none d-md-inline text-muted" style="font-size: 0.7rem;"></i>
                </div>
                <ul class="dropdown-menu dropdown-menu-end user-menu" aria-labelledby="user-menu-link">
                    <li class="user-header text-center p-3">
                        <span class="bg-light inline rounded-circle user-image medium mb-2">
                            <img src="{{ Admin::user()->avatar }}" alt="User Image">
                        </span>
                        <div class="fw-bold text-white fs-6">{{ Admin::user()->name }}</div>
                        <small class="d-block mt-1" style="color: #94a3b8; font-size: 0.75rem;">{{ Admin::user()->created_at }}</small>
                    </li>
                    <li class="user-footer p-2 d-flex align-items-center justify-content-between gap-2">
                        <a href="{{ admin_url('auth/setting') }}" class="btn btn-sm btn-outline-secondary flex-fill">
                            <i class="icon-cog me-1"></i>{{ __('admin.setting') }}
                        </a>
                        <form method="POST" action="{{ admin_url('auth/logout') }}" class="flex-fill no-ajax m-0">
                            @csrf
                            <button type="submit" class="btn btn-sm btn-primary w-100">
                                <i class="icon-sign-out-alt me-1"></i>{{ __('admin.logout') }}
                            </button>
                        </form>
                    </li>
                </ul>
            </li>
        </ul>
    </div>
</header>