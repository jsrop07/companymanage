<?php
namespace Notice\Model;

use Zend\Db\Adapter\Adapter;
use Zend\Db\ResultSet\ResultSet;
use Zend\Db\TableGateway\AbstractTableGateway;
use Zend\Db\TableGateway\TableGateway;
use Zend\Db\Sql\Select;
use Zend\Db\Sql\Insert;
use Zend\Db\Sql\Sql;
use Users\Model\Auth as Auth;
use Zend\Authentication\AuthenticationService;
use Zend\Db\Sql\Predicate\Expression;
use Zend\Paginator\Adapter\DbSelect;
use Zend\Paginator\Paginator;
use Zend\Session\Container;
use Zend\Crypt\Password\Bcrypt;

use Common\Model\PushModule;


class NoticeTable {

    public function __construct()
    {
        $config=\Custom\Session\UserFunc::getConfig();
        $dbArr=$config['db'];
        $this->adapter = new Adapter($dbArr);
        $this->sql=new Sql($this->adapter);
        $this->config=$config;
    }


    public function LogInserter($params){
        $qry=$this->sql->insert("system_log")
                    ->values(array(
                        "log_level"=>$params['log_level'],
                        "log_info"=>$params['log_info'],
                        "log_user"=>$params['log_user'],
                        "record_status"=>"0",
                        "record_update_date"=>date("YmdHis"),
                      ));
        return $this->sql->prepareStatementForSqlObject($qry)->execute();
    }


    public function adminPermission($employee_idx){
        $qry = $this->sql->select("admin_permission")->where(array("employee_idx"=>$employee_idx));
        $chk = $this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        if($chk['employee_idx']==''){
            return false;
        }else{
            $json = json_decode($chk['permission']);
            return $json;
        }
    }



    public function getNoticePushList(){
        $qry=$this->sql->select("notice_info")->order("notice_date asc");
        $qry->where("publish_type!='not'");
        $qry->where("push_send='y'");
        $qry->where("publish_date='".date("YmdHi00")."'");
        $res=$this->sql->prepareStatementForSqlObject($qry)->execute();
        $rets=[];
        foreach($res as $r){
            $qry=$this->sql->select("notice_connect_info")->where("notice_no='".$r['notice_no']."' and push_status='n'");
            $qry->join("employee_info_app","notice_connect_info.employee_idx=employee_info_app.employee_idx",array("token"=>"token"),"INNER");
            $qry->join("employee_info_1","notice_connect_info.employee_idx=employee_info_1.employee_idx",array("company_mail"=>"company_mail"),"INNER");
            $ure=$this->sql->prepareStatementForSqlObject($qry)->execute();
            foreach($ure as $ur){
                $ur['notice_info']=$r;
                $rets[]=$ur;
            }
        }
        return $rets;
    }

    public function setNoticePushResult($data,$result){
        if($result->name!=''){
            $rres=$result->name;
            $qry=$this->sql->update("notice_connect_info")->set(array("push_status"=>"y","push_send_failed_reason"=>$rres))->where("notice_no='".$data['notice_no']."' and employee_idx='".$data['employee_idx']."'");

        }else{
            if($data['token']==''){
                $qry=$this->sql->update("notice_connect_info")->set(array("push_status"=>"f","push_send_failed_reason"=>'NoneToken'))->where("notice_no='".$data['notice_no']."' and employee_idx='".$data['employee_idx']."'");
            }else{
                $rres="[".$result->error->code."] ".$result->error->message." (".$result->error->status.")";
                $qry=$this->sql->update("notice_connect_info")->set(array("push_status"=>"f","push_send_failed_reason"=>$rres))->where("notice_no='".$data['notice_no']."' and employee_idx='".$data['employee_idx']."'");
            }
        }
        $this->sql->prepareStatementForSqlObject($qry)->execute();
    }

    public function getNoticeList($params){


        $qry=$this->sql->select("notice_info")->order("notice_date desc");
        $qry->columns(array(
            "notice_no"=>"notice_no",
            "publish_date"=>"publish_date",
            "validate_date"=>"validate_date",
            "notice_title"=>"notice_title",
            "notice_type"=>"notice_type",
            "limit_date"=>"limit_date",
            "priority"=>"priority",
            "read_status"=>new Expression("(select count(*) from notice_connect_info where notice_no=notice_info.notice_no and confirm_status='1')"),
            "read_all"=>new Expression("(select count(*) from notice_connect_info where notice_no=notice_info.notice_no)"),
        ));
        $qry->join("account_info","notice_info.notice_editor=account_info.company_mail",array("admin_name"=>"admin_name"),"LEFT");


        // paginator
        $paginatorAdapter = new DbSelect($qry,$this->adapter);
        $return = new Paginator($paginatorAdapter);
        return $return;
    }


    public function getNoticeInfo($notice_no){
        $qry=$this->sql->select("notice_info")->where("notice_no='".$notice_no."'");
        $res=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        $qry=$this->sql->select("notice_connect_info")->where("notice_no='".$notice_no."'");
        $ure=$this->sql->prepareStatementForSqlObject($qry)->execute();
        $urr=[];
        foreach($ure as $ur){
            $urr[]=$ur;
        }
        if($res['publish_date']!=''){
            $res['publish_date']=date("Y-m-d H:i:s",strtotime($res['publish_date']));
            $res['validate_date']=date("Y-m-d H:i:s",strtotime($res['validate_date']));
        }
        $res['notice_connect_user']=$urr;
        return $res;
    }

    public function saveNotice($p){
        $data=array(
            "notice_type"=>"0",
            "notice_title"=>$p['notice_title'],
            "notice_detail"=>$p['notice_detail'],
            "notice_editor"=>$_SESSION['userInfo']['user_email'],
            "publish_date"=>date("YmdHis",strtotime($p['publish_date'])),
            "publish_type"=>$p['publish_type'],
            "validate_date"=>date("YmdHis",strtotime($p['validate_date'])),
            "push_send"=>$p['push_send'],
            "limit_date"=>$p['limit_date'],
            "priority"=>$p['priority'],
            "record_status"=>'0',
            "record_update_date"=>date("YmdHis"),
        );
        if($p['notice_no']==''){
            $data['notice_date']=date("YmdHis");
            if($p['publish_type']=='now'){
                $data['publish_date']=date("YmdH",time()).substr("00".(ceil(date("i",time())/10)*10),-2,2)."00";
            }
            if($p['publish_type']=='not'){
                $data['publish_date']='';
                $data['validate_date']='';
            }
            if($p['publish_type']=='time'){
                $data['publish_date']=date("YmdH",strtotime($data['publish_date'])).substr("00".(ceil(date("i",strtotime($data['publish_date']))/10)*10),-2,2)."00";
            }

            $qry=$this->sql->insert("notice_info")->values($data);
            $r=$this->sql->prepareStatementForSqlObject($qry)->execute();
            $notice_no=$this->adapter->getDriver()->getLastGeneratedValue();
        }else{
            $qry=$this->sql->update("notice_info")->set($data)->where("notice_no='".$p['notice_no']."'");
            $r=$this->sql->prepareStatementForSqlObject($qry)->execute();
            $notice_no=$p['notice_no'];
        }

        $urr=[];
        if($p['notice_no']!=''){
            $qry=$this->sql->select("notice_connect_info")->where("notice_no='".$p['notice_no']."'");
            $su=$this->sql->prepareStatementForSqlObject($qry)->execute();
            foreach($su as $ssu){
                $urr[]=$ssu;
            }
        }
        $se=explode(",",$p['selected_user']);
        foreach($se as $s){
            if($s!=''){
                $nurr=[];
                foreach($urr as $ur){
                    if($ur['employee_idx']==$s){
                        $ur['employee_exists']=true;
                    }
                    $nurr[]=$ur;
                }
                $urr=$nurr;
            }
        }

        foreach($urr as $u){
            if($u['employee_exists']!=true){
                $qry=$this->sql->delete("notice_connect_info")->where("notice_no='".$notice_no."' and employee_idx='".$u['employee_idx']."'");
                $this->sql->prepareStatementForSqlObject($qry)->execute();
            }
        }

        foreach($se as $s){
            if($s!=''){
                $qry=$this->sql->select("notice_connect_info")->where("notice_no='".$notice_no."' and employee_idx='".$s."'");
                $chk=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
                if($chk['employee_idx']==''){
                    $qry=$this->sql->insert("notice_connect_info")->values(array("notice_no"=>$notice_no,"employee_idx"=>$s,"record_update_date"=>date("YmdHis")));
                    $this->sql->prepareStatementForSqlObject($qry)->execute();
                }
            }
        }

        return $r;
    }



}