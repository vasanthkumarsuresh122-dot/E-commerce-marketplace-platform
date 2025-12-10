<?php
session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/functions.php';

if (!isLoggedIn()) {
    redirect('../login.php');
}

$userId = $_SESSION['user_id'];
$productId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($productId <= 0) {
    redirect('my_products.php');
}

// Load product and ensure ownership
$product = getProductById($productId);
if (!$product || (int)$product['seller_id'] !== (int)$userId) {
    redirect('my_products.php');
}

$user = getUserById($userId);
$categories = getCategories();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = sanitize($_POST['title'] ?? '');
    $description = sanitize($_POST['description'] ?? '');
    $price = (float)($_POST['price'] ?? 0);
    $category_id = (int)($_POST['category_id'] ?? 0);
    $product_type = sanitize($_POST['product_type'] ?? 'new');
    $condition_rating = (int)($_POST['condition_rating'] ?? 5);
    $stock_quantity = $_POST['stock_quantity'] === '' ? null : (int)$_POST['stock_quantity'];
    $brand = sanitize($_POST['brand'] ?? '');
    $model = sanitize($_POST['model'] ?? '');
    $sku = sanitize($_POST['sku'] ?? '');
    $tags = sanitize($_POST['tags'] ?? '');
    $shipping_info = sanitize($_POST['shipping_info'] ?? '');
    $return_policy = sanitize($_POST['return_policy'] ?? '');
    $status = sanitize($_POST['status'] ?? $product['status']);

    if ($title === '' || $description === '' || $price <= 0 || $category_id <= 0) {
        $error = 'Please fill all required fields correctly.';
    } else {
        $payload = [
            'title' => $title,
            'description' => $description,
            'price' => $price,
            'category_id' => $category_id,
            'product_type' => in_array($product_type, ['new', 'used'], true) ? $product_type : 'new',
            'condition_rating' => max(1, min(5, $condition_rating)),
            'stock_quantity' => $stock_quantity,
            'brand' => $brand ?: null,
            'model' => $model ?: null,
            'sku' => $sku ?: null,
            'tags' => $tags ?: null,
            'shipping_info' => $shipping_info ?: null,
            'return_policy' => $return_policy ?: null
        ];

        // Handle optional image upload; if provided, replace images with new one
        if (isset($_FILES['image']) && !empty($_FILES['image']['name'])) {
            $uploadDir = __DIR__ . '/../assets/uploads/';
            if (!is_dir($uploadDir)) {
                @mkdir($uploadDir, 0777, true);
            }
            $safeName = time() . '_' . preg_replace('/[^a-zA-Z0-9\.\-_]/', '_', $_FILES['image']['name']);
            $targetPath = $uploadDir . $safeName;
            $allowed = ['image/jpeg','image/png','image/gif','image/webp'];
            $mime = @mime_content_type($_FILES['image']['tmp_name']);
            if ($mime && in_array($mime, $allowed) && move_uploaded_file($_FILES['image']['tmp_name'], $targetPath)) {
                $payload['images'] = json_encode(['assets/uploads/' . $safeName]);
            }
        }

        $ok = updateProduct($productId, $payload);

        // Optional: update status if provided and allowed
        if ($ok && in_array($status, ['active', 'inactive', 'sold', 'pending_verification'], true)) {
            $stmt = $pdo->prepare("UPDATE products SET status = ? WHERE id = ? AND seller_id = ?");
            $ok = $stmt->execute([$status, $productId, $userId]);
        }

        if ($ok) {
            $success = 'Product updated successfully.';
            // Reload product to reflect updates
            $product = getProductById($productId);
        } else {
            $error = 'Failed to update product. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Product - ApexGP</title>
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
                <a class="nav-link" href="my_products.php">
                    <i class="fas fa-store me-1"></i>My Products
                </a>
                <a class="nav-link" href="../logout.php">
                    <i class="fas fa-sign-out-alt me-1"></i>Logout
                </a>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <div class="row">
            <div class="col-lg-8 mx-auto">
                <div class="card card-gradient">
                    <div class="card-header card-header-gradient d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">
                            <i class="fas fa-edit me-2"></i>Edit Product
                        </h5>
                        <a href="my_products.php" class="btn btn-sm btn-outline-light">
                            <i class="fas fa-arrow-left me-1"></i>Back
                        </a>
                    </div>
                    <div class="card-body">
                        <?php if ($error): ?>
                            <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
                        <?php endif; ?>
                        <?php if ($success): ?>
                            <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
                        <?php endif; ?>

                        <form method="POST" enctype="multipart/form-data" class="row g-3">
                            <div class="col-md-12">
                                <label class="form-label">Title *</label>
                                <input type="text" name="title" class="form-control" value="<?php echo htmlspecialchars($product['title']); ?>" required>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label">Price (₹) *</label>
                                <input type="number" step="0.01" name="price" class="form-control" value="<?php echo htmlspecialchars($product['price']); ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Category *</label>
                                <select name="category_id" class="form-select" required>
                                    <option value="">Select category</option>
                                    <?php foreach ($categories as $cat): ?>
                                        <option value="<?php echo $cat['id']; ?>" <?php echo ((int)$product['category_id'] === (int)$cat['id']) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($cat['name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label">Type</label>
                                <select name="product_type" class="form-select">
                                    <option value="new" <?php echo $product['product_type'] === 'new' ? 'selected' : ''; ?>>New</option>
                                    <option value="used" <?php echo $product['product_type'] === 'used' ? 'selected' : ''; ?>>Used</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Condition Rating (1-5)</label>
                                <input type="number" min="1" max="5" name="condition_rating" class="form-control" value="<?php echo (int)$product['condition_rating']; ?>">
                            </div>

                            <div class="col-md-6">
                                <label class="form-label">Stock Quantity</label>
                                <input type="number" min="0" name="stock_quantity" class="form-control" value="<?php echo htmlspecialchars((string)$product['stock_quantity']); ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Status</label>
                                <select name="status" class="form-select">
                                    <?php
                                        $statuses = ['active' => 'Active', 'inactive' => 'Inactive', 'sold' => 'Sold', 'pending_verification' => 'Pending Verification'];
                                    ?>
                                    <?php foreach ($statuses as $key => $label): ?>
                                        <option value="<?php echo $key; ?>" <?php echo $product['status'] === $key ? 'selected' : ''; ?>>
                                            <?php echo $label; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label">Brand</label>
                                <input type="text" name="brand" class="form-control" value="<?php echo htmlspecialchars($product['brand']); ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Model</label>
                                <input type="text" name="model" class="form-control" value="<?php echo htmlspecialchars($product['model']); ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">SKU</label>
                                <input type="text" name="sku" class="form-control" value="<?php echo htmlspecialchars($product['sku']); ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Tags (JSON or comma-separated)</label>
                                <input type="text" name="tags" class="form-control" value="<?php echo htmlspecialchars($product['tags']); ?>">
                            </div>
                            <div class="col-md-12">
                                <label class="form-label">Replace Product Image</label>
                                <input type="file" name="image" accept="image/*" class="form-control">
                                <small class="text-muted">Leave blank to keep existing image</small>
                            </div>

                            <div class="col-md-12">
                                <label class="form-label">Description *</label>
                                <textarea name="description" rows="6" class="form-control" required><?php echo htmlspecialchars($product['description']); ?></textarea>
                            </div>

                            <div class="col-md-12">
                                <label class="form-label">Shipping Info</label>
                                <textarea name="shipping_info" rows="3" class="form-control"><?php echo htmlspecialchars($product['shipping_info']); ?></textarea>
                            </div>
                            <div class="col-md-12">
                                <label class="form-label">Return Policy</label>
                                <textarea name="return_policy" rows="3" class="form-control"><?php echo htmlspecialchars($product['return_policy']); ?></textarea>
                            </div>

                            <div class="col-12">
                                <button type="submit" class="btn btn-primary-gradient">
                                    <i class="fas fa-save me-2"></i>Save Changes
                                </button>
                                <a href="../product_detail.php?id=<?php echo $productId; ?>" class="btn btn-outline-light ms-2">
                                    <i class="fas fa-eye me-2"></i>View Product
                                </a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

