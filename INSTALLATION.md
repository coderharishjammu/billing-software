# NIVA ENTERPRISES Billing Software

## Install on XAMPP

1. Copy `billing-software` into `xampp/htdocs/`.
2. Start Apache and MySQL from XAMPP.
3. Open phpMyAdmin and import `database/niva_billing.sql`.
4. Edit `includes/config.php` if your MySQL username/password is different.
5. Install DomPDF from the project folder:

```bash
composer install
```

6. Open `http://localhost/billing-software/`.

## Updating an Existing Installation

If you already imported the old database, do not re-import the full SQL file because it can remove existing data.

1. Copy the updated project files into `xampp/htdocs/billing-software`.
2. Open phpMyAdmin.
3. Select database `niva_billing`.
4. Import this migration file once:

```text
database/update_2026_06_business_modules.sql
```

This adds suppliers, purchases, expenses, payments, customer ledger, activity logs, UPI ID, monthly target, and invoice payment status.

## Login

- Email: `admin@niva.local`
- Password: `admin123`

## Notes

- Logo uploads are saved in `uploads/`.
- Database backups are downloaded from the Settings page.
- CSV report export opens in Excel. For native `.xlsx`, import the CSV into Excel and save as workbook.
