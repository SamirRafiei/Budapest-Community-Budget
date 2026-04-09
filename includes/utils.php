<?php

require_once __DIR__ . '/db.php';

/* ---------- SESSION ---------- */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/* ---------- FLASH MESSAGES ---------- */

function flash_set(string $key, string $message): void
{
    $_SESSION['_flash'][$key] = $message;
}

function flash_get(string $key): ?string
{
    if (!isset($_SESSION['_flash'][$key])) {
        return null;
    }

    $msg = $_SESSION['_flash'][$key];
    unset($_SESSION['_flash'][$key]);
    return $msg;
}

/* ---------- VIEW / REDIRECT ---------- */

function view(string $name, array $data = []): void
{
    extract($data);
    require __DIR__ . '/../views/layout.php';
}

function redirect(string $url): void
{
    header("Location: $url");
    exit;
}

/* ---------- HELPERS ---------- */

function h(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

/* ---------- CATEGORIES ---------- */

function categories(): array
{
    return [
        'Transport',
        'Education',
        'Health',
        'Environment',
        'Culture',
        'Sports'
    ];
}

/* ---------- POSTAL CODE ---------- */

function valid_postal_code(string $code): bool
{
    if ($code === '1007') return true;

    if (!preg_match('/^1\d{3}$/', $code)) {
        return false;
    }

    $district = (int)substr($code, 1, 2);
    $last = (int)substr($code, 3, 1);

    return $district >= 1 && $district <= 23 && $last >= 1 && $last <= 9;
}

/* ---------- VOTING WINDOW ---------- */

function voting_open(?string $approvedAt): bool
{
    if (!$approvedAt) return false;

    $config = require __DIR__ . '/config.php';
    $days = $config['voting_days'] ?? 14;

    return time() <= strtotime($approvedAt . " +{$days} days");
}

/* ---------- REMAINING VOTES ---------- */

function remaining_votes(int $userId, string $category): int
{
    $stmt = db()->prepare("
        SELECT COUNT(*) 
        FROM votes v
        JOIN projects p ON p.id = v.project_id
        WHERE v.user_id = :u
          AND p.category = :c
    ");

    $stmt->execute([
        ':u' => $userId,
        ':c' => $category
    ]);

    return max(0, 3 - (int)$stmt->fetchColumn());
}
