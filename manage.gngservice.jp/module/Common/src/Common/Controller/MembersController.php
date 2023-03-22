<?php
namespace Common\Controller;

use Zend\Mvc\Controller\AbstractActionController;
use Zend\View\Model\ViewModel;
use Zend\View\Model\JsonModel;
use Zend\Session\Container;

class MembersController extends AbstractActionController
{

	public function loginCheck(){
		if($_SESSION['userInfo']['user_email']==''){
			$this->redirect()->toUrl("/user/loginstart?rurl=".$_SERVER['REQUEST_URI']);
		}
	}


	public function apiAction(){
		$tbl=$this->getServiceLocator()->get('CommonTable');
		$deftbl=$this->getServiceLocator()->get('DefaultTable');
		$pushtbl=$this->getServiceLocator()->get('PushTable');
		$config=$this->getServiceLocator()->get('config');
        $g=$this->params()->fromQuery();
        $p=$this->params()->fromPost();

        $holiday_type=$tbl->getHolidayType();

        $vm = new JsonModel();

        switch($p['action']){

            case "getmemberinfo":
                $tbl->tester_logger('getmemberinfo');
                if($p['user_id']==''){
                    $vm->result='error';
                    $vm->resultcode='NOT USERID';
                    return $vm;
                }
                if($p['password']==''){
                    $vm->result='error';
                    $vm->resultcode='NOT PASSWORD';
                    return $vm;
                }

                $res=$tbl->getMemberInfo($p);
//                print_r($res);exit;
                if($res){
                    $vm->result='0';
                    $vm->data=$res;
                }else{
                    $vm->result='1';
                    $vm->resultcode='ERROR';
                }
                break;

            case "getmemberlist":
                $tbl->tester_logger('getmemberlist');
                if($p['user_id']==''){
                    $vm->result='error';
                    $vm->resultcode='NOT USERID';
                    return $vm;
                }
                if($p['password']==''){
                    $vm->result='error';
                    $vm->resultcode='NOT PASSWORD';
                    return $vm;
                }

                $res=$tbl->getMemberList($p);
//                print_r($res);exit;
                if($res){
                    $vm->result='0';
                    $vm->data=$res;
                }else{
                    $vm->result='1';
                    $vm->resultcode='ERROR';
                }
                break;


            case "setmemberinfo":
                $tbl->tester_logger('setmemberinfo');
                if($p['user_id']==''){
                    $vm->result='error';
                    $vm->resultcode='NOT USERID';
                    return $vm;
                }
                if($p['password']==''){
                    $vm->result='error';
                    $vm->resultcode='NOT PASSWORD';
                    return $vm;
                }
                $res=$tbl->setMemberInfo($p);
               // print_r($res);exit;
                if($res['status']=='OK'){
                    $vm->result='0';
                    $vm->data=$res;
                }else{
                    $vm->result='1';
                    $vm->resultcode=$res['errorcode'];
                }
                break;

            case "getresidentinfo":
                $tbl->tester_logger('getresidentinfo');
                if($p['user_id']==''){
                    $vm->result='error';
                    $vm->resultcode='NOT USERID';
                    return $vm;
                }
                if($p['password']==''){
                    $vm->result='error';
                    $vm->resultcode='NOT PASSWORD';
                    return $vm;
                }

                $res=$tbl->getResidentInfo($p);
//                print_r($res);exit;
                if($res){
                    $vm->result='0';
                    $vm->data=$res;
                }else{
                    $vm->result='1';
                    $vm->resultcode='ERROR';
                }
                break;
            case "setresidentinfo":
                $tbl->tester_logger('setresidentinfo');
                if($p['user_id']==''){
                    $vm->result='error';
                    $vm->resultcode='NOT USERID';
                    return $vm;
                }
                if($p['password']==''){
                    $vm->result='error';
                    $vm->resultcode='NOT PASSWORD';
                    return $vm;
                }
                $res=$tbl->setResidentInfo($p);
               // print_r($res);exit;
                if($res){
                    $vm->result='0';
                    $vm->data='SUCCESS';
                }else{
                    $vm->result='1';
                    $vm->resultcode="Another reason";
                }
                break;

            case "getdepartlist":
                $tbl->tester_logger('getdepartlist');

                $res=$tbl->getDepartList();
//                print_r($res);exit;
                if($res){
                    $vm->result='0';
                    $vm->data=$res;
                }else{
                    $vm->result='1';
                    $vm->resultcode='ERROR';
                }
                break;


            case "getdepartmember":
                $tbl->tester_logger('getdepartmember');

                if($p['depart_first_code']==''){
                    $vm->result='error';
                    $vm->resultcode='NOT exist depart_first_code';
                    return $vm;
                }

                $res=$tbl->getDepartMember($p);
//                print_r($res);exit;
                if($res){
                    $vm->result='0';
                    $vm->data=$res;
                }else{
                    $vm->result='1';
                    $vm->resultcode='ERROR';
                }
                break;

        }
        return $vm;
    }





}
