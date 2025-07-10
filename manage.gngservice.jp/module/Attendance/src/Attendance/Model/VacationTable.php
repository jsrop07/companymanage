<?php
namespace Attendance\Model;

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

class VacationTable {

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


    public function getAllMemberList($p){
        $qry=$this->sql->select("employee_info_1")->where("employee_info_1.work_status!='4' and employee_info_1.record_status='0' and employee_info_1.employee_type!='4'");
        $qry->join("employee_info_app","employee_info_1.employee_idx=employee_info_app.employee_idx",array("holidays"=>"holidays","holidays_prevyear"=>"holidays_prevyear","holidays_used"=>"holidays_used","holidays_prevyear_used"=>"holidays_prevyear_used","holidays_summer"=>"holidays_summer","holidays_summer_used"=>"holidays_summer_used"),"LEFT");
        // $qry->join("employee_info_2","employee_info_1.employee_idx=employee_info_2.employee_idx",array("depart_code"=>"depart_code"),"LEFT");


        $qry->where("employee_info_1.employee_type in(1)");


        $res=$this->sql->prepareStatementForSqlObject($qry)->execute();
        $rr=[];
        foreach($res as $r){
            $qry=$this->sql->select("holiday_history")->where(array("employee_idx"=>$r['employee_idx'],"pm"=>'minus'));
            $qry->where(array("wdate>='".$p['dates']."-04-01 00:00:00"."'","wdate<'".($p['dates']+1)."-04-01 00:00:00"."'"));
            $chol=$this->sql->prepareStatementForSqlObject($qry)->execute();
            $rem = [];
            foreach($chol as $ch){
                // print_r($ch);
                $rem['ir_'.substr($ch['wdate'],0,7)]+=$ch['amount'];
            }
            $r['holiday_history']=$rem;

            $qry=$this->sql->select("consent_info")->where(array("consent_id"=>$r['employee_idx'],"consent_status"=>"3","inside_column3 in(10,11,12)"));
            $qry->where(array("inside_column1>='".$p['dates']."0401"."'","inside_column1<'".($p['dates']+1)."0401"."'"));
            $chol=$this->sql->prepareStatementForSqlObject($qry)->execute();
            $rem = [];
            foreach($chol as $ch){
                // print_r($ch);
                $sd = substr($ch['inside_column1'],0,4)."-".substr($ch['inside_column1'],4,2);
                if(!$rem['ir_'.$sd]){
                    $rem['ir_'.$sd]=0;
                }

                switch($ch['inside_column3']){
                    case "11": case"12":
                        $plus = "0.5";
                    break;
                    case "10": default:
                        $plus = ((strtotime($ch['inside_column2'])-strtotime($ch['inside_column1']))/60/60/24)+1;
                    break;
                }
                $rem['ir_'.$sd]+=$plus;
            }
            $r['consent_data']=$rem;

            $rr[] = $r;
        }
        // print_r($rr);

//        echo "<pre>";print_r($r);exit;
        $ar=$rr;
        if($p['sort']=='name_asc'){
            $aan=[];
            foreach($ar as $ax){
                $aan[]=$ax;
            }
            $ar=$this->sortArrayByKey($aan,'name',SORT_ASC);
            $aax=[];
            foreach($ar as $ax){
                $aax[]=$ax;
            }
            $ar=$aax;
        }else if($p['sort']=='name_desc'){
            $aan=[];
            foreach($ar as $ax){
                $aan[]=$ax;
            }
            $ar=$this->sortArrayByKey($aan,'name',SORT_DESC);
            $aax=[];
            foreach($ar as $ax){
                $aax[]=$ax;
            }
            $ar=$aax;
        }else if($p['sort']=='depart_asc'){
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
        }
        $r=$ar;
        return $r;
    }



    public function getVacationList($p){
//        $qry=$this->sql->select("commute_holiday")->where("left(start_date,6)<='".str_replace("-","",$p['dates'])."' and left(end_date,6)>='".str_replace("-","",$p['dates'])."'");

        $qry=$this->sql->select("holiday_history")->where("left(wdate,7)='".$p['dates']."' and (pm='minus' or pm='zero')");
        $qry->join("employee_info_1","holiday_history.employee_idx=employee_info_1.employee_idx",array("employee_name_kanji_1"=>"employee_name_kanji_1","employee_name_kanji_2"=>"employee_name_kanji_2"),"LEFT");


        $qry->where("employee_info_1.employee_type in(1)");


        $res=$this->sql->prepareStatementForSqlObject($qry)->execute();
        $rr=[];
        foreach($res as $r){
            $rr[]=$r;
        }
        $retr=[];
        for($i=1;$i<=31;$i++){
            foreach($rr as $r){
                if(intval(substr($r['wdate'],8,2))==$i){
                    $r['day']=$i;
                    $r['name']=$r['employee_name_kanji_1']." ".$r['employee_name_kanji_2'];
                    $retr[$i.$r['employee_idx']]=$r;
                }
            }
        }
        $ar=$retr;

        if($p['sort']=='name_asc'){
            $aan=[];
            foreach($ar as $ax){
                $aan[]=$ax;
            }
            $ar=$this->sortArrayByKey($aan,'name',SORT_ASC);
            $aax=[];
            foreach($ar as $ax){
                $aax[]=$ax;
            }
            $ar=$aax;
        }else if($p['sort']=='name_desc'){
            $aan=[];
            foreach($ar as $ax){
                $aan[]=$ax;
            }
            $ar=$this->sortArrayByKey($aan,'name',SORT_DESC);
            $aax=[];
            foreach($ar as $ax){
                $aax[]=$ax;
            }
            $ar=$aax;
        }else if($p['sort']=='date_asc'){
            $aan=[];
            foreach($ar as $ax){
                $aan[]=$ax;
            }
            $ar=$this->sortArrayByKey($aan,'day',SORT_ASC);
            $aax=[];
            foreach($ar as $ax){
                $aax[]=$ax;
            }
            $ar=$aax;
        }else if($p['sort']=='date_desc'){
            $aan=[];
            foreach($ar as $ax){
                $aan[]=$ax;
            }
            $ar=$this->sortArrayByKey($aan,'day',SORT_DESC);
            $aax=[];
            foreach($ar as $ax){
                $aax[]=$ax;
            }
            $ar=$aax;
        }


        return $ar;
    }



    public function getVacationListYear($p){
        $qry=$this->sql->select("holiday_history")->where("left(wdate,4)<='".$p['dates']."' and (pm='minus' or pm='zero')");
        $qry->join("employee_info_1","holiday_history.employee_idx=employee_info_1.employee_idx",array("employee_name_kanji_1"=>"employee_name_kanji_1","employee_name_kanji_2"=>"employee_name_kanji_2"),"LEFT");
        if($p['search_key']!=''){
            $qry->where("
                    (concat(employee_info_1.employee_name_kanji_1,employee_info_1.employee_name_kanji_2) like '%".$p['search_key']."%'
                    or concat(employee_info_1.employee_name_kana_1,employee_info_1.employee_name_kana_2) like '%".$p['search_key']."%'
                    )
                ");
        }

        $qry->where("employee_info_1.employee_type in(1)");

        $res=$this->sql->prepareStatementForSqlObject($qry)->execute();
        $rr=[];
        foreach($res as $r){
            $rr[]=$r;
        }
        $retr=[];
        for($i=1;$i<=31;$i++){
            foreach($rr as $r){
                if(intval(substr($r['wdate'],6,2))==$i){
                    $r['day']=substr($r['wdate'],0,10);
                    $r['name']=$r['employee_name_kanji_1']." ".$r['employee_name_kanji_2'];
                    $retr[$i.$r['employee_idx']]=$r;
                }
            }
        }
        $ar=$retr;

        if($p['sort']=='name_asc'){
            $aan=[];
            foreach($ar as $ax){
                $aan[]=$ax;
            }
            $ar=$this->sortArrayByKey($aan,'name',SORT_ASC);
            $aax=[];
            foreach($ar as $ax){
                $aax[]=$ax;
            }
            $ar=$aax;
        }else if($p['sort']=='name_desc'){
            $aan=[];
            foreach($ar as $ax){
                $aan[]=$ax;
            }
            $ar=$this->sortArrayByKey($aan,'name',SORT_DESC);
            $aax=[];
            foreach($ar as $ax){
                $aax[]=$ax;
            }
            $ar=$aax;
        }else if($p['sort']=='date_asc'){
            $aan=[];
            foreach($ar as $ax){
                $aan[]=$ax;
            }
            $ar=$this->sortArrayByKey($aan,'day',SORT_ASC);
            $aax=[];
            foreach($ar as $ax){
                $aax[]=$ax;
            }
            $ar=$aax;
        }else if($p['sort']=='date_desc'){
            $aan=[];
            foreach($ar as $ax){
                $aan[]=$ax;
            }
            $ar=$this->sortArrayByKey($aan,'day',SORT_DESC);
            $aax=[];
            foreach($ar as $ax){
                $aax[]=$ax;
            }
            $ar=$aax;
        }


        return $ar;
    }


    public function getVacationMemberList($p){
        $qry=$this->sql->select("employee_info_1")->where("employee_info_1.employee_type='1' and employee_info_1.work_status!='4'");
        $qry->join("employee_info_app","employee_info_1.employee_idx=employee_info_app.employee_idx",array("holidays"=>"holidays","holidays_prevyear"=>"holidays_prevyear","holidays_used"=>"holidays_used","holidays_prevyear_used"=>"holidays_prevyear_used","holidays_summer"=>"holidays_summer","holidays_summer_used"=>"holidays_summer_used"),"INNER");


        $qry->where("employee_info_1.employee_type in(1)");


        $res=$this->sql->prepareStatementForSqlObject($qry)->execute();
        $rr=[];
        foreach($res as $r){
            $qry=$this->sql->select("holiday_history")->where("employee_idx='".$r['employee_idx']."' and wdate>'".date("Y-01-01 00:00:00",time()-60*60*24*365)."' and (pm='minus' or pm='zero')");
            $chol=$this->sql->prepareStatementForSqlObject($qry)->execute();
            $crh=[];
            $crham=0;
            $crhnoam=0;
            foreach($chol as $ch){
                $pdays=$ch['amount'];
                if($ch['reason_type']==10 || $ch['reason_type']==11 || $ch['reason_type']==12){
//                    echo "PDAYS<br/>".$pdays;print_r($ch);
                    $crh[substr($ch['wdate'],0,4)]['amount']+=$pdays;
                    $crham+=$pdays;
                }else{
//                    echo "UDAYS<br/>".$pdays;print_r($ch);
                    $crh[substr($ch['wdate'],0,4)]['noamount']+=$pdays;
                    $crhnoam+=$pdays;
                }
            }
            $r['crh_amount']=$crham;
            $r['crh_noamount']=$crhnoam;
            foreach($crh as $k => $v){
                $r['holidays_years_'.$k]=$v;
//                print_r($r);
            }
            $r['name']=$r['employee_name_kana_1'].$r['employee_name_kana_2'];
            $rr[]=$r;
        }
        $r=$rr;


//        echo "<pre>";print_r($r);exit;
        $ar=$r;
        if($p['sort']=='name_asc'){
            $aan=[];
            foreach($ar as $ax){
                $aan[]=$ax;
            }
            $ar=$this->sortArrayByKey($aan,'name',SORT_ASC);
            $aax=[];
            foreach($ar as $ax){
                $aax[]=$ax;
            }
            $ar=$aax;
        }else if($p['sort']=='name_desc'){
            $aan=[];
            foreach($ar as $ax){
                $aan[]=$ax;
            }
            $ar=$this->sortArrayByKey($aan,'name',SORT_DESC);
            $aax=[];
            foreach($ar as $ax){
                $aax[]=$ax;
            }
            $ar=$aax;
        }else if($p['sort']=='amount_asc'){
            $aan=[];
            foreach($ar as $ax){
                $aan[]=$ax;
            }
            $ar=$this->sortArrayByKey($aan,'crh_amount',SORT_ASC);
            $aax=[];
            foreach($ar as $ax){
                $aax[]=$ax;
            }
            $ar=$aax;
        }else if($p['sort']=='amount_desc'){
            $aan=[];
            foreach($ar as $ax){
                $aan[]=$ax;
            }
            $ar=$this->sortArrayByKey($aan,'crh_amount',SORT_DESC);
            $aax=[];
            foreach($ar as $ax){
                $aax[]=$ax;
            }
            $ar=$aax;
        }else if($p['sort']=='noamount_asc'){
            $aan=[];
            foreach($ar as $ax){
                $aan[]=$ax;
            }
            $ar=$this->sortArrayByKey($aan,'crh_noamount',SORT_ASC);
            $aax=[];
            foreach($ar as $ax){
                $aax[]=$ax;
            }
            $ar=$aax;
        }else if($p['sort']=='noamount_desc'){
            $aan=[];
            foreach($ar as $ax){
                $aan[]=$ax;
            }
            $ar=$this->sortArrayByKey($aan,'crh_noamount',SORT_DESC);
            $aax=[];
            foreach($ar as $ax){
                $aax[]=$ax;
            }
            $ar=$aax;
        }
        $r=$ar;






//        exit;
        return $r;
    }


    public function getVacationMemberInfo($p){
        $qry=$this->sql->select("employee_info_1")->where("employee_info_1.employee_idx='".$p['employee_idx']."'");
        $qry->join("employee_info_app","employee_info_1.employee_idx=employee_info_app.employee_idx",array("holidays"=>"holidays","holidays_prevyear"=>"holidays_prevyear","holidays_used"=>"holidays_used","holidays_prevyear_used"=>"holidays_prevyear_used","holidays_prevyear_used_history"=>"holidays_prevyear_used_history","holidays_used_history"=>"holidays_used_history","holidays_summer"=>"holidays_summer","holidays_summer_used"=>"holidays_summer_used"),"INNER");
        $res=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        $r=$res;

        $qry=$this->sql->select("holiday_history")->where("employee_idx='".$p['employee_idx']."' and (wdate>'".date("Y0101",time()-60*60*24*365*2)."')")->order("wdate desc");
        $res=$this->sql->prepareStatementForSqlObject($qry)->execute();
        $rr=[];
        foreach($res as $rer){
            $rr[]=$rer;
        }
        $r['holidays_history']=$rr;

//        echo "<pre>";print_r($r);exit;
        return $r;
    }


    // public function updateVacationUsage($employeeIdx, $currentUsed, $prevUsed) {
    //     $update = $this->sql->update('employee_info_app')
    //         ->set([
    //             'holidays_used' => $currentUsed,
    //             'holidays_prevyear_used' => $prevUsed
    //         ])
    //         ->where(['employee_idx' => $employeeIdx]);

    //     $this->sql->prepareStatementForSqlObject($update)->execute();
    // }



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