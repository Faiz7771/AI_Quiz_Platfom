<?php
require_once 'config.php';
require_once 'comments.php';
require_login();

$attempt_id = isset($_GET['attempt']) ? (int)$_GET['attempt'] : 0;

if (!$attempt_id) {
    redirect('quiz_selection.php');
}

// Get quiz attempt details
try {
    $stmt = $pdo->prepare("
        SELECT qa.*, qc.category_name, qc.description, qc.difficulty_level, u.username
        FROM quiz_attempts qa 
        JOIN quiz_categories qc ON qa.category_id = qc.id 
        JOIN users u ON qa.user_id = u.id
        WHERE qa.id = ? AND qa.user_id = ?
    ");
    $stmt->execute([$attempt_id, $_SESSION['user_id']]);
    $attempt = $stmt->fetch();
    
    if (!$attempt) {
        redirect('quiz_selection.php');
    }
} catch(PDOException $e) {
    redirect('quiz_selection.php');
}

// Get detailed answers for this attempt with explanations
try {
    $stmt = $pdo->prepare("
        SELECT ua.*, q.question_text, q.option_a, q.option_b, q.option_c, q.option_d, 
               q.correct_answer, q.ai_choice, q.ai_reasoning, q.thinking_domain, q.difficulty,
               q.option_a_explanation, q.option_b_explanation, q.option_c_explanation, q.option_d_explanation
        FROM user_answers ua 
        JOIN questions q ON ua.question_id = q.id 
        WHERE ua.attempt_id = ? 
        ORDER BY q.id
    ");
    $stmt->execute([$attempt_id]);
    $answers = $stmt->fetchAll();
} catch(PDOException $e) {
    $answers = [];
}

// Get comments for this quiz category
$comments = getComments($pdo, $attempt['category_id'], $_SESSION['user_id']);
$organized_comments = organizeComments($comments);

// Function to get user's choice explanation
function getUserChoiceExplanation($answer) {
    switch($answer['user_answer']) {
        case 'A': return $answer['option_a_explanation'] ?? 'This choice represents a direct, logical approach to the problem.';
        case 'B': return $answer['option_b_explanation'] ?? 'This choice shows careful consideration of multiple factors.';
        case 'C': return $answer['option_c_explanation'] ?? 'This choice reflects a balanced perspective on the situation.';
        case 'D': return $answer['option_d_explanation'] ?? 'This choice demonstrates creative problem-solving thinking.';
        default: return 'No answer provided.';
    }
}

// Function to get option text
function getOptionText($answer, $option) {
    switch($option) {
        case 'A': return $answer['option_a'];
        case 'B': return $answer['option_b'];
        case 'C': return $answer['option_c'];
        case 'D': return $answer['option_d'];
        default: return '';
    }
}

// Calculate statistics
$total_questions = count($answers);
$correct_answers = array_sum(array_column($answers, 'is_correct'));
$ai_matches = array_sum(array_column($answers, 'matches_ai'));
$accuracy_percentage = $total_questions > 0 ? round(($correct_answers / $total_questions) * 100, 1) : 0;
$ai_similarity_percentage = $total_questions > 0 ? round(($ai_matches / $total_questions) * 100, 1) : 0;

// Thinking domain analysis
$domain_stats = [];
foreach ($answers as $answer) {
    $domain = $answer['thinking_domain'];
    if (!isset($domain_stats[$domain])) {
        $domain_stats[$domain] = ['total' => 0, 'correct' => 0, 'ai_match' => 0];
    }
    $domain_stats[$domain]['total']++;
    if ($answer['is_correct']) $domain_stats[$domain]['correct']++;
    if ($answer['matches_ai']) $domain_stats[$domain]['ai_match']++;
}

// Performance insights
function getPerformanceInsight($accuracy, $ai_similarity) {
    if ($accuracy >= 80 && $ai_similarity >= 70) {
        return ["Logical Mastermind", "You think like an AI and get results! Your logical reasoning aligns well with machine intelligence.", "#4CAF50"];
    } elseif ($accuracy >= 80 && $ai_similarity < 50) {
        return ["Human Intuition Expert", "You're highly accurate but think differently from AI. You rely on uniquely human insights!", "#FF9800"];
    } elseif ($accuracy < 60 && $ai_similarity >= 70) {
        return ["AI Mimic", "You think like an AI but might benefit from trusting your human intuition more.", "#2196F3"];
    } elseif ($ai_similarity < 30) {
        return ["Rebel Thinker", "You march to your own beat! Your thinking is distinctly human and independent.", "#9C27B0"];
    } else {
        return ["Balanced Mind", "You strike a good balance between logical and intuitive thinking.", "#607D8B"];
    }
}

list($insight_title, $insight_description, $insight_color) = getPerformanceInsight($accuracy_percentage, $ai_similarity_percentage);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quiz Results - AI vs Human Quiz</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-image:url(Results.jpg);
            min-height: 100vh;
            color: #333;
            padding: 1rem;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
        }
        
        .header {
            text-align: center;
            margin-bottom: 2rem;
            color: white;
        }
        
        .header h1 {
            font-size: 2.5rem;
            margin-bottom: 0.5rem;
        }
        
        .header p {
            font-size: 1.1rem;
            opacity: 0.9;
        }
        
        .results-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 2rem;
            margin-bottom: 2rem;
        }
        
        @media (max-width: 768px) {
            .results-grid {
                grid-template-columns: 1fr;
            }
        }
        
        .score-card {
            background: white;
            border-radius: 15px;
            padding: 2rem;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            text-align: center;
        }
        
        .score-number {
            font-size: 3rem;
            font-weight: bold;
            color: #667eea;
            margin-bottom: 0.5rem;
        }
        
        .score-label {
            font-size: 1.1rem;
            color: #666;
            margin-bottom: 1rem;
        }
        
        .score-breakdown {
            display: flex;
            justify-content: space-around;
            margin-top: 1rem;
        }
        
        .breakdown-item {
            text-align: center;
        }
        
        .breakdown-number {
            font-size: 1.5rem;
            font-weight: bold;
            color: #333;
        }
        
        .breakdown-label {
            font-size: 0.9rem;
            color: #666;
        }
        
        .ai-similarity-card {
            background: linear-gradient(135deg,rgb(55, 20, 182) 0%, #4ecdc4 100%);
            color: white;
            border-radius: 15px;
            padding: 2rem;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            text-align: center;
        }
        
        .ai-percentage {
            font-size: 3rem;
            font-weight: bold;
            margin-bottom: 0.5rem;
        }
        
        .ai-label {
            font-size: 1.1rem;
            opacity: 0.9;
            margin-bottom: 1rem;
        }
        
        .ai-badge {
            background: rgba(255, 255, 255, 0.2);
            padding: 0.3rem 0.8rem;
            border-radius: 20px;
            font-size: 0.8rem;
            display: inline-block;
        }
        
        .insight-card {
            background: white;
            border-radius: 15px;
            padding: 2rem;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            grid-column: 1 / -1;
            margin-bottom: 2rem;
        }
        
        .insight-header {
            display: flex;
            align-items: center;
            margin-bottom: 1rem;
        }
        
        .insight-icon {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            margin-right: 1rem;
            color: white;
        }
        
        .insight-title {
            font-size: 1.5rem;
            font-weight: bold;
            color: #333;
        }
        
        .insight-description {
            font-size: 1.1rem;
            color: #666;
            line-height: 1.6;
        }
        
        .domain-analysis {
            background: white;
            border-radius: 15px;
            padding: 2rem;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            margin-bottom: 2rem;
        }
        
        .domain-title {
            font-size: 1.3rem;
            margin-bottom: 1.5rem;
            color: #333;
        }
        
        .domain-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1rem;
            margin-bottom: 1rem;
            background: #f8f9fa;
            border-radius: 10px;
            border-left: 4px solid #667eea;
        }
        
        .domain-name {
            font-weight: 600;
            color: #333;
        }
        
        .domain-stats {
            display: flex;
            gap: 1rem;
            font-size: 0.9rem;
        }
        
        .stat-item {
            background: white;
            padding: 0.3rem 0.6rem;
            border-radius: 15px;
            color: #666;
        }
        
        /* Comments Section Styles */
        .comments-section {
            background: white;
            border-radius: 15px;
            padding: 2rem;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            margin-bottom: 2rem;
        }
        
        .comments-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 2rem;
            padding-bottom: 1rem;
            border-bottom: 2px solid #f0f0f0;
        }
        
        .comments-title {
            font-size: 1.4rem;
            color: #333;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .comments-count {
            background: #667eea;
            color: white;
            padding: 0.2rem 0.6rem;
            border-radius: 15px;
            font-size: 0.8rem;
        }
        
        .comment-form {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .comment-textarea {
            width: 100%;
            min-height: 100px;
            padding: 1rem;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            resize: vertical;
            font-family: inherit;
            font-size: 1rem;
            line-height: 1.5;
            margin-bottom: 1rem;
        }
        
        .comment-textarea:focus {
            outline: none;
            border-color: #667eea;
        }
        
        .comment-submit-btn {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            padding: 0.8rem 1.5rem;
            border-radius: 6px;
            cursor: pointer;
            font-size: 1rem;
            transition: all 0.3s;
        }
        
        .comment-submit-btn:hover {
            transform: translateY(-1px);
        }
        
        .comment-submit-btn:disabled {
            background: #ccc;
            cursor: not-allowed;
            transform: none;
        }
        
        .comments-list {
            space-y: 1rem;
        }
        
        .comment {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 1.5rem;
            margin-bottom: 1rem;
            border-left: 3px solid #667eea;
        }
        
        .comment.reply {
            margin-left: 2rem;
            border-left-color: #4ecdc4;
            background: #f0f8ff;
        }
        
        .comment-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 0.8rem;
        }
        
        .comment-author {
            display: flex;
            align-items: center;
            gap: 0.8rem;
        }
        
        .comment-avatar {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            background: linear-gradient(45deg, #667eea, #764ba2);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
            font-size: 0.8rem;
        }
        
        .comment-username {
            font-weight: 600;
            color: #333;
        }
        
        .comment-date {
            font-size: 0.8rem;
            color: #666;
        }
        
        .comment-actions {
            display: flex;
            gap: 0.5rem;
        }
        
        .comment-action-btn {
            background: none;
            border: none;
            color: #666;
            cursor: pointer;
            font-size: 0.8rem;
            padding: 0.3rem 0.6rem;
            border-radius: 4px;
            transition: all 0.2s;
        }
        
        .comment-action-btn:hover {
            background: #e0e0e0;
        }
        
        .comment-action-btn.liked {
            color: #e74c3c;
        }
        
        .comment-text {
            color: #555;
            line-height: 1.6;
            margin-bottom: 0.8rem;
        }
        
        .comment-stats {
            display: flex;
            align-items: center;
            gap: 1rem;
            font-size: 0.85rem;
            color: #666;
        }
        
        .reply-form {
            margin-top: 1rem;
            padding: 1rem;
            background: white;
            border-radius: 6px;
            display: none;
        }
        
        .reply-textarea {
            width: 100%;
            min-height: 80px;
            padding: 0.8rem;
            border: 1px solid #ddd;
            border-radius: 4px;
            resize: vertical;
            font-family: inherit;
            margin-bottom: 0.8rem;
        }
        
        .reply-submit-btn {
            background: #4ecdc4;
            color: white;
            border: none;
            padding: 0.6rem 1rem;
            border-radius: 4px;
            cursor: pointer;
            font-size: 0.9rem;
            margin-right: 0.5rem;
        }
        
        .reply-cancel-btn {
            background: #6c757d;
            color: white;
            border: none;
            padding: 0.6rem 1rem;
            border-radius: 4px;
            cursor: pointer;
            font-size: 0.9rem;
        }
        
        .no-comments {
            text-align: center;
            color: #666;
            font-style: italic;
            padding: 2rem;
        }
        
        .detailed-answers {
            background: white;
            border-radius: 15px;
            padding: 2rem;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            margin-bottom: 2rem;
        }
        
        .toggle-answers-btn {
            background: #f8f9fa;
            border: 2px solid #667eea;
            color: #667eea;
            padding: 0.8rem 1.5rem;
            border-radius: 6px;
            cursor: pointer;
            font-size: 1rem;
            margin-bottom: 1rem;
            transition: all 0.3s;
            width: 100%;
        }
        
        .toggle-answers-btn:hover {
            background: #667eea;
            color: white;
        }
        
        .answers-content {
            display: none;
        }
        
        .question-review {
            margin-bottom: 2rem;
            padding-bottom: 2rem;
            border-bottom: 1px solid #eee;
        }
        
        .question-review:last-child {
            border-bottom: none;
            margin-bottom: 0;
        }
        
        .question-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
        }
        
        .question-number {
            background: #667eea;
            color: white;
            padding: 0.3rem 0.8rem;
            border-radius: 20px;
            font-weight: bold;
            font-size: 0.9rem;
        }
        
        .question-status {
            display: flex;
            gap: 0.5rem;
        }
        
        .status-badge {
            padding: 0.2rem 0.6rem;
            border-radius: 15px;
            font-size: 0.8rem;
            font-weight: bold;
        }
        
        .correct { background: #d4edda; color: #155724; }
        .incorrect { background: #f8d7da; color: #721c24; }
        .ai-match { background: #cce5ff; color: #004085; }
        .ai-differ { background: #fff3cd; color: #856404; }
        
        .question-text {
            font-size: 1.1rem;
            margin-bottom: 1rem;
            color: #333;
        }
        
        .answers-comparison {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr;
            gap: 1rem;
            background: #f8f9fa;
            padding: 1rem;
            border-radius: 10px;
            margin-bottom: 1rem;
        }
        
        @media (max-width: 768px) {
            .answers-comparison {
                grid-template-columns: 1fr;
            }
        }
        
        .answer-item {
            text-align: center;
        }
        
        .answer-label {
            font-size: 0.9rem;
            color: #666;
            margin-bottom: 0.3rem;
        }
        
        .answer-choice {
            font-size: 1.2rem;
            font-weight: bold;
            padding: 0.5rem;
            border-radius: 8px;
            margin-bottom: 0.5rem;
        }
        
        .answer-option-text {
            font-size: 0.8rem;
            color: #666;
            font-style: italic;
        }
        
        .your-answer { background: #e3f2fd; color: #1976d2; }
        .correct-answer { background: #e8f5e9; color: #2e7d32; }
        .ai-answer { background: #fce4ec; color: #c2185b; }
        
        .explanation-section {
            margin-top: 1rem;
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
        }
        
        @media (max-width: 768px) {
            .explanation-section {
                grid-template-columns: 1fr;
            }
        }
        
        .explanation-card {
            padding: 1rem;
            border-radius: 8px;
            border-left: 4px solid;
        }
        
        .user-explanation {
            background: #f8f9fa;
            border-left-color: #1976d2;
        }
        
        .ai-explanation {
            background: #fff5f5;
            border-left-color: #c2185b;
        }
        
        .explanation-title {
            font-weight: bold;
            margin-bottom: 0.5rem;
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .explanation-text {
            font-size: 0.9rem;
            line-height: 1.5;
            color: #555;
        }
        
        .action-buttons {
            display: flex;
            gap: 1rem;
            justify-content: center;
            margin-top: 2rem;
        }
        
        .btn {
            padding: 1rem 2rem;
            border: none;
            border-radius: 8px;
            font-size: 1rem;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            transition: transform 0.2s;
        }
        
        .btn:hover {
            transform: translateY(-2px);
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        
        .btn-secondary {
            background: #6c757d;
            color: white;
        }
        
        .progress-bar {
            width: 100%;
            height: 8px;
            background: #e0e0e0;
            border-radius: 4px;
            overflow: hidden;
            margin: 1rem 0;
        }
        
        .progress-fill {
            height: 100%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 4px;
            transition: width 0.5s ease;
        }
        
        /* Loading and error states */
        .loading {
            display: inline-block;
            width: 16px;
            height: 16px;
            border: 2px solid #f3f3f3;
            border-top: 2px solid #667eea;
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }
        
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        
        .error-message {
            background: #f8d7da;
            color: #721c24;
            padding: 0.8rem;
            border-radius: 4px;
            margin-bottom: 1rem;
        }
        
        .success-message {
            background: #d4edda;
            color: #155724;
            padding: 0.8rem;
            border-radius: 4px;
            margin-bottom: 1rem;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Quiz Results</h1>
            <p><?php echo htmlspecialchars($attempt['category_name']); ?> - Completed on <?php echo date('M j, Y g:i A', strtotime($attempt['completed_at'])); ?></p>
        </div>
        
        <div class="results-grid">
            <div class="score-card">
                <div class="score-number"><?php echo $accuracy_percentage; ?>%</div>
                <div class="score-label">Accuracy Score</div>
                <div class="progress-bar">
                    <div class="progress-fill" style="width: <?php echo $accuracy_percentage; ?>%"></div>
                </div>
                <div class="score-breakdown">
                    <div class="breakdown-item">
                        <div class="breakdown-number"><?php echo $correct_answers; ?></div>
                        <div class="breakdown-label">Correct</div>
                    </div>
                    <div class="breakdown-item">
                        <div class="breakdown-number"><?php echo $total_questions - $correct_answers; ?></div>
                        <div class="breakdown-label">Incorrect</div>
                    </div>
                </div>
            </div>
            
            <div class="ai-similarity-card">
                <div class="ai-percentage"><?php echo $ai_similarity_percentage; ?>%</div>
                <div class="ai-label">AI Similarity</div>
                <div class="ai-badge">How much you think like AI</div>
                <div class="progress-bar" style="margin-top: 1rem;">
                    <div class="progress-fill" style="width: <?php echo $ai_similarity_percentage; ?>%; background: rgba(255,255,255,0.8);"></div>
                </div>
            </div>
        </div>
        
        <div class="insight-card">
            <div class="insight-header">
                <div class="insight-icon" style="background-color: <?php echo $insight_color; ?>;">🧠</div>
                <div>
                    <div class="insight-title"><?php echo $insight_title; ?></div>
                </div>
            </div>
            <div class="insight-description"><?php echo $insight_description; ?></div>
        </div>
        
        <?php if (!empty($domain_stats)): ?>
        <div class="domain-analysis">
            <h3 class="domain-title">Thinking Domain Performance</h3>
            <?php foreach ($domain_stats as $domain => $stats): ?>
                <div class="domain-item">
                    <div class="domain-name"><?php echo $domain; ?> Thinking</div>
                    <div class="domain-stats">
                        <div class="stat-item">
                            <?php echo round(($stats['correct'] / $stats['total']) * 100); ?>% Accuracy
                        </div>
                        <div class="stat-item">
                            <?php echo round(($stats['ai_match'] / $stats['total']) * 100); ?>% AI Match
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <!-- Comments Section -->
        <div class="comments-section">
            <div class="comments-header">
                <div class="comments-title">
                    💬 Discussion & Comments
                    <span class="comments-count"><?php echo count($organized_comments); ?></span>
                </div>
            </div>
            
            <!-- Add Comment Form -->
            <div class="comment-form">
                <textarea id="commentText" class="comment-textarea" placeholder="Share your thoughts about this quiz category... How did your thinking compare to the AI?"></textarea>
                <button onclick="addComment()" class="comment-submit-btn" id="commentSubmitBtn">
                    Post Comment
                </button>
                <div id="commentMessage"></div>
            </div>
            
            <!-- Comments List -->
            <div class="comments-list">
                <?php if (empty($organized_comments)): ?>
                    <div class="no-comments">
                        Be the first to share your thoughts about this quiz!
                    </div>
                <?php else: ?>
                    <?php foreach ($organized_comments as $comment): ?>
                        <div class="comment" id="comment-<?php echo $comment['id']; ?>">
                            <div class="comment-header">
                                <div class="comment-author">
                                    <div class="comment-avatar"><?php echo strtoupper(substr($comment['username'], 0, 1)); ?></div>
                                    <div>
                                        <div class="comment-username"><?php echo htmlspecialchars($comment['username']); ?></div>
                                        <div class="comment-date"><?php echo date('M j, Y g:i A', strtotime($comment['created_at'])); ?></div>
                                    </div>
                                </div>
                                <div class="comment-actions">
                                    <button onclick="toggleLike(<?php echo $comment['id']; ?>)" 
                                            class="comment-action-btn <?php echo $comment['user_liked'] ? 'liked' : ''; ?>"
                                            id="like-btn-<?php echo $comment['id']; ?>">
                                        ❤️ <span id="like-count-<?php echo $comment['id']; ?>"><?php echo $comment['likes_count']; ?></span>
                                    </button>
                                    <button onclick="showReplyForm(<?php echo $comment['id']; ?>)" class="comment-action-btn">
                                        💬 Reply
                                    </button>
                                    <?php if ($comment['user_id'] == $_SESSION['user_id']): ?>
                                        <button onclick="deleteComment(<?php echo $comment['id']; ?>)" class="comment-action-btn">
                                            🗑️ Delete
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="comment-text"><?php echo nl2br(htmlspecialchars($comment['comment_text'])); ?></div>
                            
                            <!-- Reply Form -->
                            <div class="reply-form" id="reply-form-<?php echo $comment['id']; ?>">
                                <textarea class="reply-textarea" id="reply-text-<?php echo $comment['id']; ?>" 
                                         placeholder="Write your reply..."></textarea>
                                <button onclick="addReply(<?php echo $comment['id']; ?>)" class="reply-submit-btn">Reply</button>
                                <button onclick="hideReplyForm(<?php echo $comment['id']; ?>)" class="reply-cancel-btn">Cancel</button>
                            </div>
                            
                            <!-- Replies -->
                            <?php if (!empty($comment['replies'])): ?>
                                <?php foreach ($comment['replies'] as $reply): ?>
                                    <div class="comment reply" id="comment-<?php echo $reply['id']; ?>">
                                        <div class="comment-header">
                                            <div class="comment-author">
                                                <div class="comment-avatar"><?php echo strtoupper(substr($reply['username'], 0, 1)); ?></div>
                                                <div>
                                                    <div class="comment-username"><?php echo htmlspecialchars($reply['username']); ?></div>
                                                    <div class="comment-date"><?php echo date('M j, Y g:i A', strtotime($reply['created_at'])); ?></div>
                                                </div>
                                            </div>
                                            <div class="comment-actions">
                                                <button onclick="toggleLike(<?php echo $reply['id']; ?>)" 
                                                        class="comment-action-btn <?php echo $reply['user_liked'] ? 'liked' : ''; ?>"
                                                        id="like-btn-<?php echo $reply['id']; ?>">
                                                    ❤️ <span id="like-count-<?php echo $reply['id']; ?>"><?php echo $reply['likes_count']; ?></span>
                                                </button>
                                                <?php if ($reply['user_id'] == $_SESSION['user_id']): ?>
                                                    <button onclick="deleteComment(<?php echo $reply['id']; ?>)" class="comment-action-btn">
                                                        🗑️ Delete
                                                    </button>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                        <div class="comment-text"><?php echo nl2br(htmlspecialchars($reply['comment_text'])); ?></div>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Detailed Quiz Review (Collapsible) -->
        <div class="detailed-answers">
            <button class="toggle-answers-btn" onclick="toggleAnswers()">
                📝 Show Detailed Question Review
            </button>
            <div class="answers-content" id="answersContent">
                <h3 class="domain-title">Question by Question Review</h3>
                <?php foreach ($answers as $index => $answer): ?>
                    <div class="question-review">
                        <div class="question-header">
                            <div class="question-number">Question <?php echo $index + 1; ?></div>
                            <div class="question-status">
                                <span class="status-badge <?php echo $answer['is_correct'] ? 'correct' : 'incorrect'; ?>">
                                    <?php echo $answer['is_correct'] ? '✓ Correct' : '✗ Incorrect'; ?>
                                </span>
                                <span class="status-badge <?php echo $answer['matches_ai'] ? 'ai-match' : 'ai-differ'; ?>">
                                    <?php echo $answer['matches_ai'] ? 'AI Match' : 'AI Differs'; ?>
                                </span>
                            </div>
                        </div>
                        
                        <div class="question-text"><?php echo htmlspecialchars($answer['question_text']); ?></div>
                        
                        <div class="answers-comparison">
                            <div class="answer-item">
                                <div class="answer-label">Your Answer</div>
                                <div class="answer-choice your-answer">
                                    <?php echo $answer['user_answer'] ?: 'No Answer'; ?>
                                </div>
                                <?php if ($answer['user_answer']): ?>
                                    <div class="answer-option-text">
                                        <?php echo htmlspecialchars(getOptionText($answer, $answer['user_answer'])); ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                            
                            <div class="answer-item">
                                <div class="answer-label">Correct Answer</div>
                                <div class="answer-choice correct-answer">
                                    <?php echo $answer['correct_answer']; ?>
                                </div>
                                <div class="answer-option-text">
                                    <?php echo htmlspecialchars(getOptionText($answer, $answer['correct_answer'])); ?>
                                </div>
                            </div>
                            
                            <div class="answer-item">
                                <div class="answer-label">AI's Choice</div>
                                <div class="answer-choice ai-answer">
                                    <?php echo $answer['ai_choice']; ?>
                                </div>
                                <div class="answer-option-text">
                                    <?php echo htmlspecialchars(getOptionText($answer, $answer['ai_choice'])); ?>
                                </div>
                            </div>
                        </div>
                        
                        <div class="explanation-section">
                            <?php if ($answer['user_answer']): ?>
                            <div class="explanation-card user-explanation">
                                <div class="explanation-title">Your Choice Explanation</div>
                                <div class="explanation-text">
                                    <?php echo htmlspecialchars(getUserChoiceExplanation($answer)); ?>
                                </div>
                            </div>
                            <?php endif; ?>
                            
                            <?php if ($answer['ai_reasoning']): ?>
                            <div class="explanation-card ai-explanation">
                                <div class="explanation-title">AI's Reasoning</div>
                                <div class="explanation-text">
                                    <?php echo htmlspecialchars($answer['ai_reasoning']); ?>
                                </div>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        
        <div class="action-buttons">
            <a href="quiz_selection.php" class="btn btn-primary">Take Another Quiz</a>
            <a href="quiz.php?category=<?php echo $attempt['category_id']; ?>" class="btn btn-secondary">Retake This Quiz</a>
        </div>
    </div>
    
    <script>
        // Comments JavaScript functionality
        function addComment() {
            const commentText = document.getElementById('commentText').value.trim();
            const submitBtn = document.getElementById('commentSubmitBtn');
            const messageDiv = document.getElementById('commentMessage');
            
            if (!commentText) {
                showMessage('Please enter a comment before posting.', 'error');
                return;
            }
            
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<span class="loading"></span> Posting...';
            
            const formData = new FormData();
            formData.append('action', 'add_comment');
            formData.append('category_id', '<?php echo $attempt['category_id']; ?>');
            formData.append('comment_text', commentText);
            formData.append('attempt_id', '<?php echo $attempt_id; ?>');
            
            fetch('comments.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showMessage('Comment posted successfully!', 'success');
                    document.getElementById('commentText').value = '';
                    // Refresh the page to show the new comment
                    setTimeout(() => location.reload(), 1000);
                } else {
                    showMessage(data.message || 'Failed to post comment', 'error');
                }
            })
            .catch(error => {
                showMessage('Error posting comment. Please try again.', 'error');
            })
            .finally(() => {
                submitBtn.disabled = false;
                submitBtn.innerHTML = 'Post Comment';
            });
        }
        
        function toggleLike(commentId) {
            const likeBtn = document.getElementById(`like-btn-${commentId}`);
            const likeCount = document.getElementById(`like-count-${commentId}`);
            
            const formData = new FormData();
            formData.append('action', 'like_comment');
            formData.append('comment_id', commentId);
            
            fetch('comments.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    likeCount.textContent = data.likes_count;
                    if (data.action === 'liked') {
                        likeBtn.classList.add('liked');
                    } else {
                        likeBtn.classList.remove('liked');
                    }
                } else {
                    showMessage(data.message || 'Failed to update like', 'error');
                }
            })
            .catch(error => {
                showMessage('Error updating like. Please try again.', 'error');
            });
        }
        
        function showReplyForm(commentId) {
            const replyForm = document.getElementById(`reply-form-${commentId}`);
            replyForm.style.display = 'block';
            document.getElementById(`reply-text-${commentId}`).focus();
        }
        
        function hideReplyForm(commentId) {
            const replyForm = document.getElementById(`reply-form-${commentId}`);
            replyForm.style.display = 'none';
            document.getElementById(`reply-text-${commentId}`).value = '';
        }
        
        function addReply(parentId) {
            const replyText = document.getElementById(`reply-text-${parentId}`).value.trim();
            
            if (!replyText) {
                showMessage('Please enter a reply before posting.', 'error');
                return;
            }
            
            const formData = new FormData();
            formData.append('action', 'add_comment');
            formData.append('category_id', '<?php echo $attempt['category_id']; ?>');
            formData.append('comment_text', replyText);
            formData.append('parent_id', parentId);
            formData.append('attempt_id', '<?php echo $attempt_id; ?>');
            
            fetch('comments.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showMessage('Reply posted successfully!', 'success');
                    hideReplyForm(parentId);
                    // Refresh the page to show the new reply
                    setTimeout(() => location.reload(), 1000);
                } else {
                    showMessage(data.message || 'Failed to post reply', 'error');
                }
            })
            .catch(error => {
                showMessage('Error posting reply. Please try again.', 'error');
            });
        }
        
        function deleteComment(commentId) {
            if (!confirm('Are you sure you want to delete this comment?')) {
                return;
            }
            
            const formData = new FormData();
            formData.append('action', 'delete_comment');
            formData.append('comment_id', commentId);
            
            fetch('comments.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showMessage('Comment deleted successfully!', 'success');
                    document.getElementById(`comment-${commentId}`).remove();
                } else {
                    showMessage(data.message || 'Failed to delete comment', 'error');
                }
            })
            .catch(error => {
                showMessage('Error deleting comment. Please try again.', 'error');
            });
        }
        
        function showMessage(message, type) {
            const messageDiv = document.getElementById('commentMessage');
            messageDiv.className = type + '-message';
            messageDiv.textContent = message;
            messageDiv.style.display = 'block';
            
            setTimeout(() => {
                messageDiv.style.display = 'none';
            }, 5000);
        }
        
        // Toggle detailed answers
        function toggleAnswers() {
            const content = document.getElementById('answersContent');
            const btn = document.querySelector('.toggle-answers-btn');
            
            if (content.style.display === 'none' || content.style.display === '') {
                content.style.display = 'block';
                btn.textContent = '📝 Hide Detailed Question Review';
            } else {
                content.style.display = 'none';
                btn.textContent = '📝 Show Detailed Question Review';
            }
        }
        
        // Animate progress bars on load
        window.addEventListener('load', function() {
            const progressBars = document.querySelectorAll('.progress-fill');
            progressBars.forEach(bar => {
                const width = bar.style.width;
                bar.style.width = '0%';
                setTimeout(() => {
                    bar.style.width = width;
                }, 100);
            });
        });
        
        // Allow Enter key to submit comments
        document.getElementById('commentText').addEventListener('keydown', function(e) {
            if (e.key === 'Enter' && e.ctrlKey) {
                addComment();
            }
        });
    </script>
</body>
</html>
                                        