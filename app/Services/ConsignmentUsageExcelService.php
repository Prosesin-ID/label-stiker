<?php

namespace App\Services;

use App\Models\ConsignmentContract;
use DateTimeImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use Throwable;

class ConsignmentUsageExcelService
{
    /*
    |--------------------------------------------------------------------------
    | BACA FILE EXCEL BERITA ACARA
    |--------------------------------------------------------------------------
    */

    public function read(
        UploadedFile $file,
        ConsignmentContract $contract
    ): array {

        $spreadsheet = null;

        try {
            $reader = new Xlsx();

            $reader->setReadDataOnly(true);

            $worksheetInfo = $reader->listWorksheetInfo(
                $file->getRealPath()
            );

            if (empty($worksheetInfo)) {
                $this->fail(
                    'File Excel tidak memiliki worksheet.'
                );
            }

            $firstSheet = $worksheetInfo[0];

            if ((int) $firstSheet['totalRows'] > 1000) {
                $this->fail(
                    'File Excel terlalu banyak baris. Maksimal 1000 baris.'
                );
            }

            // Hanya membaca worksheet pertama.
            $reader->setLoadSheetsOnly(
                $firstSheet['worksheetName']
            );

            $spreadsheet = $reader->load(
                $file->getRealPath()
            );

            $sheet = $spreadsheet->getSheet(0);

            /*
            |--------------------------------------------------------------------------
            | VALIDASI HEADER EXCEL
            |--------------------------------------------------------------------------
            */

            $expectedHeaders = [
                'A' => 'tanggal',
                'B' => 'nomor dokumen',
                'C' => 'part number',
                'D' => 'deskripsi',
                'E' => 'qty pemakaian',
            ];

            foreach ($expectedHeaders as $column => $expected) {
                $actual = $this->normalizeText(
                    $sheet->getCell($column . '1')->getValue()
                );

                if ($actual !== $expected) {
                    $this->fail(
                        'Header kolom '
                        . $column
                        . ' harus berisi "'
                        . $expected
                        . '".'
                    );
                }
            }

            /*
            |--------------------------------------------------------------------------
            | AMBIL ITEM KONTRAK
            |--------------------------------------------------------------------------
            */

            $contractItems = $contract->items()
                ->get()
                ->groupBy(
                    fn ($item) => $this->normalizeText(
                        $item->part_number
                    )
                );

            $items = [];

            $usedPartNumbers = [];

            $usageDate = null;

            $referenceNumber = null;

            $highestRow = $sheet->getHighestDataRow();

            /*
            |--------------------------------------------------------------------------
            | PROSES DATA SETIAP BARIS
            |--------------------------------------------------------------------------
            */

            for ($row = 2; $row <= $highestRow; $row++) {

                $values = [];

                foreach (['A', 'B', 'C', 'D', 'E'] as $column) {
                    $cell = $sheet->getCell(
                        $column . $row
                    );

                    if (
                        $cell->getDataType()
                        === DataType::TYPE_FORMULA
                    ) {
                        $this->fail(
                            "Baris {$row}: gunakan nilai langsung, bukan formula Excel."
                        );
                    }

                    $values[$column] = $cell->getValue();
                }

                // Lewati baris yang seluruh kolomnya kosong.
                $emptyRow = true;

                foreach ($values as $value) {
                    if (
                        $value !== null
                        && trim((string) $value) !== ''
                    ) {
                        $emptyRow = false;
                        break;
                    }
                }

                if ($emptyRow) {
                    continue;
                }

                if (count($items) >= 100) {
                    $this->fail(
                        'Maksimal 100 item dalam satu Berita Acara.'
                    );
                }

                /*
                |--------------------------------------------------------------------------
                | TANGGAL DAN NOMOR BERITA ACARA
                |--------------------------------------------------------------------------
                */

                $rowDate = $this->parseDate(
                    $values['A'],
                    $row
                );

                $rowReference = trim(
                    (string) $values['B']
                );

                if ($rowReference === '') {
                    $this->fail(
                        "Baris {$row}: nomor dokumen wajib diisi."
                    );
                }

                if (mb_strlen($rowReference) > 150) {
                    $this->fail(
                        "Baris {$row}: nomor dokumen terlalu panjang."
                    );
                }

                if ($usageDate === null) {
                    $usageDate = $rowDate;
                }

                if ($referenceNumber === null) {
                    $referenceNumber = $rowReference;
                }

                /*
                | Satu file hanya untuk satu Berita Acara.
                */

                if (
                    $rowDate !== $usageDate
                    || $rowReference !== $referenceNumber
                ) {
                    $this->fail(
                        "Baris {$row}: tanggal dan nomor dokumen "
                        . 'harus sama untuk seluruh item.'
                    );
                }

                /*
                |--------------------------------------------------------------------------
                | VALIDASI ITEM PARTS
                |--------------------------------------------------------------------------
                */

                $partNumber = trim(
                    (string) $values['C']
                );

                $description = trim(
                    (string) $values['D']
                );

                if ($partNumber === '') {
                    $this->fail(
                        "Baris {$row}: Part Number wajib diisi."
                    );
                }

                if ($description === '') {
                    $this->fail(
                        "Baris {$row}: deskripsi part wajib diisi."
                    );
                }

                $normalizedPartNumber =
                    $this->normalizeText($partNumber);

                $matchingItems = $contractItems->get(
                    $normalizedPartNumber
                );

                if (!$matchingItems || $matchingItems->isEmpty()) {
                    $this->fail(
                        "Baris {$row}: Part Number {$partNumber} "
                        . 'tidak terdaftar pada kontrak yang dipilih.'
                    );
                }

                if ($matchingItems->count() !== 1) {
                    $this->fail(
                        "Baris {$row}: Part Number {$partNumber} "
                        . 'memiliki lebih dari satu item pada kontrak.'
                    );
                }

                if (
                    isset(
                        $usedPartNumbers[$normalizedPartNumber]
                    )
                ) {
                    $this->fail(
                        "Baris {$row}: Part Number {$partNumber} duplikat."
                    );
                }

                $contractItem = $matchingItems->first();

                /*
                |--------------------------------------------------------------------------
                | VALIDASI QUANTITY PEMAKAIAN
                |--------------------------------------------------------------------------
                */

                $quantity = $this->parseQuantity(
                    $values['E'],
                    $row
                );

                $items[] = [
                    'contract_item_id' => $contractItem->id,
                    'quantity' => $quantity,
                ];

                $usedPartNumbers[$normalizedPartNumber] = true;
            }

            if (empty($items)) {
                $this->fail(
                    'Tidak ada data pemakaian pada file Excel.'
                );
            }

            /*
            |--------------------------------------------------------------------------
            | HASIL PEMBACAAN EXCEL
            |--------------------------------------------------------------------------
            */

            return [
                'usage_date' => $usageDate,
                'reference_number' => $referenceNumber,
                'items' => $items,
            ];

        } catch (ValidationException $exception) {
            throw $exception;

        } catch (Throwable $exception) {
            $this->fail(
                'File Excel tidak dapat dibaca. '
                . 'Pastikan file menggunakan format .xlsx yang valid.'
            );

        } finally {
            if ($spreadsheet !== null) {
                $spreadsheet->disconnectWorksheets();
            }
        }
    }

    /*
    |--------------------------------------------------------------------------
    | VALIDASI TANGGAL
    |--------------------------------------------------------------------------
    */

    private function parseDate(
        mixed $value,
        int $row
    ): string {

        // Tanggal bawaan Microsoft Excel.
        if (is_int($value) || is_float($value)) {

            if (
                !is_finite((float) $value)
                || $value <= 0
                || $value > 2958465
            ) {
                $this->fail(
                    "Baris {$row}: tanggal Excel tidak valid."
                );
            }

            return Date::excelToDateTimeObject(
                $value
            )->format('Y-m-d');
        }

        $value = trim((string) $value);

        $formats = [
            'd/m/Y',
            'd-m-Y',
            'Y-m-d',
        ];

        foreach ($formats as $format) {

            $date = DateTimeImmutable::createFromFormat(
                '!' . $format,
                $value
            );

            if (
                $date !== false
                && $date->format($format) === $value
            ) {
                return $date->format('Y-m-d');
            }
        }

        $this->fail(
            "Baris {$row}: tanggal tidak valid. "
            . 'Gunakan format DD/MM/YYYY.'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | VALIDASI QUANTITY
    |--------------------------------------------------------------------------
    */

    private function parseQuantity(
        mixed $value,
        int $row
    ): string {

        if (is_string($value)) {

            $value = str_replace(
                ',',
                '.',
                trim($value)
            );
        }

        if (!is_numeric($value)) {
            $this->fail(
                "Baris {$row}: Qty Pemakaian harus berupa angka."
            );
        }

        $quantity = (float) $value;

        if (
            !is_finite($quantity)
            || $quantity <= 0
            || $quantity > 99999999
        ) {
            $this->fail(
                "Baris {$row}: Qty Pemakaian tidak valid."
            );
        }

        $rounded = round($quantity, 4);

        if (
            $rounded <= 0
            || abs($quantity - $rounded) > 0.00000001
        ) {
            $this->fail(
                "Baris {$row}: Qty maksimal empat angka desimal."
            );
        }

        return number_format(
            $rounded,
            4,
            '.',
            ''
        );
    }

    /*
    |--------------------------------------------------------------------------
    | NORMALISASI TEKS
    |--------------------------------------------------------------------------
    */

    private function normalizeText(mixed $value): string
    {
        return mb_strtolower(
            trim(
                preg_replace(
                    '/\s+/u',
                    ' ',
                    (string) $value
                )
            )
        );
    }

    /*
    |--------------------------------------------------------------------------
    | VALIDASI ERROR EXCEL
    |--------------------------------------------------------------------------
    */

    private function fail(string $message): never
    {
        throw ValidationException::withMessages([
            'document' => $message,
        ]);
    }
}