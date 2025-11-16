<?php
require_once 'config/config.php';
require_once 'config/database.php';
require_once 'models/Incident.php';
require_once 'models/Request.php';

// Get recent incidents and stats
$database = new Database();
$db = $database->getConnection();

$incident = new Incident($db);
$request = new Request($db);

$active_incidents = $incident->getActiveIncidents();
$incident_stats = $incident->getIncidentStats();
$request_stats = $request->getRequestStats();

// Check for critical incidents
$has_critical = false;
foreach ($active_incidents as $inc) {
    if ($inc['severity'] === 'critical') {
        $has_critical = true;
        break;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo SITE_NAME; ?> - Emergency Disaster Relief Platform</title>
    <meta name="description" content="Connect those in need with those who can help during disasters and emergencies.">
    
    <!-- Bootstrap CSS -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <!-- Custom CSS -->
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-light bg-white fixed-top">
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
                    <li class="nav-item">
                        <a class="nav-link" href="#about">About</a>
                    </li>
                </ul>
                
                <ul class="navbar-nav">
                    <?php if (isLoggedIn()): ?>
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown">
                                <i class="fas fa-user"></i> <?php echo $_SESSION['user_name']; ?>
                            </a>
                            <ul class="dropdown-menu">
                                <li><a class="dropdown-item" href="dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                                <li><a class="dropdown-item" href="profile.php"><i class="fas fa-user-edit"></i> Profile</a></li>
                                <?php if (isAdmin()): ?>
                                    <li><hr class="dropdown-divider"></li>
                                    <li><a class="dropdown-item" href="admin/dashboard.php"><i class="fas fa-cog"></i> Admin Panel</a></li>
                                <?php endif; ?>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item" href="auth/logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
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

    <!-- Status Banner -->
    <?php if ($has_critical): ?>
    <div class="status-banner critical">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <i class="fas fa-exclamation-triangle"></i>
                    <strong>CRITICAL ALERT:</strong> Active critical incidents require immediate attention.
                </div>
                <div class="col-md-4 text-md-end">
                    <a href="incidents.php" class="btn btn-light btn-sm">View Incidents</a>
                </div>
            </div>
        </div>
    </div>
    <?php elseif (count($active_incidents) > 0): ?>
    <div class="status-banner">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <i class="fas fa-info-circle"></i>
                    <strong><?php echo count($active_incidents); ?> active incident(s)</strong> - Help is needed in your area.
                </div>
                <div class="col-md-4 text-md-end">
                    <a href="incidents.php" class="btn btn-dark btn-sm">View All</a>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Hero Section -->
    <section class="hero-section">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-6 hero-content">
                    <h1 class="hero-title fade-in-up">Help When It Matters Most</h1>
                    <p class="hero-subtitle fade-in-up">
                        Connect those in need with those who can help during disasters and emergencies. 
                        Request aid, offer resources, or donate to make a difference.
                    </p>
                    <div class="hero-buttons fade-in-up">
                        <a href="request-aid.php" class="btn btn-light btn-lg me-3 mb-3">
                            <i class="fas fa-hand-paper"></i> Request Help
                        </a>
                        <a href="offer-resource.php" class="btn btn-outline-light btn-lg mb-3">
                            <i class="fas fa-hands-helping"></i> Offer Help
                        </a>
                    </div>
                </div>
                <div class="col-lg-6 text-center">
                    <div class="hero-stats">
                        <div class="row">
                            <div class="col-4">
                                <div class="stats-card bg-white text-dark">
                                    <div class="stats-number text-primary"><?php echo $incident_stats['active'] ?? 0; ?></div>
                                    <div class="stats-label">Active Incidents</div>
                                </div>
                            </div>
                            <div class="col-4">
                                <div class="stats-card bg-white text-dark">
                                    <div class="stats-number text-success"><?php echo $request_stats['delivered'] ?? 0; ?></div>
                                    <div class="stats-label">Requests Fulfilled</div>
                                </div>
                            </div>
                            <div class="col-4">
                                <div class="stats-card bg-white text-dark">
                                    <div class="stats-number text-warning"><?php echo $request_stats['pending'] ?? 0; ?></div>
                                    <div class="stats-label">Pending Requests</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Quick Actions -->
    <section class="quick-actions">
        <div class="container">
            <div class="row text-center mb-5">
                <div class="col-12">
                    <h2 class="mb-3">How Can We Help You Today?</h2>
                    <p class="text-muted">Choose from the options below to get started</p>
                </div>
            </div>
            
            <div class="row g-4">
                <div class="col-md-6 col-lg-3">
                    <div class="card action-card h-100">
                        <div class="card-body">
                            <div class="action-icon request">
                                <i class="fas fa-hand-paper"></i>
                            </div>
                            <h5 class="card-title">Request Aid</h5>
                            <p class="card-text">Need help with shelter, food, medical care, or transportation? Submit a request.</p>
                            <a href="request-aid.php" class="btn btn-danger">Request Now</a>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-6 col-lg-3">
                    <div class="card action-card h-100">
                        <div class="card-body">
                            <div class="action-icon offer">
                                <i class="fas fa-hands-helping"></i>
                            </div>
                            <h5 class="card-title">Offer Resources</h5>
                            <p class="card-text">Have resources to share? Offer shelter, supplies, or volunteer your time.</p>
                            <a href="offer-resource.php" class="btn btn-success">Offer Help</a>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-6 col-lg-3">
                    <div class="card action-card h-100">
                        <div class="card-body">
                            <div class="action-icon donate">
                                <i class="fas fa-heart"></i>
                            </div>
                            <h5 class="card-title">Donate</h5>
                            <p class="card-text">Make a financial contribution to support relief efforts and help those in need.</p>
                            <a href="donate.php" class="btn btn-warning">Donate Now</a>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-6 col-lg-3">
                    <div class="card action-card h-100">
                        <div class="card-body">
                            <div class="action-icon report">
                                <i class="fas fa-exclamation-triangle"></i>
                            </div>
                            <h5 class="card-title">Report Issue</h5>
                            <p class="card-text">Report a new incident, emergency, or problem that needs immediate attention.</p>
                            <a href="report-incident.php" class="btn btn-info">Report Now</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Active Incidents -->
    <?php if (count($active_incidents) > 0): ?>
    <section class="py-5">
        <div class="container">
            <div class="row mb-4">
                <div class="col-12">
                    <h2>Active Incidents</h2>
                    <p class="text-muted">Current emergencies that need immediate attention</p>
                </div>
            </div>
            
            <div class="row g-4">
                <?php foreach (array_slice($active_incidents, 0, 3) as $inc): ?>
                <div class="col-md-6 col-lg-4">
                    <div class="card h-100">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start mb-3">
                                <h5 class="card-title"><?php echo htmlspecialchars($inc['title']); ?></h5>
                                <span class="badge urgency-<?php echo $inc['severity']; ?>">
                                    <?php echo ucfirst($inc['severity']); ?>
                                </span>
                            </div>
                            <p class="card-text"><?php echo htmlspecialchars(substr($inc['description'], 0, 100)) . '...'; ?></p>
                            <div class="d-flex justify-content-between align-items-center">
                                <small class="text-muted">
                                    <i class="fas fa-map-marker-alt"></i> 
                                    <?php echo htmlspecialchars($inc['location_address']); ?>
                                </small>
                                <a href="incidents.php?id=<?php echo $inc['id']; ?>" class="btn btn-sm btn-outline-primary">
                                    View Details
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            
            <div class="text-center mt-4">
                <a href="incidents.php" class="btn btn-primary">View All Incidents</a>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <!-- About Section -->
    <section id="about" class="py-5 bg-light">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-6">
                    <h2 class="mb-4">About <?php echo SITE_NAME; ?></h2>
                    <p class="lead">
                        We are a comprehensive disaster relief platform that connects communities, 
                        volunteers, and organizations to provide rapid response during emergencies.
                    </p>
                    <p>
                        Our platform enables real-time coordination of resources, volunteers, and aid 
                        distribution to ensure help reaches those who need it most, when they need it most.
                    </p>
                    
                    <div class="row mt-4">
                        <div class="col-sm-6">
                            <div class="d-flex align-items-center mb-3">
                                <div class="card-icon shelter me-3">
                                    <i class="fas fa-home"></i>
                                </div>
                                <div>
                                    <h6 class="mb-0">Emergency Shelter</h6>
                                    <small class="text-muted">Safe places to stay</small>
                                </div>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="d-flex align-items-center mb-3">
                                <div class="card-icon food me-3">
                                    <i class="fas fa-utensils"></i>
                                </div>
                                <div>
                                    <h6 class="mb-0">Food Distribution</h6>
                                    <small class="text-muted">Meals and supplies</small>
                                </div>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="d-flex align-items-center mb-3">
                                <div class="card-icon medical me-3">
                                    <i class="fas fa-heartbeat"></i>
                                </div>
                                <div>
                                    <h6 class="mb-0">Medical Aid</h6>
                                    <small class="text-muted">Healthcare services</small>
                                </div>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="d-flex align-items-center mb-3">
                                <div class="card-icon transport me-3">
                                    <i class="fas fa-truck"></i>
                                </div>
                                <div>
                                    <h6 class="mb-0">Transportation</h6>
                                    <small class="text-muted">Evacuation & logistics</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-6">
                    <div class="text-center">
                        <img src="https://via.placeholder.com/500x400/dc3545/ffffff?text=Disaster+Relief+Platform" 
                             alt="Disaster Relief" class="img-fluid rounded shadow">
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Emergency Contacts -->
    <section class="py-5 bg-danger text-white">
        <div class="container">
            <div class="row text-center">
                <div class="col-12 mb-4">
                    <h2>Emergency Contacts</h2>
                    <p>In case of immediate emergency, contact these numbers</p>
                </div>
            </div>
            
            <div class="row g-4">
                <div class="col-md-3 col-sm-6">
                    <div class="text-center">
                        <div class="display-4 mb-2">
                            <i class="fas fa-phone-alt"></i>
                        </div>
                        <h5>Emergency Services</h5>
                        <h4 class="fw-bold">112</h4>
                    </div>
                </div>
                <div class="col-md-3 col-sm-6">
                    <div class="text-center">
                        <div class="display-4 mb-2">
                            <i class="fas fa-fire-extinguisher"></i>
                        </div>
                        <h5>Fire Department</h5>
                        <h4 class="fw-bold">101</h4>
                    </div>
                </div>
                <div class="col-md-3 col-sm-6">
                    <div class="text-center">
                        <div class="display-4 mb-2">
                            <i class="fas fa-shield-alt"></i>
                        </div>
                        <h5>Police</h5>
                        <h4 class="fw-bold">100</h4>
                    </div>
                </div>
                <div class="col-md-3 col-sm-6">
                    <div class="text-center">
                        <div class="display-4 mb-2">
                            <i class="fas fa-ambulance"></i>
                        </div>
                        <h5>Medical Emergency</h5>
                        <h4 class="fw-bold">108</h4>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div class="row">
                <div class="col-lg-4 mb-4">
                    <h5><i class="fas fa-hands-helping"></i> <?php echo SITE_NAME; ?></h5>
                    <p>Connecting communities during disasters and emergencies. Together, we can make a difference.</p>
                    <div class="social-links">
                        <a href="#" class="me-3"><i class="fab fa-facebook-f"></i></a>
                        <a href="#" class="me-3"><i class="fab fa-twitter"></i></a>
                        <a href="#" class="me-3"><i class="fab fa-instagram"></i></a>
                        <a href="#"><i class="fab fa-linkedin-in"></i></a>
                    </div>
                </div>
                
                <div class="col-lg-2 col-md-6 mb-4">
                    <h5>Quick Links</h5>
                    <ul class="list-unstyled">
                        <li><a href="incidents.php">Incidents</a></li>
                        <li><a href="resources.php">Resources</a></li>
                        <li><a href="request-aid.php">Request Aid</a></li>
                        <li><a href="offer-resource.php">Offer Help</a></li>
                    </ul>
                </div>
                
                <div class="col-lg-2 col-md-6 mb-4">
                    <h5>Support</h5>
                    <ul class="list-unstyled">
                        <li><a href="help.php">Help Center</a></li>
                        <li><a href="contact.php">Contact Us</a></li>
                        <li><a href="faq.php">FAQ</a></li>
                        <li><a href="report-issue.php">Report Issue</a></li>
                    </ul>
                </div>
                
                <div class="col-lg-4 mb-4">
                    <h5>Contact Information</h5>
                    <p><i class="fas fa-envelope"></i> <?php echo SITE_EMAIL; ?></p>
                    <p><i class="fas fa-phone"></i> +91-1234567890</p>
                    <p><i class="fas fa-map-marker-alt"></i> Emergency Response Center<br>New Delhi, India</p>
                </div>
            </div>
            
            <hr class="my-4">
            
            <div class="row align-items-center">
                <div class="col-md-6">
                    <p class="mb-0">&copy; <?php echo date('Y'); ?> <?php echo SITE_NAME; ?>. All rights reserved.</p>
                </div>
                <div class="col-md-6 text-md-end">
                    <a href="privacy.php" class="me-3">Privacy Policy</a>
                    <a href="terms.php">Terms of Service</a>
                </div>
            </div>
        </div>
    </footer>

    <!-- Bootstrap JS -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
    
    <!-- Custom JS -->
    <script>
        // Add smooth scrolling for anchor links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                document.querySelector(this.getAttribute('href')).scrollIntoView({
                    behavior: 'smooth'
                });
            });
        });

        // Add fade-in animation on scroll
        const observerOptions = {
            threshold: 0.1,
            rootMargin: '0px 0px -50px 0px'
        };

        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('fade-in-up');
                }
            });
        }, observerOptions);

        document.querySelectorAll('.card, .stats-card').forEach(el => {
            observer.observe(el);
        });
    </script>
</body>
</html>
