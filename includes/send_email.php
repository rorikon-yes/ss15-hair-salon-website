<?php
// includes/send_email.php
// Reusable PHPMailer email sender + email logging helpers.

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/mail_config.php';

function sendSalonEmail($toEmail, $toName, $subject, $htmlBody) {
    $autoload = __DIR__ . '/../vendor/autoload.php';
    if (!file_exists($autoload)) {
        return ['success' => false, 'error' => 'PHPMailer vendor/autoload.php not found. Run composer require phpmailer/phpmailer.'];
    }

    require_once $autoload;

    $mail = new PHPMailer(true);

    try {
        $mail->isSMTP();
        $mail->Host = SMTP_HOST;
        $mail->SMTPAuth = true;
        $mail->Username = SMTP_USERNAME;
        $mail->Password = SMTP_PASSWORD;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port = SMTP_PORT;
        $mail->CharSet = 'UTF-8';

        $mail->setFrom(SMTP_FROM_EMAIL, SMTP_FROM_NAME);
        $mail->addAddress($toEmail, $toName);

        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body = $htmlBody;
        $mail->AltBody = strip_tags(str_replace(['<br>', '<br/>', '<br />'], "\n", $htmlBody));

        $mail->send();
        return ['success' => true, 'error' => null];
    } catch (Exception $e) {
        return ['success' => false, 'error' => $mail->ErrorInfo ?: $e->getMessage()];
    }
}

function logEmailResult($conn, $customerId, $appointmentId, $emailType, $recipientEmail, $subject, $status, $errorMessage = null) {
    $stmt = $conn->prepare("INSERT INTO email_logs (customer_id, appointment_id, email_type, recipient_email, subject, status, error_message) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param('iisssss', $customerId, $appointmentId, $emailType, $recipientEmail, $subject, $status, $errorMessage);
    $stmt->execute();
    $stmt->close();
}

function emailAlreadySent($conn, $appointmentId, $emailType) {
    $stmt = $conn->prepare("SELECT email_log_id FROM email_logs WHERE appointment_id = ? AND email_type = ? AND status = 'sent' LIMIT 1");
    $stmt->bind_param('is', $appointmentId, $emailType);
    $stmt->execute();
    $found = $stmt->get_result()->num_rows > 0;
    $stmt->close();
    return $found;
}

function salonEmailLayout($title, $bodyHtml, $buttonText = null, $buttonUrl = null) {
    $button = '';
    if ($buttonText && $buttonUrl) {
        $button = '<p style="margin:28px 0;"><a href="' . htmlspecialchars($buttonUrl) . '" style="background:#c9a96e;color:#0d0d0d;text-decoration:none;padding:14px 24px;display:inline-block;letter-spacing:1px;font-weight:bold;">' . htmlspecialchars($buttonText) . '</a></p>';
    }

    return '
    <div style="font-family:Arial,sans-serif;background:#0d0d0d;color:#d4cfc7;padding:28px;line-height:1.7;">
      <div style="max-width:640px;margin:0 auto;background:#161616;border:1px solid rgba(201,169,110,.35);padding:30px;">
        <h1 style="color:#c9a96e;font-weight:normal;letter-spacing:3px;margin-top:0;">SS15 Hair Salon</h1>
        <h2 style="color:#ffffff;font-weight:normal;">' . $title . '</h2>
        ' . $bodyHtml . '
        ' . $button . '
        <hr style="border:none;border-top:1px solid rgba(201,169,110,.25);margin:28px 0;">
        <p style="font-size:14px;">
          <b>SS15 Hair Salon</b><br>
          ' . SALON_ADDRESS . '<br>
          WhatsApp: <a href="' . SALON_WHATSAPP_URL . '" style="color:#c9a96e;">' . SALON_WHATSAPP_DISPLAY . '</a><br>
          Instagram: <a href="' . SALON_INSTAGRAM_URL . '" style="color:#c9a96e;">@ss15hairsalon</a>
        </p>
      </div>
    </div>';
}

function sendVerificationEmail($conn, $customerId, $appointmentId, $name, $email, $token, $date, $time) {
    $subject = 'Confirm Your Email - SS15 Hair Salon';
    $verifyUrl = APP_BASE_URL . '/verify_email.php?token=' . urlencode($token);
    $body = salonEmailLayout(
        'Confirm Your Email',
        '<p>Dear ' . htmlspecialchars($name) . ',</p>
         <p>Thank you for making an appointment request with SS15 Hair Salon.</p>
         <p>Please confirm that this email address belongs to you before we process your booking.</p>
         <p><b>Requested Date:</b> ' . htmlspecialchars($date) . '<br><b>Requested Time:</b> ' . htmlspecialchars($time) . '</p>
         <p>This verification link will expire in 24 hours.</p>',
        'Confirm My Email',
        $verifyUrl
    );

    $result = sendSalonEmail($email, $name, $subject, $body);
    logEmailResult($conn, $customerId, $appointmentId, 'email_verification', $email, $subject, $result['success'] ? 'sent' : 'failed', $result['error']);
    return $result;
}

function sendBookingReceivedEmail($conn, $customerId, $appointmentId, $name, $email, $date, $time) {
    if (emailAlreadySent($conn, $appointmentId, 'booking_received')) return ['success' => true, 'error' => null, 'skipped' => true];

    $subject = 'Appointment Booking Received - SS15 Hair Salon';
    $body = salonEmailLayout(
        'Appointment Booking Received',
        '<p>Dear ' . htmlspecialchars($name) . ',</p>
         <p>We have received your booking request.</p>
         <p><b>Date:</b> ' . htmlspecialchars($date) . '<br><b>Time:</b> ' . htmlspecialchars($time) . '</p>
         <p>Your booking is now pending admin confirmation. We will update you once it has been confirmed.</p>',
        'Contact Us on WhatsApp',
        SALON_WHATSAPP_URL
    );

    $result = sendSalonEmail($email, $name, $subject, $body);
    logEmailResult($conn, $customerId, $appointmentId, 'booking_received', $email, $subject, $result['success'] ? 'sent' : 'failed', $result['error']);
    return $result;
}

function sendAppointmentConfirmedEmail($conn, $customerId, $appointmentId, $name, $email, $date, $time) {
    if (emailAlreadySent($conn, $appointmentId, 'appointment_confirmed')) return ['success' => true, 'error' => null, 'skipped' => true];

    $subject = 'Appointment Confirmed - SS15 Hair Salon';
    $body = salonEmailLayout(
        'Appointment Confirmed',
        '<p>Dear ' . htmlspecialchars($name) . ',</p>
         <p>Your appointment booking has been confirmed.</p>
         <p><b>Date:</b> ' . htmlspecialchars($date) . '<br><b>Time:</b> ' . htmlspecialchars($time) . '</p>
         <p>We look forward to seeing you at SS15 Hair Salon.</p>',
        'Contact Us on WhatsApp',
        SALON_WHATSAPP_URL
    );

    $result = sendSalonEmail($email, $name, $subject, $body);
    logEmailResult($conn, $customerId, $appointmentId, 'appointment_confirmed', $email, $subject, $result['success'] ? 'sent' : 'failed', $result['error']);
    return $result;
}

function sendAppointmentCancelledEmail($conn, $customerId, $appointmentId, $name, $email, $date, $time) {
    if (emailAlreadySent($conn, $appointmentId, 'appointment_cancelled')) return ['success' => true, 'error' => null, 'skipped' => true];

    $subject = 'Appointment Cancelled - SS15 Hair Salon';
    $body = salonEmailLayout(
        'Appointment Cancelled',
        '<p>Dear ' . htmlspecialchars($name) . ',</p>
         <p>We are sorry to inform you that your appointment booking has been cancelled.</p>
         <p><b>Date:</b> ' . htmlspecialchars($date) . '<br><b>Time:</b> ' . htmlspecialchars($time) . '</p>
         <p>Please contact us through WhatsApp if you would like to reschedule.</p>',
        'Contact Us on WhatsApp',
        SALON_WHATSAPP_URL
    );

    $result = sendSalonEmail($email, $name, $subject, $body);
    logEmailResult($conn, $customerId, $appointmentId, 'appointment_cancelled', $email, $subject, $result['success'] ? 'sent' : 'failed', $result['error']);
    return $result;
}
?>
