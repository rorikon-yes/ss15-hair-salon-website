<?php
// toggle_bookmark.php
// Toggle a gallery image bookmark for the logged-in customer.
// Requires customer login. Accepts POST with image_url and image_title.

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Accept');

require 'includes/db_connect.php';
require 'includes/customer_auth.php';
require_once 'includes/auth.php';

requireCustomerLogin();

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    echo json_encode(['success' => true]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Only POST allowed.']);
    exit;
}

$customerId = currentCustomerId();
$rawInput = file_get_contents('php://input');
$data = json_decode($rawInput, true);
if (!is_array($data)) $data = $_POST;
if (!verifyCsrf($data['csrf_token'] ?? null)) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Invalid security token. Reload and try again.']);
    exit;
}

$imageUrl = trim($data['image_url'] ?? '');
$imageTitle = trim($data['image_title'] ?? '');

if ($imageUrl === '') {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'image_url is required.']);
    exit;
}

// Check if already bookmarked
$stmt = $conn->prepare("SELECT bookmark_id FROM gallery_bookmarks WHERE customer_id = ? AND image_url = ? LIMIT 1");
$stmt->bind_param('is', $customerId, $imageUrl);
$stmt->execute();
$exists = $stmt->get_result()->fetch_assoc();
$stmt->close();

if ($exists) {
    // Remove bookmark
    $stmt = $conn->prepare("DELETE FROM gallery_bookmarks WHERE bookmark_id = ?");
    $stmt->bind_param('i', $exists['bookmark_id']);
    $stmt->execute();
    $stmt->close();
    echo json_encode(['success' => true, 'action' => 'removed', 'message' => 'Removed from saved styles.']);
} else {
    // Add bookmark
    $stmt = $conn->prepare("INSERT INTO gallery_bookmarks (customer_id, image_url, image_title) VALUES (?, ?, ?)");
    $stmt->bind_param('iss', $customerId, $imageUrl, $imageTitle);
    $stmt->execute();
    $stmt->close();
    echo json_encode(['success' => true, 'action' => 'added', 'message' => 'Added to saved styles.']);
}

$conn->close();
?>
