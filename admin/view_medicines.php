<?php
require '../config/db_connect.php';
session_start();

// Check if admin is logged in
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: ../login.php");
    exit();
}

// Check if this is actually an admin (not a nurse)
$is_nurse = isset($_SESSION['nurse_logged_in']) && $_SESSION['nurse_logged_in'] === true;
if ($is_nurse) {
    header("Location: ../nurse/medicines.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="../system_images/ckcm_logo.png" type="image/x-icon">
    <title>Admin | Medicine Inventory CKCM, Inc.</title>
    <link rel="stylesheet" href="../css/main.css?v=<?php echo time(); ?>">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>

<body>
    <?php include 'side_nav.php'; ?>

    <div class="main-content">
        <?php include 'header.php'; ?>

        <div class="content" style="overflow: auto; padding: 20px;">
            <div style="background: var(--color4); padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                <h1 style="color: var(--text-color); margin-bottom: 10px;">
                    <i class="fa-solid fa-pills"></i> Medicine Inventory Management
                </h1>
                <p style="color: var(--text-color2); margin-bottom: 0;">
                    <i class="fa-solid fa-info-circle"></i> Full control over medicine inventory. You can view, add, edit, and manage stock levels.
                </p>
            </div>

            <?php
            // Get filter values
            $search = isset($_GET['search']) ? $_GET['search'] : '';
            $stock_filter = isset($_GET['stock_filter']) ? $_GET['stock_filter'] : '';

            // Build query
            $query = "SELECT * FROM medicines_tbl WHERE 1=1";
            
            if ($search) {
                $search_term = mysqli_real_escape_string($conn, $search);
                $query .= " AND (medicine_name LIKE '%$search_term%' OR medicine_description LIKE '%$search_term%')";
            }
            
            if ($stock_filter == 'low') {
                $query .= " AND stocks <= 10";
            } elseif ($stock_filter == 'out') {
                $query .= " AND stocks = 0";
            }
            
            $query .= " ORDER BY medicine_name ASC";
            
            $medicines_result = mysqli_query($conn, $query);
            
            if (!$medicines_result) {
                die("Query failed: " . mysqli_error($conn));
            }
            
            $total_medicines = mysqli_num_rows($medicines_result);
            
            // Count low stock and out of stock
            $low_stock_count = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM medicines_tbl WHERE stocks <= 10 AND stocks > 0"));
            $out_of_stock_count = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM medicines_tbl WHERE stocks = 0"));
            ?>

            <!-- Statistics Cards -->
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; margin-bottom: 20px;">
                <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); padding: 20px; border-radius: 10px; color: white;">
                    <h3 style="margin: 0 0 10px 0; font-size: 1rem; opacity: 0.9;">Total Medicines</h3>
                    <p style="margin: 0; font-size: 2rem; font-weight: bold;">
                        <i class="fa-solid fa-pills"></i> <?php echo $total_medicines; ?>
                    </p>
                </div>
                
                <div style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%); padding: 20px; border-radius: 10px; color: white;">
                    <h3 style="margin: 0 0 10px 0; font-size: 1rem; opacity: 0.9;">Low Stock</h3>
                    <p style="margin: 0; font-size: 2rem; font-weight: bold;">
                        <i class="fa-solid fa-exclamation-triangle"></i> <?php echo $low_stock_count; ?>
                    </p>
                </div>
                
                <div style="background: linear-gradient(135deg, #fa709a 0%, #fee140 100%); padding: 20px; border-radius: 10px; color: white;">
                    <h3 style="margin: 0 0 10px 0; font-size: 1rem; opacity: 0.9;">Out of Stock</h3>
                    <p style="margin: 0; font-size: 2rem; font-weight: bold;">
                        <i class="fa-solid fa-times-circle"></i> <?php echo $out_of_stock_count; ?>
                    </p>
                </div>
            </div>

            <!-- Filters -->
            <div style="background: var(--color4); padding: 15px; border-radius: 8px; margin-bottom: 20px;">
                <form method="GET" style="display: flex; gap: 10px; flex-wrap: wrap; align-items: end;">
                    <div style="flex: 1; min-width: 250px;">
                        <label style="display: block; margin-bottom: 5px; color: var(--text-color); font-weight: bold;">
                            <i class="fa-solid fa-search"></i> Search Medicine
                        </label>
                        <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" 
                               placeholder="Medicine name or description..." 
                               style="width: 100%; padding: 8px; border-radius: 5px; border: 1px solid var(--border-color);">
                    </div>
                    
                    <div style="flex: 1; min-width: 150px;">
                        <label style="display: block; margin-bottom: 5px; color: var(--text-color); font-weight: bold;">
                            <i class="fa-solid fa-filter"></i> Stock Status
                        </label>
                        <select name="stock_filter" style="width: 100%; padding: 8px; border-radius: 5px; border: 1px solid var(--border-color);">
                            <option value="">All Stock Levels</option>
                            <option value="low" <?php echo ($stock_filter == 'low') ? 'selected' : ''; ?>>Low Stock (≤10)</option>
                            <option value="out" <?php echo ($stock_filter == 'out') ? 'selected' : ''; ?>>Out of Stock</option>
                        </select>
                    </div>
                    
                    <div>
                        <button type="submit" style="padding: 8px 20px; background: var(--color3); color: white; border: none; border-radius: 5px; cursor: pointer;">
                            <i class="fa-solid fa-filter"></i> Filter
                        </button>
                    </div>
                    
                    <div>
                        <a href="view_medicines.php" style="padding: 8px 20px; background: var(--color2); color: white; border: none; border-radius: 5px; text-decoration: none; display: inline-block;">
                            <i class="fa-solid fa-rotate-right"></i> Reset
                        </a>
                    </div>
                </form>
            </div>

            <!-- Results Count -->
            <div style="margin-bottom: 15px; color: var(--text-color);">
                <strong>Total Medicines:</strong> <?php echo $total_medicines; ?>
            </div>

            <!-- Medicines Table -->
            <div style="background: var(--color4); border-radius: 8px; overflow: hidden;">
                <table id="medicines-table" style="width: 100%; border-collapse: collapse;">
                    <thead>
                        <tr style="background: var(--color1); color: white;">
                            <th style="padding: 12px; text-align: left;">Image</th>
                            <th style="padding: 12px; text-align: left;">Medicine Name</th>
                            <th style="padding: 12px; text-align: left;">Description</th>
                            <th style="padding: 12px; text-align: center;">Stock Level</th>
                            <th style="padding: 12px; text-align: center;">Status</th>
                            <th style="padding: 12px; text-align: center;">Date Added</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($total_medicines > 0): ?>
                            <?php while ($medicine = mysqli_fetch_assoc($medicines_result)): ?>
                                <?php
                                // Determine stock status
                                $stock_status = '';
                                $stock_color = '';
                                if ($medicine['stocks'] == 0) {
                                    $stock_status = 'Out of Stock';
                                    $stock_color = '#dc3545';
                                } elseif ($medicine['stocks'] <= 10) {
                                    $stock_status = 'Low Stock';
                                    $stock_color = '#ffc107';
                                } else {
                                    $stock_status = 'In Stock';
                                    $stock_color = '#28a745';
                                }
                                ?>
                                <tr style="border-bottom: 1px solid var(--border-color);">
                                    <td style="padding: 10px;">
                                        <img src="../medicines_pic/<?php echo htmlspecialchars($medicine['medicine_pic']); ?>" 
                                             alt="Medicine" 
                                             style="width: 50px; height: 50px; object-fit: cover; border-radius: 5px;">
                                    </td>
                                    <td style="padding: 10px; color: var(--text-color); font-weight: bold;">
                                        <?php echo htmlspecialchars($medicine['medicine_name']); ?>
                                    </td>
                                    <td style="padding: 10px; color: var(--text-color);">
                                        <?php echo htmlspecialchars(substr($medicine['medicine_description'], 0, 80)) . (strlen($medicine['medicine_description']) > 80 ? '...' : ''); ?>
                                    </td>
                                    <td style="padding: 10px; text-align: center; color: var(--text-color); font-size: 1.2rem; font-weight: bold;">
                                        <?php echo $medicine['stocks']; ?>
                                    </td>
                                    <td style="padding: 10px; text-align: center;">
                                        <span style="padding: 5px 10px; background: <?php echo $stock_color; ?>; color: white; border-radius: 5px; font-size: 0.85rem; font-weight: bold;">
                                            <?php echo $stock_status; ?>
                                        </span>
                                    </td>
                                    <td style="padding: 10px; text-align: center; color: var(--text-color);">
                                        <?php echo date('M d, Y', strtotime($medicine['created_at'])); ?>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" style="padding: 40px; text-align: center; color: var(--text-color2);">
                                    <i class="fa-solid fa-inbox" style="font-size: 48px; opacity: 0.3; display: block; margin-bottom: 10px;"></i>
                                    No medicines found matching your criteria.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

        </div>
    </div>

    <script>
    function paginateTable(tableId, rowsPerPage) {
        const table = document.getElementById(tableId);
        if (!table) return;
        const tbody = table.querySelector('tbody');
        if (!tbody) return;
        const rows = Array.from(tbody.querySelectorAll('tr'));
        let currentPage = 1;
        const totalPages = Math.ceil(rows.length / rowsPerPage);

        function renderPage(page) {
            tbody.innerHTML = '';
            const start = (page - 1) * rowsPerPage;
            const end = start + rowsPerPage;
            rows.slice(start, end).forEach(row => tbody.appendChild(row));
            renderPagination(page);
        }
        
        function renderPagination(page) {
            let pagDiv = table.nextElementSibling;
            if (!pagDiv || !pagDiv.classList.contains('pagination')) {
                pagDiv = document.createElement('div');
                pagDiv.className = 'pagination';
                table.parentNode.insertBefore(pagDiv, table.nextSibling);
            }
            pagDiv.innerHTML = '';
            
            const prevBtn = document.createElement('button');
            prevBtn.innerHTML = '&#x25C0;'; // Left arrow
            prevBtn.className = 'prev-btn';
            prevBtn.disabled = page === 1;
            prevBtn.onclick = () => { if (page > 1) renderPage(page - 1); };
            pagDiv.appendChild(prevBtn);
            
            const nextBtn = document.createElement('button');
            nextBtn.innerHTML = '&#x25B6;'; // Right arrow
            nextBtn.className = 'next-btn';
            nextBtn.disabled = page === totalPages;
            nextBtn.onclick = () => { if (page < totalPages) renderPage(page + 1); };
            pagDiv.appendChild(nextBtn);
        }
        
        renderPage(currentPage);
    }

    document.addEventListener('DOMContentLoaded', function() {
        paginateTable('medicines-table', 10);
    });
    </script>
</body>

</html>
