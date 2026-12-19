<?php
// migrate_loyalty_points.php
// Idempotent one-time backfill for appointments that were already Completed
// before service-based loyalty points were introduced.
//
// CLI:  php migrate_loyalty_points.php
// Web:  log in as admin, open this page, and submit the one-time migration form.

require 'includes/db_connect.php';
require_once 'includes/service_catalog.php';

function ss15CountPendingCompletedAwards($conn) {
    $stmt = $conn->prepare("SELECT service_type, service_price_min, loyalty_points_eligible
                            FROM appointments
                            WHERE status = 'Completed' AND loyalty_points_credited = 0 AND loyalty_points_awarded = 0 AND is_promotion = 0 AND reward_points NOT IN (50, 100)");
    if (!$stmt) {
        throw new Exception('Prepare failed while counting completed appointments: ' . $conn->error);
    }
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    $count = 0;
    foreach ($rows as $row) {
        $serviceKey = ss15NormalizeServiceKey($row['service_type'] ?? '');
        $points = (int)($row['loyalty_points_eligible'] ?? 0);
        if ($points <= 0 && $serviceKey !== '') {
            $points = ss15PointsForService($serviceKey);
        }
        if ($points > 0) $count++;
    }
    return $count;
}

function ss15RunCompletedPointsMigration($conn, $adminId = 0) {
    $conn->begin_transaction();

    try {
        $stmt = $conn->prepare("SELECT a.* FROM appointments a
                                WHERE a.status = 'Completed' AND a.loyalty_points_credited = 0 AND a.loyalty_points_awarded = 0 AND a.is_promotion = 0 AND a.reward_points NOT IN (50, 100)
                                ORDER BY a.appointment_id FOR UPDATE");
        if (!$stmt) {
            throw new Exception('Prepare failed while selecting completed appointments: ' . $conn->error);
        }
        $stmt->execute();
        $appointments = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        $awardedAppointments = 0;
        $awardedPoints = 0;
        $skipped = 0;

        foreach ($appointments as $appointment) {
            $result = ss15AwardLoyaltyPointsForAppointment($conn, $appointment, $adminId);
            $points = (int)($result['awarded'] ?? 0);
            if ($points > 0) {
                $awardedAppointments++;
                $awardedPoints += $points;
            } else {
                $skipped++;
            }
        }

        $conn->commit();
        return [
            'appointments' => $awardedAppointments,
            'points' => $awardedPoints,
            'skipped' => $skipped,
        ];
    } catch (Exception $e) {
        $conn->rollback();
        throw $e;
    }
}

$isCli = PHP_SAPI === 'cli';

if ($isCli) {
    try {
        $result = ss15RunCompletedPointsMigration($conn);
        echo "Loyalty migration complete: {$result['appointments']} appointment(s) credited, "
            . "{$result['points']} point(s) awarded, {$result['skipped']} skipped.\n";
        $conn->close();
        exit(0);
    } catch (Exception $e) {
        fwrite(STDERR, 'Loyalty migration failed: ' . $e->getMessage() . "\n");
        $conn->close();
        exit(1);
    }
}

require 'includes/auth.php';
requireAdminLogin();

$message = '';
$messageIsError = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrf($_POST['csrf_token'] ?? '')) {
        $message = 'Invalid security token. Please reload and try again.';
        $messageIsError = true;
    } else {
        try {
            $result = ss15RunCompletedPointsMigration($conn, (int)($_SESSION['admin_id'] ?? 0));
            $message = "Migration complete: {$result['appointments']} appointment(s) credited, "
                . "{$result['points']} point(s) awarded, {$result['skipped']} skipped.";
        } catch (Exception $e) {
            $message = 'Migration failed: ' . $e->getMessage();
            $messageIsError = true;
        }
    }
}

try {
    $pending = ss15CountPendingCompletedAwards($conn);
} catch (Exception $e) {
    $pending = 0;
    $message = 'Could not count pending awards: ' . $e->getMessage();
    $messageIsError = true;
}

$conn->close();
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Loyalty Points Migration | SS15 Hair Salon</title>
  <style>
    body { margin: 0; padding: 48px 20px; background: #111; color: #eee; font-family: Arial, sans-serif; }
    .card { max-width: 620px; margin: auto; padding: 32px; background: #1b1b1b; border: 1px solid #c9a96e; }
    h1 { margin: 0 0 12px; color: #c9a96e; font-size: 1.6rem; }
    p { line-height: 1.6; color: #bbb; }
    .notice { padding: 12px; margin: 18px 0; border-radius: 4px; font-size: .9rem; }
    .success { background: rgba(80,200,120,.12); border: 1px solid #9ce0a7; color: #9ce0a7; }
    .error { background: rgba(220,60,60,.12); border: 1px solid #ff9d9d; color: #ff9d9d; }
    button, a { display: inline-block; margin-top: 12px; padding: 10px 18px; background: #c9a96e; border: 0; color: #111; font-weight: bold; text-decoration: none; cursor: pointer; }
  </style>
</head>
<body>
  <div class="card">
    <h1>Loyalty Points Migration</h1>
    <p>This one-time tool awards points for appointments that were already marked <strong>Completed</strong> before service-based points were added. It is idempotent: each appointment can receive its initial earn award only once.</p>
    <p><strong>Pending completed appointments:</strong> <?php echo (int)$pending; ?></p>
    <?php if ($message !== ''): ?>
      <div class="notice <?php echo $messageIsError ? 'error' : 'success'; ?>"><?php echo htmlspecialchars($message); ?></div>
    <?php endif; ?>
    <?php if ($pending > 0): ?>
      <form method="POST">
        <?php echo csrfField(); ?>
        <button type="submit">Award Missing Points</button>
      </form>
    <?php endif; ?>
    <a href="admin_dashboard.php">Back to Admin Dashboard</a>
  </div>
</body>
</html>
