<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
include 'session_check.php';

// --- Database Connection ---
include 'db_connect.php';
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// --- Dynamic Metrics ---
$total_orders_result = $conn->query("SELECT COUNT(*) as count FROM cart");
$total_orders = $total_orders_result->fetch_assoc()['count'];

$total_delivered_result = $conn->query("SELECT COUNT(*) as count FROM cart WHERE status = 'Delivered'");
$total_delivered = $total_delivered_result->fetch_assoc()['count'];

$total_revenue_result = $conn->query("SELECT SUM(total) as sum FROM cart WHERE status = 'Delivered'");
$total_revenue = $total_revenue_result->fetch_assoc()['sum'];

// SAFETY FIX: If there is no revenue (NULL), make it 0
if ($total_revenue === null) {
    $total_revenue = 0;
}

$total_canceled_result = $conn->query("SELECT COUNT(*) as count FROM cart WHERE status = 'Cancelled'");
$total_canceled = $total_canceled_result->fetch_assoc()['count'];

// --- Fetch All Orders ---
$all_orders_result = $conn->query("SELECT * FROM cart ORDER BY id DESC");
$all_orders = [];
while ($row = $all_orders_result->fetch_assoc()) {
    $all_orders[] = $row;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Dashboard - Cafe Emmanuel</title>
  
  <link rel="stylesheet" href="CSS/admin.css"/> 
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Akaya+Telivigala&family=Archivo+Black&family=Archivo+Narrow:wght@400;700&family=Birthstone+Bounce:wght@500&family=Inknut+Antiqua:wght@600&family=Playfair+Display:wght@400;600;700&family=Lato:wght@300;400;700&display=swap" rel="stylesheet">

  <style>
    :root {
        --primary-color: #B95A4B;
        --primary-dark: #9C4538;
        --secondary-color: #3C2A21;
        --text-color: #333;
        --heading-color: #1F1F1F;
        --bg-light: #fcfbf8; /* Warm light background */
        --card-bg: #FFFFFF;
        --border-color: #EAEAEA;
        --green-accent: #2e7d32;
        --red-accent: #c62828;
        --yellow-accent: #f9a825;
        
        /* Fonts */
        --font-heading: 'Playfair Display', serif;
        --font-body: 'Lato', sans-serif;
    }

    body {
        font-family: var(--font-body);
        background-color: var(--bg-light);
        color: var(--text-color);
        margin: 0;
        overflow: hidden; /* Handled by admin-container flex */
    }

    .main-content { 
        background-color: var(--bg-light); 
        padding: 30px; 
        overflow-y: auto;
        height: 100vh;
    }

    .main-header { 
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 30px;
        background: transparent;
        border: none;
        box-shadow: none;
        padding: 0;
    }
    
    .main-header h1 { 
        font-family: var(--font-heading);
        font-size: 2rem; 
        font-weight: 700; 
        color: var(--secondary-color); 
        margin: 0;
    }
    
    .header-icons { 
        display: flex; 
        align-items: center; 
        gap: 1.5rem; 
    }
    .header-icons i { 
        font-size: 1.2rem; 
        color: var(--primary-color); 
        cursor: pointer; 
        transition: color 0.3s;
    }
    .header-icons i:hover { color: var(--primary-dark); }
    .header-icons img { 
        width: 45px; 
        height: 45px; 
        border-radius: 50%; 
        cursor: pointer; 
        border: 2px solid var(--primary-color);
        object-fit: cover;
    }

    /* --- Metrics Cards --- */
    .dashboard-metrics { 
        display: grid; 
        grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); 
        gap: 25px; 
        margin-bottom: 35px; 
    }
    
    .metric { 
        background: var(--card-bg); 
        padding: 25px; 
        border-radius: 16px; 
        box-shadow: 0 10px 30px rgba(0,0,0,0.05); 
        border: 1px solid var(--border-color);
        transition: transform 0.3s ease;
    }
    .metric:hover { transform: translateY(-5px); }

    .metric-header { 
        display: flex; 
        justify-content: space-between; 
        align-items: center; 
        margin-bottom: 15px; 
    }
    .metric-header p { 
        margin: 0; 
        color: #666; 
        font-weight: 600; 
        font-size: 0.9rem; 
        text-transform: uppercase; 
        letter-spacing: 0.5px;
    }
    
    .icon-wrapper { 
        width: 48px; 
        height: 48px; 
        border-radius: 12px; 
        display: flex; 
        align-items: center; 
        justify-content: center; 
        font-size: 1.2rem; 
    }
    /* New Theme Colors for Icons */
    .icon-orders { background-color: rgba(185, 90, 75, 0.1); color: var(--primary-color); }
    .icon-delivered { background-color: rgba(46, 125, 50, 0.1); color: var(--green-accent); }
    .icon-revenue { background-color: rgba(249, 168, 37, 0.1); color: var(--yellow-accent); }
    .icon-canceled { background-color: rgba(198, 40, 40, 0.1); color: var(--red-accent); }

    .metric-body h3 { 
        font-family: var(--font-heading);
        font-size: 2.2rem; 
        margin: 0; 
        color: var(--secondary-color); 
        font-weight: 700;
    }
    
    /* --- Dashboard Layout --- */
    .dashboard-main-content { 
        display: grid; 
        grid-template-columns: 3fr 2fr; 
        gap: 30px; 
        align-items: flex-start; 
    }
    
    /* --- All Orders Column --- */
    .all-orders-card { 
        background: var(--card-bg); 
        border-radius: 16px; 
        padding: 30px; 
        box-shadow: 0 10px 30px rgba(0,0,0,0.05);
        border: 1px solid var(--border-color);
    }
    
    .card-header { 
        display: flex; 
        justify-content: space-between; 
        align-items: center; 
        margin-bottom: 25px; 
    }
    .card-header h2 { 
        font-family: var(--font-heading);
        font-size: 1.5rem; 
        font-weight: 700; 
        margin: 0; 
        color: var(--secondary-color);
    }
    
    .filters-btn { 
        background: var(--bg-light); 
        border: 1px solid var(--border-color); 
        padding: 8px 16px; 
        border-radius: 30px; 
        cursor: pointer; 
        font-family: var(--font-body);
        font-weight: 600;
        color: var(--text-color);
        transition: all 0.3s;
    }
    .filters-btn:hover { background: var(--border-color); }

    .search-bar { position: relative; margin-bottom: 25px; }
    .search-bar i { 
        position: absolute; 
        left: 15px; 
        top: 50%; 
        transform: translateY(-50%); 
        color: #999; 
    }
    .search-bar input { 
        width: 100%; 
        padding: 12px 15px 12px 45px; 
        border-radius: 10px; 
        border: 1px solid var(--border-color); 
        font-family: var(--font-body);
        font-size: 0.95rem;
        background: var(--bg-light);
        transition: border-color 0.3s;
    }
    .search-bar input:focus { outline: none; border-color: var(--primary-color); }

    .orders-list { 
        max-height: 600px; 
        overflow-y: auto; 
        padding-right: 5px; 
    }
    /* Custom Scrollbar */
    .orders-list::-webkit-scrollbar { width: 6px; }
    .orders-list::-webkit-scrollbar-track { background: #f1f1f1; }
    .orders-list::-webkit-scrollbar-thumb { background: #ccc; border-radius: 10px; }

    .order-card { 
        border: 1px solid var(--border-color); 
        padding: 20px; 
        border-radius: 12px; 
        margin-bottom: 15px; 
        cursor: pointer;
        transition: all 0.2s ease;
        background: #fff;
    }
    .order-card:hover { 
        border-color: var(--primary-color); 
        background: #fffaf9;
    }
    .order-card.active {
        border-color: var(--primary-color);
        background-color: #fff5f4;
        box-shadow: 0 4px 12px rgba(185, 90, 75, 0.15);
    }

    .order-card-header { 
        display: flex; 
        justify-content: space-between; 
        align-items: center; 
        margin-bottom: 12px; 
    }
    .order-id { 
        font-weight: 700; 
        color: var(--secondary-color); 
    }
    
    /* Status Tags */
    .status-tag { padding: 5px 12px; border-radius: 30px; font-size: 0.75rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; }
    .status-pending { background-color: #fff8e1; color: #f57c00; border: 1px solid #ffe0b2; }
    .status-delivered, .status-completed { background-color: #e8f5e9; color: #2e7d32; border: 1px solid #c8e6c9; }
    .status-cancelled { background-color: #ffebee; color: #c62828; border: 1px solid #ffcdd2; }
    .status-processing, .status-confirmed { background-color: #e3f2fd; color: #1976d2; border: 1px solid #bbdefb; } 
    .status-out_for_delivery { background-color: #f3e5f5; color: #7b1fa2; border: 1px solid #e1bee7; }

    .customer-name { font-family: var(--font-heading); font-weight: 700; font-size: 1.1rem; color: var(--text-color); margin-bottom: 5px; }
    .order-time { font-size: 0.85rem; color: #777; }
    
    .order-items { 
        font-size: 0.9rem; 
        margin-top: 12px; 
        color: #555; 
        line-height: 1.5;
        padding-top: 10px;
        border-top: 1px dashed var(--border-color);
    }
    .order-footer { 
        display: flex; 
        align-items: center; 
        margin-top: 15px; 
        gap: 8px; 
        color: #666; 
        font-size: 0.9rem; 
    }
    .order-footer i { color: var(--primary-color); }
    
    /* --- Order Details Column --- */
    .order-details-card { 
        background: var(--card-bg); 
        border-radius: 16px; 
        padding: 30px; 
        position: sticky; 
        top: 20px; 
        box-shadow: 0 10px 30px rgba(0,0,0,0.05);
        border: 1px solid var(--border-color);
    }
    
    #order-details-content p { margin: 0; }
    .bill-details { margin-top: 25px; background: #fcfcfc; padding: 20px; border-radius: 12px; border: 1px solid var(--border-color); }
    
    .bill-row { 
        display: flex; 
        justify-content: space-between; 
        padding: 10px 0; 
        font-size: 0.95rem; 
        color: #555; 
        border-bottom: 1px solid #f0f0f0;
    }
    .bill-row:last-child { border-bottom: none; }
    
    .total-bill { 
        border-top: 2px solid var(--border-color); 
        margin-top: 15px; 
        padding-top: 15px; 
        font-weight: 700; 
        font-size: 1.2rem; 
        color: var(--primary-color); 
        font-family: var(--font-heading);
    }

    #order-details-placeholder {
        text-align: center; 
        padding: 80px 20px; 
        color: #999;
    }
    #order-details-placeholder i {
        font-size: 3rem; 
        margin-bottom: 1rem; 
        opacity: 0.3;
        color: var(--secondary-color);
    }

    @media (max-width: 1200px) { .dashboard-main-content { grid-template-columns: 1fr; } }
  </style>
</head>
<body>
  <div class="admin-container">
    
    <?php include 'admin_sidebar.php'; ?>

    <main class="main-content">
      <header class="main-header">
        <h1>Dashboard</h1>
        <div class="header-icons">
            <i class="fas fa-envelope"></i>
            <i class="fas fa-bell"></i>
            <div class="profile-dropdown" style="position:relative; display:inline-block;">
                <img src="logo.png" alt="Admin Profile">
            </div>
        </div>
      </header>

      <section class="dashboard-metrics">
        <div class="metric">
            <div class="metric-header">
                <p>Total Orders</p>
                <div class="icon-wrapper icon-orders"><i class="fas fa-box"></i></div>
            </div>
            <div class="metric-body">
                <h3><?php echo number_format((float)$total_orders); ?></h3>
            </div>
        </div>
        <div class="metric">
            <div class="metric-header">
                <p>Total Delivered</p>
                <div class="icon-wrapper icon-delivered"><i class="fas fa-check-circle"></i></div>
            </div>
            <div class="metric-body">
                <h3><?php echo number_format((float)$total_delivered); ?></h3>
            </div>
        </div>
        <div class="metric">
            <div class="metric-header">
                <p>Total Revenue</p>
                <div class="icon-wrapper icon-revenue"><i class="fas fa-peso-sign"></i></div>
            </div>
            <div class="metric-body">
                <h3><?php echo number_format((float)$total_revenue, 2); ?></h3>
            </div>
        </div>
        <div class="metric">
            <div class="metric-header">
                <p>Total Canceled</p>
                <div class="icon-wrapper icon-canceled"><i class="fas fa-ban"></i></div>
            </div>
            <div class="metric-body">
                <h3><?php echo number_format((float)$total_canceled); ?></h3>
            </div>
        </div>
      </section>  

      <div class="dashboard-main-content">
        
        <div class="all-orders-card">
            <div class="card-header">
                <h2>Recent Orders</h2>
                <button class="filters-btn"><i class="fas fa-filter"></i> Filter</button>
            </div>
            <div class="search-bar">
                <i class="fas fa-search"></i>
                <input type="text" id="orderSearch" placeholder="Search Order ID, Name, or Status...">
            </div>
            <div class="orders-list">
                <?php foreach ($all_orders as $order): 
                    $cart_items = json_decode($order['cart'], true);
                    $status_class = strtolower(str_replace(' ', '_', $order['status']));
                    $order_json = htmlspecialchars(json_encode($order), ENT_QUOTES, 'UTF-8');
                ?>
                <div class="order-card" data-order="<?php echo $order_json; ?>">
                    <div class="order-card-header">
                        <span class="order-id">#<?php echo str_pad($order['id'], 4, '0', STR_PAD_LEFT); ?></span>
                        <span class="status-tag status-<?php echo $status_class; ?>"><?php echo htmlspecialchars($order['status']); ?></span>
                    </div>
                    <p class="customer-name"><?php echo htmlspecialchars($order['fullname']); ?></p>
                    <p class="order-time"><i class="far fa-clock"></i> <?php echo date("h:i A • d M Y", strtotime($order['created_at'])); ?></p>
                    <div class="order-items">
                        <?php 
                            if ($cart_items && is_array($cart_items)) {
                                $item_names = [];
                                foreach($cart_items as $item) {
                                    $item_names[] = ($item['quantity'] ?? 1) . ' x ' . ($item['name'] ?? 'N/A');
                                }
                                echo implode('<br>', $item_names);
                            }
                        ?>
                    </div>
                    <div class="order-footer">
                        <i class="fas fa-map-marker-alt"></i>
                        <span><?php echo htmlspecialchars($order['address']); ?></span>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="order-details-card" id="order-details-container">
            <div class="card-header">
                <h2>Order Details</h2>
            </div>
            <div id="order-details-content" style="display: none;">
                <div style="text-align:center; margin-bottom:20px;">
                    <i class="fas fa-user-circle" style="font-size:3rem; color:var(--border-color); margin-bottom:10px;"></i>
                    <p class="customer-name" id="details-customer-name" style="font-size: 1.4rem;">CUSTOMER</p>
                    <p class="order-time" id="details-contact" style="color:var(--primary-color); font-weight:600;">CONTACT</p>
                </div>
                
                <div class="order-footer" style="margin-top: 0; padding-bottom: 15px; border-bottom: 1px solid var(--border-color); justify-content:center;">
                    <i class="fas fa-map-marker-alt"></i>
                    <span id="details-address">DELIVERY ADDRESS</span>
                </div>
                
                <div class="order-card-header" style="margin-top: 20px; margin-bottom: 0;">
                    <span class="order-id" id="details-order-id" style="font-size: 1rem; color:#666;">ORDER ID</span>
                    <span class="status-tag" id="details-status"></span>
                </div>
                
                <div class="bill-details">
                    <div class="card-header" style="margin-bottom: 15px; padding-bottom: 10px; border-bottom: 1px solid #eee;">
                        <h2 style="font-size: 1.1rem;">Summary</h2>
                    </div>
                    <div id="details-items-list">
                        </div>
                    <div class="bill-row" style="margin-top: 15px; border-top:1px dashed #eee; padding-top:15px;">
                        <span>Handling Charge</span>
                        <span>₱5.00</span>
                    </div>
                    <div class="bill-row">
                        <span>Delivery Fee</span>
                        <span>₱25.00</span>
                    </div>
                    <div class="bill-row total-bill">
                        <span>Total Bill</span>
                        <span id="details-total-bill">₱0.00</span>
                    </div>
                </div>
            </div>
            <div id="order-details-placeholder" style="display: block;">
                <i class="fas fa-receipt"></i>
                <p>Select an order to view details</p>
            </div>
        </div>
      </div>
    </main>
  </div>

  <script>
    document.addEventListener('DOMContentLoaded', function() {
        const ordersListContainer = document.querySelector('.orders-list');
        const detailsContent = document.getElementById('order-details-content');
        const detailsPlaceholder = document.getElementById('order-details-placeholder');
        const searchInput = document.getElementById('orderSearch');

        // --- Select the first order by default on load ---
        const firstOrderCard = document.querySelector('.order-card');
        if (firstOrderCard) {
            detailsContent.style.display = 'block';
            detailsPlaceholder.style.display = 'none';
            updateOrderDetails(firstOrderCard);
            firstOrderCard.classList.add('active');
        } else {
            detailsContent.style.display = 'none';
            detailsPlaceholder.style.display = 'block';
        }

        // --- Search Functionality ---
        searchInput.addEventListener('keyup', function() {
            const value = this.value.toLowerCase();
            const cards = document.querySelectorAll('.order-card');
            
            cards.forEach(card => {
                const text = card.innerText.toLowerCase();
                card.style.display = text.includes(value) ? 'block' : 'none';
            });
        });

        // --- Click Listener ---
        ordersListContainer.addEventListener('click', function(e) {
            const orderCard = e.target.closest('.order-card');
            if (orderCard) {
                document.querySelectorAll('.order-card').forEach(c => c.classList.remove('active'));
                orderCard.classList.add('active');
                
                detailsContent.style.display = 'block';
                detailsPlaceholder.style.display = 'none';
                
                updateOrderDetails(orderCard);
            }
        });

        function updateOrderDetails(orderCard) {
            try {
                const orderData = JSON.parse(orderCard.dataset.order);
                const cartItems = JSON.parse(orderData.cart || '[]');
                
                // --- Populate Details ---
                document.getElementById('details-customer-name').textContent = orderData.fullname || 'N/A';
                document.getElementById('details-contact').textContent = orderData.contact || 'N/A';
                document.getElementById('details-address').textContent = orderData.address || 'N/A';
                document.getElementById('details-order-id').textContent = `Order #${String(orderData.id).padStart(4, '0')}`;
                
                const statusTag = document.getElementById('details-status');
                let statusClass = (orderData.status || 'pending').toLowerCase().replace(' ', '_');
                statusTag.textContent = orderData.status || 'Pending';
                // Reset classes and apply new one
                statusTag.className = 'status-tag';
                statusTag.classList.add('status-' + statusClass);
                
                // --- Populate Bill ---
                const itemsListDiv = document.getElementById('details-items-list');
                itemsListDiv.innerHTML = ''; 
                
                let subtotal = 0;
                if (Array.isArray(cartItems)) {
                    cartItems.forEach(item => {
                        const itemName = item.name || 'Unknown Item';
                        const quantity = parseInt(item.quantity || 0);
                        const price = parseFloat(item.price || 0);
                        const itemTotal = quantity * price;
                        subtotal += itemTotal;
                        
                        const itemRow = document.createElement('div');
                        itemRow.className = 'bill-row';
                        itemRow.innerHTML = `
                            <span>${quantity} x ${escapeHTML(itemName)}</span>
                            <span>₱${itemTotal.toFixed(2)}</span>
                        `;
                        itemsListDiv.appendChild(itemRow);
                    });
                }
                
                const subtotalRow = document.createElement('div');
                subtotalRow.className = 'bill-row';
                subtotalRow.style.fontWeight = '600';
                subtotalRow.innerHTML = `
                    <span>Subtotal</span>
                    <span>₱${subtotal.toFixed(2)}</span>
                `;
                itemsListDiv.prepend(subtotalRow);

                const totalBill = parseFloat(orderData.total || 0);
                document.getElementById('details-total-bill').textContent = `₱${totalBill.toFixed(2)}`;
                
            } catch (error) {
                console.error('Error parsing order data:', error);
                detailsContent.style.display = 'none';
                detailsPlaceholder.style.display = 'block';
                detailsPlaceholder.innerHTML = '<i class="fas fa-exclamation-triangle"></i><p>Error loading details.</p>';
            }
        }
        
        function escapeHTML(str) {
            if (typeof str !== 'string') return '';
            return str.replace(/[&<>"']/g, function(m) {
                return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[m];
            });
        }
    });
  </script>
</body>
</html>