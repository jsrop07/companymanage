<?php
namespace Resources\Controller;

use Zend\Mvc\Controller\Plugin\Layout;
use Zend\Mvc\Controller\AbstractActionController;
use Resources\Model;
use Zend\Mvc\MvcEvent;
use Zend\View\Model\ViewModel;
use Zend\View\Model\JsonModel;

use Zend\Mail;
use Zend\Mime\Message as MimeMessage;
use Zend\Mime\Part as MimePart;
use Zend\Mail\Transport\Smtp as SmtpTransport;
use Zend\Mail\Transport\SmtpOptions;

use Dompdf\Dompdf;
use Dompdf\Options;

use DOMPDFModule\View\Model\PdfModel;

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

use Resources\Model\MailRequest;

use Zend\Paginator\Paginator;
use Zend\Paginator\Adapter\ArrayAdapter;

class IndexController extends AbstractActionController
{
	public function loginCheck(){
		if($_SESSION['userInfo']['user_email']==''){
			$this->redirect()->toUrl("/user/loginstart?rurl=".$_SERVER['REQUEST_URI']);
		}
	}


	public function indexAction(){

		$this->redirect()->toUrl("/resources/employee");

	}

	function hankakutozenkaku($str){
        $val =  str_replace("1","１",
                str_replace("2","２",
                str_replace("3","３",
                str_replace("4","４",
                str_replace("5","５",
                str_replace("6","６",
                str_replace("7","７",
                str_replace("8","８",
                str_replace("9","９",
                str_replace("0","０",
            $str
        ))))))))));

        $val =  str_replace("A","Ａ",
                str_replace("B","Ｂ",
            $val
        ));

        return $val;
	}



	public function pointAction(){
		$vm= new ViewModel();

		$r=$this->params()->fromRoute();
		$p=$this->params()->fromPost();
		$q=$this->params()->fromQuery();
		$tbl=$this->getServiceLocator()->get('ResourcesTable');
		switch($r['subaction']){
			case 'remainlist':
				$vm->data = $tbl->getPointRemainList($p);
		        $vm->settemplate('point/remainlist.phtml');
				break;
			case 'history':
		        $vm->employee_idx->$q['employee_idx'];
				$vm->data = $tbl->getPointHistory($q);
				$vm->datasum = $tbl->getPointHistorySummary($q);
				$vm->employee_info = $tbl->getEmployeeInfo($q['employee_idx']);
				$vm->q = $q;
		        $vm->data->setCurrentPageNumber((int) $this->params()->fromQuery('page', 1));
		        $vm->data->setItemCountPerPage(30);
		        $vm->settemplate('point/history.phtml');
				break;
			case 'write':
		        $vm->employee_idx->$q['employee_idx'];
				$vm->employee_info = $tbl->getEmployeeInfo($q['employee_idx']);
				if($p['point_type']){
					$tbl->setPointInfo($p);
		            header('Content-Type: text/html; charset=utf-8');
		            echo "<script type='text/javascript'>alert('追加しました。');location.href='/resources/point/history?employee_idx=".$vm->employee_info['data1']['employee_idx']."';</script>";
		            exit;
				}
				$vm->q = $q;
		        $vm->settemplate('point/write.phtml');
				break;
			default:
				$vm->data = $tbl->getPointRemainList($p);
		        $vm->settemplate('point/remainlist.phtml');
				break;
		}
		return $vm;
		$vm->settemplate('point/remainlist.phtml');

	}

	// public function setPointHistoryAction(){
	// 	ob_clean(); 

	// 	header('Content-Type: application/json; charset=utf-8');

	// 	$p = $this->params()->fromPost();
		
	// 	$restbl=$this->getServiceLocator()->get('ResourcesTable');
	// 	$vm = new \stdClass();

	// 	$vm->getid = $restbl->setPointHistory();
	// 	$vm->getid = $restbl->setPointChange();
	// 	echo json_encode($vm->getid);
	// 	exit;
	// }

	public function salarydataAction(){
		$vm=new ViewModel();
		$p=$this->params()->fromPost();
		$q=$this->params()->fromQuery();
		$tbl=$this->getServiceLocator()->get('MasterTable');
		$restbl=$this->getServiceLocator()->get('ResourcesTable');
		$filter = $this->params()->fromQuery('salary_type');

		if ($filter !== null && $filter !== '') {
            $employee_list = $restbl->salaryFilter($filter);
		} else {
            $employee_list = $restbl->getTotalEmployeeList();
		}
		
		$param['allload'] = 'yes';
		$param['work_status'] = '0';
		$vm->employeelist = $restbl->getEmployeeList($param);
        $employee_calc = $restbl->getSalaryDataWithTotalAmounts(); // 합산된 급여 데이터를 가져옵니다

        $formatted_employee_list = [];
        foreach ($employee_list as $employeeRow) {
            // 합산된 급여 데이터가 존재할 경우, 이를 리스트에 추가
            $formatted_employee_list[] = [
                'id' => $employeeRow->total_idx,
                'object' => $employeeRow->salary_type,
                'title' => $employeeRow->salary_title,
                'payment_date' => $employeeRow->payment_date,
                'transmission_date' => $matching_calc['sending_statement_date'],
                'employee_idxs' => $employee_idxs_array,
                'memo' => $employeeRow->total_memo,
                'wdate' => $employeeRow->wdate,
                'writer' => $employeeRow->writer,
                'approve_date' => $employeeRow->approve_date,
                'approver' => $employeeRow->approver,
                'update' => $employeeRow->update,
                'status' => $employeeRow->total_status,

                'year' => $employeeRow->year,
                'month' => $employeeRow->month,
            ];
        }

        $monthlyTotals = []; // 월별 합계를 저장할 배열

        // 데이터 가져오기 및 그룹화와 합계 계산
        foreach ($formatted_employee_list as $monthcalc) {
            $q['dates'] = $monthcalc['year'];
            $q['month'] = $monthcalc['month'];
            $vm->data = $restbl->getSalaryDataList($q); // 데이터 가져오기
        
            // 가져온 데이터를 year와 month별로 그룹화하고 합산
            foreach ($vm->data['memberinfo'] as $item) {
                $year = $item['year'];
                $month = $item['month'];
                $amount1 = (int) $item['total_salary_amount']; // 첫 번째 금액
                $amount2 = (int) $item['salary_total_social_insurance']; // 두 번째 금액
                $amount3 = (int) $item['salary_tax_income']; // 세 번째 금액
                $amount4 = (int) $item['salary_tax_amount']; // 네 번째 금액
        
                // year, month 키 초기화
                if (!isset($monthlyTotals[$year])) {
                    $monthlyTotals[$year] = [];
                }
                if (!isset($monthlyTotals[$year][$month])) {
                    $monthlyTotals[$year][$month] = [
                        'total_salary_amount' => 0,
                        'salary_total_social_insurance' => 0,
                        'salary_tax_income_and_amount' => 0,
                    ];
                }
        
                // 금액 합산
                $monthlyTotals[$year][$month]['total_salary_amount'] += $amount1;
                $monthlyTotals[$year][$month]['salary_total_social_insurance'] += $amount2;
                $monthlyTotals[$year][$month]['salary_tax_income_and_amount'] += ($amount3 + $amount4);
            }
        }

		$vm->employee_list = $formatted_employee_list;
		$vm->month_total = $monthlyTotals;

		$paginatorAdapter = new ArrayAdapter($formatted_employee_list);
		$vm->employee_list = new Paginator($paginatorAdapter);
		$vm->employee_list->setCurrentPageNumber((int) $this->params()->fromQuery('page', 1));
		$vm->employee_list->setItemCountPerPage(10);
		
		$currentPage = $vm->employee_list->getCurrentPageNumber(); 
		$itemsPerPage = $vm->employee_list->getItemCountPerPage();
		$startCurrentNum = $vm->employee_list->getTotalItemCount() - (($currentPage - 1) * $itemsPerPage);
		$totalEmployeeNum = $vm->employee_list->getTotalItemCount();
		
		$vm->currentPage = $currentPage;
		$vm->itemsPerPage = $itemsPerPage;
		$vm->startCurrentNum = $startCurrentNum;
		$vm->totalEmployeeNum = $totalEmployeeNum;

        // print_r($vm->employeelist);
        // print_r("<br>");
        // print_r("<br>");
        // print_r("<br>");
        // print_r($formatExplode);exit;
        
		$vm->settemplate('resources/salarydata/newlist.phtml');

		return $vm;
	}

    public function sendMailConfirmAction()
	{
			set_time_limit(0);
			$p = $this->params()->fromPost();
			$tbl = $this->getServiceLocator()->get('MasterTable');
			$restbl = $this->getServiceLocator()->get('ResourcesTable');

            $id = $p['id'];
            $year = $p['dates'];
            $month = $p['month'];

            $changeIraiStatus = $restbl->changeIraiStatus($id);

            $five = ['idx' => 5]; // 배열 형식으로 설정
            $salaryManager = $tbl->getPaymentmanagerInfo($five);
            $firstManager = $salaryManager['first_manager_employee_idx'];
            $secondManger = $salaryManager['second_manager_employee_idx'];
            $currentManagerIdx = $_SESSION['userInfo']['user_idx'];
            
            $confirmManagerMail = $tbl->confirmManagerIdx($firstManager);

            $firstManagerMail = $confirmManagerMail['company_mail'];

            // 관리자 정보 및 메일 설정
			$managerInfo = $_SESSION['userInfo'];
			$mail = new MailRequest();
			$param['config'] = $this->getConfig();

            $salaryurl = $param['config']['salaryurl'];

			$param['managerEmail'] = $param['config']['smtp']['connection_config']['username'];
			$param['password'] = $param['config']['db']['password'];
			$param['smtp_password'] = $param['config']['smtp']['connection_config']['password'];
			$param['title'] = "給与データ承認について";
			// $param["title"] = str_replace("{{month}}", $id, $param["title"]);

			$failCount = 0;
			$errors = [];

            $param['email'] = $firstManagerMail;
            $param['content'] = "給与承認者様\n\n"
                            . "お疲れ様です。\n"
                            . "給与データの承認状況をご確認ください。\n\n"
                            . "ページ：{{salaryurl}}?id={{id}}&year={{year}}&month={{month}}";

            $param["content"] = str_replace("{{salaryurl}}", $salaryurl['salaryurl'], $param["content"]);
            $param["content"] = str_replace("{{id}}", $id, $param["content"]);
            $param["content"] = str_replace("{{year}}", $year, $param["content"]);
            $param["content"] = str_replace("{{month}}", $month, $param["content"]);
            
            try {
                    $mail->mailsender($param); 
                    $successCount++;
            } catch (\Exception $e) {
                    $failCount++;
                    $errors[] = [
                            'error' => $e->getMessage(),
                    ];
            }
			return new JsonModel([
					'status' => $failCount === 0 ? 'OK' : 'PARTIAL_FAIL',
					'failCount' => $failCount,
					'errors' => $errors,
			]);
	}


	public function salarydatadetailAction(){
        $vm=new ViewModel();
        $p=$this->params()->fromPost();
        $q=$this->params()->fromQuery();
        $salaryid=$q['id'];
        $vm->salaryid = $salaryid;
        $tbl=$this->getServiceLocator()->get('MasterTable');
        $restbl=$this->getServiceLocator()->get('ResourcesTable');

        // if($q['dates']==''){
        //     $q['dates']=date("Y");
        // }
        // if($q['month']==''){
        //     $q['month']=date("m");
        // }
        $vm->dates=$q['dates'];
        $vm->month=$q['month'];
        $vm->routeId=$q['id'];
        
        $five = ['idx' => 5];
        $salaryManager = $tbl->getPaymentmanagerInfo($five);
        $vm->firstManager = $salaryManager['first_manager_employee_idx'];
        $vm->secondManger = $salaryManager['second_manager_employee_idx'];

        $six = ['idx' => 6];
        $salaryWriteManager = $tbl->getPaymentmanagerInfo($six);
        $vm->firstWriteManager = $salaryWriteManager['first_manager_employee_idx'];
        $vm->secondWriteManger = $salaryWriteManager['second_manager_employee_idx'];


        $vm->currentManagerIdx = $_SESSION['userInfo']['user_idx'];
        
        $salaryData = $restbl->getSalaryDataList($q);
        $vm->data = $salaryData;
        $vm->salaryidx=$restbl->ReadByIdx($salaryid);

				// $employeeYearMonth  = $restbl->ReadByYearMonth($q['dates'],$q['month']);
				// $vm->emymIdx = $employeeYearMonth['total_idx'];
				
        $idxExplode=explode(',',$getSalaryId['employee_idxs']);
        $param['allload']='yes';
        $param['work_status']='0';
        $param['dates']=$q['dates'];
        $param['month']=$q['month'];
				
        $vm->employeelist = $restbl->getEmployeeList($param);
        $employeelist = $restbl->getEmployeeList($param);
        $vm->countList = count($salaryData['memberinfo']);
        $employeeIdxList = array_column($employeelist, 'employee_idx');
        $salaryDataList = [];
        foreach ($employeeIdxList as $employee_idx) {
            $salaryDataList[] = $restbl->getEmployeeSalary($employee_idx);
        }
        $vm->getEmployeeSalary = $salaryDataList;


        $paginatorAdapter = new ArrayAdapter($salaryData);
        $vm->salaryData = new Paginator($paginatorAdapter);
        $vm->salaryData->setCurrentPageNumber((int) $this->params()->fromQuery('page', 1));
        $vm->salaryData->setItemCountPerPage(3);
        $currentPage = $vm->salaryData->getCurrentPageNumber(); 
        $itemsPerPage = $vm->salaryData->getItemCountPerPage();

        $startCurrentNum = $vm->salaryData->getTotalItemCount() - (($currentPage - 1) * $itemsPerPage);
        $totalEmployeeNum = $vm->salaryData->getTotalItemCount();
        
        $vm->currentPage = $currentPage;
        $vm->itemsPerPage = $itemsPerPage;
        $vm->startCurrentNum = $startCurrentNum;
        $vm->totalEmployeeNum = $totalEmployeeNum;





        $vm->settemplate('resources/salarydata/list.phtml');
        
        return $vm;
    }
		
		public function writercancelAction() {
			// POST 데이터 가져오기
			$p = $this->params()->fromPost();
	
			// cancelIdxs 분리
			$p['cancelIdxs'] = is_string($p['cancelIdxs']) 
					? explode(',', $p['cancelIdxs']) 
					: (array)$p['cancelIdxs'];
	
			// ResourcesTable 모델 호출
			$restbl = $this->getServiceLocator()->get('ResourcesTable');
			$cancelStatus = $restbl->cancelStatus($p);
			echo json_encode($cancelStatus);
			exit; // 스크립트 종료
	}


		public function changeStatusAction(){
			set_time_limit(0);
			$p = $this->params()->fromPost();
			$restbl = $this->getServiceLocator()->get('ResourcesTable');
			$vm = new \stdClass(); // 빈 객체 생성하여 Warning 방지
			$change = $restbl->changeStatus($p);
			// 5. JSON 출력
			echo json_encode($change);
			exit; // 스크립트 종료
		}

		public function downloadPdfAction()
		{
            $p = $this->params()->fromPost();
            $restbl = $this->getServiceLocator()->get('ResourcesTable');
            if (empty($p['dates'])) {
                    $p['dates'] = date("Y");
            }
            if (empty($p['month'])) {
                    $p['month'] = date("m");
            }
            $familyData = $restbl->getPdfFamilyCount($p);
            
            $salaryData = $restbl->getSalaryDataForPdfInfo($p);
            if (empty($salaryData)) {
                    return json_encode(["error" => "No data available."]);
            }
            
            $result = [];   
            foreach ($salaryData as $index => $salary) {
                    $htmlTemplatePath = $_SERVER['DOCUMENT_ROOT'] . "/pdf/salary_sheet.html";
            if (!file_exists($htmlTemplatePath)) {
                    return json_encode(["error" => "HTML template not found"]);
            }
            $familyCount = 0;
            if (isset($familyData[$index])) {
                $familyCount = count(array_filter($familyData[$index], fn($value) => !empty($value)));
            }

						$today = date('Ymd');

						$reiwaYear = $salary['year'] - 2018;  // 레이와 연도 계산

						$salaryMonth = $salary['month'];  // 급여 월
						if ($salaryMonth == 0) {
								$salaryMonth = 12;  // 월이 0이면 12월로 설정
								$reiwaYear--;  // 레이와 연도를 한 해 전으로 설정
						}
						
						// 급여 관련 텍스트
						$salaryText = "令和 {$reiwaYear}年{$salaryMonth}月分給与";
						
						// 만약 급여 월이 12월이라면, 다음 해의 1월로 설정
						if ($salaryMonth == 12) {
								$nextReiwaYear = $reiwaYear + 1;  // 레이와 연도를 1 증가시킴
								$salaryText .= "（令和 {$nextReiwaYear}年1月支給）";  // 1월로 표시
						} else {
							$nextMonth = $salaryMonth + 1; // 월을 1 증가시킴
							$salaryText .= "（令和 {$reiwaYear}年{$nextMonth}月 1日支給）";
					}
						
						if ($salary['month'] == 12) {
							$nextReiwaYear = $reiwaYear + 1; // 레이와 연도를 1 증가시킴
							$salaryTextShort = "（令和 {$nextReiwaYear}年1月 1日支給）"; // 1월로 표시
					} else {
							$nextMonth = $salary['month'] + 1; // 월을 1 증가시킴
							$salaryTextShort = "（令和 {$reiwaYear}年{$nextMonth}月 1日支給）";
					}
					

            $totalSalary = $salary['salary_base'] + $salary['salary_overtime'] + $salary['salary_retire'] + $salary['salary_housing'] + $salary['salary_total_overtime_amount'];
            $totalSalaryNocommute = $salary['salary_total_default_amount']+$salary['salary_total_overtime_amount'];
            
						// $spacedComment1 = isset($salary['salary_other_benefit_comment_1']) && $salary['salary_other_benefit_comment_1'] !== ''? implode(' ', mb_str_split($salary['salary_other_benefit_comment_1'])): 'その他 １';
						// $spacedComment2 = isset($salary['salary_other_benefit_comment_2']) && $salary['salary_other_benefit_comment_2'] !== ''? implode(' ', mb_str_split($salary['salary_other_benefit_comment_2'])): 'その他 ２';
						// $spacedComment3 = isset($salary['salary_other_benefit_comment_3']) && $salary['salary_other_benefit_comment_3'] !== ''? implode(' ', mb_str_split($salary['salary_other_benefit_comment_3'])): 'その他 ３';
						// $spacedComment4 = isset($salary['salary_deduction_comment_1']) && $salary['salary_deduction_comment_1'] !== ''? implode(' ', mb_str_split($salary['salary_deduction_comment_1'])): '控除 １';
						// $spacedComment5 = isset($salary['salary_deduction_comment_2']) && $salary['salary_deduction_comment_2'] !== ''? implode(' ', mb_str_split($salary['salary_deduction_comment_2'])): '控除 ２';
						// $spacedComment6 = isset($salary['salary_deduction_comment_3']) && $salary['salary_deduction_comment_3'] !== ''? implode(' ', mb_str_split($salary['salary_deduction_comment_3'])): '控除 ３';






            $dir_route = $_SERVER['DOCUMENT_ROOT'] . "/pdf/";
            $filename = "給与明細書_" . $today . "_" . $salary['employee_name_kanji_1'] . " " . $salary['employee_name_kanji_2'] . ".pdf";
            $html = file_get_contents($htmlTemplatePath);
            $html = str_replace("{{year}}", $salary['year'], $html);
            $html = str_replace("{{familycount}}", $familyCount, $html);
            $html = str_replace("{{month}}", $salary['month'], $html);
            $html = str_replace("{{salary_info}}", $salaryText, $html);
            $html = str_replace("{{salary_infoshort}}", $salaryTextShort, $html);
            $html = str_replace("{{employee_idx}}", $salary['employee_idx'], $html);
            $html = str_replace("{{grade_id}}", $salary['grade_id'], $html);
            $html = str_replace("{{class_id}}", $salary['class_id'], $html);
            $html = str_replace("{{rank_id}}", $salary['rank_id'], $html);
            $html = str_replace("{{total_salary_amount}}", number_format($salary['total_salary_amount']), $html);
            $html = str_replace("{{salary_total_default_amount}}", number_format($salary['salary_total_default_amount']), $html);
            $html = str_replace("{{total_salary_deduction_amount}}", number_format($salary['total_salary_deduction_amount']), $html);
            $html = str_replace("{{totalSalaryNocommute}}", number_format($salary['totalSalaryNocommute']), $html);
            $html = str_replace("{{salary_base}}", number_format($salary['salary_base']), $html);
            $html = str_replace("{{salary_overtime}}", number_format($salary['salary_overtime']), $html);
            $html = str_replace("{{salary_position}}", number_format($salary['salary_position']), $html);
            $html = str_replace("{{salary_retire}}", number_format($salary['salary_retire']), $html);
            $html = str_replace("{{salary_housing}}", number_format($salary['salary_housing']), $html);
            $html = str_replace("{{salary_total_overtime_amount}}", number_format($salary['salary_total_overtime_amount']), $html);
            $html = str_replace("{{total_salary}}", number_format($totalSalary), $html);
            $html = str_replace("{{salary_expense_amount}}", number_format($salary['salary_expense_amount']), $html);
            $html = str_replace("{{salary_total_other_benefit_amount}}", number_format($salary['salary_total_other_benefit_amount']), $html);
            $html = str_replace("{{salary_other_benefit_comment_1}}", $salary['salary_other_benefit_comment_1'], $html);
						$html = str_replace("{{salary_other_benefit_amount_1}}", $salary['salary_other_benefit_amount_1'] != 0 ? number_format($salary['salary_other_benefit_amount_1']) : '', $html);            
						$html = str_replace("{{salary_other_benefit_comment_2}}", $salary['salary_other_benefit_comment_2'], $html);
						$html = str_replace("{{salary_other_benefit_amount_2}}", $salary['salary_other_benefit_amount_2'] != 0 ? number_format($salary['salary_other_benefit_amount_2']) : '', $html);            
						$html = str_replace("{{salary_other_benefit_comment_3}}", $salary['salary_other_benefit_comment_3'], $html);
            $html = str_replace("{{salary_other_benefit_amount_3}}", $salary['salary_other_benefit_amount_3'] != 0 ? number_format($salary['salary_other_benefit_amount_3']) : '', $html);
            $html = str_replace("{{salary_tax_amount}}", number_format($salary['salary_tax_amount']), $html);
            $html = str_replace("{{salary_deduction_comment_1}}", $salary['salary_deduction_comment_1'], $html);
						$html = str_replace("{{salary_deduction_amount_1}}", $salary['salary_deduction_amount_1'] != 0 ? number_format($salary['salary_deduction_amount_1']) : '', $html);            
						$html = str_replace("{{salary_deduction_comment_2}}", $salary['salary_deduction_comment_2'], $html);
            $html = str_replace("{{salary_deduction_amount_2}}", $salary['salary_deduction_amount_2'] != 0 ? number_format($salary['salary_deduction_amount_2']) : '', $html);
            $html = str_replace("{{salary_deduction_comment_3}}", $salary['salary_deduction_comment_3'], $html);
						$html = str_replace("{{salary_deduction_amount_3}}", $salary['salary_deduction_amount_3'] != 0 ? number_format($salary['salary_deduction_amount_3']) : '', $html);
						$html = str_replace("{{comment}}", $salary['comment'], $html);
            $html = str_replace("{{wdate}}", $salary['wdate'], $html);
            $html = str_replace("{{edate}}", $salary['edate'], $html);
            $html = str_replace("{{pay_date}}", $salary['pay_date'], $html);
            $html = str_replace("{{start_date}}", $salary['start_date'], $html);
            $html = str_replace("{{end_date}}", $salary['end_date'], $html);
            $html = str_replace("{{employee_type}}", $salary['employee_type'], $html);
            $html = str_replace("{{remunerationHealth}}", number_format($salary['remunerationHealth']), $html);
            $html = str_replace("{{remunerationPension}}", number_format($salary['remunerationPension']), $html);
            $html = str_replace("{{salary_total_social_insurance}}", number_format($salary['salary_total_social_insurance']), $html);
            $html = str_replace("{{salary_health_insurance_nursing}}", number_format($salary['salary_health_insurance_nursing']), $html);
            $html = str_replace("{{salary_health_insurance_normal}}", number_format($salary['salary_health_insurance_normal']), $html);
            $html = str_replace("{{salary_welfare_pension}}", number_format($salary['salary_welfare_pension']), $html);
            $html = str_replace("{{salary_employment_insurance}}", number_format($salary['salary_employment_insurance']), $html);
            $html = str_replace("{{salary_certificate_income}}", number_format($salary['salary_certificate_income']), $html);
            $html = str_replace("{{salary_tax_income}}", number_format($salary['salary_tax_income']), $html);
            $html = str_replace("{{salary_total_deduction_other}}", number_format($salary['salary_total_deduction_other']), $html);
            $html = str_replace("{{salary_paid_deduction_amount}}", number_format($salary['salary_paid_deduction_amount']), $html); 
            $html = str_replace("{{salary_status}}", $salary['salary_status'], $html);
            $html = str_replace("{{writer}}", $salary['writer'], $html);
            $html = str_replace("{{sending_statement_date}}", $salary['sending_statement_date'], $html);
            $html = str_replace("{{update}}", $salary['update'], $html);
            $html = str_replace("{{salary_approve}}", $salary['salary_approve'], $html);
            $html = str_replace("{{employee_no}}", $salary['employee_no'], $html);
            $html = str_replace("{{employee_name_kanji_1}}", $salary['employee_name_kanji_1'], $html);
            $html = str_replace("{{employee_name_kanji_2}}", $salary['employee_name_kanji_2'], $html);
            $options = new Options();
            $dompdf = new Dompdf();
            $dompdf->set_option("paperSize", "a4");
            $dompdf->set_option('defaultMediaType', 'all');
            $dompdf->set_option('isFontSubsettingEnabled', true);
            $dompdf->setPaper('a4', 'portrait');
            $dompdf->loadHtml($html, 'UTF-8');
            $dompdf->render();
            file_put_contents($dir_route . $filename, $dompdf->output());
            $pdf_url = "/pdf/" . $filename;
            
            $result[] = [
                // "employee_id"
                "employee_name" => $salary['employee_name_kanji_1'] . " " . $salary['employee_name_kanji_2'],
                "pdf_url" => $pdf_url
        ];
        }
        echo json_encode($result);
        exit;
		}

		// $contents_data = $dompdf->output();


		// 				// PDF 파일 저장
		// 				file_put_contents($dir_route . $filename, $contents_data);
		
		// 				// PDF 파일 URL 생성
		// 				$pdf_url = "/pdf/" . $filename;
		
		// 				// 결과 배열에 추가
		// 				$result[] = [
		// 						// "employee_id"
		// 						"employee_name" => $salary['employee_name_kanji_1'] . " " . $salary['employee_name_kanji_2'],
		// 						"pdf_url" => $pdf_url
		// 				];

		// 				header('Pragma: public');
		// 				header('Expires: 0');
		// 				header('Content-Type: application/pdf');
		// 				header('Content-Description: File Transfer');
		// 						header("Content-Disposition: inline; filename*=UTF-8''" . rawurlencode($pdf_url));
		// 				header('Content-Transfer-Encoding: binary');
		// 				header('Cache-Control: must-revalidate, post-check=0, pre-check=0');
		// 				header('Content-Length: ' . strlen($contents_data));
		// 				ob_clean();
		// 				flush();
		// 				echo $contents_data;


		// 		}
		// 		echo json_encode($result);
		// 		exit;
		// }
		

		public function downloadAllEmployeeSalaryAction(){
			$p = $this->params()->fromPost();
			$q = $this->params()->fromQuery();
	
			$restbl = $this->getServiceLocator()->get('ResourcesTable');
			$tbl = $this->getServiceLocator()->get('MasterTable');
			if (empty($p['dates'])) {
					$p['dates'] = date("Y");
			}
			if (empty($p['month'])) {
					$p['month'] = date("m");
			}
			$familyData = $restbl->getPdfFamilyCount($p);
	
			$q['holiday_year'] = $p['dates'];
	
			$holidaydata = $tbl->getHolidaysList($q); // 데이터 가져오기
	
			// 월별 카운트를 저장할 배열
			$monthCounts = [];
			foreach ($holidaydata as $holiday) {
					// holiday_date에서 월 추출
					$month = substr($holiday['holiday_date'], 5, 2); // 5번째부터 2글자 추출
	
					// 해당 월 카운트 증가
					if (!isset($monthCounts[$month])) {
							$monthCounts[$month] = 0; // 초기화
					}
					$monthCounts[$month]++;
			}
	
			// 현재 월의 평일 개수 계산
			$currentMonth = str_pad($p['month'], 2, '0', STR_PAD_LEFT); // 월을 "01" 형식으로 변환
			$daysInMonth = cal_days_in_month(CAL_GREGORIAN, $p['month'], $p['dates']); // 해당 월의 총 일수
	
			$weekdaysInMonth = 0; // 평일 카운트 초기화
			for ($day = 1; $day <= $daysInMonth; $day++) {
					$date = strtotime("{$p['dates']}-{$p['month']}-$day");
					$dayOfWeek = date('N', $date); // 1(월요일) ~ 7(일요일)
					if ($dayOfWeek < 6) { // 월~금인 경우
							$weekdaysInMonth++;
					}
			}
			
	
			// 공휴일 개수와 남은 평일 계산
			$holidaysInCurrentMonth = isset($monthCounts[$currentMonth]) ? $monthCounts[$currentMonth] : 0;
			$remainingWeekdays = $weekdaysInMonth - $holidaysInCurrentMonth;
			$weekTime = ($remainingWeekdays*8)+20;
			// // 결과 출력
			// echo "현재 월: $currentMonth\n";
			// echo "총 평일 수: $weekdaysInMonth\n";
			// echo "공휴일 수: $holidaysInCurrentMonth\n";
			// echo "남은 평일 수: $remainingWeekdays\n";
	
			// exit;
			
			


			$salaryData = $restbl->getSalaryDataForPdfInfo($p);
			if (empty($salaryData)) {
                return json_encode(["error" => "No data available."]);
			}
			$result = [];   
            $htmlTemplatePath = $_SERVER['DOCUMENT_ROOT'] . "/pdf/salary_all.html";
            if (!file_exists($htmlTemplatePath)) {
                return json_encode(["error" => "HTML template not found"]);
            }

            $htmlTemplate = file_get_contents($htmlTemplatePath);
            $no = 1;
            $maxLength = 3;

            $salaryName = '';
            foreach ($salaryData as $salary) {
                $salary_other_benefit_comment_1 = $salary['salary_other_benefit_comment_1'];
                if (mb_strlen($salary_other_benefit_comment_1, 'UTF-8') > $maxLength) {
                        $salary_other_benefit_comment_1 = mb_substr($salary_other_benefit_comment_1, 0, $maxLength, 'UTF-8') . '...';
                }
                $salary_other_benefit_comment_2 = $salary['salary_other_benefit_comment_2'];
                if (mb_strlen($salary_other_benefit_comment_2, 'UTF-8') > $maxLength) {
                        $salary_other_benefit_comment_2 = mb_substr($salary_other_benefit_comment_2, 0, $maxLength, 'UTF-8') . '...';
                }
                $salary_other_benefit_comment_3 = $salary['salary_other_benefit_comment_3'];
                if (mb_strlen($salary_other_benefit_comment_3, 'UTF-8') > $maxLength) {
                        $salary_other_benefit_comment_3 = mb_substr($salary_other_benefit_comment_3, 0, $maxLength, 'UTF-8') . '...';
                }
                $salary_deduction_comment_1 = $salary['salary_deduction_comment_1'];
                if (mb_strlen($salary_deduction_comment_1, 'UTF-8') > $maxLength) {
                        $salary_deduction_comment_1 = mb_substr($salary_deduction_comment_1, 0, $maxLength, 'UTF-8') . '...';
                }
                $salary_deduction_comment_2 = $salary['salary_deduction_comment_2'];
                if (mb_strlen($salary_deduction_comment_2, 'UTF-8') > $maxLength) {
                        $salary_deduction_comment_2 = mb_substr($salary_deduction_comment_2, 0, $maxLength, 'UTF-8') . '...';
                }
                $salary_deduction_comment_3 = $salary['salary_deduction_comment_3'];
                if (mb_strlen($salary_deduction_comment_3, 'UTF-8') > $maxLength) {
                        $salary_deduction_comment_3 = mb_substr($salary_deduction_comment_3, 0, $maxLength, 'UTF-8') . '...';
                }
                
                if($salary['month'] == 1){
                    $previousMonth = 12;
                }
                else{
                    $previousMonth = $salary['month']-1;
                }
                $alltime = 160 + round($salary['salary_overworktime_mins']) + round($salary['salary_60overtime_mins']) + round($salary['salary_overnight_mins']) + round($salary['salary_holidaywork_mins']) + round($salary['salary_legalHolidaywork_mins']) + round($salary['salary_holidaynightwork_mins']);

                $salaryName .= '<tr style="text-align:center !important;">';
                $salaryName .= '<td style="background-color: rgb(217, 217, 217);">' . $no . '</td>';
                $salaryName .= '<td style="width:50px;background-color: rgb(217, 217, 217);">' . $salary['employee_name_kanji_1'] . ' ' . $salary['employee_name_kanji_2'] . '</td>';
                $salaryName .= '<td style="background-color: rgb(217, 217, 217);">' . $salary['grade_id'] . ' ' . $salary['class_id'] . '</td>';
                $salaryName .= '<td style="background-color: rgb(217, 217, 217);">' . $salary['rank_id'] . '</td>';
                $no++;
                $salaryName .= '<td style="text-align:right !important;">' . number_format($salary['salary_base']) . '</td>';
                $salaryName .= '<td style="text-align:right !important;">' . number_format($salary['salary_overtime']) . '</td>';
                $salaryName .= '<td style="text-align:right !important;">' . number_format($salary['salary_position']) . '</td>';
                $salaryName .= '<td style="text-align:right !important;">' . number_format($salary['salary_retire']) . '</td>';
                $salaryName .= '<td style="text-align:right !important;">' . number_format($salary['salary_housing']) . '</td>';
                $salaryName .= '<td style="text-align:right !important;">' . $alltime  . '</td>';
                $salaryName .= '<td style="text-align:right !important;">' . round($salary['salary_overworktime_mins']) . '</td>';
                $salaryName .= '<td style="text-align:right !important;">' . number_format($salary['salary_overworktime_amount']) . '</td>';
                $salaryName .= '<td style="text-align:right !important;">' . round($salary['salary_60overtime_mins']) . '</td>';
                $salaryName .= '<td style="text-align:right !important;">' . number_format($salary['salary_60overtime_amount']) . '</td>';
                $salaryName .= '<td style="text-align:right !important;">' . round($salary['salary_overnight_mins']) . '</td>';
                $salaryName .= '<td style="text-align:right !important;">' . number_format($salary['salary_overnight_amount']) . '</td>';
                $salaryName .= '<td style="text-align:right !important;">' . round($salary['salary_holidaywork_mins']) . '</td>';
                $salaryName .= '<td style="text-align:right !important;">' . number_format($salary['salary_holidaywork_amount']) . '</td>';
                $salaryName .= '<td style="text-align:right !important;">' . round($salary['salary_legal_holidaywork_mins']) . '</td>';
                $salaryName .= '<td style="text-align:right !important;">' . number_format($salary['salary_legal_holidaywork_amount']) . '</td>';
                $salaryName .= '<td style="text-align:right !important;">' . round($salary['salary_holidaynightwork_mins']) . '</td>';
                $salaryName .= '<td style="text-align:right !important;">' . number_format($salary['salary_holidaynightwork_amount']) . '</td>';
                $salaryName .= '<td style="text-align:right !important;">' . number_format($salary['salary_expense_amount']) . '</td>';
                $salaryName .= '<td style="text-align:right !important;">' . number_format($salary['salary_other_benefit_amount_1']) . '</td>';
                $salaryName .= '<td>' . $salary_other_benefit_comment_1 . '</td>';
                $salaryName .= '<td style="text-align:right !important;">' . number_format($salary['salary_other_benefit_amount_2']) . '</td>';
                $salaryName .= '<td>' . $salary_other_benefit_comment_2 . '</td>';
                $salaryName .= '<td style="text-align:right !important;">' . number_format($salary['salary_other_benefit_amount_3']) . '</td>';
                $salaryName .= '<td>' . $salary_other_benefit_comment_3 . '</td>';
                $salaryName .= '<td style="text-align:right !important;">' . number_format($salary['salary_deduction_amount_1']) . '</td>';
                $salaryName .= '<td>' . $salary_deduction_comment_1 . '</td>';
                $salaryName .= '<td style="text-align:right !important;">' . number_format($salary['salary_deduction_amount_2']) . '</td>';
                $salaryName .= '<td>' . $salary_deduction_comment_2 . '</td>';
                $salaryName .= '<td style="text-align:right !important;">' . number_format($salary['salary_deduction_amount_3']) . '</td>';
                $salaryName .= '<td>' . $salary_deduction_comment_3 . '</td>';
                $salaryName .= '<td style="text-align:right !important;">' . number_format($salary['salary_tax_income']) . '</td>';
                $salaryName .= '<td style="text-align:right !important;">' . number_format($salary['salary_tax_amount']) . '</td>';
                $salaryName .= '</tr>';
            }

            $html = $htmlTemplate;
            $html = str_replace("{{year}}", $salary['year'], $html);
            $html = str_replace("{{month}}", $salary['month'], $html);
            $html = str_replace("{{remainingWeekdays}}", $remainingWeekdays, $html);
            $html = str_replace("{{weekTime}}", $weekTime, $html);
						
            $html = str_replace("{{previousMonth}}", $previousMonth, $html);
            $html = str_replace("{{salaryName}}", $salaryName, $html);

            $today = date('Ymd');
            $filename = "給与明細書_" . $today . ".pdf";
            $dir_route = $_SERVER['DOCUMENT_ROOT'] . "/pdf/";

            $options = new Options();
            $dompdf = new Dompdf();
            $dompdf->set_option("paperSize", "a4");
            $dompdf->set_option('defaultMediaType', 'all');
            $dompdf->set_option('isFontSubsettingEnabled', true);
            $dompdf->setPaper('a3', 'landscape');
						$dompdf->loadHtml($html, 'UTF-8');
            $dompdf->render();
            file_put_contents($dir_route . $filename, $dompdf->output());
            $pdf_url = "/pdf/" . $filename;
            
            $result[] = [
                // "employee_id"
                "employee_name" => $salary['employee_name_kanji_1'] . " " . $salary['employee_name_kanji_2'],
                "pdf_url" => $pdf_url
        ];
        
        echo json_encode($result);
        exit;
		}



		public function downloadAllEmployeeExcelAction() {
            $p = $this->params()->fromPost();
            $q = $this->params()->fromQuery();
            $config=$this->getServiceLocator()->get('config');
            $param['config'] = $this->getConfig();
            $encryptionKey = $param['config']['encryptionKey'];
            $restbl = $this->getServiceLocator()->get('ResourcesTable');
            $tbl = $this->getServiceLocator()->get('MasterTable');
        
            $q['allload'] = 'yes';
        
            $employeeData = $restbl->getEmployeeListPagingVer($q);
            if (empty($employeeData)) {
                return json_encode(["error" => "No data available."]);
            }
        
            $employeeData->setItemCountPerPage(1000000); 
            $employeeData->setCurrentPageNumber(1);    
            
            $employeeArray = iterator_to_array($employeeData->getIterator()); 

            $checkedIds = $p['checkedEmployeeIdx'];
        
            $filteredData = array_filter($employeeArray, function ($employee) use ($checkedIds) {
                return in_array($employee['employee_idx'], $checkedIds);
            });

            $today = date('Ymd');
            $filename = "労働者名簿_" . $today . ".xls";
            $dir_route = $_SERVER['DOCUMENT_ROOT'] . "/excel/";
            if (!file_exists($dir_route)) {
                mkdir($dir_route, 0777, true);
            }
            $file_path = $dir_route . $filename;

            $html = '<meta charset="UTF-8">
            <style>
            table { border-collapse: collapse; width: 100%; }
            th, td { border: 1px solid #000; padding: 5px; }
            </style>
            <table>
            <tr style="background:#FFF1CC">
                <th>No
                </th><th>社員番号
                </th><th>氏名
                </th><th>カナ
                </th><th>ローマ字
                </th><th>役職
                </th><th>メールアドレス
                </th><th>電話番号
                </th><th>入社日
                </th><th>プロジェクト情報
                </th><th>社員区分
                </th><th>所属
                </th><th>等級・ランク
                </th><th>国籍
                </th><th>性別
                </th><th>生年月日
                </th><th>住所
                </th><th>最寄り駅
                </th><th>配偶者
                </th><th>被保険者整理番号
                </th><th>基礎年金番号
                </th><th>雇用保険被保険者番号
                </th><th>銀行情報
                </th><th>口座番号
                </th><th>在留カード記載の英語名
                </th><th>在留資格
                </th><th>在留期間
                </th><th>在留カード
                </th><th>パスポート番号
                </th><th>パスポート有効期間
                </th><th> マイナンバー番号
                </th><th>マイナンバー有効期間
                </th></tr>';
        
            $no = 1;
            foreach ($filteredData as $employee) {
                $myNumber = $this->decryptData($employee['my_number'], $encryptionKey);
                if (strlen($myNumber) === 12) {
                    $formatted = substr($myNumber, 0, 4) . '-' . substr($myNumber, 4, 4) . '-' . substr($myNumber, 8, 4);
                } else {
                        $formatted = $myNumber; // 길이가 다르면 그대로 출력
                }

                switch ($employee['employee_type']) {
                    case "6":
                            $employeeType = "役員";
                            break;
                    case "1":
                            $employeeType = "正社員";
                            break;
                    case "2":
                            $employeeType = "契約社員";
                            break;
                    case "3":
                            $employeeType = "アルバイト";
                            break;
                    case "4":
                            $employeeType = "その他";
                            break;
                    case "5":
                            $employeeType = "個人事業主";
                            break;
                    default:
                            $employeeType = "不明";
                }

                switch ($employee['bank_type']) {
                    case "1":
                            $bank_type = "普通";
                            break;
                    case "2":
                            $bank_type = "定期";
                            break;
                    case "3":
                            $bank_type = "当座";
                            break;
                    default:
                            $bank_type = "不明";
                }

                switch ($employee['nationality']) {
                    case "01":
                            $nationality = "日本";
                            break;
                    case "02":
                            $nationality = "韓国";
                            break;
                    case "03":
                            $nationality = "中国";
                            break;
                    case "04":
                            $nationality = "大満";
                            break;
                    default:
                            $nationality = "不明";
                }
                
                $hire_date1=substr($employee['hire_date'],0,4);
                $hire_date2=substr($employee['hire_date'],4,2);
                $hire_date3=substr($employee['hire_date'],-2,2);

                $birthday1=substr($employee['birthday'],0,4);
                $birthday2=substr($employee['birthday'],4,2);
                $birthday3=substr($employee['birthday'],-2,2);

                $resident_card_expire1=substr($employee['resident_card_expire'],0,4);
                $resident_card_expire2=substr($employee['resident_card_expire'],4,2);
                $resident_card_expire3=substr($employee['resident_card_expire'],-2,2);

                $passport_expire1=substr($employee['passport_expire'],0,4);
                $passport_expire2=substr($employee['passport_expire'],4,2);
                $passport_expire3=substr($employee['passport_expire'],-2,2);

                $my_number_expire1=substr($employee['my_number_expire'],0,4);
                $my_number_expire2=substr($employee['my_number_expire'],4,2);
                $my_number_expire3=substr($employee['my_number_expire'],-2,2);
                

                $depart_first_name = $employee['depart_first_name'];
                $depart_name = $employee['depart_name'];
                $combined = trim($depart_first_name . $depart_name);

                $bankCode = $employee['bank_code'];
                $branchCode = $employee['branch_code'];
                $bankName = "未登録";

                if (!empty($bankCode)) {
                    $bankJsonPath = $_SERVER['DOCUMENT_ROOT'] . "/js/zengin-js/source-data/data/banks.json";
                    $branchJsonPath = $_SERVER['DOCUMENT_ROOT'] . "/js/zengin-js/source-data/data/branches/{$bankCode}.json";
                
                    if (file_exists($bankJsonPath)) {
                        $banks = json_decode(file_get_contents($bankJsonPath), true);
                        if (isset($banks[$bankCode]['name'])) {
                            $bankName = $banks[$bankCode]['name'] . '銀行(' . $bankCode . ')';
                        }
                    }
                
                    if (file_exists($branchJsonPath)) {
                        $branches = json_decode(file_get_contents($branchJsonPath), true);
                        if (isset($branches[$branchCode]['name'])) {
                            $bankName .= ' ' . $branches[$branchCode]['name'] . '支店(' . $branchCode . ')';
                        }
                    }
                }


                $html .= '<tr>';
                $html .= '<td style="text-align:center">' . $no++ . '</td>';
                $html .= '<td style="text-align:center">' . htmlspecialchars($employee['employee_no']) . '</td>';
                $html .= '<td style="text-align:center">' . htmlspecialchars($employee['employee_name_kanji_1'] . ' ' . $employee['employee_name_kanji_2']) . '</td>';
                $html .= '<td style="text-align:center">' . htmlspecialchars($employee['employee_name_kana_1'] . ' ' . $employee['employee_name_kana_2']) . '</td>';
                $html .= '<td style="text-align:center">' . $employee['employee_name_eng_1'] . ' ' . $employee['employee_name_eng_2'] . '</td>';
                $html .= '<td>' . htmlspecialchars($employee['position_name']) . '</td>';
                $html .= '<td>' . $employee['company_mail'] . '</td>';

                if (!empty($employee['company_tel_1']) && !empty($employee['company_tel_2']) && !empty($employee['company_tel_3'])) {
                    $html .= '<td>' . htmlspecialchars($employee['company_tel_1'] . '-' . $employee['company_tel_2'] . '-' . $employee['company_tel_3']) . '</td>';
                } else {
                    $html .= '<td></td>';
                }
                
                    if (!empty($hire_date1) && !empty($hire_date2) && !empty($hire_date3)) {
                    $html .= '<td style="text-align:center">' . htmlspecialchars($hire_date1 . "年 " . $hire_date2 . "月 " . $hire_date3 . "日") . '</td>';
                } else {
                    $html .= '<td style="text-align:center"></td>';
                }
                
                $html .= '<td>' . htmlspecialchars($employee['project_name']) . '</td>';
                $html .= '<td style="text-align:center">' . htmlspecialchars($employeeType) . '</td>';
                $html .= '<td>' . htmlspecialchars($combined) . '</td>';
                $html .= '<td style="text-align:center">' . htmlspecialchars($employee['grade_id'] . $employee['class_id'] . '（' . $employee['rank_id'] . '）') . '</td>';
                $html .= '<td>' . htmlspecialchars($nationality) . '</td>';
                $html .= '<td style="text-align:center">' . ($employee['gender'] == 1 ? '男' : '女') . '</td>';
                $html .= '<td>' . htmlspecialchars($birthday1."年 ".$birthday2."月 ".$birthday3."日") . '</td>';
                $html .= '<td>' . '〒' . htmlspecialchars($employee['postal_code']) . '<br>' .htmlspecialchars($employee['address_1'] . ' ' . $employee['address_2']) . '</td>';
                $html .= '<td>' . $employee['near_station'] . '</td>';
                $html .= '<td style="text-align:center">' . ($employee['married'] == 1 ? '有' : '無') . '</td>';
                $html .= '<td style="text-align:center">';
                    if (!empty($employee['health_insurance_no'])) {
                            $html .= '番号 ' . substr($employee['health_insurance_no'], 8, 5) . '（' . $restbl->wareki($employee['health_insurance_date']) . '）';
                    } else {
                            $html .= 'null';
                    }
                $html .= '</td>';
                $html .= '<td style="text-align:center">';
                    if (!empty($employee['pension_insurance_no'])) {
                        $html .= substr($employee['pension_insurance_no'], 0, 4) . '-' . substr($employee['pension_insurance_no'], 4, 6);
                    }
                    if (!empty($employee['pension_insurance_date'])) {
                        $html .= '（' . $restbl->wareki($employee['pension_insurance_date']) . '）';
                    }
                $html .= '</td>';
                $html .= '<td style="text-align:center">';
                    if (!empty($employee['emp_insurance_no'])) {
                        $html .= substr($employee['emp_insurance_no'], 0, 4) . '-' . 
                                substr($employee['emp_insurance_no'], 4, 6) . '-' . 
                                substr($employee['emp_insurance_no'], 10, 1);
                    }
                    if (!empty($employee['emp_insurance_date'])) {
                        $html .= '（' . $restbl->wareki($employee['emp_insurance_date']) . '）';
                    }
                $html .= '</td>';
                $html .= '<td>' . htmlspecialchars($bankName) . '</td>';
                $html .= '<td>' . htmlspecialchars($bank_type . $employee['bank_number']) . '</td>';
                $html .= '<td style="text-align:center">' . htmlspecialchars($employee['resident_card_name_1'] . $employee['resident_card_name_2']) . '</td>';
                $html .= '<td style="text-align:left">' . htmlspecialchars($employee['visa_name']) . '</td>';

                if (!empty($resident_card_expire1) && !empty($resident_card_expire2) && !empty($resident_card_expire3)) {
                    $html .= '<td style="text-align:center">' . htmlspecialchars($resident_card_expire1 . "年 " . $resident_card_expire2 . "月 " . $resident_card_expire3 . "日") . '</td>';
                } else {
                    $html .= '<td></td>';
                }                $html .= '<td style="text-align:center">' . $this->decryptData($employee['resident_card'], $encryptionKey) . '</td>';

                $html .= '<td style="text-align:center">' . $employee['passport'] . '</td>';

                if (!empty($passport_expire1) && !empty($passport_expire2) && !empty($passport_expire3)) {
                    $html .= '<td style="text-align:center">' . htmlspecialchars($passport_expire1 . "年 " . $passport_expire2 . "月 " . $passport_expire3 . "日") . '</td>';
                } else {
                    $html .= '<td></td>';
                }               
                
                $html .= '<td style="text-align:center">' . $formatted . '</td>';

                if (!empty($my_number_expire1) && !empty($my_number_expire2) && !empty($my_number_expire3)) {
                    $html .= '<td style="text-align:center">' . htmlspecialchars($my_number_expire1 . "年 " . $my_number_expire2 . "月 " . $my_number_expire3 . "日") . '</td>';
                } else {
                    $html .= '<td></td>';
                }                
                
                $html .= '</tr>';
            }
            $html .= '</table>';
            // 파일로 저장
            file_put_contents($file_path, $html);
            // print_r($filteredData);exit;
            $xls_url = "/excel/" . $filename;
            $result[] = [
                "excel_url" => $xls_url
            ];
        
            echo json_encode($result);
            exit;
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

		public function iraimailsendAction()
		{
			set_time_limit(0);
			$p = $this->params()->fromPost();
			$tbl = $this->getServiceLocator()->get('MasterTable');
			$managerInfo = $_SESSION['userInfo'];
			$mail = new MailRequest();
			$param['config'] = $this->getConfig();
			$param['managerEmail'] = $param['config']['smtp']['connection_config']['username'];
			$param['password'] = $param['config']['db']['password'];
			$param['smtp_password'] = $param['config']['smtp']['connection_config']['password'];
			$param['title'] = "【{{title}}】に対する{{count}}名の承認要請があります。";
			$param["title"] = str_replace("{{title}}", $p['title'], $param["title"]);
			$param["title"] = str_replace("{{count}}", $p['count'], $param["title"]);
			$protocol = $_SERVER['SERVER_PORT'] === 443 ? 'https://' : 'http://';
			$salaryUrl = $protocol . $_SERVER['SERVER_NAME'];

			$five = ['idx' => 5]; // 배열 형식으로 설정
			$salaryManager = $tbl->getiraimanagerInfo($five);

			$managers = [
				$salaryManager[0]['company_mail'], // first manager's email
				$salaryManager[1]['company_mail']  // second manager's email
			];
            
			$param['email'] = $email;
			$param['content'] = "お疲れ様です。\n"
												. "{{month}}月分給与を{{count}}名分作成されました。\n"
												. "確認・承認をお願いいたします。\n\n"
												. "{{salaryurl}}/resources/salarydatadetail?id={{id}}&dates={{year}}&month={{month}}\n";
												// . "給与明細書を送付させていただきますので、ご確認お願いいたします。\n\n"
												// . "株式会社ジエンジサービス\n"
												// . "代表取締役　宋　齊鎬\n";
			$param["content"] = str_replace("{{id}}", $p["id"], $param["content"]);
			$param["content"] = str_replace("{{year}}", $p["dates"], $param["content"]);
			$param["content"] = str_replace("{{month}}", $p["month"], $param["content"]);
			$param["content"] = str_replace("{{count}}", $p['count'], $param["content"]);
			$param["content"] = str_replace("{{salaryurl}}", $salaryUrl, $param["content"]);


			$successCount = 0;
			$failCount = 0;
			$errors = [];
			$successIdx = []; // employee_idx를 저장할 배열

			foreach ($managers as $email) {
				$param['email'] = $email;  // 현재 이메일 주소 설정
				try {
						$mail->mailiraisender($param);
						$successCount++;
						$successEmails[] = $email;  // 성공한 이메일 추가
				} catch (\Exception $e) {
						$failCount++;
						$failEmails[] = $email;  // 실패한 이메일 추가
						$errors[] = [
								'email' => $email,
								'error' => $e->getMessage(),
						];
				}
		}

		$salaryManager = $tbl->changeSalaryStatus($p['IraiIdxs'],$p['status'],$p['id']);

		return new JsonModel([
				'status' => $failCount === 0 ? 'OK' : 'PARTIAL_FAIL',
				'successCount' => $successCount,
				'failCount' => $failCount,
				'successEmails' => $successEmails,
				'failEmails' => $failEmails,
				'errors' => $errors,
		]);

		}

		public function cancelStatusAction(){
			set_time_limit(0);
			$p = $this->params()->fromPost();
			$tbl = $this->getServiceLocator()->get('MasterTable');
			$managerInfo = $_SESSION['userInfo'];
			$mail = new MailRequest();
			$param['config'] = $this->getConfig();
			$param['managerEmail'] = $param['config']['smtp']['connection_config']['username'];
			$param['password'] = $param['config']['db']['password'];
			$param['smtp_password'] = $param['config']['smtp']['connection_config']['password'];
			$param['title'] = "【{{title}}】に対する承認要請が却下されました。";
			$param["title"] = str_replace("{{title}}", $p['title'], $param["title"]);

			$protocol = $_SERVER['SERVER_PORT'] === 443 ? 'https://' : 'http://';
			$salaryUrl = $protocol . $_SERVER['SERVER_NAME'];
			
			$six = ['idx' => 6]; // 배열 형식으로 설정
			$salaryManager = $tbl->getiraimanagerInfo($six);

			$managers = [
				$salaryManager[0]['company_mail'], // first manager's email
				$salaryManager[1]['company_mail']  // second manager's email
			];

			$param['email'] = $email;
			$param['content'] = "お疲れ様です。\n"
												. "{{month}}月分給与に対する承認要請が却下されました。\n"
												. "ご確認ください。\n\n"
												. "{{salaryurl}}/resources/salarydatadetail?id={{id}}&dates={{year}}&month={{month}}\n";
												// . "給与明細書を送付させていただきますので、ご確認お願いいたします。\n\n"
												// . "株式会社ジエンジサービス\n"
												// . "代表取締役　宋　齊鎬\n";
			// $param["content"] = str_replace("{{employee_name}}", $employeeName, $param["content"]);
			$param["content"] = str_replace("{{id}}", $p["id"], $param["content"]);
			$param["content"] = str_replace("{{year}}", $p["dates"], $param["content"]);
			$param["content"] = str_replace("{{month}}", $p["month"], $param["content"]);
			$param["content"] = str_replace("{{salaryurl}}", $salaryUrl, $param["content"]);


			$successCount = 0;
			$failCount = 0;
			$errors = [];
			$successIdx = []; // employee_idx를 저장할 배열
			foreach ($managers as $email) {
				$param['email'] = $email;  // 현재 이메일 주소 설정
				try {
						$mail->mailiraisender($param);
						$successCount++;
						$successEmails[] = $email;  // 성공한 이메일 추가
				} catch (\Exception $e) {
						$failCount++;
						$failEmails[] = $email;  // 실패한 이메일 추가
						$errors[] = [
								'email' => $email,
								'error' => $e->getMessage(),
						];
				}
		}
		if($successEmails != 0){
			$salaryManager = $tbl->changeSalaryStatus($p['IraiIdxs'],$p['status'],$p['id']);
		}
		return new JsonModel([
				'status' => $failCount === 0 ? 'OK' : 'PARTIAL_FAIL',
				'successCount' => $successCount,
				'failCount' => $failCount,
				'successEmails' => $successEmails,
				'failEmails' => $failEmails,
				'errors' => $errors,
		]);
	}


		public function cancelRequestAction(){
			set_time_limit(0);
			$p = $this->params()->fromPost();
			$tbl = $this->getServiceLocator()->get('MasterTable');
			$managerInfo = $_SESSION['userInfo'];
			$mail = new MailRequest();
			$param['config'] = $this->getConfig();
			$param['managerEmail'] = $param['config']['smtp']['connection_config']['username'];
			$param['password'] = $param['config']['db']['password'];
			$param['smtp_password'] = $param['config']['smtp']['connection_config']['password'];
			$param['title'] = "【{{title}}】に対する取消要請があります。";
			$param["title"] = str_replace("{{title}}", $p['title'], $param["title"]);
			$param["title"] = str_replace("{{count}}", $p['count'], $param["title"]);

			$protocol = $_SERVER['SERVER_PORT'] === 443 ? 'https://' : 'http://';
			$salaryUrl = $protocol . $_SERVER['SERVER_NAME'];


			$five = ['idx' => 5]; // 배열 형식으로 설정
			$salaryManager = $tbl->getiraimanagerInfo($five);

			$managers = [
				$salaryManager[0]['company_mail'], // first manager's email
				$salaryManager[1]['company_mail']  // second manager's email
			];

			$param['email'] = $email;
			$param['content'] = "お疲れ様です。\n"
												. "承認済み{{month}}月分給与の取消要請がありました。\n"
												. "ご確認ください。\n\n"
												. "{{salaryurl}}/resources/salarydatadetail?id={{id}}&dates={{year}}&month={{month}}\n";
												// . "給与明細書を送付させていただきますので、ご確認お願いいたします。\n\n"
												// . "株式会社ジエンジサービス\n"
												// . "代表取締役　宋　齊鎬\n";
			// $param["content"] = str_replace("{{employee_name}}", $employeeName, $param["content"]);
			$param["content"] = str_replace("{{id}}", $p["id"], $param["content"]);
			$param["content"] = str_replace("{{year}}", $p["dates"], $param["content"]);
			$param["content"] = str_replace("{{month}}", $p["month"], $param["content"]);
			$param["content"] = str_replace("{{salaryurl}}", $salaryUrl, $param["content"]);


			$successCount = 0;
			$failCount = 0;
			$errors = [];
			$successIdx = []; // employee_idx를 저장할 배열
			foreach ($managers as $email) {
				$param['email'] = $email;  // 현재 이메일 주소 설정
				try {
						$mail->mailiraisender($param);
						$successCount++;
						$successEmails[] = $email;  // 성공한 이메일 추가
				} catch (\Exception $e) {
						$failCount++;
						$failEmails[] = $email;  // 실패한 이메일 추가
						$errors[] = [
								'email' => $email,
								'error' => $e->getMessage(),
						];
				}
		}
			$cancelStatus = $tbl->changeSalaryStatus($p['IraiIdxs'],$p['status'],$p['id']);
		return new JsonModel([
				'status' => $failCount === 0 ? 'OK' : 'PARTIAL_FAIL',
				'successCount' => $successCount,
				'failCount' => $failCount,
				'successEmails' => $successEmails,
				'failEmails' => $failEmails,
				'errors' => $errors,
		]);
	}



		public function pdfmailsendAction()
		{
			set_time_limit(0);
			$p = $this->params()->fromPost();
			if (empty($p['dates'])) {
					$p['dates'] = date("Y");
			}
			if (empty($p['month'])) {
				$p['month'] = date("m"); // 현재 월을 기본값으로 설정
			}
			
			// 이전 달 계산
			// $previousMonth = date("m", strtotime("-1 month", strtotime($p['dates'] . '-' . sprintf('%02d', $p['month']) . '-01')));
		
			// 데이터 가져오기
			$restbl = $this->getServiceLocator()->get('ResourcesTable');
			$getIdx = $restbl->getSalaryDataForPdfInfo($p);

			// 이메일 및 PDF URL 매핑
			$employeeMails = [];
			foreach ($getIdx as $row) {
					if (isset($row['company_mail'])) {
							$employeeMails[] = $row['company_mail'];
					}
			}
			// 배열 길이 확인
			if (count($employeeMails) !== count($p['pdfUrls'])) {
					return new JsonModel([
							'status' => 'ERROR',
							'message' => 'メールアドレスとPDF URLの数が一致しません。',
					]);
			}
			
			// 관리자 정보 및 메일 설정
			$managerInfo = $_SESSION['userInfo'];

			$mail = new MailRequest();
			$param['config'] = $this->getConfig();
			$param['managerEmail'] = $param['config']['smtp']['connection_config']['username'];
			$param['password'] = $param['config']['db']['password'];
			$param['smtp_password'] = $param['config']['smtp']['connection_config']['password'];
			$param['title'] = "【{{month}}月分】給与明細｜株式会社ジエンジサービス";
			$param["title"] = str_replace("{{month}}", $p['month'], $param["title"]);

			$successCount = 0;
			$failCount = 0;
			$errors = [];
			$successIdx = []; // employee_idx를 저장할 배열

			// 이메일 및 PDF 전송
			foreach ($employeeMails as $key => $email) {
					$employeeName = isset($getIdx[$key]['employee_name_kanji_1']) ? $getIdx[$key]['employee_name_kanji_1'] : '';
					$employeeName .= isset($getIdx[$key]['employee_name_kanji_2']) ? $getIdx[$key]['employee_name_kanji_2'] : '';
					$employeeName = !empty($employeeName) ? $employeeName : '社員名なし';
					
					$param['email'] = $email;
					$param['content'] = "{{employee_name}}様\n\n"
														. "お疲れ様です。\n"
														. "給与明細書を送付させていただきますので、ご確認お願いいたします。\n\n"
														. "株式会社ジエンジサービス\n"
														. "代表取締役　宋　齊鎬\n";
					$param['attachment'] = $p['pdfUrls'][$key]; // PDF URL 추가

					$param["content"] = str_replace("{{employee_name}}", $employeeName, $param["content"]);
					
					try {
							$mail->mailsender($param); // 첨부 파일 메서드 호출
							$successCount++;
							$successEmails[] = $email; // 성공한 이메일 추가
							$successIdx[] = $getIdx[$key]['employee_idx'];
					} catch (\Exception $e) {
							$failCount++;
							$failEmails[] = $email; // 실패한 이메일 추가
							$errors[] = [
									'email' => $email,
									
									'error' => $e->getMessage(),
							];
					}
			}
			$this-> updateStatementDate($successIdx,$p['dates'],$p['month']);

			return new JsonModel([
					'status' => $failCount === 0 ? 'OK' : 'PARTIAL_FAIL',
					'successIdx' => $successIdx,
					'successCount' => $successCount,
					'failCount' => $failCount,
					'successEmails' => $successEmails,
					'failEmails' => $failEmails,
					'errors' => $errors,
			]);
	}

    public function updateStatementDate($successIdx, $dates, $month) {
    $p['statement'] = $successIdx;
    $p['dates']=$dates;
    $p['month']=$month;
        if (empty($p['dates'])) {
            $p['dates'] = date("Y");
    }
    if (empty($p['month'])) {
            $p['month'] = date("m");
    }
        foreach ($successIdx as $idx) {
            $restbl = $this->getServiceLocator()->get('ResourcesTable');
            $updateStatement = $restbl->updateStatement($p);
            // print_r($updateStatement);exit;
        }
    }

    public function saveSalaryListAction()
    {
        $response = [];
        $p = $this->params()->fromPost();
        $restbl = $this->getServiceLocator()->get('ResourcesTable');
        try {
            // 데이터 삽입 처리
            $ttt = $restbl->insertSalaryInfo($p);
						$employeeYearMonth  = $restbl->ReadByYearMonth($p['year'],$p['month']);
						$emymIdx = $employeeYearMonth['total_idx'];
            $response['status'] = 'success';
						$response['emymIdx'] =$emymIdx;
            $response['message'] = '給与詳細が正常に保存されました！';
        } catch (\Exception $e) {
            // 예외 메시지에 'Duplicate entry'가 포함되어 있을 경우
            if (strpos($e->getMessage(), 'Duplicate entry') !== false) {
                $response['status'] = 'error';
                $response['message'] = '同じ年月の内容がすでに存在します。 ご確認ください.';
            } else {
                // 다른 예외가 발생했을 때
                $response['status'] = 'error';
                $response['message'] = '予期しないエラーが発生しました。';
            }

            // 에러 메시지 출력 (디버그용)
            $response['error_details'] = [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
            ];
        }

        // JSON 형식으로 응답 반환
        return $this->getResponse()->setContent(json_encode($response));
    }

    public function resetSalaryListAction(){
        $response = [];
        $p = $this->params()->fromPost();
        $restbl = $this->getServiceLocator()->get('ResourcesTable');
        try {
            $resetList = $restbl->resetSalaryInfo($p);
            $response['status'] = 'success';
            // $response['message'] = '給与詳細が正常に保存されました！';
        } catch (\Exception $e) {
            // 예외 메시지에 'Duplicate entry'가 포함되어 있을 경우
            if (strpos($e->getMessage(), 'Duplicate entry') !== false) {
                $response['status'] = 'error';
                // $response['message'] = '同じ年月の内容がすでに存在します。 ご確認ください.';
            } else {
                // 다른 예외가 발생했을 때
                $response['status'] = 'error';
                // $response['message'] = '予期しないエラーが発生しました。';
            }

            // 에러 메시지 출력 (디버그용)
            $response['error_details'] = [
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString(),
            ];
        }

        // JSON 형식으로 응답 반환
        return $this->getResponse()->setContent(json_encode($response));
    }
        
		

    public function salaryregisterAction() {
        $vm = new ViewModel();
        $p = $this->params()->fromPost();
        $q = $this->params()->fromQuery();
        $tbl = $this->getServiceLocator()->get('MasterTable');
        $restbl = $this->getServiceLocator()->get('ResourcesTable');

        $arr = [
                'year' => $p['year'],
                'month' => $p['month'],
                'salary_type' => $p['salary_type'],
                'salary_title' => $p['salary_title'],
                'payment_date' => $p['payment_date'],
                'transmission_date' => $p['transmission_date'],
                'total_memo' => $p['total_memo'],
                'wdate' => $p['wdate'],
                'writer' => $p['writer'],
                'approve_date' => $p['approve_date'],
                'approve_date' => date("Y-m-d H:i:s"),
                'update' => date("Y-m-d H:i:s"),
                'total_count_amount' => $p['total_count_amount'],
                'total_count_insurance' => $p['total_count_insurance'],
                'total_count_taxIncome' => $p['total_count_taxIncome'],
            ];
            $arr['total_idx'] = $p['routeId'];
            $restbl->updateSalaryInfo($arr);
            echo "
            <script>
            alert('登録しました。');
            self.location.href='/resources/salarydata';
            </script>
            ";
            exit;    
    }
	
	

    public function salarydataeditAction(){
        $vm=new ViewModel();
        $p=$this->params()->fromPost();
        $q=$this->params()->fromQuery();
        $tbl=$this->getServiceLocator()->get('MasterTable');
        $restbl=$this->getServiceLocator()->get('ResourcesTable');
        $cmtbl=$this->getServiceLocator()->get('CommonTable');
        $vm->routeId = $q['id'];
            $param['allload'] = 'yes';
            $param['work_status'] = '0';
        $vm->yeardata=$restbl->getSalaryDataList($q);
        $vm->employeePN = $restbl->getAllDetail($q,$param);

        $existingData = $restbl->getSalaryDataByYearAndMonth($p['year'], $p['month']);

        if ($p['employee_idx'] != '') {
            $p = array_map(function ($value) {
                return is_string($value) ? str_replace(',', '', $value) : $value;
            }, $p);

            $p['apply_startdate'] = !empty($p['apply_startdate']) ? $p['apply_startdate'] : null;
            $p['apply_enddate'] = !empty($p['apply_enddate']) ? $p['apply_enddate'] : null;
            $p['salary_status'] = 1;
            
            if (!empty($p['prev'])) {
                unset($p['prev']);
                $res = $restbl->setSalaryDataInfo($p);
                $redirectUrl = "/resources/salarydataedit?id=" . $existingData['total_idx'] . "&employee_idx=". $vm->employeePN['previous']['employee_idx'] . "&dates=" . $p['year'] . "&month=" . $p['month'] . "";
                echo "<script type='text/javascript'>location.href='" . $redirectUrl . "';</script>";
            }
            if(!empty($p['next'])) {
                unset($p['next']);
                $res = $restbl->setSalaryDataInfo($p);
                $redirectUrl = "/resources/salarydataedit?id=" . $existingData['total_idx'] . "&employee_idx=". $vm->employeePN['next']['employee_idx'] . "&dates=" . $p['year'] . "&month=" . $p['month'] . "";
                echo "<script type='text/javascript'>location.href='" . $redirectUrl . "';</script>";
            }

            // 데이터 저장 처리
            $res = $restbl->setSalaryDataInfo($p);
            // 데이터 저장 성공 여부 확인
            header('Content-Type: text/html; charset=utf-8');
            if ($res == true) {
                // 동일한 데이터가 있는지 확인
                if (!empty($existingData) && isset($existingData['total_idx'])) {
                    // 동일한 데이터의 ID를 URL에 추가
                    $redirectUrl = "/resources/salarydatadetail?id=" . $existingData['total_idx'] . "&dates=" . $p['year'] . "&month=" . $p['month'];
                } else {
                    // 기본 URL
                    $redirectUrl = "/resources/salarydatadetail?dates=" . $p['year'] . "&month=" . $p['month'];
                }

                // 성공 메시지와 리다이렉트
                echo "<script type='text/javascript'>alert('保存しました。');location.href='" . $redirectUrl . "';</script>";
            } else {
                // 에러 메시지
                echo "<script type='text/javascript'>alert('エラーが発生しました。\\n記述支援部に問い合わせください。');history.go(-1);</script>";
            }
            exit;
        }
			
        $vm->dates = $this->params()->fromQuery("dates");
        $vm->month = $this->params()->fromQuery("month");
        $vm->id = $this->params()->fromQuery("id");
        $vm->data=$restbl->getSalaryDataInfo($q);
        $setdata['employee_idx']=$this->params()->fromQuery("employee_idx");
        if($vm->data['employee_idx']!=''){
            $setdata['employee_idx']=$vm->data['employee_idx'];
        }
        $setdata['employeeinfo'] = $restbl->getEmployeeInfoSimple($setdata['employee_idx']);
        $vm->getEmployee=$restbl->getEmployeeInfo($q['employee_idx']);

        if($setdata['employeeinfo']['employee_idx']!=''){
            $setdata['salaryinfo'] = $restbl->getEmployeeSalary($setdata['employeeinfo']['employee_idx']);
        }

        // $change1monthpast = date("Ym",strtotime("-1 months",strtotime($q['dates']."-".substr("0".$q['month'],-2,2))."-01"));
        // $q['dates']=substr($change1monthpast,0,4);
        // $q['month']=substr($change1monthpast,4,2);

        $setdata['transportinfo'] = $restbl->getTransportInfo($q);

				$billType1 = [];
				$billType0 = [];

				foreach ($setdata['transportinfo'] as $data) {
					if ($data['bill_type'] == 1) {
							$billType1[] = $data; // bill_type이 1인 경우
					} elseif ($data['bill_type'] == 0) {
							$billType0[] = $data; // bill_type이 0인 경우
					}
			}

			$vm->bill0 =$billType0 ;
			$vm->bill1 =$billType1 ;

        $setdata['benefitinfo'] = $restbl->getBenefitInfo($q);
        $setdata['taxinfo'] = $restbl->getTaxInfo($q);
				$vm->sonota = $restbl->getReceiptInfo($q);
        $vm->healthData = $restbl->getRemunerationList($q);
        $insuranceFirst= [
            'level_1' => '01',
            'level_2' => '0101',
            'location' => '01'
        ];
        $insuranceSecond= [
            'level_1' => '01',
            'level_2' => '0102',
            'location' => '01'
        ];
        $vm->insureData = $restbl->getInsurancerateInfo($insuranceFirst);
        $vm->insureNursingData = $restbl->getInsurancerateInfo($insuranceSecond);
        $vm->setdata = $setdata;
        $vm->getIdx = $setdata['employee_idx'];
        $vm->managername = $_SESSION['userInfo']['user_name'];
        $param['allload']='yes';
        $param['work_status']='0';
        $vm->employeelist = $restbl->getEmployeeList($param);
        $vm->consentdata = $restbl->getConsentinfo($q);

        $familyData = $restbl->getFamilyCount($q);
        $vm->familyCount = isset($familyData[0]) ? count(array_filter($familyData[0], fn($value) => !empty($value))): 0;
        $vm->settemplate('resources/salarydata/edit.phtml');
        return $vm;
    }

		public function getPaydateAction()
		{
				// 1. 출력 버퍼 청소
				ob_clean(); 
		
				// 2. JSON 응답 헤더 설정
				header('Content-Type: application/json; charset=utf-8');
		
				// 3. POST 데이터 가져오기
				$p = $this->params()->fromPost();
				
				// 4. 서비스 호출
				$restbl = $this->getServiceLocator()->get('ResourcesTable');
				$vm = new \stdClass(); // 빈 객체 생성하여 Warning 방지
				$vm->healthData = $restbl->getRemunerationInfo($p);
				// 5. JSON 출력
				echo json_encode($vm->healthData);
				exit; // 스크립트 종료
		}

		public function getIncomeDataAction()
		{
				// 1. 출력 버퍼 청소
				ob_clean(); 
		
				// 2. JSON 응답 헤더 설정
				header('Content-Type: application/json; charset=utf-8');
		
				// 3. POST 데이터 가져오기
				$p = $this->params()->fromPost();
				// 4. 서비스 호출
				$restbl = $this->getServiceLocator()->get('ResourcesTable');
				$vm = new \stdClass(); // 빈 객체 생성하여 Warning 방지
				$vm->incomeData = $restbl->getIncomeDataWithFamily($p);
				// 5. JSON 출력
				echo json_encode($vm->incomeData);
				exit; // 스크립트 종료
		}
		
	


	public function rankpreviewpdfAction(){
		$config=$this->getServiceLocator()->get('config');
		$this->layout()->setVariables(array('config'=>$config));
		$tbl=$this->getServiceLocator()->get('ResourcesTable');
		$q=$this->params()->fromQuery();
		$p=$this->params()->fromPost();
		$data=$tbl->getEmployeeInfo($q['employee_idx']);
		$salary = $tbl->getEmployeeSalary($q['employee_idx']);

		$html=file_get_contents($_SERVER['DOCUMENT_ROOT'].'/../module/Resources/view/resources/forms/rankpaper.phtml');
		$data['receiver_name']=$data['prj_kokyaku_name'];

		$dt = (array) json_decode(file_get_contents($config['api-server']['wareki']."?date=".$salary['grade_up_date']));
		$salary['grade_up_date_view'] = $dt['result']->YMDzenkak;
		$salary['paystart_date_view'] = $dt['result']->YMzenkak;

		$salary['rank_id_view'] = $this->hankakutozenkaku($salary['rank_id']);
		$salary['grade_id_view'] = $this->hankakutozenkaku($salary['grade_id']);
		$salary['class_id_view'] = $this->hankakutozenkaku($salary['class_id']);


		$salary['salary_base_view']=number_format($salary['detail']['salary_base']);
		$salary['salary_overtime_view']=number_format($salary['detail']['salary_overtime']);
		$salary['salary_retire_view']=number_format($salary['detail']['salary_retire']);
		$salary['salary_position_view']=number_format($salary['detail']['salary_position']);
		$salary['salary_housing_view']=number_format($salary['detail']['salary_housing']);
		$salary['salary_total_monthly_view']=number_format($salary['detail']['salary_total_monthly']);
		$salary['salary_total_yearly_view']=number_format($salary['detail']['salary_total_yearly']);

		if($salary['rank_id']=='' || $salary['grade_id']=='' || $salary['class_id']==''){
			header('Content-Type: text/html; charset=utf-8');
			echo "<script type='text/javascript'>alert('等級・ランク情報を正しく入力してください。');history.go(-1);</script>";
			exit;
		}

		$image=$this->transparentImage($_SERVER['DOCUMENT_ROOT'].'/include/gng_hanko.png');
		$fileinfo=getimagesize($_SERVER['DOCUMENT_ROOT'].'/include/gng_hanko.png');
		$image_data = 'data:'.$fileinfo['mime'] . ';base64,' . base64_encode($image);
		$data['stamp']="<img style='position:absolute;right:-30px;top:-5px;width:100px;' src=\"".$image_data."\"/>";

		foreach($data['data1'] as $k => $d){
			$html = str_replace("{{".$k."}}",$d,$html);
		}
		foreach($data as $k => $d){
			$html = str_replace("{{".$k."}}",$d,$html);
		}
		foreach($salary as $k => $d){
			$html = str_replace("{{".$k."}}",$d,$html);
		}
		$html = str_replace("{{corp_name}}",$config['corp']['name'],$html);

		$filename="「".$salary['grade_up_date']."」".$data['depart_name']." ".$data['data1']['employee_name_kanji_1'].$data['data1']['employee_name_kanji_2']." ".$data['position_name']." 給与辞令.pdf";
        
		if(!is_dir($_SERVER['DOCUMENT_ROOT'] . "/../data/rank")){
			mkdir($_SERVER['DOCUMENT_ROOT'] . "/../data/rank");
		}
		if(!is_file($_SERVER['DOCUMENT_ROOT'] . "/../data/rank/".$filename) || $q['act']=='test'){
			$dompdf = new Dompdf();
			$dompdf->set_option("paperSize", "a4");
			$dompdf->set_option('defaultMediaType', 'all');
			$dompdf->set_option('isFontSubsettingEnabled', true);
			$dompdf->loadHtml($html, 'UTF-8');
			$dompdf->render();
			$f = fopen($_SERVER['DOCUMENT_ROOT'] . "/../data/rank/".$filename ,'w+');
			fwrite($f, $dompdf->output( array("compress" => 0)));
			fclose($f);
		}
		$fileOpen = fopen($_SERVER['DOCUMENT_ROOT'] . "/../data/rank/".$filename, "r");
		$contents='';
		if($fileOpen){
			while(!feof($fileOpen)){
			    $contents.= fgets($fileOpen);
			}
			fclose($fileOpen);
		}
		$contentsChange=($contents);


		$viewModel = new ViewModel(array(
			'filename' => $filename,
			'contents' => $contentsChange,
		));

		header('Pragma: public');
		header('Expires: 0');
		header('Content-Type: application/pdf');
		header('Content-Description: File Transfer');
		if($q['inline']!=true){
			header("Content-Disposition: attachment; filename*=UTF-8''" . rawurlencode($filename));
		}else{
			header("Content-Disposition: inline; filename*=UTF-8''" . rawurlencode($filename));
		}
		header('Content-Transfer-Encoding: binary');
		header('Cache-Control: must-revalidate, post-check=0, pre-check=0');
		header('Content-Length' . sizeof($contentsChange));
		ob_clean();
		flush();
		echo $contentsChange;
	}

	private function transparentImage($file) {
		$fileinfo=getimagesize($file);
		switch($fileinfo['mime']){
			case "image/png": $im = @imagecreatefrompng($file); break;
			case "image/gif": $im = @imagecreatefromgif($file); break;
			case "image/jpg": case "image/jpeg": $im = imagecreatefromjpeg($file); break;
		}
		$width = imagesx($im);
		$height = imagesy($im);

		$newPicture = imagecreatetruecolor( $width, $height );
		imagesavealpha( $newPicture, true );
		$rgb = imagecolorallocatealpha( $newPicture, 0, 0, 0, 127 );
		imagefill( $newPicture, 0, 0, $rgb );

		$color = imagecolorat( $im, $width-1, 1);

		for( $x = 0; $x < $width; $x++ ) {
			for( $y = 0; $y < $height; $y++ ) {
				$c = imagecolorat( $im, $x, $y );
				if($color!=$c){         
					imagesetpixel( $newPicture, $x, $y,    $c);             
				}           
			}
		}

		ob_start();
		imagepng($newPicture);
		$ImageData=ob_get_contents();
		ob_end_clean();

		return $ImageData;
	}













	public function apiAction(){
		$vm= new JsonModel();

		$r=$this->params()->fromRoute();
		$p=$this->params()->fromPost();
		$tbl=$this->getServiceLocator()->get('ResourcesTable');
		switch($r['subaction']){
			case 'depart_change_name':
				if($tbl->departsChangeName($p)){
					$return='OK';
				}else{
					$return='FAILED';
				}
				break;
			case 'depart_add_name':
				if($tbl->departsAddName($p)){
					$return='OK';
				}else{
					$return='FAILED';
				}
				break;
			case 'depart_delete_name':
				$return=$tbl->departsDeleteName($p);
				break;

			case 'search_employee_no':
				$return=$tbl->searchEmployeeNo($this->params()->fromPost('employee_no'));
				break;
			case 'search_company_mail':
				$return=$tbl->searchCompanyMail($this->params()->fromPost('company_mail'));
				break;


			case 'uploadProfilePhoto':
				$f1 = explode("/", $_FILES['file']['tmp_name']);
				if (sizeof($f1) < 2) {
						$f1 = explode("\\", $_FILES['file']['tmp_name']);
				}
		
				if (strstr($_FILES['file']['type'], "jpg") || strstr($_FILES['file']['type'], "jpeg")) {
						$ext = "jpg";
				} elseif (strstr($_FILES['file']['type'], "png")) {
						$ext = "png";
				} elseif (strstr($_FILES['file']['type'], "gif")) {
						$ext = "gif";
				} else {
						$return = 'error';
				}
		
				if ($return != 'error') {
						$f2 = $f1[sizeof($f1) - 1] . "." . $ext;
						@mkdir($_SERVER['DOCUMENT_ROOT'] . '/upload_preview/');
						move_uploaded_file($_FILES['file']['tmp_name'], $_SERVER['DOCUMENT_ROOT'] . '/upload_preview/' . $f2);
						$return = 'OK';
						$vm->filename = $f2;
				}
				break;


			case 'uploadProfilePhoto2':
				$f1 = explode("/", $_FILES['file']['tmp_name']);
				if (sizeof($f1) < 2) {
						$f1 = explode("\\", $_FILES['file']['tmp_name']);
				}
		
				if (strstr($_FILES['file']['type'], "jpg") || strstr($_FILES['file']['type'], "jpeg")) {
						$ext = "jpg";
				} elseif (strstr($_FILES['file']['type'], "png")) {
						$ext = "png";
				} elseif (strstr($_FILES['file']['type'], "gif")) {
						$ext = "gif";
				} else {
						$return = 'error';
				}
		
				if ($return != 'error') {
						$f2 = $f1[sizeof($f1) - 1] . "." . $ext;
						@mkdir($_SERVER['DOCUMENT_ROOT'] . '/upload_preview2/');
						move_uploaded_file($_FILES['file']['tmp_name'], $_SERVER['DOCUMENT_ROOT'] . '/upload_preview2/' . $f2);
						$return = 'OK';
						$vm->filename = $f2;
				}
				break;
			

			case 'uploadProfilePhotoDirect':
				$filename = $p['filename']; // 새로 추가된 방식
				$employee_idx = $p['employee_idx'];
				$src = $_SERVER['DOCUMENT_ROOT'] . '/upload_preview/' . basename($filename);
				$dst = $_SERVER['DOCUMENT_ROOT'] . '/member_face/' . $employee_idx; // 또는 .png 등 확장자 판단 가능
		
				@mkdir($_SERVER['DOCUMENT_ROOT'] . '/member_face/');
		
				if (file_exists($src)) {
						copy($src, $dst); // 또는 rename()으로 이동도 가능
						$return = 'OK';
						$vm->filename = $employee_idx;
				} else {
						$return = 'error';
				}
				break;
			


			case 'uploadresidentDirect':
				$employee_idx = $p['employee_idx'];
				$front_filename = $p['front_filename'];
				$back_filename = $p['back_filename'];
		
				@mkdir($_SERVER['DOCUMENT_ROOT'] . '/resident_front/');
				@mkdir($_SERVER['DOCUMENT_ROOT'] . '/resident_back/');
		
				$return = 'error'; // 기본값
				$saved = false;
		
				// 앞면 저장
				if (!empty($front_filename)) {
						$src_front = $_SERVER['DOCUMENT_ROOT'] . '/upload_preview/' . basename($front_filename);
						$dst_front = $_SERVER['DOCUMENT_ROOT'] . '/resident_front/' . $employee_idx;
		
						if (file_exists($src_front)) {
								copy($src_front, $dst_front);
								$saved = true;
						}
				}
		
				// 뒷면 저장
				if (!empty($back_filename)) {
						$src_back = $_SERVER['DOCUMENT_ROOT'] . '/upload_preview2/' . basename($back_filename);
						$dst_back = $_SERVER['DOCUMENT_ROOT'] . '/resident_back/' . $employee_idx;
		
						if (file_exists($src_back)) {
								copy($src_back, $dst_back);
								$saved = true;
						}
				}
		
				if ($saved) {
						$return = 'OK';
						$vm->filename = $employee_idx;
				}
		
				break;
	
			case 'uploadpassportDirect':
				$filename = $p['filename']; // 새로 추가된 방식
				$employee_idx = $p['employee_idx'];
				$src = $_SERVER['DOCUMENT_ROOT'] . '/upload_preview/' . basename($filename);
				$dst = $_SERVER['DOCUMENT_ROOT'] . '/passport/' . $employee_idx; // 또는 .png 등 확장자 판단 가능
		
				@mkdir($_SERVER['DOCUMENT_ROOT'] . '/passport/');
		
				if (file_exists($src)) {
						copy($src, $dst); // 또는 rename()으로 이동도 가능
						$return = 'OK';
						$vm->filename = $employee_idx;
				} else {
						$return = 'error';
				}
				break;



			case 'uploadmynumberDirect':
				$employee_idx = $p['employee_idx'];
				$front_filename = $p['front_filename'];
				$back_filename = $p['back_filename'];
		
				@mkdir($_SERVER['DOCUMENT_ROOT'] . '/mynumber_front/');
				@mkdir($_SERVER['DOCUMENT_ROOT'] . '/mynumber_back/');
		
				$return = 'error'; // 기본값
				$saved = false;
		
				// 앞면 저장
				if (!empty($front_filename)) {
						$src_front = $_SERVER['DOCUMENT_ROOT'] . '/upload_preview/' . basename($front_filename);
						$dst_front = $_SERVER['DOCUMENT_ROOT'] . '/mynumber_front/' . $employee_idx;
		
						if (file_exists($src_front)) {
								copy($src_front, $dst_front);
								$saved = true;
						}
				}
				
						// 뒷면 저장
						if (!empty($back_filename)) {
								$src_back = $_SERVER['DOCUMENT_ROOT'] . '/upload_preview2/' . basename($back_filename);
								$dst_back = $_SERVER['DOCUMENT_ROOT'] . '/mynumber_back/' . $employee_idx;
				
								if (file_exists($src_back)) {
										copy($src_back, $dst_back);
										$saved = true;
								}
						}
				
						if ($saved) {
								$return = 'OK';
								$vm->filename = $employee_idx;
						}
				
						break;

					// case 'uploadresidentbackDirect':
					// 	$f1=explode("/",$_FILES['file']['tmp_name']);
	
					// 	if(sizeof($f1)<2){
					// 		$f1=explode("\\",$_FILES['file']['tmp_name']);
					// 	}
					// 	if(strstr($_FILES['file']['type'],"jpg") || strstr($_FILES['file']['type'],"jpeg")){
					// 		$ext="jpg";
					// 	}else if(strstr($_FILES['file']['type'],"png")){
					// 		$ext="png";
							
					// 	}else if(strstr($_FILES['file']['type'],"gif")){
					// 		$ext="gif";
					// 	}else{
					// 		$return='error';
					// 	}
					// 	if($return!='error'){
					// 		$f2=$f1[sizeof($f1)-1].".".$ext;
					// 		@mkdir($_SERVER['DOCUMENT_ROOT'].'/resident_back/');
					// 		move_uploaded_file($_FILES['file']['tmp_name'], $_SERVER['DOCUMENT_ROOT'].'/resident_back/'.$_POST['employee_idx']);
					// 		$return='OK';
					// 		$vm->filename=$f2;
					// 	}
					// 	break;

						// case 'uploadpassportDirect':
						// 	$f1=explode("/",$_FILES['file']['tmp_name']);
		
						// 	if(sizeof($f1)<2){
						// 		$f1=explode("\\",$_FILES['file']['tmp_name']);
						// 	}
						// 	if(strstr($_FILES['file']['type'],"jpg") || strstr($_FILES['file']['type'],"jpeg")){
						// 		$ext="jpg";
						// 	}else if(strstr($_FILES['file']['type'],"png")){
						// 		$ext="png";
								
						// 	}else if(strstr($_FILES['file']['type'],"gif")){
						// 		$ext="gif";
						// 	}else{
						// 		$return='error';
						// 	}
						// 	if($return!='error'){
						// 		$f2=$f1[sizeof($f1)-1].".".$ext;
						// 		@mkdir($_SERVER['DOCUMENT_ROOT'].'/passport/');
						// 		move_uploaded_file($_FILES['file']['tmp_name'], $_SERVER['DOCUMENT_ROOT'].'/passport/'.$_POST['employee_idx']);
						// 		$return='OK';
						// 		$vm->filename=$f2;
						// 	}
						// 	break;

					// case 'uploadmynumberfrontDirect':
					// 	$f1=explode("/",$_FILES['file']['tmp_name']);
	
					// 	if(sizeof($f1)<2){
					// 		$f1=explode("\\",$_FILES['file']['tmp_name']);
					// 	}
					// 	if(strstr($_FILES['file']['type'],"jpg") || strstr($_FILES['file']['type'],"jpeg")){
					// 		$ext="jpg";
					// 	}else if(strstr($_FILES['file']['type'],"png")){
					// 		$ext="png";
							
					// 	}else if(strstr($_FILES['file']['type'],"gif")){
					// 		$ext="gif";
					// 	}else{
					// 		$return='error';
					// 	}
					// 	if($return!='error'){
					// 		$f2=$f1[sizeof($f1)-1].".".$ext;
					// 		@mkdir($_SERVER['DOCUMENT_ROOT'].'/mynumber_front/');
					// 		move_uploaded_file($_FILES['file']['tmp_name'], $_SERVER['DOCUMENT_ROOT'].'/mynumber_front/'.$_POST['employee_idx']);
					// 		$return='OK';
					// 		$vm->filename=$f2;
					// 	}
					// 	break;
	
	
					// 	case 'uploadmynumberbackDirect':
					// 		$f1=explode("/",$_FILES['file']['tmp_name']);
		
					// 		if(sizeof($f1)<2){
					// 			$f1=explode("\\",$_FILES['file']['tmp_name']);
					// 		}
					// 		if(strstr($_FILES['file']['type'],"jpg") || strstr($_FILES['file']['type'],"jpeg")){
					// 			$ext="jpg";
					// 		}else if(strstr($_FILES['file']['type'],"png")){
					// 			$ext="png";
								
					// 		}else if(strstr($_FILES['file']['type'],"gif")){
					// 			$ext="gif";
					// 		}else{
					// 			$return='error';
					// 		}
					// 		if($return!='error'){
					// 			$f2=$f1[sizeof($f1)-1].".".$ext;
					// 			@mkdir($_SERVER['DOCUMENT_ROOT'].'/mynumber_back/');
					// 			move_uploaded_file($_FILES['file']['tmp_name'], $_SERVER['DOCUMENT_ROOT'].'/mynumber_back/'.$_POST['employee_idx']);
					// 			$return='OK';
					// 			$vm->filename=$f2;
					// 		}
					// 		break;

			case 'get_group_list':
				$ret=$tbl->getGroupList($this->params()->fromPost('g1'),$this->params()->fromPost('g2'),$this->params()->fromPost('g3'));
				$rr=[];
				foreach($ret as $r){
					$rr[]=$r;
				}
				$vm->opt=$rr;
				$return='OK';
				$ai=1;
				if($this->params()->fromPost('g1')!=''){
					$ai++;
				}
				if($this->params()->fromPost('g2')!=''){
					$ai++;
				}
				if($this->params()->fromPost('g3')!=''){
					$ai++;
				}
				$vm->column=$ai;
				break;
			case 'get_depart_no_employee_list':
				$ret=$tbl->getEmployeeListFromDepartNo($this->params()->fromPost('g1'));
				$rr=[];
				foreach($ret as $r){
					$rr[]=$r;
				}
				$vm->opt=$rr;
				$return='OK';
				break;
			case 'get_project_info':
				$ret=$tbl->getPorjectInfoPreview($this->params()->fromPost('project_no'));
				$vm->project_info=$ret;
				$return='OK';
				break;
			case 'apppasswordreset':
				$ret=$tbl->resetAppPassword($this->params()->fromPost('employee_idx'));
				if($ret){
					$return='OK';
				}else{
					$return='ERROR';
				}
				break;


		}
		$vm->return=$return;
		return $vm;

	}


    public function kokaAction(){
        $vm=new ViewModel();
        $p=$this->params()->fromPost();
        $q=$this->params()->fromQuery();
        $vm->setTemplate("resources/koka/index.phtml");
        return $vm;
    }


	public function projectAction(){
		$this->loginCheck();
		$config=$this->getServiceLocator()->get('config');
		$tbl=$this->getServiceLocator()->get('ResourcesTable');
		$mastertbl=$this->getServiceLocator()->get('MasterTable');

		$p=$this->params()->fromPost();
		$q=$this->params()->fromQuery();
		$r=$this->params()->fromRoute();
		$vm=new ViewModel();
		$vm->setTemplate("resources/project/list.phtml");
		$vm->skilldata=$mastertbl->getSkillList($q);
		$vm->cng_sort=$q['cng_sort'];
		$vm->cng_open=$q['cng_open'];
		$vm->data=$tbl->getProjectList($q);
		return $vm;		
	}
	public function projecteditAction(){
		$this->loginCheck();
		$config=$this->getServiceLocator()->get('config');
		$tbl=$this->getServiceLocator()->get('ResourcesTable');
		$mastertbl=$this->getServiceLocator()->get('MasterTable');

		$p=$this->params()->fromPost();

		$q=$this->params()->fromQuery();
		$r=$this->params()->fromRoute();
		$vm=new ViewModel();
		$vm->cng_sort=$q['cng_sort'];
		$vm->cng_open=$q['cng_open'];
		$vm->skilldata=$mastertbl->getSkillList($q);
		$vm->data=$tbl->getProjectInfo($q);

		if($p['project_name']!='' && $p['action']==''){
			$vm->p=$p;
			$vm->setTemplate("resources/project/editcheck.phtml");
		}else if($p['project_name']!='' && $p['action']=='save'){
			$res=$tbl->setProjectInfo($p);
            header('Content-Type: text/html; charset=utf-8');
            echo "<script type='text/javascript'>alert('保存しました。');location.href='/resources/projectview?project_no=".$res."';</script>";
            exit;

		}else{
			$vm->setTemplate("resources/project/edit.phtml");
		}

		return $vm;		
	}

	public function projectdeleteAction(){
		$this->loginCheck();
		$config=$this->getServiceLocator()->get('config');
		$tbl=$this->getServiceLocator()->get('ResourcesTable');
		$mastertbl=$this->getServiceLocator()->get('MasterTable');

		$q=$this->params()->fromQuery();
		$vm=new ViewModel();
		$vm->data=$tbl->getProjectInfo($q);
		if($q['project_no']!=''){
			$res=$tbl->removeProjectInfo($q);
			if($res){
	            header('Content-Type: text/html; charset=utf-8');
	            echo "<script type='text/javascript'>alert('削除しました。');location.href='/resources/project';</script>";
	            exit;
	        }
		}

		return $vm;		
	}


	public function projectviewAction(){
		$this->loginCheck();
		$config=$this->getServiceLocator()->get('config');
		$tbl=$this->getServiceLocator()->get('ResourcesTable');
		$mastertbl=$this->getServiceLocator()->get('MasterTable');

		$p=$this->params()->fromPost();

		$q=$this->params()->fromQuery();
		$r=$this->params()->fromRoute();
		$vm=new ViewModel();
		$vm->cng_sort=$q['cng_sort'];
		$vm->cng_open=$q['cng_open'];
		$vm->skilldata=$mastertbl->getSkillList($q);
		$vm->data=$tbl->getProjectInfo($q);
		$vm->setTemplate("resources/project/view.phtml");
		return $vm;		
	}




	public function departAction(){	 //
		$this->loginCheck();
		$config=$this->getServiceLocator()->get('config');
		$tbl=$this->getServiceLocator()->get('ResourcesTable');

		$p=$this->params()->fromPost();
		$q=$this->params()->fromQuery();
		$r=$this->params()->fromRoute();
		$vm=new ViewModel();
		$vm->setTemplate("resources/depart/list.phtml");
		$vm->fakedata=$tbl->getFakeData();
		
		$vm->position=$tbl->getPositionMaster();
		$vm->data=$tbl->getAllDepartList();
		$vm->memberData=$tbl->getAllDepartMemberList();
		$vm->memberDataWithGngs=$tbl->getAllDepartMemberListWithGngs();
		$vm->memberDataWithBp=$tbl->getAllDepartMemberListWithBp();
		return $vm;
	}


	public function departeditAction(){
		$this->loginCheck();
		$config=$this->getServiceLocator()->get('config');
		$tbl=$this->getServiceLocator()->get('ResourcesTable');

		$p=$this->params()->fromPost();
		$q=$this->params()->fromQuery();
		$r=$this->params()->fromRoute();
		$vm=new ViewModel();
		$vm->setTemplate("resources/depart/edit.phtml");
		$vm->data=$tbl->getAllDepartList();
		$vm->memberData=$tbl->getAllDepartMemberList();
		return $vm;		
	}





	public function employeeAction(){
		$this->loginCheck();
		$config=$this->getServiceLocator()->get('config');
		$tbl=$this->getServiceLocator()->get('ResourcesTable');
		$param['config'] = $this->getConfig();
		$p=$this->params()->fromPost();
		$q=$this->params()->fromQuery();
		$r=$this->params()->fromRoute();
		$vm=new ViewModel();
		$encryptionKey = $param['config']['encryptionKey'];
		$vm->encryptionKey =$encryptionKey;
		$_SESSION['adminInfo']['UW']=null;
		unset($_SESSION['adminInfo']['UW']);


		if($q['sort']==''){$q['sort']='depart_asc';}
        $vm->sort=$q['sort'];
		if($q['sibori_first']==''){$q['sibori_first']='';}
        $vm->sibori_first=$q['sibori_first'];
		if($q['sibori_second']==''){$q['sibori_second']='';}
        $vm->sibori_second=$q['sibori_second'];
		$vm->search_key=str_replace("'",'"',$q['search_key']);

		$vm->siboriFirst = $q['sibori_first'] ?? '';
		$vm->siboriSecond = $q['sibori_second'] ?? '';
		// $check_keys = [
		// 	'my_number',
		// 	'my_number_expire',
		// 	'company_tel_1', 'company_tel_2', 'company_tel_3',
		// 	'near_station',
		// 	'health_insurance_no',
		// 	'health_insurance_date',
		// 	'pension_insurance_no',
		// 	'pension_insurance_date',
		// 	'emp_insurance_date',
		// 	'emp_insurance_no',
		// 	'bank_code',
		// 	'branch_code',
		// 	'bank_number',
		// 	'bank_name_kana_1', 'bank_name_kana_2',
		// 	'bank_name_kanji_1', 'bank_name_kanji_2',
		// 	'passport',
		// 	'passport_expire',
		// 	'visa_code',
		// 	'resident_expire',
		// 	'resident_card',
		// 	'resident_card_expire',
		// 	'resident_card_name_1', 'resident_card_name_2',
		// 	'permanent_residency'
		// ];
		$q['allload'] = 'yes';
		
		$vm->employeelist = $tbl->getEmployeeListPagingVer($q);
		$allParams = $q;
		$allParams['sibori_first'] = '';
		$allParams['sibori_second'] = '';
		$allParams['search_key'] = '';
		$allParams['sort'] = 'depart_asc';
		$allParams['allload'] = 'yes';
		$allEmployeeList = $tbl->getEmployeeListPagingVer($allParams);
		$genderArray = [];
		$typeArray = [];
		$positionNameArray = [];
		$departCodeMap = [];

		foreach ($allEmployeeList as $k) {
			$gender = $k['gender'];
			$employee_type = $k['employee_type'];
			$position = $k['position_name'];
			$depart_code= $k['depart_code'];
			$depart_first_name = $k['depart_first_name'];
			$depart_name = $k['depart_name'];
			$combined = trim($depart_first_name . $depart_name);

			if ($gender !== null && !in_array($gender, $genderArray)) {
					$genderArray[] = $gender;
			}
			if ($employee_type !== null && !in_array($employee_type, $typeArray)) {
					$typeArray[] = $employee_type;
			}
			if ($position !== null && !in_array($position, $positionNameArray)) {
					$positionNameArray[] = $position;
			}
			if (!empty($depart_code) && !isset($departCodeMap[$depart_code])) {
        $departCodeMap[$depart_code] = $combined;
    	}
	}

		$vm->genderArray = $genderArray;
		$vm->typeArray = $typeArray;
		$vm->positionNameArray = $positionNameArray;
		$vm->departCodeMap = $departCodeMap;

		// $check_results = [];
		
		// foreach ($allEmployeeList as $r) {
		// 	$check_key = 0;
		// 	foreach ($check_keys as $key) {
		// 		if (!isset($r[$key]) || trim($r[$key]) === '') {
		// 			$check_key = 1; // 하나라도 누락되면 1로 설정
		// 			break;
		// 		}
		// 	}
		
		// 	$check_results[] = [
		// 		'employee_idx' => $r['employee_idx'],
		// 		'check_key' => $check_key
		// 	];
		// }
		
		// // 결과 출력
		// $vm->check_results = $check_results;
		$workStatus = strip_tags(stripslashes($q['work_status']));
		$vm->work_status = $workStatus;

		if ($workStatus === '4') {
				// 퇴사자 모드: 전체 출력
				$vm->employeelist->setItemCountPerPage(100000); // 임의의 큰 수로 설정 (또는 getEmployeeList 자체 수정)
		} else {
				// 일반 모드: 페이지당 50명
				$vm->employeelist->setCurrentPageNumber((int) $this->params()->fromQuery('page', 1));
				$vm->employeelist->setItemCountPerPage(50);
		}

		$vm->allgroupmaster=$tbl->getAllGroupMaster();
		$this->layout()->setVariables(array('config'=>$config));
		$vm->setTemplate("resources/employee/list");
		$vm->work_status=strip_tags(stripslashes($q['work_status']));
		return $vm;
	}

	public function setEncriptionAction(){
		ob_clean(); 

		header('Content-Type: application/json; charset=utf-8');

		$p = $this->params()->fromPost();
		
		$restbl=$this->getServiceLocator()->get('ResourcesTable');
		$vm = new \stdClass();

		$vm->setEn = $restbl->setEncription();
		// $vm->getid = $restbl->setPointChange();
		echo json_encode($vm->setEn);
		exit;
	}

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
	

	public function employeeviewAction(){
		$param['config'] = $this->getConfig();
		$encryptionKey = $param['config']['encryptionKey'];
		$this->loginCheck();
		$config=$this->getServiceLocator()->get('config');
		$tbl=$this->getServiceLocator()->get('ResourcesTable');

		$p=$this->params()->fromPost();
		$q=$this->params()->fromQuery();
		$r=$this->params()->fromRoute();
		$vm=new ViewModel();

		$this->layout()->setVariables(array('config'=>$config));
		$data=$tbl->getEmployeeInfo($q['idx']);
		if($data['data3']['emp_insurance_date']!=''){
			$data['data3']['emp_insurance_date']=$tbl->wareki($data['data3']['emp_insurance_date']);
		}
		if($data['data3']['health_insurance_date']!=''){
			$data['data3']['health_insurance_date']=$tbl->wareki($data['data3']['health_insurance_date']);
		}
		if($data['data3']['pension_insurance_date']!=''){
			$data['data3']['pension_insurance_date']=$tbl->wareki($data['data3']['pension_insurance_date']);
		}
		$_SESSION['adminInfo']['UW']=null;
		$vm->data=$data;
		$vm->salary_info = $tbl->getEmployeeSalary($q['idx']);
		if (isset($vm->data['data3']['my_number']) && isset($vm->data['data4']['resident_card'])) {
			$vm->decrypted_my_number = $this->decryptData($vm->data['data3']['my_number'], $encryptionKey);
			$vm->decrypted_resident_card = $this->decryptData($vm->data['data4']['resident_card'], $encryptionKey);
		} else {
			$vm->decrypted_my_number = $vm->data['data3']['my_number'] ?? '';
			$vm->decrypted_resident_card = $vm->data['data4']['resident_card'] ?? '';
		}
		
		$vm->setTemplate("resources/employee/view");
		return $vm;
	}

	public function employeerankpreviewAction(){
		$this->loginCheck();
		$config=$this->getServiceLocator()->get('config');
		$tbl=$this->getServiceLocator()->get('ResourcesTable');

		$p=$this->params()->fromPost();
		$q=$this->params()->fromQuery();
		$r=$this->params()->fromRoute();
		$vm=new ViewModel();

		$this->layout()->setVariables(array('config'=>$config));
		$data=$tbl->getEmployeeInfo($q['idx']);
		$vm->data=$data;

		$vm->salary_info = $tbl->getEmployeeSalary($q['idx']);

		$vm->setTemplate("resources/employee/rankpreview");
		return $vm;
	}


	public function employeeranksendAction(){
		$this->loginCheck();
		$config=$this->getServiceLocator()->get('config');
		$tbl=$this->getServiceLocator()->get('ResourcesTable');
        $attantbl=$this->getServiceLocator()->get('AttendanceTable');
		$p=$this->params()->fromPost();
		$q=$this->params()->fromQuery();
		$r=$this->params()->fromRoute();
		$vm=new ViewModel();

		$this->layout()->setVariables(array('config'=>$config));
		$userdata=$tbl->getEmployeeInfo($p['employee_idx']);
		$salary = $tbl->getEmployeeSalary($p['employee_idx']);
		$dt = (array) json_decode(file_get_contents($config['api-server']['wareki']."?date=".$salary['grade_up_date']));
		$salary['grade_up_date_view'] = $dt['result']->YMDzenkak;

		$filename="「".$salary['grade_up_date']."」".$userdata['depart_name']." ".$userdata['data1']['employee_name_kanji_1'].$userdata['data1']['employee_name_kanji_2']." ".$userdata['position_name']." 給与辞令.pdf";

        $mailform=$attantbl->getMailForm('rank_order');
        $mailform['mail_title']=str_replace('{{sei}}',$userdata['data1']['employee_name_kanji_1']." ".$userdata['data1']['employee_name_kanji_2'],$mailform['mail_title']);
        $mailform['mail_title']=str_replace('{{wareki_salary_date}}',$salary['grade_up_date_view'],$mailform['mail_title']);
        $mailform['mail_content']=str_replace('{{sei}}',$userdata['data1']['employee_name_kanji_1']." ".$userdata['data1']['employee_name_kanji_2'],$mailform['mail_content']);
        $mailform['mail_content']=str_replace('{{wareki_salary_date}}',$salary['grade_up_date_view'],$mailform['mail_content']);

        $params=array(
            'email'=>$userdata['data1']['company_mail'],
            'title'=>$mailform['mail_title'],
            'content'=>$mailform['mail_content'],
            'attachment'=>$_SERVER['DOCUMENT_ROOT'].'/../data/rank/'.$filename,
            'config'=>$config,
        );
        $mail= new \Custom\MailSender();
        $result=$mail->mailsender2024($params);
        $result_row = $result['transport']->getConnection()->getResponse();

        $results = str_replace("\r","",str_replace("\n","",str_replace(" ","",$result_row[0])));
        switch(substr(strtolower($results),0,5)){
            case "250ok":
            	$status = 'OK';
                break;
            default:
            	$status = 'FALSE';
                break;
        }
        if($status == 'OK'){
        	$tbl->setRankorderDate($p['employee_idx']);
            header("Content-Type: text/html; charset=UTF-8");
            echo "<script type='text/javascript'>alert('送信しました。');location.href='/resources/employeeview?idx=".$p['employee_idx']."';</script>";
            exit;
        }else{
            header("Content-Type: text/html; charset=UTF-8");
            echo "<script type='text/javascript'>alert('送信を失敗しました。\\nメールアドレスを確認してください。');location.href='/resources/employeeview?idx=".$p['employee_idx']."';</script>";
            exit;
        }
	}



	public function setemployeetypeAction(){
		$this->loginCheck();
		$config=$this->getServiceLocator()->get('config');
		$tbl=$this->getServiceLocator()->get('ResourcesTable');

		$p=$this->params()->fromPost();
		$q=$this->params()->fromQuery();
		$r=$this->params()->fromRoute();
		if($tbl->setEmployeeType($p)){
            header("Content-Type: text/html; charset=UTF-8");
            echo "<script type='text/javascript'>alert('変更しました。');location.href='/resources/employeeview?idx=".$p['employee_idx']."';</script>";
            exit;
		}
	}


	public function employeewriteAction(){
		$this->loginCheck();
		$config=$this->getServiceLocator()->get('config');
		$tbl=$this->getServiceLocator()->get('ResourcesTable');
    $param['config'] = $this->getConfig();
    $encryptionKey = $param['config']['encryptionKey'];

		$p=$this->params()->fromPost();
		$q=$this->params()->fromQuery();
		$r=$this->params()->fromRoute();
		$vm=new ViewModel();

		$vm->master_visa=$tbl->getVisaMaster();

		$vm->master_salary_level=$tbl->getSalaryLevelMaster();
		$vm->master_salary_class=$tbl->getSalaryClassMaster();


		if($q['idx']!=''){
			$vm->salary_info = $tbl->getEmployeeSalary($q['idx']);
			if($_SESSION['adminInfo']['UW']['idx']!=$q['idx']){
				$data=$tbl->getEmployeeInfo($q['idx']);

				if(is_array($data['data2'])){
					$mergedata=array_merge($data['data1'],$data['data2']);
				}
				if(is_array($data['data3'])){
					$mergedata=array_merge($mergedata,$data['data3']);
				}
				if(is_array($data['data4'])){
					$mergedata=array_merge($mergedata,$data['data4']);
						
				}
				if (isset($mergedata['my_number']) && isset($mergedata['resident_card']) ) {
					$mergedata['my_number'] = $this->decryptData($mergedata['my_number'], $encryptionKey);
					$mergedata['resident_card'] = $this->decryptData($mergedata['resident_card'], $encryptionKey);
				}			
				if(is_array($data['data5'])){
					$mergedata=array_merge($mergedata,$data['data5']);
					
				}
				$mergedata['hire_date_y']=substr($mergedata['hire_date'],0,4);
				$mergedata['hire_date_m']=intval(substr($mergedata['hire_date'],4,2));
				$mergedata['hire_date_d']=intval(substr($mergedata['hire_date'],-2,2));
				
				$mergedata['hire_start_date_y']=substr($mergedata['hire_start_date'],0,4);
				$mergedata['hire_start_date_m']=intval(substr($mergedata['hire_start_date'],4,2));
				$mergedata['hire_start_date_d']=intval(substr($mergedata['hire_start_date'],-2,2));
				$mergedata['hire_end_date_y']=substr($mergedata['hire_end_date'],0,4);
				$mergedata['hire_end_date_m']=intval(substr($mergedata['hire_end_date'],4,2));
				$mergedata['hire_end_date_d']=intval(substr($mergedata['hire_end_date'],-2,2));


				$mergedata['birthday_y']=substr($mergedata['birthday'],0,4);
				$mergedata['birthday_m']=intval(substr($mergedata['birthday'],4,2));
				$mergedata['birthday_d']=intval(substr($mergedata['birthday'],-2,2));
				$mergedata['my_number_1']=(substr($mergedata['my_number'],0,4));
				$mergedata['my_number_2']=(substr($mergedata['my_number'],4,4));
				$mergedata['my_number_3']=(substr($mergedata['my_number'],-4,4));

				$mergedata['postal_code_1']=(substr($mergedata['postal_code'],0,3));
				$mergedata['postal_code_2']=(substr($mergedata['postal_code'],-4,4));

				$mergedata['pension_insurance_no_1']=(substr($mergedata['pension_insurance_no'],0,4));
				$mergedata['pension_insurance_no_2']=(substr($mergedata['pension_insurance_no'],-6,6));
				if($mergedata['emp_insurance_date']!=''){
					$wa=$tbl->wareki_array($mergedata['emp_insurance_date']);
					$mergedata['emp_insurance_date_y1']=$wa['y1'];
					$mergedata['emp_insurance_date_y2']=intval($wa['y2']);
					$mergedata['emp_insurance_date_m']=intval($wa['m']);
					$mergedata['emp_insurance_date_d']=intval($wa['d']);
				}
				$mergedata['emp_insurance_no_1']=(substr($mergedata['emp_insurance_no'],0,4));
				$mergedata['emp_insurance_no_2']=(substr($mergedata['emp_insurance_no'],4,6));
				$mergedata['emp_insurance_no_3']=(substr($mergedata['emp_insurance_no'],-1,1));
				if($mergedata['health_insurance_date']!=''){
					$wa2=$tbl->wareki_array($mergedata['health_insurance_date']);
					$mergedata['health_insurance_date_y1']=$wa2['y1'];
					$mergedata['health_insurance_date_y2']=intval($wa2['y2']);
					$mergedata['health_insurance_date_m']=intval($wa2['m']);
					$mergedata['health_insurance_date_d']=intval($wa2['d']);
				}
				$mergedata['health_insurance_no_1']=(substr($mergedata['health_insurance_no'],0,8));
				$mergedata['health_insurance_no_2']=(substr($mergedata['health_insurance_no'],8,3));

				if($mergedata['resident_expire']!=''){
					$mergedata['resident_expire_y']=(substr($mergedata['resident_expire'],0,4));
					$mergedata['resident_expire_m']=(substr($mergedata['resident_expire'],4,2));
					$mergedata['resident_expire_d']=(substr($mergedata['resident_expire'],-2,2));
				}

				if($mergedata['resident_apply']!=''){
					$mergedata['resident_apply_y']=(substr($mergedata['resident_apply'],0,4));
					$mergedata['resident_apply_m']=(substr($mergedata['resident_apply'],4,2));
					$mergedata['resident_apply_d']=(substr($mergedata['resident_apply'],-2,2));
				}

				$mergedata['resident_card_1']=(substr($mergedata['resident_card'],0,2));
				$mergedata['resident_card_2']=(substr($mergedata['resident_card'],2,8));
				$mergedata['resident_card_3']=(substr($mergedata['resident_card'],-2,2));

				if($mergedata['resident_card_expire']!=''){
					$mergedata['resident_card_expire_y']=(substr($mergedata['resident_card_expire'],0,4));
					$mergedata['resident_card_expire_m']=(substr($mergedata['resident_card_expire'],4,2));
					$mergedata['resident_card_expire_d']=(substr($mergedata['resident_card_expire'],-2,2));
				}

				if($mergedata['passport_expire']!=''){
					$mergedata['passport_expire_y']=(substr($mergedata['passport_expire'],0,4));
					$mergedata['passport_expire_m']=(substr($mergedata['passport_expire'],4,2));
					$mergedata['passport_expire_d']=(substr($mergedata['passport_expire'],-2,2));
				}

				$mergedata['address_1']=str_replace("\r"," ",str_replace("\n"," ",$mergedata['address_1']));
				$mergedata['address_2']=str_replace("\r"," ",str_replace("\n"," ",$mergedata['address_2']));
				$mergedata['employee_memo']=str_replace("\r"," ",str_replace("\n","<br/>",$mergedata['employee_memo']));

				if($mergedata['married']=='' || $mergedata['married']=='0'){ $mergedata['married']='2'; }
				if($mergedata['bank_type']==''){ $mergedata['bank_type']='1'; }
				if($mergedata['visa_code']==''){ $mergedata['visa_code']='01'; }

				if($mergedata['my_number_expire']!=''){
					$mergedata['my_number_expire_y']=(substr($mergedata['my_number_expire'],0,4));
					$mergedata['my_number_expire_m']=(substr($mergedata['my_number_expire'],4,2));
					$mergedata['my_number_expire_d']=(substr($mergedata['my_number_expire'],-2,2));
				}

				$vm->last_employee_no=$mergedata['employee_no'];
				$vm->s=$mergedata;
//				print_r($vm->s);exit;
			}else{
				$vm->last_employee_no=$mergedata['employee_no'];
				$vm->s=$_SESSION['adminInfo']['UW'];
			}
		}else{
			$vm->last_employee_no=substr("000".(intval($tbl->getLastEmployeeNo())+1),-4,4);
			$vm->s=$_SESSION['adminInfo']['UW'];
		}
//		print_r($vm->s);
		$this->layout()->setVariables(array('config'=>$config));
		$vm->setTemplate("resources/employee/write");
		return $vm;
	}

	public function employeewrite2stepAction(){
		$this->loginCheck();
		$config=$this->getServiceLocator()->get('config');
		$tbl=$this->getServiceLocator()->get('ResourcesTable');

		$p=$this->params()->fromPost();
		$q=$this->params()->fromQuery();
		$r=$this->params()->fromRoute();
		$vm=new ViewModel();
		if(!isset($_SESSION['adminInfo']['UW'])){
			$_SESSION['adminInfo']['UW']='';
		}
		foreach($p as $k => $v){
			if(!is_array($_SESSION['adminInfo']['UW'])){ $_SESSION['adminInfo']['UW']=array(); }
			$_SESSION['adminInfo']['UW'][$k]=str_replace("\r","",str_replace("\n","",nl2br($v)));
			}

			if (
    isset($_SESSION['adminInfo']['UW']) &&
    is_array($_SESSION['adminInfo']['UW']) &&
    isset($_SESSION['adminInfo']['UW']['idx']) &&
    $_SESSION['adminInfo']['UW']['idx'] != ''
) {
    $data = $tbl->getEmployeeInfo($_SESSION['adminInfo']['UW']['idx']);
    $mergedata = array_merge($data['data1'], $data['data2']);

    if (is_array($data['data3'])) {
        $mergedata = array_merge($mergedata, $data['data3']);
    }
    if (is_array($data['data4'])) {
        $mergedata = array_merge($mergedata, $data['data4']);
    }
    if (is_array($data['data5'])) {
        $mergedata = array_merge($mergedata, $data['data5']);
    }

    $vm->s = array_merge($mergedata, $_SESSION['adminInfo']['UW']);
} else {
    // UW가 배열이 아닐 수 있으니 방어 처리
    $vm->s = is_array($_SESSION['adminInfo']['UW']) ? $_SESSION['adminInfo']['UW'] : [];
    $vm->idx = isset($q['idx']) ? $q['idx'] : null;
}


	


		if($p['actionstep']=='save'){
			$last_idx = $tbl->saveEmployeeDataStep1($vm->s);
            header('Content-Type: text/html; charset=utf-8');
            echo "<script type='text/javascript'>alert('保存しました。');location.href='/resources/employeeview?idx=".$last_idx."';</script>";
            exit;
		}
		$this->layout()->setVariables(array('config'=>$config));
		$vm->setTemplate("resources/employee/write_2step");
		return $vm;
	}

	public function employeewrite3stepAction(){
		$this->loginCheck();
		$config=$this->getServiceLocator()->get('config');
		$tbl=$this->getServiceLocator()->get('ResourcesTable');

		$p=$this->params()->fromPost();
		$q=$this->params()->fromQuery();
		$r=$this->params()->fromRoute();
		$vm=new ViewModel();

		foreach($p as $k => $v){
			if(!is_array($_SESSION['adminInfo']['UW'])){ $_SESSION['adminInfo']['UW']=array(); }
			$_SESSION['adminInfo']['UW'][$k]=str_replace("\r","",str_replace("\n","",nl2br($v)));
		}

		$vm->master_position=$tbl->getPositionMaster();

		if($q['idx']!=''){
			$vmd=$tbl->getEmployeeInfo($q['idx']);
			$mergedata['depart_1']=substr($vmd['data1']['depart_code'],0,3);
			$mergedata['depart_2']=substr($vmd['data1']['depart_code'],3,3);
			$mergedata['depart_3']=substr($vmd['data1']['depart_code'],6,3);
			$mergedata['depart_4']=substr($vmd['data1']['depart_code'],-3,3);
			$mergedata['position']=$vmd['data1']['position_code'];
			// print_r($mergedata);
			$vm->s=array_merge($mergedata,$vmd);
			$vm->onlythis=true;

		}else{
			if($_SESSION['adminInfo']['UW']['idx']!=''){
				$data=$tbl->getEmployeeInfo($_SESSION['adminInfo']['UW']['idx']);
				$mergedata=array_merge($data['data1'],$data['data2']);
				if(is_array($data['data3'])){
					$mergedata=array_merge($mergedata,$data['data3']);
				}
				if(is_array($data['data4'])){
					$mergedata=array_merge($mergedata,$data['data4']);
				}
				if(is_array($data['data5'])){
					$mergedata=array_merge($mergedata,$data['data5']);
				}
				$mergedata['depart_1']=substr($mergedata['depart_code'],0,3);
				$mergedata['depart_2']=substr($mergedata['depart_code'],3,3);
				$mergedata['depart_3']=substr($mergedata['depart_code'],6,3);
				$mergedata['depart_4']=substr($mergedata['depart_code'],-3,3);
				$mergedata['position']=$mergedata['position_code'];
				$vm->s=array_merge($mergedata,$_SESSION['adminInfo']['UW']);
			}else{
				$vm->s=$_SESSION['adminInfo']['UW'];
			}

		}

//		print_r($vm->s);
		$this->layout()->setVariables(array('config'=>$config));
		$vm->setTemplate("resources/employee/write_3step");
		return $vm;
	}

	public function employeewrite4stepAction(){
		$this->loginCheck();
		$config=$this->getServiceLocator()->get('config');
		$tbl=$this->getServiceLocator()->get('ResourcesTable');

		$p=$this->params()->fromPost();
		$q=$this->params()->fromQuery();
		$r=$this->params()->fromRoute();
		$vm=new ViewModel();

		// echo "<pre>";print_r($p);echo "</pre>";exit;
		foreach($p as $k => $v){
			if(!is_array($_SESSION['adminInfo']['UW'])){ $_SESSION['adminInfo']['UW']=array(); }
			$_SESSION['adminInfo']['UW'][$k]=str_replace("\r","",str_replace("\n","",nl2br($v)));
		}
		if($p['depart_4']==''){
			$_SESSION['adminInfo']['UW']['depart_4']='';
			$p['depart_4']='';
		}
		if($p['depart_3']==''){
			$_SESSION['adminInfo']['UW']['depart_3']='';
			$p['depart_3']='';
		}
		if($p['depart_2']==''){
			$_SESSION['adminInfo']['UW']['depart_2']='';
			$p['depart_2']='';
		}
		if($p['group_owner']==''){
			$_SESSION['adminInfo']['UW']['group_owner']='';	
			$p['group_owner']='';
		}
		if($p['team_manager']==''){
			$_SESSION['adminInfo']['UW']['team_manager']='';	
			$p['team_manager']='';
		}

//		echo "<pre>";print_r($_SESSION['adminInfo']['UW']);echo "</pre>";exit;

		$vm->all_group_master=$tbl->getAllGroupMaster();

		if($q['idx']!=''){
			$data=$tbl->getEmployeeInfo($q['idx']);
			$mergedata=array_merge($data['data1'],$data['data2']);
			if(is_array($data['data3'])){
				$mergedata=array_merge($mergedata,$data['data3']);
			}
			if(is_array($data['data4'])){
				$mergedata=array_merge($mergedata,$data['data4']);
			}
			if(is_array($data['data5'])){
				$mergedata=array_merge($mergedata,$data['data5']);
			}
			$vm->s=$mergedata;
			$vm->onlythis=true;
		}else{
			if($_SESSION['adminInfo']['UW']['idx']!=''){
				$data=$tbl->getEmployeeInfo($_SESSION['adminInfo']['UW']['idx']);
				$mergedata=array_merge($data['data1'],$data['data2']);
				if(is_array($data['data3'])){
					$mergedata=array_merge($mergedata,$data['data3']);
				}
				if(is_array($data['data4'])){
					$mergedata=array_merge($mergedata,$data['data4']);
				}
				if(is_array($data['data5'])){
					$mergedata=array_merge($mergedata,$data['data5']);
				}

				$vm->s=array_merge($mergedata,$_SESSION['adminInfo']['UW']);
			}else{
				$vm->s=$_SESSION['adminInfo']['UW'];
			}
		}

		if($p['actionstep']=='save'){
			$tbl->saveEmployeeDataStep4($vm->s);
            header('Content-Type: text/html; charset=utf-8');
            echo "<script type='text/javascript'>alert('保存しました。');location.href='/resources/employeeview?idx=".$p['employee_idx']."';</script>";
            exit;
		}

//		print_r($vm->s);
		$this->layout()->setVariables(array('config'=>$config));
		$vm->setTemplate("resources/employee/write_4step");
		return $vm;
	}

	public function employeewrite5stepAction(){
		$this->loginCheck();
		$config=$this->getServiceLocator()->get('config');
		$tbl=$this->getServiceLocator()->get('ResourcesTable');

		$p=$this->params()->fromPost();
		$q=$this->params()->fromQuery();
		$r=$this->params()->fromRoute();
		$vm=new ViewModel();

//		echo "<pre>";print_r($p);echo "</pre>";exit;
		foreach($p as $k => $v){
			if(!is_array($v)){
				if(!is_array($_SESSION['adminInfo']['UW'])){ $_SESSION['adminInfo']['UW']=array(); }
				$_SESSION['adminInfo']['UW'][$k]=str_replace("\r","",str_replace("\n","",nl2br($v)));
			}
		}
		for($i=0;$i<5;$i++){
			if(!is_array($_SESSION['adminInfo']['UW'])){ $_SESSION['adminInfo']['UW']=array(); }
			$_SESSION['adminInfo']['UW']['mid_consent_id_'.($i+1)]=$p['mid_consent_id'][$i];
			$_SESSION['adminInfo']['UW']['mid_consent_group_'.($i+1)]=$p['mid_consent_group'][$i];
			$_SESSION['adminInfo']['UW']['mid_consent_name_'.($i+1)]=$p['mid_consent_name'][$i];
		}
		if($p['mid_consent_self']==''){
			if(!is_array($_SESSION['adminInfo']['UW'])){ $_SESSION['adminInfo']['UW']=array(); }
			$_SESSION['adminInfo']['UW']['mid_consent_self']='';
		}
		for($i=0;$i<5;$i++){
			if(!is_array($_SESSION['adminInfo']['UW'])){ $_SESSION['adminInfo']['UW']=array(); }
			$_SESSION['adminInfo']['UW']['last_consent_id_'.($i+1)]=$p['last_consent_id'][$i];
			$_SESSION['adminInfo']['UW']['last_consent_group_'.($i+1)]=$p['last_consent_group'][$i];
			$_SESSION['adminInfo']['UW']['last_consent_name_'.($i+1)]=$p['last_consent_name'][$i];
		}
		if($p['last_consent_self']==''){
			if(!is_array($_SESSION['adminInfo']['UW'])){ $_SESSION['adminInfo']['UW']=array(); }
			$_SESSION['adminInfo']['UW']['last_consent_self']='';
		}

//		echo "<pre>";print_r($_SESSION['adminInfo']['UW']);echo "</pre>";exit;

		$vm->all_live_project_master=$tbl->getAllLiveProjectMaster();

		if($q['idx']!=''){
			$data=$tbl->getEmployeeInfo($q['idx']);
			$mergedata=array_merge($data['data1'],$data['data2']);
			if(is_array($data['data3'])){
				$mergedata=array_merge($mergedata,$data['data3']);
			}
			if(is_array($data['data4'])){
				$mergedata=array_merge($mergedata,$data['data4']);
			}
			if(is_array($data['data5'])){
				$mergedata=array_merge($mergedata,$data['data5']);
			}
			if(is_array($data['project'])){
				$a['project']=$data['project'];
				$mergedata=array_merge($mergedata,$a);
			}
			$vm->s=$mergedata;
			$vm->onlythis=true;
		}else{
			if($_SESSION['adminInfo']['UW']['idx']!=''){
				$data=$tbl->getEmployeeInfo($_SESSION['adminInfo']['UW']['idx']);
				$mergedata=array_merge($data['data1'],$data['data2']);
				if(is_array($data['data3'])){
					$mergedata=array_merge($mergedata,$data['data3']);
				}
				if(is_array($data['data4'])){
					$mergedata=array_merge($mergedata,$data['data4']);
				}
				if(is_array($data['data5'])){
					$mergedata=array_merge($mergedata,$data['data5']);
				}
				if(is_array($data['project'])){
					$a['project']=$data['project'];
					$mergedata=array_merge($mergedata,$a);
				}
				$vm->s=array_merge($mergedata,$_SESSION['adminInfo']['UW']);
			}else{
				$vm->s=$_SESSION['adminInfo']['UW'];
			}
		}
//		print_r($vm->s);
		if($p['actionstep']=='save'){
			$tbl->saveEmployeeDataStep5($vm->s);
            header('Content-Type: text/html; charset=utf-8');
            echo "<script type='text/javascript'>alert('保存しました。');location.href='/resources/employeeview?idx=".$p['employee_idx']."';</script>";
            exit;
		}

		$this->layout()->setVariables(array('config'=>$config));
		$vm->setTemplate("resources/employee/write_5step");
		return $vm;
	}

	public function employeewriteendAction(){
		$this->loginCheck();
		$config=$this->getServiceLocator()->get('config');
		$tbl=$this->getServiceLocator()->get('ResourcesTable');

		$p=$this->params()->fromPost();
		$q=$this->params()->fromQuery();
		$r=$this->params()->fromRoute();
		$vm=new ViewModel();

//		echo "<pre>";print_r($p);echo "</pre>";exit;
		foreach($p as $k => $v){
			if(!is_array($v)){
				if(!is_array($_SESSION['adminInfo']['UW'])){ $_SESSION['adminInfo']['UW']=array(); }
				$_SESSION['adminInfo']['UW'][$k]=str_replace("\r","",str_replace("\n","",nl2br($v)));
			}
		}

		for($i=0;$i<5;$i++){
			if(!is_array($_SESSION['adminInfo']['UW'])){ $_SESSION['adminInfo']['UW']=array(); }
			$_SESSION['adminInfo']['UW']['project_no_'.($i+1)]=$p['project_no_'.($i+1)];
		}

		$vm->all_live_project_master=$tbl->getAllLiveProjectMaster();

		if($_SESSION['adminInfo']['UW']['idx']!=''){
			$data=$tbl->getEmployeeInfo($_SESSION['adminInfo']['UW']['idx']);
			$mergedata=array_merge($data['data1'],$data['data2']);
			if(is_array($data['data3'])){
				$mergedata=array_merge($mergedata,$data['data3']);
			}
			if(is_array($data['data4'])){
				$mergedata=array_merge($mergedata,$data['data4']);
			}
			if(is_array($data['data5'])){
				$mergedata=array_merge($mergedata,$data['data5']);
			}
			$vm->s=array_merge($mergedata,$_SESSION['adminInfo']['UW']);
		}else{
			$vm->s=$_SESSION['adminInfo']['UW'];
		}

//		print_r($vm->s);

		if($p['actionstep']=='save'){
			$ret=$tbl->saveEmployeeDataStep6($vm->s);
			if($ret['status_info']=='max_enddate'){
	            header('Content-Type: text/html; charset=utf-8');
	            echo "<script type='text/javascript'>alert('保存しました。\n指定した終了日が案件の終了日以降なので、\n指定終了日を案件終了日に変更しました。');location.href='/resources/employeeview?idx=".$p['employee_idx']."';</script>";
	            exit;

			}else{
	            header('Content-Type: text/html; charset=utf-8');
	            echo "<script type='text/javascript'>alert('保存しました。');location.href='/resources/employeeview?idx=".$p['employee_idx']."';</script>";
	            exit;

			}
		}


		$vm->master_position=$tbl->getPositionMaster();
		$vm->master_visa=$tbl->getVisaMaster();
		$vm->all_group_master=$tbl->getAllGroupMaster();

		$vm->departInfo=$tbl->getSelectedDepartInfo($vm->s['depart_1'],$vm->s['depart_2'],$vm->s['depart_3'],$vm->s['depart_4']);
		$this->layout()->setVariables(array('config'=>$config));
		$vm->setTemplate("resources/employee/write_end");
		return $vm;
	}

	public function employeewritefinalAction(){
		$this->loginCheck();
		$config=$this->getServiceLocator()->get('config');
		$tbl=$this->getServiceLocator()->get('ResourcesTable');

		$p=$this->params()->fromPost();
		$q=$this->params()->fromQuery();
		$r=$this->params()->fromRoute();
		$vm=new ViewModel();
		$s=$_SESSION['adminInfo']['UW'];
		if($s['employee_name_kanji_1']==''){
			$this->redirect()->toUrl("/resources/employee");
		}
		$res=$tbl->saveEmployeeData($s);
		if($res){
			if($s['face_file']!=''){
				@mkdir($_SERVER['DOCUMENT_ROOT'].'/member_face/');
				$ep=explode("/upload_preview/",$s['face_file']);
				if($ep[1]!=''){
					copy($_SERVER['DOCUMENT_ROOT']."/upload_preview/".$ep[1],$_SERVER['DOCUMENT_ROOT'].'/member_face/'.$res);
					unlink($_SERVER['DOCUMENT_ROOT']."/upload_preview/".$ep[1]);
				}
			}
//			print_r($s);
			$_SESSION['adminInfo']['UW']=null;
			unset($_SESSION['adminInfo']['UW']);
			$vm->idx=$res;
			$vm->setTemplate("resources/employee/write_saved");
		}else{
			$vm->setTemplate("resources/employee/write_failed");
		}
		return $vm;
	}



	public function employeeresidentAction(){
		$this->loginCheck();
		$config=$this->getServiceLocator()->get('config');
		$tbl=$this->getServiceLocator()->get('ResourcesTable');

		$p=$this->params()->fromPost();
		$q=$this->params()->fromQuery();
		$r=$this->params()->fromRoute();
		$vm=new ViewModel();
		if(!isset($_SESSION['adminInfo']['UW'])){
			$_SESSION['adminInfo']['UW']='';
		}
		foreach($p as $k => $v){
			if(!is_array($_SESSION['adminInfo']['UW'])){ $_SESSION['adminInfo']['UW']=array(); }
			$_SESSION['adminInfo']['UW'][$k]=str_replace("\r","",str_replace("\n","",nl2br($v)));
		}
			$data=$tbl->getEmployeeInfo($q['idx']);
			$vm->s=$data;

		$this->layout()->setVariables(array('config'=>$config));
		$vm->setTemplate("resources/employee/residentphoto");
		return $vm;
	}


	public function employeepassportAction(){
		$this->loginCheck();
		$config=$this->getServiceLocator()->get('config');
		$tbl=$this->getServiceLocator()->get('ResourcesTable');

		$p=$this->params()->fromPost();
		$q=$this->params()->fromQuery();
		$r=$this->params()->fromRoute();
		$vm=new ViewModel();
		if(!isset($_SESSION['adminInfo']['UW'])){
			$_SESSION['adminInfo']['UW']='';
		}
		foreach($p as $k => $v){
			if(!is_array($_SESSION['adminInfo']['UW'])){ $_SESSION['adminInfo']['UW']=array(); }
			$_SESSION['adminInfo']['UW'][$k]=str_replace("\r","",str_replace("\n","",nl2br($v)));
		}
			$data=$tbl->getEmployeeInfo($q['idx']);
			$vm->s=$data;

		$this->layout()->setVariables(array('config'=>$config));
		$vm->setTemplate("resources/employee/passportphoto");
		return $vm;
	}

	public function employeemynumberAction(){
		$this->loginCheck();
		$config=$this->getServiceLocator()->get('config');
		$tbl=$this->getServiceLocator()->get('ResourcesTable');

		$p=$this->params()->fromPost();
		$q=$this->params()->fromQuery();
		$r=$this->params()->fromRoute();
		$vm=new ViewModel();
		if(!isset($_SESSION['adminInfo']['UW'])){
			$_SESSION['adminInfo']['UW']='';
		}
		foreach($p as $k => $v){
			if(!is_array($_SESSION['adminInfo']['UW'])){ $_SESSION['adminInfo']['UW']=array(); }
			$_SESSION['adminInfo']['UW'][$k]=str_replace("\r","",str_replace("\n","",nl2br($v)));
		}
			$data=$tbl->getEmployeeInfo($q['idx']);
			$vm->s=$data;

		$this->layout()->setVariables(array('config'=>$config));
		$vm->setTemplate("resources/employee/mynumberphoto");
		return $vm;
	}

		public function mynumberAction(){
			$this->loginCheck();
			$config=$this->getServiceLocator()->get('config');
			$tbl=$this->getServiceLocator()->get('ResourcesTable');
			$param['config'] = $this->getConfig();
			$encryptionKey = $param['config']['encryptionKey'];

			$p=$this->params()->fromPost();
			$q=$this->params()->fromQuery();
			$r=$this->params()->fromRoute();
			$vm=new ViewModel();
			$vm->encryptionKey =$encryptionKey;
	
			$_SESSION['adminInfo']['UW']=null;
			unset($_SESSION['adminInfo']['UW']);
	
			$vm->employeelist=$tbl->getEmployeeList($q);
			$vm->employeelist->setCurrentPageNumber((int) $this->params()->fromQuery('page', 1));
			$vm->employeelist->setItemCountPerPage(1000);
			$vm->allgroupmaster=$tbl->getAllGroupMaster();
			$this->layout()->setVariables(array('config'=>$config));
			$vm->setTemplate("resources/employee/mynumber");
			$vm->work_status=strip_tags(stripslashes($q['work_status']));
			return $vm;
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