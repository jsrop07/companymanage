<?php
namespace Benefits\Model;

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


class BenefitsTable {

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

    public function setPointRecord($p){
        $pwd=hash('sha256',$p['password'].'%gNgS!!%');
        $p['user_id']=str_replace("%40","@",$p['user_id']);

        $qry=$this->sql->select("employee_info_1")->where("company_mail='".urldecode($p['user_id'])."'");
        $qry->join("employee_info_app","employee_info_1.employee_idx=employee_info_app.employee_idx",array(),"INNER");
        $qry->where("(employee_info_app.password='".$pwd."'or employee_info_app.password='".$p['password']."')");

        $res=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        if($res){
            $ret['status']='OK';


            /* 2024/04については先支給したことで、処理しない*/
            if(date("Y-m",strtotime($p['wdate']))=='2024-04'){
                if(
                    strstr($p['point_title'],"勤怠入力") || 
                    strstr($p['point_title'],"出勤") || 
                    strstr($p['point_title'],"退勤")
                ){
                    $ret=false;
                    $ret['status']='OK';
                    return $ret;
                }
            }

            if($res['employee_type']!='1' || $res['work_status']!='0' || $res['record_status']!='0'){
                $ret=false;
                $ret['status']='FAIL';
                $ret['errorcode']="NOT_NORMAL_EMPLOYEER";
                return $ret;
            }


            $qry=$this->sql->select("employee_point_history")
                ->where(array(
                    "employee_idx"=>$res['employee_idx'],
                    "point_title"=>$p['point_title'],
                    "point_type"=>$p['point_type'],
                    "point_amount"=>$p['point_amount'],
                    "wdate"=>date("Y-m-d",strtotime($p['wdate']))
                ));
            $chk = $this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            if($chk['idx']==''){
                $qry=$this->sql->insert("employee_point_history")->values(array(
                    "employee_idx"=>$res['employee_idx'],
                    "point_title"=>$p['point_title'],
                    "point_type"=>$p['point_type'],
                    "point_amount"=>$p['point_amount'],
                    "wdate"=>date("Y-m-d",strtotime($p['wdate']))
                ));
                $this->sql->prepareStatementForSqlObject($qry)->execute();
                $qry=$this->sql->select("employee_point")->where(array(
                    "employee_idx"=>$res['employee_idx'],
                ));
                $chk_point = $this->sql->prepareStatementForSqlObject($qry)->execute()->current();
                if($chk_point['idx']!=''){
                    if($p['point_type']=='save'){
                        $qry=$this->sql->update("employee_point")->set(array(
                            "point_total" => new Expression("point_total+".$p['point_amount']),
                            "point_remain"=> new Expression("point_remain+".$p['point_amount']),
                            "updatedate"=>date("Y-m-d H:i:s"),
                        ))->where(array(
                            "employee_idx"=>$res['employee_idx'],
                        ));
                        $this->sql->prepareStatementForSqlObject($qry)->execute();
                    }else{
                        $qry=$this->sql->update("employee_point")->set(array(
                            "point_total" => new Expression("point_remain-".$p['point_amount']),
                            "point_use"=> new Expression("point_use+".$p['point_amount']),
                            "updatedate"=>date("Y-m-d H:i:s"),
                        ))->where(array(
                            "employee_idx"=>$res['employee_idx'],
                        ));
                        $this->sql->prepareStatementForSqlObject($qry)->execute();
                    }
                }else{
                    $qry=$this->sql->insert("employee_point")->values(array(
                        "point_total" => $p['point_amount'],
                        "point_remain"=> $p['point_amount'],
                        "point_use" => "0",
                        "employee_idx"=>$res['employee_idx'],
                        "updatedate"=>date("Y-m-d H:i:s"),
                    ));
                    $this->sql->prepareStatementForSqlObject($qry)->execute();
                }
            }else{
                $ret=false;
                $ret['status']='FAIL';
                $ret['errorcode']="ALEADY_SAVED";
            }
        }else{
            $ret=false;
            $ret['status']='FAIL';
            $ret['errorcode']="AUTHENTICATION_ERROR";

        }
        return $ret;
    }

    public function getPointTotal($p){
        $pwd=hash('sha256',$p['password'].'%gNgS!!%');
        $p['user_id']=str_replace("%40","@",$p['user_id']);

        $qry=$this->sql->select("employee_info_1")->where("company_mail='".urldecode($p['user_id'])."'");
        $qry->join("employee_info_app","employee_info_1.employee_idx=employee_info_app.employee_idx",array(),"INNER");
        $qry->where("(employee_info_app.password='".$pwd."'or employee_info_app.password='".$p['password']."')");

        $res=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        if($res){
            $ret['status']='OK';

            $qry=$this->sql->select("employee_point")
                ->where(array(
                    "employee_idx"=>$res['employee_idx'],
                ));
            $chk = $this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            if($chk['idx']==''){
                $qry=$this->sql->insert("employee_point")->values(array(
                    "point_total" => "0",
                    "point_remain"=> "0",
                    "point_use" => "0",
                    "employee_idx"=>$res['employee_idx'],
                    "updatedate"=>date("Y-m-d H:i:s"),
                ));
                $this->sql->prepareStatementForSqlObject($qry)->execute();
                $qry=$this->sql->select("employee_point")
                    ->where(array(
                        "employee_idx"=>$res['employee_idx'],
                    ));
                $chk = $this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            }
            $ret['data']=$chk;
        }else{
            $ret=false;
            $ret['status']='FAIL';
            $ret['errorcode']="AUTHENTICATION_ERROR";

        }
        return $ret;
    }

    public function getPointHistory($p){
        $pwd=hash('sha256',$p['password'].'%gNgS!!%');
        $p['user_id']=str_replace("%40","@",$p['user_id']);

        $qry=$this->sql->select("employee_info_1")->where("company_mail='".urldecode($p['user_id'])."'");
        $qry->join("employee_info_app","employee_info_1.employee_idx=employee_info_app.employee_idx",array(),"INNER");
        $qry->where("(employee_info_app.password='".$pwd."'or employee_info_app.password='".$p['password']."')");

        $res=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        if($res){
            $ret['status']='OK';

            $qry=$this->sql->select("employee_point_history")
                ->where(array(
                    "employee_idx"=>$res['employee_idx'],
                ))->order("wdate asc");
            if($p['updatedate']!=''){
                $qry->where("wdate>='".date("Y-m-d",strtotime($p['updatedate']))."'");
            }
            $chk = $this->sql->prepareStatementForSqlObject($qry)->execute();
            $cc = [];
            foreach($chk as $c){
                $cc[] = $c;
            }
            $ret['data']=$cc;
        }else{
            $ret=false;
            $ret['status']='FAIL';
            $ret['errorcode']="AUTHENTICATION_ERROR";

        }
        return $ret;
    }



    public function getReceiptList($par){
        $qry=$this->sql->select("receipt_data")->columns(array(
            "idx"=>"idx",
            "employee_idx"=>"employee_idx",
            "photourl"=>"photourl",
            "amount"=>"amount",
            "wdate"=>"wdate",
            "kubun"=>"kubun",
            "comment"=>"comment",
            "paid_status"=>"paid_status",
            "paid_date"=>"paid_date",
            "paid_comment"=>"paid_comment",
            "histories"=>new Expression("(select count(*) from receipt_data_log where idx=receipt_data.idx and paid_status in(3,4))")
        ));
        $qry->join("employee_info_1","employee_info_1.employee_idx=receipt_data.employee_idx",array("employeename"=>new Expression("concat(employee_name_kanji_1,' ',employee_name_kanji_2)")),"left");
        $qry->where("del_flg='n'");
        if($par['employee_idx']!=''){
            $qry->where("receipt_data.employee_idx='".$par['employee_idx']."'");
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
            case "all": $qry->where("paid_status in(1,2,3,4)"); break;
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

    public function getReceipt($par){
        $qry=$this->sql->select("receipt_data");
        $qry->join("employee_info_1","employee_info_1.employee_idx=receipt_data.employee_idx",array("employeename"=>new Expression("concat(employee_name_kanji_1,' ',employee_name_kanji_2)")),"left");
        $qry->where("receipt_data.idx='".$par."'");
        $res=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();


        return $res;
    }







    public function getCommuteList($par){
        $qry=$this->sql->select("commute_expense");
        $qry->join("employee_info_1","employee_info_1.employee_idx=commute_expense.employee_idx",array("employee_name"=>new Expression("concat(employee_name_kanji_1,' ',employee_name_kanji_2)"),"sortname" => new Expression("concat(employee_name_kana_1, employee_name_kana_2)"),"employee_no"),"left");
        if($par['start_date']!=''){
            $sm=substr($par['start_date'],0,2);
            $sd=substr($par['start_date'],-2,2);
            $em=substr($par['end_date'],0,2);
            $ed=substr($par['end_date'],-2,2);
            $sy=substr($par['dates'],0,4);
            $qry->where("((use_date>='".$sy.$sm.$sd."' and use_date<='".$sy.$em.$ed."'))");
        }
        $res=$this->sql->prepareStatementForSqlObject($qry)->execute();
        $rr=[];
        $rer=[];
        foreach($res as $r){
            $rer[$r['employee_idx']]['employee_idx']=$r['employee_idx'];
            
            if(isset($r['employee_no'])){
                $rer[$r['employee_idx']]['employee_no']=$r['employee_no'];
            }

            if($r['employee_name']!=''){
                $rer[$r['employee_idx']]['employee_name']=$r['employee_name'];
            }
            if($r['sortname']!=''){
                $rer[$r['employee_idx']]['sortname']=$r['sortname'];
            }
            if($r['bill_type']=='0'){

                $rer[$r['employee_idx']]['ticket_price']+=$r['price'];
                $rer[$r['employee_idx']]['from_station']=$r['from_location'];
                $rer[$r['employee_idx']]['to_station']=$r['to_location'];
                $rer[$r['employee_idx']]['category']=$r['category'];

            }else{
                $rer[$r['employee_idx']]['other_price']+=$r['price'];

            }
        }


        $rre=[];
        foreach($rer as $r){
            $r['total_price']=$r['ticket_price']+$r['other_price'];
            $rre[]=$r;
        }
        $ar=$rre;

        if($par['sort']=='name_asc'){
            $ar=$this->sortArrayByKey($ar,'sortname',SORT_ASC);

        }else if($par['sort']=='name_desc'){
            $ar=$this->sortArrayByKey($ar,'sortname',SORT_DESC);
        }else if($par['sort']=='price_asc'){
            $ar=$this->sortArrayByKey($ar,'total_price',SORT_ASC);
        }else if($par['sort']=='price_desc'){
            $ar=$this->sortArrayByKey($ar,'total_price',SORT_DESC);
        }


        $rer=$ar;


        return $rer;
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



    public function getCommuteInfo($par){
        $qry=$this->sql->select("commute_expense");
        $qry->join("employee_info_1","employee_info_1.employee_idx=commute_expense.employee_idx",array("employee_name"=>new Expression("concat(employee_name_kanji_1,' ',employee_name_kanji_2)")),"left");
        $qry->where("commute_expense.employee_idx='".$par['employee_idx']."'");
        if($par['start_date']!=''){
            $sm=substr($par['start_date'],0,2);
            $sd=substr($par['start_date'],-2,2);
            $em=substr($par['end_date'],0,2);
            $ed=substr($par['end_date'],-2,2);
            $sy=substr($par['dates'],0,4);
            $qry->where("((use_date>='".$sy.$sm.$sd."' and use_date<='".$sy.$em.$ed."'))");
        }
        $qry->order("use_date DESC");

        $res=$this->sql->prepareStatementForSqlObject($qry)->execute();
        $rr=[];
        $rers=[];
        foreach($res as $r){
            if($r['employee_name']!=''){
                $rer['employee_name']=$r['employee_name'];
            }
            $rer['types']='other';
            if($r['category']!=''){
                $rer['category']=$r['category'];
            }
            if($r['from_location']!=''){
                $rer['from_station']=$r['from_location'];
            }
            if($r['to_location']!=''){
                $rer['to_station']=$r['to_location'];
            }
            if($r['use_date']!=''){
                $rer['start_date']=$r['use_date'];
            }
            if($r['reason']!=''){
                $rer['reason']=$r['reason'];
            }
            if($r['img_url']!=''){
                $rer['img_url']=$r['img_url'];
            }
            if($r['price']!=''){
                $rer['price']=$r['price'];
            }
            $rer['bill_type']=0;
            if($r['bill_type']!=''){
                $rer['bill_type']=$r['bill_type'];
            }
            $rers[]=$rer;
        }
//        echo "<pre>";print_r($rers);exit;
        return $rers;
    }


    public function getAttandanceExpense($p){
        $employee_idx=$this->getuserid($p['user_id']);
        $sdate=date("Ym01",(strtotime($p['year']."-".substr("0".$p['month'],-2,2)."-01 01:01:01")));
        $edate=date("Ymt",strtotime($sdate));

        $qry=$this->sql->select("commute_expense")->where("employee_idx='".$employee_idx."' and use_date>='".$sdate."' and use_date<='".$edate."'")->order("use_date asc");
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
                "bill_type"=>$p['bill_type'],
                "from_location"=>$p['from_location'],
                "to_location"=>$p['to_location'],
                "use_date"=>$p['use_date'],
                "price"=>$p['price'],
                "reason"=>$p['reason']
            );
            $arr["reg_date"]=date("Y-m-d H:i:s",strtotime($p['reg_date']));
            if(substr($arr['reg_date'],10)=='1970-01-01'){
                $arr["reg_date"]=date("Y-m-d H:i:s");
            }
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
                    "bill_type"=>$p['bill_type'],
                    "from_location"=>$p['from_location'],
                    "to_location"=>$p['to_location'],
                    "use_date"=>$p['use_date'],
                    "price"=>$p['price'],
                    "reason"=>$p['reason']
                );
                $arr["reg_date"]=date("Y-m-d H:i:s",strtotime($p['reg_date']));
                if(substr($arr['reg_date'],10)=='1970-01-01'){
                    $arr["reg_date"]=date("Y-m-d H:i:s");
                }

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








    public function setNoticePushResult($data,$result){
        if($result->success=='1'){
            $fres=(array) $result->results;
            $rres=$fres[0]->message_id;
            $qry=$this->sql->update("notice_connect_info")->set(array("push_status"=>"y","push_send_failed_reason"=>$rres))->where("notice_no='".$data['notice_no']."' and employee_idx='".$data['employee_idx']."'");

        }else{
            if($data['token']==''){
                $qry=$this->sql->update("notice_connect_info")->set(array("push_status"=>"f","push_send_failed_reason"=>'NoneToken'))->where("notice_no='".$data['notice_no']."' and employee_idx='".$data['employee_idx']."'");
            }else{
                $fres=(array) $result->results;
                $rres=$fres[0]->error;
                $qry=$this->sql->update("notice_connect_info")->set(array("push_status"=>"f","push_send_failed_reason"=>$rres))->where("notice_no='".$data['notice_no']."' and employee_idx='".$data['employee_idx']."'");
            }
        }
        $this->sql->prepareStatementForSqlObject($qry)->execute();
    }

    public function getNoticeList($params){
        $qry=$this->sql->select("notice_info")->order("notice_date desc");
        $qry->join("account_info","notice_info.notice_editor=account_info.company_mail",array("admin_name"=>"admin_name"),"LEFT");
        $res=$this->sql->prepareStatementForSqlObject($qry)->execute();
        $ret=[];
        foreach($res as $r){
            $qry=$this->sql->select("notice_connect_info")->where("notice_no='".$r['notice_no']."'");
            $ure=$this->sql->prepareStatementForSqlObject($qry)->execute();
            $readno=0; $pushno=0; $totals=0;
            foreach($ure as $ur){
                if($ur['confirm_status']=='1'){
                    $readno++;
                }
                if($ur['push_status']=='y'){
                    $pushno++;
                }
                $totals++;
            }
            $rr=$r;
            $rr['read_status']=$readno;
            $rr['read_all']=$totals;
            $rr['push_status']=$pushno;
            $rr['push_all']=$totals;
            $ret[]=$rr;
        }
        return $ret;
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
            "record_status"=>'0',
            "record_update_date"=>date("YmdHis"),
        );
        if($p['notice_no']==''){
            $data['notice_date']=date("YmdHis");
            if($p['publish_type']=='now'){
                $data['publish_date']=date("YmdH",time()).(ceil(date("i",time())/10)*10)."00";
            }
            if($p['publish_type']=='not'){
                $data['publish_date']='';
                $data['validate_date']='';
            }
            if($p['publish_type']=='time'){
                $data['publish_date']=date("YmdH",strtotime($data['publish_date'])).(ceil(date("i",strtotime($data['publish_date']))/10)*10)."00";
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

}