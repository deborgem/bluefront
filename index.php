<?php
$page_title = 'Home';
require_once 'includes/header.php';

$db = Database::getInstance();
$conn = $db->getConnection();

// Get featured products
$stmt = $conn->prepare("
    SELECT p.*, u.username as seller_name, c.category_name,
           (SELECT image_path FROM product_images WHERE product_id = p.product_id AND is_primary = 1 LIMIT 1) as image
    FROM products p
    JOIN users u ON p.seller_id = u.user_id
    JOIN categories c ON p.category_id = c.category_id
    WHERE p.status = 'available' AND p.is_featured = 1
    ORDER BY p.created_at DESC
    LIMIT 8
");
$stmt->execute();
$featured_products = $stmt->fetchAll();

// Get recent products
$stmt = $conn->prepare("
    SELECT p.*, u.username as seller_name, c.category_name,
           (SELECT image_path FROM product_images WHERE product_id = p.product_id AND is_primary = 1 LIMIT 1) as image
    FROM products p
    JOIN users u ON p.seller_id = u.user_id
    JOIN categories c ON p.category_id = c.category_id
    WHERE p.status = 'available'
    ORDER BY p.created_at DESC
    LIMIT 12
");
$stmt->execute();
$recent_products = $stmt->fetchAll();
?>

<!-- Hero Section -->
<div class="hero-section bg-primary text-white py-5 mb-5" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-6">
                <h1 class="display-4 fw-bold mb-3">Welcome to <?php echo SITE_NAME; ?></h1>
                <p class="lead mb-4">The premier marketplace for exotic reptiles, amphibians, and invertebrates. Buy, sell, and connect with fellow enthusiasts.</p>
                <div class="d-flex gap-2">
                    <a href="browse.php" class="btn btn-light btn-lg">
                        <i class="bi bi-grid"></i> Browse Listings
                    </a>
                    <?php if (!is_logged_in()): ?>
                    <a href="register.php" class="btn btn-outline-light btn-lg">
                        <i class="bi bi-person-plus"></i> Sign Up Free
                    </a>
                    <?php endif; ?>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="text-center">
                    <i class="bi bi-badge-4k" style="font-size: 200px; opacity: 0.3;"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Features Section -->
<div class="row mb-5">
    <div class="col-md-4 mb-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body text-center p-4">
                <div class="feature-icon bg-primary bg-gradient text-white rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width: 60px; height: 60px;">
                    <i class="bi bi-shield-check fs-4"></i>
                </div>
                <h5 class="card-title">Verified Sellers</h5>
                <p class="card-text text-muted">All sellers are verified and rated by our community for your peace of mind.</p>
            </div>
        </div>
    </div>
    
    <div class="col-md-4 mb-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body text-center p-4">
                <div class="feature-icon bg-success bg-gradient text-white rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width: 60px; height: 60px;">
                    <i class="bi bi-truck fs-4"></i>
                </div>
                <h5 class="card-title">Safe Shipping</h5>
                <p class="card-text text-muted">Live arrival guaranteed with our approved shipping partners and methods.</p>
            </div>
        </div>
    </div>
    
    <div class="col-md-4 mb-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body text-center p-4">
                <div class="feature-icon bg-info bg-gradient text-white rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width: 60px; height: 60px;">
                    <i class="bi bi-chat-dots fs-4"></i>
                </div>
                <h5 class="card-title">Community Support</h5>
                <p class="card-text text-muted">Join thousands of reptile enthusiasts sharing knowledge and experiences.</p>
            </div>
        </div>
    </div>
</div>

<!-- Featured Products -->
<?php if (!empty($featured_products)): ?>
<div class="mb-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="mb-0"><i class="bi bi-star-fill text-warning"></i> Featured Listings</h2>
        <a href="browse.php?featured=1" class="btn btn-outline-primary">View All</a>
    </div>
    
    <div class="row">
        <?php foreach ($featured_products as $product): ?>
        <div class="col-lg-3 col-md-4 col-sm-6 mb-4">
            <div class="card h-100 shadow-sm product-card">
                <div class="position-relative">
                    <?php if ($product['image']): ?>
                        <img src="<?php echo htmlspecialchars($product['image']); ?>" class="card-img-top" alt="<?php echo htmlspecialchars($product['title']); ?>" style="height: 200px; object-fit: cover;">
                    <?php else: ?>
                        <div class="bg-light d-flex align-items-center justify-content-center" style="height: 200px;">
                            <i class="bi bi-image text-muted" style="font-size: 3rem;"></i>
                        </div>
                    <?php endif; ?>
                    <span class="badge bg-warning position-absolute top-0 end-0 m-2">
                        <i class="bi bi-star-fill"></i> Featured
                    </span>
                </div>
                <div class="card-body">
                    <h6 class="card-title">
                        <a href="product.php?id=<?php echo $product['product_id']; ?>" class="text-decoration-none text-dark">
                            <?php echo htmlspecialchars($product['title']); ?>
                        </a>
                    </h6>
                    <p class="card-text small text-muted mb-2">
                        <i class="bi bi-tag"></i> <?php echo htmlspecialchars($product['category_name']); ?>
                    </p>
                    <?php if ($product['species']): ?>
                    <p class="card-text small text-muted mb-2">
                        <?php echo htmlspecialchars($product['species']); ?>
                        <?php if ($product['morph']): ?>
                            - <?php echo htmlspecialchars($product['morph']); ?>
                        <?php endif; ?>
                    </p>
                    <?php endif; ?>
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="h5 mb-0 text-primary"><?php echo format_price($product['price']); ?></span>
                        <small class="text-muted"><i class="bi bi-eye"></i> <?php echo $product['views_count']; ?></small>
                    </div>
                </div>
                <div class="card-footer bg-transparent">
                    <small class="text-muted">
                        <i class="bi bi-person"></i> <?php echo htmlspecialchars($product['seller_name']); ?>
                    </small>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>

<!-- Recent Listings -->
<div class="mb-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="mb-0"><i class="bi bi-clock-history"></i> Recent Listings</h2>
        <a href="browse.php" class="btn btn-outline-primary">View All</a>
    </div>
    
    <div class="row">
        <?php foreach ($recent_products as $product): ?>
        <div class="col-lg-3 col-md-4 col-sm-6 mb-4">
            <div class="card h-100 shadow-sm product-card">
                <?php if ($product['image']): ?>
                    <img src="<?php echo htmlspecialchars($product['image']); ?>" class="card-img-top" alt="<?php echo htmlspecialchars($product['title']); ?>" style="height: 200px; object-fit: cover;">
                <?php else: ?>
                    <div class="bg-light d-flex align-items-center justify-content-center" style="height: 200px;">
                        <i class="bi bi-image text-muted" style="font-size: 3rem;"></i>
                    </div>
                <?php endif; ?>
                <div class="card-body">
                    <h6 class="card-title">
                        <a href="product.php?id=<?php echo $product['product_id']; ?>" class="text-decoration-none text-dark">
                            <?php echo htmlspecialchars($product['title']); ?>
                        </a>
                    </h6>
                    <p class="card-text small text-muted mb-2">
                        <i class="bi bi-tag"></i> <?php echo htmlspecialchars($product['category_name']); ?>
                    </p>
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="h5 mb-0 text-primary"><?php echo format_price($product['price']); ?></span>
                        <small class="text-muted"><?php echo time_ago($product['created_at']); ?></small>
                    </div>
                </div>
                <div class="card-footer bg-transparent">
                    <small class="text-muted">
                        <i class="bi bi-person"></i> <?php echo htmlspecialchars($product['seller_name']); ?>
                    </small>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>

<!-- Call to Action -->
<div class="row mb-5">
    <div class="col-md-6 mb-4">
        <div class="card bg-primary text-white border-0 h-100">
            <div class="card-body p-4">
                <h3 class="card-title"><i class="bi bi-shop"></i> Start Selling</h3>
                <p class="card-text">Turn your passion into profit. List your animals and supplies to reach thousands of buyers.</p>
                <a href="subscriptions.php" class="btn btn-light">View Subscription Plans</a>
            </div>
        </div>
    </div>
    
    <div class="col-md-6 mb-4">
        <div class="card bg-success text-white border-0 h-100">
            <div class="card-body p-4">
                <h3 class="card-title"><i class="bi bi-bookmark-star"></i> Find Your Next Pet</h3>
                <p class="card-text">Browse thousands of listings from verified breeders and find your perfect companion.</p>
                <a href="browse.php" class="btn btn-light">Start Browsing</a>
            </div>
        </div>
    </div>
</div>

<style>
.product-card {
    transition: transform 0.2s, box-shadow 0.2s;
}

.product-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15) !important;
}
</style>

<?php require_once 'includes/footer.php'; ?>
