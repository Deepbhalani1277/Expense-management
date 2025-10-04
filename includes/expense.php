<?php
require_once 'config/config.php';

class Expense {
    private $db;
    
    public function __construct() {
        $database = new Database();
        $this->db = $database->getConnection();
    }
    
    public function submitExpense($employeeId, $amount, $currency, $categoryId, $description, $expenseDate, $receiptImage = null) {
        try {
            // Convert amount to company currency if different
            $companyCurrency = $this->getCompanyCurrency($_SESSION['company_id']);
            $convertedAmount = $this->convertCurrency($amount, $currency, $companyCurrency);
            
            $stmt = $this->db->prepare("INSERT INTO expenses (employee_id, amount, currency, category_id, description, expense_date, receipt_image) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$employeeId, $amount, $currency, $categoryId, $description, $expenseDate, $receiptImage]);
            $expenseId = $this->db->lastInsertId();
            
            // Start approval workflow
            $this->startApprovalWorkflow($expenseId, $employeeId);
            
            return ['success' => true, 'message' => 'Expense submitted successfully', 'expense_id' => $expenseId];
            
        } catch (Exception $e) {
            return ['success' => false, 'message' => 'Failed to submit expense: ' . $e->getMessage()];
        }
    }
    
    public function getExpensesByEmployee($employeeId) {
        try {
            $stmt = $this->db->prepare("
                SELECT e.*, ec.name as category_name, 
                       CASE WHEN e.currency != c.currency THEN CONCAT(e.amount, ' ', e.currency, ' (', ROUND(e.amount * er.rate, 2), ' ', c.currency, ')') 
                            ELSE CONCAT(e.amount, ' ', e.currency) END as display_amount
                FROM expenses e 
                JOIN expense_categories ec ON e.category_id = ec.id 
                JOIN users u ON e.employee_id = u.id
                JOIN companies c ON u.company_id = c.id
                LEFT JOIN currency_rates er ON e.currency = er.target_currency AND c.currency = er.base_currency
                WHERE e.employee_id = ? 
                ORDER BY e.created_at DESC
            ");
            $stmt->execute([$employeeId]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            return [];
        }
    }
    
    public function getExpensesForApproval($approverId) {
        try {
            $stmt = $this->db->prepare("
                SELECT e.*, u.first_name, u.last_name, ec.name as category_name,
                       CASE WHEN e.currency != c.currency THEN CONCAT(e.amount, ' ', e.currency, ' (', ROUND(e.amount * er.rate, 2), ' ', c.currency, ')') 
                            ELSE CONCAT(e.amount, ' ', e.currency) END as display_amount
                FROM expenses e 
                JOIN users u ON e.employee_id = u.id
                JOIN expense_categories ec ON e.category_id = ec.id
                JOIN companies c ON u.company_id = c.id
                LEFT JOIN currency_rates er ON e.currency = er.target_currency AND c.currency = er.base_currency
                JOIN expense_approvals ea ON e.id = ea.expense_id
                WHERE ea.approver_id = ? AND ea.status = 'pending' AND e.status = 'pending'
                ORDER BY e.created_at ASC
            ");
            $stmt->execute([$approverId]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            return [];
        }
    }
    
    public function approveExpense($expenseId, $approverId, $status, $comments = '') {
        try {
            // Update approval record
            $stmt = $this->db->prepare("UPDATE expense_approvals SET status = ?, comments = ?, approved_at = NOW() WHERE expense_id = ? AND approver_id = ?");
            $stmt->execute([$status, $comments, $expenseId, $approverId]);
            
            if ($status === 'approved') {
                // Check if all required approvals are complete
                if ($this->checkAllApprovalsComplete($expenseId)) {
                    $this->finalizeExpense($expenseId, 'approved');
                } else {
                    // Move to next approver
                    $this->moveToNextApprover($expenseId);
                }
            } else {
                // Reject expense
                $this->finalizeExpense($expenseId, 'rejected');
            }
            
            return ['success' => true, 'message' => 'Expense ' . $status . ' successfully'];
            
        } catch (Exception $e) {
            return ['success' => false, 'message' => 'Failed to ' . $status . ' expense: ' . $e->getMessage()];
        }
    }
    
    private function startApprovalWorkflow($expenseId, $employeeId) {
        // Get employee's manager
        $stmt = $this->db->prepare("SELECT manager_id, is_manager_approver FROM users WHERE id = ?");
        $stmt->execute([$employeeId]);
        $employee = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($employee['is_manager_approver'] && $employee['manager_id']) {
            // Create approval record for manager
            $stmt = $this->db->prepare("INSERT INTO expense_approvals (expense_id, approver_id, step_order) VALUES (?, ?, 1)");
            $stmt->execute([$expenseId, $employee['manager_id']]);
        }
    }
    
    private function checkAllApprovalsComplete($expenseId) {
        $stmt = $this->db->prepare("
            SELECT COUNT(*) as total, 
                   SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) as approved
            FROM expense_approvals 
            WHERE expense_id = ?
        ");
        $stmt->execute([$expenseId]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        return $result['total'] > 0 && $result['approved'] == $result['total'];
    }
    
    private function moveToNextApprover($expenseId) {
        // Implementation for moving to next approver in sequence
        // This would depend on your specific workflow requirements
    }
    
    private function finalizeExpense($expenseId, $status) {
        $stmt = $this->db->prepare("UPDATE expenses SET status = ? WHERE id = ?");
        $stmt->execute([$status, $expenseId]);
    }
    
    private function getCompanyCurrency($companyId) {
        $stmt = $this->db->prepare("SELECT currency FROM companies WHERE id = ?");
        $stmt->execute([$companyId]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result['currency'] ?? 'USD';
    }
    
    private function convertCurrency($amount, $fromCurrency, $toCurrency) {
        if ($fromCurrency === $toCurrency) {
            return $amount;
        }
        
        // Get conversion rate
        $rate = $this->getConversionRate($fromCurrency, $toCurrency);
        return $amount * $rate;
    }
    
    private function getConversionRate($fromCurrency, $toCurrency) {
        // Check cached rate first
        $stmt = $this->db->prepare("SELECT rate FROM currency_rates WHERE base_currency = ? AND target_currency = ?");
        $stmt->execute([$fromCurrency, $toCurrency]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($result) {
            return $result['rate'];
        }
        
        // Fetch from API and cache
        $rate = $this->fetchConversionRate($fromCurrency, $toCurrency);
        if ($rate) {
            $stmt = $this->db->prepare("INSERT INTO currency_rates (base_currency, target_currency, rate) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE rate = VALUES(rate)");
            $stmt->execute([$fromCurrency, $toCurrency, $rate]);
        }
        
        return $rate ?? 1;
    }
    
    private function fetchConversionRate($fromCurrency, $toCurrency) {
        $url = EXCHANGE_RATE_API . $fromCurrency;
        $response = file_get_contents($url);
        $data = json_decode($response, true);
        
        return $data['rates'][$toCurrency] ?? 1;
    }
}
?>
