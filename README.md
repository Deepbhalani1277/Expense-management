<<<<<<< HEAD
# Expense Management System

A comprehensive expense management system built with PHP, HTML, CSS, and JavaScript. This system provides a complete solution for managing employee expenses, approvals, and reimbursements with modern UI and advanced features.

## Features

### 🔐 Authentication & User Management
- **Auto-company creation** on first signup with country-based currency
- **Role-based access control** (Admin, Manager, Employee)
- **User management** with manager relationships
- **Secure authentication** with password hashing

### 💰 Expense Management
- **Multi-currency support** with automatic conversion
- **Receipt upload** with image support
- **Expense categorization** with custom categories
- **Expense history** and status tracking

### ✅ Approval Workflow
- **Multi-level approvals** with configurable sequences
- **Manager approval** with conditional rules
- **Approval comments** and notifications
- **Status tracking** (Pending, Approved, Rejected)

### 🤖 Advanced Features
- **OCR Receipt Scanning** - Automatically extract expense details from receipt images
- **Currency Conversion** - Real-time exchange rates with caching
- **Export Functionality** - CSV and Excel export options
- **Responsive Design** - Mobile-first modern UI

### 📊 Admin Features
- **User management** - Create and manage employees/managers
- **Approval rules** - Configure conditional approval workflows
- **Company settings** - Manage categories and currencies
- **Analytics dashboard** - View expense statistics and reports

## Installation

### Prerequisites
- PHP 7.4 or higher
- MySQL 5.7 or higher
- Web server (Apache/Nginx)
- XAMPP/WAMP/LAMP (for local development)

### Setup Instructions

1. **Clone the repository**
   ```bash
   git clone <repository-url>
   cd Expensemanagement
   ```

2. **Database Setup**
   - Create a MySQL database named `expense_management`
   - Import the database schema:
   ```bash
   mysql -u root -p expense_management < database/schema.sql
   ```

3. **Configuration**
   - Update database credentials in `config/database.php`
   - Ensure upload directory permissions:
   ```bash
   mkdir uploads/receipts
   chmod 755 uploads/receipts
   ```

4. **Web Server Setup**
   - Place the project in your web server directory
   - For XAMPP: `C:\xampp\htdocs\Expensemanagement`
   - For Apache: `/var/www/html/Expensemanagement`

5. **Access the Application**
   - Open your browser and navigate to:
   - `http://localhost/Expensemanagement`

## Usage

### First Time Setup
1. **Register** as the first user (creates company and admin account)
2. **Login** with your credentials
3. **Create users** through the admin panel
4. **Configure approval workflows** as needed

### For Employees
1. **Submit expenses** with receipt images
2. **Use OCR feature** for automatic data extraction
3. **Track approval status** in real-time
4. **View expense history** and reports

### For Managers
1. **Approve/Reject** expenses with comments
2. **Configure approval rules** for your team
3. **Monitor team expenses** and analytics

### For Admins
1. **Manage users** and roles
2. **Configure company settings**
3. **Set up approval workflows**
4. **Export data** for reporting

## API Endpoints

### OCR Processing
- **POST** `/api/ocr_process.php` - Process receipt images with OCR

### Currency Conversion
- **GET** `/api/currency_convert.php?from=USD&to=EUR&amount=100` - Convert currencies

## Database Schema

### Core Tables
- `companies` - Company information and settings
- `users` - User accounts with roles and relationships
- `expenses` - Expense records with status tracking
- `expense_categories` - Categorization of expenses
- `approval_workflows` - Approval process configuration
- `expense_approvals` - Individual approval records
- `currency_rates` - Cached exchange rates

## Security Features

- **Password hashing** with PHP's password_hash()
- **SQL injection protection** with prepared statements
- **Session management** with secure cookies
- **File upload validation** with type and size limits
- **Role-based access control** throughout the application

## Customization

### Adding New Categories
```sql
INSERT INTO expense_categories (company_id, name, description) 
VALUES (1, 'New Category', 'Category description');
```

### Configuring Approval Rules
- Edit approval workflows in the admin panel
- Set up conditional rules based on amount thresholds
- Configure multi-step approval processes

### Styling Customization
- Modify CSS in individual PHP files
- Update color schemes in the style sections
- Customize the gradient backgrounds and card designs

## OCR Integration

The system includes OCR functionality for automatic receipt processing. To enable real OCR:

1. **Google Vision API**
   ```php
   // Replace the simulateOCRProcessing method in includes/ocr.php
   // with actual Google Vision API calls
   ```

2. **AWS Textract**
   ```php
   // Integrate with AWS Textract for receipt processing
   ```

3. **Azure Computer Vision**
   ```php
   // Use Azure Computer Vision API for text extraction
   ```

## Currency Conversion

The system uses the ExchangeRate-API for real-time currency conversion:

- **Base URL**: `https://api.exchangerate-api.com/v4/latest/`
- **Caching**: Rates are cached in the database for performance
- **Fallback**: Default rate of 1.0 if API is unavailable

## Export Features

### CSV Export
- **URL**: `/export.php?format=csv`
- **Filters**: Add `&status=approved` for specific status
- **Format**: Standard CSV with headers

### Excel Export
- **URL**: `/export.php?format=excel`
- **Format**: HTML table format compatible with Excel

## Troubleshooting

### Common Issues

1. **Database Connection Error**
   - Check database credentials in `config/database.php`
   - Ensure MySQL service is running
   - Verify database exists and is accessible

2. **File Upload Issues**
   - Check directory permissions: `chmod 755 uploads/receipts`
   - Verify PHP upload limits in php.ini
   - Ensure sufficient disk space

3. **OCR Not Working**
   - Check file upload permissions
   - Verify image format is supported
   - Review error logs for API issues

4. **Currency Conversion Fails**
   - Check internet connectivity
   - Verify API endpoint is accessible
   - Review cached rates in database

### Performance Optimization

1. **Database Indexing**
   ```sql
   CREATE INDEX idx_expenses_employee ON expenses(employee_id);
   CREATE INDEX idx_expenses_status ON expenses(status);
   CREATE INDEX idx_approvals_expense ON expense_approvals(expense_id);
   ```

2. **File Storage**
   - Consider using cloud storage (AWS S3, Google Cloud)
   - Implement image compression for receipts
   - Set up CDN for faster file access

3. **Caching**
   - Enable PHP opcache
   - Cache currency rates in database
   - Use Redis for session storage

## Contributing

1. Fork the repository
2. Create a feature branch
3. Make your changes
4. Test thoroughly
5. Submit a pull request

## License

This project is licensed under the MIT License - see the LICENSE file for details.

## Support

For support and questions:
- Create an issue in the repository
- Check the troubleshooting section
- Review the code comments for implementation details

## Roadmap

### Planned Features
- [ ] Mobile app integration
- [ ] Advanced reporting dashboard
- [ ] Email notifications
- [ ] Multi-language support
- [ ] API rate limiting
- [ ] Advanced OCR with machine learning
- [ ] Integration with accounting software
- [ ] Real-time notifications
- [ ] Advanced analytics and insights

---

**Built with ❤️ using PHP, Bootstrap, and modern web technologies.**
=======
# Expense-management
>>>>>>> 24d5d2d707d834ca3e1ad2075abf9a413809fe4e
