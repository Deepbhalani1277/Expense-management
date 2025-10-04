<?php
require_once 'includes/auth.php';

$auth = new Auth();
$auth->requireLogin();

$database = new Database();
$db = $database->getConnection();

$format = $_GET['format'] ?? 'csv';
$status = $_GET['status'] ?? '';

// Get expenses based on user role
if ($_SESSION['role'] === 'admin') {
    // Admin can see all company expenses
    $sql = "
        SELECT e.*, u.first_name, u.last_name, ec.name as category_name,
               CASE WHEN e.currency != c.currency THEN CONCAT(e.amount, ' ', e.currency, ' (', ROUND(e.amount * er.rate, 2), ' ', c.currency, ')') 
                    ELSE CONCAT(e.amount, ' ', e.currency) END as display_amount
        FROM expenses e 
        JOIN users u ON e.employee_id = u.id
        JOIN expense_categories ec ON e.category_id = ec.id
        JOIN companies c ON u.company_id = c.id
        LEFT JOIN currency_rates er ON e.currency = er.target_currency AND c.currency = er.base_currency
        WHERE u.company_id = ?
    ";
    $params = [$_SESSION['company_id']];
} else {
    // Regular users can only see their own expenses
    $sql = "
        SELECT e.*, u.first_name, u.last_name, ec.name as category_name,
               CASE WHEN e.currency != c.currency THEN CONCAT(e.amount, ' ', e.currency, ' (', ROUND(e.amount * er.rate, 2), ' ', c.currency, ')') 
                    ELSE CONCAT(e.amount, ' ', e.currency) END as display_amount
        FROM expenses e 
        JOIN users u ON e.employee_id = u.id
        JOIN expense_categories ec ON e.category_id = ec.id
        JOIN companies c ON u.company_id = c.id
        LEFT JOIN currency_rates er ON e.currency = er.target_currency AND c.currency = er.base_currency
        WHERE e.employee_id = ?
    ";
    $params = [$_SESSION['user_id']];
}

if ($status) {
    $sql .= " AND e.status = ?";
    $params[] = $status;
}

$sql .= " ORDER BY e.created_at DESC";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$expenses = $stmt->fetchAll(PDO::FETCH_ASSOC);

if ($format === 'csv') {
    // Export as CSV
    $filename = 'expenses_' . date('Y-m-d_H-i-s') . '.csv';
    
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    
    $output = fopen('php://output', 'w');
    
    // CSV headers
    fputcsv($output, [
        'ID',
        'Employee',
        'Amount',
        'Currency',
        'Category',
        'Description',
        'Expense Date',
        'Status',
        'Created At',
        'Receipt'
    ]);
    
    // CSV data
    foreach ($expenses as $expense) {
        fputcsv($output, [
            $expense['id'],
            $expense['first_name'] . ' ' . $expense['last_name'],
            $expense['amount'],
            $expense['currency'],
            $expense['category_name'],
            $expense['description'],
            $expense['expense_date'],
            $expense['status'],
            $expense['created_at'],
            $expense['receipt_image'] ? 'Yes' : 'No'
        ]);
    }
    
    fclose($output);
    exit();
    
} elseif ($format === 'excel') {
    // Export as Excel (HTML format)
    $filename = 'expenses_' . date('Y-m-d_H-i-s') . '.xls';
    
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    
    echo '<table border="1">';
    echo '<tr>';
    echo '<th>ID</th>';
    echo '<th>Employee</th>';
    echo '<th>Amount</th>';
    echo '<th>Currency</th>';
    echo '<th>Category</th>';
    echo '<th>Description</th>';
    echo '<th>Expense Date</th>';
    echo '<th>Status</th>';
    echo '<th>Created At</th>';
    echo '<th>Receipt</th>';
    echo '</tr>';
    
    foreach ($expenses as $expense) {
        echo '<tr>';
        echo '<td>' . htmlspecialchars($expense['id']) . '</td>';
        echo '<td>' . htmlspecialchars($expense['first_name'] . ' ' . $expense['last_name']) . '</td>';
        echo '<td>' . htmlspecialchars($expense['amount']) . '</td>';
        echo '<td>' . htmlspecialchars($expense['currency']) . '</td>';
        echo '<td>' . htmlspecialchars($expense['category_name']) . '</td>';
        echo '<td>' . htmlspecialchars($expense['description']) . '</td>';
        echo '<td>' . htmlspecialchars($expense['expense_date']) . '</td>';
        echo '<td>' . htmlspecialchars($expense['status']) . '</td>';
        echo '<td>' . htmlspecialchars($expense['created_at']) . '</td>';
        echo '<td>' . ($expense['receipt_image'] ? 'Yes' : 'No') . '</td>';
        echo '</tr>';
    }
    
    echo '</table>';
    exit();
    
} else {
    // Invalid format
    header('Location: dashboard.php?error=Invalid export format');
    exit();
}
?>
