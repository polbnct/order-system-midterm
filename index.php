<?php
require_once 'core/init.php';

$isLoggedIn = isset($_SESSION['user_id']);
$userRole = $_SESSION['role'] ?? 'guest';

$products_result = $conn->query("SELECT id, name, price, image, date_added FROM products ORDER BY date_added DESC");
$products_for_js = [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Brew Order System</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://unpkg.com/sweetalert/dist/sweetalert.min.js"></script>
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        #login-overlay {
            position: fixed; top: 0; left: 0; width: 100%; height: 100%;
            background-color: rgba(0, 0, 0, 0.75); z-index: 999;
            display: flex; align-items: center; justify-content: center;
        }
        #main-content.blurred {
            filter: blur(5px);
            pointer-events: none; 
        }
    </style>
</head>
<body class="bg-gray">


    <div id="login-overlay" style="display: none;">
        <div class="bg-white p-8 rounded-lg shadow-lg w-full max-w-sm">
            <h2 class="text-2xl font-bold mb-6 text-center">Brew and Bloom Login</h2>
            <form id="login-form">
                <input type="hidden" name="action" value="login">
                <div class="mb-4">
                    <label for="username" class="block text-gray-700">Username</label>
                    <input type="text" id="username" name="username" class="w-full px-3 py-2 border rounded-lg focus:border-pink-500 focus:ring-pink-500" required>
                </div>
                <div class="mb-6">
                    <label for="password" class="block text-gray-700">Password</label>
                    <input type="password" id="password" name="password" class="w-full px-3 py-2 border rounded-lg focus:border-pink-500 focus:ring-pink-500" required>
                </div>
                <button type="submit" class="w-full bg-black text-white py-2 rounded-lg hover:bg-pink-700">Login</button>
            </form>
        </div>
    </div>

    <div id="main-content">
        <div class="bg-black">
            <div class="container mx-auto px-4">
                <nav class="flex items-center justify-between py-4 relative">
                    <h1 class="text-white font-bold text-2xl">Brew and Bloom</h1>
                    <div class="hidden lg:flex items-center space-x-2">
                        <?php if ($isLoggedIn): ?>
                            <a href="pages/manage-products.php" class="text-white px-3 py-2 rounded-md hover:bg-pink-700">Manage Products</a>
                            <a href="pages/transaction-history.php" class="text-white px-3 py-2 rounded-md hover:bg-pink-700">Transaction History</a>
                            <?php if ($userRole === 'superadmin'): ?>
                                <a href="pages/manage-admins.php" class="text-white px-3 py-2 rounded-md hover:bg-pink-700 font-bold">Manage Admins</a>
                            <?php endif; ?>
                            <a href="logout.php" class="text-white bg-pink-600 px-3 py-2 rounded-md">Logout (<?php echo htmlspecialchars($_SESSION['username']); ?>)</a>
                        <?php else: ?>
                            <span class="text-gray-400">Please log in to start an order.</span>
                        <?php endif; ?>
                    </div>
                     <button class="lg:hidden text-white" id="navbar-toggle">
                        <svg class="w-6 h-6 fill-current" viewBox="0 0 24 24"><path d="M4 5h16M4 12h16M4 19h16" /></svg>
                    </button>
                </nav>
            </div>
        </div>

        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
            <div class="grid grid-cols-1 lg:grid-cols-4 gap-8">
                <div class="lg:col-span-3">
                    <h2 class="text-3xl font-bold text-black mb-6 text-center">Ready to Order our Coffee?</h2>
                    
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                        <?php 
                        if ($products_result && $products_result->num_rows > 0) {
                            while($product = $products_result->fetch_assoc()): 
                                $products_for_js[] = $product;
                        ?>
                            <div class="bg-white p-6 rounded-lg shadow-lg product-card flex flex-col">
                                <img src="assets/images/<?php echo htmlspecialchars($product['image']); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>" class="w-full h-48 object-cover rounded-lg mb-4">
                                <div class="flex-grow">
                                    <h3 class="text-xl font-semibold text-black mb-2"><?php echo htmlspecialchars($product['name']); ?></h3>
                                    
                                    <p class="text-xs text-gray-400 mb-2">
                                        Added: <?php echo date('F j, Y', strtotime($product['date_added'])); ?>
                                    </p>
                                    
                                </div>
                                <span class="text-2xl font-bold text-black block mb-4">₱<?php echo number_format($product['price'], 2); ?></span>
                                <div class="flex items-center space-x-2">
                                    <input type="number" id="quantity-<?php echo $product['id']; ?>" value="1" min="1" class="w-16 px-2 py-1 border rounded-lg focus:border-pink-500 focus:ring-pink-500">
                                    <button onclick="addToOrder(<?php echo $product['id']; ?>)" class="bg-black text-white px-4 py-2 rounded-lg hover:bg-pink-700 transition duration-300">Add to Order</button>
                                </div>
                            </div>
                        <?php 
                            endwhile; 
                        } else {
                            echo '<p class="text-center text-gray-500 md:col-span-3">No products have been added yet. Please go to "Manage Products" to add some.</p>';
                        }
                        ?>
                    </div>
                </div>

                <!-- order summary when the user orders-->
                <div class="bg-white p-4 rounded-lg shadow-lg sticky top-24 h-fit">
                    <h2 class="text-xl font-bold text-black mb-4">Your Order</h2>
                    <div id="order-items" class="space-y-2 mb-4 max-h-96 overflow-y-auto"></div>
                    <div class="border-t pt-4">
                        <div class="flex justify-between items-center mb-3">
                            <span class="text-base font-semibold">Total:</span>
                            <span id="order-total" class="text-lg font-bold text-black">₱0.00</span>
                        </div>
                        <div class="mb-3">
                            <label for="payment" class="block text-sm text-gray-700 mb-1">Payment Amount:</label>
                            <input type="number" id="payment" class="w-full px-3 py-1.5 border rounded-lg focus:border-pink-500 focus:ring-pink-500" placeholder="₱0.00">
                        </div>
                        <button onclick="processPayment()" class="w-full bg-black text-white py-2 px-4 rounded-lg hover:bg-pink-700 transition duration-300 text-sm">Process Payment</button>
                        <div id="receipt" class="mt-4"></div>
                    </div>
                </div>
            </div>
        </div>
    </div> 

    <script src="assets/js/main.js"></script>
    <script>
        const products = <?php echo json_encode($products_for_js, JSON_NUMERIC_CHECK); ?>;
        
        const isLoggedIn = <?php echo json_encode($isLoggedIn); ?>;
        document.addEventListener('DOMContentLoaded', function() {
            const loginOverlay = document.getElementById('login-overlay');
            const mainContent = document.getElementById('main-content');

            if (!isLoggedIn) {
                loginOverlay.style.display = 'flex';
                mainContent.classList.add('blurred');
            }

            $('#login-form').on('submit', async function(e) {
                e.preventDefault();
                const formData = new FormData(this);
                try {
                    const response = await fetch('handlers/ajax_handler.php', { method: 'POST', body: formData });
                    const result = await response.json();
                    if (result.status === 'success') {
                        await swal({
                            title: "Success!", text: "Logged in successfully!", icon: "success",
                            timer: 1500, buttons: false,
                        });
                        location.reload();
                    } else {
                        swal("Login Failed", result.message, "error");
                    }
                } catch (error) {
                    swal("Error", "An unexpected error occurred.", "error");
                }
            });

            $('#navbar-toggle').on('click', function() {
                $('#mobile-menu').toggleClass('hidden');
            });
        });
    </script>
</body>
</html>