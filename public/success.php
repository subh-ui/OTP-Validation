<?php
require __DIR__ . '/../src/config.php';
require __DIR__ . '/../src/layout.php';

if (empty($_SESSION['verified'])) {
    redirect('index.php');
}

page_start('Verified');
?>
    <h1>Arigato Osai Mus</h1>
    <p><a href="index.php">Verify another number</a></p>
<?php page_end(); ?>
