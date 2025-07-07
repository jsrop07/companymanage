<?php
namespace Resources\Model;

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
use Zend\Paginator\Adapter\ArrayAdapter;

use Zend\Session\Container;
use Zend\Crypt\Password\Bcrypt;

use Common\Model\PushModule;


class ResourcesTable {

    public function __construct()
    {
        $config=\Custom\Session\UserFunc::getConfig();
        $dbArr=$config['db'];
        $this->adapter = new Adapter($dbArr);
        $this->sql=new Sql($this->adapter);
        $this->config=$config;
    }
 
    public function setPointInfo($p){
        $point = $this->zenkakutohankaku($p['point_amount']);
        $idx = $p['idx'];
        $ptype = $p['point_type'];
        $pcomment = $p['point_comment'];
        $ptitle = $p['point_title_insert'];
        $data = [];
        $data['employee_idx']=$idx;
        $data['point_title']=$pcomment;
        if($ptitle!=''){
            $data['point_title'].="（".$ptitle."）";
        }
        $data['point_type']=$ptype;
        $data['point_amount']=intval($point);
        $data['wdate']=date("Y-m-d H:i:s");

        $qry = $this->sql->insert("employee_point_history")->values($data);
        $this->sql->prepareStatementForSqlObject($qry)->execute();

        $eps = [];
        if($ptype=='save'){
            $eps["point_total"]=new Expression("point_total+".$point);
            $eps["point_remain"]=new Expression("point_remain+".$point);
            $eps["point_use"]=0;
        }else{
            $eps["point_total"]=new Expression("point_total-".$point);
            $eps["point_remain"]=new Expression("point_remain-".$point);
            $eps["point_use"]=new Expression("point_use+".$point);
        }
        $eps['updatedate']=date("Y-m-d H:i:s");

        $qry = $this->sql->update("employee_point")->set($eps)->where(array("employee_idx"=>$idx));
        $this->sql->prepareStatementForSqlObject($qry)->execute();

        return true;
    }
    public function zenkakutohankaku($str){
        $val =  str_replace("１","1",
                str_replace("２","2",
                str_replace("３","3",
                str_replace("４","4",
                str_replace("５","5",
                str_replace("６","6",
                str_replace("７","7",
                str_replace("８","8",
                str_replace("９","9",
                str_replace("０","0",
                str_replace("、","",
                str_replace(",","",
            $str
        ))))))))))));

        return $val;
    }


    public function setPointChange(){
        $qry = $this->sql->select("employee_info_1");
        $qry->columns(array("employee_name_kanji_1"=>"employee_name_kanji_1","employee_name_kanji_2"=>"employee_name_kanji_2","depart_code"=>"depart_code"));
        $qry->join("employee_point","employee_info_1.employee_idx=employee_point.employee_idx",array("*"),"LEFT");


        $qry->where(array(
            "employee_info_1.work_status"=>0,
            "employee_info_1.employee_type"=>1,
        ));
        
        $stmt = $this->sql->prepareStatementForSqlObject($qry);
        $result = $stmt->execute();
    
        $employees = [];
        foreach ($result as $row) {
            $employees[] = $row['employee_idx'];
        }
    
        if (empty($employees)) {
            return;
        }

        $update = $this->sql->update("employee_point");
    
        $update->set(array(
            "point_previous" => new \Zend\Db\Sql\Literal("point_remain"), 
            "point_total" => 0 ,
            "point_remain" => 0 ,
            "point_use" => 0 ,
            "updatedate"=>date("Y-m-d")        
        ));
        $update->where->in("employee_idx", $employees);
        $stmt = $this->sql->prepareStatementForSqlObject($update);
        $stmt->execute();    
    }

    public function setPointHistory() {
        $connection = $this->sql->getAdapter()->getDriver()->getConnection();
    
        try {
            $connection->beginTransaction();
    
            $deleteLastHistory = $this->sql->delete("employee_point_last_history");
            $stmtDeleteLastHistory = $this->sql->prepareStatementForSqlObject($deleteLastHistory);
            $stmtDeleteLastHistory->execute();
    
            $insert = $this->sql->insert("employee_point_last_history");
            $select = $this->sql->select("employee_point_history");
    
            $insert->columns(["idx", "employee_idx", "point_title", "point_type", "point_amount", "wdate"]);
            $insert->select($select);
    
            $stmtInsert = $this->sql->prepareStatementForSqlObject($insert);
            $stmtInsert->execute();
    
            $deleteHistory = $this->sql->delete("employee_point_history");
            $stmtDeleteHistory = $this->sql->prepareStatementForSqlObject($deleteHistory);
            $stmtDeleteHistory->execute();
    
            $connection->commit();
        } catch (\Exception $e) {
            $connection->rollback();
            throw $e;
        }
    }


    public function setEncription() {
        $param['config'] = $this->getConfig();

        $encryptionKey = $param['config']['encryptionKey'];

        $qry = $this->sql->select("employee_info_1")->columns([
            "lastday" => new Expression("(SELECT commute_work_record.reg_date 
                                        FROM commute_work_record 
                                        WHERE commute_work_record.employee_idx = employee_info_1.employee_idx 
                                        ORDER BY commute_work_record.reg_date DESC 
                                        LIMIT 1)"),
            "employee_idx" => "employee_idx",
            "work_status" => "work_status",
            "employee_name_kanji_1" => "employee_name_kanji_1",
            "employee_name_kanji_2" => "employee_name_kanji_2",
            "employee_name_kana_1" => "employee_name_kana_1",
            "employee_name_kana_2" => "employee_name_kana_2",
            "depart_code" => "depart_code",
            "position_code" => "position_code",
            "hire_date" => "hire_date",
            "employee_type" => "employee_type",
            "employee_no" => "employee_no",
        ]);
    
        $qry->order("employee_info_1.depart_code ASC")
            ->order("employee_info_1.position_code ASC")
            ->order("employee_info_1.hire_date ASC")
            ->order("employee_name_kanji_1 ASC")
            ->order("employee_name_kanji_2 ASC")
            ->order("employee_info_1.employee_no ASC");
    
        if ($params['work_status'] != '4') {
            $qry->where("(employee_info_1.employee_type != 4 
                        OR (employee_info_1.employee_type = 4 AND employee_info_1.depart_code != '')) 
                        AND employee_info_1.work_status != 4");
        } else {
            $qry->where("(employee_info_1.employee_type != 4 
                        OR (employee_info_1.employee_type = 4 AND employee_info_1.depart_code != ''))");
        }
    
        $qry->join("employee_info_3", new Expression("employee_info_1.employee_idx = employee_info_3.employee_idx"), ["my_number" => "my_number","encrypt_flag"=>"encrypt_flag"], "INNER");
        $qry->join("employee_info_4", new Expression("employee_info_1.employee_idx = employee_info_4.employee_idx"), ["resident_card" => "resident_card","encrypt_flag"=>"encrypt_flag"], "INNER");
    
        $res = $this->sql->prepareStatementForSqlObject($qry)->execute();
        $employee_info = [];
    
        foreach ($res as $row) {            
            if (!empty($row['my_number'])) {
                $row['my_number'] = $this->encryptData($row['my_number'], $encryptionKey);
            }
            if (!empty($row['resident_card'])) {
                $row['resident_card'] = $this->encryptData($row['resident_card'], $encryptionKey);
            }
            $employee_info[] = $row;
        }
        foreach ($employee_info as $row) {
            $employeeIdx = $row['employee_idx'];
        
            if (!empty($row['my_number'])&&$row['encrypt_flag'] == "n") {

                $updateMyNumber = $this->sql->update("employee_info_3")
                    ->set(["my_number" => $row['my_number'],"encrypt_flag" => "y"])
                    ->where(["employee_idx" => $employeeIdx]);
        
                $this->sql->prepareStatementForSqlObject($updateMyNumber)->execute();
            }
        
            if (!empty($row['resident_card']) && $row['encrypt_flag'] == "n") {
                $updateResidentCard = $this->sql->update("employee_info_4")
                    ->set(["resident_card" => $row['resident_card'],"encrypt_flag" => "y"])
                    ->where(["employee_idx" => $employeeIdx]);
        
                $this->sql->prepareStatementForSqlObject($updateResidentCard)->execute();
            }
        }
        
    }
    
    
    


    public function getPointRemainList($p){
        $qry = $this->sql->select("employee_info_1");
        $qry->order("depart_code asc");
        $qry->order("position_code asc");
        $qry->order("hire_date asc");
        $qry->columns(array("employee_name_kanji_1"=>"employee_name_kanji_1","employee_name_kanji_2"=>"employee_name_kanji_2","depart_code"=>"depart_code"));
        $qry->join("employee_point","employee_info_1.employee_idx=employee_point.employee_idx",array("*"),"LEFT");


        $qry->where(array(
            "employee_info_1.work_status"=>0,
            "employee_info_1.employee_type"=>1,
        ));
        $res = $this->sql->prepareStatementForSqlObject($qry)->execute();
        $rr = [];
        foreach($res as $r){
            $qry=$this->sql->select("master_depart")->columns(array("res"=>"depart_name"))->where(array("concat(depart_first_code)='".substr($r['depart_code'],0,3)."'"))->order(new Expression("concat(depart_first_code,depart_second_code,depart_third_code,depart_forth_code) asc"));
            $t1 = $this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            $depart_name=$t1['res'];

            $qry=$this->sql->select("master_depart")->columns(array("res"=>"depart_name"))->where(array("concat(depart_first_code,depart_second_code)='".substr($r['depart_code'],0,6)."'"))->order(new Expression("concat(depart_first_code,depart_second_code,depart_third_code,depart_forth_code) asc"));
            $t2 = $this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            if($t1['res']!=$t2['res']){
                $depart_name.=" ".$t2['res'];
            }

            $qry=$this->sql->select("master_depart")->columns(array("res"=>"depart_name"))->where(array("concat(depart_first_code,depart_second_code,depart_third_code)='".substr($r['depart_code'],0,9)."'"))->order(new Expression("concat(depart_first_code,depart_second_code,depart_third_code,depart_forth_code) asc"));
            $t3 = $this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            if($t2['res']!=$t3['res']){
                $depart_name.=" ".$t3['res'];
            }

            $qry=$this->sql->select("master_depart")->columns(array("res"=>"depart_name"))->where(array("concat(depart_first_code,depart_second_code,depart_third_code,depart_forth_code)='".$r['depart_code']."'"));
            $t4 = $this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            if($t3['res']!=$t4['res']){
                $depart_name.=" ".$t4['res'];
            }
            $r['depart_name'] = $depart_name;

            $rr[] = $r;
        }
        return $rr;        
    }


    public function getPointHistory($p){
        $qry = $this->sql->select("employee_point_history");
        $qry->where(array("employee_idx"=>$p['employee_idx']));
        if($p['search_type']!=''){
            switch($p['search_type']){
                case "kintai": $st = "勤怠入力"; break;
                case "report": $st = "レポート提出"; break;
                case "sonota": $st = "ポイント"; break;
            }
            $qry->where(array("point_title like '%".$st."%'"));
        }
        if($p['search_kubun']!=''){
            switch($p['search_kubun']){
                case "save": $st = "save"; break;
                case "use": $st = "use"; break;
            }
            $qry->where(array("point_type = '".$st."'"));
        }
        $qry->order("wdate desc");
        $paginatorAdapter = new DbSelect($qry,$this->adapter);
        $return = new Paginator($paginatorAdapter);
        return $return;
    }

    public function getPointHistorySummary($p){
        $qry = $this->sql->select("employee_point_history");
        $qry->columns(array("total_point"=>new Expression("sum(point_amount)")));
        $qry->where(array("employee_idx"=>$p['employee_idx']));
        $qry->where("point_title like '%勤怠入力%'");
        $r1 = $this->sql->prepareStatementForSqlObject($qry)->execute()->current();

        $qry = $this->sql->select("employee_point_history");
        $qry->columns(array("total_point"=>new Expression("sum(point_amount)")));
        $qry->where(array("employee_idx"=>$p['employee_idx']));
        $qry->where("point_title like '%レポート提出%'");
        $r2 = $this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        $qry = $this->sql->select("employee_point_history");
        $qry->columns(array("total_point"=>new Expression("sum(point_amount)")));
        $qry->where(array("employee_idx"=>$p['employee_idx']));
        $qry->where("point_title like '%ポイント%'");
        $r3 = $this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        $return['kintai']=$r1['total_point'];
        $return['report']=$r2['total_point'];
        $return['sonota']=$r3['total_point'];

        $qry = $this->sql->select("employee_point_history");
        $qry->columns(array("total_point"=>new Expression("sum(point_amount)")));
        $qry->where(array("employee_idx"=>$p['employee_idx']));
        $qry->where("point_title like '%教育参加%'");
        $r6 = $this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        $return['workshop']=$r6['total_point'];

        $qry = $this->sql->select("employee_point_history");
        $qry->columns(array("total_point"=>new Expression("sum(point_amount)")));
        $qry->where(array("employee_idx"=>$p['employee_idx']));
        $qry->where("point_title like '%有給消化%'");
        $r7 = $this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        $return['paidholiday']=$r7['total_point'];

        $qry = $this->sql->select("employee_point_history");
        $qry->columns(array("total_point"=>new Expression("sum(point_amount)")));
        $qry->where(array("employee_idx"=>$p['employee_idx']));
        $qry->where("point_title like '%考課点数%'");
        $r8 = $this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        $return['koka']=$r8['total_point'];


        $qry = $this->sql->select("employee_point_history");
        $qry->columns(array("total_point"=>new Expression("sum(point_amount)")));
        $qry->where(array("employee_idx"=>$p['employee_idx']));
        $qry->where("point_type = 'save'");
        $r4 = $this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        $qry = $this->sql->select("employee_point_history");
        $qry->columns(array("total_point"=>new Expression("sum(point_amount)")));
        $qry->where(array("employee_idx"=>$p['employee_idx']));
        $qry->where("point_type = 'use'");
        $r5 = $this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        $return['save']=$r4['total_point'];
        $return['use']=$r5['total_point'];

        return $return;
    }



    public function getTransportInfo($q){
        if ((int)$q['month'] === 01) {
            $previous = "12";
            $year = ((int)$q['dates']) - 1;
        } else {
            $previous = str_pad((int)$q['month'] - 1, 2, "0", STR_PAD_LEFT);
            $year = $q['dates'];
        }        
        $qry=$this->sql->select("commute_expense")->where(array(
            "employee_idx"=>(int)$q['employee_idx'],
            new Expression("left(use_date,6)='".$year.$previous."'")
        ));
        $res = $this->sql->prepareStatementForSqlObject($qry)->execute();

        $rr = [];
        foreach($res as $r){
            $rr[] = $r;
        }


        return $rr;
    }

    public function getBenefitInfo($q) {
        $previous = $q['month']-1;

        // $q['month'] 値が一桁の場合、前に0を追加します
        $q['month'] = str_pad($previous, 2, "0", STR_PAD_LEFT);
    
        $qry = $this->sql->select("receipt_data")->where(array(
            "employee_idx" => $q['employee_idx'],
            new Expression("left(wdate,7)='" . $q['dates'] . "-" . $q['month'] . "'")
        ));
    
    
        $res = $this->sql->prepareStatementForSqlObject($qry)->execute();
        $rr = [];
        foreach ($res as $r) {
            $rr[] = $r;
        }
        return $rr;
    }
    


    public function getTaxInfo($q){
        $qry=$this->sql->select("master_tax_detail")->where(array(
            "employee_idx"=>$q['employee_idx'],
            "tax_year"=>$q['dates'],
            "end_date"=>"",
        ));
        $res = $this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        return $res;
    }

    public function setSalaryDataStatus($q){
        $qry=$this->sql->update("master_tax")->set(array("month_".$q['month']."_check"=>date("Y-m-d H:i:s")))->where(array("start_year"=>$q['year']));
        return $this->sql->prepareStatementForSqlObject($qry)->execute();
    }

    public function getSalaryDataList($q)
    {
        $qry = $this->sql->select("employee_salarydata_detail")
            ->where(array(
                "year" => $q['dates'],
                "month" => $q['month'],
                "end_date" => "",
            ));
        $qry->join("employee_info_1", "employee_salarydata_detail.employee_idx=employee_info_1.employee_idx", 
            array(
                "employee_no" => "employee_no",
                "employee_name_kanji_1" => "employee_name_kanji_1",
                "employee_name_kanji_2" => "employee_name_kanji_2", 
                "employee_type" => "employee_type",
                "work_status" => "work_status",
            ), "INNER");
        $qry->where(array(
            "employee_info_1.work_status" => 0
        ));
        $qry->join("commute_work_record_monthly",
            new Expression(
                "employee_salarydata_detail.employee_idx=commute_work_record_monthly.employee_idx AND commute_work_record_monthly.reg_date=
                    REPLACE(REPLACE(DATE_SUB(CONCAT(employee_salarydata_detail.year, '-', employee_salarydata_detail.month, '-21'), INTERVAL 1 MONTH), '-21', ''), '-', '')"
            ),
            array("consented_date" => "consented_date"), "LEFT")
        ->order("employee_info_1.depart_code ASC")
        ->order("employee_info_1.position_code ASC")
        ->order("employee_info_1.hire_date ASC")
        ->order("employee_info_1.employee_name_kanji_1 ASC")
        ->order("employee_info_1.employee_name_kanji_2 ASC")
        ->order("employee_info_1.employee_no ASC");
    
        $res = $this->sql->prepareStatementForSqlObject($qry)->execute();
        
        $ret['memberinfo'] = iterator_to_array($res);
        return $ret;
    }
    
    public function getSalaryDataInfo($qa){
        $qa['month']=substr("0".$qa['month'],-2,2);
        $q['dates']=$qa['dates'];
        $q['month']=substr("0".$qa['month'],-2,2);
        $q['employee_idx']=$qa['employee_idx'];

        $change1monthpast = date("Ym",strtotime("-1 months",strtotime($q['dates']."-".substr("0".$q['month'],-2,2))."-01"));
        $q['dates']=substr($change1monthpast,0,4);
        $q['month']=substr($change1monthpast,4,2);


        $qry=$this->sql->select("employee_salarydata_detail")
            ->where(array(
                "employee_salarydata_detail.employee_idx"=>$q['employee_idx'],
                "year"=>$qa['dates'],
                "month"=>$qa['month'],
                "end_date"=>"",
            ));
        $qry->join("employee_info_1","employee_salarydata_detail.employee_idx=employee_info_1.employee_idx",array("employee_no"=>"employee_no","employee_name_kanji_1"=>"employee_name_kanji_1","employee_name_kanji_2"=>"employee_name_kanji_2"),"INNER");
        $chk = $this->sql->prepareStatementForSqlObject($qry)->execute()->current();

        $querydata = array(
            "reg_date"=>$q['dates']."".$q['month'],
            "employee_idx"=>$q['employee_idx'],
            "consent_status"=>"complete",
        );

        $qry=$this->sql->select("commute_work_record_monthly")->where($querydata);

        $row=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();

        $chk['workinfo']=$row;
        
        return $chk;
    }

    public function setSalaryDataInfo($p){
        $qry=$this->sql->select("employee_salarydata_detail")
            ->where(array(
                "employee_idx"=>$p['employee_idx'],
                "year"=>$p['year'],
                "month"=>$p['month'],
                "end_date"=>""
            ));
        $chk = $this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        $data = $p;
        unset($data['actions']);
        if($chk['employee_idx']!=''){
            $fdata['end_date']=date("Y-m-d H:i:s");
            $qry = $this->sql->update("employee_salarydata_detail")->set($fdata)->where(array("employee_idx"=>$p['employee_idx'],"year"=>$p['year'],
                "month"=>$p['month'],"end_date"=>""));
            $this->sql->prepareStatementForSqlObject($qry)->execute();
        }

        $data['start_date']=date("Y-m-d H:i:s");
        $data['end_date']="";
        $qry = $this->sql->insert("employee_salarydata_detail")->values($data);
        return $this->sql->prepareStatementForSqlObject($qry)->execute();
    }

    public function getFakeData(){
        $qry=$this->sql->select("project_info")->where("project_no='".$p['project_no']."'");
        $res=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        return $res;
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


    public function getEmployeeSalary($employee_idx){
        $qry=$this->sql->select("employee_salary_info")->where(array("employee_idx"=>$employee_idx,"salary_end_date is null"));
        $rows = $this->sql->prepareStatementForSqlObject($qry)->execute()->current();

        $qry=$this->sql->select("master_salary_masterdata")->where(array("grade_id"=>$rows['grade_id'],"class_id"=>$rows['class_id'],"rank_id"=>$rows['rank_id'],"salary_end_date is null"));
        $rows['detail'] = $this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        return $rows;
    }

    public function setRankorderDate($employee_idx){
        $qry=$this->sql->update("employee_salary_info")->set(array("sended_order_date"=>date("Y-m-d H:i:s")))->where(array("employee_idx"=>$employee_idx,"salary_end_date is null"));
        $this->sql->prepareStatementForSqlObject($qry)->execute();
    }
    public function getSalaryLevelMaster(){
        $qry=$this->sql->select("master_salary_level")->order("grade_id asc");
        return $this->sql->prepareStatementForSqlObject($qry)->execute();
    }
    public function getSalaryClassMaster(){
        $qry=$this->sql->select("master_salary_class")->order("class_id asc");
        return $this->sql->prepareStatementForSqlObject($qry)->execute();
    }

    public function resetAppPassword($employee_idx){
        $qry=$this->sql->update("employee_info_app")->set(array("password"=>"gngs1234"))->where("employee_idx='".$employee_idx."'");
        return $this->sql->prepareStatementForSqlObject($qry)->execute();
    }

    public function getProjectList($p){
        $qry=$this->sql->select("project_info");
        if($p['cng_sort']!=''){
            switch($p['cng_sort']){
                case "end_asc": $qry->order("end_date asc");
                case "start_desc": $qry->order("end_date desc");
                case "start_asc": $qry->order("start_date");
                default: $qry->order("end_date desc");
            }
        }else{
            $qry->order("end_date desc");
        }
        $qry->order("project_name desc");

        if($p['cng_open']=='opened'){
            $qry->where("(end_date>='".date("Ymd")."' || end_date is null || end_date='') and record_status=0");
        }else if($p['cng_open']=='closed'){
            $qry->where("end_date<'".date("Ymd")."' and record_status=0");
        }

        $qry->where(array("record_status"=>"0"));
        $res=$this->sql->prepareStatementForSqlObject($qry)->execute();
        $rr=[];
        foreach($res as $r){
            $qry=$this->sql->select("project_history")->where("project_no='".$r['project_no']."' and end_date>'".date("Ymd")."'");
            $qry->join("employee_info_1","project_history.employee_idx=employee_info_1.employee_idx",array("employee_name"=>new Expression("concat(employee_name_kanji_1,' ',employee_name_kanji_2)")),"LEFT");
            $chks=$this->sql->prepareStatementForSqlObject($qry)->execute();
            $cc=[];
            foreach($chks as $c){
                $cc[]=$c;
            }
            $r['inside_member']=$cc;
            $r['inside_member_nums']=sizeof($cc);
            $rr[]=$r;
        }
        return $rr;
    }
    public function getProjectInfo($p){
        $qry=$this->sql->select("project_info")->where("project_no='".$p['project_no']."'");
        $res=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();

        $qry=$this->sql->select("project_history")->where("project_no='".$res['project_no']."' and end_date>'".date("Ymd")."'");
        $qry->join("employee_info_1","project_history.employee_idx=employee_info_1.employee_idx",array("employee_name"=>new Expression("concat(employee_name_kanji_1,' ',employee_name_kanji_2)")),"LEFT");
        $chks=$this->sql->prepareStatementForSqlObject($qry)->execute();
        $cc=[];
        foreach($chks as $c){
            $cc[]=$c;
        }
        $res['inside_member']=$cc;
        $res['inside_member_nums']=sizeof($cc);

        return $res;
    }
    public function setProjectInfo($p){
        $data['project_name']=$p['project_name'];
        $data['start_date']=$p['start_date'];
        $data['end_date']=$p['end_date'];
        $data['postal_code']=$p['postal_code'];
        $data['address_1']=$p['address_1'];
        $data['address_2']=$p['address_2'];
        $data['project_work']=$p['project_work'];
        $data['project_place']=$p['project_place'];
        $data['work_start_time']=$p['work_start_time'];
        $data['work_end_time']=$p['work_end_time'];
        $data['work_min_time']=$p['work_min_time'];
        $data['work_max_time']=$p['work_max_time'];
        $data['work_pay_unit']=$p['work_pay_unit'];
        $data['break_start_time']=$p['break_start_time'];
        $data['break_end_time']=$p['break_end_time'];
        $data['break_start_time_2']=$p['break_start_time_2'];
        $data['break_end_time_2']=$p['break_end_time_2'];
        $data['break_start_time_3']=$p['break_start_time_3'];
        $data['break_end_time_3']=$p['break_end_time_3'];
        $data['break_start_time_4']=$p['break_start_time_4'];
        $data['break_end_time_4']=$p['break_end_time_4'];
        $data['company_name']=$p['company_name'];
        $data['client_code']=$p['client_code'];
        $data['client_person']=$p['client_person'];
        $data['client_email']=$p['client_email'];
        $data['client_tel']=$p['client_tel'];
        $data['work_skill_1']=$p['work_skill_1'];
        $data['work_skill_2']=$p['work_skill_2'];
        $data['work_skill_3']=$p['work_skill_3'];
        $data['work_skill_4']=$p['work_skill_4'];
        $data['work_skill_5']=$p['work_skill_5'];
        $data['work_skill_6']=$p['work_skill_6'];
        $data['work_skill_7']=$p['work_skill_7'];
        $data['work_skill_8']=$p['work_skill_8'];
        $data['work_skill_9']=$p['work_skill_9'];
        $data['work_skill_10']=$p['work_skill_10'];
        $data['pg_skill_1']=$p['pg_skill_1'];
        $data['pg_skill_2']=$p['pg_skill_2'];
        $data['pg_skill_3']=$p['pg_skill_3'];
        $data['pg_skill_4']=$p['pg_skill_4'];
        $data['pg_skill_5']=$p['pg_skill_5'];
        $data['pg_skill_6']=$p['pg_skill_6'];
        $data['pg_skill_7']=$p['pg_skill_7'];
        $data['pg_skill_8']=$p['pg_skill_8'];
        $data['pg_skill_9']=$p['pg_skill_9'];
        $data['pg_skill_10']=$p['pg_skill_10'];
        $data['md_skill_1']=$p['md_skill_1'];
        $data['md_skill_2']=$p['md_skill_2'];
        $data['md_skill_3']=$p['md_skill_3'];
        $data['md_skill_4']=$p['md_skill_4'];
        $data['md_skill_5']=$p['md_skill_5'];
        $data['md_skill_6']=$p['md_skill_6'];
        $data['md_skill_7']=$p['md_skill_7'];
        $data['md_skill_8']=$p['md_skill_8'];
        $data['md_skill_9']=$p['md_skill_9'];
        $data['md_skill_10']=$p['md_skill_10'];
        $data['os_skill_1']=$p['os_skill_1'];
        $data['os_skill_2']=$p['os_skill_2'];
        $data['os_skill_3']=$p['os_skill_3'];
        $data['os_skill_4']=$p['os_skill_4'];
        $data['os_skill_5']=$p['os_skill_5'];
        $data['os_skill_6']=$p['os_skill_6'];
        $data['os_skill_7']=$p['os_skill_7'];
        $data['os_skill_8']=$p['os_skill_8'];
        $data['os_skill_9']=$p['os_skill_9'];
        $data['os_skill_10']=$p['os_skill_10'];
        $data['db_skill_1']=$p['db_skill_1'];
        $data['db_skill_2']=$p['db_skill_2'];
        $data['db_skill_3']=$p['db_skill_3'];
        $data['db_skill_4']=$p['db_skill_4'];
        $data['db_skill_5']=$p['db_skill_5'];
        $data['db_skill_6']=$p['db_skill_6'];
        $data['db_skill_7']=$p['db_skill_7'];
        $data['db_skill_8']=$p['db_skill_8'];
        $data['db_skill_9']=$p['db_skill_9'];
        $data['db_skill_10']=$p['db_skill_10'];
        $data['record_update_date']=date("YmdHis");


        if($p['project_no']!=''){
            $qry=$this->sql->update("project_info")->set($data)->where("project_no='".$p['project_no']."'");
            $this->sql->prepareStatementForSqlObject($qry)->execute();

            if($data['end_date']!=''){
                $qry=$this->sql->select("project_history")->where("project_no='".$p['project_no']."' and end_date>'".$data['end_date']."'");
                $chk=$this->sql->prepareStatementForSqlObject($qry)->execute();
                foreach($chk as $c){
                    $qry=$this->sql->update("project_history")->set(array(
                        "end_date"=>$p['end_date']
                    ))->where($c);
                    $this->sql->prepareStatementForSqlObject($qry)->execute();
                }
            }


            return $p['project_no'];
        }else{
            $data['record_status']='0';
            $qry=$this->sql->insert("project_info")->values($data);
            $this->sql->prepareStatementForSqlObject($qry)->execute();
            $last_idx=$this->adapter->getDriver()->getLastGeneratedValue();
            return $last_idx;
        }
    }
    public function removeProjectInfo($p){
        $qry=$this->sql->update("project_info")->set(array("record_status"=>1))->where("project_no='".$p['project_no']."'");
        return $this->sql->prepareStatementForSqlObject($qry)->execute();
    }






    public function departsChangeName($p){
        $qry=$this->sql->update("master_depart")->set(array("depart_name"=>$p['name']))->where("concat(depart_first_code,depart_second_code,depart_third_code,depart_forth_code)='".$p['idx']."'");
        return $this->sql->prepareStatementForSqlObject($qry)->execute();
    }

    public function departsAddName($p){
        $qry=$this->sql->select("master_depart")->where("left(concat(depart_first_code,depart_second_code,depart_third_code,depart_forth_code),".strlen($s_idx).")='".$s_idx."'")->order("depart_first_code desc")->order("depart_second_code desc")->order("depart_third_code desc")->order("depart_forth_code desc")->limit(1);
        if($p['idx']==''){
            $qry->where("concat(depart_second_code,depart_third_code,depart_forth_code)='000000000'");
            $s_ind=1;
        }else if(strlen($p['idx'])==3){
            $qry->where("concat(depart_first_code)='".$p['idx']."' and concat(depart_third_code,depart_forth_code)='000000'");
            $s_ind=2;
        }else if(strlen($p['idx'])==6){
            $qry->where("concat(depart_first_code,depart_second_code)='".$p['idx']."' and concat(depart_forth_code)='000'");
            $s_ind=3;
        }else{
            $qry->where("concat(depart_first_code,depart_second_code,depart_third_code)='".$p['idx']."'");
            $s_ind=4;
        }
        $chk=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        switch($s_ind){
            case "1":
                $n1=substr("00".(intval($chk['depart_first_code'])+1),-3,3);
                $n2=$chk['depart_second_code'];
                $n3=$chk['depart_third_code'];
                $n4=$chk['depart_forth_code'];
            break;
            case "2":
                $n1=$chk['depart_first_code'];
                $n2=substr("00".(intval($chk['depart_second_code'])+1),-3,3);
                $n3=$chk['depart_third_code'];
                $n4=$chk['depart_forth_code'];
            break;
            case "3":
                $n1=$chk['depart_first_code'];
                $n2=$chk['depart_second_code'];
                $n3=substr("00".(intval($chk['depart_third_code'])+1),-3,3);
                $n4=$chk['depart_forth_code'];
            break;
            case "4":
                $n1=$chk['depart_first_code'];
                $n2=$chk['depart_second_code'];
                $n3=$chk['depart_third_code'];
                $n4=substr("00".(intval($chk['depart_forth_code'])+1),-3,3);
            break;
        }
        $qry=$this->sql->insert("master_depart")->values(array("depart_name"=>$p['name'],"depart_first_code"=>$n1,"depart_second_code"=>$n2,"depart_third_code"=>$n3,"depart_forth_code"=>$n4,"record_status"=>0,"record_update_date"=>date("YmdHis")));
        return $this->sql->prepareStatementForSqlObject($qry)->execute();
    }

    public function departsDeleteName($p){
        switch($p['num']){
            case "1":
                $qry=$this->sql->select("master_depart")->where("depart_first_code='".substr($p['idx'],0,3)."' and depart_second_code!='000'");
                $chk=$this->sql->prepareStatementForSqlObject($qry)->execute();
                if($chk->count()>0){
                    return "insidedepart";
                }
            break;
            case "2":
                $qry=$this->sql->select("master_depart")->where("concat(depart_first_code,depart_second_code)='".substr($p['idx'],0,6)."' and depart_third_code!='000'");
                $chk=$this->sql->prepareStatementForSqlObject($qry)->execute();
                if($chk->count()>0){
                    return "insidedepart";
                }
            break;
            case "3":
                $qry=$this->sql->select("master_depart")->where("concat(depart_first_code,depart_second_code,depart_third_code)='".substr($p['idx'],0,9)."' and depart_forth_code!='000'");
                $chk=$this->sql->prepareStatementForSqlObject($qry)->execute();
                if($chk->count()>0){
                    return "insidedepart";
                }
            break;
        }
        $qry=$this->sql->select("employee_info_1")->where("depart_code='".$p['idx']."'");
        $chk=$this->sql->prepareStatementForSqlObject($qry)->execute();
        if($chk->count()>0){
            return "insidemember";
        }


        $qry=$this->sql->delete("master_depart")->where("concat(depart_first_code,depart_second_code,depart_third_code,depart_forth_code)='".$p['idx']."'");
        $res=$this->sql->prepareStatementForSqlObject($qry)->execute();
        if($res){
            return "OK";
        }else{
            return "FAILED";
        }
    }


    public function getAllDepartList(){
        $qry=$this->sql->select("master_depart")->where("record_status='0'")->order("depart_first_code asc")->order("depart_second_code asc")->order("depart_third_code asc")->order("depart_forth_code asc");
        $res=$this->sql->prepareStatementForSqlObject($qry)->execute();
        $rr=[];
        foreach($res as $r){
            $rr[]=$r;
        }
        return $rr;
    }

    public function getAllDepartMemberList(){
        $qry=$this->sql->select("employee_info_1")->where("work_status!='4' and employee_info_1.record_status='0'")->order("depart_code asc")->order("position_code asc")->order("employee_type asc")->order("hire_date asc")->order("employee_name_kana_1 asc")->order("employee_name_kana_2 asc");
        $qry->join("employee_info_2","employee_info_1.employee_idx=employee_info_2.employee_idx",array("tel"=>new Expression("concat(tel_1,'-',tel_2,'-',tel_3)")),"LEFT");
        $res=$this->sql->prepareStatementForSqlObject($qry)->execute();
        $rr=[];
        foreach($res as $r){
            $rr[]=$r;
        }
        return $rr;
    }

    //Gngs
    public function getAllDepartMemberListWithGngs(){
        $qry=$this->sql->select("employee_info_1")->where("work_status!='4' and employee_info_1.record_status='0' and employee_type!='4'")->order("depart_code asc")->order("position_code asc")->order("employee_name_kana_1 asc")->order("employee_name_kana_2 asc");
        $qry->join("employee_info_2","employee_info_1.employee_idx=employee_info_2.employee_idx",array("tel"=>new Expression("concat(tel_1,'-',tel_2,'-',tel_3)")),"LEFT");
        $res=$this->sql->prepareStatementForSqlObject($qry)->execute();
        $rr=[];
        foreach($res as $r){
            $rr[]=$r;
        }
        return $rr;
    }

    //BP
    public function getAllDepartMemberListWithBp(){
        $qry=$this->sql->select("employee_info_1")->where("work_status!='4' and employee_info_1.record_status='0'
         and employee_type='4'")->order("depart_code asc")->order("position_code asc")->order("employee_name_kana_1 asc")->order("employee_name_kana_2 asc");
        $qry->join("employee_info_2","employee_info_1.employee_idx=employee_info_2.employee_idx",array("tel"=>new Expression("concat(tel_1,'-',tel_2,'-',tel_3)")),"LEFT");
        $res=$this->sql->prepareStatementForSqlObject($qry)->execute();
        $rr=[];
        foreach($res as $r){
            $rr[]=$r;
        }
        return $rr;
    }






    public function settingHolidays($employee_idx,$holidays){
        $uinfo=$this->getEmployeeInfo($employee_idx);
        if($uinfo['data1']['work_status']!='4'){
            $qry=$this->sql->select("holiday_history")->where("employee_idx='".$employee_idx."' and reason_type='".date("Y")."YEAR_HOLIDAY'");
            $rchk=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            if($rchk['wdate']==''){
                $data['holidays_prevyear']=$uinfo['dataapp']['holidays'];
                $data['holidays_prevyear_used']=$uinfo['dataapp']['holidays_used'];
                $data['holidays_prevyear_history']=$uinfo['dataapp']['holidays'];
                $data['holidays_prevyear_used_history']=$uinfo['dataapp']['holidays_used'];
                $presult = $data['holidays_prevyear'];
                $param['config'] = $this->getConfig();
                $runchecker = 0;
                if (isset($param['config']['VACATION_DEFINE']) && is_array($param['config']['VACATION_DEFINE'])) {
                    foreach($param['config']['VACATION_DEFINE'] as $k => $v){
                        if($v > $presult && $runchecker == 0){
                            $runchecker = 1;
                            $presult = $v;
                        }
                    }
                }
                $data['holidays']=$presult;
                $data['holidays_used']=0;
                $qry=$this->sql->update("employee_info_app")->set($data)->where("employee_idx='".$employee_idx."'");
                $this->sql->prepareStatementForSqlObject($qry)->execute();

                $qry=$this->sql->insert("holiday_history")->values(array(
                    "employee_idx"=>$employee_idx,
                    "reason"=>date("Y")."年度の年次休暇付与",
                    "reason_type"=>date("Y")."YEAR_HOLIDAY",
                    "pm"=>"plus",
                    "amount"=>$presult,
                    "wdate"=>date("Y-m-d H:i:s")
                ));
                $this->sql->prepareStatementForSqlObject($qry)->execute();
                // echo "EXECUTED\n";
            }else{
                // echo "ALEADT EXECUTED\n";
            }

        }else{
            // echo "NOT EXECUTED\n";
        }
    }


    public function settingHolidaysSummer($employee_idx,$summer){
        $uinfo=$this->getEmployeeInfo($employee_idx);
        if($uinfo['data1']['work_status']!='4'){
            $qry=$this->sql->select("holiday_history")->where("employee_idx='".$employee_idx."' and reason_type='".date("Y")."YEAR_SUMMER_HOLIDAY'");
            $rchk=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            if($rchk['wdate']==''){
                $data['holidays_summer']=$summer;
                $data['holidays_summer_used']=0;
                $qry=$this->sql->update("employee_info_app")->set($data)->where("employee_idx='".$employee_idx."'");
                $this->sql->prepareStatementForSqlObject($qry)->execute();

                if($summer!=0){
                    $qry=$this->sql->insert("holiday_history")->values(array(
                        "employee_idx"=>$employee_idx,
                        "reason"=>date("Y")."年度の夏休暇付与",
                        "reason_type"=>date("Y")."YEAR_SUMMER_HOLIDAY",
                        "pm"=>"plus",
                        "amount"=>$summer,
                        "wdate"=>date("Y-m-d H:i:s")
                    ));
                    $this->sql->prepareStatementForSqlObject($qry)->execute();
                }
                echo "EXECUTED\n";
            }else{
                echo "ALEADT EXECUTED\n";
            }

        }else{
            echo "NOT EXECUTED\n";
        }
    }


    public function settingHolidaysCorpCreated($employee_idx,$corpcreated){
        $uinfo=$this->getEmployeeInfo($employee_idx);
        if($uinfo['data1']['work_status']!='4'){
            $qry=$this->sql->select("holiday_history")->where("employee_idx='".$employee_idx."' and reason_type='".date("Y")."YEAR_CORPCREATED'");
            $rchk=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            if($rchk['wdate']==''){
                $data['holidays_corpcreated']=$corpcreated;
                $data['holidays_corpcreated_used']=0;
                $qry=$this->sql->update("employee_info_app")->set($data)->where("employee_idx='".$employee_idx."'");
                $this->sql->prepareStatementForSqlObject($qry)->execute();

                if($summer!=0){
                    $qry=$this->sql->insert("holiday_history")->values(array(
                        "employee_idx"=>$employee_idx,
                        "reason"=>date("Y")."年度の創立記念日付与",
                        "reason_type"=>date("Y")."YEAR_CORPCREATED",
                        "pm"=>"plus",
                        "amount"=>$corpcreated,
                        "wdate"=>date("Y-m-d H:i:s")
                    ));
                    $this->sql->prepareStatementForSqlObject($qry)->execute();
                }
                echo "EXECUTED\n";
            }else{
                echo "ALEADT EXECUTED\n";
            }

        }else{
            echo "NOT EXECUTED\n";
        }
    }




    public function getEmployeeList($params){
        $qry=$this->sql->select("employee_info_1")->columns(array(
            "lastday"=>new Expression("(select commute_work_record.reg_date from commute_work_record where commute_work_record.employee_idx=employee_info_1.employee_idx order by commute_work_record.reg_date desc limit 1)"),
            "employee_idx"=>"employee_idx",
            "work_status"=>"work_status",
            "company_mail"=>"company_mail",
            "employee_name_kanji_1"=>"employee_name_kanji_1",
            "employee_name_kanji_2"=>"employee_name_kanji_2",
            "employee_name_kana_1"=>"employee_name_kana_1",
            "employee_name_kana_2"=>"employee_name_kana_2",
            "employee_name_eng_1"=>"employee_name_eng_1",
            "employee_name_eng_2"=>"employee_name_eng_2",
            "depart_code"=>"depart_code",
            "position_code"=>"position_code",
            "hire_date"=>"hire_date",
            "employee_type"=>"employee_type",
            "employee_no"=>"employee_no",
        ));
        $qry->order("employee_info_1.depart_code asc")->order("employee_info_1.position_code asc")->order("employee_info_1.hire_date asc")->order("employee_name_kanji_1 asc")->order("employee_name_kanji_2 asc")->order("employee_info_1.employee_no asc");

        // if($params['work_status']!='4'){
        //     $qry->where("(employee_type!=4 or employee_type=4 and depart_code!='') and work_status!=4");
        // }else{
        //     $qry->where("(employee_type!=4 or employee_type=4 and depart_code!='')");
        // }

        if ($params['work_status'] != '4') {
            $qry->where("(employee_info_1.employee_type != 4 OR (employee_info_1.employee_type = 4 AND employee_info_1.depart_code != '')) AND employee_info_1.work_status != 4");
        } else {
            $qry->where("(employee_info_1.employee_type != 4 OR (employee_info_1.employee_type = 4 AND employee_info_1.depart_code != ''))");
        }

        $qry->join("employee_info_2",new Expression("employee_info_1.employee_idx=employee_info_2.employee_idx"),array("gender"=>"gender","birthday"=>"birthday","company_tel_1"=>"company_tel_1","company_tel_2"=>"company_tel_2","company_tel_3"=>"company_tel_3","near_station"=>"near_station","postal_code"=>"postal_code","address_1"=>"address_1","address_2"=>"address_2"),"INNER");
        $qry->join("employee_info_3",new Expression("employee_info_1.employee_idx=employee_info_3.employee_idx"),array("my_number"=>"my_number","my_number_expire"=>"my_number_expire","health_insurance_no"=>"health_insurance_no","health_insurance_date"=>"health_insurance_date","pension_insurance_no"=>"pension_insurance_no","pension_insurance_date"=>"pension_insurance_date","emp_insurance_date"=>"emp_insurance_date","emp_insurance_no"=>"emp_insurance_no","bank_type"=>"bank_type","bank_code"=>"bank_code","branch_code"=>"branch_code"
        ,"bank_number"=>"bank_number","bank_name_kana_1"=>"bank_name_kana_1","bank_name_kana_2"=>"bank_name_kana_2","bank_name_kanji_1"=>"bank_name_kanji_1","bank_name_kanji_2"=>"bank_name_kanji_2"
        ),"INNER");
        $qry->join("employee_info_4",new Expression("employee_info_1.employee_idx=employee_info_4.employee_idx"),array("visa_code"=>"visa_code","nationality"=>"nationality","resident_card"=>"resident_card","resident_expire"=>"resident_expire","resident_card_expire"=>"resident_card_expire","resident_card_name_1"=>"resident_card_name_1","resident_card_name_2"=>"resident_card_name_2","permanent_residency"=>"permanent_residency","passport"=>"passport","passport_expire"=>"passport_expire"),"INNER");

        $qry->join(["md1" =>"master_depart"],new Expression("employee_info_1.depart_code=concat(md1.depart_first_code,md1.depart_second_code,md1.depart_third_code,md1.depart_forth_code)"),array("depart_name"=>"depart_name"),"LEFT");

        $qry->join(["md2"=>"master_depart"],new Expression("left(employee_info_1.depart_code,3)=concat(md2.depart_first_code)"),array("depart_first_name"=>"depart_name"),"LEFT");
        $qry->join(["md3"=>"master_depart"],new Expression("left(employee_info_1.depart_code,6)=concat(md3.depart_first_code,md3.depart_second_code)"),array("depart_second_name"=>"depart_name"),"LEFT");
        $qry->join(["md4"=>"master_depart"],new Expression("left(employee_info_1.depart_code,9)=concat(md4.depart_first_code,md4.depart_second_code,md4.depart_third_code)"),array("depart_third_name"=>"depart_name"),"LEFT");
        $qry->join(["md5"=>"master_depart"],new Expression("left(employee_info_1.depart_code,12)=concat(md5.depart_first_code,md5.depart_second_code,md5.depart_third_code,md5.depart_forth_code)"),array("depart_forth_name"=>"depart_name"),"LEFT");

        $qry->join("master_position",new Expression("employee_info_1.position_code=master_position.position_code"),array("position_name"=>"position_name"),"LEFT");
        $qry->join("master_visa",new Expression("employee_info_4.visa_code = master_visa.visa_code"),array("visa_name" => "visa_name"),"LEFT");
        $qry->join("project_history","employee_info_1.employee_idx=project_history.employee_idx",array("project_start_date"=>"start_date","project_end_date"=>"end_date"),"LEFT");
        // $qry->where("(project_history.end_date>'".date("Ymd")."' or project_history.end_date is null)");

        $qry->join("project_info",new Expression("project_history.project_no=project_info.project_no"),array("project_name"=>"project_name","start_date"=>"start_date","end_date"=>"end_date"),"LEFT");

        $qry->join("employee_info_app",new Expression("employee_info_1.employee_idx=employee_info_app.employee_idx"),array("holidays"=>"holidays","holidays_used"=>"holidays_used","holidays_prevyear"=>"holidays_prevyear","holidays_prevyear_used"=>"holidays_prevyear_used","holidays_summer"=>"holidays_summer","holidays_summer_used"=>"holidays_summer_used"),"LEFT");
        
        $qry->join("employee_salary_info","employee_info_1.employee_idx=employee_salary_info.employee_idx",array("grade_id" => "grade_id","class_id" => "class_id","rank_id" => "rank_id"),"LEFT");
        $qry->join(
            'master_salary_masterdata', 
            new Expression(
                'employee_salary_info.grade_id = master_salary_masterdata.grade_id AND ' . 
                'employee_salary_info.class_id = master_salary_masterdata.class_id AND ' . 
                'employee_salary_info.rank_id = master_salary_masterdata.rank_id'
            ),
            array(
                'salary_base' => 'salary_base', // master_salary_masterdata 테이블에서 grade_id 컬럼
                'salary_timebase' => 'salary_timebase', // master_salary_masterdata 테이블에서 class_id 컬럼
                'master_rank_id' => 'rank_id',   // master_salary_masterdata 테이블에서 rank_id 컬럼
                'salary_end_date' => 'salary_end_date', // master_salary_masterdata에서 salary_end_date 컬럼
            ),
            'LEFT' // LEFT JOIN
        )
        ->where([
            'employee_salary_info.salary_end_date' => null, // employee_salary_info에서 salary_end_date가 null인 조건
            'master_salary_masterdata.salary_end_date' => null, // master_salary_masterdata에서 salary_end_date가 null인 조건
        ]);
        
        $qry->join(
            "employee_salarydata_detail",
            new Expression(
                "employee_info_1.employee_idx = employee_salarydata_detail.employee_idx 
                 AND employee_salarydata_detail.year = ? 
                 AND employee_salarydata_detail.month = ?",
                [(int)$params['dates'], (int)$params['month']]
            ),
            array(
                "total_salary_amount" => "total_salary_amount",
                "total_salary_deduction_amount" => "total_salary_deduction_amount",
                "salary_expense_amount" => "salary_expense_amount",
                "salary_total_social_insurance" => "salary_total_social_insurance",
                "salary_tax_income" => "salary_tax_income",
                "salary_paid_deduction_amount" => "salary_paid_deduction_amount",
                "salary_status" => "salary_status",
                "sending_statement_date" => "sending_statement_date",
            ),
            "LEFT"
        );
        
        $qry->group("employee_info_1.employee_idx");


        if (!empty($params['search_key'])) {
            $search = str_replace(['　', ' '], '', $params['search_key']); // 全角スペースと半角スペース削除
            $qry->where("
                (
                    concat(employee_info_1.employee_name_kanji_1, employee_info_1.employee_name_kanji_2) like '%{$search}%'
                    OR concat(employee_info_1.employee_name_kana_1, employee_info_1.employee_name_kana_2) like '%{$search}%'
                )
            ");
        }


        // if($params['sibori_first']=='' && $params['sibori_second']=='' ){
        //     $qry->where("employee_info_1.employee_type in(1,2,3,4,5)");
        // }
        if (!empty($params['sibori_first']) && !empty($params['sibori_second'])) {
            switch ($params['sibori_first']) {
                case 'gender':
                    $qry->where("employee_info_2.gender = '{$params['sibori_second']}'");
                    break;
        
                case 'employee_type':
                    $qry->where("employee_info_1.employee_type = '{$params['sibori_second']}'");
                    break;
        
                case 'depart_code':
                    $qry->where("employee_info_1.depart_code = '{$params['sibori_second']}'");
                    break;
        
                case 'position_code':
                    $qry->where("master_position.position_name = '{$params['sibori_second']}'");
                    break;
        
                default:

                    break;
            }
        }
        

        $sort = $params['sort'] ?? 'depart_asc';
        $qry->reset('order'); 
        switch ($sort) {
            case 'depart_asc':
                $qry->order("employee_info_1.depart_code asc")
                    ->order("employee_info_1.position_code asc");
                break;
            case 'name_asc':
                $qry->order("employee_info_1.employee_name_kanji_1 asc")
                    ->order("employee_info_1.employee_name_kanji_2 asc");
                break;
            case 'name_desc':
                $qry->order("employee_info_1.employee_name_kanji_1 desc")
                    ->order("employee_info_1.employee_name_kanji_2 desc");
                break;
            case 'hire_year_asc':
                $qry->order("employee_info_1.hire_date asc");
                break;
            case 'hire_year_desc':
                $qry->order("employee_info_1.hire_date desc");
                break;
            default:
                $qry->order("employee_info_1.depart_code asc")
                    ->order("employee_info_1.position_code asc");
                break;
        }

        // if ($params['allload'] == 'yes') {
        //     $ret = $this->sql->prepareStatementForSqlObject($qry)->execute();
        //     $rr = [];
        //     foreach ($ret as $r) {
        //         $qry = $this->sql->select("commute_work_record")
        //             ->where("employee_idx='" . $r['employee_idx'] . "'")
        //             ->order("reg_date desc")
        //             ->limit(1);
        //         $lastrow = $this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        //         $r['lastday'] = $lastrow['reg_date'];
        
        //         // ✅ check_key 계산 추가
        //         $check_key = 0;
        //         $check_keys = [ 'my_number', 'my_number_expire', 'company_tel_1', 'company_tel_2', 'company_tel_3',
        //                         'near_station', 'health_insurance_no', 'health_insurance_date', 'pension_insurance_no',
        //                         'pension_insurance_date', 'emp_insurance_date', 'emp_insurance_no', 'bank_code',
        //                         'branch_code', 'bank_number', 'bank_name_kana_1', 'bank_name_kana_2',
        //                         'bank_name_kanji_1', 'bank_name_kanji_2', 'passport', 'passport_expire',
        //                         'visa_code', 'resident_expire', 'resident_card', 'resident_card_expire',
        //                         'resident_card_name_1', 'resident_card_name_2', 'permanent_residency'
        //                       ];
        //         foreach ($check_keys as $key) {
        //             if (!isset($r[$key]) || trim($r[$key]) === '') {
        //                 $check_key = 1;
        //                 break;
        //             }
        //         }
        //         $r['check_key'] = $check_key;
        
        //         $rr[] = $r;
        //     }
        //     $ret = $rr;
        //     $paginator = new Paginator(new ArrayAdapter($ret));
        //     return $paginator;
        // }


        if($params['allload']=='yes'){
            $ret=$this->sql->prepareStatementForSqlObject($qry)->execute();
            $rr=[];
            foreach($ret as $r){
                $qry=$this->sql->select("commute_work_record")->where("employee_idx='".$r['employee_idx']."'")->order("reg_date desc")->limit(1);
                $lastrow=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
                $r['lastday']=$lastrow['reg_date'];
                $rr[]=$r;
            }
            $ret=$rr;
            // $paginator = new Paginator(new ArrayAdapter($ret));
            return $ret;
        }else{
            $paginatorAdapter = new DbSelect($qry,$this->adapter);
            $return = new Paginator($paginatorAdapter);
            return $return;
        }
    }




    public function getEmployeeListPagingVer($params){
        $qry=$this->sql->select("employee_info_1")->columns(array(
            "lastday"=>new Expression("(select commute_work_record.reg_date from commute_work_record where commute_work_record.employee_idx=employee_info_1.employee_idx order by commute_work_record.reg_date desc limit 1)"),
            "employee_idx"=>"employee_idx",
            "work_status"=>"work_status",
            "company_mail"=>"company_mail",
            "employee_name_kanji_1"=>"employee_name_kanji_1",
            "employee_name_kanji_2"=>"employee_name_kanji_2",
            "employee_name_kana_1"=>"employee_name_kana_1",
            "employee_name_kana_2"=>"employee_name_kana_2",
            "employee_name_eng_1"=>"employee_name_eng_1",
            "employee_name_eng_2"=>"employee_name_eng_2",
            "depart_code"=>"depart_code",
            "position_code"=>"position_code",
            "hire_date"=>"hire_date",
            "employee_type"=>"employee_type",
            "employee_no"=>"employee_no",
        ));
        $qry->order("employee_info_1.depart_code asc")->order("employee_info_1.position_code asc")->order("employee_info_1.hire_date asc")->order("employee_name_kanji_1 asc")->order("employee_name_kanji_2 asc")->order("employee_info_1.employee_no asc");

        // if($params['work_status']!='4'){
        //     $qry->where("(employee_type!=4 or employee_type=4 and depart_code!='') and work_status!=4");
        // }else{
        //     $qry->where("(employee_type!=4 or employee_type=4 and depart_code!='')");
        // }

        if ($params['work_status'] != '4') {
            $qry->where("(employee_info_1.employee_type != 4 OR (employee_info_1.employee_type = 4 AND employee_info_1.depart_code != '')) AND employee_info_1.work_status != 4");
        } else {
            $qry->where("(employee_info_1.employee_type != 4 OR (employee_info_1.employee_type = 4 AND employee_info_1.depart_code != ''))");
        }

        $qry->join("employee_info_2",new Expression("employee_info_1.employee_idx=employee_info_2.employee_idx"),array("gender"=>"gender","birthday"=>"birthday","company_tel_1"=>"company_tel_1","company_tel_2"=>"company_tel_2","company_tel_3"=>"company_tel_3","near_station"=>"near_station","postal_code"=>"postal_code","address_1"=>"address_1","address_2"=>"address_2"),"INNER");
        $qry->join("employee_info_3",new Expression("employee_info_1.employee_idx=employee_info_3.employee_idx"),array("my_number"=>"my_number","my_number_expire"=>"my_number_expire","health_insurance_no"=>"health_insurance_no","health_insurance_date"=>"health_insurance_date","pension_insurance_no"=>"pension_insurance_no","pension_insurance_date"=>"pension_insurance_date","emp_insurance_date"=>"emp_insurance_date","emp_insurance_no"=>"emp_insurance_no","bank_type"=>"bank_type","bank_code"=>"bank_code","branch_code"=>"branch_code"
        ,"bank_number"=>"bank_number","bank_name_kana_1"=>"bank_name_kana_1","bank_name_kana_2"=>"bank_name_kana_2","bank_name_kanji_1"=>"bank_name_kanji_1","bank_name_kanji_2"=>"bank_name_kanji_2"
        ),"INNER");
        $qry->join("employee_info_4",new Expression("employee_info_1.employee_idx=employee_info_4.employee_idx"),array("visa_code"=>"visa_code","nationality"=>"nationality","resident_card"=>"resident_card","resident_expire"=>"resident_expire","resident_card_expire"=>"resident_card_expire","resident_card_name_1"=>"resident_card_name_1","resident_card_name_2"=>"resident_card_name_2","permanent_residency"=>"permanent_residency","passport"=>"passport","passport_expire"=>"passport_expire"),"INNER");

        $qry->join(["md1" =>"master_depart"],new Expression("employee_info_1.depart_code=concat(md1.depart_first_code,md1.depart_second_code,md1.depart_third_code,md1.depart_forth_code)"),array("depart_name"=>"depart_name"),"LEFT");

        $qry->join(["md2"=>"master_depart"],new Expression("left(employee_info_1.depart_code,3)=concat(md2.depart_first_code)"),array("depart_first_name"=>"depart_name"),"LEFT");
        $qry->join(["md3"=>"master_depart"],new Expression("left(employee_info_1.depart_code,6)=concat(md3.depart_first_code,md3.depart_second_code)"),array("depart_second_name"=>"depart_name"),"LEFT");
        $qry->join(["md4"=>"master_depart"],new Expression("left(employee_info_1.depart_code,9)=concat(md4.depart_first_code,md4.depart_second_code,md4.depart_third_code)"),array("depart_third_name"=>"depart_name"),"LEFT");
        $qry->join(["md5"=>"master_depart"],new Expression("left(employee_info_1.depart_code,12)=concat(md5.depart_first_code,md5.depart_second_code,md5.depart_third_code,md5.depart_forth_code)"),array("depart_forth_name"=>"depart_name"),"LEFT");

        $qry->join("master_position",new Expression("employee_info_1.position_code=master_position.position_code"),array("position_name"=>"position_name"),"LEFT");
        $qry->join("master_visa",new Expression("employee_info_4.visa_code = master_visa.visa_code"),array("visa_name" => "visa_name"),"LEFT");
        $qry->join("project_history","employee_info_1.employee_idx=project_history.employee_idx",array("project_start_date"=>"start_date","project_end_date"=>"end_date"),"LEFT");
        // $qry->where("(project_history.end_date>'".date("Ymd")."' or project_history.end_date is null)");

        $qry->join("project_info",new Expression("project_history.project_no=project_info.project_no"),array("project_name"=>"project_name","start_date"=>"start_date","end_date"=>"end_date"),"LEFT");

        $qry->join("employee_info_app",new Expression("employee_info_1.employee_idx=employee_info_app.employee_idx"),array("holidays"=>"holidays","holidays_used"=>"holidays_used","holidays_prevyear"=>"holidays_prevyear","holidays_prevyear_used"=>"holidays_prevyear_used","holidays_summer"=>"holidays_summer","holidays_summer_used"=>"holidays_summer_used"),"LEFT");
        
        $qry->join("employee_salary_info","employee_info_1.employee_idx=employee_salary_info.employee_idx",array("grade_id" => "grade_id","class_id" => "class_id","rank_id" => "rank_id"),"LEFT");
        $qry->join(
            'master_salary_masterdata', 
            new Expression(
                'employee_salary_info.grade_id = master_salary_masterdata.grade_id AND ' . 
                'employee_salary_info.class_id = master_salary_masterdata.class_id AND ' . 
                'employee_salary_info.rank_id = master_salary_masterdata.rank_id'
            ),
            array(
                'salary_base' => 'salary_base', // master_salary_masterdata 테이블에서 grade_id 컬럼
                'salary_timebase' => 'salary_timebase', // master_salary_masterdata 테이블에서 class_id 컬럼
                'master_rank_id' => 'rank_id',   // master_salary_masterdata 테이블에서 rank_id 컬럼
                'salary_end_date' => 'salary_end_date', // master_salary_masterdata에서 salary_end_date 컬럼
            ),
            'LEFT' // LEFT JOIN
        )
        ->where([
            'employee_salary_info.salary_end_date' => null, // employee_salary_info에서 salary_end_date가 null인 조건
            'master_salary_masterdata.salary_end_date' => null, // master_salary_masterdata에서 salary_end_date가 null인 조건
        ]);
        
        $qry->join(
            "employee_salarydata_detail",
            new Expression(
                "employee_info_1.employee_idx = employee_salarydata_detail.employee_idx 
                 AND employee_salarydata_detail.year = ? 
                 AND employee_salarydata_detail.month = ?",
                [(int)$params['dates'], (int)$params['month']]
            ),
            array(
                "total_salary_amount" => "total_salary_amount",
                "total_salary_deduction_amount" => "total_salary_deduction_amount",
                "salary_expense_amount" => "salary_expense_amount",
                "salary_total_social_insurance" => "salary_total_social_insurance",
                "salary_tax_income" => "salary_tax_income",
                "salary_paid_deduction_amount" => "salary_paid_deduction_amount",
                "salary_status" => "salary_status",
                "sending_statement_date" => "sending_statement_date",
            ),
            "LEFT"
        );
        
        $qry->group("employee_info_1.employee_idx");


        if (!empty($params['search_key'])) {
            $search = str_replace(['　', ' '], '', $params['search_key']); // 全角スペースと半角スペース削除
            $qry->where("
                (
                    concat(employee_info_1.employee_name_kanji_1, employee_info_1.employee_name_kanji_2) like '%{$search}%'
                    OR concat(employee_info_1.employee_name_kana_1, employee_info_1.employee_name_kana_2) like '%{$search}%'
                )
            ");
        }


        // if($params['sibori_first']=='' && $params['sibori_second']=='' ){
        //     $qry->where("employee_info_1.employee_type in(1,2,3,4,5)");
        // }
        if (!empty($params['sibori_first']) && !empty($params['sibori_second'])) {
            switch ($params['sibori_first']) {
                case 'gender':
                    $qry->where("employee_info_2.gender = '{$params['sibori_second']}'");
                    break;
        
                case 'employee_type':
                    $qry->where("employee_info_1.employee_type = '{$params['sibori_second']}'");
                    break;
        
                case 'depart_code':
                    $qry->where("employee_info_1.depart_code = '{$params['sibori_second']}'");
                    break;
        
                case 'position_code':
                    $qry->where("master_position.position_name = '{$params['sibori_second']}'");
                    break;
        
                default:

                    break;
            }
        }
        

        $sort = $params['sort'] ?? 'depart_asc';
        $qry->reset('order'); 
        switch ($sort) {
            case 'depart_asc':
                $qry->order("employee_info_1.depart_code asc")
                    ->order("employee_info_1.position_code asc");
                break;
            case 'name_asc':
                $qry->order("employee_info_1.employee_name_kana_1 asc")
                    ->order("employee_info_1.employee_name_kana_2 asc");
                break;
            case 'name_desc':
                $qry->order("employee_info_1.employee_name_kana_1 desc")
                    ->order("employee_info_1.employee_name_kana_2 desc");
                break;
            case 'hire_year_asc':
                $qry->order("employee_info_1.hire_date asc");
                break;
            case 'hire_year_desc':
                $qry->order("employee_info_1.hire_date desc");
                break;
            default:
                $qry->order("employee_info_1.depart_code asc")
                    ->order("employee_info_1.position_code asc");
                break;
        }

        if ($params['allload'] == 'yes') {
            $ret = $this->sql->prepareStatementForSqlObject($qry)->execute();
            $rr = [];
            foreach ($ret as $r) {
                $qry = $this->sql->select("commute_work_record")
                    ->where("employee_idx='" . $r['employee_idx'] . "'")
                    ->order("reg_date desc")
                    ->limit(1);
                $lastrow = $this->sql->prepareStatementForSqlObject($qry)->execute()->current();
                $r['lastday'] = $lastrow['reg_date'];
        
                // ✅ check_key 계산 추가
                $check_key = 0;
                $check_keys = [ 'my_number', 'my_number_expire', 'company_tel_1', 'company_tel_2', 'company_tel_3',
                                'near_station', 'health_insurance_no', 'health_insurance_date', 'pension_insurance_no',
                                'pension_insurance_date', 'emp_insurance_date', 'emp_insurance_no', 'bank_code',
                                'branch_code', 'bank_number', 'bank_name_kana_1', 'bank_name_kana_2',
                                'bank_name_kanji_1', 'bank_name_kanji_2', 'passport', 'passport_expire',
                                'visa_code', 'resident_expire', 'resident_card', 'resident_card_expire',
                                'resident_card_name_1', 'resident_card_name_2', 'permanent_residency'
                              ];
                foreach ($check_keys as $key) {
                    if (!isset($r[$key]) || trim($r[$key]) === '') {
                        $check_key = 1;
                        break;
                    }
                }
                $r['check_key'] = $check_key;
        
                $rr[] = $r;
            }
            $ret = $rr;
            $paginator = new Paginator(new ArrayAdapter($ret));
            return $paginator;
        }
    }

    public function getEmployeeInfoSimple($idx){
        $qry=$this->sql->select("employee_info_1")->where("employee_idx='".$idx."'");
        $res=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        return $res;
    }


    public function getEmployeeInfo($idx){
        $qry=$this->sql->select("employee_info_1")->where("employee_idx='".$idx."'");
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





        $qry=$this->sql->select("employee_info_1")->where("employee_idx='".$idx."'");
        $res=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        $ret['data1']=$res;
        $qry=$this->sql->select("employee_info_2")->where("employee_idx='".$idx."'");
        $res=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        $ret['data2']=$res;
        $qry=$this->sql->select("employee_info_3")->where("employee_idx='".$idx."'");
        $res=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        $ret['data3']=$res;
        $qry=$this->sql->select("employee_info_4")->where("employee_idx='".$idx."'");
        $res=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        $ret['data4']=$res;

        for($i=1;$i<=5;$i++){
            $qry=$this->sql->select("employee_info_1")->columns(array("depart_code"=>"depart_code","consent_name"=>new Expression("concat(employee_name_kanji_1,' ',employee_name_kanji_2)")))->where("employee_idx='".$ret['data1']['mid_consent_id_'.$i]."'");
            $res2=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            $ret['data1']['mid_consent_group_'.$i]=$res2['depart_code'];
            $ret['data1']['mid_consent_name_'.$i]=$res2['consent_name'];
        }
        for($i=1;$i<=5;$i++){
            $qry=$this->sql->select("employee_info_1")->columns(array("depart_code"=>"depart_code","consent_name"=>new Expression("concat(employee_name_kanji_1,' ',employee_name_kanji_2)")))->where("employee_idx='".$ret['data1']['last_consent_id_'.$i]."'");
            $res2=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            $ret['data1']['last_consent_group_'.$i]=$res2['depart_code'];
            $ret['data1']['last_consent_name_'.$i]=$res2['consent_name'];
        }

        $qry=$this->sql->select("master_visa")->where("visa_code='".$ret['data4']['visa_code']."'");
        $res=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        $ret['data4']['visa_name']=$res['visa_name'];

        $qry=$this->sql->select("employee_info_5")->where("employee_idx='".$idx."'");
        $res=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        $ret['data5']=$res;

        $qry=$this->sql->select("employee_info_app")->where("employee_idx='".$idx."'");
        $res=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        $ret['dataapp']=$res;

        $qry=$this->sql->select("app_version");
        $resrow=$this->sql->prepareStatementForSqlObject($qry)->execute();
        $res=[];
        foreach($resrow as $restemp){
            $res[]=$restemp;
        }
        $ret['now_app_version']=$res;


        $ret['depart_1']=substr($ret['data1']['depart_code'],0,3);
        $qry=$this->sql->select("master_depart")->where("depart_first_code='".$ret['depart_1']."'");
        $res=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        $ret['depart_name']=$res['depart_name'];

        $ret['depart_2']=substr($ret['data1']['depart_code'],3,3);
        $qry=$this->sql->select("master_depart")->where("depart_first_code='".$ret['depart_1']."' and depart_second_code='".$ret['depart_2']."'");
        $res=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        if($res['depart_name']!=''){
            $ret['depart_name'].=" ".$res['depart_name'];
        }

        $ret['depart_3']=substr($ret['data1']['depart_code'],6,3);
        if($ret['depart_3']!='000'){
            $qry=$this->sql->select("master_depart")->where("depart_first_code='".$ret['depart_1']."' and depart_second_code='".$ret['depart_2']."' and depart_third_code='".$ret['depart_3']."'");
            $res=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            if($res['depart_name']!=''){
                $ret['depart_name'].=" ".$res['depart_name'];
            }
        }
        $ret['depart_4']=substr($ret['data1']['depart_code'],-3,3);
        if($ret['depart_4']!='000'){
            $qry=$this->sql->select("master_depart")->where("depart_first_code='".$ret['depart_1']."' and depart_second_code='".$ret['depart_2']."' and depart_third_code='".$ret['depart_3']."' and depart_forth_code='".$ret['depart_4']."'");
            $res=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            if($res['depart_name']!=''){
                $ret['depart_name'].=" ".$res['depart_name'];
            }
        }

        $qry=$this->sql->select("master_position")->where("position_code='".$ret['data1']['position_code']."'");
        $res=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        $ret['position_name']=$res['position_name'];

        if($ret['data1']['group_owner']=='y'){
            $ret['position_addname']=" <span class='badge badge-success'>グループ統括</span>";
        }
        if($ret['data1']['team_manager']=='y'){
            $ret['position_addname'].=" <span class='badge badge-primary'>チームマネージャー</span>";
        }


        $j=0;
        $project=[];
        $qry=$this->sql->select("project_history")->where("employee_idx='".$ret['data1']['employee_idx']."'");
        $chks_row=$this->sql->prepareStatementForSqlObject($qry)->execute();
        foreach($chks_row as $chks){
            if($chks['end_date']>=date("Ymd")){
                $qry=$this->sql->select("project_info")->where("project_no='".$chks['project_no']."'");
                $proj=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
                $project[$j]['project_no']=$proj['project_no'];
                $project[$j]['name']=$proj['project_name'];
                $project[$j]['start']=$chks['start_date'];
                $project[$j]['end']=$chks['end_date'];
                $j++;
            }
        }
        // print_r($project);
        $ret['project']=$project;

        $j=0;
        $consent=[];
        for($i=1;$i<=5;$i++){
            if($ret['data1']['mid_consent_id_'.$i]!=''){
                $qry=$this->sql->select("employee_info_1")->where("employee_idx='".$ret['data1']['mid_consent_id_'.$i]."'");
                $chks=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
                $consent[$j]['name']=$chks['employee_name_kanji_1']." ".$chks['employee_name_kanji_2'];
                $consent[$j]['employee_idx']=$chks['employee_idx'];
                $j++;
            }
        }
        $ret['mid_consent']=$consent;

        $j=0;
        $consent=[];
        for($i=1;$i<=5;$i++){
            if($ret['data1']['last_consent_id_'.$i]!=''){
                $qry=$this->sql->select("employee_info_1")->where("employee_idx='".$ret['data1']['last_consent_id_'.$i]."'");
                $chks=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
                $consent[$j]['name']=$chks['employee_name_kanji_1']." ".$chks['employee_name_kanji_2'];
                $consent[$j]['employee_idx']=$chks['employee_idx'];
                $j++;
            }
        }
        $ret['last_consent']=$consent;


//        $ret['badge']=\Batch\Model\PushTable::getBadgeNums($ret['data1']['company_mail']);


        return $ret;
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
        $qry->where("record_status='0'");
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
        $rr=[];
        foreach($res as $r){
            $rr[]=$r;
        }
        return $rr;
    }

    public function getEmployeeListFromDepartNo($g1){
        $qry=$this->sql->select("employee_info_1")->where("depart_code='".$g1."'");
        $qry->columns(array(
            "name_kanji"=>new Expression("concat(employee_name_kanji_1,' ',employee_name_kanji_2)"),
            "employee_idx"=>"employee_idx"));
        $qry->where("work_status!='4' and record_status='0'");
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

    public function encryptData($data, $key) {
        $cipher = "AES-256-CBC";
        $iv = openssl_random_pseudo_bytes(openssl_cipher_iv_length($cipher));
        $encrypted = openssl_encrypt($data, $cipher, $key, 0, $iv);
        return base64_encode($iv . $encrypted);
    }
    

    public function saveEmployeeDataStep1($s){
        $param['config'] = $this->getConfig();
        $encryptionKey = $param['config']['encryptionKey'];			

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
        // if($s['position_code']==''){
            if($s['position']!=''){
                $s['position_code']=$s['position'];
            }
        // }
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
            /*20241011追加ー勤怠管理画面から表示・非表示するため*/
            "kintai_check"=>$s['kintai_check'],
            "record_update_date"=>date("YmdHis"),
        );
        if (!empty($s['useless_checkbox']) && $s['useless_checkbox'] === "on") {
            $data1["hire_date"] = "";
            $data1["hire_start_date"] = "";
            $data1["hire_end_date"] = "";
        }

        if($s['employee_idx']==''){
            $qry=$this->sql->insert("employee_info_1")->values($data1);
            $res=$this->sql->prepareStatementForSqlObject($qry)->execute();
            $last_idx=$this->adapter->getDriver()->getLastGeneratedValue();
        }else{
            $qry=$this->sql->update("employee_info_1")->set($data1)->where("employee_idx='".$s['employee_idx']."'");
            try{
                $res=$this->sql->prepareStatementForSqlObject($qry)->execute();

            }catch (\PDOException $e) {
                echo $e->getMessage()."<br/>".$e->getFile().'@'.strval($e->getLine())."<br/>".strval($e->getCode());
            }
        }

        // echo "d";print_r($s);

       if($s['gender_open']==''){$s['gender_open']='0';}
        if($s['birthday_open']==''){$s['birthday_open']='0';}
        if($s['tel_open']==''){$s['tel_open']='0';}
        if($s['address_open']==''){$s['address_open']='0';}
        if($s['near_station_open']==''){$s['near_station_open']='0';}
        if($s['married_open']==''){$s['married_open']='0';}
        // if($s['birthday']==''){
            if($s['birthday_y']!=''){
                $s['birthday']=$s['birthday_y'].substr("0".$s['birthday_m'],-2,2).substr("0".$s['birthday_d'],-2,2);
            }
        // }
        // if($s['postal_code']==''){
            if($s['postal_code_1']!=''){
                $s['postal_code']=$s['postal_code_1'].$s['postal_code_2'];
            }
        // }
        $data2=array(
            "gender"=>$s['gender'],
            "gender_open"=>$s['gender_open'],
            "birthday"=>$s['birthday'],
            "birthday_open"=>$s['birthday_open'],
            "tel_1"=>$s['tel_1'],
            "tel_2"=>$s['tel_2'],
            "tel_3"=>$s['tel_3'],
            "company_tel_1"=>$s['company_tel_1'],
            "company_tel_2"=>$s['company_tel_2'],
            "company_tel_3"=>$s['company_tel_3'],
            "same_tel"=>$s['same_tel'],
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
        // echo "e";print_r($s);
        if($s['employee_idx']==''){
            $data2['employee_idx']=$last_idx;
            $qry=$this->sql->insert("employee_info_2")->values($data2);
            $res=$this->sql->prepareStatementForSqlObject($qry)->execute();
        }else{
            $qry=$this->sql->update("employee_info_2")->set($data2)->where("employee_idx='".$s['employee_idx']."'");
            $res=$this->sql->prepareStatementForSqlObject($qry)->execute();
        }

        // echo "f";

        if($s['emp_insurance_date_y1']!=''){
        // echo "fx1";
            $se='';switch($s['emp_insurance_date_y1']){
                case "R":$se.="令和";break;
                case "H":$se.="平成";break;
                case "S":$se.="昭和";break;
            }
        // echo "fx2:(".$se.$s['emp_insurance_date_y2']."年)";
            $se=$this->seireki($se.$s['emp_insurance_date_y2']."年");
        // echo "fx3";
            $se.=substr("0".$s['emp_insurance_date_m'],-2,2).substr("0".$s['emp_insurance_date_d'],-2,2);
        // echo "fx4";
            $s['emp_insurance_date']=$se;
        }

        // echo "f1\n";
        if($s['health_insurance_date_y1']!=''){
        // echo "f11\n";
            $se='';switch($s['health_insurance_date_y1']){
                case "R":$se.="令和";break;
                case "H":$se.="平成";break;
                case "S":$se.="昭和";break;
            }
        // echo "f12\n";
            $se=$this->seireki($se.$s['health_insurance_date_y2']."年");
        // echo "f13\n";
            $se.=substr("0".$s['health_insurance_date_m'],-2,2).substr("0".$s['health_insurance_date_d'],-2,2);
        // echo "f14\n";
            $s['health_insurance_date']=$se;
        }
        if($s['pension_insurance_date_y1']!=''){
            // echo "f11\n";
                $se='';switch($s['pension_insurance_date_y1']){
                    case "R":$se.="令和";break;
                    case "H":$se.="平成";break;
                    case "S":$se.="昭和";break;
                }
            // echo "f12\n";
                $se=$this->seireki($se.$s['pension_insurance_date_y2']."年");
            // echo "f13\n";
                $se.=substr("0".$s['pension_insurance_date_m'],-2,2).substr("0".$s['pension_insurance_date_d'],-2,2);
            // echo "f14\n";
                $s['pension_insurance_date']=$se;
            }


        if($s['my_number_1']!=''){
            $s['my_number']=$s['my_number_1'].$s['my_number_2'].$s['my_number_3'].$s['my_number_4'];
        }
        if($s['emp_insurance_no_1']!=''){
            $s['emp_insurance_no']=$s['emp_insurance_no_1'].$s['emp_insurance_no_2'].$s['emp_insurance_no_3'];
        }
        if($s['health_insurance_no_1']==''){$s['health_insurance_no_1']='19421337';}
        if($s['health_insurance_no_1']!=''){
            $s['health_insurance_no']=$s['health_insurance_no_1'].$s['health_insurance_no_2'].$s['health_insurance_no_3'];
        }
        if($s['pension_insurance_no_1']!=''){
            $s['pension_insurance_no']=$s['pension_insurance_no_1'].$s['pension_insurance_no_2'];
        }
        if($s['my_number_expire_y']!=''){
            $s['my_number_expire']=$s['my_number_expire_y'].$s['my_number_expire_m'].$s['my_number_expire_d'];
        }
        // echo "f2\n";


        $data3=array(
            "bank_code"=>$s['bank_code'],
            "branch_code"=>$s['branch_code'],
            "bank_type"=>$s['bank_type'],
            "bank_number"=>$s['bank_number'],
            "bank_name_kana_1"=>$s['bank_name_kana_1'],
            "bank_name_kana_2"=>$s['bank_name_kana_2'],
            "bank_name_kanji_1"=>$s['bank_name_kanji_1'],
            "bank_name_kanji_2"=>$s['bank_name_kanji_2'],
            "my_number"=>$this->encryptData($s['my_number'],$encryptionKey),
            "my_number_expire"=>$s['my_number_expire'],
            "emp_insurance_date"=>$s['emp_insurance_date'],
            "emp_insurance_no"=>$s['emp_insurance_no'],
            "pension_insurance_date"=>$s['pension_insurance_date'],
            "pension_insurance_no"=>$s['pension_insurance_no'],
            "health_insurance_date"=>$s['health_insurance_date'],
            "health_insurance_no"=>$s['health_insurance_no'],
            "record_status"=>"0",
            "record_update_date"=>date("YmdHis"),
        );
        // print_r($s);
        // exit;
        // echo "g";print_r($s);

        if($s['employee_idx']==''){
            $data3['employee_idx']=$last_idx;
            $qry=$this->sql->insert("employee_info_3")->values($data3);
            $res=$this->sql->prepareStatementForSqlObject($qry)->execute();
        }else{
            $qry=$this->sql->update("employee_info_3")->set($data3)->where("employee_idx='".$s['employee_idx']."'");
            $res=$this->sql->prepareStatementForSqlObject($qry)->execute();
        }

        // if($s['resident_expire']==''){
            if($s['resident_expire_y']!=''){
                $s['resident_expire']=$s['resident_expire_y'].$s['resident_expire_m'].$s['resident_expire_d'];
            }
        // }
        // if($s['resident_apply']==''){
            if($s['resident_apply_y']!=''){
                $s['resident_apply']=$s['resident_apply_y'].$s['resident_apply_m'].$s['resident_apply_d'];
            }
        // }
        // if($s['resident_card_expire']==''){
            if($s['resident_card_expire_y']!=''){
                $s['resident_card_expire']=$s['resident_card_expire_y'].$s['resident_card_expire_m'].$s['resident_card_expire_d'];
            }
            if($s['resident_card_1']!=''){
                $s['resident_card']=$s['resident_card_1'].$s['resident_card_2'].$s['resident_card_3'];
            }

        // }
        // if($s['resident_card']==''){
            if($s['passport_expire_y']!=''){
                $s['passport_expire']=$s['passport_expire_y'].$s['passport_expire_m'].$s['passport_expire_d'];
            }
        // }
        $data4=array(
            "nationality"=>$s['nationality'],
            "visa_code"=>$s['visa_code'],
            "resident_expire"=>$s['resident_expire'],
            "passport"=>$s['passport'],
            "passport_expire"=>$s['passport_expire'],
            "resident_apply"=>$s['resident_apply'],
            "resident_card" =>$this->encryptData($s['resident_card'], $encryptionKey),  // 🔒 암호화
            "resident_card_expire"=>$s['resident_card_expire'],
            "resident_card_name_1"=>$s['resident_card_name_1'],
            "resident_card_name_2"=>$s['resident_card_name_2'],
            "visa_status"=>$s['visa_status'],
            "permanent_residency" => (isset($s['permanent_residency']) && $s['permanent_residency'] !== '') ? $s['permanent_residency'] : null,
            "record_status"=>"0",
            "record_update_date"=>date("YmdHis"),
        );
        if($s['employee_idx']==''){
            $data4['employee_idx']=$last_idx;
            $qry=$this->sql->insert("employee_info_4")->values($data4);
            $res=$this->sql->prepareStatementForSqlObject($qry)->execute();
        }else{
            $qry=$this->sql->update("employee_info_4")->set($data4)->where("employee_idx='".$s['employee_idx']."'");
            $res=$this->sql->prepareStatementForSqlObject($qry)->execute();
        }
        if($last_idx!=''){
            $s['employee_idx']=$last_idx;
        }


        if($s['employee_idx']==''){
            $qry=$this->sql->insert("employee_salary_info")->values(array("employee_idx"=>$s['employee_idx'],"grade_id"=>$s['grade_id'],"grade_up_date"=>$s['grade_up_date'],"class_id"=>$s['class_id'],"rank_id"=>$s['rank_id'],"salary_start_date"=>date("Y-m-d H:i:s")));
            $this->sql->prepareStatementForSqlObject($qry)->execute();
        }else{
            if($s['employee_type']!='5'){
                $qry=$this->sql->select("employee_salary_info")->where(array("employee_idx"=>$s['employee_idx'],"salary_end_date is null"));
                $chksalary = $this->sql->prepareStatementForSqlObject($qry)->execute()->current();
                if($chksalary['employee_idx']!=''){
                    if(
                        $chksalary['grade_id']!=$s['grade_id'] || 
                        $chksalary['grade_up_date']!=$s['grade_up_date'] || 
                        $chksalary['class_id']!=$s['class_id'] || 
                        $chksalary['rank_id']!=$s['rank_id']
                    ){                    
                        $qry=$this->sql->update("employee_salary_info")->set(array("salary_end_date"=>date("Y-m-d H:i:s")))->where(array("employee_idx"=>$s['employee_idx']));
                        $this->sql->prepareStatementForSqlObject($qry)->execute();
                        $salary_data = array(
                            "employee_idx"    => $s['employee_idx'],
                            "grade_id"        => ($s['grade_id'] === '' ? null : $s['grade_id']),
                            "grade_up_date"   => ($s['grade_up_date'] === '' ? null : $s['grade_up_date']),
                            "class_id"        => ($s['class_id'] === '' ? null : $s['class_id']),
                            "rank_id"         => ($s['rank_id'] === '' ? null : $s['rank_id']),
                            "salary_start_date" => date("Y-m-d H:i:s")
                          );
                          
                        // print_r($salary_data);
                        // if($chksalary['grade_id']!=$s['grade_id'] || $chksalary['grade_up_date']==''){
                        //     $salary_data['grade_up_date']=$s['grade_up_date'];
                        // }else{
                        //     $salary_data['grade_up_date']=$chksalary['grade_up_date'];
                        // }
                        // exit;
                        $qry=$this->sql->insert("employee_salary_info")->values($salary_data);
                        $this->sql->prepareStatementForSqlObject($qry)->execute();
                    }
                }else{
                    $qry = $this->sql->insert("employee_salary_info")->values(array(
                        "employee_idx"      => $s['employee_idx'],
                        "grade_up_date"     => ($s['grade_up_date'] === '' ? null : $s['grade_up_date']),
                        "grade_id"          => ($s['grade_id'] === '' ? null : $s['grade_id']),
                        "class_id"          => ($s['class_id'] === '' ? null : $s['class_id']),
                        "rank_id"           => ($s['rank_id'] === '' ? null : $s['rank_id']),
                        "salary_start_date" => date("Y-m-d H:i:s")
                      ));
                    $this->sql->prepareStatementForSqlObject($qry)->execute();

                }
            }
        }


        $qry=$this->sql->select("employee_info_app")->where("employee_idx='".$last_idx."'");
        $chks=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        if($chks['employee_idx']==''){
            $dataapp['password']='gngs1234';
            $dataapp['employee_idx']=$last_idx;
            $qry=$this->sql->insert("employee_info_app")->values($dataapp);
            $res=$this->sql->prepareStatementForSqlObject($qry)->execute();
        }
        $summer=3;
        if(date("m")>=9 || date("m")<=3){
            $summer=0;
        }
        // $exe_array=$this->config['VACATION_REGISTER'];
        // $recalc_execute=$exe_array[intval(date("m"))];
        // $this->settingHolidays($last_idx,$recalc_execute,$summer);

        $firstVacation = $s['firstVacation'];
        $this->settingHolidays($last_idx,$firstVacation,$summer);

        // echo "h";

        return $s['employee_idx'];
    }



   public function saveEmployeeDataStep4($s){
        // print_r($s);exit;
        if($s['group_owner']==''){$s['group_owner']='n';}
        if($s['team_manager']==''){$s['team_manager']='n';}

        // if($s['depart_code']==''){
            if($s['depart_1']!=''){
                $s['depart_code']=substr($s['depart_1'].$s['depart_2'].$s['depart_3'].$s['depart_4']."0000000000",0,12);
            }
        // }
        // if($s['position_code']==''){
            if($s['position']!=''){
                $s['position_code']=$s['position'];
            }
        // }
        $data1=array(
            "depart_code"=>$s['depart_code'],
            "group_owner"=>$s['group_owner'],
            "team_manager"=>$s['team_manager'],
            "position_code"=>$s['position_code'],
            "record_update_date"=>date("YmdHis"),
        );
        // print_r($data1);exit;
        $qry=$this->sql->update("employee_info_1")->set($data1)->where("employee_idx='".$s['employee_idx']."'");
        $res=$this->sql->prepareStatementForSqlObject($qry)->execute();

        return true;

    }



   public function saveEmployeeDataStep5($s){
        // print_r($s);exit;
        $data1=array(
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
            "record_update_date"=>date("YmdHis"),
        );
        if($s['mid_consent_id_1']==$s['employee_idx']){
            $data1['mid_consent_id_1']=$s['mid_consent_id_2'];
            $data1['mid_consent_id_2']=$s['mid_consent_id_3'];
            $data1['mid_consent_id_3']=$s['mid_consent_id_4'];
            $data1['mid_consent_id_4']=$s['mid_consent_id_5'];
        }
        if($s['mid_consent_id_2']==$s['employee_idx']){
            $data1['mid_consent_id_2']=$s['mid_consent_id_3'];
            $data1['mid_consent_id_3']=$s['mid_consent_id_4'];
            $data1['mid_consent_id_4']=$s['mid_consent_id_5'];
        }
        if($s['mid_consent_id_3']==$s['employee_idx']){
            $data1['mid_consent_id_3']=$s['mid_consent_id_4'];
            $data1['mid_consent_id_4']=$s['mid_consent_id_5'];
        }
        if($s['mid_consent_id_4']==$s['employee_idx']){
            $data1['mid_consent_id_4']=$s['mid_consent_id_5'];
        }
        $qry=$this->sql->update("employee_info_1")->set($data1)->where("employee_idx='".$s['employee_idx']."'");
        $res=$this->sql->prepareStatementForSqlObject($qry)->execute();
        if($s['mid_consent_self']=='y'){
            // $qry=$this->sql->update("employee_info_1")->set(array(
            //     "mid_consent_id_1"=>$s['employee_idx'],
            // ))->where("employee_idx='".$s['employee_idx']."'");
            // $this->sql->prepareStatementForSqlObject($qry)->execute();
        }
        if($s['last_consent_self']=='y'){
            $qry=$this->sql->update("employee_info_1")->set(array(
                "last_consent_id_1"=>$s['employee_idx'],
            ))->where("employee_idx='".$s['employee_idx']."'");
            $this->sql->prepareStatementForSqlObject($qry)->execute();
        }

        return true;

    }


   public function saveEmployeeDataStep6($s){
        // print_r($s);exit;
        $ret=true;
        for($i=1;$i<=5;$i++){
            if($s['project_no_'.$i]!=''){
                $qry=$this->sql->select("project_history")
                    ->where("employee_idx='".$s['employee_idx']."' and project_no='".$s['project_no_'.$i]."' and end_date>='".date("Ymd")."'");
                $chks=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
                $qry=$this->sql->select("project_info")
                    ->where("project_no='".$s['project_no_'.$i]."'");
                $projectinfo=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
                if($chks['employee_idx']==''){
                    if($s['end_date_m_'.$i]=='' || $s['end_date_y_'.$i]==''){
                        if(substr($projectinfo['end_date'],0,4)==''){
                            $s['end_date_y_'.$i]='2100';
                            $s['end_date_m_'.$i]='1';
                            $s['end_date_d_'.$i]='1';
                        }else{
                            $s['end_date_y_'.$i]=substr($projectinfo['end_date'],0,4);
                            $s['end_date_m_'.$i]=substr($projectinfo['end_date'],4,2);
                            $s['end_date_d_'.$i]=substr($projectinfo['end_date'],-2,2);
                        }
                    }
                    // if($s['end_date_y_'.$i].substr("0".$s['end_date_m_'.$i],-2,2).substr("0".$s['end_date_d_'.$i],-2,2)>$projectinfo['end_date']){

                    //     $s['end_date_y_'.$i]=substr($projectinfo['end_date'],0,4);
                    //     $s['end_date_m_'.$i]=substr($projectinfo['end_date'],4,2);
                    //     $s['end_date_d_'.$i]=substr($projectinfo['end_date'],-2,2);
                    //     // $ret['status_info']='max_enddate';
                    // }
                    // print_r($projectinfo);
                    // exit;
                    $data = array(
                        "employee_idx"=>$s['employee_idx'],
                        "project_no"=>$s['project_no_'.$i],
                        "start_date"=>$s['start_date_y_'.$i].substr("0".$s['start_date_m_'.$i],-2,2).substr("0".$s['start_date_d_'.$i],-2,2),
                        "end_date"=>$s['end_date_y_'.$i].substr("0".$s['end_date_m_'.$i],-2,2).substr("0".$s['end_date_d_'.$i],-2,2)
                    );
                    $qry=$this->sql->insert("project_history")->values($data
                    );
                    $this->sql->prepareStatementForSqlObject($qry)->execute();
                }else{


                    if(intval($s['end_date_y_'.$i].substr("0".$s['end_date_m_'.$i],-2,2).substr("0".$s['end_date_d_'.$i],-2,2))>intval($projectinfo['end_date'])){
                        $s['end_date_y_'.$i]=substr($projectinfo['end_date'],0,4);
                        $s['end_date_m_'.$i]=substr($projectinfo['end_date'],4,2);
                        $s['end_date_d_'.$i]=substr($projectinfo['end_date'],-2,2);
                        $ret['status_info']='max_enddate';
                    }

                    $qry=$this->sql->update("project_history")->set(array(
                        "start_date"=>$s['start_date_y_'.$i].substr("0".$s['start_date_m_'.$i],-2,2).substr("0".$s['start_date_d_'.$i],-2,2),
                        "end_date"=>$s['end_date_y_'.$i].substr("0".$s['end_date_m_'.$i],-2,2).substr("0".$s['end_date_d_'.$i],-2,2)
                    ))->where("employee_idx='".$s['employee_idx']."' and project_no='".$s['project_no_'.$i]."' and end_date>='".date("Ymd")."'");
                    $this->sql->prepareStatementForSqlObject($qry)->execute();
                }
            }else{
                if($s['original_project_no_'.$i]!=''){
                    $qry=$this->sql->update("project_history")->set(array(
                        "end_date"=>date("Ymd",time()-60*60*24)
                    ))->where("employee_idx='".$s['employee_idx']."' and project_no='".$s['original_project_no_'.$i]."' and end_date>='".date("Ymd")."'");
                    $this->sql->prepareStatementForSqlObject($qry)->execute();
                }

            }
        }

        return $ret;

    }

    public function setEmployeeType($p){
        $qry=$this->sql->select("project_history")->where(array("employee_idx"=>$p['employee_idx']));
        $chk=$this->sql->prepareStatementForSqlObject($qry)->execute();
        if($p['work_status']=='4'){
            foreach($chk as $c){
                if(date("Ymd")<$c['end_date']){
                    $qd=array(
                            "employee_idx"=>$c['employee_idx'],
                            "start_date"=>$c['start_date'],
                            "project_no"=>$c['project_no'],
                            "end_date"=>date("Ymd"),
                        );
                    $qry=$this->sql->select("project_history")
                        ->where($qd);
                    $chk=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
                    if($chk['employee_idx']!=''){
                        $qry=$this->sql->delete("project_history")
                        ->where(array(
                            "employee_idx"=>$c['employee_idx'],
                            "start_date"=>$c['start_date'],
                            "end_date"=>$c['end_date'],
                            "project_no"=>$c['project_no'],
                        ));
                        $this->sql->prepareStatementForSqlObject($qry)->execute();
                    }else{
                        $qry=$this->sql->update("project_history")->set(array("end_date"=>date("Ymd")))->where(array("employee_idx"=>$c['employee_idx'],"start_date"=>$c['start_date'],"end_date"=>$c['end_date'],"project_no"=>$c['project_no']));
                        $this->sql->prepareStatementForSqlObject($qry)->execute();
                    }
                }
            }
        }

        $qry=$this->sql->update("employee_info_1")->set(array(
            "work_status"=>$p['work_status'],
            "employee_type"=>$p['employee_type'],
        ))->where("employee_idx='".$p['employee_idx']."'");
        return $this->sql->prepareStatementForSqlObject($qry)->execute();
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
                ))->where("employee_idx='".$s['idx']."'");
                $this->sql->prepareStatementForSqlObject($qry)->execute();
            }
            if($s['last_consent_self']=='y'){
                $qry=$this->sql->update("employee_info_1")->set(array(
                    "last_consent_id_1"=>$s['idx'],
                ))->where("employee_idx='".$s['idx']."'");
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
            if($s['health_insurance_no_1']==''){$s['health_insurance_no_1']='19421337';}
            if($s['health_insurance_no_1']!=''){
                $s['health_insurance_no']=$s['health_insurance_no_1'].$s['health_insurance_no_2'].$s['health_insurance_no_3'];
            }
        }
        if($s['pension_insurance_no']==''){
            if($s['pension_insurance_no_1']!=''){
                $s['pension_insurance_no']=$s['pension_insurance_no_1'].$s['pension_insurance_no_2'];
            }
        }

        $data3=array(
            "bank_code"=>$s['bank_code'],
            "branch_code"=>$s['branch_code'],
            "bank_type"=>$s['bank_type'],
            "bank_number"=>$s['bank_number'],
            "bank_name_kana_1"=>$s['bank_name_kana_1'],
            "bank_name_kana_2"=>$s['bank_name_kana_2'],
            "bank_name_kanji_1"=>$s['bank_name_kanji_1'],
            "bank_name_kanji_2"=>$s['bank_name_kanji_2'],
            "my_number"=>$s['my_number'],
            "emp_insurance_date"=>$s['emp_insurance_date'],
            "emp_insurance_no"=>$s['emp_insurance_no'],
            "pension_insurance_no"=>$s['pension_insurance_no'],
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
        if($s['resident_card']==''){
            if($s['resident_card_1']!=''){
                $s['resident_card']=$s['resident_card_1'].$s['resident_card_2'].$s['resident_card_3'];
            }
        }

        if($s['passport_expire']==''){
            if($s['passport_expire_y']!=''){
                $s['passport_expire']=$s['passport_expire_y'].$s['passport_expire_m'].$s['passport_expire_d'];
            }
        }

        $data4=array(
            "nationality"=>$s['nationality'],
            "visa_code"=>$s['visa_code'],
            "passport"=>$s['passport'],
            "passport_expire"=>$s['passport_expire'],
            "resident_expire"=>$s['resident_expire'],
            "resident_apply"=>$s['resident_apply'],
            "resident_card"=>$s['resident_card'],
            "resident_card_expire"=>$s['resident_card_expire'],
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


        for($i=1;$i<=5;$i++){
            if($s['project_no_'.$i]!=''){
                $qry=$this->sql->select("project_history")->where("
                    employee_idx='".$s['idx']."' and 
                    project_no='".$s['project_no_'.$i]."'
                ");
                $chks=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
                if($chks['employee_idx']==''){
                    $qry=$this->sql->insert("project_history")->values(array(
                        "employee_idx"=>$s['idx'],
                        "project_no"=>$s['project_no_'.$i],
                        "start_date"=>$s['start_date_y_'.$i].substr("0".$s['start_date_m_'.$i],-2,2).substr("0".$s['start_date_d_'.$i],-2,2),
                        "end_date"=>$s['end_date_y_'.$i].substr("0".$s['end_date_m_'.$i],-2,2).substr("0".$s['end_date_d_'.$i],-2,2)
                    ));
                    $this->sql->prepareStatementForSqlObject($qry)->execute();
                }else{
                    $qry=$this->sql->update("project_history")->set(array(
                        "start_date"=>$s['start_date_y_'.$i].substr("0".$s['start_date_m_'.$i],-2,2).substr("0".$s['start_date_d_'.$i],-2,2),
                        "end_date"=>$s['end_date_y_'.$i].substr("0".$s['end_date_m_'.$i],-2,2).substr("0".$s['end_date_d_'.$i],-2,2)
                    ))->where("employee_idx='".$s['idx']."' and project_no='".$s['project_no_'.$i]."'");
                    $this->sql->prepareStatementForSqlObject($qry)->execute();
                }
            }
        }





        $qry=$this->sql->select("employee_info_app")->where("employee_idx='".$s['idx']."'");
        $chks=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        if($chks['employee_idx']==''){
            $dataapp['password']='gngs1234';
            $dataapp['employee_idx']=$last_idx;
            $qry=$this->sql->insert("employee_info_app")->values($dataapp);
            $res=$this->sql->prepareStatementForSqlObject($qry)->execute();
        }
        if($last_idx!=''){
            $s['idx']=$last_idx;
        }
        $summer=3;
        if(date("m")>=9 || date("m")<=3){
            $summer=0;
        }
        $exe_array=$this->config['VACATION_REGISTER'];
        $recalc_execute=$exe_array[intval(date("m"))];
        $this->settingHolidays($s['idx'],$recalc_execute,$summer);

        return $s['idx'];
    }



    function seireki($wareki_year) {
        $wareki_year=str_replace("０","0",
            str_replace("１","1",
            str_replace("２","2",
            str_replace("３","3",
            str_replace("４","4",
            str_replace("５","5",
            str_replace("６","6",
            str_replace("７","7",
            str_replace("８","8",
            str_replace("９","9",
            $wareki_year))))))))));
        $wareki_year = str_replace('元年', '1年', $wareki_year);
        // echo "X2\n";
        if(preg_match('!^(明治|大正|昭和|平成|令和)([0-9]+)年$!', $wareki_year, $matches)) {
        // echo "X3\n";
            $era_name = $matches[1];
        // echo "X4\n";
            $year = intval($matches[2]);
        // echo "X5\n";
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
        // echo "X6\n";
            return $year;
        }
        return null;
    }


    function wareki($src) {
        if (empty($src) || strlen($src) < 8) {
            return ' ';
        }
    
        $src1 = substr($src, 0, 4);
        $src2 = substr($src, 4, 2);
        $src3 = substr($src, 6, 2);
        $src = $src1 . "/" . $src2 . "/" . $src3;
    
        list($year, $month, $day) = explode('/', $src);
        $date = str_replace('/', '', $src);
    
        if (!is_numeric($date)) {
            return ' ';
        }
    
        if ($date >= 20190501) {
            $gengo = '令和';
            $wayear = $year - 2018;
        } elseif ($date >= 19890108) {
            $gengo = '平成';
            $wayear = $year - 1988;
        } elseif ($date >= 19261225) {
            $gengo = '昭和';
            $wayear = $year - 1925;
        } elseif ($date >= 19120730) {
            $gengo = '大正';
            $wayear = $year - 1911;
        } else {
            $gengo = '明治';
            $wayear = $year - 1868;
        }
    
        switch ($wayear) {
            case 1:
                $wadate = $gengo . '元年' . $month . '月' . $day . '日';
                break;
            default:
                $wadate = $gengo . sprintf("%02d", $wayear) . '年' . $month . '月' . $day . '日';
        }
        return $wadate;
    }
    



    function wareki_array($src) {
        $src1=substr($src,0,4);
        $src2=substr($src,-4,2);
        $src3=substr($src,-2,2);
        $src=$src1."/".$src2."/".$src3;
        list($year, $month, $day) = explode('/', $src);
        $date = str_replace('/', '', $src);
        if ($date >= 20190501) {
            $gengo = 'R';
            $wayear = $year - 2018;
        }elseif ($date >= 19890108) {
            $gengo = 'H';
            $wayear = $year - 1988;
        } elseif ($date >= 19261225) {
            $gengo = 'S';
            $wayear = $year - 1925;
        } elseif ($date >= 19120730) {
            $gengo = 'O';
            $wayear = $year - 1911;
        } else {
            $gengo = 'M';
            $wayear = $year - 1868;
        }

        $wa['y1']=$gengo;
        $wa['y2']=$wayear;
        $wa['m']=$month;
        $wa['d']=$day;

        return $wa;
    }

    // 作成者：ジョンソクウォン
    // 作成日：2024/10/15
    public function getTotalEmployeeList(){
        $qry=$this->sql->select("employee_salarypayment_list");
        $qry->order(["year DESC", "month DESC"]);

        $statement = $this->sql->prepareStatementForSqlObject($qry);
        $result = $statement->execute();

        $resultSet = new \Zend\Db\ResultSet\ResultSet();
        $resultSet->initialize($result);
        
        return $resultSet;
    }


    public function getSalaryDataWithTotalAmounts()
    {
        // employee_salarypayment_list 데이터를 가져옴
        $qry = $this->sql->select("employee_salarypayment_list");
        $qry->order("total_idx DESC");
    
        $statement = $this->sql->prepareStatementForSqlObject($qry);
        $result = $statement->execute();
    
        $resultsArray = [];
        foreach ($result as $row) {
            $resultsArray[] = $row;
        }
    
        // 결과 저장 배열
        $finalResult = [];
    
        foreach ($resultsArray as $row) {
            // employee_idxs를 배열로 변환
            $employeeIdxs = explode(',', $row['employee_idxs']);
    
            // month와 year 값을 가져옴
            $month = $row['month'];
            $year = $row['year'];
    
            // 합계를 저장할 변수 초기화
            $totalSalaryAmountSum = 0;
            $socialInsuranceSum = 0;
            $taxIncomeSum = 0;
    
            foreach ($employeeIdxs as $employeeIdx) {
                // employee_salarydata_detail에서 필요한 값들 가져옴
                $detailQry = $this->sql->select("employee_salarydata_detail");
                $detailQry->columns([
                    'total_salary_amount',
                    'salary_total_social_insurance',
                    'salary_tax_income',
                    'sending_statement_date',
                ]);
                $detailQry->where([
                    'employee_idx' => $employeeIdx,
                    'month' => $month,
                    'year' => $year,
                ]);
    
                $detailStatement = $this->sql->prepareStatementForSqlObject($detailQry);
                $detailResult = $detailStatement->execute()->current();
    
                if ($detailResult) {
                    $totalSalaryAmountSum += $detailResult['total_salary_amount'];
                    $socialInsuranceSum += $detailResult['salary_total_social_insurance'];
                    $taxIncomeSum += $detailResult['salary_tax_income'];
                    $sending_statement_dateS = $detailResult['sending_statement_date'];
                }
            }
    
            // 최종 결과에 합산된 값 추가
            $finalResult[] = [
                'total_idx' => $row['total_idx'],
                'month' => $month,
                'year' => $year,
                'total_salary_amount_sum' => $totalSalaryAmountSum,
                'salary_total_social_insurance_sum' => $socialInsuranceSum,
                'salary_tax_income_sum' => $taxIncomeSum,
                'sending_statement_date' => $sending_statement_dateS
            ];
        }

        // 최종 결과 반환
        return $finalResult;
    }
    

    


    public function salaryFilter($filter)
{
    $qry = $this->sql->select("employee_salarypayment_list");
    
    $qry->order("total_idx DESC");

    if (is_numeric($filter)) {
        if ($filter === "0") { 
            $qry->where->equalTo("salary_type", "0");
        } else {
            $qry->where->equalTo("salary_type", $filter);
        }
    }

    // Prepare and execute the query
    $statement = $this->sql->prepareStatementForSqlObject($qry);
    $result = $statement->execute();

    // Convert the result set to an array
    $resultSet = new \Zend\Db\ResultSet\ResultSet();
    $resultSet->initialize($result);
    
    return $resultSet;
}

public function setSalaryPaymentInfo($salaryValue) {
    if (empty($salaryValue['total_idx'])) {
        // total_idx가 없는 경우 INSERT 호출
        return $this->insertSalaryInfo($salaryValue);
    } else {
        // total_idx가 있는 경우 UPDATE 호출
        return $this->updateSalaryInfo($salaryValue);
    }
}

// INSERT 메서드
public function insertSalaryInfo($salaryValue) {
    unset($salaryValue['total_idx']);

    $qry = $this->sql->insert("employee_salarypayment_list")->values($salaryValue);
    $this->sql->prepareStatementForSqlObject($qry)->execute();

    $selectYearMonth = $this->sql->select("employee_salarypayment_list")->columns(['year', 'month']);
    $statementFirst = $this->sql->prepareStatementForSqlObject($selectYearMonth);
    $resultFirst = $statementFirst->execute();
    $sc = "success";
    $fi = "fail";



    $selectEmployeeInfo1 = $this->sql->select("employee_info_1")->columns(array(
        "employee_idx" => "employee_idx",
        "employee_name_kanji_1" => "employee_name_kanji_1",
        "employee_name_kanji_2" => "employee_name_kanji_2",
    ));

    $selectEmployeeInfo1->order("employee_info_1.depart_code asc")
        ->order("employee_info_1.position_code asc")
        ->order("employee_info_1.hire_date asc")
        ->order("employee_name_kanji_1 asc")
        ->order("employee_name_kanji_2 asc")
        ->order("employee_info_1.employee_no asc");

    if ($params['work_status'] != '4') {
        $selectEmployeeInfo1->where("(employee_info_1.employee_type != 4 OR (employee_info_1.employee_type = 4 AND employee_info_1.depart_code != '')) AND employee_info_1.work_status != 4");
    } else {
        $selectEmployeeInfo1->where("(employee_info_1.employee_type != 4 OR (employee_info_1.employee_type = 4 AND employee_info_1.depart_code != ''))");
    }

    $selectEmployeeInfo1->join("employee_salary_info","employee_info_1.employee_idx=employee_salary_info.employee_idx",array("grade_id" => "grade_id","class_id" => "class_id","rank_id" => "rank_id"),"LEFT");
    $selectEmployeeInfo1->join(
        'master_salary_masterdata', 
        new Expression(
            'employee_salary_info.grade_id = master_salary_masterdata.grade_id AND ' . 
            'employee_salary_info.class_id = master_salary_masterdata.class_id AND ' . 
            'employee_salary_info.rank_id = master_salary_masterdata.rank_id'
        ),
        array(
            'salary_base' => 'salary_base', // master_salary_masterdata 테이블에서 grade_id 컬럼
            'salary_timebase' => 'salary_timebase', // master_salary_masterdata 테이블에서 class_id 컬럼
            'master_rank_id' => 'rank_id',   // master_salary_masterdata 테이블에서 rank_id 컬럼
            'salary_end_date' => 'salary_end_date', // master_salary_masterdata에서 salary_end_date 컬럼
            // 'salary_total_monthly' => 'salary_total_monthly',
        ),
        'LEFT' // LEFT JOIN
    )
    ->where([
        'employee_salary_info.salary_end_date' => null, // employee_salary_info에서 salary_end_date가 null인 조건
        'master_salary_masterdata.salary_end_date' => null, // master_salary_masterdata에서 salary_end_date가 null인 조건
    ]);
    


    $statementInfo1 = $this->sql->prepareStatementForSqlObject($selectEmployeeInfo1);
    $resultInfo1 = $statementInfo1->execute();
    
    $insertedData = [];

    foreach ($resultInfo1 as $employee) {
        $employeeIdx = $employee['employee_idx'];

        $detailCheck = $this->sql->select("employee_salarydata_detail")
            ->where([
                'year' => $salaryValue['year'],
                'month' => $salaryValue['month'],
                'employee_idx' => $employeeIdx
            ]);
        $statement2 = $this->sql->prepareStatementForSqlObject($detailCheck);
        $result2 = $statement2->execute();
        if ($result2->getResource()->rowCount() == 0) {
            $insertData = [
                'year' => $salaryValue['year'],
                'month' => $salaryValue['month'],
                'employee_idx' => $employeeIdx,
                'grade_id' => $employee['grade_id'],
                'class_id' => $employee['class_id'],
                'rank_id' => $employee['rank_id'],
                // 'total_salary_amount' => $employee['salary_total_monthly'],
                'end_date' => '',
            ];
            $insertQuery = $this->sql->insert("employee_salarydata_detail")->values($insertData);
            $insertStatement = $this->sql->prepareStatementForSqlObject($insertQuery);

            try {
                $insertStatement->execute();
                $insertedData[] = $insertData;
            } catch (\Exception $e) {
                echo 'Error: ' . $e->getMessage();
            }
        }
    }
    return $insertedData;

}


// UPDATE 메서드
public function updateSalaryInfo($salaryValue) {
    $qry = $this->sql->update("employee_salarypayment_list")
                    ->set($salaryValue)
                    ->where(['total_idx' => $salaryValue['total_idx']]);
    return $this->sql->prepareStatementForSqlObject($qry)->execute();
}

public function resetSalaryInfo($p) {
    try {
        $delete = $this->sql->delete("employee_salarydata_detail");

        // 조건 추가
        $delete->where(['year' => $p['year'], 'month' => $p['month']]);
        $delete->where(new \Zend\Db\Sql\Predicate\NotIn('salary_status', [2, 3]));

        // 생성된 SQL을 확인
        $sqlString = $this->sql->buildSqlString($delete);
        error_log("Generated SQL: " . $sqlString); // SQL을 로그에 출력

        // 실행
        return $this->sql->prepareStatementForSqlObject($delete)->execute();
    } catch (\Exception $e) {
        // 에러 로그
        error_log($e->getMessage());
        throw $e; // 예외 재발생
    }
}


  public function ReadByIdx($idx) {
    $qry = $this->sql->select("employee_salarypayment_list")->where(["total_idx" => $idx]);
    return $this->sql->prepareStatementForSqlObject($qry)->execute()->current();
  }

  public function getRemunerationList($q){
    $qry=$this->sql->select("master_remuneration_detail")->where(array("(left(apply_startdate,4)='".$q['dates']."' or left(apply_enddate,4)='".$q['dates']."')","end_date"=>"","master_remuneration_detail.employee_idx" => $q["employee_idx"]));
    $qry->join("employee_info_1","master_remuneration_detail.employee_idx=employee_info_1.employee_idx",array("employee_no"=>"employee_no","employee_name_kanji_1"=>"employee_name_kanji_1","employee_name_kanji_2"=>"employee_name_kanji_2"),"INNER");

    $res=$this->sql->prepareStatementForSqlObject($qry)->execute();
    $resultArray = [];
    foreach($res as $row){
      $resultArray[] = $row;
    }
    $ret['memberinfo'] = $resultArray;
    return $ret;

  }

  public function getRemunerationInfo($p) {
    $year = isset($p['year']) ? $p['year'] : null;
    $month = isset($p['month']) ? $p['month'] : null;
    $employee_idx = isset($p['getidx']) ? $p['getidx'] : null;
    if (!$year || !$month || !$employee_idx) {
        return ['error' => 'Invalid input data'];
    }
    
    $paydateStart = "{$year}-{$month}-01"; // 해당 월의 시작일
    $paydateEnd = date('Y-m-t', strtotime($paydateStart)); // 해당 월의 마지막 날

    $qry = $this->sql->select("master_remuneration_detail")
    ->where([
        "master_remuneration_detail.employee_idx" => $employee_idx,
        new \Zend\Db\Sql\Predicate\Expression(
            "'$paydateStart' <= apply_enddate AND '$paydateEnd' >= apply_startdate"
        )
        // ,"end_date"=>""
    ]);

    $res = $this->sql->prepareStatementForSqlObject($qry)->execute();
    $resultArray = [];
    foreach ($res as $row) {
        $resultArray[] = $row;
    }

    $ret['memberinfo'] = $resultArray;
    return $ret;
}

    public function getInsurancerateInfo($q){
        $qry=$this->sql->select("master_insurance_rate")
            ->where(array(
                "location"=>$q['location'],
                "level_1"=>$q['level_1'],
                "level_2"=>$q['level_2'],
                "end_date"=>""
            ));
        $chk = $this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        return $chk;
    }
    public function getConsentinfo($q) {
        $previous = $q['month']-1;
        $targetDate = $q['dates'] . '-' . str_pad($previous, 2, '0', STR_PAD_LEFT) . '-01';
        $qry = $this->sql->select("consent_info")
            ->where(array(
                "consent_id" => $q['employee_idx'],
                "consent_type" => 3,
            ));

        $results = $this->sql->prepareStatementForSqlObject($qry)->execute();

        $data = [];
        foreach ($results as $row) {
            $data[] = $row;
        }

        $filteredData = array_filter($data, function($item) use ($targetDate) {
            return strpos($item['inside_column2'], $targetDate) !== false;
        });

        return array_values($filteredData);
    }

public function getReceiptInfo($q)
{
    $month = str_pad($q['month'], 2, '0', STR_PAD_LEFT);

    $qry = $this->sql->select("receipt_data")
        ->columns([
            "employee_idx" => "employee_idx",
            "wdate" => "wdate",
            "amount" => "amount",
            "comment" => "comment",
        ])
        ->where([
            "employee_idx" => $q['employee_idx'],
        ]);

    $qry->where->expression("DATE_FORMAT(wdate, '%Y-%m') = ?", "{$q['dates']}-$month");

    $statement = $this->sql->prepareStatementForSqlObject($qry);

    $result = $statement->execute();

    $resultsArray = [];
    foreach ($result as $row) {
        $resultsArray[] = $row;
    }

    return $resultsArray;
}
    public function getFamilyCount($q)
    {
        $qry = $this->sql->select("employee_info_familyinfo")
            ->columns([
                // "employee_idx" => "employee_idx",
                "first_name" => "first_name",
                "second_name" => "second_name",
                "third_name" => "third_name",
                "fourth_name" => "fourth_name",
                "fifth_name" => "fifth_name",
                "sixth_name" => "sixth_name",
                "seventh_name" => "seventh_name",
                "eighth_name" => "eighth_name",
                "ninth_name" => "ninth_name",
                "tenth_name" => "tenth_name",
                "eleventh_name" => "eleventh_name",
                "twelfth_name" => "twelfth_name",
                "thirteenth_child" => "thirteenth_child",
                "fourteenth_name" => "fourteenth_name",
                "fifteenth_name" => "fifteenth_name",
                "sixteenth_name" => "sixteenth_name",
                "seventeenth_name" => "seventeenth_name",
                "eighteenth_name" => "eighteenth_name",
                "nineteenth_name" => "nineteenth_name",
                "twentieth_name" => "twentieth_name",
            ])
            ->where([
                "employee_idx" => $q['employee_idx'],
            ]);
        $statement = $this->sql->prepareStatementForSqlObject($qry);
    
        $result = $statement->execute();
    
        $resultsArray = [];
        foreach ($result as $row) {
            $resultsArray[] = $row;
        }
    
        return $resultsArray;
    }

    public function getPdfFamilyCount($q)
    {
        $resultsArray = [];
    
        if (is_array($q['checkedStatementIdx'])) {
            // 배열인 경우 각각의 값을 처리
            foreach ($q['checkedStatementIdx'] as $employeeIdx) {
                $qry = $this->sql->select("employee_info_familyinfo")
                    ->columns([
                        "first_name" => "first_name",
                        "second_name" => "second_name",
                        "third_name" => "third_name",
                        "fourth_name" => "fourth_name",
                        "fifth_name" => "fifth_name",
                        "sixth_name" => "sixth_name",
                        "seventh_name" => "seventh_name",
                        "eighth_name" => "eighth_name",
                        "ninth_name" => "ninth_name",
                        "tenth_name" => "tenth_name",
                        "eleventh_name" => "eleventh_name",
                        "twelfth_name" => "twelfth_name",
                        "thirteenth_child" => "thirteenth_child",
                        "fourteenth_name" => "fourteenth_name",
                        "fifteenth_name" => "fifteenth_name",
                        "sixteenth_name" => "sixteenth_name",
                        "seventeenth_name" => "seventeenth_name",
                        "eighteenth_name" => "eighteenth_name",
                        "nineteenth_name" => "nineteenth_name",
                        "twentieth_name" => "twentieth_name",
                    ])
                    ->where([
                        "employee_idx" => $employeeIdx, // 개별 값으로 WHERE 조건 추가
                    ]);
    
                $statement = $this->sql->prepareStatementForSqlObject($qry);
                $result = $statement->execute();
    
                // 결과를 배열에 병합
                foreach ($result as $row) {
                    $resultsArray[] = $row;
                }
            }
        } else {
            // 단일 값인 경우
            $qry = $this->sql->select("employee_info_familyinfo")
                ->columns([
                    "first_name" => "first_name",
                    "second_name" => "second_name",
                    "third_name" => "third_name",
                    "fourth_name" => "fourth_name",
                    "fifth_name" => "fifth_name",
                    "sixth_name" => "sixth_name",
                    "seventh_name" => "seventh_name",
                    "eighth_name" => "eighth_name",
                    "ninth_name" => "ninth_name",
                    "tenth_name" => "tenth_name",
                    "eleventh_name" => "eleventh_name",
                    "twelfth_name" => "twelfth_name",
                    "thirteenth_child" => "thirteenth_child",
                    "fourteenth_name" => "fourteenth_name",
                    "fifteenth_name" => "fifteenth_name",
                    "sixteenth_name" => "sixteenth_name",
                    "seventeenth_name" => "seventeenth_name",
                    "eighteenth_name" => "eighteenth_name",
                    "nineteenth_name" => "nineteenth_name",
                    "twentieth_name" => "twentieth_name",
                ])
                ->where([
                    "employee_idx" => $q['checkedStatementIdx'],
                ]);
                
            $statement = $this->sql->prepareStatementForSqlObject($qry);
            $result = $statement->execute();

            // 결과를 배열에 병합
            foreach ($result as $row) {
                $resultsArray[] = $row;
            }
        }
    
        // 결과 배열 반환
        return $resultsArray;
    }
    
    public function cancelStatus($p) {
        try {
            $qry = $this->sql->update("employee_salarydata_detail")
                ->set([
                    "salary_status" => 1,
                ])
                ->where([
                    "year" => $p['dates'],
                    "month" => $p['month'],
                ])
                ->where(function ($where) use ($p) {
                    $where->in("employee_idx", $p['cancelIdxs']);
                    $where->equalTo("end_date", "");
                });
    
            // 쿼리 실행
            $statement = $this->sql->prepareStatementForSqlObject($qry);
            $result = $statement->execute();
    
            // 결과 확인
            if ($result->getAffectedRows() > 0) {
                return "success";
            } else {
                return "fail";
            }
        } catch (\Exception $e) {
            // 예외 발생 시 fail 반환
            return "fail";
        }
    }
    
    


    public function changeStatus($p)
    {
        $qry = $this->sql->update("employee_salarydata_detail")
            ->set([
                "salary_status" => 2,
            ])
            ->where([
                "employee_idx" => $p['id'],
            ]);

        $statement = $this->sql->prepareStatementForSqlObject($qry);
        try {
            $result = $statement->execute();
        
            if ($result->getAffectedRows() > 0) {
                // 첫 번째 업데이트 성공 후 추가 검증
                $checkQuery = $this->sql->select()
                    ->from("employee_salarydata_detail")
                    ->columns(["salary_status"])
                    ->where([
                        "year" => $p['year'],
                        "month" => $p['month'],
                        "end_date" => ""
                    ]);
        
                $checkStatement = $this->sql->prepareStatementForSqlObject($checkQuery);
                $checkResult = $checkStatement->execute();
        
                // 모든 데이터가 salary_status = 2인지 확인
                $allStatusAreTwo = true;
                foreach ($checkResult as $row) {
                    if ($row['salary_status'] != 2) {
                        $allStatusAreTwo = false;
                        break;
                    }
                }
        
                if ($allStatusAreTwo) {
                    // 두 번째 업데이트: employee_salarypayment_list
                    $updatePaymentList = $this->sql->update("employee_salarypayment_list")
                        ->set(["total_status" => 3])
                        ->where(["total_idx" => $p['routeId']]);
        
                    $statementUpdatePaymentList = $this->sql->prepareStatementForSqlObject($updatePaymentList);
                    $statementUpdatePaymentList->execute();
        
                    return "success";
                } else {
                    // 일부 데이터가 salary_status = 2가 아닌 경우
                    return "partial";
                }
            } else {
                // 첫 번째 업데이트 실패
                return "x";
            }
        } catch (\Exception $e) {
            // 예외 처리
            return [
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ];
        }
        
    }

    
    public function getSalaryDataForPdfInfo($qa) {
        // 입력된 값에서 checkedStatementIdx 값을 가져옴
        $checkedStatementIdxs = $qa['checkedStatementIdx'];  // 예: [121, 126, 128]
        $results = [];  // 결과를 저장할 배열
        
        // 각 checkedStatementIdx에 대해 반복
        foreach ($checkedStatementIdxs as $employee_idx) {
            $qa['employee_idx'] = $employee_idx;  // 각 employee_idx를 qa 배열에 설정
            $qa['month'] = substr("0" . $qa['month'], -2, 2);  // 두 자리 월로 포맷팅
            $q['dates'] = $qa['dates'];
            $q['month'] = $qa['month'];
            $q['employee_idx'] = $qa['employee_idx'];
    
            // 이전 달 계산
            $change1monthpast = date("Ym", strtotime("-1 months", strtotime($q['dates'] . "-" . $q['month'] . "-01")));
            $q['dates'] = substr($change1monthpast, 0, 4);  // 연도
            $q['month'] = substr($change1monthpast, 4, 2);  // 월
    
            // SQL 쿼리 준비
            $qry = $this->sql->select("employee_salarydata_detail")
                ->where(array(
                    "employee_salarydata_detail.employee_idx" => $q['employee_idx'],
                    "year" => $qa['dates'],
                    "month" => $qa['month'],
                    "end_date" => "",   
                ));
            $qry->join("employee_info_1", "employee_salarydata_detail.employee_idx = employee_info_1.employee_idx", 
                        array("employee_no" => "employee_no", "employee_name_kanji_1" => "employee_name_kanji_1", "employee_name_kanji_2" => "employee_name_kanji_2", "company_mail" => "company_mail"), 
                        "INNER");
                
            // 쿼리 실행 및 결과 가져오기
            $chk = $this->sql->prepareStatementForSqlObject($qry)->execute()->current();
    
            // 결과가 있으면 출퇴근 기록도 가져오기
                
                $results[] = $chk;  // 결과 배열에 추가

        }

        return $results;  // 모든 결과 반환
    }

    // public function getEmployeeMail($p)
    // {
    //     // $p에서 'checkedStatementIdx' 배열을 가져옵니다.
    //     $checkedStatementIdx = $p['checkedStatementIdx'];
    
    //     // Sql 객체 생성
    //     $sql = $this->sql;
    
    //     // 'employee_info_1' 테이블에서 employee_idx가 checkedStatementIdx 배열에 포함된 데이터 조회
    //     $qry = $sql->select("employee_info_1");
    
    //     // 'employee_idx'가 checkedStatementIdx 배열에 포함된 값들을 찾도록 조건 추가
    //     $qry->where(['employee_idx IN' => $checkedStatementIdx]);
    
    //     // Adapter 객체를 통해 쿼리 실행
    //     $adapter = $this->getAdapter();  // Adapter는 데이터베이스 연결을 처리하는 객체입니다.
    //     $sqlString = $sql->buildSqlString($qry); // SQL 쿼리 문자열 생성
    //     $resultSet = $adapter->query($sqlString, \Zend\Db\Adapter\Platform\PlatformInterface::QUERY_MODE_EXECUTE);
    
    //     // 결과에서 company_mail만 추출
    //     $employeeMails = [];
    //     foreach ($resultSet as $row) {
    //         $employeeMails[] = $row['company_mail'];
    //     }
    
    //     // 디버깅을 위한 출력
    //     print_r($employeeMails); exit;
    
    //     return $employeeMails;
    // }
    
    public function updateStatement($p) {
        // 현재 날짜를 구합니다. 형식: 'Y-m-d' (예: 2024-12-03)
        $currentDate = date("Y-m-d H:i:s");
    
        // 배열 'statement'에 있는 employee_idx와 'dates'와 'month'를 기준으로 조건 추가
        $qry = $this->sql->update("employee_salarydata_detail")
            ->set([
                "sending_statement_date" => $currentDate,  // 현재 날짜로 업데이트
            ])
            ->where([
                "employee_idx" => $p['statement'],  // employee_idx 값이 p['statement'] 배열에 있는 값과 일치
                "year" => $p['dates'],              // year(연도) 필드가 p['dates'] 값과 일치
                "month" => $p['month'],             // month(월) 필드가 p['month'] 값과 일치
            ]);
    
        $statement = $this->sql->prepareStatementForSqlObject($qry);
        try {
            $result = $statement->execute();
            if ($result->getAffectedRows() > 0) {
                // 성공적으로 업데이트된 경우 처리
                return "success";
            } else {
                // 업데이트가 실패한 경우 처리
                return "x";
            }
        } catch (\Exception $e) {
            // 예외 처리
            return ['success' => false, 'message' => 'Error: ' . $e->getMessage()];
        }
    }
    

    public function changeIraiStatus($id){
        $qry=$this->sql->update("employee_salarypayment_list")->set(["total_status" => 1])->where(["total_idx" => $id]);
        return $this->sql->prepareStatementForSqlObject($qry)->execute();
    }

    public function getSalaryDataByYearAndMonth($year, $month) {
        $qry = $this->sql->select("employee_salarypayment_list");
        
        $qry->where([
            'year' => $year,
            'month' => $month,
        ]);
        
        $statement = $this->sql->prepareStatementForSqlObject($qry);
        $result = $statement->execute();
        
        $resultSet = new \Zend\Db\ResultSet\ResultSet();
        $resultSet->initialize($result);
    
        return $resultSet->current();
    }
    
    public function getAllDetail($p, $params) {
        $qry = $this->sql->select("employee_info_1")->columns(array(
            "employee_idx" => "employee_idx",
            "employee_name_kanji_1" => "employee_name_kanji_1",
            "employee_name_kanji_2" => "employee_name_kanji_2",
        ));
    
        $qry->order("employee_info_1.depart_code asc")
            ->order("employee_info_1.position_code asc")
            ->order("employee_info_1.hire_date asc")
            ->order("employee_name_kanji_1 asc")
            ->order("employee_name_kanji_2 asc")
            ->order("employee_info_1.employee_no asc");
    
        if ($params['work_status'] != '4') {
            $qry->where("(employee_info_1.employee_type != 4 OR (employee_info_1.employee_type = 4 AND employee_info_1.depart_code != '')) AND employee_info_1.work_status != 4");
        } else {
            $qry->where("(employee_info_1.employee_type != 4 OR (employee_info_1.employee_type = 4 AND employee_info_1.depart_code != ''))");
        }
    
        if ($params['allload'] == 'yes') {
            $ret = $this->sql->prepareStatementForSqlObject($qry)->execute();
            $rr = [];
            foreach ($ret as $r) {
                $qry = $this->sql->select("commute_work_record")->where("employee_idx='" . $r['employee_idx'] . "'")->order("reg_date desc")->limit(1);
                $lastrow = $this->sql->prepareStatementForSqlObject($qry)->execute()->current();
                $r['lastday'] = $lastrow['reg_date'];
                $rr[] = $r;
            }
            $ret = $rr;
    
            // Find the index of the current employee_idx
            $currentIndex = -1;
            foreach ($ret as $index => $data) {
                if ($data['employee_idx'] == $p['employee_idx']) {
                    $currentIndex = $index;
                    break;
                }
            }
    
            // If current employee_idx found, find previous and next elements
            if ($currentIndex >= 0) {
                $previousData = null;
                $nextData = null;
    
                // Get previous data if exists
                if ($currentIndex > 0) {
                    $previousData = $ret[$currentIndex - 1];
                }
    
                // Get next data if exists
                if ($currentIndex < count($ret) - 1) {
                    $nextData = $ret[$currentIndex + 1];
                }
    
                return [
                    'previous' => $previousData,
                    'current' => $ret[$currentIndex],
                    'next' => $nextData,
                ];
            } else {
                return null;  // If employee_idx is not found
            }
        } else {
            $paginatorAdapter = new DbSelect($qry, $this->adapter);
            $return = new Paginator($paginatorAdapter);
            return $return;
        }
    }
    
    public function ReadByYearMonth($year,$month) {  
        $qry = $this->sql->select("employee_salarypayment_list")->where(["year" => $year,"month" => $month]);
    
        return $this->sql->prepareStatementForSqlObject($qry)->execute()->current();
      }
    
      public function getIncomeDataWithFamily($p) {
        $qry = $this->sql->select("master_income_data", "*", []);
        $res = $this->sql->prepareStatementForSqlObject($qry)->execute();
    
        // familyCount 값이 있는지 확인하고, 숫자로 변환
        $familyCount = isset($p['familyCount']) ? (int) $p['familyCount'] : 0;
    
        // 필드 이름 매핑
        $incomeFields = [
            0 => 'income_zero',
            1 => 'income_first',
            2 => 'income_second',
            3 => 'income_third',
            4 => 'income_fourth',
            5 => 'income_fifth',
            6 => 'income_sixth',
            7 => 'income_seventh'
        ];
    
        foreach ($res as $row) {
            // 숫자로 변환하기 전에 콤마 제거
            $p['certificate'] = str_replace(',', '', $p['certificate']);
            
            if ($row['income_min'] <= $p['certificate'] && $row['income_max'] > $p['certificate']) {
                $incomeField = $incomeFields[$familyCount] ?? 'income_seventh';
                // print_r($row['income_min']);
                // print_r($p['certificate']);exit;
                return $row[$incomeField] ?? null;
            }
        }
    
        // 조건에 맞는 데이터가 없을 경우 null 반환
        return null;
    }
    
    public function getConfig(){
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