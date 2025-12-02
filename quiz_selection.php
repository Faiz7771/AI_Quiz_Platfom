<?php
require_once 'config.php';
require_login();

// Fetch quiz categories
try {
    $stmt = $pdo->query("SELECT * FROM quiz_categories ORDER BY id");
    $categories = $stmt->fetchAll();
} catch(PDOException $e) {
    $categories = [];
    $error = "Failed to load quiz categories.";
}

// Get user's quiz history
try {
    $stmt = $pdo->prepare("
        SELECT qc.category_name, qa.score, qa.total_questions, qa.ai_similarity_score, qa.completed_at
        FROM quiz_attempts qa 
        JOIN quiz_categories qc ON qa.category_id = qc.id 
        WHERE qa.user_id = ? 
        ORDER BY qa.completed_at DESC 
        LIMIT 5
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $recent_attempts = $stmt->fetchAll();
} catch(PDOException $e) {
    $recent_attempts = [];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AI vs Human Quiz - Choose Your Challenge</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-image:url(Quizpage.jpg);
            min-height: 100vh;
            color: #333;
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
            background: linear-gradient(45deg,rgb(45, 13, 81), #4ecdc4);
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
            background: linear-gradient(45deg,rgb(58, 58, 58),rgb(168, 168, 168));
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            color: white;
        }
        
        .header {
            text-align: center;
            margin-bottom: 2rem;
            padding: 2rem 1rem;
        }
        
        .header h1 {
            color: white;
            font-size: 2.5rem;
            margin-bottom: 0.5rem;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.3);
        }
        
        .header p {
            color: rgba(255, 255, 255, 0.8);
            font-size: 1.1rem;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 1rem;
        }
        
        .quiz-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            gap: 2rem;
            margin-bottom: 3rem;
        }
        
        .quiz-card {
            background: white;
            border-radius: 15px;
            padding: 2rem;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            transition: transform 0.3s, box-shadow 0.3s;
            position: relative;
            overflow: hidden;
        }
        
        .quiz-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 40px rgba(0,0,0,0.15);
        }
        
        .quiz-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(45deg, #ff6b6b, #4ecdc4);
        }
        
        .quiz-title {
            font-size: 1.5rem;
            color: #333;
            margin-bottom: 1rem;
        }
        
        .quiz-description {
            color: #666;
            margin-bottom: 1.5rem;
            line-height: 1.6;
        }
        
        .quiz-meta {
            display: flex;
            justify-content: space-between;
            margin-bottom: 1.5rem;
            font-size: 0.9rem;
        }
        
        .difficulty {
            padding: 0.3rem 0.8rem;
            border-radius: 20px;
            font-weight: bold;
            text-transform: uppercase;
            font-size: 0.7rem;
        }
        
        .difficulty.Easy { background: #d4edda; color: #155724; }
        .difficulty.Medium { background: #fff3cd; color: #856404; }
        .difficulty.Hard { background: #f8d7da; color: #721c24; }
        
        .questions-count {
            color: #667eea;
            font-weight: 600;
        }
        
        .start-btn {
            width: 100%;
            padding: 1rem;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 1rem;
            cursor: pointer;
            transition: all 0.3s;
            text-decoration: none;
            display: inline-block;
            text-align: center;
        }
        
        .start-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }
        
        .history-section {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 15px;
            padding: 2rem;
            margin-top: 2rem;
        }
        
        .history-title {
            font-size: 1.3rem;
            margin-bottom: 1rem;
            color: #333;
        }
        
        .history-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1rem;
            background: #f8f9fa;
            margin-bottom: 0.5rem;
            border-radius: 8px;
            border-left: 4px solid #667eea;
        }
        
        .history-quiz {
            font-weight: 600;
            color: #333;
        }
        
        .history-score {
            font-size: 0.9rem;
            color: #666;
        }
        
        .ai-similarity {
            background: linear-gradient(45deg,rgb(72, 75, 235), #4ecdc4);
            color: white;
            padding: 0.2rem 0.5rem;
            border-radius: 10px;
            font-size: 0.8rem;
            font-weight: bold;
        }
        
        @media (max-width: 768px) {
            .nav-links {
                display: none;
            }
            
            .header h1 {
                font-size: 2rem;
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
                <a href="about.php" class="nav-link">About</a>
                <a href="quiz_selection.php" class="nav-link" style="color: #4ecdc4;">Quizzes</a>
            </div>
            
            <div class="user-profile">
                <div class="avatar"><?php echo strtoupper(substr($_SESSION['username'], 0, 1)); ?></div>
                <span><?php echo htmlspecialchars($_SESSION['username']); ?></span>
                <a href="logout.php" class="nav-link">Logout</a>
            </div>
        </div>
    </nav>
    
    <div class="header">
        <h1>Choose Your Cognitive Challenge</h1>
        <p>Select a quiz category to discover how you think compared to AI</p>
    </div>
    
    <div class="container">
        <div class="quiz-grid">
            <?php foreach ($categories as $category): ?>
                <div class="quiz-card">
                    <h3 class="quiz-title"><?php echo htmlspecialchars($category['category_name']); ?></h3>
                    <p class="quiz-description"><?php echo htmlspecialchars($category['description']); ?></p>
                    
                    <div class="quiz-meta">
                        <span class="difficulty <?php echo $category['difficulty_level']; ?>">
                            <?php echo $category['difficulty_level']; ?>
                        </span>
                        <span class="questions-count">
                            <?php echo $category['total_questions']; ?> Questions
                        </span>
                    </div>
                    
                    <a href="quiz.php?category=<?php echo $category['id']; ?>" class="start-btn">
                        Start Quiz
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
        
        <?php if (!empty($recent_attempts)): ?>
            <div class="history-section">
                <h3 class="history-title">Your Recent Quiz Results</h3>
                <?php foreach ($recent_attempts as $attempt): ?>
                    <div class="history-item">
                        <div>
                            <div class="history-quiz"><?php echo htmlspecialchars($attempt['category_name']); ?></div>
                            <div class="history-score">
                                Score: <?php echo $attempt['score']; ?>/<?php echo $attempt['total_questions']; ?> 
                                (<?php echo round(($attempt['score']/$attempt['total_questions'])*100); ?>%)
                            </div>
                        </div>
                        <div>
                            <span class="ai-similarity">
                                <?php echo round($attempt['ai_similarity_score']); ?>% AI Match
                            </span>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>