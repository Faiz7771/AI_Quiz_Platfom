<?php
require_once 'config.php';
require_login();

$category_id = isset($_GET['category']) ? (int)$_GET['category'] : 0;

if (!$category_id) {
    redirect('quiz_selection.php');
}

// Get category info
try {
    $stmt = $pdo->prepare("SELECT * FROM quiz_categories WHERE id = ?");
    $stmt->execute([$category_id]);
    $category = $stmt->fetch();
    
    if (!$category) {
        redirect('quiz_selection.php');
    }
} catch(PDOException $e) {
    redirect('quiz_selection.php');
}

// Get questions for this category
try {
    $stmt = $pdo->prepare("SELECT * FROM questions WHERE category_id = ? ORDER BY id");
    $stmt->execute([$category_id]);
    $questions = $stmt->fetchAll();
} catch(PDOException $e) {
    $questions = [];
}

// Handle quiz submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['submit_quiz'])) {
    $user_answers = $_POST['answers'] ?? [];
    $score = 0;
    $ai_matches = 0;
    $total_questions = count($questions);
    
    // Create quiz attempt record
    try {
        $stmt = $pdo->prepare("INSERT INTO quiz_attempts (user_id, category_id, total_questions) VALUES (?, ?, ?)");
        $stmt->execute([$_SESSION['user_id'], $category_id, $total_questions]);
        $attempt_id = $pdo->lastInsertId();
        
        // Process each answer
        foreach ($questions as $index => $question) {
            $user_answer = $user_answers[$question['id']] ?? '';
            $is_correct = ($user_answer == $question['correct_answer']);
            $matches_ai = ($user_answer == $question['ai_choice']);
            
            if ($is_correct) $score++;
            if ($matches_ai) $ai_matches++;
            
            // Save user answer
            $stmt = $pdo->prepare("INSERT INTO user_answers (attempt_id, question_id, user_answer, is_correct, matches_ai) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$attempt_id, $question['id'], $user_answer, $is_correct, $matches_ai]);
        }
        
        // Update attempt with final scores
        $ai_similarity = ($total_questions > 0) ? ($ai_matches / $total_questions) * 100 : 0;
        $stmt = $pdo->prepare("UPDATE quiz_attempts SET score = ?, ai_similarity_score = ? WHERE id = ?");
        $stmt->execute([$score, $ai_similarity, $attempt_id]);
        
        // Redirect to results
        redirect("quiz_results.php?attempt=$attempt_id");
        
    } catch(PDOException $e) {
        $error = "Failed to save quiz results.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($category['category_name']); ?> - AI vs Human Quiz</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, rgb(15, 57, 46) 0%, rgb(1, 77, 82) 100%);
            min-height: 100vh;
            color: #333;
        }
        
        .quiz-header {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            padding: 1.5rem 0;
            text-align: center;
            margin-bottom: 2rem;
            position: sticky;
            top: 0;
            z-index: 100;
        }
        
        .quiz-title {
            color: white;
            font-size: 2rem;
            margin-bottom: 0.5rem;
        }
        
        .quiz-progress {
            color: rgba(255, 255, 255, 0.8);
            font-size: 1rem;
        }
        
        .container {
            max-width: 900px;
            margin: 0 auto;
            padding: 0 1rem;
        }
        
        .question-card {
            background: white;
            border-radius: 15px;
            padding: 2.5rem;
            margin-bottom: 2rem;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            position: relative;
        }
        
        .question-number {
            position: absolute;
            top: -15px;
            left: 2rem;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-weight: bold;
        }
        
        .question-text {
            font-size: 1.3rem;
            line-height: 1.6;
            margin-bottom: 2rem;
            color: #333;
        }
        
        .options-container {
            display: grid;
            gap: 1rem;
            margin-bottom: 2rem;
        }
        
        .option {
            position: relative;
            cursor: pointer;
        }
        
        .option input[type="radio"] {
            position: absolute;
            opacity: 0;
            cursor: pointer;
        }
        
        .option-label {
            display: block;
            padding: 1rem 1.5rem;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            cursor: pointer;
            transition: all 0.3s;
            position: relative;
            padding-left: 3rem;
        }
        
        .option-label:before {
            content: '';
            position: absolute;
            left: 1rem;
            top: 50%;
            transform: translateY(-50%);
            width: 20px;
            height: 20px;
            border: 2px solid #ddd;
            border-radius: 50%;
            background: white;
        }
        
        .option input[type="radio"]:checked + .option-label {
            border-color: #667eea;
            background: rgba(102, 126, 234, 0.05);
        }
        
        .option input[type="radio"]:checked + .option-label:before {
            border-color: #667eea;
            background: #667eea;
            box-shadow: inset 0 0 0 3px white;
        }
        
        .option-label:hover {
            border-color: #667eea;
            background: rgba(102, 126, 234, 0.02);
        }
        
        .thinking-domain {
            position: absolute;
            top: 1rem;
            right: 1rem;
            padding: 0.3rem 0.8rem;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: bold;
        }
        
        .thinking-domain.Logical { background: #e3f2fd; color: #1976d2; }
        .thinking-domain.Emotional { background: #fce4ec; color: #c2185b; }
        .thinking-domain.Ethical { background: #f3e5f5; color: #7b1fa2; }
        .thinking-domain.Intuitive { background: #e8f5e8; color: #388e3c; }
        
        /* Dynamic AI Opinion Panel */
        .ai-opinion-panel {
            background: linear-gradient(135deg,rgb(77, 41, 114) 0%,rgb(32, 106, 146) 100%);
            border-radius: 15px;
            padding: 1.5rem;
            margin-top: 1.5rem;
            color: white;
            display: none;
            animation: slideDown 0.5s ease;
        }
        
        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .ai-opinion-header {
            display: flex;
            align-items: center;
            margin-bottom: 1rem;
            font-weight: bold;
        }
        
        .ai-badge {
            background: rgba(255, 255, 255, 0.2);
            padding: 0.3rem 0.8rem;
            border-radius: 15px;
            font-size: 0.8rem;
            margin-right: 1rem;
        }
        
        .ai-choice-text {
            font-size: 1.1rem;
            margin-bottom: 1rem;
        }
        
        .ai-reasoning {
            background: rgba(255, 255, 255, 0.1);
            padding: 1rem;
            border-radius: 10px;
            font-style: italic;
            line-height: 1.5;
        }
        
        /* User Choice Explanation */
        .user-explanation-panel {
            background: rgba(102, 126, 234, 0.1);
            border: 2px solid #667eea;
            border-radius: 10px;
            padding: 1rem;
            margin-top: 1rem;
            display: none;
            animation: slideDown 0.5s ease;
        }
        
        .user-explanation-header {
            font-weight: bold;
            color: #667eea;
            margin-bottom: 0.5rem;
            display: flex;
            align-items: center;
        }
        
        .user-badge {
            background: #667eea;
            color: white;
            padding: 0.2rem 0.6rem;
            border-radius: 12px;
            font-size: 0.7rem;
            margin-right: 0.5rem;
        }
        
        .user-explanation-text {
            color: #555;
            line-height: 1.5;
        }
        
        .submit-section {
            text-align: center;
            margin-top: 3rem;
            padding: 2rem;
            background: rgba(255, 255, 255, 0.9);
            border-radius: 15px;
        }
        
        .submit-btn {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            padding: 1rem 3rem;
            border-radius: 25px;
            font-size: 1.1rem;
            cursor: pointer;
            transition: transform 0.3s;
        }
        
        .submit-btn:hover {
            transform: translateY(-2px);
        }
        
        .back-btn {
            position: fixed;
            top: 1rem;
            left: 1rem;
            background: rgba(255, 255, 255, 0.2);
            color: white;
            border: none;
            padding: 0.5rem 1rem;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
        }
        
        .back-btn:hover {
            background: rgba(255, 255, 255, 0.3);
        }
        
        .timer {
            position: fixed;
            top: 1rem;
            right: 1rem;
            background: rgba(255, 255, 255, 0.9);
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-weight: bold;
            color: #333;
        }
    </style>
</head>
<body>
    <a href="quiz_selection.php" class="back-btn">← Back to Quizzes</a>
    
    <div class="timer" id="timer">Time: 00:00</div>
    
    <div class="quiz-header">
        <h1 class="quiz-title"><?php echo htmlspecialchars($category['category_name']); ?></h1>
        <div class="quiz-progress">
            <span id="progress-text"><?php echo count($questions); ?> Questions</span>
        </div>
    </div>
    
    <div class="container">
        <form method="POST" action="" id="quizForm">
            <?php foreach ($questions as $index => $question): ?>
                <div class="question-card">
                    <div class="question-number">Question <?php echo $index + 1; ?></div>
                    <div class="thinking-domain <?php echo $question['thinking_domain']; ?>">
                        <?php echo $question['thinking_domain']; ?>
                    </div>
                    
                    <div class="question-text">
                        <?php echo htmlspecialchars($question['question_text']); ?>
                    </div>
                    
                    <div class="options-container">
                        <div class="option">
                            <input type="radio" id="q<?php echo $question['id']; ?>_a" 
                                   name="answers[<?php echo $question['id']; ?>]" value="A"
                                   data-question="<?php echo $question['id']; ?>" 
                                   data-option="A">
                            <label for="q<?php echo $question['id']; ?>_a" class="option-label">
                                <strong>A:</strong> <?php echo htmlspecialchars($question['option_a']); ?>
                            </label>
                        </div>
                        
                        <div class="option">
                            <input type="radio" id="q<?php echo $question['id']; ?>_b" 
                                   name="answers[<?php echo $question['id']; ?>]" value="B"
                                   data-question="<?php echo $question['id']; ?>" 
                                   data-option="B">
                            <label for="q<?php echo $question['id']; ?>_b" class="option-label">
                                <strong>B:</strong> <?php echo htmlspecialchars($question['option_b']); ?>
                            </label>
                        </div>
                        
                        <div class="option">
                            <input type="radio" id="q<?php echo $question['id']; ?>_c" 
                                   name="answers[<?php echo $question['id']; ?>]" value="C"
                                   data-question="<?php echo $question['id']; ?>" 
                                   data-option="C">
                            <label for="q<?php echo $question['id']; ?>_c" class="option-label">
                                <strong>C:</strong> <?php echo htmlspecialchars($question['option_c']); ?>
                            </label>
                        </div>
                        
                        <div class="option">
                            <input type="radio" id="q<?php echo $question['id']; ?>_d" 
                                   name="answers[<?php echo $question['id']; ?>]" value="D"
                                   data-question="<?php echo $question['id']; ?>" 
                                   data-option="D">
                            <label for="q<?php echo $question['id']; ?>_d" class="option-label">
                                <strong>D:</strong> <?php echo htmlspecialchars($question['option_d']); ?>
                            </label>
                        </div>
                    </div>
                    
                    <!-- Dynamic AI Opinion Panel -->
                    <div class="ai-opinion-panel" id="ai-panel-<?php echo $question['id']; ?>">
                        <div class="ai-opinion-header">
                            <span class="ai-badge">🤖 AI</span>
                            <span>AI's Choice: Option <?php echo $question['ai_choice']; ?></span>
                        </div>
                        <div class="ai-reasoning">
                            <?php echo htmlspecialchars($question['ai_reasoning']); ?>
                        </div>
                    </div>
                    
                    <!-- Dynamic User Explanation Panel -->
                    <div class="user-explanation-panel" id="user-panel-<?php echo $question['id']; ?>">
                        <div class="user-explanation-header">
                            <span class="user-badge">👤 YOU</span>
                            <span id="user-choice-text-<?php echo $question['id']; ?>">Your perspective:</span>
                        </div>
                        <div class="user-explanation-text" id="user-explanation-<?php echo $question['id']; ?>">
                            <!-- Will be populated by JavaScript -->
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
            
            <div class="submit-section">
                <button type="submit" name="submit_quiz" class="submit-btn">
                    Submit Quiz & See Results
                </button>
            </div>
        </form>
    </div>
    
    <script>
        // Question data for JavaScript access
        const questionData = {
            <?php foreach ($questions as $question): ?>
            <?php echo $question['id']; ?>: {
                ai_choice: '<?php echo $question['ai_choice']; ?>',
                ai_reasoning: <?php echo json_encode($question['ai_reasoning']); ?>,
                explanations: {
                    'A': <?php echo json_encode($question['option_a_explanation'] ?? 'This choice represents a direct, logical approach to the problem.'); ?>,
                    'B': <?php echo json_encode($question['option_b_explanation'] ?? 'This choice shows careful consideration of multiple factors.'); ?>,
                    'C': <?php echo json_encode($question['option_c_explanation'] ?? 'This choice reflects a balanced perspective on the situation.'); ?>,
                    'D': <?php echo json_encode($question['option_d_explanation'] ?? 'This choice demonstrates creative problem-solving thinking.'); ?>
                }
            },
            <?php endforeach; ?>
        };
        
        // Handle option selection
        document.querySelectorAll('input[type="radio"]').forEach(radio => {
            radio.addEventListener('change', function() {
                const questionId = this.dataset.question;
                const selectedOption = this.dataset.option;
                
                // Show AI opinion panel
                const aiPanel = document.getElementById(`ai-panel-${questionId}`);
                const userPanel = document.getElementById(`user-panel-${questionId}`);
                
                if (aiPanel && userPanel) {
                    // Show both panels
                    aiPanel.style.display = 'block';
                    userPanel.style.display = 'block';
                    
                    // Update user explanation
                    const userChoiceText = document.getElementById(`user-choice-text-${questionId}`);
                    const userExplanation = document.getElementById(`user-explanation-${questionId}`);
                    
                    userChoiceText.textContent = `Your Choice: Option ${selectedOption}`;
                    userExplanation.textContent = questionData[questionId].explanations[selectedOption];
                    
                    // Smooth scroll to show the panels
                    setTimeout(() => {
                        userPanel.scrollIntoView({ 
                            behavior: 'smooth', 
                            block: 'nearest' 
                        });
                    }, 300);
                }
            });
        });
        
        // Timer functionality
        let startTime = Date.now();
        let timerInterval = setInterval(function() {
            let elapsed = Math.floor((Date.now() - startTime) / 1000);
            let minutes = Math.floor(elapsed / 60);
            let seconds = elapsed % 60;
            document.getElementById('timer').textContent = 
                'Time: ' + String(minutes).padStart(2, '0') + ':' + String(seconds).padStart(2, '0');
        }, 1000);
        
        // Form validation
        document.getElementById('quizForm').addEventListener('submit', function(e) {
            let questions = <?php echo count($questions); ?>;
            let answered = 0;
            
            // Count answered questions
            for (let questionId in questionData) {
                let questionInputs = document.querySelectorAll(`input[data-question="${questionId}"]`);
                for (let input of questionInputs) {
                    if (input.checked) {
                        answered++;
                        break;
                    }
                }
            }
            
            if (answered < questions) {
                if (!confirm(`You have answered ${answered} out of ${questions} questions. Submit anyway?`)) {
                    e.preventDefault();
                }
            }
        });
        
        // Progress tracking
        function updateProgress() {
            let totalQuestions = Object.keys(questionData).length;
            let answeredQuestions = 0;
            
            for (let questionId in questionData) {
                let questionInputs = document.querySelectorAll(`input[data-question="${questionId}"]`);
                for (let input of questionInputs) {
                    if (input.checked) {
                        answeredQuestions++;
                        break;
                    }
                }
            }
            
            document.getElementById('progress-text').textContent = 
                `${answeredQuestions}/${totalQuestions} Questions Answered`;
        }
        
        // Update progress on any radio button change
        document.querySelectorAll('input[type="radio"]').forEach(radio => {
            radio.addEventListener('change', updateProgress);
        });
    </script>
</body>
</html>