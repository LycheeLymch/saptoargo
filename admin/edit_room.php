<?php
// Redirect to add_room.php with room ID for editing
if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $roomId = (int)$_GET['id'];
    header('Location: add_room.php?id=' . $roomId);
    exit();
} else {
    header('Location: rooms.php');
    exit();
}
?>
