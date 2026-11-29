<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->get('session/csrf', 'CsrfTokenController::show');

// Public, read-only catalog endpoints; web SSR uses the same service without internal HTTP.
$routes->group('api/v1', ['namespace' => 'App\\Controllers\\Api\\V1'], static function (RouteCollection $routes) {
    $routes->get('home', 'HomeController::index');
    $routes->get('locations', static fn () => service('response')->setJSON(['success'=>true, 'data'=>\App\Services\IranLocations::all(), 'meta'=>new \stdClass(), 'message'=>null, 'errors'=>null]));
    $routes->get('contact', static fn () => service('response')->setJSON(['success'=>true, 'data'=>(new \App\Services\ContactSettingsService())->read(), 'meta'=>new \stdClass(), 'message'=>null, 'errors'=>null]));
    $routes->get('products', 'CatalogController::products');
    $routes->get('products/(:num)/related', 'CatalogController::related/$1');
    $routes->get('products/(:segment)', 'CatalogController::product/$1');
    $routes->get('categories', 'CatalogController::categories');
    $routes->get('brands', 'CatalogController::brands');
    $routes->get('search', 'CatalogController::products');
    $routes->get('auth/csrf', 'CustomerAuthController::csrf');
    $routes->post('auth/otp/request', 'CustomerAuthController::requestOtp', ['filter' => 'csrf']);
    $routes->post('auth/otp/verify', 'CustomerAuthController::verifyOtp', ['filter' => 'csrf']);
    $routes->post('auth/logout', 'CustomerAuthController::logout', ['filter' => 'csrf']);
    $routes->get('me', 'CustomerAuthController::me');
    $routes->patch('me', 'CustomerAuthController::updateMe', ['filter' => 'csrf']);
    // Cookie/session cart: CSRF is mandatory for every mutation.
    $routes->get('shipping/quotes', 'ShippingController::index');
    $routes->get('checkout/torobpay-eligibility', 'ShippingController::torobPayEligibility');
    $routes->get('cart', 'CartController::index');
    $routes->post('cart/items', 'CartController::add', ['filter' => 'csrf']);
    $routes->patch('cart/items/(:num)', 'CartController::update/$1', ['filter' => 'csrf']);
    $routes->delete('cart/items/(:num)', 'CartController::delete/$1', ['filter' => 'csrf']);
    $routes->get('orders', 'OrderController::index');
    $routes->get('orders/(:num)', 'OrderController::show/$1');
    $routes->post('checkout', 'OrderController::checkout', ['filter' => 'csrf']);
});

$routes->group('api/v1/admin', [
    'namespace' => 'App\\Controllers\\Api\\V1\\Admin',
    'filter' => 'adminauth',
], static function (RouteCollection $routes) {
    $routes->get('dashboard', 'DashboardController::index');
    $routes->get('orders', 'OrdersController::index');
    $routes->get('orders/(:num)', 'OrdersController::show/$1');
});

$routes->get('payment/zarinpal/callback', 'PaymentCallbackController::handle');
$routes->get('payment/zibal/callback', 'PaymentCallbackController::zibal');
$routes->post('payment/torobpay/callback', 'PaymentCallbackController::torobpay');
$routes->match(['GET','HEAD'], 'robots.txt', 'SeoController::robots');
$routes->match(['GET','HEAD'], 'sitemap.xml', 'SeoController::sitemap');
$routes->match(['GET','HEAD'], '/', 'Storefront::home', ['as' => 'store.home']);
$routes->match(['GET','HEAD'], 'contact', static fn () => view('store/contact'));
$routes->match(['GET','HEAD'], 'shop', 'Storefront::shop', ['as' => 'store.shop']);
$routes->match(['GET','HEAD'], 'blog', 'BlogController::index');
$routes->match(['GET','HEAD'], 'blog/(:segment)', 'BlogController::show/$1');
$routes->match(['GET','HEAD'], 'size-guide', static fn () => view('store/size_guide'), ['as' => 'store.size-guide']);
$routes->match(['GET','HEAD'], 'product/(:segment)', 'Storefront::product/$1', ['as' => 'store.product']);
$routes->post('products/(:num)/comments', 'ProductCommentsController::submit/$1', ['filter'=>'csrf']);
$routes->get('cart', 'CartController::index', ['as' => 'store.cart']);
$routes->get('favorites', static fn () => view('store/favorites'), ['as' => 'store.favorites']);
$routes->get('login', 'CustomerPages::login');
$routes->get('account', 'CustomerPages::account');
$routes->get('checkout', 'CustomerPages::checkout');
$routes->post('cart/add', 'CartController::add', ['filter' => 'csrf']);
$routes->post('cart/update', 'CartController::update', ['filter' => 'csrf']);

// Keep the commonly typed capitalized entry URL on the canonical admin route.
$routes->get('Admin', static fn () => redirect()->to('/admin'));

$routes->group('admin', ['namespace' => 'App\\Controllers\\Admin'], static function (RouteCollection $routes) {
    $routes->get('login', 'AuthController::login', ['as' => 'admin.login']);
    $routes->get('csrf', '\\App\\Controllers\\CsrfTokenController::show');
    $routes->post('login', 'AuthController::attempt', ['filter' => 'csrf']);
    $routes->post('logout', 'AuthController::logout', ['filter' => ['adminauth', 'csrf']]);

    $routes->group('', ['filter' => 'adminauth'], static function (RouteCollection $routes) {
        $routes->match(['GET','HEAD'], '/', 'DashboardController::index', ['as' => 'admin.dashboard']);
        $routes->get('users', 'AuthController::users');
        $routes->post('users', 'AuthController::saveUser', ['filter'=>'csrf']);
        $routes->post('users/(:num)', 'AuthController::saveUser/$1', ['filter'=>'csrf']);
        $routes->get('products', 'ProductsController::index', ['as' => 'admin.products']);
        $routes->get('products/(:num)/status', static fn () => redirect()->to(site_url('admin/products')));
        $routes->post('products/(:num)/status', 'ProductsController::status/$1', ['filter'=>'csrf']);
        $routes->get('inventory', 'InventoryController::index');
        $routes->get('comments', 'CommentsController::index');
        $routes->post('comments/(:num)/status', 'CommentsController::status/$1', ['filter'=>'csrf']);
        $routes->get('taxonomy', 'TaxonomyController::index');
        $routes->get('customers', 'CustomersController::index');
        $routes->get('customers/(:num)', 'CustomersController::show/$1');
        $routes->get('shipping', 'ShippingMethodsController::index');
        $routes->post('shipping/(:num)', 'ShippingMethodsController::save/$1', ['filter' => 'csrf']);
        $routes->get('settings/contact', 'ContactSettingsController::index');
        $routes->post('settings/contact', 'ContactSettingsController::save', ['filter'=>'csrf']);
        $routes->get('settings/sms', 'SmsSettingsController::index');
        $routes->post('settings/sms', 'SmsSettingsController::save', ['filter' => 'csrf']);
        $routes->post('settings/sms/templates', 'SmsSettingsController::saveTemplates', ['filter' => 'csrf']);
        $routes->post('settings/sms/check', 'SmsSettingsController::check', ['filter' => 'csrf']);
        $routes->get('banners', 'BannersController::index');
        $routes->post('banners', 'BannersController::save', ['filter'=>'csrf']);
        $routes->post('banners/(:num)/image', 'BannersController::upload/$1', ['filter'=>'csrf']);
        $routes->get('articles', 'ArticlesController::index');
        $routes->get('articles/create', 'ArticlesController::edit');
        $routes->post('articles/create', 'ArticlesController::save', ['filter' => 'csrf']);
        $routes->get('articles/(:num)/edit', 'ArticlesController::edit/$1');
        $routes->post('articles/(:num)/edit', 'ArticlesController::save/$1', ['filter' => 'csrf']);
        $routes->get('orders', 'OrdersController::index');
        $routes->get('orders/(:num)', 'OrdersController::show/$1');
        $routes->post('orders/(:num)/fulfillment', 'OrdersController::fulfillment/$1', ['filter' => 'csrf']);
        $routes->post('taxonomy/(:segment)', 'TaxonomyController::save/$1', ['filter' => 'csrf']);
        $routes->get('products/create', 'CatalogEditorController::edit');
        $routes->post('products/create', 'CatalogEditorController::save', ['filter' => 'csrf']);
        $routes->get('products/(:num)/edit', 'CatalogEditorController::edit/$1');
        $routes->post('products/(:num)/edit', 'CatalogEditorController::save/$1', ['filter' => 'csrf']);
        $routes->post('products/(:num)/variants', 'CatalogEditorController::addVariant/$1', ['filter' => 'csrf']);
        $routes->post('products/(:num)/media', 'CatalogEditorController::addMedia/$1', ['filter' => 'csrf']);
        $routes->post('products/(:num)/variants/(:num)/stock', 'CatalogEditorController::setStock/$1/$2', ['filter' => 'csrf']);
        $routes->get('api/summary', 'DashboardController::summary', ['as' => 'admin.api.summary']);
    });
});
