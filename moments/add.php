<?php
session_start();
include("../config/db.php");

$uid = $_SESSION['user_id'];
$mood = $_POST['mood'] ?? '';
$note = $_POST['note'] ?? '';

if ($mood && $note) {
    $stmt = $conn->prepare("INSERT INTO moments (user_id,mood,note,created_at) VALUES (?,?,?,NOW())");
    $stmt->bind_param("iss", $uid, $mood, $note);
    $stmt->execute();
    
    echo "<!DOCTYPE html>
    <html lang='en'>
    <head>
        <meta charset='UTF-8'>
        <meta name='viewport' content='width=device-width, initial-scale=1.0'>
        <title>Moment Saved - LUMINAE</title>
        <link rel='stylesheet' href='../assets/style.css'>
    </head>
    <body>
        <div class='center'>
            <div class='box'>
                <h1>✨ Moment Saved!</h1>
                <p>Your feeling has been saved to your diary. You're shining bright! 💫</p>
                <br>
                <p>Redirecting you back...</p>
            </div>
        </div>
        <script>
            setTimeout(function() {
                window.location.href = '../moments.php';
            }, 1500);
        </script>
    </body>
    </html>";
} else {
    header("Location: ../dashboard.php");
}
?>