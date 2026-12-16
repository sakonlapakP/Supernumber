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
| `recommended_number_groups` | json | ชุดหัวข้อ + เลขที่เกี่ยวข้อง (`[{"title":"เด็กเรียนดี","numbers":["145","541","451"]}]`) สำหรับสุ่มเบอร์ที่ว่างและมีเลขดังกล่าวมาแสดงท้ายบทความ (รองรับทั้งพิมพ์เลขเองและเลือกเลขคู่ตามหมวดความหมายจาก `PhoneNumber::goodPairsByTopic()`) |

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

---

## 🎉 บทความวันขึ้นปีใหม่ พ.ศ. 2570 (ค.ศ. 2027)

- **วันที่สร้าง / อัปเดต:** 2 ธันวาคม 2026 (ปรับแนวคำอวยพร 6 ธันวาคม 2026)
- **ชื่อบทความ (Title):** `สุขสันต์วันปีใหม่ 2570`
- **วันเวลาเผยแพร่อัตโนมัติ:** `2027-01-01 09:00` (`Asia/Bangkok`) | `is_published: false`, `is_auto_post: true`
- **Slug:** `new-year-blessings-2570`
- **หัวข้อ:** คำอวยพรวันปีใหม่ 2570 แบ่งตามผู้รับ และบทกลอนสวัสดีปีใหม่ 2570 (ไม่ใส่ประวัติศาสตร์ และไม่เชื่อมโยงตัวเลข/โหราศาสตร์)
- **SEO:** Meta description 145 ตัวอักษร | 5 keywords | 10 LSI keywords
- **รูปภาพปก (Compose บน Template แบรนด์ Supernumber):**
  - Landscape (`1582×994`): `public/images/holidays/new_year_2570_landscape.png` → `images/new_year_2570_landscape.png`
  - Square (`1254×1254`): `public/images/holidays/new_year_2570_square.png` → `images/new_year_2570_square.png`
- **Seeder / Migration:** `Database\Seeders\NewYear2570ArticleSeeder` และ `database/migrations/2026_12_02_210000_seed_new_year_2570_article.php` (ซิงค์รูปลง `public` disk + อัปเดตสถานะ `article_plans` วันที่ `2027-01-01` เป็น `done`)
- **Feature Test:** `tests/Feature/NewYear2570ArticleSeederTest.php`

### ข้อกำหนดเพิ่มเติม: วันสำคัญที่ไม่ใช่วันประวัติศาสตร์
- สำหรับวันสำคัญที่ไม่ใช่วันประวัติศาสตร์ เช่น **วันปีใหม่, วันพ่อ, วันแม่** ให้ตั้งชื่อบทความแบบสั้นกระชับตรงประเด็น (เช่น `สุขสันต์วันปีใหม่ 2570`, `สุขสันต์วันแม่ ...`, `สุขสันต์วันพ่อ ...`)
- เน้นเนื้อหาเป็น **คำอวยพรและบทกลอนอบอุ่น** เท่านั้น ไม่ต้องใส่เนื้อหาประวัติศาสตร์หรือประวัติความเป็นมา (เก็บแนวประวัติศาสตร์ไว้เฉพาะวันสำคัญทางประวัติศาสตร์ เช่น วันจักรี, วันรัฐธรรมนูญ)

### การแสดงผลคอลัมน์รูปหน้าปกในหน้า Admin (`/admin/articles`)
- คอลัมน์ `รูปหน้าปก` ใน `resources/views/admin/articles.blade.php` แสดงเฉพาะ **รูปปกแนวนอนขนาด `96×60px`** (เลือก `cover_image_landscape_path` เป็นหลัก พร้อม fallback ไป `cover_image_path ?: cover_image_square_path` สำหรับบทความเก่า)
- เมื่อเอาเมาส์ชี้ (Hover) หรือโฟกัสที่รูปปก จะแสดงกล่องพรีวิวรูปใหญ่แบบลอย (`#article-cover-hover-preview`, `position: fixed`, กว้างสูงสุด `400px`) พร้อมจัดตำแหน่งให้อยู่ในกรอบหน้าจออัตโนมัติไม่โดนขอบตารางหรือขอบล่างตัด

---

## บทความวันเด็กแห่งชาติ พ.ศ. 2570 (`childrens-day-blessings-2570`)

- **วันที่อัปเดต:** 11 ธันวาคม 2026
- **ชื่อบทความ (Title):** `สุขสันต์วันเด็ก กับคู่เลขเสริมสติปัญญาดี เบอร์มงคลเหมาะกับวัยเรียน`
- **วันเวลาเผยแพร่อัตโนมัติ:** `2027-01-09 09:00` (`Asia/Bangkok`) | `is_published: false`, `is_auto_post: true`
- **Slug:** `childrens-day-blessings-2570`
- **เนื้อหา:** ปรับปรุงจากคอนเทนต์เก่าเรื่องวันเด็ก โดยขยายเนื้อหา SEO คู่เลขเสริมสติปัญญาดี (`14 / 41`, `15 / 51`, `16 / 61`) และเคล็ดลับเลือกเบอร์สำหรับวัยเรียน/นักศึกษา พร้อมตัดรายชื่อเบอร์เก่าและโปรซิมออก เปลี่ยนเป็น CTA ไปยัง `www.supernumber.co.th` และ LINE `@supernumber`
- **รูปภาพปก (ใช้ฟอนต์ Kanit + กลิ่นอาย Template Supernumber):**
  - Landscape (`1582×994`): `public/images/holidays/childrens_day_2570_landscape.png` → `articles/2027/childrens-day-blessings-2570/childrens-day-blessings-2570_cover.png`
  - Square (`1254×1254`): `public/images/holidays/childrens_day_2570_square.png` → `articles/2027/childrens-day-blessings-2570/childrens-day-blessings-2570.png`
- **Seeder / Migration:** `Database\Seeders\ChildrensDay2570ArticleSeeder` และ `database/migrations/2026_12_11_060500_update_childrens_day_2570_article.php`
- **Feature Test:** `tests/Feature/ChildrensDay2570ArticleSeederTest.php`

---

## บทความ Evergreen ต้นเดือนมกราคม พ.ศ. 2570 (`january-wealth-lucky-numbers-2570`)

- **วันที่สร้าง:** 11 ธันวาคม 2026
- **ชื่อบทความ (Title):** `มกรา พารวย เสริมด้วยคู่เลขสวย ร่ำรวยความมงคล รับต้นปี`
- **วันเวลาเผยแพร่อัตโนมัติ:** `2027-01-05 09:09` (`Asia/Bangkok`) | ประเภท `Evergreen` | `is_published: false`, `is_auto_post: true`
- **Slug:** `january-wealth-lucky-numbers-2570`
- **เนื้อหา:** ปรับปรุงจากคอนเทนต์เก่าเรื่องมกรา พารวย เป็นบทความ SEO แนะนำ 5 คู่เลขมงคลเสริมการเงิน (`28/82`, `36/63`, `46/64`, `56/65`, `78/87`) พร้อมวิธีเลือกเบอร์และ CTA สู่ `www.supernumber.co.th` และ LINE `@supernumber`
- **รูปภาพปก (ใช้ฟอนต์ Kanit + กลิ่นอาย Template Supernumber):**
  - Landscape (`1582×994`): `public/images/holidays/january_wealth_2570_landscape.png` → `articles/2027/january-wealth-lucky-numbers-2570/january-wealth-lucky-numbers-2570_cover.png`
  - Square (`1254×1254`): `public/images/holidays/january_wealth_2570_square.png` → `articles/2027/january-wealth-lucky-numbers-2570/january-wealth-lucky-numbers-2570.png`
- **Seeder / Migration:** `Database\Seeders\JanuaryWealth2570ArticleSeeder` และ `database/migrations/2026_12_11_061500_seed_january_wealth_2570_article.php`
- **Feature Test:** `tests/Feature/JanuaryWealth2570ArticleSeederTest.php`

---

## บทความ Evergreen ปลายเดือนมกราคม พ.ศ. 2570 (`check-current-number-supernumber-2570`)

- **วันที่สร้าง:** 11 ธันวาคม 2026
- **ชื่อบทความ (Title):** `ตรวจเช็คเบอร์ปัจจุบัน รู้ทันความก้าวหน้าของอนาคต`
- **วันเวลาเผยแพร่อัตโนมัติ:** `2027-01-23 09:09` (`Asia/Bangkok`) | ประเภท `Evergreen` | `is_published: false`, `is_auto_post: true`
- **Slug:** `check-current-number-supernumber-2570`
- **เนื้อหา:** บทความ SEO โปรโมทบริการวิเคราะห์เบอร์ฟรีด้วยตัวเองบน `www.supernumber.co.th` และบริการจัดวางเบอร์โดย อ.พี่จิมมี่ พร้อมตารางเปรียบเทียบบริการ ขั้นตอน 3 ขั้น และ FAQ (ตัดรายชื่อเบอร์แบบ Hardcode ออก)
- **รูปภาพปก (ใช้ฟอนต์ Kanit + กลิ่นอาย Template Supernumber):**
  - Landscape (`1582×994`): `public/images/holidays/check_current_number_2570_landscape.png` → `articles/2027/check-current-number-supernumber-2570/check-current-number-supernumber-2570_cover.png`
  - Square (`1254×1254`): `public/images/holidays/check-current-number-supernumber-2570/check-current-number-supernumber-2570.png`
- **Seeder / Migration:** `Database\Seeders\CheckCurrentNumber2570ArticleSeeder` และ `database/migrations/2026_12_11_064500_seed_check_current_number_2570_article.php`
- **Feature Test:** `tests/Feature/CheckCurrentNumber2570ArticleSeederTest.php`

---

## บทความวันดี วันที่ 9 เดือน 9 พ.ศ. 2570 (`ninth-day-ninth-month-meaning-of-9`)

- **วันที่สร้าง:** 12 ธันวาคม 2026
- **ชื่อบทความ (Title):** `วันที่ 9 เดือน 9 รู้จักเลข 9 ดาวเกตุคืออะไร`
- **วันเวลาเผยแพร่อัตโนมัติ:** `2027-09-09 09:09` (`Asia/Bangkok`) | ประเภท `วันสำคัญ` | `is_published: false`, `is_auto_post: true`
- **Slug:** `ninth-day-ninth-month-meaning-of-9`
- **เนื้อหา:** คำอวยพรวันดี 9 เดือน 9 พร้อมเจาะลึกเลข 9 คือ **ดาวเกตุ (พระเกตุ)** ว่าดาวเกตุคืออะไรในโหราศาสตร์ไทย (วิญญาณธาตุ/อากาศธาตุ, ตัวขยายพลัง, สิ่งศักดิ์สิทธิ์คุ้มครอง, ลางสังหรณ์, เทคโนโลยี/ต่างประเทศ) ตารางสรุปคุณสมบัติ และวิธีเสริมพลังดีในวัน 9/9 (ตัดส่วน FAQ ออกตามความต้องการ)
- **รูปภาพปก (Single Source of Truth ใน `storage/app/public/articles/2027/ninth-day-ninth-month-meaning-of-9/`, กรอบบาง Minimal + ฟอนต์ Kanit เท่านั้น):**
  - Landscape (`1582×994`): `articles/2027/ninth-day-ninth-month-meaning-of-9/ninth-day-ninth-month-meaning-of-9_cover.png`
  - Square (`1254×1254`): `articles/2027/ninth-day-ninth-month-meaning-of-9/ninth-day-ninth-month-meaning-of-9.png`
- **Seeder / Migration:** `Database\Seeders\NinthDayNinthMonth2570ArticleSeeder` และ `database/migrations/2026_12_12_064000_seed_ninth_day_ninth_month_2570_article.php`
- **Feature Test:** `tests/Feature/NinthDayNinthMonth2570ArticleSeederTest.php`

---

## บทความวันวิสาขบูชา พ.ศ. 2570 (`visakha-bucha-day-2570`)

- **วันที่สร้าง:** 13 ธันวาคม 2026
- **ชื่อบทความ (Title):** `วันวิสาขบูชา ขึ้น 15 ค่ำ เดือน 6 (20 พฤษภาคม 2570) น้อมรำลึกวันประสูติ ตรัสรู้ ปรินิพพาน พร้อมคู่เลขมงคลสายบุญ`
- **วันเวลาเผยแพร่อัตโนมัติ:** `2027-05-20 09:00` (`Asia/Bangkok`) | ประเภท `วันสำคัญ` | `is_published: false`, `is_auto_post: true`
- **Slug:** `visakha-bucha-day-2570`
- **เนื้อหา:** ความสำคัญของวันวิสาขบูชา วันสำคัญสากลของโลก และเหตุการณ์มหัศจรรย์ 3 ประการ (ประสูติ ตรัสรู้ ปรินิพพาน), หลักธรรมอริยสัจ 4 ความกตัญญู และอัปปมาทธรรม, แนวทางทำบุญตักบาตร-รักษาศีล-เวียนเทียน, ตารางเจาะลึกคู่เลขมงคลสายบุญและสติปัญญา (`59/95`, `45/54`, `15/51`, `55`, `56/65`) พร้อมกลุ่มเบอร์แนะนำอัตโนมัติท้ายบทความ
- **รูปภาพปก (Single Source of Truth ใน `storage/app/public/articles/2027/visakha-bucha-day-2570/`, กรอบบาง Minimal + โลโก้ `[S]` + ฟอนต์ Kanit เท่านั้น):**
  - Landscape (`1582×994`): `articles/2027/visakha-bucha-day-2570/visakha-bucha-day-2570_cover.png`
  - Square (`1254×1254`): `articles/2027/visakha-bucha-day-2570/visakha-bucha-day-2570.png`
- **Seeder / Migration:** `Database\Seeders\VisakhaBucha2570ArticleSeeder` และ `database/migrations/2026_12_13_132000_seed_visakha_bucha_2570_article.php` (ซิงค์วันที่ `article_plans` ของวันวิสาขบูชา พ.ศ. 2570 เป็นวันที่จริง `2027-05-20` และอัปเดตสถานะเป็น `done`)
- **Feature Test:** `tests/Feature/VisakhaBucha2570ArticleSeederTest.php`

---

## บทความระบบวิเคราะห์เบอร์ “วิเคราะห์เลย แม่นชัวร์!” (`analyze-phone-number-accurate-supernumber-2570`)

- **วันที่สร้าง:** 13 ธันวาคม 2026
- **ชื่อบทความ (Title):** `วิเคราะห์เลย แม่นชัวร์! เช็กความหมายเบอร์โทรศัพท์ฟรี เปรียบเทียบละเอียดที่ Supernumber`
- **สถานะ:** ฉบับร่าง (`is_published: false`, `is_auto_post: false`, `published_at: null`)
- **Slug:** `analyze-phone-number-accurate-supernumber-2570`
- **เนื้อหา:** แนะนำบริการวิเคราะห์เบอร์โทรศัพท์เบื้องต้นฟรีและเปรียบเทียบอย่างละเอียดตามหลักศาสตร์พลังตัวเลข โดยผู้เชี่ยวชาญ Supernumber, ตารางเปรียบเทียบรูปแบบการวิเคราะห์, ขั้นตอน 3 ขั้น, FAQ และ CTA (`0963232656, 0963232665`, LINE `@supernumber`)
- **รูปภาพปก (Single Source of Truth ใน `storage/app/public/articles/2027/analyze-phone-number-accurate-supernumber-2570/`, กรอบบาง Minimal + โลโก้ `[S]` + ฟอนต์ Kanit + MacBook Pro & iPhone 16 Pro รุ่นใหม่แสดงหน้าเว็บล่าสุด):**
  - Landscape (`1582×994`): `articles/2027/analyze-phone-number-accurate-supernumber-2570/analyze-phone-number-accurate-supernumber-2570_cover.png`
  - Square (`1254×1254`): `articles/2027/analyze-phone-number-accurate-supernumber-2570/analyze-phone-number-accurate-supernumber-2570.png`
- **Seeder / Migration:** `Database\Seeders\AnalyzeNumberAccurate2570ArticleSeeder` และ `database/migrations/2026_12_13_134000_seed_analyze_number_accurate_2570_article.php`
- **Feature Test:** `tests/Feature/AnalyzeNumberAccurate2570ArticleSeederTest.php`

---

## มาตรฐานความยาวและโครงสร้างบทความ SEO (Evergreen / สาระตัวเลข)

เพื่อให้บทความสามารถแข่งขันติดหน้าแรก Google และรองรับ Featured Snippet ได้จริง บทความประเภท **Evergreen** หรือบทความแนะนำคู่เลขมงคลต้องมีองค์ประกอบครบดังนี้:

- **ความยาวเนื้อหา:** แนะนำ **1,000 – 1,500 คำ** (หรืออย่างน้อย `>= 3,500` ตัวอักษรภาษาไทยหลังตัด HTML tags)
- **โครงสร้างหัวข้อ (Heading Hierarchy):** ใช้ `<h2>` แบ่งหมวดหลัก และ `<h3>` เจาะลึกรายคู่เลข/รายหัวข้อย่อย (ห้ามใช้ `<h1>` ซ้ำในเนื้อหา)
- **เนื้อหาที่ต้องมีครบ:**
  1. **บทนำ (Intro):** เปิดด้วยคีย์เวิร์ดหลักและภาพรวมประโยชน์ที่ผู้อ่านจะได้รับ
  2. **เจาะลึกคู่เลข:** อธิบายความหมาย จุดเด่น และกลุ่มอาชีพ/กลุ่มเป้าหมายที่เหมาะสม
  3. **ตารางสรุปเปรียบเทียบ (`<table>`):** สรุปคู่เลข พลังเด่น และกลุ่มที่แนะนำ เพื่อช่วยให้อ่านง่ายและเพิ่มโอกาสติด Google Featured Snippet
  4. **หลักการจัดวางเลข 7 หลักท้าย + ข้อควรเลี่ยง:** แนะนำวิธีจัดตำแหน่งและคู่เลขที่ควรหลีกเลี่ยง
  5. **คำถามที่พบบ่อย (FAQ):** อย่างน้อย 3–4 คำถาม-คำตอบ เพื่อดัก Long-tail Keywords
  6. **CTA ปิดท้าย:** ชวนเลือกดูเบอร์และวิเคราะห์เบอร์ฟรีที่ `www.supernumber.co.th`, โทร `096-323-2656, 096-323-2665`, LINE `@supernumber` (ไม่ใส่รายชื่อเบอร์แบบ Hardcode และไม่ใส่ Emoji ในเนื้อหาเว็บ)
- **SEO Metadata:**
  - `meta_description`: 120–155 ตัวอักษร
  - `keywords`: 5 คำหลัก
  - `lsi_keywords`: 10 คำรอง/คำที่เกี่ยวข้อง

---

## มาตรฐานฟอนต์รูปปกบทความ (Template Minimal / กรอบบาง)

- **ใช้ฟอนต์ `Kanit` จาก `public/fonts/` ทั้งภาพ** (ทั้งหัวข้อภาษาไทย, ข้อความรอง, แถบตัวเลข, โลโก้ `[S]`, `SUPERNUMBER` ด้านบน, และ `SUPERNUMBER.CO.TH` + ช่องทางติดต่อด้านล่าง)
- **ห้ามใช้ `Cinzel` หรือฟอนต์มีเชิง (Serif)** บนรูปปก Template Minimal เพื่อให้สอดคล้องกับสไตล์มาตรฐาน (*มกรา พารวย*, *วันเด็ก*) ทุกบทความ
