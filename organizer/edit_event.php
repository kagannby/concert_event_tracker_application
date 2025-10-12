<?php
session_start();
require_once '../config/database.php';
require_once '../config/functions.php';

requireRole('organizer');

$event_id = intval($_GET['id'] ?? 0);
$conn = getConnection();
$user_id = getCurrentUserId();

// Get event and verify ownership
$result = $conn->query("SELECT * FROM events WHERE event_id = $event_id AND organizer_id = $user_id");
if ($result->num_rows === 0) {
    closeConnection($conn);
    setFlashMessage('Event not found or access denied.', 'error');
    redirect('/organizer/dashboard.php');
}

$event = $result->fetch_assoc();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get and sanitize form data
    $title = sanitize($_POST['title'] ?? '');
    $artist = sanitize($_POST['artist'] ?? '');
    $description = sanitize($_POST['description'] ?? '');
    $event_date = sanitize($_POST['event_date'] ?? '');
    $event_time = sanitize($_POST['event_time'] ?? '');
    $venue_name = sanitize($_POST['venue_name'] ?? '');
    $location = sanitize($_POST['location'] ?? '');

    // Validation
    if (empty($title)) $errors['title'] = 'Event title is required.';
    if (empty($artist)) $errors['artist'] = 'Artist name is required.';
    if (empty($event_date)) {
        $errors['event_date'] = 'Event date is required.';
    } elseif (strtotime($event_date) < strtotime('today')) {
        $errors['event_date'] = 'Event date must be in the future.';
    }
    if (empty($event_time)) $errors['event_time'] = 'Event time is required.';
    if (empty($venue_name)) $errors['venue_name'] = 'Venue name is required.';
    if (empty($location)) $errors['location'] = 'Location is required.';

    // Handle image upload
    $poster_image = $event['poster_image'];
    if (isset($_FILES['poster_image']) && $_FILES['poster_image']['error'] !== UPLOAD_ERR_NO_FILE) {
        $upload_result = uploadImage($_FILES['poster_image']);
        if ($upload_result['success']) {
            // Delete old image
            if ($poster_image && file_exists('../uploads/' . $poster_image)) {
                unlink('../uploads/' . $poster_image);
            }
            $poster_image = $upload_result['filename'];
        } else {
            $errors['poster_image'] = $upload_result['error'];
        }
    }

    if (empty($errors)) {
        // Escape data
        $title_escaped = escapeString($conn, $title);
        $artist_escaped = escapeString($conn, $artist);
        $description_escaped = escapeString($conn, $description);
        $event_date_escaped = escapeString($conn, $event_date);
        $event_time_escaped = escapeString($conn, $event_time);
        $venue_name_escaped = escapeString($conn, $venue_name);
        $location_escaped = escapeString($conn, $location);
        $poster_image_escaped = $poster_image ? "'" . escapeString($conn, $poster_image) . "'" : "NULL";

        $sql = "UPDATE events SET
                title = '$title_escaped',
                artist = '$artist_escaped',
                description = '$description_escaped',
                event_date = '$event_date_escaped',
                event_time = '$event_time_escaped',
                venue_name = '$venue_name_escaped',
                location = '$location_escaped',
                poster_image = $poster_image_escaped,
                approval_status = 'pending'
                WHERE event_id = $event_id AND organizer_id = $user_id";

        if ($conn->query($sql)) {
            closeConnection($conn);
            setFlashMessage('Event updated successfully! Awaiting admin approval.', 'success');
            redirect('/organizer/dashboard.php');
        } else {
            $errors['general'] = 'Failed to update event.';
        }
    }

    // Update event array with submitted data for sticky form
    $event['title'] = $title;
    $event['artist'] = $artist;
    $event['description'] = $description;
    $event['event_date'] = $event_date;
    $event['event_time'] = $event_time;
    $event['venue_name'] = $venue_name;
    $event['location'] = $location;
}

closeConnection($conn);

$page_title = 'Edit Event - Organizer';
include '../includes/header.php';
?>

<div class="row mb-4">
    <div class="col">
        <h1 class="display-5">
            <i class="bi bi-pencil"></i> Edit Event
        </h1>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="/organizer/dashboard.php">My Events</a></li>
                <li class="breadcrumb-item active">Edit Event</li>
            </ol>
        </nav>
    </div>
</div>

<div class="row">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-body">
                <?php if (isset($errors['general'])): ?>
                    <div class="alert alert-danger">
                        <?php echo htmlspecialchars($errors['general']); ?>
                    </div>
                <?php endif; ?>

                <form method="POST" enctype="multipart/form-data" class="needs-validation" novalidate>
                    <div class="mb-3">
                        <label for="title" class="form-label">Event Title *</label>
                        <input
                            type="text"
                            class="form-control <?php echo isset($errors['title']) ? 'sticky-error' : ''; ?>"
                            id="title"
                            name="title"
                            value="<?php echo htmlspecialchars($event['title']); ?>"
                            required>
                        <?php if (isset($errors['title'])): ?>
                            <div class="error-message"><?php echo $errors['title']; ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="mb-3">
                        <label for="artist" class="form-label">Artist / Performer *</label>
                        <input
                            type="text"
                            class="form-control <?php echo isset($errors['artist']) ? 'sticky-error' : ''; ?>"
                            id="artist"
                            name="artist"
                            value="<?php echo htmlspecialchars($event['artist']); ?>"
                            required>
                        <?php if (isset($errors['artist'])): ?>
                            <div class="error-message"><?php echo $errors['artist']; ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="mb-3">
                        <label for="description" class="form-label">Description</label>
                        <textarea
                            class="form-control"
                            id="description"
                            name="description"
                            rows="4"><?php echo htmlspecialchars($event['description']); ?></textarea>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="event_date" class="form-label">Event Date *</label>
                            <input
                                type="date"
                                class="form-control <?php echo isset($errors['event_date']) ? 'sticky-error' : ''; ?>"
                                id="event_date"
                                name="event_date"
                                value="<?php echo htmlspecialchars($event['event_date']); ?>"
                                required>
                            <?php if (isset($errors['event_date'])): ?>
                                <div class="error-message"><?php echo $errors['event_date']; ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="col-md-6 mb-3">
                            <label for="event_time" class="form-label">Event Time *</label>
                            <input
                                type="time"
                                class="form-control <?php echo isset($errors['event_time']) ? 'sticky-error' : ''; ?>"
                                id="event_time"
                                name="event_time"
                                value="<?php echo htmlspecialchars($event['event_time']); ?>"
                                required>
                            <?php if (isset($errors['event_time'])): ?>
                                <div class="error-message"><?php echo $errors['event_time']; ?></div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="venue_name" class="form-label">Venue Name *</label>
                        <input
                            type="text"
                            class="form-control <?php echo isset($errors['venue_name']) ? 'sticky-error' : ''; ?>"
                            id="venue_name"
                            name="venue_name"
                            value="<?php echo htmlspecialchars($event['venue_name']); ?>"
                            required>
                        <?php if (isset($errors['venue_name'])): ?>
                            <div class="error-message"><?php echo $errors['venue_name']; ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="mb-3">
                        <label for="location" class="form-label">Location *</label>
                        <input
                            type="text"
                            class="form-control <?php echo isset($errors['location']) ? 'sticky-error' : ''; ?>"
                            id="location"
                            name="location"
                            value="<?php echo htmlspecialchars($event['location']); ?>"
                            required>
                        <?php if (isset($errors['location'])): ?>
                            <div class="error-message"><?php echo $errors['location']; ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="mb-4">
                        <label for="poster_image" class="form-label">Event Poster</label>
                        <?php if ($event['poster_image']): ?>
                            <div class="mb-2">
                                <img src="/uploads/<?php echo htmlspecialchars($event['poster_image']); ?>" class="img-thumbnail" style="max-width: 200px;" alt="Current poster">
                                <p class="small text-muted mt-1">Current poster (upload a new one to replace)</p>
                            </div>
                        <?php endif; ?>
                        <input
                            type="file"
                            class="form-control <?php echo isset($errors['poster_image']) ? 'sticky-error' : ''; ?>"
                            id="poster_image"
                            name="poster_image"
                            accept="image/*">
                        <small class="form-text text-muted">Accepted formats: JPG, PNG, GIF, WebP. Max size: 5MB</small>
                        <?php if (isset($errors['poster_image'])): ?>
                            <div class="error-message"><?php echo $errors['poster_image']; ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-check-lg"></i> Update Event
                        </button>
                        <a href="/organizer/dashboard.php" class="btn btn-outline-secondary">
                            <i class="bi bi-x-lg"></i> Cancel
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card bg-light">
            <div class="card-body">
                <h5 class="card-title"><i class="bi bi-info-circle"></i> Important Notes</h5>
                <ul class="mb-0">
                    <li>Editing an event will reset its approval status to "pending".</li>
                    <li>Admin will need to re-approve the event after changes.</li>
                    <li>Make sure all information is accurate before submitting.</li>
                </ul>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
