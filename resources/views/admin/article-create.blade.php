@extends('layouts.admin')

@section('title', 'Supernumber Admin | สร้างบทความใหม่')

@section('content')

  <style>
    /* Premium Obsidian & Gold Redesign for Create Article Page */
    .admin-card {
        background: #ffffff !important;
        border: 1px solid rgba(216, 163, 74, 0.16) !important;
        border-radius: 16px !important;
        box-shadow: 0 10px 30px rgba(70, 55, 43, 0.05) !important;
        padding: 28px !important;
    }
    .admin-field label {
        color: #4b382a !important; /* Elegant warm brown */
        font-weight: 700 !important;
        font-size: 14px !important;
        letter-spacing: 0.02em !important;
        margin-bottom: 6px !important;
    }
    .admin-input, .admin-select {
        border: 1.5px solid rgba(216, 163, 74, 0.25) !important;
        border-radius: 10px !important;
        transition: all 0.25s ease !important;
        font-size: 15px !important;
        color: #1e1915 !important;
        background: #fff !important;
        outline: none !important;
    }
    .admin-input:focus, .admin-select:focus {
        border-color: #d8a34a !important;
        box-shadow: 0 0 0 4px rgba(216, 163, 74, 0.12) !important;
        background: #fdfbf7 !important;
    }
    
    /* Rich Text Editor Premium Theme */
    .admin-rte {
        border: 1.5px solid rgba(216, 163, 74, 0.3) !important;
        border-radius: 12px !important;
        overflow: hidden !important;
        box-shadow: inset 0 2px 4px rgba(0,0,0,0.02) !important;
        background: #fff !important;
        transition: border-color 0.25s ease !important;
    }
    .admin-rte:focus-within {
        border-color: #d8a34a !important;
        box-shadow: 0 0 0 4px rgba(216, 163, 74, 0.12) !important;
    }
    .admin-rte__toolbar {
        background: #fdfbf7 !important;
        border-bottom: 1.5px solid rgba(216, 163, 74, 0.2) !important;
        padding: 12px 14px !important;
        gap: 8px !important;
        display: flex !important;
        flex-wrap: wrap !important;
    }
    .admin-rte__btn {
        background: #fff !important;
        border: 1.5px solid rgba(216, 163, 74, 0.25) !important;
        border-radius: 8px !important;
        color: #4b382a !important;
        font-weight: 700 !important;
        transition: all 0.2s ease !important;
        min-height: 36px !important;
        padding: 6px 12px !important;
        cursor: pointer !important;
    }
    .admin-rte__btn:hover {
        background: #d8a34a !important;
        color: #fff !important;
        border-color: #d8a34a !important;
        transform: translateY(-1px) !important;
    }
    .admin-rte__editor {
        padding: 20px 22px !important;
        font-size: 16px !important;
        line-height: 1.85 !important;
        color: #1e1915 !important;
        background: #fff !important;
        min-height: 600px !important; /* Spacious full article display for typing */
        overflow-y: visible !important; /* Grow fully without inner scrollbar in app */
    }
    
    /* Drag & Drop zones */
    .admin-drop-zone {
        border: 1.5px dashed rgba(216, 163, 74, 0.3) !important;
        border-radius: 12px !important;
        padding: 16px !important;
        text-align: center !important;
        background: #fdfbf8 !important;
        cursor: pointer !important;
        display: flex !important;
        align-items: center !important;
        justify-content: space-between !important;
        gap: 12px !important;
        min-height: 72px !important;
        position: relative !important;
        transition: all 0.3s ease !important;
    }
    .admin-drop-zone.is-dragover {
        border-color: #d8a34a !important;
        background: #fdfbf0 !important;
    }
    .admin-drop-zone__input {
        position: absolute;
        width: 1px;
        height: 1px;
        margin: -1px;
        padding: 0;
        border: 0;
        overflow: hidden;
        clip: rect(0 0 0 0);
        clip-path: inset(50%);
        white-space: nowrap;
        opacity: 0;
    }
    .admin-drop-zone__button {
        border: 1.5px solid rgba(216, 163, 74, 0.3) !important;
        background: #fff !important;
        color: #4b382a !important;
        font-weight: 700 !important;
        padding: 8px 14px !important;
        border-radius: 8px !important;
        cursor: pointer !important;
    }
    .drop-text {
        color: #7a6c62 !important;
        font-weight: 700 !important;
        text-align: left !important;
    }
    .admin-preview-img {
        width: 100% !important;
        max-width: 220px !important;
        border-radius: 12px !important;
        border: 1.5px solid rgba(216, 163, 74, 0.2) !important;
        display: block !important;
        background: #fff !important;
    }
    
    /* Image upload cards and prompts redesign */
    .article-image-card {
        border: 1.5px solid rgba(216, 163, 74, 0.2) !important;
        border-radius: 16px !important;
        background: #fff !important;
        padding: 22px !important;
        box-shadow: 0 6px 20px rgba(70, 55, 43, 0.03) !important;
        margin-top: 28px !important;
    }
    .article-image-card__head {
        display: flex !important;
        justify-content: space-between !important;
        align-items: flex-start !important;
        gap: 12px !important;
        margin-bottom: 14px !important;
    }
    .article-image-card__title {
        margin: 0 !important;
        color: #1e293b !important;
        font-size: 16px !important;
        font-weight: 800 !important;
        line-height: 1.35 !important;
    }
    .article-image-card__ratio {
        flex: 0 0 auto !important;
        border: 1.5px solid rgba(216, 163, 74, 0.25) !important;
        border-radius: 999px !important;
        background: #fdfbf7 !important;
        color: #8b5a1f !important;
        font-size: 12px !important;
        font-weight: 800 !important;
        padding: 4px 8px !important;
    }
    .article-image-card--square .article-image-card__ratio {
        border-color: #bbf7d0 !important;
        background: #ecfdf5 !important;
        color: #047857 !important;
    }
    
    /* Buttons and Action bar */
    .article-edit-actions {
        display: flex !important;
        flex-wrap: wrap !important;
        align-items: center !important;
        border-top: 1.5px solid rgba(216, 163, 74, 0.15) !important;
        padding-top: 24px !important;
        gap: 12px !important;
        margin-top: 28px !important;
    }
    .article-edit-action {
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        min-height: 46px !important;
        padding: 11px 20px !important;
        border: 1px solid transparent !important;
        border-radius: 10px !important;
        font-size: 14px !important;
        font-weight: 700 !important;
        line-height: 1.2 !important;
        cursor: pointer !important;
        transition: all 0.25s ease !important;
    }
    .article-edit-action:hover {
        transform: translateY(-1px) !important;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1) !important;
    }
    .article-edit-action--primary {
        background: linear-gradient(135deg, #1d1816 0%, #46372b 100%) !important;
        border: 1px solid rgba(216, 163, 74, 0.4) !important;
        color: #e1b155 !important;
    }
    .article-edit-action--primary:hover {
        background: linear-gradient(135deg, #2c2420 0%, #5c493a 100%) !important;
        color: #fff !important;
        border-color: #e1b155 !important;
    }
    
    /* Copy prompt buttons */
    .copy-prompt-btn {
        display: inline-flex !important;
        align-items: center !important;
        gap: 4px !important;
        padding: 6px 12px !important;
        font-size: 12px !important;
        font-weight: 700 !important;
        background: #fdfbf7 !important;
        color: #8b5a1f !important;
        border: 1.5px solid rgba(216, 163, 74, 0.3) !important;
        border-radius: 8px !important;
        cursor: pointer !important;
        transition: all 0.2s ease !important;
    }
    .copy-prompt-btn:hover {
        background: #d8a34a !important;
        color: #fff !important;
        border-color: #d8a34a !important;
        transform: translateY(-1px) !important;
    }
    .copy-prompt-btn.success {
        background: #edf9f5 !important;
        color: #1b8b6f !important;
        border-color: #cbe9de !important;
    }
    
    /* Highlights */
    .article-edit-highlight {
        margin-top: 20px !important;
        border-left: 4px solid #d8a34a !important;
        padding-left: 15px !important;
    }
    .article-edit-highlight--landscape {
        margin-top: 30px !important;
        border-left-color: #d8a34a !important;
    }
    .article-edit-highlight--square {
        margin-top: 30px !important;
        border-left-color: #10b981 !important;
    }
    
    /* Responsive Media Queries for App/Mobile views */
    @media (max-width: 768px) {
        .admin-image-grid { grid-template-columns: 1fr !important; }
        .admin-drop-zone { display: grid !important; justify-items: center !important; text-align: center !important; }
        .drop-text { text-align: center !important; }
        .article-edit-highlight,
        .article-edit-highlight--landscape,
        .article-edit-highlight--square {
            padding-left: 0 !important;
            border-left: 0 !important;
            border-top: 4px solid #d8a34a !important;
            padding-top: 12px !important;
        }
        .article-edit-highlight--square { border-top-color: #10b981 !important; }
        .admin-preview-img { width: 100% !important; max-width: 100% !important; height: auto !important; }
        .article-edit-actions { display: grid !important; grid-template-columns: repeat(2, minmax(0, 1fr)) !important; }
        .article-edit-action { width: 100% !important; min-width: 0 !important; padding: 11px 10px !important; font-size: 13px !important; }
    }
    @keyframes spin {
        0% { transform: rotate(0deg); }
        100% { transform: rotate(360deg); }
    }
    .spinner {
        display: inline-block;
        animation: spin 1.5s linear infinite;
    }
    @media (max-width: 991px) {
        .ai-grid-responsive {
            grid-template-columns: 1fr !important;
        }
    }

    /* Article Layout Type Selector (Create only - immutable after save) */
    .layout-picker {
        margin-bottom: 24px;
        padding: 20px 22px;
        border-radius: 16px;
        background: #ffffff;
        border: 1.5px solid rgba(216, 163, 74, 0.28);
        box-shadow: 0 10px 26px rgba(70, 55, 43, 0.05);
    }
    .layout-picker__head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        flex-wrap: wrap;
        margin-bottom: 14px;
    }
    .layout-picker__title {
        margin: 0;
        font-size: 16px;
        font-weight: 800;
        color: #1e1915;
    }
    .layout-picker__lock-note {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 5px 12px;
        border-radius: 999px;
        background: #fef3c7;
        border: 1px solid #f59e0b;
        color: #92400e;
        font-size: 12.5px;
        font-weight: 700;
    }
    .layout-picker__grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 14px;
    }
    .layout-option {
        position: relative;
        display: flex;
        align-items: flex-start;
        gap: 14px;
        padding: 16px 18px;
        border-radius: 14px;
        border: 2px solid rgba(42, 35, 33, 0.14);
        background: #fdfbf8;
        cursor: pointer;
        transition: all 0.2s ease;
    }
    .layout-option:hover {
        border-color: rgba(216, 163, 74, 0.7);
        background: #fffdf8;
    }
    .layout-option.is-selected {
        border-color: #d8a34a;
        background: linear-gradient(135deg, #fffdf7 0%, #fbf2df 100%);
        box-shadow: 0 8px 20px rgba(216, 163, 74, 0.14);
    }
    .layout-option input[type="radio"] {
        margin-top: 4px;
        width: 18px;
        height: 18px;
        accent-color: #b47b21;
        flex-shrink: 0;
    }
    .layout-option__title {
        display: block;
        font-size: 15.5px;
        font-weight: 800;
        color: #1e1915;
        margin-bottom: 4px;
    }
    .layout-option__desc {
        display: block;
        font-size: 13px;
        color: #5e5147;
        line-height: 1.55;
    }
    @media (max-width: 768px) {
        .layout-picker__grid {
            grid-template-columns: 1fr;
        }
    }
  </style>

  @php
    $selectedLayoutType = \App\Models\Article::normalizeLayoutType(
        old('layout_type', request()->query('layout', \App\Models\Article::LAYOUT_STANDARD))
    );
  @endphp

  <div class="admin-page-head">
    <div>
      <h1>สร้างบทความใหม่</h1>
      <p class="admin-subtitle">เลือกรูปแบบบทความ (1 รูป หรือ หลายรูป) กรอกข้อมูล และอัปโหลดรูปภาพ</p>
    </div>
  </div>

  @if ($errors->any())
    <div class="admin-alert admin-alert--error">
      <ul style="margin: 0; padding-left: 18px;">
        @foreach ($errors->all() as $error) <li>{{ $error }}</li> @endforeach
      </ul>
    </div>
  @endif

  <!-- AI Article Generator (InferStack) Premium Card (Standard layout only) -->
  <div class="ai-generator-container" data-layout-section="standard" style="{{ $selectedLayoutType === 'standard' ? '' : 'display: none;' }} background: linear-gradient(135deg, #1d1816 0%, #35281e 100%); border: 1.5px solid #d8a34a; border-radius: 16px; padding: 24px; margin-bottom: 28px; box-shadow: 0 10px 25px rgba(216, 163, 74, 0.08); color: #fff;">
    <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 12px; margin-bottom: 20px; border-bottom: 1px solid rgba(216, 163, 74, 0.2); padding-bottom: 16px;">
      <div style="display: flex; align-items: center; gap: 12px;">
        <span style="font-size: 28px; filter: drop-shadow(0 0 8px rgba(216, 163, 74, 0.6));">✨</span>
        <div>
          <h3 style="margin: 0; color: #e1b155; font-size: 18px; font-weight: 800; letter-spacing: 0.03em;">เขียนบทความด้วยระบบ AI อัจฉริยะ (InferStack)</h3>
          <p style="margin: 4px 0 0; color: #d4c5b9; font-size: 13px; font-weight: 500;">กรอกหัวข้อบทความที่ต้องการ ระบบจะร่างเนื้อหาและจัดฟอร์แมต SEO ให้อัตโนมัติในคลิกเดียว</p>
        </div>
      </div>
      <span style="font-size: 10px; font-weight: 900; letter-spacing: 0.1em; text-transform: uppercase; background: rgba(216, 163, 74, 0.15); border: 1.5px solid rgba(216, 163, 74, 0.4); padding: 5px 12px; border-radius: 99px; color: #e1b155; box-shadow: inset 0 1px 3px rgba(0,0,0,0.2);">powered by inferstack</span>
    </div>

    <div class="ai-grid-responsive" style="display: grid; grid-template-columns: 2fr 1.2fr 1fr; gap: 16px; align-items: end;">
      <div>
        <label for="ai-topic" style="display: block; color: #e1b155; font-weight: 700; font-size: 13px; margin-bottom: 8px;">หัวข้อหรือแนวคิดของบทความที่ต้องการ</label>
        <input type="text" id="ai-topic" class="admin-input" style="width: 100%; border-color: rgba(216, 163, 74, 0.35) !important; background: rgba(0, 0, 0, 0.25) !important; color: #fff !important; min-height: 44px; padding: 10px 14px;" placeholder="เช่น แนะนำเลขมงคลหนุนการเงิน โชคลาภ หรือการงาน..." />
      </div>
      <div>
        <label for="ai-keywords" style="display: block; color: #e1b155; font-weight: 700; font-size: 13px; margin-bottom: 8px;">คีย์เวิร์ดเน้นย้ำ (ตัวเลือก - คั่นด้วย ,)</label>
        <input type="text" id="ai-keywords" class="admin-input" style="width: 100%; border-color: rgba(216, 163, 74, 0.35) !important; background: rgba(0, 0, 0, 0.25) !important; color: #fff !important; min-height: 44px; padding: 10px 14px;" placeholder="เช่น เลขมงคล, เสริมดวงการเงิน" />
      </div>
      <div>
        <label for="ai-model" style="display: block; color: #e1b155; font-weight: 700; font-size: 13px; margin-bottom: 8px;">โมเดล AI ที่ใช้เขียน</label>
        <div style="display: flex; gap: 10px;">
          <select id="ai-model" class="admin-select" style="flex: 1; border-color: rgba(216, 163, 74, 0.35) !important; background: #251c17 !important; color: #fff !important; min-height: 44px; padding: 0 10px;">
            <option value="claude-3-5-sonnet">Claude 3.5 Sonnet (แนะนำ)</option>
            <option value="gpt-4o">GPT-4o</option>
            <option value="gpt-4o-mini">GPT-4o Mini</option>
          </select>
          <button type="button" id="btn-generate-ai" class="article-edit-action article-edit-action--primary" style="margin: 0; min-height: 44px; border-radius: 10px; padding: 0 18px; border-color: #d8a34a !important; display: flex; align-items: center; gap: 6px;">
            <span>🪄</span> เขียนเลย
          </button>
        </div>
      </div>
    </div>

    <!-- Loading / Status -->
    <div id="ai-status" style="display: none; margin-top: 20px; padding: 16px; background: rgba(216, 163, 74, 0.08); border: 1.5px solid rgba(216, 163, 74, 0.25); border-left: 5px solid #d8a34a; border-radius: 10px; color: #f3e8df; font-size: 14px;">
      <span class="spinner" style="font-size: 16px; margin-right: 8px;">⏳</span>
      <span id="ai-status-text" style="font-weight: 700;">AI กำลังเรียบเรียงบทความให้คุณ กรุณารอสักครู่ (อาจใช้เวลาประมาณ 1 นาที)...</span>
    </div>
  </div>

  <section class="admin-card admin-feature-card">
    <form id="main-create-form" action="{{ route('admin.articles.store') }}" method="post" class="admin-form">
      @csrf
      <input type="hidden" id="land_path" name="land_path" value="{{ old('land_path', '') }}" />
      <input type="hidden" id="sq_path" name="sq_path" value="{{ old('sq_path', '') }}" />

      <div class="layout-picker" data-layout-picker>
        <div class="layout-picker__head">
          <h2 class="layout-picker__title">เลือกรูปแบบบทความ</h2>
          <span class="layout-picker__lock-note">หลังสร้างแล้วไม่สามารถเปลี่ยนรูปแบบระหว่าง 1 รูป กับ หลายรูป ได้</span>
        </div>
        <div class="layout-picker__grid">
          <label class="layout-option {{ $selectedLayoutType === 'standard' ? 'is-selected' : '' }}" data-layout-option="standard">
            <input
              type="radio"
              name="layout_type"
              value="standard"
              {{ $selectedLayoutType === 'standard' ? 'checked' : '' }}
              data-layout-radio
            />
            <span>
              <span class="layout-option__title">บทความ 1 รูป (แบบมาตรฐาน)</span>
              <span class="layout-option__desc">รูปปก 1 ชุด + เนื้อหาบทความแบบยาว (Rich Text) + กลุ่มเบอร์แนะนำท้ายบทความ</span>
            </span>
          </label>
          <label class="layout-option {{ $selectedLayoutType === 'multi_card' ? 'is-selected' : '' }}" data-layout-option="multi_card">
            <input
              type="radio"
              name="layout_type"
              value="multi_card"
              {{ $selectedLayoutType === 'multi_card' ? 'checked' : '' }}
              data-layout-radio
            />
            <span>
              <span class="layout-option__title">บทความหลายรูป (แบบการ์ด)</span>
              <span class="layout-option__desc">รูปปก Hero ด้านบน + การ์ดหลายรูปเรียงต่อเนื่อง + โซนเบอร์ว่างรวมด้านล่างพร้อมแท็บกรอง</span>
            </span>
          </label>
        </div>
      </div>

      <div class="admin-field">
        <label for="title">หัวข้อบทความ</label>
        <input type="text" id="title" name="title" class="admin-input" value="{{ old('title') }}" required placeholder="ระบุหัวข้อบทความ..." />
      </div>

      <div class="admin-field" style="margin-top:20px;">
        <label for="slug">Slug (ที่อยู่ URL)</label>
        <input type="text" id="slug" name="slug" class="admin-input" value="{{ old('slug') }}" placeholder="เช่น my-new-article (เว้นว่างไว้ระบบจะสร้างจากหัวข้อให้อัตโนมัติ)" />
        <p id="slug-feedback" style="margin: 8px 0 0; font-size: 14px; font-weight: bold; min-height: 20px;"></p>
      </div>

      <div class="admin-field" style="margin-top:20px;">
        <label for="excerpt">คำเกริ่นสั้น (Excerpt สำหรับแสดงบนการ์ดหน้ารวม)</label>
        <textarea name="excerpt" class="admin-input" style="min-height: 60px; padding-top: 12px;" placeholder="พิมพ์คำโปรยสั้นๆ... (ไม่บังคับ)">{{ old('excerpt') }}</textarea>
      </div>

      @php
        $initialArticleTab = ($errors->has('fb_post_message') || $errors->has('line_broadcast_message') || $errors->has('line_broadcast_bubbles') || $errors->has('line_broadcast_bubbles.*') || $errors->has('ig_post_message') || $errors->has('is_auto_post') || $errors->has('is_auto_line_broadcast') || $errors->has('is_auto_ig_post') || request()->query('tab') === 'social')
            ? 'social'
            : 'content';
        $createTabAutoPost = (bool) old('is_auto_post', true);
        $createTabAutoLine = (bool) old('is_auto_line_broadcast', false);
        $createTabAutoIg = (bool) old('is_auto_ig_post', false);
      @endphp

      <div class="article-content-tabs">
        <div class="article-tabs-bar" role="tablist" aria-label="หมวดหมู่เนื้อหาบทความ">
          <button
            type="button"
            role="tab"
            class="article-tab-btn {{ $initialArticleTab === 'content' ? 'is-active' : '' }}"
            data-article-tab-btn="content"
            aria-selected="{{ $initialArticleTab === 'content' ? 'true' : 'false' }}"
          >
            <span class="article-tab-btn__row">
              <svg class="article-tab-btn__icon" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 21a9.004 9.004 0 0 0 8.716-6.747M12 21a9.004 9.004 0 0 1-8.716-6.747M12 21c2.485 0 4.5-4.03 4.5-9S14.485 3 12 3m0 18c-2.485 0-4.5-4.03-4.5-9S9.515 3 12 3m0 0a8.997 8.997 0 0 1 7.843 4.582M12 3a8.997 8.997 0 0 0-7.843 4.582m15.686 0A11.953 11.953 0 0 1 12 10.5c-2.998 0-5.74-1.1-7.843-2.918m15.686 0A8.959 8.959 0 0 1 21 12c0 .778-.099 1.533-.284 2.253m0 0A17.919 17.919 0 0 1 12 16.5c-3.162 0-6.133-.815-8.716-2.247m0 0A9.015 9.015 0 0 1 3 12c0-1.605.42-3.113 1.157-4.418" /></svg>
              <span>เนื้อหาบทความ (สำหรับแสดงเว็บ)</span>
            </span>
            <span class="article-tab-btn__sub">เนื้อหาหน้าเว็บ, SEO, เบอร์แนะนำ และรูปปก</span>
          </button>
          <button
            type="button"
            role="tab"
            class="article-tab-btn {{ $initialArticleTab === 'social' ? 'is-active' : '' }}"
            data-article-tab-btn="social"
            aria-selected="{{ $initialArticleTab === 'social' ? 'true' : 'false' }}"
          >
            <span class="article-tab-btn__row">
              <svg class="article-tab-btn__icon" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M7.217 10.907a2.25 2.25 0 1 0 0 2.186m0-2.186c.18.324.283.696.283 1.093s-.103.77-.283 1.093m0-2.186 9.566-5.314m-9.566 7.5 9.566 5.314m0 0a2.25 2.25 0 1 0 3.935 2.186 2.25 2.25 0 0 0-3.935-2.186Zm0-12.814a2.25 2.25 0 1 0 3.933-2.185 2.25 2.25 0 0 0-3.933 2.185Z" /></svg>
              <span>สำหรับ Social</span>
              <span class="article-tab-badges">
                <span class="article-tab-badge article-tab-badge--fb" data-social-tab-badge="fb" style="{{ $createTabAutoPost ? '' : 'display:none;' }}">FB</span>
                <span class="article-tab-badge article-tab-badge--line" data-social-tab-badge="line" style="{{ $createTabAutoLine ? '' : 'display:none;' }}">LINE OA</span>
                <span class="article-tab-badge article-tab-badge--ig" data-social-tab-badge="ig" style="{{ $createTabAutoIg ? '' : 'display:none;' }}">IG</span>
              </span>
            </span>
            <span class="article-tab-btn__sub">แคปชัน Facebook, LINE OA, Instagram และตั้งค่าแชร์อัตโนมัติ</span>
          </button>
        </div>

        <div class="article-tab-panel" data-article-tab-panel="content" role="tabpanel" {{ $initialArticleTab === 'content' ? '' : 'hidden' }}>

      <div class="admin-field" data-layout-section="standard" style="{{ $selectedLayoutType === 'standard' ? '' : 'display:none;' }} margin-top:0; border-left: 4px solid #3b82f6; padding-left: 15px;">
        <label style="font-size: 16px; color: #1e293b; font-weight: bold;">เนื้อหาบทความ (สำหรับแสดงบนหน้าเว็บหลัก)</label>
        <div class="admin-rte">
          <div class="admin-rte__toolbar">
            <button type="button" class="admin-rte__btn" onclick="execCmd('bold')">B</button>
            <button type="button" class="admin-rte__btn" onclick="execCmd('italic')">I</button>
            <button type="button" class="admin-rte__btn" onclick="execCmd('underline')">U</button>
            <button type="button" class="admin-rte__btn" onclick="execCmd('formatBlock', 'h2')">H2</button>
            <button type="button" class="admin-rte__btn" onclick="execCmd('insertUnorderedList')">• รายการ</button>
            <button type="button" class="admin-rte__btn" onclick="addLink()">ลิงก์</button>
            <button type="button" class="admin-rte__btn" onclick="execCmd('removeFormat')">ล้างรูปแบบ</button>
          </div>
          <div id="rich-editor" class="admin-rte__editor" contenteditable="true" style="min-height: 400px; font-size: 16px; line-height: 1.8;"></div>
        </div>
        <textarea id="hidden-content" name="content" style="display: none;">{{ old('content') }}</textarea>
      </div>

      <div data-layout-section="multi_card" style="{{ $selectedLayoutType === 'multi_card' ? '' : 'display:none;' }}">
        @include('admin.partials.article-card-sections-editor', ['article' => new \App\Models\Article()])
      </div>

      <div class="admin-field" style="margin-top:20px;">
        <label> SEO Meta Description (สำหรับ Google)</label>
        <input type="text" name="meta_description" class="admin-input" value="{{ old('meta_description') }}" />
      </div>

      <div class="admin-field" style="margin-top:20px;">
        <label>Keywords (สำหรับ Google)</label>
        <input type="text" name="keywords" class="admin-input" value="{{ old('keywords') }}" />
      </div>

      <div class="admin-field" style="margin-top:20px;">
        <label> LSI Keywords (คำค้นหาที่เกี่ยวข้องคั่นด้วยจุลภาค ,)</label>
        <input type="text" name="lsi_keywords" class="admin-input" value="{{ old('lsi_keywords') }}" placeholder="เช่น เปลี่ยนเบอร์, พลังตัวเลข, ทำนายดวง" />
      </div>

      <div data-layout-section="standard" style="{{ $selectedLayoutType === 'standard' ? '' : 'display:none;' }}">
        @include('admin.partials.article-recommended-numbers-editor', ['article' => new \App\Models\Article()])
      </div>



      <div class="admin-image-grid">
        <div class="admin-field" style="margin-top:30px; border-left: 4px solid #2563eb; padding-left: 15px;">
          <label id="land-cover-label" style="font-size: 16px; color: #1e293b; font-weight: bold;">{{ $selectedLayoutType === 'multi_card' ? 'รูปปก Hero ด้านบนบทความและหน้ารวม (แนวนอน 16:9)' : 'รูปหน้ารวมบทความ (แนวนอน 16:9 / 4:3)' }}</label>
          <div class="admin-drop-zone" data-drop-zone data-path-target="land_path">
            <input type="file" id="upload_media_land" class="admin-drop-zone__input" accept="image/jpeg,image/png,image/webp" data-drop-zone-input />
            <label for="upload_media_land" class="drop-text">ลากรูปมาวางที่นี่ หรือคลิกเพื่อเลือกไฟล์</label>
            <button type="button" class="admin-drop-zone__button" data-drop-zone-button>browse</button>
          </div>
          <div class="admin-preview-box" data-preview-box style="{{ old('land_path') ? '' : 'display:none;' }}">
            <img src="{{ old('land_path') ? asset('storage/' . ltrim((string) old('land_path'), '/')) : '' }}" class="admin-preview-img" data-preview-img style="aspect-ratio:16/9; object-fit:cover; border: 2px solid #2563eb;" />
            <p class="admin-preview-info" data-preview-info style="color: #2563eb; font-weight: bold;">{{ old('land_path') ? 'รูปที่อัปโหลดไว้: ' . old('land_path') : '' }}</p>
          </div>
          <div class="admin-field" style="margin-top:16px;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px; gap: 8px;">
              <label for="landscape_prompt" style="margin-bottom: 0;">Prompt รูปหน้ารวมบทความ 16:9</label>
              <button type="button" class="copy-prompt-btn" onclick="copyFormattedPrompt('landscape_prompt', this)">
                คัดลอก Prompt
              </button>
            </div>
            <textarea id="landscape_prompt" name="image_guidelines[landscape_prompt]" class="admin-input" style="min-height: 96px; padding-top: 12px;" placeholder="Prompt สำหรับรูป 16:9">{{ old('image_guidelines.landscape_prompt') }}</textarea>
          </div>
        </div>

        <div class="admin-field" data-layout-section="standard" style="{{ $selectedLayoutType === 'standard' ? '' : 'display:none;' }} margin-top:30px; border-left: 4px solid #10b981; padding-left: 15px;">
          <label style="font-size: 16px; color: #1e293b; font-weight: bold;">รูปภาพบทความ (จัตุรัส 1:1)</label>
          <div class="admin-drop-zone" data-drop-zone data-path-target="sq_path">
            <input type="file" id="upload_media_sq" class="admin-drop-zone__input" accept="image/jpeg,image/png,image/webp" data-drop-zone-input />
            <label for="upload_media_sq" class="drop-text">ลากรูปมาวางที่นี่ หรือคลิกเพื่อเลือกไฟล์</label>
            <button type="button" class="admin-drop-zone__button" data-drop-zone-button>browse</button>
          </div>
          <div class="admin-preview-box" data-preview-box style="{{ old('sq_path') ? '' : 'display:none;' }}">
            <img src="{{ old('sq_path') ? asset('storage/' . ltrim((string) old('sq_path'), '/')) : '' }}" class="admin-preview-img" data-preview-img style="aspect-ratio:1/1; object-fit:cover; border: 2px solid #10b981;" />
            <p class="admin-preview-info" data-preview-info style="color: #059669; font-weight: bold;">{{ old('sq_path') ? 'รูปที่อัปโหลดไว้: ' . old('sq_path') : '' }}</p>
          </div>
          <div class="admin-field" style="margin-top:16px;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px; gap: 8px;">
              <label for="square_prompt" style="margin-bottom: 0;">Prompt รูปภาพบทความ 1:1</label>
              <button type="button" class="copy-prompt-btn" onclick="copyFormattedPrompt('square_prompt', this)">
                คัดลอก Prompt
              </button>
            </div>
            <textarea id="square_prompt" name="image_guidelines[square_prompt]" class="admin-input" style="min-height: 96px; padding-top: 12px;" placeholder="Prompt สำหรับรูป 1:1">{{ old('image_guidelines.square_prompt') }}</textarea>
          </div>
        </div>
      </div>

        </div>

        <div class="article-tab-panel" data-article-tab-panel="social" role="tabpanel" {{ $initialArticleTab === 'social' ? '' : 'hidden' }}>
          @include('admin.partials.article-social-messages-fields', ['article' => null])
        </div>
      </div>

      <div class="admin-field" style="margin-top:24px;">
        <label for="published_at">เวลาเผยแพร่</label>
        <input type="datetime-local" name="published_at" class="admin-input" value="{{ old('published_at') }}" />
        <p class="admin-muted" style="margin: 8px 0 0; font-size: 12px;">เลือกเวลาอนาคตเพื่อตั้งเวลาเผยแพร่ ถ้าไม่เลือก ระบบจะใช้เวลาปัจจุบัน</p>
      </div>

      <input type="hidden" name="is_published" value="1" />

      <div class="admin-actions" style="margin-top:30px;">
        <button type="submit" class="admin-button" style="font-size: 16px; padding: 12px 24px;">🚀 สร้างและอัปโหลดบทความ</button>
        <a href="{{ route('admin.articles') }}" class="admin-button admin-button--secondary" style="font-size: 16px; padding: 12px 24px;">ยกเลิก</a>
      </div>
    </form>
  </section>
@endsection

@push('scripts')
<script>
  window.execCmd = (cmd, val = null) => {
    const editor = document.getElementById('rich-editor');
    editor.focus();
    document.execCommand(cmd, false, val);
    window.syncContent();
  };
  window.addLink = () => {
    const url = prompt('ใส่ URL:');
    if (url) window.execCmd('createLink', url);
  };
  window.syncContent = () => {
    const ed = document.getElementById('rich-editor');
    const hc = document.getElementById('hidden-content');
    if (ed && hc) hc.value = ed.innerHTML;
  };
  // ---- Copy Formatted Prompt Helper ----
  const showCopySuccess = (btn) => {
    const originalHtml = btn.innerHTML;
    btn.innerHTML = '✅ คัดลอกสำเร็จ!';
    btn.classList.add('success');
    btn.style.pointerEvents = 'none';
    setTimeout(() => {
      btn.innerHTML = originalHtml;
      btn.classList.remove('success');
      btn.style.pointerEvents = 'auto';
    }, 2000);
  };

  const fallbackCopyText = (text, btn) => {
    const tempTextArea = document.createElement('textarea');
    tempTextArea.value = text;
    tempTextArea.style.top = '0';
    tempTextArea.style.left = '0';
    tempTextArea.style.position = 'fixed';
    tempTextArea.style.width = '2em';
    tempTextArea.style.height = '2em';
    tempTextArea.style.padding = '0';
    tempTextArea.style.border = 'none';
    tempTextArea.style.outline = 'none';
    tempTextArea.style.boxShadow = 'none';
    tempTextArea.style.background = 'transparent';
    document.body.appendChild(tempTextArea);
    tempTextArea.focus();
    tempTextArea.select();
    
    if (navigator.userAgent.match(/ipad|ipod|iphone/i)) {
      const range = document.createRange();
      range.selectNodeContents(tempTextArea);
      const selection = window.getSelection();
      selection.removeAllRanges();
      selection.addRange(range);
      tempTextArea.setSelectionRange(0, 999999);
    }

    try {
      const successful = document.execCommand('copy');
      if (successful) {
        showCopySuccess(btn);
      } else {
        alert('ไม่สามารถคัดลอกได้โดยอัตโนมัติ กรุณาลองคัดลอกด้วยตนเอง');
      }
    } catch (err) {
      console.error('Fallback copy failed', err);
      alert('ไม่สามารถคัดลอกได้โดยอัตโนมัติ กรุณาลองคัดลอกด้วยตนเอง');
    }
    document.body.removeChild(tempTextArea);
  };

  window.copyFormattedPrompt = (textareaId, btn) => {
    const textarea = document.getElementById(textareaId);
    if (!textarea) return;
    const text = textarea.value.trim();
    if (!text) {
      alert('กรุณากรอกข้อความ Prompt ก่อนกดคัดลอกครับ');
      textarea.focus();
      return;
    }
    const template = `Here is the template. Please generate an ultra-detailed, richly textured, high-resolution image of [${text}] inside it. Expand the artwork to fill almost the entire inner frame, leaving only a thin margin (about 1 cm / ~4%) from the inner gold border lines while keeping the top SUPERNUMBER logo and bottom footer text completely clear and unobstructed. Fill the scene with crisp focus, intricate details, layered depth, and cinematic lighting, with only a subtle soft fade (gradient blend) at the very outer edges so it blends seamlessly into the template without harsh borders. Do not add any text, letters, or watermarks.`;
    
    if (navigator.clipboard && navigator.clipboard.writeText) {
      navigator.clipboard.writeText(template).then(() => {
        showCopySuccess(btn);
      }).catch(err => {
        fallbackCopyText(template, btn);
      });
    } else {
      fallbackCopyText(template, btn);
    }
  };

  let pendingUploads = 0;

  const compressToBlob = (file, cb) => {
    const img = new Image();
    const ou = URL.createObjectURL(file);
    img.onload = () => {
      URL.revokeObjectURL(ou);
      const MAX = 900;
      let w = img.width, h = img.height;
      if (w > MAX || h > MAX) {
        if (w > h) { h = Math.round(h * MAX / w); w = MAX; }
        else       { w = Math.round(w * MAX / h); h = MAX; }
      }
      const c = document.createElement('canvas');
      c.width = w; c.height = h;
      c.getContext('2d').drawImage(img, 0, 0, w, h);
      c.toBlob(blob => cb(blob), 'image/jpeg', 0.82);
    };
    img.src = ou;
  };

  const preUpload = async (file, pathInput, previewImg, previewBox, previewInfo, dropText) => {
    pendingUploads++;
    previewInfo.innerText = '⏳ กำลังอัปโหลดรูป...';
    previewBox.style.display = 'block';
    try {
      previewImg.src = URL.createObjectURL(file);
      const blob = await new Promise(resolve => compressToBlob(file, resolve));
      const fd = new FormData();
      fd.append('img', blob, 'img.jpg');
      fd.append('_token', document.querySelector('meta[name="csrf-token"]')?.content
        || document.querySelector('input[name="_token"]')?.value || '');
      const resp = await fetch('/p/img', { method: 'POST', body: fd });
      const json = await resp.json();
      if (json.ok && json.path) {
        pathInput.value = json.path;
        previewInfo.innerText = `✅ อัปโหลดเรียบร้อย: ${file.name} → ${Math.round(blob.size/1024)} KB`;
        dropText.innerText = 'เปลี่ยนรูปคลิกที่นี่';
      } else {
        previewInfo.innerText = `❌ ${json.error || 'Upload failed'}`;
        pathInput.value = '';
        previewBox.style.display = 'none';
      }
    } catch(err) {
      previewInfo.innerText = `❌ เน็ตเวิร์ค: ${err.message}`;
      pathInput.value = '';
    } finally {
      pendingUploads--;
    }
  };

  const initDropZone = (zone) => {
    const input     = zone.querySelector('[data-drop-zone-input]');
    const button    = zone.querySelector('[data-drop-zone-button]');
    const previewBox  = zone.parentElement.querySelector('[data-preview-box]');
    const previewImg  = zone.parentElement.querySelector('[data-preview-img]');
    const previewInfo = zone.parentElement.querySelector('[data-preview-info]');
    const dropText  = zone.querySelector('.drop-text');
    const pathInput = document.getElementById(zone.getAttribute('data-path-target'));
    const maxSize = 5 * 1024 * 1024;

    const handleFile = (file) => {
      if (!file || !file.type.startsWith('image/')) return;
      if (file.size > maxSize) { alert('🚨 ไฟล์ใหญ่เกิน 5 MB'); input.value=''; return; }
      preUpload(file, pathInput, previewImg, previewBox, previewInfo, dropText);
    };

    input.addEventListener('change', e => { if (e.target.files[0]) handleFile(e.target.files[0]); });
    if (button) button.addEventListener('click', e => { e.preventDefault(); input.click(); });
    ['dragover','dragenter'].forEach(t => zone.addEventListener(t, e => { e.preventDefault(); e.stopPropagation(); zone.classList.add('is-dragover'); }));
    ['dragleave','dragend','drop'].forEach(t => zone.addEventListener(t, e => { e.preventDefault(); e.stopPropagation(); zone.classList.remove('is-dragover'); }));
    zone.addEventListener('drop', e => { e.preventDefault(); e.stopPropagation(); if (e.dataTransfer.files?.[0]) handleFile(e.dataTransfer.files[0]); });
  };

  document.querySelectorAll('[data-drop-zone]').forEach(initDropZone);
  document.addEventListener('dragover', e => e.preventDefault());
  document.addEventListener('drop', e => e.preventDefault());

  document.addEventListener('DOMContentLoaded', () => {
    const editor = document.getElementById('rich-editor');
    const form   = document.getElementById('main-create-form');
    if (editor) {
      editor.innerHTML = @json(old('content', '')) || '';
      editor.addEventListener('input', window.syncContent);
      editor.addEventListener('blur',  window.syncContent);
      window.syncContent();
    }

    // ---- Layout Type Switcher (Create only) ----
    const layoutRadios = Array.from(document.querySelectorAll('[data-layout-radio]'));
    const layoutSections = Array.from(document.querySelectorAll('[data-layout-section]'));
    const layoutOptions = Array.from(document.querySelectorAll('[data-layout-option]'));
    const landCoverLabel = document.getElementById('land-cover-label');

    const getSelectedLayout = () => {
      const checked = layoutRadios.find((radio) => radio.checked);
      return checked ? checked.value : 'standard';
    };

    const applyLayoutMode = (layout) => {
      layoutOptions.forEach((opt) => {
        opt.classList.toggle('is-selected', opt.getAttribute('data-layout-option') === layout);
      });

      layoutSections.forEach((section) => {
        const isMatch = section.getAttribute('data-layout-section') === layout;
        section.style.display = isMatch ? '' : 'none';
        section.querySelectorAll('input, textarea, select').forEach((control) => {
          control.disabled = !isMatch;
        });
      });

      if (landCoverLabel) {
        landCoverLabel.textContent =
          layout === 'multi_card'
            ? 'รูปปก Hero ด้านบนบทความและหน้ารวม (แนวนอน 16:9)'
            : 'รูปหน้ารวมบทความ (แนวนอน 16:9 / 4:3)';
      }
    };

    layoutRadios.forEach((radio) => {
      radio.addEventListener('change', () => applyLayoutMode(radio.value));
    });
    applyLayoutMode(getSelectedLayout());

    // AI Generation Frontend Handler
    const btnGenerateAi = document.getElementById('btn-generate-ai');
    const aiStatus = document.getElementById('ai-status');
    const aiStatusText = document.getElementById('ai-status-text');
    
    if (btnGenerateAi) {
      btnGenerateAi.addEventListener('click', async (e) => {
        e.preventDefault();
        
        const topic = document.getElementById('ai-topic').value.trim();
        const keywords = document.getElementById('ai-keywords').value.trim();
        const model = document.getElementById('ai-model').value;
        
        if (!topic) {
          alert('🚨 กรุณาระบุหัวข้อที่ต้องการให้ AI เขียนด้วยครับ');
          document.getElementById('ai-topic').focus();
          return;
        }
        
        // Update UI state
        btnGenerateAi.disabled = true;
        btnGenerateAi.innerHTML = '⏳ กำลังเขียน...';
        aiStatus.style.display = 'block';
        aiStatus.style.borderColor = '#d8a34a';
        aiStatus.style.background = 'rgba(216, 163, 74, 0.08)';
        aiStatusText.innerHTML = 'AI กำลังวิเคราะห์และเรียบเรียงบทความให้คุณ กรุณารอสักครู่ (อาจใช้เวลาประมาณ 1 นาที)...';
        
        try {
          const response = await fetch('{{ route('admin.articles.generate-ai') }}', {
            method: 'POST',
            headers: {
              'Content-Type': 'application/json',
              'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || document.querySelector('input[name="_token"]')?.value || ''
            },
            body: JSON.stringify({ topic, keywords, model })
          });
          
          const result = await response.json();
          
          if (result.success && result.data) {
            const data = result.data;
            
            // Populate fields
            document.getElementById('title').value = data.title || '';
            document.querySelector('textarea[name="excerpt"]').value = data.excerpt || '';
            
            // Populate rich editor
            const richEditor = document.getElementById('rich-editor');
            if (richEditor) {
              richEditor.innerHTML = data.content || '';
              window.syncContent();
            }
            
            // Populate SEO meta & keywords
            document.querySelector('input[name="meta_description"]').value = data.meta_description || '';
            document.querySelector('input[name="keywords"]').value = data.keywords || '';
            document.querySelector('input[name="lsi_keywords"]').value = data.lsi_keywords || '';
            
            // Populate image prompts
            document.getElementById('landscape_prompt').value = data.landscape_prompt || '';
            document.getElementById('square_prompt').value = data.square_prompt || '';
            
            aiStatusText.innerHTML = '✅ <strong>แต่งบทความสำเร็จแล้ว!</strong> ข้อมูลถูกเติมลงในฟอร์มด้านล่างเรียบร้อยแล้ว กรุณาตรวจสอบความถูกต้องและแต่งเติมเนื้อหาเพิ่มเติมได้ตามต้องการก่อนกดบันทึก';
            aiStatus.style.borderColor = '#059669';
            aiStatus.style.background = 'rgba(5, 150, 105, 0.08)';
            
            // Smooth scroll to the main form
            document.getElementById('title').scrollIntoView({ behavior: 'smooth', block: 'center' });
            
          } else {
            alert('❌ เกิดข้อผิดพลาด: ' + (result.error || 'ไม่สามารถดึงข้อมูลได้'));
            aiStatus.style.display = 'none';
          }
        } catch (err) {
          alert('❌ เชื่อมต่อเซิร์ฟเวอร์ล้มเหลว: ' + err.message);
          aiStatus.style.display = 'none';
        } finally {
          btnGenerateAi.disabled = false;
          btnGenerateAi.innerHTML = '<span>🪄</span> เขียนเลย';
        }
      });
    }

    const slugInput = document.getElementById('slug');
    const slugFeedback = document.getElementById('slug-feedback');
    let slugTimer = null;

    if (slugInput && slugFeedback) {
      slugInput.addEventListener('input', () => {
        clearTimeout(slugTimer);
        const val = slugInput.value.trim();
        if (!val) { slugFeedback.innerText = ''; return; }
        
        slugTimer = setTimeout(async () => {
          try {
            const resp = await fetch('{{ route('admin.articles.check-slug') }}', {
              method: 'POST',
              headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
              },
              body: JSON.stringify({ slug: val })
            });
            const data = await resp.json();
            if (data.exists) {
              slugFeedback.innerText = '❌ Slug นี้ถูกใช้ไปแล้ว (ซ้ำ) กรุณาเปลี่ยนใหม่';
              slugFeedback.style.color = '#e11d48';
            } else {
              slugFeedback.innerText = '✅ Slug นี้ใช้งานได้';
              slugFeedback.style.color = '#059669';
            }
          } catch (err) {}
        }, 600);
      });
    }

    form.addEventListener('submit', e => {
      const activeLayout = getSelectedLayout();
      if (activeLayout === 'standard') {
        window.syncContent();
      }
      if (pendingUploads > 0 || (window.articlePendingUploads || 0) > 0) {
        e.preventDefault();
        alert('ยังอัปโหลดรูปไม่เสร็จ กรุณารอสักครู่ครับ'); return;
      }
      if (activeLayout === 'multi_card') {
        const titleInputs = Array.from(document.querySelectorAll('[data-multi-card-editor] [data-mc-field="title"]'));
        const hasAnyCardTitle = titleInputs.some((input) => !input.disabled && input.value.trim() !== '');
        if (!hasAnyCardTitle) {
          e.preventDefault();
          alert('กรุณากรอก "หัวข้อการ์ด" อย่างน้อย 1 การ์ดก่อนบันทึกครับ');
          if (titleInputs[0]) titleInputs[0].focus();
          return;
        }
      } else {
        const content = document.getElementById('hidden-content').value.trim();
        if (!content || content.replace(/<[^>]*>?/gm, '').trim() === '') {
          e.preventDefault();
          alert('กรุณากรอก "เนื้อหาบทความ" ด้วยครับ');
          editor.focus();
          editor.style.border = '2px solid #ef4444';
          setTimeout(() => editor.style.border = '1px solid #d8e0ec', 3000);
          return;
        }
      }
      const btn = form.querySelector('button[type="submit"]');
      btn.disabled = true; btn.innerText = 'กำลังบันทึก...';
    });
  });
</script>
@endpush
