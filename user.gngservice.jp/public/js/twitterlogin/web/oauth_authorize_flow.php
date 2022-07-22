<?php

header("Content-Type: text/html; charset=UTF-8");

$hyp=explode(".",$_SERVER['SERVER_NAME']);
$exts='';
for($i=0;$i<sizeof($hyp);$i++){
    if($i>1){
      if($hyp[$i-1]=='ifanclub'){
          $exts.=".".$hyp[$i];
      }
    }
}
$_SERVER['installenglish_set']['body_domain']=$_SERVER['SERVER_NAME'];
$_SERVER['installenglish_set']['main_domain']=$_SERVER['SERVER_NAME'];
$_SERVER['SITE_URL']=$_SERVER['SERVER_NAME'];





function php_self($dropqs=true) {
  $protocol = 'http';
  if (isset($_SERVER['HTTPS']) && strtolower($_SERVER['HTTPS']) == 'on') {
    $protocol = 'https';
  } elseif (isset($_SERVER['SERVER_PORT']) && ($_SERVER['SERVER_PORT'] == '443')) {
    $protocol = 'https';
  }

  $url = sprintf('%s://%s%s',
    $protocol,
    $_SERVER['SERVER_NAME'],
    $_SERVER['REQUEST_URI']
  );

  $parts = parse_url($url);

  $port = $_SERVER['SERVER_PORT'];
  $scheme = $parts['scheme'];
  $host = $parts['host'];
  $path = @$parts['path'];
  $qs   = @$parts['query'];

  $port or $port = ($scheme == 'https') ? '443' : '80';

  if (($scheme == 'https' && $port != '443')
      || ($scheme == 'http' && $port != '80')) {
    $host = "$host:$port";
  }
  $url = "$scheme://$host$path";
  if ( ! $dropqs)
    return "{$url}?{$qs}";
  else
    return $url;
}


function error($msg) {
  ?>
  <!--  <h3>Something went wrong</h3>
    <p><?php echo $msg ?></p>-->
  <?php
}

function uri_params() {
  $url = parse_url($_SERVER['REQUEST_URI']);
  $params = array();
  foreach (explode('&', $url['query']) as $p) {
    list($k, $v) = explode('=', $p);
    $params[$k] =$v;
  }
  return $params;
}

function request_token($tmhOAuth) {
  $code = $tmhOAuth->apponly_request(array(
    'without_bearer' => true,
    'method' => 'POST',
    'url' => $tmhOAuth->url('oauth/request_token', ''),
    'params' => array(
      'oauth_callback' => php_self(false),
    ),
  ));

  if ($code != 200) {
    error("There was an error communicating with Twitter. {$tmhOAuth->response['response']}");
    return;
  }

  // store the params into the session so they are there when we come back after the redirect
  $_SESSION['oauth'] = $tmhOAuth->extract_params($tmhOAuth->response['response']);

  // check the callback has been confirmed
  if ($_SESSION['oauth']['oauth_callback_confirmed'] !== 'true') {
    error('The callback was not confirmed by Twitter so we cannot continue.');
  } else {
    $url = $tmhOAuth->url('oauth/authorize', '') . "?oauth_token={$_SESSION['oauth']['oauth_token']}";
    ?><script type='text/javascript'>location.href='<?php echo $url ?>';</script><?php
  }
}

function access_token($tmhOAuth) {
  $params = uri_params();
  global $_GET;
  if ($params['oauth_token'] !== $_SESSION['oauth']['oauth_token']) {
    error('The oauth token you started with doesn\'t match the one you\'ve been redirected with. do you have multiple tabs open?');
    session_unset();
    return;
  }

  if (!isset($params['oauth_verifier'])) {
    error('The oauth verifier is missing so we cannot continue. did you deny the appliction access?');
    session_unset();
    return;
  }

  // update with the temporary token and secret
  $tmhOAuth->reconfigure(array_merge($tmhOAuth->config, array(
    'token'  => $_SESSION['oauth']['oauth_token'],
    'secret' => $_SESSION['oauth']['oauth_token_secret'],
  )));

  $code = $tmhOAuth->user_request(array(
    'method' => 'POST',
    'url' => $tmhOAuth->url('oauth/access_token', ''),
    'params' => array(
      'oauth_verifier' => trim($params['oauth_verifier']),
    )
  ));

  if ($code == 200) {
    $oauth_creds = $tmhOAuth->extract_params($tmhOAuth->response['response']);

    $tmhOAuth->reconfigure(array_merge($tmhOAuth->config, array(
      'token'  => $oauth_creds['oauth_token'],
      'secret' => $oauth_creds['oauth_token_secret'],
    )));


    $userinfo = $tmhOAuth->user_request(array(
      'method' => 'GET',
      'url' => $tmhOAuth->url('/1.1/account/verify_credentials.json', ''),
      'params' => array(
      )
    ));
    $userinfo=json_decode($tmhOAuth->response['response'],true);
    if($userinfo['id']!=''){
      $TW_user['id']=$userinfo['id'];
      $TW_user['name']=$userinfo['name'];
      $TW_user['picture']=$userinfo['profile_image_url'];
      $TW_user['token']=$oauth_creds['oauth_token'];
      $TW_user['secret']=$oauth_creds['oauth_token_secret'];

      ?><script type='text/javascript'>
        document.domain = '<?php echo $_SERVER['installenglish_set']['body_domain']?>';
        opener.TW_user['id']='<?php echo $TW_user['id']?>';
        opener.TW_user['name']='<?php echo $TW_user['name']?>';
        opener.TW_user['picture']='<?php echo $TW_user['picture']?>';
        opener.TW_user['token']='<?php echo $TW_user['token']?>';
        opener.TW_user['secret_token']='<?php echo $TW_user['secret']?>';
        opener.twitter_auth_ok();
        self.close();
      </script>
      <?php



    }


  }
}


$params = uri_params();
if (!isset($params['oauth_token'])) {
  // Step 1: Request a temporary token and
  // Step 2: Direct the user to the authorize web page
  request_token($tmhOAuth);
} else {
  // Step 3: This is the code that runs when Twitter redirects the user to the callback. Exchange the temporary token for a permanent access token
  access_token($tmhOAuth);
}

?>


