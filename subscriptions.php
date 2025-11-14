<?php
$page_title = 'Subscription Plans';
require_once 'includes/header.php';

$db = Database::getInstance();
$conn = $db->getConnection();

// Get subscription plans
$stmt = $conn->prepare("
    SELECT * FROM subscription_plans 
    WHERE is_active = 1 
    ORDER BY price ASC
");
$stmt->execute();
$plans = $stmt->fetchAll();

// Get user's current subscription if logged in
$current_subscription = null;
if (is_logged_in()) {
    $current_subscription = get_active_subscription($_SESSION['user_id'], $conn);
}
?>

<div class="text-center mb-5">
    <h1 class="display-4 fw-bold mb-3">Choose Your Plan</h1>
    <p class="lead text-muted">Start selling with our flexible subscription plans</p>
</div>

<div class="row justify-content-center">
    <?php foreach ($plans as $index => $plan): ?>
    <div class="col-lg-4 col-md-6 mb-4">
        <div class="card subscription-plan h-100 shadow-sm <?php echo $index === 1 ? 'featured' : ''; ?>">
            <?php if ($index === 1): ?>
            <!-- Featured badge handled by CSS -->
            <?php endif; ?>
            
            <div class="card-header text-center py-4 <?php echo $index === 1 ? 'bg-primary text-white' : 'bg-light'; ?>">
                <h3 class="mb-0"><?php echo htmlspecialchars($plan['plan_name']); ?></h3>
            </div>
            
            <div class="card-body d-flex flex-column">
                <div class="text-center mb-4">
                    <div class="display-4 fw-bold text-primary mb-2">
                        <?php echo format_price($plan['price']); ?>
                    </div>
                    <div class="text-muted">
                        per <?php echo htmlspecialchars($plan['billing_cycle']); ?>
                    </div>
                </div>
                
                <div class="mb-4">
                    <p class="text-muted"><?php echo htmlspecialchars($plan['description']); ?></p>
                </div>
                
                <ul class="list-unstyled mb-4">
                    <li class="mb-3">
                        <i class="bi bi-check-circle-fill text-success me-2"></i>
                        <strong><?php echo $plan['max_listings']; ?></strong> listings
                    </li>
                    
                    <?php if ($plan['featured_listings'] > 0): ?>
                    <li class="mb-3">
                        <i class="bi bi-check-circle-fill text-success me-2"></i>
                        <strong><?php echo $plan['featured_listings']; ?></strong> featured listings
                    </li>
                    <?php endif; ?>
                    
                    <li class="mb-3">
                        <i class="bi bi-check-circle-fill text-success me-2"></i>
                        <?php echo $plan['priority_support'] ? 'Priority' : 'Standard'; ?> support
                    </li>
                    
                    <li class="mb-3">
                        <i class="bi bi-check-circle-fill text-success me-2"></i>
                        Image uploads
                    </li>
                    
                    <li class="mb-3">
                        <i class="bi bi-check-circle-fill text-success me-2"></i>
                        Messaging system
                    </li>
                    
                    <li class="mb-3">
                        <i class="bi bi-check-circle-fill text-success me-2"></i>
                        Seller analytics
                    </li>
                    
                    <?php if ($plan['priority_support']): ?>
                    <li class="mb-3">
                        <i class="bi bi-check-circle-fill text-success me-2"></i>
                        Priority listing placement
                    </li>
                    <?php endif; ?>
                </ul>
                
                <div class="mt-auto">
                    <?php if (is_logged_in()): ?>
                        <?php if ($current_subscription && $current_subscription['plan_id'] == $plan['plan_id']): ?>
                            <button class="btn btn-success w-100 disabled" disabled>
                                <i class="bi bi-check-circle"></i> Current Plan
                            </button>
                        <?php else: ?>
                            <a href="checkout.php?plan=<?php echo $plan['plan_id']; ?>" 
                               class="btn <?php echo $index === 1 ? 'btn-primary' : 'btn-outline-primary'; ?> w-100">
                                <?php echo $current_subscription ? 'Upgrade to ' : 'Subscribe to '; ?><?php echo htmlspecialchars($plan['plan_name']); ?>
                            </a>
                        <?php endif; ?>
                    <?php else: ?>
                        <a href="register.php?plan=<?php echo $plan['plan_id']; ?>" 
                           class="btn <?php echo $index === 1 ? 'btn-primary' : 'btn-outline-primary'; ?> w-100">
                            Sign Up & Subscribe
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<!-- Features Comparison -->
<div class="mt-5">
    <h2 class="text-center mb-4">Compare Plans</h2>
    <div class="card shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Feature</th>
                        <?php foreach ($plans as $plan): ?>
                        <th class="text-center"><?php echo htmlspecialchars($plan['plan_name']); ?></th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td><strong>Monthly Price</strong></td>
                        <?php foreach ($plans as $plan): ?>
                        <td class="text-center"><?php echo format_price($plan['price']); ?></td>
                        <?php endforeach; ?>
                    </tr>
                    <tr>
                        <td><strong>Active Listings</strong></td>
                        <?php foreach ($plans as $plan): ?>
                        <td class="text-center"><?php echo $plan['max_listings']; ?></td>
                        <?php endforeach; ?>
                    </tr>
                    <tr>
                        <td><strong>Featured Listings</strong></td>
                        <?php foreach ($plans as $plan): ?>
                        <td class="text-center">
                            <?php echo $plan['featured_listings'] > 0 ? $plan['featured_listings'] : '-'; ?>
                        </td>
                        <?php endforeach; ?>
                    </tr>
                    <tr>
                        <td><strong>Support Level</strong></td>
                        <?php foreach ($plans as $plan): ?>
                        <td class="text-center">
                            <?php echo $plan['priority_support'] ? 'Priority' : 'Standard'; ?>
                        </td>
                        <?php endforeach; ?>
                    </tr>
                    <tr>
                        <td><strong>Image Uploads</strong></td>
                        <?php foreach ($plans as $plan): ?>
                        <td class="text-center"><i class="bi bi-check-circle-fill text-success"></i></td>
                        <?php endforeach; ?>
                    </tr>
                    <tr>
                        <td><strong>Messaging System</strong></td>
                        <?php foreach ($plans as $plan): ?>
                        <td class="text-center"><i class="bi bi-check-circle-fill text-success"></i></td>
                        <?php endforeach; ?>
                    </tr>
                    <tr>
                        <td><strong>Analytics Dashboard</strong></td>
                        <?php foreach ($plans as $plan): ?>
                        <td class="text-center"><i class="bi bi-check-circle-fill text-success"></i></td>
                        <?php endforeach; ?>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- FAQ Section -->
<div class="mt-5">
    <h2 class="text-center mb-4">Frequently Asked Questions</h2>
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="accordion" id="faqAccordion">
                <div class="accordion-item">
                    <h2 class="accordion-header">
                        <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#faq1">
                            Can I change my plan later?
                        </button>
                    </h2>
                    <div id="faq1" class="accordion-collapse collapse show" data-bs-parent="#faqAccordion">
                        <div class="accordion-body">
                            Yes! You can upgrade or downgrade your plan at any time. When you upgrade, you'll be charged the prorated difference. When you downgrade, the change takes effect at the end of your current billing cycle.
                        </div>
                    </div>
                </div>
                
                <div class="accordion-item">
                    <h2 class="accordion-header">
                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq2">
                            What happens if I exceed my listing limit?
                        </button>
                    </h2>
                    <div id="faq2" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                        <div class="accordion-body">
                            If you reach your listing limit, you'll need to upgrade to a higher plan or remove some existing listings before creating new ones. You'll receive a notification when you're approaching your limit.
                        </div>
                    </div>
                </div>
                
                <div class="accordion-item">
                    <h2 class="accordion-header">
                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq3">
                            Is there a free trial?
                        </button>
                    </h2>
                    <div id="faq3" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                        <div class="accordion-body">
                            All new accounts can browse and purchase for free. To start selling, you'll need to subscribe to one of our plans. We recommend starting with the Basic plan and upgrading as your business grows.
                        </div>
                    </div>
                </div>
                
                <div class="accordion-item">
                    <h2 class="accordion-header">
                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq4">
                            How do featured listings work?
                        </button>
                    </h2>
                    <div id="faq4" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                        <div class="accordion-body">
                            Featured listings appear at the top of search results and category pages with a special badge. They receive significantly more visibility and typically sell faster. The number of featured listings depends on your subscription plan.
                        </div>
                    </div>
                </div>
                
                <div class="accordion-item">
                    <h2 class="accordion-header">
                        <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq5">
                            What payment methods do you accept?
                        </button>
                    </h2>
                    <div id="faq5" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                        <div class="accordion-body">
                            We accept all major credit cards (Visa, MasterCard, American Express, Discover) and PayPal. All payments are processed securely through our payment processor.
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- CTA Section -->
<div class="mt-5 mb-4">
    <div class="card bg-primary text-white text-center">
        <div class="card-body py-5">
            <h2 class="mb-3">Ready to Start Selling?</h2>
            <p class="lead mb-4">Join thousands of successful sellers on our platform</p>
            <?php if (!is_logged_in()): ?>
            <a href="register.php" class="btn btn-light btn-lg">
                <i class="bi bi-person-plus"></i> Create Free Account
            </a>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
