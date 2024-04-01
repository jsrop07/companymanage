<?php
namespace Order\Model;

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


class OrderTable {

    public function __construct()
    {
        $config=\Custom\Session\UserFunc::getConfig();
        $dbArr=$config['db'];
        $this->adapter = new Adapter($dbArr);
        $this->sql=new Sql($this->adapter);
        $this->config=$config;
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



    public function getContractList($q){
        $qry=$this->sql->select("order_contract");
        $qry->columns(array(
            "wdate"=>"wdate",
            "idx"=>"idx",
            "estimate_status"=>new Expression("(select estimate_status from order_estimate where contract_idx=order_contract.idx order by wdate desc limit 1)"),
            "order_status"=>new Expression("(select order_status from order_order where contract_idx=order_contract.idx order by wdate desc limit 1)"),
        ));


        $qry->join("order_project","order_project.idx=order_contract.project_idx",array("project_name"=>"project_name"),"LEFT");
        $qry->join("order_corporate","order_project.client_idx=order_corporate.idx",array("client_name"=>"client_name"),"LEFT");

        $qry->where("order_contract.del_yn='n'");
        // ONLY START
        if($q['type']=='' && $q['sort']=='' && $q['keyword']==''){
//            $qry->where->greaterThan("order_base.record_update_date",date("YmdHis",time()-60*60*24*30*3));
        }

        if($q['project_idx']!=''){
            $qry->where("project_idx='".$q['project_idx']."'");
        }

        // Sort
        if($q['sort']=='' || $q['sort']=='newest'){
            $q['sort']='order_contract.idx desc';
        }else{
            $q['sort']='order_contract.idx asc';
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


    public function saveContractInfo($p){

        $data['wdate']=date("Y-m-d H:i:s");
        $data['project_idx']=$p['project_idx'];
        $data['contract_date']=$p['contract_date'];
        $data['writer']=$_SESSION['userInfo']['user_email'];
        if($p['idx']==''){
            $qry=$this->sql->select("order_contract")->columns(array("cnt"=>new Expression("count(*)")))->where("project_idx='".$p['project_idx']."'");
            $chks=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            $data['seq']=$chks['cnt']+1;

            $qry=$this->sql->insert("order_contract")->values($data);
            if($this->sql->prepareStatementForSqlObject($qry)->execute()){
                $last_idx=$this->adapter->getDriver()->getLastGeneratedValue();
            }

        }else{
            $qry=$this->sql->update("order_contract")->set($data)->where("idx='".$p['idx']."'");
            if($this->sql->prepareStatementForSqlObject($qry)->execute()){
                $last_idx=$p['idx'];
            }
        }

        return $last_idx;
    }
    public function getContractInfo($q){
        if($q['idx']=='' && $q['order_idx']!=''){
            $q['idx']=$q['order_idx'];
        }
        $qry=$this->sql->select("order_contract")->where("order_contract.idx='".$q['idx']."'");

        $qry->columns(array(
            "wdate"=>"wdate",
            "project_idx"=>"project_idx",
            "idx"=>"idx",
            "estimate_status"=>new Expression("(select estimate_status from order_estimate where contract_idx=order_contract.idx order by wdate desc limit 1)"),
            "order_status"=>new Expression("(select order_status from order_order where contract_idx=order_contract.idx order by wdate desc limit 1)"),
            "del_yn"=>"del_yn",
        ));


        $qry->join("order_project","order_project.idx=order_contract.project_idx",array("project_name"=>"project_name"),"LEFT");
        $qry->join("order_corporate","order_project.client_idx=order_corporate.idx",array("client_name"=>"client_name"),"LEFT");
        $return=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();


        switch($return['estimate_status']){
            case "registered": $status="estimate_registered"; $status_num='1'; break;
            case "mail_sended": $status="estimate_mail_sended"; $status_num='2'; break;
            case "signed_signature": $status="estimate_signed"; $status_num='10'; break;
            default: $status="not_started"; $status_num='0'; break;
        }
        switch($return['order_status']){
            case "registered": $status="order_registered"; $status_num='11'; break;
            case "mail_sended": $status="order_mail_sended"; $status_num='12'; break;
            case "signed_signature": $status="order_signed"; $status_num='20'; break;
        }

        $return['status']=$status;
        $return['status_num']=$status_num;

        if($return['del_yn']!='n'){
            $return=[];
        }
        return $return;
    }

    public function getEstimateSeq($q){
        $qry=$this->sql->select("order_estimate")->where("contract_idx='".$q['order_idx']."'")->limit(1);
        $return=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();

        if($return['project_idx']!=''){
            $clq=$this->sql->select("order_project")->where("idx='".$return['project_idx']."'");
            $chkcl=$this->sql->prepareStatementForSqlObject($clq)->execute()->current();

            $estimate_code='E'.$chkcl['project_code'];
            $qry=$this->sql->select("order_estimate")->where("estimate_code like '".$estimate_code."%'")->order("estimate_code desc")->limit(1);
            $return=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        }

        if($return['del_yn']!='n'){
            $return=[];
        }
        if($return['estimate_code']==''){
            return "01";
        }else{
            return intval(substr($return['estimate_code'],-2,2))+1;
        }
    }


    public function getPartnerList($q){
        $qry=$this->sql->select("order_corporate");
        $qry->columns(array("idx"=>"idx",
            "client_name"=>"client_name",
            "client_type"=>"client_type",
            "client_type_2"=>"client_type_2",
            "homepage"=>"homepage",
            "contract_date"=>"contract_date",
            "wdate"=>"wdate"
        ));
        $qry->where("del_yn='n'");
        // ONLY START
        if($q['type']!=''){
            if($q['type']=='C'){
                $qry->where("order_corporate.client_type='C'");
            }
            if($q['type']=='BP'){
                $qry->where("order_corporate.client_type='B' and client_type_2='BP'");
            }
            if($q['type']=='FREE'){
                $qry->where("order_corporate.client_type='B' and client_type_2='FREE'");
            }
        }
        // Sort
        if($q['sort']=='' || $q['sort']=='newest'){
            $q['sort']='idx desc';
        }else{
            $q['sort']='idx asc';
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

    public function savePartnerInfo($p){

        $data['wdate']=date("Y-m-d H:i:s");
        $data['client_name']=str_replace("　"," ",$p['client_name']);
        if($p['client_type']=='F'){
            $data['client_type']="B";
            $data['client_type_2']="FREE";
        }else{
            $data['client_type']=$p['client_type'];
            $data['client_type_2']="BP";
        }
        if($p['contract_date']!=''){
            $data['contract_date']=$p['contract_date'];
        }
        $data['client_number']=$p['employeer_number'];
        $data['zipcode']=$p['employeer_zipcode_1']."-".$p['employeer_zipcode_2'];
        $data['address1']=$p['employeer_address1'];
        $data['address2']=$p['employeer_address2'];
        $data['tel']=$p['employeer_tel_1']."-".$p['employeer_tel_2']."-".$p['employeer_tel_3'];
        $data['fax']=$p['employeer_fax_1']."-".$p['employeer_fax_2']."-".$p['employeer_fax_3'];
        $data['homepage']=$p['bp_homepage'];
        $data['email']=$p['email'];
        if($p['bp_created_or_birth_day']!=''){
            $data['corp_created']=$p['bp_created_or_birth_day'];
        }
        $data['owner_name']=$p['bp_owner_name'];
        if($p['bp_capital']!=''){
            $data['capital']=$p['bp_capital'];
        }
        $data['dispatch_category']=$p['bp_dispatch_category'];
        $data['dispatch_number']=$p['bp_dispatch_number'];
        $data['memo']=$p['memo'];
        $data['bank_name']=$p['bank_name'];
        $data['bank_code']=$p['bank_code'];
        $data['bank_jiten_name']=$p['bank_jiten_name'];
        $data['bank_jiten_code']=$p['bank_jiten_code'];
        $data['bank_type']=$p['bank_type'];
        $data['bank_account']=$p['bank_account'];
        $data['bank_account_name']=$p['bank_account_name'];

//        echo "<pre>";print_r($p);exit;

        $mem=[];
        $j=0;
        for($i=0;$i<10;$i++){
            if($p['member_name_kanji'][$i]!=''){
                $mem[$j]['member_name_kanji']=$p['member_name_kanji'][$i];
                $mem[$j]['member_idx']=$p['member_idx'][$i];
                $mem[$j]['member_depart']=$p['member_depart'][$i];
                $mem[$j]['member_position']=$p['member_position'][$i];
                $mem[$j]['member_email']=$p['member_email'][$i];
                $mem[$j]['member_hp']=$p['member_hp'][$i];
                $j++;
            }
        }


        if($p['idx']==''){
            $qry=$this->sql->insert("order_corporate")->values($data);
            if($this->sql->prepareStatementForSqlObject($qry)->execute()){
                $last_idx=$this->adapter->getDriver()->getLastGeneratedValue();
            }
        }else{
            $qry=$this->sql->update("order_corporate")->set($data)->where("idx='".$p['idx']."'");
            if($this->sql->prepareStatementForSqlObject($qry)->execute()){
                $last_idx=$p['idx'];
            }
        }

        if(sizeof($mem)>0){
            foreach($mem as $v){
                unset($mdata);
                $mdata['member_name_kanji']=$v['member_name_kanji'];
                $mdata['member_depart']=$v['member_depart'];
                $mdata['member_position']=$v['member_position'];
                $mdata['member_email']=$v['member_email'];
                $mdata['member_hp']=$v['member_hp'];
                if($v['member_idx']!=''){
                    $qry=$this->sql->update("order_corporate_member")->set($mdata)->where("idx='".$v['member_idx']."'");
                }else{
                    $mdata['wdate']=date("Y-m-d H:i:s");
                    $qry=$this->sql->insert("order_corporate_member")->values($mdata);
                }
                $this->sql->prepareStatementForSqlObject($qry)->execute();
            }
        }



        return $last_idx;
    }

    public function getPartnerInfo($q){
        if($q['idx']=='' && $q['order_idx']!=''){
            $q['idx']=$q['order_idx'];
        }
        $qry=$this->sql->select("order_corporate")->where("idx='".$q['idx']."'");
        $return=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();

        if($return['client_type']=='B' && $return['client_type_2']=='FREE'){}else{
            $qry=$this->sql->select("order_corporate_member")->where("client_idx='".$q['idx']."'");
            $members=$this->sql->prepareStatementForSqlObject($qry)->execute();
            $mm=[];
            foreach($members as $m){
                $mm[]=$m;
            }
            $return['members']=$mm;
        }

        if($return['del_yn']!='n'){
            $return=[];
        }

        return $return;
    }

    public function savePartnerMemberInfo($p){
        $data['member_name_kanji']=$p['member_name_kanji_sei']." ".$p['member_name_kanji_mei'];
        $data['member_name_kana']=$p['member_name_kana_sei']." ".$p['member_name_kana_mei'];

        $data['member_depart']=$p['member_depart'];
        $data['member_position']=$p['member_position'];

        $data['member_hp']=$p['member_hp_1']."-".$p['member_hp_2']."-".$p['member_hp_3'];
        if(strlen($data['member_hp'])==2){ unset($data['member_hp']); }

        $data['member_tel']=$p['member_tel_1']."-".$p['member_tel_2']."-".$p['member_tel_3'];
        if(strlen($data['member_tel'])==2){ unset($data['member_tel']); }

        $data['member_email']=$p['member_email'];
        $data['wdate']=new Expression("now()");
        $data['client_idx']=$p['base_idx'];

        if($p['idx']==''){
            $qry=$this->sql->insert("order_corporate_member")->values($data);
            $this->sql->prepareStatementForSqlObject($qry)->execute();
        }else{
            $qry=$this->sql->update("order_corporate_member")->set($data)->where("idx='".$p['idx']."'");
            $this->sql->prepareStatementForSqlObject($qry)->execute();
        }
        $last_idx=$p['base_idx'];
        return $last_idx;
    }

    public function getPartnerMemberInfo($q){
        $qry=$this->sql->select("order_corporate_member")->where("idx='".$q['idx']."'");
        $return=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
       return $return;

    }


    public function getProjectList($q){
        $qry=$this->sql->select("order_project");

        $qry->columns(array("idx"=>"idx",
            "project_name"=>"project_name",
            "project_type"=>"project_type",
            "project_code"=>"project_code",
            "contract_date"=>"contract_date",
            "start_date"=>"start_date",
            "end_date"=>"end_date",
            "wdate"=>"wdate",
        ));

        $qry->join("order_corporate","order_project.client_idx=order_corporate.idx",array("client_name"=>"client_name",'client_type'=>'client_type'),"LEFT");

        $qry->where("order_project.del_yn='n'");
        // ONLY START
        if($q['type']!=''){
            switch($q['type']){
                case "ready":$qry->where("start_date is null");break;
                case "running":$qry->where("start_date is not null and (start_date<now() and (end_date is null or end_date>now()))");break;
                case "end":$qry->where("end_date is not null and end_date<now()");break;
            }
        }

        if($q['client_idx']!=''){
            $qry->where("client_idx='".$q['client_idx']."'");
        }

        // Sort
        if($q['sort']=='' || $q['sort']=='newest'){
            $q['sort']='order_project.idx desc';
        }else{
            $q['sort']='order_project.idx asc';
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

    public function getProjectInfo($q){
        if($q['idx']=='' && $q['order_idx']!=''){
            $q['idx']=$q['order_idx'];
        }
        $qry=$this->sql->select("order_project")->where("order_project.idx='".$q['idx']."'");
        $qry->join("order_corporate","order_corporate.idx=order_project.client_idx",array("client_name"=>"client_name","client_type"=>"client_type","client_type_2"=>"client_type_2"),"LEFT");
        $qry->join("order_corporate_member","order_corporate_member.idx=order_project.client_member_idx",array("client_member_name"=>"member_name_kanji"),"LEFT");
        $return=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        if($return['del_yn']!='n'){
            $return=[];
        }

        return $return;
    }

    public function saveProjectInfo($p){

        $data['project_type']=$p['project_type'];
        $data['client_idx']=$p['client_idx'];
        $data['client_member_idx']=$p['client_member_idx'];
        $data['project_name']=$p['project_name'];
        $data['contract_date']=$p['contract_date'];
        $data['work_info']=$p['work_info'];
        if($p['start_date']==''){
            $data['start_date']=new Expression("null");
        }else{
            $data['start_date']=$p['start_date'];
        }
        if($p['end_date']==''){
            $data['end_date']=new Expression("null");
        }else{
            $data['end_date']=$p['end_date'];
        }
        $data['work_space']=$p['work_space'];
        $data['work_result']=$p['work_result'];
        $data['work_use_tool']=$p['work_use_tool'];
        $data['default_price']=$p['default_price'];
        $data['deduction_time']=$p['deduction_time'];
        $data['deduction_price']=$p['deduction_price'];
        $data['excess_time']=$p['excess_time'];
        $data['excess_price']=$p['excess_price'];
        $data['minutes_level']=$p['minutes_level'];
        $data['payment_method']=$p['payment_method'];
        $data['comment']=$p['comment'];
        $data['writer']=$_SESSION['userInfo']['user_email'];
        $data['wdate']=date("Y-m-d H:i:s");

        if($p['idx']==''){

            $clq=$this->sql->select("order_corporate")->where("idx='".$data['client_idx']."'");
            $chkcl=$this->sql->prepareStatementForSqlObject($clq)->execute()->current();
            $project_code=$chkcl['client_type'].$p['project_type'].substr(date("Ym",strtotime($p['contract_date'])),-4,4);
            $clq=$this->sql->select("order_project")->where("project_code like '".$project_code."%'")->order("project_code desc")->limit(1);
            $chkcl=$this->sql->prepareStatementForSqlObject($clq)->execute()->current();
            $project_code.=substr("000".(intval(substr($chkcl['project_code'],-3,3))+1),-3,3);
            $data['project_code']=$project_code;

            $qry=$this->sql->insert("order_project")->values($data);
            if($this->sql->prepareStatementForSqlObject($qry)->execute()){
                $last_idx=$this->adapter->getDriver()->getLastGeneratedValue();
            }
        }else{
            $qry=$this->sql->update("order_project")->set($data)->where("idx='".$p['idx']."'");
            if($this->sql->prepareStatementForSqlObject($qry)->execute()){
                $last_idx=$p['idx'];
            }
        }
        return $last_idx;
    }






    public function search_base_corp($p){
        $val=$p['corpname'];
        $qry=$this->sql->select("order_corporate")->where("client_name like '%".$val."%' and del_yn='n'")->order("client_name asc");
        $r=$this->sql->prepareStatementForSqlObject($qry)->execute();
        return $r;
    }

    public function search_base_corp_member($p){
        $val=$p['corpname'];
        $qry=$this->sql->select("order_corporate_member")->where("client_idx='".$p['client_idx']."' and (member_name_kanji like '%".$val."%' or member_name_kana like '%".$val."%')")->order("member_name_kana asc");
        $r=$this->sql->prepareStatementForSqlObject($qry)->execute();
        return $r;
    }

    public function search_base_project($p){
        $val=$p['corpname'];
        $qry=$this->sql->select("order_project")->where("(project_name like '%".$val."%')")->order("project_name asc");
        $r=$this->sql->prepareStatementForSqlObject($qry)->execute();
        return $r;
    }



    public function saveEstimateInfo($p){

//        echo "<pre>";print_r($p);exit;

        $data['estimate_code']=$p['estimate_no'];
        $data['estimate_date']=$p['estimate_date'];
        $data['expire_date']=$p['expire_date'];
        $data['contract_idx']=$p['contract_idx'];
        $data['order_name']=$p['order_work'];
        $data['order_worker']=$p['order_worker'];
        $data['start_date']=$p['start_date'];
        $data['end_date']=$p['end_date'];

        $data['work_space']=$p['work_space'];
        $data['default_price']=$p['default_price'];
        $data['excess_time']=$p['excess_time'];
        $data['excess_price']=$p['excess_price'];
        $data['deduction_time']=$p['deduction_time'];
        $data['deduction_price']=$p['deduction_price'];
        $data['minutes_level']=$p['minutes_level'];
        $data['payment_method']=$p['payment_method'];
        $data['work_result']=$p['work_result'];
        $data['work_use_tool']=$p['work_use_tool'];
        $data['order_remarks']=$p['order_remarks'];

        $data['option_commute_type']=$p['option_commute_type'];
        $data['option_commute_comment']=$p['option_commute_comment'];
        $data['option_trip_commute_type']=$p['option_trip_commute_type'];
        $data['option_trip_commute_comment']=$p['option_trip_commute_comment'];
        $data['option_trip_hotel_type']=$p['option_trip_hotel_type'];
        $data['option_trip_hotel_comment']=$p['option_trip_hotel_comment'];

//        echo "<pre>";print_r($data);exit;

        $temps='';
        for($i=0;$i<sizeof($p['engineer_name']);$i++){
            $temps.=$p['engineer_name'][$i]."_!_";
        }
        $data['engineer_name']=$temps;
        $temps='';
        for($i=0;$i<sizeof($p['engineer_date_start']);$i++){
            $temps.=$p['engineer_date_start'][$i]."_!_";
        }
        $data['engineer_date_start']=$temps;
        $temps='';
        for($i=0;$i<sizeof($p['engineer_date_end']);$i++){
            $temps.=$p['engineer_date_end'][$i]."_!_";
        }
        $data['engineer_date_end']=$temps;
        $temps='';
        for($i=0;$i<sizeof($p['engineer_price']);$i++){
            $temps.=$p['engineer_price'][$i]."_!_";
        }
        $data['engineer_price']=$temps;
        $temps='';
        for($i=0;$i<sizeof($p['engineer_percent']);$i++){
            $temps.=$p['engineer_percent'][$i]."_!_";
        }
        $data['engineer_percent']=$temps;
        $temps='';
        for($i=0;$i<sizeof($p['engineer_total_price']);$i++){
            $temps.=$p['engineer_total_price'][$i]."_!_";
        }
        $data['engineer_total_price']=$temps;

        $data['writer']=$_SESSION['userInfo']['user_email'];
        $data['wdate']=date("Y-m-d H:i:s");

//        echo "<pre>";print_r($data);exit;

        if($p['estimate_action']=='new'){
            $qry=$this->sql->select("order_estimate")->where("order_estimate.estimate_code='".$data['estimate_code']."'");
            $chks=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            if($chks['estimate_code']!=''){
                $data['estimate_code']=
                    substr($data['estimate_code'],0,strlen($data['estimate_code'])-2).
                    substr("00".(intval(substr($chks['estimate_code'],-2,2))+1),-2,2);
            }

            $qry=$this->sql->insert("order_estimate")->values($data);
            if($this->sql->prepareStatementForSqlObject($qry)->execute()){
                @unlink($_SERVER['DOCUMENT_ROOT']."/../data/order/estimate/Estimate_".$data['estimate_code'].".pdf");
                $last_idx=$this->adapter->getDriver()->getLastGeneratedValue();
            }
        }else{
            $qry=$this->sql->update("order_estimate")->set($data)->where("idx='".$p['idx']."'");
            if($this->sql->prepareStatementForSqlObject($qry)->execute()){
                @unlink($_SERVER['DOCUMENT_ROOT']."/../data/order/estimate/Estimate_".$data['estimate_code'].".pdf");
                $last_idx=$p['idx'];
            }
        }
        return $last_idx;
    }

    public function getEstimateInfo($q){
        if($q['estimate_idx']!='' || $q['idx']==''){
            $q['idx']=$q['estimate_idx'];
        }
        $qry=$this->sql->select("order_estimate");
        if($q['idx']=='' && $q['estimate_idx']=='' && $q['contract_idx']!=''){
            $qry->where("order_estimate.contract_idx='".$q['contract_idx']."'")->order("estimate_code desc")->limit(1);
        }else{
            $qry->where("order_estimate.idx='".$q['idx']."'");
        }
        $return=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();

        if($return['email_link_security_key']==''){
            $key=hash('sha256',$return['estimate_code']);
            $qry=$this->sql->update("order_estimate")->set(array("email_link_security_key"=>strtoupper(substr($key,-32,32))))->where("idx='".$return['idx']."'");
            $this->sql->prepareStatementForSqlObject($qry)->execute();
            $return['email_link_security_key']=$key;
        }



        $qry=$this->sql->select("order_contract")->where("order_contract.idx='".$return['contract_idx']."'");
        $qry->join("order_project","order_project.idx=order_contract.project_idx",array(),"INNER");
        $qry->join("order_corporate","order_project.client_idx=order_corporate.idx",array("client_name"=>"client_name","client_type"=>"client_type","client_type_2"=>"client_type_2","partner_address1"=>"address1","partner_address2"=>"address2","client_email"=>"email","client_tel"=>"tel","partner_tel"=>"tel"),"INNER");
        $qry->join("order_corporate_member","order_project.client_member_idx=order_corporate_member.idx",array("partner_member_name"=>"member_name_kanji","member_email"=>"member_email","member_tel"=>"member_tel","member_hp"=>"member_hp"),"LEFT");
        $par=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();

        $return['partner_name']=$par['client_name'];
        $return['client_type']=$par['client_type'];
        $return['client_type_2']=$par['client_type_2'];
        $return['partner_address1']=$par['partner_address1'];
        $return['partner_address2']=$par['partner_address2'];
        $return['partner_tel']=$par['partner_tel'];
        $return['partner_fax']=$par['partner_fax'];
        if($par['client_type']=='B' && $par['client_type_2']=='FREE'){
            $return['partner_member_name']=$par['client_name'];
            $return['partner_member_email']=$par['client_email'];
            $return['partner_member_tel']=$par['client_tel'];
        }else{
            $return['partner_member_name']=$par['partner_member_name'];
            $return['partner_member_email']=$par['member_email'];
            $return['partner_member_tel']=$par['member_tel'];
            $return['partner_member_hp']=$par['member_hp'];
        }

        return $return;
    }

    public function getEstimateList($q){
        $qry=$this->sql->select("order_estimate")->where("order_estimate.contract_idx='".$q['idx']."' and del_yn='n'")->order("estimate_code desc")->limit(1);
        $return=$this->sql->prepareStatementForSqlObject($qry)->execute();
        $rr=[];
        foreach($return as $r){
            $rr[]=$r;
        }
        return $rr;
    }

    public function setEstimateStatus($idx,$status){
        $qry=$this->sql->update("order_estimate")->set(array("estimate_status"=>$status,"email_sended_date"=>date("Y-m-d")))->where("idx='".$idx."'");
        $this->sql->prepareStatementForSqlObject($qry)->execute();
    }

    public function getOrderSeq($q){
        $qry=$this->sql->select("order_order")->where("contract_idx='".$q['order_idx']."'")->limit(1);
        $return=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();

        if($return['project_idx']!=''){
            $clq=$this->sql->select("order_project")->where("idx='".$return['project_idx']."'");
            $chkcl=$this->sql->prepareStatementForSqlObject($clq)->execute()->current();

            $order_code='O'.$chkcl['project_code'];
            $qry=$this->sql->select("order_order")->where("order_code like '".$estimate_code."%'")->order("order_code desc")->limit(1);
            $return=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        }

        if($return['del_yn']!='n'){
            $return=[];
        }
        if($return['order_code']==''){
            return "01";
        }else{
            return intval(substr($return['order_code'],-2,2))+1;
        }
    }


    public function saveOrderInfo($p){

//        echo "<pre>";print_r($p);exit;

        $data['order_code']=$p['order_code'];
        $data['estimate_code']=$p['estimate_code'];
        $data['order_date']=$p['order_date'];
        $data['contract_idx']=$p['contract_idx'];
        $data['order_name']=$p['order_work'];
        $data['order_worker']=$p['order_worker'];
        $data['start_date']=$p['start_date'];
        $data['end_date']=$p['end_date'];

        $data['work_space']=$p['work_space'];
        $data['work_space_order']=$p['work_space_order'];
        $data['default_price']=$p['default_price'];
        $data['excess_time']=$p['excess_time'];
        $data['excess_price']=$p['excess_price'];
        $data['deduction_time']=$p['deduction_time'];
        $data['deduction_price']=$p['deduction_price'];
        $data['minutes_level']=$p['minutes_level'];
        $data['payment_method']=$p['payment_method'];
        $data['work_result']=$p['work_result'];
        $data['work_use_tool']=$p['work_use_tool'];
        $data['order_remarks']=$p['order_remarks'];

        $data['corporate_address1']=$p['corporate_address1'];
        $data['corporate_address2']=$p['corporate_address2'];
        $data['corporate_tel']=$p['corporate_tel'];
        $data['corporate_fax']=$p['corporate_fax'];

        $data['our_address1']=$p['our_address1'];
        $data['our_address2']=$p['our_address2'];
        $data['our_tel']=$p['our_tel'];
        $data['our_fax']=$p['our_fax'];

        $data['option_commute_type']=$p['option_commute_type'];
        $data['option_commute_comment']=$p['option_commute_comment'];
        $data['option_trip_commute_type']=$p['option_trip_commute_type'];
        $data['option_trip_commute_comment']=$p['option_trip_commute_comment'];
        $data['option_trip_hotel_type']=$p['option_trip_hotel_type'];
        $data['option_trip_hotel_comment']=$p['option_trip_hotel_comment'];

//        echo "<pre>";print_r($data);exit;

        $temps='';
        for($i=0;$i<sizeof($p['engineer_name']);$i++){
            $temps.=$p['engineer_name'][$i]."_!_";
        }
        $data['engineer_name']=$temps;
        $temps='';
        for($i=0;$i<sizeof($p['engineer_date_start']);$i++){
            $temps.=$p['engineer_date_start'][$i]."_!_";
        }
        $data['engineer_date_start']=$temps;
        $temps='';
        for($i=0;$i<sizeof($p['engineer_date_end']);$i++){
            $temps.=$p['engineer_date_end'][$i]."_!_";
        }
        $data['engineer_date_end']=$temps;
        $temps='';
        for($i=0;$i<sizeof($p['engineer_price']);$i++){
            $temps.=$p['engineer_price'][$i]."_!_";
        }
        $data['engineer_price']=$temps;
        $temps='';
        for($i=0;$i<sizeof($p['engineer_percent']);$i++){
            $temps.=$p['engineer_percent'][$i]."_!_";
        }
        $data['engineer_percent']=$temps;
        $temps='';
        for($i=0;$i<sizeof($p['engineer_total_price']);$i++){
            $temps.=$p['engineer_total_price'][$i]."_!_";
        }
        $data['engineer_total_price']=$temps;

        $data['writer']=$_SESSION['userInfo']['user_email'];
        $data['wdate']=date("Y-m-d H:i:s");

//        echo "<pre>";print_r($data);exit;

        if($p['order_action']=='new'){
            $qry=$this->sql->select("order_order")->where("order_order.order_code='".$data['order_code']."'");
            $chks=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            if($chks['order_code']!=''){
                $data['order_code']=
                    substr($data['order_code'],0,strlen($data['order_code'])-2).
                    substr("00".(intval(substr($chks['order_code'],-2,2))+1),-2,2);
            }

            $qry=$this->sql->insert("order_order")->values($data);
            if($this->sql->prepareStatementForSqlObject($qry)->execute()){
                @unlink($_SERVER['DOCUMENT_ROOT']."/../data/order/order/Order_".$data['order_code'].".pdf");
                $last_idx=$this->adapter->getDriver()->getLastGeneratedValue();
            }
        }else{
            $qry=$this->sql->update("order_order")->set($data)->where("idx='".$p['idx']."'");
            if($this->sql->prepareStatementForSqlObject($qry)->execute()){
                @unlink($_SERVER['DOCUMENT_ROOT']."/../data/order/order/Order_".$data['order_code'].".pdf");
                $last_idx=$p['idx'];
            }
        }
        return $last_idx;
    }

    public function getOrderList($q){
        $qry=$this->sql->select("order_order")->where("order_order.contract_idx='".$q['idx']."' and del_yn='n'")->order("order_code desc")->limit(1);
        $return=$this->sql->prepareStatementForSqlObject($qry)->execute();
        $rr=[];
        foreach($return as $r){
            $rr[]=$r;
        }
        return $rr;
    }

    public function getOrderInfo($q){
        if($q['order_idx']!='' || $q['idx']==''){
            $q['idx']=$q['order_idx'];
        }
        $qry=$this->sql->select("order_order");
        if($q['idx']=='' && $q['order_idx']=='' && $q['contract_idx']!=''){
            $qry->where("order_order.contract_idx='".$q['contract_idx']."'")->order("order_code desc")->limit(1);
        }else{
            $qry->where("order_order.idx='".$q['idx']."'");
        }
        $return=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();


        if($return['email_link_security_key']==''){
            $key=hash('sha256',$return['order_code']);
            $qry=$this->sql->update("order_order")->set(array("email_link_security_key"=>strtoupper(substr($key,-32,32))))->where("idx='".$return['idx']."'");
            $this->sql->prepareStatementForSqlObject($qry)->execute();
            $return['email_link_security_key']=$key;
        }

        $qry=$this->sql->select("order_contract")->where("order_contract.idx='".$return['contract_idx']."'");
        $qry->join("order_project","order_project.idx=order_contract.project_idx",array(),"INNER");
        $qry->join("order_corporate","order_project.client_idx=order_corporate.idx",array("client_name"=>"client_name","client_type"=>"client_type","client_type_2"=>"client_type_2","partner_address1"=>"address1","partner_address2"=>"address2","client_email"=>"email","client_tel"=>"tel","partner_tel"=>"tel"),"INNER");
        $qry->join("order_corporate_member","order_project.client_member_idx=order_corporate_member.idx",array("partner_member_name"=>"member_name_kanji","member_email"=>"member_email","member_tel"=>"member_tel","member_hp"=>"member_hp"),"LEFT");
        $par=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();

        $return['partner_name']=$par['client_name'];
        $return['client_type']=$par['client_type'];
        $return['client_type_2']=$par['client_type_2'];
        $return['partner_address1']=$par['partner_address1'];
        $return['partner_address2']=$par['partner_address2'];
        $return['partner_tel']=$par['partner_tel'];
        $return['partner_fax']=$par['partner_fax'];
        if($par['client_type']=='B' && $par['client_type_2']=='FREE'){
            $return['partner_member_name']=$par['client_name'];
            $return['partner_member_email']=$par['client_email'];
            $return['partner_member_tel']=$par['client_tel'];
        }else{
            $return['partner_member_name']=$par['partner_member_name'];
            $return['partner_member_email']=$par['member_email'];
            $return['partner_member_tel']=$par['member_tel'];
            $return['partner_member_hp']=$par['member_hp'];
        }

        return $return;
    }

    public function setOrderStatus($idx,$status){
        $qry=$this->sql->update("order_order")->set(array("order_status"=>$status,"email_sended_date"=>date("Y-m-d")))->where("idx='".$idx."'");
        $this->sql->prepareStatementForSqlObject($qry)->execute();
    }











































    public function saveOrderQuotInformation($p){

        $data['record_update_date']=date("YmdHis");
        $data['wdate']=date("Y-m-d H:i:s");
        $data['writer']=$_SESSION['userInfo']['user_email'];
        $data['editor']=$_SESSION['userInfo']['user_email'];

        $data['contract_no']=$p['contract_no'];
        $data['contract_name']=$p['contract_name'];
        $data['contract_manager']=$p['contract_manager'];

        $data['order_date']=$p['order_date'];
        $data['partner_code']=$p['partner_code'];
        $data['project_code']=$p['project_code'];
        $data['project_name']=$p['project_name'];
        $data['project_kikan_start']=$p['project_kikan_start'];
        $data['project_kikan_end']=$p['project_kikan_end'];
        $data['project_manager_kanji']=$p['project_manager_kanji_sei']." ".$p['project_manager_kanji_mei'];
        $data['project_manager_kana']=$p['project_manager_kana_sei']." ".$p['project_manager_kana_mei'];
        $data['project_manager_eng']=$p['project_manager_eng_sei']." ".$p['project_manager_eng_mei'];
        $data['project_zipcode']=$p['project_zipcode_1']."-".$p['project_zipcode_2'];
        $data['project_address1']=$p['project_address1'];
        $data['project_address2']=$p['project_address2'];
        $data['operation_type']=$p['operation_type'];
        $data['contract_type']=$p['contract_type'];
        if($p['due_date']!=''){
            $data['due_date']=$p['due_date'];
        }
        $data['outputs']=$p['outputs'];
        $data['payment_method']=$p['payment_method'];
        $data['trust_charges']=$p['trust_charges'];

        $data['memo']=$p['memo'];

        if($p['idx']==''){
            $qry=$this->sql->insert("order_order")->values($data);
            if($this->sql->prepareStatementForSqlObject($qry)->execute()){
                $last_idx=$this->adapter->getDriver()->getLastGeneratedValue();
            }

        }else{
            $qry=$this->sql->update("order_order")->set($data)->where("idx='".$p['idx']."'");
            if($this->sql->prepareStatementForSqlObject($qry)->execute()){
                $last_idx=$p['idx'];
            }
        }


        return $last_idx;
    }








    public function saveContractFileInfo($base_idx,$basename,$filename,$filesize){
        $qry=$this->sql->select("order_base")->where("idx='".$base_idx."'");
        $res=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        for($i=1;$i<=5;$i++){
            if($res['contract_file_'.$i]==''){
                if($uploadI==''){
                    $uploadI=$i;
                }
            }
        }
        $qry=$this->sql->update("order_base")->set(array("contract_file_".$uploadI=>$basename."\n".$filename."\n".$filesize."\n".date("Y-m-d H:i:s")))->where("idx='".$base_idx."'");
        return $this->sql->prepareStatementForSqlObject($qry)->execute();

    }


    public function deletePdfFileInfo($base_idx,$idx_num){
        $qry=$this->sql->update("order_base")->set(array("contract_file_".$idx_num=>""))->where("idx='".$base_idx."'");
        return $this->sql->prepareStatementForSqlObject($qry)->execute();
    }

    public function saveOrderReviewInformation($p){
        $data['contract_name']=$p['review_contract_name'];
        $data['contract_date']=$p['review_contract_date_y']."-".$p['review_contract_date_m']."-".$p['review_contract_date_d'];
        $data['contract_manager']=$p['review_contract_manager'];
        $data['memo']=$p['review_memo'];

        $data['base_idx']=$p['base_idx'];

        if($p['idx']==''){
            $data['editor']=$_SESSION['userInfo']['user_email'];
            $data['record_update_date']=date("YmdHis");
            $data['wdate']=new Expression("now()");
            $data['writer']=$_SESSION['userInfo']['user_email'];
            $qry=$this->sql->insert("order_review")->values($data);
            $this->sql->prepareStatementForSqlObject($qry)->execute();
        }else{
            $data['editor']=$_SESSION['userInfo']['user_email'];
            $data['record_update_date']=date("YmdHis");
            $qry=$this->sql->update("order_review")->set($data)->where("idx='".$p['idx']."'");
            $this->sql->prepareStatementForSqlObject($qry)->execute();
        }
        $last_idx=$p['base_idx'];
        return $last_idx;
    }





    public function saveOrderDefaultInformation($p){
        if($p['employeer_category']=='free'){
            $p['employeer_name_kanji']=$p['employeer_name_kanji_sei']." ".$p['employeer_name_kanji_mei'];
            $p['employeer_name_kana']=$p['employeer_name_kana_sei']." ".$p['employeer_name_kana_mei'];
            $p['employeer_name_eng']=$p['employeer_name_eng_sei']." ".$p['employeer_name_eng_mei'];
        }else{
            $data['bp_created_or_birth_day']=$p['bp_created_or_birth_day'];
            $data['bp_owner_name_kanji']=$p['bp_owner_name_kanji'];
            $data['bp_owner_name_kana']=$p['bp_owner_name_kana'];
            $data['bp_owner_name_eng']=$p['bp_owner_name_eng'];
            $data['bp_capital']=$p['bp_capital'];
            $data['bp_dispatch_category']=$p['bp_dispatch_category'];
            $data['bp_dispatch_number']=$p['bp_dispatch_number'];

        }

        $data['employeer_number']=$p['employeer_number'];
        $data['employeer_category']=$p['employeer_category'];
        $data['employeer_name_kanji']=$p['employeer_name_kanji'];
        $data['employeer_name_kana']=$p['employeer_name_kana'];
        $data['employeer_name_eng']=$p['employeer_name_eng'];
        $data['employeer_zipcode']=$p['employeer_zipcode_1']."-".$p['employeer_zipcode_2'];
        $data['employeer_address1']=$p['employeer_address1'];
        $data['employeer_address2']=$p['employeer_address2'];
        $data['bp_homepage']=$p['bp_homepage'];
        $data['memo']=$p['memo'];

        $data['employeer_tel']=$p['employeer_tel_1']."-".$p['employeer_tel_2']."-".$p['employeer_tel_3'];
        $data['employeer_fax']=$p['employeer_fax_1']."-".$p['employeer_fax_2']."-".$p['employeer_fax_3'];
        $data['employeer_zipcode']=$p['employeer_zipcode_1']."-".$p['employeer_zipcode_2'];

        $data['record_update_date']=date("YmdHis");
        $data['wdate']=date("Y-m-d H:i:s");
        $data['writer']=$_SESSION['userInfo']['user_email'];
        $data['editor']=$_SESSION['userInfo']['user_email'];


        $data['bank_name']=$p['bank_name'];
        $data['bank_code']=$p['bank_code'];
        $data['bank_jiten_name']=$p['bank_jiten_name'];
        $data['bank_jiten_code']=$p['bank_jiten_code'];
        $data['bank_type']=$p['bank_type'];
        $data['bank_account']=$p['bank_account'];
        $data['bank_account_name']=$p['bank_account_name'];

        $data['history_date']=date("YmdHis");

        if($p['idx']==''){
            $qry=$this->sql->select("order_base")->order("idx desc")->limit(1);
            $idx_data=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            $data['idx']=$idx_data['idx']+1;

            $qry=$this->sql->insert("order_base")->values($data);
            if($this->sql->prepareStatementForSqlObject($qry)->execute()){
                $last_idx=$data['idx'];
            }

        }else{
            $data['idx']=$p['idx'];
            $qry=$this->sql->select("order_base")->where("idx='".$p['idx']."'")->order("history_date desc")->limit(1);
            $old_data=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            $data['contract_file_1']=$old_data['contract_file_1'];
            $data['contract_file_2']=$old_data['contract_file_2'];
            $data['contract_file_3']=$old_data['contract_file_3'];
            $data['contract_file_4']=$old_data['contract_file_4'];
            $data['contract_file_5']=$old_data['contract_file_5'];

            $qry=$this->sql->update("order_base")->set($data)->where("idx='".$p['idx']."'");
            if($this->sql->prepareStatementForSqlObject($qry)->execute()){
                $last_idx=$p['idx'];
            }
        }


        if($p['review_contract_name']!=''){
            $data=[];
            $data['contract_name']=$p['review_contract_name'];
            $data['contract_date']=$p['review_contract_date_y']."-".substr("0".$p['review_contract_date_m'],-2,2)."-".substr("0".$p['review_contract_date_d'],-2,2);
            $data['contract_manager']=$p['review_contract_manager'];
            $data['memo']=$p['review_memo'];

            $qry=$this->sql->select("order_review")->where("base_idx='".$last_idx."'");
            $chk=$this->sql->prepareStatementForSqlObject($qry)->execute();
            if($chk->count()==0){
                $qry=$this->sql->insert("order_review")->values($data);
                $this->sql->prepareStatementForSqlObject($qry)->execute();
            }else if($chk->count()==1){
                $ck=$chk->current();
                $qry=$this->sql->update("order_review")->set($data)->where("idx='".$ck['idx']."'");
                $this->sql->prepareStatementForSqlObject($qry)->execute();
            }
        }

        return $last_idx;
    }




    public function getBaseReviewInfo($q){
        $qry=$this->sql->select("order_review")->where("idx='".$q['idx']."'");
        $return['review']=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        $return['review']['review_contract_name']=$return['review']['contract_name'];
        $return['review']['review_contract_date']=$return['review']['contract_date'];
        $return['review']['review_contract_manager']=$return['review']['contract_manager'];
        $return['review']['review_memo']=$return['review']['memo'];

        $qry=$this->sql->select("order_base")->where("idx='".$return['review']['base_idx']."'");
        $return['main']=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        return $return;
    }





    public function getBaseInfo($q){
        if($q['idx']=='' && $q['base_idx']!=''){
            $q['idx']=$q['base_idx'];
        }
        $qry=$this->sql->select("order_base")->where("idx='".$q['idx']."'");

        if($q['history_date']!=''){
            $qry->where("history_date>'".$q['history_date']."'");
        }
        $qry->order("history_date desc")->limit(1);
        $return['main']=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();

        if($return['main']['record_status']!=0){
            $return['main']=[];
        }

        $qry=$this->sql->select("order_base_contract")->where("base_idx='".$q['idx']."'");
        $return['contract']=$this->sql->prepareStatementForSqlObject($qry)->execute();
        $cc=[];
        foreach($return['contract'] as $con){
            if($con['record_status']==0){
                $cc[]=$con;
            }
        }
        $return['contract']=$cc;

        return $return;
    }


    public function getBaseList($q){
        $qry=$this->sql->select("order_base");
        $qry->where("order_base.record_status='0'");
        // ONLY START
        if($q['type']=='' && $q['sort']=='' && $q['keyword']==''){
//            $qry->where->greaterThan("order_base.record_update_date",date("YmdHis",time()-60*60*24*30*3));
        }



        if($q['bptype']=='free'){
            $qry->where("employeer_category='free'");
        }else{
            $qry->where("employeer_category='bp'");
        }


        // Sort
        if($q['sort']=='' || $q['sort']=='newest'){
            $q['sort']='order_base.idx desc';
        }else{
            $q['sort']='order_base.idx asc';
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


    public function search_master_zipcode($p){
        $p['zipcode']=stripslashes(strip_tags($p['zipcode']));
        $qry=$this->sql->select("master_zipcode")->where("zipcode='".$p['zipcode']."'");
        $rr=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        return $rr;
    }


    public function logoutUser(){
        $qry=$this->sql->update("session")->set(array("user_idx"=>null))->where("id='".$_COOKIE['PHPSESSID']."'");
        $this->sql->prepareStatementForSqlObject($qry)->execute();

        $session = new Container('adminInfo');
        $session->offsetSet("user_email",'');
        $session->offsetSet("user_idx",'');
        $session->offsetSet("user_nickname",'');
        return true;
    }



}