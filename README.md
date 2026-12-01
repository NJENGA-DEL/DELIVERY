git # Delivery Management System

A PHP/MySQL delivery management web application with role-based dashboards for **admins**, **customers**, and **riders**. The system supports order creation, rider assignment, order tracking, inventory/item management, reporting, and M-Pesa payment handling (sandbox-style confirmation flow plus a callback endpoint).

## Table of Contents

- [Overview](#overview)
- [Features](#features)
  - [Authentication & Access Control](#authentication--access-control)
  - [Customer Features](#customer-features)
  - [Admin Features](#admin-features)
  - [Rider Features](#rider-features)
  - [Payments](#payments)
- [Tech Stack](#tech-stack)
- [Project Structure](#project-structure)
- [Requirements](#requirements)
- [Installation & Setup](#installation--setup)
- [Configuration](#configuration)
- [Database](#database)
  - [Inferred Tables](#inferred-tables)
  - [Inferred Schema Notes](#inferred-schema-notes)
- [Application Workflows](#application-workflows)
- [M-Pesa Integration Notes](#m-pesa-integration-notes)
- [Security & Operational Notes](#security--operational-notes)
- [Known Gaps / Development Notes](#known-gaps--development-notes)

## Overview

This repository contains a server-rendered PHP application for managing a delivery workflow:

1. A customer registers/logs in.
2. The customer creates an order by selecting items, pickup location, and delivery location.
3. An admin reviews orders, assigns riders, manages inventory, and views reports/payments.
4. A rider updates delivery progress.
5. Customers track order status and complete payment.

The app uses PHP sessions for authentication and PDO for database access.

## Features

### Authentication & Access Control

- **User registration** (`authentication/register.php`)
  - Creates customer accounts.
  - Validates required fields and password confirmation.
  - Checks for duplicate emails.
  - Stores passwords using `password_hash()`.
  - Auto-logs in the user after registration.
- **User login** (`authentication/login.php`)
  - Authenticates by email/password using `password_verify()`.
  - Stores session data: `user_id`, `role`, `name`, `wallet_balance`.
  - Redirects by role:
    - `customer` → `customer/customer_dashboard.php`
    - `admin` → `admin/admin_dashboard.php`
    - `rider` → `rider/rider_dashboard.php`
- **Logout** (`authentication/logout.php`)
- **Role middleware** (`middleware/authmiddleware.php`)
  - `isAuthenticated()`
  - `isAdmin()`
  - `isRider()`
  - `isCustomer()`

### Customer Features

- **Dashboard** (`customer/customer_dashboard.php`)
  - Stats: total orders, delivered orders, active/pending-accepted orders.
  - Notification indicator for accepted orders.
  - Quick navigation to order, payment, tracking, and report pages.
- **Create order** (`customer/create_order.php`, `customer/create_order.html`)
  - Select pickup and delivery locations.
  - Add one or more items from inventory.
  - Displays item price and stock in the UI.
  - Calculates grand total and stores order + order items in a transaction.
- **My orders** (`customer/my_orders.php`)
- **Order tracking** (`customer/tracking.php`)
  - Lists customer orders with status badges.
  - Shows timeline entries from `tracking_logs`.
- **Payments** (`customer/payment_confirm.php`)
  - Lists orders with pending payment status.
  - Sandbox-style "Pay with M-Pesa" action that marks order as paid and records a transaction.
- **Notifications** (`customer/get_notifications.php`, `customer/get_notification_count.php`, `customer/mark_notification.php`)
- **Customer report** (`customer/customer_report.php`)
- **Dashboard stats endpoint** (`customer/dashboard_stats.php`)

### Admin Features

- **Dashboard** (`admin/admin_dashboard.php`)
  - Stats: total/pending/delivered/cancelled orders, total customers/riders, total revenue.
- **Order management** (`admin/admin_orders.php`, `admin/admin_order_view.php`)
- **Assign rider to order** (`admin/assign_order.php`)
  - Lists pending orders and available riders.
  - Creates a delivery assignment and updates order status to `assigned`.
- **Customer management** (`admin/admin_customer.php`, `admin/admin_customer_view.php`)
- **Rider management** (`admin/admin_riders.php`, `admin/admin_rider_view.php`)
- **Payment/transaction view** (`admin/admin_payments.php`)
  - Lists records from `customer_transaction` joined with users.
- **Reports** (`admin/admin_reports.php`)
  - System overview, financial metrics, order status breakdown, inventory summary, low-stock items.
- **Inventory/items** (`admin/admin_list_items.php`)
  - Lists items with price, stock, and totals.
  - Links to item view/edit pages (referenced by UI).

### Rider Features

- **Dashboard** (`rider/rider_dashboard.php`)
  - Stats: total assigned, active, delivered orders.
  - Recent orders.
  - Rider notifications with seen/unseen handling.
- **My orders** (`rider/my_order.php`, `rider/rider_view_order.php`)
- **Update order status**
  - `orders/update_status.php`: form-based status update for assigned/in-transit orders; writes to `tracking_logs`.
  - `rider/update_order_status.php`: JSON endpoint for updating order status for the logged-in rider.
- **Tracking view** (`rider/rider_tracking.php`)

### Payments

- **Sandbox payment confirmation** (`customer/payment_confirm.php`)
  - Marks pending orders as paid.
  - Inserts a `customer_transaction` debit record.
- **M-Pesa callback handler** (`customer/mpesa_callback.php`)
  - Receives Safaricom STK callback JSON.
  - Logs callbacks to files.
  - On successful payment (`ResultCode === 0`), attempts to:
    - mark the order as paid,
    - insert a `customer_transaction` record.
  - Returns JSON acknowledgment to Safaricom.
- **Test/log artifacts**
  - `orders/mpesa_test.log`
  - Callback code writes `mpesa_callback_log.txt`, `mpesa_callback_error_log.txt`, `mpesa_callback_failed.txt` in `customer/`.

## Tech Stack

- **Backend:** PHP (procedural style, server-rendered pages)
- **Database:** MySQL/MariaDB (accessed via PDO)
- **Frontend:** HTML, CSS, vanilla JavaScript
- **Auth:** PHP sessions
- **Payments:** M-Pesa STK callback handling + sandbox payment confirmation UI
- **Web server:** Apache/Nginx/PHP built-in server (any PHP-capable server)

## Project Structure

```text
.
├── .gitignore
├── admin/
│   ├── admin_customer.php
│   ├── admin_customer_view.php
│   ├── admin_dashboard.php
│   ├── admin_list_items.php
│   ├── admin_order_view.php
│   ├── admin_orders.php
│   ├── admin_payments.php
│   ├── admin_reports.php
│   ├── admin_rider_view.php
│   ├── admin_riders.php
│   └── assign_order.php
├── authentication/
│   ├── auth.css
│   ├── auth.html
│   ├── login.php
│   ├── logout.php
│   ├── register.php
│   └── temp.php
├── config/
│   └── db_example.php          # Example DB config; real config/db.php is gitignored
├── customer/
│   ├── create_order.html
│   ├── create_order.php
│   ├── customer_dashboard.php
│   ├── customer_report.php
│   ├── dashboard.css
│   ├── dashboard_stats.php
│   ├── get_notification_count.php
│   ├── get_notifications.php
│   ├── mark_notification.php
│   ├── mpesa_callback.php
│   ├── my_orders.php
│   ├── payment_confirm.php
│   └── tracking.php
├── middleware/
│   └── authmiddleware.php
├── orders/
│   ├── mpesa_test.log
│   ├── test.php
│   └── update_status.php
└── rider/
    ├── dashboard_rider.css
    ├── my_order.php
    ├── rider_dashboard.php
    ├── rider_tracking.php
    ├── rider_view_order.php
    ├── temp.php
    └── update_order_status.php
```

## Requirements

- **PHP** 8.0+ recommended (code uses features like `match`; PHP 8+ is required)
- **MySQL** or **MariaDB**
- **PDO MySQL extension** enabled (`pdo_mysql`)
- A web server configured to serve PHP files (Apache, Nginx + PHP-FPM, or PHP built-in server)

## Installation & Setup

1. **Clone the repository**

   ```bash
   git clone <your-repo-url>
   cd Delivery
   ```

2. **Create the database configuration**

   Copy the example config and update credentials:

   ```bash
   cp config/db_example.php config/db.php
   ```

   Edit `config/db.php` to match your environment.

3. **Create and configure the database**

   - Create a MySQL/MariaDB database.
   - Create the required tables (see [Database](#database)).
   - Ensure your DB user has read/write permissions.

   > This repository does not currently include an SQL migration/schema dump. The schema below is inferred from application queries.

4. **Serve the application**

   Example using PHP built-in server from the project root:

   ```bash
   php -S localhost:8000
   ```

   Then open:

   ```text
   http://localhost:8000/authentication/auth.html
   ```

5. **Create initial users**

   - Register a customer through the UI (`authentication/auth.html`).
   - For admin/rider accounts, insert users directly into the `users` table with appropriate `role` values (`admin`, `rider`, `customer`) and a `password_hash()`-generated password.

## Configuration

### Database config

`config/db.php` is gitignored and should be created locally. The example file shows:

```php
<?php
$host = 'localhost';
$db   = 'your_database';
$user = 'your_username';
$pass = 'your_password';
```

The application expects `config/db.php` to provide a PDO connection in `$conn`, since all modules include it as:

```php
include '../config/db.php'; // or __DIR__ . '/../config/db.php'
```

A typical working `config/db.php` should look like:

```php
<?php
$host = 'localhost';
$db   = 'your_database';
$user = 'your_username';
$pass = 'your_password';
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $conn = new PDO($dsn, $user, $pass, $options);
} catch (PDOException $e) {
    die('Database connection failed.');
}
```

> Adjust paths/credentials for your environment. Do not commit real credentials.

## Database

### Inferred Tables

Based on queries in the codebase, the application expects these tables:

| Table | Purpose |
|---|---|
| `users` | User accounts and roles (`admin`, `customer`, `rider`), wallet balance |
| `items` | Inventory items available for ordering |
| `orders` | Customer orders, status, totals, payment status, locations |
| `order_items` | Line items for each order |
| `deliveries` | Rider-to-order assignment records |
| `tracking_logs` | Order status timeline/history |
| `customer_transaction` | Payment/transaction records |
| `notifications` | Customer/general notifications (referenced by file names/queries pattern) |
| `rider_notifications` | Rider notifications with seen state |

### Inferred Schema Notes

The exact schema is **not included** in this repo. Below are key columns inferred from code usage (not a complete SQL definition):

#### `users`
- `id` (PK)
- `f_name`, `l_name`
- `email` (unique)
- `password`
- `role` (`admin` | `customer` | `rider`)
- `wallet_balance`

#### `items`
- `id` (PK)
- `name`
- `price`
- `quantity_in_stock`
- `created_at`

#### `orders`
- `id` (PK)
- `customer_id` (FK → users.id)
- `rider_id` (used by rider queries/endpoints; may be present)
- `pickup_location`
- `delivery_location`
- `status` (e.g. `pending`, `accepted`, `assigned`, `in_transit`/`in-progress`, `delivered`, `cancelled`)
- `payment_status` (e.g. `pending`, `paid`)
- `total`
- `created_at`

#### `order_items`
- `id` (PK, likely)
- `order_id` (FK → orders.id)
- `item_id` (FK → items.id)
- `quantity`
- `price`

#### `deliveries`
- `id` (PK, likely)
- `order_id` (FK → orders.id)
- `rider_id` (FK → users.id)

#### `tracking_logs`
- `id` (PK, likely)
- `order_id` (FK → orders.id)
- `status`
- `timestamp`
- `remarks`

#### `customer_transaction`
- `id` (PK)
- `customer_id` (FK → users.id)
- `order_id` (FK → orders.id)
- `type` (e.g. `debit`)
- `amount`
- `description`
- `created_at`

#### `rider_notifications`
- `id` (PK)
- `rider_id` (FK → users.id)
- `message`
- `is_seen`
- `created_at`

> **Important:** Validate and finalize the schema before production use. Some code paths suggest status naming variations (`in_transit` vs `in-progress`, `accepted` vs `assigned`) and dual assignment representations (`orders.rider_id` and `deliveries` table).

## Application Workflows

### Customer order flow

1. Customer logs in/registers.
2. Customer creates an order from available items.
3. Order and order items are saved; total is computed.
4. Admin assigns a rider to a pending order.
5. Rider updates status as delivery progresses.
6. Tracking logs are recorded and visible to the customer.
7. Customer pays pending order (sandbox payment confirmation).

### Admin operations flow

1. Admin logs in.
2. Reviews dashboard metrics.
3. Manages orders/customers/riders/items.
4. Assigns riders to pending orders.
5. Reviews transactions and system reports.

### Rider flow

1. Rider logs in.
2. Views assigned/active/delivered stats.
3. Opens assigned orders.
4. Updates order status; tracking log entries are added.

## M-Pesa Integration Notes

The codebase contains M-Pesa-related logic in two places:

- `customer/payment_confirm.php` - **sandbox-style** payment confirmation in the UI. It updates order/payment records directly after form submission.
- `customer/mpesa_callback.php` - **callback endpoint** intended to receive Safaricom STK Push callbacks.

### Callback behavior (`customer/mpesa_callback.php`)

- Reads raw POST body and decodes JSON.
- Logs raw callback payloads to `customer/mpesa_callback_log.txt`.
- On successful result code, extracts metadata and attempts to locate order ID from `TransactionDesc` (`Order<id>`).
- Updates `orders.payment_status` to `paid` and inserts a `customer_transaction`.
- Responds with `{ "ResultCode": 0, "ResultDesc": "Received successfully" }`.

### Before using M-Pesa in a real environment

- Add proper request validation/authentication for callbacks.
- Use HTTPS and secure endpoint exposure.
- Avoid logging sensitive payment payloads in plaintext files.
- Make order reference extraction robust (prefer explicit account reference mapping).
- Add idempotency protection to prevent duplicate transaction inserts on repeated callbacks.
- Store and verify `CheckoutRequestID`/`MerchantRequestID` mappings.

## Security & Operational Notes

- **DB credentials:** `config/db.php` is ignored by Git; keep real credentials out of version control.
- **Password handling:** uses `password_hash()` / `password_verify()` - good baseline.
- **Prepared statements:** most DB queries use PDO prepared statements.
- **Session auth:** role checks are enforced by middleware in many pages; verify all endpoints/pages consistently enforce authorization.
- **Input validation:** basic validation exists, but production hardening is recommended (CSRF tokens, stricter server-side validation, output escaping everywhere).
- **Error handling:** some files `die()`/expose raw errors; avoid exposing internal errors in production.
- **File uploads:** no upload handling reviewed, but image assets exist in folders - ensure proper validation if uploads are added.
- **Logs:** callback logs may contain sensitive data; store outside web root and rotate/protect them.

## Known Gaps / Development Notes

- No SQL schema/migration file is included; database setup must be created manually.
- No Composer dependency management or framework structure; this is a plain PHP app.
- Some pages reference links/files not present in the repository snapshot (e.g., item view/edit pages linked from admin list items). Verify and add missing pages as needed.
- Status naming appears inconsistent across modules (`in_transit` vs `in-progress`, `accepted` vs `assigned/pending`). Standardize status enums in code and DB.
- `authentication/auth.html` includes PHP session snippets; serving `.html` through plain static hosting will not execute PHP. Use a PHP-capable setup or rename to `.php`.
- Payment flow includes both sandbox confirmation and M-Pesa callback logic; clarify the intended production flow.
- There are `temp.php` files in modules that may be unused and should be cleaned up if not needed.

---

If you extend this project, consider adding: SQL migrations, environment-based config, CSRF protection, centralized routing, consistent status constants/enums, and automated tests.