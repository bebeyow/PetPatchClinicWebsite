<?php
$host = "localhost";
$username = "root";
$pass = "";
$db = "petpatch_clinic";

$connect = mysqli_connect($host, $username, $pass, $db);

if (!$connect) {
    die("Connection Failed: " . mysqli_connect_error());
}
?>