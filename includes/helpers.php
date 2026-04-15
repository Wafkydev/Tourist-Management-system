<?php

declare(strict_types=1);

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function sanitize_input(string $value): string
{
    return trim(strip_tags($value));
}

function require_post(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        exit('Method Not Allowed');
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
    $_sessionToken = $_SESSION['csrf_token'] ?? '';

    if (!is_string($token) || !is_string($_sessionToken) || !hash_equals($_sessionToken, $token)) {
        http_response_code(403);
        exit('Invalid CSRF token');
    }
}

function require_login(): void
{
    if (!isset($_SESSION['user'])) {
        header('Location: login.php');
        exit;
    }

    if (($_SESSION['user']['role'] ?? '') === 'admin') {
        header('Location: admin/dashboard.php');
        exit;
    }
}

function available_destinations(): array
{
    return [
        'pulau_perhentian' => 'Pulau Perhentian',
        'cameron_highland' => 'Cameron Highland',
        'langkawi'         => 'Langkawi',
    ];
}

function ticket_prices(): array
{
    return [
        'adult' => 35.00,
        'child' => 20.00,
        'senior' => 25.00,
        'group' => 30.00,
    ];
}

function ticket_category_codes(): array
{
    return [
        'a' => 'adult',
        'c' => 'child',
        's' => 'senior',
        'g' => 'group',
    ];
}

function normalize_ticket_categories(array $categories): array
{
    $prices = ticket_prices();
    $normalized = [];

    foreach ($categories as $category) {
        if (!is_string($category)) {
            continue;
        }

        $clean = strtolower(trim($category));
        if ($clean === '' || !isset($prices[$clean])) {
            continue;
        }

        $normalized[$clean] = $clean;
    }

    return array_values($normalized);
}

function ticket_category_breakdown_from_storage(string $storedCategories): array
{
    if (trim($storedCategories) === '') {
        return [];
    }

    $prices = ticket_prices();
    $breakdown = [];

    // New format support: JSON object, e.g. {"adult":2,"child":1}
    $decoded = json_decode($storedCategories, true);
    if (is_array($decoded)) {
        foreach ($decoded as $key => $value) {
            if (is_string($key)) {
                $category = strtolower(trim($key));
                $qty = (int) $value;

                if ($category !== '' && isset($prices[$category]) && $qty > 0) {
                    $breakdown[$category] = ($breakdown[$category] ?? 0) + $qty;
                }
                continue;
            }

            if (is_string($value)) {
                $category = strtolower(trim($value));
                if ($category !== '' && isset($prices[$category])) {
                    $breakdown[$category] = ($breakdown[$category] ?? 0) + 1;
                }
            }
        }

        if ($breakdown) {
            return $breakdown;
        }
    }

    // Legacy format support: short codes or comma-separated categories
    $codes = ticket_category_codes();
    $rawValues = explode(',', $storedCategories);

    foreach ($rawValues as $value) {
        $clean = strtolower(trim($value));
        if ($clean === '') {
            continue;
        }

        $category = $codes[$clean] ?? $clean;
        if (isset($prices[$category])) {
            $breakdown[$category] = ($breakdown[$category] ?? 0) + 1;
        }
    }

    return $breakdown;
}

function categories_from_storage(string $storedCategories): array
{
    $breakdown = ticket_category_breakdown_from_storage($storedCategories);

    return array_keys($breakdown);
}

function categories_to_storage(array $categories): string
{
    $normalized = normalize_ticket_categories($categories);
    if (!$normalized) {
        return '';
    }

    $codes = array_flip(ticket_category_codes());
    $stored = [];
    foreach ($normalized as $category) {
        $stored[] = $codes[$category] ?? $category;
    }

    return implode(',', $stored);
}

function format_ticket_categories(string $storedCategories): string
{
    $categories = categories_from_storage($storedCategories);

    if (!$categories) {
        return '-';
    }

    $labels = array_map(static fn(string $category): string => ucfirst($category), $categories);

    return implode(', ', $labels);
}

function format_ticket_categories_with_quantity(string $storedCategories): string
{
    $breakdown = ticket_category_breakdown_from_storage($storedCategories);

    if (!$breakdown) {
        return '-';
    }

    $labels = [];
    foreach ($breakdown as $category => $qty) {
        $labels[] = ucfirst($category) . ' x' . $qty;
    }

    return implode(', ', $labels);
}

function quantity_from_ticket_category_storage(string $storedCategories): int
{
    $breakdown = ticket_category_breakdown_from_storage($storedCategories);

    if (!$breakdown) {
        return 0;
    }

    return array_sum($breakdown);
}

function price_per_ticket_for_categories(array $categories): float
{
    $prices = ticket_prices();
    $normalized = normalize_ticket_categories($categories);

    if (!$normalized) {
        return 0;
    }

    $pricePerTicket = 0.0;
    foreach ($normalized as $category) {
        $pricePerTicket += (float) $prices[$category];
    }

    return $pricePerTicket;
}

function calculate_total_price(string|array $categories, int $quantity): float
{
    $normalized = is_array($categories)
        ? normalize_ticket_categories($categories)
        : categories_from_storage($categories);

    if (!$normalized || $quantity < 1) {
        return 0;
    }

    return price_per_ticket_for_categories($normalized) * $quantity;
}

function can_modify_booking(string $bookingDate): bool
{
    $today = new DateTimeImmutable('today');
    $target = new DateTimeImmutable($bookingDate);
    $diffDays = (int) $today->diff($target)->format('%r%a');

    return $diffDays >= 1;
}

function validate_future_or_today(string $bookingDate): bool
{
    $today = new DateTimeImmutable('today');
    $target = DateTimeImmutable::createFromFormat('Y-m-d', $bookingDate);

    if ($target === false) {
        return false;
    }

    return $target >= $today;
}

// ===== ADMIN HELPER FUNCTIONS =====

function require_admin_role(): void
{
    if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
        http_response_code(403);
        header('Location: ../index.php');
        exit;
    }
}

function is_admin_logged_in(): bool
{
    return isset($_SESSION['user']) && $_SESSION['user']['role'] === 'admin';
}

function get_booking_status_badge(string $status): string
{
    $badges = [
        'pending' => '<span class="badge bg-warning">Pending</span>',
        'paid' => '<span class="badge bg-info">Paid</span>',
        'confirmed' => '<span class="badge bg-success">Confirmed</span>',
        'cancelled' => '<span class="badge bg-danger">Cancelled</span>',
    ];

    return $badges[strtolower($status)] ?? '<span class="badge bg-secondary">Unknown</span>';
}

function can_transition_status(string $currentStatus, string $nextStatus): bool
{
    $transitions = [
        'pending' => ['paid', 'cancelled'],
        'paid' => ['confirmed', 'cancelled'],
        'confirmed' => [],
        'cancelled' => [],
    ];

    $current = strtolower($currentStatus);
    $next = strtolower($nextStatus);

    return isset($transitions[$current]) && in_array($next, $transitions[$current], true);
}

function build_booking_query(array $filters): array
{
    $where = ['1=1'];
    $params = [];

    // Search by customer name
    if (!empty($filters['search_name'])) {
        $searchName = '%' . sanitize_input($filters['search_name']) . '%';
        $where[] = 'u.fullname LIKE :search_name';
        $params['search_name'] = $searchName;
    }

    // Filter by ticket category
    if (!empty($filters['ticket_category'])) {
        $category = sanitize_input($filters['ticket_category']);
        $where[] = 'b.ticket_category LIKE :ticket_category';
        $params['ticket_category'] = '%' . $category . '%';
    }

    // Filter by status
    if (!empty($filters['status']) && $filters['status'] !== 'all') {
        $status = sanitize_input($filters['status']);
        $validStatuses = ['pending', 'paid', 'confirmed', 'cancelled'];
        if (in_array($status, $validStatuses, true)) {
            $where[] = 'b.status = :status';
            $params['status'] = $status;
        }
    }

    // Filter by booking date range
    if (!empty($filters['date_from'])) {
        $dateFrom = sanitize_input($filters['date_from']);
        if (validateDate($dateFrom)) {
            $where[] = 'b.booking_date >= :date_from';
            $params['date_from'] = $dateFrom;
        }
    }

    if (!empty($filters['date_to'])) {
        $dateTo = sanitize_input($filters['date_to']);
        if (validateDate($dateTo)) {
            $where[] = 'b.booking_date <= :date_to';
            $params['date_to'] = $dateTo;
        }
    }

    return [
        'where' => implode(' AND ', $where),
        'params' => $params
    ];
}

function validateDate(string $date, string $format = 'Y-m-d'): bool
{
    $d = DateTime::createFromFormat($format, $date);
    return $d && $d->format($format) === $date;
}
