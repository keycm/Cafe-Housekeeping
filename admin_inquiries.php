<?php
include 'session_check.php';
include 'db_connect.php';
if ($conn->connect_error) { die("Connection failed: " . $conn->connect_error); }

// Handle actions (Mark as Read / Delete)
if (isset($_GET['action']) && isset($_GET['id'])) {
    $action = $_GET['action'];
    $id = intval($_GET['id']);
    if ($action == 'read') {
        $stmt = $conn->prepare("UPDATE inquiries SET status = 'Read' WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
    } elseif ($action == 'delete') {
        $stmt = $conn->prepare("DELETE FROM inquiries WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
    }
    header("Location: admin_inquiries.php");
    exit();
}

$inquiries_result = $conn->query("SELECT * FROM inquiries ORDER BY received_at DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Inquiries - Cafe Emmanuel</title>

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

    /* --- Inquiries List --- */
    .inquiries-list {
        display: flex;
        flex-direction: column;
        gap: 20px;
        max-width: 1000px;
    }

    .inquiry-card {
        background: var(--card-bg);
        border-radius: 12px;
        box-shadow: 0 4px 15px rgba(0,0,0,0.03);
        border: 1px solid var(--border-color);
        border-left: 5px solid transparent;
        transition: transform 0.2s, box-shadow 0.2s;
        overflow: hidden;
    }
    
    .inquiry-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 8px 25px rgba(0,0,0,0.06);
    }

    /* Status Borders */
    .inquiry-card.status-new { border-left-color: var(--primary-color); }
    .inquiry-card.status-read { border-left-color: var(--green-accent); }

    .inquiry-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        padding: 20px 25px;
        border-bottom: 1px solid var(--border-color);
        background-color: #fff;
    }

    .sender-info h3 {
        font-family: var(--font-heading);
        font-size: 1.2rem;
        color: var(--secondary-color);
        margin: 0 0 4px 0;
    }
    
    .sender-email {
        font-size: 0.9rem;
        color: #666;
        display: flex;
        align-items: center;
        gap: 6px;
    }
    .sender-email i { color: var(--primary-color); font-size: 0.8rem; }

    .inquiry-meta {
        text-align: right;
    }
    
    .inquiry-date {
        font-size: 0.85rem;
        color: #888;
        margin-bottom: 8px;
        display: block;
    }

    /* Status Badge */
    .status-badge {
        padding: 4px 12px;
        border-radius: 20px;
        font-size: 0.75rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        display: inline-block;
    }
    .badge-new { background-color: #fff3e0; color: #e65100; border: 1px solid #ffe0b2; }
    .badge-read { background-color: #e8f5e9; color: #2e7d32; border: 1px solid #c8e6c9; }

    .inquiry-body {
        padding: 20px 25px;
        color: var(--text-color);
        line-height: 1.6;
        font-size: 1rem;
        background-color: #fcfcfc;
    }

    .inquiry-actions {
        padding: 15px 25px;
        display: flex;
        gap: 12px;
        background-color: #fff;
        border-top: 1px solid var(--border-color);
        justify-content: flex-end;
    }

    .btn-action {
        padding: 8px 18px;
        border-radius: 6px;
        font-weight: 600;
        font-size: 0.85rem;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        transition: all 0.2s;
        border: 1px solid transparent;
        cursor: pointer;
    }

    .btn-read {
        background-color: white;
        color: var(--green-accent);
        border-color: var(--green-accent);
    }
    .btn-read:hover {
        background-color: var(--green-accent);
        color: white;
    }

    .btn-delete {
        background-color: white;
        color: var(--red-accent);
        border-color: var(--red-accent);
    }
    .btn-delete:hover {
        background-color: var(--red-accent);
        color: white;
    }

    .no-inquiries {
        background: var(--card-bg);
        padding: 50px;
        border-radius: 16px;
        text-align: center;
        color: #999;
        border: 1px solid var(--border-color);
    }
    .no-inquiries i {
        font-size: 3rem;
        margin-bottom: 15px;
        color: var(--border-color);
    }

</style>
</head>
<body>
<div class="admin-container">
  <?php include 'admin_sidebar.php'; ?>
  
  <main class="main-content">
    <header class="main-header">
        <h1>Customer Inquiries</h1>
        <div class="header-icons">
            <i class="fas fa-envelope"></i>
            <i class="fas fa-bell"></i>
            <img src="logo.png" alt="Admin Profile">
        </div>
    </header>

    <div class="inquiries-list">
        <?php if ($inquiries_result->num_rows > 0): ?>
            <?php while ($row = $inquiries_result->fetch_assoc()): ?>
                <?php 
                    $status = strtolower($row['status'] ?? 'new');
                    $isNew = ($status !== 'read');
                ?>
                <div class="inquiry-card <?php echo $isNew ? 'status-new' : 'status-read'; ?>">
                    <div class="inquiry-header">
                        <div class="sender-info">
                            <h3><?php echo htmlspecialchars($row['first_name'] . ' ' . $row['last_name']); ?></h3>
                            <div class="sender-email">
                                <i class="fas fa-envelope"></i> <?php echo htmlspecialchars($row['email']); ?>
                            </div>
                        </div>
                        <div class="inquiry-meta">
                            <span class="inquiry-date"><i class="far fa-clock"></i> <?php echo date("M d, Y • h:i A", strtotime($row['received_at'])); ?></span>
                            <span class="status-badge <?php echo $isNew ? 'badge-new' : 'badge-read'; ?>">
                                <?php echo $isNew ? 'New Message' : 'Read'; ?>
                            </span>
                        </div>
                    </div>
                    
                    <div class="inquiry-body">
                        <?php echo nl2br(htmlspecialchars($row['message'])); ?>
                    </div>
                    
                    <div class="inquiry-actions">
                        <?php if ($isNew): ?>
                            <a href="?action=read&id=<?php echo $row['id']; ?>" class="btn-action btn-read">
                                <i class="fas fa-check-circle"></i> Mark as Read
                            </a>
                        <?php endif; ?>
                        
                        <a href="?action=delete&id=<?php echo $row['id']; ?>" class="btn-action btn-delete" onclick="return confirm('Are you sure you want to delete this inquiry?')">
                            <i class="fas fa-trash-alt"></i> Delete
                        </a>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="no-inquiries">
                <i class="fas fa-inbox"></i>
                <p>You have no new inquiries.</p>
            </div>
        <?php endif; ?>
    </div>
  </main>
</div>
</body>
</html>