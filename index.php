<?php
/**
 * Main Page - Gym Membership System
 * User-facing interface with gym information and registration access
 */

require_once 'config/database.php';
require_once 'classes/Member.php';

// Get member statistics for display
$member = new Member();
$statistics = $member->getStatistics();

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FitZone Gym - Membership System</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            line-height: 1.6;
            color: #333;
        }
        
        .header {
            background: linear-gradient(135deg, #2c3e50 0%, #8b5cf6 100%);
            color: white;
            padding: 1rem 0;
            position: fixed;
            width: 100%;
            top: 0;
            z-index: 1000;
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
                border-radius: 0 0 10px 10px rgba(0,0,0,0.1);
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
        
        .btn {
            padding: 0.75rem 2rem;
            background: linear-gradient(135deg, #8e53f3 0%, #c748f2 100%);
            color: white;
            border: none;
            border-radius: 30px;
            text-decoration: none;
            font-weight: 600;
            font-size: 1rem;
            letter-spacing: 0.5px;
            transition: all 0.3s;
            box-shadow: 0 4px 15px rgba(142, 83, 243, 0.3);
            position: relative;
            overflow: hidden;
        }
        
        .btn:hover {
            background: linear-gradient(135deg, #c748f2 0%, #8e53f3 100%);
            transform: translateY(-3px) scale(1.05);
            box-shadow: 0 6px 20px rgba(142, 83, 243, 0.4);
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #ff69b4 0%, #8b5cf6 100%);
            box-shadow: 0 4px 20px rgba(255, 105, 180, 0.4);
            animation: sparkle 2s ease-in-out infinite alternate, pulse 1.5s infinite;
            border: 3px solid rgba(139, 92, 246, 0.9);
            position: relative;
            overflow: hidden;
            border-radius: 25px;
        }
        
        .btn-primary:hover {
            background: linear-gradient(135deg, #8b5cf6 0%, #ff69b4 100%);
            box-shadow: 0 8px 25px rgba(139, 92, 246, 0.6);
            transform: translateY(-4px) scale(1.08);
            border: 3px solid rgba(255, 255, 255, 1);
        }
        
        .btn-primary::before {
            content: '';
            position: absolute;
            top: -50%; 
            left: -50%;
            width: 200%;
            height: 200%;
            background: linear-gradient(45deg, transparent, rgba(190, 94, 216, 0.3), transparent);
            transform: rotate(45deg);
            animation: shine 3s infinite;
        }
        
        @keyframes glow {
            0% {
                box-shadow: 0 4px 20px rgba(255, 0, 110, 0.5);
            }
            100% {
                box-shadow: 0 4px 30px rgba(255, 0, 110, 0.8);
            }
        }
        
        @keyframes shine {
            0% {
                transform: translateX(-100%) translateY(-100%) rotate(45deg);
            }
            100% {
                transform: translateX(100%) translateY(100%) rotate(45deg);
            }
        }
        
        @keyframes sparkle {
            0% {
                box-shadow: 0 4px 20px rgba(255, 105, 180, 0.4), 0 0 10px rgba(255, 192, 203, 0.6);
            }
            25% {
                box-shadow: 0 4px 20px rgba(255, 105, 180, 0.4), 0 0 15px rgba(255, 192, 203, 0.8);
            }
            50% {
                box-shadow: 0 4px 20px rgba(255, 105, 180, 0.4), 0 0 20px rgba(255, 192, 203, 1);
            }
            75% {
                box-shadow: 0 4px 20px rgba(255, 105, 180, 0.4), 0 0 15px rgba(255, 192, 203, 0.8);
            }
            100% {
                box-shadow: 0 4px 20px rgba(255, 105, 180, 0.4), 0 0 10px rgba(255, 192, 203, 0.6);
            }
        }
        
        @keyframes pulse {
            0% {
                box-shadow: 0 4px 15px rgba(255, 107, 107, 0.3);
            }
            50% {
                box-shadow: 0 4px 15px rgba(255, 107, 107, 0.5);
            }
            100% {
                box-shadow: 0 4px 15px rgba(255, 107, 107, 0.3);
            }
        }
        
        .btn-primary {
            background: white;
            color: #b996f5
            border: none;
        }
        
        .btn-primary:hover {
            background: #b996f5;
        }
        
        .hero {
            background: linear-gradient(135deg, #1a1a1a 0%, #2c3e50 100%);
            color: white;
            padding: 8rem 2rem 4rem;
            text-align: center;
            margin-top: 60px;
            position: relative;
        }
        
        .hero::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(135deg, rgba(255, 105, 180, 0.1) 0%, rgba(139, 92, 246, 0.1) 100%);
            pointer-events: none;
        }
        
        .hero h1 {
            font-size: 3rem;
            margin-bottom: 1rem;
            animation: fadeInUp 1s ease-out;
        }
        
        .hero p {
            font-size: 1.2rem;
            margin-bottom: 2rem;
            opacity: 0.9;
            animation: fadeInUp 1s ease-out 0.2s both;
        }
        
        .hero-buttons {
            display: flex;
            gap: 1rem;
            justify-content: center;
            flex-wrap: wrap;
            animation: fadeInUp 1s ease-out 0.4s both;
        }
        
        .btn-large {
            padding: 1rem 2rem;
            font-size: 1.1rem;
            border-radius: 30px;
        }
        
        .section {
            padding: 4rem 2rem;
            max-width: 1200px;
            margin: 0 auto;
        }
        
        .section h2 {
            text-align: center;
            font-size: 2.5rem;
            margin-bottom: 3rem;
            color: #333;
        }
        
        .features {
            background: #1a1a1a;
        }
        
        .features-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 2rem;
        }
        
        .feature-card {
            background: white;
            padding: 2rem;
            border-radius: 10px;
            border: 2px solid #8b5cf6;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            text-align: center;
            transition: transform 0.3s;
        }
        
        .feature-card:hover {
            transform: translateY(-5px);
        }
        
        .feature-icon {
            font-size: 3rem;
            margin-bottom: 1rem;
        }
        
        .feature-card h3 {
            margin-bottom: 1rem;
            color: #8b5cf6;
        }
        
        .membership-plans {
            background: #1a1a1a;
        }
        
        .plans-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 2rem;
            margin-bottom: 3rem;
        }
        
        .plan-card {
            background: white;
            border: 2px solid #8b5cf6;
            border-radius: 10px;
            padding: 2rem;
            text-align: center;
            transition: all 0.3s;
            position: relative;
        }
        
        .plan-card.featured {
            border-color: #8b5cf6;
            transform: scale(1.05);
            box-shadow: 0 10px 30px rgba(139, 92, 246, 0.2);
        }
        
        .plan-card:hover {
            border-color: #8b5cf6;
            transform: translateY(-5px);
        }
        
        .plan-card.featured:hover {
            transform: scale(1.05) translateY(-5px);
        }
        
        .plan-name {
            font-size: 1.5rem;
            font-weight: bold;
            margin-bottom: 0.5rem;
            color: #333;
        }
        
        .plan-price {
            font-size: 2.5rem;
            font-weight: bold;
            color: #8b5cf6;
            margin-bottom: 0.5rem;
        }
        
        .plan-price span {
            font-size: 1rem;
            color: #666;
        }
        
        .plan-features {
            list-style: none;
            margin: 2rem 0;
        }
        
        .plan-features li {
            padding: 0.5rem 0;
            border-bottom: 1px solid #f0f0f0;
        }
        
        .plan-features li:last-child {
            border-bottom: none;
        }
        
        .stats {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 4rem 2rem;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 2rem;
            text-align: center;
        }
        
        .stat-item {
            padding: 2rem;
        }
        
        .stat-number {
            font-size: 3rem;
            font-weight: bold;
            margin-bottom: 0.5rem;
        }
        
        .stat-label {
            font-size: 1.1rem;
            opacity: 0.9;
        }
        
        .footer {
            background: #333;
            color: white;
            text-align: center;
            padding: 2rem;
        }
        
        .footer-content {
            max-width: 1200px;
            margin: 0 auto;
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
        
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        @media (max-width: 768px) {
            .hero h1 {
                font-size: 2rem;
            }
            
            .nav-links {
                gap: 1rem;
            }
            
            .plans-grid {
                grid-template-columns: 1fr;
            }
            
            .plan-card.featured {
                transform: scale(1);
            }
        }
    </style>
</head>
<body>
    <!-- Header Navigation -->
    <header class="header">
        <div class="nav-container">
            <div class="logo">💪 FitZone Gym</div>
            <nav class="nav-links" id="navLinks">
                <a href="#home">Home</a>
                <a href="#features">Features</a>
                <a href="#membership">Membership</a>
                <a href="contact.php">Contact</a>
                <a href="register.php" class="btn btn-primary">
    <span style="position: relative; z-index: 2; text-shadow: 0 0 10px rgba(255, 255, 255, 0.5);">💖 JOIN NOW</span>
</a>
                <a href="admin/login.php">Admin</a>
            </nav>
        </div>
    </header>
    
    <!-- Hero Section -->
    <section id="home" class="hero">
        <h1>Transform Your Body, Transform Your Life</h1>
        <p>Join FitZone Gym and start your fitness journey today with state-of-the-art equipment and expert trainers</p>
        <div class="hero-buttons">
            <a href="register.php" class="btn btn-primary btn-large">
                <span style="position: relative; z-index: 2; text-shadow: 0 0 10px rgba(255, 255, 255, 0.5);">💖 Start Your Journey</span>
            </a>
            <a href="#membership" class="btn btn-large">
                <span style="position: relative; z-index: 2;">📋 View Plans</span>
            </a>
        </div>
    </section>
    
    <!-- Features Section -->
    <section id="features" class="section features">
        <h2>Why Choose FitZone Gym?</h2>
        <div class="features-grid">
            <div class="feature-card">
                <div class="feature-icon">🏋️</div>
                <h3>Modern Equipment</h3>
                <p>State-of-the-art cardio and strength training equipment from top brands</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon">👨‍🏫</div>
                <h3>Expert Trainers</h3>
                <p>Certified personal trainers to help you achieve your fitness goals</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon">🏊</div>
                <h3>Group Classes</h3>
                <p>Wide variety of group fitness classes including yoga, HIIT, and spinning</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon">🕐</div>
                <h3>Flexible Hours</h3>
                <p>Open 24/7 for premium members, extended hours for all members</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon">🧘</div>
                <h3>Wellness Programs</h3>
                <p>Complete wellness programs including nutrition guidance and recovery</p>
            </div>
            <div class="feature-card">
                <div class="feature-icon">🏆</div>
                <h3>Track Progress</h3>
                <p>Advanced tracking systems to monitor your fitness progress</p>
            </div>
        </div>
    </section>
    
        
    <!-- Membership Plans Section -->
    <section id="membership" class="section membership-plans">
        <h2>Membership Plans</h2>
        <div class="plans-grid">
            <div class="plan-card">
                <div class="plan-name">Basic</div>
                <div class="plan-price">₱1,499<span>/month</span></div>
                <ul class="plan-features">
                    <li>✓ Access to gym equipment</li>
                    <li>✓ Regular hours access</li>
                    <li>✓ Basic locker room</li>
                    <li>✓ Free fitness assessment</li>
                    <li>✗ Group classes</li>
                    <li>✗ Personal training</li>
                </ul>
                <a href="register.php?plan=basic" class="btn" style="width: 100%;">Choose Basic</a>
            </div>
            
            <div class="plan-card featured">
                <div class="plan-name">Premium</div>
                <div class="plan-price">₱2,499<span>/month</span></div>
                <ul class="plan-features">
                    <li>✓ All Basic features</li>
                    <li>✓ Unlimited group classes</li>
                    <li>✓ Extended hours access</li>
                    <li>✓ Premium locker room</li>
                    <li>✓ Guest passes (2/month)</li>
                    <li>✗ Personal training</li>
                </ul>
                <a href="register.php?plan=premium" class="btn btn-primary" style="width: 100;">Choose Premium</a>
            </div>
            
            <div class="plan-card">
                <div class="plan-name">VIP</div>
                <div class="plan-price">₱3,999<span>/month</span></div>
                <ul class="plan-features">
                    <li>✓ All Premium features</li>
                    <li>✓ 24/7 access</li>
                    <li>✓ Personal training (4/month)</li>
                    <li>✓ VIP lounge access</li>
                    <li>✓ Unlimited guest passes</li>
                    <li>✓ Nutrition consultation</li>
                </ul>
                <a href="register.php?plan=vip" class="btn" style="width: 100%;">Choose VIP</a>
            </div>
        </div>
        
        <div style="text-align: center;">
            <p style="margin-bottom: 1rem;">Ready to get started?</p>
            <a href="register.php" class="btn btn-primary btn-large">Join FitZone Today</a>
        </div>
    </section>
    
    <!-- Statistics Section -->
    <section class="stats">
        <div class="stats-grid">
            <div class="stat-item">
                <div class="stat-number"><?php echo number_format($statistics['total_members']); ?>+</div>
                <div class="stat-label">Happy Members</div>
            </div>
            <div class="stat-item">
                <div class="stat-number"><?php echo number_format($statistics['active_members']); ?>+</div>
                <div class="stat-label">Active Members</div>
            </div>
            <div class="stat-item">
                <div class="stat-number">50+</div>
                <div class="stat-label">Group Classes</div>
            </div>
            <div class="stat-item">
                <div class="stat-number">15+</div>
                <div class="stat-label">Expert Trainers</div>
            </div>
        </div>
    </section>
    
    <!-- Footer -->
    <footer class="footer">
        <div class="footer-content">
            <div class="footer-links">
                <a href="#home">Home</a>
                <a href="#features">Features</a>
                <a href="#membership">Membership</a>
                <a href="register.php">Register</a>
                <a href="admin/login.php">Admin</a>
            </div>
            <p>&copy; 2024 FitZone Gym. All rights reserved.</p>
            <p style="margin-top: 0.5rem; opacity: 0.8;">Building stronger communities, one workout at a time.</p>
        </div>
    </footer>
    
    <script>
        // Smooth scrolling for navigation links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                }
            });
        });
        
        // Add scroll effect to header
        window.addEventListener('scroll', function() {
            const header = document.querySelector('.header');
            if (window.scrollY > 100) {
                header.style.background = 'linear-gradient(135deg, rgba(102, 126, 234, 0.95) 0%, rgba(118, 75, 162, 0.95) 100%)';
            } else {
                header.style.background = 'linear-gradient(135deg, #667eea 0%, #764ba2 100%)';
            }
        });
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
    
    // Smooth scrolling for navigation links
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function (e) {
            e.preventDefault();
            const target = document.querySelector(this.getAttribute('href'));
            if (target) {
                target.scrollIntoView({
                    behavior: 'smooth'
                });
            }
        });
    });
</script>
</body>
</html>
