<?php
/**
 * Setup Script for Disaster Relief Platform
 * Run this file once to set up the database and initial configuration
 */

// Prevent running in production
if (isset($_SERVER['HTTP_HOST']) && $_SERVER['HTTP_HOST'] !== 'localhost') {
    die('Setup can only be run on localhost for security reasons.');
}

$step = $_GET['step'] ?? 1;
$error = '';
$success = '';

// Database configuration
$db_config = [
    'host' => 'localhost',
    'username' => 'root',
    'password' => '',
    'database' => 'disaster_relief'
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($step == 1) {
        // Database setup
        $db_config['host'] = $_POST['db_host'] ?? 'localhost';
        $db_config['username'] = $_POST['db_user'] ?? 'root';
        $db_config['password'] = $_POST['db_pass'] ?? '';
        $db_config['database'] = $_POST['db_name'] ?? 'disaster_relief';
        
        try {
            // Create database connection
            $pdo = new PDO("mysql:host={$db_config['host']}", $db_config['username'], $db_config['password']);
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            
            // Create database
            $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$db_config['database']}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
            $pdo->exec("USE `{$db_config['database']}`");
            
            // Read and execute schema
            $schema = file_get_contents('database/schema.sql');
            $statements = explode(';', $schema);
            
            foreach ($statements as $statement) {
                $statement = trim($statement);
                if (!empty($statement)) {
                    $pdo->exec($statement);
                }
            }
            
            $success = 'Database created successfully!';
            $step = 2;
            
        } catch (PDOException $e) {
            $error = 'Database error: ' . $e->getMessage();
        }
    } elseif ($step == 2) {
        // Admin user setup
        $admin_name = $_POST['admin_name'] ?? '';
        $admin_email = $_POST['admin_email'] ?? '';
        $admin_password = $_POST['admin_password'] ?? '';
        
        if (empty($admin_name) || empty($admin_email) || empty($admin_password)) {
            $error = 'Please fill in all admin user fields.';
        } else {
            try {
                $pdo = new PDO("mysql:host={$db_config['host']};dbname={$db_config['database']}", 
                              $db_config['username'], $db_config['password']);
                $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                
                // Update admin user
                $hashed_password = password_hash($admin_password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("UPDATE users SET name=?, email=?, password=? WHERE role='admin' LIMIT 1");
                $stmt->execute([$admin_name, $admin_email, $hashed_password]);
                
                $success = 'Admin user created successfully!';
                $step = 3;
                
            } catch (PDOException $e) {
                $error = 'Error creating admin user: ' . $e->getMessage();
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
    <title>Setup - Disaster Relief Platform</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <div class="container">
        <div class="row justify-content-center min-vh-100 align-items-center">
            <div class="col-md-8 col-lg-6">
                <div class="card shadow">
                    <div class="card-body p-5">
                        <div class="text-center mb-4">
                            <h2 class="text-primary">
                                <i class="fas fa-hands-helping"></i> Disaster Relief Platform
                            </h2>
                            <p class="text-muted">Setup Wizard</p>
                        </div>

                        <!-- Progress Steps -->
                        <div class="row mb-4">
                            <div class="col-4 text-center">
                                <div class="<?php echo $step >= 1 ? 'text-primary' : 'text-muted'; ?>">
                                    <i class="fas fa-database fa-2x"></i>
                                    <div class="small mt-1">Database</div>
                                </div>
                            </div>
                            <div class="col-4 text-center">
                                <div class="<?php echo $step >= 2 ? 'text-primary' : 'text-muted'; ?>">
                                    <i class="fas fa-user-shield fa-2x"></i>
                                    <div class="small mt-1">Admin User</div>
                                </div>
                            </div>
                            <div class="col-4 text-center">
                                <div class="<?php echo $step >= 3 ? 'text-success' : 'text-muted'; ?>">
                                    <i class="fas fa-check-circle fa-2x"></i>
                                    <div class="small mt-1">Complete</div>
                                </div>
                            </div>
                        </div>

                        <?php if ($error): ?>
                            <div class="alert alert-danger">
                                <i class="fas fa-exclamation-triangle"></i> <?php echo $error; ?>
                            </div>
                        <?php endif; ?>

                        <?php if ($success): ?>
                            <div class="alert alert-success">
                                <i class="fas fa-check-circle"></i> <?php echo $success; ?>
                            </div>
                        <?php endif; ?>

                        <?php if ($step == 1): ?>
                            <!-- Database Setup -->
                            <h4 class="mb-3">Database Configuration</h4>
                            <form method="POST">
                                <div class="mb-3">
                                    <label for="db_host" class="form-label">Database Host</label>
                                    <input type="text" class="form-control" id="db_host" name="db_host" 
                                           value="localhost" required>
                                </div>
                                <div class="mb-3">
                                    <label for="db_name" class="form-label">Database Name</label>
                                    <input type="text" class="form-control" id="db_name" name="db_name" 
                                           value="disaster_relief" required>
                                </div>
                                <div class="mb-3">
                                    <label for="db_user" class="form-label">Database Username</label>
                                    <input type="text" class="form-control" id="db_user" name="db_user" 
                                           value="root" required>
                                </div>
                                <div class="mb-3">
                                    <label for="db_pass" class="form-label">Database Password</label>
                                    <input type="password" class="form-control" id="db_pass" name="db_pass">
                                </div>
                                <button type="submit" class="btn btn-primary w-100">
                                    <i class="fas fa-database"></i> Create Database
                                </button>
                            </form>

                        <?php elseif ($step == 2): ?>
                            <!-- Admin User Setup -->
                            <h4 class="mb-3">Create Admin User</h4>
                            <form method="POST">
                                <div class="mb-3">
                                    <label for="admin_name" class="form-label">Admin Name</label>
                                    <input type="text" class="form-control" id="admin_name" name="admin_name" 
                                           value="Administrator" required>
                                </div>
                                <div class="mb-3">
                                    <label for="admin_email" class="form-label">Admin Email</label>
                                    <input type="email" class="form-control" id="admin_email" name="admin_email" 
                                           value="admin@disasterrelief.com" required>
                                </div>
                                <div class="mb-3">
                                    <label for="admin_password" class="form-label">Admin Password</label>
                                    <input type="password" class="form-control" id="admin_password" name="admin_password" 
                                           minlength="6" required>
                                    <div class="form-text">Minimum 6 characters</div>
                                </div>
                                <button type="submit" class="btn btn-primary w-100">
                                    <i class="fas fa-user-plus"></i> Create Admin User
                                </button>
                            </form>

                        <?php else: ?>
                            <!-- Setup Complete -->
                            <div class="text-center">
                                <div class="display-1 text-success mb-3">
                                    <i class="fas fa-check-circle"></i>
                                </div>
                                <h4 class="text-success mb-3">Setup Complete!</h4>
                                <p class="mb-4">Your Disaster Relief Platform is now ready to use.</p>
                                
                                <div class="alert alert-warning text-start">
                                    <h6><i class="fas fa-exclamation-triangle"></i> Important Security Notes:</h6>
                                    <ul class="mb-0">
                                        <li>Delete or rename this setup.php file</li>
                                        <li>Update API keys in config/config.php</li>
                                        <li>Configure email and SMS settings</li>
                                        <li>Set up SSL certificate for production</li>
                                    </ul>
                                </div>

                                <div class="d-grid gap-2">
                                    <a href="index.php" class="btn btn-success btn-lg">
                                        <i class="fas fa-home"></i> Go to Website
                                    </a>
                                    <a href="admin/dashboard.php" class="btn btn-primary">
                                        <i class="fas fa-tachometer-alt"></i> Admin Dashboard
                                    </a>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.0/js/bootstrap.bundle.min.js"></script>
</body>
</html>
