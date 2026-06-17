<?php
session_start();
session_destroy();
header('Location: /vastra/login.php');
exit;
?>