<?php

namespace App\Support;

/**
 * Pembuat file .xlsx sederhana (satu sheet, filter, format angka, dan header) tanpa library tambahan.
 * Semua sel teks ditulis sebagai string (inlineStr), sehingga isi yang diawali "=" tidak pernah
 * dijalankan Excel sebagai rumus. File ZIP disusun tanpa ekstensi PHP tambahan.
 */
final class SimpleXlsx
{
    /**
     * @param  list<string>  $headers
     * @param  iterable<list<string|int|float|null>>  $rows
     * @param  list<string>  $metadata
     * @return string isi file .xlsx (biner)
     */
    public static function build(array $headers, iterable $rows, string $sheetName = 'Data', array $metadata = []): string
    {
        $metadata = array_values(array_filter($metadata, fn (string $line) => $line !== ''));
        $headerRow = $metadata === [] ? 1 : count($metadata) + 2;
        $widths = self::initialColumnWidths($headers);
        $sheetData = '';

        foreach ($metadata as $index => $line) {
            $sheetData .= self::row($index + 1, [$line], false, [], 7);
        }
        if ($metadata !== []) {
            $sheetData .= self::row(count($metadata) + 1, [], false);
        }

        $formats = array_map(fn (string $header) => self::columnFormat($header), $headers);
        $sheetData .= self::row($headerRow, $headers, true);
        $rowNumber = $headerRow + 1;
        foreach ($rows as $row) {
            $values = array_values($row);
            self::expandColumnWidths($widths, $values);
            $sheetData .= self::row($rowNumber++, $values, false, $formats);
        }

        $lastRow = max($headerRow, $rowNumber - 1);
        $lastColumn = self::columnLetter(count($headers));
        $merges = '';
        if ($metadata !== [] && $headers !== []) {
            foreach (range(1, count($metadata)) as $metadataRow) {
                $merges .= '<mergeCell ref="A'.$metadataRow.':'.$lastColumn.$metadataRow.'"/>';
            }
            $merges = '<mergeCells count="'.count($metadata).'">'.$merges.'</mergeCells>';
        }
        $pane = '<pane ySplit="'.$headerRow.'" topLeftCell="A'.($headerRow + 1).'" activePane="bottomLeft" state="frozen"/>';
        $autoFilter = $headers === [] ? '' : '<autoFilter ref="A'.$headerRow.':'.$lastColumn.$lastRow.'"/>';
        $sheet = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<sheetViews><sheetView workbookViewId="0">'.$pane.'</sheetView></sheetViews>'
            .'<cols>'.self::columnWidths($widths).'</cols>'
            .'<sheetData>'.$sheetData.'</sheetData>'
            .$autoFilter.$merges
            .'</worksheet>';

        $files = [
            '[Content_Types].xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            .'<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            .'<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            .'</Types>',
            '_rels/.rels' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            .'</Relationships>',
            'xl/workbook.xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<sheets><sheet name="'.self::escape(self::sheetName($sheetName)).'" sheetId="1" r:id="rId1"/></sheets></workbook>',
            'xl/_rels/workbook.xml.rels' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            .'<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            .'</Relationships>',
            'xl/styles.xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<numFmts count="4"><numFmt numFmtId="164" formatCode="dd-mm-yyyy"/><numFmt numFmtId="165" formatCode="hh:mm"/>'
            .'<numFmt numFmtId="166" formatCode="&quot;Rp&quot; #,##0.00;[Red]&quot;Rp&quot; -#,##0.00"/>'
            .'<numFmt numFmtId="167" formatCode="dd-mm-yyyy hh:mm"/></numFmts>'
            .'<fonts count="3"><font><sz val="11"/><name val="Calibri"/></font>'
            .'<font><b/><color rgb="FFFFFFFF"/><sz val="11"/><name val="Calibri"/></font>'
            .'<font><b/><color rgb="FF1D4ED8"/><sz val="14"/><name val="Calibri"/></font></fonts>'
            .'<fills count="3"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FF1D4ED8"/><bgColor indexed="64"/></patternFill></fill></fills>'
            .'<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
            .'<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            .'<cellXfs count="8"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            .'<xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1"/>'
            .'<xf numFmtId="166" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/>'
            .'<xf numFmtId="164" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/>'
            .'<xf numFmtId="165" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/>'
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0" applyAlignment="1"><alignment wrapText="1" vertical="top"/></xf>'
            .'<xf numFmtId="167" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/>'
            .'<xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1"/>'
            .'</cellXfs>'
            .'<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
            .'</styleSheet>',
            'xl/worksheets/sheet1.xml' => $sheet,
        ];

        return self::storedZip($files);
    }

    /** @param array<string, string> $files */
    private static function storedZip(array $files): string
    {
        $body = '';
        $directory = '';
        foreach ($files as $name => $contents) {
            $nameLength = strlen($name);
            $size = strlen($contents);
            $crc = crc32($contents);
            $offset = strlen($body);
            $body .= pack('VvvvvvVVVvv', 0x04034B50, 20, 0, 0, 0, 0, $crc, $size, $size, $nameLength, 0)
                .$name.$contents;
            $directory .= pack(
                'VvvvvvvVVVvvvvvVV',
                0x02014B50,
                20,
                20,
                0,
                0,
                0,
                0,
                $crc,
                $size,
                $size,
                $nameLength,
                0,
                0,
                0,
                0,
                0,
                $offset,
            ).$name;
        }

        return $body.$directory.pack('VvvvvVVv', 0x06054B50, 0, 0, count($files), count($files), strlen($directory), strlen($body), 0);
    }

    /**
     * @param  list<string|int|float|null>  $cells
     * @param  list<?string>  $formats
     */
    private static function row(int $number, array $cells, bool $header, array $formats = [], ?int $rowStyle = null): string
    {
        $xml = '<row r="'.$number.'">';
        foreach ($cells as $i => $value) {
            $ref = self::columnLetter($i + 1).$number;

            if ($value === null || $value === '') {
                continue;
            }

            if ($rowStyle !== null || $header) {
                $style = $rowStyle ?? 1;
                $xml .= '<c r="'.$ref.'" s="'.$style.'" t="inlineStr"><is><t xml:space="preserve">'.self::escape((string) $value).'</t></is></c>';

                continue;
            }

            $format = $formats[$i] ?? null;
            if ($format === 'date' && is_string($value) && ($serial = self::excelDateSerial($value)) !== null) {
                $xml .= '<c r="'.$ref.'" s="3"><v>'.$serial.'</v></c>';
            } elseif ($format === 'datetime' && is_string($value) && ($serial = self::excelDateTimeSerial($value)) !== null) {
                $xml .= '<c r="'.$ref.'" s="6"><v>'.$serial.'</v></c>';
            } elseif ($format === 'time' && is_string($value) && ($serial = self::excelTimeSerial($value)) !== null) {
                $xml .= '<c r="'.$ref.'" s="4"><v>'.$serial.'</v></c>';
            } elseif ($format === 'currency' && is_numeric($value)) {
                $xml .= '<c r="'.$ref.'" s="2"><v>'.(float) $value.'</v></c>';
            } elseif (is_int($value) || is_float($value)) {
                $xml .= '<c r="'.$ref.'"><v>'.$value.'</v></c>';
            } else {
                $xml .= '<c r="'.$ref.'" s="5" t="inlineStr"><is><t xml:space="preserve">'.self::escape((string) $value).'</t></is></c>';
            }
        }

        return $xml.'</row>';
    }

    /** @param list<string> $headers @return list<int> */
    private static function initialColumnWidths(array $headers): array
    {
        return array_map(function (string $header): int {
            $width = min(50, max(12, mb_strlen($header) + 2));
            if (self::columnFormat($header) === 'currency') {
                return max($width, 18);
            }
            if (in_array(self::columnFormat($header), ['date', 'datetime'], true)) {
                return max($width, 14);
            }
            if (self::columnFormat($header) === 'time') {
                return max($width, 11);
            }

            return $width;
        }, $headers);
    }

    /**
     * @param  list<int>  $widths
     * @param  list<string|int|float|null>  $values
     */
    private static function expandColumnWidths(array &$widths, array $values): void
    {
        foreach ($values as $index => $value) {
            if ($value === null) {
                continue;
            }

            $length = max(array_map('mb_strlen', explode("\n", (string) $value))) + 2;
            if (isset($widths[$index])) {
                $widths[$index] = min(50, max($widths[$index], $length));
            }
        }
    }

    /** @param list<int> $widths */
    private static function columnWidths(array $widths): string
    {
        $xml = '';
        foreach ($widths as $index => $width) {
            $column = $index + 1;
            $xml .= '<col min="'.$column.'" max="'.$column.'" width="'.$width.'" customWidth="1"/>';
        }

        return $xml;
    }

    private static function columnFormat(string $header): ?string
    {
        $header = mb_strtolower($header);

        if (str_contains($header, 'waktu persetujuan') || str_contains($header, 'tanggal dan waktu')) {
            return 'datetime';
        }
        if (str_contains($header, 'check-in') || str_contains($header, 'check-out')
            || str_contains($header, 'jam masuk') || str_contains($header, 'jam keluar')) {
            return 'time';
        }
        if (str_contains($header, 'tanggal') || str_contains($header, 'date')) {
            return 'date';
        }
        foreach (['gaji', 'penerimaan', 'potongan', 'pph', 'bpjs', 'tunjangan', 'premi', 'nominal', 'uang makan', 'iuran'] as $keyword) {
            if (str_contains($header, $keyword)) {
                return 'currency';
            }
        }

        return null;
    }

    private static function excelDateSerial(string $value): ?int
    {
        foreach (['!d-m-Y', '!Y-m-d'] as $format) {
            $date = \DateTimeImmutable::createFromFormat($format, $value);
            $errors = \DateTimeImmutable::getLastErrors();
            if ($date && ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0))) {
                $epoch = new \DateTimeImmutable('1899-12-30');

                return (int) (($date->getTimestamp() - $epoch->getTimestamp()) / 86400);
            }
        }

        return null;
    }

    private static function excelDateTimeSerial(string $value): ?float
    {
        foreach (['!d-m-Y H:i', '!d-m-Y H:i:s', '!Y-m-d H:i', '!Y-m-d H:i:s'] as $format) {
            $date = \DateTimeImmutable::createFromFormat($format, $value);
            $errors = \DateTimeImmutable::getLastErrors();
            if ($date && ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0))) {
                $epoch = new \DateTimeImmutable('1899-12-30');

                return ($date->getTimestamp() - $epoch->getTimestamp()) / 86400;
            }
        }

        return null;
    }

    private static function excelTimeSerial(string $value): ?float
    {
        if (! preg_match('/^(?:[01]?\d|2[0-3])[:.][0-5]\d(?::[0-5]\d)?$/', $value)) {
            return null;
        }

        $parts = array_map('intval', preg_split('/[:.]/', $value));
        $seconds = ($parts[0] * 3600) + ($parts[1] * 60) + ($parts[2] ?? 0);

        return $seconds / 86400;
    }

    private static function columnLetter(int $index): string
    {
        $letters = '';
        while ($index > 0) {
            $index--;
            $letters = chr(65 + ($index % 26)).$letters;
            $index = intdiv($index, 26);
        }

        return $letters;
    }

    private static function sheetName(string $name): string
    {
        // Aturan Excel: maks 31 karakter, tanpa : \ / ? * [ ]
        return mb_substr(preg_replace('/[:\\\\\/?*\[\]]/', '', $name) ?: 'Data', 0, 31);
    }

    private static function escape(string $value): string
    {
        // Buang karakter kontrol yang tidak boleh ada di XML 1.0, lalu escape.
        $value = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $value) ?? '';

        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}
