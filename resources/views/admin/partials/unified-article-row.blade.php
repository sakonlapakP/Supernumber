@php
  /** @var array $row */
  /** @var \App\Models\ArticlePlan|null $plan */
  /** @var \App\Models\Article|null $article */
  $plan = $row['plan'] ?? null;
  $article = $row['article'] ?? null;
  $hasArticle = $article !== null;
  $isUndated = ($row['month_num'] ?? 0) === 0;
  $rowType = (string) ($row['type'] ?? 'Evergreen');
  $typeClass = strtolower(str_replace(' ', '-', $rowType));

  $isLotteryArticle = $hasArticle ? \App\Models\LotteryResult::isLotterySlug($article->slug) : ($plan && ($plan->is_lottery || $plan->type === 'หวย'));
  $lotteryIsComplete = true;
  if ($hasArticle && $isLotteryArticle) {
      $slugKey = strtolower(trim((string) $article->slug));
      $lotteryResult = isset($lotteryResultsBySlug)
          ? ($lotteryResultsBySlug[$slugKey] ?? null)
          : \App\Models\LotteryResult::findForSlug($slugKey, false);
      $lotteryIsComplete = $lotteryResult ? (bool) $lotteryResult->is_complete : false;
  }

  $articleState = null;
  $publishStatusLabel = '';
  $publishStatusClass = 'admin-status-pill--hold';
  $publishStatusStyle = '';
  if ($hasArticle) {
      $hasFuturePublishDate = $article->published_at && $article->published_at->gt(now('Asia/Bangkok'));
      if ($article->is_published && !$hasFuturePublishDate) {
          $articleState = 'published';
          $publishStatusLabel = 'Published';
          $publishStatusClass = 'admin-status-pill--active';
      } elseif ($hasFuturePublishDate && ($article->is_published || $article->is_auto_post)) {
          $articleState = 'scheduled';
          $publishStatusLabel = 'รอเผยแพร่';
          $publishStatusClass = 'admin-status-pill--hold';
          $publishStatusStyle = 'background: #eef6ff; color: #2563eb; border-color: #bfdbfe;';
      } else {
          $articleState = 'draft';
          $publishStatusLabel = 'Draft';
      }
  }

  $isOverdue = !$hasArticle && $plan && \Carbon\Carbon::parse($plan->publish_date)->isPast();
  $planDisplayStatus = $hasArticle ? 'done' : ($isOverdue ? 'overdue' : 'todo');

  $planStatusLabels = [
      'todo' => 'วางแผน',
      'overdue' => 'เลยกำหนด',
  ];

  $filterStatus = $hasArticle ? $articleState : $planDisplayStatus;

  $rowHighlightClass = '';
  if ($hasArticle && $articleState === 'published') {
      $rowHighlightClass = 'unified-row--published';
  } elseif ($hasArticle) {
      $rowHighlightClass = 'unified-row--has-article';
  } elseif ($rowType === 'หวย') {
      $rowHighlightClass = 'plan-row--lottery';
  } elseif ($isOverdue) {
      $rowHighlightClass = 'unified-row--overdue';
  }

  $searchHaystack = mb_strtolower(trim(implode(' ', array_filter([
      $article?->title,
      $article?->slug,
      $plan?->topic,
      $rowType,
  ]))));

  $planTopicLabel = ($hasArticle && $plan && trim((string) $plan->topic) !== '' && trim((string) $plan->topic) !== trim((string) $article->title))
      ? trim((string) $plan->topic)
      : null;

  $thumbUrl = null;
  $previewTitle = $article?->title ?? ($plan?->topic ?? '');
  if ($hasArticle) {
      $thumbPath = $article->cover_image_landscape_path ?: ($article->cover_image_path ?: $article->cover_image_square_path);
      $thumbUrl = $thumbPath ? \Illuminate\Support\Facades\Storage::disk('public')->url($thumbPath) : null;
  } elseif ($plan && ($plan->is_lottery || $plan->type === 'หวย')) {
      $expectedSlug = \App\Models\LotteryResult::slugForDate($plan->publish_date);
      $pregenPath = "articles/{$plan->publish_date->year}/{$expectedSlug}/{$expectedSlug}_landscape.svg";
      if (\Illuminate\Support\Facades\Storage::disk('public')->exists($pregenPath)) {
          $thumbUrl = \Illuminate\Support\Facades\Storage::disk('public')->url($pregenPath);
          $previewTitle = "สลากกินแบ่งรัฐบาล งวด {$plan->publish_date->format('d/m/')}" . ($plan->publish_date->year + 543);
      }
  }

  $dotColor = '#94a3b8';
  if ($hasArticle) {
      $dotColor = $articleState === 'published' ? '#10b981' : ($articleState === 'scheduled' ? '#2563eb' : '#d97706');
  } elseif ($isOverdue) {
      $dotColor = '#dc2626';
  } elseif ($rowType === 'หวย') {
      $dotColor = '#eab308';
  }
@endphp

<tr class="plan-item-row unified-row {{ $hasArticle ? 'article-row' : 'unified-row--plan-only' }} {{ !$thumbUrl && !$hasArticle ? 'unified-row--no-cover' : '' }} {{ $rowHighlightClass }}"
    data-month="{{ $row['month_name'] }}"
    data-undated="{{ $isUndated ? '1' : '0' }}"
    data-has-article="{{ $hasArticle ? '1' : '0' }}"
    data-status="{{ $filterStatus }}"
    data-plan-status="{{ $planDisplayStatus }}"
    data-type="{{ $rowType }}"
    data-search="{{ $searchHaystack }}">
  <td class="unified-col-date" data-label="วันที่ / สถานะ">
    <div class="unified-date-cell">
      <span class="unified-date-line">
        <span class="unified-status-dot" style="background: {{ $dotColor }};" aria-hidden="true"></span>
        @if($isUndated)
          <span class="unified-date-text unified-date-text--muted">ยังไม่กำหนด</span>
        @else
          <span class="unified-date-text">{{ $row['date_day'] }} | {{ $row['time'] }}</span>
        @endif
      </span>
      @if($planTopicLabel)
        <span class="unified-date-topic">{{ $planTopicLabel }}</span>
      @endif
      @if($hasArticle || $isOverdue)
        <span class="unified-date-status">
          @if($hasArticle)
            <span class="admin-status-pill {{ $publishStatusClass }}" @if($publishStatusStyle) style="{{ $publishStatusStyle }}" @endif>{{ $publishStatusLabel }}</span>
            @if($isLotteryArticle && !$lotteryIsComplete)
              <span class="admin-status-pill admin-status-pill--hold" style="font-size: 10px; background: #fff7ed; color: #c2410c; border-color: #fdba74;">รอผลครบ 100%</span>
            @endif
          @elseif($isOverdue)
            <span class="plan-status-cell plan-status-cell--overdue">เลยกำหนด</span>
          @endif
        </span>
      @endif
      <span class="unified-date-badges">
        <span class="type-pill type-pill--{{ $typeClass }}">{{ $rowType }}</span>
        @if($hasArticle)
          <span class="unified-link-tag" style="{{ $article->isMultiCard() ? 'background: #1d1816; color: #f4d38b; border-color: #d8a34a;' : 'background: #f8fafc; color: #475569; border-color: #cbd5e1;' }}">{{ $article->layoutBadgeLabel() }}</span>
        @endif
        @if($hasArticle && $plan)
          <span class="unified-link-tag">ผูกแผนแล้ว</span>
        @elseif($hasArticle && !$plan)
          <span class="unified-link-tag unified-link-tag--standalone">บทความเดี่ยว</span>
        @endif
      </span>
    </div>
  </td>

  <td class="unified-col-cover" data-label="รูปหน้าปก">
    @if($hasArticle || $thumbUrl)
      <div
        class="article-cover-thumb{{ $thumbUrl ? ' article-cover-thumb--interactive' : '' }}"
        @if($thumbUrl)
          data-preview-src="{{ $thumbUrl }}"
          data-preview-title="{{ $previewTitle }}"
          tabindex="0"
          aria-label="ดูตัวอย่างรูปปก: {{ $previewTitle }}"
        @endif
      >
        @if($thumbUrl)
          <img src="{{ $thumbUrl }}" alt="{{ $previewTitle }}">
        @else
          <span class="article-cover-thumb__empty" title="ยังไม่มีรูปหน้าปก">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor" style="width:20px;height:20px;color:#94a3b8;"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 15.75l5.159-5.159a2.25 2.25 0 013.182 0l5.159 5.159m-1.5-1.5l1.409-1.409a2.25 2.25 0 013.182 0l2.909 2.909m-18 3.75h16.5a1.5 1.5 0 001.5-1.5V6a1.5 1.5 0 00-1.5-1.5H3.75A1.5 1.5 0 002.25 6v12a1.5 1.5 0 001.5 1.5zm10.5-11.25h.008v.008h-.008V8.25zm.375 0a.375.375 0 11-.75 0 .375.375 0 01.75 0z" /></svg>
          </span>
        @endif
      </div>
    @else
      <div class="unified-cover-placeholder" aria-hidden="true">
        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" style="width:20px;height:20px;color:#cbd5e1;"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 15.75l5.159-5.159a2.25 2.25 0 013.182 0l5.159 5.159m-1.5-1.5l1.409-1.409a2.25 2.25 0 013.182 0l2.909 2.909m-18 3.75h16.5a1.5 1.5 0 001.5-1.5V6a1.5 1.5 0 00-1.5-1.5H3.75A1.5 1.5 0 002.25 6v12a1.5 1.5 0 001.5 1.5zm10.5-11.25h.008v.008h-.008V8.25zm.375 0a.375.375 0 11-.75 0 .375.375 0 01.75 0z" /></svg>
      </div>
    @endif
  </td>

  <td class="unified-col-topic" data-label="หัวข้อ">
    <div class="unified-topic-head">
      <span class="type-pill type-pill--{{ $typeClass }}">{{ $rowType }}</span>
      @if($hasArticle)
        <span class="unified-link-tag" style="{{ $article->isMultiCard() ? 'background: #1d1816; color: #f4d38b; border-color: #d8a34a;' : 'background: #f8fafc; color: #475569; border-color: #cbd5e1;' }}">{{ $article->layoutBadgeLabel() }}</span>
      @endif
      @if($hasArticle && $plan)
        <span class="unified-link-tag">ผูกแผนแล้ว</span>
      @elseif($hasArticle && !$plan)
        <span class="unified-link-tag unified-link-tag--standalone">บทความเดี่ยว</span>
      @endif
    </div>

    @if($hasArticle)
      <div class="unified-article-title">{{ $article->title }}</div>
      <div class="admin-muted unified-article-slug">{{ $article->slug }}</div>
    @else
      <div class="unified-plan-topic">{{ $plan->topic }}</div>
    @endif
  </td>

  <td class="unified-col-actions admin-action-cell" data-label="จัดการ">
    @if($hasArticle)
      @include('admin.partials.article-actions', [
          'article' => $article,
          'isLotteryArticle' => $isLotteryArticle,
          'lotteryIsComplete' => $lotteryIsComplete,
          'linkedPlan' => $plan,
      ])
    @else
      <details class="row-action-dropdown">
        <summary class="row-action-trigger" aria-label="จัดการแผนงาน">
          <span>จัดการ</span>
          <svg class="row-action-chevron" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5" /></svg>
        </summary>

        <div class="row-action-menu">
          <a href="{{ route('admin.articles.create') }}" class="row-action-item">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" /></svg>
            <span>เขียนบทความ</span>
          </a>

          @if($plan)
            <button type="button" class="row-action-item" onclick="this.closest('details').removeAttribute('open'); openEditPlanModal({{ $plan->toJson() }})">
              <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zm0 0L19.5 7.125" /></svg>
              <span>แก้ไขแผนงาน</span>
            </button>

            <div class="row-action-divider"></div>

            <form action="{{ route('admin.article-plans.destroy', $plan) }}" method="POST" style="margin:0;" onsubmit="return confirm('ยืนยันการลบแผนงานนี้?')">
              @csrf
              @method('DELETE')
              <button type="submit" class="row-action-item row-action-item--danger" title="ลบแผนงาน">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5a3.375 3.375 0 00-3.375 3.375V6.75m7.5 0H9" /></svg>
                <span>ลบแผนงาน</span>
              </button>
            </form>
          @endif
        </div>
      </details>
    @endif
  </td>
</tr>
