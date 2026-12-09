<?php

use Modules\Admin\Encore\Controllers\AuthController;

return [

    /*
    |--------------------------------------------------------------------------
    | AliAkel Admin name
    |--------------------------------------------------------------------------
    |
    | This value is the name of AliAkel Admin, This setting is displayed on the
    | login page.
    |
    */
    'name' => 'ProDev',

    /*
    |--------------------------------------------------------------------------
    | AliAkel Admin logo
    |--------------------------------------------------------------------------
    |
    | The logo of all admin pages. You can also set it as an image by using a
    | `img` tag, eg '<img src="http://logo-url" alt="Admin logo">'.
    |
    */
    'logo' => '<b>ProDev</b> admin',

    /*
    |--------------------------------------------------------------------------
    | AliAkel Admin mini logo
    |--------------------------------------------------------------------------
    |
    | The logo of all admin pages when the sidebar menu is collapsed. You can
    | also set it as an image by using a `img` tag, eg
    | '<img src="http://logo-url" alt="Admin logo">'.
    |
    */
    'logo-mini' => '<b>PD</b>',

    /*
    |--------------------------------------------------------------------------
    | AliAkel Admin login logo and favicon
    |--------------------------------------------------------------------------
    |
    | login_logo: image URL shown above the name on the login page (null: none).
    | favicon: icon URL for the browser tab on every admin page, the login page
    | included (null: none). Admin::favicon('…') at runtime takes precedence.
    |
    */
    'login_logo' => null,

    'favicon' => null,

    /*
    |--------------------------------------------------------------------------
    | AliAkel Admin bootstrap setting
    |--------------------------------------------------------------------------
    |
    | This value is the path of AliAkel Admin bootstrap file.
    |
    */
    'bootstrap' => base_path('modules/Admin/app/Encore/bootstrap.php'),

    /*
    |--------------------------------------------------------------------------
    | AliAkel Admin route settings
    |--------------------------------------------------------------------------
    |
    | The routing configuration of the admin page, including the path prefix,
    | the controller namespace, and the default middleware. If you want to
    | access through the root path, just set the prefix to empty string.
    |
    */
    'route' => [

        'prefix' => env('ADMIN_ROUTE_PREFIX', 'dashboard'),

        'namespace' => 'Modules\\Admin\\Encore\\Controllers',

        'middleware' => ['web', 'admin'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Classes the _handle_* endpoints may build
    |--------------------------------------------------------------------------
    |
    | _handle_form_, _handle_action_, _handle_selectable_ and _handle_renderable_
    | take a class name from the request. It must already extend the expected
    | type (Form, Action, Selectable, Renderable). List class names or namespace
    | prefixes ending in a backslash here to also limit them to your own code,
    | e.g. ['App\\Admin\\']. Empty = type check only.
    |
    */
    'handle' => [
        'allowed' => [],
    ],

    /*
    |--------------------------------------------------------------------------
    | AliAkel Admin install directory
    |--------------------------------------------------------------------------
    |
    | The installation directory of the controller and routing configuration
    | files of the administration page. The default is `app/Admin`, which must
    | be set before running `artisan admin::install` to take effect.
    |
    */
    'directory' => base_path('modules/Admin/app/Encore'),

    /*
    |--------------------------------------------------------------------------
    | AliAkel Admin html title
    |--------------------------------------------------------------------------
    |
    | Html title for all pages.
    |
    */
    'title' => 'Admin',

    /*
    |--------------------------------------------------------------------------
    | Supported languages
    |--------------------------------------------------------------------------
    |
    | Codes the admin can use. Use a code => label map. When more than one
    | language is listed, a switcher is shown in the header. Arabic (`ar`)
    | uses a right-to-left layout and the Cairo font.
    |
    */
    'langs' => [
        'en' => 'English',
        'ar' => 'العربية',
    ],

    /*
    |--------------------------------------------------------------------------
    | Access via `https`
    |--------------------------------------------------------------------------
    |
    | If your page is going to be accessed via https, set it to `true`.
    |
    */
    'https' => env('ADMIN_HTTPS', false),

    /*
    |--------------------------------------------------------------------------
    | AliAkel Admin auth setting
    |--------------------------------------------------------------------------
    |
    | Authentication settings for all admin pages. Include an authentication
    | guard and a user provider setting of authentication driver.
    |
    | You can specify a controller for `login` `logout` and other auth routes.
    |
    */
    'auth' => [

        'controller' => AuthController::class,

        'guard' => 'admin',

        'guards' => [
            'admin' => [
                'driver'   => 'session',
                'provider' => 'admin',
            ],
        ],

        'providers' => [
            'admin' => [
                'driver' => 'eloquent',
                'model'  => AliAkel\Admin\Auth\Database\Administrator::class,
            ],
        ],

        // Add "remember me" to login form
        'remember' => true,

        // Redirect to the specified URI when user is not authorized.
        'redirect_to' => 'auth/login',

        // The URIs that should be excluded from authorization.
        'excepts' => [
            'auth/login',
            'auth/logout',
            'locale/*',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Login rate limit
    |--------------------------------------------------------------------------
    |
    | Login attempts allowed per IP address within decay_seconds. Set
    | max_attempts to 0 to turn the limit off.
    |
    */
    'login_throttle' => [
        'max_attempts'  => env('ADMIN_LOGIN_MAX_ATTEMPTS', 5),
        'decay_seconds' => 60,
    ],

    /*
    |--------------------------------------------------------------------------
    | Two-factor authentication
    |--------------------------------------------------------------------------
    |
    | Authenticator-app codes as a second login step.
    | force true: every admin must set it up right after login.
    | force false: optional, each admin can turn it on from the user menu.
    | trust_days: how long "Trust this device" skips the code in that browser
    | (0 hides the option). Resetting two-factor or the password ends it.
    |
    */
    'two_factor' => [
        'enable'     => env('ADMIN_2FA_ENABLED', true),
        'force'      => env('ADMIN_2FA_FORCE', true),
        'trust_days' => env('ADMIN_2FA_TRUST_DAYS', 30),
    ],

    /*
    |--------------------------------------------------------------------------
    | AliAkel Admin upload setting
    |--------------------------------------------------------------------------
    |
    | File system configuration for form upload files and images, including
    | disk and upload path.
    |
    */
    'upload' => [

        // Disk in `config/filesystem.php`.
        'disk' => 'admin',

        // Image and file upload path under the disk above.
        'directory' => [
            'image' => 'images',
            'file'  => 'files',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | AliAkel Admin database settings
    |--------------------------------------------------------------------------
    |
    | Here are database settings for AliAkel Admin builtin model & tables.
    |
    */
    'database' => [

        // Database connection for following tables.
        'connection' => '',

        // User tables and model.
        'users_table' => 'admin_users',
        'users_model' => AliAkel\Admin\Auth\Database\Administrator::class,

        // Role table and model.
        'roles_table' => 'admin_roles',
        'roles_model' => AliAkel\Admin\Auth\Database\Role::class,

        // Permission table and model.
        'permissions_table' => 'admin_permissions',
        'permissions_model' => AliAkel\Admin\Auth\Database\Permission::class,

        // Menu table and model.
        'menu_table' => 'admin_menu',
        'menu_model' => AliAkel\Admin\Auth\Database\Menu::class,

        // Pivot table for table above.
        'operation_log_table'    => 'admin_operation_log',
        'user_permissions_table' => 'admin_user_permissions',
        'role_users_table'       => 'admin_role_users',
        'role_permissions_table' => 'admin_role_permissions',
        'role_menu_table'        => 'admin_role_menu',
    ],

    /*
    |--------------------------------------------------------------------------
    | User operation log setting
    |--------------------------------------------------------------------------
    |
    | By setting this option to open or close operation log in AliAkel Admin.
    |
    */
    'operation_log' => [

        'enable' => true,

        /*
         * Only logging allowed methods in the list
         */
        'allowed_methods' => ['GET', 'HEAD', 'POST', 'PUT', 'DELETE', 'CONNECT', 'OPTIONS', 'TRACE', 'PATCH'],

        /*
         * Routes that will not log to database.
         *
         * All method to path like: admin/auth/logs
         * or specific method to path like: get:admin/auth/logs.
         */
        'except' => [
            env('ADMIN_ROUTE_PREFIX', 'dashboard').'/auth/logs*',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Indicates whether to check route permission.
    |--------------------------------------------------------------------------
    */
    'check_route_permission' => true,

    /*
    |--------------------------------------------------------------------------
    | Indicates whether to check menu roles.
    |--------------------------------------------------------------------------
    */
    'check_menu_roles'       => true,

    /*
    |--------------------------------------------------------------------------
    | User default avatar
    |--------------------------------------------------------------------------
    |
    | Set a default avatar for newly created users.
    |
    */
    'default_avatar' => '/vendor/laravel-admin/AdminLTE/dist/img/user2-160x160.jpg',

    /*
    |--------------------------------------------------------------------------
    | Admin map field provider
    |--------------------------------------------------------------------------
    |
    | Supported: "tencent", "google", "yandex".
    |
    */
    'map_provider' => 'google',

    /*
    |--------------------------------------------------------------------------
    | Application Skin
    |--------------------------------------------------------------------------
    |
    | This value sets the admin color skin.
    |
    | Supported:
    |    "skin-blue", "skin-blue-light", "skin-yellow", "skin-yellow-light",
    |    "skin-green", "skin-green-light", "skin-purple", "skin-purple-light",
    |    "skin-red", "skin-red-light", "skin-black", "skin-black-light".
    |
    | Names ending in "-light" use a light sidebar. The others use a dark sidebar.
    | The color tints the logo bar, the active menu background, and primary buttons.
    |
    */
    'skin' => env('ADMIN_SKIN', 'skin-blue-light'),

    /*
    |--------------------------------------------------------------------------
    | Active menu item color
    |--------------------------------------------------------------------------
    |
    | Text color for the selected sidebar menu item. Leave empty for white.
    | Accepts any CSS color, for example "#ffffff" or "#fef3c7".
    |
    */
    'menu_active_color' => env('ADMIN_MENU_ACTIVE_COLOR', ''),

    /*
    |--------------------------------------------------------------------------
    | Application layout
    |--------------------------------------------------------------------------
    |
    | This value is the layout of admin pages.
    | @see https://adminlte.io/docs/2.4/layout
    |
    | Supported: "fixed", "layout-boxed", "layout-top-nav", "sidebar-collapse",
    | "sidebar-mini".
    |
    */
    'layout' => ['sidebar-mini'],

    /*
    |--------------------------------------------------------------------------
    | Login page background image
    |--------------------------------------------------------------------------
    |
    | This value is used to set the background image of login page.
    |
    */
    'login_background_image' => '',

    /*
    |--------------------------------------------------------------------------
    | Show version at footer
    |--------------------------------------------------------------------------
    |
    | Whether to display the version number of AliAkel Admin at the footer of
    | each page
    |
    */
    'show_version' => true,

    /*
    |--------------------------------------------------------------------------
    | Show environment at footer
    |--------------------------------------------------------------------------
    |
    | Whether to display the environment at the footer of each page
    |
    */
    'show_environment' => true,

    /*
    |--------------------------------------------------------------------------
    | Menu bind to permission
    |--------------------------------------------------------------------------
    |
    | whether enable menu bind to a permission
    */
    'menu_bind_permission' => true,

    /*
    |--------------------------------------------------------------------------
    | Enable default breadcrumb
    |--------------------------------------------------------------------------
    |
    | Whether enable default breadcrumb for every page content.
    */
    'enable_default_breadcrumb' => true,

    /*
    |--------------------------------------------------------------------------
    | Enable/Disable assets minify
    |--------------------------------------------------------------------------
    */
    'minify_assets' => [

        // Assets will not be minified.
        'excepts' => [

        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Enable/Disable sidebar menu search
    |--------------------------------------------------------------------------
    */
    'enable_menu_search' => true,

    /*
    |--------------------------------------------------------------------------
    | Exclude route from generate menu command
    |--------------------------------------------------------------------------
    */
    'menu_exclude' => [
        '_handle_selectable_',
        '_handle_renderable_',
    ],

    /*
    |--------------------------------------------------------------------------
    | Alert message that will displayed on top of the page.
    |--------------------------------------------------------------------------
    */
    'top_alert' => '',

    /*
    |--------------------------------------------------------------------------
    | The global Grid action display class.
    |--------------------------------------------------------------------------
    */
    'grid_action_class' => \AliAkel\Admin\Grid\Displayers\DropdownActions::class,

    /*
    |--------------------------------------------------------------------------
    | Extension Directory
    |--------------------------------------------------------------------------
    |
    | When you use command `php artisan admin:extend` to generate extensions,
    | the extension files will be generated in this directory.
    */
    'extension_dir' => app_path('Admin/Extensions'),

    /*
    |--------------------------------------------------------------------------
    | Settings for extensions.
    |--------------------------------------------------------------------------
    |
    | Configure installed AliAkel Admin extensions here.
    |
    */
    'extensions' => [

    ],
];
