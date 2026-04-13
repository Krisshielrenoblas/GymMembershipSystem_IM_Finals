<?php
/**
 * Contact Page - Gym contact information and contact form
 */

$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $subject = trim($_POST['subject'] ?? '');
    $message = trim($_POST['message'] ?? '');
    
    // Validate form data
    if (empty($name)) {
        $errors['name'] = 'Name is required';
    }
    
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Valid email is required';
    }
    
    if (empty($subject)) {
        $errors['subject'] = 'Subject is required';
    }
    
    if (empty($message)) {
        $errors['message'] = 'Message is required';
    }
    
    if (empty($errors)) {
        // Send email
        $to = 'info@fitzone.com';
        $subject = 'FitZone Gym - ' . ucfirst($subject);
        $headers = "From: " . $email . "\r\n";
        $headers .= "Reply-To: " . $email . "\r\n";
        $headers .= "MIME-Version: 1.0\r\n";
        $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
        
                
        $email_body = "
            <html>
            <body style='font-family: Arial, sans-serif; line-height: 1.6; color: #333;'>
                <div style='max-width: 600px; margin: 0 auto; padding: 20px; background: #f8f9fa; border-radius: 10px;'>
                    <h2 style='color: #667eea; margin-bottom: 20px;'>New Contact Form Submission</h2>
                    <table style='width: 100%; border-collapse: collapse;'>
                        <tr>
                            <td style='padding: 10px; border-bottom: 1px solid #ddd;'><strong>Name:</strong></td>
                            <td style='padding: 10px; border-bottom: 1px solid #ddd;'>" . htmlspecialchars($name) . "</td>
                        </tr>
                        <tr>
                            <td style='padding: 10px; border-bottom: 1px solid #ddd;'><strong>Email:</strong></td>
                            <td style='padding: 10px; border-bottom: 1px solid #ddd;'>" . htmlspecialchars($email) . "</td>
                        </tr>
                        <tr>
                            <td style='padding: 10px; border-bottom: 1px solid #ddd;'><strong>Subject:</strong></td>
                            <td style='padding: 10px; border-bottom: 1px solid #ddd;'>" . htmlspecialchars($subject) . "</td>
                        </tr>
                        <tr>
                            <td style='padding: 10px;'><strong>Message:</strong></td>
                            <td style='padding: 10px;'>" . nl2br(htmlspecialchars($message)) . "</td>
                        </tr>
                        <tr>
                            <td style='padding: 10px;'><strong>Date:</strong></td>
                            <td style='padding: 10px;'>" . date('F j, Y, g:i A') . "</td>
                        </tr>
                    </table>
                    <hr style='margin: 20px 0; border: none; border-top: 1px solid #ddd;'>
                    <p style='color: #666; font-size: 14px;'>This message was sent from the FitZone Gym contact form.</p>
                </div>
            </body>
            </html>
        ";
        
        // Try to send email with error handling
        $mail_sent = false;
        $error_detail = '';
        
        try {
            // Check if mail function is available
            if (function_exists('mail')) {
                // Additional headers to improve deliverability
                $headers .= "X-Mailer: PHP/" . phpversion() . "\r\n";
                $headers .= "X-Priority: 3\r\n";
                
                // Attempt to send email (suppress warning)
                $mail_sent = @mail($to, $subject, $email_body, $headers);
                
                if (!$mail_sent) {
                    $error_detail = 'Email function returned false';
                }
            } else {
                $error_detail = 'Mail function not available';
            }
        } catch (Exception $e) {
            $error_detail = $e->getMessage();
        }
        
        if ($mail_sent) {
            $success = true;
            // Clear form data after successful submission
            $name = $email = $subject = $message = '';
            $_POST = [];
        } else {
            // Fallback: Save message to database for admin to review
            try {
                require_once 'config/database.php';
                $db = new Database();
                $pdo = $db->getConnection();
                
                $stmt = $pdo->prepare("INSERT INTO contact_messages (name, email, subject, message, created_at) VALUES (?, ?, ?, ?, NOW())");
                $stmt->execute([$name, $email, $subject, $message]);
                
                $success = true;
                // Clear form data after successful submission
                $name = $email = $subject = $message = '';
                $_POST = [];
            } catch (Exception $e) {
                $errors['mail'] = 'Email service is temporarily unavailable. Please contact us directly at info@fitzone.com or call (032) 123-4567.';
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
    <title>Contact Us - FitZone Gym</title>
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
            color: #333;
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
            max-width: 800px;
            margin: 2rem auto;
            padding: 0 2rem;
        }
        
        .contact-card {
            background: white;
            border-radius: 10px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            padding: 2rem;
        }
        
        .contact-header {
            text-align: center;
            margin-bottom: 2rem;
        }
        
        .contact-header h1 {
            color: #333;
            margin-bottom: 0.5rem;
        }
        
        .contact-header p {
            color: #666;
        }
        
        .contact-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 2rem;
            margin-bottom: 2rem;
        }
        
        .contact-info {
            background: #f8f9fa;
            padding: 1.5rem;
            border-radius: 8px;
        }
        
        .contact-info h3 {
            color: #667eea;
            margin-bottom: 1rem;
        }
        
        .contact-info p {
            margin-bottom: 0.5rem;
        }
        
        .contact-form {
            background: #f8f9fa;
            padding: 1.5rem;
            border-radius: 8px;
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
            min-height: 120px;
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
        
        .btn:hover {
            transform: translateY(-2px);
        }
        
        .footer {
            background: #333;
            color: white;
            text-align: center;
            padding: 2rem;
            margin-top: 2rem;
        }
        
        .footer-links {
            display: flex;
            justify-content: center;
            gap: 2rem;
            margin-bottom: 1rem;
        }
        
        .footer-links a {
            color: white;
            text-decoration: none;
            opacity: 0.8;
            transition: opacity 0.3s;
        }
        
        .footer-links a:hover {
            opacity: 1;
        }
        
        @media (max-width: 768px) {
            .nav-links {
                flex-direction: column;
                gap: 0.5rem;
                align-items: flex-start;
                position: absolute;
                top: 100%;
                left: 0;
                right: 0;
                background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                padding: 1rem;
                border-radius: 0 0 10px 10px;
                z-index: 1000;
                display: none;
            }
            
            .nav-links.active {
                display: flex;
            }
            
            .menu-toggle {
                display: block;
                background: none;
                border: none;
                color: white;
                font-size: 1.5rem;
                cursor: pointer;
                padding: 0.5rem;
            }
        }
        
        @media (max-width: 768px) {
            .nav-links {
                flex-direction: column;
                gap: 0.5rem;
                align-items: flex-start;
            }
            
            .nav-links a {
                padding: 0.5rem 0;
                border-bottom: 1px solid rgba(255,255,255,0.1);
            }
            
            .nav-links a:last-child {
                border-bottom: none;
            }
        }
        
        @media (max-width: 768px) {
            .contact-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <header class="header">
        <div class="nav-container">
            <div class="logo">💪 FitZone Gym</div>
            <nav class="nav-links" id="navLinks">
                <a href="index.php">Home</a>
                <a href="register.php">Register</a>
                <a href="contact.php">Contact</a>
                <a href="admin/login.php">Admin</a>
            </nav>
        </div>
    </header>
    
    <div class="container">
        <div class="contact-card">
            <div class="contact-header">
                <h1>Get in Touch</h1>
                <p>Have questions about our memberships or facilities? We're here to help!</p>
            </div>
            
            <div class="contact-grid">
                <div class="contact-info">
                    <h3>📍 Visit Us</h3>
                    <p><strong>Address:</strong> 456 Fitness Avenue, Cebu City, Cebu 6000</p>
                    <p><strong>Phone:</strong> (032) 123-4567</p>
                    <p><strong>Email:</strong> info@fitzone.com</p>
                    <p><strong>Hours:</strong></p>
                    <p>Monday - Friday: 5:00 AM - 10:00 PM</p>
                    <p>Saturday - Sunday: 6:00 AM - 8:00 PM</p>
                </div>
                
                <div class="contact-form">
                    <h3>📧 Send us a Message</h3>
                    
                    <?php if ($success): ?>
                        <div class="alert alert-success">
                            <strong>Message Sent Successfully!</strong> We'll get back to you within 24 hours.
                        </div>
                    <?php endif; ?>
                    
                    <?php if (!empty($errors)): ?>
                        <div class="alert alert-error">
                            <strong>Please fix the following errors:</strong>
                            <ul>
                                <?php foreach ($errors as $error): ?>
                                    <li><?php echo htmlspecialchars($error); ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>
                    
                    <form method="POST">
                        <div class="form-group">
                            <label for="name">Your Name *</label>
                            <input 
                                type="text" 
                                id="name" 
                                name="name" 
                                value="<?php echo htmlspecialchars($_POST['name'] ?? ''); ?>"
                                required
                            >
                            <?php if (!empty($errors['name'])): ?>
                                <div class="error"><?php echo htmlspecialchars($errors['name']); ?></div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="form-group">
                            <label for="email">Email Address *</label>
                            <input 
                                type="email" 
                                id="email" 
                                name="email" 
                                value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>"
                                required
                            >
                            <?php if (!empty($errors['email'])): ?>
                                <div class="error"><?php echo htmlspecialchars($errors['email']); ?></div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="form-group">
                            <label for="subject">Subject *</label>
                            <select id="subject" name="subject" required>
                                <option value="">Select a subject</option>
                                <option value="membership" <?php echo (($_POST['subject'] ?? '') === 'membership' ? 'selected' : ''); ?>>Membership Inquiry</option>
                                <option value="technical" <?php echo (($_POST['subject'] ?? '') === 'technical' ? 'selected' : ''); ?>>Technical Support</option>
                                <option value="feedback" <?php echo (($_POST['subject'] ?? '') === 'feedback' ? 'selected' : ''); ?>>Feedback</option>
                                <option value="other" <?php echo (($_POST['subject'] ?? '') === 'other' ? 'selected' : ''); ?>>Other</option>
                            </select>
                            <?php if (!empty($errors['subject'])): ?>
                                <div class="error"><?php echo htmlspecialchars($errors['subject']); ?></div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="form-group">
                            <label for="message">Message *</label>
                            <textarea 
                                id="message" 
                                name="message" 
                                required
                            ><?php echo htmlspecialchars($_POST['message'] ?? ''); ?></textarea>
                            <?php if (!empty($errors['message'])): ?>
                                <div class="error"><?php echo htmlspecialchars($errors['message']); ?></div>
                            <?php endif; ?>
                        </div>
                        
                        <button type="submit" class="btn">Send Message</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
    
    <footer class="footer">
        <div class="footer-content">
            <div class="footer-links">
                <a href="index.php">Home</a>
                <a href="register.php">Register</a>
                <a href="admin/login.php">Admin</a>
            </div>
            <p>&copy; 2024 FitZone Gym. All rights reserved.</p>
            <p>Building stronger communities, one workout at a time.</p>
        </div>
    </footer>
    <script>
    function toggleMenu() {
        const navLinks = document.getElementById('navLinks');
        const menuToggle = document.querySelector('.menu-toggle');
        
        if (navLinks.style.display === 'flex') {
            navLinks.style.display = 'none';
            menuToggle.innerHTML = '☰';
        } else {
            navLinks.style.display = 'flex';
            menuToggle.innerHTML = '✕';
        }
    }
</script>
</body>
</html>
