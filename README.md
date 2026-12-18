# 🌱 AgroFarmer Ethiopia

**A Web-Based Agricultural Information and Management Platform for Ethiopian Farmers**

AgroFarmer Ethiopia is a PHP and MySQL-based web application designed to help Ethiopian farmers access agricultural information, explore farming guides, view crop information, and check agricultural market prices.

The platform also provides farmer accounts and an administrative dashboard for managing agricultural information.

## 🚀 Features

### Public Website
- Responsive homepage.
- Browse agricultural crops.
- Read farming guides.
- View agricultural market prices.
- Search crops, guides, and market information.
- Contact form for sending messages.

### Farmer Features
- Farmer registration and login.
- Secure password hashing.
- Farmer dashboard.
- View agricultural market information.
- Access farming guides and crop information.
- Secure logout.

### Administrator Features
- Secure administrator login.
- Administrative dashboard.
- Manage crops (add, edit, and delete).
- Manage farming guides.
- Manage market prices.
- Manage farmer accounts.
- View and manage contact messages.
- Image uploads for crops and guides.

## 🛠️ Technologies Used

| Technology | Purpose |
|---|---|
| HTML5 | Website structure |
| CSS3 | Styling and responsive design |
| JavaScript | Interactive features |
| PHP | Backend development |
| MySQL | Database management |
| Bootstrap / Custom CSS | Interface styling |
| XAMPP | Local development environment |
| Git & GitHub | Version control |

## 📁 Project Structure

```text
agrofarmer-ethiopia/
├── admin/
├── assets/
│   ├── css/
│   ├── images/
│   └── js/
├── config/
│   └── database.example.php
├── database/
│   └── agrofarmer_ethiopia.sql
├── farmer/
├── includes/
├── uploads/
├── crops.php
├── guides.php
├── index.php
└── market.php
```

## ⚙️ Installation and Setup

### Requirements
- XAMPP
- PHP 8.0 or later
- MySQL or MariaDB
- Web browser
- Git (optional)

### 1. Clone the repository

```bash
git clone https://github.com/Gemme-Dev/agrofarmer-ethiopia.git
```

### 2. Move the project

Place the project folder inside your XAMPP `htdocs` directory.

### 3. Start XAMPP

Start:
- Apache
- MySQL

### 4. Create the database

1. Open `http://localhost/phpmyadmin/`.
2. Create a database named `agrofarmer_ethiopia`.
3. Select the database.
4. Click Import.
5. Choose `database/agrofarmer_ethiopia.sql`.
6. Click Import.

### 5. Configure database connection

Copy `config/database.example.php` and rename the copy to `database.php`.

Edit the database credentials to match your local MySQL configuration.

### 6. Run the application

Open:

```text
http://localhost/agrofarmer-ethiopia/
```

## 🔐 Security

- Passwords are stored using PHP password hashing.
- Prepared statements are used for database queries.
- Role-based access control protects administrative pages.
- CSRF protection is implemented on administrative management operations.
- Database credentials are excluded from the public Git repository.

## 🎯 Project Objectives

- Improve access to agricultural information in Ethiopia.
- Help farmers learn modern farming practices.
- Provide accessible crop and market information.
- Support digital agricultural information management.
- Build a responsive and user-friendly agricultural platform.

## 🔮 Future Improvements

- Weather information and forecasts.
- Crop disease identification.
- Agricultural recommendations.
- Afaan Oromo and Amharic language support.
- Mobile application.
- Real-time agricultural market information.
- Location-based agricultural services.

## 👨‍💻 Developer

**Gemme-Dev**

GitHub: https://github.com/Gemme-Dev

## 📄 License

No license has been selected yet. All rights are reserved by the project owner unless a license is added.

---

**AgroFarmer Ethiopia – Supporting Ethiopian Farmers Through Technology.** 🌱