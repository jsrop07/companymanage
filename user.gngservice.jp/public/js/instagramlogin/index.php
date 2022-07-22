<?php
require 'instagram.class.php';
require 'instagram.config.php';

// Display the login button
$loginUrl = $instagram->getLoginUrl();
header("Location: ".$loginUrl);
?>

