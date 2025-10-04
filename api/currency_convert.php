<?php
require_once '../config/config.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit();
}

$fromCurrency = $_GET['from'] ?? '';
$toCurrency = $_GET['to'] ?? '';
$amount = floatval($_GET['amount'] ?? 0);

if (empty($fromCurrency) || empty($toCurrency) || $amount <= 0) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid parameters']);
    exit();
}

try {
    $database = new Database();
    $db = $database->getConnection();
    
    // Check if we have a cached rate
    $stmt = $db->prepare("SELECT rate FROM currency_rates WHERE base_currency = ? AND target_currency = ?");
    $stmt->execute([$fromCurrency, $toCurrency]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($result) {
        $rate = $result['rate'];
    } else {
        // Fetch from API
        $url = EXCHANGE_RATE_API . $fromCurrency;
        $response = file_get_contents($url);
        $data = json_decode($response, true);
        
        if (!$data || !isset($data['rates'][$toCurrency])) {
            throw new Exception('Unable to fetch exchange rate');
        }
        
        $rate = $data['rates'][$toCurrency];
        
        // Cache the rate
        $stmt = $db->prepare("INSERT INTO currency_rates (base_currency, target_currency, rate) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE rate = VALUES(rate)");
        $stmt->execute([$fromCurrency, $toCurrency, $rate]);
    }
    
    $convertedAmount = $amount * $rate;
    
    echo json_encode([
        'success' => true,
        'from_currency' => $fromCurrency,
        'to_currency' => $toCurrency,
        'original_amount' => $amount,
        'converted_amount' => round($convertedAmount, 2),
        'rate' => $rate
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Currency conversion failed: ' . $e->getMessage()
    ]);
}
?>
