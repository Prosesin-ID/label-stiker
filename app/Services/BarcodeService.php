<?php

namespace App\Services;

use Endroid\QrCode\Color\Color;
use Endroid\QrCode\QrCode;
use Endroid\QrCode\Writer\PngWriter;
use Picqer\Barcode\Renderers\HtmlRenderer;
use Picqer\Barcode\Renderers\SvgRenderer;
use Picqer\Barcode\Types\TypeCode128;

class BarcodeService
{
    /*
    |--------------------------------------------------------------------------
    | BARCODE SVG
    |--------------------------------------------------------------------------
    */

    public function svg(
        string $value,
        float $width = 360,
        float $height = 72
    ): string {
        $barcode = (new TypeCode128)->getBarcode($value);

        $renderer = new SvgRenderer;

        $renderer->setSvgType(
            SvgRenderer::TYPE_SVG_INLINE
        );

        return $renderer->render(
            $barcode,
            $width,
            $height
        );
    }

    /*
    |--------------------------------------------------------------------------
    | BARCODE DATA URI
    |--------------------------------------------------------------------------
    */

    public function dataUri(
        string $value,
        float $width = 360,
        float $height = 72
    ): string {
        return 'data:image/svg+xml;base64,' .
            base64_encode(
                $this->svg(
                    $value,
                    $width,
                    $height
                )
            );
    }

    /*
    |--------------------------------------------------------------------------
    | BARCODE HTML
    |--------------------------------------------------------------------------
    */

    public function html(string $value): string
    {
        $barcode = (new TypeCode128)->getBarcode($value);

        return (new HtmlRenderer)->render(
            $barcode,
            160,
            35
        );
    }

    /*
    |--------------------------------------------------------------------------
    | BARCODE UNTUK PDF
    |--------------------------------------------------------------------------
    */

    public function pdfDataUri(
        string $value,
        float $widthMm = 42,
        float $heightMm = 9.3
    ): string {
        $widthPx = $widthMm * 3.7795275591;
        $heightPx = $heightMm * 3.7795275591;

        return $this->dataUri(
            $value,
            $widthPx,
            $heightPx
        );
    }

    /*
    |--------------------------------------------------------------------------
    | QR CODE UNTUK LABEL
    |--------------------------------------------------------------------------
    |
    | PERBAIKAN:
    |
    | 1. QR dirender pada resolusi internal minimal 400 px.
    | 2. Jika isi QR lebih kompleks, ukuran internal dinaikkan.
    | 3. Hasil gambar disesuaikan kembali ke ukuran output lama.
    | 4. Background QR tetap putih.
    | 5. Isi QR tidak diubah.
    |
    | CATATAN:
    | QR yang terlalu padat tetap perlu diuji menggunakan
    | kamera HP setelah dicetak, terutama pada ukuran 15 mm.
    |
    */

    public function qrDataUri(
        string $value,
        float $sizeMm = 15
    ): string {
        /*
        |--------------------------------------------------------------------------
        | UKURAN OUTPUT YANG DIMINTA
        |--------------------------------------------------------------------------
        */

        $sizeMm = $sizeMm > 0
            ? $sizeMm
            : 15;

        $outputSizePx = max(
            1,
            (int) round(
                $sizeMm * 3.7795275591
            )
        );

        /*
        |--------------------------------------------------------------------------
        | RESOLUSI INTERNAL QR
        |--------------------------------------------------------------------------
        |
        | Jangan menggunakan 57 px langsung untuk
        | membuat QR berisi URL katalog panjang.
        |
        */

        $renderSizePx = max(
            400,
            $outputSizePx
        );

        /*
        |--------------------------------------------------------------------------
        | MEMBUAT QR CODE
        |--------------------------------------------------------------------------
        */

        $qrCode = QrCode::create($value)
            ->setSize($renderSizePx)
            ->setMargin(0)
            ->setBackgroundColor(
                new Color(255, 255, 255)
            );

        $writer = new PngWriter;

        $result = $writer->write($qrCode);

        /*
        |--------------------------------------------------------------------------
        | JIKA UKURAN OUTPUT SUDAH SESUAI
        |--------------------------------------------------------------------------
        */

        if ($outputSizePx >= $renderSizePx) {
            return $result->getDataUri();
        }

        /*
        |--------------------------------------------------------------------------
        | SESUAIKAN DIMENSI OUTPUT
        |--------------------------------------------------------------------------
        |
        | Gunakan fungsi GD untuk mempertahankan
        | dimensi gambar yang dipakai sebelumnya.
        |
        */

        $sourceImage = imagecreatefromstring(
            $result->getString()
        );

        if ($sourceImage === false) {
            throw new \RuntimeException(
                'Gagal membaca hasil gambar QR Code.'
            );
        }

        $outputImage = imagecreatetruecolor(
            $outputSizePx,
            $outputSizePx
        );

        if ($outputImage === false) {
            imagedestroy($sourceImage);

            throw new \RuntimeException(
                'Gagal menyiapkan gambar QR Code.'
            );
        }

        try {
            /*
            |--------------------------------------------------------------------------
            | BACKGROUND PUTIH
            |--------------------------------------------------------------------------
            */

            $white = imagecolorallocate(
                $outputImage,
                255,
                255,
                255
            );

            imagefill(
                $outputImage,
                0,
                0,
                $white
            );

            /*
            |--------------------------------------------------------------------------
            | RESIZE GAMBAR QR
            |--------------------------------------------------------------------------
            |
            | Nearest-neighbor dipakai agar warna QR
            | tetap hitam dan putih tanpa blur.
            |
            */

            imagecopyresized(
                $outputImage,
                $sourceImage,
                0,
                0,
                0,
                0,
                $outputSizePx,
                $outputSizePx,
                imagesx($sourceImage),
                imagesy($sourceImage)
            );

            /*
            |--------------------------------------------------------------------------
            | UBAH MENJADI DATA URI PNG
            |--------------------------------------------------------------------------
            */

            ob_start();

            $success = imagepng($outputImage);

            $imageData = ob_get_clean();

            if (
                ! $success ||
                ! is_string($imageData) ||
                $imageData === ''
            ) {
                throw new \RuntimeException(
                    'Gagal mengubah QR Code menjadi PNG.'
                );
            }

            return 'data:image/png;base64,' .
                base64_encode($imageData);

        } finally {

            imagedestroy($sourceImage);
            imagedestroy($outputImage);
        }
    }
}
