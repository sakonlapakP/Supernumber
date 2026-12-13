@extends('layouts.admin')

@section('content')
    @php
       $isManager = session('admin_user_role') === \App\Models\User::ROLE_MANAGER;

       $thaiMonths = [
           1 => 'มกราคม', 2 => 'กุมภาพันธ์', 3 => 'มีนาคม', 4 => 'เมษายน',
           5 => 'พฤษภาคม', 6 => 'มิถุนายน', 7 => 'กรกฎาคม', 8 => 'สิงหาคม',
           9 => 'กันยายน', 10 => 'ตุลาคม', 11 => 'พฤศจิกายน', 12 => 'ธันวาคม'
       ];

       $selectedMonth = request('month_plan');
       
       $checkItemDone = function($item) use ($existingArticlesInfo) {
           if (\Carbon\Carbon::parse($item->publish_date)->isPast()) {
               return true;
           }
           foreach ($existingArticlesInfo as $article) {
               if ($article['date'] === $item->publish_date->format('Y-m-d')) {
                   return true;
               }
               if ($item->is_lottery) {
                   $expectedSlug = \App\Models\LotteryResult::slugForDate($item->publish_date);
                   if (strtolower((string)$article['slug']) === $expectedSlug) {
                       return true;
                   }
               }
           }
           return false;
       };

       $groupedPlans = $articlePlans->groupBy(function($plan) use ($thaiMonths) {
           return $thaiMonths[\Carbon\Carbon::parse($plan->publish_date)->month];
       });

       $summaryPlans = $selectedMonth
           ? ($groupedPlans->get($selectedMonth, collect()))
           : $articlePlans;

       $totalPlanned = $summaryPlans->count();
       $totalDone = 0;
       foreach($summaryPlans as $item) {
           if ($item->type === 'หวย' || ($item->status ?? null) === 'done' || $checkItemDone($item)) {
               $totalDone++;
           }
       }

       $thaiYear = $planYear + 543 - 2500; // e.g. 2026 → 69
       $currentThaiYear = now()->year + 543 - 2500;
       $currentMonthName = $thaiMonths[now()->month];

       // Year dropdown options: ปี 69–80
       $planYearOptions = [];
       for ($y = 2026; $y <= 2037; $y++) {
           $planYearOptions[$y] = 'ปี ' . ($y + 543 - 2500);
       }

       $thaiYear     = $planYear + 543 - 2500; // e.g. 2026 → 69
       $prevYear     = $planYear > 2026 ? $planYear - 1 : null;
       $nextYear     = $planYear < 2037 ? $planYear + 1 : null;
       $prevThaiYear = $prevYear ? $prevYear + 543 - 2500 : null;
       $nextThaiYear = $nextYear ? $nextYear + 543 - 2500 : null;

       $isManager = session('admin_user_role') === \App\Models\User::ROLE_MANAGER;
    @endphp
    <div class="admin-page-head">
      <div class="articles-period-wrap">
        <div class="articles-period-bar" style="display:flex; align-items:center; gap:12px; flex-wrap:wrap;">
          <h1 style="margin:0;">บทความ</h1>
          <span class="admin-muted articles-period-range" style="font-size:14px; font-weight:700;">(1 ม.ค. - 31 ธ.ค. {{ $planYear + 543 }})</span>
          <select id="unified-year-filter" class="admin-input" style="width: 95px; font-size: 13px; font-weight: 700; color: #7c3aed; cursor: pointer; padding: 6px 10px; border-color: #ddd6fe;">
            @foreach($planYearOptions as $yr => $label)
              <option value="{{ $yr }}" {{ $planYear === $yr ? 'selected' : '' }}>{{ $label }}</option>
            @endforeach
          </select>
          <select id="unified-month-filter" class="admin-input" style="width: 130px; font-size: 13px; font-weight: 600; cursor: pointer; padding: 6px 10px;">
            <option value="">ทุกเดือน</option>
            @foreach($thaiMonths as $monthName)
              <option value="{{ $monthName }}" {{ request('month_plan') === $monthName ? 'selected' : '' }}>{{ $monthName }}</option>
            @endforeach
          </select>
          <a href="{{ route('admin.articles', ['plan_year' => now()->year, 'month_plan' => $currentMonthName]) }}"
             class="articles-today-btn"
             style="white-space: nowrap; padding: 7px 12px; border-radius: 10px; font-size: 13px; font-weight: 700; text-decoration: none; border: 1px solid #e2e8f0; transition: all 0.15s;
                    background: {{ ($planYear === now()->year && request('month_plan') === $currentMonthName) ? '#7c3aed' : '#f1f5f9' }};
                    color: {{ ($planYear === now()->year && request('month_plan') === $currentMonthName) ? '#fff' : '#475569' }};">
            เดือนนี้
          </a>
        </div>
      </div>
      <div class="admin-page-actions article-admin-actions">
        @if(in_array(session('admin_user_role'), [\App\Models\User::ROLE_ADMIN, \App\Models\User::ROLE_MANAGER]))
          <button type="button" class="admin-button admin-button--ai-top" onclick="openAiPromptModal()" title="AI Prompt">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" style="width: 20px; height: 20px;">
              <path stroke-linecap="round" stroke-linejoin="round" d="M9.813 15.904L9 18.75l-.813-2.846a4.5 4.5 0 00-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 003.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 003.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 00-3.09 3.09zM18.259 8.715L18 9.75l-.259-1.035a3.375 3.375 0 00-2.455-2.456L14.25 6l1.036-.259a3.375 3.375 0 002.456-2.455l.259-1.036.259 1.036a3.375 3.375 0 002.455 2.456l1.036.259-1.036.259a3.375 3.375 0 00-2.456 2.456zM16.894 20.567L16.5 21.75l-.394-1.183a2.25 2.25 0 00-1.423-1.423L13.5 18.75l1.183-.394a2.25 2.25 0 001.423-1.423l.394-1.183.394 1.183a2.25 2.25 0 001.423 1.423l1.183.394-1.183.394a2.25 2.25 0 00-1.423 1.423z" />
            </svg>
            <span>Generate prompt AI</span>
          </button>
          <button type="button" class="admin-button admin-button--import-top" onclick="openImportModal()" title="นำเข้า JSON">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" style="width: 20px; height: 20px;">
              <path stroke-linecap="round" stroke-linejoin="round" d="M17.25 6.75L22.5 12l-5.25 5.25m-10.5 0L1.5 12l5.25-5.25m7.5-3l-4.5 16.5" />
            </svg>
            <span>นำเข้า</span>
          </button>
        @endif
        <a href="{{ route('admin.articles.create') }}" class="admin-button article-admin-actions__create">เพิ่มบทความ</a>
      </div>
    </div>

    @if (session('status_message'))
      <div class="admin-alert admin-alert--success">
        {{ session('status_message') }}
      </div>
    @endif

    @if ($errors->any())
      <div class="admin-alert" style="background: #fff4f4; border-color: #ffcccc; color: #cc0000;">
        {{ $errors->first() }}
      </div>
    @endif

    @if(!config('services.line.group_id') && !config('services.line.groups.lottery'))
      <div style="background: #fff4f4; border: 1px solid #ffcccc; color: #cc0000; padding: 15px; border-radius: 8px; margin-bottom: 20px; font-weight: bold; display: flex; align-items: center; gap: 10px;">
        <span>⚠️ ยังไม่ได้ตั้งค่า LINE Group ID! ปุ่มส่ง LINE จะใช้งานไม่ได้จนกว่าจะตั้งค่าในเมนู <a href="{{ route('admin.line-settings') }}" style="color: #1877F2; text-decoration: underline;">ตั้งค่า LINE</a></span>
      </div>
    @endif

<style>
  /* Desktop styles for bottom actions */
  .article-bottom-actions {
    display: none;
  }

  .article-cover-thumb {
    width: 96px;
    height: 60px;
    background: #f1f5f9;
    border-radius: 8px;
    overflow: hidden;
    border: 1px solid #e2e8f0;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    transition: transform 0.18s ease, box-shadow 0.18s ease, border-color 0.18s ease;
  }
  .article-cover-thumb--interactive {
    cursor: zoom-in;
  }
  .article-cover-thumb--interactive:hover,
  .article-cover-thumb--interactive:focus-visible {
    transform: translateY(-1px);
    border-color: #d8a34a;
    box-shadow: 0 6px 14px rgba(15, 23, 42, 0.14);
    outline: none;
  }
  .article-cover-thumb img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
  }
  .article-cover-thumb__empty {
    font-size: 18px;
    color: #94a3b8;
    line-height: 1;
  }
  .article-cover-hover-preview {
    position: fixed;
    top: 0;
    left: 0;
    z-index: 9999;
    width: min(400px, calc(100vw - 32px));
    padding: 8px;
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 14px;
    box-shadow: 0 20px 45px rgba(15, 23, 42, 0.24), 0 6px 16px rgba(15, 23, 42, 0.12);
    pointer-events: none;
    opacity: 0;
    visibility: hidden;
    transform: scale(0.96);
    transition: opacity 0.16s ease, transform 0.16s ease, visibility 0.16s ease;
  }
  .article-cover-hover-preview.is-visible {
    opacity: 1;
    visibility: visible;
    transform: scale(1);
  }
  .article-cover-hover-preview img {
    width: 100%;
    height: auto;
    max-height: 280px;
    object-fit: contain;
    border-radius: 10px;
    display: block;
    background: #1d150e;
  }
  .article-cover-hover-preview__caption {
    margin-top: 6px;
    font-size: 12px;
    font-weight: 600;
    color: #334155;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    padding: 0 2px;
  }

  /* Desktop styles for top buttons */
  .admin-button--ai-top {
    background: linear-gradient(135deg, #6366f1 0%, #a855f7 100%) !important;
    color: white !important;
    border: none !important;
    display: flex !important;
    align-items: center;
    gap: 8px;
    padding: 10px 16px !important;
    border-radius: 12px !important;
    font-weight: 600 !important;
    box-shadow: 0 4px 12px rgba(124, 58, 237, 0.2);
    transition: all 0.2s;
    cursor: pointer;
    text-decoration: none;
    font-family: 'Kanit', sans-serif;
  }
  .admin-button--ai-top:hover {
    transform: translateY(-1px);
    box-shadow: 0 6px 15px rgba(124, 58, 237, 0.3);
    opacity: 0.9;
  }
  
  .admin-button--import-top {
    background: #f1f5f9 !important;
    color: #475569 !important;
    border: 1px solid #e2e8f0 !important;
    display: flex !important;
    align-items: center;
    gap: 8px;
    padding: 10px 16px !important;
    border-radius: 12px !important;
    font-weight: 600 !important;
    transition: all 0.2s;
    cursor: pointer;
    text-decoration: none;
    font-family: 'Kanit', sans-serif;
  }
  .admin-button--import-top:hover {
    background: #e2e8f0 !important;
    color: #1e293b !important;
  }


  .plan-action-btn {
    background: #f1f5f9;
    border: none;
    padding: 10px;
    border-radius: 12px;
    color: #475569;
    cursor: pointer;
    transition: all 0.2s;
    display: flex;
    align-items: center;
    justify-content: center;
    min-width: 40px;
    min-height: 40px;
    -webkit-tap-highlight-color: transparent;
  }
  @media (hover: hover) {
    .plan-action-btn:hover {
      background: #e2e8f0;
      color: #1e293b;
    }
    .plan-action-btn--delete:hover {
      background: #fef2f2;
      color: #dc2626;
    }
  }
  .plan-action-btn:active {
    transform: scale(0.95);
  }

  @media (min-width: 768px) {
    .article-admin-actions {
      display: flex;
      align-items: center;
      gap: 12px;
    }
    
    .admin-action-cell .admin-action-group {
      display: flex !important;
      gap: 8px;
      width: auto;
    }
    
    .admin-action-cell .admin-button {
      border-radius: 10px !important;
      padding: 7px 14px !important;
      font-size: 13px !important;
      font-weight: 700 !important;
      display: inline-flex !important;
      align-items: center;
      gap: 6px;
      transition: all 0.2s;
      border: 1px solid transparent !important;
    }
    
    .article-action-preview, .article-action-edit {
      background: #f1f5f9 !important;
      color: #334155 !important;
      border-color: #e2e8f0 !important;
    }
    
    .article-action-preview:hover, .article-action-edit:hover {
      background: #e2e8f0 !important;
      transform: translateY(-1px);
    }
    
    .article-action-share {
      box-shadow: 0 4px 10px rgba(24, 119, 242, 0.2);
    }
    .article-action-share:hover {
      transform: translateY(-1px);
      box-shadow: 0 6px 14px rgba(24, 119, 242, 0.3);
      opacity: 0.9;
    }
    .article-action-share:disabled,
    .article-action-share.is-disabled,
    .article-action-share.is-disabled:hover {
      background: #f1f5f9 !important;
      color: #94a3b8 !important;
      border-color: #e2e8f0 !important;
      box-shadow: none !important;
      cursor: not-allowed !important;
      opacity: 1 !important;
      transform: none !important;
    }
    
    .article-action-delete {
      box-shadow: 0 4px 10px rgba(220, 38, 38, 0.15);
    }
    .article-action-delete:hover {
      transform: translateY(-1px);
      box-shadow: 0 6px 14px rgba(220, 38, 38, 0.25);
      opacity: 0.9;
    }
  }

  @media (max-width: 767px) {
    .admin-button--ai-top,
    .admin-button--import-top {
      display: none !important;
    }
    .admin-page-head {
      grid-template-columns: minmax(0, 1fr) auto;
      align-items: center;
      gap: 10px;
    }
    .admin-page-head h1 {
      font-size: 30px;
    }
    .article-admin-actions {
      display: grid;
      grid-template-columns: auto auto;
      width: auto;
      gap: 4px;
      justify-content: end;
    }
    .article-admin-actions form,
    .article-admin-actions .admin-button {
      width: 100%;
    }
    .article-admin-actions__import,
    .article-admin-actions__create {
      min-height: 48px;
      padding: 10px 12px;
      border-radius: 16px;
      font-size: 14px;
      line-height: 1.25;
      white-space: normal;
      text-align: center;
    }
    .article-admin-actions__import {
      width: 52px !important;
      min-width: 52px;
      padding-left: 10px;
      padding-right: 10px;
    }
    .article-admin-actions__create {
      min-width: 118px;
    }
    .article-admin-card {
      border-radius: 22px;
      overflow: hidden;
    }
    .article-admin-toolbar {
      padding: 14px;
      display: grid !important;
      grid-template-columns: 1fr;
      gap: 10px;
      align-items: stretch;
      border-bottom: 1px solid #e6edf8;
    }
    .article-admin-toolbar .admin-input {
      max-width: none !important;
      min-height: 46px;
      border-radius: 16px;
      font-size: 14px;
    }
    .article-admin-toolbar__count {
      justify-self: start;
      padding: 6px 10px;
      border-radius: 999px;
      background: #f4f7fb;
    }
    .admin-table-wrap {
      overflow: visible;
    }
    .admin-table {
      min-width: 100% !important;
      background: transparent;
      border: none;
    }
    .admin-table thead {
      display: none;
    }
    .admin-table tbody {
      display: grid;
      gap: 8px;
      padding: 0;
    }
    .admin-table tr {
      display: grid;
      grid-template-columns: 46px minmax(0, 1fr);
      column-gap: 8px;
      align-items: start;
      background: #ffffff;
      border-radius: 14px;
      box-shadow: 0 10px 24px rgba(30, 45, 69, 0.06);
      box-shadow: 0 4px 12px rgba(30, 45, 69, 0.08);
      padding: 8px 8px;
      border: 1px solid #dce6f3;
    }
    .admin-table td {
      display: flex;
      justify-content: space-between;
      align-items: center;
      gap: 12px;
      padding: 5px 0;
      border-bottom: 1px solid #f1f5f9;
      text-align: right;
    }
    .admin-table td:first-child {
      grid-row: 1 / 4;
      justify-content: flex-start;
      border-bottom: 0;
      padding-top: 0;
      padding-bottom: 0;
      display: grid;
      justify-items: center;
      align-content: start;
      gap: 0;
    }
    .admin-table td:first-child > div {
      width: 46px !important;
      height: 46px !important;
      border-radius: 10px !important;
    }
    .article-mobile-meta {
      display: inline-flex !important;
      align-items: center;
      justify-content: flex-start;
      gap: 6px;
      width: auto;
      text-align: center;
      margin-top: 0;
    }
    .article-mobile-meta .admin-status-pill {
      width: 10px;
      height: 10px;
      min-width: 10px;
      min-height: 10px;
      padding: 0;
      border-radius: 999px;
      overflow: hidden;
      color: transparent !important;
      font-size: 0;
      line-height: 0;
    }
    .article-mobile-meta__date {
      color: #7488a8;
      font-size: 8px;
      font-weight: 700;
      line-height: 1.2;
      word-break: keep-all;
    }
    .admin-table td:nth-child(2) {
      display: block;
      text-align: left;
      border-bottom: 1px solid #edf2f8;
      padding-top: 0;
      padding-bottom: 3px;
      margin-bottom: 0;
      min-width: 0;
    }
    .admin-table td:nth-child(2) div:first-child {
      font-size: 13px;
      line-height: 1.25;
      margin-bottom: 0 !important;
      text-align: left;
      overflow: hidden;
      text-overflow: ellipsis;
      white-space: nowrap;
    }
    .admin-table td:nth-child(2) .admin-muted {
      display: none;
    }
    .admin-table td::before {
      content: attr(data-label);
      font-weight: 700;
      color: #94a3b8;
      font-size: 12px;
      text-transform: uppercase;
      letter-spacing: 0.05em;
      text-align: left;
      flex: 0 0 auto;
    }
    .admin-table td:first-child::before,
    .admin-table td:nth-child(2)::before,
    .admin-table td:nth-child(3)::before {
      display: none;
    }
    .admin-table td:nth-child(3) {
      display: none;
    }
    .admin-table td:last-child {
      border-bottom: none;
      display: grid;
      grid-template-columns: 50px minmax(0, 1fr);
      column-gap: 6px;
      align-items: center;
      padding-bottom: 0;
      text-align: left;
    }
    .admin-table td:last-child::before {
      display: none;
    }
    .admin-action-group {
      display: grid !important;
      grid-template-columns: repeat(3, minmax(0, 1fr));
      gap: 5px;
      width: 100%;
    }
    .admin-action-group:has(button[id^="btn-share-social"]),
    .admin-action-group:has(button[title="แชร์ไป Facebook Page"]) {
      grid-template-columns: repeat(4, minmax(0, 1fr));
    }
    .admin-action-group .admin-button:disabled,
    .admin-action-group .admin-button.is-disabled {
      color: #94a3b8 !important;
      background: rgba(148, 163, 184, 0.1) !important;
      cursor: not-allowed;
    }
    .admin-action-group .admin-button:disabled svg,
    .admin-action-group .admin-button.is-disabled svg {
      opacity: 0.5;
    }
    .admin-action-group:has(button[id^="btn-share-social"]) .admin-button,
    .admin-action-group:has(button[title="แชร์ไป Facebook Page"]) .admin-button {
      font-size: 12px;
      padding-left: 4px;
      padding-right: 4px;
    }
    .admin-action-group > *,
    .admin-action-group form,
    .admin-action-group .admin-button {
      width: 100% !important;
      margin: 0 !important;
    }
    .admin-action-group .admin-button {
      min-height: 31px;
      border-radius: 9px;
      font-size: 12px;
      line-height: 1.2;
      text-align: center;
      padding: 5px 4px;
    }
    .admin-action-group form:has(button[title="ลบบทความ"]) {
      grid-column: span 1;
    }
    .admin-status-pill {
      white-space: nowrap;
    }
    .admin-page-head {
      margin: 0 -16px 0;
      padding: 18px 16px;
      background: #ffffff;
      border-bottom: 1px solid #dbe5f2;
    }
    .admin-page-head h1 {
      font-size: 0;
      line-height: 1;
      display: inline-flex;
      align-items: center;
      gap: 12px;
    }
    .admin-page-head h1::before {
      content: "S";
      width: 30px;
      height: 30px;
      border-radius: 9px;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      background: linear-gradient(135deg, #1d1816 0%, #46372b 100%);
      border: 1px solid rgba(216, 163, 74, 0.5);
      color: #d8a34a;
      font-family: "Cinzel", serif;
      font-size: 19px;
      font-weight: 700;
    }
    .admin-page-head h1::after {
      content: "ARTICLES";
      color: #111827;
      font-size: 20px;
      font-weight: 800;
      letter-spacing: 0;
    }
    .article-admin-actions__create {
      display: none;
    }
    .article-admin-actions__import {
      width: 44px !important;
      min-width: 44px;
      min-height: 44px;
      border-radius: 14px;
      background: transparent !important;
      border-color: transparent !important;
      color: #7c3aed !important;
      font-size: 24px;
      font-weight: 800;
      padding: 0;
    }
    .admin-card.article-admin-card {
      margin: 0 -16px;
      border: 0;
      border-radius: 0;
      box-shadow: none;
      background: #eef4fb;
    }
    .article-admin-toolbar {
      display: none !important;
    }
    .admin-table tbody {
      display: flex !important;
      flex-direction: column;
      gap: 36px;
      padding: 14px 16px 160px;
    }
    .admin-table tr.article-row {
      display: block;
      padding: 20px;
      margin: 0 4px;
      border-radius: 24px;
      box-shadow: 0 10px 30px rgba(30, 45, 69, 0.05);
      border: 1px solid #e2eaf5;
      background: #ffffff;
    }
    .admin-table td:first-child,
    .admin-table td:nth-child(3) {
      display: none;
    }
    .admin-table td:nth-child(2) {
      border-bottom: 0;
      padding: 0;
    }
    .admin-table td:nth-child(2) div:first-child {
      font-size: 20px;
      line-height: 1.25;
      font-weight: 800 !important;
      color: #1e2d45 !important;
    }
    .article-mobile-excerpt {
      display: block !important;
      margin-top: 8px;
      color: #7488a8;
      font-size: 14px;
      font-weight: 600;
      line-height: 1.35;
      overflow: hidden;
      text-overflow: ellipsis;
      white-space: nowrap;
    }
    .admin-table td:last-child {
      display: flex;
      align-items: center;
      gap: 12px;
      margin-top: 18px;
      padding: 0;
    }
    .article-mobile-meta {
      flex: 1 1 auto;
      min-width: 0;
      gap: 10px;
    }
    .article-mobile-meta .admin-status-pill {
      width: auto;
      height: auto;
      min-width: 0;
      min-height: 0;
      padding: 4px 12px;
      border-radius: 999px;
      color: #a86d17 !important;
      font-size: 13px;
      line-height: 1.2;
      background: #fffaf0;
      border-color: #f3d894;
    }
    .article-mobile-meta .admin-status-pill--active {
      color: #16876d !important;
      background: #effbf6;
      border-color: #c7eadf;
    }
    .article-mobile-meta__date {
      font-size: 13px;
      color: #7488a8;
    }
    .admin-action-group {
      flex: 0 0 auto;
      display: inline-grid !important;
      grid-template-columns: repeat(4, 32px) !important;
      gap: 10px;
      width: auto;
    }
    .admin-action-group .admin-button {
      min-height: 32px;
      width: 32px !important;
      padding: 0;
      border: 0;
      background: transparent !important;
      color: #223a63 !important;
      font-size: 0;
      border-radius: 8px;
    }
    .admin-action-group form {
      width: 32px !important;
    }
    .article-action-preview svg,
    .article-action-edit svg,
    .article-action-share svg,
    .article-action-delete svg {
      width: 18px;
      height: 18px;
    }
    .article-action-delete {
      color: #c54b3d !important;
    }
    .article-bottom-actions {
      display: flex;
      position: fixed;
      right: 16px;
      bottom: 18px;
      z-index: 100;
      display: flex;
      align-items: center;
      gap: 12px;
    }
    .article-mobile-fab {
      min-height: 56px;
      padding: 0 20px;
      border-radius: 20px;
      display: inline-flex;
      align-items: center;
      gap: 10px;
      background: #223a63;
      color: #ffffff;
      text-decoration: none;
      box-shadow: 0 10px 25px rgba(34, 58, 99, 0.3);
      font-size: 16px;
      font-weight: 700;
      transition: transform 0.2s;
    }
    .article-mobile-fab:active {
      transform: scale(0.95);
    }
    .article-mobile-fab::before {
      content: "+";
      font-size: 30px;
      line-height: 1;
      font-weight: 300;
    }
    .article-import-fab {
      width: 56px;
      height: 56px;
      border-radius: 20px;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      background: #7c3aed;
      color: #ffffff;
      border: none;
      box-shadow: 0 10px 25px rgba(124, 58, 237, 0.3);
      cursor: pointer;
      transition: transform 0.2s;
    }
    .article-import-fab:active {
      transform: scale(0.95);
    }
    .article-import-fab svg {
      width: 24px;
      height: 24px;
      opacity: 0.9;
    }
  }

  @media (max-width: 430px) {
    .admin-table tr {
      grid-template-columns: 44px minmax(0, 1fr);
      column-gap: 7px;
    }
    .admin-table td:first-child > div {
      width: 44px !important;
      height: 44px !important;
    }
    .admin-table td:nth-child(2) div:first-child {
      font-size: 13px;
      overflow: hidden;
      text-overflow: ellipsis;
      white-space: nowrap;
    }
    .admin-table td {
      gap: 6px;
      padding: 3px 0;
    }
    .admin-table td:last-child {
      display: grid;
      grid-template-columns: 48px minmax(0, 1fr);
      column-gap: 5px;
    }
    .admin-action-group {
      gap: 5px;
    }
    .admin-action-group .admin-button {
      min-height: 31px;
      font-size: 12px;
      padding: 5px 4px;
    }
  }

  @media (max-width: 360px) {
    .article-admin-actions {
      grid-template-columns: 1fr;
    }
    .admin-action-group {
      grid-template-columns: repeat(2, minmax(0, 1fr));
    }
    .admin-table td:last-child {
      display: block;
    }
    .admin-table td:last-child::before {
      margin-bottom: 10px;
    }
  }

  @media (max-width: 767px) {
    .admin-table,
    .admin-table tbody {
      display: block;
      width: 100%;
      max-width: 100%;
    }
    .admin-page-head {
      margin: 0 -16px;
      padding: 10px 16px 0;
      border-bottom: 0;
      background: #eef4fb;
      display: flex;
      justify-content: flex-end;
      align-items: center;
    }
    .admin-page-head h1 {
      display: none;
    }
    .article-admin-actions {
      display: flex;
      justify-content: flex-end;
      width: 100%;
    }
    .article-admin-actions__import {
      width: 44px !important;
      min-width: 44px;
      min-height: 44px;
      border-radius: 14px;
      background: transparent !important;
      border-color: transparent !important;
      color: #7c3aed !important;
      font-size: 24px;
      font-weight: 800;
      padding: 0;
    }
    .article-admin-actions__create {
      display: none;
    }
    .admin-table tr.article-row {
      display: block;
      width: 100%;
      max-width: 100%;
      padding: 16px;
      border-radius: 24px;
    }
    .admin-table td {
      width: 100%;
      max-width: 100%;
    }
    .admin-table td:first-child,
    .admin-table td:nth-child(3) {
      display: none;
    }
    .admin-table td:nth-child(2) {
      display: block;
      border-bottom: 0;
      padding: 0;
      width: 100%;
      max-width: 100%;
      overflow: hidden;
    }
    .admin-table td:nth-child(2) div:first-child {
      display: block;
      max-width: 100%;
      font-size: 20px;
      line-height: 1.25;
    }
    .admin-table td:last-child {
      display: flex;
      align-items: center;
      gap: 8px;
      justify-content: space-between;
      margin-top: 18px;
      padding: 0;
    }
    .article-mobile-meta {
      flex: 0 1 auto;
      min-width: 0;
    }
    .admin-action-group,
    .admin-action-group:has(button[id^="btn-share-social"]),
    .admin-action-group:has(button[title="แชร์ไป Facebook Page"]) {
      flex: 0 0 auto;
      margin-left: auto !important;
      display: inline-grid !important;
      grid-template-columns: repeat(4, 28px) !important;
      gap: 8px;
      width: auto;
    }
    .admin-action-group .admin-button {
      min-height: 32px;
      width: 32px !important;
      padding: 0;
      font-size: 0 !important;
      color: #223a63 !important;
      background: rgba(34, 58, 99, 0.08) !important;
      border: 0 !important;
      border-radius: 999px;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      overflow: hidden;
    }
    .admin-action-group .article-action-delete {
      color: #dc2626 !important;
      background: rgba(220, 38, 38, 0.08) !important;
    }
    .admin-action-group .article-action-share {
      color: #1877F2 !important;
      background: rgba(24, 119, 242, 0.08) !important;
    }
    .admin-action-group .article-action-share:disabled,
    .admin-action-group .article-action-share.is-disabled {
      color: #94a3b8 !important;
      background: rgba(148, 163, 184, 0.12) !important;
    }
    .admin-action-group .admin-button svg {
      display: block !important;
      width: 18px;
      height: 18px;
    }
    .article-action-preview svg,
    .article-action-edit svg,
    .article-action-share svg,
    .article-action-delete svg {
      display: block;
    }
    .article-mobile-meta__date {
      white-space: nowrap;
    }
  }
</style>

    <style>
      .content-plan-card { margin-bottom: 40px; border-bottom: 2px solid #7c3aed; padding: 30px; }
      .plan-header { display: flex; align-items: center; justify-content: space-between; margin-bottom: 24px; flex-wrap: wrap; gap: 16px; }
      .plan-title { margin: 0; font-size: 20px; font-weight: 800; color: #1e293b; display: flex; align-items: center; gap: 10px; }
      .plan-status-summary { font-size: 14px; font-weight: 700; background: #f1f5f9; padding: 6px 14px; border-radius: 99px; color: #475569; }
      .plan-table-wrap { background: white; border-radius: 16px; border: 1px solid #e2e8f0; overflow: visible; box-shadow: 0 4px 12px rgba(0,0,0,0.03); }
      .plan-table thead tr:first-child th:first-child { border-top-left-radius: 15px; }
      .plan-table thead tr:first-child th:last-child { border-top-right-radius: 15px; }
      .plan-table tbody tr:last-child td:first-child { border-bottom-left-radius: 15px; }
      .plan-table tbody tr:last-child td:last-child { border-bottom-right-radius: 15px; }
      .article-admin-card .admin-table-wrap { overflow: visible; }
      .plan-table { width: 100%; border-collapse: collapse; font-family: 'Kanit', sans-serif; }
      .plan-table th { background: #f8fafc; text-align: left; padding: 14px 18px; font-size: 13px; font-weight: 700; color: #64748b; border-bottom: 2px solid #f1f5f9; }
      .plan-table td { padding: 14px 18px; font-size: 14px; color: #334155; border-bottom: 1px solid #f1f5f9; }
      .plan-table tr:last-child td { border-bottom: none; }
      .plan-table tr:hover td { background: #fcfdff; }
      .plan-row--checked { background: #f0fdf4 !important; }
      .plan-row--checked td { color: #065f46; }
      .plan-row--lottery { background: #fffbeb !important; }
      .plan-row--lottery td { color: #854d0e; }
      .month-divider { background: #f1f5f9; font-weight: 800; color: #475569; padding: 10px 18px; font-size: 13px; }
      .check-icon { color: #10b981; font-weight: 900; margin-right: 8px; font-size: 16px; }
      .type-pill { display: inline-block; padding: 2px 10px; border-radius: 6px; font-size: 11px; font-weight: 700; text-transform: uppercase; background: #f1f5f9; color: #475569; }
      .type-pill--หวย { background: #fef2f2; color: #ef4444; }
      .type-pill--วันสำคัญ { background: #eff6ff; color: #3b82f6; }
      .type-pill--วันมู { background: #faf5ff; color: #9333ea; }
      .type-pill--evergreen { background: #f0fdf4; color: #16a34a; }
      .type-pill--กระแสวันนี้ { background: #fff7ed; color: #ea580c; }
      .type-pill--บทวิเคราะห์ { background: #eef2ff; color: #4f46e5; }
      .type-pill--บทความนอกแผน { background: #f1f5f9; color: #475569; }

      /* Unified article + plan table */
      .unified-article-table th { white-space: nowrap; }
      .unified-article-table td { vertical-align: middle; }
      .unified-article-table .admin-action-group {
        display: flex;
        align-items: center;
        justify-content: flex-start;
        flex-wrap: nowrap;
        gap: 6px;
      }
      .unified-article-table .admin-action-group .admin-button--compact {
        padding: 6px 10px;
        font-size: 12px;
        min-height: 32px;
        white-space: nowrap;
      }
      .unified-row--published { background: #f0fdf4 !important; }
      .unified-row--has-article { background: #ffffff !important; }
      .unified-row--overdue { background: #fef2f2 !important; }
      .unified-date-cell { display: flex; flex-direction: column; align-items: flex-start; gap: 4px; font-weight: 700; color: #1e293b; }
      .unified-date-line { display: inline-flex; align-items: center; gap: 7px; white-space: nowrap; }
      .unified-date-text { white-space: nowrap; }
      .unified-date-topic { font-size: 12px; font-weight: 600; color: #6d28d9; line-height: 1.3; }
      .unified-date-status { display: inline-flex; align-items: center; gap: 4px; flex-wrap: wrap; margin-top: 2px; }
      .unified-date-status .admin-status-pill,
      .unified-date-status .plan-status-cell { font-size: 11.5px; padding: 2px 9px; line-height: 1.35; }
      .unified-date-badges { display: none; }
      .unified-status-dot { width: 8px; height: 8px; border-radius: 999px; flex-shrink: 0; }
      .unified-date-text--muted { color: #64748b; font-weight: 600; font-size: 13px; }
      .unified-cover-placeholder {
        width: 96px;
        height: 60px;
        border-radius: 8px;
        border: 1px dashed #cbd5e1;
        background: rgba(248, 250, 252, 0.7);
        display: flex;
        align-items: center;
        justify-content: center;
      }
      .unified-topic-head { display: flex; align-items: center; gap: 6px; flex-wrap: wrap; margin-bottom: 4px; }
      .unified-link-tag {
        display: inline-block;
        padding: 1px 8px;
        border-radius: 999px;
        font-size: 11px;
        font-weight: 600;
        background: #ecfdf5;
        color: #047857;
        border: 1px solid #a7f3d0;
      }
      .unified-link-tag--standalone {
        background: #f8fafc;
        color: #64748b;
        border-color: #e2e8f0;
      }
      .unified-article-title { font-weight: 700; color: #0f172a; line-height: 1.35; }
      .unified-article-slug { font-size: 12px; margin-top: 2px; word-break: break-all; }
      .unified-plan-note { font-size: 12px; color: #6d28d9; margin-top: 3px; font-weight: 500; }
      .unified-plan-topic { font-weight: 600; color: #334155; line-height: 1.35; }
      .unified-plan-actions { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
      .unified-write-btn {
        font-size: 12px !important;
        padding: 6px 12px !important;
        min-height: 32px;
        white-space: nowrap;
      }
      .unified-plan-edit-btn {
        width: 32px;
        height: 32px;
        border-radius: 8px;
        flex-shrink: 0;
      }
      .month-divider--undated td {
        background: #fef3c7 !important;
        color: #92400e !important;
      }
      .unified-filter-bar {
        display: flex;
        align-items: center;
        gap: 10px;
        flex-wrap: wrap;
        margin-bottom: 16px;
      }
      /* Row Action Dropdown */
      .row-action-dropdown {
        position: relative;
        display: inline-block;
      }
      .row-action-trigger {
        list-style: none;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        padding: 7px 14px;
        min-height: 36px;
        border-radius: 10px;
        border: 1px solid #cbd5e1;
        background: #ffffff;
        color: #1e293b;
        font-family: 'Kanit', sans-serif;
        font-size: 13px;
        font-weight: 600;
        cursor: pointer;
        white-space: nowrap;
        transition: background 0.15s, border-color 0.15s, color 0.15s, box-shadow 0.15s;
        user-select: none;
      }
      .row-action-trigger::-webkit-details-marker { display: none; }
      .row-action-trigger:hover {
        background: #f8fafc;
        border-color: #94a3b8;
      }
      .row-action-dropdown[open] > .row-action-trigger {
        background: #f5f3ff;
        border-color: #7c3aed;
        color: #6d28d9;
        box-shadow: 0 0 0 3px rgba(124, 58, 237, 0.12);
      }
      .row-action-chevron {
        width: 14px;
        height: 14px;
        transition: transform 0.18s ease;
      }
      .row-action-dropdown[open] .row-action-chevron {
        transform: rotate(180deg);
      }
      .row-action-menu {
        position: absolute;
        right: 0;
        top: calc(100% + 6px);
        min-width: 215px;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 6px;
        box-shadow: 0 14px 32px rgba(15, 23, 42, 0.16), 0 2px 6px rgba(15, 23, 42, 0.06);
        z-index: 60;
        text-align: left;
      }
      .row-action-dropdown.is-dropup .row-action-menu {
        top: auto;
        bottom: calc(100% + 6px);
      }
      .row-action-menu .row-action-item {
        width: 100%;
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 9px 12px;
        border: none;
        border-radius: 9px;
        background: transparent !important;
        color: #1e293b;
        font-family: 'Kanit', sans-serif;
        font-size: 13px;
        font-weight: 500;
        text-decoration: none;
        text-align: left;
        cursor: pointer;
        transition: background 0.12s, color 0.12s;
      }
      .row-action-menu .row-action-item svg {
        width: 16px;
        height: 16px;
        flex-shrink: 0;
        color: #64748b;
      }
      .row-action-menu .row-action-item:hover {
        background: #f1f5f9 !important;
        color: #0f172a;
      }
      .row-action-menu .row-action-item:hover svg {
        color: #334155;
      }
      .row-action-menu .row-action-item--fb:hover {
        background: #eff6ff !important;
        color: #1d4ed8;
      }
      .row-action-menu .row-action-item--fb:hover svg { color: #1d4ed8; }
      .row-action-menu .row-action-item--line:hover {
        background: #ecfdf5 !important;
        color: #047857;
      }
      .row-action-menu .row-action-item--line:hover svg { color: #047857; }
      .row-action-menu .row-action-item--danger {
        color: #dc2626 !important;
        font-weight: 600;
      }
      .row-action-menu .row-action-item--danger svg { color: #dc2626; }
      .row-action-menu .row-action-item--danger:hover {
        background: #fef2f2 !important;
        color: #b91c1c !important;
      }
      .row-action-menu .row-action-item--disabled {
        color: #94a3b8 !important;
        cursor: not-allowed;
        background: transparent !important;
      }
      .row-action-menu .row-action-item--disabled:hover {
        background: transparent !important;
        color: #94a3b8 !important;
      }
      .row-action-menu .row-action-item--disabled svg { color: #cbd5e1; }
      .row-action-divider {
        height: 1px;
        background: #f1f5f9;
        margin: 5px 4px;
      }
      .row-action-section-label {
        padding: 4px 12px 2px;
        font-size: 11px;
        font-weight: 700;
        color: #94a3b8;
        letter-spacing: 0.02em;
      }
      .unified-article-table th.unified-th-actions,
      .unified-article-table td.unified-col-actions {
        text-align: right;
      }
      @media (max-width: 768px) {
        /* Compact top period bar: 1 clean row (Year + Month + This Month) */
        .admin-page-head {
          margin: 0 -16px 8px;
          padding: 10px 16px 6px;
          flex-direction: column;
          align-items: stretch;
          gap: 0;
        }
        .articles-period-wrap { width: 100%; }
        .articles-period-bar {
          display: flex !important;
          align-items: center;
          flex-wrap: nowrap !important;
          gap: 8px !important;
          width: 100%;
        }
        .articles-period-range { display: none !important; }
        #unified-year-filter {
          width: 82px !important;
          flex: 0 0 auto;
          height: 38px;
        }
        #unified-month-filter {
          flex: 1 1 auto;
          min-width: 0;
          width: auto !important;
          height: 38px;
        }
        .articles-today-btn {
          flex: 0 0 auto;
          height: 38px;
          display: inline-flex;
          align-items: center;
          padding: 0 12px !important;
        }
        .article-admin-actions { display: none !important; }

        /* Compact card header & view tabs */
        .content-plan-card {
          padding: 14px 12px 96px;
          margin-bottom: 16px;
          border-radius: 18px;
        }
        .plan-header {
          margin-bottom: 14px;
          gap: 10px;
        }
        .plan-title { font-size: 16px; }
        .plan-header-actions {
          width: 100%;
          display: flex;
          flex-wrap: wrap;
          align-items: center;
          justify-content: space-between;
          gap: 8px;
        }
        .planning-toggle-bar {
          width: 100%;
          display: grid !important;
          grid-template-columns: repeat(2, 1fr);
        }
        .planning-toggle-bar .view-tab {
          justify-content: center;
          padding: 7px 6px;
          font-size: 12px;
        }
        .plan-status-summary {
          font-size: 12px;
          padding: 5px 11px;
        }

        /* Compact 2-column filter bar */
        .unified-filter-bar {
          display: grid !important;
          grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
          gap: 8px;
          margin-bottom: 12px;
        }
        .unified-filter-bar #article-search {
          grid-column: 1 / -1;
          min-width: 0 !important;
          width: 100%;
          height: 40px;
          font-size: 14px;
        }
        .unified-filter-bar .plan-filter-select {
          min-width: 0;
          width: 100%;
          height: 38px;
          font-size: 13px;
          padding: 6px 10px;
        }
        .unified-filter-bar .article-admin-toolbar__count {
          grid-column: 1 / -1;
          margin-left: 0 !important;
          text-align: right;
          font-size: 12px !important;
        }

        /* Compact Mobile Card Grid for unified table rows */
        .plan-table-wrap {
          border-radius: 14px;
          border-color: #e2e8f0;
        }
        .unified-article-table thead { display: none; }
        .unified-article-table,
        .unified-article-table tbody {
          display: block;
          width: 100%;
        }
        .unified-article-table tr.month-divider {
          display: block;
          width: 100%;
        }
        .unified-article-table tr.month-divider td {
          display: block;
          width: 100%;
          padding: 9px 14px;
          font-size: 13px;
        }
        .unified-article-table tr.unified-row {
          display: grid;
          grid-template-columns: 80px minmax(0, 1fr) auto;
          column-gap: 12px;
          row-gap: 8px;
          align-items: start;
          padding: 12px 14px;
          border-bottom: 1px solid #e2e8f0;
        }
        .unified-article-table tr.unified-row:last-child {
          border-bottom: none;
        }
        .unified-article-table td {
          padding: 0 !important;
          border-bottom: none !important;
          min-width: 0;
        }
        /* Row 1: Status pill (first, replacing dot) + Date/time + Topic + Badges (left) | Action Dropdown (top-right) */
        .unified-article-table td.unified-col-date {
          grid-column: 1 / 3;
          grid-row: 1;
          align-self: center;
        }
        .unified-article-table .unified-status-dot {
          display: none;
        }
        .unified-article-table .unified-date-cell {
          flex-direction: row;
          flex-wrap: wrap;
          align-items: center;
          font-size: 12.5px;
          gap: 5px;
          white-space: normal;
        }
        .unified-article-table .unified-date-status {
          order: 1;
          margin-top: 0;
        }
        .unified-article-table .unified-date-status .admin-status-pill,
        .unified-article-table .unified-date-status .plan-status-cell {
          font-size: 11px;
          padding: 2px 8px;
          line-height: 1.3;
        }
        .unified-article-table .unified-date-line {
          order: 2;
        }
        .unified-article-table .unified-date-topic {
          order: 3;
        }
        .unified-article-table .unified-date-badges {
          order: 4;
          display: inline-flex;
          align-items: center;
          gap: 4px;
          flex-wrap: wrap;
        }
        /* Row 2: Thumbnail (left) + Title & details (right) */
        .unified-article-table td.unified-col-cover {
          display: block;
          grid-column: 1 / 2;
          grid-row: 2;
        }
        .unified-article-table td.unified-col-cover .article-cover-thumb {
          width: 80px;
          height: 54px;
          border-radius: 8px;
        }
        .unified-article-table td.unified-col-topic {
          grid-column: 2 / -1;
          grid-row: 2;
        }
        /* Plan-only rows without a pre-generated cover hide empty cover box so topic spans full width */
        .unified-article-table tr.unified-row--no-cover td.unified-col-cover {
          display: none;
        }
        .unified-article-table tr.unified-row--no-cover td.unified-col-topic {
          grid-column: 1 / -1;
        }
        .unified-article-table .unified-topic-head {
          display: none;
        }
        .unified-article-table .unified-article-title,
        .unified-article-table .unified-plan-topic {
          font-size: 14px;
          line-height: 1.35;
        }
        .unified-article-table .unified-article-slug,
        .unified-article-table .unified-plan-note,
        .unified-article-table .unified-plan-sub {
          font-size: 11.5px;
          line-height: 1.3;
        }
        /* Move Action Dropdown to top-right of Row 1 */
        .unified-article-table td.unified-col-actions {
          grid-column: 3 / 4;
          grid-row: 1;
          align-self: start;
          justify-self: end;
          width: auto;
          margin-top: 0;
          padding-top: 0 !important;
          border-top: none !important;
          text-align: right;
        }
        .unified-article-table .row-action-trigger {
          min-height: 28px;
          padding: 4px 10px;
          font-size: 12px;
          border-radius: 8px;
        }
        .unified-article-table .row-action-menu {
          right: 0;
          left: auto;
          min-width: 210px;
        }
      }
    </style>

    <link rel="stylesheet" href="{{ asset('css/planning-calendar.css') }}?v={{ filemtime(public_path('css/planning-calendar.css')) }}">

    @if($tableExists && $isManager)
      @if(!$tableExists)
        <div class="admin-alert admin-alert--warning" style="margin-bottom: 20px; background: #fffbeb; border: 1px solid #fef3c7; color: #92400e; padding: 15px; border-radius: 12px; display: flex; align-items: center; gap: 12px;">
          <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" style="width: 24px; height: 24px;"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" /></svg>
          <div>
            <strong style="display: block;">ยังไม่ได้รัน Migration!</strong>
            <span style="font-size: 14px;">กรุณารันคำสั่ง <code>php artisan migrate</code> เพื่อเปิดใช้งานระบบแผนการเผยแพร่บทความครับ</span>
          </div>
        </div>
      @endif

      {{-- ═══════════════════════════════════════════════════════════════════════
           Planning Interface — Calendar / Timeline / Table
           ═══════════════════════════════════════════════════════════════════════ --}}
      <section class="admin-card content-plan-card"
             data-planning-interface
             data-csrf="{{ csrf_token() }}"
             data-api-base="{{ url('/admin/articles/api/plans') }}"
             data-manager="{{ $isManager ? '1' : '0' }}">

      {{-- ── Plan Section Header ───────────────────────────────────────────── --}}
      <div class="plan-header plan-header-top">
        <h3 class="plan-title" style="margin:0;">
          <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" style="width:24px;height:24px;color:#7c3aed;"><path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5" /></svg>
          ตารางบทความและแผนการเผยแพร่
        </h3>
        <div class="plan-header-actions">
          {{-- View Toggle --}}
          <div class="planning-toggle-bar">
            <button class="view-tab active" data-view="table" title="มุมมองตารางรวม">
              <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3.375 19.5h17.25m-17.25 0a1.125 1.125 0 01-1.125-1.125M3.375 19.5h7.5c.621 0 1.125-.504 1.125-1.125m-9.75 0V5.625m0 12.75v-1.5c0-.621.504-1.125 1.125-1.125m18.375 2.625V5.625m0 12.75c0 .621-.504 1.125-1.125 1.125m1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125m0 3.75h-7.5A1.125 1.125 0 0112 18.375m9.75-12.75c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125m19.5 0v1.5c0 .621-.504 1.125-1.125 1.125M2.25 5.625v1.5c0 .621.504 1.125 1.125 1.125m0 0h17.25m-17.25 0h7.5c.621 0 1.125.504 1.125 1.125M3.375 8.25c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125m17.25-3.75h-7.5c-.621 0-1.125.504-1.125 1.125m8.625-1.125c.621 0 1.125.504 1.125 1.125v1.5c0 .621-.504 1.125-1.125 1.125" /></svg>
              ตารางรวม
            </button>
            <button class="view-tab" data-view="calendar" title="มุมมองปฏิทิน (← →)">
              <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75" /></svg>
              ปฏิทิน
            </button>
          </div>
          @if($isManager)
            <button type="button" class="admin-button" style="background:#7c3aed;padding:6px 14px;font-size:13px;" onclick="openAddPlanModal()">+ เพิ่มแผนงาน</button>
          @endif
          <div class="plan-status-summary">
            เตรียมแล้ว <span style="color:#10b981;">{{ $totalDone }}</span> / {{ $totalPlanned }}
          </div>
        </div>
      </div>

      {{-- ══════════════════════════════════════════════════════════════════════
           VIEW 1: CALENDAR
           ══════════════════════════════════════════════════════════════════════ --}}
      <div class="planning-view" data-view="calendar" hidden>

        {{-- Calendar nav --}}
        <div class="cal-nav">
          <div class="cal-nav-controls">
            <button class="cal-nav-btn" data-cal-prev title="เดือนก่อน (←)">&#8592;</button>
            <span id="cal-nav-label" class="cal-nav-label">กำลังโหลด...</span>
            <button class="cal-nav-btn" data-cal-next title="เดือนถัดไป (→)">&#8594;</button>
            <button class="cal-nav-today" data-cal-today>วันนี้</button>
          </div>
          <div id="cal-summary" class="cal-summary"></div>
        </div>

        {{-- Loading indicator --}}
        <div id="cal-loading" class="cal-loading">
          <div class="cal-spinner"></div>
          <span>กำลังโหลดข้อมูล...</span>
        </div>

        {{-- Calendar grid (populated by JS) --}}
        <div id="cal-grid" class="cal-grid" hidden></div>

        <p style="font-size:12px;color:#94a3b8;margin-top:12px;font-family:'Kanit',sans-serif;">
          คลิกวันที่มีแผนเพื่อดูรายละเอียด &nbsp;|&nbsp; ← → เพื่อเปลี่ยนเดือน
        </p>
      </div>

      {{-- ══════════════════════════════════════════════════════════════════════
           VIEW 2: UNIFIED TABLE (Plans + Articles in a single table)
           ══════════════════════════════════════════════════════════════════════ --}}
      <div class="planning-view" data-view="table">

        {{-- Unified Search & Filter bar --}}
        <div class="plan-filter-bar unified-filter-bar">
          <input type="text" id="article-search" placeholder="ค้นหาหัวข้อบทความ, slug หรือแผนงาน..." class="admin-input" style="flex:1;min-width:210px;">
          <select id="table-status-filter" class="plan-filter-select">
            <option value="">ทุกสถานะ</option>
            <option value="has_article">มีบทความแล้วทั้งหมด</option>
            <option value="published">Published (เผยแพร่แล้ว)</option>
            <option value="scheduled">รอเผยแพร่</option>
            <option value="draft">Draft (แบบร่าง)</option>
            <option value="todo">ยังไม่มีบทความ</option>
            <option value="overdue">เลยกำหนด</option>
          </select>
          <select id="table-type-filter" class="plan-filter-select">
            <option value="">ทุกประเภท</option>
            <option value="วันสำคัญ">วันสำคัญ</option>
            <option value="หวย">หวย</option>
            <option value="Evergreen">Evergreen</option>
            <option value="วันมู">วันมู</option>
            <option value="บทวิเคราะห์">บทวิเคราะห์</option>
            <option value="กระแสวันนี้">กระแสวันนี้</option>
            <option value="บทความนอกแผน">บทความนอกแผน</option>
          </select>
          <div class="admin-muted article-admin-toolbar__count" style="font-size:13px;font-weight:600;white-space:nowrap;margin-left:auto;">
            ทั้งหมด {{ number_format(($undatedUnifiedRows ?? collect())->count() + ($unifiedMonthGroups ?? collect())->sum(fn($g) => $g->count())) }} รายการ
          </div>
        </div>

        <div class="plan-table-wrap">
          <table class="plan-table unified-article-table" id="unified-articles-table">
            <thead>
              <tr>
                <th style="width:148px;">วันที่ / สถานะ</th>
                <th style="width:116px;">รูปหน้าปก</th>
                <th>หัวข้อและบทความ</th>
                <th class="unified-th-actions" style="width:116px;">จัดการ</th>
              </tr>
            </thead>
            <tbody>
              @if(isset($undatedUnifiedRows) && $undatedUnifiedRows->isNotEmpty())
                <tr class="month-divider month-divider--undated" data-month-divider="ยังไม่กำหนดวันเผยแพร่">
                  <td colspan="4">ยังไม่กำหนดวันเผยแพร่ ({{ $undatedUnifiedRows->count() }} รายการ)</td>
                </tr>
                @foreach($undatedUnifiedRows as $row)
                  @include('admin.partials.unified-article-row', [
                      'row' => $row,
                      'lotteryResultsBySlug' => $lotteryResultsBySlug ?? [],
                  ])
                @endforeach
              @endif

              @forelse(($unifiedMonthGroups ?? collect()) as $monthName => $rows)
                <tr class="month-divider" data-month-divider="{{ $monthName }}">
                  <td colspan="4">{{ $monthName }} {{ $planYear + 543 }}</td>
                </tr>
                @foreach($rows as $row)
                  @include('admin.partials.unified-article-row', [
                      'row' => $row,
                      'lotteryResultsBySlug' => $lotteryResultsBySlug ?? [],
                  ])
                @endforeach
              @empty
                @if(!isset($undatedUnifiedRows) || $undatedUnifiedRows->isEmpty())
                  <tr>
                    <td colspan="4" class="admin-muted" style="text-align:center;padding:40px;">ไม่พบรายการแผนงานหรือบทความในปีที่เลือก</td>
                  </tr>
                @endif
              @endforelse
              <tr id="articles-empty-row" style="display:none;">
                <td colspan="4" class="admin-muted" style="text-align:center;padding:40px;">ไม่พบผลลัพธ์ตามเงื่อนไขที่ค้นหา</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

      </section>
    @endif

    {{-- ═══════════════════════════════════════════════════════════════════════
         Plan Detail Modal (AJAX — populated by JS)
         ═══════════════════════════════════════════════════════════════════════ --}}
    @if($tableExists && $isManager)
    <div id="planning-detail-overlay" class="plan-detail-overlay">
      <div class="plan-detail-modal">
        <div class="plan-detail-header">
          <h3 id="planning-modal-title" class="plan-detail-title">รายละเอียดแผน</h3>
          <button id="planning-modal-close" class="plan-detail-close" title="ปิด (Esc)">&times;</button>
        </div>
        <div class="plan-detail-body">
          <div id="planning-modal-plans"></div>
        </div>
        <div class="plan-detail-footer">
          @if($isManager)
            <button type="button" class="admin-button admin-button--muted" style="border-radius:12px;" onclick="openAddPlanModal()">+ เพิ่มแผนใหม่</button>
          @endif
          <button type="button" class="admin-button admin-button--muted" style="border-radius:12px;" id="planning-modal-close-btn">ปิด</button>
        </div>
      </div>
    </div>
    @endif

    @if(!$tableExists || !$isManager)
    <div class="admin-card article-admin-card">
      <div class="article-admin-toolbar" style="padding: 20px; border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px;">
        <form action="{{ route('admin.articles') }}" method="GET" style="display: flex; gap: 8px; align-items: center; flex: 1; flex-wrap: wrap;">
          <input type="hidden" name="plan_year" value="{{ $planYear }}">
          <input type="text" id="article-search" placeholder="ค้นหาหัวข้อบทความ..." class="admin-input" style="flex: 1; min-width: 160px;">
        </form>
        <div class="admin-muted article-admin-toolbar__count" style="font-size: 13px; font-weight: 600;">ทั้งหมด {{ number_format($articles->total()) }} รายการ</div>
      </div>
      <div class="admin-table-wrap">
        <table class="admin-table">
        <thead>
          <tr>
            <th>รูปหน้าปก</th>
            <th>หัวข้อ</th>
            <th>สถานะ</th>
            <th>จัดการ</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($articles as $article)
            @php
              $isLotteryArticle = \App\Models\LotteryResult::isLotterySlug($article->slug);
              $lotteryIsComplete = true;
              $publishStatusLabel = 'Draft';
              $publishStatusClass = 'admin-status-pill--hold';
              $publishStatusStyle = '';
              $hasFuturePublishDate = $article->published_at && $article->published_at->gt(now('Asia/Bangkok'));
              if ($article->is_published && !$hasFuturePublishDate) {
                  $publishStatusLabel = 'Published';
                  $publishStatusClass = 'admin-status-pill--active';
              } elseif ($hasFuturePublishDate && ($article->is_published || $article->is_auto_post)) {
                  $publishStatusLabel = 'รอเผยแพร่';
                  $publishStatusClass = 'admin-status-pill--hold';
                  $publishStatusStyle = 'background: #eef6ff; color: #2563eb; border-color: #bfdbfe;';
              }
              if ($isLotteryArticle) {
                  $slugKey = strtolower(trim((string) $article->slug));
                  $lotteryResult = isset($lotteryResultsBySlug)
                      ? ($lotteryResultsBySlug[$slugKey] ?? null)
                      : \App\Models\LotteryResult::findForSlug($slugKey, false);
                  $lotteryIsComplete = $lotteryResult ? (bool) $lotteryResult->is_complete : false;
              }
              $thaiMonthsFull = [
                  1 => 'มกราคม', 2 => 'กุมภาพันธ์', 3 => 'มีนาคม', 4 => 'เมษายน',
                  5 => 'พฤษภาคม', 6 => 'มิถุนายน', 7 => 'กรกฎาคม', 8 => 'สิงหาคม',
                  9 => 'กันยายน', 10 => 'ตุลาคม', 11 => 'พฤศจิกายน', 12 => 'ธันวาคม'
              ];
            @endphp
            <tr class="article-row" data-title="{{ strtolower($article->title) }}" data-slug="{{ strtolower($article->slug) }}" data-month="{{ $article->published_at ? $thaiMonthsFull[(int)$article->published_at->timezone('Asia/Bangkok')->format('n')] : '' }}" data-year="{{ $article->published_at ? $article->published_at->timezone('Asia/Bangkok')->format('Y') : '' }}">
              <td data-label="รูปหน้าปก">
                @php
                  $thumbPath = $article->cover_image_landscape_path ?: ($article->cover_image_path ?: $article->cover_image_square_path);
                  $thumbUrl = $thumbPath ? Storage::disk('public')->url($thumbPath) : null;
                @endphp
                <div
                  class="article-cover-thumb{{ $thumbUrl ? ' article-cover-thumb--interactive' : '' }}"
                  @if($thumbUrl)
                    data-preview-src="{{ $thumbUrl }}"
                    data-preview-title="{{ $article->title }}"
                    tabindex="0"
                    aria-label="ดูตัวอย่างรูปปก: {{ $article->title }}"
                  @endif
                >
                  @if($thumbUrl)
                    <img src="{{ $thumbUrl }}" alt="{{ $article->title }}">
                  @else
                    <span class="article-cover-thumb__empty" title="ยังไม่มีรูปหน้าปก">
                      <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor" style="width:20px;height:20px;color:#94a3b8;"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 15.75l5.159-5.159a2.25 2.25 0 013.182 0l5.159 5.159m-1.5-1.5l1.409-1.409a2.25 2.25 0 013.182 0l2.909 2.909m-18 3.75h16.5a1.5 1.5 0 001.5-1.5V6a1.5 1.5 0 00-1.5-1.5H3.75A1.5 1.5 0 002.25 6v12a1.5 1.5 0 001.5 1.5zm10.5-11.25h.008v.008h-.008V8.25zm.375 0a.375.375 0 11-.75 0 .375.375 0 01.75 0z" /></svg>
                    </span>
                  @endif
                </div>
              </td>
              <td data-label="หัวข้อ">
                <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap; margin-bottom: 4px;">
                  <span style="display: inline-flex; align-items: center; padding: 2px 9px; border-radius: 999px; font-size: 11px; font-weight: 700; border: 1px solid {{ $article->isMultiCard() ? '#d8a34a' : '#cbd5e1' }}; background: {{ $article->isMultiCard() ? '#1d1816' : '#f8fafc' }}; color: {{ $article->isMultiCard() ? '#f4d38b' : '#475569' }};">{{ $article->layoutBadgeLabel() }}</span>
                  <span style="font-weight: 600; color: #1e293b;">{{ $article->title }}</span>
                </div>
                <div class="admin-muted" style="font-size: 12px;">{{ $article->slug }}</div>
                <div class="article-mobile-excerpt" style="display: none;">{{ $article->excerpt ?: \Illuminate\Support\Str::limit(strip_tags($article->sanitizedContent()), 120) }}</div>
              </td>
              <td data-label="สถานะ">
                <span class="admin-status-pill {{ $publishStatusClass }}" @if($publishStatusStyle) style="{{ $publishStatusStyle }}" @endif>{{ $publishStatusLabel }}</span>
                @if($isLotteryArticle && !$lotteryIsComplete)
                  <div style="margin-top: 4px;">
                    <span class="admin-status-pill admin-status-pill--hold" style="font-size: 10px; background: #fff7ed; color: #c2410c; border-color: #fdba74;">รอผลครบ 100%</span>
                  </div>
                @endif
                <div class="admin-muted" style="font-size: 12px; margin-top: 6px;">
                  {{ $article->published_at ? $article->published_at->timezone('Asia/Bangkok')->format('d/m/Y H:i') : '-' }}
                </div>
              </td>
              <td data-label="จัดการ" class="admin-action-cell">
                <div class="article-mobile-meta" style="display: none;">
                  <span class="admin-status-pill {{ $publishStatusClass }}" aria-label="{{ $publishStatusLabel }}" title="{{ $publishStatusLabel }}" @if($publishStatusStyle) style="{{ $publishStatusStyle }}" @endif>{{ $publishStatusLabel }}</span>
                  @if($isLotteryArticle && !$lotteryIsComplete)
                    <span class="admin-status-pill admin-status-pill--hold" style="font-size: 10px; background: #fff7ed; color: #c2410c; border-color: #fdba74;">รอผลครบ</span>
                  @endif
                  <span class="article-mobile-meta__date">{{ $article->published_at ? $article->published_at->timezone('Asia/Bangkok')->format('d M Y | H:i') : '-' }}</span>
                </div>
                @include('admin.partials.article-actions', [
                    'article' => $article,
                    'isLotteryArticle' => $isLotteryArticle,
                    'lotteryIsComplete' => $lotteryIsComplete,
                    'linkedPlan' => null,
                ])
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="4" class="admin-muted" style="text-align: center; padding: 40px;">ไม่พบรายการบทความ</td>
            </tr>
          @endforelse
          <tr id="articles-empty-row" style="display: none;">
            <td colspan="4" class="admin-muted" style="text-align: center; padding: 40px;">ไม่พบผลลัพธ์การค้นหา</td>
          </tr>
        </tbody>
        </table>
      </div>
    </div>

    @if ($articles->hasPages())
      <nav class="admin-pagination">
        @if ($articles->onFirstPage())
          <span>ก่อนหน้า</span>
        @else
          <a href="{{ $articles->previousPageUrl() }}">ก่อนหน้า</a>
        @endif

        @php
          $startPage = max(1, $articles->currentPage() - 2);
          $endPage = min($articles->lastPage(), $articles->currentPage() + 2);
        @endphp

        @for ($page = $startPage; $page <= $endPage; $page++)
          @if ($page === $articles->currentPage())
            <span class="is-active">{{ $page }}</span>
          @else
            <a href="{{ $articles->url($page) }}">{{ $page }}</a>
          @endif
        @endfor

        @if ($articles->hasMorePages())
          <a href="{{ $articles->nextPageUrl() }}">ถัดไป</a>
        @else
          <span>ถัดไป</span>
        @endif
      </nav>
    @endif
    @endif

    <div class="article-bottom-actions">
      @if(in_array(session('admin_user_role'), [\App\Models\User::ROLE_ADMIN, \App\Models\User::ROLE_MANAGER]))
        <button type="button" class="article-ai-fab" onclick="openAiPromptModal()" title="AI Prompt" style="width: 56px; height: 56px; border-radius: 20px; display: inline-flex; align-items: center; justify-content: center; background: linear-gradient(135deg, #6366f1 0%, #a855f7 100%); color: #ffffff; border: none; box-shadow: 0 10px 25px rgba(124, 58, 237, 0.3); cursor: pointer; transition: transform 0.2s; margin-right: 8px;">
          <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" style="width: 28px; height: 28px;">
            <path stroke-linecap="round" stroke-linejoin="round" d="M9.813 15.904L9 18.75l-.813-2.846a4.5 4.5 0 00-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 003.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 003.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 00-3.09 3.09zM18.259 8.715L18 9.75l-.259-1.035a3.375 3.375 0 00-2.455-2.456L14.25 6l1.036-.259a3.375 3.375 0 002.456-2.455l.259-1.036.259 1.036a3.375 3.375 0 002.455 2.456l1.036.259-1.036.259a3.375 3.375 0 00-2.456 2.456zM16.894 20.567L16.5 21.75l-.394-1.183a2.25 2.25 0 00-1.423-1.423L13.5 18.75l1.183-.394a2.25 2.25 0 001.423-1.423l.394-1.183.394 1.183a2.25 2.25 0 001.423 1.423l1.183.394-1.183.394a2.25 2.25 0 00-1.423 1.423z" />
          </svg>
        </button>
        <button type="button" class="article-import-fab" onclick="openImportModal()" title="นำเข้า JSON">
          <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.2" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" d="M17.25 6.75L22.5 12l-5.25 5.25m-10.5 0L1.5 12l5.25-5.25m7.5-3l-4.5 16.5" />
          </svg>
        </button>
      @endif
      <a href="{{ route('admin.articles.create') }}" class="article-mobile-fab">เขียนบทความ</a>
    </div>


    <script>
      document.addEventListener('DOMContentLoaded', function() {
        const monthFilter = document.getElementById('unified-month-filter');
        const yearFilter = document.getElementById('unified-year-filter');

        if (yearFilter) {
          yearFilter.addEventListener('change', function() {
            const url = new URL(window.location.href);
            url.searchParams.set('plan_year', yearFilter.value);
            if (monthFilter && monthFilter.value) {
              url.searchParams.set('month_plan', monthFilter.value);
            } else {
              url.searchParams.delete('month_plan');
            }
            window.location.href = url.toString();
          });
        }
        if (monthFilter) {
          monthFilter.addEventListener('change', function() {
            const url = new URL(window.location.href);
            if (yearFilter) {
              url.searchParams.set('plan_year', yearFilter.value);
            }
            if (monthFilter.value) {
              url.searchParams.set('month_plan', monthFilter.value);
            } else {
              url.searchParams.delete('month_plan');
            }
            window.location.href = url.toString();
          });
        }

        // Fallback search for non-manager table (when unified table is not rendered)
        if (!document.getElementById('unified-articles-table')) {
          const searchInput = document.getElementById('article-search');
          const articleRows = document.querySelectorAll('.article-row');
          const emptyRow = document.getElementById('articles-empty-row');
          const countDisplay = document.querySelector('.article-admin-toolbar__count');

          function applyFallbackFilter() {
            const searchQuery = searchInput ? searchInput.value.toLowerCase().trim() : '';
            let visibleCount = 0;
            articleRows.forEach(row => {
              const title = row.getAttribute('data-title') || '';
              const slug = row.getAttribute('data-slug') || '';
              const match = !searchQuery || title.includes(searchQuery) || slug.includes(searchQuery);
              row.style.display = match ? '' : 'none';
              if (match) visibleCount++;
            });
            if (emptyRow) {
              emptyRow.style.display = (visibleCount === 0 && articleRows.length > 0) ? '' : 'none';
            }
            if (countDisplay) {
              countDisplay.innerText = `แสดง ${visibleCount} จากทั้งหมด ${articleRows.length} รายการ`;
            }
          }

          if (searchInput) searchInput.addEventListener('input', applyFallbackFilter);
          applyFallbackFilter();
        }

        // Row action dropdowns: single-open, click-outside close, Esc close, smart flip upward near bottom
        const dropdowns = document.querySelectorAll('.row-action-dropdown');
        dropdowns.forEach(dd => {
          dd.addEventListener('toggle', function() {
            if (!dd.open) {
              dd.classList.remove('is-dropup');
              return;
            }
            dropdowns.forEach(other => {
              if (other !== dd && other.open) {
                other.removeAttribute('open');
                other.classList.remove('is-dropup');
              }
            });
            const rect = dd.getBoundingClientRect();
            const spaceBelow = window.innerHeight - rect.bottom;
            dd.classList.toggle('is-dropup', spaceBelow < 300 && rect.top > 300);
          });
        });

        document.addEventListener('click', function(e) {
          dropdowns.forEach(dd => {
            if (dd.open && !dd.contains(e.target)) {
              dd.removeAttribute('open');
              dd.classList.remove('is-dropup');
            }
          });
        });

        document.addEventListener('keydown', function(e) {
          if (e.key === 'Escape') {
            dropdowns.forEach(dd => {
              if (dd.open) {
                dd.removeAttribute('open');
                dd.classList.remove('is-dropup');
              }
            });
          }
        });
      });
    </script>

    {{-- AI Prompt Modal --}}
    <div id="ai-prompt-modal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 10001; align-items: center; justify-content: center; padding: 20px; backdrop-filter: blur(4px); -webkit-backdrop-filter: blur(4px);">
        <div style="background: white; width: 100%; max-width: 500px; border-radius: 24px; overflow: hidden; box-shadow: 0 20px 50px rgba(0,0,0,0.2);">
            <div style="padding: 24px; border-bottom: 1px solid #f1f5f9; display: flex; justify-content: space-between; align-items: center; background: linear-gradient(to right, #f8fafc, #ffffff);">
                <div style="display: flex; align-items: center; gap: 12px;">
                    <div style="width: 40px; height: 40px; border-radius: 12px; background: linear-gradient(135deg, #6366f1 0%, #a855f7 100%); display: flex; align-items: center; justify-content: center; color: white;">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" style="width: 24px; height: 24px;">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9.813 15.904L9 18.75l-.813-2.846a4.5 4.5 0 00-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 003.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 003.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 00-3.09 3.09zM18.259 8.715L18 9.75l-.259-1.035a3.375 3.375 0 00-2.455-2.456L14.25 6l1.036-.259a3.375 3.375 0 002.456-2.455l.259-1.036.259 1.036a3.375 3.375 0 002.455 2.456l1.036.259-1.036.259a3.375 3.375 0 00-2.456 2.456zM16.894 20.567L16.5 21.75l-.394-1.183a2.25 2.25 0 00-1.423-1.423L13.5 18.75l1.183-.394a2.25 2.25 0 001.423-1.423l.394-1.183.394 1.183a2.25 2.25 0 001.423 1.423l1.183.394-1.183.394a2.25 2.25 0 00-1.423 1.423z" />
                        </svg>
                    </div>
                    <h3 style="margin: 0; font-size: 20px; font-weight: 800; color: #1e293b; font-family: 'Kanit', sans-serif;">AI Prompt Generator</h3>
                </div>
                <button type="button" onclick="closeAiPromptModal()" style="background: #f1f5f9; border: none; width: 32px; height: 32px; border-radius: 50%; display: flex; align-items: center; justify-content: center; cursor: pointer; color: #64748b; transition: all 0.2s;">&times;</button>
            </div>
            <div style="padding: 24px;">
                <label style="display: block; margin-bottom: 8px; font-weight: 700; color: #475569; font-size: 15px;">หัวข้อบทความที่ต้องการ</label>
                <input type="text" id="ai-subject" class="admin-input" style="width: 100%; border-radius: 12px; padding: 12px 16px; border: 2px solid #e2e8f0; font-size: 16px; margin-bottom: 24px;" placeholder="เช่น ใครสวยที่สุดในปฐพี..." onkeypress="if(event.key === 'Enter') copyAiPrompt('short')">
                
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
                    <button type="button" onclick="copyAiPrompt('short')" style="background: #ffffff; color: #4f46e5; border: 2px solid #e0e7ff; padding: 16px; border-radius: 16px; font-weight: 700; cursor: pointer; transition: all 0.2s; display: flex; flex-direction: column; align-items: center; gap: 8px;" onmouseover="this.style.background='#f5f7ff'" onmouseout="this.style.background='#ffffff'">
                        <span style="font-size: 14px; opacity: 0.8;">แบบที่ 1</span>
                        <span style="font-size: 16px;">บทความสั้น</span>
                    </button>
                    <button type="button" onclick="copyAiPrompt('long')" style="background: #4f46e5; color: #ffffff; border: 2px solid #4f46e5; padding: 16px; border-radius: 16px; font-weight: 700; cursor: pointer; transition: all 0.2s; display: flex; flex-direction: column; align-items: center; gap: 8px; box-shadow: 0 4px 12px rgba(79, 70, 229, 0.2);" onmouseover="this.style.transform='translateY(-2px)'" onmouseout="this.style.transform='translateY(0)'">
                        <span style="font-size: 14px; opacity: 0.9;">แบบที่ 2</span>
                        <span style="font-size: 16px;">บทความยาว (1000+ คำ)</span>
                    </button>
                </div>
                <p id="copy-status" style="text-align: center; margin-top: 20px; font-size: 14px; font-weight: 600; color: #10b981; display: none;">✓ คัดลอก Prompt เรียบร้อยแล้ว!</p>
            </div>
            <div style="padding: 16px 24px; background: #f8fafc; border-top: 1px solid #f1f5f9; color: #94a3b8; font-size: 12px; text-align: center;">
                ก๊อปปี้แล้วเอาไปวางใน ChatGPT หรือ Claude ได้เลย
            </div>
        </div>
    </div>

    {{-- Article Plan Modal --}}
    <div id="plan-modal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 10000; align-items: center; justify-content: center; padding: 20px; backdrop-filter: blur(4px); -webkit-backdrop-filter: blur(4px);">
        <div style="background: white; width: 100%; max-width: 500px; border-radius: 24px; overflow: hidden; box-shadow: 0 20px 50px rgba(0,0,0,0.2);">
            <div style="padding: 24px; border-bottom: 1px solid #f1f5f9; display: flex; justify-content: space-between; align-items: center;">
                <h3 id="plan-modal-title" style="margin: 0; font-size: 20px; font-weight: 800; color: #1e293b;">เพิ่มแผนการเผยแพร่</h3>
                <button type="button" onclick="closePlanModal()" style="background: #f1f5f9; border: none; width: 32px; height: 32px; border-radius: 50%; display: flex; align-items: center; justify-content: center; cursor: pointer; color: #64748b;">&times;</button>
            </div>
            <form id="plan-form" action="" method="POST">
                @csrf
                <input type="hidden" id="plan-method" name="_method" value="POST">
                <input type="hidden" id="plan-id" name="id" value="">
                <div style="padding: 24px;">
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 15px;">
                        <div>
                            <label style="display: block; margin-bottom: 6px; font-weight: 700; color: #475569; font-size: 14px;">วันที่</label>
                            <input type="date" id="plan-date" name="publish_date" class="admin-input" style="width: 100%; font-size: 16px;" required>
                        </div>
                        <div>
                            <label style="display: block; margin-bottom: 6px; font-weight: 700; color: #475569; font-size: 14px;">เวลา</label>
                            <input type="text" id="plan-time" name="publish_time" class="admin-input" style="width: 100%; font-size: 16px;" placeholder="09:00" required>
                        </div>
                    </div>
                    <div style="margin-bottom: 15px;">
                        <label style="display: block; margin-bottom: 6px; font-weight: 700; color: #475569; font-size: 14px;">ประเภท</label>
                        <select id="plan-type" name="type" class="admin-input" style="width: 100%; font-size: 16px;">
                            <option value="วันสำคัญ">วันสำคัญ</option>
                            <option value="หวย">หวย</option>
                            <option value="Evergreen">Evergreen</option>
                            <option value="วันมู">วันมู</option>
                            <option value="บทวิเคราะห์">บทวิเคราะห์</option>
                            <option value="กระแสวันนี้">กระแสวันนี้</option>
                        </select>
                    </div>
                    <div style="margin-bottom: 15px;">
                        <label style="display: block; margin-bottom: 6px; font-weight: 700; color: #475569; font-size: 14px;">หัวข้อ</label>
                        <input type="text" id="plan-topic" name="topic" class="admin-input" style="width: 100%; font-size: 16px;" placeholder="เช่น วันพืชมงคล..." required>
                    </div>
                    <div style="display: flex; align-items: center; gap: 10px;">
                        <input type="checkbox" id="plan-lottery" name="is_lottery" value="1" style="width: 18px; height: 18px;">
                        <label for="plan-lottery" style="font-weight: 700; color: #475569; font-size: 14px;">เป็นคอนเทนต์หวย (เพื่อตรวจสอบ Slug อัตโนมัติ)</label>
                    </div>
                </div>
                <div style="padding: 20px 24px; background: #f8fafc; border-top: 1px solid #f1f5f9; display: flex; justify-content: flex-end; gap: 12px;">
                    <button type="button" onclick="closePlanModal()" class="admin-button admin-button--muted" style="border-radius: 12px; font-weight: 700;">ยกเลิก</button>
                    <button type="submit" class="admin-button" style="background: #7c3aed; border-color: #7c3aed; border-radius: 12px; font-weight: 700; padding-left: 24px; padding-right: 24px;">บันทึก</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Import JSON Modal --}}
    <div id="import-modal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 10000; align-items: center; justify-content: center; padding: 20px; backdrop-filter: blur(4px); -webkit-backdrop-filter: blur(4px);">
        <div style="background: white; width: 100%; max-width: 600px; border-radius: 24px; overflow: hidden; box-shadow: 0 20px 50px rgba(0,0,0,0.2);">
            <div style="padding: 24px; border-bottom: 1px solid #f1f5f9; display: flex; justify-content: space-between; align-items: center;">
                <h3 style="margin: 0; font-size: 20px; font-weight: 800; color: #1e293b;">นำเข้าบทความด้วย JSON</h3>
                <button type="button" onclick="closeImportModal()" style="background: #f1f5f9; border: none; width: 32px; height: 32px; border-radius: 50%; display: flex; align-items: center; justify-content: center; cursor: pointer; color: #64748b;">&times;</button>
            </div>
            <form action="{{ route('admin.articles.import-json') }}" method="POST">
                @csrf
                <div style="padding: 24px;">
                    <p style="margin-top: 0; margin-bottom: 15px; color: #64748b; font-size: 14px; font-weight: 500;">วางข้อมูล JSON ของบทความที่นี่ (สามารถใส่เป็นชิ้นเดียว หรือเป็น Array ของหลายบทความได้)</p>
                    <textarea name="json_data" class="admin-input" style="width: 100%; height: 300px; font-family: 'JetBrains Mono', monospace; font-size: 16px; padding: 15px; border-radius: 16px; border: 2px solid #e2e8f0;" placeholder='[
  {
    "title": "หัวข้อบทความ",
    "content": "<p>เนื้อหาบทความ</p>",
    "is_published": true
  }
]' required></textarea>
                </div>
                <div style="padding: 20px 24px; background: #f8fafc; border-top: 1px solid #f1f5f9; display: flex; justify-content: flex-end; gap: 12px;">
                    <button type="button" onclick="closeImportModal()" class="admin-button admin-button--muted" style="border-radius: 12px; font-weight: 700;">ยกเลิก</button>
                    <button type="submit" class="admin-button" style="background: #7c3aed; border-color: #7c3aed; border-radius: 12px; font-weight: 700; padding-left: 24px; padding-right: 24px;">ยืนยันการนำเข้า</button>
                </div>
            </form>
        </div>
    </div>
  {{-- Share Confirmation Modal (Facebook Page & LINE Official Broadcast) --}}
  <div id="share-confirmation-modal" style="display: none; position: fixed; inset: 0; z-index: 2500; background: rgba(15, 23, 42, 0.55); align-items: center; justify-content: center; padding: 16px;">
    <div style="background: #ffffff; border-radius: 14px; padding: 24px; box-shadow: 0 20px 50px rgba(15, 23, 42, 0.28); width: min(460px, 100%); box-sizing: border-box;">
      <h2 id="share-confirm-heading" style="margin: 0 0 10px; font-size: 18px; font-weight: 700; color: #0f172a;">⚠️ ยืนยันการแชร์บทความ</h2>
      <p id="share-confirm-article-title" style="margin: 0 0 12px; padding: 10px 12px; background: #f8fafc; border-left: 4px solid #1877F2; border-radius: 6px; color: #1e293b; font-size: 14px; font-weight: 600;"></p>
      <p id="share-confirm-warning" style="margin: 0 0 14px; color: #dc2626; font-size: 13px; font-weight: 600; line-height: 1.5;"></p>
      <label for="share-confirm-input" style="display: block; margin: 0 0 8px; color: #0f172a; font-size: 13px; font-weight: 600;">
        พิมพ์ <code style="background: #f1f5f9; padding: 2px 6px; border-radius: 4px; color: #dc2626; font-family: monospace;">confirm</code> เพื่อยืนยัน:
      </label>
      <input
        type="text"
        id="share-confirm-input"
        placeholder="พิมพ์ confirm"
        autocomplete="off"
        style="width: 100%; padding: 10px 12px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 14px; box-sizing: border-box; margin-bottom: 16px;"
      >
      <div style="display: flex; gap: 8px; justify-content: flex-end;">
        <button type="button" id="share-confirm-cancel-btn" class="admin-button admin-button--ghost">ยกเลิก</button>
        <button type="button" id="share-confirm-submit-btn" class="admin-button" style="background: #1877F2; color: #fff; border-color: #1877F2; opacity: 0.5; cursor: not-allowed;" disabled>ยืนยันการแชร์</button>
      </div>
    </div>
  </div>

  {{-- Hidden elements for canvas rendering --}}
  <div id="render-overlay" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.75); z-index:9999; align-items:center; justify-content:center; flex-direction:column; gap:16px;">
    <p id="render-status" style="color:#fff; font-size:18px; font-weight:600;"></p>
  </div>
  <canvas id="render-canvas" style="display:none;"></canvas>
@endsection

@push('scripts')
  <script src="https://cdn.jsdelivr.net/npm/canvg@3.0.10/lib/umd.js"></script>

    <script>
    (function() {
        // --- ส่วนควบคุมการแสดงผลและพื้นที่วาดรูป ---
        const overlay = document.getElementById('render-overlay'); // หน้าจอสีดำตอนกำลังวาดรูป
        const status = document.getElementById('render-status');   // ข้อความสถานะการวาด
        const canvas = document.getElementById('render-canvas');   // พื้นที่วาดรูป (ซ่อนไว้)
        const ctx = canvas.getContext('2d');

        /**
         * ฟังก์ชันกลางสำหรับวาดรูปพรีเมียมและอัปโหลดขึ้น Server
         * คืนค่าเป็นข้อมูลรูปภาพที่อัปโหลดเสร็จแล้ว
         */
        async function renderAndUploadPremiumImage(imagePath, uploadUrl, loadingText, reportUrl, type = 'square', canvasW = 1200, canvasH = 1200) {
            if (!imagePath) {
                return null;
            }

            // 1. เตรียม URL รูปวาดผ่าน Proxy
            const svgPath = imagePath.replace(/\.(png|jpg|jpeg|webp)$/i, '.svg');
            const svgUrl = `{{ route('admin.articles.get-svg-proxy') }}?path=${encodeURIComponent(svgPath)}`;

            if (!svgUrl || !svgUrl.toLowerCase().includes('.svg')) {
                return null; // ถ้าไม่มีไฟล์รูปวาด ให้ระบบเดิมทำงานต่อ
            }

            const canvgObj = window.canvg || window.Canvg;
            if (!canvgObj) {
                alert('ระบบวาดรูปยังไม่พร้อม กรุณารอ 2 วินาทีแล้วลองใหม่ครับ');
                return null;
            }

            overlay.style.display = 'flex';
            status.innerText = loadingText;

            try {
                // 2. ดึงและแปลงฟอนต์
                const fontRes = await fetch('/fonts/Kanit-700.ttf');
                const fontBlob = await fontRes.blob();
                const fontBase64 = await new Promise((resolve) => {
                    const reader = new FileReader();
                    reader.onloadend = () => resolve(reader.result);
                    reader.readAsDataURL(fontBlob);
                });

                // 3. ดึงโค้ดรูปวาด
                const response = await fetch(svgUrl);
                if (!response.ok) throw new Error('ไม่สามารถดึงข้อมูลรูปภาพจาก Server ได้ (SVG Not Found)');
                let svgText = await response.text();

                // 4. ฉีดฟอนต์ (รองรับทั้งชื่อ Kanit และ KanitCustom)
                const fontStyle = `<style>@font-face { font-family: 'Kanit'; src: url("${fontBase64}"); font-weight: 700; } @font-face { font-family: 'KanitCustom'; src: url("${fontBase64}"); font-weight: 700; }</style>`;
                svgText = svgText.replace('<defs>', `<defs>${fontStyle}`);

                canvas.width = canvasW;
                canvas.height = canvasH;
                ctx.fillStyle = "black";
                ctx.fillRect(0, 0, canvasW, canvasH);

                // 5. เริ่มการวาดรูป
                if (typeof canvgObj === 'function') {
                    await canvgObj(canvas, svgText);
                } else if (canvgObj.Canvg && typeof canvgObj.Canvg.fromString === 'function') {
                    const v = await canvgObj.Canvg.fromString(ctx, svgText);
                    await v.render();
                } else {
                    const v = await canvgObj.fromString(ctx, svgText);
                    await v.render();
                }

                // 6. แปลงเป็น PNG และอัปโหลด
                const pngData = canvas.toDataURL('image/png', 0.9);
                status.innerText = 'กำลังบันทึกรูปพรีเมียม...';

                const uploadRes = await fetch(uploadUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: JSON.stringify({ image: pngData, type })
                });

                const uploadJson = await uploadRes.json();
                if (!uploadJson.success) throw new Error(uploadJson.error || 'Upload failed');

                return uploadJson;

            } catch (err) {
                handleRenderError(err, overlay, reportUrl);
                return null;
            }
        }

        // --- Modal ยืนยันพิมพ์ "confirm" ก่อนแชร์ไป Facebook Page / LINE Official ---
        const shareConfirmModal = document.getElementById('share-confirmation-modal');
        const shareConfirmHeading = document.getElementById('share-confirm-heading');
        const shareConfirmArticleTitle = document.getElementById('share-confirm-article-title');
        const shareConfirmWarning = document.getElementById('share-confirm-warning');
        const shareConfirmInput = document.getElementById('share-confirm-input');
        const shareConfirmCancelBtn = document.getElementById('share-confirm-cancel-btn');
        const shareConfirmSubmitBtn = document.getElementById('share-confirm-submit-btn');
        let shareConfirmResolver = null;

        function closeShareConfirmModal(confirmed) {
            if (shareConfirmModal) {
                shareConfirmModal.style.display = 'none';
            }
            document.body.style.overflow = 'auto';
            const resolver = shareConfirmResolver;
            shareConfirmResolver = null;
            if (resolver) {
                resolver(Boolean(confirmed));
            }
        }

        function syncShareConfirmButtonState() {
            if (!shareConfirmInput || !shareConfirmSubmitBtn) return;
            const isMatch = shareConfirmInput.value.trim().toLowerCase() === 'confirm';
            shareConfirmSubmitBtn.disabled = !isMatch;
            shareConfirmSubmitBtn.style.opacity = isMatch ? '1' : '0.5';
            shareConfirmSubmitBtn.style.cursor = isMatch ? 'pointer' : 'not-allowed';
        }

        if (shareConfirmInput) {
            shareConfirmInput.addEventListener('input', syncShareConfirmButtonState);
            shareConfirmInput.addEventListener('keydown', function(event) {
                if (event.key === 'Enter' && shareConfirmInput.value.trim().toLowerCase() === 'confirm') {
                    event.preventDefault();
                    closeShareConfirmModal(true);
                } else if (event.key === 'Escape') {
                    event.preventDefault();
                    closeShareConfirmModal(false);
                }
            });
        }

        if (shareConfirmCancelBtn) {
            shareConfirmCancelBtn.addEventListener('click', function() {
                closeShareConfirmModal(false);
            });
        }

        if (shareConfirmSubmitBtn) {
            shareConfirmSubmitBtn.addEventListener('click', function() {
                if (shareConfirmInput && shareConfirmInput.value.trim().toLowerCase() === 'confirm') {
                    closeShareConfirmModal(true);
                }
            });
        }

        if (shareConfirmModal) {
            shareConfirmModal.addEventListener('click', function(event) {
                if (event.target === shareConfirmModal) {
                    closeShareConfirmModal(false);
                }
            });
        }

        window.requestShareConfirm = function(channelLabel, articleTitle, warningText) {
            if (!shareConfirmModal || !shareConfirmInput) {
                const typed = window.prompt(`พิมพ์ confirm เพื่อยืนยันการแชร์ไปที่ ${channelLabel}`);
                return Promise.resolve((typed || '').trim().toLowerCase() === 'confirm');
            }

            if (shareConfirmResolver) {
                closeShareConfirmModal(false);
            }

            shareConfirmHeading.textContent = `⚠️ ยืนยันการแชร์ไปที่ ${channelLabel}`;
            shareConfirmArticleTitle.textContent = articleTitle || 'บทความนี้';
            shareConfirmWarning.textContent = warningText || '';
            shareConfirmInput.value = '';
            syncShareConfirmButtonState();

            shareConfirmModal.style.display = 'flex';
            document.body.style.overflow = 'hidden';
            setTimeout(() => shareConfirmInput.focus(), 20);

            return new Promise((resolve) => {
                shareConfirmResolver = resolve;
            });
        };

        window.handleShareConfirmSubmit = function(event, form) {
            event.preventDefault();
            const channel = form.dataset.confirmChannel || 'Social Media';
            const title = form.dataset.confirmTitle || '';
            const warning = form.dataset.confirmWarning || '';

            window.requestShareConfirm(channel, title, warning).then((confirmed) => {
                if (!confirmed) {
                    return;
                }

                let confirmInput = form.querySelector('input[name="confirmation"]');
                if (!confirmInput) {
                    confirmInput = document.createElement('input');
                    confirmInput.type = 'hidden';
                    confirmInput.name = 'confirmation';
                    form.appendChild(confirmInput);
                }
                confirmInput.value = 'confirm';
                form.submit();
            });

            return false;
        };

        /**
         * ฟังก์ชันแปลงรูปและแชร์ไป Facebook Page
         * squarePath = cover_image_square_path, landscapePath = cover_image_landscape_path
         */
        window.renderAndShareSocial = async function(button, articleId, squarePath, landscapePath, uploadUrl, reportUrl, isComplete = 1) {
            // ตรวจสอบกรณีเป็นหวยแต่ยังออกไม่ครบ
            if (isComplete === 0) {
                alert('⚠️ หวยงวดนี้ยังออกไม่ครบ 100% กรุณารอให้ระบบอัปเดตผลรางวัลให้ครบถ้วนก่อนจึงจะแชร์ได้ครับ');
                return;
            }

            const form = document.getElementById('share-social-form-' + articleId);
            const imageInput = document.getElementById('share-social-image-' + articleId);
            const articleTitle = button?.dataset?.articleTitle || '';

            const confirmed = await window.requestShareConfirm(
                'Facebook Page',
                articleTitle,
                'ระบบจะแปลงรูปผลหวยเป็น PNG และโพสต์สาธารณะไปยัง Facebook Page ทันที'
            );
            if (!confirmed) {
                return;
            }

            if (form) {
                let confirmInput = form.querySelector('input[name="confirmation"]');
                if (!confirmInput) {
                    confirmInput = document.createElement('input');
                    confirmInput.type = 'hidden';
                    confirmInput.name = 'confirmation';
                    form.appendChild(confirmInput);
                }
                confirmInput.value = 'confirm';
            }

            button.disabled = true;
            const originalText = button.innerText;
            button.innerText = 'กำลังทำงาน...';

            try {
                const facebookImagePath = landscapePath || squarePath;
                const facebookImageType = landscapePath ? 'landscape' : 'square';
                const facebookImageWidth = landscapePath ? 1200 : 1200;
                const facebookImageHeight = landscapePath ? 630 : 1200;

                if (facebookImagePath && facebookImagePath.toLowerCase().endsWith('.svg')) {
                    const result = await renderAndUploadPremiumImage(
                        facebookImagePath,
                        uploadUrl,
                        landscapePath ? 'กำลังแปลงรูป Landscape (1200×630)...' : 'กำลังแปลงรูปและเตรียมแชร์ Facebook...',
                        reportUrl,
                        facebookImageType,
                        facebookImageWidth,
                        facebookImageHeight
                    );
                    if (result) {
                        imageInput.value = result.path;
                    } else {
                        button.disabled = false;
                        button.innerText = originalText;
                        return;
                    }
                } else {
                    imageInput.value = facebookImagePath;
                }

                status.innerText = 'สำเร็จ! กำลังแชร์ไปที่ Facebook...';
                setTimeout(() => form.submit(), 1000);
            } catch (err) {
                console.error('Share social error:', err);
                button.disabled = false;
                button.innerText = originalText;
                alert('แชร์ไม่สำเร็จ: ' + (err.message || err));
            }
        };

        /**
         * ฟังก์ชันแชร์ไป Facebook (คงไว้สำหรับลิงก์เก่าหรือ auto flow เดิม)
         */
        window.shareToFb = async function(button, articleId, imagePath, uploadUrl, reportUrl) {
            const form = document.getElementById('share-fb-form-' + articleId);
            const imageInput = document.getElementById('share-fb-image-' + articleId);

            if (!form || !imageInput) {
                return window.renderAndShareSocial(button, articleId, imagePath, uploadUrl, reportUrl);
            }
            
            // ตรวจสอบว่าเป็นบทความทั่วไปหรือไม่ (ถ้าไม่ใช่ .svg แสดงว่าเป็นรูปปกติ)
            if (imagePath && !imagePath.toLowerCase().endsWith('.svg')) {
                console.log('Standard article detected, sharing directly without rendering.');
                imageInput.value = imagePath;
                form.submit();
                return;
            }

            const result = await renderAndUploadPremiumImage(imagePath, uploadUrl, 'กำลังเตรียมรูปภาพสำหรับ Facebook...', reportUrl, 'square');
            
            if (result) {
                imageInput.value = result.path;
                status.innerText = 'สำเร็จ! กำลังไปที่ Facebook...';
                setTimeout(() => form.submit(), 1000);
            } else {
                // สำหรับ Facebook หากพรีเมียมขัดข้อง เราจะไม่แชร์ต่อตามความต้องการของ USER
                console.log('Premium rendering failed, aborting FB share per user request.');
            }
        };

        /**
         * ฟังก์ชันแชร์ไป LINE (เรียกใช้ตัวกลาง)
         */
        window.shareToLine = async function(button, articleId, imagePath, uploadUrl, reportUrl, prefix = 'share') {
            const form = document.getElementById(prefix + '-line-form-' + articleId);
            const imageInput = document.getElementById(prefix + '-line-image-' + articleId);

            if (!form || !imageInput) {
                return window.renderAndShareSocial(button, articleId, imagePath, uploadUrl, reportUrl);
            }
            
            // For broadcast, we show typed confirmation before rendering
            if (prefix === 'broadcast') {
                const confirmed = await window.requestShareConfirm(
                    'LINE Official (Broadcast ผู้ติดตามทั้งหมด)',
                    button?.dataset?.articleTitle || '',
                    'ข้อความจะถูกส่งหาผู้ติดตาม LINE Official ทุกคนทันที และไม่สามารถดึงข้อความกลับได้'
                );
                if (!confirmed) {
                    return;
                }
                let confirmInput = form.querySelector('input[name="confirmation"]');
                if (!confirmInput) {
                    confirmInput = document.createElement('input');
                    confirmInput.type = 'hidden';
                    confirmInput.name = 'confirmation';
                    form.appendChild(confirmInput);
                }
                confirmInput.value = 'confirm';
            }

            // ตรวจสอบว่าเป็นบทความทั่วไปหรือไม่
            if (imagePath && !imagePath.toLowerCase().endsWith('.svg')) {
                console.log('Standard article detected, sharing to LINE directly.');
                imageInput.value = imagePath;
                form.submit();
                return;
            }
            
            const result = await renderAndUploadPremiumImage(imagePath, uploadUrl, 'กำลังเตรียมรูปภาพสำหรับ LINE...', reportUrl, 'square');
            
            if (result) {
                imageInput.value = result.path;
                status.innerText = 'สำเร็จ! กำลังส่งเข้า LINE...';
                setTimeout(() => form.submit(), 1000);
            } else {
                form.submit(); // สำหรับ LINE ให้ส่งแบบธรรมดาแทนเพื่อความต่อเนื่อง
            }
        };

        /**
         * ฟังก์ชันจัดการเมื่อการวาดรูปขัดข้อง
         */
        function handleRenderError(err, overlay, reportUrl) {
            console.error('Render error:', err);
            overlay.style.display = 'none';
            alert('การวาดรูปขัดข้อง ระบบจะส่งข้อมูลแบบปกติให้แทนครับ');
            
            if (reportUrl) {
                fetch(reportUrl, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                    body: JSON.stringify({ error: err.message, stack: err.stack })
                });
            }
        }

        /**
         * ระบบ Auto-Trigger: ตรวจสอบคำสั่งจาก URL เพื่อกดปุ่มแชร์อัตโนมัติ
         * ตัวอย่างลิงก์: .../admin/articles?auto_share=fb&article_id=123
         */
        window.addEventListener('load', () => {
            const urlParams = new URLSearchParams(window.location.search);
            const autoShare = urlParams.get('auto_share'); // 'fb' หรือ 'line'
            const articleId = urlParams.get('article_id');

            if (autoShare && articleId) {
                const buttonId = `btn-share-social-${articleId}`;
                const button = document.getElementById(buttonId);
                
                if (button) {
                    console.log(`Auto-triggering ${autoShare} share for article ${articleId}`);
                    // หน่วงเวลาเล็กน้อยเพื่อให้ระบบ Canvg พร้อมทำงาน
                    setTimeout(() => button.click(), 1500);
                }
            }
        });
    })();


    function openAiPromptModal() {
        document.getElementById('ai-prompt-modal').style.display = 'flex';
        document.getElementById('ai-subject').focus();
        document.body.style.overflow = 'hidden';
    }

    function closeAiPromptModal() {
        document.getElementById('ai-prompt-modal').style.display = 'none';
        document.body.style.overflow = 'auto';
    }

    function copyAiPrompt(type) {
        const subject = document.getElementById('ai-subject').value || '.....................';
        const now = new Date();
        const formattedDate = now.getFullYear() + '-' + 
                            String(now.getMonth() + 1).padStart(2, '0') + '-' + 
                            String(now.getDate()).padStart(2, '0') + ' 09:00:00';
        
        const constraints = type === 'long' 
            ? 'CONTENT_MUST_BE_1000_WORDS_MINIMUM | NO_YEAR_IN_SLUG | HTML_FORMAT_ONLY'
            : 'NO_YEAR_IN_SLUG | HTML_FORMAT_ONLY';

        const promptTemplate = `ช่วยเขียนบทความเกี่ยวกับ ${subject} หาจากแหล่งข้อมูลที่น่าเชื่อถือเท่านั้น ใน Format [
  {
   "_constraints": "${constraints}",
    "title": "พาดหัวที่ดึงดูดใจ (ใส่ปี พ.ศ. ได้)",
    "slug": "url-slug-no-year",
    "excerpt": "คำเกริ่นนำสั้นๆ",
    "content": "เนื้อหา HTML (ใช้ <h2>, <h3>, <p>, <ul>, <li>)",
    "meta_description": "สรุปเนื้อหาสำหรับ Google Search (120-155 characters)",
    "keywords": "Focus Keyword หลัก 5 คำ",
    "lsi_keywords": "ใส่ LSI Keywords คั่นด้วยจุลภาค 10 คำ" ,
    "is_published": false,
    "published_at": "${formattedDate}",
    "is_auto_post": true,
    "image_guidelines": {
      "landscape_prompt": "Prompt สำหรับรูปที่ relate กับรูป 16:9",
      "square_prompt": "Prompt สำหรับรูปที่ relate กับรูป 16:9"
    }
  }
]`;

        navigator.clipboard.writeText(promptTemplate).then(() => {
            const status = document.getElementById('copy-status');
            status.style.display = 'block';
            setTimeout(() => {
                status.style.display = 'none';
                closeAiPromptModal();
            }, 1500);
        });
    }

    function openImportModal() {
        document.getElementById('import-modal').style.display = 'flex';
        document.body.style.overflow = 'hidden';
    }

    function closeImportModal() {
        document.getElementById('import-modal').style.display = 'none';
        document.body.style.overflow = 'auto';
    }

    function openAddPlanModal() {
        document.getElementById('plan-modal-title').innerText = 'เพิ่มแผนการเผยแพร่';
        document.getElementById('plan-method').value = 'POST';
        document.getElementById('plan-form').action = "{{ route('admin.article-plans.store') }}";
        document.getElementById('plan-id').value = '';
        document.getElementById('plan-date').value = '';
        document.getElementById('plan-time').value = '09:00';
        document.getElementById('plan-type').value = 'วันสำคัญ';
        document.getElementById('plan-topic').value = '';
        document.getElementById('plan-lottery').checked = false;
        
        document.getElementById('plan-modal').style.display = 'flex';
        document.body.style.overflow = 'hidden';
    }

    function openEditPlanModal(item) {
        document.getElementById('plan-modal-title').innerText = 'แก้ไขแผนการเผยแพร่';
        document.getElementById('plan-method').value = 'PUT';
        document.getElementById('plan-form').action = "/admin/article-plans/" + item.id;
        document.getElementById('plan-id').value = item.id;
        document.getElementById('plan-date').value = item.publish_date.split('T')[0];
        document.getElementById('plan-time').value = item.publish_time;
        document.getElementById('plan-type').value = item.type;
        document.getElementById('plan-topic').value = item.topic;
        document.getElementById('plan-lottery').checked = !!item.is_lottery;
        
        document.getElementById('plan-modal').style.display = 'flex';
        document.body.style.overflow = 'hidden';
    }

    function closePlanModal() {
        document.getElementById('plan-modal').style.display = 'none';
        document.body.style.overflow = 'auto';
    }
  </script>
  <div id="article-cover-hover-preview" class="article-cover-hover-preview" aria-hidden="true">
    <img id="article-cover-hover-preview-img" src="" alt="">
    <div id="article-cover-hover-preview-caption" class="article-cover-hover-preview__caption"></div>
  </div>
  <script>
    (() => {
        const preview = document.getElementById('article-cover-hover-preview');
        const previewImg = document.getElementById('article-cover-hover-preview-img');
        const previewCaption = document.getElementById('article-cover-hover-preview-caption');
        if (!preview || !previewImg) return;

        let activeTarget = null;

        const positionPreview = (target) => {
            if (!target) return;
            const rect = target.getBoundingClientRect();
            const margin = 16;
            const gap = 14;
            const previewW = preview.offsetWidth || 400;
            const previewH = preview.offsetHeight || 280;

            let left = rect.right + gap;
            if (left + previewW > window.innerWidth - margin) {
                left = Math.max(margin, rect.left - previewW - gap);
            }

            let top = rect.top + (rect.height - previewH) / 2;
            const maxTop = Math.max(margin, window.innerHeight - previewH - margin);
            top = Math.min(Math.max(margin, top), maxTop);

            preview.style.left = `${Math.round(left)}px`;
            preview.style.top = `${Math.round(top)}px`;
        };

        const showPreview = (target) => {
            const src = target.getAttribute('data-preview-src');
            if (!src) return;
            activeTarget = target;
            if (previewImg.getAttribute('src') !== src) {
                previewImg.setAttribute('src', src);
            }
            const title = target.getAttribute('data-preview-title') || '';
            previewImg.setAttribute('alt', title);
            if (previewCaption) {
                previewCaption.textContent = title;
                previewCaption.style.display = title ? 'block' : 'none';
            }
            positionPreview(target);
            preview.classList.add('is-visible');
            preview.setAttribute('aria-hidden', 'false');
        };

        const hidePreview = () => {
            activeTarget = null;
            preview.classList.remove('is-visible');
            preview.setAttribute('aria-hidden', 'true');
        };

        previewImg.addEventListener('load', () => {
            if (activeTarget) {
                positionPreview(activeTarget);
            }
        });

        document.querySelectorAll('.article-cover-thumb[data-preview-src]').forEach((thumb) => {
            thumb.addEventListener('mouseenter', () => showPreview(thumb));
            thumb.addEventListener('mouseleave', hidePreview);
            thumb.addEventListener('focus', () => showPreview(thumb));
            thumb.addEventListener('blur', hidePreview);
        });

        window.addEventListener('scroll', hidePreview, true);
        window.addEventListener('resize', () => {
            if (activeTarget) positionPreview(activeTarget);
        });
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') hidePreview();
        });
    })();
  </script>
  <script src="{{ asset('js/planning-calendar.js') }}?v={{ filemtime(public_path('js/planning-calendar.js')) }}"></script>
  <script>
    document.getElementById('planning-modal-close-btn')?.addEventListener('click', function() {
      if (window.planningInterface) window.planningInterface.closeModal();
    });
  </script>
@endpush
