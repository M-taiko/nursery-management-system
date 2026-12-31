<?php

namespace App\Support;

use BaconQrCode\Common\ErrorCorrectionLevel;
use BaconQrCode\Common\Version;
use BaconQrCode\Encoder\Encoder;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;

class ChildQrCode
{
    private const VERSION = 5;

    public static function svg(string $code, int $size): string
    {
        $writer = new Writer(new ImageRenderer(new RendererStyle($size, 1), new SvgImageBackEnd));
        $svg = $writer->writeString($code, Encoder::DEFAULT_BYTE_MODE_ECODING, ErrorCorrectionLevel::H(), Version::getVersionForNumber(self::VERSION));

        return preg_replace('/^<\?xml[^>]*\?>\s*/', '', $svg);
    }
}
