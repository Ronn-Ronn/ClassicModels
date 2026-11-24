<?php
session_start();
if (empty($_SESSION['user_id'])) {
    header('Location: ../views/auth/login.php');
    exit;
}
require_once __DIR__ . '/../models/PurchaseModel.php';
require_once __DIR__ . '/../models/MenuModel.php';

$purchaseBase = '/ClassicModels/app/controllers/PurchaseController.php';
$shoppingBase = '/ClassicModels/app/controllers/ShoppingController.php';
$userId = (int)$_SESSION['user_id'];
$page = (string)($_GET['page'] ?? 'index');
if (!in_array($page, ['index', 'details'], true)) {
    http_response_code(404);
    exit('Page not found.');
}
$menus = (new MenuModel())->getMenus();
$cartCount = array_sum(is_array($_SESSION['shopping_cart'] ?? null) ? $_SESSION['shopping_cart'] : []);
$customer = false;
$orders = [];
$order = false;
$error = '';
$totalOrders = 0;
$totalPages = 1;
$pageNumber = max(1, (int)($_GET['p'] ?? 1));
$perPage = 10;
try {
    $model = new PurchaseModel();
    $customer = $model->customer($userId);
    if ($page === 'details') {
        $orderNumber = filter_var($_GET['order'] ?? null, FILTER_VALIDATE_INT);
        $order = $orderNumber && $orderNumber > 0 ? $model->detail($userId, $orderNumber) : false;
        if (!$order) {
            http_response_code(404);
            exit('Order not found.');
        }
    } elseif ($customer) {
        $totalOrders = $model->countOrders($userId);
        $totalPages = max(1, (int)ceil($totalOrders / $perPage));
        $pageNumber = min($pageNumber, $totalPages);
        $orders = $model->orders($userId, $perPage, ($pageNumber - 1) * $perPage);
    }
} catch (PDOException $e) {
    error_log('My Purchases: ' . $e->getMessage());
    http_response_code(500);
    $error = 'Unable to load your purchases. Please try again later.';
}
require __DIR__ . '/../views/purchases/index.php';
