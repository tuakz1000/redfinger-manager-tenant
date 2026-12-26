<?php
/**
 * Router chính - WEB CON (tenant)
 * Giao diện + tính năng y hệt mã nguồn gốc, nhưng mọi dữ liệu thiết bị/RF
 * đều lấy qua Master API. User nội bộ nằm trong DB local.
 */

require_once __DIR__ . '/libs/auth.php';
require_once __DIR__ . '/libs/helpers.php';

$page = get_get('page', 'home');

switch ($page) {
    // === Auth ===
    case 'login':
        if (auth_check()) {
            redirect(auth_is_admin() ? '?page=admin.dashboard' : '?page=client.dashboard');
        }
        include __DIR__ . '/resource/views/common/login.php';
        break;

    case 'register':
        if (auth_check()) {
            redirect(auth_is_admin() ? '?page=admin.dashboard' : '?page=client.dashboard');
        }
        include __DIR__ . '/resource/views/common/register.php';
        break;

    case 'logout':
        auth_logout();
        redirect('?page=login');
        break;

    // === Purchase link (public) ===
    case 'purchase':
        include __DIR__ . '/resource/views/common/purchase.php';
        break;

    // === Admin pages (tenant-local admin) ===
    case 'admin.dashboard':
        auth_require_admin();
        $view = 'dashboard';
        include __DIR__ . '/resource/views/admin/layout.php';
        break;

    case 'admin.accounts':
        auth_require_admin();
        $view = 'accounts';
        include __DIR__ . '/resource/views/admin/layout.php';
        break;

    case 'admin.links':
        auth_require_admin();
        $view = 'links';
        include __DIR__ . '/resource/views/admin/layout.php';
        break;

    case 'admin.changekeys':
        auth_require_admin();
        $view = 'changekeys';
        include __DIR__ . '/resource/views/admin/layout.php';
        break;

    case 'admin.users':
        auth_require_admin();
        $view = 'users';
        include __DIR__ . '/resource/views/admin/layout.php';
        break;

    case 'admin.devices':
        auth_require_admin();
        $view = 'devices';
        include __DIR__ . '/resource/views/admin/layout.php';
        break;

    case 'admin.proxies':
        auth_require_admin();
        $view = 'proxies';
        include __DIR__ . '/resource/views/admin/layout.php';
        break;

    // === Client pages ===
    case 'client.dashboard':
        auth_require_login();
        $view = 'dashboard';
        include __DIR__ . '/resource/views/client/layout.php';
        break;

    case 'client.devices':
        auth_require_login();
        $view = 'devices';
        include __DIR__ . '/resource/views/client/layout.php';
        break;

    case 'client.transfer':
        auth_require_login();
        $view = 'transfer';
        include __DIR__ . '/resource/views/client/layout.php';
        break;

    case 'home':
    default:
        if (auth_check()) {
            redirect(auth_is_admin() ? '?page=admin.dashboard' : '?page=client.dashboard');
        } else {
            redirect('?page=login');
        }
        break;
}
