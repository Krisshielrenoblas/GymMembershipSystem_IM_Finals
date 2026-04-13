<?php
/**
 * User Registration Page
 * Handles new member registration with validation and security
 */

require_once 'config/database.php';
require_once 'classes/Member.php';

// Get member statistics for display
$member = new Member();
$statistics = $member->getStatistics();

// Get selected membership plan from URL
$selected_plan = $_GET['plan'] ?? '';

$errors = [];
$success = false;
$form_data = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $database = new Database();
    $member = new Member();
    
    // Sanitize and validate input
    $form_data = [
        'first_name' => $database->sanitizeInput($_POST['first_name'] ?? ''),
        'last_name' => $database->sanitizeInput($_POST['last_name'] ?? ''),
        'email' => $database->sanitizeInput($_POST['email'] ?? ''),
        'phone' => $database->sanitizeInput($_POST['phone'] ?? ''),
        'date_of_birth' => $_POST['date_of_birth'] ?? '',
        'address' => $database->sanitizeInput($_POST['address'] ?? ''),
        'membership_type' => $_POST['membership_type'] ?? 'basic',
        'membership_start_date' => $_POST['membership_start_date'] ?? date('Y-m-d'),
        'membership_end_date' => $_POST['membership_end_date'] ?? ''
    ];
    
    // Validate required fields
    $required_fields = ['first_name', 'last_name', 'email', 'date_of_birth', 'membership_type'];
    $validation_errors = InputValidator::validateRequired($form_data, $required_fields);
    $errors = array_merge($errors, $validation_errors);
    
    // Validate email format
    if (!empty($form_data['email']) && !$database->validateEmail($form_data['email'])) {
        $errors['email'] = 'Please enter a valid email address';
    }
    
    // Check if email already exists
    if (!empty($form_data['email']) && $member->emailExists($form_data['email'])) {
        $errors['email'] = 'Email address already registered';
    }
    
    // Validate name length
    if (!empty($form_data['first_name']) && !InputValidator::validateString($form_data['first_name'], 2, 50)) {
        $errors['first_name'] = 'First name must be between 2 and 50 characters';
    }
    
    if (!empty($form_data['last_name']) && !InputValidator::validateString($form_data['last_name'], 2, 50)) {
        $errors['last_name'] = 'Last name must be between 2 and 50 characters';
    }
    
    // Validate phone number
    if (!empty($form_data['phone']) && !InputValidator::validatePhone($form_data['phone'])) {
        $errors['phone'] = 'Please enter a valid phone number';
    }
    
    // Validate dates
    if (!empty($form_data['date_of_birth']) && !InputValidator::validateDate($form_data['date_of_birth'])) {
        $errors['date_of_birth'] = 'Please enter a valid date of birth';
    }
    
    // Calculate membership end date if not provided
    if (empty($form_data['membership_end_date'])) {
        $start_date = new DateTime($form_data['membership_start_date']);
        switch ($form_data['membership_type']) {
            case 'basic':
                $start_date->add(new DateInterval('P1M'));
                break;
            case 'premium':
                $start_date->add(new DateInterval('P1M'));
                break;
            case 'vip':
                $start_date->add(new DateInterval('P1M'));
                break;
        }
        $form_data['membership_end_date'] = $start_date->format('Y-m-d');
    }
    
    // Validate membership end date
    if (!InputValidator::validateDate($form_data['membership_end_date'])) {
        $errors['membership_end_date'] = 'Please enter a valid membership end date';
    }
    
    // Check if membership end date is after start date
    if (!empty($form_data['membership_start_date']) && !empty($form_data['membership_end_date'])) {
        $start = new DateTime($form_data['membership_start_date']);
        $end = new DateTime($form_data['membership_end_date']);
        if ($end <= $start) {
            $errors['membership_end_date'] = 'Membership end date must be after start date';
        }
    }
    
    // Set default status
    $form_data['status'] = 'active';
    
    // If no errors, create member
    if (empty($errors)) {
        if ($member->create($form_data)) {
            $success = true;
            $form_data = []; // Clear form on success
        } else {
            $errors['general'] = 'Registration failed. Please try again.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Gym Membership System</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }
        
        .container {
            max-width: 800px;
            margin: 0 auto;
            background: white;
            border-radius: 10px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.1);
            overflow: hidden;
        }
        
        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 2rem;
            text-align: center;
        }
        
        .header h1 {
            font-size: 2rem;
            margin-bottom: 0.5rem;
        }
        
        .header p {
            opacity: 0.9;
        }
        
        .form-container {
            padding: 2rem;
        }
        
        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-bottom: 1.5rem;
        }
        
        .form-group {
            margin-bottom: 1.5rem;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            color: #333;
            font-weight: 500;
        }
        
        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 0.75rem;
            border: 2px solid #e1e1e1;
            border-radius: 5px;
            font-size: 1rem;
            transition: border-color 0.3s;
        }
        
        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #667eea;
        }
        
        .form-group textarea {
            resize: vertical;
            min-height: 100px;
        }
        
        .error {
            color: #e74c3c;
            font-size: 0.85rem;
            margin-top: 0.25rem;
        }
        
        .alert {
            padding: 1rem;
            border-radius: 5px;
            margin-bottom: 1.5rem;
        }
        
        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        .btn {
            padding: 0.75rem 2rem;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 5px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: transform 0.2s;
            text-decoration: none;
            display: inline-block;
        }
        
        .btn:hover {
            transform: translateY(-2px);
        }
        
        .btn-secondary {
            background: #6c757d;
            margin-left: 1rem;
        }
        
        .nav-links {
            text-align: center;
            padding: 1.5rem;
            background: #f8f9fa;
        }
        
        .nav-links a {
            color: #667eea;
            text-decoration: none;
            margin: 0 1rem;
        }
        
        .nav-links a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Gym Membership Registration</h1>
            <p>Join our fitness community today!</p>
        </div>
        
        <div class="form-container">
            <?php if ($success): ?>
                <div class="alert alert-success">
                    <strong>Registration Successful!</strong> Your membership has been created. Welcome to our gym!
                </div>
            <?php endif; ?>
            
            <?php if (!empty($errors['general'])): ?>
                <div class="alert alert-error">
                    <?php echo htmlspecialchars($errors['general']); ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="form-grid">
                    <div class="form-group">
                        <label for="first_name">First Name *</label>
                        <input 
                            type="text" 
                            id="first_name" 
                            name="first_name" 
                            value="<?php echo htmlspecialchars($form_data['first_name'] ?? ''); ?>"
                            required
                        >
                        <?php if (!empty($errors['first_name'])): ?>
                            <div class="error"><?php echo htmlspecialchars($errors['first_name']); ?></div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="form-group">
                        <label for="last_name">Last Name *</label>
                        <input 
                            type="text" 
                            id="last_name" 
                            name="last_name" 
                            value="<?php echo htmlspecialchars($form_data['last_name'] ?? ''); ?>"
                            required
                        >
                        <?php if (!empty($errors['last_name'])): ?>
                            <div class="error"><?php echo htmlspecialchars($errors['last_name']); ?></div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="form-group">
                        <label for="email">Email Address *</label>
                        <input 
                            type="email" 
                            id="email" 
                            name="email" 
                            value="<?php echo htmlspecialchars($form_data['email'] ?? ''); ?>"
                            required
                        >
                        <?php if (!empty($errors['email'])): ?>
                            <div class="error"><?php echo htmlspecialchars($errors['email']); ?></div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="form-group">
                        <label for="phone">Phone Number</label>
                        <input 
                            type="tel" 
                            id="phone" 
                            name="phone" 
                            value="<?php echo htmlspecialchars($form_data['phone'] ?? ''); ?>"
                            placeholder="(123) 456-7890"
                        >
                        <?php if (!empty($errors['phone'])): ?>
                            <div class="error"><?php echo htmlspecialchars($errors['phone']); ?></div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="form-group">
                        <label for="date_of_birth">Date of Birth *</label>
                        <input 
                            type="date" 
                            id="date_of_birth" 
                            name="date_of_birth" 
                            value="<?php echo htmlspecialchars($form_data['date_of_birth'] ?? ''); ?>"
                            required
                        >
                        <?php if (!empty($errors['date_of_birth'])): ?>
                            <div class="error"><?php echo htmlspecialchars($errors['date_of_birth']); ?></div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="form-group">
                        <label for="membership_type">Membership Type *</label>
                        <select id="membership_type" name="membership_type" required>
                            <option value="basic" <?php echo ($form_data['membership_type'] ?? '') === 'basic' ? 'selected' : ''; ?>>
                                Basic - ₱1,499/month
                            </option>
                            <option value="premium" <?php echo ($form_data['membership_type'] ?? '') === 'premium' ? 'selected' : ''; ?>>
                                Premium - ₱2,499/month
                            </option>
                            <option value="vip" <?php echo ($form_data['membership_type'] ?? '') === 'vip' ? 'selected' : ''; ?>>
                                VIP - ₱3,999/month
                            </option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="membership_start_date">Membership Start Date *</label>
                        <input 
                            type="date" 
                            id="membership_start_date" 
                            name="membership_start_date" 
                            value="<?php echo htmlspecialchars($form_data['membership_start_date'] ?? date('Y-m-d')); ?>"
                            required
                        >
                    </div>
                    
                    <div class="form-group">
                        <label for="membership_end_date">Membership End Date</label>
                        <input 
                            type="date" 
                            id="membership_end_date" 
                            name="membership_end_date" 
                            value="<?php echo htmlspecialchars($form_data['membership_end_date'] ?? ''); ?>"
                        >
                        <?php if (!empty($errors['membership_end_date'])): ?>
                            <div class="error"><?php echo htmlspecialchars($errors['membership_end_date']); ?></div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="address">Address</label>
                    <textarea 
                        id="address" 
                        name="address" 
                        rows="4" 
                        placeholder="Enter your complete address"
                        style="width: 100%; padding: 0.75rem; border: 2px solid #e1e1e1; border-radius: 5px; font-size: 1rem; resize: vertical;"
                    ><?php echo htmlspecialchars($form_data['address'] ?? ''); ?></textarea>
                </div>
<div class="form-group">
                    <button type="submit" class="btn btn-primary" style="width: 100%; padding: 1rem;">Register Now</button>
                </div>
            </form>
        </div>
    </div>
    
    <script>
    // Auto-calculate membership end date based on start date
    document.getElementById('membership_start_date').addEventListener('change', function() {
        const startDate = new Date(this.value);
        const membershipType = document.getElementById('membership_type').value;
        
        // Add 1 month by default
        startDate.setMonth(startDate.getMonth() + 1);
        
        const endDate = startDate.toISOString().split('T')[0];
        document.getElementById('membership_end_date').value = endDate;
    });
    </script>
</body>
</html>
