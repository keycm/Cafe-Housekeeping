<?php
// 1. Turn on error reporting
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

include 'session_check.php';

// 2. Connect to Database FIRST
include 'db_connect.php';
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// 3. Define $audit_conn using the main connection
$audit_conn = $conn; 

// 4. SAFELY Include Audit Log
$audit_log_error = "";
try {
    if (file_exists('audit_log.php')) {
        require_once 'audit_log.php';
    } else {
        $audit_log_error = "Warning: audit_log.php file not found.";
    }
} catch (Exception $e) {
    $audit_log_error = "Warning: Error loading audit logs: " . $e->getMessage();
}

$successMessage = "";
$errorMessage = "";
if ($audit_log_error) {
    $errorMessage = $audit_log_error;
}

// --- HANDLE SOFT DELETE REQUEST ---
if (isset($_GET['delete'])) {
    $id_to_delete = intval($_GET['delete']);
    $conn->begin_transaction();
    try {
        $stmt = $conn->prepare("SELECT * FROM products WHERE id = ?");
        $stmt->bind_param("i", $id_to_delete);
        $stmt->execute();
        $result = $stmt->get_result();
        $product = $result->fetch_assoc();
        
        if ($product) {
            // Ensure 'recently_deleted_products' table exists
            $insert_stmt = $conn->prepare("INSERT INTO recently_deleted_products (original_id, name, price, stock, image, category, rating) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $insert_stmt->bind_param("isdissi", $product['id'], $product['name'], $product['price'], $product['stock'], $product['image'], $product['category'], $product['rating']);
            $insert_stmt->execute();

            $delete_stmt = $conn->prepare("DELETE FROM products WHERE id = ?");
            $delete_stmt->bind_param("i", $id_to_delete);
            $delete_stmt->execute();

            $conn->commit();
            $successMessage = "Item moved to Recycle Bin successfully!";
            
            if (function_exists('logAdminAction') && isset($audit_conn) && $audit_conn->ping()) {
                logAdminAction(
                    $audit_conn,
                    $_SESSION['user_id'],
                    $_SESSION['fullname'],
                    'product_delete',
                    "Deleted product: {$product['name']} (ID: {$id_to_delete})",
                    'products',
                    $id_to_delete
                );
            }
        } else {
            throw new Exception("Product not found.");
        }
    } catch (Exception $e) {
        $conn->rollback();
        $errorMessage = "Error deleting item: " . $e->getMessage();
    }
}

// --- HANDLE POST REQUEST (ADD OR EDIT) ---
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Check if it's an EDIT request
    if (isset($_POST['product_id']) && !empty($_POST['product_id'])) {
        $id = intval($_POST['product_id']);
        $name = $_POST['name'];
        $price = $_POST['price'];
        $stock = $_POST['stock'];
        $category = $_POST['category'];

        // Handle image upload if a new one is provided
        if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
            $target_dir = "uploads/";
            if (!file_exists($target_dir)) {
                mkdir($target_dir, 0777, true);
            }
            
            $image_name = uniqid() . '_' . basename($_FILES["image"]["name"]);
            $target_file = $target_dir . $image_name;
            
            if(move_uploaded_file($_FILES["image"]["tmp_name"], $target_file)){
                $stmt = $conn->prepare("UPDATE products SET name=?, price=?, stock=?, category=?, image=? WHERE id=?");
                $stmt->bind_param("sdissi", $name, $price, $stock, $category, $target_file, $id);
                
                if ($stmt->execute()) {
                    $successMessage = "Menu item updated successfully!";
                    if (function_exists('logAdminAction') && isset($audit_conn)) {
                        logAdminAction($audit_conn, $_SESSION['user_id'], $_SESSION['fullname'], 'product_update', "Updated product: {$name} (ID: {$id})", 'products', $id);
                    }
                } else {
                    $errorMessage = "Error updating item: " . $conn->error;
                }
                $stmt->close();
            } else {
                $errorMessage = "Failed to move uploaded file.";
            }
        } else {
            // No new image, update other fields
            $stmt = $conn->prepare("UPDATE products SET name=?, price=?, stock=?, category=? WHERE id=?");
            $stmt->bind_param("sdisi", $name, $price, $stock, $category, $id);
            
            if ($stmt->execute()) {
                $successMessage = "Menu item updated successfully!";
                if (function_exists('logAdminAction') && isset($audit_conn)) {
                    logAdminAction($audit_conn, $_SESSION['user_id'], $_SESSION['fullname'], 'product_update', "Updated product: {$name} (ID: {$id})", 'products', $id);
                }
            } else {
                $errorMessage = "Error updating item: " . $conn->error;
            }
            $stmt->close();
        }

    // It's an ADD request
    } else {
        $name = $_POST['name'];
        $price = $_POST['price'];
        $stock = $_POST['stock'];
        $category = $_POST['category'];
        
        $target_dir = "uploads/";
        if (!file_exists($target_dir)) {
            mkdir($target_dir, 0777, true);
        }
        
        $image_name = uniqid() . '_' . basename($_FILES["image"]["name"]);
        $target_file = $target_dir . $image_name;

        if (move_uploaded_file($_FILES["image"]["tmp_name"], $target_file)) {
            $stmt = $conn->prepare("INSERT INTO products (name, price, stock, category, image, rating) VALUES (?, ?, ?, ?, ?, 5)"); 
            $stmt->bind_param("sdiss", $name, $price, $stock, $category, $target_file);
            
            if ($stmt->execute()) {
                $new_id = $conn->insert_id;
                $successMessage = "New menu item added successfully!";
                
                if (function_exists('logAdminAction') && isset($audit_conn)) {
                    logAdminAction($audit_conn, $_SESSION['user_id'], $_SESSION['fullname'], 'product_create', "Created new product: {$name}", 'products', $new_id);
                }
            } else {
                $errorMessage = "Error adding item: " . $conn->error;
            }
            $stmt->close();
        } else {
            $errorMessage = "Error uploading image. Ensure the 'uploads/' folder exists and has write permissions.";
        }
    }
}

// --- FETCH ALL PRODUCTS ---
$products_result = $conn->query("SELECT * FROM products ORDER BY id DESC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Manage Products - Cafe Emmanuel</title>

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

    /* --- Alerts --- */
    .alert {
        padding: 15px;
        border-radius: 12px;
        margin-bottom: 25px;
        font-weight: 500;
        display: flex;
        align-items: center;
        gap: 10px;
    }
    .alert-success { background-color: #e8f5e9; color: var(--green-accent); border: 1px solid #c8e6c9; }
    .alert-error { background-color: #ffebee; color: var(--red-accent); border: 1px solid #ffcdd2; }

    /* --- Table Card --- */
    .table-card {
        background: var(--card-bg);
        padding: 25px;
        border-radius: 16px;
        box-shadow: 0 10px 30px rgba(0,0,0,0.05);
        border: 1px solid var(--border-color);
    }
    
    .table-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 20px;
    }

    .search-input { position: relative; }
    .search-input i { position: absolute; left: 15px; top: 50%; transform: translateY(-50%); color: #999; }
    .search-input input {
        padding: 10px 15px 10px 40px;
        border: 1px solid var(--border-color);
        border-radius: 30px;
        width: 300px;
        outline: none;
        font-family: var(--font-body);
        font-size: 0.9rem;
        background-color: var(--bg-light);
    }
    
    .btn-add {
        background-color: var(--primary-color);
        color: white;
        padding: 10px 20px;
        border-radius: 30px;
        text-decoration: none;
        font-weight: 600;
        font-size: 0.9rem;
        border: none;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        transition: background 0.3s;
    }
    .btn-add:hover { background-color: var(--primary-dark); }

    .products-table { width: 100%; border-collapse: collapse; }
    .products-table th {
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
    .products-table td {
        padding: 15px;
        border-bottom: 1px solid var(--border-color);
        font-size: 0.95rem;
        color: var(--text-color);
        vertical-align: middle;
    }
    .products-table tr:hover { background-color: #fcfcfc; }
    
    .product-img { width: 50px; height: 50px; object-fit: cover; border-radius: 8px; border: 1px solid #eee; }
    
    .actions { display: flex; gap: 10px; }
    .btn-icon { 
        width: 32px; height: 32px; border-radius: 8px; 
        display: flex; align-items: center; justify-content: center;
        border: 1px solid transparent; background: transparent; cursor: pointer;
        transition: all 0.2s; color: #777; font-size: 1rem;
    }
    .btn-icon:hover { background-color: #f5f5f5; color: var(--text-color); border-color: #ddd; }
    .btn-icon.edit:hover { color: var(--primary-color); background-color: rgba(185, 90, 75, 0.1); border-color: rgba(185, 90, 75, 0.2); }
    .btn-icon.delete:hover { color: var(--red-accent); background-color: #ffebee; border-color: #ffcdd2; }

    /* --- Modal --- */
    .modal { display: none; position: fixed; z-index: 1001; left: 0; top: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.5); align-items: center; justify-content: center; backdrop-filter: blur(3px); }
    .modal-content { background-color: #fff; padding: 30px; border-radius: 16px; width: 90%; max-width: 600px; position: relative; box-shadow: 0 15px 40px rgba(0,0,0,0.15); animation: slideUp 0.3s ease; }
    .modal-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; padding-bottom: 15px; border-bottom: 1px solid var(--border-color); }
    .modal-header h2 { margin: 0; font-family: var(--font-heading); color: var(--secondary-color); font-size: 1.5rem; }
    .close-btn { font-size: 1.5rem; color: #aaa; cursor: pointer; transition: color 0.2s; }
    .close-btn:hover { color: var(--primary-color); }

    .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
    .form-group { margin-bottom: 15px; }
    .form-group label { display: block; font-weight: 600; margin-bottom: 8px; font-size: 0.9rem; color: var(--text-color); }
    .form-group input, .form-group select { width: 100%; padding: 10px 12px; border-radius: 8px; border: 1px solid #ccc; font-size: 0.95rem; font-family: var(--font-body); outline: none; }
    .form-group input:focus, .form-group select:focus { border-color: var(--primary-color); }
    .form-group.full-width { grid-column: 1 / -1; }
    
    .modal-footer { margin-top: 25px; text-align: right; }
    .btn-save { background-color: var(--primary-color); color: white; padding: 12px 24px; border-radius: 8px; border: none; font-weight: 600; cursor: pointer; transition: background 0.3s; }
    .btn-save:hover { background-color: var(--primary-dark); }

    @keyframes slideUp { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
</style>
</head>
<body>
<div class="admin-container">
    
    <?php include 'admin_sidebar.php'; ?>

    <main class="main-content">
        <header class="main-header">
            <h1>Manage Products</h1>
            <div class="header-icons">
                <i class="fas fa-envelope"></i>
                <i class="fas fa-bell"></i>
                <img src="logo.png" alt="Admin Profile">
            </div>
        </header>

        <?php if($successMessage): ?>
            <div class="alert alert-success"><i class="fas fa-check-circle"></i> <?php echo $successMessage; ?></div>
        <?php endif; ?>
        <?php if($errorMessage): ?>
            <div class="alert alert-error"><i class="fas fa-exclamation-circle"></i> <?php echo $errorMessage; ?></div>
        <?php endif; ?>

        <div class="table-card">
            <div class="table-header">
                <div class="search-input">
                    <i class="fas fa-search"></i>
                    <input type="text" id="product-search" placeholder="Search products...">
                </div>
                <button id="showAddFormBtn" class="btn-add"><i class="fas fa-plus"></i> Add New Item</button>
            </div>
            <div class="table-responsive">
                <table class="products-table">
                    <thead>
                        <tr>
                            <th>Image</th>
                            <th>Item Name</th>
                            <th>Category</th>
                            <th>Price</th>
                            <th>Stock</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php 
                    if ($products_result && $products_result->num_rows > 0) {
                        while ($row = $products_result->fetch_assoc()): 
                    ?>
                        <tr data-name="<?php echo strtolower(htmlspecialchars($row['name'])); ?>">
                            <td><img src="<?php echo htmlspecialchars($row['image']); ?>" alt="Product" class="product-img" onerror="this.src='https://via.placeholder.com/50'"></td>
                            <td><strong><?php echo htmlspecialchars($row['name']); ?></strong></td>
                            <td><?php echo htmlspecialchars(ucfirst($row['category'])); ?></td>
                            <td>₱<?php echo number_format($row['price'], 2); ?></td>
                            <td><?php echo $row['stock']; ?></td>
                            <td>
                                <div class="actions">
                                    <button class="btn-icon edit edit-btn" title="Edit"
                                        data-id="<?php echo $row['id']; ?>" 
                                        data-name="<?php echo htmlspecialchars($row['name']); ?>"
                                        data-price="<?php echo $row['price']; ?>" 
                                        data-stock="<?php echo $row['stock']; ?>"
                                        data-category="<?php echo htmlspecialchars($row['category']); ?>">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <a href="practiceaddproduct.php?delete=<?php echo $row['id']; ?>" class="btn-icon delete" title="Delete" onclick="return confirm('Move this item to the Recycle Bin?')">
                                        <i class="fas fa-trash-alt"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    <?php 
                        endwhile; 
                    } else {
                        echo "<tr><td colspan='6' style='text-align:center; padding:20px;'>No products found.</td></tr>";
                    }
                    ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
</div>

<div id="productModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2 id="modalTitle">Add New Item</h2>
            <span class="close-btn">&times;</span>
        </div>
        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="product_id" id="product-id">
            <div class="form-grid">
                <div class="form-group">
                    <label>Item Name</label>
                    <input type="text" name="name" id="product-name" required placeholder="e.g., Cappuccino">
                </div>
                <div class="form-group">
                    <label>Category</label>
                    <select name="category" id="product-category" required>
                        <option value="">-- Select --</option>
                        <option value="coffee">Coffee</option>
                        <option value="burger">Burger</option>
                        <option value="pizza">Pizza</option>
                        <option value="pasta">Pasta</option>
                        <option value="dessert">Dessert</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Price (₱)</label>
                    <input type="number" name="price" id="product-price" step="0.01" min="1" required placeholder="0.00">
                </div>
                <div class="form-group">
                    <label>Stock Quantity</label>
                    <input type="number" name="stock" id="product-stock" min="0" required placeholder="0">
                </div>
                <div class="form-group full-width">
                    <label>Item Image</label>
                    <input type="file" name="image" accept="image/*" style="border:none; padding-left:0;">
                </div>
            </div>
            <div class="modal-footer">
                <button type="submit" class="btn-save">Save Item</button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener("DOMContentLoaded", function() {
    const modal = document.getElementById('productModal');
    const showAddBtn = document.getElementById('showAddFormBtn');
    const closeBtn = modal.querySelector('.close-btn');

    // Open Modal for Adding
    showAddBtn.onclick = function() {
        modal.querySelector('form').reset();
        document.getElementById('product-id').value = '';
        document.getElementById('modalTitle').textContent = 'Add New Item';
        modal.style.display = 'flex';
    }

    // Open Modal for Editing
    document.querySelectorAll('.edit-btn').forEach(button => {
        button.addEventListener('click', () => {
            document.getElementById('product-id').value = button.dataset.id;
            document.getElementById('product-name').value = button.dataset.name;
            document.getElementById('product-price').value = button.dataset.price;
            document.getElementById('product-stock').value = button.dataset.stock;
            document.getElementById('product-category').value = button.dataset.category;
            document.getElementById('modalTitle').textContent = 'Edit Item';
            modal.style.display = 'flex';
        });
    });

    // Close Modal
    closeBtn.onclick = () => { modal.style.display = 'none'; }
    window.onclick = (event) => {
        if (event.target == modal) { modal.style.display = 'none'; }
    }
    
    // Search Functionality
    const searchInput = document.getElementById('product-search');
    const tableRows = document.querySelectorAll('.products-table tbody tr');
    
    searchInput.addEventListener('keyup', () => {
        const searchTerm = searchInput.value.toLowerCase();
        tableRows.forEach(row => {
            const name = row.dataset.name;
            if(name) {
                row.style.display = name.includes(searchTerm) ? '' : 'none';
            }
        });
    });
});
</script>
</body>
</html>