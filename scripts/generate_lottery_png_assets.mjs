#!/usr/bin/env node
/**
 * Generate pre-rendered PNG assets for Thai Government Lottery draws:
 *   1. {slug}_cover.png        (1200x630 landscape Minimal cover, NO prize numbers — for listing, admin plan preview, OG/Facebook)
 *   2. {slug}_result_blank.png (1200x1200 square result card with Thai draw date & blank white prize boxes — PHP GD stamps numbers at draw time)
 *
 * Usage:
 *   node scripts/generate_lottery_png_assets.mjs 2026-12-17 2026-12-30
 *   node scripts/generate_lottery_png_assets.mjs --dates=2026-12-17,2026-12-30
 */

import fs from 'node:fs';
import path from 'node:path';
import { chromium } from 'playwright';

const THAI_MONTHS = [
  '',
  'มกราคม',
  'กุมภาพันธ์',
  'มีนาคม',
  'เมษายน',
  'พฤษภาคม',
  'มิถุนายน',
  'กรกฎาคม',
  'สิงหาคม',
  'กันยายน',
  'ตุลาคม',
  'พฤศจิกายน',
  'ธันวาคม',
];

function parseDates(argv) {
  const dates = [];
  for (const arg of argv.slice(2)) {
    if (arg.startsWith('--dates=')) {
      for (const part of arg.slice(8).split(',')) {
        const trimmed = part.trim();
        if (trimmed) dates.push(trimmed);
      }
    } else if (/^\d{4}-\d{2}-\d{2}$/.test(arg)) {
      dates.push(arg);
    }
  }
  return [...new Set(dates)];
}

function parseIsoDate(dateStr) {
  const match = /^(\d{4})-(\d{2})-(\d{2})$/.exec(dateStr);
  if (!match) {
    throw new Error(`Invalid date format (expected YYYY-MM-DD): ${dateStr}`);
  }
  const year = Number(match[1]);
  const month = Number(match[2]);
  const day = Number(match[3]);
  const round = day <= 15 ? 'first' : day >= 28 ? 'third' : 'second';
  const slug = `thai-goverment-lottery-${String(year).padStart(4, '0')}${String(month).padStart(2, '0')}${round}`;
  const thaiDate = `${day} ${THAI_MONTHS[month]} ${year + 543}`;
  return { dateStr, year, month, day, round, slug, thaiDate };
}

function toDataUri(filePath) {
  const abs = path.resolve(filePath);
  const ext = path.extname(abs).toLowerCase();
  const mimeMap = {
    '.ttf': 'font/ttf',
    '.woff2': 'font/woff2',
    '.png': 'image/png',
    '.jpg': 'image/jpeg',
  };
  const mime = mimeMap[ext] || 'application/octet-stream';
  return `data:${mime};base64,${fs.readFileSync(abs).toString('base64')}`;
}

function escapeHtml(str) {
  return String(str)
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;');
}

function buildCoverHtml(thaiDate, fonts, logoUri) {
  const width = 1200;
  const height = 630;
  return `<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="utf-8" />
<style>
  @font-face { font-family: 'Kanit'; src: url('${fonts.k500}') format('truetype'); font-weight: 500; }
  @font-face { font-family: 'Kanit'; src: url('${fonts.k600}') format('truetype'); font-weight: 600; }
  @font-face { font-family: 'Kanit'; src: url('${fonts.k700}') format('truetype'); font-weight: 700; }
  * { box-sizing: border-box; margin: 0; padding: 0; }
  html, body { width: ${width}px; height: ${height}px; overflow: hidden; background: #100a06; font-family: 'Kanit', sans-serif; -webkit-font-smoothing: antialiased; }
  .canvas {
    position: fixed;
    inset: 0;
    width: ${width}px;
    height: ${height}px;
    background: radial-gradient(circle at 50% 15%, #5a4227 0%, #261a11 40%, #100a06 100%);
    overflow: hidden;
  }
  .accent-line { position: absolute; inset: 0; width: 100%; height: 100%; pointer-events: none; }
  .gold-frame { position: absolute; inset: 12px; border: 2px solid rgba(197,157,98,0.85); z-index: 4; }
  .gold-frame-inner { position: absolute; inset: 34px; border: 1.5px solid rgba(186,142,77,0.38); z-index: 4; }
  .brand-header { position: absolute; top: 54px; left: 96px; right: 96px; display: flex; align-items: center; justify-content: center; gap: 32px; z-index: 5; }
  .brand-line { flex: 1; height: 1.5px; background: linear-gradient(90deg, rgba(197,157,98,0.18), rgba(197,157,98,0.85)); }
  .brand-line.right { background: linear-gradient(90deg, rgba(197,157,98,0.85), rgba(197,157,98,0.18)); }
  .brand-logo-img { height: 72px; width: auto; display: block; filter: drop-shadow(0 4px 14px rgba(0,0,0,0.55)); }
  .hero-text { position: absolute; top: 222px; left: 48px; right: 48px; text-align: center; z-index: 5; }
  .headline-sub {
    font-size: 53px;
    font-weight: 700;
    line-height: 1.15;
    color: #ffffff;
    -webkit-text-stroke: 6px #120907;
    paint-order: stroke fill;
    text-shadow: 0 4px 14px rgba(0,0,0,0.65);
  }
  .headline-date {
    margin-top: 14px;
    font-size: 66px;
    font-weight: 700;
    line-height: 1.16;
    color: #f7d58f;
    white-space: nowrap;
    -webkit-text-stroke: 7px #120907;
    paint-order: stroke fill;
    text-shadow: 0 6px 18px rgba(0,0,0,0.75);
  }
  .footer-pill {
    position: absolute;
    left: 50%;
    bottom: 24px;
    transform: translateX(-50%);
    padding: 4px 40px 8px;
    background: #140b07;
    z-index: 5;
  }
  .footer-domain {
    font-size: 37px;
    font-weight: 700;
    line-height: 1.1;
    color: #ffffff;
    letter-spacing: 0.01em;
  }
</style>
</head>
<body>
  <div class="canvas">
    <svg class="accent-line" width="${width}" height="${height}" viewBox="0 0 ${width} ${height}" xmlns="http://www.w3.org/2000/svg">
      <defs>
        <linearGradient id="diagFadeCover" x1="965" y1="0" x2="910" y2="315" gradientUnits="userSpaceOnUse">
          <stop offset="0%" stop-color="#f5c76d" stop-opacity="0.32" />
          <stop offset="65%" stop-color="#f5c76d" stop-opacity="0.14" />
          <stop offset="100%" stop-color="#f5c76d" stop-opacity="0" />
        </linearGradient>
      </defs>
      <line x1="965" y1="0" x2="910" y2="315" stroke="url(#diagFadeCover)" stroke-width="2" />
    </svg>
    <div class="gold-frame"></div>
    <div class="gold-frame-inner"></div>
    <div class="brand-header">
      <div class="brand-line"></div>
      <img class="brand-logo-img" src="${logoUri}" alt="Supernumber" />
      <div class="brand-line right"></div>
    </div>
    <div class="hero-text">
      <div class="headline-sub">ผลสลากกินแบ่งรัฐบาล</div>
      <div class="headline-date">งวดประจำวันที่ ${escapeHtml(thaiDate)}</div>
    </div>
    <div class="footer-pill">
      <div class="footer-domain">supernumber.co.th</div>
    </div>
  </div>
</body>
</html>`;
}

/**
 * 1200x1200 square blank result card.
 * Box coordinates intentionally match LineLotteryImageService::renderFromBlankTemplate():
 *   - First prize panel: x=75..1125, y=370..630 (number stamped at cx=600, baselineY=585, Kanit-700 120px)
 *   - Front 3 panels:    x=75..411,  y=760..890 and y=910..1040 (numbers stamped at cx=243, baselineY=854 & 1004, 72px)
 *   - Back 3 panels:     x=432..768, y=760..890 and y=910..1040 (numbers stamped at cx=600, baselineY=854 & 1004, 72px)
 *   - Last 2 panel:      x=789..1125, y=760..1040 (number stamped at cx=957, baselineY=950, 122px)
 */
function buildResultBlankHtml(thaiDate, fonts, logoUri) {
  return `<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="utf-8" />
<style>
  @font-face { font-family: 'Kanit'; src: url('${fonts.k500}') format('truetype'); font-weight: 500; }
  @font-face { font-family: 'Kanit'; src: url('${fonts.k600}') format('truetype'); font-weight: 600; }
  @font-face { font-family: 'Kanit'; src: url('${fonts.k700}') format('truetype'); font-weight: 700; }
  * { box-sizing: border-box; margin: 0; padding: 0; }
  html, body { width: 1200px; height: 1200px; overflow: hidden; background: #100a06; font-family: 'Kanit', sans-serif; -webkit-font-smoothing: antialiased; }
  .canvas {
    position: fixed;
    inset: 0;
    width: 1200px;
    height: 1200px;
    background: radial-gradient(circle at 50% 15%, #5a4227 0%, #261a11 40%, #100a06 100%);
    overflow: hidden;
  }
  .accent-line {
    position: absolute;
    inset: 0;
    width: 1200px;
    height: 1200px;
    pointer-events: none;
  }
  .gold-frame { position: absolute; inset: 22px; border: 1.5px solid rgba(226,189,117,0.72); z-index: 4; }
  .gold-frame-inner { position: absolute; inset: 32px; border: 1px solid rgba(226,189,117,0.32); z-index: 4; }
  .brand-header {
    position: absolute;
    top: 56px;
    left: 76px;
    right: 76px;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 26px;
    z-index: 5;
  }
  .brand-line { flex: 1; height: 1px; background: linear-gradient(90deg, rgba(226,189,117,0.12), rgba(226,189,117,0.75)); }
  .brand-line.right { background: linear-gradient(90deg, rgba(226,189,117,0.75), rgba(226,189,117,0.12)); }
  .brand-logo-img {
    height: 56px;
    width: auto;
    display: block;
    filter: drop-shadow(0 4px 14px rgba(0,0,0,0.55));
  }
  .title-block {
    position: absolute;
    top: 160px;
    left: 60px;
    right: 60px;
    text-align: center;
    z-index: 5;
  }
  .main-title {
    font-size: 60px;
    font-weight: 700;
    line-height: 1.16;
    color: #ffffff;
    text-shadow: 0 4px 16px rgba(0,0,0,0.55);
  }
  .draw-date {
    margin-top: 6px;
    font-size: 35px;
    font-weight: 600;
    color: #f7d58f;
    text-shadow: 0 2px 10px rgba(0,0,0,0.55);
  }
  .first-prize-box {
    position: absolute;
    left: 75px;
    top: 370px;
    width: 1050px;
    height: 260px;
    border-radius: 14px;
    background: #fffaf0;
    box-shadow: 0 10px 28px rgba(0,0,0,0.42);
    text-align: center;
    padding-top: 22px;
    z-index: 5;
  }
  .first-prize-label {
    font-size: 48px;
    font-weight: 700;
    line-height: 1.15;
    color: #2a1a10;
  }
  .sub-label {
    position: absolute;
    top: 694px;
    width: 336px;
    text-align: center;
    font-size: 36px;
    font-weight: 700;
    color: #fffaf0;
    text-shadow: 0 2px 10px rgba(0,0,0,0.45);
    z-index: 5;
  }
  .sub-label.col1 { left: 75px; }
  .sub-label.col2 { left: 432px; }
  .sub-label.col3 { left: 789px; }
  .sub-box {
    position: absolute;
    width: 336px;
    border-radius: 12px;
    background: #fffaf0;
    box-shadow: 0 8px 22px rgba(0,0,0,0.38);
    z-index: 5;
  }
  .sub-box.small { height: 130px; }
  .sub-box.tall { height: 280px; }
  .footer {
    position: absolute;
    bottom: 42px;
    left: 60px;
    right: 60px;
    text-align: center;
    z-index: 5;
  }
  .footer-domain {
    font-size: 24px;
    font-weight: 700;
    letter-spacing: 0.16em;
    color: #f3d58d;
  }
  .footer-contact {
    margin-top: 6px;
    font-size: 19px;
    font-weight: 500;
    color: rgba(255,246,228,0.92);
  }
</style>
</head>
<body>
  <div class="canvas">
    <svg class="accent-line" width="1200" height="1200" viewBox="0 0 1200 1200" xmlns="http://www.w3.org/2000/svg">
      <defs>
        <linearGradient id="diagFade" x1="965" y1="0" x2="850" y2="380" gradientUnits="userSpaceOnUse">
          <stop offset="0%" stop-color="#f5c76d" stop-opacity="0.32" />
          <stop offset="100%" stop-color="#f5c76d" stop-opacity="0" />
        </linearGradient>
      </defs>
      <line x1="965" y1="0" x2="850" y2="380" stroke="url(#diagFade)" stroke-width="2" />
    </svg>
    <div class="gold-frame"></div>
    <div class="gold-frame-inner"></div>

    <div class="brand-header">
      <div class="brand-line"></div>
      <img class="brand-logo-img" src="${logoUri}" alt="Supernumber" />
      <div class="brand-line right"></div>
    </div>

    <div class="title-block">
      <div class="main-title">ผลสลากกินแบ่งรัฐบาล</div>
      <div class="draw-date">งวดประจำวันที่ ${escapeHtml(thaiDate)}</div>
    </div>

    <div class="first-prize-box">
      <div class="first-prize-label">รางวัลที่ 1</div>
    </div>

    <div class="sub-label col1">เลขหน้า 3 ตัว</div>
    <div class="sub-label col2">เลขท้าย 3 ตัว</div>
    <div class="sub-label col3">เลขท้าย 2 ตัว</div>

    <div class="sub-box small" style="left: 75px; top: 760px;"></div>
    <div class="sub-box small" style="left: 75px; top: 910px;"></div>

    <div class="sub-box small" style="left: 432px; top: 760px;"></div>
    <div class="sub-box small" style="left: 432px; top: 910px;"></div>

    <div class="sub-box tall" style="left: 789px; top: 760px;"></div>

    <div class="footer">
      <div class="footer-domain">SUPERNUMBER.CO.TH</div>
      <div class="footer-contact">Web : www.supernumber.co.th  |  Tel : 0963232656, 0963232665  |  Line : @supernumber</div>
    </div>
  </div>
</body>
</html>`;
}

const dates = parseDates(process.argv);
if (dates.length === 0) {
  console.error('Usage: node scripts/generate_lottery_png_assets.mjs YYYY-MM-DD [YYYY-MM-DD ...]');
  process.exit(1);
}

const rootDir = process.cwd();
const fonts = {
  k500: toDataUri(path.join(rootDir, 'public/fonts/Kanit-500.ttf')),
  k600: toDataUri(path.join(rootDir, 'public/fonts/Kanit-600.ttf')),
  k700: toDataUri(path.join(rootDir, 'public/fonts/Kanit-700.ttf')),
};
const logoUri = toDataUri(path.join(rootDir, 'public/images/assets/shared/supernumber-crown-logo.png'));

const chromeCandidates = [
  process.env.CHROME_PATH,
  '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome',
  '/usr/bin/google-chrome',
  '/usr/bin/chromium',
].filter(Boolean);
const executablePath = chromeCandidates.find((p) => fs.existsSync(p));

const browser = await chromium.launch({
  headless: true,
  args: ['--window-size=1600,1400', '--disable-gpu', '--hide-scrollbars'],
  ...(executablePath ? { executablePath } : {}),
});

try {
  const coverPage = await browser.newPage({ viewport: { width: 1200, height: 630 }, deviceScaleFactor: 1 });
  const resultPage = await browser.newPage({ viewport: { width: 1200, height: 1200 }, deviceScaleFactor: 1 });

  for (const dateStr of dates) {
    const info = parseIsoDate(dateStr);
    const outDir = path.join(rootDir, 'storage/app/public/articles', String(info.year), info.slug);
    fs.mkdirSync(outDir, { recursive: true });

    const coverPath = path.join(outDir, `${info.slug}_cover.png`);
    const blankPath = path.join(outDir, `${info.slug}_result_blank.png`);

    await coverPage.setContent(buildCoverHtml(info.thaiDate, fonts, logoUri), { waitUntil: 'load' });
    await coverPage.evaluate(() => document.fonts.ready);
    await coverPage.locator('.canvas').screenshot({ path: coverPath, type: 'png' });

    await resultPage.setContent(buildResultBlankHtml(info.thaiDate, fonts, logoUri), { waitUntil: 'load' });
    await resultPage.evaluate(() => document.fonts.ready);
    await resultPage.locator('.canvas').screenshot({ path: blankPath, type: 'png' });

    console.log(`Generated ${info.slug} (${info.thaiDate})`);
  }

  await coverPage.close();
  await resultPage.close();
} finally {
  await browser.close();
}
