<?php
date_default_timezone_set('Asia/Kuala_Lumpur');
require 'includes/db_connect.php'; require 'includes/auth.php'; require_once 'includes/service_catalog.php'; requireAdminLogin();
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !verifyCsrf($_POST['csrf_token'] ?? null)) { http_response_code(403); exit('Invalid request.'); }
$id=(int)($_POST['request_id'] ?? 0); $decision=$_POST['decision'] ?? ''; $admin=(int)$_SESSION['admin_id']; $lockName=null;
try {
 if (!in_array($decision,['approve','reject'],true)) throw new Exception('Invalid decision.');
 $stmt=$conn->prepare('SELECT * FROM appointment_change_requests WHERE request_id=?'); $stmt->bind_param('i',$id); $stmt->execute(); $preview=$stmt->get_result()->fetch_assoc(); $stmt->close();
 if (!$preview) throw new Exception('Request not found.');
 if ($decision === 'approve' && $preview['request_type']==='reschedule') {
  $lockName='ss15_slot_'.$preview['proposed_date'].'_'.str_replace(':','',substr($preview['proposed_time'],0,5));
  $stmt=$conn->prepare('SELECT GET_LOCK(?,5) AS acquired'); $stmt->bind_param('s',$lockName); $stmt->execute(); $got=$stmt->get_result()->fetch_assoc()['acquired']; $stmt->close(); if ((int)$got!==1) throw new Exception('Could not lock the requested slot. Try again.');
 }
 $conn->begin_transaction(); $aid=(int)$preview['appointment_id'];
 $stmt=$conn->prepare('SELECT * FROM appointments WHERE appointment_id=? FOR UPDATE');$stmt->bind_param('i',$aid);$stmt->execute();$a=$stmt->get_result()->fetch_assoc();$stmt->close();
 $stmt=$conn->prepare('SELECT * FROM appointment_change_requests WHERE request_id=? FOR UPDATE');$stmt->bind_param('i',$id);$stmt->execute();$r=$stmt->get_result()->fetch_assoc();$stmt->close();
 if (!$a || !$r || $r['status']!=='Pending') throw new Exception('This request has already been handled.');
 if ($decision==='approve') {
  if (!in_array($a['status'],['Pending Email Verification','Pending','Confirmed'],true) || strtotime($a['appointment_date'].' '.$a['appointment_time']) <= time()) throw new Exception('The original appointment is no longer eligible. Reject this request.');
  if ($r['request_type']==='cancel') {
   ss15RefundRewardForCancellation($conn,$a);
   $stmt=$conn->prepare("UPDATE appointments SET status='Cancelled' WHERE appointment_id=?");$stmt->bind_param('i',$aid);if (!$stmt->execute()) throw new Exception('Could not cancel appointment.');$stmt->close();
   $old=$a['status'];$new='Cancelled';$stmt=$conn->prepare('INSERT INTO appointment_status_history (appointment_id,old_status,new_status,changed_by_admin_id) VALUES (?,?,?,?)');$stmt->bind_param('issi',$aid,$old,$new,$admin);if (!$stmt->execute()) throw new Exception('Could not record status history.');$stmt->close();
  } elseif ($r['request_type']==='reschedule') {
   $date=$r['proposed_date'];$time=$r['proposed_time'];$ts=strtotime($date.' '.$time);
   if ($ts<=time() || substr($time,0,5)<'11:00' || $ts+ss15ServiceDuration($a['service_type'])*60>strtotime($date.' 20:00')) throw new Exception('The requested time is no longer valid.');
   $stmt=$conn->prepare("SELECT appointment_id FROM appointments WHERE appointment_date=? AND appointment_time=? AND status <> 'Cancelled' AND appointment_id<>? LIMIT 1");$stmt->bind_param('ssi',$date,$time,$aid);$stmt->execute();$taken=$stmt->get_result()->fetch_assoc();$stmt->close();if ($taken) throw new Exception('The requested slot is already booked. Reject the request or ask the customer to choose another.');
   $stmt=$conn->prepare('UPDATE appointments SET appointment_date=?, appointment_time=? WHERE appointment_id=?');$stmt->bind_param('ssi',$date,$time,$aid);if (!$stmt->execute()) throw new Exception('Could not reschedule.');$stmt->close();
  } else throw new Exception('Invalid request type.');
 }
 $status=$decision==='approve' ? 'Approved' : 'Rejected';
 $stmt=$conn->prepare('UPDATE appointment_change_requests SET status=?,resolved_at=NOW(),resolved_by_admin_id=? WHERE request_id=?');$stmt->bind_param('sii',$status,$admin,$id);if (!$stmt->execute()) throw new Exception('Could not record decision.');$stmt->close();
 $details='Request #'.$id.' '.$status.' for appointment #'.$aid;
 $stmt=$conn->prepare("INSERT INTO admin_action_log (admin_id,action,target_type,target_id,details) VALUES (?,'appointment_request','appointment',?,?)");$stmt->bind_param('iis',$admin,$aid,$details);if (!$stmt->execute()) throw new Exception('Could not record audit log.');$stmt->close();
 $conn->commit(); if ($lockName) { $stmt=$conn->prepare('SELECT RELEASE_LOCK(?)');$stmt->bind_param('s',$lockName);$stmt->execute();$stmt->close(); }
 header('Location: admin_requests.php?message='.urlencode('Request '.$status.'.'));exit;
} catch (Throwable $e) { $conn->rollback(); if ($lockName) { $stmt=$conn->prepare('SELECT RELEASE_LOCK(?)');$stmt->bind_param('s',$lockName);$stmt->execute();$stmt->close(); } header('Location: admin_requests.php?error='.urlencode($e->getMessage()));exit; }
