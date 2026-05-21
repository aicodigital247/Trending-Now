<?php
/**
 * Corporate Login Operations Controller
 * Handles Session Registration and Role-Based Redirection
 */
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = isset($_POST['email']) ? sanitizeInput($_POST['email']) : '';
    $password = isset($_POST['password']) ? $_POST['password'] : '';

    if (empty($email) || empty($password)) {
        setAlert('Please populate both email and password input targets.', 'danger');
        header('Location: login.html');
        exit;
    }

    // Secure Prepared Statement Querying
    $query = "SELECT `id`, `full_name`, `email`, `password`, `phone`, `role`, `status` FROM `users` WHERE `email` = ? LIMIT 1";
    
    if ($stmt = $conn->prepare($query)) {
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();

            // Verify bcrypt hashes safely
            if (password_verify($password, $user['password'])) {
                if ($user['status'] === 'suspended') {
                    setAlert('Your security profile has been temporarily suspended. Contact support@globetrek.ph.', 'danger');
                    header('Location: login.html');
                    exit;
                }

                // Register standard session parameters
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['full_name'];
                $_SESSION['user_email'] = $user['email'];
                $_SESSION['user_role'] = $user['role'];

                setAlert("Greetings, {$user['full_name']}! Access authorized.", 'success');
                header('Location: dashboard/index.html');
                exit;
            }
        }
        
        $stmt->close();
    }
    
    setAlert('Authentication failed. Verify email credentials or passwords.', 'danger');
    header('Location: login.html');
    exit;
} else {
    // If accessed directly
    header('Location: login.html');
    exit;
}
?>
