<?php
session_start();
include("../config/db.php");
include("../includes/auth.php");

$id = $_GET['id'] ?? null;
$uid = $_SESSION['user_id'];

if ($id) {
    $stmt = $conn->prepare("DELETE FROM moments WHERE id=? AND user_id=?");
    $stmt->bind_param("ii", $id, $uid);
    $stmt->execute();
}

header("Location: ../moments.php");
?>