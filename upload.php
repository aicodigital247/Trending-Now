<?php
/**
 * Auxiliary Document Uploader
 * Supports attaching NBI clearances, medical exams, and dynamic educational transcripts
 */
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';

if (!isset($_SESSION['user_id'])) {
    http_response_code(403);
    die(json_encode(['status' => 'error', 'message' => 'Unauthorized access']));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $userId = $_SESSION['user_id'];
    $docType = isset($_POST['document_type']) ? sanitizeInput($_POST['document_type']) : 'Other';

    // Fetch corresponding active application id
    $appQ = "SELECT `id` FROM `applications` WHERE `user_id` = ? LIMIT 1";
    $appId = 0;
    if ($stmt = $conn->prepare($appQ)) {
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $res = $stmt->get_result();
        if ($res->num_rows === 1) {
            $assoc = $res->fetch_assoc();
            $appId = $assoc['id'];
        }
        $stmt->close();
    }

    if ($appId === 0) {
        setAlert('Lodge basic setup files prior to attaching helper documents.', 'danger');
        header('Location: dashboard/index.html');
        exit;
    }

    // Process file uploading
    if (isset($_FILES['auth_doc_file']) && $_FILES['auth_doc_file']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['auth_doc_file'];
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'pdf', 'doc', 'docx'];

        if (in_array($ext, $allowed) && $file['size'] < 10000000) { // Limit: 10MB
            $dir = __DIR__ . '/uploads/auxiliary/';
            if (!is_dir($dir)) @mkdir($dir, 0755);

            $uniqueName = 'AUX_' . uniqid() . '_' . $userId . '.' . $ext;
            if (move_uploaded_file($file['tmp_name'], $dir . $uniqueName)) {
                $dbPath = 'uploads/auxiliary/' . $uniqueName;

                $insDoc = "INSERT INTO `documents` (`application_id`, `document_type`, `file_path`, `status`) VALUES (?, ?, ?, 'Pending')";
                if ($stmt = $conn->prepare($insDoc)) {
                    $stmt->bind_param("iss", $appId, $docType, $dbPath);
                    if ($stmt->execute()) {
                        setAlert("{$docType} document attached successfully! Reviewer vetting queued.", 'success');
                    } else {
                        setAlert('Failed updating database parameters.', 'danger');
                    }
                    $stmt->close();
                }
            } else {
                setAlert('Server directory permissions failure.', 'danger');
            }
        } else {
            setAlert('Size or extension constraints breach.', 'danger');
        }
    } else {
        setAlert('Please pick a file prior to applying upload.', 'danger');
    }

    header('Location: dashboard/index.html');
    exit;
}
?>
