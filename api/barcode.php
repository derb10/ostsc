<?php
require_once '../config/config.php';
require_once '../includes/barcode.php';

$barcode = $_GET['barcode'] ?? '1234567890';
$format = $_GET['format'] ?? 'html';
$scale = isset($_GET['scale']) ? intval($_GET['scale']) : 2;
$height = isset($_GET['height']) ? intval($_GET['height']) : 60;

header('Content-Type: application/json');

try {
    if ($format === 'png') {
        echo json_encode([
            'success' => true,
            'data' => BarcodeGenerator::generateBarcodeImage($barcode, $scale, $height)
        ]);
    } else {
        echo json_encode([
            'success' => true,
            'html' => BarcodeGenerator::generateBarcodeSVG($barcode, $scale, $height)
        ]);
    }
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}
