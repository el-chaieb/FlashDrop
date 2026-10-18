# ⚡ FlashDrop

A multi-category delivery web app (food, parcels, groceries, pharmacy) with three roles — **client, driver and admin** — order tracking, promo codes, loyalty points and a live driver map.

> Personal portfolio project, built for fun with **React** (frontend), **PHP** (REST API) and **MySQL**.
## 📸 Screenshots

![Home page](screenshots/home.png)
![Login and register](screenshots/login.png)
![Placing an order](screenshots/order.png)
![Admin dashboard](screenshots/admin.png)
![Driver panel](screenshots/driver.png)
---

## ✨ Features

**Clients**
- Register / log in (token-based authentication, bcrypt-hashed passwords)
- Browse products by category, search, add to favorites
- Cart with promo codes, checkout with delivery address and note
- Order history, order status timeline, cancel pending orders, "order again"
- Live driver tracking on a map (Leaflet + OpenStreetMap)
- Leave a star rating and review on delivered orders
- Loyalty points, in-app notifications, share order status on WhatsApp

**Drivers**
- Availability toggle (available / offline)
- Live location sharing while the dashboard is open
- See assigned orders, start delivery, mark as delivered

**Admin**
- Dashboard with revenue, orders by status, top products, promo usage
- Manage orders (change status, assign a driver)
- Manage products, promo codes, announcement banners and users (change roles, delete)

## 🧰 Tech stack

| Layer    | Technology                                                    |
|----------|---------------------------------------------------------------|
| Frontend | React 18 (loaded from a CDN, compiled in the browser by Babel), Leaflet |
| Backend  | PHP 8+ (PDO, prepared statements), JSON REST API              |
| Database | MySQL / MariaDB                                               |

No build step, no `npm install` — just a single `index.html` and a PHP backend.

## 📁 Project structure

```
flashdrop/
├── index.html              # the whole React frontend
├── backend/
│   ├── api/                # REST endpoints (auth, orders, products, ...)
│   ├── config/
│   │   └── db.example.php  # database settings template (copy to db.php)
│   └── middleware/
│       └── cors.php        # CORS, JSON helpers, authentication helpers
├── database/
│   └── schema.sql          # tables + demo data
├── .gitignore
├── LICENSE
└── README.md
```

## 🚀 Run it locally (XAMPP)

1. **Install [XAMPP](https://www.apachefriends.org/)** and start **Apache** and **MySQL** from its control panel.
2. **Copy the project folder** into XAMPP's web folder so it ends up at `htdocs/flashdrop/`
   (on Windows: `C:\xampp\htdocs\flashdrop\`).
3. **Create the database:** open <http://localhost/phpmyadmin> → **Import** tab → choose `database/schema.sql` → **Go**.
   This creates a database called `flashdrop`, all tables and demo data.
4. **Configure the connection:** in `backend/config/`, copy `db.example.php` and name the copy `db.php`.
   The defaults work with a fresh XAMPP (user `root`, empty password). Edit them if yours differ.
5. **Open** <http://localhost/flashdrop/> 🎉

> ⚠️ Open the site through `http://localhost/...`. Double-clicking `index.html` (a `file://` address) will not work because the PHP API needs a server.

### Demo accounts

| Role   | Email                   | Password    |
|--------|-------------------------|-------------|
| Admin  | admin@flashdrop.test    | `admin123`  |
| Driver | driver@flashdrop.test   | `driver123` |
| Client | client@flashdrop.test   | `client123` |

These exist **only for local testing**. Never use them on a public server.

Promo codes in the demo data: `FLASH10` (10% off orders over $10) and `WELCOME5` ($5 off orders over $20).

### Trying the full delivery flow

1. Log in as the **client**, add products to the cart and place an order.
2. Log in as the **admin** → *Orders* → assign the demo driver to the order.
3. Log in as the **driver** → press *Start Delivery* (allow location access in the browser).
4. Back as the **client**, open the order to see the live map, then mark it as delivered as the driver and leave a review.

## 🔌 API overview

All endpoints live in `backend/api/` and answer in JSON. Authenticated requests send the token in an `X-Auth-Token` header.

| Endpoint            | Methods                  | Who                         |
|---------------------|--------------------------|-----------------------------|
| `auth.php?action=`  | register, login, logout, me, update | public / logged in |
| `products.php`      | GET, POST, PUT, DELETE   | GET public, rest admin      |
| `categories.php`    | GET, POST, DELETE        | GET public, rest admin      |
| `orders.php`        | GET, POST, PUT           | logged in (role-aware)      |
| `driver.php`        | GET, PUT, POST           | client/driver/admin, driver |
| `promo.php`         | GET, POST, DELETE        | validate public, rest admin |
| `reviews.php`       | GET, POST                | logged in                   |
| `favorites.php`     | GET, POST, DELETE        | logged in                   |
| `notifications.php` | GET, PUT                 | logged in                   |
| `announcements.php` | GET, POST, DELETE        | GET public, rest admin      |
| `stats.php`         | GET                      | admin                       |
| `users.php`         | GET, PUT, DELETE         | admin                       |

## 🔒 Security notes

- Database credentials live in `backend/config/db.php`, which is **git-ignored**. Only `db.example.php` is committed.
- Passwords are hashed with bcrypt; all SQL uses prepared statements.
- To create your own admin: register a normal account, then in phpMyAdmin set that user's `role` to `admin`.
- `Access-Control-Allow-Origin` is `*` in `backend/middleware/cors.php`. This is fine for a local demo; restrict it to your own domain before deploying.

## ⚠️ Known limitations

This is a learning/portfolio project, not production software.

- Payment is "cash on delivery" only — there is no online payment.
- The order's delivery point is not geocoded, so the client map centers on a default location and shows the driver's marker and route only when the order has coordinates.
- Loyalty points are earned but cannot be redeemed yet.
- React and Babel run in the browser (no bundler), which is simple but slower than a production build.

## 💡 Ideas for the future

Geocode delivery addresses, redeem loyalty points, online payments, WebSocket-based live updates, a proper build setup (Vite) and automated tests.

## 📄 License

Released under the [MIT License](LICENSE).
