@php
  $heroBannerVersion = @filemtime(public_path('images/home_banner.jpg')) ?: time();
  $heroBannerUrl     = asset('images/home_banner.jpg') . '?v=' . $heroBannerVersion;
  $heroBannerWebp    = asset('images/home_banner.webp') . '?v=' . $heroBannerVersion;
  $heroBannerMobWebp = asset('images/home_banner_mobile.webp') . '?v=' . $heroBannerVersion;
  $heroBannerMobJpg  = asset('images/home_banner_mobile.jpg') . '?v=' . $heroBannerVersion;
  $heroBannerAlt     = $heroAlt ?? 'เบอร์มงคล Supernumber - เปลี่ยนเบอร์เปลี่ยนชีวิต';
@endphp

<div class="sn-hero__media" aria-hidden="true">
  <picture>
    <source
      type="image/webp"
      media="(max-width: 768px)"
      srcset="{{ $heroBannerMobWebp }}"
    />
    <source
      type="image/webp"
      srcset="{{ $heroBannerWebp }}"
    />
    <source
      type="image/jpeg"
      media="(max-width: 768px)"
      srcset="{{ $heroBannerMobJpg }}"
    />
    <img
      class="sn-hero__media-image"
      src="{{ $heroBannerUrl }}"
      alt="{{ $heroBannerAlt }}"
      width="1920"
      height="450"
      fetchpriority="high"
      decoding="async"
    />
  </picture>
</div>
<div class="sn-hero__overlay" aria-hidden="true"></div>
