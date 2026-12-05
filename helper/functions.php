<?php
/** Small shared helpers: output escaping, input cleaning, CSRF tokens, and app-relative URLs. */
declare(strict_types=1);

/** Escape text for HTML output. Use on every value that came from a user or the database. */
function h(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Trim a text input, strip control characters, and cap its length. Returns '' for non-strings. */
function clean_text(mixed $value, int $maxLength = 255): string
{
    if (!is_string($value)) {
        return '';
    }
    $value = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', trim($value)) ?? '';
    return mb_substr($value, 0, $maxLength);
}

/** URL of a file inside this app, whether it runs at the web root or in a subfolder. */
function app_url(string $path = ''): string
{
    static $base = null;
    if ($base === null) {
        $root = realpath(__DIR__ . '/..') ?: '';
        $docRoot = realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: '';
        $base = ($docRoot !== '' && str_starts_with($root, $docRoot))
            ? str_replace('\\', '/', substr($root, strlen($docRoot)))
            : '';
    }
    return rtrim($base, '/') . '/' . ltrim($path, '/');
}

/** Only allow redirects back into this app (blocks open redirects such as //evil.example). */
function safe_next(mixed $next): ?string
{
    if (!is_string($next) || $next === '' || !str_starts_with($next, '/') || str_starts_with($next, '//')
        || str_contains($next, '\\') || preg_match('/[\r\n]/', $next)) {
        return null;
    }
    $base = rtrim(app_url(), '/');
    return ($base === '' || str_starts_with($next, $base . '/')) ? $next : null;
}

function redirect(string $url): never
{
    header('Location: ' . $url, true, 303);
    exit;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . h(csrf_token()) . '">';
}

function csrf_valid(): bool
{
    $sent = $_POST['csrf'] ?? '';
    return is_string($sent) && !empty($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $sent);
}

// ---------- Shared helpers for database-backed pages ----------

// The business is in Utah: dates and times on pages and in new records use Mountain Time.
date_default_timezone_set('America/Denver');

/** One-time message shown on the next page (after a redirect). Type: success, error, or warn. */
function flash(string $message, string $type = 'success'): void
{
    $_SESSION['flash'] = ['message' => $message, 'type' => $type];
}

/** Print and clear the pending flash message, if any. */
function flash_html(): string
{
    if (empty($_SESSION['flash'])) {
        return '';
    }
    ['message' => $message, 'type' => $type] = $_SESSION['flash'];
    unset($_SESSION['flash']);
    $role = $type === 'error' ? 'alert' : 'status';
    return '<div class="notice ' . h($type) . '" role="' . $role . '">' . h($message) . '</div>';
}

function money(float|int|string|null $amount): string
{
    return '$' . number_format((float) $amount, 2);
}

/** A quantity without trailing zeros: 74, 12.5, 0.85. */
function qty(float|int|string|null $amount): string
{
    $text = number_format((float) $amount, 2, '.', ',');
    return rtrim(rtrim($text, '0'), '.');
}

/** True for a nonnegative amount with up to two decimal places, such as 0, 12, or 19.75. */
function is_amount(string $value): bool
{
    return (bool) preg_match('/^\d{1,9}(\.\d{1,2})?$/', $value);
}

/** True for a real calendar date in YYYY-MM-DD form. */
function is_date(string $value): bool
{
    $d = DateTime::createFromFormat('!Y-m-d', $value);
    return $d !== false && $d->format('Y-m-d') === $value;
}

function today(): string
{
    return date('Y-m-d');
}

function now_local(): string
{
    return date('Y-m-d H:i');
}

/** Display a stored date or date-time, such as "Oct 14, 2026" or "Oct 14, 2026, 9:20 AM". */
function nice_date(?string $value, bool $withTime = false): string
{
    if ($value === null || $value === '') {
        return '';
    }
    $ts = strtotime($value);
    return $ts === false ? $value : date($withTime ? 'M j, Y, g:i A' : 'M j, Y', $ts);
}

/** Display IDs the way the project documents do: P1001, M2001, E01. */
function material_code(int|string $id): string { return 'M' . $id; }
function product_code(int|string $id): string  { return 'P' . $id; }
function employee_code(int|string $id): string { return sprintf('E%02d', (int) $id); }

/** Read an integer ID from the query string, or null. */
function id_param(string $name = 'id'): ?int
{
    $raw = $_GET[$name] ?? $_POST[$name] ?? null;
    if (!is_string($raw)) {
        return null;
    }
    $raw = ltrim(trim($raw), 'MmPpEe');        // accept M2001 as well as 2001
    return ctype_digit($raw) && $raw !== '' ? (int) $raw : null;
}

/** Field error markup and matching attributes for a form input. */
function field_error(array $errors, string $field): string
{
    return '<span class="field-error" id="' . h($field) . '-error">' . h($errors[$field] ?? '') . '</span>';
}

function invalid_attr(array $errors, string $field): string
{
    return isset($errors[$field]) ? ' aria-invalid="true" aria-describedby="' . h($field) . '-error"' : '';
}

/** <option> list with the matching value selected. $options is value => label, or a plain list. */
function options_html(array $options, ?string $selected, string $placeholder = ''): string
{
    $html = $placeholder !== '' ? '<option value="">' . h($placeholder) . '</option>' : '';
    foreach ($options as $value => $label) {
        $value = is_int($value) ? $label : $value;
        $html .= '<option value="' . h((string) $value) . '"' . ((string) $value === (string) $selected ? ' selected' : '') . '>' . h((string) $label) . '</option>';
    }
    return $html;
}

/** Summary box listing every form error. */
function error_summary(array $errors): string
{
    if (!$errors) {
        return '';
    }
    return '<div class="notice error" role="alert" tabindex="-1" id="form-errors"><strong>Please correct the highlighted fields.</strong> '
        . h(implode(' ', $errors)) . '</div>';
}

/** Escape a value for use inside a SQL LIKE pattern (used with ESCAPE '\'). */
function like_pattern(string $text): string
{
    return '%' . strtr($text, ['\\' => '\\\\', '%' => '\\%', '_' => '\\_']) . '%';
}

/** Status badge: Active is green; Inactive and Disabled are gray. */
function status_badge(string $status): string
{
    $inactive = in_array($status, ['Inactive', 'Disabled'], true) ? ' inactive' : '';
    return '<span class="badge' . $inactive . '">' . h($status) . '</span>';
}
