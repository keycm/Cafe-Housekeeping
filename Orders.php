<?php
include 'session_check.php';
include 'db_connect.php';

if ($conn->connect_error) {
  die("Connection failed: " . $conn->connect_error);
}

$sql = "SELECT * FROM cart ORDER BY id DESC";
$result = $conn->query($sql);

function getInitials($name) {
    $words = explode(" ", $name);
    $initials = "";
    foreach ($words as $w) { if (!empty($w)) { $initials .= strtoupper($w[0]); } }
    return substr($initials, 0, 2);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>Orders - Cafe Emmanuel</title>

<link rel="stylesheet" href="CSS/admin.css"/>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Akaya+Telivigala&family=Archivo+Black&family=Archivo+Narrow:wght@400;700&family=Birthstone+Bounce:wght@500&family=Inknut+Antiqua:wght@600&family=Playfair+Display:wght@400;600;700&family=Lato:wght@300;400;700&display=swap" rel="stylesheet">
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>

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
        --blue-accent: #1565c0;
        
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
        border: 2px solid var(--primary-color);
        object-fit: cover;
    }

    /* --- Table Card --- */
    .table-card {
        background: var(--card-bg);
        padding: 25px;
        border-radius: 16px;
        box-shadow: 0 10px 30px rgba(0,0,0,0.05);
        border: 1px solid var(--border-color);
        overflow: hidden;
    }

    .orders-table {
        width: 100%;
        border-collapse: collapse;
        white-space: nowrap;
    }

    .orders-table th {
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

    .orders-table td {
        padding: 15px;
        border-bottom: 1px solid var(--border-color);
        font-size: 0.95rem;
        color: var(--text-color);
        vertical-align: middle;
    }

    .orders-table tr:hover {
        background-color: #fcfcfc;
    }

    /* --- Customer Cell --- */
    .customer-cell { display: flex; align-items: center; gap: 12px; }
    .avatar { 
        width: 40px; height: 40px; border-radius: 50%; 
        background-color: rgba(185, 90, 75, 0.1); color: var(--primary-color);
        display: flex; align-items: center; justify-content: center; 
        font-weight: 700; font-size: 0.9rem;
    }
    
    /* --- Item Tags --- */
    .item-tags { white-space: normal; max-width: 300px; }
    .item-tag { 
        display: inline-block; 
        font-size: 0.9rem; 
        color: #555;
        margin-right: 5px;
    }
    .item-tag strong { color: var(--secondary-color); }
    .item-price-tag { font-size: 0.8rem; color: #888; margin-left: 4px; }

    /* --- Status Pills (New Colors) --- */
    .status-pill { 
        padding: 6px 14px; border-radius: 30px; font-size: 0.75rem; font-weight: 700; 
        text-transform: uppercase; letter-spacing: 0.5px; display: inline-block;
    }
    .status-pending { background-color: #fff8e1; color: #f57c00; border: 1px solid #ffe0b2; }
    .status-confirmed, .status-processing { background-color: #e3f2fd; color: var(--blue-accent); border: 1px solid #bbdefb; }
    .status-out_for_delivery { background-color: #f3e5f5; color: #7b1fa2; border: 1px solid #e1bee7; }
    .status-delivered, .status-completed { background-color: #e8f5e9; color: var(--green-accent); border: 1px solid #c8e6c9; }
    .status-cancelled { background-color: #ffebee; color: var(--red-accent); border: 1px solid #ffcdd2; }

    /* --- Action Buttons --- */
    .action-icons { display: flex; gap: 8px; }
    .action-btn { 
        width: 32px; height: 32px; border-radius: 8px; border: 1px solid transparent;
        display: flex; align-items: center; justify-content: center;
        cursor: pointer; transition: all 0.2s; background: transparent; color: #777; font-size: 1rem;
    }
    .action-btn:hover { background-color: #f5f5f5; color: var(--text-color); border-color: #ddd; }
    
    /* Specific Action Colors on Hover */
    .action-btn.view:hover { color: var(--primary-color); background-color: rgba(185, 90, 75, 0.1); border-color: rgba(185, 90, 75, 0.2); }
    .action-btn.print:hover { color: #333; }
    .action-btn.pdf:hover { color: var(--red-accent); }
    
    .action-btn.accept:hover { background-color: #e3f2fd; color: var(--blue-accent); border-color: #bbdefb; }
    .action-btn.processing:hover { background-color: #fff3e0; color: var(--yellow-accent); border-color: #ffe0b2; }
    .action-btn.delivery:hover { background-color: #f3e5f5; color: #7b1fa2; border-color: #e1bee7; }
    .action-btn.complete:hover { background-color: #e8f5e9; color: var(--green-accent); border-color: #c8e6c9; }
    .action-btn.cancel:hover, .action-btn.delete:hover { background-color: #ffebee; color: var(--red-accent); border-color: #ffcdd2; }

    /* --- Modal Styles --- */
    .modal { display: none; position: fixed; z-index: 2000; left: 0; top: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.5); align-items: center; justify-content: center; backdrop-filter: blur(3px); }
    .modal-content { background-color: #ffffff; padding: 30px; border-radius: 16px; width: 90%; max-width: 500px; position: relative; box-shadow: 0 15px 40px rgba(0,0,0,0.15); animation: slideUp 0.3s ease; }
    
    .modal-header { display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid var(--border-color); padding-bottom: 15px; margin-bottom: 20px; }
    .modal-header h2 { font-family: var(--font-heading); margin: 0; font-size: 1.5rem; color: var(--secondary-color); }
    .close-btn { font-size: 1.5rem; color: #aaa; cursor: pointer; transition: color 0.2s; }
    .close-btn:hover { color: var(--primary-color); }
    
    .info-group { margin-bottom: 15px; }
    .info-group label { display: block; font-size: 0.8rem; font-weight: 700; color: #888; text-transform: uppercase; margin-bottom: 4px; letter-spacing: 0.5px; }
    .info-group p { margin: 0; font-size: 1rem; color: var(--text-color); font-weight: 500; }
    
    .modal-items-table { width: 100%; margin-top: 20px; border-top: 1px solid var(--border-color); border-collapse: collapse; }
    .modal-items-table th { text-align: left; padding: 10px 5px; font-size: 0.85rem; color: #666; font-weight: 600; border-bottom: 1px solid #eee; }
    .modal-items-table td { padding: 10px 5px; font-size: 0.95rem; border-bottom: 1px solid #f9f9f9; }
    .modal-items-table .total-row td { border-top: 2px solid var(--border-color); font-weight: 700; color: var(--primary-color); font-size: 1.1rem; padding-top: 15px; }

    /* Timeline in Modal */
    .status-timeline { margin-top: 15px; }
    .timeline-row { display: flex; align-items: center; margin-bottom: 8px; }
    .timeline-dot { width: 20px; height: 20px; border-radius: 50%; border: 2px solid #ddd; display: flex; align-items: center; justify-content: center; margin-right: 12px; color: transparent; font-size: 10px; background: #fff; }
    .timeline-dot.done { background: var(--primary-color); border-color: var(--primary-color); color: #fff; }
    .timeline-line { width: 2px; height: 16px; background: #ddd; margin-left: 9px; margin-bottom: 4px; margin-top: -4px; }
    .timeline-text { font-size: 0.9rem; color: #666; }
    
    @keyframes slideUp { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }
</style>
</head>
<body>
<div class="admin-container">
  
  <?php include 'admin_sidebar.php'; ?>

  <main class="main-content">
    <header class="main-header">
        <h1>Orders</h1>
        <div class="header-icons">
            <i class="fas fa-envelope"></i>
            <i class="fas fa-bell"></i>
            <img src="logo.png" alt="Admin Profile">
        </div>
    </header>

    <div class="table-card">
        <div style="overflow-x: auto;">
            <table class="orders-table">
              <thead>
                <tr>
                  <th>Order ID</th> 
                  <th>Customer</th> 
                  <th>Contact</th>
                  <th>Items Ordered</th> 
                  <th>Total</th> 
                  <th>Status</th> 
                  <th>Actions</th>
                </tr>
              </thead>
              <tbody>
                <?php while ($row = $result->fetch_assoc()) : ?>
                  <?php
                    $cart_items = json_decode($row['cart'], true);
                    $status_raw = $row['status'] ?? 'Pending';
                    $status_class = strtolower(str_replace(' ', '_', $status_raw));
                    $row_data = htmlspecialchars(json_encode($row), ENT_QUOTES, 'UTF-8');
                  ?>
                  <tr>
                    <td>
                        <span style="font-weight:700; color:var(--primary-color);">#<?php echo str_pad($row['id'], 4, '0', STR_PAD_LEFT); ?></span><br>
                        <small style="color:#999;"><?php echo date("M d, h:i A", strtotime($row['created_at'])); ?></small>
                    </td>
                    <td>
                        <div class="customer-cell">
                            <div class="avatar"><?php echo getInitials($row['fullname']); ?></div>
                            <span style="font-weight:600;"><?php echo htmlspecialchars($row['fullname']); ?></span>
                        </div>
                    </td>
                    <td><?php echo htmlspecialchars($row['contact']); ?></td>
                    <td class="item-tags">
                        <?php
                            if ($cart_items && is_array($cart_items)) {
                                foreach ($cart_items as $item) {
                                    echo '<div class="item-tag"><strong>' . ($item['quantity'] ?? 1) . 'x</strong> ' . htmlspecialchars($item['name'] ?? 'N/A') . '</div>';
                                }
                            }
                        ?>
                    </td>
                    <td><strong>₱<?php echo number_format($row['total'], 2); ?></strong></td>
                    <td>
                        <div class="status-pill status-<?php echo $status_class; ?>"><?php echo htmlspecialchars($status_raw); ?></div>
                    </td>
                    <td>
                      <div class="action-icons">
                        <button class="action-btn view view-btn" title="View Details" data-order='<?php echo $row_data; ?>'><i class="fas fa-eye"></i></button>
                        <button class="action-btn print" title="Print Receipt" data-order='<?php echo $row_data; ?>' onclick="printReceipt(this)"><i class="fas fa-print"></i></button>
                        <button class="action-btn pdf" title="Download PDF" data-order='<?php echo $row_data; ?>' onclick="downloadPDF(this)"><i class="fas fa-file-pdf"></i></button>
                        
                        <?php if ($status_class === 'pending') : ?>
                            <form method="POST" action="update_order.php" onsubmit="return confirm('Confirm this order?');">
                                <input type="hidden" name="id" value="<?php echo $row['id']; ?>">
                                <input type="hidden" name="action" value="accept">
                                <button type="submit" class="action-btn accept" title="Confirm Order"><i class="fas fa-check"></i></button>
                            </form>
                            <form method="POST" action="update_order.php" onsubmit="return confirm('Cancel this order? This will restock items.');">
                                <input type="hidden" name="id" value="<?php echo $row['id']; ?>">
                                <input type="hidden" name="action" value="cancel">
                                <button type="submit" class="action-btn cancel" title="Cancel Order"><i class="fas fa-times"></i></button>
                            </form>
                        <?php elseif ($status_class === 'confirmed') : ?>
                            <form method="POST" action="update_order.php" onsubmit="return confirm('Mark as food preparing?');">
                                <input type="hidden" name="id" value="<?php echo $row['id']; ?>">
                                <input type="hidden" name="action" value="processing">
                                <button type="submit" class="action-btn processing" title="Prepare Order"><i class="fas fa-utensils"></i></button>
                            </form>
                        <?php elseif ($status_class === 'processing') : ?>
                            <form method="POST" action="update_order.php" onsubmit="return confirm('Mark this order as out for delivery?');">
                                <input type="hidden" name="id" value="<?php echo $row['id']; ?>">
                                <input type="hidden" name="action" value="out_for_delivery">
                                <button type="submit" class="action-btn delivery" title="Out for Delivery"><i class="fas fa-motorcycle"></i></button>
                            </form>
                        <?php elseif ($status_class === 'out_for_delivery') : ?>
                            <form method="POST" action="update_order.php" onsubmit="return confirm('Mark this order as delivered?');">
                                <input type="hidden" name="id" value="<?php echo $row['id']; ?>">
                                <input type="hidden" name="action" value="completed">
                                <button type="submit" class="action-btn complete" title="Mark as Delivered"><i class="fas fa-check-double"></i></button>
                            </form>
                        <?php endif; ?>

                        <form method="POST" action="update_order.php" onsubmit="return confirm('Move this order to the recycle bin?');">
                            <input type="hidden" name="id" value="<?php echo $row['id']; ?>">
                            <input type="hidden" name="action" value="delete">
                            <button type="submit" class="action-btn delete" title="Delete Order"><i class="fas fa-trash-alt"></i></button>
                        </form>
                      </div>
                    </td>
                  </tr>
                <?php endwhile; ?>
              </tbody>
            </table>
        </div>
    </div>
  </main>
</div>

<div id="orderDetailsModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2 id="modalOrderId">Order Details</h2>
            <span class="close-btn">&times;</span>
        </div>
        <div class="modal-body">
            <div class="info-group">
                <label>Customer</label>
                <p id="modalCustomerName"></p>
            </div>
            <div class="info-group">
                <label>Contact</label>
                <p id="modalCustomerContact"></p>
            </div>
            <div class="info-group">
                <label>Delivery Address</label>
                <p id="modalCustomerAddress"></p>
            </div>

            <div class="info-group">
                <label>Order Status</label>
                <div id="modalStatusTimeline" class="status-timeline"></div>
            </div>

            <table class="modal-items-table">
                <thead><tr><th>Item</th><th style="text-align:right">Qty</th><th style="text-align:right">Price</th><th style="text-align:right">Total</th></tr></thead>
                <tbody id="modalItemsTbody"></tbody>
                <tfoot>
                    <tr class="total-row">
                        <td colspan="3">Grand Total</td>
                        <td id="modalGrandTotal" style="text-align:right"></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>

<script>
document.addEventListener("DOMContentLoaded", function() {
    const modal = document.getElementById('orderDetailsModal');
    const closeBtn = modal.querySelector('.close-btn');
    const viewBtns = document.querySelectorAll('.view-btn');

    function renderStatusTimeline(container, status) {
        const normalized = (status || '').toLowerCase();
        const steps = [
            { key: 'placed', label: 'Order Placed' },
            { key: 'pending', label: 'Pending' },
            { key: 'confirmed', label: 'Confirmed' },
            { key: 'processing', label: 'Processing' },
            { key: 'delivered', label: 'Delivered' }
        ];

        let currentIndex = 0;
        if (normalized === 'pending') currentIndex = 1;
        else if (normalized === 'confirmed') currentIndex = 2;
        else if (normalized === 'processing') currentIndex = 3;
        else if (normalized === 'out for delivery' || normalized === 'out_for_delivery') currentIndex = 3; 
        else if (normalized === 'delivered' || normalized === 'completed') currentIndex = 4;

        let html = '';
        steps.forEach((step, idx) => {
            const done = idx <= currentIndex;
            html += `
                <div class="timeline-row">
                    <div class="timeline-dot ${done ? 'done' : ''}">
                        ${done ? '<i class="fas fa-check"></i>' : ''}
                    </div>
                    <div class="timeline-text" style="font-weight:${done ? 'bold' : 'normal'}">
                        ${step.label}
                    </div>
                </div>`;
            if (idx < steps.length - 1) {
                html += '<div class="timeline-line"></div>';
            }
        });

        container.innerHTML = html;
    }

    viewBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            const orderData = JSON.parse(this.getAttribute('data-order'));
            const cartItems = JSON.parse(orderData.cart);
            
            document.getElementById('modalOrderId').innerText = `Order #${String(orderData.id).padStart(4, '0')}`;
            document.getElementById('modalCustomerName').innerText = orderData.fullname;
            document.getElementById('modalCustomerContact').innerText = orderData.contact;
            document.getElementById('modalCustomerAddress').innerText = orderData.address;

            // Render status timeline
            const timelineContainer = document.getElementById('modalStatusTimeline');
            renderStatusTimeline(timelineContainer, orderData.status || 'pending');

            const itemsTbody = document.getElementById('modalItemsTbody');
            itemsTbody.innerHTML = ''; // Clear previous items
            cartItems.forEach(item => {
                const itemTotal = (item.price || 0) * (item.quantity || 0);
                const row = `
                    <tr>
                        <td>${item.name}</td>
                        <td style="text-align:right">${item.quantity}</td>
                        <td style="text-align:right">₱${Number(item.price).toFixed(2)}</td>
                        <td style="text-align:right">₱${itemTotal.toFixed(2)}</td>
                    </tr>`;
                itemsTbody.innerHTML += row;
            });

            document.getElementById('modalGrandTotal').innerText = `₱${Number(orderData.total).toFixed(2)}`;
            
            modal.style.display = 'flex';
        });
    });

    closeBtn.onclick = () => modal.style.display = 'none';
    window.onclick = (event) => {
        if (event.target == modal) {
            modal.style.display = 'none';
        }
    }
});

function printReceipt(btn) {
    const orderData = JSON.parse(btn.getAttribute('data-order'));
    const items = JSON.parse(orderData.cart || '[]');
    const orderDate = new Date(orderData.created_at.replace(' ', 'T'));
    const dateStr = orderDate.toLocaleDateString('en-US', {weekday:'long', year:'numeric', month:'long', day:'numeric'});
    
    let html = `<html><head><title>Receipt #${orderData.id}</title>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Courier+Prime:wght@400;700&display=swap');
        body{font-family:'Courier Prime',Courier,monospace; padding:40px; max-width:400px; margin:auto; background:#fff; color:#333; font-size:13px; line-height:1.4;}
        .receipt{background:#f9f9f9; padding:30px; box-shadow:0 0 20px rgba(0,0,0,0.1);}
        .header{text-align:center; margin-bottom:20px;}
        .brand{font-size:28px; font-weight:700; letter-spacing:2px; margin-bottom:5px;}
        .divider{border-top:1px dashed #999; margin:15px 0;}
        .order-info{margin-bottom:15px; font-size:12px;}
        .customer-box{background:#fff; padding:10px; margin:15px 0; border:1px dashed #ccc;}
        .items-header{display:flex; justify-content:space-between; font-weight:700; font-size:11px; text-transform:uppercase; margin-bottom:8px; padding-bottom:5px; border-bottom:1px dashed #999;}
        .item-row{display:flex; justify-content:space-between; margin-bottom:8px; font-size:12px;}
        .summary{margin-top:15px; padding-top:15px; border-top:1px dashed #999;}
        .total-row{display:flex; justify-content:space-between; font-size:16px; font-weight:700; margin-top:10px; padding-top:10px; border-top:2px solid #333;}
    </style></head><body>
    <div class="receipt">
        <div class="header"><div class="brand">CAFE EMMANUEL</div></div>
        <div class="divider"></div>
        <div class="order-info">
            <div>ORDER #${String(orderData.id).padStart(4,'0')} FOR ${(orderData.fullname||'').toUpperCase()}</div>
            <div>${dateStr.toUpperCase()}</div>
        </div>
        <div class="divider"></div>
        <div class="customer-box">
            <div><strong>${orderData.fullname || 'N/A'}</strong></div>
            <div>${orderData.contact || 'N/A'}</div>
            <div>${orderData.address || 'N/A'}</div>
        </div>
        <div class="items-header">
            <div style="width:30px;">Qty</div>
            <div style="flex:1;">Item</div>
            <div style="width:60px; text-align:right;">Amt</div>
        </div>`;
    
    let total = 0;
    items.forEach((it, idx) => {
        const qty = Number(it.quantity||1);
        const price = Number(it.price||0);
        const line = qty * price;
        total += line;
        html += `<div class="item-row">
                    <div style="width:30px;">${String(idx+1).padStart(2,'0')}</div>
                    <div style="flex:1;">
                        <div style="font-weight:700;">${(it.name||'').toUpperCase()}</div>
                        <div style="color:#666; font-size:11px;">₱${price.toFixed(2)} each</div>
                    </div>
                    <div style="width:60px; text-align:right; font-weight:700;">₱${line.toFixed(0)}</div>
                </div>`;
    });
    
    html += `<div class="divider"></div>
            <div class="summary">
                <div class="total-row"><span>TOTAL:</span><span>₱${Number(orderData.total||total).toFixed(0)}</span></div>
            </div>
            <div style="text-align:center; margin-top:20px; padding-top:15px; border-top:1px dashed #999; font-size:11px;">
                <div style="margin-bottom:5px;">THANK YOU FOR VISITING!</div>
            </div>
        </div>
    </body></html>`;
    
    const win = window.open('','','width=500,height=700');
    win.document.write(html);
    win.document.close();
    win.print();
}

function downloadPDF(btn) {
    const orderData = JSON.parse(btn.getAttribute('data-order'));
    const { jsPDF } = window.jspdf;
    const doc = new jsPDF();
    const items = JSON.parse(orderData.cart || '[]');
    
    const darkGray = [51, 51, 51];
    const medGray = [102, 102, 102];
    
    doc.setFillColor(249, 249, 249);
    doc.rect(0, 0, 210, 297, 'F');
    
    let yPos = 35;
    
    doc.setFont('courier', 'bold');
    doc.setFontSize(22);
    doc.setTextColor(...darkGray);
    doc.text('CAFE EMMANUEL', 105, yPos, { align: 'center' });
    yPos += 10;
    
    doc.setLineDash([2, 2]);
    doc.setDrawColor(153, 153, 153);
    doc.line(35, yPos, 175, yPos);
    yPos += 8;
    doc.setLineDash([]);
    
    doc.setFont('courier', 'normal');
    doc.setFontSize(9);
    const orderDate = new Date(orderData.created_at.replace(' ', 'T'));
    const dateStr = orderDate.toLocaleDateString('en-US', {weekday:'long', year:'numeric', month:'long', day:'numeric'}).toUpperCase();
    doc.text(`ORDER #${String(orderData.id).padStart(4, '0')} FOR ${(orderData.fullname || 'CUSTOMER').toUpperCase()}`, 105, yPos, { align: 'center' });
    yPos += 5;
    doc.text(dateStr, 105, yPos, { align: 'center' });
    yPos += 10;
    
    doc.setFillColor(249, 249, 249);
    doc.rect(35, yPos, 140, 18, 'F');
    yPos += 5;
    doc.setFontSize(7);
    doc.setTextColor(...medGray);
    doc.text('CUSTOMER DETAILS', 40, yPos);
    yPos += 4;
    doc.setFontSize(9);
    doc.setTextColor(...darkGray);
    doc.text(orderData.fullname || 'N/A', 40, yPos);
    yPos += 4;
    doc.text(orderData.contact || 'N/A', 40, yPos);
    yPos += 4;
    doc.text((orderData.address || 'N/A').substring(0, 50), 40, yPos);
    yPos += 10;
    
    doc.setFont('courier', 'bold');
    doc.setFontSize(8);
    doc.text('QTY', 40, yPos);
    doc.text('ITEM', 55, yPos);
    doc.text('AMT', 170, yPos, { align: 'right' });
    yPos += 6;
    
    doc.setFont('courier', 'normal');
    doc.setFontSize(9);
    let total = 0;
    
    items.forEach((it, idx) => {
        const qty = Number(it.quantity || 1);
        const price = Number(it.price || 0);
        const line = qty * price;
        total += line;
        
        doc.text(String(idx + 1).padStart(2, '0'), 40, yPos);
        doc.setFont('courier', 'bold');
        doc.text((it.name || 'N/A').toUpperCase().substring(0, 30), 55, yPos);
        doc.text(`${Math.round(line)}`, 170, yPos, { align: 'right' });
        yPos += 4;
        doc.setFont('courier', 'normal');
        doc.setFontSize(8);
        doc.setTextColor(...medGray);
        doc.text(`₱${price.toFixed(2)} each`, 55, yPos);
        yPos += 6;
        doc.setFontSize(9);
        doc.setTextColor(...darkGray);
    });
    
    yPos += 5;
    doc.setFont('courier', 'bold');
    doc.setFontSize(12);
    doc.text('TOTAL:', 40, yPos);
    doc.text(`₱${Math.round(Number(orderData.total || total))}`, 170, yPos, { align: 'right' });
    
    doc.save(`CafeEmmanuel_Receipt_${orderData.id}.pdf`);
}
</script>
</body>
</html>
<?php $conn->close(); ?>