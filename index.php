<?php
require_once 'config.php';

// Get total registered users (optional stat)
try {
    $stmt = $pdo->query("SELECT COUNT(*) as total_users FROM users");
    $user_count = $stmt->fetch()['total_users'];
} catch(PDOException $e) {
    $user_count = 0;
}

// Get total quiz attempts (optional stat)
try {
    $stmt = $pdo->query("SELECT COUNT(*) as total_attempts FROM quiz_attempts");
    $attempt_count = $stmt->fetch()['total_attempts'];
} catch(PDOException $e) {
    $attempt_count = 0;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AI vs Human Quiz - Discover How You Think</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-image:url('Quizpage.jpg');
            color: #333;
            line-height: 1.6;
        }
        
        /* Navigation Bar */
        .navbar {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            padding: 1rem 0;
            position: sticky;
            top: 0;
            z-index: 100;
        }
        
        .nav-container {
            max-width: 1200px;
            margin: 0 auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0 1rem;
        }
        
        .logo {
            display: flex;
            align-items: center;
            color: white;
            text-decoration: none;
            font-size: 1.5rem;
            font-weight: bold;
        }
        
        .ai-badge {
            background: linear-gradient(45deg,rgb(39, 1, 71), #4ecdc4);
            color: white;
            padding: 0.2rem 0.6rem;
            border-radius: 15px;
            font-size: 0.7rem;
            margin-left: 0.5rem;
        }
        
        .nav-links {
            display: flex;
            align-items: center;
            gap: 2rem;
        }
        
        .nav-link {
            color: rgba(255, 255, 255, 0.9);
            text-decoration: none;
            transition: color 0.3s;
        }
        
        .nav-link:hover {
            color: white;
        }
        
        .user-profile {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            color: white;
        }
        
        .avatar {
            width: 35px;
            height: 35px;
            border-radius: 50%;
            background: linear-gradient(45deg, #ff6b6b, #4ecdc4);
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            color: white;
        }
        
        .auth-buttons {
            display: flex;
            gap: 1rem;
        }
        
        .btn-outline {
            padding: 0.5rem 1rem;
            border: 2px solid rgba(255, 255, 255, 0.8);
            color: white;
            text-decoration: none;
            border-radius: 5px;
            transition: all 0.3s;
        }
        
        .btn-outline:hover {
            background: white;
            color: #667eea;
        }
        
        /* Hero Section */
        .hero {
            text-align: center;
            padding: 5rem 1rem;
            color: white;
        }
        
        .hero h1 {
            font-size: 3.5rem;
            margin-bottom: 1rem;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.3);
        }
        
        .hero p {
            font-size: 1.3rem;
            margin-bottom: 2rem;
            opacity: 0.9;
            max-width: 600px;
            margin-left: auto;
            margin-right: auto;
        }
        
        .cta-button {
            display: inline-block;
            padding: 1rem 2.5rem;
            background: linear-gradient(45deg,rgb(66, 16, 86), #4ecdc4);
            color: white;
            text-decoration: none;
            border-radius: 50px;
            font-size: 1.2rem;
            font-weight: bold;
            transition: transform 0.3s, box-shadow 0.3s;
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }
        
        .cta-button:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.3);
        }
        
        /* Features Section */
        .features {
            background: rgba(255, 255, 255, 0.95);
            padding: 4rem 1rem;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
        }
        
        .section-title {
            text-align: center;
            font-size: 2.5rem;
            margin-bottom: 3rem;
            color: #333;
        }
        
        .features-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 2rem;
        }
        
        .feature-card {
            background: white;
            padding: 2rem;
            border-radius: 15px;
            text-align: center;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            transition: transform 0.3s;
        }
        
        .feature-card:hover {
            transform: translateY(-5px);
        }
        
        .feature-icon {
            font-size: 3rem;
            margin-bottom: 1rem;
        }
        
        .feature-title {
            font-size: 1.3rem;
            margin-bottom: 1rem;
            color: #333;
        }
        
        .feature-description {
            color: #666;
            line-height: 1.6;
        }
        
        /* Stats Section */
        .stats {
            background: linear-gradient(135deg,rgb(57, 15, 77) 0%,rgb(76, 22, 70) 100%);
            padding: 3rem 1rem;
            color: white;
            text-align: center;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 2rem;
            max-width: 800px;
            margin: 0 auto;
        }
        
        .stat-item {
            text-align: center;
        }
        
        .stat-number {
            font-size: 2.5rem;
            font-weight: bold;
            margin-bottom: 0.5rem;
        }
        
        .stat-label {
            font-size: 1.1rem;
            opacity: 0.9;
        }
        
        /* Footer */
        .footer {
            background: #333;
            color: white;
            padding: 3rem 1rem 1rem;
        }
        
        .footer-content {
            max-width: 1200px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 2rem;
        }
        
        .footer-section h3 {
            margin-bottom: 1rem;
            color:rgb(119, 58, 211);
        }
        
        .footer-section p, .footer-section li {
            color: #ccc;
            margin-bottom: 0.5rem;
        }
        
        .footer-section ul {
            list-style: none;
        }
        
        .footer-section a {
            color: #ccc;
            text-decoration: none;
            transition: color 0.3s;
        }
        
        .footer-section a:hover {
            color: #4ecdc4;
        }
        
        .social-links {
            display: flex;
            gap: 1rem;
            margin-top: 1rem;
        }
        
        .social-link {
            display: inline-block;
            width: 40px;
            height: 40px;
            background: #555;
            color: white;
            text-align: center;
            line-height: 40px;
            border-radius: 50%;
            transition: background 0.3s;
        }
        
        .social-link:hover {
            background: #4ecdc4;
        }
        
        .footer-bottom {
            text-align: center;
            margin-top: 2rem;
            padding-top: 2rem;
            border-top: 1px solid #555;
            color: #999;
        }
        
        /* Mobile Menu */
        @media (max-width: 768px) {
            .nav-links {
                display: none;
            }
            
            .hero h1 {
                font-size: 2.5rem;
            }
            
            .hero p {
                font-size: 1.1rem;
            }
        }
    </style>
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar">
        <div class="nav-container">
            <a href="index.php" class="logo">
                AI vs Human Quiz <span class="ai-badge">AI</span>
            </a>
            
            <div class="nav-links">
                <a href="about.php" class="nav-link">About</a>
                <a href="#features" class="nav-link">Features</a>
                <a href="#contact" class="nav-link">Contact</a>
            </div>
            
            <?php if (is_logged_in()): ?>
                <div class="user-profile">
                    <div class="avatar"><?php echo strtoupper(substr($_SESSION['username'], 0, 1)); ?></div>
                    <span><?php echo htmlspecialchars($_SESSION['username']); ?></span>
                    <a href="logout.php" class="nav-link">Logout</a>
                </div>
            <?php else: ?>
                <div class="auth-buttons">
                    <a href="login.php" class="btn-outline">Login</a>
                    <a href="register.php" class="btn-outline">Sign Up</a>
                </div>
            <?php endif; ?>
        </div>
    </nav>
    
    <!-- Hero Section -->
    <section class="hero">
        <h1>Do You Think Like AI?</h1>
        <p>Discover the fascinating differences between human intuition and artificial intelligence through interactive quizzes that challenge your cognitive patterns.</p>
        
        <?php if (is_logged_in()): ?>
            <a href="quiz_selection.php" class="cta-button">Start Quizzing Now</a>
        <?php else: ?>
            <a href="register.php" class="cta-button">Join the Challenge</a>
        <?php endif; ?>
    </section>
    
    <!-- Features Section -->
    <section class="features" id="features">
        <div class="container">
            <h2 class="section-title">Why Take Our Quizzes?</h2>
            <div class="features-grid">
                <div class="feature-card">
                    <div class="feature-icon">🧠</div>
                    <h3 class="feature-title">Cognitive Comparison</h3>
                    <p class="feature-description">Compare your thinking patterns directly with AI reasoning across different domains like logic, ethics, and emotion.</p>
                </div>
                
                <div class="feature-card">
                    <div class="feature-icon">📊</div>
                    <h3 class="feature-title">Detailed Analytics</h3>
                    <p class="feature-description">Get comprehensive insights into your cognitive profile with similarity scores and thinking domain analysis.</p>
                </div>
                
                <div class="feature-card">
                    <div class="feature-icon">🎯</div>
                    <h3 class="feature-title">Multiple Categories</h3>
                    <p class="feature-description">Explore various thinking domains including logical reasoning, ethical dilemmas, emotional intelligence, and pattern recognition.</p>
                </div>
                
                <div class="feature-card">
                    <div class="feature-icon">🔬</div>
                    <h3 class="feature-title">Research-Based</h3>
                    <p class="feature-description">Questions designed based on cognitive science research to reveal genuine differences in human vs. AI decision-making.</p>
                </div>
                
                <div class="feature-card">
                    <div class="feature-icon">🏆</div>
                    <h3 class="feature-title">Personal Insights</h3>
                    <p class="feature-description">Discover whether you're a "Logical Mastermind," "Human Intuition Expert," or "Rebel Thinker" based on your results.</p>
                </div>
                
                <div class="feature-card">
                    <div class="feature-icon">📈</div>
                    <h3 class="feature-title">Track Progress</h3>
                    <p class="feature-description">Monitor your cognitive patterns over time and see how your thinking evolves across different quiz attempts.</p>
                </div>
            </div>
        </div>
    </section>
    
    <!-- Stats Section -->
    <section class="stats">
        <div class="container">
            <div class="stats-grid">
                <div class="stat-item">
                    <div class="stat-number"><?php echo number_format($user_count); ?></div>
                    <div class="stat-label">Registered Users</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number"><?php echo number_format($attempt_count); ?></div>
                    <div class="stat-label">Quizzes Completed</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number">5</div>
                    <div class="stat-label">Quiz Categories</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number">100+</div>
                    <div class="stat-label">Unique Questions</div>
                </div>
            </div>
        </div>
    </section>
    
    <!-- Footer -->
    <footer class="footer" id="contact">
        <div class="footer-content">
            <div class="footer-section">
                <h3>About AI vs Human Quiz</h3>
                <p>An innovative platform exploring the fascinating intersection between human cognition and artificial intelligence through interactive assessments.</p>
                <div class="social-links">
                    <a href="vsaiquiz@facebook.com" class="social-link">📘</a>
                    <a href="https://x.com/VSAIQuiz" class="social-link">✖️</a>
                    <a href="https://vsaiquiz27@gmail.com" class="social-link">📧</a>
                </div>
            </div>
            
            <div class="footer-section">
                <h3>Quick Links</h3>
                <ul>
                    <li><a href="index.php">Home</a></li>
                    <li><a href="about.php">About Us</a></li>
                    <li><a href="quiz_selection.php">Take Quiz</a></li>
                    <li><a href="#contact">Contact</a></li>
                </ul>
            </div>
            
            <div class="footer-section">
                <h3>Quiz Categories</h3>
                <ul>
                    <li><a href="#">Logical Reasoning</a></li>
                    <li><a href="#">Ethical Dilemmas</a></li>
                    <li><a href="#">Emotional Intelligence</a></li>
                    <li><a href="#">Pattern Recognition</a></li>
                </ul>
            </div>
            
            <div class="footer-section">
                <h3>Contact Info</h3>
                <p>📧 vsaiquiz27@gmail.com</p>
                <p>📱 +91 9846313493</p>
            </div>
        </div>
        
        <div class="footer-bottom">
            <p>&copy; 2024 AI vs Human Quiz. All rights reserved. | Privacy Policy | Terms of Service</p>
        </div>
    </footer>
</body>
</html>