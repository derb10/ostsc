<?php
$current_page = 'reports';
$page_title = 'Reports & Statistics';
require_once 'template_start.php';

$date_filter = $_GET['date_range'] ?? 'all';
$where_date = "";
if ($date_filter === 'today') $where_date = "AND DATE(created_at) = CURDATE()";
elseif ($date_filter === 'week') $where_date = "AND created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
elseif ($date_filter === 'month') $where_date = "AND created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)";
elseif ($date_filter === 'year') $where_date = "AND created_at >= DATE_SUB(NOW(), INTERVAL 365 DAY)";

$stats['total_books'] = $db->fetchOne("SELECT COUNT(*) as count FROM books WHERE withdrawn = 0")['count'];
$stats['total_members'] = $db->fetchOne("SELECT COUNT(*) as count FROM users WHERE role = 'member'")['count'];
$stats['active_loans'] = $db->fetchOne("SELECT COUNT(*) as count FROM loans WHERE status = 'active'")['count'];
$stats['total_loans'] = $db->fetchOne("SELECT COUNT(*) as count FROM loans")['count'];
$stats['overdue'] = $db->fetchOne("SELECT COUNT(*) as count FROM loans WHERE (status = 'active' OR status = 'overdue') AND due_date < CURDATE()")['count'];
$stats['fines_pending'] = $db->fetchOne("SELECT COALESCE(SUM(amount), 0) as total FROM fines WHERE status = 'pending'")['total'];

$top_books = $db->fetchAll("SELECT b.title, b.author, COUNT(l.id) as loan_count 
    FROM books b 
    JOIN items i ON b.id = i.book_id 
    JOIN loans l ON i.id = l.item_id 
    GROUP BY b.id 
    ORDER BY loan_count DESC 
    LIMIT 10");

$top_members = $db->fetchAll("SELECT u.name, u.email, COUNT(l.id) as loan_count 
    FROM users u 
    JOIN loans l ON u.id = l.user_id 
    WHERE u.role = 'member' 
    GROUP BY u.id 
    ORDER BY loan_count DESC 
    LIMIT 10");

$monthly_loans = $db->fetchAll("SELECT DATE_FORMAT(loan_date, '%Y-%m') as month, COUNT(*) as count 
    FROM loans 
    WHERE loan_date >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH) 
    GROUP BY month 
    ORDER BY month");

$category_stats = $db->fetchAll("SELECT c.name, COUNT(b.id) as book_count 
    FROM categories c 
    LEFT JOIN books b ON c.id = b.category_id AND b.withdrawn = 0 
    GROUP BY c.id 
    ORDER BY book_count DESC");

$recent_activity = $db->fetchAll("SELECT l.*, b.title, u.name as user_name, l.created_at as activity_time
    FROM loans l 
    JOIN items i ON l.item_id = i.id 
    JOIN books b ON i.book_id = b.id 
    JOIN users u ON l.user_id = u.id 
    ORDER BY l.created_at DESC LIMIT 10");
?>

<div class="admin-header">
    <div>
        <h1><i class="fas fa-chart-bar"></i> Reports & Statistics</h1>
        <p class="breadcrumb">Home / Reports</p>
    </div>
    <div class="header-actions">
        <form method="GET" style="display:flex;gap:10px;">
            <select name="date_range" onchange="this.form.submit()" class="form-control" style="padding:10px;border-radius:6px;">
                <option value="all" <?= $date_filter === 'all' ? 'selected' : '' ?>>All Time</option>
                <option value="today" <?= $date_filter === 'today' ? 'selected' : '' ?>>Today</option>
                <option value="week" <?= $date_filter === 'week' ? 'selected' : '' ?>>This Week</option>
                <option value="month" <?= $date_filter === 'month' ? 'selected' : '' ?>>This Month</option>
                <option value="year" <?= $date_filter === 'year' ? 'selected' : '' ?>>This Year</option>
            </select>
        </form>
        <button onclick="window.print()" class="btn btn-primary"><i class="fas fa-print"></i> Print Report</button>
    </div>
</div>

<div class="admin-stats">
    <div class="stat-card">
        <h3>Total Books</h3>
        <div class="number"><?= number_format($stats['total_books']) ?></div>
    </div>
    <div class="stat-card success">
        <h3>Total Members</h3>
        <div class="number"><?= number_format($stats['total_members']) ?></div>
    </div>
    <div class="stat-card">
        <h3>Active Loans</h3>
        <div class="number"><?= number_format($stats['active_loans']) ?></div>
    </div>
    <div class="stat-card warning">
        <h3>Overdue</h3>
        <div class="number"><?= number_format($stats['overdue']) ?></div>
    </div>
    <div class="stat-card danger">
        <h3>Pending Fines</h3>
        <div class="number"><?= number_format($stats['fines_pending'], 2) ?> ETB</div>
    </div>
</div>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;">
    <div class="admin-card">
        <div class="card-header">
            <h3><i class="fas fa-trophy"></i> Top Borrowed Books</h3>
        </div>
        <table class="data-table">
            <thead>
                <tr><th>Book</th><th>Author</th><th>Loans</th></tr>
            </thead>
            <tbody>
                <?php foreach ($top_books as $b): ?>
                <tr>
                    <td><?= htmlspecialchars(substr($b['title'], 0, 35)) ?>...</td>
                    <td><?= htmlspecialchars($b['author'] ?? 'N/A') ?></td>
                    <td><strong><?= $b['loan_count'] ?></strong></td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($top_books)): ?>
                <tr><td colspan="3" style="text-align:center;">No data</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    
    <div class="admin-card">
        <div class="card-header">
            <h3><i class="fas fa-star"></i> Most Active Members</h3>
        </div>
        <table class="data-table">
            <thead>
                <tr><th>Member</th><th>Email</th><th>Loans</th></tr>
            </thead>
            <tbody>
                <?php foreach ($top_members as $m): ?>
                <tr>
                    <td><?= htmlspecialchars($m['name']) ?></td>
                    <td><?= htmlspecialchars(substr($m['email'], 0, 25)) ?></td>
                    <td><strong><?= $m['loan_count'] ?></strong></td>
                </tr>
                <?php endforeach; ?>
                <?php if (empty($top_members)): ?>
                <tr><td colspan="3" style="text-align:center;">No data</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div style="display:grid;grid-template-columns:2fr 1fr;gap:20px;margin-top:20px;">
    <div class="admin-card">
        <div class="card-header">
            <h3><i class="fas fa-chart-line"></i> Monthly Circulation</h3>
        </div>
        <div style="padding:20px;">
            <canvas id="circulationChart" height="200"></canvas>
        </div>
    </div>
    
    <div class="admin-card">
        <div class="card-header">
            <h3><i class="fas fa-book"></i> Books by Category</h3>
        </div>
        <table class="data-table">
            <thead>
                <tr><th>Category</th><th>Books</th></tr>
            </thead>
            <tbody>
                <?php foreach ($category_stats as $c): ?>
                <tr>
                    <td><?= htmlspecialchars($c['name']) ?></td>
                    <td><strong><?= $c['book_count'] ?></strong></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="admin-card" style="margin-top:20px;">
    <div class="card-header">
        <h3><i class="fas fa-history"></i> Recent Activity</h3>
    </div>
    <table class="data-table">
        <thead>
            <tr><th>Book</th><th>Member</th><th>Loan Date</th><th>Due Date</th><th>Status</th></tr>
        </thead>
        <tbody>
            <?php foreach ($recent_activity as $a): ?>
            <tr>
                <td><?= htmlspecialchars(substr($a['title'], 0, 35)) ?>...</td>
                <td><?= htmlspecialchars($a['user_name']) ?></td>
                <td><?= date('M d, Y', strtotime($a['loan_date'])) ?></td>
                <td><?= date('M d, Y', strtotime($a['due_date'])) ?></td>
                <td>
                    <?php
                    $status_class = $a['status'] === 'active' ? 'success' : ($a['status'] === 'overdue' ? 'danger' : 'info');
                    $is_overdue = $a['status'] === 'active' && strtotime($a['due_date']) < time();
                    ?>
                    <span class="badge badge-<?= $is_overdue ? 'danger' : $status_class ?>">
                        <?= $is_overdue ? 'Overdue' : ucfirst($a['status']) ?>
                    </span>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
const monthlyData = <?= json_encode(array_column($monthly_loans, 'count')) ?>;
const monthlyLabels = <?= json_encode(array_column($monthly_loans, 'month')) ?>;

new Chart(document.getElementById('circulationChart'), {
    type: 'line',
    data: {
        labels: monthlyLabels,
        datasets: [{
            label: 'Loans',
            data: monthlyData,
            borderColor: '#c41e3a',
            backgroundColor: 'rgba(196, 30, 58, 0.1)',
            fill: true,
            tension: 0.4
        }]
    },
    options: {
        responsive: true,
        plugins: { legend: { display: false } },
        scales: { y: { beginAtZero: true } }
    }
});
</script>

<style>
@media print {
    .admin-sidebar, .header-actions { display: none !important; }
    .admin-content { margin-left: 0 !important; }
}
</style>

<?php require_once 'template_end.php'; ?>
