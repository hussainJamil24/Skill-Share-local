<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';

// Require admin role
requireRole('admin');

$pageTitle = 'Manage Users';
$success = '';
$errors = [];

// Handle user actions (suspend/activate)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid security token.';
    } else {
        $user_id = (int)($_POST['user_id'] ?? 0);
        $action = $_POST['action'] ?? '';
        $reason = sanitize($_POST['reason'] ?? '');
        
        // Prevent admin from suspending themselves
        if ($user_id == $_SESSION['user_id']) {
            $errors[] = 'You cannot suspend your own account.';
        } else {
            
            try {
                if ($action === 'suspend') {
                    $stmt = $pdo->prepare("UPDATE users SET status = 'suspended' WHERE id = ?");
                    $stmt->execute([$user_id]);
                    
                    // Log admin action
                    $stmt = $pdo->prepare("
                        INSERT INTO admin_actions (admin_id, action_type, target_user_id, reason, created_at)
                        VALUES (?, 'suspend', ?, ?, NOW())
                    ");
                    $stmt->execute([$_SESSION['user_id'], $user_id, $reason]);
                    
                    $success = 'User suspended successfully.';
                    
                } elseif ($action === 'activate') {
                    $stmt = $pdo->prepare("UPDATE users SET status = 'active' WHERE id = ?");
                    $stmt->execute([$user_id]);
                    
                    // Log admin action
                    $stmt = $pdo->prepare("
                        INSERT INTO admin_actions (admin_id, action_type, target_user_id, reason, created_at)
                        VALUES (?, 'activate', ?, ?, NOW())
                    ");
                    $stmt->execute([$_SESSION['user_id'], $user_id, $reason]);
                    
                    $success = 'User activated successfully.';
                }
                
            } catch (PDOException $e) {
                $errors[] = 'Database error: ' . $e->getMessage();
            }
        }
    }
}

// Get filter
$filter_role = $_GET['role'] ?? 'all';
$filter_status = $_GET['status'] ?? 'all';

// Build query
$query = "SELECT * FROM users WHERE 1=1";
$params = [];

if ($filter_role !== 'all') {
    $query .= " AND role = ?";
    $params[] = $filter_role;
}

if ($filter_status !== 'all') {
    $query .= " AND status = ?";
    $params[] = $filter_status;
}

$query .= " ORDER BY created_at DESC";

try {
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $users = $stmt->fetchAll();
} catch (PDOException $e) {
    $users = [];
}

// Get user statistics
try {
    $stmt = $pdo->query("SELECT role, status, COUNT(*) as count FROM users GROUP BY role, status");
    $user_stats = $stmt->fetchAll();
} catch (PDOException $e) {
    $user_stats = [];
}

$csrf_token = generateCSRFToken();

include '../includes/header.php';
?>

<div class="container">
    
    <!-- Page Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2><i class="fas fa-users-cog text-danger"></i> Manage Users</h2>
            <p class="text-muted">View and manage all platform users</p>
        </div>
        <a href="dashboard.php" class="btn btn-outline-danger">
            <i class="fas fa-arrow-left"></i> Back to Dashboard
        </a>
    </div>
    
    <!-- Success/Error Messages -->
    <?php if ($success): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="fas fa-check-circle"></i> <?php echo $success; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    
    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="fas fa-exclamation-triangle"></i>
            <ul class="mb-0">
                <?php foreach ($errors as $error): ?>
                    <li><?php echo $error; ?></li>
                <?php endforeach; ?>
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    
    <!-- Statistics Cards -->
    <div class="row g-3 mb-4">
        <?php
        $role_counts = ['admin' => 0, 'instructor' => 0, 'learner' => 0];
        $active_count = 0;
        $suspended_count = 0;
        
        foreach ($user_stats as $stat) {
            $role_counts[$stat['role']] = ($role_counts[$stat['role']] ?? 0) + $stat['count'];
            if ($stat['status'] === 'active') $active_count += $stat['count'];
            if ($stat['status'] === 'suspended') $suspended_count += $stat['count'];
        }
        ?>
        
        <div class="col-md-2">
            <div class="card text-center">
                <div class="card-body">
                    <h4 class="text-danger"><?php echo $role_counts['admin']; ?></h4>
                    <p class="mb-0 small">Admins</p>
                </div>
            </div>
        </div>
        <div class="col-md-2">
            <div class="card text-center">
                <div class="card-body">
                    <h4 class="text-primary"><?php echo $role_counts['instructor']; ?></h4>
                    <p class="mb-0 small">Instructors</p>
                </div>
            </div>
        </div>
        <div class="col-md-2">
            <div class="card text-center">
                <div class="card-body">
                    <h4 class="text-success"><?php echo $role_counts['learner']; ?></h4>
                    <p class="mb-0 small">Learners</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-center">
                <div class="card-body">
                    <h4 class="text-success"><?php echo $active_count; ?></h4>
                    <p class="mb-0 small">Active Users</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-center">
                <div class="card-body">
                    <h4 class="text-danger"><?php echo $suspended_count; ?></h4>
                    <p class="mb-0 small">Suspended</p>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Filters -->
    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" action="" class="row g-3">
                <div class="col-md-5">
                    <label class="form-label"><i class="fas fa-user-tag"></i> Filter by Role</label>
                    <select class="form-select" name="role" onchange="this.form.submit()">
                        <option value="all" <?php echo ($filter_role === 'all') ? 'selected' : ''; ?>>All Roles</option>
                        <option value="admin" <?php echo ($filter_role === 'admin') ? 'selected' : ''; ?>>Admins</option>
                        <option value="instructor" <?php echo ($filter_role === 'instructor') ? 'selected' : ''; ?>>Instructors</option>
                        <option value="learner" <?php echo ($filter_role === 'learner') ? 'selected' : ''; ?>>Learners</option>
                    </select>
                </div>
                <div class="col-md-5">
                    <label class="form-label"><i class="fas fa-toggle-on"></i> Filter by Status</label>
                    <select class="form-select" name="status" onchange="this.form.submit()">
                        <option value="all" <?php echo ($filter_status === 'all') ? 'selected' : ''; ?>>All Status</option>
                        <option value="active" <?php echo ($filter_status === 'active') ? 'selected' : ''; ?>>Active</option>
                        <option value="suspended" <?php echo ($filter_status === 'suspended') ? 'selected' : ''; ?>>Suspended</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">&nbsp;</label>
                    <a href="manage_users.php" class="btn btn-secondary w-100">
                        <i class="fas fa-redo"></i> Clear
                    </a>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Users Table -->
    <div class="card shadow-sm">
        <div class="card-header">
            <h5 class="mb-0"><i class="fas fa-list"></i> Users List (<?php echo count($users); ?>)</h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th>Status</th>
                            <th>Joined</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $user): ?>
                            <tr>
                                <td><?php echo $user['id']; ?></td>
                                <td><strong><?php echo htmlspecialchars($user['name']); ?></strong></td>
                                <td><?php echo htmlspecialchars($user['email']); ?></td>
                                <td>
                                    <?php
                                    $roleBadge = match($user['role']) {
                                        'admin' => 'bg-danger',
                                        'instructor' => 'bg-primary',
                                        'learner' => 'bg-success',
                                        default => 'bg-secondary'
                                    };
                                    ?>
                                    <span class="badge <?php echo $roleBadge; ?>">
                                        <?php echo ucfirst($user['role']); ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($user['status'] === 'active'): ?>
                                        <span class="badge bg-success">Active</span>
                                    <?php else: ?>
                                        <span class="badge bg-danger">Suspended</span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo formatDate($user['created_at']); ?></td>
                                <td>
                                    <?php if ($user['id'] == $_SESSION['user_id']): ?>
                                        <span class="text-muted small">You</span>
                                    <?php elseif ($user['status'] === 'active'): ?>
                                        <button type="button" class="btn btn-sm btn-warning" 
                                                data-bs-toggle="modal" 
                                                data-bs-target="#suspendModal<?php echo $user['id']; ?>">
                                            <i class="fas fa-ban"></i> Suspend
                                        </button>
                                    <?php else: ?>
                                        <form method="POST" action="" style="display: inline;">
                                            <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                                            <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                            <input type="hidden" name="action" value="activate">
                                            <button type="submit" class="btn btn-sm btn-success">
                                                <i class="fas fa-check"></i> Activate
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
</div>

<!-- ALL MODALS OUTSIDE THE TABLE - THIS FIXES THE INFINITE LOOP -->
<?php foreach ($users as $user): ?>
    <?php if ($user['status'] === 'active' && $user['id'] != $_SESSION['user_id']): ?>
        <div class="modal fade" id="suspendModal<?php echo $user['id']; ?>" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header bg-warning text-dark">
                        <h5 class="modal-title">
                            <i class="fas fa-ban"></i> Suspend User
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <form method="POST" action="">
                        <div class="modal-body">
                            <div class="alert alert-warning">
                                <i class="fas fa-exclamation-triangle"></i> 
                                <strong>Warning:</strong> This will prevent the user from logging in.
                            </div>
                            <p>Are you sure you want to suspend:</p>
                            <p class="text-center">
                                <strong class="fs-5"><?php echo htmlspecialchars($user['name']); ?></strong><br>
                                <small class="text-muted"><?php echo htmlspecialchars($user['email']); ?></small>
                            </p>
                            <div class="mb-3">
                                <label class="form-label">Reason (optional):</label>
                                <textarea class="form-control" name="reason" rows="3" 
                                        placeholder="e.g., Violation of community guidelines, inappropriate behavior, spam"></textarea>
                            </div>
                            <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                            <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                            <input type="hidden" name="action" value="suspend">
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                                <i class="fas fa-times"></i> Cancel
                            </button>
                            <button type="submit" class="btn btn-warning">
                                <i class="fas fa-ban"></i> Suspend User
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    <?php endif; ?>
<?php endforeach; ?>

<?php include '../includes/footer.php'; ?>