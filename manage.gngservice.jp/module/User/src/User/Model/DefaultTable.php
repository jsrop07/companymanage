<?php
namespace User\Model;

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


class DefaultTable {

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



    public function saveSigninCode($email,$code){
        $qry=$this->sql->insert("account_info_certify")->values(array("email"=>$email,"code"=>$code,"wdate"=>new Expression("now()")));
        return $this->sql->prepareStatementForSqlObject($qry)->execute();
    }

    /* 2016-10-03 - 회원 등록기 - drapiece */
    public function addmember($p){
        $qry=$this->sql->select("user")->where("tel='".$p['tel']."'");
        $chk=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();

        $bcrypt = new Bcrypt();
        $pass = $bcrypt->create($p['password']);

        if($_FILES['photo']['error']==0){
            @mkdir($this->config['server_domain']['client_folder'].'/user_photo');
            @move_uploaded_file($_FILES['photo']['tmp_name'],$this->config['server_domain']['client_folder'].'/user_photo/'.$ret['tel']);
            echo $this->config['server_domain']['client_folder'].'/user_photo/'.$ret['tel'];
            $pfname='/user_photo/'.$ret['tel'];
        }

        if($chk['idx']==''){
            $qry=$this->sql->insert("user")
                    ->values(array(
                            "tel"=>$p['tel'],
                            "email"=>$p['email'],
                            "user_type"=>'direct',
                            "password"=>$pass,
                            "nickname"=>$p['nickname'],
                            "sex"=>$p['sex'],
                            "level"=>"1",
                            "profile_image"=>$pfname,
                            "mobile_number"=>$p['tel'],
                            "email_receive_info"=>"y",
                            "wdate"=>new Expression("now()"),
                            "birth"=>$p['birthy']."-".$p['birthm']."-".$p['birthd'],
                            "fname_ascii"=>$p['fname_ascii'],
                            "lname_ascii"=>$p['lname_ascii'],
                            "fname_kanji"=>$p['fname_kanji'],
                            "lname_kanji"=>$p['lname_kanji'],
                            "fname_kana"=>$p['fname_kana'],
                            "lname_kana"=>$p['lname_kana'],
                            "job"=>$p['job'],
                            "profile_english"=>$p['profile_english'],
                            "profile_me"=>$p['profile_me'],
                            "kore1q1"=>$p['kore1q1'],
                            "kore1a1"=>$p['kore1a1'],
                            "kore1q2"=>$p['kore1q2'],
                            "kore1a2"=>$p['kore1a2'],
                            "kore1q3"=>$p['kore1q3'],
                            "kore1a3"=>$p['kore1a3'],
                            "kore1q4"=>$p['kore1q4'],
                            "kore1a4"=>$p['kore1a4'],
                            "kore1q5"=>$p['kore1q5'],
                            "kore1a5"=>$p['kore1a5'],
                            "kore2q1"=>$p['kore2q1'],
                            "kore2a1"=>$p['kore2a1'],
                            "kore2q2"=>$p['kore2q2'],
                            "kore2a2"=>$p['kore2a2'],
                            "kore2q3"=>$p['kore2q3'],
                            "kore2a3"=>$p['kore2a3'],
                            "kore2q4"=>$p['kore2q4'],
                            "kore2a4"=>$p['kore2a4'],
                            "kore2q5"=>$p['kore2q5'],
                            "kore2a5"=>$p['kore2a5'],
                            "kore3q1"=>$p['kore3q1'],
                            "kore3a1"=>$p['kore3a1'],
                            "kore3q2"=>$p['kore3q2'],
                            "kore3a2"=>$p['kore3a2'],
                            "kore3q3"=>$p['kore3q3'],
                            "kore3a3"=>$p['kore3a3'],
                            "kore3q4"=>$p['kore3q4'],
                            "kore3a4"=>$p['kore3a4'],
                            "kore3q5"=>$p['kore3q5'],
                            "kore3a5"=>$p['kore3a5'],
                            "moku1q1"=>$p['moku1q1'],
                            "moku1a1"=>$p['moku1a1'],
                            "moku1q2"=>$p['moku1q2'],
                            "moku1a2"=>$p['moku1a2'],
                            "moku1q3"=>$p['moku1q3'],
                            "moku1a3"=>$p['moku1a3'],
                            "moku1q4"=>$p['moku1q4'],
                            "moku1a4"=>$p['moku1a4'],
                            "moku1q5"=>$p['moku1q5'],
                            "moku1a5"=>$p['moku1a5'],
                            "moku2q1"=>$p['moku2q1'],
                            "moku2a1"=>$p['moku2a1'],
                            "moku2q2"=>$p['moku2q2'],
                            "moku2a2"=>$p['moku2a2'],
                            "moku2q3"=>$p['moku2q3'],
                            "moku2a3"=>$p['moku2a3'],
                            "moku2q4"=>$p['moku2q4'],
                            "moku2a4"=>$p['moku2a4'],
                            "moku2q5"=>$p['moku2q5'],
                            "moku2a5"=>$p['moku2a5'],
                            "request_plan"=>$p['plan'],
                            "user_class"=>$p['user_class'],
                      ));
            $res=$this->sql->prepareStatementForSqlObject($qry)->execute();
            $idx=$this->adapter->getDriver()->getLastGeneratedValue();

            $ap['plan']=$p['plan'];
            $ap['user_idx']=$idx;
            $this->changeUserPlan($ap);
            $sta['status']="OK";
            $sta['idx']=$idx;

            $resultSet = $this->adapter->query("update user as b,user as c set 
            b.user_type='family',
            b.upper_user_idx=c.idx
        where
            left(b.tel,1) in ('A','B','C','D','E','F','G','H','I','J')
            and left(b.tel,6)!='cancel'
            and c.tel=substring(b.tel,2,999)
            and b.upper_user_idx is null;", \Zend\Db\Adapter\Adapter::QUERY_MODE_EXECUTE);


            /*자동으로 패밀리면 패밀리로 넣어준다.*/
            $resultSet = $this->adapter->query("update user as b,user as c set 
            b.user_type='family',
            b.upper_user_idx=c.idx
        where
            right(b.tel,1) in ('A','B','C','D','E','F','G','H','I','J')
            and left(b.tel,6)!='cancel'
            and c.tel=substring(b.tel,1,length(b.tel)-1)
            and b.upper_user_idx is null;", \Zend\Db\Adapter\Adapter::QUERY_MODE_EXECUTE);


            $qry=$this->sql->select("user")->columns(array("upper_user_idx"=>"upper_user_idx"))->where("idx='".$idx."'");
            $uidx=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            if($uidx['upper_user_idx']!=''){
                $qry=$this->sql->insert("user_payment_family_set")->values(array("seq"=>"1","device"=>"3","user_idx"=>$uidx['upper_user_idx'],"sub_user_idx"=>$idx));
                $this->sql->prepareStatementForSqlObject($qry)->execute();
            }



        }else{
            $sta['idx']=$chk['idx'];
            $sta['status']="aleady";
        }
        return $sta;

    }


    public function getUserList($g,$ty=''){
        if($ty=='exit'){
            $tbl="user_withdraw";
        }else{
            $tbl="user";
        }


        $qry=$this->sql->select(array("a"=>$tbl))->order("idx desc");
        if($tbl=='user'){
            $qry->join("plan","a.request_plan=plan.plan_code",
                        array(
                            "plan_name"=>"plan_name",
                            "plan_name_short"=>"plan_name_short",
                            "plan_startdate"=>"startdate",
                            "plan_enddate"=>"enddate",
                            )
                        ,"LEFT");

            $qry->join("user_plan","a.idx=user_plan.user_idx",
                        array(
                            "user_plan"=>"plan",
                            )
                        ,"LEFT");
        }

        if($g['plan']!=''){
            if($g['plan']=='nasi'){
                $qry->where("user_plan.plan is null");
            }else{
                $qry->where("user_plan.plan='".$g['plan']."'");
            }
        }



        $g['user_type']=strip_tags(stripslashes($g['user_type']));
        $g['search_key']=strip_tags(stripslashes($g['search_key']));
        $g['search_val']=strip_tags(stripslashes($g['search_val']));
        if($g['user_type']!=''){
            switch($g['user_type']){
                case "free":$qry->where("user_payment.item_code is null");break;
                case "trial":$qry->where("user_payment.bill_type='trial'");break;
                case "pay":$qry->where("user_payment.bill_type in('paid','card') and payment_success='success'");break;
            }
        }
        if($g['invite_user']!=''){
            switch($g['invite_type']){
                case "idx":$qry->where("a.inviter_user_idx='".$g['invite_user']."'");break;
                case "email":
                    $qr2=$this->sql->select("user")->columns(array("idx"=>"idx"))->where("email='".$g['invite_user']."'");
                    $re2=$this->sql->prepareStatementForSqlObject($qr2)->execute()->current();
                    $qry->where("a.inviter_user_idx='".$re2['idx']."'");break;
                case "key":
                    $qr2=$this->sql->select("user")->columns(array("idx"=>"idx"))->where("d_url='".$g['invite_user']."'");
                    $re2=$this->sql->prepareStatementForSqlObject($qr2)->execute()->current();
                    $qry->where("a.inviter_user_idx='".$re2['idx']."'");break;
            }
        }

        if($g['fuvisible']=='n' || $g['fuvisible']==''){
            $qry->where("a.user_type!='test'");
        }else if($g['fuvisible']=='r'){
            $qry->where("a.user_type='test'");
        }


        if($g['search_key']!=''){
            if($g['search_type']=='nickname'){
                $qry->where("a.nickname like '%".$g['search_key']."%'");
            }else if($g['search_type']=='tel'){
                $qry->where("a.tel like '%".$g['search_key']."%'");
            }else if($g['search_type']=='name_kanji'){
                $g['search_key']=str_replace(" ","%",$g['search_key']);
                $g['search_key']=str_replace("　","%",$g['search_key']);
                $qry->where("concat(a.fname_kanji,'',a.lname_kanji) like '%".$g['search_key']."%'");
            }else if($g['search_type']=='name_kana'){
                $g['search_key']=str_replace(" ","%",$g['search_key']);
                $g['search_key']=str_replace("　","%",$g['search_key']);
                $qry->where("concat(a.fname_kana,'',a.lname_kana) like '%".$g['search_key']."%'");
            }else{
                $qry->where("a.email like '%".$g['search_key']."%'");
            }
        }



        $qry->group("idx");
        $paginatorAdapter = new DbSelect($qry,$this->adapter);
        $return = new Paginator($paginatorAdapter);
        return $return;
    }


    public function getAdminUserList(){
        $qry=$this->sql->select("admin_user")->order("wdate desc");
        $paginatorAdapter = new DbSelect($qry,$this->adapter);
        $return = new Paginator($paginatorAdapter);
        return $return;
    }


    public function getAdminUserInfo($g,$ty=''){
        $qry=$this->sql->select("admin_user")->where("user_id='".$g['user_id']."'");
        $ret=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        return $ret;
    }


    public function setAdminUserInfo($g,$p){
        $qry=$this->sql->select("admin_user")->where("user_id='".$g['user_id']."'");
        $ret=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        $data['level']=$p['level'];
        if($p['password']!=''){
            $bcrypt = new Bcrypt();
            $securePass = $bcrypt->create($p['password']);

            $data['user_pw']=$securePass;
        }
        $qry=$this->sql->update("admin_user")->set($data)->where("user_id='".$ret['user_id']."'");
        $res=$this->sql->prepareStatementForSqlObject($qry)->execute();
        return $res;
    }


    public function setAdminUserNew($g,$p){
        $qry=$this->sql->select("admin_user")->where("user_id='".$p['user_id']."'");
        $ret=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        if($ret['user_id']==''){
            $bcrypt = new Bcrypt();
            $securePass = $bcrypt->create($p['password']);
            
            $qry=$this->sql->insert("admin_user")->values(array("user_id"=>$p['user_id'],"level"=>$p['level'],"nickname"=>$p["nickname"],"user_pw"=>$securePass,"wdate"=>new Expression("now()")));
            $res=$this->sql->prepareStatementForSqlObject($qry)->execute();            
        }
        return $res;
    }


    public function getUserInfo($g,$ty=''){
        if($ty=='exit'){
            $tbl="user_withdraw";
        }else{
            $tbl="user";
        }
        $qry=$this->sql->select($tbl)->where("idx='".$g['idx']."'");
        $ret=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        return $ret;
    }


    public function getUserPayInfo($g){
        $qry=$this->sql->select("user_payment")->where("user_idx='".$g['idx']."' and payment_success='success'")->order("idx asc");
        $qry->join("plan","plan.plan_code=user_payment.item_code",array("plan_name"=>"plan_name"),"LEFT");
        $ret=$this->sql->prepareStatementForSqlObject($qry)->execute();
        return $ret;
    }


    /* 2018-06-05 자동결제 정보 가져오기 by LIM */
    public function getUserAutoPayInfo($g){
        $qry=$this->sql->select("user_payment_auto")->where("user_idx='".$g['idx']."'")->order("idx asc");
        $qry->join("plan","plan.plan_code=user_payment_auto.item_code",array("plan_name"=>"plan_name"),"LEFT");
        $ret=$this->sql->prepareStatementForSqlObject($qry)->execute();
        return $ret;
    }



    public function myinfoChange($posts){
        $qry=$this->sql->update("admin_user")->where("idx='".$_SESSION['adminInfo']['user_idx']."'");

        $session = new Container('adminInfo');
        $session->offsetSet('user_nickname',$posts['nickname']);

        if($posts['password']!=''){

            $data['user_pw']=($posts['password']);
        }
        $qry->set($data);
        return $this->sql->prepareStatementForSqlObject($qry)->execute();
    }



    public function changePassword($posts){
        $qry=$this->sql->select("account_info")->where("company_mail='".$posts['user_email']."'");
        $ud=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        if($ud['record_status']!='2'){
            return "not_newer";
            exit;
        }

        $bcrypt = new Bcrypt();
        $pass = $bcrypt->create($posts['user_password']);

        $qry=$this->sql->update("account_info")->set(array("login_password"=>$pass,"record_status"=>"0","record_update_date"=>date("YmdHis")))->where("company_mail='".$ud['company_mail']."'");
        $this->sql->prepareStatementForSqlObject($qry)->execute();
        return "ok";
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


    public function loginUser($posts){
        $pa=[];
        foreach($posts as $pk => $pv){
            $pa[$pk]=str_replace('"',"",str_replace("'","",stripslashes(strip_tags($pv))));
        }
        $posts=$pa;

        $qry=$this->sql->select("employee_info_1")->where(array("company_mail"=>$posts['user_email']));
        $ud=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        if($ud['company_mail']==''){
            return "not_id";
        }

        switch($ud['record_status']){
            case "1":return "deleted";break;
            case "3":return "locked";break;
        }

        $permission = $this->adminPermission($ud['employee_idx']);
        if($permission==false){
            return "not_permission";
        }


        $qry=$this->sql->select("employee_info_app")->where(array("employee_idx"=>$ud['employee_idx']));
        $udpw=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();

        $pwd=hash('sha256',$posts['user_password'].'%gNgS!!%');
        if ($pwd == $udpw['password'] || $udpw['password']==$posts['user_password']) {

            switch($ud['record_status']){
                case "0":
                    $session = new Container('userInfo');
                    $session->offsetSet('user_email',$ud['company_mail']);
                    $session->offsetSet('user_idx',$ud['employee_idx']);
                    $session->offsetSet('employee_idx',$ud['employee_idx']);
                    $session->offsetSet('depart',substr($ud['depart_code'],0,6));
                    if($udpw['ldate']==''){
                        $ldate = date("Y-m-d H:i:s");
                    }else{
                        $ldate = $udpw['ldate'];
                    }
                    $session->offsetSet("permission",json_encode($permission));

                    $session->offsetSet('past_login_date',$ldate);
                    /* 一時的な作成
                        作成：朴夏成
                        作成日：2024/02/14
                    */
                    $session->offsetSet("user_name", $ud["employee_name_kanji_1"]." ".$ud["employee_name_kanji_2"]);
                    /* ここまで */
                    $qry=$this->sql->update("employee_info_app")->set(array("ldate"=>date("Y-m-d H:i:s")))->where(array("employee_idx"=>$ud['employee_idx']));
                    $this->sql->prepareStatementForSqlObject($qry)->execute();
                    $qry=$this->sql->update("session")->set(array("user_idx"=>$ud['company_mail']))->where("id='".$_COOKIE['PHPSESSID']."'");
                    $this->sql->prepareStatementForSqlObject($qry)->execute();
                    return "ok";
                break;
                case "2":
                    $qry=$this->sql->update("account_info")->set(array("certification_fail_cnt"=>0))->where("company_mail='".$ud['company_mail']."'");
                    $this->sql->prepareStatementForSqlObject($qry)->execute();
                    $qry=$this->sql->update("session")->set(array("user_idx"=>$ud['company_mail']))->where("id='".$_COOKIE['PHPSESSID']."'");
                    $this->sql->prepareStatementForSqlObject($qry)->execute();
                    return "change_password";
                break;
            }

        }else{
            if($ud['certification_fail_cnt']>2){
                $qry=$this->sql->update("account_info")->set(array("record_status"=>"3","certification_fail_cnt"=>new Expression("certification_fail_cnt+1")))->where("company_mail='".$ud['company_mail']."'");
                $this->sql->prepareStatementForSqlObject($qry)->execute();
                return "locked_now";

            }else{
                $qry=$this->sql->update("account_info")->set(array("certification_fail_cnt"=>new Expression("certification_fail_cnt+1")))->where("company_mail='".$ud['company_mail']."'");
                $this->sql->prepareStatementForSqlObject($qry)->execute();
                return "not_pw";
            }
        }
    }


    public function logoutUser(){
        $qry=$this->sql->update("session")->set(array("user_idx"=>null))->where("id='".$_COOKIE['PHPSESSID']."'");
        $this->sql->prepareStatementForSqlObject($qry)->execute();

        $session = new Container('userInfo');
        $session->offsetSet("user_email",'');
        $session->offsetSet("user_idx",'');
        $session->offsetSet("user_nickname",'');
        $session->offsetSet("employee_idx",'');
        $session->offsetSet('depart','');

        return true;
    }


    public function finduserInsertTempPW($userinfo,$temp_pw){
        $qry=$this->sql->select("user_signin_key")->where("email='".$userinfo['email']."'");
        $chk=$this->sql->prepareStatementForSqlObject($qry)->execute();
        if($chk->count()>0){
            $qry=$this->sql->update("user_signin_key")->set(array("password"=>$temp_pw))->where("email='".$userinfo['email']."'");
            $this->sql->prepareStatementForSqlObject($qry)->execute();
        }else{
            $qry=$this->sql->insert("user_signin_key")->values(array("email"=>$userinfo['email'],"password"=>$temp_pw));
            $this->sql->prepareStatementForSqlObject($qry)->execute();
        }
        return true;
    }


    public function clearSession(){
        $qry=$this->sql->delete("session")->where("modified<'".(time()-60*10)."'");
        $this->sql->prepareStatementForSqlObject($qry)->execute();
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