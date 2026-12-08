<?php

namespace App\Services;

use App\Models\LearningModule;
use RuntimeException;
use ZipArchive;

class ModuleRppDocxService
{
    /**
     * Hasilkan berkas OOXML (.docx) secara dinamis dari data LearningModule.
     */
    public function generateTempFile(LearningModule $module): string
    {
        $tempPath = tempnam(sys_get_temp_dir(), 'tegoh_rpp_') . '.docx';
        $zip = new ZipArchive();

        if ($zip->open($tempPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Gagal membuat arsip DOCX.');
        }

        $zip->addFromString('[Content_Types].xml', $this->contentTypesXml());
        $zip->addFromString('_rels/.rels', $this->rootRelsXml());
        $zip->addFromString('word/_rels/document.xml.rels', $this->documentRelsXml());
        $zip->addFromString('word/document.xml', $this->buildDocumentXml($module));
        $zip->close();

        return $tempPath;
    }

    private function buildDocumentXml(LearningModule $module): string
    {
        $body = [];
        $body[] = $this->paragraph('MODUL AJAR', true, 32, '000000', 'center');
        $body[] = $this->paragraph($module->title, true, 28, '000000', 'center');
        $body[] = $this->paragraph("{$module->subject_name} | {$module->grade_level} | {$module->duration_label}", false, 24, '000000', 'center');
        $body[] = $this->paragraph('');

        $body[] = $this->paragraph('I. IDENTITAS MODUL', true, 24, '000000');
        $body[] = $this->table([
            ['Mata Pelajaran', $module->subject_name],
            ['Jenjang / Fase', $module->grade_level],
            ['Elemen', (string) ($module->element_name ?? '-')],
            ['Model Pembelajaran', $module->learning_model],
            ['Alokasi Waktu', $module->duration_label],
            ['Batas Ketuntasan', (string) $module->passing_score],
        ]);
        $body[] = $this->paragraph('');

        $body[] = $this->paragraph('II. CAPAIAN & TUJUAN PEMBELAJARAN (ABCD)', true, 24, '000000');
        if (!empty($module->capaian_pembelajaran)) {
            $body[] = $this->paragraph($module->capaian_pembelajaran, false, 24, '000000');
        }

        $objRows = [['Kode', 'Level', 'Rumusan Tujuan Pembelajaran']];
        foreach ($module->objectives ?? [] as $obj) {
            $text = sprintf(
                '%s, %s mampu %s (%s).',
                $obj['condition'] ?? '',
                mb_strtolower((string) ($obj['audience'] ?? 'peserta didik')),
                mb_strtolower((string) ($obj['behavior'] ?? '')),
                $obj['degree'] ?? ''
            );
            $objRows[] = [$obj['code'] ?? '-', $obj['level'] ?? '-', $text];
        }
        $body[] = $this->table($objRows);
        $body[] = $this->paragraph('');

        $body[] = $this->paragraph('III. LANGKAH PEMBELAJARAN', true, 24, '000000');
        foreach ($module->lesson_plan['meetings'] ?? [] as $meeting) {
            $mTitle = sprintf('Pertemuan %s: %s (%s)', $meeting['number'] ?? '-', $meeting['title'] ?? '', $meeting['duration'] ?? '');
            $body[] = $this->paragraph($mTitle, true, 24, '000000');
            $stepRows = [['Tahap', 'Kegiatan Pembelajaran']];
            foreach ($meeting['steps'] ?? [] as $step) {
                $stepRows[] = [$step['phase'] ?? '-', $step['activity'] ?? '-'];
            }
            $body[] = $this->table($stepRows);
            $body[] = $this->paragraph('');
        }

        $bodyXml = implode('', $body);

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">'
            . '<w:body>'
            . $bodyXml
            . '<w:sectPr><w:pgSz w:w="11906" w:h="16838"/><w:pgMar w:top="1134" w:right="1134" w:bottom="1134" w:left="1134"/></w:sectPr>'
            . '</w:body>'
            . '</w:document>';
    }

    private function paragraph(string $text, bool $bold = false, int $halfPoints = 24, string $color = '000000', string $align = 'left'): string
    {
        $escaped = htmlspecialchars($text, ENT_XML1 | ENT_QUOTES, 'UTF-8');
        $jc = $align === 'center' ? '<w:jc w:val="center"/>' : '';
        $b = $bold ? '<w:b/>' : '';
        $fonts = '<w:rFonts w:ascii="Times New Roman" w:hAnsi="Times New Roman" w:cs="Times New Roman" w:eastAsia="Times New Roman"/>';
        $rPr = "<w:rPr>{$fonts}{$b}<w:color w:val=\"{$color}\"/><w:sz w:val=\"{$halfPoints}\"/><w:szCs w:val=\"{$halfPoints}\"/></w:rPr>";

        return "<w:p><w:pPr>{$jc}<w:spacing w:after=\"100\"/></w:pPr><w:r>{$rPr}<w:t xml:space=\"preserve\">{$escaped}</w:t></w:r></w:p>";
    }

    private function table(array $rows): string
    {
        $borders = '<w:tblBorders>'
            . '<w:top w:val="single" w:sz="6" w:space="0" w:color="000000"/>'
            . '<w:left w:val="single" w:sz="6" w:space="0" w:color="000000"/>'
            . '<w:bottom w:val="single" w:sz="6" w:space="0" w:color="000000"/>'
            . '<w:right w:val="single" w:sz="6" w:space="0" w:color="000000"/>'
            . '<w:insideH w:val="single" w:sz="4" w:space="0" w:color="000000"/>'
            . '<w:insideV w:val="single" w:sz="4" w:space="0" w:color="000000"/>'
            . '</w:tblBorders>';

        $trXml = '';
        foreach ($rows as $rowIdx => $cells) {
            $tcXml = '';
            $isHeader = ($rowIdx === 0 && count($cells) > 1);
            foreach ($cells as $cellText) {
                $shd = $isHeader ? '<w:shd w:val="clear" w:color="auto" w:fill="E8E2F0"/>' : '';
                $p = $this->paragraph((string) $cellText, $isHeader, 22, '000000');
                $tcXml .= "<w:tc><w:tcPr>{$shd}<w:tcMar><w:top w:w=\"80\" w:type=\"dxa\"/><w:bottom w:w=\"80\" w:type=\"dxa\"/><w:left w:w=\"120\" w:type=\"dxa\"/><w:right w:w=\"120\" w:type=\"dxa\"/></w:tcMar></w:tcPr>{$p}</w:tc>";
            }
            $trXml .= "<w:tr>{$tcXml}</w:tr>";
        }

        return "<w:tbl><w:tblPr><w:tblW w:w=\"9638\" w:type=\"dxa\"/>{$borders}</w:tblPr>{$trXml}</w:tbl>";
    }

    private function contentTypesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/>'
            . '</Types>';
    }

    private function rootRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/>'
            . '</Relationships>';
    }

    private function documentRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"/>';
    }
}
