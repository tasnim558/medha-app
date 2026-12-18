<?php
/**
 * MEDHA — Centralized AI AJAX Endpoint
 */

header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/gemini.php';

$user = current_user();
if (!$user) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'Unauthorized. Please log in.']);
    exit;
}

$action = $_POST['action'] ?? '';
$prompt = trim($_POST['prompt'] ?? '');
$contextType = $_POST['context_type'] ?? 'global';
$contextRefId = !empty($_POST['context_ref_id']) ? (int)$_POST['context_ref_id'] : null;
$chatId = !empty($_POST['chat_id']) ? (int)$_POST['chat_id'] : null;

if (empty($prompt)) {
    echo json_encode(['ok' => false, 'error' => 'Please enter a prompt or question.']);
    exit;
}

$roleLabel = $user['role'] === 'teacher' ? 'Teacher' : 'Student';
$systemInstruction = "You are MEDHA AI, an intelligent, encouraging educational assistant for a {$roleLabel} named {$user['full_name']}. Provide clear, structured, accurate educational responses. Format with clean headings and bullet points.";

if ($contextType === 'book_reader' && $contextRefId) {
    $stmt = getDB()->prepare('SELECT title, author, subject, class_level, description FROM books WHERE id = ? LIMIT 1');
    $stmt->execute([$contextRefId]);
    $book = $stmt->fetch();
    if ($book) {
        $systemInstruction .= " Context: The user is currently reading the book '{$book['title']}' by {$book['author']} (Subject: {$book['subject']}, Class: {$book['class_level']}). Description: {$book['description']}.";
    }
} elseif ($contextType === 'classroom' && $contextRefId) {
    $stmt = getDB()->prepare('SELECT name, subject, class_level, description FROM classrooms WHERE id = ? LIMIT 1');
    $stmt->execute([$contextRefId]);
    $cls = $stmt->fetch();
    if ($cls) {
        $systemInstruction .= " Context: Classroom '{$cls['name']}' (Subject: {$cls['subject']}, Class: {$cls['class_level']}).";
    }
}

// Optional PDF or Photo upload for AI analysis/summarization
$inlineData = null;
if (!empty($_FILES['pdf_file']['tmp_name']) && $_FILES['pdf_file']['error'] === UPLOAD_ERR_OK) {
    $mime = mime_content_type($_FILES['pdf_file']['tmp_name']);
    $allowed = ['application/pdf', 'image/jpeg', 'image/png', 'image/webp'];
    if (in_array($mime, $allowed, true) && $_FILES['pdf_file']['size'] <= 5 * 1024 * 1024) {
        $inlineData = [
            'mime_type' => $mime,
            'data' => base64_encode(file_get_contents($_FILES['pdf_file']['tmp_name']))
        ];
    } else {
        echo json_encode(['ok' => false, 'error' => 'Please upload a valid PDF or Image (JPG/PNG/WEBP) under 5MB.']);
        exit;
    }
}

$result = gemini_request($prompt, $systemInstruction, $inlineData);
if (!$result['ok']) {
    echo json_encode($result);
    exit;
}

$pdo = getDB();
if ($action === 'chat') {
    if (!$chatId) {
        $title = mb_substr($prompt, 0, 50) . (mb_strlen($prompt) > 50 ? '...' : '');
        $stmt = $pdo->prepare('INSERT INTO ai_chats (user_id, title, context_type, context_ref_id) VALUES (?, ?, ?, ?)');
        $stmt->execute([$user['id'], $title, $contextType, $contextRefId]);
        $chatId = (int)$pdo->lastInsertId();
    }
    $stmt = $pdo->prepare('INSERT INTO ai_messages (chat_id, sender, message) VALUES (?, ?, ?)');
    $stmt->execute([$chatId, 'user', $prompt]);
    $stmt->execute([$chatId, 'ai', $result['text']]);
}

echo json_encode([
    'ok' => true,
    'reply' => $result['text'],
    'chat_id' => $chatId
]);
