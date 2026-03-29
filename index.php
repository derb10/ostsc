<?php
require_once 'config/config.php';
require_once 'config/database.php';
require_once 'config/session.php';

$db = null;
$stats = ['books' => 0, 'members' => 0, 'loans' => 0];
$categories = [];
$recentBooks = [];
$upcomingEvents = [];
try {
    $db = Database::getInstance();
    $stats['books'] = $db->fetchOne("SELECT COUNT(*) as c FROM books WHERE withdrawn = 0")['c'] ?? 0;
    $stats['members'] = $db->fetchOne("SELECT COUNT(*) as c FROM users WHERE role = 'member'")['c'] ?? 0;
    $stats['loans'] = $db->fetchOne("SELECT COUNT(*) as c FROM loans")['c'] ?? 0;
    $categories = $db->fetchAll("SELECT * FROM categories ORDER BY name LIMIT 8");
    $recentBooks = $db->fetchAll("SELECT b.*, (SELECT COUNT(*) FROM items WHERE book_id = b.id AND status = 'available') as avail FROM books b WHERE b.opac_visible = 1 ORDER BY b.created_at DESC LIMIT 12");
    $upcomingEvents = $db->fetchAll("SELECT * FROM events WHERE event_date >= CURDATE() AND status = 'upcoming' ORDER BY event_date LIMIT 3");
} catch (Exception $e) {}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0, user-scalable=yes">
    <meta name="theme-color" content="#dc2626">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="OSCLibrary">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="application-name" content="Oromia Science Cafe Library">
    <meta name="description" content="Oromia Science Cafe Library - Your gateway to knowledge with a vast collection of books, digital resources, and study spaces. 24/7 access.">
    <meta name="keywords" content="library, digital library, e-books, journals, Oromia, Ethiopia, research">
    
    <title>Oromia Science Cafe Library | Gateway to Knowledge</title>
    
    <link rel="manifest" href="manifest.json">
    <link rel="icon" type="image/jpeg" href="assets/images/logo.jpg">
    <link rel="apple-touch-icon" href="assets/images/logo.jpg">
    
    <link href="https://fonts.googleapis.com/css2?family=Lora:ital,wght@0,400..700;1,400..700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css?v=5">
    <link rel="stylesheet" href="assets/css/enhancements.css?v=5">
    <link rel="stylesheet" href="assets/css/mobile.css?v=1">
    <style>
        :root {
            --primary: #dc2626;
            --primary-dark: #991b1b;
            --primary-light: #fef2f2;
            --secondary: #1e40af;
            --accent: #f59e0b;
            --dark: #1f2937;
            --light: #f8fafc;
            --white: #ffffff;
            --gray-100: #f3f4f6;
            --gray-200: #e5e7eb;
            --gray-400: #9ca3af;
            --gray-600: #4b5563;
            --gray-800: #1f2937;
            --text-muted: #6b7280;
            --shadow-sm: 0 1px 2px rgba(0,0,0,0.05);
            --shadow-md: 0 4px 6px rgba(0,0,0,0.1);
            --shadow-lg: 0 10px 25px rgba(0,0,0,0.15);
            --shadow-xl: 0 25px 50px rgba(0,0,0,0.25);
            --radius: 12px;
            --radius-lg: 16px;
            --radius-xl: 24px;
            --transition: all 0.3s ease;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        html {
            scroll-behavior: smooth;
        }

        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: var(--white);
            color: var(--gray-800);
            line-height: 1.6;
            overflow-x: hidden;
        }

        h1, h2, h3, h4, h5, h6 {
            font-family: 'Lora', serif;
            font-weight: 700;
        }

        .text-gradient {
            background: linear-gradient(135deg, var(--primary), var(--accent));
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        /* Skip Link */
        .skip-link {
            position: absolute;
            top: -40px;
            left: 0;
            background: var(--primary);
            color: white;
            padding: 8px 16px;
            z-index: 1000;
            transition: top 0.3s;
        }
        .skip-link:focus {
            top: 0;
        }

        /* Header */
        .page-wrapper {
            min-height: 100vh;
        }

        header {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 1000;
            padding: 12px 0;
            background: white;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            transition: var(--transition);
        }

        header.scrolled {
            box-shadow: var(--shadow-md);
            padding: 8px 0;
        }

        .navbar {
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 24px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            background: white;
        }

        .logo-container {
            display: flex;
            align-items: center;
            gap: 12px;
            text-decoration: none;
        }

        .logo {
            width: 50px;
            height: 50px;
            object-fit: contain;
            animation: float 3s ease-in-out infinite;
        }

        @keyframes float {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-5px); }
        }

        .logo-text {
            font-family: 'Lora', serif;
            font-size: 1.4rem;
            font-weight: 700;
            color: #1f2937;
        }

        .nav-links {
            display: flex;
            list-style: none;
            gap: 4px;
            align-items: center;
            margin: 0;
            padding: 0;
        }

        .nav-links li {
            animation: slideIn 0.5s ease forwards;
            animation-delay: calc(var(--item-index) * 0.1s);
            opacity: 0;
        }

        @keyframes slideIn {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .nav-links a {
            display: flex;
            align-items: center;
            padding: 10px 16px;
            color: #374151;
            text-decoration: none;
            font-weight: 600;
            font-size: 0.95rem;
            border-radius: 8px;
            transition: all 0.2s ease;
            white-space: nowrap;
        }

        .nav-links a:hover, .nav-links a.active {
            color: white;
            background: var(--primary);
        }

        .nav-links .login-btn {
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            color: white !important;
            margin-left: 8px;
            box-shadow: var(--shadow-sm);
        }

        .nav-links .login-btn:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-md);
        }

        .mobile-menu-btn {
            display: none;
            background: white;
            border: 2px solid #e5e7eb;
            font-size: 1.3rem;
            color: #374151;
            cursor: pointer;
            padding: 10px 14px;
            border-radius: 8px;
        }

        @media (max-width: 1024px) {
            .mobile-menu-btn {
                display: block;
            }
            .nav-links {
                position: fixed;
                top: 70px;
                left: 0;
                right: 0;
                background: white;
                flex-direction: column;
                padding: 15px;
                box-shadow: 0 4px 20px rgba(0,0,0,0.15);
                display: none;
                z-index: 999;
                border-top: 1px solid #e5e7eb;
            }
            .nav-links.active {
                display: flex;
            }
            .nav-links li {
                width: 100%;
                opacity: 1;
                animation: none;
            }
            .nav-links a {
                padding: 14px 20px;
                width: 100%;
                justify-content: center;
                font-size: 1rem;
            }
        }

        .nav-links li {
            animation: slideIn 0.5s ease forwards;
            animation-delay: calc(var(--item-index) * 0.1s);
            opacity: 0;
        }

        @keyframes slideIn {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .nav-links a {
            display: flex;
            align-items: center;
            padding: 10px 18px;
            color: var(--gray-600);
            text-decoration: none;
            font-weight: 500;
            font-size: 0.95rem;
            border-radius: 8px;
            transition: var(--transition);
        }

        .nav-links a:hover, .nav-links a.active {
            color: var(--primary);
            background: var(--primary-light);
        }

        .nav-links .login-btn {
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            color: white !important;
            margin-left: 8px;
            box-shadow: var(--shadow-sm);
        }

        .nav-links .login-btn:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-md);
        }

        .mobile-menu-btn {
            display: none;
            background: none;
            border: none;
            font-size: 1.5rem;
            color: var(--gray-600);
            cursor: pointer;
            padding: 8px;
        }

        @media (max-width: 1024px) {
            .mobile-menu-btn {
                display: block;
            }
            .nav-links {
                position: fixed;
                top: 70px;
                left: 0;
                right: 0;
                background: white;
                flex-direction: column;
                padding: 20px;
                box-shadow: var(--shadow-lg);
                transform: translateY(-100%);
                opacity: 0;
                visibility: hidden;
                transition: var(--transition);
            }
            .nav-links.active {
                transform: translateY(0);
                opacity: 1;
                visibility: visible;
            }
            .nav-links li {
                width: 100%;
            }
            .nav-links a {
                padding: 15px 20px;
                border-radius: var(--radius);
            }
            .nav-links .login-btn {
                margin: 10px 0 0 0;
                justify-content: center;
            }
        }

        /* Hero Section */
        .hero {
            position: relative;
            height: 100vh;
            min-height: 700px;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
        }

        .slideshow-container {
            position: absolute;
            inset: 0;
        }

        .slideshow-slide {
            position: absolute;
            inset: 0;
            background-size: cover;
            background-position: center;
            opacity: 0;
            transition: opacity 1s ease-in-out;
        }

        .slideshow-slide.active {
            opacity: 1;
        }

        .slideshow-slide::before {
            content: '';
            position: absolute;
            inset: 0;
            background: linear-gradient(135deg, rgba(0,0,0,0.7) 0%, rgba(0,0,0,0.4) 100%);
        }

        .hero-content {
            position: relative;
            z-index: 10;
            text-align: center;
            max-width: 800px;
            padding: 0 24px;
        }

        .hero-content h1 {
            font-size: 3.5rem;
            color: white;
            margin-bottom: 20px;
            line-height: 1.2;
            animation: fadeInUp 1s ease;
        }

        @media (max-width: 768px) {
            .hero-content h1 {
                font-size: 2.5rem;
            }
        }

        .hero-content p {
            font-size: 1.2rem;
            color: rgba(255,255,255,0.9);
            margin-bottom: 35px;
            animation: fadeInUp 1s ease 0.2s backwards;
        }

        @keyframes fadeInUp {
            from { opacity: 0; transform: translateY(30px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .hero-search {
            display: flex;
            max-width: 600px;
            margin: 0 auto;
            background: white;
            border-radius: 50px;
            padding: 6px;
            box-shadow: var(--shadow-xl);
            animation: fadeInUp 1s ease 0.4s backwards;
        }

        .hero-search input {
            flex: 1;
            border: none;
            padding: 15px 25px;
            font-size: 1rem;
            outline: none;
            border-radius: 50px;
        }

        .hero-search button {
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            color: white;
            border: none;
            padding: 15px 35px;
            border-radius: 50px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .hero-search button:hover {
            transform: scale(1.02);
            box-shadow: var(--shadow-lg);
        }

        /* Main Content */
        .main-content {
            background: var(--white);
        }

        /* Section Styles */
        .section {
            padding: 80px 24px;
            max-width: 1400px;
            margin: 0 auto;
        }

        .section-header {
            text-align: center;
            margin-bottom: 50px;
        }

        .section-header h2 {
            font-size: 2.5rem;
            color: var(--gray-800);
            margin-bottom: 15px;
        }

        .section-header p {
            color: var(--text-muted);
            font-size: 1.1rem;
        }

        /* Features Section */
        .features {
            background: var(--gray-100);
            padding: 80px 24px;
        }

        .features-grid {
            max-width: 1400px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 30px;
        }

        .feature-card {
            background: white;
            padding: 35px 30px;
            border-radius: var(--radius-lg);
            text-align: center;
            box-shadow: var(--shadow-sm);
            transition: var(--transition);
            border: 1px solid var(--gray-200);
        }

        .feature-card:hover {
            transform: translateY(-10px);
            box-shadow: var(--shadow-xl);
        }

        .feature-icon {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 25px;
        }

        .feature-icon i {
            font-size: 2rem;
            color: white;
        }

        .feature-card h3 {
            font-size: 1.3rem;
            color: var(--gray-800);
            margin-bottom: 12px;
        }

        .feature-card p {
            color: var(--text-muted);
            line-height: 1.7;
        }

        .floating {
            animation: iconFloat 2s ease-in-out infinite;
        }

        @keyframes iconFloat {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-8px); }
        }

        /* Books Section */
        #books {
            background: white;
        }

        .books-search {
            max-width: 700px;
            margin: 0 auto 40px;
            display: flex;
            gap: 12px;
        }

        .books-search input {
            flex: 1;
            padding: 16px 24px;
            border: 2px solid var(--gray-200);
            border-radius: var(--radius);
            font-size: 1rem;
            transition: var(--transition);
        }

        .books-search input:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 4px rgba(220, 38, 38, 0.1);
        }

        .books-search button {
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            color: white;
            border: none;
            padding: 16px 30px;
            border-radius: var(--radius);
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
        }

        .books-search button:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-lg);
        }

        .category-tabs {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 12px;
            margin-bottom: 50px;
        }

        .category-tab {
            background: var(--gray-100);
            border: 2px solid transparent;
            padding: 12px 24px;
            border-radius: 50px;
            font-weight: 500;
            color: var(--gray-600);
            cursor: pointer;
            transition: var(--transition);
        }

        .category-tab:hover {
            background: var(--primary-light);
            color: var(--primary);
        }

        .category-tab.active {
            background: var(--primary);
            color: white;
            border-color: var(--primary);
        }

        .books-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
            gap: 30px;
        }

        .book-card {
            background: white;
            border-radius: var(--radius-lg);
            overflow: hidden;
            box-shadow: var(--shadow-sm);
            border: 1px solid var(--gray-200);
            transition: var(--transition);
        }

        .book-card:hover {
            transform: translateY(-8px);
            box-shadow: var(--shadow-xl);
        }

        .book-cover {
            position: relative;
            height: 280px;
            background: linear-gradient(135deg, var(--gray-400), var(--gray-200));
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
        }

        .book-cover img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .book-cover i {
            font-size: 4rem;
            color: var(--gray-400);
        }

        .book-status {
            position: absolute;
            top: 12px;
            right: 12px;
            background: #10b981;
            color: white;
            padding: 6px 14px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
        }

        .book-info {
            padding: 20px;
        }

        .book-info h3 {
            font-size: 1rem;
            color: var(--gray-800);
            margin-bottom: 8px;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
            font-family: 'Inter', sans-serif;
        }

        .book-author {
            color: var(--text-muted);
            font-size: 0.9rem;
            margin-bottom: 12px;
        }

        .book-meta {
            display: flex;
            gap: 15px;
            font-size: 0.8rem;
            color: var(--gray-400);
            margin-bottom: 15px;
        }

        .view-details-btn {
            width: 100%;
            background: var(--primary-light);
            color: var(--primary);
            border: none;
            padding: 12px;
            border-radius: var(--radius);
            font-weight: 600;
            cursor: pointer;
            transition: var(--transition);
        }

        .view-details-btn:hover {
            background: var(--primary);
            color: white;
        }

        /* Study Rooms Section */
        #study-rooms {
            background: var(--gray-100);
            padding: 80px 24px;
        }

        .rooms-grid {
            max-width: 1400px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            gap: 30px;
        }

        .room-card {
            background: white;
            border-radius: var(--radius-lg);
            overflow: hidden;
            box-shadow: var(--shadow-sm);
            transition: var(--transition);
        }

        .room-card:hover {
            transform: translateY(-8px);
            box-shadow: var(--shadow-xl);
        }

        .room-image {
            height: 220px;
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            overflow: hidden;
        }

        .room-image::before {
            content: '';
            position: absolute;
            inset: 0;
            background: url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%23ffffff' fill-opacity='0.1'%3E%3Cpath d='M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E");
        }

        .room-image i {
            font-size: 4rem;
            color: white;
            opacity: 0.9;
            position: relative;
        }

        .room-info {
            padding: 25px;
        }

        .room-info h3 {
            font-size: 1.3rem;
            color: var(--gray-800);
            margin-bottom: 10px;
        }

        .room-info p {
            color: var(--text-muted);
            margin-bottom: 20px;
            line-height: 1.6;
        }

        .room-features {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 20px;
        }

        .room-feature {
            display: flex;
            align-items: center;
            gap: 6px;
            padding: 8px 14px;
            background: var(--gray-100);
            border-radius: 20px;
            font-size: 0.85rem;
            color: var(--gray-600);
        }

        .room-feature i {
            color: var(--primary);
        }

        .room-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            color: white;
            padding: 12px 25px;
            border-radius: var(--radius);
            text-decoration: none;
            font-weight: 600;
            transition: var(--transition);
        }

        .room-btn:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-lg);
            color: white;
        }

        /* Events Section */
        #events {
            background: white;
        }

        .events-grid {
            max-width: 1400px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            gap: 30px;
        }

        .event-card {
            background: white;
            border-radius: var(--radius-lg);
            overflow: hidden;
            box-shadow: var(--shadow-sm);
            border: 1px solid var(--gray-200);
            display: flex;
            transition: var(--transition);
        }

        .event-card:hover {
            transform: translateY(-5px);
            box-shadow: var(--shadow-xl);
        }

        .event-date {
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            color: white;
            padding: 25px 20px;
            text-align: center;
            min-width: 100px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .event-date .day {
            font-size: 2.5rem;
            font-weight: 700;
            line-height: 1;
        }

        .event-date .month {
            text-transform: uppercase;
            font-size: 0.9rem;
            font-weight: 600;
            opacity: 0.9;
        }

        .event-details {
            padding: 25px;
            flex: 1;
        }

        .event-details h3 {
            font-size: 1.2rem;
            color: var(--gray-800);
            margin-bottom: 10px;
        }

        .event-details p {
            color: var(--text-muted);
            font-size: 0.95rem;
            margin-bottom: 15px;
            line-height: 1.6;
        }

        .event-meta {
            display: flex;
            gap: 20px;
            font-size: 0.85rem;
            color: var(--gray-400);
        }

        .event-meta span {
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .event-meta i {
            color: var(--primary);
        }

        /* Contact Section */
        #contact {
            background: var(--gray-100);
            padding: 80px 24px;
        }

        .contact-grid {
            max-width: 1400px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 40px;
        }

        .contact-info {
            display: flex;
            flex-direction: column;
            gap: 25px;
        }

        .contact-item {
            display: flex;
            gap: 20px;
            align-items: flex-start;
        }

        .contact-icon {
            width: 60px;
            height: 60px;
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            border-radius: var(--radius);
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .contact-icon i {
            font-size: 1.5rem;
            color: white;
        }

        .contact-text h4 {
            font-size: 1.1rem;
            color: var(--gray-800);
            margin-bottom: 5px;
            font-family: 'Inter', sans-serif;
        }

        .contact-text p {
            color: var(--text-muted);
            line-height: 1.6;
        }

        .contact-map {
            border-radius: var(--radius-lg);
            overflow: hidden;
            box-shadow: var(--shadow-lg);
            height: 350px;
            background: var(--gray-200);
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .contact-map iframe {
            width: 100%;
            height: 100%;
            border: none;
        }

        /* Footer */
        footer {
            background: var(--dark);
            color: white;
            padding: 60px 24px 30px;
        }

        .footer-grid {
            max-width: 1400px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: 2fr repeat(3, 1fr);
            gap: 50px;
        }

        @media (max-width: 1024px) {
            .footer-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 768px) {
            .footer-grid {
                grid-template-columns: 1fr;
                gap: 30px;
            }
        }

        .footer-about {
            max-width: 350px;
        }

        .footer-logo {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 20px;
        }

        .footer-logo img {
            width: 45px;
            height: 45px;
        }

        .footer-logo span {
            font-family: 'Lora', serif;
            font-size: 1.4rem;
            font-weight: 700;
        }

        .footer-about p {
            color: var(--gray-400);
            line-height: 1.7;
            margin-bottom: 25px;
        }

        .social-links {
            display: flex;
            gap: 12px;
        }

        .social-links a {
            width: 42px;
            height: 42px;
            background: rgba(255,255,255,0.1);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            transition: var(--transition);
        }

        .social-links a:hover {
            background: var(--primary);
            transform: translateY(-3px);
        }

        .footer-section h4 {
            font-size: 1.1rem;
            margin-bottom: 25px;
            font-family: 'Inter', sans-serif;
            font-weight: 600;
        }

        .footer-section ul {
            list-style: none;
        }

        .footer-section li {
            margin-bottom: 12px;
        }

        .footer-section a {
            color: var(--gray-400);
            text-decoration: none;
            transition: var(--transition);
        }

        .footer-section a:hover {
            color: var(--primary);
            padding-left: 5px;
        }

        .footer-bottom {
            max-width: 1400px;
            margin: 50px auto 0;
            padding-top: 30px;
            border-top: 1px solid rgba(255,255,255,0.1);
            text-align: center;
            color: var(--gray-400);
        }

        /* Animations */
        .animate-fade-in {
            animation: fadeIn 0.6s ease forwards;
        }

        .delay-1 { animation-delay: 0.1s; }
        .delay-2 { animation-delay: 0.2s; }
        .delay-3 { animation-delay: 0.3s; }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        /* Scroll animations */
        .scroll-animate {
            opacity: 0;
            transform: translateY(30px);
            transition: all 0.6s ease;
        }

        .scroll-animate.visible {
            opacity: 1;
            transform: translateY(0);
        }

        /* Utility classes */
        .visually-hidden {
            position: absolute;
            width: 1px;
            height: 1px;
            padding: 0;
            margin: -1px;
            overflow: hidden;
            clip: rect(0, 0, 0, 0);
            border: 0;
        }

        .text-center { text-align: center; }
        .mt-5 { margin-top: 50px; }

        .btn-outline {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 24px;
            border: 2px solid var(--primary);
            color: var(--primary);
            border-radius: var(--radius);
            font-weight: 600;
            text-decoration: none;
            transition: var(--transition);
        }

        .btn-outline:hover {
            background: var(--primary);
            color: white;
        }

        .btn-primary {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 12px 28px;
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            color: white;
            border: none;
            border-radius: var(--radius);
            font-weight: 600;
            text-decoration: none;
            transition: var(--transition);
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-lg);
            color: white;
        }

        /* Pagination */
        .pagination {
            display: flex;
            justify-content: center;
            gap: 8px;
            margin-top: 40px;
        }

        .pagination-item {
            width: 42px;
            height: 42px;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 1px solid var(--gray-200);
            border-radius: var(--radius);
            font-weight: 500;
            cursor: pointer;
            transition: var(--transition);
        }

        .pagination-item:hover {
            background: var(--primary);
            color: white;
            border-color: var(--primary);
        }

        .pagination-active {
            background: var(--primary);
            color: white;
            border-color: var(--primary);
        }
    </style>
</head>
<body>
    <a class="skip-link" href="#main-content">Skip to main content</a>

    <div class="page-wrapper">
        <!-- Header -->
        <header x-data="{ scrolled: false, mobileMenuOpen: false }" 
               @scroll.window="scrolled = window.scrollY > 30" 
               :class="{ 'scrolled': scrolled }">
            <nav class="navbar">
                <a href="index.php" class="logo-container">
                    <img src="assets/images/logo.jpg" alt="Oromia Science Cafe Library" class="logo" style="height:60px;border-radius:12px;">
                    <span class="logo-text"><span class="text-gradient">Oromia Science Cafe</span></span>
                </a>
                
                <button class="mobile-menu-btn" @click="mobileMenuOpen = !mobileMenuOpen">
                    <i class="fas" :class="mobileMenuOpen ? 'fa-times' : 'fa-bars'"></i>
                </button>
                
                <!-- Language Selector -->
                <div class="language-selector" style="position: absolute; right: 140px; top: 50%; transform: translateY(-50%);">
                    <select onchange="switchLanguage(this.value)" style="padding: 6px 12px; border-radius: 6px; border: 1px solid rgba(255,255,255,0.3); background: rgba(255,255,255,0.1); color: white; font-size: 0.85rem; cursor: pointer;">
                        <option value="en">English</option>
                        <option value="am">አማርኛ</option>
                        <option value="om">Oromiffa</option>
                    </select>
                </div>
                 
                <ul class="nav-links" :class="{ 'active': mobileMenuOpen }">
                    <li style="--item-index: 0"><a href="index.php" class="active"><i class="fas fa-home me-2"></i> Home</a></li>
                    <li style="--item-index: 1"><a href="opac.php"><i class="fas fa-book me-2"></i> Catalog</a></li>
                    <li style="--item-index: 2"><a href="#study-rooms"><i class="fas fa-door-open me-2"></i> Study Rooms</a></li>
                    <li style="--item-index: 3"><a href="events.php"><i class="fas fa-calendar-alt me-2"></i> Events</a></li>
                    <li style="--item-index: 4"><a href="#contact"><i class="fas fa-envelope me-2"></i> Contact</a></li>
                    <li style="--item-index: 5"><a href="login.php" class="login-btn"><i class="fas fa-user-circle me-2"></i> Login</a></li>
                </ul>
            </nav>
        </header>

        <main id="main-content" class="main-content" tabindex="-1">
            <!-- Hero Section -->
            <section class="hero">
                <div class="slideshow-container">
                    <div class="slideshow-slide active" style="background-image: url('assets/images/emil-widlund-ZtI4l8EvyUw-unsplash.jpg')"></div>
                    <div class="slideshow-slide" style="background-image: url('assets/images/carl-beech-KIe7etWwHG8-unsplash.jpg')"></div>
                    <div class="slideshow-slide" style="background-image: url('assets/images/sara-Skcr6X_aLjU-unsplash.jpg')"></div>
                </div>
                <div class="hero-content">
                    <h1>Discover Your Next Modern knowledge</h1>
                    <p>Explore our vast collection of books, digital resources, and study spaces designed to inspire and empower your learning journey.</p>
                    <form class="hero-search" action="opac.php" method="GET">
                        <input type="text" name="search" placeholder="Search for books, authors, or topics...">
                        <button type="submit"><i class="fas fa-search"></i> Search</button>
                    </form>
                </div>
            </section>

            <!-- Features Section -->
            <section class="features scroll-animate">
                <div class="section-header">
                    <h2>What We <span class="text-gradient">Offer</span></h2>
                    <p>See what makes our library unique</p>
                </div>
                <div class="features-grid">
                    <div class="feature-card animate-fade-in">
                        <div class="feature-icon">
                            <i class="fas fa-book-open floating"></i>
                        </div>
                        <h3>Extensive Collection</h3>
                        <p>Over <?= number_format($stats['books']) ?> books across diverse subjects to satisfy every curious mind.</p>
                    </div>
                    <div class="feature-card animate-fade-in delay-1">
                        <div class="feature-icon">
                            <i class="fas fa-laptop-code floating"></i>
                        </div>
                        <h3>Digital Resources</h3>
                        <p>Tap into a premier collection of e-books, journals on JSTOR, available both online and on our library intranet.</p>
                    </div>
                    <div class="feature-card animate-fade-in delay-2">
                        <div class="feature-icon">
                            <i class="fas fa-users floating"></i>
                        </div>
                        <h3>Study Spaces</h3>
                        <p>Comfortable and quiet study rooms equipped for individual or group work.</p>
                    </div>
                    <div class="feature-card animate-fade-in">
                        <div class="feature-icon">
                            <i class="fas fa-wifi floating"></i>
                        </div>
                        <h3>Free Wi-Fi</h3>
                        <p>Stay connected with our high-speed internet access throughout the library.</p>
                    </div>
                    <div class="feature-card animate-fade-in delay-1">
                        <div class="feature-icon">
                            <i class="fas fa-calendar-alt floating"></i>
                        </div>
                        <h3>Regular Events</h3>
                        <p>Join our book clubs, author talks and educational workshops throughout the year.</p>
                    </div>
                    <div class="feature-card animate-fade-in delay-2">
                        <div class="feature-icon">
                            <i class="fas fa-child floating"></i>
                        </div>
                        <h3>Children's Zone</h3>
                        <p>Special programs and collections designed for young readers and learners.</p>
                    </div>
                </div>
            </section>

            <!-- Books Section -->
            <section id="books">
                <div class="section scroll-animate">
                    <div class="section-header">
                        <h2>Explore Our <span class="text-gradient">Collection</span></h2>
                        <p>Thousands of books at your fingertips</p>
                    </div>
                    
                    <form class="books-search" action="opac.php" method="GET">
                        <input type="text" name="search" placeholder="Type here to search by Title | Author | Publisher | Tag">
                        <button type="submit"><i class="fas fa-search"></i> Search</button>
                    </form>
                    
                    <div class="category-tabs">
                        <button class="category-tab active" onclick="filterBooks('all', this)">ALL BOOKS</button>
                        <?php foreach (array_slice($categories, 0, 8) as $cat): ?>
                            <button class="category-tab" onclick="filterBooks(<?= $cat['id'] ?>, this)"><?= htmlspecialchars($cat['name']) ?></button>
                        <?php endforeach; ?>
                    </div>
                    
                    <div class="books-grid">
                        <?php foreach ($recentBooks as $book): ?>
                        <div class="book-card scroll-animate">
                            <div class="book-cover">
                                <i class="fas fa-book"></i>
                                <span class="book-status"><?= ($book['avail'] ?? 0) > 0 ? 'Available' : 'Unavailable' ?></span>
                            </div>
                            <div class="book-info">
                                <h3><?= htmlspecialchars($book['title']) ?></h3>
                                <p class="book-author"><?= htmlspecialchars($book['author'] ?? 'Unknown Author') ?></p>
                                <div class="book-meta">
                                    <span><i class="fas fa-language"></i> <?= $book['language'] ?? 'English' ?></span>
                                    <span><i class="fas fa-map-marker"></i> <?= $book['shelf_number'] ?? 'N/A' ?></span>
                                </div>
                                <button class="view-details-btn" onclick="location.href='opac-detail.php?id=<?= $book['id'] ?>'">
                                    View Details
                                </button>
                            </div>
                        </div>
                        <?php endforeach; ?>
                        <?php if (empty($recentBooks)): ?>
                        <p style="grid-column: 1/-1; text-align: center; color: var(--text-muted); padding: 40px;">
                            No books found. Check back soon for new additions!
                        </p>
                        <?php endif; ?>
                    </div>
                    
                    <div class="pagination">
                        <span class="pagination-item pagination-active">1</span>
                        <span class="pagination-item">2</span>
                        <span class="pagination-item">3</span>
                        <span class="pagination-item">...</span>
                        <span class="pagination-item">10</span>
                    </div>
                    
                    <div class="text-center mt-5">
                        <a href="opac.php" class="btn-primary">
                            Browse Full Catalog <i class="fas fa-arrow-right"></i>
                        </a>
                    </div>
                </div>
            </section>

            <!-- Study Rooms Section -->
            <section id="study-rooms">
                <div class="section scroll-animate">
                    <div class="section-header">
                        <h2>Our Study <span class="text-gradient">Spaces</span></h2>
                        <p>Modern facilities for focused learning</p>
                    </div>
                    <div class="rooms-grid">
                        <div class="room-card scroll-animate">
                            <div class="room-image">
                                <i class="fas fa-users"></i>
                            </div>
                            <div class="room-info">
                                <h3>Group Study Room</h3>
                                <p>Collaborative spaces for group projects and study sessions with whiteboard and display screen.</p>
                                <div class="room-features">
                                    <span class="room-feature"><i class="fas fa-users"></i> 6-8 People</span>
                                    <span class="room-feature"><i class="fas fa-wifi"></i> Wi-Fi</span>
                                    <span class="room-feature"><i class="fas fa-plug"></i> Power</span>
                                </div>
                                <a href="rooms.php" class="room-btn">
                                    Book Now <i class="fas fa-arrow-right"></i>
                                </a>
                            </div>
                        </div>
                        <div class="room-card scroll-animate">
                            <div class="room-image">
                                <i class="fas fa-user"></i>
                            </div>
                            <div class="room-info">
                                <h3>Individual Study Carrel</h3>
                                <p>Private study spaces for focused individual work with all necessary amenities.</p>
                                <div class="room-features">
                                    <span class="room-feature"><i class="fas fa-user"></i> 1 Person</span>
                                    <span class="room-feature"><i class="fas fa-wifi"></i> Wi-Fi</span>
                                    <span class="room-feature"><i class="fas fa-plug"></i> Power</span>
                                </div>
                                <a href="rooms.php" class="room-btn">
                                    Book Now <i class="fas fa-arrow-right"></i>
                                </a>
                            </div>
                        </div>
                        <div class="room-card scroll-animate">
                            <div class="room-image">
                                <i class="fas fa-chalkboard"></i>
                            </div>
                            <div class="room-info">
                                <h3>Conference Room</h3>
                                <p>Professional meeting space equipped with presentation technology for seminars and workshops.</p>
                                <div class="room-features">
                                    <span class="room-feature"><i class="fas fa-users"></i> 15-20 People</span>
                                    <span class="room-feature"><i class="fas fa-tv"></i> Display</span>
                                    <span class="room-feature"><i class="fas fa-wifi"></i> Wi-Fi</span>
                                </div>
                                <a href="rooms.php" class="room-btn">
                                    Book Now <i class="fas fa-arrow-right"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Events Section -->
            <?php if (!empty($upcomingEvents)): ?>
            <section id="events">
                <div class="section scroll-animate">
                    <div class="section-header">
                        <h2>Upcoming <span class="text-gradient">Events</span></h2>
                        <p>Join our workshops, book clubs, and community programs</p>
                    </div>
                    <div class="events-grid">
                        <?php foreach ($upcomingEvents as $event): 
                            $date = new DateTime($event['event_date']);
                        ?>
                        <div class="event-card scroll-animate">
                            <div class="event-date">
                                <span class="day"><?= $date->format('d') ?></span>
                                <span class="month"><?= $date->format('M') ?></span>
                            </div>
                            <div class="event-details">
                                <h3><?= htmlspecialchars($event['title']) ?></h3>
                                <p><?= htmlspecialchars(substr($event['description'] ?? '', 0, 120)) ?>...</p>
                                <div class="event-meta">
                                    <?php if ($event['start_time']): ?>
                                    <span><i class="fas fa-clock"></i> <?= date('g:i A', strtotime($event['start_time'])) ?></span>
                                    <?php endif; ?>
                                    <?php if ($event['location']): ?>
                                    <span><i class="fas fa-map-marker-alt"></i> <?= htmlspecialchars($event['location']) ?></span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="text-center mt-5">
                        <a href="events.php" class="btn-primary">
                            View All Events <i class="fas fa-arrow-right"></i>
                        </a>
                    </div>
                </div>
            </section>
            <?php endif; ?>

            <!-- E-Resources Section -->
            <section id="eresources" style="background: var(--gray-100); padding: 80px 24px;">
                <div style="max-width: 1400px; margin: 0 auto;">
                    <div class="section-header scroll-animate">
                        <h2>E-Resources & <span class="text-gradient">Databases</span></h2>
                        <p>Access thousands of academic journals, e-books, and research databases</p>
                    </div>
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 24px;">
                        <a href="https://www.jstor.org/" target="_blank" class="feature-card scroll-animate" style="text-decoration: none; text-align: center;">
                            <div style="width: 70px; height: 70px; background: linear-gradient(135deg, #005475, #003d55); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 20px;">
                                <i class="fas fa-landmark" style="font-size: 1.8rem; color: white;"></i>
                            </div>
                            <h3 style="color: var(--gray-800); margin-bottom: 10px;">JSTOR</h3>
                            <p style="color: var(--text-muted); font-size: 0.95rem;">Academic journals, books, and primary sources</p>
                            <span style="color: var(--primary); font-size: 0.85rem; margin-top: 12px; display: inline-block;"><i class="fas fa-external-link-alt"></i> Access Now</span>
                        </a>
                        <a href="https://scholar.google.com/" target="_blank" class="feature-card scroll-animate" style="text-decoration: none; text-align: center;">
                            <div style="width: 70px; height: 70px; background: linear-gradient(135deg, #4285f4, #1a73e8); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 20px;">
                                <i class="fas fa-graduation-cap" style="font-size: 1.8rem; color: white;"></i>
                            </div>
                            <h3 style="color: var(--gray-800); margin-bottom: 10px;">Google Scholar</h3>
                            <p style="color: var(--text-muted); font-size: 0.95rem;">Free academic search engine</p>
                            <span style="color: var(--primary); font-size: 0.85rem; margin-top: 12px; display: inline-block;"><i class="fas fa-external-link-alt"></i> Search Now</span>
                        </a>
                        <a href="https://pubmed.ncbi.nlm.nih.gov/" target="_blank" class="feature-card scroll-animate" style="text-decoration: none; text-align: center;">
                            <div style="width: 70px; height: 70px; background: linear-gradient(135deg, #1e8e3e, #137333); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 20px;">
                                <i class="fas fa-dna" style="font-size: 1.8rem; color: white;"></i>
                            </div>
                            <h3 style="color: var(--gray-800); margin-bottom: 10px;">PubMed</h3>
                            <p style="color: var(--text-muted); font-size: 0.95rem;">Medical and life sciences literature</p>
                            <span style="color: var(--primary); font-size: 0.85rem; margin-top: 12px; display: inline-block;"><i class="fas fa-external-link-alt"></i> Access Now</span>
                        </a>
                        <a href="eresources.php" class="feature-card scroll-animate" style="text-decoration: none; text-align: center;">
                            <div style="width: 70px; height: 70px; background: linear-gradient(135deg, var(--primary), var(--primary-dark)); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 20px;">
                                <i class="fas fa-database" style="font-size: 1.8rem; color: white;"></i>
                            </div>
                            <h3 style="color: var(--gray-800); margin-bottom: 10px;">View All Resources</h3>
                            <p style="color: var(--text-muted); font-size: 0.95rem;">Browse our complete e-resource collection</p>
                            <span style="color: var(--primary); font-size: 0.85rem; margin-top: 12px; display: inline-block;"><i class="fas fa-arrow-right"></i> Explore More</span>
                        </a>
                    </div>
                </div>
            </section>

            <!-- Contact Section -->
            <section id="contact">
                <div class="section-header scroll-animate">
                    <h2>Get in <span class="text-gradient">Touch</span></h2>
                    <p>We'd love to hear from you</p>
                </div>
                <div class="contact-grid">
                    <div class="contact-info">
                        <div class="contact-item">
                            <div class="contact-icon">
                                <i class="fas fa-map-marker-alt"></i>
                            </div>
                            <div class="contact-text">
                                <h4>Our Location</h4>
                                <p>Adama, Oromia<br>Ethiopia</p>
                            </div>
                        </div>
                        <div class="contact-item">
                            <div class="contact-icon">
                                <i class="fas fa-phone"></i>
                            </div>
                            <div class="contact-text">
                                <h4>Phone Number</h4>
                                <p>+251 22 123 4567</p>
                            </div>
                        </div>
                        <div class="contact-item">
                            <div class="contact-icon">
                                <i class="fas fa-envelope"></i>
                            </div>
                            <div class="contact-text">
                                <h4>Email Address</h4>
                                <p>admin@ostsc.org.et</p>
                            </div>
                        </div>
                        <div class="contact-item">
                            <div class="contact-icon">
                                <i class="fas fa-clock"></i>
                            </div>
                            <div class="contact-text">
                                <h4>Opening Hours</h4>
                                <p><strong style="color: #10b981;">Open to the Public - 24/7</strong><br>
                                Online Services: 24/7<br>
                                Office Hours: Mon-Sat: 8AM-5PM</p>
                            </div>
                        </div>
                    </div>
                    <div class="contact-map">
                        <iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3914.058!2d38.797!3d8.547!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x0%3A0x0!2zOMKwMzInNTEuMCJOIDM4wrA0NycyMy42IkU!5e0!3m2!1sen!2set!4v1600000000000!5m2!1sen!2set" allowfullscreen="" loading="lazy"></iframe>
                    </div>
                </div>
            </section>
        </main>

        <!-- Footer -->
        <footer>
            <div class="footer-grid">
                <div class="footer-about">
                    <div class="footer-logo">
                        <img src="assets/images/logo.jpg" alt="Oromia Science Cafe Library">
                        <span><span class="text-gradient">Oromia Science Cafe</span></span>
                    </div>
                    <p>Your gateway to knowledge. Committed to excellence in digital information services for the Oromia region and beyond.</p>
                    <div class="social-links">
                        <a href="#"><i class="fab fa-facebook-f"></i></a>
                        <a href="#"><i class="fab fa-twitter"></i></a>
                        <a href="#"><i class="fab fa-instagram"></i></a>
                        <a href="#"><i class="fab fa-linkedin-in"></i></a>
                    </div>
                </div>
                <div class="footer-section">
                    <h4>Quick Links</h4>
                    <ul>
                        <li><a href="index.php">Home</a></li>
                        <li><a href="opac.php">Book Catalog</a></li>
                        <li><a href="eresources.php">E-Resources</a></li>
                        <li><a href="events.php">Events</a></li>
                        <li><a href="rooms.php">Study Rooms</a></li>
                    </ul>
                </div>
                <div class="footer-section">
                    <h4>Services</h4>
                    <ul>
                        <li><a href="circulation-rules.php">Borrowing Rules</a></li>
                        <li><a href="digital-collections.php">Digital Collections</a></li>
                        <li><a href="events.php">Upcoming Events</a></li>
                        <li><a href="#contact">Contact Us</a></li>
                    </ul>
                </div>
                <div class="footer-section">
                    <h4>Contact</h4>
                    <ul>
                        <li><i class="fas fa-map-marker-alt me-2"></i> Adama, Oromia, Ethiopia</li>
                        <li><i class="fas fa-phone me-2"></i> +251 22 123 4567</li>
                        <li><i class="fas fa-envelope me-2"></i> admin@ostsc.org.et</li>
                        <li><i class="fas fa-clock me-2"></i> Mon-Sat: 8AM-8PM</li>
                    </ul>
                </div>
            </div>
            <div class="footer-bottom">
                <p>&copy; <?= date('Y') ?> Oromia Science Cafe Library. All Rights Reserved. | Oromia Science and Technology Authority</p>
            </div>
        </footer>
    </div>

    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.data('header', () => ({
                scrolled: false,
                mobileMenuOpen: false
            }));
        });

        // Slideshow
        document.addEventListener('DOMContentLoaded', function() {
            const slides = document.querySelectorAll('.slideshow-slide');
            let currentSlide = 0;

            function nextSlide() {
                slides[currentSlide].classList.remove('active');
                currentSlide = (currentSlide + 1) % slides.length;
                slides[currentSlide].classList.add('active');
            }

            setInterval(nextSlide, 10000);

            // Scroll animations
            const observerOptions = {
                threshold: 0.1,
                rootMargin: '0px 0px -50px 0px'
            };

            const observer = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('visible');
                        observer.unobserve(entry.target);
                    }
                });
            }, observerOptions);

            document.querySelectorAll('.scroll-animate').forEach(el => observer.observe(el));

            // Category filter
            window.filterBooks = function(category, btn) {
                document.querySelectorAll('.category-tab').forEach(t => t.classList.remove('active'));
                btn.classList.add('active');
            };
            
            // Language switcher
            window.switchLanguage = function(lang) {
                localStorage.setItem('preferredLanguage', lang);
                window.location.href = '?lang=' + lang;
            };
            
            // Load preferred language
            const savedLang = localStorage.getItem('preferredLanguage');
            if (savedLang) {
                const langSelect = document.querySelector('.language-selector select');
                if (langSelect) langSelect.value = savedLang;
            }
        });
    </script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <script src="assets/js/pwa.js"></script>
</body>
</html>
