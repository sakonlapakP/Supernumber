# Article System

ระบบจัดการบทความของ Supernumber รองรับทั้งบทความทั่วไปและบทความหวยอัตโนมัติ

---

## Article Model

ตาราง `articles` — fields หลักที่เกี่ยวข้อง:

| Field | ประเภท | คำอธิบาย |
|-------|--------|----------|
| `title` | string | หัวข้อบทความ |
| `slug` | string | URL slug |
| `is_published` | boolean | เผยแพร่แล้วหรือไม่ |
| `published_at` | timestamp | เวลาเผยแพร่ (null = ทันที) |
| `content_updated_at` | timestamp | เวลาที่แก้ไขเนื้อหา/รูปปกล่าสุด (อัปเดตอัตโนมัติใน `Article::booted`) |
| `is_auto_post` | boolean | ให้ระบบ auto-post ไป Facebook/LINE หรือไม่ |
| `notified_at` | timestamp | เวลาที่ส่ง notification แล้ว (null = ยังไม่ส่ง) |
| `is_line_broadcasted` | boolean | broadcast ไป LINE followers แล้วหรือยัง |
| `cover_image_path` | string | path รูปปก (square SVG/PNG) |
| `cover_image_square_path` | string | path รูป square 1:1 |
| `cover_image_landscape_path` | string | path รูป landscape 16:9 |

---

## Auto-Publish และ LINE Notification

### Cron Trigger

Web cron เรียก endpoint ทุกนาที (แนะนำใช้ตัวใหม่ที่ครอบทุก scheduled command):

```
GET https://www.supernumber.co.th/cron/schedule-run/{CRON_SECRET}   ← แนะนำ (รัน schedule:run ทั้งหมด: publish + lottery + line retry)
GET https://www.supernumber.co.th/cron/publish/{CRON_SECRET}        ← ตัวเก่า (รันเฉพาะ articles:publish-scheduled)
```

Response ของ `/cron/schedule-run` มี `storage_link_ok` บอกด้วยว่า `public/storage` ยังเป็น symlink ปกติหรือไม่ (ถ้า `false` ให้ยิง `/cron/fix-storage-link/{CRON_SECRET}`)

### Command: `articles:publish-scheduled`

`app/Console/Commands/PublishScheduledArticles.php`

**ค้นหาบทความที่ต้องประมวลผล:**

```
is_auto_post = true
AND notified_at IS NULL
AND (
  (is_published = true AND published_at <= now())
  OR (is_published = false AND published_at <= now())  ← Draft ที่ถึงเวลาแล้ว
)
```

**สิ่งที่ทำ (ใน DB transaction):**

1. Set `notified_at = now()` (atomic — ป้องกัน duplicate จาก parallel run)
2. ถ้า Draft → flip `is_published = true`
3. Post ไป Facebook Page ผ่าน `FacebookPagePoster::postArticle()`
4. ส่ง LINE notification ผ่าน `LineNotifier::queueText('article_published', $message)`

**ข้อความ LINE ที่ส่ง:**

```
📢 เผยแพร่บทความใหม่แล้ว!

หัวข้อ: {title}
แชร์ไปที่ Facebook Page: สำเร็จ ✅ / ไม่สำเร็จ ❌

{article_url}
```

---

## Manual Share จาก Admin Panel (`/admin/articles`)

### ปุ่มที่มีในแต่ละ row (published article)

| ปุ่ม | สี | Action |
|------|-----|--------|
| Facebook Page | น้ำเงิน `#1877F2` | แชร์ไป Facebook Page พร้อมรูป *(ต้องพิมพ์ `confirm` ยืนยันก่อนส่ง ทั้งหน้าบ้านและหลังบ้าน)* |
| Line (group) | เขียว `#06C755` | ส่งเข้า LINE Group *(popup แจ้งชัดว่าอยู่ในโหมดทดสอบส่งหาแชทส่วนตัวคนเดียว หรือโหมดปกติส่งเข้ากลุ่ม LINE)* |
| Broadcast (LINE Official) | เทา `#f1f5f9` (disabled) | ปิดใช้งานชั่วคราว (กดไม่ได้บนหน้า Admin) |
| ลบ | แดง | ลบบทความ (manager/admin เท่านั้น) |

---

## Facebook Share Flow

`FacebookPagePoster::postArticle()` detect ประเภท article จาก slug pattern และใช้ message template ที่เหมาะสม:

### บทความหวย (slug ตรงกับ `thai-goverment-lottery-{YYYYMM}(first|second)`)

1. ตรวจสอบว่าหวยออกครบ 100% (`$lotteryIsComplete`) — ถ้าไม่ครบ จะ block
2. Browser render SVG → PNG ด้วย Canvg (CDN: `cdn.jsdelivr.net/npm/canvg@3.0.10`)
   - ดึง SVG ผ่าน proxy: `GET /admin/articles/get-svg-proxy?path={svgPath}`
   - inject font Kanit-700 จาก `/fonts/Kanit-700.ttf`
   - วาดลง `<canvas id="render-canvas">` ขนาด 1200×1200px
   - แปลง canvas → PNG base64
3. Upload PNG: `POST /admin/articles/{id}/upload-rendered-image`
   - server บันทึกไฟล์ลง `storage/app/public/`
   - อัปเดต `cover_image_square_path` ใน DB
4. Form submit → `POST /admin/articles/{article}/share-social`
5. `FacebookPagePoster::postArticle()` สร้างข้อความจาก `services.lottery.fb_template_lottery`:
   ```
   ตรวจสลากกินแบ่งรัฐบาล
   งวดประจำวันที่ {thai_draw_date}

   ใครถูกรางวัลกันบ้าง โชคดี ร่ำรวย รับทรัพย์ กันทุกคน ครับ 🙏🙏🙏

   สนใจเปลี่ยนเบอร์เสริมด้านการเงิน
   Tel : 0963232656, 0963232665
   Line : @supernumber

   {article_url}
   ```
6. Upload `cover_image_square_path` (PNG) → Facebook Graph API v19.0 `/photos`

### บทความทั่วไป

- Form submit โดยตรง (ไม่ต้อง render)
- ข้อความจาก `services.lottery.fb_template_regular`: `{title}\n\n{excerpt}\n\n{article_url}`
- ใช้ `cover_image_landscape_path` หรือ `cover_image_path`
- ต้องเป็นไฟล์ `.png` หรือ `.jpg` — SVG จะถูก abort

config key: `services.lottery.fb_template_regular` (env: `LOTTERY_MSG_FB_REGULAR`)

### Error Handling

- Render fail → alert + `POST /admin/articles/{id}/report-render-error` → แจ้ง admin ผ่าน LINE
- Facebook API fail → แสดง error message บนหน้า

---

## Open Graph (og:image) Meta Tags

หน้า article detail (`/articles/{slug}`) ใช้ OG meta tags เพื่อให้ Facebook และ LINE แสดง preview รูปภาพเมื่อแชร์ลิงก์

### Layout หลัก: `resources/views/layouts/app.blade.php`

| Meta Tag | Default | หมายเหตุ |
|----------|---------|----------|
| `og:image` | `images/home_banner.jpg` | override ได้จาก child view |
| `og:image:width` | `1200` | override ได้ |
| `og:image:height` | `630` (landscape) | override ได้ |
| `og:image:type` | `image/jpeg` | fixed |
| `twitter:card` | `summary_large_image` | override ได้ |

### Article Detail: `resources/views/articles/show.blade.php`

ตรวจสอบว่า cover เป็น square หรือ landscape แล้วตั้ง height และ twitter:card ให้ตรง:

```php
$ogIsSquare = (bool) $article->cover_image_square_path;
// Square   → og:image:height=1200, twitter:card=summary
// Landscape → og:image:height=630,  twitter:card=summary_large_image
```

**ลำดับความสำคัญรูป OG:** `cover_image_square_path` → `cover_image_path` → `home_banner.jpg`

### ทำไมต้องระบุ width/height

Facebook ต้องดาวน์โหลดและวิเคราะห์รูปเพื่อหาขนาด ถ้าไม่ระบุ dimensions:
- รูป square (1200×1200) อาจไม่โหลดขึ้น preview เลย
- Preview แสดงผิดขนาดหรือ crop ผิด

การระบุ `og:image:width` + `og:image:height` ช่วยให้ Facebook รู้ขนาดล่วงหน้าโดยไม่ต้องดาวน์โหลดก่อน

---

## LINE Group Share Flow

Route: `POST /admin/articles/{article}/share-line` (admin.articles.share-line)

ทั้งสองประเภทส่งแค่ข้อความ (text only) ไม่แนบรูป — URL ใน LINE จะแสดง preview รูปบทความผ่าน OG meta tags

### บทความหวย

ค้นหา `LotteryResult` จาก `published_at` date หรือ slug pattern เพื่อดึง Thai date:

```
ตรวจสลากกินแบ่งรัฐบาล
งวดประจำวันที่ {thai_draw_date}

ใครถูกรางวัลกันบ้าง โชคดี ร่ำรวย รับทรัพย์ กันทุกคน ครับ 🙏🙏🙏

สนใจเปลี่ยนเบอร์เสริมด้านการเงิน
Tel : 0963232656, 0963232665
Line : @supernumber

{article_url}
```

config key: `services.lottery.line_template_lottery_manual`

### บทความทั่วไป

```
📝 บทความใหม่
{title}

{excerpt}

{article_url}
```

config key: `services.lottery.line_template_regular_manual` (env: `LOTTERY_MSG_LINE_REGULAR_MANUAL`)

ส่งผ่าน `LineNotifier::queueMessages('article_shared', [...], $article)` เข้า default LINE Group

---

## LINE Broadcast (ส่งหาผู้ติดตาม OA ทุกคน)

Route: `POST /admin/articles/{article}/broadcast-line` (admin.articles.broadcast-line)

- ส่งผ่าน `LineNotifier::queueBroadcastMessages('article_broadcast', $messages)`
- ใช้ LINE Messaging API endpoint `/v2/bot/message/broadcast`
- บันทึก `is_line_broadcasted = true` หลังส่งสำเร็จ (ป้องกัน duplicate)

---

## DOM Elements ที่จำเป็นสำหรับ JS Render

ต้องมีใน HTML ของหน้า admin/articles (อยู่ก่อน `@endsection`):

```html
<div id="render-overlay" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.75); z-index:9999; ...">
  <p id="render-status" style="color:#fff; ..."></p>
</div>
<canvas id="render-canvas" style="display:none;"></canvas>
```

หากขาด elements เหล่านี้ → JS crash ที่ `canvas.getContext('2d')` → `renderAndShareSocial` ไม่ถูก define → ปุ่มแชร์ทั้งหมดใช้ไม่ได้

---

## ตารางแผนการเผยแพร่บทความ (`article_plans`)

ตาราง DB ที่เก็บแผนงาน — แสดงใน `/admin/articles` ส่วนล่าง

### Migration

สร้างตารางด้วย:

```
php artisan migrate
```

Migration file: `database/migrations/2026_05_11_090708_create_article_plans_table.php`

### Seeder

ข้อมูลแผนปี **69–80 (Gregorian 2026–2037)** ครบ 12 เดือนต่อปี อยู่ใน `ArticlePlanSeeder`:

```
php artisan db:seed --class=ArticlePlanSeeder
```

> ⚠️ Seeder จะ **truncate** `article_plans` ก่อน insert ทุกครั้ง — ข้อมูลที่ admin แก้ไขไว้จะหายหมด ใช้เฉพาะตอน setup ครั้งแรก

### โครงสร้าง Template ต่อเดือน

แต่ละปี (2026–2037) ใช้ template เดียวกัน ≈ 5–6 items/เดือน × 12 เดือน ≈ **66 items/ปี** รวม ~792 items ทั้งหมด

| เดือน | Items หลัก |
|-------|-----------|
| มกราคม | 1 (หวย/ปีใหม่), 9 (วันเด็ก), 16 (หวย), 23 (Evergreen) |
| กุมภาพันธ์ | 1 (หวย), 6 (ตรุษจีน*), 14 (วาเลนไทน์), 16 (หวย), 21 (มาฆบูชา*), 26 (Evergreen) |
| มีนาคม | 1, 16 (หวย), 8, 24, 30 (Evergreen) |
| เมษายน | 1, 16 (หวย), 6 (วันจักรี), 13 (สงกรานต์), 24 (Evergreen) |
| พฤษภาคม | 11 (พืชมงคล*), 16 (หวย), 22, 27, 31 (วิสาขบูชา*) |
| มิถุนายน | 1, 16 (หวย), 8, 21 (Evergreen), 26 (วันสุนทรภู่) |
| กรกฎาคม | 1, 16 (หวย), 8, 23 (Evergreen), 28 (ร.10), 29 (อาสาฬห*) |
| สิงหาคม | 1, 16 (หวย), 8, 25 (Evergreen), 12 (วันแม่), 15 (คเณศ*) |
| กันยายน | 1, 16 (หวย), 8, 21, 30 (Evergreen), 25 (ไหว้พระจันทร์*) |
| ตุลาคม | 1, 16 (หวย), 8 (Evergreen), 20 (กินเจ*), 23 (วันปิยมหาราช) |
| พฤศจิกายน | 1, 16 (หวย), 8 (Evergreen), 24 (ลอยกระทง*), 29 (Evergreen) |
| ธันวาคม | 1, 16 (หวย), 5 (วันพ่อ), 10 (รัฐธรรมนูญ), 24 (Evergreen), 31 (สิ้นปี) |

\* วันที่เหล่านี้อิงจันทรคติ/เทศกาลที่เปลี่ยนแต่ละปี — ใช้วันที่ **approximate** จากปี 69 เป็น template  
Admin สามารถแก้วันที่ได้ผ่านปุ่ม Edit ในตาราง (modal มี date picker + time + type + topic)

### การทำงาน

- Query ดึงข้อมูล `whereYear('publish_date', $planYear)` — clamp ไว้ที่ 2026–2037
- URL parameter: `?plan_year=2027` เปลี่ยนปีที่แสดง (default = ปีปัจจุบัน)
- Year switcher (ปุ่ม ‹ ปีก่อน / ปีถัดไป ›) อยู่ในหัวของตาราง
- Manager เพิ่ม/แก้ไข/ลบแผนงานได้ผ่านปุ่ม "+ เพิ่มแผนงาน" และปุ่ม Edit ต่อ row
- Row ที่มีบทความแล้ว (ตรวจจาก `published_at` date หรือ slug pattern ของหวย) จะแสดง ✅

---

## ENV ที่เกี่ยวข้อง

```env
# Facebook
FACEBOOK_PAGE_ID=...
FACEBOOK_PAGE_ACCESS_TOKEN=...

# LINE
LINE_CHANNEL_ACCESS_TOKEN=...
LINE_GROUP_ID=C...
LINE_LOTTERY_GROUP_ID=C...      # ถ้าว่าง ใช้ LINE_GROUP_ID
LINE_NOTIFICATION_TEST_MODE=false
LINE_ADMIN_USER_ID=

# Cron
CRON_SECRET=supernumber_secret_789

# Message Templates (optional — ถ้าไม่ set ใช้ default ใน config/services.php)
LOTTERY_MSG_FB_LOTTERY=...          # FB message สำหรับบทความหวย
LOTTERY_MSG_FB_REGULAR=...          # FB message สำหรับบทความทั่วไป
LOTTERY_MSG_LINE_LOTTERY_MANUAL=... # LINE message สำหรับบทความหวย (manual share)
LOTTERY_MSG_LINE_REGULAR_MANUAL=... # LINE message สำหรับบทความทั่วไป (manual share)
```

---

## 🚀 คำสั่ง: สร้างบทความ 3 เรื่อง (วันสำคัญ ไม่เกี่ยวตัวเลข)

**วันที่:** 14 มิถุนายน 2026  
**สถานะ:** กำลังทำ (ในกระบวนการ)

### บทความที่ 1: วันลอยกระทง
- **วันที่:** 24 พฤศจิกายน (ทุกปี)
- **หัวข้อ:** ประเพณี ประวัติศาสตร์ วัฒนธรรม
- **สถานะ:** ✅ สำเร็จ
- **Slug:** loy-kratong-festival-tradition-history
- **เนื้อหา:** 850+ คำ | 5 keywords | 10 LSI keywords

### บทความที่ 2: วันแม่
- **วันที่:** 12 สิงหาคม (ทุกปี)
- **หัวข้อ:** ประวัติศาสตร์ บทบาทสังคม ความสำคัญ
- **สถานะ:** ✅ สำเร็จ
- **Slug:** mothers-day-thailand-history-significance
- **เนื้อหา:** 780+ คำ | 5 keywords | 10 LSI keywords

### บทความที่ 3: วันพ่อ
- **วันที่:** 5 ธันวาคม (ทุกปี)
- **หัวข้อ:** ประวัติศาสตร์ บทบาทสังคม ความสำคัญ
- **สถานะ:** ✅ สำเร็จ
- **Slug:** fathers-day-thailand-history-significance
- **เนื้อหา:** 820+ คำ | 5 keywords | 10 LSI keywords

### ข้อกำหนดการเขียน:
- ✅ เนื้อหา 500-1500 คำ ภาษาไทย
- ✅ HTML tags: `<h2>, <h3>, <p>, <ul>, <li>` เท่านั้น
- ✅ **ไม่เชื่อมตัวเลข/โหราศาสตร์** — เน้นประเพณี ประวัติศาสตร์ วัฒนธรรม
- ✅ is_published: false
- ✅ is_auto_post: true
- ✅ Meta description: 120-155 ตัวอักษร
- ✅ Keywords: 5 คำ
- ✅ LSI Keywords: 10 คำ
