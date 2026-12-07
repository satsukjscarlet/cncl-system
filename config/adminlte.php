<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Title
    |--------------------------------------------------------------------------
    |
    | Here you can change the default title of your admin panel.
    |
    | For detailed instructions you can look the title section here:
    | https://github.com/jeroennoten/Laravel-AdminLTE/wiki/Basic-Configuration
    |
    */

    'title' => 'CNCL NTP',
    'title_prefix' => '',
    'title_postfix' => '',

    /*
    |--------------------------------------------------------------------------
    | Favicon
    |--------------------------------------------------------------------------
    |
    | Here you can activate the favicon.
    |
    | For detailed instructions you can look the favicon section here:
    | https://github.com/jeroennoten/Laravel-AdminLTE/wiki/Basic-Configuration
    |
    */

    'use_ico_only' => true,
    'use_full_favicon' => false,

    /*
    |--------------------------------------------------------------------------
    | Google Fonts
    |--------------------------------------------------------------------------
    |
    | Here you can allow or not the use of external google fonts. Disabling the
    | google fonts may be useful if your admin panel internet access is
    | restricted somehow.
    |
    | For detailed instructions you can look the google fonts section here:
    | https://github.com/jeroennoten/Laravel-AdminLTE/wiki/Basic-Configuration
    |
    */

    'google_fonts' => [
        'allowed' => false,
    ],

    /*
    |--------------------------------------------------------------------------
    | Admin Panel Logo
    |--------------------------------------------------------------------------
    |
    | Here you can change the logo of your admin panel.
    |
    | For detailed instructions you can look the logo section here:
    | https://github.com/jeroennoten/Laravel-AdminLTE/wiki/Basic-Configuration
    |
    */

    'logo' => '<b>CNCL</b> NTP',
    'logo_img' => 'images/logo.png',
    'logo_img_class' => 'brand-image',
    'logo_img_alt' => 'Nhựa Tiền Phong',

    /*
    |--------------------------------------------------------------------------
    | Authentication Logo
    |--------------------------------------------------------------------------
    |
    | Here you can setup an alternative logo to use on your login and register
    | screens. When disabled, the admin panel logo will be used instead.
    |
    | For detailed instructions you can look the auth logo section here:
    | https://github.com/jeroennoten/Laravel-AdminLTE/wiki/Basic-Configuration
    |
    */

    'auth_logo' => [
        'enabled' => false,
        'img' => [
            'path' => 'images/logo.png',
            'alt' => 'Nhựa Tiền Phong',
            'class' => '',
            'width' => 50,
            'height' => 50,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Preloader Animation
    |--------------------------------------------------------------------------
    |
    | Here you can change the preloader animation configuration. Currently, two
    | modes are supported: 'fullscreen' for a fullscreen preloader animation
    | and 'cwrapper' to attach the preloader animation into the content-wrapper
    | element and avoid overlapping it with the sidebars and the top navbar.
    |
    | For detailed instructions you can look the preloader section here:
    | https://github.com/jeroennoten/Laravel-AdminLTE/wiki/Basic-Configuration
    |
    */

    'preloader' => [
        'enabled' => false,
        'mode' => 'fullscreen',
        'img' => [
            'path' => 'vendor/adminlte/dist/img/AdminLTELogo.png',
            'alt' => 'AdminLTE Preloader Image',
            'effect' => 'animation__shake',
            'width' => 60,
            'height' => 60,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | User Menu
    |--------------------------------------------------------------------------
    |
    | Here you can activate and change the user menu.
    |
    | For detailed instructions you can look the user menu section here:
    | https://github.com/jeroennoten/Laravel-AdminLTE/wiki/Basic-Configuration
    |
    */

    'usermenu_enabled' => true,
    'usermenu_header' => false,
    'usermenu_header_class' => 'bg-primary',
    'usermenu_image' => false,
    'usermenu_desc' => false,
    'usermenu_profile_url' => 'profile',

    /*
    |--------------------------------------------------------------------------
    | Layout
    |--------------------------------------------------------------------------
    |
    | Here we change the layout of your admin panel.
    |
    | For detailed instructions you can look the layout section here:
    | https://github.com/jeroennoten/Laravel-AdminLTE/wiki/Layout-and-Styling-Configuration
    |
    */

    'layout_topnav' => null,
    'layout_boxed' => null,
    'layout_fixed_sidebar' => null,
    'layout_fixed_navbar' => null,
    'layout_fixed_footer' => null,
    'layout_dark_mode' => null,

    /*
    |--------------------------------------------------------------------------
    | Authentication Views Classes
    |--------------------------------------------------------------------------
    |
    | Here you can change the look and behavior of the authentication views.
    |
    | For detailed instructions you can look the auth classes section here:
    | https://github.com/jeroennoten/Laravel-AdminLTE/wiki/Layout-and-Styling-Configuration
    |
    */

    'classes_auth_card' => 'card-outline card-primary',
    'classes_auth_header' => '',
    'classes_auth_body' => '',
    'classes_auth_footer' => '',
    'classes_auth_icon' => '',
    'classes_auth_btn' => 'btn-flat btn-primary',

    /*
    |--------------------------------------------------------------------------
    | Admin Panel Classes
    |--------------------------------------------------------------------------
    |
    | Here you can change the look and behavior of the admin panel.
    |
    | For detailed instructions you can look the admin panel classes here:
    | https://github.com/jeroennoten/Laravel-AdminLTE/wiki/Layout-and-Styling-Configuration
    |
    */

    'classes_body' => '',
    'classes_brand' => '',
    'classes_brand_text' => '',
    'classes_content_wrapper' => '',
    'classes_content_header' => '',
    'classes_content' => '',
    'classes_sidebar' => 'sidebar-dark-info elevation-4',
    'classes_sidebar_nav' => '',
    'classes_topnav' => 'navbar-white navbar-light',
    'classes_topnav_nav' => 'navbar-expand',
    'classes_topnav_container' => 'container',

    /*
    |--------------------------------------------------------------------------
    | Sidebar
    |--------------------------------------------------------------------------
    |
    | Here we can modify the sidebar of the admin panel.
    |
    | For detailed instructions you can look the sidebar section here:
    | https://github.com/jeroennoten/Laravel-AdminLTE/wiki/Layout-and-Styling-Configuration
    |
    */

    'sidebar_mini' => 'lg',
    'sidebar_collapse' => false,
    'sidebar_collapse_auto_size' => false,
    'sidebar_collapse_remember' => false,
    'sidebar_collapse_remember_no_transition' => true,
    'sidebar_scrollbar_theme' => 'os-theme-light',
    'sidebar_scrollbar_auto_hide' => 'l',
    'sidebar_nav_accordion' => true,
    'sidebar_nav_animation_speed' => 300,

    /*
    |--------------------------------------------------------------------------
    | Control Sidebar (Right Sidebar)
    |--------------------------------------------------------------------------
    |
    | Here we can modify the right sidebar aka control sidebar of the admin panel.
    |
    | For detailed instructions you can look the right sidebar section here:
    | https://github.com/jeroennoten/Laravel-AdminLTE/wiki/Layout-and-Styling-Configuration
    |
    */

    'right_sidebar' => false,
    'right_sidebar_icon' => 'fas fa-cogs',
    'right_sidebar_theme' => 'dark',
    'right_sidebar_slide' => true,
    'right_sidebar_push' => true,
    'right_sidebar_scrollbar_theme' => 'os-theme-light',
    'right_sidebar_scrollbar_auto_hide' => 'l',

    /*
    |--------------------------------------------------------------------------
    | URLs
    |--------------------------------------------------------------------------
    |
    | Here we can modify the url settings of the admin panel.
    |
    | For detailed instructions you can look the urls section here:
    | https://github.com/jeroennoten/Laravel-AdminLTE/wiki/Basic-Configuration
    |
    */

    'use_route_url' => false,
    'dashboard_url' => 'dashboard',
    'logout_url' => 'logout',
    'login_url' => 'login',
    'register_url' => 'register',
    'password_reset_url' => 'password/reset',
    'password_email_url' => 'password/email',
    'profile_url' => 'profile',
    'disable_darkmode_routes' => false,

    /*
    |--------------------------------------------------------------------------
    | Laravel Asset Bundling
    |--------------------------------------------------------------------------
    |
    | Here we can enable the Laravel Asset Bundling option for the admin panel.
    | Currently, the next modes are supported: 'mix', 'vite' and 'vite_js_only'.
    | When using 'vite_js_only', it's expected that your CSS is imported using
    | JavaScript. Typically, in your application's 'resources/js/app.js' file.
    | If you are not using any of these, leave it as 'false'.
    |
    | For detailed instructions you can look the asset bundling section here:
    | https://github.com/jeroennoten/Laravel-AdminLTE/wiki/Other-Configuration
    |
    */

    'laravel_asset_bundling' => false,
    'laravel_css_path' => 'css/app.css',
    'laravel_js_path' => 'js/app.js',

    'css' => [
        'css/cncl-ui.css?v=20260725-2',
    ],

    /*
    |--------------------------------------------------------------------------
    | Menu Items
    |--------------------------------------------------------------------------
    |
    | Here we can modify the sidebar/top navigation of the admin panel.
    |
    | For detailed instructions you can look here:
    | https://github.com/jeroennoten/Laravel-AdminLTE/wiki/Menu-Configuration
    |
    */

    'menu' => [
        [
            'type' => 'navbar-notification',
            'id' => 'cncl-work-queue',
            'icon' => 'fas fa-tasks',
            'icon_color' => 'muted',
            'label' => '',
            'label_color' => 'secondary',
            'url' => 'dashboard',
            'topnav_right' => true,
            'dropdown_mode' => true,
            'dropdown_flabel' => 'Mở dashboard công việc',
            'update_cfg' => [
                'route' => 'work-queue.feed',
                'period' => 30,
            ],
        ],
        [
            'type' => 'navbar-notification',
            'id' => 'cncl-notification-bell',
            'icon' => 'far fa-bell',
            'icon_color' => 'muted',
            'label' => '',
            'label_color' => 'secondary',
            'url' => 'notifications',
            'topnav_right' => true,
            'dropdown_mode' => true,
            'dropdown_flabel' => 'Xem tất cả thông báo',
            'update_cfg' => [
                'route' => 'notifications.feed',
                'period' => 30,
            ],
        ],
        [
            'text' => 'Dashboard',
            'url'  => 'dashboard',
            'icon' => 'fas fa-tachometer-alt',
            'can'  => 'dashboard.view',
        ],
        [
            'text' => 'Tài khoản của tôi',
            'url'  => 'profile',
            'icon' => 'fas fa-user-circle',
        ],

        ['header' => 'DANH MỤC', 'can' => 'customer.view'],
        [
            'text' => 'Trung tâm phân phối',
            'url'  => 'distribution-centers',
            'icon' => 'fas fa-building',
            'can'  => 'distribution_center.view',
        ],
        [
            'text' => 'Nhóm sản phẩm',
            'url'  => 'product-groups',
            'icon' => 'fas fa-layer-group',
            'can'  => 'product_group.view',
        ],
        [
            'text' => 'Sản phẩm',
            'url'  => 'products',
            'icon' => 'fas fa-box',
            'can'  => 'product.view',
        ],
        [
            'text' => 'Đơn vị tính',
            'url'  => 'product-units',
            'icon' => 'fas fa-ruler-combined',
            'can'  => 'product_unit.view',
        ],
        [
            'text' => 'Khách hàng - Công trình',
            'url'  => 'customers',
            'icon' => 'fas fa-users',
            'can'  => 'customer.view',
        ],
        [
            'text' => 'Đơn vị bán hàng',
            'url'  => 'sales-units',
            'icon' => 'fas fa-store',
            'can'  => 'sales_unit.view',
        ],
        [
            'text' => 'Tiêu chuẩn chất lượng',
            'url'  => 'quality-standards',
            'icon' => 'fas fa-certificate',
            'can'  => 'quality_standard.view',
        ],
        [
            'text' => 'Lý do yêu cầu gấp',
            'url'  => 'urgent-reasons',
            'icon' => 'fas fa-bolt',
            'can'  => 'urgent_reason.view',
        ],

        ['header' => 'NGHIỆP VỤ', 'can' => 'request.view'],
        [
            'text' => 'Yêu cầu cấp phiếu',
            'url'  => 'certificate-requests',
            'icon' => 'fas fa-file-alt',
            'can'  => 'request.view',
        ],
        [
            'text' => 'DVKH kiểm tra',
            'url'  => 'dvkh/requests',
            'icon' => 'fas fa-check-circle',
            'can'  => 'dvkh.process',
        ],
        [
            'text' => 'PTN lập phiếu',
            'url'  => 'ptn/requests',
            'icon' => 'fas fa-vials',
            'can'  => 'ptn.process',
        ],

        ['header' => 'PHIẾU CNCL', 'can' => 'certificate.view'],
        [
            'text' => 'Danh sách phiếu',
            'url'  => 'quality-certificates',
            'icon' => 'fas fa-file-signature',
            'can'  => 'certificate.view',
        ],
        [
            'text' => 'Trưởng PTN duyệt',
            'url'  => 'quality-certificates/signing-queue',
            'icon' => 'fas fa-user-check',
            'can'  => 'certificate.sign',
        ],
        [
            'text' => 'Phiếu chờ gửi ký',
            'url'  => 'quality-certificates/ready-to-sign',
            'icon' => 'fas fa-paper-plane',
            'can'  => 'certificate.sign',
        ],
        [
            'text' => 'Lịch sử in ký tươi',
            'url'  => 'print-logs',
            'icon' => 'fas fa-print',
            'can'  => 'certificate.print',
        ],
        [
            'text' => 'Bổ sung bản ký tươi',
            'url' => 'hard-copy-supplements',
            'icon' => 'fas fa-copy',
            'can' => 'hard-copy-supplements.view',
        ],

        ['header' => 'BÁO CÁO', 'can' => 'reports-menu.view'],
        [
            'text' => 'Báo cáo công việc',
            'url' => 'reports/work',
            'icon' => 'fas fa-calendar-check',
            'can' => 'work-report.view',
        ],
        [
            'text' => 'Báo cáo tổng hợp',
            'url'  => 'reports/summary',
            'icon' => 'fas fa-chart-bar',
            'can'  => 'report.view',
        ],
        [
            'text' => 'Báo cáo ký tươi',
            'url'  => 'reports/hard-copy',
            'icon' => 'fas fa-print',
            'can'  => 'report.view',
        ],
        [
            'text' => 'Dung lượng hệ thống',
            'url' => 'reports/storage-usage',
            'icon' => 'fas fa-hdd',
            'can' => 'storage-usage.view',
        ],

        ['header' => 'HỆ THỐNG', 'can' => 'log.view'],
        [
            'text' => 'Cấu hình SLA',
            'url'  => 'sla-configs',
            'icon' => 'fas fa-clock',
            'can'  => 'sla.view',
        ],
        [
            'text' => 'Cấu hình hệ thống',
            'url'  => 'system-settings',
            'icon' => 'fas fa-sliders-h',
            'can'  => ['setting.view', 'setting.hard_copy_signer.update'],
        ],
        [
            'text' => 'Người dùng',
            'url'  => 'users',
            'icon' => 'fas fa-user-cog',
            'can'  => 'user.view',
        ],
        [
            'text' => 'Thiết bị đăng nhập',
            'url'  => 'user-devices',
            'icon' => 'fas fa-laptop',
            'can'  => 'device.manage',
        ],
        [
            'text' => 'Phân quyền',
            'url'  => 'role-permissions',
            'icon' => 'fas fa-user-shield',
            'can'  => 'role_permission.manage',
        ],
        [
            'text' => 'Nhật ký hệ thống',
            'url'  => 'activity-logs',
            'icon' => 'fas fa-history',
            'can'  => 'log.view',
        ],
        [
            'text' => 'Nhật ký đăng nhập',
            'url'  => 'login-logs',
            'icon' => 'fas fa-sign-in-alt',
            'can'  => 'log.view',
        ],
    ],
    /*
    |--------------------------------------------------------------------------
    | Menu Filters
    |--------------------------------------------------------------------------
    |
    | Here we can modify the menu filters of the admin panel.
    |
    | For detailed instructions you can look the menu filters section here:
    | https://github.com/jeroennoten/Laravel-AdminLTE/wiki/Menu-Configuration
    |
    */

    'filters' => [
        JeroenNoten\LaravelAdminLte\Menu\Filters\GateFilter::class,
        App\AdminLte\Menu\PendingDeviceBadgeFilter::class,
        App\AdminLte\Menu\PendingSupplementBadgeFilter::class,
        App\AdminLte\Menu\PendingWorkflowBadgeFilter::class,
        JeroenNoten\LaravelAdminLte\Menu\Filters\HrefFilter::class,
        JeroenNoten\LaravelAdminLte\Menu\Filters\SearchFilter::class,
        JeroenNoten\LaravelAdminLte\Menu\Filters\ActiveFilter::class,
        JeroenNoten\LaravelAdminLte\Menu\Filters\ClassesFilter::class,
        JeroenNoten\LaravelAdminLte\Menu\Filters\LangFilter::class,
        JeroenNoten\LaravelAdminLte\Menu\Filters\DataFilter::class,
    ],

    /*
    |--------------------------------------------------------------------------
    | Plugins Initialization
    |--------------------------------------------------------------------------
    |
    | Here we can modify the plugins used inside the admin panel.
    |
    | For detailed instructions you can look the plugins section here:
    | https://github.com/jeroennoten/Laravel-AdminLTE/wiki/Plugins-Configuration
    |
    */

    'plugins' => [
        'Datatables' => [
            'active' => false,
            'files' => [
                [
                    'type' => 'js',
                    'asset' => false,
                    'location' => '//cdn.datatables.net/1.10.19/js/jquery.dataTables.min.js',
                ],
                [
                    'type' => 'js',
                    'asset' => false,
                    'location' => '//cdn.datatables.net/1.10.19/js/dataTables.bootstrap4.min.js',
                ],
                [
                    'type' => 'css',
                    'asset' => false,
                    'location' => '//cdn.datatables.net/1.10.19/css/dataTables.bootstrap4.min.css',
                ],
            ],
        ],
        'Select2' => [
            'active' => true,
            'files' => [
                [
                    'type' => 'js',
                    'asset' => true,
                    'location' => 'vendor/select2/js/select2.full.min.js',
                ],
                [
                    'type' => 'js',
                    'asset' => true,
                    'location' => 'js/select2-init.js?v=20260820-1',
                ],
                [
                    'type' => 'css',
                    'asset' => true,
                    'location' => 'vendor/select2/css/select2.min.css',
                ],
            ],
        ],
        'CnclLoading' => [
            'active' => true,
            'files' => [
                [
                    'type' => 'js',
                    'asset' => true,
                    'location' => 'js/cncl-loading.js?v=20260817-1',
                ],
            ],
        ],
        'CnclBrowserNotifications' => [
            'active' => true,
            'files' => [
                [
                    'type' => 'js',
                    'asset' => true,
                    'location' => 'js/cncl-browser-notifications.js?v=20260817-1',
                ],
            ],
        ],
        'Chartjs' => [
            'active' => false,
            'files' => [
                [
                    'type' => 'js',
                    'asset' => false,
                    'location' => '//cdnjs.cloudflare.com/ajax/libs/Chart.js/2.7.0/Chart.bundle.min.js',
                ],
            ],
        ],
        'Sweetalert2' => [
            'active' => false,
            'files' => [
                [
                    'type' => 'js',
                    'asset' => false,
                    'location' => '//cdn.jsdelivr.net/npm/sweetalert2@8',
                ],
            ],
        ],
        'Pace' => [
            'active' => false,
            'files' => [
                [
                    'type' => 'css',
                    'asset' => false,
                    'location' => '//cdnjs.cloudflare.com/ajax/libs/pace/1.0.2/themes/blue/pace-theme-center-radar.min.css',
                ],
                [
                    'type' => 'js',
                    'asset' => false,
                    'location' => '//cdnjs.cloudflare.com/ajax/libs/pace/1.0.2/pace.min.js',
                ],
            ],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | IFrame
    |--------------------------------------------------------------------------
    |
    | Here we change the IFrame mode configuration. Note these changes will
    | only apply to the view that extends and enable the IFrame mode.
    |
    | For detailed instructions you can look the iframe mode section here:
    | https://github.com/jeroennoten/Laravel-AdminLTE/wiki/IFrame-Mode-Configuration
    |
    */

    'iframe' => [
        'default_tab' => [
            'url' => null,
            'title' => null,
        ],
        'buttons' => [
            'close' => true,
            'close_all' => true,
            'close_all_other' => true,
            'scroll_left' => true,
            'scroll_right' => true,
            'fullscreen' => true,
        ],
        'options' => [
            'loading_screen' => 1000,
            'auto_show_new_tab' => true,
            'use_navbar_items' => true,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Livewire
    |--------------------------------------------------------------------------
    |
    | Here we can enable the Livewire support.
    |
    | For detailed instructions you can look the livewire here:
    | https://github.com/jeroennoten/Laravel-AdminLTE/wiki/Other-Configuration
    |
    */

    'livewire' => false,
];
