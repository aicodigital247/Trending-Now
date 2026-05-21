<?php
/**
 * User Registry Controller
 * Registers custom Client Access Credentials in the SQL Pool
 */
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName = isset($_POST['full_name']) ? sanitizeInput($_POST['full_name']) : '';
    $email = isset($_POST['email']) ? sanitizeInput($_POST['email']) : '';
    $phone = isset($_POST['phone']) ? sanitizeInput($_POST['phone']) : '';
    $password = isset($_POST['password']) ? $_POST['password'] : '';

    if (empty($fullName) || empty($email) || empty($phone) || empty($password)) {
        setAlert('Please populate all required registry parameters.', 'danger');
        header('Location: register.html');
        exit;
    }

    // Check if the email exists already
    $checkQuery = "SELECT `id` FROM `users` WHERE `email` = ? LIMIT 1";
    if ($stmt = $conn->prepare($checkQuery)) {
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $stmt->store_result();
        
        if ($stmt->num_rows > 0) {
            setAlert('The specified email is already matching an active profile.', 'danger');
            $stmt->close();
            header('Location: login.html');
            exit;
        }
        $stmt->close();
    }

    // Hash user credentials professionally using Safe bcrypt
    $hashedPassword = password_hash($password, PASSWORD_BCRYPT);
    $insertQuery = "INSERT INTO `users` (`full_name`, `email`, `password`, `phone`, `role`) VALUES (?, ?, ?, ?, 'client')";

    if ($stmt = $conn->prepare($insertQuery)) {
        $stmt->bind_param("ssss", $fullName, $email, $hashedPassword, $phone);
        
        if ($stmt->execute()) {
            $lastId = $stmt->insert_id;
            
            // Set sessions variables safely
            $_SESSION['user_id'] = $lastId;
            $_SESSION['user_name'] = $fullName;
            $_SESSION['user_email'] = $email;
            $_SESSION['user_role'] = 'client';
            
            // Auto seed a basic application placeholder for tracking
            $trackingNo = generateTrackingNumber();
            $countryPlaceholder = 'Canada';
            $visaCategory = 'Work Visa';
            
            $appQuery = "INSERT INTO `applications` (`user_id`, `tracking_number`, `country`, `visa_category`, `status`, `passport_no`) VALUES (?, ?, ?, ?, 'Pending', 'P9999999A')";
            if ($appStmt = $conn->prepare($appQuery)) {
                $appStmt->bind_param("isss", $lastId, $trackingNo, $countryPlaceholder, $visaCategory);
                $appStmt->execute();
                $appStmt->close();
            }

            setAlert('Credential registration completed! File updated.', 'success');
            header('Location: dashboard/index.html');
            exit;
        } else {
            setAlert('Operation failed during SQL insertion execution. Contact administrators.', 'danger');
        }
        $stmt->close();
    }
    
    header('Location: register.html');
    exit;
} else {
    header('Location: register.html');
    exit;
}
?>
