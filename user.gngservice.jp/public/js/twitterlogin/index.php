<?php
     error_reporting(E_ALL);
     ini_set("display_errors", 1);

require 'tmhOAuthExample.php';
$tmhOAuth = new tmhOAuthExample();
define('DEMO_ROOT', __DIR__.DIRECTORY_SEPARATOR.'web');
session_start();

function available_demos($dir) {
  $demos = array();

  $dh = opendir($dir);
  while (($name = readdir($dh)) !== false) {
    if (!is_dir("${dir}/${name}") && !in_array($name, array('.', '..', '.git')) && stripos($name, '.php')) {
      $title = str_ireplace('.php', '', $name);
      $demos[$title] = "${dir}/${name}";
    }
  }
  return $demos;
}

function current_demo($demos) {
  if (isset($_GET['e']) && in_array($_GET['e'], array_keys($demos)))
    return $_GET['e'];

  return null;
}

function page_title($demo) {
  $title = 'tmhOAuth Examples';
  if (!is_null($demo))
    $title .= ': ' . $demo;

  echo $title;
}

function demo_a_tag($name) {
  echo "<a href=\"?e=${name}\">${name}</a>";
}

$demos = available_demos(DEMO_ROOT);
$current_demo = current_demo($demos);
?>

  <?php if ($path = $demos[$current_demo]) :
    include $path;
  else : ?>
    <p>Select a demo from the list.</p>
  <?php endif; ?>
