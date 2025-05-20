<?php
namespace AttendanceV2\Model;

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

set_time_limit(0);

class AttendanceTable {

    public function __construct()
    {
        $config=\Custom\Session\UserFunc::getConfig();
        $dbArr=$config['db'];
        $this->adapter = new Adapter($dbArr);
        $this->sql=new Sql($this->adapter);
        $this->config=$config;
    }


    public function tester_logger($api){
        if($this->config['SNOOP_API']==true){
            $qry=$this->sql->insert("tester_table")
                           ->values(array(
                                "PAGE"=>$api,
                                "ip"=>$_SERVER['REMOTE_ADDR'],
                                "browser"=>$_SERVER['HTTP_USER_AGENT'],
                                "date"=>new Expression("now()"),
                                "val"=>http_build_query($_POST,'',', ')
                                ));
            $this->sql->prepareStatementForSqlObject($qry)->execute();
        }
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

    public function getMailForm($mail_key){
        $qry=$this->sql->select("master_mailform")->where(array("mailkey"=>$mail_key));
        $res=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        return $res;
    }

    public function getOperationInfo(){
        $qry=$this->sql->select("employee_info_1")->where(array("company_mail"=>$_SESSION['userInfo']['user_email']));
        $chk=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        $depart_code=$chk['depart_code'];
        $qry=$this->sql->select("master_depart")->where("concat(depart_first_code,depart_second_code,depart_third_code,depart_forth_code)='".$depart_code."'");
        $chks=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        if($chks['depart_name']=='総務・人事G' || $chks['depart_name']=='代表取締役'){
            return 'ok';
        }else{
            return 'no';
        }
    }


    public function getMySalaryInfo($p){
        $pwd=hash('sha256',$p['password'].'%gNgS!!%');
        $p['user_id']=str_replace("%40","@",$p['user_id']);

        $qry=$this->sql->select("employee_info_1")->where("company_mail='".urldecode($p['user_id'])."'");
        $qry->join("employee_info_app","employee_info_1.employee_idx=employee_info_app.employee_idx",array(),"INNER");
        $qry->where("(employee_info_app.password='".$pwd."'or employee_info_app.password='".$p['password']."')");
        $qry->where("(employee_type='1')");

        $res=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        if($res){
            $ret['status']='OK';
            $qry=$this->sql->select("employee_salary_info")->where(array(
                "employee_idx"=>$res['employee_idx'],
                "salary_start_date>='".date("Y-m-d",time()-60*60*24*365)."'"
            ))->order("salary_start_date desc")->limit(1);
            $sares = $this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            $qry=$this->sql->select("master_salary_masterdata")->where(array(
                "grade_id"=>$sares['grade_id'],
                "class_id"=>$sares['class_id'],
                "salary_end_date"=>null
            ))->order("grade_id asc")->order("class_id asc")->order(new Expression("cast(rank_id as SIGNED)"));
            $saires = $this->sql->prepareStatementForSqlObject($qry)->execute();
            $ret['data']=$saires;
            $ret['info']=$sares;
            return $ret;
        }else{
            $ret['status']='FAIL';
            return $ret;
        }

    }

    public function setCustomerProjectInfo($p){
        $pwd=hash('sha256',$p['password'].'%gNgS!!%');
        $p['user_id']=str_replace("%40","@",$p['user_id']);

        $qry=$this->sql->select("employee_info_1")->where("company_mail='".urldecode($p['user_id'])."'");
        $qry->join("employee_info_app","employee_info_1.employee_idx=employee_info_app.employee_idx",array(),"INNER");
        $qry->where("(employee_info_app.password='".$pwd."'or employee_info_app.password='".$p['password']."')");

        $res=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        if($res){

            $qry=$this->sql->select("project_info")->where(array(
                "(project_no='".$p['com_id']."' or project_code='".$p['com_id']."')",
            ));
            $chk1 = $this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            $qry=$this->sql->select("project_history")->where(array(
                "project_no"=>$chk1['project_no'],
                "start_date"=>$p['start_date'],
                "end_date"=>$p['end_date'],
            ));
            $chk = $this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            if($chk['employee_idx']==''){
                $ret=false;
                $ret['status']='FAIL';
                $ret['errorcode']="NOT_EXISTS_PROJECT";

            }else{


                $qry=$this->sql->select("employee_project_custom_info")->where(array(
                    "employee_idx"=>$res['employee_idx'],
                    "com_id"=>$p['com_id'],
                    "start_date"=>$p['start_date'],
                    "end_date"=>$p['end_date'],
                ));
                $chk = $this->sql->prepareStatementForSqlObject($qry)->execute()->current();
                if($chk['employee_idx']!=''){
                    $qry = $this->sql->update("employee_project_custom_info")->set(array(
                        "work_start_time"=>$p['work_start_time'],
                        "work_end_time"=>$p['work_end_time'],
                        "break_start_time"=>$p['break_start_time'],
                        "break_end_time"=>$p['break_end_time'],
                        "break_start_time_2"=>$p['break_start_time_2'],
                        "break_end_time_2"=>$p['break_end_time_2'],
                        "break_start_time_3"=>$p['break_start_time_3'],
                        "break_end_time_3"=>$p['break_end_time_3'],
                        "break_start_time_4"=>$p['break_start_time_4'],
                        "break_end_time_4"=>$p['break_end_time_4'],
                        "project_place"=>$p['project_place'],
                        "flex_time"=>$p['flex_time'],
                        "telework"=>$p['telework'],
                        "wdate"=>date("Y-m-d H:i:s"),
                    ))->where(array(
                        "employee_idx"=>$res['employee_idx'],
                        "com_id"=>$p['com_id'],
                        "start_date"=>$p['start_date'],
                        "end_date"=>$p['end_date'],
                    ));
                    $this->sql->prepareStatementForSqlObject($qry)->execute();
                }else{
                    $qry = $this->sql->insert("employee_project_custom_info")->values(array(
                        "employee_idx"=>$res['employee_idx'],
                        "com_id"=>$p['com_id'],
                        "start_date"=>$p['start_date'],
                        "end_date"=>$p['end_date'],
                        "work_start_time"=>$p['work_start_time'],
                        "work_end_time"=>$p['work_end_time'],
                        "break_start_time"=>$p['break_start_time'],
                        "break_end_time"=>$p['break_end_time'],
                        "break_start_time_2"=>$p['break_start_time_2'],
                        "break_end_time_2"=>$p['break_end_time_2'],
                        "break_start_time_3"=>$p['break_start_time_3'],
                        "break_end_time_3"=>$p['break_end_time_3'],
                        "break_start_time_4"=>$p['break_start_time_4'],
                        "break_end_time_4"=>$p['break_end_time_4'],
                        "telework"=>$p['telework'],
                        "wdate"=>date("Y-m-d H:i:s"),
                    ));
                    $this->sql->prepareStatementForSqlObject($qry)->execute();
                }

                $qry=$this->sql->select("employee_project_custom_info")->where(array(
                    "employee_idx"=>$res['employee_idx'],
                    "com_id"=>$p['com_id'],
                    "start_date"=>$p['start_date'],
                    "end_date"=>$p['end_date'],
                ));
                $chk = $this->sql->prepareStatementForSqlObject($qry)->execute()->current();

                $ret['status']='OK';
                $ret['data']=$chk;
            }
        }else{
            $ret=false;
            $ret['status']='FAIL';
            $ret['errorcode']="AUTHENTICATION_ERROR";

        }
        return $ret;
    }



    public function getCustomerProjectInfo($p){
        $pwd=hash('sha256',$p['password'].'%gNgS!!%');
        $p['user_id']=str_replace("%40","@",$p['user_id']);

        $qry=$this->sql->select("employee_info_1")->where("company_mail='".urldecode($p['user_id'])."'");
        $qry->join("employee_info_app","employee_info_1.employee_idx=employee_info_app.employee_idx",array(),"INNER");
        $qry->where("(employee_info_app.password='".$pwd."'or employee_info_app.password='".$p['password']."')");

        $res=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        if($res){

            $qry=$this->sql->select("project_info")->where(array(
                "(project_no='".$p['com_id']."' or project_code='".$p['com_id']."')",
            ));
            $chk1 = $this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            $qry=$this->sql->select("project_history")->where(array(
                "project_no"=>$chk1['project_no'],
                "start_date"=>$p['start_date'],
                "end_date"=>$p['end_date'],
            ));
            $chk = $this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            if($chk['employee_idx']==''){
                $ret=false;
                $ret['status']='FAIL';
                $ret['errorcode']="NOT_EXISTS_PROJECT";

            }else{

                $qry=$this->sql->select("employee_project_custom_info")->where(array(
                    "employee_idx"=>$res['employee_idx'],
                    "com_id"=>$p['com_id'],
                    "start_date"=>$p['start_date'],
                    "end_date"=>$p['end_date'],
                ));
                $chk = $this->sql->prepareStatementForSqlObject($qry)->execute()->current();
                if($chk['employee_idx']!=''){
                    $ret['status']='OK';
                    $ret['data']=$chk;
                }else{
                    $ret['status']='FAIL';
                    $ret['errorcode']="NOT_CUSTOM_DATA";
                }
            }
        }else{
            $ret=false;
            $ret['status']='FAIL';
            $ret['errorcode']="AUTHENTICATION_ERROR";

        }
        return $ret;
    }

    public function saveApplicationChange($params){
        $qry=$this->sql->select("application_data")->where(array("idx"=>$params['idx']));
        $rchk=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        $rchk['logdate']=date("Y-m-d H:i:s");
        $qry=$this->sql->insert("application_data_log")->values($rchk);
        $this->sql->prepareStatementForSqlObject($qry)->execute();

        $qry=$this->sql->update("application_data")->set(array(
            "paid_status"   =>$params['paid_status'],
            "paid_comment"  =>$params['paid_comment'],
            "paid_executer" =>$params['paid_executer'],
            "paid_date"     =>$params['paid_date'],
            "udate"         =>$params['udate'],
            "expirydate"    =>$params['expirydate'],
            "password"      =>$params['password'],
            "filename"      =>$params['filename'],
        ))->where(array("idx"=>$params['idx']));
        return $this->sql->prepareStatementForSqlObject($qry)->execute();
    }

    public function getapplicationhistory($idx){
        $qry=$this->sql->select("application_data_log")->where("idx='".$idx."'")->order("idx asc");
        $qry->join("employee_info_1","employee_info_1.employee_idx=application_data_log.paid_executer",array("executer_name"=>new Expression("concat(employee_name_kanji_1,' ',employee_name_kanji_2)")),"left");
        $qry->where("paid_status='3'");
        $res=$this->sql->prepareStatementForSqlObject($qry)->execute();
        $rr=[];
        foreach($res as $r){
            $rr[]=$r;
        }
        $qry=$this->sql->select("application_data")->where("idx='".$idx."'");
        $qry->join("employee_info_1","employee_info_1.employee_idx=application_data.paid_executer",array("executer_name"=>new Expression("concat(employee_name_kanji_1,' ',employee_name_kanji_2)")),"left");
        $res=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        $rr[]=$res;
        return $rr;
    }


    public function setapplicationstatus($p){
        $qry=$this->sql->select("application_data")->where(array("idx"=>$p['idx']));
        $rchk=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();

        $employee_idx=$this->getuserid($_SESSION['userInfo']['user_email']);

        $rchk['logdate']=date("Y-m-d H:i:s");
        $qry=$this->sql->insert("application_data_log")->values($rchk);
        $this->sql->prepareStatementForSqlObject($qry)->execute();

        $qry=$this->sql->update("application_data")->set(array(
            "paid_status"=>$p['paid_status'],
            "paid_date"=>$p['paid_date'],
            "paid_comment"=>$p['paid_comment'],
            "paid_executer"=>$employee_idx,
            "udate"=>date("Y-m-d H:i:s"),
        ))->where(array("idx"=>$p['idx']));
        return $this->sql->prepareStatementForSqlObject($qry)->execute();
    }


    public function getApplication($par){
        $qry=$this->sql->select("application_data")->columns(array(
            "idx"=>"idx",
            "employee_idx"=>"employee_idx",
            "from"=>"from",
            "to"=>"to",
            "wdate"=>"wdate",
            "kubun"=>"kubun",
            "comment"=>"comment",
            "paid_status"=>"paid_status",
            "paid_date"=>"paid_date",
            "paid_comment"=>"paid_comment",
        ));
        $qry->join("employee_info_1","employee_info_1.employee_idx=application_data.employee_idx",array("employeename"=>new Expression("concat(employee_name_kanji_1,' ',employee_name_kanji_2)")),"left");
        $qry->where(array("idx"=>$par['idx']));
        $res=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();

        $qry=$this->sql->select("employee_info_1")->columns(array("employeename"=>new Expression("concat(employee_name_kanji_1,' ',employee_name_kanji_2)"),"employeename_eng"=>new Expression("concat(employee_name_eng_1,' ',employee_name_eng_2)"),"employeename_kana"=>new Expression("concat(employee_name_kana_1,' ',employee_name_kana_2)"),"hire_date"=>"hire_date","depart_code"=>"depart_code","company_mail"=>"company_mail"));
        $qry->join("master_position","employee_info_1.position_code=master_position.position_code",array("position_name"=>"position_name"),"INNER");
        $qry->where(array("employee_info_1.employee_idx"=>$res['employee_idx']));
        $res_temp=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        $res['username']=$res_temp;

        $qry=$this->sql->select("master_position")->order("position_code asc");
        $res_temp=$this->sql->prepareStatementForSqlObject($qry)->execute();
        $res['position_default']=$res_temp;

        $qry=$this->sql->select("master_depart");
        $qry->where("depart_first_code='".substr($res['username']['depart_code'],0,3)."' and depart_second_code='000' and depart_third_code='000'");
        $res_temp=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        $res['username']['depart_name']=$res_temp['depart_name'];

        $qry=$this->sql->select("employee_info_2");
        $qry->where("employee_idx='".$res['employee_idx']."'");
        $res_temp=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        $res['user_address']=$res_temp;

        $qry=$this->sql->select("employee_info_app");
        $qry->where("employee_idx='".$res['employee_idx']."'");
        $res_temp=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        $res['token']=$res_temp['token'];

        if($res['kubun']=='2'){
            $motodir=scandir($_SERVER['DOCUMENT_ROOT'].'/../data/withholdingslip/');
            $exists_ws=[];
            foreach($motodir as $m){
                if(mb_substr($m,0,2,'UTF-8')=='源泉'){
                    /* メニュー削除
                        作成：林
                        削除：朴夏成
                        削除日：2024/02/13
                    */

                    /* 修正前：
                    if(strstr($m,str_replace(" ","",$res['username']['employeename']))){
                    */

                    /* 修正後： */
                    if(@strstr($m, str_replace(" ", "", $res["username"]["employeename"]))) {
                    /* ここまで */
                    
                        $me['filename']=$m;
                        $me['year']=mb_substr($m,2,4);
                        $me['exists']=false;
                        $exists_ws[]=$me;
                    }
                }
            }
            $res['ws']=$exists_ws;
        }
        return $res;
    }

    public function getExpiredApplicationFileList(){
        $qry=$this->sql->select("application_data")->where("left(expirydate,10)='".date("Y-m-d",time()-60*60*24)."'");
        $res=$this->sql->prepareStatementForSqlObject($qry)->execute();
        $rr=[];
        foreach($res as $r){
            $rr[]=$r;
        }
        return $rr;
    }

    public function getApplicationList($par){
        $qry=$this->sql->select("application_data")->columns(array(
            "idx"=>"idx",
            "employee_idx"=>"employee_idx",
            "from"=>"from",
            "to"=>"to",
            "wdate"=>"wdate",
            "kubun"=>"kubun",
            "comment"=>"comment",
            "paid_status"=>"paid_status",
            "paid_date"=>"paid_date",
            "paid_comment"=>"paid_comment",
            "histories"=>new Expression("(select count(*) from application_data_log where idx=application_data.idx and paid_status='3')")
        ));
        $qry->join("employee_info_1","employee_info_1.employee_idx=application_data.employee_idx",array("employeename"=>new Expression("concat(employee_name_kanji_1,' ',employee_name_kanji_2)")),"left");
        $qry->where("del_flg='n'");

        $qry->where("kubun='".$par['kubun']."'");

        if($par['employee_idx']!=''){
            $qry->where("application_data.employee_idx='".$par['employee_idx']."'");
        }

        if($par['employee_search']!=''){
            $qry->where("
                concat(
                    employee_info_1.employee_name_kanji_1,' ',
                    employee_info_1.employee_name_kanji_2,' ',
                    employee_info_1.employee_name_kana_1,' ',
                    employee_info_1.employee_name_kana_2,' ',
                    employee_info_1.employee_name_eng_1,' ',
                    employee_info_1.employee_name_eng_2,'',

                    employee_info_1.employee_name_kanji_1,'',
                    employee_info_1.employee_name_kanji_2,'',
                    employee_info_1.employee_name_kana_1,'',
                    employee_info_1.employee_name_kana_2,'',
                    employee_info_1.employee_name_eng_1,'',
                    employee_info_1.employee_name_eng_2
                ) like '%".$par['employee_search']."%'");
        }

        if($par['sort']==''){
            $qry->order("idx desc");
        }else{
            $psort=explode("_",$par['sort']);
            $qry->order($psort[0]." ".$psort[1]);
        }


        switch($par['datatype']){
            case "executed": $qry->where("paid_status in(3,4)"); break;
            case "all": break;
            case "notexexcuted": $qry->where("paid_status in(1)"); break;
            case "wait": $qry->where("paid_status in(2)"); break;
            case "complete": $qry->where("paid_status in(3)"); break;
            case "failed": $qry->where("paid_status in(4)"); break;
            default: $qry->where("paid_status in(1,2)"); break;
        }

//            default: $qry->where("paid_status in(1,2)"); break;


        $paginatorAdapter = new DbSelect($qry,$this->adapter);
        $return = new Paginator($paginatorAdapter);
        return $return;
    }










    public function setReceiptStatus($p){
        $qry=$this->sql->select("receipt_data")->where(array("idx"=>$p['idx']));
        $rchk=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();

        $employee_idx=$this->getuserid($_SESSION['userInfo']['user_email']);

        $rchk['logdate']=date("Y-m-d H:i:s");
        $qry=$this->sql->insert("receipt_data_log")->values($rchk);
        $this->sql->prepareStatementForSqlObject($qry)->execute();

        $qry=$this->sql->update("receipt_data")->set(array(
            "paid_status"=>$p['paid_status'],
            "paid_date"=>$p['paid_date'],
            "paid_comment"=>$p['paid_comment'],
            "paid_executer"=>$employee_idx,
            "udate"=>date("Y-m-d H:i:s"),
        ))->where("idx='".$p['idx']."'");
        return $this->sql->prepareStatementForSqlObject($qry)->execute();
    }

    public function setReceipt($p){
        $employee_idx=$this->getuserid($p['user_id']);
        unset($data);
        $data['employee_idx']=$employee_idx;
        if($p['del_flg']!='y'){
            $data['kubun']=$p['kubun'];
            $data['wdate']=$p['wdate'];
            $data['amount']=$p['amount'];
            $data['comment']=$p['comment'];
        }
        $data['del_flg']=$p['del_flg'];
        $data["udate"]=date("Y-m-d H:i:s");

        // if($p['idx']==''){
        //     $qry=$this->sql->select("receipt_data")->where(array("employee_idx"=>$employee_idx,"wdate"=>$p['wdate'],"seq"=>$p['seq']));
        //     $chk=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        //     if($chk['idx']){
        //         $ret['execute_status']='failed';
        //         $ret['error_code']="ERROR CANT INSERT : ALEADY EXISTS DATA (same data exists : USER_ID,WDATE,SEQ)";
        //         return $ret;
        //     }
        // }


        if($_FILES['receipt_photo']['tmp_name']!=''){
            @mkdir($_SERVER['DOCUMENT_ROOT'].'/temp');
            @mkdir($_SERVER['DOCUMENT_ROOT'].'/temp/receipt');
            $url='/temp/receipt/';
            $filename=date("YmdHis").rand(111111,999999);
            $uf=$url.$filename;
            // print_r($_FILES['receipt_photo']);
            move_uploaded_file($_FILES['receipt_photo']['tmp_name'], $_SERVER['DOCUMENT_ROOT'].$url.$filename);
        }

        if($p['idx']!=''){
            $qry=$this->sql->select("receipt_data")->where(array("idx"=>$p['idx']));
            $rchk=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            if($rchk['employee_idx']!=$employee_idx){
                $ret['execute_status']='failed';
                $ret['error_code']="ERROR CANT UPDATE : NOT REGISTER";
                return $ret;
            }
            if($rchk['paid_status']=='3'){
                $ret['execute_status']='failed';
                $ret['error_code']="ERROR CANT UPDATE & DELETE : COMPLETE STATUS = 3";
                return $ret;
            }
            if($rchk['paid_status']=='4' && $p['del_flg']=='y'){
                $ret['execute_status']='failed';
                $ret['error_code']="ERROR CANT DELETE : COMPLETE STATUS = 4";
                return $ret;
            }

            // $qry=$this->sql->select("receipt_data")->where(array("employee_idx"=>$employee_idx,"wdate"=>$p['wdate'],"seq"=>$p['seq']))->where("idx!='".$p['idx']."'");
            // $chk=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            // if($chk['idx']){
            //     $ret['execute_status']='failed';
            //     $ret['error_code']="ERROR CANT UPDATE : ALEADY EXISTS DATA (same data exists : USER_ID,WDATE,SEQ)";
            //     return $ret;
            // }
            if($_FILES['receipt_photo']['tmp_name']!=''){
                $data['photourl']=$filename;
            }

            $qry=$this->sql->update("receipt_data")->set($data)->where(array("idx"=>$p['idx']));
            if($this->sql->prepareStatementForSqlObject($qry)->execute()){
                $rchk['logdate']=date("Y-m-d H:i:s");
                $qry=$this->sql->insert("receipt_data_log")->values($rchk);
                $this->sql->prepareStatementForSqlObject($qry)->execute();
                $ret['execute_status']='ok';
                if($_FILES['receipt_photo']['tmp_name']!=''){
                    @mkdir($_SERVER['DOCUMENT_ROOT'].'/../data/receipt');
                    @copy($_SERVER['DOCUMENT_ROOT'].$url.$filename,$_SERVER['DOCUMENT_ROOT'].'/../data/receipt/'.$filename);
                    @unlink($_SERVER['DOCUMENT_ROOT'].$url.$filename);
                }

                $username=$this->getEmployeeName($data);
                $ret['name']=$username['employee_name_kanji_1']." ".$username['employee_name_kanji_2'];
            }
        }else{
            $data['photourl']=$filename;
            $qry=$this->sql->insert("receipt_data")->values($data);
            if($this->sql->prepareStatementForSqlObject($qry)->execute()){
                $ret['execute_status']='ok';
                copy($_SERVER['DOCUMENT_ROOT'].$url.$filename,$_SERVER['DOCUMENT_ROOT'].'/../data/receipt/'.$filename);
                @unlink($_SERVER['DOCUMENT_ROOT'].$url.$filename);

                $username=$this->getEmployeeName($data);
                $ret['name']=$username['employee_name_kanji_1']." ".$username['employee_name_kanji_2'];
            }else{
                $ret['execute_status']='failed';
                $ret['error_code']='ERROR CANT INSERT';
                return $ret;
            }
        }
        // $data['photourl']=$p['photourl'];

        $qry=$this->sql->select("receipt_data")->where(array("employee_idx"=>$employee_idx))->order("idx asc");
        $qry->where("del_flg='n'");
        $rows=$this->sql->prepareStatementForSqlObject($qry)->execute();
        $row=[];
        foreach($rows as $r){
            $row[]=$r;
        }
        $ret['list']=$row;


        return $ret;
        // $qry=$this->sql->insert("")
    }

    public function getReceiptHistory($idx){
        $qry=$this->sql->select("receipt_data_log")->where("idx='".$idx."'")->order("idx asc");
        $qry->join("employee_info_1","employee_info_1.employee_idx=receipt_data_log.paid_executer",array("executer_name"=>new Expression("concat(employee_name_kanji_1,' ',employee_name_kanji_2)")),"left");
        $qry->where("paid_status in(3,4)");
        $qry->where("del_flg='n'");
        $res=$this->sql->prepareStatementForSqlObject($qry)->execute();
        $rr=[];
        foreach($res as $r){
            $rr[]=$r;
        }
        $qry=$this->sql->select("receipt_data")->where("idx='".$idx."'");
        $qry->join("employee_info_1","employee_info_1.employee_idx=receipt_data.paid_executer",array("executer_name"=>new Expression("concat(employee_name_kanji_1,' ',employee_name_kanji_2)")),"left");
        $res=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        $rr[]=$res;
        return $rr;
    }


    public function getReceiptAPI($p){
        $qry=$this->sql->select("receipt_data")->order("idx asc");
        $qry->where("del_flg='n'");
        $qry->where(array("idx"=>$p));
        $rows=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();

        $qry=$this->sql->select("employee_info_app")->where("employee_idx='".$rows['employee_idx']."'");
        $userrows=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        $qry=$this->sql->select("employee_info_1")->where("employee_idx='".$rows['employee_idx']."'");
        $userrows2=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        $rows['token']=$userrows['token'];
        $rows['compnay_mail']=$userrows2['compnay_mail'];

        return $rows;
    }


    public function getReceipt($p){
        $employee_idx=$this->getuserid($p['user_id']);
        unset($data);

        $chks=$this->checkAttendanceSimple($p);
        if($chks['employee_idx']==''){
            $ret['execute_status']='failed';
            $ret['error_code']="ERROR CANT LOGIN : NO MATCH MEMBER IDPW";
            return $ret;
        }

        $ret['execute_status']='ok';
        $qry=$this->sql->select("receipt_data")->order("idx asc");
        $qry->where("del_flg='n'");
        if($p['idx']!=''){
            $qry->where(array("employee_idx"=>$employee_idx,"idx"=>$p['idx']));
        }else{
            $qry->where(array("employee_idx"=>$employee_idx));
        }
        $rows=$this->sql->prepareStatementForSqlObject($qry)->execute();
        $row=[];
        foreach($rows as $r){
            $row[]=$r;
        }
        $ret['list']=$row;


        return $ret;
    }






    public function getVersion($p){
        $pos=explode(" ",$p['os']);
        $p['os']=$pos[0];
        $qry=$this->sql->select("app_version")->where("os='".strtoupper($p['os'])."' order by release_date desc limit 1");
        $res=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        return $res;
    }

    public function checkAttendanceAppLogin($p){
        $pwd=hash('sha256',$p['password'].'%gNgS!!%');
        $qry=$this->sql->select("employee_info_1")->where(array("company_mail"=>$p['user_id']));
        $qry->join("employee_info_app","employee_info_1.employee_idx=employee_info_app.employee_idx",array("holidays"=>"holidays","holidays_prevyear"=>"holidays_prevyear"),"INNER");
        $qry->where("(employee_info_app.password='".$pwd."'or employee_info_app.password='".$p['password']."') and work_status!=4");


        $qry->join("master_position","master_position.position_code=employee_info_1.position_code",array("position_name"=>"position_name"),"LEFT");


        $res=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();

        $user['employee']['employee_name']=$res['employee_name_kanji_1'].$res['employee_name_kanji_2'];
        $user['employee']['employee_idx']=$res['employee_idx'];
        $user['employee']['holiday_days']=$res['holidays'];
        $user['employee']['holiday_days_prevyear']=(!$res['holidays_prevyear'])?"0":$res['holidays_prevyear'];
        $user['employee']['join_date']=date("Ymd",strtotime($res['hire_date']."125959"));
        $user['employee']['employee_type']=$res['employee_type'];


        for($i=1;$i<=5;$i++){
            if($res['mid_consent_id_'.$i]!=''){
                $qry=$this->sql->select("employee_info_1")->columns(array("name"=>new Expression("concat(employee_name_kanji_1,' ',employee_name_kanji_2)"),"idx"=>"employee_idx"))->where("employee_idx='".$res['mid_consent_id_'.$i]."'");
                $conres=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
                $consenter['mid_consenter_'.$i]=$conres;
            }
            if($res['last_consent_id_'.$i]!=''){
                $qry=$this->sql->select("employee_info_1")->columns(array("name"=>new Expression("concat(employee_name_kanji_1,' ',employee_name_kanji_2)"),"idx"=>"employee_idx"))->where("employee_idx='".$res['last_consent_id_'.$i]."'");
                $conres=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
                $consenter['last_consenter_'.$i]=$conres;
            }
        }



        $qry=$this->sql->select("master_paymentmanager")->where(array("idx"=>"1"));
        $qry->join("employee_info_1","master_paymentmanager.first_manager_employee_idx=employee_info_1.employee_idx",array("employee_name_kanji_1"=>"employee_name_kanji_1","employee_name_kanji_2"=>"employee_name_kanji_2"),"INNER");
        $qry->where(array(
            "employee_info_1.work_status"=>"0",
        ));
        $payment_manager = $this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        $payment_manager['employee_idx']=$payment_manager['first_manager_employee_idx'];
        if($payment_manager['idx']==''){
            $qry=$this->sql->select("master_paymentmanager")->where(array("idx"=>"1"));
            $qry->join("employee_info_1","master_paymentmanager.second_manager_employee_idx=employee_info_1.employee_idx",array("employee_idx"=>"employee_idx","employee_name_kanji_1"=>"employee_name_kanji_1","employee_name_kanji_2"=>"employee_name_kanji_2"),"INNER");
            $qry->where(array(
                "employee_info_1.work_status"=>"0",
            ));
            $payment_manager = $this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            $payment_manager['employee_idx']=$payment_manager['second_manager_employee_idx'];
        }

        $pm['idx']=$payment_manager['employee_idx'];
        $pm['name']=$payment_manager['employee_name_kanji_1']." ".$payment_manager['employee_name_kanji_2'];
        $consenter['payment_consenter']=$pm;



        $user['employee']['consenter']=$consenter;




        $qry=$this->sql->select("master_depart")->where(array("depart_first_code"=>substr($res['depart_code'],0,3)));
        $cret = $this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        $user['employee']['depart1_name'] = $cret['depart_name'];

        if(substr($res['depart_code'],0,3)=='001'){
            $user['employee']['officer_type']='y';
        }else{
            $user['employee']['officer_type']='n';
        }


        if(substr($res['depart_code'],3,3)!='000'){
            $qry=$this->sql->select("master_depart")->where(array("depart_first_code"=>substr($res['depart_code'],0,3),"depart_second_code"=>substr($res['depart_code'],3,3)));
            $cret = $this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            $user['employee']['depart2_name'] = $cret['depart_name'];
        }else{
            $user['employee']['depart2_name'] = '';
        }

        if(substr($res['depart_code'],6,3)!='000'){
            $qry=$this->sql->select("master_depart")->where(array("depart_first_code"=>substr($res['depart_code'],0,3),"depart_second_code"=>substr($res['depart_code'],3,3),"depart_third_code"=>substr($res['depart_code'],6,3)));
            $cret = $this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            $user['employee']['depart3_name'] = $cret['depart_name'];
        }else{
            $user['employee']['depart3_name'] = '';
        }

        if(substr($res['depart_code'],9,3)!='000'){
            $qry=$this->sql->select("master_depart")->where(array("depart_first_code"=>substr($res['depart_code'],0,3),"depart_second_code"=>substr($res['depart_code'],3,3),"depart_third_code"=>substr($res['depart_code'],6,3),"depart_forth_code"=>substr($res['depart_code'],6,3)));
            $cret = $this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            $user['employee']['depart4_name'] = $cret['depart_name'];
        }else{
            $user['employee']['depart4_name'] = '';
        }


        $user['employee']['position']=$res['position_name'];
        $user['employee']['photo']="https://".$_SERVER['HTTP_HOST']."/member_face/".$res['employee_idx'];
        if(!is_file($_SERVER['DOCUMENT_ROOT']."/member_face/".$res['employee_idx'])){
            $ret['photo'] = "http://managehome.gngservice.jp/img/user_profile.png";    
        }

        
        $user['employee_company'] = array(
            "company_title"=>$this->config['corp']['name'],
            "company_address1"=>$this->config['corp']['address1'],
            "company_address2"=>$this->config['corp']['address2'],
            "company_postal_code"=>$this->config['corp']['zipcode'],
            "company_tel"=>$this->config['corp']['tel'],
            "company_fax"=>$this->config['corp']['fax']
        );


        $qry=$this->sql->select("employee_salary_evaluation_info")->where(array("employee_idx"=>$res['employee_idx'],"salary_year>='".date("Y",time()-60*60*24*365)."'"))->order("salary_year desc")->limit(1);
        $salary_info = $this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        unset($salary_info['employee_idx']);
        unset($salary_info['first_half_evaluation_detail']);
        unset($salary_info['second_half_evaluation_detail']);
        $user['employee']['salary_evaluation_info'] = $salary_info;


        $qry=$this->sql->select("employee_salary_info")->where(array("employee_idx"=>$res['employee_idx'],"salary_start_date>='".date("Y",time()-60*60*24*365)."'"))->order("salary_start_date desc")->limit(1);
        $salary_info = $this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        unset($salary_info['employee_idx']);

        $qry=$this->sql->select("master_salary_level")->where(array("grade_id"=>$salary_info['grade_id'],"grade_end_date is null"));
        $grade_info = $this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        unset($salary_info['employee_idx']);
        unset($salary_info['salary_end_date']);


        $salary_info['grade_min_date'] = $grade_info['grade_min_date'];
        $user['employee']['salary_info'] = $salary_info;




        $qry=$this->sql->select("master_holiday")->columns(array("date"=>"holiday_date","name"=>"holiday_name","type"=>"holiday_type"))->where("holiday_date>='".date("Y-01-01",time()-60*60*24*365)."' and holiday_date<='".date("Y-12-31",time()+60*60*24*365)."'");
        $hres=$this->sql->prepareStatementForSqlObject($qry)->execute();
        $hh=[];
        foreach($hres as $h){
            $hh[]=$h;
        }
        $user['holidays']=$hh;

        if($res['employee_idx']!=''){
            if($p['token']!=''){
                $update_data['token']=$p['token'];
            }
            if($p['os']!=''){
                $update_data['os']=$p['os'];
            }
            if($p['app_version']!=''){
                $update_data['app_version']=$p['app_version'];
            }
            if($update_data!=''){
                $qry=$this->sql->update("employee_info_app")->set($update_data)->where("employee_idx='".$res['employee_idx']."'");
                $this->sql->prepareStatementForSqlObject($qry)->execute();
            }
            $new_auth_code = $this->random_str(30);
            $qry=$this->sql->update("employee_info_app")->set(array("namecard_auth_code"=>$new_auth_code))->where(array("employee_idx"=>$res['employee_idx']));
            $this->sql->prepareStatementForSqlObject($qry)->execute();
            $user['employee']['namecard_auth_code']=$new_auth_code;
            $user['employee']['auth_key']=$user['employee']['namecard_auth_code'];
            unset($user['employee']['namecard_auth_code']);



            $qry=$this->sql->insert("commute_login_log")
                           ->values(array(
                                "employee_idx"=>$res['employee_idx'],
                                "ip"=>$_SERVER['REMOTE_ADDR'],
                                "os"=>$p['os'],
                                "app_version"=>$p['app_version'],
                                "wdate"=>new Expression("now()"),
                                "login_result"=>"success"
                             ));
            $this->sql->prepareStatementForSqlObject($qry)->execute();

            $qry=$this->sql->select("project_history")->where("employee_idx='".$res['employee_idx']."'");
            $wcfor=$this->sql->prepareStatementForSqlObject($qry)->execute();

            foreach($wcfor as $wcres){
                unset($wc);
                $wc['start_date']=$wcres['start_date'];
                $wc['end_date']=$wcres['end_date'];
                if($wcres['employee_idx']!=''){
                    $qry=$this->sql->select("project_info")->where("project_no='".$wcres['project_no']."'");
                    $cres=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
                    if($cres['project_code']!=''){
                        $wc['company']['com_id']=$cres['project_code'];
                    }else{
                        $wc['company']['com_id']=$cres['project_no'];
                    }
                    $wc['company']['project_no']=$cres['project_no'];
                    $wc['company']['com_name']=$cres['project_name'];
                    $wc['company']['work_min_time']=$cres['work_min_time'];
                    $wc['company']['work_max_time']=$cres['work_max_time'];
                    $wc['company']['project_place']=$cres['project_place'];
                    $wc['company']['start_time']=$cres['work_start_time'];
                    $wc['company']['end_time']=$cres['work_end_time'];
                    $wc['company']['lunch_time']=(strtotime("20200101".$cres['break_end_time']."00")-strtotime("20200101".$cres['break_start_time']."00"))/60;
                    $wc['company']['lunch_start_time']=$cres['break_start_time'];
                    $wc['company']['lunch_end_time']=$cres['break_end_time'];

                    $wc['company']['break_start_time']=$cres['break_start_time'];
                    $wc['company']['break_end_time']=$cres['break_end_time'];
                    $wc['company']['break_start_time_2']=$cres['break_start_time_2'];
                    $wc['company']['break_end_time_2']=$cres['break_end_time_2'];
                    $wc['company']['break_start_time_3']=$cres['break_start_time_3'];
                    $wc['company']['break_end_time_3']=$cres['break_end_time_3'];
                    $wc['company']['break_start_time_4']=$cres['break_start_time_4'];
                    $wc['company']['break_end_time_4']=$cres['break_end_time_4'];

                }

                $user['work_company'][]=$wc;
            }
        }else{
            $qry=$this->sql->select("employee_info_1")->where("company_mail='".$p['user_id']."'");
            $res2=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            if($res2['employee_idx']!=''){
                $qry=$this->sql->insert("commute_login_log")
                               ->values(array(
                                    "employee_idx"=>$res2['employee_idx'],
                                    "ip"=>$_SERVER['REMOTE_ADDR'],
                                    "os"=>$p['os'],
                                    "app_version"=>$p['app_version'],
                                    "wdate"=>new Expression("now()"),
                                    "login_result"=>"false"
                                 ));
                $this->sql->prepareStatementForSqlObject($qry)->execute();
            }
        }
        return $user;
    }

    public function updateAttandancePassword($p){
        $pwd=hash('sha256',$p['new_password'].'%gNgS!!%');
        $old_pwd=hash('sha256',$p['password'].'%gNgS!!%');

        $qry=$this->sql->select("employee_info_1");
        if(strstr($p['user_id'],'@')){
            $qry->where("company_mail='".$p['user_id']."'");
        }else{
            $qry->where("employee_idx='".$p['user_id']."'");
        }
        $qry->join("employee_info_app","employee_info_1.employee_idx=employee_info_app.employee_idx",array(),"INNER")
            ->where("(employee_info_app.password='".$old_pwd."' or employee_info_app.password='".$p['password']."')");
        $res=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        if($res['employee_idx']!=''){
            $qry=$this->sql->update("employee_info_app")->set(array("password"=>$pwd))->where("employee_idx='".$res['employee_idx']."'");
            return $res=$this->sql->prepareStatementForSqlObject($qry)->execute();
        }else{
            return false;
        }
    }

    public function checkAttendanceSimple($p){
        $pwd=hash('sha256',$p['password'].'%gNgS!!%');
        $qry=$this->sql->select("employee_info_1");
        if(strstr($p['user_id'],'@')){
            $qry->where("company_mail='".$p['user_id']."'");
        }else{
            $qry->where("employee_info_1.employee_idx='".$p['user_id']."'");
        }
        $qry->join("employee_info_app","employee_info_1.employee_idx=employee_info_app.employee_idx",array(),"INNER")
            ->where("(employee_info_app.password='".$pwd."' or employee_info_app.password='".$p['password']."')");
        $res=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        return $res;
    }

    public function loadWorkRecord($p){
        $employee_idx=$this->getuserid($p['user_id']);

        $qry=$this->sql->select("project_history")->where("employee_idx='".$employee_idx."'");
        $phres=$this->sql->prepareStatementForSqlObject($qry)->execute();
        foreach($phres as $pr){
            $qry=$this->sql->select("project_info")->where("project_no='".$pr['project_no']."'");
            $pres=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            if($pres['project_code']==$p['com_id'] || $pres['project_no']==$p['com_id']){
                $pj_no=$pres['project_no'];
            }
        }

        $reg_dates=substr("20".$p['year'],-4,4).substr("0".$p['month'],-2,2);
        $qry=$this->sql->select("commute_work_record")
            ->where("employee_idx='".$employee_idx."' and left(reg_date,6)='".$reg_dates."'")
            ->order("reg_date asc")->order("action asc");
        if($p['com_id']!=''){
            $qry->where("project_no='".$pj_no."'");
        }
        $res=$this->sql->prepareStatementForSqlObject($qry)->execute();
        if($res){
            $rr=[];
            foreach($res as $r){
                $qry=$this->sql->select("project_info")->where("project_no='".$r['project_no']."'");
                $pres=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
                if($pres['project_code']!=''){
                    $r['com_id']=$pres['project_code'];
                }else{
                    $r['com_id']=substr("000000".$pres['project_no'],-6,6);
                }
                if($r['action']=='2'){
                    $aparams['employee_idx']=$employee_idx;
                    $aparams['r']=$r;
                    $aparams['pres']=$pres;
                    $r['work_time']=$this->working_time_calc($aparams);
                }
                $rr[]=$r;
            }
            return $rr;
        }else{
            if(is_array($res)){
                return $rr;
            }else{
                return false;
            }
        }
    }

    public function getConsentEditable($p){
        $employee_idx=$this->getuserid($p['user_id']);
        /* 2023-04-24 現場ごとの報告を削除するため com_id を削除 */
        /* 2024-03-15 新規勤怠報告(11)を追加 */
        if($p['year']!=''){
            $search_month = $p['year'].substr("0".$p['month'],-2,2);
        }else{
            $search_month = $p['month'];
        }
        $qry=$this->sql->select("consent_info")->where("consent_id='".$employee_idx."' and (consent_type='01' or consent_type='11') and inside_column1='".$search_month."'")->order("consent_idx desc")->limit(1);
        /* 修正前 */
        /* $qry=$this->sql->select("consent_info")->where("consent_id='".$employee_idx."' and consent_type='01' and inside_column1='".$p['year'].substr("0".$p['month'],-2,2)."' and inside_column2='".$p['com_id']."'")->order("consent_idx desc")->limit(1); */
        $chks=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        $editable=true;
        if($chks['consent_status']=='1' || $chks['consent_status']=='2' || $chks['consent_status']=='3'){
            $editable=false;
        }
        return $editable;
    }


    public function working_time_calc($params){
        $employee_idx=$params['employee_idx'];
        $r=$params['r'];
        $pres=$params['pres'];
        $qry=$this->sql->select("commute_work_record")->where("employee_idx='".$employee_idx."' and reg_date='".$r['reg_date']."' and project_no='".$pres['project_no']."' and action='1'");
        $act1=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        $ee['start_time']=$act1['time'];
        $ee['end_time']=$r['time'];
        $ee['work_start_time']=$pres['work_start_time'];
        $ee['work_end_time']=$pres['work_end_time'];
        $ee['break_start_time']=$pres['break_start_time'];
        $ee['break_end_time']=$pres['break_end_time'];
        $ee['break_start_time_2']=$pres['break_start_time_2'];
        $ee['break_end_time_2']=$pres['break_end_time_2'];
        $ee['break_start_time_3']=$pres['break_start_time_3'];
        $ee['break_end_time_3']=$pres['break_end_time_3'];
        $ee['break_start_time_4']=$pres['break_start_time_4'];
        $ee['break_end_time_4']=$pres['break_end_time_4'];
        $ee=$this->calculation_eintai($ee,$r['reg_date']);
        $dates=$r['reg_date'];
        $ee['ls']=strtotime($dates.substr("0".$ee['start_time'],-6,6));

        if($ee['start_time']=="0" || $ee['start_time']=="000000"){ $ee['start_time']='000000'; }
        if($ee['end_time']=="0" || $ee['end_time']=="000000"){ $ee['end_time']='240000'; }

        if($ee['start_time']!=''){
            if($ee['end_time']>240000){
            // if($ee['end_time']>240000 && $ee['end_time']-240000>$ee['start_time']){
                $ee['end_time']=$ee['end_time']-240000;
                $ee['le']=strtotime(date("Ymd",strtotime($dates." 00:00:00")+60*60*24).substr("000000".$ee['end_time'],-6,6));
            }else{
                $ee['le']=strtotime($dates.substr("000000".$ee['end_time'],-6,6));
            }
        }else{
            $ee['le']=strtotime($dates.substr("000000".$ee['end_time'],-6,6));
        }
        return (((($ee['le']-$ee['ls'])-$ee['break_time'])-$ee['break_time_2'])-$ee['break_time_3'])-$ee['break_time_4'];
    }



    public function loadWorkRecord2024($p){
        $employee_idx=$this->getuserid($p['user_id']);
        $pj_no=$this->getprojectno($j['com_id'],$employee_idx);

        $qry = $this->sql->select("commute_work_record_2024")->where(array(
            "employee_idx"=>$employee_idx,
            "month"=>$p['month']
        ));
        if($j['com_id']!=''){
            $qry->where(array("project_no"=>$pj_no));
        }
        $res = $this->sql->prepareStatementForSqlObject($qry)->execute();
        $rr = [];
        foreach($res as $r){
            unset($jrow);
            $jrow['com_id'] = $r['project_no'];
            $jrow['date'] = $r['date'];
            $jrow['start_at'] = $r['start_at'];
            $jrow['end_at'] = $r['end_at'];
            $jrow['reason'] = $r['reason'];
            $jrow['is_telework'] = $r['is_telework'];
            $jrow['is_late'] = $r['is_late'];
            $jrow['is_early'] = $r['is_early'];
            $jrow['not_normal_start'] = $r['not_normal_start'];            
            $jrow['work_time_mins'] = $r['work_time_mins'];
            $jrow['rest_time_mins'] = $r['rest_time_mins'];
            $jrow['in_legal_overtime_mins'] = $r['in_legal_overtime_mins'];
            $jrow['out_legal_overtime_mins'] = $r['out_legal_overtime_mins'];
            $jrow['night_overtime_mins'] = $r['night_overtime_mins'];
            $jrow['holiday_overtime_mins'] = $r['holiday_overtime_mins'];
            $jrow['legal_holiday_overtime_mins'] = $r['legal_holiday_overtime_mins'];
            $jrow['holiday_night_overtime_mins'] = $r['holiday_night_overtime_mins'];
            $jrow['default_daily_work_mins'] = $r['default_daily_work_mins'];

           $rr[] = $jrow; 
        }

        $jdata = json_encode($rr);
        return $jdata;
    }


    public function editWorkRecord2024($p){
        $employee_idx=$this->getuserid($p['user_id']);
        $p['json']=str_replace("\n","",str_replace("\r","",($p['json'])));
        $jdata = (array) json_decode($p['json']);
        $ret = [];
        foreach($jdata as $jrow){
            $j = (array) $jrow;

            $pj_no=$this->getprojectno($j['com_id'],$employee_idx);

            $qry = $this->sql->select("commute_work_record_2024")->where(array(
                "employee_idx"=>$employee_idx,
                "project_no"=>$pj_no,
                "date"=>$j['date']
            ));
            $chk = $this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            $data = array(
                "start_at"=>$j['start_at'],
                "end_at"=>$j['end_at'],
                "reg_date"=>date("Y-m-d H:i:s"),
                "month"=>substr($j['date'],0,6),
                "reason"=>$j['reason'],
                "is_telework"=>$j['is_telework'],
                "is_late"=>$j['is_late'],
                "is_early"=>$j['is_early'],
                "not_normal_start"=>$j['not_normal_start'],
                "work_time_mins"=>$j['work_time_mins'],
                "rest_time_mins"=>$j['rest_time_mins'],
                "in_legal_overtime_mins"=>$j['in_legal_overtime_mins'],
                "out_legal_overtime_mins"=>$j['out_legal_overtime_mins'],
                "night_overtime_mins"=>$j['night_overtime_mins'],
                "holiday_overtime_mins"=>$j['holiday_overtime_mins'],
                "legal_holiday_overtime_mins"=>$j['legal_holiday_overtime_mins'],
                "holiday_night_overtime_mins"=>$j['holiday_night_overtime_mins'],
                "default_daily_work_mins"=>$j['default_daily_work_mins'],
            );

            if($j['delete']=='0'){
                if($chk['idx']!=''){
                    $qry = $this->sql->update("commute_work_record_2024")->set($data)->where(array(
                    "employee_idx"=>$employee_idx,
                    "project_no"=>$pj_no,
                    "date"=>$j['date']
                    ));
                    $res = $this->sql->prepareStatementForSqlObject($qry)->execute();
                }else{
                    $data['employee_idx']=$employee_idx;
                    $data['project_no']=$pj_no;
                    $data['date']=$j['date'];
                    $qry = $this->sql->insert("commute_work_record_2024")->values($data);
                    $res = $this->sql->prepareStatementForSqlObject($qry)->execute();
                }

                if($res){
                    unset($rets);
                    $rets['date']=$j['date'];
                    $rets['status']='OK';
                    $ret[]=$rets;
                }else{
                    unset($rets);
                    $rets['date']=$j['date'];
                    $rets['status']='FAIL';
                    $rets['error_code']="CAN'T_INSERT_WORK_RECORD";
                    $ret[]=$rets;
                }
            }else if($j['delete']=='1'){
                $qry = $this->sql->delete("commute_work_record_2024")->where(array(
                    "employee_idx"=>$employee_idx,
                    "project_no"=>$pj_no,
                    "date"=>$j['date']
                ));
                $res = $this->sql->prepareStatementForSqlObject($qry)->execute()->current();
                unset($rets);
                $rets['date']=$j['date'];
                $rets['status']='OK';
                $ret[]=$rets;
            }


        }
        return $ret;
    }


    public function editWorkRecord($p){
        $employee_idx=$this->getuserid($p['user_id']);
        $pj_no=$this->getprojectno($p['com_id'],$employee_idx);
        $data=array(
            "reg_date"=>$p['date'],
            "time"=>$p['time'],
            "action"=>$p['act_type'],
            "location"=>$p['location'],
            "lat"=>$p['lat'],
            "lon"=>$p['lon'],
            "reason"=>$p['reason'],
            "project_no"=>$pj_no,
            "edit_reason"=>$p['edit_reason'],
        );
        if($p['reg_time']!=''){
            $data['reg_time']=$p['reg_time'];
        }


        $qry=$this->sql->select("project_history")->where("employee_idx='".$employee_idx."' and (start_date<='".date("Ymd")."' and end_date>='".date("Ymd")."')");
        $chk_com=$this->sql->prepareStatementForSqlObject($qry)->execute();
        $com_id_exists=false;
        foreach($chk_com as $chcom){
            if($chcom['project_no']==$pj_no){
                $com_id_exists=true;
                $com_ids=$chcom['project_no'];
            }
        }
        if($com_id_exists==true){
            $data['project_no']=$com_ids;
        }else{
            // if(($p['delete']=='1' && $p['idx']=='')){
                $ret['error_code']="COM_ID_NOT_EXISTS";
                return $ret;
            // }
        }

        $qry=$this->sql->select("commute_work_record")->where(
            "employee_idx='".$employee_idx."' and project_no='".$pj_no."' and reg_date='".$data['reg_date']."' and action='".$data['action']."'");
        $res=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        if($res['idx']!='' && $p['idx']==''){
            $ret['error_code']="ALEADY_EXISTS_WORK_RECORD";
            return $ret;
        }

        if($p['idx']!=''){
            $qry=$this->sql->select("commute_work_record")->where(
                "employee_idx='".$employee_idx."' and idx='".$p['idx']."'");
            $res=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();

            if($res['idx']!=''){
                $qry=$this->sql->update("commute_work_record")->set($data)->where("idx='".$p['idx']."'");
                if($this->sql->prepareStatementForSqlObject($qry)->execute()){
                    $ret['idx']=$p['idx'];

                    $qry=$this->sql->select("commute_work_record")->where(
                        "employee_idx='".$employee_idx."' and idx='".$p['idx']."'");
                    $res=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();

                    if($p['act_type']=='2'){
                        $qry=$this->sql->select("project_info")->where("project_no='".$pj_no."'");
                        $pres=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
                        if($pres['project_code']!=''){
                            $r['com_id']=$pres['project_code'];
                        }else{
                            $r['com_id']=substr("000000".$pres['project_no'],-6,6);
                        }
                        $aparams['employee_idx']=$employee_idx;
                        $aparams['r']=$res;
                        $aparams['pres']=$pres;
                        $ret['work_time']=$this->working_time_calc($aparams);
                    }

                    $ret['status']='OK';
                    return $ret;
                }else{
                    $ret['error_code']="CAN'T_UPDATE_WORK_RECORD";
                    return $ret;
                }
            }else{
                $ret['error_code']='NO_EXISTS_WORK_RECORD';
                return $ret;
            }
        }else{
            $data['employee_idx']=$employee_idx;
            $qry=$this->sql->insert("commute_work_record")->values($data);
            $exe=$this->sql->prepareStatementForSqlObject($qry)->execute();
            if($exe){
                $ret['idx']=$this->adapter->getDriver()->getLastGeneratedValue();

                if($p['act_type']=='2'){
                    $qry=$this->sql->select("commute_work_record")->where(
                        "employee_idx='".$employee_idx."' and idx='".$ret['idx']."'");
                    $res=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();

                    $qry=$this->sql->select("project_info")->where("project_no='".$pj_no."'");
                    $pres=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
                    if($pres['project_code']!=''){
                        $r['com_id']=$pres['project_code'];
                    }else{
                        $r['com_id']=substr("000000".$pres['project_no'],-6,6);
                    }
                    $aparams['employee_idx']=$employee_idx;
                    $aparams['r']=$res;
                    $aparams['pres']=$pres;
                    $ret['work_time']=$this->working_time_calc($aparams);
                }

                $ret['status']='OK';
                return $ret;
            }else{
                $ret['error_code']="CAN'T_INSERT_WORK_RECORD";
                return $ret;
            }
        }
    }

    public function getToday($p){
        $employee_idx=$this->getuserid($p['user_id']);
        $qry=$this->sql->select("commute_work_record")->where("employee_idx='".$employee_idx."' and reg_date='".$p['date']."'")->order("action asc");
        $res=$this->sql->prepareStatementForSqlObject($qry)->execute();
        foreach($res as $r){
            if($r['action']=='1'){
                $today['in']=$r;
            }else if($r['action']=='2'){
                $today['out']=$r;
            }
        }

        $yes=date("Ymd",strtotime($p['date'])-60*60*24);
        $qry=$this->sql->select("commute_work_record")->where("employee_idx='".$employee_idx."' and reg_date='".$yes."'")->order("action asc");
        $res=$this->sql->prepareStatementForSqlObject($qry)->execute();
        foreach($res as $r){
            if($r['action']=='1'){
                $yesterday['in']=$r;
            }else if($r['action']=='2'){
                $yesterday['out']=$r;
            }
        }

        $qry=$this->sql->select("commute_holiday")->where("employee_idx='".$employee_idx."' and start_date<='".$p['date']."' and end_date>='".$p['date']."'");
        $tod_hol=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();

        $yes=date("Ymd",strtotime($p['date'])-60*60*24);
        $qry=$this->sql->select("commute_holiday")->where("employee_idx='".$employee_idx."' and start_date<='".$yes."' and end_date>='".$yes."'");
        $yes_hol=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();

        $r=[];
        if($today['in']['idx']!=''){
            $r['today']['in']['idx']=$today['in']['idx'];
            $r['today']['in']['time']=$today['in']['time'];
            $r['today']['in']['location']=$today['in']['location'];
            $r['today']['in']['lat']=$today['in']['lat'];
            $r['today']['in']['lon']=$today['in']['lon'];
            $r['today']['in']['reason']=$today['in']['reason'];
        }
        if($today['out']['idx']!=''){
            $r['today']['out']['idx']=$today['out']['idx'];
            $r['today']['out']['time']=$today['out']['time'];
            $r['today']['out']['location']=$today['out']['location'];
            $r['today']['out']['lat']=$today['out']['lat'];
            $r['today']['out']['lon']=$today['out']['lon'];
            $r['today']['out']['reason']=$today['out']['reason'];
        }
        if($tod_hol['idx']!=''){
            $r['today']['holiday']['idx']=$tod_hol['idx'];
            $r['today']['holiday']['start_date']=$tod_hol['start_date'];
            $r['today']['holiday']['end_date']=$tod_hol['end_date'];
            $r['today']['holiday']['holiday_type']=$tod_hol['holiday_type'];
            $r['today']['holiday']['uses_days']=$tod_hol['uses_days'];
            $r['today']['holiday']['reason']=$tod_hol['reason'];
        }

        if($yesterday['in']['idx']!=''){
            $r['yesterday']['in']['idx']=$yesterday['in']['idx'];
            $r['yesterday']['in']['time']=$yesterday['in']['time'];
            $r['yesterday']['in']['location']=$yesterday['in']['location'];
            $r['yesterday']['in']['lat']=$yesterday['in']['lat'];
            $r['yesterday']['in']['lon']=$yesterday['in']['lon'];
            $r['yesterday']['in']['reason']=$yesterday['in']['reason'];
        }
        if($yesterday['out']['idx']!=''){
            $r['yesterday']['out']['idx']=$yesterday['out']['idx'];
            $r['yesterday']['out']['time']=$yesterday['out']['time'];
            $r['yesterday']['out']['location']=$yesterday['out']['location'];
            $r['yesterday']['out']['lat']=$yesterday['out']['lat'];
            $r['yesterday']['out']['lon']=$yesterday['out']['lon'];
            $r['yesterday']['out']['reason']=$yesterday['out']['reason'];
        }
        if($yes_hol['idx']!=''){
            $r['yesterday']['holiday']['idx']=$yes_hol['idx'];
            $r['yesterday']['holiday']['start_date']=$yes_hol['start_date'];
            $r['yesterday']['holiday']['end_date']=$yes_hol['end_date'];
            $r['yesterday']['holiday']['holiday_type']=$yes_hol['holiday_type'];
            $r['yesterday']['holiday']['uses_days']=$yes_hol['uses_days'];
            $r['yesterday']['holiday']['reason']=$yes_hol['reason'];
        }
        return $r;
    }



    public function getAttandanceTickets($p){
        $employee_idx=$this->getuserid($p['user_id']);
        $qry=$this->sql->select("commute_ticket")->where("employee_idx='".$employee_idx."' and left(start_date,4)='".$p['year']."'")->order("start_date asc");
        $res['ticket']=$this->sql->prepareStatementForSqlObject($qry)->execute();

        $qry=$this->sql->select("employee_info_1")->where("employee_idx='".$employee_idx."'");
        $res['user']=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        return $res;
    }

    public function editAttandanceTicket($p){
        if($p['idx']==''){
            if($p['start_date']=='' || $p['category']=='' || $p['start_date']=='' || $p['month_range']=='' || $p['price']==''){
                return false;
            }

            $employee_idx=$this->getuserid($p['user_id']);
            $arr=array(
                "employee_idx"=>$employee_idx,
                "category"=>$p['category'],
                "start_date"=>$p['start_date'],
                "month_range"=>$p['month_range'],
                "price"=>$p['price'],
                "from_station"=>$p['from_station'],
                "to_station"=>$p['to_station'],
                "reg_date"=>date("Y-m-d H:i:s",strtotime($p['reg_date']))
            );
            if($p['img_url']!=''){
                $arr['img_url']=$p['img_url'];
            }

            $qry=$this->sql->insert("commute_ticket")->values($arr);
            $this->sql->prepareStatementForSqlObject($qry)->execute();
            return $this->adapter->getDriver()->getLastGeneratedValue();

        }else{
            if($p['delete']=='0' || $p['delete']=='2'){
                if($p['start_date']=='' || $p['category']=='' || $p['start_date']=='' || $p['month_range']=='' || $p['price']==''){
                    return false;
                }

                $arr=array(
                    "category"=>$p['category'],
                    "start_date"=>$p['start_date'],
                    "month_range"=>$p['month_range'],
                    "price"=>$p['price'],
                    "from_station"=>$p['from_station'],
                    "to_station"=>$p['to_station'],
                    "reg_date"=>date("Y-m-d H:i:s",strtotime($p['reg_date']))
                );
                if($p['img_url']!=''){
                    $arr['img_url']=$p['img_url'];
                }

                if($p['delete']=='2'){
                    unlink($_SERVER['DOCUMENT_ROOT'].'/../data/attendance/'.substr($p['reg_date'],0,4)."/".substr($p['reg_date'],4,2)."/".$p['reg_date']);
                    $arr['img_url']='';
                }

                $qry=$this->sql->update("commute_ticket")->set($arr)->where("idx='".$p['idx']."'");
                $this->sql->prepareStatementForSqlObject($qry)->execute();

                return $p['idx'];
            }else{
                $qry=$this->sql->select("commute_ticket")->where("idx='".$p['idx']."'");
                $delchk=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();


                $qry=$this->sql->delete("commute_ticket")->where("idx='".$p['idx']."'");
                $this->sql->prepareStatementForSqlObject($qry)->execute();

                $delchk['reg_date']=date("YmdHis",strtotime($delchk['reg_date']));
                @unlink($_SERVER['DOCUMENT_ROOT'].'/../data/attendance/'.substr($delchk['reg_date'],0,4)."/".substr($delchk['reg_date'],4,2)."/".$delchk['reg_date']);

                return $p['idx'];
            }
        }
    }

    public function getAttandanceHolidays($p){
        $employee_idx=$this->getuserid($p['user_id']);
        $qry=$this->sql->select("commute_holiday")->where("employee_idx='".$employee_idx."' and left(start_date,4)>'".date("Y",time()-60*60*24*365*10)."'")->order("start_date desc")->order("end_date desc");
        if($p['com_id']!=''){
            $pj_no=$this->getprojectno($p['com_id'],$employee_idx);
            $qry->where("project_no='".$pj_no."'");
        }
        $res['holiday']=$this->sql->prepareStatementForSqlObject($qry)->execute();

        $qry=$this->sql->select("employee_info_1")->where("employee_idx='".$employee_idx."'");
        $res['user']=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();

        $qry=$this->sql->select("employee_info_app")->where("employee_idx='".$employee_idx."'");
        $res['remain_holidays']=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        return $res;
    }


    public function editAttandanceHolidays($p){
        if($p['idx']==''){
            if($p['start_date']=='' || $p['end_date']=='' || $p['user_id']=='' || $p['holiday_type']==''){
                return false;
            }
            $employee_idx=$this->getuserid($p['user_id']);
            $pj_no=$this->getprojectno($p['com_id'],$employee_idx);

            if($p['holiday_type']==11 || $p['holiday_type']==12 || $p['holiday_type']==100 || $p['holiday_type']==101){
                $p['end_date']=$p['start_date'];
            }
            $uses_days=$this->calcAttandanceHolidays($p);
            if($p['holiday_type']==11 || $p['holiday_type']==12){
                $uses_days=$uses_days-0.5;
            }

            $arr=array(
                "employee_idx"=>$employee_idx,
                "holiday_type"=>$p['holiday_type'],
                "start_date"=>$p['start_date'],
                "end_date"=>$p['end_date'],
                "uses_days"=>$uses_days,
                "project_no"=>$pj_no,
                "reason"=>$p['reason']
            );
            $qry=$this->sql->insert("commute_holiday")->values($arr);
            $this->sql->prepareStatementForSqlObject($qry)->execute();

            $ret['status']='ok';
            $ret['idx']=$this->adapter->getDriver()->getLastGeneratedValue();
            return $ret;

        }else{
            $qry=$this->sql->select("commute_holiday")->where("idx='".$p['idx']."'");
            $chkdata=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            if(strtotime($chkdata['start_date']."000000")<time()){
                if($chkdata['start_date']==$p['start_date'] && $chkdata['end_date']==$p['end_date']){
                    $qry=$this->sql->update("commute_holiday")->set(array(
                        "reason"=>$p['reason'],
                    ))->where("idx='".$p['idx']."'");
                    $this->sql->prepareStatementForSqlObject($qry)->execute();
                    $ret['status']='ok';
                    $ret['idx']=$p['idx'];
                    return $ret;
                }else{
                    $ret['status']='not_modify';
                    return $ret;
                }
            }else{
                if($p['delete']=='0'){
    //              if($p['idx']=='' || $p['start_date']=='' || $p['end_date']=='' || $p['user_id']=='' || $p['holiday_type']=='' || $p['uses_days']=='' || $p['com_id']==''){
                    if($p['idx']=='' || $p['start_date']=='' || $p['end_date']=='' || $p['user_id']=='' || $p['holiday_type']==''){
                        return false;
                    }

                    if($p['holiday_type']==11 || $p['holiday_type']==12 || $p['holiday_type']==100 || $p['holiday_type']==101){
                        $p['end_date']=$p['start_date'];
                    }
                    $uses_days=$this->calcAttandanceHolidays($p);
                    if($p['holiday_type']==11 || $p['holiday_type']==12){
                        $uses_days=$uses_days-0.5;
                    }

                    $qry=$this->sql->update("commute_holiday")->set(array(
                        "start_date"=>$p['start_date'],
                        "end_date"=>$p['end_date'],
                        "uses_days"=>$uses_days,
                        "holiday_type"=>$p['holiday_type'],
                        "reason"=>$p['reason'],
                    ))->where("idx='".$p['idx']."'");
                    $this->sql->prepareStatementForSqlObject($qry)->execute();
                    $ret['status']='ok';
                    $ret['idx']=$p['idx'];
                    return $ret;

                }else{
                    $qry=$this->sql->delete("commute_holiday")->where("idx='".$p['idx']."'");
                    $this->sql->prepareStatementForSqlObject($qry)->execute();
                    $ret['status']='ok';
                    $ret['idx']=$p['idx'];
                    return $ret;
                }
            }
        }
    }

    public function calcAttandanceHolidays($p){
        $debug=false;
        if($p['start_date']=='' || $p['end_date']==''){
            return false;
        }
        $sy=substr($p['start_date'],0,4);
        $sm=substr($p['start_date'],4,2);
        $sd=substr($p['start_date'],-2,2);
        $holidays_start=$this->getHolidayAll($sy."-".$sm);

        $ey=substr($p['end_date'],0,4);
        $em=substr($p['end_date'],4,2);
        $ed=substr($p['end_date'],-2,2);
        if($sy==$ey && $sm==$em){
            $holidays_end=null;
        }else{
            $holidays_end=$this->getHolidayAll($ey."-".$em);
        }
        if($holidays_end!=null){
            $holidays=array_merge($holidays_start,$holidays_end);
        }else{
            $holidays=$holidays_start;
        }

        $start=strtotime($sy."-".$sm."-".$sd." 01:01:01");
        $end=strtotime($ey."-".$em."-".$ed." 23:59:59");
//        echo $start." ".$end."<br/>";exit;
        $sigoto=0;
        $yasumu=0;
        for($i=$start;$i<=$end;$i=$i+(60*60*24)){
            $yasumi=false;
            if($debug==true){
                echo date("Y-m-d",$i)." (".date("w",$i).") ";
            }
            if(date("w",$i)==6 || date("w",$i)==0){
                $yasumi=true;
            }
            foreach($holidays as $h){
                if(date("Y-m-d",$i)==$h['holiday_date']){
                    $yasumi=true;
                    if($debug==true){
                        echo "NENNKYUU ";
                    }
                }
            }
            if($yasumi==false){
                $sigoto++;
                if($debug==true){
                    echo "SIGOTO<br/>";
                }
            }else{
                $yasumu++;
                if($debug==true){
                    echo "YASUMI<br/>";
                }
            }
        }
        if($debug==true){
            echo "TOTAL : SIGOTO=".$sigoto." YASUMI=".$yasumu;
        }
        return $sigoto;

    }







    public function getTodayFixedHolidays(){
        $qry=$this->sql->select("commute_holiday")->where("start_date>='".date("Ym01",strtotime("-1 month"))."' and start_date<='".date("Ymd")."'");
        $res=$this->sql->prepareStatementForSqlObject($qry)->execute();
        $rr=[];
        foreach($res as $r){
            $rr[]=$r;
        }
        return $rr;
    }



    public function getAttandanceExpense($p){
        $employee_idx=$this->getuserid($p['user_id']);
        $qry=$this->sql->select("commute_expense")->where("employee_idx='".$employee_idx."' and left(use_date,6)='".$p['year'].substr("0".$p['month'],-2,2)."'")->order("use_date asc");
        $res['expense']=$this->sql->prepareStatementForSqlObject($qry)->execute();

        $qry=$this->sql->select("employee_info_1")->where("employee_idx='".$employee_idx."'");
        $res['user']=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        return $res;
    }


    public function editAttandanceExpense($p){
        if($p['idx']==''){
            if($p['category']=='' || $p['from_location']=='' || $p['user_id']=='' || $p['use_date']=='' || $p['price']==''){
                return false;
            }
            $employee_idx=$this->getuserid($p['user_id']);
            $arr=array(
                "employee_idx"=>$employee_idx,
                "category"=>$p['category'],
                "from_location"=>$p['from_location'],
                "to_location"=>$p['to_location'],
                "use_date"=>$p['use_date'],
                "price"=>$p['price'],
                "reg_date"=>date("Y-m-d H:i:s",strtotime($p['reg_date'])),
                "reason"=>$p['reason']
            );
            if($p['img_url']!=''){
                $arr['img_url']=$p['img_url'];
            }

            $qry=$this->sql->insert("commute_expense")->values($arr);
            $this->sql->prepareStatementForSqlObject($qry)->execute();
            return $this->adapter->getDriver()->getLastGeneratedValue();

        }else{
            if($p['delete']=='0'){
                if($p['category']=='' || $p['from_location']=='' || $p['user_id']=='' || $p['use_date']=='' || $p['price']==''){
                    return false;
                }

                if($p['delete']=='2'){
                    unlink($_SERVER['DOCUMENT_ROOT'].'/../data/attendance/'.substr($p['reg_date'],0,4)."/".substr($p['reg_date'],4,2)."/".$p['reg_date']);
                    $arr['img_url']='';
                }

                $employee_idx=$this->getuserid($p['user_id']);
                $arr=array(
                    "employee_idx"=>$employee_idx,
                    "category"=>$p['category'],
                    "from_location"=>$p['from_location'],
                    "to_location"=>$p['to_location'],
                    "use_date"=>$p['use_date'],
                    "price"=>$p['price'],
                    "reg_date"=>date("Y-m-d H:i:s",strtotime($p['reg_date'])),
                    "reason"=>$p['reason']
                );
                if($p['img_url']!=''){
                    $arr['img_url']=$p['img_url'];
                }
                $qry=$this->sql->update("commute_expense")->set($arr)->where("idx='".$p['idx']."'");

                $this->sql->prepareStatementForSqlObject($qry)->execute();
                return $p['idx'];
            }else{
                $qry=$this->sql->delete("commute_expense")->where("idx='".$p['idx']."'");
                $this->sql->prepareStatementForSqlObject($qry)->execute();
                return $p['idx'];
            }
        }
    }


    public function getHolidayAll($dates){
        $qry=$this->sql->select("master_holiday")->where("left(holiday_date,7)='".$dates."'");
        $res=$this->sql->prepareStatementForSqlObject($qry)->execute();
        $rr=[];
        foreach($res as $r){
            $rr[]=$r;
        }
        return $rr;
    }

    public function getEmployeeName($params){
        $qry=$this->sql->select("employee_info_1")->columns(array("employee_name_kanji_1"=>"employee_name_kanji_1","employee_name_kanji_2"=>"employee_name_kanji_2","employee_name_kana_1"=>"employee_name_kana_1","employee_name_kana_2"=>"employee_name_kana_2"))->where("employee_idx='".$params['employee_idx']."'");
        $res=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        return $res;
    }

    public function getAttendanceListMemberYearly($params){

        $holiday=$this->getHolidayAll($params['dates']);
        $data=[];
        $eintais=0;
        $alldays=0;
        $working_fulltime=0;
        $working_realtime=0;
        $working_late=0;
        $working_early=0;
        $working_freeday=0;
        $working_fullfree=0;
        $working_realfree=0;
        $working_night=0;
        $projectInfo=$this->getEmployeeProjectLoad($params);
        for($i=1;$i<=12;$i++){
            unset($datacom);
            $par['dates']=$params['dates']."-".substr("0".$i,-2,2);
            $par['employee_idx']=$params['employee_idx'];
            $par['not_dailylist']=$params['not_dailylist'];

            $qry=$this->sql->select("commute_work_record_monthly")->where("employee_idx='".$par['employee_idx']."' and reg_date='".str_replace("-","",$par['dates'])."'");
            $datacom=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            if($datacom['reg_date']!=''){
                $datacom['dates']=substr($datacom['reg_date'],0,4)."-".substr($datacom['reg_date'],-2,2);
                $datacom['working_day']=$datacom['calc_workingday'];
                $datacom['eintai']=$datacom['calc_defaulwork'];
                $datacom['calc_full']=$datacom['calc_fullwork'];
                $datacom['calc_real']=$datacom['calc_realwork'];
            }else{
                $datacom=$this->getAttendanceListMember($par);
                $datacom['dates']=$params['dates']."".substr("0".$i,-2,2)."01";
                $pjinfo=$this->calculation_eintai($projectInfo[0],$datacom['dates']);
    //            echo "<br/>".\Custom\Session\UserFunc::calc_hours(($pjinfo['eintai']*$datacom['working_day']))['kanji']."<br/>"."<br/>";
                $datacom['eintai']=($pjinfo['eintai']*$datacom['working_day']);

                $qry=$this->sql->insert("commute_work_record_monthly")->values(array(
                    "employee_idx"=>$par['employee_idx'],
                    "reg_date"=>str_replace("-","",$par['dates']),
                    "calc_fullwork"=>$datacom['calc_full'],
                    "calc_realwork"=>$datacom['calc_real'],
                    "calc_defaulwork"=>$datacom['eintai'],
                    "calc_fullfree"=>$datacom['calc_fullfree'],
                    "calc_halffree"=>$datacom['calc_halffree'],
                    "calc_nightwork"=>$datacom['work_night'],
                    "calc_late"=>$datacom['calc_late'],
                    "calc_early"=>$datacom['calc_early'],
                    "calc_freeday"=>$datacom['calc_freeday'],
                    "calc_workingday"=>$datacom['working_day'],
                    "worker_name"=>$projectInfo[0]['employee_name_kanji_1']." ".$projectInfo[0]['employee_name_kanji_2']." （".$projectInfo[0]['employee_name_kana_1']." ".$projectInfo[0]['employee_name_kana_2']."）",
                    "worker_name_1"=>$projectInfo[0]['employee_name_kanji_1']." ".$projectInfo[0]['employee_name_kanji_2'],
                    "worker_name_2"=>$projectInfo[0]['employee_name_kana_1']." ".$projectInfo[0]['employee_name_kana_2'],
                    "wdate"=>date("Y-m-d H:i:s")
                ));
                $this->sql->prepareStatementForSqlObject($qry)->execute();

            }

            if($params['dates']==date("Y")){
                if(date("m")>=$i){
                    $alldays+=$datacom['working_day'];
                    $eintais+=$datacom['eintai'];
                }
            }else{
                $alldays+=$datacom['working_day'];
                $eintais+=$datacom['eintai'];
            }
            $working_fulltime+=$datacom['calc_full'];
            $working_realtime+=$datacom['calc_real'];
            $working_fullfree+=$datacom['calc_fullfree'];
            $working_halffree+=$datacom['calc_halffree'];
            $working_night+=$datacom['work_night'];
            $working_late+=$datacom['calc_late'];
            $working_early+=$datacom['calc_early'];
            $working_freeday+=$datacom['calc_freeday'];
            $data[]=$datacom;
        }
        if($params['not_dailylist']!='yes'){
            $ret['datalist']=$data;
        }
//        print_r($projectInfo);
        $ret['worker_name']=$projectInfo[0]['employee_name_kanji_1']." ".$projectInfo[0]['employee_name_kanji_2']."（".$projectInfo[0]['employee_name_kana_1']." ".$projectInfo[0]['employee_name_kana_2']."）";
        $ret['worker_name_1']=$projectInfo[0]['employee_name_kanji_1']." ".$projectInfo[0]['employee_name_kanji_2'];
        $ret['worker_name_2']=$projectInfo[0]['employee_name_kana_1']." ".$projectInfo[0]['employee_name_kana_2'];
        $ret['all_time']=$eintais;
        $ret['all_days']=$alldays;
        $ret['working_fulltime']=$working_fulltime;
        $ret['working_realtime']=$working_realtime;
        $ret['working_fullfree']=$working_fullfree;
        $ret['working_halffree']=$working_halffree;
        $ret['working_night']=$working_night;
        $ret['working_late']=$working_late;
        $ret['working_early']=$working_early;
        $ret['working_freeday']=$working_freeday;
//        print_r($data);exit;
        return $ret;
    }




    public function calculation_eintai($ee,$dates){
        if($ee['work_start_time']!=''){
            $ee['ws']=strtotime($dates.$ee['work_start_time']."00");
        }
        if($ee['work_end_time']!=''){
            $ee['we']=strtotime($dates.$ee['work_end_time']."00");
        }

        if($ee['work_start_time']<$ee['break_start_time']){
            if($ee['break_start_time']!='' && $ee['break_end_time']!=''){
                $bs=strtotime($dates.$ee['break_start_time']."00");
                $be=strtotime($dates.$ee['break_end_time']."00");
    //            $ee['start_time']=83500;
                if(intval($ee['start_time'])<=intval($ee['break_end_time']."00")){
                    if(intval($ee['start_time'])>=intval($ee['break_start_time']."00")){
                        $ee['break_time']=$be-strtotime($dates.substr("0".$ee['start_time'],-6,6));
                    }else{
                        $ee['break_time']=$be-$bs;
                    }
                }
                $ee['kijun_break_time']=$be-$bs;
            }
        }




        if($ee['break_start_time_2']!='' && $ee['break_end_time_2']!=''){
            $bs=strtotime($dates.$ee['break_start_time_2']."00");
            $be=strtotime($dates.$ee['break_end_time_2']."00");
            if(intval($ee['break_end_time_2']."00")>intval($ee['end_time'])){
                if(intval($ee['end_time'])>=intval($ee['break_start_time_2']."00")){
                    $ee['break_time_2']=($be-$bs)-($be-strtotime($dates.substr("0".$ee['end_time'],-6,6)));
                }else{
                    $ee['break_time_2']=0;
                }
                $ee['break_time_2_old']=$be-$bs;
            }else{
                $ee['break_time_2']=$be-$bs;

            }
            if(intval($ee['break_end_time_2']."00")<intval($ee['work_end_time'])){
                $bs=strtotime($dates.$ee['break_start_time_2']."00");
                $be=strtotime($dates.$ee['break_end_time_2']."00");
                $ee['work_break_time_2']=$be-$bs;
            }
        }

        if($ee['kijun_break_time']==''){
            if($ee['start_time']==''){
                if($ee['work_start_time']<$ee['break_start_time_2']){
                    if($ee['break_start_time_2']!='' && $ee['break_end_time_2']!=''){
                        $bs=strtotime($dates.$ee['break_start_time_2']."00");
                        $be=strtotime($dates.$ee['break_end_time_2']."00");

                        if(intval($ee['work_start_time'])<=intval($ee['break_end_time_2']."00")){
                            if(intval($ee['work_start_time'])>=intval($ee['break_start_time_2']."00")){
                                $ee['break_time']=$be-strtotime($dates.substr("0".$ee['work_start_time'],-6,6));
                            }else{
                                $ee['break_time']=$be-$bs;
                            }
                        }
                        $ee['kijun_break_time']=$be-$bs;
                    }
                }

            }else{
                $ee['kijun_break_time'] = $ee['break_time_2'];
                $ee['break_time'] = $ee['break_time_2'];                
            }
            $ee['work_break_time_2'] = 0;
            $ee['break_time_2'] = 0;
        }



/*
BS     BE
8:30 ~ 8:50     20

12:00 ~ 12:45   45
17:20 ~ 17:35   15
19:05 ~ 19:30   25

*/
        if($ee['break_start_time_3']!='' && $ee['break_end_time_3']!=''){
            $bs=strtotime($dates.$ee['break_start_time_3']."00");
            $be=strtotime($dates.$ee['break_end_time_3']."00");
            if(intval($ee['break_end_time_3']."00")>intval($ee['end_time'])){
                if(intval($ee['end_time'])>=intval($ee['break_start_time_3']."00")){
                    $ee['break_time_3']=($be-$bs)-($be-strtotime($dates.substr("0".$ee['end_time'],-6,6)));
                }else{
                    $ee['break_time_3']=0;
                }
                $ee['break_time_3_old']=$be-$bs;
            }else{
                $ee['break_time_3']=$be-$bs;

            }
            if(intval($ee['break_end_time_3']."00")<intval($ee['work_end_time'])){
                $bs=strtotime($dates.$ee['break_start_time_3']."00");
                $be=strtotime($dates.$ee['break_end_time_3']."00");
                $ee['work_break_time_3']=$be-$bs;
            }
        }

        if($ee['break_start_time_4']!='' && $ee['break_end_time_4']!=''){
            $bs=strtotime($dates.$ee['break_start_time_4']."00");
            $be=strtotime($dates.$ee['break_end_time_4']."00");
            if(intval($ee['break_end_time_4']."00")>intval($ee['end_time'])){
                if(intval($ee['end_time'])>=intval($ee['break_start_time_4']."00")){
                    $ee['break_time_4']=($be-$bs)-($be-strtotime($dates.substr("0".$ee['end_time'],-6,6)));
                }else{
                    $ee['break_time_4']=0;
                }
                $ee['break_time_4_old']=$be-$bs;
            }else{
                $ee['break_time_4']=$be-$bs;

            }
            if(intval($ee['break_end_time_4']."00")<intval($ee['work_end_time'])){
                $bs=strtotime($dates.$ee['break_start_time_4']."00");
                $be=strtotime($dates.$ee['break_end_time_4']."00");
                $ee['work_break_time_4']=$be-$bs;
            }
        }


//        echo $ee['break_start_time_3']." ".$ee['break_end_time_3']." : ".$ee['end_time']."<br/>".($ee['break_time_3']/60)." ".($ee['break_time_3_old']/60);exit;


        $ee['eintai']=(((($ee['we']-$ee['ws'])-$ee['kijun_break_time'])-$ee['work_break_time_2'])-$ee['work_break_time_3'])-$ee['work_break_time_4'];
       // print_r($ee);
        return $ee;
    }


    public function getAttendanceListMember($params){
        $ar=[];
        $holiday=$this->getHolidayAll($params['dates']);
        $member_holiday=$this->getMemberHolidayMonth($params);

        for($i=1;$i<=31;$i++){
            unset($par);
            $par['dates']=$params['dates']."-".substr("0".$i,-2,2);
            if(date("Y-m",strtotime($par['dates']))==$params['dates']){
                $par['employee_idx']=$params['employee_idx'];
                $par['dates']=$params['dates']."-".substr("0".$i,-2,2);
                if(sizeof($holiday)>0){
                    foreach($holiday as $hk => $hn){
                        if($par['dates']==$hn['holiday_date']){
                            $par['holiday']=$hn['holiday_name'];
                            $par['holiday_type']=$hn['holiday_type'];
                        }
                    }
                }
                if(sizeof($member_holiday)>0){
                    foreach($member_holiday as $mh){
                        if($mh['start_date']<=str_replace("-","",$par['dates']) && $mh['end_date']>=str_replace("-","",$par['dates'])){
                            $par['member_holiday']=$mh['reason'];
                            $par['member_holiday_type']=$mh['holiday_type'];
                        }
                    }
                }
                $ax=$this->getAttendanceDayUser($par);
                if(sizeof($ax)>0){
                    foreach($ax as $arrx){
                        $ar[]=$arrx;
                    }
                }
            }
        }

//        echo "<pre>";print_r($ar);exit;
        //525
        $aar['daily_list']=$ar;
        $ar=[];
        $work_full=0;
        $work_justwork=0;
        $work_sat=0;
        $work_sun=0;
        $work_hol=0;
        $work_halfhol=0;
        $work_late=0;
        $work_early=0;
        $work_default=0;
        $working_day=0;
        $work_night=0;
        $work_freeday=0;
        $worker_name='';
        $worker_name_1='';
        $worker_name_2='';
        $pjinfo=[];
        $work_default_days=[];
        foreach($aar['daily_list'] as $k => $r){
            if($r['work_end_time']!=''){
                $rwet=$r['work_end_time'];
                $rset=$r['work_start_time'];
            }
        }

        foreach($aar['daily_list'] as $k => $r){
            if(date('w', strtotime($r['dates']))==6){
                $r['days']="saturday";
                $work_sat+=$r['gintai_justwork'];
            }
            if(date('w', strtotime($r['dates']))==0){
                $r['days']="sunday";
                $work_sun+=$r['gintai_justwork'];
            }

            if($r['holiday']!='' && $r['holiday_type']=='gov'){
                $r['days']="holiday";
                $work_hol+=$r['gintai_justwork'];
            }
            if($r['holiday']!='' && $r['holiday_type']=='cop'){
                $r['days']="half_holiday";
                $work_halfhol+=$r['gintai_justwork'];
            }
            if($r['days']=='' && $r['member_holiday_type']!='' && ($r['member_holiday_type']=='10' || $r['member_holiday_type']=='11' || $r['member_holiday_type']=='12')){
                $r['days']="member_holiday";
                if($r['member_holiday_type']=='10'){
                    $work_full+=$r['eintai'];
                    $work_freeday++;
                }else if($r['member_holiday_type']=='11' || $r['member_holiday_type']=='12'){
                    $work_full+=$r['eintai']/2; 
                    $work_freeday=$work_freeday+0.5;
                }
            }

            if($r['days']==''){
                $r['days']='workday';
                $work_full+=$r['gintai_justwork'];
//                echo "<br/>GINTAI:".$r['gintai_full']."<br/><br/>";
                $work_justwork+=$r['gintai_justwork'];
                if($r['start_time']!=''){
                    if($r['work_start_time']."00"<$r['start_time']){
                        $work_late++;
                    }
                }
//                echo $r['work_end_time']." ".$r['end_time']."<br/>";
                if($r['end_time']!=''){
                    if($r['work_end_time']."00">$r['end_time']){
                        $work_early++;
                    }
                }
            }
            if($r['employee_name_kanji_1']!=''){
                $worker_name=$r['employee_name_kanji_1']." ".$r['employee_name_kanji_2']."（".$r['employee_name_kana_1']." ".$r['employee_name_kana_2']."）";
                $worker_name_1=$r['employee_name_kanji_1']." ".$r['employee_name_kanji_2'];
                $worker_name_2=$r['employee_name_kana_1']." ".$r['employee_name_kana_2'];
            }
            if($r['days']=='workday' || $r['days']=='member_holiday'){
                if($work_default_days[$r['dates']]==''){
                    $work_default_days[$r['dates']]=$r['dates'];
                    if($work_default==0){
                        $work_default=($r['eintai']);
                    }
                    $working_day++;
                }
            }
            if($r['le']>
                    strtotime(date("Y-m-d 22:00:00",
                        strtotime(
                            date("Y-m-d",
                                $r['ls']
                            )
                        )
                    ))
                ){
                $work_night+=($r['le']-strtotime(date("Y-m-d 22:00:00",
                        strtotime(
                            date("Y-m-d",
                                $r['ls']
                            )
                        )
                    )));
            }

            $r['holiday_reason']=$this->getHolidayHistory($r['dates'],$r['employee_idx']);


            $ar[]=$r;
        }
        $aar['dates']=$params['dates'];
        $aar['worker_name']=$worker_name;
        $aar['worker_name_1']=$worker_name_1;
        $aar['worker_name_2']=$worker_name_2;
        $aar['work_weekday_full']=$work_full;
        $aar['work_weekday_justwork']=$work_justwork;
        $aar['work_late']=$work_late;
        $aar['work_early']=$work_early;
        $aar['work_saturday']=$work_sat;
        $aar['work_sunday']=$work_sun;
        $aar['work_holiday']=$work_hol;
        $aar['work_half_holiday']=$work_halfhol;
        $aar['work_default']=$work_default*$working_day;
        $aar['working_day']=$working_day;
        $aar['work_night']=$work_night;
        $aar['work_freeday']=$work_freeday;
        if($params['not_dailylist']!='yes'){
            $aar['daily_list']=$ar;
        }

        $aar['calc_full']=
            $aar['work_weekday_full']+
            $aar['work_sunday']+
            $aar['work_saturday']+
            $aar['work_holiday']+
            $aar['work_half_holiday'];
        $aar['calc_real']=
            $aar['work_weekday_justwork']+
            $aar['work_sunday']+
            $aar['work_saturday']+
            $aar['work_holiday']+
            $aar['work_half_holiday'];
        $aar['calc_halffree']=
            $aar['work_saturday']+
            $aar['work_half_holiday']+
            $aar['work_holiday'];
        $aar['calc_fullfree']=
            $aar['work_sunday'];
        $aar['calc_early']=$aar['work_early'];
        $aar['calc_late']=$aar['work_late'];
        $aar['calc_freeday']=$aar['work_freeday'];

        $aar['work_pluspay']=($aar['calc_real']-($aar['working_day']*8*60*60));
        $aar['work_controltime']=(intval($aar['calc_full']-(179*60*60))<0)?0:intval($aar['calc_full']-(179*60*60));


//        echo "<pre>";print_r($aar);echo "</pre>";
        return $aar;
    }


    public function getAttendanceResult2024($params){
        $qry=$this->sql->select("commute_work_record_monthly")->where(array(
            "employee_idx"=>$params['employee_idx'],
            "reg_date"=>str_replace("-","",$params['dates'])
        ));
        $chk = $this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        return $chk;
    }

    public function getAttendanceListMember2024($params){
        $ar=[];
        $holiday=$this->getHolidayAll($params['dates']);
        // print_r($params);
        $member_holiday=$this->getMemberHolidayMonth($params);
        // echo "START\n";
        // print_r($member_holiday);

        $qry = $this->sql->select("commute_work_record_2024")->where(array(
            "employee_idx"=>$params['employee_idx'],
            "month"=>str_replace("-","",$params['dates']),
        ));
        $qry -> join("project_info","commute_work_record_2024.project_no=project_info.project_no",array("project_name"=>"project_name"),"LEFT");
        $wdata = $this->sql->prepareStatementForSqlObject($qry)->execute();
        $aar = [];
        foreach($wdata as $w){
            $ar[$w['date']]=$w;
        }

        // echo "<pre>";
        $aar = [];
        for($i=1;$i<=31;$i++){
            // echo $params['dates']."-".substr("0".$i,-2,2)."<br/>";
            if($this->validateDate($params['dates']."-".substr("0".$i,-2,2), 'Y-m-d')){

                $aar[$params['dates']."-".substr("0".$i,-2,2)] = $ar[str_replace("-","",$params['dates']."-".substr("0".$i,-2,2))];

                foreach($holiday as $h){
                    if(strtotime($h['holiday_date'])==strtotime($params['dates']."-".substr("0".$i,-2,2))){
                        if($h['holiday_type']!=''){
                            $aar[$params['dates']."-".substr("0".$i,-2,2)]['govholiday']=$h;
                        }
                    }
                }
                // echo $params['dates']."-".substr("0".$i,-2,2);
                foreach($member_holiday as $h){
                    if(
                        strtotime($h['start_date'])<=strtotime($params['dates']."-".substr("0".$i,-2,2)) && 
                        strtotime($h['end_date'])>=strtotime($params['dates']."-".substr("0".$i,-2,2)) &&
                        date("w",strtotime($params['dates']."-".substr("0".$i,-2,2)))!=0 &&
                        date("w",strtotime($params['dates']."-".substr("0".$i,-2,2)))!=6  
                    ){
                        $aar[$params['dates']."-".substr("0".$i,-2,2)]['holiday']=$h;
                    }
                }
            }
        }
        // print_r($aar);
        // $aar['daily_list']=$ar;

        // echo "END\n";
        return $aar;
    }

    public function validateDate($date) { 
        $res = date("Y-m-d",strtotime($date));
        return $res == $date ? true : false; 
    } 

    public function getHolidayHistory($date,$employee_idx){
        if($date!='' && $employee_idx!=''){
            $qry=$this->sql->select("holiday_history")->where("employee_idx='".$employee_idx."' and left(wdate,10)='".$date."'");
            $res=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            if($res['reason_type']!=''){
                return $res['reason_type'];
            }else{
                return false;
            }
        }
    }


    public function getMemberHolidayMonth($params){
        $qry=$this->sql->select("commute_holiday")->where("employee_idx='".$params['employee_idx']."' and (left(start_date,6)='".str_replace("-","",$params['dates'])."' or left(end_date,6)='".str_replace("-","",$params['dates'])."')");
        // print_r($params);
        $res=$this->sql->prepareStatementForSqlObject($qry)->execute();
        $rr=[];
        if(sizeof($res)>0){
            foreach($res as $r){
                $rr[]=$r;
            }
        }
        // print_r($rr);
        return $rr;
    }

    public function getAttendanceList($params){
        $dates=str_replace("-","",$params['dates']);
        $qry=$this->sql->select("commute_work_record")->where("reg_date='".$dates."'")->group("employee_idx");
        $qry->group("employee_idx");
        if($params['sort']=='name_asc'){
            $qry->join("employee_info_1","commute_work_record.employee_idx=employee_info_1.employee_idx",array(),"INNER");
            $employee_info_1_included=true;
            $qry->order(new Expression("concat(employee_info_1.employee_name_kana_1,employee_info_1.employee_name_kana_2) asc"));
        }else if($params['sort']=='name_desc'){
            $qry->join("employee_info_1","commute_work_record.employee_idx=employee_info_1.employee_idx",array(),"INNER");
            $employee_info_1_included=true;
            $qry->order(new Expression("concat(employee_info_1.employee_name_kana_1,employee_info_1.employee_name_kana_2) desc"));
        }else if($params['sort']=='project_asc'){
            $qry->join("project_info","commute_work_record.project_no=project_info.project_no",array(),"INNER");
            $project_info_included=true;
            $qry->order(new Expression("concat(project_info.project_name) asc"));
        }else if($params['sort']=='project_desc'){
            $qry->join("project_info","commute_work_record.project_no=project_info.project_no",array(),"INNER");
            $project_info_included=true;
            $qry->order(new Expression("concat(project_info.project_name) desc"));
        }

        if($params['search_key']!=''){
            if($employee_info_1_included!=true){
                $qry->join("employee_info_1","commute_work_record.employee_idx=employee_info_1.employee_idx",array(),"INNER");
            }
            if($project_info_included!=true){
                $qry->join("project_info","commute_work_record.project_no=project_info.project_no",array(),"INNER");
            }
            $qry->where("
                    (concat(employee_info_1.employee_name_kanji_1,employee_info_1.employee_name_kanji_2) like '%".$params['search_key']."%'
                    or concat(employee_info_1.employee_name_kana_1,employee_info_1.employee_name_kana_2) like '%".$params['search_key']."%'
                    or project_info.project_name like '%".$params['search_key']."%'
                    )and time is not null
                ");
        }
        $res=$this->sql->prepareStatementForSqlObject($qry)->execute();
        $ar=[];
        foreach($res as $r){
            $par['employee_idx']=$r['employee_idx'];
            $par['dates']=$params['dates'];
            $ara=$this->getAttendanceDayUser($par);
            $arx=[];
            foreach ($ara as $ara2){
                $ara2['name_sort']=$ara2['employee_name_kana_1'].$ara2['employee_name_kana_2'];
                $arx[]=$ara2;
            }
            $ara=$arx;

            $ar[]=$ara;
        }

//        echo "<pre>";print_r($aan);exit;
        if($params['sort']=='worktime_asc'){
            $aan=[];
            foreach($ar as $ax){
                foreach($ax as $ax2){
                    $aan[]=$ax2;
                }
            }
            $ar=$this->sortArrayByKey($aan,'gintai_justwork',SORT_ASC);
            $aax=[];
            foreach($ar as $ax){
                $aax[][0]=$ax;
            }
            $ar=$aax;
        }else if($params['sort']=='worktime_desc'){
            $aan=[];
            foreach($ar as $ax){
                foreach($ax as $ax2){
                    $aan[]=$ax2;
                }
            }
            $ar=$this->sortArrayByKey($aan,'gintai_justwork',SORT_DESC);
            $aax=[];
            foreach($ar as $ax){
                $aax[][0]=$ax;
            }
            $ar=$aax;

        }
        return $ar;
    }

    public function getAttendanceList2024($params){
        $dates=str_replace("-","",$params['dates']);

        $emp_info_array =array("sortname" => new Expression("concat(employee_name_kana_1, employee_name_kana_2)"),"employee_name_kanji_1"=>"employee_name_kanji_1","employee_name_kanji_2"=>"employee_name_kanji_2","employee_name_kana_1"=>"employee_name_kana_1","employee_name_kana_2"=>"employee_name_kana_2","depart_code"=>"depart_code","position_code"=>"position_code","employee_idx"=>"employee_idx","kintai_check"=>"kintai_check");


        $qry=$this->sql->select("commute_work_record_2024")->where("date='".$dates."'")->group("commute_work_record_2024.employee_idx");
        $qry->join("employee_info_1","commute_work_record_2024.employee_idx=employee_info_1.employee_idx",$emp_info_array,"INNER");
        $qry->join("project_info","commute_work_record_2024.project_no=project_info.project_no",array("project_name"=>"project_name"),"INNER");

        if($params['sibori']==''){
            $qry->where("employee_info_1.employee_type in(1,2,3,4,5)");
        }
        if($params['sibori']=='only_employeer'){
            $qry->where("employee_info_1.employee_type = 1");
        }
        if($params['sibori']=='without_employeer'){
            $qry->where("employee_info_1.employee_type in(2,3,4,5)");
        }



        if($params['search_key']!=''){
            if($employee_info_1_included!=true){
            }
            if($project_info_included!=true){
            }
            $qry->where("
                    (concat(employee_info_1.employee_name_kanji_1,employee_info_1.employee_name_kanji_2) like '%".str_replace(" ","",str_replace("　","",$params['search_key']))."%'
                    or concat(employee_info_1.employee_name_kana_1,employee_info_1.employee_name_kana_2) like '%".str_replace(" ","",str_replace("　","",$params['search_key']))."%'
                    or project_info.project_name like '%".str_replace(" ","",str_replace("　","",$params['search_key']))."%'
                    )
                ");
        }
        $qry->join("master_position","employee_info_1.position_code=master_position.position_code",array("position_name"=>"position_name"),"LEFT");
        $res=$this->sql->prepareStatementForSqlObject($qry)->execute();

        $ar=[];
        $emp = '';
        foreach($res as $r){
            $ar[]=$r;
            $emp.=$r['employee_idx'].",";
            // echo "<pre>";print_r($r);echo "</pre>";
        }
        // exit;


        $emp = substr($emp,0,strlen($emp)-1);
        $qry=$this->sql->select("employee_info_1")->columns($emp_info_array)->where(array("employee_no!=''","work_status"=>'0',"record_status"=>"0"));
        if($emp!=''){
            $qry->where(array("employee_idx not in (".$emp.")"));
        }

        if($params['sibori']==''){
            $qry->where("employee_info_1.employee_type in(1,2,3,4,5)");
        }
        if($params['sibori']=='only_employeer'){
            $qry->where("employee_info_1.employee_type = 1");
        }
        if($params['sibori']=='without_employeer'){
            $qry->where("employee_info_1.employee_type in(2,3,4,5)");
        }

        if($params['search_key']!=''){
            $qry->where("
                    (concat(employee_info_1.employee_name_kanji_1,employee_info_1.employee_name_kanji_2) like '%".$params['search_key']."%'
                    or concat(employee_info_1.employee_name_kana_1,employee_info_1.employee_name_kana_2) like '%".$params['search_key']."%'
                    )
                ");
        }
        $qry->join("master_position","employee_info_1.position_code=master_position.position_code",array("position_name"=>"position_name"),"LEFT");

        $row=$this->sql->prepareStatementForSqlObject($qry)->execute();
        foreach($row as $r){
            $ar[]=$r;
        }

        $aar = [];
        foreach($ar as $r){
            $qry = $this->sql->select("master_depart")->where(array("depart_first_code"=>substr($r['depart_code'],0,3),"depart_second_code"=>"000"));
            $fname = $this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            $dname1 = $fname['depart_name'];
            $dname2 = '';
            $dname3 = '';
            $dname4 = '';
            if(substr($r['depart_code'],3,3)!='000'){
                $qry = $this->sql->select("master_depart")->where(array("depart_first_code"=>substr($r['depart_code'],0,3),"depart_second_code"=>substr($r['depart_code'],3,3),"depart_third_code"=>"000"));
                $fname = $this->sql->prepareStatementForSqlObject($qry)->execute()->current();
                $dname2 = $fname['depart_name'];
            }
            if(substr($r['depart_code'],6,3)!='000'){
                $qry = $this->sql->select("master_depart")->where(array("depart_first_code"=>substr($r['depart_code'],0,3),"depart_second_code"=>substr($r['depart_code'],3,3),"depart_third_code"=>substr($r['depart_code'],6,3),"depart_forth_code"=>"000"));
                $fname = $this->sql->prepareStatementForSqlObject($qry)->execute()->current();
                $dname3 = $fname['depart_name'];
            }
            if(substr($r['depart_code'],-3,3)!='000'){
                $qry = $this->sql->select("master_depart")->where(array("depart_first_code"=>substr($r['depart_code'],0,3),"depart_second_code"=>substr($r['depart_code'],3,3),"depart_third_code"=>substr($r['depart_code'],6,3),"depart_forth_code"=>substr($r['depart_code'],-3,3)));
                $fname = $this->sql->prepareStatementForSqlObject($qry)->execute()->current();
                $dname4 = $fname['depart_name'];
            }
            $r['depart_name']=$dname1." ".$dname2." ".$dname3." ".$dname4;
            if(str_replace(" ","",$r['depart_name'])==""){
                $r['depart_name'] = '未設定';
            }

            $qry=$this->sql->select("commute_holiday")->where(array(
                "employee_idx"=>$r['employee_idx'],
                "start_date >='".$r['date']."' and end_date <= '".$r['date']."'"
            ));
            $ch_holiday = $this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            if($ch_holiday['holiday_type']==''){
                $qry=$this->sql->select("consent_info")->where(array(
                    "consent_id"=>$r['employee_idx'],
                    "consent_type"=>"02",
                    "inside_column1<='".str_replace("-","",$params['dates'])."' and inside_column2>='".str_replace("-","",$params['dates'])."'",
                    "consent_status not in (7)",
                    "consent_status not in (5)",
                    "consent_status not in (4)"
                ))->order("consent_idx desc")->limit(1);
                $ch_holiday = $this->sql->prepareStatementForSqlObject($qry)->execute()->current();
                $ch_holiday['holiday_type']=$ch_holiday['inside_column3'];
                $ch_holiday['reason']=$ch_holiday['inside_column4'];
            }
            $holidays = '';
            switch($ch_holiday['holiday_type']){
                case '10': $holidays = "1"; break;
                case '11': case '12': $holidays = "0.5"; break;
                case '20':
                case '21':
                case '30':
                case '31':
                case '32':
                case '33':
                case '40':
                case '41':
                case '80':
                case '99':
                    $holidays = '0';
                    break;
            }
            switch($ch_holiday['consent_status']){
                case '1': $r['holiday_consent'] = "承認待ち"; break;
                case '2': $r['holiday_consent'] = "承認中"; break;
                case '3': $r['holiday_consent'] = "承認済み"; break;
                default: $r['holiday_consent'] = "承認済み"; break;
                    break;
            }
            
            $r['holidays'] = $holidays;
            if($ch_holiday['reason']!=''){
                $r['reason'] = $ch_holiday['reason'];
            }
            $aar[] = $r;
        }
        $ar = $aar;



       // echo "<pre>";print_r($ar);exit;
        if($params['sort']=='depart_asc'){
            $aan=$ar;
            $ar=$this->sortArrayByKey($aan,'depart_code',SORT_ASC,'position_code',SORT_ASC);
        }else if($params['sort']=='project_asc'){
            $aan=$ar;
            $ar=$this->sortArrayByKey($aan,'project_name',SORT_ASC);
        }else if($params['sort']=='project_desc'){
            $aan=$ar;
            $ar=$this->sortArrayByKey($aan,'project_name',SORT_DESC);
        }else if($params['sort']=='worktime_asc'){
            $aan=$ar;
            $ar=$this->sortArrayByKey($aan,'work_time_mins',SORT_ASC);
        }else if($params['sort']=='worktime_desc'){
            $aan=$ar;
            $ar=$this->sortArrayByKey($aan,'work_time_mins',SORT_DESC);
        }else if($params['sort']=='name_asc'){
            $aan=$ar;
            $ar=$this->sortArrayByKey($aan,'sortname',SORT_ASC);
        }else if($params['sort']=='name_desc'){
            $aan=$ar;
            $ar=$this->sortArrayByKey($aan,'sortname',SORT_DESC);
        }

        return $ar;
    }



    public function sortArrayByKey( $array, $sortKey, $sortType = SORT_ASC, $secondsortKey = null, $secondsortType = null ) {
        $tmpArray = array();
        foreach ( $array as $key => $row ) {
            $tmpArray[$key] = $row[$sortKey];
        }
        if($secondsortKey == null){
            array_multisort( $tmpArray, $sortType, $array );
        }else{
            $tmpArray2 = array();
            foreach ( $array as $key => $row ) {
                $tmpArray2[$key] = $row[$secondsortKey];
            }
            array_multisort( $tmpArray, $sortType, $tmpArray2, $secondsortType, $array );
        }

        unset( $tmpArray );
        return $array;
    }




    public function getAttendanceDayUser($params){
        $dates=str_replace("-","",$params['dates']);
        $qry=$this->sql->select("commute_work_record")->where("reg_date='".$dates."'");
        $qry->where("commute_work_record.employee_idx='".$params['employee_idx']."'");
//        if($params['ymdall']!='no'){
            $qry->join("employee_info_1","employee_info_1.employee_idx=commute_work_record.employee_idx",array("employee_name_kanji_1"=>"employee_name_kanji_1","employee_name_kanji_2"=>"employee_name_kanji_2","employee_name_kana_1"=>"employee_name_kana_1","employee_name_kana_2"=>"employee_name_kana_2"),"LEFT");
//        }
        $qry->join("project_info","project_info.project_no=commute_work_record.project_no",array("project_name"=>"project_name","work_start_time"=>"work_start_time","work_end_time"=>"work_end_time","break_start_time"=>"break_start_time","break_end_time"=>"break_end_time","break_start_time_2"=>"break_start_time_2","break_end_time_2"=>"break_end_time_2","break_start_time_3"=>"break_start_time_3","break_end_time_3"=>"break_end_time_3","break_start_time_4"=>"break_start_time_4","break_end_time_4"=>"break_end_time_4"),"LEFT");

        $res=$this->sql->prepareStatementForSqlObject($qry)->execute();
        $exists=[];
        foreach($res as $r){
            if($exists[$r['employee_idx'].$r['project_no'].$r['reg_date']]==''){
                $exists[$r['employee_idx'].$r['project_no'].$r['reg_date']]=$r;
            }
            if($r['action']=='1'){
                $exists[$r['employee_idx'].$r['project_no'].$r['reg_date']]['start_time']=$r['time'];
            }else if($r['action']=='2'){
                $exists[$r['employee_idx'].$r['project_no'].$r['reg_date']]['end_time']=$r['time'];
                $exists[$r['employee_idx'].$r['project_no'].$r['reg_date']]['gintai_full']=$r['gintai_full'];
                $exists[$r['employee_idx'].$r['project_no'].$r['reg_date']]['gintai_justwork']=$r['gintai_justwork'];
                $exists[$r['employee_idx'].$r['project_no'].$r['reg_date']]['gintai_kijun']=$r['gintai_kijun'];
            }
        }
        if($r['project_no']!=''){
//            print_r($exists);
        }

        foreach($exists as $ke => $ee){
            if($ee['start_time']!=''){
                $ee['ls']=strtotime($dates.substr("0".$ee['start_time'],-6,6));
            }
            if($ee['end_time']!=''){
                if($ee['start_time']!=''){
                    if($ee['end_time']>240000){
                    // if($ee['end_time']>240000 && $ee['end_time']-240000<$ee['start_time']){
                        $ee['end_time']=$ee['end_time']-240000;
                        $ee['le']=strtotime(date("Ymd",strtotime($dates." 00:00:00")+60*60*24).substr("000000".$ee['end_time'],-6,6));
                    }else{
                        $ee['le']=strtotime($dates.substr("000000".$ee['end_time'],-6,6));
                    }
                }else{
                    $ee['le']=strtotime($dates.substr("000000".$ee['end_time'],-6,6));
                }
            }
//            echo "<br/><Br/>";
//            echo $dates." ".date("Y-m-d",$ee['ls'])." ".date("Y-m-d",$ee['le'])." ".$ee['ls']." ".$ee['le']."<br/><br/>";
            $ee=$this->calculation_eintai($ee,$dates);

            if($ee['le']!='' && $ee['ls']!=''){
                if($ee['gintai_justwork']=='' || $ee['gintai_kijun']==''){
                    $ee['gintai']=(((($ee['le']-$ee['ls'])-$ee['break_time'])-$ee['break_time_2'])-$ee['break_time_3'])-$ee['break_time_4'];
                    $ee['eintai']=(((($ee['we']-$ee['ws'])-$ee['kijun_break_time'])-$ee['work_break_time_2'])-$ee['work_break_time_3'])-$ee['work_break_time_4'];
                    $qry=$this->sql->update("commute_work_record")->set(array("start_time"=>$ee['start_time'],"gintai_full"=>$ee['fintai'],"gintai_justwork"=>$ee['gintai'],"gintai_kijun"=>$ee['eintai']))->where("employee_idx='".$ee['employee_idx']."' and project_no='".$ee['project_no']."' and reg_date='".$ee['reg_date']."' and action='2'");
//                    $this->sql->prepareStatementForSqlObject($qry)->execute();
                    $ee['gintai_justwork']=$ee['gintai'];
                    $ee['gintai_kijun']=$ee['eintai'];
                }else{
                    $ee['gintai']=$ee['gintai_justwork'];
                    $ee['eintai']=$ee['gintai_kijun'];
                }

                $ee['esp']='black';
                $ee['eep']='black';

                if($ee['ws']!='' && $ee['ls']!=''){
                    $es=abs($ee['ls']-$ee['ws']);
                    $ee['ess']=\Custom\Session\UserFunc::calc_hours($es);
                    if($ee['ls']>$ee['ws']){
                        $ee['esp']='blue';
                    }else if($ee['ls']<$ee['ws']){
                        $ee['esp']='red';
                    }else if($ee['ls']==$ee['ws']){
                        $ee['esp']='black';
                    }
                }
                if($ee['we']!='' && $ee['le']!=''){
                    $eea=abs($ee['le']-$ee['we']);
                    $ee['ees']=\Custom\Session\UserFunc::calc_hours($eea);
                    if($ee['le']<$ee['we']){
                        $ee['eep']='blue';
                    }else if($ee['le']>$ee['we']){
                        $ee['eep']='red';
                    }else if($ee['le']==$ee['we']){
                        $ee['eep']='black';
                    }
                }

                $ee['gt']=\Custom\Session\UserFunc::calc_hours($ee['gintai']);
                $ee['kintai']=abs($ee['eintai']-$ee['gintai']);
                $ee['et']=\Custom\Session\UserFunc::calc_hours($ee['kintai']);
                if($ee['gintai']<$ee['eintai']){
                    $ee['gep']='blue';
                }else if($ee['gintai']>$ee['eintai']){
                    $ee['gep']='red';
                }else if($ee['gintai']==$ee['eintai']){
                    $ee['gep']='black';
                }
            }


            if($params['holiday_type']!=''){
                $ee['holiday']=$params['holiday'];
                $ee['holiday_type']=$params['holiday_type'];
            }
            $ee['dates']=$params['dates'];

            $rr[$ke]=$ee;
        }

        if($rr[$ke]==''){
            if($params['holiday_type']!=''){
                $rr[$ke]['holiday']=$params['holiday'];
                $rr[$ke]['holiday_type']=$params['holiday_type'];
            }
            if($params['member_holiday_type']!=''){
                $qry=$this->sql->select("commute_work_record")->where("left(reg_date,6)='".substr(str_replace("-","",$dates),0,6)."'");
                $qry->where("commute_work_record.employee_idx='".$params['employee_idx']."'");
                $qry->join("employee_info_1","employee_info_1.employee_idx=commute_work_record.employee_idx",array("employee_name_kanji_1"=>"employee_name_kanji_1","employee_name_kanji_2"=>"employee_name_kanji_2","employee_name_kana_1"=>"employee_name_kana_1","employee_name_kana_2"=>"employee_name_kana_2"),"LEFT");
                $qry->join("project_info","project_info.project_no=commute_work_record.project_no",array("project_name"=>"project_name","work_start_time"=>"work_start_time","work_end_time"=>"work_end_time","break_start_time"=>"break_start_time","break_end_time"=>"break_end_time","break_start_time_2"=>"break_start_time_2","break_end_time_2"=>"break_end_time_2","break_start_time_3"=>"break_start_time_3","break_end_time_3"=>"break_end_time_3","break_start_time_4"=>"break_start_time_4","break_end_time_4"=>"break_end_time_4"),"LEFT")->limit(1);
                $ee=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();

                $ee=$this->calculation_eintai($ee,$dates);

                $eintai=(((($ee['we']-$ee['ws'])-$ee['break_time'])-$ee['work_break_time_2'])-$ee['work_break_time_3'])-$ee['work_break_time_4'];

                $rr[$ke]['eintai']=$eintai;
//                echo $eintai;exit;
                $rr[$ke]['member_holiday']=$params['member_holiday'];
                $rr[$ke]['member_holiday_type']=$params['member_holiday_type'];
            }
            $rr[$ke]['dates']=$params['dates'];
        }

        if($r['project_no']!=''){
//            print_r($rr);exit;
        }
        return $rr;
    }

    public function getAttendanceListMonthly202404($params){
        $dates=str_replace("-","",$params['dates']);
        $emp_info_array =array("employee_no"=>"employee_no","sortname" => new Expression("concat(employee_name_kana_1, employee_name_kana_2)"),"employee_name_kanji_1"=>"employee_name_kanji_1","employee_name_kanji_2"=>"employee_name_kanji_2","employee_name_kana_1"=>"employee_name_kana_1","employee_name_kana_2"=>"employee_name_kana_2","depart_code"=>"depart_code","position_code"=>"position_code","employee_idx"=>"employee_idx");

        $qry=$this->sql->select("commute_work_record_monthly")->where(array("reg_date"=>$dates,"new_type"=>"y"))->group("commute_work_record_monthly.employee_idx");
        $qry->group("commute_work_record_monthly.employee_idx");
        $qry->join("employee_info_1","commute_work_record_monthly.employee_idx=employee_info_1.employee_idx",$emp_info_array,"INNER");

        $qry->join("master_position","employee_info_1.position_code=master_position.position_code",array("position_name"=>"position_name"),"LEFT");

        if($params['sibori']==''){
            $qry->where("employee_info_1.employee_type in(1,2,3,4,5)");
        }
        if($params['sibori']=='only_employeer'){
            $qry->where("employee_info_1.employee_type = 1");
        }
        if($params['sibori']=='without_employeer'){
            $qry->where("employee_info_1.employee_type in(2,3,4,5)");
        }

        if($params['search_key']!=''){
            $qry->where("
                    (concat(employee_info_1.employee_name_kanji_1,employee_info_1.employee_name_kanji_2) like '%".$params['search_key']."%'
                    or concat(employee_info_1.employee_name_kana_1,employee_info_1.employee_name_kana_2) like '%".$params['search_key']."%'
                    )
                ");
        }
        $res=$this->sql->prepareStatementForSqlObject($qry)->execute();
        $ar=[];
        $emp = '';
        foreach($res as $r){
            $qry = $this->sql->select("master_depart")->where(array("depart_first_code"=>substr($r['depart_code'],0,3),"depart_second_code"=>"000"));
            $fname = $this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            $dname1 = $fname['depart_name'];
            $dname2 = '';
            $dname3 = '';
            $dname4 = '';
            if(substr($r['depart_code'],3,3)!='000'){
                $qry = $this->sql->select("master_depart")->where(array("depart_first_code"=>substr($r['depart_code'],0,3),"depart_second_code"=>substr($r['depart_code'],3,3),"depart_third_code"=>"000"));
                $fname = $this->sql->prepareStatementForSqlObject($qry)->execute()->current();
                $dname2 = $fname['depart_name'];
            }
            if(substr($r['depart_code'],6,3)!='000'){
                $qry = $this->sql->select("master_depart")->where(array("depart_first_code"=>substr($r['depart_code'],0,3),"depart_second_code"=>substr($r['depart_code'],3,3),"depart_third_code"=>substr($r['depart_code'],6,3),"depart_forth_code"=>"000"));
                $fname = $this->sql->prepareStatementForSqlObject($qry)->execute()->current();
                $dname3 = $fname['depart_name'];
            }
            if(substr($r['depart_code'],-3,3)!='000'){
                $qry = $this->sql->select("master_depart")->where(array("depart_first_code"=>substr($r['depart_code'],0,3),"depart_second_code"=>substr($r['depart_code'],3,3),"depart_third_code"=>substr($r['depart_code'],6,3),"depart_forth_code"=>substr($r['depart_code'],-3,3)));
                $fname = $this->sql->prepareStatementForSqlObject($qry)->execute()->current();
                $dname4 = $fname['depart_name'];
            }
            $r['depart_name']=$dname1." ".$dname2." ".$dname3." ".$dname4;
            if(str_replace(" ","",$r['depart_name'])==""){
                $r['depart_name'] = '未設定';
            }


            $qa['employee_idx']=$r['employee_idx'];
            $qa['dates']=$params['dates'];
            // echo "<pre>";print_r($qa);echo "</pre>";
            $pres = $this->getAttendanceListMember2024($qa);
            // echo "<pre>";
            $new_r = null;
            foreach($pres as $date => $l){
                // print_r($l['holiday']);
                // echo "\n";

                if($new_r['work_days']==''){
                    $new_r['work_days']=0;
                }
                if($new_r['early_out']==''){
                    $new_r['early_out']=0;
                }
                if($new_r['late_days']==''){
                    $new_r['late_days']=0;
                }
                if($new_r['work_days_home']==''){
                    $new_r['work_days_home']=0;
                }
                if($new_r['paid_vac_days']==''){
                    $new_r['paid_vac_days']=0;
                }

                if($l['holiday']['holiday_type']=='10'){
                    $new_r['paid_vac_days']+=1.0;
                }
                if($l['holiday']['holiday_type']=='11' || $l['holiday']['holiday_type']=='12'){
                    $new_r['paid_vac_days']+=0.5;
                }
                if( $l['holiday']['holiday_type']!='10' && 
                    $l['holiday']['holiday_type']!='11' && 
                    $l['holiday']['holiday_type']!='12' && 
                    $l['holiday']['holiday_type']!=''){
                    $new_r['holidays']++;
                }

                if($l['start_at']!=''){
                    $new_r['work_days']++;
                }
                if($l['is_early']=='y'){
                    $new_r['early_out']++;
                }
                if($l['is_late']=='y'){
                    $new_r['late_days']++;
                }

                $new_r['work_time_mins'] += $l['work_time_mins'];
                $new_r['in_legal_overtime_mins'] += $l['in_legal_overtime_mins'];
                $new_r['overwork_time_mins'] += $l['out_legal_overtime_mins'];
                $new_r['night_overtime_mins'] += $l['night_overtime_mins'];
                $new_r['holiday_overtime_mins'] += $l['holiday_overtime_mins'];
                $new_r['legal_holiday_overtime_mins'] += $l['legal_holiday_overtime_mins'];
                $new_r['holiday_night_overtime_mins'] += $l['holiday_night_overtime_mins'];
                if(date("w",strtotime($date))!=6 && date("w",strtotime($date))!=0 && $l['govholiday']==''){
                    $new_r['required_work_days']++;
                }
                $new_r['paid_holiday_mins']=$new_r['paid_vac_days']*8*60;

                if($l['is_telework']=='y'){
                    $new_r['work_days_home']++;
                }

                if($l['default_daily_work_mins']!='' && $l['default_daily_work_mins']!='0'){
                    $new_r['default_daily_work_mins']=$l['default_daily_work_mins'];
                }

                $new_r['total_paid_mins'] = $new_r['work_time_mins'] + $new_r['paid_holiday_mins'];

            }
            // print_r($new_r);
            // echo "</pre>";

            if(is_array($new_r)){
                $r = array_merge($r,$new_r);
            }
            unset($new_r);

            $ar[]=$r;
            $emp.=$r['employee_idx'].",";
        }


        $emp = substr($emp,0,strlen($emp)-1);
        $qry=$this->sql->select("employee_info_1")->columns($emp_info_array)->where(array("employee_no!=''","work_status"=>'0',"record_status"=>"0"));
        if($emp!=''){
            $qry->where(array("employee_idx not in (".$emp.")"));
        }

        if($params['sibori']==''){
            $qry->where("employee_info_1.employee_type in(1,2,3,4,5)");
        }
        if($params['sibori']=='only_employeer'){
            $qry->where("employee_info_1.employee_type = 1");
        }
        if($params['sibori']=='without_employeer'){
            $qry->where("employee_info_1.employee_type in(2,3,4,5)");
        }

        if($params['search_key']!=''){
            $qry->where("
                    (concat(employee_info_1.employee_name_kanji_1,employee_info_1.employee_name_kanji_2) like '%".$params['search_key']."%'
                    or concat(employee_info_1.employee_name_kana_1,employee_info_1.employee_name_kana_2) like '%".$params['search_key']."%'
                    )
                ");
        }
        $qry->join("master_position","employee_info_1.position_code=master_position.position_code",array("position_name"=>"position_name"),"LEFT");

        $row=$this->sql->prepareStatementForSqlObject($qry)->execute();
        foreach($row as $r){
            $qry = $this->sql->select("master_depart")->where(array("depart_first_code"=>substr($r['depart_code'],0,3),"depart_second_code"=>"000"));
            $fname = $this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            $dname1 = $fname['depart_name'];
            $dname2 = '';
            $dname3 = '';
            $dname4 = '';
            if(substr($r['depart_code'],3,3)!='000'){
                $qry = $this->sql->select("master_depart")->where(array("depart_first_code"=>substr($r['depart_code'],0,3),"depart_second_code"=>substr($r['depart_code'],3,3),"depart_third_code"=>"000"));
                $fname = $this->sql->prepareStatementForSqlObject($qry)->execute()->current();
                $dname2 = $fname['depart_name'];
            }
            if(substr($r['depart_code'],6,3)!='000'){
                $qry = $this->sql->select("master_depart")->where(array("depart_first_code"=>substr($r['depart_code'],0,3),"depart_second_code"=>substr($r['depart_code'],3,3),"depart_third_code"=>substr($r['depart_code'],6,3),"depart_forth_code"=>"000"));
                $fname = $this->sql->prepareStatementForSqlObject($qry)->execute()->current();
                $dname3 = $fname['depart_name'];
            }
            if(substr($r['depart_code'],-3,3)!='000'){
                $qry = $this->sql->select("master_depart")->where(array("depart_first_code"=>substr($r['depart_code'],0,3),"depart_second_code"=>substr($r['depart_code'],3,3),"depart_third_code"=>substr($r['depart_code'],6,3),"depart_forth_code"=>substr($r['depart_code'],-3,3)));
                $fname = $this->sql->prepareStatementForSqlObject($qry)->execute()->current();
                $dname4 = $fname['depart_name'];
            }
            $r['depart_name']=$dname1." ".$dname2." ".$dname3." ".$dname4;
            if(str_replace(" ","",$r['depart_name'])==""){
                $r['depart_name'] = '未設定';
            }

            $qa['employee_idx']=$r['employee_idx'];
            $qa['dates']=$params['dates'];
            // echo "<pre>";print_r($qa);echo "</pre>";
            $pres = $this->getAttendanceListMember2024($qa);
            // echo "<pre>";
            $new_r = null;
            foreach($pres as $date => $l){
                // print_r($l['holiday']);
                // echo "\n";

                if($new_r['work_days']==''){
                    $new_r['work_days']=0;
                }
                if($new_r['early_out']==''){
                    $new_r['early_out']=0;
                }
                if($new_r['late_days']==''){
                    $new_r['late_days']=0;
                }
                if($new_r['work_days_home']==''){
                    $new_r['work_days_home']=0;
                }
                if($new_r['paid_vac_days']==''){
                    $new_r['paid_vac_days']=0;
                }

                if($l['holiday']['holiday_type']=='10'){
                    $new_r['paid_vac_days']+=1.0;
                }
                if($l['holiday']['holiday_type']=='11' || $l['holiday']['holiday_type']=='12'){
                    $new_r['paid_vac_days']+=0.5;
                }
                if( $l['holiday']['holiday_type']!='10' && 
                    $l['holiday']['holiday_type']!='11' && 
                    $l['holiday']['holiday_type']!='12' && 
                    $l['holiday']['holiday_type']!=''){
                    $new_r['holidays']++;
                }

                if($l['start_at']!=''){
                    $new_r['work_days']++;
                }
                if($l['is_early']=='y'){
                    $new_r['early_out']++;
                }
                if($l['is_late']=='y'){
                    $new_r['late_days']++;
                }

                $new_r['work_time_mins'] += $l['work_time_mins'];
                $new_r['in_legal_overtime_mins'] += $l['in_legal_overtime_mins'];
                $new_r['overwork_time_mins'] += $l['out_legal_overtime_mins'];
                $new_r['night_overtime_mins'] += $l['night_overtime_mins'];
                $new_r['holiday_overtime_mins'] += $l['holiday_overtime_mins'];
                $new_r['legal_holiday_overtime_mins'] += $l['legal_holiday_overtime_mins'];
                $new_r['holiday_night_overtime_mins'] += $l['holiday_night_overtime_mins'];
                if(date("w",strtotime($date))!=6 && date("w",strtotime($date))!=0 && $l['govholiday']==''){
                    $new_r['required_work_days']++;
                }
                $new_r['paid_holiday_mins']=$new_r['paid_vac_days']*$new_r['default_daily_work_mins'];

                if($l['is_telework']=='y'){
                    $new_r['work_days_home']++;
                }

                if($l['default_daily_work_mins']!='' && $l['default_daily_work_mins']!='0'){
                    $new_r['default_daily_work_mins']=$l['default_daily_work_mins'];
                }

                $new_r['total_paid_mins'] = $new_r['work_time_mins'] + $new_r['paid_holiday_mins'];

            }
            // print_r($new_r);
            // echo "</pre>";

            if(is_array($new_r)){
                $r = array_merge($r,$new_r);
            }
            unset($new_r);
            $ar[]=$r;
        }

       // echo "<pre>";print_r($ar);exit;
        if($params['sort']=='depart_asc'){
            $aan=$ar;
            $ar=$this->sortArrayByKey($aan,'depart_code',SORT_ASC,'position_code',SORT_ASC);
        }else if($params['sort']=='worktime_asc'){
            $aan=$ar;
            $ar=$this->sortArrayByKey($aan,'work_time_mins',SORT_ASC);
        }else if($params['sort']=='worktime_desc'){
            $aan=$ar;
            $ar=$this->sortArrayByKey($aan,'work_time_mins',SORT_DESC);
        }else if($params['sort']=='name_asc'){
            $aan=$ar;
            $ar=$this->sortArrayByKey($aan,'sortname',SORT_ASC);
        }else if($params['sort']=='name_desc'){
            $aan=$ar;
            $ar=$this->sortArrayByKey($aan,'sortname',SORT_DESC);
        }
            // exit;
        return $ar;
    }


    public function getAttendanceListMonthly($params){
        $dates=str_replace("-","",$params['dates']);
        $qry=$this->sql->select("commute_work_record")
                ->columns(array(
                    "employee_idx"=>"employee_idx",
                    "project_no"=>"project_no",
                  ))
                ->where("left(reg_date,6)='".substr($dates,0,6)."' and action='1'");
        $qry->group("employee_idx");


        if($params['search_key']!=''){
            if($employee_info_1_included!=true){
                $qry->join("employee_info_1","commute_work_record.employee_idx=employee_info_1.employee_idx",array(),"INNER");
            }
            if($project_info_included!=true){
                $qry->join("project_info","commute_work_record.project_no=project_info.project_no",array(),"INNER");
            }
            $qry->where("
                    (concat(employee_info_1.employee_name_kanji_1,employee_info_1.employee_name_kanji_2) like '%".$params['search_key']."%'
                    or concat(employee_info_1.employee_name_kana_1,employee_info_1.employee_name_kana_2) like '%".$params['search_key']."%'
                    or project_info.project_name like '%".$params['search_key']."%'
                    )and time is not null
                ");
        }


        $res=$this->sql->prepareStatementForSqlObject($qry)->execute();
        $ar=[];
        foreach($res as $r){
            unset($arr);
            $params['employee_idx']=$r['employee_idx'];
            $params['project_no']=$r['project_no'];
            $projectInfo=$this->getEmployeeProjectLoad($params);
//            echo "<br/>";print_r($projectInfo);echo "<br/>";

            if($params['dates']!=date("Y-m") && $params['dates']!=date("Y-m",time()-60*60*24*30)){
                $qry=$this->sql->select("commute_work_record_monthly")->where("employee_idx='".$params['employee_idx']."' and reg_date='".str_replace("-","",$params['dates'])."'");
                $datacom=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            }
            if($datacom['reg_date']!=''){
                $datacom['dates']=substr($datacom['reg_date'],0,4)."-".substr($datacom['reg_date'],-2,2);
                $datacom['working_day']=$datacom['calc_workingday'];
                $datacom['eintai']=$datacom['calc_defaulwork'];
                $datacom['calc_full']=$datacom['calc_fullwork'];
                $datacom['calc_real']=$datacom['calc_realwork'];

            }else{
//                print_r($params);
                $qry=$this->sql->select("commute_work_record_monthly")->where("employee_idx='".$params['employee_idx']."' and reg_date='".str_replace("-","",$params['dates'])."'");
                $datacoms=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();

                $datacom=$this->getAttendanceListMember($params);
//                echo "<pre>";print_r($datacom);echo "</pre>";
                $datacom['dates']=$params['dates']."".substr("0".$i,-2,2)."01";
                $pjinfo=$this->calculation_eintai($projectInfo[0],$datacom['dates']);
    //            echo "<br/>".\Custom\Session\UserFunc::calc_hours(($pjinfo['eintai']*$datacom['working_day']))['kanji']."<br/>"."<br/>";
                $datacom['eintai']=($pjinfo['eintai']*$datacom['working_day']);
                $datacom['consent_status']=$datacoms['consent_status'];
//                echo "<pre>";print_r($datacom);exit;



                if($datacoms['idx']!=''){
                    $qry=$this->sql->update("commute_work_record_monthly")->set(array(
                        "calc_fullwork"=>$datacom['calc_full'],
                        "calc_realwork"=>$datacom['calc_real'],
                        "calc_defaulwork"=>$datacom['work_default'],
                        "calc_fullfree"=>$datacom['calc_fullfree'],
                        "calc_halffree"=>$datacom['calc_halffree'],
                        "calc_nightwork"=>$datacom['work_night'],
                        "calc_late"=>$datacom['calc_late'],
                        "calc_early"=>$datacom['calc_early'],
                        "calc_freeday"=>$datacom['calc_freeday'],
                        "calc_workingday"=>$datacom['working_day'],
                        "worker_name"=>$projectInfo[0]['employee_name_kanji_1']." ".$projectInfo[0]['employee_name_kanji_2']." （".$projectInfo[0]['employee_name_kana_1']." ".$projectInfo[0]['employee_name_kana_2']."）",
                        "worker_name_1"=>$projectInfo[0]['employee_name_kanji_1']." ".$projectInfo[0]['employee_name_kanji_2'],
                        "worker_name_2"=>$projectInfo[0]['employee_name_kana_1']." ".$projectInfo[0]['employee_name_kana_2'],
                        "wdate"=>date("Y-m-d H:i:s")
                    ))->where("idx='".$datacoms['idx']."'");
                    $this->sql->prepareStatementForSqlObject($qry)->execute();

                }else{
                    $qry=$this->sql->insert("commute_work_record_monthly")->values(array(
                        "employee_idx"=>$params['employee_idx'],
                        "reg_date"=>str_replace("-","",$params['dates']),
                        "calc_fullwork"=>$datacom['calc_full'],
                        "calc_realwork"=>$datacom['calc_real'],
                        "calc_defaulwork"=>$datacom['eintai'],
                        "calc_fullfree"=>$datacom['calc_fullfree'],
                        "calc_halffree"=>$datacom['calc_halffree'],
                        "calc_nightwork"=>$datacom['work_night'],
                        "calc_late"=>$datacom['calc_late'],
                        "calc_early"=>$datacom['calc_early'],
                        "calc_freeday"=>$datacom['calc_freeday'],
                        "calc_workingday"=>$datacom['working_day'],
                        "worker_name"=>$projectInfo[0]['employee_name_kanji_1']." ".$projectInfo[0]['employee_name_kanji_2']." （".$projectInfo[0]['employee_name_kana_1']." ".$projectInfo[0]['employee_name_kana_2']."）",
                        "worker_name_1"=>$projectInfo[0]['employee_name_kanji_1']." ".$projectInfo[0]['employee_name_kanji_2'],
                        "worker_name_2"=>$projectInfo[0]['employee_name_kana_1']." ".$projectInfo[0]['employee_name_kana_2'],
                        "wdate"=>date("Y-m-d H:i:s")
                    ));
    //                echo "NAME:".$projectInfo[0]['employee_name_kanji_1']."<br/>";
                    $this->sql->prepareStatementForSqlObject($qry)->execute();
                }

            }
            $arr=$datacom;




//            $arr=$this->getAttendanceListMember($params);
//            echo "<pre>";print_r($arr);exit;

            $arr['employee_idx']=$r['employee_idx'];
            $arr['project_no']=$r['project_no'];

            $arr['gintai_full']=\Custom\Session\UserFunc::calc_hours($arr['calc_full']);
            $arr['gintai_justwork']=\Custom\Session\UserFunc::calc_hours($arr['calc_real']);
            $arr['gintai_kijun']=\Custom\Session\UserFunc::calc_hours($arr['work_default']);
            $arr['calc_halffree']=\Custom\Session\UserFunc::calc_hours($arr['calc_halffree']);
            $arr['calc_fullfree']=\Custom\Session\UserFunc::calc_hours($arr['calc_fullfree']);
            $arr['work_night']=\Custom\Session\UserFunc::calc_hours($arr['work_night']);

            $arr['employee_name_kanji_1']=$arr['worker_name_1'];
            $arr['employee_name_kana_1']=$arr['worker_name_2'];
            $arr['name_sort']=$arr['worker_name_2'];

            $qry=$this->sql->select("project_info")->where("project_no='".$r['project_no']."'");
            $pres=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            $arr['project_name']=$pres['project_name'];
            $arr['work_min_time']=$pres['work_min_time'];
            $arr['work_max_time']=$pres['work_max_time'];

            $arr['consent_status']=$arr['consent_status'];

            $ar[]=$arr;
        }



        if($params['sort']=='depart_asc'){
            $aan=[];
            foreach($ar as $ax){
                $aan[]=$ax;
            }
            $ar=$this->sortArrayByKey($aan,'depart_code',SORT_ASC);
            $aax=[];
            foreach($ar as $ax){
                $aax[]=$ax;
            }
            $ar=$aax;

        }else if($params['sort']=='name_asc'){
            $aan=[];
            foreach($ar as $ax){
                $aan[]=$ax;
            }
            $ar=$this->sortArrayByKey($aan,'name_sort',SORT_ASC);
            $aax=[];
            foreach($ar as $ax){
                $aax[]=$ax;
            }
            $ar=$aax;
        }else if($params['sort']=='name_desc'){
            $aan=[];
            foreach($ar as $ax){
                $aan[]=$ax;
            }
            $ar=$this->sortArrayByKey($aan,'name_sort',SORT_DESC);
            $aax=[];
            foreach($ar as $ax){
                $aax[]=$ax;
            }
            $ar=$aax;
        }else if($params['sort']=='project_asc'){
            $aan=[];
            foreach($ar as $ax){
                $aan[]=$ax;
            }
            $ar=$this->sortArrayByKey($aan,'project_name',SORT_ASC);
            $aax=[];
            foreach($ar as $ax){
                $aax[]=$ax;
            }
            $ar=$aax;
        }else if($params['sort']=='project_desc'){
            $aan=[];
            foreach($ar as $ax){
                $aan[]=$ax;
            }
            $ar=$this->sortArrayByKey($aan,'project_name',SORT_DESC);
            $aax=[];
            foreach($ar as $ax){
                $aax[]=$ax;
            }
            $ar=$aax;
        }else if($params['sort']=='worktime_asc'){
            $aan=[];
            foreach($ar as $ax){
                $aan[]=$ax;
            }
            $ar=$this->sortArrayByKey($aan,'calc_real',SORT_ASC);
            $aax=[];
            foreach($ar as $ax){
                $aax[]=$ax;
            }
            $ar=$aax;
        }else if($params['sort']=='worktime_desc'){
            $aan=[];
            foreach($ar as $ax){
                $aan[]=$ax;
            }
            $ar=$this->sortArrayByKey($aan,'calc_real',SORT_DESC);
            $aax=[];
            foreach($ar as $ax){
                $aax[]=$ax;
            }
            $ar=$aax;

        }
        return $ar;
    }




    public function getAttendanceListYearly($params){
        $dates=str_replace("-","",$params['dates']);
        $qry=$this->sql->select("commute_work_record")
                ->columns(array(
                    "employee_idx"=>"employee_idx",
                    "project_no"=>"project_no",
                  ))
                ->where("left(reg_date,4)='".substr($dates,0,4)."' and action='1'");
        $qry->group("employee_idx");

        if($params['search_key']!=''){
            if($employee_info_1_included!=true){
                $qry->join("employee_info_1","commute_work_record.employee_idx=employee_info_1.employee_idx",array(),"INNER");
            }
            if($project_info_included!=true){
                $qry->join("project_info","commute_work_record.project_no=project_info.project_no",array(),"INNER");
            }
            $qry->where("
                    (concat(employee_info_1.employee_name_kanji_1,employee_info_1.employee_name_kanji_2) like '%".$params['search_key']."%'
                    or concat(employee_info_1.employee_name_kana_1,employee_info_1.employee_name_kana_2) like '%".$params['search_key']."%'
                    or project_info.project_name like '%".$params['search_key']."%'
                    )and time is not null
                ");
        }


        $res=$this->sql->prepareStatementForSqlObject($qry)->execute();
        $ar=[];
        $aiai=0;
        foreach($res as $r){
            unset($arr);
            $params['employee_idx']=$r['employee_idx'];
            $params['project_no']=$r['project_no'];
            $params['dates']=$dates;
            $params['not_dailylist']='yes';
            $arr=$this->getAttendanceListMemberYearly($params);

            $arr['employee_idx']=$r['employee_idx'];
            $arr['project_no']=$r['project_no'];

            $arr['gintai_full']=\Custom\Session\UserFunc::calc_hours($arr['calc_full']);
            $arr['gintai_justwork']=\Custom\Session\UserFunc::calc_hours($arr['calc_real']);
            $arr['gintai_kijun']=\Custom\Session\UserFunc::calc_hours($arr['work_default']);
            $arr['calc_halffree']=\Custom\Session\UserFunc::calc_hours($arr['calc_halffree']);
            $arr['calc_fullfree']=\Custom\Session\UserFunc::calc_hours($arr['calc_fullfree']);
            $arr['work_night']=\Custom\Session\UserFunc::calc_hours($arr['work_night']);

            $arr['employee_name_kanji_1']=$arr['worker_name_1'];
            $arr['employee_name_kana_1']=$arr['worker_name_2'];

            $qry=$this->sql->select("project_info")->where("project_no='".$r['project_no']."'");
            $pres=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            $arr['project_name']=$pres['project_name'];
            $arr['work_min_time']=$pres['work_min_time'];
            $arr['work_max_time']=$pres['work_max_time'];
            $ar[]=$arr;
            $aiai++;
        }

//        echo "<pre>";print_r($ar);exit;

        if($params['sort']=='name_asc'){
            $aan=[];
            foreach($ar as $ax){
                $aan[]=$ax;
            }
            $ar=$this->sortArrayByKey($aan,'worker_name_2',SORT_ASC);
            $aax=[];
            foreach($ar as $ax){
                $aax[]=$ax;
            }
            $ar=$aax;
        }else if($params['sort']=='name_desc'){
            $aan=[];
            foreach($ar as $ax){
                $aan[]=$ax;
            }
            $ar=$this->sortArrayByKey($aan,'worker_name_2',SORT_DESC);
            $aax=[];
            foreach($ar as $ax){
                $aax[]=$ax;
            }
            $ar=$aax;
        }else if($params['sort']=='project_asc'){
            $aan=[];
            foreach($ar as $ax){
                $aan[]=$ax;
            }
            $ar=$this->sortArrayByKey($aan,'project_name',SORT_ASC);
            $aax=[];
            foreach($ar as $ax){
                $aax[]=$ax;
            }
            $ar=$aax;
        }else if($params['sort']=='project_desc'){
            $aan=[];
            foreach($ar as $ax){
                $aan[]=$ax;
            }
            $ar=$this->sortArrayByKey($aan,'project_name',SORT_DESC);
            $aax=[];
            foreach($ar as $ax){
                $aax[]=$ax;
            }
            $ar=$aax;
        }else if($params['sort']=='worktime_asc'){
            $aan=[];
            foreach($ar as $ax){
                $aan[]=$ax;
            }
            $ar=$this->sortArrayByKey($aan,'working_realtime',SORT_ASC);
            $aax=[];
            foreach($ar as $ax){
                $aax[]=$ax;
            }
            $ar=$aax;
        }else if($params['sort']=='worktime_desc'){
            $aan=[];
            foreach($ar as $ax){
                $aan[]=$ax;
            }
            $ar=$this->sortArrayByKey($aan,'working_realtime',SORT_DESC);
            $aax=[];
            foreach($ar as $ax){
                $aax[]=$ax;
            }
            $ar=$aax;

        }





        return $ar;
    }
    




    public function getHolidayJsonCalendar(){
         
//        $da=file_get_contents("https://holidays-jp.github.io/api/v1/date.json");
//        $da=file_get_contents($_SERVER['DOCUMENT_ROOT']."/js/yasumi2018.json");
/*
        $master_holiday=json_decode($da);
        if(sizeof($master_holiday)>0){
            foreach($master_holiday as $dates => $name){
                $qry=$this->sql->select("master_holiday")->where("holiday_date='".$dates."'");
                $res=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
                if($res['holiday_date']==''){
                    $qry=$this->sql->insert("master_holiday")->values(array("holiday_date"=>$dates,"holiday_name"=>$name));
                    $this->sql->prepareStatementForSqlObject($qry)->execute();
                }
            }
        }
*/
    }




    public function getAttendanceDayUserMonth($params){
        $dates=str_replace("-","",$params['dates']);
        $qry=$this->sql->select("commute_work_record")->where("reg_date='".$dates."'");
        $qry->where("commute_work_record.employee_idx='".$params['employee_idx']."'");
//        if($params['ymdall']!='no'){
            $qry->join("employee_info_1","employee_info_1.employee_idx=commute_work_record.employee_idx",array("employee_name_kanji_1"=>"employee_name_kanji_1","employee_name_kanji_2"=>"employee_name_kanji_2","employee_name_kana_1"=>"employee_name_kana_1","employee_name_kana_2"=>"employee_name_kana_2"),"LEFT");
//        }
        $qry->join("project_info","project_info.project_no=commute_work_record.project_no",array("project_name"=>"project_name","work_start_time"=>"work_start_time","work_end_time"=>"work_end_time","break_start_time"=>"break_start_time","break_end_time"=>"break_end_time","break_start_time_2"=>"break_start_time_2","break_end_time_2"=>"break_end_time_2","break_start_time_3"=>"break_start_time_3","break_end_time_3"=>"break_end_time_3","break_start_time_4"=>"break_start_time_4","break_end_time_4"=>"break_end_time_4"),"LEFT");

        $qry->join("commute_holiday",new Expression("commute_holiday.employee_idx=commute_work_record.employee_idx and commute_holiday.project_no=commute_work_record.project_no and commute_holiday.start_date<='".$dates."' and commute_holiday.end_date>='".$dates."'"),array("holiday_start_date"=>"start_date","holiday_end_date"=>"end_date","holiday_uses_days"=>"uses_days","holiday_reason"=>"reason","holiday_type"=>"holiday_type"),"LEFT");

        $res=$this->sql->prepareStatementForSqlObject($qry)->execute();
        $exists=[];
        foreach($res as $r){
            if($exists[$r['employee_idx'].$r['project_no'].$r['reg_date']]==''){
                $exists[$r['employee_idx'].$r['project_no'].$r['reg_date']]=$r;
            }
            if($r['action']=='1'){
                $exists[$r['employee_idx'].$r['project_no'].$r['reg_date']]['start_time']=$r['time'];
            }else if($r['action']=='2'){
                $exists[$r['employee_idx'].$r['project_no'].$r['reg_date']]['end_time']=$r['time'];
                $exists[$r['employee_idx'].$r['project_no'].$r['reg_date']]['gintai_full']=$r['gintai_full'];
                $exists[$r['employee_idx'].$r['project_no'].$r['reg_date']]['gintai_justwork']=$r['gintai_justwork'];
                $exists[$r['employee_idx'].$r['project_no'].$r['reg_date']]['gintai_kijun']=$r['gintai_kijun'];
//                echo "<br/><br/>".$r['employee_idx']." : ".$r['reg_date']."] ".$exists[$r['employee_idx'].$r['project_no'].$r['reg_date']]['gintai_full']." ".$exists[$r['employee_idx'].$r['project_no'].$r['reg_date']]['gintai_justwork']." ".$exists[$r['employee_idx'].$r['project_no'].$r['reg_date']]['gintai_kijun']."<br/>";
            }
        }

        foreach($exists as $ee){
            if($ee['start_time']!=''){
                $ee['ls']=strtotime("20200101".substr("0".$ee['start_time'],-6,6));
            }
            if($ee['end_time']!=''){
                if($ee['start_time']!=''){
                    if($ee['end_time']<$ee['start_time']){
                        $ee['le']=strtotime("20200102".substr("0".$ee['end_time'],-6,6));
                    }else{
                        $ee['le']=strtotime("20200101".substr("0".$ee['end_time'],-6,6));
                    }
                }else{
                    $ee['le']=strtotime("20200101".substr("0".$ee['end_time'],-6,6));
                }
            }

            if($ee['work_start_time']!=''){
                $ee['ws']=strtotime("20200101".$ee['work_start_time']);
            }
            if($ee['work_end_time']!=''){
                $ee['we']=strtotime("20200101".$ee['work_end_time']);
            }

            if($ee['break_start_time']!='' && $ee['break_end_time']!=''){
                if(intval($ee['start_time'])<intval($ee['break_start_time']."00")){
                    $bs=strtotime("20200101".$ee['break_start_time']);
                    $be=strtotime("20200101".$ee['break_end_time']);
                    $ee['break_time']=$be-$bs;
                }
            }

            if($ee['break_start_time_2']!='' && $ee['break_end_time_2']!=''){
                if(intval($ee['break_end_time_2']."00")<intval($ee['end_time'])){
                    $bs=strtotime("20200101".$ee['break_start_time_2']);
                    $be=strtotime("20200101".$ee['break_end_time_2']);
                    $ee['break_time_2']=$be-$bs;
                }
                if(intval($ee['break_end_time_2']."00")<intval($ee['work_end_time'])){
                    $bs=strtotime("20200101".$ee['break_start_time_2']);
                    $be=strtotime("20200101".$ee['break_end_time_2']);
                    $ee['work_break_time_2']=$be-$bs;
                }
            }

            if($ee['break_start_time_3']!='' && $ee['break_end_time_3']!=''){
                if(intval($ee['break_end_time_3']."00")<intval($ee['end_time'])){
                    $bs=strtotime("20200101".$ee['break_start_time_3']);
                    $be=strtotime("20200101".$ee['break_end_time_3']);
                    $ee['break_time_3']=$be-$bs;
                }
                if(intval($ee['break_end_time_3']."00")<intval($ee['work_end_time'])){
                    $bs=strtotime("20200101".$ee['break_start_time_3']);
                    $be=strtotime("20200101".$ee['break_end_time_3']);
                    $ee['work_break_time_3']=$be-$bs;
                }
            }

            if($ee['break_start_time_4']!='' && $ee['break_end_time_4']!=''){
                if(intval($ee['break_end_time_4']."00")<intval($ee['end_time'])){
                    $bs=strtotime("20200101".$ee['break_start_time_4']);
                    $be=strtotime("20200101".$ee['break_end_time_4']);
                    $ee['break_time_4']=$be-$bs;
                }
                if(intval($ee['break_end_time_4']."00")<intval($ee['work_end_time'])){
                    $bs=strtotime("20200101".$ee['break_start_time_4']);
                    $be=strtotime("20200101".$ee['break_end_time_4']);
                    $ee['work_break_time_4']=$be-$bs;
                }
            }

            if($ee['le']!='' && $ee['ls']!=''){
                if($ee['gintai_full']=='' || $ee['gintai_justwork']=='' || $ee['gintai_kijun']==''){
                    $ee['gintai']=(((($ee['le']-$ee['ls'])-$ee['break_time'])-$ee['break_time_2'])-$ee['break_time_3'])-$ee['break_time_4'];
                    $ee['fintai']=((($ee['le']-$ee['ls'])));
                    $ee['eintai']=(((($ee['we']-$ee['ws'])-$ee['break_time'])-$ee['work_break_time_2'])-$ee['work_break_time_3'])-$ee['work_break_time_4'];
                    $qry=$this->sql->update("commute_work_record")->set(array("start_time"=>$ee['start_time'],"gintai_full"=>$ee['fintai'],"gintai_justwork"=>$ee['gintai'],"gintai_kijun"=>$ee['eintai']))->where("employee_idx='".$ee['employee_idx']."' and project_no='".$ee['project_no']."' and reg_date='".$ee['reg_date']."' and action='2'");
                    $this->sql->prepareStatementForSqlObject($qry)->execute();
//                    print_r($ee);echo "<br/>";
//                    echo "[".$ee['gintai_full']." ".$ee['gintai_justwork']." ".$ee['gintai_kijun']."]".$ee['fintai']." ".$ee['gintai']." ".$ee['eintai']." employee_idx='".$ee['employee_idx']."' and project_no='".$ee['project_no']."' and reg_date='".$ee['reg_date']."' and action='2'<br/>";
                }else{
                    $ee['gintai']=$ee['gintai_justwork'];
                    $ee['fintai']=$ee['gintai_full'];
                    $ee['eintai']=$ee['gintai_kijun'];
                }

                $ee['esp']='black';
                $ee['eep']='black';

                if($ee['ws']!='' && $ee['ls']!=''){
                    $es=abs($ee['ls']-$ee['ws']);
                    $ee['ess']=\Custom\Session\UserFunc::calc_hours($es);
                    if($ee['ls']>$ee['ws']){
                        $ee['esp']='blue';
                    }else if($ee['ls']<$ee['ws']){
                        $ee['esp']='red';
                    }else if($ee['ls']==$ee['ws']){
                        $ee['esp']='black';
                    }
                }
                if($ee['we']!='' && $ee['le']!=''){
                    $eea=abs($ee['le']-$ee['we']);
                    $ee['ees']=\Custom\Session\UserFunc::calc_hours($eea);
                    if($ee['le']<$ee['we']){
                        $ee['eep']='blue';
                    }else if($ee['le']>$ee['we']){
                        $ee['eep']='red';
                    }else if($ee['le']==$ee['we']){
                        $ee['eep']='black';
                    }
                }

                $ee['gt']=\Custom\Session\UserFunc::calc_hours($ee['gintai']);
                $ee['kintai']=abs($ee['eintai']-$ee['gintai']);
                $ee['et']=\Custom\Session\UserFunc::calc_hours($ee['kintai']);
                if($ee['gintai']<$ee['eintai']){
                    $ee['gep']='blue';
                }else if($ee['gintai']>$ee['eintai']){
                    $ee['gep']='red';
                }else if($ee['gintai']==$ee['eintai']){
                    $ee['gep']='black';
                }
            }

            $rr=$ee;
        }


        if($params['ymdall']!='no'){
            $y=substr($dates,0,4);
            $m=substr($dates,4,2);
            $d=substr($dates,-2,2);

            $qry=$this->sql->select("commute_work_record")->where("left(reg_date,6)='".$y.$m."' and reg_date<='".$y."".$m."".$d."' and employee_idx='".$params['employee_idx']."' and action='2'");
            $mall=$this->sql->prepareStatementForSqlObject($qry)->execute();
            $allday=[];
            foreach($mall as $ma){
                $allday[]=$ma;
            }

            $algin=0;
            $flgin=0;
            $elgin=0;
            foreach($allday as $al){
                if($al['gintai_justwork']=='' || $al['gintai_full']=='' || $al['gintai_kijun']==''){
                    $newpar['dates']=$al['reg_date'];
                    $newpar['ymdall']='no';
                    $newpar['employee_idx']=$params['employee_idx'];
                    $al=$this->getAttendanceDayUser($newpar);
                }
                $algin+=$al['gintai_justwork'];
                $flgin+=$al['gintai_full'];
                $elgin+=$al['gintai_kijun'];
            }
            $rr['alleintain']=$elgin;
            $rr['alleintai']=\Custom\Session\UserFunc::calc_hours($elgin);

            $rr['allgintain']=$algin;
            $rr['allgintai']=\Custom\Session\UserFunc::calc_hours($algin);
            if($rr['alleintain']>$rr['allgintain']){
                $rr['allgintaip']='blue';
            }else if($rr['alleintain']<$rr['allgintain']){
                $rr['allgintaip']='red';
            }else{
                $rr['allgintaip']='black';
            }
            $rr['allgintaix']=\Custom\Session\UserFunc::calc_hours(abs($rr['alleintain']-$rr['allgintain']));

            $rr['allfintain']=$flgin;
            $rr['allfintai']=\Custom\Session\UserFunc::calc_hours($flgin);
            if($rr['alleintain']>$rr['allfintain']){
                $rr['allfintaip']='blue';
            }else if($rr['alleintain']<$rr['allfintain']){
                $rr['allfintaip']='red';
            }else{
                $rr['allfintaip']='black';
            }
            $rr['allfintaix']=\Custom\Session\UserFunc::calc_hours(abs($rr['alleintain']-$rr['allfintain']));

        }
        return $rr;
    }
















    public function getEmployeeProjectLoad($params){
        if($params['dates']==''){
            $params['dates']=date("Ymd");
        }
        $qry=$this->sql->select("employee_info_1");
        $qry->join("project_history",new Expression("employee_info_1.employee_idx=project_history.employee_idx"),array("project_no"=>"project_no","start_date"=>"start_date","end_date"=>"end_date"),"LEFT");
        $qry->join("project_info",new Expression("project_info.project_no=project_history.project_no and project_history.end_date>'".$params['dates']."' and project_history.start_date<='".$params['dates']."'"),array("project_name"=>"project_name","work_start_time"=>"work_start_time","work_end_time"=>"work_end_time","break_start_time"=>"break_start_time","break_end_time"=>"break_end_time","break_start_time_2"=>"break_start_time_2","break_end_time_2"=>"break_end_time_2","break_start_time_3"=>"break_start_time_3","break_end_time_3"=>"break_end_time_3","break_start_time_4"=>"break_start_time_4","break_end_time_4"=>"break_end_time_4"),"LEFT");
        $qry->where("employee_info_1.employee_idx='".$params['employee_idx']."'");
        $res=$this->sql->prepareStatementForSqlObject($qry)->execute();
        $rr=[];
        foreach ($res as $r){
            $rr[]=$r;
        }
        return $rr;

    }



    public function getEmployeeList($params){
        $qry=$this->sql->select("employee_info_1");
        $qry->order("employee_name_kanji_1 asc")->order("employee_name_kanji_2 asc");

        $qry->join("master_depart",new Expression("employee_info_1.depart_code=concat(master_depart.depart_first_code,master_depart.depart_second_code,master_depart.depart_third_code,master_depart.depart_forth_code)"),array("depart_name"=>"depart_name"),"LEFT");

        $qry->join("master_position",new Expression("employee_info_1.position_code=master_position.position_code"),array("position_name"=>"position_name"),"LEFT");

        $qry->join("project_info",new Expression("employee_info_1.project_no_1=project_info.project_no"),array("project_name"=>"project_name","start_date"=>"start_date","end_date"=>"end_date"),"LEFT");

        $paginatorAdapter = new DbSelect($qry,$this->adapter);
        $return = new Paginator($paginatorAdapter);
        return $return;

    }


    public function getVisaMaster(){
        $qry=$this->sql->select("master_visa")->order("seq asc");
        return $this->sql->prepareStatementForSqlObject($qry)->execute();
    }

    public function getLastEmployeeNo(){
        $qry=$this->sql->select("employee_info_1")->order("employee_no desc")->limit(1);
        return $this->sql->prepareStatementForSqlObject($qry)->execute();
    }

    public function searchEmployeeNo($employee_no){
        $qry=$this->sql->select("employee_info_1")->where("employee_no='".$employee_no."'");
        $res=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        if($res['employee_idx']!=''){
            return "exists";
        }else{
            return "not_exists";
        }
    }
    public function searchCompanyMail($company_mail){
        $qry=$this->sql->select("employee_info_1")->where("company_mail='".$company_mail."'");
        $res=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        if($res['employee_idx']!=''){
            return "exists";
        }else{
            return "not_exists";
        }
    }

    public function getGroupList($g1='',$g2='',$g3=''){
        $qry=$this->sql->select("master_depart");
        if($g1!=''){
            $qry->where("depart_first_code='".$g1."' and depart_second_code!='000'");
        }else{
            $qry->where("depart_second_code='000'");
        }
        if($g2!=''){
            $qry->where("depart_second_code='".$g2."' and depart_third_code!='000'");
        }else{
            $qry->where("depart_third_code='000'");
        }
        if($g3!=''){
            $qry->where("depart_third_code='".$g3."' and depart_forth_code!='000'");
        }else{
            $qry->where("depart_forth_code='000'");
        }
        $qry->order("depart_first_code asc");
        $qry->order("depart_second_code asc");
        $qry->order("depart_third_code asc");
        $qry->order("depart_forth_code asc");
        $res=$this->sql->prepareStatementForSqlObject($qry)->execute();
        return $res;
    }

    public function getPositionMaster(){
        $qry=$this->sql->select("master_position")->order("seq asc");
        $res=$this->sql->prepareStatementForSqlObject($qry)->execute();
        return $res;
    }

    public function getEmployeeListFromDepartNo($g1){
        $qry=$this->sql->select("employee_info_1")->where("depart_code='".$g1."'");
        $qry->columns(array(
            "name_kanji"=>new Expression("concat(employee_name_kanji_1,' ',employee_name_kanji_2)"),
            "employee_idx"=>"employee_idx"));
        $qry->order("employee_no asc");
        return $this->sql->prepareStatementForSqlObject($qry)->execute();
    }

    public function getAllGroupMaster(){
        $qry=$this->sql->select("master_depart")->where("depart_second_code='000'")->order("depart_first_code asc");
        $res1=$this->sql->prepareStatementForSqlObject($qry)->execute();
        foreach($res1 as $r1){
            $qry=$this->sql->select("master_depart")->where("depart_first_code='".$r1['depart_first_code']."' and depart_second_code!='000' and depart_third_code='000'")->order("depart_second_code asc");
            $res2=$this->sql->prepareStatementForSqlObject($qry)->execute();
            if($res2->count()==0){
                $r['codes']=$r1['depart_first_code'].$r1['depart_second_code'].$r1['depart_third_code'].$r1['depart_forth_code'];
                $r['names']=$r1['depart_name'];
                $rr[]=$r;
            }
            foreach($res2 as $r2){
                $qry=$this->sql->select("master_depart")->where("depart_first_code='".$r1['depart_first_code']."' and depart_second_code='".$r2['depart_second_code']."' and depart_third_code!='000' and depart_forth_code='000'")->order("depart_third_code asc");
                $res3=$this->sql->prepareStatementForSqlObject($qry)->execute();
                if($res3->count()==0){
                    $r['codes']=$r2['depart_first_code'].$r2['depart_second_code'].$r2['depart_third_code'].$r2['depart_forth_code'];
                    $r['names']=$r1['depart_name']." > ".$r2['depart_name'];
                    $rr[]=$r;
                }
                foreach($res3 as $r3){
                    $qry=$this->sql->select("master_depart")->where("depart_first_code='".$r1['depart_first_code']."' and depart_second_code='".$r2['depart_second_code']."' and depart_third_code='".$r3['depart_third_code']."' and depart_forth_code!='000'")->order("depart_forth_code asc");
                    $res4=$this->sql->prepareStatementForSqlObject($qry)->execute();
                    if($res4->count()==0){
                        $r['codes']=$r3['depart_first_code'].$r3['depart_second_code'].$r3['depart_third_code'].$r3['depart_forth_code'];
                        $r['names']=$r1['depart_name']." > ".$r2['depart_name']." > ".$r3['depart_name'];
                        $rr[]=$r;
                    }
                    foreach($res4 as $r4){
                        $r['codes']=$r4['depart_first_code'].$r4['depart_second_code'].$r4['depart_third_code'].$r4['depart_forth_code'];
                        $r['names']=$r1['depart_name']." > ".$r2['depart_name']." > ".$r3['depart_name']." > ".$r4['depart_name'];
                        $rr[]=$r;
                    }
                }
            }
        }
        return $rr;
    }

    public function getSelectedDepartInfo($dp1,$dp2,$dp3,$dp4){
        $qry=$this->sql->select("master_depart");
        $qry->where("depart_first_code='".$dp1."' and depart_second_code='000' and depart_third_code='000' and depart_forth_code='000'");
        $res=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        $rr['1']=$res['depart_name'];

        if($dp2!=''){
            $qry=$this->sql->select("master_depart");
            $qry->where("depart_first_code='".$dp1."' and depart_second_code='".$dp2."' and depart_third_code='000' and depart_forth_code='000'");
            $res=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            $rr['2']=$res['depart_name'];
        }

        if($dp3!=''){
            $qry=$this->sql->select("master_depart");
            $qry->where("depart_first_code='".$dp1."' and depart_second_code='".$dp2."' and depart_third_code='".$dp3."' and depart_forth_code='000'");
            $res=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            $rr['3']=$res['depart_name'];
        }

        if($dp4!=''){
            $qry=$this->sql->select("master_depart");
            $qry->where("depart_first_code='".$dp1."' and depart_second_code='".$dp2."' and depart_third_code='".$dp3."' and depart_forth_code='".$dp4."'");
            $res=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            $rr['4']=$res['depart_name'];
        }
        $rer='';$i=0;
        foreach($rr as $r){
            if($rer!=''){
                $rer.=" / ";
            }
            $rer.=$r;
        }
        return $rer;
    }

    public function getAllLiveProjectMaster(){
        $qry=$this->sql->select("project_info")->where("end_date>='".date("Ymd")."' or end_date is null or end_date=''")->order("end_date asc");
        $res1=$this->sql->prepareStatementForSqlObject($qry)->execute();

        $rr=[];
        foreach($res1 as $r){
            $rr[]=$r;
        }

        return $rr;
    }

    public function getPorjectInfoPreview($project_no){
        $qry=$this->sql->select("project_info")->where("project_no='".$project_no."'");
        $res=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        $res['start_date']=date("Y-m-d",strtotime($res['start_date']));
        $res['end_date']=date("Y-m-d",strtotime($res['end_date']));
        $expstart=explode("-",$res['start_date']);
        $expend=explode("-",$res['end_date']);
        $res['start_date_y']=intval($expstart[0]);
        $res['start_date_m']=intval($expstart[1]);
        $res['start_date_d']=intval($expstart[2]);
        $res['end_date_y']=intval($expend[0]);
        $res['end_date_m']=intval($expend[1]);
        $res['end_date_d']=intval($expend[2]);
        return $res;
    }

    public function saveEmployeeData($s){
        if($s['group_owner']==''){$s['group_owner']='n';}
        if($s['team_manager']==''){$s['team_manager']='n';}
        if($s['hire_date']==''){
            if($s['hire_date_y']!=''){
                $s['hire_date']=$s['hire_date_y'].substr("0".$s['hire_date_m'],-2,2).substr("0".$s['hire_date_d'],-2,2);
            }
        }
        if($s['hire_start_date']==''){
            if($s['hire_start_date_y']!=''){
                $s['hire_start_date']=$s['hire_start_date_y'].substr("0".$s['hire_start_date_m'],-2,2).substr("0".$s['hire_start_date_d'],-2,2);
            }
        }
        if($s['hire_end_date']==''){
            if($s['hire_end_date_y']!=''){
                $s['hire_end_date']=$s['hire_end_date_y'].substr("0".$s['hire_end_date_m'],-2,2).substr("0".$s['hire_end_date_d'],-2,2);
            }
        }
        if($s['depart_code']==''){
            if($s['depart_1']!=''){
                $s['depart_code']=substr($s['depart_1'].$s['depart_2'].$s['depart_3'].$s['depart_4']."0000000000",0,12);
            }
        }
        if($s['position_code']==''){
            if($s['position']!=''){
                $s['position_code']=$s['position'];
            }
        }
        if($s['work_status']==''){
            $s['work_status']='0';
        }
        $data1=array(
            "employee_no"=>$s['employee_no'],
            "company_mail"=>$s['company_mail'],
            "employee_type"=>$s['employee_type'],
            "employee_name_kanji_1"=>$s['employee_name_kanji_1'],
            "employee_name_kanji_2"=>$s['employee_name_kanji_2'],
            "employee_name_kana_1"=>$s['employee_name_kana_1'],
            "employee_name_kana_2"=>$s['employee_name_kana_2'],
            "employee_name_eng_1"=>$s['employee_name_eng_1'],
            "employee_name_eng_2"=>$s['employee_name_eng_2'],
            "hire_date"=>$s['hire_date'],
            "hire_start_date"=>$s['hire_start_date'],
            "hire_end_date"=>$s['hire_end_date'],
            "depart_code"=>$s['depart_code'],
            "group_owner"=>$s['group_owner'],
            "team_manager"=>$s['team_manager'],
            "position_code"=>$s['position_code'],
            "work_status"=>$s['work_status'],
            "mid_consent_id_1"=>$s['mid_consent_id_1'],
            "mid_consent_id_2"=>$s['mid_consent_id_2'],
            "mid_consent_id_3"=>$s['mid_consent_id_3'],
            "mid_consent_id_4"=>$s['mid_consent_id_4'],
            "mid_consent_id_5"=>$s['mid_consent_id_5'],
            "last_consent_id_1"=>$s['last_consent_id_1'],
            "last_consent_id_2"=>$s['last_consent_id_2'],
            "last_consent_id_3"=>$s['last_consent_id_3'],
            "last_consent_id_4"=>$s['last_consent_id_4'],
            "last_consent_id_5"=>$s['last_consent_id_5'],
            "project_no_1"=>$s['project_no_1'],
            "project_no_2"=>$s['project_no_2'],
            "project_no_3"=>$s['project_no_3'],
            "project_no_4"=>$s['project_no_4'],
            "project_no_5"=>$s['project_no_5'],
            "record_status"=>"0",
            "record_update_date"=>date("YmdHis"),
        );
        if($s['idx']==''){
            $qry=$this->sql->insert("employee_info_1")->values($data1);
            $res=$this->sql->prepareStatementForSqlObject($qry)->execute();
            $last_idx=$this->adapter->getDriver()->getLastGeneratedValue();
            if($s['mid_consent_self']=='y'){
                $qry=$this->sql->update("employee_info_1")->set(array(
                    "mid_consent_id_1"=>$last_idx,
                ));
                $this->sql->prepareStatementForSqlObject($qry)->execute();
            }
            if($s['last_consent_self']=='y'){
                $qry=$this->sql->update("employee_info_1")->set(array(
                    "last_consent_id_1"=>$last_idx,
                ));
                $this->sql->prepareStatementForSqlObject($qry)->execute();
            }

        }else{
            $qry=$this->sql->update("employee_info_1")->set($data1)->where("employee_idx='".$s['idx']."'");
            $res=$this->sql->prepareStatementForSqlObject($qry)->execute();
            if($s['mid_consent_self']=='y'){
                $qry=$this->sql->update("employee_info_1")->set(array(
                    "mid_consent_id_1"=>$s['idx'],
                ));
                $this->sql->prepareStatementForSqlObject($qry)->execute();
            }
            if($s['last_consent_self']=='y'){
                $qry=$this->sql->update("employee_info_1")->set(array(
                    "last_consent_id_1"=>$s['idx'],
                ));
                $this->sql->prepareStatementForSqlObject($qry)->execute();
            }
        }

        if($s['gender_open']==''){$s['gender_open']='0';}
        if($s['birthday_open']==''){$s['birthday_open']='0';}
        if($s['tel_open']==''){$s['tel_open']='0';}
        if($s['address_open']==''){$s['address_open']='0';}
        if($s['near_station_open']==''){$s['near_station_open']='0';}
        if($s['married_open']==''){$s['married_open']='0';}
        if($s['birthday']==''){
            if($s['birthday_y']!=''){
                $s['birthday']=$s['birthday_y'].substr("0".$s['birthday_m'],-2,2).substr("0".$s['birthday_d'],-2,2);
            }
        }
        if($s['postal_code']==''){
            if($s['postal_code_1']!=''){
                $s['postal_code']=$s['postal_code_1'].$s['postal_code_2'];
            }
        }
        $data2=array(
            "gender"=>$s['gender'],
            "gender_open"=>$s['gender_open'],
            "birthday"=>$s['birthday'],
            "birthday_open"=>$s['birthday_open'],
            "tel_1"=>$s['tel_1'],
            "tel_2"=>$s['tel_2'],
            "tel_3"=>$s['tel_3'],
            "tel_open"=>$s['tel_open'],
            "postal_code"=>$s['postal_code'],
            "address_1"=>$s['address_1'],
            "address_2"=>$s['address_2'],
            "address_open"=>$s['address_open'],
            "near_station"=>$s['near_station'],
            "near_station_open"=>$s['near_station_open'],
            "married"=>$s['married'],
            "married_open"=>$s['married_open'],
            "employee_memo"=>$s['employee_memo'],
            "record_status"=>"0",
            "record_update_date"=>date("YmdHis"),
        );
        if($s['idx']==''){
            $data2['employee_idx']=$last_idx;
            $qry=$this->sql->insert("employee_info_2")->values($data2);
            $res=$this->sql->prepareStatementForSqlObject($qry)->execute();
        }else{
            $qry=$this->sql->update("employee_info_2")->set($data2)->where("employee_idx='".$s['idx']."'");
            $res=$this->sql->prepareStatementForSqlObject($qry)->execute();
        }

        if($s['emp_insurance_date']==''){
            if($s['emp_insurance_date_y1']!=''){
                $se='';switch($s['emp_insurance_date_y1']){
                    case "R":$se.="令和";break;
                    case "H":$se.="平成";break;
                    case "S":$se.="昭和";break;
                }
                $se=$this->seireki($se.$s['emp_insurance_date_y2']."年");
                $se.=substr("0".$s['emp_insurance_date_m'],-2,2).substr("0".$s['emp_insurance_date_d'],-2,2);
                $s['emp_insurance_date']=$se;
            }
        }

        if($s['health_insurance_date']==''){
            if($s['health_insurance_date_y1']!=''){
                $se='';switch($s['health_insurance_date_y1']){
                    case "R":$se.="令和";break;
                    case "H":$se.="平成";break;
                    case "S":$se.="昭和";break;
                }
                $se=$this->seireki($se.$s['health_insurance_date_y2']."年");
                $se.=substr("0".$s['health_insurance_date_m'],-2,2).substr("0".$s['health_insurance_date_d'],-2,2);
                $s['health_insurance_date']=$se;
            }
        }
        if($s['my_number']==''){
            if($s['my_number_1']!=''){
                $s['my_number']=$s['my_number_1'].$s['my_number_2'].$s['my_number_3'].$s['my_number_4'];
            }
        }
        if($s['emp_insurance_no']==''){
            if($s['emp_insurance_no_1']!=''){
                $s['emp_insurance_no']=$s['emp_insurance_no_1'].$s['emp_insurance_no_2'].$s['emp_insurance_no_3'];
            }
        }
        if($s['health_insurance_no']==''){
            if($s['health_insurance_no_1']!=''){
                $s['health_insurance_no']=$s['health_insurance_no_1'].$s['health_insurance_no_2'].$s['health_insurance_no_3'];
            }
        }

        $data3=array(
            "bank_code"=>$s['bank_code'],
            "branch_code"=>$s['branch_code'],
            "bank_type"=>$s['bank_type'],
            "bank_number"=>$s['bank_number'],
            "bank_name_kana_1"=>$s['bank_name_kana_1'],
            "bank_name_kana_2"=>$s['bank_name_kana_2'],
            "my_number"=>$s['my_number'],
            "emp_insurance_date"=>$s['emp_insurance_date'],
            "emp_insurance_no"=>$s['emp_insurance_no'],
            "health_insurance_date"=>$s['health_insurance_date'],
            "health_insurance_no"=>$s['health_insurance_no'],
            "record_status"=>"0",
            "record_update_date"=>date("YmdHis"),
        );
        if($s['idx']==''){
            $data3['employee_idx']=$last_idx;
            $qry=$this->sql->insert("employee_info_3")->values($data3);
            $res=$this->sql->prepareStatementForSqlObject($qry)->execute();
        }else{
            $qry=$this->sql->update("employee_info_3")->set($data3)->where("employee_idx='".$s['idx']."'");
            $res=$this->sql->prepareStatementForSqlObject($qry)->execute();
        }

        if($s['resident_expire']==''){
            if($s['resident_expire_y']!=''){
                $s['resident_expire']=$s['resident_expire_y'].$s['resident_expire_m'].$s['resident_expire_d'];
            }
        }
        if($s['resident_apply']==''){
            if($s['resident_apply_y']!=''){
                $s['resident_apply']=$s['resident_apply_y'].$s['resident_apply_m'].$s['resident_apply_d'];
            }
        }
        if($s['resident_card_expire']==''){
            if($s['resident_card_expire_y']!=''){
                $s['resident_card_expire']=$s['resident_card_expire_y'].$s['resident_card_expire_m'].$s['resident_card_expire_d'];
            }
        }
        if($s['passport_expire']==''){
            if($s['passport_expire_y']!=''){
                $s['passport_expire']=$s['passport_expire_y'].$s['passport_expire_m'].$s['passport_expire_d'];
            }
        }
        if($s['resident_card']==''){
            if($s['resident_card_1']!=''){
                $s['resident_card']=$s['resident_card_1'].$s['resident_card_2'].$s['resident_card_3'];
            }
        }
        $data4=array(
            "nationality"=>$s['nationality'],
            "visa_code"=>$s['visa_code'],
            "resident_expire"=>$s['resident_expire'],
            "resident_apply"=>$s['resident_apply'],
            "resident_card"=>$s['resident_card'],
            "resident_card_expire"=>$s['resident_card_expire'],
            "passport"=>$s['passport'],
            "passport_expire"=>$s['passport_expire'],
            "visa_status"=>$s['visa_status'],
            "record_status"=>"0",
            "record_update_date"=>date("YmdHis"),
        );
        if($s['idx']==''){
            $data4['employee_idx']=$last_idx;
            $qry=$this->sql->insert("employee_info_4")->values($data4);
            $res=$this->sql->prepareStatementForSqlObject($qry)->execute();
        }else{
            $qry=$this->sql->update("employee_info_4")->set($data4)->where("employee_idx='".$s['idx']."'");
            $res=$this->sql->prepareStatementForSqlObject($qry)->execute();
        }
        if($last_idx!=''){
            $s['idx']=$last_idx;
        }
        return $s['idx'];
    }

    public function getOldMemberList(){
        /*
        $this->sql->prepareStatementForSqlObject($this->sql->delete("employee_info_1"))->execute();
        $this->sql->prepareStatementForSqlObject($this->sql->delete("employee_info_2"))->execute();
        $this->sql->prepareStatementForSqlObject($this->sql->delete("employee_info_3"))->execute();
        $this->sql->prepareStatementForSqlObject($this->sql->delete("employee_info_4"))->execute();
        */


        $table2forInnerJoin = new \Zend\Db\Sql\TableIdentifier('member_info' , 'gngservice_admin');
        $qry=$this->sql->select(array("member_info"=>$table2forInnerJoin))->where("email like '%gngs.co.jp%'")->order("idx asc");
        $res=$this->sql->prepareStatementForSqlObject($qry)->execute();
        return $res;
    }









    public function getuserid($ids){
        if(strstr($ids,'@')){
            $qry=$this->sql->select("employee_info_1")->columns(array("employee_idx"=>"employee_idx"))->where(array("company_mail"=>$ids));
            $res=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            $employee_idx=$res['employee_idx'];
        }else{
            $employee_idx=$ids;
        }
        return $employee_idx;
    }

    public function getprojectno($com_id,$employee_idx=''){
        if($employee_idx!=''){
            $qry=$this->sql->select("project_history")->where("employee_idx='".$employee_idx."'");
            $phres=$this->sql->prepareStatementForSqlObject($qry)->execute();
            foreach($phres as $pr){
                $qry=$this->sql->select("project_info")->where("project_no='".$pr['project_no']."'");
                $pres=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
                if($pres['project_code']==$com_id || $pres['project_no']==$com_id){
                    $pj_no=$pres['project_no'];
                }
                $prr[]=$pr;
            }
            if($pj_no==''){
                $pj_no=$prr[0]['project_no'];
            }
        }else{
            $qry=$this->sql->select("project_info")->where("project_no='".$com_id."'");
            $pres=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            if($pres['project_no']==''){
                $qry=$this->sql->select("project_info")->where("project_code='".$com_id."'");
                $pres=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            }
            $pj_no=$pres['project_no'];
        }
        return $pj_no;
    }

    function seireki($wareki_year) {
        $wareki_year = str_replace('元年', '1年', mb_convert_kana($wareki_year, 'n'));
        if(preg_match('!^(明治|大正|昭和|平成|令和)([0-9]+)年$!', $wareki_year, $matches)) {
            $era_name = $matches[1];
            $year = intval($matches[2]);
            if($era_name === '明治') {
                $year += 1867;
            } else if($era_name === '大正') {
                $year += 1911;
            } else if($era_name === '昭和') {
                $year += 1925;
            } else if($era_name === '平成') {
                $year += 1988;
            } else if($era_name === '令和') {
                $year += 2018;
            }
            return $year;
        }
        return null;
    }



    public function random_str ($len_of_gen_str){
        $chars = "ABCDEFGHIJKLMNOPQRSTUVWXYZ123456789";
        $var_size = strlen($chars);
        $rands = ''; 
        for( $x = 0; $x < $len_of_gen_str; $x++ ) {
            $random_str= $chars[ rand( 0, $var_size - 1 ) ];  
            $rands.=$random_str;  
        }
        return $rands;
    }
}