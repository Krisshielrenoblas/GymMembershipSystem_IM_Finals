<?php
/**
 * Member Portal - Allow members to view their information
 */

require_once 'config/database.php';
require_once 'classes/Member.php';

// Get member ID from session or URL
$member_id = $_GET['id'] ?? $_SESSION['member_id'] ?? 0;

if ($member_id <= 0) {
    header('Location: index.php');
    exit();
}

$member = new Member();
$member_data = $member->readOne($member_id);

if (!$member_data) {
    header('Location: index.php');
    exit();
}

// Calculate days until membership expires
$today = new DateTime();
$expiry_date = new DateTime($member_data['membership_end_date']);
$days_until_expiry = $today->diff($expiry_date)->days;
$membership_status = $days_until_expiry > 0 ? 'Active' : 'Expired';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Membership - FitZone Gym</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f5f5f5;
            line-height: 1.6;
        }
        
        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 1rem 0;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .nav-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .logo {
            font-size: 1.5rem;
            font-weight: bold;
        }
        
        .nav-links {
            display: flex;
            gap: 2rem;
            align-items: center;
        }
        
        .nav-links a {
            color: white;
            text-decoration: none;
            transition: opacity 0.3s;
        }
        
        .nav-links a:hover {
            opacity: 0.8;
        }
        
        .container {
            max-width: 1200px;
            margin: 2rem auto;
            padding: 0 2rem;
        }
        
        .member-card {
            background: white;
            border-radius: 10px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            padding: 2rem;
            margin-bottom: 2rem;
        }
        
        .member-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            padding-bottom: 1rem;
            border-bottom: 2px solid #f0f0f0;
        }
        
        .member-info {
            flex: 1;
        }
        
        .member-name {
            font-size: 1.8rem;
            font-weight: bold;
            color: #333;
            margin-bottom: 0.5rem;
        }
        
        .member-email {
            color: #666;
            font-size: 1rem;
        }
        
        .status-badge {
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-weight: bold;
            font-size: 0.9rem;
        }
        
        .status-active {
            background: #d4edda;
            color: #155724;
        }
        
        .status-expired {
            background: #f8d7da;
            color: #721c24;
        }
        
        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-top: 2rem;
        }
        
        .info-card {
            background: #f8f9fa;
            padding: 1.5rem;
            border-radius: 8px;
            border-left: 4px solid #667eea;
        }
        
        .info-card h3 {
            color: #667eea;
            margin-bottom: 0.5rem;
        }
        
        .info-card p {
            color: #666;
            margin-bottom: 0.5rem;
        }
        
        .info-card strong {
            color: #333;
        }
        
        .expiry-warning {
            background: #fff3cd;
            border: 1px solid #ffeaa7;
            color: #856404;
            padding: 1rem;
            border-radius: 8px;
            margin-top: 1rem;
            text-align: center;
        }
        
        .btn {
            display: inline-block;
            padding: 0.5rem 1rem;
            background: #667eea;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            margin-right: 0.5rem;
            transition: background 0.3s;
        }
        
        .btn:hover {
            background: #5a6fd8;
        }
        
        .btn-secondary {
            background: #6c757d;
        }
        
        .btn-secondary:hover {
            background: #5a6268;
        }
        
        .footer {
            background: #333;
            color: white;
            text-align: center;
            padding: 2rem;
            margin-top: 2rem;
        }
    </style>
</head>
<body>
    <header class="header">
        <div class="nav-container">
            <div class="logo">💪 FitZone Gym</div>
            <nav class="nav-links">
                <a href="index.php">Home</a>
                <a href="member_portal.php?id=<?php echo $member_id; ?>">My Membership</a>
                <a href="register.php">Register</a>
                <a href="admin/login.php">Admin</a>
            </nav>
        </div>
    </header>
    
    <div class="container">
        <div class="member-card">
            <div class="member-header">
                <div class="member-info">
                    <div class="member-name"><?php echo htmlspecialchars($member_data['first_name'] . ' ' . $member_data['last_name']); ?></div>
                    <div class="member-email"><?php echo htmlspecialchars($member_data['email']); ?></div>
                </div>
                <div class="status-badge <?php echo $membership_status === 'Active' ? 'status-active' : 'status-expired'; ?>">
                    <?php echo $membership_status; ?>
                </div>
            </div>
            
            <div class="info-grid">
                <div class="info-card">
                    <h3>📅 Membership Details</h3>
                    <p><strong>Type:</strong> <?php echo ucfirst($member_data['membership_type']); ?></p>
                    <p><strong>Start Date:</strong> <?php echo date('F j, Y', strtotime($member_data['membership_start_date'])); ?></p>
                    <p><strong>End Date:</strong> <?php echo date('F j, Y', strtotime($member_data['membership_end_date'])); ?></p>
                    <p><strong>Days Until Expiry:</strong> <?php echo $days_until_expiry; ?> days</p>
                </div>
                
                <div class="info-card">
                    <h3>📞 Contact Information</h3>
                    <p><strong>Phone:</strong> <?php echo htmlspecialchars($member_data['phone'] ?? 'Not provided'); ?></p>
                    <p><strong>Address:</strong> <?php echo htmlspecialchars($member_data['address'] ?? 'Not provided'); ?></p>
                    <p><strong>Member Since:</strong> <?php echo date('F j, Y', strtotime($member_data['created_at'])); ?></p>
                </div>
                
                <div class="info-card">
                    <h3>💳 Membership Benefits</h3>
                    <?php
                    switch ($member_data['membership_type']) {
                        case 'basic':
                            echo '<p>✓ Access to gym equipment</p>';
                            echo '<p>✓ Regular hours access</p>';
                            echo '<p>✓ Basic locker room</p>';
                            break;
                        case 'premium':
                            echo '<p>✓ All Basic features</p>';
                            echo '<p>✓ Unlimited group classes</p>';
                            echo '<p>✓ Extended hours access</p>';
                            echo '<p>✓ Premium locker room</p>';
                            break;
                        case 'vip':
                            echo '<p>✓ All Premium features</p>';
                            echo '<p>✓ 24/7 access</p>';
                            echo '<p>✓ Personal training sessions</p>';
                            echo '<p>✓ VIP lounge access</p>';
                            echo '<p>✓ Priority booking</p>';
                            break;
                    }
                    ?>
                </div>
            </div>
            
            <?php if ($days_until_expiry <= 7): ?>
                <div class="expiry-warning">
                    <strong>⚠️ Membership Expiring Soon!</strong><br>
                    Your membership expires in <?php echo $days_until_expiry; ?> days. Please renew soon to continue enjoying our facilities.
                </div>
            <?php endif; ?>
            
            <div style="margin-top: 2rem; text-align: center;">
                <a href="#" class="btn" onclick="window.print()">Print Membership</a>
                <a href="index.php" class="btn btn-secondary">Back to Home</a>
            </div>
        </div>
    </div>
    
    <footer class="footer">
        <div class="footer-content">
            <p>&copy; 2024 FitZone Gym. All rights reserved.</p>
            <p>Need help? Contact us at info@fitzone.com</p>
        </div>
    </footer>
</body>
</html>
