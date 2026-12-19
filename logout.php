<?php
session_start();
session_destroy();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Goodbye - LUMINAE</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
    <div class="center">
        <div class="box">
            <h1>See you soon! 👋</h1>
            <p>Your memories are safe with us. Come back anytime to shine.</p>
            <br>
            <a href="index.php"><button>Back to Home</button></a>
        </div>
    </div>
    <footer>
        <p>✨ Your light will always be here ✨</p>
    </footer>
    <script>
        setTimeout(function() {
            window.location.href = 'index.php';
        }, 3000);
    </script>
</body>
</html>