<?php
require_once 'config.php';

// Handle AJAX requests for comments
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    
    if (!is_logged_in()) {
        echo json_encode(['success' => false, 'message' => 'Please log in to comment']);
        exit();
    }
    
    switch ($_POST['action']) {
        case 'add_comment':
            $category_id = (int)$_POST['category_id'];
            $comment_text = sanitize_input($_POST['comment_text']);
            $parent_id = isset($_POST['parent_id']) ? (int)$_POST['parent_id'] : null;
            $attempt_id = isset($_POST['attempt_id']) ? (int)$_POST['attempt_id'] : null;
            
            if (empty($comment_text) || $category_id <= 0) {
                echo json_encode(['success' => false, 'message' => 'Invalid comment data']);
                exit();
            }
            
            try {
                $stmt = $pdo->prepare("
                    INSERT INTO quiz_comments (user_id, category_id, comment_text, parent_comment_id, attempt_id) 
                    VALUES (?, ?, ?, ?, ?)
                ");
                $stmt->execute([$_SESSION['user_id'], $category_id, $comment_text, $parent_id, $attempt_id]);
                
                $comment_id = $pdo->lastInsertId();
                
                // Get the newly created comment with user info
                $stmt = $pdo->prepare("
                    SELECT qc.*, u.username 
                    FROM quiz_comments qc 
                    JOIN users u ON qc.user_id = u.id 
                    WHERE qc.id = ?
                ");
                $stmt->execute([$comment_id]);
                $comment = $stmt->fetch();
                
                echo json_encode([
                    'success' => true, 
                    'message' => 'Comment added successfully',
                    'comment' => $comment
                ]);
            } catch(PDOException $e) {
                echo json_encode(['success' => false, 'message' => 'Failed to add comment']);
            }
            break;
            
        case 'like_comment':
            $comment_id = (int)$_POST['comment_id'];
            
            try {
                // Check if already liked
                $stmt = $pdo->prepare("SELECT id FROM comment_likes WHERE user_id = ? AND comment_id = ?");
                $stmt->execute([$_SESSION['user_id'], $comment_id]);
                
                if ($stmt->fetch()) {
                    // Unlike
                    $stmt = $pdo->prepare("DELETE FROM comment_likes WHERE user_id = ? AND comment_id = ?");
                    $stmt->execute([$_SESSION['user_id'], $comment_id]);
                    
                    $stmt = $pdo->prepare("UPDATE quiz_comments SET likes_count = likes_count - 1 WHERE id = ?");
                    $stmt->execute([$comment_id]);
                    
                    $action = 'unliked';
                } else {
                    // Like
                    $stmt = $pdo->prepare("INSERT INTO comment_likes (user_id, comment_id) VALUES (?, ?)");
                    $stmt->execute([$_SESSION['user_id'], $comment_id]);
                    
                    $stmt = $pdo->prepare("UPDATE quiz_comments SET likes_count = likes_count + 1 WHERE id = ?");
                    $stmt->execute([$comment_id]);
                    
                    $action = 'liked';
                }
                
                // Get updated like count
                $stmt = $pdo->prepare("SELECT likes_count FROM quiz_comments WHERE id = ?");
                $stmt->execute([$comment_id]);
                $likes_count = $stmt->fetchColumn();
                
                echo json_encode([
                    'success' => true, 
                    'action' => $action,
                    'likes_count' => $likes_count
                ]);
            } catch(PDOException $e) {
                echo json_encode(['success' => false, 'message' => 'Failed to update like']);
            }
            break;
            
        case 'delete_comment':
            $comment_id = (int)$_POST['comment_id'];
            
            try {
                // Check if user owns the comment
                $stmt = $pdo->prepare("SELECT user_id FROM quiz_comments WHERE id = ?");
                $stmt->execute([$comment_id]);
                $comment_owner = $stmt->fetchColumn();
                
                if ($comment_owner != $_SESSION['user_id']) {
                    echo json_encode(['success' => false, 'message' => 'You can only delete your own comments']);
                    exit();
                }
                
                // Soft delete
                $stmt = $pdo->prepare("UPDATE quiz_comments SET is_deleted = TRUE WHERE id = ?");
                $stmt->execute([$comment_id]);
                
                echo json_encode(['success' => true, 'message' => 'Comment deleted']);
            } catch(PDOException $e) {
                echo json_encode(['success' => false, 'message' => 'Failed to delete comment']);
            }
            break;
    }
    exit();
}

// Function to get comments for a category
function getComments($pdo, $category_id, $user_id = null) {
    try {
        $stmt = $pdo->prepare("
            SELECT qc.*, u.username,
                   CASE WHEN cl.user_id IS NOT NULL THEN 1 ELSE 0 END as user_liked
            FROM quiz_comments qc 
            JOIN users u ON qc.user_id = u.id 
            LEFT JOIN comment_likes cl ON qc.id = cl.comment_id AND cl.user_id = ?
            WHERE qc.category_id = ? AND qc.is_deleted = FALSE 
            ORDER BY qc.created_at DESC
        ");
        $stmt->execute([$user_id, $category_id]);
        return $stmt->fetchAll();
    } catch(PDOException $e) {
        return [];
    }
}

// Function to organize comments into threaded structure
function organizeComments($comments) {
    $organized = [];
    $replies = [];
    
    foreach ($comments as $comment) {
        if ($comment['parent_comment_id'] === null) {
            $comment['replies'] = [];
            $organized[] = $comment;
        } else {
            if (!isset($replies[$comment['parent_comment_id']])) {
                $replies[$comment['parent_comment_id']] = [];
            }
            $replies[$comment['parent_comment_id']][] = $comment;
        }
    }
    
    // Add replies to parent comments
    foreach ($organized as &$comment) {
        if (isset($replies[$comment['id']])) {
            $comment['replies'] = $replies[$comment['id']];
        }
    }
    
    return $organized;
}
?>