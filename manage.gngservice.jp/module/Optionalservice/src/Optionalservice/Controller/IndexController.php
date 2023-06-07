<?php
namespace Optionalservice\Controller;

use Zend\Mvc\Controller\AbstractActionController;
use Zend\View\Model\ViewModel;
use Zend\View\Model\JsonModel;
use Zend\Session\Container;

class IndexController extends AbstractActionController
{

    public function apiAction(){
	$Table=$this->getServiceLocator()->get('OptionalserviceTable');
        $g=$this->params()->fromQuery();
        $p=$this->params()->fromPost();


        $vm = new JsonModel();

        switch($p['action']){

            case "getNameCardList":
                if($p['auth_code']==''){
                    $vm->result='error';
                    $vm->resultcode='NO AUTH CODE';
                    return $vm;
                }
                if($p['data_select']==''){
                    $vm->result='error';
                    $vm->resultcode='NO data_select OPTION';
                    return $vm;
                }
                if($p['data_select']=='newest'){
                    if($p['update_regdate']==''){
                        $vm->result='error';
                        $vm->resultcode='NO update_regdate OPTION';
                        return $vm;
                    }
                }

                $res=$Table->getNamecardList($p);
                if($res=='ERROR_SORT_OPTIONS' || $res=='ERROR_MATCHED_USER'){
                	$vm->result='1';
                	$vm->resultcode = $res;
                }else{
	                $items=[];
	                foreach($res as $r){
	                    $items[]=$r;
	                }
	                $vm->result='0';
	                $vm->items=$items;
	        }
                break;


            case "setNameCard":
                if($p['auth_code']==''){
                    $vm->result='error';
                    $vm->resultcode='NO AUTH CODE';
                    return $vm;
                }
                if($p['delete']==''){
                    $vm->result='error';
                    $vm->resultcode='NO DELETE TYPE OPTION';
                    return $vm;
                }
                if($p['relationship']==''){
                    $vm->result='error';
                    $vm->resultcode='NO RELATIONSHIP';
                    return $vm;
                }
                if($p['company']==''){
                    $vm->result='error';
                    $vm->resultcode='NO COMPANY';
                    return $vm;
                }
                if($p['name']==''){
                    $vm->result='error';
                    $vm->resultcode='NO NAME';
                    return $vm;
                }
                if($p['tel']==''){
                    $vm->result='error';
                    $vm->resultcode='NO TEL';
                    return $vm;
                }
                if($p['mail']==''){
                    $vm->result='error';
                    $vm->resultcode='NO MAIL';
                    return $vm;
                }

                $res=$Table->setNamecard($p);
                if($res==true || is_array($res)){
                	$vm->result='0';
                	$vm->items = $res;

                }else{
	                $vm->result='1';
	        }
                break;



            case "setnoticestatus":
                if($p['user_id']==''){
                    $vm->result='error';
                    $vm->resultcode='NO USER ID';
                    return $vm;
                }
                if($p['idx']==''){
                    $vm->result='error';
                    $vm->resultcode='NO NOTICE IDX';
                    return $vm;
                }

                $res=$Table->setNoticeStatus($p);
                if($res){
                    $vm->result='0';
                }else{
                    $vm->result='1';
                    $vm->resultcode='NO SAVED (NO DATA, NO PERMISSION)';
                }
                break;

            case "saveTicketFiles":
                switch($p['type']){
                    case'insert':
                        if(!is_dir($_SERVER['DOCUMENT_ROOT'].'/../data/attendance/')){
                            mkdir($_SERVER['DOCUMENT_ROOT'].'/../data/attendance/');
                        }
                        if(!is_dir($_SERVER['DOCUMENT_ROOT'].'/../data/attendance/'.substr($p['primarykey'],0,4))){
                            mkdir($_SERVER['DOCUMENT_ROOT'].'/../data/attendance/'.substr($p['primarykey'],0,4));
                        }
                        if(!is_dir($_SERVER['DOCUMENT_ROOT'].'/../data/attendance/'.substr($p['primarykey'],0,4)."/".substr($p['primarykey'],4,2))){
                            mkdir($_SERVER['DOCUMENT_ROOT'].'/../data/attendance/'.substr($p['primarykey'],0,4)."/".substr($p['primarykey'],4,2));
                        }

                        if($_FILES['ticketfile']['tmp_name']!=''){
                            @unlink($_SERVER['DOCUMENT_ROOT'].'/../data/attendance/'.substr($p['primarykey'],0,4)."/".substr($p['primarykey'],4,2)."/".$p['primarykey']);
                            move_uploaded_file($_FILES['ticketfile']['tmp_name'], $_SERVER['DOCUMENT_ROOT'].'/../data/attendance/'.substr($p['primarykey'],0,4)."/".substr($p['primarykey'],4,2)."/".$p['primarykey']);
                            $vm->result='/attendance/ticketview?pk='.$p['primarykey'];
                        }else{
                            $vm->result='error';
                            $vm->resultcode='NOT_UPLOADED_FILE';
                        }
                        break;
                    case"delete":
                            unlink($_SERVER['DOCUMENT_ROOT'].'/../data/attendance/'.substr($p['primarykey'],0,4)."/".substr($p['primarykey'],4,2)."/".$p['primarykey']);
                            $vm->result='success';
                        break;
                    default:
                            $vm->result='error';
                            $vm->resultcode='NONE_EXISTS_SERVER_FILE';
                        break;
                }
            break;

        }
        return $vm;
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
