<?php
require_once 'config/config.php';
require_once 'config/database.php';
require_once 'models/Request.php';
require_once 'models/Incident.php';

// Redirect to login if not authenticated
if (!isLoggedIn()) {
    redirect('auth/login.php?redirect=' . urlencode($_SERVER['REQUEST_URI']));
}

$database = new Database();
$db = $database->getConnection();
$request_model = new Request($db);
$incident_model = new Incident($db);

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
        $quantity_needed = intval($_POST['quantity_needed'] ?? 1);
        $urgency = sanitizeInput($_POST['urgency'] ?? 'medium');
        $location_address = sanitizeInput($_POST['location_address'] ?? '');
        $location_lat = floatval($_POST['location_lat'] ?? 0);
        $location_lng = floatval($_POST['location_lng'] ?? 0);
        $incident_id = $_POST['incident_id'] ?? null;

        // Validation
        if (empty($title) || empty($resource_type) || empty($description) || empty($location_address)) {
            $error = 'Please fill in all required fields.';
        } else {
            $request_model->user_id = $_SESSION['user_id'];
            $request_model->incident_id = $incident_id ?: null;
            $request_model->resource_type = $resource_type;
            $request_model->title = $title;
            $request_model->description = $description;
            $request_model->quantity_needed = $quantity_needed;
            $request_model->urgency = $urgency;
            $request_model->location_lat = $location_lat;
            $request_model->location_lng = $location_lng;
            $request_model->location_address = $location_address;
            $request_model->expires_at = date('Y-m-d H:i:s', strtotime('+7 days'));

            if ($request_model->create()) {
                $success = 'Your aid request has been submitted successfully! Request ID: #' . $request_model->id;
                
                // Clear form data
                $_POST = [];
            } else {
                $error = 'Failed to submit request. Please try again.';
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
    <title>Request Aid - <?php echo SITE_NAME; ?></title>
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
    <div class="bg-danger text-white py-5">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h1 class="display-5 fw-bold mb-3">
                        <i class="fas fa-hand-paper"></i> Request Aid
                    </h1>
                    <p class="lead mb-0">Submit a request for emergency assistance</p>
                </div>
                <div class="col-md-4 text-md-end">
                    <div class="bg-white bg-opacity-20 rounded p-3">
                        <div class="h5 mb-1">Emergency Hotline</div>
                        <div class="h3 mb-0">112</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Request Form -->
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
                                    <a href="dashboard.php" class="btn btn-success me-2">View My Requests</a>
                                    <a href="request-aid.php" class="btn btn-outline-success">Submit Another Request</a>
                                </div>
                            </div>
                        <?php endif; ?>

                        <form method="POST" action="" id="requestForm">
                            <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                            <input type="hidden" name="location_lat" id="location_lat">
                            <input type="hidden" name="location_lng" id="location_lng">
                            
                            <div class="row">
                                <div class="col-md-8 mb-3">
                                    <label for="title" class="form-label">Request Title *</label>
                                    <input type="text" class="form-control" id="title" name="title" 
                                           value="<?php echo htmlspecialchars($_POST['title'] ?? ''); ?>" 
                                           placeholder="Brief description of what you need" required>
                                </div>
                                
                                <div class="col-md-4 mb-3">
                                    <label for="resource_type" class="form-label">Type of Aid *</label>
                                    <select class="form-select" id="resource_type" name="resource_type" required>
                                        <option value="">Select type</option>
                                        <option value="shelter" <?php echo ($_POST['resource_type'] ?? '') === 'shelter' ? 'selected' : ''; ?>>
                                            <i class="fas fa-home"></i> Shelter
                                        </option>
                                        <option value="food" <?php echo ($_POST['resource_type'] ?? '') === 'food' ? 'selected' : ''; ?>>
                                            <i class="fas fa-utensils"></i> Food & Water
                                        </option>
                                        <option value="medical" <?php echo ($_POST['resource_type'] ?? '') === 'medical' ? 'selected' : ''; ?>>
                                            <i class="fas fa-heartbeat"></i> Medical Aid
                                        </option>
                                        <option value="transportation" <?php echo ($_POST['resource_type'] ?? '') === 'transportation' ? 'selected' : ''; ?>>
                                            <i class="fas fa-truck"></i> Transportation
                                        </option>
                                        <option value="volunteer" <?php echo ($_POST['resource_type'] ?? '') === 'volunteer' ? 'selected' : ''; ?>>
                                            <i class="fas fa-hands-helping"></i> Volunteer Help
                                        </option>
                                    </select>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label for="description" class="form-label">Detailed Description *</label>
                                <textarea class="form-control" id="description" name="description" rows="4" 
                                          placeholder="Provide detailed information about your situation and specific needs..." required><?php echo htmlspecialchars($_POST['description'] ?? ''); ?></textarea>
                            </div>

                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="quantity_needed" class="form-label">Quantity/Number of People</label>
                                    <input type="number" class="form-control" id="quantity_needed" name="quantity_needed" 
                                           value="<?php echo htmlspecialchars($_POST['quantity_needed'] ?? '1'); ?>" min="1" max="1000">
                                    <div class="form-text">Number of people affected or items needed</div>
                                </div>
                                
                                <div class="col-md-6 mb-3">
                                    <label for="urgency" class="form-label">Urgency Level *</label>
                                    <select class="form-select" id="urgency" name="urgency" required>
                                        <option value="low" <?php echo ($_POST['urgency'] ?? '') === 'low' ? 'selected' : ''; ?>>
                                            Low - Can wait a few days
                                        </option>
                                        <option value="medium" <?php echo ($_POST['urgency'] ?? 'medium') === 'medium' ? 'selected' : ''; ?>>
                                            Medium - Needed within 24 hours
                                        </option>
                                        <option value="high" <?php echo ($_POST['urgency'] ?? '') === 'high' ? 'selected' : ''; ?>>
                                            High - Needed within a few hours
                                        </option>
                                        <option value="critical" <?php echo ($_POST['urgency'] ?? '') === 'critical' ? 'selected' : ''; ?>>
                                            Critical - Life-threatening emergency
                                        </option>
                                    </select>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label for="location_address" class="form-label">Location *</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fas fa-map-marker-alt"></i></span>
                                    <input type="text" class="form-control" id="location_address" name="location_address" 
                                           value="<?php echo htmlspecialchars($_POST['location_address'] ?? ''); ?>" 
                                           placeholder="Enter your current address or location" required>
                                    <button type="button" class="btn btn-outline-secondary" id="getCurrentLocation">
                                        <i class="fas fa-crosshairs"></i> Use Current Location
                                    </button>
                                </div>
                                <div class="form-text">Provide the exact location where help is needed</div>
                            </div>

                            <?php if (!empty($active_incidents)): ?>
                            <div class="mb-3">
                                <label for="incident_id" class="form-label">Related Incident (Optional)</label>
                                <select class="form-select" id="incident_id" name="incident_id">
                                    <option value="">Not related to a specific incident</option>
                                    <?php foreach ($active_incidents as $inc): ?>
                                    <option value="<?php echo $inc['id']; ?>" 
                                            <?php echo ($incident_id == $inc['id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($inc['title']) . ' - ' . ucfirst($inc['severity']); ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                                <div class="form-text">Link your request to an existing incident if applicable</div>
                            </div>
                            <?php endif; ?>

                            <div class="mb-4">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="emergency_consent" required>
                                    <label class="form-check-label" for="emergency_consent">
                                        I understand this is for emergency situations and confirm that the information provided is accurate. 
                                        I consent to being contacted by emergency responders and volunteers.
                                    </label>
                                </div>
                            </div>

                            <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                                <a href="index.php" class="btn btn-outline-secondary me-md-2">Cancel</a>
                                <button type="submit" class="btn btn-danger btn-lg">
                                    <i class="fas fa-paper-plane"></i> Submit Request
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
                                <h6 class="card-title"><i class="fas fa-info-circle text-info"></i> What happens next?</h6>
                                <ul class="list-unstyled mb-0">
                                    <li><i class="fas fa-check text-success"></i> Your request is reviewed by our team</li>
                                    <li><i class="fas fa-check text-success"></i> We match you with available resources</li>
                                    <li><i class="fas fa-check text-success"></i> You'll receive updates via SMS/email</li>
                                    <li><i class="fas fa-check text-success"></i> Help is dispatched to your location</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-6">
                        <div class="card bg-light">
                            <div class="card-body">
                                <h6 class="card-title"><i class="fas fa-phone text-danger"></i> Emergency Contacts</h6>
                                <ul class="list-unstyled mb-0">
                                    <li><strong>Emergency Services:</strong> 112</li>
                                    <li><strong>Fire Department:</strong> 101</li>
                                    <li><strong>Police:</strong> 100</li>
                                    <li><strong>Medical Emergency:</strong> 108</li>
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
        document.getElementById('requestForm').addEventListener('submit', function(e) {
            const urgency = document.getElementById('urgency').value;
            const resourceType = document.getElementById('resource_type').value;
            
            if (urgency === 'critical') {
                if (!confirm('You have selected CRITICAL urgency. This should only be used for life-threatening emergencies. Are you sure?')) {
                    e.preventDefault();
                    return;
                }
            }
            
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
                    'shelter': 'Need emergency shelter',
                    'food': 'Need food and water',
                    'medical': 'Need medical assistance',
                    'transportation': 'Need transportation help',
                    'volunteer': 'Need volunteer assistance'
                };
                
                if (suggestions[resourceType]) {
                    titleField.value = suggestions[resourceType];
                }
            }
        });
    </script>
</body>
</html>
