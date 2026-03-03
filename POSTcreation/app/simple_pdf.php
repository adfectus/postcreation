<?php

/**
 * SimplePDF (WinAnsi) - Minimal PDF generator with reliable accents (CP1252) for French.
 * Limitations: no images; basic text, lines, rectangles.
 */
class SimplePDF {
    private $objects = [];
    private $pages = [];
    private $current = [];
    private $fontObjectId;
    private $pageWidth;
    private $pageHeight;
    /** @var int Current font size used when text() is called without an explicit size */
    private $currentFontSize = 11;

    public function __construct(string $page = 'A4') {
        // A4 in points
        $this->pageWidth = 595.28;
        $this->pageHeight = 841.89;
        $this->objects = [];
        $this->pages = [];
        $this->current = [];

        // Font object with WinAnsiEncoding (fix accents)
        $this->fontObjectId = $this->newObject("<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>");

        // Default font size
        $this->currentFontSize = 11;
    }

    /**
     * Compatibility API: many templates call setFont(size) and then call text() with 3 args.
     */
    public function setFont(int $size): void {
        $this->currentFontSize = max(6, min(48, (int)$size));
    }

    private function newObject(string $content): int {
        $this->objects[] = $content;
        return count($this->objects); // 1-based
    }

    public function addPage(): void {
        if (!empty($this->current)) {
            $this->pages[] = $this->current;
        }
        $this->current = [];
    }

    private function ensurePage(): void {
        if (empty($this->pages) && empty($this->current)) {
            $this->addPage();
        } elseif (empty($this->current)) {
            // current is empty but pages exists; ok
        }
    }

    public function text(float $x, float $y, string $text, ?int $size = null): void {
        $this->ensurePage();
        if ($size === null) {
            $size = $this->currentFontSize;
        }
        $t = $this->encodeText($text);
        $this->current[] = sprintf("BT /F1 %d Tf %.2f %.2f Td (%s) Tj ET", $size, $x, $y, $t);
    }

    public function multiText(float $x, float $y, float $w, string $text, int $size = 11, float $leading = 14): float {
        $this->ensurePage();
        $lines = $this->wrapText($text, $w, $size);
        $yy = $y;
        foreach ($lines as $line) {
            $this->text($x, $yy, $line, $size);
            $yy -= $leading;
        }
        return $yy;
    }

    /**
     * Backward-compatible helper used by existing PDF templates.
     * Prints wrapped text starting at (x,y) and flowing downward by lineHeight.
     * Returns the resulting y position after printing.
     */
    public function textWrap(float $x, float $y, float $w, float $lineHeight, string $text, int $size = 11): float {
        return $this->multiText($x, $y, $w, $text, $size, $lineHeight);
    }

    public function line(float $x1, float $y1, float $x2, float $y2): void {
        $this->ensurePage();
        $this->current[] = sprintf("%.2f %.2f m %.2f %.2f l S", $x1, $y1, $x2, $y2);
    }

    public function rect(float $x, float $y, float $w, float $h, bool $fill = false): void {
        $this->ensurePage();
        $this->current[] = sprintf("%.2f %.2f %.2f %.2f re %s", $x, $y, $w, $h, $fill ? 'f' : 'S');
    }

    public function setGray(float $g): void {
        $this->ensurePage();
        $g = max(0.0, min(1.0, $g));
        $this->current[] = sprintf("%.3f g %.3f G", $g, $g);
    }


    public function setRGB(float $r, float $g, float $b): void {
        $this->ensurePage();
        $r = max(0.0, min(1.0, $r));
        $g = max(0.0, min(1.0, $g));
        $b = max(0.0, min(1.0, $b));
        // Set both fill (rg) and stroke (RG)
        $this->current[] = sprintf("%.3f %.3f %.3f rg %.3f %.3f %.3f RG", $r, $g, $b, $r, $g, $b);
    }

    public function setLineWidth(float $w): void {
        $this->ensurePage();
        $w = max(0.1, min(10.0, $w));
        $this->current[] = sprintf("%.2f w", $w);
    }

    public function setDash(?float $on = null, ?float $off = null): void {
        $this->ensurePage();
        if ($on === null || $off === null) {
            $this->current[] = "[] 0 d";
            return;
        }
        $on = max(0.0, min(50.0, $on));
        $off = max(0.0, min(50.0, $off));
        $this->current[] = sprintf("[%.2f %.2f] 0 d", $on, $off);
    }


    public function output(string $filename = 'document.pdf'): void {
        // push last page
        if (!empty($this->current)) {
            $this->pages[] = $this->current;
            $this->current = [];
        }

        $pageObjects = [];
        $contentObjects = [];

        foreach ($this->pages as $pageContent) {
            $stream = implode("\n", $pageContent);
            $contentObjId = $this->newObject("<< /Length " . strlen($stream) . " >>\nstream\n" . $stream . "\nendstream");
            $contentObjects[] = $contentObjId;

            $pageObj = "<< /Type /Page /Parent 0 0 R /MediaBox [0 0 {$this->pageWidth} {$this->pageHeight}] ";
            $pageObj .= "/Resources << /Font << /F1 {$this->fontObjectId} 0 R >> >> ";
            $pageObj .= "/Contents {$contentObjId} 0 R >>";
            $pageObjId = $this->newObject($pageObj);
            $pageObjects[] = $pageObjId;
        }

        // Pages object
        $kids = implode(' ', array_map(fn($id) => "$id 0 R", $pageObjects));
        $pagesObjId = $this->newObject("<< /Type /Pages /Kids [ $kids ] /Count " . count($pageObjects) . " >>");

        // Fix Parent references in page objects
        foreach ($pageObjects as $pid) {
            $this->objects[$pid-1] = str_replace('/Parent 0 0 R', "/Parent {$pagesObjId} 0 R", $this->objects[$pid-1]);
        }

        // Catalog
        $catalogObjId = $this->newObject("<< /Type /Catalog /Pages {$pagesObjId} 0 R >>");

        // Build file
        $pdf = "%PDF-1.4\n";
        $offsets = [0];
        for ($i = 0; $i < count($this->objects); $i++) {
            $offsets[] = strlen($pdf);
            $objNum = $i + 1;
            $pdf .= "$objNum 0 obj\n" . $this->objects[$i] . "\nendobj\n";
        }

        $xrefPos = strlen($pdf);
        $pdf .= "xref\n0 " . (count($this->objects) + 1) . "\n";
        $pdf .= "0000000000 65535 f \n";
        for ($i = 1; $i <= count($this->objects); $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }

        $pdf .= "trailer\n<< /Size " . (count($this->objects) + 1) . " /Root {$catalogObjId} 0 R >>\n";
        $pdf .= "startxref\n{$xrefPos}\n%%EOF";

        header('Content-Type: application/pdf');
        header('Content-Disposition: inline; filename="' . basename($filename) . '"');
        header('Content-Length: ' . strlen($pdf));
        echo $pdf;
    }

    private function encodeText(string $text): string {
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        // Normalize newlines
        $text = str_replace(["\r\n", "\r"], "\n", $text);

        // Convert UTF-8 to CP1252 for WinAnsi
        $converted = null;
        if (function_exists('iconv')) {
            $converted = @iconv('UTF-8', 'Windows-1252//TRANSLIT', $text);
        }
        if ($converted === false || $converted === null) {
            $converted = utf8_decode($text); // ISO-8859-1 close enough for French
        }

        // Escape PDF string chars
        $converted = str_replace('\\', '\\\\', $converted);
        $converted = str_replace('(', '\\(', $converted);
        $converted = str_replace(')', '\\)', $converted);

        return $converted;
    }

    private function wrapText(string $text, float $w, int $size): array {
        $text = trim(preg_replace('/\s+/', ' ', $text));
        if ($text === '') return [''];

        $words = explode(' ', $text);
        $lines = [];
        $line = '';
        foreach ($words as $word) {
            $test = $line === '' ? $word : $line . ' ' . $word;
            if ($this->approxTextWidth($test, $size) <= $w) {
                $line = $test;
            } else {
                if ($line !== '') $lines[] = $line;
                $line = $word;
            }
        }
        if ($line !== '') $lines[] = $line;
        return $lines;
    }

    private function approxTextWidth(string $text, int $size): float {
        // Very rough: avg 0.52 * font size per char (Helvetica)
        $len = mb_strlen($text, 'UTF-8');
        return $len * $size * 0.52;
    }
}
