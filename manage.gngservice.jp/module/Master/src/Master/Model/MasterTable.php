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




    public function getInsurancerateList($q){
        $qry=$this->sql->select("master_insurance_rate")->where(array("location"=>$q['location'],"end_date"=>""))->order("level_1 asc")->order("level_2 asc");

        $res=$this->sql->prepareStatementForSqlObject($qry)->execute();
        $ret['listinfo'] = $res;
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

    public function setInsurancerateInfo($p){
        $qry=$this->sql->select("master_insurance_rate")
            ->where(array(
                "location"=>$p['location'],
                "level_1"=>$p['level_1'],
                "level_2"=>$p['level_2'],
                "end_date"=>""
            ));
        $chk = $this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        $data = $p;
        unset($data['actions']);

        if($chk['level_1']!=''){
            $fdata['end_date']=date("Y-m-d H:i:s");
            $qry = $this->sql->update("master_insurance_rate")->set($fdata)->where(array(
                "location"=>$p['location'],
                "level_1"=>$p['level_1'],
                "level_2"=>$p['level_2'],
                "end_date"=>""
            ));
            $this->sql->prepareStatementForSqlObject($qry)->execute();
        }

        $data['start_date']=date("Y-m-d H:i:s");
        $data['end_date']="";
        $qry = $this->sql->insert("master_insurance_rate")->values($data);
        if($this->sql->prepareStatementForSqlObject($qry)->execute()){
            $qry=$this->sql->select("master_insurance_rate")->where(array(
                "location"=>$p['location'],
                "level_1"=>$p['level_1'],
                "level_2"=>$p['level_2'],
                "end_date"=>""
            ));
            return $this->sql->prepareStatementForSqlObject($qry)->execute();
        }else{
            return false;
        }
    }















    public function getRemunerationConfig(){
        $qry=$this->sql->select("master_config")->where(array("config_key"=>'remuneration_symbol'));
        $conrow1 = $this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        $qry=$this->sql->select("master_config")->where(array("config_key"=>'office_number'));
        $conrow2 = $this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        $return['symbol']=$conrow1['config_value'];
        $return['number']=$conrow2['config_value'];
        return $return;
    }
    public function setRemunerationStatus($q){
        $qry=$this->sql->update("master_remuneration_detail")->set(array("month_".$q['month']."_check"=>date("Y-m-d H:i:s")))->where(array("start_year"=>$q['year']));
        return $this->sql->prepareStatementForSqlObject($qry)->execute();
    }
    
    public function getRemunerationList($q)
    {
        // 쿼리 작성
        $qry = $this->sql->select("master_remuneration_detail")
            ->where(array(
                "(left(apply_startdate,4)='" . $q['dates'] . "' or left(apply_enddate,4)='" . $q['dates'] . "')",
                "end_date" => ""
            ));
        $qry->join(
            "employee_info_1",
            "master_remuneration_detail.employee_idx=employee_info_1.employee_idx",
            array(
                "employee_no" => "employee_no",
                "employee_name_kanji_1" => "employee_name_kanji_1",
                "employee_name_kanji_2" => "employee_name_kanji_2"
            ),
            "INNER"
        );
    
        // 쿼리 실행
        $res = $this->sql->prepareStatementForSqlObject($qry)->execute();
    
        // ResultSet을 배열로 변환
        $ret['memberinfo'] = iterator_to_array($res);
    
        return $ret;
    }
    
    public function getRemunerationInfo($q){
        $qry=$this->sql->select("master_remuneration_detail")
            ->where(array(
                "master_remuneration_detail.employee_idx"=>$q['employee_idx'],
                "end_date"=>"",
            ))    ->order("apply_startdate DESC"); // 정렬 조건 추가


        $qry->join("employee_info_1","master_remuneration_detail.employee_idx=employee_info_1.employee_idx",array("employee_no"=>"employee_no","employee_name_kanji_1"=>"employee_name_kanji_1","employee_name_kanji_2"=>"employee_name_kanji_2"),"INNER");
        $qry->join("employee_info_2","master_remuneration_detail.employee_idx=employee_info_2.employee_idx",array("birthday"=>"birthday"),"INNER");
        $chk = $this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        return $chk;
    }

    public function getRemunerationRecord($q){
        $qry = $this->sql->select("master_remuneration_detail")
            ->where(array(
                "master_remuneration_detail.employee_idx" => $q['employee_idx'],
            ))
            ->order("end_date IS NULL DESC, apply_startdate DESC"); // end_date NULL 우선, apply_startdate 내림차순
    
        $res = $this->sql->prepareStatementForSqlObject($qry)->execute();
        $ret['memberinfo'] = iterator_to_array($res); // ResultInterface를 배열로 변환
    
        return $ret;
    }
    
    

    public function setRemunerationInfo($p) {
        $qry = $this->sql->select("master_remuneration_detail")
            ->where(array(
                "employee_idx" => $p['employee_idx'],
                "year" => $p['year'],
                "end_date" => ""
            ));
    
        $chk = $this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        $data = $p;
        
        unset($data['actions']);
    
        // 콤마 제거 및 빈 값 0 처리할 필드 목록
        $numericFields = [
            'revised_salary', 'health_amount', 'health_amount_nursing', 'pension_amount'
        ];
    
        foreach ($numericFields as $field) {
            $data[$field] = isset($data[$field]) && $data[$field] !== ''
                ? (int) str_replace(',', '', $data[$field])
                : 0;
        }
    
        if ($chk['employee_idx'] != '') {
            // end_date를 현재 시각으로 설정
            $fdata['end_date'] = date("Y-m-d H:i:s");
    
            // new의 apply_startdate가 유효한지 확인
            if (!empty($p['apply_startdate']) && strtotime($p['apply_startdate']) !== false) {
                // apply_startdate에서 하루를 빼서 apply_enddate 계산
                $applyEndDate = date('Y-m-d', strtotime($p['apply_startdate'] . ' -1 day'));
                $fdata['apply_enddate'] = $applyEndDate;
            }
    
            // 기존 데이터 업데이트
            $qry = $this->sql->update("master_remuneration_detail")
                ->set($fdata)
                ->where(array(
                    "employee_idx" => $p['employee_idx'],
                    "year" => $p['year'],
                    "end_date" => ""
                ));
            $this->sql->prepareStatementForSqlObject($qry)->execute();
        }
    
        // 새로운 데이터 추가
        $data['start_date'] = date("Y-m-d H:i:s");
        $data['end_date'] = ""; // 새 데이터의 end_date는 비워둠
    
        for ($i = 1; $i <= 12; $i++) {
            if ($data['month_' . $i] == '') {
                unset($data['month_' . $i]); // 빈 값 제거
            }
        }
    
        $qry = $this->sql->insert("master_remuneration_detail")->values($data);
        if ($this->sql->prepareStatementForSqlObject($qry)->execute()) {
            $qry = $this->sql->select("master_remuneration_detail")->where(array(
                "year" => $p['year'],
                "end_date" => ""
            ));
            return $this->sql->prepareStatementForSqlObject($qry)->execute();
        } else {
            return false;
        }
    }
    
    




    public function setTaxStatus($q){
        $qry=$this->sql->update("master_tax")->set(array("month_".$q['month']."_check"=>date("Y-m-d H:i:s")))->where(array("start_year"=>$q['year']));
        return $this->sql->prepareStatementForSqlObject($qry)->execute();
    }


    public function getTaxListFirst($q)
{
    // 'master_tax' 조회
    $qry = $this->sql->select("master_tax")->where(array("start_year" => $q['dates']));
    $res = $this->sql->prepareStatementForSqlObject($qry)->execute()->current();

    if ($res['start_year'] == '') {
        $qry = $this->sql->insert("master_tax")->values(array(
            "start_year" => $q['dates'],
            "end_year" => date("Y", strtotime($q['dates'] . "-04-01") + 60 * 60 * 24 * 365),
            "month_4_nums" => 0,
            "month_5_nums" => 0,
            "month_6_nums" => 0,
            "month_7_nums" => 0,
            "month_8_nums" => 0,
            "month_9_nums" => 0,
            "month_10_nums" => 0,
            "month_11_nums" => 0,
            "month_12_nums" => 0,
            "month_1_nums" => 0,
            "month_2_nums" => 0,
            "month_3_nums" => 0,
            "month_4_amount" => 0,
            "month_5_amount" => 0,
            "month_6_amount" => 0,
            "month_7_amount" => 0,
            "month_8_amount" => 0,
            "month_9_amount" => 0,
            "month_10_amount" => 0,
            "month_11_amount" => 0,
            "month_12_amount" => 0,
            "month_1_amount" => 0,
            "month_2_amount" => 0,
            "month_3_amount" => 0,
            "wdate" => date("Y-m-d H:i:s"),
        ));
        $this->sql->prepareStatementForSqlObject($qry)->execute();
        $qry = $this->sql->select("master_tax")->where(array("start_year" => $q['dates']));
        $res = $this->sql->prepareStatementForSqlObject($qry)->execute()->current();
    }
    $ret['yearinfo'] = $res;

    // 'master_tax_detail'와 'employee_info_1' 조인 조회
    $qry = $this->sql->select("master_tax_detail")->where(array("tax_year" => $q['dates'], "end_date" => ""));
    $qry->join(
        "employee_info_1",
        "master_tax_detail.employee_idx=employee_info_1.employee_idx",
        array("employee_no" => "employee_no", "employee_name_kanji_1" => "employee_name_kanji_1", "employee_name_kanji_2" => "employee_name_kanji_2"),
        "INNER"
    );

    // ResultSet을 배열로 변환
    $res = $this->sql->prepareStatementForSqlObject($qry)->execute();
    $ret['memberinfo'] = iterator_to_array($res); // 배열로 변환

    return $ret;
}



    public function getTaxList($q)
{
    // 'master_tax' 조회
    $qry = $this->sql->select("master_tax")->where(array("start_year" => $q['dates']));
    $res = $this->sql->prepareStatementForSqlObject($qry)->execute()->current();

    if ($res['start_year'] == '') {
        $qry = $this->sql->insert("master_tax")->values(array(
            "start_year" => $q['dates'],
            "end_year" => date("Y", strtotime($q['dates'] . "-04-01") + 60 * 60 * 24 * 365),
            "month_4_nums" => 0,
            "month_5_nums" => 0,
            "month_6_nums" => 0,
            "month_7_nums" => 0,
            "month_8_nums" => 0,
            "month_9_nums" => 0,
            "month_10_nums" => 0,
            "month_11_nums" => 0,
            "month_12_nums" => 0,
            "month_1_nums" => 0,
            "month_2_nums" => 0,
            "month_3_nums" => 0,
            "month_4_amount" => 0,
            "month_5_amount" => 0,
            "month_6_amount" => 0,
            "month_7_amount" => 0,
            "month_8_amount" => 0,
            "month_9_amount" => 0,
            "month_10_amount" => 0,
            "month_11_amount" => 0,
            "month_12_amount" => 0,
            "month_1_amount" => 0,
            "month_2_amount" => 0,
            "month_3_amount" => 0,
            "wdate" => date("Y-m-d H:i:s"),
        ));
        $this->sql->prepareStatementForSqlObject($qry)->execute();
        $qry = $this->sql->select("master_tax")->where(array("start_year" => $q['dates']));
        $res = $this->sql->prepareStatementForSqlObject($qry)->execute()->current();
    }
    $ret['yearinfo'] = $res;

    // 'master_tax_detail'와 'employee_info_1' 조인 조회
    $qry = $this->sql->select("master_tax_detail")->where(array("tax_year" => $q['dates'], "end_date" => ""));
    $qry->join(
        "employee_info_1",
        "master_tax_detail.employee_idx=employee_info_1.employee_idx",
        array("employee_no" => "employee_no", "employee_name_kanji_1" => "employee_name_kanji_1", "employee_name_kanji_2" => "employee_name_kanji_2"),
        "INNER"
    );

    // ResultSet을 배열로 변환
    $res = $this->sql->prepareStatementForSqlObject($qry)->execute();
    $ret['memberinfo'] = iterator_to_array($res); // 배열로 변환

    return $ret;
}

    public function getTaxInfo($q){
        $qry=$this->sql->select("master_tax_detail")
            ->where(array(
                "master_tax_detail.employee_idx"=>$q['employee_idx'],
                "tax_year"=>$q['dates']
            ));
        $qry->join("employee_info_1","master_tax_detail.employee_idx=employee_info_1.employee_idx",array("employee_no"=>"employee_no","employee_name_kanji_1"=>"employee_name_kanji_1","employee_name_kanji_2"=>"employee_name_kanji_2"),"INNER");
        $chk = $this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        return $chk;
    }

    public function setTaxInfo($p){
        $qry=$this->sql->select("master_tax_detail")
            ->where(array(
                "employee_idx"=>$p['employee_idx'],
                "tax_year"=>$p['tax_year'],
                "end_date"=>""
            ));
        $chk = $this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        $data = $p;
        unset($data['actions']);

        if($chk['employee_idx']!=''){
            $fdata['end_date']=date("Y-m-d H:i:s");
            $qry = $this->sql->update("master_tax_detail")->set($fdata)->where(array("employee_idx"=>$p['employee_idx'],"tax_year"=>$p['tax_year'],"end_date"=>""));
            $this->sql->prepareStatementForSqlObject($qry)->execute();
        }

        $data['start_date']=date("Y-m-d H:i:s");
        $data['end_date']="";
        for($i=1;$i<=12;$i++){
            if($data['month_'.$i]==''){
                unset($data['month_'.$i]);
            }
        }
        $qry = $this->sql->insert("master_tax_detail")->values($data);
        if($this->sql->prepareStatementForSqlObject($qry)->execute()){
            $qry=$this->sql->select("master_tax_detail")->where(array("tax_year"=>$p['tax_year'],"end_date"=>""));
            $row = $this->sql->prepareStatementForSqlObject($qry)->execute();
            for($i=1;$i<=12;$i++){
                ${'month_'.$i} = 0;
            }

            $udata = [];
            $qry=$this->sql->select("master_tax")->where(array("start_year"=>$p['tax_year']));
            $chk = $this->sql->prepareStatementForSqlObject($qry)->execute()->current();

            foreach($row as $r){
                for($i=1;$i<=12;$i++){
                    ${'month_'.$i} = ${'month_'.$i} + $r['month_'.$i];
                    if($chk['month_'.$i.'_check']==''){
                        if($r['gubun']=='1' && $r['month_'.$i]!=''){
                            $udata['month_'.$i.'_nums']++;
                        }
                    }
                }
            }
            for($i=1;$i<=12;$i++){
                if($chk['month_'.$i.'_check']==''){
                    $udata['month_'.$i.'_amount'] = ${'month_'.$i};
                }
            }
            $qry=$this->sql->update("master_tax")->set($udata)->where(array("start_year"=>$p['tax_year']));
            return $this->sql->prepareStatementForSqlObject($qry)->execute();

        }else{
            return false;
        }
    }


    public function getNewPaymentmanagerSeq(){
        $qry=$this->sql->select("master_paymentmanager")->order("seq desc");
        $res=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        return ($res['seq']+1);
    }
    public function getPaymentmanagerList(){
        $qry=$this->sql->select("master_paymentmanager")->order("idx asc");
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
        $qry=$this->sql->select("master_paymentmanager")->where(array("idx"=>$q['idx']));
        
        // $qry->join("employee_info_1")
        $r=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        return $r;
    }

    public function getiraimanagerInfo($q) {
        $qry = $this->sql->select("master_paymentmanager")
            ->join(
                "employee_info_1", // 동일한 테이블을 한 번만 사용
                "(master_paymentmanager.first_manager_employee_idx = employee_info_1.employee_idx OR master_paymentmanager.second_manager_employee_idx = employee_info_1.employee_idx)", // OR 조건으로 첫 번째, 두 번째 매니저를 모두 처리
                [
                    "company_mail" => "company_mail" // company_mail을 가져옴
                ],
                "INNER"
            )
            ->where(['master_paymentmanager.idx' => $q['idx']]);
    
        $result = $this->sql->prepareStatementForSqlObject($qry)->execute();
    
        $resultArray = [];
        foreach ($result as $row) {
            $resultArray[] = $row;
        }
    

        return $resultArray;
    }
    

    public function changeSalaryStatus($p, $sts, $id)
{
    // $p를 배열로 변환
    $employeeIds = explode(',', $p);

    // 처리 결과를 저장할 변수
    $results = [];

    // `salary_status` 값을 조건에 따라 설정
    if ($sts === 'ok') {
        $salaryStatus = 3;
    } elseif ($sts === 'cancel') {
        $salaryStatus = 1;
    } elseif ($sts === 'cancelRequest') {
        $salaryStatus = 4;
    } else {
        // `$sts` 값이 유효하지 않음
        return ['success' => false, 'message' => 'Invalid status value'];
    }
    if ($salaryStatus === null) {
        // `$sts` 값이 유효하지 않음
        return ['success' => false, 'message' => 'Invalid status value'];
    }

    // 배열을 반복하여 각 숫자를 처리
    foreach ($employeeIds as $employeeId) {
        // 첫 번째 업데이트: employee_salarydata_detail
        $qry = $this->sql->update("employee_salarydata_detail")
            ->set([
                "salary_status" => $salaryStatus, // 조건에 따라 설정된 값 사용
            ])
            ->where([
                "employee_idx" => trim($employeeId), // 공백 제거
                "end_date" => "",
            ]);

        $statement = $this->sql->prepareStatementForSqlObject($qry);

        try {
            $result = $statement->execute();

            if ($result->getAffectedRows() > 0) {
                // $salaryStatus에 따라 total_status 설정
                $totalStatus = ($salaryStatus === 3) ? 2 : 4;
            
                $updatePaymentList = $this->sql->update("employee_salarypayment_list")
                    ->set(["total_status" => $totalStatus])
                    ->where(["total_idx" => trim($id)]);
            
                $statementUpdatePaymentList = $this->sql->prepareStatementForSqlObject($updatePaymentList);
                $statementUpdatePaymentList->execute();
            
                $results[] = "Employee ID $employeeId: success";
            } else {
                // 첫 번째 업데이트 실패
                $results[] = "Employee ID $employeeId: failed (no rows affected)";
            }
            
        } catch (\Exception $e) {
            // 예외 처리
            $results[] = [
                'employeeId' => $employeeId,
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ];
        }
    }

    // 처리 결과 반환 또는 로그 출력
    return $results;
}

    
    

    public function confirmManagerIdx($q){

        $qry=$this->sql->select("employee_info_1")->where(array("employee_idx"=>$q));
        
        // $qry->join("employee_info_1")
        $r=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        return $r;
    }

    public function getNowPaymentmanagerInfo($q){
        $qry=$this->sql->select("master_paymentmanager")->where(array("idx"=>$q['idx']));
        $qry->join("employee_info_1","master_paymentmanager.first_manager_employee_idx=employee_info_1.employee_idx",array("employee_name_kanji_1"=>"employee_name_kanji_1","employee_name_kanji_2"=>"employee_name_kanji_2","company_mail"=>"company_mail"),"INNER");
        $qry->where(array(
            "employee_info_1.work_status"=>"0",
        ));
        $payment_manager = $this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        $payment_manager['employee_idx']=$payment_manager['first_manager_employee_idx'];
        if($payment_manager['idx']==''){
            $qry=$this->sql->select("master_paymentmanager")->where(array("idx"=>$q['idx']));
            $qry->join("employee_info_1","master_paymentmanager.second_manager_employee_idx=employee_info_1.employee_idx",array("employee_idx"=>"employee_idx","employee_name_kanji_1"=>"employee_name_kanji_1","employee_name_kanji_2"=>"employee_name_kanji_2","company_mail"=>"company_mail"),"INNER");
            $qry->where(array(
                "employee_info_1.work_status"=>"0",
            ));
            $payment_manager = $this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            $payment_manager['employee_idx']=$payment_manager['second_manager_employee_idx'];
        }

        $payment_manager['name']=$payment_manager['employee_name_kanji_1']." ".$payment_manager['employee_name_kanji_2'];        
        return $payment_manager;
    }
    public function setPaymentmanagerInfo($p){
        $qry=$this->sql->select("master_paymentmanager")->where(array(
            "idx"=>$p['idx']
        ));
        $r=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();

        if($r['idx']==''){
            $qry=$this->sql->insert("master_paymentmanager")->values(array(
                "consent_type_name"=>$p['consent_type_name'],
                "first_manager_employee_idx"=>$p['first_manager_employee_idx'],
                "second_manager_employee_idx"=>$p['second_manager_employee_idx'],
                "wdate"=>date("Y-m-d H:i:s")
            ));
            return $this->sql->prepareStatementForSqlObject($qry)->execute();
        }else{
            $qry=$this->sql->update("master_paymentmanager")->set(array(
                "consent_type_name"=>$p['consent_type_name'],
                "first_manager_employee_idx"=>$p['first_manager_employee_idx'],
                "second_manager_employee_idx"=>$p['second_manager_employee_idx'],
                "wdate"=>date("Y-m-d H:i:s")
            ))->where(array(
                "idx"=>$p['idx'],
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


    public function insertFamilyInfo($salaryValue) {
        $qry = $this->sql->insert("employee_info_familyinfo")->values($salaryValue);
        return $this->sql->prepareStatementForSqlObject($qry)->execute();
    }

    public function updateFamilyInfo($salaryValue) {
        $qry = $this->sql->update("employee_info_familyinfo")
                        ->set($salaryValue)
                        ->where(['employee_idx' => $salaryValue['employee_idx']]);
        return $this->sql->prepareStatementForSqlObject($qry)->execute();
    }

    public function getFamilyList(){
        $qry = $this->sql->select("employee_info_familyinfo");
        $res=$this->sql->prepareStatementForSqlObject($qry)->execute();
        $rets=[];
        foreach($res as $r){
            $rets[]=$r;
        }
        return $rets;
    }

    public function getfamilyInfo($q){
        $qry=$this->sql->select("employee_info_familyinfo")->where("employee_idx='".$q['employee_idx']."'");
        $res=$this->sql->prepareStatementForSqlObject($qry)->execute();
        $rets=[];
        foreach($res as $r){
            $rets[]=$r;
        }
        return $rets;
    }

    public function getInsuranceId(){

        // 가장 큰 ID 값을 가져오는 쿼리 실행
        $qry = $this->sql->select("master_insurance_master")->columns(['max_id' => new \Zend\Db\Sql\Expression('MAX(CAST(id AS UNSIGNED))')]);
        $res = $this->sql->prepareStatementForSqlObject($qry)->execute();
        
        // 결과에서 가장 큰 ID 값을 가져오기
        $row = $res->current();
        $maxId = $row['max_id'] ?? 0; // NULL이면 0 처리

        $nextId = $maxId + 1;

        return str_pad($nextId, 2, '0', STR_PAD_LEFT);
    }
    

    public function setInsuranceMasterInfo($p){
        if($p['actions']=='edit'){
            unset($p['actions']);

            $qry=$this->sql->select("master_insurance_master")->where(["id" => $p['id']]);
            $res=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            if (!$res) {
                return 'notfound'; // ID가 존재하지 않으면 오류 반환
            }
            if (empty($p['insurance_enddate'])) {
                $p['insurance_enddate'] = null;
            }
            
            $qry=$this->sql->update("master_insurance_master")->set($p)->where(["id" => $p['id']]);
            $this->sql->prepareStatementForSqlObject($qry)->execute();
            return 'ok';
        }else{
            unset($p['actions']);
            $qry=$this->sql->select("master_insurance_master")->where(["id" => $p['id']]);
            $res=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            if ($res) {
                return 'existscode'; // 동일한 holiday_date가 있으면 중복 처리
            }
            if (empty($p['insurance_enddate'])) {
                $p['insurance_enddate'] = null;
            }
            
            $qry = $this->sql->insert("master_insurance_master")->values($p);

            $this->sql->prepareStatementForSqlObject($qry)->execute();
            return 'ok';
        }
        return $res;
    }

    public function getInsuranceMaster(){
        $qry = $this->sql->select("master_insurance_master");
        $res=$this->sql->prepareStatementForSqlObject($qry)->execute();
        $rets=[];
        foreach($res as $r){
            $rets[]=$r;
        }
        return $rets;
    }
    public function getInsuranceMasterInfo($q){
        $qry=$this->sql->select("master_insurance_master")->where("id='".$q['id']."'");
        $res=$this->sql->prepareStatementForSqlObject($qry)->execute();
        $rets=[];
        foreach($res as $r){
            $rets[]=$r;
        }
        return $rets;
    }

    public function getremuneratedata($q){
        $qry = $this->sql->select("master_remunerate_data")
        ->where(array(
             "(left(remunerate_startdate,4)='" . $q['dates'] . "')",
            "remunerate_enddate" => null
        ));
        $res=$this->sql->prepareStatementForSqlObject($qry)->execute();

        $rets=[];
        foreach($res as $r){
            $rets[]=$r;
        }

        return $rets;
    }
    
    public function getremuneratedataInfo($q){
        $qry=$this->sql->select("master_remunerate_data")->where("id='".$q['id']."'");
        $res=$this->sql->prepareStatementForSqlObject($qry)->execute();
        $rets=[];
        foreach($res as $r){
            $rets[]=$r;
        }
        return $rets;
    }

    public function setremuneratedataInfo($p){
        $p['monthly_payment'] = str_replace(',', '', $p['monthly_payment']);
        $p['monthly_min'] = str_replace(',', '', $p['monthly_min']);
        $p['monthly_max'] = str_replace(',', '', $p['monthly_max']);
        if($p['actions']=='edit'){
            unset($p['actions']);

            $qry=$this->sql->select("master_remunerate_data")->where(["id" => $p['id']]);
            $res=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            if (!$res) {
                return 'notfound'; // ID가 존재하지 않으면 오류 반환
            }
            
            if (empty($p['remunerate_enddate'])) {
                $p['remunerate_enddate'] = null;
            }

            $qry=$this->sql->update("master_remunerate_data")->set($p)->where(["id" => $p['id']]);
            $this->sql->prepareStatementForSqlObject($qry)->execute();
            return 'ok';
        }else{
            unset($p['actions']);
            $qry=$this->sql->select("master_remunerate_data")->where(["id" => $p['id']]);
            $res=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            if ($res) {
                return 'existscode'; // 동일한 holiday_date가 있으면 중복 처리
            }

            if (empty($p['remunerate_enddate'])) {
                $p['remunerate_enddate'] = null;
            }

            $qry = $this->sql->insert("master_remunerate_data")->values($p);

            $this->sql->prepareStatementForSqlObject($qry)->execute();
            return 'ok';
        }
        return $res;
    }

    public function getRemunerateId(){

        // 가장 큰 ID 값을 가져오는 쿼리 실행
        $qry = $this->sql->select("master_remunerate_data")->columns(['max_id' => new \Zend\Db\Sql\Expression('MAX(CAST(id AS UNSIGNED))')]);
        $res = $this->sql->prepareStatementForSqlObject($qry)->execute();
        
        // 결과에서 가장 큰 ID 값을 가져오기
        $row = $res->current();
        $maxId = $row['max_id'] ?? 0; // NULL이면 0 처리

        $nextId = $maxId + 1;

        return str_pad($nextId, 2, '0', STR_PAD_LEFT);
    }

    public function searchrankId($p){
        // 먼저 id = 50 데이터 가져오기
        $qry50=$this->sql->select("master_remunerate_data")->where(["id" => 50]);

        $res50 = $this->sql->prepareStatementForSqlObject($qry50)->execute()->current();
        // id = 50의 데이터가 존재하고, p['revised_salary']가 id = 50의 monthly_min 값보다 크거나 같으면
        if ($res50 && $p['revised_salary'] >= $res50['monthly_min']) {
            return $res50; // id = 50의 데이터를 반환
        }
    
        // 일반 조건에 따라 데이터 검색
        $qry = $this->sql->select("master_remunerate_data", "*", []);
        $res = $this->sql->prepareStatementForSqlObject($qry)->execute();
    
        // 일반 조건 반복 확인
        foreach ($res as $row) {
            if ($row['monthly_min'] <= $p['revised_salary'] && $row['monthly_max'] >= $p['revised_salary']) {
                // 조건에 맞는 데이터 반환
                return $row;
            }
        }
    
        // 조건에 맞는 데이터가 없을 경우 null 반환
        return null;
    }

    public function getincomedata($q){
        $qry = $this->sql->select("master_income_data")
        ->where(array(
            "(left(income_startdate,4)='" . $q['dates'] . "')",
            "income_enddate" => null
        ));
        $res=$this->sql->prepareStatementForSqlObject($qry)->execute();
        $rets=[];
        foreach($res as $r){
            $rets[]=$r;
        }
        return $rets;
    }
    
    public function setincomeInfo($p){
        $fields = [
            'income_min', 'income_max', 'income_zero', 'income_first', 'income_second',
            'income_third', 'income_fourth', 'income_fifth', 'income_sixth',
            'income_seventh', 'income_amount_tax'
        ];
    
        foreach ($fields as $field) {
            // 값이 존재하면 콤마 제거 후 숫자로 변환, 없으면 0으로 설정
            $p[$field] = isset($p[$field]) && $p[$field] !== ''
                ? (int) str_replace(',', '', $p[$field])
                : 0;
        }

        if($p['actions']=='edit'){
            unset($p['actions']);

            $qry=$this->sql->select("master_income_data")->where(["id" => $p['id']]);
            $res=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            if (!$res) {
                return 'notfound'; // ID가 존재하지 않으면 오류 반환
            }
            
            if (empty($p['income_enddate'])) {
                $p['income_enddate'] = null;
            }

            $qry=$this->sql->update("master_income_data")->set($p)->where(["id" => $p['id']]);
            $this->sql->prepareStatementForSqlObject($qry)->execute();
            return 'ok';
        }else{
            unset($p['actions']);
            $qry=$this->sql->select("master_income_data")->where(["id" => $p['id']]);
            $res=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            if ($res) {
                return 'existscode'; // 동일한 holiday_date가 있으면 중복 처리
            }

            if (empty($p['income_enddate'])) {
                $p['income_enddate'] = null;
            }

            $qry = $this->sql->insert("master_income_data")->values($p);

            $this->sql->prepareStatementForSqlObject($qry)->execute();
            return 'ok';
        }
        return $res;
    }
    
    public function getincomedataInfo($q){
        $qry=$this->sql->select("master_income_data")->where("id='".$q['id']."'");
        $res=$this->sql->prepareStatementForSqlObject($qry)->execute();
        $rets=[];
        foreach($res as $r){
            $rets[]=$r;
        }
        return $rets;
    }
}