<?php
namespace Common\Controller;

use Zend\Mvc\Controller\AbstractActionController;
use Zend\View\Model\ViewModel;
use Zend\View\Model\JsonModel;
use Zend\Session\Container;

class IndexController extends AbstractActionController
{

	public function loginCheck(){
		if($_SESSION['adminInfo']['user_idx']==''){
			$this->redirect()->toUrl("/user/loginstart?rurl=".$_SERVER['REQUEST_URI']);
		}
	}


	public function applicationAction(){
		$tbl=$this->getServiceLocator()->get('CommonTable');
		$deftbl=$this->getServiceLocator()->get('DefaultTable');
		$config=$this->getServiceLocator()->get('config');

		$q=$this->params()->fromQuery();
		$p=$this->params()->fromPost();

		$translate = $this->getServiceLocator()->get('viewhelpermanager')->get('translate');
		$metaInfo=array(
			"title"=>$translate("GOMS"),
			"description"=>$translate("GOMS"),
			"keywords"=>$translate("GOMS")
		);
		$this->layout()->setVariables($metaInfo);
		$this->layout('layout/goms');
		$vm=new ViewModel();
		if($p['userpw']!=''){

			$data=$tbl->getApplicationInfo($q['idx'],$p['userpw']);
			if($data){
				if(strtotime($data['expirydate'])<strtotime(date("Y-m-d"))){
					$result="error";
					$result_code='EXPIRED';
				}else{
					$result='success';

					header("Location: /application/applicationfiledownload?securitycode=".$data['idx']."2x9a5ew".md5($p['userpw']));
					exit;

					$vm->data=$data;
					$vm->pw=$p['userpw'];
				}
			}else{
				$result='error';
				$result_code='WRONG_PASSWORD';
			}
		}
		$vm->result=$result;
		$vm->result_code=$result_code;
		if($result!=''){
			if($result=='error'){
				switch($result_code){
					case "EXPIRED": $txt="有効期間が満了されました。\\nもう一度申請してください。";break;
					case "WRONG_PASSWORD": $txt="認証パスワードが間違いました。\\nもう一度入力してください。";break;
				}
	            header("Content-Type: text/html; charset=UTF-8");
	            echo "<script type='text/javascript'>alert('".$txt."');history.go(-1);</script>";
	            exit;
			}
		}
		$vm->setTemplate("application/login");
		return $vm;
	}



	public function applicationfiledownloadAction(){
		$tbl=$this->getServiceLocator()->get('CommonTable');
		$deftbl=$this->getServiceLocator()->get('DefaultTable');
		$config=$this->getServiceLocator()->get('config');

		$q=$this->params()->fromQuery();
		$p=$this->params()->fromPost();

		$ae=explode("2x9a5ew",$q['securitycode']);
		$data=$tbl->getApplicationInfo($ae[0],null,$ae[1]);

		if($data){
			if(strtotime($data['expirydate'])<strtotime(date("Y-m-d"))){
				$result="error";
				$result_code='EXPIRED ('.date("Y-m-d",strtotime($data['expirydate'])).'まで)';
			}else{
				$file = $_SERVER['DOCUMENT_ROOT'].'/../../manage.gngservice.jp/data/application/'.$data['filename'];
				if(is_file($file)){
					$file_name = mb_convert_encoding($file_name, "SJIS-win","UTF-8");
					header("Content-Disposition: attachment; filename=".'"'.$data['filename'].'"');
					readfile($file);

					$tbl->setApplicationDownloadDate($ae[0]);
					exit;
				}else{
					$result="error";
					$result_code='FILE_NOT_EXISTS (業務局に連絡お願いします。)';
				}
			}
		}else{
			$result='error';
			$result_code='WRONG_PASSWORD:認証コードを正しく入力してください。';
		}
		echo $result.":".$result_code;
		exit;
	}







	public function indexAction()
	{
		$tbl=$this->getServiceLocator()->get('CommonTable');
		$deftbl=$this->getServiceLocator()->get('DefaultTable');
		$config=$this->getServiceLocator()->get('config');
		
		$q=$this->params()->fromQuery();
		$p=$this->params()->fromPost();

		$translate = $this->getServiceLocator()->get('viewhelpermanager')->get('translate');
		$metaInfo=array(
			"title"=>$translate("GOMS"),
			"description"=>$translate("GOMS"),
			"keywords"=>$translate("GOMS")
		);
		$this->layout()->setVariables($metaInfo);
		$this->layout('layout/goms');
		$vm=new ViewModel();
		if($q['userid']!=''){

	        // $bcrypt = new Bcrypt();
	        // if ($bcrypt->verify($posts['user_password'], $ud['user_pw'])) {

	            $session = new Container('ankenInfo');
	            $session->offsetSet('userid',$q['userid']);
	        // }else{
	        //     return "メールまたはパスワードが一致しないか、存在しません。";
	        // }

		}

		if($q['act']=='logout'){
            $session = new Container('ankenInfo');
            $session->offsetSet('userid','');

		}

		return $vm;
	}


	public function caseAction()
	{
		$tbl=$this->getServiceLocator()->get('CommonTable');
		$deftbl=$this->getServiceLocator()->get('DefaultTable');
		$config=$this->getServiceLocator()->get('config');
		
		$q=$this->params()->fromQuery();
		$p=$this->params()->fromPost();

		$translate = $this->getServiceLocator()->get('viewhelpermanager')->get('translate');
		$metaInfo=array(
			"title"=>$translate("GOMS"),
			"description"=>$translate("GOMS"),
			"keywords"=>$translate("GOMS")
		);
		$this->layout()->setVariables($metaInfo);
		$this->layout('layout/goms');



		return $vm;
	}





























	public function viewAction()
	{
		$tbl=$this->getServiceLocator()->get('CommonTable');
		$deftbl=$this->getServiceLocator()->get('DefaultTable');
		$config=$this->getServiceLocator()->get('config');
		
		$translate = $this->getServiceLocator()->get('viewhelpermanager')->get('translate');
		$metaInfo=array(
			"title"=>$translate("Smart English"),
			"description"=>$translate("Smart English Service"),
			"keywords"=>$translate("Training,Smart English,English")
		);
		$this->layout()->setVariables($metaInfo);
		if($_SESSION['adminInfo']['user_idx']!=''){
			$myinfo=$deftbl->getuserinfo()->current();
		}else{
			$myinfo='';
		}
		$vars=array('config'=>$config,'myinfo'=>$myinfo);
		$this->layout()->setVariables($vars);
		return new ViewModel($vars);
	}



	public function imghostAction(){
		if($this->params()->fromRoute("temp_file")!=''){
			$fname= $this->params()->fromRoute("temp_file");
			$file=$_SERVER['DOCUMENT_ROOT'].'/../data/upload_temp/'.$fname;
			if(is_file($file)){
				$ifCheck=getimagesize($file);
				header('Content-type:'.$ifCheck['mime']);
				readfile($file);
				exit;
			}
		}
		if($this->params()->fromRoute("img_no")!=''){
			$img_no= $this->params()->fromRoute("img_no");
			$tbl=$this->getServiceLocator()->get('CommonTable');
			$imgInfo=$tbl->getImageInfo($img_no);
			$dir=date("Y/m/d",strtotime($imgInfo['wdate']));
			if($this->params()->fromRoute("subaction")=='thumb'){
				$thumbs="_thumb";
			}else{
				$thumbs='';
			}
			$file=$_SERVER['DOCUMENT_ROOT'].'/../data/upload/'.$dir."/".$img_no.$thumbs;
			if(is_file($file)){
				$ifCheck=getimagesize($file);
				header('Content-type:'.$ifCheck['mime']);
				readfile($file);
				exit;
			}
		}
		/*
		if(!strstr($_SERVER['HTTP_REFERER'],$_SERVER['installenglish_set']['body_domain'])){
			$config=$this->getServiceLocator()->get('config');
			echo "<h1 style='text-align:center;'>iFanclub IH Server</h1>
					<p style='text-align:center;border:5px dotted #aa0000;padding:10px;margin:10px;width:50%;margin:0 auto;'>
						<span style='font-size:20px;'>This image is protected.</span>
					</p>
					<p style='text-align:center;'>Go to : 
						<a href='http://".$config['installenglish_set']['main_domain']."'>http://".$config['installenglish_set']['main_domain']."</a>
					</p>";
			exit;
		}else{
		*/
	}








    public function getConfig(){
        if($_SERVER['DOCUMENT_ROOT']==''){
            $SS=explode("/",$_SERVER['PHP_SELF']);
            for($i=0;$i<sizeof($SS);$i++){
                if($i<sizeof($SS)-2){
                    $URLS.="/".$SS[$i];
                }
            }
            $_SERVER['PWD']=$URLS;
            if(is_file($_SERVER['PWD'].'/config/autoload/local.php')){
                $config = require $_SERVER['PWD'].'/config/autoload/local.php';
            }else{
                $config = require $_SERVER['PWD'].'/config/autoload/global.php';
            }

        }else{
            if(is_file($_SERVER['DOCUMENT_ROOT'].'/../config/autoload/local.php')){
                $config = require $_SERVER['DOCUMENT_ROOT'].'/../config/autoload/local.php';
            }else{
                $config = require $_SERVER['DOCUMENT_ROOT'].'/../config/autoload/global.php';
            }
        }
    	return $config;
    }

    public function livechkAction(){
//        header("Access-Control-Allow-Origin: *");
        $vm=new JsonModel();
		$Table=$this->getServiceLocator()->get('CommonTable');
        $vm->return=$Table->getServerStatus();
        $vm->webreturn=true;
        return $vm;
    }

}
