<?php
session_start();
require_once '../config/database.php';
require_once '../config/functions.php';

requireRole('organizer');

$errors = [];
$form_data = [
    'title' => '',
    'artist' => '',
    'description' => '',
    'event_date' => '',
    'event_time' => '',
    'venue_name' => '',
    'location' => ''
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $conn = getConnection();
    $user_id = getCurrentUserId();

    // Get and sanitize form data
    $form_data['title'] = sanitize($_POST['title'] ?? '');
    $form_data['artist'] = sanitize($_POST['artist'] ?? '');
    $form_data['description'] = sanitize($_POST['description'] ?? '');
    $form_data['event_date'] = sanitize($_POST['event_date'] ?? '');
    $form_data['event_time'] = sanitize($_POST['event_time'] ?? '');
    $form_data['venue_name'] = sanitize($_POST['venue_name'] ?? '');
    $form_data['location'] = sanitize($_POST['location'] ?? '');

    // Validation
    if (empty($form_data['title'])) {
        $errors['title'] = 'Event title is required.';
    }

    if (empty($form_data['artist'])) {
        $errors['artist'] = 'Artist name is required.';
    }

    if (empty($form_data['event_date'])) {
        $errors['event_date'] = 'Event date is required.';
    } elseif (strtotime($form_data['event_date']) < strtotime('today')) {
        $errors['event_date'] = 'Event date must be in the future.';
    }

    if (empty($form_data['event_time'])) {
        $errors['event_time'] = 'Event time is required.';
    }

    if (empty($form_data['venue_name'])) {
        $errors['venue_name'] = 'Venue name is required.';
    }

    if (empty($form_data['location'])) {
        $errors['location'] = 'Location is required.';
    }

    // Handle image upload
    $poster_image = null;
    if (isset($_FILES['poster_image']) && $_FILES['poster_image']['error'] !== UPLOAD_ERR_NO_FILE) {
        $upload_result = uploadImage($_FILES['poster_image']);
        if ($upload_result['success']) {
            $poster_image = $upload_result['filename'];
        } else {
            $errors['poster_image'] = $upload_result['error'];
        }
    }

    if (empty($errors)) {
        // Escape data for SQL
        $title = escapeString($conn, $form_data['title']);
        $artist = escapeString($conn, $form_data['artist']);
        $description = escapeString($conn, $form_data['description']);
        $event_date = escapeString($conn, $form_data['event_date']);
        $event_time = escapeString($conn, $form_data['event_time']);
        $venue_name = escapeString($conn, $form_data['venue_name']);
        $location = escapeString($conn, $form_data['location']);
        $poster_image_escaped = $poster_image ? "'" . escapeString($conn, $poster_image) . "'" : "NULL";

        $sql = "INSERT INTO events (organizer_id, title, artist, description, event_date, event_time, venue_name, location, poster_image, approval_status)
                VALUES ($user_id, '$title', '$artist', '$description', '$event_date', '$event_time', '$venue_name', '$location', $poster_image_escaped, 'pending')";

        if ($conn->query($sql)) {
            closeConnection($conn);
            setFlashMessage('Event created successfully! Awaiting admin approval.', 'success');
            redirect('/organizer/dashboard.php');
        } else {
            $errors['general'] = 'Failed to create event. Please try again.';
        }
    }

    closeConnection($conn);
}

$page_title = 'Add Event - Organizer';
include '../includes/header.php';
?>

<div class="row mb-4">
    <div class="col">
        <h1 class="display-5">
            <i class="bi bi-plus-lg"></i> Add New Event
        </h1>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="/organizer/dashboard.php">My Events</a></li>
                <li class="breadcrumb-item active">Add Event</li>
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

                <form method="POST" action="add_event.php" enctype="multipart/form-data" class="needs-validation" novalidate>
                    <div class="mb-3">
                        <label for="title" class="form-label">Event Title *</label>
                        <input
                            type="text"
                            class="form-control <?php echo isset($errors['title']) ? 'sticky-error' : ''; ?>"
                            id="title"
                            name="title"
                            value="<?php echo htmlspecialchars($form_data['title']); ?>"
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
                            value="<?php echo htmlspecialchars($form_data['artist']); ?>"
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
                            rows="4"><?php echo htmlspecialchars($form_data['description']); ?></textarea>
                        <small class="form-text text-muted">Provide details about the event</small>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="event_date" class="form-label">Event Date *</label>
                            <input
                                type="date"
                                class="form-control <?php echo isset($errors['event_date']) ? 'sticky-error' : ''; ?>"
                                id="event_date"
                                name="event_date"
                                value="<?php echo htmlspecialchars($form_data['event_date']); ?>"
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
                                value="<?php echo htmlspecialchars($form_data['event_time']); ?>"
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
                            value="<?php echo htmlspecialchars($form_data['venue_name']); ?>"
                            placeholder="e.g., Madison Square Garden"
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
                            value="<?php echo htmlspecialchars($form_data['location']); ?>"
                            placeholder="e.g., New York, NY"
                            required>
                        <?php if (isset($errors['location'])): ?>
                            <div class="error-message"><?php echo $errors['location']; ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="mb-4">
                        <label for="poster_image" class="form-label">Event Poster</label>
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
                            <i class="bi bi-check-lg"></i> Create Event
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
                    <li>All new events require admin approval before being published.</li>
                    <li>Make sure to provide accurate and complete information.</li>
                    <li>High-quality event posters attract more attendees.</li>
                    <li>You can edit event details anytime before approval.</li>
                </ul>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
