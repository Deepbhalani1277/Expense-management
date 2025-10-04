<?php
require_once 'includes/auth.php';
require_once 'includes/expense.php';

$auth = new Auth();
$auth->requireLogin();

$expense = new Expense();
$error = '';
$success = '';

// Get categories
$database = new Database();
$db = $database->getConnection();
$stmt = $db->prepare("SELECT * FROM expense_categories WHERE company_id = ?");
$stmt->execute([$_SESSION['company_id']]);
$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

if ($_POST) {
    $amount = $_POST['amount'] ?? '';
    $currency = $_POST['currency'] ?? '';
    $categoryId = $_POST['category_id'] ?? '';
    $description = $_POST['description'] ?? '';
    $expenseDate = $_POST['expense_date'] ?? '';
    
    if (empty($amount) || empty($currency) || empty($categoryId) || empty($description) || empty($expenseDate)) {
        $error = 'Please fill in all required fields';
    } else {
        // Handle file upload
        $receiptImage = null;
        if (isset($_FILES['receipt']) && $_FILES['receipt']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = 'uploads/receipts/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }
            
            $fileName = uniqid() . '_' . $_FILES['receipt']['name'];
            $uploadPath = $uploadDir . $fileName;
            
            if (move_uploaded_file($_FILES['receipt']['tmp_name'], $uploadPath)) {
                $receiptImage = $uploadPath;
            }
        }
        
        $result = $expense->submitExpense($_SESSION['user_id'], $amount, $currency, $categoryId, $description, $expenseDate, $receiptImage);
        
        if ($result['success']) {
            $success = 'Expense submitted successfully!';
        } else {
            $error = $result['message'];
        }
    }
}

// Get currencies
$currencies = ['USD', 'EUR', 'GBP', 'INR', 'CAD', 'AUD', 'JPY', 'SGD', 'AED'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Submit Expense with OCR - Expense Management System</title>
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
        .form-container {
            background: white;
            border-radius: 20px;
            padding: 40px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            margin: 20px 0;
        }
        .form-header {
            text-align: center;
            margin-bottom: 30px;
        }
        .form-header h2 {
            color: #333;
            font-weight: 700;
            margin-bottom: 10px;
        }
        .form-control {
            border: 2px solid #e9ecef;
            border-radius: 10px;
            padding: 12px 15px;
            font-size: 16px;
            transition: all 0.3s ease;
        }
        .form-control:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
        }
        .btn-submit {
            background: linear-gradient(45deg, #667eea, #764ba2);
            border: none;
            border-radius: 10px;
            padding: 12px 30px;
            font-weight: 600;
            font-size: 16px;
            transition: all 0.3s ease;
        }
        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }
        .ocr-upload-area {
            border: 2px dashed #667eea;
            border-radius: 15px;
            padding: 40px;
            text-align: center;
            transition: all 0.3s ease;
            cursor: pointer;
            background: #f8f9ff;
        }
        .ocr-upload-area:hover {
            border-color: #764ba2;
            background: #f0f2ff;
        }
        .ocr-upload-area.dragover {
            border-color: #764ba2;
            background: #e8ebff;
        }
        .ocr-results {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
            margin-top: 20px;
            display: none;
        }
        .ocr-field {
            background: white;
            border: 1px solid #e9ecef;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 15px;
        }
        .ocr-field label {
            font-weight: 600;
            color: #495057;
            margin-bottom: 5px;
        }
        .ocr-field input, .ocr-field select {
            border: none;
            background: transparent;
            width: 100%;
            font-size: 16px;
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
        .loading {
            display: none;
        }
        .spinner-border-sm {
            width: 1rem;
            height: 1rem;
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
                    <a href="submit_expense_ocr.php" class="sidebar-item active">
                        <i class="fas fa-camera me-3"></i>OCR Submit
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
                <div class="form-container">
                    <div class="form-header">
                        <i class="fas fa-camera fa-3x text-primary mb-3"></i>
                        <h2>Submit Expense with OCR</h2>
                        <p>Upload a receipt image and let our AI extract the details automatically</p>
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

                    <!-- OCR Upload Section -->
                    <div class="ocr-upload-area" id="ocrUploadArea">
                        <i class="fas fa-cloud-upload-alt fa-3x text-primary mb-3"></i>
                        <h4>Upload Receipt Image</h4>
                        <p class="text-muted">Click to upload or drag and drop your receipt image</p>
                        <p class="text-muted">Supports: JPG, PNG, PDF (Max 5MB)</p>
                        <input type="file" id="receiptImage" accept="image/*,.pdf" style="display: none;">
                        <div class="loading" id="ocrLoading">
                            <div class="spinner-border text-primary" role="status">
                                <span class="visually-hidden">Processing...</span>
                            </div>
                            <p class="mt-2">Processing receipt with AI...</p>
                        </div>
                    </div>

                    <!-- OCR Results -->
                    <div class="ocr-results" id="ocrResults">
                        <h5 class="mb-3"><i class="fas fa-magic me-2"></i>AI Extracted Data</h5>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="ocr-field">
                                    <label>Amount</label>
                                    <input type="number" id="ocrAmount" step="0.01" readonly>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="ocr-field">
                                    <label>Currency</label>
                                    <select id="ocrCurrency">
                                        <?php foreach ($currencies as $curr): ?>
                                            <option value="<?php echo $curr; ?>"><?php echo $curr; ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="ocr-field">
                                    <label>Date</label>
                                    <input type="date" id="ocrDate">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="ocr-field">
                                    <label>Category</label>
                                    <select id="ocrCategory">
                                        <option value="">Select Category</option>
                                        <?php foreach ($categories as $category): ?>
                                            <option value="<?php echo $category['id']; ?>"><?php echo htmlspecialchars($category['name']); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="ocr-field">
                            <label>Description</label>
                            <input type="text" id="ocrDescription" placeholder="Expense description">
                        </div>
                        <div class="text-center">
                            <button class="btn btn-primary" onclick="useOCRData()">
                                <i class="fas fa-check me-2"></i>Use This Data
                            </button>
                            <button class="btn btn-outline-secondary ms-2" onclick="clearOCRResults()">
                                <i class="fas fa-times me-2"></i>Clear
                            </button>
                        </div>
                    </div>

                    <!-- Manual Form -->
                    <form method="POST" enctype="multipart/form-data" id="expenseForm">
                        <hr class="my-4">
                        <h5 class="mb-3">Expense Details</h5>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="amount" class="form-label">Amount *</label>
                                    <input type="number" class="form-control" id="amount" name="amount" 
                                           value="<?php echo htmlspecialchars($_POST['amount'] ?? ''); ?>" 
                                           step="0.01" min="0" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="currency" class="form-label">Currency *</label>
                                    <select class="form-control" id="currency" name="currency" required>
                                        <option value="">Select Currency</option>
                                        <?php foreach ($currencies as $curr): ?>
                                            <option value="<?php echo $curr; ?>" 
                                                    <?php echo (($_POST['currency'] ?? '') === $curr) ? 'selected' : ''; ?>>
                                                <?php echo $curr; ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="category_id" class="form-label">Category *</label>
                                    <select class="form-control" id="category_id" name="category_id" required>
                                        <option value="">Select Category</option>
                                        <?php foreach ($categories as $category): ?>
                                            <option value="<?php echo $category['id']; ?>" 
                                                    <?php echo (($_POST['category_id'] ?? '') == $category['id']) ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($category['name']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="expense_date" class="form-label">Expense Date *</label>
                                    <input type="date" class="form-control" id="expense_date" name="expense_date" 
                                           value="<?php echo htmlspecialchars($_POST['expense_date'] ?? date('Y-m-d')); ?>" required>
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="description" class="form-label">Description *</label>
                            <textarea class="form-control" id="description" name="description" rows="3" 
                                      placeholder="Describe your expense..." required><?php echo htmlspecialchars($_POST['description'] ?? ''); ?></textarea>
                        </div>

                        <div class="mb-4">
                            <label class="form-label">Receipt Image (Optional)</label>
                            <input type="file" class="form-control" id="receipt" name="receipt" accept="image/*,.pdf">
                        </div>

                        <div class="text-center">
                            <button type="submit" class="btn btn-primary btn-submit">
                                <i class="fas fa-paper-plane me-2"></i>Submit Expense
                            </button>
                            <a href="dashboard.php" class="btn btn-outline-secondary ms-3">Cancel</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const ocrUploadArea = document.getElementById('ocrUploadArea');
        const receiptImage = document.getElementById('receiptImage');
        const ocrLoading = document.getElementById('ocrLoading');
        const ocrResults = document.getElementById('ocrResults');
        
        // Click to upload
        ocrUploadArea.addEventListener('click', () => {
            receiptImage.click();
        });
        
        // File selection
        receiptImage.addEventListener('change', (e) => {
            if (e.target.files.length > 0) {
                processOCR(e.target.files[0]);
            }
        });
        
        // Drag and drop
        ocrUploadArea.addEventListener('dragover', (e) => {
            e.preventDefault();
            ocrUploadArea.classList.add('dragover');
        });
        
        ocrUploadArea.addEventListener('dragleave', (e) => {
            e.preventDefault();
            ocrUploadArea.classList.remove('dragover');
        });
        
        ocrUploadArea.addEventListener('drop', (e) => {
            e.preventDefault();
            ocrUploadArea.classList.remove('dragover');
            const files = e.dataTransfer.files;
            if (files.length > 0) {
                processOCR(files[0]);
            }
        });
        
        function processOCR(file) {
            // Show loading
            ocrLoading.style.display = 'block';
            ocrResults.style.display = 'none';
            
            const formData = new FormData();
            formData.append('receipt', file);
            
            fetch('api/ocr_process.php', {
                method: 'POST',
                body: formData
            })
            .then(response => {
                console.log('Response status:', response.status);
                return response.json();
            })
            .then(data => {
                console.log('OCR Response:', data);
                ocrLoading.style.display = 'none';
                
                if (data.success) {
                    // Populate OCR results
                    document.getElementById('ocrAmount').value = data.data.amount;
                    document.getElementById('ocrCurrency').value = data.data.currency;
                    document.getElementById('ocrDate').value = data.data.date;
                    document.getElementById('ocrDescription').value = data.data.description;
                    
                    // Set category based on merchant
                    const categorySelect = document.getElementById('ocrCategory');
                    const categoryOptions = categorySelect.options;
                    for (let i = 0; i < categoryOptions.length; i++) {
                        if (categoryOptions[i].textContent === data.data.category) {
                            categoryOptions[i].selected = true;
                            break;
                        }
                    }
                    
                    ocrResults.style.display = 'block';
                } else {
                    alert('OCR processing failed: ' + data.message);
                }
            })
            .catch(error => {
                ocrLoading.style.display = 'none';
                console.error('Error:', error);
                alert('OCR processing failed. Please try again.');
            });
        }
        
        function useOCRData() {
            // Copy OCR data to form
            document.getElementById('amount').value = document.getElementById('ocrAmount').value;
            document.getElementById('currency').value = document.getElementById('ocrCurrency').value;
            document.getElementById('expense_date').value = document.getElementById('ocrDate').value;
            document.getElementById('description').value = document.getElementById('ocrDescription').value;
            document.getElementById('category_id').value = document.getElementById('ocrCategory').value;
            
            // Hide OCR results
            ocrResults.style.display = 'none';
        }
        
        function clearOCRResults() {
            ocrResults.style.display = 'none';
            receiptImage.value = '';
        }
    </script>
</body>
</html>
