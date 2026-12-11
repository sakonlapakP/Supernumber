# หน้าข้อผิดพลาด (Error Pages)

เอกสารสรุปรายละเอียดหน้าแสดงข้อผิดพลาดฝั่งเว็บไซต์ Supernumber

## โครงสร้างไฟล์

- [404.blade.php](../resources/views/errors/404.blade.php) — หน้า 404 ภาษาไทยเต็มรูปแบบ (ใช้ Layout หลัก `layouts.app` พร้อม Header และ Footer)
- [419.blade.php](../resources/views/errors/419.blade.php) — หน้า 419 Page Expired (ใช้เทมเพลต `errors::minimal`)
- [minimal.blade.php](../resources/views/errors/minimal.blade.php) — เทมเพลตพื้นฐานสำหรับหน้าข้อผิดพลาดทั่วไป

## รายละเอียดหน้า 404 ภาษาไทย (`404.blade.php`)

- **Title:** `ไม่พบหน้าที่คุณต้องการค้นหา (404) | Supernumber`
- **SEO Meta:** กำหนด `robots` เป็น `noindex, follow` เพื่อป้องกันไม่ให้ Search Engine จัดทำดัชนีหน้า 404 แต่ยังตามลิงก์นำทางได้
- **เนื้อหาหลัก:**
  - แสดงรหัส `404` และหัวข้อ *"ไม่พบหน้าที่คุณต้องการค้นหา"* พร้อมคำอธิบายสาเหตุที่เข้าใจง่าย
  - แสดงเส้นทาง URL ที่เรียกดู (Escape HTML อัตโนมัติและจำกัดความยาว) เพื่อให้ผู้ใช้สังเกตหากพิมพ์ลิงก์ผิด
- **เครื่องมือนำทางและช่วยค้นหาต่อ:**
  - ช่องค้นหาเบอร์มงคลด่วน ส่งคำค้นไปยัง `route('numbers.index')` (`?q=...`) พร้อมปุ่มทางลัดหมวดยอดนิยม (เบอร์มังกร 789, เบอร์หงส์ 289, เติมเงิน, รายเดือน)
  - ปุ่มนำทางหลัก: กลับหน้าหลัก (`route('home')`), ดูเบอร์มงคลทั้งหมด (`route('numbers.index')`), ย้อนกลับหน้าก่อนหน้า
  - การ์ดลิงก์แนะนำ: ค้นหาเบอร์ให้เหมาะกับคุณ (`route('estimate')`), บทความ (`/articles`), ติดต่อเรา (`route('contact')`)
  - แถบติดต่อด่วน: LINE `@supernumber` และโทรศัพท์ `096-323-2656`

## การทดสอบอัตโนมัติ

- ไฟล์ทดสอบ: [NotFoundPageTest.php](../tests/Feature/NotFoundPageTest.php)
- คำสั่งรันเฉพาะชุดทดสอบหน้า 404:
  ```bash
  php artisan test tests/Feature/NotFoundPageTest.php
  ```
