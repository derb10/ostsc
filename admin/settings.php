<?php
$current_page = 'settings';
$page_title = 'System Settings';
require_once 'template_start.php';

$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($_POST as $key => $value) {
        if (strpos($key, 'setting_') === 0) {
            $setting_key = str_replace('setting_', '', $key);
            $db->query("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) 
                        ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)", 
                        [$setting_key, trim($value)]);
        }
    }
    $message = 'Settings saved successfully!';
}

$settings = [];
$all_settings = $db->fetchAll("SELECT * FROM settings");
foreach ($all_settings as $s) {
    $settings[$s['setting_key']] = $s['setting_value'];
}
?>

<div class="admin-header">
    <div>
        <h1><i class="fas fa-cog"></i> System Settings</h1>
        <p class="breadcrumb">Home / System / Settings</p>
    </div>
</div>

<?php if ($message): ?>
<div class="alert alert-success"><i class="fas fa-check"></i> <?= $message ?></div>
<?php endif; ?>

<div class="admin-card">
    <div class="card-header">
        <h3><i class="fas fa-building"></i> Library Information</h3>
    </div>
    <form method="POST">
        <div class="form-row">
            <div class="form-group">
                <label>Library Name</label>
                <input type="text" name="setting_library_name" value="<?= htmlspecialchars($settings['library_name'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label>Library Phone</label>
                <input type="text" name="setting_library_phone" value="<?= htmlspecialchars($settings['library_phone'] ?? '') ?>">
            </div>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label>Library Email</label>
                <input type="email" name="setting_library_email" value="<?= htmlspecialchars($settings['library_email'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label>Library Address</label>
                <input type="text" name="setting_library_address" value="<?= htmlspecialchars($settings['library_address'] ?? '') ?>">
            </div>
        </div>
        
        <div class="card-header" style="margin-top:30px;">
            <h3><i class="fas fa-clock"></i> Opening Hours</h3>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label>Weekdays (Mon-Fri)</label>
                <input type="text" name="setting_opening_hours_weekday" value="<?= htmlspecialchars($settings['opening_hours_weekday'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label>Saturday</label>
                <input type="text" name="setting_opening_hours_saturday" value="<?= htmlspecialchars($settings['opening_hours_saturday'] ?? '') ?>">
            </div>
        </div>
        <div class="form-group">
            <label>Sunday</label>
            <input type="text" name="setting_opening_hours_sunday" value="<?= htmlspecialchars($settings['opening_hours_sunday'] ?? '') ?>">
        </div>
        
        <div class="card-header" style="margin-top:30px;">
            <h3><i class="fas fa-exchange-alt"></i> Circulation Settings</h3>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label>Loan Duration (Days)</label>
                <input type="number" name="setting_loan_duration_days" value="<?= htmlspecialchars($settings['loan_duration_days'] ?? '14') ?>">
            </div>
            <div class="form-group">
                <label>Max Books Per Member</label>
                <input type="number" name="setting_max_books_per_member" value="<?= htmlspecialchars($settings['max_books_per_member'] ?? '5') ?>">
            </div>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label>Max Renewal Count</label>
                <input type="number" name="setting_max_renewal_count" value="<?= htmlspecialchars($settings['max_renewal_count'] ?? '2') ?>">
            </div>
            <div class="form-group">
                <label>Overdue Fine Per Day (ETB)</label>
                <input type="number" step="0.01" name="setting_overdue_fine_per_day" value="<?= htmlspecialchars($settings['overdue_fine_per_day'] ?? '5.00') ?>">
            </div>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label>Late Return Fee (ETB)</label>
                <input type="number" step="0.01" name="setting_late_return_fee" value="<?= htmlspecialchars($settings['late_return_fee'] ?? '50.00') ?>">
            </div>
            <div class="form-group">
                <label>Membership Duration (Years)</label>
                <input type="number" name="setting_membership_duration_years" value="<?= htmlspecialchars($settings['membership_duration_years'] ?? '1') ?>">
            </div>
        </div>
        
        <div class="card-header" style="margin-top:30px;">
            <h3><i class="fas fa-bell"></i> Notification Settings</h3>
        </div>
        <div class="form-row">
            <div class="form-group">
                <label>
                    <input type="checkbox" name="setting_email_notifications" value="1" <?= ($settings['email_notifications'] ?? '') == '1' ? 'checked' : '' ?>>
                    Email Notifications
                </label>
            </div>
            <div class="form-group">
                <label>
                    <input type="checkbox" name="setting_sms_notifications" value="1" <?= ($settings['sms_notifications'] ?? '') == '1' ? 'checked' : '' ?>>
                    SMS Notifications
                </label>
            </div>
            <div class="form-group">
                <label>
                    <input type="checkbox" name="setting_newsletter_enabled" value="1" <?= ($settings['newsletter_enabled'] ?? '') == '1' ? 'checked' : '' ?>>
                    Newsletter Enabled
                </label>
            </div>
        </div>
        
        <div class="card-header" style="margin-top:30px;">
            <h3><i class="fas fa-file-alt"></i> Public Messages</h3>
        </div>
        <div class="form-group">
            <label>Welcome Message</label>
            <textarea name="setting_welcome_message" rows="3"><?= htmlspecialchars($settings['welcome_message'] ?? '') ?></textarea>
        </div>
        
        <div style="margin-top:30px;">
            <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save All Settings</button>
        </div>
    </form>
</div>

<?php require_once 'template_end.php'; ?>
