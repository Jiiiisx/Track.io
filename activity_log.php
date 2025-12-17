<?php
// Helper function to log activities into activity_logs table
function logActivity($pdo, $type, $description, $user_email = null) {
    try {
        $stmt = $pdo->prepare("INSERT INTO activity_logs (activity_type, description, user_email) VALUES (?, ?, ?)");
        $stmt->execute([$type, $description, $user_email]);
    } catch (PDOException $e) {
        // Log error or handle silently
        error_log("Failed to log activity: " . $e->getMessage());
    }
}
?>
