<?php
namespace Benefits\Controller;

use Zend\Mvc\Controller\AbstractActionController;
use Zend\View\Model\ViewModel;
use Zend\View\Model\JsonModel;
use Benefits\Model\BenefitsTable;



class IndexController extends AbstractActionController
{

    public function indexAction(){
        $this->redirect()->toUrl("/benefits/commute");
    }
    public function chkOperationTeam(){
        if($_SERVER['HTTP_HOST']=='manage.gngservice.jp'){
            $tbl=$this->getServiceLocator()->get('AttendanceTable');
            $chk=$tbl->getOperationInfo();
            if($_SESSION['userInfo']['user_email']=='drapiece@gngs.co.jp'){
                $chk='ok';
            }
            if($chk=='ok'){
            }else{
                header("Content-Type: text/html; charset=UTF-8");
                echo "<script type='text/javascript'>alert('権限がありません。\\n技術支援チームに問い合わせしてください。');history.go(-1);</script>";
                exit;
            }
        }
    }


    public function othersAction(){
        //権限確認
        $this->chkOperationTeam();

        $vm=new ViewModel();
        $p=$this->params()->fromPost();
        $q=$this->params()->fromQuery();
        $tbl=$this->getServiceLocator()->get('BenefitsTable');
        $restbl=$this->getServiceLocator()->get('ResourcesTable');
        $params['sort']=$q['sort'];
        $params['datatype']=$q['datatype'];
        $params['employee_idx']=$q['employee_idx'];
        $params['employee_search']=$q['employee_search'];
        $vm->list=$tbl->getReceiptList($params);
        $vm->list->setCurrentPageNumber((int) $this->params()->fromQuery('page', 1));
        $vm->list->setItemCountPerPage(30);

        $vm->sort=$this->params()->fromQuery("sort");
        $vm->datatype=$this->params()->fromQuery("datatype");
        $vm->employee_idx=$this->params()->fromQuery("employee_idx");
        $vm->employee_search=$this->params()->fromQuery("employee_search");
        
        if($q['employee_idx']!=''){
            $vm->employee_name=$restbl->getEmployeeInfoSimple($q['employee_idx']);
        }
        $vm->setTemplate("benefits/others/list.phtml");
        return $vm;
    }
    public function othershistoryAction(){
        //権限確認
        $this->chkOperationTeam();

        $vm=new ViewModel();
        $p=$this->params()->fromPost();
        $q=$this->params()->fromQuery();
        $tbl=$this->getServiceLocator()->get('BenefitsTable');
        $atttbl=$this->getServiceLocator()->get('AttendanceTable');
        $params['idx']=$q['idx'];
        $vm->data=$tbl->getReceipt($q['idx']);
        $vm->history=$atttbl->getReceiptHistory($q['idx']);
        $vm->idx=$params['idx'];
        $vm->setTemplate("benefits/others/history.phtml");
        return $vm;
    }


    public function commuteAction(){
        $vm=new ViewModel();
        $p=$this->params()->fromPost();
        $q=$this->params()->fromQuery();
        $tbl=$this->getServiceLocator()->get('BenefitsTable');

        if($q['dates']==''){
            $vm->dates=date("Y-m");
        }else{
            $vm->dates=$q['dates'];
        }
        $par=$q;
        if($par['sort']==''){
            $par['sort']="name_asc";
        }

        $par['dates']=$vm->dates;
        $par['start_date']=date("m/01",strtotime($vm->dates."-01 01:01:01"));
        $par['end_date']=date("m/t",strtotime($vm->dates."-01 01:01:01"));
        $vm->start_date=$par['start_date'];
        $vm->end_date=$par['end_date'];
        $vm->list=$tbl->getCommuteList($par);
        $vm->sort=$par['sort'];
        $vm->setTemplate("benefits/commute/list.phtml");
        return $vm;
    }


    public function commuteviewAction(){
        $vm=new ViewModel();
        $p=$this->params()->fromPost();
        $q=$this->params()->fromQuery();
        $tbl=$this->getServiceLocator()->get('BenefitsTable');
        $restbl=$this->getServiceLocator()->get('ResourcesTable');

        if($q['dates']==''){
            $vm->dates=date("Y-m");
        }else{
            $vm->dates=$q['dates'];
        }
        $par=$q;
        $par['dates']=$vm->dates;
        $par['start_date']=date("m/01",strtotime($vm->dates."-01 01:01:01"));
        $par['end_date']=date("m/t",strtotime($vm->dates."-01 01:01:01"));
        $vm->start_date=$par['start_date'];
        $vm->end_date=$par['end_date'];
        $vm->employee_idx=$par['employee_idx'];
        $vm->data=$tbl->getCommuteInfo($par);
        $vm->sort=$q['sort'];
        $vm->memberinfo=$restbl->getEmployeeInfo($par['employee_idx']);

        $vm->setTemplate("benefits/commute/view.phtml");
        return $vm;
    }



    public function apiAction(){
        $vm= new JsonModel();

        $r=$this->params()->fromRoute();
        $p=$this->params()->fromPost();
        $tbl=$this->getServiceLocator()->get('BenefitsTable');
        $commontbl=$this->getServiceLocator()->get('CommonTable');
        switch($p['action']){


            case "setpointrecord":
                $res=$tbl->setPointRecord($p);
                if($res['status']=='OK'){
                    $vm->result='0';
                    $vm->data=$res;
                }else{
                    $vm->result='1';
                    $vm->resultcode=$res['errorcode'];
                }
            break;

            case "getpointtotal":
                $res=$tbl->getPointTotal($p);
                if($res['status']=='OK'){
                    $vm->result='0';
                    $vm->data=$res['data'];
                }else{
                    $vm->result='1';
                    $vm->resultcode=$res['errorcode'];
                }
            break;

            case "getpointhistory":
                $res=$tbl->getPointHistory($p);
                if($res['status']=='OK'){
                    $vm->result='0';
                    $vm->data=$res['data'];
                }else{
                    $vm->result='1';
                    $vm->resultcode=$res['errorcode'];
                }
            break;





            case "loadBill":
                $check=$tbl->getAttandanceExpense($p);
                if($check['user']['employee_idx']==''){
                    $vm->result=1;
                }else{
                    $cc=[];
                    $vm->result=0;
                    foreach($check['expense'] as $c){
                        $cc[]=$c;
                    }
                    $vm->items=$cc;
                }
            break;
            case "editBill":
                if($_FILES['ticket_img']['tmp_name']){
                    if(!is_dir($_SERVER['DOCUMENT_ROOT'].'/../data/attendance/')){
                        mkdir($_SERVER['DOCUMENT_ROOT'].'/../data/attendance/');
                    }
                    if(!is_dir($_SERVER['DOCUMENT_ROOT'].'/../data/attendance/'.substr($p['reg_date'],0,4))){
                        mkdir($_SERVER['DOCUMENT_ROOT'].'/../data/attendance/'.substr($p['reg_date'],0,4));
                    }
                    if(!is_dir($_SERVER['DOCUMENT_ROOT'].'/../data/attendance/'.substr($p['reg_date'],0,4)."/".substr($p['reg_date'],4,2))){
                        mkdir($_SERVER['DOCUMENT_ROOT'].'/../data/attendance/'.substr($p['reg_date'],0,4)."/".substr($p['reg_date'],4,2));
                    }

                    @unlink($_SERVER['DOCUMENT_ROOT'].'/../data/attendance/'.substr($p['reg_date'],0,4)."/".substr($p['reg_date'],4,2)."/".$p['reg_date']);
                    move_uploaded_file($_FILES['ticket_img']['tmp_name'], $_SERVER['DOCUMENT_ROOT'].'/../data/attendance/'.substr($p['reg_date'],0,4)."/".substr($p['reg_date'],4,2)."/".$p['reg_date']);
                    $p['img_url']='/attendance/ticketview?pk='.$p['reg_date'];
                }
                $idx=$tbl->editAttandanceExpense($p);
                if($idx==false){
                    $vm->result=1;
                }else{
                    $vm->result=0;
                    $vm->idx=$idx;
                }
            break;

            case "saveBillFiles":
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



















}
