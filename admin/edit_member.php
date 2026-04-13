<?php
require_once 'auth.php';
require_once __DIR__ . '/../classes/Member.php';

// Require authentication
$auth = new AdminAuth();
$auth->requireAuth();
$auth->checkSessionTimeout();

// Get member ID from URL
$member_id = intval($_GET['id'] ?? 0);
if ($member_id <= 0) {
    header('Location: dashboard.php');
    exit();
}

// Initialize member class
$member = new Member();

// Get member data
$member_data = $member->readOne($member_id);
if (!$member_data) {
    header('Location: dashboard.php');
    exit();
}

$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $database = new Database();
    
    // Sanitize and validate input
    $form_data = [
        'first_name' => $database->sanitizeInput($_POST['first_name'] ?? ''),
        'last_name' => $database->sanitizeInput($_POST['last_name'] ?? ''),
        'email' => $database->sanitizeInput($_POST['email'] ?? ''),
        'phone' => $database->sanitizeInput($_POST['phone'] ?? ''),
        'date_of_birth' => $_POST['date_of_birth'] ?? '',
        'address' => $database->sanitizeInput($_POST['address'] ?? ''),
        'membership_type' => $_POST['membership_type'] ?? 'basic',
        'membership_start_date' => $_POST['membership_start_date'] ?? '',
        'membership_end_date' => $_POST['membership_end_date'] ?? '',
        'status' => $_POST['status'] ?? 'active'
    ];
    
    // Validate required fields
    $required_fields = ['first_name', 'last_name', 'email', 'date_of_birth', 'membership_type'];
    $validation_errors = InputValidator::validateRequired($form_data, $required_fields);
    $errors = array_merge($errors, $validation_errors);
    
    // Validate email format
    if (!empty($form_data['email']) && !$database->validateEmail($form_data['email'])) {
        $errors['email'] = 'Please enter a valid email address';
    }
    
    // Check if email exists (excluding current member)
    if (!empty($form_data['email']) && $member->emailExists($form_data['email'], $member_id)) {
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
    
    if (!InputValidator::validateDate($form_data['membership_start_date'])) {
        $errors['membership_start_date'] = 'Please enter a valid membership start date';
    }
    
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
    
    // If no errors, update member
    if (empty($errors)) {
        if ($member->update($member_id, $form_data)) {
            $success = true;
            $member_data = array_merge($member_data, $form_data); // Update display data
        } else {
            $errors['general'] = 'Update failed. Please try again.';
        }
    } else {
        // Use form data for display on error
        $member_data = array_merge($member_data, $form_data);
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Member - Gym Membership System</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f5f5f5;
            min-height: 100vh;
        }
        
        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 1rem 2rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .header-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
            max-width: 1200px;
            margin: 0 auto;
        }
        
        .header h1 {
            font-size: 1.5rem;
        }
        
        .header-actions {
            display: flex;
            gap: 1rem;
            align-items: center;
        }
        
        .btn {
            padding: 0.5rem 1rem;
            background: rgba(255,255,255,0.2);
            color: white;
            border: 1px solid rgba(255,255,255,0.3);
            border-radius: 5px;
            text-decoration: none;
            font-size: 0.9rem;
            transition: background 0.3s;
        }
        
        .btn:hover {
            background: rgba(255,255,255,0.3);
        }
        
        .container {
            max-width: 800px;
            margin: 2rem auto;
            padding: 0 2rem;
        }
        
        .form-container {
            background: white;
            padding: 2rem;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .form-header {
            margin-bottom: 2rem;
            padding-bottom: 1rem;
            border-bottom: 2px solid #f0f0f0;
        }
        
        .form-header h2 {
            color: #333;
            margin-bottom: 0.5rem;
        }
        
        .form-header p {
            color: #666;
            font-size: 0.9rem;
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
        
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            padding: 0.75rem 2rem;
            border-radius: 5px;
            cursor: pointer;
            font-size: 1rem;
            font-weight: 600;
            transition: transform 0.2s;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
        }
        
        .btn-secondary {
            background: #6c757d;
            color: white;
            border: none;
            padding: 0.75rem 2rem;
            border-radius: 5px;
            cursor: pointer;
            font-size: 1rem;
            font-weight: 600;
            text-decoration: none;
            display: inline-block;
            margin-left: 1rem;
        }
        
        .form-actions {
            text-align: center;
            margin-top: 2rem;
        }
        
        .member-info {
            background: #f8f9fa;
            padding: 1rem;
            border-radius: 5px;
            margin-bottom: 2rem;
        }
        
        .member-info h3 {
            color: #667eea;
            margin-bottom: 0.5rem;
        }
        
        .member-info p {
            color: #666;
            font-size: 0.9rem;
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="header-content">
            <h1>Edit Member</h1>
            <div class="header-actions">
                <a href="dashboard.php" class="btn">← Back to Dashboard</a>
                <a href="?action=logout" class="btn">Logout</a>
            </div>
        </div>
    </div>
    
    <div class="container">
        <div class="form-container">
            <div class="member-info">
                <h3>Member ID: #<?php echo $member_data['id']; ?></h3>
                <p>Member since: <?php echo date('F j, Y', strtotime($member_data['created_at'])); ?></p>
            </div>
            
            <div class="form-header">
                <h2>Edit Member Information</h2>
                <p>Update the member's personal and membership details</p>
            </div>
            
            <?php if ($success): ?>
                <div class="alert alert-success">
                    <strong>Success!</strong> Member information has been updated successfully.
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
                            value="<?php echo htmlspecialchars($member_data['first_name']); ?>"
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
                            value="<?php echo htmlspecialchars($member_data['last_name']); ?>"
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
                            value="<?php echo htmlspecialchars($member_data['email']); ?>"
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
                            value="<?php echo htmlspecialchars($member_data['phone'] ?? ''); ?>"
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
                            value="<?php echo htmlspecialchars($member_data['date_of_birth']); ?>"
                            required
                        >
                        <?php if (!empty($errors['date_of_birth'])): ?>
                            <div class="error"><?php echo htmlspecialchars($errors['date_of_birth']); ?></div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="form-group">
                        <label for="membership_type">Membership Type *</label>
                        <select id="membership_type" name="membership_type" required>
                            <option value="basic" <?php echo $member_data['membership_type'] === 'basic' ? 'selected' : ''; ?>>
                                Basic - $29.99/month
                            </option>
                            <option value="premium" <?php echo $member_data['membership_type'] === 'premium' ? 'selected' : ''; ?>>
                                Premium - $49.99/month
                            </option>
                            <option value="vip" <?php echo $member_data['membership_type'] === 'vip' ? 'selected' : ''; ?>>
                                VIP - $79.99/month
                            </option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="membership_start_date">Membership Start Date *</label>
                        <input 
                            type="date" 
                            id="membership_start_date" 
                            name="membership_start_date" 
                            value="<?php echo htmlspecialchars($member_data['membership_start_date']); ?>"
                            required
                        >
                        <?php if (!empty($errors['membership_start_date'])): ?>
                            <div class="error"><?php echo htmlspecialchars($errors['membership_start_date']); ?></div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="form-group">
                        <label for="membership_end_date">Membership End Date *</label>
                        <input 
                            type="date" 
                            id="membership_end_date" 
                            name="membership_end_date" 
                            value="<?php echo htmlspecialchars($member_data['membership_end_date']); ?>"
                            required
                        >
                        <?php if (!empty($errors['membership_end_date'])): ?>
                            <div class="error"><?php echo htmlspecialchars($errors['membership_end_date']); ?></div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="form-group">
                        <label for="status">Status *</label>
                        <select id="status" name="status" required>
                            <option value="active" <?php echo $member_data['status'] === 'active' ? 'selected' : ''; ?>>
                                Active
                            </option>
                            <option value="expired" <?php echo $member_data['status'] === 'expired' ? 'selected' : ''; ?>>
                                Expired
                            </option>
                            <option value="suspended" <?php echo $member_data['status'] === 'suspended' ? 'selected' : ''; ?>>
                                Suspended
                            </option>
                        </select>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="address">Address</label>
                    <textarea 
                        id="address" 
                        name="address" 
                        placeholder="Enter full address"
                    ><?php echo htmlspecialchars($member_data['address'] ?? ''); ?></textarea>
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn-primary">Update Member</button>
                    <a href="dashboard.php" class="btn-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</body>
</html>
