<?php
namespace Batch\Controller;
 
use Zend\Mvc\Controller\AbstractActionController,
    Zend\Console\Request as ConsoleRequest;
use Zend\Mail\Storage\Imap;

class IndexController extends AbstractActionController
{


// chcp 65001

/*
매월 1일 배치 처리
00 00 1 * * /usr/bin/php ./public/index.php push concentsapply
00 00 1 * * /usr/bin/php ./public/index.php push birthdaypush        생일자 명단 공지사항 등록

매일 0시 배치 처리
00 00 * * * /usr/bin/php ./public/index.php push addholidayhistory
00 00 * * * /usr/bin/php ./public/index.php push deleteapplication

매시간 10분단위 배치 처리
* /10 * * * * /usr/bin/php ./public/index.php push pushall

매일 아침 9시에 배치 처리
00 09 * * * /usr/bin/php ./public/index.php push dailyConsentChecker
00 09 * * * /usr/bin/php ./public/index.php push birthdaygaitoupush        생일자 명단 공지사항 등록

*/

    public function gettokentestAction(){
        $push_tbl=$this->getServiceLocator()->get('Batch\Model\PushTable');
        print_r($push_tbl->getBadgeNums("songjeho@gngs.co.jp"));
        
    }
    public function testgetbirthAction(){
        $push_tbl=$this->getServiceLocator()->get('Batch\Model\PushTable');
        print_r($push_tbl->getBirthdayList());
        
    }


    public function birthdaypushAction(){
        $push_tbl=$this->getServiceLocator()->get('Batch\Model\PushTable');
        $restbl=$this->getServiceLocator()->get('ResourcesTable');
        $config=\Custom\Session\UserFunc::getConfig();

        set_time_limit(0);

        // PUSH
        // ~~様、お誕生日おめでとうございます！
        // 大変お疲れ様でした。これからも益々の
        // ご活躍をお祈り申し上げます。

        // NOTICE
        // 今月ハッピーバースデーのお知らせ
        // 今月お誕生日を迎えた社員です。お祝いしましょう。
        // 7/1 林〜〜
        // 7/17 金〜〜


        $request = $this->getRequest();
        if (!$request instanceof ConsoleRequest){
            throw new \RuntimeException('You can only use this action from a console!');
        }

        $list=$push_tbl->getBirthdayList();
        $req['action']='all';
        $req['notice_type']='0';
        $req['notice_title']=date("n").'月ハッピーバースデーのお知らせ';
        $comment="今月お誕生日を迎えた社員です。お祝いしましょう。\n\n";
        foreach($list as $l){
            $comment.=date("n/j",strtotime($l['birthday']))."    ".$l['employee_name_kanji_1']." ".$l['employee_name_kanji_2']."\n";
        }
        $req['notice_detail']=$comment;
        $req['notice_editor']='likedawn@gngs.co.jp';
        $req['notice_date']=date("Ymd090000");
        $req['publish_type']="time";
        $req['publish_date']=date("Ymd090000");
        $req['validate_date']=date("Ymd090000",time()+60*60*24*90);
        $req['push_send']='y';
        $req['record_status']='0';
        $req['record_update_date']=date("YmdHis");

        if($push_tbl->setBirthdayNotice($req)){
            echo "OK";
        }else{
            echo "NO";
        }
    }





    public function birthdaygaitoupushAction(){
        $push_tbl=$this->getServiceLocator()->get('Batch\Model\PushTable');
        $restbl=$this->getServiceLocator()->get('ResourcesTable');
        $config=\Custom\Session\UserFunc::getConfig();

        set_time_limit(0);

        // PUSH
        // ~~様、お誕生日おめでとうございます！
        // 

        $request = $this->getRequest();
        if (!$request instanceof ConsoleRequest){
            throw new \RuntimeException('You can only use this action from a console!');
        }

        $list=$push_tbl->getBirthdayToday();

        foreach($list as $l){
            $req['action']='self';
            $req['notice_type']='0';
            $req['self_idx']=$l['employee_idx'];
            $req['notice_title']=$l['employee_name_kanji_1']."様、お誕生日おめでとうございます！";
            $comment="大変お疲れ様でした。\nこれからも益々のご活躍をお祈り申し上げます。";
            $req['notice_detail']=$comment;
            $req['notice_editor']='likedawn@gngs.co.jp';
            $req['notice_date']=date("Ymd115000");
            $req['publish_type']="time";
            $req['publish_date']=date("Ymd115000");
            $req['validate_date']=date("Ymd115000",time()+60*60*24*90);
            $req['push_send']='y';
            $req['record_status']='0';
            $req['record_update_date']=date("YmdHis");

            if($push_tbl->setBirthdayNotice($req)){
                echo "OK";
            }else{
                echo "NO";
            }

        }



    }







    public function deleteapplicationAction()
    {
        $push_tbl=$this->getServiceLocator()->get('AttendanceTable');

        $request = $this->getRequest();
        if (!$request instanceof ConsoleRequest){
            throw new \RuntimeException('You can only use this action from a console!');
        }

        $list=$push_tbl->getExpiredApplicationFileList();
        foreach($list as $l){
            if(is_file('data/application/'.$l['filename'])){
                unlink('data/application/'.$l['filename']);
            }
        }
    }






    public function concentsapplyAction(){
        $push_tbl=$this->getServiceLocator()->get('Batch\Model\PushTable');
        $restbl=$this->getServiceLocator()->get('ResourcesTable');
        $config=\Custom\Session\UserFunc::getConfig();

        set_time_limit(0);

        $request = $this->getRequest();
        if (!$request instanceof ConsoleRequest){
            throw new \RuntimeException('You can only use this action from a console!');
        }

        $params['allload']='yes';
        $list=$restbl->getEmployeeList($params);
//        print_r($config['VACATION_DEFINE']);
        $i=1;
        foreach($list as $l){
            if($l['hire_date']!=''){
                $y=substr($l['hire_date'],0,4);
                $m=substr($l['hire_date'],4,2);
                $d=substr($l['hire_date'],-2,2);
                $years=floor((time()-strtotime($y."-".$m."-".$d." 01:01:01"))/60/60/24/365);
                $months=floor((floor((time()-strtotime($y."-".$m."-".$d." 01:01:01"))/60/60/24) - ($years*365))/30);
                $total_months=($years*12+$months);
                $execute='';
                foreach($config['VACATION_DEFINE'] as $k => $v){
                    if(!strstr($k,"over")){
                        $ke=explode("to",$k);
                    }else{
                        $ken=explode("over",$k);
                        $kends=$ken[0];
                    }
                    if($ke[0]<=$total_months && $ke[1]>=$total_months){
                        $execute=$v;
                    }
                }
                if($execute==''){
                    if($kends<=$total_months){
                        $execute=$v;
                    }else{
                        $execute=0;
                    }
                }
                if($execute!=0){ $summer=3; }else{ $summer=0; }
                echo $i."] ".$l['employee_name_kanji_1']." ".$l['employee_name_kanji_2']." ".$total_months." = ".$execute." ".$summer."";

                /* 4월 1일 1회 실행 (전 사원 적용) */
                if(date("m-d")=='04-01' && $execute!=0){
                    echo " : EXECUTE 12MONTHS : ";
                    $restbl->settingHolidays($l['employee_idx'],$execute);
                /* 신입, 중간입사자들 매월 1회 실행 - 제거(등록시 적용으로 변경 20200508) */
                }else{
                    echo " : NOTEXECUTE\n";
                }

                if(date("m-d")=='07-01' && $execute!=0){
                    echo " : EXECUTE SUMMER : ";
                    $summer=3;
                    $restbl->settingHolidaysSummer($l['employee_idx'],$summer);
                /* 신입, 중간입사자들 매월 1회 실행 - 제거(등록시 적용으로 변경 20200508) */
                }else{
                    echo " : NOTEXECUTE\n";
                }

                if(date("m-d")=='01-01' && $execute!=0){
                    echo " : EXECUTE CORPCREATED : ";
                    $summer=3;
                    $restbl->settingHolidaysCorpCreated($l['employee_idx'],1);
                /* 신입, 중간입사자들 매월 1회 실행 - 제거(등록시 적용으로 변경 20200508) */
                }else{
                    echo " : NOTEXECUTE\n";
                }


                $i++;
            }

//            echo $l['employee_name_kanji_1']."\n";
//            print_r($l);
        }

        if(date("m-d")=='04-01'){
            echo " : EXECUTE POINT MOVE : ";
            $restbl->setPointChange();
            $restbl->setPointHistory();
        }else{
            echo " : NOTEXECUTE\n";
        }

        echo "OK";
    }

    // public function pointmoveAction(){
    //     $restbl=$this->getServiceLocator()->get('ResourcesTable');
    //     $config=\Custom\Session\UserFunc::getConfig();

    //     set_time_limit(0);

    //     $request = $this->getRequest();
    //     if (!$request instanceof ConsoleRequest){
    //         throw new \RuntimeException('You can only use this action from a console!');
    //     }


    //     if(date("m-d")=='02-25'){
    //         echo " : EXECUTE POINT MOVE : ";
    //         $restbl->setPointChange();
    //     }else{
    //         echo " : NOTEXECUTE\n";
    //     }
    // }


    // public function setEncriptionAction(){
    //     $config=\Custom\Session\UserFunc::getConfig();

	// 	ob_clean(); 

	// 	header('Content-Type: application/json; charset=utf-8');

	// 	$p = $this->params()->fromPost();
		
	// 	$restbl=$this->getServiceLocator()->get('ResourcesTable');
	// 	$vm = new \stdClass();

	// 	$vm->setEn = $restbl->setEncription();
	// 	// $vm->getid = $restbl->setPointChange();
	// 	echo json_encode($vm->setEn);
	// 	exit;
	// }

    public function addholidayhistoryAction(){
        $atttbl=$this->getServiceLocator()->get('AttendanceTable');
        $comtbl=$this->getServiceLocator()->get('CommonTable');
        $config=\Custom\Session\UserFunc::getConfig();

        set_time_limit(0);

        $request = $this->getRequest();
        if (!$request instanceof ConsoleRequest){
            throw new \RuntimeException('You can only use this action from a console!');
        }

        $getlist=$atttbl->getTodayFixedHolidays();
        foreach($getlist as $g){
            $use_days=$g['uses_days'];
            $retd['employee_idx']=$g['employee_idx'];
            $retd['reason']=$g['reason']." （".$use_days."日間）";
            $retd['reason_type']=$g['holiday_type'];
            if($g['holiday_type']=='10' || $g['holiday_type']=='11' || $g['holiday_type']=='12'){
                $use_days=$g['uses_days'];
            }else{
                $use_days=0;
            }
            if($use_days==0){
                $retd['pm']='zero';
            }else{
                $retd['pm']='minus';
            }
            $use_days=$g['uses_days'];
            $retd['amount']=$use_days;
            $retd['wdate']=date("Y-m-d H:i:s",strtotime(substr($g['start_date'],0,4)."-".substr($g['start_date'],4,2)."-".substr($g['start_date'],-2,2)." 00:00:00"));
            $chkAleady=$comtbl->loadHolidayHistory($retd);
            if($chkAleady['idx']==''){
                $comtbl->setHolidayHistory($retd);
            }
        }
        exit;

    }


 
    public function pushallAction()
    {
        $push_tbl=$this->getServiceLocator()->get('Batch\Model\PushTable');
		$noticetbl=$this->getServiceLocator()->get('NoticeTable');

        $request = $this->getRequest();
        if (!$request instanceof ConsoleRequest){
            throw new \RuntimeException('You can only use this action from a console!');
        }

        set_time_limit(0);

        $list=$noticetbl->getNoticePushList();
        if(sizeof($list)>0){
	        foreach($list as $l){
//                print_r($l);
//                exit;
                if($l['token']!=''){
                    $notice_detail=mb_substr(str_replace("\r","",str_replace("\n"," ",$l['notice_info']['notice_detail'])),0,30,'UTF-8');
                    $params['title']=$l['notice_info']['notice_title'];
                    $params['body']=$notice_detail;
                    $params['token']=$l['token'];
                    $params['push_type']='notice';
                    $params['push_idx']=$l['notice_info']['notice_no'];
                    $params['company_mail']=$l['company_mail'];
    				$res=$this->send_gcm_notify($params);
                    $re=json_decode($res);
                    $noticetbl->setNoticePushResult($l,$re);
                }else{
                    $noticetbl->setNoticePushResult($l,$re);
                }
	        }
	    }
    }




    public function dailyConsentCheckerAction()
    {
        $push_tbl=$this->getServiceLocator()->get('Batch\Model\PushTable');
        $comtbl=$this->getServiceLocator()->get('CommonTable');

        $request = $this->getRequest();
        if (!$request instanceof ConsoleRequest){
            throw new \RuntimeException('You can only use this action from a console!');
        }

        $days=2;
        $list=$comtbl->getDailyConsentList($days);
        if(sizeof($list)>0){
            foreach($list as $l){
                if($l['token']!=''){
                    if($r[$l['token']]==''){
                        $r[$l['token']]=$l['token'];
                        $notice_detail=mb_substr(str_replace("\r","",str_replace("\n"," ",$l['notice_info']['notice_detail'])),0,30,'UTF-8');
                        $params['title']="承認待ちの申請があります。";
                        $params['body']="";
                        $params['token']=$l['token'];
                        $params['push_type']='consent';
                        $params['push_idx']='';
                        $params['company_mail']=$l['company_mail'];
                        $res=$this->send_gcm_notify($params);
                    }
                }
            }
        }
    }



    public function send_gcm_notify($params) {


        /* debug */ if($params['debug']==true){ echo "push-1<br/>"; print_r($params); }
        $config=\Custom\Session\UserFunc::getConfig();
        /* debug */ if($params['debug']==true){ echo "push-1-2<br/>"; }
        if($params['push_table']){
        /* debug */ if($params['debug']==true){ echo "push-1-2-1<br/>"; }
            $push_tbl=$params['push_table'];
        }else{
        /* debug */ if($params['debug']==true){ echo "push-1-2-2<br/>"; }
            $push_tbl=$this->getServiceLocator()->get('Batch\Model\PushTable');
        }
        /* debug */ if($params['debug']==true){ echo "push-1-3<br/>"; }
        $params['badge']=$push_tbl->getBadgeNums($params['company_mail'],$params['debug']);
        /* debug */ if($params['debug']==true){ echo "push-2<br/>"; }

        if($params['token']==''){
            $params['token']=$push_tbl->getToken($params['company_mail']);
        }
        $params['body']=str_replace("\n"," ",str_replace("\r","",str_replace("  "," ",$params['body'])));

        $fields = array(
            "message"=>[
                    "token"=>$params['token'],
                    "notification"=>[
                        "title" => $params['title'],
                        "body" => $params['body'],
                    ],

                    "data"=>[
                        "push_type" => $params['push_type'],
                        "push_idx" => $params['push_idx'],
                        "company_mail" => $params['company_mail'],
                        "priorty"=>"high",
                    ],
            ]
        );
        if(isset($params['badge']['all'])){
            $fields['message']['android']['priority']='HIGH';
            $fields['message']['android']['notification']['notification_count']=$params['badge']['all'];
            $fields['message']['apns']['payload']['aps']['notification_count']=$params['badge']['all'];
            $fields['message']['apns']['payload']['aps']['badge']=$params['badge']['all'];
        }

        // echo "<pre>";print_r($fields);echo "</pre>";

        $push_key=$config['push']['android_key'];

        $headers = array(
            'Authorization: key=' . $push_key,
            'Content-Type: application/json'
        );

       // echo "\n\nPUSHKEY: ".$push_key."\n";
       // echo "AUTHKEY: ".$token."\n";

        /* debug */ if($params['debug']==true){ echo "push-3<br/>"; }


        $url = str_replace("{{FCM_PROJECT_ID}}",$config['push']['FCM_PROJECT_ID'],$config['push']['FCM_URL']);

        // echo "URL:".$url."\n";


        if(is_file($_SERVER['DOCUMENT_ROOT'].'/../google-api-php-client/vendor/autoload.php')){
            require $_SERVER['DOCUMENT_ROOT'].'/../google-api-php-client/vendor/autoload.php';
            $filelocation = $_SERVER['DOCUMENT_ROOT'].'/../config/autoload/';
        }else{
            if(is_file($_SERVER['DOCUMENT_ROOT'].'/google-api-php-client/vendor/autoload.php')){
                require $_SERVER['DOCUMENT_ROOT'].'/google-api-php-client/vendor/autoload.php';
                $filelocation = $_SERVER['DOCUMENT_ROOT'].'/config/autoload/';
            }else{
                if(is_file('google-api-php-client/vendor/autoload.php')){
                    require 'google-api-php-client/vendor/autoload.php';
                    $filelocation = 'config/autoload/';
                }            
            }
        }
        $client= new \Google_Client();
        $client->setAuthConfig($filelocation.'firebasekey_'.$config['push']['FCM_PROJECT_ID'].'.json');
        $client->addScope('https://www.googleapis.com/auth/firebase.messaging');
        $client->refreshTokenWithAssertion();
        $token = $client->getAccessToken();
        $google_api_token=$token['access_token'];


        $headers = array(
            'Authorization: Bearer '.$google_api_token,
            'Content-Type: application/json'
        ); 

        // print_r($headers);

        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($fields));

        $result = curl_exec($ch);
        if ($result === FALSE) {
            die('Problem occurred: ' . curl_error($ch));
        }

        // print_r($result);;
        curl_close($ch);

        /* debug */ if($params['debug']==true){ echo "push-4<br/>"; }

        if(isset($params['badge']['all'])){
            $fields['notification']['badge'] = $params['badge']['all'];
        }
        if(isset($params['badge']['notice'])){
            $fields['notification']['badge_notice']=$params['badge']['notice'];
        }
        if(isset($params['badge']['consent'])){
            $fields['notification']['badge_consent']=$params['badge']['consent'];
        }
        $fields['data'] = $fields['message']['data'];
        $push_tbl->savePushData($fields);

        /* debug */ if($params['debug']==true){ echo "push-5<br/>"; }

        return $result;
       // echo $result;
    }








    public function cctvmailcheckerAction(){
        $mailtbl=$this->getServiceLocator()->get('Batch\Model\MailTable');


        $connect=array(
            'host'     => 'mail.gngs.co.jp',
            'user'     => 'securityaccount@gngs.co.jp',
            'password' => 'Gngservice12345');
        $mail = new Imap($connect);
        $folders=$mail->getFolders("INBOX");
        $totalnum=$mail->countMessages();
        $mailbox=[];
        for($num=$totalnum;$num>=1;$num--){
            unset($row);
            $nono=$num;
            $auid=$mail->getUniqueId($nono);
            if($dbcheck['uid']==''){
                $row=$mailtbl->mailExecerImap($mail,$nono,$config);
                $row['uid']=$auid;
                unset($events);
                $t1=explode("Alarm event: ",$row['contents']);
                $t2=explode("\n",$t1[1]);
                $events['event_type']=$t2[0];
                $t1=explode("Alarm Begin Time: ",$row['contents']);
                $t2=explode("\n",$t1[1]);
                $events['time']=$t2[0];
                $t1=explode("channel No.: ",$row['contents']);
                $t2=explode("\n",$t1[1]);
                $events['channel']=str_replace("\r","",str_replace("\n","",$t2[0]));
                $events['uid']=$row['uid'];
                $mailbox[]=$events;
            }
        }
        $hassio_key="eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9.eyJpc3MiOiJhNmQ5YTE2NGNiN2E0MjA4YmI3MjE4ZTFmNTE5NDg4OCIsImlhdCI6MTU3OTk1ODMyOCwiZXhwIjoxODk1MzE4MzI4fQ.E7Zdl2Sq6VTIWQPNk0IK-jHOGL91fPazlLFhoCFf500";
        foreach($mailbox as $m){
            unset($r);
            if($m['channel']!=''){
                $r['id']='binary_sensor.motion_cctv_'.$m['channel'];
                $r['name']='CCTV人体感知 ('.$m['channel'].")";
                $r['device_class']='motion';
                if(strstr($m['event_type'],"End")){
                    $r['state']='off';
                }else{
                    $r['state']='on';
                }
                $r['updated']=date('YmhHis',strtotime($m['time']));
                $mailtbl->curlss($r,$hassio_key);
                $mail->removeMessage($m['uid']);
            }
        }
        exit;
    }

}
