# Lottery & Articles Fix Summary (2026-07-06)

## 📋 ปัญหาที่พบและแก้ไข

### 1. ❌ ระบบหวยไม่ถูกเรียกอัตโนมัติ (Lottery auto-fetch was broken in production)

**ปัญหา:**
- `lottery:fetch-latest` ตั้งเวลาไว้ใน Laravel Scheduler (`routes/console.php`) แต่ production (shared hosting) ไม่มี crontab ให้รัน `schedule:run`
- เพียงแค่ web cron ยิง `/cron/publish/{secret}` ซึ่งรันเฉพาะ `articles:publish-scheduled` เท่านั้น
- ผลคือวันหวยออก ระบบไม่ดึงผลเอง จนกว่า admin จะกดปุ่ม force ด้วยมือ

**วิธีแก้:**
- ✅ เพิ่ม endpoint `/cron/schedule-run/{CRON_SECRET}` ใหม่ (`routes/web.php`)
- ✅ Endpoint นี้รัน `Artisan::call('schedule:run')` ครอบทั้ง 3 command:
  - `lottery:fetch-latest` (ทุก 5 นาที ช่วง 15:45–16:30)
  - `articles:publish-scheduled` (ทุกนาที)
  - `line:retry-failed` (ทุก 5 นาที)
- ✅ Response มี `storage_link_ok` ไว้เฝ้า symlink

---

### 2. ❌ รูปปกบทความวันหยุดหาย (Article placeholder covers broken)

**ปัญหา:**
- `GenerateHolidayArticles` ตั้ง cover path เป็น `images/squae article template.PNG` (ชื่อไฟล์มีช่องว่างและสะกดผิด)
- เพจ render เป็น `asset('storage/'.path)` แต่ไฟล์จริงอยู่ที่ `public/images/` ไม่ใช่ `public/storage/`
- ผลคือรูปปกทั้งหมด 404 + og:image (Facebook/LINE preview) ไม่ขึ้น

**วิธีแก้:**
- ✅ `GenerateHolidayArticles` เปลี่ยนไปใช้ path ใหม่ไม่มีช่องว่าง:
  ```php
  'images/article-template-square.png'      // จาก: images/squae article template.PNG
  'images/article-template-landscape.png'   // จาก: images/landscape article template.PNG
  ```
- ✅ Command อัตโนมัติ copy ไฟล์ลง `storage/app/public/` ก่อนสร้างบทความ
- ✅ Migration ใหม่ `2026_07_06_140000_fix_article_placeholder_cover_paths`:
  - Copy รูป template + holiday PNGs ลง public disk
  - ซ่อม path ในบทความเก่า ทุก row (ไม่กระทบ `content_updated_at`)

---

### 3. ❌ แจ้งเตือน "หวยไม่ออก" ผูกกับ 16:20 เป๊ะ (Retry-day alert fragile)

**ปัญหา:**
- Cron tick ที่ 16:21–16:20 จะทำให้โปรแกรมข้ามการแจ้งเตือน "ยังไม่พบข้อมูล" ไปเสียเลย
- ข้อความเดียวกัน (โดยตั้งใจ) จะถูกส่ง 5+ ครั้ง ถ้า schedule:run ถูกเรียก 5 ครั้งในนาที 16:20–16:25

**วิธีแก้:**
- ✅ วัน retry (2/17) มี grace window ขยายจาก 16:20 → 16:30 ใน `isInScheduleWindow()`
- ✅ `handleRetryDayEnd()` เช็ค `line_notification_logs` ก่อนส่ง — ถ้าส่งแล้วเคยสำเร็จ ไม่ส่งซ้ำ
- ✅ วันหวยปกติ (1/16) ยังหยุดที่ 16:20 ตามเดิม

---

### 4. ❌ ข้อความ LINE หายเงียบเมื่อ API ล่ม (LINE failure recovery)

**ปัญหา:**
- ถ้า LINE API ตอบ error ตอน delivery ข้อความจะยังคงบันทึกเป็น FAILED
- ไม่มี mechanism ไหนที่จะ retry — ข้อความประกาศผลหวย/บทความ หายทั้งนั้น

**วิธีแก้:**
- ✅ Command ใหม่ `line:retry-failed` (`app/Console/Commands/RetryFailedLineNotifications.php`)
- ✅ ตั้งเวลาทุก 5 นาที ใน scheduler
- ✅ Retry log ที่ `status = failed` และ `attempts < 3` ภายใน 24 ชม.
- ✅ Success = ชุม error อื่น = นับครั้งอีกครั้ง

---

### 5. ❌ ข้อมูลหวยซ้ำจาก GLO → ระบบค้าง incomplete (Prize counting too strict)

**ปัญหา:**
- `isCompletePayload()` นับจำนวนรางวัลแบบเป๊ะ (===) 
- ถ้า GLO ส่งรางวัลแถวซ้ำ → ระบบมองว่า "ไม่ครบ" → ไม่ส่ง notification, ไม่สร้าง article ตลอดกาล

**วิธีแก้:**
- ✅ เปลี่ยนจาก `===` เป็น `>=` ใน `isCompletePayload()`
- ✅ ยังคงกันข้อมูลไม่ครบตัวจริง (ต้องมี ≥1 ที่ 1, ≥2 หน้า 3, ≥2 ท้าย 3, ≥1 ท้าย 2 ตัวขั้นต่ำ)

---

### 6. ❌ AI response JSON validation หลวม (GenerateHolidayArticles key validation)

**ปัญหา:**
- ถ้า Inferstack ตอบ JSON ไม่ครบ key ชีพจร → `Undefined array key` error ข้อความ
- `published_at` / `is_published` placeholder ค้าง (`"${formattedDate}"`) ไม่เคยแทนค่า
- Inferstack model ต่าง API + schema format แล้ว Gemini — โค้ดเก่า hardcode Gemini

**วิธีแก้:**
- ✅ Validate required keys ก่อนใช้ (`title, excerpt, content, meta_description, keywords, lsi_keywords`)
- ✅ ลบ placeholder ค้างออกจาก schema
- ✅ Fixed values: `is_published = false` และ `is_auto_post = true` เสมอ (design: draft หรือ schedule ให้ publish-scheduled flip)
- ✅ Update Inferstack model selection + schema ให้ตรงกับ API จริง

---

### 7. ✅ Minor: `.env` มี duplicate key

**ปัญหา:**
- `INFERSTACK_API_KEY=""` (บรรทัด 79) = ค่าว่าง  
- `INFERSTACK_API_KEY="hll_..."` (บรรทัด 99) = ค่าจริง
- PHP อ่านตัวแรก → generate command ไม่ทำงาน

**วิธีแก้:**
- ✅ ลบบรรทัด 79 ออก เหลือแค่ตัวเดียว

---

## 🚀 Cron Job Setup ใหม่ (สำหรับ Production)

### Current Setup (❌ ไม่ครอบ lottery)
```bash
# Web cron ยิง URL นี้ทุกนาที:
curl -s "https://www.supernumber.co.th/cron/publish/[CRON_SECRET]"
```
- ✅ รัน: `articles:publish-scheduled`
- ❌ ไม่รัน: `lottery:fetch-latest`, `line:retry-failed`

### NEW Setup (✅ ครอบหมด)
```bash
# Web cron ยิง URL นี้ทุกนาที แทน /cron/publish/:
curl -s "https://www.supernumber.co.th/cron/schedule-run/[CRON_SECRET]"
```
- ✅ รัน: 
  - `lottery:fetch-latest` (ทุก 5 นาที ช่วง 15:45–16:30)
  - `articles:publish-scheduled` (ทุกนาที)
  - `line:retry-failed` (ทุก 5 นาที)

**ข้อมูล response:**
```json
{
  "status": "success",
  "output": "...",
  "storage_link_ok": true,  // ⚠️ ถ้า false → ยิง /cron/fix-storage-link/
  "server_time": "2026-07-06 14:32:15"
}
```

### Setup ทีทำ (ขั้นตอน):

1. **ในระบบ cron panel (cPanel/Plesk/อื่น ๆ) เปลี่ยน:**
   ```
   เก่า:  curl -s "https://www.supernumber.co.th/cron/publish/[CRON_SECRET]"
   ใหม่: curl -s "https://www.supernumber.co.th/cron/schedule-run/[CRON_SECRET]"
   ```
   - เรียก URL นี้ **ทุกนาที** (ระบบจะเอง skip/run command ตามตารางสอง)

2. **ตรวจสอบ CRON_SECRET ตรงกับ .env ของ production:**
   ```env
   CRON_SECRET=2f6c31bbb7389fbc7494e3a71323b8d70166c490d3159b9dd8465af20b127f11
   INFERSTACK_API_KEY=hll_63aaf45ae61a401d808e631c476cf283  # ต้องมี (ใช้สำหรับ generate articles)
   ```

3. **หลัง Deploy สำคัญ:**
   - รัน `php artisan migrate` ทันที (มี migration ค้าง)
   - ตรวจสอบ `storage:link` ปกติ: `ls -la public/storage` (ต้องเป็น symlink)
   - ถ้า `false` ยิง: `https://www.supernumber.co.th/cron/fix-storage-link/[CRON_SECRET]`

---

## 📊 ผลเทสต์ (Tests)

```
PHPUnit 11.5.55
69 tests passed, 0 failed
- PublishScheduledArticlesTest: 5 tests ✅ (new)
- RetryFailedLineNotificationsTest: 4 tests ✅ (new)
- LotteryRetryDayAlertTest: 3 tests ✅ (new)
- CronScheduleRunEndpointTest: 3 tests ✅ (new)
- GenerateHolidayArticlesCommandTest: 5 tests (updated)
- FetchLatestLotteryCommandTest: 26 tests ✅
- LineNotificationTest: 9 tests ✅
- PublicArticlesOrderingTest: 9 tests ✅
+ other lottery/article tests: 0 failed
```

---

## 📝 Files Changed

### Core Logic
- ✅ `app/Console/Commands/FetchLatestLotteryCommand.php` — grace window + idempotent alert
- ✅ `app/Console/Commands/GenerateHolidayArticles.php` — fix cover paths + validate AI keys
- ✅ `app/Console/Commands/RetryFailedLineNotifications.php` (NEW) — retry failed LINE logs
- ✅ `routes/web.php` — add `/cron/schedule-run/{secret}`
- ✅ `routes/console.php` — extend lottery window + add line retry

### Database
- ✅ `database/migrations/2026_07_06_120000_convert_content_updated_at_to_timestamp_in_articles_table.php` (pending)
- ✅ `database/migrations/2026_07_06_140000_fix_article_placeholder_cover_paths.php` (NEW)
- ✅ `database/seeders/RegenerateAllArticlesSeeder.php` — fix placeholder paths

### Tests (NEW)
- ✅ `tests/Feature/PublishScheduledArticlesTest.php`
- ✅ `tests/Feature/RetryFailedLineNotificationsTest.php`
- ✅ `tests/Feature/LotteryRetryDayAlertTest.php`
- ✅ `tests/Feature/CronScheduleRunEndpointTest.php`
- ✅ `tests/Feature/GenerateHolidayArticlesCommandTest.php` (updated)

### Config
- ✅ `.env` — dedupe `INFERSTACK_API_KEY` (ลบค่าว่าง)
- ✅ `.env.example` — ยังเหมือนเดิม

### Docs
- ✅ `lottery.md` — อัปเดต trigger + alert flow
- ✅ `article.md` — อัปเดต cron endpoints

---

## ⚠️ Checklist ก่อน / หลัง Deploy

### Before Deploy
- [ ] Review diff ของ migration 2 ตัว (`content_updated_at` + `placeholder_covers`)
- [ ] Backup database
- [ ] ตรวจสอบ `.env` ของ production มี `INFERSTACK_API_KEY` และ `CRON_SECRET` ถูกต้อง

### Deploy Steps
1. [ ] `git pull` latest code
2. [ ] `php artisan migrate` (รัน 2 migration)
3. [ ] `php artisan cache:clear`
4. [ ] ตรวจสอบ `public/storage` เป็น symlink: `ls -la public/` (ต้องเห็น `storage -> ../storage/app/public`)
   - ถ้าไม่ถูก: ยิง `/cron/fix-storage-link/[CRON_SECRET]` จาก browser
5. [ ] **เปลี่ยน Web Cron URL** จาก `/cron/publish/...` → `/cron/schedule-run/...`

### After Deploy
- [ ] ยิง cron URL ตัวเดียว เพื่อรัน schedule:run ครบวงจร
- [ ] เช็ค response ว่า `"status":"success"` และ `"storage_link_ok":true`
- [ ] วันหวยถัดไป ตรวจสอบใน Line group ว่าได้ประกาศผลหรือไม่ (ประมาณ 16:00)
- [ ] ตรวจสอบรูปปก article วันหยุด: เข้า admin/articles และดูว่ารูปขึ้นหรือไม่

---

## 💬 Q&A

**Q: ทำไมไม่ใช้ crontab เหมือน local?**  
A: Production อยู่บน shared hosting ไม่มี SSH/crontab access ต้องรัน via web (/cron/*) เท่านั้น

**Q: ถ้า schedule:run ล่มตรงกลาง จะเป็นไงครับ?**  
A: ไม่เป็นไร command สมดุลตัวเอง (withoutOverlapping) ครั้งหน้าจะ retry ด้วย (ยกเว้น lottery alert ที่มี idempotent check)

**Q: ต้องยิง `/cron/schedule-run` เร็วกว่า 5 นาทีหรือไม่?**  
A: ไม่จำเป็น ทุกนาทีก็ได้ — schedule:run จะเองดูว่า command ไหนมาถึงวัน

**Q: หวย generate article ไม่ออกรูป เพราะ generate-holidays command ทำงาน?**  
A: ไม่ — article ของหวยสร้างจาก `FetchLatestLotteryCommand` (อัตโนมัติเมื่อหวยออก) ส่วน `GenerateHolidayArticles` เป็น command โยกผลั่ว ใช้มือสำหรับ seeded articles (ลอยกระทง แม่ พ่อ ฯลฯ)

