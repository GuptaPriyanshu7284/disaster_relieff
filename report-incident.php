<?php
require_once 'config/config.php';
require_once 'config/database.php';
require_once 'models/Incident.php';

// Redirect to login if not authenticated
if (!isLoggedIn()) {
    redirect('auth/login.php?redirect=' . urlencode($_SERVER['REQUEST_URI']));
}

$database = new Database();
$db = $database->getConnection();
$incident_model = new Incident($db);

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid security token. Please try again.';
    } else {
        $title = sanitizeInput($_POST['title'] ?? '');
        $description = sanitizeInput($_POST['description'] ?? '');
        $severity = sanitizeInput($_POST['severity'] ?? 'medium');
        $location_address = sanitizeInput($_POST['location_address'] ?? '');
        $location_lat = floatval($_POST['location_lat'] ?? 0);
        $location_lng = floatval($_POST['location_lng'] ?? 0);

        // Validation
        if (empty($title) || empty($description) || empty($location_address)) {
            $error = 'Please fill in all required fields.';
        } else {
            $incident_model->title = $title;
            $incident_model->description = $description;
            $incident_model->severity = $severity;
            $incident_model->status = 'active';
            $incident_model->location_lat = $location_lat;
            $incident_model->location_lng = $location_lng;
            $incident_model->location_address = $location_address;
            $incident_model->created_by = $_SESSION['user_id'];

            if ($incident_model->create()) {
                $success = 'Incident reported successfully! Incident ID: #' . $incident_model->id . '. Our team will review and respond immediately.';
                
                // Clear form data
                $_POST = [];
            } else {
                $error = 'Failed to report incident. Please try again.';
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
    <title>Report Incident - <?php echo SITE_NAME; ?></title>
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
    <div class="bg-info text-white py-5">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h1 class="display-5 fw-bold mb-3">
                        <i class="fas fa-exclamation-triangle"></i> Report Incident
                    </h1>
                    <p class="lead mb-0">Report a new emergency or disaster that requires immediate attention</p>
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

    <!-- Report Form -->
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
                                    <a href="incidents.php" class="btn btn-success me-2">View All Incidents</a>
                                    <a href="report-incident.php" class="btn btn-outline-success">Report Another</a>
                                </div>
                            </div>
                        <?php endif; ?>

                        <form method="POST" action="" id="reportForm">
                            <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                            <input type="hidden" name="location_lat" id="location_lat">
                            <input type="hidden" name="location_lng" id="location_lng">
                            
                            <div class="row">
                                <div class="col-md-8 mb-3">
                                    <label for="title" class="form-label">Incident Title *</label>
                                    <input type="text" class="form-control" id="title" name="title" 
                                           value="<?php echo htmlspecialchars($_POST['title'] ?? ''); ?>" 
                                           placeholder="Brief description of the incident" required>
                                </div>
                                
                                <div class="col-md-4 mb-3">
                                    <label for="severity" class="form-label">Severity Level *</label>
                                    <select class="form-select" id="severity" name="severity" required>
                                        <option value="low" <?php echo ($_POST['severity'] ?? '') === 'low' ? 'selected' : ''; ?>>
                                            Low - Minor issue
                                        </option>
                                        <option value="medium" <?php echo ($_POST['severity'] ?? 'medium') === 'medium' ? 'selected' : ''; ?>>
                                            Medium - Moderate concern
                                        </option>
                                        <option value="high" <?php echo ($_POST['severity'] ?? '') === 'high' ? 'selected' : ''; ?>>
                                            High - Serious situation
                                        </option>
                                        <option value="critical" <?php echo ($_POST['severity'] ?? '') === 'critical' ? 'selected' : ''; ?>>
                                            Critical - Life-threatening emergency
                                        </option>
                                    </select>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label for="description" class="form-label">Detailed Description *</label>
                                <textarea class="form-control" id="description" name="description" rows="5" 
                                          placeholder="Provide detailed information about the incident, what happened, current situation, and immediate needs..." required><?php echo htmlspecialchars($_POST['description'] ?? ''); ?></textarea>
                            </div>

                            <div class="mb-3">
                                <label for="location_address" class="form-label">Incident Location *</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="fas fa-map-marker-alt"></i></span>
                                    <input type="text" class="form-control" id="location_address" name="location_address" 
                                           value="<?php echo htmlspecialchars($_POST['location_address'] ?? ''); ?>" 
                                           placeholder="Enter the exact location of the incident" required>
                                    <button type="button" class="btn btn-outline-secondary" id="getCurrentLocation">
                                        <i class="fas fa-crosshairs"></i> Use Current Location
                                    </button>
                                </div>
                                <div class="form-text">Provide the exact location where the incident occurred</div>
                            </div>

                            <div class="mb-4">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="emergency_consent" required>
                                    <label class="form-check-label" for="emergency_consent">
                                        I confirm that this information is accurate and understand that false reporting 
                                        of emergencies may have legal consequences. I consent to being contacted by 
                                        emergency responders for verification.
                                    </label>
                                </div>
                            </div>

                            <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                                <a href="index.php" class="btn btn-outline-secondary me-md-2">Cancel</a>
                                <button type="submit" class="btn btn-info btn-lg">
                                    <i class="fas fa-paper-plane"></i> Report Incident
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Important Information -->
                <div class="row mt-4">
                    <div class="col-md-6">
                        <div class="card bg-light">
                            <div class="card-body">
                                <h6 class="card-title"><i class="fas fa-info-circle text-info"></i> What happens next?</h6>
                                <ul class="list-unstyled mb-0">
                                    <li><i class="fas fa-check text-success"></i> Your report is immediately reviewed</li>
                                    <li><i class="fas fa-check text-success"></i> Emergency services are notified if needed</li>
                                    <li><i class="fas fa-check text-success"></i> Incident is published for community response</li>
                                    <li><i class="fas fa-check text-success"></i> You'll receive updates on response efforts</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-6">
                        <div class="card bg-light">
                            <div class="card-body">
                                <h6 class="card-title"><i class="fas fa-phone text-danger"></i> For Immediate Emergencies</h6>
                                <p class="mb-2">If this is a life-threatening emergency, call these numbers immediately:</p>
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
                    alert('Unable to get your location. Please enter the address manually.');
                });
            } else {
                alert('Geolocation is not supported by this browser.');
            }
        });

        // Form validation
        document.getElementById('reportForm').addEventListener('submit', function(e) {
            const severity = document.getElementById('severity').value;
            
            if (severity === 'critical') {
                if (!confirm('You have selected CRITICAL severity. This should only be used for life-threatening emergencies. Are you sure? Consider calling 112 immediately for critical emergencies.')) {
                    e.preventDefault();
                    return;
                }
            }
            
            // Show loading state
            const submitBtn = this.querySelector('button[type="submit"]');
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Reporting...';
            submitBtn.disabled = true;
        });
    </script>
</body>
</html>
