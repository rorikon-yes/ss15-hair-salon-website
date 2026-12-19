<?php
// includes/service_catalog.php
// Single source of truth for bookable services, displayed prices, durations
// and the loyalty-points rules used by the SS15 Hair Salon site.

if (!defined('SS15_RM_PER_POINT')) {
    define('SS15_RM_PER_POINT', 10);
}

/**
 * The first RM amount in each price string is the minimum price used for
 * loyalty points. For example "RM168 – RM198++" uses RM168, and
 * "RM35 / RM50" uses RM35.
 */
function ss15ServiceCatalog() {
    return [
        'haircut' => [
            'label' => 'Hair Cut',
            'category' => 'Hair Services',
            'price' => 'RM35 / RM50',
            'duration' => 30,
        ],
        'washcut' => [
            'label' => 'Wash & Cut',
            'category' => 'Hair Services',
            'price' => 'RM45 / RM60',
            'duration' => 45,
        ],
        'washblow' => [
            'label' => 'Wash & Blow',
            'category' => 'Hair Services',
            'price' => 'RM25 / RM40',
            'duration' => 30,
        ],
        'colour' => [
            'label' => 'Colour',
            'category' => 'Chemical Services',
            'price' => 'RM118 – RM188++',
            'duration' => 90,
        ],
        'bleaching' => [
            'label' => 'Bleaching',
            'category' => 'Chemical Services',
            'price' => 'RM100 – RM150++',
            'duration' => 120,
        ],
        'rebonding' => [
            'label' => 'Rebonding',
            'category' => 'Chemical Services',
            'price' => 'RM168 – RM198++',
            'duration' => 180,
        ],
        'digitalperm' => [
            'label' => 'Digital Perm',
            'category' => 'Chemical Services',
            'price' => 'RM168++',
            'duration' => 150,
        ],
        'regularperm' => [
            'label' => 'Regular Perm',
            'category' => 'Chemical Services',
            'price' => 'RM128 – RM198++',
            'duration' => 120,
        ],
        'keratin' => [
            'label' => 'Keratin Treatment',
            'category' => 'Treatment',
            'price' => 'RM168 – RM198++',
            'duration' => 90,
        ],
        'hairtreatment' => [
            'label' => 'Hair Treatment',
            'category' => 'Treatment',
            'price' => 'RM80 – RM128++',
            'duration' => 60,
        ],
        'scalptreatment' => [
            'label' => 'Scalp Treatment',
            'category' => 'Treatment',
            'price' => 'RM100++',
            'duration' => 45,
        ],
    ];
}

function ss15ServiceCategories() {
    return ['Hair Services', 'Chemical Services', 'Treatment'];
}

function ss15ServiceCategoryNotes() {
    return [
        'Hair Services' => '* Price varies by hair length / stylist',
        'Chemical Services' => '++ Price subject to hair length & condition',
        'Treatment' => '++ Price subject to hair length & condition',
    ];
}

/** Convert a key or a human label such as "Wash & Cut" into a catalog key. */
function ss15NormalizeServiceKey($service) {
    $needle = preg_replace('/[^a-z0-9]+/', '', strtolower(trim((string)$service)));
    if ($needle === '') {
        return '';
    }

    foreach (ss15ServiceCatalog() as $key => $meta) {
        $keyNeedle = preg_replace('/[^a-z0-9]+/', '', strtolower($key));
        $labelNeedle = preg_replace('/[^a-z0-9]+/', '', strtolower($meta['label']));
        if ($needle === $keyNeedle || $needle === $labelNeedle) {
            return $key;
        }
    }
    return '';
}

function ss15ServiceExists($service) {
    return ss15NormalizeServiceKey($service) !== '';
}

function ss15ServiceLabel($service) {
    $key = ss15NormalizeServiceKey($service);
    if ($key !== '') {
        return ss15ServiceCatalog()[$key]['label'];
    }
    $fallback = trim((string)$service);
    return $fallback !== '' ? ucwords(str_replace('_', ' ', $fallback)) : 'Hair Service';
}

function ss15ServiceDuration($service) {
    $key = ss15NormalizeServiceKey($service);
    return $key !== '' ? (int)ss15ServiceCatalog()[$key]['duration'] : 30;
}

function ss15ServicePriceText($service) {
    $key = ss15NormalizeServiceKey($service);
    return $key !== '' ? ss15ServiceCatalog()[$key]['price'] : '';
}

/** Extract the first (minimum) RM amount from a displayed price or range. */
function ss15ServiceMinimumPrice($service) {
    $priceText = ss15ServicePriceText($service);
    if ($priceText === '') {
        return 0.0;
    }
    if (preg_match('/RM\s*([0-9][0-9,]*(?:\.[0-9]+)?)/i', $priceText, $matches)) {
        return (float)str_replace(',', '', $matches[1]);
    }
    return 0.0;
}

/**
 * Award 1 point for every whole RM10. This is integer/floor division, not the
 * modulo remainder: RM168 gives 16 points because floor(168 / 10) = 16.
 * (The modulo expression 168 % 10 would give 8, the remainder.)
 */
function ss15PointsForAmount($amount) {
    $wholeRm = (int)floor(max(0.0, (float)$amount));
    return intdiv($wholeRm, SS15_RM_PER_POINT);
}

function ss15PointsForService($service) {
    return ss15PointsForAmount(ss15ServiceMinimumPrice($service));
}

function ss15FormatRM($amount) {
    $amount = max(0.0, (float)$amount);
    return 'RM' . (floor($amount) == $amount ? number_format($amount, 0) : number_format($amount, 2));
}

/**
 * Return the stored price/points values for an appointment. If an older
 * appointment was created before those columns were populated, derive them
 * from its service and backfill the row. Expects to run inside a transaction.
 */
function ss15AppointmentLoyaltyValues($conn, array $appointment) {
    $appointmentId = (int)($appointment['appointment_id'] ?? 0);
    $serviceKey = ss15NormalizeServiceKey($appointment['service_type'] ?? '');
    $minPrice = (float)($appointment['service_price_min'] ?? 0);
    $eligiblePoints = (int)($appointment['loyalty_points_eligible'] ?? 0);

    if ($appointmentId > 0 && ($minPrice <= 0 || $eligiblePoints <= 0) && $serviceKey !== '') {
        $minPrice = ss15ServiceMinimumPrice($serviceKey);
        $eligiblePoints = ss15PointsForService($serviceKey);

        $stmt = $conn->prepare("UPDATE appointments SET service_price_min = ?, loyalty_points_eligible = ? WHERE appointment_id = ?");
        if (!$stmt) {
            throw new Exception('Prepare failed while backfilling loyalty values: ' . $conn->error);
        }
        $stmt->bind_param('dii', $minPrice, $eligiblePoints, $appointmentId);
        if (!$stmt->execute()) {
            $error = $stmt->error;
            $stmt->close();
            throw new Exception('Failed to backfill loyalty values: ' . $error);
        }
        $stmt->close();
    }

    return [
        'appointment_id' => $appointmentId,
        'customer_id' => (int)($appointment['customer_id'] ?? 0),
        'service_key' => $serviceKey,
        'service_label' => ss15ServiceLabel($serviceKey),
        'min_price' => $minPrice,
        'eligible_points' => $eligiblePoints,
        'already_awarded' => (int)($appointment['loyalty_points_awarded'] ?? 0),
        'has_been_credited' => (int)($appointment['loyalty_points_credited'] ?? 0) > 0,
    ];
}

/**
 * Credit points for a completed appointment exactly once. The first completion
 * records an "earn" transaction; if the appointment is reopened then completed
 * again, the earlier award is restored with an "adjust" row instead of adding
 * a second earn entry. Expects a transaction/lock on the appointment.
 */
function ss15AwardLoyaltyPointsForAppointment($conn, array $appointment, $adminId = 0) {
    if (!empty($appointment['is_promotion'])) return ['awarded' => 0, 'reason' => 'Promotion appointments do not earn points.'];
    if (in_array((int)($appointment['reward_points'] ?? 0), [50, 100], true)) {
        return ['awarded' => 0, 'reason' => 'Complimentary reward appointments do not earn points.'];
    }
    $values = ss15AppointmentLoyaltyValues($conn, $appointment);
    $appointmentId = $values['appointment_id'];
    $customerId = $values['customer_id'];
    $points = $values['eligible_points'];

    if ($appointmentId <= 0 || $customerId <= 0) {
        return ['awarded' => 0, 'reason' => 'Invalid appointment or customer.'];
    }
    if ($values['already_awarded'] > 0) {
        return ['awarded' => 0, 'reason' => 'Points already awarded.', 'already_awarded' => $values['already_awarded']];
    }
    if ($points <= 0) {
        return ['awarded' => 0, 'reason' => 'No loyalty points are configured for this service.'];
    }

    $restoring = $values['has_been_credited'];
    $transactionType = $restoring ? 'adjust' : 'earn';
    $description = $restoring
        ? sprintf(
            'Restored %d points for completed appointment #%d · %s · %s minimum price',
            $points,
            $appointmentId,
            $values['service_label'],
            ss15FormatRM($values['min_price'])
        )
        : sprintf(
            'Completed appointment #%d · %s · %s minimum price → %d pts',
            $appointmentId,
            $values['service_label'],
            ss15FormatRM($values['min_price']),
            $points
        );

    $stmt = $conn->prepare("INSERT INTO loyalty_transactions (customer_id, points, type, description, reference_type, reference_id) VALUES (?, ?, ?, ?, 'appointment', ?)");
    if (!$stmt) {
        throw new Exception('Prepare failed while recording earned points: ' . $conn->error);
    }
    $stmt->bind_param('iissi', $customerId, $points, $transactionType, $description, $appointmentId);
    if (!$stmt->execute()) {
        $error = $stmt->error;
        $stmt->close();
        throw new Exception('Failed to record earned points: ' . $error);
    }
    $stmt->close();

    $stmt = $conn->prepare("UPDATE customers SET loyalty_points = loyalty_points + ? WHERE customer_id = ?");
    if (!$stmt) {
        throw new Exception('Prepare failed while updating customer points: ' . $conn->error);
    }
    $stmt->bind_param('ii', $points, $customerId);
    if (!$stmt->execute()) {
        $error = $stmt->error;
        $stmt->close();
        throw new Exception('Failed to update customer points: ' . $error);
    }
    $stmt->close();

    $stmt = $conn->prepare("UPDATE appointments SET loyalty_points_awarded = ?, loyalty_points_credited = 1 WHERE appointment_id = ?");
    if (!$stmt) {
        throw new Exception('Prepare failed while marking points awarded: ' . $conn->error);
    }
    $stmt->bind_param('ii', $points, $appointmentId);
    if (!$stmt->execute()) {
        $error = $stmt->error;
        $stmt->close();
        throw new Exception('Failed to mark points awarded: ' . $error);
    }
    $stmt->close();

    return [
        'awarded' => $points,
        'restored' => $restoring,
        'min_price' => $values['min_price'],
        'service_label' => $values['service_label'],
        'description' => $description,
    ];
}

/**
 * Reverse points if an appointment is moved away from Completed or deleted.
 * If points were already redeemed, the balance may become negative until
 * future earnings cover the shortfall, preventing points from being created
 * by repeatedly changing the appointment status.
 */
function ss15RevokeLoyaltyPointsForAppointment($conn, array $appointment, $adminId = 0) {
    $appointmentId = (int)($appointment['appointment_id'] ?? 0);
    $customerId = (int)($appointment['customer_id'] ?? 0);
    $points = (int)($appointment['loyalty_points_awarded'] ?? 0);

    if ($appointmentId <= 0 || $customerId <= 0 || $points <= 0) {
        return ['revoked' => 0];
    }

    $negativePoints = -$points;
    $description = sprintf('Appointment #%d no longer completed; reversed %d pts', $appointmentId, $points);

    $stmt = $conn->prepare("INSERT INTO loyalty_transactions (customer_id, points, type, description, reference_type, reference_id) VALUES (?, ?, 'adjust', ?, 'appointment', ?)");
    if (!$stmt) {
        throw new Exception('Prepare failed while reversing points: ' . $conn->error);
    }
    $stmt->bind_param('iisi', $customerId, $negativePoints, $description, $appointmentId);
    if (!$stmt->execute()) {
        $error = $stmt->error;
        $stmt->close();
        throw new Exception('Failed to record point reversal: ' . $error);
    }
    $stmt->close();

    $stmt = $conn->prepare("UPDATE customers SET loyalty_points = loyalty_points - ? WHERE customer_id = ?");
    if (!$stmt) {
        throw new Exception('Prepare failed while deducting reversed points: ' . $conn->error);
    }
    $stmt->bind_param('ii', $points, $customerId);
    if (!$stmt->execute()) {
        $error = $stmt->error;
        $stmt->close();
        throw new Exception('Failed to deduct reversed points: ' . $error);
    }
    $stmt->close();

    $stmt = $conn->prepare("UPDATE appointments SET loyalty_points_awarded = 0 WHERE appointment_id = ?");
    if (!$stmt) {
        throw new Exception('Prepare failed while clearing awarded points: ' . $conn->error);
    }
    $stmt->bind_param('i', $appointmentId);
    if (!$stmt->execute()) {
        $error = $stmt->error;
        $stmt->close();
        throw new Exception('Failed to clear awarded points: ' . $error);
    }
    $stmt->close();

    return ['revoked' => $points, 'description' => $description];
}

// Caller must hold the appointment row lock and transaction. Refunded rewards
// cannot be reopened, avoiding an unpaid reward after the customer spends points.
function ss15RefundRewardForCancellation($conn, array $appointment) {
    $points = (int)($appointment['reward_points'] ?? 0);
    if ($points <= 0 || !empty($appointment['reward_refunded'])) return 0;
    $id = (int)$appointment['appointment_id']; $cid = (int)$appointment['customer_id'];
    $stmt = $conn->prepare('UPDATE appointments SET reward_refunded = 1 WHERE appointment_id = ? AND reward_refunded = 0');
    $stmt->bind_param('i', $id); if (!$stmt->execute() || $stmt->affected_rows !== 1) throw new Exception('Could not mark reward refund.'); $stmt->close();
    $stmt = $conn->prepare('UPDATE customers SET loyalty_points = loyalty_points + ? WHERE customer_id = ?');
    $stmt->bind_param('ii', $points, $cid); if (!$stmt->execute() || $stmt->affected_rows !== 1) throw new Exception('Could not refund reward points.'); $stmt->close();
    $description = 'Refunded reward points for cancelled appointment #' . $id;
    $stmt = $conn->prepare("INSERT INTO loyalty_transactions (customer_id, points, type, description, reference_type, reference_id) VALUES (?, ?, 'adjust', ?, 'appointment', ?)");
    $stmt->bind_param('iisi', $cid, $points, $description, $id); if (!$stmt->execute()) throw new Exception('Could not record refund.'); $stmt->close();
    return $points;
}
