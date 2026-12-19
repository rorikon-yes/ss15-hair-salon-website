<?php
require 'includes/db_connect.php';
require 'includes/auth.php';
requireAdminLogin();

require_once 'includes/export_dates.php';
[$startDate, $endDate] = exportDateRange();

$filename = 'ss15_appointments_' . date('Ymd_His') . '.csv';
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=' . $filename);

$out = fopen('php://output', 'w');
fputcsv($out, ['Appointment ID', 'Customer Name', 'Email', 'Contact', 'Service Type', 'Minimum Price (RM)', 'Points Eligible', 'Points Awarded', 'Email Verified', 'Date', 'Time', 'Message', 'Promotion Requested', 'Status', 'Created At', 'Updated At']);

$where = [];
$params = [];
$types = '';
if ($startDate !== '') {
    $where[] = 'a.appointment_date >= ?';
    $params[] = $startDate;
    $types .= 's';
}
if ($endDate !== '') {
    $where[] = 'a.appointment_date <= ?';
    $params[] = $endDate;
    $types .= 's';
}
$whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

$sql = "SELECT a.appointment_id, c.customer_name, c.email, c.contact, a.service_type,
               a.service_price_min, a.loyalty_points_eligible, a.loyalty_points_awarded, c.email_verified,
               a.appointment_date, a.appointment_time, a.message, a.promotion_title, a.status, a.created_at, a.updated_at
        FROM appointments a
        JOIN customers c ON a.customer_id = c.customer_id
        {$whereSql}
        ORDER BY a.appointment_date DESC, a.appointment_time DESC";
$stmt = $conn->prepare($sql);
if ($params) $stmt->bind_param($types, ...$params);
$stmt->execute();
$res = $stmt->get_result();
while ($row = $res->fetch_assoc()) {
    fputcsv($out, [
        $row['appointment_id'],
        $row['customer_name'],
        $row['email'],
        $row['contact'],
        $row['service_type'] ?: '-',
        number_format((float)($row['service_price_min'] ?? 0), 2, '.', ''),
        (int)($row['loyalty_points_eligible'] ?? 0),
        (int)($row['loyalty_points_awarded'] ?? 0),
        $row['email_verified'] ? 'Yes' : 'No',
        $row['appointment_date'],
        substr($row['appointment_time'], 0, 5),
        $row['message'],
        $row['promotion_title'] ?: '-',
        $row['status'],
        $row['created_at'],
        $row['updated_at'],
    ]);
}

fclose($out);
$stmt->close();
$conn->close();
exit;
