let order = [];

function addToOrder(productId) {
    // find product
    const product = products.find(p => p.id === productId);
    if (!product) {
        console.error("Product not found:", productId);
        return;
    }

    const quantityInput = $(`#quantity-${productId}`);
    const quantity = parseInt(quantityInput.val());
    if (isNaN(quantity) || quantity < 1) {
        swal("Invalid Quantity", "Please enter a valid number.", "warning");
        return;
    }

    const existingItem = order.find(item => item.id === productId);
    if (existingItem) {
        existingItem.quantity += quantity;
    } else {

        order.push({ 
            id: product.id, 
            name: product.name, 
            price: parseFloat(product.price), 
            quantity: quantity 
        });
    }

    quantityInput.val(1); // reset
    updateOrderDisplay();
}

function updateOrderDisplay() {
    const orderItemsContainer = $('#order-items');
    const orderTotalElement = $('#order-total');
    orderItemsContainer.empty();
    let total = 0;

    $.each(order, function(_, item) {
        const itemTotal = item.price * item.quantity;
        total += itemTotal;
        const itemElement = $(`
            <div class="flex justify-between items-center text-sm">
                <div>
                    <span class="font-semibold">${item.name}</span>
                    <div class="text-gray-600">₱${item.price.toFixed(2)} × ${item.quantity}</div>
                </div>
                <div class="flex items-center">
                    <button onclick="updateOrderQuantity(${item.id}, ${item.quantity - 1})" class="text-black hover:text-pink-700 p-1 font-bold">-</button>
                    <span class="px-2">${item.quantity}</span>
                    <button onclick="updateOrderQuantity(${item.id}, ${item.quantity + 1})" class="text-black hover:text-pink-700 p-1 font-bold">+</button>
                    <button onclick="removeFromOrder(${item.id})" class="text-red-600 hover:text-red-700 p-1 ml-2">Remove</button>
                </div>
            </div>
        `);
        orderItemsContainer.append(itemElement);
    });
    orderTotalElement.text(`₱${total.toFixed(2)}`);
}

function updateOrderQuantity(productId, newQuantity) {
    if (newQuantity < 1) {
        removeFromOrder(productId);
        return;
    }
    const item = order.find(item => item.id === productId);
    if (item) {
        item.quantity = newQuantity;
        updateOrderDisplay();
    }
}

function removeFromOrder(productId) {
    order = order.filter(item => item.id !== productId);
    updateOrderDisplay();
}

async function processPayment() {
    const paymentInput = $('#payment');
    const paymentAmount = parseFloat(paymentInput.val());
    const total = order.reduce((sum, item) => sum + (item.price * item.quantity), 0);

    if (order.length === 0) {
        swal('Empty Order', 'Please add items to your order first.', 'warning');
        return;
    }
    if (isNaN(paymentAmount) || paymentAmount < total) {
        const remaining = total - (isNaN(paymentAmount) ? 0 : paymentAmount);
        swal('Insufficient Payment', `The payment is short by ₱${remaining.toFixed(2)}`, 'error');
        return;
    }

    const change = paymentAmount - total;
    
    const formData = new FormData();
    formData.append('action', 'process_order');
    formData.append('order_data', JSON.stringify(order));
    formData.append('total_amount', total);
    formData.append('payment_amount', paymentAmount);
    formData.append('change_amount', change);

    try {
        const response = await fetch('handlers/ajax_handler.php', {
            method: 'POST',
            body: formData
        });
        const result = await response.json();

        if (result.status === 'success') {
            // receipt
            let receiptHtml = `<div class="p-4 bg-gray-100 rounded-lg shadow-inner"><h3 class="text-lg font-bold mb-2">Receipt</h3><ul class="mb-2">`;
            $.each(order, (i, item) => {
                receiptHtml += `<li class="flex justify-between"><span>${item.name} × ${item.quantity}</span><span>₱${(item.price * item.quantity).toFixed(2)}</span></li>`;
            });
            receiptHtml += `</ul>
                <div class="border-t pt-2 mt-2">
                <div class="flex justify-between font-semibold"><span>Total Paid:</span><span>₱${paymentAmount.toFixed(2)}</span></div>
                <div class="flex justify-between font-semibold"><span>Change:</span><span>₱${change.toFixed(2)}</span></div>
                </div><div class="mt-2 text-center text-green-700 font-bold">Thank you for your order!</div></div>`;
            $('#receipt').html(receiptHtml);

            // sweet
            await swal("Payment Successful!", `Your change is ₱${change.toFixed(2)}`, "success");

            // reset
            order = [];
            updateOrderDisplay();
            paymentInput.val('');
        } else {
            swal("Order Failed", result.message, "error");
        }
    } catch (error) {
        swal("Error", "An unexpected error occurred while processing the payment.", "error");
    }
}