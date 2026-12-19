<?php
// Resolve a promotion reference on the server; never trust a title sent by a client.
function findActivePromotion($conn, $reference) {
    if (!is_string($reference)) return null;
    if (preg_match('/^poster:([a-z0-9_-]+)$/', $reference, $m)) {
        $posters = require __DIR__ . '/promotion_posters.php';
        return $posters[$m[1]] ?? null;
    }
    if (!preg_match('/^db:([1-9][0-9]*)$/', $reference, $m)) return null;
    $today = date('Y-m-d');
    $id = (int)$m[1];
    $stmt = $conn->prepare('SELECT * FROM promotions WHERE promo_id = ? AND is_active = 1 AND start_date <= ? AND end_date >= ? LIMIT 1');
    $stmt->bind_param('iss', $id, $today, $today);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return $row ?: null;
}
