<?php
require_once '../includes/ocr.php';
require_once '../includes/auth.php';

header('Content-Type: application/json');

$auth = new Auth();
if (!$auth->isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit();
}

if (!isset($_FILES['receipt']) || $_FILES['receipt']['error'] !== UPLOAD_ERR_OK) {
    http_response_code(400);
    $errorMessage = 'No file uploaded';
    if (isset($_FILES['receipt'])) {
        $errorMessage .= ' - Upload error: ' . $_FILES['receipt']['error'];
    }
    echo json_encode(['success' => false, 'message' => $errorMessage]);
    exit();
}

try {
    // Check if file exists and is readable
    if (!file_exists($_FILES['receipt']['tmp_name'])) {
        throw new Exception('Uploaded file does not exist');
    }
    
    if (!is_readable($_FILES['receipt']['tmp_name'])) {
        throw new Exception('Uploaded file is not readable');
    }
    
    $ocr = new OCR();
    
    // Process the uploaded image
    $result = $ocr->processReceipt($_FILES['receipt']['tmp_name']);
    
    if ($result['success']) {
        echo json_encode([
            'success' => true,
            'data' => $result['data']
        ]);
    } else {
        http_response_code(500);
        echo json_encode($result);
    }
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'OCR processing failed: ' . $e->getMessage()
    ]);
}
?>
