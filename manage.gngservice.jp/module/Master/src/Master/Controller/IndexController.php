<?php
namespace Master\Controller;

use Zend\Mvc\Controller\AbstractActionController;
use Zend\View\Model\ViewModel;
use Master\Model\MasterTable;


use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;

use Zend\Paginator\Paginator;
use Zend\Paginator\Adapter\ArrayAdapter;
class IndexController extends AbstractActionController
{

    public function indexAction(){
		$this->redirect()->toUrl("/master/position");
    }




    public function insurancerateAction(){
        $vm=new ViewModel();
        $p=$this->params()->fromPost();
        $q=$this->params()->fromQuery();
        $config=\Custom\Session\UserFunc::getConfig();


        $tbl=$this->getServiceLocator()->get('MasterTable');
        $restbl=$this->getServiceLocator()->get('ResourcesTable');


        if($q['location']==''){
            $q['location']="01";
        }
        $vm->location=$q['location'];
        $remuneration_config=$tbl->getRemunerationConfig($q);
        $vm->remuneration_config=$remuneration_config;


        $vm->data=$tbl->getInsurancerateList($q);
        $param['allload']='yes';
        $param['work_status']='0';
        $vm->employeelist = $restbl->getEmployeeList($param);
        $vm->settemplate('master/insurancerate/list.phtml');
        return $vm;
    }
    public function insurancerateeditAction(){
        $vm=new ViewModel();
        $p=$this->params()->fromPost();
        $q=$this->params()->fromQuery();
        $tbl=$this->getServiceLocator()->get('MasterTable');
        $restbl=$this->getServiceLocator()->get('ResourcesTable');

        $vm->yeardata=$tbl->getInsurancerateList($q);
        if($p['level_1']!=''){
            $res=$tbl->setInsurancerateInfo($p);
            header('Content-Type: text/html; charset=utf-8');
            if($res==true){
                echo "<script type='text/javascript'>alert('処理しました。');location.href='/salarymaster/insurancerate';</script>";
            }else {
                echo "<script type='text/javascript'>alert('エラーが発生しました。\\n記述支援部に問い合わせください。');location.href='/salarymaster/insurancerate';</script>";
            }
            exit;
        }
        $vm->location = $this->params()->fromQuery("location");
        $data=$tbl->getInsurancerateInfo($q);
        
        $param['allload']='yes';
        $param['work_status']='0';
        $vm->employeelist = $restbl->getEmployeeList($param);
        $vm->settemplate('master/insurancerate/edit.phtml');
        return $vm;
    }




    public function remunerationAction(){
        $vm=new ViewModel();
        $p=$this->params()->fromPost();
        $q=$this->params()->fromQuery();
        $config=\Custom\Session\UserFunc::getConfig();


        $tbl=$this->getServiceLocator()->get('MasterTable');
        $restbl=$this->getServiceLocator()->get('ResourcesTable');


        if($q['dates']==''){
            $q['dates']=date("Y");
        }
        $vm->dates=$q['dates'];
        $remuneration_config=$tbl->getRemunerationConfig($q);
        $vm->remuneration_config=$remuneration_config;

        if($p['checkedval']){


            $template = $_SERVER['DOCUMENT_ROOT'].'/include/remunerationrequest.xlsx';

            $reader = \PhpOffice\PhpSpreadsheet\IOFactory::createReader('Xlsx');
            $reader->setIncludeCharts(true);
            $spreadsheet = $reader->load($template);




            $worksheet = $spreadsheet->getActiveSheet();

            $ic['P6'] = mb_substr($remuneration_config['symbol'],0,1,'UTF-8');
            $ic['S6'] = mb_substr($remuneration_config['symbol'],1,1,'UTF-8');
            $ic['Y6'] = mb_substr($remuneration_config['symbol'],-3,1,'UTF-8');
            $ic['AB6'] = mb_substr($remuneration_config['symbol'],-2,1,'UTF-8');
            $ic['AE6'] = mb_substr($remuneration_config['symbol'],-1,1,'UTF-8');
            $ic['M15'] = "105";
            $ic['T15'] = "0014";
            $ic['J18'] = "東京部港区芝2-22-15 STKビル1F";
            $ic['J26'] = "株式会社ジエンジサービス";
            $ic['J36'] = "宋齊鎬";
            $ic['M44'] = "03";
            $ic['V44'] = "6435";
            $ic['AH44'] = "0349";



            if(!is_dir($_SERVER['DOCUMENT_ROOT'].'/../data/')){
                mkdir($_SERVER['DOCUMENT_ROOT'].'/../data/');
            }
            if(!is_dir($_SERVER['DOCUMENT_ROOT'].'/../data/remuneration_temp/')){
                mkdir($_SERVER['DOCUMENT_ROOT'].'/../data/remuneration_temp/');
            }


            $path = $_SERVER['DOCUMENT_ROOT'].'/include/remuneration_lt1.png';
            (new Drawing())
                ->setPath($path) // 画像のパス
                ->setCoordinates('B6') // ここで指定したセル番地が画像の一番左上になる
                ->setOffsetX(5)
                ->setWidth(100) // 画像の幅を何pxで出力するか
                ->setHeight(326) // 画像の高さを何pxで出力するか
                ->setResizeProportional(true) // アスペクト比を維持するならfalse
                ->setWorksheet($worksheet); // どのExcelシートに画像を出力するか
            $path = $_SERVER['DOCUMENT_ROOT'].'/include/remuneration_lt2.png';
            (new Drawing())
                ->setPath($path) // 画像のパス
                ->setCoordinates('B50') // ここで指定したセル番地が画像の一番左上になる
                ->setOffsetX(5)
                ->setWidth(100) // 画像の幅を何pxで出力するか
                ->setHeight(130) // 画像の高さを何pxで出力するか
                ->setResizeProportional(true) // アスペクト比を維持するならfalse
                ->setWorksheet($worksheet); // どのExcelシートに画像を出力するか
            $path = $_SERVER['DOCUMENT_ROOT'].'/include/remuneration_lt3.png';
            (new Drawing())
                ->setPath($path) // 画像のパス
                ->setCoordinates('B64') // ここで指定したセル番地が画像の一番左上になる
                ->setOffsetX(3)
                ->setWidth(100) // 画像の幅を何pxで出力するか
                ->setHeight(238) // 画像の高さを何pxで出力するか
                ->setResizeProportional(true) // アスペクト比を維持するならfalse
                ->setWorksheet($worksheet); // どのExcelシートに画像を出力するか
            $path = $_SERVER['DOCUMENT_ROOT'].'/include/remuneration_lt4.png';
            (new Drawing())
                ->setPath($path) // 画像のパス
                ->setCoordinates('B95') // ここで指定したセル番地が画像の一番左上になる
                ->setOffsetX(3)
                ->setWidth(100) // 画像の幅を何pxで出力するか
                ->setHeight(238) // 画像の高さを何pxで出力するか
                ->setResizeProportional(true) // アスペクト比を維持するならfalse
                ->setWorksheet($worksheet); // どのExcelシートに画像を出力するか
            $path = $_SERVER['DOCUMENT_ROOT'].'/include/remuneration_lt5.png';
            (new Drawing())
                ->setPath($path) // 画像のパス
                ->setCoordinates('B126') // ここで指定したセル番地が画像の一番左上になる
                ->setOffsetX(3)
                ->setWidth(100) // 画像の幅を何pxで出力するか
                ->setHeight(238) // 画像の高さを何pxで出力するか
                ->setResizeProportional(true) // アスペクト比を維持するならfalse
                ->setWorksheet($worksheet); // どのExcelシートに画像を出力するか
            $path = $_SERVER['DOCUMENT_ROOT'].'/include/remuneration_lt6.png';
            (new Drawing())
                ->setPath($path) // 画像のパス
                ->setCoordinates('B157') // ここで指定したセル番地が画像の一番左上になる
                ->setOffsetX(3)
                ->setWidth(100) // 画像の幅を何pxで出力するか
                ->setHeight(238) // 画像の高さを何pxで出力するか
                ->setResizeProportional(true) // アスペクト比を維持するならfalse
                ->setWorksheet($worksheet); // どのExcelシートに画像を出力するか
            $path = $_SERVER['DOCUMENT_ROOT'].'/include/remuneration_lt7.png';
            (new Drawing())
                ->setPath($path) // 画像のパス
                ->setCoordinates('B188') // ここで指定したセル番地が画像の一番左上になる
                ->setOffsetX(3)
                ->setWidth(100) // 画像の幅を何pxで出力するか
                ->setHeight(238) // 画像の高さを何pxで出力するか
                ->setResizeProportional(true) // アスペクト比を維持するならfalse
                ->setWorksheet($worksheet); // どのExcelシートに画像を出力するか
            $path = $_SERVER['DOCUMENT_ROOT'].'/include/remuneration_lr1.png';
            (new Drawing())
                ->setPath($path) // 画像のパス
                ->setCoordinates('CH5') // ここで指定したセル番地が画像の一番左上になる
                ->setWidth(205) // 画像の幅を何pxで出力するか
                ->setHeight(250) // 画像の高さを何pxで出力するか
                ->setResizeProportional(true) // アスペクト比を維持するならfalse
                ->setWorksheet($worksheet); // どのExcelシートに画像を出力するか


            $rownums[1]['no']='C64';
            $rownums[1]['name']='R64';
            $rownums[1]['birthday']='AV64';
            $rownums[1]['change_year']='BU64';
            $rownums[1]['change_month']='CB64';

            $rownums[2]['no']='C95';
            $rownums[2]['name']='R95';
            $rownums[2]['birthday']='AV95';
            $rownums[2]['change_year']='BU95';
            $rownums[2]['change_month']='CB95';

            $rownums[3]['no']='C126';
            $rownums[3]['name']='R126';
            $rownums[3]['birthday']='AV126';
            $rownums[3]['change_year']='BU126';
            $rownums[3]['change_month']='CB126';

            $rownums[4]['no']='C157';
            $rownums[4]['name']='R157';
            $rownums[4]['birthday']='AV157';
            $rownums[4]['change_year']='BU157';
            $rownums[4]['change_month']='CB157';

            $rownums[5]['no']='C188';
            $rownums[5]['name']='R188';
            $rownums[5]['birthday']='AV188';
            $rownums[5]['change_year']='BU188';
            $rownums[5]['change_month']='CB188';

            // $rownums[1]['no']='F70';
            // $rownums[1]['no']='U70';
            // $rownums[1]['no']='AH70';
            // $rownums[1]['no']='AO70';

            $srn = '7';
            $ri=1;
            $fileno=1;


            $wareki=array("明治"=>"1","大正"=>"3","昭和"=>"5","平成"=>"7","令和"=>"9");
            $savedate=date("YmdHis");
            // echo "<pre>";
            foreach($p['checkedval'] as $emp){
                $qa['dates']=$q['dates'];
                $qa['employee_idx']=$emp;
                $d=$tbl->getRemunerationInfo($qa);
                // print_r($d);

                $dtrow = (array) json_decode(file_get_contents($config['api-server']['wareki']."?date=".date("Y-m-d",strtotime($d['birthday']))));
                $dt = (array) $dtrow['result'];

                $nentemps = explode("年",$dt['YMD']);
                $nentemp = explode($dt['K'],$nentemps[0]);
                $nen = substr("0".$nentemp[1],-2,2);

                $getsutemp = explode("月",$nentemps[1]);
                $getsu = substr("0".$getsutemp[0],-2,2);

                $nichitemp = explode("日",$getsutemp[1]);
                $nichi = substr("0".$nichitemp[0],-2,2);
                $birthday = $wareki[$dt['K']]."-".$nen.$getsu.$nichi;

                // print_r($dt);
                // // C64
                // $ic['C64'] = "0349";


                $ic[$rownums[$ri]['no']] = $d['insured_number'];
                $ic[$rownums[$ri]['name']] = $d['employee_name_kanji_1']."　".$d['employee_name_kanji_2'];
                $ic[$rownums[$ri]['birthday']] = $birthday;
                // $ic['B'.($srn+$ri)] = $d['employee_name_kanji_1']." ".$d['employee_name_kanji_2'];
                // $ic['C'.($srn+$ri)] = $d['grade_id'].$d['class_id'];
                // $ic['D'.($srn+$ri)] = $d['rank_id'];

                $ri++;

                if($ri==6){
                    foreach ($ic as $cell => $content) {
                        $worksheet->getCell($cell)->setValue($content);
                    }
                    $writer = new Xlsx($spreadsheet);
                    $filename = $savedate."_".$_SESSION['userInfo']['user_email']."_".$fileno.".xlsx";
                    $writer->save($_SERVER['DOCUMENT_ROOT'].'/../data/remuneration_temp/'.$filename);

                    for($xi=1;$xi<=5;$xi++){
                        foreach($rownums[$xi] as $k => $v){
                            unset($ic[$v]);
                            $worksheet->getCell($v)->setValue("");
                        }
                    }

                    $ri=1;
                    $fileno++;
                }

            }
            foreach ($ic as $cell => $content) {
                $worksheet->getCell($cell)->setValue($content);
            }
            $writer = new Xlsx($spreadsheet);
            $filename = $savedate."_".$_SESSION['userInfo']['user_email']."_".$fileno.".xlsx";
            $writer->save($_SERVER['DOCUMENT_ROOT'].'/../data/remuneration_temp/'.$filename);

            if($fileno==1){
                $download_name = "【".$savedate."】改定申請書(No.".$fileno.").xlsx";
                $file_size = filesize($_SERVER['DOCUMENT_ROOT'].'/../data/remuneration_temp/'.$filename);
                header("Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet");
                header("Content-Length: ".$file_size);
                header("Content-Disposition: attachment; filename=".$download_name);
                readfile($_SERVER['DOCUMENT_ROOT'].'/../data/remuneration_temp/'.$filename);
            }else{

                $download_name = "【".$savedate."】改定申請書.zip";

                $zip = new \ZipArchive();
                if(!is_dir($_SERVER['DOCUMENT_ROOT'].'/../data/remuneration_temp/')){
                    mkdir($_SERVER['DOCUMENT_ROOT'].'/../data/remuneration_temp/');
                }
                $zip->open($_SERVER['DOCUMENT_ROOT'].'/../data/remuneration_temp/'.$download_name, \ZipArchive::CREATE);
                $findfile = scandir($_SERVER['DOCUMENT_ROOT'].'/../data/remuneration_temp');
                // print_r($findfile);
                foreach($findfile as $f){
                    if(strstr($f,$savedate."_".$_SESSION['userInfo']['user_email']."_")){
                        $exp=explode($savedate."_".$_SESSION['userInfo']['user_email']."_",$f);
                        // echo $f."<br/>";
                        $zip->addFile($_SERVER['DOCUMENT_ROOT'].'/../data/remuneration_temp/'.$f,"【".$savedate."】改定申請書_".$exp[1]);
                    }
                }
                // exit;
                $zip->close();

                $file_size = filesize($_SERVER['DOCUMENT_ROOT'].'/../data/remuneration_temp/'.$download_name);
                header("Content-Type: application/stream");
                header("Content-Length: ".$file_size);
                header("Content-Disposition: attachment; filename=".$download_name);
                readfile($_SERVER['DOCUMENT_ROOT'].'/../data/remuneration_temp/'.$download_name);


            }

            exit;

        }

        $vm->data=$tbl->getRemunerationList($q);
        $param['allload']='yes';
        $param['work_status']='0';
        $vm->employeelist = $restbl->getEmployeeList($param);

        

        $currentPage = (int) $q['page'] ?? 1;
        // Paginator 생성
        $paginatorAdapter = new ArrayAdapter($vm->employeelist);
        $vm->remunerationList = new Paginator($paginatorAdapter);
        
        $vm->remunerationList->setCurrentPageNumber((int) $this->params()->fromQuery('page', 1));
        $vm->remunerationList->setItemCountPerPage(10);
        $vm->employeelist = $vm->remunerationList->getCurrentItems();
    
        $currentPage = $vm->remunerationList->getCurrentPageNumber(); 
        $itemsPerPage = $vm->remunerationList->getItemCountPerPage();
        $startCurrentNum = (($currentPage - 1) * $itemsPerPage) + 1;
        $totalFamilyNum = $vm->remunerationList->getTotalItemCount();
        
        $vm->currentPage = $currentPage;
        $vm->itemsPerPage = $itemsPerPage;
        $vm->startCurrentNum = $startCurrentNum;
        $vm->totalFamilyNum = $totalFamilyNum;



        $vm->settemplate('master/remuneration/list.phtml');
        return $vm;
    }

    public function remunerationeditAction(){
        $vm=new ViewModel();
        $p=$this->params()->fromPost();
        $q=$this->params()->fromQuery();
        $tbl=$this->getServiceLocator()->get('MasterTable');
        $vm->routeId=$q['employee_idx'];

        $restbl=$this->getServiceLocator()->get('ResourcesTable');
        $vm->dataRecord=$tbl->getRemunerationRecord($q);
        if($p['employee_idx']!=''){
            if($p['health_amount_nursing'] == null){
                $p['health_amount_nursing']=0;
            }

            $res=$tbl->setRemunerationInfo($p);
            header('Content-Type: text/html; charset=utf-8');
            if($res==true){
                echo "<script type='text/javascript'>alert('処理しました。');location.href='/salarymaster/remuneration';</script>";
            }else {
                echo "<script type='text/javascript'>alert('エラーが発生しました。\\n記述支援部に問い合わせください。');location.href='/salarymaster/remuneration';</script>";
            }
            exit;
        }
        $vm->dates = $this->params()->fromQuery("dates");
        $vm->data=$tbl->getRemunerationInfo($q);
        $vm->employee_info=$restbl->getEmployeeInfo($q['employee_idx']);


        $param['allload']='yes';
        $param['work_status']='0';
        $vm->employeelist = $restbl->getEmployeeList($param);

        $vm->settemplate('master/remuneration/edit.phtml');
        return $vm;
    }

    public function searchRankAction(){
        // 1. 출력 버퍼 청소
        ob_clean(); 

        // 2. JSON 응답 헤더 설정
        header('Content-Type: application/json; charset=utf-8');

        // 3. POST 데이터 가져오기
        $p = $this->params()->fromPost();
        // 4. 서비스 호출
        $tbl=$this->getServiceLocator()->get('MasterTable');
        $vm = new \stdClass(); // 빈 객체 생성하여 Warning 방지

        $vm->searchId = $tbl->searchrankId($p);
        // 5. JSON 출력
        echo json_encode($vm->searchId);
        exit; // 스크립트 종료
    }


    public function taxAction(){
        $vm=new ViewModel();
        $p=$this->params()->fromPost();
        $q=$this->params()->fromQuery();
        if ($q['dates'] == '') {
            $currentMonth = date("n");
            if ($currentMonth < 4) {
                $q['dates'] = date("Y") - 1;
            } else {
                $q['dates'] = date("Y");
            }
        }
        
        $vm->dates=$q['dates'];

        $tbl=$this->getServiceLocator()->get('MasterTable');
        $vm->data=$tbl->getTaxListFirst($q);
        $restbl=$this->getServiceLocator()->get('ResourcesTable');
        $param['allload']='yes';
        $param['work_status']='0';
        $vm->employeelist = $restbl->getEmployeeList($param);

        

        $currentPage = (int) $q['page'] ?? 1;
        $paginatorAdapter = new ArrayAdapter($vm->employeelist);
        $vm->taxList = new Paginator($paginatorAdapter);
        
        $vm->taxList->setCurrentPageNumber((int) $this->params()->fromQuery('page', 1));
        $vm->taxList->setItemCountPerPage(10);
        $vm->employeelist = $vm->taxList->getCurrentItems();
    
        $currentPage = $vm->taxList->getCurrentPageNumber(); 
        $itemsPerPage = $vm->taxList->getItemCountPerPage();
        $startCurrentNum = (($currentPage - 1) * $itemsPerPage) + 1;
        $totalFamilyNum = $vm->taxList->getTotalItemCount();
        
        $vm->currentPage = $currentPage;
        $vm->itemsPerPage = $itemsPerPage;
        $vm->startCurrentNum = $startCurrentNum;
        $vm->totalFamilyNum = $totalFamilyNum;


        $vm->settemplate('master/tax/list.phtml');
        return $vm;
    }
    public function taxeditAction(){
        $vm=new ViewModel();
        $p=$this->params()->fromPost();
        $q=$this->params()->fromQuery();
        $vm->employee_idx = $q['employee_idx'];
        $tbl=$this->getServiceLocator()->get('MasterTable');
        $restbl=$this->getServiceLocator()->get('ResourcesTable');
        $vm->yeardata=$tbl->getTaxList($q);
        if($p['employee_idx']!=''){
            $res=$tbl->setTaxInfo($p);
            header('Content-Type: text/html; charset=utf-8');
            if($res==true){
                echo "<script type='text/javascript'>alert('処理しました。');location.href='/salarymaster/tax';</script>";
            }else {
                echo "<script type='text/javascript'>alert('エラーが発生しました。\\n記述支援部に問い合わせください。');location.href='/salarymaster/tax';</script>";
            }
            exit;
        }
        // print_r($vm);exit;
        $vm->dates = $this->params()->fromQuery("dates");
        $vm->data=$tbl->getTaxInfo($q);
        $param['allload']='yes';
        $param['work_status']='0';
        $vm->employeelist = $restbl->getEmployeeList($param);
        $vm->settemplate('master/tax/edit.phtml');
        return $vm;
    }
    public function taxfixAction(){
        $q=$this->params()->fromQuery();
        $tbl=$this->getServiceLocator()->get('MasterTable');
        $restbl=$this->getServiceLocator()->get('ResourcesTable');

        $res=$tbl->setTaxStatus($q);
        header('Content-Type: text/html; charset=utf-8');
        if($res==true){
            echo "<script type='text/javascript'>alert('処理しました。');location.href='/salarymaster/tax?dates=".$q['year']."';</script>";
        }else {
            echo "<script type='text/javascript'>alert('エラーが発生しました。\\n記述支援部に問い合わせください。');location.href='/salarymaster/tax?dates=".$q['year']."';</script>";
        }
        exit;

    }



    public function paymentmanagerAction(){
        $vm=new ViewModel();
        $p=$this->params()->fromPost();
        $q=$this->params()->fromQuery();
        $tbl=$this->getServiceLocator()->get('MasterTable');
        $vm->data=$tbl->getPaymentmanagerList($q);
        $restbl=$this->getServiceLocator()->get('ResourcesTable');
        $vm->employeelist = $restbl->getEmployeeList($param);
        $vm->settemplate('master/paymentmanager/list.phtml');
        return $vm;
    }

    public function paymentmanagereditAction(){
        $vm=new ViewModel();
        $p=$this->params()->fromPost();
        $q=$this->params()->fromQuery();
        $tbl=$this->getServiceLocator()->get('MasterTable');
        $restbl=$this->getServiceLocator()->get('ResourcesTable');
        if($p['first_manager_employee_idx']!=''){
            $res=$tbl->setPaymentmanagerInfo($p);
            header('Content-Type: text/html; charset=utf-8');
            if($res==true){
                echo "<script type='text/javascript'>alert('処理しました。');location.href='/master/paymentmanager';</script>";
            }else {
                echo "<script type='text/javascript'>alert('エラーが発生しました。\\n記述支援部に問い合わせください。');location.href='/master/paymentmanager';</script>";

            }
            exit;
        }
        $vm->data=$tbl->getPaymentmanagerInfo($q);
        $vm->newSeq = $tbl->getNewPaymentmanagerSeq();
        $param['allload']='yes';
        $param['work_status']='0';
        $vm->employeelist = $restbl->getEmployeeList($param);
        $vm->aleadypaymentmanagerlist = $tbl->getPaymentmanagerList();
        $vm->settemplate('master/paymentmanager/edit.phtml');
        return $vm;
    }




    public function positionAction(){
        $vm=new ViewModel();
        $p=$this->params()->fromPost();
        $q=$this->params()->fromQuery();
        $tbl=$this->getServiceLocator()->get('MasterTable');
        $vm->data=$tbl->getPositionList($q);
        $vm->settemplate('master/position/list.phtml');
        return $vm;
    }

    public function positioneditAction(){
        $vm=new ViewModel();
        $p=$this->params()->fromPost();
        $q=$this->params()->fromQuery();
        $tbl=$this->getServiceLocator()->get('MasterTable');
        if($p['position_code']!=''){
            $res=$tbl->setPositionInfo($p);
            header('Content-Type: text/html; charset=utf-8');
            if($res=='ok'){
                echo "<script type='text/javascript'>alert('処理しました。');location.href='/master/position';</script>";
            }else if($res=='nocode'){
                echo "<script type='text/javascript'>alert('修正するデータがありません。リストからクリックして修正してください。');location.href='/master/position';</script>";
            }else if($res=='existscode'){
                echo "<script type='text/javascript'>alert('すでに登録されているコードです。ほかのコードを入力してください。');history.go(-1);</script>";
            }else if($res=='existsmember'){
                echo "<script type='text/javascript'>alert('登録されている社員がいます。社員の職位を変更した後削除してください。');history.go(-1);</script>";
            }
            exit;
        }
        $vm->data=$tbl->getPositionInfo($q);
        $vm->settemplate('master/position/edit.phtml');
        return $vm;
    }





    public function skillAction(){
        $vm=new ViewModel();
        $p=$this->params()->fromPost();
        $q=$this->params()->fromQuery();
        $tbl=$this->getServiceLocator()->get('MasterTable');
        $vm->data=$tbl->getSkillList($q);
        $vm->skill_type=$q['skill_type'];
        $vm->settemplate('master/skill/list.phtml');
        return $vm;
    }

    public function skilleditAction(){
        $vm=new ViewModel();
        $p=$this->params()->fromPost();
        $q=$this->params()->fromQuery();
        $tbl=$this->getServiceLocator()->get('MasterTable');
        if($p['skill_code']!=''){
            $res=$tbl->setSkillInfo($p);
            header('Content-Type: text/html; charset=utf-8');
            if($res=='ok'){
                echo "<script type='text/javascript'>alert('処理しました。');location.href='/master/skill?skill_type=".$q['skill_type']."';</script>";
            }else if($res=='nocode'){
                echo "<script type='text/javascript'>alert('修正するデータがありません。リストからクリックして修正してください。');location.href='/master/skill?skill_type=".$q['skill_type']."';</script>";
            }else if($res=='existscode'){
                echo "<script type='text/javascript'>alert('すでに登録されているコードです。ほかのコードを入力してください。');history.go(-1);</script>";
            }else if($res=='existsname'){
                echo "<script type='text/javascript'>alert('すでに登録されている名前です。ほかの名前を入力してください。');history.go(-1);</script>";
            }else if($res=='existsmember'){
                echo "<script type='text/javascript'>alert('登録されているプロジェクトがいます。プロジェクトから外した後削除してください。');history.go(-1);</script>";
            }
            exit;
        }
        $vm->newkilltype=$tbl->getNewSkillType();
        $vm->data=$tbl->getSkillInfo($q);
        $vm->skill_type=$q['skill_type'];
        $vm->settemplate('master/skill/edit.phtml');
        return $vm;
    }




    public function holidaytypeAction(){
        $vm=new ViewModel();
        $p=$this->params()->fromPost();
        $q=$this->params()->fromQuery();
        $tbl=$this->getServiceLocator()->get('MasterTable');
        $vm->data=$tbl->getHolidaytypeList($q);
        $vm->holiday_type=$q['holiday_type'];
        $vm->show_member=$q['show_member'];
        $vm->settemplate('master/holidaytype/list.phtml');
        return $vm;
    }

    public function holidaytypeeditAction(){
        $vm=new ViewModel();
        $p=$this->params()->fromPost();
        $q=$this->params()->fromQuery();
        $tbl=$this->getServiceLocator()->get('MasterTable');
        if($p['holiday_code']!=''){
            $res=$tbl->setHolidaytypeInfo($p);
            header('Content-Type: text/html; charset=utf-8');
            if($res=='ok'){
                echo "<script type='text/javascript'>alert('処理しました。');location.href='/master/holidaytype?holiday_type=".$q['holiday_type']."';</script>";
            }else if($res=='nocode'){
                echo "<script type='text/javascript'>alert('修正するデータがありません。リストからクリックして修正してください。');location.href='/master/holidaytype?holiday_type=".$q['holiday_type']."';</script>";
            }else if($res=='existscode'){
                echo "<script type='text/javascript'>alert('すでに登録されているコードです。ほかのコードを入力してください。');history.go(-1);</script>";
            }else if($res=='existsname'){
                echo "<script type='text/javascript'>alert('すでに登録されている名前です。ほかの名前を入力してください。');history.go(-1);</script>";
            }else if($res=='existsmember'){
                echo "<script type='text/javascript'>alert('使っている社員がいます。DBから外した後削除してください。');history.go(-1);</script>";
            }
            exit;
        }
        $vm->data=$tbl->getHolidaytypeInfo($q);
        $vm->holiday_type=$q['holiday_type'];
        $vm->show_member=$q['show_member'];
        $vm->settemplate('master/holidaytype/edit.phtml');
        return $vm;
    }








    public function holidaysAction(){
        $vm=new ViewModel();
        $p=$this->params()->fromPost();
        $q=$this->params()->fromQuery();
        $tbl=$this->getServiceLocator()->get('MasterTable');
        $vm->years=$tbl->getHolidaysYears();
        if($q['holiday_year']==''){
            $q['holiday_year']=date("Y");
        }
        $vm->holiday_year=$q['holiday_year'];
        $vm->data=$tbl->getHolidaysList($q);
        $vm->settemplate('master/holidays/list.phtml');
        return $vm;
    }

    public function holidayseditAction(){
        $vm=new ViewModel();
        $p=$this->params()->fromPost();
        $q=$this->params()->fromQuery();
        $tbl=$this->getServiceLocator()->get('MasterTable');
        if($p['holiday_date']!=''){
            $res=$tbl->setholidaysInfo($p);
            header('Content-Type: text/html; charset=utf-8');
            if($res=='ok'){
                echo "<script type='text/javascript'>alert('処理しました。');location.href='/master/holidays?holiday_type=".$q['holiday_type']."';</script>";
            }else if($res=='nocode'){
                echo "<script type='text/javascript'>alert('修正するデータがありません。リストからクリックして修正してください。');location.href='/master/holidays?holiday_type=".$q['holiday_type']."';</script>";
            }else if($res=='existscode'){
                echo "<script type='text/javascript'>alert('すでに登録されている月日です。ほかの月日を入力してください。');history.go(-1);</script>";
            }else if($res=='existsname'){
                echo "<script type='text/javascript'>alert('すでに登録されている名前です。ほかの名前を入力してください。');history.go(-1);</script>";
            }
            exit;
        }
        $vm->data=$tbl->getholidaysInfo($q);
        $vm->holiday_type=$q['holiday_type'];
        $vm->show_member=$q['show_member'];
        $vm->settemplate('master/holidays/edit.phtml');
        return $vm;
    }









    public function visaAction(){
        $vm=new ViewModel();
        $p=$this->params()->fromPost();
        $q=$this->params()->fromQuery();
        $tbl=$this->getServiceLocator()->get('MasterTable');
        $vm->visa_code=$q['visa_code'];
        $vm->data=$tbl->getVisaList($q);
        $vm->settemplate('master/visa/list.phtml');
        return $vm;
    }

    public function visaeditAction(){
        $vm=new ViewModel();
        $p=$this->params()->fromPost();
        $q=$this->params()->fromQuery();
        $tbl=$this->getServiceLocator()->get('MasterTable');
        if($p['visa_code']!=''){
            $res=$tbl->setVisaInfo($p);
            header('Content-Type: text/html; charset=utf-8');
            if($res=='ok'){
                echo "<script type='text/javascript'>alert('処理しました。');location.href='/master/visa?visa_code=".$q['visa_code']."';</script>";
            }else if($res=='nocode'){
                echo "<script type='text/javascript'>alert('修正するデータがありません。リストからクリックして修正してください。');location.href='/master/visa?visa_code=".$q['visa_code']."';</script>";
            }else if($res=='existscode'){
                echo "<script type='text/javascript'>alert('すでに登録されている月日です。ほかの月日を入力してください。');history.go(-1);</script>";
            }else if($res=='existsname'){
                echo "<script type='text/javascript'>alert('すでに登録されている名前です。ほかの名前を入力してください。');history.go(-1);</script>";
            }
            exit;
        }
        $vm->data=$tbl->getVisaInfo($q);
        $vm->visa_code=$q['visa_code'];
        $vm->show_member=$q['show_member'];
        $vm->settemplate('master/visa/edit.phtml');
        return $vm;
    }
    
    public function familyinfoAction()
{
    $vm = new ViewModel();
    
    $p = $this->params()->fromPost();
    $q = $this->params()->fromQuery();
    
    $serviceManager = $this->getServiceLocator();
    $tbl = $serviceManager->get('MasterTable');
    $restbl = $serviceManager->get('ResourcesTable');
    
    // 가족 목록 데이터 가져오기
    $familyData = $tbl->getFamilyList();
    $vm->familyData = $familyData;

    // 기본 연도와 월 설정
    $currentYear = date("Y");
    $currentMonth = date("m");
    $vm->dates = $q['dates'] ?? $currentYear;
    $vm->month = $q['month'] ?? $currentMonth;
    
    $param['allload']='yes';
    $param['work_status']='0';
    $vm->employeelist = $restbl->getEmployeeList($param);
    // 페이지 번호 가져오기 (기본값: 1)
    $currentPage = (int) $q['page'] ?? 1;
    // Paginator 생성
    $paginatorAdapter = new ArrayAdapter($vm->employeelist);

    $vm->family_list = new Paginator($paginatorAdapter);
    
    $vm->family_list->setCurrentPageNumber((int) $this->params()->fromQuery('page', 1));
    $vm->family_list->setItemCountPerPage(10);
    $vm->employeelist = $vm->family_list->getCurrentItems();

    $currentPage = $vm->family_list->getCurrentPageNumber(); 
    $itemsPerPage = $vm->family_list->getItemCountPerPage();
    $startCurrentNum = (($currentPage - 1) * $itemsPerPage) + 1;
    $totalFamilyNum = $vm->family_list->getTotalItemCount();
    
    $vm->currentPage = $currentPage;
    $vm->itemsPerPage = $itemsPerPage;
    $vm->startCurrentNum = $startCurrentNum;
    $vm->totalFamilyNum = $totalFamilyNum;
    
    // 템플릿 설정
    $vm->setTemplate('master/familyinfo/list.phtml');
    return $vm;
}

    

    public function familyinfoeditAction(){
        $vm=new ViewModel();
        $p=$this->params()->fromPost();
        $q=$this->params()->fromQuery();
        $vm->employeeid=$q['employee_idx'];
        $q['allload']='yes';
        $q['work_status']='0';
        $vm->familyNo=$q['no'];
        $vm->familyName=$q['name'];
        $vm->dates=$q['dates'];
		$vm->month=$q['month'];
        $tbl=$this->getServiceLocator()->get('MasterTable');
        $restbl=$this->getServiceLocator()->get('ResourcesTable');
        $vm->familyInfoData = $tbl->getfamilyInfo($q);
        $vm->salaryData = $restbl->getEmployeeList($q);

        $vm->settemplate('master/familyinfo/edit.phtml');
        return $vm;
    }

    public function familyinforegisterAction(){
        $vm = new ViewModel();
        $p = $this->params()->fromPost();
        $q = $this->params()->fromQuery();
        $tbl = $this->getServiceLocator()->get('MasterTable');
        $restbl = $this->getServiceLocator()->get('ResourcesTable');

        $arr = [
            'employee_idx' => $p['employee_idx'],
            'employee_no' => $p['employee_no'],
            'employee_name' => $p['employee_name'],
            'spouse_name' => $p['spouse_name'],
            'spouse_income' => (int) str_replace(',', '', $p['spouse_income']),

            'first_relationships' => !empty($p['first_relationships']) ? $p['first_relationships'] : NULL,
            'second_relationships' => !empty($p['second_relationships']) ? $p['second_relationships'] : NULL,
            'third_relationships' => !empty($p['third_relationships']) ? $p['third_relationships'] : NULL,
            'fourth_relationships' => !empty($p['fourth_relationships']) ? $p['fourth_relationships'] : NULL,
            'fifth_relationships' => !empty($p['fifth_relationships']) ? $p['fifth_relationships'] : NULL,
            'sixth_relationships' => !empty($p['sixth_relationships']) ? $p['sixth_relationships'] : NULL,
            'seventh_relationships' => !empty($p['seventh_relationships']) ? $p['seventh_relationships'] : NULL,
            'eighth_relationships' => !empty($p['eighth_relationships']) ? $p['eighth_relationships'] : NULL,
            'ninth_relationships' => !empty($p['ninth_relationships']) ? $p['ninth_relationships'] : NULL,
            'tenth_relationships' => !empty($p['tenth_relationships']) ? $p['tenth_relationships'] : NULL,
            'eleventh_relationships' => !empty($p['eleventh_relationships']) ? $p['eleventh_relationships'] : NULL,
            'twelfth_relationships' => !empty($p['twelfth_relationships']) ? $p['twelfth_relationships'] : NULL,
            'thirteenth_relationships' => !empty($p['thirteenth_relationships']) ? $p['thirteenth_relationships'] : NULL,
            'fourteenth_relationships' => !empty($p['fourteenth_relationships']) ? $p['fourteenth_relationships'] : NULL,
            'fifteenth_relationships' => !empty($p['fifteenth_relationships']) ? $p['fifteenth_relationships'] : NULL,
            'sixteenth_relationships' => !empty($p['sixteenth_relationships']) ? $p['sixteenth_relationships'] : NULL,
            'seventeenth_relationships' => !empty($p['seventeenth_relationships']) ? $p['seventeenth_relationships'] : NULL,
            'eighteenth_relationships' => !empty($p['eighteenth_relationships']) ? $p['eighteenth_relationships'] : NULL,
            'nineteenth_relationships' => !empty($p['nineteenth_relationships']) ? $p['nineteenth_relationships'] : NULL,
            'twentieth_relationships' => !empty($p['twentieth_relationships']) ? $p['twentieth_relationships'] : NULL,

            'first_gender' => !empty($p['first_gender']) ? $p['first_gender'] : NULL,
            'second_gender' => !empty($p['second_gender']) ? $p['second_gender'] : NULL,
            'third_gender' => !empty($p['third_gender']) ? $p['third_gender'] : NULL,
            'fourth_gender' => !empty($p['fourth_gender']) ? $p['fourth_gender'] : NULL,
            'fifth_gender' => !empty($p['fifth_gender']) ? $p['fifth_gender'] : NULL,
            'sixth_gender' => !empty($p['sixth_gender']) ? $p['sixth_gender'] : NULL,
            'seventh_gender' => !empty($p['seventh_gender']) ? $p['seventh_gender'] : NULL,
            'eighth_gender' => !empty($p['eighth_gender']) ? $p['eighth_gender'] : NULL,
            'ninth_gender' => !empty($p['ninth_gender']) ? $p['ninth_gender'] : NULL,
            'tenth_gender' => !empty($p['tenth_gender']) ? $p['tenth_gender'] : NULL,
            'eleventh_gender' => !empty($p['eleventh_gender']) ? $p['eleventh_gender'] : NULL,
            'twelfth_gender' => !empty($p['twelfth_gender']) ? $p['twelfth_gender'] : NULL,
            'thirteenth_gender' => !empty($p['thirteenth_gender']) ? $p['thirteenth_gender'] : NULL,
            'fourteenth_gender' => !empty($p['fourteenth_gender']) ? $p['fourteenth_gender'] : NULL,
            'fifteenth_gender' => !empty($p['fifteenth_gender']) ? $p['fifteenth_gender'] : NULL,
            'sixteenth_gender' => !empty($p['sixteenth_gender']) ? $p['sixteenth_gender'] : NULL,
            'seventeenth_gender' => !empty($p['seventeenth_gender']) ? $p['seventeenth_gender'] : NULL,
            'eighteenth_gender' => !empty($p['eighteenth_gender']) ? $p['eighteenth_gender'] : NULL,
            'nineteenth_gender' => !empty($p['nineteenth_gender']) ? $p['nineteenth_gender'] : NULL,
            'twentieth_gender' => !empty($p['twentieth_gender']) ? $p['twentieth_gender'] : NULL,

            'first_name' => !empty($p['first_name']) ? $p['first_name'] : NULL,
            'second_name' => !empty($p['second_name']) ? $p['second_name'] : NULL,
            'third_name' => !empty($p['third_name']) ? $p['third_name'] : NULL,
            'fourth_name' => !empty($p['fourth_name']) ? $p['fourth_name'] : NULL,
            'fifth_name' => !empty($p['fifth_name']) ? $p['fifth_name'] : NULL,
            'sixth_name' => !empty($p['sixth_name']) ? $p['sixth_name'] : NULL,
            'seventh_name' => !empty($p['seventh_name']) ? $p['seventh_name'] : NULL,
            'eighth_name' => !empty($p['eighth_name']) ? $p['eighth_name'] : NULL,
            'ninth_name' => !empty($p['ninth_name']) ? $p['ninth_name'] : NULL,
            'tenth_name' => !empty($p['tenth_name']) ? $p['tenth_name'] : NULL,
            'eleventh_name' => !empty($p['eleventh_name']) ? $p['eleventh_name'] : NULL,
            'twelfth_name' => !empty($p['twelfth_name']) ? $p['twelfth_name'] : NULL,
            'thirteenth_name' => !empty($p['thirteenth_name']) ? $p['thirteenth_name'] : NULL,
            'fourteenth_name' => !empty($p['fourteenth_name']) ? $p['fourteenth_name'] : NULL,
            'fifteenth_name' => !empty($p['fifteenth_name']) ? $p['fifteenth_name'] : NULL,
            'sixteenth_name' => !empty($p['sixteenth_name']) ? $p['sixteenth_name'] : NULL,
            'seventeenth_name' => !empty($p['seventeenth_name']) ? $p['seventeenth_name'] : NULL,
            'eighteenth_name' => !empty($p['eighteenth_name']) ? $p['eighteenth_name'] : NULL,
            'nineteenth_name' => !empty($p['nineteenth_name']) ? $p['nineteenth_name'] : NULL,
            'twentieth_name' => !empty($p['twentieth_name']) ? $p['twentieth_name'] : NULL,

            'first_child' => !empty($p['first_child']) ? date('Y-m-d', strtotime(str_replace(['年', '月', '日'], ['-', '-', ''], $p['first_child']))) : NULL,
            'second_child' => !empty($p['second_child']) ? date('Y-m-d', strtotime(str_replace(['年', '月', '日'], ['-', '-', ''], $p['second_child']))) : NULL,
            'third_child' => !empty($p['third_child']) ? date('Y-m-d', strtotime(str_replace(['年', '月', '日'], ['-', '-', ''], $p['third_child']))) : NULL,
            'fourth_child' => !empty($p['fourth_child']) ? date('Y-m-d', strtotime(str_replace(['年', '月', '日'], ['-', '-', ''], $p['fourth_child']))) : NULL,
            'fifth_child' => !empty($p['fifth_child']) ? date('Y-m-d', strtotime(str_replace(['年', '月', '日'], ['-', '-', ''], $p['fifth_child']))) : NULL,
            'sixth_child' => !empty($p['sixth_child']) ? date('Y-m-d', strtotime(str_replace(['年', '月', '日'], ['-', '-', ''], $p['sixth_child']))) : NULL,
            'seventh_child' => !empty($p['seventh_child']) ? date('Y-m-d', strtotime(str_replace(['年', '月', '日'], ['-', '-', ''], $p['seventh_child']))) : NULL,
            'eighth_child' => !empty($p['eighth_child']) ? date('Y-m-d', strtotime(str_replace(['年', '月', '日'], ['-', '-', ''], $p['eighth_child']))) : NULL,
            'ninth_child' => !empty($p['ninth_child']) ? date('Y-m-d', strtotime(str_replace(['年', '月', '日'], ['-', '-', ''], $p['ninth_child']))) : NULL,
            'tenth_child' => !empty($p['tenth_child']) ? date('Y-m-d', strtotime(str_replace(['年', '月', '日'], ['-', '-', ''], $p['tenth_child']))) : NULL,
            'eleventh_child' => !empty($p['eleventh_child']) ? date('Y-m-d', strtotime(str_replace(['年', '月', '日'], ['-', '-', ''], $p['eleventh_child']))) : NULL,
            'twelfth_child' => !empty($p['twelfth_child']) ? date('Y-m-d', strtotime(str_replace(['年', '月', '日'], ['-', '-', ''], $p['twelfth_child']))) : NULL,
            'thirteenth_child' => !empty($p['thirteenth_child']) ? date('Y-m-d', strtotime(str_replace(['年', '月', '日'], ['-', '-', ''], $p['thirteenth_child']))) : NULL,
            'fourteenth_child' => !empty($p['fourteenth_child']) ? date('Y-m-d', strtotime(str_replace(['年', '月', '日'], ['-', '-', ''], $p['fourteenth_child']))) : NULL,
            'fifteenth_child' => !empty($p['fifteenth_child']) ? date('Y-m-d', strtotime(str_replace(['年', '月', '日'], ['-', '-', ''], $p['fifteenth_child']))) : NULL,
            'sixteenth_child' => !empty($p['sixteenth_child']) ? date('Y-m-d', strtotime(str_replace(['年', '月', '日'], ['-', '-', ''], $p['sixteenth_child']))) : NULL,
            'seventeenth_child' => !empty($p['seventeenth_child']) ? date('Y-m-d', strtotime(str_replace(['年', '月', '日'], ['-', '-', ''], $p['seventeenth_child']))) : NULL,
            'eighteenth_child' => !empty($p['eighteenth_child']) ? date('Y-m-d', strtotime(str_replace(['年', '月', '日'], ['-', '-', ''], $p['eighteenth_child']))) : NULL,
            'nineteenth_child' => !empty($p['nineteenth_child']) ? date('Y-m-d', strtotime(str_replace(['年', '月', '日'], ['-', '-', ''], $p['nineteenth_child']))) : NULL,
            'twentieth_child' => !empty($p['twentieth_child']) ? date('Y-m-d', strtotime(str_replace(['年', '月', '日'], ['-', '-', ''], $p['twentieth_child']))) : NULL,

            'wdate' => $p['wdate'],
            'update' => date("Y-m-d H:i:s"),
        ];
        // print_r($p);
        // print_r("<br>");
        // print_r("<br>");
        // print_r("<br>");
        // print_r($arr);exit;
        try {
            $tbl->insertFamilyInfo($arr);
        } catch (\Exception $e) {
            if (strpos($e->getMessage(), 'Duplicate entry') !== false) {
                unset($arr['employee_no']);
                unset($arr['wdate']); 
                unset($arr['employee_name']);   
                $tbl->updateFamilyInfo($arr);
            } else {
                throw $e;
            }
        }
        echo "
        <script>
            alert('処理しました。');
            self.location.href='/master/familyinfo';
        </script>
        ";
        exit;
    }

    public function insurancemasterAction(){
        $vm = new ViewModel();
        $p=$this->params()->fromPost();
        $q=$this->params()->fromQuery();
        $tbl=$this->getServiceLocator()->get('MasterTable');

        $insuranceData = $tbl->getInsuranceMaster();
        $vm->insurance = $insuranceData;
        $vm->settemplate('master/insurancemaster/list.phtml');
        return $vm;
    }

    public function insurancemastereditAction(){
        $vm = new ViewModel();
        $p=$this->params()->fromPost();
        $q=$this->params()->fromQuery();
        $vm->routeId = $q['id'];

        $tbl=$this->getServiceLocator()->get('MasterTable');
        if($p['id'] != ''){
            $res=$tbl->setInsuranceMasterInfo($p);
            header('Content-Type: text/html; charset=utf-8');
            if($res=='ok'){
                echo "<script type='text/javascript'>alert('処理しました。');location.href='/salarymaster/insurancemaster';</script>";
            }
            exit;
        }
        
        $vm->insuration = $tbl->getInsuranceMasterInfo($q);
        $vm->settemplate('master/insurancemaster/edit.phtml');
        return $vm;
    }

    public function getpkidAction(){
        // 1. 출력 버퍼 청소
        ob_clean(); 

        // 2. JSON 응답 헤더 설정
        header('Content-Type: application/json; charset=utf-8');

        // 3. POST 데이터 가져오기
        $p = $this->params()->fromPost();
        
        // 4. 서비스 호출
        $tbl=$this->getServiceLocator()->get('MasterTable');
        $vm = new \stdClass(); // 빈 객체 생성하여 Warning 방지

        $vm->getid = $tbl->getInsuranceId();
        // 5. JSON 출력
        echo json_encode($vm->getid);
        exit; // 스크립트 종료
    }


    public function remuneratedataAction(){
        $vm = new ViewModel();
        $p = $this->params()->fromPost();
        $q = $this->params()->fromQuery();
        $tbl = $this->getServiceLocator()->get('MasterTable');
    
        $isFirstLoad = empty($q['dates']) && empty($q['month']);
    
        if (empty($q['dates'])) {
            $q['dates'] = date("Y");
        }
        
        if (empty($q['month'])) {
            $q['month'] = date("m");
        }
    
        if ($isFirstLoad && $q['month'] < 4) {
            $q['dates'] = date("Y") - 1;
        }
    
        $vm->dates = $q['dates'];
        $remuneratedata = $tbl->getremuneratedata($q);
        $vm->remunerate = $remuneratedata;
        $vm->setTemplate('master/remuneratedata/list.phtml');
    
        return $vm;
    }
    

    public function remuneratedataeditAction(){
        $vm = new ViewModel();
        $p=$this->params()->fromPost();
        $q=$this->params()->fromQuery();
        $vm->routeId = $q['id'];
        
        $tbl=$this->getServiceLocator()->get('MasterTable');
        if($p['id'] != ''){
            $res=$tbl->setremuneratedataInfo($p);
            header('Content-Type: text/html; charset=utf-8');
            if($res=='ok'){
                echo "<script type='text/javascript'>alert('処理しました。');location.href='/salarymaster/remuneratedata';</script>";
            }
            exit;
        }
        
        $vm->remunerate = $tbl->getremuneratedataInfo($q);
        $vm->settemplate('master/remuneratedata/edit.phtml');
        return $vm;
    }

    public function getRMpkidAction(){
        // 1. 출력 버퍼 청소
        ob_clean(); 

        // 2. JSON 응답 헤더 설정
        header('Content-Type: application/json; charset=utf-8');

        // 3. POST 데이터 가져오기
        $p = $this->params()->fromPost();
        
        // 4. 서비스 호출
        $tbl=$this->getServiceLocator()->get('MasterTable');
        $vm = new \stdClass(); // 빈 객체 생성하여 Warning 방지

        $vm->getid = $tbl->getRemunerateId();
        // 5. JSON 출력
        echo json_encode($vm->getid);
        exit; // 스크립트 종료
    }

    public function incomeAction(){
        $vm = new ViewModel();
        $p = $this->params()->fromPost();
        $q = $this->params()->fromQuery();
        $tbl = $this->getServiceLocator()->get('MasterTable');
    
        $isFirstLoad = empty($q['dates']) && empty($q['month']);
    
        if (empty($q['dates'])) {
            $q['dates'] = date("Y");
        }
        
        if (empty($q['month'])) {
            $q['month'] = date("m");
        }
    
        if ($isFirstLoad && $q['month'] < 4) {
            $q['dates'] = date("Y") - 1;
        }
    
        $vm->dates = $q['dates'];
        $incomedata = $tbl->getincomedata($q);
        $vm->income = $incomedata;

        $vm->setTemplate('master/income/list.phtml');
    
        return $vm;
    }

    public function incomeeditAction(){
        $vm = new ViewModel();
        $p=$this->params()->fromPost();
        $q=$this->params()->fromQuery();
        $vm->routeId = $q['id'];
        $tbl=$this->getServiceLocator()->get('MasterTable');
        if($p['id'] != ''){
            $res=$tbl->setincomeInfo($p);
            header('Content-Type: text/html; charset=utf-8');
            if($res=='ok'){
                echo "<script type='text/javascript'>alert('処理しました。');location.href='/salarymaster/income';</script>";
            }
            exit;
        }
        
        $vm->income = $tbl->getincomedataInfo($q);
        $vm->settemplate('master/income/edit.phtml');
        return $vm;
    }
}
