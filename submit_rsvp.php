<?php
header('Content-Type: application/json');

require_once 'database.php';

try {
    $db = Database::getInstance();
    
    // Get and sanitize input (no guests field anymore)
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $attendance = $_POST['attendance'] ?? 'yes';
    $message = trim($_POST['message'] ?? '');
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    
    // Validate
    if (empty($name) || empty($email)) {
        echo json_encode(['success' => false, 'message' => 'Please fill in all required fields']);
        exit;
    }
    
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo json_encode(['success' => false, 'message' => 'Please enter a valid email address']);
        exit;
    }
    
    // Check for duplicate (same email within 24 hours)
    $conn = $db->getConnection();
    $checkStmt = $conn->prepare("SELECT id FROM rsvp_responses WHERE email = ? AND created_at > DATE_SUB(NOW(), INTERVAL 1 DAY)");
    $checkStmt->execute([$email]);
    if ($checkStmt->fetch()) {
        echo json_encode(['success' => false, 'message' => 'You have already submitted an RSVP recently']);
        exit;
    }
    
    // Insert RSVP (guests default to 1, can be updated in admin if needed)
    $stmt = $conn->prepare("INSERT INTO rsvp_responses (name, email, guests, attendance, message, ip_address) VALUES (?, ?, 1, ?, ?, ?)");
    $result = $stmt->execute([$name, $email, $attendance, $message, $ip]);
    
    // Save guest wish if message provided
    if (!empty($message)) {
        $wishStmt = $conn->prepare("INSERT INTO guest_wishes (name, message) VALUES (?, ?)");
        $wishStmt->execute([$name, $message]);
    }
    
    if ($result) {
        echo json_encode([
            'success' => true, 
            'message' => 'Thank you for your RSVP! We look forward to celebrating with you.'
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'An error occurred. Please try again.']);
    }
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'A system error occurred. Please try again later.']);
}
?>