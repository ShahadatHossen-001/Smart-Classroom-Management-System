<?php
/**
 * Room Booking Requests Review & Approval
 * Smart Classroom and Schedule Management System (SCSMS)
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

require_role('admin');
ensure_cr_schema_ready();
$pdo = getDBConnection();

// Handle Approve / Reject Actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action_booking'])) {
    $bookingId = (int)$_POST['booking_id'];
    $decision = in_array($_POST['decision'], ['approved', 'rejected']) ? $_POST['decision'] : 'pending';
    $remarks = trim($_POST['admin_remarks'] ?? '');

    // Get booking details
    $stmt = $pdo->prepare("SELECT b.*, r.room_number, u.name as requester_name, u.role as requester_role FROM bookings b JOIN classrooms r ON b.classroom_id = r.id JOIN users u ON b.user_id = u.id WHERE b.id = ?");
    $stmt->execute([$bookingId]);
    $booking = $stmt->fetch();

    if ($booking) {
        // If approving, re-verify conflict in case another booking was approved in the meantime
        if ($decision === 'approved') {
            $conflict = check_booking_conflict($booking['classroom_id'], $booking['date'], $booking['start_time'], $booking['end_time'], $bookingId);
            if ($conflict['has_conflict']) {
                $_SESSION['flash_error'] = "Cannot approve booking: " . $conflict['reason'];
                header('Location: ' . BASE_URL . 'admin/bookings.php');
                exit;
            }
        }

        $update = $pdo->prepare("UPDATE bookings SET status = ?, admin_remarks = ? WHERE id = ?");
        $update->execute([$decision, $remarks, $bookingId]);

        // Send Notification to CR / requester
        $notifMsg = "Your booking request for {$booking['room_number']} on " . date('M d, Y', strtotime($booking['date'])) . " has been " . strtoupper($decision) . ".";
        if ($remarks) {
            $notifMsg .= " Note: {$remarks}";
        }
        $notifLink = ($booking['requester_role'] === 'student') ? 'student/index.php#booking-history' : 'notifications.php';
        create_notification($booking['user_id'], $notifMsg, 'booking', $notifLink);

        $_SESSION['flash_success'] = "Booking #{$bookingId} marked as " . ucfirst($decision) . " successfully.";
        header('Location: ' . BASE_URL . 'admin/bookings.php');
        exit;
    }
}

// Filter by status
$statusFilter = $_GET['status'] ?? '';
$sql = "
    SELECT b.*, r.room_number, r.building, r.capacity,
           u.name as requester_name, u.email as requester_email, u.role as requester_role, u.is_cr,
           COALESCE(b.cr_department, u.cr_department) as req_department,
           COALESCE(b.cr_batch, u.cr_batch) as req_batch,
           COALESCE(b.cr_semester, u.cr_semester) as req_semester,
           COALESCE(b.cr_section, u.cr_section) as req_section
    FROM bookings b
    JOIN classrooms r ON b.classroom_id = r.id
    JOIN users u ON b.user_id = u.id
    WHERE 1=1
";
$params = [];
if (!empty($statusFilter)) {
    $sql .= " AND b.status = ?";
    $params[] = $statusFilter;
}
$sql .= " ORDER BY FIELD(b.status, 'pending', 'approved', 'rejected'), b.date ASC, b.start_time ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$bookings = $stmt->fetchAll();

$pageTitle = 'Room Booking Approvals';
$pageSubtitle = 'Review, approve, or reject classroom booking requests submitted by CRs';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div class="d-flex align-items-center gap-2">
        <a href="<?= BASE_URL ?>admin/bookings.php" class="btn btn-sm <?= empty($statusFilter) ? 'btn-primary' : 'btn-light border' ?>">All</a>
        <a href="<?= BASE_URL ?>admin/bookings.php?status=pending" class="btn btn-sm <?= $statusFilter === 'pending' ? 'btn-warning text-dark' : 'btn-light border' ?>">Pending</a>
        <a href="<?= BASE_URL ?>admin/bookings.php?status=approved" class="btn btn-sm <?= $statusFilter === 'approved' ? 'btn-success' : 'btn-light border' ?>">Approved</a>
        <a href="<?= BASE_URL ?>admin/bookings.php?status=rejected" class="btn btn-sm <?= $statusFilter === 'rejected' ? 'btn-danger' : 'btn-light border' ?>">Rejected</a>
    </div>
</div>

<div class="card card-modern border-0">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light small">
                    <tr>
                        <th>Booking ID</th>
                        <th>Requested By</th>
                        <th>Classroom</th>
                        <th>Date &amp; Time Slot</th>
                        <th>Purpose &amp; Attendees</th>
                        <th>Status</th>
                        <th class="text-end">Review</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($bookings)): ?>
                        <tr>
                            <td colspan="7" class="text-center py-5 text-muted">
                                <i class="fa-solid fa-calendar-xmark fs-2 opacity-50 mb-2"></i>
                                <p class="mb-0">No booking requests found.</p>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($bookings as $b): ?>
                            <tr>
                                <td>
                                    <span class="fw-bold text-dark small">#BK-<?= $b['id'] ?></span>
                                    <div class="text-muted" style="font-size: 0.72rem;"><?= date('M d, H:i', strtotime($b['created_at'])) ?></div>
                                </td>
                                <td>
                                    <div class="fw-semibold small text-dark"><?= htmlspecialchars($b['requester_name']) ?></div>
                                    <?php if ($b['requester_role'] === 'student'): ?>
                                        <span class="badge bg-info text-dark" style="font-size:0.68rem;">CR</span>
                                        <div class="text-muted" style="font-size:0.72rem;">
                                            <?= htmlspecialchars($b['req_batch'] ?: '') ?>
                                            <?= $b['req_section'] ? ' • ' . htmlspecialchars($b['req_section']) : '' ?>
                                        </div>
                                    <?php else: ?>
                                        <span class="badge bg-light text-secondary border" style="font-size:0.7rem;"><?= ucfirst($b['requester_role']) ?></span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle">
                                        <?= htmlspecialchars($b['room_number']) ?>
                                    </span>
                                    <div class="text-muted" style="font-size:0.72rem;"><?= htmlspecialchars($b['building']) ?></div>
                                </td>
                                <td>
                                    <div class="fw-medium small"><?= date('D, M d, Y', strtotime($b['date'])) ?></div>
                                    <div class="text-muted" style="font-size:0.75rem;"><?= format_time($b['start_time']) ?> - <?= format_time($b['end_time']) ?></div>
                                </td>
                                <td>
                                    <div class="small fw-semibold text-dark"><?= htmlspecialchars($b['purpose']) ?></div>
                                    <span class="text-muted" style="font-size:0.75rem;">Expected: <?= $b['expected_attendance'] ?> people</span>
                                    <?php if ($b['admin_remarks']): ?>
                                        <div class="text-info-emphasis mt-1 small bg-light p-1 rounded border" style="font-size:0.75rem;">
                                            <em>Remark: <?= htmlspecialchars($b['admin_remarks']) ?></em>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?= get_status_badge($b['status']) ?>
                                </td>
                                <td class="text-end">
                                    <button class="btn btn-sm btn-primary" onclick='openReviewModal(<?= json_encode($b) ?>)'>
                                        <?= $b['status'] === 'pending' ? 'Review' : 'Update' ?>
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Review & Decision Modal -->
<div class="modal fade" id="reviewBookingModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 16px;">
            <div class="modal-header border-bottom py-3">
                <h5 class="modal-title fw-bold">Review Booking Request</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <input type="hidden" name="action_booking" value="1">
                <input type="hidden" name="booking_id" id="modalBookingId" value="">

                <div class="modal-body p-4">
                    <div class="card bg-light border-0 p-3 mb-3 small">
                        <div class="d-flex justify-content-between mb-1">
                            <span class="text-muted">Requester:</span>
                            <span class="fw-bold" id="modalRequester"></span>
                        </div>
                        <div class="d-flex justify-content-between mb-1">
                            <span class="text-muted">Classroom:</span>
                            <span class="fw-bold" id="modalRoom"></span>
                        </div>
                        <div class="d-flex justify-content-between mb-1">
                            <span class="text-muted">Date &amp; Time:</span>
                            <span class="fw-bold" id="modalDateTime"></span>
                        </div>
                        <div class="d-flex justify-content-between">
                            <span class="text-muted">Purpose:</span>
                            <span class="fw-bold" id="modalPurpose"></span>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Administrative Decision <span class="text-danger">*</span></label>
                        <select name="decision" id="modalDecision" class="form-select" required>
                            <option value="approved">Approve Booking</option>
                            <option value="rejected">Reject Booking</option>
                            <option value="pending">Keep as Pending</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Remarks / Feedback for CR</label>
                        <textarea name="admin_remarks" id="modalRemarks" class="form-control" rows="3" placeholder="e.g. Approved. Keys can be collected from academic office."></textarea>
                    </div>
                </div>

                <div class="modal-footer border-top py-3">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary"><i class="fa-solid fa-floppy-disk me-1"></i>Save Decision</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function openReviewModal(b) {
    document.getElementById('modalBookingId').value = b.id;
    const roleLabel = b.requester_role === 'student'
        ? 'CR' + (b.req_batch ? ' • ' + b.req_batch + (b.req_section ? ' (' + b.req_section + ')' : '') : '')
        : b.requester_role;
    document.getElementById('modalRequester').innerText = b.requester_name + ' (' + roleLabel + ')';
    document.getElementById('modalRoom').innerText = b.room_number + ' - ' + b.building;
    document.getElementById('modalDateTime').innerText = b.date + ' | ' + b.start_time + ' - ' + b.end_time;
    document.getElementById('modalPurpose').innerText = b.purpose + ' (' + b.expected_attendance + ' attendees)';
    document.getElementById('modalDecision').value = b.status === 'pending' ? 'approved' : b.status;
    document.getElementById('modalRemarks').value = b.admin_remarks || '';

    const modal = new bootstrap.Modal(document.getElementById('reviewBookingModal'));
    modal.show();
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
