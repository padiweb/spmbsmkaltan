<?php

namespace App\Support;

use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Output\QRMarkupSVG;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;

class Qr
{
    /** QR code sebagai SVG inline (tanpa file, tanpa ekstensi GD). */
    public static function svg(string $data, string $class = 'h-full w-full'): string
    {
        $svg = (new QRCode(new QROptions([
            'outputInterface' => QRMarkupSVG::class,
            'outputBase64' => false,
            'eccLevel' => EccLevel::M,
            'addQuietzone' => true,
            'drawLightModules' => false,
            'svgPreserveAspectRatio' => 'xMidYMid',
        ])))->render($data);

        $svg = preg_replace('/^<\?xml[^>]*\?>\s*/', '', $svg);

        return preg_replace('/<svg /', '<svg class="'.e($class).'" role="img" aria-label="QR code verifikasi" ', $svg, 1);
    }
}
