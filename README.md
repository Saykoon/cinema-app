# Moje Kino - Cinema Repertoire Management System

A web-based cinema management system for browsing movies, writing reviews, and managing users.

## Features

- Browse movie catalog
- Movie review system with star ratings
- User registration and login
- Admin panel for managing movies, users, and genres
- Responsive design

## Tech Stack

- **Backend:** PHP 8.1+, MySQL/MariaDB
- **Frontend:** HTML5, CSS3, JavaScript
- **Server:** Apache/Nginx

## Installation

### Requirements
- PHP 8.1 or newer
- MySQL 5.7+ or MariaDB 10.3+
- Apache/Nginx
- Composer (optional, for dev dependencies)

### Steps

1. **Clone the repository**
   ```bash
   git clone https://github.com/your-username/moje-kino.git
   cd moje-kino
   ```

2. **Configure the database**
   ```bash
   cp config/db.example.php config/db.php
   # Edit config/db.php and fill in your connection details
   ```

3. **Create the database**
   ```sql
   CREATE DATABASE moje_kino CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```

4. **Import database schema**
   ```bash
   mysql -u username -p moje_kino < database/schema.sql
   ```

5. **Set permissions** (Linux/macOS)
   ```bash
   chmod 755 images/
   chmod 644 *.php
   ```

6. **Configure your web server**
   - Set DocumentRoot to the project folder
   - Enable mod_rewrite (Apache)

## Configuration

### config/db.php
```php
$host = 'localhost';    // Database host
$db   = 'moje_kino';   // Database name
$user = 'db_username'; // Database user
$pass = 'db_password'; // Database password
```

## Development

### Install dev dependencies
```bash
composer install
```

### Run tests
```bash
composer test
```

### Code quality
```bash
composer cs-check   # Check coding standards
composer cs-fix     # Auto-fix issues
composer analyse    # Static analysis
```

## Project Structure

```
moje-kino/
├── admin*.php          # Admin panel pages
├── config/
│   ├── db.example.php  # Example DB config
│   └── db.php          # DB config (gitignored)
├── css/                # Stylesheets
├── js/                 # JavaScript
├── images/             # Movie images
├── index.php           # Homepage
├── movie.php           # Movie details
├── movies.php          # Movie listing
├── reviews.php         # Reviews
├── login.php           # Login
├── register.php        # Registration
└── profile.php         # User profile
```

## Security

- Prepared statements (SQL injection protection)
- Password hashing with `password_hash()`
- Input validation
- PHP sessions
- `config/db.php` is gitignored — never commit credentials

### Protect config on Apache
```apache
<Files "config/*">
    Order allow,deny
    Deny from all
</Files>
```

## Contributing

1. Fork the repository
2. Create a feature branch (`git checkout -b feature/AmazingFeature`)
3. Commit your changes (`git commit -m 'Add some AmazingFeature'`)
4. Push to the branch (`git push origin feature/AmazingFeature`)
5. Open a Pull Request

## License

MIT License. See [LICENSE](LICENSE) for details.
