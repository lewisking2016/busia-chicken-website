<?php
/**
 * E-Commerce Product Detail Page
 */
declare(strict_types=1);

$path_prefix = '../';
$page_title = 'Product Details | Busia Chicken Limited - The Chicken People';

include __DIR__ . '/../includes/header.php';

$pdo = getDB();
$productId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$productSlug = isset($_GET['slug']) ? trim($_GET['slug']) : '';

$product = null;
if ($pdo) {
    try {
        if ($productId > 0) {
            $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ? AND is_active = 1");
            $stmt->execute([$productId]);
            $product = $stmt->fetch(PDO::FETCH_ASSOC);
        } elseif ($productSlug !== '') {
            $stmt = $pdo->prepare("SELECT * FROM products WHERE slug = ? AND is_active = 1");
            $stmt->execute([$productSlug]);
            $product = $stmt->fetch(PDO::FETCH_ASSOC);
        }
    } catch (Exception $e) {
        @error_log("Failed to fetch product details: " . $e->getMessage());
    }
}

// Fallback to local data list if DB record not found
if (!$product) {
    require_once __DIR__ . '/../includes/product_source.php';
    $fallbackList = getFallbackProducts();
    foreach ($fallbackList as $p) {
        if (($productId > 0 && $p['id'] == $productId) || ($productSlug !== '' && $p['slug'] === $productSlug)) {
            $product = $p;
            break;
        }
    }
}

// If still not found, show error state
if (!$product) {
    ?>
    <div class="container" style="padding: 100px 20px; text-align: center;">
        <i data-lucide="alert-triangle" style="width: 64px; height: 64px; color: var(--accent); margin-bottom: 20px;"></i>
        <h2>Product Not Found</h2>
        <p style="color: var(--gray-600); margin-bottom: 30px;">The product you are looking for does not exist or has been removed.</p>
        <a href="/Frontend/pages/shop.php" class="btn btn-primary">Back to Shop</a>
    </div>
    <?php
    include '../includes/footer.php';
    exit;
}

$page_title = $product['name'] . ' - Buy Online | Busia Chicken Farm';

// Size (KG) options for this product.
require_once __DIR__ . '/../../Backend/config/product_variants.php';
$sizeVariants = busiaLoadVariants($pdo, [(int)$product['id']])[(int)$product['id']] ?? [];
$variantStock = 0;
foreach ($sizeVariants as $sizeVariant) {
    $variantStock += (int)($sizeVariant['variant_stock'] ?? 0);
}
$inStock = ($product['stock_quantity'] ?? 0) > 0 || $variantStock > 0;
?>

<!-- Product Detail Hero / Breadcrumb -->
<section style="padding: var(--space-4xl) 0 var(--space-xl); background: #f8fafc; border-bottom: 1px solid rgba(0,0,0,0.05);">
    <div class="container">
        <div style="font-size: 0.88rem; color: var(--gray-500); margin-bottom: 15px; display: flex; gap: 8px; align-items: center;">
            <a href="/" style="color: inherit; text-decoration: none;">Home</a>
            <span>/</span>
            <a href="/Frontend/pages/shop.php" style="color: inherit; text-decoration: none;">Shop</a>
            <span>/</span>
            <span style="color: var(--primary); font-weight: 600;"><?php echo htmlspecialchars($product['name']); ?></span>
        </div>
    </div>
</section>

<!-- Detail Section -->
<section style="padding: var(--space-4xl) 0; background: #ffffff;">
    <div class="container" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: var(--space-4xl);">
        
        <!-- Left: Image Box -->
        <div style="background: #f8fafc; border-radius: var(--radius-lg); padding: 32px; display: flex; align-items: center; justify-content: center; border: 1px solid rgba(0,0,0,0.05); min-height: 380px;">
            <img src="<?php echo htmlspecialchars(optimizedShopImage(($product['image_url'] ?? '') !== '' ? $product['image_url'] : cms_product_image((string)($product['product_type'] ?? 'other'))), ENT_QUOTES, 'UTF-8'); ?>" 
                 alt="<?php echo htmlspecialchars($product['name']); ?>" 
                 width="800" height="600" fetchpriority="high" decoding="async" style="max-width: 100%; max-height: 320px; object-fit: contain; border-radius: var(--radius-md);">
        </div>

        <!-- Right: Content & Action Box -->
        <div>
            <span style="display: inline-block; padding: 4px 12px; background: rgba(27,94,32,0.08); color: var(--primary); font-weight: 700; border-radius: var(--radius-pill); font-size: 0.75rem; text-transform: uppercase; margin-bottom: 15px;">
                <?php echo htmlspecialchars(str_replace('_', ' ', $product['product_type'] ?? 'Product')); ?>
            </span>
            
            <h1 style="font-family: 'Outfit', sans-serif; font-size: 2.25rem; font-weight: 800; color: var(--dark); margin-bottom: 10px; line-height: 1.2;">
                <?php echo htmlspecialchars($product['name']); ?>
            </h1>

            <div id="detail-price" style="font-size: 1.5rem; font-weight: 800; color: var(--primary); margin-bottom: 24px;"
                 data-currency="<?php echo htmlspecialchars(currency_label(), ENT_QUOTES, 'UTF-8'); ?>"
                 data-base-price="<?php echo (float)$product['price']; ?>">
                <?php echo htmlspecialchars(currency_label()); ?> <?php echo number_format((float)$product['price'], 2); ?>
            </div>

            <?php if ($sizeVariants): ?>
            <style>
                .size-chip{display:inline-flex;flex-direction:column;gap:2px;align-items:flex-start;padding:8px 14px;border-radius:8px;border:1px solid #cbd5e1;background:#fff;cursor:pointer;font-weight:700;font-size:0.9rem;color:var(--dark);transition:all .15s ease;}
                .size-chip small{font-weight:600;font-size:0.72rem;color:var(--gray-500);}
                .size-chip:hover{border-color:var(--primary);}
                .size-chip.active{border-color:var(--primary);background:rgba(27,94,32,0.07);box-shadow:0 0 0 1px var(--primary) inset;}
                .size-chip.active small{color:var(--primary);}
            </style>
            <div style="margin-bottom:24px;">
                <div style="font-size:0.8rem;font-weight:700;letter-spacing:0.06em;text-transform:uppercase;color:var(--gray-500);margin-bottom:10px;">Choose size</div>
                <div id="size-options" style="display:flex;gap:10px;flex-wrap:wrap;">
                    <?php foreach ($sizeVariants as $index => $sizeVariant): ?>
                    <button type="button" class="size-chip<?php echo $index === 0 ? ' active' : ''; ?>"
                            data-variant="<?php echo (int)$sizeVariant['id']; ?>"
                            data-price="<?php echo (float)$sizeVariant['variant_price']; ?>"
                            data-stock="<?php echo (int)$sizeVariant['variant_stock']; ?>">
                        <?php echo htmlspecialchars(busiaVariantLabel($sizeVariant), ENT_QUOTES, 'UTF-8'); ?>
                        <small><?php echo htmlspecialchars(currency_label()); ?> <?php echo number_format((float)$sizeVariant['variant_price'], 0); ?></small>
                    </button>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>

            <p style="color: var(--gray-600); line-height: 1.75; font-size: 1rem; margin-bottom: var(--space-2xl);">
                <?php echo htmlspecialchars($product['description']); ?>
            </p>

            <!-- Stock Status -->
            <div style="display: flex; align-items: center; gap: 8px; margin-bottom: 32px;">
                <span style="width: 10px; height: 10px; border-radius: 50%; background: <?php echo $inStock ? '#16a34a' : '#C9971C'; ?>; display: inline-block;"></span>
                <span id="detail-stock" style="font-weight: 600; font-size: 0.9rem; color: <?php echo $inStock ? '#15803d' : '#8A5B00'; ?>;">
                    <?php echo $inStock ? 'In Stock (' . ($variantStock > 0 ? $variantStock : $product['stock_quantity']) . ' units available)' : 'Out of Stock'; ?>
                </span>
            </div>

            <!-- Quantity Selector & Cart Action -->
            <div style="display: flex; gap: 16px; align-items: center; max-width: 400px;">
                <?php if ($inStock): ?>
                    <div style="display: flex; align-items: center; border: 1px solid #cbd5e1; border-radius: var(--radius-md); background: #ffffff; overflow: hidden; height: 48px;">
                        <button onclick="adjustDetailQty(-1)" style="border: none; background: none; width: 40px; height: 100%; cursor: pointer; font-weight: bold; outline: none;">-</button>
                        <input type="number" id="detail-qty" value="1" min="1" max="<?php echo $product['stock_quantity']; ?>" style="border: none; width: 50px; text-align: center; font-weight: 600; height: 100%; outline: none;" readonly>
                        <button onclick="adjustDetailQty(1)" style="border: none; background: none; width: 40px; height: 100%; cursor: pointer; font-weight: bold; outline: none;">+</button>
                    </div>
                    
                    <button class="add-to-cart-btn btn btn-primary" id="detail-add-btn" data-id="<?php echo $product['id']; ?>" data-qty="1" style="flex: 1; height: 48px; justify-content: center; font-weight: 700; border-radius: var(--radius-md);">
                        <i data-lucide="shopping-cart"></i> Add to Cart
                    </button>
                <?php else: ?>
                    <button class="btn btn-outline" style="flex: 1; height: 48px; justify-content: center; border-radius: var(--radius-md);" disabled>
                        Out of Stock
                    </button>
                <?php endif; ?>
            </div>
        </div>

    </div>
</section>

<script>
(function () {
    const chips = Array.from(document.querySelectorAll('.size-chip'));
    if (!chips.length) return;

    const priceEl = document.getElementById('detail-price');
    const stockEl = document.getElementById('detail-stock');
    const addBtn = document.getElementById('detail-add-btn');
    const qtyInput = document.getElementById('detail-qty');

    function select(chip) {
        chips.forEach(function (c) { c.classList.remove('active'); });
        chip.classList.add('active');

        const price = parseFloat(chip.dataset.price) || 0;
        const stock = parseInt(chip.dataset.stock, 10) || 0;

        if (priceEl) {
            priceEl.textContent = priceEl.dataset.currency + ' ' + price.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        }
        if (stockEl) {
            stockEl.textContent = stock > 0 ? 'In Stock (' + stock + ' units available)' : 'Out of Stock for this size';
            stockEl.style.color = stock > 0 ? '#15803d' : '#8A5B00';
        }
        if (addBtn) {
            addBtn.dataset.variant = chip.dataset.variant;
            addBtn.disabled = stock <= 0;
            const sizeLabel = (chip.childNodes[0] ? chip.childNodes[0].textContent : chip.textContent).trim();
            addBtn.innerHTML = stock > 0
                ? '<i data-lucide="shopping-cart"></i> Add to Cart (' + sizeLabel + ')'
                : 'Out of Stock';
            if (typeof lucide !== 'undefined') lucide.createIcons();
        }
        if (qtyInput) {
            qtyInput.max = stock > 0 ? stock : 1;
            if (parseInt(qtyInput.value, 10) > parseInt(qtyInput.max, 10)) qtyInput.value = qtyInput.max;
            if (addBtn) addBtn.setAttribute('data-qty', qtyInput.value);
        }
    }

    chips.forEach(function (chip) {
        chip.addEventListener('click', function () { select(chip); });
    });

    select(chips[0]);
})();

function adjustDetailQty(delta) {
    const input = document.getElementById('detail-qty');
    if (!input) return;
    let val = parseInt(input.value) + delta;
    const maxVal = parseInt(input.max) || 100;
    if (val < 1) val = 1;
    if (val > maxVal) val = maxVal;
    input.value = val;

    // Sync button data-qty attribute
    const btn = document.getElementById('detail-add-btn');
    if (btn) {
        btn.setAttribute('data-qty', val);
    }
}
</script>

<?php
include __DIR__ . '/../includes/footer.php';
?>
