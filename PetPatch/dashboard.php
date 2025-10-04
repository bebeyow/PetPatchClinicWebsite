<?php
session_start();
include "connect.php";

$userId = $_SESSION['user_id'] ?? 0;
$res = mysqli_query($connect, "SELECT * FROM reservations WHERE user_id = '$userId'");
$reservation = mysqli_fetch_assoc($res);
?>

<h2>Welcome <?= $_SESSION['username']; ?></h2>

<?php if ($reservation): ?>
    <p><strong>Service:</strong> <?= $reservation['service']; ?></p>
    <p><strong>Date:</strong> <?= $reservation['date']; ?></p>
    <p><strong>Time:</strong> <?= $reservation['time']; ?></p>
    <p><strong>Status:</strong> <?= $reservation['status']; ?></p>
<?php else: ?>
    <p>No reservation found.</p>
<?php endif; ?>