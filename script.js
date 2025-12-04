function incrementQty(max) {
    const qtyInput = document.getElementById('quantity');
    let currentValue = parseInt(qtyInput.value);
    if (currentValue < max) {
        qtyInput.value = currentValue + 1;
    }
}

function decrementQty() {
    const qtyInput = document.getElementById('quantity');
    let currentValue = parseInt(qtyInput.value);
    if (currentValue > 1) {
        qtyInput.value = currentValue - 1;
    }
}

function addToCart(productId) {
    const quantity = document.getElementById('quantity').value;
    const messageDiv = document.getElementById('cart-message');
    
    fetch('add_to_cart.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `product_id=${productId}&quantity=${quantity}`
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            messageDiv.className = 'cart-message success';
            messageDiv.textContent = data.message;
            
            const cartBadge = document.querySelector('.cart-badge');
            if (cartBadge) {
                cartBadge.textContent = data.cart_count;
            }
            
            setTimeout(() => {
                messageDiv.style.display = 'none';
            }, 3000);
        } else {
            messageDiv.className = 'cart-message error';
            messageDiv.textContent = data.message;
        }
    })
    .catch(error => {
        messageDiv.className = 'cart-message error';
        messageDiv.textContent = 'Error adding to cart';
    });
}

function updateCartQuantity(cartId, newQuantity, maxStock) {
    if (newQuantity < 0 || newQuantity > maxStock) {
        return;
    }
    
    fetch('update_cart.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `cart_id=${cartId}&quantity=${newQuantity}`
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            if (newQuantity === 0) {
                document.getElementById('cart-item-' + cartId).remove();
                
                const cartItems = document.querySelectorAll('.cart-item');
                if (cartItems.length === 0) {
                    location.reload();
                }
            }
            
            document.getElementById('cart-subtotal').textContent = '$' + data.subtotal;
            document.getElementById('cart-total').textContent = '$' + data.total;
            
            const cartBadge = document.querySelector('.cart-badge');
            if (cartBadge) {
                cartBadge.textContent = data.count;
            }
        } else {
            alert(data.message);
        }
    })
    .catch(error => {
        alert('Error updating cart');
    });
}

function removeFromCart(cartId) {
    if (!confirm('Are you sure you want to remove this item?')) {
        return;
    }
    
    fetch('remove_cart.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `cart_id=${cartId}`
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            document.getElementById('cart-item-' + cartId).remove();
            
            const cartItems = document.querySelectorAll('.cart-item');
            if (cartItems.length === 0) {
                location.reload();
            } else {
                document.getElementById('cart-subtotal').textContent = '$' + data.subtotal;
                document.getElementById('cart-total').textContent = '$' + data.total;
                
                const cartBadge = document.querySelector('.cart-badge');
                if (cartBadge) {
                    cartBadge.textContent = data.count;
                }
            }
        } else {
            alert(data.message);
        }
    })
    .catch(error => {
        alert('Error removing item');
    });
}

document.addEventListener('DOMContentLoaded', function() {
    const messageDiv = document.getElementById('cart-message');
    if (messageDiv && messageDiv.classList.contains('success')) {
        setTimeout(() => {
            messageDiv.style.display = 'none';
        }, 3000);
    }
});