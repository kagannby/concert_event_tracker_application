<?php
session_start();
require_once '../config/database.php';
require_once '../config/functions.php';

requireRole('admin');

$conn = getConnection();

// Get statistics
$stats = [];

// Total events
$result = $conn->query("SELECT COUNT(*) as count FROM events");
$stats['total_events'] = $result->fetch_assoc()['count'];

// Pending events
$result = $conn->query("SELECT COUNT(*) as count FROM events WHERE approval_status = 'pending'");
$stats['pending_events'] = $result->fetch_assoc()['count'];

// Total organizers
$result = $conn->query("SELECT COUNT(*) as count FROM users WHERE role = 'organizer'");
$stats['total_organizers'] = $result->fetch_assoc()['count'];

// Pending organizers
$result = $conn->query("SELECT COUNT(*) as count FROM users WHERE role = 'organizer' AND approval_status = 'pending'");
$stats['pending_organizers'] = $result->fetch_assoc()['count'];

// Total attendees
$result = $conn->query("SELECT COUNT(*) as count FROM users WHERE role = 'attendee'");
$stats['total_attendees'] = $result->fetch_assoc()['count'];

// Recent events
$recent_events = [];
$result = $conn->query("SELECT e.*, u.full_name AS organizer_name, u.organization_name
                        FROM events e
                        JOIN users u ON e.organizer_id = u.user_id
                        ORDER BY e.created_at DESC
                        LIMIT 5");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $recent_events[] = $row;
    }
}

closeConnection($conn);

$page_title = 'Admin Dashboard - Concert Tracker';
include '../includes/header.php';
?>

<div class="row mb-4">
    <div class="col">
        <h1 class="display-5">
            <i class="bi bi-speedometer2"></i> Admin Dashboard
        </h1>
        <p class="lead">System overview and management</p>
    </div>
</div>

<!-- Statistics Cards -->
<div class="row g-4 mb-4">
    <div class="col-md-6 col-lg-4">
        <div class="card stats-card">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-muted mb-2">Total Events</h6>
                        <h3 class="mb-0"><?php echo $stats['total_events']; ?></h3>
                    </div>
                    <div class="text-primary">
                        <i class="bi bi-calendar-event" style="font-size: 2.5rem;"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-6 col-lg-4">
        <div class="card stats-card">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-muted mb-2">Pending Events</h6>
                        <h3 class="mb-0 text-warning"><?php echo $stats['pending_events']; ?></h3>
                    </div>
                    <div class="text-warning">
                        <i class="bi bi-clock-history" style="font-size: 2.5rem;"></i>
                    </div>
                </div>
                <a href="/admin/manage_events.php?filter=pending" class="btn btn-sm btn-outline-warning mt-2">Review</a>
            </div>
        </div>
    </div>

    <div class="col-md-6 col-lg-4">
        <div class="card stats-card">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-muted mb-2">Total Organizers</h6>
                        <h3 class="mb-0"><?php echo $stats['total_organizers']; ?></h3>
                    </div>
                    <div class="text-info">
                        <i class="bi bi-building" style="font-size: 2.5rem;"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-6 col-lg-4">
        <div class="card stats-card">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-muted mb-2">Pending Organizers</h6>
                        <h3 class="mb-0 text-warning"><?php echo $stats['pending_organizers']; ?></h3>
                    </div>
                    <div class="text-warning">
                        <i class="bi bi-person-check" style="font-size: 2.5rem;"></i>
                    </div>
                </div>
                <a href="/admin/manage_organizers.php?filter=pending" class="btn btn-sm btn-outline-warning mt-2">Review</a>
            </div>
        </div>
    </div>

    <div class="col-md-6 col-lg-4">
        <div class="card stats-card">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-muted mb-2">Total Attendees</h6>
                        <h3 class="mb-0"><?php echo $stats['total_attendees']; ?></h3>
                    </div>
                    <div class="text-success">
                        <i class="bi bi-people" style="font-size: 2.5rem;"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Quick Actions -->
<div class="row mb-4">
    <div class="col-md-6">
        <div class="card">
            <div class="card-body">
                <h5 class="card-title"><i class="bi bi-lightning"></i> Quick Actions</h5>
                <div class="d-grid gap-2">
                    <a href="/admin/manage_organizers.php" class="btn btn-outline-primary">
                        <i class="bi bi-building"></i> Manage Organizers
                    </a>
                    <a href="/admin/manage_events.php" class="btn btn-outline-primary">
                        <i class="bi bi-calendar-event"></i> Manage Events
                    </a>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-6">
        <div class="card">
            <div class="card-body">
                <h5 class="card-title"><i class="bi bi-clock-history"></i> Recent Events</h5>
                <?php if (count($recent_events) > 0): ?>
                    <div class="list-group list-group-flush">
                        <?php foreach ($recent_events as $event): ?>
                            <div class="list-group-item px-0">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div>
                                        <h6 class="mb-1"><?php echo htmlspecialchars($event['title']); ?></h6>
                                        <small class="text-muted">
                                            <?php echo htmlspecialchars($event['organization_name'] ?? $event['organizer_name']); ?>
                                        </small>
                                    </div>
                                    <span class="badge status-<?php echo $event['approval_status']; ?>">
                                        <?php echo ucfirst($event['approval_status']); ?>
                                    </span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p class="text-muted mb-0">No events yet.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
