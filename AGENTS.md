# Supernumber Project — Codex Instructions

## Project Identity

- **Name:** Supernumber
- **Type:** Laravel web application + Flutter admin app
- **Port:** 8000 (http://127.0.0.1:8000)
- **Language Support:** Thai & English
- **Email:** sakonlapak.p@gmail.com

## Core Features

1. **Product Management** — เบอร์โทรศัพท์มงคล (phone numbers) and booking status
2. **Article System** — บทความดูดวงและตัวเลข (numerology/tarot articles) for SEO
3. **Lottery Results** — ผลสลากกินแบ่ง (lottery results) automatic fetching
4. **Admin Dashboard** — หน้าจัดการ for administrators
5. **API Backend** — Serves mobile app (Flutter admin in `admin_flutter/`)

## Tech Stack

- **Backend:** PHP / Laravel
- **Frontend:** Blade templates + Tailwind CSS
- **Mobile Admin:** Flutter (`admin_flutter/` directory)
- **Database:** Managed via Laravel migrations only (never direct SQL)
- **Notifications:** LINE Messaging API integration

## Important Files/Docs

- [llms.txt](llms.txt) — Full technical context
- [ai-context.md](ai-context.md) — AI-specific guidance
- [PROJECT_RULES.md](PROJECT_RULES.md) — Standards and requirements
- [number.md](number.md) — Phone number status
- [order.md](order.md) — Order status
- [lottery.md](lottery.md) — Lottery system details

---

## 🇹🇭 Communication & Approval Protocol (บังคับใช้ทุกครั้ง)

> [!IMPORTANT]
> ศึกษากฎและข้อกำหนดการสื่อสารแบบละเอียดทั้ง 5 ข้อ ได้ที่ [COMMUNICATION_PROTOCOL.md](docs/COMMUNICATION_PROTOCOL.md)

**Key Sequence (Summary):**
1. **Language Protocol:** Use Thai only.
2. **Acknowledge & Plan:** Summarize & Plan. (Warn if modifying >3 files).
3. **Wait for Approval:** **Do NOT modify code, create/write files, or run terminal commands** until approved.
4. **Brief Output:** Use short bullet points.
5. **Task Shortcuts:** `mcp` for Git workflow.

**Why:** Ensures user awareness before execution, especially for risky/complex operations.

---

## Testing, Quality & Documentation Standards

### Pre-Completion Checklist

- ✅ **Test Rule:** Create or update Test Cases when adding/modifying logic.
  - **Backend:** Run `php artisan test` before closing task.
  - **Run tests before submitting:** Report results: "Tests passed: X, Failed: Y".
- ✅ **Documentation Rule:** Update feature docs when adding/changing features (e.g., in `docs/` or relevant `.md` documentation).
- ✅ **Enforce:** Never mark a task complete without passing tests and updating documentation.

---

## 🖼️ Article Creation Workflow (บังคับใช้ทุกครั้งที่สั่ง AI สร้างบทความ)

เมื่อผู้ใช้สั่งสร้างบทความ (เช่น "สร้างบทความ...") **ห้ามปล่อยรูปปกเป็นกรอบ Template เปล่า** และ **ห้ามใส่ปีใน URL (`slug`)** โดยต้องทำครบทุกขั้นตอนดังนี้:
0. **ตั้ง URL (`slug`) แบบไม่ใส่ปี (Evergreen URL) และหัวข้อบทความแบบไม่เฉลยคู่เลข:**
   - **ชื่อหัวข้อบทความ (`title`) ไม่ต้องใส่ตัวเลขคู่เลข** (เช่น ใช้ `การงานรุ่ง การเงินแรง เสริมความก้าวหน้ารับปีใหม่ด้วยคู่เลขมงคล` แทนการใส่ `14 41 และ 36 63` ในชื่อหัวข้อ) เพื่อให้ผู้อ่านอยากคลิกเข้ามาอ่านรายละเอียดในเนื้อหาและการ์ด
   - **การเขียนคู่เลขในข้อความและรูปภาพ ให้ใช้เว้นวรรคแทนเครื่องหมาย `/`** เสมอ (เช่น `14 41`, `36 63`, `35 53` — ห้ามใช้ `14/41`, `14 / 41`, `36/63`, `36 / 63`)
   - บทความทั่วไปและบทความวันสำคัญ/เทศกาล **ห้ามใส่ปี พ.ศ. (`25xx`) หรือ ค.ศ. (`20xx`) ใน `slug`** (เช่น ใช้ `makha-bucha-day`, `valentine-lucky-numbers` แทน `-2570`) เพื่อให้ใช้ URL เดิมอัปเดตเนื้อหาใหม่ได้ทุกปีและสะสมคะแนน SEO ต่อเนื่อง (**ยกเว้นเฉพาะบทความผลสลากกินแบ่งรัฐบาล** ที่ต้องระบุงวด/ปี)
   - ระบบสร้าง/ตรวจสอบ slug (`Article::stripYearFromSlug()`, `Article::buildUniqueSlug()`) จะตัดเลขปีออกจาก slug ให้อัตโนมัติ
1. **สร้าง Prompt รูปแบบละเอียดสูง** ใน `image_guidelines` (`landscape_prompt` 16:9 และ `square_prompt` 1:1) ความยาว 60-100 คำภาษาอังกฤษ ระบุตัวแบบหลัก เลเยอร์ฉากหน้า/หลัง แสงเงา พื้นผิวละเอียด (`ultra-detailed, rich textures`):
   - **บทความทั่วไป:** ลงท้ายด้วย `no text, no letters, no watermark`
   - **บทความวันสำคัญ/เทศกาล** (เช่น วันปีใหม่, วันพ่อ, วันแม่, วันเด็ก, สงกรานต์ ฯลฯ): ให้ใส่ข้อความอวยพรวันสำคัญแบบ 3D หรูหราเด่นชัดตรงกลางภาพ (สำหรับวันสำคัญไทยให้ใช้ **ภาษาไทย** เป็นค่าเริ่มต้น เช่น `สุขสันต์วันพ่อแห่งชาติ`, `สุขสันต์วันแม่แห่งชาติ`, `สุขสันต์วันเด็กแห่งชาติ` ยกเว้นวันสากลที่ผู้ใช้ระบุเป็นภาษาอังกฤษ เช่น `HAPPY NEW YEAR 2027`) พร้อมเว้นขอบปลอดภัย (safe margins) และลงท้ายด้วย `no watermark, no extra text`
2. **สร้างรูปภาพจริง** โดยนำ `landscape_prompt` และ `square_prompt` ไปเจนรูปจริงผ่าน `image-generator` (ห้ามหยุดแค่เขียน prompt)
3. **ประกอบรูปลงกรอบ Template** (เลือกตามที่ผู้ใช้ระบุ):
   - **`กรอบเต็ม` (`Classic`)** — ใช้กรอบทึบสีน้ำตาลเข้มหนาด้านนอก ผ่าน `php scripts/compose_article_image.php` (16:9 ใช้ `public/images/landscape article template.PNG`, 1:1 ใช้ `public/images/squae article template.PNG`)
   - **`กรอบบาง` (`Minimal`)** — ภาพเต็มเฟรม (Full-bleed) + เส้นกรอบทองบางๆ ด้านใน + โลโก้มงกุฎ **`S NUMBER`** (`public/images/assets/shared/supernumber-crown-logo.png` ขนาบเส้นทองซ้าย-ขวาตรงกลางด้านบน) + Footer โปร่ง (`SUPERNUMBER.CO.TH` และช่องทางติดต่อ) ตรงกลางด้านล่าง **ใช้ฟอนต์ `Kanit` จาก `public/fonts/` ทั้งภาพ** (ห้ามใช้ `Cinzel` หรือฟอนต์มีเชิง)
   - **Pattern มาตรฐานภาพบทความหลายรูป (`multi_card`):**
     - **กรอบนอก:** เส้นกรอบทองบาง 2 ชั้นด้านใน
     - **ด้านบนตรงกลาง:** ใช้ **โลโก้ Supernumber** (`public/images/assets/shared/supernumber-crown-logo.png`) ขนาบซ้าย-ขวาด้วยเส้นทองบาง (ไม่มีป้ายเลขมุมซ้ายบน) — ความสูงมาตรฐาน **`112px`** สำหรับภาพการ์ด/จัตุรัส (`1254x1254` / `1200x1200`) และ **`104-108px`** สำหรับภาพปกแนวนอน (`1582x994`)
     - **การจัดวางตัวหนังสือกับใบหน้าบุคคล (บังคับ):** **ห้ามให้ตัวหนังสือทับใบหน้าบุคคลที่สร้างออกมาเด็ดขาด** โดยตอนเขียน Prompt เจนภาพต้องระบุให้จัดวางตัวแบบไว้ช่วงล่างหรือด้านข้างของเฟรม พร้อมเว้นพื้นที่ว่าง (negative space / headroom) ด้านบนอย่างน้อย 40% สำหรับวางข้อความ และต้องตรวจเช็กภาพผลลัพธ์ทุกใบหลังประกอบเสร็จ
     - **ตรงกลางภาพ:**
       - **ภาพปก (Hero / Cover):** แสดงเฉพาะหัวข้อหลัก + เส้นคั่นทอง + คำโปรยสั้นๆ (**ไม่ต้องระบุคู่เลขหรือสรุปเลขลงบนภาพปก** ให้ไปแสดงคู่เลขในภาพการ์ดย่อยแทน)
       - **ภาพการ์ดย่อย (1:1):** คู่เลข/หัวข้อหลัก + เส้นคั่นทอง + คำโปรย 2 บรรทัด + แถบจุดเด่นสั้นๆ (**ห้ามฝังเบอร์โทร 10 หลักตายตัวลงในภาพ** เพราะเว็บดึงเบอร์ว่างจริงจากระบบด้านล่างแทน)
     - **ด้านล่างตรงกลาง:** Footer โปร่ง `SUPERNUMBER.CO.TH` + `Web : www.supernumber.co.th  |  Tel : 0963232656, 0963232665  |  Line : @supernumber`
     - **ฟอนต์:** ใช้ `Kanit` จาก `public/fonts/` ทั้งภาพ (ดูรายละเอียดเพิ่มเติมที่ [docs/ARTICLE_LAYOUTS.md](docs/ARTICLE_LAYOUTS.md))
4. **บันทึกและผูก Path ไว้ในโฟลเดอร์บทความเดียวกันทั้งหมด (Single Source of Truth)**:
   - **เก็บรูปทุกไฟล์ของบทความไว้ที่เดียว:** `storage/app/public/articles/{year}/{slug}/` (เชื่อมกับ `public/storage` ผ่าน symlink แล้ว ไม่ต้องคัดลอกซ้ำและห้ามแยกไปเก็บที่ `public/images/assets/{year}/{slug}/`)
     - รูปต้นฉบับ (raw): `raw-landscape.jpg`, `raw-square.jpg`
     - รูปปกที่ประกอบเสร็จแล้ว: `{slug}_cover.png` (16:9) และ `{slug}.png` (1:1)
   - จากนั้นอัปเดต `cover_image_path`, `cover_image_square_path`, `cover_image_landscape_path` ให้ชี้ไปยังรูปที่ประกอบเสร็จแล้วในโฟลเดอร์เดียวกัน
   - **วัตถุดิบที่ใช้ซ้ำข้ามบทความเท่านั้น** (เช่น รูปพรีเซนเตอร์/พื้นหลังกลาง): เก็บที่ `public/images/assets/shared/`
5. **ซิงก์บทความและรูปขึ้น Production เสมอ (ห้ามค้างอยู่แค่ Local DB)**:
   - ทุกบทความ/แผนใหม่ที่สร้างผ่าน AI ต้องมี **Migration + Seeder** (idempotent) อยู่ใน `database/migrations/` เพื่อให้ Production อัปเดตอัตโนมัติหลัง Deploy (ผ่าน GitHub Actions auto-migrate / `/cron/migrate/{secret}`)
   - รูปที่ประกอบเสร็จแล้วใน `storage/app/public/articles/{year}/{slug}/` (เฉพาะไฟล์ที่ใช้จริง เช่น `*_cover.png`, `{slug}.png`, `card_*.png` — ห้าม commit ไฟล์ `raw-*`) ต้อง `git add -f` เข้า Git ด้วยเสมอ เพราะ `storage/app/public/.gitignore` ignore ทั้งโฟลเดอร์ไว้เป็นค่าเริ่มต้น มิฉะนั้นรูปบน Production จะขึ้นกรอบหาย (`[?]`)

---

## UI Testing & Visual Regressions (E2E)

### The Problem: Unit/Feature Tests Cannot Catch Layout Bugs
Feature tests (`php artisan test`) and Javascript unit tests (jsdom) **cannot detect layout bugs** such as visual positioning, overlap, z-index, or bounding-box relationships on real viewports.
- CSS layout changes (like Tailwind margins, absolute positioning, flex wrap) do not resolve to pixel coordinates in unit tests.
- Visual containment/responsive relationships are invisible to unit tests.

### Solution & Rules: E2E Tests (Playwright / Laravel Dusk)
For UI changes that involve visual positioning, z-index stacking, responsive breakpoints, or animations, E2E tests using real browser engines must be considered:
- **Set Viewport First:** Always test UI changes at different breakpoints (mobile, tablet, desktop) using explicit viewports (e.g., `390x844` for mobile, `1440x900` for desktop).
- **Wait for Transitions:** Wait for CSS animations or API loading states to complete before measuring positions or verifying visibility.
- **Overlap Detection:** Ensure interactive components (like search forms, telephone analysis grids) do not overlap or get clipped on different screen sizes.

---

---

## Technical Standards

### Backend Code

- **Language:** PHP / Laravel
- **ORM:** Eloquent (use migrations for all DB changes)
- **Error Handling:** Try-catch for external APIs (LINE, Facebook)

### Frontend Code

- **Template Engine:** Blade (.blade.php)
- **Styling:** Tailwind CSS
- **Location:** `resources/views/admin/`
- **No Emoji in Web UI:** ห้ามใส่ Emoji ลงในหน้าเว็บไซต์ (ทั้งฝั่งหน้าเว็บหลักและหน้า Admin) ให้ใช้ข้อความเรียบหรูหรือไอคอน SVG แทนเสมอ

### Database Rules

- ❌ Never modify database directly
- ✅ Always use Laravel Migrations (`database/migrations/`)

### Key Directories

```
app/                     — PHP models, controllers
resources/views/admin/   — Blade templates
database/migrations/     — Database changes
admin_flutter/          — Flutter admin mobile app
```

---

## Common Commands

```bash
# Laravel
php artisan serve          # Run dev server (port 8000)
php artisan migrate        # Apply migrations
php artisan cache:clear    # Clear all caches
php artisan test          # Run tests

# Flutter (admin_flutter/)
flutter pub get           # Install dependencies
flutter run              # Run debug version
flutter build apk --release  # Build for production
```

## Production Constraints

⚠️ **No direct server access** — Cannot SSH or run terminal commands on production
- When debugging production errors: analyze logs, suggest code fixes, or create artisan commands
- Never suggest SSH commands or direct terminal operations
- Always provide solutions that can be deployed via code changes

---

## Developer Profile

- **Role:** Full-Stack Developer / Mobile Developer
- **Expertise:** PHP/Laravel (backend), Flutter/Dart (mobile), Blade/Tailwind (frontend)
- **Environment:** Apple Ecosystem (iMac, MacBook Pro, iOS development)
- **Working Style:** Prefers efficient, production-ready solutions

---

## Environment Variables

Key `.env` variables:
- `LINE_CHANNEL_ACCESS_TOKEN`, `LINE_GROUP_ID`
- `LINE_ORDER_STATUS_EVENTS` (e.g., "submitted,paid,completed")
- Queue driver for background jobs (notifications queue)

**Alert user immediately if a new `.env` variable is needed.**
