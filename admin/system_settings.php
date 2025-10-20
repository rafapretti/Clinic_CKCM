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

// Fetch all nurses
$nurses_query = "SELECT * FROM nurse_tbl ORDER BY created_at DESC";
$nurses_result = mysqli_query($conn, $nurses_query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="../system_images/ckcm_logo.png" type="image/x-icon">
    <title>Admin | Nurse Management CKCM, Inc.</title>
    <link rel="stylesheet" href="../css/main.css?v=<?php echo time(); ?>">
</head>

<body>
    <?php include 'side_nav.php'; ?>
    <div class="main-content">
        <?php include 'header.php'; ?>
        <div class="content" style="overflow: auto; padding: 20px;">
            <!-- Header -->
            <div style="background: var(--color4); padding: 20px; border-radius: 10px; margin-bottom: 20px;">
                <h1 style="color: var(--text-color); margin-bottom: 10px;">
                    <i class="fa-solid fa-user-nurse"></i> Nurse Management
                </h1>
                <p style="color: var(--text-color2); margin-bottom: 0;">
                    <i class="fa-solid fa-info-circle"></i> Manage nurse accounts and their access status.
                </p>
            </div>

            <!-- Add New Nurse Button -->
            <div style="margin-bottom: 20px;">
                <button onclick="openAddNurseModal()" style="padding: 12px 24px; background: var(--color1); color: white; border: none; border-radius: 5px; cursor: pointer; font-weight: bold; font-size: 1rem;">
                    <i class="fa-solid fa-plus"></i> Add New Nurse
                </button>
            </div>

            <!-- Nurses Table -->
            <div style="background: var(--color4); padding: 20px; border-radius: 10px;">
                <h3 style="color: var(--text-color); margin-bottom: 15px;">
                    <i class="fa-solid fa-list"></i> Registered Nurses
                </h3>
                <div style="overflow-x: auto;">
                    <table style="width: 100%; border-collapse: collapse;">
                        <thead>
                            <tr style="background: var(--background-color1); border-bottom: 2px solid var(--border-color);">
                                <th style="padding: 12px; text-align: left; color: var(--text-color);">ID</th>
                                <th style="padding: 12px; text-align: left; color: var(--text-color);">Name</th>
                                <th style="padding: 12px; text-align: left; color: var(--text-color);">Username</th>
                                <th style="padding: 12px; text-align: left; color: var(--text-color);">Email</th>
                                <th style="padding: 12px; text-align: left; color: var(--text-color);">Position</th>
                                <th style="padding: 12px; text-align: left; color: var(--text-color);">Last Login</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($nurse = mysqli_fetch_assoc($nurses_result)): ?>
                            <tr style="border-bottom: 1px solid var(--border-color);">
                                <td style="padding: 12px; color: var(--text-color);"><?php echo $nurse['nurse_id']; ?></td>
                                <td style="padding: 12px; color: var(--text-color);">
                                    <?php echo htmlspecialchars($nurse['first_name'] . ' ' . $nurse['last_name']); ?>
                                </td>
                                <td style="padding: 12px; color: var(--text-color);"><?php echo htmlspecialchars($nurse['nurse_username']); ?></td>
                                <td style="padding: 12px; color: var(--text-color);"><?php echo htmlspecialchars($nurse['email'] ?: 'N/A'); ?></td>
                                <td style="padding: 12px; color: var(--text-color);"><?php echo htmlspecialchars($nurse['nurse_position']); ?></td>
                                <td style="padding: 12px; color: var(--text-color);">
                                    <?php echo $nurse['last_login'] ? date('M d, Y h:i A', strtotime($nurse['last_login'])) : 'Never'; ?>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </div>

    <!-- Add Nurse Modal -->
    <div id="addNurseModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 9999; align-items: center; justify-content: center;">
        <div style="background: var(--color4); padding: 30px; border-radius: 10px; width: 90%; max-width: 500px; max-height: 90vh; overflow-y: auto;">
            <h2 style="color: var(--text-color); margin-bottom: 20px;">
                <i class="fa-solid fa-user-plus"></i> Add New Nurse
            </h2>
            <form id="addNurseForm" method="POST" action="add_nurse.php">
                <div style="margin-bottom: 15px;">
                    <label style="display: block; margin-bottom: 5px; color: var(--text-color); font-weight: bold;">First Name *</label>
                    <input type="text" name="first_name" required style="width: 100%; padding: 10px; border-radius: 5px; border: 1px solid var(--border-color);">
                </div>
                <div style="margin-bottom: 15px;">
                    <label style="display: block; margin-bottom: 5px; color: var(--text-color); font-weight: bold;">Middle Name</label>
                    <input type="text" name="middle_name" style="width: 100%; padding: 10px; border-radius: 5px; border: 1px solid var(--border-color);">
                </div>
                <div style="margin-bottom: 15px;">
                    <label style="display: block; margin-bottom: 5px; color: var(--text-color); font-weight: bold;">Last Name *</label>
                    <input type="text" name="last_name" required style="width: 100%; padding: 10px; border-radius: 5px; border: 1px solid var(--border-color);">
                </div>
                <div style="margin-bottom: 15px;">
                    <label style="display: block; margin-bottom: 5px; color: var(--text-color); font-weight: bold;">Username *</label>
                    <input type="text" name="nurse_username" required style="width: 100%; padding: 10px; border-radius: 5px; border: 1px solid var(--border-color);">
                </div>
                <div style="margin-bottom: 15px;">
                    <label style="display: block; margin-bottom: 5px; color: var(--text-color); font-weight: bold;">Password *</label>
                    <input type="password" name="nurse_password" required style="width: 100%; padding: 10px; border-radius: 5px; border: 1px solid var(--border-color);">
                </div>
                <div style="margin-bottom: 15px;">
                    <label style="display: block; margin-bottom: 5px; color: var(--text-color); font-weight: bold;">Email</label>
                    <input type="email" name="email" style="width: 100%; padding: 10px; border-radius: 5px; border: 1px solid var(--border-color);">
                </div>
                <div style="margin-bottom: 15px;">
                    <label style="display: block; margin-bottom: 5px; color: var(--text-color); font-weight: bold;">Phone</label>
                    <input type="text" name="phone" style="width: 100%; padding: 10px; border-radius: 5px; border: 1px solid var(--border-color);">
                </div>
                <div style="margin-bottom: 20px;">
                    <label style="display: block; margin-bottom: 5px; color: var(--text-color); font-weight: bold;">Position *</label>
                    <input type="text" name="nurse_position" required value="School Nurse" style="width: 100%; padding: 10px; border-radius: 5px; border: 1px solid var(--border-color);">
                </div>
                <div style="display: flex; gap: 10px; justify-content: flex-end;">
                    <button type="button" onclick="closeAddNurseModal()" style="padding: 10px 20px; background: #6c757d; color: white; border: none; border-radius: 5px; cursor: pointer;">
                        <i class="fa-solid fa-times"></i> Cancel
                    </button>
                    <button type="submit" style="padding: 10px 20px; background: var(--color1); color: white; border: none; border-radius: 5px; cursor: pointer; font-weight: bold;">
                        <i class="fa-solid fa-save"></i> Add Nurse
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
    function openAddNurseModal() {
        document.getElementById('addNurseModal').style.display = 'flex';
    }

    function closeAddNurseModal() {
        document.getElementById('addNurseModal').style.display = 'none';
        document.getElementById('addNurseForm').reset();
    }

    function toggleNurseStatus(nurseId, newStatus) {
        const action = newStatus == 1 ? 'activate' : 'deactivate';
        Swal.fire({
            title: 'Confirm Action',
            text: `Are you sure you want to ${action} this nurse account?`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: `Yes, ${action}!`,
            cancelButtonText: 'Cancel',
            confirmButtonColor: newStatus == 1 ? '#28a745' : '#dc3545'
        }).then((result) => {
            if (result.isConfirmed) {
                fetch('toggle_nurse_status.php', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                    body: `nurse_id=${nurseId}&status=${newStatus}`
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        Swal.fire('Success!', `Nurse account ${action}d successfully.`, 'success')
                        .then(() => location.reload());
                    } else {
                        Swal.fire('Error!', data.message || 'Failed to update status.', 'error');
                    }
                });
            }
        });
    }

    // Handle form submission
    document.getElementById('addNurseForm').addEventListener('submit', function(e) {
        e.preventDefault();
        const formData = new FormData(this);
        
        fetch('add_nurse.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                Swal.fire('Success!', 'New nurse added successfully!', 'success')
                .then(() => location.reload());
            } else {
                Swal.fire('Error!', data.message || 'Failed to add nurse.', 'error');
            }
        });
    });
    </script>
</body>
</html>
