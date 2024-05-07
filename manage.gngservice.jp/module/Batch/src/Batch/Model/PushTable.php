<?php
namespace Batch\Model;
use Zend\Db\Adapter\Adapter;
use Zend\Db\ResultSet\ResultSet;
use Zend\Db\TableGateway\TableGateway;
use Zend\Db\Sql\Select;
use Zend\Db\Sql\Insert;
use Zend\Db\Sql\Sql;
use Zend\Db\Sql\Predicate\Expression;


class PushTable {

    public function __construct()
    {
        $config=\Custom\Session\UserFunc::getConfig();
        $dbArr=$config['db'];
        $this->adapter = new Adapter($dbArr);
        $this->sql=new Sql($this->adapter);
        $this->config=$config;
    }



    public function getBirthdayList(){
        $qry=$this->sql->select("employee_info_2")->join("employee_info_1","employee_info_1.employee_idx=employee_info_2.employee_idx",array("*"),"INNER")->where("right(left(employee_info_2.birthday,6),2)='".date("m")."' and employee_info_1.work_status='0'")->order(new Expression("right(birthday,2) asc"));
        $cres=$this->sql->prepareStatementForSqlObject($qry)->execute();
        $rr=[];
        foreach($cres as $r){
            if(!strstr($r['employee_name_kanji_1'],"テスト") && !strstr($r['employee_name_kanji_2'],"テスト") && !strstr($r['company_mail'],"test")){
                $rr[]=$r;
            }
        }
        return $rr;
    }

    public function getBirthdayToday(){
        $qry=$this->sql->select("employee_info_2")->join("employee_info_1","employee_info_1.employee_idx=employee_info_2.employee_idx",array("*"),"INNER")->join("employee_info_app","employee_info_app.employee_idx=employee_info_2.employee_idx",array("*"),"INNER")->where("right(employee_info_2.birthday,4)='".date("md")."' and employee_info_1.work_status='0'");
        $cres=$this->sql->prepareStatementForSqlObject($qry)->execute();
        $rr=[];
        foreach($cres as $r){
            $rr[]=$r;
        }
        return $rr;
    }


    public function setBirthdayNotice($req){
        $this->adapter->getDriver()->getConnection()->beginTransaction();
        $errorfailed=false;
        $params_action=$req['action'];
        $params_self_idx=$req['self_idx'];
        unset($req['action']);
        unset($req['self_idx']);
        $qry=$this->sql->insert("notice_info")->values($req);
        if($this->sql->prepareStatementForSqlObject($qry)->execute()){
            $notice_idx=$this->adapter->getDriver()->getLastGeneratedValue();
            if($params_action=='all'){
                unset($req['action']);
                $qry=$this->sql->select("employee_info_1")->where("work_status='0'");
                $ures=$this->sql->prepareStatementForSqlObject($qry)->execute();
                foreach($ures as $u){
                    unset($data);
                    $data['notice_no']=$notice_idx;
                    $data['employee_idx']=$u['employee_idx'];
                    $data['record_status']='0';
                    $data['record_update_date']=date("YmdHis");
                    $qry=$this->sql->insert("notice_connect_info")->values($data);
                    if($this->sql->prepareStatementForSqlObject($qry)->execute()){

                    }else{
                        $errorfailed=true;
                    }
                }
            }else if($params_action=='self'){
                unset($req['action']);
                unset($data);
                $data['notice_no']=$notice_idx;
                $data['employee_idx']=$params_self_idx;
                $data['record_status']='0';
                $data['record_update_date']=date("YmdHis");
                $qry=$this->sql->insert("notice_connect_info")->values($data);
                if($this->sql->prepareStatementForSqlObject($qry)->execute()){

                }else{
                    $errorfailed=true;
                }
            }
        }
        if($errorfailed==false){
            $this->adapter->getDriver()->getConnection()->commit();
            return true;
        }else{
            $this->adapter->getDriver()->getConnection()->rollback();
            return false;
        }
    }




    public function getToken($company_mail){
        $qry=$this->sql->select("employee_info_app")->join("employee_info_1","employee_info_1.employee_idx=employee_info_app.employee_idx",null,"INNER")->where("employee_info_1.company_mail='".$company_mail."'");
        $cres=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        return $cres['token'];
    }


    public function getBadgeNums($company_mail,$debug=false){
        /* DEBUG */if($debug==true){ echo "push-getbadge-1<br/>"; }
        $qry=$this->sql->select("employee_info_1")->where("company_mail='".$company_mail."'");
        $cres=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        if($cres['employee_idx']!=''){
            $cnt_notice=0;

        /* DEBUG */if($debug==true){ echo "push-getbadge-2<br/>"; }

            /*공지사항 뱃지 카운트*/
            $qry=$this->sql->select("notice_connect_info")->columns(array("cnt"=>new Expression("count(*)")))->where("employee_idx='".$cres['employee_idx']."' and confirm_status='0'");
            $qry->join("notice_info","notice_connect_info.notice_no=notice_info.notice_no",array(),"INNER");
            $qry->where("notice_info.validate_date>'".date('YmdHis')."'");
            $chks=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            $cnt_notice=intval($cnt+$chks['cnt']);

        /* DEBUG */if($debug==true){ echo "push-getbadge-3<br/>"; }

            /*승인기능 뱃지 카운트*/
            $midc=[];
            $qry=$this->sql->select("consent_info")->where("mid_consent_id='".$cres['employee_idx']."' and consent_status='1'");
            $chk=$this->sql->prepareStatementForSqlObject($qry)->execute();
            foreach($chk as $c){
                $midc[]=$c['consent_idx'];
            }
            $mid_count=intval($chk->count()); //중간승인 안한 건수.
            $ar['mid_count']=$mid_count;
        /* DEBUG */if($debug==true){ echo "push-getbadge-4<br/>"; }

            $lastc=[];
            $qry=$this->sql->select("consent_info")->where("last_consent_id='".$cres['employee_idx']."' and consent_status='2'");
            $chk=$this->sql->prepareStatementForSqlObject($qry)->execute();
            foreach($chk as $c){
                $lastc[]=$c['consent_idx'];
            }
            $last_count=intval($chk->count()); //최종승인 안한 건수.
            $ar['last_count']=$last_count;

        /* DEBUG */if($debug==true){ echo "push-getbadge-5<br/>"; }


            $qry=$this->sql->select("consent_info")->where("consent_id='".$cres['employee_idx']."' and pushstatus_consent='y'");
            $chk=$this->sql->prepareStatementForSqlObject($qry)->execute();
            $push_consent=intval($chk->count()); //신청자 입장 푸시건수.
            $ar['push_consent']=$push_consent;

        /* DEBUG */if($debug==true){ echo "push-getbadge-6<br/>"; }

            $qry=$this->sql->select("consent_info")->where("mid_consent_id='".$cres['employee_idx']."' and consent_status='1' and pushstatus_mid='y'");
            if(sizeof($midc)!=0){
                $qry->where->notIn('consent_idx',$midc);
            }
            $chk=$this->sql->prepareStatementForSqlObject($qry)->execute();
            $push_mid=intval($chk->count()); //중간관리자 입장 푸시건수.
            $ar['push_mid']=$push_mid;

        /* DEBUG */if($debug==true){ echo "push-getbadge-7<br/>"; }

            $qry=$this->sql->select("consent_info")->where("last_consent_id='".$cres['employee_idx']."' and consent_status='2' and pushstatus_last='y'");
            if(sizeof($lastc)!=0){
                $qry->where->notIn('consent_idx',$lastc);
            }
            $chk=$this->sql->prepareStatementForSqlObject($qry)->execute();
            $push_last=intval($chk->count()); //최종관리자 입장 푸시건수.
            $rr=[];
            foreach($chk as $red){
                $rr[]=$red;
            }
            $ard['push_last_data']=$rr;
            $ar['push_last']=$push_last;
            
        /* DEBUG */if($debug==true){ echo "push-getbadge-8<br/>"; }

            $cnt=(int) ($cnt_notice+$mid_count+$last_count+$push_consent+$push_mid+$push_last);
            $cnts['notice']=(int) $cnt_notice;
            $cnts['consent']=(int) ($mid_count+$last_count+$push_consent+$push_mid+$push_last);
            $cnts['all']=$cnt;
            $cnts['detail']=$ar;
            $cnts['detail_info']=$ard;
            return $cnts;
        }else{
            return "0";
        }
    }



    public function savePushData($fd){
        $qry=$this->sql->select("employee_info_1")->columns(array("employee_idx"=>"employee_idx"))->where("company_mail='".$fd['data']['compnay_mail']."'");
        $emps=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        $employee_idx=$emps['employee_idx'];

        $qry=$this->sql->insert("push_log")->values(array("wdate"=>date("YmdHis"),"user_mail"=>$fd['data']['company_mail'],"employee_idx"=>$employee_idx,"data"=>json_encode($fd),"badge_cnt"=>$fd['notification']['badge'],"badge_cnt_notice"=>$fd['notification']['badge_notice'],"badge_cnt_consent"=>$fd['notification']['badge_consent']));
        $cres=$this->sql->prepareStatementForSqlObject($qry)->execute();

        if($fd['data']['push_type']=='consent'){
            $qry=$this->sql->select("consent_info")->where("consent_idx='".$fd['data']['push_idx']."'");
            $chks=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            if($chks['consent_idx']!=''){
                $qry=$this->sql->select("employee_info_1")->columns(array("employee_idx"=>"employee_idx"))->where("company_mail='".$fd['data']['compnay_mail']."'");
                $emps=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
                $employee_idx=$emps['employee_idx'];
                if($chks['consent_id']==$employee_idx){
                    $qry=$this->sql->update("consent_info")->set(array("pushstatus_consent"=>"y"))->where("consent_idx='".$chks['consent_idx']."'");
                    $this->sql->prepareStatementForSqlObject($qry)->execute();
                }
                if($chks['mid_consent_id']==$employee_idx){
                    $qry=$this->sql->update("consent_info")->set(array("pushstatus_mid"=>"y"))->where("consent_idx='".$chks['consent_idx']."'");
                    $this->sql->prepareStatementForSqlObject($qry)->execute();
                }
                if($chks['last_consent_id']==$employee_idx){
                    $qry=$this->sql->update("consent_info")->set(array("pushstatus_last"=>"y"))->where("consent_idx='".$chks['consent_idx']."'");
                    $this->sql->prepareStatementForSqlObject($qry)->execute();
                }
            }
        }

    }


	
}