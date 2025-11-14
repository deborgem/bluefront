<?php
/**
 * Helper Functions
 * General utility functions
 */

/**
 * Redirect to URL
 */
function redirect($url) {
    header("Location: " . $url);
    exit();
}

/**
 * Set flash message
 */
function set_flash_message($message, $type = 'info') {
    $_SESSION['flash_message'] = [
        'message' => $message,
        'type' => $type
    ];
}

/**
 * Get and clear flash message
 */
function get_flash_message() {
    if (isset($_SESSION['flash_message'])) {
        $message = $_SESSION['flash_message'];
        unset($_SESSION['flash_message']);
        return $message;
    }
    return null;
}

/**
 * Display flash message HTML
 */
function display_flash_message() {
    $flash = get_flash_message();
    if ($flash) {
        $type_class = '';
        switch($flash['type']) {
            case 'success': $type_class = 'alert-success'; break;
            case 'error': $type_class = 'alert-danger'; break;
            case 'warning': $type_class = 'alert-warning'; break;
            default: $type_class = 'alert-info';
        }
        
        return '<div class="alert ' . $type_class . ' alert-dismissible fade show" role="alert">' .
               htmlspecialchars($flash['message']) .
               '<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
    }
    return '';
}

/**
 * Format price
 */
function format_price($amount) {
    return '$' . number_format($amount, 2);
}

/**
 * Format date
 */
function format_date($date, $format = 'M d, Y') {
    return date($format, strtotime($date));
}

/**
 * Time ago function
 */
function time_ago($timestamp) {
    $time = time() - strtotime($timestamp);
    
    if ($time < 60) return 'just now';
    if ($time < 3600) return floor($time / 60) . ' minutes ago';
    if ($time < 86400) return floor($time / 3600) . ' hours ago';
    if ($time < 604800) return floor($time / 86400) . ' days ago';
    if ($time < 2592000) return floor($time / 604800) . ' weeks ago';
    if ($time < 31536000) return floor($time / 2592000) . ' months ago';
    return floor($time / 31536000) . ' years ago';
}

/**
 * Generate pagination
 */
function generate_pagination($current_page, $total_pages, $base_url) {
    if ($total_pages <= 1) return '';
    
    $html = '<nav aria-label="Page navigation"><ul class="pagination justify-content-center">';
    
    // Previous button
    if ($current_page > 1) {
        $html .= '<li class="page-item"><a class="page-link" href="' . $base_url . '?page=' . ($current_page - 1) . '">Previous</a></li>';
    }
    
    // Page numbers
    $start = max(1, $current_page - 2);
    $end = min($total_pages, $current_page + 2);
    
    if ($start > 1) {
        $html .= '<li class="page-item"><a class="page-link" href="' . $base_url . '?page=1">1</a></li>';
        if ($start > 2) $html .= '<li class="page-item disabled"><span class="page-link">...</span></li>';
    }
    
    for ($i = $start; $i <= $end; $i++) {
        $active = ($i == $current_page) ? 'active' : '';
        $html .= '<li class="page-item ' . $active . '"><a class="page-link" href="' . $base_url . '?page=' . $i . '">' . $i . '</a></li>';
    }
    
    if ($end < $total_pages) {
        if ($end < $total_pages - 1) $html .= '<li class="page-item disabled"><span class="page-link">...</span></li>';
        $html .= '<li class="page-item"><a class="page-link" href="' . $base_url . '?page=' . $total_pages . '">' . $total_pages . '</a></li>';
    }
    
    // Next button
    if ($current_page < $total_pages) {
        $html .= '<li class="page-item"><a class="page-link" href="' . $base_url . '?page=' . ($current_page + 1) . '">Next</a></li>';
    }
    
    $html .= '</ul></nav>';
    return $html;
}

/**
 * Truncate text
 */
function truncate_text($text, $length = 100, $suffix = '...') {
    if (strlen($text) <= $length) return $text;
    return substr($text, 0, $length) . $suffix;
}

/**
 * Get active subscription for user
 */
function get_active_subscription($user_id, $conn) {
    $stmt = $conn->prepare("
        SELECT us.*, sp.plan_name, sp.max_listings, sp.featured_listings 
        FROM user_subscriptions us
        JOIN subscription_plans sp ON us.plan_id = sp.plan_id
        WHERE us.user_id = :user_id 
        AND us.status = 'active'
        AND us.end_date >= CURDATE()
        ORDER BY us.end_date DESC
        LIMIT 1
    ");
    $stmt->execute(['user_id' => $user_id]);
    return $stmt->fetch();
}

/**
 * Check if user can add listing
 */
function can_add_listing($user_id, $conn) {
    $subscription = get_active_subscription($user_id, $conn);
    
    if (!$subscription) {
        return ['can_add' => false, 'reason' => 'No active subscription'];
    }
    
    // Count current listings
    $stmt = $conn->prepare("
        SELECT COUNT(*) as count 
        FROM products 
        WHERE seller_id = :user_id 
        AND status != 'sold'
    ");
    $stmt->execute(['user_id' => $user_id]);
    $result = $stmt->fetch();
    
    if ($result['count'] >= $subscription['max_listings']) {
        return ['can_add' => false, 'reason' => 'Listing limit reached'];
    }
    
    return ['can_add' => true];
}

/**
 * Get categories tree
 */
function get_categories_tree($conn, $parent_id = null) {
    $sql = "SELECT * FROM categories WHERE parent_category_id ";
    $sql .= $parent_id ? "= :parent_id" : "IS NULL";
    $sql .= " AND is_active = 1 ORDER BY display_order, category_name";
    
    $stmt = $conn->prepare($sql);
    if ($parent_id) {
        $stmt->execute(['parent_id' => $parent_id]);
    } else {
        $stmt->execute();
    }
    
    return $stmt->fetchAll();
}

/**
 * Send email (basic function - use PHPMailer in production)
 */
function send_email($to, $subject, $message, $headers = []) {
    $default_headers = [
        'From' => SMTP_FROM_EMAIL,
        'Reply-To' => SMTP_FROM_EMAIL,
        'X-Mailer' => 'PHP/' . phpversion(),
        'MIME-Version' => '1.0',
        'Content-Type' => 'text/html; charset=UTF-8'
    ];
    
    $headers = array_merge($default_headers, $headers);
    $header_string = '';
    foreach ($headers as $key => $value) {
        $header_string .= "$key: $value\r\n";
    }
    
    return mail($to, $subject, $message, $header_string);
}

/**
 * Generate order number
 */
function generate_order_number() {
    return 'ORD-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -6));
}

/**
 * Calculate cart total
 */
function calculate_cart_total($user_id, $conn) {
    $stmt = $conn->prepare("
        SELECT SUM(p.price * c.quantity) as total
        FROM cart c
        JOIN products p ON c.product_id = p.product_id
        WHERE c.user_id = :user_id AND p.status = 'available'
    ");
    $stmt->execute(['user_id' => $user_id]);
    $result = $stmt->fetch();
    return $result['total'] ?? 0;
}

/**
 * Get cart items count
 */
function get_cart_count($user_id, $conn) {
    $stmt = $conn->prepare("
        SELECT SUM(quantity) as count 
        FROM cart 
        WHERE user_id = :user_id
    ");
    $stmt->execute(['user_id' => $user_id]);
    $result = $stmt->fetch();
    return $result['count'] ?? 0;
}
?>
