<?php
require_once '../core/init.php';

if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['admin', 'superadmin'])) {
    header('Location: ../index.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Products</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/sweetalert/dist/sweetalert.min.js"></script>
</head>
<body class="bg-gray-100">


    <div class="bg-black text-white p-4 text-xl font-bold">
        <a href="../index.php">Brew and Bloom</a> - Product Management
    </div>

    <div class="container mx-auto p-8">
        <div class="bg-white p-6 rounded-lg shadow-lg max-w-lg mx-auto">
            <h2 class="text-2xl font-bold mb-4">Add a New Product</h2>
            <form id="add-product-form" enctype="multipart/form-data" class="space-y-4">
                <input type="hidden" name="action" value="add_product">
                <div>
                    <label for="product-name" class="block mb-1">Product Name</label>
                    <input type="text" id="product-name" name="name" class="w-full px-3 py-2 border rounded-lg focus:border-pink-500 focus:ring-pink-500" required>
                </div>
                <div>
                    <label for="product-price" class="block mb-1">Price (PHP)</label>
                    <input type="number" id="product-price" name="price" step="0.01" min="0" class="w-full px-3 py-2 border rounded-lg focus:border-pink-500 focus:ring-pink-500" required>
                </div>
                <div>
                    <label for="product-image" class="block mb-1">Product Image</label>
                    <input type="file" id="product-image" name="image" class="w-full file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-pink-50 file:text-pink-700 hover:file:bg-pink-100" required>
                </div>
                <button type="submit" class="w-full bg-black text-white py-2 rounded-lg hover:bg-pink-700 transition-colors">Add Product</button>
            </form>
        </div>

    </div>

<script>
document.getElementById('add-product-form').addEventListener('submit', async function(e) {
    e.preventDefault();
    const formData = new FormData(this);
    

    const fileInput = document.getElementById('product-image');
    const filePath = fileInput.value;
    const allowedExtensions = /(\.jpg|\.jpeg|\.png|\.gif)$/i;
    if (!allowedExtensions.exec(filePath)) {
        swal("Invalid File", "Please upload a valid image file (jpg, jpeg, png, gif).", "error");
        return;
    }

    try {
        const response = await fetch('../handlers/ajax_handler.php', { method: 'POST', body: formData });
        const result = await response.json();

        if (result.status === 'success') {
            swal("Success", result.message, "success");
            this.reset(); 
        } else {
            swal("Error", result.message, "error");
        }
    } catch (error) {
        swal("Error", "An unexpected error occurred. Check the console for details.", "error");
    }
});
</script>
</body>
</html>