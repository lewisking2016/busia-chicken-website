<?php
/**
 * Cart API Endpoint
 * Handles add/remove/update operations via AJAX
 *
 * A cart row is keyed by the product id, or "productId:variantId" when the
 * shopper picked a size (KG) option, so two sizes of the same product stay
 * separate lines with their own price.
 */
declare(strict_types=1);

header('Content-Type: application/json');

$temp_dir = sys_get_temp_dir();
if (is_writable($temp_dir)) {
    session_save_path($temp_dir);
}
session_start();

// Initialize cart
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

require_once '../config/database.php';
require_once '../config/product_variants.php';

$pdo = getDatabaseConnection();

$action = $_POST['action'] ?? $_GET['action'] ?? '';
$response = ['success' => false, 'message' => '', 'data' => []];

// The cart row key is sent by newer pages ("12:34"); older callers send product_id.
$resolveKey = static function () : string {
    $key = trim((string)($_POST['cart_key'] ?? ''));
    if ($key !== '') {
        return $key;
    }
    $productId = (int)($_POST['product_id'] ?? 0);
    $variantId = (int)($_POST['variant_id'] ?? 0);
    return busiaCartKey($productId, $variantId > 0 ? $variantId : null);
};

try {
    switch ($action) {
        case 'add':
            $product_id = (int)($_POST['product_id'] ?? 0);
            $variant_id = (int)($_POST['variant_id'] ?? 0);
            $quantity = (int)($_POST['quantity'] ?? 1);

            $product = fetchOne($pdo, "SELECT * FROM products WHERE id = ? AND is_active = 1", [$product_id]);
            if (!$product) {
                throw new Exception('Product not found');
            }

            if ($quantity < 1) {
                throw new Exception('Invalid quantity');
            }

            if ($variant_id > 0) {
                $variant = busiaLoadVariant($pdo, $variant_id);
                if (!$variant || (int)$variant['product_id'] !== $product_id) {
                    throw new Exception('That size is no longer available');
                }
            }

            $key = busiaCartKey($product_id, $variant_id > 0 ? $variant_id : null);
            $_SESSION['cart'][$key] = ($_SESSION['cart'][$key] ?? 0) + $quantity;
            $response['success'] = true;
            $response['message'] = 'Product added to cart';
            $response['data']['cart_count'] = array_sum($_SESSION['cart']);
            $response['data']['product_name'] = $product['name'];
            break;

        case 'update':
            $key = $resolveKey();
            $quantity = (int)($_POST['quantity'] ?? 0);

            if (!isset($_SESSION['cart'][$key])) {
                throw new Exception('Product not in cart');
            }

            if ($quantity <= 0) {
                unset($_SESSION['cart'][$key]);
                $response['message'] = 'Product removed from cart';
            } else {
                $_SESSION['cart'][$key] = $quantity;
                $response['message'] = 'Cart updated';
            }

            $response['success'] = true;
            $response['data']['cart_count'] = array_sum($_SESSION['cart']);
            break;

        case 'remove':
            $key = $resolveKey();

            if (!isset($_SESSION['cart'][$key])) {
                throw new Exception('Product not in cart');
            }

            unset($_SESSION['cart'][$key]);
            $response['success'] = true;
            $response['message'] = 'Product removed from cart';
            $response['data']['cart_count'] = array_sum($_SESSION['cart']);
            break;

        case 'get':
            $subtotal = 0;
            $items = [];

            if (!empty($_SESSION['cart'])) {
                $ids = [];
                $variantIds = [];
                foreach (array_keys($_SESSION['cart']) as $cartKey) {
                    [$pid, $vid] = busiaCartParts($cartKey);
                    if ($pid > 0) {
                        $ids[$pid] = $pid;
                    }
                    if ($vid) {
                        $variantIds[$vid] = $vid;
                    }
                }
                $ids = array_values($ids);
                $productMap = [];
                if ($ids) {
                    $placeholders = implode(',', array_fill(0, count($ids), '?'));
                    foreach (fetchAll($pdo, "SELECT * FROM products WHERE id IN ($placeholders)", $ids) as $p) {
                        $productMap[(int)$p['id']] = $p;
                    }
                }
                $variantMap = [];
                foreach (array_keys($variantIds) as $vid) {
                    $variantMap[$vid] = busiaLoadVariant($pdo, $vid);
                }

                foreach ($_SESSION['cart'] as $cartKey => $quantity) {
                    [$pid, $vid] = busiaCartParts($cartKey);
                    if (!isset($productMap[$pid])) {
                        continue;
                    }
                    $product = $productMap[$pid];
                    $variant = $vid ? ($variantMap[$vid] ?? null) : null;
                    $price = $variant ? (float)$variant['variant_price'] : (float)$product['price'];
                    $total = $price * $quantity;
                    $subtotal += $total;

                    $items[] = [
                        'id' => $pid,
                        'key' => (string)$cartKey,
                        'variant_id' => $vid,
                        'variant_label' => $variant ? busiaVariantLabel($variant) : '',
                        'name' => $product['name'],
                        'price' => $price,
                        'quantity' => $quantity,
                        'total' => $total,
                        'product_type' => $product['product_type']
                    ];
                }
            }

            $delivery = ($subtotal >= 5000 || $subtotal == 0) ? 0 : 500;
            $response['success'] = true;
            $response['data'] = [
                'items' => $items,
                'subtotal' => $subtotal,
                'delivery' => $delivery,
                'total' => $subtotal + $delivery,
                'count' => array_sum($_SESSION['cart'])
            ];
            break;

        case 'clear':
            $_SESSION['cart'] = [];
            $response['success'] = true;
            $response['message'] = 'Cart cleared';
            $response['data']['cart_count'] = 0;
            break;

        default:
            throw new Exception('Invalid action');
    }
} catch (Exception $e) {
    $response['message'] = $e->getMessage();
}

echo json_encode($response);
