<?php
/**
 * Public API: Get all events by a specific organizer in JSON format
 * Accessible by guests (no login required)
 * Usage: api_organizer_events.php?organizer_id=1
 */

header('Content-Type: application/json');
require_once '../config/database.php';

$organizer_id = intval($_GET['organizer_id'] ?? 0);

if ($organizer_id <= 0) {
    echo json_encode([
        'success' => false,
        'error' => 'Invalid organizer_id parameter. Please provide a valid organizer ID.'
    ], JSON_PRETTY_PRINT);
    exit;
}

$conn = getConnection();

// Verify organizer exists
$organizer_check = $conn->query("SELECT user_id, full_name, organization_name FROM users WHERE user_id = $organizer_id AND role = 'organizer'");

if ($organizer_check->num_rows === 0) {
    closeConnection($conn);
    echo json_encode([
        'success' => false,
        'error' => 'Organizer not found.'
    ], JSON_PRETTY_PRINT);
    exit;
}

$organizer = $organizer_check->fetch_assoc();

// Get all events by this organizer (only approved events)
$sql = "SELECT e.event_id, e.title, e.artist, e.description, e.event_date, e.event_time,
        e.venue_name, e.location, e.poster_image, e.created_at, e.updated_at,
        (SELECT COUNT(*) FROM event_registrations WHERE event_id = e.event_id) as registration_count
        FROM events e
        WHERE e.organizer_id = $organizer_id AND e.approval_status = 'approved'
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
    'organizer' => [
        'organizer_id' => $organizer['user_id'],
        'full_name' => $organizer['full_name'],
        'organization_name' => $organizer['organization_name']
    ],
    'event_count' => count($events),
    'events' => $events
], JSON_PRETTY_PRINT);
?>
