<?php
session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

// Check if user is logged in
if (!isLoggedIn()) {
    redirect('../login.php');
}

$user = getUserById($_SESSION['user_id']);
$categories = getCategories();

$error = '';
$success = '';

if ($_POST) {
    $title = sanitize($_POST['title']);
    $description = sanitize($_POST['description']);
    $price = sanitize($_POST['price']);
    $category_id = sanitize($_POST['category_id']);
    $product_type = sanitize($_POST['product_type']);
    $condition_rating = sanitize($_POST['condition_rating']);

    // Image upload (optional)
    $uploadedImages = [];
    if (isset($_FILES['image']) && !empty($_FILES['image']['name'])) {
        $uploadDir = __DIR__ . '/../assets/uploads/';
        if (!is_dir($uploadDir)) {
            @mkdir($uploadDir, 0777, true);
        }
        $safeName = time() . '_' . preg_replace('/[^a-zA-Z0-9\.\-_]/', '_', $_FILES['image']['name']);
        $targetPath = $uploadDir . $safeName;
        $allowed = ['image/jpeg','image/png','image/gif','image/webp'];
        $mime = @mime_content_type($_FILES['image']['tmp_name']);
        if ($mime && in_array($mime, $allowed)) {
            if (move_uploaded_file($_FILES['image']['tmp_name'], $targetPath)) {
                $uploadedImages[] = 'assets/uploads/' . $safeName;
            } else {
                $error = 'Failed to upload image.';
            }
        } else {
            $error = 'Unsupported image type. Upload JPG, PNG, GIF, or WEBP.';
        }
    }
    
    if (empty($title) || empty($description) || empty($price) || empty($category_id)) {
        $error = 'Please fill in all required fields';
    } elseif (!is_numeric($price) || $price <= 0) {
        $error = 'Please enter a valid price';
    } else {
        $productData = [
            'title' => $title,
            'description' => $description,
            'price' => $price,
            'category_id' => $category_id,
            'seller_id' => $_SESSION['user_id'],
            'product_type' => $product_type,
            'condition_rating' => $condition_rating,
            'images' => json_encode($uploadedImages)
        ];
        
        if (createProduct($productData)) {
            $success = 'Product added successfully! It will be reviewed for quality verification.';
            addUserActivity($_SESSION['user_id'], 'product_added', 20, 'New product added: ' . $title);
            
            // Award badge for first product
            $userProducts = getDashboardStats($_SESSION['user_id'], 'user')['my_products'];
            if ($userProducts == 1) {
                awardBadge($_SESSION['user_id'], 'First Seller', 'fas fa-store');
            }
        } else {
            $error = 'Failed to add product. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Product - ApexGP</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
</head>
<body class="gradient-bg">
    <nav class="navbar navbar-expand-lg navbar-dark bg-transparent">
        <div class="container">
            <a class="navbar-brand fw-bold" href="../index.php">
                <i class="fas fa-rocket text-warning me-2"></i>ApexGP
            </a>
            <div class="navbar-nav ms-auto">
                <span class="navbar-text me-3">
                    <i class="fas fa-user me-1"></i>Welcome, <?php echo htmlspecialchars($user['first_name']); ?>
                </span>
                <a class="nav-link" href="dashboard.php">
                    <i class="fas fa-home me-1"></i>Dashboard
                </a>
                <a class="nav-link" href="../logout.php">
                    <i class="fas fa-sign-out-alt me-1"></i>Logout
                </a>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-lg-3">
                <div class="sidebar">
                    <h5 class="mb-4">
                        <i class="fas fa-plus text-primary me-2"></i>Sell Product
                    </h5>
                    <ul class="sidebar-nav">
                        <li><a href="dashboard.php">
                            <i class="fas fa-home me-2"></i>Dashboard
                        </a></li>
                        <li><a href="products.php">
                            <i class="fas fa-box me-2"></i>Browse Products
                        </a></li>
                        <li><a href="my_products.php">
                            <i class="fas fa-store me-2"></i>My Products
                        </a></li>
                        <li><a href="add_product.php" class="active">
                            <i class="fas fa-plus me-2"></i>Add Product
                        </a></li>
                        <li><a href="messages.php">
                            <i class="fas fa-envelope me-2"></i>Messages
                        </a></li>
                    </ul>
                </div>
            </div>

            <!-- Main Content -->
            <div class="col-lg-9">
                <div class="dashboard-container fade-in-up">
                    <h1 class="dashboard-header mb-4">
                        <i class="fas fa-plus text-primary me-2"></i>Add New Product
                    </h1>

                    <div class="card card-gradient">
                        <div class="card-header card-header-gradient">
                            <h5 class="mb-0">
                                <i class="fas fa-box me-2"></i>Product Information
                            </h5>
                        </div>
                        <div class="card-body">
                            <?php if ($error): ?>
                                <div class="alert alert-danger" role="alert">
                                    <i class="fas fa-exclamation-triangle me-2"></i><?php echo $error; ?>
                                </div>
                            <?php endif; ?>
                            
                            <?php if ($success): ?>
                                <div class="alert alert-success" role="alert">
                                    <i class="fas fa-check-circle me-2"></i><?php echo $success; ?>
                                </div>
                            <?php endif; ?>

                            <form method="POST" enctype="multipart/form-data">
                                <div class="row">
                                    <div class="col-md-8 mb-3">
                                        <label class="form-label">Product Title *</label>
                                        <input type="text" class="form-control form-control-gradient" name="title" required
                                               value="<?php echo isset($_POST['title']) ? htmlspecialchars($_POST['title']) : ''; ?>">
                                    </div>
                                    <div class="col-md-4 mb-3">
                                        <label class="form-label">Price ($) *</label>
                                        <input type="number" step="0.01" class="form-control form-control-gradient" name="price" required
                                               value="<?php echo isset($_POST['price']) ? htmlspecialchars($_POST['price']) : ''; ?>">
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Category *</label>
                                        <select class="form-control form-control-gradient" name="category_id" required>
                                            <option value="">Select Category</option>
                                            <?php foreach ($categories as $category): ?>
                                                <option value="<?php echo $category['id']; ?>" 
                                                        <?php echo (isset($_POST['category_id']) && $_POST['category_id'] == $category['id']) ? 'selected' : ''; ?>>
                                                    <?php echo htmlspecialchars($category['name']); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Product Type</label>
                                        <select class="form-control form-control-gradient" name="product_type">
                                            <option value="new" <?php echo (isset($_POST['product_type']) && $_POST['product_type'] == 'new') ? 'selected' : ''; ?>>New</option>
                                            <option value="used" <?php echo (isset($_POST['product_type']) && $_POST['product_type'] == 'used') ? 'selected' : ''; ?>>Used</option>
                                        </select>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Product Description *</label>
                                    <textarea class="form-control form-control-gradient" name="description" rows="4" required><?php echo isset($_POST['description']) ? htmlspecialchars($_POST['description']) : ''; ?></textarea>
                                </div>

                                <div class="mb-4">
                                    <label class="form-label">Condition Rating (1-5)</label>
                                    <select class="form-control form-control-gradient" name="condition_rating">
                                        <option value="5" <?php echo (isset($_POST['condition_rating']) && $_POST['condition_rating'] == '5') ? 'selected' : ''; ?>>5 - Excellent</option>
                                        <option value="4" <?php echo (isset($_POST['condition_rating']) && $_POST['condition_rating'] == '4') ? 'selected' : ''; ?>>4 - Very Good</option>
                                        <option value="3" <?php echo (isset($_POST['condition_rating']) && $_POST['condition_rating'] == '3') ? 'selected' : ''; ?>>3 - Good</option>
                                        <option value="2" <?php echo (isset($_POST['condition_rating']) && $_POST['condition_rating'] == '2') ? 'selected' : ''; ?>>2 - Fair</option>
                                        <option value="1" <?php echo (isset($_POST['condition_rating']) && $_POST['condition_rating'] == '1') ? 'selected' : ''; ?>>1 - Poor</option>
                                    </select>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Product Image</label>
                                    <input type="file" name="image" accept="image/*" class="form-control form-control-gradient">
                                    <small class="text-muted">Supported: JPG, PNG, GIF, WEBP</small>
                                </div>

                                <div class="alert alert-info">
                                    <i class="fas fa-info-circle me-2"></i>
                                    <strong>Quality Verification:</strong> Your product will be reviewed by our AI system and human experts to ensure authenticity and quality. This process helps build trust in our marketplace.
                                </div>

                                <div class="d-flex justify-content-between">
                                    <a href="dashboard.php" class="btn btn-secondary">
                                        <i class="fas fa-arrow-left me-2"></i>Cancel
                                    </a>
                                    <button type="submit" class="btn btn-primary-gradient">
                                        <i class="fas fa-plus me-2"></i>Add Product
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
