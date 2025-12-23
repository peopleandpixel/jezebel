# Installation Guide

Follow these steps to get Jezebel up and running.

## Prerequisites

- **PHP**: 8.4 or higher
- **Extensions**: `pdo`, `intl`, `fileinfo`, `zip`, `mbstring`, `curl`, `sqlite3`
- **Composer**: Latest version
- **Node.js & npm**: For frontend assets
- **Asterisk**: 16+ recommended, with AMI and/or ARI enabled.

## Step-by-Step Installation

### 1. Clone the repository
```bash
git clone https://github.com/peopleandpixel/jezebel.git
cd jezebel
```

### 2. Install PHP dependencies
```bash
composer install
```

### 3. Install & Build Frontend
```bash
npm install
npm run build
```

### 4. Configure Jezebel
Copy the default configuration:
```bash
cp config/defaults.php config/local.php
```
Edit `config/local.php` to include your database and Asterisk credentials.

### 5. Database Migrations
```bash
./vendor/bin/phinx migrate
```

### 6. Permissions
Ensure `tmp/` and `var/` are writable by your web server.

### 7. Run it!
Point your web server to the `public/` directory. For development, you can use:
```bash
php -S localhost:8080 -t public bin/server.php
```

---
[Back to Home](Home)
