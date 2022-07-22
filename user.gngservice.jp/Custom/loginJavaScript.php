<?php
if($this->config['main_domain']==''){
	$this->config=$this->config['installenglish_set'];
}
?>
<script type='text/javascript'>
		var FB_user = new Array();
			FB_user['id']='';
			FB_user['name']='';
			FB_user['picture']='';
		var TW_user = new Array();
			TW_user['id']='';
			TW_user['name']='';
			TW_user['picture']='';
			TW_user['token']='';
			TW_user['secret_token']='';
		var IN_user = new Array();
			IN_user['id']='';
			IN_user['name']='';
			IN_user['picture']='';
			IN_user['token']='';
			IN_user['secret_token']='';
		var GO_user = new Array();
			GO_user['id']='';
			GO_user['name']='';
			GO_user['picture']='';
			GO_user['token']='';
			GO_user['secret_token']='';

	$(document).ready(function(){

		document.domain = '<?php
			if($_SERVER['FANCLUB_DOMAIN']=='public'){
				echo $_SERVER['installenglish_set']['body_domain'];
			}else{
				echo $_SERVER['SERVER_NAME'];
			}?>';

		var x=$('.fanclub_list').find('li').parent().each(function(){
			indexNum=parseInt($(this).find('li').length)-1;
			$(this).find('li').each(function(){
				if($(this).index()==indexNum){
					$(this).css('border','0');
				}
			});
		});



		window.fbAsyncInit = function() {
			FB.init({
				appId      : '129943640687295',
				cookie     : true,  // enable cookies to allow the server to access 
				xfbml      : true,
				version    : 'v2.4'
			});
			FB.getLoginStatus(function(response) {
				statusChangeCallback(response);
			});
		};
		(function(d, s, id) {
		var js, fjs = d.getElementsByTagName(s)[0];
		if (d.getElementById(id)) return;
		js = d.createElement(s); js.id = id;
		js.src = "//connect.facebook.net/en_US/sdk.js";
		fjs.parentNode.insertBefore(js, fjs);
		}(document, 'script', 'facebook-jssdk'));


		(function() {
			var po = document.createElement('script');
			po.type = 'text/javascript'; po.async = true;
			po.src = 'https://apis.google.com/js/client:plusone.js?onload=render';
			var s = document.getElementsByTagName('script')[0];
			s.parentNode.insertBefore(po, s);
		})();

	});

	function chk_loginform(f){
		//if(!IsEmail($('#user_email').val())){
		if(!$('#user_email').val().length>4){
			alert('<?php echo $this->translate("IDを入力してください。")?>');
			$('#user_email').focus();
			return false;
		}
		if($('#user_password').val().length<1){
			alert('<?php echo $this->translate("パスワードを入力してください。")?>');
			$('#user_password').focus();
			return false;
		}
		f.submit();
	}
	function IsEmail(email) {
		var regex = /^([a-zA-Z0-9_.+-])+\@(([a-zA-Z0-9-])+\.)+([a-zA-Z0-9]{2,4})+$/;
		return regex.test(email);
	}



	/*Facebook SNS Login*/
	function statusChangeCallback(response) {
		if (response.status === 'connected') {
			location_facebook_api();
		} else if (response.status === 'not_authorized') {
			document.getElementById('facebookBtn').innerHTML = "<img src='/img/icon/icon_facebook.png' style='width:24px;height:24px;'/> <?php echo $this->translate("Facebookでログイン")?> ";
		} else {
			document.getElementById('facebookBtn').innerHTML = "<img src='/img/icon/icon_facebook.png' style='width:24px;height:24px;'/> <?php echo $this->translate("Facebookでログイン")?> ";
		}
	}
	function checkLoginState() {
		FB.getLoginStatus(function(response) {
			statusChangeCallback(response);
		});
	}


	function location_facebook_api() {
		FB.api('/me', function(response) {
			FB_user['id']=response['id'];
			FB_user['name']=response['name'];
			getpicture_facebook();
		});
	}
	function getpicture_facebook(){
		FB.api('/me/picture', function(response) {
			FB_user['picture']=response['data']['url'];
			document.getElementById('facebookBtn').innerHTML =
			"<img src='/img/icon/icon_facebook.png' style='width:24px;height:24px;'/> <img src='"+response['data']['url']+"' style='width:24px;height:24px;'/> " + FB_user['name']+" <span style='font-weight:normal'><?php echo $this->translate("ログイン")?></span>";
		});
	}
	function signin_facebook(){
		if(FB_user['id']==''){
			FB.login(function(response){
				checkLoginState();
			}, {scope: "user_friends"});
		}else{
			login_sns('facebook');
		}
	}

	/*Twitter Login*/
	function twitter_login(){
		var wf=window.open("http://<?php
		if($_SERVER['FANCLUB_DOMAIN']=='public'){
			echo $this->config['main_domain'];
		}else{
			echo $_SERVER['SERVER_NAME'];
		}?>/js/twitterlogin/?e=oauth_authorize_flow","twitterlogin","width=650,height=500");
	}
	function twitter_auth_ok(){
		if(TW_user['id']==''){
			twitter_login();
		}else{
			login_sns('twitter');
		}
	}

	/*Instagram Login*/
	function instagram_login(){
		var wf=window.open("http://<?php
		if($_SERVER['FANCLUB_DOMAIN']=='public'){
			echo $this->config['main_domain'];
		}else{
			echo $_SERVER['SERVER_NAME'];
		}?>/js/instagramlogin/index.php","twitterlogin","width=650,height=500");
	}
	function instagram_auth_ok(){
		if(IN_user['id']==''){
			instagram_login();
		}else{
			login_sns('instagram');
		}
	}

	function login_sns(sns_type){
		switch(sns_type){
			case"facebook":userinfo=FB_user;break;
			case"twitter":userinfo=TW_user;break;
			case"instagram":userinfo=IN_user;break;
			case"google":userinfo=GO_user;break;
		}
		$.ajax({
			type: 'POST',
			url: '/user/api/login_sns_user',
			data: {
				sns:sns_type,
				id:userinfo['id'],
				name:userinfo['name'],
				picture:userinfo['picture'],
				token:userinfo['token'],
				secret_token:userinfo['secret_token'],
			},
			dataType:"JSON",
			error: function(){
			},
			success: function(response){
				data=response['return'];
				if(data=='logged'){
					if("<?php echo $this->rurl?>"==''){
						location.href="/";
					}else{
						<?php
						$this->rurl=str_replace("andands;","&",str_replace("andquestion;","?",str_replace("andcolon;",":",str_replace("andslash;","/",$this->rurl))));
						?>
						location.href="<?php echo $this->rurl?>";
					}
				}else if(data=='not_exists'){
					alert("<?php echo $this->translate('まだ登録されていないIDです。\\n次のページでSNS ID登録を完了してください。')?>");
					location.href='http://<?php echo $this->config['main_domain']?>/user/signin?select=sns&what=facebook';
				}
			},
		});
	}
	
</script>
<script type="text/javascript">

	function render() {
		gapi.signin.render('googleSigninButton', {
			'callback': 'loginFinishedCallback',
			'clientid': '191765261650-mq2qsa4ha3s7i10q3p8l2h6qirkab2fc.apps.googleusercontent.com',
			'cookiepolicy': 'single_host_origin',
			'requestvisibleactions': 'http://schemas.google.com/AddActivity',
			'scope': 'https://www.googleapis.com/auth/plus.login',
			'cookiepolicy':'http://<?php
				if($_SERVER['FANCLUB_DOMAIN']=='public'){
					echo $_SERVER['installenglish_set']['body_domain'];
				}else{
					echo $_SERVER['SERVER_NAME'];
				}?>',
		});


	}
	function loginFinishedCallback(authResult) {
		if (authResult) {
			if (authResult['error'] == undefined){
				gapi.auth.setToken(authResult);
				GO_user['token']=authResult['access_token'];
				GO_user['secret_token']=authResult['id_token'];
				gapi.client.load('oauth2', 'v2', function() {
					var request = gapi.client.oauth2.userinfo.get();
					request.execute(loadGoogleAccount);
				});
			} else {
				$('#googleLoading').html("<?php echo $this->translate("Googleでログイン")?>");
			}
		} else {
//			console.log('Empty authResult');
		}
	}
	function loadGoogleAccount(obj){
		GO_user['id']=obj['id'];
		GO_user['name']=obj['name'];
		GO_user['picture']=obj['picture'];
		$('#googleLoading').html("");
		document.getElementById("googleLoginID").innerHTML="<img src='"+GO_user['picture']+"' style='width:24px;height:24px;'/> "+GO_user['name'];
		$("#googleSigninButton").off("click").click(function() { login_sns('google'); return false; });
	}
</script>