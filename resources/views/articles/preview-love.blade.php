@extends('layouts.app')

@section('body_class', 'home-scale-soft')
@section('title', $hero['title'] . ' | ตัวอย่างรูปแบบบทความ Supernumber')
@section('meta_description', $hero['subtitle'])
@section('robots', 'noindex, nofollow')
@section('canonical', route('articles.preview.love-number-pairs'))

@push('styles')
  <link rel="stylesheet" href="{{ asset('css/article.css') }}?v={{ substr(md5_file(public_path('css/article.css')), 0, 8) }}" />
  <style>
    .love-preview-page {
      padding: 28px 0 64px;
    }

    .love-preview-shell {
      max-width: 1120px;
      margin: 0 auto;
    }

    .love-preview-topbar {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 12px;
      flex-wrap: wrap;
      margin-bottom: 18px;
    }

    .love-preview-back {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      color: #6f553c;
      text-decoration: none;
      font-weight: 600;
      font-size: 14px;
      transition: color 0.2s ease;
    }

    .love-preview-back:hover {
      color: #2a2321;
    }

    .love-preview-badge {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      padding: 6px 14px;
      border-radius: 999px;
      background: rgba(216, 163, 74, 0.14);
      border: 1px solid rgba(216, 163, 74, 0.42);
      color: #7c5216;
      font-size: 13px;
      font-weight: 600;
    }

    .love-preview-hero {
      background: #fff;
      border: 1px solid rgba(42, 35, 33, 0.1);
      border-radius: 24px;
      overflow: hidden;
      box-shadow: 0 20px 44px rgba(38, 29, 24, 0.08);
      margin-bottom: 32px;
    }

    .love-preview-hero__media {
      position: relative;
      aspect-ratio: 16 / 9;
      max-height: 460px;
      width: 100%;
      overflow: hidden;
      background: #1f1914;
    }

    .love-preview-hero__media img {
      width: 100%;
      height: 100%;
      object-fit: cover;
      display: block;
    }

    .love-preview-hero__media::after {
      content: "";
      position: absolute;
      inset: 0;
      background: linear-gradient(180deg, rgba(26, 22, 18, 0.05) 35%, rgba(26, 22, 18, 0.72) 100%);
      pointer-events: none;
    }

    .love-preview-hero__overlay {
      position: absolute;
      left: 0;
      right: 0;
      bottom: 0;
      z-index: 2;
      padding: 28px 32px;
      color: #fff;
    }

    .love-preview-hero__kicker {
      display: inline-block;
      color: #f4d38b;
      font-size: 12px;
      font-weight: 700;
      letter-spacing: 0.18em;
      text-transform: uppercase;
      margin-bottom: 8px;
    }

    .love-preview-hero__title {
      margin: 0;
      font-size: clamp(24px, 3.4vw, 38px);
      line-height: 1.28;
      font-weight: 700;
      color: #fff;
      text-shadow: 0 2px 16px rgba(0, 0, 0, 0.35);
    }

    .love-preview-hero__body {
      padding: 24px 32px 28px;
      background: #fff;
    }

    .love-preview-hero__subtitle {
      margin: 0 0 18px;
      color: #554940;
      font-size: 16px;
      line-height: 1.75;
    }

    .love-preview-jump {
      display: flex;
      align-items: center;
      gap: 10px;
      flex-wrap: wrap;
    }

    .love-preview-jump__label {
      font-size: 13px;
      font-weight: 600;
      color: #7d6d60;
      margin-right: 4px;
    }

    .love-preview-jump__pill {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      padding: 8px 16px;
      border-radius: 999px;
      background: #faf6ef;
      border: 1px solid rgba(216, 163, 74, 0.4);
      color: #3d2c1e;
      text-decoration: none;
      font-size: 14px;
      font-weight: 600;
      transition: all 0.2s ease;
    }

    .love-preview-jump__pill:hover {
      background: #1a1612;
      border-color: #1a1612;
      color: #f4d38b;
      transform: translateY(-1px);
    }

    .love-preview-jump__pill--accent {
      background: #1a1612;
      border-color: #1a1612;
      color: #f4d38b;
    }

    .love-preview-jump__pill--accent:hover {
      background: #3a2b1d;
      border-color: #3a2b1d;
      color: #fff;
    }

    .love-story-list {
      display: flex;
      flex-direction: column;
      gap: 24px;
    }

    .love-story-section {
      background: #fff;
      border: 1px solid rgba(42, 35, 33, 0.1);
      border-radius: 24px;
      overflow: hidden;
      box-shadow: 0 16px 36px rgba(38, 29, 24, 0.06);
      scroll-margin-top: 96px;
    }

    .love-story-card {
      display: grid;
      grid-template-columns: 340px minmax(0, 1fr);
      gap: 28px;
      padding: 28px;
      align-items: center;
    }

    .love-story-card__media {
      position: relative;
      border-radius: 18px;
      overflow: hidden;
      aspect-ratio: 1 / 1;
      background: #1f1914;
      box-shadow: 0 12px 28px rgba(26, 22, 18, 0.14);
    }

    .love-story-card__media img {
      width: 100%;
      height: 100%;
      object-fit: cover;
      display: block;
    }

    .love-story-card__pair-tag {
      position: absolute;
      top: 14px;
      left: 14px;
      padding: 6px 14px;
      border-radius: 999px;
      background: rgba(26, 22, 18, 0.84);
      border: 1px solid rgba(244, 211, 139, 0.55);
      color: #f4d38b;
      font-size: 14px;
      font-weight: 700;
      letter-spacing: 0.04em;
      backdrop-filter: blur(6px);
    }

    .love-story-card__step {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      font-size: 12px;
      font-weight: 700;
      letter-spacing: 0.14em;
      text-transform: uppercase;
      color: #9c6a24;
      margin-bottom: 8px;
    }

    .love-story-card__title {
      margin: 0;
      font-size: clamp(22px, 2.4vw, 28px);
      line-height: 1.35;
      color: #1a1612;
      font-weight: 700;
    }

    .love-story-card__tagline {
      margin: 6px 0 14px;
      font-size: 15px;
      font-weight: 600;
      color: #8b5a1f;
    }

    .love-story-card__summary {
      margin: 0 0 16px;
      color: #4a4038;
      font-size: 15.5px;
      line-height: 1.8;
    }

    .love-story-card__highlights {
      list-style: none;
      margin: 0 0 18px;
      padding: 0;
      display: flex;
      flex-direction: column;
      gap: 8px;
    }

    .love-story-card__highlights li {
      display: flex;
      align-items: flex-start;
      gap: 10px;
      color: #2f2722;
      font-size: 14.5px;
      line-height: 1.65;
    }

    .love-story-card__check {
      flex-shrink: 0;
      width: 20px;
      height: 20px;
      margin-top: 2px;
      border-radius: 50%;
      background: rgba(216, 163, 74, 0.16);
      color: #8b5a1f;
      display: inline-flex;
      align-items: center;
      justify-content: center;
    }

    .love-story-card__fit {
      padding: 12px 16px;
      border-radius: 14px;
      background: #faf6ef;
      border-left: 3px solid #d8a34a;
      color: #4f4135;
      font-size: 14px;
      line-height: 1.65;
    }

    .love-story-card__fit strong {
      color: #1a1612;
    }

    .love-story-card__footer {
      margin-top: 16px;
      display: flex;
      align-items: center;
      justify-content: flex-end;
    }

    .love-story-card__jump-link {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      color: #8b5a1f;
      font-size: 14px;
      font-weight: 600;
      text-decoration: none;
      transition: color 0.2s ease, transform 0.2s ease;
    }

    .love-story-card__jump-link:hover {
      color: #1a1612;
      transform: translateY(1px);
    }

    /* Unified Recommended Numbers Block at the bottom */
    .love-unified-numbers {
      margin-top: 36px;
      padding: 28px;
      border-radius: 24px;
      background: linear-gradient(180deg, #ffffff 0%, #f9f4ea 100%);
      border: 1px solid rgba(216, 163, 74, 0.28);
      box-shadow: 0 20px 44px rgba(38, 29, 24, 0.08);
      scroll-margin-top: 96px;
    }

    .love-unified-numbers__header {
      display: flex;
      align-items: flex-end;
      justify-content: space-between;
      gap: 16px;
      flex-wrap: wrap;
      margin-bottom: 20px;
    }

    .love-unified-numbers__kicker {
      display: inline-block;
      font-size: 12px;
      font-weight: 700;
      letter-spacing: 0.16em;
      text-transform: uppercase;
      color: #9c6a24;
      margin-bottom: 4px;
    }

    .love-unified-numbers__title {
      margin: 0;
      font-size: clamp(22px, 2.5vw, 28px);
      font-weight: 700;
      color: #1a1612;
      line-height: 1.3;
    }

    .love-unified-numbers__sub {
      margin: 6px 0 0;
      font-size: 14.5px;
      color: #6d5f54;
    }

    .love-unified-numbers__more {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      padding: 9px 18px;
      border-radius: 999px;
      background: #fff;
      border: 1px solid rgba(42, 35, 33, 0.16);
      color: #3a2d22;
      text-decoration: none;
      font-size: 14px;
      font-weight: 600;
      transition: all 0.2s ease;
    }

    .love-unified-numbers__more:hover {
      background: #1a1612;
      border-color: #1a1612;
      color: #f4d38b;
    }

    .love-unified-numbers__tabs {
      display: flex;
      align-items: center;
      gap: 10px;
      flex-wrap: wrap;
      margin-bottom: 22px;
      padding-bottom: 18px;
      border-bottom: 1px solid rgba(42, 35, 33, 0.08);
    }

    .love-pair-tab {
      appearance: none;
      border: 1px solid rgba(42, 35, 33, 0.14);
      background: #fff;
      color: #46382d;
      border-radius: 999px;
      padding: 9px 18px;
      font-family: inherit;
      font-size: 14px;
      font-weight: 600;
      cursor: pointer;
      display: inline-flex;
      align-items: center;
      gap: 8px;
      transition: all 0.2s ease;
    }

    .love-pair-tab:hover {
      border-color: #d8a34a;
      color: #1a1612;
    }

    .love-pair-tab.is-active {
      background: #1a1612;
      border-color: #1a1612;
      color: #f4d38b;
      box-shadow: 0 6px 16px rgba(26, 22, 18, 0.16);
    }

    .love-pair-tab__count {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      min-width: 22px;
      height: 22px;
      padding: 0 6px;
      border-radius: 999px;
      background: rgba(42, 35, 33, 0.08);
      color: inherit;
      font-size: 12px;
      font-weight: 700;
    }

    .love-pair-tab.is-active .love-pair-tab__count {
      background: rgba(244, 211, 139, 0.18);
      color: #f4d38b;
    }

    .love-number-item[hidden] {
      display: none !important;
    }

    /* Reuse exact homepage/article number card sizing for visual consistency */
    .love-unified-numbers .number-card--home {
      min-height: 168px !important;
      padding: 10px !important;
      border-radius: 12px !important;
      background: #fff !important;
      box-shadow: 0 8px 22px rgba(45, 33, 24, 0.08) !important;
      border: 1px solid rgba(0, 0, 0, 0.05) !important;
    }

    .love-unified-numbers .card-top {
      font-size: 21px !important;
      padding: 12px 10px !important;
      border-radius: 12px !important;
      background: #1a1612 !important;
      color: #fff !important;
      font-weight: 800 !important;
      letter-spacing: 0.06em !important;
      box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1) !important;
      white-space: nowrap !important;
    }

    .love-unified-numbers .card-topic-icons {
      gap: 5px !important;
      margin-top: 5px !important;
      min-height: 32px !important;
      max-height: 32px !important;
    }

    .love-unified-numbers .card-topic-icon {
      width: 28px !important;
      height: 28px !important;
      font-size: 13px !important;
    }

    .love-unified-numbers .card-network-main,
    .love-unified-numbers .card-network-suffix {
      font-size: 13.5px !important;
    }

    .love-unified-numbers .card-meta-plan,
    .love-unified-numbers .card-meta-price,
    .love-unified-numbers .card-meta-plan *,
    .love-unified-numbers .card-meta-price * {
      font-size: 12.8px !important;
      color: #1a1612 !important;
      white-space: nowrap !important;
      letter-spacing: -0.01em !important;
    }

    .love-unified-numbers .card-btn {
      font-size: 14px !important;
      min-height: 34px !important;
      height: 34px !important;
      border-radius: 12px !important;
      margin-top: 6px !important;
      background: #e1b155 !important;
      color: #4b382a !important;
      box-shadow: 0 4px 12px rgba(225, 177, 85, 0.2) !important;
    }

    .love-unified-numbers .home-card-grid[data-view=grid] {
      display: grid;
      grid-template-columns: repeat(4, minmax(0, 1fr)) !important;
      gap: 14px !important;
    }

    .love-unified-numbers__empty {
      padding: 20px;
      border-radius: 14px;
      background: #fff;
      border: 1px dashed rgba(42, 35, 33, 0.22);
      text-align: center;
      color: #6b5e54;
      font-size: 14px;
    }

    .love-preview-cta {
      margin-top: 32px;
      padding: 32px;
      border-radius: 24px;
      background: linear-gradient(130deg, #1f1914 0%, #38291d 100%);
      color: #fff;
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 24px;
      flex-wrap: wrap;
      box-shadow: 0 18px 40px rgba(26, 22, 18, 0.16);
    }

    .love-preview-cta__copy {
      max-width: 640px;
    }

    .love-preview-cta__kicker {
      font-size: 12px;
      letter-spacing: 0.16em;
      text-transform: uppercase;
      color: #f4d38b;
      font-weight: 700;
      margin-bottom: 6px;
    }

    .love-preview-cta__title {
      margin: 0 0 8px;
      font-size: clamp(20px, 2.5vw, 26px);
      line-height: 1.35;
      color: #fff;
    }

    .love-preview-cta__desc {
      margin: 0;
      color: rgba(255, 255, 255, 0.84);
      font-size: 15px;
      line-height: 1.7;
    }

    .love-preview-cta__actions {
      display: flex;
      align-items: center;
      gap: 12px;
      flex-wrap: wrap;
    }

    .love-preview-cta__btn {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      padding: 12px 22px;
      border-radius: 12px;
      font-size: 15px;
      font-weight: 700;
      text-decoration: none;
      transition: transform 0.2s ease, opacity 0.2s ease;
    }

    .love-preview-cta__btn:hover {
      transform: translateY(-1px);
    }

    .love-preview-cta__btn--primary {
      background: #e1b155;
      color: #2b1f14;
    }

    .love-preview-cta__btn--secondary {
      background: rgba(255, 255, 255, 0.1);
      border: 1px solid rgba(255, 255, 255, 0.26);
      color: #fff;
    }

    @media (max-width: 985px) {
      .love-story-card {
        grid-template-columns: 1fr;
        gap: 20px;
        padding: 20px;
      }

      .love-story-card__media {
        max-width: 420px;
        width: 100%;
        margin: 0 auto;
      }

      .love-unified-numbers {
        padding: 22px 16px;
      }

      .love-unified-numbers .home-card-grid[data-view=grid] {
        grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
        gap: 12px !important;
      }
    }

    @media (max-width: 680px) {
      .love-preview-page {
        padding: 18px 0 48px;
      }

      .love-preview-hero__media {
        aspect-ratio: 4 / 3;
      }

      .love-preview-hero__overlay {
        padding: 18px;
      }

      .love-preview-hero__body {
        padding: 18px;
      }

      .love-unified-numbers .home-card-grid[data-view=grid] {
        grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
        gap: 10px !important;
      }

      .love-preview-cta {
        padding: 22px 18px;
      }
    }
  </style>
@endpush

@section('content')
  @php
    $totalAvailableCount = collect($sections)->sum(fn (array $section): int => $section['numbers']->count());
    $allLoveNumbersUrl = route('numbers.index', ['topic' => ['ความรัก/เสน่ห์']]);
  @endphp

  <main class="love-preview-page container">
    <div class="love-preview-shell">
      <div class="love-preview-topbar">
        <a href="{{ route('articles.index') }}" class="love-preview-back">
          <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M19 12H5" />
            <path d="m12 19-7-7 7-7" />
          </svg>
          กลับไปหน้าบทความ
        </a>
        <span class="love-preview-badge">
          หน้าตัวอย่างรูปแบบที่ 1 : บล็อกภาพคู่เลข + โซนเบอร์ว่างรวมด้านล่าง
        </span>
      </div>

      <header class="love-preview-hero">
        <div class="love-preview-hero__media">
          <img src="{{ $hero['image'] }}" alt="{{ $hero['image_alt'] }}" loading="eager" decoding="async" />
          <div class="love-preview-hero__overlay">
            <span class="love-preview-hero__kicker">{{ $hero['kicker'] }}</span>
            <h1 class="love-preview-hero__title">{{ $hero['title'] }}</h1>
          </div>
        </div>
        <div class="love-preview-hero__body">
          <p class="love-preview-hero__subtitle">
            รวมคู่เลขความรักยอดนิยมในรูปแบบการ์ดภาพประกอบสะอาดตา อ่านไล่เรียงแต่ละคู่เลขได้ต่อเนื่องไม่สะดุด พร้อมโซนคัดเบอร์ว่างจริงจากระบบรวมไว้ให้เลือกจองด้านล่างในจุดเดียว
          </p>
          <nav class="love-preview-jump" aria-label="เลือกดูคู่เลขความรัก">
            <span class="love-preview-jump__label">ข้ามไปยังหัวข้อ:</span>
            @foreach ($sections as $section)
              <a href="#{{ $section['id'] }}" class="love-preview-jump__pill">
                <span>{{ $section['pair_badge'] }}</span>
              </a>
            @endforeach
            <a href="#recommended-numbers" class="love-preview-jump__pill love-preview-jump__pill--accent">
              <span>ดูเบอร์ว่างทั้งหมด ({{ $totalAvailableCount }})</span>
            </a>
          </nav>
        </div>
      </header>

      <div class="love-story-list">
        @foreach ($sections as $index => $section)
          <section id="{{ $section['id'] }}" class="love-story-section">
            <div class="love-story-card">
              <div class="love-story-card__media">
                <img src="{{ $section['image'] }}" alt="{{ $section['image_alt'] }}" loading="lazy" decoding="async" />
                <span class="love-story-card__pair-tag">{{ $section['pair_badge'] }}</span>
              </div>

              <div class="love-story-card__content">
                <span class="love-story-card__step">คู่เลขแนะนำลำดับที่ {{ $index + 1 }}</span>
                <h2 class="love-story-card__title">{{ $section['title'] }}</h2>
                <p class="love-story-card__tagline">{{ $section['tagline'] }}</p>
                <p class="love-story-card__summary">{{ $section['summary'] }}</p>

                <ul class="love-story-card__highlights">
                  @foreach ($section['highlights'] as $highlight)
                    <li>
                      <span class="love-story-card__check" aria-hidden="true">
                        <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round">
                          <polyline points="20 6 9 17 4 12" />
                        </svg>
                      </span>
                      <span>{{ $highlight }}</span>
                    </li>
                  @endforeach
                </ul>

                <div class="love-story-card__fit">
                  <strong>เหมาะสำหรับ:</strong> {{ $section['suitable_for'] }}
                </div>

                @if ($section['numbers']->isNotEmpty())
                  <div class="love-story-card__footer">
                    <a href="#recommended-numbers" class="love-story-card__jump-link" data-jump-pair="{{ $section['id'] }}">
                      <span>ดูเบอร์ว่างคู่เลข {{ $section['pair_badge'] }} ด้านล่าง</span>
                      <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M12 5v14" />
                        <path d="m19 12-7 7-7-7" />
                      </svg>
                    </a>
                  </div>
                @endif
              </div>
            </div>
          </section>
        @endforeach
      </div>

      <section id="recommended-numbers" class="love-unified-numbers" aria-labelledby="recommended-numbers-heading">
        <div class="love-unified-numbers__header">
          <div>
            <span class="love-unified-numbers__kicker">Available Numbers</span>
            <h2 id="recommended-numbers-heading" class="love-unified-numbers__title">เบอร์มงคลความรักพร้อมจองทั้งหมด</h2>
            <p class="love-unified-numbers__sub">รวมเบอร์สถานะพร้อมจำหน่ายจากระบบแบบเรียลไทม์ เลือกกรองดูตามคู่เลขที่ถูกใจได้ทันที</p>
          </div>
          <a
            id="love-more-numbers-link"
            href="{{ $allLoveNumbersUrl }}"
            data-default-href="{{ $allLoveNumbersUrl }}"
            data-default-label="ดูเบอร์เสริมความรักทั้งหมด"
            class="love-unified-numbers__more"
          >
            <span id="love-more-numbers-label">ดูเบอร์เสริมความรักทั้งหมด</span>
            <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <path d="M5 12h14" />
              <path d="m12 5 7 7-7 7" />
            </svg>
          </a>
        </div>

        <div class="love-unified-numbers__tabs" role="tablist" aria-label="กรองเบอร์ตามคู่เลข">
          <button
            type="button"
            class="love-pair-tab is-active"
            role="tab"
            aria-selected="true"
            data-pair-filter="all"
            data-more-href="{{ $allLoveNumbersUrl }}"
            data-more-label="ดูเบอร์เสริมความรักทั้งหมด"
          >
            <span>ทั้งหมด</span>
            <span class="love-pair-tab__count">{{ $totalAvailableCount }}</span>
          </button>

          @foreach ($sections as $section)
            <button
              type="button"
              class="love-pair-tab"
              role="tab"
              aria-selected="false"
              data-pair-filter="{{ $section['id'] }}"
              data-more-href="{{ route('numbers.index', ['q' => $section['more_query']]) }}"
              data-more-label="ดูเบอร์ที่มีเลข {{ $section['more_query'] }} เพิ่มเติม"
            >
              <span>{{ $section['pair_badge'] }}</span>
              <span class="love-pair-tab__count">{{ $section['numbers']->count() }}</span>
            </button>
          @endforeach
        </div>

        @if ($totalAvailableCount > 0)
          <div class="home-card-grid" data-view="grid">
            @foreach ($sections as $section)
              @foreach ($section['numbers'] as $num)
                <div class="love-number-item" data-pair-group="{{ $section['id'] }}">
                  @include('partials.number-card', ['number' => $num])
                </div>
              @endforeach
            @endforeach
          </div>
          <div id="love-numbers-filter-empty" class="love-unified-numbers__empty" hidden>
            ขณะนี้ยังไม่มีเบอร์ว่างที่ตรงกับคู่เลขนี้ในคลัง สามารถเลือกดูเบอร์คู่เลขอื่นหรือดูเบอร์เสริมความรักทั้งหมดได้
          </div>
        @else
          <div class="love-unified-numbers__empty">
            ขณะนี้ยังไม่มีเบอร์ว่างที่ตรงกับคู่เลขเหล่านี้ในคลัง สามารถเลือกดูเบอร์เสริมความรักทั้งหมดได้ที่หน้ารวมเบอร์
          </div>
        @endif
      </section>

      <section class="love-preview-cta">
        <div class="love-preview-cta__copy">
          <div class="love-preview-cta__kicker">Supernumber Consultation</div>
          <h2 class="love-preview-cta__title">ต้องการให้ช่วยคัดเบอร์ความรักให้เหมาะกับพื้นฐานชีวิตคุณโดยเฉพาะ?</h2>
          <p class="love-preview-cta__desc">
            เลือกดูเบอร์มงคลหมวดความรักและเสน่ห์เพิ่มเติมในคลังเบอร์พร้อมใช้ หรือทักปรึกษาทีมงาน Supernumber เพื่อช่วยจัดวางคู่เลขให้ลงตัวทั้งความรัก การงาน และการเงิน
          </p>
        </div>
        <div class="love-preview-cta__actions">
          <a href="{{ $allLoveNumbersUrl }}" class="love-preview-cta__btn love-preview-cta__btn--primary">
            ดูเบอร์เสริมความรักทั้งหมด
          </a>
          <a href="{{ route('contact') }}" class="love-preview-cta__btn love-preview-cta__btn--secondary">
            ปรึกษาเปลี่ยนเบอร์
          </a>
        </div>
      </section>
    </div>
  </main>

  <script>
    (function () {
      const tabs = Array.from(document.querySelectorAll('[data-pair-filter]'));
      const items = Array.from(document.querySelectorAll('[data-pair-group]'));
      const jumpLinks = Array.from(document.querySelectorAll('[data-jump-pair]'));
      const moreLink = document.getElementById('love-more-numbers-link');
      const moreLabel = document.getElementById('love-more-numbers-label');
      const emptyBox = document.getElementById('love-numbers-filter-empty');

      if (!tabs.length) {
        return;
      }

      function applyFilter(pairId) {
        let visibleCount = 0;

        tabs.forEach((tab) => {
          const isMatch = tab.getAttribute('data-pair-filter') === pairId;
          tab.classList.toggle('is-active', isMatch);
          tab.setAttribute('aria-selected', isMatch ? 'true' : 'false');

          if (isMatch && moreLink && moreLabel) {
            const href = tab.getAttribute('data-more-href') || moreLink.getAttribute('data-default-href');
            const label = tab.getAttribute('data-more-label') || moreLink.getAttribute('data-default-label');
            if (href) moreLink.setAttribute('href', href);
            if (label) moreLabel.textContent = label;
          }
        });

        items.forEach((item) => {
          const matches = pairId === 'all' || item.getAttribute('data-pair-group') === pairId;
          item.hidden = !matches;
          if (matches) visibleCount += 1;
        });

        if (emptyBox) {
          emptyBox.hidden = visibleCount > 0;
        }
      }

      tabs.forEach((tab) => {
        tab.addEventListener('click', () => {
          applyFilter(tab.getAttribute('data-pair-filter') || 'all');
        });
      });

      jumpLinks.forEach((link) => {
        link.addEventListener('click', () => {
          const pairId = link.getAttribute('data-jump-pair');
          if (pairId) {
            applyFilter(pairId);
          }
        });
      });
    })();
  </script>
@endsection
