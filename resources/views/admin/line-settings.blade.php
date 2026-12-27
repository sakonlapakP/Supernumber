@extends('layouts.admin')

@section('title', 'Supernumber Admin | ตั้งค่า LINE')

@section('content')
  <div class="admin-page-head">
    <div>
      <h1>ตั้งค่าการเชื่อมต่อ API</h1>
      <p class="admin-subtitle">จัดการตั้งค่า LINE, Facebook และเครื่องมือดูแลรักษาระบบ</p>
    </div>
    @if (($settings['LINE_NOTIFICATION_TEST_MODE'] ?? '') === 'true' || ($settings['LINE_NOTIFICATION_TEST_MODE'] ?? '') == '1')
      <div style="background: #fffbeb; border: 1px solid #f59e0b; color: #b45309; padding: 8px 16px; border-radius: 12px; font-weight: 700; display: flex; align-items: center; gap: 8px; font-size: 0.95rem;">
        <span style="display: inline-block; width: 10px; height: 10px; background: #f59e0b; border-radius: 50%; animation: pulse 2s infinite;"></span>
        เปิดโหมดทดสอบอยู่ (แจ้งเตือนจะส่งไปที่ {{ $settings['LINE_ADMIN_USER_ID'] ?? 'ID ส่วนตัว' }})
      </div>
      <style>
        @keyframes pulse {
          0% { opacity: 1; transform: scale(1); }
          50% { opacity: 0.5; transform: scale(1.2); }
          100% { opacity: 1; transform: scale(1); }
        }
      </style>
    @endif
  </div>

  @if (session('status_message'))
    <div class="admin-alert admin-alert--success">{{ session('status_message') }}</div>
  @endif

  @if ($errors->any())
    <div class="admin-alert admin-alert--error">{{ $errors->first() }}</div>
  @endif

  <form class="admin-form" action="{{ route('admin.line-settings.update') }}" method="post">
    @csrf
    
    <section class="admin-card admin-feature-card">
      <div class="admin-page-head" style="margin-bottom: 18px;">
        <div>
          <h2 style="margin: 0; font-size: 1.1rem;">ตั้งค่า LINE Messaging API</h2>
        </div>
      </div>

      <div class="admin-field">
        <label for="line_channel_access_token">LINE_CHANNEL_ACCESS_TOKEN</label>
        <textarea
          id="line_channel_access_token"
          class="admin-input"
          name="line_channel_access_token"
          rows="4"
          placeholder="ใส่ Channel access token ของ LINE Messaging API"
        >{{ old('line_channel_access_token', $settings['LINE_CHANNEL_ACCESS_TOKEN'] ?? '') }}</textarea>
        <p class="admin-muted" style="margin: 8px 0 0; font-size: 0.9rem;">ค่านี้จะถูกเขียนลงไฟล์ `.env` และใช้เป็น token หลักสำหรับส่ง LINE push message</p>
      </div>

      <div class="admin-field">
        <label for="line_channel_secret">LINE_CHANNEL_SECRET</label>
        <input
          id="line_channel_secret"
          class="admin-input"
          type="text"
          name="line_channel_secret"
          value="{{ old('line_channel_secret', $settings['LINE_CHANNEL_SECRET'] ?? '') }}"
          placeholder="ใส่ Channel secret สำหรับตรวจสอบ X-Line-Signature"
        />
        <p class="admin-muted" style="margin: 8px 0 0; font-size: 0.9rem;">ค่านี้ใช้ตรวจสอบว่า webhook มาจาก LINE จริง ถ้ายังไม่ใส่ ระบบจะรับ webhook ได้แต่จะไม่ verify signature</p>
      </div>

      <div class="admin-field">
        <label for="line_group_id">LINE_GROUP_ID</label>
        <input
          id="line_group_id"
          class="admin-input"
          type="text"
          name="line_group_id"
          value="{{ old('line_group_id', $settings['LINE_GROUP_ID'] ?? '') }}"
          placeholder="เช่น Cxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx"
        />
        <p class="admin-muted" style="margin: 8px 0 0; font-size: 0.9rem;">ค่านี้เป็น default/fallback group สำหรับระบบ LINE ทั้งหมด ถ้าไม่ได้ตั้งค่า group override ราย event</p>
      </div>

      <div class="admin-field">
        <label for="line_lottery_group_id">LINE_LOTTERY_GROUP_ID</label>
        <input
          id="line_lottery_group_id"
          class="admin-input"
          type="text"
          name="line_lottery_group_id"
          value="{{ old('line_lottery_group_id', $settings['LINE_LOTTERY_GROUP_ID'] ?? '') }}"
          placeholder="เว้นว่างได้ ถ้าต้องการใช้ LINE_GROUP_ID ตัวหลัก"
        />
        <p class="admin-muted" style="margin: 8px 0 0; font-size: 0.9rem;">ถ้าตั้งค่านี้ ระบบจะแจ้งผลหวยเข้ากลุ่มนี้โดยเฉพาะ เมื่อผลออกครบแล้วครั้งแรกของงวดนั้น</p>
      </div>

      <div class="admin-field" style="border: 2px solid #f59e0b; background: #fffbeb; padding: 18px; border-radius: 14px; margin-top: 18px;">
        <label style="display: flex; align-items: center; gap: 10px; cursor: pointer;">
          <input
            type="checkbox"
            name="line_notification_test_mode"
            value="1"
            {{ (old('line_notification_test_mode', $settings['LINE_NOTIFICATION_TEST_MODE'] ?? '') === 'true' || old('line_notification_test_mode', $settings['line_notification_test_mode'] ?? '') == '1') ? 'checked' : '' }}
          />
          <strong style="color: #b45309; font-size: 1.05rem;">เปิดโหมดทดสอบ (ส่งเข้า LINE ส่วนตัวคนเดียว)</strong>
        </label>
        <p class="admin-muted" style="margin: 8px 0 0; font-size: 0.9rem; color: #b45309;">* เมื่อเปิดโหมดนี้ ทุกข้อความ (หวย/ออเดอร์) จะไม่ลงกลุ่ม แต่จะส่งไปที่ User ID ด้านล่างแทน</p>
      </div>

      <div class="admin-field">
        <label for="line_admin_user_id">LINE_ADMIN_USER_ID (สำหรับโหมดทดสอบ)</label>
        <input
          id="line_admin_user_id"
          class="admin-input"
          type="text"
          name="line_admin_user_id"
          value="{{ old('line_admin_user_id', $settings['LINE_ADMIN_USER_ID'] ?? '') }}"
          placeholder="เช่น Uxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx"
        />
        <p class="admin-muted" style="margin: 8px 0 0; font-size: 0.9rem;">ไอดีส่วนตัวที่จะรับการแจ้งเตือนเมื่อเปิดโหมดทดสอบ</p>
      </div>

      <div class="admin-muted" style="margin-bottom: 18px; font-size: 0.92rem;">
        หลังบันทึก ระบบจะ clear config cache ให้ทันที
      </div>

    </section>

    <section class="admin-card admin-feature-card" style="margin-top: 18px;">
      <div class="admin-page-head" style="margin-bottom: 18px;">
        <div>
          <h2 style="margin: 0; font-size: 1.1rem;">ตั้งค่า Facebook Graph API</h2>
          <p class="admin-subtitle" style="margin-top: 6px;">สำหรับการแชร์บทความไปที่ Facebook Page อัตโนมัติเมื่อกดเผยแพร่</p>
        </div>
      </div>

      <div class="admin-field">
        <label for="fb_page_id">FB_PAGE_ID</label>
        <input
          id="fb_page_id"
          class="admin-input"
          type="text"
          name="fb_page_id"
          value="{{ old('fb_page_id', $settings['FB_PAGE_ID'] ?? '') }}"
          placeholder="เช่น 123456789012345"
        />
        <p class="admin-muted" style="margin: 8px 0 0; font-size: 0.9rem;">ไอดีของ Facebook Page ที่ต้องการให้ระบบแชร์บทความไป</p>
      </div>

      <div class="admin-field">
        <label for="fb_page_access_token">FB_PAGE_ACCESS_TOKEN</label>
        <textarea
          id="fb_page_access_token"
          class="admin-input"
          name="fb_page_access_token"
          rows="4"
          placeholder="ใส่ Page Access Token (แบบ Long-lived) จาก Facebook Developer"
        >{{ old('fb_page_access_token', $settings['FB_PAGE_ACCESS_TOKEN'] ?? '') }}</textarea>
        <p class="admin-muted" style="margin: 8px 0 0; font-size: 0.9rem;">ต้องมีสิทธิ์ (Permissions) อย่างน้อย: <code>pages_manage_posts</code>, <code>pages_read_engagement</code></p>
      </div>

    </section>

    <section class="admin-card admin-feature-card" style="margin-top: 18px;">
      <div class="admin-page-head" style="margin-bottom: 18px;">
        <div>
          <h2 style="margin: 0; font-size: 1.1rem;">ตั้งค่า Instagram Graph API</h2>
          <p class="admin-subtitle" style="margin-top: 6px;">สำหรับการแชร์บทความไปยังบัญชี Instagram Business (รองรับทั้งโพสต์รูปเดี่ยวและ Carousel หลายรูป)</p>
        </div>
      </div>

      <div class="admin-field">
        <label for="ig_business_account_id">IG_BUSINESS_ACCOUNT_ID</label>
        <input
          id="ig_business_account_id"
          class="admin-input"
          type="text"
          name="ig_business_account_id"
          value="{{ old('ig_business_account_id', $settings['IG_BUSINESS_ACCOUNT_ID'] ?? '') }}"
          placeholder="เช่น 17841400000000000"
        />
        <p class="admin-muted" style="margin: 8px 0 0; font-size: 0.9rem;">ไอดีบัญชี Instagram Business ที่ผูกกับ Facebook Page</p>
      </div>

      <div class="admin-field">
        <label for="ig_access_token">IG_ACCESS_TOKEN (ไม่บังคับ — หากเว้นว่างจะใช้ FB_PAGE_ACCESS_TOKEN แทน)</label>
        <textarea
          id="ig_access_token"
          class="admin-input"
          name="ig_access_token"
          rows="4"
          placeholder="เว้นว่างเพื่อใช้ FB_PAGE_ACCESS_TOKEN หรือใส่ Token แยกสำหรับ Instagram"
        >{{ old('ig_access_token', $settings['IG_ACCESS_TOKEN'] ?? '') }}</textarea>
        <p class="admin-muted" style="margin: 8px 0 0; font-size: 0.9rem;">Token ที่ใช้ต้องมีสิทธิ์ (Permissions): <code>instagram_basic</code>, <code>instagram_content_publish</code></p>
      </div>

    </section>

    <div style="margin-top: 24px;">
      <button type="submit" class="admin-button" style="width: 100%; font-size: 1.1rem; padding: 12px;">บันทึกการตั้งค่าทั้งหมด (LINE, Facebook &amp; Instagram)</button>
    </div>
  </form>

  <section class="admin-card admin-feature-card" style="margin-top: 18px;">
    <div class="admin-page-head" style="margin-bottom: 18px;">
      <div>
        <h2 style="margin: 0; font-size: 1.1rem;">เครื่องมือผลหวย</h2>
        <p class="admin-subtitle" style="margin-top: 6px;">ใช้ปุ่มนี้เพื่อ force เรียก `lottery:fetch-latest --force` ในกรณีงวดเลื่อนเพราะวันหยุดหรืออยากสั่งดึงผลทันที</p>
      </div>
    </div>

    <div class="admin-muted" style="margin-bottom: 14px; font-size: 0.92rem;">
      @if ($latestLotteryResult)
        @php
          $lotteryDrawDate = $latestLotteryResult->source_draw_date ?? $latestLotteryResult->draw_date;
        @endphp
        งวดล่าสุด:
        {{ $lotteryDrawDate?->timezone('Asia/Bangkok')->format('d/m/Y') ?? '-' }}
        |
        สถานะ:
        {{ $latestLotteryResult->is_complete ? 'ครบถ้วน' : 'ยังไม่ครบ' }}
        |
        ดึงล่าสุด:
        {{ optional($latestLotteryResult->fetched_at)->timezone('Asia/Bangkok')->format('d/m/Y H:i') ?: '-' }}
      @else
        ยังไม่มีประวัติการดึงผลหวยในระบบ
      @endif
    </div>

    <form action="{{ route('admin.lottery.fetch-force') }}" method="post" style="margin: 0;">
      @csrf
      <button type="submit" class="admin-button">เรียก Lottery API ทันที</button>
    </form>

    @if (session('lottery_force_output'))
      <pre style="margin-top: 16px; padding: 14px 16px; border-radius: 14px; background: #0f172a; color: #e2e8f0; font-size: 0.9rem; white-space: pre-wrap; overflow-x: auto;">{{ session('lottery_force_output') }}</pre>
    @endif
  </section>

  <section class="admin-card admin-feature-card" style="margin-top: 18px;">
    <div class="admin-field">
      <label for="line_webhook_url">ลิงก์ Webhook</label>
      <input id="line_webhook_url" class="admin-input" type="text" value="{{ $webhookUrl }}" readonly />
      <p class="admin-muted" style="margin: 8px 0 0; font-size: 0.9rem;">นำ URL นี้ไปใส่ใน LINE Developers > Messaging API > Webhook URL แล้วเปิด `Use webhook` และ `Allow bot to join group chats`</p>
      @if (! str_starts_with($webhookUrl, 'https://'))
        <p style="margin: 10px 0 0; color: #b45309; font-size: 0.92rem;">Webhook URL นี้ยังไม่ใช่ `https://` แบบ public ซึ่ง LINE จะไม่ยอมยิงเข้ามา ต้องใช้งานผ่านโดเมน public HTTPS เท่านั้น</p>
      @endif
    </div>
  </section>

  <section class="admin-card admin-table-card" style="margin-top: 18px;">
    <div style="padding: 18px 20px 0;">
      <h2 style="margin: 0; font-size: 1.1rem;">เหตุการณ์ Webhook ล่าสุด</h2>
      <p class="admin-subtitle" style="margin-top: 6px;">ถ้ามีข้อความจากกลุ่มเข้ามา จะเห็น `groupId` ที่นี่ และกดเอาไปใช้เป็น `LINE_GROUP_ID` ได้ทันที</p>
    </div>

    <div class="admin-table-wrap">
      <table class="admin-table" style="table-layout: fixed;">
        <thead>
          <tr>
            <th style="width: 170px;">เวลา</th>
            <th style="width: 120px;">เหตุการณ์</th>
            <th style="width: 110px;">แหล่งที่มา</th>
            <th style="width: 200px;">Group ID</th>
            <th style="width: 200px;">User ID</th>
            <th style="width: 120px;">ลายเซ็น</th>
            <th>จัดการ</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($webhookEvents as $event)
            <tr>
              <td>{{ optional($event->received_at)->format('Y-m-d H:i:s') ?: '-' }}</td>
              <td>{{ $event->event_type ?: '-' }}</td>
              <td>{{ $event->source_type ?: '-' }}</td>
              <td style="word-break: break-all;">{{ $event->group_id ?: '-' }}</td>
              <td style="word-break: break-all;">{{ $event->user_id ?: '-' }}</td>
              <td>
                @if ($event->signature_valid === true)
                  ถูกต้อง
                @elseif ($event->signature_valid === false)
                  ไม่ถูกต้อง
                @else
                  ยังไม่ตั้งค่า
                @endif
              </td>
              <td>
                @if ($event->group_id)
                  <form action="{{ route('admin.line-settings.apply-group-id') }}" method="post" style="margin: 0; display: inline-block;">
                    @csrf
                    <input type="hidden" name="group_id" value="{{ $event->group_id }}" />
                    <button type="submit" class="admin-button admin-button--compact">ใช้เลขกลุ่ม</button>
                  </form>
                @endif

                @if ($event->user_id)
                  <button
                    type="button"
                    class="admin-button admin-button--compact admin-button--secondary"
                    onclick="copyToClipboard('{{ $event->user_id }}', this)"
                  >คัดลอก User ID</button>
                @endif

                @if (!$event->group_id && !$event->user_id)
                  <span class="admin-muted">-</span>
                @endif
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="7" class="admin-muted">ยังไม่มี webhook event เข้ามา ให้ตั้ง Webhook URL แล้วส่งข้อความจากกลุ่ม LINE สัก 1 ข้อความ</td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </section>
	  <section class="admin-card admin-feature-card" style="margin-top: 18px;">
	    <div class="admin-page-head" style="margin-bottom: 18px;">
	      <div>
	        <h2 style="margin: 0; font-size: 1.1rem;">เครื่องมือจัดการระบบ</h2>
	        <p class="admin-subtitle" style="margin-top: 6px;">ใช้สำหรับสแกนหาไฟล์รูปภาพที่อาจจะหายไปหลังย้าย Server หรืออัปเดตระบบฐานข้อมูล</p>
	      </div>
	    </div>

	    <div style="display: flex; gap: 12px; flex-wrap: wrap;">
	      <a href="/admin/utils/storage-link" class="admin-button admin-button--muted">🔧 ซ่อมรูปแตก (Storage Link)</a>
	      <a href="/admin/utils/migrate" class="admin-button admin-button--secondary">🚀 อัปเกรดฐานข้อมูล / แก้ไขโครงสร้าง</a>
	      <form action="{{ route('admin.utils.optimize-clear') }}" method="post" style="margin: 0; display: inline-block;">
	        @csrf
	        <button type="submit" class="admin-button admin-button--secondary">🧹 ล้าง Cache (optimize:clear)</button>
	      </form>
	      <form action="{{ route('admin.utils.seed-holidays') }}" method="post" style="margin: 0; display: inline-block;" onsubmit="return confirm('ยืนยันสร้างบทความวันสำคัญปี 2569 ใหม่ทั้งหมด?')">
	        @csrf
	        <button type="submit" class="admin-button" style="background: #7c3aed;">📅 สร้างบทความวันสำคัญ (Seed Holidays)</button>
	      </form>
	    </div>

	    @if (session('seed_holidays_output'))
	      <pre style="margin-top: 16px; padding: 14px 16px; border-radius: 14px; background: #0f172a; color: #e2e8f0; font-size: 0.9rem; white-space: pre-wrap; overflow-x: auto;">{{ session('seed_holidays_output') }}</pre>
	    @endif
	  </section>

  <script>
    function copyToClipboard(text, btn) {
      navigator.clipboard.writeText(text).then(() => {
        const originalText = btn.innerText;
        btn.innerText = 'คัดลอกแล้ว!';
        btn.style.background = '#10b981';
        setTimeout(() => {
          btn.innerText = originalText;
          btn.style.background = '';
        }, 2000);
      });
    }
  </script>
@endsection
