<?php

namespace App\Services\Hotel;

use ZipArchive;
use SimpleXMLElement;
use Exception;

class NativeXlsxParserService
{
    /**
     * Parse an XLSX file and return sheets with row data
     *
     * @param string $filePath
     * @param array $targetSheets Optional list of sheet names to parse
     * @return array [sheetName => [rows]]
     */
    public function parseXlsx(string $filePath, array $targetSheets = []): array
    {
        if (!file_exists($filePath)) {
            throw new Exception("File not found: {$filePath}");
        }

        $zip = new ZipArchive();
        if ($zip->open($filePath) !== true) {
            throw new Exception("Unable to open XLSX as ZIP archive: {$filePath}");
        }

        // 1. Read shared strings
        $sharedStrings = [];
        $sharedStringsXml = $zip->getFromName('xl/sharedStrings.xml');
        if ($sharedStringsXml !== false) {
            $xml = simplexml_load_string($sharedStringsXml);
            if ($xml) {
                foreach ($xml->si as $si) {
                    if (isset($si->t)) {
                        $sharedStrings[] = (string) $si->t;
                    } elseif (isset($si->r)) {
                        $text = '';
                        foreach ($si->r as $r) {
                            $text .= (string) $r->t;
                        }
                        $sharedStrings[] = $text;
                    } else {
                        $sharedStrings[] = '';
                    }
                }
            }
        }

        // 2. Read workbook to map sheet names to rId
        $sheetMap = [];
        $workbookXml = $zip->getFromName('xl/workbook.xml');
        if ($workbookXml !== false) {
            $wb = simplexml_load_string($workbookXml);
            if ($wb && isset($wb->sheets)) {
                foreach ($wb->sheets->sheet as $s) {
                    $sheetName = (string) $s['name'];
                    $rId = (string) $s->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships')['id'];
                    $sheetMap[$rId] = trim($sheetName);
                }
            }
        }

        // 3. Read workbook relationships to map rId to sheet XML path
        $relMap = [];
        $relsXml = $zip->getFromName('xl/_rels/workbook.xml.rels');
        if ($relsXml !== false) {
            $rels = simplexml_load_string($relsXml);
            if ($rels) {
                foreach ($rels->Relationship as $rel) {
                    $id = (string) $rel['Id'];
                    $target = (string) $rel['Target'];
                    $relMap[$id] = 'xl/' . ltrim($target, '/');
                }
            }
        }

        // 4. Parse sheets
        $result = [];
        foreach ($sheetMap as $rId => $sheetName) {
            if (!empty($targetSheets) && !in_array($sheetName, $targetSheets, true)) {
                continue;
            }

            $sheetFile = $relMap[$rId] ?? null;
            if (!$sheetFile) {
                continue;
            }

            $sheetXml = $zip->getFromName($sheetFile);
            if ($sheetXml === false) {
                continue;
            }

            $xml = simplexml_load_string($sheetXml);
            if (!$xml || !isset($xml->sheetData)) {
                continue;
            }

            $rows = [];
            foreach ($xml->sheetData->row as $row) {
                $rowNum = (int) $row['r'];
                $rowData = [];
                foreach ($row->c as $c) {
                    $ref = (string) $c['r'];
                    $col = preg_replace('/[0-9]/', '', $ref);
                    $type = (string) $c['t'];
                    $val = (string) $c->v;

                    if ($type === 's' && is_numeric($val)) {
                        $idx = (int) $val;
                        $val = $sharedStrings[$idx] ?? '';
                    } elseif ($type === 'b') {
                        $val = ($val === '1');
                    }

                    $rowData[$col] = $val;
                }
                if (!empty(array_filter($rowData))) {
                    $rows[$rowNum] = $rowData;
                }
            }

            $result[$sheetName] = $rows;
        }

        $zip->close();
        return $result;
    }

    /**
     * Convert Excel serial date to Y-m-d format without timezone shift
     * Rejects empty/zero/corrupt dates like 30-Dec-99 (1999-12-30) or year 5000.
     */
    public static function excelDateToDate($serial): ?string
    {
        if ($serial === null || $serial === '') {
            return null;
        }
        $str = trim((string) $serial);
        if (
            $str === '' ||
            $str === '0' ||
            $str === '0.0' ||
            $str === '-' ||
            stripos($str, '#') === 0 ||
            strcasecmp($str, '30-Dec-99') === 0 ||
            $str === '1999-12-30' ||
            $str === '1899-12-30'
        ) {
            return null;
        }

        $validateYear = function (?string $ymd): ?string {
            if (!$ymd || !preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $ymd, $m)) {
                return null;
            }
            $yr = (int) $m[1];
            if ($yr < 2024 || $yr > 2035) {
                return null;
            }
            return $ymd;
        };

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $str)) {
            return $validateYear($str);
        }

        // Valid Excel serial range for 2024..2035 is ~45292..49674
        if (is_numeric($str)) {
            $num = (float) $str;
            if ($num >= 45000 && $num <= 51500) {
                $days = (int) round($num);
                $timestamp = ($days - 25569) * 86400;
                return $validateYear(gmdate('Y-m-d', $timestamp));
            }
            return null;
        }

        // Handle string formats like "24-Jun-26", "2-Jul-26", "24-Jun-2026", "24/12/2026"
        $formats = ['j-M-y', 'd-M-y', 'j-M-Y', 'd-M-Y', 'd/m/Y', 'j/n/Y', 'Y-m-d'];
        foreach ($formats as $fmt) {
            $dt = \DateTime::createFromFormat('!' . $fmt, $str, new \DateTimeZone('UTC'));
            if ($dt !== false) {
                $valid = $validateYear($dt->format('Y-m-d'));
                if ($valid !== null) {
                    return $valid;
                }
            }
        }

        $parsed = strtotime($str);
        if ($parsed !== false) {
            return $validateYear(gmdate('Y-m-d', $parsed));
        }
        return null;
    }
}
