<?php
session_start();
require '../includes/db.php';

// Check if user is logged in
if (!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true) {
    header("Location: login.php");
    exit;
}


// Database configuration
$host = 'localhost';
$dbname = 'paysure_insurance';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    error_log("Database connection failed: " . $e->getMessage());
    die("Database connection failed");
}

if (isset($_POST['upload_profile'])) {
    $image = $_FILES['profile_image'];

    if ($image['error'] === 0) {
        // Create uploads directory if it doesn't exist
        $uploadDir = "uploads/profile/";
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        $ext = pathinfo($image['name'], PATHINFO_EXTENSION);
        $filename = "profile_" . $_SESSION['user_id'] . "." . $ext;
        $path = $uploadDir . $filename;

        // Move uploaded file
        if (move_uploaded_file($image['tmp_name'], $path)) {
            // Use PDO instead of mysqli
            $stmt = $pdo->prepare("UPDATE users SET profile_image=? WHERE id=?");
            $stmt->execute([$filename, $_SESSION['user_id']]);

            $_SESSION['profile_image'] = $filename;
            $_SESSION['success'] = "Profile image updated successfully!";
        } else {
            $_SESSION['error'] = "Failed to upload image. Please check directory permissions.";
        }

        header("Location: ".$_SERVER['PHP_SELF']);
        exit();
    }
}

// $user_id = $_SESSION['user_id'];

// $notifQuery = $conn->prepare("SELECT * FROM notifications WHERE user_id=? ORDER BY created_at DESC LIMIT 10");
// $notifQuery->bind_param("i", $user_id);
// $notifQuery->execute();
// $notifications = $notifQuery->get_result();

// $countQuery = $conn->prepare("SELECT COUNT(*) AS unread FROM notifications WHERE user_id=? AND is_read=0");
// $countQuery->bind_param("i", $user_id);
// $countQuery->execute();
// $unreadCount = $countQuery->get_result()->fetch_assoc()['unread'];

// ?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CRM Dashboard - Animated</title>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        :root {
            --primary: oklch(0.75 0.2 130);
            --sidebar-bg: oklch(0.15 0 0);
            --sidebar-accent: oklch(0.25 0 0);
            --background: oklch(0.98 0 0);
            --card-bg: white;
            --text-primary: oklch(0.145 0 0);
            --text-muted: oklch(0.556 0 0);
            --border: oklch(0.922 0 0);
            --shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
        }

        /* === FIX 1: ADDED DARK MODE STYLES === */
        body.dark-mode {
            --background: oklch(0.15 0 0);
            --card-bg: oklch(0.2 0 0);
            --text-primary: oklch(0.95 0 0);
            --text-muted: oklch(0.6 0 0);
            --border: oklch(0.3 0 0);
            --sidebar-bg: oklch(0.1 0 0);
            --sidebar-accent: oklch(0.2 0 0);
            --shadow: 0 1px 3px rgba(0, 0, 0, 0.5);
        }
        /* === END OF FIX === */

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
            background: var(--background);
            color: var(--text-primary);
            overflow-x: hidden;
            transition: background-color 0.3s ease, color 0.3s ease;
        }

        .chart-card, .stat-card, .header, .sidebar, .progress-fill {
            transition: background-color 0.3s ease, border-color 0.3s ease;
        }
    

        /* Animations */
        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes slideInLeft {
            from {
                opacity: 0;
                transform: translateX(-30px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }

        @keyframes slideInRight {
            from {
                opacity: 0;
                transform: translateX(30px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }

        @keyframes scaleIn {
            from {
                opacity: 0;
                transform: scale(0.9);
            }
            to {
                opacity: 1;
                transform: scale(1);
            }
        }

        @keyframes progressBar {
            from {
                width: 0;
            }
        }

        @keyframes pulse {
            0%, 100% {
                opacity: 1;
            }
            50% {
                opacity: 0.5;
            }
        }

        /* Layout */
        .dashboard-container {
            display: flex;
            min-height: 100vh;
        }

        /* Sidebar */
        .sidebar {
            width: 260px;
            background: var(--sidebar-bg);
            color: white;
            padding: 24px 16px;
            position: fixed;
            height: 100vh;
            overflow-y: auto;
            animation: slideInLeft 0.5s ease-out;
        }

        .logo {
            font-size: 24px;
            font-weight: bold;
            margin-bottom: 24px;
            padding: 0 12px;
            animation: fadeIn 0.6s ease-out 0.2s both;
        }

        .logo span {
            color: var(--primary);
        }

        .search-box {
            margin-bottom: 24px;
            animation: fadeIn 0.6s ease-out 0.3s both;
        }

        .search-box input {
            width: 100%;
            padding: 10px 16px;
            background: var(--sidebar-accent);
            border: none;
            border-radius: 8px;
            color: white;
            font-size: 14px;
            transition: all 0.3s ease;
        }

        .search-box input:focus {
            outline: none;
            background: oklch(0.3 0 0);
            transform: scale(1.02);
        }

        .search-box input::placeholder {
            color: oklch(0.7 0 0);
        }

        .nav-menu {
            list-style: none;
        }

        .nav-item {
            margin-bottom: 8px;
            animation: fadeIn 0.6s ease-out both;
        }

        .nav-item:nth-child(1) { animation-delay: 0.4s; }
        .nav-item:nth-child(2) { animation-delay: 0.45s; }
        .nav-item:nth-child(3) { animation-delay: 0.5s; }
        .nav-item:nth-child(4) { animation-delay: 0.55s; }
        .nav-item:nth-child(5) { animation-delay: 0.6s; }
        .nav-item:nth-child(6) { animation-delay: 0.65s; }
        .nav-item:nth-child(7) { animation-delay: 0.7s; }
        .nav-item:nth-child(8) { animation-delay: 0.75s; }

        .nav-link {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 16px;
            color: white;
            text-decoration: none;
            border-radius: 8px;
            transition: all 0.3s ease;
            font-size: 14px;
        }

        .nav-link:hover {
            background: var(--sidebar-accent);
            transform: translateX(5px);
        }

        .nav-link.active {
            background: var(--primary);
            color: var(--text-primary);
            font-weight: 600;
        }

        .nav-icon {
            width: 20px;
            height: 20px;
        }

        /* Main Content */
        .main-content {
            flex: 1;
            margin-left: 260px;
            display: flex;
            flex-direction: column;
        }

        /* Header */
     /* Header */
        .header {
            background: white;
            padding: 24px 32px;
            border-bottom: 1px solid var(--border);
            display: flex;
            justify-content: space-between;
            align-items: center;
            animation: slideInRight 0.5s ease-out;

            /* === FIX: These two lines make the header stay on top === */
            position: relative;
            z-index: 10;
        }

        .header-title h1 {
            font-size: 28px;
            margin-bottom: 4px;
            animation: fadeIn 0.8s ease-out 0.3s both;
        }

        .header-title p {
            color: var(--text-muted);
            font-size: 14px;
            animation: fadeIn 0.8s ease-out 0.4s both;
        }

        .header-actions {
            display: flex;
            align-items: center;
            gap: 16px;
            animation: fadeIn 0.8s ease-out 0.5s both;
        }

        .icon-btn {
            width: 40px;
            height: 40px;
            border: none;
            background: transparent;
            cursor: pointer;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s ease;
        }

        .icon-btn:hover {
            background: var(--background);
            transform: scale(1.1) rotate(5deg);
        }

        .user-profile {
            display: flex;
            align-items: center;
            gap: 12px;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .user-profile:hover {
            transform: translateY(-2px);
        }

        .avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            object-fit: cover;
        }

        .user-info {
            text-align: left;
        }

        .user-name {
            font-weight: 600;
            font-size: 14px;
        }

        .user-email {
            color: var(--text-muted);
            font-size: 12px;
        }

        /* Content Area */
        .content {
            padding: 32px;
            flex: 1;
        }

        /* Stat Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 32px;
        }

        .stat-card {
            background: white;
            padding: 24px;
            border-radius: 12px;
            box-shadow: var(--shadow);
            transition: all 0.3s ease;
            animation: scaleIn 0.5s ease-out both;
            cursor: pointer;
        }

        .stat-card:nth-child(1) { animation-delay: 0.1s; }
        .stat-card:nth-child(2) { animation-delay: 0.2s; }
        .stat-card:nth-child(3) { animation-delay: 0.3s; }
        .stat-card:nth-child(4) { animation-delay: 0.4s; }

        .stat-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.15);
        }

        .stat-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 16px;
        }

        .stat-icon {
            width: 40px;
            height: 40px;
            background: var(--background);
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s ease;
        }

        .stat-card:hover .stat-icon {
            background: var(--primary);
            transform: rotate(360deg);
        }

        .stat-title {
            color: var(--text-muted);
            font-size: 14px;
            margin-bottom: 8px;
        }

        .stat-value {
            font-size: 32px;
            font-weight: bold;
            margin-bottom: 8px;
        }

        .stat-change {
            font-size: 14px;
            font-weight: 600;
        }

        .stat-change.positive {
            color: #10b981;
        }

        .stat-change.negative {
            color: #ef4444;
        }

        /* Charts Section */
        .charts-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 24px;
            margin-bottom: 32px;
        }

        .chart-card {
            background: white;
            padding: 24px;
            border-radius: 12px;
            box-shadow: var(--shadow);
            animation: fadeIn 0.8s ease-out 0.6s both;
        }

        .chart-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 24px;
        }

        .chart-title {
            font-size: 18px;
            font-weight: 600;
        }

        .toggle-buttons {
            display: flex;
            gap: 8px;
        }

        .toggle-btn {
            padding: 8px 16px;
            border: none;
            background: var(--background);
            border-radius: 6px;
            cursor: pointer;
            font-size: 14px;
            transition: all 0.3s ease;
        }

        .toggle-btn.active {
            background: var(--primary);
            color: var(--text-primary);
            font-weight: 600;
        }

        .toggle-btn:hover {
            transform: scale(1.05);
        }

        /* Calendar */
        .calendar {
            animation: fadeIn 0.8s ease-out 0.7s both;
        }

        .calendar-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .calendar-title {
            font-size: 16px;
            font-weight: 600;
        }

        .calendar-nav {
            display: flex;
            gap: 8px;
        }

        .calendar-nav button {
            width: 32px;
            height: 32px;
            border: none;
            background: var(--background);
            border-radius: 6px;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .calendar-nav button:hover {
            background: var(--primary);
            transform: scale(1.1);
        }

        .calendar-days {
            display: grid;
            grid-template-columns: repeat(7, 1fr);
            gap: 8px;
            margin-bottom: 12px;
        }

        .calendar-day-label {
            text-align: center;
            font-size: 12px;
            color: var(--text-muted);
            padding: 4px;
        }

        .calendar-date {
            aspect-ratio: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 6px;
            cursor: pointer;
            transition: all 0.3s ease;
            font-size: 14px;
        }

        .calendar-date:hover {
            background: var(--background);
            transform: scale(1.1);
        }

        .calendar-date.active {
            background: var(--primary);
            color: var(--text-primary);
            font-weight: 600;
        }

        .calendar-date.other-month {
            color: var(--text-muted);
            opacity: 0.5;
        }


        /* === NEW PROFILE DROPDOWN STYLES === */
        .user-profile-container {
            position: relative;
        }

        .user-profile {
            cursor: pointer;
        }

        .profile-dropdown {
            display: none; /* Hidden by default */
            position: absolute;
            top: calc(100% + 10px); /* Position below the header */
            right: 0;
            width: 220px;
            background: var(--card-bg);
            border: 1px solid var(--border);
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            z-index: 1000;
            overflow: hidden;
            animation: fadeIn 0.2s ease-out;
        }

        .profile-dropdown.show {
            display: block; /* Show when this class is added */
        }

        .dropdown-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 16px;
            color: var(--text-primary);
            text-decoration: none;
            font-size: 14px;
            transition: background-color 0.2s ease;
        }

        .dropdown-item svg {
            color: var(--text-muted);
        }

        .dropdown-item:hover {
            background: var(--background);
        }

        .dropdown-divider {
            height: 1px;
            background: var(--border);
            margin: 4px 0;
        }
        /* === END OF DROPDOWN STYLES === */

        /* Bottom Section */
        .bottom-grid {
            display: grid;
            grid-template-columns: 1fr 2fr;
            gap: 24px;
        }

        .user-stats-card {
            background: white;
            padding: 24px;
            border-radius: 12px;
            box-shadow: var(--shadow);
            animation: fadeIn 0.8s ease-out 0.8s both;
        }

        .user-stats-title {
            font-size: 18px;
            font-weight: 600;
            margin-bottom: 24px;
        }

        .user-stat-item {
            margin-bottom: 24px;
        }

        .user-stat-header {
            display: flex;
            justify-content: space-between;
            margin-bottom: 8px;
        }

        .user-stat-label {
            font-size: 14px;
            color: var(--text-muted);
        }

        .user-stat-value {
            font-size: 14px;
            font-weight: 600;
        }

        .progress-bar {
            height: 8px;
            background: var(--background);
            border-radius: 4px;
            overflow: hidden;
        }

        .progress-fill {
            height: 100%;
            background: var(--primary);
            border-radius: 4px;
            animation: progressBar 1.5s ease-out;
            transition: width 0.3s ease;
        }

        .user-stat-item:hover .progress-fill {
            filter: brightness(1.2);
        }

        /* Schedule */
        .schedule-card {
            background: white;
            padding: 24px;
            border-radius: 12px;
            box-shadow: var(--shadow);
            animation: fadeIn 0.8s ease-out 0.9s both;
        }

        .schedule-title {
            font-size: 18px;
            font-weight: 600;
            margin-bottom: 24px;
        }

        .schedule-item {
            display: flex;
            align-items: center;
            gap: 16px;
            padding: 16px;
            border-radius: 8px;
            margin-bottom: 12px;
            transition: all 0.3s ease;
            cursor: pointer;
        }

        .schedule-item:hover {
            background: var(--background);
            transform: translateX(5px);
        }

        .schedule-checkbox {
            width: 20px;
            height: 20px;
            border: 2px solid var(--border);
            border-radius: 4px;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .schedule-checkbox:hover {
            border-color: var(--primary);
            transform: scale(1.1);
        }

        .schedule-checkbox.checked {
            background: var(--primary);
            border-color: var(--primary);
        }

        .schedule-time {
            font-size: 14px;
            color: var(--text-muted);
            min-width: 80px;
        }

        .schedule-details {
            flex: 1;
        }

        .schedule-event {
            font-weight: 600;
            margin-bottom: 4px;
        }

        .schedule-attendees {
            font-size: 12px;
            color: var(--text-muted);
        }

        /* Responsive */
        @media (max-width: 1024px) {
            .sidebar {
                width: 220px;
            }
            .main-content {
                margin-left: 220px;
            }
            .charts-grid,
            .bottom-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
            }
            .main-content {
                margin-left: 0;
            }
            .header {
                padding: 16px;
            }
            .content {
                padding: 16px;
            }
            .stats-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <aside class="sidebar">
            <div class="logo">
                <span>Paysure</span> Dashboard
            </div>
            
            <ul class="nav-menu">
                <!-- <li class="nav-item">
    <a href="registration.php" class="nav-link">
        <svg class="nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
        </svg>
        <span>Overview</span>
    </a>
</li> -->


                <li class="nav-item has-submenu">
            <a href="#" class="nav-link" onclick="toggleSubmenu(event)">
                <svg class="nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M4 4h16v16H4zM4 4l8 8 8-8" />
                </svg>
                <span>Profile</span>
                <svg class="arrow-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24" width="16" height="16">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                </svg>
            </a>

            <ul class="submenu">
                <li><a href="edit-profile.php">Edit Profile</a></li>
                <li><a href="kyc_details.php">Member KYC List</a></li>
                <!-- <li><a href="franchise_registration.php">franchise</a></li>
                <li><a href="mydirect.php">franchise2</a></li> -->
            </ul>
        </li>
        <style>
        /* Submenu */
.submenu {
    background: #025b8e;
    list-style: none;
    margin: 0;
    padding: 0;
    display: none;
}

.submenu li a {
    display: block;
    padding: 10px 40px;
    color: #e0e0e0;
    text-decoration: none;
    font-size: 14px;
}

.submenu li a:hover {
    background: #0373b3;
    color: #fff;
}

/* Active Dropdown */
.nav-item.active .submenu {
    display: block;
}

.nav-item.active .arrow-icon {
    transform: rotate(90deg);
}
</style>

<script>
function toggleSubmenu(event) {
    event.preventDefault();
    const parent = event.currentTarget.parentElement;
    parent.classList.toggle('active');
}
</script>



<!-- <li class="nav-item">
    <a href="registration.php" class="nav-link">
        <svg class="nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                d="M12 11c.828 0 1.5-.672 1.5-1.5S12.828 8 12 8s-1.5.672-1.5 1.5S11.172 11 12 11zm0 0v4m-8 4h16M4 19V5a2 2 0 012-2h12a2 2 0 012 2v14" />
        </svg>
        <span>Registration</span>
    </a>
</li> -->

<li class="nav-item has-submenu">
            <a href="#" class="nav-link" onclick="toggleSubmenu(event)">
                <svg class="nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M4 4h16v16H4zM4 4l8 8 8-8" />
                </svg>
                <span>Registration</span>
                <svg class="arrow-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24" width="16" height="16">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                </svg>
            </a>

            <ul class="submenu">
                <li><a href="registration.php">Member Joining</a></li>
                <li><a href="franchise_registration.php">Franchise Joining</a></li>
            </ul>
        </li>
        <style>
        /* Submenu */
.submenu {
    background: #025b8e;
    list-style: none;
    margin: 0;
    padding: 0;
    display: none;
}

.submenu li a {
    display: block;
    padding: 10px 40px;
    color: #e0e0e0;
    text-decoration: none;
    font-size: 14px;
}

.submenu li a:hover {
    background: #0373b3;
    color: #fff;
}

/* Active Dropdown */
.nav-item.active .submenu {
    display: block;
}

.nav-item.active .arrow-icon {
    transform: rotate(90deg);
}
</style>

<script>
function toggleSubmenu(event) {
    event.preventDefault();
    const parent = event.currentTarget.parentElement;
    parent.classList.toggle('active');
}
</script>

    <li class="nav-item has-submenu">
            <a href="#" class="nav-link" onclick="toggleSubmenu(event)">
                <svg class="nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M4 4h16v16H4zM4 4l8 8 8-8" />
                </svg>
                <span>Genelogy</span>
                <svg class="arrow-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24" width="16" height="16">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                </svg>
            </a>

            <ul class="submenu">
                <li><a href="mydirect.php">My Direct</a></li>
                <li><a href="team-summary.php">Team Summary</a></li>
            </ul>
        </li>
        <style>
        /* Submenu */
.submenu {
    background: #025b8e;
    list-style: none;
    margin: 0;
    padding: 0;
    display: none;
}

.submenu li a {
    display: block;
    padding: 10px 40px;
    color: #e0e0e0;
    text-decoration: none;
    font-size: 14px;
}

.submenu li a:hover {
    background: #0373b3;
    color: #fff;
}

/* Active Dropdown */
.nav-item.active .submenu {
    display: block;
}

.nav-item.active .arrow-icon {
    transform: rotate(90deg);
}
</style>

<script>
function toggleSubmenu(event) {
    event.preventDefault();
    const parent = event.currentTarget.parentElement;
    parent.classList.toggle('active');
}
</script>

                <li class="nav-item has-submenu">
            <a href="#" class="nav-link" onclick="toggleSubmenu(event)">
                <svg class="nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M4 4h16v16H4zM4 4l8 8 8-8" />
                </svg>
                <span>Income</span>
                <svg class="arrow-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24" width="16" height="16">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                </svg>
            </a>

            <ul class="submenu">
                <li><a href="matching-bonus-details.php">Matching Bonus</a></li>
                <li><a href="direct-sponsor-bonus.php">Sponsor Bonus</a></li>
                <li><a href="Rank Income Details.php">Repurchase Bonus</a></li>
            </ul>
        </li>
        <style>
        /* Submenu */
.submenu {
    background: #025b8e;
    list-style: none;
    margin: 0;
    padding: 0;
    display: none;
}

.submenu li a {
    display: block;
    padding: 10px 40px;
    color: #e0e0e0;
    text-decoration: none;
    font-size: 14px;
}

.submenu li a:hover {
    background: #0373b3;
    color: #fff;
}

/* Active Dropdown */
.nav-item.active .submenu {
    display: block;
}

.nav-item.active .arrow-icon {
    transform: rotate(90deg);
}
</style>

<script>
function toggleSubmenu(event) {
    event.preventDefault();
    const parent = event.currentTarget.parentElement;
    parent.classList.toggle('active');
}
</script>
                <li class="nav-item has-submenu">
            <a href="#" class="nav-link" onclick="toggleSubmenu(event)">
                <svg class="nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M4 4h16v16H4zM4 4l8 8 8-8" />
                </svg>
                <span>User Payment</span>
                <svg class="arrow-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24" width="16" height="16">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                </svg>
            </a>

            <ul class="submenu">
                <li><a href="user_pending_payments.php">Binary Pending Payment</a></li>
                <li><a href="cappin_report.php">Cappin Report</a></li>
            </ul>
        </li>
        <style>
        /* Submenu */
.submenu {
    background: #025b8e;
    list-style: none;
    margin: 0;
    padding: 0;
    display: none;
}

.submenu li a {
    display: block;
    padding: 10px 40px;
    color: #e0e0e0;
    text-decoration: none;
    font-size: 14px;
}

.submenu li a:hover {
    background: #0373b3;
    color: #fff;
}

/* Active Dropdown */
.nav-item.active .submenu {
    display: block;
}

.nav-item.active .arrow-icon {
    transform: rotate(90deg);
}
</style>

<script>
function toggleSubmenu(event) {
    event.preventDefault();
    const parent = event.currentTarget.parentElement;
    parent.classList.toggle('active');
}
</script>
                <li class="nav-item has-submenu">
            <a href="#" class="nav-link" onclick="toggleSubmenu(event)">
                <svg class="nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M4 4h16v16H4zM4 4l8 8 8-8" />
                </svg>
                <span>User</span>
                <svg class="arrow-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24" width="16" height="16">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                </svg>
            </a>

            <ul class="submenu">
                <li><a href="user_details.php">User Details</a></li>
            </ul>
        </li>
        <style>
        /* Submenu */
.submenu {
    background: #025b8e;
    list-style: none;
    margin: 0;
    padding: 0;
    display: none;
}

.submenu li a {
    display: block;
    padding: 10px 40px;
    color: #e0e0e0;
    text-decoration: none;
    font-size: 14px;
}

.submenu li a:hover {
    background: #0373b3;
    color: #fff;
}

/* Active Dropdown */
.nav-item.active .submenu {
    display: block;
}

.nav-item.active .arrow-icon {
    transform: rotate(90deg);
}
</style>

<script>
function toggleSubmenu(event) {
    event.preventDefault();
    const parent = event.currentTarget.parentElement;
    parent.classList.toggle('active');
}
</script>
                <li class="nav-item has-submenu">
            <a href="#" class="nav-link" onclick="toggleSubmenu(event)">
                <svg class="nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M4 4h16v16H4zM4 4l8 8 8-8" />
                </svg>
                <span>My Referral Link</span>
                <svg class="arrow-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24" width="16" height="16">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                </svg>
            </a>

            <!-- <ul class="submenu">
                <li><a href="kyc_details.php"></a></li>
                <li><a href="registration.php">Change Password</a></li>
            </ul> -->
        </li>
        <style>
        /* Submenu */
.submenu {
    background: #025b8e;
    list-style: none;
    margin: 0;
    padding: 0;
    display: none;
}

.submenu li a {
    display: block;
    padding: 10px 40px;
    color: #e0e0e0;
    text-decoration: none;
    font-size: 14px;
}

.submenu li a:hover {
    background: #0373b3;
    color: #fff;
}

/* Active Dropdown */
.nav-item.active .submenu {
    display: block;
}

.nav-item.active .arrow-icon {
    transform: rotate(90deg);
}
</style>

<script>
function toggleSubmenu(event) {
    event.preventDefault();
    const parent = event.currentTarget.parentElement;
    parent.classList.toggle('active');
}
</script>
                <li class="nav-item has-submenu">
            <a href="#" class="nav-link" onclick="toggleSubmenu(event)">
                <svg class="nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M4 4h16v16H4zM4 4l8 8 8-8" />
                </svg>
                <span>Report</span>
                <svg class="arrow-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24" width="16" height="16">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                </svg>
            </a>

            <ul class="submenu">
                <li><a href="tds_charge_details.php">TDS Report</a></li>
                <li><a href="admin_charge_details.php">Admin Charge Report</a></li>
                <li><a href="user_activation_history.php">User Activation Report</a></li>
                <li><a href="user_paid_unpaid_report.php">PayOut Paid Report</a></li>
            </ul>
        </li>
        <style>
        /* Submenu */
.submenu {
    background: #025b8e;
    list-style: none;
    margin: 0;
    padding: 0;
    display: none;
}

.submenu li a {
    display: block;
    padding: 10px 40px;
    color: #e0e0e0;
    text-decoration: none;
    font-size: 14px;
}

.submenu li a:hover {
    background: #0373b3;
    color: #fff;
}

/* Active Dropdown */
.nav-item.active .submenu {
    display: block;
}

.nav-item.active .arrow-icon {
    transform: rotate(90deg);
}
</style>

<script>
function toggleSubmenu(event) {
    event.preventDefault();
    const parent = event.currentTarget.parentElement;
    parent.classList.toggle('active');
}
</script>

<li class="nav-item has-submenu">
            <a href="#" class="nav-link" onclick="toggleSubmenu(event)">
                <svg class="nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M4 4h16v16H4zM4 4l8 8 8-8" />
                </svg>
                <span>Downloads</span>
                <svg class="arrow-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24" width="16" height="16">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                </svg>
            </a>

            <ul class="submenu">
                <li><a href="kyc_details.php">File Download</a></li>
            </ul>
        </li>
        <style>
        /* Submenu */
.submenu {
    background: #025b8e;
    list-style: none;
    margin: 0;
    padding: 0;
    display: none;
}

.submenu li a {
    display: block;
    padding: 10px 40px;
    color: #e0e0e0;
    text-decoration: none;
    font-size: 14px;
}

.submenu li a:hover {
    background: #0373b3;
    color: #fff;
}

/* Active Dropdown */
.nav-item.active .submenu {
    display: block;
}

.nav-item.active .arrow-icon {
    transform: rotate(90deg);
}
</style>

<script>
function toggleSubmenu(event) {
    event.preventDefault();
    const parent = event.currentTarget.parentElement;
    parent.classList.toggle('active');
}
</script>

<li class="nav-item has-submenu">
            <a href="#" class="nav-link" onclick="toggleSubmenu(event)">
                <svg class="nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M4 4h16v16H4zM4 4l8 8 8-8" />
                </svg>
                <span>WebSites</span>
                <svg class="arrow-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24" width="16" height="16">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                </svg>
            </a>

            <ul class="submenu">
                <li><a href="kyc_details.php">Product Master</a></li>
                <li><a href="kyc_details.php">About Banner</a></li>
                <li><a href="kyc_details.php">Gallery Master</a></li>
            </ul>
        </li>
        <style>
        /* Submenu */
.submenu {
    background: #025b8e;
    list-style: none;
    margin: 0;
    padding: 0;
    display: none;
}

.submenu li a {
    display: block;
    padding: 10px 40px;
    color: #e0e0e0;
    text-decoration: none;
    font-size: 14px;
}

.submenu li a:hover {
    background: #0373b3;
    color: #fff;
}

/* Active Dropdown */
.nav-item.active .submenu {
    display: block;
}

.nav-item.active .arrow-icon {
    transform: rotate(90deg);
}
</style>

<script>
function toggleSubmenu(event) {
    event.preventDefault();
    const parent = event.currentTarget.parentElement;
    parent.classList.toggle('active');
}
</script>

<li class="nav-item has-submenu">
            <a href="#" class="nav-link" onclick="toggleSubmenu(event)">
                <svg class="nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M4 4h16v16H4zM4 4l8 8 8-8" />
                </svg>
                <span>Flash News</span>
                <svg class="arrow-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24" width="16" height="16">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                </svg>
            </a>

            <ul class="submenu">
                <li><a href="kyc_details.php">PopUp Notice</a></li>
            </ul>
        </li>
        <style>
        /* Submenu */
.submenu {
    background: #025b8e;
    list-style: none;
    margin: 0;
    padding: 0;
    display: none;
}

.submenu li a {
    display: block;
    padding: 10px 40px;
    color: #e0e0e0;
    text-decoration: none;
    font-size: 14px;
}

.submenu li a:hover {
    background: #0373b3;
    color: #fff;
}

/* Active Dropdown */
.nav-item.active .submenu {
    display: block;
}

.nav-item.active .arrow-icon {
    transform: rotate(90deg);
}
</style>

<script>
function toggleSubmenu(event) {
    event.preventDefault();
    const parent = event.currentTarget.parentElement;
    parent.classList.toggle('active');
}
</script>


                <li class="nav-item">
                    <a href="#" class="nav-link">
                        <svg class="nav-icon" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <span>Help Centre</span>
                    </a>
                </li>
            </ul>
        </aside>

        <div class="main-content">
            <header class="header">
    <div class="header-title">
        <h1>Hello, <strong><?php echo htmlspecialchars($_SESSION['full_name']); ?>!</strong></h1>
        <p>Here's your overview of your business!</p>
    </div>
    <div class="header-actions">
        <button class="icon-btn" id="darkModeBtn">
            <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"/>
            </svg>
        </button>
       <div class="notification-wrapper">
    <button class="icon-btn" id="notificationBtn">
        <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
        </svg>

        <?php if ($unreadCount > 0): ?>
        <span class="notif-badge"><?php echo $unreadCount; ?></span>
        <?php endif; ?>
    </button>

    <div class="notification-dropdown" id="notificationDropdown">
        <h4>Notifications</h4>

        <?php if ($notifications->num_rows > 0): ?>
            <?php foreach ($notifications as $notif): ?>
                <div class="notif-item <?= $notif['is_read'] == 0 ? 'unread' : '' ?>">
                    <h5><?= htmlspecialchars($notif['title']) ?></h5>
                    <p><?= htmlspecialchars($notif['message']) ?></p>
                    <span class="time"><?= $notif['created_at'] ?></span>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <p class="no-notif">No notifications available</p>
        <?php endif; ?>

        <a href="mark_all_read.php" class="mark-read">Mark all as read</a>
    </div>
</div>

        
        <div class="user-profile-container">
            <div class="user-profile" id="userProfileBtn">
               <?php
            $profileImg = !empty($_SESSION['profile_image']) 
             ? "uploads/profile/" . $_SESSION['profile_image'] 
            : "assets/default-avatar.png";
                    ?>
                <img src="<?php echo $profileImg; ?>" class="avatar" id="openUploader" style="cursor: pointer;">


                <div class="user-info">
                    <div class="user-name"><?php echo htmlspecialchars($_SESSION['full_name']); ?></div>
                    <div class="user-email"><?php echo htmlspecialchars($_SESSION['email']); ?></div>
                </div>
            </div>

            <div class="profile-dropdown" id="profileDropdown">
                <a href="edit_profile.php" class="dropdown-item">

                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path></svg>
                    <span>Edit Profile</span>
                </a>
                <a href="#" class="dropdown-item">
                    <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    <span>Support</span>
                </a>
                <div class="dropdown-divider"></div>
                <a href="logout.php" class="dropdown-item"> <svg width="16" height="16" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path></svg>
                    <span>Logout</span>
                </a>
            </div>
        </div>
        </div>
        <div id="uploadPopup" class="upload-popup">
    <form method="POST" enctype="multipart/form-data">
        <h3>Upload Profile Photo</h3>
        <input type="file" name="profile_image" required>
        <button type="submit" name="upload_profile">Upload</button>
    </form>
</div>
<style>
    .notification-wrapper {
    position: relative;
}

.notif-badge {
    position: absolute;
    top: -4px;
    right: -4px;
    background: red;
    color: white;
    font-size: 10px;
    padding: 2px 6px;
    border-radius: 50%;
}

.notification-dropdown {
    display: none;
    position: absolute;
    right: 0;
    top: 45px;
    width: 300px;
    background: #fff;
    border-radius: 12px;
    box-shadow: 0px 8px 20px rgba(0,0,0,0.15);
    padding: 15px;
    z-index: 999;
}

.notification-dropdown h4 {
    margin-bottom: 10px;
}

.notif-item {
    padding: 12px;
    border-bottom: 1px solid #eee;
}

.notif-item.unread {
    background: #f1f4ff;
    border-radius: 8px;
}

.notif-item h5 {
    margin: 0;
    font-size: 14px;
    font-weight: 600;
}

.notif-item p {
    margin: 3px 0;
    font-size: 13px;
}

.time {
    font-size: 11px;
    color: gray;
}

.no-notif {
    text-align: center;
    padding: 10px;
    font-size: 13px;
    color: #666;
}

.mark-read {
    text-align: center;
    display: block;
    background: #eef3ff;
    padding: 8px;
    border-radius: 8px;
    margin-top: 10px;
}

    .upload-popup {
    display: none;
    position: absolute;
    top: 70px;
    right: 20px;
    background: #fff;
    padding: 15px;
    border-radius: 10px;
    box-shadow: 0 5px 20px rgba(0,0,0,0.15);
    z-index: 999;
}
.upload-popup input {
    margin-bottom: 10px;
}

</style>
<script>
document.getElementById("openUploader").onclick = function () {
    const box = document.getElementById("uploadPopup");
    box.style.display = box.style.display === "block" ? "none" : "block";
};

</script>
<script>
document.getElementById("notificationBtn").onclick = function () {
    let box = document.getElementById("notificationDropdown");
    box.style.display = box.style.display === "block" ? "none" : "block";
};
</script>

</header>

            <div class="content">
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-header">
                            <div class="stat-title">User</div>
                            <div class="stat-icon">
                                <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/>
                                </svg>
                            </div>
                        </div>
                        <div class="stat-value">21,978</div>
                        <div class="stat-change positive">+18% from last month</div>
                    </div>

                    <div class="stat-card">
                        <div class="stat-header">
                            <div class="stat-title">Active/Inactive Customers</div>
                            <div class="stat-icon">
                                <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                            </div>
                        </div>
                        <div class="stat-value">10,369</div>
                        <div class="stat-change negative">-1% from last month</div>
                    </div>

                    <div class="stat-card">
                        <div class="stat-header">
                            <div class="stat-title">Binary Income</div>
                            <div class="stat-icon">
                                <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                            </div>
                        </div>
                        <div class="stat-value">$64,981.97</div>
                        <div class="stat-change positive">+12% from last month</div>
                    </div>

                    <div class="stat-card">
                        <div class="stat-header">
                            <div class="stat-title">Expenses Total</div>
                            <div class="stat-icon">
                                <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/>
                                </svg>
                            </div>
                        </div>
                        <div class="stat-value">$18,158.21</div>
                        <div class="stat-change negative">-2% from last month</div>
                    </div>
                </div>

                </div>
        </div>
    </div>

    <script>
        /* === FIX 2: COMMENTED OUT BROKEN JAVASCRIPT ===
            The code below was failing because the HTML elements 'salesChart' and 'calendarDates'
            are commented out in your HTML. This error stopped the script from reaching
            the new dropdown code. I've commented it out so it no longer breaks.
            If you want to use the charts, you must uncomment the HTML sections first.
        */

        /*
        // Chart.js Configuration
        const ctx = document.getElementById('salesChart').getContext('2d');
        
        const profitData = [12000, 19000, 15000, 25000, 22000, 30000, 28000, 35000, 32000, 40000, 38000, 45000];
        const expenseData = [8000, 12000, 10000, 18000, 15000, 20000, 19000, 23000, 21000, 26000, 25000, 28000];
        
        let currentDataType = 'profit';
        
        const salesChart = new Chart(ctx, {
            type: 'bar',
            data: {
                labels: ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'],
                datasets: [{
                    label: 'Sales',
                    data: profitData,
                    backgroundColor: 'oklch(0.75 0.2 130)',
                    borderRadius: 6,
                    maxBarThickness: 40
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                return '$' + (value / 1000) + 'k';
                            }
                        }
                    }
                },
                animation: {
                    duration: 1500,
                    easing: 'easeInOutQuart'
                }
            }
        });

        // Toggle Chart Data
        document.querySelectorAll('.toggle-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                document.querySelectorAll('.toggle-btn').forEach(b => b.classList.remove('active'));
                this.classList.add('active');
                
                const type = this.getAttribute('data-type');
                const newData = type === 'profit' ? profitData : expenseData;
                
                salesChart.data.datasets[0].data = newData;
                salesChart.update();
            });
        });

        // Calendar Generation
        function generateCalendar() {
            const calendarDates = document.getElementById('calendarDates');
            const daysInMonth = 31;
            const firstDay = 6; // January 1, 2023 is Sunday (6 in 0-6, where Monday is 0)
            
            let html = '';
            
            // Previous month days
            for (let i = 0; i < firstDay; i++) {
                html += `<div class="calendar-date other-month">${27 + i}</div>`;
            }
            
            // Current month days
            for (let i = 1; i <= daysInMonth; i++) {
                const activeClass = i === 15 ? 'active' : '';
                html += `<div class="calendar-date ${activeClass}">${i}</div>`;
            }
            
            calendarDates.innerHTML = html;
            
            // Add click events
            document.querySelectorAll('.calendar-date:not(.other-month)').forEach(date => {
                date.addEventListener('click', function() {
                    document.querySelectorAll('.calendar-date').forEach(d => d.classList.remove('active'));
                    this.classList.add('active');
                });
            });
        }

        generateCalendar();

        // Schedule Checkboxes
        document.querySelectorAll('.schedule-checkbox').forEach(checkbox => {
            checkbox.addEventListener('click', function(e) {
                e.stopPropagation();
                this.classList.toggle('checked');
            });
        });
        */
        
        /* === END OF FIX 2 === */


        // Dark Mode Toggle
        document.getElementById('darkModeBtn').addEventListener('click', function() {
            // This is the line that actually toggles dark mode
            document.body.classList.toggle('dark-mode');
            
            // You can keep your pulse animation!
            this.style.animation = 'pulse 0.5s ease';
            setTimeout(() => {
                this.style.animation = '';
            }, 500);
        });

        // Notification Button
        document.getElementById('notificationBtn').addEventListener('click', function() {
            this.style.animation = 'pulse 0.5s ease';
            setTimeout(() => {
                this.style.animation = '';
            }, 500);
        });

        // Navigation Links
        document.querySelectorAll('.nav-link').forEach(link => {
            link.addEventListener('click', function(e) {
                e.preventDefault();
                document.querySelectorAll('.nav-link').forEach(l => l.classList.remove('active'));
                this.classList.add('active');
            });
        });

        // Stat Cards Counter Animation
        function animateValue(element, start, end, duration) {
            const range = end - start;
            // Handle cases where range is 0 to avoid division by zero
            if (range === 0) {
                element.textContent = end.toLocaleString();
                if (element.textContent.includes('$')) {
                    element.textContent = '$' + end.toLocaleString() + '.97';
                }
                return;
            }
            
            const increment = end > start ? 1 : -1;
            const stepTime = Math.abs(Math.floor(duration / range));
            let current = start;
            
            const timer = setInterval(() => {
                current += increment;
                
                // Check for $ format and apply
                if (element.dataset.format === 'currency') {
                    element.textContent = '$' + current.toLocaleString() + (current === end ? '.97' : '.00'); // Fakes decimals
                } else {
                    element.textContent = current.toLocaleString();
                }

                if (current === end) {
                    clearInterval(timer);
                    // Ensure final value is accurate, especially for currency
                    if (element.dataset.format === 'currency') {
                         element.textContent = '$' + end.toLocaleString() + '.97';
                    }
                }
            }, stepTime);
        }

        // Profile Dropdown Toggle
        const userProfileBtn = document.getElementById('userProfileBtn');
        const profileDropdown = document.getElementById('profileDropdown');

        if(userProfileBtn) { // Check if the button exists
            userProfileBtn.addEventListener('click', function(e) {
                e.stopPropagation(); // Stop the click from bubbling up to the window
                profileDropdown.classList.toggle('show');
            });
        }

        // Stop clicks inside the dropdown from closing it
        if(profileDropdown) { // Check if the dropdown exists
            profileDropdown.addEventListener('click', function(e) {
                e.stopPropagation();
            });
        }

        // Close dropdown when clicking anywhere else on the page
        window.addEventListener('click', function(e) {
            if (profileDropdown && profileDropdown.classList.contains('show')) {
                profileDropdown.classList.remove('show');
            }
        });

        // Trigger counter animations on load
        window.addEventListener('load', () => {
            const statValues = document.querySelectorAll('.stat-value');
            
            // Add a data-format attribute to help the animation function
            if (statValues.length >= 4) {
                 statValues[2].dataset.format = 'currency';
                 statValues[3].dataset.format = 'currency';
            
                setTimeout(() => {
                    animateValue(statValues[0], 0, 21978, 1500);
                    animateValue(statValues[1], 0, 10369, 1500);
                    animateValue(statValues[2], 0, 64981, 1500); // For $64,981.97
                    animateValue(statValues[3], 0, 18158, 1500); // For $18,158.21
                }, 600);
            }
        });
    </script>
</body>
</html>