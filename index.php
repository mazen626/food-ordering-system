<?php
require_once 'db.php';
$pageTitle = 'QuickBite - Home';
require_once 'includes/header.php';
?>

<!-- Homepage Hero / Intro Section -->
<section class="hero-section">
    <div class="container">
        <div class="row align-items-center gy-4">
            <div class="col-lg-7">
                <span class="hero-badge">
                    <i class="bi bi-lightning-charge-fill me-1"></i> Fast &amp; Fresh Delivery
                </span>
                <h1 class="display-5 fw-bold mb-3">
                    Delicious Meals, Delivered Straight to Your Door
                </h1>
                <p class="lead text-secondary mb-4">
                    Explore our handcrafted menu of wraps, burgers, pizzas, and traditional dishes.
                    Order in seconds and enjoy hot, freshly prepared food anytime.
                </p>
                <div class="d-flex flex-wrap gap-3">
                    <a href="#menu" class="btn btn-brand btn-lg px-4 rounded-pill">
                        <i class="bi bi-journal-text me-2"></i>Browse Menu
                    </a>
                    <a href="cart.php" class="btn btn-outline-brand btn-lg px-4 rounded-pill">
                        <i class="bi bi-cart3 me-2"></i>View Cart
                    </a>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="hero-card">
                    <h5 class="fw-bold mb-3">
                        <i class="bi bi-stars text-warning me-2"></i>Today's Highlights
                    </h5>
                    <ul class="list-unstyled mb-0 d-grid gap-3">
                        <li class="d-flex align-items-start gap-3">
                            <span class="badge badge-category rounded-pill px-3 py-2">Wraps</span>
                            <div>
                                <div class="fw-semibold">Chicken Shawarma</div>
                                <small class="text-muted">Grilled chicken wrap with garlic sauce</small>
                            </div>
                        </li>
                        <li class="d-flex align-items-start gap-3">
                            <span class="badge badge-category rounded-pill px-3 py-2">Burgers</span>
                            <div>
                                <div class="fw-semibold">Beef Burger</div>
                                <small class="text-muted">Classic beef burger with cheese and fries</small>
                            </div>
                        </li>
                        <li class="d-flex align-items-start gap-3">
                            <span class="badge badge-category rounded-pill px-3 py-2">Pizza</span>
                            <div>
                                <div class="fw-semibold">Margherita Pizza</div>
                                <small class="text-muted">Tomato, mozzarella and basil</small>
                            </div>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Features / Intro Highlights -->
<section class="py-5">
    <div class="container">
        <div class="row g-4">
            <div class="col-md-4">
                <div class="card feature-card h-100 p-4">
                    <div class="feature-icon">
                        <i class="bi bi-fire"></i>
                    </div>
                    <h5 class="fw-bold">Fresh Ingredients</h5>
                    <p class="text-muted mb-0">
                        Every dish is cooked to order using fresh, locally sourced ingredients.
                    </p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card feature-card h-100 p-4">
                    <div class="feature-icon">
                        <i class="bi bi-truck"></i>
                    </div>
                    <h5 class="fw-bold">Quick Delivery</h5>
                    <p class="text-muted mb-0">
                        Track your order from preparation to doorstep with reliable delivery.
                    </p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card feature-card h-100 p-4">
                    <div class="feature-icon">
                        <i class="bi bi-shield-check"></i>
                    </div>
                    <h5 class="fw-bold">Simple Ordering</h5>
                    <p class="text-muted mb-0">
                        Browse categories, add your favorites to the cart, and check out easily.
                    </p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Menu Section -->
<section id="menu" class="pb-5">
    <div class="container">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <div>
                <h2 class="fw-bold mb-1">Our Menu</h2>
                <p class="text-muted mb-0">Choose from our freshly prepared dishes below.</p>
            </div>
        </div>

        <div class="card menu-card">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th scope="col" class="ps-4">Item</th>
                            <th scope="col">Description</th>
                            <th scope="col">Category</th>
                            <th scope="col" class="text-end">Price</th>
                            <th scope="col" class="text-end pe-4">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $result = mysqli_query($conn, "SELECT * FROM menu_items");
                        if ($result && mysqli_num_rows($result) > 0) {
                            while ($row = mysqli_fetch_assoc($result)) {
                                echo "<tr>";
                                echo "<td class='ps-4 fw-semibold'>" . htmlspecialchars($row["name"]) . "</td>";
                                echo "<td class='text-muted'>" . htmlspecialchars($row["description"]) . "</td>";
                                echo "<td><span class='badge badge-category rounded-pill px-3 py-2'>" . htmlspecialchars($row["category"]) . "</span></td>";
                                echo "<td class='text-end fw-bold'>" . number_format((float)$row["price"], 2) . " SAR</td>";
                                echo "<td class='text-end pe-4'>";
                                echo "<form method='POST' action='cart.php' class='d-inline'>";
                                echo "<input type='hidden' name='action' value='add'>";
                                echo "<input type='hidden' name='item_id' value='" . (int)$row["id"] . "'>";
                                echo "<button type='submit' class='btn btn-brand btn-sm rounded-pill px-3'>";
                                echo "<i class='bi bi-cart-plus me-1'></i>Add</button>";
                                echo "</form>";
                                echo "</td>";
                                echo "</tr>";
                            }
                        } else {
                            echo "<tr><td colspan='5' class='text-center text-muted py-4'>No menu items available.</td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</section>

<?php
require_once 'includes/footer.php';
?>
