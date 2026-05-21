<?php
/**
 * Administrator Operations Controller
 * Handles Management Edits, Client Deletions, and Bank transfer validations
 */
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';

// Secure Session Guard
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    http_response_code(403);
    die('Access Forbidden.');
}

// 1. Action: Verify Payments
if (isset($_GET['action']) && $_GET['action'] === 'verify_payment') {
    $paymentId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
    $status = isset($_GET['status']) ? sanitizeInput($_GET['status']) : 'Verified'; // 'Verified' or 'Rejected'

    if ($paymentId > 0) {
        $upQ = "UPDATE `payments` SET `status` = ? WHERE `id` = ?";
        if ($stmt = $conn->prepare($upQ)) {
            $stmt->bind_param("si", $status, $paymentId);
            if ($stmt->execute()) {
                setAlert("Payment receipt audited: {$status}", 'success');
                
                // If verified, automatically update applicant to documentation stage
                if ($status === 'Verified') {
                    // Find matching application id
                    $fQ = "SELECT `application_id` FROM `payments` WHERE `id` = ? LIMIT 1";
                    if ($fStmt = $conn->prepare($fQ)) {
                        $fStmt->bind_param("i", $paymentId);
                        $fStmt->execute();
                        $fRes = $fStmt->get_result();
                        if ($fRes->num_rows === 1) {
                            $fRow = $fRes->fetch_assoc();
                            $appId = $fRow['application_id'];
                            
                            // Advance applications to Stg 2 Document processing
                            $advQ = "UPDATE `applications` SET `status` = 'Documentation', `current_step` = 2, `step_name` = 'Document Processing', `step_description` = 'Your payment was cleared. DFA and POEA background checks are being filed.' WHERE `id` = ?";
                            if ($advStmt = $conn->prepare($advQ)) {
                                $advStmt->bind_param("i", $appId);
                                $advStmt->execute();
                                $advStmt->close();
                            }
                        }
                        $fStmt->close();
                    }
                }
            } else {
                setAlert('Failed updating payment record.', 'danger');
            }
            $stmt->close();
        }
    }
    header('Location: dashboard/index.html');
    exit;
}

// 2. Action: Delete applications
if (isset($_GET['action']) && $_GET['action'] === 'delete_app') {
    $appId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
    if ($appId > 0) {
        $del = "DELETE FROM `applications` WHERE `id` = ?";
        if ($stmt = $conn->prepare($del)) {
            $stmt->bind_param("i", $appId);
            if ($stmt->execute()) {
                setAlert('Applicant record removed.', 'warning');
            }
            $stmt->close();
        }
    }
    header('Location: dashboard/index.html');
    exit;
}
?>
