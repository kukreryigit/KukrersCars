<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

include 'db.php';
include 'header.php';
?>

<div class="hero-section">
    <p class="hero-subtitle">Enchants the Intellect with Passion</p>
</div>

<section class="brands-strip">
    <div class="brands-header">
        <div>
            <span class="brands-title">BRAND IN STOCK</span>
            <p class="brands-subtitle">Click a brand to filter available vehicles.</p>
        </div>
        <a href="cars.php">View All Models &rarr;</a>
    </div>

    <div class="brands-grid">
        <a href="cars.php?brand=Alfa%20Romeo" class="brand-tile">ALFA ROMEO</a>
        <a href="cars.php?brand=Audi" class="brand-tile">AUDI</a>
        <a href="cars.php?brand=BMW" class="brand-tile">BMW</a>
        <a href="cars.php?brand=Mercedes-Benz" class="brand-tile">MERCEDES-BENZ</a>
        <a href="cars.php?brand=Seat" class="brand-tile">SEAT</a>
        <a href="cars.php?brand=Volkswagen" class="brand-tile">VOLKSWAGEN</a>
        <a href="cars.php?brand=Porsche" class="brand-tile">PORSCHE</a>
        <a href="cars.php?brand=Volvo" class="brand-tile">VOLVO</a>
    </div>

</section>
<footer class="site-footer">
    <p>This is a university project for educational purposes only, with no commercial intent.</p>
</footer>
</body>
</html>
