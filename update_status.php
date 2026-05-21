<?php
/**
 * Update Tracking Status Controller
 * Allows officers to modify processing step titles and descriptions for clients
 */
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';

// Secure Session Guard
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    http_response_code(403);
    die('Access Forbidden.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $appId = isset($_POST['application_id']) ? (int)$_POST['application_id'] : 0;
    $status = isset($_POST['status']) ? sanitizeInput($_POST['status']) : 'Pending';
    $stepNode = isset($_POST['current_step']) ? (int)$_POST['current_step'] : 1;
    $stepName = isset($_POST['step_name']) ? sanitizeInput($_POST['step_name']) : '';
    $stepDesc = isset($_POST['step_description']) ? sanitizeInput($_POST['step_description']) : '';

    if ($appId > 0) {
        $upApp = "UPDATE `applications` SET `status` = ?, `current_step` = ?, `step_name` = ?, `step_description` = ? WHERE `id` = ?";
        
        if ($stmt = $conn->prepare($upApp)) {
            $stmt->bind_param("sissi", $status, $stepNode, $stepName, $stepDesc, $appId);
            if ($stmt->execute()) {
                setAlert('Case files updated successfully!', 'success');
                
                // Fetch corresponding userId to inject a standard user notification
                $userQ = "SELECT `user_id` FROM `applications` WHERE `id` = ? LIMIT 1";
                if ($uStmt = $conn->prepare($userQ)) {
                    $uStmt->bind_param("i", $appId);
                    $uStmt->execute();
                    $uRes = $uStmt->get_result();
                    if ($uRes->num_rows === 1) {
                        $row = $uRes->fetch_assoc();
                        $targetUserId = $row['user_id'];
                        
                        // Insert notification Row
                        $notifTitle = 'Case Progress Updated';
                        $notifMsg = "Your case has registered a shift. Active step is now Stage {$stepNode}: {$stepName}. Check tracking updates.";
                        
                        $notifQ = "INSERT INTO `notifications` (`user_id`, `title`, `message`, `is_read`) VALUES (?, ?, ?, 0)";
                        if ($nStmt = $conn->prepare($notifQ)) {
                            $nStmt->bind_param("iss", $targetUserId, $notifTitle, $notifMsg);
                            $nStmt->execute();
                            $nStmt->close();
                        }
                    }
                    $uStmt->close();
                }
            } else {
                setAlert('Database execution failed.', 'danger');
            }
            $stmt->close();
        }
    }
    
    header('Location: dashboard/index.html');
    exit;
}
?>
