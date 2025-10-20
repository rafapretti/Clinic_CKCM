<?php
require '../config/db_connect.php';
session_start();

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: ../login.php");
    exit();
}

$is_nurse = isset($_SESSION['nurse_logged_in']) && $_SESSION['nurse_logged_in'] === true;
if ($is_nurse) {
    header("Location: ../nurse/dashboard.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="../system_images/ckcm_logo.png" type="image/x-icon">
    <title>Admin | Audit Logs CKCM, Inc.</title>
    <link rel="stylesheet" href="../css/main.css?v=<?php echo time(); ?>">
</head>

<body>
    <?php include 'side_nav.php'; ?>
    <div class="main-content">
        <?php include 'header.php'; ?>
        <div class="content" style="overflow: auto; padding: 20px;">
            <div style="background: var(--color4); padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                <h1 style="color: var(--text-color); margin-bottom: 10px;">
                    <i class="fa-solid fa-list-check"></i> System Audit Logs
                </h1>
                <p style="color: var(--text-color2); margin-bottom: 0;">
                    <i class="fa-solid fa-info-circle"></i> Monitor all system activities for security, compliance, and accountability.
                </p>
            </div>

            <?php
            // Get filter values
            $filter_date = isset($_GET['date_from']) ? $_GET['date_from'] : '';
            $filter_user = isset($_GET['user']) ? $_GET['user'] : '';
            $filter_action = isset($_GET['action']) ? $_GET['action'] : '';
            
            // Build query with filters
            $query = "SELECT * FROM audit_logs WHERE 1=1";
            
            if ($filter_date) {
                $date_escaped = mysqli_real_escape_string($conn, $filter_date);
                $query .= " AND DATE(timestamp) = '$date_escaped'";
            }
            
            if ($filter_user) {
                $user_escaped = mysqli_real_escape_string($conn, $filter_user);
                $query .= " AND user_name LIKE '%$user_escaped%'";
            }
            
            if ($filter_action) {
                $action_escaped = mysqli_real_escape_string($conn, $filter_action);
                $query .= " AND action_type = '$action_escaped'";
            }
            
            $query .= " ORDER BY timestamp DESC LIMIT 100";
            
            $logs_result = mysqli_query($conn, $query);
            
            // Check if table exists
            if (!$logs_result) {
                echo '<div style="padding: 20px; background: #f8d7da; color: #721c24; border-radius: 8px; margin-bottom: 20px;">';
                echo '<strong>Error:</strong> Audit logs table not found. Please run the SQL file to create it.';
                echo '<br><br><strong>File:</strong> database/create_audit_logs.sql';
                echo '</div>';
                $logs_result = false;
                $total_logs = 0;
                $successful_logs = 0;
                $failed_logs = 0;
            } else {
                $total_logs = mysqli_num_rows($logs_result);
                
                // Get statistics
                $stats_query = "SELECT 
                    COUNT(*) as total,
                    SUM(CASE WHEN result = 'success' THEN 1 ELSE 0 END) as successful,
                    SUM(CASE WHEN result = 'failed' THEN 1 ELSE 0 END) as failed
                    FROM audit_logs";
                $stats_result = mysqli_query($conn, $stats_query);
                $stats = mysqli_fetch_assoc($stats_result);
                
                $total_logs = $stats['total'];
                $successful_logs = $stats['successful'];
                $failed_logs = $stats['failed'];
            }
            ?>

            <!-- Statistics Cards -->
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; margin-bottom: 20px;">
                <div style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); padding: 20px; border-radius: 10px; color: white;">
                    <h3 style="margin: 0 0 10px 0; font-size: 1rem; opacity: 0.9;">Total Activities</h3>
                    <p style="margin: 0; font-size: 2rem; font-weight: bold;">
                        <i class="fa-solid fa-list"></i> <?php echo $total_logs; ?>
                    </p>
                </div>
                
                <div style="background: linear-gradient(135deg, #28a745 0%, #20c997 100%); padding: 20px; border-radius: 10px; color: white;">
                    <h3 style="margin: 0 0 10px 0; font-size: 1rem; opacity: 0.9;">Successful</h3>
                    <p style="margin: 0; font-size: 2rem; font-weight: bold;">
                        <i class="fa-solid fa-check-circle"></i> <?php echo $successful_logs; ?>
                    </p>
                </div>
                
                <div style="background: linear-gradient(135deg, #dc3545 0%, #c82333 100%); padding: 20px; border-radius: 10px; color: white;">
                    <h3 style="margin: 0 0 10px 0; font-size: 1rem; opacity: 0.9;">Failed</h3>
                    <p style="margin: 0; font-size: 2rem; font-weight: bold;">
                        <i class="fa-solid fa-times-circle"></i> <?php echo $failed_logs; ?>
                    </p>
                </div>
            </div>

            <!-- Filters -->
            <div style="background: var(--color4); padding: 15px; border-radius: 8px; margin-bottom: 20px;">
                <form method="GET" style="display: flex; gap: 10px; flex-wrap: wrap; align-items: end;">
                    <div style="flex: 1; min-width: 200px;">
                        <label style="display: block; margin-bottom: 5px; color: var(--text-color); font-weight: bold;">
                            <i class="fa-solid fa-calendar"></i> Date Range
                        </label>
                        <input type="date" name="date_from" value="<?php echo htmlspecialchars($filter_date); ?>" style="width: 100%; padding: 8px; border-radius: 5px; border: 1px solid var(--border-color);">
                    </div>
                    
                    <div style="flex: 1; min-width: 150px;">
                        <label style="display: block; margin-bottom: 5px; color: var(--text-color); font-weight: bold;">
                            <i class="fa-solid fa-user"></i> User
                        </label>
                        <select name="user" style="width: 100%; padding: 8px; border-radius: 5px; border: 1px solid var(--border-color);">
                            <option value="">All Users</option>
                            <option value="nurse" <?php echo ($filter_user == 'nurse') ? 'selected' : ''; ?>>Scarlet Marinduque</option>
                            <option value="admin" <?php echo ($filter_user == 'admin') ? 'selected' : ''; ?>>System Administrator</option>
                        </select>
                    </div>
                    
                    <div style="flex: 1; min-width: 150px;">
                        <label style="display: block; margin-bottom: 5px; color: var(--text-color); font-weight: bold;">
                            <i class="fa-solid fa-bolt"></i> Action Type
                        </label>
                        <select name="action" style="width: 100%; padding: 8px; border-radius: 5px; border: 1px solid var(--border-color);">
                            <option value="">All Actions</option>
                            <option value="create" <?php echo ($filter_action == 'create') ? 'selected' : ''; ?>>Create</option>
                            <option value="update" <?php echo ($filter_action == 'update') ? 'selected' : ''; ?>>Update</option>
                            <option value="delete" <?php echo ($filter_action == 'delete') ? 'selected' : ''; ?>>Delete</option>
                            <option value="view" <?php echo ($filter_action == 'view') ? 'selected' : ''; ?>>View</option>
                            <option value="export" <?php echo ($filter_action == 'export') ? 'selected' : ''; ?>>Export</option>
                        </select>
                    </div>
                    
                    <div>
                        <?php
                        // Check if any filter is active
                        $has_filters = !empty($filter_date) || !empty($filter_user) || !empty($filter_action);
                        
                        if ($has_filters):
                        ?>
                            <a href="audit_logs.php" style="display: inline-block; padding: 8px 20px; background: #dc3545; color: white; border: none; border-radius: 5px; cursor: pointer; text-decoration: none;">
                                <i class="fa-solid fa-rotate-left"></i> Reset
                            </a>
                        <?php else: ?>
                            <button type="submit" style="padding: 8px 20px; background: var(--color3); color: white; border: none; border-radius: 5px; cursor: pointer;">
                                <i class="fa-solid fa-filter"></i> Filter
                            </button>
                        <?php endif; ?>
                    </div>
                </form>
            </div>

            <!-- Audit Logs Table -->
            <div style="background: var(--color4); border-radius: 8px; overflow: hidden;">
                <table style="width: 100%; border-collapse: collapse;">
                    <thead>
                        <tr style="background: var(--color1); color: white;">
                            <th style="padding: 12px; text-align: left;">Timestamp</th>
                            <th style="padding: 12px; text-align: left;">User</th>
                            <th style="padding: 12px; text-align: left;">Action</th>
                            <th style="padding: 12px; text-align: left;">Target</th>
                            <th style="padding: 12px; text-align: center;">Result</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($logs_result && mysqli_num_rows($logs_result) > 0): ?>
                        <?php while ($log = mysqli_fetch_assoc($logs_result)): ?>
                            <tr style="border-bottom: 1px solid var(--border-color);">
                                <td style="padding: 10px; color: var(--text-color); font-family: monospace;">
                                    <?php echo date('M d, Y H:i:s', strtotime($log['timestamp'])); ?>
                                </td>
                                <td style="padding: 10px; color: var(--text-color);">
                                    <i class="fa-solid fa-user"></i> <?php echo htmlspecialchars($log['user_name']); ?>
                                </td>
                                <td style="padding: 10px; color: var(--text-color);">
                                    <strong><?php echo htmlspecialchars($log['action']); ?></strong>
                                </td>
                                <td style="padding: 10px; color: var(--text-color2);">
                                    <?php echo htmlspecialchars($log['target']); ?>
                                </td>
                                <td style="padding: 10px; text-align: center;">
                                    <?php 
                                    $result_color = $log['result'] == 'success' ? '#28a745' : ($log['result'] == 'failed' ? '#dc3545' : '#ffc107');
                                    $result_icon = $log['result'] == 'success' ? 'check' : ($log['result'] == 'failed' ? 'times' : 'exclamation');
                                    ?>
                                    <span style="padding: 4px 8px; background: <?php echo $result_color; ?>; color: white; border-radius: 4px; font-size: 0.85rem;">
                                        <i class="fa-solid fa-<?php echo $result_icon; ?>"></i> <?php echo ucfirst($log['result']); ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" style="padding: 40px; text-align: center; color: var(--text-color2);">
                                    <i class="fa-solid fa-inbox" style="font-size: 48px; opacity: 0.3; display: block; margin-bottom: 10px;"></i>
                                    No audit logs found.
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

        </div>
    </div>
</body>
</html>
