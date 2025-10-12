<?php
/**
 * Public API: Get all approved events in JSON format
 * Accessible by guests (no login required)
 */

header('Content-Type: application/json');
require_once '../config/database.php';

$conn = getConnection();

// Get all approved events
$sql = "SELECT e.event_id, e.title, e.artist, e.description, e.event_date, e.event_time,
        e.venue_name, e.location, e.poster_image, e.created_at, e.updated_at,
        u.full_name AS organizer_name, u.organization_name, u.user_id AS organizer_id,
        (SELECT COUNT(*) FROM event_registrations WHERE event_id = e.event_id) as registration_count
        FROM events e
        JOIN users u ON e.organizer_id = u.user_id
        WHERE e.approval_status = 'approved'
        ORDER BY e.event_date ASC, e.event_time ASC";

$result = $conn->query($sql);
$events = [];

if ($result) {
    while ($row = $result->fetch_assoc()) {
        // Format the poster image URL
        if ($row['poster_image']) {
            $row['poster_image_url'] = 'http://' . $_SERVER['HTTP_HOST'] . '/uploads/' . $row['poster_image'];
        } else {
            $row['poster_image_url'] = null;
        }

        $events[] = $row;
    }
}

closeConnection($conn);

// Return JSON response
echo json_encode([
    'success' => true,
    'count' => count($events),
    'events' => $events
], JSON_PRETTY_PRINT);
?>
