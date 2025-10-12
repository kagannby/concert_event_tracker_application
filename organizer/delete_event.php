<?php
session_start();
require_once '../config/database.php';
require_once '../config/functions.php';

requireRole('organizer');

$event_id = intval($_GET['id'] ?? 0);
$conn = getConnection();
$user_id = getCurrentUserId();

// Verify event ownership
$result = $conn->query("SELECT poster_image FROM events WHERE event_id = $event_id AND organizer_id = $user_id");

if ($result->num_rows === 0) {
    closeConnection($conn);
    setFlashMessage('Event not found or access denied.', 'error');
    redirect('/organizer/dashboard.php');
}

$event = $result->fetch_assoc();

// Delete poster image if exists
if ($event['poster_image']) {
    $image_path = '../uploads/' . $event['poster_image'];
    if (file_exists($image_path)) {
        unlink($image_path);
    }
}

// Delete event
$sql = "DELETE FROM events WHERE event_id = $event_id AND organizer_id = $user_id";

if ($conn->query($sql)) {
    setFlashMessage('Event deleted successfully.', 'success');
} else {
    setFlashMessage('Failed to delete event.', 'error');
}

closeConnection($conn);
redirect('/organizer/dashboard.php');
?>
