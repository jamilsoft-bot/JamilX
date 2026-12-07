<?php

/**
 * Lightweight PDF document builder.
 *
 * Coordinates are measured in PDF points (1/72 inch) from the top-left
 * corner of each page. Text y-coordinates refer to the text baseline.
 */
class JX_PDF
{
    private $pages = [];
    private $currentPage = -1;
    private $font = 'Helvetica';
    private $fontSize = 12;
    private $textColor = [0, 0, 0];
    private $pageWidth = 595.28;
    private $pageHeight = 841.89;

    private $pageSizes = [
        'A3' => [841.89, 1190.55],
        'A4' => [595.28, 841.89],
        'A5' => [419.53, 595.28],
        'LETTER' => [612, 792],
        'LEGAL' => [612, 1008]
    ];

    private $fonts = [
        'Helvetica', 'Helvetica-Bold', 'Helvetica-Oblique',
        'Helvetica-BoldOblique', 'Times-Roman', 'Times-Bold',
        'Times-Italic', 'Times-BoldItalic', 'Courier', 'Courier-Bold',
        'Courier-Oblique', 'Courier-BoldOblique'
    ];

    public function __construct($size = 'A4', $orientation = 'portrait')
    {
        $this->addPage($size, $orientation);
    }

    public function addPage($size = null, $orientation = null)
    {
        if ($size === null) {
            $width = $this->pageWidth;
            $height = $this->pageHeight;
            if ($orientation === null) {
                $orientation = $width > $height ? 'landscape' : 'portrait';
            }
        } elseif (is_array($size) && count($size) === 2) {
            $width = (float) $size[0];
            $height = (float) $size[1];
        } else {
            $key = strtoupper((string) $size);
            if (!isset($this->pageSizes[$key])) {
                throw new InvalidArgumentException('Unsupported page size: ' . $size);
            }
            list($width, $height) = $this->pageSizes[$key];
        }

        $orientation = strtolower($orientation === null ? 'portrait' : $orientation);
        if (!in_array($orientation, ['portrait', 'landscape'], true)) {
            throw new InvalidArgumentException('Orientation must be portrait or landscape.');
        }

        if (($orientation === 'landscape' && $height > $width) ||
            ($orientation === 'portrait' && $width > $height)) {
            $swap = $width;
            $width = $height;
            $height = $swap;
        }

        if ($width <= 0 || $height <= 0) {
            throw new InvalidArgumentException('Page dimensions must be positive.');
        }

        $this->pageWidth = $width;
        $this->pageHeight = $height;
        $this->pages[] = [
            'width' => $width,
            'height' => $height,
            'commands' => []
        ];
        $this->currentPage = count($this->pages) - 1;
        return $this;
    }

    public function setFont($font = 'Helvetica', $size = 12)
    {
        if (!in_array($font, $this->fonts, true)) {
            throw new InvalidArgumentException('Unsupported built-in PDF font: ' . $font);
        }
        if (!is_numeric($size) || $size <= 0 || $size > 500) {
            throw new InvalidArgumentException('Font size must be between 0 and 500.');
        }
        $this->font = $font;
        $this->fontSize = (float) $size;
        return $this;
    }

    public function setTextColor($red, $green, $blue)
    {
        $values = [$red, $green, $blue];
        foreach ($values as $value) {
            if (!is_numeric($value) || $value < 0 || $value > 1) {
                throw new InvalidArgumentException('RGB color values must be between 0 and 1.');
            }
        }
        $this->textColor = array_map('floatval', $values);
        return $this;
    }

    public function text($x, $y, $text)
    {
        $this->assertPage();
        $text = $this->encodeText((string) $text);
        $escaped = str_replace(
            ["\\", '(', ')', "\r", "\n"],
            ["\\\\", '\\(', '\\)', '', ' '],
            $text
        );
        $page = &$this->pages[$this->currentPage];
        $baseline = $page['height'] - (float) $y;
        list($r, $g, $b) = $this->textColor;
        $fontResource = array_search($this->font, $this->fonts, true) + 1;
        $page['commands'][] = sprintf(
            "BT /F%d %.3F Tf %.4F %.4F %.4F rg 1 0 0 1 %.3F %.3F Tm (%s) Tj ET",
            $fontResource, $this->fontSize, $r, $g, $b, (float) $x, $baseline, $escaped
        );
        return $this;
    }

    public function line($x1, $y1, $x2, $y2, $width = 1)
    {
        $this->assertPage();
        if (!is_numeric($width) || $width < 0) {
            throw new InvalidArgumentException('Line width must be non-negative.');
        }
        $page = &$this->pages[$this->currentPage];
        $page['commands'][] = sprintf(
            "%.3F w %.3F %.3F m %.3F %.3F l S",
            $width, (float) $x1, $page['height'] - (float) $y1,
            (float) $x2, $page['height'] - (float) $y2
        );
        return $this;
    }

    public function rect($x, $y, $width, $height, $style = 'S')
    {
        $this->assertPage();
        if (!in_array($style, ['S', 'f', 'B'], true)) {
            throw new InvalidArgumentException('Rectangle style must be S, f, or B.');
        }
        if ($width < 0 || $height < 0) {
            throw new InvalidArgumentException('Rectangle dimensions must be non-negative.');
        }
        $page = &$this->pages[$this->currentPage];
        $page['commands'][] = sprintf(
            "%.3F %.3F %.3F %.3F re %s",
            (float) $x, $page['height'] - (float) $y - (float) $height,
            (float) $width, (float) $height, $style
        );
        return $this;
    }

    public function getPageCount()
    {
        return count($this->pages);
    }

    public function output($filename = 'document.pdf', $destination = 'D')
    {
        $pdf = $this->render();
        $destination = strtoupper($destination);

        if ($destination === 'S') {
            return $pdf;
        }

        if ($destination === 'F') {
            if (file_put_contents($filename, $pdf) === false) {
                throw new RuntimeException('Unable to write PDF file: ' . $filename);
            }
            return $filename;
        }

        if ($destination !== 'D' && $destination !== 'I') {
            throw new InvalidArgumentException('Destination must be D, I, F, or S.');
        }

        if (headers_sent()) {
            throw new RuntimeException('Cannot send PDF: HTTP headers have already been sent.');
        }

        header('Content-Type: application/pdf');
        header('Content-Length: ' . strlen($pdf));
        header('Content-Disposition: ' . ($destination === 'D' ? 'attachment' : 'inline') .
            '; filename="' . basename($filename) . '"');
        echo $pdf;
        return true;
    }

    public function render()
    {
        if (count($this->pages) === 0) {
            throw new LogicException('A PDF document must contain at least one page.');
        }
        return JX_PDFWriter::write($this->pages);
    }

    private function assertPage()
    {
        if ($this->currentPage < 0 || !isset($this->pages[$this->currentPage])) {
            throw new LogicException('Add a page before drawing content.');
        }
    }

    private function encodeText($text)
    {
        if (preg_match('/^[\x00-\x7F]*$/', $text)) {
            return $text;
        }
        if (function_exists('iconv')) {
            $converted = @iconv('UTF-8', 'Windows-1252//TRANSLIT', $text);
            if ($converted !== false) {
                return $converted;
            }
        }
        throw new RuntimeException(
            'This built-in font supports ASCII/Windows-1252 text. Install or enable iconv, or use ASCII text.'
        );
    }
}
