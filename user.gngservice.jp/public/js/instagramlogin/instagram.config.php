<?php
// Setup class
  $instagram = new Instagram(array(
    'apiKey'      => '71f9d0f9b0344b108beeb68bbcd9245b',
    'apiSecret'   => 'fbbefc503b174f47b3c28136a1a9c9df',
    'apiCallback' => 'http://'.$_SERVER['SERVER_NAME'].'/js/instagramlogin/success.php' // must point to success.php
  ));

?>