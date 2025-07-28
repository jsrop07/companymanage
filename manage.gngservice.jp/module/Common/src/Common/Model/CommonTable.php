<?php
namespace Common\Model;

use Zend\Db\Adapter\Adapter;
use Zend\Db\ResultSet\ResultSet;
use Zend\Db\TableGateway\AbstractTableGateway;
use Zend\Db\TableGateway\TableGateway;
use Zend\Db\Sql\Select;
use Zend\Db\Sql\Insert;
use Zend\Db\Sql\Sql;
use Zend\Authentication\AuthenticationService;
use Zend\Db\Sql\Predicate\Expression;
use Zend\Db\Sql\Expression as SqlExpression;
use Zend\Paginator\Adapter\DbSelect;
use Zend\Paginator\Paginator;
use Zend\Session\Container;

use User\Model\DefaultTable;

class CommonTable {

    public function __construct()
    {
        $config=\Custom\Session\UserFunc::getConfig();
        $dbArr=$config['db'];
        $adapter = new Adapter($dbArr);
        $this->config=$config;
        $this->adapter = $adapter;
        $this->sql = new Sql($this->adapter);
    }


    public function tester_logger($api){
        if($this->config['SNOOP_API']==true){
            $pp=$_POST;
            $pp['inside_column5']="IMAGE_DATA";
            $qry=$this->sql->insert("tester_table")
                           ->values(array(
                                "PAGE"=>$api,
                                "ip"=>$_SERVER['REMOTE_ADDR'],
                                "browser"=>$_SERVER['HTTP_USER_AGENT'],
                                "date"=>new Expression("now()"),
                                "val"=>http_build_query($pp,'',', ')
                                ));
            $this->sql->prepareStatementForSqlObject($qry)->execute();
        }
    }
    public function getMailForm($mail_key){
        $qry=$this->sql->select("master_mailform")->where("mailkey='".$mail_key."'");
        $res=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        return $res;
    }





    public function getExamList($p){
        $qry=$this->sql->select("exam")->order("start_date asc");
        $qry->join("exam_result",new Expression("exam.test_id=exam_result.test_id and exam_result.employee_idx='".$p['employee_idx']."'"),array("educated_date"=>"educated_date","tested_date"=>"tested_date"),"left");
        $res=$this->sql->prepareStatementForSqlObject($qry)->execute();
        $rr=[];
        foreach($res as $r){
            $r['date']=date("Ymd",strtotime($r['start_date']));
            unset($r['wdate']);
            $r['pdf_downlink']=$r['pdf_downloadlink'];
            unset($r['start_date']);
            unset($r['pdf_downloadlink']);
            if($r['tested_date']==null){
                $r['tested_date']='';
            }
            if($r['educated_date']==null){
                $r['educated_date']='';
            }
            unset($r['exam_data']);
            $rr[]=$r;
        }
        return $rr;
    }


    public function getExamData($p){
        $qry=$this->sql->select("exam")->where("test_id='".$p['test_id']."'");
        $res=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        return json_decode($res['exam_data']);
    }


    public function setExamResult($p){
        $qry=$this->sql->select("exam")->where("test_id='".$p['test_id']."'");
        $exam_res=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();

        $qry=$this->sql->select("employee_info_1")->where("employee_idx='".$p['employee_idx']."'");
        $employee_res=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();

        $qry=$this->sql->select("exam_result")->where("test_id='".$p['test_id']."' and employee_idx='".$p['employee_idx']."'");
        $exam_result_res=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();

        if($exam_res['test_id']!='' && $employee_res['employee_idx']!=''){
            if($exam_result_res['test_id']==''){
                $qry=$this->sql->insert("exam_result")->values(array(
                    "test_id"=>$exam_res['test_id'],
                    "employee_idx"=>$employee_res['employee_idx'],
                    "educated_date"=>$p['educated_date'],
                    "tested_date"=>$p['tested_date']
                ));
            }else{
                $qry=$this->sql->update("exam_result")->set(array(
                    "educated_date"=>$p['educated_date'],
                    "tested_date"=>$p['tested_date']
                ))->where(array(
                    "test_id"=>$exam_res['test_id'],
                    "employee_idx"=>$employee_res['employee_idx']
                ));
            }
            return $this->sql->prepareStatementForSqlObject($qry)->execute();
        }else{
            return false;
        }

    }




    public function setecertificate($p){
        $employee_idx=$this->getuserid($p['user_id']);
        unset($data);
        $data['employee_idx']=$employee_idx;
        if($p['del_flg']!='y'){
            $data['kubun']=$p['kubun'];
            $data['wdate']=$p['wdate'];
            $data['comment']=$p['comment'];
            $data['from']=$p['from'];
            $data['to']=$p['to'];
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


        if($p['idx']!=''){
            $qry=$this->sql->select("application_data")->where(array("idx"=>$p['idx']));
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

            $qry=$this->sql->update("application_data")->set($data)->where(array("idx"=>$p['idx']));
            if($this->sql->prepareStatementForSqlObject($qry)->execute()){
                $rchk['logdate']=date("Y-m-d H:i:s");
                $qry=$this->sql->insert("application_data_log")->values($rchk);
                $this->sql->prepareStatementForSqlObject($qry)->execute();
                $ret['execute_status']='ok';

                $sei=$this->getMemberSei($employee_idx);
                if($p['kubun']=='1'){
                    $mailform=$this->getMailForm('zaishoku_admino');
                }else{
                    $mailform=$this->getMailForm('billcert_admino');
                }
                $config=$this->config;
                $params=array(
                    'to'=>$config['application_manager_1'],
                    'title'=>$mailform['mail_title'],
                    'content'=>$mailform['mail_content'],
                    'sei'=>$sei,
                );
                $mail= new \Custom\MailSender();
                $ress=$mail->mailsender($params);

                if($config['application_manager_2']!=''){
                    $params=array(
                        'to'=>$config['application_manager_2'],
                        'title'=>$mailform['mail_title'],
                        'content'=>$mailform['mail_content'],
                        'sei'=>$sei,
                    );
                    $mail= new \Custom\MailSender();
                    $ress=$mail->mailsender($params);
                }
            }
        }else{
            $qry=$this->sql->insert("application_data")->values($data);
            if($this->sql->prepareStatementForSqlObject($qry)->execute()){
                $ret['execute_status']='ok';


                $sei=$this->getMemberSei($employee_idx);
                if($p['kubun']=='1'){
                    $mailform=$this->getMailForm('zaishoku_admino');
                }else{
                    $mailform=$this->getMailForm('billcert_admino');
                }
                $config=$this->config;
                $params=array(
                    'to'=>$config['application_manager_1'],
                    'title'=>$mailform['mail_title'],
                    'content'=>$mailform['mail_content'],
                    'sei'=>$sei,
                );
                $mail= new \Custom\MailSender();
                $ress=$mail->mailsender($params);

                if($config['application_manager_2']!=''){
                    $params=array(
                        'to'=>$config['application_manager_2'],
                        'title'=>$mailform['mail_title'],
                        'content'=>$mailform['mail_content'],
                        'sei'=>$sei,
                    );
                    $mail= new \Custom\MailSender();
                    $ress=$mail->mailsender($params);
                }


            }else{
                $ret['execute_status']='failed';
                $ret['error_code']='ERROR CANT INSERT';
                return $ret;
            }
        }
        // $data['photourl']=$p['photourl'];

        $qry=$this->sql->select("application_data")->columns(array(
            "idx"=>"idx",
            "employee_idx"=>"employee_idx",
            "kubun"=>"kubun",
            "paid_status"=>"paid_status",
            "paid_date"=>"paid_date",
            "paid_comment"=>"paid_comment",
            "paid_executer"=>"paid_executer",
            "wdate"=>"wdate",
            "from"=>"from",
            "to"=>"to",
            "comment"=>"comment",
            "del_flg"=>"del_flg",
            "udate"=>"udate",
            "expirydate"=>"expirydate"
        ))->where(array("employee_idx"=>$employee_idx))->order("idx asc");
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


    public function getMemberSei($employee_idx){
        $qry=$this->sql->select("employee_info_1")->where("employee_idx='".$employee_idx."'");
        $res=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        return $res['employee_name_kanji_1']." ".$res['employee_name_kanji_2'];
    }
    public function getecertificatehistory($idx){
        $qry=$this->sql->select("application_data_log")->where("idx='".$idx."'")->order("idx asc");
        $qry->join("employee_info_1","employee_info_1.employee_idx=application_data_log.paid_executer",array("executer_name"=>new Expression("concat(employee_name_kanji_1,' ',employee_name_kanji_2)")),"left");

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




    public function getecertificate($p){
        $employee_idx=$this->getuserid($p['user_id']);
        unset($data);

        if($employee_idx==''){
            $ret['execute_status']='failed';
            $ret['error_code']="ERROR CANT LOGIN : NO MATCH MEMBER IDPW";
            return $ret;
        }

        $ret['execute_status']='ok';
        $qry=$this->sql->select("application_data")->columns(array(
            "idx"=>"idx",
            "employee_idx"=>"employee_idx",
            "kubun"=>"kubun",
            "paid_status"=>"paid_status",
            "paid_date"=>"paid_date",
            "paid_comment"=>"paid_comment",
            "paid_executer"=>"paid_executer",
            "wdate"=>"wdate",
            "from"=>"from",
            "to"=>"to",
            "comment"=>"comment",
            "del_flg"=>"del_flg",
            "udate"=>"udate",
            "expirydate"=>"expirydate"
        ))->order("idx asc");
        $qry->where("del_flg='n'");
        if($p['idx']!=''){
            $qry->where(array("employee_idx"=>$employee_idx,"idx"=>$p['idx']));
        }else{
            $qry->where(array("employee_idx"=>$employee_idx));
        }
        if($p['kubun']!=''){
            $qry->where(array("kubun"=>$p['kubun']));
        }

        $rows=$this->sql->prepareStatementForSqlObject($qry)->execute();
        $row=[];
        foreach($rows as $r){
            $row[]=$r;
        }
        $ret['list']=$row;


        return $ret;
    }

    public function getuserid($ids){
        if(strstr($ids,'@')){
            $qry=$this->sql->select("employee_info_1")->columns(array("employee_idx"=>"employee_idx"))->where("company_mail='".$ids."'");
            $res=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            $employee_idx=$res['employee_idx'];
        }else{
            $employee_idx=$ids;
        }
        return $employee_idx;
    }








    /* 2022-04-05 */
    public function getMemberInfo($p){
        $param['config'] = $this->getConfigs();
        $encryptionKey = $param['config']['encryptionKey'];			
        $pwd=hash('sha256',$p['password'].'%gNgS!!%');
        $p['user_id']=str_replace("%40","@",$p['user_id']);

        $qry=$this->sql->select("employee_info_1")->where("company_mail='".urldecode($p['user_id'])."'");
        $res=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        if($res['employee_idx']!=''){
            $qry=$this->sql->select("employee_info_2")->where("employee_idx='".$res['employee_idx']."'");
            $cres=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            if($cres['employee_idx']==''){
                $qry=$this->sql->insert("employee_info_2")->values(array(
                    "employee_idx"=>$res['employee_idx'],
                    "gender"=>'1',
                    "record_update_date"=>date("Ymd595959")
                ));
                $this->sql->prepareStatementForSqlObject($qry)->execute();
            }

            $qry=$this->sql->select("employee_info_3")->where("employee_idx='".$res['employee_idx']."'");
            $cres=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            if($cres['employee_idx']==''){
                $qry=$this->sql->insert("employee_info_3")->values(array(
                    "employee_idx"=>$res['employee_idx'],
                    "record_update_date"=>date("Ymd595959")
                ));
                $this->sql->prepareStatementForSqlObject($qry)->execute();
            }

            $qry=$this->sql->select("employee_info_4")->where("employee_idx='".$res['employee_idx']."'");
            $cres=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            if($cres['employee_idx']==''){
                $qry=$this->sql->insert("employee_info_4")->values(array(
                    "employee_idx"=>$res['employee_idx'],
                    "record_update_date"=>date("Ymd595959")
                ));
                $this->sql->prepareStatementForSqlObject($qry)->execute();
            }

            $qry=$this->sql->select("employee_info_5")->where("employee_idx='".$res['employee_idx']."'");
            $cres=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            if($cres['employee_idx']==''){
                $qry=$this->sql->insert("employee_info_5")->values(array(
                    "employee_idx"=>$res['employee_idx'],
                    "record_update_date"=>date("Ymd595959")
                ));
                $this->sql->prepareStatementForSqlObject($qry)->execute();
            }

            $qry=$this->sql->select("employee_info_app")->where("employee_idx='".$res['employee_idx']."'");
            $cres=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            if($cres['employee_idx']==''){
                $qry=$this->sql->insert("employee_info_app")->values(array(
                    "employee_idx"=>$res['employee_idx'],
                    "password"=>'gngs1234'
                ));
                $this->sql->prepareStatementForSqlObject($qry)->execute();
            }
        }

        $qry=$this->sql->select("employee_info_1")->where("company_mail='".urldecode($p['user_id'])."'");
        $qry->join("employee_info_app","employee_info_1.employee_idx=employee_info_app.employee_idx",array("holidays"=>"holidays","holidays_prevyear"=>"holidays_prevyear"),"INNER");

        $qry->join("employee_info_2","employee_info_1.employee_idx=employee_info_2.employee_idx",array("*"),"INNER");
        $qry->join("employee_info_3","employee_info_1.employee_idx=employee_info_3.employee_idx",array("*"),"INNER");
        $qry->join("employee_info_5","employee_info_1.employee_idx=employee_info_5.employee_idx",array("*"),"INNER");
        $qry->join("employee_info_4","employee_info_1.employee_idx=employee_info_4.employee_idx",array("*"),"INNER");

        $qry->where("(employee_info_app.password='".$pwd."'or employee_info_app.password='".$p['password']."')");



        $qry->join("master_position","master_position.position_code=employee_info_1.position_code",array("position_name"=>"position_name"),"LEFT");

        $res=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();


        //


        if($res){

            $ret['employee_no']=$res['employee_no'];
            $ret['employee_name_kanji_1']=$res['employee_name_kanji_1'];
            $ret['employee_name_kanji_2']=$res['employee_name_kanji_2'];
            $ret['employee_name_kana_1']=$res['employee_name_kana_1'];
            $ret['employee_name_kana_2']=$res['employee_name_kana_2'];
            $ret['employee_name_eng_1']=$res['employee_name_eng_1'];
            $ret['employee_name_eng_2']=$res['employee_name_eng_2'];
            $ret['employee_photo']="/member_face/".$res['employee_idx'];
            $ret['resident1_photo']="/resident_front/".$res['employee_idx'];
            $ret['resident2_photo']="/resident_back/".$res['employee_idx'];
            $ret['myNumber1_photo']="/mynumber_front/".$res['employee_idx'];
            $ret['myNumber2_photo']="/mynumber_back/".$res['employee_idx'];
            $ret['passport_photo']="/passport/".$res['employee_idx'];

            $ret['gender']=$res['gender'];
            $ret['gender_open']=$res['gender_open'];
            $ret['birthday']=$res['birthday'];
            $ret['birthday_open']=$res['birthday_open'];
            $ret['tel_1']=$res['tel_1'];
            $ret['tel_2']=$res['tel_2'];
            $ret['tel_3']=$res['tel_3'];
            $ret['company_tel_1']=$res['company_tel_1'];
            $ret['company_tel_2']=$res['company_tel_2'];
            $ret['company_tel_3']=$res['company_tel_3'];
            $ret['tel_open']=$res['tel_open'];
            $ret['postal_code']=$res['postal_code'];
            $ret['address_1']=$res['address_1'];
            $ret['address_2']=$res['address_2'];
            $ret['address_open']=$res['address_open'];
            $ret['near_station']=$res['near_station'];
            $ret['near_station_open']=$res['near_station_open'];
            $ret['married']=$res['married'];
            $ret['married_open']=$res['married_open'];

            $ret['personal_mail']=$res['personal_mail'];
            $ret['personal_mail_open']=$res['personal_mail_open'];
            $ret['sns_type_1']=$res['sns_type_1'];
            $ret['sns_address_1']=$res['sns_address_1'];
            $ret['sns_open_1']=$res['sns_open_1'];
            $ret['sns_type_2']=$res['sns_type_2'];
            $ret['sns_address_2']=$res['sns_address_2'];
            $ret['sns_open_2']=$res['sns_open_2'];
            $ret['sns_type_3']=$res['sns_type_3'];
            $ret['sns_address_3']=$res['sns_address_3'];
            $ret['sns_open_3']=$res['sns_open_3'];
            $ret['comment']=$res['comment'];
            $ret['comment_open']=$res['comment_open'];

            $ret['my_number']=$this->decryptData($res['my_number'],$encryptionKey);
            $ret['nationality']=$res['nationality'];
            $ret['resident_card']=$this->decryptData($res['resident_card'],$encryptionKey);
            $ret['resident_card_expire']=$res['resident_card_expire'];
            $ret['resident_card_name_1']=$res['resident_card_name_1'];
            $ret['resident_card_name_2']=$res['resident_card_name_2'];
            $ret['permanent_residency']=$res['permanent_residency'];
            $ret['passport']=$res['passport'];

            $qry=$this->sql->select("master_depart")->where(array("depart_first_code"=>substr($res['depart_code'],0,3)));
            $cret = $this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            $ret['depart1_name'] = $cret['depart_name'];

            if(substr($res['depart_code'],3,3)!='000'){
                $qry=$this->sql->select("master_depart")->where(array("depart_first_code"=>substr($res['depart_code'],0,3),"depart_second_code"=>substr($res['depart_code'],3,3)));
                $cret = $this->sql->prepareStatementForSqlObject($qry)->execute()->current();
                $ret['depart2_name'] = $cret['depart_name'];
            }else{
                $ret['depart2_name'] = '';
            }

            if(substr($res['depart_code'],6,3)!='000'){
                $qry=$this->sql->select("master_depart")->where(array("depart_first_code"=>substr($res['depart_code'],0,3),"depart_second_code"=>substr($res['depart_code'],3,3),"depart_third_code"=>substr($res['depart_code'],6,3)));
                $cret = $this->sql->prepareStatementForSqlObject($qry)->execute()->current();
                $ret['depart3_name'] = $cret['depart_name'];
            }else{
                $ret['depart3_name'] = '';
            }

            if(substr($res['depart_code'],9,3)!='000'){
                $qry=$this->sql->select("master_depart")->where(array("depart_first_code"=>substr($res['depart_code'],0,3),"depart_second_code"=>substr($res['depart_code'],3,3),"depart_third_code"=>substr($res['depart_code'],6,3),"depart_forth_code"=>substr($res['depart_code'],6,3)));
                $cret = $this->sql->prepareStatementForSqlObject($qry)->execute()->current();
                $ret['depart4_name'] = $cret['depart_name'];
            }else{
                $ret['depart4_name'] = '';
            }

            $ret['position']=$res['position_name'];
            $ret['photo']="https://".$_SERVER['HTTP_HOST']."/member_face/".$res['employee_idx'];
            if(!is_file($_SERVER['DOCUMENT_ROOT']."/member_face/".$res['employee_idx'])){
                $ret['photo'] = "http://managehome.gngservice.jp/img/user_profile.png";    
            }
            $ret['auth_key']=$res['namecard_auth_code'];

            $ret['employee_company'] = array(
                "company_title"=>$this->config['corp']['name'],
                "company_address1"=>$this->config['corp']['address1'],
                "company_address2"=>$this->config['corp']['address2'],
                "company_postal_code"=>$this->config['corp']['zipcode'],
                "company_tel"=>$this->config['corp']['tel'],
                "company_fax"=>$this->config['corp']['fax']
            );
        }else{
            $ret=false;
        }

        return $ret;
    }





    /* 2023-03-22 */
    public function getMemberList($p){
        $employee_idx=$this->getuserid($p['user_id']);
        unset($data);
        if($employee_idx==''){
            $ret['execute_status']='failed';
            $ret['error_code']="ERROR CANT LOGIN : NO MATCH MEMBER IDPW";
            return $ret;
        }

        $qry=$this->sql->select("employee_info_1")->where("work_status!='4' and employee_info_1.record_status='0'")->order("depart_code asc")->order("position_code asc")->order("employee_name_kana_1 asc")->order("employee_name_kana_2 asc");

        $qry->join(
            "employee_info_2",
            "employee_info_1.employee_idx=employee_info_2.employee_idx",
            array(
                "company_tel" => new Expression("
                    IF(
                        company_tel_1 IS NULL OR company_tel_1 = '' OR 
                        company_tel_2 IS NULL OR company_tel_2 = '' OR 
                        company_tel_3 IS NULL OR company_tel_3 = '',
                        '--',
                        concat(company_tel_1, '-', company_tel_2, '-', company_tel_3)
                    )
                "),
                "tel" => new Expression("concat(employee_info_2.tel_1, '-', employee_info_2.tel_2, '-', employee_info_2.tel_3)"),
                "tel_open" => "tel_open"
            ),
            "LEFT"
        );
        
        $qry->join("employee_info_5","employee_info_1.employee_idx=employee_info_5.employee_idx",array("personal_mail_open"=>"personal_mail_open"),"LEFT");

        $qry->join("master_depart",new Expression("concat(master_depart.depart_first_code,master_depart.depart_second_code,master_depart.depart_third_code,master_depart.depart_forth_code)=employee_info_1.depart_code"),array("depart_name"=>"depart_name"),"LEFT");

        $qry->join("master_position","master_position.position_code=employee_info_1.position_code",array("position_name"=>"position_name"),"LEFT");



        $res=$this->sql->prepareStatementForSqlObject($qry)->execute();

        foreach($res as $r){

            $qry=$this->sql->select("project_history")
                ->where(array("employee_idx"=>$r['employee_idx']))
                ->where("project_history.start_date<='".date("Ymd")."' and project_history.end_date>='".date("Ymd")."'")
                ->order("end_date desc")->limit(1)
                ->join("project_info","project_history.project_no=project_info.project_no",array("project_name"=>"project_name"),"INNER");
            $proj_res = $this->sql->prepareStatementForSqlObject($qry)->execute();
            $pproj = [];
            foreach($proj_res as $pres){
                unset($pres['employee_idx']);
                $pproj[] = $pres;
            }
            $rr['project']=$pproj[0]['project_name'];
            $rr['project_code']=$pproj[0]['project_no'];
            $rr['project_array']=$pproj;



            $rr['employee_idx']=$r['employee_idx'];
            $rr['name_kanji']=$r['employee_name_kanji_1'].' '.$r['employee_name_kanji_2'];
            $rr['name_kana']=$r['employee_name_kana_1'].' '.$r['employee_name_kana_2'];
            $rr['tel']=$r['tel'];
            $rr['company_tel']=$r['company_tel'];
            if($r['tel_open']=='1'){
                $rr['tel']="非公開";
            }
            $rr['photo']="/member_face/".$r['employee_idx'];
            $rr['depart']=$r['depart_name'];
            $rr['depart_code']=$r['depart_code'];
            $rr['position']=$r['position_name'];
            $rr['position_code']=$r['position_code'];

            $rr['email']=$r['company_mail'];
            if($r['personal_mail_open']=='1'){
                $rr['email']="非公開";
            }
            $row[]=$rr;
        }


        return $row;
    }



    /* 2022-04-20 */
    public function setMemberInfo($p){
        $pwd=hash('sha256',$p['password'].'%gNgS!!%');
        $p['user_id']=str_replace("%40","@",$p['user_id']);


        $qry=$this->sql->select("employee_info_1")->where("company_mail='".urldecode($p['user_id'])."'");
        $res=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        if($res['employee_idx']!=''){
            $qry=$this->sql->select("employee_info_2")->where("employee_idx='".$res['employee_idx']."'");
            $cres=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            if($cres['employee_idx']==''){
                $qry=$this->sql->insert("employee_info_2")->values(array(
                    "employee_idx"=>$res['employee_idx'],
                    "gender"=>'1',
                    "record_update_date"=>date("Ymd595959")
                ));
                $this->sql->prepareStatementForSqlObject($qry)->execute();
            }

            $qry=$this->sql->select("employee_info_3")->where("employee_idx='".$res['employee_idx']."'");
            $cres=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            if($cres['employee_idx']==''){
                $qry=$this->sql->insert("employee_info_3")->values(array(
                    "employee_idx"=>$res['employee_idx'],
                    "record_update_date"=>date("Ymd595959")
                ));
                $this->sql->prepareStatementForSqlObject($qry)->execute();
            }

            $qry=$this->sql->select("employee_info_4")->where("employee_idx='".$res['employee_idx']."'");
            $cres=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            if($cres['employee_idx']==''){
                $qry=$this->sql->insert("employee_info_4")->values(array(
                    "employee_idx"=>$res['employee_idx'],
                    "record_update_date"=>date("Ymd595959")
                ));
                $this->sql->prepareStatementForSqlObject($qry)->execute();
            }

            $qry=$this->sql->select("employee_info_5")->where("employee_idx='".$res['employee_idx']."'");
            $cres=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            if($cres['employee_idx']==''){
                $qry=$this->sql->insert("employee_info_5")->values(array(
                    "employee_idx"=>$res['employee_idx'],
                    "record_update_date"=>date("Ymd595959")
                ));
                $this->sql->prepareStatementForSqlObject($qry)->execute();
            }

            $qry=$this->sql->select("employee_info_app")->where("employee_idx='".$res['employee_idx']."'");
            $cres=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            if($cres['employee_idx']==''){
                $qry=$this->sql->insert("employee_info_app")->values(array(
                    "employee_idx"=>$res['employee_idx'],
                    "password"=>'gngs1234'
                ));
                $this->sql->prepareStatementForSqlObject($qry)->execute();
            }

        }

        


        $qry=$this->sql->select("employee_info_1")->where("company_mail='".urldecode($p['user_id'])."'");
        $qry->join("employee_info_app","employee_info_1.employee_idx=employee_info_app.employee_idx",array("holidays"=>"holidays","holidays_prevyear"=>"holidays_prevyear"),"INNER");
        $qry->where("(employee_info_app.password='".$pwd."'or employee_info_app.password='".$p['password']."')");
        $res=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        if($res){
            $data1=[];
            if($p['employee_name_kanji_1']!=''){
                $data1['employee_name_kanji_1']=strip_tags(stripslashes(mb_substr($p['employee_name_kanji_1'],0,20,'UTF-8')));
            }
            if($p['employee_name_kanji_2']!=''){
                $data1['employee_name_kanji_2']=strip_tags(stripslashes(mb_substr($p['employee_name_kanji_2'],0,20,'UTF-8')));
            }
            if($p['employee_name_kana_1']!=''){
                $data1['employee_name_kana_1']=strip_tags(stripslashes(mb_substr($p['employee_name_kana_1'],0,20,'UTF-8')));
            }
            if($p['employee_name_kana_2']!=''){
                $data1['employee_name_kana_2']=strip_tags(stripslashes(mb_substr($p['employee_name_kana_2'],0,20,'UTF-8')));
            }
            if($p['employee_name_eng_1']!=''){
                $data1['employee_name_eng_1']=strip_tags(stripslashes(mb_substr($p['employee_name_eng_1'],0,20,'UTF-8')));
            }
            if($p['employee_name_eng_2']!=''){
                $data1['employee_name_eng_2']=strip_tags(stripslashes(mb_substr($p['employee_name_eng_2'],0,20,'UTF-8')));
            }

            $data2=[];
            if($p['gender']!=''){
                $data2['gender']=strip_tags(stripslashes(mb_substr($p['gender'],0,1,'UTF-8')));
            }
            if($p['gender_open']!=''){
                $data2['gender_open']=strip_tags(stripslashes(mb_substr($p['gender_open'],0,1,'UTF-8')));
            }
            if($p['birthday']!=''){
                $data2['birthday']=strip_tags(stripslashes(mb_substr($p['birthday'],0,8,'UTF-8')));
            }
            if($p['birthday_open']!=''){
                $data2['birthday_open']=strip_tags(stripslashes(mb_substr($p['birthday_open'],0,1,'UTF-8')));
            }
            if($p['tel_1']!=''){
                $data2['tel_1']=strip_tags(stripslashes(mb_substr($p['tel_1'],0,4,'UTF-8')));
            }
            if($p['tel_2']!=''){
                $data2['tel_2']=strip_tags(stripslashes(mb_substr($p['tel_2'],0,4,'UTF-8')));
            }
            if($p['tel_3']!=''){
                $data2['tel_3']=strip_tags(stripslashes(mb_substr($p['tel_3'],0,4,'UTF-8')));
            }
            if($p['tel_open']!=''){
                $data2['tel_open']=strip_tags(stripslashes(mb_substr($p['tel_open'],0,1,'UTF-8')));
            }
            if($p['postal_code']!=''){
                $data2['postal_code']=strip_tags(stripslashes(mb_substr($p['postal_code'],0,7,'UTF-8')));
            }
            if($p['address_1']!=''){
                $data2['address_1']=strip_tags(stripslashes(mb_substr($p['address_1'],0,200,'UTF-8')));
            }
            if($p['address_2']!=''){
                $data2['address_2']=strip_tags(stripslashes(mb_substr($p['address_2'],0,200,'UTF-8')));
            }
            if($p['address_open']!=''){
                $data2['address_open']=strip_tags(stripslashes(mb_substr($p['address_open'],0,1,'UTF-8')));
            }
            if($p['near_station']!=''){
                $data2['near_station']=strip_tags(stripslashes(mb_substr($p['near_station'],0,20,'UTF-8')));
            }
            if($p['near_station_open']!=''){
                $data2['near_station_open']=strip_tags(stripslashes(mb_substr($p['near_station_open'],0,1,'UTF-8')));
            }
            if($p['married']!=''){
                $data2['married']=strip_tags(stripslashes(mb_substr($p['married'],0,1,'UTF-8')));
            }
            if($p['married_open']!=''){
                $data2['married_open']=strip_tags(stripslashes(mb_substr($p['married_open'],0,1,'UTF-8')));
            }

            $data5=[];
            if($p['personal_mail']!=''){
                $data5['personal_mail']=strip_tags(stripslashes(mb_substr($p['personal_mail'],0,200,'UTF-8')));
            }
            if($p['personal_mail_open']!=''){
                $data5['personal_mail_open']=strip_tags(stripslashes(mb_substr($p['personal_mail_open'],0,1,'UTF-8')));
            }
            if($p['sns_type_1']!=''){
                $data5['sns_type_1']=strip_tags(stripslashes(mb_substr($p['sns_type_1'],0,20,'UTF-8')));
            }
            if($p['sns_address_1']!=''){
                $data5['sns_address_1']=strip_tags(stripslashes(mb_substr($p['sns_address_1'],0,100,'UTF-8')));
            }
            if($p['sns_open_1']!=''){
                $data5['sns_open_1']=strip_tags(stripslashes(mb_substr($p['sns_open_1'],0,1,'UTF-8')));
            }
            if($p['sns_type_2']!=''){
                $data5['sns_type_2']=strip_tags(stripslashes(mb_substr($p['sns_type_2'],0,20,'UTF-8')));
            }
            if($p['sns_address_2']!=''){
                $data5['sns_address_2']=strip_tags(stripslashes(mb_substr($p['sns_address_2'],0,100,'UTF-8')));
            }
            if($p['sns_open_2']!=''){
                $data5['sns_open_2']=strip_tags(stripslashes(mb_substr($p['sns_open_2'],0,1,'UTF-8')));
            }
            if($p['sns_type_3']!=''){
                $data5['sns_type_3']=strip_tags(stripslashes(mb_substr($p['sns_type_3'],0,20,'UTF-8')));
            }
            if($p['sns_address_3']!=''){
                $data5['sns_address_3']=strip_tags(stripslashes(mb_substr($p['sns_address_3'],0,100,'UTF-8')));
            }
            if($p['sns_open_3']!=''){
                $data5['sns_open_3']=strip_tags(stripslashes(mb_substr($p['sns_open_3'],0,1,'UTF-8')));
            }
            if($p['comment']!=''){
                $data5['comment']=strip_tags(stripslashes(mb_substr($p['comment'],0,500,'UTF-8')));
            }
            if($p['comment_open']!=''){
                $data5['comment_open']=strip_tags(stripslashes(mb_substr($p['comment_open'],0,1,'UTF-8')));
            }


            if(sizeof($data1)>0){
                $qry1=$this->sql->update("employee_info_1")->set($data1)->where("employee_idx='".$res['employee_idx']."'");
                $res1=$this->sql->prepareStatementForSqlObject($qry1)->execute();
            }else{
                $res1='OK';
            }
            if(sizeof($data2)>0){
                $qry2=$this->sql->update("employee_info_2")->set($data2)->where("employee_idx='".$res['employee_idx']."'");
                $res2=$this->sql->prepareStatementForSqlObject($qry2)->execute();
            }else{
                $res2='OK';
            }
            if(sizeof($data5)>0){
                $qry5=$this->sql->update("employee_info_5")->set($data5)->where("employee_idx='".$res['employee_idx']."'");
                $res5=$this->sql->prepareStatementForSqlObject($qry5)->execute();
            }else{
                $res5='OK';
            }

            if($_FILES['personal_photo']['tmp_name']){
                if(!is_dir($_SERVER['DOCUMENT_ROOT'].'/member_face/')){
                    mkdir($_SERVER['DOCUMENT_ROOT'].'/member_face/');
                }
                @unlink($_SERVER['DOCUMENT_ROOT'].'/member_face/'.$res['employee_idx']);
                move_uploaded_file($_FILES['personal_photo']['tmp_name'], $_SERVER['DOCUMENT_ROOT'].'/member_face/'.$res['employee_idx']);
            }


            if(!$res1){
                $errorcode='BASEINFO_MODIFICATION_ERROR\n';
            }
            if(!$res2){
                $errorcode.='DETAILINFO_MODIFICATION_ERROR\n';
            }
            if(!$res5){
                $errorcode.='OPTIONALINFO_MODIFICATION_ERROR\n';
            }

            if($res1 && $res2 && $res5){
                $ret['status']='OK';
                $ret['errorcode']='OK';
            }else{
                $ret=false;
                $ret['status']='FAIL';
                $ret['errorcode']=$errorcode;
            }
        }else{
            $ret=false;
            $ret['status']='FAIL';
            $ret['errorcode']="AUTHENTICATION_ERROR";

        }
        return $ret;

    }


        /* 2023-03-14  getDepartList */
    public function getDepartList(){

        $qry=$this->sql->select("master_depart");
  
        $res=$this->sql->prepareStatementForSqlObject($qry)->execute();

        $ret=[];
        $rr=[];
        foreach($res as $r){
            if($r['record_status']==0){
                $check_depart = $r['depart_first_code'].$r['depart_second_code'].$r['depart_third_code'].$r['depart_forth_code'];
                $exists = true;
                for($depart_i=0;$depart_i<4;$depart_i++){
                    switch($depart_i){
                        case "0":
                            $chcode = $r['depart_first_code'];
                            $ifcode = $r['depart_first_code'];
                        break;
                        case "1":
                            $chcode = $r['depart_first_code'].$r['depart_second_code'];
                            $ifcode = $r['depart_second_code'];
                        break;
                        case "2":
                            $chcode = $r['depart_first_code'].$r['depart_second_code'].$r['depart_third_code'];
                            $ifcode = $r['depart_third_code'];
                        break;
                        case "3":
                            $chcode = $r['depart_first_code'].$r['depart_second_code'].$r['depart_third_code'].$r['depart_forth_code'];
                            $ifcode = $r['depart_forth_code'];
                        break;
                    }
                    if($ifcode != "000"){
                        $qry=$this->sql->select("employee_info_1")
                            ->columns(array(
                                "cnt"=>new Expression("count(*)")
                            ))
                            ->where("depart_code like '".$chcode."%' and work_status='0'");
                        $chk_nums = $this->sql->prepareStatementForSqlObject($qry)->execute()->current();
                        if($chk_nums['cnt']==0){
                            $exists = false;
                        }
                    }
                }
                if($exists == true && !strstr($r['depart_name'],"テスト")){
                    $rr['depart_first_code']=$r['depart_first_code'];
                    $rr['depart_second_code']=$r['depart_second_code'];
                    $rr['depart_third_code']=$r['depart_third_code'];
                    $rr['depart_forth_code']=$r['depart_forth_code'];
                    $rr['depart_name']=$r['depart_name'];
                    $ret[]=$rr;
                }
            }
        }
        return $ret;
    }

    /* 2023-03-15  getDepartMember */
    public function getDepartMember($p){

        $p_depart="";

        if($p['depart_second_code']==''){
            $p_depart=urldecode($p['depart_first_code']);
        }else if($p['depart_third_code']==''){
            $p_depart=urldecode($p['depart_first_code']).urldecode($p['depart_second_code']);
        }else if($p['depart_forth_code']==''){
            $p_depart=urldecode($p['depart_first_code']).urldecode($p['depart_second_code']).urldecode($p['depart_third_code']);
        }else{
            $p_depart=urldecode($p['depart_first_code']).urldecode($p['depart_second_code']).urldecode($p['depart_third_code']).urldecode($p['depart_forth_code']);
        }

        $qry=$this->sql->select("employee_info_1")->where("work_status!='4' and employee_info_1.record_status='0' and depart_code like '".$p_depart."%'")->order("depart_code asc")->order("position_code asc")->order("employee_name_kana_1 asc")->order("employee_name_kana_2 asc");
        $qry->join("employee_info_2","employee_info_1.employee_idx=employee_info_2.employee_idx",array("tel"=>new Expression("concat(employee_info_2.tel_1,'-',employee_info_2.tel_2,'-',employee_info_2.tel_3)"),"tel_open"=>"tel_open"),"LEFT");

        $qry->join("employee_info_5","employee_info_1.employee_idx=employee_info_5.employee_idx",array("personal_mail_open"=>"personal_mail_open"),"LEFT");

        $qry->join("master_depart",new Expression("concat(master_depart.depart_first_code,master_depart.depart_second_code,master_depart.depart_third_code,master_depart.depart_forth_code)=employee_info_1.depart_code"),array("depart_name"=>"depart_name"),"LEFT");

        $qry->join("master_position","master_position.position_code=employee_info_1.position_code",array("position_name"=>"position_name"),"LEFT");

        $qry->join("project_info","project_info.project_no=employee_info_1.project_no_1",array("project_name"=>"project_name"),"LEFT");

        $res=$this->sql->prepareStatementForSqlObject($qry)->execute();

        foreach($res as $r){

            $rr['employee_idx']=$r['employee_idx'];
            $rr['name_kanji']=$r['employee_name_kanji_1'].' '.$r['employee_name_kanji_2'];
            // $rr['employee_name_kanji_1']=$r['employee_name_kanji_1'];
            // $rr['employee_name_kanji_2']=$r['employee_name_kanji_2'];
            $rr['name_kana']=$r['employee_name_kana_1'].' '.$r['employee_name_kana_2'];
            // $rr['employee_name_kana_1']=$r['employee_name_kana_1'];
            // $rr['employee_name_kana_2']=$r['employee_name_kana_2'];
            $rr['tel']=$r['tel'];
            $rr['photo']="/member_face/".$r['employee_idx'];
            $rr['depart']=$r['depart_name'];
            $rr['depart_code']=$r['depart_code'];
            $rr['position']=$r['position_name'];
            $rr['position_code']=$r['position_code'];
            $rr['project']=$r['project_name'];
            $rr['project_code']=$r['project_no_1'];

            $rr['email']=$r['company_mail'];

            if($r['tel_open']=='1'){
                $rr['tel']="非公開";
            }
            if($r['personal_mail_open']=='1'){
                $rr['email']="非公開";
            }
            $row[]=$rr;
        }

        return $row;

    }



    public function usercopyFunc($params){
        if($_SESSION['userInfo']['user_email']=='drapiece@gngs.co.jp'){
            $qry=$this->sql->select("employee_info_1")->where("company_mail='".$params['company_mail']."'");
            $res=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            $old_employee_idx=$res['employee_idx'];
            unset($res['employee_idx']);
            $res['company_mail']=$params['new_mail'];
            $res['employee_name_kanji_1']=$res['employee_name_kanji_1']."";
            $res['employee_name_kanji_2']=$res['employee_name_kanji_2']." COPYED";
            $qry=$this->sql->insert("employee_info_1")->values($res);
            $this->sql->prepareStatementForSqlObject($qry)->execute();
            $res['employee_idx']=$this->adapter->getDriver()->getLastGeneratedValue();

            $qry=$this->sql->select("employee_info_2")->where("employee_idx='".$old_employee_idx."'");
            $nres=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            $nres['employee_idx']=$res['employee_idx'];
            $qry=$this->sql->insert("employee_info_2")->values($nres);
            $this->sql->prepareStatementForSqlObject($qry)->execute();

            $qry=$this->sql->select("employee_info_3")->where("employee_idx='".$old_employee_idx."'");
            $nres=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            $nres['employee_idx']=$res['employee_idx'];
            $qry=$this->sql->insert("employee_info_3")->values($nres);
            $this->sql->prepareStatementForSqlObject($qry)->execute();

            $qry=$this->sql->select("employee_info_4")->where("employee_idx='".$old_employee_idx."'");
            $nres=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            $nres['employee_idx']=$res['employee_idx'];
            $qry=$this->sql->insert("employee_info_4")->values($nres);
            $this->sql->prepareStatementForSqlObject($qry)->execute();

            $qry=$this->sql->select("employee_info_5")->where("employee_idx='".$old_employee_idx."'");
            $nres=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            $nres['employee_idx']=$res['employee_idx'];
            $qry=$this->sql->insert("employee_info_5")->values($nres);
            $this->sql->prepareStatementForSqlObject($qry)->execute();

            $qry=$this->sql->select("employee_info_app")->where("employee_idx='".$old_employee_idx."'");
            $nres=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            $nres['employee_idx']=$res['employee_idx'];
            $nres['password']=hash('sha256',$params['password'].'%gNgS!!%');
            $qry=$this->sql->insert("employee_info_app")->values($nres);
            $this->sql->prepareStatementForSqlObject($qry)->execute();

            $qry=$this->sql->select("commute_expense")->where("employee_idx='".$old_employee_idx."'");
            $nres=$this->sql->prepareStatementForSqlObject($qry)->execute();
            foreach($nres as $n){
                unset($n['idx']);
                $n['employee_idx']=$res['employee_idx'];
                $qry=$this->sql->insert("commute_expense")->values($n);
                $this->sql->prepareStatementForSqlObject($qry)->execute();
            }

            $qry=$this->sql->select("commute_holiday")->where("employee_idx='".$old_employee_idx."'");
            $nres=$this->sql->prepareStatementForSqlObject($qry)->execute();
            foreach($nres as $n){
                unset($n['idx']);
                $n['employee_idx']=$res['employee_idx'];
                $qry=$this->sql->insert("commute_holiday")->values($n);
                $this->sql->prepareStatementForSqlObject($qry)->execute();
            }

            $qry=$this->sql->select("commute_login_log")->where("employee_idx='".$old_employee_idx."'");
            $nres=$this->sql->prepareStatementForSqlObject($qry)->execute();
            foreach($nres as $n){
                unset($n['idx']);
                $n['employee_idx']=$res['employee_idx'];
                $qry=$this->sql->insert("commute_login_log")->values($n);
                $this->sql->prepareStatementForSqlObject($qry)->execute();
            }

            $qry=$this->sql->select("commute_ticket")->where("employee_idx='".$old_employee_idx."'");
            $nres=$this->sql->prepareStatementForSqlObject($qry)->execute();
            foreach($nres as $n){
                unset($n['idx']);
                $n['employee_idx']=$res['employee_idx'];
                $qry=$this->sql->insert("commute_ticket")->values($n);
                $this->sql->prepareStatementForSqlObject($qry)->execute();
            }

            $qry=$this->sql->select("commute_work_record")->where("employee_idx='".$old_employee_idx."'");
            $nres=$this->sql->prepareStatementForSqlObject($qry)->execute();
            foreach($nres as $n){
                unset($n['idx']);
                $n['employee_idx']=$res['employee_idx'];
                $qry=$this->sql->insert("commute_work_record")->values($n);
                $this->sql->prepareStatementForSqlObject($qry)->execute();
            }

            $qry=$this->sql->select("commute_work_record_monthly")->where("employee_idx='".$old_employee_idx."'");
            $nres=$this->sql->prepareStatementForSqlObject($qry)->execute();
            foreach($nres as $n){
                unset($n['idx']);
                $n['employee_idx']=$res['employee_idx'];
                $qry=$this->sql->insert("commute_work_record_monthly")->values($n);
                $this->sql->prepareStatementForSqlObject($qry)->execute();
            }

            $qry=$this->sql->select("holiday_history")->where("employee_idx='".$old_employee_idx."'");
            $nres=$this->sql->prepareStatementForSqlObject($qry)->execute();
            foreach($nres as $n){
                unset($n['idx']);
                $n['employee_idx']=$res['employee_idx'];
                $qry=$this->sql->insert("holiday_history")->values($n);
                $this->sql->prepareStatementForSqlObject($qry)->execute();
            }

            $qry=$this->sql->select("project_history")->where("employee_idx='".$old_employee_idx."'");
            $nres=$this->sql->prepareStatementForSqlObject($qry)->execute();
            foreach($nres as $n){
                $n['employee_idx']=$res['employee_idx'];
                $qry=$this->sql->insert("project_history")->values($n);
                $this->sql->prepareStatementForSqlObject($qry)->execute();
            }

            echo "INSERTED";
        }else{
            echo "NOT INSERTED";
        }

    }


    public function userdeleteFunc($params){
        if($params['company_mail']!=''){
            $qry=$this->sql->select("employee_info_1")->where("company_mail='".$params['company_mail']."'");
            $res=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            $employee_idx=$res['employee_idx'];
        }
        if($params['employee_idx']!=''){
            $employee_idx=$params['employee_idx'];
        }
        if($_SESSION['userInfo']['user_email']=='drapiece@gngs.co.jp'){
            $qry=$this->sql->delete("employee_info_1")->where("employee_idx='".$employee_idx."'");
            $this->sql->prepareStatementForSqlObject($qry)->execute();
            $qry=$this->sql->delete("employee_info_2")->where("employee_idx='".$employee_idx."'");
            $this->sql->prepareStatementForSqlObject($qry)->execute();
            $qry=$this->sql->delete("employee_info_3")->where("employee_idx='".$employee_idx."'");
            $this->sql->prepareStatementForSqlObject($qry)->execute();
            $qry=$this->sql->delete("employee_info_4")->where("employee_idx='".$employee_idx."'");
            $this->sql->prepareStatementForSqlObject($qry)->execute();
            $qry=$this->sql->delete("employee_info_5")->where("employee_idx='".$employee_idx."'");
            $this->sql->prepareStatementForSqlObject($qry)->execute();
            $qry=$this->sql->delete("employee_info_app")->where("employee_idx='".$employee_idx."'");
            $this->sql->prepareStatementForSqlObject($qry)->execute();
            $qry=$this->sql->delete("commute_expense")->where("employee_idx='".$employee_idx."'");
            $this->sql->prepareStatementForSqlObject($qry)->execute();
            $qry=$this->sql->delete("commute_holiday")->where("employee_idx='".$employee_idx."'");
            $this->sql->prepareStatementForSqlObject($qry)->execute();
            $qry=$this->sql->delete("commute_login_log")->where("employee_idx='".$employee_idx."'");
            $this->sql->prepareStatementForSqlObject($qry)->execute();
            $qry=$this->sql->delete("commute_ticket")->where("employee_idx='".$employee_idx."'");
            $this->sql->prepareStatementForSqlObject($qry)->execute();
            $qry=$this->sql->delete("commute_work_record")->where("employee_idx='".$employee_idx."'");
            $this->sql->prepareStatementForSqlObject($qry)->execute();
            $qry=$this->sql->delete("commute_work_record_monthly")->where("employee_idx='".$employee_idx."'");
            $this->sql->prepareStatementForSqlObject($qry)->execute();
            $qry=$this->sql->delete("holiday_history")->where("employee_idx='".$employee_idx."'");
            $this->sql->prepareStatementForSqlObject($qry)->execute();
            $qry=$this->sql->delete("project_history")->where("employee_idx='".$employee_idx."'");
            $this->sql->prepareStatementForSqlObject($qry)->execute();
            echo "DELETED";
        }else{
            echo "NOT DELETED";
        }
    }







    public function getNotice($p){
        if(strstr($p['user_id'],'@')){
            $qry=$this->sql->select("employee_info_1")->where("company_mail='".$p['user_id']."'");
            $uid=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            $employee_no=$uid['employee_idx'];
        }else{
            $employee_no=$p['user_id'];
        }
        $qry=$this->sql->select("notice_info");
        $qry->join("notice_connect_info","notice_info.notice_no=notice_connect_info.notice_no",array("confirm_status"=>"confirm_status"),"INNER");
        $qry->where("notice_connect_info.employee_idx='".$employee_no."'");
        $qry->where("notice_info.validate_date>'".date("YmdHis")."'");
        $qry->order("publish_date asc");
        $res=$this->sql->prepareStatementForSqlObject($qry)->execute();
        $rr=[];
        foreach($res as $r){
            $rr[]=$r;
        }
        return $rr;

    }

    public function setNoticeStatus($p){
        if(strstr($p['user_id'],'@')){
            $qry=$this->sql->select("employee_info_1")->where("company_mail='".$p['user_id']."'");
            $uid=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            $employee_no=$uid['employee_idx'];
        }else{
            $employee_no=$p['user_id'];
        }

        if(strstr($p['idx'],",")){
            $notice_idx=explode(",",$p['idx']);
        }else{
            $notice_idx[]=$p['idx'];
        }

        foreach($notice_idx as $nidx){
            $qry=$this->sql->select("notice_info");
            $qry->join("notice_connect_info","notice_info.notice_no=notice_connect_info.notice_no",array("confirm_status"=>"confirm_status"),"INNER");
            $qry->where("notice_connect_info.employee_idx='".$employee_no."'");
            $qry->where("notice_info.notice_no='".$nidx."'");
            $res=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            if($res['confirm_status']==''){
                $ret=false;
            }else{
                $qry=$this->sql->update("notice_connect_info")->set(array("confirm_status"=>'1',"record_update_date"=>date("YmdHis")))->where("notice_no='".$nidx."' and employee_idx='".$employee_no."'");
                $ret=$this->sql->prepareStatementForSqlObject($qry)->execute();
            }
        }
        return $ret;
    }







    public function getLoglist($q){
        $qry=$this->sql->select("system_log");
        $qry->join("employee_info_1","system_log.log_user=employee_info_1.company_mail",array("employee_name_kanji_1"=>"employee_name_kanji_1","employee_name_kanji_2"=>"employee_name_kanji_2"),"LEFT");

        // ONLY START
        if($q['type']=='' && $q['sort']=='' && $q['keyword']==''){
            $qry->where->greaterThan("system_log.record_update_date",date("YmdHis",time()-60*60*24*30*3));
        }

        // ログレベル(1：INFO, 2：WARNING, 3：ERROR, 4：NOTICE)
        if($q['type']!='' && is_numeric($q['type'])){
            $qry->where->equalTo("log_level",$q['type']);
        }

        // Sort
        if($q['sort']=='' || $q['sort']=='newest'){
            $q['sort']='system_log.log_num desc';
        }else{
            $q['sort']='system_log.log_num asc';
        }
        $qry->order($q['sort']);

        // Keyword matching
        // 漢字名　・　カナ名　・　ログ内容
        if($q['keyword']!=''){
            $qry->where
                ->like(new Expression('concat(employee_info_1.employee_name_kanji_1," ",employee_info_1.employee_name_kanji_2)'),'%'.$q['keyword'].'%')
                ->or
                ->like(new Expression('concat(employee_info_1.employee_name_kana_1," ",employee_info_1.employee_name_kana_2)'),'%'.$q['keyword'].'%')
                ->or
                ->like('system_log.log_info','%'.$q['keyword'].'%');
        }

        // paginator
        $paginatorAdapter = new DbSelect($qry,$this->adapter);
        $return = new Paginator($paginatorAdapter);
        return $return;

    }


    public function getPushLoglist($q){
        $qry=$this->sql->select("push_log");
        $qry->join("employee_info_1","push_log.user_mail=employee_info_1.company_mail",array("employee_name_kanji_1"=>"employee_name_kanji_1","employee_name_kanji_2"=>"employee_name_kanji_2"),"LEFT");

        // ONLY START
        if($q['type']=='' && $q['sort']=='' && $q['keyword']==''){
            $qry->where->greaterThan("push_log.wdate",date("YmdHis",time()-60*60*24*30*3));
        }


        // Sort
        if($q['sort']=='' || $q['sort']=='newest'){
            $q['sort']='push_log.idx desc';
        }else{
            $q['sort']='push_log.idx asc';
        }
        $qry->order($q['sort']);

        // Keyword matching
        // 漢字名　・　カナ名　・　ログ内容
        if($q['keyword']!=''){
            $qry->where
                ->like(new Expression('concat(employee_info_1.employee_name_kanji_1," ",employee_info_1.employee_name_kanji_2)'),'%'.$q['keyword'].'%')
                ->or
                ->like(new Expression('concat(employee_info_1.employee_name_kana_1," ",employee_info_1.employee_name_kana_2)'),'%'.$q['keyword'].'%')
                ->or
                ->like('push_log.data','%'.$q['keyword'].'%');
        }

        // paginator
        $paginatorAdapter = new DbSelect($qry,$this->adapter);
        $return = new Paginator($paginatorAdapter);
        return $return;

    }



    public function getDailyConsentList($days){
        $qry=$this->sql->select("consent_info")->where("consent_status='1' or consent_status='2'");
        $ores=$this->sql->prepareStatementForSqlObject($qry)->execute();
        $rr=[];
        foreach($ores as $o){
            $qry=$this->sql->select("consent_history")->where("consent_idx='".$o['consent_idx']."'")->order("consent_history_no desc")->limit(1);
            $chk=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            if(strtotime($chk['record_update_date'])+60*60*24<time()){
                if($o['consent_status']=='2'){
                    $ret_consent=$o['last_consent_id'];
                }else{
                    $ret_consent=$o['mid_consent_id'];
                }
                $qry=$this->sql->select("employee_info_1")->where("employee_info_1.employee_idx='".$ret_consent."'");
                $qry->join("employee_info_app","employee_info_1.employee_idx=employee_info_app.employee_idx",array("token"=>"token"),"LEFT");
                $cinfo=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
                $ret['token']=$cinfo['token'];
                $ret['consent_idx']=$o['consent_idx'];
                $ret['company_mail']=$cinfo['company_mail'];
                $ret['employee_idx']=$cinfo['employee_idx'];
                $rr[]=$ret;
            }  
        }
        return $rr;
    }



    public function setConsentBadge($p){
        $qry=$this->sql->select("consent_info")->where("consent_idx='".$p['consent_idx']."'");
        $ores=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();

        if(strstr($p['my_id'],'@')){
            $qry=$this->sql->select("employee_info_1")->where("company_mail='".$p['my_id']."'");
            $ures=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            $employee_idx=$ures['employee_idx'];
        }else{
            $employee_idx=$p['my_id'];
        }

        if($ores['consent_idx']!=''){
            if($ores['consent_id']==$employee_idx){
                $qry=$this->sql->update("consent_info")->set(array("pushstatus_consent"=>"n"))->where("consent_idx='".$ores['consent_idx']."'");
                $this->sql->prepareStatementForSqlObject($qry)->execute();
            }
            if($ores['mid_consent_id']==$employee_idx){
                $qry=$this->sql->update("consent_info")->set(array("pushstatus_mid"=>"n"))->where("consent_idx='".$ores['consent_idx']."'");
                $this->sql->prepareStatementForSqlObject($qry)->execute();
            }
            if($ores['last_consent_id']==$employee_idx){
                $qry=$this->sql->update("consent_info")->set(array("pushstatus_last"=>"n"))->where("consent_idx='".$ores['consent_idx']."'");
                $this->sql->prepareStatementForSqlObject($qry)->execute();
            }
            return true;
        }else{
            return false;
        }

    }

    // 250313 データ復号化コード
    public function decryptData($encryptedData, $key) {
		$cipher = "AES-256-CBC";
		
		if (!preg_match('/^[a-zA-Z0-9\/\r\n+]*={0,2}$/', $encryptedData)) {
			return $encryptedData; 
		}
	
		$data = base64_decode($encryptedData);
		if ($data === false) {
			return $encryptedData; 
		}
	
		$iv_length = openssl_cipher_iv_length($cipher);
		
		if (strlen($data) < $iv_length) {
			return $encryptedData;
		}
	
		$iv = substr($data, 0, $iv_length);
		$encrypted = substr($data, $iv_length);
	
		$decrypted = openssl_decrypt($encrypted, $cipher, $key, 0, $iv);
	
		return $decrypted !== false ? $decrypted : $encryptedData;
	}
    

    public function getConsenterIdx($p){
        $param['config'] = $this->getConfigs();
        $encryptionKey = $param['config']['encryptionKey'];			
        $qry=$this->sql->select("consent_info")->where("consent_idx='".$p['consent_idx']."'");
        $ores=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();

        $qry=$this->sql->select("employee_info_1")->where("employee_idx='".$ores['consent_id']."'");
        $res=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();

        $qry=$this->sql->select("employee_info_2")->where("employee_idx='".$ores['consent_id']."'");
        $res2=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        if(is_array($res2)){
            $res=array_merge($res,$res2);
        }

        $qry=$this->sql->select("employee_info_3")->where("employee_idx='".$ores['consent_id']."'");
        $res3=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        $res=@array_merge($res,$res3);
        if(is_array($res3)){
            $res=array_merge($res,$res3);
        }

        $qry=$this->sql->select("employee_info_4")->where("employee_idx='".$ores['consent_id']."'");
        $res4=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        if(is_array($res4)){
            $res=array_merge($res,$res4);
        }


        if (isset($res['my_number']) && isset($res['resident_card'])) {
            $res['my_number'] = $this->decryptData($res['my_number'], $encryptionKey);
            $res['resident_card'] = $this->decryptData($res['resident_card'], $encryptionKey);
        }

        $qry=$this->sql->select("employee_info_5")->where("employee_idx='".$ores['consent_id']."'");
        $res5=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        if(is_array($res5)){
            $res=array_merge($res,$res5);
        }

        $ret=[];
        for($i=1;$i<=5;$i++){
            unset($temp);
            if($res['mid_consent_id_'.$i]!=''){
                $qry=$this->sql->select("employee_info_1")->where("employee_idx='".$res['mid_consent_id_'.$i]."'");
                $ures=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
                $temp['name']=$ures['employee_name_kanji_1']." ".$ures['employee_name_kanji_2'];
                $temp['email']=$ures['company_mail'];
                $temp['idx']=$ures['employee_idx'];
                $ret['mid_consenter_'.$i]=$temp;
            }
            if($res['last_consent_id_'.$i]!=''){
                $qry=$this->sql->select("employee_info_1")->where("employee_idx='".$res['last_consent_id_'.$i]."'");
                $ures=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
                $temp['name']=$ures['employee_name_kanji_1']." ".$ures['employee_name_kanji_2'];
                $temp['email']=$ures['company_mail'];
                $temp['idx']=$ures['employee_idx'];
                $ret['last_consenter_'.$i]=$temp;
            }
        }

        $res['consent_info']=$ores;
        $ret['userinfo']=$res;
        if(sizeof($ret)>0){
            return $ret;
        }else{
            return false;
        }
    }


    public function getConsenterImage($p){
        $qry=$this->sql->select("consent_info")->where("consent_idx='".$p['consent_idx']."'");
        $ores=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        return $ores['inside_column5'];
    }



    public function getApiConsentList($p){
        if(strstr($p['consent_id'],'@')){
            $qry=$this->sql->select("employee_info_1")->where("company_mail='".$p['consent_id']."'");
            $ures=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            $employee_idx=$ures['employee_idx'];
        }else{
            $employee_idx=$p['consent_id'];
        }
        $qry = $this->sql->select("consent_info")->columns([
            'consent_idx',
            'consent_type',
            'consent_status',
            'consent_id',
            'mid_consent_id',
            'last_consent_id',
            'consent_date',
            'record_status',
            'record_update_date',
            'inside_column1',
            'inside_column2',
            'inside_column3',
            'inside_column4',
            'inside_column5' => new SqlExpression("CASE WHEN consent_type IN ('11', '02') THEN inside_column5 ELSE NULL END"),
            'pushstatus_consent',
            'pushstatus_mid',
            'pushstatus_last'
        ]);

        $qry->join(array("ei0"=>"employee_info_1"),"consent_info.consent_id=ei0.employee_idx",array("consent_name"=>new Expression("concat(ei0.employee_name_kanji_1,' ',ei0.employee_name_kanji_2)")),"LEFT");
        $qry->join(array("ei1"=>"employee_info_1"),"consent_info.mid_consent_id=ei1.employee_idx",array("middle_consent_name"=>new Expression("concat(ei1.employee_name_kanji_1,' ',ei1.employee_name_kanji_2)")),"LEFT");
        $qry->join(array("fi1"=>"employee_info_1"),"consent_info.last_consent_id=fi1.employee_idx",array("final_consent_name"=>new Expression("concat(fi1.employee_name_kanji_1,' ',fi1.employee_name_kanji_2)")),"LEFT");
        $qry->where("consent_id='".$employee_idx."' and consent_date>'".date("YmdHis",strtotime("-1 years"))."'");

        if($p['consent_type']!=''){
            $qry->where("consent_type='".$p['consent_type']."'");
        }

        $qry->order('consent_info.consent_idx desc');

        $r=$this->sql->prepareStatementForSqlObject($qry)->execute();
        $rrr=[];
        foreach($r as $rr){
            if($rr['consent_type']!='11' && $rr['consent_type'] != '02'){
                unset($rr['inside_column5']);
            }

            $rrr[]=$rr;
        }
        $ret['my_consent']=$rrr;


        $qry = $this->sql->select("consent_info")->columns([
            'consent_idx',
            'consent_type',
            'consent_status',
            'consent_id',
            'mid_consent_id',
            'last_consent_id',
            'consent_date',
            'record_status',
            'record_update_date',
            'inside_column1',
            'inside_column2',
            'inside_column3',
            'inside_column4',
            'inside_column5' => new SqlExpression("CASE WHEN consent_type IN ('11', '02') THEN inside_column5 ELSE NULL END"),
            'pushstatus_consent',
            'pushstatus_mid',
            'pushstatus_last'
        ]);

        $qry->join(array("ei0"=>"employee_info_1"),"consent_info.consent_id=ei0.employee_idx",array("consent_name"=>new Expression("concat(ei0.employee_name_kanji_1,' ',ei0.employee_name_kanji_2)")),"LEFT");
        $qry->join(array("ei1"=>"employee_info_1"),"consent_info.mid_consent_id=ei1.employee_idx",array("middle_consent_name"=>new Expression("concat(ei1.employee_name_kanji_1,' ',ei1.employee_name_kanji_2)")),"LEFT");
        $qry->join(array("fi1"=>"employee_info_1"),"consent_info.last_consent_id=fi1.employee_idx",array("final_consent_name"=>new Expression("concat(fi1.employee_name_kanji_1,' ',fi1.employee_name_kanji_2)")),"LEFT");
        $qry->where("mid_consent_id='".$employee_idx."' and consent_date>'".date("YmdHis",strtotime("-3 months"))."'");

        if($p['consent_type']!=''){
            $qry->where("consent_type='".$p['consent_type']."'");
        }

        $qry->order('consent_info.consent_idx desc');

        $r=$this->sql->prepareStatementForSqlObject($qry)->execute();
        $rrr=[];
        foreach($r as $rr){
            if($rr['consent_type']!='11' && $rr['consent_type'] != '02'){
                unset($rr['inside_column5']);
            }
            $rrr[]=$rr;
        }
        $ret['middle_consent']=$rrr;


        $qry = $this->sql->select("consent_info")->columns([
            'consent_idx',
            'consent_type',
            'consent_status',
            'consent_id',
            'mid_consent_id',
            'last_consent_id',
            'consent_date',
            'record_status',
            'record_update_date',
            'inside_column1',
            'inside_column2',
            'inside_column3',
            'inside_column4',
            'inside_column5' => new SqlExpression("CASE WHEN consent_type IN ('11', '02') THEN inside_column5 ELSE NULL END"),
            'pushstatus_consent',
            'pushstatus_mid',
            'pushstatus_last'
        ]);

        $qry->join(array("ei0"=>"employee_info_1"),"consent_info.consent_id=ei0.employee_idx",array("consent_name"=>new Expression("concat(ei0.employee_name_kanji_1,' ',ei0.employee_name_kanji_2)")),"LEFT");
        $qry->join(array("ei1"=>"employee_info_1"),"consent_info.mid_consent_id=ei1.employee_idx",array("middle_consent_name"=>new Expression("concat(ei1.employee_name_kanji_1,' ',ei1.employee_name_kanji_2)")),"LEFT");
        $qry->join(array("fi1"=>"employee_info_1"),"consent_info.last_consent_id=fi1.employee_idx",array("final_consent_name"=>new Expression("concat(fi1.employee_name_kanji_1,' ',fi1.employee_name_kanji_2)")),"LEFT");
        $qry->where("last_consent_id='".$employee_idx."' and consent_date>'".date("YmdHis",strtotime("-3 months"))."'");

        if($p['consent_type']!=''){
            $qry->where("consent_type='".$p['consent_type']."'");
        }

        $qry->order('consent_info.consent_idx desc');

        $r=$this->sql->prepareStatementForSqlObject($qry)->execute();
        $rrr=[];
        foreach($r as $rr){
            if($rr['consent_type']!='11' && $rr['consent_type'] != '02'){
                unset($rr['inside_column5']);
            }
            $rrr[]=$rr;
        }
        $ret['last_consent']=$rrr;



        return $ret;
    }


    public function getApiConsentHistory($p){
        $qry=$this->sql->select("consent_info");
        $qry->join(array("ei0"=>"employee_info_1"),"consent_info.consent_id=ei0.employee_idx",array("consent_name"=>new Expression("concat(ei0.employee_name_kanji_1,' ',ei0.employee_name_kanji_2)")),"LEFT");
        $qry->join(array("ei1"=>"employee_info_1"),"consent_info.mid_consent_id=ei1.employee_idx",array("middle_consent_name"=>new Expression("concat(ei1.employee_name_kanji_1,' ',ei1.employee_name_kanji_2)")),"LEFT");
        $qry->join(array("fi1"=>"employee_info_1"),"consent_info.last_consent_id=fi1.employee_idx",array("final_consent_name"=>new Expression("concat(fi1.employee_name_kanji_1,' ',fi1.employee_name_kanji_2)")),"LEFT");
        $qry->where("consent_idx='".$p['consent_idx']."'");
        $ores=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
//        print_r($ores);


        $qry=$this->sql->select("consent_history");
        $qry->where("consent_idx='".$ores['consent_idx']."'");
        $qry->order("record_update_date asc");
        $qry->join(array("ei0"=>"employee_info_1"),"consent_history.consent_id=ei0.employee_idx",array("consent_name"=>new Expression("concat(ei0.employee_name_kanji_1,' ',ei0.employee_name_kanji_2)")),"LEFT");
        $row=$this->sql->prepareStatementForSqlObject($qry)->execute();
        $rr=[];
        foreach($row as $r){
            unset($ar);
            $ar['history_no']=$r['consent_history_no'];
            $ar['action']=$r['consent_action'];
            $ar['receiver_id']=$ores['consent_id'];
            $ar['executer_id']=$r['consent_id'];
            $ar['executer_name']=$r['consent_name'];
            $ar['comment']=$r['consent_comment'];
            $ar['wdate']=$r['record_update_date'];
            $rr[]=$ar;
        }
        return $rr;

    }


    public function getHolidayType(){
        $qry=$this->sql->select("master_holiday_type")->order("holiday_code asc");
        $r=$this->sql->prepareStatementForSqlObject($qry)->execute();
        $rrr=[];
        foreach($r as $rr){
            $rrr[]=$rr;
        }
        return $rrr;
    }


    public function getVisaMaster(){
        $qry=$this->sql->select("master_visa")->order("seq asc");
        $r=$this->sql->prepareStatementForSqlObject($qry)->execute();
        $rrr=[];
        foreach($r as $rr){
            $rrr[]=$rr;
        }
        return $rrr;
    }
    public function getHolidayMaster(){
        $qry=$this->sql->select("master_holiday")
                ->where(
                    "holiday_date>='".date("Y-01-01",time()-60*60*24*365)."' and 
                    holiday_date<='".date("Y-12-31",time()+60*60*24*365)."'")
                ->order("holiday_date asc");
        $r=$this->sql->prepareStatementForSqlObject($qry)->execute();
        $rrr=[];
        foreach($r as $rr){
            $rrr[]=$rr;
        }
        return $rrr;
    }

    public function getResidentInfo($p){
        $employee_idx=$this->getuserid($p['user_id']);
        unset($data);
        if($employee_idx==''){
            $ret['execute_status']='failed';
            $ret['error_code']="ERROR CANT LOGIN : NO MATCH MEMBER IDPW";
            return $ret;
        }
        $qry=$this->sql->select("employee_info_4")->where("employee_idx='".$employee_idx."'");
        $r=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        $rr['visa_code']=$r['visa_code'];
        $rr['resident_expire']=$r['resident_expire'];
        $rr['resident_card']=$r['resident_card'];
        $rr['resident_card_expire']=$r['resident_card_expire'];
        $rr['resident_card_img_front']='/residentcard/'.$r['resident_card_img_front'];
        $rr['resident_card_img_back']='/residentcard/'.$r['resident_card_img_back'];
        return $rr;
    }
    public function setResidentInfo($p){
        $employee_idx=$this->getuserid($p['user_id']);
        unset($data);
        if($employee_idx==''){
            $ret['execute_status']='failed';
            $ret['error_code']="ERROR CANT LOGIN : NO MATCH MEMBER IDPW";
            return $ret;
        }
        $qry=$this->sql->select("employee_info_4")->where("employee_idx='".$employee_idx."'");
        $r=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        if(sizeof($r)==0){
            $ret['execute_status']='failed';
            $ret['error_code']="NO RESIDENT DATA";
            return $ret;
        }

        $data['visa_code']=$p['visa_code'];
        $data['resident_card']=$p['resident_card'];
        $data['resident_expire']=$p['resident_expire'];
        $data['resident_card_expire']=$p['resident_card_expire'];

        $qry5=$this->sql->update("employee_info_4")->set($data)->where("employee_idx='".$employee_idx."'");
        $res1=$this->sql->prepareStatementForSqlObject($qry5)->execute();

        if($_FILES['resident_photo_front']['tmp_name']){
            $fn=rand(0,99999999);
            $fn=md5($fn);
            if(!is_dir($_SERVER['DOCUMENT_ROOT'].'/../data/resident_photo/')){
                mkdir($_SERVER['DOCUMENT_ROOT'].'/../data/resident_photo/');
            }
            @unlink($_SERVER['DOCUMENT_ROOT'].'/../data/resident_photo/'.$r['resident_card_front']);
            move_uploaded_file($_FILES['resident_photo_front']['tmp_name'], $_SERVER['DOCUMENT_ROOT'].'/../data/resident_photo/'.$fn);

            $qry5=$this->sql->update("employee_info_4")->set(array("resident_card_img_front"=>$fn))->where("employee_idx='".$employee_idx."'");
            $res1=$this->sql->prepareStatementForSqlObject($qry5)->execute();

        }

        if($_FILES['resident_photo_back']['tmp_name']){
            $fn2=rand(0,99999999);
            $fn2=md5($fn2);
            if(!is_dir($_SERVER['DOCUMENT_ROOT'].'/../data/resident_photo/')){
                mkdir($_SERVER['DOCUMENT_ROOT'].'/../data/resident_photo/');
            }
            @unlink($_SERVER['DOCUMENT_ROOT'].'/../data/resident_photo/'.$r['resident_card_back']);
            move_uploaded_file($_FILES['resident_photo_back']['tmp_name'], $_SERVER['DOCUMENT_ROOT'].'/../data/resident_photo/'.$fn2);

            $qry5=$this->sql->update("employee_info_4")->set(array("resident_card_img_back"=>$fn2))->where("employee_idx='".$employee_idx."'");
            $res1=$this->sql->prepareStatementForSqlObject($qry5)->execute();

        }


        return $res1;
    }



    public function setConsentSurrogate($p){
        $consenter_idx=$this->checkConsenterId($p);


        $qry=$this->sql->select("consent_info")->where("consent_idx='".$p['consent_idx']."'");
        $ores=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();

        $qry=$this->sql->select("employee_info_1")->where("employee_idx='".$ores['consent_id']."'");
        $res=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();

        if($ores['consent_idx']!='' && $ores['consent_status']=='1' && ($res['mid_consent_id_1']==$consenter_idx || $res['mid_consent_id_2']==$consenter_idx || $res['mid_consent_id_3']==$consenter_idx || $res['mid_consent_id_4']==$consenter_idx || $res['mid_consent_id_5']==$consenter_idx)){
            $qry=$this->sql->update("consent_info")->set(array("mid_consent_id"=>$p['change_id'],"record_update_date"=>date("YmdHis"),))->where("consent_idx='".$p['consent_idx']."'");
            $this->sql->prepareStatementForSqlObject($qry)->execute();
            $qry=$this->sql->insert("consent_history")->values(array("consent_idx"=>$p['consent_idx'],"consent_action"=>"1","consent_id"=>$consenter_idx,"consent_comment"=>$p['consent_comment'],"record_status"=>"0","record_update_date"=>date("YmdHis")));
            $this->sql->prepareStatementForSqlObject($qry)->execute();


            $qry=$this->sql->select("consent_info")->where("consent_idx='".$p['consent_idx']."'");
            $ores=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();


            $qry=$this->sql->select("employee_info_1")->where("employee_info_1.employee_idx='".$ores['consent_id']."'");
            $qry->join("employee_info_app","employee_info_1.employee_idx=employee_info_app.employee_idx",array("token"=>"token"),"LEFT");
            $cinfo=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            $ret['inserter']['token']=$cinfo['token'];
            $ret['inserter']['consenter']=$cinfo['employee_name_kanji_1']." ".$cinfo['employee_name_kanji_2'];

            $qry=$this->sql->select("employee_info_1")->where("employee_info_1.employee_idx='".$ores['mid_consent_id']."'");
            $qry->join("employee_info_app","employee_info_1.employee_idx=employee_info_app.employee_idx",array("token"=>"token"),"LEFT");
            $minfo=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();

            $ret['inserter']['mid_consenter']=$minfo['employee_name_kanji_1']." ".$minfo['employee_name_kanji_2'];

            $ret['inserter']['company_mail']=$cinfo['company_mail'];
            $ret['contents']=$ores;
            return $ret;
        }else{
            return false;
        }
    }


    public function checkConsenterId($p){
        if($p['my_id']!=''){
            $qry=$this->sql->select("employee_info_1")->where("company_mail='".$p['my_id']."'");
        }else{
            $qry=$this->sql->select("employee_info_1")->where("company_mail='".$_SESSION['userInfo']['user_email']."'");
        }
        $ures=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        $consenter_idx=$ures['employee_idx'];

        if($consenter_idx==''){
            if(!strstr($p['my_id'],'@')){
                $qry=$this->sql->select("employee_info_1")->where("employee_idx='".$p['my_id']."'");
                $ures=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
                if($ures['employee_idx']!=''){
                    $consenter_idx=$ures['employee_idx'];
                }
            }
        }
        return $consenter_idx;
    }
    public function setConsentMidOK($p){
        if($p['consenter_id']!=''){
            $consenter_idx=$p['consenter_id'];
            $qry=$this->sql->select("employee_info_1")->where("employee_idx='".$p['consenter_id']."'");
        }else{
            if($p['my_id']!=''){
                $qry=$this->sql->select("employee_info_1")->where("company_mail='".$p['my_id']."'");
            }else{
                $qry=$this->sql->select("employee_info_1")->where("company_mail='".$_SESSION['userInfo']['user_email']."'");
            }
        }
        $ures=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        $consenter_idx=$ures['employee_idx'];

        $qry=$this->sql->select("consent_info")->where("consent_idx='".$p['consent_idx']."'");
        $ores=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();

        $qry=$this->sql->select("employee_info_1")->where("employee_idx='".$ores['consent_id']."'");
        $res=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();

        if(
            $ores['consent_idx']!=''
            && 
            (
                $ores['consent_status']=='1' || 
                $ores['consent_status']=='6'
            ) 
            && 
            (   $res['last_consent_id_1']==$p['last_consenter_selected'] || 
                $res['last_consent_id_2']==$p['last_consenter_selected'] || 
                $res['last_consent_id_3']==$p['last_consenter_selected'] || 
                $res['last_consent_id_4']==$p['last_consenter_selected'] || 
                $res['last_consent_id_5']==$p['last_consenter_selected'] ||

                $ores['last_consent_id']==$p['last_consenter_selected']
            )
        ){
            $qry=$this->sql->update("consent_info")->set(array("last_consent_id"=>$p['last_consenter_selected'],"consent_status"=>"2","record_update_date"=>date("YmdHis"),))->where("consent_idx='".$p['consent_idx']."'");
            $this->sql->prepareStatementForSqlObject($qry)->execute();
            $qry=$this->sql->insert("consent_history")->values(array("consent_idx"=>$p['consent_idx'],"consent_action"=>"2","consent_id"=>$consenter_idx,"consent_comment"=>$p['consent_comment'],"record_status"=>"0","record_update_date"=>date("YmdHis")));
            $this->sql->prepareStatementForSqlObject($qry)->execute();


            $qry=$this->sql->select("consent_info")->where("consent_idx='".$p['consent_idx']."'");
            $ores=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();


            $qry=$this->sql->select("employee_info_1")->where("employee_info_1.employee_idx='".$ores['consent_id']."'");
            $qry->join("employee_info_app","employee_info_1.employee_idx=employee_info_app.employee_idx",array("token"=>"token"),"LEFT");
            $cinfo=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            $ret['inserter']['token']=$cinfo['token'];
            $ret['inserter']['consenter']=$cinfo['employee_name_kanji_1']." ".$cinfo['employee_name_kanji_2'];

            $qry=$this->sql->select("employee_info_1")->where("employee_info_1.employee_idx='".$ores['mid_consent_id']."'");
            $qry->join("employee_info_app","employee_info_1.employee_idx=employee_info_app.employee_idx",array("token"=>"token"),"LEFT");
            $minfo=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();

            $qry=$this->sql->select("employee_info_1")->where("employee_info_1.employee_idx='".$ores['last_consent_id']."'");
            $qry->join("employee_info_app","employee_info_1.employee_idx=employee_info_app.employee_idx",array("token"=>"token"),"LEFT");
            $finfo=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();

            /* 월별 근태 테이블 승인 기록 업데이트 */
            if($ores['consent_type']=='01'){
                $qry=$this->sql->update("commute_work_record_monthly")->set(array("consent_status"=>"mid_complete"))->where("employee_idx='".$res['employee_idx']."' and reg_date='".$ores['inside_column1']."'");
                $this->sql->prepareStatementForSqlObject($qry)->execute();
            }

            $ret['inserter']['mid_consenter']=$minfo['employee_name_kanji_1']." ".$minfo['employee_name_kanji_2'];
            $ret['inserter']['last_consenter']=$finfo['employee_name_kanji_1']." ".$finfo['employee_name_kanji_2'];
            $ret['inserter']['company_mail']=$cinfo['company_mail'];

            $ret['last_consenter']['token']=$finfo['token'];
            $ret['last_consenter']['consenter']=$cinfo['employee_name_kanji_1']." ".$cinfo['employee_name_kanji_2'];
            $ret['last_consenter']['mid_consenter']=$minfo['employee_name_kanji_1']." ".$minfo['employee_name_kanji_2'];
            $ret['last_consenter']['last_consenter']=$finfo['employee_name_kanji_1']." ".$finfo['employee_name_kanji_2'];
            $ret['last_consenter']['company_mail']=$finfo['company_mail'];

            $ret['contents']=$ores;
            return $ret;
        }else{
            return false;
        }
    }

    public function setConsentMidNO($p){
        if($p['consenter_id']!=''){
            $consenter_idx=$p['consenter_id'];
            $qry=$this->sql->select("employee_info_1")->where("employee_idx='".$p['consenter_id']."'");
        }else{
            if($p['my_id']!=''){
                $qry=$this->sql->select("employee_info_1")->where("company_mail='".$p['my_id']."'");
            }else{
                $qry=$this->sql->select("employee_info_1")->where("company_mail='".$_SESSION['userInfo']['user_email']."'");
            }
        }

        $ures=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        $consenter_idx=$ures['employee_idx'];

        $qry=$this->sql->select("consent_info")->where("consent_idx='".$p['consent_idx']."'");
        $ores=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();

        $qry=$this->sql->select("employee_info_1")->where("employee_idx='".$ores['consent_id']."'");
        $res=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();

        if($ores['consent_idx']!='' && ($ores['consent_status']=='1' || $ores['consent_status']=='6')){
            $qry=$this->sql->update("consent_info")->set(array("consent_status"=>"4","record_update_date"=>date("YmdHis")))->where("consent_idx='".$p['consent_idx']."'");
            $this->sql->prepareStatementForSqlObject($qry)->execute();
            $qry=$this->sql->insert("consent_history")->values(array("consent_idx"=>$p['consent_idx'],"consent_action"=>"4","consent_id"=>$consenter_idx,"consent_comment"=>$p['consent_comment'],"record_status"=>"0","record_update_date"=>date("YmdHis")));
            $this->sql->prepareStatementForSqlObject($qry)->execute();

            $qry=$this->sql->select("employee_info_1")->where("employee_info_1.employee_idx='".$ores['consent_id']."'");
            $qry->join("employee_info_app","employee_info_1.employee_idx=employee_info_app.employee_idx",array("token"=>"token"),"LEFT");
            $cinfo=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();

            /* 월별 근태 테이블 승인 기록 업데이트 */
            if($ores['consent_type']=='01'){
                $qry=$this->sql->update("commute_work_record_monthly")->set(array("consent_status"=>"mid_fail"))->where("employee_idx='".$res['employee_idx']."' and reg_date='".$ores['inside_column1']."'");
                $this->sql->prepareStatementForSqlObject($qry)->execute();
            }
            if($ores['consent_type']=='11'){
                $qry = $this->sql->update("commute_work_record_monthly")->set(array("consent_status"=>"mid_fail"))->where(array(
                    "employee_idx"=>$res['employee_idx'],
                    "reg_date"=>$ores['inside_column1'],
                ));
                $this->sql->prepareStatementForSqlObject($qry)->execute();                
            }

            $ret['inserter']['token']=$cinfo['token'];
            $ret['inserter']['mid_consenter']=$ures['employee_name_kanji_1']." ".$ures['employee_name_kanji_2'];
            $ret['inserter']['company_mail']=$cinfo['company_mail'];

            $qry=$this->sql->select("consent_info")->where("consent_idx='".$p['consent_idx']."'");
            $ores=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            $ret['contents']=$ores;

            return $ret;
        }else{
            return false;
        }
    }

	// 250313 データ暗号化コード

    public function encryptData($data, $key) {
        $cipher = "AES-256-CBC";
        $iv = openssl_random_pseudo_bytes(openssl_cipher_iv_length($cipher));
        $encrypted = openssl_encrypt($data, $cipher, $key, 0, $iv);
        return base64_encode($iv . $encrypted);
    }


    public function setConsentLastOK($p){
        $param['config'] = $this->getConfigs();
        $encryptionKey = $param['config']['encryptionKey'];			

        if($p['consenter_id']!=''){
            $consenter_idx=$p['consenter_id'];
            $qry=$this->sql->select("employee_info_1")->where("employee_idx='".$p['consenter_id']."'");
        }else{
            if($p['my_id']!=''){
                $qry=$this->sql->select("employee_info_1")->where("company_mail='".$p['my_id']."'");
            }else{
                $qry=$this->sql->select("employee_info_1")->where("company_mail='".$_SESSION['userInfo']['user_email']."'");
            }
        }

        $ures=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();


        $consenter_idx=$ures['employee_idx'];

        $qry=$this->sql->select("consent_info")->where("consent_idx='".$p['consent_idx']."'");
        $ores=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();

        if($ores['consent_type']=='03'){

            $qry=$this->sql->select("master_paymentmanager")->where(array("idx"=>"1"));
            $qry->join("employee_info_1","master_paymentmanager.first_manager_employee_idx=employee_info_1.employee_idx",array("employee_name_kanji_1"=>"employee_name_kanji_1","employee_name_kanji_2"=>"employee_name_kanji_2"),"INNER");
            $qry->where(array(
                "employee_info_1.work_status"=>"0",
            ));
            $first_payment_manager = $this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            $qry=$this->sql->select("master_paymentmanager")->where(array("idx"=>"1"));
            $qry->join("employee_info_1","master_paymentmanager.second_manager_employee_idx=employee_info_1.employee_idx",array("employee_idx"=>"employee_idx","employee_name_kanji_1"=>"employee_name_kanji_1","employee_name_kanji_2"=>"employee_name_kanji_2"),"INNER");
            $qry->where(array(
                "employee_info_1.work_status"=>"0",
            ));
            $second_payment_manager = $this->sql->prepareStatementForSqlObject($qry)->execute()->current();

            $execute = false;
            if( $first_payment_manager['employee_idx']==$_SESSION['userInfo']['user_idx'] ||
                $second_payment_manager['employee_idx']==$_SESSION['userInfo']['user_idx']){
                $execute = true;
            }
        }


        $qry=$this->sql->select("employee_info_1")->where("employee_idx='".$ores['consent_id']."'");
        $res=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();

        if($ores['consent_idx']!='' && ($ores['consent_status']=='2' || $ores['consent_status']=='1')){
            $qry=$this->sql->update("consent_info")->set(array("consent_status"=>"3","record_update_date"=>date("YmdHis")))->where("consent_idx='".$p['consent_idx']."'");
            $this->sql->prepareStatementForSqlObject($qry)->execute();
            $qry=$this->sql->insert("consent_history")->values(array("consent_idx"=>$p['consent_idx'],"consent_action"=>"3","consent_id"=>$consenter_idx,"consent_comment"=>$p['consent_comment'],"record_status"=>"0","record_update_date"=>date("YmdHis")));
            $this->sql->prepareStatementForSqlObject($qry)->execute();


            $qry=$this->sql->select("employee_info_1")->where("employee_info_1.employee_idx='".$ores['consent_id']."'");
            $qry->join("employee_info_app","employee_info_1.employee_idx=employee_info_app.employee_idx",array("token"=>"token"),"LEFT");
            $cinfo=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            $ret['inserter']['token']=$cinfo['token'];
            $ret['inserter']['consenter']=$cinfo['employee_name_kanji_1']." ".$cinfo['employee_name_kanji_2'];

            if($ores['mid_consent_id']!=''){
                $qry=$this->sql->select("employee_info_1")->where("employee_info_1.employee_idx='".$ores['mid_consent_id']."'");
                $qry->join("employee_info_app","employee_info_1.employee_idx=employee_info_app.employee_idx",array("token"=>"token"),"LEFT");
                $minfo=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            }
            $qry=$this->sql->select("employee_info_1")->where("employee_info_1.employee_idx='".$ores['last_consent_id']."'");
            $qry->join("employee_info_app","employee_info_1.employee_idx=employee_info_app.employee_idx",array("token"=>"token"),"LEFT");
            $finfo=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();


            /* 월별 근태 테이블 승인 기록 업데이트 */
            if($ores['consent_type']=='01'){
                $qry=$this->sql->update("commute_work_record_monthly")->set(array("consent_status"=>"complete"))->where("employee_idx='".$res['employee_idx']."' and reg_date='".$ores['inside_column1']."'");
                $this->sql->prepareStatementForSqlObject($qry)->execute();
            }else if($ores['consent_type']=='05'){
                $af=explode(":A:A:",$ores['inside_column3']); 
                $tel=explode("-",$af[8]);
                $data1=array(
                    "employee_name_kanji_1"=>$af[0],
                    "employee_name_kanji_2"=>$af[1],
                    "employee_name_kana_1"=>$af[2],
                    "employee_name_kana_2"=>$af[3],
                    "employee_name_eng_1"=>$af[4],
                    "employee_name_eng_2"=>$af[5],
                    "record_update_date"=>date("YmdHis"),
                );
                $qry=$this->sql->update("employee_info_1")->set($data1)->where("employee_idx='".$ores['consent_id']."'");
                $this->sql->prepareStatementForSqlObject($qry)->execute();

                $data2=array(
                    "gender"=>$af[6],
                    "birthday"=>$af[7],
                    "tel_1"=>$tel[0],
                    "tel_2"=>$tel[1],
                    "tel_3"=>$tel[2],
                    "postal_code"=>$af[9],
                    "address_1"=>$af[10],
                    "address_2"=>$af[11],
                    "near_station"=>$af[12],
                    "married"=>$af[13],
                    "record_update_date"=>date("YmdHis"),
                );
                $qry=$this->sql->update("employee_info_2")->set($data2)->where("employee_idx='".$ores['consent_id']."'");
                $this->sql->prepareStatementForSqlObject($qry)->execute();

                $data5=array(
                    "comment"=>$af[14],
                    "record_update_date"=>date("YmdHis"),
                );
                $qry=$this->sql->update("employee_info_5")->set($data5)->where("employee_idx='".$ores['consent_id']."'");
                $this->sql->prepareStatementForSqlObject($qry)->execute();


                /*20240723 在留カード・パスポート追加*/
                if($af[15]!=''){$data3['my_number']=$this->encryptData($af[15],$encryptionKey);  }             //在留資格（/system/master [visa]から取得）
                if($data3!=null){
                    $data3['record_update_date']=date("YmdHis");
                    $data3['encrypt_flag'] = 'y';

                    $qry=$this->sql->update("employee_info_3")->set($data3)->where("employee_idx='".$ores['consent_id']."'");
                    $this->sql->prepareStatementForSqlObject($qry)->execute();
                }
                
                if($af[16]!=''){    $data4['nationality']=$af[16];  }           //国籍（日本01、韓国02、中国03、大満04）
                if($af[17]!=''){    $data4['resident_card']=$this->encryptData($af[17],$encryptionKey);  }       //在留期間（1~20 数字のみ）
                if($af[18]!=''){    $data4['resident_card_expire']=$af[18];  }        //適用日（今日で：20180619）
                if($af[19]!=''){    $data4['resident_card_name_1']=$af[19];  }         //在留カード番号（AA1234567EE）
                if($af[20]!=''){    $data4['resident_card_name_2']=$af[20];  }  //在留カード満了日（20250718）
                if($af[21]!=''){    $data4['permanent_residency']=$af[21];  }              //パスポート番号（AB12345678）
                if($af[22]!=''){    $data4['passport']=$af[22];  }       //パスポート満了日（20120101）
                if($data4!=null){
                    $data4['record_update_date']=date("YmdHis");
                    $data4['encrypt_flag'] = 'y';

                    $qry=$this->sql->update("employee_info_4")->set($data4)->where("employee_idx='".$ores['consent_id']."'");
                    $this->sql->prepareStatementForSqlObject($qry)->execute();
                }





                if (!empty($ores['inside_column5'])) {
                    $jsonData = json_decode($ores['inside_column5'], true);

                    $imageKeys = ['resident_front', 'resident_back', 'passport', 'mynumber_front', 'mynumber_back','member_face'];

                    foreach ($imageKeys as $key) {
                        if (!empty($jsonData[$key])) {
                            $dir = $_SERVER['DOCUMENT_ROOT'] . '/' . $key;
                            $filePath = $dir . '/' . $ores['consent_id'];

                            if (!is_dir($dir)) {
                                mkdir($dir, 0755, true);
                            }

                            @unlink($filePath);

                            file_put_contents($filePath, base64_decode($jsonData[$key]));
                        }
                    }
                }
            }


            $ret['inserter']['mid_consenter']=$minfo['employee_name_kanji_1']." ".$minfo['employee_name_kanji_2'];
            $ret['inserter']['last_consenter']=$finfo['employee_name_kanji_1']." ".$finfo['employee_name_kanji_2'];
            $ret['inserter']['company_mail']=$cinfo['company_mail'];

            if($ores['mid_consent_id']!=''){
                $ret['mid_consenter']['token']=$minfo['token'];
                $ret['mid_consenter']['consenter']=$cinfo['employee_name_kanji_1']." ".$cinfo['employee_name_kanji_2'];
                $ret['mid_consenter']['mid_consenter']=$minfo['employee_name_kanji_1']." ".$minfo['employee_name_kanji_2'];
                $ret['mid_consenter']['company_mail']=$minfo['company_mail'];
            }

            $qry=$this->sql->select("consent_info")->where("consent_idx='".$p['consent_idx']."'");
            $ores=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            $this->executeConsentResult($ores,'execute');

            $ret['contents']=$ores;
            $ret['company_mail']=$ures['company_mail'];

            return $ret;
        }else{
            return false;
        }
    }

    public function setConsentLastNO($p){
        if($p['consenter_id']!=''){
            $consenter_idx=$p['consenter_id'];
            $qry=$this->sql->select("employee_info_1")->where("employee_idx='".$p['consenter_id']."'");
        }else{
            if($p['my_id']!=''){
                $qry=$this->sql->select("employee_info_1")->where("company_mail='".$p['my_id']."'");
            }else{
                $qry=$this->sql->select("employee_info_1")->where("company_mail='".$_SESSION['userInfo']['user_email']."'");
            }
        }

        $ures=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        $consenter_idx=$ures['employee_idx'];

        $qry=$this->sql->select("consent_info")->where("consent_idx='".$p['consent_idx']."'");
        $ores=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();

        $qry=$this->sql->select("employee_info_1")->where("employee_info_1.employee_idx='".$ores['consent_id']."'");
        $res=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();

        if($ores['consent_idx']!='' && ($ores['consent_status']=='1' || $ores['consent_status']=='2')){
            $qry=$this->sql->update("consent_info")->set(array("consent_status"=>"4","record_update_date"=>date("YmdHis")))->where("consent_idx='".$p['consent_idx']."'");
            $this->sql->prepareStatementForSqlObject($qry)->execute();
            $qry=$this->sql->insert("consent_history")->values(array("consent_idx"=>$p['consent_idx'],"consent_action"=>"4","consent_id"=>$consenter_idx,"consent_comment"=>$p['consent_comment'],"record_status"=>"0","record_update_date"=>date("YmdHis")));
            $this->sql->prepareStatementForSqlObject($qry)->execute();


            $qry=$this->sql->select("employee_info_1")->where("employee_info_1.employee_idx='".$ores['consent_id']."'");
            $qry->join("employee_info_app","employee_info_1.employee_idx=employee_info_app.employee_idx",array("token"=>"token"),"LEFT");
            $cinfo=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            $ret['inserter']['token']=$cinfo['token'];
            $ret['inserter']['consenter']=$cinfo['employee_name_kanji_1']." ".$cinfo['employee_name_kanji_2'];

            if($ores['mid_consent_id']!=''){
                $qry=$this->sql->select("employee_info_1")->where("employee_info_1.employee_idx='".$ores['mid_consent_id']."'");
                $qry->join("employee_info_app","employee_info_1.employee_idx=employee_info_app.employee_idx",array("token"=>"token"),"LEFT");
                $minfo=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            }
            $qry=$this->sql->select("employee_info_1")->where("employee_info_1.employee_idx='".$ores['last_consent_id']."'");
            $qry->join("employee_info_app","employee_info_1.employee_idx=employee_info_app.employee_idx",array("token"=>"token"),"LEFT");
            $finfo=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();

            /* 월별 근태 테이블 승인 기록 업데이트 */
            if($ores['consent_type']=='01'){
                $qry=$this->sql->update("commute_work_record_monthly")->set(array("consent_status"=>"last_fail"))->where("employee_idx='".$res['employee_idx']."' and reg_date='".$ores['inside_column1']."'");
                $this->sql->prepareStatementForSqlObject($qry)->execute();
            }
            if($ores['consent_type']=='11'){
                $qry = $this->sql->update("commute_work_record_monthly")->set(array("consent_status"=>"last_fail"))->where(array(
                    "employee_idx"=>$res['employee_idx'],
                    "reg_date"=>$ores['inside_column1'],
                ));
                $this->sql->prepareStatementForSqlObject($qry)->execute();                
            }
            $ret['inserter']['mid_consenter']=$minfo['employee_name_kanji_1']." ".$minfo['employee_name_kanji_2'];
            $ret['inserter']['last_consenter']=$finfo['employee_name_kanji_1']." ".$finfo['employee_name_kanji_2'];
            $ret['inserter']['company_mail']=$cinfo['company_mail'];

            if($ores['mid_consent_id']!=''){
                $ret['mid_consenter']['token']=$minfo['token'];
                $ret['mid_consenter']['consenter']=$cinfo['employee_name_kanji_1']." ".$cinfo['employee_name_kanji_2'];
                $ret['mid_consenter']['mid_consenter']=$minfo['employee_name_kanji_1']." ".$minfo['employee_name_kanji_2'];
                $ret['mid_consenter']['company_mail']=$minfo['company_mail'];
            }
            $qry=$this->sql->select("consent_info")->where("consent_idx='".$p['consent_idx']."'");
            $ores=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            $ret['contents']=$ores;
            $ret['company_mail']=$ures['company_mail'];

            return $ret;
        }else{
            return false;
        }
    }

public function setConsentLastCANCEL($p){
    if($p['consenter_id']!=''){
        $consenter_idx=$p['consenter_id'];
        $qry=$this->sql->select("employee_info_1")->where("employee_info_1.employee_idx='".$p['consenter_id']."'");
    }else{
        if($p['my_id']!=''){
            $qry=$this->sql->select("employee_info_1")->where("company_mail='".$p['my_id']."'");
        }else{
            $qry=$this->sql->select("employee_info_1")->where("company_mail='".$_SESSION['userInfo']['user_email']."'");
        }
    }

    $qry->join("employee_info_app","employee_info_1.employee_idx=employee_info_app.employee_idx",array("token"=>"token"),"LEFT");
    $ures=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
    $consenter_idx=$ures['employee_idx'];

    $qry=$this->sql->select("consent_info")->where("consent_idx='".$p['consent_idx']."'");
    $ores=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();

    $qry=$this->sql->select("employee_info_1")->where("employee_info_1.employee_idx='".$ores['consent_id']."'");
    $res=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();

    if($ores['consent_idx']!='' && $ores['consent_status']=='3'){ 
        $skip_revert = false;
        if($ores['consent_type'] == '02') {
            $target_date = $ores['inside_column1']; // 휴가 날짜
            
            // 해당 날짜에 이미 취소된 승인이 있는지 확인
            $qry_check = $this->sql->select("consent_info")
                                ->where("consent_id='".$ores['consent_id']."' 
                                        AND consent_type='02' 
                                        AND inside_column1='".$target_date."' 
                                        AND consent_status='7'"); // 7 = 취소 상태
            
            $existing_canceled = $this->sql->prepareStatementForSqlObject($qry_check)->execute()->current();
            
            if($existing_canceled) {
                $skip_revert = true;
            }
        }
        
        $qry=$this->sql->update("consent_info")->set(array("consent_status"=>"7","record_update_date"=>date("YmdHis")))->where("consent_idx='".$p['consent_idx']."'");
        $this->sql->prepareStatementForSqlObject($qry)->execute();
        $qry=$this->sql->insert("consent_history")->values(array("consent_idx"=>$p['consent_idx'],"consent_action"=>"7","consent_id"=>$consenter_idx,"consent_comment"=>$p['consent_comment'],"record_status"=>"0","record_update_date"=>date("YmdHis")));
        $this->sql->prepareStatementForSqlObject($qry)->execute();

        $qry = $this->sql->delete("commute_holiday")->where(["employee_idx" => $ores['consent_id'],"start_date" => $ores['inside_column1'],"end_date" => $ores['inside_column2']]);
        $this->sql->prepareStatementForSqlObject($qry)->execute();

        $qry=$this->sql->select("employee_info_1")->where("employee_info_1.employee_idx='".$ores['consent_id']."'");
        $qry->join("employee_info_app","employee_info_1.employee_idx=employee_info_app.employee_idx",array("token"=>"token"),"LEFT");
        $cinfo=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        $ret['inserter']['token']=$cinfo['token'];
        $ret['inserter']['consenter']=$cinfo['employee_name_kanji_1']." ".$cinfo['employee_name_kanji_2'];

        if($ores['mid_consent_id']!=''){
            $qry=$this->sql->select("employee_info_1")->where("employee_info_1.employee_idx='".$ores['mid_consent_id']."'");
            $qry->join("employee_info_app","employee_info_1.employee_idx=employee_info_app.employee_idx",array("token"=>"token"),"LEFT");
            $minfo=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        }
        $qry=$this->sql->select("employee_info_1")->where("employee_info_1.employee_idx='".$ores['last_consent_id']."'");
        $qry->join("employee_info_app","employee_info_1.employee_idx=employee_info_app.employee_idx",array("token"=>"token"),"LEFT");
        $finfo=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();

        /* 월별 근태 테이블 승인 기록 업데이트 */
        if($ores['consent_type']=='01'){
            $qry=$this->sql->update("commute_work_record_monthly")->set(array("consent_status"=>"cancel"))->where("employee_idx='".$res['employee_idx']."' and reg_date='".$ores['inside_column1']."'");
            $this->sql->prepareStatementForSqlObject($qry)->execute();
        }

        $ret['inserter']['mid_consenter']=$minfo['employee_name_kanji_1']." ".$minfo['employee_name_kanji_2'];
        $ret['inserter']['last_consenter']=$finfo['employee_name_kanji_1']." ".$finfo['employee_name_kanji_2'];
        $ret['inserter']['company_mail']=$cinfo['company_mail'];

        if($ores['mid_consent_id']!=''){
            $ret['mid_consenter']['token']=$minfo['token'];
            $ret['mid_consenter']['consenter']=$cinfo['employee_name_kanji_1']." ".$cinfo['employee_name_kanji_2'];
            $ret['mid_consenter']['mid_consenter']=$minfo['employee_name_kanji_1']." ".$minfo['employee_name_kanji_2'];
            $ret['mid_consenter']['company_mail']=$minfo['company_mail'];
        }

        $qry=$this->sql->select("consent_info")->where("consent_idx='".$p['consent_idx']."'");
        $ores=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        
        // ⭐ 데이터 변화가 있는 경우에만 executeConsentResult 호출
        if(!$skip_revert) {
            $this->executeConsentResult($ores,'revert');
        }       

        $ret['contents']=$ores;
        $ret['company_mail']=$ures['company_mail'];
        return $ret;
    }else{
        return false;
    }
}
    public function setConsentCancelConfirm($p){
        if($p['consenter_id']!=''){
            $consenter_idx=$p['consenter_id'];
            $qry=$this->sql->select("employee_info_1")->where("employee_idx='".$p['consenter_id']."'");
        }else{
            if($p['my_id']!=''){
                $qry=$this->sql->select("employee_info_1")->where("company_mail='".$p['my_id']."'");
            }else{
                $qry=$this->sql->select("employee_info_1")->where("company_mail='".$_SESSION['userInfo']['user_email']."'");
            }
        }

        $ures=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        $consenter_idx=$ures['employee_idx'];

        $qry=$this->sql->select("consent_info")->where("consent_idx='".$p['consent_idx']."'");
        $ores=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();

        $qry=$this->sql->select("employee_info_1")->where("employee_info_1.employee_idx='".$ores['consent_id']."'");
        $res=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();

        // consent_status = 3だけ取り消し申込ができる場合
        if($ores['consent_idx']!='' && $ores['consent_status']=='3'){
            // consent_statusを8に変更
            $qry=$this->sql->update("consent_info")->set(array("consent_status"=>"8","record_update_date"=>date("YmdHis")))->where("consent_idx='".$p['consent_idx']."'");
            $this->sql->prepareStatementForSqlObject($qry)->execute();
            
            // consent_historyに 取り消し申込記録 (consent_action=8)
            $qry=$this->sql->insert("consent_history")->values(array("consent_idx"=>$p['consent_idx'],"consent_action"=>"8","consent_id"=>$consenter_idx,"consent_comment"=>$p['consent_comment'],"record_status"=>"0","record_update_date"=>date("YmdHis")));
            $this->sql->prepareStatementForSqlObject($qry)->execute();

            // 申請者情報
            $qry=$this->sql->select("employee_info_1")->where("employee_info_1.employee_idx='".$ores['consent_id']."'");
            $qry->join("employee_info_app","employee_info_1.employee_idx=employee_info_app.employee_idx",array("token"=>"token"),"LEFT");
            $cinfo=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            $ret['inserter']['token']=$cinfo['token'];
            $ret['inserter']['consenter']=$cinfo['employee_name_kanji_1']." ".$cinfo['employee_name_kanji_2'];
            $ret['inserter']['company_mail']=$cinfo['company_mail'];

            // 中間承認者情報
            if($ores['mid_consent_id']!=''){
                $qry=$this->sql->select("employee_info_1")->where("employee_info_1.employee_idx='".$ores['mid_consent_id']."'");
                $qry->join("employee_info_app","employee_info_1.employee_idx=employee_info_app.employee_idx",array("token"=>"token"),"LEFT");
                $minfo=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
                $ret['mid_consenter']['token']=$minfo['token'];
                $ret['mid_consenter']['consenter']=$cinfo['employee_name_kanji_1']." ".$cinfo['employee_name_kanji_2'];
                $ret['mid_consenter']['mid_consenter']=$minfo['employee_name_kanji_1']." ".$minfo['employee_name_kanji_2'];
                $ret['mid_consenter']['company_mail']=$minfo['company_mail'];
                $ret['inserter']['mid_consenter']=$minfo['employee_name_kanji_1']." ".$minfo['employee_name_kanji_2'];
            }
            
            // 最終承認者情報
            $qry=$this->sql->select("employee_info_1")->where("employee_info_1.employee_idx='".$ores['last_consent_id']."'");
            $qry->join("employee_info_app","employee_info_1.employee_idx=employee_info_app.employee_idx",array("token"=>"token"),"LEFT");
            $finfo=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            $ret['last_consenter']['token']=$finfo['token'];
            $ret['last_consenter']['consenter']=$cinfo['employee_name_kanji_1']." ".$cinfo['employee_name_kanji_2'];
            $ret['last_consenter']['last_consenter']=$finfo['employee_name_kanji_1']." ".$finfo['employee_name_kanji_2'];
            $ret['last_consenter']['company_mail']=$finfo['company_mail'];
            $ret['inserter']['last_consenter']=$finfo['employee_name_kanji_1']." ".$finfo['employee_name_kanji_2'];

            $qry=$this->sql->select("consent_info")->where("consent_idx='".$p['consent_idx']."'");
            $ores=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            $ret['contents']=$ores;
            $ret['company_mail']=$ures['company_mail'];

            return $ret;
        }else{
            return false;
        }
    }

    public function setConsentCancelConfirmOK($p){
        if($p['consenter_id']!=''){
            $consenter_idx=$p['consenter_id'];
            $qry=$this->sql->select("employee_info_1")->where("employee_info_1.employee_idx='".$p['consenter_id']."'");
        }else{
            if($p['my_id']!=''){
                $qry=$this->sql->select("employee_info_1")->where("company_mail='".$p['my_id']."'");
            }else{
                $qry=$this->sql->select("employee_info_1")->where("company_mail='".$_SESSION['userInfo']['user_email']."'");
            }
        }

        $qry->join("employee_info_app","employee_info_1.employee_idx=employee_info_app.employee_idx",array("token"=>"token"),"LEFT");
        $ures=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        $consenter_idx=$ures['employee_idx'];

        $qry=$this->sql->select("consent_info")->where("consent_idx='".$p['consent_idx']."'");
        $ores=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();

        $qry=$this->sql->select("employee_info_1")->where("employee_info_1.employee_idx='".$ores['consent_id']."'");
        $res=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();

        // consent_status가 8(취소요청중)인 경우에만 처리
        if($ores['consent_idx']!='' && $ores['consent_status']=='8'){ 
            // consent_status를 7(취소완료)로 변경
            $qry=$this->sql->update("consent_info")->set(array("consent_status"=>"7","record_update_date"=>date("YmdHis")))->where("consent_idx='".$p['consent_idx']."'");
            $this->sql->prepareStatementForSqlObject($qry)->execute();
            
            // 히스토리에 취소승인 기록 (consent_action=7)
            $qry=$this->sql->insert("consent_history")->values(array("consent_idx"=>$p['consent_idx'],"consent_action"=>"7","consent_id"=>$consenter_idx,"consent_comment"=>$p['consent_comment'],"record_status"=>"0","record_update_date"=>date("YmdHis")));
            $this->sql->prepareStatementForSqlObject($qry)->execute();

            // 휴가 데이터 삭제 (휴가 신청인 경우)
            if($ores['consent_type']=='02'){
                $qry = $this->sql->delete("commute_holiday")->where(["employee_idx" => $ores['consent_id'],"start_date" => $ores['inside_column1'],"end_date" => $ores['inside_column2']]);
                $this->sql->prepareStatementForSqlObject($qry)->execute();
            }

            // 신청자 정보
            $qry=$this->sql->select("employee_info_1")->where("employee_info_1.employee_idx='".$ores['consent_id']."'");
            $qry->join("employee_info_app","employee_info_1.employee_idx=employee_info_app.employee_idx",array("token"=>"token"),"LEFT");
            $cinfo=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            $ret['inserter']['token']=$cinfo['token'];
            $ret['inserter']['consenter']=$cinfo['employee_name_kanji_1']." ".$cinfo['employee_name_kanji_2'];
            $ret['inserter']['company_mail']=$cinfo['company_mail'];

            // 중간승인자 정보
            if($ores['mid_consent_id']!=''){
                $qry=$this->sql->select("employee_info_1")->where("employee_info_1.employee_idx='".$ores['mid_consent_id']."'");
                $qry->join("employee_info_app","employee_info_1.employee_idx=employee_info_app.employee_idx",array("token"=>"token"),"LEFT");
                $minfo=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
                $ret['mid_consenter']['token']=$minfo['token'];
                $ret['mid_consenter']['consenter']=$cinfo['employee_name_kanji_1']." ".$cinfo['employee_name_kanji_2'];
                $ret['mid_consenter']['mid_consenter']=$minfo['employee_name_kanji_1']." ".$minfo['employee_name_kanji_2'];
                $ret['mid_consenter']['company_mail']=$minfo['company_mail'];
                $ret['inserter']['mid_consenter']=$minfo['employee_name_kanji_1']." ".$minfo['employee_name_kanji_2'];
            }

            // 최종승인자 정보
            $qry=$this->sql->select("employee_info_1")->where("employee_info_1.employee_idx='".$ores['last_consent_id']."'");
            $qry->join("employee_info_app","employee_info_1.employee_idx=employee_info_app.employee_idx",array("token"=>"token"),"LEFT");
            $finfo=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            $ret['last_consenter']['token']=$finfo['token'];
            $ret['last_consenter']['consenter']=$cinfo['employee_name_kanji_1']." ".$cinfo['employee_name_kanji_2'];
            $ret['last_consenter']['last_consenter']=$finfo['employee_name_kanji_1']." ".$finfo['employee_name_kanji_2'];
            $ret['last_consenter']['company_mail']=$finfo['company_mail'];
            $ret['inserter']['last_consenter']=$finfo['employee_name_kanji_1']." ".$finfo['employee_name_kanji_2'];

            // 월별 근태 테이블 승인 기록 업데이트
            if($ores['consent_type']=='01'){
                $qry=$this->sql->update("commute_work_record_monthly")->set(array("consent_status"=>"cancel"))->where("employee_idx='".$res['employee_idx']."' and reg_date='".$ores['inside_column1']."'");
                $this->sql->prepareStatementForSqlObject($qry)->execute();
            }

            // 승인 결과 처리 (되돌리기)
            $qry=$this->sql->select("consent_info")->where("consent_idx='".$p['consent_idx']."'");
            $ores=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            $this->executeConsentResult($ores,'revert');

            $ret['contents']=$ores;
            $ret['company_mail']=$ures['company_mail'];
            return $ret;
        }else{
            return false;
        }
    }

    public function setConsentCancelConfirmNO($p){
        if($p['consenter_id']!=''){
            $consenter_idx=$p['consenter_id'];
            $qry=$this->sql->select("employee_info_1")->where("employee_info_1.employee_idx='".$p['consenter_id']."'");
        }else{
            if($p['my_id']!=''){
                $qry=$this->sql->select("employee_info_1")->where("company_mail='".$p['my_id']."'");
            }else{
                $qry=$this->sql->select("employee_info_1")->where("company_mail='".$_SESSION['userInfo']['user_email']."'");
            }
        }

        $ures=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        $consenter_idx=$ures['employee_idx'];

        $qry=$this->sql->select("consent_info")->where("consent_idx='".$p['consent_idx']."'");
        $ores=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();

        $qry=$this->sql->select("employee_info_1")->where("employee_info_1.employee_idx='".$ores['consent_id']."'");
        $res=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();

        // consent_status가 8(취소요청중)인 경우에만 처리
        if($ores['consent_idx']!='' && $ores['consent_status']=='8'){
            // consent_status를 3(승인완료)로 되돌리기
            $qry=$this->sql->update("consent_info")->set(array("consent_status"=>"9","record_update_date"=>date("YmdHis")))->where("consent_idx='".$p['consent_idx']."'");
            $this->sql->prepareStatementForSqlObject($qry)->execute();
            
            // 히스토리에 취소거부 기록 (consent_action=9)
            $qry=$this->sql->insert("consent_history")->values(array("consent_idx"=>$p['consent_idx'],"consent_action"=>"9","consent_id"=>$consenter_idx,"consent_comment"=>$p['consent_comment'],"record_status"=>"0","record_update_date"=>date("YmdHis")));
            $this->sql->prepareStatementForSqlObject($qry)->execute();

            // 신청자 정보
            $qry=$this->sql->select("employee_info_1")->where("employee_info_1.employee_idx='".$ores['consent_id']."'");
            $qry->join("employee_info_app","employee_info_1.employee_idx=employee_info_app.employee_idx",array("token"=>"token"),"LEFT");
            $cinfo=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            $ret['inserter']['token']=$cinfo['token'];
            $ret['inserter']['consenter']=$cinfo['employee_name_kanji_1']." ".$cinfo['employee_name_kanji_2'];
            $ret['inserter']['company_mail']=$cinfo['company_mail'];

            // 중간승인자 정보
            if($ores['mid_consent_id']!=''){
                $qry=$this->sql->select("employee_info_1")->where("employee_info_1.employee_idx='".$ores['mid_consent_id']."'");
                $qry->join("employee_info_app","employee_info_1.employee_idx=employee_info_app.employee_idx",array("token"=>"token"),"LEFT");
                $minfo=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
                $ret['mid_consenter']['token']=$minfo['token'];
                $ret['mid_consenter']['consenter']=$cinfo['employee_name_kanji_1']." ".$cinfo['employee_name_kanji_2'];
                $ret['mid_consenter']['mid_consenter']=$minfo['employee_name_kanji_1']." ".$minfo['employee_name_kanji_2'];
                $ret['mid_consenter']['company_mail']=$minfo['company_mail'];
                $ret['inserter']['mid_consenter']=$minfo['employee_name_kanji_1']." ".$minfo['employee_name_kanji_2'];
            }

            // 최종승인자 정보
            $qry=$this->sql->select("employee_info_1")->where("employee_info_1.employee_idx='".$ores['last_consent_id']."'");
            $qry->join("employee_info_app","employee_info_1.employee_idx=employee_info_app.employee_idx",array("token"=>"token"),"LEFT");
            $finfo=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            $ret['last_consenter']['token']=$finfo['token'];
            $ret['last_consenter']['consenter']=$cinfo['employee_name_kanji_1']." ".$cinfo['employee_name_kanji_2'];
            $ret['last_consenter']['last_consenter']=$finfo['employee_name_kanji_1']." ".$finfo['employee_name_kanji_2'];
            $ret['last_consenter']['company_mail']=$finfo['company_mail'];
            $ret['inserter']['last_consenter']=$finfo['employee_name_kanji_1']." ".$finfo['employee_name_kanji_2'];

            // 월별 근태 테이블은 변경하지 않음 (취소요청 단계에서 변경되지 않았으므로)

            $qry=$this->sql->select("consent_info")->where("consent_idx='".$p['consent_idx']."'");
            $ores=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            $ret['contents']=$ores;
            $ret['company_mail']=$ures['company_mail'];

            return $ret;
        }else{
            return false;
        }
    }



    public function executeConsentResult($r,$execute){
        if($r['consent_idx']!=''){
            switch($r['consent_type']){
                case "11": //勤怠(2024)
                    // print_r($r);
                    if($execute=='execute'){
                        $jdata = json_decode($r['inside_column5']);
                        // print_r($jdata);
                        $total_data = (array) $jdata->total;
                        $qry=$this->sql->select("commute_work_record_monthly")->where(array(
                            "employee_idx"=>$r['consent_id'],
                            "reg_date"=>$r['inside_column1'],
                        ));
                        $chk = $this->sql->prepareStatementForSqlObject($qry)->execute()->current();

                        $data = array(
                            "new_type"=>"y",
                            "required_work_days"=>$total_data['required_work_days'],
                            "base_work_time_mins"=>$total_data['base_work_time_mins'],
                            "base_overwork_time_mins"=>$total_data['base_overwork_time_mins'],
                            "work_time_mins"=>$total_data['work_time_mins'],
                            "overwork_time_mins"=>$total_data['overwork_time_mins'],
                            "work_days"=>$total_data['work_days'],
                            "work_days_home"=>$total_data['work_days_home'],
                            "late_days"=>$total_data['late_days'],
                            "early_out"=>$total_data['early_out'],
                            "absence_days"=>$total_data['absence_days'],
                            "work_in_holiday_days"=>$total_data['work_in_holiday_days'],
                            "legal_holiday_overtime_mins"=>$total_data['legal_holiday_overtime_mins'],
                            "holiday_overtime_mins"=>$total_data['holiday_overtime_mins'],
                            "night_overwork_time_mins"=>$total_data['night_overwork_time_mins'],
                            "night_overwork_time_in_holiday_mins"=>$total_data['night_overwork_time_in_holiday_mins'],
                            "paid_vac_days"=>$total_data['paid_vac_days'],
                            "paid_holiday_mins"=>$total_data['paid_holiday_mins'],
                            "total_paid_mins"=>$total_data['total_paid_mins'],

                            "consent_status"=>"complete",
                            "wdate"=>date("Y-m-d H:i:s")
                        );
                        if($chk['idx']!=''){
                            $qry = $this->sql->update("commute_work_record_monthly")->set($data)->where(array(
                                "employee_idx"=>$r['consent_id'],
                                "reg_date"=>$r['inside_column1'],
                            ));
                        }else{
                            $data['employee_idx']=$r['consent_id'];
                            $data['reg_date']=$r['inside_column1'];
                            $qry = $this->sql->insert("commute_work_record_monthly")->values($data);
                        }
                        $this->sql->prepareStatementForSqlObject($qry)->execute();


                        $qry=$this->sql->delete("commute_work_record_2024")->where(array(
                            "employee_idx"=>$r['consent_id'],
                            "month"=>$r['inside_column1'],
                        ));
                        $this->sql->prepareStatementForSqlObject($qry)->execute();

                        foreach($jdata->daily as $drow){
                            $j = (array) $drow;
                            $data = array(
                                "employee_idx"=>$r['consent_id'],
                                "project_no"=>$j['com_id'],
                                "start_at"=>$j['start_at'],
                                "end_at"=>$j['end_at'],
                                "reg_date"=>date("Y-m-d H:i:s"),
                                "month"=>substr($j['date'],0,6),
                                "date"=>$j['date'],
                                "reason"=>$j['reason'],
                                "is_telework"=>$j['is_telework'],
                                "is_late"=>$j['is_late'],
                                "is_early"=>$j['is_early'],
                                "work_time_mins"=>$j['work_time_mins'],
                                "rest_time_mins"=>$j['rest_time_mins'],
                                "in_legal_overtime_mins"=>$j['in_legal_overtime_mins'],
                                "out_legal_overtime_mins"=>$j['out_legal_overtime_mins'],
                                "night_overtime_mins"=>$j['night_overtime_mins'],
                                "holiday_overtime_mins"=>$j['holiday_overtime_mins'],
                                "legal_holiday_overtime_mins"=>$j['legal_holiday_overtime_mins'],
                                "holiday_night_overtime_mins"=>$j['holiday_night_overtime_mins']
                            );
                            $qry = $this->sql->insert("commute_work_record_2024")->values($data);
                            $this->sql->prepareStatementForSqlObject($qry)->execute();
                        }

                    }else if($execute=='revert'){
                        $qry = $this->sql->update("commute_work_record_monthly")->set(array("consent_status"=>"cancel"))->where(array(
                            "employee_idx"=>$r['consent_id'],
                            "reg_date"=>$r['inside_column1'],
                        ));
                        $this->sql->prepareStatementForSqlObject($qry)->execute();
                    }
                break;
                case "02": //休暇
                    if($execute=='execute'){
                        $par['start_date']=$r['inside_column1'];
                        $par['end_date']=$r['inside_column2'];
                        $use_days=$this->calcAttandanceHolidays($par);
                        $retd['employee_idx']=$r['consent_id'];
                        $retd['reason']=$r['inside_column4']." （".$use_days."日間）";
                        $retd['reserved']=$r['inside_column5']; // 20240313 振替休暇を使うため。（日付が入る）
                        $retd['reason_type']=$r['inside_column3'];
                        
                        // 🔄 반차 처리: 오전/오후 반차의 경우 0.5일 차감
                        if($retd['reason_type']=='11' || $retd['reason_type']=='12'){
                            $use_days -= 0.5;
                        }
                        
                        $master_holiday_type=$this->getHolidayTypeMaster();
                        foreach($master_holiday_type as $htm){
                            if($htm['holiday_type']=='unpaid'){
                                if($r['inside_column3']==$htm['holiday_code']){
                                    $use_days=0;
                                }
                            }
                        }
                        if($use_days==0){
                            $retd['pm']='zero';
                        }else{
                            $retd['pm']='minus';
                        }
                        $retd['amount']=$use_days;
                        $retd['wdate']=date("Y-m-d H:i:s",strtotime($r['inside_column1']));
                        $chkAleady=$this->loadHolidayHistory($retd);
                        if($chkAleady['idx']==''){  
                            $retd['edate']=date("Y-m-d H:i:s",strtotime($r['inside_column2']));
                            $this->setHolidayHistory($retd);
                        }
                        return true;
                    }else if($execute=='revert'){
                        $par['start_date']=$r['inside_column1'];
                        $par['end_date']=$r['inside_column2'];
                        $use_days=$this->calcAttandanceHolidays($par);
                        $retd['employee_idx']=$r['consent_id'];
                        $retd['reason']=$r['inside_column4']." （".$use_days."日間）";
                        $retd['reason_type']=$r['inside_column3'];
                        
                        // 🔄 반차 처리: 오전/오후 반차의 경우 0.5일 차감
                        if($retd['reason_type']=='11' || $retd['reason_type']=='12'){
                            $use_days -= 0.5;
                        }
                        
                        $master_holiday_type=$this->getHolidayTypeMaster();
                        foreach($master_holiday_type as $htm){
                            if($htm['holiday_type']=='unpaid'){
                                if($r['inside_column3']==$htm['holiday_code']){
                                    $use_days=0;
                                }
                            }
                        }
                        if($use_days==0){
                            $retd['pm']='zero';
                        }else{
                            $retd['pm']='minus';
                        }
                        $retd['amount']=$use_days;
                        $retd['wdate']=date("Y-m-d H:i:s",strtotime($r['inside_column1']));
                        $chkAleady=$this->loadHolidayHistory($retd);
                        if($chkAleady['idx']!=''){
                            $retd['edate']=date("Y-m-d H:i:s",strtotime($r['inside_column2']));
                            $this->removeHolidayHistory($retd,$chkAleady['idx']);
                        }
                    }
                break;
                case "03": //交通費
                    if($execute=='execute'){
                        $pexp = explode("|",$r['inside_column2']);
                        $qry = $this->sql->select("commute_expense")->where(array(
                            "employee_idx"=>$r['consent_id'],
                            "category"=>$r['inside_column1'],
                            "use_date"=>$pexp[4]
                        ));
                        $chk=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
                        $pdata = array(
                            "bill_type"=>"0",
                            "category"=>$pexp[0],
                            "from_location"=>$pexp[1],
                            "via_location"=>$pexp[2],
                            "to_location"=>$pexp[3],
                            "use_date"=>$pexp[4],
                            "month_range"=>$pexp[5],
                            "pass_start"=>$pexp[6],
                            "pass_end"=>$pexp[7],
                            "reason"=>$r['inside_column4'],
                            "price"=>$r['inside_column3'],
                            "reg_date"=>date("Y-m-d H:i:s")
                        );
                        if($chk['idx']!=''){
                            $qry = $this->sql->update("commute_expense")->set($pdata)->where(array(
                                "employee_idx"=>$r['consent_id'],
                                "category"=>$r['inside_column1'],
                                "use_date"=>$pexp[4]
                            ));
                        }else{
                            $pdata['employee_idx']=$r['consent_id'];
                            $qry = $this->sql->insert("commute_expense")->values($pdata);
                        }
                        $this->sql->prepareStatementForSqlObject($qry)->execute();
                    }else if($execute=='revert'){
                        $pexp = explode("|",$r['inside_column2']);
                        $qry = $this->sql->select("commute_expense")->where(array(
                            "employee_idx"=>$r['consent_id'],
                            "category"=>$pexp[0],
                            "use_date"=>$pexp[4]
                        ));
                        $chk=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
                        if($chk['idx']!=''){
                            $qry = $this->sql->delete("commute_expense")->where(array(
                                "employee_idx"=>$r['consent_id'],
                                "category"=>$pexp[0],
                                "use_date"=>$pexp[4]
                            ));
                            $this->sql->prepareStatementForSqlObject($qry)->execute();
                        }else{
                            $pdata['employee_idx']=$r['consent_id'];
                        }

                    }

                break;
            }



        }
    }



    public function loadHolidayHistory($retd){
        $qry=$this->sql->select("holiday_history")->where("employee_idx='".$retd['employee_idx']."' and left(wdate,10)='".date("Y-m-d",strtotime($retd['wdate']))."'");
        return $this->sql->prepareStatementForSqlObject($qry)->execute()->current();
    }

    public function setHolidayHistory($retd){
        $master_holiday_type=$this->getHolidayTypeMaster();
        $paid_type='paid';
        foreach($master_holiday_type as $htm){
            if($htm['holiday_type']=='unpaid'){
                if($htm['holiday_code']==$retd['reason_type']){
                    $paid_type='unpaid';
                }
            }
        }

        if($paid_type=='paid'){
            $qry=$this->sql->select("employee_info_app")->where("employee_idx='".$retd['employee_idx']."'");
            $ures=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            $hol_total=$ures['holidays']+$ures['holidays_prevyear'];

            //작년도 휴가가 1일이라도 남은 경우
            if($ures['holidays_prevyear']-$ures['holidays_prevyear_used']>0){
                //작년도 남은 휴가가 지금 사용할 휴가만큼 존재할 경우
                if($retd['amount']<=$ures['holidays_prevyear']-$ures['holidays_prevyear_used']){

                    // 남은 휴일을 작년도 사용한 휴가일에 합산
                    $addprevuses=$ures['holidays_prevyear_used']+floatval($retd['amount']);
                    $add_history=$ures['holidays_used_history']+floatval($retd['amount']);

                    $qry=$this->sql->update("employee_info_app")->set(array("holidays_prevyear_used"=>$addprevuses,"holidays_used_history"=>$add_history))->where("employee_idx='".$retd['employee_idx']."'");
                    $this->sql->prepareStatementForSqlObject($qry)->execute();
                    $hol_remain=$addprevuses;
                    $execute=true;

                //작년도 남은 휴가가 지금 사용할 휴가보다는 적은 경우.
                }else{
                    $addnowuses=$retd['amount']-($ures['holidays_prevyear']-$ures['holidays_prevyear_used']);
                    $add_history=$ures['holidays_used_history']+floatval($retd['amount']);

                    //작년도 사용한 휴가에는 max치를 입력하고,
                    //금년도 사용한 휴가에는 추가적으로 사용될 휴가일수를 넣어준다.
                    $qry=$this->sql->update("employee_info_app")->set(array("holidays_prevyear_used"=>$ures['holidays_prevyear'],"holidays_used"=>$addnowuses,"holidays_used_history"=>$add_history))->where("employee_idx='".$retd['employee_idx']."'");
                    $this->sql->prepareStatementForSqlObject($qry)->execute();
                    $hol_remain=$addnowuses+$ures['holidays_prevyear'];
                    $execute=true;
                }
            //작년도 휴가가 남지 않은 경우
            }else{
                //금년도 휴가일수가 금년도 사용한 휴가일수+이번에 사용할 휴가일수보다 큰 경우
                if($ures['holidays']-($ures['holidays_used']+$retd['amount'])>=0){
                    //금년도 사용한 휴가일수+이번에 사용할 휴가일수로 계산하고
                    $addnowuses=$ures['holidays_used']+$retd['amount'];
                    //업데이트 한다.
                    $add_history=$ures['holidays_used_history']+floatval($retd['amount']);
                    $qry=$this->sql->update("employee_info_app")->set(array("holidays_used"=>$addnowuses,"holidays_used_history"=>$add_history))->where("employee_idx='".$retd['employee_idx']."'");
                    $this->sql->prepareStatementForSqlObject($qry)->execute();
                    $hol_remain=$addnowuses+$ures['holidays_prevyear'];
                    $execute=true;
                }else{
                    $qry=$this->sql->insert("system_log")->values(array("log_level"=>2,"log_info"=>"登録された有休を適用できません。 employee_idx=".$retd['employee_idx']." target_date=".substr($retd['wdate'],0,10),"log_user"=>"SYSTEM","record_status"=>"0","record_update_date"=>date("YmdHis")));
                    $this->sql->prepareStatementForSqlObject($qry)->execute();
                }
            }
        }else if($paid_type=='unpaid'){
            $qry=$this->sql->select("project_history")->where("employee_idx='".$retd['employee_idx']."' and start_date<='".date("Ymd",strtotime($retd['wdate']))."' and end_date>='".date("Ymd",strtotime($retd['wdate']))."'");
            $pjn=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            $qry=$this->sql->insert("commute_holiday")->values(array(
                "employee_idx"=>$retd['employee_idx'],
                "project_no"=>$pjn['project_no'],
                "start_date"=>date("Ymd",strtotime($retd['wdate'])),
                "end_date"=>date("Ymd",strtotime($retd['edate'])),
                "holiday_type"=>$retd['reason_type'],
                "reason"=>$retd['reason'],
                "reserved"=>$retd['reserved'],
            ));
            $this->sql->prepareStatementForSqlObject($qry)->execute();

            unset($retd['edate']);
            $qry=$this->sql->insert("holiday_history")->values($retd);
            return $this->sql->prepareStatementForSqlObject($qry)->execute();
        }else{
            $execute=false;
        }
        if($execute==true){
            $qry=$this->sql->select("project_history")->where("employee_idx='".$retd['employee_idx']."' and start_date<='".date("Ymd",strtotime($retd['wdate']))."' and end_date>='".date("Ymd",strtotime($retd['wdate']))."'");
            $pjn=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            $qry=$this->sql->insert("commute_holiday")->values(array(
                "employee_idx"=>$retd['employee_idx'],
                "project_no"=>$pjn['project_no'],
                "start_date"=>date("Ymd",strtotime($retd['wdate'])),
                "end_date"=>date("Ymd",strtotime($retd['edate'])),
                "holiday_type"=>$retd['reason_type'],
                "reason"=>$retd['reason']
            ));
            $this->sql->prepareStatementForSqlObject($qry)->execute();

            $retd['holiday_used']=$hol_remain;
            $retd['holiday_total']=$hol_total;
            unset($retd['edate']);
            $qry=$this->sql->insert("holiday_history")->values($retd);
            return $this->sql->prepareStatementForSqlObject($qry)->execute();
        }else{
            return false;
        }
    }

    public function removeHolidayHistory($retd,$idx){
        $qry=$this->sql->select("holiday_history")->where("idx='".$idx."'");
        $data=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        if($data['pm']=='minus'){
            $qry=$this->sql->select("employee_info_app")->where("employee_idx='".$retd['employee_idx']."'");
            $ures=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            /*
            작년도 3 / 12
            올해것 0 / 12
            이번것 취소할 것 : 4

            올해사용갯수-이번취소건>=0
            올해사용갯수에서 이번취소건을 뺌.

            올해사용갯수-이번취소건<0
            올해사용갯수에서 이번취소건을 빼고 남은것을 작년사용갯수에서 뺌.
            */
            if($ures['holidays_used']-$retd['amount']>=0){
                $remain=$ures['holidays_used']-$retd['amount'];
                $ret_year=$retd['amount'];
                $sub_history=$ures['holidays_used_history']-$retd['amount'];
                $qry=$this->sql->update("employee_info_app")->set(array("holidays_used"=>$ures['holidays_used']-$retd['amount'],"holidays_used_history"=>$sub_history))->where("employee_idx='".$retd['employee_idx']."'");
                $this->sql->prepareStatementForSqlObject($qry)->execute();
            }else{
                $remain=abs($ures['holidays_used']-$retd['amount']);
                $prev_remain=$ures['holidays_prevyear_used']-$remain;
                $ret_year=$retd['amount'];
                $sub_history=$ures['holidays_used_history']-$retd['amount'];
                $qry=$this->sql->update("employee_info_app")->set(array("holidays_used"=>0,"holidays_prevyear_used"=>$prev_remain,"holidays_used_history"=>$sub_history))->where("employee_idx='".$retd['employee_idx']."'");
                $this->sql->prepareStatementForSqlObject($qry)->execute();
            }
        }else{
        }
        $qry=$this->sql->select("employee_info_app")->where("employee_idx='".$retd['employee_idx']."'");
        $ures=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        $qry=$this->sql->insert("holiday_history")->values(array("employee_idx"=>$retd['employee_idx'],"reason"=>"「取り消し」".$retd['reason'],"reason_type"=>$retd['reason_type'],"pm"=>"plus","amount"=>$ret_year,"wdate"=>date("Y-m-d H:i:s"),"holiday_used"=>$ures['holidays_used']+$ures['holidays_prevyear_used'],"holiday_total"=>$ures['holidays']+$ures['holidays_prevyear']));
        return $this->sql->prepareStatementForSqlObject($qry)->execute();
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
    public function getHolidayAll($dates){
        $qry=$this->sql->select("master_holiday")->where("left(holiday_date,7)='".$dates."'");
        $res=$this->sql->prepareStatementForSqlObject($qry)->execute();
        $rr=[];
        foreach($res as $r){
            $rr[]=$r;
        }
        return $rr;
    }
    public function getHolidayTypeMaster(){
        $qry=$this->sql->select("master_holiday_type")->order("holiday_code asc");
        $res=$this->sql->prepareStatementForSqlObject($qry)->execute();
        $rr=[];
        foreach($res as $r){
            $r['max_date']=(int) $r['max_date'];
            if($r['max_date']==0){ unset($r['max_date']); }
            $rr[]=$r;
        }
        return $rr;
    }



    public function getConsentlist($q){
        $qry=$this->sql->select("consent_info")->columns([
                'consent_idx',
                'consent_type',
                'consent_status',
                'consent_id',
                'mid_consent_id',
                'last_consent_id',
                'consent_date',
                'record_status',
                'record_update_date',
                'inside_column1',
                'inside_column2',
                'inside_column3',
                'inside_column4',
                'pushstatus_consent',
                'pushstatus_mid',
                'pushstatus_last'
            ]);
        $qry->join(array("ei0"=>"employee_info_1"),"consent_info.consent_id=ei0.employee_idx",array("consent_name"=>new Expression("concat(ei0.employee_name_kanji_1,' ',ei0.employee_name_kanji_2)")),"LEFT");
        $qry->join(array("ei1"=>"employee_info_1"),"consent_info.mid_consent_id=ei1.employee_idx",array("middle_consent_name"=>new Expression("concat(ei1.employee_name_kanji_1,' ',ei1.employee_name_kanji_2)")),"LEFT");
        $qry->join(array("fi1"=>"employee_info_1"),"consent_info.last_consent_id=fi1.employee_idx",array("final_consent_name"=>new Expression("concat(fi1.employee_name_kanji_1,' ',fi1.employee_name_kanji_2)")),"LEFT");

        if($q['consent_type']!=''){
            $qry->where(array("consent_type"=>$q['consent_type']));
        }else{
            $qry->where(array("consent_type!='03'","consent_type!='02'"));

        }

        // ONLY START
        if($q['type']=='' && $q['sort']=='' && $q['keyword']==''){
            $qry->where->greaterThan("consent_info.consent_date",date("YmdHis",time()-60*60*24*30*365));
        }

        // ログレベル(1：INFO, 2：WARNING, 3：ERROR, 4：NOTICE)
        if($q['type']!='' && is_numeric($q['type'])){
            if($q['type']<=5){
                $qry->where->equalTo("consent_info.consent_status",$q['type']);
            }
            switch($q['type']){
                case "6": $qry->where("(consent_type='01' or consent_type='11')");break;
                case "7": $qry->where("consent_type='02'");break;
                case "8": $qry->where("consent_type='03'");break;
                case "9": $qry->where("consent_type='04'");break;
            }
        }


        // Sort
        if($q['sort']=='' || $q['sort']=='newest'){
            $q['sort']='consent_info.consent_idx desc';
        }else{
            $q['sort']='consent_info.consent_idx asc';
        }
        $qry->order($q['sort']);

        // Keyword matching
        // 漢字名　・　カナ名　・　ログ内容
        if($q['keyword']!=''){
            $qry->where
                ->like(new Expression('concat(ei0.employee_name_kanji_1,ei0.employee_name_kanji_2)'),'%'.$q['keyword'].'%')
                ->or
                ->like(new Expression('concat(ei0.employee_name_kana_1,ei0.employee_name_kana_2)'),'%'.$q['keyword'].'%')
                ->or
                ->like(new Expression('concat(ei1.employee_name_kanji_1,ei1.employee_name_kanji_2)'),'%'.$q['keyword'].'%')
                ->or
                ->like(new Expression('concat(ei1.employee_name_kana_1,ei1.employee_name_kana_2)'),'%'.$q['keyword'].'%')
                ->or
                ->like(new Expression('concat(fi1.employee_name_kanji_1,fi1.employee_name_kanji_2)'),'%'.$q['keyword'].'%')
                ->or
                ->like(new Expression('concat(fi1.employee_name_kana_1,fi1.employee_name_kana_2)'),'%'.$q['keyword'].'%');
        }
        // paginator
        $paginatorAdapter = new DbSelect($qry,$this->adapter);

        $return = new Paginator($paginatorAdapter);
        return $return;

    }

    public function getConsentinfo($consent_idx){
        $qry=$this->sql->select("consent_info")->where("consent_idx='".$consent_idx."'");
        $data=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();

        // get consenter name
        $qry=$this->sql->select("employee_info_1")->columns(array("position_code"=>"position_code","depart_code"=>"depart_code","consent_name"=>new Expression("concat(employee_name_kanji_1,' ',employee_name_kanji_2)")))->where("employee_idx='".$data['consent_id']."'");
        $res=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        $data['consent_name']=$res['consent_name'];
        if($res['consent_name']==''){
            $data['consent_name']=$data['consent_id'];
        }

        // get consenter depart
        if($res['depart_code']!=''){
            $code_f=substr($res['depart_code'],0,3);
            $code_s=substr($res['depart_code'],3,3);
            $code_t=substr($res['depart_code'],6,3);

            $qry=$this->sql->select("master_depart")->where("depart_first_code='".$code_f."' and depart_second_code='".$code_s."' and depart_third_code='".$code_t."'");
            $cres=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            $data['depart_name']=$cres['depart_name'];
        }

        // get consenter position
        if($res['position_code']!=''){
            $qry=$this->sql->select("master_position")->where("position_code='".$res['position_code']."'");
            $cres=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            $data['position_name']=$cres['position_name'];
        }


        $qry=$this->sql->select("employee_info_1")->columns(array("company_mail"=>"company_mail","mid_consent_name"=>new Expression("concat(employee_name_kanji_1,' ',employee_name_kanji_2)")))->where("employee_idx='".$data['mid_consent_id']."'");
        $res=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        $data['mid_consenter']=$res['mid_consent_name'];
        $data['mid_consenter_email']=$res['company_mail'];

        $qry=$this->sql->select("employee_info_1")->columns(array("company_mail"=>"company_mail","last_consent_name"=>new Expression("concat(employee_name_kanji_1,' ',employee_name_kanji_2)")))->where("employee_idx='".$data['last_consent_id']."'");
        $res=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        $data['last_consenter']=$res['last_consent_name'];
        $data['last_consenter_email']=$res['company_mail'];


        $qry=$this->sql->select("consent_history")->where("consent_idx='".$consent_idx."'")->order("consent_history_no desc");
        $qry->join("employee_info_1","consent_history.consent_id=employee_info_1.employee_idx",array("consenter_name"=>new Expression("concat(employee_name_kanji_1,' ',employee_name_kanji_2)")),"LEFT");
        $historydata=$this->sql->prepareStatementForSqlObject($qry)->execute();
        $hh=[];
        foreach($historydata as $h){
            $hh[]=$h;
        }
        $data['history']=$hh;

        return $data;
    }


    public function registerConsentInfo($p){
    $qry=$this->sql->select("employee_info_1");
    if(strstr($p['consent_id'],'@')){
        $qry->where("company_mail='".$p['consent_id']."'");
    }else{
        $qry->where("employee_idx='".$p['consent_id']."'");
    }
    $qry->join("employee_info_app","employee_info_1.employee_idx=employee_info_app.employee_idx",array("token"=>"token"),"LEFT");
    $ures=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
    $consenter_idx=$ures['employee_idx'];
    
    if($p['consent_idx']==''){
        $mid_consenter_exists=false;
        
        // consent_type이 02가 아닐 때만 중간승인자 체크
        if($p['consent_type'] != '02') {
            for($i=1;$i<=5;$i++){
                if($ures['mid_consent_id_'.$i]!=''){
                    $mid_consenter_exists=true;
                }
            }
        }

        if($mid_consenter_exists==false){
            $p['consent_status']='2';
        }else{
            $p['consent_status']='1';
        }

        $data=array(
            "consent_type"=>$p['consent_type'],
            "consent_status"=>$p['consent_status'],
            "consent_id"=>$consenter_idx,
            "mid_consent_id"=>$p['mid_consent_id'],
            "consent_date"=>date("YmdHis"),
            "record_status"=>"0",
            "record_update_date"=>date("YmdHis"),
            "inside_column1"=>$p['inside_column1'],
            "inside_column2"=>$p['inside_column2'],
            "inside_column3"=>$p['inside_column3'],
            "inside_column4"=>$p['inside_column4'],
            "inside_column5"=>$p['inside_column5'],
        );

        if($p['consent_type']=='05'){
            $qry=$this->sql->select("employee_info_2");
            $qry->where("employee_idx='".$ures['employee_idx']."'");
            $ures2=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();


            $qry3=$this->sql->select("employee_info_3");
            $qry3->where("employee_idx='".$ures['employee_idx']."'");
            $ures3=$this->sql->prepareStatementForSqlObject($qry3)->execute()->current();


            $qry4=$this->sql->select("employee_info_4");
            $qry4->where("employee_idx='".$ures['employee_idx']."'");
            $ures4=$this->sql->prepareStatementForSqlObject($qry4)->execute()->current();

            $data['inside_column4']=
                $ures['employee_name_kanji_1'].":A:A:".
                $ures['employee_name_kanji_2'].":A:A:".
                $ures['employee_name_kana_1'].":A:A:".
                $ures['employee_name_kana_2'].":A:A:".
                $ures['employee_name_eng_1'].":A:A:".
                $ures['employee_name_eng_2'].":A:A:".
                $ures2['gender'].":A:A:".$ures2['birthday'].":A:A:".
                $ures2['tel_1']."-".$ures2['tel_2']."-".$ures2['tel_3'].":A:A:".
                $ures2['postal_code'].":A:A:".
                $ures2['address_1'].":A:A:".$ures2['address_2'].":A:A:".
                $ures2['near_station'].":A:A:".$ures2['married'].":A:A:".
                $p['inside_column4'].":A:A:".
                $ures3['my_number'].":A:A:".
                $ures4['nationality'].":A:A:".$ures4['resident_card'].":A:A:".
                $ures4['resident_card_expire'].":A:A:".
                $ures4['resident_card_name_1'].":A:A:".$ures4['resident_card_name_2'].":A:A:".
                $ures4['permanent_residency'].":A:A:".$ures4['passport'].":A:A:";
                $imageKeys = ['resident_front', 'resident_back', 'passport', 'mynumber_front', 'mynumber_back','member_face'];
                foreach ($imageKeys as $key) {
                    $dir = $_SERVER['DOCUMENT_ROOT'] . '/' . $key;
                    $original = $dir . '/' . $ures['employee_idx'];
                    $backup = $original . '_old';

                    if (@is_file($original)) {
                        @copy($original, $backup);
                    }
                }

        }
        if($p['last_consent_id']!=''){
            $data['last_consent_id']=$p['last_consent_id'];
        }
        if($p['mid_consent_id']==''){
            unset($data['mid_consent_id']);
        }
        $qry=$this->sql->insert("consent_info")->values($data);
        $this->sql->prepareStatementForSqlObject($qry)->execute();
        $consent_idx=$this->adapter->getDriver()->getLastGeneratedValue();

        $qry=$this->sql->insert("consent_history")->values(array("consent_idx"=>$consent_idx,"consent_action"=>$p['consent_status'],"consent_id"=>$consenter_idx,"consent_comment"=>$p['inside_column4'],"record_status"=>"0","record_update_date"=>date("YmdHis")));
        $this->sql->prepareStatementForSqlObject($qry)->execute();

        /* 월별 근태 테이블 승인 기록 업데이트 */
        if($p['consent_type']=='01'){
            if($mid_consenter_exists==false){
                $con_status='mid_complete';
            }else{
                $con_status='registered';
            }

            $qry=$this->sql->update("commute_work_record_monthly")->set(array("consent_status"=>$con_status))->where("employee_idx='".$consenter_idx."' and reg_date='".$p['inside_column1']."'");
            $this->sql->prepareStatementForSqlObject($qry)->execute();
        }


        $qry=$this->sql->select("consent_info")->where("consent_idx='".$consent_idx."'");
        $ret_data=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();

    }else{
        if($p['cancel_yn']=='y'){
            $data=array(
                "consent_status"=>'5',
                "record_update_date"=>date("YmdHis"),
                "inside_column1"=>$p['inside_column1'],
                "inside_column2"=>$p['inside_column2'],
                "inside_column3"=>$p['inside_column3'],
                "inside_column4"=>$p['inside_column4'],
            );
    $qry=$this->sql->update("consent_info")->set($data)->where("consent_idx='".$p['consent_idx']."'");
            $this->sql->prepareStatementForSqlObject($qry)->execute();
            $consent_idx=$p['consent_idx'];

            $qry=$this->sql->insert("consent_history")->values(array("consent_idx"=>$p['consent_idx'],"consent_action"=>'5',"consent_id"=>$consenter_idx,"consent_comment"=>$p['inside_column4'],"record_update_date"=>date("YmdHis")));
            $this->sql->prepareStatementForSqlObject($qry)->execute();

            /* 월별 근태 테이블 승인 기록 업데이트 */
            if($p['consent_type']=='01'){
                $qry=$this->sql->update("commute_work_record_monthly")->set(array("consent_status"=>"self_canceled"))->where("employee_idx='".$consenter_idx."' and reg_date='".$p['inside_column1']."'");
                $this->sql->prepareStatementForSqlObject($qry)->execute();
            }

        }else{
            $mid_consenter_exists=false;
            
            // consent_type이 02가 아닐 때만 중간승인자 체크
            if($p['consent_type'] != '02') {
                for($i=1;$i<=5;$i++){
                    if($ures['mid_consent_id_'.$i]!=''){
                        $mid_consenter_exists=true;
                    }
                }
            }

            if($mid_consenter_exists==false){
                $p['consent_status']='2';
            }else{
                $p['consent_status']='1';
            }


            $data=array(
                "consent_status"=>$p['consent_status'],
                "record_update_date"=>date("YmdHis"),
                "inside_column1"=>$p['inside_column1'],
                "inside_column2"=>$p['inside_column2'],
                "inside_column3"=>$p['inside_column3'],
                "inside_column4"=>$p['inside_column4'],
                "inside_column5"=>$p['inside_column5'],
            );

            if($p['mid_consent_id']!=''){
                $data['mid_consent_id']=$p['mid_consent_id'];
            }
            if($p['mid_consent_id']==''){
                unset($data['mid_consent_id']);
            }
            if($p['last_consent_id']!=''){
                $data['last_consent_id']=$p['last_consent_id'];
            }
            if($p['last_consent_id']==''){
                unset($data['last_consent_id']);
            }

            $qry=$this->sql->update("consent_info")->set($data)->where("consent_idx='".$p['consent_idx']."'");
            $this->sql->prepareStatementForSqlObject($qry)->execute();
            $consent_idx=$p['consent_idx'];

            $qry=$this->sql->insert("consent_history")->values(array("consent_idx"=>$p['consent_idx'],"consent_action"=>'6',"consent_id"=>$consenter_idx,"consent_comment"=>$p['inside_column4'],"record_update_date"=>date("YmdHis")));
            $this->sql->prepareStatementForSqlObject($qry)->execute();

            $qry=$this->sql->insert("consent_history")->values(array("consent_idx"=>$p['consent_idx'],"consent_action"=>$p['consent_status'],"consent_id"=>$consenter_idx,"consent_comment"=>$p['inside_column4'],"record_update_date"=>date("YmdHis")));
            $this->sql->prepareStatementForSqlObject($qry)->execute();

            /* 월별 근태 테이블 승인 기록 업데이트 */
            if($p['consent_type']=='01'){
                $qry=$this->sql->update("commute_work_record_monthly")->set(array("consent_status"=>"re_registered"))->where("employee_idx='".$consenter_idx."' and reg_date='".$p['inside_column1']."'");
                $this->sql->prepareStatementForSqlObject($qry)->execute();
            }

        }

        $qry=$this->sql->select("consent_info")->where("consent_idx='".$p['consent_idx']."'");
        $ret_data=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();

        if($p['cancel_yn']=='n'){
            $ret_data['consent_status']='6';
        }

    }


    $qry=$this->sql->select("employee_info_1")->where("employee_info_1.employee_idx='".$ret_data['mid_consent_id']."'");
    $qry->join("employee_info_app","employee_info_1.employee_idx=employee_info_app.employee_idx",array("token"=>"token"),"LEFT");
    $cinfo=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
    $ret['mid_consenter']['token']=$cinfo['token'];
    $ret['mid_consenter']['consenter']=$ures['employee_name_kanji_1']." ".$ures['employee_name_kanji_2'];
    $ret['mid_consenter']['company_mail']=$cinfo['company_mail'];

    if($ret_data['last_consent_id']!=''){
        $qry=$this->sql->select("employee_info_1")->where("employee_info_1.employee_idx='".$ret_data['last_consent_id']."'");
        $qry->join("employee_info_app","employee_info_1.employee_idx=employee_info_app.employee_idx",array("token"=>"token"),"LEFT");
        $cinfo=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        $ret['last_consenter']['token']=$cinfo['token'];
        $ret['last_consenter']['consenter']=$ures['employee_name_kanji_1']." ".$ures['employee_name_kanji_2'];
        $ret['last_consenter']['company_mail']=$cinfo['company_mail'];
    }
    
    if($p['consent_type'] != '02'){
        unset($ret_data['inside_column5']);
    }
    $ret['data']=$ret_data;

    return $ret;
}

























































    public function getImageInfo($img_no){
        $qry=$this->sql->select("image_hosting_server")
                  ->where("idx='".$img_no."'");
        return $this->sql->prepareStatementForSqlObject($qry)->execute()->current();
    }



    public function savePaymentHistoryLog($idx){
        $qry=$this->sql->select("user_payment")->where("idx='".$idx."'");
        $data=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        $sq=array(
            "pidx"=>$data['idx'],
            "user_idx"=>$data['user_idx'],
            "item_code"=>$data['item_code'],
            "item_type"=>$data['item_type'],
            "product_code"=>$data['product_code'],
            "user_type"=>$data['user_type'],
            "shoukai"=>$data['shoukai'],
            "payment_success"=>$data['payment_success'],
            "bill_type"=>$data['bill_type'],
            "pay_times"=>$data['pay_times'],
            "pay_date"=>time(),
            "start_date"=>$data['start_date'],
            "end_date"=>$data['end_date'],
            "price"=>$data['price'],
            "orderID"=>$data['orderID'],
            "family_plan"=>$data['family_plan'],
            "memo"=>$data['memo'],
        );
        $qry=$this->sql->insert("user_payment_history")->values($sq);
        $this->sql->prepareStatementForSqlObject($qry)->execute();
    }



    public function getServerStatus(){
        $r=shell_exec("df -h");
        $r=str_replace("Mounted on","Mounted_on",$r);
        $r=str_replace("ap ","ap",$r);
        $r2=explode("\n",$r);
        for($i=0;$i<sizeof($r2);$i++){
            $rxx='';
            if($r2[$i]!=''){
                $rxx=explode(" ",$r2[$i]);
                $k=0;
                for($j=0;$j<sizeof($rxx);$j++){
                    if($rxx[$j]!=''){
                        $rx2[$k]=$rxx[$j];
                        $k++;
                    }
                }
                $newA[]=$rx2;
            }
        }
        for($i=0;$i<sizeof($newA[0]);$i++){
            switch($newA[0][$i]){
                case "Filesystem":$Filesystem=$i;break;
                case "Size":$Size=$i;break;
                case "Used":$Used=$i;break;
                case "Avail":$Avail=$i;break;
                case "Capacity":$Capacity=$i;break;
                case "Use%":$Capacity=$i;break;
            }
        }
        $j=0;
        for($i=1;$i<sizeof($newA);$i++){
            if(strstr($newA[$i][$Size],'G')){
                $newB[$j]['Filesystem']=$newA[$i][$Filesystem];
                $newB[$j]['Size']=$newA[$i][$Size];
                $newB[$j]['Used']=$newA[$i][$Used];
                $newB[$j]['Avail']=$newA[$i][$Avail];
                $newB[$j]['Capacity']=$newA[$i][$Capacity];
                $j++;
            }
        }

        $ret['total_hdd']=$newB;

        $config=\Common\Controller\IndexController::getConfig();
        $dbArr=$config['db'];
        if($dbArr['host']!=''){
            $db=@mysql_connect($dbArr['host'],$dbArr['username'],$dbArr['password']);
            @mysql_select_db((!$dbArr['dbname'])?$dbArr['database']:$dbArr['dbname']);
            $qry=@mysql_query("show tables");
            $res=@mysql_num_rows($qry);
            if($res>1){
                $ret['db_chk']='yes';
            }else{
                $ret['db_chk']='no';
            }
        }else{
            $ret['db_chk']='';
        }
        return $ret;

    }


    public function getConfigs(){
        if(isset($_SERVER['DOCUMENT_ROOT']) && $_SERVER['DOCUMENT_ROOT']!=''){
                $droot = $_SERVER['DOCUMENT_ROOT'];
        }else{
                $droot = "abc";
        }
        if(is_file($droot.'/../config/autoload/local.php')){
            $config = require $droot.'/../config/autoload/global.php';
        }else{
                $config = require $droot.'/../config/autoload/global.php';
        }
        return $config;
}
}