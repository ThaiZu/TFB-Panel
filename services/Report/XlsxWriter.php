<?php

namespace App\User\Services\Report;

/**
 * Small .xlsx writer, without any library or the PHP zip extension.
 *
 * A sheet: name, title (row 1), note (row 2), headers (row 3), rows, formats and widths by column, total (null for none),
 * filter (true by default) and after: rows below the total, [type => empty|section|header|row|note, values, formats, merge].
 * A value: null (empty cell), a number, a text, or [value, format] for a cell with its own format.
 * Formats: text (default), money, integer, percent (one decimal), rate (whole percent), date and datetime (in the format of the reader's Excel).
 */
class XlsxWriter
{
    private const STYLES = ['text' => 0, 'money' => 4, 'integer' => 5, 'percent' => 6, 'rate' => 7, 'date' => 14, 'datetime' => 15];
    private const TOTAL_STYLES = ['text' => 8, 'money' => 9, 'integer' => 10, 'percent' => 11, 'rate' => 13, 'date' => 16, 'datetime' => 17];
    private const TITLE = 1;
    private const NOTE = 2;
    private const HEADER = 3;
    private const SECTION = 12;

    private const HEAD = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>';
    private const MAIN = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';
    private const RELATIONS = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';
    private const PACKAGE = 'http://schemas.openxmlformats.org/package/2006/';
    private const MIME = 'application/vnd.openxmlformats-officedocument.spreadsheetml.';

    /** The bytes of the workbook. */
    public static function write(array $sheets, string $currency): string
    {
        $types = $links = $list = $filters = '';
        $files = [];
        foreach (array_values($sheets) as $i => $sheet) {
            $n = $i + 1;
            $name = mb_substr(trim((string)preg_replace('~[\[\]:*?/\\\\\']+~u', ' ', $sheet['name'])), 0, 31);
            $types .= '<Override PartName="/xl/worksheets/sheet' . $n . '.xml" ContentType="' . self::MIME . 'worksheet+xml"/>';
            $links .= '<Relationship Id="rId' . $n . '" Type="' . self::RELATIONS . '/worksheet" Target="worksheets/sheet' . $n . '.xml"/>';
            $list .= '<sheet name="' . self::escape($name) . '" sheetId="' . $n . '" r:id="rId' . $n . '"/>';
            if ($sheet['filter'] ?? true) {
                $filters .= '<definedName name="_xlnm._FilterDatabase" localSheetId="' . $i . '" hidden="1">' . self::escape("'$name'!")
                    . '$A$3:$' . self::column(count($sheet['headers'])) . '$' . (3 + count($sheet['rows'])) . '</definedName>';
            }
            $files["xl/worksheets/sheet$n.xml"] = self::HEAD . self::sheet($sheet);
        }
        return self::zip([
            '[Content_Types].xml' => self::HEAD . '<Types xmlns="' . self::PACKAGE . 'content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
                . '<Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="' . self::MIME . 'sheet.main+xml"/>'
                . '<Override PartName="/xl/styles.xml" ContentType="' . self::MIME . 'styles+xml"/>' . $types . '</Types>',
            '_rels/.rels' => self::HEAD . '<Relationships xmlns="' . self::PACKAGE . 'relationships"><Relationship Id="rId1" Type="' . self::RELATIONS . '/officeDocument" Target="xl/workbook.xml"/></Relationships>',
            'xl/workbook.xml' => self::HEAD . '<workbook xmlns="' . self::MAIN . '" xmlns:r="' . self::RELATIONS . '"><bookViews><workbookView/></bookViews><sheets>' . $list . '</sheets>'
                . ($filters !== '' ? '<definedNames>' . $filters . '</definedNames>' : '') . '</workbook>',
            'xl/_rels/workbook.xml.rels' => self::HEAD . '<Relationships xmlns="' . self::PACKAGE . 'relationships">' . $links
                . '<Relationship Id="rId' . (count($sheets) + 1) . '" Type="' . self::RELATIONS . '/styles" Target="styles.xml"/></Relationships>',
            'xl/styles.xml' => self::HEAD . self::styles($currency),
        ] + $files);
    }

    private static function sheet(array $sheet): string
    {
        $columns = count($sheet['headers']);
        $formats = $sheet['formats'] ?? [];
        $rows = $merges = [];
        $add = static function (array $values, callable $style) use (&$rows): void {
            $n = count($rows) + 1;
            $cells = '';
            foreach (array_values($values) as $i => $value) $cells .= self::cell(self::column($i + 1) . $n, $value, $style($i, $value));
            $rows[] = '<row r="' . $n . '">' . $cells . '</row>';
        };
        $fixed = static fn (int $style) => static fn () => $style;
        $styled = static fn (array $styles, array $formats) => static fn (int $i, mixed $value) => $styles[$value['format'] ?? $formats[$i] ?? 'text'];

        $add([$sheet['title']], $fixed(self::TITLE));
        $add([$sheet['note']], $fixed(self::NOTE));
        $add($sheet['headers'], $fixed(self::HEADER));
        foreach ($sheet['rows'] as $row) $add($row, $styled(self::STYLES, $formats));
        $last = count($rows);
        if (!empty($sheet['total'])) $add($sheet['total'], $styled(self::TOTAL_STYLES, $formats));
        foreach ($sheet['after'] ?? [] as $row) {
            $add($row['values'] ?? [], match ($row['type']) {
                'section' => $fixed(self::SECTION),
                'header' => $fixed(self::HEADER),
                'note' => $fixed(self::NOTE),
                default => $styled(self::STYLES, $row['formats'] ?? []),
            });
            if (($row['merge'] ?? 1) > 1) $merges[] = '<mergeCell ref="A' . count($rows) . ':' . self::column($row['merge']) . count($rows) . '"/>';
        }

        $widths = '';
        foreach ($sheet['widths'] as $i => $width) $widths .= '<col min="' . ($i + 1) . '" max="' . ($i + 1) . '" width="' . $width . '" customWidth="1"/>';
        return '<worksheet xmlns="' . self::MAIN . '"><sheetPr><pageSetUpPr fitToPage="1"/></sheetPr>'
            . '<dimension ref="A1:' . self::column($columns) . count($rows) . '"/>'
            . '<sheetViews><sheetView workbookViewId="0"><pane ySplit="3" topLeftCell="A4" activePane="bottomLeft" state="frozen"/><selection pane="bottomLeft" activeCell="A4" sqref="A4"/></sheetView></sheetViews>'
            . '<sheetFormatPr defaultRowHeight="15"/><cols>' . $widths . '</cols><sheetData>' . implode('', $rows) . '</sheetData>'
            . (($sheet['filter'] ?? true) ? '<autoFilter ref="A3:' . self::column($columns) . $last . '"/>' : '')
            . ($merges ? '<mergeCells count="' . count($merges) . '">' . implode('', $merges) . '</mergeCells>' : '')
            . '<pageMargins left="0.5" right="0.5" top="0.6" bottom="0.6" header="0.3" footer="0.3"/><pageSetup orientation="landscape" fitToWidth="1" fitToHeight="0"/></worksheet>';
    }

    private static function cell(string $reference, mixed $value, int $style): string
    {
        if (is_array($value)) $value = $value['value'];
        $attributes = ' r="' . $reference . '"' . ($style ? ' s="' . $style . '"' : '');
        if ($value === null || $value === '') return $style ? "<c$attributes/>" : '';
        if (is_int($value) || is_float($value)) {
            return "<c$attributes><v>" . (is_int($value) ? $value : rtrim(rtrim(sprintf('%.10F', $value), '0'), '.')) . '</v></c>';
        }
        return "<c$attributes t=\"inlineStr\"><is><t xml:space=\"preserve\">" . self::escape($value) . '</t></is></c>';
    }

    private static function styles(string $currency): string
    {
        $font = static fn (string $style) => '<font>' . $style . '<name val="Calibri"/></font>';
        // Number format, font, fill, border: the index is the style number used above.
        $styles = [[0, 0, 0, 0], [0, 2, 0, 0], [0, 3, 0, 0], [0, 1, 2, 1], [164, 0, 0, 0], [1, 0, 0, 0], [165, 0, 0, 0], [9, 0, 0, 0],
            [0, 1, 0, 2], [164, 1, 0, 2], [1, 1, 0, 2], [165, 1, 0, 2], [0, 4, 0, 0], [9, 1, 0, 2],
            [14, 0, 0, 0], [22, 0, 0, 0], [14, 1, 0, 2], [22, 1, 0, 2]];
        $cells = '';
        foreach ($styles as $i => [$number, $fontId, $fill, $border]) {
            $cells .= '<xf numFmtId="' . $number . '" fontId="' . $fontId . '" fillId="' . $fill . '" borderId="' . $border . '" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1"'
                . ($i === self::HEADER ? ' applyAlignment="1"><alignment vertical="center" wrapText="1"/></xf>' : '/>');
        }
        return '<styleSheet xmlns="' . self::MAIN . '"><numFmts count="2"><numFmt numFmtId="164" formatCode="' . self::escape('#,##0.00\ "' . str_replace('"', '', $currency) . '"') . '"/>'
            . '<numFmt numFmtId="165" formatCode="0.0\ %"/></numFmts>'
            . '<fonts count="5">' . $font('<sz val="11"/>') . $font('<b/><sz val="11"/>') . $font('<b/><sz val="12"/>') . $font('<i/><sz val="11"/><color rgb="FF777777"/>')
            . $font('<b/><sz val="11"/><color rgb="FF8D1D2C"/>') . '</fonts>'
            . '<fills count="3"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFF5EFE4"/><bgColor indexed="64"/></patternFill></fill></fills>'
            . '<borders count="3"><border><left/><right/><top/><bottom/><diagonal/></border>'
            . '<border><left/><right/><top/><bottom style="thin"><color rgb="FF8D1D2C"/></bottom><diagonal/></border>'
            . '<border><left/><right/><top style="thin"><color rgb="FF222222"/></top><bottom/><diagonal/></border></borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs><cellXfs count="' . count($styles) . '">' . $cells . '</cellXfs>'
            . '<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>';
    }

    /** 1 => A, 26 => Z, 27 => AA. */
    private static function column(int $n): string
    {
        return ($n > 26 ? chr(64 + intdiv($n - 1, 26)) : '') . chr(65 + ($n - 1) % 26);
    }

    private static function escape(string $text): string
    {
        return htmlspecialchars((string)preg_replace('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', '', mb_scrub($text, 'UTF-8')), ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    /** A plain ZIP archive: local headers, central directory, end record. */
    private static function zip(array $files): string
    {
        $body = $directory = '';
        foreach ($files as $name => $content) {
            $packed = gzdeflate($content);
            // Version 2.0, UTF-8 names, deflate, 01/01/1980.
            $entry = pack('vvvvvVVVvv', 20, 0x0800, 8, 0, 33, crc32($content), strlen($packed), strlen($content), strlen($name), 0);
            $directory .= "PK\x01\x02" . pack('v', 20) . $entry . pack('vvvVV', 0, 0, 0, 0, strlen($body)) . $name;
            $body .= "PK\x03\x04" . $entry . $name . $packed;
        }
        return $body . $directory . "PK\x05\x06" . pack('vvvvVVv', 0, 0, count($files), count($files), strlen($directory), strlen($body), 0);
    }
}
