@php
  $isPreview = !$article->is_published || ($article->published_at && $article->published_at->gt(now('Asia/Bangkok')));
  $viewUrl = $isPreview
      ? URL::temporarySignedRoute('articles.signed-preview', now()->addHours(24), ['article' => $article])
      : route('articles.show', $article->slug);
  $lineShareTestMode = (bool) config('services.line.test_mode', false)
      && trim((string) config('services.line.admin_user_id', '')) !== '';
  $lineGroupConfirmMessage = $lineShareTestMode
      ? "ขณะนี้เปิดโหมดทดสอบอยู่\nข้อความจะส่งผ่าน LINE OA เข้าแชทส่วนตัวของคุณคนเดียว (เห็นคนเดียว ไม่ใช่ Broadcast และยังไม่ส่งเข้ากลุ่ม)\n\nยืนยันส่งทดสอบบทความนี้?"
      : 'ยืนยันส่งบทความนี้เข้ากลุ่ม LINE?';
@endphp
<details class="row-action-dropdown">
  <summary class="row-action-trigger" aria-label="จัดการบทความ">
    <span>จัดการ</span>
    <svg class="row-action-chevron" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.2" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 8.25l-7.5 7.5-7.5-7.5" /></svg>
  </summary>

  <div class="row-action-menu">
    <a href="{{ $viewUrl }}" target="_blank" class="row-action-item article-action-preview">
      <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.644C3.399 8.049 7.31 5 12 5s8.601 3.049 9.964 6.678c.07.234.07.468 0 .702-1.364 3.629-5.275 6.678-9.964 6.678s-8.601-3.049-9.964-6.678z" /><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /></svg>
      <span>{{ $isPreview ? 'ดูตัวอย่าง' : 'ดูบนเว็บไซต์' }}</span>
    </a>

    <a href="{{ route('admin.articles.edit', $article) }}" class="row-action-item article-action-edit">
      <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0115.75 21H5.25A2.25 2.25 0 013 18.75V8.25A2.25 2.25 0 015.25 6H10" /></svg>
      <span>แก้ไขบทความ</span>
    </a>

    <a href="{{ route('admin.articles.revisions.create', $article) }}" class="row-action-item" style="color:#6d28d9;">
      <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0l3.181 3.183a8.25 8.25 0 0013.803-3.7M4.031 9.865a8.25 8.25 0 0113.803-3.7l3.181 3.182m0-4.991v4.99" /></svg>
      <span>ตั้งเวลาอัปเดต URL เดิม</span>
    </a>

    @if(!empty($linkedPlan) && session('admin_user_role') === \App\Models\User::ROLE_MANAGER)
      <button type="button" class="row-action-item" onclick="this.closest('details').removeAttribute('open'); openEditPlanModal({{ $linkedPlan->toJson() }})">
        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5" /></svg>
        <span>แก้ไขแผนงาน</span>
      </button>
    @endif

    <div class="row-action-divider"></div>
    <div class="row-action-section-label">แชร์บทความ</div>

    @if($article->is_published)
      @if($isLotteryArticle)
        <form id="share-social-form-{{ $article->id }}" action="{{ route('admin.articles.share-social', $article) }}" method="POST" style="margin:0;">
          @csrf
          <input type="hidden" name="manual_image_url" id="share-social-image-{{ $article->id }}">
          <input type="hidden" name="confirmation" value="">
          <button type="button" id="btn-share-social-{{ $article->id }}" class="row-action-item row-action-item--fb" data-article-title="{{ $article->title }}" onclick="renderAndShareSocial(this, '{{ $article->id }}', '{{ $article->cover_image_square_path }}', '{{ $article->cover_image_landscape_path }}', '{{ route('admin.articles.upload-rendered-image', $article) }}', '{{ route('admin.articles.report-render-error', $article) }}', {{ $lotteryIsComplete ? 1 : 0 }})">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M7.217 10.907a2.25 2.25 0 100-3.182 2.25 2.25 0 000 3.182zM16.783 6.182a2.25 2.25 0 100-3.182 2.25 2.25 0 000 3.182zM7.217 17.818a2.25 2.25 0 100-3.182 2.25 2.25 0 000 3.182zM8.59 9.59l6.82-3.18M8.59 14.41l6.82 3.18" /></svg>
            <span>แชร์ Facebook Page</span>
          </button>
        </form>
      @else
        <form action="{{ route('admin.articles.share-social', $article) }}" method="POST" style="margin:0;" data-confirm-channel="Facebook Page" data-confirm-title="{{ $article->title }}" data-confirm-warning="บทความนี้จะถูกโพสต์สาธารณะไปยัง Facebook Page ทันที" onsubmit="return handleShareConfirmSubmit(event, this)">
          @csrf
          <input type="hidden" name="manual_image_url" value="{{ $article->cover_image_landscape_path ?: ($article->cover_image_path ?: $article->cover_image_square_path) }}">
          <input type="hidden" name="confirmation" value="">
          <button type="submit" class="row-action-item row-action-item--fb">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M7.217 10.907a2.25 2.25 0 100-3.182 2.25 2.25 0 000 3.182zM16.783 6.182a2.25 2.25 0 100-3.182 2.25 2.25 0 000 3.182zM7.217 17.818a2.25 2.25 0 100-3.182 2.25 2.25 0 000 3.182zM8.59 9.59l6.82-3.18M8.59 14.41l6.82 3.18" /></svg>
            <span>แชร์ Facebook Page</span>
          </button>
        </form>
      @endif

      <form action="{{ route('admin.articles.share-ig', $article) }}" method="POST" style="margin:0;" data-confirm-channel="Instagram" data-confirm-title="{{ $article->title }}" data-confirm-warning="บทความนี้จะถูกโพสต์สาธารณะไปยังบัญชี Instagram Business ทันที{{ $article->isMultiCard() ? ' (รูปแบบ Carousel หลายรูป)' : '' }}" onsubmit="return handleShareConfirmSubmit(event, this)">
        @csrf
        <input type="hidden" name="manual_image_url" value="{{ $article->cover_image_square_path ?: ($article->cover_image_path ?: $article->cover_image_landscape_path) }}">
        <input type="hidden" name="confirmation" value="">
        <button type="submit" class="row-action-item row-action-item--ig">
          <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><rect x="3" y="3" width="18" height="18" rx="5" /><circle cx="12" cy="12" r="4" /><circle cx="17.5" cy="6.5" r="1" fill="currentColor" stroke="none" /></svg>
          <span>{{ $article->ig_posted_at ? 'แชร์ Instagram อีกครั้ง' : 'แชร์ Instagram' }}</span>
        </button>
      </form>

      <form action="{{ route('admin.articles.share-line', $article) }}" method="POST" style="margin:0;" data-confirm-message="{{ $lineGroupConfirmMessage }}" onsubmit="return confirm(this.dataset.confirmMessage)">
        @csrf
        <input type="hidden" name="manual_image_url" value="{{ $article->cover_image_square_path ? \Illuminate\Support\Facades\Storage::disk('public')->url($article->cover_image_square_path) : ($article->cover_image_path ? \Illuminate\Support\Facades\Storage::disk('public')->url($article->cover_image_path) : '') }}">
        <button type="submit" class="row-action-item row-action-item--line">
          <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M8.625 12a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0H8.25m4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0H12m4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0h-.375M21 12c0 4.556-4.03 8.25-9 8.25a9.764 9.764 0 01-2.555-.337A5.972 5.972 0 015.41 20.97a5.969 5.969 0 01-.474-.065 4.48 4.48 0 00.978-2.025c.09-.457-.133-.901-.467-1.226C3.93 16.178 3 14.189 3 12c0-4.556 4.03-8.25 9-8.25s9 3.694 9 8.25z" /></svg>
          <span>ส่ง LINE (กลุ่ม)</span>
        </button>
      </form>

      @if($article->is_line_broadcasted)
        <button type="button" disabled class="row-action-item row-action-item--disabled" title="บทความนี้ถูก Broadcast ไปแล้ว">
          <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M10.34 15.84c-.688-.06-1.386-.09-2.09-.09H7.5a4.5 4.5 0 110-9h.75c.704 0 1.402-.03 2.09-.09m0 9.18c.253.962.584 1.892.985 2.783.247.55.06 1.21-.463 1.511l-.657.38c-.551.318-1.26.117-1.527-.461a20.845 20.845 0 01-1.44-4.282m3.102.069a18.03 18.03 0 01-.59-4.59c0-1.586.205-3.124.59-4.59m0 9.18a23.848 23.848 0 018.835 2.535M10.34 6.66a23.847 23.847 0 008.835-2.535m0 0A23.74 23.74 0 0018.795 3m.38 1.125a23.91 23.91 0 011.014 5.395m-1.014 8.855c-.118.38-.245.754-.38 1.125m.38-1.125a23.91 23.91 0 001.014-5.395m0-3.46c.495.413.811 1.035.811 1.73 0 .695-.316 1.317-.811 1.73m0-3.46a24.347 24.347 0 010 3.46" /></svg>
          <span>Broadcast แล้ว</span>
        </button>
      @else
        <form action="{{ route('admin.articles.broadcast-line', $article) }}" method="POST" style="margin:0;" data-confirm-channel="LINE Official (Broadcast ผู้ติดตามทั้งหมด)" data-confirm-title="{{ $article->title }}" data-confirm-warning="ข้อความจะถูกส่งหาผู้ติดตาม LINE Official ทุกคนทันที และไม่สามารถดึงข้อความกลับได้" onsubmit="return handleShareConfirmSubmit(event, this)">
          @csrf
          <input type="hidden" name="confirmation" value="">
          <button type="submit" class="row-action-item row-action-item--broadcast">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M10.34 15.84c-.688-.06-1.386-.09-2.09-.09H7.5a4.5 4.5 0 110-9h.75c.704 0 1.402-.03 2.09-.09m0 9.18c.253.962.584 1.892.985 2.783.247.55.06 1.21-.463 1.511l-.657.38c-.551.318-1.26.117-1.527-.461a20.845 20.845 0 01-1.44-4.282m3.102.069a18.03 18.03 0 01-.59-4.59c0-1.586.205-3.124.59-4.59m0 9.18a23.848 23.848 0 018.835 2.535M10.34 6.66a23.847 23.847 0 008.835-2.535m0 0A23.74 23.74 0 0018.795 3m.38 1.125a23.91 23.91 0 011.014 5.395m-1.014 8.855c-.118.38-.245.754-.38 1.125m.38-1.125a23.91 23.91 0 001.014-5.395m0-3.46c.495.413.811 1.035.811 1.73 0 .695-.316 1.317-.811 1.73m0-3.46a24.347 24.347 0 010 3.46" /></svg>
            <span>Broadcast LINE OA (ผู้ติดตามทั้งหมด)</span>
          </button>
        </form>
      @endif
    @else
      <button type="button" disabled class="row-action-item row-action-item--disabled article-action-share is-disabled" title="กรุณาเผยแพร่บทความก่อนจึงจะแชร์ได้">
        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M7.217 10.907a2.25 2.25 0 100-3.182 2.25 2.25 0 000 3.182zM16.783 6.182a2.25 2.25 0 100-3.182 2.25 2.25 0 000 3.182zM7.217 17.818a2.25 2.25 0 100-3.182 2.25 2.25 0 000 3.182zM8.59 9.59l6.82-3.18M8.59 14.41l6.82 3.18" /></svg>
        <span>เผยแพร่ก่อนเพื่อแชร์</span>
      </button>
    @endif

    @if(session('admin_user_role') === \App\Models\User::ROLE_MANAGER)
      <div class="row-action-divider"></div>
      <form action="{{ route('admin.articles.delete', $article) }}" method="POST" style="margin:0;" onsubmit="return confirm('ยืนยันลบบทความนี้? การลบจะลบไฟล์รูปและคอมเมนต์ที่เกี่ยวข้องด้วย')">
        @csrf
        @method('DELETE')
        <button type="submit" class="row-action-item row-action-item--danger article-action-delete" title="ลบบทความ">
          <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0" /></svg>
          <span>ลบบทความ</span>
        </button>
      </form>
    @endif
  </div>
</details>
