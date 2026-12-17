<?php

namespace App\Services;

use Symfony\Component\HttpFoundation\BinaryFileResponse;
use ZipArchive;

class ReportService
{
    public function excel(array $report, array $metadata): BinaryFileResponse
    {
        abort_unless(class_exists(ZipArchive::class), 503, 'Máy chủ cần bật PHP extension zip để xuất Excel.');
        $path = tempnam(config('filesystems.disks.local.root'), 'report-');
        abort_unless($path, 500, 'Không thể tạo báo cáo.');
        $archive = new ZipArchive;
        if ($archive->open($path, ZipArchive::OVERWRITE) !== true) {
            unlink($path);
            abort(500, 'Không thể mở tệp báo cáo.');
        }

        $office = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';
        $package = 'http://schemas.openxmlformats.org/package/2006/relationships';
        $spreadsheet = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';
        $archive->addFromString('_rels/.rels', '<Relationships xmlns="'.$package.'"><Relationship Id="rId1" Type="'.$office.'/officeDocument" Target="xl/workbook.xml"/></Relationships>');
        $archive->addFromString('[Content_Types].xml', '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/></Types>');
        $archive->addFromString('xl/workbook.xml', '<workbook xmlns="'.$spreadsheet.'" xmlns:r="'.$office.'"><sheets><sheet name="Báo cáo thai kỳ" sheetId="1" r:id="rId1"/></sheets></workbook>');
        $archive->addFromString('xl/_rels/workbook.xml.rels', '<Relationships xmlns="'.$package.'"><Relationship Id="rId1" Type="'.$office.'/worksheet" Target="worksheets/sheet1.xml"/></Relationships>');

        $sheet = '<worksheet xmlns="'.$spreadsheet.'"><cols><col min="1" max="2" width="27" customWidth="1"/><col min="3" max="4" width="46" customWidth="1"/></cols><sheetData>';
        foreach ($metadata as $field => $value) {
            $sheet .= $this->row([$field, $value]);
        }
        $sheet .= $this->row(['Mục', 'Ngày ghi nhận', 'Giá trị', 'Chi tiết']);
        foreach ($report as $title => $records) {
            foreach ($records as $record) {
                $sheet .= $this->row([$title, $record->day, $record->value, $record->details ?? '']);
            }
        }
        $archive->addFromString('xl/worksheets/sheet1.xml', $sheet.'</sheetData></worksheet>');
        if (! $archive->close()) {
            unlink($path);
            abort(500, 'Không thể ghi tệp báo cáo.');
        }

        return response()->download($path, 'momnest-bao-cao.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'private, no-store',
        ])->deleteFileAfterSend();
    }

    private function row(array $values): string
    {
        $cells = array_map(static function ($value) {
            $value = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', '', (string) $value);
            $text = htmlspecialchars($value ?? '', ENT_XML1 | ENT_SUBSTITUTE, 'UTF-8');

            return '<c t="inlineStr"><is><t xml:space="preserve">'.$text.'</t></is></c>';
        }, $values);

        return '<row>'.implode('', $cells).'</row>';
    }
}
