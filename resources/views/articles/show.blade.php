@extends('layouts.app')

@section('body_class', 'home-scale-soft')

@section('title', $article->title . ' | Supernumber')
@section('meta_description', $article->meta_description ?: ($article->excerpt ?: \Illuminate\Support\Str::limit(strip_tags($article->sanitizedContent()), 150)))
@section('canonical', route('articles.show', $article->slug))
@section('og_type', 'article')
@section('og_title', $article->title . ' | Supernumber')
@section('og_description', $article->meta_description ?: ($article->excerpt ?: \Illuminate\Support\Str::limit(strip_tags($article->sanitizedContent()), 160)))
@section('og_url', route('articles.show', $article->slug))
@php
  $isLotteryArticle = \App\Models\LotteryResult::isLotterySlug($article->slug);
  $isMultiCardArticle = ! $isLotteryArticle && $article->isMultiCard();
  $detailCoverPath = $isLotteryArticle
      ? ($article->cover_image_square_path ?: $article->cover_image_path)
      : ($isMultiCardArticle
          ? ($article->cover_image_landscape_path ?: ($article->cover_image_path ?: $article->cover_image_square_path))
          : ($article->cover_image_square_path ?: ($article->cover_image_path ?: $article->cover_image_landscape_path)));
  // Lottery & multi-card articles use landscape cover for social previews; regular articles keep square-first cover.
  $detailCoverCandidate = ($isLotteryArticle || $isMultiCardArticle)
      ? ($article->cover_image_landscape_path ?: ($article->cover_image_path ?: $article->cover_image_square_path))
      : ($article->cover_image_square_path ?: $article->cover_image_path);
  $ogImagePath = asset('images/home_banner.jpg');
  $ogImageType = 'image/jpeg';
  $ogIsSquare = ! empty($detailCoverCandidate)
      && $detailCoverCandidate === $article->cover_image_square_path;
  // Cache-bust SVG covers using updated_at so browsers always fetch the latest version after a re-generate
  $coverCacheBuster = $article->updated_at ? '?v=' . $article->updated_at->timestamp : '';

  if ($detailCoverCandidate) {
      $ogImagePath = asset('storage/' . ltrim((string) $detailCoverCandidate, '/')) . $coverCacheBuster;
      $ogExt = strtolower(pathinfo((string) $detailCoverCandidate, PATHINFO_EXTENSION));
      $ogImageType = match ($ogExt) {
          'png' => 'image/png',
          'webp' => 'image/webp',
          'gif' => 'image/gif',
          'svg' => 'image/svg+xml',
          default => 'image/jpeg',
      };
  }
@endphp
@section('og_image', $ogImagePath)
@section('og_image_secure_url', $ogImagePath)
@section('og_image_width', '1200')
@section('og_image_height', $ogIsSquare ? '1200' : '630')
@section('og_image_type', $ogImageType)
@section('twitter_card', $ogIsSquare ? 'summary' : 'summary_large_image')
@section('seo_schema')
<script type="application/ld+json">
{
  "@@context": "https://schema.org",
  "@type": "BlogPosting",
  "headline": {{ json_encode($article->title) }},
  "description": {{ json_encode($article->meta_description ?: ($article->excerpt ?: '')) }},
  "url": "{{ route('articles.show', $article->slug) }}",
  "datePublished": "{{ optional($article->published_at)->toIso8601String() }}",
  "dateModified": "{{ $article->getEffectiveUpdatedAt()->toIso8601String() }}",
  "author": {
    "@type": "Organization",
    "name": "Supernumber"
  },
  "publisher": {
    "@type": "Organization",
    "name": "Supernumber",
    "url": "{{ url('/') }}"
  }@if($detailCoverCandidate),
  "image": "{{ asset('storage/' . ltrim((string)$detailCoverCandidate, '/')) }}"@endif
}
</script>
@endsection

@push('styles')
@if($article->published_at)
<meta property="article:published_time" content="{{ $article->published_at->toIso8601String() }}" />
@endif
<meta property="article:modified_time" content="{{ $article->getEffectiveUpdatedAt()->toIso8601String() }}" />
@endpush

@push('styles')
  <link rel="stylesheet" href="{{ asset('css/article.css') }}?v={{ substr(md5_file(public_path('css/article.css')), 0, 8) }}" />
  <style>
    /* Prevent any cached CSS from shrinking the cards or fonts on the article page */
    .article-related-numbers {
        padding: 24px 10px !important; /* Maximize horizontal space for wider cards */
    }
    .article-related-numbers .number-card--home {
        min-height: 168px !important;
        padding: 10px !important; /* Standard premium spacing */
        border-radius: 12px !important;
        background: #fff !important;
        box-shadow: 0 8px 25px rgba(45,33,24,.08) !important;
        border: 1px solid rgba(0,0,0,.04) !important;
    }
    .article-related-numbers .card-top {
        font-size: 21px !important; /* EXACT match of standard homepage card top font size! */
        padding: 12px 10px !important; /* EXACT match of standard homepage padding! */
        border-radius: 12px !important;
        background: #1a1612 !important;
        color: #fff !important;
        font-weight: 800 !important;
        letter-spacing: .06em !important;
        box-shadow: 0 4px 10px rgba(0,0,0,.1) !important;
        white-space: nowrap !important;
    }
    .article-related-numbers .card-topic-icons {
        gap: 5px !important;
        margin-top: 5px !important;
        min-height: 32px !important;
        max-height: 32px !important;
    }
    .article-related-numbers .card-topic-icon {
        width: 28px !important;
        height: 28px !important;
        font-size: 13px !important;
    }
    .article-related-numbers .card-network-main,
    .article-related-numbers .card-network-suffix {
        font-size: 13.5px !important;
    }
    .article-related-numbers .card-meta-plan,
    .article-related-numbers .card-meta-price,
    .article-related-numbers .card-meta-plan *,
    .article-related-numbers .card-meta-price * {
        font-size: 12.8px !important; /* Premium spacious font size, perfectly readable on single line */
        color: #1a1612 !important;
        white-space: nowrap !important; /* Force text to stay on a single line */
        letter-spacing: -0.01em !important;
    }
    .article-related-numbers .card-btn {
        font-size: 14px !important; /* EXACT match of standard homepage button font size! */
        min-height: 34px !important;
        height: 34px !important;
        border-radius: 12px !important;
        margin-top: 6px !important;
        background: #e1b155 !important;
        color: #4b382a !important;
        box-shadow: 0 4px 12px rgba(225,177,85,.2) !important;
    }
    
    /* 4-column desktop layout */
    @media (min-width: 986px) {
        .article-related-numbers .home-card-grid[data-view=grid] {
            grid-template-columns: repeat(4, 1fr) !important;
            justify-content: center !important;
            gap: 12px !important;
        }
    }
    @media (max-width: 985px) and (min-width: 681px) {
        .article-related-numbers .home-card-grid[data-view=grid] {
            grid-template-columns: repeat(2, 300px) !important; /* Increased to 300px */
            justify-content: center !important;
            gap: 16px !important;
        }
    }
    @media (max-width: 680px) {
        .article-related-numbers .home-card-grid[data-view=grid] {
            grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
            gap: 10px !important;
        }
    }
  </style>
@endpush

@section('content')
  @php
    $publishedAt = optional(optional($article->published_at)->timezone('Asia/Bangkok'))->format('d/m/Y H:i') ?: optional(optional($article->created_at)->timezone('Asia/Bangkok'))->format('d/m/Y H:i');
    $effectiveUpdatedAt = $article->getEffectiveUpdatedAt()->timezone('Asia/Bangkok');
    $thaiMonthsArr = ['','มกราคม','กุมภาพันธ์','มีนาคม','เมษายน','พฤษภาคม','มิถุนายน','กรกฎาคม','สิงหาคม','กันยายน','ตุลาคม','พฤศจิกายน','ธันวาคม'];
    $updatedAtDisplay = $effectiveUpdatedAt->day . ' ' . $thaiMonthsArr[$effectiveUpdatedAt->month] . ' ' . ($effectiveUpdatedAt->year + 543);
    $hasContentUpdate = !empty($previewRevision) || ($article->content_updated_at && $article->published_at &&
        abs($article->content_updated_at->timestamp - $article->published_at->timestamp) > 86400);
    $refreshChangeNote = null;
    if (!empty($previewRevision) && !empty($previewRevision->change_note)) {
        $refreshChangeNote = $previewRevision->change_note;
    } elseif ($hasContentUpdate && $article->exists && \Illuminate\Support\Facades\Schema::hasTable('article_revisions')) {
        $refreshChangeNote = $article->latestAppliedRevision()->value('change_note');
    }
    $contentRaw = trim((string) $article->sanitizedContent());
    $hasHtml = \Illuminate\Support\Str::contains($contentRaw, ['<p', '<div', '<br', '<ul', '<ol', '<li', '<strong', '<em', '<a', '<h1', '<h2', '<h3']);
    $contentForPattern = $contentRaw;
    if ($hasHtml) {
        $contentWithBreaks = preg_replace('/<\/(p|div|h[1-6]|li|ul|ol)>/iu', "\n", $contentRaw);
        $contentWithBreaks = preg_replace('/<li\b[^>]*>/iu', "\n", (string) $contentWithBreaks);
        $contentWithBreaks = preg_replace_callback('/<img\b[^>]*\balt=(["\'])(.*?)\1[^>]*>/iu', static function ($matches): string {
            return ' ' . trim((string) ($matches[2] ?? '')) . ' ';
        }, (string) $contentWithBreaks);
        $contentWithBreaks = str_ireplace(['<br>', '<br/>', '<br />'], "\n", (string) $contentWithBreaks);
        $contentForPattern = html_entity_decode((string) $contentWithBreaks, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $contentForPattern = html_entity_decode($contentForPattern, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $contentForPattern = strip_tags($contentForPattern);
    }

    $contentForPattern = preg_replace("/\r\n|\r/u", "\n", $contentForPattern) ?? $contentForPattern;
    $contentForPattern = preg_replace('/\x{00A0}/u', ' ', $contentForPattern) ?? $contentForPattern;
    $contentForPattern = preg_replace('/[☑✔✓]+/u', '✅', $contentForPattern) ?? $contentForPattern;
    $contentForPattern = preg_replace('/\s*📲\s*/u', "\n\n📲 ", $contentForPattern) ?? $contentForPattern;
    $contentForPattern = preg_replace('/\s*✅\s*/u', "\n✅ ", $contentForPattern) ?? $contentForPattern;
    $contentForPattern = trim($contentForPattern);

    $hasStructuredHtml = \Illuminate\Support\Str::contains($contentRaw, ['<h2', '<h3', '<table', '<ul', '<ol']);
    $hasCheckPattern = preg_match('/^(?:✅\s*)?\d{2}\s*\d{2}\s+.+$/mu', $contentForPattern) === 1;
    $hasNumberPattern = preg_match('/(?:📲|เบอร์ที่.*แนะนำ)/u', $contentForPattern) === 1;
    $usePatternBlocks = ! $hasStructuredHtml && ($hasCheckPattern || $hasNumberPattern);
    $paragraphs = preg_split("/\n{2,}/u", $contentForPattern) ?: [];

    preg_match_all('/\b0\d{9}\b/u', $contentForPattern, $allMatches);
    $candidateNumbers = collect($allMatches[0] ?? [])->unique()->values()->all();
    $activeNumbers = \App\Models\PhoneNumber::query()
        ->whereIn('phone_number', $candidateNumbers)
        ->where('status', \App\Models\PhoneNumber::STATUS_ACTIVE)
        ->pluck('phone_number')
        ->flip();
    $linkify = function (string $text): string {
        $escaped = e($text);

        return preg_replace_callback('/https?:\/\/[^\s<]+/u', function ($matches): string {
            $url = $matches[0];

            return '<a href="' . e($url) . '" target="_blank" rel="noopener noreferrer">' . e($url) . '</a>';
        }, $escaped) ?? $escaped;
    };
  @endphp

  @if(!empty($previewRevision))
    <div style="background: linear-gradient(135deg, #1d1816 0%, #3b1d5e 100%); color: #fff; padding: 14px 20px; border-bottom: 2px solid #d8a34a;">
      <div class="container" style="display:flex; align-items:center; justify-content:space-between; gap:12px; flex-wrap:wrap; font-size:14px;">
        <div style="display:flex; align-items:center; gap:10px; flex-wrap:wrap;">
          <span style="background:#e1b155; color:#1d1816; font-weight:800; padding:3px 10px; border-radius:999px; font-size:12px;">ตัวอย่างฉบับอัปเดตล่วงหน้า</span>
          <span>จะเขียนทับ URL เดิม <strong>/articles/{{ $article->slug }}</strong> ในวันที่ <strong>{{ $previewRevision->scheduled_at?->copy()->timezone('Asia/Bangkok')->format('d/m/Y H:i') }} น.</strong></span>
        </div>
        <a href="{{ route('admin.article-revisions.edit', $previewRevision) }}" style="color:#f4d38b; font-weight:700; text-decoration:underline;">กลับไปแก้ไขฉบับอัปเดต</a>
      </div>
    </div>
  @endif

  <article class="article-detail container">
    <div class="article-detail__shell">
      <header class="article-detail__header">
        <a href="/articles" class="article-detail__back">กลับไปหน้าบทความ</a>
        <div class="article-detail__meta-row">
          @if($hasContentUpdate)
          <span class="article-detail__meta-pill article-detail__meta-pill--updated" style="display:inline-flex; align-items:center; gap:6px;">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" style="width:14px;height:14px;" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0l3.181 3.183a8.25 8.25 0 0013.803-3.7M4.031 9.865a8.25 8.25 0 0113.803-3.7l3.181 3.182m0-4.991v4.99" /></svg>
            <span>อัปเดตล่าสุด {{ $updatedAtDisplay }}</span>
          </span>
          @endif
          <span class="article-detail__meta-pill article-detail__meta-pill--soft" style="display:inline-flex; align-items:center; gap:6px;">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" style="width:14px;height:14px;" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.644C3.399 8.049 7.31 5 12 5s8.601 3.049 9.964 6.678c.07.234.07.468 0 .702-1.364 3.629-5.275 6.678-9.964 6.678s-8.601-3.049-9.964-6.678z" /><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /></svg>
            <span>ยอดเข้าชม {{ number_format($article->view_count) }} ครั้ง</span>
          </span>
          <span class="article-detail__meta-pill article-detail__meta-pill--soft">Supernumber Insight</span>
        </div>
        <h1>{{ $article->title }}</h1>
        @if ($article->excerpt)
          <p class="article-detail__excerpt">{{ $article->excerpt }}</p>
        @endif
        @if (!empty($refreshChangeNote))
          <div style="margin-top:14px; padding:10px 16px; border-radius:12px; background:#faf6ef; border:1px solid rgba(216,163,74,0.42); color:#4b382a; font-size:13.5px; font-weight:600; display:inline-flex; align-items:center; gap:8px;">
            <span style="display:inline-block; width:8px; height:8px; border-radius:999px; background:#d8a34a;"></span>
            <span>{{ $refreshChangeNote }}</span>
          </div>
        @endif
      </header>

      @if ($isMultiCardArticle)
        @include('articles.partials.multi-card-show', [
            'article' => $article,
            'coverCacheBuster' => $coverCacheBuster,
        ])
      @else
        @if ($detailCoverPath && ! empty($lotteryResult))
        <div class="article-detail__lottery-cover-media" data-lottery-cover-media>
          <figure class="article-detail__cover-wrap article-detail__cover-wrap--media">
            <img
              src="{{ asset('storage/' . $detailCoverPath) . $coverCacheBuster }}"
              alt="{{ $article->title }}"
              class="article-detail__cover"
              loading="lazy"
              decoding="async"
              onerror="const media=this.closest('[data-lottery-cover-media]'); if(media){ media.classList.add('is-fallback'); }"
            />
          </figure>
          <div class="article-detail__cover-wrap article-detail__cover-wrap--fallback" data-lottery-cover-fallback>
            @include('articles.partials.lottery-cover-fallback', ['lotteryResult' => $lotteryResult, 'wrapFigure' => false])
          </div>
        </div>
      @elseif ($detailCoverPath)
        <figure class="article-detail__cover-wrap">
          <img src="{{ asset('storage/' . $detailCoverPath) . $coverCacheBuster }}" alt="{{ $article->title }}" class="article-detail__cover" loading="lazy" decoding="async" />
        </figure>
      @elseif (! empty($lotteryResult))
        @include('articles.partials.lottery-cover-fallback', ['lotteryResult' => $lotteryResult])
      @endif

      @if (!empty($lotteryResult))
        @php
          $isAutoGeneratedLotteryBody = $contentRaw === ''
              || \Illuminate\Support\Str::startsWith(trim(strip_tags((string) $contentRaw)), 'รายงานผลสลากกินแบ่งรัฐบาล');
          $drawDate = $lotteryResult->source_draw_date ?? $lotteryResult->draw_date;
          $thaiMonths = [
              1 => 'มกราคม', 2 => 'กุมภาพันธ์', 3 => 'มีนาคม', 4 => 'เมษายน',
              5 => 'พฤษภาคม', 6 => 'มิถุนายน', 7 => 'กรกฎาคม', 8 => 'สิงหาคม',
              9 => 'กันยายน', 10 => 'ตุลาคม', 11 => 'พฤศจิกายน', 12 => 'ธันวาคม'
          ];
          $formatThaiDrawDate = static function ($date) use ($thaiMonths): string {
              if (! $date) {
                  return '-';
              }

              return $date->format('j') . ' ' . ($thaiMonths[(int) $date->format('n')] ?? $date->format('m')) . ' ' . ((int) $date->format('Y') + 543);
          };
          $thaiDateLabel = $formatThaiDrawDate($drawDate);
          $availableLotteryDraws = \App\Models\LotteryResult::query()
              ->select(['id', 'draw_date', 'source_draw_date', 'is_complete'])
              ->where(function ($query) use ($lotteryResult): void {
                  $query->where('is_complete', true)
                      ->orWhere('id', $lotteryResult->id)
                      ->orWhereHas('prizes');
              })
              ->orderByRaw('COALESCE(source_draw_date, draw_date) DESC')
              ->orderByDesc('id')
              ->limit(48)
              ->get();
          if (! $availableLotteryDraws->contains('id', $lotteryResult->id)) {
              $availableLotteryDraws->prepend($lotteryResult);
          }
          $lotteryFooterTemplate = trim((string) config('services.lottery.article_footer', ''));
          $lotteryFooterText = $lotteryFooterTemplate !== ''
              ? str_replace(
                  ['{updated_at}', '{draw_date}', '{thai_draw_date}'],
                  [
                      $lotteryResult->fetched_at?->timezone('Asia/Bangkok')?->format('d/m/Y H:i') ?: '-',
                      $drawDate ? $drawDate->format('d/m/Y') : '-',
                      $thaiDateLabel,
                  ],
                  $lotteryFooterTemplate
              )
              : '';
        @endphp

        @if (!$isAutoGeneratedLotteryBody)
          <div class="article-detail__content article-detail__content--html">{!! $contentRaw !!}</div>
        @endif

        <div class="article-detail__content">
          <section class="lottery-checker" style="margin-top: 0;">
            <h2 class="lottery-checker__title">ตรวจผลสลากกินแบ่งรัฐบาล</h2>
            <p class="lottery-checker__subtitle">กรอกเลขสลาก 6 หลัก เพื่อตรวจรางวัล</p>

            <form id="lottery-checker-form" class="lottery-checker__form" onsubmit="event.preventDefault(); checkTicket();">
              <div class="lottery-checker__draw-picker">
                <label for="lottery-draw-select" class="lottery-checker__draw-label">งวดประจำวันที่</label>
                <select
                  id="lottery-draw-select"
                  class="lottery-checker__select"
                  onchange="handleDrawChange();"
                  aria-label="เลือกงวดประจำวันที่"
                >
                  @foreach($availableLotteryDraws as $drawOption)
                    @php
                      $optionDate = $drawOption->source_draw_date ?? $drawOption->draw_date;
                      $optionLabel = $formatThaiDrawDate($optionDate);
                    @endphp
                    <option value="{{ $drawOption->id }}" @selected($drawOption->id === $lotteryResult->id)>
                      {{ $optionLabel }}
                    </option>
                  @endforeach
                </select>
              </div>
              <div class="lottery-checker__input-wrapper">
                <input
                  type="text"
                  id="lottery-ticket-number"
                  class="lottery-checker__input"
                  placeholder="******"
                  maxlength="6"
                  inputmode="numeric"
                  pattern="[0-9]*"
                  required
                />
              </div>
              <button type="submit" id="lottery-checker-btn" class="lottery-checker__btn">
                <span class="lottery-checker__loading-spinner" id="lottery-checker-spinner"></span>
                <span>ตรวจรางวัล</span>
              </button>
            </form>

            <div id="lottery-checker-result" class="lottery-checker__result">
              <!-- Result will be inserted here dynamically -->
            </div>

            @if($lotteryFooterText !== '')
              <p class="lottery-checker__footnote">{{ $lotteryFooterText }}</p>
            @endif
          </section>

          <script>
            function handleDrawChange() {
              const resultEl = document.getElementById('lottery-checker-result');
              if (resultEl) {
                resultEl.style.display = 'none';
                resultEl.className = 'lottery-checker__result';
              }
            }

            async function checkTicket() {
              const inputEl = document.getElementById('lottery-ticket-number');
              const drawSelectEl = document.getElementById('lottery-draw-select');
              const btnEl = document.getElementById('lottery-checker-btn');
              const spinnerEl = document.getElementById('lottery-checker-spinner');
              const resultEl = document.getElementById('lottery-checker-result');
              const ticketNumber = inputEl.value.trim();
              const selectedDrawId = drawSelectEl ? Number(drawSelectEl.value) : {{ $lotteryResult->id }};
              const selectedDrawLabel = drawSelectEl && drawSelectEl.selectedIndex >= 0
                ? drawSelectEl.options[drawSelectEl.selectedIndex].text.trim()
                : @json($thaiDateLabel);

              if (!/^[0-9]{6}$/.test(ticketNumber)) {
                alert('กรุณากรอกตัวเลขให้ครบ 6 หลัก');
                return;
              }

              // Show loading
              btnEl.disabled = true;
              spinnerEl.style.display = 'inline-block';
              resultEl.style.display = 'none';
              resultEl.className = 'lottery-checker__result';

              try {
                const response = await fetch('{{ route('lottery.check') }}', {
                  method: 'POST',
                  headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                  },
                  body: JSON.stringify({
                    number: ticketNumber,
                    lottery_result_id: selectedDrawId
                  })
                });

                if (!response.ok) {
                  throw new Error('เกิดข้อผิดพลาดในการเชื่อมต่อเซิร์ฟเวอร์');
                }

                const data = await response.json();

                if (data.won) {
                  resultEl.classList.add('is-won');
                  let prizeHtml = '';
                  data.results.forEach(prize => {
                    prizeHtml += `
                      <div class="lottery-checker__result-prize">
                        ยินดีด้วย! คุณถูก <span class="lottery-checker__result-prize-won">${prize.name}</span>
                        <div style="font-size: 14px; color: #15803d; margin-top: 4px;">มูลค่ารางวัลโดยประมาณ: ${prize.reward}</div>
                      </div>
                    `;
                  });
                  resultEl.innerHTML = `
                    <h3 class="lottery-checker__result-title">🎉 ยินดีด้วยค่ะ! คุณถูกรางวัล</h3>
                    <p class="lottery-checker__result-draw">งวดประจำวันที่ ${selectedDrawLabel}</p>
                    <div class="lottery-checker__result-detail">${prizeHtml}</div>
                  `;
                } else {
                  resultEl.classList.add('is-lost');
                  resultEl.innerHTML = `
                    <h3 class="lottery-checker__result-title">เสียใจด้วยค่ะ</h3>
                    <p class="lottery-checker__result-draw">งวดประจำวันที่ ${selectedDrawLabel}</p>
                    <p class="lottery-checker__result-detail">คุณไม่ถูกรางวัลในงวดนี้ พยายามใหม่อีกครั้งในงวดหน้านะคะ</p>
                  `;
                }

                resultEl.style.display = 'block';
              } catch (error) {
                resultEl.classList.add('is-lost');
                resultEl.innerHTML = `
                  <h3 class="lottery-checker__result-title" style="color: #b91c1c;">เกิดข้อผิดพลาด</h3>
                  <p class="lottery-checker__result-detail">${error.message || 'กรุณาลองใหม่อีกครั้งภายหลัง'}</p>
                `;
                resultEl.style.display = 'block';
              } finally {
                btnEl.disabled = false;
                spinnerEl.style.display = 'none';
              }
            }
          </script>
        </div>
      @elseif ($hasHtml && ! $usePatternBlocks)
        <div class="article-detail__content article-detail__content--html">{!! $contentRaw !!}</div>
      @else
        <div class="article-detail__content">
          @foreach ($paragraphs as $paragraph)
            @php
              $lines = array_values(array_filter(array_map('trim', preg_split('/\r\n|\n|\r/u', trim($paragraph)) ?: []), fn ($line) => $line !== ''));
              $checkItems = [];
              foreach ($lines as $line) {
                  if (! str_contains($line, '✅')) {
                      continue;
                  }

                  $parts = preg_split('/✅\s*/u', $line) ?: [];
                  foreach ($parts as $part) {
                      $part = trim($part);
                      if ($part !== '') {
                          $checkItems[] = $part;
                      }
                  }
              }
              $isCheckList = count($checkItems) > 0;
              if (! $isCheckList) {
                  foreach ($lines as $line) {
                      if (preg_match('/^\s*(?:[-•*]\s*)?(\d{2}\s*\d{2}\s+.+)$/u', $line, $lineMatch) === 1) {
                          $checkItems[] = trim($lineMatch[1]);
                      }
                  }
                  $isCheckList = count($checkItems) > 0;
              }

              $joinedLines = implode(' ', $lines);
              $isNumberSet = str_contains($joinedLines, '📲') || preg_match('/เบอร์ที่.*แนะนำ/u', $joinedLines) === 1;
              $numberHeading = 'เบอร์ที่แนะนำ';
              $numberTokens = [];
              if ($isNumberSet) {
                  if (str_contains($joinedLines, '📲')) {
                      $afterMarker = trim((string) preg_replace('/^.*?📲\s*/u', '', $joinedLines));
                  } else {
                      $afterMarker = $joinedLines;
                  }

                  if (preg_match('/^(เบอร์ที่[^:：]*แนะนำ)[:：]?\s*(.*)$/u', $afterMarker, $matches) === 1) {
                      $numberHeading = trim($matches[1]) !== '' ? trim($matches[1]) : $numberHeading;
                      $numbersArea = trim($matches[2] ?? '');
                  } elseif (preg_match('/^([^:：]+)[:：]?\s*(.*)$/u', $afterMarker, $matches) === 1) {
                      $numberHeading = trim($matches[1]) !== '' ? trim($matches[1]) : $numberHeading;
                      $numbersArea = trim($matches[2] ?? '');
                  } else {
                      $numbersArea = $afterMarker;
                  }

                  preg_match_all('/\b0\d{9}\b/u', $numbersArea, $numberMatches);
                  $numberTokens = $numberMatches[0] ?? [];
              }
            @endphp

            @if ($isCheckList)
              <ul class="article-detail__check-list">
                @foreach ($checkItems as $item)
                  <li>{{ $item }}</li>
                @endforeach
              </ul>
            @elseif ($isNumberSet)
              <section class="article-detail__number-block">
                <h2>{{ $numberHeading }}</h2>
                <div class="article-detail__numbers">
                  @foreach ($numberTokens as $number)
                    @if (isset($activeNumbers[$number]))
                      <a href="{{ route('evaluate', ['phone' => $number]) }}">{{ $number }}</a>
                    @else
                      <span class="is-disabled">{{ $number }}</span>
                    @endif
                  @endforeach
                </div>
              </section>
            @else
              <p>{!! nl2br($linkify(implode("\n", $lines))) !!}</p>
            @endif
          @endforeach
        </div>
      @endif
      @endif

      <div class="article-detail__share article-detail__share--bottom">
        <span class="article-detail__share-label">แชร์บทความ:</span>
        <div class="article-detail__share-buttons">
          <a href="javascript:void(0)"
             onclick="trackAndShare('facebook', 'https://www.facebook.com/sharer/sharer.php?u={{ urlencode(route('articles.show', $article->slug)) }}')"
             class="article-detail__share-btn article-detail__share-btn--facebook"
             title="แชร์ไป Facebook">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor">
              <path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/>
            </svg>
            Facebook
          </a>
          <a href="javascript:void(0)"
             onclick="trackAndShare('twitter', 'https://twitter.com/intent/tweet?url={{ urlencode(route('articles.show', $article->slug)) }}&text={{ urlencode($article->title . ' - Supernumber') }}')"
             class="article-detail__share-btn article-detail__share-btn--twitter"
             title="แชร์ไป X/Twitter">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor">
              <path d="M23.953 4.57a10 10 0 01-2.825.775 4.958 4.958 0 002.163-2.723c-.951.555-2.005.959-3.127 1.184a4.92 4.92 0 00-8.384 4.482C7.69 8.095 4.067 6.13 1.64 3.162a4.822 4.822 0 00-.666 2.475c0 1.71.87 3.213 2.188 4.096a4.904 4.904 0 01-2.228-.616v.06a4.923 4.923 0 003.946 4.827 4.996 4.996 0 01-2.212.085 4.936 4.936 0 004.604 3.417a9.867 9.867 0 01-6.102 2.105c-.39 0-.779-.023-1.17-.067a13.995 13.995 0 007.557 2.209c9.053 0 13.998-7.496 13.998-13.985 0-.21 0-.42-.015-.63A9.935 9.935 0 0024 4.59z"/>
            </svg>
            X
          </a>
          <a href="javascript:void(0)"
             onclick="trackAndShare('line', 'https://line.me/R/msg/text/?{{ urlencode($article->title) }}%0A{{ urlencode(route('articles.show', $article->slug)) }}')"
             class="article-detail__share-btn article-detail__share-btn--line"
             title="แชร์ไป LINE">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor">
              <path d="M19.365 9.863c.349-1.288.087-2.797-.958-3.935-1.045-1.137-2.41-1.537-3.758-1.537-1.349 0-2.714.4-3.759 1.537C9.796 7.066 9.534 8.575 9.883 9.863c-.524 1.687-.524 3.369 0 5.056-.349 1.288-.087 2.797.958 3.935 1.045 1.137 2.41 1.537 3.758 1.537 1.349 0 2.714-.4 3.759-1.537 1.045-1.138 1.307-2.647.958-3.935.524-1.687.524-3.369 0-5.056zm-6.52 7.373c-.868 0-1.577-.71-1.577-1.585 0-.875.709-1.585 1.577-1.585.868 0 1.577.71 1.577 1.585 0 .875-.709 1.585-1.577 1.585zm3.758 0c-.868 0-1.577-.71-1.577-1.585 0-.875.709-1.585 1.577-1.585.868 0 1.577.71 1.577 1.585 0 .875-.709 1.585-1.577 1.585zm3.758 0c-.868 0-1.577-.71-1.577-1.585 0-.875.709-1.585 1.577-1.585.868 0 1.577.71 1.577 1.585 0 .875-.709 1.585-1.577 1.585zm1.577-4.256c-.868 0-1.577-.71-1.577-1.585 0-.875.709-1.585 1.577-1.585.868 0 1.577.71 1.577 1.585 0 .875-.709 1.585-1.577 1.585zm-9.036 0c-.868 0-1.577-.71-1.577-1.585 0-.875.709-1.585 1.577-1.585.868 0 1.577.71 1.577 1.585 0 .875-.709 1.585-1.577 1.585z"/>
            </svg>
            LINE
          </a>
          <a href="javascript:void(0)"
             onclick="trackAndShare('whatsapp', 'https://wa.me/?text={{ urlencode($article->title . ' ' . route('articles.show', $article->slug)) }}')"
             class="article-detail__share-btn article-detail__share-btn--whatsapp"
             title="แชร์ไป WhatsApp">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor">
              <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.67-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.076 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421-7.403h-.004a6.963 6.963 0 00-6.993 6.992c0 1.925.563 3.81 1.63 5.478L2.974 22l5.693-1.5a6.963 6.963 0 005.596 2.479h.005c3.851 0 6.993-3.14 6.993-6.993 0-1.866-.73-3.623-2.053-4.947a6.975 6.975 0 00-4.941-2.039M19.19 2.357a9.934 9.934 0 00-7.018-2.906c-5.465 0-9.91 4.446-9.91 9.911 0 1.743.357 3.435 1.06 5.034L2.5 21.866l5.773-1.52a9.926 9.926 0 004.766 1.215h.005c5.465 0 9.911-4.446 9.911-9.911 0-2.65-1.032-5.14-2.905-7.017"/>
            </svg>
            WhatsApp
          </a>
          <button class="article-detail__share-btn article-detail__share-btn--copy"
                  onclick="copyArticleLink()"
                  title="คัดลอกลิงก์บทความ">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" d="M13.19 8.688a4.5 4.5 0 011.242 7.244l-4.5 4.5a4.5 4.5 0 01-6.364-6.364l1.757-1.757m2.828-2.828a4.5 4.5 0 016.364 0m0 0a4.5 4.5 0 010 6.364L9.172 20.5a4.5 4.5 0 01-6.364-6.364l4.5-4.5a4.5 4.5 0 011.414-1.414m2.828-2.828L5.172 5.172a4.5 4.5 0 016.364 0" />
            </svg>
            คัดลอก
          </button>
        </div>
      </div>

      @if(! $isMultiCardArticle)
      @php
        $customNumberGroups = collect($article->resolveRecommendedNumberGroups(8))
            ->filter(fn (array $group): bool => $group['numbers']->count() > 0)
            ->values();

        $relevantPrepaidNumbers = collect();
        $relevantPostpaidNumbers = collect();

        if ($customNumberGroups->isEmpty()) {
            // Fallback for older articles without configured recommended_number_groups
            $searchQuery = null;
            $title = $article->title;
            $slug = $article->slug;
            $fullText = $title . ' ' . $slug;

            if (Str::contains($fullText, ['มังกร', '789'])) {
                $searchQuery = '789';
            } elseif (Str::contains($fullText, ['หงส์', '289'])) {
                $searchQuery = '289';
            } elseif (Str::contains($fullText, ['กวนอู', '639'])) {
                $searchQuery = '639';
            } elseif (Str::contains($fullText, ['เสน่ห์', 'เมตตา', '232', '323', '24', '42'])) {
                $searchQuery = '42';
            }

            $relevantPrepaidNumbers = \App\Models\PhoneNumber::query()
                ->with('package')
                ->available()
                ->where('service_type', \App\Models\PhoneNumber::SERVICE_TYPE_PREPAID)
                ->when($searchQuery, function($q) use ($searchQuery) {
                    return $q->where('phone_number', 'like', '%' . $searchQuery . '%');
                })
                ->inRandomOrder()
                ->limit(8)
                ->get();

            if ($relevantPrepaidNumbers->count() < 8) {
                $extraPrepaid = \App\Models\PhoneNumber::query()
                    ->with('package')
                    ->available()
                    ->where('service_type', \App\Models\PhoneNumber::SERVICE_TYPE_PREPAID)
                    ->whereNotIn('id', $relevantPrepaidNumbers->pluck('id'))
                    ->inRandomOrder()
                    ->limit(8 - $relevantPrepaidNumbers->count())
                    ->get();
                $relevantPrepaidNumbers = $relevantPrepaidNumbers->concat($extraPrepaid);
            }

            $relevantPostpaidNumbers = \App\Models\PhoneNumber::query()
                ->with('package')
                ->available()
                ->where('service_type', \App\Models\PhoneNumber::SERVICE_TYPE_POSTPAID)
                ->when($searchQuery, function($q) use ($searchQuery) {
                    return $q->where('phone_number', 'like', '%' . $searchQuery . '%');
                })
                ->inRandomOrder()
                ->limit(8)
                ->get();

            if ($relevantPostpaidNumbers->count() < 8) {
                $extraPostpaid = \App\Models\PhoneNumber::query()
                    ->with('package')
                    ->available()
                    ->where('service_type', \App\Models\PhoneNumber::SERVICE_TYPE_POSTPAID)
                    ->whereNotIn('id', $relevantPostpaidNumbers->pluck('id'))
                    ->inRandomOrder()
                    ->limit(8 - $relevantPostpaidNumbers->count())
                    ->get();
                $relevantPostpaidNumbers = $relevantPostpaidNumbers->concat($extraPostpaid);
            }
        }
      @endphp

      @if($customNumberGroups->isNotEmpty())
        <section class="article-related-numbers">
            <div class="article-related-numbers__header">
                <h2>{{ $article->recommended_numbers_heading ?: 'เบอร์มงคลแนะนำสำหรับคุณ' }}</h2>
            </div>

            @foreach($customNumberGroups as $groupIndex => $group)
              <div class="article-related-numbers__subheader" style="margin-top: {{ $groupIndex === 0 ? '32px' : '40px' }}; margin-bottom: 16px; text-align: center;">
                  <h3 style="font-size: 22px; color: #1a1612; font-weight: 800; display: inline-flex; align-items: center; gap: 10px; flex-wrap: wrap; justify-content: center;">
                      <span>{{ $group['title'] }}</span>
                  </h3>
              </div>
              <div class="home-card-grid article-related-numbers__grid" data-view="grid">
                  @foreach($group['numbers'] as $num)
                      @include('partials.number-card', ['number' => $num])
                  @endforeach
              </div>
            @endforeach
        </section>
      @elseif($relevantPrepaidNumbers->count() > 0 || $relevantPostpaidNumbers->count() > 0)
        <section class="article-related-numbers">
            <div class="article-related-numbers__header">
                <h2>{{ $article->recommended_numbers_heading ?: 'เบอร์มงคลแนะนำสำหรับคุณ' }}</h2>
                <p>เลือกเบอร์ที่ใช่เพื่อเสริมพลังตามคำทำนายในบทความนี้</p>
            </div>
            
            @if($relevantPrepaidNumbers->count() > 0)
              <div class="article-related-numbers__subheader" style="margin-top: 32px; margin-bottom: 16px; text-align: center;">
                  <h3 style="font-size: 22px; color: #1a1612; font-weight: 800; display: inline-flex; align-items: center; gap: 8px; flex-wrap: wrap; justify-content: center;">
                      <span>📱 เบอร์เติมเงินพร้อมใช้</span>
                      <span style="font-size: 14px; color: #7a6c62; font-weight: 500;">(เบอร์เติมเงินสามารถย้ายค่ายได้)</span>
                  </h3>
              </div>
              <div class="home-card-grid article-related-numbers__grid" data-view="grid">
                  @foreach($relevantPrepaidNumbers as $num)
                      @include('partials.number-card', ['number' => $num])
                  @endforeach
              </div>
            @endif

            @if($relevantPostpaidNumbers->count() > 0)
              <div class="article-related-numbers__subheader" style="margin-top: 40px; margin-bottom: 16px; text-align: center;">
                  <h3 style="font-size: 22px; color: #1a1612; font-weight: 800; display: inline-flex; align-items: center; gap: 8px; flex-wrap: wrap; justify-content: center;">
                      <span>💼 เบอร์รายเดือนแนะนำ</span>
                      <span style="font-size: 14px; color: #7a6c62; font-weight: 500;">(รวมเบอร์รายเดือนที่พร้อมเลือกแพ็กเกจ)</span>
                  </h3>
              </div>
              <div class="home-card-grid article-related-numbers__grid" data-view="grid">
                  @foreach($relevantPostpaidNumbers as $num)
                      @include('partials.number-card', ['number' => $num])
                  @endforeach
              </div>
            @endif
        </section>
      @endif
      @endif

      <section class="article-comments article-comments--readers">
        <h2>คอมเมนต์จากผู้อ่าน</h2>

        @if (session('comment_status_message'))
          <div class="article-comments__alert">{{ session('comment_status_message') }}</div>
        @endif

        @if ($errors->any())
          <div class="article-comments__alert article-comments__alert--error">{{ $errors->first() }}</div>
        @endif

        <form action="{{ route('articles.comments.store', $article->slug) }}" method="post" class="article-comments__form">
          @csrf
          <div style="position:absolute;left:-9999px;" aria-hidden="true">
            <label>Website<input type="text" name="website" tabindex="-1" autocomplete="off" /></label>
          </div>
          <label>
            <span>ชื่อ *</span>
            <input type="text" name="commenter_name" value="{{ old('commenter_name') }}" required />
          </label>
          <label class="article-comments__textarea-label">
            <span>ความคิดเห็น *</span>
            <textarea name="content" rows="4" required>{{ old('content') }}</textarea>
          </label>
          <button type="submit">ส่งคอมเมนต์</button>
          <p class="article-comments__hint">คอมเมนต์จะถูกแสดงหลังจากแอดมินตรวจสอบและอนุมัติ</p>
        </form>

        <div class="article-comments__list">
          @forelse ($article->approvedComments as $comment)
            <article class="article-comment-card">
              <div class="article-comment-card__head">
                <strong>{{ $comment->commenter_name }}</strong>
                <span>{{ optional($comment->created_at)->format('d/m/Y H:i') }}</span>
              </div>
              <p>{!! nl2br(e($comment->content)) !!}</p>
            </article>
          @empty
            <p class="article-comments__empty">ยังไม่มีคอมเมนต์ในบทความนี้</p>
          @endforelse
        </div>
      </section>
    </div>
  </article>

  <script>
    function trackAndShare(platform, shareUrl) {
      const slug = '{{ $article->slug }}';
      fetch('{{ route("articles.track-share", ":slug") }}'.replace(':slug', slug), {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]').content
        },
        body: JSON.stringify({ platform: platform })
      }).then(() => {
        window.open(shareUrl, '_blank', 'width=600,height=400');
      }).catch(err => {
        console.error('Track share error:', err);
        window.open(shareUrl, '_blank', 'width=600,height=400');
      });
    }

    function copyArticleLink() {
      const url = window.location.href;
      navigator.clipboard.writeText(url).then(() => {
        const btn = event.target.closest('button');
        const originalText = btn.innerHTML;
        btn.innerHTML = '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" /></svg>คัดลอกแล้ว';
        btn.style.background = '#22c55e';

        fetch('{{ route("articles.track-share", ":slug") }}'.replace(':slug', '{{ $article->slug }}'), {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]').content
          },
          body: JSON.stringify({ platform: 'copy' })
        });

        setTimeout(() => {
          btn.innerHTML = originalText;
          btn.style.background = '';
        }, 2000);
      });
    }
  </script>
@endsection
