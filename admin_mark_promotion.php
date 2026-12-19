<?php
require 'includes/db_connect.php'; require 'includes/auth.php'; requireAdminLogin();
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verifyCsrf($_POST['csrf_token'] ?? null)) { http_response_code(403); exit('Invalid request.'); }
$id=(int)($_POST['appointment_id'] ?? 0); $flag=($_POST['is_promotion'] ?? '') === '1' ? 1 : 0;
$stmt=$conn->prepare('UPDATE appointments SET is_promotion=? WHERE appointment_id=?'); $stmt->bind_param('ii',$flag,$id);
if (!$stmt->execute()) { http_response_code(500); exit('Unable to update promotion flag.'); } $stmt->close();
header('Location: admin_dashboard.php?promotion_updated=1'); exit;
