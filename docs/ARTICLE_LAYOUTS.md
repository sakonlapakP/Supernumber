# ระบบรูปแบบบทความ (Article Layouts: Standard vs Multi-Card)

## ภาพรวม

ระบบบทความของ Supernumber รองรับบทความ 2 รูปแบบ ซึ่งกำหนดได้เฉพาะตอน **สร้างบทความใหม่ (`/admin/articles/create`)** เท่านั้น และ **ถูกล็อกตลอดชีพหลังสร้างแล้ว** (ไม่สามารถเปลี่ยนจาก 1 รูป เป็นหลายรูป หรือจากหลายรูปเป็น 1 รูปได้)

| ค่า `layout_type` | ชื่อแสดงผล | ลักษณะการแสดงผล |
| --- | --- | --- |
| `standard` (ค่าเริ่มต้น) | บทความ 1 รูป (แบบมาตรฐาน) | รูปปก 1 ชุด (16:9 + 1:1) + เนื้อหา Rich Text HTML + กลุ่มเบอร์แนะนำท้ายบทความ |
| `multi_card` | บทความหลายรูป (แบบการ์ด) | รูปปก Hero 16:9 + การ์ดเนื้อหาหลายรูปเรียงต่อเนื่อง + โซนเบอร์ว่างรวมด้านล่าง 1 บล็อกพร้อมแท็บกรองตามการ์ด |

---

## โครงสร้างฐานข้อมูล

Migration: `database/migrations/2026_12_13_100000_add_layout_type_and_card_sections_to_articles_table.php`

- `articles.layout_type` (`VARCHAR(32)`, default `'standard'`)
- `articles.card_sections` (`JSON`, nullable) — เก็บรายการการ์ดของบทความแบบ `multi_card`:
  - `id`: รหัสอ้างอิงภายในบทความ (`card-1`, `card-2`, ...)
  - `pair_badge`: ป้ายสั้น/คู่เลข (เช่น `36 + 24`)
  - `title`: หัวข้อการ์ด
  - `tagline`: คำโปรยสั้นใต้หัวข้อ
  - `summary`: คำอธิบายเนื้อหา
  - `highlights`: อาร์เรย์รายการจุดเด่น
  - `suitable_for`: ข้อความ "เหมาะสำหรับ"
  - `image_path`: พาธรูปภาพใน `storage/app/public/articles/{year}/{slug}/`
  - `numbers`: อาร์เรย์ชุดตัวเลขแนะนำสำหรับดึงเบอร์ว่างจริง
  - `excluded_numbers`: อาร์เรย์เลขต้องห้ามใน 7 หลักท้าย

---

## การป้องกันการเปลี่ยนรูปแบบหลังสร้าง (Immutability)

บังคับใช้ 3 ชั้นพร้อมกัน:
1. **Admin UI (`article-edit.blade.php`):** แสดงป้ายรูปแบบบทความแบบอ่านอย่างเดียว ไม่มี input ให้สลับ `layout_type` และโหลดเฉพาะ Editor ของรูปแบบนั้นๆ
2. **Backend Routes (`routes/web.php`):** ทั้ง `admin.articles.update` และ `articles.update.bypass` ตรวจสอบค่า `layout_type` และคืน Validation Error ทันทีหากไม่ตรงกับรูปแบบเดิม
3. **Model Guard (`app/Models/Article.php`):** `Article::updating()` ป้องกันไม่ให้เปลี่ยนค่า `layout_type` ระดับ Eloquent ทุกช่องทาง

---

## การจัดการไฟล์รูปภาพ

- ตอนอัปโหลดในหน้า Create/Edit: รูปภาพทุกใบอัปโหลดผ่าน `POST /p/img` ไปพักที่ `articles/tmp/`
- ตอนบันทึก (`store` / `update`): ระบบย้ายรูปปกและรูปของการ์ดทั้งหมดไปเก็บในโฟลเดอร์เดียวกัน `storage/app/public/articles/{year}/{slug}/`
- ตอนแก้ไข (`update`): รูปการ์ดเก่าที่ถูกเอาออกหรือถูกแทนที่จะถูกลบออกจากดิสก์อัตโนมัติ
- ตอนลบ (`delete`): ลบทั้งรูปปก, รูปในเนื้อหา และรูปทั้งหมดใน `card_sections`

---

## มาตรฐาน Pattern ภาพประกอบบทความหลายรูป (Multi-Card Image Pattern)

ทุกครั้งที่สร้างภาพสำหรับบทความหลายรูป (`multi_card`) ทั้งภาพปก Hero (16:9) และภาพการ์ดย่อย (1:1) **ต้องใช้ Pattern นี้เสมอ**:

1. **กรอบนอก:** เส้นกรอบทองบาง 2 ชั้นด้านใน (Double Hairline Gold Border) บนพื้นหลังโทนหรูหราคุมโทนแบรนด์
2. **ด้านบนตรงกลาง:** ใช้ **โลโก้ Supernumber** (`public/images/assets/shared/supernumber-crown-logo.png`) ขนาบซ้าย-ขวาด้วยเส้นทองบาง (ห้ามวางป้ายคู่เลขซ้อนทับมุมซ้ายบน)
   - **ขนาดมาตรฐานโลโก้:**
     - ภาพจัตุรัส / การ์ด (`1254x1254` / `1200x1200`): ความสูง **`112px`** (`width: auto`)
     - ภาพปกแนวนอน (`1582x994`): ความสูง **`104–108px`** (`width: auto`)
3. **การจัดวางตัวหนังสือกับใบหน้าบุคคล (บังคับ):**
   - **ห้ามให้ตัวหนังสือทับใบหน้าบุคคลที่สร้างออกมาเด็ดขาด** ตอนเขียน Prompt เจนภาพให้จัดวางบุคคลไว้ช่วงล่างหรือด้านข้างของเฟรม พร้อมเว้นพื้นที่ว่าง (negative space / headroom) ด้านบนอย่างน้อย 40% สำหรับวางข้อความ และต้องตรวจเช็กภาพผลลัพธ์ทุกใบหลังประกอบเสร็จ
4. **ตรงกลางภาพและข้อความ:**
   - **ชื่อหัวข้อบทความ (`title`):** ไม่ต้องใส่ตัวเลขคู่เลข (ให้เฉลยคู่เลขในการ์ดย่อยหรือเนื้อหาแทน)
   - **รูปแบบการเขียนคู่เลข (บังคับทั้งข้อความและรูปภาพ):** ให้ใช้ **เว้นวรรคแทนเครื่องหมาย `/`** เสมอ เช่น `14 41`, `36 63`, `35 53` (ห้ามใช้ `14/41` หรือ `14 / 41`)
   - ภาพ Hero (16:9 / 1:1): ชื่อหัวข้อหลัก + เส้นคั่นทอง + คำโปรย (**ไม่ต้องระบุคู่เลขหรือสรุปเลขลงบนภาพปก** ให้ไปแสดงคู่เลขเฉพาะในการ์ดย่อยแทน)
   - ภาพการ์ด (1:1): Kicker สั้นๆ + คู่เลขขนาดใหญ่แบบเว้นวรรค (เช่น `35 53`, `16 61`, `28 82`, `47 74`) + เส้นคั่นทอง + คำโปรย 2 บรรทัด + แถบจุดเด่นสั้นๆ
   - **ห้ามฝังเบอร์โทร 10 หลักตายตัวลงในภาพ** (ให้ระบบดึงเบอร์ว่างจริงแบบเรียลไทม์ไปแสดงในโซนเบอร์ด้านล่างแทน)
5. **ด้านล่างตรงกลาง:** Footer โปร่ง
   - บรรทัดหลัก: `SUPERNUMBER.CO.TH`
   - บรรทัดรอง: `Web : www.supernumber.co.th  |  Tel : 0963232656, 0963232665  |  Line : @supernumber`
6. **ฟอนต์:** ใช้ **`Kanit`** จาก `public/fonts/` ทั้งภาพ (ห้ามใช้ `Cinzel` หรือฟอนต์มีเชิง)

---

## การแชร์ไปที่ Facebook Page (Multi-Photo Post)

บริการ `App\Services\FacebookPagePoster::postArticle()` รองรับการโพสต์แบบ **Multi-Photo** อัตโนมัติสำหรับบทความแบบ `multi_card` (ใช้ได้ทั้งปุ่มแชร์ใน Admin และคำสั่ง `articles:publish-scheduled`):

1. รวบรวมรูปภาพตามลำดับ: **รูปปก Hero (แนวนอน 16:9)** เป็นรูปแรก ตามด้วย **รูปของการ์ดแต่ละใบใน `card_sections`** (สูงสุด 10 รูป)
2. หากมีรูปตั้งแต่ **2 รูปขึ้นไป**:
   - อัปโหลดแต่ละรูปไปที่ `POST /{page_id}/photos` (`published=false`) พร้อม `caption` เฉพาะของการ์ดนั้นๆ (ส่งไฟล์จริงแบบ multipart จาก `Storage::disk('public')` และ fallback เป็น `url` หากไม่พบไฟล์ในดิสก์)
   - สร้างโพสต์รวมที่ `POST /{page_id}/feed` โดยแนบ `attached_media[0..N]` และข้อความสรุปพร้อมลิงก์อ่านบทความเต็มบนเว็บ
3. หากบทความเป็น `standard`, บทความหวย หรือ `multi_card` ที่มีรูปน้อยกว่า 2 รูป จะใช้ Link Post ปกติเหมือนเดิม

---

## ไฟล์ที่เกี่ยวข้อง

- Migration: `database/migrations/2026_12_13_100000_add_layout_type_and_card_sections_to_articles_table.php`
- Model: `app/Models/Article.php`
- Facebook Multi-Photo Poster: `app/Services/FacebookPagePoster.php`
- Admin Create/Edit & Editor:
  - `resources/views/admin/article-create.blade.php`
  - `resources/views/admin/article-edit.blade.php`
  - `resources/views/admin/partials/article-card-sections-editor.blade.php`
  - `resources/views/admin/partials/unified-article-row.blade.php`
  - `resources/views/admin/articles.blade.php`
- Public Display:
  - `resources/views/articles/show.blade.php`
  - `resources/views/articles/partials/multi-card-show.blade.php`
- Routes: `routes/web.php`
- Tests:
  - `tests/Feature/AdminMultiCardArticleTest.php`
  - `tests/Feature/FacebookPostTest.php`
