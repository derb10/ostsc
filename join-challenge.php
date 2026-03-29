<?php
require_once 'config/config.php';
require_once 'config/session.php';
requireLogin();
require_once 'config/database.php';
require_once 'includes/ReadingTracker.php';

$db = Database::getInstance();
$tracker = new ReadingTracker();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['challenge_id'])) {
    $challengeId = intval($_POST['challenge_id']);
    $userId = $_SESSION['user_id'];
    
    if ($tracker->joinChallenge($challengeId, $userId)) {
        $_SESSION['success_message'] = 'Successfully joined the reading challenge!';
    } else {
        $_SESSION['error_message'] = 'You are already participating in this challenge.';
    }
}

header('Location: my-reading.php?tab=challenges');
exit;
