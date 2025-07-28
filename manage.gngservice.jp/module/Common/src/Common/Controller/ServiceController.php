<?php
namespace Common\Controller;

use Zend\Mvc\Controller\AbstractActionController;
use Zend\View\Model\ViewModel;
use Zend\View\Model\JsonModel;
use Zend\Session\Container;

class ServiceController extends AbstractActionController
{

	public function loginCheck(){
		if($_SESSION['userInfo']['user_email']==''){
			$this->redirect()->toUrl("/user/loginstart?rurl=".$_SERVER['REQUEST_URI']);
		}
	}


	public function getConfig(){
		if(isset($_SERVER['DOCUMENT_ROOT']) && $_SERVER['DOCUMENT_ROOT']!=''){
				$droot = $_SERVER['DOCUMENT_ROOT'];
		}else{
				$droot = "abc";
		}
		if(is_file($droot.'/../config/autoload/local.php')){
			$config = require $droot.'/../config/autoload/global.php';
		}else{
				$config = require $droot.'/../config/autoload/global.php';
		}
		return $config;
}


	public function testnamecardAction(){

		header('Content-Type: image/png');
		header('Content-Disposition:inline;filename = "nc0001.png"');
		header('Content-Length: '.filesize($_SERVER['DOCUMENT_ROOT'].'/img/namecard/nc0001.png'));
		echo file_get_contents($_SERVER['DOCUMENT_ROOT'].'/img/namecard/nc0001.png');
		exit;
	}



	public function testsuicaAction(){


		$q = $this->params()->fromQuery();
		$p = $this->params()->fromPost();

		switch($q['step']){

			// 로그인 정보 취득
			case "1": default:

			// 모바일 스이카 로그인 페이지 접속하여 관련 파라메타 크롤링
			$url = "https://www.mobilesuica.com/";
			$origin_url = $url;

		    $agent = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/114.0.0.0 Safari/537.36'; 
		    if(!$curlsession){
			    $curlsession = curl_init (); 
			}
			curl_setopt ($curlsession, CURLOPT_URL,             $url); 
			curl_setopt ($curlsession, CURLOPT_HTTPHEADER, array(
				'Cookie: ',
				'Sec-Ch-Ua: "Not.A/Brand";v="8", "Chromium";v="114", "Google Chrome";v="114"',
				'Sec-Ch-Ua-Mobile: ?0',
				'Sec-Ch-Ua-Platform: "Windows"',
				'Sec-Fetch-Dest: document',
				'Sec-Fetch-Mode: navigate',
				'Sec-Fetch-Site: cross-site',
				'Sec-Fetch-User: ?1',
			));
			curl_setopt ($curlsession, CURLOPT_HEADER,          1); 
			curl_setopt ($curlsession, CURLOPT_RETURNTRANSFER,  1); 
			curl_setopt ($curlsession, CURLOPT_USERAGENT,       $agent); 
			curl_setopt ($curlsession, CURLOPT_REFERER,         $referer); 
			curl_setopt ($curlsession, CURLOPT_TIMEOUT,         3); 
			curl_setopt ($curlsession, CURLOPT_SSL_VERIFYHOST, 0);
			curl_setopt ($curlsession, CURLOPT_SSL_VERIFYPEER, 0);

			$buffer = curl_exec ($curlsession); 
			$cinfo = curl_getinfo($curlsession); 
			$cinfo['contents']=mb_convert_encoding($buffer,"UTF-8","SJIS");
			if(!$curlsession){
				curl_close($curlsession); 
			}
			// print_r($buffer);
			// print_r($cinfo['contents']);
			$temp1 = explode("1\r\nSet-Cookie: ",$cinfo['contents']);
			$temp2 = explode(";",$temp1[1]);
			$cookie1 = $temp2[0];
			$temp1 = explode("T\r\nSet-Cookie: ",$cinfo['contents']);
			$temp2 = explode(";",$temp1[1]);
			$cookie2 = $temp2[0];


			$temp1 = explode('action="ka/lg/LoginForm.aspx?pguid=',$cinfo['contents']);
			$temp2 = explode('"',$temp1[1]);
			$form_pguid = $temp2[0];

			$temp1 = explode('id="__VIEWSTATE" value="',$cinfo['contents']);
			$temp2 = explode('"',$temp1[1]);
			$VIEWSTATE = $temp2[0];

			$temp1 = explode('id="__VIEWSTATEGENERATOR" value="',$cinfo['contents']);
			$temp2 = explode('"',$temp1[1]);
			$VIEWSTATEGENERATOR = $temp2[0];

			$temp1 = explode('id="__VIEWSTATEENCRYPTED" value="',$cinfo['contents']);
			$temp2 = explode('"',$temp1[1]);
			$VIEWSTATEENCRYPTED = $temp2[0];

			$temp1 = explode('name="baseVariable" value="',$cinfo['contents']);
			$temp2 = explode('"',$temp1[1]);
			$baseVariable = $temp2[0];

			$temp1 = explode('WebCaptchaImage.axd?guid=',$cinfo['contents']);
			$temp2 = explode('"',$temp1[1]);
			$WebCaptchaImage = $temp2[0];


			// 이미지 크롤링 
			$url = $url."WebCaptchaImage.axd?guid=".$WebCaptchaImage;
		    $agent = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/114.0.0.0 Safari/537.36'; 
		    $referer = "https://www.mobilesuica.com/";;
		    if(!$curlsession){
			    $curlsession = curl_init (); 
			}
			curl_setopt ($curlsession, CURLOPT_URL,             $url); 
			curl_setopt ($curlsession, CURLOPT_HTTPHEADER, array(
				'Cookie: _ga_ndi=GA1.2.1752347952.1689218185; _ga_ndi_gid=GA1.2.297819915.1689218185; _ga=GA1.1.1752347952.1689218185; _ga_HKYG4LDF89=GS1.1.1689218185.1.0.1689218185.60.0.0; _ga_ZDNCJLPMZL=GS1.1.1689218185.1.0.1689218192.0.0.0; '.$cookie1.'; '.$cookie2,
				'Sec-Ch-Ua: "Not.A/Brand";v="8", "Chromium";v="114", "Google Chrome";v="114"',
				'Sec-Ch-Ua-Mobile: ?0',
				'Sec-Ch-Ua-Platform: "Windows"',
				'Sec-Fetch-Dest: document',
				'Sec-Fetch-Mode: navigate',
				'Sec-Fetch-Site: cross-site',
				'Sec-Fetch-User: ?1',
			));
			curl_setopt ($curlsession, CURLOPT_HEADER,          0); 
			curl_setopt ($curlsession, CURLOPT_RETURNTRANSFER,  1); 
			curl_setopt ($curlsession, CURLOPT_USERAGENT,       $agent); 
			curl_setopt ($curlsession, CURLOPT_REFERER,         $referer); 
			curl_setopt ($curlsession, CURLOPT_TIMEOUT,         3); 
			curl_setopt ($curlsession, CURLOPT_SSL_VERIFYHOST, 0);
			curl_setopt ($curlsession, CURLOPT_SSL_VERIFYPEER, 0);

			$buffer = curl_exec ($curlsession); 
			$cinfo = curl_getinfo($curlsession); 
			$img['contents']=base64_encode($buffer);
			if(!$curlsession){
				curl_close($curlsession); 
			}

			// 로그인 화면 표기
			?><form method="post" action="?step=2">
				<input type='hidden' name='form-action' value='<?php echo $origin_url?>ka/lg/LoginForm.aspx?pguid=<?php echo $form_pguid?>'/>
				<input type="hidden" name="cookie1" value="<?php echo $cookie1?>" />
				<input type="hidden" name="cookie2" value="<?php echo $cookie2?>" />
				<input type="hidden" name="__EVENTTARGET" value="" />
				<input type="hidden" name="__EVENTARGUMENT" value="" />
				<input type="hidden" name="__VIEWSTATE" value="<?php echo $VIEWSTATE?>" />
				<input type="hidden" name="__VIEWSTATEGENERATOR" value="<?php echo $VIEWSTATEGENERATOR?>" />
				<input type="hidden" name="__VIEWSTATEENCRYPTED" value="<?php echo $VIEWSTATEENCRYPTED?>" />
				<input type="hidden" name="baseVariable" value="<?php echo $baseVariable?>">
				<h2>Suica 履歴取得</h2>
				<table>
					<tr>
						<th>モバイルSuica ID</th>
						<td><input type="text" name="MailAddress" maxlength="256" placeholder="メールアドレス(半角)"></td>
					</tr>
					<tr>
						<th>パスワード</th>
						<td><input type="password" name="Password" maxlength="20" placeholder="パスワード(半角)"></td>
					</tr>
					<tr>
						<th>ワンタイムパスワード</th>
						<td><img src="data:image/gif;base64, <?php echo $img['contents']?>" title="" alt="" height="60" width="175" class="igc_TrendyCaptchaImage"/>
							<br/>
							<input name="WebCaptcha1__editor" maxlength="20" type="text" />
						</td>
					</tr>
					<tr>
						<td colspan='2'>
							<input type='submit' value='Login'/>
						</td>
					</tr>

				</table>
			</form><?php


			break;

		case "2":

			// print_r($p);exit;

			// 전달받은 이메일, 비밀번호, 원타임 비밀번호로 로그인 
			$url = "https://www.mobilesuica.com/";
			$origin_url = $url;
			$referer = "https://www.mobilesuica.com/index.aspx";

		    $agent = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/114.0.0.0 Safari/537.36'; 
		    if(!$curlsession){
			    $curlsession = curl_init (); 
			}
			// print_r($p);exit;
			$c1 = $p['cookie1'];
			$c2 = $p['cookie2'];
			unset($p['cookie1']);
			unset($p['cookie2']);
			$formact=$p['form-action'];
			unset($p['form-action']);
			unset($p['baseVarLogoutBtn']);
			$p['WebCaptcha1_clientState']=('[[[[null]],[],[]],[{},[]],null]');
			$p['WebCaptcha1__editor_clientState']=('|0|01||[[[[]],[],[]],[{},[]],"05'.$p['WebCaptcha1__editor'].'"]');
			foreach($p as $k => $v){
				$pf.=$k."=".urlencode($v)."&";
			}
			$pf.="LOGIN=%83%8D%83O%83C%83%93&";

			$pf=substr($pf,0,strlen($pf)-1);
			// print_r($pf);exit;
			// echo "<br/>";
			$clength = strlen($pf);
			// echo "LENGTH:".$clength."<br/>";

			$header = array(
				'Accept: text/html,application/xhtml+xml,application/xml;q=0.9,image/avif,image/webp,image/apng,*/*;q=0.8,application/signed-exchange;v=b3;q=0.7',
				'Accept-Encoding: gzip, deflate, br',
				'Access-Control-Request-Headers: strict-origin-when-cross-origin',
				'Accept-Language: ja,ko;q=0.9,ko-KR;q=0.8,en-US;q=0.7,en;q=0.6',
				'Cache-Control: no-cache',
				'Connection: keep-alive',
				'Content-Length: '.$clength,
				'Content-Type: application/x-www-form-urlencoded',
				'Cookie: _ga_ndi=GA1.2.1752347952.1689218185; _ga_ndi_gid=GA1.2.297819915.1689218185; _ga=GA1.1.1752347952.1689218185; _ga_HKYG4LDF89=GS1.1.1689218185.1.0.1689218185.60.0.0; _ga_ZDNCJLPMZL=GS1.1.1689218185.1.0.1689218192.0.0.0;'.$c1.';'.$c2,
				'Host: www.mobilesuica.com',
				'Origin: https://www.mobilesuica.com',
				'Pragma: no-cache',
				'Referer: '.$referer,
				'Sec-Ch-Ua: "Not.A/Brand";v="8", "Chromium";v="114", "Google Chrome";v="114"',
				'Sec-Ch-Ua-Mobile: ?0',
				'Sec-Ch-Ua-Platform: "Windows"',
				'Sec-Fetch-Dest: document',
				'Sec-Fetch-Mode: navigate',
				'Sec-Fetch-Site: same-origin',
				'Sec-Fetch-User: ?1',
				'Upgrade-Insecure-Requests: 1',
				'User-Agent: '.$agent,
			);
			// print_r($header);exit;
			curl_setopt ($curlsession, CURLOPT_URL,             $formact); 
			curl_setopt ($curlsession, CURLOPT_HTTPHEADER, $header);

			curl_setopt ($curlsession, CURLOPT_POST,            1); 
			curl_setopt ($curlsession, CURLOPT_POSTFIELDS,    $pf);

			curl_setopt ($curlsession, CURLOPT_HEADER,          1); 
			curl_setopt ($curlsession, CURLOPT_RETURNTRANSFER,  1); 
			// curl_setopt ($curlsession, CURLOPT_USERAGENT,       $agent); 
			// curl_setopt ($curlsession, CURLOPT_REFERER,         $referer); 
			curl_setopt ($curlsession, CURLOPT_TIMEOUT,         3); 
			curl_setopt ($curlsession, CURLOPT_SSL_VERIFYHOST,  0);
			curl_setopt ($curlsession, CURLOPT_SSL_VERIFYPEER,  0);

			$buffer = curl_exec ($curlsession); 
			$cinfo = curl_getinfo($curlsession); 
			$cinfo['contents']=mb_convert_encoding($buffer,"UTF-8","SJIS");
			if(!$curlsession){
//				curl_close($curlsession); 
			}

			// print_r($cinfo);
			// exit;


			$temp1 = explode("Set-Cookie: sc_auth",$cinfo['contents']);
			$temp2 = explode(";",$temp1[1]);
			$cookieauth = 'sc_auth'.$temp2[0];

			$temp1 = explode("T\r\nSet-Cookie: ",$cinfo['contents']);
			$temp2 = explode(";",$temp1[1]);
			$cookie2 = $temp2[0];

			// echo "P1 COOKIE1 : ".$c1."\n<br/>";
			// echo "P2 COOKIE1 : ".$cookie2."\n<br/>";
			// echo "P3 COOKIE1 : ".$cookieauth."\n<br/>";

			$temp1 = explode("javascript:StartApplication('",$cinfo['contents']);
			$temp2 = explode("'",$temp1[1]);
			$formact = $temp2[0];
			// echo $formact;exit;
			// echo $formact;


			// 로그인 후 이력 페이지로 이동하기 위한 브릿지 페이지 로드
			$referer = "https://www.mobilesuica.com/index.aspx";
			// exit;
			$header = array(
				'Accept: text/html,application/xhtml+xml,application/xml;q=0.9,image/avif,image/webp,image/apng,*/*;q=0.8,application/signed-exchange;v=b3;q=0.7',
				'Accept-Encoding: gzip, deflate, br',
				'Access-Control-Request-Headers: strict-origin-when-cross-origin',
				'Accept-Language: ja,ko;q=0.9,ko-KR;q=0.8,en-US;q=0.7,en;q=0.6',
				'Cache-Control: no-cache',
				'Connection: keep-alive',
				'Content-Length: 0',
				'Content-Type: application/x-www-form-urlencoded',
				'Cookie: _ga_ndi=GA1.2.1752347952.1689218185; _ga_ndi_gid=GA1.2.297819915.1689218185; _ga=GA1.1.1752347952.1689218185; _ga_HKYG4LDF89=GS1.1.1689218185.1.0.1689218185.60.0.0; _ga_ZDNCJLPMZL=GS1.1.1689218185.1.0.1689218192.0.0.0; '.$c1.'; '.$cookieauth.'; '.$cookie2,
				'Host: www.mobilesuica.com',
				'Origin: https://www.mobilesuica.com',
				'Pragma: no-cache',
				'Referer: '.$referer,
				'Sec-Ch-Ua: "Not.A/Brand";v="8", "Chromium";v="114", "Google Chrome";v="114"',
				'Sec-Ch-Ua-Mobile: ?0',
				'Sec-Ch-Ua-Platform: "Windows"',
				'Sec-Fetch-Dest: document',
				'Sec-Fetch-Mode: navigate',
				'Sec-Fetch-Site: same-origin',
				'Sec-Fetch-User: ?1',
				'Upgrade-Insecure-Requests: 1',
				'User-Agent: '.$agent,
			);
			// print_r($header);exit;
			curl_setopt ($curlsession, CURLOPT_URL,             $formact); 
			curl_setopt ($curlsession, CURLOPT_HTTPHEADER, $header);

			curl_setopt ($curlsession, CURLOPT_POST,            1); 
			// curl_setopt ($curlsession, CURLOPT_POSTFIELDS,    $pf);

			curl_setopt ($curlsession, CURLOPT_HEADER,          1); 
			curl_setopt ($curlsession, CURLOPT_RETURNTRANSFER,  1); 
			// curl_setopt ($curlsession, CURLOPT_USERAGENT,       $agent); 
			// curl_setopt ($curlsession, CURLOPT_REFERER,         $referer); 
			curl_setopt ($curlsession, CURLOPT_TIMEOUT,         3); 
			curl_setopt ($curlsession, CURLOPT_SSL_VERIFYHOST,  0);
			curl_setopt ($curlsession, CURLOPT_SSL_VERIFYPEER,  0);

			$buffer = curl_exec ($curlsession); 
			$cinfo = curl_getinfo($curlsession); 
			$cinfo['contents']=mb_convert_encoding($buffer,"UTF-8","SJIS");
			if($curlsession){
				curl_close($curlsession); 
			}



			// print_r($cinfo);
			// exit;

			// 브릿지 페이지에서 다시 쿠키 생성후 본 로그인 페이지로 이동
			$referer = $formact;

			$temp1 = explode("Set-Cookie: sc_auth",$cinfo['contents']);
			$temp2 = explode(";",$temp1[1]);
			$cookieauth = 'sc_auth'.$temp2[0];

			$temp1 = explode("T\r\nSet-Cookie: ",$cinfo['contents']);
			$temp2 = explode(";",$temp1[1]);
			$cookie2 = $temp2[0];

			// echo "P1 COOKIE1 : ".$c1."\n<br/>";
			// echo "P2 COOKIE1 : ".$cookie2."\n<br/>";
			// echo "P3 COOKIE1 : ".$cookieauth."\n<br/>";

			$temp1 = explode("javascript:StartApplication('",$cinfo['contents']);
			$temp2 = explode("'",$temp1[1]);
			$formact = $temp2[0];
			// echo "URL : ".$formact."\n<br/>";
			// echo "REF : ".$referer."\n<br/>";

			// exit;
			$header = array(
				'Accept: text/html,application/xhtml+xml,application/xml;q=0.9,image/avif,image/webp,image/apng,*/*;q=0.8,application/signed-exchange;v=b3;q=0.7',
				'Accept-Encoding: gzip, deflate, br',
				'Accept-Language: ja,ko;q=0.9,ko-KR;q=0.8,en-US;q=0.7,en;q=0.6',
				'Cache-Control: no-cache',
				'Connection: keep-alive',
				'Content-Length: 0',
				'Content-Type: application/x-www-form-urlencoded',
				'Cookie: _ga_ndi=GA1.2.1752347952.1689218185; _ga_ndi_gid=GA1.2.297819915.1689218185; _ga=GA1.1.1752347952.1689218185; _ga_HKYG4LDF89=GS1.1.1689218185.1.0.1689218185.60.0.0; _ga_ZDNCJLPMZL=GS1.1.1689218185.1.0.1689218192.0.0.0; '.$c1.'; '.$cookieauth.'; '.$cookie2,
				'Host: www.mobilesuica.com',
				'Origin: https://www.mobilesuica.com',
				'Pragma: no-cache',
				'Referer: '.$referer,
				'Sec-Fetch-Dest: document',
				'Sec-Fetch-Mode: navigate',
				'Sec-Fetch-Site: same-origin',
				'Upgrade-Insecure-Requests: 1',
				'User-Agent: '.$agent,
				'sec-ch-ua: "Not.A/Brand";v="8", "Chromium";v="114", "Google Chrome";v="114"',
				'sec-ch-ua-mobile: ?0',
				'sec-ch-ua-platform: "Windows"',
			);
			// echo "<pre>";
			// print_r($header);
			// echo "<br/><Br/>";
		    $curlsession = curl_init (); 
			curl_setopt ($curlsession, CURLOPT_URL,             $formact); 
			curl_setopt ($curlsession, CURLOPT_HTTPHEADER, $header);

			curl_setopt ($curlsession, CURLOPT_POST,            1); 
			curl_setopt ($curlsession, CURLOPT_POSTFIELDS,      null);

			curl_setopt ($curlsession, CURLOPT_HEADER,          1); 
			curl_setopt ($curlsession, CURLOPT_RETURNTRANSFER,  1); 
			// curl_setopt ($curlsession, CURLOPT_USERAGENT,       $agent); 
			// curl_setopt ($curlsession, CURLOPT_REFERER,         $referer); 
			curl_setopt ($curlsession, CURLOPT_TIMEOUT,         3); 
			curl_setopt ($curlsession, CURLOPT_SSL_VERIFYHOST,  0);
			curl_setopt ($curlsession, CURLOPT_SSL_VERIFYPEER,  0);

			$buffer = curl_exec ($curlsession); 
			$cinfo = curl_getinfo($curlsession); 
			$cinfo['contents']=mb_convert_encoding($buffer,"UTF-8","SJIS");
			if(!$curlsession){
//				curl_close($curlsession); 
			}

			// print_r($cinfo['contents']);exit;

			$data1 = explode("<!--↓↓SF履歴の明細行↓↓-->",$cinfo['contents']);
			$data2 = explode("<!--↑↑SF履歴の明細行↑↑-->",$data1[1]);
			$onraw = $data2[0];
			$data1 = explode("<tr>",$onraw);
			unset($data1[0]);
			echo "スイカ使用履歴（1ヶ月分）<table border='1' style='width:100%;'>
				<tr>
					<td width='60px'></td>
					<td align='center' width='100px'>月日</td>
					<td align='center' width='100px'>種別</td>
					<td align='center' width='130px'>利用場所</td>
					<td align='center' width='100px'>種別</td>
					<td align='center' width='130px'>利用場所</td>
					<td align='center' width='130px'>残高</td>
					<td align='center' width='130px'>入金・利用額</td>
				</tr>";
			foreach($data1 as $d){
				echo "<tr>";
				echo $d;

			}
			echo "</table>";







			break;
		}






		exit;
	}


	/* system / log */
	public function logAction(){
		$this->loginCheck();

		$tbl=$this->getServiceLocator()->get('CommonTable');
		$deftbl=$this->getServiceLocator()->get('DefaultTable');
		$config=$this->getServiceLocator()->get('config');
		$q=$this->params()->fromQuery();

		$translate = $this->getServiceLocator()->get('viewhelpermanager')->get('translate');
		$metaInfo=array();
		$this->layout()->setVariables($metaInfo);
		$this->layout()->pagename='main';

		$vm=new ViewModel();
		$vm->config=$config;
		$vm->myinfo=$myinfo;
		$qq=[];
		foreach($q as $qk=> $qv){
			$qv=strip_tags(stripslashes(str_replace("'","`",$qv)));
			$qq[$qk]=$qv;
		}
		$vm->q=$qq;
		$vm->range=$config['FORM_DATA']['SYSTEM_LOG_RANGE'];

		$vm->loglist=$tbl->getLoglist($q);
        $vm->loglist->setCurrentPageNumber((int) $this->params()->fromQuery('page', 1));
        $vm->loglist->setItemCountPerPage(15);

		$vars=array('config'=>$config,'myinfo'=>$myinfo);
		$vm->setTemplate("common/system/index.phtml");
		$this->layout()->setVariables($vars);

		return $vm;
	}


	public function pushlogAction(){
		$this->loginCheck();

		$tbl=$this->getServiceLocator()->get('CommonTable');
		$deftbl=$this->getServiceLocator()->get('DefaultTable');
		$config=$this->getServiceLocator()->get('config');
		$q=$this->params()->fromQuery();

		$translate = $this->getServiceLocator()->get('viewhelpermanager')->get('translate');
		$metaInfo=array();
		$this->layout()->setVariables($metaInfo);
		$this->layout()->pagename='main';

		$vm=new ViewModel();
		$vm->config=$config;
		$vm->myinfo=$myinfo;
		$qq=[];
		foreach($q as $qk=> $qv){
			$qv=strip_tags(stripslashes(str_replace("'","`",$qv)));
			$qq[$qk]=$qv;
		}
		$vm->q=$qq;
		$vm->range=$config['FORM_DATA']['SYSTEM_LOG_RANGE'];

		$vm->loglist=$tbl->getPushLoglist($q);
        $vm->loglist->setCurrentPageNumber((int) $this->params()->fromQuery('page', 1));
        $vm->loglist->setItemCountPerPage(30);

		$vars=array('config'=>$config,'myinfo'=>$myinfo);
		$vm->setTemplate("common/system/pushlog.phtml");
		$this->layout()->setVariables($vars);

		return $vm;
	}



    public function registerAction(){
        $vm=new ViewModel();
        $p=$this->params()->fromPost();
        $q=$this->params()->fromQuery();
        $vm->setTemplate("error/construction");
        return $vm;
    }

	/* system / consent */
	public function consentAction(){
		$this->loginCheck();

		$tbl=$this->getServiceLocator()->get('CommonTable');
		$deftbl=$this->getServiceLocator()->get('DefaultTable');
		$config=$this->getServiceLocator()->get('config');
		$q=$this->params()->fromQuery();

		$translate = $this->getServiceLocator()->get('viewhelpermanager')->get('translate');
		$metaInfo=array();
		$this->layout()->setVariables($metaInfo);
		$this->layout()->pagename='main';

		$vm=new ViewModel();
		$vm->config=$config;
		$vm->myinfo=$myinfo;
		$qq=[];
		foreach($q as $qk=> $qv){
			$qv=strip_tags(stripslashes(str_replace("'","`",$qv)));
			$qq[$qk]=$qv;
		}
		$vm->q=$qq;
		$vm->range=$config['FORM_DATA']['SYSTEM_ACCESS_RANGE'];

		$vm->loglist=$tbl->getConsentlist($q);
        $vm->loglist->setCurrentPageNumber((int) $this->params()->fromQuery('page', 1));
        $vm->loglist->setItemCountPerPage(15);

		$vars=array('config'=>$config,'myinfo'=>$myinfo);
		$vm->setTemplate("common/system/consent.phtml");
		$this->layout()->setVariables($vars);

		return $vm;
	}

	/* system / consent */
	public function passconsentAction(){
		$this->loginCheck();

		$tbl=$this->getServiceLocator()->get('CommonTable');
		$deftbl=$this->getServiceLocator()->get('DefaultTable');
		$config=$this->getServiceLocator()->get('config');
		$q=$this->params()->fromQuery();

		$translate = $this->getServiceLocator()->get('viewhelpermanager')->get('translate');
		$metaInfo=array();
		$this->layout()->setVariables($metaInfo);
		$this->layout()->pagename='main';

		$vm=new ViewModel();
		$vm->config=$config;
		$vm->myinfo=$myinfo;
		$qq=[];
		$q['consent_type']='03';
		foreach($q as $qk=> $qv){
			$qv=strip_tags(stripslashes(str_replace("'","`",$qv)));
			$qq[$qk]=$qv;
		}
		$vm->q=$qq;
//		echo "<pre>";print_r($config);exit;
		$vm->range=$config['FORM_DATA']['SYSTEM_ACCESS_RANGE'];

		$vm->loglist=$tbl->getConsentlist($q);
        $vm->loglist->setCurrentPageNumber((int) $this->params()->fromQuery('page', 1));
        $vm->loglist->setItemCountPerPage(15);

		$vars=array('config'=>$config,'myinfo'=>$myinfo);
		$vm->setTemplate("common/system/passconsent.phtml");
		$this->layout()->setVariables($vars);

		return $vm;
	}



	/* system / consent */
	public function yasumiconsentAction(){
		$this->loginCheck();

		$tbl=$this->getServiceLocator()->get('CommonTable');
		$deftbl=$this->getServiceLocator()->get('DefaultTable');
		$config=$this->getServiceLocator()->get('config');
		$q=$this->params()->fromQuery();

		$translate = $this->getServiceLocator()->get('viewhelpermanager')->get('translate');
		$metaInfo=array();
		$this->layout()->setVariables($metaInfo);
		$this->layout()->pagename='main';

		$vm=new ViewModel();
		$vm->config=$config;
		$vm->myinfo=$myinfo;
		$qq=[];
		$q['consent_type']='02';
		foreach($q as $qk=> $qv){
			$qv=strip_tags(stripslashes(str_replace("'","`",$qv)));
			$qq[$qk]=$qv;
		}
		$vm->q=$qq;
//		echo "<pre>";print_r($config);exit;
		$vm->range=$config['FORM_DATA']['SYSTEM_ACCESS_RANGE'];

		$vm->loglist=$tbl->getConsentlist($q);
        $vm->loglist->setCurrentPageNumber((int) $this->params()->fromQuery('page', 1));
        $vm->loglist->setItemCountPerPage(15);
        $vm->holiday_type=$tbl->getHolidayType();


		foreach($vm->loglist as $v){
			$pe['start_date']=$v['inside_column1'];
			$pe['end_date']=$v['inside_column2'];
			$peres=$tbl->calcAttandanceHolidays($pe);
			$vvm[] = $peres;
		}
		$vm->yasumidays = $vvm;
		$vars=array('config'=>$config,'myinfo'=>$myinfo);
		$vm->setTemplate("common/system/yasumiconsent.phtml");
		$this->layout()->setVariables($vars);

		return $vm;
	}




	public function masterAction(){
		$tbl=$this->getServiceLocator()->get('CommonTable');
		$deftbl=$this->getServiceLocator()->get('DefaultTable');
		$pushtbl=$this->getServiceLocator()->get('PushTable');
		$config=$this->getServiceLocator()->get('config');
        $g=$this->params()->fromQuery();
        $p=$this->params()->fromPost();

        $holiday_type=$tbl->getHolidayType();

        $vm = new JsonModel();
        switch($p['action']){

            case "visa":
                $data=$tbl->getVisaMaster();
                if($data==false){
                    $vm->result=1;
                }else{
                    $vm->result=0;
                    $vm->data=$data;
                }
                break;

            case "holiday":
                $data=$tbl->getHolidayMaster();
                if($data==false){
                    $vm->result=1;
                }else{
                    $vm->result=0;
                    $vm->data=$data;
                }
                break;
        }
        return $vm;
    }



	public function examapiAction(){
		$tbl=$this->getServiceLocator()->get('CommonTable');
		$deftbl=$this->getServiceLocator()->get('DefaultTable');
		$pushtbl=$this->getServiceLocator()->get('PushTable');
		$config=$this->getServiceLocator()->get('config');
        $g=$this->params()->fromQuery();
        $p=$this->params()->fromPost();

        $vm = new JsonModel();
        switch($p['action']){

            case "getexamlist":
                if($p['employee_idx']==''){
                    $vm->result='error';
                    $vm->resultcode='NOT employee_idx';
                    return $vm;
                }
                $res=$tbl->getExamList($p);
                if(is_array($res)){
	                $vm->result='0';
	                $vm->data=$res;
    	        }else{
    	        	$vm->result='1';
    	        	$vm->resultcode='NOT EXAM INFO';
    	        }
                break;


            case "getexamdata":
                if($p['test_id']==''){
                    $vm->result='error';
                    $vm->resultcode='NOT test_id';
                    return $vm;
                }
                $res=$tbl->getExamData($p);
                if(($res)){
	                $vm->result='0';
    	            $vm->data=$res;
    	        }else{
    	        	$vm->result='1';
    	        	$vm->resultcode='NOT EXAM INFO';
    	        }
                break;


            case "setexamresult":
                if($p['employee_idx']==''){
                    $vm->result='error';
                    $vm->resultcode='NOT employee_idx';
                    return $vm;
                }
                if($p['test_id']==''){
                    $vm->result='error';
                    $vm->resultcode='NOT test_id';
                    return $vm;
                }
                if($p['educated_date']=='' && $p['tested_date']==''){
                    $vm->result='error';
                    $vm->resultcode='NOT RESULT_DATE BOTH';
                    return $vm;
                }

                $res=$tbl->setExamResult($p);
                if(($res)){
	                $vm->result='0';
    	        }else{
    	        	$vm->result='1';
    	        	$vm->resultcode='NOT EXAM INFO';
    	        }
                break;


        }
        return $vm;
    }












	public function consentapiAction(){
		$tbl=$this->getServiceLocator()->get('CommonTable');
		$deftbl=$this->getServiceLocator()->get('DefaultTable');
		$atttbl=$this->getServiceLocator()->get('AttendanceTable');
		$pushtbl=$this->getServiceLocator()->get('PushTable');
		$config=$this->getServiceLocator()->get('config');
        $g=$this->params()->fromQuery();
        $p=$this->params()->fromPost();

        $holiday_type=$tbl->getHolidayType();

        $vm = new JsonModel();
        switch($p['action']){

            case "setecertificate":
                if($p['user_id']==''){
                    $vm->result='error';
                    $vm->resultcode='NO user_id';
                    return $vm;
                }
                if($p['del_flg']!='y'){
	                if($p['kubun']==''){
	                    $vm->result='error';
	                    $vm->resultcode='NO kubun';
	                    return $vm;
	                }
	                if($p['kubun']=='2'){
		                if($p['from']==''){
		                    $vm->result='error';
		                    $vm->resultcode='NO from';
		                    return $vm;
		                }
		                if($p['to']==''){
		                    $vm->result='error';
		                    $vm->resultcode='NO to';
		                    return $vm;
		                }
		            }
	                if($p['wdate']==''){
	                    $vm->result='error';
	                    $vm->resultcode='NO wdate';
	                    return $vm;
	                }
	            }

                $res=$tbl->setecertificate($p);
                if($res['execute_status']=='ok'){
                    $vm->result='0';
                    $vm->row=$res['list'];
                }else{
                    $vm->result='error';
                    $vm->resultcode=$res['error_code'];
                    return $vm;
                }
                break;
            case "getecertificate":
                if($p['user_id']==''){
                    $vm->result='error';
                    $vm->resultcode='NO user_id';
                    return $vm;
                }
                if($p['password']==''){
                    $vm->result='error';
                    $vm->resultcode='NO password';
                    return $vm;
                }
                $res=$tbl->getecertificate($p);
                if($res['execute_status']=='ok'){
                    $vm->result='0';
                    $vm->row=$res['list'];
                }else{
                    $vm->result='error';
                    $vm->resultcode=$res['error_code'];
                    return $vm;
                }                
                break;
            case "getecertificatehistory":
                if($p['idx']==''){
                    $vm->result='error';
                    $vm->resultcode='NO id';
                    return $vm;
                }
                $res=$tbl->getecertificatehistory($p['idx']);
                $vm->result='0';
                $vm->row=$res;
                break;



            case "setConsentBadge":
                $tbl->tester_logger('setConsentBadge');
                if($p['consent_idx']==''){
                    $vm->result='error';
                    $vm->resultcode='NOT CONSENT IDX';
                    return $vm;
                }
                if($p['my_id']==''){
                    $vm->result='error';
                    $vm->resultcode='NOT USER ID';
                    return $vm;
                }

                $res=$tbl->setConsentBadge($p);
//                print_r($res);exit;
                if($res){
	                $vm->result='0';
    	        }else{
    	        	$vm->result='1';
    	        	$vm->resultcode='ERROR';
    	        }
                break;


            case "getConsentList":
                if($p['consent_id']==''){
                    $vm->result='error';
                    $vm->resultcode='NOT CONSENTER ID';
                    return $vm;
                }

                $res=$tbl->getApiConsentList($p);
//                print_r($res);exit;
                if(is_array($res)){
	                $vm->result='0';
    	            $vm->my_consent=$res['my_consent'];
    	            $vm->middle_consent=$res['middle_consent'];
    	            $vm->last_consent=$res['last_consent'];
    	        }else{
    	        	$vm->result='1';
    	        	$vm->resultcode='NOT CONSENT INFO';
    	        }
                break;



            case "getConsentHistory":
                if($p['consent_idx']==''){
                    $vm->result='error';
                    $vm->resultcode='NOT CONSENT IDX';
                    return $vm;
                }

                $res=$tbl->getApiConsentHistory($p);
//                print_r($res);exit;
                if(is_array($res)){
	                $vm->result='0';
    	            $vm->history=$res;
    	        }else{
    	        	$vm->result='1';
    	        	$vm->resultcode='NOT CONSENT INFO';
    	        }
                break;


            case "getConsenter":
                if($p['consent_idx']==''){
                    $vm->result='error';
                    $vm->resultcode='NOT CONSENT IDX';
                    return $vm;
                }

                $res=$tbl->getConsenterIdx($p);
//                print_r($res);exit;
                if(is_array($res)){
	                $vm->result='0';
    	            $vm->consenter=$res;
    	        }else{
    	        	$vm->result='1';
    	        	$vm->resultcode='NOT CONSENT INFO';
    	        }
                break;

            case "getConsentImage":
                if($p['consent_idx']==''){
                    $vm->result='error';
                    $vm->resultcode='NOT CONSENT IDX';
                    return $vm;
                }

                $res=$tbl->getConsenterImage($p);
//                print_r($res);exit;
                if($res){
	                $vm->result='0';
    	            $vm->image=$res;
    	        }else{
    	        	$vm->result='1';
    	        	$vm->resultcode='NOT CONSENT INFO';
    	        }
                break;


            case "registerConsent":
                $tbl->tester_logger('registerConsent');
                if($p['consent_id']==''){
                    $vm->result='error';
                    $vm->resultcode='NOT CONSENT IDX';
                    return $vm;
                }
                if($p['consent_type']==''){
                    $vm->result='error';
                    $vm->resultcode='NOT CONSENT TYPE';
                    return $vm;
                }
                if($p['consent_type']=='01'){
                	if($p['inside_column1']==''){
	                    $vm->result='error';
	                    $vm->resultcode='NOT inside_column1 (TYPE:01)';
	                    return $vm;
                	}
                }else if($p['consent_type']=='02'){
                	if($p['inside_column1']==''){
	                    $vm->result='error';
	                    $vm->resultcode='NOT inside_column1 (TYPE:02)';
	                    return $vm;
                	}
                	if($p['inside_column2']==''){
	                    $vm->result='error';
	                    $vm->resultcode='NOT inside_column2 (TYPE:02)';
	                    return $vm;
                	}
                	if($p['inside_column3']==''){
	                    $vm->result='error';
	                    $vm->resultcode='NOT inside_column3 (TYPE:02)';
	                    return $vm;
                	}
                	if($p['inside_column4']==''){
	                    $vm->result='error';
	                    $vm->resultcode='NOT inside_column4 (TYPE:02)';
	                    return $vm;
                	}
                }else if($p['consent_type']=='05'){
                	if($p['inside_column1']==''){
	                    $vm->result='error';
	                    $vm->resultcode='NOT inside_column1 (TYPE:YYYYMMDD)';
	                    return $vm;
                	}
                	if($p['inside_column3']==''){
	                    $vm->result='error';
	                    $vm->resultcode='NOT inside_column3 (TYPE:member info text)';
	                    return $vm;
                	}
                	// if($p['inside_column5']==''){
	                //     $vm->result='error';
	                //     $vm->resultcode='NOT inside_column5 (TYPE:base64_encoded image)';
	                //     return $vm;
                	// }
                }else if($p['consent_type']=='11'){
                	if($p['inside_column1']==''){
	                    $vm->result='error';
	                    $vm->resultcode='NOT inside_column1 (TYPE:YYYYMM)';
	                    return $vm;
                	}
                	if($p['inside_column4']==''){
	                    $vm->result='error';
	                    $vm->resultcode='NOT inside_column4 (TYPE:text)';
	                    return $vm;
                	}
                	if($p['inside_column5']==''){
	                    $vm->result='error';
	                    $vm->resultcode='NOT inside_column5 (TYPE:json type all workrecord)';
	                    return $vm;
                	}
                }

                $res=$tbl->registerConsentInfo($p);
//                print_r($res);exit;
                if($res){
                	if($res['data']['consent_status']=='6'){
		                $vm->result='0';
		                $params['token']='';
		                if($res['mid_consenter']['token']!=''){
		                	$params['token']=$res['mid_consenter']['token'];
		                }
		                if($res['mid_consenter']['token']=='' && $res['last_consenter']['token']!=''){
		                	$params['token']=$res['last_consenter']['token'];
		                }
		                if($params['token']!=''){
							switch($res['data']['consent_type']){
								case"01":case"11":$title_head="勤怠報告";break;
								case"02":$title_head="休暇";break;
								case"03":$title_head="定期券購入";break;
								case"04":$title_head="図書購入";break;
								case"05":$title_head="社員情報修正";break;
							} $title_head.="の";
		                	$params['title']=$title_head."申請が変更されました。";

		                	switch($res['data']['consent_type']){
		                		case "01":case "11":$params['body']="【勤怠情報】".substr($res['data']['inside_column1'],0,4)."年".intval(substr($res['data']['inside_column1'],4,2))."月　申請者：".$res['mid_consenter']['consenter']."様";break;
		                		case "02":
		                			$htype=''; foreach($holiday_type as $h){
		                				if($h['holiday_code']==$res['data']['inside_column3']){
		                					$htype=$h['holiday_name'];
		                				}
		                			}
		                			$params['body']="【休暇申請】".$htype." 申請者：".$res['mid_consenter']['consenter']."様";break;
		                	}
		                	$params['push_type']='consent';
		                	$params['push_idx']=$res['data']['consent_idx'];
		                	$params['company_mail']=$res['mid_consenter']['company_mail'];
		                	$params['push_table']=$pushtbl;
		                	\Batch\Controller\IndexController::send_gcm_notify($params);
		                }
                	}else if($res['data']['consent_status']=='5'){
		                $vm->result='0';
		                if($res['mid_consenter']['token']!=''){
		                	$params['token']=$res['mid_consenter']['token'];

							switch($res['data']['consent_type']){
								case"01":case"11":$title_head="勤怠報告";break;
								case"02":$title_head="休暇";break;
								case"03":$title_head="定期券購入";break;
								case"04":$title_head="図書購入";break;
								case"05":$title_head="社員情報修正";break;
							} $title_head.="の";
		                	$params['title']=$title_head."申請が取消されました。";

		                	switch($res['data']['consent_type']){
		                		case "01":case "11":
		                			$params['body']="【勤怠情報】".substr($res['data']['inside_column1'],0,4)."年".intval(substr($res['data']['inside_column1'],4,2))."月　申請者：".$res['mid_consenter']['consenter']."様";break;
		                		case "02":
		                			$htype=''; foreach($holiday_type as $h){
		                				if($h['holiday_code']==$res['data']['inside_column3']){
		                					$htype=$h['holiday_name'];
		                				}
		                			}
		                			$params['body']="【休暇申請】".$htype." 申請者：".$res['mid_consenter']['consenter']."様";break;
		                	}
		                	$params['push_type']='consent';
		                	$params['push_idx']=$res['data']['consent_idx'];
		                	$params['company_mail']=$res['mid_consenter']['company_mail'];
		                	$params['push_table']=$pushtbl;
		                	\Batch\Controller\IndexController::send_gcm_notify($params);
		                }
		                if($res['last_consenter']['token']!=''){
		                	$params['token']=$res['last_consenter']['token'];

							switch($res['data']['consent_type']){
								case"01":case"11":$title_head="勤怠報告";break;
								case"02":$title_head="休暇";break;
								case"03":$title_head="定期券購入";break;
								case"04":$title_head="図書購入";break;
								case"05":$title_head="社員情報修正";break;
							} $title_head.="の";
		                	$params['title']=$title_head."申請が取消されました。";

		                	switch($res['data']['consent_type']){
		                		case "01":case "11":$params['body']="【勤怠情報】".substr($res['data']['inside_column1'],0,4)."年".intval(substr($res['data']['inside_column1'],4,2))."月　申請者：".$res['mid_consenter']['consenter']."様";break;
		                		case "02":
		                			$htype=''; foreach($holiday_type as $h){
		                				if($h['holiday_code']==$res['data']['inside_column3']){
		                					$htype=$h['holiday_name'];
		                				}
		                			}
		                			$params['body']="【休暇申請】".$htype." 申請者：".$res['mid_consenter']['consenter']."様";break;
		                	}
		                	$params['push_type']='consent';
		                	$params['push_idx']=$res['data']['consent_idx'];
		                	$params['company_mail']=$res['last_consenter']['company_mail'];
		                	$params['push_table']=$pushtbl;
		                	\Batch\Controller\IndexController::send_gcm_notify($params);
		                }

                	}else if($res['data']['consent_status']=='1' || $res['data']['consent_status']=='2'){
		                $vm->result='0';
		                $params['token']='';
		                if($res['mid_consenter']['token']!=''){
		                	$params['token']=$res['mid_consenter']['token'];
		                	$params['company_mail']=$res['mid_consenter']['company_mail'];
		                }
		                if($res['mid_consenter']['token']=='' && $res['last_consenter']['token']!=''){
		                	$params['token']=$res['last_consenter']['token'];
		                	$params['company_mail']=$res['last_consenter']['company_mail'];
		                }
		                if($params['token']!=''){

							switch($res['data']['consent_type']){
								case"01":case"11":$title_head="勤怠報告";break;
								case"02":$title_head="休暇";break;
								case"03":$title_head="定期券購入";break;
								case"04":$title_head="図書購入";break;
								case"05":$title_head="社員情報修正";break;
							} $title_head.="の";
		                	$params['title']=$title_head."承認依頼が届きました。";

		                	switch($res['data']['consent_type']){
		                		case "01":case "11":
		                			$params['body']="【勤怠情報】".substr($res['data']['inside_column1'],0,4)."年".intval(substr($res['data']['inside_column1'],4,2))."月　申請者：".$res['mid_consenter']['consenter']."様";break;
		                		case "02":
		                			$htype=''; foreach($holiday_type as $h){
		                				if($h['holiday_code']==$res['data']['inside_column3']){
		                					$htype=$h['holiday_name'];
		                				}
		                			}
		                			$params['body']="【休暇申請】".$htype." 申請者：".$res['mid_consenter']['consenter']."様";break;
		                	}
		                	$params['push_type']='consent';
		                	$params['push_idx']=$res['data']['consent_idx'];
		                	$params['push_table']=$pushtbl;
		                	\Batch\Controller\IndexController::send_gcm_notify($params);
		                }
                	}

    	            $vm->data=$res['data'];

    	        }else{
    	        	$vm->result='1';
    	        	$vm->resultcode='CALNT REGISTER CONSENT';
    	        }
            	break;

            case "setConsentSurrogate":
                $tbl->tester_logger('setConsentSurrogate');
                if($p['consent_idx']==''){
                    $vm->result='error';
                    $vm->resultcode='NOT CONSENT IDX';
                    return $vm;
                }
                if($p['my_id']==''){
                    $vm->result='error';
                    $vm->resultcode='NOT MY ID(executers email address)';
                    return $vm;
                }
                if($p['change_id']==''){
                    $vm->result='error';
                    $vm->resultcode='NOT CHANGE ID(mid consenter idx , only number)';
                    return $vm;
                }
                if($p['consent_comment']==''){
                    $vm->result='error';
                    $vm->resultcode='NOT COMMENT';
                    return $vm;
                }
                $res=$tbl->setConsentSurrogate($p);
                if($res){
                	if($res['inserter']['token']!=''){
	                	$params['token']=$res['inserter']['token'];

						switch($res['contents']['consent_type']){
							case"01":case"11":$title_head="勤怠報告";break;
							case"02":$title_head="休暇";break;
							case"03":$title_head="定期券購入";break;
							case"04":$title_head="図書購入";break;
							case"05":$title_head="社員情報修正";break;
						} $title_head.="の";
	                	$params['title']=$title_head."代理承認依頼が届きました。";

	                	switch($res['contents']['consent_type']){
	                		case "01":case "11":
	                			$params['body']="【勤怠情報】".substr($res['contents']['inside_column1'],0,4)."年".intval(substr($res['contents']['inside_column1'],4,2))."月 申請者：".$res['inserter']['consenter']."様 中間承認者：".$res['inserter']['mid_consenter']."様";break;
	                		case "02":
	                			$htype=''; foreach($holiday_type as $h){
	                				if($h['holiday_code']==$res['contents']['inside_column3']){
	                					$htype=$h['holiday_name'];
	                				}
	                			}
	                			$params['body']="【休暇申請】".$htype." 申請者：".$res['inserter']['consenter']."様 中間承認者：".$res['inserter']['mid_consenter']."様";break;
	                	}

	                	$params['push_type']='consent';
	                	$params['push_idx']=$p['consent_idx'];
	                	$params['company_mail']=$res['inserter']['company_mail'];
	                	$params['push_table']=$pushtbl;
	                	\Batch\Controller\IndexController::send_gcm_notify($params);
	                }
	                $vm->result='0';
	                $vm->data=$res['contents'];
	            }else{
                    $vm->result='error';
                    $vm->resultcode='CANT EXECUTED';
                    $vm->debugdata=$p;
                }



                break;

            case "setConsentStatus":
                $tbl->tester_logger('setConsentStatus');
                if($p['consent_idx']==''){
                    $vm->result='error';
                    $vm->resultcode='NOT CONSENT IDX';
                    return $vm;
                }
                if($p['consent_action']==''){
                    $vm->result='error';
                    $vm->resultcode='NOT CONSENT ACTION';
                    return $vm;
                }
                if($p['my_id']==''){
                    $vm->result='error';
                    $vm->resultcode='NOT MY ID(executers email address)';
                    return $vm;
                }


                $chks=$tbl->checkConsenterId($p);
                if($chks==''){
					$permissions = false;
                    $vm->result='error';
                    $vm->resultcode='NO EXISTS EMPLOYEE_IDX FROM MY ID';
                    return $vm;
                }else{
                	$p['consenter_id']=$chks;
                }


                $p['last_consenter_selected']=$p['last_consenter_id'];

                if($p['consent_action']=='midok'){
	                $res=$tbl->setConsentMidOK($p);
	                if($res){
	                	if($res['inserter']['token']!=''){
		                	$params['token']=$res['inserter']['token'];

							switch($res['contents']['consent_type']){
								case"01":case"11":$title_head="勤怠報告";break;
								case"02":$title_head="休暇";break;
								case"03":$title_head="定期券購入";break;
								case"04":$title_head="図書購入";break;
								case"05":$title_head="社員情報修正";break;
							} $title_head.="の";
		                	$params['title']=$title_head."最終承認待ちの状態です。";

		                	switch($res['contents']['consent_type']){
		                		case "01":case "11":$params['body']="【勤怠情報】".substr($res['contents']['inside_column1'],0,4)."年".intval(substr($res['contents']['inside_column1'],4,2))."月 中間承認者：".$res['inserter']['mid_consenter']."様　最終承認者：".$res['inserter']['last_consenter']."様";break;
		                		case "02":
		                			$htype=''; foreach($holiday_type as $h){
		                				if($h['holiday_code']==$res['contents']['inside_column3']){
		                					$htype=$h['holiday_name'];
		                				}
		                			}
		                			$params['body']="【休暇申請】".$htype." 中間承認者：".$res['inserter']['mid_consenter']."様　最終承認者：".$res['inserter']['last_consenter']."様";break;
		                	}

		                	$params['push_type']='consent';
		                	$params['push_idx']=$p['consent_idx'];
		                	$params['company_mail']=$res['inserter']['company_mail'];
		                	$params['push_table']=$pushtbl;
		                	\Batch\Controller\IndexController::send_gcm_notify($params);
		                }
	                	if($res['last_consenter']['token']!=''){
		                	$params['token']=$res['last_consenter']['token'];

							switch($res['contents']['consent_type']){
								case"01":case"11":$title_head="勤怠報告";break;
								case"02":$title_head="休暇";break;
								case"03":$title_head="定期券購入";break;
								case"04":$title_head="図書購入";break;
								case"05":$title_head="社員情報修正";break;
							} $title_head.="の";
		                	$params['title']=$title_head."承認依頼が届きました。";

		                	switch($res['contents']['consent_type']){
		                		case "01":case "11":$params['body']="【勤怠情報】".substr($res['contents']['inside_column1'],0,4)."年".intval(substr($res['contents']['inside_column1'],4,2))."月 申請者：".$res['last_consenter']['consenter']."様 中間承認者：".$res['last_consenter']['mid_consenter']."様";break;
		                		case "02":
		                			$htype=''; foreach($holiday_type as $h){
		                				if($h['holiday_code']==$res['contents']['inside_column3']){
		                					$htype=$h['holiday_name'];
		                				}
		                			}
		                			$params['body']="【休暇申請】".$htype." 申請者：".$res['last_consenter']['consenter']."様 中間承認者：".$res['last_consenter']['mid_consenter']."様";break;
		                	}
		                	$params['push_type']='consent';
		                	$params['push_idx']=$p['consent_idx'];
		                	$params['company_mail']=$res['last_consenter']['company_mail'];
		                	$params['push_table']=$pushtbl;
		                	\Batch\Controller\IndexController::send_gcm_notify($params);
		                }
		                $vm->result='0';
		                $vm->data=$res['contents'];
		            }else{
	                    $vm->result='error';
	                    $vm->resultcode='CANT EXECUTED';
	                    $vm->debugdata=$p;
	                }
                }else if($p['consent_action']=='midno'){
                	$dbg=false;
	                $res=$tbl->setConsentMidNO($p);
	                /*Debug*/if($dbg==true){echo "1<br/>";}
	                if($res){
	                	if($res['inserter']['token']!=''){
		                	$params['token']=$res['inserter']['token'];

							switch($res['contents']['consent_type']){
								case"01":case"11":$title_head="勤怠報告";break;
								case"02":$title_head="休暇";break;
								case"03":$title_head="定期券購入";break;
								case"04":$title_head="図書購入";break;
								case"05":$title_head="社員情報修正";break;
							} $title_head.="の";
		                	$params['title']=$title_head."申請が却下されました。";

	                /*Debug*/if($dbg==true){echo "2<br/>";}
		                	switch($res['contents']['consent_type']){
		                		case "01":case "11":$params['body']="【勤怠情報】".substr($res['contents']['inside_column1'],0,4)."年".intval(substr($res['contents']['inside_column1'],4,2))."月 中間承認者：".$res['inserter']['mid_consenter']."様";break;
		                		case "02":
		                			$htype=''; foreach($holiday_type as $h){
		                				if($h['holiday_code']==$res['contents']['inside_column3']){
		                					$htype=$h['holiday_name'];
		                				}
		                			}
		                			$params['body']="【休暇申請】".$htype." 中間承認者：".$res['inserter']['mid_consenter']."様";break;
		                	}
	                /*Debug*/if($dbg==true){echo "3<br/>";}
		                	$params['push_type']='consent';
		                	$params['push_idx']=$p['consent_idx'];
		                	$params['company_mail']=$res['inserter']['company_mail'];
		                	$params['debug']=$dbg;
		                	$params['push_table']=$pushtbl;
		                	\Batch\Controller\IndexController::send_gcm_notify($params);
		                }
	                /*Debug*/if($dbg==true){echo "4<br/>";}
		                $vm->result='0';
		                $vm->data=$res['contents'];
		            }else{
	                /*Debug*/if($dbg==true){echo "5<br/>";}
	                    $vm->result='error';
	                    $vm->resultcode='CANT EXECUTED';
	                    $vm->debugdata=$p;
	                }
                }else if($p['consent_action']=='lastok'){
	                $res=$tbl->setConsentLastOK($p);
	                if($res){
	                	if($res['inserter']['token']!=''){
		                	$params['token']=$res['inserter']['token'];

							switch($res['contents']['consent_type']){
								case"01":case"11":$title_head="勤怠報告";break;
								case"02":$title_head="休暇";break;
								case"03":$title_head="定期券購入";break;
								case"04":$title_head="図書購入";break;
								case"05":$title_head="社員情報修正";break;
							} $title_head.="の";
		                	$params['title']=$title_head."申請が承認されました。";

		                	switch($res['contents']['consent_type']){
		                		case "01":case "11":$params['body']="【勤怠情報】".substr($res['contents']['inside_column1'],0,4)."年".intval(substr($res['contents']['inside_column1'],4,2))."月 中間承認者：".$res['inserter']['mid_consenter']."様　最終承認者：".$res['inserter']['last_consenter']."様";break;
		                		case "02":
		                			$htype=''; foreach($holiday_type as $h){
		                				if($h['holiday_code']==$res['contents']['inside_column3']){
		                					$htype=$h['holiday_name'];
		                				}
		                			}
		                			$midconname="中間承認者：".$res['inserter']['mid_consenter']."様　";		                			$params['body']="【休暇申請】".$htype." ".$midconname."最終承認者：".$res['inserter']['last_consenter']."様";break;
		                	}
		                	$params['push_type']='consent';
		                	$params['push_idx']=$p['consent_idx'];
		                	$params['company_mail']=$res['inserter']['company_mail'];
		                	$params['push_table']=$pushtbl;
		                	\Batch\Controller\IndexController::send_gcm_notify($params);
		                }
	                	if($res['mid_consenter']['token']!=''){
		                	$params['token']=$res['mid_consenter']['token'];

							switch($res['contents']['consent_type']){
								case"01":case"11":$title_head="勤怠報告";break;
								case"02":$title_head="休暇";break;
								case"03":$title_head="定期券購入";break;
								case"04":$title_head="図書購入";break;
								case"05":$title_head="社員情報修正";break;
							} $title_head.="の";
		                	$params['title']=$title_head."申請が承認されました。";

		                	switch($res['contents']['consent_type']){
		                		case "01":case "11":$params['body']="【勤怠情報】".substr($res['contents']['inside_column1'],0,4)."年".intval(substr($res['contents']['inside_column1'],4,2))."月 申請者：".$res['mid_consenter']['consenter']."様 中間承認者：".$res['mid_consenter']['mid_consenter']."様";break;
		                		case "02":
		                			$htype=''; foreach($holiday_type as $h){
		                				if($h['holiday_code']==$res['contents']['inside_column3']){
		                					$htype=$h['holiday_name'];
		                				}
		                			}
		                			$params['body']="【休暇申請】".$htype." 申請者：".$res['mid_consenter']['consenter']."様 最終承認者：".$res['mid_consenter']['last_consenter']."様";break;
		                	}
		                	$params['push_type']='consent';
		                	$params['push_idx']=$p['consent_idx'];
		                	$params['company_mail']=$res['mid_consenter']['company_mail'];
		                	$params['push_table']=$pushtbl;
		                	\Batch\Controller\IndexController::send_gcm_notify($params);
		                }
		                $vm->result='0';
		                $vm->data=$res['contents'];
		            }else{
	                    $vm->result='error';
	                    $vm->resultcode='CANT EXECUTED';
	                    $vm->debugdata=$p;
	                }
                }else if($p['consent_action']=='lastno'){
	                $res=$tbl->setConsentLastNO($p);
	                if($res){
	                	if($res['inserter']['token']!=''){
		                	$params['token']=$res['inserter']['token'];

							switch($res['contents']['consent_type']){
								case"01":case"11":$title_head="勤怠報告";break;
								case"02":$title_head="休暇";break;
								case"03":$title_head="定期券購入";break;
								case"04":$title_head="図書購入";break;
								case"05":$title_head="社員情報修正";break;
							} $title_head.="の";
		                	$params['title']=$title_head."申請が却下されました。";

		                	switch($res['contents']['consent_type']){
		                		case "01":case "11":$params['body']="【勤怠情報】".substr($res['contents']['inside_column1'],0,4)."年".intval(substr($res['contents']['inside_column1'],4,2))."月 中間承認者：".$res['inserter']['mid_consenter']."様　最終承認者：".$res['inserter']['last_consenter']."様";break;
		                		case "02":
		                			$htype=''; foreach($holiday_type as $h){
		                				if($h['holiday_code']==$res['contents']['inside_column3']){
		                					$htype=$h['holiday_name'];
		                				}
		                			}
		                			$params['body']="【休暇申請】".$htype." 中間承認者：".$res['inserter']['mid_consenter']."様　最終承認者：".$res['inserter']['last_consenter']."様";break;
		                	}
		                	$params['push_type']='consent';
		                	$params['push_idx']=$p['consent_idx'];
		                	$params['company_mail']=$res['inserter']['company_mail'];
		                	$params['push_table']=$pushtbl;
		                	\Batch\Controller\IndexController::send_gcm_notify($params);
		                }
	                	if($res['mid_consenter']['token']!=''){
		                	$params['token']=$res['mid_consenter']['token'];

							switch($res['contents']['consent_type']){
								case"01":case"11":$title_head="勤怠報告";break;
								case"02":$title_head="休暇";break;
								case"03":$title_head="定期券購入";break;
								case"04":$title_head="図書購入";break;
								case"05":$title_head="社員情報修正";break;
							} $title_head.="の";
		                	$params['title']=$title_head."申請が却下されました。";

		                	switch($res['contents']['consent_type']){
		                		case "01":case "11":$params['body']="【勤怠情報】".substr($res['contents']['inside_column1'],0,4)."年".intval(substr($res['contents']['inside_column1'],4,2))."月 申請者：".$res['mid_consenter']['consenter']."様 中間承認者：".$res['mid_consenter']['mid_consenter']."様";break;
		                		case "02":
		                			$htype=''; foreach($holiday_type as $h){
		                				if($h['holiday_code']==$res['contents']['inside_column3']){
		                					$htype=$h['holiday_name'];
		                				}
		                			}
		                			$params['body']="【休暇申請】".$htype." 申請者：".$res['mid_consenter']['consenter']."様 中間承認者：".$res['mid_consenter']['last_consenter']."様";break;
		                	}
		                	$params['push_type']='consent';
		                	$params['push_idx']=$p['consent_idx'];
		                	$params['company_mail']=$res['mid_consenter']['company_mail'];
		                	$params['push_table']=$pushtbl;
		                	\Batch\Controller\IndexController::send_gcm_notify($params);
		                }
		                $vm->result='0';
		                $vm->data=$res['contents'];
		            }else{
	                    $vm->result='error';
	                    $vm->resultcode='CANT EXECUTED';
	                    $vm->debugdata=$p;
	                }
                }else if($p['consent_action']=='lastcancel'){
	                $res=$tbl->setConsentLastCANCEL($p);
	                if($res){
	                	if($res['inserter']['token']!=''){
		                	$params['token']=$res['inserter']['token'];

							switch($res['contents']['consent_type']){
								case"01":case"11":$title_head="勤怠報告";break;
								case"02":$title_head="休暇";break;
								case"03":$title_head="定期券購入";break;
								case"04":$title_head="図書購入";break;
								case"05":$title_head="社員情報修正";break;
							} $title_head.="の";
		                	$params['title']=$title_head."承認が取消されました。";

		                	switch($res['contents']['consent_type']){
		                		case "01":case "11":$params['body']="【勤怠情報】".substr($res['contents']['inside_column1'],0,4)."年".intval(substr($res['contents']['inside_column1'],4,2))."月 中間承認者：".$res['inserter']['mid_consenter']."様　最終承認者：".$res['inserter']['last_consenter']."様";break;
		                		case "02":
		                			$htype=''; foreach($holiday_type as $h){
		                				if($h['holiday_code']==$res['contents']['inside_column3']){
		                					$htype=$h['holiday_name'];
		                				}
		                			}
		                			$params['body']="【休暇申請】".$htype." 中間承認者：".$res['inserter']['mid_consenter']."様　最終承認者：".$res['inserter']['last_consenter']."様";break;
		                	}
		                	$params['push_type']='consent';
		                	$params['push_idx']=$p['consent_idx'];
		                	$params['company_mail']=$res['inserter']['company_mail'];
		                	$params['push_table']=$pushtbl;
		                	\Batch\Controller\IndexController::send_gcm_notify($params);
		                }
	                	if($res['mid_consenter']['token']!=''){
		                	$params['token']=$res['mid_consenter']['token'];

							switch($res['contents']['consent_type']){
								case"01":case"11":$title_head="勤怠報告";break;
								case"02":$title_head="休暇";break;
								case"03":$title_head="定期券購入";break;
								case"04":$title_head="図書購入";break;
								case"05":$title_head="社員情報修正";break;
							} $title_head.="の";
		                	$params['title']=$title_head."承認が取消されました。";

		                	switch($res['contents']['consent_type']){
		                		case "01":case "11":$params['body']="【勤怠情報】".substr($res['contents']['inside_column1'],0,4)."年".intval(substr($res['contents']['inside_column1'],4,2))."月 申請者：".$res['mid_consenter']['consenter']."様 中間承認者：".$res['mid_consenter']['mid_consenter']."様";break;
		                		case "02":
		                			$htype=''; foreach($holiday_type as $h){
		                				if($h['holiday_code']==$res['contents']['inside_column3']){
		                					$htype=$h['holiday_name'];
		                				}
		                			}
		                			$params['body']="【休暇申請】".$htype." 申請者：".$res['mid_consenter']['consenter']."様 中間承認者：".$res['mid_consenter']['mid_consenter']."様";break;
		                	}
		                	$params['push_type']='consent';
		                	$params['push_idx']=$p['consent_idx'];
		                	$params['company_mail']=$res['mid_consenter']['company_mail'];
		                	$params['push_table']=$pushtbl;
		                	\Batch\Controller\IndexController::send_gcm_notify($params);
		                }
		                $vm->result='0';
		                $vm->data=$res['contents'];
		            }else{
	                    $vm->result='error';
	                    $vm->resultcode='CANT EXECUTED';
	                    $vm->debugdata=$p;
	                }

                }else if($p['consent_action']=='cancelconfirm'){
                        $res=$tbl->setConsentCancelConfirm($p);
                        if($res){
                            // 신청자에게 알림 - "승인 취소 대기중입니다"
                            if($res['inserter']['token']!=''){
                                    $params['token']=$res['inserter']['token'];

                                    switch($res['contents']['consent_type']){
                                            case"01":case"11":$title_head="勤怠報告";break;
                                            case"02":$title_head="休暇";break;
                                            case"03":$title_head="定期券購入";break;
                                            case"04":$title_head="図書購入";break;
                                            case"05":$title_head="社員情報修正";break;
                                    } $title_head.="の";
                                    $params['title']=$title_head."承認取消待ちの状態です。";  // "승인 취소 대기중입니다"

                                    switch($res['contents']['consent_type']){
                                            case "01":case "11":$params['body']="【勤怠情報】".substr($res['contents']['inside_column1'],0,4)."年".intval(substr($res['contents']['inside_column1'],4,2))."月 中間承認者：".$res['inserter']['mid_consenter']."様　最終承認者：".$res['inserter']['last_consenter']."様";break;
                                            case "02":
                                                    $htype=''; foreach($holiday_type as $h){
                                                            if($h['holiday_code']==$res['contents']['inside_column3']){
                                                                    $htype=$h['holiday_name'];
                                                            }
                                                    }
                                                    $params['body']="【休暇申請】".$htype." 中間承認者：".$res['inserter']['mid_consenter']."様　最終承認者：".$res['inserter']['last_consenter']."様";break;
                                    }
                                    $params['push_type']='consent';
                                    $params['push_idx']=$p['consent_idx'];
                                    $params['company_mail']=$res['inserter']['company_mail'];
                                    $params['push_table']=$pushtbl;
                                    \Batch\Controller\IndexController::send_gcm_notify($params);
                                }
                                
                                // // 중간승인자에게 알림 - "승인취소 의뢰가 도착했습니다"
                                // if($res['mid_consenter']['token']!=''){
                                //     $params['token']=$res['mid_consenter']['token'];

                                //     switch($res['contents']['consent_type']){
                                //             case"01":case"11":$title_head="勤怠報告";break;
                                //             case"02":$title_head="休暇";break;
                                //             case"03":$title_head="定期券購入";break;
                                //             case"04":$title_head="図書購入";break;
                                //             case"05":$title_head="社員情報修正";break;
                                //     } $title_head.="の";
                                //     $params['title']=$title_head."承認取消依頼が届きました。";  // "승인취소 의뢰가 도착했습니다"

                                //     switch($res['contents']['consent_type']){
                                //             case "01":case "11":$params['body']="【勤怠情報】".substr($res['contents']['inside_column1'],0,4)."年".intval(substr($res['contents']['inside_column1'],4,2))."月 申請者：".$res['mid_consenter']['consenter']."様";break;
                                //             case "02":
                                //                     $htype=''; foreach($holiday_type as $h){
                                //                             if($h['holiday_code']==$res['contents']['inside_column3']){
                                //                                     $htype=$h['holiday_name'];
                                //                             }
                                //                     }
                                //                     $params['body']="【休暇申請】".$htype." 申請者：".$res['mid_consenter']['consenter']."様";break;
                                //     }
                                //     $params['push_type']='consent';
                                //     $params['push_idx']=$p['consent_idx'];
                                //     $params['company_mail']=$res['mid_consenter']['company_mail'];
                                //     $params['push_table']=$pushtbl;
                                //     \Batch\Controller\IndexController::send_gcm_notify($params);
                                // }
                                
                                // 최종승인자에게 알림 - "승인취소 의뢰가 도착했습니다"
                                if($res['last_consenter']['token']!=''){
                                    $params['token']=$res['last_consenter']['token'];

                                    switch($res['contents']['consent_type']){
                                            case"01":case"11":$title_head="勤怠報告";break;
                                            case"02":$title_head="休暇";break;
                                            case"03":$title_head="定期券購入";break;
                                            case"04":$title_head="図書購入";break;
                                            case"05":$title_head="社員情報修正";break;
                                    } $title_head.="の";
                                    $params['title']=$title_head."承認取消依頼が届きました。";  // "승인취소 의뢰가 도착했습니다"

                                    switch($res['contents']['consent_type']){
                                            case "01":case "11":$params['body']="【勤怠情報】".substr($res['contents']['inside_column1'],0,4)."年".intval(substr($res['contents']['inside_column1'],4,2))."月 申請者：".$res['last_consenter']['consenter']."様";break;
                                            case "02":
                                                    $htype=''; foreach($holiday_type as $h){
                                                            if($h['holiday_code']==$res['contents']['inside_column3']){
                                                                    $htype=$h['holiday_name'];
                                                            }
                                                    }
                                                    $params['body']="【休暇申請】".$htype." 申請者：".$res['last_consenter']['consenter']."様";break;
                                    }
                                    $params['push_type']='consent';
                                    $params['push_idx']=$p['consent_idx'];
                                    $params['company_mail']=$res['last_consenter']['company_mail'];
                                    $params['push_table']=$pushtbl;
                                    \Batch\Controller\IndexController::send_gcm_notify($params);
                                }

                            $vm->result='0';
                            $vm->data=$res['contents'];
                        }else{
                            $vm->result='error';
                            $vm->resultcode='CANT EXECUTED';
                            $vm->debugdata=$p;
                        }
                }else if($p['consent_action']=='cancelconfirmok'){
										$res=$tbl->setConsentCancelConfirmOK($p);
										if($res){
												// 신청자에게 알림 - "승인 취소가 완료되었습니다"
												if($res['inserter']['token']!=''){
														$params['token']=$res['inserter']['token'];

														switch($res['contents']['consent_type']){
																case"01":case"11":$title_head="勤怠報告";break;
																case"02":$title_head="休暇";break;
																case"03":$title_head="定期券購入";break;
																case"04":$title_head="図書購入";break;
																case"05":$title_head="社員情報修正";break;
														} $title_head.="の";
														$params['title']=$title_head."承認取消が完了されました。";  // "승인 취소가 완료되었습니다"

														switch($res['contents']['consent_type']){
																case "01":case "11":$params['body']="【勤怠情報】".substr($res['contents']['inside_column1'],0,4)."年".intval(substr($res['contents']['inside_column1'],4,2))."月 中間承認者：".$res['inserter']['mid_consenter']."様　最終承認者：".$res['inserter']['last_consenter']."様";break;
																case "02":
																		$htype=''; foreach($holiday_type as $h){
																				if($h['holiday_code']==$res['contents']['inside_column3']){
																						$htype=$h['holiday_name'];
																				}
																		}
																		$params['body']="【休暇申請】".$htype." 中間承認者：".$res['inserter']['mid_consenter']."様　最終承認者：".$res['inserter']['last_consenter']."様";break;
														}
														$params['push_type']='consent';
														$params['push_idx']=$p['consent_idx'];
														$params['company_mail']=$res['inserter']['company_mail'];
														$params['push_table']=$pushtbl;
														\Batch\Controller\IndexController::send_gcm_notify($params);
												}
												
												// 최종승인자에게 알림 - "승인 취소가 완료되었습니다" (중간승인자는 제외)
												if($res['last_consenter']['token']!=''){
														$params['token']=$res['last_consenter']['token'];

														switch($res['contents']['consent_type']){
																case"01":case"11":$title_head="勤怠報告";break;
																case"02":$title_head="休暇";break;
																case"03":$title_head="定期券購入";break;
																case"04":$title_head="図書購入";break;
																case"05":$title_head="社員情報修正";break;
														} $title_head.="の";
														$params['title']=$title_head."承認取消が完了されました。";  // "승인 취소가 완료되었습니다"

														switch($res['contents']['consent_type']){
																case "01":case "11":$params['body']="【勤怠情報】".substr($res['contents']['inside_column1'],0,4)."年".intval(substr($res['contents']['inside_column1'],4,2))."月 申請者：".$res['last_consenter']['consenter']."様";break;
																case "02":
																		$htype=''; foreach($holiday_type as $h){
																				if($h['holiday_code']==$res['contents']['inside_column3']){
																						$htype=$h['holiday_name'];
																				}
																		}
																		$params['body']="【休暇申請】".$htype." 申請者：".$res['last_consenter']['consenter']."様";break;
														}
														$params['push_type']='consent';
														$params['push_idx']=$p['consent_idx'];
														$params['company_mail']=$res['last_consenter']['company_mail'];
														$params['push_table']=$pushtbl;
														\Batch\Controller\IndexController::send_gcm_notify($params);
												}

												$vm->result='0';
												$vm->data=$res['contents'];
										}else{
												$vm->result='error';
												$vm->resultcode='CANT EXECUTED';
												$vm->debugdata=$p;
										}
								}else if($p['consent_action']=='cancelconfirmno'){
										$res=$tbl->setConsentCancelConfirmNO($p);
										if($res){
												// 신청자에게 알림 - "휴가취소가 각하되었습니다"
												if($res['inserter']['token']!=''){
														$params['token']=$res['inserter']['token'];

														switch($res['contents']['consent_type']){
																case"01":case"11":$title_head="勤怠報告";break;
																case"02":$title_head="休暇";break;
																case"03":$title_head="定期券購入";break;
																case"04":$title_head="図書購入";break;
																case"05":$title_head="社員情報修正";break;
														} $title_head.="の";
														$params['title']=$title_head."承認取消が却下されました。";  // "승인 취소가 각하되었습니다"

														switch($res['contents']['consent_type']){
																case "01":case "11":$params['body']="【勤怠情報】".substr($res['contents']['inside_column1'],0,4)."年".intval(substr($res['contents']['inside_column1'],4,2))."月 中間承認者：".$res['inserter']['mid_consenter']."様　最終承認者：".$res['inserter']['last_consenter']."様";break;
																case "02":
																		$htype=''; foreach($holiday_type as $h){
																				if($h['holiday_code']==$res['contents']['inside_column3']){
																						$htype=$h['holiday_name'];
																				}
																		}
																		$params['body']="【休暇申請】".$htype." 中間承認者：".$res['inserter']['mid_consenter']."様　最終承認者：".$res['inserter']['last_consenter']."様";break;
														}
														$params['push_type']='consent';
														$params['push_idx']=$p['consent_idx'];
														$params['company_mail']=$res['inserter']['company_mail'];
														$params['push_table']=$pushtbl;
														\Batch\Controller\IndexController::send_gcm_notify($params);
												}
												
												// 최종승인자에게 알림 - "휴가취소를 각하하였습니다"
												if($res['last_consenter']['token']!=''){
														$params['token']=$res['last_consenter']['token'];

														switch($res['contents']['consent_type']){
																case"01":case"11":$title_head="勤怠報告";break;
																case"02":$title_head="休暇";break;
																case"03":$title_head="定期券購入";break;
																case"04":$title_head="図書購入";break;
																case"05":$title_head="社員情報修正";break;
														} $title_head.="の";
														$params['title']=$title_head."承認取消を却下しました。";  // "승인 취소를 각하하였습니다"

														switch($res['contents']['consent_type']){
																case "01":case "11":$params['body']="【勤怠情報】".substr($res['contents']['inside_column1'],0,4)."年".intval(substr($res['contents']['inside_column1'],4,2))."月 申請者：".$res['last_consenter']['consenter']."様";break;
																case "02":
																		$htype=''; foreach($holiday_type as $h){
																				if($h['holiday_code']==$res['contents']['inside_column3']){
																						$htype=$h['holiday_name'];
																				}
																		}
																		$params['body']="【休暇申請】".$htype." 申請者：".$res['last_consenter']['consenter']."様";break;
														}
														$params['push_type']='consent';
														$params['push_idx']=$p['consent_idx'];
														$params['company_mail']=$res['last_consenter']['company_mail'];
														$params['push_table']=$pushtbl;
														\Batch\Controller\IndexController::send_gcm_notify($params);
												}

												$vm->result='0';
												$vm->data=$res['contents'];
										}else{
												$vm->result='error';
												$vm->resultcode='CANT EXECUTED';
												$vm->debugdata=$p;
										}
								}
                break;
            case "setConsentMidOK":
                if($p['consent_idx']==''){
                    $vm->result='error';
                    $vm->resultcode='NOT CONSENT IDX';
                    return $vm;
                }
                $res=$tbl->setConsentMidOK($p);
                if($res){
                	if($res['inserter']['token']!=''){
	                	$params['token']=$res['inserter']['token'];

						switch($res['contents']['consent_type']){
							case"01":case"11":$title_head="勤怠報告";break;
							case"02":$title_head="休暇";break;
							case"03":$title_head="定期券購入";break;
							case"04":$title_head="図書購入";break;
							case"05":$title_head="社員情報修正";break;
						} $title_head.="の";
	                	$params['title']=$title_head."最終承認待ちの状態です。";
	                	switch($res['contents']['consent_type']){
	                		case "01":case "11":$params['body']="【勤怠情報】".substr($res['contents']['inside_column1'],0,4)."年".intval(substr($res['contents']['inside_column1'],4,2))."月 中間承認者：".$res['inserter']['mid_consenter']."様　最終承認者：".$res['inserter']['last_consenter']."様";break;
	                		case "02":
	                			$htype=''; foreach($holiday_type as $h){
	                				if($h['holiday_code']==$res['contents']['inside_column3']){
	                					$htype=$h['holiday_name'];
	                				}
	                			}
	                			$params['body']="【休暇申請】".$htype." 中間承認者：".$res['inserter']['mid_consenter']."様　最終承認者：".$res['inserter']['last_consenter']."様";break;
	                	}

	                	$params['push_type']='consent';
	                	$params['push_idx']=$p['consent_idx'];
	                	$params['company_mail']=$res['inserter']['company_mail'];
	                	$params['push_table']=$pushtbl;
	                	\Batch\Controller\IndexController::send_gcm_notify($params);
	                }
                	if($res['last_consenter']['token']!=''){
	                	$params['token']=$res['last_consenter']['token'];

						switch($res['contents']['consent_type']){
							case"01":case"11":$title_head="勤怠報告";break;
							case"02":$title_head="休暇";break;
							case"03":$title_head="定期券購入";break;
							case"04":$title_head="図書購入";break;
							case"05":$title_head="社員情報修正";break;
						} $title_head.="の";
	                	$params['title']=$title_head."承認依頼が届きました。";

	                	switch($res['contents']['consent_type']){
	                		case "01":case "11":$params['body']="【勤怠情報】".substr($res['contents']['inside_column1'],0,4)."年".intval(substr($res['contents']['inside_column1'],4,2))."月 申請者：".$res['last_consenter']['consenter']."様 中間承認者：".$res['last_consenter']['mid_consenter']."様";break;
	                		case "02":
	                			$htype=''; foreach($holiday_type as $h){
	                				if($h['holiday_code']==$res['contents']['inside_column3']){
	                					$htype=$h['holiday_name'];
	                				}
	                			}
	                			$params['body']="【休暇申請】".$htype." 申請者：".$res['last_consenter']['consenter']."様 中間承認者：".$res['last_consenter']['mid_consenter']."様";break;
	                	}
	                	$params['push_type']='consent';
	                	$params['push_idx']=$p['consent_idx'];
	                	$params['company_mail']=$res['last_consenter']['company_mail'];
	                	$params['push_table']=$pushtbl;
	                	\Batch\Controller\IndexController::send_gcm_notify($params);
	                }
	                $vm->result='0';
    	        }else{
    	        	$vm->result='1';
    	        }
                $p['user_id']=$_SESSION['userInfo']['user_email'];
                $res=$tbl->setConsentBadge($p);
                break;
            case "setConsentMidNO":
                if($p['consent_idx']==''){
                    $vm->result='error';
                    $vm->resultcode='NOT CONSENT IDX';
                    return $vm;
                }
                $res=$tbl->setConsentMidNO($p);
                if($res){
                	if($res['inserter']['token']!=''){
	                	$params['token']=$res['inserter']['token'];

						switch($res['contents']['consent_type']){
							case"01":case"11":$title_head="勤怠報告";break;
							case"02":$title_head="休暇";break;
							case"03":$title_head="定期券購入";break;
							case"04":$title_head="図書購入";break;
							case"05":$title_head="社員情報修正";break;
						} $title_head.="の";
	                	$params['title']=$title_head."申請が却下されました。";

	                	switch($res['contents']['consent_type']){
	                		case "01":case "11":$params['body']="【勤怠情報】".substr($res['contents']['inside_column1'],0,4)."年".intval(substr($res['contents']['inside_column1'],4,2))."月 中間承認者：".$res['inserter']['mid_consenter']."様";break;
	                		case "02":
	                			$htype=''; foreach($holiday_type as $h){
	                				if($h['holiday_code']==$res['contents']['inside_column3']){
	                					$htype=$h['holiday_name'];
	                				}
	                			}
	                			$params['body']="【休暇申請】".$htype." 中間承認者：".$res['inserter']['mid_consenter']."様";break;
	                	}
	                	$params['push_type']='consent';
	                	$params['push_idx']=$p['consent_idx'];
	                	$params['company_mail']=$res['inserter']['company_mail'];
	                	$params['push_table']=$pushtbl;
	                	\Batch\Controller\IndexController::send_gcm_notify($params);
	                }

	                $vm->result='0';
    	        }else{
    	        	$vm->result='1';
    	        }
                $p['user_id']=$_SESSION['userInfo']['user_email'];
                $res=$tbl->setConsentBadge($p);
                break;

            case "setConsentLastOK":

                if($p['consent_idx']==''){
                    $vm->result='error';
                    $vm->resultcode='NOT CONSENT IDX';
                    return $vm;
                }
                $res=$tbl->setConsentLastOK($p);
                if($res){
                	if($res['inserter']['token']!=''){
	                	$params['token']=$res['inserter']['token'];

						switch($res['contents']['consent_type']){
							case"01":case"11":$title_head="勤怠報告";break;
							case"02":$title_head="休暇";break;
							case"03":$title_head="定期券購入";break;
							case"04":$title_head="図書購入";break;
							case"05":$title_head="社員情報修正";break;
						} $title_head.="の";
	                	$params['title']=$title_head."申請が承認されました。";

	                	switch($res['contents']['consent_type']){
	                		case "01":case "11":$params['body']="【勤怠情報】".substr($res['contents']['inside_column1'],0,4)."年".intval(substr($res['contents']['inside_column1'],4,2))."月 中間承認者：".$res['inserter']['mid_consenter']."様　最終承認者：".$res['inserter']['last_consenter']."様";break;
	                		case "02":
	                			$htype=''; foreach($holiday_type as $h){
	                				if($h['holiday_code']==$res['contents']['inside_column3']){
	                					$htype=$h['holiday_name'];
	                				}
	                			}
	                			$params['body']="【休暇申請】".$htype." 中間承認者：".$res['inserter']['mid_consenter']."様　最終承認者：".$res['inserter']['last_consenter']."様";break;
	                	}
	                	$params['push_type']='consent';
	                	$params['push_idx']=$p['consent_idx'];
	                	$params['company_mail']=$res['inserter']['company_mail'];
	                	$params['push_table']=$pushtbl;
	                	\Batch\Controller\IndexController::send_gcm_notify($params);
	                }
                	if($res['mid_consenter']['token']!=''){
	                	$params['token']=$res['mid_consenter']['token'];

						switch($res['contents']['consent_type']){
							case"01":case"11":$title_head="勤怠報告";break;
							case"02":$title_head="休暇";break;
							case"03":$title_head="定期券購入";break;
							case"04":$title_head="図書購入";break;
							case"05":$title_head="社員情報修正";break;
						} $title_head.="の";
	                	$params['title']=$title_head."申請が承認されました。";

	                	switch($res['contents']['consent_type']){
	                		case "01":case "11":$params['body']="【勤怠情報】".substr($res['contents']['inside_column1'],0,4)."年".intval(substr($res['contents']['inside_column1'],4,2))."月 申請者：".$res['mid_consenter']['consenter']."様 中間承認者：".$res['mid_consenter']['mid_consenter']."様";break;
	                		case "02":
	                			$htype=''; foreach($holiday_type as $h){
	                				if($h['holiday_code']==$res['contents']['inside_column3']){
	                					$htype=$h['holiday_name'];
	                				}
	                			}
	                			$params['body']="【休暇申請】".$htype." 申請者：".$res['mid_consenter']['consenter']."様 最終承認者：".$res['mid_consenter']['last_consenter']."様";break;
	                	}
	                	$params['push_type']='consent';
	                	$params['push_idx']=$p['consent_idx'];
	                	$params['company_mail']=$res['mid_consenter']['company_mail'];
	                	$params['push_table']=$pushtbl;
	                	\Batch\Controller\IndexController::send_gcm_notify($params);
	                }

	                $vm->result='0';
    	        }else{
    	        	$vm->result='1';
    	        }
                $p['user_id']=$_SESSION['userInfo']['user_email'];
                $res=$tbl->setConsentBadge($p);
                break;

            case "setConsentLastNO":
                if($p['consent_idx']==''){
                    $vm->result='error';
                    $vm->resultcode='NOT CONSENT IDX';
                    return $vm;
                }
                $res=$tbl->setConsentLastNO($p);
                if($res){
                	if($res['inserter']['token']!=''){
	                	$params['token']=$res['inserter']['token'];

						switch($res['contents']['consent_type']){
							case"01":case"11":$title_head="勤怠報告";break;
							case"02":$title_head="休暇";break;
							case"03":$title_head="定期券購入";break;
							case"04":$title_head="図書購入";break;
							case"05":$title_head="社員情報修正";break;
						} $title_head.="の";
	                	$params['title']=$title_head."申請が却下されました。";

	                	switch($res['contents']['consent_type']){
	                		case "01":case "11":$params['body']="【勤怠情報】".substr($res['contents']['inside_column1'],0,4)."年".intval(substr($res['contents']['inside_column1'],4,2))."月 中間承認者：".$res['inserter']['mid_consenter']."様　最終承認者：".$res['inserter']['last_consenter']."様";break;
	                		case "02":
	                			$htype=''; foreach($holiday_type as $h){
	                				if($h['holiday_code']==$res['contents']['inside_column3']){
	                					$htype=$h['holiday_name'];
	                				}
	                			}
	                			$params['body']="【休暇申請】".$htype." 中間承認者：".$res['inserter']['mid_consenter']."様　最終承認者：".$res['inserter']['last_consenter']."様";break;
	                	}
	                	$params['push_type']='consent';
	                	$params['push_idx']=$p['consent_idx'];
	                	$params['company_mail']=$res['inserter']['company_mail'];
	                	$params['push_table']=$pushtbl;
	                	\Batch\Controller\IndexController::send_gcm_notify($params);
	                }
                	if($res['mid_consenter']['token']!=''){
	                	$params['token']=$res['mid_consenter']['token'];

						switch($res['contents']['consent_type']){
							case"01":case"11":$title_head="勤怠報告";break;
							case"02":$title_head="休暇";break;
							case"03":$title_head="定期券購入";break;
							case"04":$title_head="図書購入";break;
							case"05":$title_head="社員情報修正";break;
						} $title_head.="の";
	                	$params['title']=$title_head."申請が却下されました。";

	                	switch($res['contents']['consent_type']){
	                		case "01":case "11":$params['body']="【勤怠情報】".substr($res['contents']['inside_column1'],0,4)."年".intval(substr($res['contents']['inside_column1'],4,2))."月 申請者：".$res['mid_consenter']['consenter']."様 中間承認者：".$res['mid_consenter']['mid_consenter']."様";break;
	                		case "02":
	                			$htype=''; foreach($holiday_type as $h){
	                				if($h['holiday_code']==$res['contents']['inside_column3']){
	                					$htype=$h['holiday_name'];
	                				}
	                			}
	                			$params['body']="【休暇申請】".$htype." 申請者：".$res['mid_consenter']['consenter']."様 中間承認者：".$res['mid_consenter']['last_consenter']."様";break;
	                	}
	                	$params['push_type']='consent';
	                	$params['push_idx']=$p['consent_idx'];
	                	$params['company_mail']=$res['mid_consenter']['company_mail'];
	                	$params['push_table']=$pushtbl;
	                	\Batch\Controller\IndexController::send_gcm_notify($params);
	                }

	                $vm->result='0';
    	        }else{
    	        	$vm->result='1';
    	        }
                $p['user_id']=$_SESSION['userInfo']['user_email'];
                $res=$tbl->setConsentBadge($p);
                break;
            case "setConsentLastCANCEL":
                if($p['consent_idx']==''){
                    $vm->result='error';
                    $vm->resultcode='NOT CONSENT IDX';
                    return $vm;
                }
                $res=$tbl->setConsentLastCANCEL($p);
                if($res){
                	if($res['inserter']['token']!=''){
	                	$params['token']=$res['inserter']['token'];

						switch($res['contents']['consent_type']){
							case"01":case"11":$title_head="勤怠報告";break;
							case"02":$title_head="休暇";break;
							case"03":$title_head="定期券購入";break;
							case"04":$title_head="図書購入";break;
							case"05":$title_head="社員情報修正";break;
						} $title_head.="の";
	                	$params['title']=$title_head."承認が取消されました。";

	                	switch($res['contents']['consent_type']){
	                		case "01":case "11":$params['body']="【勤怠情報】".substr($res['contents']['inside_column1'],0,4)."年".intval(substr($res['contents']['inside_column1'],4,2))."月 中間承認者：".$res['inserter']['mid_consenter']."様　最終承認者：".$res['inserter']['last_consenter']."様";break;
	                		case "02":
	                			$htype=''; foreach($holiday_type as $h){
	                				if($h['holiday_code']==$res['contents']['inside_column3']){
	                					$htype=$h['holiday_name'];
	                				}
	                			}
	                			$params['body']="【休暇申請】".$htype." 中間承認者：".$res['inserter']['mid_consenter']."様　最終承認者：".$res['inserter']['last_consenter']."様";break;
	                	}
	                	$params['push_type']='consent';
	                	$params['push_idx']=$p['consent_idx'];
	                	$params['company_mail']=$res['inserter']['company_mail'];
	                	$params['push_table']=$pushtbl;
	                	\Batch\Controller\IndexController::send_gcm_notify($params);
	                }
                	if($res['mid_consenter']['token']!=''){
	                	$params['token']=$res['mid_consenter']['token'];

						switch($res['contents']['consent_type']){
							case"01":case"11":$title_head="勤怠報告";break;
							case"02":$title_head="休暇";break;
							case"03":$title_head="定期券購入";break;
							case"04":$title_head="図書購入";break;
							case"05":$title_head="社員情報修正";break;
						} $title_head.="の";
	                	$params['title']=$title_head."承認が取消されました。";

	                	switch($res['contents']['consent_type']){
	                		case "01":case "11":$params['body']="【勤怠情報】".substr($res['contents']['inside_column1'],0,4)."年".intval(substr($res['contents']['inside_column1'],4,2))."月 申請者：".$res['mid_consenter']['consenter']."様 中間承認者：".$res['mid_consenter']['mid_consenter']."様";break;
	                		case "02":
	                			$htype=''; foreach($holiday_type as $h){
	                				if($h['holiday_code']==$res['contents']['inside_column3']){
	                					$htype=$h['holiday_name'];
	                				}
	                			}
	                			$params['body']="【休暇申請】".$htype." 申請者：".$res['mid_consenter']['consenter']."様 中間承認者：".$res['mid_consenter']['last_consenter']."様";break;
	                	}
	                	$params['push_type']='consent';
	                	$params['push_idx']=$p['consent_idx'];
	                	$params['company_mail']=$res['mid_consenter']['company_mail'];
	                	$params['push_table']=$pushtbl;
	                	\Batch\Controller\IndexController::send_gcm_notify($params);
	                }

	                $vm->result='0';
    	        }else{
    	        	$vm->result='1';
    	        }
                $p['user_id']=$_SESSION['userInfo']['user_email'];
                $res=$tbl->setConsentBadge($p);
                break;

						case "setConsentCancelConfirmOK":
								if($p['consent_idx']==''){
										$vm->result='error';
										$vm->resultcode='NOT CONSENT IDX';
										return $vm;
								}
								$res=$tbl->setConsentCancelConfirmOK($p);
								if($res){
										// 신청자에게 알림 - "승인 취소가 완료되었습니다"
										if($res['inserter']['token']!=''){
												$params['token']=$res['inserter']['token'];

												switch($res['contents']['consent_type']){
														case"01":case"11":$title_head="勤怠報告";break;
														case"02":$title_head="休暇";break;
														case"03":$title_head="定期券購入";break;
														case"04":$title_head="図書購入";break;
														case"05":$title_head="社員情報修正";break;
												} $title_head.="の";
												$params['title']=$title_head."承認取消が完了されました。";  // "승인 취소가 완료되었습니다"

												switch($res['contents']['consent_type']){
														case "01":case "11":$params['body']="【勤怠情報】".substr($res['contents']['inside_column1'],0,4)."年".intval(substr($res['contents']['inside_column1'],4,2))."月 中間承認者：".$res['inserter']['mid_consenter']."様　最終承認者：".$res['inserter']['last_consenter']."様";break;
														case "02":
																$htype=''; foreach($holiday_type as $h){
																		if($h['holiday_code']==$res['contents']['inside_column3']){
																				$htype=$h['holiday_name'];
																		}
																}
																$params['body']="【休暇申請】".$htype." 中間承認者：".$res['inserter']['mid_consenter']."様　最終承認者：".$res['inserter']['last_consenter']."様";break;
												}
												$params['push_type']='consent';
												$params['push_idx']=$p['consent_idx'];
												$params['company_mail']=$res['inserter']['company_mail'];
												$params['push_table']=$pushtbl;
												\Batch\Controller\IndexController::send_gcm_notify($params);
										}
										
										// 최종승인자에게 알림 - "승인 취소가 완료되었습니다" (중간승인자는 제외)
										if($res['last_consenter']['token']!=''){
												$params['token']=$res['last_consenter']['token'];

												switch($res['contents']['consent_type']){
														case"01":case"11":$title_head="勤怠報告";break;
														case"02":$title_head="休暇";break;
														case"03":$title_head="定期券購入";break;
														case"04":$title_head="図書購入";break;
														case"05":$title_head="社員情報修正";break;
												} $title_head.="の";
												$params['title']=$title_head."承認取消が完了されました。";  // "승인 취소가 완료되었습니다"

												switch($res['contents']['consent_type']){
														case "01":case "11":$params['body']="【勤怠情報】".substr($res['contents']['inside_column1'],0,4)."年".intval(substr($res['contents']['inside_column1'],4,2))."月 申請者：".$res['last_consenter']['consenter']."様";break;
														case "02":
																$htype=''; foreach($holiday_type as $h){
																		if($h['holiday_code']==$res['contents']['inside_column3']){
																				$htype=$h['holiday_name'];
																		}
																}
																$params['body']="【休暇申請】".$htype." 申請者：".$res['last_consenter']['consenter']."様";break;
												}
												$params['push_type']='consent';
												$params['push_idx']=$p['consent_idx'];
												$params['company_mail']=$res['last_consenter']['company_mail'];
												$params['push_table']=$pushtbl;
												\Batch\Controller\IndexController::send_gcm_notify($params);
										}

										$vm->result='0';
										$vm->data=$res['contents'];
								}else{
										$vm->result='error';
										$vm->resultcode='CANT EXECUTED';
										$vm->debugdata=$p;
								}
								
								// 배지 업데이트 추가
								$p['user_id']=$_SESSION['userInfo']['user_email'];
								$res=$tbl->setConsentBadge($p);
								break;
						case "setConsentCancelConfirmNO":
								if($p['consent_idx']==''){
										$vm->result='error';
										$vm->resultcode='NOT CONSENT IDX';
										return $vm;
								}
								$res=$tbl->setConsentCancelConfirmNO($p);
								if($res){
										// 신청자에게 알림 - "승인 취소가 각하되었습니다"
										if($res['inserter']['token']!=''){
												$params['token']=$res['inserter']['token'];

												switch($res['contents']['consent_type']){
														case"01":case"11":$title_head="勤怠報告";break;
														case"02":$title_head="休暇";break;
														case"03":$title_head="定期券購入";break;
														case"04":$title_head="図書購入";break;
														case"05":$title_head="社員情報修正";break;
												} $title_head.="の";
												$params['title']=$title_head."承認取消が却下されました。";  // "승인 취소가 각하되었습니다"

												switch($res['contents']['consent_type']){
														case "01":case "11":$params['body']="【勤怠情報】".substr($res['contents']['inside_column1'],0,4)."年".intval(substr($res['contents']['inside_column1'],4,2))."月 中間承認者：".$res['inserter']['mid_consenter']."様　最終承認者：".$res['inserter']['last_consenter']."様";break;
														case "02":
																$htype=''; foreach($holiday_type as $h){
																		if($h['holiday_code']==$res['contents']['inside_column3']){
																				$htype=$h['holiday_name'];
																		}
																}
																$params['body']="【休暇申請】".$htype." 中間승인자：".$res['inserter']['mid_consenter']."様　최종승인자：".$res['inserter']['last_consenter']."様";break;
												}
												$params['push_type']='consent';
												$params['push_idx']=$p['consent_idx'];
												$params['company_mail']=$res['inserter']['company_mail'];
												$params['push_table']=$pushtbl;
												\Batch\Controller\IndexController::send_gcm_notify($params);
										}
										
										// 최종승인자에게 알림 - "승인 취소를 각하하였습니다"
										if($res['last_consenter']['token']!=''){
												$params['token']=$res['last_consenter']['token'];

												switch($res['contents']['consent_type']){
														case"01":case"11":$title_head="勤怠報告";break;
														case"02":$title_head="休暇";break;
														case"03":$title_head="定期券購入";break;
														case"04":$title_head="図書購入";break;
														case"05":$title_head="社員情報修正";break;
												} $title_head.="の";
												$params['title']=$title_head."承認取消を却下しました。";  // "승인 취소를 각하하였습니다"

												switch($res['contents']['consent_type']){
														case "01":case "11":$params['body']="【勤怠情報】".substr($res['contents']['inside_column1'],0,4)."年".intval(substr($res['contents']['inside_column1'],4,2))."月 申請者：".$res['last_consenter']['consenter']."様";break;
														case "02":
																$htype=''; foreach($holiday_type as $h){
																		if($h['holiday_code']==$res['contents']['inside_column3']){
																				$htype=$h['holiday_name'];
																		}
																}
																$params['body']="【休暇申請】".$htype." 申請者：".$res['last_consenter']['consenter']."様";break;
												}
												$params['push_type']='consent';
												$params['push_idx']=$p['consent_idx'];
												$params['company_mail']=$res['last_consenter']['company_mail'];
												$params['push_table']=$pushtbl;
												\Batch\Controller\IndexController::send_gcm_notify($params);
										}

										$vm->result='0';
										$vm->data=$res['contents'];
								}else{
										$vm->result='error';
										$vm->resultcode='CANT EXECUTED';
										$vm->debugdata=$p;
								}
								
								// 배지 업데이트 추가
								$p['user_id']=$_SESSION['userInfo']['user_email'];
								$res=$tbl->setConsentBadge($p);
								break;
        }
        return $vm;
    }




	/* system / many / detail */
	public function detailAction()
	{
		$realaction=explode("/",$_SERVER['REQUEST_URI']);
		for($i=0;$i<sizeof($realaction);$i++){
			if($realaction[$i]=='system'){
				$R_action=$realaction[$i+1];
			}
		}
		$vm=$this->forward()->dispatch('Common\Controller\Service', array(
		    'action' => $R_action.'detail',
		    'params' => array(
		        'id' => $id
		    )
		));
		return $vm;
	}

	// 250313 データ復号化コード

	public function decryptData($encryptedData, $key) {
		$cipher = "AES-256-CBC";
		
		if (!preg_match('/^[a-zA-Z0-9\/\r\n+]*={0,2}$/', $encryptedData)) {
			return $encryptedData; 
		}
	
		$data = base64_decode($encryptedData);
		if ($data === false) {
			return $encryptedData; 
		}
	
		$iv_length = openssl_cipher_iv_length($cipher);
		
		if (strlen($data) < $iv_length) {
			return $encryptedData;
		}
	
		$iv = substr($data, 0, $iv_length);
		$encrypted = substr($data, $iv_length);
	
		$decrypted = openssl_decrypt($encrypted, $cipher, $key, 0, $iv);
	
		return $decrypted !== false ? $decrypted : $encryptedData;
	}

	public function consentdetailAction(){
		$this->loginCheck();
		
		$param['config'] = $this->getConfig();
		$encryptionKey = $param['config']['encryptionKey'];
		$tbl=$this->getServiceLocator()->get('CommonTable');
		$deftbl=$this->getServiceLocator()->get('DefaultTable');
		$atttbl=$this->getServiceLocator()->get('AttendanceTable');
		$config=$this->getServiceLocator()->get('config');
		$q=$this->params()->fromQuery();

		$translate = $this->getServiceLocator()->get('viewhelpermanager')->get('translate');
		$metaInfo=array();
		$this->layout()->setVariables($metaInfo);
		$this->layout()->pagename='main';

		$vm=new ViewModel();
		$vm->config=$config;
		$vm->myinfo=$myinfo;
		$vm->encryptionKey =$encryptionKey;
		$qq=[];
		foreach($q as $qk=> $qv){
			$qv=strip_tags(stripslashes(str_replace("'","`",$qv)));
			$qq[$qk]=$qv;
		}
		$vm->q=$qq;
		$vm->consent_idx=$vm->q['consent_idx'];
		$vm->range=$config['FORM_DATA']['SYSTEM_ACCESS_RANGE'];
		$vm->data=$tbl->getConsentinfo($vm->q['consent_idx']);
		$vm->consenter=$tbl->getConsenterIdx($vm->q);
		$vm->holiday_type=$tbl->getHolidayType();

		if($vm->data['consent_type']=='02'){
			$pe['start_date']=$vm->data['inside_column1'];
			$pe['end_date']=$vm->data['inside_column2'];
			$peres=$tbl->calcAttandanceHolidays($pe);
			$vm->data_holiday_days=$peres;
		}


		$vars=array('config'=>$config,'myinfo'=>$myinfo);
		$vm->setTemplate("common/system/consentdetail.phtml");
		$this->layout()->setVariables($vars);

		return $vm;
	}

	public function passconsentdetailAction(){
		$this->loginCheck();

		$tbl=$this->getServiceLocator()->get('CommonTable');
		$deftbl=$this->getServiceLocator()->get('DefaultTable');
		$atttbl=$this->getServiceLocator()->get('AttendanceTable');
		$config=$this->getServiceLocator()->get('config');
		$q=$this->params()->fromQuery();

		$translate = $this->getServiceLocator()->get('viewhelpermanager')->get('translate');
		$metaInfo=array();
		$this->layout()->setVariables($metaInfo);
		$this->layout()->pagename='main';

		$vm=new ViewModel();
		$vm->config=$config;
		$vm->myinfo=$myinfo;
		$qq=[];
		foreach($q as $qk=> $qv){
			$qv=strip_tags(stripslashes(str_replace("'","`",$qv)));
			$qq[$qk]=$qv;
		}
		$vm->q=$qq;
		$vm->consent_idx=$vm->q['consent_idx'];
		$vm->range=$config['FORM_DATA']['SYSTEM_ACCESS_RANGE'];
		$vm->data=$tbl->getConsentinfo($vm->q['consent_idx']);
        $vm->consenter=$tbl->getConsenterIdx($vm->q);
        $vm->holiday_type=$tbl->getHolidayType();


		if($vm->data['consent_type']=='02'){
			$pe['start_date']=$vm->data['inside_column1'];
			$pe['end_date']=$vm->data['inside_column2'];
		    $peres=$tbl->calcAttandanceHolidays($pe);
		    $vm->data_holiday_days=$peres;
		}

		$mastertbl=$this->getServiceLocator()->get('MasterTable');
		$mq['idx']='1';
		$vm->paymentconsenter = $mastertbl->getPaymentmanagerInfo($mq);

		$vars=array('config'=>$config,'myinfo'=>$myinfo);
		$vm->setTemplate("common/system/passconsentdetail.phtml");
		$this->layout()->setVariables($vars);

		return $vm;
	}


	public function yasumiconsentdetailAction(){
		$this->loginCheck();

		$tbl=$this->getServiceLocator()->get('CommonTable');
		$deftbl=$this->getServiceLocator()->get('DefaultTable');
		$atttbl=$this->getServiceLocator()->get('AttendanceTable');
		$config=$this->getServiceLocator()->get('config');
		$q=$this->params()->fromQuery();

		$translate = $this->getServiceLocator()->get('viewhelpermanager')->get('translate');
		$metaInfo=array();
		$this->layout()->setVariables($metaInfo);
		$this->layout()->pagename='main';

		$vm=new ViewModel();
		$vm->config=$config;
		$vm->myinfo=$myinfo;
		$qq=[];
		foreach($q as $qk=> $qv){
			$qv=strip_tags(stripslashes(str_replace("'","`",$qv)));
			$qq[$qk]=$qv;
		}
		$vm->q=$qq;
		$vm->consent_idx=$vm->q['consent_idx'];
		$vm->range=$config['FORM_DATA']['SYSTEM_ACCESS_RANGE'];
		$vm->data=$tbl->getConsentinfo($vm->q['consent_idx']);
        $vm->consenter=$tbl->getConsenterIdx($vm->q);
        $vm->holiday_type=$tbl->getHolidayType();


		if($vm->data['consent_type']=='03'){
			$pe['start_date']=$vm->data['inside_column1'];
			$pe['end_date']=$vm->data['inside_column2'];
		    $peres=$tbl->calcAttandanceHolidays($pe);
		    $vm->data_holiday_days=$peres;
		}

		$mastertbl=$this->getServiceLocator()->get('MasterTable');
		$mq['idx']='1';
		$vm->paymentconsenter = $mastertbl->getPaymentmanagerInfo($mq);

		$vars=array('config'=>$config,'myinfo'=>$myinfo);
		$vm->setTemplate("common/system/yasumiconsentdetail.phtml");
		$this->layout()->setVariables($vars);

		return $vm;
	}

















	public function testAction(){

	}
	public function testwriteAction(){

	}
	public function testviewAction(){

	}















	public function usercopyAction(){
		$tbl=$this->getServiceLocator()->get('CommonTable');
		$params['company_mail']=$this->params()->fromPost("company_mail");
		$params['new_mail']=$this->params()->fromPost("new_mail");
		$params['password']=$this->params()->fromPost("password");
		$tbl->usercopyFunc($params);
		exit;
		return true;
	}


	public function userdeleteAction(){
		$tbl=$this->getServiceLocator()->get('CommonTable');
		$params['company_mail']=$this->params()->fromPost("company_mail");
		$params['employee_idx']=$this->params()->fromPost("employee_idx");
		$tbl->userdeleteFunc($params);
		exit;
		return true;
	}


}
