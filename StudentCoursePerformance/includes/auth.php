<?php
declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    ini_set('session.use_strict_mode', '1');
    session_set_cookie_params([
        'httponly' => true,
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'samesite' => 'Lax',
    ]);
    session_start();
}

require_once __DIR__ . '/../config/db.php';

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function require_login(): void
{
    if (empty($_SESSION['user_id'])) {
        header('Location: ../login.php');
        exit;
    }
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf(): void
{
    $token = $_POST['csrf_token'] ?? '';
    if (!is_string($token) || !hash_equals(csrf_token(), $token)) {
        http_response_code(400);
        exit('The form expired or could not be verified. Go back and try again.');
    }
}

function flash(string $message, string $type = 'success'): void
{
    $_SESSION['flash'] = ['message' => $message, 'type' => $type];
}

function take_flash(): ?array
{
    $message = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $message;
}

function redirect(string $path): void
{
    header('Location: ' . $path);
    exit;
}

function grade_for(PDO $pdo, float $percentage): string
{
    $statement = $pdo->prepare(
        'SELECT grade FROM grade_scale
         WHERE min_percentage <= :percentage
         ORDER BY min_percentage DESC
         LIMIT 1'
    );
    $statement->execute(['percentage' => $percentage]);
    $grade = $statement->fetchColumn();
    return $grade === false ? 'N/A' : (string) $grade;
}

function passing_percentage(): float
{
    $configured = getenv('PASSING_PERCENTAGE');
    if ($configured === false || $configured === '') {
        return 40.0;
    }
    if (!is_numeric($configured) || (float) $configured < 0 || (float) $configured > 100) {
        throw new RuntimeException('PASSING_PERCENTAGE must be a number from 0 to 100.');
    }
    return (float) $configured;
}

function enrollment_result(PDO $pdo, int $enrollmentId): array
{
    $statement = $pdo->prepare(
        'SELECT COUNT(a.assessment_id) AS assessment_count,
                COUNT(m.mark_id) AS mark_count,
                COALESCE(SUM(m.obtained_marks), 0) AS obtained,
                COALESCE(SUM(a.max_marks), 0) AS maximum
         FROM enrollments e
         LEFT JOIN assessments a ON a.course_id = e.course_id
         LEFT JOIN marks m ON m.assessment_id = a.assessment_id
                           AND m.enrollment_id = e.enrollment_id
         WHERE e.enrollment_id = :enrollment_id'
    );
    $statement->execute(['enrollment_id' => $enrollmentId]);
    $row = $statement->fetch();
    $complete = $row && (int) $row['assessment_count'] > 0
        && (int) $row['assessment_count'] === (int) $row['mark_count'];
    $percentage = $complete && (float) $row['maximum'] > 0
        ? round((float) $row['obtained'] / (float) $row['maximum'] * 100, 2)
        : null;

    return [
        'complete' => $complete,
        'obtained' => $complete ? (float) $row['obtained'] : null,
        'maximum' => $complete ? (float) $row['maximum'] : null,
        'percentage' => $percentage,
        'grade' => $percentage === null ? 'PENDING' : grade_for($pdo, $percentage),
        'status' => $percentage === null ? 'RESULT PENDING' : ($percentage >= passing_percentage() ? 'PASS' : 'FAIL'),
    ];
}

function post_value(string $key): string
{
    $value = $_POST[$key] ?? '';
    return is_scalar($value) ? trim((string) $value) : '';
}

function require_positive_id(string $value): int
{
    if (!ctype_digit($value) || (int) $value < 1) {
        throw new InvalidArgumentException('Choose a valid record.');
    }
    return (int) $value;
}
