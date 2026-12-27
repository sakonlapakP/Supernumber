# การแชร์บทความไปยัง Instagram (Instagram Graph API)

ระบบรองรับการแชร์บทความจาก Supernumber ไปยังบัญชี **Instagram Business** ทั้งแบบกดแชร์ด้วยตนเอง (Manual Share) และแบบโพสต์อัตโนมัติตามกำหนดเวลา (Auto-post)

---

## 1. การตั้งค่าการเชื่อมต่อ (`.env` / หน้าตั้งค่า Admin)

ไปที่เมนู **ระบบ > ตั้งค่าการเชื่อมต่อ API** (`/admin/line-settings`) หรือกำหนดค่าในไฟล์ `.env`:

| ตัวแปร `.env` | คำอธิบาย |
| --- | --- |
| `IG_BUSINESS_ACCOUNT_ID` | รหัสบัญชี Instagram Business ที่ผูกกับ Facebook Page |
| `IG_ACCESS_TOKEN` | *(ไม่บังคับ)* Access Token สำหรับ Instagram — หากเว้นว่าง ระบบจะใช้ `FB_PAGE_ACCESS_TOKEN` แทนอัตโนมัติ |
| `LOTTERY_MSG_IG_REGULAR` | แม่แบบแคปชัน IG กลางสำหรับบทความทั่วไป |
| `LOTTERY_MSG_IG_LOTTERY` | แม่แบบแคปชัน IG กลางสำหรับบทความผลสลากกินแบ่งรัฐบาล |

**สิทธิ์ (Permissions) ที่ Token ต้องมี:**
- `instagram_basic`
- `instagram_content_publish`

---

## 2. รูปแบบการโพสต์ที่รองรับ (`App\Services\InstagramPoster`)

- **โพสต์รูปเดี่ยว (Single Image):** ใช้สำหรับบทความทั่วไปและบทความผลสลากกินแบ่ง โดยเลือกรูป 1:1 (`cover_image_square_path`) เป็นลำดับแรก
- **โพสต์หลายรูป (Carousel สูงสุด 10 รูป):** สำหรับบทความรูปแบบ `multi_card` ที่มีรูปตั้งแต่ 2 รูปขึ้นไป (รูปปก 1:1 + รูปการ์ดแต่ละใบเรียงตามลำดับ)
- **แปลงไฟล์เป็น JPEG อัตโนมัติ:** เนื่องจาก Instagram Graph API รองรับเฉพาะไฟล์ JPEG ผ่าน Public HTTPS URL ระบบจะแปลงไฟล์ `.png` / `.webp` ใน `storage/app/public/` เป็น `.jpg` เก็บแคชที่ `storage/app/public/articles/ig-cache/` ให้อัตโนมัติก่อนส่ง
- **ความยาวแคปชัน:** รองรับสูงสุด 2,200 ตัวอักษรตามข้อกำหนดของ Instagram และรองรับตัวแปร `{title}`, `{excerpt}`, `{article_url}`, `{thai_draw_date}`

---

## 3. ช่องทางการใช้งาน

- **Manual Share (Web Admin):** ในตารางบทความ > ปุ่ม `จัดการ` > `แชร์ Instagram` (`POST /admin/articles/{article}/share-ig` ต้องพิมพ์ `confirm`)
- **ตั้งค่าแคปชัน & Auto-post ต่อบทความ:** ในหน้าสร้าง/แก้ไขบทความ > แท็บ **สำหรับ Social** > การ์ด **Instagram**
  - คอลัมน์ในฐานข้อมูล `articles`: `ig_post_message`, `is_auto_ig_post`, `ig_posted_at`
  - คำสั่ง `articles:publish-scheduled` จะตรวจสอบและโพสต์ IG แยกอิสระจาก Facebook และ LINE OA พร้อมกันโพสต์ซ้ำด้วย atomic claim
- **Mobile Admin API & Flutter App:** `POST /api/articles/{article}/share` รองรับ `platform: "instagram"` และแสดงตัวเลือก `Instagram` ในหน้าจัดการบทความของ `admin_flutter/`
