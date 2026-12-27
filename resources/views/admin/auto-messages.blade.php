@extends('layouts.admin')

@section('title', 'Supernumber Admin | ตั้งค่าข้อความอัตโนมัติ')

@section('content')
  <div class="admin-page-head">
    <div>
      <h1>ตั้งค่าข้อความอัตโนมัติ</h1>
      <p class="admin-subtitle">จัดการข้อความ Template สำหรับหวยและบทความ ทั้งบนเว็บไซต์, LINE, Facebook และ Instagram</p>
    </div>
  </div>

  @if (session('status_message'))
    <div class="admin-alert admin-alert--success">{{ session('status_message') }}</div>
  @endif

  @if ($errors->any())
    <div class="admin-alert admin-alert--error">{{ $errors->first() }}</div>
  @endif

  <form class="admin-form" action="{{ route('admin.auto-messages.update') }}" method="post">
    @csrf
    
    <section class="admin-card admin-feature-card">
      <div class="admin-page-head" style="margin-bottom: 18px;">
        <div>
          <h2 style="margin: 0; font-size: 1.1rem;">Template สำหรับผลหวยรัฐบาล</h2>
        </div>
      </div>

      <div class="admin-field" style="margin-bottom: 24px;">
        <label for="lottery_msg_line">ข้อความแจ้งเตือนผลหวยอัตโนมัติใน LINE</label>
        <textarea
          id="lottery_msg_line"
          class="admin-input"
          name="lottery_msg_line"
          rows="8"
          placeholder="ใส่ Template ข้อความที่จะส่งเข้ากลุ่ม LINE เมื่อผลหวยออกครบ"
        >{{ old('lottery_msg_line', $settings['LOTTERY_MSG_LINE'] ?? '') }}</textarea>
        <div class="admin-muted" style="margin: 8px 0 0; font-size: 0.85rem; line-height: 1.5;">
          <strong>ตัวแปรที่ใช้ได้:</strong><br>
          <code>{draw_date}</code> (วันที่แบบสั้น), <code>{thai_draw_date}</code> (วันที่ไทยแบบเต็ม), 
          <code>{first_prize}</code> (รางวัลที่ 1), <code>{front_three}</code> (เลขหน้า 3 ตัว), 
          <code>{back_three}</code> (เลขท้าย 3 ตัว), <code>{last_two}</code> (เลขท้าย 2 ตัว), 
          <code>{near_first}</code> (ข้างเคียงรางวัลที่ 1)
        </div>
      </div>

      <div class="admin-field" style="margin-bottom: 24px;">
        <label for="lottery_msg_fb_lottery">ข้อความโพสต์ Facebook (บทความหวย)</label>
        <textarea
          id="lottery_msg_fb_lottery"
          class="admin-input"
          name="lottery_msg_fb_lottery"
          rows="6"
          placeholder="ใส่ Template สำหรับข้อความโพสต์ Facebook บทความหวย"
        >{{ old('lottery_msg_fb_lottery', $settings['LOTTERY_MSG_FB_LOTTERY'] ?? '') }}</textarea>
        <div class="admin-muted" style="margin: 8px 0 0; font-size: 0.85rem; line-height: 1.5;">
          <strong>ตัวแปรที่ใช้ได้:</strong><br>
          <code>{thai_draw_date}</code> (วันที่งวดแบบไทย), <code>{article_url}</code> (ลิงก์บทความ)
        </div>
      </div>

      <div class="admin-field" style="margin-bottom: 24px;">
        <label for="lottery_msg_fb_regular">ข้อความโพสต์ Facebook (บทความทั่วไป)</label>
        <textarea
          id="lottery_msg_fb_regular"
          class="admin-input"
          name="lottery_msg_fb_regular"
          rows="4"
          placeholder="ใส่ Template สำหรับข้อความโพสต์ Facebook บทความทั่วไป"
        >{{ old('lottery_msg_fb_regular', $settings['LOTTERY_MSG_FB_REGULAR'] ?? '') }}</textarea>
        <div class="admin-muted" style="margin: 8px 0 0; font-size: 0.85rem; line-height: 1.5;">
          <strong>ตัวแปรที่ใช้ได้:</strong><br>
          <code>{title}</code> (หัวข้อบทความ), <code>{excerpt}</code> (สรุปเนื้อหา), <code>{article_url}</code> (ลิงก์บทความ)
        </div>
      </div>

      <div class="admin-field" style="margin-bottom: 24px;">
        <label for="lottery_msg_line_lottery_manual">ข้อความแชร์ LINE แบบ Manual (บทความหวย)</label>
        <textarea
          id="lottery_msg_line_lottery_manual"
          class="admin-input"
          name="lottery_msg_line_lottery_manual"
          rows="6"
          placeholder="ใส่ Template สำหรับปุ่มแชร์ LINE ของบทความหวย"
        >{{ old('lottery_msg_line_lottery_manual', $settings['LOTTERY_MSG_LINE_LOTTERY_MANUAL'] ?? '') }}</textarea>
        <div class="admin-muted" style="margin: 8px 0 0; font-size: 0.85rem; line-height: 1.5;">
          <strong>ตัวแปรที่ใช้ได้:</strong><br>
          <code>{thai_draw_date}</code> (วันที่งวดแบบไทย), <code>{article_url}</code> (ลิงก์บทความ)
        </div>
      </div>

      <div class="admin-field" style="margin-bottom: 24px;">
        <label for="lottery_msg_line_regular_manual">ข้อความแชร์ LINE แบบ Manual (บทความทั่วไป)</label>
        <textarea
          id="lottery_msg_line_regular_manual"
          class="admin-input"
          name="lottery_msg_line_regular_manual"
          rows="4"
          placeholder="ใส่ Template สำหรับปุ่มแชร์ LINE ของบทความทั่วไป"
        >{{ old('lottery_msg_line_regular_manual', $settings['LOTTERY_MSG_LINE_REGULAR_MANUAL'] ?? '') }}</textarea>
        <div class="admin-muted" style="margin: 8px 0 0; font-size: 0.85rem; line-height: 1.5;">
          <strong>ตัวแปรที่ใช้ได้:</strong><br>
          <code>{title}</code> (หัวข้อบทความ), <code>{excerpt}</code> (สรุปเนื้อหา), <code>{article_url}</code> (ลิงก์บทความ)
        </div>
      </div>

      <div class="admin-field" style="margin-bottom: 24px;">
        <label for="lottery_msg_line_broadcast">ข้อความ Broadcast LINE OA (บทความทั่วไป — ค่าเริ่มต้นเมื่อบทความไม่ได้กรอกแยก)</label>
        <textarea
          id="lottery_msg_line_broadcast"
          class="admin-input"
          name="lottery_msg_line_broadcast"
          rows="4"
          placeholder="ใส่ Template สั้นกระชับสำหรับส่ง Broadcast LINE OA ถึงผู้ติดตามทั้งหมด"
        >{{ old('lottery_msg_line_broadcast', $settings['LOTTERY_MSG_LINE_BROADCAST'] ?? '') }}</textarea>
        <div class="admin-muted" style="margin: 8px 0 0; font-size: 0.85rem; line-height: 1.5;">
          <strong>ตัวแปรที่ใช้ได้:</strong><br>
          <code>{title}</code> (หัวข้อบทความ), <code>{excerpt}</code> (สรุปย่อ — ระบบจะตัดให้อัตโนมัติไม่เกิน 140 ตัวอักษรเพื่อไม่ให้ยาวเกินบนแชท LINE), <code>{article_url}</code> (ลิงก์บทความ)<br>
          หากบทความมีการกรอกช่อง "ข้อความ Broadcast LINE OA" เฉพาะบทความไว้ ระบบจะใช้ข้อความของบทความนั้นแทน Template นี้
        </div>
      </div>

      <div class="admin-field" style="margin-bottom: 24px;">
        <label for="lottery_msg_ig_lottery">แคปชันโพสต์ Instagram (บทความหวย)</label>
        <textarea
          id="lottery_msg_ig_lottery"
          class="admin-input"
          name="lottery_msg_ig_lottery"
          rows="6"
          placeholder="ใส่ Template แคปชัน Instagram สำหรับบทความหวย"
        >{{ old('lottery_msg_ig_lottery', $settings['LOTTERY_MSG_IG_LOTTERY'] ?? '') }}</textarea>
        <div class="admin-muted" style="margin: 8px 0 0; font-size: 0.85rem; line-height: 1.5;">
          <strong>ตัวแปรที่ใช้ได้:</strong><br>
          <code>{thai_draw_date}</code> (วันที่งวดแบบไทย), <code>{article_url}</code> (ลิงก์บทความ) — สูงสุด 2,200 ตัวอักษรตามข้อกำหนด Instagram
        </div>
      </div>

      <div class="admin-field" style="margin-bottom: 24px;">
        <label for="lottery_msg_ig_regular">แคปชันโพสต์ Instagram (บทความทั่วไป)</label>
        <textarea
          id="lottery_msg_ig_regular"
          class="admin-input"
          name="lottery_msg_ig_regular"
          rows="5"
          placeholder="ใส่ Template แคปชัน Instagram สำหรับบทความทั่วไป"
        >{{ old('lottery_msg_ig_regular', $settings['LOTTERY_MSG_IG_REGULAR'] ?? '') }}</textarea>
        <div class="admin-muted" style="margin: 8px 0 0; font-size: 0.85rem; line-height: 1.5;">
          <strong>ตัวแปรที่ใช้ได้:</strong><br>
          <code>{title}</code> (หัวข้อบทความ), <code>{excerpt}</code> (สรุปเนื้อหา), <code>{article_url}</code> (ลิงก์บทความ)<br>
          หากบทความมีการกรอกช่อง "แคปชันโพสต์ Instagram" เฉพาะบทความไว้ ระบบจะใช้ข้อความของบทความนั้นแทน Template นี้
        </div>
      </div>

      <div class="admin-field">
        <label for="lottery_msg_footer">ข้อความปิดท้ายบทความหวย (Footer)</label>
        <textarea
          id="lottery_msg_footer"
          class="admin-input"
          name="lottery_msg_footer"
          rows="4"
          placeholder="ข้อความที่แสดงท้ายตารางผลรางวัลในบทความหวย"
        >{{ old('lottery_msg_footer', $settings['LOTTERY_MSG_FOOTER'] ?? '') }}</textarea>
        <div class="admin-muted" style="margin: 8px 0 0; font-size: 0.85rem; line-height: 1.5;">
          <strong>ตัวแปรที่ใช้ได้:</strong><br>
          <code>{updated_at}</code> (เวลาอัปเดตล่าสุด น.), <code>{draw_date}</code> (วันที่แบบสั้น), <code>{thai_draw_date}</code> (วันที่ไทยแบบเต็ม)
        </div>
      </div>

    </section>

    <div style="margin-top: 24px;">
      <button type="submit" class="admin-button" style="width: 100%; font-size: 1.1rem; padding: 12px;">บันทึก Template ทั้งหมด</button>
    </div>
  </form>

  <section class="admin-card admin-feature-card" style="margin-top: 18px;">
    <div class="admin-page-head" style="margin-bottom: 18px;">
      <div>
        <h2 style="margin: 0; font-size: 1rem;">คำแนะนำเพิ่มเติม</h2>
      </div>
    </div>
    <div class="admin-muted" style="font-size: 0.9rem; line-height: 1.6;">
      - ตัวแปรในปีกกา <code>{...}</code> จะถูกแทนที่ด้วยข้อมูลจริงโดยอัตโนมัติ<br>
      - การเปลี่ยนแปลงจะมีผลทันทีในการส่งข้อความครั้งถัดไป<br>
      - หากต้องการตั้งค่า LINE Token หรือ Facebook Page ID กรุณาไปที่เมนู <strong>"ระบบ > ตั้งค่าการเชื่อมต่อ API"</strong>
    </div>
  </section>

@endsection
