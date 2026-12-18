# 🌱 AgroFarmer Ethiopia

### A Web-Based Agricultural Information and Management Platform for Ethiopian Farmers

AgroFarmer Ethiopia is a responsive web application developed to improve access to agricultural information and digital services for Ethiopian farmers.

The platform allows visitors to explore agricultural crops, read farming guides, search agricultural market prices, and contact administrators. Registered farmers can access their accounts, while administrators can manage agricultural information through a dedicated dashboard.

## 🚀 Key Features

### 🌍 Public Website
- Responsive homepage for desktop and mobile devices.
- Browse agricultural crop information.
- Explore farming guides and agricultural practices.
- View agricultural market prices.
- Search crops, farming guides, and market information.
- Contact form for sending messages to administrators.

### 👨‍🌾 Farmer Features
- Farmer registration and login.
- Secure password hashing.
- Personal farmer dashboard.
- Access crop information and farming guides.
- View agricultural market information.
- Secure logout and session protection.

### 🛠️ Administrator Features
- Administrator authentication.
- Administrative dashboard with statistics.
- Add, edit, and delete crop information.
- Manage farming guides and upload images.
- Manage agricultural market prices.
- View and manage farmer accounts.
- View, search, and manage contact messages.
- Form validation and CSRF protection on management operations.

## 🧰 Technologies Used

| Technology | Purpose |
|---|---|
| HTML5 | Website structure |
| CSS3 | Styling and responsive layouts |
| JavaScript | Interactive functionality |
| PHP | Server-side development |
| MySQL | Database management |
| Bootstrap / Custom CSS | User interface styling |
| XAMPP | Local development environment |
| Git | Version control |
| GitHub | Source code hosting |

## 📂 Project Structure

```text
agrofarmer-ethiopia/
│
├── admin/
│   ├── dashboard.php
│   ├── login.php
│   ├── logout.php
│   ├── manage-crops.php
│   ├── manage-guides.php
│   ├── manage-market.php
│   ├── manage-farmers.php
│   └── manage-messages.php
│
├── assets/
│   ├── css/
│   ├── images/
│   └── js/
│
├── config/
│   └── database.example.php
│
├── database/
│   └── agrofarmer_ethiopia.sql
│
├── farmer/
│   ├── dashboard.php
│   ├── login.php
│   ├── register.php
│   └── logout.php
│
├── includes/
├── uploads/
│
├── crops.php
├── guides.php
├── index.php
└── market.php
```

## ⚙️ Installation and Setup

Follow these steps to run the project locally.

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

### 2. Move the project into XAMPP

Place the project folder inside your XAMPP `htdocs` directory.

### 3. Start Apache and MySQL

Open the XAMPP Control Panel and start:

- Apache
- MySQL

### 4. Create the database

1. Open `http://localhost/phpmyadmin/`.
2. Create a database named `agrofarmer_ethiopia`.
3. Select the newly created database.
4. Open the **Import** tab.
5. Select `database/agrofarmer_ethiopia.sql`.
6. Click **Import**.

### 5. Configure the database connection

1. Open the `config` folder.
2. Copy `database.example.php`.
3. Rename the copied file to `database.php`.
4. Update the database connection settings to match your local MySQL configuration.

**Important:** Keep `database.php` private. Never upload database passwords or other private credentials to GitHub.

### 6. Run the application

Open your browser and visit:

```text
http://localhost/agrofarmer-ethiopia/
```

## 🔐 Security

Security measures implemented in the application include:

- Password hashing and verification.
- Prepared SQL statements for database operations.
- Role-based access control for administrator and farmer accounts.
- CSRF token validation on protected forms and administrative management operations.
- Server-side input validation.
- Output escaping to reduce cross-site scripting risks.
- Session protection and session ID regeneration during authentication.
- Database credentials excluded from the public Git repository.

Security should be reviewed further before deploying the application to a public production server.

## 🧪 Testing

The application has been manually tested for:

- Farmer registration, login, and logout.
- Administrator login and dashboard access.
- Role-based page access.
- Crop management operations.
- Farming guide management and image uploads.
- Market price management.
- Farmer management and search.
- Contact message management and search.
- Public contact form submission.
- Public search functionality.
- Mobile responsiveness.

## 🎯 Project Objectives

- Improve access to agricultural information in Ethiopia.
- Help farmers access useful farming knowledge.
- Provide crop and agricultural market information.
- Support digital agricultural information management.
- Build an accessible and responsive agricultural platform.

## 🔮 Future Improvements

- Afaan Oromo and Amharic language support.
- Weather information and forecasts.
- Crop disease identification.
- Agricultural recommendation services.
- Mobile application.
- Real-time agricultural market information.
- Location-based agricultural services.

## 👨‍💻 Developer

**Gemme-Dev**

GitHub: https://github.com/Gemme-Dev

Project Repository: https://github.com/Gemme-Dev/agrofarmer-ethiopia

## 📄 License

No open-source license has been selected yet. All rights are reserved by the project owner unless a license is added.

---

**AgroFarmer Ethiopia — Supporting Ethiopian Farmers Through Technology. 🌱**