@php
  $socialArticle = $article ?? null;
  $fbPostMessage = old('fb_post_message', $socialArticle?->fb_post_message ?? '');
  $fbPostType = \App\Models\Article::normalizeFbPostType(old('fb_post_type', $socialArticle?->fb_post_type ?? \App\Models\Article::FB_POST_TYPE_LINK));
  $lineBroadcastMessage = old('line_broadcast_message', $socialArticle?->line_broadcast_message ?? '');
  $igPostMessage = old('ig_post_message', $socialArticle?->ig_post_message ?? '');
  $savedLineBubbles = old('line_broadcast_bubbles', $socialArticle?->line_broadcast_bubbles ?? null);
  $normalizedLineBubbles = \App\Models\Article::normalizeLineBroadcastBubbles(is_array($savedLineBubbles) ? $savedLineBubbles : null);

  $isAutoPostChecked = (bool) old('is_auto_post', $socialArticle ? ($socialArticle->is_auto_post ?? true) : true);
  $isAutoLineBroadcastChecked = (bool) old('is_auto_line_broadcast', $socialArticle ? ($socialArticle->is_auto_line_broadcast ?? false) : false);
  $isAutoIgPostChecked = (bool) old('is_auto_ig_post', $socialArticle ? ($socialArticle->is_auto_ig_post ?? false) : false);
  $isLineBroadcasted = (bool) ($socialArticle?->is_line_broadcasted ?? false);
  $isIgPosted = (bool) ($socialArticle?->ig_posted_at !== null);
  $lineRecommendedLength = \App\Models\Article::LINE_BROADCAST_RECOMMENDED_LENGTH;
  $lineWarningLength = \App\Models\Article::LINE_BROADCAST_WARNING_LENGTH;
  $lineMaxLength = \App\Models\Article::LINE_BROADCAST_MAX_LENGTH;
  $lineMaxBubbles = \App\Models\Article::LINE_BROADCAST_MAX_BUBBLES;
  $igMaxLength = \App\Models\Article::IG_CAPTION_MAX_LENGTH;

  $fbInitialMode = trim((string) $fbPostMessage) !== '' ? 'custom' : 'template';
  $igInitialMode = trim((string) $igPostMessage) !== '' ? 'custom' : 'template';
  if ($normalizedLineBubbles !== null) {
      $lineInitialMode = 'custom';
  } elseif (trim((string) $lineBroadcastMessage) === '') {
      $lineInitialMode = 'template';
  } elseif (trim((string) $fbPostMessage) !== '' && trim((string) $lineBroadcastMessage) === trim((string) $fbPostMessage)) {
      $lineInitialMode = 'same_as_fb';
  } else {
      $lineInitialMode = 'custom';
  }

  $initialLineBubblesForJs = $normalizedLineBubbles;
  if ($initialLineBubblesForJs === null) {
      if ($lineInitialMode === 'custom' && trim((string) $lineBroadcastMessage) !== '') {
          $initialLineBubblesForJs = [
              ['type' => 'image', 'source' => 'cover_square'],
              ['type' => 'text', 'text' => (string) $lineBroadcastMessage],
          ];
      } else {
          $initialLineBubblesForJs = [
              ['type' => 'image', 'source' => 'cover_square'],
              ['type' => 'text', 'text' => ''],
          ];
      }
  }

  $previewArticle = $socialArticle ? clone $socialArticle : new \App\Models\Article();
  if (old('title') !== null) {
      $previewArticle->title = (string) old('title');
  }
  if (old('slug') !== null) {
      $previewArticle->slug = (string) old('slug');
  }
  if (old('excerpt') !== null) {
      $previewArticle->excerpt = (string) old('excerpt');
  }
  if (! $socialArticle && trim((string) $previewArticle->title) === '') {
      $previewArticle->title = '{หัวข้อบทความ}';
  }

  $fbDefaultPreview = app(\App\Services\FacebookPagePoster::class)->buildDefaultMessage($previewArticle);
  $lineDefaultPreview = app(\App\Services\LineNotifier::class)->buildDefaultArticleBroadcastText($previewArticle);
  $igDefaultPreview = app(\App\Services\InstagramPoster::class)->buildDefaultCaption($previewArticle);

  $isFbSpecialTemplate = \App\Models\LotteryResult::isLotterySlug((string) ($previewArticle->slug ?? ''))
      || $previewArticle->isMultiCard();
  $fbRawTemplate = (string) config('services.lottery.fb_template_regular', "{title}\n\n{excerpt}\n\n{article_url}");
  $igRawTemplate = (string) config('services.lottery.ig_template_regular', "{title}\n\n{excerpt}\n\nอ่านบทความเต็มและเลือกดูเบอร์มงคลได้ที่ www.supernumber.co.th\nLine : @supernumber\n\n#เบอร์มงคล #Supernumber #ดูดวงตัวเลข");
  $lineRawTemplate = trim((string) config('services.lottery.line_template_broadcast', ''))
      ?: "บทความใหม่!\n{title}\n\nอ่านเพิ่มเติม: {article_url}";
  $articleBaseUrl = rtrim((string) config('app.url', url('/')), '/') . '/articles/';
  $storageBaseUrl = rtrim(asset('storage'), '/') . '/';
  $coverSquarePath = (string) (old('sq_path') ?: ($socialArticle?->cover_image_square_path ?? ''));
  $coverLandscapePath = (string) (old('land_path') ?: ($socialArticle?->cover_image_landscape_path ?? ''));
  $coverFallbackPath = (string) ($socialArticle?->cover_image_path ?? '');

  $coverSquareUrl = $coverSquarePath !== ''
      ? asset('storage/' . ltrim($coverSquarePath, '/'))
      : ($coverFallbackPath !== '' ? asset('storage/' . ltrim($coverFallbackPath, '/')) : '');
  $coverLandscapeUrl = $coverLandscapePath !== ''
      ? asset('storage/' . ltrim($coverLandscapePath, '/'))
      : ($coverFallbackPath !== '' ? asset('storage/' . ltrim($coverFallbackPath, '/')) : '');

  // Exact Facebook image preview matching show.blade.php (og:image) and FacebookPagePoster (multi-photo / photo / link)
  $isLotteryPreview = \App\Models\LotteryResult::isLotterySlug((string) ($previewArticle->slug ?? ''));
  $isMultiCardPreview = ! $isLotteryPreview && $previewArticle->isMultiCard();
  $fbPreviewModeLabel = $fbPostType === \App\Models\Article::FB_POST_TYPE_PHOTO
      ? 'Photo Post · รูปเต็มใบ 1:1'
      : 'Link Post · รูปปก 1:1';
  $fbPreviewImages = [];
  $fbUsesFallbackBanner = false;

  if ($isMultiCardPreview) {
      $heroPath = $coverLandscapePath !== '' ? $coverLandscapePath : ($coverFallbackPath !== '' ? $coverFallbackPath : $coverSquarePath);
      if ($heroPath !== '') {
          $fbPreviewImages[] = [
              'url' => asset('storage/' . ltrim($heroPath, '/')),
              'label' => 'รูปปก Hero',
              'wide' => true,
          ];
      }
      foreach (\App\Models\Article::normalizeCardSections($previewArticle->card_sections) ?? [] as $idx => $card) {
          $cPath = trim((string) ($card['image_path'] ?? ''));
          if ($cPath !== '' && count($fbPreviewImages) < 10) {
              $fbPreviewImages[] = [
                  'url' => asset('storage/' . ltrim($cPath, '/')),
                  'label' => 'การ์ด ' . ($idx + 1),
                  'wide' => false,
              ];
          }
      }
      $fbPreviewModeLabel = count($fbPreviewImages) >= 2
          ? 'Multi-Photo · ' . count($fbPreviewImages) . ' รูป'
          : 'Link Post · รูปปก 16:9';
  } elseif ($isLotteryPreview) {
      $lotteryPath = $coverLandscapePath !== '' ? $coverLandscapePath : ($coverFallbackPath !== '' ? $coverFallbackPath : $coverSquarePath);
      $fbPreviewModeLabel = 'Link Post · รูปปก 16:9';
      if ($lotteryPath !== '') {
          $fbPreviewImages[] = [
              'url' => asset('storage/' . ltrim($lotteryPath, '/')),
              'label' => 'รูปปกหวย 16:9',
              'wide' => true,
          ];
      }
  } else {
      $stdPath = $coverSquarePath !== '' ? $coverSquarePath : $coverFallbackPath;
      if ($stdPath !== '') {
          $fbPreviewImages[] = [
              'url' => asset('storage/' . ltrim($stdPath, '/')),
              'label' => 'รูปปก 1:1',
              'wide' => false,
          ];
      }
  }

  if ($fbPreviewImages === []) {
      $fbUsesFallbackBanner = true;
      $fbPreviewImages[] = [
          'url' => asset('images/home_banner.jpg'),
          'label' => 'แบนเนอร์หลักเว็บ (ค่าเริ่มต้น)',
          'wide' => true,
      ];
  }

  // Exact Instagram image preview matching InstagramPoster (prefers 1:1 square + cards for multi_card Carousel)
  $igPreviewImages = [];
  if ($isMultiCardPreview) {
      $igHeroPath = $coverSquarePath !== '' ? $coverSquarePath : ($coverFallbackPath !== '' ? $coverFallbackPath : $coverLandscapePath);
      if ($igHeroPath !== '') {
          $igPreviewImages[] = [
              'url' => asset('storage/' . ltrim($igHeroPath, '/')),
              'label' => 'รูปปก 1:1',
          ];
      }
      foreach (\App\Models\Article::normalizeCardSections($previewArticle->card_sections) ?? [] as $idx => $card) {
          $cPath = trim((string) ($card['image_path'] ?? ''));
          if ($cPath !== '' && count($igPreviewImages) < 10) {
              $igPreviewImages[] = [
                  'url' => asset('storage/' . ltrim($cPath, '/')),
                  'label' => 'การ์ด ' . ($idx + 1),
              ];
          }
      }
  } else {
      $igSinglePath = $coverSquarePath !== '' ? $coverSquarePath : ($coverFallbackPath !== '' ? $coverFallbackPath : $coverLandscapePath);
      if ($igSinglePath !== '') {
          $igPreviewImages[] = [
              'url' => asset('storage/' . ltrim($igSinglePath, '/')),
              'label' => 'รูปปก 1:1',
          ];
      }
  }
  $igPreviewModeLabel = count($igPreviewImages) >= 2
      ? 'Carousel · ' . count($igPreviewImages) . ' รูป'
      : 'Single Image · รูปเดี่ยว 1:1';

  // Exact LINE default image preview matching LineNotifier::broadcastArticle (1:1 raster PNG/JPG only)
  $lineDefaultImageUrl = '';
  $lineDefaultImageWarning = '';
  if ($coverSquarePath !== '') {
      $sqExt = strtolower(pathinfo($coverSquarePath, PATHINFO_EXTENSION));
      if (in_array($sqExt, ['png', 'jpg', 'jpeg'], true)) {
          $lineDefaultImageUrl = asset('storage/' . ltrim($coverSquarePath, '/'));
      } elseif ($sqExt === 'svg') {
          $pngCandidate = preg_replace('/\.svg$/i', '.png', ltrim($coverSquarePath, '/'));
          if ($pngCandidate && \Illuminate\Support\Facades\Storage::disk('public')->exists($pngCandidate)) {
              $lineDefaultImageUrl = asset('storage/' . $pngCandidate);
          } else {
              $lineDefaultImageWarning = 'รูปปก 1:1 เป็นไฟล์ SVG (LINE ไม่รองรับ SVG) — ระบบจะส่งเฉพาะข้อความ';
          }
      }
  } else {
      $lineDefaultImageWarning = 'ยังไม่มีรูปปก 1:1 (JPG/PNG) ในแท็บเนื้อหา — ระบบจะส่งเฉพาะข้อความ';
  }
@endphp

<style>
  .article-content-tabs {
    margin-top: 26px;
    border-radius: 16px;
    border: 1.5px solid rgba(216, 163, 74, 0.24);
    background: #ffffff;
    overflow: hidden;
    box-shadow: 0 8px 24px rgba(70, 55, 43, 0.04);
  }
  .article-tabs-bar {
    display: flex;
    align-items: stretch;
    gap: 4px;
    padding: 0 18px;
    background: #faf6ef;
    border-bottom: 1.5px solid rgba(216, 163, 74, 0.22);
    overflow-x: auto;
  }
  .article-tab-btn {
    position: relative;
    display: flex;
    flex-direction: column;
    align-items: flex-start;
    justify-content: center;
    gap: 3px;
    min-height: 62px;
    padding: 13px 20px 12px;
    margin-bottom: -1.5px;
    border: 0;
    border-left: 1px solid transparent;
    border-right: 1px solid transparent;
    border-bottom: 3px solid transparent;
    background: transparent;
    color: #78695c;
    text-align: left;
    cursor: pointer;
    transition: color 0.18s ease, background-color 0.18s ease, border-color 0.18s ease;
    white-space: nowrap;
  }
  .article-tab-btn:hover {
    color: #2b211a;
    background: rgba(255, 255, 255, 0.55);
  }
  .article-tab-btn.is-active {
    background: #ffffff;
    color: #1e1915;
    border-left-color: rgba(216, 163, 74, 0.18);
    border-right-color: rgba(216, 163, 74, 0.18);
    border-bottom-color: #d8a34a;
  }
  .article-tab-btn__row {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    font-size: 14.5px;
    font-weight: 800;
    line-height: 1.25;
  }
  .article-tab-btn__sub {
    font-size: 12px;
    font-weight: 500;
    color: #8a7b6e;
    padding-left: 25px;
    line-height: 1.3;
  }
  .article-tab-btn.is-active .article-tab-btn__sub {
    color: #6b5d52;
  }
  .article-tab-btn__icon {
    width: 17px;
    height: 17px;
    flex-shrink: 0;
    color: #8c7b6c;
    transition: color 0.18s ease;
  }
  .article-tab-btn.is-active .article-tab-btn__icon {
    color: #b88224;
  }
  .article-tab-badges {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    margin-left: 4px;
  }
  .article-tab-badge {
    display: inline-flex;
    align-items: center;
    padding: 2px 8px;
    border-radius: 999px;
    font-size: 10.5px;
    font-weight: 800;
    letter-spacing: 0.02em;
    border: 1px solid transparent;
  }
  .article-tab-badge--fb {
    background: #eff6ff;
    color: #1d4ed8;
    border-color: #bfdbfe;
  }
  .article-tab-badge--line {
    background: #f5f3ff;
    color: #6d28d9;
    border-color: #ddd6fe;
  }
  .article-tab-badge--ig {
    background: #fdf2f8;
    color: #be185d;
    border-color: #fbcfe8;
  }
  .article-tab-panel {
    padding: 24px 24px 26px;
    background: #ffffff;
  }
  .article-tab-panel[hidden] {
    display: none !important;
  }
  .article-tab-panel > .article-edit-highlight:first-child {
    margin-top: 0 !important;
  }

  /* ---- Social Platform Cards ---- */
  .social-cards-stack {
    display: flex;
    flex-direction: column;
    gap: 20px;
  }
  .social-card {
    border-radius: 14px;
    border: 1.5px solid #e5e7eb;
    background: #ffffff;
    overflow: hidden;
  }
  .social-card--fb {
    border-color: #dbeafe;
  }
  .social-card--line {
    border-color: #d1fae5;
  }
  .social-card--ig {
    border-color: #fbcfe8;
  }
  .social-card__head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 14px;
    flex-wrap: wrap;
    padding: 16px 20px;
    border-bottom: 1px solid #f1f5f9;
  }
  .social-card--fb .social-card__head {
    background: linear-gradient(135deg, #f8fbff 0%, #eff6ff 100%);
    border-bottom-color: #dbeafe;
  }
  .social-card--line .social-card__head {
    background: linear-gradient(135deg, #f7fef9 0%, #ecfdf5 100%);
    border-bottom-color: #d1fae5;
  }
  .social-card--ig .social-card__head {
    background: linear-gradient(135deg, #fff7fb 0%, #fdf2f8 100%);
    border-bottom-color: #fbcfe8;
  }
  .social-card__brand {
    display: flex;
    align-items: center;
    gap: 12px;
  }
  .social-card__icon {
    width: 38px;
    height: 38px;
    border-radius: 10px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
  }
  .social-card--fb .social-card__icon {
    background: #2563eb;
    color: #ffffff;
  }
  .social-card--line .social-card__icon {
    background: #06c755;
    color: #ffffff;
  }
  .social-card--ig .social-card__icon {
    background: linear-gradient(135deg, #f59e0b 0%, #ec4899 50%, #7c3aed 100%);
    color: #ffffff;
  }
  .social-card__title {
    margin: 0;
    font-size: 15.5px;
    font-weight: 800;
    color: #111827;
    display: flex;
    align-items: center;
    gap: 8px;
    flex-wrap: wrap;
  }
  .social-card__subtitle {
    margin: 2px 0 0;
    font-size: 12.5px;
    color: #64748b;
  }
  .social-card__sent-pill {
    display: inline-flex;
    align-items: center;
    padding: 2px 9px;
    border-radius: 999px;
    font-size: 11px;
    font-weight: 700;
    background: #ecfdf5;
    color: #047857;
    border: 1px solid #a7f3d0;
  }
  .social-card__mode-pill {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 2px 10px;
    border-radius: 999px;
    font-size: 11.5px;
    font-weight: 700;
  }
  .social-card--fb .social-card__mode-pill {
    background: #dbeafe;
    color: #1e40af;
    border: 1px solid #93c5fd;
  }
  .social-card--line .social-card__mode-pill {
    background: #dcfce7;
    color: #065f46;
    border: 1px solid #86efac;
  }
  .social-card--ig .social-card__mode-pill {
    background: #fce7f3;
    color: #9d174d;
    border: 1px solid #f9a8d4;
  }
  .social-card__mode-pill::before {
    content: "";
    width: 7px;
    height: 7px;
    border-radius: 50%;
    background: currentColor;
  }

  /* Pill Switch */
  .social-switch {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    cursor: pointer;
    user-select: none;
    padding: 6px 12px;
    border-radius: 999px;
    background: #ffffff;
    border: 1px solid #e2e8f0;
  }
  .social-switch__label {
    font-size: 13px;
    font-weight: 700;
    color: #334155;
  }
  .social-switch__input {
    position: relative;
    appearance: none;
    -webkit-appearance: none;
    width: 40px;
    height: 22px;
    border-radius: 999px;
    background: #cbd5e1;
    cursor: pointer;
    transition: background-color 0.2s ease;
    margin: 0;
    flex-shrink: 0;
  }
  .social-switch__input::after {
    content: "";
    position: absolute;
    top: 3px;
    left: 3px;
    width: 16px;
    height: 16px;
    border-radius: 50%;
    background: #ffffff;
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.2);
    transition: transform 0.2s ease;
  }
  .social-switch__input:checked {
    background: #2563eb;
  }
  .social-card--line .social-switch__input:checked {
    background: #06c755;
  }
  .social-card--ig .social-switch__input:checked {
    background: #db2777;
  }
  .social-switch__input:checked::after {
    transform: translateX(18px);
  }

  .social-card__body {
    padding: 18px 20px 20px;
  }

  /* Clear Radio Choices */
  .social-mode-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    flex-wrap: wrap;
    margin-bottom: 14px;
  }
  .social-mode-bar {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    flex-wrap: wrap;
  }
  .social-mode-btn {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 8px 14px;
    border-radius: 10px;
    border: 1.5px solid #cbd5e1;
    background: #ffffff;
    color: #475569;
    font-size: 13px;
    font-weight: 700;
    cursor: pointer;
    transition: all 0.16s ease;
  }
  .social-mode-btn:hover {
    border-color: #94a3b8;
    color: #0f172a;
    background: #f8fafc;
  }
  .social-mode-btn__dot {
    width: 15px;
    height: 15px;
    border-radius: 50%;
    border: 2px solid #94a3b8;
    background: #ffffff;
    flex-shrink: 0;
    position: relative;
    transition: all 0.16s ease;
  }
  .social-mode-btn.is-active .social-mode-btn__dot {
    border-color: #ffffff;
    background: transparent;
  }
  .social-mode-btn.is-active .social-mode-btn__dot::after {
    content: "";
    position: absolute;
    inset: 2.5px;
    border-radius: 50%;
    background: #ffffff;
  }
  .social-card--fb .social-mode-btn.is-active {
    background: #2563eb;
    border-color: #2563eb;
    color: #ffffff;
    box-shadow: 0 3px 10px rgba(37, 99, 235, 0.24);
  }
  .social-card--line .social-mode-btn.is-active {
    background: #06c755;
    border-color: #06c755;
    color: #ffffff;
    box-shadow: 0 3px 10px rgba(6, 199, 85, 0.24);
  }

  .social-output-label {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    margin-bottom: 8px;
    font-size: 12.5px;
    font-weight: 800;
    color: #334155;
  }
  .social-mode-tools {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    flex-wrap: wrap;
  }
  .social-link-btn {
    padding: 5px 10px;
    border-radius: 7px;
    border: 1px solid #e2e8f0;
    background: #ffffff;
    color: #475569;
    font-size: 12px;
    font-weight: 700;
    text-decoration: none;
    cursor: pointer;
    transition: all 0.15s ease;
  }
  .social-link-btn:hover {
    border-color: #d8a34a;
    color: #8b5a1f;
    background: #fffdf7;
  }
  .social-readonly-box {
    border-radius: 10px;
    border: 1px solid #e2e8f0;
    background: #f8fafc;
    padding: 14px 16px;
  }
  .social-readonly-box__pre {
    margin: 0;
    font-family: inherit;
    font-size: 14px;
    line-height: 1.65;
    color: #1e293b;
    white-space: pre-wrap;
    word-break: break-word;
  }
  .social-count-pill {
    display: inline-flex;
    align-items: center;
    padding: 3px 10px;
    border-radius: 999px;
    font-size: 12px;
    font-weight: 700;
    background: #f1f5f9;
    color: #475569;
    border: 1px solid #cbd5e1;
  }
  .social-helper-note {
    margin: 8px 0 0;
    font-size: 12px;
    color: #64748b;
    line-height: 1.5;
  }

  /* Compact Post Image Preview Strip */
  .social-media-preview {
    display: flex;
    align-items: center;
    gap: 12px;
    flex-wrap: wrap;
    margin-bottom: 14px;
    padding: 10px 12px;
    border-radius: 10px;
    border: 1px solid #e2e8f0;
    background: #f8fafc;
  }
  .social-media-preview--warn {
    border-color: #fde68a;
    background: #fffbeb;
  }
  .social-media-preview__thumbs {
    display: flex;
    align-items: center;
    gap: 8px;
    flex-wrap: wrap;
  }
  .social-media-preview__thumb {
    width: 64px;
    height: 64px;
    border-radius: 8px;
    border: 1px solid #cbd5e1;
    background: #ffffff;
    object-fit: cover;
    display: block;
    flex-shrink: 0;
  }
  .social-media-preview__thumb--wide {
    width: 104px;
    height: 60px;
  }
  .social-media-preview__info {
    display: flex;
    flex-direction: column;
    gap: 2px;
    min-width: 0;
  }
  .social-media-preview__title {
    font-size: 12.5px;
    font-weight: 800;
    color: #1e293b;
  }
  .social-media-preview__sub {
    font-size: 12px;
    color: #64748b;
    line-height: 1.4;
  }
  .social-media-preview--warn .social-media-preview__title {
    color: #92400e;
  }
  .social-media-preview--warn .social-media-preview__sub {
    color: #b45309;
  }

  /* ---- LINE OA Manager-style Multi-Bubble Composer ---- */
  .line-bubbles-list {
    display: flex;
    flex-direction: column;
    gap: 14px;
  }
  .line-bubble-item {
    border: 1px solid #d1d5db;
    border-radius: 10px;
    background: #ffffff;
    overflow: hidden;
  }
  .line-bubble-item__toolbar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    padding: 8px 12px;
    background: #f9fafb;
    border-bottom: 1px solid #e5e7eb;
  }
  .line-bubble-item__types {
    display: inline-flex;
    align-items: center;
    gap: 4px;
  }
  .line-bubble-type-btn {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    height: 34px;
    padding: 0 11px;
    border-radius: 6px;
    border: 1px solid transparent;
    background: transparent;
    color: #4b5563;
    font-size: 12.5px;
    font-weight: 700;
    cursor: pointer;
    transition: all 0.15s ease;
  }
  .line-bubble-type-btn:hover {
    background: #e5e7eb;
    color: #111827;
  }
  .line-bubble-type-btn.is-active {
    background: #d1d5db;
    color: #111827;
    border-color: #9ca3af;
  }
  .line-bubble-item__num {
    margin-left: 8px;
    font-size: 12px;
    font-weight: 700;
    color: #6b7280;
  }
  .line-bubble-item__controls {
    display: inline-flex;
    align-items: center;
    gap: 4px;
  }
  .line-bubble-ctrl-btn {
    width: 30px;
    height: 30px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    border-radius: 6px;
    border: 1px solid #e5e7eb;
    background: #ffffff;
    color: #4b5563;
    cursor: pointer;
    transition: all 0.15s ease;
  }
  .line-bubble-ctrl-btn:hover:not(:disabled) {
    background: #f3f4f6;
    color: #111827;
    border-color: #cbd5e1;
  }
  .line-bubble-ctrl-btn:disabled {
    opacity: 0.35;
    cursor: not-allowed;
  }
  .line-bubble-ctrl-btn--remove:hover:not(:disabled) {
    background: #fef2f2;
    color: #dc2626;
    border-color: #fecaca;
  }
  .line-bubble-item__body {
    padding: 14px;
  }
  .line-bubble-textarea {
    width: 100%;
    min-height: 108px;
    padding: 10px 12px;
    border-radius: 8px;
    border: 1px solid #cbd5e1;
    font-size: 14px;
    line-height: 1.6;
    color: #111827;
    resize: vertical;
    outline: none;
    transition: border-color 0.15s ease, box-shadow 0.15s ease;
  }
  .line-bubble-textarea:focus {
    border-color: #06c755;
    box-shadow: 0 0 0 3px rgba(6, 199, 85, 0.14);
  }
  .line-bubble-text-footer {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    flex-wrap: wrap;
    margin-top: 8px;
  }
  .line-bubble-quick-btns {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    flex-wrap: wrap;
  }
  .line-bubble-quick-btn {
    padding: 4px 10px;
    border-radius: 6px;
    border: 1px solid #d1d5db;
    background: #ffffff;
    color: #374151;
    font-size: 12px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.15s ease;
  }
  .line-bubble-quick-btn:hover {
    background: #f3f4f6;
    border-color: #9ca3af;
  }
  .line-bubble-counter {
    font-size: 12.5px;
    font-weight: 700;
    color: #6b7280;
  }
  .line-bubble-counter.is-ok { color: #047857; }
  .line-bubble-counter.is-warn { color: #b45309; }
  .line-bubble-counter.is-over { color: #dc2626; }

  .line-bubble-image-grid {
    display: flex;
    align-items: flex-start;
    gap: 14px;
    flex-wrap: wrap;
  }
  .line-bubble-image-thumb {
    width: 96px;
    height: 96px;
    border-radius: 10px;
    border: 1px solid #d1d5db;
    background: #f8fafc;
    overflow: hidden;
    flex-shrink: 0;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #94a3b8;
    font-size: 11.5px;
    text-align: center;
    padding: 6px;
  }
  .line-bubble-image-thumb img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
  }
  .line-bubble-image-fields {
    flex: 1 1 220px;
    display: flex;
    flex-direction: column;
    gap: 10px;
  }
  .line-bubble-select {
    width: 100%;
    padding: 8px 12px;
    border-radius: 8px;
    border: 1px solid #cbd5e1;
    background: #ffffff;
    font-size: 13.5px;
    color: #111827;
  }
  .line-bubbles-actions {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    flex-wrap: wrap;
    margin-top: 14px;
  }
  .line-bubble-add-btn {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 8px 16px;
    border-radius: 8px;
    border: 1.5px solid #06c755;
    background: #ffffff;
    color: #059642;
    font-size: 13.5px;
    font-weight: 800;
    cursor: pointer;
    transition: all 0.15s ease;
  }
  .line-bubble-add-btn:hover:not(:disabled) {
    background: #06c755;
    color: #ffffff;
  }
  .line-bubble-add-btn:disabled {
    opacity: 0.45;
    cursor: not-allowed;
  }

  @media (max-width: 768px) {
    .article-tabs-bar { padding: 0 8px; }
    .article-tab-btn { flex: 1 1 50%; padding: 12px 12px 11px; min-height: 54px; }
    .article-tab-btn__row { font-size: 13.5px; }
    .article-tab-btn__sub { display: none; }
    .article-tab-panel { padding: 18px 14px 20px; }
    .social-card__head, .social-card__body { padding: 14px; }
    .social-mode-bar { width: 100%; }
    .social-mode-btn { flex: 1 1 auto; justify-content: center; padding: 8px 10px; font-size: 12.5px; }
  }
</style>

<div
  class="social-cards-stack"
  data-article-base-url="{{ $articleBaseUrl }}"
  data-storage-base-url="{{ $storageBaseUrl }}"
  data-cover-square-url="{{ $coverSquareUrl }}"
  data-cover-landscape-url="{{ $coverLandscapeUrl }}"
>

  {{-- ==================== Card 1: Facebook Page ==================== --}}
  <div class="social-card social-card--fb" data-fb-card data-fb-initial-mode="{{ $fbInitialMode }}" data-fb-live-template="{{ $isFbSpecialTemplate ? '' : $fbRawTemplate }}">
    <div class="social-card__head">
      <div class="social-card__brand">
        <span class="social-card__icon" aria-hidden="true">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor"><path d="M13.5 21v-8.2h2.7l.4-3.2h-3.1V7.6c0-.9.3-1.6 1.6-1.6h1.7V3.1c-.3 0-1.3-.1-2.5-.1-2.5 0-4.1 1.5-4.1 4.2v2.4H7.5v3.2h2.7V21h3.3z"/></svg>
        </span>
        <div>
          <h3 class="social-card__title">
            <span>Facebook Page</span>
            <span id="fb_active_mode_pill" class="social-card__mode-pill">
              {{ $fbInitialMode === 'custom' ? 'จะส่ง: ข้อความที่เขียนเอง' : 'จะส่ง: Template กลาง' }}
            </span>
          </h3>
          <p class="social-card__subtitle">โพสต์ลงเพจและแจ้งเตือน LINE กลุ่มแอดมินเมื่อเผยแพร่</p>
        </div>
      </div>

      <label class="social-switch" for="social_is_auto_post">
        <input type="hidden" name="is_auto_post" value="0">
        <span class="social-switch__label">แชร์อัตโนมัติ</span>
        <input
          type="checkbox"
          id="social_is_auto_post"
          class="social-switch__input"
          name="is_auto_post"
          value="1"
          data-social-toggle="fb"
          {{ $isAutoPostChecked ? 'checked' : '' }}
        >
      </label>
    </div>

    <div class="social-card__body">
      <input type="hidden" id="fb_post_type" name="fb_post_type" value="{{ $fbPostType }}" />

      <div style="margin-bottom: 16px; padding-bottom: 14px; border-bottom: 1px dashed #dbeafe;">
        <div class="social-output-label" style="margin-bottom: 8px;">
          <span>รูปแบบการโพสต์บน Facebook</span>
        </div>
        <div class="social-mode-bar" role="radiogroup" aria-label="เลือกรูปแบบการโพสต์ Facebook">
          <button
            type="button"
            role="radio"
            aria-checked="{{ $fbPostType === 'link' ? 'true' : 'false' }}"
            class="social-mode-btn {{ $fbPostType === 'link' ? 'is-active' : '' }}"
            data-fb-post-type-btn="link"
          >
            <span class="social-mode-btn__dot" aria-hidden="true"></span>
            <span>แชร์ลิงก์ URL (Link Post)</span>
          </button>
          <button
            type="button"
            role="radio"
            aria-checked="{{ $fbPostType === 'photo' ? 'true' : 'false' }}"
            class="social-mode-btn {{ $fbPostType === 'photo' ? 'is-active' : '' }}"
            data-fb-post-type-btn="photo"
          >
            <span class="social-mode-btn__dot" aria-hidden="true"></span>
            <span>โพสต์รูปภาพเต็มใบ (Photo Post)</span>
          </button>
        </div>
        <p id="fb_post_type_hint" class="social-helper-note" style="margin-top: 6px;">
          @if($fbPostType === 'photo')
            โพสต์เป็นรูปภาพเต็มใบ 1:1 (ไม่โดนครอปหัว-ท้าย ไม่มีกรอบลิงก์เว็บด้านล่าง)
          @else
            แชร์เป็นลิงก์บทความ (แสดงกรอบ SUPERNUMBER.CO.TH กดที่รูปแล้วเข้าเว็บได้ทันที)
          @endif
        </p>
      </div>

      <div class="social-mode-row">
        <div class="social-mode-bar" role="radiogroup" aria-label="เลือกวิธีส่งข้อความ Facebook">
          <button type="button" role="radio" aria-checked="{{ $fbInitialMode === 'template' ? 'true' : 'false' }}" class="social-mode-btn {{ $fbInitialMode === 'template' ? 'is-active' : '' }}" data-fb-mode-btn="template">
            <span class="social-mode-btn__dot" aria-hidden="true"></span>
            <span>ใช้ Template กลาง</span>
          </button>
          <button type="button" role="radio" aria-checked="{{ $fbInitialMode === 'custom' ? 'true' : 'false' }}" class="social-mode-btn {{ $fbInitialMode === 'custom' ? 'is-active' : '' }}" data-fb-mode-btn="custom">
            <span class="social-mode-btn__dot" aria-hidden="true"></span>
            <span>เขียนข้อความเอง</span>
          </button>
        </div>
        <div class="social-mode-tools">
          <span id="fb_post_message_counter" class="social-count-pill">Template กลาง</span>
          <button type="button" id="fb_fill_from_template_btn" class="social-link-btn" style="{{ $fbInitialMode === 'custom' ? '' : 'display:none;' }}">ดึงจาก Template กลาง</button>
          <a href="{{ route('admin.auto-messages') }}" target="_blank" id="fb_edit_template_link" class="social-link-btn" style="{{ $fbInitialMode === 'template' ? '' : 'display:none;' }}">แก้ Template กลาง</a>
        </div>
      </div>

      <div class="social-output-label">
        <span id="fb_output_heading">{{ $fbInitialMode === 'custom' ? 'ข้อความที่จะส่งจริง (เขียนเอง)' : 'ข้อความที่จะส่งจริง (จาก Template กลาง)' }}</span>
      </div>

      {{-- Compact preview of the exact image(s) posted to Facebook --}}
      <div
        id="fb_media_preview_strip"
        class="social-media-preview {{ $fbUsesFallbackBanner ? 'social-media-preview--warn' : '' }}"
        data-fb-preview-type="{{ $isMultiCardPreview ? 'multi_card' : ($isLotteryPreview ? 'lottery' : 'standard') }}"
      >
        <div class="social-media-preview__thumbs" id="fb_media_preview_thumbs">
          @foreach($fbPreviewImages as $img)
            <img
              src="{{ $img['url'] }}"
              alt="{{ $img['label'] }}"
              title="{{ $img['label'] }}"
              class="social-media-preview__thumb {{ $img['wide'] ? 'social-media-preview__thumb--wide' : '' }}"
            />
          @endforeach
        </div>
        <div class="social-media-preview__info">
          <span class="social-media-preview__title" id="fb_media_preview_title">รูปที่จะแสดงบน Facebook ({{ $fbPreviewModeLabel }})</span>
          <span class="social-media-preview__sub" id="fb_media_preview_sub">
            @if($fbUsesFallbackBanner)
              ยังไม่ได้อัปโหลดรูปปกในแท็บ "เนื้อหาบทความ" — Facebook จะดึงแบนเนอร์หลักของเว็บแทน
            @elseif($isMultiCardPreview && count($fbPreviewImages) >= 2)
              โพสต์เป็นอัลบั้มหลายรูป (Hero + การ์ดทุกใบเรียงตามลำดับ)
            @else
              ดึงอัตโนมัติจากรูปปกในแท็บ "เนื้อหาบทความ"
            @endif
          </span>
        </div>
      </div>

      <div id="fb_mode_template_view" class="social-readonly-box" style="{{ $fbInitialMode === 'template' ? '' : 'display:none;' }}">
        <pre id="fb_default_template_body" class="social-readonly-box__pre">{{ $fbDefaultPreview }}</pre>
      </div>

      <div id="fb_mode_custom_view" style="{{ $fbInitialMode === 'custom' ? '' : 'display:none;' }}">
        <textarea
          id="fb_post_message"
          name="fb_post_message"
          class="admin-input"
          rows="5"
          maxlength="5000"
          style="width: 100%; min-height: 130px; padding-top: 12px;"
          placeholder="พิมพ์แคปชันสำหรับโพสต์ Facebook Page (ใส่แฮชแท็กหรือตัวแปร {title}, {excerpt}, {article_url} ได้)"
        >{{ $fbPostMessage }}</textarea>
        <p class="social-helper-note">รองรับสูงสุด 5,000 ตัวอักษร (สำหรับบทความหลายรูป หากไม่ได้วางลิงก์ ระบบจะต่อลิงก์บทความท้ายข้อความให้)</p>
      </div>
    </div>
  </div>

  {{-- ==================== Card 2: LINE OA Broadcast ==================== --}}
  <div
    class="social-card social-card--line"
    data-line-card
    data-line-initial-mode="{{ $lineInitialMode }}"
    data-line-live-template="{{ $lineRawTemplate }}"
    data-line-max-bubbles="{{ $lineMaxBubbles }}"
  >
    <div class="social-card__head">
      <div class="social-card__brand">
        <span class="social-card__icon" aria-hidden="true">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/></svg>
        </span>
        <div>
          <h3 class="social-card__title">
            <span>LINE OA Broadcast</span>
            <span id="line_active_mode_pill" class="social-card__mode-pill">
              {{ $lineInitialMode === 'same_as_fb' ? 'จะส่ง: เหมือน Facebook' : ($lineInitialMode === 'custom' ? 'จะส่ง: จัดบอลลูนเอง' : 'จะส่ง: Template กลาง') }}
            </span>
            @if($isLineBroadcasted)
              <span class="social-card__sent-pill">Broadcast แล้ว (ไม่ส่งซ้ำอัตโนมัติ)</span>
            @endif
          </h3>
          <p class="social-card__subtitle">ส่งถึงผู้ติดตามทั้งหมด (สูงสุด {{ $lineMaxBubbles }} บอลลูนต่อครั้ง — คิดโควตาเป็น 1 Broadcast เท่าเดิม)</p>
        </div>
      </div>

      <label class="social-switch" for="social_is_auto_line_broadcast">
        <input type="hidden" name="is_auto_line_broadcast" value="0">
        <span class="social-switch__label">Broadcast อัตโนมัติ</span>
        <input
          type="checkbox"
          id="social_is_auto_line_broadcast"
          class="social-switch__input"
          name="is_auto_line_broadcast"
          value="1"
          data-social-toggle="line"
          {{ $isAutoLineBroadcastChecked ? 'checked' : '' }}
        >
      </label>
    </div>

    <div class="social-card__body">
      <div class="social-mode-row">
        <div class="social-mode-bar" role="radiogroup" aria-label="เลือกวิธีส่งข้อความ LINE OA">
          <button type="button" role="radio" aria-checked="{{ $lineInitialMode === 'template' ? 'true' : 'false' }}" class="social-mode-btn {{ $lineInitialMode === 'template' ? 'is-active' : '' }}" data-line-mode-btn="template">
            <span class="social-mode-btn__dot" aria-hidden="true"></span>
            <span>ใช้ Template กลาง</span>
          </button>
          <button type="button" role="radio" aria-checked="{{ $lineInitialMode === 'same_as_fb' ? 'true' : 'false' }}" class="social-mode-btn {{ $lineInitialMode === 'same_as_fb' ? 'is-active' : '' }}" data-line-mode-btn="same_as_fb">
            <span class="social-mode-btn__dot" aria-hidden="true"></span>
            <span>ใช้เหมือน Facebook</span>
          </button>
          <button type="button" role="radio" aria-checked="{{ $lineInitialMode === 'custom' ? 'true' : 'false' }}" class="social-mode-btn {{ $lineInitialMode === 'custom' ? 'is-active' : '' }}" data-line-mode-btn="custom">
            <span class="social-mode-btn__dot" aria-hidden="true"></span>
            <span>จัดบอลลูนเอง (แบบ LINE OA)</span>
          </button>
        </div>
        <div class="social-mode-tools">
          <span
            id="line_broadcast_message_counter"
            class="social-count-pill"
            data-recommended="{{ $lineRecommendedLength }}"
            data-warning="{{ $lineWarningLength }}"
            data-max="{{ $lineMaxLength }}"
          >0 / {{ $lineMaxLength }} ตัวอักษร</span>
          <a href="{{ route('admin.auto-messages') }}" target="_blank" id="line_edit_template_link" class="social-link-btn" style="{{ $lineInitialMode === 'template' ? '' : 'display:none;' }}">แก้ Template กลาง</a>
        </div>
      </div>

      <div class="social-output-label">
        <span id="line_output_heading">
          {{ $lineInitialMode === 'same_as_fb' ? 'ข้อความที่จะส่งจริง (ซิงก์จาก Facebook)' : ($lineInitialMode === 'custom' ? 'บอลลูนที่จะส่งจริง (เรียงจากบนลงล่าง สูงสุด 5 บอลลูน)' : 'ข้อความที่จะส่งจริง (รูปปก 1:1 + ข้อความจาก Template กลาง)') }}
        </span>
      </div>

      {{-- Hidden single-message input used for template (blank) and same_as_fb (synced text) modes --}}
      <textarea id="line_broadcast_message" name="line_broadcast_message" style="display:none;">{{ $lineBroadcastMessage }}</textarea>

      {{-- Compact preview of the 1:1 image bubble sent in template / same_as_fb modes --}}
      <div
        id="line_default_media_preview"
        class="social-media-preview {{ $lineDefaultImageUrl === '' ? 'social-media-preview--warn' : '' }}"
        style="{{ $lineInitialMode === 'custom' ? 'display:none;' : '' }}"
      >
        <div class="social-media-preview__thumbs" id="line_default_media_thumb_wrap">
          @if($lineDefaultImageUrl !== '')
            <img
              src="{{ $lineDefaultImageUrl }}"
              alt="รูปปก 1:1 สำหรับ LINE OA"
              class="social-media-preview__thumb"
            />
          @endif
        </div>
        <div class="social-media-preview__info">
          <span class="social-media-preview__title" id="line_default_media_title">
            {{ $lineDefaultImageUrl !== '' ? 'บอลลูนที่ 1: รูปปก 1:1 (ส่งคู่กับข้อความด้านล่าง)' : 'บอลลูนรูปภาพ: ยังไม่มีรูปปก 1:1' }}
          </span>
          <span class="social-media-preview__sub" id="line_default_media_sub">
            {{ $lineDefaultImageUrl !== '' ? 'ดึงอัตโนมัติจากรูปปก 1:1 ในแท็บ "เนื้อหาบทความ"' : $lineDefaultImageWarning }}
          </span>
        </div>
      </div>

      {{-- Mode 1: Central Template Preview --}}
      <div id="line_mode_template_view" class="social-readonly-box" style="{{ $lineInitialMode === 'template' ? '' : 'display:none;' }}">
        <pre id="line_default_template_body" class="social-readonly-box__pre">{{ $lineDefaultPreview }}</pre>
      </div>

      {{-- Mode 2: Synced with Facebook Preview --}}
      <div id="line_mode_same_fb_view" style="{{ $lineInitialMode === 'same_as_fb' ? '' : 'display:none;' }}">
        <div class="social-readonly-box" style="background: #f0fdf4; border-color: #bbf7d0;">
          <pre id="line_synced_fb_body" class="social-readonly-box__pre"></pre>
        </div>
        <p id="line_same_fb_note" class="social-helper-note">ข้อความซิงก์ตาม Facebook Page ด้านบนอัตโนมัติ (ส่งคู่กับรูปปก 1:1)</p>
      </div>

      {{-- Mode 3: LINE OA Manager-style Multi-Bubble Composer --}}
      <div id="line_mode_custom_view" style="{{ $lineInitialMode === 'custom' ? '' : 'display:none;' }}">
        <div id="line_bubbles_container" class="line-bubbles-list"></div>

        <div class="line-bubbles-actions">
          <button type="button" id="line_add_bubble_btn" class="line-bubble-add-btn">
            <span>+ เพิ่ม</span>
          </button>
          <div style="display:inline-flex; align-items:center; gap:10px; flex-wrap:wrap;">
            <span id="line_bubbles_count_label" style="font-size:12.5px; font-weight:700; color:#64748b;">0 / {{ $lineMaxBubbles }} บอลลูน</span>
            <button type="button" id="line_reset_default_bubbles_btn" class="social-link-btn">เริ่มจากรูปปก + ข้อความ Template กลาง</button>
          </div>
        </div>
      </div>
    </div>
  </div>

  {{-- ==================== Card 3: Instagram Business ==================== --}}
  <div
    class="social-card social-card--ig"
    data-ig-card
    data-ig-initial-mode="{{ $igInitialMode }}"
    data-ig-live-template="{{ $isFbSpecialTemplate ? '' : $igRawTemplate }}"
    data-ig-max-len="{{ $igMaxLength }}"
  >
    <div class="social-card__head">
      <div class="social-card__brand">
        <span class="social-card__icon" aria-hidden="true">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="5" /><circle cx="12" cy="12" r="4" /><circle cx="17.5" cy="6.5" r="1" fill="currentColor" stroke="none" /></svg>
        </span>
        <div>
          <h3 class="social-card__title">
            <span>Instagram</span>
            <span id="ig_active_mode_pill" class="social-card__mode-pill">
              {{ $igInitialMode === 'custom' ? 'จะส่ง: แคปชันที่เขียนเอง' : 'จะส่ง: Template กลาง' }}
            </span>
            @if ($isIgPosted)
              <span class="social-card__sent-pill">แชร์แล้ว</span>
            @endif
          </h3>
          <p class="social-card__subtitle">โพสต์ลงบัญชี Instagram Business (รูปเดี่ยว 1:1 หรือ Carousel หลายรูปอัตโนมัติ)</p>
        </div>
      </div>

      <label class="social-switch" for="social_is_auto_ig_post">
        <input type="hidden" name="is_auto_ig_post" value="0">
        <span class="social-switch__label">แชร์อัตโนมัติ</span>
        <input
          type="checkbox"
          id="social_is_auto_ig_post"
          class="social-switch__input"
          name="is_auto_ig_post"
          value="1"
          data-social-toggle="ig"
          {{ $isAutoIgPostChecked ? 'checked' : '' }}
        >
      </label>
    </div>

    <div class="social-card__body">
      <div class="social-mode-row">
        <div class="social-mode-bar" role="radiogroup" aria-label="เลือกวิธีส่งแคปชัน Instagram">
          <button type="button" role="radio" aria-checked="{{ $igInitialMode === 'template' ? 'true' : 'false' }}" class="social-mode-btn {{ $igInitialMode === 'template' ? 'is-active' : '' }}" data-ig-mode-btn="template">
            <span class="social-mode-btn__dot" aria-hidden="true"></span>
            <span>ใช้ Template กลาง</span>
          </button>
          <button type="button" role="radio" aria-checked="{{ $igInitialMode === 'custom' ? 'true' : 'false' }}" class="social-mode-btn {{ $igInitialMode === 'custom' ? 'is-active' : '' }}" data-ig-mode-btn="custom">
            <span class="social-mode-btn__dot" aria-hidden="true"></span>
            <span>เขียนแคปชันเอง</span>
          </button>
        </div>
        <div class="social-mode-tools">
          <span id="ig_post_message_counter" class="social-count-pill">Template กลาง</span>
          <button type="button" id="ig_fill_from_template_btn" class="social-link-btn" style="{{ $igInitialMode === 'custom' ? '' : 'display:none;' }}">ดึงจาก Template กลาง</button>
          <a href="{{ route('admin.auto-messages') }}" target="_blank" id="ig_edit_template_link" class="social-link-btn" style="{{ $igInitialMode === 'template' ? '' : 'display:none;' }}">แก้ Template กลาง</a>
        </div>
      </div>

      <div class="social-output-label">
        <span id="ig_output_heading">{{ $igInitialMode === 'custom' ? 'แคปชันที่จะส่งจริง (เขียนเอง)' : 'แคปชันที่จะส่งจริง (จาก Template กลาง)' }}</span>
      </div>

      <div
        id="ig_media_preview_strip"
        class="social-media-preview {{ $igPreviewImages === [] ? 'social-media-preview--warn' : '' }}"
      >
        <div class="social-media-preview__thumbs" id="ig_media_preview_thumbs">
          @foreach($igPreviewImages as $img)
            <img
              src="{{ $img['url'] }}"
              alt="{{ $img['label'] }}"
              title="{{ $img['label'] }}"
              class="social-media-preview__thumb"
            />
          @endforeach
        </div>
        <div class="social-media-preview__info">
          <span class="social-media-preview__title" id="ig_media_preview_title">รูปที่จะแสดงบน Instagram ({{ $igPreviewModeLabel }})</span>
          <span class="social-media-preview__sub" id="ig_media_preview_sub">
            @if($igPreviewImages === [])
              ยังไม่ได้อัปโหลดรูปปกในแท็บ "เนื้อหาบทความ" — Instagram บังคับต้องมีรูปภาพอย่างน้อย 1 รูป
            @elseif(count($igPreviewImages) >= 2)
              โพสต์เป็น Carousel เลื่อนดูหลายรูป (ระบบแปลงไฟล์เป็น JPEG อัตโนมัติตามข้อกำหนด Instagram)
            @else
              ใช้รูปปก 1:1 เป็นหลัก และแปลงไฟล์เป็น JPEG อัตโนมัติตามข้อกำหนด Instagram
            @endif
          </span>
        </div>
      </div>

      <div id="ig_mode_template_view" class="social-readonly-box" style="{{ $igInitialMode === 'template' ? '' : 'display:none;' }}">
        <pre id="ig_default_template_body" class="social-readonly-box__pre">{{ $igDefaultPreview }}</pre>
      </div>

      <div id="ig_mode_custom_view" style="{{ $igInitialMode === 'custom' ? '' : 'display:none;' }}">
        <textarea
          id="ig_post_message"
          name="ig_post_message"
          class="admin-input"
          rows="5"
          maxlength="{{ $igMaxLength }}"
          style="width: 100%; min-height: 130px; padding-top: 12px;"
          placeholder="พิมพ์แคปชันสำหรับโพสต์ Instagram (ใส่แฮชแท็กหรือตัวแปร {title}, {excerpt}, {article_url} ได้ สูงสุด 2,200 ตัวอักษร)"
        >{{ $igPostMessage }}</textarea>
        <p class="social-helper-note">รองรับสูงสุด 2,200 ตัวอักษรตามข้อกำหนด Instagram (หมายเหตุ: ลิงก์ในแคปชัน IG ไม่สามารถคลิกได้โดยตรง)</p>
      </div>
    </div>
  </div>

</div>

@push('scripts')
<script>
  (() => {
    // ---- 1. Article Form Tabs (Web Content vs Social) ----
    const tabButtons = Array.from(document.querySelectorAll('[data-article-tab-btn]'));
    const tabPanels = Array.from(document.querySelectorAll('[data-article-tab-panel]'));

    const activateTab = (tabName) => {
      if (!tabName) return;
      tabButtons.forEach((btn) => {
        const active = btn.dataset.articleTabBtn === tabName;
        btn.classList.toggle('is-active', active);
        btn.setAttribute('aria-selected', active ? 'true' : 'false');
      });
      tabPanels.forEach((panel) => {
        const active = panel.dataset.articleTabPanel === tabName;
        panel.hidden = !active;
      });
    };

    tabButtons.forEach((btn) => {
      btn.addEventListener('click', () => {
        activateTab(btn.dataset.articleTabBtn);
        if (btn.dataset.articleTabBtn === 'social') {
          syncUploadedCoverPreviews();
          if (lineMode === 'custom') renderBubbles();
        }
      });
    });

    const parentForm = tabPanels[0]?.closest('form');
    if (parentForm) {
      parentForm.addEventListener('invalid', (event) => {
        const panel = event.target?.closest?.('[data-article-tab-panel]');
        if (panel && panel.hidden) {
          activateTab(panel.dataset.articleTabPanel);
        }
      }, true);
    }

    // ---- 2. Sync FB / LINE / IG Badges on the Social Tab Header ----
    const fbToggle = document.querySelector('[data-social-toggle="fb"]');
    const lineToggle = document.querySelector('[data-social-toggle="line"]');
    const igToggle = document.querySelector('[data-social-toggle="ig"]');
    const fbBadge = document.querySelector('[data-social-tab-badge="fb"]');
    const lineBadge = document.querySelector('[data-social-tab-badge="line"]');
    const igBadge = document.querySelector('[data-social-tab-badge="ig"]');

    const syncSocialTabBadges = () => {
      if (fbBadge && fbToggle) fbBadge.style.display = fbToggle.checked ? 'inline-flex' : 'none';
      if (lineBadge && lineToggle) lineBadge.style.display = lineToggle.checked ? 'inline-flex' : 'none';
      if (igBadge && igToggle) igBadge.style.display = igToggle.checked ? 'inline-flex' : 'none';
    };

    if (fbToggle) fbToggle.addEventListener('change', syncSocialTabBadges);
    if (lineToggle) lineToggle.addEventListener('change', syncSocialTabBadges);
    if (igToggle) igToggle.addEventListener('change', syncSocialTabBadges);
    syncSocialTabBadges();

    // ---- 3. Platform Cards, Mode Switcher & LINE Multi-Bubble Composer ----
    const stackEl = document.querySelector('.social-cards-stack');
    const baseUrl = stackEl?.dataset.articleBaseUrl || '';
    const storageBaseUrl = stackEl?.dataset.storageBaseUrl || '/storage/';
    const initialCoverSquareUrl = stackEl?.dataset.coverSquareUrl || '';
    const initialCoverLandscapeUrl = stackEl?.dataset.coverLandscapeUrl || '';

    const titleInput = document.getElementById('title');
    const slugInput = document.getElementById('slug');
    const excerptInput = document.querySelector('textarea[name="excerpt"]');
    const sqPathInput = document.getElementById('sq_path');
    const landPathInput = document.getElementById('land_path');

    const fbCard = document.querySelector('[data-fb-card]');
    const fbPostTypeInput = document.getElementById('fb_post_type');
    const fbPostTypeBtns = Array.from(document.querySelectorAll('[data-fb-post-type-btn]'));
    const fbPostTypeHint = document.getElementById('fb_post_type_hint');
    const fbModeBtns = Array.from(document.querySelectorAll('[data-fb-mode-btn]'));
    const fbTemplateView = document.getElementById('fb_mode_template_view');
    const fbCustomView = document.getElementById('fb_mode_custom_view');
    const fbDefaultBody = document.getElementById('fb_default_template_body');
    const fbTextarea = document.getElementById('fb_post_message');
    const fbCounter = document.getElementById('fb_post_message_counter');
    const fbFillBtn = document.getElementById('fb_fill_from_template_btn');
    const fbEditLink = document.getElementById('fb_edit_template_link');
    const fbActivePill = document.getElementById('fb_active_mode_pill');
    const fbOutputHeading = document.getElementById('fb_output_heading');

    const lineCard = document.querySelector('[data-line-card]');
    const lineModeBtns = Array.from(document.querySelectorAll('[data-line-mode-btn]'));
    const lineTemplateView = document.getElementById('line_mode_template_view');
    const lineSameFbView = document.getElementById('line_mode_same_fb_view');
    const lineCustomView = document.getElementById('line_mode_custom_view');
    const lineDefaultBody = document.getElementById('line_default_template_body');
    const lineSyncedFbBody = document.getElementById('line_synced_fb_body');
    const lineSameFbNote = document.getElementById('line_same_fb_note');
    const lineHiddenMessage = document.getElementById('line_broadcast_message');
    const lineCounter = document.getElementById('line_broadcast_message_counter');
    const lineEditLink = document.getElementById('line_edit_template_link');
    const lineActivePill = document.getElementById('line_active_mode_pill');
    const lineOutputHeading = document.getElementById('line_output_heading');
    const lineDefaultMediaPreview = document.getElementById('line_default_media_preview');
    const lineDefaultMediaThumbWrap = document.getElementById('line_default_media_thumb_wrap');
    const lineDefaultMediaTitle = document.getElementById('line_default_media_title');
    const lineDefaultMediaSub = document.getElementById('line_default_media_sub');

    const igCard = document.querySelector('[data-ig-card]');
    const igModeBtns = Array.from(document.querySelectorAll('[data-ig-mode-btn]'));
    const igTemplateView = document.getElementById('ig_mode_template_view');
    const igCustomView = document.getElementById('ig_mode_custom_view');
    const igDefaultBody = document.getElementById('ig_default_template_body');
    const igTextarea = document.getElementById('ig_post_message');
    const igCounter = document.getElementById('ig_post_message_counter');
    const igFillBtn = document.getElementById('ig_fill_from_template_btn');
    const igEditLink = document.getElementById('ig_edit_template_link');
    const igActivePill = document.getElementById('ig_active_mode_pill');
    const igOutputHeading = document.getElementById('ig_output_heading');
    const igMaxLen = Number(igCard?.dataset.igMaxLen || 2200);
    let igMode = igCard?.dataset.igInitialMode || 'template';
    let igCustomDraft = igTextarea?.value || '';
    const fbMediaPreviewStrip = document.getElementById('fb_media_preview_strip');
    const fbMediaPreviewThumbs = document.getElementById('fb_media_preview_thumbs');
    const fbMediaPreviewTitle = document.getElementById('fb_media_preview_title');
    const fbMediaPreviewSub = document.getElementById('fb_media_preview_sub');

    const syncUploadedCoverPreviews = () => {
      const sqVal = (sqPathInput?.value || '').replace(/^\/+/, '').trim();
      const landVal = (landPathInput?.value || '').replace(/^\/+/, '').trim();

      // Update LINE default 1:1 image preview if admin just uploaded a new square cover
      if (sqVal && lineDefaultMediaPreview && lineDefaultMediaThumbWrap) {
        const sqUrl = `${storageBaseUrl}${sqVal}`;
        lineDefaultMediaPreview.classList.remove('social-media-preview--warn');
        lineDefaultMediaThumbWrap.innerHTML = `<img src="${sqUrl}" alt="รูปปก 1:1 สำหรับ LINE OA" class="social-media-preview__thumb" />`;
        if (lineDefaultMediaTitle) lineDefaultMediaTitle.textContent = 'บอลลูนที่ 1: รูปปก 1:1 (ส่งคู่กับข้อความด้านล่าง)';
        if (lineDefaultMediaSub) lineDefaultMediaSub.textContent = 'อัปเดตตามรูปปก 1:1 ที่เพิ่งอัปโหลดในแท็บ "เนื้อหาบทความ"';
      }

      // Update Facebook standard/lottery image preview if admin just uploaded a new cover
      if (fbMediaPreviewStrip && fbMediaPreviewThumbs) {
        const previewType = fbMediaPreviewStrip.dataset.fbPreviewType || 'standard';
        if (previewType === 'standard' && sqVal) {
          const sqUrl = `${storageBaseUrl}${sqVal}`;
          fbMediaPreviewStrip.classList.remove('social-media-preview--warn');
          fbMediaPreviewThumbs.innerHTML = `<img src="${sqUrl}" alt="รูปปก 1:1" class="social-media-preview__thumb" />`;
          if (fbMediaPreviewTitle) fbMediaPreviewTitle.textContent = 'รูปที่จะแสดงบน Facebook (Link Post · รูปปก 1:1)';
          if (fbMediaPreviewSub) fbMediaPreviewSub.textContent = 'อัปเดตตามรูปปก 1:1 ที่เพิ่งอัปโหลดในแท็บ "เนื้อหาบทความ"';
        } else if (previewType === 'lottery' && landVal) {
          const landUrl = `${storageBaseUrl}${landVal}`;
          fbMediaPreviewStrip.classList.remove('social-media-preview--warn');
          fbMediaPreviewThumbs.innerHTML = `<img src="${landUrl}" alt="รูปปก 16:9" class="social-media-preview__thumb social-media-preview__thumb--wide" />`;
          if (fbMediaPreviewTitle) fbMediaPreviewTitle.textContent = 'รูปที่จะแสดงบน Facebook (Link Post · รูปปก 16:9)';
          if (fbMediaPreviewSub) fbMediaPreviewSub.textContent = 'อัปเดตตามรูปปก 16:9 ที่เพิ่งอัปโหลดในแท็บ "เนื้อหาบทความ"';
        }
      }
    };

    const bubblesContainer = document.getElementById('line_bubbles_container');
    const addBubbleBtn = document.getElementById('line_add_bubble_btn');
    const resetDefaultBubblesBtn = document.getElementById('line_reset_default_bubbles_btn');
    const bubblesCountLabel = document.getElementById('line_bubbles_count_label');

    const recommendedLen = Number(lineCounter?.dataset.recommended || 200);
    const warningLen = Number(lineCounter?.dataset.warning || 300);
    const maxLen = Number(lineCounter?.dataset.max || 500);
    const maxBubbles = Number(lineCard?.dataset.lineMaxBubbles || 5);

    let fbMode = fbCard?.dataset.fbInitialMode || 'template';
    let fbPostType = fbPostTypeInput?.value || 'link';
    let lineMode = lineCard?.dataset.lineInitialMode || 'template';
    let fbCustomDraft = fbTextarea?.value || '';
    let bubbles = @json($initialLineBubblesForJs);

    if (!Array.isArray(bubbles) || bubbles.length === 0) {
      bubbles = [
        { type: 'image', source: 'cover_square' },
        { type: 'text', text: '' },
      ];
    }

    const countChars = (v) => Array.from(String(v || '')).length;
    const stripTags = (html) => String(html || '').replace(/<[^>]*>/g, '').trim();
    const truncateChars = (text, limit, suffix = '...') => {
      const clean = stripTags(text).replace(/\s+/g, ' ').trim();
      const chars = Array.from(clean);
      return chars.length <= limit ? clean : chars.slice(0, limit).join('').trimEnd() + suffix;
    };
    const renderTpl = (tpl, { title, excerpt, url }) => String(tpl || '')
      .replaceAll('{title}', title)
      .replaceAll('{excerpt}', excerpt)
      .replaceAll('{article_url}', url)
      .replace(/\n{3,}/g, '\n\n')
      .trim();

    const getCurrentArticleUrl = () => {
      const slug = (slugInput?.value || '').trim() || 'article-slug';
      return baseUrl ? `${baseUrl}${slug}` : `/articles/${slug}`;
    };

    const getEffectiveFbText = () => {
      if (fbMode === 'custom' && fbTextarea && fbTextarea.value.trim() !== '') {
        return fbTextarea.value.trim();
      }
      return (fbDefaultBody?.textContent || '').trim();
    };

    const resolveImageUrlForSource = (source, customPath) => {
      if (source === 'custom') {
        const clean = String(customPath || '').replace(/^\/+/, '').trim();
        return clean ? `${storageBaseUrl}${clean}` : '';
      }
      if (source === 'cover_landscape') {
        const uploaded = (landPathInput?.value || '').replace(/^\/+/, '').trim();
        return uploaded ? `${storageBaseUrl}${uploaded}` : initialCoverLandscapeUrl;
      }
      const uploadedSq = (sqPathInput?.value || '').replace(/^\/+/, '').trim();
      return uploadedSq ? `${storageBaseUrl}${uploadedSq}` : (initialCoverSquareUrl || initialCoverLandscapeUrl);
    };

    const styleLineCounter = (len, modeLabel = null) => {
      if (!lineCounter) return;
      if (modeLabel) {
        lineCounter.textContent = modeLabel;
        lineCounter.style.background = '#f0fdf4';
        lineCounter.style.color = '#065f46';
        lineCounter.style.borderColor = '#86efac';
        return;
      }
      lineCounter.textContent = `${len} / ${maxLen} ตัวอักษร`;
      if (len <= recommendedLen) {
        lineCounter.style.background = '#ecfdf5';
        lineCounter.style.color = '#047857';
        lineCounter.style.borderColor = '#a7f3d0';
      } else if (len <= warningLen) {
        lineCounter.style.background = '#fffbeb';
        lineCounter.style.color = '#b45309';
        lineCounter.style.borderColor = '#fcd34d';
      } else {
        lineCounter.style.background = '#fef2f2';
        lineCounter.style.color = '#b91c1c';
        lineCounter.style.borderColor = '#fca5a5';
      }
    };

    const countValidBubbles = () => bubbles.filter((b) => {
      if (b.type === 'image') {
        return b.source !== 'custom' || String(b.image_path || '').trim() !== '';
      }
      return String(b.text || '').trim() !== '';
    }).length;

    const uploadBubbleImage = async (file, index, statusEl) => {
      if (!file || !file.type.startsWith('image/')) return;
      if (file.size > 5 * 1024 * 1024) {
        alert('ไฟล์รูปภาพต้องไม่เกิน 5 MB');
        return;
      }
      window.articlePendingUploads = (window.articlePendingUploads || 0) + 1;
      if (statusEl) statusEl.textContent = 'กำลังอัปโหลดรูป...';
      try {
        const blob = await new Promise((resolve) => {
          const img = new Image();
          const url = URL.createObjectURL(file);
          img.onload = () => {
            URL.revokeObjectURL(url);
            const MAX = 1040;
            let w = img.width, h = img.height;
            if (w > MAX || h > MAX) {
              if (w > h) { h = Math.round(h * MAX / w); w = MAX; }
              else { w = Math.round(w * MAX / h); h = MAX; }
            }
            const c = document.createElement('canvas');
            c.width = w; c.height = h;
            c.getContext('2d').drawImage(img, 0, 0, w, h);
            c.toBlob((b) => resolve(b), 'image/jpeg', 0.85);
          };
          img.src = url;
        });

        const fd = new FormData();
        fd.append('img', blob, 'line_bubble.jpg');
        fd.append('_token', document.querySelector('meta[name="csrf-token"]')?.content
          || document.querySelector('input[name="_token"]')?.value || '');
        const resp = await fetch('/p/img', { method: 'POST', body: fd });
        const json = await resp.json();
        if (json.ok && json.path) {
          bubbles[index].source = 'custom';
          bubbles[index].image_path = json.path;
          renderBubbles();
        } else {
          if (statusEl) statusEl.textContent = json.error || 'อัปโหลดรูปไม่สำเร็จ';
        }
      } catch (err) {
        if (statusEl) statusEl.textContent = 'อัปโหลดรูปไม่สำเร็จ: ' + err.message;
      } finally {
        window.articlePendingUploads = Math.max(0, (window.articlePendingUploads || 1) - 1);
      }
    };

    const renderBubbles = () => {
      if (!bubblesContainer) return;
      const isCustomMode = lineMode === 'custom';
      bubblesContainer.innerHTML = '';

      bubbles.forEach((bubble, index) => {
        const type = bubble.type === 'image' ? 'image' : 'text';
        const card = document.createElement('div');
        card.className = 'line-bubble-item';
        card.dataset.lineBubbleIndex = String(index);

        // Hidden type input
        const typeHidden = document.createElement('input');
        typeHidden.type = 'hidden';
        typeHidden.name = `line_broadcast_bubbles[${index}][type]`;
        typeHidden.value = type;
        typeHidden.disabled = !isCustomMode;
        card.appendChild(typeHidden);

        // Toolbar (matching LINE OA Manager)
        const toolbar = document.createElement('div');
        toolbar.className = 'line-bubble-item__toolbar';

        const typesGroup = document.createElement('div');
        typesGroup.className = 'line-bubble-item__types';

        const textTypeBtn = document.createElement('button');
        textTypeBtn.type = 'button';
        textTypeBtn.className = `line-bubble-type-btn ${type === 'text' ? 'is-active' : ''}`;
        textTypeBtn.innerHTML = '<span style="font-family:Georgia,serif;font-size:15px;font-weight:800;">T</span><span>ข้อความ</span>';
        textTypeBtn.addEventListener('click', () => {
          bubbles[index] = { type: 'text', text: bubbles[index].text || '' };
          renderBubbles();
        });

        const imgTypeBtn = document.createElement('button');
        imgTypeBtn.type = 'button';
        imgTypeBtn.className = `line-bubble-type-btn ${type === 'image' ? 'is-active' : ''}`;
        imgTypeBtn.innerHTML = '<svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="m21 15-5-5L5 21"/></svg><span>รูปภาพ</span>';
        imgTypeBtn.addEventListener('click', () => {
          bubbles[index] = {
            type: 'image',
            source: bubbles[index].source || 'cover_square',
            image_path: bubbles[index].image_path || '',
          };
          renderBubbles();
        });

        const numLabel = document.createElement('span');
        numLabel.className = 'line-bubble-item__num';
        numLabel.textContent = `บอลลูนที่ ${index + 1}`;

        typesGroup.append(textTypeBtn, imgTypeBtn, numLabel);

        const ctrls = document.createElement('div');
        ctrls.className = 'line-bubble-item__controls';

        const upBtn = document.createElement('button');
        upBtn.type = 'button';
        upBtn.className = 'line-bubble-ctrl-btn';
        upBtn.title = 'เลื่อนขึ้น';
        upBtn.disabled = index === 0;
        upBtn.innerHTML = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="m18 15-6-6-6 6"/></svg>';
        upBtn.addEventListener('click', () => {
          if (index === 0) return;
          [bubbles[index - 1], bubbles[index]] = [bubbles[index], bubbles[index - 1]];
          renderBubbles();
        });

        const downBtn = document.createElement('button');
        downBtn.type = 'button';
        downBtn.className = 'line-bubble-ctrl-btn';
        downBtn.title = 'เลื่อนลง';
        downBtn.disabled = index === bubbles.length - 1;
        downBtn.innerHTML = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="m6 9 6 6 6-6"/></svg>';
        downBtn.addEventListener('click', () => {
          if (index >= bubbles.length - 1) return;
          [bubbles[index], bubbles[index + 1]] = [bubbles[index + 1], bubbles[index]];
          renderBubbles();
        });

        const removeBtn = document.createElement('button');
        removeBtn.type = 'button';
        removeBtn.className = 'line-bubble-ctrl-btn line-bubble-ctrl-btn--remove';
        removeBtn.title = 'ลบบอลลูน';
        removeBtn.disabled = bubbles.length <= 1;
        removeBtn.innerHTML = '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M18 6 6 18M6 6l12 12"/></svg>';
        removeBtn.addEventListener('click', () => {
          if (bubbles.length <= 1) return;
          bubbles.splice(index, 1);
          renderBubbles();
        });

        ctrls.append(upBtn, downBtn, removeBtn);
        toolbar.append(typesGroup, ctrls);
        card.appendChild(toolbar);

        // Body
        const body = document.createElement('div');
        body.className = 'line-bubble-item__body';

        if (type === 'text') {
          const ta = document.createElement('textarea');
          ta.className = 'line-bubble-textarea';
          ta.name = `line_broadcast_bubbles[${index}][text]`;
          ta.maxLength = maxLen;
          ta.placeholder = 'ใส่ข้อความ';
          ta.value = bubble.text || '';
          ta.disabled = !isCustomMode;

          const footer = document.createElement('div');
          footer.className = 'line-bubble-text-footer';

          const quickBtns = document.createElement('div');
          quickBtns.className = 'line-bubble-quick-btns';

          const counter = document.createElement('span');
          counter.className = 'line-bubble-counter';

          const syncCounter = () => {
            const len = countChars(ta.value);
            counter.textContent = `${len}/${maxLen}`;
            counter.classList.remove('is-ok', 'is-warn', 'is-over');
            if (len > 0 && len <= recommendedLen) counter.classList.add('is-ok');
            else if (len > recommendedLen && len <= warningLen) counter.classList.add('is-warn');
            else if (len > warningLen) counter.classList.add('is-over');
          };

          const insertSnippet = (snippet) => {
            const start = ta.selectionStart ?? ta.value.length;
            const end = ta.selectionEnd ?? ta.value.length;
            const nextVal = ta.value.slice(0, start) + snippet + ta.value.slice(end);
            const chars = Array.from(nextVal);
            ta.value = chars.length > maxLen ? chars.slice(0, maxLen).join('') : nextVal;
            bubbles[index].text = ta.value;
            syncCounter();
            refreshLineHeaderStats();
            ta.focus();
          };

          const addTitleBtn = document.createElement('button');
          addTitleBtn.type = 'button';
          addTitleBtn.className = 'line-bubble-quick-btn';
          addTitleBtn.textContent = '+ หัวข้อ';
          addTitleBtn.addEventListener('click', () => insertSnippet((titleInput?.value || '').trim() || '{title}'));

          const addUrlBtn = document.createElement('button');
          addUrlBtn.type = 'button';
          addUrlBtn.className = 'line-bubble-quick-btn';
          addUrlBtn.textContent = '+ ลิงก์บทความ';
          addUrlBtn.addEventListener('click', () => insertSnippet((ta.value.trim() ? '\n\nอ่านเพิ่มเติม: ' : 'อ่านเพิ่มเติม: ') + getCurrentArticleUrl()));

          const fillTplBtn = document.createElement('button');
          fillTplBtn.type = 'button';
          fillTplBtn.className = 'line-bubble-quick-btn';
          fillTplBtn.textContent = 'ดึงจาก Template กลาง';
          fillTplBtn.addEventListener('click', () => {
            ta.value = (lineDefaultBody?.textContent || '').trim();
            bubbles[index].text = ta.value;
            syncCounter();
            refreshLineHeaderStats();
            ta.focus();
          });

          quickBtns.append(addTitleBtn, addUrlBtn, fillTplBtn);
          footer.append(quickBtns, counter);

          ta.addEventListener('input', () => {
            bubbles[index].text = ta.value;
            syncCounter();
            refreshLineHeaderStats();
          });

          syncCounter();
          body.append(ta, footer);
        } else {
          const source = bubble.source || 'cover_square';
          const imgPath = bubble.image_path || '';
          const previewUrl = resolveImageUrlForSource(source, imgPath);

          const grid = document.createElement('div');
          grid.className = 'line-bubble-image-grid';

          const thumb = document.createElement('div');
          thumb.className = 'line-bubble-image-thumb';
          if (previewUrl) {
            const img = document.createElement('img');
            img.src = previewUrl;
            img.alt = 'ตัวอย่างรูปภาพ LINE';
            thumb.appendChild(img);
          } else {
            thumb.textContent = 'ยังไม่มีรูป';
          }

          const fields = document.createElement('div');
          fields.className = 'line-bubble-image-fields';

          const select = document.createElement('select');
          select.className = 'line-bubble-select';
          select.name = `line_broadcast_bubbles[${index}][source]`;
          select.disabled = !isCustomMode;
          [
            { value: 'cover_square', label: 'รูปปกจัตุรัส 1:1 ของบทความ (แนะนำสำหรับ LINE)' },
            { value: 'cover_landscape', label: 'รูปปกแนวนอน 16:9 ของบทความ' },
            { value: 'custom', label: 'อัปโหลดรูปภาพใหม่เฉพาะบอลลูนนี้' },
          ].forEach((opt) => {
            const o = document.createElement('option');
            o.value = opt.value;
            o.textContent = opt.label;
            o.selected = opt.value === source;
            select.appendChild(o);
          });

          const pathHidden = document.createElement('input');
          pathHidden.type = 'hidden';
          pathHidden.name = `line_broadcast_bubbles[${index}][image_path]`;
          pathHidden.value = imgPath;
          pathHidden.disabled = !isCustomMode;

          select.addEventListener('change', () => {
            bubbles[index].source = select.value;
            renderBubbles();
          });

          fields.append(select, pathHidden);

          if (source === 'custom') {
            const uploadRow = document.createElement('div');
            uploadRow.style.display = 'flex';
            uploadRow.style.alignItems = 'center';
            uploadRow.style.gap = '10px';
            uploadRow.style.flexWrap = 'wrap';

            const fileInput = document.createElement('input');
            fileInput.type = 'file';
            fileInput.accept = 'image/jpeg,image/png,image/webp';
            fileInput.style.display = 'none';

            const uploadBtn = document.createElement('button');
            uploadBtn.type = 'button';
            uploadBtn.className = 'line-bubble-quick-btn';
            uploadBtn.textContent = imgPath ? 'เปลี่ยนรูปภาพ' : 'เลือกรูปภาพจากเครื่อง';
            uploadBtn.addEventListener('click', () => fileInput.click());

            const statusSpan = document.createElement('span');
            statusSpan.style.fontSize = '12px';
            statusSpan.style.color = '#64748b';
            statusSpan.textContent = imgPath ? `ไฟล์: ${imgPath.split('/').pop()}` : 'รองรับ JPG / PNG (ไม่เกิน 5 MB)';

            fileInput.addEventListener('change', () => {
              if (fileInput.files?.[0]) {
                uploadBubbleImage(fileInput.files[0], index, statusSpan);
              }
            });

            uploadRow.append(fileInput, uploadBtn, statusSpan);
            fields.appendChild(uploadRow);
          } else {
            const note = document.createElement('span');
            note.style.fontSize = '12px';
            note.style.color = '#64748b';
            note.textContent = previewUrl
              ? 'ดึงรูปปกของบทความนี้มาส่งให้อัตโนมัติ'
              : 'ยังไม่ได้อัปโหลดรูปปกในแท็บ "เนื้อหาบทความ" (ระบบจะข้ามบอลลูนนี้หากยังไม่มีรูป)';
            fields.appendChild(note);
          }

          grid.append(thumb, fields);
          body.appendChild(grid);
        }

        card.appendChild(body);
        bubblesContainer.appendChild(card);
      });

      if (addBubbleBtn) addBubbleBtn.disabled = bubbles.length >= maxBubbles;
      if (bubblesCountLabel) bubblesCountLabel.textContent = `${bubbles.length} / ${maxBubbles} บอลลูน`;
      refreshLineHeaderStats();
    };

    const refreshLineHeaderStats = () => {
      if (lineMode !== 'custom') return;
      const validCount = countValidBubbles();
      styleLineCounter(0, `${bubbles.length} / ${maxBubbles} บอลลูน`);
      if (lineActivePill) {
        lineActivePill.textContent = validCount > 0
          ? `จะส่ง: จัดบอลลูนเอง (${validCount} บอลลูน)`
          : 'จะส่ง: Template กลาง (ยังไม่ได้ใส่ข้อมูลในบอลลูน)';
      }
    };

    const updateTemplatePreviews = () => {
      const title = (titleInput?.value || '').trim() || '{หัวข้อบทความ}';
      const url = getCurrentArticleUrl();
      const rawExcerpt = stripTags(excerptInput?.value || '');
      const shortExcerpt = truncateChars(rawExcerpt, 140);

      if (fbCard && fbDefaultBody && fbCard.dataset.fbLiveTemplate) {
        fbDefaultBody.textContent = renderTpl(fbCard.dataset.fbLiveTemplate, { title, excerpt: rawExcerpt, url });
      }
      if (lineCard && lineDefaultBody && lineCard.dataset.lineLiveTemplate) {
        lineDefaultBody.textContent = renderTpl(lineCard.dataset.lineLiveTemplate, { title, excerpt: shortExcerpt, url });
      }
      if (igCard && igDefaultBody && igCard.dataset.igLiveTemplate) {
        igDefaultBody.textContent = renderTpl(igCard.dataset.igLiveTemplate, { title, excerpt: rawExcerpt, url });
      }

      refreshFbUi();
      refreshLineUi();
      refreshIgUi();
    };

    const refreshIgUi = () => {
      igModeBtns.forEach((btn) => {
        const active = btn.dataset.igModeBtn === igMode;
        btn.classList.toggle('is-active', active);
        btn.setAttribute('aria-checked', active ? 'true' : 'false');
      });
      if (igTemplateView) igTemplateView.style.display = igMode === 'template' ? '' : 'none';
      if (igCustomView) igCustomView.style.display = igMode === 'custom' ? '' : 'none';
      if (igFillBtn) igFillBtn.style.display = igMode === 'custom' ? '' : 'none';
      if (igEditLink) igEditLink.style.display = igMode === 'template' ? '' : 'none';

      const customLen = countChars((igTextarea?.value || '').trim());
      if (igActivePill) {
        if (igMode === 'custom' && customLen > 0) igActivePill.textContent = 'จะส่ง: แคปชันที่เขียนเอง';
        else if (igMode === 'custom') igActivePill.textContent = 'จะส่ง: Template กลาง (ยังไม่ได้พิมพ์)';
        else igActivePill.textContent = 'จะส่ง: Template กลาง';
      }
      if (igOutputHeading) {
        igOutputHeading.textContent = igMode === 'custom'
          ? 'แคปชันที่จะส่งจริง (เขียนเอง)'
          : 'แคปชันที่จะส่งจริง (จาก Template กลาง)';
      }
      if (igCounter) {
        if (igMode === 'template') {
          const len = countChars((igDefaultBody?.textContent || '').trim());
          igCounter.textContent = `${len.toLocaleString()} / ${igMaxLen.toLocaleString()} ตัวอักษร`;
        } else {
          igCounter.textContent = `${customLen.toLocaleString()} / ${igMaxLen.toLocaleString()} ตัวอักษร`;
        }
      }
    };

    const refreshFbUi = () => {
      fbModeBtns.forEach((btn) => {
        const active = btn.dataset.fbModeBtn === fbMode;
        btn.classList.toggle('is-active', active);
        btn.setAttribute('aria-checked', active ? 'true' : 'false');
      });
      if (fbTemplateView) fbTemplateView.style.display = fbMode === 'template' ? '' : 'none';
      if (fbCustomView) fbCustomView.style.display = fbMode === 'custom' ? '' : 'none';
      if (fbFillBtn) fbFillBtn.style.display = fbMode === 'custom' ? '' : 'none';
      if (fbEditLink) fbEditLink.style.display = fbMode === 'template' ? '' : 'none';

      fbPostTypeBtns.forEach((btn) => {
        const active = btn.dataset.fbPostTypeBtn === fbPostType;
        btn.classList.toggle('is-active', active);
        btn.setAttribute('aria-checked', active ? 'true' : 'false');
      });
      if (fbPostTypeInput) fbPostTypeInput.value = fbPostType;
      if (fbPostTypeHint) {
        fbPostTypeHint.textContent = fbPostType === 'photo'
          ? 'โพสต์เป็นรูปภาพเต็มใบ 1:1 (ไม่โดนครอปหัว-ท้าย ไม่มีกรอบลิงก์เว็บด้านล่าง)'
          : 'แชร์เป็นลิงก์บทความ (แสดงกรอบ SUPERNUMBER.CO.TH กดที่รูปแล้วเข้าเว็บได้ทันที)';
      }

      const previewType = fbMediaPreviewStrip?.dataset.fbPreviewType || 'standard';
      if (fbMediaPreviewTitle && previewType !== 'multi_card') {
        if (fbPostType === 'photo') {
          fbMediaPreviewTitle.textContent = 'รูปที่จะแสดงบน Facebook (Photo Post · รูปเต็มใบ 1:1 ไม่โดนครอป)';
        } else {
          fbMediaPreviewTitle.textContent = previewType === 'lottery'
            ? 'รูปที่จะแสดงบน Facebook (Link Post · รูปปก 16:9)'
            : 'รูปที่จะแสดงบน Facebook (Link Post · รูปปก 1:1)';
        }
      }

      const typeLabel = fbPostType === 'photo' ? 'Photo Post' : 'Link Post';
      const customLen = countChars((fbTextarea?.value || '').trim());
      if (fbActivePill) {
        if (fbMode === 'custom' && customLen > 0) fbActivePill.textContent = `จะส่ง: ${typeLabel} · ข้อความที่เขียนเอง`;
        else if (fbMode === 'custom') fbActivePill.textContent = `จะส่ง: ${typeLabel} · Template กลาง (ยังไม่ได้พิมพ์)`;
        else fbActivePill.textContent = `จะส่ง: ${typeLabel} · Template กลาง`;
      }
      if (fbOutputHeading) {
        fbOutputHeading.textContent = fbMode === 'custom'
          ? 'ข้อความที่จะส่งจริง (เขียนเอง)'
          : 'ข้อความที่จะส่งจริง (จาก Template กลาง)';
      }

      if (fbCounter) {
        if (fbMode === 'template') {
          const len = countChars((fbDefaultBody?.textContent || '').trim());
          fbCounter.textContent = `${len.toLocaleString()} ตัวอักษร`;
        } else {
          fbCounter.textContent = `${customLen.toLocaleString()} / 5,000 ตัวอักษร`;
        }
      }
    };

    const refreshLineUi = () => {
      lineModeBtns.forEach((btn) => {
        const active = btn.dataset.lineModeBtn === lineMode;
        btn.classList.toggle('is-active', active);
        btn.setAttribute('aria-checked', active ? 'true' : 'false');
      });
      if (lineTemplateView) lineTemplateView.style.display = lineMode === 'template' ? '' : 'none';
      if (lineSameFbView) lineSameFbView.style.display = lineMode === 'same_as_fb' ? '' : 'none';
      if (lineCustomView) lineCustomView.style.display = lineMode === 'custom' ? '' : 'none';
      if (lineDefaultMediaPreview) lineDefaultMediaPreview.style.display = lineMode === 'custom' ? 'none' : '';
      if (lineEditLink) lineEditLink.style.display = lineMode === 'template' ? '' : 'none';

      // Enable/disable bubble inputs based on active mode
      if (bubblesContainer) {
        bubblesContainer.querySelectorAll('input, textarea, select').forEach((el) => {
          el.disabled = lineMode !== 'custom';
        });
      }

      if (lineMode === 'template') {
        if (lineHiddenMessage) lineHiddenMessage.value = '';
        styleLineCounter(0, `${countChars((lineDefaultBody?.textContent || '').trim())} ตัวอักษร (Template กลาง)`);
        if (lineActivePill) lineActivePill.textContent = 'จะส่ง: Template กลาง';
        if (lineOutputHeading) lineOutputHeading.textContent = 'ข้อความที่จะส่งจริง (รูปปก 1:1 + ข้อความจาก Template กลาง)';
      } else if (lineMode === 'same_as_fb') {
        const fbText = getEffectiveFbText();
        const chars = Array.from(fbText);
        const clamped = chars.length > maxLen ? chars.slice(0, maxLen).join('') : fbText;
        if (lineSyncedFbBody) lineSyncedFbBody.textContent = clamped;
        if (lineHiddenMessage) lineHiddenMessage.value = clamped;
        styleLineCounter(countChars(clamped));
        if (lineActivePill) lineActivePill.textContent = 'จะส่ง: เหมือน Facebook';
        if (lineOutputHeading) lineOutputHeading.textContent = 'ข้อความที่จะส่งจริง (รูปปก 1:1 + ข้อความซิงก์จาก Facebook)';
        if (lineSameFbNote) {
          if (chars.length > maxLen) {
            lineSameFbNote.style.color = '#b91c1c';
            lineSameFbNote.textContent = `ข้อความ Facebook ยาว ${chars.length} ตัวอักษร ระบบตัดให้เหลือ ${maxLen} ตัวอักษร (แนะนำเลือก "จัดบอลลูนเอง" เพื่อแบ่งส่งหลายบอลลูน)`;
          } else if (chars.length > warningLen) {
            lineSameFbNote.style.color = '#b45309';
            lineSameFbNote.textContent = `ข้อความนี้ยาวเกิน ${warningLen} ตัวอักษร แนะนำแบ่งส่ง 2 บอลลูนในโหมด "จัดบอลลูนเอง"`;
          } else {
            lineSameFbNote.style.color = '#64748b';
            lineSameFbNote.textContent = 'ข้อความซิงก์ตาม Facebook Page ด้านบนอัตโนมัติ (ส่งคู่กับรูปปก 1:1)';
          }
        }
      } else {
        if (lineHiddenMessage) lineHiddenMessage.value = '';
        if (lineOutputHeading) lineOutputHeading.textContent = `บอลลูนที่จะส่งจริง (เรียงจากบนลงล่าง สูงสุด ${maxBubbles} บอลลูน)`;
        renderBubbles();
      }
    };

    // Facebook Post Type Switch (Link vs Photo)
    fbPostTypeBtns.forEach((btn) => {
      btn.addEventListener('click', () => {
        const nextType = btn.dataset.fbPostTypeBtn;
        if (!nextType || nextType === fbPostType) return;
        fbPostType = nextType;
        refreshFbUi();
      });
    });

    // Facebook Mode Switch
    fbModeBtns.forEach((btn) => {
      btn.addEventListener('click', () => {
        const nextMode = btn.dataset.fbModeBtn;
        if (nextMode === fbMode) return;
        if (fbMode === 'custom' && fbTextarea) {
          fbCustomDraft = fbTextarea.value;
          fbTextarea.value = '';
        }
        fbMode = nextMode;
        if (fbMode === 'custom' && fbTextarea && fbTextarea.value.trim() === '' && fbCustomDraft.trim() !== '') {
          fbTextarea.value = fbCustomDraft;
        }
        refreshFbUi();
        refreshLineUi();
        if (fbMode === 'custom' && fbTextarea) fbTextarea.focus();
      });
    });

    // LINE Mode Switch
    lineModeBtns.forEach((btn) => {
      btn.addEventListener('click', () => {
        const nextMode = btn.dataset.lineModeBtn;
        if (nextMode === lineMode) return;
        lineMode = nextMode;
        refreshLineUi();
      });
    });

    if (addBubbleBtn) {
      addBubbleBtn.addEventListener('click', () => {
        if (bubbles.length >= maxBubbles) return;
        bubbles.push({ type: 'text', text: '' });
        renderBubbles();
      });
    }

    if (resetDefaultBubblesBtn) {
      resetDefaultBubblesBtn.addEventListener('click', () => {
        bubbles = [
          { type: 'image', source: 'cover_square' },
          { type: 'text', text: (lineDefaultBody?.textContent || '').trim() },
        ];
        renderBubbles();
      });
    }

    if (fbFillBtn && fbTextarea && fbDefaultBody) {
      fbFillBtn.addEventListener('click', () => {
        fbTextarea.value = (fbDefaultBody.textContent || '').trim();
        fbCustomDraft = fbTextarea.value;
        refreshFbUi();
        refreshLineUi();
        fbTextarea.focus();
      });
    }

    if (fbTextarea) {
      fbTextarea.addEventListener('input', () => {
        fbCustomDraft = fbTextarea.value;
        refreshFbUi();
        if (lineMode === 'same_as_fb') refreshLineUi();
      });
    }

    igModeBtns.forEach((btn) => {
      btn.addEventListener('click', () => {
        const nextMode = btn.dataset.igModeBtn;
        if (nextMode === igMode) return;
        if (igMode === 'custom' && igTextarea) {
          igCustomDraft = igTextarea.value;
          igTextarea.value = '';
        }
        igMode = nextMode;
        if (igMode === 'custom' && igTextarea && igTextarea.value.trim() === '' && igCustomDraft.trim() !== '') {
          igTextarea.value = igCustomDraft;
        }
        refreshIgUi();
        if (igMode === 'custom' && igTextarea) igTextarea.focus();
      });
    });

    if (igFillBtn && igTextarea && igDefaultBody) {
      igFillBtn.addEventListener('click', () => {
        igTextarea.value = (igDefaultBody.textContent || '').trim();
        igCustomDraft = igTextarea.value;
        refreshIgUi();
        igTextarea.focus();
      });
    }

    if (igTextarea) {
      igTextarea.addEventListener('input', () => {
        igCustomDraft = igTextarea.value;
        refreshIgUi();
      });
    }

    [titleInput, slugInput, excerptInput].forEach((el) => {
      if (el) el.addEventListener('input', updateTemplatePreviews);
    });

    renderBubbles();
    updateTemplatePreviews();
  })();
</script>
@endpush
