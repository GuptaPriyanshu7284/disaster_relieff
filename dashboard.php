<?php
require_once 'config/config.php';
require_once 'config/database.php';
require_once 'models/Request.php';
require_once 'models/User.php';

// Redirect to login if not authenticated
if (!isLoggedIn()) {
    redirect('auth/login.php');
}

$database = new Database();
$db = $database->getConnection();
$request_model = new Request($db);
$user_model = new User($db);

// Get user's requests
$user_requests = $request_model->getAll(20, 0, ['user_id' => $_SESSION['user_id']]);
$user_model->getById($_SESSION['user_id']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - <?php echo SITE_NAME; ?></title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-light bg-white shadow-sm">
        <div class="container">
            <a class="navbar-brand text-primary" href="index.php">
                <i class="fas fa-hands-helping"></i> <?php echo SITE_NAME; ?>
            </a>
            
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="incidents.php">Incidents</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="resources.php">Resources</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="donate.php">Donate</a>
                    </li>
                </ul>
                
                <ul class="navbar-nav">
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown">
                            <i class="fas fa-user"></i> <?php echo $_SESSION['user_name']; ?>
                        </a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item active" href="dashboard.php">Dashboard</a></li>
                            <li><a class="dropdown-item" href="profile.php">Profile</a></li>
                            <?php if (isAdmin()): ?>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item" href="admin/dashboard.php">Admin Panel</a></li>
                            <?php endif; ?>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="auth/logout.php">Logout</a></li>
                        </ul>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Header -->
    <div class="bg-primary text-white py-4">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h1 class="h3 mb-0">
                        <i class="fas fa-tachometer-alt"></i> Welcome back, <?php echo htmlspecialchars($_SESSION['user_name']); ?>!
                    </h1>
                    <p class="mb-0 opacity-75">Manage your requests and track your contributions</p>
                </div>
                <div class="col-md-4 text-md-end">
                    <div class="btn-group" role="group">
                        <a href="request-aid.php" class="btn btn-light">
                            <i class="fas fa-hand-paper"></i> Request Aid
                        </a>
                        <a href="offer-resource.php" class="btn btn-outline-light">
                            <i class="fas fa-hands-helping"></i> Offer Help
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Dashboard Content -->
    <div class="container py-5">
        <!-- Quick Stats -->
        <div class="row mb-4">
            <div class="col-md-3 mb-3">
                <div class="card text-center">
                    <div class="card-body">
                        <div class="display-6 text-primary mb-2">
                            <?php echo count(array_filter($user_requests, function($r) { return $r['status'] === 'pending'; })); ?>
                        </div>
                        <h6 class="card-title">Pending Requests</h6>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="card text-center">
                    <div class="card-body">
                        <div class="display-6 text-success mb-2">
                            <?php echo count(array_filter($user_requests, function($r) { return $r['status'] === 'delivered'; })); ?>
                        </div>
                        <h6 class="card-title">Fulfilled</h6>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="card text-center">
                    <div class="card-body">
                        <div class="display-6 text-info mb-2">
                            <?php echo count(array_filter($user_requests, function($r) { return in_array($r['status'], ['assigned', 'dispatched']); })); ?>
                        </div>
                        <h6 class="card-title">In Progress</h6>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="card text-center">
                    <div class="card-body">
                        <div class="display-6 text-warning mb-2">
                            <?php echo count($user_requests); ?>
                        </div>
                        <h6 class="card-title">Total Requests</h6>
                    </div>
                </div>
            </div>
        </div>

        <!-- My Requests -->
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0"><i class="fas fa-list"></i> My Requests</h5>
                        <a href="request-aid.php" class="btn btn-primary btn-sm">
                            <i class="fas fa-plus"></i> New Request
                        </a>
                    </div>
                    <div class="card-body">
                        <?php if (empty($user_requests)): ?>
                            <div class="text-center py-5">
                                <div class="display-1 text-muted mb-3">
                                    <i class="fas fa-inbox"></i>
                                </div>
                                <h4>No requests yet</h4>
                                <p class="text-muted mb-4">You haven't submitted any aid requests. Get started by requesting help when you need it.</p>
                                <a href="request-aid.php" class="btn btn-primary">
                                    <i class="fas fa-hand-paper"></i> Submit Your First Request
                                </a>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Request</th>
                                            <th>Type</th>
                                            <th>Status</th>
                                            <th>Urgency</th>
                                            <th>Date</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($user_requests as $req): ?>
                                        <tr>
                                            <td>
                                                <div>
                                                    <strong><?php echo htmlspecialchars($req['title']); ?></strong>
                                                    <br>
                                                    <small class="text-muted">
                                                        <i class="fas fa-map-marker-alt"></i> 
                                                        <?php echo htmlspecialchars(substr($req['location_address'], 0, 30)) . '...'; ?>
                                                    </small>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="badge bg-secondary">
                                                    <i class="fas fa-<?php 
                                                        echo $req['resource_type'] === 'shelter' ? 'home' : 
                                                            ($req['resource_type'] === 'food' ? 'utensils' : 
                                                            ($req['resource_type'] === 'medical' ? 'heartbeat' : 
                                                            ($req['resource_type'] === 'transportation' ? 'truck' : 'hands-helping'))); 
                                                    ?>"></i>
                                                    <?php echo ucfirst($req['resource_type']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <span class="badge status-<?php echo $req['status']; ?>">
                                                    <?php echo ucfirst($req['status']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <span class="badge urgency-<?php echo $req['urgency']; ?>">
                                                    <?php echo ucfirst($req['urgency']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <small><?php echo date('M j, Y', strtotime($req['created_at'])); ?></small>
                                            </td>
                                            <td>
                                                <div class="btn-group btn-group-sm" role="group">
                                                    <button type="button" class="btn btn-outline-primary" 
                                                            onclick="viewRequest(<?php echo $req['id']; ?>)">
                                                        <i class="fas fa-eye"></i>
                                                    </button>
                                                    <?php if ($req['status'] === 'pending'): ?>
                                                    <button type="button" class="btn btn-outline-warning" 
                                                            onclick="editRequest(<?php echo $req['id']; ?>)">
                                                        <i class="fas fa-edit"></i>
                                                    </button>
                                                    <button type="button" class="btn btn-outline-danger" 
                                                            onclick="cancelRequest(<?php echo $req['id']; ?>)">
                                                        <i class="fas fa-times"></i>
                                                    </button>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="row mt-5">
            <div class="col-12">
                <h4 class="mb-4">Quick Actions</h4>
            </div>
            <div class="col-md-3 mb-3">
                <div class="card action-card h-100">
                    <div class="card-body text-center">
                        <div class="action-icon request mb-3">
                            <i class="fas fa-hand-paper"></i>
                        </div>
                        <h6 class="card-title">Request Aid</h6>
                        <p class="card-text small">Need help with shelter, food, medical care, or transportation?</p>
                        <a href="request-aid.php" class="btn btn-danger btn-sm">Request Now</a>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="card action-card h-100">
                    <div class="card-body text-center">
                        <div class="action-icon offer mb-3">
                            <i class="fas fa-hands-helping"></i>
                        </div>
                        <h6 class="card-title">Offer Help</h6>
                        <p class="card-text small">Have resources to share or want to volunteer your time?</p>
                        <a href="offer-resource.php" class="btn btn-success btn-sm">Offer Help</a>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="card action-card h-100">
                    <div class="card-body text-center">
                        <div class="action-icon donate mb-3">
                            <i class="fas fa-heart"></i>
                        </div>
                        <h6 class="card-title">Donate</h6>
                        <p class="card-text small">Make a financial contribution to support relief efforts.</p>
                        <a href="donate.php" class="btn btn-warning btn-sm">Donate Now</a>
                    </div>
                </div>
            </div>
            <div class="col-md-3 mb-3">
                <div class="card action-card h-100">
                    <div class="card-body text-center">
                        <div class="action-icon report mb-3">
                            <i class="fas fa-exclamation-triangle"></i>
                        </div>
                        <h6 class="card-title">Report Issue</h6>
                        <p class="card-text small">Report a new incident or emergency situation.</p>
                        <a href="report-incident.php" class="btn btn-info btn-sm">Report Now</a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Request Details Modal -->
    <div class="modal fade" id="requestModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Request Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="requestModalBody">
                    <!-- Content loaded via AJAX -->
                </div>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div class="text-center">
                <p>&copy; <?php echo date('Y'); ?> <?php echo SITE_NAME; ?>. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
    
    <script>
        function viewRequest(requestId) {
            // Load request details via AJAX
            fetch(`api/get-request.php?id=${requestId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        document.getElementById('requestModalBody').innerHTML = `
                            <div class="row">
                                <div class="col-md-6">
                                    <h6>Request Information</h6>
                                    <p><strong>Title:</strong> ${data.request.title}</p>
                                    <p><strong>Type:</strong> ${data.request.resource_type}</p>
                                    <p><strong>Status:</strong> <span class="badge status-${data.request.status}">${data.request.status}</span></p>
                                    <p><strong>Urgency:</strong> <span class="badge urgency-${data.request.urgency}">${data.request.urgency}</span></p>
                                    <p><strong>Quantity:</strong> ${data.request.quantity_needed}</p>
                                </div>
                                <div class="col-md-6">
                                    <h6>Location & Contact</h6>
                                    <p><strong>Address:</strong> ${data.request.location_address}</p>
                                    <p><strong>Submitted:</strong> ${new Date(data.request.created_at).toLocaleDateString()}</p>
                                    ${data.request.assigned_to_name ? `<p><strong>Assigned to:</strong> ${data.request.assigned_to_name}</p>` : ''}
                                </div>
                            </div>
                            <div class="row mt-3">
                                <div class="col-12">
                                    <h6>Description</h6>
                                    <p>${data.request.description}</p>
                                </div>
                            </div>
                            ${data.request.notes ? `
                            <div class="row mt-3">
                                <div class="col-12">
                                    <h6>Notes</h6>
                                    <p class="text-muted">${data.request.notes}</p>
                                </div>
                            </div>` : ''}
                        `;
                        new bootstrap.Modal(document.getElementById('requestModal')).show();
                    } else {
                        alert('Error loading request details');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Error loading request details');
                });
        }

        function editRequest(requestId) {
            window.location.href = `edit-request.php?id=${requestId}`;
        }

        function cancelRequest(requestId) {
            if (confirm('Are you sure you want to cancel this request?')) {
                fetch('api/cancel-request.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        request_id: requestId
                    })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert('Request cancelled successfully');
                        location.reload();
                    } else {
                        alert('Error cancelling request: ' + data.message);
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Error cancelling request');
                });
            }
        }
    </script>
</body>
</html>
