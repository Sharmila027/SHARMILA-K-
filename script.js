const API_URL = 'api.php';
let currentMonthlyLimit = 0;
let currentTotalExpenses = 0;

// Initialize on page load
window.onload = function() {
    setDefaultDates();
    loadDashboard();
    loadCategories();
    loadExpenses();
    loadCategorySpending();
    checkAlerts();
    loadSavingsGoals();
};

function setDefaultDates() {
    const today = new Date().toISOString().split('T')[0];
    document.getElementById('incomeDate').value = today;
    document.getElementById('expenseDate').value = today;
}

// Load Dashboard Summary
async function loadDashboard() {
    try {
        const response = await fetch(`${API_URL}?action=getDashboard`);
        const data = await response.json();
        
        document.getElementById('totalIncome').textContent = `₹${data.total_income.toFixed(2)}`;
        document.getElementById('currentBalance').textContent = `₹${data.current_balance.toFixed(2)}`;
        document.getElementById('totalExpenses').textContent = `₹${data.total_expenses.toFixed(2)}`;
        document.getElementById('totalSavings').textContent = `₹${data.total_savings.toFixed(2)}`;
        
        currentMonthlyLimit = data.monthly_limit;
        currentTotalExpenses = data.total_expenses;
        
        updateBudgetProgress(data.total_expenses, data.monthly_limit);
    } catch (error) {
        console.error('Error loading dashboard:', error);
    }
}

// Load Categories
async function loadCategories() {
    try {
        const response = await fetch(`${API_URL}?action=getCategories`);
        const categories = await response.json();
        
        const select = document.getElementById('expenseCategory');
        select.innerHTML = '';
        
        categories.forEach(cat => {
            const option = document.createElement('option');
            option.value = cat.category_id;
            option.textContent = cat.category_name;
            select.appendChild(option);
        });
    } catch (error) {
        console.error('Error loading categories:', error);
    }
}

// Add Income
async function addIncome() {
    const source = document.getElementById('incomeSource').value;
    const amount = document.getElementById('incomeAmount').value;
    const date = document.getElementById('incomeDate').value;
    
    if (!source || !amount || !date) {
        alert('Please fill all income fields');
        return;
    }
    
    try {
        const response = await fetch(`${API_URL}?action=addIncome`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                source: source,
                amount: parseFloat(amount),
                date: date,
                description: source
            })
        });
        
        const result = await response.json();
        if (result.success) {
            alert('Income added successfully!');
            document.getElementById('incomeSource').value = '';
            document.getElementById('incomeAmount').value = '';
            loadDashboard();
        }
    } catch (error) {
        console.error('Error adding income:', error);
        alert('Error adding income');
    }
}

// Set Budget
async function setBudget() {
    const amount = document.getElementById('budgetAmount').value;
    
    if (!amount || amount <= 0) {
        alert('Please enter a valid budget amount');
        return;
    }
    
    try {
        const response = await fetch(`${API_URL}?action=setBudget`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ amount: parseFloat(amount) })
        });
        
        const result = await response.json();
        if (result.success) {
            alert('Monthly budget set successfully!');
            loadDashboard();
        }
    } catch (error) {
        console.error('Error setting budget:', error);
    }
}

// Update Budget Progress
function updateBudgetProgress(spent, limit) {
    if (limit <= 0) return;
    
    const percentage = (spent / limit) * 100;
    const progressDiv = document.getElementById('budgetProgress');
    
    let barClass = '';
    if (percentage >= 100) barClass = 'danger';
    else if (percentage >= 80) barClass = 'warning';
    
    progressDiv.innerHTML = `
        <div style="display: flex; justify-content: space-between; margin-bottom: 5px;">
            <span>Spent: ${percentage.toFixed(1)}%</span>
            <span>₹${spent.toFixed(2)} / ₹${limit.toFixed(2)}</span>
        </div>
        <div class="progress-bar-container">
            <div class="progress-bar ${barClass}" style="width: ${Math.min(percentage, 100)}%"></div>
        </div>
    `;
}

// Add Expense
async function addExpense() {
    const description = document.getElementById('expenseDesc').value;
    const amount = document.getElementById('expenseAmount').value;
    const categoryId = document.getElementById('expenseCategory').value;
    const date = document.getElementById('expenseDate').value;
    const paymentMethod = document.getElementById('paymentMethod').value;
    
    if (!description || !amount || !categoryId || !date) {
        alert('Please fill all expense fields');
        return;
    }
    
    try {
        const response = await fetch(`${API_URL}?action=addExpense`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                description: description,
                amount: parseFloat(amount),
                category_id: parseInt(categoryId),
                date: date,
                payment_method: paymentMethod
            })
        });
        
        const result = await response.json();
        if (result.success) {
            alert('Expense added successfully!');
            document.getElementById('expenseDesc').value = '';
            document.getElementById('expenseAmount').value = '';
            loadDashboard();
            loadExpenses();
            loadCategorySpending();
            checkAlerts();
        }
    } catch (error) {
        console.error('Error adding expense:', error);
        alert('Error adding expense');
    }
}

// Load Expenses
async function loadExpenses() {
    try {
        const response = await fetch(`${API_URL}?action=getExpenses`);
        const expenses = await response.json();
        
        const list = document.getElementById('expensesList');
        list.innerHTML = '';
        
        if (expenses.length === 0) {
            list.innerHTML = '<p style="text-align: center; color: #999; padding: 30px;">No expenses recorded yet</p>';
            return;
        }
        
        expenses.forEach(expense => {
            const item = document.createElement('div');
            item.className = 'expense-item';
            item.innerHTML = `
                <div class="expense-info">
                    <h4>${expense.description}</h4>
                    <p>${expense.category_name} • ${expense.expense_date} • ${expense.payment_method}</p>
                </div>
                <div style="display: flex; align-items: center;">
                    <span class="expense-amount">-₹${parseFloat(expense.amount).toFixed(2)}</span>
                    <button class="delete-btn" onclick="deleteExpense(${expense.expense_id})">Delete</button>
                </div>
            `;
            list.appendChild(item);
        });
    } catch (error) {
        console.error('Error loading expenses:', error);
    }
}

// Delete Expense
async function deleteExpense(id) {
    if (!confirm('Are you sure you want to delete this expense?')) return;
    
    try {
        const response = await fetch(`${API_URL}?action=deleteExpense&id=${id}`);
        const result = await response.json();
        
        if (result.success) {
            alert('Expense deleted successfully!');
            loadDashboard();
            loadExpenses();
            loadCategorySpending();
        }
    } catch (error) {
        console.error('Error deleting expense:', error);
    }
}

// Set Savings Goal
async function setSavingsGoal() {
    const goalName = document.getElementById('goalName').value;
    const targetAmount = document.getElementById('goalAmount').value;
    const currentAmount = document.getElementById('currentSavings').value;
    const targetDate = document.getElementById('targetDate').value;
    
    if (!goalName || !targetAmount || !currentAmount) {
        alert('Please fill all savings goal fields');
        return;
    }
    
    try {
        const response = await fetch(`${API_URL}?action=setSavingsGoal`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                goal_name: goalName,
                target_amount: parseFloat(targetAmount),
                current_amount: parseFloat(currentAmount),
                target_date: targetDate
            })
        });
        
        const result = await response.json();
        if (result.success) {
            alert('Savings goal set successfully!');
            document.getElementById('goalName').value = '';
            document.getElementById('goalAmount').value = '';
            document.getElementById('currentSavings').value = '';
            document.getElementById('targetDate').value = '';
            loadDashboard();
        }
    } catch (error) {
        console.error('Error setting savings goal:', error);
    }
}

// Load Savings Goals
async function loadSavingsGoals() {
    try {
        const response = await fetch(`${API_URL}?action=getSavingsGoals`);
        const goals = await response.json();
        // You can display goals in summary section if needed
    } catch (error) {
        console.error('Error loading savings goals:', error);
    }
}

// Load Category Spending
async function loadCategorySpending() {
    try {
        const response = await fetch(`${API_URL}?action=getCategorySpending`);
        const categories = await response.json();
        
        const chartDiv = document.getElementById('categoryChart');
        chartDiv.innerHTML = '';
        
        const total = categories.reduce((sum, cat) => sum + parseFloat(cat.total), 0);
        
        categories.forEach(cat => {
            const amount = parseFloat(cat.total);
            if (amount > 0) {
                const percentage = (amount / total) * 100;
                
                const bar = document.createElement('div');
                bar.className = 'category-bar';
                bar.innerHTML = `
                    <div class="category-bar-label">
                        <span>${cat.category_name}</span>
                        <span>₹${amount.toFixed(2)}</span>
                    </div>
                    <div class="category-bar-progress">
                        <div class="category-bar-fill" style="width: ${percentage}%">
                            ${percentage.toFixed(1)}%
                        </div>
                    </div>
                `;
                chartDiv.appendChild(bar);
            }
        });
        
        // Update Summary Report
        const summaryDiv = document.getElementById('summaryReport');
        summaryDiv.innerHTML = `
            <div class="summary-item">
                <span>Total Categories:</span>
                <span>${categories.filter(c => parseFloat(c.total) > 0).length}</span>
            </div>
            <div class="summary-item">
                <span>Total Spending:</span>
                <span style="color: #fa709a;">₹${total.toFixed(2)}</span>
            </div>
            <div class="summary-item">
                <span>Average per Category:</span>
                <span>₹${(total / categories.filter(c => parseFloat(c.total) > 0).length).toFixed(2)}</span>
            </div>
        `;
    } catch (error) {
        console.error('Error loading category spending:', error);
    }
}

// Check Alerts
async function checkAlerts() {
    try {
        const response = await fetch(`${API_URL}?action=getAlerts`);
        const alerts = await response.json();
        
        const alertSection = document.getElementById('alertSection');
        
        if (alerts.length > 0) {
            alertSection.style.display = 'block';
            alertSection.innerHTML = alerts.map(alert => 
                `<div>⚠️ ${alert.message}</div>`
            ).join('');
        } else {
            alertSection.style.display = 'none';
        }
    } catch (error) {
        console.error('Error checking alerts:', error);
    }
}