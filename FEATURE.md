# Supernumber Project Features

เอกสารฉบับนี้สรุปฟีเจอร์และระบบงานทั้งหมดของโปรเจกต์ **Supernumber** ซึ่งเป็นระบบขายเบอร์มงคล ทำนายดวง และจัดการบทความแบบครบวงจร

---

## 1. ระบบจัดการเบอร์มงคล (Phone Number Inventory)
ระบบหลักสำหรับการจัดเก็บ วิเคราะห์ และขายเบอร์โทรศัพท์มงคล
*   **Numerology Analysis:** วิเคราะห์ความหมายของเบอร์โทรศัพท์โดยอ้างอิงจากคู่ลำดับเลข (`PairMeaning`)
*   **Status Workflow:** ระบบสถานะเบอร์ที่เชื่อมโยงกับใบสั่งซื้อ
    *   `active` (ว่าง/พร้อมขาย)
    *   `hold` (จอง/รอตรวจสอบ)
    *   `sold` (ขายแล้ว)
    *   `unactive` (ปิดใช้งาน/ไม่อยู่ในระบบ)
*   **Import System:** นำเข้าข้อมูลเบอร์จำนวนมากผ่านไฟล์ CSV (เช่น `ImportTruePrepaidCsvCommand`) เพื่อความรวดเร็ว

## 2. ระบบจัดการคำสั่งซื้อ (Customer Order System)
ระบบสำหรับแอดมินในการจัดการคำสั่งซื้อจากลูกค้า (Simplify Workflow)
*   **3-Step Status:** ลดความซับซ้อนของสถานะเหลือเพียง 3 กลุ่มหลัก ได้แก่ `Processing` (กำลังดำเนินการ), `Completed` (สำเร็จ), และ `Cancelled` (ยกเลิก)
*   **Auto-Lock Number:** เมื่อลูกค้าสั่งซื้อ เบอร์จะถูกเปลี่ยนสถานะเป็น `hold` อัตโนมัติ และจะเปลี่ยนเป็น `sold` หรือ `active` ตามสถานะของออเดอร์
*   **Spam Protection:** ใช้ Cloudflare Turnstile ในหน้าฟอร์มสั่งซื้อและติดต่อสอบถามเพื่อป้องกันบอทสแปม

## 3. ระบบบทความและ SEO (Content & SEO System)
ระบบสร้างและจัดการบทความที่เน้นการทำ SEO เพื่อดึง Traffic จาก Google
*   **AI Content Generation:** บูรณาการ Gemini AI เพื่อช่วยเขียนและสร้างเนื้อหาบทความโดยอัตโนมัติ
*   **SEO Optimization:**
    *   รองรับ `lsi_keywords` เพื่อเพิ่มโอกาสติดอันดับ
    *   ใช้ URL Slug ที่เป็นมิตรกับ SEO และห้ามซ้ำกัน
    *   ใช้ `ArticleContentSanitizer` เพื่อทำความสะอาดและควบคุมคุณภาพ HTML
*   **Media Management:** จัดเก็บรูปภาพประกอบบทความอย่างเป็นระบบ แบ่งตามปีและ Slug (`/articles/{year}/{slug}`)
*   **Automation:** ตั้งเวลาโพสต์บทความล่วงหน้า (`is_auto_post`) และส่งแจ้งเตือนเข้า LINE Group อัตโนมัติเมื่อบทความถูกพับบลิช (`is_line_broadcasted`)

## 4. ระบบตรวจสลากกินแบ่งรัฐบาล (Lottery Results System)
ฟีเจอร์พิเศษสำหรับการดึงผลและแชร์ผลหวยเพื่อดึงดูดผู้ใช้งาน
*   **Automated Fetching:** ดึงผลสลากกินแบ่งรัฐบาลล่าสุดอัตโนมัติ (ผ่าน Command `lottery:fetch-latest`)
*   **Auto-generate SVG:** สร้างรูปภาพ Cover หวย (ไฟล์ SVG ทั้งแบบจตุรัสและแนวนอน) อัตโนมัติ โดยใช้ฟอนต์ Kanit 
*   **Client-Side Rendering:** แปลงไฟล์ SVG เป็น PNG บน Browser (ด้วย Canvg) เพื่อให้พร้อมสำหรับการแชร์บน Facebook Graph API
*   **Social Sharing:** ปุ่มแชร์ด่วนสำหรับ Admin เพื่อส่งผลหวยเข้า LINE Group และโพสต์ลง Facebook Page ได้ทันที

## 5. ระบบเชื่อมต่อและการแจ้งเตือน (Integrations & Notifications)
*   **LINE Messaging API:** 
    *   แจ้งเตือนออเดอร์ใหม่
    *   แจ้งเตือนเมื่อลูกค้าส่งฟอร์มทำนายดวง (`EstimateLead`)
    *   บรอดแคสต์บทความและผลหวยเข้ากลุ่ม
*   **Google Analytics 4 (GA4):** ดึงข้อมูลสถิติผู้เข้าชมเว็บไซต์จาก GA4 มาแสดงผลบน Admin Dashboard ผ่าน Data API (Service Account)
*   **Facebook Graph API:** อัปโหลดรูปภาพและแชร์บทความหวยลง Facebook Page แบบอัตโนมัติ

## 6. ระบบเอกสารการขาย (Sales Document System)
*   **Quotation & Invoice:** การสร้างเอกสารใบเสนอราคา (Quotation) และใบแจ้งหนี้ (Invoice)
*   **PDF Generation:** การแปลงข้อมูลและจัดรูปแบบเอกสารเพื่อสร้างไฟล์ PDF สำหรับส่งให้ลูกค้า (ผ่าน `SalesDocumentPdfService`)

## 7. ระบบจัดการผู้ดูแลระบบ (Admin & Backend)
*   **Role-Based Access Control (RBAC):** แบ่งสิทธิ์การใช้งานเป็น `Manager`, `Admin`, และ `Staff`
*   **Web Dashboard:** พัฒนาด้วย Laravel + Tailwind CSS (v4) ให้ UI ที่สวยงาม ทันสมัย และตอบสนองไว
*   **Mobile Admin App:** มีแอปพลิเคชันสำหรับจัดการระบบหลังบ้านบนมือถือ พัฒนาด้วย Flutter (อยู่ในโฟลเดอร์ `/admin_flutter`)

## 8. โครงสร้างและมาตรฐาน (Architecture & Standards)
*   **Tech Stack:** PHP 8.2+, Laravel 10/11, MySQL, Tailwind CSS v4, Flutter
*   **Design Pattern:** ใช้ Laravel MVC ควบคู่กับ Service Pattern
*   **Database Management:** ใช้ Laravel Migrations เพื่อจัดการฐานข้อมูลเท่านั้น
*   **Testing:** มีการเขียน Unit และ Feature Tests ควบคุมคุณภาพโค้ด
*   **CI/CD:** ใช้ GitHub Actions ควบคุมการ Deploy และแจ้งเตือนผลผ่าน Telegram
