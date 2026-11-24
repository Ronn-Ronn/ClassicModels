
<?php

session_start();

// Authentication Check
if (empty($_SESSION['user_id'])) {
    header('Location: ../views/auth/login.php');
    exit;
}

// Load Models
require_once __DIR__ . '/../models/ProductModel.php';
require_once __DIR__ . '/../models/MenuModel.php';

// Initialize Models
$model = new ProductModel();
$menuModel = new MenuModel();

// Load Sidebar Menus
$menus = $menuModel->getMenus();

// Generate CSRF Token
if (empty($_SESSION['product_csrf'])) {
    $_SESSION['product_csrf'] = bin2hex(random_bytes(32));
}

// Configuration
$base = '/ClassicModels/app/controllers/ProductController.php';

$uploadDir = dirname(__DIR__, 2) . '/public/uploads/products/';

// Redirect Helper
$redirect = static function () use ($base): never {
    header('Location: ' . $base, true, 303);
    exit;
};


// ============================================================
// PRODUCT IMAGE UPLOAD FUNCTION
// ============================================================

function productImageUpload(array $file, string $dir): string
{
    // Check Upload Error
    if (
        ($file['error'] ?? UPLOAD_ERR_NO_FILE)
        !== UPLOAD_ERR_OK
    ) {
        throw new RuntimeException('Image upload failed.');
    }

    // Validate File Size (Maximum 2 MB)
    if (
        ($file['size'] ?? 0) > 2 * 1024 * 1024 ||
        ($file['size'] ?? 0) <= 0
    ) {
        throw new RuntimeException(
            'Image must be 2 MB or smaller.'
        );
    }

    // Validate Uploaded File
    if (!is_uploaded_file($file['tmp_name'])) {
        throw new RuntimeException('Invalid upload.');
    }

    // Detect MIME Type
    $mime = (new finfo(FILEINFO_MIME_TYPE))
        ->file($file['tmp_name']);

    // Allowed Image Extensions
    $ext = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp'
    ][$mime] ?? null;

    // Validate Image Format
    if (!$ext || !@getimagesize($file['tmp_name'])) {
        throw new RuntimeException(
            'Upload a valid JPG, PNG or WebP image.'
        );
    }

    // Create Upload Directory if Missing
    if (
        !is_dir($dir) &&
        !mkdir($dir, 0755, true) &&
        !is_dir($dir)
    ) {
        throw new RuntimeException(
            'Upload directory unavailable.'
        );
    }

    // Generate Unique Filename
    $name = bin2hex(random_bytes(16)) . '.' . $ext;

    // Move Uploaded File
    if (!move_uploaded_file($file['tmp_name'], $dir . $name)) {
        throw new RuntimeException(
            'Could not save image.'
        );
    }

    return $name;
}


// ============================================================
// HANDLE POST REQUESTS
// ============================================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Validate CSRF Token
    if (
        !hash_equals(
            $_SESSION['product_csrf'],
            (string)($_POST['csrf'] ?? '')
        )
    ) {
        http_response_code(403);
        exit('Invalid security token.');
    }

    // Get Form Action and Product Code
    $action = (string)($_POST['action'] ?? '');

    $code = trim(
        (string)($_POST['productCode'] ?? '')
    );

    $newImage = null;

    try {

        // Validate Product Code
        if ($code === '' || strlen($code) > 15) {
            throw new RuntimeException(
                'Valid product code required (max 15 characters).'
            );
        }

        // Check Existing Product
        $existing = $model->find($code);


        // ====================================================
        // CREATE AND UPDATE PRODUCT
        // ====================================================

        if (in_array($action, ['create', 'update'], true)) {

            // Prevent Duplicate Product Code
            if ($action === 'create' && $existing) {
                throw new RuntimeException(
                    'Product code already exists.'
                );
            }

            // Check Product Before Updating
            if ($action === 'update' && !$existing) {
                throw new RuntimeException(
                    'Product not found.'
                );
            }

            // Initialize Product Data
            $d = [
                'productCode' => $code
            ];

            // Field Length Limits
            $limits = [
                'productName'   => 70,
                'productLine'   => 50,
                'productScale'  => 10,
                'productVendor' => 50
            ];

            // Validate Text Fields
            foreach ($limits as $key => $limit) {

                $d[$key] = trim(
                    (string)($_POST[$key] ?? '')
                );

                if (
                    $d[$key] === '' ||
                    strlen($d[$key]) > $limit
                ) {
                    throw new RuntimeException(
                        "Invalid $key (max $limit characters)."
                    );
                }
            }

            // Validate Product Line
            if (
                !in_array(
                    $d['productLine'],
                    $model->lines(),
                    true
                )
            ) {
                throw new RuntimeException(
                    'Select a valid product line.'
                );
            }

            // Validate Product Description
            $d['productDescription'] = trim(
                (string)($_POST['productDescription'] ?? '')
            );

            if ($d['productDescription'] === '') {
                throw new RuntimeException(
                    'Description is required.'
                );
            }

            // Validate Quantity in Stock
            $qty = filter_var(
                $_POST['quantityInStock'] ?? null,
                FILTER_VALIDATE_INT
            );

            if (
                $qty === false ||
                $qty < 0 ||
                $qty > 32767
            ) {
                throw new RuntimeException(
                    'Quantity must be between 0 and 32767.'
                );
            }

            $d['quantityInStock'] = $qty;

            // Validate Buy Price and MSRP
            foreach (['buyPrice', 'MSRP'] as $key) {

                $v = (string)($_POST[$key] ?? '');

                if (
                    !preg_match(
                        '/^\d{1,8}(\.\d{1,2})?$/',
                        $v
                    ) ||
                    (float)$v > 99999999.99
                ) {
                    throw new RuntimeException(
                        "Invalid $key."
                    );
                }

                $d[$key] = number_format(
                    (float)$v,
                    2,
                    '.',
                    ''
                );
            }


            // =================================================
            // HANDLE PRODUCT IMAGE
            // =================================================

            // Preserve Existing Image
            $d['productImage'] = $existing['productImage'] ?? null;

            // Check New Image Upload
            if (
                isset($_FILES['productImage']) &&
                (
                    $_FILES['productImage']['error']
                    ?? UPLOAD_ERR_NO_FILE
                ) !== UPLOAD_ERR_NO_FILE
            ) {

                $newImage = productImageUpload(
                    $_FILES['productImage'],
                    $uploadDir
                );

                $d['productImage'] = $newImage;
            }


            // =================================================
            // SAVE PRODUCT
            // =================================================

            if ($action === 'create') {

                $model->create($d);

            } else {

                $model->update($code, $d);
            }


            // =================================================
            // DELETE OLD IMAGE AFTER SUCCESSFUL UPDATE
            // =================================================

            if (
                $action === 'update' &&
                $newImage &&
                !empty($existing['productImage'])
            ) {

                $old = basename(
                    $existing['productImage']
                );

                if (
                    $old === $existing['productImage'] &&
                    is_file($uploadDir . $old)
                ) {
                    @unlink($uploadDir . $old);
                }
            }


            // Set Success Message
            $_SESSION['product_success'] =
                $action === 'create'
                    ? 'Product added successfully.'
                    : 'Product updated successfully.';


        // ====================================================
        // DELETE PRODUCT
        // ====================================================

        } elseif ($action === 'delete') {

            // Check Existing Product
            if (!$existing) {
                throw new RuntimeException(
                    'Product not found.'
                );
            }

            // Delete Product Record
            $model->delete($code);

            // Delete Product Image
            if (!empty($existing['productImage'])) {

                $old = basename(
                    $existing['productImage']
                );

                if (
                    $old === $existing['productImage'] &&
                    is_file($uploadDir . $old)
                ) {
                    @unlink($uploadDir . $old);
                }
            }

            // Success Message
            $_SESSION['product_success'] =
                'Product deleted successfully.';

        } else {

            throw new RuntimeException(
                'Unknown action.'
            );
        }


    // ========================================================
    // ERROR HANDLING
    // ========================================================

    } catch (Throwable $e) {

        // Remove Newly Uploaded Image on Failure
        if (
            $newImage &&
            is_file($uploadDir . $newImage)
        ) {
            @unlink($uploadDir . $newImage);
        }

        // Database Errors
        if ($e instanceof PDOException) {

            error_log($e->getMessage());

            $_SESSION['product_error'] =
                $e->getCode() === '23000'
                    ? 'Operation blocked by a duplicate key or related order details.'
                    : 'Database operation failed. Check server logs.';

        } else {

            $_SESSION['product_error'] = $e->getMessage();
        }
    }

    // Redirect After POST
    $redirect();
}


// ============================================================
// HANDLE GET REQUESTS
// ============================================================

// Get Requested Page
$page = (string)($_GET['page'] ?? 'index');

// Allowed Pages
$allowedPages = [
    'index',
    'create',
    'edit',
    'view',
    'delete'
];

// Validate Page
if (!in_array($page, $allowedPages, true)) {
    http_response_code(404);
    exit('Page not found.');
}


// ============================================================
// LOAD SELECTED PRODUCT
// ============================================================

$product = null;

if (in_array($page, ['edit', 'view', 'delete'], true)) {

    // Get Product Code
    $code = (string)($_GET['id'] ?? '');

    // Find Product
    $product = $model->find($code);

    // Product Not Found
    if (!$product) {
        http_response_code(404);
        exit('Product not found.');
    }
}


// ============================================================
// LOAD PAGE DATA
// ============================================================

// Load Products for Index Page
$products = $page === 'index'
    ? $model->all()
    : [];

// Load Product Lines for Create and Edit Pages
$productLines = in_array(
    $page,
    ['create', 'edit'],
    true
)
    ? $model->lines()
    : [];


// ============================================================
// FLASH MESSAGES
// ============================================================

// Retrieve Session Messages
$success = $_SESSION['product_success'] ?? '';
$error = $_SESSION['product_error'] ?? '';

// Clear Session Messages
unset(
    $_SESSION['product_success'],
    $_SESSION['product_error']
);


// ============================================================
// LOAD PRODUCT VIEW
// ============================================================

require __DIR__ . '/../views/products/' . $page . '.php';
