<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->get('/', 'HomeController::index');

// Agrupamos las rutas que requieren autenticación
$routes->group('', ['filter' => 'session'], static function ($routes) {
    // Dashboards
    $routes->get('dashboard', 'DashboardController::index');
    $routes->get('dashboard/export', 'DashboardController::export');
    
    // Perfil
    $routes->get('profile', 'ProfileController::index');
    $routes->post('profile/update', 'ProfileController::update');

    // Gestión de Órdenes de Trabajo (Orders)
    $routes->get('orders', 'OrderController::index');
    $routes->get('orders/create', 'OrderController::create');
    $routes->post('orders/store', 'OrderController::store');
    $routes->get('orders/billing', 'OrderController::billing');
    $routes->get('orders/billing/pdf', 'OrderController::billingPdf');
    $routes->post('orders/billing/email', 'OrderController::billingEmail');
    $routes->get('orders/edit/(:num)', 'OrderController::edit/$1');
    $routes->post('orders/update/(:num)', 'OrderController::update/$1');
    $routes->post('orders/delete/(:num)', 'OrderController::delete/$1');
    $routes->post('orders/email/(:num)', 'OrderController::sendEmail/$1');
    $routes->post('orders/check-numero', 'OrderController::checkNumero', ['filter' => 'throttle:check_numero,60,60']);

    // Gestión de Plantillas (Templates)
    $routes->get('templates', 'TemplateController::index');
    $routes->get('templates/create', 'TemplateController::create');
    $routes->post('templates/store', 'TemplateController::store');
    $routes->get('templates/edit/(:num)', 'TemplateController::edit/$1');
    $routes->post('templates/update/(:num)', 'TemplateController::update/$1');
    $routes->post('templates/delete/(:num)', 'TemplateController::delete/$1');

    // Gestión de Imágenes adjuntas
    $routes->post('images/store', 'ImageController::store');
    $routes->post('images/delete/(:num)', 'ImageController::delete/$1');

    // Partes de Seguridad para Trabajos en Postes (integrados en cada OT)
    $routes->get('pole-reports/create', 'PoleReportController::create');
    $routes->post('pole-reports/store', 'PoleReportController::store');
    $routes->get('pole-reports/edit/(:num)', 'PoleReportController::edit/$1');
    $routes->post('pole-reports/update/(:num)', 'PoleReportController::update/$1');
    $routes->post('pole-reports/delete/(:num)', 'PoleReportController::delete/$1');
    $routes->get('pole-reports/pdf/(:num)', 'PoleReportController::pdf/$1');
    $routes->get('pole-reports/map-tile/(:segment)/(:num)/(:num)/(:num)', 'PoleReportController::mapTile/$1/$2/$3/$4', ['filter' => 'throttle:map_tile,240,60']);
    $routes->get('pole-reports/geocode', 'PoleReportController::geocode', ['filter' => 'throttle:geocode,30,60']);
    $routes->get('orders/(:num)/pole-reports/pdf', 'PoleReportController::orderPdf/$1');

    // Gestión de Tareas (To-Do)
    $routes->get('todos', 'TodoController::index');
    $routes->post('todos/store', 'TodoController::store');
    $routes->post('todos/toggle/(:num)', 'TodoController::toggle/$1');
    $routes->post('todos/delete/(:num)', 'TodoController::delete/$1');
});

// Rutas de administración (requieren permisos extra)
$routes->group('', ['filter' => 'session'], static function ($routes) {
    $routes->get('users', 'UsersController::index', ['filter' => 'permission:admin.users,users.create,users.edit,users.delete']);
    $routes->get('users/create', 'UsersController::create', ['filter' => 'permission:admin.users,users.create']);
    $routes->post('users/store', 'UsersController::store', ['filter' => 'permission:admin.users,users.create']);
    $routes->get('users/edit/(:num)', 'UsersController::edit/$1', ['filter' => 'permission:admin.users,users.edit']);
    $routes->post('users/update/(:num)', 'UsersController::update/$1', ['filter' => 'permission:admin.users,users.edit']);
    $routes->post('users/toggle-active/(:num)', 'UsersController::toggleActive/$1', ['filter' => 'permission:admin.users,users.edit']);

    $routes->post('users/delete/(:num)', 'UsersController::delete/$1', ['filter' => 'permission:admin.users,users.delete']);

    // Rutas de Roles
    $routes->get('roles', 'RolesController::index', ['filter' => 'permission:admin.roles']);
    $routes->get('roles/edit/(:segment)', 'RolesController::edit/$1', ['filter' => 'permission:admin.roles']);
    $routes->post('roles/update/(:segment)', 'RolesController::update/$1', ['filter' => 'permission:admin.roles']);
});

// Rutas de Superadmin (Configuración - requieren permisos)
$routes->group('settings', ['filter' => ['session', 'permission:admin.settings']], static function ($routes) {
    $routes->get('smtp', 'SmtpController::smtp');
    $routes->post('smtp/update', 'SmtpController::smtpUpdate');
    $routes->post('smtp/test', 'SmtpController::smtpTest');
    $routes->get('maintenance', 'MaintenanceController::maintenance');
    $routes->post('maintenance/clear-sessions', 'MaintenanceController::clearSessions');
    $routes->post('maintenance/clear-debugbar', 'MaintenanceController::clearDebugbar');
    $routes->post('maintenance/clear-logs', 'MaintenanceController::clearLogs');
    $routes->post('maintenance/optimize-db', 'MaintenanceController::optimizeDb');
    $routes->post('maintenance/clear-all', 'MaintenanceController::clearAll');
    $routes->get('maintenance/backup/download', 'MaintenanceController::downloadBackup');
    $routes->get('maintenance/backup/download-full', 'MaintenanceController::downloadFullBackup');
    $routes->post('maintenance/backup/restore', 'MaintenanceController::restoreBackup');
    $routes->get('audit', 'AuditLogController::index');
    $routes->post('audit/purge', 'AuditLogController::purge');
});

// Ruta para cerrar sesión tras activar la cuenta
$routes->get('auth/logout-activated', static function () {
    auth()->logout();
    return redirect()->to('login')->with('message', 'Tu cuenta ha sido activada con éxito. Por favor, inicia sesión.');
});

// Rutas de CodeIgniter Shield
service('auth')->routes($routes);



