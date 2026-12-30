<?php
function getProducts(PDO $pdo, string $search = '', int $category = 0, int $limit = 60, string $status = 'available'): array
{
    $sql = "SELECT p.*, c.name AS crop, cat.name AS category, f.farm_name, f.location AS farm_location,
                   u.first_name, u.last_name
            FROM products p
            JOIN commodities c ON c.id = p.commodity_id
            JOIN categories cat ON cat.id = c.category_id
            JOIN users u ON u.id = p.farmer_id AND u.status = 'active'
            LEFT JOIN farmer_profiles f ON f.user_id = u.id
            WHERE 1=1";
    $params = [];
    if ($status !== '') {
        $sql .= ' AND p.status = ?';
        $params[] = $status;
    }
    if ($search !== '') {
        $sql .= ' AND (p.name LIKE ? OR c.name LIKE ? OR p.description LIKE ?)';
        array_push($params, "%$search%", "%$search%", "%$search%");
    }
    if ($category > 0) {
        $sql .= ' AND c.category_id = ?';
        $params[] = $category;
    }
    $limit = max(1, min(200, $limit));
    $sql .= " ORDER BY p.harvest_date DESC LIMIT $limit";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function getLatestPrices(PDO $pdo, int $commodity = 0): array
{
    $sql = "SELECT c.id AS commodity_id, c.name AS product, cat.name AS category,
                   m.id AS market_id, m.name AS market, m.location,
                   mp.price, mp.unit, mp.recorded_date, mp.updated_at
            FROM market_prices mp
            JOIN commodities c ON c.id = mp.commodity_id
            JOIN categories cat ON cat.id = c.category_id
            JOIN markets m ON m.id = mp.market_id AND m.status = 'active'
            WHERE mp.recorded_date = (
                SELECT MAX(x.recorded_date) FROM market_prices x
                WHERE x.commodity_id = mp.commodity_id AND x.market_id = mp.market_id AND x.unit = mp.unit
            )";
    $params = [];
    if ($commodity > 0) {
        $sql .= ' AND mp.commodity_id = ?';
        $params[] = $commodity;
    }
    $sql .= ' ORDER BY c.name, mp.unit, mp.price';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

function getProductById(int $id): ?array
{
    return fetch_one(
        "SELECT p.*, c.name AS crop, cat.name AS category, cat.id AS category_id,
                f.farm_name, f.location AS farm_location, f.description AS farm_about,
                u.first_name, u.last_name, u.phone, u.email
         FROM products p
         JOIN commodities c ON c.id = p.commodity_id
         JOIN categories cat ON cat.id = c.category_id
         JOIN users u ON u.id = p.farmer_id
         LEFT JOIN farmer_profiles f ON f.user_id = u.id
         WHERE p.id = ?",
        [$id]
    );
}
