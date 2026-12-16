@extends('layouts.admin')

@php
  $isEditing = isset($revision) && $revision !== null;
  $formSource = $isEditing ? $revision : $article;
  $selectedLayout = old('layout_type', \App\Models\Article::normalizeLayoutType($formSource->layout_type ?? \App\Models\Article::LAYOUT_STANDARD));
  $scheduledValue = old('scheduled_at', $isEditing && $revision->scheduled_at
      ? $revision->scheduled_at->copy()->timezone('Asia/Bangkok')->format('Y-m-d\TH:i')
      : now('Asia/Bangkok')->addYear()->setTime(9, 0)->format('Y-m-d\TH:i'));
  $landCover = old('land_path', $formSource->cover_image_landscape_path ?: $formSource->cover_image_path);
  $sqCover = old('sq_path', $formSource->cover_image_square_path ?: $formSource->cover_image_path);
@endphp

@section('title', $isEditing ? 'Supernumber Admin | แก้ไขฉบับอัปเดตล่วงหน้า' : 'Supernumber Admin | ตั้งเวลาอัปเดตลง URL เดิม')

@section('content')
  <style>
    .rev-target-banner {
      display: flex;
      align-items: flex-start;
      justify-content: space-between;
      gap: 16px;
      flex-wrap: wrap;
      padding: 18px 22px;
      margin-bottom: 22px;
      border-radius: 16px;
      background: linear-gradient(135deg, #f5f3ff 0%, #eef2ff 100%);
      border: 1.5px solid #c4b5fd;
    }
    .rev-target-banner__title {
      font-size: 15px;
      font-weight: 800;
      color: #4c1d95;
      margin: 0 0 6px;
    }
    .rev-target-banner__url {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      padding: 4px 12px;
      border-radius: 999px;
      background: #ffffff;
      border: 1px solid #c4b5fd;
      color: #5b21b6;
      font-size: 13px;
      font-weight: 700;
      text-decoration: none;
    }
    .rev-target-banner__meta {
      margin: 8px 0 0;
      font-size: 13px;
      color: #475569;
    }
    .rev-layout-grid {
      display: grid;
      grid-template-columns: repeat(2, minmax(0, 1fr));
      gap: 12px;
      margin-top: 8px;
    }
    .rev-layout-option {
      display: flex;
      align-items: flex-start;
      gap: 10px;
      padding: 14px 16px;
      border-radius: 12px;
      border: 1.5px solid #e2e8f0;
      background: #ffffff;
      cursor: pointer;
      transition: all 0.18s ease;
    }
    .rev-layout-option.is-active {
      border-color: #7c3aed;
      background: #faf5ff;
      box-shadow: 0 4px 14px rgba(124, 58, 237, 0.12);
    }
    .rev-layout-option input {
      margin-top: 4px;
      accent-color: #7c3aed;
    }
    .rev-layout-option strong {
      display: block;
      font-size: 14px;
      color: #1e293b;
    }
    .rev-layout-option span {
      display: block;
      font-size: 12.5px;
      color: #64748b;
      margin-top: 2px;
    }
    .rev-grid-2 {
      display: grid;
      grid-template-columns: repeat(2, minmax(0, 1fr));
      gap: 16px;
    }
    .rev-cover-preview {
      max-width: 240px;
      width: 100%;
      border-radius: 10px;
      border: 1px solid #e2e8f0;
      margin-top: 10px;
      display: block;
    }
    @media (max-width: 768px) {
      .rev-layout-grid,
      .rev-grid-2 {
        grid-template-columns: 1fr;
      }
    }
  </style>

  <div class="admin-page-head">
    <div>
      <h1>{{ $isEditing ? 'แก้ไขฉบับอัปเดตล่วงหน้า' : 'ตั้งเวลาอัปเดตเนื้อหาลง URL เดิม' }}</h1>
      <p class="admin-subtitle">เมื่อถึงเวลาที่กำหนด ระบบจะนำเนื้อหาชุดนี้เขียนทับลงบทความเดิมโดยคง URL เดิมไว้ 100% เพื่อรักษาคะแนน SEO</p>
    </div>
    <div class="admin-page-actions">
      @if($isEditing)
        <a href="{{ route('admin.article-revisions.preview', $revision) }}" target="_blank" class="admin-button admin-button--muted">ดูตัวอย่างฉบับอัปเดต</a>
      @endif
      <a href="{{ route('admin.articles.edit', $article) }}" class="admin-button admin-button--muted">กลับไปหน้าบทความเดิม</a>
    </div>
  </div>

  @if ($errors->any())
    <div class="admin-alert admin-alert--error">
      <ul style="margin: 0; padding-left: 18px;">
        @foreach ($errors->all() as $error)
          <li>{{ $error }}</li>
        @endforeach
      </ul>
    </div>
  @endif

  @if (session('status_message'))
    <div class="admin-alert admin-alert--success">{{ session('status_message') }}</div>
  @endif

  <div class="rev-target-banner">
    <div>
      <div class="rev-target-banner__title">บทความปลายทาง (URL เดิมที่จะถูกอัปเดตทับ)</div>
      <a href="{{ route('articles.show', $article->slug) }}" target="_blank" class="rev-target-banner__url">
        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" style="width:15px;height:15px;"><path stroke-linecap="round" stroke-linejoin="round" d="M13.19 8.688a4.5 4.5 0 011.242 7.244l-4.5 4.5a4.5 4.5 0 01-6.364-6.364l1.757-1.757m13.35-.622l1.757-1.757a4.5 4.5 0 00-6.364-6.364l-4.5 4.5a4.5 4.5 0 001.242 7.244" /></svg>
        <span>/articles/{{ $article->slug }}</span>
      </a>
      <p class="rev-target-banner__meta">
        <strong>หัวข้อปัจจุบัน:</strong> {{ $article->title }}
        &nbsp;|&nbsp;
        <strong>รูปแบบปัจจุบัน:</strong> {{ $article->layoutBadgeLabel() }}
      </p>
    </div>
    <div style="font-size:12.5px; color:#5b21b6; font-weight:600; max-width:300px;">
      ระบบจะเก็บสำเนาของเนื้อหาเดิมก่อนอัปเดตไว้อัตโนมัติ สามารถกดย้อนกลับ (Rollback) ได้ตลอดเวลา
    </div>
  </div>

  <section class="admin-card admin-feature-card">
    <form
      id="revision-form"
      action="{{ $isEditing ? route('admin.article-revisions.update', $revision) : route('admin.articles.revisions.store', $article) }}"
      method="POST"
      class="admin-form"
    >
      @csrf
      <input type="hidden" id="rev_land_path" name="land_path" value="{{ $landCover }}" />
      <input type="hidden" id="rev_sq_path" name="sq_path" value="{{ $sqCover }}" />

      <div class="rev-grid-2">
        <div class="admin-field">
          <label for="scheduled_at">วันและเวลาที่จะให้อัปเดตทับอัตโนมัติ (เวลาไทย)</label>
          <input type="datetime-local" id="scheduled_at" name="scheduled_at" class="admin-input" value="{{ $scheduledValue }}" required />
        </div>

        <div class="admin-field">
          <label for="change_note">บันทึกการอัปเดต (แสดงให้ทีมงานและผู้อ่านเห็นความสดใหม่)</label>
          <input type="text" id="change_note" name="change_note" class="admin-input" value="{{ old('change_note', $isEditing ? $revision->change_note : '') }}" placeholder="เช่น ฉบับอัปเดตวันวาเลนไทน์ 2028 • เพิ่ม 5 การ์ดคู่เลขความรัก" maxlength="255" />
        </div>
      </div>

      <div class="admin-field" style="margin-top:16px;">
        <label style="display:inline-flex; align-items:center; gap:8px; cursor:pointer; font-weight:600;">
          <input type="checkbox" name="is_auto_post" value="1" {{ old('is_auto_post', $isEditing ? $revision->is_auto_post : true) ? 'checked' : '' }} style="width:18px; height:18px; accent-color:#7c3aed;" />
          <span>แชร์ไปยัง Facebook Page และส่งแจ้งเตือน LINE กลุ่มอัตโนมัติเมื่อถึงเวลาอัปเดต</span>
        </label>
      </div>

      <div class="admin-field" style="margin-top:20px;">
        <label>รูปแบบบทความสำหรับฉบับอัปเดตนี้ (สามารถเปลี่ยนรูปแบบตอนถึงเวลาอัปเดตได้)</label>
        <div class="rev-layout-grid">
          <label class="rev-layout-option {{ $selectedLayout === 'standard' ? 'is-active' : '' }}" data-layout-card="standard">
            <input type="radio" name="layout_type" value="standard" {{ $selectedLayout === 'standard' ? 'checked' : '' }} />
            <div>
              <strong>บทความ 1 รูป (Standard)</strong>
              <span>รูปปก 1 ชุด + เนื้อหา HTML + กลุ่มเบอร์แนะนำท้ายบทความ</span>
            </div>
          </label>
          <label class="rev-layout-option {{ $selectedLayout === 'multi_card' ? 'is-active' : '' }}" data-layout-card="multi_card">
            <input type="radio" name="layout_type" value="multi_card" {{ $selectedLayout === 'multi_card' ? 'checked' : '' }} />
            <div>
              <strong>บทความหลายรูป (Multi-Card)</strong>
              <span>รูปปก Hero 16:9 + การ์ดเนื้อหาหลายรูป + โซนเบอร์ว่างจริงด้านล่าง</span>
            </div>
          </label>
        </div>
      </div>

      <div class="admin-field" style="margin-top:20px;">
        <label for="rev-title">หัวข้อบทความใหม่</label>
        <input type="text" id="rev-title" name="title" class="admin-input" value="{{ old('title', $formSource->title) }}" required />
      </div>

      <div class="admin-field" style="margin-top:16px;">
        <label for="rev-excerpt">คำเกริ่นสั้น (Excerpt)</label>
        <textarea id="rev-excerpt" name="excerpt" class="admin-input" style="min-height: 70px; padding-top: 10px;">{{ old('excerpt', $formSource->excerpt) }}</textarea>
      </div>

      <div id="rev-standard-fields" style="margin-top:20px; {{ $selectedLayout === 'multi_card' ? 'display:none;' : '' }}">
        <div class="admin-field">
          <label for="rev-content">เนื้อหาบทความ (HTML)</label>
          <textarea id="rev-content" name="content" class="admin-input" style="min-height: 280px; font-family: inherit; line-height: 1.7; padding-top: 12px;">{{ old('content', $formSource->content) }}</textarea>
        </div>
        @include('admin.partials.article-recommended-numbers-editor', ['article' => $formSource])
      </div>

      <div id="rev-multicard-fields" style="margin-top:20px; {{ $selectedLayout === 'multi_card' ? '' : 'display:none;' }}">
        @include('admin.partials.article-card-sections-editor', ['article' => $formSource])
        <div class="admin-field" style="margin-top:16px;">
          <label for="rev-content-multi">บทนำ / สรุปเพิ่มเติมด้านล่างการ์ด (ไม่บังคับ, HTML)</label>
          <textarea id="rev-content-multi" name="content_multi" class="admin-input" style="min-height: 160px; padding-top: 10px;">{{ old('content_multi', $formSource->content) }}</textarea>
        </div>
      </div>

      <div class="rev-grid-2" style="margin-top:24px;">
        <div class="admin-field">
          <label>รูปปกแนวนอน (16:9)</label>
          <input type="file" accept="image/*" class="admin-input" onchange="uploadRevisionCover(this, 'rev_land_path', 'rev_land_preview')" />
          <p class="admin-muted" style="font-size:12px; margin:6px 0 0;">พาธปัจจุบัน: <code id="rev_land_path_label">{{ $landCover ?: '-' }}</code></p>
          <img id="rev_land_preview" class="rev-cover-preview" src="{{ $landCover ? \Illuminate\Support\Facades\Storage::disk('public')->url($landCover) : '' }}" style="{{ $landCover ? '' : 'display:none;' }}" alt="รูปปกแนวนอน" />
        </div>

        <div class="admin-field">
          <label>รูปปกจัตุรัส (1:1)</label>
          <input type="file" accept="image/*" class="admin-input" onchange="uploadRevisionCover(this, 'rev_sq_path', 'rev_sq_preview')" />
          <p class="admin-muted" style="font-size:12px; margin:6px 0 0;">พาธปัจจุบัน: <code id="rev_sq_path_label">{{ $sqCover ?: '-' }}</code></p>
          <img id="rev_sq_preview" class="rev-cover-preview" src="{{ $sqCover ? \Illuminate\Support\Facades\Storage::disk('public')->url($sqCover) : '' }}" style="{{ $sqCover ? '' : 'display:none;' }}" alt="รูปปกจัตุรัส" />
        </div>
      </div>

      <div class="admin-field" style="margin-top:20px;">
        <label>SEO Meta Description</label>
        <input type="text" name="meta_description" class="admin-input" value="{{ old('meta_description', $formSource->meta_description) }}" />
      </div>

      <div class="rev-grid-2" style="margin-top:16px;">
        <div class="admin-field">
          <label>Keywords</label>
          <input type="text" name="keywords" class="admin-input" value="{{ old('keywords', $formSource->keywords) }}" />
        </div>
        <div class="admin-field">
          <label>LSI Keywords</label>
          <input type="text" name="lsi_keywords" class="admin-input" value="{{ old('lsi_keywords', $formSource->lsi_keywords) }}" />
        </div>
      </div>

      <div style="display:flex; flex-wrap:wrap; gap:12px; margin-top:28px; padding-top:20px; border-top:1px solid #e2e8f0;">
        <button type="submit" class="admin-button" style="background:#7c3aed; border-color:#7c3aed; color:#fff;">
          {{ $isEditing ? 'บันทึกการแก้ไขฉบับอัปเดต' : 'บันทึกคิวอัปเดตล่วงหน้า' }}
        </button>
        <a href="{{ route('admin.articles.edit', $article) }}" class="admin-button admin-button--muted">ยกเลิก</a>
      </div>
    </form>
  </section>

  <script>
    (() => {
      const radios = document.querySelectorAll('input[name="layout_type"]');
      const standardWrap = document.getElementById('rev-standard-fields');
      const multiWrap = document.getElementById('rev-multicard-fields');
      const cards = document.querySelectorAll('[data-layout-card]');

      function syncLayout() {
        const selected = document.querySelector('input[name="layout_type"]:checked')?.value || 'standard';
        standardWrap.style.display = selected === 'multi_card' ? 'none' : '';
        multiWrap.style.display = selected === 'multi_card' ? '' : 'none';
        cards.forEach((c) => c.classList.toggle('is-active', c.dataset.layoutCard === selected));
      }

      radios.forEach((r) => r.addEventListener('change', syncLayout));
      syncLayout();
    })();

    async function uploadRevisionCover(input, targetInputId, previewImgId) {
      const file = input.files && input.files[0];
      if (!file) return;

      const formData = new FormData();
      formData.append('image', file);

      try {
        const res = await fetch('/p/img', {
          method: 'POST',
          headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
          body: formData,
        });
        const data = await res.json();
        if (data && data.path) {
          document.getElementById(targetInputId).value = data.path;
          const label = document.getElementById(targetInputId + '_label');
          if (label) label.textContent = data.path;
          const img = document.getElementById(previewImgId);
          if (img && data.url) {
            img.src = data.url;
            img.style.display = 'block';
          }
        } else {
          alert('อัปโหลดรูปไม่สำเร็จ กรุณาลองใหม่');
        }
      } catch (e) {
        alert('เกิดข้อผิดพลาดระหว่างอัปโหลดรูป');
      }
    }
  </script>
@endsection
