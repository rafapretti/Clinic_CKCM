<?php
require '../config/db_connect.php';
session_start();

// Check if admin is logged in, else redirect to login page
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: login.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="../system_images/ckcm_logo.png" type="image/x-icon">
    <title> Clinic Admin | Medicines CKCM, Inc.</title>
    <link rel="stylesheet" href="../css/main.css?v=<?php echo time(); ?>">
    <style>
        .pagination { display: flex; justify-content: center; margin-top: 12px; gap: 12px; }
        .page-btn, .prev-btn, .next-btn {
            background: var(--color1); color: #fff; border: none; border-radius: 4px;
            padding: 6px 18px; font-weight: bold; cursor: pointer; font-size: 1rem;
            display: flex; align-items: center;
        }
        .page-btn.active, .page-btn:hover, .prev-btn:hover, .next-btn:hover { background: #ff7f32; color: #fff; }
        .page-btn[disabled], .prev-btn[disabled], .next-btn[disabled] { opacity: 0.5; cursor: not-allowed; }
        
        /* Medicine table improvements */
        #medicines-management-table tbody tr:hover {
            background: var(--background-color1) !important;
            transform: scale(1.01);
            box-shadow: 0 2px 8px rgba(0,0,0,0.15);
        }
        #medicines-management-table th {
            color: #fff;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            padding: 12px 10px;
        }
        #medicines-management-table td {
            padding: 12px 10px;
        }
        .bulk-delete-btn:hover {
            background: #c82333 !important;
            transform: translateY(-1px);
            box-shadow: 0 4px 8px rgba(220, 53, 69, 0.3);
        }
        .update-all-btn:hover {
            background: #218838 !important;
            transform: translateY(-1px);
            box-shadow: 0 4px 8px rgba(40, 167, 69, 0.3);
        }
    </style>
</head>

<body>
    <?php include 'side_nav.php'; ?>

    <!-- Main Content -->
    <div class="main-content">
        <?php include 'header.php'; ?>

        <?php ob_start(); ?>
        <div class="content">
            <?php
            require '../config/db_connect.php';

            // Add medicine
            if (isset($_POST['add_medicine'])) {
                $name = $_POST['medicine_name'];
                $desc = $_POST['medicine_description'];
                $stocks = $_POST['stocks'];
                $image_name = null;

                // Check if image was uploaded
                if (isset($_FILES['medicine_pic']) && $_FILES['medicine_pic']['error'] === UPLOAD_ERR_OK) {
                    $image_name = $_FILES['medicine_pic']['name'];
                    $image_tmp = $_FILES['medicine_pic']['tmp_name'];
                    $upload_path = '../medicines_pic/' . $image_name;
                    
                    // Move uploaded file
                    if (!move_uploaded_file($image_tmp, $upload_path)) {
                        $image_name = null; // Reset if upload failed
                    }
                }

                // Insert medicine with or without image
                $stmt = $conn->prepare("INSERT INTO medicines_tbl (medicine_name, medicine_description, medicine_pic, stocks, created_at) VALUES (?, ?, ?, ?, NOW())");
                $stmt->bind_param("sssi", $name, $desc, $image_name, $stocks);
                
                if ($stmt->execute()) {
                    $stmt->close();
                    echo "<script>
                document.addEventListener('DOMContentLoaded', function() {
                    Swal.fire({
                        icon: 'success',
                        title: 'Medicine Added Successfully!',
                        text: 'The medicine has been added to the inventory.',
                        confirmButtonColor: '#28a745',
                        timer: 3000,
                        timerProgressBar: true
                    }).then(() => {
                        window.location = '" . $_SERVER['PHP_SELF'] . "#management';
                    });
                });
            </script>";
                } else {
                    echo "<script>
                document.addEventListener('DOMContentLoaded', function() {
                    Swal.fire({
                        icon: 'error',
                        title: 'Failed to Add Medicine',
                        text: 'Please try again.',
                        confirmButtonColor: '#dc3545'
                    });
                });
            </script>";
                }
            }

            // Bulk delete medicines
            if (isset($_POST['bulk_delete']) && isset($_POST['delete_ids'])) {
                $ids = $_POST['delete_ids'];
                $deleted_count = 0;
                
                foreach ($ids as $id) {
                    // Get image filename
                    $stmt = $conn->prepare("SELECT medicine_pic FROM medicines_tbl WHERE medicine_id = ?");
                    $stmt->bind_param("i", $id);
                    $stmt->execute();
                    $stmt->bind_result($image_name);
                    $stmt->fetch();
                    $stmt->close();
                    
                    // Delete image file
                    if ($image_name) {
                        $image_path = '../medicines_pic/' . $image_name;
                        if (file_exists($image_path)) {
                            unlink($image_path);
                        }
                    }
                    
                    // Delete from database
                    $stmt = $conn->prepare("DELETE FROM medicines_tbl WHERE medicine_id = ?");
                    $stmt->bind_param("i", $id);
                    if ($stmt->execute()) {
                        $deleted_count++;
                    }
                    $stmt->close();
                }
                
                echo "<script>
                document.addEventListener('DOMContentLoaded', function() {
                    Swal.fire({
                        icon: 'success',
                        title: 'Deleted!',
                        text: '$deleted_count medicine(s) deleted successfully.',
                        confirmButtonColor: '#3085d6'
                    }).then(() => {
                        window.location = '" . $_SERVER['PHP_SELF'] . "#med-management-tab';
                    });
                });
                </script>";
            }

            // Delete medicine
            if (isset($_POST['delete_medicine'])) {
                $id = $_POST['medicine_id'];

                // First, get the image filename from the database
                $stmt = $conn->prepare("SELECT medicine_pic FROM medicines_tbl WHERE medicine_id = ?");
                $stmt->bind_param("i", $id);
                $stmt->execute();
                $stmt->bind_result($image_name);
                $stmt->fetch();
                $stmt->close();

                // Delete the image file if it exists
                $image_path = '../medicines_pic/' . $image_name;
                if (file_exists($image_path)) {
                    unlink($image_path);
                }

                // Then delete the record from the database
                $stmt = $conn->prepare("DELETE FROM medicines_tbl WHERE medicine_id = ?");
                $stmt->bind_param("i", $id);
                $stmt->execute();
                $stmt->close();

                echo "<script>
        document.addEventListener('DOMContentLoaded', function() {
            Swal.fire({
                icon: 'success',
                title: 'Medicine deleted successfully!',
                confirmButtonColor: '#3085d6'
            }).then(() => {
                window.location = '" . $_SERVER['PHP_SELF'] . "';
            });
        });
    </script>";
            }

            // Update all stocks
            if (isset($_POST['update_all_stocks']) && isset($_POST['new_stocks'])) {
                $updates = $_POST['new_stocks'];
                $updated = false;
                foreach ($updates as $med_id => $qty) {
                    $med_id = intval($med_id);
                    $qty = intval($qty);
                    if ($qty > 0) {
                        $stmt = $conn->prepare("UPDATE medicines_tbl SET stocks = stocks + ? WHERE medicine_id = ?");
                        $stmt->bind_param("ii", $qty, $med_id);
                        $stmt->execute();
                        $stmt->close();
                        $updated = true;
                    }
                }
                if ($updated) {
                    echo "<script>document.addEventListener('DOMContentLoaded', function() { Swal.fire({ icon: 'success', title: 'All stocks updated!', confirmButtonColor: '#3085d6' }).then(() => { window.location = '" . $_SERVER['PHP_SELF'] . "'; }); });</script>";
                }
            }
            ?>

            <!-- Tab Navigation - Styled like monthly_reports.php -->
            <div class="tabbed-medicine" style="margin-bottom: 32px;">
                <div class="tab-buttons" style="display: flex; gap: 1rem; margin-bottom: 1rem;">
                    <button type="button" class="tab-btn active" onclick="showMedTab('requests', event)">Medicine Requests</button>
                    <button type="button" class="tab-btn" onclick="showMedTab('management', event)">Medicine Management</button>
                </div>
            </div>

            <!-- Medicine Requests Section -->
            <div id="med-requests-tab" class="tab-content" style="display:block;background:var(--background-color2);border-radius:0 0 8px 8px;padding:20px;color:var(--text-color);">
                <div class="table-responsive" style="width:100%;padding:0;margin:0;">
                    <section class="medicine-requests-admin-section" style="margin:0;padding:0; color:var(--text-color);">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
                            <h2 style="margin-left:8px; color:var(--text-color);">Student Medicine Requests</h2>
                            <button onclick="location.reload()" style="padding: 8px 16px; background: var(--color1); color: white; border: none; border-radius: 5px; cursor: pointer; font-weight: bold; margin-right: 8px;">
                                <i class="fa-solid fa-refresh"></i> Refresh
                            </button>
                        </div>
                        <!-- Pending request notification removed -->
                        <div class="medicine-requests-admin-table-wrapper" style="padding:0;margin:0;">
                            <?php
                            // Pagination logic for Medicine Requests
                            $req_limit = 10;
                            $req_page = isset($_GET['req_page']) ? max(1, intval($_GET['req_page'])) : 1;
                            $req_offset = ($req_page - 1) * $req_limit;
                            
                            // Get total count
                            $req_count_result = $conn->query("SELECT COUNT(*) as total FROM medicine_requests");
                            $req_total_rows = $req_count_result->fetch_assoc()['total'];
                            $req_total_pages = ceil($req_total_rows / $req_limit);
                            
                            // Get paginated results - PENDING FIRST, then others by date
                            // Using LEFT JOIN to ensure all requests show even if student/medicine is deleted
                            $req_query = "SELECT r.*, 
                                          COALESCE(s.first_name, 'Unknown') as first_name, 
                                          COALESCE(s.last_name, 'Student') as last_name, 
                                          COALESCE(m.medicine_name, 'Unknown Medicine') as medicine_name 
                                          FROM medicine_requests r 
                                          LEFT JOIN student_tbl s ON r.student_id = s.student_id 
                                          LEFT JOIN medicines_tbl m ON r.medicine_id = m.medicine_id 
                                          ORDER BY 
                                            CASE WHEN r.status = 'pending' THEN 0 ELSE 1 END,
                                            r.requested_at DESC 
                                          LIMIT $req_limit OFFSET $req_offset";
                            $req_result = $conn->query($req_query);
                            
                            if ($req_result && $req_result->num_rows > 0): ?>
                                <table id="medicine-requests-table" class="table table-bordered table-striped table-hover table-dark" style="width:100%;margin:0;">
                                    <thead class="table-dark">
                                        <tr>
                                            <th>Student</th>
                                            <th>Medicine</th>
                                            <th>Quantity</th>
                                            <th>Status</th>
                                            <th>Requested At</th>
                                            <th>Reason</th>
                                            <th>Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php while ($req = $req_result->fetch_assoc()): ?>
                                        <tr data-request-id="<?php echo $req['request_id']; ?>" <?php if ($req['status'] === 'pending') echo 'style="background-color: rgba(255, 193, 7, 0.15); border-left: 4px solid #ffc107;"'; ?>>
                                            <td><?php echo htmlspecialchars($req['first_name'] . ' ' . $req['last_name']); ?></td>
                                            <td><?php echo htmlspecialchars($req['medicine_name']); ?></td>
                                            <td><?php echo htmlspecialchars($req['quantity']); ?></td>
                                            <td class="status-cell"><?php echo htmlspecialchars($req['status']); ?></td>
                                            <td class="local-datetime" data-datetime="<?php echo htmlspecialchars($req['requested_at']); ?>"></td>
                                            <td><?php echo htmlspecialchars($req['reason']); ?></td>
                                            <td class="action-cell">
                                                <?php if ($req['status'] === 'pending'): ?>
                                                    <div class="action-buttons-container">
                                                        <button type="button" class="approve-btn" onclick="handleApprove(<?php echo $req['request_id']; ?>, <?php echo $req['medicine_id']; ?>, <?php echo $req['quantity']; ?>, '<?php echo htmlspecialchars(addslashes($req['first_name'] . ' ' . $req['last_name'])); ?>', '<?php echo htmlspecialchars(addslashes($req['medicine_name'])); ?>')">
                                                            <i class="fa-solid fa-check"></i>
                                                            <span>Approve</span>
                                                        </button>
                                                        <button type="button" class="reject-btn" onclick="handleReject(<?php echo $req['request_id']; ?>, '<?php echo htmlspecialchars(addslashes($req['first_name'] . ' ' . $req['last_name'])); ?>', '<?php echo htmlspecialchars(addslashes($req['medicine_name'])); ?>')">
                                                            <i class="fa-solid fa-times"></i>
                                                            <span>Reject</span>
                                                        </button>
                                                    </div>
                                                <?php else: ?>
                                                    <span class="status-badge status-<?php echo $req['status']; ?>">
                                                        <i class="fa-solid fa-<?php echo $req['status'] === 'approved' ? 'check-circle' : 'times-circle'; ?>"></i>
                                                        <?php echo ucfirst($req['status']); ?>
                                                    </span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                        <?php endwhile; ?>
                                    </tbody>
                                </table>
                                
                                <!-- Pagination Controls -->
                                <?php if ($req_total_pages > 1): ?>
                                <div class="pagination" style="margin-top: 20px; display: flex; justify-content: center; align-items: center; gap: 10px;">
                                    <?php if ($req_page > 1): ?>
                                        <button class="prev-btn" onclick="window.location.href='?req_page=<?php echo $req_page-1; ?>'" style="padding: 8px 16px; background: var(--color1); color: white; border: none; border-radius: 5px; cursor: pointer; font-weight: bold;">
                                            <i class="fa-solid fa-chevron-left"></i> Previous
                                        </button>
                                    <?php else: ?>
                                        <button class="prev-btn" disabled style="padding: 8px 16px; background: #ccc; color: #666; border: none; border-radius: 5px; cursor: not-allowed; font-weight: bold;">
                                            <i class="fa-solid fa-chevron-left"></i> Previous
                                        </button>
                                    <?php endif; ?>
                                    
                                    <span style="padding: 8px 16px; background: var(--color4); color: var(--text-color); border-radius: 5px; font-weight: bold;">
                                        Page <?php echo $req_page; ?> of <?php echo $req_total_pages; ?>
                                    </span>
                                    
                                    <?php if ($req_page < $req_total_pages): ?>
                                        <button class="next-btn" onclick="window.location.href='?req_page=<?php echo $req_page+1; ?>'" style="padding: 8px 16px; background: var(--color1); color: white; border: none; border-radius: 5px; cursor: pointer; font-weight: bold;">
                                            Next <i class="fa-solid fa-chevron-right"></i>
                                        </button>
                                    <?php else: ?>
                                        <button class="next-btn" disabled style="padding: 8px 16px; background: #ccc; color: #666; border: none; border-radius: 5px; cursor: not-allowed; font-weight: bold;">
                                            Next <i class="fa-solid fa-chevron-right"></i>
                                        </button>
                                    <?php endif; ?>
                                </div>
                                <?php endif; ?>
                            <?php else:
                                echo '<p>No medicine requests yet.</p>';
                            endif;
                            ?>
                        </div>
                    </section>
                </div>
            </div>

            <!-- Medicine Management Section -->
            <div id="med-management-tab" class="tab-content" style="display:none;background:var(--background-color2);border-radius:0 0 8px 8px;padding:20px;color:var(--text-color);">
                
                <!-- Action Buttons Bar -->
                <div style="display:flex; gap:12px; margin-bottom:18px; flex-wrap:wrap; align-items:center; justify-content:space-between;">
                    <div style="display:flex; gap:12px; align-items:center;">
                        <button type="submit" form="batch-stock-form" name="update_all_stocks" class="update-all-btn" style="background:#28a745; color:#fff; padding:11px 22px; border-radius:6px; font-weight:bold; border:none; cursor:pointer; display:flex; align-items:center; gap:8px;">
                            <i class="fas fa-sync-alt"></i> Update All Stocks
                        </button>
                        <button type="button" onclick="deleteSelected()" class="bulk-delete-btn" style="background:#dc3545; color:#fff; padding:11px 20px; border-radius:6px; font-weight:bold; border:none; cursor:pointer; display:flex; align-items:center; gap:8px;">
                            <i class="fas fa-trash"></i> Delete
                        </button>
                    </div>
                    <a href="javascript:void(0)" onclick="openAddMedicineModal()" style="color:var(--text-color); text-decoration:none; font-size:1.2rem; display:flex; align-items:center; gap:5px; transition: all 0.2s; cursor:pointer;" onmouseover="this.style.color='var(--color1)'; this.style.transform='translateY(-2px)'" onmouseout="this.style.color='var(--text-color)'; this.style.transform='translateY(0)'">
                        <i class="fa-solid fa-pills"></i> Add Medicine
                    </a>
                </div>

                <!-- Medicines Table -->
                <?php
                $result = $conn->query("SELECT * FROM medicines_tbl ORDER BY medicine_name");
                ?>
                <form method="POST" class="batch-stock-form" id="batch-stock-form">
                    <table id="medicines-management-table" class="medicine-table styled-table" style="width:100%;border-collapse:separate;border-spacing:0;margin-top:0; box-shadow: 0 2px 8px rgba(0,0,0,0.1);">
                        <thead style="background: linear-gradient(135deg, #2c3e50 0%, #34495e 100%);">
                            <tr>
                                <th style="width:40px; text-align:center;">
                                    <input type="checkbox" id="select-all" onchange="toggleSelectAll(this)" style="cursor:pointer; width:18px; height:18px;">
                                </th>
                                <th>NAME</th>
                                <th>DESCRIPTION</th>
                                <th style="width:100px; text-align:center;">STOCKS</th>
                                <th style="width:120px;">ADD STOCKS</th>
                                <th style="width:100px; text-align:center;">ACTION</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php while ($row = $result->fetch_assoc()): ?>
                            <tr style="transition: background 0.2s;">
                                <td style="text-align:center; vertical-align:middle;">
                                    <input type="checkbox" class="medicine-checkbox" value="<?php echo $row['medicine_id']; ?>" onchange="updateSelectedCount()" style="cursor:pointer; width:18px; height:18px;">
                                </td>
                                <td style="vertical-align:middle; font-weight:600;"><?php echo htmlspecialchars($row['medicine_name']); ?></td>
                                <td style="vertical-align:middle; color:var(--text-color2);"><?php echo htmlspecialchars($row['medicine_description']); ?></td>
                                <td style="text-align:center; vertical-align:middle;">
                                    <span style="background:#28a745; color:#fff; padding:4px 12px; border-radius:12px; font-weight:bold; font-size:0.9rem;"><?php echo $row['stocks']; ?></span>
                                </td>
                                <td style="text-align:center; vertical-align:middle;">
                                    <input type="number" name="new_stocks[<?php echo $row['medicine_id']; ?>]" placeholder="Add" min="1" style="width:70px; background:var(--background-color); color:var(--text-color); border:2px solid var(--border-color); border-radius:6px; padding:6px; text-align:center; font-weight:600;">
                                </td>
                                <td style="text-align:center; vertical-align:middle;">
                                    <form method="POST" class="delete-form" onsubmit="return confirm('Are you sure you want to delete this medicine?');" style="display:inline;">
                                        <input type="hidden" name="medicine_id" value="<?php echo $row['medicine_id']; ?>">
                                        <button type="submit" name="delete_medicine" style="background:#dc3545; color:#fff; padding:8px 16px; border-radius:6px; border:none; font-weight:bold; cursor:pointer; transition: background 0.2s;" onmouseover="this.style.background='#c82333'" onmouseout="this.style.background='#dc3545'">
                                            <i class="fa-solid fa-trash"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                        </tbody>
                    </table>
                </form>
            </div>

            <!-- Add Medicine Modal -->
            <div id="addMedicineModal" style="display:none; position:fixed; top:0; left:0; width:100vw; height:100vh; background:rgba(0,0,0,0.5); z-index:9999; align-items:center; justify-content:center;">
                <div style="background:var(--background-color2); color:var(--text-color); padding:30px; border-radius:12px; min-width:500px; max-width:600px; position:relative; box-shadow: 0 10px 40px rgba(0,0,0,0.3);">
                    <button onclick="closeAddMedicineModal()" style="position:absolute; top:15px; right:15px; background:none; border:none; color:var(--text-color); font-size:1.5em; cursor:pointer; padding:5px 10px; border-radius:4px; transition: background 0.2s;" onmouseover="this.style.background='var(--background-color1)'" onmouseout="this.style.background='none'">
                        <i class='fa fa-times'></i>
                    </button>
                    <h2 style="margin-top:0; margin-bottom:25px; color:var(--color1); display:flex; align-items:center; gap:10px;">
                        <i class="fa-solid fa-pills"></i> Add New Medicine
                    </h2>
                    <form method="POST" enctype="multipart/form-data" id="addMedicineForm">
                        <div style="display:flex; flex-direction:column; gap:18px;">
                            <div>
                                <label for="modal_medicine_name" style="display:block; font-weight:600; margin-bottom:8px; color:var(--text-color);">Medicine Name *</label>
                                <input type="text" id="modal_medicine_name" name="medicine_name" placeholder="Enter medicine name" required oninput="autoGenerateDescription()" style="width:100%; padding:10px 12px; border-radius:6px; border:2px solid var(--border-color); background:var(--background-color); color:var(--text-color); font-size:1rem;">
                            </div>
                            <div>
                                <label for="modal_medicine_description" style="display:block; font-weight:600; margin-bottom:8px; color:var(--text-color);">Description * <small style="color:#888; font-weight:normal;">(Auto-generated, you can edit)</small></label>
                                <textarea id="modal_medicine_description" name="medicine_description" placeholder="Description will be auto-generated..." required style="width:100%; padding:10px 12px; border-radius:6px; border:2px solid var(--border-color); background:var(--background-color); color:var(--text-color); min-height:80px; resize:vertical; font-size:1rem;"></textarea>
                            </div>
                            <div style="display:flex; gap:15px;">
                                <div style="flex:1;">
                                    <label for="modal_stocks" style="display:block; font-weight:600; margin-bottom:8px; color:var(--text-color);">Initial Stocks *</label>
                                    <input type="number" id="modal_stocks" name="stocks" placeholder="0" min="0" required style="width:100%; padding:10px 12px; border-radius:6px; border:2px solid var(--border-color); background:var(--background-color); color:var(--text-color); font-size:1rem;">
                                </div>
                                <div style="flex:1;">
                                    <label for="modal_medicine_pic" style="display:block; font-weight:600; margin-bottom:8px; color:var(--text-color);">Medicine Image <small style="color:#888; font-weight:normal;">(Optional)</small></label>
                                    <input type="file" id="modal_medicine_pic" name="medicine_pic" accept="image/*" style="width:100%; padding:10px 12px; border-radius:6px; border:2px solid var(--border-color); background:var(--background-color); color:var(--text-color); font-size:0.95rem;">
                                </div>
                            </div>
                            <div style="display:flex; gap:12px; margin-top:10px;">
                                <button type="submit" name="add_medicine" style="flex:1; background:#28a745; color:#fff; padding:12px 24px; border-radius:6px; font-weight:bold; border:none; cursor:pointer; font-size:1rem; display:flex; align-items:center; justify-content:center; gap:8px; transition: background 0.2s;" onmouseover="this.style.background='#218838'" onmouseout="this.style.background='#28a745'">
                                    <i class="fa-solid fa-check"></i> Add Medicine
                                </button>
                                <button type="button" onclick="closeAddMedicineModal()" style="flex:1; background:#6c757d; color:#fff; padding:12px 24px; border-radius:6px; font-weight:bold; border:none; cursor:pointer; font-size:1rem; transition: background 0.2s;" onmouseover="this.style.background='#5a6268'" onmouseout="this.style.background='#6c757d'">
                                    Cancel
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <!-- JavaScript for tabs and pagination -->
            <script>
                // Auto-generate description based on medicine name
                function autoGenerateDescription() {
                    const medicineName = document.getElementById('modal_medicine_name').value.toLowerCase().trim();
                    const descriptionField = document.getElementById('modal_medicine_description');
                    
                    if (!medicineName) {
                        descriptionField.value = '';
                        return;
                    }
                    
                    // Comprehensive medicine database with descriptions
                    const medicineDescriptions = {
                        // Pain relievers
                        'paracetamol': 'Pain reliever and fever reducer. Used to treat mild to moderate pain and reduce fever.',
                        'biogesic': 'Pain reliever and fever reducer containing paracetamol. Effective for headaches, muscle aches, and fever.',
                        'ibuprofen': 'Nonsteroidal anti-inflammatory drug (NSAID). Used to reduce pain, fever, and inflammation.',
                        'mefenamic acid': 'NSAID used to treat mild to moderate pain, including menstrual cramps and headaches.',
                        'aspirin': 'Pain reliever, fever reducer, and anti-inflammatory medication. Also used to prevent blood clots.',
                        'tempra': 'Paracetamol-based pain reliever and fever reducer. Safe for children and adults.',
                        
                        // Cold and flu
                        'bioflu': 'Multi-symptom cold and flu relief. Contains paracetamol and phenylephrine for fever, body aches, and nasal congestion.',
                        'neozep': 'Cold and flu medication. Relieves fever, body pain, and nasal congestion.',
                        'decolgen': 'Cold and flu relief medication. Treats fever, headache, body aches, and nasal congestion.',
                        'tuseran': 'Cough and cold medication. Relieves cough, nasal congestion, and other cold symptoms.',
                        
                        // Cough medications
                        'lagundi': 'Herbal cough medicine. Natural remedy for cough and asthma symptoms.',
                        'salbutamol': 'Bronchodilator used to treat asthma and COPD. Opens airways to improve breathing.',
                        'carbocisteine': 'Mucolytic agent. Helps thin and loosen mucus in the airways.',
                        'solmux': 'Mucolytic medication containing carbocisteine. Helps clear mucus from respiratory tract.',
                        
                        // Stomach medications
                        'buscopan': 'Antispasmodic medication. Relieves stomach cramps and abdominal pain.',
                        'kremil-s': 'Antacid medication. Relieves heartburn, acid indigestion, and upset stomach.',
                        'antacid': 'Neutralizes stomach acid. Provides relief from heartburn and indigestion.',
                        'omeprazole': 'Proton pump inhibitor. Reduces stomach acid production to treat GERD and ulcers.',
                        'ranitidine': 'H2 blocker. Reduces stomach acid to treat ulcers and acid reflux.',
                        
                        // Diarrhea medications
                        'loperamide': 'Anti-diarrheal medication. Slows down bowel movements to treat diarrhea.',
                        'diatabs': 'Anti-diarrheal medication containing loperamide. Provides quick relief from diarrhea.',
                        'imodium': 'Anti-diarrheal medication. Controls symptoms of acute and chronic diarrhea.',
                        
                        // Allergy medications
                        'cetirizine': 'Antihistamine. Relieves allergy symptoms like sneezing, itching, and runny nose.',
                        'loratadine': 'Non-drowsy antihistamine. Treats allergic rhinitis and hives.',
                        'diphenhydramine': 'Antihistamine. Treats allergies, insomnia, and motion sickness.',
                        'benadryl': 'Antihistamine containing diphenhydramine. Relieves allergy symptoms and aids sleep.',
                        
                        // Antibiotics
                        'amoxicillin': 'Penicillin antibiotic. Treats bacterial infections like pneumonia, bronchitis, and ear infections.',
                        'azithromycin': 'Macrolide antibiotic. Treats respiratory, skin, and other bacterial infections.',
                        'ciprofloxacin': 'Fluoroquinolone antibiotic. Treats urinary tract and other bacterial infections.',
                        'amoxicillin-clavulanate': 'Combination antibiotic. Treats resistant bacterial infections.',
                        
                        // Wound care
                        'betadine': 'Antiseptic solution containing povidone-iodine. Prevents infection in minor wounds and cuts.',
                        'alcohol': 'Antiseptic solution. Disinfects skin and wounds to prevent infection.',
                        'povidone iodine': 'Antiseptic solution. Kills bacteria, viruses, and fungi on skin and wounds.',
                        'hydrogen peroxide': 'Antiseptic solution. Cleans wounds and prevents infection.',
                        
                        // Nausea medications
                        'metoclopramide': 'Antiemetic medication. Treats nausea, vomiting, and gastroparesis.',
                        'domperidone': 'Antiemetic and prokinetic agent. Relieves nausea and improves stomach emptying.',
                        'ondansetron': 'Antiemetic medication. Prevents nausea and vomiting from chemotherapy or surgery.',
                        
                        // Vitamins
                        'vitamin c': 'Ascorbic acid. Boosts immune system and promotes wound healing.',
                        'vitamin b complex': 'B vitamins supplement. Supports energy production and nervous system health.',
                        'multivitamins': 'Comprehensive vitamin and mineral supplement. Supports overall health and wellness.',
                        'vitamin d': 'Supports bone health and immune function. Essential for calcium absorption.',
                        
                        // Other common medications
                        'ventolin': 'Bronchodilator containing salbutamol. Quick relief for asthma and breathing difficulties.',
                        'insulin': 'Hormone medication. Controls blood sugar levels in diabetes patients.',
                        'metformin': 'Oral diabetes medication. Helps control blood sugar levels in type 2 diabetes.',
                        'losartan': 'Blood pressure medication. Treats hypertension and protects kidneys.',
                        'amlodipine': 'Calcium channel blocker. Treats high blood pressure and angina.',
                        'atorvastatin': 'Statin medication. Lowers cholesterol and reduces risk of heart disease.'
                    };
                    
                    // Find matching medicine
                    let description = '';
                    for (const [key, value] of Object.entries(medicineDescriptions)) {
                        if (medicineName.includes(key) || key.includes(medicineName)) {
                            description = value;
                            break;
                        }
                    }
                    
                    // If no match found, generate generic description
                    if (!description) {
                        description = `${medicineName.charAt(0).toUpperCase() + medicineName.slice(1)} - Pharmaceutical medication used for therapeutic purposes. Consult healthcare professional for proper usage and dosage.`;
                    }
                    
                    descriptionField.value = description;
                }
                
                function showMedTab(tab, event) {
                    document.getElementById('med-requests-tab').style.display = (tab === 'requests') ? 'block' : 'none';
                    document.getElementById('med-management-tab').style.display = (tab === 'management') ? 'block' : 'none';
                    var btns = document.querySelectorAll('.tabbed-medicine .tab-btn');
                    btns.forEach(function(btn) { btn.classList.remove('active'); });
                    if(event) {
                        event.target.classList.add('active');
                    } else {
                        // If no event, manually set active based on tab
                        btns.forEach(function(btn) {
                            if ((tab === 'management' && btn.textContent.includes('Medicine Management')) ||
                                (tab === 'requests' && btn.textContent.includes('Medicine Requests'))) {
                                btn.classList.add('active');
                            }
                        });
                    }
                }

                // Check URL hash or query parameter on page load
                document.addEventListener('DOMContentLoaded', function() {
                    // Check for query parameter (?tab=management)
                    const urlParams = new URLSearchParams(window.location.search);
                    const tabParam = urlParams.get('tab');
                    
                    // Check for hash (#management)
                    const hash = window.location.hash.substring(1);
                    
                    // Priority: query parameter > hash
                    if (tabParam === 'management' || hash === 'management') {
                        showMedTab('management');
                    } else if (tabParam === 'requests' || hash === 'requests') {
                        showMedTab('requests');
                    }
                });

                // Pagination function from monthly_reports.php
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
                        prevBtn.innerHTML = '&#x25C0;';
                        prevBtn.className = 'prev-btn';
                        prevBtn.disabled = page === 1;
                        prevBtn.onclick = () => { if (page > 1) renderPage(page - 1); };
                        pagDiv.appendChild(prevBtn);
                        const nextBtn = document.createElement('button');
                        nextBtn.innerHTML = '&#x25B6;';
                        nextBtn.className = 'next-btn';
                        nextBtn.disabled = page === totalPages;
                        nextBtn.onclick = () => { if (page < totalPages) renderPage(page + 1); };
                        pagDiv.appendChild(nextBtn);
                    }
                    renderPage(currentPage);
                }

                document.addEventListener('DOMContentLoaded', function() {
                    paginateTable('medicine-requests-table', 10);
                    convertLocalDateTimes();
                });

                // AJAX handlers for approve/reject
                function handleApprove(requestId, medicineId, quantity, studentName, medicineName) {
                    console.log('Approve button clicked for request:', requestId);
                    
                    Swal.fire({
                        title: 'Approve Request',
                        html: `Are you sure you want to approve this medicine request?<br><br>
                               <strong>Student:</strong> ${studentName}<br>
                               <strong>Medicine:</strong> ${medicineName}<br>
                               <strong>Quantity:</strong> ${quantity}`,
                        icon: 'question',
                        showCancelButton: true,
                        confirmButtonColor: '#28a745',
                        cancelButtonColor: '#6c757d',
                        confirmButtonText: '<i class="fa-solid fa-check"></i> Yes, Approve',
                        cancelButtonText: '<i class="fa-solid fa-times"></i> Cancel',
                        customClass: {
                            confirmButton: 'swal-confirm-btn',
                            cancelButton: 'swal-cancel-btn',
                            popup: 'swal-popup-custom'
                        },
                        showLoaderOnConfirm: true,
                        preConfirm: () => {
                            return fetch('medicines_ajax_handler.php', {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/x-www-form-urlencoded',
                                },
                                body: `ajax_action=approve&request_id=${requestId}&medicine_id=${medicineId}&quantity=${quantity}`
                            })
                            .then(response => {
                                if (!response.ok) {
                                    throw new Error(`HTTP error! status: ${response.status}`);
                                }
                                return response.text().then(text => {
                                    try {
                                        return JSON.parse(text);
                                    } catch (e) {
                                        console.error('Invalid JSON response:', text);
                                        throw new Error('Server returned invalid response');
                                    }
                                });
                            })
                            .then(data => {
                                if (!data.success) {
                                    throw new Error(data.message);
                                }
                                return data;
                            })
                            .catch(error => {
                                console.error('AJAX Error:', error);
                                Swal.showValidationMessage(`Request failed: ${error.message}`);
                            });
                        },
                        allowOutsideClick: () => !Swal.isLoading()
                    }).then((result) => {
                        if (result.isConfirmed) {
                            updateRequestStatus(requestId, 'approved');
                            
                            Swal.fire({
                                icon: 'success',
                                title: 'Request Approved!',
                                text: result.value.message,
                                confirmButtonColor: '#28a745',
                                confirmButtonText: 'OK'
                            });
                        }
                    });
                }
                
                function handleReject(requestId, studentName, medicineName) {
                    console.log('Reject button clicked for request:', requestId);
                    
                    Swal.fire({
                        title: 'Reject Request',
                        html: `
                            <div style="text-align: left; margin-bottom: 15px;">
                                <strong>Student:</strong> ${studentName}<br>
                                <strong>Medicine:</strong> ${medicineName}
                            </div>
                            <div style="text-align: left;">
                                <label for="rejection-reason" style="font-weight: bold; display: block; margin-bottom: 8px;">
                                    <i class="fa-solid fa-comment"></i> Reason for Rejection: <span style="color: red;">*</span>
                                </label>
                                <textarea id="rejection-reason" class="swal2-textarea" placeholder="Enter reason for rejecting this request..." 
                                    style="width: 100%; min-height: 100px; padding: 10px; border: 1px solid #ddd; border-radius: 5px; font-size: 14px; resize: vertical;"
                                    required></textarea>
                            </div>
                        `,
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonColor: '#dc3545',
                        cancelButtonColor: '#6c757d',
                        confirmButtonText: '<i class="fa-solid fa-times"></i> Yes, Reject',
                        cancelButtonText: '<i class="fa-solid fa-arrow-left"></i> Cancel',
                        customClass: {
                            confirmButton: 'swal-confirm-btn',
                            cancelButton: 'swal-cancel-btn',
                            popup: 'swal-popup-custom'
                        },
                        showLoaderOnConfirm: true,
                        preConfirm: () => {
                            const rejectionReason = document.getElementById('rejection-reason').value.trim();
                            
                            if (!rejectionReason) {
                                Swal.showValidationMessage('Please provide a reason for rejection');
                                return false;
                            }
                            
                            return fetch('medicines_ajax_handler.php', {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/x-www-form-urlencoded',
                                },
                                body: `ajax_action=reject&request_id=${requestId}&rejection_reason=${encodeURIComponent(rejectionReason)}`
                            })
                            .then(response => {
                                if (!response.ok) {
                                    throw new Error(`HTTP error! status: ${response.status}`);
                                }
                                return response.text().then(text => {
                                    try {
                                        return JSON.parse(text);
                                    } catch (e) {
                                        console.error('Invalid JSON response:', text);
                                        throw new Error('Server returned invalid response');
                                    }
                                });
                            })
                            .then(data => {
                                if (!data.success) {
                                    throw new Error(data.message);
                                }
                                return data;
                            })
                            .catch(error => {
                                console.error('AJAX Error:', error);
                                Swal.showValidationMessage(`Request failed: ${error.message}`);
                            });
                        },
                        allowOutsideClick: () => !Swal.isLoading()
                    }).then((result) => {
                        if (result.isConfirmed) {
                            updateRequestStatus(requestId, 'rejected');
                            
                            Swal.fire({
                                icon: 'info',
                                title: 'Request Rejected!',
                                text: result.value.message,
                                confirmButtonColor: '#6c757d',
                                confirmButtonText: 'OK'
                            });
                        }
                    });
                }
                
                // ✅ IMPROVED FUNCTION - Updates both STATUS and ACTION columns using data attribute
                function updateRequestStatus(requestId, newStatus) {
                    const row = document.querySelector(`tr[data-request-id="${requestId}"]`);
                    
                    if (row) {
                        // Update status cell
                        const statusCell = row.querySelector('.status-cell');
                        if (statusCell) {
                            statusCell.textContent = newStatus;
                        }
                        
                        // Update action cell
                        const actionCell = row.querySelector('.action-cell');
                        if (actionCell) {
                            let statusBadgeHTML = '';
                            if (newStatus === 'approved') {
                                statusBadgeHTML = `
                                    <span class="status-badge status-approved">
                                        <i class="fa-solid fa-check-circle"></i>
                                        Approved
                                    </span>
                                `;
                            } else if (newStatus === 'rejected') {
                                statusBadgeHTML = `
                                    <span class="status-badge status-rejected">
                                        <i class="fa-solid fa-times-circle"></i>
                                        Rejected
                                    </span>
                                `;
                            }
                            actionCell.innerHTML = statusBadgeHTML;
                        }
                    }
                }

                function convertLocalDateTimes() {
                    document.querySelectorAll('.local-datetime').forEach(function(td) {
                        var dtStr = td.getAttribute('data-datetime');
                        if (!dtStr) return;
                        var dt = new Date(dtStr.replace(' ', 'T'));
                        if (isNaN(dt)) dt = new Date(dtStr);
                        if (!isNaN(dt)) {
                            var opts = { year: 'numeric', month: '2-digit', day: '2-digit', hour: '2-digit', minute: '2-digit', hour12: true };
                            td.textContent = dt.toLocaleString(undefined, opts).replace(',', '');
                        } else {
                            td.textContent = dtStr;
                        }
                    });
                }

                // Bulk delete functionality
                function toggleSelectAll(checkbox) {
                    const checkboxes = document.querySelectorAll('.medicine-checkbox');
                    checkboxes.forEach(cb => cb.checked = checkbox.checked);
                    updateSelectedCount();
                }

                function updateSelectedCount() {
                    // Function kept for compatibility but does nothing
                }

                function deleteSelected() {
                    const checkboxes = document.querySelectorAll('.medicine-checkbox:checked');
                    if (checkboxes.length === 0) {
                        Swal.fire({ icon: 'warning', title: 'No Selection', text: 'Please select medicines to delete.' });
                        return;
                    }
                    const ids = Array.from(checkboxes).map(cb => cb.value);
                    Swal.fire({
                        title: 'Delete ' + ids.length + ' medicine(s)?',
                        text: 'This cannot be undone!',
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonColor: '#dc3545',
                        confirmButtonText: 'Yes, delete!'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            const form = document.createElement('form');
                            form.method = 'POST';
                            ids.forEach(id => {
                                const input = document.createElement('input');
                                input.type = 'hidden';
                                input.name = 'delete_ids[]';
                                input.value = id;
                                form.appendChild(input);
                            });
                            const actionInput = document.createElement('input');
                            actionInput.type = 'hidden';
                            actionInput.name = 'bulk_delete';
                            actionInput.value = '1';
                            form.appendChild(actionInput);
                            document.body.appendChild(form);
                            form.submit();
                        }
                    });
                }

                // Modal functions
                function openAddMedicineModal() {
                    document.getElementById('addMedicineModal').style.display = 'flex';
                }

                function closeAddMedicineModal() {
                    document.getElementById('addMedicineModal').style.display = 'none';
                    document.getElementById('addMedicineForm').reset();
                }

                // Close modal when clicking outside
                document.getElementById('addMedicineModal').addEventListener('click', function(e) {
                    if (e.target === this) {
                        closeAddMedicineModal();
                    }
                });

                // Pagination function from monthly_reports.php
                function paginateTable(tableId, rowsPerPage) {
                    const table = document.getElementById(tableId);
                    if (!table) return;
                    const tbody = table.querySelector('tbody');
                    if (!tbody) return;
                    const rows = Array.from(tbody.querySelectorAll('tr'));
                    let currentPage = 1;
                    const totalPages = Math.ceil(rows.length / rowsPerPage);

                    // Only show pagination if there are more than rowsPerPage items
                    if (rows.length <= rowsPerPage) {
                        // Remove pagination if it exists
                        let pagDiv = table.nextElementSibling;
                        if (pagDiv && pagDiv.classList.contains('pagination')) {
                            pagDiv.remove();
                        }
                        return;
                    }

                    function renderPage(page) {
                        tbody.innerHTML = '';
                        const start = (page - 1) * rowsPerPage;
                        const end = start + rowsPerPage;
                        rows.slice(start, end).forEach(row => tbody.appendChild(row));
                        renderPagination(page);
                        currentPage = page;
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

                // Initialize pagination on page load
                document.addEventListener('DOMContentLoaded', function() {
                    paginateTable('medicines-management-table', 10);
                });
            </script>

            <!-- SweetAlert2 -->
            <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

            <style>
                .tabbed-medicine .tab-buttons .tab-btn {
                    background: var(--background-color2);
                    color: var(--text-color);
                    border: none;
                    padding: 10px 18px;
                    border-radius: 4px 4px 0 0;
                    font-weight: bold;
                    cursor: pointer;
                    margin-bottom: -2px;
                    transition: background 0.2s, color 0.2s;
                }
                .tabbed-medicine .tab-buttons .tab-btn.active {
                    background: var(--color1);
                    color: #fff;
                }
                .tab-content {
                    background: var(--background-color2);
                    border-radius: 0 0 8px 8px;
                    padding: 20px;
                    color: var(--text-color);
                }

                /* Action Buttons Container */
                .action-buttons-container {
                    display: flex;
                    gap: 8px;
                    align-items: center;
                    justify-content: center;
                    flex-wrap: wrap;
                }

                /* Approve Button Styling */
                .approve-btn {
                    background: linear-gradient(135deg, #28a745, #20c997);
                    color: white;
                    border: none;
                    border-radius: 8px;
                    padding: 8px 16px;
                    font-weight: 600;
                    font-size: 0.9rem;
                    cursor: pointer;
                    display: flex;
                    align-items: center;
                    gap: 6px;
                    transition: all 0.3s ease;
                    box-shadow: 0 2px 8px rgba(40, 167, 69, 0.3);
                    position: relative;
                    overflow: hidden;
                }

                .approve-btn::before {
                    content: '';
                    position: absolute;
                    top: 0;
                    left: -100%;
                    width: 100%;
                    height: 100%;
                    background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
                    transition: left 0.5s;
                }

                .approve-btn:hover::before {
                    left: 100%;
                }

                .approve-btn:hover {
                    background: linear-gradient(135deg, #218838, #1e7e34);
                    transform: translateY(-2px);
                    box-shadow: 0 4px 16px rgba(40, 167, 69, 0.4);
                }

                .approve-btn:active {
                    transform: translateY(0);
                    box-shadow: 0 2px 8px rgba(40, 167, 69, 0.3);
                }

                .approve-btn i {
                    font-size: 0.9rem;
                }

                /* Reject Button Styling */
                .reject-btn {
                    background: linear-gradient(135deg, #dc3545, #e74c3c);
                    color: white;
                    border: none;
                    border-radius: 8px;
                    padding: 8px 16px;
                    font-weight: 600;
                    font-size: 0.9rem;
                    cursor: pointer;
                    display: flex;
                    align-items: center;
                    gap: 6px;
                    transition: all 0.3s ease;
                    box-shadow: 0 2px 8px rgba(220, 53, 69, 0.3);
                    position: relative;
                    overflow: hidden;
                }

                .reject-btn::before {
                    content: '';
                    position: absolute;
                    top: 0;
                    left: -100%;
                    width: 100%;
                    height: 100%;
                    background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
                    transition: left 0.5s;
                }

                .reject-btn:hover::before {
                    left: 100%;
                }

                .reject-btn:hover {
                    background: linear-gradient(135deg, #c82333, #bd2130);
                    transform: translateY(-2px);
                    box-shadow: 0 4px 16px rgba(220, 53, 69, 0.4);
                }

                .reject-btn:active {
                    transform: translateY(0);
                    box-shadow: 0 2px 8px rgba(220, 53, 69, 0.3);
                }

                .reject-btn i {
                    font-size: 0.9rem;
                }

                /* Status Badge Styling */
                .status-badge {
                    display: inline-flex;
                    align-items: center;
                    gap: 6px;
                    padding: 6px 12px;
                    border-radius: 20px;
                    font-weight: 600;
                    font-size: 0.85rem;
                    text-transform: uppercase;
                    letter-spacing: 0.5px;
                }

                .status-badge.status-approved {
                    background: linear-gradient(135deg, #d4edda, #c3e6cb);
                    color: #155724;
                    border: 1px solid #c3e6cb;
                }

                .status-badge.status-rejected {
                    background: linear-gradient(135deg, #f8d7da, #f5c6cb);
                    color: #721c24;
                    border: 1px solid #f5c6cb;
                }

                .status-badge i {
                    font-size: 0.9rem;
                }

                /* SweetAlert2 Custom Styling */
                .swal-popup-custom {
                    border-radius: 16px !important;
                    box-shadow: 0 10px 40px rgba(0, 0, 0, 0.2) !important;
                    border: 1px solid rgba(255, 255, 255, 0.1) !important;
                    backdrop-filter: blur(10px) !important;
                }

                .swal-confirm-btn {
                    background: linear-gradient(135deg, #28a745, #20c997) !important;
                    color: white !important;
                    font-weight: 600 !important;
                    border-radius: 8px !important;
                    padding: 10px 24px !important;
                    font-size: 1rem !important;
                    border: none !important;
                    box-shadow: 0 4px 12px rgba(40, 167, 69, 0.3) !important;
                    transition: all 0.3s ease !important;
                }

                .swal-confirm-btn:hover {
                    background: linear-gradient(135deg, #218838, #1e7e34) !important;
                    transform: translateY(-2px) !important;
                    box-shadow: 0 6px 20px rgba(40, 167, 69, 0.4) !important;
                }

                .swal-cancel-btn {
                    background: linear-gradient(135deg, #6c757d, #5a6268) !important;
                    color: white !important;
                    font-weight: 600 !important;
                    border-radius: 8px !important;
                    padding: 10px 24px !important;
                    font-size: 1rem !important;
                    border: none !important;
                    box-shadow: 0 4px 12px rgba(108, 117, 125, 0.3) !important;
                    transition: all 0.3s ease !important;
                }

                .swal-cancel-btn:hover {
                    background: linear-gradient(135deg, #5a6268, #495057) !important;
                    transform: translateY(-2px) !important;
                    box-shadow: 0 6px 20px rgba(108, 117, 125, 0.4) !important;
                }

                /* Responsive Design */
                @media (max-width: 768px) {
                    .action-buttons-container {
                        flex-direction: column;
                        gap: 6px;
                    }
                    
                    .approve-btn, .reject-btn {
                        width: 100%;
                        justify-content: center;
                        padding: 10px 16px;
                        font-size: 0.95rem;
                    }
                    
                    .status-badge {
                        font-size: 0.8rem;
                        padding: 5px 10px;
                    }
                }

                /* Dark Mode Compatibility */
                .dark-mode .approve-btn {
                    box-shadow: 0 2px 8px rgba(40, 167, 69, 0.5);
                }

                .dark-mode .reject-btn {
                    box-shadow: 0 2px 8px rgba(220, 53, 69, 0.5);
                }

                .dark-mode .status-badge.status-approved {
                    background: linear-gradient(135deg, #1e4d2b, #2d5a3d);
                    color: #90ee90;
                    border: 1px solid #2d5a3d;
                }

                .dark-mode .status-badge.status-rejected {
                    background: linear-gradient(135deg, #4d1e1e, #5a2d2d);
                    color: #ffb3b3;
    </div>
</body>

</html>
    /* Main Content */
    .main-content {
        display: flex;
        flex-direction: column;
        width: 100%;
    }

    .content {
        overflow-y: scroll;
        width: 100%;
        height: 100%;
    }
</style>
<script>
function convertLocalDateTimes() {
    document.querySelectorAll('.local-datetime').forEach(function(td) {
        var dtStr = td.getAttribute('data-datetime');
        if (!dtStr) return;
        var dt = new Date(dtStr.replace(' ', 'T'));
        if (isNaN(dt)) dt = new Date(dtStr);
        if (!isNaN(dt)) {
            var opts = { year: 'numeric', month: '2-digit', day: '2-digit', hour: '2-digit', minute: '2-digit', hour12: true };
            td.textContent = dt.toLocaleString(undefined, opts).replace(',', '');
        } else {
            td.textContent = dtStr;
        }
    });
}
document.addEventListener('DOMContentLoaded', convertLocalDateTimes);
</script>