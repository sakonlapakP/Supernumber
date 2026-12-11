@extends('layouts.app')

@section('title', 'ไม่พบหน้าที่คุณต้องการค้นหา (404) | Supernumber')
@section('meta_description', 'ขออภัย ไม่พบหน้าที่คุณต้องการค้นหา ลิงก์อาจถูกย้าย ลบออก หรือพิมพ์ URL ไม่ถูกต้อง คุณสามารถกลับหน้าหลักหรือค้นหาเบอร์มงคลที่ต้องการได้ที่ Supernumber')
@section('robots', 'noindex, follow')
@section('og_title', 'ไม่พบหน้าที่คุณต้องการค้นหา (404) | Supernumber')
@section('og_description', 'ขออภัย ไม่พบหน้าที่คุณต้องการค้นหา กรุณาตรวจสอบลิงก์หรือเลือกเมนูที่ต้องการบนเว็บไซต์ Supernumber')
@section('body_class', 'error-404-page')

@push('styles')
  <style>
    .error-404-section {
      position: relative;
      padding: clamp(40px, 6vw, 80px) 0 clamp(56px, 7vw, 92px);
      overflow: hidden;
    }

    .error-404-glow {
      position: absolute;
      width: 420px;
      height: 420px;
      border-radius: 50%;
      pointer-events: none;
      filter: blur(24px);
      opacity: 0.55;
    }

    .error-404-glow--left {
      top: -80px;
      left: -140px;
      background: radial-gradient(circle, rgba(216, 163, 74, 0.28) 0%, rgba(216, 163, 74, 0) 70%);
    }

    .error-404-glow--right {
      right: -120px;
      bottom: -80px;
      background: radial-gradient(circle, rgba(42, 35, 33, 0.14) 0%, rgba(42, 35, 33, 0) 70%);
    }

    .error-404-card {
      position: relative;
      z-index: 1;
      width: min(100%, 860px);
      margin: 0 auto;
      padding: clamp(28px, 4.5vw, 52px) clamp(20px, 4.5vw, 48px);
      border-radius: 32px;
      background: rgba(255, 255, 255, 0.92);
      border: 1px solid rgba(216, 163, 74, 0.24);
      box-shadow: 0 24px 56px rgba(42, 35, 33, 0.1);
      backdrop-filter: blur(12px);
      -webkit-backdrop-filter: blur(12px);
      text-align: center;
    }

    .error-404-badge {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      padding: 6px 16px;
      border-radius: 999px;
      background: rgba(216, 163, 74, 0.14);
      border: 1px solid rgba(216, 163, 74, 0.32);
      color: #8f6019;
      font-size: 13px;
      font-weight: 600;
      letter-spacing: 0.04em;
    }

    .error-404-badge__dot {
      width: 8px;
      height: 8px;
      border-radius: 50%;
      background: #d8a34a;
      box-shadow: 0 0 0 4px rgba(216, 163, 74, 0.22);
    }

    .error-404-code {
      margin-top: 14px;
      font-family: "Playfair Display", Georgia, "Times New Roman", serif;
      font-size: clamp(64px, 11vw, 112px);
      font-weight: 800;
      line-height: 1;
      letter-spacing: -0.03em;
      background: linear-gradient(135deg, #9d6a18 0%, #d8a34a 52%, #e8bc69 100%);
      -webkit-background-clip: text;
      background-clip: text;
      -webkit-text-fill-color: transparent;
      color: #c99235;
    }

    .error-404-title {
      margin-top: 12px;
      font-size: clamp(24px, 3.8vw, 34px);
      font-weight: 700;
      line-height: 1.3;
      color: #2a2321;
    }

    .error-404-desc {
      max-width: 600px;
      margin: 12px auto 0;
      font-size: clamp(14.5px, 1.8vw, 16px);
      line-height: 1.7;
      color: #6a5c52;
    }

    .error-404-path {
      display: inline-flex;
      flex-wrap: wrap;
      align-items: center;
      justify-content: center;
      gap: 6px;
      max-width: 100%;
      margin-top: 16px;
      padding: 8px 14px;
      border-radius: 12px;
      background: #f7f2e8;
      border: 1px dashed rgba(143, 96, 25, 0.28);
      font-size: 13px;
      color: #6a5c52;
    }

    .error-404-path code {
      font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
      font-size: 12.5px;
      color: #3b2f27;
      word-break: break-all;
    }

    .error-404-search {
      max-width: 560px;
      margin: 26px auto 0;
      padding: 18px;
      border-radius: 20px;
      background: linear-gradient(180deg, #faf6ee 0%, #f5ede0 100%);
      border: 1px solid rgba(216, 163, 74, 0.22);
      text-align: left;
    }

    .error-404-search__label {
      display: block;
      margin-bottom: 10px;
      font-size: 14px;
      font-weight: 600;
      color: #3b2f27;
    }

    .error-404-search__row {
      display: flex;
      gap: 10px;
      align-items: stretch;
    }

    .error-404-search__input {
      flex: 1;
      min-width: 0;
      min-height: 46px;
      padding: 10px 14px;
      border-radius: 12px;
      border: 1px solid rgba(73, 61, 52, 0.2);
      background: #fff;
      color: #2c2521;
      font-size: 15px;
      transition: border-color 0.2s ease, box-shadow 0.2s ease;
    }

    .error-404-search__input:focus {
      outline: none;
      border-color: #d8a34a;
      box-shadow: 0 0 0 3px rgba(216, 163, 74, 0.22);
    }

    .error-404-search__submit {
      min-height: 46px;
      padding: 10px 22px;
      border: none;
      border-radius: 12px;
      background: linear-gradient(135deg, #d8a34a 0%, #f1c26d 100%);
      color: #3a260c;
      font-size: 15px;
      font-weight: 700;
      cursor: pointer;
      white-space: nowrap;
      box-shadow: 0 10px 22px rgba(216, 163, 74, 0.28);
      transition: transform 0.2s ease, box-shadow 0.2s ease;
    }

    .error-404-search__submit:hover {
      transform: translateY(-1px);
      box-shadow: 0 14px 26px rgba(216, 163, 74, 0.36);
    }

    .error-404-chips {
      margin-top: 12px;
      display: flex;
      flex-wrap: wrap;
      align-items: center;
      gap: 8px;
    }

    .error-404-chips__title {
      font-size: 12.5px;
      color: #7a6b5e;
      margin-right: 2px;
    }

    .error-404-chip {
      display: inline-flex;
      align-items: center;
      padding: 5px 12px;
      border-radius: 999px;
      background: #fff;
      border: 1px solid rgba(216, 163, 74, 0.3);
      color: #4b3928;
      font-size: 12.5px;
      font-weight: 500;
      text-decoration: none;
      transition: background 0.2s ease, border-color 0.2s ease, transform 0.2s ease;
    }

    .error-404-chip:hover {
      background: #fff8ea;
      border-color: #d8a34a;
      transform: translateY(-1px);
    }

    .error-404-actions {
      margin-top: 24px;
      display: flex;
      flex-wrap: wrap;
      justify-content: center;
      gap: 12px;
    }

    .error-404-btn {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 8px;
      min-height: 48px;
      padding: 12px 24px;
      border-radius: 999px;
      font-size: 15px;
      font-weight: 600;
      text-decoration: none;
      cursor: pointer;
      transition: transform 0.2s ease, box-shadow 0.2s ease, background 0.2s ease, border-color 0.2s ease;
    }

    .error-404-btn:hover {
      transform: translateY(-2px);
    }

    .error-404-btn--primary {
      border: none;
      background: linear-gradient(120deg, #1d1816 0%, #3b2f27 100%);
      color: #fff8ee;
      box-shadow: 0 12px 24px rgba(29, 24, 22, 0.2);
    }

    .error-404-btn--gold {
      border: 1px solid rgba(216, 163, 74, 0.55);
      background: rgba(216, 163, 74, 0.14);
      color: #5c3b0e;
    }

    .error-404-btn--gold:hover {
      background: rgba(216, 163, 74, 0.24);
    }

    .error-404-btn--ghost {
      border: 1px solid rgba(73, 61, 52, 0.18);
      background: #fff;
      color: #4b3d33;
    }

    .error-404-btn--ghost:hover {
      border-color: rgba(73, 61, 52, 0.35);
      background: #faf6f0;
    }

    .error-404-links {
      margin-top: 30px;
      padding-top: 26px;
      border-top: 1px solid rgba(73, 61, 52, 0.1);
      display: grid;
      grid-template-columns: repeat(3, minmax(0, 1fr));
      gap: 14px;
      text-align: left;
    }

    .error-404-link-card {
      display: grid;
      gap: 6px;
      padding: 16px;
      border-radius: 18px;
      background: #fcfaf6;
      border: 1px solid rgba(216, 163, 74, 0.18);
      text-decoration: none;
      transition: transform 0.2s ease, border-color 0.2s ease, box-shadow 0.2s ease;
    }

    .error-404-link-card:hover {
      transform: translateY(-2px);
      border-color: rgba(216, 163, 74, 0.55);
      box-shadow: 0 12px 24px rgba(42, 35, 33, 0.08);
    }

    .error-404-link-card__title {
      font-size: 15px;
      font-weight: 700;
      color: #2a2321;
    }

    .error-404-link-card__desc {
      font-size: 13px;
      line-height: 1.5;
      color: #6a5c52;
    }

    .error-404-support {
      margin-top: 24px;
      padding: 16px 18px;
      border-radius: 18px;
      background: #2a2321;
      color: #f5ebd9;
      display: flex;
      flex-wrap: wrap;
      align-items: center;
      justify-content: space-between;
      gap: 12px;
      text-align: left;
    }

    .error-404-support__copy {
      display: grid;
      gap: 2px;
    }

    .error-404-support__copy strong {
      font-size: 15px;
      color: #f5d393;
    }

    .error-404-support__copy span {
      font-size: 13px;
      color: rgba(245, 235, 217, 0.8);
    }

    .error-404-support__actions {
      display: flex;
      flex-wrap: wrap;
      gap: 10px;
    }

    .error-404-support__pill {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 6px;
      min-height: 40px;
      padding: 8px 16px;
      border-radius: 999px;
      font-size: 13.5px;
      font-weight: 600;
      text-decoration: none;
      transition: transform 0.2s ease, opacity 0.2s ease;
    }

    .error-404-support__pill:hover {
      transform: translateY(-1px);
    }

    .error-404-support__pill--line {
      background: #2dbb45;
      color: #fff;
    }

    .error-404-support__pill--tel {
      background: rgba(255, 255, 255, 0.12);
      border: 1px solid rgba(245, 211, 147, 0.35);
      color: #f8e5bf;
    }

    @media (max-width: 768px) {
      .error-404-links {
        grid-template-columns: 1fr;
      }

      .error-404-support {
        flex-direction: column;
        align-items: flex-start;
      }

      .error-404-support__actions {
        width: 100%;
      }

      .error-404-support__pill {
        flex: 1;
        min-width: 140px;
      }
    }

    @media (max-width: 540px) {
      .error-404-card {
        border-radius: 24px;
      }

      .error-404-search__row {
        flex-direction: column;
      }

      .error-404-search__submit {
        width: 100%;
      }

      .error-404-actions {
        flex-direction: column;
      }

      .error-404-btn {
        width: 100%;
      }
    }
  </style>
@endpush

@section('content')
  @php
    $requestedPath = '/' . ltrim((string) request()->path(), '/');
  @endphp

  <section class="error-404-section" aria-labelledby="error-404-heading">
    <div class="error-404-glow error-404-glow--left" aria-hidden="true"></div>
    <div class="error-404-glow error-404-glow--right" aria-hidden="true"></div>

    <div class="container">
      <div class="error-404-card">
        <div class="error-404-badge">
          <span class="error-404-badge__dot" aria-hidden="true"></span>
          <span>ข้อผิดพลาด 404 • ไม่พบหน้าเว็บ</span>
        </div>

        <div class="error-404-code" aria-hidden="true">404</div>

        <h1 id="error-404-heading" class="error-404-title">ไม่พบหน้าที่คุณต้องการค้นหา</h1>

        <p class="error-404-desc">
          ขออภัย ลิงก์ที่คุณเปิดอาจถูกย้าย ลบออก พิมพ์ที่อยู่เว็บไซต์ไม่ถูกต้อง
          หรือเบอร์มงคลและบทความในหน้านี้อาจถูกปิดการแสดงผลไปแล้ว
        </p>

        @if($requestedPath !== '/')
          <div class="error-404-path">
            <span>เส้นทางที่เรียกดู:</span>
            <code>{{ \Illuminate\Support\Str::limit($requestedPath, 90) }}</code>
          </div>
        @endif

        <form class="error-404-search" method="GET" action="{{ route('numbers.index') }}" role="search" aria-label="ค้นหาเบอร์มงคล">
          <label class="error-404-search__label" for="error-404-number-search">
            ค้นหาเบอร์มงคลที่ต้องการทันที
          </label>
          <div class="error-404-search__row">
            <input
              id="error-404-number-search"
              class="error-404-search__input"
              type="text"
              name="q"
              inputmode="numeric"
              placeholder="พิมพ์ชุดเลขที่ชอบ เช่น 789, 289, 456, 639"
              autocomplete="off"
            />
            <button type="submit" class="error-404-search__submit">ค้นหาเบอร์</button>
          </div>
          <div class="error-404-chips">
            <span class="error-404-chips__title">ยอดนิยม:</span>
            <a class="error-404-chip" href="{{ route('numbers.index', ['q' => '789']) }}">เบอร์มังกร 789</a>
            <a class="error-404-chip" href="{{ route('numbers.index', ['q' => '289']) }}">เบอร์หงส์ 289</a>
            <a class="error-404-chip" href="{{ route('numbers.index', ['service_type' => 'prepaid']) }}">เบอร์เติมเงิน</a>
            <a class="error-404-chip" href="{{ route('numbers.index', ['service_type' => 'postpaid']) }}">เบอร์รายเดือน</a>
          </div>
        </form>

        <div class="error-404-actions">
          <a href="{{ route('home') }}" class="error-404-btn error-404-btn--primary">
            กลับหน้าหลัก
          </a>
          <a href="{{ route('numbers.index') }}" class="error-404-btn error-404-btn--gold">
            ดูเบอร์มงคลทั้งหมด
          </a>
          <button
            type="button"
            class="error-404-btn error-404-btn--ghost"
            onclick="if (window.history.length > 1) { window.history.back(); } else { window.location.href = '{{ route('home') }}'; }"
          >
            ย้อนกลับหน้าก่อนหน้า
          </button>
        </div>

        <nav class="error-404-links" aria-label="หน้าที่น่าสนใจเพิ่มเติม">
          <a class="error-404-link-card" href="{{ route('estimate') }}">
            <span class="error-404-link-card__title">ค้นหาเบอร์ให้เหมาะกับคุณ</span>
            <span class="error-404-link-card__desc">
              ให้ระบบและทีมงานช่วยวิเคราะห์และคัดเบอร์มงคลตามอาชีพและเป้าหมายชีวิต
            </span>
          </a>
          <a class="error-404-link-card" href="/articles">
            <span class="error-404-link-card__title">บทความความรู้เบอร์มงคล</span>
            <span class="error-404-link-card__desc">
              อ่านความหมายคู่เลขมงคล เคล็ดลับเลือกเบอร์ และสาระดูดวงตัวเลข
            </span>
          </a>
          <a class="error-404-link-card" href="{{ route('contact') }}">
            <span class="error-404-link-card__title">ติดต่อทีมงาน Supernumber</span>
            <span class="error-404-link-card__desc">
              หากหาเบอร์ที่เคยสนใจไม่พบ สอบถามหรือแจ้งให้ทีมงานช่วยหาเบอร์ใกล้เคียงได้ทันที
            </span>
          </a>
        </nav>

        <div class="error-404-support">
          <div class="error-404-support__copy">
            <strong>ต้องการความช่วยเหลือเร่งด่วน?</strong>
            <span>ทีมงาน Supernumber พร้อมดูแลและแนะนำเบอร์มงคลที่เหมาะกับคุณ</span>
          </div>
          <div class="error-404-support__actions">
            <a
              class="error-404-support__pill error-404-support__pill--line"
              href="https://line.me/ti/p/~supernumber"
              target="_blank"
              rel="noopener noreferrer"
            >
              LINE @supernumber
            </a>
            <a class="error-404-support__pill error-404-support__pill--tel" href="tel:0963232656">
              โทร 096-323-2656
            </a>
          </div>
        </div>
      </div>
    </div>
  </section>
@endsection
