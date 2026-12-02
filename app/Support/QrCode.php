<?php

namespace App\Support;

use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\RoundBlockSizeMode;
use Endroid\QrCode\Writer\PngWriter;

class QrCode
{
    /** Raw PNG bytes for the given payload. */
    public static function png(string $data, int $size = 600, int $margin = 8): string
    {
        $builder = new Builder(
            writer: new PngWriter,
            data: $data,
            // High correction: badges get creased and lanyards get grubby.
            errorCorrectionLevel: ErrorCorrectionLevel::High,
            size: $size,
            margin: $margin,
            roundBlockSizeMode: RoundBlockSizeMode::Margin,
        );

        return $builder->build()->getString();
    }

    /** A data: URI, for embedding directly in HTML or a dompdf template. */
    public static function dataUri(string $data, int $size = 600, int $margin = 8): string
    {
        return 'data:image/png;base64,'.base64_encode(static::png($data, $size, $margin));
    }
}
