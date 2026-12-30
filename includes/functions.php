<?php
/**
 * Shared helpers: XSS escaping, redirects, money, units, uploads, queries.
 */

function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

function post(string $key): string
{
    return is_string($_POST[$key] ?? null) ? trim($_POST[$key]) : '';
}

function query_str(string $key): string
{
    return is_string($_GET[$key] ?? null) ? trim($_GET[$key]) : '';
}

function flash(?string $type = null, ?string $message = null): ?array
{
    if ($type !== null && $message !== null) {
        $_SESSION['flash'] = ['type' => $type, 'message' => $message];
        return null;
    }
    $item = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $item;
}

function log_activity(?int $userId, string $action): void
{
    global $pdo;
    $pdo->prepare('INSERT INTO activity_logs (user_id, action) VALUES (?, ?)')->execute([$userId, $action]);
}

function money(float $amount): string
{
    return '$' . number_format($amount, 2);
}

function unit_rows(bool $activeOnly = true): array
{
    static $cached = null;
    if ($cached === null) {
        $fallback = [
            'KG' => ['code' => 'KG', 'label' => 'kg', 'kg_factor' => 1.0, 'is_active' => 1],
            'HALF_KG' => ['code' => 'HALF_KG', 'label' => '½ kg', 'kg_factor' => 0.5, 'is_active' => 1],
            'QUARTER_KG' => ['code' => 'QUARTER_KG', 'label' => '¼ kg', 'kg_factor' => 0.25, 'is_active' => 1],
            'PCS' => ['code' => 'PCS', 'label' => 'pcs', 'kg_factor' => null, 'is_active' => 1],
        ];
        try {
            global $pdo;
            $rows = $pdo->query('SELECT code, label, kg_factor, is_active FROM units ORDER BY id ASC')->fetchAll();
            if ($rows) {
                $cached = [];
                foreach ($rows as $r) {
                    $cached[$r['code']] = [
                        'code' => $r['code'],
                        'label' => $r['label'],
                        'kg_factor' => $r['kg_factor'] !== null ? (float) $r['kg_factor'] : null,
                        'is_active' => (int) $r['is_active'],
                    ];
                }
            } else {
                $cached = $fallback;
            }
        } catch (Throwable $e) {
            $cached = $fallback;
        }
    }
    if (!$activeOnly) {
        return $cached;
    }
    return array_filter($cached, fn($r) => !empty($r['is_active']));
}

function unit_label(string $unit): string
{
    $rows = unit_rows(false);
    return $rows[$unit]['label'] ?? $unit;
}

function unit_factor(string $unit): ?float
{
    $rows = unit_rows(false);
    return $rows[$unit]['kg_factor'] ?? null;
}

function convert_unit_price(float $basePrice, string $fromUnit, string $toUnit): ?float
{
    if ($fromUnit === $toUnit) {
        return round($basePrice, 2);
    }
    $fromFactor = unit_factor($fromUnit);
    $toFactor = unit_factor($toUnit);
    if ($fromFactor === null || $fromFactor <= 0 || $toFactor === null || $toFactor <= 0) {
        return null;
    }
    return round($basePrice * ($toFactor / $fromFactor), 2);
}

function units(): array
{
    $out = [];
    foreach (unit_rows(true) as $code => $r) {
        $out[$code] = $r['label'];
    }
    return $out;
}

function product_unit_prices(int $productId, string $baseUnit, float $basePrice, bool $includeConverted = true): array
{
    $allUnits = unit_rows(false);
    $prices = [
        $baseUnit => [
            'code' => $baseUnit,
            'label' => $allUnits[$baseUnit]['label'] ?? $baseUnit,
            'price' => round($basePrice, 2),
            'factor' => $allUnits[$baseUnit]['kg_factor'] ?? null,
            'explicit' => true,
        ],
    ];
    try {
        $rows = fetch_all('SELECT unit, quantity, price FROM product_units WHERE product_id = ? ORDER BY id ASC', [$productId]);
        foreach ($rows as $r) {
            $code = $r['unit'];
            $prices[$code] = [
                'code' => $code,
                'label' => $allUnits[$code]['label'] ?? $code,
                'quantity' => (float) ($r['quantity'] ?? 1),
                'price' => round((float) $r['price'], 2),
                'factor' => $allUnits[$code]['kg_factor'] ?? null,
                'explicit' => true,
            ];
        }
    } catch (Throwable $e) {
        // product_units table may not exist yet before migration
    }

    if ($includeConverted) {
        $baseFactor = $allUnits[$baseUnit]['kg_factor'] ?? null;
        if ($baseFactor !== null && $baseFactor > 0) {
            foreach (unit_rows(true) as $code => $uRow) {
                if (!isset($prices[$code]) && $uRow['kg_factor'] !== null) {
                    $converted = convert_unit_price($basePrice, $baseUnit, $code);
                    if ($converted !== null) {
                        $prices[$code] = [
                            'code' => $code,
                            'label' => $uRow['label'],
                            'price' => $converted,
                            'factor' => $uRow['kg_factor'],
                            'explicit' => false,
                        ];
                    }
                }
            }
        }
    }
    return array_values($prices);
}

function roles(): array
{
    return ['admin' => 'Administrator', 'farmer' => 'Farmer', 'wholesaler' => 'Wholesaler', 'retailer' => 'Retailer', 'consumer' => 'Consumer'];
}

function url(string $path = ''): string
{
    return BASE_URL . ltrim($path, '/');
}

function asset(string $path): string
{
    return url('assets/' . ltrim($path, '/'));
}

function upload_url(string $folder, ?string $file): string
{
    if (!$file) {
        return '';
    }
    return url('uploads/' . $folder . '/' . rawurlencode($file));
}

/**
 * Resolve a product's image URL, falling back to a matching crop image or hero harvest visual.
 */
function product_image_url(array $product): string
{
    if (!empty($product['image'])) {
        $path = BASE_PATH . '/uploads/products/' . $product['image'];
        if (is_file($path)) {
            return upload_url('products', $product['image']);
        }
    }
    $haystack = strtolower(trim(($product['crop'] ?? '') . ' ' . ($product['name'] ?? '')));
    $fallbacks = [
        'tomato' => 'tomatoes.jpg',
        'yaanyo' => 'tomatoes.jpg',
        'banana' => 'bananas.jpg',
        'moos' => 'bananas.jpg',
        'onion' => 'onions.jpg',
        'basal' => 'onions.jpg',
        'mango' => 'mangoes.jpg',
        'cambo' => 'mangoes.jpg',
        'maize' => 'maize.jpg',
        'corn' => 'maize.jpg',
        'galley' => 'maize.jpg',
    ];
    foreach ($fallbacks as $keyword => $file) {
        if (strpos($haystack, $keyword) !== false && is_file(BASE_PATH . '/uploads/products/' . $file)) {
            return upload_url('products', $file);
        }
    }
    if (is_file(BASE_PATH . '/assets/images/hero-harvest.jpg')) {
        return asset('images/hero-harvest.jpg');
    }
    return '';
}

/**
 * Secure image upload (JPG/PNG, max 2 MB). Returns stored filename or ''.
 */
function save_image(array $file, string $folder, bool $required = false): array
{
    $dir = BASE_PATH . '/uploads/' . $folder;
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png'];
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return $required ? [null, 'Please choose an image (JPG or PNG).'] : ['', null];
    }
    if (($file['error'] ?? 0) !== UPLOAD_ERR_OK || ($file['size'] ?? 0) > 2 * 1024 * 1024) {
        return [null, 'Image must be JPG or PNG and at most 2 MB.'];
    }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    if (!isset($allowed[$mime])) {
        return [null, 'Only JPG and PNG images are allowed.'];
    }
    $name = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];
    if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) {
        return [null, 'Could not save the image.'];
    }
    return [$name, null];
}

function fetch_all(string $sql, array $params = []): array
{
    global $pdo;
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function fetch_one(string $sql, array $params = []): ?array
{
    global $pdo;
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $row = $stmt->fetch();
    return $row ?: null;
}

function fetch_count(string $sql, array $params = []): int
{
    global $pdo;
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return (int) $stmt->fetchColumn();
}

function current_user(): ?array
{
    return $GLOBALS['auth_user'] ?? null;
}

/**
 * Latest recorded price for a commodity + market + unit.
 * If that unit is missing, convert from a KG price (½ kg = 0.5, ¼ kg = 0.25).
 */
function latest_price(int $commodityId, int $marketId, string $unit): ?float
{
    $row = fetch_one(
        'SELECT price FROM market_prices
         WHERE commodity_id = ? AND market_id = ? AND unit = ?
         ORDER BY recorded_date DESC, id DESC LIMIT 1',
        [$commodityId, $marketId, $unit]
    );
    if ($row) {
        return (float) $row['price'];
    }
    if ($unit === 'KG') {
        return null;
    }
    $kg = fetch_one(
        'SELECT price FROM market_prices
         WHERE commodity_id = ? AND market_id = ? AND unit = ?
         ORDER BY recorded_date DESC, id DESC LIMIT 1',
        [$commodityId, $marketId, 'KG']
    );
    if (!$kg) {
        return null;
    }
    return convert_unit_price((float) $kg['price'], 'KG', $unit);
}

function list_item_cost(array $item): ?float
{
    $price = latest_price((int) $item['commodity_id'], (int) $item['market_id'], $item['unit']);
    return $price === null ? null : $price * (float) $item['quantity'];
}
