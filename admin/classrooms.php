<?php
/**
 * Classroom Database Management (CRUD)
 * Smart Classroom and Schedule Management System (SCSMS)
 */

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

require_role('admin');
$pdo = getDBConnection();

$error = '';
$success = '';

// Handle Delete
if (isset($_GET['delete_id'])) {
    $delId = (int)$_GET['delete_id'];
    try {
        $stmt = $pdo->prepare("DELETE FROM classrooms WHERE id = ?");
        $stmt->execute([$delId]);
        $_SESSION['flash_success'] = 'Classroom deleted successfully.';
        header('Location: ' . BASE_URL . 'admin/classrooms.php');
        exit;
    } catch (Exception $e) {
        $error = 'Cannot delete classroom: ' . $e->getMessage();
    }
}

// Handle Status Toggle (Active <-> Maintenance)
if (isset($_GET['toggle_status_id'])) {
    $toggleId = (int)$_GET['toggle_status_id'];
    $stmt = $pdo->prepare("SELECT status, room_number FROM classrooms WHERE id = ?");
    $stmt->execute([$toggleId]);
    $curr = $stmt->fetch();
    if ($curr) {
        $newStatus = ($curr['status'] === 'active') ? 'maintenance' : 'active';
        $updateStmt = $pdo->prepare("UPDATE classrooms SET status = ? WHERE id = ?");
        $updateStmt->execute([$newStatus, $toggleId]);
        $_SESSION['flash_success'] = "Room {$curr['room_number']} status changed to " . ucfirst($newStatus) . ".";
        header('Location: ' . BASE_URL . 'admin/classrooms.php');
        exit;
    }
}

// Handle Add / Edit Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_classroom'])) {
    $roomId = !empty($_POST['classroom_id']) ? (int)$_POST['classroom_id'] : null;
    $roomNumber = trim($_POST['room_number'] ?? '');
    $building = trim($_POST['building'] ?? '');
    $floor = trim($_POST['floor'] ?? '');
    $capacity = (int)($_POST['capacity'] ?? 0);
    $projector = isset($_POST['projector']) ? 1 : 0;
    $ac = isset($_POST['ac']) ? 1 : 0;
    $computer = isset($_POST['computer']) ? 1 : 0;
    $whiteboard = isset($_POST['whiteboard']) ? 1 : 0;
    $status = in_array($_POST['status'] ?? '', ['active', 'maintenance']) ? $_POST['status'] : 'active';

    if (empty($roomNumber) || empty($building) || $capacity <= 0) {
        $error = 'Please fill all required fields with valid values.';
    } else {
        try {
            if ($roomId) {
                // Update
                $stmt = $pdo->prepare("
                    UPDATE classrooms 
                    SET room_number = ?, building = ?, floor = ?, capacity = ?, projector = ?, ac = ?, computer = ?, whiteboard = ?, status = ?
                    WHERE id = ?
                ");
                $stmt->execute([$roomNumber, $building, $floor, $capacity, $projector, $ac, $computer, $whiteboard, $status, $roomId]);
                $_SESSION['flash_success'] = "Classroom {$roomNumber} updated successfully!";
            } else {
                // Insert
                $stmt = $pdo->prepare("
                    INSERT INTO classrooms (room_number, building, floor, capacity, projector, ac, computer, whiteboard, status)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([$roomNumber, $building, $floor, $capacity, $projector, $ac, $computer, $whiteboard, $status]);
                $_SESSION['flash_success'] = "Classroom {$roomNumber} created successfully!";
            }
            header('Location: ' . BASE_URL . 'admin/classrooms.php');
            exit;
        } catch (PDOException $e) {
            if ($e->getCode() == 23000) {
                $error = "A classroom with the number '{$roomNumber}' already exists.";
            } else {
                $error = "Database Error: " . $e->getMessage();
            }
        }
    }
}

// Fetch all classrooms
$classrooms = $pdo->query("SELECT * FROM classrooms ORDER BY building ASC, room_number ASC")->fetchAll();

$pageTitle = 'Classroom Database';
$pageSubtitle = 'Create, update, and monitor all departmental rooms and multimedia facilities';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div class="d-flex align-items-center gap-2">
        <div class="input-group" style="max-width: 320px;">
            <span class="input-group-text bg-white border-end-0 text-muted"><i class="fa-solid fa-magnifying-glass"></i></span>
            <input type="text" class="form-control border-start-0" placeholder="Filter classrooms..." data-table-search="#classroomsTable">
        </div>
    </div>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#classroomModal" onclick="resetForm()">
        <i class="fa-solid fa-plus me-2"></i>Add New Classroom
    </button>
</div>

<?php if ($error): ?>
    <div class="alert alert-danger d-flex align-items-center mb-3">
        <i class="fa-solid fa-circle-exclamation me-2"></i><?= htmlspecialchars($error) ?>
    </div>
<?php endif; ?>

<div class="card card-modern border-0">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0" id="classroomsTable">
                <thead class="table-light small">
                    <tr>
                        <th>Room Number</th>
                        <th>Location</th>
                        <th>Capacity</th>
                        <th>Equipment &amp; Facilities</th>
                        <th>Operating Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($classrooms)): ?>
                        <tr><td colspan="6" class="text-center py-4 text-muted">No classrooms found.</td></tr>
                    <?php else: ?>
                        <?php foreach ($classrooms as $room): ?>
                            <tr>
                                <td>
                                    <div class="fw-bold text-dark fs-6"><?= htmlspecialchars($room['room_number']) ?></div>
                                    <span class="text-muted small">ID: #<?= $room['id'] ?></span>
                                </td>
                                <td>
                                    <div class="fw-medium text-dark small"><?= htmlspecialchars($room['building']) ?></div>
                                    <span class="text-muted" style="font-size:0.75rem;"><?= htmlspecialchars($room['floor']) ?></span>
                                </td>
                                <td>
                                    <div class="fw-bold small"><?= $room['capacity'] ?> Seats</div>
                                </td>
                                <td>
                                    <div class="d-flex flex-wrap gap-1">
                                        <?php if ($room['projector']): ?>
                                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle" title="Projector Available"><i class="fa-solid fa-video me-1"></i>Projector</span>
                                        <?php endif; ?>
                                        <?php if ($room['ac']): ?>
                                            <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle" title="Air Conditioned"><i class="fa-solid fa-snowflake me-1"></i>AC</span>
                                        <?php endif; ?>
                                        <?php if ($room['computer']): ?>
                                            <span class="badge bg-secondary-subtle text-secondary border" title="Computer Lab Facility"><i class="fa-solid fa-desktop me-1"></i>PC Lab</span>
                                        <?php endif; ?>
                                        <?php if ($room['whiteboard']): ?>
                                            <span class="badge bg-light text-muted border" title="Whiteboard"><i class="fa-solid fa-chalkboard me-1"></i>Board</span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td>
                                    <a href="<?= BASE_URL ?>admin/classrooms.php?toggle_status_id=<?= $room['id'] ?>" class="text-decoration-none" title="Click to toggle status">
                                        <?= get_status_badge($room['status']) ?>
                                    </a>
                                </td>
                                <td class="text-end">
                                    <button class="btn btn-sm btn-outline-secondary me-1" onclick='editRoom(<?= json_encode($room) ?>)'>
                                        <i class="fa-solid fa-pen-to-square"></i>
                                    </button>
                                    <a href="<?= BASE_URL ?>admin/classrooms.php?delete_id=<?= $room['id'] ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Are you sure you want to delete room <?= htmlspecialchars($room['room_number']) ?>? Associated schedules and bookings will also be removed.')">
                                        <i class="fa-solid fa-trash-can"></i>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add / Edit Modal -->
<div class="modal fade" id="classroomModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 16px;">
            <div class="modal-header border-bottom py-3">
                <h5 class="modal-title fw-bold" id="modalTitle">Add Classroom</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <input type="hidden" name="save_classroom" value="1">
                <input type="hidden" name="classroom_id" id="editClassroomId" value="">

                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Room Number / Identifier <span class="text-danger">*</span></label>
                        <input type="text" name="room_number" id="roomNumberInput" class="form-control" placeholder="e.g. Room 204 or Lab 102" required>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Building <span class="text-danger">*</span></label>
                            <input type="text" name="building" id="buildingInput" class="form-control" placeholder="Academic Complex" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Floor</label>
                            <input type="text" name="floor" id="floorInput" class="form-control" placeholder="2nd Floor" required>
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Seating Capacity <span class="text-danger">*</span></label>
                            <input type="number" name="capacity" id="capacityInput" class="form-control" min="1" placeholder="50" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Initial Status</label>
                            <select name="status" id="statusSelect" class="form-select">
                                <option value="active">Active (Available)</option>
                                <option value="maintenance">Under Maintenance</option>
                            </select>
                        </div>
                    </div>

                    <label class="form-label small fw-semibold mb-2">Available Equipment &amp; Features</label>
                    <div class="p-3 bg-light rounded-3 border">
                        <div class="row g-2">
                            <div class="col-6">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="projector" id="checkProjector">
                                    <label class="form-check-label small" for="checkProjector">Multimedia Projector</label>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="ac" id="checkAc">
                                    <label class="form-check-label small" for="checkAc">Air Conditioner (AC)</label>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="computer" id="checkComputer">
                                    <label class="form-check-label small" for="checkComputer">Computers / Workstations</label>
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="whiteboard" id="checkWhiteboard" checked>
                                    <label class="form-check-label small" for="checkWhiteboard">Whiteboard</label>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="modal-footer border-top py-3">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="fa-solid fa-floppy-disk me-1"></i>Save Classroom</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function resetForm() {
    document.getElementById('modalTitle').innerText = 'Add New Classroom';
    document.getElementById('editClassroomId').value = '';
    document.getElementById('roomNumberInput').value = '';
    document.getElementById('buildingInput').value = '';
    document.getElementById('floorInput').value = '';
    document.getElementById('capacityInput').value = '';
    document.getElementById('statusSelect').value = 'active';
    document.getElementById('checkProjector').checked = false;
    document.getElementById('checkAc').checked = false;
    document.getElementById('checkComputer').checked = false;
    document.getElementById('checkWhiteboard').checked = true;
}

function editRoom(room) {
    document.getElementById('modalTitle').innerText = 'Edit Classroom ' + room.room_number;
    document.getElementById('editClassroomId').value = room.id;
    document.getElementById('roomNumberInput').value = room.room_number;
    document.getElementById('buildingInput').value = room.building;
    document.getElementById('floorInput').value = room.floor;
    document.getElementById('capacityInput').value = room.capacity;
    document.getElementById('statusSelect').value = room.status;
    document.getElementById('checkProjector').checked = parseInt(room.projector) === 1;
    document.getElementById('checkAc').checked = parseInt(room.ac) === 1;
    document.getElementById('checkComputer').checked = parseInt(room.computer) === 1;
    document.getElementById('checkWhiteboard').checked = parseInt(room.whiteboard) === 1;

    const modal = new bootstrap.Modal(document.getElementById('classroomModal'));
    modal.show();
}
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
