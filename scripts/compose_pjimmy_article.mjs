#!/usr/bin/env node
/**
 * Compose a Supernumber branded article/promotional cover image featuring P'Jimmy PNG
 * inside the official landscape (1582x994) or square (1254x1254) template,
 * rendered via Playwright/Chromium for 100% crisp Thai Kanit typography & HarfBuzz shaping.
 *
 * Usage:
 *   node scripts/compose_pjimmy_article.mjs \
 *     --mode=square \
 *     --bg=public/images/assets/shared/bg-newyear-city-square.jpg \
 *     --output=public/images/assets/2027/newyear-pjimmy/preview-pjimmy-square.png \
 *     --headline="สวัสดีปีใหม่ 2570" \
 *     --subtitle="พี่จิมมี่ขอให้ทุกท่านรุ่งเรืองตลอดทั้งปี" \
 *     --bubble="อย่าลืมเสริมความปัง|เป็นสิริมงคลตลอดปี ด้วยเบอร์มงคล|จาก supernumber" \
 *     --signature="พี่จิมมี่"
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
const templatePath =
  args.template ||
  (mode === 'landscape'
    ? path.join(rootDir, 'public/images/landscape article template.PNG')
    : path.join(rootDir, 'public/images/squae article template.PNG'));

const bgPath =
  args.bg ||
  (mode === 'landscape'
    ? path.join(rootDir, 'public/images/assets/shared/bg-newyear-city-landscape.jpg')
    : path.join(rootDir, 'public/images/assets/shared/bg-newyear-city-square.jpg'));

const subjectPath =
  args.subject || path.join(rootDir, 'public/images/assets/shared/pjimmy-pointing.png');

const outputPath =
  args.output ||
  path.join(
    rootDir,
    mode === 'landscape'
      ? 'storage/app/public/articles/2027/new-year-blessings-2570/new-year-blessings-2570_cover.png'
      : 'storage/app/public/articles/2027/new-year-blessings-2570/new-year-blessings-2570.png'
  );

const headline = args.headline ?? 'สวัสดีปีใหม่ 2570';
const subtitle = args.subtitle ?? 'พี่จิมมี่ขอให้ทุกท่านรุ่งเรืองตลอดทั้งปี';
const bubbleLines = (
  args.bubble ??
  'อย่าลืมเสริมความปัง|เป็นสิริมงคลตลอดปี ด้วยเบอร์มงคล|จาก supernumber'
)
  .split('|')
  .map((s) => s.trim())
  .filter(Boolean);
const signatureText = args.signature ?? 'พี่จิมมี่';
const signatureImgPath = args['signature-img'] || null;

// Dimensions & exact template inner safe box coordinates
const config =
  mode === 'landscape'
    ? {
        width: 1582,
        height: 994,
        // Inner gold border x=[40..1540], logo ends y=191, bottom line y=893
        box: { left: 45, top: 190, width: 1492, height: 702 },
      }
    : {
        width: 1254,
        height: 1254,
        // Inner gold border x=[55..1199], logo ends y=160, bottom line y=1113
        box: { left: 59, top: 162, width: 1136, height: 950 },
      };

const templateUri = toDataUri(templatePath);
const bgUri = toDataUri(bgPath);
const subjectUri = toDataUri(subjectPath);
const signatureImgUri = signatureImgPath ? toDataUri(signatureImgPath) : null;

const fontKanit500 = toDataUri(path.join(rootDir, 'public/fonts/Kanit-500.ttf'));
const fontKanit600 = toDataUri(path.join(rootDir, 'public/fonts/Kanit-600.ttf'));
const fontKanit700 = toDataUri(path.join(rootDir, 'public/fonts/Kanit-700.ttf'));
const fontCinzel700 = toDataUri(path.join(rootDir, 'public/fonts/Cinzel-700.ttf'));

const bubbleHtmlLines = bubbleLines
  .map((line, idx) => {
    const cls = idx === bubbleLines.length - 1 ? 'bubble-line bubble-line-brand' : 'bubble-line';
    return `<div class="${cls}">${escapeHtml(line)}</div>`;
  })
  .join('\n');

const signatureHtml = signatureImgUri
  ? `<img class="sig-img" src="${signatureImgUri}" alt="signature" />`
  : `<div class="sig-text">
       <span class="sig-line"></span>
       <span class="sig-name">${escapeHtml(signatureText)}</span>
       <span class="sig-line"></span>
     </div>`;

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
    width: ${config.width}px;
    height: ${config.height}px;
    overflow: hidden;
    background: #1a1109;
    font-family: 'Kanit', sans-serif;
    -webkit-font-smoothing: antialiased;
  }

  .canvas {
    position: relative;
    width: ${config.width}px;
    height: ${config.height}px;
    overflow: hidden;
  }

  .template-bg {
    position: absolute;
    inset: 0;
    width: 100%;
    height: 100%;
    display: block;
    z-index: 1;
  }

  /* Clipped artboard inside the template's gold border & safe zones */
  .stage {
    position: absolute;
    left: ${config.box.left}px;
    top: ${config.box.top}px;
    width: ${config.box.width}px;
    height: ${config.box.height}px;
    overflow: hidden;
    z-index: 2;
  }

  .scene-bg-wrap {
    position: absolute;
    inset: 0;
    overflow: hidden;
    -webkit-mask-image:
      linear-gradient(180deg, transparent 0%, rgba(0, 0, 0, 0.55) 9%, #000000 22%, #000000 96%, rgba(0, 0, 0, 0.7) 100%),
      linear-gradient(90deg, transparent 0%, #000000 3.5%, #000000 96.5%, transparent 100%);
    -webkit-mask-composite: source-in;
    mask-image:
      linear-gradient(180deg, transparent 0%, rgba(0, 0, 0, 0.55) 9%, #000000 22%, #000000 96%, rgba(0, 0, 0, 0.7) 100%),
      linear-gradient(90deg, transparent 0%, #000000 3.5%, #000000 96.5%, transparent 100%);
    mask-composite: intersect;
  }

  .scene-bg {
    position: absolute;
    inset: 0;
    width: 100%;
    height: 100%;
    object-fit: cover;
    object-position: ${mode === 'landscape' ? 'center 58%' : 'center 62%'};
    filter: brightness(0.95) contrast(1.06) saturate(1.08);
  }

  /* Subtle atmospheric vignette for headline legibility */
  .scene-feather {
    position: absolute;
    inset: 0;
    background:
      linear-gradient(180deg, rgba(24, 15, 8, 0.52) 0%, rgba(24, 15, 8, 0.14) 30%, rgba(24, 15, 8, 0.04) 75%, rgba(20, 12, 6, 0.36) 100%);
    pointer-events: none;
  }

  /* Subtle golden bottom hairline accent just above template divider */
  .stage-bottom-glow {
    position: absolute;
    left: 0;
    right: 0;
    bottom: 0;
    height: 36px;
    background: linear-gradient(180deg, rgba(24, 15, 8, 0) 0%, rgba(24, 15, 8, 0.52) 100%);
    z-index: 8;
    pointer-events: none;
  }

  /* P'Jimmy cutout */
  .subject {
    position: absolute;
    z-index: 6;
    display: block;
    pointer-events: none;
    filter: drop-shadow(-12px 14px 26px rgba(0, 0, 0, 0.58)) drop-shadow(0 0 18px rgba(242, 197, 114, 0.18));
    ${
      mode === 'landscape'
        ? `
          height: 685px;
          width: auto;
          right: 10px;
          bottom: -92px;
        `
        : `
          height: 705px;
          width: auto;
          right: -34px;
          bottom: -96px;
        `
    }
  }

  /* Headline block */
  .headline-block {
    position: absolute;
    z-index: 7;
    ${
      mode === 'landscape'
        ? `
          left: 84px;
          top: 22px;
          width: 820px;
          text-align: center;
        `
        : `
          left: 36px;
          right: 36px;
          top: 20px;
          text-align: center;
        `
    }
  }

  .headline {
    font-family: 'Kanit', sans-serif;
    font-weight: 700;
    font-size: ${mode === 'landscape' ? '76px' : '82px'};
    line-height: 1.08;
    letter-spacing: 0.5px;
    color: #ffffff;
    text-shadow:
      0 4px 18px rgba(0, 0, 0, 0.78),
      0 2px 4px rgba(0, 0, 0, 0.85),
      0 0 28px rgba(235, 188, 95, 0.28);
  }

  .subtitle {
    margin-top: ${mode === 'landscape' ? '6px' : '8px'};
    font-family: 'Kanit', sans-serif;
    font-weight: 600;
    font-size: ${mode === 'landscape' ? '36px' : '38px'};
    line-height: 1.24;
    color: #f9e8c3;
    text-shadow:
      0 3px 14px rgba(0, 0, 0, 0.85),
      0 1px 3px rgba(0, 0, 0, 0.9);
  }

  /* Tilted oval speech bubble with SVG tail */
  .bubble-wrap {
    position: absolute;
    z-index: 5;
    ${
      mode === 'landscape'
        ? `
          left: 158px;
          top: 218px;
          width: 670px;
          height: 362px;
        `
        : `
          left: 74px;
          top: 268px;
          width: 616px;
          height: 372px;
        `
    }
    filter: drop-shadow(0 16px 32px rgba(0, 0, 0, 0.48));
  }

  .bubble-svg {
    position: absolute;
    inset: 0;
    width: 100%;
    height: 100%;
    overflow: visible;
  }

  .bubble-content {
    position: absolute;
    inset: 0;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    text-align: center;
    transform: rotate(-7.5deg);
    padding: ${mode === 'landscape' ? '26px 56px 30px 44px' : '26px 48px 30px 40px'};
  }

  .bubble-line {
    font-family: 'Kanit', sans-serif;
    font-weight: 600;
    font-size: ${mode === 'landscape' ? '33px' : '31px'};
    line-height: 1.32;
    color: #8b5b16;
    letter-spacing: 0.1px;
  }

  .bubble-line-brand {
    font-weight: 700;
    color: #6b430b;
    margin-top: 2px;
  }

  .sig-img {
    margin-top: 10px;
    max-height: ${mode === 'landscape' ? '82px' : '78px'};
    max-width: 240px;
    object-fit: contain;
  }

  .sig-text {
    margin-top: 12px;
    display: inline-flex;
    align-items: center;
    gap: 12px;
  }

  .sig-line {
    display: inline-block;
    width: 34px;
    height: 2px;
    background: linear-gradient(90deg, rgba(166, 114, 34, 0.2), rgba(166, 114, 34, 0.9), rgba(166, 114, 34, 0.2));
  }

  .sig-name {
    font-family: 'Kanit', sans-serif;
    font-weight: 700;
    font-style: italic;
    font-size: ${mode === 'landscape' ? '40px' : '38px'};
    line-height: 1.1;
    background: linear-gradient(135deg, #b87e22 0%, #7d4e0d 55%, #c79033 100%);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    letter-spacing: 0.5px;
    padding: 0 4px;
  }
</style>
</head>
<body>
  <div class="canvas">
    <img class="template-bg" src="${templateUri}" alt="template" />

    <div class="stage">
      <div class="scene-bg-wrap">
        <img class="scene-bg" src="${bgUri}" alt="background" />
        <div class="scene-feather"></div>
      </div>

      <div class="headline-block">
        <div class="headline">${escapeHtml(headline)}</div>
        ${subtitle ? `<div class="subtitle">${escapeHtml(subtitle)}</div>` : ''}
      </div>

      <div class="bubble-wrap">
        <svg class="bubble-svg" viewBox="0 0 640 380" xmlns="http://www.w3.org/2000/svg">
          <defs>
            <linearGradient id="bubbleGrad" x1="0%" y1="0%" x2="100%" y2="100%">
              <stop offset="0%" stop-color="#ffffff" />
              <stop offset="70%" stop-color="#fffdf8" />
              <stop offset="100%" stop-color="#f7efe0" />
            </linearGradient>
            <linearGradient id="bubbleStroke" x1="0%" y1="0%" x2="100%" y2="100%">
              <stop offset="0%" stop-color="#e5c17b" stop-opacity="0.9" />
              <stop offset="100%" stop-color="#b58332" stop-opacity="0.85" />
            </linearGradient>
          </defs>
          <!-- Tilted oval speech bubble with smooth curved tail pointing toward P'Jimmy -->
          <g transform="rotate(-7.5 315 186)">
            <ellipse cx="305" cy="186" rx="284" ry="158" fill="url(#bubbleGrad)" stroke="url(#bubbleStroke)" stroke-width="4" />
            <!-- Tail pointing bottom-right toward P'Jimmy -->
            <path d="M 526 244 Q 568 278 590 296 Q 548 294 494 278 Z" fill="url(#bubbleGrad)" />
            <path d="M 530 247 Q 569 278 590 296 Q 548 294 498 279" fill="none" stroke="url(#bubbleStroke)" stroke-width="4" stroke-linejoin="round" stroke-linecap="round" />
            <!-- Mask inner seam of tail -->
            <ellipse cx="305" cy="186" rx="282" ry="156" fill="url(#bubbleGrad)" />
          </g>
        </svg>
        <div class="bubble-content">
          ${bubbleHtmlLines}
          ${signatureHtml}
        </div>
      </div>

      <img class="subject" src="${subjectUri}" alt="P'Jimmy" />
      <div class="stage-bottom-glow"></div>
    </div>
  </div>
</body>
</html>`;

async function main() {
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
    ...(executablePath ? { executablePath } : {}),
  });
  try {
    const page = await browser.newPage({
      viewport: { width: config.width, height: config.height },
      deviceScaleFactor: 1,
    });
    await page.setContent(html, { waitUntil: 'load' });
    await page.evaluate(async () => {
      await document.fonts.ready;
    });
    await page.screenshot({
      path: path.resolve(outputPath),
      type: 'png',
      clip: { x: 0, y: 0, width: config.width, height: config.height },
    });
    console.log(`Wrote ${outputPath} (${config.width}x${config.height})`);
  } finally {
    await browser.close();
  }
}

main().catch((err) => {
  console.error(err);
  process.exit(1);
});
