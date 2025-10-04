<?php
require_once 'config/config.php';

class OCR {
    private $db;
    
    public function __construct() {
        $database = new Database();
        $this->db = $database->getConnection();
    }
    
    public function processReceipt($imagePath) {
        try {
            // For demo purposes, we'll simulate OCR processing
            // In a real implementation, you would integrate with services like:
            // - Google Vision API
            // - AWS Textract
            // - Azure Computer Vision
            // - Tesseract OCR
            
            $result = $this->simulateOCRProcessing($imagePath);
            
            return [
                'success' => true,
                'data' => $result
            ];
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'OCR processing failed: ' . $e->getMessage()
            ];
        }
    }
    
    private function simulateOCRProcessing($imagePath) {
        // Simulate OCR processing with mock data
        // In a real implementation, this would call an OCR service
        
        $mockResults = [
            [
                'amount' => 25.50,
                'currency' => 'USD',
                'date' => date('Y-m-d'),
                'description' => 'Coffee and Pastry',
                'merchant' => 'Starbucks Coffee',
                'category' => 'Meals'
            ],
            [
                'amount' => 45.00,
                'currency' => 'USD',
                'date' => date('Y-m-d'),
                'description' => 'Business Lunch',
                'merchant' => 'Restaurant ABC',
                'category' => 'Meals'
            ],
            [
                'amount' => 120.00,
                'currency' => 'USD',
                'date' => date('Y-m-d'),
                'description' => 'Taxi Fare',
                'merchant' => 'City Taxi',
                'category' => 'Transportation'
            ],
            [
                'amount' => 15.75,
                'currency' => 'USD',
                'date' => date('Y-m-d'),
                'description' => 'Office Supplies',
                'merchant' => 'Office Depot',
                'category' => 'Office Supplies'
            ]
        ];
        
        // Return a random mock result
        return $mockResults[array_rand($mockResults)];
    }
    
    public function extractTextFromImage($imagePath) {
        // This is a placeholder for actual OCR implementation
        // You would integrate with services like:
        
        // Google Vision API example:
        /*
        $client = new Google\Cloud\Vision\V1\ImageAnnotatorClient();
        $image = file_get_contents($imagePath);
        $response = $client->textDetection($image);
        $texts = $response->getTextAnnotations();
        
        $extractedText = '';
        foreach ($texts as $text) {
            $extractedText .= $text->getDescription() . "\n";
        }
        
        return $extractedText;
        */
        
        // For demo, return mock extracted text
        return "STARBUCKS COFFEE\n123 Main Street\nDate: " . date('m/d/Y') . "\nAmount: $25.50\nThank you for your visit!";
    }
    
    public function parseReceiptData($extractedText) {
        // Parse the extracted text to find relevant information
        $data = [
            'amount' => null,
            'currency' => 'USD',
            'date' => null,
            'description' => '',
            'merchant' => ''
        ];
        
        // Extract amount (look for $XX.XX pattern)
        if (preg_match('/\$(\d+\.?\d*)/', $extractedText, $matches)) {
            $data['amount'] = floatval($matches[1]);
        }
        
        // Extract date (look for MM/DD/YYYY or MM-DD-YYYY pattern)
        if (preg_match('/(\d{1,2}[\/\-]\d{1,2}[\/\-]\d{2,4})/', $extractedText, $matches)) {
            $data['date'] = $matches[1];
        }
        
        // Extract merchant name (usually the first line)
        $lines = explode("\n", $extractedText);
        if (!empty($lines[0])) {
            $data['merchant'] = trim($lines[0]);
        }
        
        // Generate description based on merchant
        if (!empty($data['merchant'])) {
            $data['description'] = 'Expense at ' . $data['merchant'];
        }
        
        return $data;
    }
    
    public function getCategoryFromMerchant($merchant) {
        // Simple category mapping based on merchant name
        $merchant = strtolower($merchant);
        
        if (strpos($merchant, 'restaurant') !== false || 
            strpos($merchant, 'cafe') !== false || 
            strpos($merchant, 'coffee') !== false ||
            strpos($merchant, 'food') !== false) {
            return 'Meals';
        }
        
        if (strpos($merchant, 'taxi') !== false || 
            strpos($merchant, 'uber') !== false || 
            strpos($merchant, 'lyft') !== false ||
            strpos($merchant, 'transport') !== false) {
            return 'Transportation';
        }
        
        if (strpos($merchant, 'hotel') !== false || 
            strpos($merchant, 'inn') !== false || 
            strpos($merchant, 'accommodation') !== false) {
            return 'Accommodation';
        }
        
        if (strpos($merchant, 'office') !== false || 
            strpos($merchant, 'supplies') !== false || 
            strpos($merchant, 'stationery') !== false) {
            return 'Office Supplies';
        }
        
        return 'Other';
    }
}
?>
