# Global Hero & Overlap System

เอกสารคู่มือสำหรับระบบ Hero Banner และระยะเกยการ์ดด้านล่างแบบ Global เพื่อให้ทุกหน้าที่ใช้แบนเนอร์หลัก (`home_banner`) มีความสูง ตำแหน่งภาพพื้นหลัง ตำแหน่งหัวข้อ และระยะเกยทับของการ์ดด้านล่างเท่ากันทุกขนาดหน้าจอ

## ไฟล์ที่เกี่ยวข้อง

- **Global CSS:** `public/css/supernumber.css` (ส่วน `/* ===== GLOBAL HERO & OVERLAP SYSTEM ===== */`)
- **Reusable Media Partial:** `resources/views/partials/global-hero-media.blade.php`
- **หน้าที่ใช้งาน (ครบทุกเมนูหลัก 6 หน้า):**
  - `resources/views/index.blade.php` (หน้าหลัก `/`)
  - `resources/views/numbers.blade.php` (หน้าเบอร์ทั้งหมด `/numbers`)
  - `resources/views/estimate.blade.php` (หน้าเลือกเบอร์ให้เหมาะกับคุณ `/estimate`)
  - `resources/views/articles/index.blade.php` (หน้าบทความ `/articles`)
  - `resources/views/videos.blade.php` (หน้าวิดีโอ `/videos`)
  - `resources/views/contact.blade.php` (หน้าติดต่อเรา `/contact-us`)
- **Automated Test:** `tests/Feature/GlobalHeroLayoutTest.php`

## CSS Variables (ค่ากลาง)

ปรับแก้ค่าทั้งหมดได้จากจุดเดียวใน `public/css/supernumber.css`:

| Breakpoint | `--sn-hero-height` | `--sn-hero-padding-top` | `--sn-hero-padding-bottom` | `--sn-hero-object-position` | `--sn-hero-overlap` |
| --- | --- | --- | --- | --- | --- |
| `>= 1920px` | `450px` | `76px` | `96px` | `center center` | `-40px` |
| `1500px - 1919px` | `430px` | `72px` | `92px` | `center center` | `-40px` |
| `1101px - 1499px` (Default) | `410px` | `72px` | `88px` | `82% center` | `-40px` |
| `901px - 1100px` | `390px` | `64px` | `80px` | `72% center` | `-40px` |
| `681px - 900px` | `350px` | `52px` | `72px` | `68% center` | `-40px` (`<=768px: -24px`) |
| `<= 680px` | `280px` | `40px` | `58px` | `72% center` | `-24px` |

## วิธีใช้งานในหน้าใหม่

```blade
<section class="sn-hero" aria-labelledby="page-title">
  @include('partials.global-hero-media', ['heroAlt' => 'คำอธิบายภาพสำหรับหน้านี้'])
  <div class="container sn-hero__content">
    <div class="sn-hero__text">
      <h1 id="page-title">หัวข้อหลักของหน้า</h1>
      <p class="hero-kicker">หัวข้อย่อย</p>
      <p>คำอธิบายสั้นๆ</p>
    </div>
  </div>
</section>

<section class="your-page-section sn-hero-overlap">
  <div class="container">
    <div class="sn-hero-panel">
      {{-- กรอบการ์ดโปร่งแสงด้านล่าง จะเกยทับ Hero เท่ากันทุกหน้าอัตโนมัติ --}}
    </div>
  </div>
</section>
```

## ข้อควรระวัง

- ห้ามเขียน inline `<style>` มา override `margin-top` ของ section ที่ใช้ `.sn-hero-overlap` หรือ override `padding`/`min-height` ของ `.sn-hero`
- ใช้ลำดับ `<h1>` ก่อน `<p class="hero-kicker">` และ `<p>` คำอธิบาย เพื่อให้ตำแหน่ง `<h1>` ในแนวดิ่งตรงกันทุกหน้า
- ใส่ค่า `heroAlt` ทุกครั้งเมื่อ `@include('partials.global-hero-media')` เพื่อคงมาตรฐาน SEO (`alt` attribute)
