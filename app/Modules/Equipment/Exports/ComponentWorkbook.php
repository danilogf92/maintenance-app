<?php

namespace App\Modules\Equipment\Exports;

use App\Modules\Equipment\Models\EquipmentComponent;
use App\Modules\Equipment\Import\EquipmentComponentPhoto;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Symfony\Component\Process\Process;
use XMLWriter;
use ZipArchive;

class ComponentWorkbook
{
    public const MIME = 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';

    public function write(string $path, iterable $components): void
    {
        $zip = new ZipArchive;
        if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('No se pudo crear el archivo Excel.');
        }

        try {
            $anchors = [];
            $images = [];
            $sheet = $this->sheet($zip, $components, $anchors, $images);
            $parts = [
                '[Content_Types].xml' => '<?xml version="1.0" encoding="UTF-8"?>'
                    .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
                    .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
                    .'<Default Extension="xml" ContentType="application/xml"/>'
                    .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
                    .'<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
                    .'<Default Extension="jpeg" ContentType="image/jpeg"/>'
                    .'<Default Extension="png" ContentType="image/png"/>'
                    .'<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
                    .($anchors ? '<Override PartName="/xl/drawings/drawing1.xml" ContentType="application/vnd.openxmlformats-officedocument.drawing+xml"/>' : '')
                    .'</Types>',
                '_rels/.rels' => '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
                    .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
                    .'</Relationships>',
                'xl/workbook.xml' => '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" '
                    .'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
                    .'<bookViews><workbookView/></bookViews><sheets><sheet name="Componentes" sheetId="1" r:id="rId1"/></sheets></workbook>',
                'xl/_rels/workbook.xml.rels' => '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
                    .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
                    .'<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
                    .'</Relationships>',
                'xl/styles.xml' => $this->styles(),
                'xl/worksheets/sheet1.xml' => $sheet,
            ];
            if ($anchors) {
                $parts['xl/worksheets/_rels/sheet1.xml.rels'] = $this->relationships(['drawing' => '../drawings/drawing1.xml'], 'drawing');
                $parts['xl/drawings/_rels/drawing1.xml.rels'] = $this->relationships($images, 'image');
                $parts['xl/drawings/drawing1.xml'] = '<xdr:wsDr xmlns:xdr="http://schemas.openxmlformats.org/drawingml/2006/spreadsheetDrawing" '
                    .'xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
                    .implode('', $anchors).'</xdr:wsDr>';
            }
            foreach ($parts as $name => $contents) {
                if (!$zip->addFromString($name, $contents)) {
                    throw new RuntimeException('No se pudo escribir el archivo Excel.');
                }
            }
        } finally {
            if (!$zip->close()) {
                throw new RuntimeException('No se pudo finalizar el archivo Excel.');
            }
        }
    }

    private function sheet(ZipArchive $zip, iterable $components, array &$anchors, array &$images): string
    {
        $xml = new XMLWriter;
        $xml->openMemory();
        $xml->startDocument('1.0', 'UTF-8');
        $xml->startElement('worksheet');
        $xml->writeAttribute('xmlns', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
        $xml->writeAttribute('xmlns:r', 'http://schemas.openxmlformats.org/officeDocument/2006/relationships');
        $xml->writeRaw('<sheetViews><sheetView workbookViewId="0"><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>');
        $xml->startElement('cols');
        foreach ([14, 21, 32, 48, 26, 22, 24] as $index => $width) {
            $xml->startElement('col');
            $xml->writeAttribute('min', (string) ($index + 1));
            $xml->writeAttribute('max', (string) ($index + 1));
            $xml->writeAttribute('width', (string) $width);
            $xml->writeAttribute('customWidth', '1');
            $xml->endElement();
        }
        $xml->endElement();
        $xml->startElement('sheetData');
        $this->row($xml, 1, EquipmentComponent::TABLE_COLUMNS, 30, 1);
        $line = 1;
        foreach ($components as $component) {
            $line++;
            $values = $component->tableValues();
            $photos = $component->import_photos ?? [];
            $values[6] = '';
            $count = 0;
            $unavailable = 0;
            foreach ($photos as $hash => $photo) {
                $image = $this->addPhoto($zip, $component, (string) $hash, $images);
                if ($image === null) {
                    $unavailable++;
                    continue;
                }
                [$relationship, $width, $height] = $image;
                $anchors[] = $this->anchor(count($anchors) + 1, $relationship, $line, $count++, $width, $height);
            }
            if ($unavailable) {
                $values[6] = $unavailable === 1 ? '1 foto no disponible' : $unavailable.' fotos no disponibles';
            }
            $this->row($xml, $line, $values, max(36, $count * 72 + ($count ? 6 : 0) + ($unavailable && $count ? 18 : 0)), $line % 2 === 0 ? 2 : 3);
        }
        $xml->endElement();
        $xml->startElement('autoFilter');
        $xml->writeAttribute('ref', 'A1:G'.$line);
        $xml->endElement();
        if ($anchors) {
            $xml->writeRaw('<drawing r:id="rId1"/>');
        }
        $xml->endElement();

        return $xml->outputMemory();
    }

    private function row(XMLWriter $xml, int $line, array $values, int $height, int $style): void
    {
        $xml->startElement('row');
        $xml->writeAttribute('r', (string) $line);
        $xml->writeAttribute('ht', (string) $height);
        $xml->writeAttribute('customHeight', '1');
        foreach ($values as $column => $value) {
            $text = preg_replace('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', '', (string) $value) ?? '';
            $xml->startElement('c');
            $xml->writeAttribute('r', chr(65 + $column).$line);
            // Text cells preserve serial numbers and prevent source values becoming formulas.
            $xml->writeAttribute('s', (string) ($column === 6 && $style > 1 ? $style + 2 : $style));
            $xml->writeAttribute('t', 'inlineStr');
            $xml->startElement('is');
            $xml->startElement('t');
            $xml->writeAttribute('xml:space', 'preserve');
            $xml->text(mb_substr($text, 0, 32767));
            $xml->endElement();
            $xml->endElement();
            $xml->endElement();
        }
        $xml->endElement();
    }

    private function addPhoto(ZipArchive $zip, EquipmentComponent $component, string $hash, array &$images): ?array
    {
        if (!preg_match('/^[1-9][0-9]{0,19}$/D', (string) $component->source_id) || !preg_match('/^[a-f0-9]{64}$/D', $hash)) {
            return null;
        }
        $disk = Storage::disk('local');
        $source = $disk->path(EquipmentComponentPhoto::path($component->source_id, $hash));
        if (!is_readable($source)) {
            return null;
        }

        $preview = tempnam(sys_get_temp_dir(), 'excel-photo-');
        if ($preview === false) {
            throw new RuntimeException('No se pudo preparar la foto para Excel.');
        }
        try {
            $process = new Process(['python3', base_path('scripts/service-photo-preview.py'), $source, $preview, '320', '240']);
            $process->setTimeout(10);
            try {
                $process->run();
            } catch (\Symfony\Component\Process\Exception\RuntimeException) {
                return null;
            }
            if (!$process->isSuccessful() || !($size = getimagesize($preview))) {
                return null;
            }
            $relationship = count($images) + 1;
            $filename = 'image'.$relationship.'.jpeg';
            $bytes = file_get_contents($preview);
            if ($bytes === false || !$zip->addFromString('xl/media/'.$filename, $bytes)) {
                throw new RuntimeException('No se pudo insertar la foto en Excel.');
            }
            $images[$relationship] = '../media/'.$filename;
            $scale = min(144 / $size[0], 84 / $size[1]);

            return [$relationship, (int) round($size[0] * $scale), (int) round($size[1] * $scale)];
        } finally {
            unlink($preview);
            if (is_file($preview.'.part')) {
                unlink($preview.'.part');
            }
        }
    }

    private function anchor(int $id, int $relationship, int $line, int $offset, int $width, int $height): string
    {
        $row = $line - 1;
        $left = 8 * 9525;
        $top = (6 + $offset * 96) * 9525;
        $right = $left + $width * 9525;
        $bottom = $top + $height * 9525;

        return '<xdr:twoCellAnchor editAs="oneCell"><xdr:from><xdr:col>6</xdr:col><xdr:colOff>'.$left
            .'</xdr:colOff><xdr:row>'.$row.'</xdr:row><xdr:rowOff>'.$top.'</xdr:rowOff></xdr:from>'
            .'<xdr:to><xdr:col>6</xdr:col><xdr:colOff>'.$right.'</xdr:colOff><xdr:row>'.$row
            .'</xdr:row><xdr:rowOff>'.$bottom.'</xdr:rowOff></xdr:to>'
            .'<xdr:pic><xdr:nvPicPr><xdr:cNvPr id="'.$id.'" name="Foto '.$id.'"/><xdr:cNvPicPr/></xdr:nvPicPr>'
            .'<xdr:blipFill><a:blip r:embed="rId'.$relationship.'"/><a:stretch><a:fillRect/></a:stretch></xdr:blipFill>'
            .'<xdr:spPr><a:prstGeom prst="rect"><a:avLst/></a:prstGeom></xdr:spPr></xdr:pic><xdr:clientData/></xdr:twoCellAnchor>';
    }

    private function relationships(array $targets, string $type): string
    {
        $xml = '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">';
        foreach (array_values($targets) as $index => $target) {
            $xml .= '<Relationship Id="rId'.($index + 1).'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/'
                .$type.'" Target="'.$target.'"/>';
        }

        return $xml.'</Relationships>';
    }

    private function styles(): string
    {
        return <<<'XML'
<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">
 <fonts count="2"><font><sz val="11"/><color rgb="FF172B3A"/><name val="Calibri"/></font><font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font></fonts>
 <fills count="4"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill><fill><patternFill patternType="solid"><fgColor rgb="FF16614F"/></patternFill></fill><fill><patternFill patternType="solid"><fgColor rgb="FFEFF5F3"/></patternFill></fill></fills>
 <borders count="2"><border><left/><right/><top/><bottom/><diagonal/></border><border><left/><right/><top/><bottom style="thin"><color rgb="FFD6DFE3"/></bottom><diagonal/></border></borders>
 <cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>
 <cellXfs count="6">
  <xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>
  <xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1" applyAlignment="1"><alignment vertical="center" wrapText="1"/></xf>
  <xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment vertical="center" wrapText="1"/></xf>
  <xf numFmtId="0" fontId="0" fillId="3" borderId="1" xfId="0" applyFill="1" applyBorder="1" applyAlignment="1"><alignment vertical="center" wrapText="1"/></xf>
  <xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment vertical="bottom" wrapText="1"/></xf>
  <xf numFmtId="0" fontId="0" fillId="3" borderId="1" xfId="0" applyFill="1" applyBorder="1" applyAlignment="1"><alignment vertical="bottom" wrapText="1"/></xf>
 </cellXfs>
 <cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>
</styleSheet>
XML;
    }
}
