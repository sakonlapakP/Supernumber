<?php
/**
 * Compose a raw image into a Supernumber branded template:
 *  - scales the source to a target box
 *  - centers it
 *  - applies a radial feather so the edges fade softly into the template background
 *
 * Usage:
 *   php scripts/compose_article_image.php <source.png> <template.png> <output.png> [scale] [yShift] [inner] [outer]
 *
 *   scale  : fraction of template WIDTH the placed image should span (default 0.84)
 *   yShift : vertical offset in px from template center, + = down (default 0)
 *   inner  : rectangular edge ratio (0-1) where the image is still fully opaque (default 0.88)
 *   outer  : rectangular edge ratio (0-1) where the image becomes fully transparent (default 1.0)
 */

[$_, $srcPath, $tplPath, $outPath] = array_pad($argv, 4, null);
$scale  = isset($argv[4]) ? (float) $argv[4] : 0.84;
$yShift = isset($argv[5]) ? (int) $argv[5] : 0;
$inner  = isset($argv[6]) ? (float) $argv[6] : 0.88;
$outer  = isset($argv[7]) ? (float) $argv[7] : 1.0;

if (!$srcPath || !$tplPath || !$outPath) {
    fwrite(STDERR, "Missing args. See header for usage.\n");
    exit(1);
}

function loadPng(string $path) {
    // Files may carry a .png extension while actually being JPEG/WebP, so
    // detect the real format from the bytes rather than trusting the name.
    $img = @imagecreatefromstring((string) @file_get_contents($path));
    if (!$img) {
        fwrite(STDERR, "Cannot load image: $path\n");
        exit(1);
    }
    return $img;
}

$tpl = loadPng($tplPath);
$src = loadPng($srcPath);

$tw = imagesx($tpl);
$th = imagesy($tpl);
$sw = imagesx($src);
$sh = imagesy($src);

// Target safe box inside template borders:
// - Keeps ~8% left/right margin (~1 cm inside the gold border lines)
// - Keeps 16% top margin so the [S] logo + SUPERNUMBER text stay 100% clear
// - Keeps 14% bottom margin so the footer URL/Tel/Line text stays 100% clear
$maxW = (int) round($tw * $scale);
$topPadRatio = ($tw > $th) ? 0.20 : 0.16;
$topPad = (int) round($th * $topPadRatio);
$bottomPad = (int) round($th * 0.14);
$maxH = max(1, $th - $topPad - $bottomPad);

$dstW = $maxW;
$dstH = $maxH;

// Cover-fit center crop from source into ($dstW x $dstH) without distortion.
$srcRatio = $sw / $sh;
$dstRatio = $dstW / $dstH;
if ($srcRatio > $dstRatio) {
    // Source is wider than target box: crop left/right
    $cropH = $sh;
    $cropW = (int) round($sh * $dstRatio);
    $cropX = (int) round(($sw - $cropW) / 2);
    $cropY = 0;
} else {
    // Source is taller than target box: crop top/bottom
    $cropW = $sw;
    $cropH = (int) round($sw / $dstRatio);
    $cropX = 0;
    $cropY = (int) round(($sh - $cropH) / 2);
}

// Resize cropped source into a truecolor canvas with alpha.
$placed = imagecreatetruecolor($dstW, $dstH);
imagealphablending($placed, false);
imagesavealpha($placed, true);
imagecopyresampled($placed, $src, 0, 0, $cropX, $cropY, $dstW, $dstH, $cropW, $cropH);

// Apply rectangular edge feather: keep full rectangle shape and softly fade only the 4 outer edges.
$cx = ($dstW - 1) / 2.0;
$cy = ($dstH - 1) / 2.0;
for ($y = 0; $y < $dstH; $y++) {
    $ny = ($y - $cy) / ($dstH / 2.0);
    for ($x = 0; $x < $dstW; $x++) {
        $nx = ($x - $cx) / ($dstW / 2.0);
        $r = max(abs($nx), abs($ny));

        if ($r <= $inner) {
            $f = 1.0;
        } elseif ($r >= $outer) {
            $f = 0.0;
        } else {
            $t = ($r - $inner) / ($outer - $inner);
            $f = 1.0 - ($t * $t * (3 - 2 * $t)); // smoothstep
        }

        $rgba = imagecolorat($placed, $x, $y);
        $a = ($rgba >> 24) & 0x7F;            // 0 opaque .. 127 transparent
        $opacity = (1 - $a / 127.0) * $f;     // combined opacity 0..1
        $newA = (int) round((1 - $opacity) * 127);

        $color = ($newA << 24) | ($rgba & 0x00FFFFFF);
        imagesetpixel($placed, $x, $y, $color);
    }
}

// Composite centered horizontally and anchored inside the vertical safe box.
$dstX = (int) round(($tw - $dstW) / 2);
$dstY = $topPad + $yShift;

imagealphablending($tpl, true);
imagesavealpha($tpl, true);
imagecopy($tpl, $placed, $dstX, $dstY, 0, 0, $dstW, $dstH);

imagepng($tpl, $outPath);
echo "Wrote $outPath ({$tw}x{$th}), placed {$dstW}x{$dstH} at ({$dstX},{$dstY})\n";
