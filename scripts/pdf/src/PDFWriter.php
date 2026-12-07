<?php

/**
 * Serializes JX_PDF page data into a PDF 1.4 file.
 */
class JX_PDFWriter
{
    private static $fonts = [
        'Helvetica', 'Helvetica-Bold', 'Helvetica-Oblique',
        'Helvetica-BoldOblique', 'Times-Roman', 'Times-Bold',
        'Times-Italic', 'Times-BoldItalic', 'Courier', 'Courier-Bold',
        'Courier-Oblique', 'Courier-BoldOblique'
    ];

    public static function write(array $pages)
    {
        $objects = [];
        $pageObjectIds = [];
        $fontObjectIds = [];
        $nextObjectId = 3;

        $objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $objects[2] = null;

        foreach (self::$fonts as $index => $fontName) {
            $fontObjectId = $nextObjectId++;
            $fontObjectIds[$index + 1] = $fontObjectId;
            $objects[$fontObjectId] = '<< /Type /Font /Subtype /Type1 /BaseFont /' .
                $fontName . ' /Encoding /WinAnsiEncoding >>';
        }

        foreach ($pages as $page) {
            $contentObjectId = $nextObjectId++;
            $pageObjectId = $nextObjectId++;
            $stream = implode("\n", $page['commands']) . "\n";
            $objects[$contentObjectId] =
                "<< /Length " . strlen($stream) . " >>\nstream\n" .
                $stream . "endstream";

            $fontResources = [];
            foreach ($fontObjectIds as $resourceNumber => $objectId) {
                $fontResources[] = '/F' . $resourceNumber . ' ' . $objectId . ' 0 R';
            }

            $objects[$pageObjectId] = sprintf(
                '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 %.3F %.3F] ' .
                '/Resources << /Font << %s >> >> /Contents %d 0 R >>',
                $page['width'], $page['height'], implode(' ', $fontResources), $contentObjectId
            );
            $pageObjectIds[] = $pageObjectId;
        }

        $kids = [];
        foreach ($pageObjectIds as $id) {
            $kids[] = $id . ' 0 R';
        }
        $objects[2] = '<< /Type /Pages /Kids [' . implode(' ', $kids) .
            '] /Count ' . count($pageObjectIds) . ' >>';

        ksort($objects);
        $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $offsets = [];

        foreach ($objects as $id => $body) {
            $offsets[$id] = strlen($pdf);
            $pdf .= $id . " 0 obj\n" . $body . "\nendobj\n";
        }

        $xrefOffset = strlen($pdf);
        $maxObjectId = max(array_keys($objects));
        $pdf .= "xref\n0 " . ($maxObjectId + 1) . "\n";
        $pdf .= "0000000000 65535 f \n";

        for ($id = 1; $id <= $maxObjectId; $id++) {
            $pdf .= isset($offsets[$id])
                ? sprintf("%010d 00000 n \n", $offsets[$id])
                : "0000000000 00000 f \n";
        }

        $pdf .= "trailer\n<< /Size " . ($maxObjectId + 1) . " /Root 1 0 R >>\n";
        $pdf .= "startxref\n" . $xrefOffset . "\n%%EOF";
        return $pdf;
    }
}
