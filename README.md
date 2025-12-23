# Jezebel — Asterisk made godless easy.

[![License](https://img.shields.io/github/license/peopleandpixel/jezebel)](LICENSE)
[![PHP Version](https://img.shields.io/badge/php-%3E%3D8.4-8892bf.svg)](https://www.php.net/)

Jezebel is a modern, high-performance management interface for Asterisk PBX. Designed with a "godless easy" philosophy, it strips away the complexity of traditional telephony management and provides a sleek, developer-centric experience.

## ✨ Features

- **Built for PHP 8.4**: Uses the latest language features like Property Hooks for clean code.
- **Slim 4 & PHP-DI**: Minimalist core with powerful dependency injection.
- **Vite & Tailwind CSS**: A blazing fast frontend that's easy to customize.
- **Latte 3 Templates**: Intuitive and secure templating.
- **Full Asterisk Control**: Integrated support for AMI (Manager Interface) and ARI (REST Interface).
- **Modular architecture**: Easily extend the core with your own modules.

## 🚀 Quick Start

```bash
# Clone the repo
git clone https://github.com/peopleandpixel/jezebel.git
cd jezebel

# Install dependencies
composer install
npm install

# Build assets
npm run build

# Configure
cp config/defaults.php config/local.php
# Edit config/local.php with your settings

# Migrate DB
./vendor/bin/phinx migrate

# Start development server
php -S localhost:8080 -t public bin/server.php
```

## 📖 Documentation

For detailed information, feature guides, and advanced configuration, visit our **[Wiki](https://github.com/peopleandpixel/jezebel/wiki)**.

- [Home](https://github.com/peopleandpixel/jezebel/wiki/Home)
- [Installation Guide](https://github.com/peopleandpixel/jezebel/wiki/Installation)
- [Features Overview](https://github.com/peopleandpixel/jezebel/wiki/Features)

## 🤝 Contributing

Contributions are welcome! Please feel free to submit a Pull Request.

## ⚖️ License

Jezebel is open-sourced software licensed under the [GPL-3.0-or-later](LICENSE) license.
