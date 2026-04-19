<?php
require 'db.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $data = json_decode(file_get_contents("php://input"));
    $email = $data->email ?? '';

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        http_response_code(400);
        echo json_encode(["message" => "Invalid email format"]);
        exit;
    }

    try {
        $stmt = $pdo->prepare("SELECT id, status FROM newsletter_subscribers WHERE email = ?");
        $stmt->execute([$email]);
        $existing = $stmt->fetch();

        if ($existing) {
            http_response_code(400);
            echo json_encode(["message" => "Email already submitted. Status: " . $existing['status']]);
            exit;
        }

        $token = bin2hex(random_bytes(32));

        $stmt = $pdo->prepare("INSERT INTO newsletter_subscribers (email, verification_token, status) VALUES (?, ?, 'pending')");
        $stmt->execute([$email, $token]);

        $admin_email = "patelkrushi242@gmail.com";
        $subject = "New Newsletter Subscription Request";
        
        // Please update "http://localhost:8000" to match your PHP server's URL if different
        $verify_link = "http://localhost:8000/verify.php?token=" . $token; 
        
        $message = "Hello Admin,\n\n";
        $message .= "A new user ($email) wants to subscribe to your newsletter.\n\n";
        $message .= "Click the link below to verify and activate their subscription:\n";
        $message .= "$verify_link\n\n";
        $message .= "Thank you!";
        
        $headers = "From: noreply@yourdomain.com\r\n";
        $headers .= "Reply-To: noreply@yourdomain.com\r\n";
        $headers .= "X-Mailer: PHP/" . phpversion();

        require_once 'mailer.php';
        send_email($admin_email, $subject, $message);

        echo json_encode(["message" => "Subscription requested successfully. Waiting for admin approval!"]);

    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(["error" => "Database error: " . $e->getMessage()]);
    }
} else {
    http_response_code(405);
    echo json_encode(["error" => "Method not allowed"]);
}
?>
