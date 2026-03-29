<?php
$current_page = 'privacy';
$page_title = 'Privacy Policy';
include 'includes/header.php';
?>

<section class="page-hero">
    <div class="container">
        <p class="breadcrumb"><a href="index.php">Home</a><span>/</span>Privacy Policy</p>
        <h1><i class="fas fa-shield-alt"></i> Privacy Policy</h1>
        <p>How we collect, use, and protect your information</p>
    </div>
</section>

<section class="section">
    <div class="container" style="max-width:900px;">
        <div class="card">
            <p style="color:var(--text-muted);font-size:0.9rem;margin-bottom:30px;font-style:italic;">Last Updated: <?php echo date('F d, Y'); ?></p>
            
            <h2 style="color:var(--dark);margin:30px 0 15px;padding-bottom:10px;border-bottom:2px solid var(--gray-200);font-size:1.5rem;">1. Information We Collect</h2>
            <p style="color:var(--gray-600);line-height:1.8;margin-bottom:15px;">OSTSC Library is operated by the Federal Democratic Republic of Ethiopia, Oromia Regional State. We are committed to protecting your privacy and personal information.</p>
            
            <h3 style="color:var(--primary);margin:20px 0 10px;font-size:1.2rem;">Personal Information</h3>
            <ul style="color:var(--gray-600);padding-left:25px;margin-bottom:15px;">
                <li style="margin-bottom:8px;">Name and contact details (email, phone, address)</li>
                <li style="margin-bottom:8px;">Library card number and membership details</li>
                <li style="margin-bottom:8px;">Borrowing history and reservations</li>
                <li style="margin-bottom:8px;">Feedback and survey responses</li>
            </ul>
            
            <h3 style="color:var(--primary);margin:20px 0 10px;font-size:1.2rem;">Automatically Collected Information</h3>
            <ul style="color:var(--gray-600);padding-left:25px;margin-bottom:15px;">
                <li style="margin-bottom:8px;">IP address and browser type</li>
                <li style="margin-bottom:8px;">Pages visited and time spent</li>
                <li style="margin-bottom:8px;">Search queries and preferences</li>
            </ul>
            
            <h2 style="color:var(--dark);margin:30px 0 15px;padding-bottom:10px;border-bottom:2px solid var(--gray-200);font-size:1.5rem;">2. How We Use Your Information</h2>
            <ul style="color:var(--gray-600);padding-left:25px;margin-bottom:15px;">
                <li style="margin-bottom:8px;">To provide library services and manage your membership</li>
                <li style="margin-bottom:8px;">To process book loans and reservations</li>
                <li style="margin-bottom:8px;">To send notifications about due dates and available items</li>
                <li style="margin-bottom:8px;">To improve our services based on usage patterns</li>
                <li style="margin-bottom:8px;">To comply with legal obligations</li>
            </ul>
            
            <h2 style="color:var(--dark);margin:30px 0 15px;padding-bottom:10px;border-bottom:2px solid var(--gray-200);font-size:1.5rem;">3. Information Sharing</h2>
            <p style="color:var(--gray-600);margin-bottom:10px;">We do not sell or rent your personal information. We may share information with:</p>
            <ul style="color:var(--gray-600);padding-left:25px;margin-bottom:15px;">
                <li style="margin-bottom:8px;">Government agencies as required by law</li>
                <li style="margin-bottom:8px;">Service providers who assist our operations</li>
                <li style="margin-bottom:8px;">Other libraries for inter-library loans</li>
            </ul>
            
            <h2 style="color:var(--dark);margin:30px 0 15px;padding-bottom:10px;border-bottom:2px solid var(--gray-200);font-size:1.5rem;">4. Data Security</h2>
            <p style="color:var(--gray-600);line-height:1.8;margin-bottom:15px;">We implement appropriate technical and organizational measures to protect your personal data against unauthorized access, alteration, disclosure, or destruction.</p>
            
            <h2 style="color:var(--dark);margin:30px 0 15px;padding-bottom:10px;border-bottom:2px solid var(--gray-200);font-size:1.5rem;">5. Your Rights</h2>
            <p style="color:var(--gray-600);margin-bottom:10px;">Under Ethiopian data protection laws, you have the right to:</p>
            <ul style="color:var(--gray-600);padding-left:25px;margin-bottom:15px;">
                <li style="margin-bottom:8px;">Access your personal information</li>
                <li style="margin-bottom:8px;">Request correction of inaccurate data</li>
                <li style="margin-bottom:8px;">Request deletion of your data (subject to legal requirements)</li>
                <li style="margin-bottom:8px;">Object to certain processing activities</li>
            </ul>
            
            <h2 style="color:var(--dark);margin:30px 0 15px;padding-bottom:10px;border-bottom:2px solid var(--gray-200);font-size:1.5rem;">6. Contact Us</h2>
            <p style="color:var(--gray-600);margin-bottom:15px;">For privacy-related inquiries, contact our Data Protection Officer:</p>
            <div style="background:var(--gray-100);padding:20px;border-radius:12px;margin-top:15px;">
                <p style="margin-bottom:8px;color:var(--gray-600);"><i class="fas fa-envelope" style="color:var(--primary);margin-right:10px;width:20px;"></i><strong>Email:</strong> privacy@ostsc.org.et</p>
                <p style="margin-bottom:8px;color:var(--gray-600);"><i class="fas fa-phone" style="color:var(--primary);margin-right:10px;width:20px;"></i><strong>Phone:</strong> +251 22 123 4567</p>
                <p style="margin-bottom:0;color:var(--gray-600);"><i class="fas fa-map-marker-alt" style="color:var(--primary);margin-right:10px;width:20px;"></i><strong>Address:</strong> OSTSC Library, Adama, Oromia Region, Ethiopia</p>
            </div>
        </div>
    </div>
</section>

<?php include 'includes/footer.php'; ?>
