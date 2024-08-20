<?php
namespace Common\Controller;

use Zend\Mvc\Controller\AbstractActionController;
use Zend\View\Model\ViewModel;
use Zend\View\Model\JsonModel;
use Zend\Session\Container;

class IndexController extends AbstractActionController
{

	public function loginCheck(){
		if($_SESSION['userInfo']['user_email']==''){
			$this->redirect()->toUrl("/user/loginstart?rurl=".$_SERVER['REQUEST_URI']);
		}
	}



	public function testnamecardAction(){

		header('Content-Type: image/png');
		header('Content-Disposition:attachment;filename = "nc0001.png"');
		header('Content-Length: '.filesize($_SERVER['DOCUMENT_ROOT'].'/img/namecard/nc0001.png'));
		echo file_get_contents($_SERVER['DOCUMENT_ROOT'].'/img/namecard/nc0001.png');
		exit;
	}










	public function indexAction()
	{
		$this->loginCheck();
		$vm=new ViewModel();
		$perm = json_decode($_SESSION['userInfo']['permission']);
		if($perm->edit=='n' && $perm->delete=='n'){
			$this->redirect()->toUrl("/attendance/v2/logdaily_2024");
		}else{
			$this->redirect()->toUrl("/system/log");
		}
		return $vm;
	}

	public function residentcardAction(){
		$r=$this->params()->fromRoute();
		if(is_file($_SERVER['DOCUMENT_ROOT'].'/../data/resident_photo/'.$r['subaction'])){
                header("Content-Type: application/octet-stream");
                header("Pragma: no-cache");
                header("Expires: 0");
                header("Content-Disposition: attachment; filename=".$r['subaction']);
			readfile($_SERVER['DOCUMENT_ROOT'].'/../data/resident_photo/'.$r['subaction']);
			exit;
		}else{
			echo "NO EXISTS FILE";
			exit;
		}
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
