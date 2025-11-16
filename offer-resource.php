<?php
require_once 'config/config.php';
require_once 'config/database.php';
require_once 'models/Incident.php';

// Create Resource model
class Resource {
    private $conn;
    private $table_name = "resources";

    public $id;
    public $incident_id;
    public $type;
    public $title;
    public $description;
    public $quantity_total;
    public $quantity_available;
    public $location_lat;
    public $location_lng;
    public $location_address;
    public $contact_name;
    public $contact_phone;
    public $contact_email;
    public $status;
    public $created_by;

    public function __construct($db) {
        $this->conn = $db;
    }

    public function create() {
        $query = "INSERT INTO " . $this->table_name . " 
                  SET incident_id=:incident_id, type=:type, title=:title, description=:description,
                      quantity_total=:quantity_total, quantity_available=:quantity_available,
                      location_lat=:location_lat, location_lng=:location_lng, location_address=:location_address,
                      contact_name=:contact_name, contact_phone=:contact_phone, contact_email=:contact_email,
                      status=:status, created_by=:created_by";

        $stmt = $this->conn->prepare($query);

        $this->title = htmlspecialchars(strip_tags($this->title));
        $this->description = htmlspecialchars(strip_tags($this->description));
        $this->type = htmlspecialchars(strip_tags($this->type));
        $this->location_address = htmlspecialchars(strip_tags($this->location_address));
        $this->contact_name = htmlspecialchars(strip_tags($this->contact_name));
        $this->contact_phone = htmlspecialchars(strip_tags($this->contact_phone));
        $this->contact_email = htmlspecialchars(strip_tags($this->contact_email));
        $this->status = htmlspecialchars(strip_tags($this->status));

        $stmt->bindParam(":incident_id", $this->incident_id);
        $stmt->bindParam(":type", $this->type);
        $stmt->bindParam(":title", $this->title);
        $stmt->bindParam(":description", $this->description);
        $stmt->bindParam(":quantity_total", $this->quantity_total);
        $stmt->bindParam(":quantity_available", $this->quantity_available);
        $stmt->bindParam(":location_lat", $this->location_lat);
        $stmt->bindParam(":location_lng", $this->location_lng);
        $stmt->bindParam(":location_address", $this->location_address);
        $stmt->bindParam(":contact_name", $this->contact_name);
        $stmt->bindParam(":contact_phone", $this->contact_phone);
        $stmt->bindParam(":contact_email", $this->contact_email);
        $stmt->bindParam(":status", $this->status);
        $stmt->bindParam(":created_by", $this->created_by);

        if($stmt->execute()) {
            $this->id = $this->conn->lastInsertId();
            return true;
        }
        return false;
    }
}

// Redirect to login if not authenticated
if (!isLoggedIn()) {
    redirect('auth/login.php?redirect=' . urlencode($_SERVER['REQUEST_URI']));
}

$database = new Database();
$db = $database->getConnection();
$incident_model = new Incident($db);
$resource_model = new Resource($db);

$error = '';
$success = '';
$incident_id = $_GET['incident_id'] ?? '';

// Get active incidents for dropdown
$active_incidents = $incident_model->getActiveIncidents();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid security token. Please try again.';
    } else {
        $title = sanitizeInput($_POST['title'] ?? '');
        $resource_type = sanitizeInput($_POST['resource_type'] ?? '');
        $description = sanitizeInput($_POST['description'] ?? '');
        $quantity_total = intval($_POST['quantity_total'] ?? 1);
        $location_address = sanitizeInput($_POST['location_address'] ?? '');
        $location_lat = floatval($_POST['location_lat'] ?? 0);
        $location_lng = floatval($_POST['location_lng'] ?? 0);
        $contact_name = sanitizeInput($_POST['contact_name'] ?? '');
        $contact_phone = sanitizeInput($_POST['contact_phone'] ?? '');
        $contact_email = sanitizeInput($_POST['contact_email'] ?? '');
        $incident_id = $_POST['incident_id'] ?? null;

        // Validation
        if (empty($title) || empty($resource_type) || empty($description) || empty($location_address) || empty($contact_name)) {
            $error = 'Please fill in all required fields.';
        } else {
            $resource_model->incident_id = $incident_id ?: null;
            $resource_model->type = $resource_type;
            $resource_model->title = $title;
            $resource_model->description = $description;
            $resource_model->quantity_total = $quantity_total;
            $resource_model->quantity_available = $quantity_total;
            $resource_model->location_lat = $location_lat;
            $resource_model->location_lng = $location_lng;
            $resource_model->location_address = $location_address;
            $resource_model->contact_name = $contact_name;
            $resource_model->contact_phone = $contact_phone;
            $resource_model->contact_email = $contact_email;
            $resource_model->status = 'available';
            $resource_model->created_by = $_SESSION['user_id'];

            if ($resource_model->create()) {
                $success = 'Your resource offer has been submitted successfully! Resource ID: #' . $resource_model->id . '. Thank you for helping those in need.';
                
                // Clear form data
                $_POST = [];
            } else {
                $error = 'Failed to submit resource offer. Please try again.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Offer Help - <?php echo SITE_NAME; ?></title>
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
                            <li><a class="dropdown-item" href="dashboard.php">Dashboard</a></li>
                            <li><a class="dropdown-item" href="profile.php">Profile</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="auth/logout.php">Logout</a></li>
                        </ul>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Header -->
    <div class="bg-success text-white py-5">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h1 class="display-5 fw-bold mb-3">
                        <i class="fas fa-hands-helping"></i> Offer Help
                    </h1>
                    <p class="lead mb-0">Share your resources and help those in need during emergencies</p>
                </div>
                <div class="col-md-4 text-md-end">
                    <div class="bg-white bg-opacity-20 rounded p-3">
                        <div class="h5 mb-1">Every contribution</div>
                        <div class="h6 mb-0">makes a difference</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Offer Form -->
    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="card shadow">
                    <div class="card-body p-4">
                        <?php if ($error): ?>
                            <div class="alert alert-danger" role="alert">
                                <i class="fas fa-exclamation-triangle"></i> <?php echo $error; ?>
                            </div>
                        <?php endif; ?>

                        <?php if ($success): ?>
                            <div class="alert alert-success" role="alert">
                                <i class="fas fa-check-circle"></i> <?php echo $success; ?>
                                <div class="mt-3">
                                    <a href="resources.php" class="btn btn-success me-2">View All Resources</a>
                                    <a href="offer-resource.php" class="btn btn-outline-success">Offer More Help</a>
                                </div>
                            </div>
                        <?php endif; ?>

                        <form method="POST" action="" id="offerForm">
                            <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                            <input type="hidden" name="location_lat" id="location_lat">
                            <input type="hidden" name="location_lng" id="location_lng">
                            
                            <div class="row">
                                <div class="col-md-8 mb-3">
                                    <label for="title" class="form-label">Resource Title *</label>
                                    <input type="text" class="form-control" id="title" name="title" 
                                           value="<?php echo htmlspecialchars($_POST['title'] ?? ''); ?>" 
                                           placeholder="Brief description of what you're offering" required>
                                </div>
                                
                                <div class="col-md-4 mb-3">
                                    <label for="resource_type" class="form-label">Type of Resource *</label>
                                    <select class="form-select" id="resource_type" name="resource_type" required>
                                        <option value="">Select type</option>
                                        <option value="shelter" <?php echo ($_POST['resource_type'] ?? '') === 'shelter' ? 'selected' : ''; ?>>
                                            Shelter & Accommodation
                                        </option>
                                        <option value="food" <?php echo ($_POST['resource_type'] ?? '') === 'food' ? 'selected' : ''; ?>>
                                            Food & Water
                                        </option>
                                        <option value="medical" <?php echo ($_POST['resource_type'] ?? '') === 'medical' ? 'selected' : ''; ?>>
                                            Medical Supplies
                                        </option>
                                        <option value="transportation" <?php echo ($_POST['resource_type'] ?? '') === 'transportation' ? 'selected' : ''; ?>>
                                            Transportation
                                        </option>
                                        <option value="volunteer" <?php echo ($_POST['resource_type'] ?? '') === 'volunteer' ? 'selected' : ''; ?>>
                                            Volunteer Services
                                        </option>
                                    </select>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label for="description" class="form-label">Detailed Description *</label>
                                <textarea class="form-control" id="description" name="description" rows="4" 
                                          placeholder="Provide detailed information about what you're offering, availability, conditions, etc..." required><?php echo htmlspecialchars($_POST['description'] ?? ''); ?></textarea>
                            </div>

                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="quantity_total" class="form-label">Quantity/Capacity</label>
                                    <input type="number" class="form-control" id="quantity_total" name="quantity_total" 
                                           value="<?php echo htmlspecialchars($_POST['quantity_total'] ?? '1'); ?>" min="1" max="10000">
                                    <div class="form-text">Number of people you can help or items available</div>
                                </div>
                                
                                <div class="col-md-6 mb-3">
                                    <label for="incident_id" class="form-label">For Specific Incident (Optional)</label>
                                    <select class="form-select" id="incident_id" name="incident_id">
                                        <option value="">General help (any incident)</option>
                                        <?php foreach ($active_incidents as $inc): ?>
                                        <option value="<?php echo $inc['id']; ?>" 
                                                <?php echo ($incident_id == $inc['id']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($inc['title']) . ' - ' . ucfirst($inc['severity']); ?>
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label for="location_address" class="form-label">Resource Location *</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fas fa-map-marker-alt"></i></span>
                                    <input type="text" class="form-control" id="location_address" name="location_address" 
                                           value="<?php echo htmlspecialchars($_POST['location_address'] ?? ''); ?>" 
                                           placeholder="Where is this resource located or available?" required>
                                    <button type="button" class="btn btn-outline-secondary" id="getCurrentLocation">
                                        <i class="fas fa-crosshairs"></i> Use Current Location
                                    </button>
                                </div>
                                <div class="form-text">Provide the location where people can access this resource</div>
                            </div>

                            <h5 class="mb-3">Contact Information</h5>
                            
                            <div class="row">
                                <div class="col-md-4 mb-3">
                                    <label for="contact_name" class="form-label">Contact Name *</label>
                                    <input type="text" class="form-control" id="contact_name" name="contact_name" 
                                           value="<?php echo htmlspecialchars($_POST['contact_name'] ?? $_SESSION['user_name']); ?>" required>
                                </div>
                                
                                <div class="col-md-4 mb-3">
                                    <label for="contact_phone" class="form-label">Phone Number</label>
                                    <input type="tel" class="form-control" id="contact_phone" name="contact_phone" 
                                           value="<?php echo htmlspecialchars($_POST['contact_phone'] ?? ''); ?>"
                                           placeholder="Your contact number">
                                </div>
                                
                                <div class="col-md-4 mb-3">
                                    <label for="contact_email" class="form-label">Email Address</label>
                                    <input type="email" class="form-control" id="contact_email" name="contact_email" 
                                           value="<?php echo htmlspecialchars($_POST['contact_email'] ?? $_SESSION['user_email']); ?>"
                                           placeholder="Your email address">
                                </div>
                            </div>

                            <div class="mb-4">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="help_consent" required>
                                    <label class="form-check-label" for="help_consent">
                                        I confirm that this resource is genuinely available and I am committed to helping 
                                        those in need. I understand that people may contact me based on this information 
                                        and I will respond promptly.
                                    </label>
                                </div>
                            </div>

                            <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                                <a href="index.php" class="btn btn-outline-secondary me-md-2">Cancel</a>
                                <button type="submit" class="btn btn-success btn-lg">
                                    <i class="fas fa-heart"></i> Offer Help
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Help Information -->
                <div class="row mt-4">
                    <div class="col-md-6">
                        <div class="card bg-light">
                            <div class="card-body">
                                <h6 class="card-title"><i class="fas fa-info-circle text-success"></i> How it works</h6>
                                <ul class="list-unstyled mb-0">
                                    <li><i class="fas fa-check text-success"></i> Your offer is reviewed and published</li>
                                    <li><i class="fas fa-check text-success"></i> People in need can find your resource</li>
                                    <li><i class="fas fa-check text-success"></i> They will contact you directly</li>
                                    <li><i class="fas fa-check text-success"></i> You coordinate the help directly</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-6">
                        <div class="card bg-light">
                            <div class="card-body">
                                <h6 class="card-title"><i class="fas fa-heart text-success"></i> Types of Help Needed</h6>
                                <ul class="list-unstyled mb-0">
                                    <li><strong>Shelter:</strong> Temporary housing, safe spaces</li>
                                    <li><strong>Food:</strong> Meals, groceries, water</li>
                                    <li><strong>Medical:</strong> First aid, medicines, care</li>
                                    <li><strong>Transport:</strong> Evacuation, logistics</li>
                                    <li><strong>Volunteer:</strong> Your time and skills</li>
                                </ul>
                            </div>
                        </div>
                    </div>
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
        // Get current location
        document.getElementById('getCurrentLocation').addEventListener('click', function() {
            if (navigator.geolocation) {
                this.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Getting location...';
                const btn = this;
                
                navigator.geolocation.getCurrentPosition(function(position) {
                    const lat = position.coords.latitude;
                    const lng = position.coords.longitude;
                    
                    document.getElementById('location_lat').value = lat;
                    document.getElementById('location_lng').value = lng;
                    
                    // Reverse geocoding (you would need Google Maps API for this)
                    document.getElementById('location_address').value = `Lat: ${lat.toFixed(6)}, Lng: ${lng.toFixed(6)}`;
                    
                    btn.innerHTML = '<i class="fas fa-check"></i> Location Found';
                    btn.classList.remove('btn-outline-secondary');
                    btn.classList.add('btn-success');
                }, function(error) {
                    btn.innerHTML = '<i class="fas fa-exclamation-triangle"></i> Location Error';
                    btn.classList.remove('btn-outline-secondary');
                    btn.classList.add('btn-warning');
                    alert('Unable to get your location. Please enter your address manually.');
                });
            } else {
                alert('Geolocation is not supported by this browser.');
            }
        });

        // Form validation
        document.getElementById('offerForm').addEventListener('submit', function(e) {
            // Show loading state
            const submitBtn = this.querySelector('button[type="submit"]');
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Submitting...';
            submitBtn.disabled = true;
        });

        // Auto-fill title based on resource type
        document.getElementById('resource_type').addEventListener('change', function() {
            const titleField = document.getElementById('title');
            if (!titleField.value) {
                const resourceType = this.value;
                const suggestions = {
                    'shelter': 'Temporary shelter available',
                    'food': 'Food and water supplies',
                    'medical': 'Medical supplies available',
                    'transportation': 'Transportation assistance',
                    'volunteer': 'Volunteer services available'
                };
                
                if (suggestions[resourceType]) {
                    titleField.value = suggestions[resourceType];
                }
            }
        });
    </script>
</body>
</html>
