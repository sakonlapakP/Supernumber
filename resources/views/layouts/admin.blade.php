<!doctype html>
<html lang="th">
  <head>
    @php
      $staticPath = static fn (string $path): string => '/' . ltrim($path, '/');
      $versionedStaticPath = static fn (string $path): string => '/' . ltrim($path, '/') . '?v=' . substr(md5_file(public_path($path)), 0, 8);
      $adminNavServiceType = request()->query('service_type');
      $showAllNumbersActive = request()->routeIs('admin.numbers*')
        && ! in_array($adminNavServiceType, \App\Models\PhoneNumber::serviceTypeOptions(), true);
      $showPostpaidNumbersActive = request()->routeIs('admin.numbers')
        && $adminNavServiceType === \App\Models\PhoneNumber::SERVICE_TYPE_POSTPAID;
      $showPrepaidNumbersActive = request()->routeIs('admin.numbers')
        && $adminNavServiceType === \App\Models\PhoneNumber::SERVICE_TYPE_PREPAID;
    @endphp
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <meta name="csrf-token" content="{{ csrf_token() }}" />
    <title>@yield('title', 'Supernumber Admin')</title>
    <link rel="shortcut icon" type="image/x-icon" href="{{ $versionedStaticPath('favicon-v2.ico') }}" />
    <link rel="icon" type="image/svg+xml" sizes="any" href="{{ $versionedStaticPath('favicon.svg') }}" />
    <link rel="icon" type="image/png" sizes="32x32" href="{{ $versionedStaticPath('favicon-32x32.png') }}" />
    <link rel="icon" type="image/png" sizes="16x16" href="{{ $versionedStaticPath('favicon-16x16.png') }}" />
    <link rel="apple-touch-icon" sizes="180x180" href="{{ $versionedStaticPath('apple-touch-icon.png') }}" />
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link
      href="https://fonts.googleapis.com/css2?family=Kanit:wght@300;400;500;600;700;800&display=swap"
      rel="stylesheet"
    />
    <link
      href="https://fonts.googleapis.com/css2?family=Cinzel:wght@600;700&display=swap"
      rel="stylesheet"
    />
    <style>
      :root {
        /* Filament v3 inspired design tokens */
        --admin-bg: #f9fafb;
        --admin-surface: #ffffff;
        --admin-surface-soft: #f9fafb;
        --admin-border: #e5e7eb;
        --admin-border-strong: #d1d5db;
        --admin-ring: rgba(17, 24, 39, 0.06);
        --admin-text: #111827;
        --admin-text-secondary: #374151;
        --admin-muted: #6b7280;
        --admin-primary: #d97706;
        --admin-primary-hover: #b45309;
        --admin-primary-soft: #fffbeb;
        --admin-primary-border: #fde68a;
        --admin-primary-ring: rgba(217, 119, 6, 0.22);
        --admin-danger: #dc2626;
        --admin-danger-hover: #b91c1c;
        --admin-success: #059669;
        --admin-warning: #d97706;
        --admin-shadow-sm: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
        --admin-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.06), 0 1px 2px -1px rgba(0, 0, 0, 0.04);
        --admin-radius-lg: 12px;
        --admin-radius-md: 8px;
        --admin-radius-sm: 8px;
        --admin-sidebar-width: 268px;
        --admin-topbar-height: 64px;
      }

      * {
        box-sizing: border-box;
      }

      html {
        background: var(--admin-bg);
        -webkit-font-smoothing: antialiased;
        -moz-osx-font-smoothing: grayscale;
      }

      body {
        margin: 0;
        min-height: 100vh;
        font-family: "Kanit", -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
        color: var(--admin-text);
        background: var(--admin-bg);
        font-size: 14px;
        line-height: 1.5;
      }

      a {
        color: inherit;
      }

      button,
      input,
      select,
      textarea {
        font: inherit;
      }

      .admin-shell {
        width: 100%;
        max-width: 1440px;
        margin: 0 auto;
        padding-left: 24px;
        padding-right: 24px;
      }

      /* Filament App Shell (Sidebar + Topbar) */
      body.has-admin-sidebar {
        padding-left: var(--admin-sidebar-width);
      }

      .admin-topbar {
        position: sticky;
        top: 0;
        z-index: 30;
        height: var(--admin-topbar-height);
        background: rgba(255, 255, 255, 0.92);
        border-bottom: 1px solid var(--admin-border);
        backdrop-filter: blur(10px);
      }

      .admin-topbar__inner {
        height: 100%;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
      }

      .admin-topbar__left {
        display: flex;
        align-items: center;
        gap: 12px;
        min-width: 0;
      }

      body.has-admin-sidebar .admin-topbar__brand {
        display: none;
      }

      .admin-topbar__crumb {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        font-size: 13px;
        font-weight: 500;
        color: var(--admin-muted);
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
      }

      .admin-topbar__crumb-current {
        color: var(--admin-text);
        font-weight: 600;
      }

      .admin-brand {
        display: inline-flex;
        align-items: center;
        gap: 11px;
        text-decoration: none;
      }

      .admin-brand__mark {
        width: 38px;
        height: 38px;
        padding: 4px;
        border-radius: 10px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        background: linear-gradient(135deg, #1d1816 0%, #3a2d24 100%);
        border: 1px solid rgba(216, 163, 74, 0.55);
        flex: 0 0 auto;
        box-shadow: 0 1px 3px rgba(29, 24, 22, 0.28);
      }

      .admin-brand__mark-img {
        display: block;
        height: 100%;
        width: auto;
        max-width: 100%;
        object-fit: contain;
      }

      .admin-brand__text {
        display: grid;
        gap: 1px;
        line-height: 1.05;
      }

      .admin-brand__title {
        font-family: "Kanit", sans-serif;
        color: var(--admin-text);
        font-size: 15px;
        font-weight: 700;
        letter-spacing: 0.02em;
        white-space: nowrap;
      }

      .admin-brand__subtitle {
        font-family: "Kanit", sans-serif;
        font-size: 10px;
        font-weight: 600;
        letter-spacing: 0.08em;
        color: var(--admin-muted);
        text-transform: uppercase;
        white-space: nowrap;
      }

      .admin-topbar__actions {
        display: flex;
        align-items: center;
        justify-content: flex-end;
        gap: 12px;
      }

      .admin-topbar__user {
        display: inline-flex;
        align-items: center;
        gap: 10px;
        padding: 5px 10px 5px 6px;
        border-radius: 999px;
        border: 1px solid var(--admin-border);
        background: var(--admin-surface);
      }

      .admin-topbar__avatar {
        width: 28px;
        height: 28px;
        border-radius: 999px;
        background: var(--admin-primary-soft);
        border: 1px solid var(--admin-primary-border);
        color: var(--admin-primary);
        font-size: 12px;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
      }

      .admin-topbar__user-info {
        display: flex;
        flex-direction: column;
        line-height: 1.15;
      }

      .admin-topbar__user-name {
        font-size: 12px;
        font-weight: 600;
        color: var(--admin-text);
      }

      .admin-topbar__user-role {
        font-size: 10px;
        font-weight: 500;
        color: var(--admin-muted);
      }

      .admin-menu-toggle {
        display: none;
        width: 38px;
        height: 38px;
        padding: 0;
        border: 1px solid var(--admin-border);
        border-radius: 8px;
        background: var(--admin-surface);
        color: var(--admin-text-secondary);
        cursor: pointer;
        align-items: center;
        justify-content: center;
        flex-direction: column;
        gap: 4px;
        transition: background 0.15s ease, border-color 0.15s ease;
      }

      .admin-menu-toggle:hover {
        background: var(--admin-surface-soft);
        border-color: var(--admin-border-strong);
      }

      .admin-menu-toggle span {
        display: block;
        width: 17px;
        height: 2px;
        border-radius: 999px;
        background: currentColor;
      }

      .admin-page {
        padding: 24px 0 40px;
      }

      .admin-layout {
        display: block;
      }

      /* Filament Fixed Left Sidebar */
      .admin-sidebar {
        position: fixed;
        top: 0;
        left: 0;
        bottom: 0;
        width: var(--admin-sidebar-width);
        z-index: 40;
        background: var(--admin-surface);
        border-right: 1px solid var(--admin-border);
      }

      .admin-sidebar-stack {
        height: 100%;
        display: flex;
        flex-direction: column;
      }

      .admin-sidebar__brand {
        height: var(--admin-topbar-height);
        padding: 0 20px;
        display: flex;
        align-items: center;
        border-bottom: 1px solid var(--admin-border);
        flex-shrink: 0;
      }

      .admin-user-panel {
        padding: 12px 16px;
        background: var(--admin-surface-soft);
        border-bottom: 1px solid var(--admin-border);
      }

      .admin-user-panel__label {
        font-size: 11px;
        font-weight: 500;
        color: var(--admin-muted);
      }

      .admin-user-panel__name {
        margin-top: 2px;
        font-size: 14px;
        line-height: 1.25;
        font-weight: 600;
        color: var(--admin-text);
      }

      .admin-user-panel__meta {
        margin-top: 8px;
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
      }

      .admin-user-panel__pill {
        min-height: 22px;
        padding: 2px 8px;
        border: 1px solid var(--admin-border);
        border-radius: 6px;
        background: var(--admin-surface);
        color: var(--admin-muted);
        font-size: 11px;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
      }

      .admin-user-panel__pill--role {
        background: var(--admin-primary-soft);
        border-color: var(--admin-primary-border);
        color: var(--admin-primary);
      }

      .admin-nav {
        padding: 16px 12px 12px;
        display: flex;
        flex-direction: column;
        flex: 1 1 auto;
        min-height: 0;
        overflow-y: auto;
        background: transparent;
        border: 0;
        box-shadow: none;
      }

      .admin-nav__sections {
        display: grid;
        gap: 20px;
        flex: 1 1 auto;
        align-content: start;
      }

      .admin-nav__section {
        display: grid;
        gap: 4px;
      }

      .admin-nav__section + .admin-nav__section {
        padding-top: 0;
        border-top: 0;
      }

      .admin-nav__section-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        padding: 0 10px 4px;
      }

      .admin-nav__section-label {
        color: var(--admin-muted);
        font-size: 11px;
        font-weight: 600;
        line-height: 1.2;
        letter-spacing: 0.04em;
        text-transform: uppercase;
      }

      .admin-nav__section-count {
        display: none;
      }

      .admin-nav__section-links {
        display: grid;
        gap: 2px;
      }

      .admin-nav__link {
        min-height: 36px;
        padding: 7px 10px;
        border: 1px solid transparent;
        border-radius: 8px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        text-decoration: none;
        color: var(--admin-text-secondary);
        font-size: 13.5px;
        font-weight: 500;
        white-space: nowrap;
        transition: background 0.15s ease, color 0.15s ease;
      }

      .admin-nav__link-main {
        display: inline-flex;
        align-items: center;
        gap: 10px;
        min-width: 0;
        overflow: hidden;
      }

      .admin-nav__link-text {
        overflow: hidden;
        text-overflow: ellipsis;
      }

      .admin-nav__icon {
        width: 18px;
        height: 18px;
        flex-shrink: 0;
        color: #9ca3af;
        transition: color 0.15s ease;
      }

      .admin-nav__link:hover {
        color: var(--admin-text);
        background: #f3f4f6;
      }

      .admin-nav__link:hover .admin-nav__icon {
        color: var(--admin-text-secondary);
      }

      .admin-nav__link.is-active {
        color: var(--admin-primary);
        background: var(--admin-primary-soft);
        font-weight: 600;
      }

      .admin-nav__link.is-active .admin-nav__icon {
        color: var(--admin-primary);
      }

      .admin-nav__logout {
        margin-top: 16px;
        padding-top: 12px;
        border-top: 1px solid var(--admin-border);
      }

      .admin-nav__logout .admin-nav__link {
        width: 100%;
        color: var(--admin-danger);
        background: transparent;
        border-color: transparent;
        font-weight: 500;
        cursor: pointer;
        justify-content: flex-start;
      }

      .admin-nav__logout .admin-nav__link:hover {
        background: #fef2f2;
        color: var(--admin-danger-hover);
      }

      .admin-content {
        min-width: 0;
        padding-top: 0;
        padding-left: 0;
      }

      .admin-card {
        background: var(--admin-surface);
        border: 1px solid var(--admin-border);
        border-radius: var(--admin-radius-lg);
        box-shadow: var(--admin-shadow-sm);
      }

      .admin-page-head {
        margin-bottom: 20px;
        display: grid;
        grid-template-columns: minmax(0, 1fr) auto;
        gap: 16px;
        align-items: center;
      }

      .admin-page-head h1,
      .admin-login-card h1 {
        margin: 0;
        font-size: clamp(22px, 2.2vw, 28px);
        line-height: 1.2;
        font-weight: 700;
        letter-spacing: -0.02em;
        color: var(--admin-text);
      }

      .admin-subtitle {
        margin-top: 4px;
        color: var(--admin-muted);
        font-size: 13.5px;
        line-height: 1.5;
        font-weight: 400;
      }

      .admin-page-actions {
        display: flex;
        align-items: center;
        justify-content: flex-end;
        gap: 10px;
        flex-wrap: wrap;
      }

      .admin-summary {
        color: var(--admin-muted);
        font-size: 13px;
        line-height: 1.5;
        font-weight: 500;
        text-align: right;
      }

      .admin-panel-stack {
        display: grid;
        gap: 20px;
        margin-bottom: 20px;
      }

      .admin-search-shell {
        display: grid;
        gap: 12px;
      }

      .admin-feature-card__actions {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
      }

      /* Filament Stats Overview */
      .admin-kpi-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 16px;
        margin-bottom: 20px;
      }

      .admin-kpi {
        min-width: 180px;
        padding: 18px 20px;
        border-radius: var(--admin-radius-lg);
        border: 1px solid var(--admin-border);
        background: var(--admin-surface);
        box-shadow: var(--admin-shadow-sm);
        transition: border-color 0.15s ease, box-shadow 0.15s ease;
      }

      .admin-kpi:hover {
        border-color: var(--admin-border-strong);
        box-shadow: var(--admin-shadow);
      }

      .admin-kpi__label {
        color: var(--admin-muted);
        font-size: 13px;
        font-weight: 500;
        line-height: 1.4;
      }

      .admin-kpi__value {
        margin-top: 8px;
        font-size: clamp(24px, 2.6vw, 30px);
        line-height: 1.1;
        font-weight: 700;
        letter-spacing: -0.025em;
        color: var(--admin-text);
      }

      .admin-alert {
        margin-bottom: 16px;
        padding: 12px 16px;
        border-radius: var(--admin-radius-md);
        border: 1px solid transparent;
        font-size: 13.5px;
        font-weight: 500;
        line-height: 1.5;
      }

      .admin-alert--success {
        background: #ecfdf5;
        border-color: #a7f3d0;
        color: #065f46;
      }

      .admin-alert--error {
        background: #fef2f2;
        border-color: #fecaca;
        color: #991b1b;
      }

      .admin-feature-card {
        padding: 20px 22px;
        margin-bottom: 20px;
      }

      .admin-feature-card__head {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 16px;
        margin-bottom: 16px;
      }

      .admin-feature-card__title {
        margin: 0;
        font-size: 16px;
        font-weight: 600;
        color: var(--admin-text);
      }

      .admin-feature-card__hint {
        margin: 3px 0 0;
        color: var(--admin-muted);
        font-size: 13px;
        line-height: 1.5;
      }

      .admin-form {
        margin: 0;
        display: grid;
        gap: 14px;
      }

      .admin-form--inline {
        grid-template-columns: minmax(0, 1fr) auto;
        align-items: end;
      }

      .admin-form--numbers-search {
        grid-template-columns: minmax(0, 1fr) auto;
      }

      .admin-field {
        display: grid;
        gap: 6px;
      }

      .admin-field label {
        color: var(--admin-text-secondary);
        font-size: 13px;
        font-weight: 500;
      }

      .admin-input,
      .admin-select {
        width: 100%;
        min-height: 38px;
        padding: 8px 12px;
        border: 1px solid var(--admin-border-strong);
        border-radius: 8px;
        background: #ffffff;
        color: var(--admin-text);
        font-size: 14px;
        outline: none;
        box-shadow: var(--admin-shadow-sm);
        transition: border-color 0.15s ease, box-shadow 0.15s ease;
      }

      textarea.admin-input {
        min-height: 120px;
        resize: vertical;
      }

      .admin-input:focus,
      .admin-select:focus {
        border-color: var(--admin-primary);
        box-shadow: 0 0 0 3px var(--admin-primary-ring);
      }

      /* Filament Buttons */
      .admin-button {
        min-height: 38px;
        padding: 8px 14px;
        border: 1px solid transparent;
        border-radius: 8px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        text-decoration: none;
        background: var(--admin-primary);
        color: #ffffff;
        font-size: 13.5px;
        font-weight: 600;
        cursor: pointer;
        box-shadow: var(--admin-shadow-sm);
        transition: background 0.15s ease, border-color 0.15s ease, box-shadow 0.15s ease;
      }

      .admin-button:hover {
        background: var(--admin-primary-hover);
      }

      .admin-button:focus-visible {
        outline: none;
        box-shadow: 0 0 0 3px var(--admin-primary-ring);
      }

      .admin-button--secondary {
        background: #059669;
        color: #ffffff;
      }

      .admin-button--secondary:hover,
      .admin-button--secondary:focus {
        background: #047857;
      }

      .admin-button--muted {
        background: #ffffff;
        border-color: var(--admin-border-strong);
        color: var(--admin-text-secondary);
      }

      .admin-button--muted:hover {
        background: #f9fafb;
        color: var(--admin-text);
      }

      .admin-button--compact {
        min-height: 34px;
        padding: 6px 12px;
        border-radius: 8px;
        font-size: 12.5px;
      }

      /* Filament Table */
      .admin-table-card {
        overflow: hidden;
      }

      .admin-table-wrap {
        overflow-x: auto;
      }

      .admin-table {
        width: 100%;
        min-width: 860px;
        border-collapse: collapse;
      }

      .admin-table th,
      .admin-table td {
        padding: 12px 16px;
        border-bottom: 1px solid var(--admin-border);
        text-align: left;
        font-size: 13.5px;
      }

      .admin-table th {
        background: #f9fafb;
        color: var(--admin-text-secondary);
        font-size: 12px;
        font-weight: 600;
        letter-spacing: 0.01em;
      }

      .admin-table tbody tr {
        transition: background 0.12s ease;
      }

      .admin-table tbody tr:hover {
        background: #f9fafb;
      }

      .admin-table tbody tr:last-child td {
        border-bottom: 0;
      }

      .admin-number {
        font-size: 16px;
        font-weight: 700;
        letter-spacing: -0.01em;
        color: var(--admin-text);
      }

      .admin-muted {
        color: var(--admin-muted);
      }

      .admin-action-cell {
        text-align: right;
      }

      .admin-action-group {
        display: inline-flex;
        gap: 6px;
        justify-content: flex-end;
        flex-wrap: wrap;
      }

      .admin-pagination {
        padding: 14px 16px;
        display: flex;
        gap: 6px;
        justify-content: center;
        flex-wrap: wrap;
        border-top: 1px solid var(--admin-border);
        background: var(--admin-surface);
      }

      .admin-pagination a,
      .admin-pagination span {
        min-width: 34px;
        min-height: 34px;
        padding: 6px 10px;
        border-radius: 8px;
        border: 1px solid var(--admin-border);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        text-decoration: none;
        font-size: 13px;
        font-weight: 500;
        color: var(--admin-text-secondary);
        background: #ffffff;
        transition: background 0.15s ease, border-color 0.15s ease;
      }

      .admin-pagination a:hover {
        background: #f9fafb;
        border-color: var(--admin-border-strong);
      }

      .admin-pagination .is-active {
        background: var(--admin-primary-soft);
        border-color: var(--admin-primary-border);
        color: var(--admin-primary);
        font-weight: 600;
      }

      /* Filament Badges */
      .admin-status-pill,
      .admin-badge {
        min-height: 24px;
        padding: 2px 8px;
        border-radius: 6px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 12px;
        font-weight: 600;
        border: 1px solid transparent;
      }

      .admin-status-pill--active,
      .admin-badge--success {
        color: #047857;
        background: #ecfdf5;
        border-color: #a7f3d0;
      }

      .admin-status-pill--hold,
      .admin-badge--warning {
        color: #b45309;
        background: #fffbeb;
        border-color: #fde68a;
      }

      .admin-badge--muted {
        color: #4b5563;
        background: #f3f4f6;
        border-color: #e5e7eb;
      }

      .admin-auth {
        min-height: calc(100vh - 140px);
        display: grid;
        place-items: center;
      }

      .admin-login-card {
        width: min(460px, 100%);
        padding: 28px;
      }

      .admin-footer {
        margin-top: 32px;
        padding-top: 16px;
        border-top: 1px solid var(--admin-border);
      }

      .admin-footer__inner {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        color: var(--admin-muted);
        font-size: 12px;
        font-weight: 500;
      }

      .admin-footer__meta {
        display: inline-flex;
        align-items: center;
        gap: 8px;
      }

      .admin-footer__dot {
        width: 8px;
        height: 8px;
        border-radius: 999px;
        background: var(--admin-primary);
      }

      .admin-button--danger {
        background: var(--admin-danger);
        color: #ffffff;
      }

      .admin-button--danger:hover {
        background: var(--admin-danger-hover);
      }

      .admin-nav__link-badge {
        margin-left: auto;
        min-width: 20px;
        height: 20px;
        padding: 0 6px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: 6px;
        background: var(--admin-primary-soft);
        border: 1px solid var(--admin-primary-border);
        color: var(--admin-primary);
        font-size: 11px;
        font-weight: 600;
        flex-shrink: 0;
      }

      .admin-mobile-nav {
        display: none;
      }

      body.admin-menu-open {
        overflow: hidden;
      }

      .admin-rte {
        border: 1px solid var(--admin-border-strong);
        border-radius: var(--admin-radius-sm);
        overflow: hidden;
        background: #fff;
      }

      .admin-rte__toolbar {
        padding: 8px 10px;
        display: flex;
        gap: 6px;
        flex-wrap: wrap;
        background: var(--admin-surface-soft);
        border-bottom: 1px solid var(--admin-border);
      }

      .admin-rte__btn {
        min-height: 32px;
        min-width: 32px;
        padding: 4px 10px;
        border: 1px solid var(--admin-border);
        border-radius: 6px;
        background: #fff;
        font-size: 13px;
        font-weight: 600;
        cursor: pointer;
      }

      .admin-rte__btn:hover {
        background: #f3f4f6;
      }

      .admin-rte__editor {
        min-height: 260px;
        padding: 14px;
        line-height: 1.7;
        outline: none;
      }

      .admin-rte__editor:empty::before {
        content: attr(data-placeholder);
        color: #9ca3af;
      }

      @media (max-width: 980px) {
        body.has-admin-sidebar {
          padding-left: 0;
        }

        body.has-admin-sidebar .admin-topbar__brand {
          display: inline-flex;
        }

        .admin-topbar__crumb {
          display: none;
        }

        .admin-topbar__user {
          display: none;
        }

        .admin-shell {
          padding-left: 16px;
          padding-right: 16px;
        }

        .admin-menu-toggle {
          display: inline-flex;
        }

        .admin-sidebar {
          display: none;
        }

        .admin-content {
          padding-top: 0;
          padding-left: 0;
        }

        .admin-mobile-nav {
          position: fixed;
          inset: var(--admin-topbar-height) 0 0;
          z-index: 35;
          display: flex;
          flex-direction: column;
          background: var(--admin-surface);
          box-shadow: 0 20px 40px rgba(17, 24, 39, 0.14);
          overflow-y: auto;
          transform: translateX(-100%);
          opacity: 0;
          pointer-events: none;
          transition: transform 0.22s ease, opacity 0.18s ease;
        }

        .admin-mobile-nav.is-open {
          transform: translateX(0);
          opacity: 1;
          pointer-events: auto;
        }

        .admin-page-head,
        .admin-form--inline {
          grid-template-columns: 1fr;
        }

        .admin-kpi-grid {
          grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .admin-form--numbers-search {
          grid-template-columns: minmax(0, 1fr) auto;
          align-items: end;
        }

        .admin-summary,
        .admin-page-actions {
          text-align: left;
          justify-content: flex-start;
        }
      }

      @media (max-width: 760px) {
        .admin-page {
          padding: 16px 0 28px;
        }

        .admin-feature-card,
        .admin-login-card {
          padding: 16px;
        }

        .admin-table {
          min-width: 720px;
        }

        .admin-kpi-grid {
          grid-template-columns: 1fr;
        }

        .admin-footer__inner {
          flex-direction: column;
          align-items: flex-start;
        }
      }
    </style>
  </head>
  @php
    $showAdminSidebar = session('admin_authenticated') && trim($__env->yieldContent('hide_admin_sidebar')) !== '1';
  @endphp
  <body class="@if ($showAdminSidebar) has-admin-sidebar @endif">
    @php
      $adminDisplayName = trim((string) session('admin_user_name', ''));
      $adminDisplayRole = trim((string) session('admin_user_role', ''));
      $adminDisplayId = session('admin_user_id');
      $adminInitial = mb_strtoupper(mb_substr($adminDisplayName !== '' ? $adminDisplayName : 'A', 0, 1));
      $adminRoleLabel = match ($adminDisplayRole) {
        'manager' => 'ผู้จัดการ',
        'admin' => 'แอดมิน',
        'staff' => 'พนักงาน',
        'document_officer' => 'เจ้าหน้าที่เอกสาร',
        default => 'ผู้ใช้',
      };

      $processingOrdersCount = \App\Models\CustomerOrder::query()->where('status', \App\Models\CustomerOrder::STATUS_PROCESSING)->count();
      $pendingCommentsCount = \App\Models\ArticleComment::query()->where('status', \App\Models\ArticleComment::STATUS_PENDING)->count();
      $holdNumbersCount = \App\Models\PhoneNumber::query()->where('status', \App\Models\PhoneNumber::STATUS_HOLD)->count();
      $estimateLeadsCount = \App\Models\EstimateLead::query()->count();
      $contactMessagesCount = \App\Models\ContactMessage::query()->count();

      $adminNavGroups = [
        [
          'label' => 'ภาพรวม',
          'items' => [
            [
              'label' => 'Dashboard',
              'url' => route('admin.dashboard'),
              'active' => request()->routeIs('admin.dashboard') || request()->routeIs('admin.home'),
            ],
          ],
        ],
        [
          'label' => 'เบอร์',
          'items' => [
            [
              'label' => 'เบอร์ทั้งหมด',
              'url' => route('admin.numbers'),
              'active' => $showAllNumbersActive,
            ],
            [
              'label' => 'เบอร์รายเดือน',
              'url' => route('admin.numbers', ['service_type' => \App\Models\PhoneNumber::SERVICE_TYPE_POSTPAID]),
              'active' => $showPostpaidNumbersActive,
            ],
            [
              'label' => 'เบอร์เติมเงิน',
              'url' => route('admin.numbers', ['service_type' => \App\Models\PhoneNumber::SERVICE_TYPE_PREPAID]),
              'active' => $showPrepaidNumbersActive,
            ],
            [
              'label' => 'เบอร์ที่พักไว้',
              'url' => route('admin.hold-numbers'),
              'active' => request()->routeIs('admin.hold-numbers'),
              'badge' => $holdNumbersCount > 0 ? $holdNumbersCount : null,
            ],
            [
              'label' => 'แพ็กเกจรายเดือน',
              'url' => route('admin.phone-packages'),
              'active' => request()->routeIs('admin.phone-packages*'),
            ],
            [
              'label' => 'ลูกค้าที่ซื้อเบอร์ (คำสั่งซื้อ)',
              'url' => route('admin.orders'),
              'active' => request()->routeIs('admin.orders*'),
              'badge' => $processingOrdersCount > 0 ? $processingOrdersCount : null,
            ],
          ],
        ],
        [
          'label' => 'ใบเสนอราคา / ใบแจ้งหนี้',
          'items' => [
            [
              'label' => 'รายการใบเสนอราคา',
              'url' => route('admin.saved-sales-documents.index', ['type' => 'quotation']),
              'active' => (request()->routeIs('admin.saved-sales-documents.*') || request()->routeIs('admin.sales-documents')) && request('type') !== 'invoice',
            ],
            [
              'label' => 'รายการใบแจ้งหนี้',
              'url' => route('admin.saved-sales-documents.index', ['type' => 'invoice']),
              'active' => (request()->routeIs('admin.saved-sales-documents.*') || request()->routeIs('admin.sales-documents')) && request('type') === 'invoice',
            ],
            [
              'label' => 'ลูกค้าที่ขอใบกำกับภาษี/ใบแจ้งหนี้',
              'url' => route('admin.customers'),
              'active' => request()->routeIs('admin.customers*'),
            ],
          ],
        ],
        [
          'label' => 'ลูกค้าและการติดต่อ',
          'items' => [
            [
              'label' => 'ลูกค้าเลือกเบอร์อัตโนมัติ',
              'url' => route('admin.estimate-leads'),
              'active' => request()->routeIs('admin.estimate-leads*'),
              'badge' => $estimateLeadsCount > 0 ? $estimateLeadsCount : null,
            ],
            [
              'label' => 'ข้อความติดต่อ (Contact Us)',
              'url' => route('admin.contact-messages'),
              'active' => request()->routeIs('admin.contact-messages*'),
              'badge' => $contactMessagesCount > 0 ? $contactMessagesCount : null,
            ],
          ],
        ],
        [
          'label' => 'เนื้อหา',
          'items' => [
            [
              'label' => 'บทความ',
              'url' => route('admin.articles'),
              'active' => request()->routeIs('admin.articles*'),
            ],
            [
              'label' => 'คอมเมนต์',
              'url' => route('admin.comments'),
              'active' => request()->routeIs('admin.comments*'),
              'badge' => $pendingCommentsCount > 0 ? $pendingCommentsCount : null,
            ],
            [
              'label' => 'ตั้งค่าข้อความอัตโนมัติ',
              'url' => route('admin.auto-messages'),
              'active' => request()->routeIs('admin.auto-messages*'),
            ],
          ],
        ],
      ];

      // Filter menu for Document Officer (ห้องเอกสาร)
      if ($adminDisplayRole === 'document_officer') {
        // Document Officer สามารถเห็นเฉพาะเอกสาร (ใบเสนอราคา/ใบแจ้งหนี้)
        $adminNavGroups = [
          [
            'label' => 'ใบเสนอราคา / ใบแจ้งหนี้',
            'items' => [
              [
                'label' => 'รายการเอกสารทั้งหมด',
                'url' => route('admin.saved-sales-documents.index'),
                'active' => request()->routeIs('admin.saved-sales-documents.*') || request()->routeIs('admin.sales-documents'),
              ],
              [
                'label' => 'ลูกค้าที่ขอใบกำกับภาษี/ใบแจ้งหนี้',
                'url' => route('admin.customers'),
                'active' => request()->routeIs('admin.customers*'),
              ],
            ],
          ],
        ];
      }

      $pendingUsersCount = session('admin_user_role') === 'manager'
        ? \App\Models\User::query()->where('is_active', false)->count()
        : 0;

      if (session('admin_user_role') === 'manager') {
        // เพิ่ม Submission ลูกค้า เข้าไปในหมวดลูกค้าและการติดต่อ สำหรับ Manager
        $adminNavGroups[3]['items'][] = [
          'label' => 'ประวัติวิเคราะห์เบอร์ / ส่งฟอร์ม',
          'url' => route('admin.customer-submissions'),
          'active' => request()->routeIs('admin.customer-submissions'),
        ];

        $adminNavGroups[] = [
          'label' => 'ระบบ',
          'items' => [
            [
              'label' => 'Analytics GA4',
              'url' => route('admin.analytics'),
              'active' => request()->routeIs('admin.analytics'),
            ],
            [
              'label' => 'Realtime',
              'url' => route('admin.analytics.realtime'),
              'active' => request()->routeIs('admin.analytics.realtime'),
            ],
            [
              'label' => 'ตั้งค่า GA4',
              'url' => route('admin.analytics.settings'),
              'active' => request()->routeIs('admin.analytics.settings*'),
            ],
            [
              'label' => 'ตั้งค่าการเชื่อมต่อ API',
              'url' => route('admin.line-settings'),
              'active' => request()->routeIs('admin.line-settings*'),
            ],
            [
              'label' => 'นำเข้าโพสต์ Facebook',
              'url' => route('admin.facebook-imports'),
              'active' => request()->routeIs('admin.facebook-imports*'),
            ],
            [
              'label' => 'ผู้ใช้งาน',
              'url' => route('admin.users'),
              'active' => request()->routeIs('admin.users'),
              'badge' => $pendingUsersCount > 0 ? $pendingUsersCount : null,
            ],
            [
              'label' => 'อัพเดทเบอร์ (CSV)',
              'url' => route('admin.import-numbers'),
              'active' => request()->routeIs('admin.import-numbers*'),
            ],
            [
              'label' => 'บันทึกระบบ',
              'url' => route('admin.logs'),
              'active' => request()->routeIs('admin.logs'),
            ],
            [
              'label' => 'บันทึกกิจกรรม',
              'url' => route('admin.activity-logs'),
              'active' => request()->routeIs('admin.activity-logs'),
            ],
            [
              'label' => 'ประวัติแก้ไขคำสั่งซื้อ',
              'url' => route('admin.orders.activity-logs'),
              'active' => request()->routeIs('admin.orders.activity-logs'),
            ],
          ],
        ];
      }
      $activeGroupLabel = null;
      $activeItemLabel = null;
      foreach ($adminNavGroups as $group) {
        foreach ($group['items'] as $item) {
          if (! empty($item['active'])) {
            $activeGroupLabel = $group['label'];
            $activeItemLabel = $item['label'];
            break 2;
          }
        }
      }

      $renderNavIcon = static function (string $groupLabel, string $itemLabel): string {
        if ($itemLabel === 'Dashboard') {
          return '<svg class="admin-nav__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 10.5L12 3l9 7.5"/><path d="M5 9.5V20a1 1 0 0 0 1 1h4v-6h4v6h4a1 1 0 0 0 1-1V9.5"/></svg>';
        }
        if ($groupLabel === 'เบอร์') {
          return '<svg class="admin-nav__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="6" y="2.5" width="12" height="19" rx="2.5"/><path d="M10.5 18h3"/></svg>';
        }
        if ($groupLabel === 'ใบเสนอราคา / ใบแจ้งหนี้') {
          return '<svg class="admin-nav__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"/><path d="M14 3v5h5"/><path d="M9 13h6"/><path d="M9 17h4"/></svg>';
        }
        if ($groupLabel === 'ลูกค้าและการติดต่อ') {
          return '<svg class="admin-nav__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17 21v-2a4 4 0 0 0-4-4H7a4 4 0 0 0-4 4v2"/><circle cx="10" cy="7" r="4"/><path d="M21 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>';
        }
        if ($groupLabel === 'เนื้อหา') {
          return '<svg class="admin-nav__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 5.5A2.5 2.5 0 0 1 6.5 3H20v18H6.5A2.5 2.5 0 0 1 4 18.5z"/><path d="M8 7h8"/><path d="M8 11h8"/><path d="M8 15h5"/></svg>';
        }
        return '<svg class="admin-nav__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09a1.65 1.65 0 0 0-1-1.51 1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09a1.65 1.65 0 0 0 1.51-1 1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33h.01a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51h.01a1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82v.01a1.65 1.65 0 0 0 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>';
      };
    @endphp

    <header class="admin-topbar">
      <div class="admin-shell admin-topbar__inner">
        <div class="admin-topbar__left">
          <a href="{{ route('admin.dashboard') }}" class="admin-brand admin-topbar__brand" aria-label="Supernumber Admin">
            <span class="admin-brand__mark" aria-hidden="true">
              <img
                src="{{ asset('images/supernumber-logo.png') }}?v={{ substr(md5_file(public_path('images/supernumber-logo.png')), 0, 8) }}"
                alt=""
                class="admin-brand__mark-img"
                width="257"
                height="480"
                decoding="async"
              />
            </span>
            <span class="admin-brand__text">
              <span class="admin-brand__title">Supernumber</span>
              <span class="admin-brand__subtitle">Admin Panel</span>
            </span>
          </a>

          @if ($showAdminSidebar && $activeItemLabel)
            <div class="admin-topbar__crumb" aria-label="ตำแหน่งปัจจุบัน">
              <span>{{ $activeGroupLabel }}</span>
              <span aria-hidden="true">/</span>
              <span class="admin-topbar__crumb-current">{{ $activeItemLabel }}</span>
            </div>
          @endif
        </div>

        <div class="admin-topbar__actions">
          @if ($showAdminSidebar)
            <div class="admin-topbar__user">
              <span class="admin-topbar__avatar" aria-hidden="true">{{ $adminInitial }}</span>
              <span class="admin-topbar__user-info">
                <span class="admin-topbar__user-name">{{ $adminDisplayName !== '' ? $adminDisplayName : 'ผู้ดูแลระบบ' }}</span>
                <span class="admin-topbar__user-role">{{ $adminRoleLabel }}@if ($adminDisplayId !== null) &middot; #{{ $adminDisplayId }}@endif</span>
              </span>
            </div>

            <button type="button" class="admin-menu-toggle" id="admin-menu-toggle" aria-expanded="false" aria-controls="admin-mobile-nav">
              <span></span>
              <span></span>
              <span></span>
            </button>
          @endif
        </div>
      </div>
    </header>

    <main class="admin-page">
      <div class="admin-shell">
        @if ($showAdminSidebar)
          <nav id="admin-mobile-nav" class="admin-mobile-nav" aria-label="เมนูผู้ดูแลระบบสำหรับมือถือ">
            <div class="admin-user-panel">
              <div class="admin-user-panel__label">ผู้ใช้งานปัจจุบัน</div>
              <div class="admin-user-panel__name">{{ $adminDisplayName !== '' ? $adminDisplayName : 'ผู้ดูแลระบบ' }}</div>
              <div class="admin-user-panel__meta">
                <span class="admin-user-panel__pill admin-user-panel__pill--role">{{ $adminRoleLabel }}</span>
                @if ($adminDisplayId !== null)
                  <span class="admin-user-panel__pill">ID #{{ $adminDisplayId }}</span>
                @endif
              </div>
            </div>
            <div class="admin-nav">
              <div class="admin-nav__sections">
                @foreach ($adminNavGroups as $group)
                  <div class="admin-nav__section">
                    <div class="admin-nav__section-head">
                      <div class="admin-nav__section-label">{{ $group['label'] }}</div>
                      <div class="admin-nav__section-count">{{ count($group['items']) }}</div>
                    </div>
                    <div class="admin-nav__section-links">
                      @foreach ($group['items'] as $item)
                        <a href="{{ $item['url'] }}" class="admin-nav__link @if ($item['active']) is-active @endif">
                          <span class="admin-nav__link-main">
                            {!! $renderNavIcon($group['label'], $item['label']) !!}
                            <span class="admin-nav__link-text">{{ $item['label'] }}</span>
                          </span>
                          @if (!empty($item['badge']))
                            <span class="admin-nav__link-badge">{{ $item['badge'] }}</span>
                          @endif
                        </a>
                      @endforeach
                    </div>
                  </div>
                @endforeach
              </div>
              <form action="{{ route('admin.logout') }}" method="post" class="admin-nav__logout admin-logout-confirm">
                @csrf
                <button type="submit" class="admin-nav__link admin-nav__link--danger">
                  <svg class="admin-nav__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                  <span>ออกจากระบบ</span>
                </button>
              </form>
            </div>
          </nav>
        @endif

        <div class="@if ($showAdminSidebar) admin-layout @endif">
          @if ($showAdminSidebar)
            <aside class="admin-sidebar">
              <div class="admin-sidebar-stack">
                <div class="admin-sidebar__brand">
                  <a href="{{ route('admin.dashboard') }}" class="admin-brand" aria-label="Supernumber Admin">
                    <span class="admin-brand__mark" aria-hidden="true">
              <img
                src="{{ asset('images/supernumber-logo.png') }}?v={{ substr(md5_file(public_path('images/supernumber-logo.png')), 0, 8) }}"
                alt=""
                class="admin-brand__mark-img"
                width="257"
                height="480"
                decoding="async"
              />
            </span>
                    <span class="admin-brand__text">
                      <span class="admin-brand__title">Supernumber</span>
                      <span class="admin-brand__subtitle">Admin Panel</span>
                    </span>
                  </a>
                </div>

                <nav class="admin-nav" aria-label="เมนูผู้ดูแลระบบ">
                  <div class="admin-nav__sections">
                    @foreach ($adminNavGroups as $group)
                      <div class="admin-nav__section">
                        <div class="admin-nav__section-head">
                          <div class="admin-nav__section-label">{{ $group['label'] }}</div>
                          <div class="admin-nav__section-count">{{ count($group['items']) }}</div>
                        </div>
                        <div class="admin-nav__section-links">
                          @foreach ($group['items'] as $item)
                            <a href="{{ $item['url'] }}" class="admin-nav__link @if ($item['active']) is-active @endif">
                              <span class="admin-nav__link-main">
                                {!! $renderNavIcon($group['label'], $item['label']) !!}
                                <span class="admin-nav__link-text">{{ $item['label'] }}</span>
                              </span>
                              @if (!empty($item['badge']))
                                <span class="admin-nav__link-badge">{{ $item['badge'] }}</span>
                              @endif
                            </a>
                          @endforeach
                        </div>
                      </div>
                    @endforeach
                  </div>

                  <form action="{{ route('admin.logout') }}" method="post" class="admin-nav__logout admin-logout-confirm">
                    @csrf
                    <button type="submit" class="admin-nav__link admin-nav__link--danger">
                      <svg class="admin-nav__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                      <span>ออกจากระบบ</span>
                    </button>
                  </form>
                </nav>
              </div>
            </aside>
          @endif

          <section class="admin-content">
            @yield('content')

            @if (session('admin_authenticated'))
              <footer class="admin-footer">
                <div class="admin-footer__inner">
                  <span class="admin-footer__meta">
                    <span class="admin-footer__dot" aria-hidden="true"></span>
                    <span>&copy; {{ now()->year }}</span>
                  </span>
                  <span>Supernumber admin console.</span>
                </div>
              </footer>
            @endif
          </section>
        </div>
      </div>
    </main>

    <script>
      (() => {
        const toggle = document.getElementById("admin-menu-toggle");
        const menu = document.getElementById("admin-mobile-nav");

        if (!toggle || !menu) return;

        toggle.addEventListener("click", () => {
          const isOpen = menu.classList.toggle("is-open");
          toggle.setAttribute("aria-expanded", isOpen ? "true" : "false");
          document.body.classList.toggle("admin-menu-open", isOpen);
        });

        menu.addEventListener("click", (event) => {
          if (!event.target.closest("a")) return;
          menu.classList.remove("is-open");
          toggle.setAttribute("aria-expanded", "false");
          document.body.classList.remove("admin-menu-open");
        });
      })();
    </script>
    @stack('scripts')
  </body>
</html>
