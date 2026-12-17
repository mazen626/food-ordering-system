# QuickBite — Food Ordering System

A simple PHP + MySQL food ordering web app built as a team project. Customers can browse the menu, add items to a cart, and place an order; an admin panel lets staff manage menu items and update order status.

## Live Demo

[QuickBite — live site](https://st202412022.infinityfreeapp.com/food_ordering/index.php)

## Screenshot

![QuickBite homepage](docs/screenshot.png)

## Features

- Browse the menu with live data pulled from MySQL
- Add items to a session-based shopping cart, adjust quantities, and remove items
- Checkout with customer name and phone number, saved as an order with line items
- Admin login to add, edit, and delete menu items
- Admin view of all orders with the ability to update delivery status
- CSRF-token protection on cart and checkout actions, with prepared statements throughout to prevent SQL injection

## Tech Stack

- PHP (mysqli)
- MySQL
- Bootstrap 5 (via CDN)
- Bootstrap Icons

## Project Structure

```
├── admin.php              # Admin login, menu management, order status updates
├── cart.php               # Cart view, checkout, and order placement
├── index.php              # Homepage and main menu listing
├── menu.php               # Standalone menu browse/search prototype (not linked from the main nav — see Known Limitations)
├── db.php                 # Database connection settings
├── schema.sql             # Database schema and starter menu data
├── assets/css/style.css   # Custom styles on top of Bootstrap
└── includes/
    ├── header.php          # Shared navigation/header
    └── footer.php          # Shared footer
```

## Setup

1. Clone this repository.
2. Create a MySQL database on your host.
3. Import `schema.sql` into that database (via phpMyAdmin's SQL tab, or `mysql -u user -p database_name < schema.sql`). If your hosting doesn't allow `CREATE DATABASE`/`USE` directly from SQL, create the database first through your host's control panel, then run the rest of the file inside it.
4. Edit `db.php` with your own database host, username, password, and database name:
   ```php
   $db_host = "your_host_here";
   $db_user = "your_username_here";
   $db_pass = "your_password_here";
   $db_name = "your_database_name_here";
   ```
5. Upload the project files to your web host (or run locally with XAMPP/MAMP), and visit `index.php`.

## Security Note

`db.php` holds real database credentials. Don't commit real credentials to a public repository. If this project is ever public, rotate the database password and keep `db.php` out of version control (for example via `.gitignore`), or load the values from environment variables instead.

## Known Limitations

- `menu.php` is an early, separate attempt at a menu browsing page using a different (PDO-based, normalized) schema than the rest of the app. It isn't linked from the navigation and won't run as-is against `schema.sql`.

## License

MIT — see [LICENSE](LICENSE).
