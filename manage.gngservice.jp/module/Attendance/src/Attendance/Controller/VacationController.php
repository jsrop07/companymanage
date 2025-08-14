<?php
namespace Attendance\Controller;

use Zend\Mvc\Controller\Plugin\Layout;
use Zend\Mvc\Controller\AbstractActionController;
use Attendance\Model;
use Zend\Mvc\MvcEvent;
use Zend\View\Model\ViewModel;
use Zend\View\Model\JsonModel;

use Zend\Mail;
use Zend\Mime\Message as MimeMessage;
use Zend\Mime\Part as MimePart;
use Zend\Mail\Transport\Smtp as SmtpTransport;
use Zend\Mail\Transport\SmtpOptions;

class VacationController extends AbstractActionController
{
	public function loginCheck(){
		if($_SESSION['userInfo']['user_email']==''){
			$this->redirect()->toUrl("/user/loginstart?rurl=".$_SERVER['REQUEST_URI']);
		}
	}


	public function indexAction(){
		$this->redirect()->toUrl("/vacation/top");

	}

	public function apiAction(){
		$vm= new JsonModel();

		$r=$this->params()->fromRoute();
		$p=$this->params()->fromPost();
		$tbl=$this->getServiceLocator()->get('VacationTable');
		$commontbl=$this->getServiceLocator()->get('CommonTable');
		switch($p['action']){

            case "getversion":
                if($p['os']==''){
                    $vm->result='error';
                    $vm->resultcode='NO OS, EX: "ANDROID" or "IOS"';
                    return $vm;
                }
                $res=$tbl->getVersion($p);
                $vm->result='0';
                $vm->version=$res['version'];
                $vm->release_date=date("YmdHis",strtotime($res['release_date']));
                break;


		}
		return $vm;

	}




    public function topAction(){
        $this->loginCheck();
        $config=$this->getServiceLocator()->get('config');
        $tbl=$this->getServiceLocator()->get('VacationTable');

        $p=$this->params()->fromPost();
        $q=$this->params()->fromQuery();
        $r=$this->params()->fromRoute();
        $vm=new ViewModel();
        if($q['dates']==''){
            $q['dates']=date("Y");
        }
        $vm->dates=$q['dates'];
        if($q['sort']==''){$q['sort']='depart_asc';}
        $vm->sort=$q['sort'];
        $vm->search_key=str_replace("'",'"',$q['search_key']);
        $vm->vacationlist=$tbl->getAllMemberList($q);

        $this->layout()->setVariables(array('config'=>$config));
        $vm->setTemplate("attendance/vacation/top");
        return $vm;
    }



	public function monthAction(){
		$this->loginCheck();
		$config=$this->getServiceLocator()->get('config');
        $tbl=$this->getServiceLocator()->get('VacationTable');

        /*20240820 - 自分の所属ではない場合表示しない*/
        $perm = json_decode($_SESSION['userInfo']['permission']);
        if($perm->edit=='n' && $perm->delete=='n'){
            header('Content-Type: text/html; charset=utf-8');
            echo "<script type='text/javascript'>alert('権限がありません。');history.go(-1);</script>";
            exit;
        }


		$p=$this->params()->fromPost();
		$q=$this->params()->fromQuery();
		$r=$this->params()->fromRoute();
		$vm=new ViewModel();
        if($q['dates']==''){
            $q['dates']=date("Y-m");
        }
        $vm->dates=$q['dates'];
        if($q['sort']==''){$q['sort']='date_desc';}
        $vm->sort=$q['sort'];
        $vm->search_key=str_replace("'",'"',$q['search_key']);
        $vm->vacationlist=$tbl->getVacationList($q);

		$this->layout()->setVariables(array('config'=>$config));
		$vm->setTemplate("attendance/vacation/month");
		return $vm;
	}


    public function yearAction(){
        $this->loginCheck();
        $config=$this->getServiceLocator()->get('config');
        $tbl=$this->getServiceLocator()->get('VacationTable');

        /*20240820 - 自分の所属ではない場合表示しない*/
        $perm = json_decode($_SESSION['userInfo']['permission']);
        if($perm->edit=='n' && $perm->delete=='n'){
            header('Content-Type: text/html; charset=utf-8');
            echo "<script type='text/javascript'>alert('権限がありません。');history.go(-1);</script>";
            exit;
        }

        $p=$this->params()->fromPost();
        $q=$this->params()->fromQuery();
        $r=$this->params()->fromRoute();
        $vm=new ViewModel();
        if($q['dates']==''){
            $q['dates']=date("Y");
        }
        $vm->dates=$q['dates'];
        if($q['sort']==''){$q['sort']='date_desc';}
        $vm->sort=$q['sort'];
        $vm->search_key=str_replace("'",'"',$q['search_key']);
        $vm->vacationlist=$tbl->getVacationListYear($q);

        $this->layout()->setVariables(array('config'=>$config));
        $vm->setTemplate("attendance/vacation/year");
        return $vm;
    }



    public function memberAction(){
        $this->loginCheck();
        $config=$this->getServiceLocator()->get('config');
        $tbl=$this->getServiceLocator()->get('VacationTable');

        /*20240820 - 自分の所属ではない場合表示しない*/
        $perm = json_decode($_SESSION['userInfo']['permission']);
        if($perm->edit=='n' && $perm->delete=='n'){
            header('Content-Type: text/html; charset=utf-8');
            echo "<script type='text/javascript'>alert('権限がありません。');history.go(-1);</script>";
            exit;
        }


        $p=$this->params()->fromPost();
        $q=$this->params()->fromQuery();
        $r=$this->params()->fromRoute();
        $vm=new ViewModel();
        if($q['dates']==''){
            $q['dates']=date("Y");
        }
        $vm->dates=$q['dates'];
        if($q['sort']==''){$q['sort']='amount_asc';}
        $vm->sort=$q['sort'];
        $vm->search_key=str_replace("'",'"',$q['search_key']);
        $vm->vacationlist=$tbl->getVacationMemberList($q);

        $this->layout()->setVariables(array('config'=>$config));
        $vm->setTemplate("attendance/vacation/member");
        return $vm;
    }



    public function memberdetailAction(){
        $this->loginCheck();
        $config=$this->getServiceLocator()->get('config');
        $tbl=$this->getServiceLocator()->get('VacationTable');

        $p=$this->params()->fromPost();
        $q=$this->params()->fromQuery();
        $r=$this->params()->fromRoute();
        $vm=new ViewModel();
        if($q['dates']==''){
            $q['dates']=date("Y");
        }
        $vm->dates=$q['dates'];
        if($q['sort']==''){$q['sort']='date_desc';}
        $vm->sort=$q['sort'];
        $vm->search_key=str_replace("'",'"',$q['search_key']);
        $vm->data=$tbl->getVacationMemberInfo($q);
        $vm->remainPrev = $vm->data['holidays_prevyear'] - $vm->data['holidays_prevyear_used_history'];
        $vm->remain = $vm->data['holidays'] - $vm->data['holidays_used_history'];
        $vm->remainPrevAndHoliday = $vm->remainPrev + $vm->data['holidays'];

        $holidaysHistory = $vm->data['holidays_history'];
        $baseYear = (int)$q['dates'];
        $fiscalStart = strtotime($baseYear . '-04-01');
        $fiscalEnd   = strtotime(($baseYear + 1) . '-03-31');

        $minusTotal = 0;
        $plusTotal = 0;

        foreach ($holidaysHistory as $history) {
            $wdate = strtotime($history['wdate']);

            if (
                $wdate >= $fiscalStart && $wdate <= $fiscalEnd &&
                in_array((int)$history['reason_type'], [10, 11, 12], true)
            ) {
                if ($history['pm'] === 'minus') {
                    $minusTotal += floatval($history['amount']);
                } elseif ($history['pm'] === 'plus') {
                    $plusTotal += floatval($history['amount']);
                }
            }
        }

        $vm->totalUseYasumi = $minusTotal - $plusTotal;

        $zenzen = 0;
        $sum = 0;
        
        $start = strtotime('2023-04-01');
        $end = strtotime('2024-03-31');
        
        foreach ($vm->data['holidays_history'] as $entry) {
            $wdate = strtotime($entry['wdate']);
        
            if (strpos($entry['reason'], '2023年度の年次休暇付与') !== false) {
                $zenzen += floatval($entry['amount']);
            }
        
            if ($entry['pm'] === 'minus' && $wdate >= $start && $wdate <= $end) {
                $sum += floatval($entry['amount']);
            }
        }
        
        $vm->zenzensum = $zenzen - $sum;
    
        
        $this->layout()->setVariables(array('config'=>$config));
        $vm->setTemplate("attendance/vacation/memberdetail");
        return $vm;
    }

    // public function updateVacationUsageAction() {
    //     $this->loginCheck();
    //     $tbl = $this->getServiceLocator()->get('VacationTable');
    //     $q = $this->params()->fromQuery();
    //     $employee_idx = $q['employee_idx'] ?? null;

    //     if (!$employee_idx) {
    //         die('employee_idx is required');
    //     }

    //     $data = $tbl->getVacationMemberInfo(['employee_idx' => $employee_idx]);

    //     // 기준 연도 설정
    //     $currentYear = date('Y');
    //     $fiscalNow = (date('n') >= 4) ? intval($currentYear) : intval($currentYear) - 1;
    //     $targetYears = [$fiscalNow - 1, $fiscalNow];

    //     $yearlyUsage = [];

    //     foreach ($data['holidays_history'] as $entry) {
    //         $wdate = strtotime($entry['wdate']);
    //         $ymd = date('Y-m-d', $wdate);
    //         $month = intval(date('n', $wdate));
    //         $year = intval(date('Y', $wdate));
    //         $reasonType = $entry['reason_type'];

    //         // 대상 타입만 처리
    //         if (!in_array($reasonType, ['10', '11', '12'])) {
    //             continue;
    //         }

    //         // 회계연도 계산
    //         $fiscalYear = ($month >= 4) ? $year : $year - 1;

    //         if (!in_array($fiscalYear, $targetYears)) {
    //             continue;
    //         }

    //         // amount 계산 방식
    //         $amount = floatval($entry['amount']);
    //         $pm = $entry['pm'];

    //         if ($pm === 'minus') {
    //             $actualAmount = ($amount < 0) ? $amount : -abs($amount);
    //         } elseif ($pm === 'plus') {
    //             $actualAmount = abs($amount);
    //         } else {
    //             $actualAmount = 0;
    //         }

    //         if (!isset($yearlyUsage[$fiscalYear])) {
    //             $yearlyUsage[$fiscalYear] = 0;
    //         }

    //         $yearlyUsage[$fiscalYear] += $actualAmount;
    //     }

    //     // 결과 할당
    //     $prevUsed = isset($yearlyUsage[$fiscalNow - 1]) ? $yearlyUsage[$fiscalNow - 1] : 0;
    //     $currentUsed = isset($yearlyUsage[$fiscalNow]) ? $yearlyUsage[$fiscalNow] : 0;

    //     // // DB 업데이트
    //     // echo "\n== 계산 결과 ==\n";
    //     // echo "holidays_used (current): {$currentUsed}\n";
    //     // echo "holidays_prevyear_used: {$prevUsed}\n";
    //     // echo "</pre>";

    //     // // 실제 DB 업데이트 전에 중단 (디버깅 시 사용)
    //     // exit;
    //     $tbl->updateVacationUsage($employee_idx, -$currentUsed, -$prevUsed);

    //     // 리디렉션
    //     return $this->redirect()->toUrl("/vacation/memberdetail?employee_idx={$employee_idx}");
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