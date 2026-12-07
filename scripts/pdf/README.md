# JX PDF

A dependency-free PHP PDF creation extension for JamilX. It creates PDF 1.4 documents using native PHP code; it does not require Composer, a database, or an external PDF package.

## Automatic loading in JamilX

The script extension loader discovers this entry point automatically:

`scripts/pdf/pdf.php`

The entry point loads the implementation classes:

- `JX_PDF` — document API.
- `JX_PDFWriter` — PDF object and cross-reference serializer.

The extension is independent of JamilX framework classes. It can also be included directly by a standalone PHP application.

## Quick start

```php
$pdf = new JX_PDF('A4', 'portrait');

$pdf->setFont('Helvetica-Bold', 20);
$pdf->text(40, 55, 'Hello from JamilX');

$pdf->setFont('Helvetica', 12);
$pdf->text(40, 80, 'This PDF was generated without a third-party library.');

$pdf->line(40, 95, 555, 95, 1);
$pdf->rect(40, 115, 200, 70, 'S');

$pdf->addPage('A4', 'landscape');
$pdf->setFont('Helvetica', 14);
$pdf->text(40, 50, 'Second page');

$pdf->output('example.pdf', 'D');
```

## API

- `new JX_PDF($size = 'A4', $orientation = 'portrait')`
- `addPage($size = null, $orientation = null)`
- `setFont($font = 'Helvetica', $size = 12)`
- `setTextColor($red, $green, $blue)` — RGB values from 0 to 1.
- `text($x, $y, $text)` — y is the text baseline from the top edge.
- `line($x1, $y1, $x2, $y2, $width = 1)`
- `rect($x, $y, $width, $height, $style = 'S')` — S=stroke, f=fill, B=stroke and fill.
- `getPageCount()`
- `render()` — return PDF bytes.
- `output($filename, $destination)` — D=download, I=inline, F=save to file, S=return bytes.

Supported page sizes: A3, A4, A5, Letter, Legal, or a custom [width, height] array in points. Supported built-in fonts are the standard PDF Type 1 fonts: Helvetica, Times, and Courier families.

## Text encoding

The built-in fonts support ASCII and Windows-1252 text. UTF-8 text outside ASCII is converted to Windows-1252 when PHP's `iconv` extension is available. This is not full Unicode font embedding or shaping. Full Unicode support is a future feature requiring embedded fonts and character maps.

## Current scope

This initial version creates new PDFs with text, lines, rectangles, multiple pages, basic colour, and standard fonts. It does not yet read or merge existing PDFs, embed images or custom fonts, create tables automatically, encrypt documents, or provide advanced Unicode support.

No runtime verification against a PHP interpreter or external PDF validator has been performed as part of this deployment.
