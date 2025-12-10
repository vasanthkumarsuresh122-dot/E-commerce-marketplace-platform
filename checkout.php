<?php
session_start();
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

$userId = $_SESSION['user_id'];
$user = getUserById($userId);
$cartItems = getCartItems($userId);

if (!$cartItems) {
    $_SESSION['flash_error'] = 'Your cart is empty. Add products before checking out.';
    redirect('cart.php');
}

$cartTotal = getCartTotal($userId);
$addresses = getUserAddresses($userId);
$paymentMethods = getUserPaymentMethods($userId);
$defaultAddress = getDefaultAddress($userId);
$successMessage = '';
$errorMessage = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add_payment_method') {
        $methodType = $_POST['method_type'] ?? '';
        $cardNumber = $_POST['card_number'] ?? '';
        $cardHolder = $_POST['card_holder_name'] ?? '';
        $expiryDate = $_POST['expiry_date'] ?? '';

        if (empty($methodType) || empty($cardNumber) || empty($cardHolder) || empty($expiryDate)) {
            $errorMessage = 'Please fill in all payment method fields.';
        } else {
            $maskedCard = '****' . substr(preg_replace('/\D/', '', $cardNumber), -4);
            $paymentData = [
                'method_type' => $methodType,
                'card_number' => $maskedCard,
                'card_holder_name' => $cardHolder,
                'expiry_date' => $expiryDate,
                'is_default' => empty($paymentMethods)
            ];

            if (addPaymentMethod($userId, $paymentData)) {
                $paymentMethods = getUserPaymentMethods($userId);
                $successMessage = 'Payment method added successfully.';
            } else {
                $errorMessage = 'Failed to add payment method. Please try again.';
            }
        }
    } elseif ($action === 'save_address') {
        $addressData = [
            'type' => $_POST['address_type'] ?? 'home',
            'full_name' => $_POST['full_name'] ?? '',
            'phone' => $_POST['phone'] ?? '',
            'address_line_1' => $_POST['address_line_1'] ?? '',
            'address_line_2' => $_POST['address_line_2'] ?? '',
            'city' => $_POST['city'] ?? '',
            'state' => $_POST['state'] ?? '',
            'postal_code' => $_POST['postal_code'] ?? '',
            'country' => $_POST['country'] ?? 'India',
            'is_default' => isset($_POST['is_default'])
        ];

        if (empty($addressData['full_name']) || empty($addressData['address_line_1']) || empty($addressData['city']) || empty($addressData['state']) || empty($addressData['postal_code'])) {
            $errorMessage = 'Please fill in all required address fields.';
        } else {
            if (addUserAddress($userId, $addressData)) {
                $addresses = getUserAddresses($userId);
                $defaultAddress = getDefaultAddress($userId);
                $successMessage = 'Address saved successfully.';
            } else {
                $errorMessage = 'Failed to save address. Please try again.';
            }
        }
    } elseif ($action === 'place_order') {
        $selectedAddressId = (int)($_POST['address_id'] ?? 0);
        $selectedPaymentMethodId = (int)($_POST['payment_method_id'] ?? 0);
        $couponCode = trim($_POST['coupon_code'] ?? '');

        if ($selectedAddressId === 0) {
            $errorMessage = 'Please select a shipping address.';
        } elseif ($selectedPaymentMethodId === 0) {
            $errorMessage = 'Please select a payment method.';
        } else {
            $pdo->beginTransaction();

            try {
                $addressStmt = $pdo->prepare('SELECT * FROM user_addresses WHERE id = ? AND user_id = ?');
                $addressStmt->execute([$selectedAddressId, $userId]);
                $address = $addressStmt->fetch();

                if (!$address) {
                    throw new Exception('Invalid address selected.');
                }

                $paymentStmt = $pdo->prepare('SELECT * FROM payment_methods WHERE id = ? AND user_id = ? AND is_active = TRUE');
                $paymentStmt->execute([$selectedPaymentMethodId, $userId]);
                $paymentMethod = $paymentStmt->fetch();

                if (!$paymentMethod) {
                    throw new Exception('Invalid payment method selected.');
                }

                $shippingAddress = json_encode($address);
                $billingAddress = json_encode($address);

                $ordersCreated = [];
                $grossTotal = 0;
                $processedItems = [];
                $removedProducts = [];
                $adjustedProducts = [];

                foreach ($cartItems as $item) {
                    $availableStock = $item['stock_quantity'];
                    $requestedQty = (int)$item['quantity'];
                    $finalQty = $requestedQty;

                    if ($availableStock !== null) {
                        if ($availableStock <= 0) {
                            removeFromCart($userId, $item['product_id']);
                            $removedProducts[] = $item['title'];
                            continue;
                        }

                        if ($requestedQty > $availableStock) {
                            $finalQty = (int)$availableStock;
                            updateCartQuantity($userId, $item['product_id'], $finalQty);
                            $adjustedProducts[] = $item['title'];
                        }
                    }

                    if ($finalQty <= 0) {
                        removeFromCart($userId, $item['product_id']);
                        $removedProducts[] = $item['title'];
                        continue;
                    }

                    $processedItems[] = [
                        'product_id' => $item['product_id'],
                        'seller_id' => $item['seller_id'],
                        'title' => $item['title'],
                        'price' => $item['price'],
                        'quantity' => $finalQty,
                        'stock_quantity' => $availableStock
                    ];
                }

                if (empty($processedItems)) {
                    throw new Exception('No products are available in the required quantity. Please review your cart.');
                }

                foreach ($processedItems as $item) {
                    $orderAmount = $item['price'] * $item['quantity'];

                    $orderData = [
                        'buyer_id' => $userId,
                        'seller_id' => $item['seller_id'],
                        'product_id' => $item['product_id'],
                        'quantity' => $item['quantity'],
                        'total_amount' => $orderAmount,
                        'shipping_address' => $shippingAddress,
                        'billing_address' => $billingAddress,
                        'payment_status' => 'paid',
                        'notes' => ''
                    ];

                    if (!createOrder($orderData)) {
                        throw new Exception('Failed to create order.');
                    }

                    $orderId = (int)$pdo->lastInsertId();
                    $ordersCreated[] = [
                        'order_id' => $orderId,
                        'amount' => $orderAmount
                    ];
                    $grossTotal += $orderAmount;

                    if ($item['stock_quantity'] !== null) {
                        $updateProductStmt = $pdo->prepare('
                            UPDATE products 
                            SET stock_quantity = stock_quantity - ?, 
                                status = CASE WHEN stock_quantity - ? <= 0 THEN "sold" ELSE status END 
                            WHERE id = ?
                        ');
                        $updateProductStmt->execute([$item['quantity'], $item['quantity'], $item['product_id']]);
                    }
                }

                $discountAmount = 0;
                $appliedCouponId = null;
                $netTotal = $grossTotal;

                if ($couponCode !== '') {
                    $coupon = validateCoupon($couponCode, $userId, $grossTotal);
                    if ($coupon) {
                        $discountAmount = applyCoupon($coupon['id'], $grossTotal);
                        if ($discountAmount > 0) {
                            $appliedCouponId = $coupon['id'];
                        }
                    }
                }

                if ($appliedCouponId && $discountAmount > 0 && !empty($ordersCreated)) {
                    $ordersCreated[0]['amount'] = max(0, $ordersCreated[0]['amount'] - $discountAmount);
                    $netTotal = max(0, $grossTotal - $discountAmount);
                }

                foreach ($ordersCreated as $orderInfo) {
                    $transactionData = [
                        'order_id' => $orderInfo['order_id'],
                        'payment_method_id' => $selectedPaymentMethodId,
                        'transaction_id' => 'TXN-' . strtoupper(bin2hex(random_bytes(6))),
                        'amount' => $orderInfo['amount'],
                        'currency' => 'INR',
                        'status' => 'completed',
                        'payment_gateway' => 'manual',
                        'gateway_response' => json_encode([
                            'method' => $paymentMethod['method_type'],
                            'card' => $paymentMethod['card_number']
                        ])
                    ];

                    if (!createTransaction($transactionData)) {
                        throw new Exception('Failed to create transaction.');
                    }

                    createNotification(
                        $userId,
                        'order_update',
                        'Order Placed Successfully',
                            'Your order #' . $orderInfo['order_id'] . ' has been placed successfully.',
                            $orderInfo['order_id'],
                        'order'
                    );
                }

                clearCart($userId);

                if ($appliedCouponId) {
                    $firstOrder = reset($ordersCreated);
                    useCoupon($appliedCouponId, $userId, $firstOrder['order_id'], $discountAmount);
                }

                $pdo->commit();

                $_SESSION['checkout_success'] = [
                    'order_ids' => array_column($ordersCreated, 'order_id'),
                    'gross_total' => $grossTotal,
                    'net_total' => $netTotal,
                    'discount_amount' => $discountAmount,
                    'removed_products' => $removedProducts,
                    'adjusted_products' => $adjustedProducts
                ];

                redirect('checkout_success.php');
            } catch (Exception $e) {
                $pdo->rollBack();
                $errorMessage = $e->getMessage();
            }
        }
    }
}

$cartItems = getCartItems($userId);
$cartTotal = getCartTotal($userId);
$addresses = getUserAddresses($userId);
$paymentMethods = getUserPaymentMethods($userId);
$defaultAddress = getDefaultAddress($userId);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout - ApexGP</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body class="gradient-bg">
    <nav class="navbar navbar-expand-lg navbar-dark bg-transparent sticky-top">
        <div class="container">
            <a class="navbar-brand fw-bold" href="index.php">
                <i class="fas fa-rocket text-warning me-2"></i>ApexGP
            </a>
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="index.php">Home</a>
                <a class="nav-link" href="products.php">Products</a>
                <a class="nav-link" href="cart.php">Cart</a>
                <a class="nav-link active" href="checkout.php">Checkout</a>
                <a class="nav-link" href="user/dashboard.php">Dashboard</a>
                <a class="nav-link" href="logout.php">Logout</a>
            </div>
        </div>
    </nav>

    <div class="container py-5">
        <div class="row">
            <div class="col-12">
                <h2 class="text-white mb-4">
                    <i class="fas fa-credit-card text-warning me-2"></i>Checkout
                </h2>

                <?php if (!empty($errorMessage)): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <?= htmlspecialchars($errorMessage) ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <?php if (!empty($successMessage)): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <?= htmlspecialchars($successMessage) ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="row">
            <div class="col-lg-7">
                <div class="card mb-4">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">Shipping Address</h5>
                        <button class="btn btn-sm btn-outline-primary" data-bs-toggle="collapse" data-bs-target="#newAddressForm">
                            <i class="fas fa-plus me-1"></i>Add New Address
                        </button>
                    </div>
                    <div class="card-body">
                        <?php if (empty($addresses)): ?>
                            <p class="text-muted mb-0">No addresses found. Please add one below.</p>
                        <?php else: ?>
                            <div class="list-group mb-3">
                                <?php foreach ($addresses as $address): ?>
                                    <label class="list-group-item list-group-item-action d-flex justify-content-between align-items-start">
                                        <div class="ms-2 me-auto">
                                            <div class="fw-bold"><?= htmlspecialchars($address['full_name']) ?> (<?= ucfirst($address['type']) ?>)</div>
                                            <div><?= htmlspecialchars($address['address_line_1']) ?></div>
                                            <?php if (!empty($address['address_line_2'])): ?>
                                                <div><?= htmlspecialchars($address['address_line_2']) ?></div>
                                            <?php endif; ?>
                                            <div><?= htmlspecialchars($address['city']) ?>, <?= htmlspecialchars($address['state']) ?> - <?= htmlspecialchars($address['postal_code']) ?></div>
                                            <div><?= htmlspecialchars($address['country']) ?></div>
                                            <?php if (!empty($address['phone'])): ?>
                                                <div class="text-muted"><i class="fas fa-phone me-1"></i><?= htmlspecialchars($address['phone']) ?></div>
                                            <?php endif; ?>
                                        </div>
                                        <input type="radio" class="form-check-input mt-3" name="address_id" form="placeOrderForm" value="<?= $address['id'] ?>" <?= $defaultAddress && $defaultAddress['id'] === $address['id'] ? 'checked' : '' ?>>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>

                        <div class="collapse <?= empty($addresses) ? 'show' : '' ?>" id="newAddressForm">
                            <form method="POST" class="row g-3 mt-3">
                                <input type="hidden" name="action" value="save_address">
                                <div class="col-md-6">
                                    <label class="form-label">Full Name *</label>
                                    <input type="text" name="full_name" class="form-control" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Phone</label>
                                    <input type="text" name="phone" class="form-control">
                                </div>
                                <div class="col-md-12">
                                    <label class="form-label">Address Line 1 *</label>
                                    <input type="text" name="address_line_1" class="form-control" required>
                                </div>
                                <div class="col-md-12">
                                    <label class="form-label">Address Line 2</label>
                                    <input type="text" name="address_line_2" class="form-control">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">City *</label>
                                    <input type="text" name="city" class="form-control" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">State *</label>
                                    <input type="text" name="state" class="form-control" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Postal Code *</label>
                                    <input type="text" name="postal_code" class="form-control" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Country</label>
                                    <input type="text" name="country" class="form-control" value="India">
                                </div>
                                <div class="col-12">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="is_default" id="setDefaultAddress">
                                        <label class="form-check-label" for="setDefaultAddress">
                                            Set as default address
                                        </label>
                                    </div>
                                </div>
                                <div class="col-12">
                                    <button type="submit" class="btn btn-primary w-100">Save Address</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <div class="card mb-4">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">Payment Method</h5>
                        <button class="btn btn-sm btn-outline-primary" data-bs-toggle="collapse" data-bs-target="#newPaymentMethod">
                            <i class="fas fa-plus me-1"></i>Add Payment Method
                        </button>
                    </div>
                    <div class="card-body">
                        <?php if (empty($paymentMethods)): ?>
                            <p class="text-muted mb-0">No payment methods found. Please add one below.</p>
                        <?php else: ?>
                            <div class="list-group mb-3">
                                <?php foreach ($paymentMethods as $method): ?>
                                    <label class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
                                        <div>
                                            <div class="fw-bold text-capitalize"><?= str_replace('_', ' ', $method['method_type']) ?></div>
                                            <?php if (!empty($method['card_number'])): ?>
                                                <div class="text-muted"><?= htmlspecialchars($method['card_number']) ?></div>
                                            <?php endif; ?>
                                            <?php if (!empty($method['expiry_date'])): ?>
                                                <small class="text-muted">Expires: <?= htmlspecialchars($method['expiry_date']) ?></small>
                                            <?php endif; ?>
                                        </div>
                                        <input type="radio" class="form-check-input" name="payment_method_id" form="placeOrderForm" value="<?= $method['id'] ?>" <?= $method['is_default'] ? 'checked' : '' ?>>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>

                        <div class="collapse <?= empty($paymentMethods) ? 'show' : '' ?>" id="newPaymentMethod">
                            <form method="POST" class="row g-3 mt-3">
                                <input type="hidden" name="action" value="add_payment_method">
                                <div class="col-md-6">
                                    <label class="form-label">Method Type *</label>
                                    <select name="method_type" class="form-select" required>
                                        <option value="">Select method</option>
                                        <option value="credit_card">Credit Card</option>
                                        <option value="debit_card">Debit Card</option>
                                        <option value="paypal">PayPal</option>
                                        <option value="bank_transfer">Bank Transfer</option>
                                        <option value="cash_on_delivery">Cash on Delivery</option>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Card Holder Name *</label>
                                    <input type="text" name="card_holder_name" class="form-control" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Card Number *</label>
                                    <input type="text" name="card_number" class="form-control" required>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Expiry Date *</label>
                                    <input type="text" name="expiry_date" class="form-control" placeholder="MM/YYYY" required>
                                </div>
                                <div class="col-12">
                                    <button type="submit" class="btn btn-primary w-100">Save Payment Method</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-5">
                <div class="card mb-4">
                    <div class="card-header">
                        <h5 class="mb-0">Order Summary</h5>
                    </div>
                    <div class="card-body">
                        <?php foreach ($cartItems as $item): ?>
                            <div class="d-flex justify-content-between align-items-start mb-3">
                                <div>
                                    <div class="fw-bold"><?= htmlspecialchars($item['title']) ?></div>
                                    <small class="text-muted">Qty: <?= $item['quantity'] ?> × ₹<?= number_format($item['price'], 2) ?></small>
                                </div>
                                <div class="text-end fw-semibold text-warning">
                                    ₹<?= number_format($item['price'] * $item['quantity'], 2) ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                        <hr>
                        <form id="placeOrderForm" method="POST">
                            <input type="hidden" name="action" value="place_order">
                            <div class="mb-3">
                                <label class="form-label">Coupon Code</label>
                                <input type="text" name="coupon_code" class="form-control" placeholder="Enter coupon code">
                            </div>
                            <div class="d-flex justify-content-between mb-2">
                                <span>Subtotal:</span>
                                <span>₹<?= number_format($cartTotal, 2) ?></span>
                            </div>
                            <div class="d-flex justify-content-between mb-2">
                                <span>Shipping:</span>
                                <span>₹0.00</span>
                            </div>
                            <hr>
                            <div class="d-flex justify-content-between mb-3">
                                <strong>Total:</strong>
                                <strong class="text-warning">₹<?= number_format($cartTotal, 2) ?></strong>
                            </div>
                            <button type="submit" class="btn btn-warning w-100 btn-lg">
                                <i class="fas fa-lock me-2"></i>Pay ₹<?= number_format($cartTotal, 2) ?>
                            </button>
                        </form>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0">Secure Payment</h5>
                    </div>
                    <div class="card-body">
                        <ul class="list-unstyled mb-0">
                            <li class="mb-2">
                                <i class="fas fa-shield-alt text-success me-2"></i>
                                100% secure payment
                            </li>
                            <li class="mb-2">
                                <i class="fas fa-undo text-info me-2"></i>
                                7-day easy returns
                            </li>
                            <li>
                                <i class="fas fa-headset text-primary me-2"></i>
                                24/7 customer support
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

