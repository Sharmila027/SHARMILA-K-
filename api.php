<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
header('Content-Type: application/json');

// Check authentication
if(!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Not authenticated']);
    exit();
}

$user_id = $_SESSION['user_id'];

// Database connection
$host = 'localhost';
$dbname = 'personal_finance_db';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database connection failed']);
    exit();
}

$action = $_GET['action'] ?? '';

switch($action) {
    case 'addIncome':
        addIncome($pdo, $user_id);
        break;
    case 'getIncome':
        getIncome($pdo, $user_id);
        break;
    case 'addExpense':
        addExpense($pdo, $user_id);
        break;
    case 'getExpenses':
        getExpenses($pdo, $user_id);
        break;
    case 'getCategories':
        getCategories($pdo, $user_id);
        break;
    case 'addCategory':
        addCategory($pdo, $user_id);
        break;
    case 'setBudget':
        setBudget($pdo, $user_id);
        break;
    case 'getBudget':
        getBudget($pdo, $user_id);
        break;
    case 'addSavingsGoal':
        addSavingsGoal($pdo, $user_id);
        break;
    case 'getSavingsGoals':
        getSavingsGoals($pdo, $user_id);
        break;
    case 'updateSavingsProgress':
        updateSavingsProgress($pdo, $user_id);
        break;
    case 'getDashboard':
        getDashboard($pdo, $user_id);
        break;
    case 'getAnalytics':
        getAnalytics($pdo, $user_id);
        break;
    case 'getMonthlySummary':
        getMonthlySummary($pdo, $user_id);
        break;
    case 'getPaymentMethods':
        getPaymentMethods($pdo, $user_id);
        break;
    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
}

// Income functions
function addIncome($pdo, $user_id) {
    $data = json_decode(file_get_contents('php://input'), true);
    $source = $data['source'] ?? '';
    $amount = $data['amount'] ?? 0;
    $income_date = $data['income_date'] ?? date('Y-m-d');
    $description = $data['description'] ?? '';
    
    try {
        $stmt = $pdo->prepare("INSERT INTO income (user_id, source, amount, income_date, description) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$user_id, $source, $amount, $income_date, $description]);
        echo json_encode(['success' => true, 'message' => 'Income added successfully']);
    } catch(PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Error adding income: ' . $e->getMessage()]);
    }
}

function getIncome($pdo, $user_id) {
    try {
        $stmt = $pdo->prepare("SELECT * FROM income WHERE user_id = ? ORDER BY income_date DESC");
        $stmt->execute([$user_id]);
        $income = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode(['success' => true, 'data' => $income]);
    } catch(PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Error fetching income']);
    }
}

// Expense functions
function addExpense($pdo, $user_id) {
    $data = json_decode(file_get_contents('php://input'), true);
    $category_id = $data['category_id'] ?? 0;
    $amount = $data['amount'] ?? 0;
    $description = $data['description'] ?? '';
    $expense_date = $data['expense_date'] ?? date('Y-m-d');
    $payment_method = $data['payment_method'] ?? 'Cash';
    
    try {
        $stmt = $pdo->prepare("INSERT INTO expenses (user_id, category_id, amount, description, expense_date, payment_method) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$user_id, $category_id, $amount, $description, $expense_date, $payment_method]);
        
        // Check budget alerts
        checkBudgetAlerts($pdo, $user_id, $category_id);
        
        echo json_encode(['success' => true, 'message' => 'Expense added successfully']);
    } catch(PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Error adding expense: ' . $e->getMessage()]);
    }
}

function getExpenses($pdo, $user_id) {
    try {
        $stmt = $pdo->prepare("
            SELECT e.*, c.category_name 
            FROM expenses e 
            LEFT JOIN categories c ON e.category_id = c.category_id 
            WHERE e.user_id = ? 
            ORDER BY e.expense_date DESC
        ");
        $stmt->execute([$user_id]);
        $expenses = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode(['success' => true, 'data' => $expenses]);
    } catch(PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Error fetching expenses']);
    }
}

// Category functions
function getCategories($pdo, $user_id) {
    try {
        $stmt = $pdo->prepare("SELECT * FROM categories WHERE user_id = ? ORDER BY category_name");
        $stmt->execute([$user_id]);
        $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode(['success' => true, 'data' => $categories]);
    } catch(PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Error fetching categories']);
    }
}

function addCategory($pdo, $user_id) {
    $data = json_decode(file_get_contents('php://input'), true);
    $category_name = $data['category_name'] ?? '';
    $description = $data['description'] ?? '';
    
    try {
        $stmt = $pdo->prepare("INSERT INTO categories (user_id, category_name, description) VALUES (?, ?, ?)");
        $stmt->execute([$user_id, $category_name, $description]);
        echo json_encode(['success' => true, 'message' => 'Category added successfully']);
    } catch(PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Error adding category']);
    }
}

// Budget functions
function setBudget($pdo, $user_id) {
    $data = json_decode(file_get_contents('php://input'), true);
    $category_id = $data['category_id'] ?? null;
    $limit_amount = $data['limit_amount'] ?? 0;
    $month = $data['month'] ?? date('n');
    $year = $data['year'] ?? date('Y');
    
    try {
        if($category_id) {
            $stmt = $pdo->prepare("SELECT budget_id FROM budget_limits WHERE user_id = ? AND category_id = ? AND month = ? AND year = ?");
            $stmt->execute([$user_id, $category_id, $month, $year]);
        } else {
            $stmt = $pdo->prepare("SELECT budget_id FROM budget_limits WHERE user_id = ? AND category_id IS NULL AND month = ? AND year = ?");
            $stmt->execute([$user_id, $month, $year]);
        }
        
        $existing = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if($existing) {
            $stmt = $pdo->prepare("UPDATE budget_limits SET limit_amount = ? WHERE budget_id = ?");
            $stmt->execute([$limit_amount, $existing['budget_id']]);
        } else {
            $stmt = $pdo->prepare("INSERT INTO budget_limits (user_id, category_id, limit_amount, month, year) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$user_id, $category_id, $limit_amount, $month, $year]);
        }
        
        echo json_encode(['success' => true, 'message' => 'Budget set successfully']);
    } catch(PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Error setting budget: ' . $e->getMessage()]);
    }
}

function getBudget($pdo, $user_id) {
    $month = $_GET['month'] ?? date('n');
    $year = $_GET['year'] ?? date('Y');
    
    try {
        $stmt = $pdo->prepare("
            SELECT bl.*, c.category_name,
            COALESCE(
                (SELECT SUM(e.amount) 
                 FROM expenses e 
                 WHERE e.user_id = bl.user_id 
                 AND e.category_id = bl.category_id 
                 AND MONTH(e.expense_date) = bl.month 
                 AND YEAR(e.expense_date) = bl.year), 0
            ) as spent
            FROM budget_limits bl
            LEFT JOIN categories c ON bl.category_id = c.category_id
            WHERE bl.user_id = ? AND bl.month = ? AND bl.year = ?
        ");
        $stmt->execute([$user_id, $month, $year]);
        $budgets = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode(['success' => true, 'data' => $budgets]);
    } catch(PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Error fetching budget']);
    }
}

// Savings functions
function addSavingsGoal($pdo, $user_id) {
    $data = json_decode(file_get_contents('php://input'), true);
    $goal_name = $data['goal_name'] ?? '';
    $target_amount = $data['target_amount'] ?? 0;
    $start_date = $data['start_date'] ?? date('Y-m-d');
    $target_date = $data['target_date'] ?? null;
    
    try {
        $stmt = $pdo->prepare("INSERT INTO savings_goals (user_id, goal_name, target_amount, start_date, target_date) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$user_id, $goal_name, $target_amount, $start_date, $target_date]);
        echo json_encode(['success' => true, 'message' => 'Savings goal added successfully']);
    } catch(PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Error adding savings goal']);
    }
}

function getSavingsGoals($pdo, $user_id) {
    try {
        $stmt = $pdo->prepare("SELECT * FROM savings_goals WHERE user_id = ? AND status = 'active' ORDER BY target_date");
        $stmt->execute([$user_id]);
        $goals = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode(['success' => true, 'data' => $goals]);
    } catch(PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Error fetching savings goals']);
    }
}

function updateSavingsProgress($pdo, $user_id) {
    $data = json_decode(file_get_contents('php://input'), true);
    $goal_id = $data['goal_id'] ?? 0;
    $amount = $data['amount'] ?? 0;
    
    try {
        $stmt = $pdo->prepare("UPDATE savings_goals SET current_amount = current_amount + ? WHERE goal_id = ? AND user_id = ?");
        $stmt->execute([$amount, $goal_id, $user_id]);
        
        $stmt = $pdo->prepare("SELECT * FROM savings_goals WHERE goal_id = ?");
        $stmt->execute([$goal_id]);
        $goal = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if($goal && $goal['current_amount'] >= $goal['target_amount']) {
            $stmt = $pdo->prepare("UPDATE savings_goals SET status = 'completed' WHERE goal_id = ?");
            $stmt->execute([$goal_id]);
            
            $message = "Congratulations! You've reached your savings goal: " . $goal['goal_name'];
            $stmt = $pdo->prepare("INSERT INTO alerts (user_id, alert_type, message) VALUES (?, 'savings_milestone', ?)");
            $stmt->execute([$user_id, $message]);
        }
        
        echo json_encode(['success' => true, 'message' => 'Savings updated successfully']);
    } catch(PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Error updating savings']);
    }
}

// Dashboard functions
function getDashboard($pdo, $user_id) {
    try {
        $currentMonth = date('n');
        $currentYear = date('Y');
        
        $stmt = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) as total FROM income WHERE user_id = ? AND MONTH(income_date) = ? AND YEAR(income_date) = ?");
        $stmt->execute([$user_id, $currentMonth, $currentYear]);
        $totalIncome = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
        
        $stmt = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) as total FROM expenses WHERE user_id = ? AND MONTH(expense_date) = ? AND YEAR(expense_date) = ?");
        $stmt->execute([$user_id, $currentMonth, $currentYear]);
        $totalExpenses = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
        
        $stmt = $pdo->prepare("SELECT COALESCE(SUM(current_amount), 0) as total FROM savings_goals WHERE user_id = ? AND status = 'active'");
        $stmt->execute([$user_id]);
        $totalSavings = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
        
        $stmt = $pdo->prepare("SELECT COALESCE(SUM(limit_amount), 0) as total FROM budget_limits WHERE user_id = ? AND month = ? AND year = ?");
        $stmt->execute([$user_id, $currentMonth, $currentYear]);
        $totalBudget = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
        
        $stmt = $pdo->prepare("
            SELECT e.*, c.category_name 
            FROM expenses e 
            LEFT JOIN categories c ON e.category_id = c.category_id 
            WHERE e.user_id = ? 
            ORDER BY e.expense_date DESC 
            LIMIT 10
        ");
        $stmt->execute([$user_id]);
        $recentTransactions = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $stmt = $pdo->prepare("SELECT * FROM alerts WHERE user_id = ? AND is_read = FALSE ORDER BY created_at DESC LIMIT 5");
        $stmt->execute([$user_id]);
        $alerts = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $balance = $totalIncome - $totalExpenses;
        
        echo json_encode([
            'success' => true,
            'data' => [
                'totalIncome' => floatval($totalIncome),
                'totalExpenses' => floatval($totalExpenses),
                'totalSavings' => floatval($totalSavings),
                'totalBudget' => floatval($totalBudget),
                'balance' => floatval($balance),
                'recentTransactions' => $recentTransactions,
                'alerts' => $alerts
            ]
        ]);
    } catch(PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Error fetching dashboard data']);
    }
}

// Analytics functions
function getAnalytics($pdo, $user_id) {
    try {
        $currentMonth = date('n');
        $currentYear = date('Y');
        
        $stmt = $pdo->prepare("
            SELECT c.category_name, COALESCE(SUM(e.amount), 0) as total
            FROM categories c
            LEFT JOIN expenses e ON c.category_id = e.category_id AND e.user_id = ? AND MONTH(e.expense_date) = ? AND YEAR(e.expense_date) = ?
            WHERE c.user_id = ?
            GROUP BY c.category_id, c.category_name
            ORDER BY total DESC
        ");
        $stmt->execute([$user_id, $currentMonth, $currentYear, $user_id]);
        $expensesByCategory = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $stmt = $pdo->prepare("
            SELECT 
                MONTH(expense_date) as month,
                YEAR(expense_date) as year,
                SUM(amount) as total
            FROM expenses
            WHERE user_id = ? AND expense_date >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
            GROUP BY YEAR(expense_date), MONTH(expense_date)
            ORDER BY year, month
        ");
        $stmt->execute([$user_id]);
        $monthlyTrend = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo json_encode([
            'success' => true,
            'data' => [
                'expensesByCategory' => $expensesByCategory,
                'monthlyTrend' => $monthlyTrend
            ]
        ]);
    } catch(PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Error fetching analytics']);
    }
}

// Monthly Summary functions
function getMonthlySummary($pdo, $user_id) {
    $month = $_GET['month'] ?? date('n');
    $year = $_GET['year'] ?? date('Y');
    
    try {
        $stmt = $pdo->prepare("SELECT * FROM monthly_summary WHERE user_id = ? AND month = ? AND year = ?");
        $stmt->execute([$user_id, $month, $year]);
        $summary = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if(!$summary) {
            generateMonthlySummary($pdo, $user_id, $month, $year);
            
            $stmt->execute([$user_id, $month, $year]);
            $summary = $stmt->fetch(PDO::FETCH_ASSOC);
        }
        
        echo json_encode(['success' => true, 'data' => $summary]);
    } catch(PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Error fetching summary']);
    }
}

function generateMonthlySummary($pdo, $user_id, $month, $year) {
    try {
        $stmt = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) as total FROM income WHERE user_id = ? AND MONTH(income_date) = ? AND YEAR(income_date) = ?");
        $stmt->execute([$user_id, $month, $year]);
        $totalIncome = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
        
        $stmt = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) as total FROM expenses WHERE user_id = ? AND MONTH(expense_date) = ? AND YEAR(expense_date) = ?");
        $stmt->execute([$user_id, $month, $year]);
        $totalExpenses = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
        
        $stmt = $pdo->prepare("SELECT COALESCE(SUM(current_amount), 0) as total FROM savings_goals WHERE user_id = ? AND status = 'active'");
        $stmt->execute([$user_id]);
        $totalSavings = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
        
        $remainingBalance = $totalIncome - $totalExpenses;
        
        $stmt = $pdo->prepare("
            INSERT INTO monthly_summary (user_id, month, year, total_income, total_expenses, total_savings, remaining_balance)
            VALUES (?, ?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE 
                total_income = VALUES(total_income),
                total_expenses = VALUES(total_expenses),
                total_savings = VALUES(total_savings),
                remaining_balance = VALUES(remaining_balance)
        ");
        $stmt->execute([$user_id, $month, $year, $totalIncome, $totalExpenses, $totalSavings, $remainingBalance]);
    } catch(PDOException $e) {
        // Silently fail
    }
}

// Payment Methods functions
function getPaymentMethods($pdo, $user_id) {
    try {
        $stmt = $pdo->prepare("SELECT * FROM payment_methods WHERE user_id = ? AND is_active = TRUE ORDER BY method_name");
        $stmt->execute([$user_id]);
        $methods = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        if(empty($methods)) {
            $defaultMethods = [
                ['Cash', 'cash', 'Cash payments'],
                ['Credit Card', 'credit_card', 'Credit card payments'],
                ['Debit Card', 'debit_card', 'Debit card payments'],
['UPI', 'upi', 'UPI payments'],
['Bank Transfer', 'bank_transfer', 'Bank transfer payments']
];
        $stmt = $pdo->prepare("INSERT INTO payment_methods (user_id, method_name, method_type, description) VALUES (?, ?, ?, ?)");
        foreach($defaultMethods as $method) {
            $stmt->execute([$user_id, $method[0], $method[1], $method[2]]);
        }
        
        $stmt = $pdo->prepare("SELECT * FROM payment_methods WHERE user_id = ? AND is_active = TRUE ORDER BY method_name");
        $stmt->execute([$user_id]);
        $methods = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    echo json_encode(['success' => true, 'data' => $methods]);
} catch(PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Error fetching payment methods']);
}
}
// Helper function to check budget alerts
function checkBudgetAlerts($pdo, $user_id, $category_id) {
try {
$currentMonth = date('n');
$currentYear = date('Y');
    $stmt = $pdo->prepare("SELECT * FROM budget_limits WHERE user_id = ? AND category_id = ? AND month = ? AND year = ?");
    $stmt->execute([$user_id, $category_id, $currentMonth, $currentYear]);
    $budget = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if($budget) {
        $stmt = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) as spent FROM expenses WHERE user_id = ? AND category_id = ? AND MONTH(expense_date) = ? AND YEAR(expense_date) = ?");
        $stmt->execute([$user_id, $category_id, $currentMonth, $currentYear]);
        $spent = $stmt->fetch(PDO::FETCH_ASSOC)['spent'];
        
        $stmt = $pdo->prepare("SELECT category_name FROM categories WHERE category_id = ?");
        $stmt->execute([$category_id]);
        $categoryName = $stmt->fetch(PDO::FETCH_ASSOC)['category_name'];
        
        if($spent >= $budget['limit_amount']) {
            $message = "Budget exceeded for {$categoryName}! You've spent ₹{$spent} out of ₹{$budget['limit_amount']}";
            $stmt = $pdo->prepare("INSERT INTO alerts (user_id, alert_type, message) VALUES (?, 'budget_exceeded', ?)");
            $stmt->execute([$user_id, $message]);
        } elseif($spent >= ($budget['limit_amount'] * 0.8)) {
            $message = "Budget warning for {$categoryName}! You've spent ₹{$spent} out of ₹{$budget['limit_amount']}";
            $stmt = $pdo->prepare("INSERT INTO alerts (user_id, alert_type, message) VALUES (?, 'budget_warning', ?)");
            $stmt->execute([$user_id, $message]);
        }
    }
} catch(PDOException $e) {
    // Silently fail
}
}
?>
