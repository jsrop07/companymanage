<?php
namespace Master\Controller;

use Zend\Mvc\Controller\AbstractActionController;
use Zend\View\Model\ViewModel;
use Master\Model\MasterTable;

class IndexController extends AbstractActionController
{

    public function indexAction(){
		$this->redirect()->toUrl("/master/position");
    }



    public function taxAction(){
        $vm=new ViewModel();
        $p=$this->params()->fromPost();
        $q=$this->params()->fromQuery();

        if($q['dates']==''){
            $q['dates']=date("Y");
        }
        $vm->dates=$q['dates'];

        $tbl=$this->getServiceLocator()->get('MasterTable');
        $vm->data=$tbl->getTaxList($q);
        $restbl=$this->getServiceLocator()->get('ResourcesTable');
        $param['allload']='yes';
        $param['work_status']='0';
        $vm->employeelist = $restbl->getEmployeeList($param);
        $vm->settemplate('master/tax/list.phtml');
        return $vm;
    }
    public function taxfixAction(){
        $q=$this->params()->fromQuery();
        $tbl=$this->getServiceLocator()->get('MasterTable');
        $restbl=$this->getServiceLocator()->get('ResourcesTable');

        $res=$tbl->setTaxStatus($q);
        header('Content-Type: text/html; charset=utf-8');
        if($res==true){
            echo "<script type='text/javascript'>alert('処理しました。');location.href='/master/tax?dates=".$q['year']."';</script>";
        }else {
            echo "<script type='text/javascript'>alert('エラーが発生しました。\\n記述支援部に問い合わせください。');location.href='/master/tax?dates=".$q['year']."';</script>";
        }
        exit;

    }
    public function taxeditAction(){
        $vm=new ViewModel();
        $p=$this->params()->fromPost();
        $q=$this->params()->fromQuery();
        $tbl=$this->getServiceLocator()->get('MasterTable');
        $restbl=$this->getServiceLocator()->get('ResourcesTable');

        $vm->yeardata=$tbl->getTaxList($q);


        if($p['employee_idx']!=''){
            $res=$tbl->setTaxInfo($p);
            header('Content-Type: text/html; charset=utf-8');
            if($res==true){
                echo "<script type='text/javascript'>alert('処理しました。');location.href='/master/tax';</script>";
            }else {
                echo "<script type='text/javascript'>alert('エラーが発生しました。\\n記述支援部に問い合わせください。');location.href='/master/tax';</script>";

            }
            exit;
        }
        $vm->dates = $this->params()->fromQuery("dates");
        $vm->data=$tbl->getTaxInfo($q);
        $param['allload']='yes';
        $param['work_status']='0';
        $vm->employeelist = $restbl->getEmployeeList($param);
        $vm->settemplate('master/tax/edit.phtml');
        return $vm;
    }




    public function paymentmanagerAction(){
        $vm=new ViewModel();
        $p=$this->params()->fromPost();
        $q=$this->params()->fromQuery();
        $tbl=$this->getServiceLocator()->get('MasterTable');
        $vm->data=$tbl->getPaymentmanagerList($q);
        $restbl=$this->getServiceLocator()->get('ResourcesTable');
        $vm->employeelist = $restbl->getEmployeeList($param);
        $vm->settemplate('master/paymentmanager/list.phtml');
        return $vm;
    }

    public function paymentmanagereditAction(){
        $vm=new ViewModel();
        $p=$this->params()->fromPost();
        $q=$this->params()->fromQuery();
        $tbl=$this->getServiceLocator()->get('MasterTable');
        $restbl=$this->getServiceLocator()->get('ResourcesTable');
        if($p['first_manager_employee_idx']!=''){
            $res=$tbl->setPaymentmanagerInfo($p);
            header('Content-Type: text/html; charset=utf-8');
            if($res==true){
                echo "<script type='text/javascript'>alert('処理しました。');location.href='/master/paymentmanager';</script>";
            }else {
                echo "<script type='text/javascript'>alert('エラーが発生しました。\\n記述支援部に問い合わせください。');location.href='/master/paymentmanager';</script>";

            }
            exit;
        }
        $vm->data=$tbl->getPaymentmanagerInfo($q);
        $vm->newSeq = $tbl->getNewPaymentmanagerSeq();
        $param['allload']='yes';
        $param['work_status']='0';
        $vm->employeelist = $restbl->getEmployeeList($param);
        $vm->aleadypaymentmanagerlist = $tbl->getPaymentmanagerList();
        $vm->settemplate('master/paymentmanager/edit.phtml');
        return $vm;
    }




    public function positionAction(){
        $vm=new ViewModel();
        $p=$this->params()->fromPost();
        $q=$this->params()->fromQuery();
        $tbl=$this->getServiceLocator()->get('MasterTable');
        $vm->data=$tbl->getPositionList($q);
        $vm->settemplate('master/position/list.phtml');
        return $vm;
    }

    public function positioneditAction(){
        $vm=new ViewModel();
        $p=$this->params()->fromPost();
        $q=$this->params()->fromQuery();
        $tbl=$this->getServiceLocator()->get('MasterTable');
        if($p['position_code']!=''){
            $res=$tbl->setPositionInfo($p);
            header('Content-Type: text/html; charset=utf-8');
            if($res=='ok'){
                echo "<script type='text/javascript'>alert('処理しました。');location.href='/master/position';</script>";
            }else if($res=='nocode'){
                echo "<script type='text/javascript'>alert('修正するデータがありません。リストからクリックして修正してください。');location.href='/master/position';</script>";
            }else if($res=='existscode'){
                echo "<script type='text/javascript'>alert('すでに登録されているコードです。ほかのコードを入力してください。');history.go(-1);</script>";
            }else if($res=='existsmember'){
                echo "<script type='text/javascript'>alert('登録されている社員がいます。社員の職位を変更した後削除してください。');history.go(-1);</script>";
            }
            exit;
        }
        $vm->data=$tbl->getPositionInfo($q);
        $vm->settemplate('master/position/edit.phtml');
        return $vm;
    }





    public function skillAction(){
        $vm=new ViewModel();
        $p=$this->params()->fromPost();
        $q=$this->params()->fromQuery();
        $tbl=$this->getServiceLocator()->get('MasterTable');
        $vm->data=$tbl->getSkillList($q);
        $vm->skill_type=$q['skill_type'];
        $vm->settemplate('master/skill/list.phtml');
        return $vm;
    }

    public function skilleditAction(){
        $vm=new ViewModel();
        $p=$this->params()->fromPost();
        $q=$this->params()->fromQuery();
        $tbl=$this->getServiceLocator()->get('MasterTable');
        if($p['skill_code']!=''){
            $res=$tbl->setSkillInfo($p);
            header('Content-Type: text/html; charset=utf-8');
            if($res=='ok'){
                echo "<script type='text/javascript'>alert('処理しました。');location.href='/master/skill?skill_type=".$q['skill_type']."';</script>";
            }else if($res=='nocode'){
                echo "<script type='text/javascript'>alert('修正するデータがありません。リストからクリックして修正してください。');location.href='/master/skill?skill_type=".$q['skill_type']."';</script>";
            }else if($res=='existscode'){
                echo "<script type='text/javascript'>alert('すでに登録されているコードです。ほかのコードを入力してください。');history.go(-1);</script>";
            }else if($res=='existsname'){
                echo "<script type='text/javascript'>alert('すでに登録されている名前です。ほかの名前を入力してください。');history.go(-1);</script>";
            }else if($res=='existsmember'){
                echo "<script type='text/javascript'>alert('登録されているプロジェクトがいます。プロジェクトから外した後削除してください。');history.go(-1);</script>";
            }
            exit;
        }
        $vm->newkilltype=$tbl->getNewSkillType();
        $vm->data=$tbl->getSkillInfo($q);
        $vm->skill_type=$q['skill_type'];
        $vm->settemplate('master/skill/edit.phtml');
        return $vm;
    }




    public function holidaytypeAction(){
        $vm=new ViewModel();
        $p=$this->params()->fromPost();
        $q=$this->params()->fromQuery();
        $tbl=$this->getServiceLocator()->get('MasterTable');
        $vm->data=$tbl->getHolidaytypeList($q);
        $vm->holiday_type=$q['holiday_type'];
        $vm->show_member=$q['show_member'];
        $vm->settemplate('master/holidaytype/list.phtml');
        return $vm;
    }

    public function holidaytypeeditAction(){
        $vm=new ViewModel();
        $p=$this->params()->fromPost();
        $q=$this->params()->fromQuery();
        $tbl=$this->getServiceLocator()->get('MasterTable');
        if($p['holiday_code']!=''){
            $res=$tbl->setHolidaytypeInfo($p);
            header('Content-Type: text/html; charset=utf-8');
            if($res=='ok'){
                echo "<script type='text/javascript'>alert('処理しました。');location.href='/master/holidaytype?holiday_type=".$q['holiday_type']."';</script>";
            }else if($res=='nocode'){
                echo "<script type='text/javascript'>alert('修正するデータがありません。リストからクリックして修正してください。');location.href='/master/holidaytype?holiday_type=".$q['holiday_type']."';</script>";
            }else if($res=='existscode'){
                echo "<script type='text/javascript'>alert('すでに登録されているコードです。ほかのコードを入力してください。');history.go(-1);</script>";
            }else if($res=='existsname'){
                echo "<script type='text/javascript'>alert('すでに登録されている名前です。ほかの名前を入力してください。');history.go(-1);</script>";
            }else if($res=='existsmember'){
                echo "<script type='text/javascript'>alert('使っている社員がいます。DBから外した後削除してください。');history.go(-1);</script>";
            }
            exit;
        }
        $vm->data=$tbl->getHolidaytypeInfo($q);
        $vm->holiday_type=$q['holiday_type'];
        $vm->show_member=$q['show_member'];
        $vm->settemplate('master/holidaytype/edit.phtml');
        return $vm;
    }








    public function holidaysAction(){
        $vm=new ViewModel();
        $p=$this->params()->fromPost();
        $q=$this->params()->fromQuery();
        $tbl=$this->getServiceLocator()->get('MasterTable');
        $vm->years=$tbl->getHolidaysYears();
        if($q['holiday_year']==''){
            $q['holiday_year']=date("Y");
        }
        $vm->holiday_year=$q['holiday_year'];
        $vm->data=$tbl->getHolidaysList($q);
        $vm->settemplate('master/holidays/list.phtml');
        return $vm;
    }

    public function holidayseditAction(){
        $vm=new ViewModel();
        $p=$this->params()->fromPost();
        $q=$this->params()->fromQuery();
        $tbl=$this->getServiceLocator()->get('MasterTable');
        if($p['holiday_date']!=''){
            $res=$tbl->setholidaysInfo($p);
            header('Content-Type: text/html; charset=utf-8');
            if($res=='ok'){
                echo "<script type='text/javascript'>alert('処理しました。');location.href='/master/holidays?holiday_type=".$q['holiday_type']."';</script>";
            }else if($res=='nocode'){
                echo "<script type='text/javascript'>alert('修正するデータがありません。リストからクリックして修正してください。');location.href='/master/holidays?holiday_type=".$q['holiday_type']."';</script>";
            }else if($res=='existscode'){
                echo "<script type='text/javascript'>alert('すでに登録されている月日です。ほかの月日を入力してください。');history.go(-1);</script>";
            }else if($res=='existsname'){
                echo "<script type='text/javascript'>alert('すでに登録されている名前です。ほかの名前を入力してください。');history.go(-1);</script>";
            }
            exit;
        }
        $vm->data=$tbl->getholidaysInfo($q);
        $vm->holiday_type=$q['holiday_type'];
        $vm->show_member=$q['show_member'];
        $vm->settemplate('master/holidays/edit.phtml');
        return $vm;
    }









    public function visaAction(){
        $vm=new ViewModel();
        $p=$this->params()->fromPost();
        $q=$this->params()->fromQuery();
        $tbl=$this->getServiceLocator()->get('MasterTable');
        $vm->visa_code=$q['visa_code'];
        $vm->data=$tbl->getVisaList($q);
        $vm->settemplate('master/visa/list.phtml');
        return $vm;
    }

    public function visaeditAction(){
        $vm=new ViewModel();
        $p=$this->params()->fromPost();
        $q=$this->params()->fromQuery();
        $tbl=$this->getServiceLocator()->get('MasterTable');
        if($p['visa_code']!=''){
            $res=$tbl->setVisaInfo($p);
            header('Content-Type: text/html; charset=utf-8');
            if($res=='ok'){
                echo "<script type='text/javascript'>alert('処理しました。');location.href='/master/visa?visa_code=".$q['visa_code']."';</script>";
            }else if($res=='nocode'){
                echo "<script type='text/javascript'>alert('修正するデータがありません。リストからクリックして修正してください。');location.href='/master/visa?visa_code=".$q['visa_code']."';</script>";
            }else if($res=='existscode'){
                echo "<script type='text/javascript'>alert('すでに登録されている月日です。ほかの月日を入力してください。');history.go(-1);</script>";
            }else if($res=='existsname'){
                echo "<script type='text/javascript'>alert('すでに登録されている名前です。ほかの名前を入力してください。');history.go(-1);</script>";
            }
            exit;
        }
        $vm->data=$tbl->getVisaInfo($q);
        $vm->visa_code=$q['visa_code'];
        $vm->show_member=$q['show_member'];
        $vm->settemplate('master/visa/edit.phtml');
        return $vm;
    }



}
