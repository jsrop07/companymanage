<?php
namespace Master\Model;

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


class MasterTable {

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


    public function getNewPaymentmanagerSeq(){
        $qry=$this->sql->select("master_paymentmanager")->order("seq desc");
        $res=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        return ($res['seq']+1);
    }
    public function getPaymentmanagerList(){
        $qry=$this->sql->select("master_paymentmanager")->order("seq asc");
        $res=$this->sql->prepareStatementForSqlObject($qry)->execute();
        $rets=[];
        foreach($res as $r){
            $qry=$this->sql->select("employee_info_1")->where("employee_idx='".$r['employee_idx']."'");
            $qry->join(
                "master_depart",
                new Expression("employee_info_1.depart_code=concat(master_depart.depart_first_code,master_depart.depart_second_code,master_depart.depart_third_code,master_depart.depart_forth_code)"),array("depart_name"=>"depart_name"),"INNER");
            $mem=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            $qry=$this->sql->select("master_depart")->where(array(
                "depart_first_code"=>substr($mem['depart_code'],0,3),
                "depart_second_code"=>"000",
                "depart_third_code"=>"000",
                "depart_forth_code"=>"000"));
            $depart_first_name = $this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            $mem['depart_first_name']=$depart_first_name['depart_name'];
            $r['info']=$mem;
            $rets[]=$r;
        }
        return $rets;
    }
    public function getPaymentmanagerInfo($q){
        $qry=$this->sql->select("master_paymentmanager")->where(array(
            "employee_idx"=>$q['employee_idx']
        ));
        $r=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();

        $qry=$this->sql->select("employee_info_1")->where("employee_idx='".$r['employee_idx']."'");
        $qry->join(
            "master_depart",
            new Expression("employee_info_1.depart_code=concat(master_depart.depart_first_code,master_depart.depart_second_code,master_depart.depart_third_code,master_depart.depart_forth_code)"),array("depart_name"=>"depart_name"),"INNER");
        $mem=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        $qry=$this->sql->select("master_depart")->where(array(
            "depart_first_code"=>substr($mem['depart_code'],0,3),
            "depart_second_code"=>"000",
            "depart_third_code"=>"000",
            "depart_forth_code"=>"000"));
        $depart_first_name = $this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        $mem['depart_first_name']=$depart_first_name['depart_name'];
        $r['info']=$mem;

        return $r;
    }
    public function setPaymentmanagerInfo($p){

        if($p['actions']=='delete'){
            $qry=$this->sql->delete("master_paymentmanager")->where(array("seq"=>$p['seq'],"employee_idx"=>$p['employee_idx']));
            $this->sql->prepareStatementForSqlObject($qry)->execute();

            $qry=$this->sql->update("master_paymentmanager")->set(array("seq"=>new Expression("seq-1")))->where(array("seq>'".$p['seq']."'"));
            $this->sql->prepareStatementForSqlObject($qry)->execute();
            return true;
        }


        if($p['old_seq'] ==''){
            $qry=$this->sql->update("master_paymentmanager")->set(array("seq"=>new Expression("seq+1")))->where(array("seq>='".$p['seq']."'"));
            $this->sql->prepareStatementForSqlObject($qry)->execute();

            $qry=$this->sql->insert("master_paymentmanager")->values(array(
                "seq"=>$p['seq'],
                "employee_idx"=>$p['employee_idx'],
                "wdate"=>date("Y-m-d H:i:s")
            ));
            return $this->sql->prepareStatementForSqlObject($qry)->execute();
        }else{
            if($p['seq']<$p['old_seq']){
                $qry=$this->sql->update("master_paymentmanager")->set(array("seq"=>new Expression("seq+1")))->where(array("seq>='".$p['seq']."'","seq!='".$p['old_seq']."'","employee_idx!='".$p['old_employee_idx']."'"));
                $this->sql->prepareStatementForSqlObject($qry)->execute();

                $qry=$this->sql->update("master_paymentmanager")->set(array("seq"=>new Expression("seq-1")))->where(array("seq>'".$p['old_seq']."'","seq!='".$p['old_seq']."'","employee_idx!='".$p['old_employee_idx']."'"));
                $this->sql->prepareStatementForSqlObject($qry)->execute();

            }

            if($p['seq']>$p['old_seq']){
                $qry=$this->sql->update("master_paymentmanager")->set(array("seq"=>new Expression("seq-1")))->where(array("seq>='".$p['old_seq']."'","seq<='".$p['seq']."'","seq!='".$p['old_seq']."'","employee_idx!='".$p['old_employee_idx']."'"));
                $this->sql->prepareStatementForSqlObject($qry)->execute();
            }

            $qry=$this->sql->update("master_paymentmanager")->set(array(
                "seq"=>$p['seq'],
                "employee_idx"=>$p['employee_idx'],
                "wdate"=>date("Y-m-d H:i:s")
            ))->where(array(
                "seq"=>$p['old_seq'],
                "employee_idx"=>$p['old_employee_idx'],
            ));
            return $this->sql->prepareStatementForSqlObject($qry)->execute();
        }

    }



    public function getPositionList(){
        $qry=$this->sql->select("master_position")->order("seq asc");
        $res=$this->sql->prepareStatementForSqlObject($qry)->execute();
        $rets=[];
        foreach($res as $r){
            $qry=$this->sql->select("employee_info_1")->where("position_code='".$r['position_code']."' and work_status!=4 and record_status='0'");
            $mem=$this->sql->prepareStatementForSqlObject($qry)->execute();
            $r['member_length']=$mem->count();
            $rets[]=$r;
        }
        return $rets;
    }

    public function getPositionInfo($p){
        $qry=$this->sql->select("master_position")->where("position_code='".$p['position_code']."'");
        $res=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        if($res['position_code']!=''){
            $qry=$this->sql->select("employee_info_1")->where("position_code='".$res['position_code']."' and work_status!=4 and record_status='0'");
            $mem=$this->sql->prepareStatementForSqlObject($qry)->execute();
            $res['member_length']=$mem->count();
            $mm=[];
            foreach($mem as $m){
                $mm[]=$m;
            }
            $res['member_list']=$mm;
        }
        return $res;
    }

    public function setPositionInfo($p){
        if($p['actions']=='edit'){
            $qry=$this->sql->select("master_position")->where("position_code='".$p['position_code']."'");
            $res=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            if($res['position_code']==''){
                return 'nocode';
            }
            $qry=$this->sql->update("master_position")->set(array("position_name"=>$p['position_name']))->where("position_code='".$p['position_code']."'");
            $this->sql->prepareStatementForSqlObject($qry)->execute();
            return 'ok';
        }else if($p['actions']=='delete'){
            $qry=$this->sql->select("master_position")->where("position_code='".$p['position_code']."'");
            $res=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            if($res['position_code']==''){
                return 'nocode';
            }else{
                $qry=$this->sql->select("employee_info_1")->where("position_code='".$p['position_code']."'");
                $chk=$this->sql->prepareStatementForSqlObject($qry)->execute();
                if($chk->count()>0){
                    return 'existsmember';
                }else{
                    $qry=$this->sql->delete("master_position")->where("position_code='".$p['position_code']."'");
                    $res=$this->sql->prepareStatementForSqlObject($qry)->execute();
                    return 'ok';
                }
            }
        }else{
            $qry=$this->sql->select("master_position")->where("position_code='".$p['position_code']."'");
            $res=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            if($res['position_code']!=''){
                return 'existscode';
            }
            $qry=$this->sql->select("master_position")->order("seq desc")->limit(1);
            $res=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            $seq=$res['seq']+1;
            $qry=$this->sql->insert("master_position")->values(array("position_code"=>$p['position_code'],"position_name"=>$p['position_name'],"seq"=>$seq));
            $this->sql->prepareStatementForSqlObject($qry)->execute();
            return 'ok';
        }
        return $res;
    }






    public function getSkillList($q){
        $qry=$this->sql->select("master_skill")->order("skill_type asc")->order("skill_name asc");
        if($q['skill_type']!=''){
            $qry->where("skill_type='".$q['skill_type']."'");
        }
        $res=$this->sql->prepareStatementForSqlObject($qry)->execute();
        $rets=[];
        foreach($res as $r){
            $qry=$this->sql->select("project_info");
            $mem=$this->sql->prepareStatementForSqlObject($qry)->execute();
            $mm=[];
            switch($r['skill_type']){
                case "1": $sq="work"; break;
                case "2": $sq="pg"; break;
                case "3": $sq="md"; break;
                case "4": $sq="os"; break;
                case "5": $sq="db"; break;
            }
            foreach($mem as $m){
                foreach($m as $k => $m2){
                    if(strstr($k,$sq."_skill_")){
                        if($m2==$r['skill_code']){
                            $mm[]=$m;
                        }
                    }
                }
            }
            $r['member_length']=sizeof($mm);
            $rets[]=$r;
        }
        return $rets;
    }

    public function getSkillInfo($p){
        $qry=$this->sql->select("master_skill")->where("skill_code='".$p['skill_code']."' and skill_type='".$p['skill_type']."'");
        $res=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        if($res['skill_code']!=''){
            $qry=$this->sql->select("project_info");
            $mem=$this->sql->prepareStatementForSqlObject($qry)->execute();
            $mm=[];
            switch($res['skill_type']){
                case "1": $sq="work"; break;
                case "2": $sq="pg"; break;
                case "3": $sq="md"; break;
                case "4": $sq="os"; break;
                case "5": $sq="db"; break;
            }
            foreach($mem as $m){
                foreach($m as $k => $m2){
                    if(strstr($k,$sq."_skill_")){
                        if($m2==$res['skill_code']){
                            $mm[]=$m;
                        }
                    }
                }
            }
            $res['member_list']=$mm;
        }
        return $res;
    }

    public function setSkillInfo($p){
        if($p['actions']=='edit'){
            $qry=$this->sql->select("master_skill")->where("skill_code='".$p['skill_code']."' and skill_type='".$p['origin_skill_type']."'");
            $res=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            if($res['skill_code']==''){
                return 'nocode';
            }
            $qry=$this->sql->update("master_skill")->set(array("skill_name"=>$p['skill_name'],"skill_type"=>$p['skill_type']))->where("skill_code='".$p['skill_code']."' and skill_type='".$p['origin_skill_type']."'");
            $this->sql->prepareStatementForSqlObject($qry)->execute();
            return 'ok';
        }else if($p['actions']=='delete'){
            $qry=$this->sql->select("master_skill")->where("skill_code='".$p['skill_code']."' and skill_type='".$p['origin_skill_type']."'");
            $res=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            if($res['skill_code']==''){
                return 'nocode';
            }else{
                $qry=$this->sql->select("project_info");
                $mem=$this->sql->prepareStatementForSqlObject($qry)->execute();
                $mm=[];
                switch($res['skill_type']){
                    case "1": $sq="work"; break;
                    case "2": $sq="pg"; break;
                    case "3": $sq="md"; break;
                    case "4": $sq="os"; break;
                    case "5": $sq="db"; break;
                }
                foreach($mem as $m){
                    foreach($m as $k => $m2){
                        if(strstr($k,$sq."_skill_")){
                            if($m2==$res['skill_code']){
                                $mm[]=$m;
                            }
                        }
                    }
                }
                if(sizeof($mm)>0){
                    return 'existsmember';
                }else{
                    $qry=$this->sql->delete("master_skill")->where("skill_code='".$p['skill_code']."' and skill_type='".$p['origin_skill_type']."'");
                    $res=$this->sql->prepareStatementForSqlObject($qry)->execute();
                    return 'ok';
                }
            }
        }else{
            $qry=$this->sql->select("master_skill")->where("skill_code='".$p['skill_code']."' and skill_type='".$p['skill_type']."'");
            $res=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            if($res['skill_code']!=''){
                return 'existscode';
            }
            $qry=$this->sql->select("master_skill")->where("skill_name='".$p['skill_name']."' and skill_type='".$p['skill_type']."'");
            $res=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            if($res['skill_code']!=''){
                return 'existsname';
            }
            $qry=$this->sql->insert("master_skill")->values(array("skill_code"=>$p['skill_code'],"skill_type"=>$p['skill_type'],"skill_name"=>$p['skill_name']));
            $this->sql->prepareStatementForSqlObject($qry)->execute();
            return 'ok';
        }
        return $res;
    }

    public function getNewSkillType(){
        $qry=$this->sql->select("master_skill")->where("skill_type='1'")->order("skill_code desc")->limit(1);
        $res=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        $ret[1]=substr("000".(intval($res['skill_code'])+1),-3,3);
        $qry=$this->sql->select("master_skill")->where("skill_type='2'")->order("skill_code desc")->limit(1);
        $res=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        $ret[2]=substr("000".(intval($res['skill_code'])+1),-3,3);
        $qry=$this->sql->select("master_skill")->where("skill_type='3'")->order("skill_code desc")->limit(1);
        $res=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        $ret[3]=substr("000".(intval($res['skill_code'])+1),-3,3);
        $qry=$this->sql->select("master_skill")->where("skill_type='4'")->order("skill_code desc")->limit(1);
        $res=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        $ret[4]=substr("000".(intval($res['skill_code'])+1),-3,3);
        $qry=$this->sql->select("master_skill")->where("skill_type='5'")->order("skill_code desc")->limit(1);
        $res=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        $ret[5]=substr("000".(intval($res['skill_code'])+1),-3,3);

        return $ret;
    }












    public function getHolidaytypeList($q){
        $qry=$this->sql->select("master_holiday_type")->order("holiday_code asc");
        if($q['holiday_type']!=''){
            $qry->where("holiday_type='".$q['holiday_type']."'");
        }
        if($q['show_member']!=''){
            $qry->where("show_member='".$q['show_member']."'");
        }
        $res=$this->sql->prepareStatementForSqlObject($qry)->execute();
        $rets=[];
        foreach($res as $r){
            $qry=$this->sql->select("holiday_history")->where("reason_type='".$r['holiday_code']."'");
            $mem=$this->sql->prepareStatementForSqlObject($qry)->execute();
            $r['member_length']=$mem->count();
            $rets[]=$r;
        }
        return $rets;
    }

    public function getHolidaytypeInfo($p){
        $qry=$this->sql->select("master_holiday_type")->where("holiday_code='".$p['holiday_code']."'");
        $res=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        if($res['holiday_code']!=''){
            $qry=$this->sql->select("holiday_history")->where("reason_type='".$res['holiday_code']."'");
            $qry->join("employee_info_1","holiday_history.employee_idx=employee_info_1.employee_idx",array("name"=>new Expression("concat(employee_name_kanji_1,' ',employee_name_kanji_2)")),"LEFT");
            $qry->order("wdate desc")->limit(50);
            $mem=$this->sql->prepareStatementForSqlObject($qry)->execute();
            $mm=[];
            foreach($mem as $m){
                $mm[]=$m;
            }
            $res['member_list']=$mm;
        }
        return $res;
    }

    public function setHolidaytypeInfo($p){
        if($p['actions']=='edit'){
            $qry=$this->sql->select("master_holiday_type")->where("holiday_code='".$p['holiday_code']."'");
            $res=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            if($res['holiday_code']==''){
                return 'nocode';
            }
            $qry=$this->sql->update("master_holiday_type")->set(array("holiday_name"=>$p['holiday_name'],"holiday_type"=>$p['holiday_type'],"max_date"=>$p['max_date'],"use_start"=>$p['use_start'],"use_end"=>$p['use_end'],"date_set"=>$p['date_set'],"comment_flg"=>$p['comment_flg'],"description"=>$p['description'],"show_member"=>$p['show_member']))->where("holiday_code='".$p['holiday_code']."'");
            $this->sql->prepareStatementForSqlObject($qry)->execute();
            return 'ok';
        }else if($p['actions']=='delete'){
            $qry=$this->sql->select("master_holiday_type")->where("holiday_code='".$p['holiday_code']."'");
            $res=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            if($res['holiday_code']==''){
                return 'nocode';
            }else{
                $qry=$this->sql->select("holiday_history")->where("reason_type='".$res['holiday_code']."'");
                $qry->join("employee_info_1","holiday_history.employee_idx=employee_info_1.employee_idx",array("name"=>new Expression("concat(employee_name_kanji_1,' ',employee_name_kanji_2)")),"LEFT");
                $qry->order("wdate desc");
                $mem=$this->sql->prepareStatementForSqlObject($qry)->execute();
                $mm=[];
                foreach($mem as $m){
                    $mm[]=$m;
                }
                if(sizeof($mm)>0){
                    return 'existsmember';
                }else{
                    $qry=$this->sql->delete("master_holiday_type")->where("holiday_code='".$p['holiday_code']."'");
                    $res=$this->sql->prepareStatementForSqlObject($qry)->execute();
                    return 'ok';
                }
            }
        }else{
            $qry=$this->sql->select("master_holiday_type")->where("holiday_code='".$p['holiday_code']."'");
            $res=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            if($res['holiday_code']!=''){
                return 'existscode';
            }
            $qry=$this->sql->select("master_holiday_type")->where("holiday_name='".$p['holiday_name']."'");
            $res=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            if($res['holiday_code']!=''){
                return 'existsname';
            }
            $qry=$this->sql->insert("master_holiday_type")->values(array("holiday_code"=>$p['holiday_code'],"holiday_name"=>$p['holiday_name'],"holiday_type"=>$p['holiday_type'],"max_date"=>$p['max_date'],"use_start"=>$p['use_start'],"use_end"=>$p['use_end'],"date_set"=>$p['date_set'],"comment_flg"=>$p['comment_flg'],"description"=>$p['description'],"show_member"=>$p['show_member']));
            $this->sql->prepareStatementForSqlObject($qry)->execute();
            return 'ok';
        }
        return $res;
    }











    public function getHolidaysYears(){
        $qry=$this->sql->select("master_holiday")->columns(array("years"=>new Expression("left(holiday_date,4)")))->group(new Expression("left(holiday_date,4)"))->order(new Expression("left(holiday_date,4) asc"));
        $res=$this->sql->prepareStatementForSqlObject($qry)->execute();
        $rr=[];
        foreach($res as $r){
            $rr[]=$r;
        }
        return $rr;
    }

    public function getholidaysList($q){
        $qry=$this->sql->select("master_holiday")->order("holiday_date asc");
        if($q['holiday_year']!=''){
            $qry->where("left(holiday_date,4)='".$q['holiday_year']."'");
        }

        $res=$this->sql->prepareStatementForSqlObject($qry)->execute();
        $rets=[];
        foreach($res as $r){
            $rets[]=$r;
        }
        return $rets;
    }

    public function getholidaysInfo($p){
        $qry=$this->sql->select("master_holiday")->where("holiday_date='".$p['holiday_date']."'");
        $res=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        return $res;
    }

    public function setholidaysInfo($p){
        if($p['actions']=='edit'){
            $qry=$this->sql->select("master_holiday")->where("holiday_date='".$p['holiday_date']."'");
            $res=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            if($res['holiday_date']==''){
                return 'nocode';
            }
            $qry=$this->sql->update("master_holiday")->set(array("holiday_name"=>$p['holiday_name'],"holiday_type"=>$p['holiday_type']))->where("holiday_date='".$p['holiday_date']."'");
            $this->sql->prepareStatementForSqlObject($qry)->execute();
            return 'ok';
        }else if($p['actions']=='delete'){
            $qry=$this->sql->select("master_holiday")->where("holiday_date='".$p['holiday_date']."'");
            $res=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            if($res['holiday_date']==''){
                return 'nocode';
            }else{
                $qry=$this->sql->delete("master_holiday")->where("holiday_date='".$p['holiday_date']."'");
                $res=$this->sql->prepareStatementForSqlObject($qry)->execute();
                return 'ok';
            }
        }else{
            $qry=$this->sql->select("master_holiday")->where("holiday_date='".$p['holiday_date']."'");
            $res=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            if($res['holiday_date']!=''){
                return 'existscode';
            }
            $qry=$this->sql->insert("master_holiday")->values(array("holiday_date"=>$p['holiday_date'],"holiday_name"=>$p['holiday_name'],"holiday_type"=>$p['holiday_type']));
            $this->sql->prepareStatementForSqlObject($qry)->execute();
            return 'ok';
        }
        return $res;
    }













    public function getVisaList($q){
        $qry=$this->sql->select("master_visa")->order("seq asc");
        $res=$this->sql->prepareStatementForSqlObject($qry)->execute();
        $rets=[];
        foreach($res as $r){
            $rets[]=$r;
        }
        return $rets;
    }

    public function getVisaInfo($p){
        $qry=$this->sql->select("master_visa")->where("visa_code='".$p['visa_code']."'");
        $res=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        return $res;
    }

    public function setVisaInfo($p){
        if($p['actions']=='edit'){
            $qry=$this->sql->select("master_visa")->where("visa_code='".$p['visa_code']."'");
            $res=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            if($res['visa_code']==''){
                return 'nocode';
            }
            $qry=$this->sql->update("master_visa")->set(array("visa_name"=>$p['visa_name'],"seq"=>$p['seq']))->where("visa_code='".$p['visa_code']."'");
            $this->sql->prepareStatementForSqlObject($qry)->execute();
            return 'ok';
        }else if($p['actions']=='delete'){
            $qry=$this->sql->select("master_visa")->where("visa_code='".$p['visa_code']."'");
            $res=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            if($res['visa_code']==''){
                return 'nocode';
            }else{
                $qry=$this->sql->delete("master_visa")->where("visa_code='".$p['visa_code']."'");
                $res=$this->sql->prepareStatementForSqlObject($qry)->execute();
                return 'ok';
            }
        }else{
            $qry=$this->sql->select("master_visa")->where("visa_code='".$p['visa_code']."'");
            $res=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            if($res['visa_code']!=''){
                return 'existscode';
            }
            $qry=$this->sql->select("master_visa")->order("seq desc")->limit(1);
            $chkseq=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            $seq=$chkseq['seq']+1;
            if($p['seq']==''){
                $p['seq']=$seq;
            }
            $qry=$this->sql->insert("master_visa")->values(array("visa_code"=>$p['visa_code'],"visa_name"=>$p['visa_name'],"seq"=>$p['seq']));
            $this->sql->prepareStatementForSqlObject($qry)->execute();
            return 'ok';
        }
        return $res;
    }

}