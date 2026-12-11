# Project Rules: Supernumber (Tarot & Articles System)

> [!IMPORTANT]
> **AI Context Reference:** ศึกษาภาพรวมโปรเจกต์และเทคนิคเชิงลึกได้ที่ [llms.txt](llms.txt) และ [ai-context.md](ai-context.md)

## 1. Communication Protocol (บังคับใช้ทุกครั้ง)

> [!IMPORTANT]
> ศึกษากฎและข้อกำหนดการสื่อสารแบบละเอียดทั้ง 5 ข้อ ได้ที่ [COMMUNICATION_PROTOCOL.md](docs/COMMUNICATION_PROTOCOL.md)

*   **Acknowledge & Plan:** สรุปความเข้าใจและแจ้งแผนก่อนเริ่มงานเสมอ
*   **Wait for Approval:** ห้ามแก้ไขโค้ด เขียนไฟล์ หรือรันคำสั่ง Terminal ใดๆ จนกว่าผู้ใช้จะอนุมัติ
*   **Brief Output:** ตอบเป็น Bullet points สั้นๆ

## 2. Testing & Quality Assurance
*   **Test-Driven Approach:** ต้องสร้างหรืออัปเดต Test Case ทุกครั้งที่มีการแก้ Logic/เพิ่มฟังก์ชัน
*   **Pre-flight Check:** รัน `php artisan test` ก่อนรายงานจบงานเสมอ
*   **Report Results:** แจ้งผลการทดสอบสั้นๆ เช่น "Tests passed: 5, Failed: 0"

## 3. Technical Standards
*   **Backend:** PHP / Laravel (app/, resources/views/admin/)
*   **UI/Frontend:** Tailwind CSS ในไฟล์ Blade (.blade.php) — **ห้ามใส่ Emoji ใน UI หน้าเว็บไซต์** (ใช้ข้อความหรือไอคอน SVG แทนเสมอ)
*   **Database:** ห้ามแก้ DB โดยตรง ต้องใช้ Laravel Migrations เท่านั้น
*   **Error Handling:** ครอบ Try-Catch สำหรับการเชื่อมต่อ API ภายนอก (Line/Facebook)
*   **Environment:** แจ้งทันทีหากต้องเพิ่มค่าใน `.env` และห้ามรันคำสั่งทำลายข้อมูลโดยไม่เตือน

## 4. Task Management & Decomposition
*   **Big Task Warning:** หากแก้ไฟล์ > 3 ไฟล์ หรือซับซ้อนสูง ต้องแจ้งเตือนก่อน
*   **Modular Breakdown:** แยกงานใหญ่ออกเป็นลำดับ 1, 2, 3, 4
*   **Pre-work Review:** ระบุในแผนว่าจะเขียน Test สำหรับส่วนไหนบ้าง
*   **Shortcut `mcp`:** เมื่อผู้ใช้พิมพ์ `mcp` ให้เข้าใจว่าเป็นคำสั่ง `merge -> commit -> push`
