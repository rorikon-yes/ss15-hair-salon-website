<?php
require 'includes/db_connect.php';
require 'includes/auth.php';
requireAdminLogin();

require_once 'includes/export_dates.php';
[$startDate, $endDate] = exportDateRange();

$filename = 'ss15_email_logs_' . date('Ymd_His') . '.csv';
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=' . $filename);

$out = fopen('php://output', 'w');
fputcsv($out, ['Email Log ID', 'Appointment ID', 'Customer ID', 'Customer Name', 'Email Type', 'Recipient Email', 'Subject', 'Status', 'Error Message', 'Created At']);

$where = [];
$params = [];
$types = '';
if ($startDate !== '') {
    $where[] = 'l.created_at >= ?';
    $params[] = $startDate;
    $types .= 's';
}
if ($endDate !== '') {
    $where[] = 'l.created_at < ?';
    $params[] = (new DateTimeImmutable($endDate))->modify('+1 day')->format('Y-m-d');
    $types .= 's';
}
$whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

$sql = "SELECT l.*, c.customer_name
        FROM email_logs l
        LEFT JOIN customers c ON l.customer_id = c.customer_id
        {$whereSql}
        ORDER BY l.created_at DESC";
$stmt = $conn->prepare($sql);
if ($params) $stmt->bind_param($types, ...$params);
$stmt->execute();
$res = $stmt->get_result();
while ($row = $res->fetch_assoc()) {
    fputcsv($out, [
        $row['email_log_id'],
        $row['appointment_id'],
        $row['customer_id'],
        $row['customer_name'] ?: '-',
        $row['email_type'],
        $row['recipient_email'],
        $row['subject'],
        $row['status'],
        $row['error_message'],
        $row['created_at'],
    ]);
}

fclose($out);
$stmt->close();
$conn->close();
exit;
