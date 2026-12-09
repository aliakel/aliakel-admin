# AliAkel Admin

**AliAkel Admin** (`aliakel/aliakel-admin`) is a modern Laravel admin panel builder — grids, forms, trees, and widgets with a Tailwind-based UI, RTL support, and a clean developer API.

Built and maintained by **Eng. Ali Akel**.

---

## Features

- Model grids with filters, export, batch actions, and inline editing
- Form builder with rich fields (including richtext, subcards, multi-column layouts)
- Tree menus, auth, roles & permissions
- Widgets (box, form, tabs, info boxes, and more)
- Feather icons, Flatpickr dates, Quill rich text
- Full RTL layout support

## Requirements

- PHP `>= 8.0`
- Laravel `>= 10`

## Installation

```bash
composer require aliakel/aliakel-admin
```

Publish config and assets:

```bash
php artisan vendor:publish --provider="AliAkel\Admin\AdminServiceProvider"
```

Install admin tables and default admin user:

```bash
php artisan admin:install
```

Open `/admin` in the browser (default path is configurable in `config/admin.php`).

### Local path package (development)

```json
{
  "repositories": [
    {
      "type": "path",
      "url": "/path/to/aliakel-admin",
      "options": { "symlink": true }
    }
  ],
  "require": {
    "aliakel/aliakel-admin": "dev-main"
  }
}
```

## Namespace

```php
use AliAkel\Admin\Facades\Admin;
use AliAkel\Admin\Form;
use AliAkel\Admin\Grid;
use AliAkel\Admin\Layout\Content;
```

## Assets (CSS)

Frontend styles are built with Tailwind:

```bash
npm install
npm run build:css
```

Output: `resources/assets/laravel-admin/admin.css`

## Config

Main settings live in `config/admin.php`:

- Panel name & logo
- Route prefix & middleware
- Auth guard & models
- Upload disk
- Theme / accent colors
- Locale & RTL

## Login rate limit

5 login attempts per IP address per minute. Change it in `config/admin.php` (`login_throttle`) or with `ADMIN_LOGIN_MAX_ATTEMPTS`. Behind a proxy or load balancer, configure Laravel's trusted proxies, otherwise all admins share the proxy's IP.

## Two-factor authentication

On by default: after login every admin must set up an authenticator app before using the panel.

```dotenv
ADMIN_2FA_ENABLED=true   # false turns the feature off
ADMIN_2FA_FORCE=true     # false makes it optional (user menu > Two-factor authentication)
ADMIN_2FA_TRUST_DAYS=30  # "Trust this device" skips the code in that browser for N days, 0 hides it
```

When upgrading an existing app, add the new columns. Two-factor stays inactive until they exist:

```bash
php artisan vendor:publish --tag=laravel-admin-migrations
php artisan migrate
```

If an admin loses both their device and recovery codes: `php artisan admin:reset-two-factor {username}`.

## Author

| | |
|---|---|
| **Name** | Eng. Ali Akel |
| **Email** | [aliakel1991@gmail.com](mailto:aliakel1991@gmail.com) |
| **Phone** | [+963 936 301 412](tel:+963936301412) |
| **Package** | `aliakel/aliakel-admin` |

## License

MIT
