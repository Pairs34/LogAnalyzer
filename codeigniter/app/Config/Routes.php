<?php

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 */

// ============================================
// FORTI-SENTINEL ROUTES
// ============================================

// Dashboard Routes
$routes->get('/', 'Dashboard::index');
$routes->get('dashboard', 'Dashboard::index');

// Dashboard API Endpoints
$routes->group('api/dashboard', static function ($routes) {
    $routes->get('stats', 'Dashboard::apiStats');
    $routes->get('trend', 'Dashboard::apiTrend');
    $routes->get('top-apps', 'Dashboard::apiTopApps');
    $routes->get('protocols', 'Dashboard::apiProtocols');
});

// Reports Routes
$routes->get('reports', 'Reports::index');
$routes->get('reports/users', 'Reports::index');
$routes->get('reports/user/(:segment)', 'Reports::userDetail/$1');
$routes->get('reports/user', 'Reports::userDetail');
$routes->get('reports/applications', 'Reports::applications');

// Reports API Endpoints
$routes->group('api/reports', static function ($routes) {
    $routes->get('top-users', 'Reports::apiTopUsers');
    $routes->get('user-history', 'Reports::apiUserHistory');
});

// Security Routes
$routes->get('security', 'Security::index');
$routes->get('security/blocked', 'Security::blocked');

// Security API Endpoints
$routes->group('api/security', static function ($routes) {
    $routes->get('threats', 'Security::apiThreats');
    $routes->get('severity', 'Security::apiSeverity');
});

// Logs Routes
$routes->get('logs', 'Logs::index');

// Logs API Endpoints
$routes->group('api/logs', static function ($routes) {
    $routes->get('/', 'Logs::apiLogs');
});

// Websites & Categories Routes
$routes->get('websites', 'Websites::index');
$routes->get('websites/categories', 'Websites::index');
$routes->get('websites/sites', 'Websites::sites');
$routes->get('websites/applications', 'Websites::applications');
$routes->get('websites/category/(:segment)', 'Websites::categoryDetail/$1');

// Websites API Endpoints
$routes->group('api/websites', static function ($routes) {
    $routes->get('categories', 'Websites::apiCategories');
    $routes->get('sites', 'Websites::apiWebsites');
    $routes->get('applications', 'Websites::apiApplications');
    $routes->get('app-users', 'Websites::apiApplicationUsers');
    $routes->get('category-users', 'Websites::apiCategoryUsers');
    $routes->get('website-users', 'Websites::apiWebsiteUsers');
});
