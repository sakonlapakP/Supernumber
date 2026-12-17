<!doctype html>
<html lang="th">
  <head>
    @php
      $staticPath = static fn (string $path): string => '/' . ltrim($path, '/');
      $versionedStaticPath = static fn (string $path): string => '/' . ltrim($path, '/') . '?v=' . substr(md5_file(public_path($path)), 0, 8);
      $cssHash = substr(md5_file(public_path('css/supernumber.css')), 0, 8);
      $gaMeasurementId = trim((string) config('services.ga4.measurement_id', ''));
    @endphp
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <meta name="format-detection" content="telephone=no" />
    <meta name="csrf-token" content="{{ csrf_token() }}" />
    <title>@yield('title', 'Supernumber')</title>
    <meta name="description" content="@yield('meta_description', 'ดูดวงเบอร์มือถือฟรี วิเคราะห์เสริมพลัง และคัดเบอร์มงคลที่เหมาะกับคุณ')" />
    <meta name="robots" content="@yield('robots', 'index, follow')" />
    <link rel="canonical" href="@yield('canonical', url()->current())" />
    <meta property="og:type" content="@yield('og_type', 'website')" />
    <meta property="og:title" content="@yield('og_title', 'Supernumber')" />
    <meta property="og:description" content="@yield('og_description', 'ดูดวงเบอร์มือถือฟรี วิเคราะห์เสริมพลัง และคัดเบอร์มงคลที่เหมาะกับคุณ')" />
    <meta property="og:url" content="@yield('og_url', url()->current())" />
    <meta property="og:image" content="@yield('og_image', asset('images/home_banner.jpg'))" />
    @hasSection('og_image_secure_url')
    <meta property="og:image:secure_url" content="@yield('og_image_secure_url')" />
    @endif
    <meta property="og:image:width" content="@yield('og_image_width', '1200')" />
    <meta property="og:image:height" content="@yield('og_image_height', '630')" />
    <meta property="og:image:type" content="@yield('og_image_type', 'image/jpeg')" />
    <meta name="twitter:card" content="@yield('twitter_card', 'summary_large_image')" />
    <meta name="theme-color" content="@yield('theme_color', '#2a2321')" />
    <link rel="shortcut icon" type="image/x-icon" href="{{ $versionedStaticPath('favicon-v2.ico') }}" />
    <link rel="icon" type="image/svg+xml" sizes="any" href="{{ $versionedStaticPath('favicon.svg') }}" />
    <link rel="icon" type="image/png" sizes="32x32" href="{{ $versionedStaticPath('favicon-32x32.png') }}" />
    <link rel="icon" type="image/png" sizes="16x16" href="{{ $versionedStaticPath('favicon-16x16.png') }}" />
    <link rel="apple-touch-icon" sizes="180x180" href="{{ $versionedStaticPath('apple-touch-icon.png') }}" />
    {{-- LCP image preload: imagesrcset lets browser pick correct size early --}}
    @hasSection('preload_image')
      <link rel="preload" as="image"
        href="@yield('preload_image')"
        @hasSection('preload_imagesrcset') imagesrcset="@yield('preload_imagesrcset')" @endif
        @hasSection('preload_imagesizes') imagesizes="@yield('preload_imagesizes')" @endif
        fetchpriority="high"
      />
    @endif
    {{-- Preload critical WOFF2 fonts to eliminate font blocking in critical path --}}
    <link rel="preload" as="font" type="font/woff2" href="/fonts/Kanit-400.woff2" crossorigin>
    <link rel="preload" as="font" type="font/woff2" href="/fonts/Kanit-600.woff2" crossorigin>
    <link rel="preload" as="font" type="font/woff2" href="/fonts/Kanit-700.woff2" crossorigin>
    {{-- Playfair Display (brand logo only): preconnect + non-blocking load --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preload" as="style" href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400..900;1,400..900&display=swap" onload="this.onload=null;this.rel='stylesheet'">
    <noscript><link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,400..900;1,400..900&display=swap" rel="stylesheet"></noscript>

    {{-- Critical CSS: must be synchronous to prevent FOUC/CLS --}}
    <link rel="stylesheet" href="{{ $versionedStaticPath('css/supernumber.css') }}" />

    {{-- Non-critical CSS: load asynchronously (below-fold card styles) --}}
    <link rel="preload" as="style" href="{{ $versionedStaticPath('css/cardNumber.css') }}" onload="this.onload=null;this.rel='stylesheet'">
    <noscript><link rel="stylesheet" href="{{ $versionedStaticPath('css/cardNumber.css') }}"></noscript>

    <link rel="preload" as="style" href="{{ $versionedStaticPath('css/cardList.css') }}" onload="this.onload=null;this.rel='stylesheet'">
    <noscript><link rel="stylesheet" href="{{ $versionedStaticPath('css/cardList.css') }}"></noscript>
    @stack('styles')
    <style>
        /* Precision Branding Overrides */
        .brand-mark {
            display: inline-flex !important;
            align-items: center !important;
            justify-content: center !important;
            width: auto !important;
            height: 46px !important;
            padding: 0 !important;
            border: 0 !important;
            border-radius: 0 !important;
            background: transparent !important;
            box-shadow: none !important;
            flex: 0 0 auto !important;
        }
        .brand-mark__img {
            display: block !important;
            height: 100% !important;
            width: auto !important;
            max-width: none !important;
            object-fit: contain !important;
        }
        .brand--footer .brand-mark {
            height: 54px !important;
        }
        @media (max-width: 768px) {
            .brand-mark {
                height: 40px !important;
            }
            .brand--footer .brand-mark {
                height: 48px !important;
            }
        }
        .brand-title {
            font-family: Kanit, sans-serif !important;
            -webkit-font-smoothing: antialiased !important;
            -moz-osx-font-smoothing: grayscale !important;
            font-weight: 800 !important;
            letter-spacing: 0.06em !important;
            line-height: 1.05 !important;
        }
        .brand-sub {
            font-family: Kanit, sans-serif !important;
            -webkit-font-smoothing: antialiased !important;
            -moz-osx-font-smoothing: grayscale !important;
            font-size: 11px !important;
            font-weight: 500 !important;
            letter-spacing: 0.01em !important;
            text-transform: none !important;
            line-height: 1.3 !important;
            color: rgba(241, 194, 109, 0.85) !important;
        }
        .brand--footer .brand-sub {
            font-size: 12px !important;
            letter-spacing: 0.01em !important;
        }
        @media (max-width: 768px) {
            .brand-sub {
                font-size: 10px !important;
            }
            .brand--footer .brand-sub {
                font-size: 11px !important;
            }
        }
        /* Unbreakable Link Color */
        #sn-cookie-consent .cookie-consent__link,
        .cookie-consent__link {
            color: #d8a34a !important;
            text-decoration: underline !important;
            opacity: 1 !important;
        }

        /* Mobile Friendly Tap Targets (SEO) */
        @media (max-width: 768px) {
            .card-btn, 
            .hero-input button, 
            .home-filter__submit, 
            .cta-btn,
            .numbers-pagination__link,
            .numbers-view-toggle__button,
            .nav-mobile__link {
                min-height: 48px !important;
                display: flex !important;
                align-items: center !important;
                justify-content: center !important;
            }
            .numbers-pagination__link {
                min-width: 44px !important;
            }
        }

        @media (max-width: 480px) {
            .card-top__dash {
                display: none !important;
            }
        }

        /* Card Icon Spacing Fix */
        .card-topic-icons {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 14px !important;
            margin-top: 6px;
        }

        /* Modal Fix */
        .privacy-modal {
            display: none !important;
        }

        /* Force Header to be on top of everything */
        header, .header, #header, nav, .nav-container, .topbar {
            z-index: 10000 !important;
            position: relative; /* ensure z-index works */
        }

        /* CSS-Only Modal Trigger Logic */
        #sn-privacy-toggle:checked ~ #privacy-modal {
            display: flex !important;
            opacity: 1 !important;
            visibility: visible !important;
        }
        #sn-privacy-toggle:checked ~ body {
            overflow: hidden !important;
        }
        
        .cookie-consent__button--settings {
            background: rgba(255, 255, 255, 0.05) !important;
            border: 1px solid rgba(216, 163, 74, 0.5) !important;
            color: #d8a34a !important;
            cursor: pointer !important;
            display: inline-flex !important;
            align-items: center !important;
            justify-content: center !important;
            text-decoration: none !important;
        }
        .cookie-consent__button--settings:hover {
            background: rgba(216, 163, 74, 0.1) !important;
            border-color: #d8a34a !important;
        }

        /* AIS Green Branding Override */
        .card-tier--network .card-network-main[data-network="ais"] {
            background-image: none !important;
            background: none !important;
            -webkit-text-fill-color: #8cc63f !important;
            color: #8cc63f !important;
            font-weight: 800 !important;
        }

        /* Responsive Cookie Consent for Mobile & iPhone */
        @media (max-width: 480px) {
            #sn-cookie-consent .cookie-consent__inner {
                padding: 16px 14px !important;
                gap: 12px !important;
                border-radius: 20px !important;
            }
            #sn-cookie-consent .cookie-consent__copy {
                gap: 4px !important;
            }
            #sn-cookie-consent .cookie-consent__title {
                font-size: clamp(15px, 4.5vw, 17px) !important;
                line-height: 1.3 !important;
            }
            #sn-cookie-consent .cookie-consent__text {
                font-size: clamp(11.5px, 3.2vw, 12.5px) !important;
                line-height: 1.45 !important;
            }
            #sn-cookie-consent .cookie-consent__actions {
                gap: 8px !important;
                margin-top: 4px !important;
            }
            #sn-cookie-consent .cookie-consent__button {
                min-height: 38px !important;
                padding: 8px 12px !important;
                font-size: clamp(12px, 3.5vw, 13px) !important;
                border-radius: 12px !important;
            }
        }

        /* Responsive Number List Cards on Mobile to Prevent Overlapping */
        @media (max-width: 600px) {
            body.home-scale-soft .home-card-grid[data-view="list"] .number-card--home,
            body.numbers-scale-soft .numbers-catalog-grid[data-view="list"] .number-card--home,
            body.numbers-scale-soft .numbers-catalog-grid[data-view="list"] .number-card--catalog {
                display: grid !important;
                grid-template-columns: 1fr auto !important;
                grid-template-areas: 
                    "left btn"
                    "body btn" !important;
                align-items: center !important;
                padding: 12px 14px !important;
                gap: 6px 12px !important;
                min-height: unset !important;
            }

            body.home-scale-soft .home-card-grid[data-view="list"] .number-card--home .card-left-group,
            body.numbers-scale-soft .numbers-catalog-grid[data-view="list"] .number-card--home .card-left-group,
            body.numbers-scale-soft .numbers-catalog-grid[data-view="list"] .number-card--catalog .card-left-group {
                grid-area: left !important;
                min-width: unset !important;
                gap: 2px !important;
            }

            body.home-scale-soft .home-card-grid[data-view="list"] .number-card--home .card-top,
            body.numbers-scale-soft .numbers-catalog-grid[data-view="list"] .number-card--home .card-top,
            body.numbers-scale-soft .numbers-catalog-grid[data-view="list"] .number-card--catalog .card-top {
                font-size: clamp(16px, 4.8vw, 19px) !important;
                line-height: 1.2 !important;
            }

            body.home-scale-soft .home-card-grid[data-view="list"] .number-card--home .card-topic-icons,
            body.numbers-scale-soft .numbers-catalog-grid[data-view="list"] .number-card--home .card-topic-icons,
            body.numbers-scale-soft .numbers-catalog-grid[data-view="list"] .number-card--catalog .card-topic-icons {
                gap: 6px !important;
                margin-top: 2px !important;
                max-width: unset !important;
            }

            body.home-scale-soft .home-card-grid[data-view="list"] .number-card--home .card-body,
            body.numbers-scale-soft .numbers-catalog-grid[data-view="list"] .number-card--home .card-body,
            body.numbers-scale-soft .numbers-catalog-grid[data-view="list"] .number-card--catalog .card-body {
                grid-area: body !important;
                display: flex !important;
                justify-content: flex-start !important;
                align-items: flex-start !important;
                padding: 0 !important;
                margin: 0 !important;
            }

            body.home-scale-soft .home-card-grid[data-view="list"] .number-card--home .card-meta-stack,
            body.numbers-scale-soft .numbers-catalog-grid[data-view="list"] .number-card--home .card-meta-stack,
            body.numbers-scale-soft .numbers-catalog-grid[data-view="list"] .number-card--catalog .card-meta-stack {
                align-items: flex-start !important;
                gap: 2px !important;
                white-space: normal !important;
            }

            body.home-scale-soft .home-card-grid[data-view="list"] .number-card--home .card-tier--network,
            body.numbers-scale-soft .numbers-catalog-grid[data-view="list"] .number-card--home .card-tier--network,
            body.numbers-scale-soft .numbers-catalog-grid[data-view="list"] .number-card--catalog .card-tier--network {
                font-size: clamp(12px, 3.5vw, 13.5px) !important;
                flex-wrap: wrap !important;
                gap: 2px 4px !important;
            }

            body.home-scale-soft .home-card-grid[data-view="list"] .number-card--home .card-network-main,
            body.home-scale-soft .home-card-grid[data-view="list"] .number-card--home .card-network-suffix,
            body.numbers-scale-soft .numbers-catalog-grid[data-view="list"] .number-card--home .card-network-main,
            body.numbers-scale-soft .numbers-catalog-grid[data-view="list"] .number-card--home .card-network-suffix,
            body.numbers-scale-soft .numbers-catalog-grid[data-view="list"] .number-card--catalog .card-network-main,
            body.numbers-scale-soft .numbers-catalog-grid[data-view="list"] .number-card--catalog .card-network-suffix {
                font-size: clamp(12px, 3.5vw, 13.5px) !important;
            }

            body.home-scale-soft .home-card-grid[data-view="list"] .number-card--home .card-network-suffix,
            body.numbers-scale-soft .numbers-catalog-grid[data-view="list"] .number-card--home .card-network-suffix,
            body.numbers-scale-soft .numbers-catalog-grid[data-view="list"] .number-card--catalog .card-network-suffix {
                margin-left: 0 !important;
            }

            body.home-scale-soft .home-card-grid[data-view="list"] .number-card--home .card-meta-plan,
            body.home-scale-soft .home-card-grid[data-view="list"] .number-card--home .card-meta-price,
            body.numbers-scale-soft .numbers-catalog-grid[data-view="list"] .number-card--home .card-meta-plan,
            body.numbers-scale-soft .numbers-catalog-grid[data-view="list"] .number-card--home .card-meta-price,
            body.numbers-scale-soft .numbers-catalog-grid[data-view="list"] .number-card--catalog .card-meta-plan,
            body.numbers-scale-soft .numbers-catalog-grid[data-view="list"] .number-card--catalog .card-meta-price {
                font-size: clamp(11px, 3.2vw, 12.5px) !important;
                margin: 0 !important;
            }

            body.home-scale-soft .home-card-grid[data-view="list"] .number-card--home .card-meta-plan *,
            body.home-scale-soft .home-card-grid[data-view="list"] .number-card--home .card-meta-price *,
            body.numbers-scale-soft .numbers-catalog-grid[data-view="list"] .number-card--home .card-meta-plan *,
            body.numbers-scale-soft .numbers-catalog-grid[data-view="list"] .number-card--home .card-meta-price *,
            body.numbers-scale-soft .numbers-catalog-grid[data-view="list"] .number-card--catalog .card-meta-plan *,
            body.numbers-scale-soft .numbers-catalog-grid[data-view="list"] .number-card--catalog .card-meta-price * {
                font-size: clamp(11px, 3.2vw, 12.5px) !important;
            }

            body.home-scale-soft .home-card-grid[data-view="list"] .number-card--home .card-btn,
            body.numbers-scale-soft .numbers-catalog-grid[data-view="list"] .number-card--home .card-btn,
            body.numbers-scale-soft .numbers-catalog-grid[data-view="list"] .number-card--catalog .card-btn {
                grid-area: btn !important;
                width: 80px !important;
                height: 34px !important;
                min-height: 34px !important;
                font-size: clamp(12px, 3.5vw, 13px) !important;
                border-radius: 999px !important;
            }
        }
    </style>
    @yield('seo_schema')
  </head>
  <body class="@yield('body_class')">
    @hasSection('hide_header')
    @else
      @include('partials.header')
    @endif

    <main>
      @yield('content')
    </main>

    @hasSection('hide_footer')
    @else
      @include('partials.footer')
    @endif

    <!-- Hidden Checkbox for CSS-Only Modal Trigger (CSP Proof) -->
    <input type="checkbox" id="sn-privacy-toggle" style="display: none !important;">

    <div id="sn-cookie-consent" class="cookie-consent" data-cookie-consent hidden>
      <div class="cookie-consent__inner">
        <div class="cookie-consent__copy">
          <h3 class="cookie-consent__title">ความยินยอมข้อมูลส่วนบุคคล</h3>
          <p class="cookie-consent__text">
            บริษัท ซุปเปอร์นัมเบอร์ จำกัด ใช้คุกกี้เพื่อมอบประสบการณ์การใช้งานเว็บไซต์ที่ดีที่สุดให้กับคุณ 
             <a href="{{ route('privacy') }}" class="cookie-consent__link" style="color: #d8a34a !important; text-decoration: underline !important; font-weight: 700 !important; display: inline !important; opacity: 1 !important;">ดูรายละเอียดนโยบายความเป็นส่วนตัว</a>
          </p>
        </div>
        <div class="cookie-consent__actions">
          <label for="sn-privacy-toggle" class="cookie-consent__button cookie-consent__button--settings">ตั้งค่าความเป็นส่วนตัว</label>
          <button type="button" class="cookie-consent__button cookie-consent__button--accept-all" data-cookie-accept-all>ให้ความยินยอมทั้งหมด</button>
        </div>
      </div>
    </div>

    <!-- Privacy Settings Modal -->
    <div class="privacy-modal" id="privacy-modal">
      <div class="privacy-modal__overlay"></div>
      <div class="privacy-modal__content">
        <div class="privacy-modal__header">
          <h2>ความยินยอมข้อมูลส่วนบุคคล</h2>
          <label for="sn-privacy-toggle" class="privacy-modal__close" aria-label="ปิด">&times;</label>
        </div>
        
        <div class="privacy-modal__body">
          <div class="privacy-modal__intro">
            <span style="color: #d8a34a; font-weight: 800;">บริษัท ซุปเปอร์นัมเบอร์ จำกัด</span> 
            ให้ความสำคัญต่อความเป็นส่วนตัวของลูกค้า เราจะทำงานอย่างดีที่สุดเพื่อรักษาความลับ และควบคุมข้อมูลส่วนบุคคลของคุณให้ปลอดภัย อย่างไรก็ตาม ลูกค้าสามารถเลือกที่จะให้หรือไม่ให้ความยินยอมก็ได้ โดยความยินยอมและการจัดการข้อมูลส่วนบุคคลจะถูกแบ่งเป็นสามหัวข้อเพื่อให้สิทธิอย่างเต็มที่
          </div>

          <div class="privacy-option-card">
            <div class="privacy-option-card__head">
              <h3>1. ความยินยอมในการให้ข้อมูลส่วนบุคคล</h3>
              <p>ความยินยอมในการเก็บรวบรวม ใช้ หรือเปิดเผยข้อมูลส่วนบุคคล เพื่อการลงชื่อเข้าใช้ และรับบริการต่างๆ รวมถึงการจัดทำเอกสารหรือสัญญา ตามวัตถุประสงค์ของลูกค้า <a href="{{ route('privacy') }}?tab=personal" target="_blank">ดูเพิ่มเติม</a></p>
            </div>
            <div class="privacy-option-card__controls">
              <label class="privacy-radio">
                <input type="radio" name="consent_personal" value="1" checked>
                <span class="privacy-radio__label">ยินยอม</span>
              </label>
              <label class="privacy-radio">
                <input type="radio" name="consent_personal" value="0">
                <span class="privacy-radio__label">ไม่ยินยอม</span>
              </label>
            </div>
          </div>

          <div class="privacy-option-card">
            <div class="privacy-option-card__head">
              <h3>2. ความยินยอมในการนำข้อมูลไปใช้เพื่อพัฒนาสินค้าหรือบริการให้ดียิ่งขึ้น</h3>
              <p>เพื่อให้ท่านได้รับความพึงพอใจต่อบริการของเราอย่างต่อเนื่อง ทางบริษัทจะปรับปรุงและพัฒนาสินค้าและบริการให้ดียิ่งขึ้น <a href="{{ route('privacy') }}?tab=development" target="_blank">ดูเพิ่มเติม</a></p>
            </div>
            <div class="privacy-option-card__controls">
              <label class="privacy-radio">
                <input type="radio" name="consent_dev" value="1" checked>
                <span class="privacy-radio__label">ยินยอม</span>
              </label>
              <label class="privacy-radio">
                <input type="radio" name="consent_dev" value="0">
                <span class="privacy-radio__label">ไม่ยินยอม</span>
              </label>
            </div>
          </div>

          <div class="privacy-option-card">
            <div class="privacy-option-card__head">
              <h3>3. ความยินยอมให้บริษัทนำเสนอผลิตภัณฑ์ บริการ หรือโปรโมชั่นพิเศษ</h3>
              <p>เพื่อให้ท่านไม่พลาดข้อเสนอพิเศษของผลิตภัณฑ์หรือบริการ ทางเราขอเรียนเชิญให้ท่านเข้าร่วมกิจกรรมต่างๆ <a href="{{ route('privacy') }}?tab=marketing" target="_blank">ดูเพิ่มเติม</a></p>
            </div>
            <div class="privacy-option-card__controls">
              <label class="privacy-radio">
                <input type="radio" name="consent_marketing" value="1" checked>
                <span class="privacy-radio__label">ยินยอม</span>
              </label>
              <label class="privacy-radio">
                <input type="radio" name="consent_marketing" value="0">
                <span class="privacy-radio__label">ไม่ยินยอม</span>
              </label>
            </div>
          </div>

          <p style="margin: 0; font-size: 13px; color: #7a6c62;">
            คุณสามารถอ่านรายละเอียดเพิ่มเติมได้ที่: <a href="{{ route('privacy') }}" target="_blank" style="color: #d8a34a; font-weight: 600; text-decoration: underline;">คลิก</a>
          </p>
        </div>

        <div class="privacy-modal__footer">
          <button type="button" class="privacy-modal__submit" data-privacy-save>ยืนยัน</button>
        </div>
      </div>
    </div>

    <script>
      (() => {
        const measurementId = @json($gaMeasurementId);

        const noopAnalytics = {
          enable: () => false,
          track: () => false,
          isEnabled: () => false,
        };

        if (!measurementId) {
          window.SupernumberAnalytics = noopAnalytics;
          return;
        }

        const storageKey = "supernumber_analytics_consent";
        let enabled = false;
        let scriptRequested = false;

        const sanitizeUrl = (value) => {
          if (!value) return "";

          try {
            const parsed = new URL(value, window.location.origin);
            return `${parsed.origin}${parsed.pathname}`;
          } catch (_) {
            return "";
          }
        };

        const pagePath = () => window.location.pathname || "/";
        const pageLocation = () => sanitizeUrl(window.location.href);
        const pageReferrer = () => sanitizeUrl(document.referrer);

        const loadScript = () => {
          if (scriptRequested) return;

          scriptRequested = true;

          const script = document.createElement("script");
          script.async = true;
          script.src = `https://www.googletagmanager.com/gtag/js?id=${encodeURIComponent(measurementId)}`;
          document.head.appendChild(script);
        };

        window.dataLayer = window.dataLayer || [];
        window.gtag = window.gtag || function gtag() {
          window.dataLayer.push(arguments);
        };

        const track = (eventName, params = {}) => {
          if (!enabled || !eventName) return false;

          const payload = {
            transport_type: "beacon",
            page_path: pagePath(),
            page_location: pageLocation(),
            page_referrer: pageReferrer(),
            ...params,
          };

          Object.keys(payload).forEach((key) => {
            if (payload[key] === "" || payload[key] === null || typeof payload[key] === "undefined") {
              delete payload[key];
            }
          });

          window.gtag("event", eventName, payload);

          return true;
        };

        const enable = () => {
          if (enabled) return true;

          loadScript();
          window.gtag("js", new Date());
          enabled = true;
          window.gtag("config", measurementId, {
            send_page_view: false,
            anonymize_ip: true,
            page_path: pagePath(),
            page_location: pageLocation(),
          });
          track("page_view", {
            page_title: document.title,
          });

          return true;
        };

        window.SupernumberAnalytics = {
          enable,
          track,
          isEnabled: () => enabled,
        };

        if (window.localStorage.getItem(storageKey)) {
          enable();
        }

        window.addEventListener("supernumber:analytics-consent-granted", enable);
      })();
    </script>

    <script>
      (() => {
        let startTime = performance.now();
        let maxScrollPct = 0;
        const reachedMilestones = new Set();
        const scrollMilestones = [25, 50, 75, 90];

        const getScrollDepth = () => {
          const scrollTop = window.scrollY || 0;
          const docHeight = Math.max(
            document.body.scrollHeight,
            document.documentElement.scrollHeight
          ) - window.innerHeight;
          if (docHeight <= 0) return 0;
          return Math.min(100, Math.round((scrollTop / docHeight) * 100));
        };

        window.addEventListener("scroll", () => {
          if (!window.SupernumberAnalytics?.isEnabled()) return;
          const depth = getScrollDepth();
          maxScrollPct = Math.max(maxScrollPct, depth);
          for (const m of scrollMilestones) {
            if (depth >= m && !reachedMilestones.has(m)) {
              reachedMilestones.add(m);
              window.SupernumberAnalytics.track("scroll", { percent_scrolled: m });
            }
          }
        }, { passive: true });

        const sendDuration = () => {
          if (!window.SupernumberAnalytics?.isEnabled()) return;
          const msec = Math.round(performance.now() - startTime);
          if (msec < 1000) return;
          window.SupernumberAnalytics.track("page_duration", {
            engagement_time_msec: msec,
            page_time_seconds: Math.round(msec / 1000),
            max_scroll_depth_pct: maxScrollPct,
          });
        };

        document.addEventListener("visibilitychange", () => {
          if (document.visibilityState === "hidden") {
            sendDuration();
          } else {
            startTime = performance.now();
          }
        });
        window.addEventListener("pagehide", sendDuration);
      })();
    </script>

    <script>
      (() => {
        const toggle = document.querySelector(".nav-toggle");
        const menu = document.getElementById("mobile-menu");

        if (!toggle || !menu) return;

        const closeMenu = () => {
          menu.classList.remove("is-open");
          toggle.setAttribute("aria-expanded", "false");
        };

        toggle.addEventListener("click", () => {
          const isOpen = menu.classList.toggle("is-open");
          toggle.setAttribute("aria-expanded", isOpen ? "true" : "false");
        });

        menu.addEventListener("click", (event) => {
          if (event.target.matches("a")) {
            closeMenu();
          }
        });
      })();

      (() => {
        const storageKey = "supernumber_analytics_consent";
        const banner = document.querySelector("[data-cookie-consent]");
        const modal = document.getElementById("privacy-modal");
        
        const trigger = document.querySelectorAll("[data-privacy-settings-trigger]");
        const acceptAllBtn = document.querySelector("[data-cookie-accept-all]");
        
        const closeModalBtn = document.querySelector("[data-privacy-modal-close]");
        const saveSettingsBtn = document.querySelector("[data-privacy-save]");

        if (!banner) return;

        const hideBanner = () => { banner.hidden = true; };
        const showBanner = () => { banner.hidden = false; };
        const openModal = () => { modal.hidden = false; document.body.style.overflow = "hidden"; };
        const closeModal = () => { modal.hidden = true; document.body.style.overflow = ""; };

        // Load saved state
        const savedConsent = window.localStorage.getItem(storageKey);
        if (savedConsent) {
          hideBanner();
        } else {
          showBanner();
        }

        // Action: Accept All
        if (acceptAllBtn) {
          acceptAllBtn.addEventListener("click", () => {
            const consent = { personal: true, dev: true, marketing: true, timestamp: Date.now() };
            window.localStorage.setItem(storageKey, JSON.stringify(consent));
            window.dispatchEvent(new CustomEvent("supernumber:analytics-consent-granted"));
            hideBanner();
          });
        }

        // Action: Open Settings
        if (trigger.length > 0) {
          trigger.forEach(btn => {
            btn.addEventListener("click", openModal);
          });
        }

        // Action: Close Modal
        if (closeModalBtn) {
          closeModalBtn.addEventListener("click", closeModal);
        }

        // Action: Save Settings
        if (saveSettingsBtn) {
          saveSettingsBtn.addEventListener("click", () => {
            const getVal = (name) => document.querySelector(`input[name="${name}"]:checked`).value === "1";
            const consent = {
              personal: getVal("consent_personal"),
              dev: getVal("consent_dev"),
              marketing: getVal("consent_marketing"),
              timestamp: Date.now()
            };
            window.localStorage.setItem(storageKey, JSON.stringify(consent));
            
            if (consent.personal || consent.dev) {
                window.dispatchEvent(new CustomEvent("supernumber:analytics-consent-granted"));
            }
            
            closeModal();
            hideBanner();
          });
        }
      })();

      (() => {
        const storageKey = "supernumber_analytics_consent";
        const readConsent = () => {
          try {
            const parsed = JSON.parse(window.localStorage.getItem(storageKey) || "{}");

            return {
              dev: parsed.dev === true,
              marketing: parsed.marketing === true,
            };
          } catch (error) {
            return { dev: false, marketing: false };
          }
        };

        const ensureHidden = (form, name, value) => {
          let input = form.querySelector(`input[name="${name}"]`);
          if (!input) {
            input = document.createElement("input");
            input.type = "hidden";
            input.name = name;
            form.appendChild(input);
          }
          input.value = value ? "1" : "0";
        };

        document.querySelectorAll("form").forEach((form) => {
          form.addEventListener("submit", () => {
            const consent = readConsent();
            ensureHidden(form, "consent_dev", consent.dev);
            ensureHidden(form, "consent_marketing", consent.marketing);
          });
        });
      })();
    </script>
    @stack('scripts')
  </body>
</html>
