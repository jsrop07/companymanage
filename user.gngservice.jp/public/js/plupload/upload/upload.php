<?php
/**
 * upload.php
 *
 * Copyright 2013, Moxiecode Systems AB
 * Released under GPL License.
 *
 * License: http://www.plupload.com/license
 * Contributing: http://www.plupload.com/contributing
 */

#!! IMPORTANT: 
#!! this file is just an example, it doesn't incorporate any security checks and 
#!! is not recommended to be used in production environment as it is. Be sure to 
#!! revise it and customize to your needs.

ini_set('date.timezone', 'Asia/Tokyo');

// Make sure file is not cached (as it happens for example on iOS devices)
header("Expires: Mon, 26 Jul 1997 05:00:00 GMT");
header("Last-Modified: " . gmdate("D, d M Y H:i:s") . " GMT");
header("Cache-Control: no-store, no-cache, must-revalidate");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");


error_reporting(E_ALL ^ E_DEPRECATED ^ E_STRICT ^ E_NOTICE);
ini_set("display_errors", 1);

/* 
// Support CORS
header("Access-Control-Allow-Origin: *");
// other CORS headers if any...
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
	exit; // finish preflight CORS requests here
}
*/

// 5 minutes execution time
@set_time_limit(5 * 60);

// Uncomment this one to fake upload time
// usleep(5000);

// Settings
$targetDir = $_SERVER['DOCUMENT_ROOT'].'/../data/upload_temp/';

//$targetDir = 'uploads';
$cleanupTargetDir = true; // Remove old files
$maxFileAge = 5 * 3600; // Temp file age in seconds

// Create target dir
if (!is_dir($targetDir)) {
	if(!is_dir($main_dir)){
		@mkdir($main_dir);
	}
	@mkdir($targetDir);
}



// Get a file name
if (isset($_REQUEST["name"])) {
	$fileName = $_REQUEST["name"];
//} elseif (!empty($_FILES)) {
//	$fileName = $_FILES["file"]["name"];
} else {
	$fileName = uniqid("file_");
}

$extexp=explode(".",$fileName);
$ext=$extexp[sizeof($extexp)-1];
$fileName=date("YmdHis")."_".rand(11111111,99999999).".".strtolower($ext);


$filePath = $targetDir . DIRECTORY_SEPARATOR . $fileName;
$clientTargetDir = $_SERVER['DOCUMENT_ROOT'].'/../../user.kr21.jp/smart-english/data/upload_temp/';
$clientFilePath = $clientTargetDir . DIRECTORY_SEPARATOR . $fileName;

// Chunking might be enabled
$chunk = isset($_REQUEST["chunk"]) ? intval($_REQUEST["chunk"]) : 0;
$chunks = isset($_REQUEST["chunks"]) ? intval($_REQUEST["chunks"]) : 0;


// Remove old temp files	
if ($cleanupTargetDir) {
	if (!is_dir($targetDir) || !$dir = opendir($targetDir)) {
		die('{"jsonrpc" : "2.0", "error" : {"code": 100, "message": "Failed to open temp directory."}, "id" : "id"}');
	}

	while (($file = readdir($dir)) !== false) {
		$tmpfilePath = $targetDir . DIRECTORY_SEPARATOR . $file;
	}
	closedir($dir);
}	



function is_type($imgsize)
{
	switch($type){
		case IMAGETYPE_GIF:
			return '.gif';
			break;
		case IMAGETYPE_JPEG:
			return '.jpg';
			break;
		case IMAGETYPE_PNG:
			return '.png';
			break;
		case IMAGETYPE_BMP:
			return '.bmp';
			break;
	}
}

$f=getimagesize($_FILES["file"]["tmp_name"]);
if(strstr($f['mime'],'image')){
	if (!$chunks || $chunk == $chunks - 1) {

		move_uploaded_file($_FILES["file"]["tmp_name"], $filePath.is_type($f[2]));
		@copy($filePath.is_type($f[2]),$clientFilePath.is_type($f[2]));
		die('{"jsonrpc" : "2.0", "result" : "OK" , "filename" : "/i/'.$fileName.'", "id" : "id"}');
	}else{
		die('{"jsonrpc" : "2.0", "error" : {"code": 103, "message": "Failed to move uploaded file."}, "id" : "id"}');
	}
}else{
		die('{"jsonrpc" : "2.0", "error" : {"code": 101, "message": "Now image file."}, "id" : "id"}');
}


