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
        case 'list_open_quizzes': echo json_encode(listOpenQuizzes()); break;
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

// ── Leaderboard / ranking ─────────────────────────────────────────────────────
/** Higher rank = better. Returns -1 if $a should appear above $b, 1 if below, 0 if tie. */
function compareSubmissionsLeaderboard(array $a, array $b): int {
    $pa = (float)($a['percentage'] ?? 0);
    $pb = (float)($b['percentage'] ?? 0);
    if ($pa != $pb) {
        return $pa > $pb ? -1 : 1;
    }
    $sa = (int)($a['score'] ?? 0);
    $sb = (int)($b['score'] ?? 0);
    if ($sa != $sb) {
        return $sa > $sb ? -1 : 1;
    }
    $ta = (int)($a['time_taken'] ?? 999999999);
    $tb = (int)($b['time_taken'] ?? 999999999);
    if ($ta != $tb) {
        return $ta < $tb ? -1 : 1;
    }
    $da = $a['submitted_at'] ?? '';
    $db = $b['submitted_at'] ?? '';
    if ($da !== $db) {
        return strcmp($da, $db) < 0 ? -1 : 1;
    }
    return strcmp($a['id'] ?? '', $b['id'] ?? '');
}

function submissionsPerformanceTie(array $a, array $b): bool {
    return compareSubmissionsLeaderboard($a, $b) === 0;
}

/**
 * @return array{0: array, 1: array<string,int>} [ sorted best-first, rankById ]
 */
function sortSubmissionsAndAssignRanks(array $subs): array {
    $list = array_values($subs);
    usort($list, function ($a, $b) {
        return compareSubmissionsLeaderboard($a, $b);
    });
    $n = count($list);
    $rankById = [];
    $displayRank = 1;
    for ($i = 0; $i < $n; $i++) {
        if ($i === 0) {
            $displayRank = 1;
        } elseif (!submissionsPerformanceTie($list[$i], $list[$i - 1])) {
            $displayRank = $i + 1;
        }
        $rankById[$list[$i]['id']] = $displayRank;
    }
    return [$list, $rankById];
}

/**
 * @return array{leaderboard: array<int,array>, rankById: array<string,int>}
 */
function buildLeaderboardPayload(array $subs, int $topN = 15): array {
    [$sorted, $rankById] = sortSubmissionsAndAssignRanks($subs);
    $leaderboard = [];
    $cap = min($topN, count($sorted));
    for ($i = 0; $i < $cap; $i++) {
        $s = $sorted[$i];
        $leaderboard[] = [
            'rank'       => $rankById[$s['id']] ?? ($i + 1),
            'name'       => $s['name'] ?? '',
            'nim'        => $s['nim'] ?? '',
            'percentage' => (float)($s['percentage'] ?? 0),
            'score'      => (int)($s['score'] ?? 0),
            'total'      => (int)($s['total'] ?? 0),
            'time_taken' => (int)($s['time_taken'] ?? 0),
            'id'         => $s['id'] ?? '',
        ];
    }
    return ['leaderboard' => $leaderboard, 'rankById' => $rankById];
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

/** Public list: quizzes that are open for students (verified against quiz file). */
function listOpenQuizzes(): array {
    $index = loadIndex();
    $out = [];
    foreach ($index as $meta) {
        if (($meta['status'] ?? '') !== 'open') {
            continue;
        }
        $id = $meta['id'] ?? '';
        if ($id === '') {
            continue;
        }
        $path = quizFilePath($id);
        if (!file_exists($path)) {
            continue;
        }
        $quiz = readJson($path);
        if (($quiz['status'] ?? '') !== 'open') {
            continue;
        }
        $subFile = SUBMISSIONS_DIR . 'quiz_' . $id . '.json';
        $subs = readJson($subFile);
        $out[] = [
            'id'               => $id,
            'title'            => $quiz['title'] ?? $meta['title'] ?? 'Quiz',
            'description'      => $quiz['description'] ?? $meta['description'] ?? '',
            'question_count'   => count($quiz['questions'] ?? []),
            'time_limit'       => (int)($quiz['settings']['timeLimit'] ?? 0),
            'submission_count' => count($subs),
            'updated_at'       => $quiz['updated_at'] ?? $meta['updated_at'] ?? '',
        ];
    }
    usort($out, fn($a, $b) => strcmp($b['updated_at'] ?? '', $a['updated_at'] ?? ''));
    return ['ok' => true, 'quizzes' => $out];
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

    // Ranking & leaderboard (after this submission is saved)
    $allSubs = readJson($subFile);
    $lb = buildLeaderboardPayload($allSubs, 15);
    $response['rank']              = $lb['rankById'][$submission['id']] ?? count($allSubs);
    $response['total_participants'] = count($allSubs);
    $response['leaderboard']       = $lb['leaderboard'];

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

    $lb = buildLeaderboardPayload($subs, 15);

    // Strip detailed answers for list view + attach rank
    $light = array_map(function ($s) use ($lb) {
        $id = $s['id'] ?? '';
        return [
            'id'           => $id,
            'name'         => $s['name'],
            'nim'          => $s['nim'],
            'score'        => $s['score'],
            'total'        => $s['total'],
            'percentage'   => $s['percentage'],
            'passed'       => $s['passed'],
            'time_taken'   => $s['time_taken'],
            'submitted_at' => $s['submitted_at'],
            'rank'         => $lb['rankById'][$id] ?? null,
        ];
    }, $subs);

    // Sort newest first (UI default)
    usort($light, fn($a, $b) => strcmp($b['submitted_at'], $a['submitted_at']));

    return [
        'ok'           => true,
        'submissions'  => $light,
        'leaderboard'  => $lb['leaderboard'],
        'total_count'  => count($subs),
    ];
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
            $lb = buildLeaderboardPayload($subs, 15);
            $rank = $lb['rankById'][$subId] ?? null;
            return [
                'ok'           => true,
                'submission'   => $s,
                'quiz'         => $quiz,
                'rank'         => $rank,
                'total_count'  => count($subs),
                'leaderboard'  => $lb['leaderboard'],
            ];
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