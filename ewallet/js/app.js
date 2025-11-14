// Global variables
let currentUser = {
    id: 'user123',
    name: 'John Doe',
    mobile: '9876543210',
    email: 'john@example.com',
    balance: 5000.00,
    upiId: 'john.doe@paytmclone'
};

let transactions = [
    {
        id: 't1',
        type: 'credit',
        amount: 1000.00,
        date: '2025-11-10T10:30:00',
        description: 'Added to wallet',
        status: 'completed',
        from: 'Bank Account',
        to: 'My Wallet'
    },
    {
        id: 't2',
        type: 'debit',
        amount: 250.00,
        date: '2025-11-09T18:15:00',
        description: 'Grocery store',
        status: 'completed',
        from: 'My Wallet',
        to: 'Fresh Mart'
    },
    {
        id: 't3',
        type: 'credit',
        amount: 500.00,
        date: '2025-11-08T14:45:00',
        description: 'Refund from Amazon',
        status: 'completed',
        from: 'Amazon',
        to: 'My Wallet'
    },
    {
        id: 't4',
        type: 'debit',
        amount: 1200.00,
        date: '2025-11-07T20:20:00',
        description: 'Movie tickets',
        status: 'completed',
        from: 'My Wallet',
        to: 'PVR Cinemas'
    },
    {
        id: 't5',
        type: 'debit',
        amount: 50.00,
        date: '2025-11-06T08:10:00',
        description: 'Mobile recharge',
        status: 'completed',
        from: 'My Wallet',
        to: 'Mobile: 98765XXXXX'
    }
];

// DOM Elements
const userBalanceEl = document.getElementById('userBalance');
const transactionListEl = document.getElementById('transactionList');
const sendMoneyForm = document.getElementById('sendMoneyForm');
const addMoneyForm = document.getElementById('addMoneyForm');
const generateQrBtn = document.getElementById('generateQrBtn');

// Initialize the application
document.addEventListener('DOMContentLoaded', function() {
    // Display user balance
    updateBalance();
    
    // Load transactions
    displayTransactions();
    
    // Initialize QR code for user
    generateUserQrCode();
    
    // Set up event listeners
    setupEventListeners();
    
    // Initialize QR code scanner
    initQrScanner();
});

// Set up event listeners
function setupEventListeners() {
    // Send money form submission
    if (sendMoneyForm) {
        sendMoneyForm.addEventListener('submit', handleSendMoney);
    }
    
    // Add money form submission
    if (addMoneyForm) {
        addMoneyForm.addEventListener('submit', handleAddMoney);
    }
    
    // Generate QR code button
    if (generateQrBtn) {
        generateQrBtn.addEventListener('click', function() {
            const myQrModal = new bootstrap.Modal(document.getElementById('myQrModal'));
            myQrModal.show();
        });
    }
    
    // Initialize tooltips
    const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });
}

// Update user balance display
function updateBalance() {
    if (userBalanceEl) {
        userBalanceEl.textContent = currentUser.balance.toLocaleString('en-IN', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
    }
}

// Display transactions in the list
function displayTransactions() {
    if (!transactionListEl) return;
    
    // Clear existing transactions
    transactionListEl.innerHTML = '';
    
    // Sort transactions by date (newest first)
    const sortedTransactions = [...transactions].sort((a, b) => new Date(b.date) - new Date(a.date));
    
    // Display only the first 5 transactions
    const recentTransactions = sortedTransactions.slice(0, 5);
    
    if (recentTransactions.length === 0) {
        transactionListEl.innerHTML = '<div class="text-center py-4 text-muted">No transactions yet</div>';
        return;
    }
    
    recentTransactions.forEach(transaction => {
        const transactionEl = document.createElement('a');
        transactionEl.href = '#';
        transactionEl.className = 'transaction-item';
        
        const iconClass = transaction.type === 'credit' ? 'fas fa-arrow-down text-success' : 'fas fa-arrow-up text-danger';
        const amountClass = transaction.type === 'credit' ? 'amount-credit' : 'amount-debit';
        const amountPrefix = transaction.type === 'credit' ? '+' : '-';
        
        const transactionDate = new Date(transaction.date);
        const formattedDate = transactionDate.toLocaleDateString('en-IN', {
            day: '2-digit',
            month: 'short',
            year: 'numeric'
        });
        
        transactionEl.innerHTML = `
            <div class="transaction-icon">
                <i class="${iconClass}"></i>
            </div>
            <div class="transaction-details">
                <div class="transaction-title">${transaction.description}</div>
                <div class="transaction-date">${formattedDate} • ${transaction.status}</div>
            </div>
            <div class="transaction-amount ${amountClass}">
                ${amountPrefix}₹${transaction.amount.toLocaleString('en-IN')}
            </div>
        `;
        
        transactionListEl.appendChild(transactionEl);
    });
}

// Handle send money form submission
function handleSendMoney(e) {
    e.preventDefault();
    
    const recipient = document.getElementById('recipientMobile').value.trim();
    const amount = parseFloat(document.getElementById('sendAmount').value);
    const note = document.getElementById('sendNote').value.trim();
    
    // Validate inputs
    if (!recipient || isNaN(amount) || amount <= 0) {
        showToast('Invalid input', 'Please check the recipient and amount and try again.', 'danger');
        return;
    }
    
    // Check if user has sufficient balance
    if (amount > currentUser.balance) {
        showToast('Insufficient Balance', 'You do not have enough balance to complete this transaction.', 'danger');
        return;
    }
    
    // Simulate API call with timeout
    showLoading(sendMoneyForm, 'Sending...');
    
    setTimeout(() => {
        // Update balance
        currentUser.balance -= amount;
        updateBalance();
        
        // Add to transactions
        const newTransaction = {
            id: 't' + (transactions.length + 1),
            type: 'debit',
            amount: amount,
            date: new Date().toISOString(),
            description: note || 'Money sent',
            status: 'completed',
            from: 'My Wallet',
            to: recipient
        };
        
        transactions.unshift(newTransaction);
        displayTransactions();
        
        // Reset form
        sendMoneyForm.reset();
        
        // Hide modal
        const modal = bootstrap.Modal.getInstance(document.getElementById('sendMoneyModal'));
        if (modal) modal.hide();
        
        // Show success message
        showToast('Success', `₹${amount.toLocaleString('en-IN')} sent successfully!`, 'success');
        
        // Hide loading state
        hideLoading(sendMoneyForm, 'Send Money');
    }, 1500);
}

// Handle add money form submission
function handleAddMoney(e) {
    e.preventDefault();
    
    const amount = parseFloat(document.getElementById('addAmount').value);
    const paymentMethod = document.querySelector('input[name="paymentMethod"]:checked').value;
    
    // Validate amount
    if (isNaN(amount) || amount <= 0) {
        showToast('Invalid Amount', 'Please enter a valid amount to add.', 'danger');
        return;
    }
    
    // Simulate API call with timeout
    showLoading(addMoneyForm, 'Processing...');
    
    setTimeout(() => {
        // Update balance
        currentUser.balance += amount;
        updateBalance();
        
        // Add to transactions
        const newTransaction = {
            id: 't' + (transactions.length + 1),
            type: 'credit',
            amount: amount,
            date: new Date().toISOString(),
            description: 'Added to wallet',
            status: 'completed',
            from: paymentMethod === 'debit' ? 'Debit Card' : paymentMethod === 'upi' ? 'UPI' : 'Net Banking',
            to: 'My Wallet'
        };
        
        transactions.unshift(newTransaction);
        displayTransactions();
        
        // Reset form
        addMoneyForm.reset();
        
        // Hide modal
        const modal = bootstrap.Modal.getInstance(document.getElementById('addMoneyModal'));
        if (modal) modal.hide();
        
        // Show success message
        showToast('Success', `₹${amount.toLocaleString('en-IN')} added to your wallet!`, 'success');
        
        // Hide loading state
        hideLoading(addMoneyForm, 'Proceed to Pay');
    }, 2000);
}

// Generate user's QR code
function generateUserQrCode() {
    const qrCodeEl = document.getElementById('myQrCode');
    if (!qrCodeEl) return;
    
    // Generate QR code with UPI payment link
    const upiLink = `upi://pay?pa=${encodeURIComponent(currentUser.upiId)}&pn=${encodeURIComponent(currentUser.name)}&cu=INR`;
    
    QRCode.toCanvas(qrCodeEl, upiLink, { width: 200, margin: 0 }, function(error) {
        if (error) console.error('Error generating QR code:', error);
    });
}

// Initialize QR code scanner
function initQrScanner() {
    const html5QrCode = new Html5Qrcode("qr-reader");
    const qrScanModal = document.getElementById('scanQrModal');
    
    if (!qrScanModal) return;
    
    // When modal is shown
    qrScanModal.addEventListener('shown.bs.modal', function () {
        // Start QR code scanning
        html5QrCode.start(
            { facingMode: "environment" },
            { fps: 10, qrbox: 250 },
            onScanSuccess,
            onScanError
        ).catch(err => {
            console.error("Error starting QR scanner:", err);
            showToast('Error', 'Could not access camera. Please check permissions.', 'danger');
        });
    });
    
    // When modal is hidden
    qrScanModal.addEventListener('hidden.bs.modal', function () {
        // Stop QR code scanning
        html5QrCode.stop().catch(err => {
            console.error("Error stopping QR scanner:", err);
        });
    });
    
    // Handle successful QR code scan
    function onScanSuccess(decodedText, decodedResult) {
        console.log(`Code scanned = ${decodedText}`, decodedResult);
        
        // Here you would typically parse the UPI link and process the payment
        // For demo, we'll just show an alert
        showToast('QR Code Scanned', 'Processing payment to: ' + decodedText, 'info');
        
        // Stop scanning after successful scan
        html5QrCode.stop().then(() => {
            // Hide the modal
            const modal = bootstrap.Modal.getInstance(document.getElementById('scanQrModal'));
            if (modal) modal.hide();
            
            // Show payment form with scanned UPI ID
            // This is a simplified example - in a real app, you would parse the UPI link
            // and pre-fill the recipient field in the send money form
            setTimeout(() => {
                const sendMoneyModal = new bootstrap.Modal(document.getElementById('sendMoneyModal'));
                document.getElementById('recipientMobile').value = decodedText;
                sendMoneyModal.show();
            }, 1000);
        }).catch(err => {
            console.error("Error stopping QR scanner:", err);
        });
    }
    
    // Handle scan errors
    function onScanError(errorMessage) {
        // Handle scan error
        console.warn(`Code scan error = ${errorMessage}`);
    }
}

// Copy UPI ID to clipboard
function copyUpiId() {
    navigator.clipboard.writeText(currentUser.upiId).then(() => {
        showToast('Copied!', 'UPI ID copied to clipboard', 'success');
    }).catch(err => {
        console.error('Failed to copy UPI ID:', err);
        showToast('Error', 'Failed to copy UPI ID', 'danger');
    });
}

// Show loading state for buttons
function showLoading(button, loadingText) {
    const submitBtn = button.querySelector('button[type="submit"]');
    if (!submitBtn) return;
    
    submitBtn.disabled = true;
    submitBtn.innerHTML = `
        <span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>
        ${loadingText}
    `;
}

// Hide loading state for buttons
function hideLoading(button, originalText) {
    const submitBtn = button.querySelector('button[type="submit"]');
    if (!submitBtn) return;
    
    submitBtn.disabled = false;
    submitBtn.textContent = originalText;
}

// Show toast notification
function showToast(title, message, type = 'info') {
    const toastContainer = document.createElement('div');
    toastContainer.className = 'position-fixed bottom-0 end-0 p-3';
    toastContainer.style.zIndex = '1100';
    
    const toastId = 'toast-' + Date.now();
    const toastClass = type === 'success' ? 'bg-success' : 
                      type === 'danger' ? 'bg-danger' :
                      type === 'warning' ? 'bg-warning' : 'bg-primary';
    
    const toastHTML = `
        <div id="${toastId}" class="toast show" role="alert" aria-live="assertive" aria-atomic="true">
            <div class="toast-header ${toastClass} text-white">
                <strong class="me-auto">${title}</strong>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="toast" aria-label="Close"></button>
            </div>
            <div class="toast-body">
                ${message}
            </div>
        </div>
    `;
    
    toastContainer.innerHTML = toastHTML;
    document.body.appendChild(toastContainer);
    
    // Auto-remove toast after 5 seconds
    setTimeout(() => {
        const toastElement = document.getElementById(toastId);
        if (toastElement) {
            toastElement.classList.remove('show');
            setTimeout(() => {
                toastContainer.remove();
            }, 300);
        }
    }, 5000);
}

// Close all modals when clicking outside
window.addEventListener('click', function(event) {
    if (event.target.classList.contains('modal')) {
        const modals = document.querySelectorAll('.modal');
        modals.forEach(modal => {
            const modalInstance = bootstrap.Modal.getInstance(modal);
            if (modalInstance) modalInstance.hide();
        });
    }
});

// Initialize tooltips
document.addEventListener('DOMContentLoaded', function() {
    const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });
});
