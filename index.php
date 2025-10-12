<?php
session_start();
require_once 'config/database.php';
require_once 'config/functions.php';

$conn = getConnection();

// Get search parameters
$search_query = sanitize($_GET['search'] ?? '');
$search_date = sanitize($_GET['date'] ?? '');
$search_location = sanitize($_GET['location'] ?? '');

// Build SQL query
$sql = "SELECT e.*, u.full_name AS organizer_name, u.organization_name
        FROM events e
        JOIN users u ON e.organizer_id = u.user_id
        WHERE e.approval_status = 'approved'";

$conditions = [];
if (!empty($search_query)) {
    $search_query_escaped = escapeString($conn, $search_query);
    $conditions[] = "(e.title LIKE '%$search_query_escaped%' OR e.artist LIKE '%$search_query_escaped%')";
}
if (!empty($search_date)) {
    $search_date_escaped = escapeString($conn, $search_date);
    $conditions[] = "e.event_date = '$search_date_escaped'";
}
if (!empty($search_location)) {
    $search_location_escaped = escapeString($conn, $search_location);
    $conditions[] = "e.location LIKE '%$search_location_escaped%'";
}

if (!empty($conditions)) {
    $sql .= " AND " . implode(" AND ", $conditions);
}

$sql .= " ORDER BY e.event_date ASC, e.event_time ASC";

$result = $conn->query($sql);
$events = [];
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $events[] = $row;
    }
}

closeConnection($conn);

$page_title = 'Home - Concert Tracker';
include 'includes/header.php';
?>

<div class="row mb-4">
    <div class="col">
        <h1 class="display-4">
            <i class="bi bi-calendar-event"></i> Upcoming Events
        </h1>
        <p class="lead">Discover and register for amazing concerts and events</p>
    </div>
</div>

<!-- Search Form -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" action="index.php" class="row g-3">
            <div class="col-md-4">
                <label for="search" class="form-label">Search by Title or Artist</label>
                <input
                    type="text"
                    class="form-control"
                    id="search"
                    name="search"
                    placeholder="Enter title or artist..."
                    value="<?php echo htmlspecialchars($search_query); ?>">
            </div>
            <div class="col-md-3">
                <label for="date" class="form-label">Date</label>
                <input
                    type="date"
                    class="form-control"
                    id="date"
                    name="date"
                    value="<?php echo htmlspecialchars($search_date); ?>">
            </div>
            <div class="col-md-3">
                <label for="location" class="form-label">Location</label>
                <input
                    type="text"
                    class="form-control"
                    id="location"
                    name="location"
                    placeholder="Enter location..."
                    value="<?php echo htmlspecialchars($search_location); ?>">
            </div>
            <div class="col-md-2 d-flex align-items-end">
                <button type="submit" class="btn btn-primary w-100">
                    <i class="bi bi-search"></i> Search
                </button>
            </div>
        </form>
        <?php if (!empty($search_query) || !empty($search_date) || !empty($search_location)): ?>
            <div class="mt-2">
                <a href="index.php" class="btn btn-sm btn-outline-secondary">
                    <i class="bi bi-x-circle"></i> Clear Filters
                </a>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Events Grid -->
<?php if (count($events) > 0): ?>
    <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-4">
        <?php foreach ($events as $event): ?>
            <div class="col">
                <div class="card event-card h-100">
                    <?php if ($event['poster_image']): ?>
                        <img
                            src="/uploads/<?php echo htmlspecialchars($event['poster_image']); ?>"
                            class="card-img-top event-poster"
                            alt="<?php echo htmlspecialchars($event['title']); ?>">
                    <?php else: ?>
                        <div class="card-img-top event-poster bg-secondary d-flex align-items-center justify-content-center">
                            <i class="bi bi-music-note-beamed text-white" style="font-size: 3rem;"></i>
                        </div>
                    <?php endif; ?>

                    <div class="card-body">
                        <h5 class="card-title"><?php echo htmlspecialchars($event['title']); ?></h5>
                        <h6 class="card-subtitle mb-2 text-muted">
                            <i class="bi bi-person"></i> <?php echo htmlspecialchars($event['artist']); ?>
                        </h6>

                        <div class="event-meta mb-2">
                            <div><i class="bi bi-calendar3"></i> <?php echo formatDate($event['event_date']); ?></div>
                            <div><i class="bi bi-clock"></i> <?php echo formatTime($event['event_time']); ?></div>
                            <div><i class="bi bi-geo-alt"></i> <?php echo htmlspecialchars($event['venue_name']); ?></div>
                            <div><i class="bi bi-pin-map"></i> <?php echo htmlspecialchars($event['location']); ?></div>
                        </div>

                        <small class="text-muted">
                            Organized by: <?php echo htmlspecialchars($event['organization_name'] ?? $event['organizer_name']); ?>
                        </small>
                    </div>

                    <div class="card-footer bg-transparent">
                        <?php if (isLoggedIn() && hasRole('attendee')): ?>
                            <a href="/attendee/event_details.php?id=<?php echo $event['event_id']; ?>" class="btn btn-primary w-100">
                                <i class="bi bi-info-circle"></i> View Details
                            </a>
                        <?php else: ?>
                            <a href="/attendee/event_details.php?id=<?php echo $event['event_id']; ?>" class="btn btn-outline-primary w-100">
                                <i class="bi bi-info-circle"></i> View Details
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php else: ?>
    <div class="alert alert-info">
        <i class="bi bi-info-circle"></i> No events found matching your criteria.
        <?php if (!empty($search_query) || !empty($search_date) || !empty($search_location)): ?>
            <a href="index.php" class="alert-link">Clear filters</a> to see all events.
        <?php endif; ?>
    </div>
<?php endif; ?>

<?php include 'includes/footer.php'; ?>
