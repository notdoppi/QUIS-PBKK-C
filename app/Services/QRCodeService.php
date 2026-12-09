<?php

namespace App\Services;

use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Output\QRGdImagePNG;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;

class QRCodeService
{
    /**
     * Generate a crisp PNG Base64 data URI QR Code for a given token.
     * Compatible with both web browsers and Dompdf PDF rendering.
     */
    public function generateDataUri(string $data, int $scale = 7): string
    {
        $options = new QROptions([
            'outputInterface'  => QRGdImagePNG::class,
            'eccLevel'         => EccLevel::M,
            'scale'            => $scale,
            'outputBase64'     => true,
            'imageTransparent' => false,
            'addQuietzone'     => true,
            'quietzoneSize'    => 2,
        ]);

        return (new QRCode($options))->render($data);
    }
}
