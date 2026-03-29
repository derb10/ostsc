<?php
$current_page = 'sitemap';
$page_title = 'Sitemap';
include 'includes/header.php';
?>

<section class="page-hero">
    <div class="container">
        <p class="breadcrumb"><a href="index.php">Home</a><span>/</span>Sitemap</p>
        <h1><i class="fas fa-sitemap"></i> Sitemap</h1>
        <p>Navigate all pages of OSTSC Library</p>
    </div>
</section>

<section class="section" style="background:var(--gray-100);">
    <div class="container">
        <div style="display:grid;grid-template-columns:repeat(auto-fit, minmax(280px, 1fr));gap:40px;">
            <div>
                <h3 style="color:var(--dark);margin-bottom:15px;padding-bottom:10px;border-bottom:2px solid var(--primary);display:flex;align-items:center;gap:10px;">
                    <i class="fas fa-home" style="color:var(--primary);"></i> Home
                </h3>
                <ul style="list-style:none;padding:0;margin:0 0 30px 0;">
                    <li style="margin-bottom:10px;"><a href="index.php" style="color:var(--gray-600);text-decoration:none;transition:var(--transition);">Homepage</a></li>
                </ul>
                
                <h3 style="color:var(--dark);margin-bottom:15px;padding-bottom:10px;border-bottom:2px solid var(--primary);display:flex;align-items:center;gap:10px;">
                    <i class="fas fa-book" style="color:var(--primary);"></i> Catalog
                </h3>
                <ul style="list-style:none;padding:0;margin:0 0 30px 0;">
                    <li style="margin-bottom:10px;"><a href="opac.php" style="color:var(--gray-600);text-decoration:none;transition:var(--transition);">Book Catalog</a></li>
                    <li style="margin-bottom:10px;"><a href="new-arrivals.php" style="color:var(--gray-600);text-decoration:none;transition:var(--transition);">New Arrivals</a></li>
                    <li style="margin-bottom:10px;"><a href="staff-picks.php" style="color:var(--gray-600);text-decoration:none;transition:var(--transition);">Staff Picks</a></li>
                    <li style="margin-bottom:10px;"><a href="eresources.php" style="color:var(--gray-600);text-decoration:none;transition:var(--transition);">E-Resources</a></li>
                </ul>
                
                <h3 style="color:var(--dark);margin-bottom:15px;padding-bottom:10px;border-bottom:2px solid var(--primary);display:flex;align-items:center;gap:10px;">
                    <i class="fas fa-door-open" style="color:var(--primary);"></i> Services
                </h3>
                <ul style="list-style:none;padding:0;margin:0;">
                    <li style="margin-bottom:10px;"><a href="rooms.php" style="color:var(--gray-600);text-decoration:none;transition:var(--transition);">Study Rooms</a></li>
                    <li style="margin-bottom:10px;"><a href="events.php" style="color:var(--gray-600);text-decoration:none;transition:var(--transition);">Events</a></li>
                    <li style="margin-bottom:10px;"><a href="children.php" style="color:var(--gray-600);text-decoration:none;transition:var(--transition);">Children's Section</a></li>
                    <li style="margin-bottom:10px;"><a href="circulation-rules.php" style="color:var(--gray-600);text-decoration:none;transition:var(--transition);">Borrowing Rules</a></li>
                </ul>
            </div>
            
            <div>
                <h3 style="color:var(--dark);margin-bottom:15px;padding-bottom:10px;border-bottom:2px solid var(--primary);display:flex;align-items:center;gap:10px;">
                    <i class="fas fa-user" style="color:var(--primary);"></i> Account
                </h3>
                <ul style="list-style:none;padding:0;margin:0 0 30px 0;">
                    <li style="margin-bottom:10px;"><a href="login.php" style="color:var(--gray-600);text-decoration:none;transition:var(--transition);">Login</a></li>
                    <li style="margin-bottom:10px;"><a href="register.php" style="color:var(--gray-600);text-decoration:none;transition:var(--transition);">Register</a></li>
                    <li style="margin-bottom:10px;"><a href="my-account.php" style="color:var(--gray-600);text-decoration:none;transition:var(--transition);">My Account</a></li>
                    <li style="margin-bottom:10px;"><a href="wishlist.php" style="color:var(--gray-600);text-decoration:none;transition:var(--transition);">My Wishlist</a></li>
                </ul>
                
                <h3 style="color:var(--dark);margin-bottom:15px;padding-bottom:10px;border-bottom:2px solid var(--primary);display:flex;align-items:center;gap:10px;">
                    <i class="fas fa-info-circle" style="color:var(--primary);"></i> Information
                </h3>
                <ul style="list-style:none;padding:0;margin:0 0 30px 0;">
                    <li style="margin-bottom:10px;"><a href="about.php" style="color:var(--gray-600);text-decoration:none;transition:var(--transition);">About Us</a></li>
                    <li style="margin-bottom:10px;"><a href="contact.php" style="color:var(--gray-600);text-decoration:none;transition:var(--transition);">Contact</a></li>
                    <li style="margin-bottom:10px;"><a href="feedback.php" style="color:var(--gray-600);text-decoration:none;transition:var(--transition);">Feedback</a></li>
                    <li style="margin-bottom:10px;"><a href="help.php" style="color:var(--gray-600);text-decoration:none;transition:var(--transition);">Help & FAQ</a></li>
                </ul>
                
                <h3 style="color:var(--dark);margin-bottom:15px;padding-bottom:10px;border-bottom:2px solid var(--primary);display:flex;align-items:center;gap:10px;">
                    <i class="fas fa-shield-alt" style="color:var(--primary);"></i> Legal
                </h3>
                <ul style="list-style:none;padding:0;margin:0;">
                    <li style="margin-bottom:10px;"><a href="privacy.php" style="color:var(--gray-600);text-decoration:none;transition:var(--transition);">Privacy Policy</a></li>
                    <li style="margin-bottom:10px;"><a href="terms.php" style="color:var(--gray-600);text-decoration:none;transition:var(--transition);">Terms of Use</a></li>
                </ul>
            </div>
            
            <div>
                <h3 style="color:var(--dark);margin-bottom:15px;padding-bottom:10px;border-bottom:2px solid var(--primary);display:flex;align-items:center;gap:10px;">
                    <i class="fas fa-cog" style="color:var(--primary);"></i> Admin Portal
                </h3>
                <ul style="list-style:none;padding:0;margin:0 0 30px 0;">
                    <li style="margin-bottom:10px;"><a href="admin/" style="color:var(--gray-600);text-decoration:none;transition:var(--transition);">Admin Dashboard</a></li>
                    <li style="margin-bottom:10px;"><a href="admin/books.php" style="color:var(--gray-600);text-decoration:none;transition:var(--transition);">Manage Books</a></li>
                    <li style="margin-bottom:10px;"><a href="admin/members.php" style="color:var(--gray-600);text-decoration:none;transition:var(--transition);">Manage Members</a></li>
                    <li style="margin-bottom:10px;"><a href="admin/loans.php" style="color:var(--gray-600);text-decoration:none;transition:var(--transition);">Circulation</a></li>
                    <li style="margin-bottom:10px;"><a href="admin/reports.php" style="color:var(--gray-600);text-decoration:none;transition:var(--transition);">Reports</a></li>
                    <li style="margin-bottom:10px;"><a href="admin/settings.php" style="color:var(--gray-600);text-decoration:none;transition:var(--transition);">Settings</a></li>
                </ul>
            </div>
        </div>
    </div>
</section>

<?php include 'includes/footer.php'; ?>
