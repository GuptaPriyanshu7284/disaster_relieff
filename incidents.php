<?php
require_once 'config/config.php';
require_once 'config/database.php';
require_once 'models/Incident.php';

$database = new Database();
$db = $database->getConnection();
$incident = new Incident($db);

// Get filters
$filters = [
    'severity' => $_GET['severity'] ?? '',
    'status' => $_GET['status'] ?? '',
    'search' => $_GET['search'] ?? ''
];

// Pagination
$page = max(1, intval($_GET['page'] ?? 1));
$limit = 12;
$offset = ($page - 1) * $limit;

// Get incidents
$incidents = $incident->getAll($limit, $offset, $filters);
$incident_stats = $incident->getIncidentStats();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Active Incidents - <?php echo SITE_NAME; ?></title>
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
                        <a class="nav-link active" href="incidents.php">Incidents</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="resources.php">Resources</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="donate.php">Donate</a>
                    </li>
                </ul>
                
                <ul class="navbar-nav">
                    <?php if (isLoggedIn()): ?>
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown">
                                <i class="fas fa-user"></i> <?php echo $_SESSION['user_name']; ?>
                            </a>
                            <ul class="dropdown-menu">
                                <li><a class="dropdown-item" href="dashboard.php">Dashboard</a></li>
                                <li><a class="dropdown-item" href="profile.php">Profile</a></li>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item" href="auth/logout.php">Logout</a></li>
                            </ul>
                        </li>
                    <?php else: ?>
                        <li class="nav-item">
                            <a class="nav-link" href="auth/login.php">Login</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link btn btn-primary text-white ms-2 px-3" href="auth/register.php">Sign Up</a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Header -->
    <div class="bg-primary text-white py-5">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h1 class="display-5 fw-bold mb-3">Active Incidents</h1>
                    <p class="lead mb-0">Current emergencies and disasters requiring immediate attention</p>
                </div>
                <div class="col-md-4 text-md-end">
                    <div class="row g-2">
                        <div class="col-6">
                            <div class="bg-white bg-opacity-20 rounded p-3 text-center">
                                <div class="h4 mb-0"><?php echo $incident_stats['active']; ?></div>
                                <small>Active</small>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="bg-white bg-opacity-20 rounded p-3 text-center">
                                <div class="h4 mb-0"><?php echo $incident_stats['critical']; ?></div>
                                <small>Critical</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters -->
    <div class="bg-light py-4">
        <div class="container">
            <form method="GET" class="row g-3 align-items-end">
                <div class="col-md-4">
                    <label for="search" class="form-label">Search</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="fas fa-search"></i></span>
                        <input type="text" class="form-control" id="search" name="search" 
                               value="<?php echo htmlspecialchars($filters['search']); ?>" 
                               placeholder="Search incidents...">
                    </div>
                </div>
                
                <div class="col-md-3">
                    <label for="severity" class="form-label">Severity</label>
                    <select class="form-select" id="severity" name="severity">
                        <option value="">All Severities</option>
                        <option value="critical" <?php echo $filters['severity'] === 'critical' ? 'selected' : ''; ?>>Critical</option>
                        <option value="high" <?php echo $filters['severity'] === 'high' ? 'selected' : ''; ?>>High</option>
                        <option value="medium" <?php echo $filters['severity'] === 'medium' ? 'selected' : ''; ?>>Medium</option>
                        <option value="low" <?php echo $filters['severity'] === 'low' ? 'selected' : ''; ?>>Low</option>
                    </select>
                </div>
                
                <div class="col-md-3">
                    <label for="status" class="form-label">Status</label>
                    <select class="form-select" id="status" name="status">
                        <option value="">All Statuses</option>
                        <option value="active" <?php echo $filters['status'] === 'active' ? 'selected' : ''; ?>>Active</option>
                        <option value="resolved" <?php echo $filters['status'] === 'resolved' ? 'selected' : ''; ?>>Resolved</option>
                        <option value="closed" <?php echo $filters['status'] === 'closed' ? 'selected' : ''; ?>>Closed</option>
                    </select>
                </div>
                
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="fas fa-filter"></i> Filter
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Incidents Grid -->
    <div class="container py-5">
        <?php if (empty($incidents)): ?>
            <div class="text-center py-5">
                <div class="display-1 text-muted mb-3">
                    <i class="fas fa-search"></i>
                </div>
                <h3>No incidents found</h3>
                <p class="text-muted">Try adjusting your search criteria or check back later.</p>
                <a href="incidents.php" class="btn btn-primary">Clear Filters</a>
            </div>
        <?php else: ?>
            <div class="row g-4">
                <?php foreach ($incidents as $inc): ?>
                <div class="col-md-6 col-lg-4">
                    <div class="card h-100 incident-card">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start mb-3">
                                <h5 class="card-title"><?php echo htmlspecialchars($inc['title']); ?></h5>
                                <div>
                                    <span class="badge urgency-<?php echo $inc['severity']; ?> mb-1">
                                        <?php echo ucfirst($inc['severity']); ?>
                                    </span>
                                    <br>
                                    <span class="badge status-<?php echo $inc['status']; ?>">
                                        <?php echo ucfirst($inc['status']); ?>
                                    </span>
                                </div>
                            </div>
                            
                            <p class="card-text text-muted">
                                <?php echo htmlspecialchars(substr($inc['description'], 0, 120)) . '...'; ?>
                            </p>
                            
                            <div class="mb-3">
                                <small class="text-muted">
                                    <i class="fas fa-map-marker-alt"></i> 
                                    <?php echo htmlspecialchars($inc['location_address']); ?>
                                </small>
                            </div>
                            
                            <div class="mb-3">
                                <small class="text-muted">
                                    <i class="fas fa-clock"></i> 
                                    <?php echo date('M j, Y g:i A', strtotime($inc['created_at'])); ?>
                                </small>
                            </div>
                            
                            <?php if ($inc['created_by_name']): ?>
                            <div class="mb-3">
                                <small class="text-muted">
                                    <i class="fas fa-user"></i> 
                                    Reported by <?php echo htmlspecialchars($inc['created_by_name']); ?>
                                </small>
                            </div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="card-footer bg-transparent">
                            <div class="d-flex justify-content-between align-items-center">
                                <a href="incident-detail.php?id=<?php echo $inc['id']; ?>" class="btn btn-outline-primary btn-sm">
                                    <i class="fas fa-eye"></i> View Details
                                </a>
                                
                                <?php if ($inc['status'] === 'active'): ?>
                                <div class="btn-group" role="group">
                                    <a href="request-aid.php?incident_id=<?php echo $inc['id']; ?>" 
                                       class="btn btn-danger btn-sm" title="Request Help">
                                        <i class="fas fa-hand-paper"></i>
                                    </a>
                                    <a href="offer-resource.php?incident_id=<?php echo $inc['id']; ?>" 
                                       class="btn btn-success btn-sm" title="Offer Help">
                                        <i class="fas fa-hands-helping"></i>
                                    </a>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <!-- Pagination -->
            <nav aria-label="Incidents pagination" class="mt-5">
                <ul class="pagination justify-content-center">
                    <?php if ($page > 1): ?>
                    <li class="page-item">
                        <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page - 1])); ?>">
                            <i class="fas fa-chevron-left"></i> Previous
                        </a>
                    </li>
                    <?php endif; ?>
                    
                    <?php for ($i = max(1, $page - 2); $i <= min($page + 2, $page + 5); $i++): ?>
                    <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                        <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $i])); ?>">
                            <?php echo $i; ?>
                        </a>
                    </li>
                    <?php endfor; ?>
                    
                    <li class="page-item">
                        <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page + 1])); ?>">
                            Next <i class="fas fa-chevron-right"></i>
                        </a>
                    </li>
                </ul>
            </nav>
        <?php endif; ?>
    </div>

    <!-- Quick Actions -->
    <div class="bg-light py-5">
        <div class="container">
            <div class="row text-center">
                <div class="col-12 mb-4">
                    <h3>How You Can Help</h3>
                    <p class="text-muted">Take action to support those affected by these incidents</p>
                </div>
            </div>
            
            <div class="row g-3">
                <div class="col-md-3 col-sm-6">
                    <a href="request-aid.php" class="btn btn-danger w-100 py-3">
                        <i class="fas fa-hand-paper d-block mb-2" style="font-size: 2rem;"></i>
                        Request Aid
                    </a>
                </div>
                <div class="col-md-3 col-sm-6">
                    <a href="offer-resource.php" class="btn btn-success w-100 py-3">
                        <i class="fas fa-hands-helping d-block mb-2" style="font-size: 2rem;"></i>
                        Offer Resources
                    </a>
                </div>
                <div class="col-md-3 col-sm-6">
                    <a href="donate.php" class="btn btn-warning w-100 py-3">
                        <i class="fas fa-heart d-block mb-2" style="font-size: 2rem;"></i>
                        Donate Now
                    </a>
                </div>
                <div class="col-md-3 col-sm-6">
                    <a href="report-incident.php" class="btn btn-info w-100 py-3">
                        <i class="fas fa-exclamation-triangle d-block mb-2" style="font-size: 2rem;"></i>
                        Report Incident
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div class="row">
                <div class="col-lg-4 mb-4">
                    <h5><i class="fas fa-hands-helping"></i> <?php echo SITE_NAME; ?></h5>
                    <p>Connecting communities during disasters and emergencies.</p>
                </div>
                <div class="col-lg-4 mb-4">
                    <h5>Emergency Contacts</h5>
                    <p><i class="fas fa-phone"></i> Emergency: 112</p>
                    <p><i class="fas fa-envelope"></i> <?php echo SITE_EMAIL; ?></p>
                </div>
                <div class="col-lg-4 mb-4">
                    <h5>Quick Links</h5>
                    <ul class="list-unstyled">
                        <li><a href="request-aid.php">Request Aid</a></li>
                        <li><a href="offer-resource.php">Offer Help</a></li>
                        <li><a href="donate.php">Donate</a></li>
                    </ul>
                </div>
            </div>
            <hr class="my-4">
            <div class="text-center">
                <p>&copy; <?php echo date('Y'); ?> <?php echo SITE_NAME; ?>. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // Auto-submit form on filter change
        document.querySelectorAll('#severity, #status').forEach(select => {
            select.addEventListener('change', function() {
                this.form.submit();
            });
        });

        // Add loading state to buttons
        document.querySelectorAll('.btn').forEach(btn => {
            btn.addEventListener('click', function() {
                if (this.type === 'submit') {
                    this.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Loading...';
                }
            });
        });
    </script>
</body>
</html>
