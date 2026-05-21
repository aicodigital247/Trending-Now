<?php
/**
 * Online Placement Application Form Submission Collector
 * Inserts safe client/admin directories, processes file uploads,
 * matches valid MIME restrictions, and commits entries securely.
 */
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName = isset($_POST['full_name']) ? sanitizeInput($_POST['full_name']) : '';
    $email = isset($_POST['email']) ? sanitizeInput($_POST['email']) : '';
    $phone = isset($_POST['phone']) ? sanitizeInput($_POST['phone']) : '';
    $password = isset($_POST['password']) ? $_POST['password'] : '';
    $passportNo = isset($_POST['passport_no']) ? sanitizeInput($_POST['passport_no']) : '';
    $country = isset($_POST['country']) ? sanitizeInput($_POST['country']) : '';
    $visaCategory = isset($_POST['visa_category']) ? sanitizeInput($_POST['visa_category']) : 'Work Visa';
    $jobId = isset($_POST['job_id']) ? (int)$_POST['job_id'] : null;

    // Use current session ID if logged in, otherwise insert account details
    $userId = 0;
    if (isset($_SESSION['user_id'])) {
        $userId = $_SESSION['user_id'];
    } else {
        if (empty($fullName) || empty($email) || empty($password)) {
            setAlert('Establish account credentials to lodge application file.', 'danger');
            header('Location: apply.html');
            exit;
        }

        // Deduplicate email coordinate
        $check = "SELECT `id` FROM `users` WHERE `email` = ? LIMIT 1";
        if ($stmt = $conn->prepare($check)) {
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $stmt->store_result();
            if ($stmt->num_rows > 0) {
                setAlert('Email already registered. Logs are located inside account.', 'danger');
                $stmt->close();
                header('Location: login.html');
                exit;
            }
            $stmt->close();
        }

        // Insert new client
        $hashed = password_hash($password, PASSWORD_BCRYPT);
        $insertUser = "INSERT INTO `users` (`full_name`, `email`, `password`, `phone`, `role`) VALUES (?, ?, ?, ?, 'client')";
        if ($stmt = $conn->prepare($insertUser)) {
            $stmt->bind_param("ssss", $fullName, $email, $hashed, $phone);
            if ($stmt->execute()) {
                $userId = $stmt->insert_id;
                $_SESSION['user_id'] = $userId;
                $_SESSION['user_name'] = $fullName;
                $_SESSION['user_email'] = $email;
                $_SESSION['user_role'] = 'client';
            } else {
                setAlert('Account registration error during lodgement sequence.', 'danger');
                header('Location: apply.html');
                exit;
            }
            $stmt->close();
        }
    }

    // Secure Document File Processing
    $passportPath = '';
    $cvPath = '';

    // Create directories if missing
    $uploadDirBase = __DIR__ . '/uploads/';
    $passportDir = $uploadDirBase . 'passports/';
    $resumeDir = $uploadDirBase . 'resumes/';

    if (!is_dir($uploadDirBase)) @mkdir($uploadDirBase, 0755);
    if (!is_dir($passportDir)) @mkdir($passportDir, 0755);
    if (!is_dir($resumeDir)) @mkdir($resumeDir, 0755);

    // 1. Passport Scan Vetting
    if (isset($_FILES['passport_scan']) && $_FILES['passport_scan']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['passport_scan'];
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png'];

        if (in_array($ext, $allowed) && $file['size'] < 5000000) { // Limit: 5MB
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime = finfo_file($finfo, $file['tmp_name']);
            finfo_close($finfo);

            $allowedMimes = ['image/jpeg', 'image/png', 'image/jpg'];
            if (in_array($mime, $allowedMimes)) {
                $uniqueName = 'PP_' . uniqid() . '_' . $userId . '.' . $ext;
                if (move_uploaded_file($file['tmp_name'], $passportDir . $uniqueName)) {
                    $passportPath = 'uploads/passports/' . $uniqueName;
                }
            }
        }
    }

    // 2. CV Scan Vetting
    if (isset($_FILES['cv_scan']) && $_FILES['cv_scan']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['cv_scan'];
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $allowed = ['pdf', 'doc', 'docx'];

        if (in_array($ext, $allowed) && $file['size'] < 8000000) { // Limit: 8MB
            $uniqueName = 'CV_' . uniqid() . '_' . $userId . '.' . $ext;
            if (move_uploaded_file($file['tmp_name'], $resumeDir . $uniqueName)) {
                $cvPath = 'uploads/resumes/' . $uniqueName;
            }
        }
    }

    // Insert Application File
    $trackNo = generateTrackingNumber();
    $insertApp = "INSERT INTO `applications` (`user_id`, `tracking_number`, `job_id`, `country`, `visa_category`, `status`, `passport_no`, `cv_path`, `passport_path`, `current_step`, `step_name`, `step_description`) VALUES (?, ?, ?, ?, ?, 'Pending', ?, ?, ?, 1, 'Application Submitted', 'Profile logged. Initial vetting queued from operations.')";

    if ($stmt = $conn->prepare($insertApp)) {
        // Handle parameters binding safely: $jobId can be null
        $jVar = ($jobId === 0) ? null : $jobId;
        $stmt->bind_param("isisssss", $userId, $trackNo, $jVar, $country, $visaCategory, $passportNo, $cvPath, $passportPath);
        
        if ($stmt->execute()) {
            $lastAppId = $stmt->insert_id;

            // Log corresponding documents status records
            if (!empty($passportPath)) {
                $docQ = "INSERT INTO `documents` (`application_id`, `document_type`, `file_path`, `status`) VALUES (?, 'Passport', ?, 'Pending')";
                if ($dStmt = $conn->prepare($docQ)) {
                    $dStmt->bind_param("is", $lastAppId, $passportPath);
                    $dStmt->execute();
                    $dStmt->close();
                }
            }
            if (!empty($cvPath)) {
                $docQ = "INSERT INTO `documents` (`application_id`, `document_type`, `file_path`, `status`) VALUES (?, 'Resume', ?, 'Pending')";
                if ($dStmt = $conn->prepare($docQ)) {
                    $dStmt->bind_param("is", $lastAppId, $cvPath);
                    $dStmt->execute();
                    $dStmt->close();
                }
            }

            setAlert("Application lodged! Keep your tracking barcode safe: {$trackNo}", 'success');
            header('Location: dashboard/index.html');
            exit;
        } else {
            setAlert('Submission error during DB entry commits.', 'danger');
        }
        $stmt->close();
    }

    header('Location: apply.html');
    exit;
} else {
    header('Location: apply.html');
    exit;
}
?>
