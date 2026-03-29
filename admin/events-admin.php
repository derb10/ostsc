<?php
$current_page = 'events';
$page_title = 'Event Management';
require_once 'template_start.php';

$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'add' || $action === 'edit') {
        $data = [
            'title' => trim($_POST['title']),
            'description' => trim($_POST['description']),
            'event_date' => $_POST['event_date'],
            'start_time' => $_POST['start_time'],
            'end_time' => $_POST['end_time'],
            'location' => trim($_POST['location']),
            'organizer' => trim($_POST['organizer']),
            'max_participants' => intval($_POST['max_participants']) ?: null,
            'status' => $_POST['status'] ?? 'upcoming'
        ];
        
        if ($action === 'add') {
            $db->insert('events', $data);
            $message = 'Event added successfully!';
        } else {
            $id = intval($_POST['id']);
            $db->update('events', $data, 'id = ?', [$id]);
            $message = 'Event updated successfully!';
        }
    }
}

if (isset($_GET['add'])) {
    $event = null;
} elseif (isset($_GET['edit'])) {
    $event = $db->fetchOne("SELECT * FROM events WHERE id = ?", [intval($_GET['edit'])]);
}

$events = $db->fetchAll("SELECT e.*, 
    (SELECT COUNT(*) FROM event_registrations WHERE event_id = e.id) as reg_count 
    FROM events e ORDER BY e.event_date DESC LIMIT 100");

$selected_event = null;
$registrations = [];
if (isset($_GET['view_registrations'])) {
    $selected_event = $db->fetchOne("SELECT * FROM events WHERE id = ?", [intval($_GET['view_registrations'])]);
    $registrations = $db->fetchAll("SELECT er.*, u.name, u.email 
        FROM event_registrations er 
        JOIN users u ON er.user_id = u.id 
        WHERE er.event_id = ? ORDER BY er.created_at DESC", [intval($_GET['view_registrations'])]);
}
?>

<div class="admin-header">
    <div>
        <h1><i class="fas fa-calendar-alt"></i> Events</h1>
        <p class="breadcrumb">Home / Services / Events</p>
    </div>
    <div class="header-actions">
        <a href="events-admin.php?add=1" class="btn btn-primary"><i class="fas fa-plus"></i> Add Event</a>
    </div>
</div>

<?php if ($message): ?>
<div class="alert alert-success"><i class="fas fa-check-circle"></i> <?= htmlspecialchars($message) ?></div>
<?php endif; ?>

<?php if (isset($_GET['add']) || isset($event)): ?>

<div class="admin-card">
    <div class="card-header">
        <h3><i class="fas fa-calendar-plus"></i> <?= $event ? 'Edit Event' : 'Add New Event' ?></h3>
        <a href="events-admin.php" class="btn btn-sm btn-dark"><i class="fas fa-arrow-left"></i> Cancel</a>
    </div>
    
    <form method="POST">
        <input type="hidden" name="action" value="<?= $event ? 'edit' : 'add' ?>">
        <?php if ($event): ?><input type="hidden" name="id" value="<?= $event['id'] ?>"><?php endif; ?>
        
        <div class="form-group">
            <label>Event Title *</label>
            <input type="text" name="title" required value="<?= htmlspecialchars($event['title'] ?? '') ?>">
        </div>
        
        <div class="form-group">
            <label>Description</label>
            <textarea name="description" rows="3"><?= htmlspecialchars($event['description'] ?? '') ?></textarea>
        </div>
        
        <div class="form-row">
            <div class="form-group">
                <label>Date *</label>
                <input type="date" name="event_date" required value="<?= htmlspecialchars($event['event_date'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label>Start Time</label>
                <input type="time" name="start_time" value="<?= htmlspecialchars($event['start_time'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label>End Time</label>
                <input type="time" name="end_time" value="<?= htmlspecialchars($event['end_time'] ?? '') ?>">
            </div>
        </div>
        
        <div class="form-row">
            <div class="form-group">
                <label>Location</label>
                <input type="text" name="location" value="<?= htmlspecialchars($event['location'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label>Organizer</label>
                <input type="text" name="organizer" value="<?= htmlspecialchars($event['organizer'] ?? '') ?>">
            </div>
        </div>
        
        <div class="form-row">
            <div class="form-group">
                <label>Max Participants</label>
                <input type="number" name="max_participants" value="<?= htmlspecialchars($event['max_participants'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label>Status</label>
                <select name="status">
                    <option value="upcoming" <?= ($event['status'] ?? '') === 'upcoming' ? 'selected' : '' ?>>Upcoming</option>
                    <option value="completed" <?= ($event['status'] ?? '') === 'completed' ? 'selected' : '' ?>>Completed</option>
                    <option value="cancelled" <?= ($event['status'] ?? '') === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
                </select>
            </div>
        </div>
        
        <div class="form-group">
            <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> <?= $event ? 'Update Event' : 'Add Event' ?></button>
        </div>
    </form>
</div>

<?php else: ?>

<div class="admin-card">
    <table class="data-table">
        <thead>
            <tr>
                <th>Title</th>
                <th>Date</th>
                <th>Time</th>
                <th>Registrations</th>
                <th>Status</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($events as $e): ?>
            <tr>
                <td><?= htmlspecialchars($e['title']) ?></td>
                <td><?= date('M d, Y', strtotime($e['event_date'])) ?></td>
                <td><?= $e['start_time'] ? date('g:i A', strtotime($e['start_time'])) : 'N/A' ?></td>
                <td>
                    <span class="badge" style="background: #dbeafe; color: #1e40af;">
                        <?= $e['reg_count'] ?><?= $e['max_participants'] ? '/'.$e['max_participants'] : '' ?> registered
                    </span>
                </td>
                <td>
                    <?php if ($e['status'] === 'upcoming'): ?>
                        <span class="badge badge-info">Upcoming</span>
                    <?php elseif ($e['status'] === 'completed'): ?>
                        <span class="badge badge-success">Completed</span>
                    <?php else: ?>
                        <span class="badge badge-danger">Cancelled</span>
                    <?php endif; ?>
                </td>
                <td>
                    <div style="display:flex;gap:8px;">
                        <a href="events-admin.php?view_registrations=<?= $e['id'] ?>" class="btn btn-sm" style="background:#dbeafe;color:#1e40af;"><i class="fas fa-users"></i></a>
                        <a href="events-admin.php?edit=<?= $e['id'] ?>" class="btn btn-sm btn-dark"><i class="fas fa-edit"></i></a>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php if (empty($events)): ?>
            <tr><td colspan="6" style="text-align:center;padding:40px;color:#9ca3af;">
                <i class="fas fa-calendar" style="font-size:2rem;margin-bottom:10px;display:block;"></i>
                No events yet. <a href="events-admin.php?add=1">Add the first event</a>
            </td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php if ($selected_event): ?>
<div class="admin-card" style="margin-top: 24px;">
    <div class="card-header">
        <h3><i class="fas fa-users"></i> Registrations for: <?= htmlspecialchars($selected_event['title']) ?></h3>
        <a href="events-admin.php" class="btn btn-sm btn-dark"><i class="fas fa-arrow-left"></i> Back</a>
    </div>
    <?php if (empty($registrations)): ?>
    <p style="padding: 40px; text-align: center; color: #9ca3af;">
        <i class="fas fa-users" style="font-size: 2rem; display: block; margin-bottom: 10px;"></i>
        No registrations yet for this event.
    </p>
    <?php else: ?>
    <table class="data-table">
        <thead>
            <tr>
                <th>Name</th>
                <th>Email</th>
                <th>Registration Date</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($registrations as $reg): ?>
            <tr>
                <td><?= htmlspecialchars($reg['name']) ?></td>
                <td><?= htmlspecialchars($reg['email']) ?></td>
                <td><?= date('M d, Y g:i A', strtotime($reg['created_at'])) ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</div>
<?php endif; ?>

<?php endif; ?>

<?php require_once 'template_end.php'; ?>
