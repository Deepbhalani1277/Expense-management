<?php
require_once 'includes/auth.php';
require_once 'includes/expense.php';

$auth = new Auth();
$auth->requireLogin();

$expense = new Expense();
$expenses = $expense->getExpensesByEmployee($_SESSION['user_id']);

// Filter by status if provided
$statusFilter = $_GET['status'] ?? '';
if ($statusFilter) {
    $expenses = array_filter($expenses, function($e) use ($statusFilter) {
        return $e['status'] === $statusFilter;
    });
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Expenses - Expense Management System</title>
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
        .expense-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 20px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            border-left: 4px solid;
            transition: transform 0.3s ease;
        }
        .expense-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.12);
        }
        .expense-card.pending {
            border-left-color: #ffc107;
        }
        .expense-card.approved {
            border-left-color: #28a745;
        }
        .expense-card.rejected {
            border-left-color: #dc3545;
        }
        .status-badge {
            padding: 6px 15px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            text-transform: uppercase;
        }
        .status-pending {
            background: #fff3cd;
            color: #856404;
        }
        .status-approved {
            background: #d4edda;
            color: #155724;
        }
        .status-rejected {
            background: #f8d7da;
            color: #721c24;
        }
        .filter-tabs {
            background: white;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
        }
        .filter-tab {
            padding: 10px 20px;
            border-radius: 25px;
            text-decoration: none;
            color: #6c757d;
            font-weight: 600;
            transition: all 0.3s ease;
            margin-right: 10px;
        }
        .filter-tab:hover {
            color: #667eea;
            background: #f8f9ff;
        }
        .filter-tab.active {
            background: linear-gradient(45deg, #667eea, #764ba2);
            color: white;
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
            margin-bottom: 20px;
        }
        .stats-number {
            font-size: 2rem;
            font-weight: 700;
            color: #667eea;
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
                    <a href="submit_expense_ocr.php" class="sidebar-item">
                        <i class="fas fa-camera me-3"></i>OCR Submit
                    </a>
                    <a href="my_expenses.php" class="sidebar-item active">
                        <i class="fas fa-list me-3"></i>My Expenses
                    </a>
                    <?php if ($_SESSION['role'] === 'manager' || $_SESSION['role'] === 'admin'): ?>
                    <a href="approvals.php" class="sidebar-item">
                        <i class="fas fa-check-circle me-3"></i>Approvals
                    </a>
                    <?php endif; ?>
                    <?php if ($_SESSION['role'] === 'admin'): ?>
                    <a href="admin.php" class="sidebar-item">
                        <i class="fas fa-cogs me-3"></i>Admin Panel
                    </a>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="col-md-9">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h4>My Expenses</h4>
                    <a href="submit_expense.php" class="btn btn-primary">
                        <i class="fas fa-plus me-2"></i>Submit New Expense
                    </a>
                </div>

                <!-- Statistics -->
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="stats-card">
                            <div class="stats-number"><?php echo count($expenses); ?></div>
                            <div class="text-muted">Total Expenses</div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stats-card">
                            <div class="stats-number"><?php echo count(array_filter($expenses, function($e) { return $e['status'] === 'pending'; })); ?></div>
                            <div class="text-muted">Pending</div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stats-card">
                            <div class="stats-number"><?php echo count(array_filter($expenses, function($e) { return $e['status'] === 'approved'; })); ?></div>
                            <div class="text-muted">Approved</div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stats-card">
                            <div class="stats-number"><?php echo count(array_filter($expenses, function($e) { return $e['status'] === 'rejected'; })); ?></div>
                            <div class="text-muted">Rejected</div>
                        </div>
                    </div>
                </div>

                <!-- Filter Tabs -->
                <div class="filter-tabs">
                    <a href="my_expenses.php" class="filter-tab <?php echo !$statusFilter ? 'active' : ''; ?>">
                        <i class="fas fa-list me-2"></i>All
                    </a>
                    <a href="my_expenses.php?status=pending" class="filter-tab <?php echo $statusFilter === 'pending' ? 'active' : ''; ?>">
                        <i class="fas fa-clock me-2"></i>Pending
                    </a>
                    <a href="my_expenses.php?status=approved" class="filter-tab <?php echo $statusFilter === 'approved' ? 'active' : ''; ?>">
                        <i class="fas fa-check me-2"></i>Approved
                    </a>
                    <a href="my_expenses.php?status=rejected" class="filter-tab <?php echo $statusFilter === 'rejected' ? 'active' : ''; ?>">
                        <i class="fas fa-times me-2"></i>Rejected
                    </a>
                </div>
                
                <?php if (empty($expenses)): ?>
                    <div class="text-center py-5">
                        <i class="fas fa-receipt fa-3x text-muted mb-3"></i>
                        <h5 class="text-muted">No expenses found</h5>
                        <p class="text-muted">
                            <?php if ($statusFilter): ?>
                                No <?php echo $statusFilter; ?> expenses found.
                            <?php else: ?>
                                You haven't submitted any expenses yet.
                            <?php endif; ?>
                        </p>
                        <a href="submit_expense.php" class="btn btn-primary">
                            <i class="fas fa-plus me-2"></i>Submit Your First Expense
                        </a>
                    </div>
                <?php else: ?>
                    <?php foreach ($expenses as $expense): ?>
                        <div class="expense-card <?php echo $expense['status']; ?>">
                            <div class="row align-items-center">
                                <div class="col-md-8">
                                    <div class="d-flex justify-content-between align-items-start mb-2">
                                        <h5 class="mb-1"><?php echo htmlspecialchars($expense['description']); ?></h5>
                                        <span class="status-badge status-<?php echo $expense['status']; ?>">
                                            <?php echo ucfirst($expense['status']); ?>
                                        </span>
                                    </div>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <small class="text-muted">
                                                <i class="fas fa-calendar me-1"></i><?php echo date('M d, Y', strtotime($expense['expense_date'])); ?>
                                            </small>
                                        </div>
                                        <div class="col-md-6">
                                            <small class="text-muted">
                                                <i class="fas fa-tag me-1"></i><?php echo htmlspecialchars($expense['category_name']); ?>
                                            </small>
                                        </div>
                                    </div>
                                    <div class="mt-2">
                                        <small class="text-muted">
                                            <i class="fas fa-clock me-1"></i>Submitted on <?php echo date('M d, Y H:i', strtotime($expense['created_at'])); ?>
                                        </small>
                                    </div>
                                    <?php if ($expense['receipt_image']): ?>
                                        <div class="mt-2">
                                            <a href="<?php echo htmlspecialchars($expense['receipt_image']); ?>" target="_blank" class="btn btn-outline-primary btn-sm">
                                                <i class="fas fa-eye me-1"></i>View Receipt
                                            </a>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <div class="col-md-4 text-end">
                                    <div class="fw-bold fs-4 text-primary"><?php echo htmlspecialchars($expense['display_amount']); ?></div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
