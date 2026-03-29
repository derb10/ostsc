<?php
class BarcodeGenerator {
    private $barcode = '';
    private $scale = 2;
    private $height = 60;
    
    public function __construct($barcode = '', $scale = 2, $height = 60) {
        $this->barcode = $barcode;
        $this->scale = $scale;
        $this->height = $height;
    }
    
    public function setBarcode($barcode) {
        $this->barcode = $this->sanitize($barcode);
        return $this;
    }
    
    public function setScale($scale) {
        $this->scale = max(1, min(4, $scale));
        return $this;
    }
    
    public function setHeight($height) {
        $this->height = $height;
        return $this;
    }
    
    private function sanitize($code) {
        return preg_replace('/[^A-Z0-9\-\.\$\/\+\%]/i', '', $code);
    }
    
    public function generateHTML() {
        $bars = $this->encodeCode128($this->barcode);
        $width = count($bars) * $this->scale;
        
        $html = '<div class="barcode-container" style="display:inline-block;background:white;padding:10px;border-radius:5px;">';
        $html .= '<svg width="' . $width . '" height="' . ($this->height + 20) . '" xmlns="http://www.w3.org/2000/svg">';
        $html .= '<rect x="0" y="0" width="' . $width . '" height="' . ($this->height + 20) . '" fill="white"/>';
        
        $x = 0;
        foreach ($bars as $i => $width_bar) {
            if ($i % 2 == 0) {
                $color = 'black';
            } else {
                $color = 'white';
            }
            $html .= '<rect x="' . $x . '" y="10" width="' . ($width_bar * $this->scale) . '" height="' . $this->height . '" fill="' . $color . '"/>';
            $x += $width_bar * $this->scale;
        }
        
        $html .= '</svg>';
        $html .= '<div style="text-align:center;font-family:monospace;font-size:' . (10 + $this->scale * 2) . 'px;margin-top:5px;letter-spacing:2px;">' . $this->barcode . '</div>';
        $html .= '</div>';
        
        return $html;
    }
    
    public function generatePNG() {
        $bars = $this->encodeCode128($this->barcode);
        $width = count($bars) * $this->scale;
        $height = $this->height + 30;
        
        $img = imagecreatetruecolor($width, $height);
        $white = imagecolorallocate($img, 255, 255, 255);
        $black = imagecolorallocate($img, 0, 0, 0);
        
        imagefill($img, 0, 0, $white);
        
        $x = 0;
        foreach ($bars as $i => $width_bar) {
            if ($i % 2 == 0) {
                imagefilledrectangle($img, $x, 10, $x + ($width_bar * $this->scale) - 1, $this->height + 10, $black);
            }
            $x += $width_bar * $this->scale;
        }
        
        imagestring($img, 5, ($width - strlen($this->barcode) * 8) / 2, $this->height + 12, $this->barcode, $black);
        
        ob_start();
        imagepng($img);
        $png = ob_get_clean();
        imagedestroy($img);
        
        return 'data:image/png;base64,' . base64_encode($png);
    }
    
    private function encodeCode128($code) {
        $codes = [
            '212222', '222122', '222221', '121223', '121322', '131222', '122213', '122312', '132212', '221213',
            '221312', '231212', '112232', '122132', '122231', '113222', '123122', '123221', '223211', '221132',
            '221231', '213212', '223112', '312131', '311222', '321122', '321221', '312212', '322112', '322211',
            '212123', '212321', '232121', '111323', '131123', '131321', '112313', '132113', '132311', '211313',
            '231113', '231311', '112133', '112331', '132131', '113123', '113321', '133121', '313121', '211331',
            '231131', '213113', '213311', '213131', '311123', '311321', '331121', '312113', '312311', '332111',
            '314111', '322411', '442111', '142111', '241211', '221411', '413111', '241112', '134111', '111242',
            '121142', '141121', '141221', '112214', '112412', '122114', '122411', '142112', '142211', '241211',
            '221114', '413111', '241112', '134111', '111242', '121142', '141121', '141221', '112214', '112412',
            '122114', '122411', '142112', '142211', '241211', '221114', '413111', '241112', '134111', '111242',
            '121142', '141121', '141221', '112214', '112412', '122114', '122411', '142112', '142211', '241211'
        ];
        
        $pattern = '11010011100';
        $startB = '10101011100';
        $end = '1100011101011';
        
        $encoded = $startB;
        
        $sum = 104;
        for ($i = 0; $i < strlen($code); $i++) {
            $charCode = ord($code[$i]) - 32;
            $sum += ($i + 1) * $charCode;
            $encoded .= $codes[$charCode];
        }
        
        $checkDigit = $sum % 103;
        $encoded .= $codes[$checkDigit];
        $encoded .= $end;
        
        return str_split($encoded);
    }
    
    public static function generateBarcodeSVG($barcode, $scale = 2, $height = 60) {
        $generator = new self($barcode, $scale, $height);
        return $generator->generateHTML();
    }
    
    public static function generateBarcodeImage($barcode, $scale = 2, $height = 60) {
        $generator = new self($barcode, $scale, $height);
        return $generator->generatePNG();
    }
    
    public static function generateMultiple($barcodes, $labels = []) {
        $html = '<div class="barcode-grid" style="display:grid;grid-template-columns:repeat(auto-fill,minmax(250px,1fr));gap:20px;">';
        
        foreach ($barcodes as $i => $barcode) {
            $label = $labels[$i] ?? $barcode;
            $html .= '<div class="barcode-item" style="background:white;padding:15px;border-radius:8px;text-align:center;box-shadow:0 2px 10px rgba(0,0,0,0.1);">';
            $html .= '<div style="margin-bottom:10px;font-weight:bold;">' . htmlspecialchars($label) . '</div>';
            $html .= self::generateBarcodeSVG($barcode);
            $html .= '</div>';
        }
        
        $html .= '</div>';
        return $html;
    }
}
