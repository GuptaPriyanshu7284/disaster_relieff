<?php
require_once 'config/config.php';
require_once 'config/database.php';

// Simple Resource model for listing
class ResourceListing {
    private $conn;
    private $table_name = "resources";

    public function __construct($db) {
        $this->conn = $db;
    }

    public function getAll($limit = 20, $offset = 0, $filters = []) {
        $where_conditions = [];
        $params = [];

        if (!empty($filters['type'])) {
            $where_conditions[] = "r.type = :type";
            $params[':type'] = $filters['type'];
        }

        if (!empty($filters['status'])) {
            $where_conditions[] = "r.status = :status";
            $params[':status'] = $filters['status'];
        }

        if (!empty($filters['search'])) {
            $where_conditions[] = "(r.title LIKE :search OR r.description LIKE :search OR r.location_address LIKE :search)";
            $params[':search'] = '%' . $filters['search'] . '%';
        }

        $where_clause = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

        $query = "SELECT r.*, u.name as created_by_name, i.title as incident_title
                  FROM " . $this->table_name . " r
                  LEFT JOIN users u ON r.created_by = u.id
                  LEFT JOIN incidents i ON r.incident_id = i.id
                  " . $where_clause . "
                  ORDER BY r.created_at DESC
                  LIMIT :limit OFFSET :offset";

        $stmt = $this->conn->prepare($query);
        
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        
        $stmt->bindParam(":limit", $limit, PDO::PARAM_INT);
        $stmt->bindParam(":offset", $offset, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

$database = new Database();
$db = $database->getConnection();
$resource_listing = new ResourceListing($db);

// Get filters
$filters = [
    'type' => $_GET['type'] ?? '',
    'status' => $_GET['status'] ?? '',
    'search' => $_GET['search'] ?? ''
];

// Pagination
$page = max(1, intval($_GET['page'] ?? 1));
$limit = 12;
$offset = ($page - 1) * $limit;

// Get resources
$resources = $resource_listing->getAll($limit, $offset, $filters);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Available Resources - <?php echo SITE_NAME; ?></title>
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
                        <a class="nav-link active" href="resources.php">Resources</a>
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
    <div class="bg-success text-white py-5">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h1 class="display-5 fw-bold mb-3">Available Resources</h1>
                    <p class="lead mb-0">Find help and resources offered by the community during emergencies</p>
                </div>
                <div class="col-md-4 text-md-end">
                    <a href="offer-resource.php" class="btn btn-light btn-lg">
                        <i class="fas fa-plus"></i> Offer Help
                    </a>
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
                               placeholder="Search resources...">
                    </div>
                </div>
                
                <div class="col-md-3">
                    <label for="type" class="form-label">Resource Type</label>
                    <select class="form-select" id="type" name="type">
                        <option value="">All Types</option>
                        <option value="shelter" <?php echo $filters['type'] === 'shelter' ? 'selected' : ''; ?>>Shelter</option>
                        <option value="food" <?php echo $filters['type'] === 'food' ? 'selected' : ''; ?>>Food & Water</option>
                        <option value="medical" <?php echo $filters['type'] === 'medical' ? 'selected' : ''; ?>>Medical</option>
                        <option value="transportation" <?php echo $filters['type'] === 'transportation' ? 'selected' : ''; ?>>Transportation</option>
                        <option value="volunteer" <?php echo $filters['type'] === 'volunteer' ? 'selected' : ''; ?>>Volunteer</option>
                    </select>
                </div>
                
                <div class="col-md-3">
                    <label for="status" class="form-label">Availability</label>
                    <select class="form-select" id="status" name="status">
                        <option value="">All Status</option>
                        <option value="available" <?php echo $filters['status'] === 'available' ? 'selected' : ''; ?>>Available</option>
                        <option value="limited" <?php echo $filters['status'] === 'limited' ? 'selected' : ''; ?>>Limited</option>
                        <option value="unavailable" <?php echo $filters['status'] === 'unavailable' ? 'selected' : ''; ?>>Unavailable</option>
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

    <!-- Resources Grid -->
    <div class="container py-5">
        <?php if (empty($resources)): ?>
            <div class="text-center py-5">
                <div class="display-1 text-muted mb-3">
                    <i class="fas fa-search"></i>
                </div>
                <h3>No resources found</h3>
                <p class="text-muted">Try adjusting your search criteria or check back later.</p>
                <div class="mt-4">
                    <a href="resources.php" class="btn btn-primary me-2">Clear Filters</a>
                    <a href="offer-resource.php" class="btn btn-success">Offer Help</a>
                </div>
            </div>
        <?php else: ?>
            <div class="row g-4">
                <?php foreach ($resources as $resource): ?>
                <div class="col-md-6 col-lg-4">
                    <div class="card h-100 resource-card">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start mb-3">
                                <h5 class="card-title"><?php echo htmlspecialchars($resource['title']); ?></h5>
                                <div>
                                    <span class="badge bg-secondary mb-1">
                                        <i class="fas fa-<?php 
                                            echo $resource['type'] === 'shelter' ? 'home' : 
                                                ($resource['type'] === 'food' ? 'utensils' : 
                                                ($resource['type'] === 'medical' ? 'heartbeat' : 
                                                ($resource['type'] === 'transportation' ? 'truck' : 'hands-helping'))); 
                                        ?>"></i>
                                        <?php echo ucfirst($resource['type']); ?>
                                    </span>
                                    <br>
                                    <span class="badge status-<?php echo $resource['status']; ?>">
                                        <?php echo ucfirst($resource['status']); ?>
                                    </span>
                                </div>
                            </div>
                            
                            <p class="card-text text-muted">
                                <?php echo htmlspecialchars(substr($resource['description'], 0, 120)) . '...'; ?>
                            </p>
                            
                            <div class="mb-3">
                                <small class="text-muted">
                                    <i class="fas fa-map-marker-alt"></i> 
                                    <?php echo htmlspecialchars($resource['location_address']); ?>
                                </small>
                            </div>
                            
                            <?php if ($resource['quantity_available'] > 0): ?>
                            <div class="mb-3">
                                <small class="text-success">
                                    <i class="fas fa-check-circle"></i> 
                                    Available for <?php echo $resource['quantity_available']; ?> people/items
                                </small>
                            </div>
                            <?php endif; ?>
                            
                            <div class="mb-3">
                                <small class="text-muted">
                                    <i class="fas fa-clock"></i> 
                                    <?php echo date('M j, Y g:i A', strtotime($resource['created_at'])); ?>
                                </small>
                            </div>
                            
                            <?php if ($resource['created_by_name']): ?>
                            <div class="mb-3">
                                <small class="text-muted">
                                    <i class="fas fa-user"></i> 
                                    Offered by <?php echo htmlspecialchars($resource['created_by_name']); ?>
                                </small>
                            </div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="card-footer bg-transparent">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <?php if ($resource['contact_phone']): ?>
                                    <a href="tel:<?php echo htmlspecialchars($resource['contact_phone']); ?>" 
                                       class="btn btn-success btn-sm me-1" title="Call">
                                        <i class="fas fa-phone"></i>
                                    </a>
                                    <?php endif; ?>
                                    
                                    <?php if ($resource['contact_email']): ?>
                                    <a href="mailto:<?php echo htmlspecialchars($resource['contact_email']); ?>" 
                                       class="btn btn-primary btn-sm" title="Email">
                                        <i class="fas fa-envelope"></i>
                                    </a>
                                    <?php endif; ?>
                                </div>
                                
                                <button class="btn btn-outline-primary btn-sm" 
                                        onclick="viewResource(<?php echo $resource['id']; ?>)">
                                    <i class="fas fa-eye"></i> Details
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <!-- Pagination -->
            <nav aria-label="Resources pagination" class="mt-5">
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
                    <h3>Get Involved</h3>
                    <p class="text-muted">Help your community during emergencies</p>
                </div>
            </div>
            
            <div class="row g-3">
                <div class="col-md-4">
                    <a href="offer-resource.php" class="btn btn-success w-100 py-3">
                        <i class="fas fa-hands-helping d-block mb-2" style="font-size: 2rem;"></i>
                        Offer Resources
                    </a>
                </div>
                <div class="col-md-4">
                    <a href="request-aid.php" class="btn btn-danger w-100 py-3">
                        <i class="fas fa-hand-paper d-block mb-2" style="font-size: 2rem;"></i>
                        Request Aid
                    </a>
                </div>
                <div class="col-md-4">
                    <a href="donate.php" class="btn btn-warning w-100 py-3">
                        <i class="fas fa-heart d-block mb-2" style="font-size: 2rem;"></i>
                        Donate Now
                    </a>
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
        // Auto-submit form on filter change
        document.querySelectorAll('#type, #status').forEach(select => {
            select.addEventListener('change', function() {
                this.form.submit();
            });
        });

        function viewResource(resourceId) {
            // Simple alert for now - in a real app, you'd show a modal with full details
            alert('Resource details would be shown here. Contact information is available in the card.');
        }
    </script>
</body>
</html>
