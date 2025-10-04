<?php
require_once 'includes/auth.php';

$auth = new Auth();
$auth->requireRole('admin');

$database = new Database();
$db = $database->getConnection();

$error = '';
$success = '';

// Handle user creation
if ($_POST && isset($_POST['action']) && $_POST['action'] === 'create_user') {
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    $firstName = $_POST['first_name'] ?? '';
    $lastName = $_POST['last_name'] ?? '';
    $role = $_POST['role'] ?? '';
    $managerId = $_POST['manager_id'] ?? null;
    $isManagerApprover = isset($_POST['is_manager_approver']) ? 1 : 0;
    
    // Convert empty string to null for manager_id
    if (empty($managerId)) {
        $managerId = null;
    }
    
    // Validate manager_id if provided
    if ($managerId && !empty($managerId)) {
        $stmt = $db->prepare("SELECT id FROM users WHERE id = ? AND company_id = ?");
        $stmt->execute([$managerId, $_SESSION['company_id']]);
        if ($stmt->rowCount() === 0) {
            $error = 'Selected manager does not exist';
        }
    }
    
    if (empty($email) || empty($password) || empty($firstName) || empty($lastName) || empty($role)) {
        $error = 'Please fill in all required fields';
    } elseif (empty($error)) {
        try {
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $db->prepare("INSERT INTO users (company_id, email, password, first_name, last_name, role, manager_id, is_manager_approver) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$_SESSION['company_id'], $email, $hashedPassword, $firstName, $lastName, $role, $managerId, $isManagerApprover]);
            $success = 'User created successfully';
        } catch (Exception $e) {
            $error = 'Failed to create user: ' . $e->getMessage();
        }
    }
}

// Get all users
$stmt = $db->prepare("SELECT * FROM users WHERE company_id = ? ORDER BY role, first_name");
$stmt->execute([$_SESSION['company_id']]);
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get managers for dropdown
$stmt = $db->prepare("SELECT id, first_name, last_name FROM users WHERE company_id = ? AND (role = 'manager' OR role = 'admin') ORDER BY first_name");
$stmt->execute([$_SESSION['company_id']]);
$managers = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get all expenses
$stmt = $db->prepare("
    SELECT e.*, u.first_name, u.last_name, ec.name as category_name,
           CASE WHEN e.currency != c.currency THEN CONCAT(e.amount, ' ', e.currency, ' (', ROUND(e.amount * er.rate, 2), ' ', c.currency, ')') 
                ELSE CONCAT(e.amount, ' ', e.currency) END as display_amount
    FROM expenses e 
    JOIN users u ON e.employee_id = u.id
    JOIN expense_categories ec ON e.category_id = ec.id
    JOIN companies c ON u.company_id = c.id
    LEFT JOIN currency_rates er ON e.currency = er.target_currency AND c.currency = er.base_currency
    WHERE u.company_id = ?
    ORDER BY e.created_at DESC
");
$stmt->execute([$_SESSION['company_id']]);
$allExpenses = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel - Expense Management System</title>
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
        .admin-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 20px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
        }
        .stats-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.08);
            text-align: center;
            transition: transform 0.3s ease;
        }
        .stats-card:hover {
            transform: translateY(-5px);
        }
        .stats-number {
            font-size: 2.5rem;
            font-weight: 700;
            color: #667eea;
        }
        .user-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 15px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.05);
            border-left: 4px solid;
        }
        .user-card.admin {
            border-left-color: #dc3545;
        }
        .user-card.manager {
            border-left-color: #ffc107;
        }
        .user-card.employee {
            border-left-color: #28a745;
        }
        .role-badge {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            text-transform: uppercase;
        }
        .role-admin {
            background: #f8d7da;
            color: #721c24;
        }
        .role-manager {
            background: #fff3cd;
            color: #856404;
        }
        .role-employee {
            background: #d4edda;
            color: #155724;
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
        .btn-custom {
            background: linear-gradient(45deg, #667eea, #764ba2);
            border: none;
            border-radius: 8px;
            padding: 8px 20px;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        .btn-custom:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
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
                    <a href="approvals.php" class="sidebar-item">
                        <i class="fas fa-check-circle me-3"></i>Approvals
                    </a>
                    <a href="admin.php" class="sidebar-item active">
                        <i class="fas fa-cogs me-3"></i>Admin Panel
                    </a>
                </div>
            </div>
            
            <div class="col-md-9">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h4>Admin Panel</h4>
                    <button class="btn btn-primary btn-custom" data-bs-toggle="modal" data-bs-target="#createUserModal">
                        <i class="fas fa-user-plus me-2"></i>Create User
                    </button>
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

                <!-- Statistics -->
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="stats-card">
                            <div class="stats-number"><?php echo count($users); ?></div>
                            <div class="text-muted">Total Users</div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stats-card">
                            <div class="stats-number"><?php echo count(array_filter($users, function($u) { return $u['role'] === 'manager'; })); ?></div>
                            <div class="text-muted">Managers</div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stats-card">
                            <div class="stats-number"><?php echo count(array_filter($users, function($u) { return $u['role'] === 'employee'; })); ?></div>
                            <div class="text-muted">Employees</div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stats-card">
                            <div class="stats-number"><?php echo count($allExpenses); ?></div>
                            <div class="text-muted">Total Expenses</div>
                        </div>
                    </div>
                </div>

                <!-- Users Management -->
                <div class="admin-card">
                    <h5 class="mb-3">Users Management</h5>
                    <div class="row">
                        <?php foreach ($users as $user): ?>
                            <div class="col-md-6 mb-3">
                                <div class="user-card <?php echo $user['role']; ?>">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <div>
                                            <h6 class="mb-1"><?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?></h6>
                                            <small class="text-muted"><?php echo htmlspecialchars($user['email']); ?></small>
                                        </div>
                                        <span class="role-badge role-<?php echo $user['role']; ?>">
                                            <?php echo ucfirst($user['role']); ?>
                                        </span>
                                    </div>
                                    <?php if ($user['is_manager_approver']): ?>
                                        <div class="mt-2">
                                            <span class="badge bg-info">Manager Approver</span>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Recent Expenses -->
                <div class="admin-card">
                    <h5 class="mb-3">Recent Expenses</h5>
                    <?php if (empty($allExpenses)): ?>
                        <p class="text-muted">No expenses submitted yet.</p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Employee</th>
                                        <th>Description</th>
                                        <th>Amount</th>
                                        <th>Category</th>
                                        <th>Date</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach (array_slice($allExpenses, 0, 10) as $expense): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($expense['first_name'] . ' ' . $expense['last_name']); ?></td>
                                            <td><?php echo htmlspecialchars($expense['description']); ?></td>
                                            <td><?php echo htmlspecialchars($expense['display_amount']); ?></td>
                                            <td><?php echo htmlspecialchars($expense['category_name']); ?></td>
                                            <td><?php echo date('M d, Y', strtotime($expense['expense_date'])); ?></td>
                                            <td>
                                                <span class="badge bg-<?php echo $expense['status'] === 'approved' ? 'success' : ($expense['status'] === 'rejected' ? 'danger' : 'warning'); ?>">
                                                    <?php echo ucfirst($expense['status']); ?>
                                                </span>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Create User Modal -->
    <div class="modal fade" id="createUserModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Create New User</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="create_user">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="first_name" class="form-label">First Name *</label>
                                    <input type="text" class="form-control" id="first_name" name="first_name" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="last_name" class="form-label">Last Name *</label>
                                    <input type="text" class="form-control" id="last_name" name="last_name" required>
                                </div>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="email" class="form-label">Email *</label>
                            <input type="email" class="form-control" id="email" name="email" required>
                        </div>
                        <div class="mb-3">
                            <label for="password" class="form-label">Password *</label>
                            <input type="password" class="form-control" id="password" name="password" required>
                        </div>
                        <div class="mb-3">
                            <label for="role" class="form-label">Role *</label>
                            <select class="form-control" id="role" name="role" required>
                                <option value="">Select Role</option>
                                <option value="employee">Employee</option>
                                <option value="manager">Manager</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="manager_id" class="form-label">Manager (Optional)</label>
                            <select class="form-control" id="manager_id" name="manager_id">
                                <option value="">Select Manager</option>
                                <?php foreach ($managers as $manager): ?>
                                    <option value="<?php echo $manager['id']; ?>">
                                        <?php echo htmlspecialchars($manager['first_name'] . ' ' . $manager['last_name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="is_manager_approver" name="is_manager_approver">
                                <label class="form-check-label" for="is_manager_approver">
                                    Is Manager Approver
                                </label>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Create User</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
