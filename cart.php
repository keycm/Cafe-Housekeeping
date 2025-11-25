<?php 
session_start();

// Prevent browser caching
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");
header("Expires: 0");

// Check login
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php?action=login");
    exit();
}

// We get the user's fullname from the session to pre-fill the form
$fullname = isset($_SESSION['fullname']) ? htmlspecialchars($_SESSION['fullname']) : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Your Cart - Cafe Emmanuel</title>
    
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Akaya+Telivigala&family=Archivo+Black&family=Archivo+Narrow:wght@400;700&family=Birthstone+Bounce:wght@500&family=Inknut+Antiqua:wght@600&family=Playfair+Display:wght@700&family=Lato:wght@400;700&display=swap" rel="stylesheet">

    <style>
        :root {
            --primary-color: #B95A4B;
            --primary-dark: #9C4538;
            --secondary-color: #3C2A21;
            --text-color: #333;
            --heading-color: #1F1F1F;
            --white: #FFFFFF;
            --bg-light: #fcfbf8;
            --border-color: #EAEAEA;
            --footer-bg-color: #1a120b;
            --footer-text-color: #ccc;
            --footer-link-hover: #FFC94A;
            
            /* Fonts */
            --font-logo-cafe: 'Archivo Black', sans-serif;
            --font-logo-emmanuel: 'Birthstone Bounce', cursive;
            --font-nav: 'Inknut Antiqua', serif;
            --font-section-heading: 'Playfair Display', serif;
            --font-body-default: 'Lato', sans-serif;
            
            --nav-height: 90px;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: var(--font-body-default); color: var(--text-color); background-color: var(--bg-light); line-height: 1.7; display: flex; flex-direction: column; min-height: 100vh; padding-top: var(--nav-height); }
        .container { max-width: 1200px; margin: 0 auto; padding: 0 20px; }
        a { text-decoration: none; transition: 0.3s; color: inherit; }
        
        /* --- Header & Navigation --- */
        .header { position: fixed; width: 100%; top: 0; z-index: 1000; height: var(--nav-height); background: rgba(26, 18, 11, 0.95); backdrop-filter: blur(10px); border-bottom: 1px solid rgba(255, 255, 255, 0.1); }
        .navbar { display: flex; justify-content: space-between; align-items: center; height: 100%; }
        .nav-logo { text-decoration: none; color: var(--white); display: flex; align-items: center; }
        .logo-cafe { font-family: var(--font-logo-cafe); font-size: 32px; letter-spacing: -1px; }
        .logo-emmanuel { font-family: var(--font-logo-emmanuel); font-size: 38px; margin-left: 8px; color: var(--primary-color); font-weight: 500; }
        
        .nav-menu { display: flex; list-style: none; gap: 3rem; }
        .nav-link { font-family: var(--font-nav); font-size: 16px; font-weight: 600; color: #E0E0E0; text-decoration: none; transition: color 0.3s ease; }
        .nav-link:hover, .nav-link.active { color: var(--footer-link-hover); }
        
        .nav-right-cluster { display: flex; align-items: center; gap: 1.5rem; }
        .nav-cart-link { color: var(--white); font-size: 1.2rem; text-decoration: none; transition: color 0.3s ease; position: relative; }
        .nav-cart-link:hover { color: var(--footer-link-hover); }
        
        .profile-dropdown { position: relative; display: inline-block; cursor: pointer; }
        .profile-info { display: flex; align-items: center; gap: 8px; color: var(--white); }
        .profile-info span { font-family: var(--font-nav); font-size: 16px; }
        .dropdown-content { display: none; position: absolute; right: 0; top: 150%; background-color: var(--white); min-width: 180px; box-shadow: 0px 8px 16px 0px rgba(0,0,0,0.2); z-index: 1001; border-radius: 8px; overflow: hidden; border: 1px solid var(--border-color); }
        .dropdown-content a { color: var(--text-color); padding: 12px 16px; text-decoration: none; display: flex; align-items: center; gap: 10px; font-size: 14px; font-weight: 500; text-align: left; transition: background 0.2s; }
        .dropdown-content a:hover { background-color: #f1f1f1; color: var(--primary-color); }
        .profile-dropdown.active .dropdown-content { display: block; }
        
        .hamburger { display: none; cursor: pointer; }
        .bar { display: block; width: 25px; height: 3px; margin: 5px auto; background-color: var(--white); }

        /* --- Cart Layout --- */
        .cart-section { padding: 4rem 0 6rem; flex: 1; }
        .cart-container { display: grid; grid-template-columns: 2fr 1fr; gap: 3rem; align-items: flex-start; }
        
        /* Left Column: Items */
        .cart-items-card { background: var(--white); border-radius: 16px; box-shadow: 0 10px 30px rgba(0,0,0,0.05); border: 1px solid var(--border-color); padding: 2rem; }
        .cart-header { display: flex; justify-content: space-between; align-items: center; padding-bottom: 1.5rem; border-bottom: 1px solid var(--border-color); margin-bottom: 2rem; }
        .cart-header h2 { font-family: var(--font-section-heading); font-size: 1.8rem; margin: 0; color: var(--heading-color); }
        .continue-shopping { color: var(--primary-color); font-weight: 600; font-size: 0.9rem; display: flex; align-items: center; gap: 5px; }
        .continue-shopping:hover { text-decoration: underline; }

        .cart-item { display: flex; align-items: center; padding-bottom: 1.5rem; margin-bottom: 1.5rem; border-bottom: 1px solid var(--border-color); }
        .cart-item:last-child { border-bottom: none; margin-bottom: 0; padding-bottom: 0; }
        .cart-item-img { width: 90px; height: 90px; border-radius: 12px; object-fit: cover; background: #f4f4f4; margin-right: 1.5rem; }
        
        .cart-item-details { flex: 1; }
        .item-name { font-family: var(--font-section-heading); font-size: 1.2rem; font-weight: 700; margin-bottom: 0.3rem; color: var(--heading-color); }
        .item-meta { font-size: 0.85rem; color: #777; margin-bottom: 0.8rem; }
        
        .quantity-control { display: flex; align-items: center; background: #f8f8f8; border-radius: 50px; padding: 5px 10px; width: fit-content; border: 1px solid #eee; }
        .qty-btn { background: none; border: none; font-size: 1rem; padding: 0 10px; cursor: pointer; color: #555; transition: color 0.2s; }
        .qty-btn:hover { color: var(--primary-color); }
        .qty-display { font-weight: 600; min-width: 20px; text-align: center; font-size: 0.95rem; }
        
        .item-actions { text-align: right; display: flex; flex-direction: column; justify-content: space-between; height: 90px; }
        .item-price { font-weight: 700; font-size: 1.1rem; color: var(--text-color); }
        .remove-btn { background: none; border: none; color: #999; cursor: pointer; font-size: 1rem; transition: color 0.2s; align-self: flex-end; }
        .remove-btn:hover { color: #dc3545; }

        /* Right Column: Summary */
        .order-summary { background: var(--white); border-radius: 16px; padding: 2rem; box-shadow: 0 10px 30px rgba(0,0,0,0.05); border: 1px solid var(--border-color); position: sticky; top: calc(var(--nav-height) + 20px); }
        .order-summary h3 { font-family: var(--font-section-heading); font-size: 1.5rem; margin-bottom: 1.5rem; padding-bottom: 1rem; border-bottom: 1px solid var(--border-color); }
        
        .summary-row { display: flex; justify-content: space-between; margin-bottom: 1rem; font-size: 0.95rem; color: #555; }
        .summary-row.total { border-top: 2px solid var(--border-color); padding-top: 1.5rem; margin-top: 1.5rem; font-weight: 700; font-size: 1.3rem; color: var(--heading-color); }
        
        .checkout-btn { width: 100%; background: var(--primary-color); color: var(--white); border: none; padding: 16px; border-radius: 12px; font-weight: 700; font-size: 1rem; cursor: pointer; transition: all 0.3s; margin-top: 1.5rem; }
        .checkout-btn:hover { background: var(--primary-dark); transform: translateY(-2px); box-shadow: 0 5px 15px rgba(185, 90, 75, 0.3); }
        .checkout-btn:disabled { background: #ccc; cursor: not-allowed; transform: none; box-shadow: none; }

        /* Empty State */
        #emptyCartView { text-align: center; padding: 3rem 0; display: none; }
        #emptyCartView i { font-size: 4rem; color: #eee; margin-bottom: 1.5rem; }
        #emptyCartView h3 { font-family: var(--font-section-heading); font-size: 1.8rem; margin-bottom: 1rem; }
        #emptyCartView p { color: #777; margin-bottom: 2rem; }
        .btn-shop { display: inline-block; padding: 12px 30px; background: var(--primary-color); color: var(--white); border-radius: 50px; font-weight: 600; }

        /* --- Footer --- */
        .footer { background-color: var(--footer-bg-color); color: var(--footer-text-color); padding-top: 4rem; font-size: 0.95rem; margin-top: auto; }
        .footer-content { display: grid; grid-template-columns: 1.5fr 1fr 1fr; gap: 3rem; padding-bottom: 3rem; border-bottom: 1px solid rgba(255,255,255,0.1); }
        .footer-brand h3 { color: var(--white); font-family: var(--font-logo-cafe); font-size: 1.8rem; margin-bottom: 1rem; }
        .footer-brand p { opacity: 0.7; margin-bottom: 1.5rem; line-height: 1.7; }
        .socials { display: flex; gap: 15px; }
        .social-link { width: 40px; height: 40px; border-radius: 50%; background: rgba(255,255,255,0.1); display: flex; align-items: center; justify-content: center; transition: 0.3s; color: var(--white); }
        .social-link:hover { background: var(--footer-link-hover); color: var(--secondary-color); }
        .footer-col h4 { color: var(--white); font-size: 1.1rem; margin-bottom: 1.5rem; font-family: var(--font-body-default); font-weight: bold; }
        .footer-links li { margin-bottom: 0.8rem; }
        .footer-links a { color: rgba(255,255,255,0.6); transition: 0.3s; }
        .footer-links a:hover { color: var(--footer-link-hover); padding-left: 5px; }
        .copyright { text-align: center; padding: 1.5rem 0; opacity: 0.5; font-size: 0.85rem; }

        /* --- Modal (Checkout) --- */
        .modal-overlay { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.6); z-index: 2000; align-items: center; justify-content: center; backdrop-filter: blur(5px); animation: fadeIn 0.3s; }
        .modal-box { background: #ffffff; padding: 40px; border-radius: 24px; width: 90%; max-width: 500px; position: relative; box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25); animation: slideUp 0.4s; }
        .modal-close { position: absolute; top: 20px; right: 25px; font-size: 1.5rem; color: #ccc; cursor: pointer; transition: 0.2s; }
        .modal-close:hover { color: var(--primary-color); }
        .modal-title { font-family: var(--font-section-heading); font-size: 1.8rem; margin-bottom: 1.5rem; color: var(--heading-color); text-align: center; }
        
        .delivery-note { background: #fff3cd; color: #856404; padding: 10px; border-radius: 8px; font-size: 0.9rem; margin-bottom: 20px; text-align: center; border: 1px solid #ffeeba; }
        
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; font-weight: 600; margin-bottom: 6px; font-size: 0.9rem; }
        .form-control { width: 100%; padding: 12px; border: 1px solid #e2e8f0; border-radius: 10px; font-family: var(--font-body-default); font-size: 1rem; background: #f8f9fa; transition: 0.3s; }
        .form-control:focus { border-color: var(--primary-color); background: #fff; box-shadow: 0 0 0 3px rgba(185, 90, 75, 0.1); outline: none; }
        
        .payment-options { display: flex; gap: 20px; margin-top: 10px; }
        .payment-label { display: flex; align-items: center; gap: 8px; cursor: pointer; font-weight: 500; }
        
        .submit-btn { width: 100%; background: var(--secondary-color); color: white; padding: 14px; border-radius: 12px; font-size: 1rem; font-weight: 700; border: none; cursor: pointer; transition: 0.3s; margin-top: 20px; }
        .submit-btn:hover { background: #2a1e17; }

        @keyframes fadeIn { from { opacity: 0; } to { opacity: 1; } }
        @keyframes slideUp { from { opacity: 0; transform: translateY(30px); scale: 0.95; } to { opacity: 1; transform: translateY(0); scale: 1; } }

        @media (max-width: 900px) {
            .cart-container { grid-template-columns: 1fr; }
            .order-summary { position: static; margin-top: 2rem; }
        }
        @media (max-width: 768px) {
            .nav-menu, .nav-right-cluster { display: none; }
            .hamburger { display: block; }
        }
    </style>
</head>
<body>

    <header class="header">
        <nav class="navbar container">
            <a href="index.php" class="nav-logo">
                <span class="logo-cafe"><span class="first-letter">C</span>afe</span>
                <span class="logo-emmanuel"><span class="first-letter">E</span>mmanuel</span>
            </a>
            <ul class="nav-menu">
                <li><a href="index.php" class="nav-link">Home</a></li>
                <li><a href="product.php" class="nav-link">Menu</a></li>
                <li><a href="about.php" class="nav-link">About</a></li>
                <li><a href="contact.php" class="nav-link">Contact</a></li>
                <li><a href="my_orders.php" class="nav-link">My Orders</a></li>
            </ul>
            
            <div class="nav-right-cluster">
                <div class="profile-dropdown">
                    <div class="profile-info">
                        <i class="fa fa-user-circle"></i>
                        <span><?php echo htmlspecialchars(explode(' ', $_SESSION['fullname'])[0]); ?></span>
                        <i class="fa fa-chevron-down" style="font-size: 0.8rem;"></i>
                    </div>
                    <div class="dropdown-content">
                        <a href="profile.php"><i class="fa fa-user"></i> My Profile</a>
                        <?php if (isset($_SESSION['role']) && in_array($_SESSION['role'], ['admin', 'super_admin'])): ?>
                            <a href="Dashboard.php"><i class="fa fa-tachometer-alt"></i> Dashboard</a>
                        <?php endif; ?>
                        <a href="logout.php"><i class="fa fa-sign-out-alt"></i> Log Out</a>
                    </div>
                </div>
                <a href="cart.php" class="nav-cart-link" style="color: var(--footer-link-hover);"><i class="fas fa-shopping-cart"></i></a>
                <?php include 'notification_bell.php'; ?>
            </div>

            <div class="hamburger">
                <span class="bar"></span>
                <span class="bar"></span>
                <span class="bar"></span>
            </div>
        </nav>
    </header>

    <section class="cart-section">
        <div class="container">
            
            <div id="emptyCartView">
                <i class="fas fa-shopping-basket"></i>
                <h3>Your Cart is Empty</h3>
                <p>Looks like you haven't added anything yet. Discover our menu!</p>
                <a href="product.php" class="btn-shop">Start Shopping</a>
            </div>

            <div class="cart-container" id="cartContent">
                
                <div class="cart-items-card">
                    <div class="cart-header">
                        <h2>Your Cart</h2>
                        <a href="product.php" class="continue-shopping"><i class="fas fa-arrow-left"></i> Continue Shopping</a>
                    </div>
                    <div id="cartItemsContainer">
                        </div>
                </div>

                <div class="order-summary">
                    <h3>Order Summary</h3>
                    <div id="summaryInfo">
                        </div>
                    <div id="totalSection" class="summary-row total">
                        <span>Total</span>
                        <span>₱0.00</span>
                    </div>
                    <button class="checkout-btn" id="checkoutBtn">Proceed to Checkout</button>
                </div>
            </div>
        </div>
    </section>

    <footer class="footer">
        <div class="container">
            <div class="footer-content">
                <div class="footer-brand">
                    <h3><span style="color:var(--primary-color);">C</span>afe Emmanuel</h3>
                    <p>Your neighborhood destination for exceptional coffee, delicious food, and warm hospitality.</p>
                </div>
                <div class="footer-col">
                    <h4>Quick Links</h4>
                    <ul class="footer-links">
                        <li><a href="index.php">Home</a></li>
                        <li><a href="product.php">Menu</a></li>
                        <li><a href="about.php">About Us</a></li>
                        <li><a href="contact.php">Contact</a></li>
                    </ul>
                </div>
                <div class="footer-col">
                    <h4>Contact Info</h4>
                    <ul class="footer-links">
                        <li><i class="fas fa-map-marker-alt" style="margin-right:8px; color:var(--primary-color);"></i> San Antonio, Guagua</li>
                        <li><i class="fas fa-phone" style="margin-right:8px; color:var(--primary-color);"></i> (555) 123-CAFE</li>
                    </ul>
                </div>
            </div>
            <div class="copyright">
                <p>© 2025 Cafe Emmanuel. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <div class="modal-overlay" id="deliveryModal">
        <div class="modal-box">
            <span class="modal-close" onclick="closeModal()">&times;</span>
            <h2 class="modal-title">Delivery Information</h2>
            <div class="delivery-note"><i class="fas fa-info-circle"></i> Delivery is available for Pampanga area only.</div>
            
            <form id="deliveryForm">
                <div class="form-group">
                    <label for="fullname">Full Name</label>
                    <input type="text" name="fullname" id="fullname" value="<?php echo $fullname; ?>" class="form-control" required />
                </div>
                <div class="form-group">
                    <label for="contact">Contact Number</label>
                    <input type="tel" name="contact" id="contact" class="form-control" required placeholder="e.g. 09123456789" />
                </div>
                <div class="form-group">
                    <label for="address">Delivery Address</label>
                    <textarea name="address" id="address" rows="3" class="form-control" required placeholder="Complete street address"></textarea>
                </div>
                <div class="form-group">
                    <label>Payment Method</label>
                    <div class="payment-options">
                        <label class="payment-label"><input type="radio" name="payment" value="COD" checked> Cash On Delivery</label>
                        <label class="payment-label"><input type="radio" name="payment" value="GCash"> GCash</label>
                    </div>
                </div>
                <button type="submit" class="submit-btn">Confirm Order</button>
            </form>
        </div>
    </div>

    <script>
        // --- Cart Logic ---
        let cartItems = JSON.parse(localStorage.getItem("cart") || "[]");
        const cartContent = document.getElementById("cartContent");
        const cartContainer = document.getElementById("cartItemsContainer");
        const summaryInfo = document.getElementById("summaryInfo");
        const totalSection = document.getElementById("totalSection");
        const checkoutBtn = document.getElementById("checkoutBtn");
        const emptyCartView = document.getElementById("emptyCartView");

        function updateLocalStorage() {
            localStorage.setItem("cart", JSON.stringify(cartItems));
        }

        function showCart() {
            if (cartItems.length === 0) {
                cartContent.style.display = 'none';
                emptyCartView.style.display = 'block';
                return 0; 
            }
            
            cartContent.style.display = 'grid';
            emptyCartView.style.display = 'none';

            let subtotal = 0;
            cartContainer.innerHTML = cartItems.map((item, index) => {
                // Ensure numeric values for price
                const price = parseFloat(item.price);
                const qty = parseInt(item.quantity);
                const lineTotal = price * qty;
                subtotal += lineTotal;
                
                return `
                <div class="cart-item">
                    <img src="${item.image || 'assets/no-image.png'}" alt="${item.name}" class="cart-item-img">
                    <div class="cart-item-details">
                        <div class="item-name">${item.name}</div>
                        <div class="item-meta">Price: ₱${price.toLocaleString()}</div>
                        <div class="quantity-control">
                            <button class="qty-btn" onclick="updateQuantity(${index}, -1)">-</button>
                            <span class="qty-display">${qty}</span>
                            <button class="qty-btn" onclick="updateQuantity(${index}, 1)">+</button>
                        </div>
                    </div>
                    <div class="item-actions">
                        <div class="item-price">₱${lineTotal.toLocaleString()}</div>
                        <button class="remove-btn" onclick="removeItem(${index})"><i class="fas fa-trash-alt"></i></button>
                    </div>
                </div>
                `;
            }).join("");

            const shipping = 50;
            const discount = 20;
            const total = subtotal + shipping - discount;

            summaryInfo.innerHTML = `
                <div class="summary-row">
                    <span>Subtotal</span> <span>₱${subtotal.toLocaleString()}</span>
                </div>
                <div class="summary-row">
                    <span>Shipping Fee</span> <span>₱${shipping.toLocaleString()}</span>
                </div>
                <div class="summary-row" style="color:var(--primary-color);">
                    <span>Discount</span> <span>-₱${discount.toLocaleString()}</span>
                </div>
            `;
            totalSection.innerHTML = `<span>Total</span> <span>₱${total.toLocaleString()}</span>`;
            checkoutBtn.disabled = false;
            
            return total;
        }

        function updateQuantity(index, change) {
            let newQty = cartItems[index].quantity + change;
            if (newQty < 1) { newQty = 1; } 
            else if (newQty > 10) { newQty = 10; alert("Maximum of 10 items allowed per product."); }
            cartItems[index].quantity = newQty;
            updateLocalStorage();
            finalTotal = showCart();
        }

        function removeItem(index) {
            if (confirm('Remove this item from your cart?')) {
                cartItems.splice(index, 1);
                updateLocalStorage();
                finalTotal = showCart();
            }
        }

        // --- Initialize Cart ---
        let finalTotal = showCart();

        // --- Modal Logic ---
        function closeModal() {
            document.getElementById("deliveryModal").style.display = "none";
        }
        
        checkoutBtn.addEventListener("click", () => {
            document.getElementById("deliveryModal").style.display = "flex";
        });

        window.onclick = function(event) {
            if (event.target == document.getElementById("deliveryModal")) {
                closeModal();
            }
        }

        // --- Checkout Submission ---
        document.getElementById("deliveryForm").addEventListener("submit", async function(e) {
            e.preventDefault();
            const data = {
                fullname: this.fullname.value,
                contact: this.contact.value,
                address: this.address.value,
                payment: this.payment.value,
                cart: cartItems,
                total: finalTotal
            };

            try {
                const res = await fetch("save_order.php", {
                    method: "POST",
                    headers: { "Content-Type": "application/json" },
                    body: JSON.stringify(data)
                });
                const result = await res.json();
                if (result.success) {
                    localStorage.removeItem("cart");
                    alert("Order placed successfully!");
                    window.location.href = "product.php";
                } else {
                    alert("Error placing order: " + result.error);
                }
            } catch (error) {
                console.error('Submission Error:', error);
                alert("Failed to send order to the server.");
            }
        });

        // --- GCash Logic ---
        document.querySelector('input[name="payment"][value="GCash"]').addEventListener("change", function() {
            if (this.checked) {
                if (finalTotal <= 0) { 
                    alert("Your cart is empty.");
                    document.querySelector('input[name="payment"][value="COD"]').checked = true;
                    return; 
                }
                const form = document.createElement("form");
                form.method = "POST";
                form.action = "create_payment.php";
                const inputAmount = document.createElement("input");
                inputAmount.type = "hidden";
                inputAmount.name = "amount";
                inputAmount.value = finalTotal;
                form.appendChild(inputAmount);
                document.body.appendChild(form);
                form.submit();
            }
        });

        // --- Navigation Toggles ---
        const profileDropdown = document.querySelector('.profile-dropdown');
        if (profileDropdown) {
            profileDropdown.addEventListener('click', function(event) {
                event.stopPropagation();
                this.classList.toggle('active');
            });
            window.addEventListener('click', function() {
                if(profileDropdown.classList.contains('active')) {
                    profileDropdown.classList.remove('active');
                }
            });
        }
        
        const hamburger = document.querySelector('.hamburger');
        const navMenu = document.querySelector('.nav-menu');
        if(hamburger) {
            hamburger.addEventListener('click', () => {
                navMenu.classList.toggle('active'); // You need to add .active styles in CSS media query if mobile menu needed
            });
        }
    </script>
</body>
</html>