# AI Context: Supernumber Deep Dive

## 1. Business Logic: Lucky Numbers & Numerology
- **Analysis Logic:** ระบบคำนวณความหมายเบอร์มงคลโดยอ้างอิงจาก `PairMeaning` (คู่ลำดับเลข)
- **Status Workflow:** เบอร์จะมีสถานะ `active`, `sold`, `hold` ซึ่งจะสัมพันธ์กับ `CustomerOrder`
- **Importing:** มีระบบ Import เบอร์จาก CSV (เช่น `ImportTruePrepaidCsvCommand`) เพื่อความรวดเร็ว

## 2. Content & SEO System (ระบบบทความ - สำคัญมาก)
ระบบบทความของ Supernumber ถูกออกแบบมาเพื่อดึง Traffic จาก Google (SEO) เป็นหลัก:
- **Article Lifecycle:** มีระบบ AI Content Generation (ใช้ Gemini) เพื่อเขียนบทความอัตโนมัติ
- **SEO Elements:**
    - `lsi_keywords`: ใช้สำหรับใส่คีย์เวิร์ดรองเพื่อช่วยเรื่องอันดับ
    - `slug`: ต้อง Unique, SEO-friendly (Slug-based routing) และ **ห้ามใส่ปี พ.ศ./ค.ศ. ใน URL** (Evergreen URL เช่น `makha-bucha-day` แทน `makha-bucha-day-2570`) ยกเว้นบทความผลสลากกินแบ่งรัฐบาล โดยใช้ `Article::stripYearFromSlug()` / `Article::buildUniqueSlug()`
    - `sanitizedContent`: มีการใช้ `ArticleContentSanitizer` เพื่อคุมคุณภาพ HTML
- **Media Management:** ระบบจัดเก็บรูปภาพบทความจะแยกตาม `/articles/{year}/{slug}` เพื่อความเป็นระเบียบ
- **AI Image Generation (บังคับทุกครั้งที่สร้างบทความ):**
    - ต้องเขียน `landscape_prompt` (16:9) และ `square_prompt` (1:1) แบบละเอียดสูง (60-100 คำ, ไม่มีตัวอักษร/ลายน้ำ)
    - ต้องนำ Prompt ไป **สร้างรูปภาพจริง** (ผ่าน `image-generator`) แล้วประกอบลงกรอบ Template ด้วย `php scripts/compose_article_image.php` (`public/images/landscape article template.PNG` และ `public/images/squae article template.PNG`)
    - บันทึกลง `storage/app/public/articles/{year}/{slug}/` และผูก `cover_image_path`, `cover_image_square_path`, `cover_image_landscape_path` ให้ครบ **ห้ามปล่อยเป็นกรอบ Template เปล่า**
- **Automation:** 
    - `is_auto_post`: ตั้งเวลาโพสต์อัตโนมัติ
    - `is_line_broadcasted`: ระบบจะยิงบทความใหม่เข้า LINE Group อัตโนมัติเมื่อโพสต์

## 3. Integrations & Notifications
- **LINE Messaging API:** แจ้งเตือนเมื่อมีออเดอร์ใหม่, ลูกค้าส่งแบบฟอร์มทำนายดวง (`EstimateLead`), และการบรอดแคสต์บทความ
- **GA4 Data API:** ระบบหลังบ้านมี Dashboard ดึงสถิติจาก Google Analytics 4 มาแสดงผลโดยใช้ Service Account
- **Turnstile:** ใช้ Cloudflare Turnstile เพื่อกัน Spam ในหน้า Contact และ Order

## 4. Coding Standards for AI
- **Models:** ห้ามลบ `casts()` หรือ Logic การคำนวณคะแนนเบอร์ใน `PhoneNumber`
- **Routes:** ศึกษารูปแบบใน `routes/web.php` ซึ่งมีการใช้ Callback และ Services แทน Controller ในบางจุดเพื่อความยืดหยุ่น
- **Translations:** เว็บรองรับภาษาไทยเป็นหลัก ดังนั้น Error Messages หรือ UI Content ต้องเป็นภาษาไทย
