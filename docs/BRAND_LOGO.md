# โลโก้แบรนด์ Supernumber บนเว็บไซต์

## ภาพรวม

เว็บไซต์ Supernumber ใช้ภาพโลโก้มงกุฎ + ตัวอักษร S สีทอง (ตัดคำว่า `NUMBER` ใต้ตัว S ออก) แทนสัญลักษณ์ตัวอักษร `S` แบบเดิมทั้งฝั่งหน้าเว็บหลัก, หลังบ้าน Admin, ภาพสรุปผลสลาก fallback และชุด Favicon พร้อมข้อความแบรนด์ใน Header/Footer เป็น `SUPERNUMBER` และคำโปรย `แค่เปลี่ยนเบอร์ชีวิตคุณก็เปลี่ยน`

---

## ไฟล์โลโก้มาตรฐาน

| ไฟล์ | การใช้งาน |
| --- | --- |
| `public/images/supernumber-logo.png` | ไฟล์โลโก้มงกุฎ + S แบบพื้นหลังโปร่งใส (`257x480`) ใช้แสดงใน Header, Footer, Admin และ Lottery fallback |
| `public/images/logo.png` | ไฟล์โลโก้จัตุรัส `512x512` พื้นหลังโปร่งใส สำหรับ Schema.org JSON-LD (`Organization` / `Product`) |
| `public/favicon.svg`, `public/images/favicon-s.svg` | Favicon แบบ SVG บนพื้นเข้มขอบทองพร้อมฝังภาพโลโก้ |
| `public/favicon-16x16.png`, `public/favicon-32x32.png`, `public/favicon.png`, `public/images/favicon-s.png` | Favicon แบบ PNG ขนาดมาตรฐาน |
| `public/favicon.ico`, `public/favicon-v2.ico` | Favicon แบบ ICO หลายขนาด (`16x16`, `32x32`, `48x48`) |
| `public/apple-touch-icon.png` | ไอคอนสำหรับ iOS Home Screen (`180x180`) |

---

## จุดแสดงผลบนเว็บไซต์

1. **Header หน้าเว็บหลัก:** `resources/views/partials/header.blade.php` (`.brand-mark` / `.brand-mark__img`)
2. **Footer หน้าเว็บหลัก:** `resources/views/partials/footer.blade.php` (`.brand--footer .brand-mark`)
3. **หลังบ้าน Admin (Topbar และ Sidebar):** `resources/views/layouts/admin.blade.php` (`.admin-brand__mark` / `.admin-brand__mark-img` บนกรอบพื้นเข้มขอบทองเพื่อให้ตัดกับพื้นหลังสีขาว)
4. **การ์ดผลสลากกินแบ่งรัฐบาล (Fallback):** `resources/views/articles/partials/lottery-cover-fallback.blade.php` (`.lottery-logo-box` / `.lottery-logo-box__img`)
5. **Favicon & App Icons:** อ้างอิงผ่าน `resources/views/layouts/app.blade.php`, `resources/views/layouts/admin.blade.php`, `resources/views/welcome.blade.php`, และ `resources/views/errors/minimal.blade.php` (มี cache-busting ด้วย `md5_file` อัตโนมัติ)

---

## การทดสอบ

- Feature Test: `tests/Feature/BrandLogoDisplayTest.php`
