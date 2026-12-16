# ระบบตั้งเวลาอัปเดตบทความลง URL เดิม (Scheduled Content Updates)

## ภาพรวม

ระบบ **Scheduled Content Updates (`article_revisions`)** ช่วยให้ทีมคอนเทนต์สามารถเตรียมเนื้อหาฉบับปรับปรุงประจำปีหรือประจำเทศกาล (เช่น วันวาเลนไทน์, วันปีใหม่, วันแม่) ล่วงหน้า และให้ระบบนำเนื้อหาใหม่ **เขียนทับลง URL เดิม (Evergreen URL)** อัตโนมัติเมื่อถึงเวลาที่กำหนด เพื่อสะสมคะแนน SEO และ Backlink ต่อเนื่องโดยไม่เกิดหน้าซ้ำ

> [!IMPORTANT]
> **กฎการตั้ง URL (`slug`) แบบไม่ใส่ปี:** บทความทั่วไปและบทความวันสำคัญ/เทศกาล **ห้ามมีปี พ.ศ. (`25xx`) หรือ ค.ศ. (`20xx`) ต่อท้ายใน `slug`** (ยกเว้นบทความผลสลากกินแบ่งรัฐบาล) ระบบจะตัดปีออกอัตโนมัติผ่าน `Article::stripYearFromSlug()` และ `Article::buildUniqueSlug()`

---

## โครงสร้างฐานข้อมูล

Migration: `database/migrations/2026_12_13_130000_create_article_revisions_table.php`

ตาราง `article_revisions`:
- `article_id`: อ้างอิงไปยังบทความปลายทางใน `articles` (URL เดิมที่จะถูกอัปเดตทับ)
- `status`: สถานะคิวอัปเดต (`pending` | `applied` | `cancelled`)
- `scheduled_at`: วันและเวลาที่จะสลับเนื้อหาอัตโนมัติ (เวลาไทย)
- `applied_at` / `notified_at`: เวลาที่อัปเดตจริงและเวลาที่แชร์แจ้งเตือน
- `is_auto_post`: แชร์ Facebook Page และส่งแจ้งเตือน LINE กลุ่มอัตโนมัติเมื่อถึงเวลา
- `change_note`: บันทึกสรุปการอัปเดต (แสดงให้ทั้งแอดมินและผู้อ่านบนหน้าเว็บเห็นความสดใหม่)
- ฟิลด์เนื้อหาใหม่: `layout_type`, `title`, `excerpt`, `content`, `card_sections`, `cover_image_*`, `meta_description`, `keywords`, `lsi_keywords`, `recommended_numbers_heading`, `recommended_number_groups`
- `snapshot_before` (`JSON`): สำเนาเนื้อหาเดิมก่อนเขียนทับ เพื่อให้ผู้จัดการกดย้อนกลับ (Rollback) ได้ตลอดเวลา

---

## กลไกการทำงานเมื่อถึงเวลา

ทำงานอัตโนมัติผ่านคำสั่ง `articles:publish-scheduled` (รันทุกนาทีใน `routes/console.php`):
1. ค้นหา `ArticleRevision` ที่ `status = pending` และ `scheduled_at <= now('Asia/Bangkok')`
2. ล็อกและเคลมสถานะแบบ Atomic (`pending -> applied`) ภายใน Transaction
3. บันทึกเนื้อหาปัจจุบันลง `snapshot_before`
4. เขียนทับเนื้อหาลงแถว `articles` เดิมโดย **คง `slug` เดิมไว้ 100%** และเปิดข้อยกเว้นให้เปลี่ยน `layout_type` (เช่น จาก `standard` เป็น `multi_card`) ได้เฉพาะผ่าน `Article::allowingLayoutTypeChange()`
5. อัปเดต `content_updated_at = now()` เพื่อให้ JSON-LD (`dateModified`) และ `article:modified_time` แจ้งเตือน Google
6. หากเปิด `is_auto_post`: แชร์ไปยัง Facebook Page (รองรับทั้ง Link Post และ Multi-Photo Post) และส่งแจ้งเตือนเข้ากลุ่ม LINE (`event_type = article_updated`)

---

## การสื่อสาร UX/UI

### ฝั่ง Admin
- **ตารางรวมบทความ (`/admin/articles`):**
  - แสดงคิวอัปเดตด้วยสีม่วงอ่อนพร้อมป้าย **`รออัปเดต URL เดิม`** และลิงก์อ้างอิง `ทับ URL เดิม: /articles/{slug}`
  - หากมีแผนงาน (`ArticlePlan`) ที่ยังไม่มีบทความในวันเดียวกัน ระบบจะผสานคิวอัปเดตเข้ากับแถวแผนงานนั้นโดยอัตโนมัติไม่ให้เกิดแถวซ้ำ
  - บนแถวบทความต้นทางจะแสดงป้าย `มีคิวอัปเดต (N)` และมีตัวกรองสถานะ `รออัปเดต URL เดิม`
- **หน้าแก้ไขบทความ (`/admin/articles/{article}/edit`):**
  - แสดงแถบแจ้งเตือนด้านบนทันทีหากมีคิวอัปเดตรออยู่ พร้อมปุ่ม `ดูตัวอย่างฉบับอัปเดต` และ `แก้ไขฉบับอัปเดต`
  - มีปุ่ม **`ตั้งเวลาอัปเดต URL เดิม`** และตาราง **"คิวและประวัติการอัปเดตลง URL เดิม"** รองรับการ `อัปเดตทันที` และ `ย้อนกลับฉบับก่อนหน้า (Rollback)`

### ฝั่งหน้าเว็บสาธารณะ (`/articles/{slug}`)
- แสดงป้าย **`อัปเดตล่าสุด {วันที่ไทย}`** พร้อมไอคอน SVG (ไม่มี Emoji) และกล่องสรุป `change_note` ใต้ส่วนหัวบทความ
- เมื่อแอดมินเปิดลิงก์ดูตัวอย่าง (`/admin/article-revisions/{revision}/preview`) จะมีแถบด้านบนแจ้งชัดว่าเป็นตัวอย่างฉบับอัปเดตล่วงหน้าพร้อมระบุ URL ปลายทางและวันเวลาที่ตั้งไว้

---

## ไฟล์ที่เกี่ยวข้อง

- Migration: `database/migrations/2026_12_13_130000_create_article_revisions_table.php`
- Models: `app/Models/ArticleRevision.php`, `app/Models/Article.php`
- Command: `app/Console/Commands/PublishScheduledArticles.php`
- Routes: `routes/web.php` (`admin.articles.revisions.*`, `admin.article-revisions.*`)
- Views:
  - `resources/views/admin/article-revision-form.blade.php`
  - `resources/views/admin/article-edit.blade.php`
  - `resources/views/admin/articles.blade.php`
  - `resources/views/admin/partials/unified-article-row.blade.php`
  - `resources/views/admin/partials/article-actions.blade.php`
  - `resources/views/articles/show.blade.php`
- Tests: `tests/Feature/ArticleScheduledRevisionTest.php`

---

## ระบบตั้งค่าแชร์อัตโนมัติ & LINE OA Broadcast รายบทความ

Migration: `database/migrations/2026_12_14_180000_add_is_auto_line_broadcast_to_articles_table.php`

ตาราง `articles` มีฟิลด์ควบคุมการแชร์อัตโนมัติแยก 2 ระดับ:
- `is_auto_post` (ค่าเริ่มต้น `true`): เมื่อถึงเวลา `published_at` จะเผยแพร่บนเว็บ + โพสต์ Facebook Page + แจ้งเตือนเข้ากลุ่ม LINE Admin (`LINE_GROUP_ID`)
- `is_auto_line_broadcast` (ค่าเริ่มต้น `false`): เลือกเปิด/ปิดรายบทความในหน้าสร้างและแก้ไขบทความ หากเปิดไว้ เมื่อถึงเวลาเผยแพร่และ `is_line_broadcasted = false` คำสั่ง `articles:publish-scheduled` จะเคลม `is_line_broadcasted = true` แบบ Atomic ก่อนเรียก `LineNotifier::broadcastArticle()` ส่ง Broadcast ถึงผู้ติดตาม LINE OA ทั้งหมดโดยอัตโนมัติ (ป้องกันส่งซ้ำ)
- บนหน้าตาราง `/admin/articles` จะแสดงป้ายสถานะช่องทางแชร์ใต้ slug ชัดเจนทั้ง 2 ช่องทาง (`FB + LINE กลุ่ม: เปิด/ปิด`, `Broadcast OA: เปิด/ปิด` สำหรับรอเผยแพร่/ร่าง และ `แจ้งแชร์แล้ว`, `Broadcast OA: ส่งแล้ว/ยังไม่ส่ง` สำหรับบทความที่เผยแพร่แล้ว)
