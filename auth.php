
    <?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
header('Content-Type: application/json');

$host = 'localhost';
$dbname = 'personal_finance_db';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database connection failed: ' . $e->getMessage()]);
    exit();
}

$action = $_GET['action'] ?? '';

switch($action) {
    case 'checkAuth':
        checkAuthentication();
        break;
    case 'login':
        handleLogin($pdo);
        break;
    case 'register':
        handleRegister($pdo);
        break;
    case 'logout':
        handleLogout();
        break;
    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
}

function checkAuthentication() {
    if(isset($_SESSION['user_id'])) {
        echo json_encode([
            'authenticated' => true, 
            'user_id' => $_SESSION['user_id'],
            'username' => $_SESSION['username'] ?? '',
            'full_name' => $_SESSION['full_name'] ?? ''
        ]);
    } else {
        echo json_encode(['authenticated' => false]);
    }
}

function handleLogin($pdo) {
    $data = json_decode(file_get_contents('php://input'), true);
    $username = trim($data['username'] ?? '');
    $password = $data['password'] ?? '';
    
    if(empty($username) || empty($password)) {
        echo json_encode(['success' => false, 'message' => 'Username and password are required']);
        return;
    }
    
    try {
        $stmt = $pdo->prepare("SELECT user_id, username, password, full_name FROM users WHERE username = ? OR email = ?");
        $stmt->execute([$username, $username]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['full_name'] = $user['full_name'];
            
            // Create default categories
            $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM categories WHERE user_id = ?");
            $stmt->execute([$user['user_id']]);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if($result['count'] == 0) {
                $defaultCategories = [
                    ['Food', 'Food and groceries'],
                    ['Transport', 'Travel and transportation'],
                    ['Entertainment', 'Movies, games, etc.'],
                    ['Bills', 'Utilities and bills'],
                    ['Shopping', 'Shopping and clothing'],
                    ['Health', 'Medical expenses'],
                    ['Others', 'Miscellaneous expenses']
                ];
                
                $stmt = $pdo->prepare("INSERT INTO categories (user_id, category_name, description) VALUES (?, ?, ?)");
                foreach($defaultCategories as $cat) {
                    $stmt->execute([$user['user_id'], $cat[0], $cat[1]]);
                }
            }
            
            // Create default payment methods
            $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM payment_methods WHERE user_id = ?");
            $stmt->execute([$user['user_id']]);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if($result['count'] == 0) {
                $defaultMethods = [
                    ['Cash', 'cash', 'Cash payments'],
                    ['Credit Card', 'credit_card', 'Credit card payments'],
                    ['Debit Card', 'debit_card', 'Debit card payments'],
                    ['UPI', 'upi', 'UPI payments'],
                    ['Bank Transfer', 'bank_transfer', 'Bank transfer payments']
                ];
                
                $stmt = $pdo->prepare("INSERT INTO payment_methods (user_id, method_name, method_type, description) VALUES (?, ?, ?, ?)");
                foreach($defaultMethods as $method) {
                    $stmt->execute([$user['user_id'], $method[0], $method[1], $method[2]]);
                }
            }
            
            echo json_encode([
                'success' => true, 
                'message' => 'Login successful',
                'user' => [
                    'user_id' => $user['user_id'],
                    'username' => $user['username'],
                    'full_name' => $user['full_name']
                ]
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Invalid username or password']);
        }
    } catch(PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Login error: ' . $e->getMessage()]);
    }
}

function handleRegister($pdo) {
    $data = json_decode(file_get_contents('php://input'), true);
    
    $full_name = trim($data['full_name'] ?? '');
    $username = trim($data['username'] ?? '');
    $email = trim($data['email'] ?? '');
    $password = $data['password'] ?? '';
    
    if(empty($username) || empty($email) || empty($password) || empty($full_name)) {
        echo json_encode(['success' => false, 'message' => 'All fields are required']);
        return;
    }
    
    if(strlen($password) < 6) {
        echo json_encode(['success' => false, 'message' => 'Password must be at least 6 characters']);
        return;
    }
    
    if(!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo json_encode(['success' => false, 'message' => 'Invalid email format']);
        return;
    }
    
    try {
        $stmt = $pdo->prepare("SELECT user_id FROM users WHERE username = ?");
        $stmt->execute([$username]);
        if($stmt->fetch()) {
            echo json_encode(['success' => false, 'message' => 'Username already exists']);
            return;
        }
        
        $stmt = $pdo->prepare("SELECT user_id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if($stmt->fetch()) {
            echo json_encode(['success' => false, 'message' => 'Email already registered']);
            return;
        }
        
        $password_hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO users (full_name, username, email, password) VALUES (?, ?, ?, ?)");
        $stmt->execute([$full_name, $username, $email, $password_hash]);
        
        echo json_encode(['success' => true, 'message' => 'Registration successful! Please login.']);
    } catch(PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Registration error: ' . $e->getMessage()]);
    }
}

function handleLogout() {
    session_destroy();
    echo json_encode(['success' => true, 'message' => 'Logged out successfully']);
}
?>