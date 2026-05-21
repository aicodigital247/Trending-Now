<?php
/**
 * Bank Transfer/Receipt Submission Controller
 * Uploads financial screenshots and lists entries under auditing queues
 */
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.html');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $userId = $_SESSION['user_id'];
    $amount = isset($_POST['amount']) ? (float)$_POST['amount'] : 0.00;
    $date = isset($_POST['payment_date']) ? sanitizeInput($_POST['payment_date']) : date('Y-m-d');

    if ($amount <= 0) {
        setAlert('Enter valid decimal payment structures.', 'danger');
        header('Location: dashboard/index.html');
        exit;
    }

    // Identify active application
    $appQ = "SELECT `id`, `tracking_number` FROM `applications` WHERE `user_id` = ? LIMIT 1";
    $appId = 0;
    $trackNo = '';
    
    if ($stmt = $conn->prepare($appQ)) {
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $res = $stmt->get_result();
        if ($res->num_rows === 1) {
            $assoc = $res->fetch_assoc();
            $appId = $assoc['id'];
            $trackNo = $assoc['tracking_number'];
        }
        $stmt->close();
    }

    if ($appId === 0) {
        setAlert('Placements files must be defined prior to transmitting payments.', 'danger');
        header('Location: dashboard/index.html');
        exit;
    }

    $proofPath = '';
    // Upload payment proof jpeg
    if (isset($_FILES['payment_proof']) && $_FILES['payment_proof']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['payment_proof'];
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'pdf'];

        if (in_array($ext, $allowed) && $file['size'] < 5000000) {
            $dir = __DIR__ . '/uploads/payments/';
            if (!is_dir($dir)) @mkdir($dir, 0755);

            $uniqueName = 'PAY_' . uniqid() . '_' . $userId . '.' . $ext;
            if (move_uploaded_file($file['tmp_name'], $dir . $uniqueName)) {
                $proofPath = 'uploads/payments/' . $uniqueName;
            }
        }
    }

    if (empty($proofPath)) {
        setAlert('Please upload a valid JPEG/PDF proof receipt.', 'danger');
        header('Location: dashboard/index.html');
        exit;
    }

    // Insert payment record
    $insPay = "INSERT INTO `payments` (`application_id`, `tracking_number`, `amount`, `payment_date`, `payment_proof_path`, `status`) VALUES (?, ?, ?, ?, ?, 'Unverified')";
    if ($stmt = $conn->prepare($insPay)) {
        $stmt->bind_param("isdss", $appId, $trackNo, $amount, $date, $proofPath);
        if ($stmt->execute()) {
            setAlert('Bank transfer screenshot submitted successfully! Vetting auditor notified.', 'success');
        } else {
            setAlert('Database execution mismatch.', 'danger');
        }
        $stmt->close();
    }

    header('Location: dashboard/index.html');
    exit;
}
?>
