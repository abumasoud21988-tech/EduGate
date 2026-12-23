<?php

namespace App\Support;

use ZipArchive;

/**
 * قارئ جداول بسيط بدون حزم خارجية:
 * - CSV عبر fgetcsv (مع كشف الفاصل , أو ;)
 * - xlsx عبر ZipArchive + SimpleXML (الورقة الأولى، shared strings + inline strings)
 * يعيد ['headers' => [...], 'rows' => [[...], ...]] حيث الصفوف مصفوفات مرقّمة حسب العمود.
 */
class SpreadsheetReader
{
    public const MAX_ROWS = 1000;

    public static function parse(string $path, string $extension): array
    {
        $extension = strtolower($extension);
        if ($extension === 'csv') {
            return self::parseCsv($path);
        }
        if ($extension === 'xlsx') {
            return self::parseXlsx($path);
        }
        throw new \InvalidArgumentException('نوع الملف غير مدعوم. المسموح: CSV و xlsx فقط.');
    }

    public static function parseCsv(string $path): array
    {
        $handle = fopen($path, 'r');
        if (! $handle) {
            throw new \InvalidArgumentException('تعذّر فتح الملف.');
        }
        // إزالة BOM إن وجد
        $bom = fread($handle, 3);
        if ($bom !== "\xEF\xBB\xBF") {
            rewind($handle);
        }
        $firstLine = fgets($handle);
        if ($firstLine === false) {
            fclose($handle);
            throw new \InvalidArgumentException('الملف فارغ.');
        }
        $delimiter = substr_count($firstLine, ';') > substr_count($firstLine, ',') ? ';' : ',';
        rewind($handle);
        if ($bom === "\xEF\xBB\xBF") {
            fread($handle, 3);
        }
        $rows = [];
        while (($data = fgetcsv($handle, 0, $delimiter, '"', '')) !== false) {
            if (count($data) === 1 && trim((string) $data[0]) === '') {
                continue;
            }
            $rows[] = array_map(fn ($v) => trim((string) $v), $data);
        }
        fclose($handle);
        return self::splitHeader($rows);
    }

    public static function parseXlsx(string $path): array
    {
        $zip = new ZipArchive();
        if ($zip->open($path) !== true) {
            throw new \InvalidArgumentException('تعذّر فتح ملف xlsx (ملف تالف أو ليس xlsx).');
        }
        try {
            $sheetPath = self::firstSheetPath($zip);
            $shared = self::sharedStrings($zip);
            $xml = $zip->getFromName($sheetPath);
            if ($xml === false) {
                throw new \InvalidArgumentException('تعذّر قراءة ورقة العمل داخل ملف xlsx.');
            }
            $sheet = simplexml_load_string($xml);
            if ($sheet === false || ! isset($sheet->sheetData)) {
                throw new \InvalidArgumentException('تعذّر قراءة ورقة العمل داخل ملف xlsx.');
            }
            $rows = [];
            foreach ($sheet->sheetData->row as $row) {
                $cells = [];
                $maxCol = -1;
                foreach ($row->c as $c) {
                    $col = self::columnIndex((string) ($c['r'] ?? 'A1'));
                    $maxCol = max($maxCol, $col);
                    $t = (string) ($c['t'] ?? '');
                    if ($t === 's') {
                        $val = $shared[(int) ((string) ($c->v ?? '0'))] ?? '';
                    } elseif ($t === 'inlineStr') {
                        $val = isset($c->is->t) ? (string) $c->is->t : '';
                    } elseif ($t === 'b') {
                        $val = ((string) ($c->v ?? '0')) === '1' ? '1' : '0';
                    } else {
                        $val = isset($c->v) ? (string) $c->v : '';
                        // إكسل يخزّن الأرقام الصحيحة أحياناً بصيغة 2025001.0
                        if (preg_match('/^-?\d+\.0+$/', $val)) {
                            $val = (string) (int) $val;
                        }
                    }
                    $cells[$col] = trim($val);
                }
                if ($maxCol < 0) {
                    continue;
                }
                $rowArr = [];
                for ($i = 0; $i <= $maxCol; $i++) {
                    $rowArr[$i] = $cells[$i] ?? '';
                }
                // تجاهل الصفوف الفارغة تماماً
                if (count(array_filter($rowArr, fn ($v) => $v !== '')) === 0) {
                    continue;
                }
                $rows[] = $rowArr;
            }
            return self::splitHeader($rows);
        } finally {
            $zip->close();
        }
    }

    /** يحدد مسار الورقة الأولى من workbook.xml + علاقاته. */
    protected static function firstSheetPath(ZipArchive $zip): string
    {
        $workbook = $zip->getFromName('xl/workbook.xml');
        $rels = $zip->getFromName('xl/_rels/workbook.xml.rels');
        if ($workbook !== false && $rels !== false) {
            $wb = simplexml_load_string($workbook);
            $rl = simplexml_load_string($rels);
            if ($wb !== false && $rl !== false && isset($wb->sheets->sheet[0])) {
                $attrs = $wb->sheets->sheet[0]->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships');
                $rid = (string) ($attrs['id'] ?? '');
                foreach ($rl->Relationship as $rel) {
                    if ((string) $rel['Id'] === $rid) {
                        $target = ltrim((string) $rel['Target'], '/');
                        return str_starts_with($target, 'xl/') ? $target : 'xl/'.$target;
                    }
                }
            }
        }
        return 'xl/worksheets/sheet1.xml';
    }

    protected static function sharedStrings(ZipArchive $zip): array
    {
        $out = [];
        $raw = $zip->getFromName('xl/sharedStrings.xml');
        if ($raw === false) {
            return $out;
        }
        $ss = simplexml_load_string($raw);
        if ($ss === false) {
            return $out;
        }
        foreach ($ss->si as $si) {
            $text = '';
            foreach ($si->t as $t) {
                $text .= (string) $t;
            }
            foreach ($si->r as $r) {
                foreach ($r->t as $t) {
                    $text .= (string) $t;
                }
            }
            $out[] = $text;
        }
        return $out;
    }

    protected static function columnIndex(string $ref): int
    {
        if (! preg_match('/^([A-Z]+)\d+$/', strtoupper($ref), $m)) {
            return 0;
        }
        $n = 0;
        foreach (str_split($m[1]) as $ch) {
            $n = $n * 26 + (ord($ch) - 64);
        }
        return $n - 1;
    }

    protected static function splitHeader(array $rows): array
    {
        if (empty($rows)) {
            throw new \InvalidArgumentException('الملف فارغ — لا توجد صفوف.');
        }
        $headers = array_shift($rows);
        if (count($rows) > self::MAX_ROWS) {
            throw new \InvalidArgumentException('الملف يحتوي أكثر من '.self::MAX_ROWS.' صف — قسّمه إلى ملفات أصغر.');
        }
        return ['headers' => $headers, 'rows' => $rows];
    }

    /** قالب CSV جاهز (عناوين عربية + صفا مثال). */
    public static function sampleCsv(): string
    {
        $lines = [
            ['الاسم', 'البريد الإلكتروني', 'الرقم الجامعي', 'كلمة المرور'],
            ['أحمد محمد', 'ahmed.new@edugate.edu', '2025101', 'password123'],
            ['سارة علي', 'sara.new@edugate.edu', '2025102', ''],
        ];
        $out = "\xEF\xBB\xBF";
        foreach ($lines as $line) {
            $out .= implode(',', array_map(fn ($v) => '"'.str_replace('"', '""', $v).'"', $line))."\r\n";
        }
        return $out;
    }

    /** قالب xlsx جاهز (عناوين عربية + صفا مثال) — يُبنى كملف zip مباشرة. */
    public static function sampleXlsx(): string
    {
        $rows = [
            ['الاسم', 'البريد الإلكتروني', 'الرقم الجامعي', 'كلمة المرور'],
            ['أحمد محمد', 'ahmed.new@edugate.edu', '2025101', 'password123'],
            ['سارة علي', 'sara.new@edugate.edu', '2025102', ''],
        ];
        $sheetRows = '';
        $r = 1;
        foreach ($rows as $row) {
            $cells = '';
            $col = 'A';
            foreach ($row as $val) {
                $cells .= '<c r="'.$col.$r.'" t="inlineStr"><is><t>'.htmlspecialchars($val, ENT_XML1, 'UTF-8').'</t></is></c>';
                $col++;
            }
            $sheetRows .= '<row r="'.$r.'">'.$cells.'</row>';
            $r++;
        }
        $contentTypes = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/><Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/></Types>';
        $rels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>';
        $workbook = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets><sheet name="الطلاب" sheetId="1" r:id="rId1"/></sheets></workbook>';
        $wbRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/><Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>';
        $styles = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><fonts><font><sz val="11"/><name val="Calibri"/></font></fonts><fills><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill></fills><borders><border><left/><right/><top/><bottom/><diagonal/></border></borders><cellStyleXfs><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs><cellXfs><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/></cellXfs><cellStyles><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>';
        $sheet = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>'.$sheetRows.'</sheetData></worksheet>';

        $tmp = tempnam(sys_get_temp_dir(), 'edugate_xlsx_');
        $zip = new ZipArchive();
        $zip->open($tmp, ZipArchive::OVERWRITE);
        $zip->addFromString('[Content_Types].xml', $contentTypes);
        $zip->addFromString('_rels/.rels', $rels);
        $zip->addFromString('xl/workbook.xml', $workbook);
        $zip->addFromString('xl/_rels/workbook.xml.rels', $wbRels);
        $zip->addFromString('xl/worksheets/sheet1.xml', $sheet);
        $zip->addFromString('xl/styles.xml', $styles);
        $zip->close();
        $data = file_get_contents($tmp);
        unlink($tmp);
        return $data;
    }
}
