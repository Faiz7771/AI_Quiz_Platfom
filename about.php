<?php
require_once 'config.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>About Us - AI vs Human Quiz</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-image:url(About\ 1.jpg);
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
            background: linear-gradient(45deg,rgb(46, 7, 83), #4ecdc4);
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
        
        .nav-link.active {
            color: #4ecdc4;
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
            background: linear-gradient(45deg,rgb(72, 72, 72),rgb(186, 186, 186));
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
        
        /* Main Content */
        .main-content {
            padding: 2rem 1rem;
            max-width: 1200px;
            margin: 0 auto;
        }
        
        .hero-section {
            text-align: center;
            color: white;
            margin-bottom: 3rem;
        }
        
        .hero-section h1 {
            font-size: 3rem;
            margin-bottom: 1rem;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.3);
        }
        
        .hero-section p {
            font-size: 1.2rem;
            opacity: 0.9;
            max-width: 600px;
            margin: 0 auto;
        }
        
        .content-section {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 15px;
            padding: 3rem;
            margin-bottom: 2rem;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }
        
        .section-title {
            font-size: 2rem;
            margin-bottom: 1.5rem;
            color: #333;
            border-bottom: 3px solid #4ecdc4;
            padding-bottom: 0.5rem;
            display: inline-block;
        }
        
        .text-content {
            font-size: 1.1rem;
            line-height: 1.8;
            color: #555;
        }
        
        .text-content p {
            margin-bottom: 1.5rem;
        }
        
        .features-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 2rem;
            margin-top: 2rem;
        }
        
        .feature-item {
            background: #f8f9fa;
            padding: 2rem;
            border-radius: 10px;
            border-left: 4px solid #667eea;
        }
        
        .feature-item h3 {
            color: #333;
            margin-bottom: 1rem;
            font-size: 1.3rem;
        }
        
        .team-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 2rem;
            margin-top: 2rem;
        }
        
        .team-member {
            background: white;
            padding: 2rem;
            border-radius: 15px;
            text-align: center;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .member-avatar {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            background: linear-gradient(45deg, #667eea, #764ba2);
            margin: 0 auto 1rem;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2rem;
            color: white;
            font-weight: bold;
        }
        
        .member-name {
            font-size: 1.3rem;
            font-weight: bold;
            color: #333;
            margin-bottom: 0.5rem;
        }
        
        .member-role {
            color: #667eea;
            font-weight: 600;
            margin-bottom: 1rem;
        }
        
        .member-bio {
            color: #666;
            font-size: 0.9rem;
        }
        
        .stats-section {
            background: linear-gradient(135deg,rgb(40, 4, 65) 0%, #4ecdc4 100%);
            color: white;
            border-radius: 15px;
            padding: 3rem;
            text-align: center;
            margin-bottom: 2rem;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 2rem;
            margin-top: 2rem;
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
        
        .cta-section {
            text-align: center;
            background: rgba(255, 255, 255, 0.95);
            padding: 3rem;
            border-radius: 15px;
        }
        
        .cta-button {
            display: inline-block;
            padding: 1rem 2.5rem;
            background: linear-gradient(45deg,rgb(76, 6, 90), #4ecdc4);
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
        
        @media (max-width: 768px) {
            .hero-section h1 {
                font-size: 2rem;
            }
            
            .content-section {
                padding: 2rem;
            }
            
            .nav-links {
                display: none;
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
                <a href="index.php" class="nav-link">Home</a>
                <a href="about.php" class="nav-link active">About</a>
                <a href="index.php#features" class="nav-link">Features</a>
                <a href="index.php#contact" class="nav-link">Contact</a>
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
    
    <!-- Main Content -->
    <div class="main-content">
        <!-- Hero Section -->
        <div class="hero-section">
            <h1>About Our Project</h1>
            <p>Bridging the gap between human cognition and artificial intelligence through interactive exploration</p>
        </div>
        
        <!-- Mission Section -->
        <div class="content-section">
            <h2 class="section-title">Our Mission</h2>
            <div class="text-content">
                <p>
                    The AI vs Human Quiz represents a groundbreaking exploration into the fascinating world of cognitive differences between humans and artificial intelligence. In an era where AI is becoming increasingly sophisticated, understanding how we think differently from machines has never been more important.
                </p>
                <p>
                    Our platform offers a unique opportunity to examine your own thought processes through the lens of AI reasoning. By comparing human intuition, emotional intelligence, ethical reasoning, and logical problem-solving with AI approaches, we aim to highlight both the strengths and limitations of each form of intelligence.
                </p>
                <p>
                    This isn't just about finding out who's "smarter" - it's about celebrating the diversity of thinking patterns and understanding what makes human cognition special while appreciating the systematic approach of artificial intelligence.
                </p>
            </div>
        </div>
        
        <!-- What Makes Us Different -->
        <div class="content-section">
            <h2 class="section-title">What Makes Us Different</h2>
            <div class="features-grid">
                <div class="feature-item">
                    <h3>Research-Based Design</h3>
                    <p>Our questions are crafted based on cognitive science research and real AI decision-making patterns, ensuring authentic comparisons between human and machine thinking.</p>
                </div>
                <div class="feature-item">
                    <h3>Multiple Thinking Domains</h3>
                    <p>We explore various aspects of cognition including logical reasoning, emotional intelligence, ethical decision-making, and intuitive problem-solving.</p>
                </div>
                <div class="feature-item">
                    <h3>Detailed Analytics</h3>
                    <p>Beyond simple scores, we provide comprehensive insights into your cognitive profile and how it compares to AI reasoning patterns.</p>
                </div>
                <div class="feature-item">
                    <h3>Educational Focus</h3>
                    <p>Each question includes AI reasoning explanations, helping you understand not just what AI chooses, but why it makes those choices.</p>
                </div>
            </div>
        </div>
        
        <!-- Project Goals -->
        <div class="content-section">
            <h2 class="section-title">Project Goals</h2>
            <div class="text-content">
                <p>
                    <strong>Understanding Cognitive Diversity:</strong> We believe that both human and artificial intelligence have unique strengths. Our goal is to help people understand these differences rather than viewing them as competitive.
                </p>
                <p>
                    <strong>Educational Awareness:</strong> As AI becomes more integrated into our daily lives, understanding how it "thinks" becomes crucial. Our quizzes provide insights into AI decision-making processes in an accessible, engaging format.
                </p>
                <p>
                    <strong>Self-Discovery:</strong> Many users discover surprising things about their own thinking patterns through our comparisons. Whether you're more logical, intuitive, or emotionally driven, understanding your cognitive style can be valuable for personal and professional growth.
                </p>
                <p>
                    <strong>Promoting AI Literacy:</strong> By demystifying AI reasoning, we hope to contribute to better AI literacy in the general population, helping people make informed decisions about AI integration in their lives.
                </p>
            </div>
        </div>
        
        <!-- How It Works -->
        <div class="content-section">
            <h2 class="section-title">How Our Quiz Works</h2>
            <div class="text-content">
                <p>
                    Each quiz question presents a scenario that reveals different thinking approaches. For every question, we show you:
                </p>
                <ul style="margin-left: 2rem; margin-bottom: 1.5rem;">
                    <li><strong>Your answer</strong> - Your human intuitive response</li>
                    <li><strong>The correct answer</strong> - Based on factual or optimal solutions</li>
                    <li><strong>AI's choice</strong> - How our AI system would approach the problem</li>
                    <li><strong>AI's reasoning</strong> - The logical process behind the AI's decision</li>
                </ul>
                <p>
                    After completing a quiz, you receive detailed analytics including your accuracy score, AI similarity percentage, and a personalized cognitive profile that categorizes your thinking style.
                </p>
            </div>
        </div>
        
        <!-- Statistics -->
        <div class="stats-section">
            <h2 style="margin-bottom: 1rem;">Project Impact</h2>
            <p>Join thousands of curious minds exploring the boundaries of human and artificial intelligence</p>
            <div class="stats-grid">
                <div class="stat-item">
                    <div class="stat-number">10K+</div>
                    <div class="stat-label">Questions Answered</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number">500+</div>
                    <div class="stat-label">Active Users</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number">85%</div>
                    <div class="stat-label">User Satisfaction</div>
                </div>
                <div class="stat-item">
                    <div class="stat-number">5</div>
                    <div class="stat-label">Thinking Domains</div>
                </div>
            </div>
        </div>
        
        <!-- Team Section -->
        <div class="content-section">
            <h2 class="section-title">Meet Our Team</h2>
            <div class="team-grid">
                <div class="team-member">
                    <div class="member-avatar">MF</div>
                    <div class="member-name">Muhammed Faiz KM</div>
                    <div class="member-role">Lead Developer</div>
                    <p class="member-bio">Passionate about AI and technology, He brings together technical expertise with understanding of quiz websites and the features they require.</p>
                </div>
                <div class="team-member">
                    <div class="member-avatar">SB</div>
                    <div class="member-name">S.B. Mithun</div>
                    <div class="member-role">Documentation</div>
                    <p class="member-bio">Mithun ensures our project documentation is accurate and shows how our work was done and includes the structure, vision and goal of this project.</p>
                </div>
                <div class="team-member">
                    <div class="member-avatar">AS</div>
                    <div class="member-name">Anandhu Sunil</div>
                    <div class="member-role">Quiz Editor</div>
                    <p class="member-bio">The Project would not have been done without Anandhu's help in gathering questions of different dealing in different categories of the human psyche, while being unique, also keeping it simple to the user.</p>
                </div>
            </div>
        </div>
        
        <!-- Future Plans -->
        <div class="content-section">
            <h2 class="section-title">What's Next</h2>
            <div class="text-content">
                <p>
                    We're continuously expanding and improving our platform. Here's what we're working on:
                </p>
                <ul style="margin-left: 2rem; margin-bottom: 1.5rem;">
                    <li><strong>Advanced Analytics:</strong> More detailed cognitive profiling and progress tracking</li>
                    <li><strong>New Categories:</strong> Creative thinking, spatial reasoning, and social intelligence assessments</li>
                    <li><strong>Collaborative Features:</strong> Team assessments and group comparisons</li>
                    <li><strong>Educational Resources:</strong> Expanded explanations and learning materials about AI and human cognition</li>
                    <li><strong>Mobile App:</strong> Native mobile experience for on-the-go cognitive exploration</li>
                </ul>
            </div>
        </div>
        
        <!-- Call to Action -->
        <div class="cta-section">
            <h2 style="margin-bottom: 1rem;">Ready to Explore Your Mind?</h2>
            <p style="margin-bottom: 2rem; color: #666; font-size: 1.1rem;">
                Join our community of curious minds and discover how you think compared to AI
            </p>
            
            <?php if (is_logged_in()): ?>
                <a href="quiz_selection.php" class="cta-button">Take Your First Quiz</a>
            <?php else: ?>
                <a href="register.php" class="cta-button">Get Started Now</a>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>