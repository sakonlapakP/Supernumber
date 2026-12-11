#!/usr/bin/env node
/**
 * Compose a Supernumber Minimal (กรอบบาง) article cover image (full-bleed + thin gold inner border
 * + [S] SUPERNUMBER top logo + Kanit Thai headline/subtitle/pill + transparent footer)
 * rendered via Playwright/Chromium for crisp Thai Kanit typography.
 *
 * Usage:
 *   node scripts/compose_minimal_article.mjs \
 *     --mode=square \
 *     --bg=path/to/raw.png \
 *     --output=path/to/output.png \
 *     --headline="ทิ้งคนเก่าไว้กับปีเก่า" \
 *     --subtitle="เปลี่ยนเบอร์ใหม่ต้อนรับคนใหม่ ด้วยกลุ่มเลขเสน่ห์" \
 *     --badge="กลุ่มเลขเสน่ห์ : 23 32 • 24 42 • 36 63 • 46 64"
 */

import fs from 'node:fs';
import path from 'node:path';
import { chromium } from 'playwright';

function parseArgs(argv) {
  const args = {};
  for (const item of argv.slice(2)) {
    if (!item.startsWith('--')) continue;
    const eq = item.indexOf('=');
    if (eq === -1) {
      args[item.slice(2)] = true;
    } else {
      args[item.slice(2, eq)] = item.slice(eq + 1);
    }
  }
  return args;
}

function toDataUri(filePath) {
  const abs = path.resolve(filePath);
  const ext = path.extname(abs).toLowerCase();
  const mimeMap = {
    '.png': 'image/png',
    '.jpg': 'image/jpeg',
    '.jpeg': 'image/jpeg',
    '.webp': 'image/webp',
    '.ttf': 'font/ttf',
    '.woff2': 'font/woff2',
    '.svg': 'image/svg+xml',
  };
  const mime = mimeMap[ext] || 'application/octet-stream';
  const buf = fs.readFileSync(abs);
  return `data:${mime};base64,${buf.toString('base64')}`;
}

function escapeHtml(str) {
  return String(str)
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;');
}

const args = parseArgs(process.argv);
const mode = (args.mode || 'square').toLowerCase();
if (!['square', 'landscape'].includes(mode)) {
  console.error('Error: --mode must be "square" or "landscape"');
  process.exit(1);
}

const rootDir = process.cwd();
const bgPath = args.bg;
const outputPath = args.output;
if (!bgPath || !outputPath) {
  console.error('Error: --bg and --output are required');
  process.exit(1);
}

const headline = args.headline ?? '';
const subtitle = args.subtitle ?? '';
const badge = args.badge ?? '';

const width = mode === 'landscape' ? 1582 : 1254;
const height = mode === 'landscape' ? 994 : 1254;

const bgUri = toDataUri(bgPath);
const fontKanit500 = toDataUri(path.join(rootDir, 'public/fonts/Kanit-500.ttf'));
const fontKanit600 = toDataUri(path.join(rootDir, 'public/fonts/Kanit-600.ttf'));
const fontKanit700 = toDataUri(path.join(rootDir, 'public/fonts/Kanit-700.ttf'));
const fontCinzel700 = toDataUri(path.join(rootDir, 'public/fonts/Cinzel-700.ttf'));

const isLandscape = mode === 'landscape';

const html = `<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="utf-8" />
<style>
  @font-face {
    font-family: 'Kanit';
    src: url('${fontKanit500}') format('truetype');
    font-weight: 500;
    font-style: normal;
  }
  @font-face {
    font-family: 'Kanit';
    src: url('${fontKanit600}') format('truetype');
    font-weight: 600;
    font-style: normal;
  }
  @font-face {
    font-family: 'Kanit';
    src: url('${fontKanit700}') format('truetype');
    font-weight: 700;
    font-style: normal;
  }
  @font-face {
    font-family: 'Cinzel';
    src: url('${fontCinzel700}') format('truetype');
    font-weight: 700;
    font-style: normal;
  }

  * {
    box-sizing: border-box;
    margin: 0;
    padding: 0;
  }

  html, body {
    width: ${width}px;
    height: ${height}px;
    overflow: hidden;
    background: #120d16;
    font-family: 'Kanit', sans-serif;
    -webkit-font-smoothing: antialiased;
  }

  .canvas {
    position: fixed;
    top: 0;
    left: 0;
    width: ${width}px;
    height: ${height}px;
    overflow: hidden;
  }

  .bg-img {
    position: absolute;
    inset: 0;
    width: 100%;
    height: 100%;
    object-fit: cover;
    object-position: center center;
    display: block;
  }

  /* Soft top & bottom gradients for crisp legibility */
  .overlay {
    position: absolute;
    inset: 0;
    background:
      linear-gradient(180deg,
        rgba(12, 8, 18, 0.72) 0%,
        rgba(12, 8, 18, 0.42) 34%,
        rgba(12, 8, 18, 0.08) 58%,
        rgba(12, 8, 18, 0.18) 80%,
        rgba(10, 6, 14, 0.82) 100%
      );
    pointer-events: none;
  }

  /* Thin gold inner frame (Minimal / กรอบบาง) */
  .gold-frame {
    position: absolute;
    inset: ${isLandscape ? '24px' : '26px'};
    border: 1.5px solid rgba(226, 189, 117, 0.62);
    pointer-events: none;
    z-index: 4;
  }

  /* Top brand header */
  .brand-header {
    position: absolute;
    top: ${isLandscape ? '44px' : '48px'};
    left: ${isLandscape ? '64px' : '64px'};
    right: ${isLandscape ? '64px' : '64px'};
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 24px;
    z-index: 5;
  }

  .brand-line {
    flex: 1;
    height: 1px;
    background: linear-gradient(90deg, rgba(226, 189, 117, 0.05), rgba(226, 189, 117, 0.65));
  }

  .brand-line.right {
    background: linear-gradient(90deg, rgba(226, 189, 117, 0.65), rgba(226, 189, 117, 0.05));
  }

  .brand-logo {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 6px;
  }

  .brand-mark {
    width: ${isLandscape ? '42px' : '46px'};
    height: ${isLandscape ? '42px' : '46px'};
    border: 2px solid #e5c074;
    background: rgba(20, 14, 24, 0.72);
    display: flex;
    align-items: center;
    justify-content: center;
    font-family: 'Cinzel', serif;
    font-size: ${isLandscape ? '24px' : '26px'};
    font-weight: 700;
    color: #f3d58d;
    letter-spacing: 0.04em;
  }

  .brand-name {
    font-family: 'Cinzel', serif;
    font-size: ${isLandscape ? '15px' : '16px'};
    font-weight: 700;
    letter-spacing: 0.22em;
    color: #f3d58d;
    text-shadow: 0 2px 10px rgba(0, 0, 0, 0.65);
  }

  /* Center-top typography block */
  .hero-text {
    position: absolute;
    top: ${isLandscape ? '156px' : '188px'};
    left: ${isLandscape ? '80px' : '64px'};
    right: ${isLandscape ? '80px' : '64px'};
    text-align: center;
    z-index: 5;
  }

  .headline {
    font-size: ${isLandscape ? '76px' : '74px'};
    font-weight: 700;
    line-height: 1.15;
    background: linear-gradient(180deg, #fff6dc 0%, #f3cf80 55%, #d69c3e 100%);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    filter: drop-shadow(0 6px 18px rgba(0, 0, 0, 0.75));
    letter-spacing: 0.01em;
  }

  .subtitle {
    margin-top: ${isLandscape ? '10px' : '14px'};
    font-size: ${isLandscape ? '38px' : '38px'};
    font-weight: 600;
    line-height: 1.3;
    color: #fff7ea;
    text-shadow: 0 4px 16px rgba(0, 0, 0, 0.8);
  }

  .divider {
    width: 140px;
    height: 2px;
    margin: ${isLandscape ? '18px auto 18px' : '22px auto 22px'};
    background: linear-gradient(90deg, transparent, #e8c273, transparent);
  }

  .badge {
    display: inline-block;
    padding: ${isLandscape ? '12px 34px' : '13px 34px'};
    border-radius: 999px;
    background: rgba(24, 15, 32, 0.78);
    border: 1.5px solid rgba(235, 198, 120, 0.85);
    color: #fce2a6;
    font-size: ${isLandscape ? '30px' : '30px'};
    font-weight: 600;
    letter-spacing: 0.02em;
    box-shadow: 0 8px 24px rgba(0, 0, 0, 0.5);
  }

  /* Transparent bottom footer */
  .footer {
    position: absolute;
    bottom: ${isLandscape ? '42px' : '46px'};
    left: 60px;
    right: 60px;
    text-align: center;
    z-index: 5;
  }

  .footer-domain {
    font-family: 'Cinzel', serif;
    font-size: ${isLandscape ? '22px' : '23px'};
    font-weight: 700;
    letter-spacing: 0.18em;
    color: #f3d58d;
    text-shadow: 0 2px 10px rgba(0, 0, 0, 0.85);
  }

  .footer-contact {
    margin-top: 6px;
    font-size: ${isLandscape ? '19px' : '19px'};
    font-weight: 500;
    color: rgba(255, 248, 236, 0.94);
    text-shadow: 0 2px 10px rgba(0, 0, 0, 0.85);
    letter-spacing: 0.02em;
  }
</style>
</head>
<body>
  <div class="canvas">
    <img class="bg-img" src="${bgUri}" alt="background" />
    <div class="overlay"></div>
    <div class="gold-frame"></div>

    <div class="brand-header">
      <div class="brand-line"></div>
      <div class="brand-logo">
        <div class="brand-mark">S</div>
        <div class="brand-name">SUPERNUMBER</div>
      </div>
      <div class="brand-line right"></div>
    </div>

    <div class="hero-text">
      ${headline ? `<div class="headline">${escapeHtml(headline)}</div>` : ''}
      ${subtitle ? `<div class="subtitle">${escapeHtml(subtitle)}</div>` : ''}
      ${badge ? `<div class="divider"></div><div class="badge">${escapeHtml(badge)}</div>` : ''}
    </div>

    <div class="footer">
      <div class="footer-domain">SUPERNUMBER.CO.TH</div>
      <div class="footer-contact">Web : www.supernumber.co.th  |  Tel : 0963232656, 0963232665  |  Line : @supernumber</div>
    </div>
  </div>
</body>
</html>`;

fs.mkdirSync(path.dirname(path.resolve(outputPath)), { recursive: true });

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
  const page = await browser.newPage({ viewport: { width, height }, deviceScaleFactor: 1 });
  await page.setContent(html, { waitUntil: 'load' });
  await page.evaluate(() => document.fonts.ready);
  await page.locator('.canvas').screenshot({
    path: path.resolve(outputPath),
    type: 'png',
  });
  console.log(`Wrote ${outputPath} (${width}x${height})`);
} finally {
  await browser.close();
}
