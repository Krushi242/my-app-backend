<?php
require 'db.php';

if (isset($_GET['token'])) {
    $token = $_GET['token'];

    try {
        $stmt = $pdo->prepare("SELECT id, email, is_verified FROM newsletter_subscribers WHERE verification_token = ?");
        $stmt->execute([$token]);
        $user = $stmt->fetch();

        if ($user) {
            if ($user['is_verified']) {
                echo "<h3>This user is already verified.</h3>";
            } else {
                // Update user status
                $updateStmt = $pdo->prepare("UPDATE newsletter_subscribers SET is_verified = TRUE, status = 'active', verified_at = CURRENT_TIMESTAMP WHERE id = ?");
                $updateStmt->execute([$user['id']]);

                // Send confirmation email to the subscriber
                $subscriber_email = $user['email'];
                $subject = "Subscription Activated!";
                
                $message = "Hello,\n\n";
                $message .= "You got subscribe in this site. Your newsletter subscription has been successfully activated!\n\n";
                $message .= "Thank you!";
                
                $headers = "From: noreply@yourdomain.com\r\n";
                $headers .= "Reply-To: noreply@yourdomain.com\r\n";
                $headers .= "X-Mailer: PHP/" . phpversion();

                require_once 'mailer.php';
                send_email($subscriber_email, $subject, $message);

                echo "<h3>Success! The subscriber ({$user['email']}) has been verified and a welcome email has been sent to them.</h3>";
            }
        } else {
            echo "<h3>Invalid verification token.</h3>";
        }
    } catch (PDOException $e) {
        echo "<h3>Database error: " . htmlspecialchars($e->getMessage()) . "</h3>";
    }
} else {
    echo "<h3>No token provided.</h3>";
}
?>
