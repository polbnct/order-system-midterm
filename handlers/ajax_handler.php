<?php
require_once '../core/init.php';

header('Content-Type: application/json');

$action = $_POST['action'] ?? '';
$role = $_SESSION['role'] ?? 'guest';

// --- Role-based Authorization ---
if (in_array($action, ['create_admin', 'suspend_admin', 'activate_admin']) && $role !== 'superadmin') {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized action.']);
    exit;
}
if (in_array($action, ['add_product', 'process_order']) && !in_array($role, ['admin', 'superadmin'])) {
    echo json_encode(['status' => 'error', 'message' => 'You must be logged in to perform this action.']);
    exit;
}

switch ($action) {
    case 'login':
        $username = $_POST['username'] ?? '';
        $password = $_POST['password'] ?? '';
        
        $stmt = $conn->prepare("SELECT id, username, role, password, is_suspended FROM users WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();

        if ($user && $password === $user['password']) {
            if ($user['is_suspended']) {
                echo json_encode(['status' => 'error', 'message' => 'Your account has been suspended.']);
            } else {
                // Regenerate session ID on login for security
                session_regenerate_id(true);
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['role'] = $user['role'];
                echo json_encode(['status' => 'success']);
            }
        } else {
            // Generic error message for security
            echo json_encode(['status' => 'error', 'message' => 'Invalid username or password.']);
        }
        break;

    case 'create_admin':
        $username = $_POST['username'];
        $password = $_POST['password']; // The plain text password from the form.

        // **MODIFIED:** Removed hashing. Saving the plain text password directly.
        $stmt = $conn->prepare("INSERT INTO users (username, password, role, date_added) VALUES (?, ?, 'admin', NOW())");
        $stmt->bind_param("ss", $username, $password); // Saving the variable directly.
        if ($stmt->execute()) {
            echo json_encode(['status' => 'success', 'message' => 'Admin account created successfully.']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Username already exists.']);
        }
        break;

    case 'suspend_admin':
    case 'activate_admin':
        $adminId = $_POST['admin_id'];
        $isSuspended = ($action === 'suspend_admin') ? 1 : 0;
        $stmt = $conn->prepare("UPDATE users SET is_suspended = ? WHERE id = ? AND role = 'admin'");
        $stmt->bind_param("ii", $isSuspended, $adminId);
        $stmt->execute();
        echo json_encode(['status' => 'success']);
        break;

    case 'add_product':
        $name = $_POST['name'];
        $price = $_POST['price'];
        $added_by = $_SESSION['user_id'];
        $image_name = 'default.png';

        if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
            $target_dir = "../assets/images/";
            $imageFileType = strtolower(pathinfo($_FILES["image"]["name"], PATHINFO_EXTENSION));
            $new_filename = uniqid('prod_', true) . '.' . $imageFileType;
            if (move_uploaded_file($_FILES["image"]["tmp_name"], $target_dir . $new_filename)) {
                $image_name = $new_filename;
            }
        }
        
        $stmt = $conn->prepare("INSERT INTO products (name, price, image, added_by, date_added) VALUES (?, ?, ?, ?, NOW())");
        $stmt->bind_param("sdsi", $name, $price, $image_name, $added_by);
        if ($stmt->execute()) {
            echo json_encode(['status' => 'success', 'message' => 'Product added successfully.']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Database error.']);
        }
        break;
        
    case 'process_order':
        $conn->begin_transaction();
        try {
            $total = (float)$_POST['total_amount'];
            $payment = (float)$_POST['payment_amount'];
            $change = (float)$_POST['change_amount'];
            $cashier_id = $_SESSION['user_id'];

            $stmt = $conn->prepare("INSERT INTO orders (total_amount, payment_amount, change_amount, cashier_id, date_added) VALUES (?, ?, ?, ?, NOW())");
            $stmt->bind_param("dddi", $total, $payment, $change, $cashier_id);
            $stmt->execute();
            $order_id = $conn->insert_id;

            $order_items = json_decode($_POST['order_data'], true);
            $item_stmt = $conn->prepare("INSERT INTO order_items (order_id, product_id, quantity, price_per_item, date_added) VALUES (?, ?, ?, ?, NOW())");
            
            foreach ($order_items as $item) {
                $item_stmt->bind_param("iiid", $order_id, $item['id'], $item['quantity'], $item['price']);
                $item_stmt->execute();
            }

            $conn->commit();
            echo json_encode(['status' => 'success']);
        } catch (Exception $e) {
            $conn->rollback();
            echo json_encode(['status' => 'error', 'message' => 'Failed to save the order.']);
        }
        break;
}
?>