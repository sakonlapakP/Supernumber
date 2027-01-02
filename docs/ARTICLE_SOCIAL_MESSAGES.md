# แยกข้อความโพสต์ Facebook และ Broadcast LINE OA สำหรับบทความ

ระบบบทความรองรับการกำหนดข้อความสำหรับ **Facebook Page** และ **LINE OA Broadcast** แยกจากกัน เพื่อให้สามารถเขียนแคปชันยาวบนฟีด Facebook และเขียนข้อความสั้นกระชับสำหรับแชทมือถือใน LINE OA ได้อย่างเหมาะสม

---

## โครงสร้างการทำงานแบบ 2 ชั้น

### 1. ข้อความเฉพาะบทความ (ระดับรายบทความ — ไม่บังคับกรอก)
เก็บในตาราง `articles`:
- `fb_post_message` (`text`, nullable, สูงสุด 5,000 ตัวอักษร) — แคปชันโพสต์ Facebook Page
- `fb_post_type` (`string(20)`, default `'link'`) — รูปแบบการโพสต์ Facebook: `link` (แชร์ลิงก์ URL เป็น Link Post ผ่าน `/feed`) หรือ `photo` (โพสต์รูปปก 1:1 เต็มใบไม่โดนครอปผ่าน `/photos`)
- `line_broadcast_message` (`text`, nullable, สูงสุด 500 ตัวอักษร) — ข้อความสั้นสำหรับ Broadcast LINE OA (ใช้สำหรับโหมดซิงก์จาก Facebook และความเข้ากันได้กับบทความเก่า)
- `line_broadcast_bubbles` (`json`, nullable, สูงสุด 5 บอลลูน) — รายการบอลลูนหลายกล่องแบบ LINE OA Manager (`type: text | image`) สำหรับส่งพร้อมกันใน 1 Broadcast

ตำแหน่งในหน้า Admin:
- หน้าสร้างบทความ ([article-create.blade.php](../resources/views/admin/article-create.blade.php)) และหน้าแก้ไขบทความ ([article-edit.blade.php](../resources/views/admin/article-edit.blade.php)) จัดโครงสร้างภายในฟอร์มเดียวกันเป็น 3 ส่วน:
  - **ข้อมูลหลักด้านบน (นอก Tab):** หัวข้อบทความ, Slug และคำเกริ่นสั้น (Excerpt) เพื่อให้ดูอ้างอิงได้ตลอดเวลา
  - **ส่วนเนื้อหาแบบ 2 แท็บ (Underline Tab):**
    1. **เนื้อหาบทความ (สำหรับแสดงเว็บ)** — เนื้อหาหน้าเว็บ / การ์ดหลายรูป, SEO, เบอร์แนะนำ และรูปปก
    2. **สำหรับ Social** — การตั้งค่าแชร์อัตโนมัติ (Facebook Page & LINE กลุ่ม, Broadcast LINE OA) + ช่องข้อความแยก Facebook และ LINE OA (เปิดตรงได้ด้วย `?tab=social` และสลับอัตโนมัติเมื่อเกิด Validation Error ในช่อง Social)
  - **การเผยแพร่ด้านล่าง (นอก Tab):** ปักหมุด, เวลาเผยแพร่ และปุ่มบันทึกบทความ
- ใช้ Partial ร่วมกันที่ [article-social-messages-fields.blade.php](../resources/views/admin/partials/article-social-messages-fields.blade.php) แยกเป็นการ์ดรายแพลตฟอร์ม (**1 แพลตฟอร์ม = 1 การ์ด** พร้อม Radio เลือกโหมดชัดเจนและป้ายสถานะบนหัวการ์ด):
  - **การ์ด Facebook Page:** มีสวิตช์เปิด-ปิดแชร์อัตโนมัติ, แถบ Preview รูปที่จะแสดงบนโพสต์ (Link Post รูปปก 1:1 / 16:9 หรือแถวรูป Multi-Photo สำหรับบทความหลายรูป) และ Radio เลือกโหมด **ใช้ Template กลาง** (แสดงข้อความจริงจาก `FacebookPagePoster::buildDefaultMessage()`) หรือ **เขียนข้อความเอง**
  - **การ์ด LINE OA Broadcast:** มีสวิตช์เปิด-ปิด Broadcast อัตโนมัติ, แถบ Preview รูปปก 1:1 (ในโหมด Template กลาง/เหมือน Facebook) และ Radio เลือกโหมด 3 แบบ:
    - **ใช้ Template กลาง** (แสดงข้อความจริงจาก `LineNotifier::buildDefaultArticleBroadcastText()` ส่งคู่รูปปก 1:1)
    - **ใช้เหมือน Facebook** (ซิงก์ข้อความจากฝั่ง Facebook อัตโนมัติ พร้อมเตือนหากยาวเกินแนะนำ/ตัดสูงสุด 500 ตัวอักษร)
    - **จัดบอลลูนเอง (แบบ LINE OA)** — Multi-Bubble Composer สูงสุด **5 บอลลูน** (คิดโควตา 1 Broadcast เท่าเดิม):
      - สลับประเภทแต่ละบอลลูนได้ระหว่าง **ข้อความ (`T`, สูงสุด 500 ตัวอักษร/บอลลูน)** และ **รูปภาพ** (รูปปก 1:1 / 16:9 / อัปโหลดใหม่)
      - เลื่อนลำดับขึ้น-ลง (`^` `v`), ลบ (`×`), กด **`+ เพิ่ม`** ได้สูงสุด 5 บอลลูน
      - มีปุ่มแทรก `+ หัวข้อ`, `+ ลิงก์บทความ` และ `ดึงจาก Template กลาง` พร้อมตัวนับ `0/500` แยกทุกบอลลูน
  - มีตัวนับตัวอักษรแบบ Real-time สำหรับ LINE OA:
  - `<= 200` ตัวอักษร: กระชับเหมาะสม (สีเขียว)
  - `201–300` ตัวอักษร: เริ่มยาว (สีส้ม)
  - `> 300` ตัวอักษร: ยาวเกินแนะนำ (สีแดง)
  - จำกัดสูงสุด `500` ตัวอักษรทั้งฝั่งฟอร์มและ Validation

### 2. Template กลาง (Fallback เมื่อบทความปล่อยว่าง)
ตั้งค่าได้ที่หน้า Admin เมนู **ตั้งค่าข้อความอัตโนมัติ** (`/admin/auto-messages`):
- **Facebook (บทความทั่วไป):** `LOTTERY_MSG_FB_REGULAR` (`config('services.lottery.fb_template_regular')`)
- **LINE OA Broadcast:** `LOTTERY_MSG_LINE_BROADCAST` (`config('services.lottery.line_template_broadcast')`)
  - ค่าเริ่มต้น: `{title}\n\nอ่านเพิ่มเติม: {article_url}` (ขึ้นต้นด้วยชื่อบทความโดยตรง ไม่มีคำนำหน้า `บทความใหม่!`)
  - ตัวแปรที่ใช้ได้: `{title}`, `{excerpt}`, `{article_url}`
  - ตัวแปร `{excerpt}` จะถูกตัดอัตโนมัติไม่เกิน 140 ตัวอักษรเพื่อไม่ให้ข้อความยาวเกินหน้าจอมือถือ

---

## กติกาการสร้างข้อความตอนส่งจริง

- **Facebook (`App\Services\FacebookPagePoster`):**
  - หาก `fb_post_message` มีข้อความ: แทนค่าตัวแปร `{title}`, `{excerpt}`, `{article_url}` และใช้ข้อความนั้น (สำหรับบทความหลายรูปแบบ Multi-Photo หากไม่ได้ใส่ URL ไว้ ระบบจะต่อลิงก์บทความท้ายข้อความให้)
  - หาก `fb_post_message` ว่าง: ใช้ Template กลาง / โครงสร้างเดิมของบทความตามประเภท (Standard / Multi-Card / Lottery)

- **LINE OA Broadcast (`App\Services\LineNotifier::broadcastArticle()` / `buildArticleBroadcastText()`):**
  - **การส่งแบบ Manual จากหน้า `/admin/articles`:** ปุ่ม **Broadcast LINE OA (ผู้ติดตามทั้งหมด)** ในเมนู **จัดการ** ของบทความที่เผยแพร่แล้ว (เปิดใช้งานพร้อม Modal ยืนยันพิมพ์ `confirm` ก่อนส่งจริง และเปลี่ยนเป็นปุ่ม `Broadcast แล้ว` แบบ disabled อัตโนมัติหลังส่งสำเร็จเพื่อป้องกันส่งซ้ำ)
  - **รูปภาพ:** ส่งเฉพาะรูปสี่เหลี่ยมจัตุรัส `1:1` (`cover_image_square_path` หรือรูปที่ระบุเพิ่มเติม) คู่กับข้อความเท่านั้น **ไม่ใช้รูปแนวนอน** (`cover_image_landscape_path` หรือ `cover_image_path`)
  - **ข้อความ:** หาก `line_broadcast_message` มีข้อความ: แทนค่าตัวแปร `{title}`, `{excerpt}`, `{article_url}` และหากยังไม่มี URL บทความในข้อความ ระบบจะต่อ `\n\nอ่านเพิ่มเติม: {article_url}` ให้อัตโนมัติ
  - หาก `line_broadcast_message` ว่าง: ใช้ Template กลางจาก `services.lottery.line_template_broadcast`

---

## ตัวแปร `.env` ที่เกี่ยวข้อง

- `LOTTERY_MSG_LINE_BROADCAST` *(ไม่บังคับตั้งค่าเอง มีค่าเริ่มต้นใน `config/services.php` และแก้ไขผ่านหน้า `/admin/auto-messages` ได้)*
