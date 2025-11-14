<?php
require_once 'includes/config.php';

// Redirect to dashboard if already logged in
if (is_logged_in()) {
    header('Location: /dashboard.php');
    exit();
}

$error = '';
$success = '';

// Process registration form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = sanitize_input($_POST['name']);
    $mobile = sanitize_input($_POST['mobile']);
    $email = sanitize_input($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Validate inputs
    if (empty($name) || empty($mobile) || empty($email) || empty($password) || empty($confirm_password)) {
        $error = 'All fields are required.';
    } elseif (!preg_match('/^[0-9]{10}$/', $mobile)) {
        $error = 'Please enter a valid 10-digit mobile number.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif (strlen($password) < 8) {
        $error = 'Password must be at least 8 characters long.';
    } elseif ($password !== $confirm_password) {
        $error = 'Passwords do not match.';
    } else {
        // Check if mobile or email already exists
        $stmt = $conn->prepare("SELECT id FROM users WHERE mobile = ? OR email = ?");
        $stmt->bind_param("ss", $mobile, $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $error = 'Mobile number or email already registered.';
        } else {
            // Hash the password
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $upi_id = strtolower(str_replace(' ', '.', $name)) . rand(100, 999) . '@paytmclone';
            
            // Insert new user into database
            $stmt = $conn->prepare("INSERT INTO users (name, mobile, email, password, upi_id, created_at) VALUES (?, ?, ?, ?, ?, NOW())");
            $stmt->bind_param("sssss", $name, $mobile, $email, $hashed_password, $upi_id);
            
            if ($stmt->execute()) {
                $user_id = $stmt->insert_id;
                
                // Create a wallet for the user
                $stmt = $conn->prepare("INSERT INTO wallets (user_id, balance, created_at) VALUES (?, 0, NOW())");
                $stmt->bind_param("i", $user_id);
                
                if ($stmt->execute()) {
                    $success = 'Registration successful! You can now login with your credentials.';
                    // Clear form
                    $_POST = [];
                } else {
                    // If wallet creation fails, delete the user to maintain data consistency
                    $conn->query("DELETE FROM users WHERE id = $user_id");
                    $error = 'Error creating wallet. Please try again.';
                }
            } else {
                $error = 'Registration failed. Please try again.';
            }
        }
        
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Paytm Clone</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="css/style.css">
    <style>
        .register-container {
            max-width: 500px;
            margin: 50px auto;
            padding: 2rem;
            background: white;
            border-radius: 10px;
            box-shadow: 0 0 20px rgba(0, 0, 0, 0.1);
        }
        .register-logo {
            text-align: center;
            margin-bottom: 1.5rem;
        }
        .register-logo i {
            font-size: 2.5rem;
            color: #00baf2;
        }
        .register-logo h1 {
            margin-top: 0.5rem;
            font-size: 1.8rem;
            font-weight: 700;
            color: #333;
        }
        .form-control:focus {
            border-color: #00baf2;
            box-shadow: 0 0 0 0.25rem rgba(0, 186, 242, 0.25);
        }
        .btn-primary {
            background-color: #00baf2;
            border-color: #00baf2;
            padding: 0.75rem;
            font-weight: 500;
        }
        .btn-primary:hover {
            background-color: #0099cc;
            border-color: #0099cc;
        }
        .login-link {
            text-align: center;
            margin-top: 1.5rem;
            color: #6c757d;
        }
        .login-link a {
            color: #00baf2;
            text-decoration: none;
        }
        .login-link a:hover {
            text-decoration: underline;
        }
        .password-requirements {
            font-size: 0.85rem;
            color: #6c757d;
            margin-top: 0.25rem;
        }
        .password-requirements ul {
            padding-left: 1.25rem;
            margin-bottom: 0;
        }
        .password-requirements li {
            margin-bottom: 0.25rem;
        }
        .password-requirements .valid {
            color: #28a745;
        }
        .password-requirements .invalid {
            color: #dc3545;
        }
        .password-strength {
            height: 5px;
            margin-top: 0.5rem;
            background-color: #e9ecef;
            border-radius: 3px;
            overflow: hidden;
        }
        .password-strength-bar {
            height: 100%;
            width: 0%;
            transition: width 0.3s ease;
        }
    </style>
</head>
<body class="bg-light">
    <div class="container">
        <div class="register-container">
            <div class="register-logo">
                <i class="fas fa-wallet"></i>
                <h1>Create Account</h1>
                <p class="text-muted">Join Paytm Clone for fast and secure payments</p>
            </div>
            
            <?php if (!empty($error)): ?>
                <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            
            <?php if (!empty($success)): ?>
                <div class="alert alert-success">
                    <?php echo htmlspecialchars($success); ?>
                    <a href="login.php" class="alert-link">Click here to login</a>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="" id="registrationForm">
                <div class="row">
                    <div class="col-md-12 mb-3">
                        <label for="name" class="form-label">Full Name</label>
                        <input type="text" class="form-control" id="name" name="name" required 
                               placeholder="Enter your full name" value="<?php echo isset($_POST['name']) ? htmlspecialchars($_POST['name']) : ''; ?>">
                    </div>
                </div>
                
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="mobile" class="form-label">Mobile Number</label>
                        <div class="input-group">
                            <span class="input-group-text">+91</span>
                            <input type="tel" class="form-control" id="mobile" name="mobile" required 
                                   placeholder="Enter mobile number" maxlength="10" 
                                   value="<?php echo isset($_POST['mobile']) ? htmlspecialchars($_POST['mobile']) : ''; ?>">
                        </div>
                    </div>
                    
                    <div class="col-md-6 mb-3">
                        <label for="email" class="form-label">Email Address</label>
                        <input type="email" class="form-control" id="email" name="email" required 
                               placeholder="Enter email address" 
                               value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
                    </div>
                </div>
                
                <div class="mb-3">
                    <label for="password" class="form-label">Password</label>
                    <div class="input-group">
                        <input type="password" class="form-control" id="password" name="password" required 
                               placeholder="Create a password">
                        <button class="btn btn-outline-secondary toggle-password" type="button">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                    <div class="password-strength mt-2">
                        <div class="password-strength-bar" id="passwordStrengthBar"></div>
                    </div>
                    <div class="password-requirements">
                        <p class="mb-1 mt-2">Password must contain:</p>
                        <ul class="list-unstyled">
                            <li id="lengthRequirement">
                                <i class="fas fa-check-circle valid d-none"></i>
                                <i class="fas fa-times-circle invalid"></i>
                                At least 8 characters
                            </li>
                            <li id="uppercaseRequirement">
                                <i class="fas fa-check-circle valid d-none"></i>
                                <i class="fas fa-times-circle invalid"></i>
                                At least one uppercase letter
                            </li>
                            <li id="numberRequirement">
                                <i class="fas fa-check-circle valid d-none"></i>
                                <i class="fas fa-times-circle invalid"></i>
                                At least one number
                            </li>
                        </ul>
                    </div>
                </div>
                
                <div class="mb-4">
                    <label for="confirm_password" class="form-label">Confirm Password</label>
                    <div class="input-group">
                        <input type="password" class="form-control" id="confirm_password" name="confirm_password" required 
                               placeholder="Confirm your password">
                        <button class="btn btn-outline-secondary toggle-password" type="button">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                    <div class="invalid-feedback" id="passwordMatchFeedback">
                        Passwords do not match.
                    </div>
                </div>
                
                <div class="form-check mb-4">
                    <input class="form-check-input" type="checkbox" id="terms" name="terms" required>
                    <label class="form-check-label" for="terms">
                        I agree to the <a href="#" class="text-primary">Terms of Service</a> and 
                        <a href="#" class="text-primary">Privacy Policy</a>
                    </label>
                </div>
                
                <button type="submit" class="btn btn-primary w-100" id="submitBtn">Create Account</button>
                
                <div class="login-link">
                    Already have an account? <a href="login.php">Sign in</a>
                </div>
            </form>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Toggle password visibility
        document.querySelectorAll('.toggle-password').forEach(button => {
            button.addEventListener('click', function() {
                const passwordInput = this.parentElement.querySelector('input');
                const icon = this.querySelector('i');
                
                if (passwordInput.type === 'password') {
                    passwordInput.type = 'text';
                    icon.classList.remove('fa-eye');
                    icon.classList.add('fa-eye-slash');
                } else {
                    passwordInput.type = 'password';
                    icon.classList.remove('fa-eye-slash');
                    icon.classList.add('fa-eye');
                }
            });
        });
        
        // Format mobile number input
        document.getElementById('mobile').addEventListener('input', function(e) {
            let value = e.target.value.replace(/\D/g, '');
            e.target.value = value;
        });
        
        // Password strength checker
        const passwordInput = document.getElementById('password');
        const confirmPasswordInput = document.getElementById('confirm_password');
        const submitBtn = document.getElementById('submitBtn');
        const passwordStrengthBar = document.getElementById('passwordStrengthBar');
        
        // Password requirements elements
        const lengthRequirement = document.getElementById('lengthRequirement');
        const uppercaseRequirement = document.getElementById('uppercaseRequirement');
        const numberRequirement = document.getElementById('numberRequirement');
        
        // Icons
        const lengthValidIcon = lengthRequirement.querySelector('.valid');
        const lengthInvalidIcon = lengthRequirement.querySelector('.invalid');
        const uppercaseValidIcon = uppercaseRequirement.querySelector('.valid');
        const uppercaseInvalidIcon = uppercaseRequirement.querySelector('.invalid');
        const numberValidIcon = numberRequirement.querySelector('.valid');
        const numberInvalidIcon = numberRequirement.querySelector('.invalid');
        
        function checkPasswordStrength(password) {
            let strength = 0;
            let messages = [];
            
            // Check length
            if (password.length >= 8) {
                strength += 33;
                lengthValidIcon.classList.remove('d-none');
                lengthInvalidIcon.classList.add('d-none');
            } else {
                lengthValidIcon.classList.add('d-none');
                lengthInvalidIcon.classList.remove('d-none');
            }
            
            // Check for uppercase letters
            if (/[A-Z]/.test(password)) {
                strength += 33;
                uppercaseValidIcon.classList.remove('d-none');
                uppercaseInvalidIcon.classList.add('d-none');
            } else {
                uppercaseValidIcon.classList.add('d-none');
                uppercaseInvalidIcon.classList.remove('d-none');
            }
            
            // Check for numbers
            if (/[0-9]/.test(password)) {
                strength += 34; // Slightly more weight to reach 100%
                numberValidIcon.classList.remove('d-none');
                numberInvalidIcon.classList.add('d-none');
            } else {
                numberValidIcon.classList.add('d-none');
                numberInvalidIcon.classList.remove('d-none');
            }
            
            // Update strength bar
            passwordStrengthBar.style.width = strength + '%';
            
            // Update strength bar color
            if (strength < 50) {
                passwordStrengthBar.style.backgroundColor = '#dc3545'; // Red
            } else if (strength < 80) {
                passwordStrengthBar.style.backgroundColor = '#ffc107'; // Yellow
            } else {
                passwordStrengthBar.style.backgroundColor = '#28a745'; // Green
            }
            
            return strength;
        }
        
        // Check password match
        function checkPasswordMatch() {
            const password = passwordInput.value;
            const confirmPassword = confirmPasswordInput.value;
            
            if (confirmPassword === '') {
                confirmPasswordInput.classList.remove('is-invalid', 'is-valid');
                return false;
            }
            
            if (password !== confirmPassword) {
                confirmPasswordInput.classList.add('is-invalid');
                confirmPasswordInput.classList.remove('is-valid');
                return false;
            } else {
                confirmPasswordInput.classList.remove('is-invalid');
                confirmPasswordInput.classList.add('is-valid');
                return true;
            }
        }
        
        // Event listeners
        passwordInput.addEventListener('input', function() {
            checkPasswordStrength(this.value);
            checkPasswordMatch();
        });
        
        confirmPasswordInput.addEventListener('input', checkPasswordMatch);
        
        // Form validation
        document.getElementById('registrationForm').addEventListener('submit', function(e) {
            if (!checkPasswordMatch()) {
                e.preventDefault();
                confirmPasswordInput.classList.add('is-invalid');
            }
            
            const password = passwordInput.value;
            if (password.length < 8 || !/[A-Z]/.test(password) || !/[0-9]/.test(password)) {
                e.preventDefault();
                alert('Please ensure your password meets all requirements.');
            }
        });
        
        // Initial check
        checkPasswordStrength('');
    </script>
</body>
</html>
