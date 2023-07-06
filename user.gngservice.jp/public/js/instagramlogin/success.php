<?php
require 'instagram.class.php';
require 'instagram.config.php';


$hyp=explode(".",$_SERVER['SERVER_NAME']);
$exts='';
for($i=0;$i<sizeof($hyp);$i++){
    if($i>1){
      if($hyp[$i-1]=='ifanclub'){
          $exts.=".".$hyp[$i];
      }
    }
}
$_SERVER['installenglish_set']['body_domain']='ifanclub'.$exts;
$_SERVER['installenglish_set']['main_domain']='www.ifanclub'.$exts;



$code = $_GET['code'];

if (true === isset($code)) {
	$data = $instagram->getOAuthToken($code);
	if(empty($data->user->username)){
		header('Location: index.php');
	}else{
		?><script type='text/javascript'>
			document.domain = '<?php echo $_SERVER['installenglish_set']['body_domain']?>';
			opener.IN_user['id']='<?php echo $data->user->id?>';
			opener.IN_user['name']='<?php echo $data->user->username?>';
			opener.IN_user['picture']='<?php echo $data->user->profile_picture?>';
			opener.IN_user['token']='<?php echo $data->access_token?>';
			opener.instagram_auth_ok();
			self.close();
		</script>
		<?php
	}
}

?>