<?php
$current_page = 'rooms';
$page_title = 'Study Rooms Management';
require_once 'template_start.php';

$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'add' || $action === 'edit') {
        $data = [
            'name' => trim($_POST['name']),
            'room_number' => trim($_POST['room_number']),
            'floor' => trim($_POST['floor']),
            'capacity' => intval($_POST['capacity']),
            'description' => trim($_POST['description']),
            'status' => $_POST['status'] ?? 'active'
        ];
        
        if ($action === 'add') {
            $db->insert('rooms', $data);
            $message = 'Room added successfully!';
        } else {
            $id = intval($_POST['id']);
            $db->update('rooms', $data, 'id = ?', [$id]);
            $message = 'Room updated successfully!';
        }
    } elseif ($action === 'approve') {
        $id = intval($_POST['id']);
        $db->update('room_reservations', ['status' => 'approved'], 'id = ?', [$id]);
        $message = 'Reservation approved!';
    } elseif ($action === 'cancel') {
        $id = intval($_POST['id']);
        $db->update('room_reservations', ['status' => 'cancelled'], 'id = ?', [$id]);
        $message = 'Reservation cancelled!';
    }
}

$rooms = $db->fetchAll("SELECT * FROM rooms ORDER BY name");
$reservations = $db->fetchAll("SELECT r.*, rm.name as room_name, u.name as user_name 
    FROM room_reservations r 
    JOIN rooms rm ON r.room_id = rm.id 
    JOIN users u ON r.user_id = u.id 
    WHERE r.status = 'pending'
    ORDER BY r.reservation_date ASC");
?>

<div class="admin-header">
    <div>
        <h1><i class="fas fa-door-open"></i> Study Rooms</h1>
        <p class="breadcrumb">Home / Services / Study Rooms</p>
    </div>
</div>

<?php if ($message): ?>
<div class="alert alert-success"><i class="fas fa-check-circle"></i> <?= htmlspecialchars($message) ?></div>
<?php endif; ?>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;">
    <div class="admin-card">
        <div class="card-header">
            <h3><i class="fas fa-clock"></i> Pending Reservations (<?= count($reservations) ?>)</h3>
        </div>
        <?php if (empty($reservations)): ?>
        <p style="padding:20px;text-align:center;color:#9ca3af;">No pending reservations</p>
        <?php else: ?>
        <table class="data-table">
            <thead>
                <tr>
                    <th>Room</th>
                    <th>Member</th>
                    <th>Date</th>
                    <th>Time</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($reservations as $r): ?>
                <tr>
                    <td><?= htmlspecialchars($r['room_name']) ?></td>
                    <td><?= htmlspecialchars($r['user_name']) ?></td>
                    <td><?= date('M d, Y', strtotime($r['reservation_date'])) ?></td>
                    <td><?= date('g:i A', strtotime($r['start_time'])) ?> - <?= date('g:i A', strtotime($r['end_time'])) ?></td>
                    <td>
                        <div style="display:flex;gap:5px;">
                            <form method="POST" style="display:inline;">
                                <input type="hidden" name="action" value="approve">
                                <input type="hidden" name="id" value="<?= $r['id'] ?>">
                                <button type="submit" class="btn btn-sm btn-success"><i class="fas fa-check"></i></button>
                            </form>
                            <form method="POST" style="display:inline;">
                                <input type="hidden" name="action" value="cancel">
                                <input type="hidden" name="id" value="<?= $r['id'] ?>">
                                <button type="submit" class="btn btn-sm" style="background:#ef4444;color:white;"><i class="fas fa-times"></i></button>
                            </form>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
    
    <div class="admin-card">
        <div class="card-header">
            <h3><i class="fas fa-building"></i> All Rooms (<?= count($rooms) ?>)</h3>
        </div>
        <?php if (empty($rooms)): ?>
        <p style="padding:20px;text-align:center;color:#9ca3af;">No rooms configured</p>
        <?php else: ?>
        <table class="data-table">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Room #</th>
                    <th>Floor</th>
                    <th>Capacity</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rooms as $room): ?>
                <tr>
                    <td><?= htmlspecialchars($room['name']) ?></td>
                    <td><?= htmlspecialchars($room['room_number'] ?? 'N/A') ?></td>
                    <td><?= htmlspecialchars($room['floor'] ?? 'N/A') ?></td>
                    <td><?= $room['capacity'] ?> people</td>
                    <td>
                        <?php if ($room['status'] === 'active'): ?>
                            <span class="badge badge-success">Active</span>
                        <?php else: ?>
                            <span class="badge badge-danger">Inactive</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>
</div>

<?php require_once 'template_end.php'; ?>
