<?php
// Simple OCR test script
require_once 'includes/ocr.php';

echo "<h2>OCR Test</h2>";

// Test if OCR class can be instantiated
try {
    $ocr = new OCR();
    echo "✅ OCR class instantiated successfully<br>";
    
    // Test the simulateOCRProcessing method
    $result = $ocr->processReceipt('test');
    
    if ($result['success']) {
        echo "✅ OCR processing works<br>";
        echo "Sample data: " . json_encode($result['data']) . "<br>";
    } else {
        echo "❌ OCR processing failed: " . $result['message'] . "<br>";
    }
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "<br>";
}

// Test file upload limits
echo "<h3>PHP Configuration</h3>";
echo "upload_max_filesize: " . ini_get('upload_max_filesize') . "<br>";
echo "post_max_size: " . ini_get('post_max_size') . "<br>";
echo "max_execution_time: " . ini_get('max_execution_time') . "<br>";
echo "max_input_time: " . ini_get('max_input_time') . "<br>";

// Test if uploads directory exists
$uploadDir = 'uploads/receipts/';
if (is_dir($uploadDir)) {
    echo "✅ Upload directory exists: $uploadDir<br>";
} else {
    echo "❌ Upload directory missing: $uploadDir<br>";
    if (mkdir($uploadDir, 0777, true)) {
        echo "✅ Created upload directory<br>";
    } else {
        echo "❌ Failed to create upload directory<br>";
    }
}

// Test if directory is writable
if (is_writable($uploadDir)) {
    echo "✅ Upload directory is writable<br>";
} else {
    echo "❌ Upload directory is not writable<br>";
}
?>
