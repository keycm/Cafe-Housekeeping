<?php
include 'session_check.php';

// --- Database Connection ---
include 'db_connect.php';
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// --- Fetch Recent Customers ---
$customers_result = $conn->query("SELECT * FROM cart WHERE status = 'Delivered' ORDER BY created_at DESC LIMIT 5");
$customers_data = [];
while ($row = $customers_result->fetch_assoc()) {
    $customers_data[] = $row;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Sales Reports - Cafe Emmanuel</title>
  
  <link rel="stylesheet" href="CSS/admin.css"/>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Akaya+Telivigala&family=Archivo+Black&family=Archivo+Narrow:wght@400;700&family=Birthstone+Bounce:wght@500&family=Inknut+Antiqua:wght@600&family=Playfair+Display:wght@400;600;700&family=Lato:wght@300;400;700&display=swap" rel="stylesheet">
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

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

    /* --- Charts Grid --- */
    .charts-grid {
        display: grid;
        grid-template-columns: 2fr 1fr;
        gap: 25px;
        margin-bottom: 30px;
    }

    .chart-card, .table-card {
        background: var(--card-bg);
        padding: 30px;
        border-radius: 16px;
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
        font-size: 1.2rem;
        font-weight: 700;
        margin: 0;
        color: var(--secondary-color);
    }

    .date-dropdown {
        border: 1px solid var(--border-color);
        padding: 8px 15px;
        border-radius: 30px;
        font-family: var(--font-body);
        font-size: 0.9rem;
        color: var(--text-color);
        background: var(--bg-light);
        cursor: pointer;
        outline: none;
    }

    /* --- Table Styles --- */
    .customers-table {
        width: 100%;
        border-collapse: collapse;
    }

    .customers-table th {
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

    .customers-table td {
        padding: 15px;
        border-bottom: 1px solid var(--border-color);
        font-size: 0.95rem;
        color: var(--text-color);
        vertical-align: middle;
    }

    .customers-table tr:hover {
        background-color: #fcfcfc;
    }

    .customers-table tbody tr:last-child td {
        border-bottom: none;
    }

    .customer-name {
        font-weight: 600;
        color: var(--secondary-color);
    }

    .price-text {
        font-weight: 700;
        color: var(--primary-color);
    }

    @media (max-width: 992px) {
        .charts-grid {
            grid-template-columns: 1fr;
        }
    }
  </style>
</head>
<body>
  <div class="admin-container">
    
    <?php include 'admin_sidebar.php'; ?>

    <main class="main-content">
        <header class="main-header">
            <h1>Sales Reports</h1>
            <div class="header-icons">
                <i class="fas fa-envelope"></i>
                <i class="fas fa-bell"></i>
                <img src="logo.png" alt="Admin Profile">
            </div>
        </header>
        
        <div class="charts-grid">
            <div class="chart-card">
                <div class="card-header">
                    <h2>Revenue Overview</h2>
                </div>
                <div style="position: relative; height: 300px; width: 100%;">
                    <canvas id="sales-chart"></canvas>
                </div>
            </div>
            <div class="chart-card">
                <div class="card-header">
                    <h2>Top Selling Items</h2>
                </div>
                <div style="position: relative; height: 250px; width: 100%; display: flex; justify-content: center;">
                    <canvas id="sales-order-chart"></canvas>
                </div>
            </div>
        </div>

        <div class="table-card">
            <div class="card-header">
                <h2>Recent Delivered Orders</h2>
                <select class="date-dropdown">
                    <option>Last 30 Days</option>
                    <option>Last 6 Months</option>
                </select>
            </div>
            <div style="overflow-x: auto;">
                <table class="customers-table">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Address</th>
                            <th>Items Ordered</th>
                            <th>Total Bill</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($customers_data)): ?>
                            <?php foreach ($customers_data as $row): ?>
                                <tr>
                                    <td class="customer-name"><?php echo htmlspecialchars($row['fullname']); ?></td>
                                    <td><?php echo htmlspecialchars($row['address']); ?></td>
                                    <td>
                                        <?php
                                            $cart_items = json_decode($row['cart'], true);
                                            if ($cart_items) {
                                                $item_names = [];
                                                foreach($cart_items as $item) {
                                                    $item_names[] = ($item['quantity'] ?? 1) . ' x ' . ($item['name'] ?? 'Item');
                                                }
                                                echo implode(', ', $item_names);
                                            }
                                        ?>
                                    </td>
                                    <td class="price-text">₱<?php echo number_format($row['total'], 2); ?></td>
                                    <td><?php echo date("d M Y", strtotime($row['created_at'])); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" style="text-align: center; padding: 20px;">No recent customer data found.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
  </div>

<script>
  window.onload = function () {
    // --- Bar Chart (Revenue) ---
    fetch('get_sales_data.php')
      .then(response => response.json())
      .then(data => {
        const ctx1 = document.getElementById("sales-chart").getContext("2d");
        
        // Create gradient for bars
        let gradient = ctx1.createLinearGradient(0, 0, 0, 400);
        gradient.addColorStop(0, '#B95A4B'); // Primary Color
        gradient.addColorStop(1, 'rgba(185, 90, 75, 0.3)');

        new Chart(ctx1, { 
          type: "bar",
          data: { 
            labels: data.labels, 
            datasets: [
              { 
                label: "Revenue (₱)", 
                data: data.values, 
                backgroundColor: gradient,
                borderColor: '#B95A4B',
                borderWidth: 1,
                borderRadius: 5,
                barPercentage: 0.6,
                maxBarThickness: 50 // FIX: This prevents the bar from becoming huge when only 1 data point exists
              }
            ] 
          }, 
          options: { 
            responsive: true,
            maintainAspectRatio: false,
            plugins: { 
                legend: { display: false } 
            }, 
            scales: { 
                y: { 
                    beginAtZero: true,
                    grid: { color: '#f0f0f0' },
                    ticks: { font: { family: 'Lato' } }
                },
                x: { 
                    grid: { display: false },
                    ticks: { font: { family: 'Lato' } }
                } 
            } 
          } 
        });
      });

    // --- Doughnut Chart (Top Selling) ---
    fetch('get_top_selling.php')
      .then(response => response.json())
      .then(result => {
        if (result.success && result.data.length > 0) { 
          const labels = result.data.map(item => item.product_name);
          const data = result.data.map(item => item.total_sold);
          
          const ctx2 = document.getElementById("sales-order-chart").getContext("2d");
          new Chart(ctx2, { 
            type: "doughnut", 
            data: { 
              labels: labels, 
              datasets: [{ 
                data: data, 
                // Cafe Emmanuel Theme Palette
                backgroundColor: [
                    "#B95A4B", // Rust (Primary)
                    "#3C2A21", // Dark Brown (Secondary)
                    "#D68C45", // Gold/Orange
                    "#8D6E63", // Light Brown
                    "#A1887F"  // Taupe
                ],
                borderColor: '#FFFFFF',
                borderWidth: 2
              }] 
            }, 
            options: { 
              responsive: true, 
              maintainAspectRatio: false,
              plugins: { 
                  legend: { 
                      display: true, 
                      position: 'right',
                      labels: {
                          font: { family: 'Lato', size: 12 },
                          boxWidth: 15,
                          usePointStyle: true
                      }
                  } 
              },
              cutout: '65%'
            } 
          });
        } else {
            const ctx2 = document.getElementById("sales-order-chart").getContext("2d");
            ctx2.font = "14px 'Lato'";
            ctx2.fillStyle = "#74788d";
            ctx2.textAlign = "center";
            ctx2.fillText("No top-selling products found.", ctx2.canvas.width / 2, ctx2.canvas.height / 2);
        }
      });
  };
</script>
</body>
</html>