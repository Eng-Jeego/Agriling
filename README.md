# AgriLink

**Agricultural Market Price and Farmer Connection System**

> Connecting Farmers, Markets & Consumers.  
> A smarter way to grow, trade and shop.

Web application for **Jamhuriya University of Science & Technology**  
Faculty of Computer Science & IT · Course: Web Application Development (PHP & MySQL) · Class **CA23s**

## Project description

AgriLink is a PHP and MySQL marketplace that connects farmers, wholesalers, retailers and consumers. Farmers publish harvests, administrators record daily market prices, buyers send purchase requests, and consumers plan shopping lists with a live cost calculator.

All listings, prices and orders are stored in MySQL. The system does **not** process online payments.

## Objectives

- Give farmers a simple way to publish harvest quantity and price.
- Publish and compare daily agricultural prices across markets.
- Let wholesalers and retailers request stock from farmers.
- Help consumers estimate shopping costs from real market prices.
- Demonstrate required PHP/MySQL coursework skills (sessions, cookies, CRUD, validation, PDO).

## Features

- Public home page with dynamic harvests and prices
- User registration (all required fields, photo upload, validation)
- Login, logout, Remember Me, forgot password
- Session expiry after **5 minutes** of inactivity
- Role dashboards: Administrator, Farmer, Wholesaler, Retailer, Consumer
- CRUD for users, categories, crops, markets, products, prices, requests, orders
- Market price comparison (kg, ½ kg, ¼ kg, pcs)
- Shopping calculator and saved shopping lists
- Buyer requests → orders (`orders` + `order_items`)
- Activity log and simple reports
- Password hashing, prepared statements, CSRF, XSS escaping, secure uploads

## Technology stack

| Layer | Technology |
| --- | --- |
| Backend | Native PHP (PDO) |
| Database | MySQL (`agrilink_db`) |
| Frontend | HTML5, CSS3, JavaScript, Bootstrap 5 |
| Environment | XAMPP + Visual Studio Code |

## Installation

1. Install XAMPP and copy this folder to `C:\xampp\htdocs\Agrilink`.
2. Start **Apache** and **MySQL** in the XAMPP Control Panel.
3. Import the database (phpMyAdmin → Import, or command line):

```text
C:\xampp\mysql\bin\mysql.exe -u root < C:\xampp\htdocs\Agrilink\database\agrilink_db.sql
```

4. Open [http://localhost/Agrilink/](http://localhost/Agrilink/)

Default XAMPP MySQL user is `root` with an empty password (`config/database.php`).

## Default test accounts

Password for every sample user: **`Password123`**

| Role | Username |
| --- | --- |
| Administrator | `admin` |
| Farmer | `farmer1` |
| Wholesaler | `wholesale1` |
| Retailer | `retailer1` |
| Consumer | `consumer1` |

To create a new administrator later, log in as `admin` and use **Users → Add user**.

## How to test (quick)

1. Register a new consumer and log in (session cookie is created).
2. Stay idle for 5 minutes on a dashboard page — you should be sent to login with an expiry message.
3. Log in as `farmer1`, add or edit a product, then log in as `wholesale1` and send a request.
4. Accept the request as the farmer — an order is created.
5. Log in as `consumer1`, calculate a tomato cost at Bakara Market, and save it to a list.

## Project structure

```text
Agrilink/
├── admin/          Administrator CRUD and reports
├── farmer/         Harvests, requests, orders
├── buyer/          Wholesaler & retailer tools
├── consumer/       Calculator and shopping lists
├── auth/           Login, register, logout, password reset
├── config/         PDO connection and bootstrap
├── includes/       Shared PHP (header, auth, helpers)
├── assets/         CSS and JavaScript
├── uploads/        Profile and product images
├── database/       agrilink_db.sql
└── index.php       Public home page
```

## Group members

| Name | ID | Role |
| --- | --- | --- |
| *Add student name* | | |
| *Add student name* | | |
| *Add student name* | | |

## Screenshots

Add screenshots of the home page, login, admin dashboard, farmer products, price comparison and shopping calculator here before submission.

## GitHub

Push this folder to your group repository and paste the repository URL in the coursework submission form.
