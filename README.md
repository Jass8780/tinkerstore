# Tinkerstore Quotation Management System

A comprehensive Online Quotation Management System built with Core PHP and SQLite database.

## Features

- **Login-based System**: Secure authentication using PHP sessions
- **Employee Dashboard**: Clean interface with welcome message and navigation cards
- **Item Master Module**: Complete CRUD operations for managing items
  - Auto-calculated selling price based on purchase price and profit percentage
  - Support for profit percentages: 5%, 10%, 15%
  - Category management
- **Bulk CSV Upload**: Import multiple items at once with validation
  - Duplicate item code detection
  - Detailed success and error reporting
- **Quotation Module**: Create and manage quotations
  - Search items by code or name
  - Add multiple items with quantities
  - Auto-calculate totals
  - View quotation details and print

## Requirements

- PHP 7.4 or higher
- SQLite extension enabled
- Web server (Apache/Nginx) or PHP built-in server

## Installation

1. **Extract/Copy the project** to your web server directory or local development environment

2. **Set Permissions** (Linux/Mac):
   ```bash
   chmod -R 755 tinkerstore-quotation-system
   chmod -R 777 data/
   ```

3. **Start the Application**:
   
   Using PHP built-in server:
   ```bash
   cd tinkerstore-quotation-system
   php -S localhost:8000
   ```
   
   Or configure your web server (Apache/Nginx) to point to the project directory.

4. **Access the Application**:
   - Open your browser and navigate to: `
   
   - You will be redirected to the login page

## Default Login Credentials

- **Username**: `admin`
- **Password**: `admin123`

**Important**: Change the default password after first login for security.

## Database

The system uses SQLite database which is automatically created in the `data/` directory on first run. The database schema includes:

- `users` - User accounts
- `items` - Item master data
- `quotations` - Quotation headers
- `quotation_items` - Quotation line items

## Project Structure

```
tinkerstore-quotation-system/
├── assets/
│   └── css/
│       └── style.css          # Main stylesheet
├── auth/
│   ├── login.php              # Login page
│   └── logout.php             # Logout handler
├── config/
│   ├── config.php             # Application configuration
│   └── database.php           # Database connection and schema
├── data/
│   └── tinkerstore.db        # SQLite database (auto-created)
├── includes/
│   ├── header.php             # Header navigation
│   └── footer.php             # Footer
├── items/
│   ├── index.php              # List all items
│   ├── add.php                # Add new item
│   ├── edit.php               # Edit item
│   ├── delete.php             # Delete item
│   └── upload.php             # Bulk CSV upload
├── quotation/
│   ├── create.php             # Create new quotation
│   ├── list.php               # List all quotations
│   ├── view.php               # View quotation details
│   └── search_items.php       # Item search API
├── dashboard.php              # Employee dashboard
├── index.php                  # Entry point
└── README.md                  # This file
```

## Usage Guide

### Managing Items

1. **Add Item**: Navigate to **Items > Add New Item**
   - Enter item code (must be unique)
   - Enter item name
   - Set purchase price
   - Select profit percentage (5%, 10%, or 15%)
   - Selling price is auto-calculated
   - Optionally add category

2. **Edit Item**: Click "Edit" button on any item in the list

3. **Delete Item**: Click "Delete" button (with confirmation)

4. **Bulk Upload**: 
   - Go to **Items > Bulk Upload CSV**
   - Download the sample CSV format
   - Prepare your CSV file with columns: item_code, item_name, purchase_price, profit_percentage, category
   - Upload and review results

### Creating Quotations

1. Navigate to **Quotation > Create New Quotation**

2. **Enter Customer Information**:
   - Customer name (required)
   - Email (optional)
   - Phone (optional)

3. **Add Items**:
   - Use the search box to find items by code or name
   - Click on an item from search results to add it
   - Adjust quantity as needed
   - Total is calculated automatically

4. **Save Quotation**:
   - Review the grand total
   - Click "Save Quotation"
   - A unique quotation number is generated

5. **View Quotations**:
   - Go to **Quotation > View All Quotations**
   - Click "View" to see details
   - Use "Print" button to print quotation

## CSV Upload Format

The CSV file should have the following columns (in order):

1. `item_code` - Unique item code (required)
2. `item_name` - Item name (required)
3. `purchase_price` - Purchase price, numeric (required)
4. `profit_percentage` - Must be 5, 10, or 15 (required)
5. `category` - Category name (optional)

**Example CSV:**
```csv
item_code,item_name,purchase_price,profit_percentage,category
ITEM001,Widget A,100.00,10,Electronics
ITEM002,Widget B,200.00,15,Accessories
ITEM003,Widget C,150.00,5,Electronics
```

**Note**: The first row should be headers. Duplicate item codes will be rejected.

## Selling Price Calculation

The selling price is automatically calculated using the formula:

```
selling_price = purchase_price + (purchase_price × profit_percentage / 100)
```

Example:
- Purchase Price: ₹100.00
- Profit Percentage: 10%
- Selling Price: ₹100.00 + (₹100.00 × 10 / 100) = ₹110.00

## Security Features

- Password hashing using PHP's `password_hash()`
- Session-based authentication
- Session timeout (30 minutes)
- Input sanitization
- SQL injection prevention using prepared statements
- XSS protection with `htmlspecialchars()`

## Customization

### Changing Colors

Edit `assets/css/style.css` and modify the CSS variables in `:root`:

```css
:root {
    --primary-color: #2563eb;  /* Change this */
    --primary-dark: #1e40af;   /* Change this */
    /* ... other variables */
}
```

### Modifying Profit Percentages

Edit `config/config.php`:

```php
define('PROFIT_PERCENTAGES', [5, 10, 15, 20]); // Add more options
```

## Troubleshooting

### Database Permission Errors

Ensure the `data/` directory is writable:
```bash
chmod 777 data/
```

### Session Issues

Check PHP session configuration in `php.ini`:
- `session.save_path` should be writable
- `session.gc_maxlifetime` controls session timeout

### File Upload Errors

- Check `upload_max_filesize` in `php.ini`
- Ensure `data/` directory is writable
- Maximum CSV file size: 5MB

## Browser Support

- Chrome (latest)
- Firefox (latest)
- Safari (latest)
- Edge (latest)

## Future Enhancements

Potential features for future versions:
- PDF export for quotations
- Email quotation to customer
- Advanced reporting and analytics
- Multi-user roles and permissions
- Item images
- Customer management module
- Quotation templates

## License

This project is built for Tinkerstore. All rights reserved.

## Support

For issues or questions, please contact the development team.

---

**Version**: 1.0.0  
**Last Updated**: 2026

