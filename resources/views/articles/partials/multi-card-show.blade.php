@php
  $multiCardSections = collect($article->resolveMultiCardSections(4));
  $totalMultiCardNumbers = $multiCardSections->sum(fn (array $section): int => $section['numbers']->count());
  $sectionsWithNumbers = $multiCardSections->filter(fn (array $section): bool => $section['numbers']->isNotEmpty())->values();
  $heroImagePath = $article->cover_image_landscape_path ?: ($article->cover_image_path ?: $article->cover_image_square_path);
  $heroImageUrl = $heroImagePath ? asset('storage/' . ltrim((string) $heroImagePath, '/')) . $coverCacheBuster : null;
  $allNumbersUrl = route('numbers.index');
@endphp

<style>
  .mc-article-hero {
    background: #fff;
    border: 1px solid rgba(42, 35, 33, 0.1);
    border-radius: 22px;
    overflow: hidden;
    box-shadow: 0 18px 38px rgba(38, 29, 24, 0.08);
    margin: 18px 0 28px;
  }

  .mc-article-hero__media {
    position: relative;
    aspect-ratio: 16 / 9;
    max-height: 440px;
    width: 100%;
    overflow: hidden;
    background: #1f1914;
  }

  .mc-article-hero__media img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
  }

  .mc-article-jump {
    display: flex;
    align-items: center;
    gap: 10px;
    flex-wrap: wrap;
    padding: 18px 24px;
    background: #fff;
  }

  .mc-article-jump__label {
    font-size: 13px;
    font-weight: 600;
    color: #7d6d60;
    margin-right: 4px;
  }

  .mc-article-jump__pill {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 7px 15px;
    border-radius: 999px;
    background: #faf6ef;
    border: 1px solid rgba(216, 163, 74, 0.42);
    color: #3d2c1e;
    text-decoration: none;
    font-size: 13.5px;
    font-weight: 600;
    transition: all 0.2s ease;
  }

  .mc-article-jump__pill:hover {
    background: #1a1612;
    border-color: #1a1612;
    color: #f4d38b;
  }

  .mc-article-jump__pill--accent {
    background: #1a1612;
    border-color: #1a1612;
    color: #f4d38b;
  }

  .mc-story-list {
    display: flex;
    flex-direction: column;
    gap: 24px;
    margin: 24px 0 32px;
  }

  .mc-story-section {
    background: #fff;
    border: 1px solid rgba(42, 35, 33, 0.1);
    border-radius: 22px;
    overflow: hidden;
    box-shadow: 0 14px 32px rgba(38, 29, 24, 0.06);
    scroll-margin-top: 96px;
  }

  .mc-story-card {
    display: grid;
    grid-template-columns: 320px minmax(0, 1fr);
    gap: 26px;
    padding: 24px;
    align-items: center;
  }

  .mc-story-card--no-image {
    grid-template-columns: 1fr;
  }

  .mc-story-card__media {
    position: relative;
    border-radius: 16px;
    overflow: hidden;
    aspect-ratio: 1 / 1;
    background: #1f1914;
    box-shadow: 0 10px 24px rgba(26, 22, 18, 0.12);
  }

  .mc-story-card__media img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
  }

  .mc-story-card__pair-tag {
    position: absolute;
    top: 12px;
    left: 12px;
    padding: 5px 13px;
    border-radius: 999px;
    background: rgba(26, 22, 18, 0.86);
    border: 1px solid rgba(244, 211, 139, 0.55);
    color: #f4d38b;
    font-size: 13.5px;
    font-weight: 700;
    letter-spacing: 0.04em;
    backdrop-filter: blur(6px);
  }

  .mc-story-card__step {
    display: inline-block;
    font-size: 12px;
    font-weight: 700;
    letter-spacing: 0.14em;
    text-transform: uppercase;
    color: #9c6a24;
    margin-bottom: 6px;
  }

  .mc-story-card__inline-badge {
    display: inline-flex;
    align-items: center;
    padding: 4px 12px;
    border-radius: 999px;
    background: #1a1612;
    color: #f4d38b;
    font-size: 13px;
    font-weight: 700;
    margin-bottom: 10px;
  }

  .mc-story-card__title {
    margin: 0;
    font-size: clamp(20px, 2.3vw, 26px);
    line-height: 1.35;
    color: #1a1612;
    font-weight: 700;
  }

  .mc-story-card__tagline {
    margin: 6px 0 12px;
    font-size: 15px;
    font-weight: 600;
    color: #8b5a1f;
  }

  .mc-story-card__summary {
    margin: 0 0 14px;
    color: #4a4038;
    font-size: 15.5px;
    line-height: 1.8;
    white-space: pre-line;
  }

  .mc-story-card__highlights {
    list-style: none;
    margin: 0 0 16px;
    padding: 0;
    display: flex;
    flex-direction: column;
    gap: 8px;
  }

  .mc-story-card__highlights li {
    display: flex;
    align-items: flex-start;
    gap: 10px;
    color: #2f2722;
    font-size: 14.5px;
    line-height: 1.65;
  }

  .mc-story-card__check {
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

  .mc-story-card__fit {
    padding: 12px 16px;
    border-radius: 12px;
    background: #faf6ef;
    border-left: 3px solid #d8a34a;
    color: #4f4135;
    font-size: 14px;
    line-height: 1.65;
  }

  .mc-story-card__fit strong {
    color: #1a1612;
  }

  .mc-story-card__footer {
    margin-top: 14px;
    display: flex;
    justify-content: flex-end;
  }

  .mc-story-card__jump-link {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    color: #8b5a1f;
    font-size: 14px;
    font-weight: 600;
    text-decoration: none;
  }

  .mc-story-card__jump-link:hover {
    color: #1a1612;
  }

  .mc-unified-numbers {
    margin: 32px 0 24px;
    padding: 26px;
    border-radius: 22px;
    background: linear-gradient(180deg, #ffffff 0%, #f9f4ea 100%);
    border: 1px solid rgba(216, 163, 74, 0.28);
    box-shadow: 0 18px 40px rgba(38, 29, 24, 0.08);
    scroll-margin-top: 96px;
  }

  .mc-unified-numbers__header {
    display: flex;
    align-items: flex-end;
    justify-content: space-between;
    gap: 16px;
    flex-wrap: wrap;
    margin-bottom: 18px;
  }

  .mc-unified-numbers__kicker {
    display: inline-block;
    font-size: 12px;
    font-weight: 700;
    letter-spacing: 0.16em;
    text-transform: uppercase;
    color: #9c6a24;
    margin-bottom: 4px;
  }

  .mc-unified-numbers__title {
    margin: 0;
    font-size: clamp(21px, 2.4vw, 26px);
    font-weight: 700;
    color: #1a1612;
    line-height: 1.3;
  }

  .mc-unified-numbers__sub {
    margin: 5px 0 0;
    font-size: 14px;
    color: #6d5f54;
  }

  .mc-unified-numbers__more {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 8px 16px;
    border-radius: 999px;
    background: #fff;
    border: 1px solid rgba(42, 35, 33, 0.16);
    color: #3a2d22;
    text-decoration: none;
    font-size: 13.5px;
    font-weight: 600;
    transition: all 0.2s ease;
  }

  .mc-unified-numbers__more:hover {
    background: #1a1612;
    border-color: #1a1612;
    color: #f4d38b;
  }

  .mc-unified-numbers__tabs {
    display: flex;
    align-items: center;
    gap: 10px;
    flex-wrap: wrap;
    margin-bottom: 20px;
    padding-bottom: 16px;
    border-bottom: 1px solid rgba(42, 35, 33, 0.08);
  }

  .mc-pair-tab {
    appearance: none;
    border: 1px solid rgba(42, 35, 33, 0.14);
    background: #fff;
    color: #46382d;
    border-radius: 999px;
    padding: 8px 16px;
    font-family: inherit;
    font-size: 13.5px;
    font-weight: 600;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    transition: all 0.2s ease;
  }

  .mc-pair-tab.is-active {
    background: #1a1612;
    border-color: #1a1612;
    color: #f4d38b;
  }

  .mc-pair-tab__count {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 20px;
    height: 20px;
    padding: 0 6px;
    border-radius: 999px;
    background: rgba(42, 35, 33, 0.08);
    font-size: 12px;
    font-weight: 700;
  }

  .mc-pair-tab.is-active .mc-pair-tab__count {
    background: rgba(244, 211, 139, 0.18);
    color: #f4d38b;
  }

  .mc-number-item[hidden] {
    display: none !important;
  }

  .mc-unified-numbers .number-card--home {
    min-height: 168px !important;
    padding: 10px !important;
    border-radius: 12px !important;
    background: #fff !important;
    box-shadow: 0 8px 22px rgba(45, 33, 24, 0.08) !important;
    border: 1px solid rgba(0, 0, 0, 0.05) !important;
  }

  .mc-unified-numbers .card-top {
    font-size: 21px !important;
    padding: 12px 10px !important;
    border-radius: 12px !important;
    background: #1a1612 !important;
    color: #fff !important;
    font-weight: 800 !important;
    letter-spacing: 0.06em !important;
    white-space: nowrap !important;
  }

  .mc-unified-numbers .card-topic-icons {
    gap: 5px !important;
    margin-top: 5px !important;
    min-height: 32px !important;
    max-height: 32px !important;
  }

  .mc-unified-numbers .card-topic-icon {
    width: 28px !important;
    height: 28px !important;
    font-size: 13px !important;
  }

  .mc-unified-numbers .card-network-main,
  .mc-unified-numbers .card-network-suffix {
    font-size: 13.5px !important;
  }

  .mc-unified-numbers .card-meta-plan,
  .mc-unified-numbers .card-meta-price,
  .mc-unified-numbers .card-meta-plan *,
  .mc-unified-numbers .card-meta-price * {
    font-size: 12.8px !important;
    color: #1a1612 !important;
    white-space: nowrap !important;
    letter-spacing: -0.01em !important;
  }

  .mc-unified-numbers .card-btn {
    font-size: 14px !important;
    min-height: 34px !important;
    height: 34px !important;
    border-radius: 12px !important;
    margin-top: 6px !important;
    background: #e1b155 !important;
    color: #4b382a !important;
  }

  .mc-unified-numbers .home-card-grid[data-view=grid] {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr)) !important;
    gap: 12px !important;
  }

  @media (max-width: 985px) {
    .mc-story-card {
      grid-template-columns: 1fr;
      gap: 18px;
      padding: 18px;
    }

    .mc-story-card__media {
      max-width: 400px;
      width: 100%;
      margin: 0 auto;
    }

    .mc-unified-numbers {
      padding: 20px 14px;
    }

    .mc-unified-numbers .home-card-grid[data-view=grid] {
      grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
      gap: 10px !important;
    }
  }
</style>

@if ($heroImageUrl || $multiCardSections->isNotEmpty())
  <div class="mc-article-hero">
    @if ($heroImageUrl)
      <div class="mc-article-hero__media">
        <img src="{{ $heroImageUrl }}" alt="{{ $article->title }}" loading="eager" decoding="async" />
      </div>
    @endif

    @if ($multiCardSections->isNotEmpty())
      <nav class="mc-article-jump" aria-label="ข้ามไปยังหัวข้อในการ์ด">
        <span class="mc-article-jump__label">ข้ามไปยังหัวข้อ:</span>
        @foreach ($multiCardSections as $section)
          <a href="#{{ $section['id'] }}" class="mc-article-jump__pill">
            <span>{{ $section['pair_badge'] !== '' ? $section['pair_badge'] : \Illuminate\Support\Str::limit($section['title'], 28) }}</span>
          </a>
        @endforeach
        @if ($totalMultiCardNumbers > 0)
          <a href="#mc-recommended-numbers" class="mc-article-jump__pill mc-article-jump__pill--accent">
            <span>ดูเบอร์ว่างทั้งหมด ({{ $totalMultiCardNumbers }})</span>
          </a>
        @endif
      </nav>
    @endif
  </div>
@endif

@if ($multiCardSections->isNotEmpty())
  <div class="mc-story-list">
    @foreach ($multiCardSections as $index => $section)
      <section id="{{ $section['id'] }}" class="mc-story-section">
        <div class="mc-story-card {{ $section['image_url'] ? '' : 'mc-story-card--no-image' }}">
          @if ($section['image_url'])
            <div class="mc-story-card__media">
              <img src="{{ $section['image_url'] }}" alt="{{ $section['title'] }}" loading="lazy" decoding="async" />
              @if ($section['pair_badge'] !== '')
                <span class="mc-story-card__pair-tag">{{ $section['pair_badge'] }}</span>
              @endif
            </div>
          @endif

          <div class="mc-story-card__content">
            <span class="mc-story-card__step">ลำดับที่ {{ $index + 1 }}</span>
            @if (! $section['image_url'] && $section['pair_badge'] !== '')
              <div><span class="mc-story-card__inline-badge">{{ $section['pair_badge'] }}</span></div>
            @endif
            <h2 class="mc-story-card__title">{{ $section['title'] }}</h2>
            @if ($section['tagline'] !== '')
              <p class="mc-story-card__tagline">{{ $section['tagline'] }}</p>
            @endif
            @if ($section['summary'] !== '')
              <p class="mc-story-card__summary">{{ $section['summary'] }}</p>
            @endif

            @if ($section['highlights'] !== [])
              <ul class="mc-story-card__highlights">
                @foreach ($section['highlights'] as $highlight)
                  <li>
                    <span class="mc-story-card__check" aria-hidden="true">
                      <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="20 6 9 17 4 12" />
                      </svg>
                    </span>
                    <span>{{ $highlight }}</span>
                  </li>
                @endforeach
              </ul>
            @endif

            @if ($section['suitable_for'] !== '')
              <div class="mc-story-card__fit">
                <strong>เหมาะสำหรับ:</strong> {{ $section['suitable_for'] }}
              </div>
            @endif

            @if ($section['numbers']->isNotEmpty())
              <div class="mc-story-card__footer">
                <a href="#mc-recommended-numbers" class="mc-story-card__jump-link" data-mc-jump-pair="{{ $section['id'] }}">
                  <span>ดูเบอร์ว่างชุดนี้ด้านล่าง</span>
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
@endif

@if ($totalMultiCardNumbers > 0)
  <section id="mc-recommended-numbers" class="mc-unified-numbers" aria-labelledby="mc-recommended-numbers-heading">
    <div class="mc-unified-numbers__header">
      <div>
        <span class="mc-unified-numbers__kicker">Available Numbers</span>
        <h2 id="mc-recommended-numbers-heading" class="mc-unified-numbers__title">{{ $article->recommended_numbers_heading ?: 'เบอร์มงคลแนะนำพร้อมจองทั้งหมด' }}</h2>
        <p class="mc-unified-numbers__sub">รวมเบอร์สถานะพร้อมจำหน่ายจากระบบแบบเรียลไทม์ เลือกกรองตามหัวข้อที่สนใจได้ทันที</p>
      </div>
      <a
        id="mc-more-numbers-link"
        href="{{ $allNumbersUrl }}"
        data-default-href="{{ $allNumbersUrl }}"
        data-default-label="ดูเบอร์มงคลทั้งหมด"
        class="mc-unified-numbers__more"
      >
        <span id="mc-more-numbers-label">ดูเบอร์มงคลทั้งหมด</span>
        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
          <path d="M5 12h14" />
          <path d="m12 5 7 7-7 7" />
        </svg>
      </a>
    </div>

    @if ($sectionsWithNumbers->count() > 1)
      <div class="mc-unified-numbers__tabs" role="tablist" aria-label="กรองเบอร์ตามหัวข้อ">
        <button
          type="button"
          class="mc-pair-tab is-active"
          role="tab"
          aria-selected="true"
          data-mc-pair-filter="all"
          data-more-href="{{ $allNumbersUrl }}"
          data-more-label="ดูเบอร์มงคลทั้งหมด"
        >
          <span>ทั้งหมด</span>
          <span class="mc-pair-tab__count">{{ $totalMultiCardNumbers }}</span>
        </button>

        @foreach ($sectionsWithNumbers as $section)
          @php
            $tabLabel = $section['pair_badge'] !== '' ? $section['pair_badge'] : \Illuminate\Support\Str::limit($section['title'], 24);
            $tabMoreUrl = $section['more_query'] !== '' ? route('numbers.index', ['q' => $section['more_query']]) : $allNumbersUrl;
            $tabMoreLabel = $section['more_query'] !== '' ? 'ดูเบอร์ที่มีเลข ' . $section['more_query'] . ' เพิ่มเติม' : 'ดูเบอร์มงคลทั้งหมด';
          @endphp
          <button
            type="button"
            class="mc-pair-tab"
            role="tab"
            aria-selected="false"
            data-mc-pair-filter="{{ $section['id'] }}"
            data-more-href="{{ $tabMoreUrl }}"
            data-more-label="{{ $tabMoreLabel }}"
          >
            <span>{{ $tabLabel }}</span>
            <span class="mc-pair-tab__count">{{ $section['numbers']->count() }}</span>
          </button>
        @endforeach
      </div>
    @endif

    <div class="home-card-grid" data-view="grid">
      @foreach ($sectionsWithNumbers as $section)
        @foreach ($section['numbers'] as $num)
          <div class="mc-number-item" data-mc-pair-group="{{ $section['id'] }}">
            @include('partials.number-card', ['number' => $num])
          </div>
        @endforeach
      @endforeach
    </div>
  </section>

  <script>
    (function () {
      const tabs = Array.from(document.querySelectorAll('[data-mc-pair-filter]'));
      const items = Array.from(document.querySelectorAll('[data-mc-pair-group]'));
      const jumpLinks = Array.from(document.querySelectorAll('[data-mc-jump-pair]'));
      const moreLink = document.getElementById('mc-more-numbers-link');
      const moreLabel = document.getElementById('mc-more-numbers-label');

      if (!tabs.length) return;

      function applyFilter(pairId) {
        tabs.forEach((tab) => {
          const isMatch = tab.getAttribute('data-mc-pair-filter') === pairId;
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
          const matches = pairId === 'all' || item.getAttribute('data-mc-pair-group') === pairId;
          item.hidden = !matches;
        });
      }

      tabs.forEach((tab) => {
        tab.addEventListener('click', () => {
          applyFilter(tab.getAttribute('data-mc-pair-filter') || 'all');
        });
      });

      jumpLinks.forEach((link) => {
        link.addEventListener('click', () => {
          const pairId = link.getAttribute('data-mc-jump-pair');
          if (pairId) applyFilter(pairId);
        });
      });
    })();
  </script>
@endif
