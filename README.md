# Admin Panel (PHP MVC course project)

An admin panel in object-oriented PHP with its own MVC structure: users, account statuses, colors and e-mail settings.

![User list](docs/users.jpg)

## About this repository

I built this while following a PHP course by Cesar Szpak, from [Celke](https://celke.com.br). The architecture and most of the code come from the course, under the [MIT licence](adm/LICENSE.txt). After the course I reviewed the application and fixed the problems listed below.

## Features

- Sign-in, password reset by e-mail and optional registration with e-mail confirmation
- Users, profile and profile picture
- Account statuses, their colors, and the e-mail servers used to send messages

## What changed after the course

- Forms save only the fields they contain. Before, any extra field reached the database.
- Query parameters are passed as arrays instead of being built into a text string.
- Values are escaped before they reach the templates.
- Forms carry a session token, and records are deleted by a form instead of a link.
- Password reset links expire after one hour.
- Uploaded pictures are checked by their contents and receive a new name.
- Settings come from environment variables, and dependencies are no longer stored in Git.
- Tests use the application through a real server, on PHP 8.2 and 8.4.

## Stack

PHP 8.2+, MySQL or MariaDB, PHPMailer, and plain HTML, CSS and JavaScript.

## Structure

| Folder | Contents |
|---|---|
| `adm/core` | Settings, routing, templates and forms |
| `adm/app/adms/Controllers` | One class per page |
| `adm/app/adms/Models` | Rules and database access |
| `adm/app/adms/Views` | Templates |
| `layout_adm` | Static HTML of the interface |

The address chooses the class: `/list-users/index` opens `ListUsers::index()`.

## Run it

You need PHP 8.2+ with GD, Composer and an empty MySQL database.

```bash
git clone https://github.com/Woschbrayan/Adiministrativo.git
cd Adiministrativo/adm
composer install
export DB_NAME="admin_panel" DB_USER="root" DB_PASSWORD=""
php setup.php you@example.com
php -S localhost:8000 router.php
```

`setup.php` creates the tables and prints the password of the first administrator. Open http://localhost:8000.

| Variable | Default |
|---|---|
| `APP_URL` | `http://localhost:8000` |
| `DB_HOST`, `DB_PORT` | `127.0.0.1`, `3306` |
| `DB_NAME`, `DB_USER`, `DB_PASSWORD` | `celke`, `root`, empty |
| `ADMIN_EMAIL` | `admin@example.com` |
| `ALLOW_REGISTRATION` | `false` |

On Apache, point the site to `adm/`; the `.htaccess` file handles the addresses.

## Tests

The tests erase the tables of the database they use, so its name must end with `_test`.

```bash
DB_NAME=admin_panel_test vendor/bin/phpunit
```

## Limitations

- There are no roles: everyone who signs in can manage everything. Keep registration off unless that is acceptable.
- There is no limit on sign-in attempts.
- Passwords of e-mail servers are stored in the database without encryption.
