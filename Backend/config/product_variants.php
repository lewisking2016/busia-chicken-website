<?php
/**
 * Product size variants (KG packs) and cart keys.
 *
 * A product can be sold in several weights (50 KG, 20 KG, 10 KG, ...) without
 * the admin creating a duplicate product for each one. The variants live in
 * `product_variants` (variant_name = 'Weight', variant_value = '50').
 *
 * Cart rows keep a plain product id when no size was chosen, and
 * "productId:variantId" when the shopper picked a size.
 */
declare(strict_types=1);

if (!function_exists('busiaVariantLabel')) {
    function busiaVariantLabel(array $variant): string
    {
        $value = trim((string)($variant['variant_value'] ?? ''));
        if ($value === '') {
            return (string)($variant['variant_name'] ?? '');
        }
        // Only strip trailing zeros after a decimal point ("10" must stay "10").
        $clean = str_contains($value, '.') ? rtrim(rtrim($value, '0'), '.') : $value;
        if ($clean === '') {
            $clean = $value;
        }
        return preg_match('/kg$/i', $clean) ? $clean : $clean . ' KG';
    }
}

if (!function_exists('busiaVariantKg')) {
    function busiaVariantKg(array $variant): float
    {
        return (float)preg_replace('/[^0-9.]/', '', (string)($variant['variant_value'] ?? ''));
    }
}

if (!function_exists('busiaLoadVariants')) {
    /**
     * Load variants for the given product ids, grouped by product id and
     * sorted smallest pack first.
     *
     * @return array<int, array<int, array>>
     */
    function busiaLoadVariants(?PDO $pdo, array $productIds = []): array
    {
        if (!$pdo) {
            return [];
        }
        $ids = array_values(array_unique(array_filter(array_map('intval', $productIds))));
        try {
            if ($ids) {
                $placeholders = implode(',', array_fill(0, count($ids), '?'));
                $stmt = $pdo->prepare("SELECT * FROM product_variants WHERE product_id IN ($placeholders) ORDER BY product_id ASC, variant_price ASC");
                $stmt->execute($ids);
            } else {
                $stmt = $pdo->query('SELECT * FROM product_variants ORDER BY product_id ASC, variant_price ASC');
            }
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable $e) {
            @error_log('Failed to load product variants: ' . $e->getMessage());
            return [];
        }

        $grouped = [];
        foreach ($rows as $row) {
            $pid = (int)$row['product_id'];
            $grouped[$pid][] = $row;
        }
        foreach ($grouped as &$list) {
            usort($list, static fn($a, $b) => busiaVariantKg($a) <=> busiaVariantKg($b));
        }
        unset($list);
        return $grouped;
    }
}

if (!function_exists('busiaLoadVariant')) {
    function busiaLoadVariant(?PDO $pdo, int $variantId): ?array
    {
        if (!$pdo || $variantId <= 0) {
            return null;
        }
        try {
            $stmt = $pdo->prepare('SELECT * FROM product_variants WHERE id = ? LIMIT 1');
            $stmt->execute([$variantId]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return $row ?: null;
        } catch (Throwable $e) {
            @error_log('Failed to load product variant: ' . $e->getMessage());
            return null;
        }
    }
}

if (!function_exists('busiaSaveVariants')) {
    /**
     * Replace a product's size list from posted parallel arrays.
     * Only runs when the form actually carried the variants block.
     */
    function busiaSaveVariants(PDO $pdo, int $productId, array $post): void
    {
        if ($productId <= 0 || !isset($post['variants_submitted'])) {
            return;
        }

        $kgs = $post['variant_kg'] ?? [];
        $prices = $post['variant_price'] ?? [];
        $stocks = $post['variant_stock'] ?? [];
        $clean = [];

        foreach ((array)$kgs as $i => $kg) {
            $kg = trim((string)$kg);
            if ($kg === '' || !is_numeric($kg)) {
                continue;
            }
            $price = (float)($prices[$i] ?? 0);
            if ($price <= 0) {
                continue;
            }
            $clean[] = [
                'kg' => rtrim(rtrim(number_format((float)$kg, 2, '.', ''), '0'), '.'),
                'price' => $price,
                'stock' => max(0, (int)($stocks[$i] ?? 0)),
            ];
        }

        $pdo->prepare('DELETE FROM product_variants WHERE product_id = ?')->execute([$productId]);

        if (!$clean) {
            return;
        }

        $stmt = $pdo->prepare("INSERT INTO product_variants (product_id, variant_name, variant_value, variant_price, variant_stock) VALUES (?, 'Weight', ?, ?, ?)");
        foreach ($clean as $row) {
            $stmt->execute([$productId, $row['kg'], $row['price'], $row['stock']]);
        }
    }
}

if (!function_exists('busiaCartKey')) {
    function busiaCartKey(int $productId, ?int $variantId = null): string
    {
        return $variantId ? $productId . ':' . $variantId : (string)$productId;
    }
}

if (!function_exists('busiaCartParts')) {
    /**
     * @return array{0:int,1:?int} product id and optional variant id
     */
    function busiaCartParts($key): array
    {
        $parts = explode(':', (string)$key, 2);
        $pid = (int)$parts[0];
        $vid = isset($parts[1]) && (int)$parts[1] > 0 ? (int)$parts[1] : null;
        return [$pid, $vid];
    }
}
