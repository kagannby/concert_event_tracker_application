<?php
session_start();
require_once '../config/database.php';
require_once '../config/functions.php';

requireRole('admin');

$conn = getConnection();

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $user_id = intval($_POST['user_id'] ?? 0);

    if ($user_id > 0) {
        if ($action === 'approve') {
            $sql = "UPDATE users SET approval_status = 'approved' WHERE user_id = $user_id AND role = 'organizer'";
            if ($conn->query($sql)) {
                setFlashMessage('Organizer approved successfully.', 'success');
            }
        } elseif ($action === 'reject') {
            $sql = "UPDATE users SET approval_status = 'rejected' WHERE user_id = $user_id AND role = 'organizer'";
            if ($conn->query($sql)) {
                setFlashMessage('Organizer rejected.', 'warning');
            }
        } elseif ($action === 'deactivate') {
            $sql = "UPDATE users SET is_active = 0 WHERE user_id = $user_id AND role = 'organizer'";
            if ($conn->query($sql)) {
                setFlashMessage('Organizer deactivated.', 'warning');
            }
        } elseif ($action === 'activate') {
            $sql = "UPDATE users SET is_active = 1 WHERE user_id = $user_id AND role = 'organizer'";
            if ($conn->query($sql)) {
                setFlashMessage('Organizer activated.', 'success');
            }
        } elseif ($action === 'delete') {
            // Delete organizer and all their events
            $sql = "DELETE FROM users WHERE user_id = $user_id AND role = 'organizer'";
            if ($conn->query($sql)) {
                setFlashMessage('Organizer and all their events deleted.', 'success');
            }
        }
        redirect('/admin/manage_organizers.php');
    }
}

// Get filter
$filter = sanitize($_GET['filter'] ?? 'all');

// Build query
$sql = "SELECT user_id, email, full_name, organization_name, approval_status, is_active, created_at,
        (SELECT COUNT(*) FROM events WHERE organizer_id = users.user_id) as event_count
        FROM users
        WHERE role = 'organizer'";

if ($filter === 'pending') {
    $sql .= " AND approval_status = 'pending'";
} elseif ($filter === 'approved') {
    $sql .= " AND approval_status = 'approved'";
} elseif ($filter === 'rejected') {
    $sql .= " AND approval_status = 'rejected'";
}

$sql .= " ORDER BY created_at DESC";

$result = $conn->query($sql);
$organizers = [];
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $organizers[] = $row;
    }
}

closeConnection($conn);

$page_title = 'Manage Organizers - Admin';
include '../includes/header.php';
?>

<div class="row mb-4">
    <div class="col">
        <h1 class="display-5">
            <i class="bi bi-building"></i> Manage Organizers
        </h1>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="/admin/dashboard.php">Dashboard</a></li>
                <li class="breadcrumb-item active">Manage Organizers</li>
            </ol>
        </nav>
    </div>
</div>

<!-- Filter Tabs -->
<ul class="nav nav-tabs mb-4">
    <li class="nav-item">
        <a class="nav-link <?php echo $filter === 'all' ? 'active' : ''; ?>" href="?filter=all">
            All Organizers
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?php echo $filter === 'pending' ? 'active' : ''; ?>" href="?filter=pending">
            Pending Approval
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?php echo $filter === 'approved' ? 'active' : ''; ?>" href="?filter=approved">
            Approved
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?php echo $filter === 'rejected' ? 'active' : ''; ?>" href="?filter=rejected">
            Rejected
        </a>
    </li>
</ul>

<!-- Organizers Table -->
<?php if (count($organizers) > 0): ?>
    <div class="card">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Organization</th>
                            <th>Contact Person</th>
                            <th>Email</th>
                            <th>Events</th>
                            <th>Status</th>
                            <th>Active</th>
                            <th>Registered</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($organizers as $org): ?>
                            <tr>
                                <td>
                                    <strong><?php echo htmlspecialchars($org['organization_name']); ?></strong>
                                </td>
                                <td><?php echo htmlspecialchars($org['full_name']); ?></td>
                                <td><?php echo htmlspecialchars($org['email']); ?></td>
                                <td>
                                    <span class="badge bg-secondary"><?php echo $org['event_count']; ?> events</span>
                                </td>
                                <td>
                                    <span class="badge status-<?php echo $org['approval_status']; ?>">
                                        <?php echo ucfirst($org['approval_status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($org['is_active']): ?>
                                        <i class="bi bi-check-circle-fill text-success"></i>
                                    <?php else: ?>
                                        <i class="bi bi-x-circle-fill text-danger"></i>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <small><?php echo date('M j, Y', strtotime($org['created_at'])); ?></small>
                                </td>
                                <td class="text-end table-actions">
                                    <?php if ($org['approval_status'] === 'pending'): ?>
                                        <form method="POST" class="d-inline">
                                            <input type="hidden" name="user_id" value="<?php echo $org['user_id']; ?>">
                                            <input type="hidden" name="action" value="approve">
                                            <button type="submit" class="btn btn-sm btn-success" title="Approve">
                                                <i class="bi bi-check-lg"></i>
                                            </button>
                                        </form>
                                        <form method="POST" class="d-inline">
                                            <input type="hidden" name="user_id" value="<?php echo $org['user_id']; ?>">
                                            <input type="hidden" name="action" value="reject">
                                            <button type="submit" class="btn btn-sm btn-warning" title="Reject">
                                                <i class="bi bi-x-lg"></i>
                                            </button>
                                        </form>
                                    <?php endif; ?>

                                    <?php if ($org['is_active']): ?>
                                        <form method="POST" class="d-inline">
                                            <input type="hidden" name="user_id" value="<?php echo $org['user_id']; ?>">
                                            <input type="hidden" name="action" value="deactivate">
                                            <button type="submit" class="btn btn-sm btn-secondary" title="Deactivate">
                                                <i class="bi bi-pause-circle"></i>
                                            </button>
                                        </form>
                                    <?php else: ?>
                                        <form method="POST" class="d-inline">
                                            <input type="hidden" name="user_id" value="<?php echo $org['user_id']; ?>">
                                            <input type="hidden" name="action" value="activate">
                                            <button type="submit" class="btn btn-sm btn-success" title="Activate">
                                                <i class="bi bi-play-circle"></i>
                                            </button>
                                        </form>
                                    <?php endif; ?>

                                    <form method="POST" class="d-inline" onsubmit="return confirmDelete('Delete this organizer and all their events?');">
                                        <input type="hidden" name="user_id" value="<?php echo $org['user_id']; ?>">
                                        <input type="hidden" name="action" value="delete">
                                        <button type="submit" class="btn btn-sm btn-danger" title="Delete">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
<?php else: ?>
    <div class="alert alert-info">
        <i class="bi bi-info-circle"></i> No organizers found for this filter.
    </div>
<?php endif; ?>

<?php include '../includes/footer.php'; ?>
