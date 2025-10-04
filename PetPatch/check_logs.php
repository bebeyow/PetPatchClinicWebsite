<?php
// Simple script to display the contents of the debug log file
$logFile = __DIR__ . '/reservation_debug.log';

if (file_exists($logFile)) {
    echo "<h2>Reservation Debug Log</h2>";
    echo "<pre>" . htmlspecialchars(file_get_contents($logFile)) . "</pre>";
} else {
    echo "<p>No log file found at: $logFile</p>";
}
?>
