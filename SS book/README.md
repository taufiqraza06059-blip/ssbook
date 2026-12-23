# SSBook Campus Textbook Marketplace

A full-stack PHP & MySQL web application for buying and selling used campus textbooks.

## Structure
- `index.php` — Entry redirect to `frontend/index.php`
- `database/schema.sql` — MySQL/MariaDB database schema (`users`, `books`, `wishlist`, `orders`)
- `backend/` — Database connection, schema auto-migration, session/auth helpers, and POST handlers
  - `db.php`, `helpers.php`, `login.php`, `register.php`, `logout.php`
  - `add-book.php`, `update-book.php`, `book-action.php`, `wishlist.php`, `order.php`, `update-profile.php`
- `frontend/` — Server-rendered PHP pages and `style.css`
  - `index.php`, `search.php`, `book-detail.php`, `sell.php`, `edit-book.php`, `my-listings.php`, `profile.php`, `login.php`, `register.php`, `about.php`
- `uploads/` — Uploaded book cover images

## Running Locally
1. Ensure MySQL/MariaDB is running (`localhost`, user `root`, empty password, or set `SSBOOK_DB_HOST`, `SSBOOK_DB_USER`, `SSBOOK_DB_PASS`, `SSBOOK_DB_NAME`).
2. Start PHP's built-in server from the project root:
   ```powershell
   C:\xampp\php\php.exe -S localhost:8000
   ```
3. Open `http://localhost:8000` in your browser.
