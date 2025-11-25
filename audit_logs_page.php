<?php
include 'session_check.php';
require_once 'audit_log.php';

// Only super_admin can view audit logs
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'super_admin') {
    header("Location: dashboard.php");
    exit();
}

include 'db_connect.php';
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Get filter parameters
$filter_action = $_GET['action_filter'] ?? ''; // Use non-null default
$limit = 100;

// Get audit logs
$logs = getAuditLogs($conn, $limit, null, $filter_action === '' ? null : $filter_action);

// Get all unique actions from the DB for the filter dropdown
$actions_result = $conn->query("SELECT DISTINCT action FROM audit_logs ORDER BY action ASC");
$available_actions = [];
if ($actions_result) {
    while ($row = $actions_result->fetch_assoc()) {
        $available_actions[] = $row['action'];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Audit Logs - Cafe Emmanuel</title>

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
        --blue-accent: #1565c0;
        --yellow-accent: #f9a825;
        --purple-accent: #6a1b9a;
        --orange-accent: #ef6c00;
        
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

    /* --- Filter Section --- */
    .filters-card {
        background: var(--card-bg);
        padding: 20px;
        border-radius: 16px;
        box-shadow: 0 10px 30px rgba(0,0,0,0.05);
        border: 1px solid var(--border-color);
        margin-bottom: 25px;
        display: flex;
        align-items: center;
        gap: 15px;
    }
    
    .filters-card label {
        font-weight: 600;
        color: var(--secondary-color);
        font-size: 0.95rem;
    }
    
    .filters-card select {
        padding: 10px 15px;
        border: 1px solid var(--border-color);
        border-radius: 8px;
        font-family: var(--font-body);
        font-size: 0.9rem;
        color: var(--text-color);
        background-color: var(--bg-light);
        outline: none;
        min-width: 200px;
        cursor: pointer;
        transition: border-color 0.3s;
    }
    .filters-card select:focus {
        border-color: var(--primary-color);
    }

    /* --- Table Card --- */
    .table-card {
        background: var(--card-bg);
        padding: 25px;
        border-radius: 16px;
        box-shadow: 0 10px 30px rgba(0,0,0,0.05);
        border: 1px solid var(--border-color);
        overflow-x: auto;
    }

    .logs-table {
        width: 100%;
        border-collapse: collapse;
    }

    .logs-table th {
        text-align: left;
        padding: 15px;
        font-weight: 700;
        font-size: 0.85rem;
        color: #666;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        border-bottom: 2px solid var(--border-color);
        background-color: #fafafa;
        font-family: var(--font-body);
    }

    .logs-table td {
        padding: 15px;
        border-bottom: 1px solid var(--border-color);
        font-size: 0.95rem;
        color: var(--text-color);
        vertical-align: top;
    }

    .logs-table tr:hover {
        background-color: #fcfcfc;
    }

    .time-cell {
        color: #888;
        font-size: 0.85rem;
        white-space: nowrap;
    }
    
    .admin-cell {
        font-weight: 600;
        color: var(--secondary-color);
    }
    
    .description-cell {
        color: #555;
        line-height: 1.5;
        max-width: 500px;
    }

    /* --- Action Badges --- */
    .action-badge {
        padding: 5px 12px;
        border-radius: 30px;
        font-weight: 600;
        font-size: 0.8rem;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        text-transform: capitalize;
        white-space: nowrap;
    }
    
    .action-badge.create { background-color: #e8f5e9; color: #2e7d32; border: 1px solid #c8e6c9; }
    .action-badge.update { background-color: #e3f2fd; color: #1565c0; border: 1px solid #bbdefb; }
    .action-badge.delete { background-color: #ffebee; color: #c62828; border: 1px solid #ffcdd2; }
    .action-badge.restore { background-color: #fff3e0; color: var(--orange-accent); border: 1px solid #ffe0b2; }
    .action-badge.role { background-color: #f3e5f5; color: var(--purple-accent); border: 1px solid #e1bee7; }
    .action-badge.order { background-color: #e8f0fe; color: var(--primary-color); border: 1px solid #e8eaf6; }
    .action-badge.login { background-color: #e0f2f1; color: #00695c; border: 1px solid #b2dfdb; }
    .action-badge.stock { background-color: #fce4ec; color: #ad1457; border: 1px solid #f8bbd0; }
    .action-badge.inquiry { background-color: #e0f7fa; color: #006064; border: 1px solid #b2ebf2; }
    .action-badge.failed { background-color: #fdeeee; color: var(--red-accent); border: 1px solid #ffcdd2; }
    .action-badge.default { background-color: #f5f5f5; color: #616161; border: 1px solid #e0e0e0; }
    
    .action-badge i { font-size: 0.75rem; }

    /* --- Empty State --- */
    .empty-state {
        text-align: center;
        padding: 50px 20px;
        color: #999;
    }
    .empty-state i {
        font-size: 3rem;
        margin-bottom: 15px;
        opacity: 0.3;
        color: var(--border-color);
    }
</style>
</head>
<body>
<div class="admin-container">
    
    <?php include 'admin_sidebar.php'; ?>
    
    <main class="main-content">
        <header class="main-header">
            <h1>Audit Logs</h1>
            <div class="header-icons">
                <i class="fas fa-envelope"></i>
                <i class="fas fa-bell"></i>
                <img src="logo.png" alt="Admin Profile">
            </div>
        </header>
        
        <div class="filters-card">
            <label for="actionFilter"><i class="fas fa-filter"></i> Filter by Action:</label>
            <select id="actionFilter" onchange="filterByAction(this.value)">
                <option value="">All Actions</option>
                <?php foreach ($available_actions as $action): ?>
                    <option value="<?php echo htmlspecialchars($action); ?>" <?php echo $filter_action === $action ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars(str_replace('_', ' ', ucwords($action, '_'))); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        
        <div class="table-card">
            <table class="logs-table">
                <thead>
                    <tr>
                        <th>Date & Time</th>
                        <th>Admin</th>
                        <th>Action</th>
                        <th>Description</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($logs) > 0): ?>
                        <?php foreach ($logs as $log): ?>
                            <tr>
                                <td class="time-cell"><?php echo date('M d, Y • h:i A', strtotime($log['created_at'])); ?></td>
                                <td class="admin-cell"><?php echo htmlspecialchars($log['admin_name']); ?></td>
                                <td>
                                    <?php
                                    $action = $log['action'];
                                    $badge_class = 'default';
                                    $icon = 'fa-info-circle';
                                    
                                    if (strpos($action, 'create') !== false || strpos($action, 'created') !== false) {
                                        $badge_class = 'create'; $icon = 'fa-plus-circle';
                                    } elseif (strpos($action, 'update') !== false) {
                                        $badge_class = 'update'; $icon = 'fa-pen';
                                    } elseif (strpos($action, 'delete') !== false) {
                                        $badge_class = 'delete'; $icon = 'fa-trash';
                                    } elseif (strpos($action, 'restore') !== false) {
                                        $badge_class = 'restore'; $icon = 'fa-undo';
                                    } elseif (strpos($action, 'role') !== false) {
                                        $badge_class = 'role'; $icon = 'fa-user-shield';
                                    } elseif (strpos($action, 'order') !== false) {
                                        $badge_class = 'order'; $icon = 'fa-shopping-cart';
                                    } elseif (strpos($action, 'login') !== false) {
                                        $badge_class = 'login'; $icon = 'fa-key';
                                    } elseif (strpos($action, 'stock') !== false) {
                                        $badge_class = 'stock'; $icon = 'fa-boxes';
                                    } elseif (strpos($action, 'inquiry') !== false) {
                                        $badge_class = 'inquiry'; $icon = 'fa-envelope';
                                    } elseif (strpos($action, 'failed') !== false) {
                                        $badge_class = 'failed'; $icon = 'fa-exclamation-triangle';
                                    }
                                    
                                    $display_action = str_replace('_', ' ', $action);
                                    ?>
                                    <span class="action-badge <?php echo $badge_class; ?>">
                                        <i class="fas <?php echo $icon; ?>"></i>
                                        <?php echo $display_action; ?>
                                    </span>
                                </td>
                                <td class="description-cell"><?php echo htmlspecialchars($log['description']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="4">
                                <div class="empty-state">
                                    <i class="fas fa-clipboard-list"></i>
                                    <p>No audit logs found<?php echo $filter_action ? ' for this filter' : ''; ?>.</p>
                                </div>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </main>
</div>

<script>
function filterByAction(action) {
    const url = new URL(window.location.href);
    if (action) {
        url.searchParams.set('action_filter', action);
    } else {
        url.searchParams.delete('action_filter');
    }
    window.location.href = url.toString();
}
</script>
</body>
</html>
<?php $conn->close(); ?>