<?php
require_once 'includes/auth.php';
require_once 'includes/expense.php';

$auth = new Auth();
$auth->requireLogin();

// Check if user has approval permissions
if ($_SESSION['role'] !== 'manager' && $_SESSION['role'] !== 'admin') {
    header('Location: unauthorized.php');
    exit();
}

$expense = new Expense();
$error = '';
$success = '';

// Handle approval/rejection
if ($_POST) {
    $action = $_POST['action'] ?? '';
    $expenseId = $_POST['expense_id'] ?? '';
    $comments = $_POST['comments'] ?? '';
    
    if ($action === 'approve' || $action === 'reject') {
        $result = $expense->approveExpense($expenseId, $_SESSION['user_id'], $action === 'approve' ? 'approved' : 'rejected', $comments);
        
        if ($result['success']) {
            $success = $result['message'];
        } else {
            $error = $result['message'];
        }
    }
}

$pendingExpenses = $expense->getExpensesForApproval($_SESSION['user_id']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Approvals - Expense Management System</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background: #f8f9fa;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .navbar-custom {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .approval-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 20px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            border-left: 4px solid #ffc107;
        }
        .approval-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.12);
        }
        .employee-info {
            display: flex;
            align-items: center;
            margin-bottom: 15px;
        }
        .employee-avatar {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: linear-gradient(45deg, #667eea, #764ba2);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
            margin-right: 15px;
        }
        .btn-approve {
            background: linear-gradient(45deg, #28a745, #20c997);
            border: none;
            border-radius: 8px;
            padding: 8px 20px;
            color: white;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        .btn-approve:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(40, 167, 69, 0.3);
        }
        .btn-reject {
            background: linear-gradient(45deg, #dc3545, #e83e8c);
            border: none;
            border-radius: 8px;
            padding: 8px 20px;
            color: white;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        .btn-reject:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(220, 53, 69, 0.3);
        }
        .sidebar {
            background: white;
            border-radius: 15px;
            padding: 20px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            height: fit-content;
        }
        .sidebar-item {
            display: flex;
            align-items: center;
            padding: 12px 15px;
            margin: 5px 0;
            border-radius: 10px;
            text-decoration: none;
            color: #333;
            transition: all 0.3s ease;
        }
        .sidebar-item:hover {
            background: #f8f9fa;
            color: #667eea;
        }
        .sidebar-item.active {
            background: linear-gradient(45deg, #667eea, #764ba2);
            color: white;
        }
        .stats-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            text-align: center;
        }
        .stats-number {
            font-size: 2.5rem;
            font-weight: 700;
            color: #667eea;
        }
        .modal-content {
            border-radius: 15px;
            border: none;
        }
        .modal-header {
            border-bottom: 1px solid #e9ecef;
            border-radius: 15px 15px 0 0;
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark navbar-custom">
        <div class="container-fluid">
            <a class="navbar-brand" href="dashboard.php">
                <i class="fas fa-receipt me-2"></i>ExpenseManager
            </a>
            <div class="navbar-nav ms-auto">
                <div class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">
                        <i class="fas fa-user me-2"></i><?php echo htmlspecialchars($_SESSION['first_name'] . ' ' . $_SESSION['last_name']); ?>
                    </a>
                    <ul class="dropdown-menu">
                        <li><a class="dropdown-item" href="profile.php"><i class="fas fa-user me-2"></i>Profile</a></li>
                        <li><a class="dropdown-item" href="logout.php"><i class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
                    </ul>
                </div>
            </div>
        </div>
    </nav>

    <div class="container-fluid mt-4">
        <div class="row">
            <div class="col-md-3">
                <div class="sidebar">
                    <h5 class="mb-3">Navigation</h5>
                    <a href="dashboard.php" class="sidebar-item">
                        <i class="fas fa-tachometer-alt me-3"></i>Dashboard
                    </a>
                    <a href="submit_expense.php" class="sidebar-item">
                        <i class="fas fa-plus me-3"></i>Submit Expense
                    </a>
                    <a href="my_expenses.php" class="sidebar-item">
                        <i class="fas fa-list me-3"></i>My Expenses
                    </a>
                    <a href="approvals.php" class="sidebar-item active">
                        <i class="fas fa-check-circle me-3"></i>Approvals
                    </a>
                    <?php if ($_SESSION['role'] === ['admin']): ?>
                    <a href="admin.php" class="sidebar-item">
                        <i class="fas fa-cogs me-3"></i>Admin Panel
                    </a>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="col-md-9">
                <div class="row mb-4">
                    <div class="col-md-4">
                        <div class="stats-card">
                            <div class="stats-number"><?php echo count($pendingExpenses); ?></div>
                            <div class="text-muted">Pending Approvals</div>
                        </div>
                    </div>
                </div>

                <?php if ($error): ?>
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-circle me-2"></i><?php echo htmlspecialchars($error); ?>
                    </div>
                <?php endif; ?>

                <?php if ($success): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle me-2"></i><?php echo htmlspecialchars($success); ?>
                    </div>
                <?php endif; ?>

                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h4>Pending Approvals</h4>
                </div>
                
                <?php if (empty($pendingExpenses)): ?>
                    <div class="text-center py-5">
                        <i class="fas fa-check-circle fa-3x text-muted mb-3"></i>
                        <h5 class="text-muted">No pending approvals</h5>
                        <p class="text-muted">All caught up! No expenses waiting for your approval.</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($pendingExpenses as $expense): ?>
                        <div class="approval-card">
                            <div class="employee-info">
                                <div class="employee-avatar">
                                    <?php echo strtoupper(substr($expense['first_name'], 0, 1) . substr($expense['last_name'], 0, 1)); ?>
                                </div>
                                <div>
                                    <h6 class="mb-0"><?php echo htmlspecialchars($expense['first_name'] . ' ' . $expense['last_name']); ?></h6>
                                    <small class="text-muted">
                                        <i class="fas fa-calendar me-1"></i><?php echo date('M d, Y', strtotime($expense['expense_date'])); ?>
                                        <span class="mx-2">•</span>
                                        <i class="fas fa-tag me-1"></i><?php echo htmlspecialchars($expense['category_name']); ?>
                                    </small>
                                </div>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-8">
                                    <h5 class="mb-2"><?php echo htmlspecialchars($expense['description']); ?></h5>
                                    <div class="d-flex align-items-center mb-3">
                                        <span class="badge bg-primary me-2"><?php echo htmlspecialchars($expense['display_amount']); ?></span>
                                        <small class="text-muted">
                                            Submitted on <?php echo date('M d, Y H:i', strtotime($expense['created_at'])); ?>
                                        </small>
                                    </div>
                                    
                                    <?php if ($expense['receipt_image']): ?>
                                        <div class="mb-3">
                                            <a href="<?php echo htmlspecialchars($expense['receipt_image']); ?>" target="_blank" class="btn btn-outline-primary btn-sm">
                                                <i class="fas fa-eye me-1"></i>View Receipt
                                            </a>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="col-md-4 text-end">
                                    <div class="d-grid gap-2">
                                        <button class="btn btn-approve" onclick="approveExpense(<?php echo $expense['id']; ?>)">
                                            <i class="fas fa-check me-2"></i>Approve
                                        </button>
                                        <button class="btn btn-reject" onclick="rejectExpense(<?php echo $expense['id']; ?>)">
                                            <i class="fas fa-times me-2"></i>Reject
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Approval Modal -->
    <div class="modal fade" id="approvalModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="approvalModalTitle">Approve Expense</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="approvalForm">
                        <input type="hidden" id="expenseId" name="expense_id">
                        <input type="hidden" id="action" name="action">
                        <div class="mb-3">
                            <label for="comments" class="form-label">Comments (Optional)</label>
                            <textarea class="form-control" id="comments" name="comments" rows="3" 
                                      placeholder="Add any comments about this approval..."></textarea>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-primary" onclick="submitApproval()">Confirm</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function approveExpense(expenseId) {
            document.getElementById('expenseId').value = expenseId;
            document.getElementById('action').value = 'approve';
            document.getElementById('approvalModalTitle').textContent = 'Approve Expense';
            document.getElementById('approvalForm').action = '';
            new bootstrap.Modal(document.getElementById('approvalModal')).show();
        }
        
        function rejectExpense(expenseId) {
            document.getElementById('expenseId').value = expenseId;
            document.getElementById('action').value = 'reject';
            document.getElementById('approvalModalTitle').textContent = 'Reject Expense';
            document.getElementById('approvalForm').action = '';
            new bootstrap.Modal(document.getElementById('approvalModal')).show();
        }
        
        function submitApproval() {
            const form = document.getElementById('approvalForm');
            const formData = new FormData(form);
            
            // Create a new form to submit
            const submitForm = document.createElement('form');
            submitForm.method = 'POST';
            submitForm.style.display = 'none';
            
            for (let [key, value] of formData.entries()) {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = key;
                input.value = value;
                submitForm.appendChild(input);
            }
            
            document.body.appendChild(submitForm);
            submitForm.submit();
        }
    </script>
</body>
</html>
