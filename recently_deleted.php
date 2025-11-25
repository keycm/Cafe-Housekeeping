<?php
// 1. Turn on error reporting
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

include 'session_check.php';

// 2. Connect to Database ONCE
include 'db_connect.php';

if (!isset($conn)) {
    die("Error: Database connection variable \$conn is missing in db_connect.php");
}
if ($conn->connect_error) { 
    die("Connection failed: " . $conn->connect_error); 
}

// 3. Map the connection
$conn_addproduct = $conn;
$conn_login_system = $conn;

// Fetch recently deleted orders
$orders_result = $conn_addproduct->query("SELECT * FROM recently_deleted ORDER BY deleted_at DESC");
if (!$orders_result) {
    $orders_error = $conn_addproduct->error;
}

// Fetch recently deleted products
$products_result = $conn_addproduct->query("SELECT * FROM recently_deleted_products ORDER BY deleted_at DESC");

// Fetch recently deleted users
$users_result = $conn_login_system->query("SELECT * FROM recently_deleted_users ORDER BY deleted_at DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Recycle Bin - Cafe Emmanuel</title>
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
        --bg-light: #fcfbf8;
        --card-bg: #FFFFFF;
        --border-color: #EAEAEA;
        --green-accent: #2e7d32;
        --red-accent: #c62828;
        
        /* Fonts */
        --font-heading: 'Playfair Display', serif;
        --font-body: 'Lato', sans-serif;
    }

    body {
        font-family: var(--font-body);
        background-color: var(--bg-light);
        color: var(--text-color);
        margin: 0;
        overflow: hidden;
    }

    .admin-container {
        display: flex;
        height: 100vh;
    }

    .main-content {
        flex: 1;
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
        border: 2px solid var(--primary-color);
        object-fit: cover;
    }

    /* --- Tabs --- */
    .tabs-container {
        display: flex;
        gap: 10px;
        margin-bottom: 20px;
        border-bottom: 2px solid var(--border-color);
        padding-bottom: 10px;
    }
    
    .tab-link {
        padding: 10px 20px;
        cursor: pointer;
        font-weight: 600;
        color: #888;
        border-radius: 8px;
        transition: all 0.3s;
        font-family: var(--font-heading);
        font-size: 1rem;
    }
    
    .tab-link:hover {
        background-color: #f0f0f0;
        color: var(--text-color);
    }
    
    .tab-link.active {
        background-color: var(--primary-color);
        color: white;
        box-shadow: 0 4px 10px rgba(185, 90, 75, 0.3);
    }

    .tab-content {
        display: none;
        animation: fadeIn 0.3s ease;
    }
    .tab-content.active {
        display: block;
    }
    
    @keyframes fadeIn { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }

    /* --- Table Card --- */
    .table-card {
        background: var(--card-bg);
        padding: 25px;
        border-radius: 16px;
        box-shadow: 0 10px 30px rgba(0,0,0,0.05);
        border: 1px solid var(--border-color);
        overflow-x: auto;
    }
    
    .data-table { width: 100%; border-collapse: collapse; white-space: nowrap; }
    .data-table th {
        text-align: left;
        padding: 15px;
        font-weight: 700;
        font-size: 0.85rem;
        color: #666;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        border-bottom: 2px solid var(--border-color);
        background-color: #fafafa;
    }
    .data-table td {
        padding: 15px;
        border-bottom: 1px solid var(--border-color);
        font-size: 0.95rem;
        color: var(--text-color);
        vertical-align: middle;
    }
    .data-table tr:hover { background-color: #fcfcfc; }
    
    .data-table img {
        width: 40px; height: 40px; object-fit: cover; border-radius: 8px; border: 1px solid #eee;
    }

    /* --- Action Buttons --- */
    .action-icons { display: flex; gap: 8px; }
    .action-btn { 
        width: 32px; height: 32px; border-radius: 8px; border: 1px solid transparent;
        display: flex; align-items: center; justify-content: center;
        cursor: pointer; transition: all 0.2s; background: transparent; color: #777; font-size: 1rem;
    }
    .action-btn:hover { background-color: #f5f5f5; color: var(--text-color); border-color: #ddd; }
    
    .action-btn.restore:hover { color: var(--green-accent); background-color: #e8f5e9; border-color: #c8e6c9; }
    .action-btn.delete:hover { color: var(--red-accent); background-color: #ffebee; border-color: #ffcdd2; }

    /* --- Empty State --- */
    .empty-state {
        text-align: center;
        padding: 40px;
        color: #999;
    }
    .empty-state i {
        font-size: 3rem;
        margin-bottom: 15px;
        opacity: 0.5;
        color: var(--border-color);
    }
</style>
</head>
<body>
<div class="admin-container">

  <?php include 'admin_sidebar.php'; ?>

  <main class="main-content">
    <header class="main-header">
        <h1>Recycle Bin</h1>
        <div class="header-icons">
            <i class="fas fa-envelope"></i>
            <i class="fas fa-bell"></i>
            <img src="logo.png" alt="Admin Profile">
        </div>
    </header>

    <div class="tabs-container">
        <div class="tab-link active" onclick="openTab(event, 'orders')">Deleted Orders</div>
        <div class="tab-link" onclick="openTab(event, 'products')">Deleted Products</div>
        <div class="tab-link" onclick="openTab(event, 'users')">Deleted Users</div>
    </div>

    <div id="orders" class="tab-content active">
        <div class="table-card">
            <?php if (isset($orders_error)): ?>
                <p style="color:var(--red-accent);">Error fetching orders: <?php echo htmlspecialchars($orders_error); ?></p>
            <?php else: ?>
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Order ID</th>
                        <th>Customer Name</th>
                        <th>Deleted At</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                  <?php if ($orders_result && $orders_result->num_rows > 0): ?>
                      <?php while ($row = $orders_result->fetch_assoc()) : ?>
                        <tr>
                          <td><strong style="color:var(--secondary-color);">#<?php echo $row['order_id']; ?></strong></td>
                          <td><?php echo htmlspecialchars($row['fullname']); ?></td>
                          <td><?php echo date("M d, Y • h:i A", strtotime($row['deleted_at'])); ?></td>
                          <td>
                            <div class="action-icons">
                              <form method="POST" action="restore_delete.php" onsubmit="return confirm('Restore this order?');" style="margin:0;">
                                  <input type="hidden" name="id" value="<?php echo $row['id']; ?>">
                                  <input type="hidden" name="action" value="restore">
                                  <button type="submit" class="action-btn restore" title="Restore"><i class="fas fa-undo"></i></button>
                              </form>
                              <form method="POST" action="restore_delete.php" onsubmit="return confirm('Permanently delete this order? This cannot be undone.');" style="margin:0;">
                                  <input type="hidden" name="id" value="<?php echo $row['id']; ?>">
                                  <input type="hidden" name="action" value="permanent">
                                  <button type="submit" class="action-btn delete" title="Permanent Delete"><i class="fas fa-trash-alt"></i></button>
                              </form>
                            </div>
                          </td>
                        </tr>
                      <?php endwhile; ?>
                  <?php else: ?>
                      <tr><td colspan="4"><div class="empty-state"><i class="fas fa-trash-alt"></i><p>No deleted orders found.</p></div></td></tr>
                  <?php endif; ?>
                </tbody>
            </table>
            <?php endif; ?>
        </div>
    </div>

    <div id="products" class="tab-content">
        <div class="table-card">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Image</th>
                        <th>Product Name</th>
                        <th>Deleted At</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                  <?php if ($products_result && $products_result->num_rows > 0): ?>
                      <?php while ($row = $products_result->fetch_assoc()) : ?>
                        <tr>
                          <td><img src="<?php echo htmlspecialchars($row['image']); ?>" alt="Product" onerror="this.src='https://via.placeholder.com/40'"></td>
                          <td><strong style="color:var(--secondary-color);"><?php echo htmlspecialchars($row['name']); ?></strong></td>
                          <td><?php echo date("M d, Y • h:i A", strtotime($row['deleted_at'])); ?></td>
                          <td>
                            <div class="action-icons">
                              <form method="POST" action="product_actions.php" onsubmit="return confirm('Restore this product?');" style="margin:0;">
                                  <input type="hidden" name="id" value="<?php echo $row['id']; ?>">
                                  <input type="hidden" name="action" value="restore">
                                  <button type="submit" class="action-btn restore" title="Restore"><i class="fas fa-undo"></i></button>
                              </form>
                              <form method="POST" action="product_actions.php" onsubmit="return confirm('Permanently delete this product? This cannot be undone.');" style="margin:0;">
                                  <input type="hidden" name="id" value="<?php echo $row['id']; ?>">
                                  <input type="hidden" name="action" value="permanent_delete">
                                  <button type="submit" class="action-btn delete" title="Permanent Delete"><i class="fas fa-trash-alt"></i></button>
                              </form>
                            </div>
                          </td>
                        </tr>
                      <?php endwhile; ?>
                   <?php else: ?>
                      <tr><td colspan="4"><div class="empty-state"><i class="fas fa-trash-alt"></i><p>No deleted products found.</p></div></td></tr>
                   <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div id="users" class="tab-content">
        <div class="table-card">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Full Name</th>
                        <th>Username</th>
                        <th>Email</th>
                        <th>Deleted At</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                  <?php if ($users_result && $users_result->num_rows > 0): ?>
                      <?php while ($row = $users_result->fetch_assoc()) : ?>
                        <tr>
                          <td><strong><?php echo htmlspecialchars($row['fullname']); ?></strong></td>
                          <td>@<?php echo htmlspecialchars($row['username']); ?></td>
                          <td><?php echo htmlspecialchars($row['email']); ?></td>
                          <td><?php echo date("M d, Y • h:i A", strtotime($row['deleted_at'])); ?></td>
                          <td>
                            <div class="action-icons">
                              <form method="POST" action="user_restore_actions.php" onsubmit="return confirm('Restore this user?');" style="margin:0;">
                                  <input type="hidden" name="id" value="<?php echo $row['id']; ?>">
                                  <input type="hidden" name="action" value="restore">
                                  <button type="submit" class="action-btn restore" title="Restore"><i class="fas fa-undo"></i></button>
                              </form>
                              <form method="POST" action="user_restore_actions.php" onsubmit="return confirm('Permanently delete this user? This cannot be undone.');" style="margin:0;">
                                  <input type="hidden" name="id" value="<?php echo $row['id']; ?>">
                                  <input type="hidden" name="action" value="permanent_delete">
                                  <button type="submit" class="action-btn delete" title="Permanent Delete"><i class="fas fa-trash-alt"></i></button>
                              </form>
                            </div>
                          </td>
                        </tr>
                      <?php endwhile; ?>
                  <?php else: ?>
                      <tr><td colspan="5"><div class="empty-state"><i class="fas fa-trash-alt"></i><p>No deleted users found.</p></div></td></tr>
                  <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
  </main>

</div>

<script>
    function openTab(evt, tabName) {
        // Get all elements with class="tab-content" and hide them
        const tabcontent = document.getElementsByClassName("tab-content");
        for (let i = 0; i < tabcontent.length; i++) {
            tabcontent[i].style.display = "none";
            tabcontent[i].classList.remove("active");
        }

        // Get all elements with class="tab-link" and remove the class "active"
        const tablinks = document.getElementsByClassName("tab-link");
        for (let i = 0; i < tablinks.length; i++) {
            tablinks[i].classList.remove("active");
        }

        // Show the current tab, and add an "active" class to the button that opened the tab
        document.getElementById(tabName).style.display = "block";
        document.getElementById(tabName).classList.add("active");
        evt.currentTarget.classList.add("active");
    }
</script>
</body>
</html>
<?php 
// Close connection safely
if (isset($conn)) $conn->close(); 
?>