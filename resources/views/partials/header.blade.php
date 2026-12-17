<header class="topbar">
  <div class="container nav-wrap">
    <a class="brand" aria-label="Supernumber" href="{{ route('home') }}">
      <div class="brand-mark">
        <img
          src="{{ asset('images/supernumber-logo.png') }}?v={{ substr(md5_file(public_path('images/supernumber-logo.png')), 0, 8) }}"
          alt="Supernumber"
          class="brand-mark__img"
          width="257"
          height="480"
          decoding="async"
        />
      </div>
      <div class="brand-text">
        <div class="brand-title">SUPERNUMBER</div>
        <div class="brand-sub">แค่เปลี่ยนเบอร์ชีวิตคุณก็เปลี่ยน</div>
      </div>
    </a>
    <nav class="nav" aria-label="เมนูหลัก">
      <a class="nav-link {{ request()->routeIs('home') ? 'is-active' : '' }}" href="{{ route('home') }}">หน้าหลัก</a>
      <a class="nav-link {{ request()->routeIs('numbers.index') ? 'is-active' : '' }}" href="{{ route('numbers.index') }}">เบอร์ทั้งหมด</a>
      <a class="nav-link {{ request()->routeIs('estimate') ? 'is-active' : '' }}" href="{{ route('estimate') }}">ค้นหาเบอร์ให้เหมาะกับคุณ</a>
      <a class="nav-link {{ request()->routeIs('articles.*') ? 'is-active' : '' }}" href="/articles">บทความ</a>
      <a class="nav-link {{ request()->routeIs('videos') ? 'is-active' : '' }}" href="{{ route('videos') }}">วิดีโอ</a>
      <a class="nav-link {{ request()->routeIs('contact') ? 'is-active' : '' }}" href="{{ route('contact') }}">ติดต่อเรา</a>
    </nav>
    <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="mobile-menu">
      <span></span>
      <span></span>
      <span></span>
    </button>
  </div>
  <div id="mobile-menu" class="nav-mobile" aria-label="เมนูสำหรับมือถือ">
    <a href="{{ route('home') }}" class="nav-mobile__link">หน้าหลัก</a>
    <a href="{{ route('numbers.index') }}" class="nav-mobile__link">เบอร์ทั้งหมด</a>
    <a href="{{ route('estimate') }}" class="nav-mobile__link">ค้นหาเบอร์ให้เหมาะกับคุณ</a>
    <a href="/articles" class="nav-mobile__link">บทความ</a>
    <a href="{{ route('videos') }}" class="nav-mobile__link">วิดีโอ</a>
    <a href="{{ route('contact') }}" class="nav-mobile__link">ติดต่อเรา</a>
  </div>
</header>
