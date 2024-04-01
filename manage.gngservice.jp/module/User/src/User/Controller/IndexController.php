<?php
namespace User\Controller;

use Zend\Mvc\Controller\Plugin\Layout;
use Zend\Mvc\Controller\AbstractActionController;
use User\Model;
use Zend\Mvc\MvcEvent;
use Zend\View\Model\ViewModel;
use Zend\View\Model\JsonModel;

use Zend\Mail;
use Zend\Mime\Message as MimeMessage;
use Zend\Mime\Part as MimePart;
use Zend\Mail\Transport\Smtp as SmtpTransport;
use Zend\Mail\Transport\SmtpOptions;


use Zend\Session\Container;

use DOMPDFModule\View\Model\PdfModel;


class IndexController extends AbstractActionController
{
	public function loginCheck(){
		if($_SESSION['adminInfo']['user_email']==''){
			$this->redirect()->toUrl("/user/loginstart?rurl=".$_SERVER['REQUEST_URI']);
		}
	}

    public function myinfoAction(){
        $vm=new ViewModel();
        $p=$this->params()->fromPost();
        $q=$this->params()->fromQuery();
        $vm->setTemplate("error/construction");
        return $vm;
    }

	public function logoutAction(){
		$config=$this->getServiceLocator()->get('config');
		$this->layout()->setVariables(array('config'=>$config));
		$tbl=$this->getServiceLocator()->get('DefaultTable');
		$vModel=new ViewModel();
		if($tbl->logoutUser()){
			$_SESSION['user_email']='';
			$_SESSION['user_idx']='';
			$_SESSION['past_login_date']='';
			$_SESSION['user_nickname']='';
	        $session = new Container('adminInfo');
	        $session->offsetSet("user_email",'');
	        $session->offsetSet("user_idx",'');
	        $session->offsetSet("user_nickname",'');
		}
		$translate = $this->getServiceLocator()->get('viewhelpermanager')->get('translate');
		$metaInfo=array(
			"title"=>$translate("Logout")." - ".$translate("Smart English"),
			"description"=>$translate(""),
			"keywords"=>$translate("Logout").",".$translate("Smart English")
		);
		// コントローラ修正
		// 作成：丁錫圓
		// 作成日：2024/02/13
		// 修正前：
		// $this->layout()->setVariables($metaInfo);
		// 修正後：
		$this->layout("layout/logoutlayout");
		// ここまで

		return $vModel;
	}


	public function signinstartAction(){

	}


	public function signinapiAction(){
		$config=$this->getServiceLocator()->get('config');
		$p=$this->params()->fromPost();

		$mail_title=$config['MSG']['LIST0001'];
		$mailform=$config['MSG']['MSG0001'];
		$vm=new JsonModel();
		$params=array(
			'mail_code'=>$mail_code,
			'email'=>$p['email'],
			'title'=>$mail_title,
			'fromemail'=>$config['support_email'],
			'fromname'=>$config['support_email_name'],
			'userinfo'=>$ret,
		);


		$params['NINNSHOU_CODE']=\User\Controller\IndexController::generateRandomString(5,'int');
		$tbl=$this->getServiceLocator()->get('DefaultTable');


		$params['PASSWORD']=$Temp_PW;
		$params['password']=$Temp_PW;
		$params['skin_template']=$mailform;

		if(\User\Controller\IndexController::sendEmailTEXT($params)){
			if($tbl->saveSigninCode($p['email'],$params['NINNSHOU_CODE'])){
				$vm->result='success';
			}else{
				$vm->result='false';
			}
		}else{
			$vm->result='false';
		}
		return $vm;
	}


	public function loginstartAction(){
		$config=$this->getServiceLocator()->get('config');
		$this->layout()->setVariables(array('config'=>$config));
		$tbl=$this->getServiceLocator()->get('DefaultTable');
		$vModel=new ViewModel();

		/* 비 로그인시 */
		if($_SESSION['userInfo']['user_email']==''){

			/* 로그인 시도 등의 이메일이 전송되었을 경우 */
			if($this->params()->fromPost('user_email')!=''){
				/* 비밀번호 변경일 경우 */
				if($this->params()->fromPost('user_password_re')!=''){
					$cngpw=$tbl->changePassword($this->params()->fromPost());
					if($cngpw=='not_newer'){
						$ret=$config['MSG']['ERR00005'];
						$vModel->errmsg=($ret);
						$vModel->setTemplate("user/index/login_locked.phtml");
					}else{
						$ret=$tbl->loginUser($this->params()->fromPost());
						switch($ret){
							case "ok":
								if($this->params()->fromQuery("rurl")!=''){
									$rurl=$this->params()->fromQuery("rurl");
								}

								if($this->params()->fromPost("rurl")!=''){
									$rurl=$this->params()->fromPost("rurl");
								}

								if($rurl!=''){
									$rurl=str_replace("andands;","&",str_replace("andquestion;","?",str_replace("andcolon;",":",str_replace("andslash;","/",$rurl))));
									$this->redirect()->toUrl($rurl);
								}else{
									$this->redirect()->toUrl("/");
								}
							break;
						}
					}
				/* 로그인일 경우 */
				}else{
					$ret=$tbl->loginUser($this->params()->fromPost());
					switch($ret){
						case "ok":
							if($this->params()->fromQuery("rurl")!=''){
								$rurl=$this->params()->fromQuery("rurl");
							}

							if($this->params()->fromPost("rurl")!=''){
								$rurl=$this->params()->fromPost("rurl");
							}

							if($rurl!=''){
								$rurl=str_replace("andands;","&",str_replace("andquestion;","?",str_replace("andcolon;",":",str_replace("andslash;","/",$rurl))));
								$this->redirect()->toUrl($rurl);
							}else{
								$this->redirect()->toUrl("/");
							}
						break;
						case "not_permission":
							$ret=$config['MSG']['ERR00001'];
							$vModel->errmsg=("管理者権限がありません。");
						break;
						case "deleted":
							$ret=$config['MSG']['ERR00001'];
							$vModel->errmsg=($ret);
						break;
						case "locked":
							$ret=$config['MSG']['ERR00003'];
							$vModel->errmsg=($ret);
							$vModel->setTemplate("user/index/login_locked.phtml");
						break;
						case "locked_now":
							$ret=$config['MSG']['ERR00003'];
							$vModel->errmsg=($ret);
							$vModel->setTemplate("user/index/login_locked.phtml");
			                \Custom\Session\UserFunc::LogRecorder(['log_level'=>"2","log_info"=>"ログイン3回失敗、パスワードのロック","log_user"=>$this->params()->fromPost('user_email')]);

						break;
						case "change_password":
							$ret=$config['MSG']['ERR00004'];
							$vModel->errmsg=($ret);
							$vModel->company_mail=$this->params()->fromPost('user_email');
							$vModel->setTemplate("user/index/login_new_password.phtml");
						break;
						case "not_id":
							$ret=$config['MSG']['ERR00001'];
							$vModel->errmsg=($ret);
						break;
						case "not_pw":
							$ret=$config['MSG']['ERR00002'];
							$vModel->errmsg=($ret);
						break;
					}
					$vModel->errmsgcode=$ret;
				}
			}else{
				if($_SESSION['adminInfo']['user_email']!=''){
					$this->redirect()->toUrl($_SERVER['HTTP_REFERER']);
				}
			}



		}else{
			$this->redirect()->toUrl("/");
		}

		$vModel->rurl=$this->params()->fromQuery("rurl");
		if($this->params()->fromPost("rurl")!=''){
			$vModel->rurl=$this->params()->fromPost("rurl");
		}

		$vModel->config=$config;
		$this->layout("layout/loginlayout");

		return $vModel;
	}




	private function generateRandomString($num,$type='all'){
		if($type=='all'){
			$characters = "0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ";
		}else if($type=='eng'){
			$characters = "ABCDEFGHIJKLMNOPQRSTUVWXYZ";
		}else if($type=='int'){
			$characters = "012345678901234567890123456789";
		}
		$randstring = '';
		for ($i = 0; $i < $num; $i++) {
			$randstring.=$characters[rand(0, strlen($characters))];
		}
		return $randstring;
	}




	public function sendEmailTEXT($params,$fake=''){
		$config=$this->getServiceLocator()->get('config');
		$this->layout()->setVariables(array('config'=>$config));
		$skin=$params['skin_template'];
		foreach($params as $key => $val){
			$skin=str_replace("{{".$key."}}",$val,$skin);
		}



		if(strstr($params['email'],".ne.jp")){
			mb_internal_encoding ("ISO-2022-JP"); 
			$content = $skin;
			$bodyPart = new \Zend\Mime\Message();
			$bodyMessage    = new \Zend\Mime\Part(mb_convert_encoding('', 'ISO-2022-JP'));
			$bodyMessage->type = "text/plain";
			$bodyMessage->type='text';
			$bodyMessage->charset='ISO-2022-JP';
			$bodyMessage->encoding='7bit';

			$body = new MimeMessage();
			$eNpart = new \Zend\Mime\Part(mb_convert_encoding($content, 'ISO-2022-JP'));
			$eNpart->type='text/plain';
			$eNpart->charset='ISO-2022-JP';
			$eNpart->encoding='7bit';
			$body->setParts(array($bodyMessage,$eNpart));
			ini_set('SMTP','localhost');
			ini_set('smtp_port',25);

			if($params['fromemail']==''){
				$params['fromemail']='support@kr21.jp';
			}
			if($params['fromname']==''){
				$params['fromname']='Smart-English';
			}

			$mail = new \Zend\Mail\Message();
			$mail->setBody($body);
			$mail->setFrom($params['fromemail'],$params['fromname']);
			$mail->setTo($params['email'],'');
			$mail->setSubject($params['title']);
//			$mail->setSubject(mb_encode_mimeheader($params['title'], 'ISO-2022-JP'));

		}else{
			mb_internal_encoding ("ISO-2022-JP"); 
			$content = $skin;
			$bodyPart = new \Zend\Mime\Message();
			$bodyMessage    = new \Zend\Mime\Part($content);
			$bodyMessage->type='text/plain';
			$bodyMessage->charset='ISO-2022-JP';
			$bodyMessage->encoding='7bit';
			$body = new MimeMessage();
			$body->setParts(array($bodyMessage));


			ini_set('SMTP','localhost');
			ini_set('smtp_port',25);

			if($params['fromemail']==''){
				$params['fromemail']='support@kr21.jp';
			}
			if($params['fromname']==''){
				$params['fromname']='Smart-English';
			}

			$mail = new \Zend\Mail\Message();
			$mail->setBody($body);
			$mail->setFrom($params['fromemail'],$params['fromname']);
			$mail->setTo($params['email'],'');
			$mail->setSubject($params['title']);
//			$mail->setSubject(mb_encode_mimeheader($params['title'], 'ISO-2022-JP'));
//			$mail->setEncoding('ISO-2022-JP');
		}


//		$transport = new \Zend\Mail\Transport\Sendmail();
		if($fake!='fake'){
			$transport = new SmtpTransport();
			$options   = new SmtpOptions(array(
			    'name'              => 'localhost',
			    'host'              => '127.0.0.1',
			));
			$transport->setOptions($options);
			$transport->send($mail);
		}

		$tbl=$this->getServiceLocator()->get('DefaultTable');
		$params['skin_template']=$skin;
//		$tbl->saveSendedMail($params,$transport);

		$ret['transport']=$transport;
		$ret['code']=$code;
		return $ret;
	}



    public function sortArrayByKey( $array, $sortKey, $sortType = SORT_ASC ) {
        $tmpArray = array();
        foreach ( $array as $key => $row ) {
            $tmpArray[$key] = $row[$sortKey];
        }
        array_multisort( $tmpArray, $sortType, $array );
        unset( $tmpArray );
        return $array;
    }

}