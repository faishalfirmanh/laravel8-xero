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
     */
    public static function excelDateToDate($serial): ?string
    {
        if (empty($serial)) {
            return null;
        }
        $str = trim((string) $serial);
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $str)) {
            return $str;
        }
        if (is_numeric($str) && (float)$str > 30000 && (float)$str < 70000) {
            $days = (int) round((float) $str);
            $timestamp = ($days - 25569) * 86400;
            return gmdate('Y-m-d', $timestamp);
        }

        // Handle string formats like "24-Jun-26", "2-Jul-26", "24-Jun-2026", "24/12/2026"
        $formats = ['j-M-y', 'd-M-y', 'j-M-Y', 'd-M-Y', 'd/m/Y', 'j/n/Y', 'Y-m-d'];
        foreach ($formats as $fmt) {
            $dt = \DateTime::createFromFormat($fmt, $str, new \DateTimeZone('UTC'));
            if ($dt !== false) {
                return $dt->format('Y-m-d');
            }
        }

        $parsed = strtotime($str);
        if ($parsed !== false) {
            return gmdate('Y-m-d', $parsed);
        }
        return null;
    }
}
