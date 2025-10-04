<?php
require_once 'config/config.php';

class Auth {
    private $db;
    
    public function __construct() {
        $database = new Database();
        $this->db = $database->getConnection();
    }
    
    public function register($email, $password, $firstName, $lastName, $country) {
        try {
            // Check if user already exists
            $stmt = $this->db->prepare("SELECT id FROM users WHERE email = ?");
            $stmt->execute([$email]);
            
            if ($stmt->rowCount() > 0) {
                return ['success' => false, 'message' => 'User already exists'];
            }
            
            // Get country currency
            $currency = $this->getCountryCurrency($country);
            
            // Create company
            $stmt = $this->db->prepare("INSERT INTO companies (name, country, currency) VALUES (?, ?, ?)");
            $companyName = $firstName . ' ' . $lastName . ' Company';
            $stmt->execute([$companyName, $country, $currency]);
            $companyId = $this->db->lastInsertId();
            
            // Create admin user
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $this->db->prepare("INSERT INTO users (company_id, email, password, first_name, last_name, role) VALUES (?, ?, ?, ?, ?, 'admin')");
            $stmt->execute([$companyId, $email, $hashedPassword, $firstName, $lastName]);
            $userId = $this->db->lastInsertId();
            
            // Create default categories for the company
            $this->createDefaultCategories($companyId);
            
            return ['success' => true, 'message' => 'Registration successful', 'user_id' => $userId];
            
        } catch (Exception $e) {
            return ['success' => false, 'message' => 'Registration failed: ' . $e->getMessage()];
        }
    }
    
    public function login($email, $password) {
        try {
            $stmt = $this->db->prepare("SELECT u.*, c.name as company_name, c.currency FROM users u JOIN companies c ON u.company_id = c.id WHERE u.email = ?");
            $stmt->execute([$email]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($user && password_verify($password, $user['password'])) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['email'] = $user['email'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['company_id'] = $user['company_id'];
                $_SESSION['company_name'] = $user['company_name'];
                $_SESSION['currency'] = $user['currency'];
                $_SESSION['first_name'] = $user['first_name'];
                $_SESSION['last_name'] = $user['last_name'];
                
                return ['success' => true, 'user' => $user];
            } else {
                return ['success' => false, 'message' => 'Invalid credentials'];
            }
        } catch (Exception $e) {
            return ['success' => false, 'message' => 'Login failed: ' . $e->getMessage()];
        }
    }
    
    public function logout() {
        session_destroy();
        return ['success' => true, 'message' => 'Logged out successfully'];
    }
    
    public function isLoggedIn() {
        return isset($_SESSION['user_id']);
    }
    
    public function requireLogin() {
        if (!$this->isLoggedIn()) {
            header('Location: login.php');
            exit();
        }
    }
    
    public function requireRole($requiredRole) {
        $this->requireLogin();
        if ($_SESSION['role'] !== $requiredRole && $_SESSION['role'] !== 'admin') {
            header('Location: unauthorized.php');
            exit();
        }
    }
    
    private function getCountryCurrency($country) {
        // Default currency fallback
        $defaultCurrencies = [
            'United States' => 'USD',
            'United Kingdom' => 'GBP',
            'India' => 'INR',
            'Canada' => 'CAD',
            'Australia' => 'AUD'
        ];
        
        return $defaultCurrencies[$country] ?? 'USD';
    }
    
    private function createDefaultCategories($companyId) {
        $categories = [
            ['Travel', 'Business travel expenses'],
            ['Meals', 'Business meal expenses'],
            ['Office Supplies', 'Office and stationery expenses'],
            ['Transportation', 'Transportation and fuel expenses'],
            ['Accommodation', 'Hotel and accommodation expenses'],
            ['Other', 'Other business expenses']
        ];
        
        $stmt = $this->db->prepare("INSERT INTO expense_categories (company_id, name, description) VALUES (?, ?, ?)");
        foreach ($categories as $category) {
            $stmt->execute([$companyId, $category[0], $category[1]]);
        }
    }
}
?>
