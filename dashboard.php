<?php
require_once 'includes/auth.php';
require_once 'includes/expense.php';

$auth = new Auth();
$auth->requireLogin();

$expense = new Expense();
$expenses = $expense->getExpensesByEmployee($_SESSION['user_id']);

// Get statistics
$totalExpenses = count($expenses);
$pendingExpenses = count(array_filter($expenses, function($e) { return $e['status'] === 'pending'; }));
$approvedExpenses = count(array_filter($expenses, function($e) { return $e['status'] === 'approved'; }));
$rejectedExpenses = count(array_filter($expenses, function($e) { return $e['status'] === 'rejected'; }));

$totalAmount = array_sum(array_column($expenses, 'amount'));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Expense Management System</title>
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
        .navbar-brand {
            font-weight: 700;
            font-size: 1.5rem;
        }
        .stats-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            border: none;
            transition: transform 0.3s ease;
        }
        .stats-card:hover {
            transform: translateY(-5px);
        }
        .stats-icon {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            margin-bottom: 15px;
        }
        .stats-number {
            font-size: 2rem;
            font-weight: 700;
            margin-bottom: 5px;
        }
        .stats-label {
            color: #6c757d;
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        .expense-card {
            background: white;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.05);
            border-left: 4px solid;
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
            padding: 5px 12px;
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
        .btn-custom {
            background: linear-gradient(45deg, #667eea, #764ba2);
            border: none;
            border-radius: 10px;
            padding: 10px 20px;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        .btn-custom:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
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
                    <a href="dashboard.php" class="sidebar-item active">
                        <i class="fas fa-tachometer-alt me-3"></i>Dashboard
                    </a>
                    <a href="submit_expense.php" class="sidebar-item">
                        <i class="fas fa-plus me-3"></i>Submit Expense
                    </a>
                    <a href="my_expenses.php" class="sidebar-item">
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
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="stats-card">
                            <div class="stats-icon" style="background: linear-gradient(45deg, #667eea, #764ba2); color: white;">
                                <i class="fas fa-receipt"></i>
                            </div>
                            <div class="stats-number"><?php echo $totalExpenses; ?></div>
                            <div class="stats-label">Total Expenses</div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stats-card">
                            <div class="stats-icon" style="background: linear-gradient(45deg, #ffc107, #ff8c00); color: white;">
                                <i class="fas fa-clock"></i>
                            </div>
                            <div class="stats-number"><?php echo $pendingExpenses; ?></div>
                            <div class="stats-label">Pending</div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stats-card">
                            <div class="stats-icon" style="background: linear-gradient(45deg, #28a745, #20c997); color: white;">
                                <i class="fas fa-check"></i>
                            </div>
                            <div class="stats-number"><?php echo $approvedExpenses; ?></div>
                            <div class="stats-label">Approved</div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stats-card">
                            <div class="stats-icon" style="background: linear-gradient(45deg, #dc3545, #e83e8c); color: white;">
                                <i class="fas fa-times"></i>
                            </div>
                            <div class="stats-number"><?php echo $rejectedExpenses; ?></div>
                            <div class="stats-label">Rejected</div>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-12">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h4>Recent Expenses</h4>
                            <a href="submit_expense.php" class="btn btn-primary btn-custom">
                                <i class="fas fa-plus me-2"></i>Submit New Expense
                            </a>
                        </div>
                        
                        <?php if (empty($expenses)): ?>
                            <div class="text-center py-5">
                                <i class="fas fa-receipt fa-3x text-muted mb-3"></i>
                                <h5 class="text-muted">No expenses yet</h5>
                                <p class="text-muted">Start by submitting your first expense</p>
                                <a href="submit_expense.php" class="btn btn-primary btn-custom">
                                    <i class="fas fa-plus me-2"></i>Submit Expense
                                </a>
                            </div>
                        <?php else: ?>
                            <?php foreach (array_slice($expenses, 0, 5) as $expense): ?>
                                <div class="expense-card <?php echo $expense['status']; ?>">
                                    <div class="row align-items-center">
                                        <div class="col-md-6">
                                            <h6 class="mb-1"><?php echo htmlspecialchars($expense['description']); ?></h6>
                                            <small class="text-muted">
                                                <i class="fas fa-calendar me-1"></i><?php echo date('M d, Y', strtotime($expense['expense_date'])); ?>
                                                <span class="mx-2">•</span>
                                                <i class="fas fa-tag me-1"></i><?php echo htmlspecialchars($expense['category_name']); ?>
                                            </small>
                                        </div>
                                        <div class="col-md-3 text-end">
                                            <div class="fw-bold fs-5"><?php echo htmlspecialchars($expense['display_amount']); ?></div>
                                        </div>
                                        <div class="col-md-3 text-end">
                                            <span class="status-badge status-<?php echo $expense['status']; ?>">
                                                <?php echo ucfirst($expense['status']); ?>
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                            
                            <?php if (count($expenses) > 5): ?>
                                <div class="text-center mt-3">
                                    <a href="my_expenses.php" class="btn btn-outline-primary">
                                        View All Expenses
                                    </a>
                                </div>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
