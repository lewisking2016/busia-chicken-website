<?php
/**
 * E-Commerce Shop Page � Premium Redesign
 */
declare(strict_types=1);

$path_prefix = '../';
$page_title = 'Shop - Buy Chicken Products, Eggs & Feeds | Busia Chicken Limited';

include __DIR__ . '/../includes/header.php';

// Get database connection and load products via shared source
$pdo = function_exists('getDB') ? getDB() : (function_exists('getDatabaseConnection') ? getDatabaseConnection() : null);
$products = [];
require_once __DIR__ . '/../includes/product_source.php';
$products = loadDisplayProducts($pdo);

// Size (KG) options for every product on this page.
require_once __DIR__ . '/../../Backend/config/product_variants.php';
$variantsByProduct = busiaLoadVariants($pdo, array_column($products, 'id'));
$sizeOptions = [];
foreach ($variantsByProduct as $productVariants) {
    foreach ($productVariants as $variant) {
        $kg = busiaVariantKg($variant);
        if ($kg > 0) {
            $sizeOptions[(string)$variant['variant_value']] = busiaVariantLabel($variant);
        }
    }
}
if ($sizeOptions) {
    uksort($sizeOptions, static fn($a, $b) => (float)$a <=> (float)$b);
}
?>

<!-- Page Hero -->
<section class="page-hero" style="background-image:url('<?php echo htmlspecialchars(cms_img('shop', 'hero_image', '/Frontend/images/adbg.webp'), ENT_QUOTES, 'UTF-8'); ?>');">
    <div class="container">
        <nav class="breadcrumb" data-reveal="fade"><a href="/">Home</a><span class="sep">/</span><span>Shop</span></nav>
        <h1 data-reveal="fade" data-reveal-delay="100"><?php echo cms_html('shop', 'hero_title'); ?></h1>
        <p data-reveal="fade" data-reveal-delay="200"><?php echo cms_text('shop', 'hero_subtitle'); ?></p>
    </div>
</section>

<!-- Shop Content -->
<section class="section-pad" style="background:var(--cream-50);" id="products">
    <div class="container">
        <div class="section-head" data-reveal>
            <span class="eyebrow" style="color:var(--gold-ink);font-weight:800;letter-spacing:0.08em;"><i data-lucide="sparkles" style="width:13px;height:13px;display:inline-block;vertical-align:-2px;"></i> <?php echo cms_text('shop', 'intro_eyebrow'); ?></span>
            <h2 class="section-title"><?php echo cms_html('shop', 'intro_title'); ?></h2>
            <p class="lead"><?php echo cms_text('shop', 'intro_lead'); ?></p>
        </div>

        <div class="shop-layout" style="display:grid;grid-template-columns:250px 1fr;gap:clamp(1.6rem,3vw,3rem);align-items:start;">

            <!-- Sidebar: Filters -->
            <aside data-reveal="left">
                <div class="p-card" style="position:sticky;top:calc(var(--nav-h) + 20px);">
                    <div style="display:flex;align-items:center;gap:0.6rem;margin-bottom:1.2rem;padding-bottom:0.8rem;border-bottom:1px solid rgba(11,61,23,0.1);">
                        <i data-lucide="filter" style="width:20px;height:20px;color:var(--brand-600);"></i>
                        <h3 style="margin:0;font-size:1.15rem;">Filters</h3>
                    </div>

                    <div style="margin-bottom:1.6rem;">
                        <h4 style="font-size:0.85rem;font-weight:700;letter-spacing:0.08em;text-transform:uppercase;color:var(--brand-900);margin-bottom:0.9rem;">Product Type</h4>
                        <form class="product-filters">
                        <div style="display:flex;flex-direction:column;gap:0.6rem;">
                            <?php
                            require_once __DIR__ . '/../../Backend/api/dropdowns.php';
                            $types = getSystemDropdownOptions('product_types');
                            foreach ($types as $t):
                            ?>
                            <label style="display:flex;align-items:center;gap:0.6rem;cursor:pointer;color:var(--gray-600);font-size:0.92rem;">
                                <input type="checkbox" name="type" value="<?php echo htmlspecialchars($t['option_value']); ?>" class="form-checkbox" style="accent-color:var(--brand-600);"> <?php echo htmlspecialchars($t['option_label']); ?>
                            </label>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div style="margin-bottom:1.6rem;">
                        <h4 style="font-size:0.85rem;font-weight:700;letter-spacing:0.08em;text-transform:uppercase;color:var(--brand-900);margin-bottom:0.9rem;">Availability</h4>                        <div style="display:flex;flex-direction:column;gap:0.6rem;">
                            <label style="display:flex;align-items:center;gap:0.6rem;cursor:pointer;color:var(--gray-600);font-size:0.92rem;">
                                <input type="checkbox" name="availability" value="in-stock" class="form-checkbox" checked style="accent-color:var(--brand-600);"> In Stock
                            </label>
                            <label style="display:flex;align-items:center;gap:0.6rem;cursor:pointer;color:var(--gray-600);font-size:0.92rem;">
                                <input type="checkbox" name="availability" value="preorder" class="form-checkbox" style="accent-color:var(--brand-600);"> Pre-Order
                            </label>
                        </div>
                    </div>

                    <?php if ($sizeOptions): ?>
                    <div style="margin-bottom:1.6rem;">
                        <h4 style="font-size:0.85rem;font-weight:700;letter-spacing:0.08em;text-transform:uppercase;color:var(--brand-900);margin-bottom:0.9rem;">Size (KG)</h4>
                        <div style="display:flex;flex-direction:column;gap:0.6rem;">
                            <?php foreach ($sizeOptions as $kgValue => $kgLabel): ?>
                            <label style="display:flex;align-items:center;gap:0.6rem;cursor:pointer;color:var(--gray-600);font-size:0.92rem;">
                                <input type="checkbox" name="size" value="<?php echo htmlspecialchars((string)$kgValue, ENT_QUOTES, 'UTF-8'); ?>" class="form-checkbox" style="accent-color:var(--brand-600);"> <?php echo htmlspecialchars($kgLabel, ENT_QUOTES, 'UTF-8'); ?>
                            </label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>

                    <button type="button" class="btn btn-outline" id="reset-filters" style="width:100%;margin-top:0.8rem;font-size:0.9rem;">Reset Filters</button>
                    </form>
                </div>
            </aside>

            <!-- Main Content -->
            <div data-reveal="right">
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1.6rem;padding-bottom:0.9rem;border-bottom:1px solid rgba(11,61,23,0.1);flex-wrap:wrap;gap:0.8rem;">
                    <p style="color:var(--gray-600);margin:0;font-size:0.95rem;">Showing <strong id="products-count"><?php echo count($products); ?></strong> products</p>
                    <div style="display:flex;gap:0.8rem;align-items:center;">
                        <label style="font-size:0.9rem;color:var(--gray-600);">Sort by:</label>
                        <select style="padding:0.5rem 2rem 0.5rem 0.8rem;border-radius:4px;border:1px solid rgba(11,61,23,0.15);background-color:#fff;font-size:0.9rem;color:var(--dark);cursor:pointer;outline:none;">
                            <option>Newest Arrivals</option>
                            <option>Price: Low to High</option>
                            <option>Price: High to Low</option>
                        </select>
                    </div>
                </div>

                <div class="product-grid">
                    <?php
                    if (!empty($products)) {
                        foreach ($products as $index => $product):
                            $img = $product['image_url'] ?? $product['img'] ?? '';
                            if (!$img) {
                                $img = cms_product_image((string)($product['product_type'] ?? 'feed'));
                            }
                            $stock = $product['stock_quantity'] ?? 0;
                            $inStock = $stock > 0;
                            $productSizes = $variantsByProduct[(int)$product['id']] ?? [];
                            $sizeValues = array_map(static fn($v) => (string)$v['variant_value'], $productSizes);
                            $displayPrice = (float)$product['price'];
                            if ($productSizes) {
                                $variantPrices = array_map(static fn($v) => (float)$v['variant_price'], $productSizes);
                                $displayPrice = min($variantPrices);
                            }
                    ?>
                        <div class="product-card" data-id="<?php echo $product['id']; ?>" data-type="<?php echo htmlspecialchars($product['product_type'] ?? '', ENT_QUOTES); ?>" data-sizes="<?php echo htmlspecialchars(implode(',', $sizeValues), ENT_QUOTES); ?>" data-instock="<?php echo $inStock ? '1' : '0'; ?>">
                        <a href="/Frontend/pages/product-detail.php?id=<?php echo $product['id']; ?>" style="display:block;text-decoration:none;color:inherit;">
                            <div class="product-image">
                                <?php if ($inStock): ?>
                                    <span class="product-badge badge-red">In Stock</span>
                                <?php else: ?>
                                    <span class="product-badge badge-muted">Out of Stock</span>
                                <?php endif; ?>
                                <img src="<?php echo htmlspecialchars(optimizedShopImage($img), ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>" width="640" height="480" loading="lazy" decoding="async">
                            </div>
                        </a>
                        <div class="product-body">
                            <h4 class="product-name">
                                <a href="/Frontend/pages/product-detail.php?id=<?php echo $product['id']; ?>" style="color:inherit;text-decoration:none;font-weight:inherit;">
                                    <?php echo htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8'); ?>
                                </a>
                            </h4>
                            <p class="product-description"><?php echo htmlspecialchars(substr($product['description'] ?? '', 0, 80) . '...', ENT_QUOTES, 'UTF-8'); ?></p>
                            <?php if ($productSizes): ?>
                            <div style="display:flex;flex-wrap:wrap;gap:4px;margin-bottom:0.7rem;">
                                <?php foreach ($productSizes as $sizeVariant): ?>
                                <span style="font-size:0.68rem;font-weight:700;padding:2px 7px;border-radius:999px;background:rgba(15,71,43,0.07);color:var(--brand-700);border:1px solid rgba(15,71,43,0.15);"><?php echo htmlspecialchars(busiaVariantLabel($sizeVariant)); ?></span>
                                <?php endforeach; ?>
                            </div>
                            <?php endif; ?>
                            <div class="product-meta" style="display:flex;justify-content:space-between;align-items:center;">
                                <span class="product-price"><?php if ($productSizes): ?><small style="font-weight:600;color:var(--gray-500);font-size:0.75rem;">From</small> <?php endif; ?><?php echo htmlspecialchars(currency_label()); ?> <?php echo number_format($displayPrice, 0); ?></span>
                                <?php if ($inStock): ?>
                                    <span class="tag-red"><i data-lucide="check" style="width:11px;height:11px;"></i> Fresh Batch</span>
                                <?php endif; ?>
                            </div>
                            <button class="add-to-cart-btn btn <?php echo $inStock ? 'btn-primary' : 'btn-outline'; ?>" data-id="<?php echo $product['id']; ?>" data-qty="1" style="width:100%;justify-content:center;" <?php echo !$inStock ? 'disabled' : ''; ?>>
                                <i data-lucide="shopping-cart" style="width:18px;height:18px;"></i>
                                <?php echo $inStock ? 'Add to Cart' : 'Out of Stock'; ?>
                            </button>
                        </div>
                    </div>
                    <?php
                        endforeach;
                    } else {
                    ?>
                    <div style="grid-column:1/-1;text-align:center;padding:var(--space-4xl) 0;">
                        <i data-lucide="package-x" style="width:48px;height:48px;color:var(--gray-400);margin-bottom:var(--space-md);"></i>
                        <p style="color:var(--gray-600);font-size:1.125rem;"><?php echo cms_text('shop', 'empty_message'); ?></p>
                    </div>
                    <?php } ?>
                </div>

                <?php if (count($products) > 12): ?>
                <div id="shop-pagination" style="display:flex;justify-content:center;gap:0.5rem;margin-top:3rem;flex-wrap:wrap;"></div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<script>
(function () {
    const PER_PAGE = 12;
    const grid = document.querySelector('.product-grid');
    if (!grid) return;
    const pager = document.getElementById('shop-pagination');
    const cards = Array.from(grid.querySelectorAll('.product-card'));
    let page = 1;

    function matches(card) {
        return card.dataset.show !== '0';
    }

    function makeButton(label, targetPage, active, disabled) {
        const b = document.createElement('button');
        b.type = 'button';
        b.textContent = label;
        b.className = 'btn ' + (active ? 'btn-primary' : 'btn-outline');
        b.style.padding = '0.5rem 1rem';
        b.disabled = !!disabled;
        if (disabled) b.style.opacity = '0.45';
        if (!disabled && !active) {
            b.addEventListener('click', function () {
                page = targetPage;
                render();
                document.getElementById('products').scrollIntoView({ behavior: 'smooth', block: 'start' });
            });
        }
        return b;
    }

    function render() {
        const matched = cards.filter(matches);
        const totalPages = Math.max(1, Math.ceil(matched.length / PER_PAGE));
        if (page > totalPages) page = totalPages;
        if (page < 1) page = 1;

        const start = (page - 1) * PER_PAGE;
        cards.forEach(function (card) { card.style.display = 'none'; });
        matched.slice(start, start + PER_PAGE).forEach(function (card) { card.style.display = ''; });

        if (!pager) return;
        pager.innerHTML = '';
        if (totalPages <= 1) {
            pager.style.display = 'none';
            return;
        }
        pager.style.display = 'flex';
        pager.appendChild(makeButton('Previous', page - 1, false, page === 1));
        for (let i = 1; i <= totalPages; i++) {
            pager.appendChild(makeButton(String(i), i, i === page, false));
        }
        pager.appendChild(makeButton('Next', page + 1, false, page === totalPages));
    }

    // New page whenever a filter changes
    document.addEventListener('busia:shop-filtered', function () {
        page = 1;
        render();
    });

    // Reset Filters
    const reset = document.getElementById('reset-filters');
    if (reset) {
        reset.addEventListener('click', function () {
            document.querySelectorAll('.shop-layout aside input[type="checkbox"]').forEach(function (input) {
                input.checked = input.name === 'availability' && input.value === 'in-stock';
            });
            cards.forEach(function (card) { card.dataset.show = '1'; });
            document.dispatchEvent(new CustomEvent('busia:shop-filtered'));
        });
    }

    render();
})();
</script>

<?php
include __DIR__ . '/../includes/footer.php';
?>
