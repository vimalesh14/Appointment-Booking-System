<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> | Willow Clinic</title>
    <link rel="stylesheet" href="assets/style.css">
    <script src="assets/app.js" defer></script>
</head>
<body>
<header class="site-header">
    <div class="container nav">
        <a class="brand" href="index.php">
            <span class="brand-mark" aria-hidden="true">+</span>
            <span>Willow Clinic<small>Appointment Booking</small></span>
        </a>
        <nav aria-label="Main navigation">
            <a href="index.php" <?= $activePage === 'home' ? 'class="active" aria-current="page"' : '' ?>>Home</a>
            <a href="contact.php" <?= $activePage === 'contact' ? 'class="active" aria-current="page"' : '' ?>>Contact</a>
        </nav>
    </div>
</header>
