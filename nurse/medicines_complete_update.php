<?php
// This file contains the complete updated sections for medicines.php
// Replace the corresponding sections in your medicines.php file

// ============= SECTION 1: Medicine Requests Tab (lines 136-186) =============
?>
<!-- Medicine Requests Section -->
<div id="med-requests-tab" class="tab-content" style="display:block;background:var(--background-color2);border-radius:0 0 8px 8px;padding:20px;color:var(--text-color);">
<div class="table-responsive" style="width:100%;padding:0;margin:0;">
<section class="medicine-requests-admin-section" style="margin:0;padding:0; color:var(--text-color);">
    <h2 style="margin-left:8px; color:var(--text-color);">Student Medicine Requests</h2>
    <div class="medicine-requests-admin-table-wrapper" style="padding:0;margin:0;">
        <?php
        // Pagination logic for Medicine Requests
        $req_limit = 10; // 10 rows per page as requested
        $req_page = isset($_GET['req_page']) ? max(1, intval($_GET['req_page'])) : 1;
        $req_offset = ($req_page - 1) * $req_limit;
        
        // Get total count
        $req_count_result = $conn->query("SELECT COUNT(*) as total FROM medicine_requests");
        $req_total_rows = $req_count_result->fetch_assoc()['total'];
        $req_total_pages = ceil($req_total_rows / $req_limit);
        
        // Get paginated results
        $req_query = "SELECT r.*, s.first_name, s.last_name, m.medicine_name 
                      FROM medicine_requests r 
                      JOIN student_tbl s ON r.student_id = s.student_id 
                      JOIN medicines_tbl m ON r.medicine_id = m.medicine_id 
                      ORDER BY r.requested_at DESC 
                      LIMIT $req_limit OFFSET $req_offset";
        $req_result = $conn->query($req_query);
        
        if ($req_result && $req_result->num_rows > 0): ?>
            <table class="table table-bordered table-striped table-hover table-dark" style="width:100%;margin:0;">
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
                    <tr data-request-id="<?php echo $req['request_id']; ?>">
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
            
            <!-- Pagination Controls for Medicine Requests -->
            <?php if ($req_total_pages > 1): ?>
            <div style="margin:18px 0; text-align:center;">
                <nav class="pagination-nav">
                    <?php if ($req_page > 1): ?>
                        <a href="?req_page=<?php echo $req_page-1; ?>" class="pagination-btn">&laquo; Prev</a>
                    <?php endif; ?>
                    
                    <?php 
                    // Show max 5 page numbers at a time
                    $start_page = max(1, $req_page - 2);
                    $end_page = min($req_total_pages, $req_page + 2);
                    
                    if ($start_page > 1): ?>
                        <a href="?req_page=1" class="pagination-btn">1</a>
                        <?php if ($start_page > 2): ?>
                            <span style="color: var(--text-color); padding: 0 8px;">...</span>
                        <?php endif; ?>
                    <?php endif; ?>
                    
                    <?php for ($i = $start_page; $i <= $end_page; $i++): ?>
                        <a href="?req_page=<?php echo $i; ?>" class="pagination-btn<?php if ($i == $req_page) echo ' active'; ?>"><?php echo $i; ?></a>
                    <?php endfor; ?>
                    
                    <?php if ($end_page < $req_total_pages): ?>
                        <?php if ($end_page < $req_total_pages - 1): ?>
                            <span style="color: var(--text-color); padding: 0 8px;">...</span>
                        <?php endif; ?>
                        <a href="?req_page=<?php echo $req_total_pages; ?>" class="pagination-btn"><?php echo $req_total_pages; ?></a>
                    <?php endif; ?>
                    
                    <?php if ($req_page < $req_total_pages): ?>
                        <a href="?req_page=<?php echo $req_page+1; ?>" class="pagination-btn">Next &raquo;</a>
                    <?php endif; ?>
                </nav>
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

<?php
// ============= SECTION 2: Medicine Management Tab Pagination (line 216) =============
// Change this line in the Medicine Management section:
// FROM: $limit = 5;
// TO:   $limit = 10; // Changed from 5 to 10 rows per page

// ============= SECTION 3: Updated JavaScript (replace lines 442-468) =============
?>
<script>
// Function to update the UI without page refresh - improved version
function updateRequestStatus(requestId, newStatus) {
    // Find the row with this request ID using data attribute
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
</script>
