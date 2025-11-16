<?php
// Test file to debug signup issues
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>Testing Signup Components</h2>";

// Test 1: Check if files exist
echo "<h3>1. File Existence Check:</h3>";
$files = [
    'config/config.php',
    'config/database.php', 
    'models/User.php'
];

foreach ($files as $file) {
    if (file_exists($file)) {
        echo "✅ $file exists<br>";
    } else {
        echo "❌ $file NOT found<br>";
    }
}

// Test 2: Try to include files
echo "<h3>2. File Include Test:</h3>";
try {
    require_once 'config/config.php';
    echo "✅ config.php loaded successfully<br>";
} catch (Exception $e) {
    echo "❌ Error loading config.php: " . $e->getMessage() . "<br>";
}

try {
    require_once 'config/database.php';
    echo "✅ database.php loaded successfully<br>";
} catch (Exception $e) {
    echo "❌ Error loading database.php: " . $e->getMessage() . "<br>";
}

try {
    require_once 'models/User.php';
    echo "✅ User.php loaded successfully<br>";
} catch (Exception $e) {
    echo "❌ Error loading User.php: " . $e->getMessage() . "<br>";
}

// Test 3: Database connection
echo "<h3>3. Database Connection Test:</h3>";
try {
    $database = new Database();
    $db = $database->getConnection();
    if ($db) {
        echo "✅ Database connection successful<br>";
        
        // Test if users table exists
        $stmt = $db->query("SHOW TABLES LIKE 'users'");
        if ($stmt->rowCount() > 0) {
            echo "✅ Users table exists<br>";
        } else {
            echo "❌ Users table NOT found - run setup.php first<br>";
        }
    } else {
        echo "❌ Database connection failed<br>";
    }
} catch (Exception $e) {
    echo "❌ Database error: " . $e->getMessage() . "<br>";
}

// Test 4: User model
echo "<h3>4. User Model Test:</h3>";
try {
    if (isset($db)) {
        $user = new User($db);
        echo "✅ User model created successfully<br>";
    } else {
        echo "❌ Cannot test User model - no database connection<br>";
    }
} catch (Exception $e) {
    echo "❌ User model error: " . $e->getMessage() . "<br>";
}

echo "<h3>5. Next Steps:</h3>";
echo "If you see any ❌ errors above, those need to be fixed first.<br>";
echo "If all tests pass ✅, the signup should work.<br>";
echo "<br><a href='auth/register.php'>Try Signup Again</a>";
echo " | <a href='setup.php'>Run Setup</a>";
?>
