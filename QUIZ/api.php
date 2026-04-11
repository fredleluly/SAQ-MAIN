<?php
/**
 * SAQ LAB Quiz System — REST API
 * Handles all data operations via JSON files
 */

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

// ── Config ──────────────────────────────────────────────────────────────────
define('DATA_DIR', __DIR__ . '/data/');
define('QUIZZES_INDEX', DATA_DIR . 'quizzes.json');
define('SUBMISSIONS_DIR', DATA_DIR . 'submissions/');

// Ensure directories exist
if (!is_dir(DATA_DIR)) mkdir(DATA_DIR, 0755, true);
if (!is_dir(SUBMISSIONS_DIR)) mkdir(SUBMISSIONS_DIR, 0755, true);

// ── Router ───────────────────────────────────────────────────────────────────
$action = $_GET['action'] ?? '';
$method = $_SERVER['REQUEST_METHOD'];

try {
    switch ($action) {
        // Quiz CRUD
        case 'list_quizzes':   echo json_encode(listQuizzes());   break;
        case 'get_quiz':       echo json_encode(getQuiz());       break;
        case 'save_quiz':      requirePost(); echo json_encode(saveQuiz());   break;
        case 'delete_quiz':    requirePost(); echo json_encode(deleteQuiz()); break;
        case 'set_status':     requirePost(); echo json_encode(setStatus());  break;

        // Taking quiz
        case 'submit_quiz':    requirePost(); echo json_encode(submitQuiz()); break;

        // Results
        case 'list_submissions': echo json_encode(listSubmissions()); break;
        case 'get_submission':   echo json_encode(getSubmission());   break;
        case 'delete_submission': requirePost(); echo json_encode(deleteSubmission()); break;

        default:
            http_response_code(400);
            echo json_encode(['ok' => false, 'error' => 'Unknown action']);
    }
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
}

// ── Helpers ──────────────────────────────────────────────────────────────────
function requirePost() {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        echo json_encode(['ok' => false, 'error' => 'POST required']);
        exit;
    }
}

function readJson(string $path): array {
    if (!file_exists($path)) return [];
    $content = file_get_contents($path);
    return json_decode($content, true) ?? [];
}

function writeJson(string $path, $data): void {
    $dir = dirname($path);
    if (!is_dir($dir)) mkdir($dir, 0755, true);
    file_put_contents($path, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
}

function getBody(): array {
    $raw = file_get_contents('php://input');
    return json_decode($raw, true) ?? [];
}

function generateId(): string {
    return bin2hex(random_bytes(8));
}

function quizFilePath(string $id): string {
    return DATA_DIR . 'quiz_' . preg_replace('/[^a-f0-9]/', '', $id) . '.json';
}

// ── Quiz Index ────────────────────────────────────────────────────────────────
function loadIndex(): array {
    return readJson(QUIZZES_INDEX);
}

function saveIndex(array $index): void {
    writeJson(QUIZZES_INDEX, $index);
}

// ── Actions ───────────────────────────────────────────────────────────────────

function listQuizzes(): array {
    $index = loadIndex();
    // Attach submission counts
    foreach ($index as &$q) {
        $subFile = SUBMISSIONS_DIR . 'quiz_' . $q['id'] . '.json';
        $subs = readJson($subFile);
        $q['submission_count'] = count($subs);
    }
    // Sort by updated_at desc
    usort($index, fn($a, $b) => strcmp($b['updated_at'] ?? '', $a['updated_at'] ?? ''));
    return ['ok' => true, 'quizzes' => $index];
}

function getQuiz(): array {
    $id = $_GET['id'] ?? '';
    if (!$id) return ['ok' => false, 'error' => 'Missing id'];

    $path = quizFilePath($id);
    if (!file_exists($path)) return ['ok' => false, 'error' => 'Quiz not found'];

    $quiz = readJson($path);
    return ['ok' => true, 'quiz' => $quiz];
}

function saveQuiz(): array {
    $body = getBody();

    $id = $body['id'] ?? null;
    $isNew = !$id;
    if ($isNew) $id = generateId();

    // Validate
    if (empty($body['title'])) {
        return ['ok' => false, 'error' => 'Title is required'];
    }

    $now = date('c');

    $quiz = [
        'id'               => $id,
        'title'            => trim($body['title']),
        'description'      => trim($body['description'] ?? ''),
        'status'           => $body['status'] ?? 'draft', // draft | open | locked | closed
        'settings'         => [
            'timeLimit'         => (int)($body['settings']['timeLimit'] ?? 0),
            'shuffleQuestions'  => (bool)($body['settings']['shuffleQuestions'] ?? false),
            'shuffleOptions'    => (bool)($body['settings']['shuffleOptions'] ?? false),
            'showResults'       => (bool)($body['settings']['showResults'] ?? true),
            'showCorrectAnswers'=> (bool)($body['settings']['showCorrectAnswers'] ?? true),
            'allowRetake'       => (bool)($body['settings']['allowRetake'] ?? false),
            'passingScore'      => (int)($body['settings']['passingScore'] ?? 0),
        ],
        'questions'        => $body['questions'] ?? [],
        'created_at'       => $isNew ? $now : ($body['created_at'] ?? $now),
        'updated_at'       => $now,
    ];

    // Save full quiz data
    writeJson(quizFilePath($id), $quiz);

    // Update index (lightweight metadata only)
    $index = loadIndex();
    $meta = [
        'id'          => $id,
        'title'       => $quiz['title'],
        'description' => $quiz['description'],
        'status'      => $quiz['status'],
        'question_count' => count($quiz['questions']),
        'time_limit'  => $quiz['settings']['timeLimit'],
        'created_at'  => $quiz['created_at'],
        'updated_at'  => $quiz['updated_at'],
    ];

    $found = false;
    foreach ($index as &$item) {
        if ($item['id'] === $id) { $item = $meta; $found = true; break; }
    }
    if (!$found) $index[] = $meta;
    saveIndex($index);

    return ['ok' => true, 'id' => $id, 'created' => $isNew];
}

function deleteQuiz(): array {
    $body = getBody();
    $id = $body['id'] ?? '';
    if (!$id) return ['ok' => false, 'error' => 'Missing id'];

    $path = quizFilePath($id);
    if (file_exists($path)) unlink($path);

    // Remove from index
    $index = loadIndex();
    $index = array_values(array_filter($index, fn($q) => $q['id'] !== $id));
    saveIndex($index);

    return ['ok' => true];
}

function setStatus(): array {
    $body = getBody();
    $id     = $body['id'] ?? '';
    $status = $body['status'] ?? '';

    $allowed = ['draft', 'open', 'locked', 'closed'];
    if (!$id || !in_array($status, $allowed)) {
        return ['ok' => false, 'error' => 'Invalid id or status'];
    }

    // Update full quiz file
    $path = quizFilePath($id);
    if (!file_exists($path)) return ['ok' => false, 'error' => 'Quiz not found'];

    $quiz = readJson($path);
    $quiz['status'] = $status;
    $quiz['updated_at'] = date('c');
    writeJson($path, $quiz);

    // Update index
    $index = loadIndex();
    foreach ($index as &$item) {
        if ($item['id'] === $id) {
            $item['status'] = $status;
            $item['updated_at'] = $quiz['updated_at'];
            break;
        }
    }
    saveIndex($index);

    return ['ok' => true, 'status' => $status];
}

// ── Submissions ───────────────────────────────────────────────────────────────

function submitQuiz(): array {
    $body = getBody();
    $quizId   = $body['quiz_id'] ?? '';
    $answers  = $body['answers']  ?? [];
    $name     = trim($body['name'] ?? 'Anonim');
    $nim      = trim($body['nim']  ?? '');
    $timeTaken = (int)($body['time_taken'] ?? 0); // seconds

    if (!$quizId) return ['ok' => false, 'error' => 'Missing quiz_id'];

    // Load quiz
    $path = quizFilePath($quizId);
    if (!file_exists($path)) return ['ok' => false, 'error' => 'Quiz not found'];
    $quiz = readJson($path);

    if ($quiz['status'] !== 'open') {
        return ['ok' => false, 'error' => 'Quiz is not open for submissions'];
    }

    // Check retake
    if (!$quiz['settings']['allowRetake'] && ($nim || $name !== 'Anonim')) {
        $subFile = SUBMISSIONS_DIR . 'quiz_' . $quizId . '.json';
        $existing = readJson($subFile);
        foreach ($existing as $sub) {
            if ($nim && $sub['nim'] === $nim) {
                return ['ok' => false, 'error' => 'Anda sudah mengerjakan quiz ini'];
            }
        }
    }

    // Grade
    $totalPoints = 0;
    $earnedPoints = 0;
    $gradedAnswers = [];

    foreach ($quiz['questions'] as $q) {
        $qId = $q['id'];
        $points = (int)($q['points'] ?? 1);
        $totalPoints += $points;
        $userAnswer = $answers[$qId] ?? null;
        $correct = gradeAnswer($q, $userAnswer);
        $earned = $correct ? $points : 0;
        $earnedPoints += $earned;

        $gradedAnswers[$qId] = [
            'answer'  => $userAnswer,
            'correct' => $correct,
            'earned'  => $earned,
            'points'  => $points,
        ];
    }

    $percentage = $totalPoints > 0 ? round(($earnedPoints / $totalPoints) * 100, 1) : 0;
    $passed = $quiz['settings']['passingScore'] > 0
        ? $percentage >= $quiz['settings']['passingScore']
        : true;

    $submission = [
        'id'          => generateId(),
        'quiz_id'     => $quizId,
        'name'        => $name,
        'nim'         => $nim,
        'answers'     => $gradedAnswers,
        'score'       => $earnedPoints,
        'total'       => $totalPoints,
        'percentage'  => $percentage,
        'passed'      => $passed,
        'time_taken'  => $timeTaken,
        'submitted_at'=> date('c'),
        'ip'          => $_SERVER['REMOTE_ADDR'] ?? '',
    ];

    // Save submission
    $subFile = SUBMISSIONS_DIR . 'quiz_' . $quizId . '.json';
    $subs = readJson($subFile);
    $subs[] = $submission;
    writeJson($subFile, $subs);

    // Build response
    $response = [
        'ok'         => true,
        'submission_id' => $submission['id'],
        'score'      => $earnedPoints,
        'total'      => $totalPoints,
        'percentage' => $percentage,
        'passed'     => $passed,
        'time_taken' => $timeTaken,
    ];

    // Include detailed results if showResults is enabled
    if ($quiz['settings']['showResults']) {
        $response['show_results'] = true;
        $response['show_correct'] = $quiz['settings']['showCorrectAnswers'];
        $response['graded']       = $gradedAnswers;
        $response['questions']    = $quiz['questions'];
    }

    return $response;
}

function gradeAnswer(array $q, $userAnswer): bool {
    $type = $q['type'] ?? '';

    switch ($type) {
        case 'multiple_choice':
        case 'dropdown':
            return $userAnswer !== null && (int)$userAnswer === (int)($q['correctAnswer'] ?? -1);

        case 'checkbox':
            $correct = array_map('intval', $q['correctAnswers'] ?? []);
            $given   = array_map('intval', (array)($userAnswer ?? []));
            sort($correct); sort($given);
            return $correct === $given;

        case 'true_false':
            return (string)$userAnswer === (string)($q['correctAnswer'] ?? '');

        case 'short_answer':
        case 'fill_blank':
            if (!isset($q['correctAnswer']) || $q['correctAnswer'] === '') return false;
            $accepted = array_map('trim', explode(',', strtolower($q['correctAnswer'])));
            return in_array(strtolower(trim((string)($userAnswer ?? ''))), $accepted);

        case 'rating':
        case 'date':
        case 'time':
            if (!isset($q['correctAnswer']) || $q['correctAnswer'] === '') return false;
            return (string)$userAnswer === (string)$q['correctAnswer'];

        case 'essay':
            return false; // Manual grading

        default:
            return false;
    }
}

function listSubmissions(): array {
    $quizId = $_GET['quiz_id'] ?? '';
    if (!$quizId) return ['ok' => false, 'error' => 'Missing quiz_id'];

    $subFile = SUBMISSIONS_DIR . 'quiz_' . $quizId . '.json';
    $subs = readJson($subFile);

    // Strip detailed answers for list view
    $light = array_map(function($s) {
        return [
            'id'           => $s['id'],
            'name'         => $s['name'],
            'nim'          => $s['nim'],
            'score'        => $s['score'],
            'total'        => $s['total'],
            'percentage'   => $s['percentage'],
            'passed'       => $s['passed'],
            'time_taken'   => $s['time_taken'],
            'submitted_at' => $s['submitted_at'],
        ];
    }, $subs);

    // Sort newest first
    usort($light, fn($a, $b) => strcmp($b['submitted_at'], $a['submitted_at']));

    return ['ok' => true, 'submissions' => $light];
}

function getSubmission(): array {
    $subId  = $_GET['sub_id']  ?? '';
    $quizId = $_GET['quiz_id'] ?? '';
    if (!$subId || !$quizId) return ['ok' => false, 'error' => 'Missing params'];

    $subFile = SUBMISSIONS_DIR . 'quiz_' . $quizId . '.json';
    $subs = readJson($subFile);
    foreach ($subs as $s) {
        if ($s['id'] === $subId) {
            // Also attach quiz questions for review
            $quizPath = quizFilePath($quizId);
            $quiz = file_exists($quizPath) ? readJson($quizPath) : [];
            return ['ok' => true, 'submission' => $s, 'quiz' => $quiz];
        }
    }
    return ['ok' => false, 'error' => 'Submission not found'];
}

function deleteSubmission(): array {
    $body   = getBody();
    $subId  = $body['sub_id']  ?? '';
    $quizId = $body['quiz_id'] ?? '';
    if (!$subId || !$quizId) return ['ok' => false, 'error' => 'Missing params'];

    $subFile = SUBMISSIONS_DIR . 'quiz_' . $quizId . '.json';
    $subs = readJson($subFile);
    $subs = array_values(array_filter($subs, fn($s) => $s['id'] !== $subId));
    writeJson($subFile, $subs);

    return ['ok' => true];
}
