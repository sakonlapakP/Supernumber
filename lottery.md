# Lottery Images (Pre-generated PNG + SVG Fallback)

This project supports **pre-generated Minimal PNG templates** (recommended for fully automatic LINE + Facebook publishing) with automatic fallback to SVG/GD rendering:

## Pre-generated PNG Workflow (Auto-Stamp + Auto Facebook & LINE)

Run the Playwright generator script to pre-build PNG assets for upcoming draw dates:

```bash
node scripts/generate_lottery_png_assets.mjs 2026-12-17 2026-12-30
```

For each draw date, the script saves 2 PNG files in `storage/app/public/articles/{YYYY}/{slug}/`:

- `{slug}_cover.png` (`1200x630`, classic brown-gold frame with `public/images/assets/shared/supernumber-crown-logo.png`, **no prize numbers**):
  - Displayed immediately on the Admin unified plan row (`resources/views/admin/partials/unified-article-row.blade.php` checks `_cover.png` before `_landscape.svg`).
  - Assigned to `articles.cover_image_landscape_path` and used as the OG / Facebook link preview image.
- `{slug}_result_blank.png` (`1200x1200`, Minimal frame with `public/images/assets/shared/supernumber-crown-logo.png`, Thai draw date rendered by Chromium/Kanit, and blank white prize panels):
  - When `lottery:fetch-latest` fetches draw numbers, `LineLotteryImageService::renderFallbackPng()` automatically detects `{slug}_result_blank.png` and calls `renderFromBlankTemplate()` (PHP GD + `Kanit-700.ttf`) to stamp only the 6 prize numbers into the panels, saving `{slug}.png`.
  - Assigned to `articles.cover_image_square_path` and `articles.cover_image_path` for the article detail page and LINE image push.

## ตัวอย่างรูปภาพ (Example Files)

ดูรูปตัวอย่างที่เก็บไว้ในโปรเจกต์ (tracked in Git) ได้ที่โฟลเดอร์ `docs/examples/lottery/`:

| ประเภท | ขนาด | Path ตัวอย่าง | คำอธิบาย |
| --- | --- | --- | --- |
| Cover (แนวนอน) | `1200×630` | `docs/examples/lottery/lottery-cover-example.png` | หน้าปกบทความ/OG preview (ไม่มีเลขรางวัล) |
| Square Blank (จัตุรัสเปล่า) | `1200×1200` | `docs/examples/lottery/lottery-square-blank-example.png` | Template รอเติมเลข (มีวันที่งวดและกล่องขาว 6 ช่อง) |
| Square Result (จัตุรัสเติมเลขแล้ว) | `1200×1200` | `docs/examples/lottery/lottery-square-result-example.png` | ตัวอย่างผลจริงงวด `1 ธันวาคม 2569` หลัง GD เติมตัวเลข |

## วิธีสร้างรูป Cover และ Square

### 1. สร้างไฟล์ตั้งต้นล่วงหน้าด้วย Playwright (`scripts/generate_lottery_png_assets.mjs`)

```bash
node scripts/generate_lottery_png_assets.mjs 2026-12-17 2026-12-30
# หรือระบุแบบ --dates=2026-12-17,2026-12-30
```

สคริปต์ใช้ **Chromium (Playwright)** + ฟอนต์ **`Kanit` (`public/fonts/Kanit-500/600/700.ttf`)** + โลโก้ **`public/images/assets/shared/supernumber-crown-logo.png`** สร้างไฟล์ลง `storage/app/public/articles/{YYYY}/{slug}/` งวดละ 2 ไฟล์:

1. **รูป Cover (`{slug}_cover.png`, `1200×630`)** — สร้างจาก `buildCoverHtml()`:
   - พื้นหลังไล่เฉดน้ำตาลเข้ม-ทอง (`#5a4227` → `#261a11` → `#100a06`), เส้นแสงทองทแยงมุม, กรอบทอง 2 ชั้น
   - ด้านบนตรงกลาง: โลโก้มงกุฎ `S` (`height: 72px`) ขนาบเส้นทองซ้าย-ขวา (ไม่มีคำว่า `SUPERNUMBER`)
   - กลางภาพ: `ผลสลากกินแบ่งรัฐบาล` (`53px` สีขาวขอบ `#120907`) และ `งวดประจำวันที่ {thaiDate}` (`66px` สีทอง `#f7d58f` ขอบ `#120907`)
   - ด้านล่าง: `supernumber.co.th` (`37px`) บนแถบพื้นเข้ม
2. **รูป Square Template เปล่า (`{slug}_result_blank.png`, `1200×1200`)** — สร้างจาก `buildResultBlankHtml()`:
   - พื้นหลังไล่เฉดน้ำตาลเข้ม-ทอง + กรอบทอง 2 ชั้น + โลโก้มงกุฎ `S` (`height: 56px`)
   - หัวข้อ `ผลสลากกินแบ่งรัฐบาล` (`60px`) + `งวดประจำวันที่ {thaiDate}` (`35px`)
   - กล่องขาว (`#fffaf0`) เว้นว่าง 6 ช่องสำหรับให้ PHP GD มาเติมตัวเลขภายหลัง + Footer `SUPERNUMBER.CO.TH` และช่องทางติดต่อ

### 2. เติมตัวเลขลงรูป Square ตอนหวยออก (`LineLotteryImageService::renderFromBlankTemplate()`)

เมื่อ `lottery:fetch-latest` ดึงผลรางวัลจาก GLO API ครบแล้ว `LineLotteryImageService::renderFallbackPng()` จะตรวจหา `{slug}_result_blank.png` แล้วเรียก `renderFromBlankTemplate()` ใช้ **PHP GD + `Kanit-700.ttf`** พิมพ์ตัวเลขสีน้ำตาลเข้ม (`#2a1a10`) ลงกลางกล่องขาวทั้ง 6 ช่องและบันทึกเป็น **`{slug}.png`**:

- **รางวัลที่ 1:** กึ่งกลาง `(600, 585)`, ขนาด `120px`, `letterSpacing: 8` (กล่อง `x=75..1125, y=370..630`)
- **เลขหน้า 3 ตัว (2 ชุด):** กึ่งกลาง `(243, 854)` และ `(243, 1004)`, ขนาด `72px` (กล่อง `x=75..411, y=760..890 / 910..1040`)
- **เลขท้าย 3 ตัว (2 ชุด):** กึ่งกลาง `(600, 854)` และ `(600, 1004)`, ขนาด `72px` (กล่อง `x=432..768, y=760..890 / 910..1040`)
- **เลขท้าย 2 ตัว:** กึ่งกลาง `(957, 950)`, ขนาด `122px` (กล่อง `x=789..1125, y=760..1040`)

---

### Automatic Facebook & LINE Publishing on Draw Completion

When `FetchLatestLotteryCommand` sees a draw become complete for the first time (`$result->is_complete && !$wasAlreadyComplete`):

1. Stamps `{slug}.png` from `{slug}_result_blank.png` (or falls back to full GD/SVG if no pre-generated template exists).
2. Sends the LINE group notification (`LineLotteryNotifier::sendCompleted($result)`).
3. If `LOTTERY_AUTO_POST_FACEBOOK=true` (default `true` in `config/services.php`), `$article->notified_at === null`, and the article has a raster PNG/JPG cover, automatically posts to Facebook Page via `FacebookPagePoster::postArticle($article)` and sets `articles.notified_at` to prevent duplicate posts.
4. If `LOTTERY_AUTO_LINE_BROADCAST=true` (default `true` in `config/services.php`) and `$article->is_line_broadcasted === false`, automatically broadcasts the 1:1 PNG result image + article link to all LINE OA followers via `LineNotifier::broadcastArticle($article)` and sets `articles.is_line_broadcasted = true` on success to prevent duplicate broadcasts.

---

# Legacy SVG Fallback

When pre-generated PNG files do not exist for a draw, the project falls back to generating 2 SVG cover images:

- `square` (1200x1200): includes prize numbers (for sharing / result preview).
- `landscape` (1200x630): cover-style image that only shows the draw date (no prize numbers).

The SVGs are embedded-font SVG (Kanit) and are stored on the `public` disk under the article directory.

## Where The SVGs Are Generated

- Generator: `app/Services/LineLotteryImageService.php`
  - `generateSquareSvg(LotteryResult $result)`
  - `generateLandscapeSvg(LotteryResult $result)`
- Sync flow (creates/updates the deterministic lottery article and writes SVG files):
  - `app/Console/Commands/FetchLatestLotteryCommand.php` (`syncLotteryArticleCover()`)

## Output Files / Paths

During `lottery:fetch-latest`, the command writes SVGs to a folder like:

- `storage/app/public/articles/{YYYY}/{slug}/`

Filenames:

- `{slug}_square.svg`
- `{slug}_landscape.svg`

The article stores the paths in:

- `articles.cover_image_square_path` (usually points to the square SVG unless overridden by a PNG upload)
- `articles.cover_image_landscape_path` (usually points to the landscape SVG unless overridden by a PNG upload)

## Square (Result) SVG

Intent:

- Show: `ผลสลากกินแบ่งรัฐบาล` + `งวดประจำวันที่ {thaiDate}`
- Show prize numbers:
  - `รางวัลที่ 1`
  - `เลขหน้า 3 ตัว` (2 numbers)
  - `เลขท้าย 3 ตัว` (2 numbers)
  - `เลขท้าย 2 ตัว`

Code reference:

- `app/Services/LineLotteryImageService.php:486` (`generateSquareSvg`)

Minimal template example (structure only, numbers omitted for brevity):

```xml
<svg width="1200" height="1200" viewBox="0 0 1200 1200" xmlns="http://www.w3.org/2000/svg">
  <defs>
    <style>
      @font-face { font-family: 'Kanit'; font-weight: 700; src: url(data:font/ttf;base64,${KANIT_700}); }
      @font-face { font-family: 'Kanit'; font-weight: 500; src: url(data:font/ttf;base64,${KANIT_500}); }
    </style>
    <radialGradient id="bgGrad" cx="50%" cy="15%" r="85%">
      <stop offset="0%" stop-color="#5a4227"/>
      <stop offset="40%" stop-color="#261a11"/>
      <stop offset="100%" stop-color="#100a06"/>
    </radialGradient>
  </defs>

  <rect width="1200" height="1200" fill="url(#bgGrad)"/>
  <!-- border / brand -->
  <text x="600" y="280" font-family="Kanit" font-size="64" font-weight="700" fill="#fff" text-anchor="middle">ผลสลากกินแบ่งรัฐบาล</text>
  <text x="600" y="335" font-family="Kanit" font-size="34" font-weight="500" fill="#f7d58f" text-anchor="middle">งวดประจำวันที่ ${THAI_DATE}</text>

  <!-- prize panels -->
  <text x="600" y="445" font-family="Kanit" font-size="55" font-weight="700" fill="#2a1a10" text-anchor="middle">รางวัลที่ 1</text>
  <text x="600" y="590" font-family="Kanit" font-size="180" font-weight="700" fill="#2a1a10" text-anchor="middle">${FIRST_PRIZE}</text>
  <!-- ... front/back 3 digits + last 2 digits panels ... -->
</svg>
```

## Landscape (Cover) SVG

Intent:

- Show: `สลากกินแบ่งรัฐบาลล่าสุด`
- Show: `งวดประจำวันที่ {thaiDate}`
- Do NOT show any prize numbers.

Code reference:

- `app/Services/LineLotteryImageService.php:558` (`generateLandscapeSvg`)

Minimal template example (structure only):

```xml
<svg width="1200" height="630" viewBox="0 0 1200 630" xmlns="http://www.w3.org/2000/svg">
  <defs>
    <style>
      @font-face { font-family: 'Kanit'; font-weight: 700; src: url(data:font/ttf;base64,${KANIT_700}); }
    </style>
    <radialGradient id="bgGrad" cx="50%" cy="15%" r="85%">
      <stop offset="0%" stop-color="#5a4227"/>
      <stop offset="40%" stop-color="#261a11"/>
      <stop offset="100%" stop-color="#100a06"/>
    </radialGradient>
    <!-- diagonal line: only top-half, fades out -->
    <linearGradient id="diagonalFade" x1="965" y1="0" x2="910" y2="315" gradientUnits="userSpaceOnUse">
      <stop offset="0%" stop-color="#f5c76d" stop-opacity="0.32"/>
      <stop offset="65%" stop-color="#f5c76d" stop-opacity="0.14"/>
      <stop offset="100%" stop-color="#f5c76d" stop-opacity="0"/>
    </linearGradient>
  </defs>

  <rect width="1200" height="630" fill="url(#bgGrad)"/>
  <line x1="965" y1="0" x2="910" y2="315" stroke="url(#diagonalFade)" stroke-width="2"/>

  <text x="600" y="360" font-family="Kanit" font-size="52" font-weight="700" fill="#fff" text-anchor="middle">สลากกินแบ่งรัฐบาลล่าสุด</text>
  <text x="600" y="470" font-family="Kanit" font-size="68" font-weight="700" fill="#f7d58f" text-anchor="middle">งวดประจำวันที่ ${THAI_DATE}</text>
  <text x="600" y="592" font-family="Kanit" font-size="44" font-weight="700" fill="#fff" text-anchor="middle">supernumber.co.th</text>
</svg>
```

## Example PHP Usage

```php
use App\Services\LineLotteryImageService;

$service = app(LineLotteryImageService::class);

$squareSvg = $service->generateSquareSvg($lotteryResult);
$landscapeSvg = $service->generateLandscapeSvg($lotteryResult);
```

---

## LINE Notification Flow

เมื่อผลหวยออก ระบบจะส่งข้อความเข้า LINE group อัตโนมัติผ่าน `LineLotteryNotifier`

### Trigger

`FetchLatestLotteryCommand` (`lottery:fetch-latest`) รันผ่าน Laravel scheduler ทุก 5 นาที ช่วง **15:45–18:00 น.** (Asia/Bangkok) ในวันหวยออก (วันที่ 1, 16 และงวดส่งท้ายปี 30 ธ.ค.) และส่ง query string กันแคช (`?_t=...`) + header `Cache-Control: no-cache` เพื่อเลี่ยง Edge Cache 30 นาทีของ GLO API
วัน retry (วันที่ 2, 17 และ 31 ธ.ค.) มี grace window ถึง **18:10 น.** เพื่อให้แจ้งเตือน "ยังไม่พบข้อมูล" ทำงานแม้ cron คลาดจาก 18:00 (ส่งครั้งเดียวต่องวด — dedupe ผ่าน `line_notification_logs`)

รูปแบบ slug ของบทความหวย:
- งวดต้นเดือน (วันที่ 1–15): `thai-goverment-lottery-{YYYYMM}first`
- งวดกลางเดือน (วันที่ 16–27): `thai-goverment-lottery-{YYYYMM}second`
- งวดส่งท้ายปี (วันที่ 28–31 ธ.ค. เช่น 30 ธ.ค.): `thai-goverment-lottery-{YYYYMM}third`

⚠️ **Production ต้องมี web cron ยิง `GET /cron/schedule-run/{CRON_SECRET}` หรือ `GET /cron/publish/{CRON_SECRET}` ทุกนาที** — ทั้งสอง endpoint รัน `schedule:run` แบบ in-process (`Schedule::call` + `Artisan::call` ไม่พึ่ง `proc_open`) ซึ่งครอบทั้ง `lottery:fetch-latest`, `articles:publish-scheduled`, `line:retry-failed` และ `commissions:process-monthly`

ข้อความ LINE ที่ส่งไม่สำเร็จจะถูก retry อัตโนมัติโดย `line:retry-failed` (ทุก 5 นาที สูงสุด 3 attempts ภายใน 24 ชม.)

หากผลหวยครบแล้ว จะ trigger เฉพาะการแจ้งผลเข้ากลุ่ม LINE (ไม่ส่งข้อความเตือนเข้าแชท LINE Official ส่วนตัว `LINE_ADMIN_USER_ID`):

```php
app(LineLotteryNotifier::class)->sendCompleted($result);
```

### Services

| Service | Method | ส่งไปที่ | destinationKey |
|---------|--------|----------|----------------|
| `LineLotteryNotifier` | `sendCompleted()` | LINE Lottery Group | `lottery` |
| `LineLotteryNotifier` | `sendUnavailableAfterRetryWindow()` | LINE Lottery Group | `lottery` |

- `destinationKey` resolve จาก `config('services.line.groups.{key}')` → fallback เป็น `LINE_GROUP_ID` ถ้าไม่มี
- ส่งผ่าน `LineNotifier::queueMessages()` → บันทึกลง `line_notification_logs` → ส่งทันทีผ่าน LINE Messaging API (push)

### ข้อความที่ส่ง (`sendCompleted`)

- Text: ผลรางวัลครบ (รางวัลที่ 1, เลขหน้า/ท้าย 3 ตัว, เลขท้าย 2 ตัว, ข้างเคียง) — template จาก `config('services.lottery.line_template')`
- Image: รูป square PNG/SVG ที่ upload แล้ว (ถ้ามี `manualImageUrl`) หรือ fallback จาก `LineLotteryImageService::buildLineImageUrl()`

### Manual Share จาก Admin Panel

ใน `/admin/articles` มีปุ่ม **แชร์** (สำหรับบทความที่ published แล้ว):

- **LINE (group)** (`POST /admin/articles/{article}/share-line`):
  - **บทความหวย** (slug ตรงกับ `thai-goverment-lottery-{YYYYMM}(first|second|third)`): จับคู่งวดจาก slug ตามรอบ `first/second/third` แล้วส่งข้อความตาม `LOTTERY_MSG_LINE_LOTTERY_MANUAL` ไปยังกลุ่ม `lottery` (`LINE_LOTTERY_GROUP_ID` → fallback `LINE_GROUP_ID`)
  - **บทความทั่วไป**: ส่งข้อความตาม `LOTTERY_MSG_LINE_REGULAR_MANUAL` ไปยังกลุ่มหลัก (`LINE_GROUP_ID`)
- **LINE Broadcast** (`POST /admin/articles/{article}/broadcast-line`): จะไม่ส่งไฟล์ `.svg` ให้ LINE (ใช้ PNG ถ้ามี หรือส่งเฉพาะข้อความ) และบันทึก `is_line_broadcasted = true` เฉพาะเมื่อส่งสำเร็จเท่านั้น

### การตั้งค่าข้อความ Template

จัดการได้ที่ `/admin/auto-messages` (Manager only) ซึ่งบันทึกตรงกับคีย์ใน `config/services.php`:
- `LOTTERY_MSG_LINE` — แจ้งเตือนผลหวยอัตโนมัติใน LINE
- `LOTTERY_MSG_FB_LOTTERY` / `LOTTERY_MSG_FB_REGULAR` — ข้อความโพสต์ Facebook
- `LOTTERY_MSG_LINE_LOTTERY_MANUAL` / `LOTTERY_MSG_LINE_REGULAR_MANUAL` — ข้อความแชร์ LINE แบบ Manual
- `LOTTERY_MSG_FOOTER` — ข้อความปิดท้ายตารางผลรางวัลในหน้าบทความหวย

### ENV ที่เกี่ยวข้อง

```env
LINE_CHANNEL_ACCESS_TOKEN=...
LINE_GROUP_ID=C...              # กลุ่มหลัก (fallback)
LINE_LOTTERY_GROUP_ID=C...      # กลุ่มประกาศหวย (ถ้าว่าง ใช้ LINE_GROUP_ID)
LINE_NOTIFICATION_TEST_MODE=false
LINE_ADMIN_USER_ID=             # ถ้า test mode เปิด จะส่งหาคนนี้แทน
```

---

## Facebook Share Flow (Admin Manual)

ปุ่ม **แชร์** (สีน้ำเงิน) ใน `/admin/articles` สำหรับบทความหวยที่ผลครบแล้ว

### ขั้นตอน

1. Admin กดปุ่มแชร์ → `renderAndShareSocial()` ตรวจว่าหวยออกครบ 100% (`$lotteryIsComplete`)
2. ถ้า cover image (landscape 1200×630) เป็น SVG → browser วาดรูปด้วย Canvg library (CDN)
   - ดึง SVG ผ่าน `/admin/articles/get-svg-proxy?path=...` (จำกัดเฉพาะไฟล์ `.svg` ใต้ `articles/`)
   - inject Kanit-700 font → render บน `<canvas>` 1200×630 (หรือ 1200×1200 กรณี fallback)
   - แปลงเป็น PNG base64 → POST ไป `/admin/articles/{id}/upload-rendered-image`
   - server บันทึก PNG และอัปเดต `cover_image_landscape_path` ใน DB
3. Form submit ไป `/admin/articles/{article}/share-social`
4. `FacebookPagePoster::postArticle()` สั่ง Facebook scrape OG ของหน้าบทความแล้วโพสต์ link story ไปที่ Facebook Graph API v19.0 `/feed` (OG image ใช้ landscape PNG และตั้ง `og:image:type` ตามชนิดไฟล์จริง)
5. หาก render fail → แจ้ง admin ผ่าน LINE (`report-render-error`, event `rendering_error`)

### ข้อความ Facebook (บทความหวย)

```
ตรวจสลากกินแบ่งรัฐบาล
งวดประจำวันที่ {thai_draw_date}

ใครถูกรางวัลกันบ้าง โชคดี ร่ำรวย รับทรัพย์ กันทุกคน ครับ 🙏🙏🙏

สนใจเปลี่ยนเบอร์เสริมด้านการเงิน
Tel : 0963232656, 0963232665
Line : @supernumber

{article_url}
```

พร้อมรูป square PNG (1200×1200) ที่ render จาก SVG

config key: `services.lottery.fb_template_lottery` (env: `LOTTERY_MSG_FB_LOTTERY`)

### หลังจาก Facebook share เสร็จ

PNG file ที่ render ออกมาจาก browser ไม่ได้ save permanent ให้ FB API ใช้ได้ดี แต่ไฟล์ PNG จะอัปเดต DB:
- `cover_image_square_path` → PNG path ✓
- `cover_image_path` → PNG path ✓

หน้าบทความเดี๋ยวนี้จะแสดง PNG แทน SVG:
```php
// on-page cover (แสดงในหน้าบทความ) — square ก่อน
$detailCoverPath = $article->cover_image_square_path ?: ($article->cover_image_path ?: $article->cover_image_landscape_path);

// OG / social preview — บทความหวยใช้ landscape ก่อน (ไม่มีเลขรางวัลบนรูป
// เพื่อให้คนกดเข้ามาอ่านผลในเว็บ) ส่วนบทความทั่วไปใช้ square ก่อน
$detailCoverCandidate = $isLotteryArticle
    ? ($article->cover_image_landscape_path ?: ($article->cover_image_square_path ?: $article->cover_image_path))
    : ($article->cover_image_square_path ?: $article->cover_image_path);
```

**LINE URL preview จะแสดงรูปตาม OG meta tag** โดยอัตโนมัติ ดังนั้นไม่ต้องแนบรูป — URL เพียงอย่างเดียวก็พอ (บทความหวย = รูป landscape ไม่มีเลขรางวัล)

### ข้อกำหนด

- Image ต้องเป็น `.png` หรือ `.jpg` (ไม่ใช่ SVG) — หาก SVG ยังอยู่จะ abort
- ปุ่มแชร์จะ disabled ถ้าหวยยังออกไม่ครบ
- หาก render fail → แจ้ง admin ผ่าน LINE (`report-render-error`)

### ENV ที่เกี่ยวข้อง

```env
FACEBOOK_PAGE_ID=...
FACEBOOK_PAGE_ACCESS_TOKEN=...
```

Permissions ที่ต้องการ: `pages_manage_posts`, `pages_read_engagement`

---

## LINE Share Flow (Admin Manual)

ปุ่ม **LINE** (สีเขียว) ใน `/admin/articles` → Route: `POST /admin/articles/{article}/share-line`

### บทความหวย

ข้อความเดียวกับ Facebook lottery — ค้นหา Thai date จาก `LotteryResult` แล้วใส่ template:

```
ตรวจสลากกินแบ่งรัฐบาล
งวดประจำวันที่ {thai_draw_date}

ใครถูกรางวัลกันบ้าง โชคดี ร่ำรวย รับทรัพย์ กันทุกคน ครับ 🙏🙏🙏

สนใจเปลี่ยนเบอร์เสริมด้านการเงิน
Tel : 0963232656, 0963232665
Line : @supernumber

{article_url}
```

**ไม่มีรูปแนบ** — URL ใน LINE จะ preview รูป PNG โดยอัตโนมัติ (ผ่าน OG meta tag)
- หลังจาก Facebook share: `cover_image_square_path` → PNG
- OG image ก็เปลี่ยนจาก SVG → PNG
- LINE app แสดง PNG ให้เห็นเองโดยอัตโนมัติ

config key: `services.lottery.line_template_lottery_manual` (env: `LOTTERY_MSG_LINE_LOTTERY_MANUAL`)

### บทความทั่วไป

```
📝 บทความใหม่
{title}

{article_url}
```

**ไม่มีรูปแนบ** — ใช้ URL preview แทน

config key: `services.lottery.line_template_regular_manual` (env: `LOTTERY_MSG_LINE_REGULAR_MANUAL`)

