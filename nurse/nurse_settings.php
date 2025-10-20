<?php
require '../config/db_connect.php';
session_start();

// Check if nurse is logged in, else redirect to login page
if (!isset($_SESSION['nurse_logged_in']) || $_SESSION['nurse_logged_in'] !== true) {
    header("Location: login.php");
    exit();
}

// Fetch nurse details from the database
$nurse_id = $_SESSION['nurse_id'];
$query = $conn->prepare("SELECT `nurse_id`, `nurse_username`, `nurse_password`, `first_name`, `middle_name`, `last_name`, `nurse_position`, `nurse_pic`, `email`, `phone` FROM `nurse_tbl` WHERE `nurse_id` = ?");
$query->bind_param("i", $nurse_id);
$query->execute();
$result = $query->get_result();
$nurse = $result->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="../system_images/ckcm_logo.png" type="image/x-icon">
    <title>Clinic Nurse | Settings CKCM, Inc.</title>
    <link rel="stylesheet" href="../css/main.css?v=<?php echo time(); ?>">
</head>

<body>
    <?php include 'side_nav.php'; ?>

    <!-- Main Content -->
    <div class="main-content">
        <?php include 'header.php'; ?>
        <div class="content">
            <form action="update_nurse.php" method="POST" enctype="multipart/form-data" class="nurse-form">
                <input type="hidden" name="nurse_id" value="<?php echo htmlspecialchars($nurse['nurse_id']); ?>">

                <div class="form-group" style="display:flex; flex-direction:column; align-items:center; gap: 5px;">
                    <label for="nurse_pic">Profile Picture:</label>
                    <img src="../admin_pic/<?php echo htmlspecialchars($nurse['nurse_pic']); ?>" alt="Nurse Picture" class="nurse-pic-preview">
                    <input type="file" id="nurse_pic" name="nurse_pic" accept="image/*">
                </div>

                <div class="form-group">
                    <label for="first_name">First Name:</label>
                    <input type="text" id="first_name" name="first_name" value="<?php echo htmlspecialchars($nurse['first_name']); ?>" required>
                </div>

                <div class="form-group">
                    <label for="middle_name">Middle Name:</label>
                    <input type="text" id="middle_name" name="middle_name" value="<?php echo htmlspecialchars($nurse['middle_name']); ?>">
                </div>

                <div class="form-group">
                    <label for="last_name">Last Name:</label>
                    <input type="text" id="last_name" name="last_name" value="<?php echo htmlspecialchars($nurse['last_name']); ?>" required>
                </div>

                <div class="form-group">
                    <label for="nurse_position">Position:</label>
                    <input type="text" id="nurse_position" name="nurse_position" value="<?php echo htmlspecialchars($nurse['nurse_position']); ?>" required>
                </div>

                <div class="form-group">
                    <label for="email">Email Address:</label>
                    <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($nurse['email'] ?? ''); ?>" placeholder="Enter your email address">
                </div>

                <div class="form-group">
                    <label for="phone">Phone Number:</label>
                    <input type="text" id="phone" name="phone" value="<?php echo htmlspecialchars($nurse['phone'] ?? ''); ?>" placeholder="Enter your phone number">
                </div>

                <div class="form-group">
                    <label for="nurse_username">Username:</label>
                    <input type="text" id="nurse_username" name="nurse_username" value="<?php echo htmlspecialchars($nurse['nurse_username']); ?>" required>
                </div>

                <div class="form-group">
                    <label for="nurse_password">Password:</label>
                    <input type="password" id="nurse_password" name="nurse_password" value="<?php echo htmlspecialchars($nurse['nurse_password']); ?>" required>
                </div>

                <button type="submit" class="btn-save"><i class="fa-solid fa-floppy-disk"></i> Save Changes</button>
            </form>
        </div>
    </div>
</body>

</html>




<style>
    /* Main Content */
    .main-content {
        display: flex;
        flex-direction: column;
        width: 100%;
    }

    .content {
        overflow-y: scroll;
        width: 100%;
        height: calc(100% - 50px);
        background: var(--color4);
    }
</style>


<style>
    .nurse-form {
        display: flex;
        flex-direction: column;
        width: 100%;
        margin: auto;
        padding: 20px;
        gap: 5px;
        border-top: 0;

    }

    .form-group {
        margin-bottom: 15px;
    }

    .form-group label {
        display: block;
        margin-bottom: 5px;
        font-weight: bold;
        font-size: 1.2rem;
        color: var(--text-color);
    }

    .form-group input {
        width: 100%;
        padding: 8px;
     
    }


    .nurse-pic-preview {
        display: block;
        width: 100px;
        height: 100px;
        object-fit: cover;
        margin-bottom: 10px;
        border-radius: 50%;
    }

    .btn-save {
        display: inline-block;
        padding: 10px 20px;
        background: var(--color3);
        color: white;
        border: none;
        border-radius: 5px;
        cursor: pointer;
        font-size: 1.2rem;
    }

    .btn-save:hover {
        background: var(--color3b);
    }
</style>




<?php if (isset($_SESSION['message'])): ?>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        Swal.fire({
            icon: '<?php echo $_SESSION['message_type']; ?>',
            title: '<?php echo $_SESSION['message_type'] === "success" ? "Success" : "Error"; ?>',
            text: '<?php echo $_SESSION['message']; ?>'
        });
    </script>
    <?php unset($_SESSION['message'], $_SESSION['message_type']); ?>
<?php endif; ?>
