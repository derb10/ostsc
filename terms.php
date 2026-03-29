<?php
$current_page = 'terms';
$page_title = 'Terms of Use';
include 'includes/header.php';
?>

<section class="page-hero">
    <div class="container">
        <p class="breadcrumb"><a href="index.php">Home</a><span>/</span>Terms of Use</p>
        <h1><i class="fas fa-file-contract"></i> Terms of Use</h1>
        <p>Rules and guidelines for using OSTSC Library services</p>
    </div>
</section>

<section class="section">
    <div class="container" style="max-width:900px;">
        <div class="card">
            <p style="color:var(--text-muted);font-size:0.9rem;margin-bottom:30px;font-style:italic;">Last Updated: <?php echo date('F d, Y'); ?></p>
            
            <h2 style="color:var(--dark);margin:30px 0 15px;padding-bottom:10px;border-bottom:2px solid var(--gray-200);font-size:1.5rem;">1. Acceptance of Terms</h2>
            <p style="color:var(--gray-600);line-height:1.8;margin-bottom:15px;">By accessing and using OSTSC Library services, you agree to be bound by these Terms of Use. If you do not agree to these terms, please do not use our services.</p>
            
            <h2 style="color:var(--dark);margin:30px 0 15px;padding-bottom:10px;border-bottom:2px solid var(--gray-200);font-size:1.5rem;">2. Library Membership</h2>
            <h3 style="color:var(--primary);margin:20px 0 10px;font-size:1.2rem;">Eligibility</h3>
            <p style="color:var(--gray-600);margin-bottom:10px;">Library membership is available to:</p>
            <ul style="color:var(--gray-600);padding-left:25px;margin-bottom:15px;">
                <li style="margin-bottom:8px;">Ethiopian citizens with valid identification</li>
                <li style="margin-bottom:8px;">Legal residents with proof of address</li>
                <li style="margin-bottom:8px;">Students and staff of partner institutions</li>
            </ul>
            
            <h3 style="color:var(--primary);margin:20px 0 10px;font-size:1.2rem;">Member Responsibilities</h3>
            <ul style="color:var(--gray-600);padding-left:25px;margin-bottom:15px;">
                <li style="margin-bottom:8px;">Provide accurate and current information</li>
                <li style="margin-bottom:8px;">Keep your library card secure</li>
                <li style="margin-bottom:8px;">Report lost cards immediately</li>
                <li style="margin-bottom:8px;">Abide by circulation rules and policies</li>
            </ul>
            
            <h2 style="color:var(--dark);margin:30px 0 15px;padding-bottom:10px;border-bottom:2px solid var(--gray-200);font-size:1.5rem;">3. Borrowing Rules</h2>
            <p style="color:var(--gray-600);margin-bottom:10px;">All members must comply with our <a href="circulation-rules.php" style="color:var(--primary);">circulation rules</a>, including:</p>
            <ul style="color:var(--gray-600);padding-left:25px;margin-bottom:15px;">
                <li style="margin-bottom:8px;">Maximum 5 books per member</li>
                <li style="margin-bottom:8px;">14-day loan period</li>
                <li style="margin-bottom:8px;">Maximum 2 renewals per item</li>
                <li style="margin-bottom:8px;">Prompt return of overdue materials</li>
                <li style="margin-bottom:8px;">Payment of applicable fines</li>
            </ul>
            
            <h2 style="color:var(--dark);margin:30px 0 15px;padding-bottom:10px;border-bottom:2px solid var(--gray-200);font-size:1.5rem;">4. Acceptable Use</h2>
            <p style="color:var(--gray-600);margin-bottom:10px;">You agree to:</p>
            <ul style="color:var(--gray-600);padding-left:25px;margin-bottom:15px;">
                <li style="margin-bottom:8px;">Use library resources for lawful purposes only</li>
                <li style="margin-bottom:8px;">Respect other library users</li>
                <li style="margin-bottom:8px;">Maintain quiet in designated areas</li>
                <li style="margin-bottom:8px;">Not damage or deface library materials</li>
                <li style="margin-bottom:8px;">Follow all posted policies and signage</li>
            </ul>
            
            <h2 style="color:var(--dark);margin:30px 0 15px;padding-bottom:10px;border-bottom:2px solid var(--gray-200);font-size:1.5rem;">5. Digital Resources</h2>
            <p style="color:var(--gray-600);margin-bottom:10px;">Access to electronic resources is subject to:</p>
            <ul style="color:var(--gray-600);padding-left:25px;margin-bottom:15px;">
                <li style="margin-bottom:8px;">Licensing agreements with publishers</li>
                <li style="margin-bottom:8px;">Fair use policies</li>
                <li style="margin-bottom:8px;">No automated downloading or scraping</li>
                <li style="margin-bottom:8px;">Respect for copyright laws</li>
            </ul>
            
            <h2 style="color:var(--dark);margin:30px 0 15px;padding-bottom:10px;border-bottom:2px solid var(--gray-200);font-size:1.5rem;">6. Disclaimer</h2>
            <p style="color:var(--gray-600);line-height:1.8;margin-bottom:15px;">OSTSC Library provides resources "as is." While we strive for accuracy, we do not guarantee the completeness or reliability of information available through our services.</p>
            
            <h2 style="color:var(--dark);margin:30px 0 15px;padding-bottom:10px;border-bottom:2px solid var(--gray-200);font-size:1.5rem;">7. Changes to Terms</h2>
            <p style="color:var(--gray-600);line-height:1.8;margin-bottom:15px;">We reserve the right to modify these terms at any time. Changes will be effective upon posting to this website.</p>
            
            <h2 style="color:var(--dark);margin:30px 0 15px;padding-bottom:10px;border-bottom:2px solid var(--gray-200);font-size:1.5rem;">8. Contact</h2>
            <p style="color:var(--gray-600);line-height:1.8;">Questions about these terms: <a href="contact.php" style="color:var(--primary);">Contact Us</a></p>
        </div>
    </div>
</section>

<?php include 'includes/footer.php'; ?>
