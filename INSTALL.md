# Installation Guide: Jezebel

Jezebel is an Asterisk management interface designed for modern PHP environments.

## Prerequisites

- **PHP**: 8.4 or higher
- **Extensions**: `pdo`, `intl`, `fileinfo`, `zip`, `mbstring`, `curl`, `sqlite3` (if using SQLite)
- **Composer**: Latest version
- **Node.js & npm**: For frontend assets (Vite)
- **Asterisk**: 16+ recommended, with AMI and/or ARI enabled.

## Installation Steps

1. **Clone the repository**:
   ```bash
   git clone https://github.com/peopleandpixel/jezebel.git
   cd jezebel
   ```

2. **Install PHP dependencies**:
   ```bash
   composer install
   ```

3. **Install Frontend dependencies**:
   ```bash
   npm install
   ```

4. **Build Frontend assets**:
   ```bash
   npm run build
   ```

5. **Configure the application**:
   Copy the default configuration and adjust it to your environment:
   ```bash
   cp config/defaults.php config/local.php
   ```
   Edit `config/local.php` with your database credentials and Asterisk AMI/ARI settings.

6. **Database Migrations**:
   Run the migrations to set up your database schema:
   ```bash
   ./vendor/bin/phinx migrate
   ```

7. **Directory Permissions**:
   Ensure the following directories are writable by your web server:
   - `tmp/`
   - `var/`

8. **Web Server Setup**:
   Point your web server's document root to the `public/` directory.

   **Example for PHP's built-in server (for development):**
   ```bash
   php -S localhost:8080 -t public bin/server.php
   ```

## Asterisk Configuration

### AMI (Asterisk Manager Interface)
In `/etc/asterisk/manager.conf`:
```ini
[general]
enabled = yes
port = 5038
bindaddr = 0.0.0.0

[admin]
secret = admin
read = system,call,log,verbose,agent,user,config,dtmf,reporting,cdr,dialplan
write = system,call,agent,user,config,command,reporting,originate
```

### ARI (Asterisk REST Interface)
In `/etc/asterisk/ari.conf`:
```ini
[general]
enabled = yes

[admin]
password = admin
```

In `/etc/asterisk/http.conf`:
```ini
[general]
enabled = yes
bindaddr = 0.0.0.0
bindport = 8088
```
