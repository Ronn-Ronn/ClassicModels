<?php
session_start();
if (empty($_SESSION['user_id'])) {
    header('Location: ../views/auth/login.php');
    exit;
}
require_once __DIR__ . '/../models/ShoppingModel.php';
require_once __DIR__ . '/../models/MenuModel.php';

$model = new ShoppingModel();
$menus = (new MenuModel())->getMenus();
$base = '/ClassicModels/app/controllers/ShoppingController.php';

if (empty($_SESSION['shopping_csrf'])) {
    $_SESSION['shopping_csrf'] = bin2hex(random_bytes(32));
}
if (!isset($_SESSION['shopping_cart']) || !is_array($_SESSION['shopping_cart'])) {
    $_SESSION['shopping_cart'] = [];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['shopping_csrf'], (string)($_POST['csrf'] ?? ''))) {
        http_response_code(403);
        exit('Invalid security token.');
    }
    if (($_POST['action'] ?? '') === 'place_order') {
        try {
            $token=(string)($_POST['checkout_token']??'');
            $review=$_SESSION['shopping_review']??[];
            if (!$review || (int)($review['user_id']??0)!==(int)$_SESSION['user_id'] || !hash_equals((string)($review['token']??''),$token)) {
                throw new RuntimeException('Checkout expired. Please review your order again.');
            }
            $date=(string)($_POST['requiredDate']??'');
            $parsed=DateTimeImmutable::createFromFormat('!Y-m-d',$date);
            if (!$parsed || $parsed->format('Y-m-d')!==$date || $parsed < new DateTimeImmutable('today')) {
                throw new RuntimeException('Choose today or a future required date.');
            }
            $order=$model->placeOrder((int)$_SESSION['user_id'],$_SESSION['shopping_cart'],$review,$token,$date);
            $_SESSION['shopping_cart']=[];
            unset($_SESSION['shopping_review']);
            header('Location: '.$base.'?page=confirmation&order='.$order,true,303);
            exit;
        } catch (RuntimeException $e) {
            $_SESSION['shopping_error']=$e->getMessage();
        } catch (Throwable $e) {
            error_log('Checkout error: '.$e->getMessage());
            $_SESSION['shopping_error']='Unable to place order. Please try again.';
        }
        header('Location: '.$base.'?page=checkout',true,303);
        exit;
    }
    $action = (string)($_POST['action'] ?? '');
    $code = trim((string)($_POST['productCode'] ?? ''));
    $qty = filter_var($_POST['quantity'] ?? null, FILTER_VALIDATE_INT);
    try {
        if (!in_array($action, ['add', 'update', 'remove'], true)) {
            throw new RuntimeException('Invalid cart action.');
        }
        if ($code === '' || strlen($code) > 15) {
            throw new RuntimeException('Invalid product code.');
        }
        $product = $model->find($code);
        if (!$product) {
            throw new RuntimeException('Product not found.');
        }
        if ($action === 'remove') {
            unset($_SESSION['shopping_cart'][$code]);
            $_SESSION['shopping_success'] = 'Product removed from cart.';
        } else {
            if ($qty === false || $qty === null || $qty < 1 || $qty > 32767) {
                throw new RuntimeException('Enter a valid quantity of at least 1.');
            }
            $stock = (int)$product['quantityInStock'];
            $current = (int)($_SESSION['shopping_cart'][$code] ?? 0);
            $requested = $action === 'add' ? $current + $qty : $qty;
            if ($requested > $stock) {
                throw new RuntimeException('Requested quantity exceeds available stock (' . $stock . ').');
            }
            $_SESSION['shopping_cart'][$code] = $requested;
            $_SESSION['shopping_success'] = $action === 'add' ? 'Added to cart.' : 'Cart updated.';
        }
    } catch (RuntimeException $e) {
        $_SESSION['shopping_error'] = $e->getMessage();
    } catch (PDOException $e) {
        error_log($e->getMessage());
        $_SESSION['shopping_error'] = 'Database error. Check server logs.';
    }
    $return = (string)($_POST['return'] ?? 'index');
    $page = $return === 'cart' ? 'cart' : 'index';
    header('Location: ' . $base . '?page=' . $page, true, 303);
    exit;
}

$page = (string)($_GET['page'] ?? 'index');
if (!in_array($page, ['index', 'cart', 'checkout', 'confirmation'], true)) {
    http_response_code(404);
    exit('Page not found.');
}

$products = $page === 'index' ? $model->all() : [];
$cartItems = [];
$cartTotal = 0.0;
$cartCount = 0;
foreach ($_SESSION['shopping_cart'] as $code => $qty) {
    $product = $model->find((string)$code);
    if (!$product) {
        unset($_SESSION['shopping_cart'][$code]);
        continue;
    }
    $qty = max(1, min((int)$qty, (int)$product['quantityInStock']));
    if ($qty === 0 || (int)$product['quantityInStock'] === 0) {
        unset($_SESSION['shopping_cart'][$code]);
        continue;
    }
    $_SESSION['shopping_cart'][$code] = $qty;
    $product['cartQuantity'] = $qty;
    $product['lineTotal'] = round($qty * (float)$product['MSRP'], 2);
    $cartItems[] = $product;
    $cartTotal += $product['lineTotal'];
    $cartCount += $qty;
}
$success = (string)($_SESSION['shopping_success'] ?? '');
$error = (string)($_SESSION['shopping_error'] ?? '');
unset($_SESSION['shopping_success'], $_SESSION['shopping_error']);
$customer=false;
$receipt=false;
if ($page==='checkout') {
    $customer=$model->customer((int)$_SESSION['user_id']);
    $reviewItems=[];
    foreach ($cartItems as $item) {
        $reviewItems[$item['productCode']]=[(int)$item['cartQuantity'],ShoppingModel::cents((string)$item['MSRP'])];
    }
    $_SESSION['shopping_review']=[
        'user_id'=>(int)$_SESSION['user_id'],
        'customerNumber'=>(int)($customer['customerNumber']??0),
        'token'=>bin2hex(random_bytes(32)),
        'items'=>$reviewItems
    ];
}
if ($page==='confirmation') {
    $receipt=$model->receipt((int)($_GET['order']??0),(int)$_SESSION['user_id']);
    if (!$receipt) { http_response_code(404); exit('Order not found.'); }
}
require __DIR__ . '/../views/shopping/' . $page . '.php';
