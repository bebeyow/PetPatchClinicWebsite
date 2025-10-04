<?php 
$connect = mysqli_connect("localhost", "root", "", "petpatch_clinic");

if($_SERVER["REQUEST_METHOD"] === "POST") {
    $reservation_id = (int) $_POST['reservation_id'];
    $status = mysqli_real_escape_string($connect, $_POST['status']);

    $sql = "UPDATE reservations SET status = '$status' WHERE reservation_id = $reservation_id";
    mysqli_query($connect, $sql);

    echo "Status updated";
}
?>