<?php
$page_title = 'Browse Listings';
require_once 'includes/header.php';

$db = Database::getInstance();
$conn = $db->getConnection();

// Get filter parameters
$category = isset($_GET['category']) ? sanitize_input($_GET['category']) : '';
$search = isset($_GET['q']) ? sanitize_input($_GET['q']) : '';
$min_price = isset($_GET['min_price']) ? (float)$_GET['min_price'] : 0;
$max_price = isset($_GET['max_price']) ? (float)$_GET['max_price'] : 999999;
$sort = isset($_GET['sort']) ? sanitize_input($_GET['sort']) : 'newest';
$featured = isset($_GET['featured']) ? 1 : 0;

// Pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = ITEMS_PER_PAGE;
$offset = ($page - 1) * $limit;

// Build WHERE clause
$where_conditions = ["p.status = 'available'"];
$params = [];

if ($category) {
    $where_conditions[] = "c.slug = :category";
    $params['category'] = $category;
}

if ($search) {
    $where_conditions[] = "(p.title LIKE :search OR p.description LIKE :search OR p.species LIKE :search OR p.morph LIKE :search)";
    $params['search'] = '%' . $search . '%';
}

if ($min_price > 0) {
    $where_conditions[] = "p.price >= :min_price";
    $params['min_price'] = $min_price;
}

if ($max_price < 999999) {
    $where_conditions[] = "p.price <= :max_price";
    $params['max_price'] = $max_price;
}

if ($featured) {
    $where_conditions[] = "p.is_featured = 1";
}

$where_sql = implode(' AND ', $where_conditions);

// Determine sort order
$order_by = match($sort) {
    'price_low' => 'p.price ASC',
    'price_high' => 'p.price DESC',
    'popular' => 'p.views_count DESC',
    'oldest' => 'p.created_at ASC',
    default => 'p.created_at DESC'
};

// Get total count
$count_sql = "SELECT COUNT(*) as total FROM products p 
              JOIN categories c ON p.category_id = c.category_id 
              WHERE $where_sql";
$stmt = $conn->prepare($count_sql);
$stmt->execute($params);
$total_items = $stmt->fetch()['total'];
$total_pages = ceil($total_items / $limit);

// Get products
$sql = "SELECT p.*, u.username as seller_name, c.category_name,
        (SELECT image_path FROM product_images WHERE product_id = p.product_id AND is_primary = 1 LIMIT 1) as image
        FROM products p
        JOIN users u ON p.seller_id = u.user_id
        JOIN categories c ON p.category_id = c.category_id
        WHERE $where_sql
        ORDER BY $order_by
        LIMIT :limit OFFSET :offset";

$stmt = $conn->prepare($sql);
foreach ($params as $key => $value) {
    $stmt->bindValue(':' . $key, $value);
}
$stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$products = $stmt->fetchAll();

// Get categories for filter
$categories = get_categories_tree($conn);
?>

<div class="row">
    <!-- Filters Sidebar -->
    <div class="col-lg-3 mb-4">
        <div class="card shadow-sm">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0"><i class="bi bi-funnel"></i> Filters</h5>
            </div>
            <div class="card-body">
                <form method="GET" action="" id="filterForm">
                    <!-- Search -->
                    <div class="mb-3">
                        <label class="form-label fw-bold">Search</label>
                        <input type="text" class="form-control" name="q" placeholder="Search listings..." 
                               value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                    
                    <!-- Category Filter -->
                    <div class="mb-3">
                        <label class="form-label fw-bold">Category</label>
                        <select class="form-select" name="category">
                            <option value="">All Categories</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?php echo htmlspecialchars($cat['slug']); ?>" 
                                        <?php echo $category === $cat['slug'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($cat['category_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <!-- Price Range -->
                    <div class="mb-3">
                        <label class="form-label fw-bold">Price Range</label>
                        <div class="row g-2">
                            <div class="col-6">
                                <input type="number" class="form-control" name="min_price" placeholder="Min" 
                                       value="<?php echo $min_price > 0 ? $min_price : ''; ?>" min="0" step="0.01">
                            </div>
                            <div class="col-6">
                                <input type="number" class="form-control" name="max_price" placeholder="Max" 
                                       value="<?php echo $max_price < 999999 ? $max_price : ''; ?>" min="0" step="0.01">
                            </div>
                        </div>
                    </div>
                    
                    <!-- Featured Only -->
                    <div class="mb-3 form-check">
                        <input type="checkbox" class="form-check-input" id="featured" name="featured" 
                               value="1" <?php echo $featured ? 'checked' : ''; ?>>
                        <label class="form-check-label" for="featured">
                            <i class="bi bi-star-fill text-warning"></i> Featured Only
                        </label>
                    </div>
                    
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="bi bi-search"></i> Apply Filters
                    </button>
                    <a href="browse.php" class="btn btn-outline-secondary w-100 mt-2">
                        <i class="bi bi-x-circle"></i> Clear Filters
                    </a>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Products Grid -->
    <div class="col-lg-9">
        <!-- Results Header -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <div>
                <h3 class="mb-1">
                    <?php if ($search): ?>
                        Search Results for "<?php echo htmlspecialchars($search); ?>"
                    <?php elseif ($category): ?>
                        <?php 
                        $cat_name = array_filter($categories, fn($c) => $c['slug'] === $category);
                        echo htmlspecialchars(array_values($cat_name)[0]['category_name'] ?? 'Browse');
                        ?>
                    <?php else: ?>
                        All Listings
                    <?php endif; ?>
                </h3>
                <p class="text-muted mb-0"><?php echo $total_items; ?> listings found</p>
            </div>
            
            <!-- Sort -->
            <div>
                <select class="form-select" name="sort" onchange="updateSort(this.value)">
                    <option value="newest" <?php echo $sort === 'newest' ? 'selected' : ''; ?>>Newest First</option>
                    <option value="oldest" <?php echo $sort === 'oldest' ? 'selected' : ''; ?>>Oldest First</option>
                    <option value="price_low" <?php echo $sort === 'price_low' ? 'selected' : ''; ?>>Price: Low to High</option>
                    <option value="price_high" <?php echo $sort === 'price_high' ? 'selected' : ''; ?>>Price: High to Low</option>
                    <option value="popular" <?php echo $sort === 'popular' ? 'selected' : ''; ?>>Most Popular</option>
                </select>
            </div>
        </div>
        
        <?php if (empty($products)): ?>
            <div class="alert alert-info">
                <i class="bi bi-info-circle"></i> No listings found. Try adjusting your filters.
            </div>
        <?php else: ?>
            <!-- Products Grid -->
            <div class="row">
                <?php foreach ($products as $product): ?>
                <div class="col-md-6 col-lg-4 mb-4">
                    <div class="card h-100 shadow-sm product-card">
                        <div class="position-relative">
                            <?php if ($product['image']): ?>
                                <img src="<?php echo htmlspecialchars($product['image']); ?>" 
                                     class="card-img-top" 
                                     alt="<?php echo htmlspecialchars($product['title']); ?>" 
                                     style="height: 250px; object-fit: cover;">
                            <?php else: ?>
                                <div class="bg-light d-flex align-items-center justify-content-center" style="height: 250px;">
                                    <i class="bi bi-image text-muted" style="font-size: 4rem;"></i>
                                </div>
                            <?php endif; ?>
                            
                            <?php if ($product['is_featured']): ?>
                                <span class="badge bg-warning position-absolute top-0 end-0 m-2">
                                    <i class="bi bi-star-fill"></i> Featured
                                </span>
                            <?php endif; ?>
                        </div>
                        
                        <div class="card-body">
                            <h5 class="card-title">
                                <a href="product.php?id=<?php echo $product['product_id']; ?>" 
                                   class="text-decoration-none text-dark">
                                    <?php echo htmlspecialchars($product['title']); ?>
                                </a>
                            </h5>
                            
                            <p class="card-text small text-muted mb-2">
                                <i class="bi bi-tag"></i> <?php echo htmlspecialchars($product['category_name']); ?>
                            </p>
                            
                            <?php if ($product['species']): ?>
                            <p class="card-text small mb-2">
                                <strong>Species:</strong> <?php echo htmlspecialchars($product['species']); ?>
                                <?php if ($product['morph']): ?>
                                    <br><strong>Morph:</strong> <?php echo htmlspecialchars($product['morph']); ?>
                                <?php endif; ?>
                            </p>
                            <?php endif; ?>
                            
                            <p class="card-text">
                                <?php echo truncate_text($product['description'], 80); ?>
                            </p>
                            
                            <div class="d-flex justify-content-between align-items-center mt-3">
                                <span class="h4 mb-0 text-primary"><?php echo format_price($product['price']); ?></span>
                                <small class="text-muted">
                                    <i class="bi bi-eye"></i> <?php echo $product['views_count']; ?>
                                </small>
                            </div>
                        </div>
                        
                        <div class="card-footer bg-transparent border-top">
                            <div class="d-flex justify-content-between align-items-center">
                                <small class="text-muted">
                                    <i class="bi bi-person"></i> <?php echo htmlspecialchars($product['seller_name']); ?>
                                </small>
                                <small class="text-muted">
                                    <?php echo time_ago($product['created_at']); ?>
                                </small>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            
            <!-- Pagination -->
            <?php echo generate_pagination($page, $total_pages, 'browse.php'); ?>
        <?php endif; ?>
    </div>
</div>

<script>
function updateSort(value) {
    const url = new URL(window.location);
    url.searchParams.set('sort', value);
    window.location = url.toString();
}
</script>

<?php require_once 'includes/footer.php'; ?>
