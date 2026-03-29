<?php
require_once 'config/config.php';
require_once 'config/session.php';
require_once 'config/database.php';

$db = Database::getInstance();
$rules = $db->fetchAll("SELECT * FROM circulation_rules WHERE is_active = 1 ORDER BY rule_number");

$page_title = 'Circulation Rules';
$current_page = 'rules';
?>
<?php include 'includes/header.php'; ?>

<section class="page-hero">
    <div class="container">
        <p class="breadcrumb"><a href="index.php">Home</a><span>/</span>Library Rules</p>
        <h1><i class="fas fa-gavel"></i> Circulation Rules & Regulations</h1>
        <p>Member's duties and responsibilities for borrowing books</p>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="card" style="text-align:center;max-width:800px;margin:0 auto 50px;">
            <h2><i class="fas fa-book-reader" style="color:var(--primary);margin-right:10px;"></i>Borrowing Guidelines</h2>
            <p style="color:var(--gray-600);line-height:1.8;margin-top:15px;">
                Welcome to OSTSC Library! To ensure a smooth and enjoyable experience for all members, 
                please familiarize yourself with our circulation rules. These guidelines help us 
                maintain our collection and provide fair access to all patrons.
            </p>
        </div>

        <?php if (empty($rules)): ?>
            <div class="no-results">
                <i class="fas fa-gavel"></i>
                <h3>No rules defined</h3>
                <p>Please check back later for library circulation rules.</p>
            </div>
        <?php else: ?>
            <h2 class="section-title">Our <span>Library</span> Rules</h2>
            <div class="grid-3">
                <?php foreach ($rules as $rule): ?>
                <div class="card card-hover" style="border-left:5px solid var(--primary);">
                    <div style="display:inline-flex;align-items:center;justify-content:center;width:45px;height:45px;background:linear-gradient(135deg,var(--primary),var(--primary-dark));color:white;border-radius:50%;font-weight:bold;font-size:1.2rem;margin-bottom:15px;">
                        <?= $rule['rule_number'] ?>
                    </div>
                    <h3 style="font-size:1.15rem;margin-bottom:10px;color:var(--dark);"><?= htmlspecialchars($rule['title']) ?></h3>
                    <p style="color:var(--gray-600);line-height:1.7;"><?= htmlspecialchars($rule['description']) ?></p>
                </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<section class="section bg-gray">
    <div class="container" style="max-width:800px;">
        <div class="card" style="text-align:center;">
            <h2 style="margin-bottom:20px;"><i class="fas fa-file-signature" style="color:var(--primary);margin-right:10px;"></i>Member Agreement</h2>
            <p style="color:var(--gray-600);line-height:1.8;margin-bottom:15px;">
                By registering as a member of OSTSC Library, I acknowledge that I have read, 
                understood, and agree to abide by all the circulation rules and regulations 
                stated above.
            </p>
            <p style="color:var(--gray-600);line-height:1.8;margin-bottom:15px;">
                I understand that failure to comply with these rules may result in suspension 
                of my borrowing privileges, fines, or other appropriate action.
            </p>
            <p style="color:var(--gray-600);line-height:1.8;margin-bottom:30px;">
                I agree to take good care of all materials borrowed and to return them by their 
                due date. I accept responsibility for any loss or damage to library materials 
                while in my possession.
            </p>
            <?php if (!isset($_SESSION['user_id'])): ?>
                <a href="register.php" class="btn btn-primary btn-lg"><i class="fas fa-user-plus"></i> Register Now</a>
            <?php else: ?>
                <div style="display:inline-flex;align-items:center;gap:10px;padding:20px 30px;background:linear-gradient(135deg,#dcfce7,#bbf7d0);border-radius:var(--radius);">
                    <i class="fas fa-check-circle" style="font-size:1.5rem;color:#22c55e;"></i>
                    <p style="margin:0;color:#15803d;font-weight:600;">You have agreed to these rules during registration.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php include 'includes/footer.php'; ?>
