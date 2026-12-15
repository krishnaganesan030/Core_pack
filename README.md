# Women's Accessories E-Commerce Platform

A Laravel 13 + Filament 5 e-commerce backend and admin panel for a women's accessories store, featuring a full REST API for the storefront, GST tax slab calculation (CGST/SGST vs. IGST), a 5-stage Order Status Auto-Scheduler, dynamic Site Content & CMS management with static/dynamic placeholder resolution, Email Templates, and an interactive Commerce Dashboard.

---

## Tech Stack & Package Versions

### Backend (`composer.json`)
| Package | Version | Purpose |
| :--- | :--- | :--- |
| `php` | `^8.3` | Runtime |
| `laravel/framework` | `^13.17` | Core framework & REST API |
| `filament/filament` | `^5.0` | Admin panel (`/admin`) |
| `spatie/laravel-medialibrary` | `^11.23` | Media library & file management |
| `maatwebsite/excel` | `^4.0` | Excel/CSV import & export |
| `railsware/mailtrap-php` | `^3.18` | Mailtrap email integration |
| `symfony/http-client` | `^8.1` | HTTP client |
| `nyholm/psr7` | `^1.8` | PSR-7 HTTP message implementation |
| `laravel/tinker` | `^3.0` | Interactive REPL |

### Development Dependencies (`composer.json`)
- `phpunit/phpunit` `^12.5.12`
- `laravel/pint` `^1.27`
- `laravel/pail` `^1.2.5`
- `laravel/boost` `^2.10`
- `laravel/pao` `^1.0.6`
- `nunomaduro/collision` `^8.6`
- `fakerphp/faker` `^1.23`
- `mockery/mockery` `^1.6`

### Frontend & Build (`package.json`)
- `vite` `^8.0.0`
- `tailwindcss` `^4.0.0`
- `@tailwindcss/vite` `^4.0.0`
- `laravel-vite-plugin` `^3.1`
- `concurrently` `^10.0.3`

---

## Key Features

- **Admin Panel (`/admin`)**:
  - **Commerce Dashboard**: KPI cards, 3D bar/line analytics charts, category hierarchy, contact inquiries & newsletter signups summary, recent orders/customers, and slide-over filter drawer.
  - **Catalog**: Products, Categories, Media Library.
  - **Sales**: Orders (with 5-stage tracking & invoice download), Taxes (order-total GST slabs `< ₹2,500` → `5%`, `>= ₹2,500` → `18%`, with automatic CGST/SGST split for same-state and IGST for inter-state).
  - **Content**: Journal Categories, Journal, CMS Pages (policies & rich-text HTML), FAQ Categories, FAQs, Site Content Editor (`home`, `about`, `contact`, `footer`, `product_detail`, `order_return`, `order_cancel`, `tax_invoice` / Invoice, `cart_checkout`, auth pages, empty states), and Placeholder Variables.
  - **Support & Email**: Contact Messages & Newsletter Subscriptions (with unread badges), Email Templates (dynamic + static placeholders).
  - **System**: Store Settings, Order Status Auto-Scheduler (5 stages: `Order placed` → `Shipped` → `In transit` → `Out for delivery` → `Delivered`), Users, Notifications, Activity Logs.
- **Storefront & Customer REST API (`/api/...`)**:
  - Customer Auth (Register, Login, OTP, Forgot/Reset Password, Profile, Addresses)
  - Storefront & Site Settings (Header, Footer, Company/Site Info, Logos, Design, Banners, Auth Pages, Empty States, Policies, FAQs, Journal)
  - Catalog & Products (Search, Category/Price/Attribute filtering, Pagination)
  - Cart, Wishlist, Checkout Quote (with live GST breakdown), Orders, Tracking, Invoice, Cancellations, and Returns (including product image upload)
  - Contact Us (`POST /api/contact`) & Newsletter Subscribe (`POST /api/newsletter/subscribe`)

---

## Local Setup

1. **Install dependencies**:
   ```bash
   composer install
   npm install
   ```

2. **Environment configuration**:
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
   Configure your MySQL connection in `.env` (`DB_CONNECTION=mysql`, `DB_HOST=127.0.0.1`, `DB_PORT=3306`, `DB_DATABASE=women_accessories_3`, `DB_USERNAME=root`, `DB_PASSWORD=...`).

3. **Run migrations & seeders**:
   ```bash
   php artisan migrate --seed
   php artisan storage:link
   ```
   Active seeders in `DatabaseSeeder`:
   - `BlogCategorySeeder`, `BlogSeeder`
   - `FaqCategorySeeder`, `FaqSeeder`
   - `PolicySeeder`
   - `PlaceholderVariableSeeder`
   - `LiveSiteContentSeeder` (uses `database/seeders/data/live_site_content.json`)
   - `EmailTemplateSeeder`

4. **Create an Admin User**:
   ```bash
   php artisan make:filament-user
   ```

5. **Build assets & clear caches**:
   ```bash
   npm run build
   php artisan optimize:clear
   ```

6. **Run the application**:
   ```bash
   php artisan serve
   php artisan schedule:work
   ```
   Admin panel: `http://127.0.0.1:8000/admin`

---

## API Collection

Import `Women's Accessories 3- API.postman_collection.json` into Postman to test all storefront, customer, cart/checkout, order, contact, and newsletter endpoints.
