<?php
require_once '../config/session.php';
require_once '../config/database.php';
require_once '../vendor/autoload.php'; // PHPMailer & Vonage via Composer

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
use Vonage\Client as VonageClient;
use Vonage\Client\Credentials\Basic as VonageBasic;
use Vonage\SMS\Message\SMS as VonageSMS;

redirectIfNotAdmin();

header('Content-Type: application/json');

$database = new Database();
$db = $database->getConnection();

// Initialize flags
$emailSent = false;
$smsSent = false;

// Get JSON input
$input = json_decode(file_get_contents('php://input'), true);
if (!isset($input['child_id'])) {
    echo json_encode(['success' => false, 'message' => 'Child ID is required']);
    exit;
}

$child_id = $input['child_id'];

try {
    // Get child and parent details
    $query = "SELECT c.*, u.full_name as parent_name, u.email as parent_email, u.phone as parent_phone
              FROM children c
              JOIN users u ON c.parent_id = u.id
              WHERE c.id = :child_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':child_id', $child_id);
    $stmt->execute();
    $child = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$child) {
        echo json_encode(['success' => false, 'message' => 'Child not found']);
        exit;
    }

    // ----------------------
    // Upcoming vaccinations within next 7 days
    // ----------------------
    $queryUpcoming = "SELECT vs.*, v.name as vaccine_name
                      FROM vaccination_schedule vs
                      JOIN vaccines v ON vs.vaccine_id = v.id
                      WHERE vs.child_id = :child_id
                      AND vs.status = 'pending'
                      AND vs.scheduled_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)
                      ORDER BY vs.scheduled_date ASC";
    $stmt = $db->prepare($queryUpcoming);
    $stmt->bindParam(':child_id', $child_id);
    $stmt->execute();
    $upcomingVaccinations = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // ----------------------
    // Missed vaccinations
    // ----------------------
    $queryMissed = "SELECT vs.*, v.name AS vaccine_name
FROM vaccination_schedule vs
JOIN vaccines v ON vs.vaccine_id = v.id
WHERE vs.child_id = :child_id
  AND vs.scheduled_date < CURDATE()  -- past dates
  AND (vs.status IS NULL OR vs.status != 'done')  -- not done (or adjust according to your statuses)
ORDER BY vs.scheduled_date ASC;
";
    $stmt = $db->prepare($queryMissed);
    $stmt->bindParam(':child_id', $child_id);
    $stmt->execute();
    $missedVaccinations = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // ----------------------
    // Prepare Email and SMS messages
    // ----------------------
    // Email HTML
    $upcomingListHTML = "";
    $missedListHTML = "";

    foreach ($upcomingVaccinations as $vaccine) {
        $upcomingListHTML .= "- " . $vaccine['vaccine_name'] . " on " . $vaccine['scheduled_date'] . "<br>";
    }

    foreach ($missedVaccinations as $vaccine) {
        $missedListHTML .= "- " . $vaccine['vaccine_name'] . " (missed on " . $vaccine['scheduled_date'] . ")<br>";
    }

    $emailBody = "
        <p>Dear {$child['parent_name']},</p>
        <p>Here is the vaccination update for your child <strong>{$child['name']}</strong>:</p>";

    if (!empty($upcomingListHTML)) {
        $emailBody .= "<p><strong>Upcoming Vaccinations (next 7 days):</strong><br>{$upcomingListHTML}</p>";
    }

    if (!empty($missedListHTML)) {
        $emailBody .= "<p><strong>Missed Vaccinations:</strong><br>{$missedListHTML}</p>";
    }

    $emailBody .= "<p>Please ensure your child receives these vaccinations on time.</p>
                   <p>Thank you,<br>Vaccination Management System</p>";

    // SMS Text
    $upcomingListSMS = "";
    $missedListSMS = "";

    foreach ($upcomingVaccinations as $vaccine) {
        $upcomingListSMS .= "- " . $vaccine['vaccine_name'] . " on " . $vaccine['scheduled_date'] . "\n";
    }

    foreach ($missedVaccinations as $vaccine) {
        $missedListSMS .= "- " . $vaccine['vaccine_name'] . " (missed on " . $vaccine['scheduled_date'] . ")\n";
    }

    $smsMessage = "Dear {$child['parent_name']}, vaccination update for {$child['name']}:\n";
    if (!empty($upcomingListSMS)) {
        $smsMessage .= "Upcoming (next 7 days):\n{$upcomingListSMS}";
    }
    if (!empty($missedListSMS)) {
        $smsMessage .= "Missed:\n{$missedListSMS}";
    }

    // ----------------------
    // PHPMailer Section
    // ----------------------
    if (!empty($child['parent_email'])) {
        $mail = new PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host       = 'smtp.gmail.com';
            $mail->SMTPAuth   = true;
            $mail->Username   = 'nipunimadushani52@gmail.com'; // Your Gmail
            $mail->Password   = 'iggi datm foen qitg'; // Gmail App Password
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port       = 587;

            $mail->setFrom('nipunimadushani52@gmail.com', 'Vaccination Reminder');
            $mail->addAddress($child['parent_email'], $child['parent_name']);

            $mail->isHTML(true);
            $mail->Subject = "Vaccination Reminder for " . $child['name'];
            $mail->Body = $emailBody;

            $mail->send();
            $emailSent = true;
        } catch (Exception $e) {
            error_log("PHPMailer Error: " . $mail->ErrorInfo);
        }
    }

    // ----------------------
    // Vonage SMS Section
    // ----------------------
    $smsSent = false;
    $smsStatusMessage = "";

    if (!empty($child['parent_phone'])) {
        try {
            $apiKey = '9f60cb28';
            $apiSecret = 'uyK1ZNjWl*QMRYFR7*s';
            $basic = new VonageBasic($apiKey, $apiSecret);
            $client = new VonageClient($basic);

            $from = 'Vonage APIs'; // Must be approved in trial or your virtual number
            // $to = $child['parent_phone']; // Include country code, e.g., 9477xxxxxxx
$to='94773043064';
            $response = $client->sms()->send(new VonageSMS($to, $from, $smsMessage));
            $message = $response->current();

            if ($message->getStatus() == 0) {
                $smsSent = true;
                $smsStatusMessage = "SMS sent successfully.";
            } else {
                $smsStatusMessage = "SMS failed with status: " . $message->getStatus();
            }

            error_log($smsStatusMessage);

        } catch (Exception $e) {
            $smsStatusMessage = "Vonage SMS Error: " . $e->getMessage();
            error_log($smsStatusMessage);
        }
    }

    // ----------------------
    // Log reminder
    // ----------------------
    try {
        $log_query = "INSERT INTO reminder_logs (child_id, parent_email, parent_phone, vaccinations_count, sent_at) 
                      VALUES (:child_id, :parent_email, :parent_phone, :vaccinations_count, NOW())";
        $log_stmt = $db->prepare($log_query);
        $log_stmt->bindParam(':child_id', $child_id);
        $log_stmt->bindParam(':parent_email', $child['parent_email']);
        $log_stmt->bindParam(':parent_phone', $child['parent_phone']);
        $vaccinations_count = count($upcomingVaccinations) + count($missedVaccinations);
        $log_stmt->bindParam(':vaccinations_count', $vaccinations_count);
        $log_stmt->execute();
    } catch (PDOException $e) {
        error_log("Reminder log error: " . $e->getMessage());
    }

    // ----------------------
    // Final JSON response
    // ----------------------
    echo json_encode([
        'success' => true,
        'message' => 'Reminder processed',
        'details' => [
            'child_name' => $child['name'],
            'parent_email' => $child['parent_email'],
            'parent_phone' => $child['parent_phone'],
            'upcoming_vaccinations_count' => count($upcomingVaccinations),
            'missed_vaccinations_count' => count($missedVaccinations),
            'email_sent' => $emailSent,
            'sms_sent' => $smsSent
        ]
    ]);

} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>
