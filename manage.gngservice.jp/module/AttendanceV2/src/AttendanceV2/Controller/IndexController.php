<?php
namespace AttendanceV2\Controller;

use Zend\Mvc\Controller\Plugin\Layout;
use Zend\Mvc\Controller\AbstractActionController;
use AttendanceV2\Model;
use Zend\Mvc\MvcEvent;
use Zend\View\Model\ViewModel;
use Zend\View\Model\JsonModel;

use Zend\Mail;
use Zend\Mime\Message as MimeMessage;
use Zend\Mime\Part as MimePart;
use Zend\Mail\Transport\Smtp as SmtpTransport;
use Zend\Mail\Transport\SmtpOptions;

use Dompdf\Dompdf;


class IndexController extends AbstractActionController
{
	public function loginCheck(){
		if($_SESSION['userInfo']['user_email']==''){
			$this->redirect()->toUrl("/user/loginstart?rurl=".$_SERVER['REQUEST_URI']);
		}
	}

    public function chkOperationTeam(){
        if($_SERVER['HTTP_HOST']=='manage.gngservice.jp'){
            $tbl=$this->getServiceLocator()->get('AttendanceTable');
            $chk=$tbl->getOperationInfo();
            if($_SESSION['userInfo']['user_email']=='drapiece@gngs.co.jp'){
                $chk='ok';
            }
            if($chk=='ok'){
            }else{
                header("Content-Type: text/html; charset=UTF-8");
                echo "<script type='text/javascript'>alert('権限がありません。\\n技術支援チームに問い合わせしてください。');history.go(-1);</script>";
                exit;
            }
        }
    }

	public function indexAction(){

		$this->redirect()->toUrl("/attendance/v2/logdaily_2024");

	}

    public function applicationAction(){
        $vm=new ViewModel();
        $p=$this->params()->fromPost();
        $q=$this->params()->fromQuery();
        $vm->setTemplate("application/index");
        return $vm;
    }

    public function setreceiptstatusAction(){
        $vm=new ViewModel();
        $p=$this->params()->fromPost();
        $q=$this->params()->fromQuery();
        $tbl=$this->getServiceLocator()->get('AttendanceTable');
        if($tbl->setReceiptStatus($p)){

            //社員に発行お知らせメール送信
            $params['idx']=$p['idx'];
            $userdata=$tbl->getReceiptAPI($params);
            //社員に発行お知らせをプッシュ通知
            $pushtbl=$this->getServiceLocator()->get('Batch\Model\PushTable');
            $params['token']=$userdata['token'];
            if($p['paid_status']=='3'){
                $params['title']='領収書の処理が完了されました。';
                $params['body']='アプリから確認してください。';
                $params['push_type']='receipt';
                $params['push_idx']=$p['idx'];
                $params['debug']=false;
                $params['push_table']=$pushtbl;
                $params['company_mail']=$userdata['company_mail'];
                $push_result=\Batch\Controller\IndexController::send_gcm_notify($params);
                // exit;
            }
            header("Content-Type: text/html; charset=UTF-8");
            echo "<script type='text/javascript'>alert('更新しました。');location.href='/benefits/others';</script>";
            exit;
        }
        return $vm;
    }




    public function setapplicationstatusAction(){
        $vm=new ViewModel();
        $p=$this->params()->fromPost();
        $q=$this->params()->fromQuery();
        $tbl=$this->getServiceLocator()->get('AttendanceTable');


        if($tbl->setapplicationstatus($p)){
            if($p['kubun']=='1'){ $wheres="job"; }
            if($p['kubun']=='2'){ $wheres="tax"; }
            header("Content-Type: text/html; charset=UTF-8");
            echo "<script type='text/javascript'>alert('更新しました。');location.href='/application/".$wheres."';</script>";
            exit;
        }
        return $vm;
    }

    public function jobAction(){
        //権限確認
        $this->chkOperationTeam();

        $vm=new ViewModel();
        $p=$this->params()->fromPost();
        $q=$this->params()->fromQuery();
        $tbl=$this->getServiceLocator()->get('AttendanceTable');
        $restbl=$this->getServiceLocator()->get('ResourcesTable');
        $params['sort']=$q['sort'];
        $params['datatype']=$q['datatype'];
        $params['employee_idx']=$q['employee_idx'];
        $params['kubun']=1;
        $params['employee_search']=$q['employee_search'];
        $vm->list=$tbl->getApplicationList($params);
        $vm->list->setCurrentPageNumber((int) $this->params()->fromQuery('page', 1));
        $vm->list->setItemCountPerPage(30);

        $vm->sort=$this->params()->fromQuery("sort");
        $vm->datatype=$this->params()->fromQuery("datatype");
        $vm->employee_idx=$this->params()->fromQuery("employee_idx");
        $vm->employee_search=$this->params()->fromQuery("employee_search");
        $vm->kubun=1;
        if($q['employee_idx']!=''){
            $vm->employee_name=$restbl->getEmployeeInfoSimple($q['employee_idx']);
        }
        $vm->setTemplate("application/job.phtml");
        return $vm;
    }

    public function jobwriteAction(){
        //権限確認
        $this->chkOperationTeam();

        $vm=new ViewModel();
        $p=$this->params()->fromPost();
        $q=$this->params()->fromQuery();
        $tbl=$this->getServiceLocator()->get('AttendanceTable');
        $restbl=$this->getServiceLocator()->get('ResourcesTable');
        $params['idx']=$q['idx'];
        $vm->data=$tbl->getApplication($params);
        $vm->idx=$params['idx'];
        $html=file_get_contents($_SERVER['DOCUMENT_ROOT'].'/../module/Attendance/view/application/job_application.html');
        $vm->htmls=$html;
        $vm->setTemplate("application/jobwrite.phtml");
        return $vm;
    }
    public function jobhistoryAction(){
        //権限確認
        $this->chkOperationTeam();

        $vm=new ViewModel();
        $p=$this->params()->fromPost();
        $q=$this->params()->fromQuery();
        $tbl=$this->getServiceLocator()->get('AttendanceTable');
        $restbl=$this->getServiceLocator()->get('ResourcesTable');
        $params['idx']=$q['idx'];
        $vm->data=$tbl->getApplication($params);
        $vm->history=$tbl->getapplicationhistory($q['idx']);
        $vm->idx=$params['idx'];
        $vm->setTemplate("application/jobhistory.phtml");
        return $vm;
    }
    public function jobinsertAction(){
        //権限確認
        $this->chkOperationTeam();

        $vm=new ViewModel();
        $p=$this->params()->fromPost();
        $q=$this->params()->fromQuery();
        $tbl=$this->getServiceLocator()->get('AttendanceTable');
        $html=file_get_contents($_SERVER['DOCUMENT_ROOT'].'/../module/Attendance/view/application/job_application.html');

        $html=str_replace("{{member_name}}",$p['employee_name_kanji']."（".$p['employee_name_eng']."）",$html);
        $html=str_replace("{{member_address}}","〒".$p['postal_code'].'<br/>'.$p['address'],$html);
        $html=str_replace("{{gender}}",$p['gender'],$html);
        $html=str_replace("{{birth}}",$p['birthday'],$html);
        $html=str_replace("{{depart_name}}",$p['depart_name'],$html);
        $html=str_replace("{{position}}",$p['position'],$html);
        $html=str_replace("{{company_name}}",$p['company_name'],$html);
        $html=str_replace("{{company_address}}",$p['corp_address_1'].'<br/>'.$p['corp_address_2'],$html);
        $html=str_replace("{{tantou}}",$p['position_workinfo'],$html);
        $html=str_replace("{{hiredate}}",$p['hire_date'],$html);
        $html=str_replace("{{workdate}}",$p['workdate'],$html);
        $html=str_replace("{{worktime}}",$p['worktime'],$html);
        $html=str_replace("{{comment}}",$p['comment'],$html);
        $html=str_replace("{{execute_date}}",$p['execute_date'],$html);
        $html=str_replace("{{corp_address_3}}",$p['corp_address_3'],$html);
        $html=str_replace("{{corp_address_4}}",$p['corp_address_4'],$html);
        $html=str_replace("{{corp_executer_1}}",$p['corp_executer_1'],$html);
        $html=str_replace("{{corp_executer_2}}",$p['corp_executer_2'],$html);
        $html=str_replace("{{worktype_1}}",$p['worktype_1'],$html);
        $html=str_replace("{{worktype_2}}",$p['worktype_2'],$html);

        $adata=file_get_contents($_SERVER['DOCUMENT_ROOT'].'/../module/Attendance/view/application/innshuu.png');
        $image_data = 'data:image/png'.';base64,' . base64_encode($adata);
        $html=str_replace("{{innshuu}}","<img style='width:70px;' src='".$image_data."'/>",$html);

        //　PDF 生成
        $filename="在職証明書_".$p['employee_name_kanji'].".pdf";

        $dompdf = new Dompdf();
        $dompdf->set_option('defaultMediaType', 'all');
        $dompdf->set_option('isFontSubsettingEnabled', true);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->render();
        $dompdf->get_canvas()->get_cpdf();
        if(!is_dir($_SERVER['DOCUMENT_ROOT'] . "/../data/application")){
            mkdir($_SERVER['DOCUMENT_ROOT'] . "/../data/application");
        }
        $f = fopen($_SERVER['DOCUMENT_ROOT'] . "/../data/application/".$filename ,'w+');
        fwrite($f, $dompdf->output( array("compress" => 0)));
        fclose($f);



        //　変更履歴適用
        $save['idx']=$q['idx'];
        $save['filename']=$filename;
        $save['password']=$p['password'];
        $save['expirydate']=date("Y-m-d",time()+$p['expire_date']*60*60*24);
        $save['paid_date']=date("Y-m-d H:i:s");
        $save['paid_comment']=$p['paid_comment'];
        $save['paid_executer']=$tbl->getuserid($_SESSION['userInfo']['user_email']);
        $save['paid_status']='3';
        $save['udate']=date("Y-m-d H:i:s");
        if($tbl->saveApplicationChange($save)){
            $make_complete=true;
        }else{
            $make_complete=false;
        }


        //社員に発行お知らせメール送信
        $params['idx']=$q['idx'];
        $userdata=$tbl->getApplication($params);

        $mailform=$tbl->getMailForm('zaishoku_osirase');

        switch($_SERVER['HTTP_HOST']){
            case'managehome.gngservice.jp':$svrurl="http://userhome.gngservice.jp";break;
            case'managebeta.gngservice.jp':$svrurl="https://userbeta.gngservice.jp";break;
            case'manage.gngservice.jp':$svrurl="https://user.gngservice.jp";break;
        }
        $params=array(
            'to'=>$userdata['username']['company_mail'],
            'title'=>$mailform['mail_title'],
            'content'=>$mailform['mail_content'],
            'PASSWORD'=>$save['password'],
            'expirydate'=>$save['expirydate'],
            'sei'=>$p['employee_name_kanji'],
            'URL'=>$svrurl.'/application?idx='.$q['idx'],
        );
        $mail= new \Custom\MailSender();
        $ress=$mail->mailsender($params);

        //社員に発行お知らせをプッシュ通知
        $pushtbl=$this->getServiceLocator()->get('Batch\Model\PushTable');
        $params['token']=$userdata['token'];
        $params['title']=$mailform['mail_title'];
        $params['body']='社内メールを確認してください。';
        $params['push_type']='ecertificate';
        $params['push_idx']=$q['idx'];
        $params['debug']=false;
        $params['push_table']=$pushtbl;
        $params['company_mail']=$userdata['username']['company_mail'];
        $push_result=\Batch\Controller\IndexController::send_gcm_notify($params);
        // print_r($push_result);exit;
        //社員にパスワードメール送信
        $mailform=$tbl->getMailForm('zaishoku_password');
        $params=array(
            'to'=>$userdata['username']['company_mail'],
            'title'=>$mailform['mail_title'],
            'content'=>$mailform['mail_content'],
            'PASSWORD'=>$save['password'],
            'sei'=>$p['employee_name_kanji'],
        );
        $mail= new \Custom\MailSender();
        $ress=$mail->mailsender($params);


        if($make_complete){
            header("Content-Type: text/html; charset=UTF-8");
            echo "<script type='text/javascript'>alert('発行しました。');location.href='/application/job?idx=".$q['idx']."';</script>";
            exit;
        }
    }
    public function jobwriteinshuuAction(){
        if(file_exists($_SERVER['DOCUMENT_ROOT'].'/../module/Attendance/view/application/innshuu.png')){
            $size = getimagesize($_SERVER['DOCUMENT_ROOT'].'/../module/Attendance/view/application/innshuu.png');
            header('Content-Type: '.$size['mime']);
            header('Content-Length: '.filesize($_SERVER['DOCUMENT_ROOT'].'/../module/Attendance/view/application/innshuu.png'));
            readfile($_SERVER['DOCUMENT_ROOT'].'/../module/Attendance/view/application/innshuu.png');
            exit;
        }
    }




    public function taxAction(){
        //権限確認
        $this->chkOperationTeam();

        $vm=new ViewModel();
        $p=$this->params()->fromPost();
        $q=$this->params()->fromQuery();
        $tbl=$this->getServiceLocator()->get('AttendanceTable');
        $restbl=$this->getServiceLocator()->get('ResourcesTable');
        $params['sort']=$q['sort'];
        $params['datatype']=$q['datatype'];
        $params['employee_idx']=$q['employee_idx'];
        $params['kubun']=2;
        $params['employee_search']=$q['employee_search'];
        $vm->list=$tbl->getApplicationList($params);
        $vm->list->setCurrentPageNumber((int) $this->params()->fromQuery('page', 1));
        $vm->list->setItemCountPerPage(30);

        $vm->sort=$this->params()->fromQuery("sort");
        $vm->datatype=$this->params()->fromQuery("datatype");
        $vm->employee_idx=$this->params()->fromQuery("employee_idx");
        $vm->employee_search=$this->params()->fromQuery("employee_search");
        $vm->kubun=2;
        if($q['employee_idx']!=''){
            $vm->employee_name=$restbl->getEmployeeInfoSimple($q['employee_idx']);
        }
        $vm->setTemplate("application/tax.phtml");
        return $vm;
    }

    public function taxwriteAction(){
        //権限確認
        $this->chkOperationTeam();

        $vm=new ViewModel();
        $p=$this->params()->fromPost();
        $q=$this->params()->fromQuery();
        $tbl=$this->getServiceLocator()->get('AttendanceTable');
        $restbl=$this->getServiceLocator()->get('ResourcesTable');
        $params['idx']=$q['idx'];
        $vm->data=$tbl->getApplication($params);
        $vm->idx=$params['idx'];
        $vm->setTemplate("application/taxwrite.phtml");
        return $vm;
    }
    public function taxhistoryAction(){
        //権限確認
        $this->chkOperationTeam();

        $vm=new ViewModel();
        $p=$this->params()->fromPost();
        $q=$this->params()->fromQuery();
        $tbl=$this->getServiceLocator()->get('AttendanceTable');
        $restbl=$this->getServiceLocator()->get('ResourcesTable');
        $params['idx']=$q['idx'];
        $vm->data=$tbl->getApplication($params);
        $vm->history=$tbl->getapplicationhistory($q['idx']);
        $vm->idx=$params['idx'];
        $vm->setTemplate("application/taxhistory.phtml");
        return $vm;
    }
    public function taxinsertAction(){
        //権限確認
        $this->chkOperationTeam();

        $vm=new ViewModel();
        $p=$this->params()->fromPost();
        $q=$this->params()->fromQuery();
        $tbl=$this->getServiceLocator()->get('AttendanceTable');

        $params['idx']=$q['idx'];
        $vm->data=$tbl->getApplication($params);

        //　ZIP 生成
        $filename="源泉徴収票_".str_replace(" ","",$vm->data['username']['employeename']).".zip";

        $zip = new \ZipArchive;
        $zip->open($_SERVER['DOCUMENT_ROOT']."/../data/application/".$filename, \ZipArchive::CREATE|\ZipArchive::OVERWRITE);
        for($i=$vm->data['from'];$i<=$vm->data['to'];$i++){
            unset($exi);
            foreach($vm->data['ws'] as $ws){
                if($ws['year']==$i){
                    $exi=$ws;
                }
            }
            if($exi){
                $zip->addFile(
                    $_SERVER['DOCUMENT_ROOT']."/../data/withholdingslip/".$exi['filename'],
                    "/".$exi['filename']);
            }
        }
        $zip->close();



        //　変更履歴適用
        $save['idx']=$q['idx'];
        $save['filename']=$filename;
        $save['password']=$p['password'];
        $save['expirydate']=date("Y-m-d",time()+$p['expire_date']*60*60*24);
        $save['paid_date']=date("Y-m-d H:i:s");
        $save['paid_comment']=$p['paid_comment'];
        $save['paid_executer']=$tbl->getuserid($_SESSION['userInfo']['user_email']);
        $save['paid_status']='3';
        $save['udate']=date("Y-m-d H:i:s");
        if($tbl->saveApplicationChange($save)){
            $make_complete=true;
        }else{
            $make_complete=false;
        }


        //社員に発行お知らせメール送信
        $params['idx']=$q['idx'];
        $userdata=$tbl->getApplication($params);


        switch($_SERVER['HTTP_HOST']){
            case'managehome.gngservice.jp':$svrurl="http://userhome.gngservice.jp";break;
            case'managebeta.gngservice.jp':$svrurl="https://userbeta.gngservice.jp";break;
            case'manage.gngservice.jp':$svrurl="https://user.gngservice.jp";break;
        }
        $mailform=$tbl->getMailForm('billcert_osirase');
        $params=array(
            'to'=>$userdata['username']['company_mail'],
            'title'=>$mailform['mail_title'],
            'content'=>$mailform['mail_content'],
            'PASSWORD'=>$save['password'],
            'expirydate'=>$save['expirydate'],
            'sei'=>$vm->data['username']['employeename'],
            'URL'=>$svrurl.'/application?idx='.$q['idx'],
        );
        $mail= new \Custom\MailSender();
        $ress=$mail->mailsender($params);

        //社員に発行お知らせをプッシュ通知
        $pushtbl=$this->getServiceLocator()->get('Batch\Model\PushTable');
        $params['token']=$userdata['token'];
        $params['title']=$mailform['mail_title'];
        $params['body']='社内メールを確認してください。';
        $params['push_type']='ecertificate';
        $params['push_idx']=$q['idx'];
        $params['debug']=false;
        $params['push_table']=$pushtbl;
        $params['company_mail']=$userdata['username']['company_mail'];
        \Batch\Controller\IndexController::send_gcm_notify($params);

        //社員にパスワードメール送信
        $mailform=$tbl->getMailForm('billcert_password');
        $params=array(
            'to'=>$userdata['username']['company_mail'],
            'title'=>$mailform['mail_title'],
            'content'=>$mailform['mail_content'],
            'PASSWORD'=>$save['password'],
            'sei'=>$vm->data['username']['employeename'],
        );
        $mail= new \Custom\MailSender();
        $ress=$mail->mailsender($params);


        if($make_complete){
            header("Content-Type: text/html; charset=UTF-8");
            echo "<script type='text/javascript'>alert('発行しました。');location.href='/application/tax?idx=".$q['idx']."';</script>";
            exit;
        }
    }

/* 출퇴근 기록 카피 */
/*
delete from commute_work_record;
insert into commute_work_record
    (employee_idx,project_no,reg_date,action,edit_reason,time,lat,lon,location,reason,reg_time,transport) 
    select 
        (
            select employee_idx from gngservice_goms.employee_info_1 where replace(replace(company_mail,'.',''),'_','')=
                replace(replace(gngservice_admin.commute_work_record.user_id,'.',''),'_','') limit 1
        ) as employee_idx,
        (
            select 
                gngservice_goms.project_info.project_no 
            from 
                gngservice_goms.project_info 
                inner join gngservice_goms.project_history 
                    on gngservice_goms.project_info.project_no=gngservice_goms.project_history.project_no
                       and gngservice_goms.project_history.employee_idx=employee_idx
            where 
                gngservice_goms.project_info.project_code=com_id limit 1 
        ),
        reg_date,
        action,
        edit_reason,
        time,
        lat,
        lon,
        location,
        reason,
        reg_time,
        transport from gngservice_admin.commute_work_record;


update commute_work_record set 
        commute_work_record.project_no=
            (
                select project_no from project_history where project_history.employee_idx=commute_work_record.employee_idx order by start_date desc limit 1) where commute_work_record.project_no is null; 

delete from commute_work_record where employee_idx is null;


insert into commute_ticket
    (employee_idx,category,from_station,to_station,start_date,month_range,reg_date,img_url,price) 
    select 
        (select employee_idx from gngservice_goms.employee_info_1 where replace(replace(company_mail,'.',''),'_','')=replace(replace(gngservice_admin.commute_ticket.user_id,'.',''),'_','')),
        category,from_station,to_station,start_date,month_range,reg_date,img_url,price from gngservice_admin.commute_ticket;

delete from commute_ticket where employee_idx is null;

insert into commute_expense
    (employee_idx,category,from_location,to_location,use_date,reason,price,reg_date) 
    select 
        (select employee_idx from gngservice_goms.employee_info_1 where replace(replace(company_mail,'.',''),'_','')=replace(replace(gngservice_admin.commute_expense.user_id,'.',''),'_','')),
        category,from_location,to_location,use_date,reason,price,reg_date from gngservice_admin.commute_expense;

insert into commute_holiday
    (employee_idx,project_no,start_date,end_date,uses_days,holiday_type,reason) 
    select 
        (select employee_idx from gngservice_goms.employee_info_1 where replace(replace(company_mail,'.',''),'_','')=replace(replace(gngservice_admin.commute_holiday.user_id,'.',''),'_','')),
        (select 
                gngservice_goms.project_info.project_no 
            from 
                gngservice_goms.project_info 
                inner join gngservice_goms.project_history 
                    on gngservice_goms.project_info.project_no=gngservice_goms.project_history.project_no
                       and gngservice_goms.project_history.employee_idx=employee_idx
            where 
                gngservice_goms.project_info.project_code=com_id limit 1),
        start_date,end_date,uses_days,holiday_type,reason from gngservice_admin.commute_holiday;

delete from commute_holiday where employee_idx is null;

update commute_holiday set commute_holiday.project_no=(select project_no from project_history where project_history.employee_idx=commute_holiday.employee_idx order by start_date desc limit 1) where commute_holiday.project_no is null; 

delete from commute_holiday where project_no is null;
*/


	public function apiAction(){
		$vm= new JsonModel();

        if($this->params()->fromQuery("getreceiptimage")!=''){
            $imgname=$this->params()->fromQuery("getreceiptimage");
            if(file_exists($_SERVER['DOCUMENT_ROOT'].'/../data/receipt/'.$imgname)){
                $size = getimagesize($_SERVER['DOCUMENT_ROOT'].'/../data/receipt/'.$imgname);
                header('Content-Type: '.$size['mime']);
                header('Content-Length: '.filesize($_SERVER['DOCUMENT_ROOT'].'/../data/receipt/'.$imgname));
                readfile($_SERVER['DOCUMENT_ROOT'].'/../data/receipt/'.$imgname);
                exit;
            }
        }

		$r=$this->params()->fromRoute();
		$p=$this->params()->fromPost();
        $pa=[];
        foreach($p as $pk => $pv){
            $pa[$pk]=str_replace('#',"",str_replace('--',"",str_replace('""','"',str_replace("'","",stripslashes(strip_tags($pv))))));
        }
        $p=$pa;
        $config=$this->getServiceLocator()->get('config');

		$tbl=$this->getServiceLocator()->get('AttendanceTable');
		$commontbl=$this->getServiceLocator()->get('CommonTable');
		switch($p['action']){



            case "setcustomprojectinfo":
                if($p['user_id']==''){
                    $vm->result='error';
                    $vm->resultcode='NO user_id';
                    return $vm;
                }
                if($p['password']==''){
                    $vm->result='error';
                    $vm->resultcode='NO password';
                    return $vm;
                }
                if($p['com_id']==''){
                    $vm->result='error';
                    $vm->resultcode='NO com_id';
                    return $vm;
                }
                if($p['start_date']==''){
                    $vm->result='error';
                    $vm->resultcode='NO start_date';
                    return $vm;
                }
                if($p['end_date']==''){
                    $vm->result='error';
                    $vm->resultcode='NO end_date';
                    return $vm;
                }
                if($p['work_start_time']==''){
                    $vm->result='error';
                    $vm->resultcode='NO work_start_time';
                    return $vm;
                }
                if($p['work_end_time']==''){
                    $vm->result='error';
                    $vm->resultcode='NO work_end_time';
                    return $vm;
                }
                if($p['break_start_time']==''){
                    $vm->result='error';
                    $vm->resultcode='NO break_start_time';
                    return $vm;
                }
                if($p['break_end_time']==''){
                    $vm->result='error';
                    $vm->resultcode='NO break_end_time';
                    return $vm;
                }
                $res=$tbl->setCustomerProjectInfo($p);
                $vm->result=$res['status'];
                if($res['status']=='FAIL'){
                    $vm->error_reason=$res['errorcode'];
                }else{
                    $vm->data=$res['data'];
                }
                break;

            case "getcustomprojectinfo":
                if($p['user_id']==''){
                    $vm->result='error';
                    $vm->resultcode='NO user_id';
                    return $vm;
                }
                if($p['password']==''){
                    $vm->result='error';
                    $vm->resultcode='NO password';
                    return $vm;
                }
                if($p['com_id']==''){
                    $vm->result='error';
                    $vm->resultcode='NO com_id';
                    return $vm;
                }
                if($p['start_date']==''){
                    $vm->result='error';
                    $vm->resultcode='NO start_date';
                    return $vm;
                }
                if($p['end_date']==''){
                    $vm->result='error';
                    $vm->resultcode='NO end_date';
                    return $vm;
                }
                $res=$tbl->getCustomerProjectInfo($p);
                $vm->result=$res['status'];
                if($res['status']=='FAIL'){
                    $vm->error_reason=$res['errorcode'];
                }else{
                    $vm->data=$res['data'];
                }
                break;



            case "getapplicationhistory":
                //権限確認
                $this->chkOperationTeam();

                if($p['idx']==''){
                    $vm->result='error';
                    $vm->resultcode='NO id';
                    return $vm;
                }
                $res=$tbl->getapplicationhistory($p['idx']);
                $vm->result='0';
                $vm->row=$res;
                break;

            case "saveReceipt":
                if($p['user_id']==''){
                    $vm->result='error';
                    $vm->resultcode='NO user_id';
                    return $vm;
                }
                if($p['del_flg']!='y'){
                    if($p['kubun']==''){
                        $vm->result='error';
                        $vm->resultcode='NO kubun';
                        return $vm;
                    }
                    if($p['amount']==''){
                        $vm->result='error';
                        $vm->resultcode='NO amount';
                        return $vm;
                    }
                    if($p['idx']==''){
                        if($_FILES['receipt_photo']['error']!=0 || $_FILES['receipt_photo']['size']==0){
                            $vm->result='error';
                            $vm->resultcode='NO receipt_photo';
                            return $vm;
                        }
                    }
                    if($p['wdate']==''){
                        $vm->result='error';
                        $vm->resultcode='NO wdate';
                        return $vm;
                    }
                }
                $res=$tbl->setReceipt($p);
                if($res['execute_status']=='ok'){
                    $vm->result='0';
                    $vm->row=$res['list'];


                    $mastertbl=$this->getServiceLocator()->get('MasterTable');
                    $mq['idx']='2';
                    $paymentconsenter = $mastertbl->getNowPaymentmanagerInfo($mq);
                    $mailform=$tbl->getMailForm('otherbillpay_request');
                    $params=array(
                        'to'=>$paymentconsenter['company_mail'],
                        'title'=>$mailform['mail_title'],
                        'content'=>$mailform['mail_content'],
                        'sei'=>$res['name'],
                    );
                    $mail= new \Custom\MailSender();
                    $ress=$mail->mailsender($params);
                    // 20240405 選択した承認者にメールが届くように修正。
                    // $params=array(
                    //     'to'=>$config['receipt_receive_mail_2'],
                    //     'title'=>$mailform['mail_title'],
                    //     'content'=>$mailform['mail_content'],
                    //     'sei'=>$res['name'],
                    // );
                    // $mail= new \Custom\MailSender();
                    // $ress=$mail->mailsender($params);

                }else{
                    $vm->result='error';
                    $vm->resultcode=$res['error_code'];
                    return $vm;
                }
                break;
            case "getReceipt":
                if($p['user_id']==''){
                    $vm->result='error';
                    $vm->resultcode='NO user_id';
                    return $vm;
                }
                if($p['password']==''){
                    $vm->result='error';
                    $vm->resultcode='NO password';
                    return $vm;
                }
                $res=$tbl->getReceipt($p);
                if($res['execute_status']=='ok'){
                    $vm->result='0';
                    $vm->row=$res['list'];
                }else{
                    $vm->result='error';
                    $vm->resultcode=$res['error_code'];
                    return $vm;
                }                
                break;
            case "getReceiptHistory":
                if($p['idx']==''){
                    $vm->result='error';
                    $vm->resultcode='NO id';
                    return $vm;
                }
                $res=$tbl->getReceiptHistory($p['idx']);
                $vm->result='0';
                $vm->row=$res;
                break;
            case "setmemberinfo":


                break;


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

            case "getnotice":
                if($p['user_id']==''){
                    $vm->result='error';
                    $vm->resultcode='NO USER ID';
                    return $vm;
                }

                $res=$commontbl->getNotice($p);
                $items=[];
                foreach($res as $r){
                    $item['idx']=$r['notice_no'];
                    $item['reg_date']=date("Y-m-d H:i:s",strtotime($r['notice_date']));
                    $item['pub_date']=date("Y-m-d H:i:s",strtotime($r['publish_date']));
                    $item['end_date']=date("Y-m-d H:i:s",strtotime($r['validate_date']));
                    $item['title']=$r['notice_title'];
                    $item['content']=$r['notice_detail'];
                    $item['del_flag']=$r['record_status'];
                    $item['read_flag']=$r['confirm_status'];
                    $items[]=$item;
                }
                $vm->result='0';
                $vm->items=$items;
                break;
            case "setnoticestatus":
                if($p['user_id']==''){
                    $vm->result='error';
                    $vm->resultcode='NO USER ID';
                    return $vm;
                }
                if($p['idx']==''){
                    $vm->result='error';
                    $vm->resultcode='NO NOTICE IDX';
                    return $vm;
                }

                $res=$commontbl->setNoticeStatus($p);
                if($res){
                    $vm->result='0';
                }else{
                    $vm->result='1';
                    $vm->resultcode='NO SAVED (NO DATA, NO PERMISSION)';
                }
                break;

            case "mySalary":
                $tbl->tester_logger('appLogin');

                if($p['user_id']==''){
                    $vm->result='error';
                    $vm->resultcode='NO user_id';
                    return $vm;
                }
                if($p['password']==''){
                    $vm->result='error';
                    $vm->resultcode='NO password';
                    return $vm;
                }

                $data = $tbl->getMySalaryInfo($p);
                if($data['status']=='FAIL'){
                    $vm->result='error';
                    $vm->resultcode='NOT AUTHENICATE EMPLOYEE';
                    return $vm;
                }

                $pvm = new ViewModel();

                $pvm->info = $data['info'];
                $pvm->data = $data['data'];

                $this->layout("layout/nolayout");
                $pvm->setTemplate("attendance/salary/salary_list");
                return $pvm;



            case "appLogin":
                $tbl->tester_logger('appLogin');

                $now_version=$tbl->getVersion($p);
                $ae=explode(".",$now_version['version']);
                $last_ver=$ae[sizeof($ae)-1];
                $ae=explode(".",$p['app_version']);
                $app_ver=$ae[sizeof($ae)-1];
                /* APP VERSION LOGIN CHECK */
                if($last_ver>$app_ver){
                    $vm->result=3;
                }else{
                    $check=$tbl->checkAttendanceAppLogin($p);
                    if($check['employee']['employee_name']!=''){
                        $vm->result=0;
                        /* 20240327 황과장 작업에 버그가 많아 $check['employee']['consenter']['payment_consenter']를
                        $check['employee']['payment_consenter']안으로 이동해줌. */
                        $check['employee']['payment_consenter'] = $check['employee']['consenter']['payment_consenter'];
                        unset($check['employee']['consenter']['payment_consenter']);

                        $vm->employee=$check['employee'];
                        $vm->employee_company=$check['employee_company'];
                        $vm->holidays=$check['holidays'];
                        if(@sizeof($check['work_company'])==0){
                            $vm->result=2;
                        }else{
                            $vm->work_company=$check['work_company'];
                        }
                    }else{
                        $vm->result=1;
                    }
                }
            break;
            case "changePassword":
                $check=$tbl->checkAttendanceSimple($p);
                if($check['employee_idx']!=''){
                    $tbl->updateAttandancePassword($p);
                    $vm->result=0;
                }else{
                    $vm->result=1;
                }
            break;

            case "loadWorkRecord":
                $rows=$tbl->loadWorkRecord($p);
                if(!is_array($rows)){
                    $vm->result=1;
                }else{
                    $vm->result=0;
                    $itms=[];
                    foreach($rows as $r){
                        $ar=[];
                        if($r['idx']!=''){
                            $ar['idx']=$r['idx'];
                            $ar['date']=$r['reg_date'];
                            $ar['action']=$r['action'];
                            $ar['time']=$r['time'];
                            $ar['com_id']=$r['com_id'];
                            $ar['location']=$r['location'];
                            $ar['lat']=$r['lat'];
                            $ar['lon']=$r['lon'];
                            $ar['reason']=$r['reason'];
                            if($r['action']=='2'){
                                $ar['work_time']=$r['work_time'];
                            }
                            $itms[]=$ar;
                        }
                    }
                    /* 2023-04-24 現場ごとの報告を削除するため com_id を削除 */
                    $vm->editable=($tbl->getConsentEditable($p)==true)?"yes":"no";
                    /*
                    if($p['com_id']!=''){
                        $vm->editable=($tbl->getConsentEditable($p)==true)?"yes":"no";
                    }
                    */
                    $vm->items=$itms;
                }
            break;
            case "editWorkRecord":
                $res=$tbl->editWorkRecord($p);
                if($res['status']=="OK"){
                    $vm->result=0;
                    $vm->idx=$res['idx'];
                    if($res['work_time']!=''){
                        $vm->work_time=$res['work_time'];
                    }
                }else{
                    $vm->result=1;
                    $vm->error_reason=$res['error_code'];
                }
            break;
            case "editWorkRecord2024":
                $vm->result=$tbl->editWorkRecord2024($p);
            break;
            case "loadWorkRecord2024":
                /* 2023-04-24 現場ごとの報告を削除するため com_id を削除 */
                $vm->editable=($tbl->getConsentEditable($p)==true)?"yes":"no";
                $vm->result=$tbl->loadWorkRecord2024($p);
            break;
            case "today":
                $res=$tbl->getToday($p);
                if($res==false && !is_array($res)){
                    $vm->result=1;
                }else{
                    $vm->result=0;
                    if($res['today']!=''){
                        $vm->today=$res['today'];
                    }
                    if($res['yesterday']!=''){
                        $vm->yesterday=$res['yesterday'];
                    }
                }
            break;

            case "loadTicket":
                $check=$tbl->getAttandanceTickets($p);
                if($check['user']['employee_idx']==''){
                    $vm->result=1;
                }else{
                    $cc=[];
                    $vm->result=0;
                    foreach($check['ticket'] as $c){
                        $c['reg_date']=date("YmdHis",strtotime($c['reg_date']));
                        $cc[]=$c;
                    }
                    $vm->items=$cc;
                }
            break;
            case "editTicket":
                if($_FILES['ticket_img']['tmp_name']){
                    if(!is_dir($_SERVER['DOCUMENT_ROOT'].'/../data/attendance/')){
                        mkdir($_SERVER['DOCUMENT_ROOT'].'/../data/attendance/');
                    }
                    if(!is_dir($_SERVER['DOCUMENT_ROOT'].'/../data/attendance/'.substr($p['reg_date'],0,4))){
                        mkdir($_SERVER['DOCUMENT_ROOT'].'/../data/attendance/'.substr($p['reg_date'],0,4));
                    }
                    if(!is_dir($_SERVER['DOCUMENT_ROOT'].'/../data/attendance/'.substr($p['reg_date'],0,4)."/".substr($p['reg_date'],4,2))){
                        mkdir($_SERVER['DOCUMENT_ROOT'].'/../data/attendance/'.substr($p['reg_date'],0,4)."/".substr($p['reg_date'],4,2));
                    }

                    @unlink($_SERVER['DOCUMENT_ROOT'].'/../data/attendance/'.substr($p['reg_date'],0,4)."/".substr($p['reg_date'],4,2)."/".$p['reg_date']);
                    move_uploaded_file($_FILES['ticket_img']['tmp_name'], $_SERVER['DOCUMENT_ROOT'].'/../data/attendance/'.substr($p['reg_date'],0,4)."/".substr($p['reg_date'],4,2)."/".$p['reg_date']);
                    $p['img_url']='/attendance/ticketview?pk='.$p['reg_date'];
                }

                $idx=$tbl->editAttandanceTicket($p);
                if($idx==false){
                    $vm->result=1;
                }else{
                    $vm->result=0;
                    $vm->idx=$idx;
                }
            break;
            case "saveTicketFiles":
                switch($p['type']){
                    case'insert':
                        if(!is_dir($_SERVER['DOCUMENT_ROOT'].'/../data/attendance/')){
                            mkdir($_SERVER['DOCUMENT_ROOT'].'/../data/attendance/');
                        }
                        if(!is_dir($_SERVER['DOCUMENT_ROOT'].'/../data/attendance/'.substr($p['primarykey'],0,4))){
                            mkdir($_SERVER['DOCUMENT_ROOT'].'/../data/attendance/'.substr($p['primarykey'],0,4));
                        }
                        if(!is_dir($_SERVER['DOCUMENT_ROOT'].'/../data/attendance/'.substr($p['primarykey'],0,4)."/".substr($p['primarykey'],4,2))){
                            mkdir($_SERVER['DOCUMENT_ROOT'].'/../data/attendance/'.substr($p['primarykey'],0,4)."/".substr($p['primarykey'],4,2));
                        }

                        if($_FILES['ticketfile']['tmp_name']!=''){
                            @unlink($_SERVER['DOCUMENT_ROOT'].'/../data/attendance/'.substr($p['primarykey'],0,4)."/".substr($p['primarykey'],4,2)."/".$p['primarykey']);
                            move_uploaded_file($_FILES['ticketfile']['tmp_name'], $_SERVER['DOCUMENT_ROOT'].'/../data/attendance/'.substr($p['primarykey'],0,4)."/".substr($p['primarykey'],4,2)."/".$p['primarykey']);
                            $vm->result='/attendance/ticketview?pk='.$p['primarykey'];
                        }else{
                            $vm->result='error';
                            $vm->resultcode='NOT_UPLOADED_FILE';
                        }
                        break;
                    case"delete":
                            unlink($_SERVER['DOCUMENT_ROOT'].'/../data/attendance/'.substr($p['primarykey'],0,4)."/".substr($p['primarykey'],4,2)."/".$p['primarykey']);
                            $vm->result='success';
                        break;
                    default:
                            $vm->result='error';
                            $vm->resultcode='NONE_EXISTS_SERVER_FILE';
                        break;
                }
            break;

            case "loadHoliday":
                $check=$tbl->getAttandanceHolidays($p);
                if($check['user']['employee_idx']==''){
                    $vm->result=1;
                }else{
                    $cc=[];
                    $vm->result=0;
                    foreach($check['holiday'] as $c){
                        $cc[]=$c;
                    }
                    $remain['prevyear_total']=($check['remain_holidays']['holidays_prevyear']=='')?0:$check['remain_holidays']['holidays_prevyear'];
                    $remain['prevyear_used']=($check['remain_holidays']['holidays_prevyear_used']=='')?0:$check['remain_holidays']['holidays_prevyear_used'];
                    $remain['thisyear_total']=($check['remain_holidays']['holidays']=='')?0:$check['remain_holidays']['holidays'];
                    $remain['thisyear_used']=($check['remain_holidays']['holidays_used']=='')?0:$check['remain_holidays']['holidays_used'];
                    $vm->remain=$remain;
                    $vm->items=$cc;
                }
            break;
            case "editHoliday":
                $res=$tbl->editAttandanceHolidays($p);
                if($res['status']==false){
                    $vm->result=1;
                }else{
                    if($res['status']=='not_modify'){
                        $vm->result=2;
                    }else{
                        $vm->result=0;
                        $vm->idx=$res['idx'];
                    }
                }
            break;
            case "calcHoliday":
                $day=$commontbl->calcAttandanceHolidays($p);
                if($day==false){
                    $vm->result=1;
                }else{
                    $vm->result=0;
                    $vm->day=$day;
                }
            break;

            case "holidayTypeMaster":
                $data=$commontbl->getHolidayTypeMaster();
                if($data==false){
                    $vm->result=1;
                }else{
                    $vm->result=0;
                    $vm->data=$data;
                }
            break;

            case "loadExpense":
                $check=$tbl->getAttandanceExpense($p);
                if($check['user']['employee_idx']==''){
                    $vm->result=1;
                }else{
                    $cc=[];
                    $vm->result=0;
                    foreach($check['expense'] as $c){
                        $cc[]=$c;
                    }
                    $vm->items=$cc;
                }
            break;
            case "editExpense":
                if($_FILES['ticket_img']['tmp_name']){
                    if(!is_dir($_SERVER['DOCUMENT_ROOT'].'/../data/attendance/')){
                        mkdir($_SERVER['DOCUMENT_ROOT'].'/../data/attendance/');
                    }
                    if(!is_dir($_SERVER['DOCUMENT_ROOT'].'/../data/attendance/'.substr($p['reg_date'],0,4))){
                        mkdir($_SERVER['DOCUMENT_ROOT'].'/../data/attendance/'.substr($p['reg_date'],0,4));
                    }
                    if(!is_dir($_SERVER['DOCUMENT_ROOT'].'/../data/attendance/'.substr($p['reg_date'],0,4)."/".substr($p['reg_date'],4,2))){
                        mkdir($_SERVER['DOCUMENT_ROOT'].'/../data/attendance/'.substr($p['reg_date'],0,4)."/".substr($p['reg_date'],4,2));
                    }

                    @unlink($_SERVER['DOCUMENT_ROOT'].'/../data/attendance/'.substr($p['reg_date'],0,4)."/".substr($p['reg_date'],4,2)."/".$p['reg_date']);
                    move_uploaded_file($_FILES['ticket_img']['tmp_name'], $_SERVER['DOCUMENT_ROOT'].'/../data/attendance/'.substr($p['reg_date'],0,4)."/".substr($p['reg_date'],4,2)."/".$p['reg_date']);
                    $p['img_url']='/attendance/ticketview?pk='.$p['reg_date'];
                }
                $idx=$tbl->editAttandanceExpense($p);
                if($idx==false){
                    $vm->result=1;
                }else{
                    $vm->result=0;
                    $vm->idx=$idx;
                }
            break;

            case "saveExpenseFiles":
                switch($p['type']){
                    case'insert':
                        if(!is_dir($_SERVER['DOCUMENT_ROOT'].'/../data/attendance/')){
                            mkdir($_SERVER['DOCUMENT_ROOT'].'/../data/attendance/');
                        }
                        if(!is_dir($_SERVER['DOCUMENT_ROOT'].'/../data/attendance/'.substr($p['primarykey'],0,4))){
                            mkdir($_SERVER['DOCUMENT_ROOT'].'/../data/attendance/'.substr($p['primarykey'],0,4));
                        }
                        if(!is_dir($_SERVER['DOCUMENT_ROOT'].'/../data/attendance/'.substr($p['primarykey'],0,4)."/".substr($p['primarykey'],4,2))){
                            mkdir($_SERVER['DOCUMENT_ROOT'].'/../data/attendance/'.substr($p['primarykey'],0,4)."/".substr($p['primarykey'],4,2));
                        }

                        if($_FILES['ticketfile']['tmp_name']!=''){
                            @unlink($_SERVER['DOCUMENT_ROOT'].'/../data/attendance/'.substr($p['primarykey'],0,4)."/".substr($p['primarykey'],4,2)."/".$p['primarykey']);
                            move_uploaded_file($_FILES['ticketfile']['tmp_name'], $_SERVER['DOCUMENT_ROOT'].'/../data/attendance/'.substr($p['primarykey'],0,4)."/".substr($p['primarykey'],4,2)."/".$p['primarykey']);
                            $vm->result='/attendance/ticketview?pk='.$p['primarykey'];
                        }else{
                            $vm->result='error';
                            $vm->resultcode='NOT_UPLOADED_FILE';
                        }
                        break;
                    case"delete":
                            unlink($_SERVER['DOCUMENT_ROOT'].'/../data/attendance/'.substr($p['primarykey'],0,4)."/".substr($p['primarykey'],4,2)."/".$p['primarykey']);
                            $vm->result='success';
                        break;
                    default:
                            $vm->result='error';
                            $vm->resultcode='NONE_EXISTS_SERVER_FILE';
                        break;
                }
            break;





			case 'search_employee_no':
				$return=$tbl->searchEmployeeNo($this->params()->fromPost('employee_no'));
				$vm->return=$return;
				break;





		}
		return $vm;

	}


















    public function ticketviewAction(){
        $g=$this->params()->fromQuery();
        if($g['pk']!=''){
            if(is_file($_SERVER['DOCUMENT_ROOT'].'/../data/attendance/'.substr($g['pk'],0,4)."/".substr($g['pk'],4,2)."/".$g['pk'])){

                header("Content-Type: application/octet-stream");
                header("Pragma: no-cache");
                header("Expires: 0");
                header("Content-Disposition: attachment; filename=".$g['pk']);


                readfile($_SERVER['DOCUMENT_ROOT'].'/../data/attendance/'.substr($g['pk'],0,4)."/".substr($g['pk'],4,2)."/".$g['pk']);
            }else{
                echo "ERROR";
            }
        }
        exit;
    }

    public function logmemberAction(){
        $this->loginCheck();
        $config=$this->getServiceLocator()->get('config');
        $tbl=$this->getServiceLocator()->get('ResourcesTable');
        $atttbl=$this->getServiceLocator()->get('AttendanceTable');

        $p=$this->params()->fromPost();
        $q=$this->params()->fromQuery();
        $r=$this->params()->fromRoute();
        $vm=new ViewModel();
        if($q['dates']==''){
            $q['dates']=date("Y-m");
        }
        $atttbl->getHolidayJsonCalendar();
        $vm->dates=$q['dates'];
        $vm->employee_idx=$q['employee_idx'];
        $vm->attendancelist=$atttbl->getAttendanceListMember($q);
//        echo "<pre>";print_r($vm->attendancelist);echo "</pre>";
//        exit;

        $this->layout()->setVariables(array('config'=>$config));
        $vm->setTemplate("attendance/list/log_member");
        return $vm;
    }

    public function logmember2024Action(){
        $this->loginCheck();
        $config=$this->getServiceLocator()->get('config');
        $tbl=$this->getServiceLocator()->get('ResourcesTable');
        $atttbl=$this->getServiceLocator()->get('AttendanceTable2');

        $p=$this->params()->fromPost();
        $q=$this->params()->fromQuery();
        $r=$this->params()->fromRoute();
        $vm=new ViewModel();
        if($q['dates']==''){
            $q['dates']=date("Y-m");
        }
        $atttbl->getHolidayJsonCalendar();
        $vm->dates=$q['dates'];
        $vm->employee_idx=$q['employee_idx'];
        $vm->attendancelist=$atttbl->getAttendanceListMember2024($q);
        $vm->monthlyresult=$atttbl->getAttendanceResult2024($q);
        $vm->employeeinfo=$tbl->getEmployeeInfo($q['employee_idx']);
        // print_r($vm->employeeinfo);

//        echo "<pre>";print_r($vm->attendancelist);echo "</pre>";
       // exit;

        $this->layout()->setVariables(array('config'=>$config));
        $vm->setTemplate("attendancev2/list/log_member_2024");
        return $vm;
    }


    public function logmemberyearlyAction(){
        $this->loginCheck();
        $config=$this->getServiceLocator()->get('config');
        $tbl=$this->getServiceLocator()->get('ResourcesTable');
        $atttbl=$this->getServiceLocator()->get('AttendanceTable');

        $p=$this->params()->fromPost();
        $q=$this->params()->fromQuery();
        $r=$this->params()->fromRoute();
        $vm=new ViewModel();
        if($q['dates']==''){
            $q['dates']=date("Y");
        }
        $atttbl->getHolidayJsonCalendar();
        $vm->dates=$q['dates'];
        $vm->employee_idx=$q['employee_idx'];
        $vm->attendancelist=$atttbl->getAttendanceListMemberYearly($q);

        $this->layout()->setVariables(array('config'=>$config));
        $vm->setTemplate("attendance/list/log_member_yearly");
        return $vm;
    }






	public function logdailyAction(){
		$this->loginCheck();
		$config=$this->getServiceLocator()->get('config');
        $tbl=$this->getServiceLocator()->get('ResourcesTable');
        $atttbl=$this->getServiceLocator()->get('AttendanceTable');

		$p=$this->params()->fromPost();
		$q=$this->params()->fromQuery();
		$r=$this->params()->fromRoute();
		$vm=new ViewModel();
        if($q['dates']==''){
            $q['dates']=date("Y-m-d");
        }
        $atttbl->getHolidayJsonCalendar();
        $vm->dates=$q['dates'];
        if($q['sort']==''){$q['sort']='name_asc';}
        $vm->sort=$q['sort'];
        $vm->search_key=str_replace("'",'"',$q['search_key']);
        $vm->attendancelist=$atttbl->getAttendanceList($q);

		$this->layout()->setVariables(array('config'=>$config));
		$vm->setTemplate("attendance/list/log_daily");
		return $vm;
	}
    public function logdaily2024Action(){
        $this->loginCheck();
        $config=$this->getServiceLocator()->get('config');
        $tbl=$this->getServiceLocator()->get('ResourcesTable');
        $atttbl=$this->getServiceLocator()->get('AttendanceTable2');

        $p=$this->params()->fromPost();
        $q=$this->params()->fromQuery();
        $r=$this->params()->fromRoute();
        $vm=new ViewModel();
        if($q['dates']==''){
            $q['dates']=date("Y-m-d");
        }
        $atttbl->getHolidayJsonCalendar();
        $vm->dates=$q['dates'];
        if($q['sort']==''){$q['sort']='depart_asc';}
        $vm->sort=$q['sort'];
        if (!isset($q['sibori'])) {$q['sibori'] = 'only_employeer';}
        $vm->sibori=$q['sibori'];
        $vm->search_key=str_replace("'",'"',$q['search_key']);
        $vm->attendancelist=$atttbl->getAttendanceList2024($q);

        $this->layout()->setVariables(array('config'=>$config));
        $vm->setTemplate("attendancev2/list/log_daily_2024");
        return $vm;
    }

    public function logmonthlyAction(){
        $this->loginCheck();
        $config=$this->getServiceLocator()->get('config');
        $tbl=$this->getServiceLocator()->get('ResourcesTable');
        $atttbl=$this->getServiceLocator()->get('AttendanceTable');

        $p=$this->params()->fromPost();
        $q=$this->params()->fromQuery();
        $r=$this->params()->fromRoute();
        $vm=new ViewModel();
        if($q['dates']==''){
            $q['dates']=date("Y-m");
        }
        $atttbl->getHolidayJsonCalendar();
        $vm->dates=$q['dates'];
        if($q['sort']==''){$q['sort']='name_asc';}
        $vm->sort=$q['sort'];
        $vm->search_key=str_replace("'",'"',$q['search_key']);
        $vm->attendancelist=$atttbl->getAttendanceListMonthly($q);

        $this->layout()->setVariables(array('config'=>$config));
        $vm->setTemplate("attendance/list/log_monthly");
        return $vm;
    }
    public function logmonthly2024Action(){
        $this->loginCheck();
        $config=$this->getServiceLocator()->get('config');
        $tbl=$this->getServiceLocator()->get('ResourcesTable');
        $atttbl=$this->getServiceLocator()->get('AttendanceTable2');

        $p=$this->params()->fromPost();
        $q=$this->params()->fromQuery();
        $r=$this->params()->fromRoute();
        $vm=new ViewModel();
        if($q['dates']==''){
            $q['dates']=date("Y-m");
        }

        if($p['employee_idx']){
            $qa['dates']=$q['dates'];
            $qa['employee_idx']=$p['employee_idx'];
            $this->kinmuhyou($qa);
            exit;
        }


        $atttbl->getHolidayJsonCalendar();
        $vm->dates=$q['dates'];
        if($q['sibori']==''){$q['sibori']='';}
        $vm->sibori=$q['sibori'];
        if($q['sort']==''){$q['sort']='depart_asc';}
        $vm->sort=$q['sort'];
        $vm->search_key=str_replace("'",'"',$q['search_key']);
        $vm->attendancelist=$atttbl->getAttendanceListMonthly202404($q);

        $this->layout()->setVariables(array('config'=>$config));
        $vm->setTemplate("attendancev2/list/log_monthly_2024");
        return $vm;
    }


    public function toviewtime($time){
        $h = substr($time,0,2);
        $m = substr($time,2,2);
        $s = substr($time,-2,2);
        if($h=='' && $m==''){
            return "";
        }else{
            return $h.":".$m;
        }
    }
    public function tocalctime($time){
        $h = substr("0".(floor($time/60)),-3,3);
        if(strlen($h)>2 && substr($h,0,1)=="0"){
            $h=substr($h,-2,2);
        }
        $m = substr("0".($time - ($h*60)),-2,2);

        if($h=='00' && $m=='00'){
            return "";
        }else{
            return $h.":".$m;
        }
    }

    public function kinmuhyou($qa){
        $config=$this->getServiceLocator()->get('config');
        $tbl=$this->getServiceLocator()->get('ResourcesTable');
        $atttbl=$this->getServiceLocator()->get('AttendanceTable2');

        if($q['dates']==''){
            $q['dates']=date("Y-m");
        }
        $atttbl->getHolidayJsonCalendar();
        $q['dates'] = $qa['dates'];


        $rand="GNG".rand(1111111,9999999);

        foreach($qa['employee_idx'] as $qemp){

            unset($data);

            $q['employee_idx']=$qemp;
            $attendancelist=$atttbl->getAttendanceListMember2024($q);
            $monthlyresult=$atttbl->getAttendanceResult2024($q);
            $employeeinfo=$tbl->getEmployeeInfo($q['employee_idx']);



            $html=file_get_contents($_SERVER['DOCUMENT_ROOT'].'/../module/AttendanceV2/view/attendancev2/forms/kinmuhyou.phtml');


            $data['kinmu_year'] = substr($q['dates'],0,4);
            $data['kinmu_month'] = substr($q['dates'],-2,2);
            $data['employee_idx'] = $q['employee_idx'];
            $data['depart_name'] = $employeeinfo['depart_name'];
            $data['position_name'] = $employeeinfo['position_name'];
            $data['employee_name_kanji_1'] = $employeeinfo['data1']['employee_name_kanji_1'];
            $data['employee_name_kanji_2'] = $employeeinfo['data1']['employee_name_kanji_2'];



            $yobi = array("日","月","火","水","木","金","土");

            $default_daily_work_mins = 8*60;
            $data['paid_holiday']=$monthlyresult['paid_vac_days'];
            $holidays=$monthlyresult['work_in_holiday_days'];
            $data['need_working_day']=$monthlyresult['required_work_days'];
            $data['need_working_day_start']=($data['need_working_day']*8);
            $data['need_working_day_end']=($data['need_working_day']*8+(20));
            $data['working_day']=$monthlyresult['work_days'];
            $data['not_working_day']=$monthlyresult['absence_days'];
            $data['early_day']=$monthlyresult['early_out'];
            $data['late_day']=$monthlyresult['late_days'];
            $data['telework_day']=$monthlyresult['work_days_home'];
            $data['work_time_mins'] = $this->tocalctime($monthlyresult['work_time_mins']);

            $data['in_legal_overtime_mins']=$monthlyresult['required_work_days'];
            $data['out_legal_overtime_mins']=$this->tocalctime($monthlyresult['overwork_time_mins']);
            $data['night_overtime_mins']=$this->tocalctime($monthlyresult['night_overwork_time_mins']);
            $data['holiday_overtime_mins']=$this->tocalctime($monthlyresult['holiday_overtime_mins']);
            $data['legal_holiday_overtime_mins']=$this->tocalctime($monthlyresult['legal_holiday_overtime_mins']);
            $data['holiday_night_overtime_mins']=$this->tocalctime($monthlyresult['night_overwork_time_in_holiday_mins']);

            $data['paid_holiday_mins'] = $this->tocalctime($monthlyresult['paid_holiday_mins']);
            $data['total_paid_mins'] = $this->tocalctime($monthlyresult['total_paid_mins']);


            $data['estimate_prj_startdate']=date("Y/m/d",strtotime($data['estimate_prj_startdate']));


            $file = ($_SERVER['DOCUMENT_ROOT']."/member_face/".$data['employee_idx']);
            $fileinfo=@getimagesize($file);
            if(!$fileinfo){
                $file = ($_SERVER['DOCUMENT_ROOT']."/img/user_profile.png");
                $fileinfo=@getimagesize($file);
            }
            switch($fileinfo['mime']){
                case "image/png": $im = @imagecreatefrompng($file); break;
                case "image/gif": $im = @imagecreatefromgif($file); break;
                case "image/jpg": case "image/jpeg": $im = imagecreatefromjpeg($file); break;
            }
            $x=150; $y=100; // my final thumb
            $ratio_thumb=$x/$y; // ratio thumb

            list($xx, $yy) = $fileinfo; // original size
            $ratio_original=$xx/$yy; // ratio original

            if ($ratio_original>=$ratio_thumb) {
                $yo=$yy; 
                $xo=ceil(($yo*$x)/$y);
                $xo_ini=ceil(($xx-$xo)/2);
                $xy_ini=0;
            } else {
                $xo=$xx; 
                $yo=ceil(($xo*$y)/$x);
                $xy_ini=ceil(($yy-$yo)/2);
                $xo_ini=0;
            }
            $img = imagecreatetruecolor($x, $y);
            imagesavealpha( $img, true );
            $rgb = imagecolorallocatealpha( $img, 0, 0, 0, 127 );
            imagefill( $img, 0, 0, $rgb );

            imagecopyresampled($img, $im, 0, 0, $xo_ini, $xy_ini, $x, $y, $xo, $yo);
            ob_start();
            imagepng($img);
            $imgx=ob_get_contents();
            ob_end_clean();
            $img = $imgx;

// /img/user_profile.png


            $image_data = 'data:image/png' . ';base64,' . base64_encode($img);
            $data['faceimg']=$image_data;



            $holidaywork_day=0;

            $t1=explode("{{list_start}}",$html);
            $t2=explode("{{list_end}}",$t1[1]);
            $tx=$t2[0];
            $txxx=''; $tot=0;
            $i=1;
            foreach($attendancelist as $l){
                // print_r($l);
                if(date("Y-m",strtotime($q['dates']."-".substr("0".$i,-2,2)))!=$q['dates']){
                    continue;
                }

                $tnew=$tx;
                if($l['rowspan']=='2'){
                    $rs = "style='vertical-align:middle;' rowspan='2'";
                }else{
                    $rs = "";
                }
                $tnew=str_replace("{{list_rowspan}}",$rs,$tnew);

                if($l['legal_holiday_overtime_mins']!=0){
                    $holidaywork_day++;
                }


                $td_color="";
                if(date('w', strtotime($q['dates']."-".substr("0".$i,-2,2)." 01:01:01"))==6){
                    $td_color="<span style='color:blue;'>";
                }
                if(date('w', strtotime($q['dates']."-".substr("0".$i,-2,2)." 01:01:01"))==0){
                    $td_color="<span style='color:red;'>";
                }
                if($l['govholiday']!=''){
                    $td_color="<span style='color:red;'>";
                }
                if($l['member_holiday']!=''){
                    $td_color="<span style='color:blue;'>";
                }
                $tnew=str_replace("{{td_color}}",$td_color,$tnew);

                $tnew=str_replace("{{td_day}}",intval(date('d', strtotime($q['dates']."-".substr("0".$i,-2,2)." 01:01:01"))),$tnew);
                $tnew=str_replace("{{td_yobi}}",($yobi[date('w', strtotime($q['dates']."-".substr("0".$i,-2,2)." 01:01:01"))]),$tnew);


                $addreason = false;
                $ads = "";
                if($l['holiday']['holiday_type']!=''){
                    $addreason = true;
                    $ads="<span style='color:blue;'>";

                    switch($l['holiday']['holiday_type']){
                        case "10": $ads.="有給休暇";break;
                        case "11": $ads.="午前半休";break;
                        case "12": $ads.="午後半休";break;
                        case "20": $ads.="夏休み";break;
                        case "21": $ads.="創立記念日";break;
                        case "30": $ads.="特別休暇（結婚）";break;
                        case "31": $ads.="特別休暇（妻の出産）";break;
                        case "32": $ads.="特別休暇（親族死亡）";break;
                        case "33": $ads.="特別休暇（在留資格取得）";break;
                        case "40": $ads.="代休";break;
                        case "41": $ads.="振替休日";break;
                        case "80": $ads.="休暇";break;
                        case "81": $ads.="午前半休";break;
                        case "82": $ads.="午後半休";break;
                        case "99": echo "その他の休暇";break;
                        case "100": echo "その他の休暇";break;
                        case "101": echo "その他の休暇";break;    
                        default: $ads.="その他";break;
                    }
                    $ads.="</span>";
                }
                if($l['is_late']=='y'){
                    $addreason = true;
                    $ads.="<span style='color:red;'>遅刻</span>";
                }
                if($l['is_early']=='y'){
                    $addreason = true;
                    $ads.="<span style='color:red;'>早退</span>";
                }
                if($l['govholiday']!='' && $l['start_at']!=''){
                    $addreason = true;
                    $ads.="<span style='color:red;'>休日出勤</span>";
                }
                if($l['start_at']!='' && $addreason==false){
                    $ads.="出勤";
                }
                $tnew=str_replace("{{ads_type}}",$ads,$tnew);

                $tnew=str_replace("{{start_at}}",$this->toviewtime($l['start_at']),$tnew);
                $tnew=str_replace("{{end_at}}",$this->toviewtime($l['end_at']),$tnew);
                $tnew=str_replace("{{rest_time_mins}}",$this->tocalctime($l['rest_time_mins']),$tnew);
                $tnew=str_replace("{{work_time_mins}}",$this->tocalctime($l['work_time_mins']),$tnew);

                $tnew=str_replace("{{in_legal_overtime_mins}}",$this->tocalctime($l['in_legal_overtime_mins']),$tnew);
                $tnew=str_replace("{{out_legal_overtime_mins}}",$this->tocalctime($l['out_legal_overtime_mins']),$tnew);
                $tnew=str_replace("{{night_overtime_mins}}",$this->tocalctime($l['night_overtime_mins']),$tnew);
                $tnew=str_replace("{{holiday_overtime_mins}}",$this->tocalctime($l['holiday_overtime_mins']),$tnew);
                $tnew=str_replace("{{legal_holiday_overtime_mins}}",$this->tocalctime($l['legal_holiday_overtime_mins']),$tnew);
                $tnew=str_replace("{{holiday_night_overtime_mins}}",$this->tocalctime($l['holiday_night_overtime_mins']),$tnew);

                $printdata = $l['holiday']['reason']." ".$l['reason'];
                if(mb_strlen(str_replace(" ","",$printdata),"UTF-8")>5){
                    $tnew=str_replace("{{print_data}}",mb_substr($printdata,0,5,"UTF-8")."…",$tnew);
                }else{
                    $tnew=str_replace("{{print_data}}",$printdata,$tnew);
                }

                $txxx.=$tnew;

                $i++;
            }

            $data['holidaywork_day']=$holidaywork_day;


            $html=$t1[0].$txxx.$t2[1];


            foreach($data as $k => $v){
                $html=str_replace("{{".$k."}}",$v,$html);
            }

            // print_r($html);

            $filename="【".date("Y年n月",strtotime($q['dates']."-01"))."】".$data['employee_name_kanji_1']." ".$data['employee_name_kanji_2']." 勤務表（認証番号：".$rand."）.pdf";
            $dompdf = new Dompdf();
            $dompdf->set_option("paperSize", "a4");
            $dompdf->set_option('defaultMediaType', 'all');
            $dompdf->set_option('isFontSubsettingEnabled', true);
            $dompdf->loadHtml($html, 'UTF-8');
            $dompdf->render();
            if(!is_dir($_SERVER['DOCUMENT_ROOT'] . "/../data/kinmuhyou")){
                mkdir($_SERVER['DOCUMENT_ROOT'] . "/../data/kinmuhyou");
            }
            if(!is_dir($_SERVER['DOCUMENT_ROOT'] . "/../data/kinmuhyou/".$q['dates'])){
                mkdir($_SERVER['DOCUMENT_ROOT'] . "/../data/kinmuhyou/".$q['dates']);
            }
            $f = fopen($_SERVER['DOCUMENT_ROOT'] . "/../data/kinmuhyou/".$q['dates'].'/'.$filename ,'w+');
            fwrite($f, $dompdf->output( array("compress" => 0)));
            fclose($f);

        }


        $filename="【".date("Y年n月",strtotime($q['dates']."-01"))."】勤務表.zip";
        $zip = new \ZipArchive;
        $zip->open($_SERVER['DOCUMENT_ROOT']."/../data/kinmuhyou/".$q['dates']."/".$filename, \ZipArchive::CREATE|\ZipArchive::OVERWRITE);
        $findfile = scandir($_SERVER['DOCUMENT_ROOT'].'/../data/kinmuhyou/'.$q['dates']."/");
        foreach($findfile as $f){
            if(strstr($f,$rand)){
                // echo $f."<br/>";
                $zip->addFile($_SERVER['DOCUMENT_ROOT'].'/../data/kinmuhyou/'.$q['dates']."/".$f,$f);
            }
        }
        $zip->close();


        $file_size = filesize($_SERVER['DOCUMENT_ROOT'].'/../data/kinmuhyou/'.$q['dates'].'/'.$filename);
        header("Content-Type: application/stream");
        header("Content-Length: ".$file_size);
        header("Content-Disposition: attachment; filename=".$filename);
        readfile($_SERVER['DOCUMENT_ROOT'].'/../data/kinmuhyou/'.$q['dates'].'/'.$filename);

        Header("Location: /attendance/v2/logmonthly_2024?dates=".$q['dates']);
        exit;
    }




    public function logyearlyAction(){
        $this->loginCheck();
        $config=$this->getServiceLocator()->get('config');
        $tbl=$this->getServiceLocator()->get('ResourcesTable');
        $atttbl=$this->getServiceLocator()->get('AttendanceTable');

        $p=$this->params()->fromPost();
        $q=$this->params()->fromQuery();
        $r=$this->params()->fromRoute();
        $vm=new ViewModel();
        if($q['dates']==''){
            $q['dates']=date("Y");
        }
        $atttbl->getHolidayJsonCalendar();
        $vm->dates=$q['dates'];
        if($q['sort']==''){$q['sort']='name_asc';}
        $vm->sort=$q['sort'];
        $vm->search_key=str_replace("'",'"',$q['search_key']);
        $vm->attendancelist=$atttbl->getAttendanceListYearly($q);

        $this->layout()->setVariables(array('config'=>$config));
        $vm->setTemplate("attendance/list/log_yearly");
        return $vm;
    }



	public function employeewriteAction(){
		$this->loginCheck();
		$config=$this->getServiceLocator()->get('config');
		$tbl=$this->getServiceLocator()->get('ResourcesTable');

		$p=$this->params()->fromPost();
		$q=$this->params()->fromQuery();
		$r=$this->params()->fromRoute();
		$vm=new ViewModel();

		$vm->master_visa=$tbl->getVisaMaster();
		$vm->last_employee_no=substr("000".(intval($tbl->getLastEmployeeNo())+1),-4,4);

		$vm->s=$_SESSION['adminInfo']['UW'];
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
			$_SESSION['adminInfo']['UW'][$k]=str_replace("\r","",str_replace("\n","",nl2br($v)));
		}

		$vm->s=$_SESSION['adminInfo']['UW'];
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
			$_SESSION['adminInfo']['UW'][$k]=str_replace("\r","",str_replace("\n","",nl2br($v)));
		}

		$vm->master_position=$tbl->getPositionMaster();
			$vm->s=$_SESSION['adminInfo']['UW'];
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

//		echo "<pre>";print_r($p);echo "</pre>";exit;
		foreach($p as $k => $v){
			$_SESSION['adminInfo']['UW'][$k]=str_replace("\r","",str_replace("\n","",nl2br($v)));
		}
		if($p['depart_4']==''){
			$_SESSION['adminInfo']['UW']['depart_4']='';
		}
		if($p['depart_3']==''){
			$_SESSION['adminInfo']['UW']['depart_3']='';
		}
		if($p['depart_2']==''){
			$_SESSION['adminInfo']['UW']['depart_2']='';
		}
		if($p['group_owner']==''){
			$_SESSION['adminInfo']['UW']['group_owner']='';	
		}
		if($p['team_manager']==''){
			$_SESSION['adminInfo']['UW']['team_manager']='';	
		}

//		echo "<pre>";print_r($_SESSION['adminInfo']['UW']);echo "</pre>";exit;

		$vm->all_group_master=$tbl->getAllGroupMaster();
		$vm->s=$_SESSION['adminInfo']['UW'];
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
				$_SESSION['adminInfo']['UW'][$k]=str_replace("\r","",str_replace("\n","",nl2br($v)));
			}
		}
		for($i=0;$i<5;$i++){
			$_SESSION['adminInfo']['UW']['mid_consent_id_'.($i+1)]=$p['mid_consent_id'][$i];
			$_SESSION['adminInfo']['UW']['mid_consent_group_'.($i+1)]=$p['mid_consent_group'][$i];
			$_SESSION['adminInfo']['UW']['mid_consent_name_'.($i+1)]=$p['mid_consent_name'][$i];
		}
		if($p['mid_consent_self']==''){
			$_SESSION['adminInfo']['UW']['mid_consent_self']='';
		}
		for($i=0;$i<5;$i++){
			$_SESSION['adminInfo']['UW']['last_consent_id_'.($i+1)]=$p['last_consent_id'][$i];
			$_SESSION['adminInfo']['UW']['last_consent_group_'.($i+1)]=$p['last_consent_group'][$i];
			$_SESSION['adminInfo']['UW']['last_consent_name_'.($i+1)]=$p['last_consent_name'][$i];
		}
		if($p['last_consent_self']==''){
			$_SESSION['adminInfo']['UW']['last_consent_self']='';
		}

//		echo "<pre>";print_r($_SESSION['adminInfo']['UW']);echo "</pre>";exit;

		$vm->all_live_project_master=$tbl->getAllLiveProjectMaster();
		$vm->s=$_SESSION['adminInfo']['UW'];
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
				$_SESSION['adminInfo']['UW'][$k]=str_replace("\r","",str_replace("\n","",nl2br($v)));
			}
		}

		for($i=0;$i<5;$i++){
			$_SESSION['adminInfo']['UW']['project_no_'.($i+1)]=$p['project_no_'.($i+1)];
		}

		$vm->all_live_project_master=$tbl->getAllLiveProjectMaster();
		$vm->s=$_SESSION['adminInfo']['UW'];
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

		$res=$tbl->saveEmployeeData($s);
		if($res){
			if($s['face_file']!=''){
				@mkdir($_SERVER['DOCUMENT_ROOT'].'/member_face/');
				$ep=explode("/upload_preview/",$s['face_file']);
				copy($_SERVER['DOCUMENT_ROOT']."/upload_preview/".$ep[1],$_SERVER['DOCUMENT_ROOT'].'/member_face/'.$res);
				unlink($_SERVER['DOCUMENT_ROOT']."/upload_preview/".$ep[1]);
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