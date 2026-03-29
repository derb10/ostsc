<?php
$current_page = 'member-cards';
$page_title = 'Member Cards';
require_once 'template_start.php';

$members = $db->fetchAll("SELECT * FROM users WHERE role = 'member' AND status = 'active' ORDER BY name");
$selected_member = null;
if (isset($_GET['id'])) {
    $selected_member = $db->fetchOne("SELECT * FROM users WHERE id = ?", [intval($_GET['id'])]);
}
?>

<div class="admin-header">
    <div>
        <h1><i class="fas fa-id-card"></i> Member Cards</h1>
        <p class="breadcrumb">Home / Members / Cards</p>
    </div>
</div>

<div class="admin-card">
    <div class="card-header">
        <h3>Generate Member Card</h3>
    </div>
    <div class="form-group">
        <label>Select Member</label>
        <select onchange="window.location.href='member-cards.php?id=' + this.value">
            <option value="">-- Select a member --</option>
            <?php foreach ($members as $m): ?>
            <option value="<?= $m['id'] ?>" <?= $selected_member && $selected_member['id'] == $m['id'] ? 'selected' : '' ?>>
                <?= htmlspecialchars($m['name']) ?> - <?= htmlspecialchars($m['card_number'] ?? 'No card #') ?>
            </option>
            <?php endforeach; ?>
        </select>
    </div>
</div>

<?php if ($selected_member): ?>
<div class="admin-card" id="cardPreview">
    <div class="card-header">
        <h3>Card Preview</h3>
        <button onclick="printCard()" class="btn btn-primary"><i class="fas fa-print"></i> Print Card</button>
    </div>
    
    <div style="display: flex; justify-content: center; padding: 20px;">
        <div style="width: 350px; height: 220px; background: linear-gradient(135deg, #1a1a1a 0%, #2d2d2d 100%); border-radius: 15px; padding: 20px; color: white; box-shadow: 0 10px 30px rgba(0,0,0,0.3);">
            <div style="display: flex; align-items: center; gap: 15px; margin-bottom: 20px;">
                <svg viewBox="0 0 100 100" width="50" height="50">
                    <rect x="5" y="5" width="90" height="30" fill="#1a1a1a"/>
                    <rect x="5" y="35" width="90" height="30" fill="#c41e3a"/>
                    <rect x="5" y="65" width="90" height="30" fill="#ffffff"/>
                </svg>
                <div>
                    <div style="font-weight: bold; font-size: 1.1rem;">OSTSC Library</div>
                    <div style="font-size: 0.75rem; opacity: 0.8;">Member Card</div>
                </div>
            </div>
            
            <div style="background: rgba(255,255,255,0.1); border-radius: 10px; padding: 15px;">
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                    <div>
                        <div style="font-size: 0.7rem; opacity: 0.7;">NAME</div>
                        <div style="font-weight: bold;"><?= htmlspecialchars($selected_member['name']) ?></div>
                    </div>
                    <div>
                        <div style="font-size: 0.7rem; opacity: 0.7;">CARD NUMBER</div>
                        <div style="font-weight: bold; font-family: monospace;"><?= htmlspecialchars($selected_member['card_number'] ?? 'N/A') ?></div>
                    </div>
                    <div>
                        <div style="font-size: 0.7rem; opacity: 0.7;">EMAIL</div>
                        <div style="font-size: 0.85rem;"><?= htmlspecialchars($selected_member['email']) ?></div>
                    </div>
                    <div>
                        <div style="font-size: 0.7rem; opacity: 0.7;">VALID UNTIL</div>
                        <div style="font-weight: bold;"><?= date('M Y', strtotime('+1 year', strtotime($selected_member['created_at']))) ?></div>
                    </div>
                </div>
            </div>
            
            <div style="margin-top: 15px; text-align: center;">
                <div style="font-family: 'Libre Barcode 39', cursive; font-size: 28px;">*<?= htmlspecialchars($selected_member['card_number'] ?? $selected_member['id']) ?>*</div>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<div class="admin-card">
    <div class="card-header">
        <h3>All Active Members</h3>
    </div>
    <table class="data-table">
        <thead>
            <tr>
                <th>Name</th>
                <th>Email</th>
                <th>Card Number</th>
                <th>Status</th>
                <th>Joined</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($members as $m): ?>
            <tr>
                <td><?= htmlspecialchars($m['name']) ?></td>
                <td><?= htmlspecialchars($m['email']) ?></td>
                <td><?= htmlspecialchars($m['card_number'] ?? 'N/A') ?></td>
                <td><span class="badge <?= $m['status'] === 'active' ? 'badge-success' : 'badge-warning' ?>"><?= ucfirst($m['status']) ?></span></td>
                <td><?= date('M d, Y', strtotime($m['created_at'])) ?></td>
                <td>
                    <a href="member-cards.php?id=<?= $m['id'] ?>" class="btn btn-sm btn-dark"><i class="fas fa-eye"></i> View</a>
                    <button onclick="printCardFor(<?= $m['id'] ?>)" class="btn btn-sm btn-primary"><i class="fas fa-print"></i></button>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<style>
@media print {
    .admin-sidebar, .admin-header, .admin-card:first-of-type, .btn, .data-table, .no-print { display: none !important; }
    .admin-content { margin-left: 0 !important; padding: 0 !important; }
    #cardPreview { display: block !important; border: none !important; box-shadow: none !important; }
    #cardPreview > div:first-child { display: none !important; }
}
</style>

<script>
function printCard() {
    window.print();
}

function printCardFor(id) {
    window.open('member-cards.php?id=' + id + '&print=1', '_blank');
}
</script>

<?php require_once 'template_end.php'; ?>
