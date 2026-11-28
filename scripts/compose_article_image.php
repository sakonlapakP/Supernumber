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
 *   scale  : fraction of template WIDTH the placed image should span (default 0.66)
 *   yShift : vertical offset in px from template center, + = down (default 0)
 *   inner  : radius (0-1) where the image is still fully opaque (default 0.55)
 *   outer  : radius (0-1) where the image becomes fully transparent (default 1.0)
 */

[$_, $srcPath, $tplPath, $outPath] = array_pad($argv, 4, null);
$scale  = isset($argv[5]) ? (float) $argv[5] : 0.66;
$yShift = isset($argv[6]) ? (int) $argv[6] : 0;
$inner  = isset($argv[7]) ? (float) $argv[7] : 0.55;
$outer  = isset($argv[8]) ? (float) $argv[8] : 1.0;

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

// Target placed size: span `scale` of template width, keep source aspect ratio.
$dstW = (int) round($tw * $scale);
$dstH = (int) round($dstW * $sh / $sw);

// Resize source into a truecolor canvas with alpha.
$placed = imagecreatetruecolor($dstW, $dstH);
imagealphablending($placed, false);
imagesavealpha($placed, true);
imagecopyresampled($placed, $src, 0, 0, 0, 0, $dstW, $dstH, $sw, $sh);

// Apply radial feather: multiply existing alpha by a center->edge falloff.
$cx = ($dstW - 1) / 2.0;
$cy = ($dstH - 1) / 2.0;
for ($y = 0; $y < $dstH; $y++) {
    $ny = ($y - $cy) / ($dstH / 2.0);
    for ($x = 0; $x < $dstW; $x++) {
        $nx = ($x - $cx) / ($dstW / 2.0);
        $r = sqrt($nx * $nx + $ny * $ny);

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

// Composite centered onto the template.
$dstX = (int) round(($tw - $dstW) / 2);
$dstY = (int) round(($th - $dstH) / 2 + $yShift);

imagealphablending($tpl, true);
imagesavealpha($tpl, true);
imagecopy($tpl, $placed, $dstX, $dstY, 0, 0, $dstW, $dstH);

imagepng($tpl, $outPath);
echo "Wrote $outPath ({$tw}x{$th}), placed {$dstW}x{$dstH} at ({$dstX},{$dstY})\n";
