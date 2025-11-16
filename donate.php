<?php
require_once 'config/config.php';
require_once 'config/database.php';
require_once 'models/Incident.php';

$database = new Database();
$db = $database->getConnection();
$incident_model = new Incident($db);

// Get active incidents for donation targeting
$active_incidents = $incident_model->getActiveIncidents();

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Handle donation form submission
    $donor_name = sanitizeInput($_POST['donor_name'] ?? '');
    $donor_email = sanitizeInput($_POST['donor_email'] ?? '');
    $donor_phone = sanitizeInput($_POST['donor_phone'] ?? '');
    $amount = floatval($_POST['amount'] ?? 0);
    $incident_id = $_POST['incident_id'] ?? null;
    $payment_method = sanitizeInput($_POST['payment_method'] ?? '');

    if (empty($donor_name) || empty($donor_email) || $amount <= 0) {
        $error = 'Please fill in all required fields and enter a valid amount.';
    } else {
        // In a real implementation, you would integrate with payment gateway here
        $success = 'Thank you for your donation! You will be redirected to the payment gateway shortly.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Donate - <?php echo SITE_NAME; ?></title>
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
                        <a class="nav-link active" href="donate.php">Donate</a>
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
    <div class="bg-warning text-dark py-5">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h1 class="display-5 fw-bold mb-3">
                        <i class="fas fa-heart"></i> Make a Donation
                    </h1>
                    <p class="lead mb-0">Your contribution helps provide immediate relief to those affected by disasters</p>
                </div>
                <div class="col-md-4 text-md-end">
                    <div class="bg-white bg-opacity-20 rounded p-3">
                        <div class="h5 mb-1">100% of donations</div>
                        <div class="h6 mb-0">go directly to relief efforts</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Donation Form -->
    <div class="container py-5">
        <div class="row">
            <!-- Donation Form -->
            <div class="col-lg-8">
                <div class="card shadow">
                    <div class="card-body p-4">
                        <h4 class="card-title mb-4">
                            <i class="fas fa-credit-card"></i> Donation Details
                        </h4>

                        <?php if ($error): ?>
                            <div class="alert alert-danger" role="alert">
                                <i class="fas fa-exclamation-triangle"></i> <?php echo $error; ?>
                            </div>
                        <?php endif; ?>

                        <?php if ($success): ?>
                            <div class="alert alert-success" role="alert">
                                <i class="fas fa-check-circle"></i> <?php echo $success; ?>
                            </div>
                        <?php endif; ?>

                        <form method="POST" action="" id="donationForm">
                            <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                            
                            <!-- Quick Amount Selection -->
                            <div class="mb-4">
                                <label class="form-label">Select Amount</label>
                                <div class="row g-2">
                                    <div class="col-6 col-md-3">
                                        <button type="button" class="btn btn-outline-primary w-100 amount-btn" data-amount="500">
                                            ₹500
                                        </button>
                                    </div>
                                    <div class="col-6 col-md-3">
                                        <button type="button" class="btn btn-outline-primary w-100 amount-btn" data-amount="1000">
                                            ₹1,000
                                        </button>
                                    </div>
                                    <div class="col-6 col-md-3">
                                        <button type="button" class="btn btn-outline-primary w-100 amount-btn" data-amount="2500">
                                            ₹2,500
                                        </button>
                                    </div>
                                    <div class="col-6 col-md-3">
                                        <button type="button" class="btn btn-outline-primary w-100 amount-btn" data-amount="5000">
                                            ₹5,000
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="amount" class="form-label">Custom Amount (₹) *</label>
                                    <div class="input-group">
                                        <span class="input-group-text">₹</span>
                                        <input type="number" class="form-control" id="amount" name="amount" 
                                               value="<?php echo htmlspecialchars($_POST['amount'] ?? ''); ?>" 
                                               min="100" step="1" required>
                                    </div>
                                    <div class="form-text">Minimum donation: ₹100</div>
                                </div>
                                
                                <div class="col-md-6 mb-3">
                                    <label for="incident_id" class="form-label">Donate to Specific Incident (Optional)</label>
                                    <select class="form-select" id="incident_id" name="incident_id">
                                        <option value="">General Relief Fund</option>
                                        <?php foreach ($active_incidents as $inc): ?>
                                        <option value="<?php echo $inc['id']; ?>">
                                            <?php echo htmlspecialchars($inc['title']) . ' - ' . ucfirst($inc['severity']); ?>
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="donor_name" class="form-label">Full Name *</label>
                                    <input type="text" class="form-control" id="donor_name" name="donor_name" 
                                           value="<?php echo htmlspecialchars($_POST['donor_name'] ?? ($_SESSION['user_name'] ?? '')); ?>" required>
                                </div>
                                
                                <div class="col-md-6 mb-3">
                                    <label for="donor_email" class="form-label">Email Address *</label>
                                    <input type="email" class="form-control" id="donor_email" name="donor_email" 
                                           value="<?php echo htmlspecialchars($_POST['donor_email'] ?? ($_SESSION['user_email'] ?? '')); ?>" required>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label for="donor_phone" class="form-label">Phone Number</label>
                                <input type="tel" class="form-control" id="donor_phone" name="donor_phone" 
                                       value="<?php echo htmlspecialchars($_POST['donor_phone'] ?? ''); ?>">
                            </div>

                            <div class="mb-4">
                                <label class="form-label">Payment Method *</label>
                                <div class="row g-2">
                                    <div class="col-md-4">
                                        <div class="form-check">
                                            <input class="form-check-input" type="radio" name="payment_method" id="razorpay" value="razorpay" checked>
                                            <label class="form-check-label" for="razorpay">
                                                <i class="fab fa-cc-visa"></i> Razorpay (Cards, UPI, Wallets)
                                            </label>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="form-check">
                                            <input class="form-check-input" type="radio" name="payment_method" id="paypal" value="paypal">
                                            <label class="form-check-label" for="paypal">
                                                <i class="fab fa-paypal"></i> PayPal
                                            </label>
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="form-check">
                                            <input class="form-check-input" type="radio" name="payment_method" id="stripe" value="stripe">
                                            <label class="form-check-label" for="stripe">
                                                <i class="fab fa-stripe"></i> Stripe
                                            </label>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="mb-4">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="anonymous" name="anonymous">
                                    <label class="form-check-label" for="anonymous">
                                        Make this donation anonymous
                                    </label>
                                </div>
                            </div>

                            <div class="mb-4">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="terms" required>
                                    <label class="form-check-label" for="terms">
                                        I agree to the <a href="terms.php" target="_blank">Terms of Service</a> and 
                                        <a href="privacy.php" target="_blank">Privacy Policy</a>
                                    </label>
                                </div>
                            </div>

                            <div class="d-grid">
                                <button type="submit" class="btn btn-warning btn-lg">
                                    <i class="fas fa-heart"></i> Donate Now
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Donation Info -->
            <div class="col-lg-4">
                <div class="card mb-4">
                    <div class="card-body">
                        <h5 class="card-title">
                            <i class="fas fa-shield-alt text-success"></i> Secure Donation
                        </h5>
                        <ul class="list-unstyled">
                            <li><i class="fas fa-check text-success"></i> SSL encrypted transactions</li>
                            <li><i class="fas fa-check text-success"></i> PCI DSS compliant</li>
                            <li><i class="fas fa-check text-success"></i> Instant receipt via email</li>
                            <li><i class="fas fa-check text-success"></i> Tax deduction certificate</li>
                        </ul>
                    </div>
                </div>

                <div class="card mb-4">
                    <div class="card-body">
                        <h5 class="card-title">
                            <i class="fas fa-chart-pie text-info"></i> How Your Money Helps
                        </h5>
                        <div class="mb-3">
                            <div class="d-flex justify-content-between">
                                <span>Emergency Shelter</span>
                                <span>40%</span>
                            </div>
                            <div class="progress" style="height: 5px;">
                                <div class="progress-bar bg-primary" style="width: 40%"></div>
                            </div>
                        </div>
                        <div class="mb-3">
                            <div class="d-flex justify-content-between">
                                <span>Food & Water</span>
                                <span>30%</span>
                            </div>
                            <div class="progress" style="height: 5px;">
                                <div class="progress-bar bg-success" style="width: 30%"></div>
                            </div>
                        </div>
                        <div class="mb-3">
                            <div class="d-flex justify-content-between">
                                <span>Medical Aid</span>
                                <span>20%</span>
                            </div>
                            <div class="progress" style="height: 5px;">
                                <div class="progress-bar bg-danger" style="width: 20%"></div>
                            </div>
                        </div>
                        <div class="mb-3">
                            <div class="d-flex justify-content-between">
                                <span>Transportation</span>
                                <span>10%</span>
                            </div>
                            <div class="progress" style="height: 5px;">
                                <div class="progress-bar bg-warning" style="width: 10%"></div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title">
                            <i class="fas fa-phone text-primary"></i> Need Help?
                        </h5>
                        <p class="card-text">
                            If you have any questions about donations or need assistance, 
                            please contact our support team.
                        </p>
                        <p class="mb-0">
                            <i class="fas fa-envelope"></i> <?php echo SITE_EMAIL; ?><br>
                            <i class="fas fa-phone"></i> +91-1234567890
                        </p>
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
        // Quick amount selection
        document.querySelectorAll('.amount-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                const amount = this.dataset.amount;
                document.getElementById('amount').value = amount;
                
                // Update button states
                document.querySelectorAll('.amount-btn').forEach(b => {
                    b.classList.remove('btn-primary');
                    b.classList.add('btn-outline-primary');
                });
                this.classList.remove('btn-outline-primary');
                this.classList.add('btn-primary');
            });
        });

        // Form submission
        document.getElementById('donationForm').addEventListener('submit', function(e) {
            const amount = parseFloat(document.getElementById('amount').value);
            
            if (amount < 100) {
                e.preventDefault();
                alert('Minimum donation amount is ₹100');
                return;
            }
            
            // Show loading state
            const submitBtn = this.querySelector('button[type="submit"]');
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';
            submitBtn.disabled = true;
            
            // In a real implementation, you would integrate with payment gateway here
            setTimeout(() => {
                alert('Redirecting to payment gateway...');
                // Redirect to payment gateway
            }, 1000);
        });

        // Update amount display
        document.getElementById('amount').addEventListener('input', function() {
            const amount = parseFloat(this.value) || 0;
            
            // Reset quick amount buttons
            document.querySelectorAll('.amount-btn').forEach(btn => {
                btn.classList.remove('btn-primary');
                btn.classList.add('btn-outline-primary');
            });
        });
    </script>
</body>
</html>
