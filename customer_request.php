<?php
date_default_timezone_set('Asia/Kuala_Lumpur');
require 'includes/db_connect.php'; require 'includes/customer_auth.php'; require 'includes/auth.php'; require_once 'includes/service_catalog.php'; requireCustomerLogin();
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verifyCsrf($_POST['csrf_token'] ?? null)) { http_response_code(403); exit('Invalid request.'); }
$id=(int)($_POST['appointment_id'] ?? 0); $cid=currentCustomerId(); $type=$_POST['request_type'] ?? '';
$date=is_string($_POST['new_date'] ?? null) ? $_POST['new_date'] : ''; $time=is_string($_POST['new_time'] ?? null) ? $_POST['new_time'] : '';
try {
 if (!in_array($type,['cancel','reschedule'],true)) throw new Exception('Invalid request type.');
 $conn->begin_transaction();
 $stmt=$conn->prepare('SELECT * FROM appointments WHERE appointment_id=? AND customer_id=? FOR UPDATE'); $stmt->bind_param('ii',$id,$cid); $stmt->execute(); $a=$stmt->get_result()->fetch_assoc(); $stmt->close();
 if (!$a || !in_array($a['status'],['Pending Email Verification','Pending','Confirmed'],true)) throw new Exception('This appointment cannot be changed.');
 if (strtotime($a['appointment_date'].' '.$a['appointment_time']) < time()+86400) throw new Exception('Requests must be made at least 24 hours before the appointment.');
 $stmt=$conn->prepare("SELECT request_id FROM appointment_change_requests WHERE appointment_id=? AND status='Pending' LIMIT 1"); $stmt->bind_param('i',$id); $stmt->execute(); $pending=$stmt->get_result()->fetch_assoc(); $stmt->close(); if ($pending) throw new Exception('A request is already awaiting review.');
 if ($type === 'reschedule') {
  $d=DateTimeImmutable::createFromFormat('!Y-m-d',$date);
  if (!$d || $d->format('Y-m-d') !== $date || !preg_match('/^(?:[01][0-9]|2[0-3]):(?:00|30)$/',$time)) throw new Exception('Enter a valid date and a time on the half hour.');
  $ts=strtotime($date.' '.$time); if ($ts <= time() || $time < '11:00' || $ts+ss15ServiceDuration($a['service_type'])*60 > strtotime($date.' 20:00')) throw new Exception('Choose a future time within opening hours for this service.');
  if ($date === $a['appointment_date'] && $time === substr($a['appointment_time'],0,5)) throw new Exception('Choose a different date or time.');
  $time.=':00';
  // The choice may have been booked since the list was loaded. It is also
  // rechecked under a slot lock when an admin approves the request.
  $stmt=$conn->prepare("SELECT appointment_id FROM appointments WHERE appointment_date=? AND appointment_time=? AND status <> 'Cancelled' AND appointment_id<>? LIMIT 1");
  $stmt->bind_param('ssi',$date,$time,$id); $stmt->execute(); $taken=$stmt->get_result()->fetch_assoc(); $stmt->close();
  if ($taken) throw new Exception('That time is already booked. Please choose another.');
 } else { $date=null; $time=null; }
 $stmt=$conn->prepare("INSERT INTO appointment_change_requests (appointment_id,customer_id,request_type,proposed_date,proposed_time,status) VALUES (?,?,?,?,?,'Pending')"); $stmt->bind_param('iisss',$id,$cid,$type,$date,$time); if (!$stmt->execute()) throw new Exception('Could not save request.'); $stmt->close(); $conn->commit();
 header('Location: customer_appointments.php?message='.urlencode('Request sent for admin approval.')); exit;
} catch (Throwable $e) { $conn->rollback(); header('Location: customer_appointments.php?error='.urlencode($e->getMessage())); exit; }
