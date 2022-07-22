<?php

namespace Common\Controller;

use Zend\Mvc\Controller\AbstractActionController;
use Zend\View\Model\ViewModel;
use Zend\View\Model\JsonModel;
use Common\Model\CommonTable;


class AttendanceController extends AbstractActionController
{

    public function apiAction(){
        $Table=new CommonTable();
        $IndexC=new IndexController();
        $g=$this->params()->fromQuery();
        $p=$this->params()->fromPost();


        switch($g['action']){
            case 'ticket_view':
                ?><html><head><title>イメージヴュー</title></head><body style='overflow:scroll;'><img src='<?php echo $g['urls']?>' onclick='self.close();' style='max-width:100%;max-height:100%;'/></body></html><?php
                exit;
            break;
        }


        $vm = new JsonModel();
        $config=$this->getConfig();

        switch($p['action']){

            case "getnotice":
                if($p['user_id']==''){
                    $vm->result='error';
                    $vm->resultcode='NO USER ID';
                    return $vm;
                }

                $res=$Table->getNotice($p);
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

                $res=$Table->setNoticeStatus($p);
                if($res){
                    $vm->result='0';
                }else{
                    $vm->result='1';
                    $vm->resultcode='NO SAVED (NO DATA, NO PERMISSION)';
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
            case "loadLocalUsers":
                $vm->users=$Table->getAllMembers();
            break;
            case "loadLocalGenba":
                $datas=$this->loadFirebaseUserData();
                $vm->genba=$datas['db']->company;
            break;
            case "removeGenbaUsers":
                ob_start();
                $firebase->remove("/work_company/".$p['user_id']."/".$p['start_date']."_".$p['end_date']);
                $data=(ob_get_contents());
                ob_end_clean();
                $vm->result='ok';
            break;

            case "appLogin":
                $check=$Table->checkAttendanceAppLogin($p);
                if($check['employee']['employee_name']!=''){
                    $vm->result=0;
                    $vm->employee=$check['employee'];
                    if(sizeof($check['work_company'])==0){
                        $vm->result=2;
                    }else{
                        $vm->work_company=$check['work_company'];
                    }
                }else{
                    $vm->result=1;
                }
            break;

            case "changePassword":
                $check=$Table->checkAttendanceSimple($p);
                if($check['user_id']!=''){
                    $Table->updateAttendancePassword($p);
                    $vm->result=0;
                }else{
                    $vm->result=1;
                }
            break;


            case "transportdata":


                // 출결상황 저장
/*
                ob_start();
                $firebase->get("/work_record/");
                $newdb=(ob_get_contents());
                ob_end_clean();
                $db=json_decode($newdb);

                foreach($db as $k1 => $v1){
                    unset($arow);
                    $arow['user_id']=$k1;
                    if(sizeof($v1)!=0){
                        foreach($v1 as $k2 => $v2){
                            if(strlen($k2)!=1){
                                $arow['reg_date']=$k2;
                                if(sizeof($v2)!=0){
                                    foreach($v2 as $k3 => $v3){
                                        if($v3->action!=''){
                                            $arow=array_merge($arow,(array) $v3);
                                            $savedata[]=$arow;
                                        }
                                    }
                                }
                            }
                        }
                    }
                }
*/
                //echo "<pre>";print_r($savedata);echo"</pre>";exit;
//                $Table->transportWorkrecord($savedata);
//                unset($savedata);

                // 휴일 저장
                ob_start();
                $firebase->get("/holiday/");
                $newdb=(ob_get_contents());
                ob_end_clean();
                $db=json_decode($newdb);
                foreach($db as $k1 => $v1){
                    unset($arow);
                    $arow['user_id']=$k1;
                    foreach($v1 as $v2){
                        foreach($v2 as $v3){
                            $arow['start_date']=$v3->start_date;
                            $arow['end_date']=$v3->end_date;
                            $arow['holiday_type']=$v3->holiday_type;
                            $arow['uses_days']=$v3->uses_days;
                            $arow['reason']=$v3->reason;
                            $savedata[]=$arow;
                        }
                    }
                }
//                echo "<pre>";print_r($savedata);echo "</pre>";exit;
//                $Table->transportHoliday($savedata);
//                unset($savedata);

                // 정기권 저장
                ob_start();
                $firebase->get("/ticket/");
                $newdb=(ob_get_contents());
                ob_end_clean();
                $db=json_decode($newdb);
                foreach($db as $k1 => $v1){
                    unset($arow);
                    $arow['user_id']=$k1;
                    foreach($v1 as $v2){
                        foreach($v2 as $v3){
                            //print_r($v3);
                            $arow['category']=$v3->category;
                            $arow['from_station']=$v3->from_station;
                            $arow['to_station']=$v3->to_station;
                            $arow['start_date']=$v3->start_date;
                            $arow['reg_date']=$v3->reg_date;
                            $arow['img_url']=$v3->img_url;
                            $arow['month_range']=$v3->month_range;
                            $arow['price']=$v3->price;
                            $savedata[]=$arow;
                        }
                    }
                }
                $Table->transportTicket($savedata);
                unset($savedata);
                // 교통비 저장
                ob_start();
                $firebase->get("/expense/");
                $newdb=(ob_get_contents());
                ob_end_clean();
                $db=json_decode($newdb);
                foreach($db as $k1 => $v1){
                    unset($arow);
                    $arow['year']=$k1;
                    if(sizeof($v1)!=0){
                        foreach($v1 as $k2 => $v2){
                            $arow['month']=$k2;
                            if(sizeof($v2)!=0){
                                foreach($v2 as $k3 => $v3){
                                    $arow['user_id']=$k3;
                                    if(sizeof($v3)!=0){
                                        foreach($v3 as $k4 => $v4){
                                            $arow['day']=$v4->day;
                                            $arow['reg_date']=$arow['year']."".substr("0".$arow['month'],-2,2)."".substr("0".$arow['day'],-2,2);
                                            $arow['category']=$v4->category;
                                            $arow['from_location']=$v4->from_location;
                                            $arow['to_location']=$v4->to_location;
                                            $arow['price']=$v4->price;
                                            $arow['reason']=$v4->reason;
                                            $savedata[]=$arow;
                                        }
                                    }
                                }
                            }
                        }
                    }
                }
                $Table->transportExpense($savedata);
                unset($savedata);
                // 회사 저장
                ob_start();
                $firebase->get("/company/");
                $newdb=(ob_get_contents());
                ob_end_clean();
                $db=json_decode($newdb);
                foreach($db as $k1 => $v1){
                    unset($arow);
                    $arow['com_id']=$v1->com_id;
                    $arow['com_name']=$v1->com_name;
                    $arow['end_time']=$v1->end_time;
                    $arow['lunch_time']=$v1->lunch_time;
                    $arow['min_hour']=$v1->min_hour;
                    $arow['start_time']=$v1->start_time;
                    $savedata[]=$arow;
                }
                $Table->transportCompany($savedata);
                unset($savedata);
                // 설정 저장
                ob_start();
                $firebase->get("/preset/");
                $newdb=(ob_get_contents());
                ob_end_clean();
                $db=json_decode($newdb);
//                print_r($db);
                foreach($db as $k1 => $v1){
                    unset($arow);
                    $arow['reasonType']=$k1;
//                    print_r($v1);
                    if(sizeof($v1)!=0){
                        foreach($v1 as $k2 => $v2){
                            if($v2!=''){
                                $arow['comment']=$v2;
                                $savedata[]=$arow;
                            }
                        }
                    }
                }
                $Table->transportPreset($savedata);
                unset($savedata);
                // 리포트 저장
                ob_start();
                $firebase->get("/report/");
                $newdb=(ob_get_contents());
                ob_end_clean();
                $db=json_decode($newdb);
//                print_r($db);
                foreach($db as $k1 => $v1){
                    unset($arow);
                    $arow['year']=$k1;
//                    print_r($v1);
                    if(sizeof($v1)!=0){
                        foreach($v1 as $k2 => $v2){
                            if($v2!=''){
                                $arow['user_id']=$k2;

                                if(sizeof($v2)!=0){
                                    foreach($v2 as $k3 => $v3){
                                        if($v3!=''){
                                            $arow['month']=$k3;
                                            if(sizeof($v3)!=0){
                                                $k4=(array) $v3;
                                                if($k4!=''){
                                                    $arow['status']=$k4['status'];
                                                    $arow['charge']=$k4['charge'];
                                                    $arow['com_full_name']=$k4['com_full_name'];
                                                    $arow['proj_name']=$k4['proj_name'];
                                                    $savedata[]=$arow;
                                                }
                                            }
                                        }
                                    }
                                }
                            }
                        }
                    }
                }
                $Table->transportReport($savedata);
                unset($savedata);
                // 워크 컴퍼니 저장
                ob_start();
                $firebase->get("/work_company/");
                $newdb=(ob_get_contents());
                ob_end_clean();
                $db=json_decode($newdb);
//                print_r($db);
                foreach($db as $k1 => $v1){
                    unset($arow);
                    $arow['user_id']=$k1;
//                    print_r($v1);
                    if(sizeof($v1)!=0){
                        foreach($v1 as $k2 => $v2){
                            if($v2!=''){
                                $exps=explode("_",$k2);
                                $arow['start_date']=$exps[0];
                                $arow['end_date']=$exps[1];
//                                print_r($v2);
                                if(sizeof($v2)!=0){
                                    $arow['com_id']=$v2->com_id;
                                    $savedata[]=$arow;
                                }
                            }
                        }
                    }
                }
                $Table->transportWorkcompany($savedata);
                unset($savedata);
                // 워크 에디트 저장
                ob_start();
                $firebase->get("/work_edit/");
                $newdb=(ob_get_contents());
                ob_end_clean();
                $db=json_decode($newdb);
//                print_r($db);
                foreach($db as $k1 => $v1){
                    unset($arow);
                    $arow['user_id']=$k1;
//                    print_r($v1);
                    if(sizeof($v1)!=0){
                        foreach($v1 as $k2 => $v2){
                            if($v2!=''){
                                $arow['reg_date']=$k2;
                                foreach($v2 as $v3){
                                    if($v3->category!=''){
                                        $arow=array_merge($arow,(array) $v3);
                                        $savedata[]=$arow;
                                    }
                                }
                            }
                        }
                    }
                }
                $Table->transportWorkedit($savedata);
                unset($savedata);
                // 워크 메모 저장
                ob_start();
                $firebase->get("/work_memo/");
                $newdb=(ob_get_contents());
                ob_end_clean();
                $db=json_decode($newdb);
//                print_r($db);
                foreach($db as $k1 => $v1){
                    unset($arow);
                    $arow['user_id']=$k1;
//                    print_r($v1);
                    if(sizeof($v1)!=0){
                        foreach($v1 as $k2 => $v2){
                            if($v2!=''){
//                                print_r($v2);
                                $arow['reg_date']=$k2;
                                if($v2->memo!=''){
                                    $arow=array_merge($arow,(array) $v2);
                                    $savedata[]=$arow;
                                }
                            }
                        }
                    }
                }
//                print_r($savedata);
                $Table->transportWorkmemo($savedata);
                unset($savedata);

                exit;


            break;

            case "loadHoliday":
                $check=$Table->getAttendanceHolidays($p);
                if($check['user']['user_id']==''){
                    $vm->result=1;
                }else{
                    $cc=[];
                    $vm->result=0;
                    foreach($check['holiday'] as $c){
                        $cc[]=$c;
                    }
                    $vm->items=$cc;
                }
            break;
            case "editHoliday":
                $idx=$Table->editAttendanceHolidays($p);
                if($idx==false){
                    $vm->result=1;
                }else{
                    $vm->result=0;
                    $vm->idx=$idx;
                }
            break;

            case "loadTicket":
                $check=$Table->getAttendanceTickets($p);
                if($check['user']['user_id']==''){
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

                $idx=$Table->editAttendanceTicket($p);
                if($idx==false){
                    $vm->result=1;
                }else{
                    $vm->result=0;
                    $vm->idx=$idx;
                }
            break;

            case "loadExpense":
                $check=$Table->getAttendanceExpense($p);
                if($check['user']['user_id']==''){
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
                $idx=$Table->editAttendanceExpense($p);
                if($idx==false){
                    $vm->result=1;
                }else{
                    $vm->result=0;
                    $vm->idx=$idx;
                }
            break;
            /* 2020-01 */
            case "loadWorkRecord":
                $rows=$Table->loadWorkRecord($p);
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
                            $itms[]=$ar;
                        }
                    }
                    $vm->items=$itms;
                }
            break;
            case "editWorkRecord":
                $res=$Table->editWorkRecord($p);
                if($res['status']=="OK"){
                    $vm->result=0;
                    $vm->idx=$res['idx'];
                }else{
                    $vm->result=1;
                    $vm->error_reason=$res['error_code'];
                }
            break;
            case "today":
                $res=$Table->getToday($p);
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







    public function ticketlistAction(){
        $Table=new CommonTable();
        $IndexC=new IndexController();
        $IndexC->loginRedirect();
        $vm=new ViewModel();
        $vm->loginCheck=$this->loginCheck();
        $Table->permissionCheck("attendance");
        $this->layout()->perm=$Table->getPermission();
        $vm->perm=$this->layout()->perm;
        $this->layout()->loginCheck=$vm->loginCheck;

        $vm->route=$this->params()->fromRoute();

        $config=$this->getConfig();
        $firebase_config = $config['firebase'];
        $firebase = new \Firebase\FirebaseAPI($firebase_config);
        $firebase->setShallow(false);
        $firebase->setPrintMode("default");

        ob_start();
        $firebase->get("/ticket/");
        $data=(ob_get_contents());
        ob_end_clean();
        $vm->data=json_decode($data);

        ob_start();
        $firebase->get("/employee/");
        $data=(ob_get_contents());
        ob_end_clean();
        $vm->user=json_decode($data);




        $g=$this->params()->fromQuery();

        return $vm;
    }




    public function userAction(){
        $Table=new CommonTable();
        $IndexC=new IndexController();
        $IndexC->loginRedirect();
        $vm=new ViewModel();
        $vm->loginCheck=$this->loginCheck();
        $Table->permissionCheck("attendance");
        $this->layout()->perm=$Table->getPermission();
        $vm->perm=$this->layout()->perm;
        $this->layout()->loginCheck=$vm->loginCheck;

        $vm->route=$this->params()->fromRoute();

        $datas=$this->loadFirebaseUserData();
        $vm->user=$datas['user'];

        $g=$this->params()->fromQuery();

        $vm->companies=$Table->getAllCompanies();
        $vm->db=$datas['db'];
        return $vm;
    }


    public function monthAction(){
        $Table=new CommonTable();
        $IndexC=new IndexController();
        $IndexC->loginRedirect();
        $vm=new ViewModel();
        $vm->loginCheck=$this->loginCheck();
        $Table->permissionCheck("attendance");
        $this->layout()->perm=$Table->getPermission();
        $vm->perm=$this->layout()->perm;
        $this->layout()->loginCheck=$vm->loginCheck;
        $vm->route=$this->params()->fromRoute();

//        $datas=$this->loadFirebaseUserData();
        $vm->user=$datas['user'];

        $g=$this->params()->fromQuery();

        $vm->companies=$Table->getAllCompanies();
        $vm->db=$datas['db'];
        return $vm;
    }




    public function companyAction(){
        $Table=new CommonTable();
        $IndexC=new IndexController();
        $IndexC->loginRedirect();
        $vm=new ViewModel();
        $vm->loginCheck=$this->loginCheck();
        $Table->permissionCheck("attendance");
        $this->layout()->perm=$Table->getPermission();
        $vm->perm=$this->layout()->perm;
        $this->layout()->loginCheck=$vm->loginCheck;
        $vm->route=$this->params()->fromRoute();

        $datas=$this->loadFirebaseUserData();
        $g=$this->params()->fromQuery();
        $p=$this->params()->fromPost();



        $config=$this->getConfig();
        $firebase_config = $config['firebase'];
        $firebase = new \Firebase\FirebaseAPI($firebase_config);
        $firebase->setShallow(false);
        $firebase->setPrintMode("default");


        if($p['action']=='addcompany'){

            if(sizeof($datas['db']->company->{$p['com_id']})>0){
                header("Content-Type: text/html; charset=UTF-8");
                echo "<script type='text/javascript'>alert('存在されている現場IDです。\\n他のIDを入力してください。');history.go(-1);</script>";
                exit;
            }


            /* firebase update */
            $array=array(
                "com_id"=>$p['com_id'],
                "com_name"=>$p['com_name'],
                "start_time"=>(int)$p['start_time'],
                "end_time"=>(int)$p['end_time'],
                "lunch_time"=>(int)$p['lunch_time'],
                "min_hour"=>(int)$p['min_hour'],
            );

            ob_start();
            $firebase->set("/company/".$p['com_id'],$array);
            $db=(ob_get_contents());
            ob_end_clean();

            header("Content-Type: text/html; charset=UTF-8");
            echo "<script type='text/javascript'>alert('登録しました。');location.href='/attendance/company';</script>";
            exit;
        }




        $reload_exists=false;
        foreach($datas['db']->company as $k => $v){
            if($v->min_hour==''){
                $url="/company/".$k;

                /* firebase update */
                $array=array(
                    "min_hour"=>(int) 140,
                );

                ob_start();
                $firebase->update($url,$array);
                $db=(ob_get_contents());
                ob_end_clean();
                $reload_exists=true;
            }
        }
        if($reload_exists==true){
            $datas=$this->loadFirebaseUserData();
        }


        $g=$this->params()->fromQuery();

        $vm->db=$datas['db'];
        return $vm;
    }

    public function companydeleteAction(){
        $Table=new CommonTable();
        $IndexC=new IndexController();
        $IndexC->loginRedirect();
        $vm=new ViewModel();
        $vm->loginCheck=$this->loginCheck();
        $Table->permissionCheck("attendance");
        $this->layout()->perm=$Table->getPermission();
        $vm->perm=$this->layout()->perm;
        $this->layout()->loginCheck=$vm->loginCheck;
        $vm->route=$this->params()->fromRoute();
        $datas=$this->loadFirebaseUserData();
        $g=$this->params()->fromQuery();


        $config=$this->getConfig();
        $firebase_config = $config['firebase'];
        $firebase = new \Firebase\FirebaseAPI($firebase_config);
        $firebase->setShallow(false);
        $firebase->setPrintMode("default");

        /* firebase update */
        $array=array(
            "com_id"=>$g['com_id'],
            "com_name"=>"削除2",
            "start_time"=>"0808");
//        $firebase->update("/company/".$g['com_id'],$array);

        foreach($datas['db']->work_company as $k1 => $v1){
            foreach($v1 as $k2 => $v2){
                if($v2->com_id==$g['com_id']){
                    $firebase->remove("/work_company/".$k1."/".$k2);
                }
            }
        }

        /* firebase delete */
        if($firebase->remove("/company/".$g['com_id'])=='null'){
            header("Content-Type: text/html; charset=UTF-8");
            echo "<script type='text/javascript'>alert('削除しました。');location.href='/attendance/company';</script>";
            exit;
        }else{
            header("Content-Type: text/html; charset=UTF-8");
            echo "<script type='text/javascript'>alert('エラーが発生しました。');history.go(-1);</script>";
            exit;
        }
    }

    

    public function companyinfoAction(){
        $Table=new CommonTable();
        $IndexC=new IndexController();
        $IndexC->loginRedirect();
        $vm=new ViewModel();
        $vm->loginCheck=$this->loginCheck();
        $Table->permissionCheck("attendance");
        $this->layout()->perm=$Table->getPermission();
        $vm->perm=$this->layout()->perm;
        $this->layout()->loginCheck=$vm->loginCheck;
        $vm->route=$this->params()->fromRoute();
        $datas=$this->loadFirebaseUserData();
        $g=$this->params()->fromQuery();
        $p=$this->params()->fromPost();


        $config=$this->getConfig();
        $firebase_config = $config['firebase'];
        $firebase = new \Firebase\FirebaseAPI($firebase_config);
        $firebase->setShallow(false);
        $firebase->setPrintMode("default");



        if($p['action']=='edituser'){
            $userinfo=$Table->getMemberInfoEmail($p['user_id']);
            if($userinfo['email']==''){
                $userinfo['email']=$p['user_id'];
            }
            $userinfo['id']=str_replace(".","_",$userinfo['email']);

            ob_start();
            $firebase->get("/employee/".$userinfo['id']);
            $newdb=(ob_get_contents());
            ob_end_clean();

            $newdbjson=json_decode($newdb);

            $p['start_date']=date("Ymd",strtotime($p['start_date']));
            $p['end_date']=date("Ymd",strtotime($p['end_date']));
            $array=array(
                "com_id"=>$p['com_id'],
                "start_date"=>(int)$p['start_date'],
                "end_date"=>(int)$p['end_date'],
            );

            ob_start();
            $firebase->remove("/work_company/".$userinfo['id']."/".$p['original_start_date']."_".$p['original_end_date']);

            $firebase->set("/work_company/".$userinfo['id']."/".$p['start_date']."_".$p['end_date'],$array);
            ob_end_clean();

            header("Content-Type: text/html; charset=UTF-8");
            echo "<script type='text/javascript'>alert('修正しました。');location.href='/attendance/companyinfo?com_id=".$p['com_id']."';</script>";
            exit;
        }

        if($p['action']=='adduser'){
            $userinfo=$Table->getMemberInfo($p['add_user']);
            $userinfo['id']=str_replace(".","_",$userinfo['email']);

            ob_start();
            $firebase->get("/employee/".$userinfo['id']);
            $newdb=(ob_get_contents());
            ob_end_clean();

            $newdbjson=json_decode($newdb);
            if($newdbjson->employee_name==''){
                $pwd=hash('sha256',$userinfo['password'].'%gNgS!!%');
                /* firebase insert */
                $array=array(
                    "employee_name"=>$userinfo['last_name_kanji'].$userinfo['first_name_kanji'],
                    "holiday_days"=>12,
                    "password"=>$pwd,
                    "position"=>$userinfo['position'],
                    "user_id"=>$userinfo['email'],
                );
                $firebase->set("/employee/".$userinfo['id'],$array);
            }

            $p['start_date']=date("Ymd",strtotime($p['start_date']));
            $p['end_date']=date("Ymd",strtotime($p['end_date']));
            $array=array(
                "com_id"=>$p['com_id'],
                "start_date"=>(int)$p['start_date'],
                "end_date"=>(int)$p['end_date'],
            );
            ob_start();
            $firebase->set("/work_company/".$userinfo['id']."/".$p['start_date']."_".$p['end_date'],$array);
            ob_end_clean();

            header("Content-Type: text/html; charset=UTF-8");
            echo "<script type='text/javascript'>alert('登録しました。');location.href='/attendance/companyinfo?com_id=".$p['com_id']."';</script>";
            exit;
        }

        if($p['action']=='modify'){

            /* firebase update */
            $array=array(
                "com_name"=>$p['com_name'],
                "start_time"=>(int)$p['start_time'],
                "end_time"=>(int)$p['end_time'],
                "lunch_time"=>(int)$p['lunch_time'],
                "min_hour"=>(int)$p['min_hour'],
            );

            ob_start();
            $firebase->update("/company/".$p['com_id'],$array);
            $db=(ob_get_contents());
            ob_end_clean();

            header("Content-Type: text/html; charset=UTF-8");
            echo "<script type='text/javascript'>alert('修正しました。');location.href='/attendance/companyinfo?com_id=".$p['com_id']."';</script>";
            exit;
        }



        $vm->db=$datas['db'];
        $vm->user=$datas['user'];
        $vm->com_id=$g['com_id'];
        return $vm;
    }




    public function indexAction(){
        $Table=new CommonTable();
        $IndexC=new IndexController();
        $IndexC->loginRedirect();
        $vm=new ViewModel();
        $vm->loginCheck=$this->loginCheck();
        $Table->permissionCheck("attendance");
        $this->layout()->perm=$Table->getPermission();
        $vm->perm=$this->layout()->perm;
        $this->layout()->loginCheck=$vm->loginCheck;
        $vm->route=$this->params()->fromRoute();
        $datas=$this->loadFirebaseUserData();
        $g=$this->params()->fromQuery();
        if($g['date']==''){
            $g['date']=date("Ymd");
        }

        $vm->holidays = \Yasumi\Yasumi::create('Japan', date("Y",strtotime($g['date'])), 'ja_JP');

        $vm->com_id=$g['com_id'];
        $vm->date=$g['date'];

        $config=$this->getConfig();
        $firebase_config = $config['firebase'];
        $firebase = new \Firebase\FirebaseAPI($firebase_config);
        $firebase->setShallow(false);
        $firebase->setPrintMode("default");

        ob_start();
        $firebase->get("/work_date_record/".substr($g['date'],0,4)."/".intval(substr($g['date'],4,2))."/".intval(substr($g['date'],-2,2)));
        $record=json_decode(ob_get_contents());
        ob_end_clean();
//        print_r($record);


        $vm->data=$datas['work'];
        $vm->user=$datas['user'];
        $vm->db=$datas['db'];
        return $vm;
    }


    public function attendanceuserAction(){
        $Table=new CommonTable();
        $IndexC=new IndexController();
        $IndexC->loginRedirect();
        $vm=new ViewModel();
        $vm->loginCheck=$this->loginCheck();
        $Table->permissionCheck("attendance");
        $this->layout()->perm=$Table->getPermission();
        $vm->perm=$this->layout()->perm;
        $this->layout()->loginCheck=$vm->loginCheck;

        $vm->route=$this->params()->fromRoute();

        $datas=$this->loadFirebaseUserData();

        $p=$this->params()->fromPost();
        $g=$this->params()->fromQuery();
        $date=$g['date'];
        if($g['date']==''){
            $date=date("Ym");
        }



        $config=$this->getConfig();
        $firebase_config = $config['firebase'];
        $firebase = new \Firebase\FirebaseAPI($firebase_config);
        $firebase->setShallow(false);
        $firebase->setPrintMode("default");


        if($p['action']=='addgenba'){
            $userinfo=$Table->getMemberInfoEmail($p['user_email']);
            $userinfo['id']=str_replace(".","_",$userinfo['email']);

            ob_start();
            $firebase->get("/employee/".$userinfo['id']);
            $newdb=(ob_get_contents());
            ob_end_clean();

            $newdbjson=json_decode($newdb);
            if($newdbjson->employee_name==''){
                $pwd=hash('sha256',$userinfo['password'].'%gNgS!!%');
                /* firebase insert */
                $array=array(
                    "employee_name"=>$userinfo['last_name_kanji'].$userinfo['first_name_kanji'],
                    "holiday_days"=>12,
                    "password"=>$pwd,
                    "position"=>$userinfo['position'],
                    "user_id"=>$userinfo['email'],
                );
                $firebase->set("/employee/".$userinfo['id'],$array);
            }


            $p['start_date']=date("Ymd",strtotime($p['start_date']));
            $p['end_date']=date("Ymd",strtotime($p['end_date']));
            $array=array(
                "com_id"=>$p['add_genba'],
                "start_date"=>(int)$p['start_date'],
                "end_date"=>(int)$p['end_date'],
            );
            $firebase->set("/work_company/".$userinfo['id']."/".$p['start_date']."_".$p['end_date'],$array);

            header("Content-Type: text/html; charset=UTF-8");
            echo "<script type='text/javascript'>alert('登録しました。');location.href='/attendance/attendanceuser?user_id=".$userinfo['id']."';</script>";
            exit;
        }


        if($p['action']=='editgenba'){
            $userinfo=$Table->getMemberInfoEmail($p['user_email']);
            $userinfo['id']=str_replace(".","_",$userinfo['email']);

            $p['start_date']=date("Ymd",strtotime($p['start_date']));
            $p['end_date']=date("Ymd",strtotime($p['end_date']));
            $array=array(
                "com_id"=>$p['com_id'],
                "start_date"=>(int)$p['start_date'],
                "end_date"=>(int)$p['end_date'],
            );
            ob_start();
            $firebase->remove("/work_company/".$userinfo['id']."/".$p['original_start_date']."_".$p['original_end_date']);

            $firebase->set("/work_company/".$userinfo['id']."/".$p['start_date']."_".$p['end_date'],$array);
            $newdb=(ob_get_contents());
            ob_end_clean();

            header("Content-Type: text/html; charset=UTF-8");
            echo "<script type='text/javascript'>alert('修正しました。');location.href='/attendance/attendanceuser?user_id=".$userinfo['id']."&com_id=".$p['com_id']."';</script>";
            exit;
        }



        if($p['action']=='edituser'){
            $userinfo=$Table->getMemberInfo($p['user_idx']);
            if($userinfo['idx']==''){
                $p['user_idx']=$Table->setMemberInfo($p);
                $userinfo=$Table->getMemberInfo($p['user_idx']);
            }else{
                $p['user_idx']=$userinfo['idx'];
                $Table->setMemberInfo($p);
                $userinfo=$Table->getMemberInfo($p['user_idx']);
            }

            if($p['user_id']==''){
                $p['user_id']=str_replace(".","_",$p['email']);
            }
            $userinfo['id']=$p['user_id'];

            ob_start();
            $firebase->get("/employee/".$userinfo['id']);
            $newdb=(ob_get_contents());
            ob_end_clean();

            $newdbjson=json_decode($newdb);
            if($newdbjson->employee_name==''){
                $pwd=hash('sha256',$userinfo['password'].'%gNgS!!%');
                /* firebase insert */
                $array=array(
                    "employee_name"=>$userinfo['last_name_kanji'].$userinfo['first_name_kanji'],
                    "holiday_days"=>12,
                    "password"=>$pwd,
                    "position"=>$userinfo['position'],
                    "user_id"=>$userinfo['email'],
                );
                $firebase->set("/employee/".$userinfo['id'],$array);
            }else{
                /* firebase insert */
                $array=array(
                    "employee_name"=>$userinfo['last_name_kanji'].$userinfo['first_name_kanji'],
                    "holiday_days"=>12,
                    "position"=>$userinfo['position'],
                    "user_id"=>$userinfo['email'],
                );
                ob_start();
                $firebase->update("/employee/".$userinfo['id'],$array);
                $newdb=(ob_get_contents());
                ob_end_clean();
            }

            header("Content-Type: text/html; charset=UTF-8");
            echo "<script type='text/javascript'>alert('登録（修正）しました。');location.href='/attendance/attendanceuser?user_id=".$p['user_id']."';</script>";
            exit;
        }



        $vm->holidays = \Yasumi\Yasumi::create('Japan', date("Y",strtotime($date)), 'ja_JP');
        $vm->companies=$Table->getAllCompanies();
        $vm->date=$date."01";
        $vm->com_id=$g['com_id'];
        $vm->user_id=$g['user_id'];
        $vm->data=$datas['work'];
        $vm->user=$datas['user'];
        $vm->db=$datas['db'];
        return $vm;
    }


    public function loadFirebaseUserData(){
        $Table=new CommonTable();
        $config=$this->getConfig();

        $firebase_config = $config['firebase'];
        if($firebase_config['testmode']==false){
            $firebase = new \Firebase\FirebaseAPI($firebase_config);
            $firebase->setShallow(false);
            $firebase->setPrintMode("default");

            ob_start();
            ($firebase->get("/"));
            $db=(ob_get_contents());
            ob_end_clean();
        }else{
            $db=file_get_contents($_SERVER['DOCUMENT_ROOT'].'/sample/firebasedbsample.json',true);
        }
        $db=json_decode($db);

        unset($user);
        foreach($db->employee as $k => $v){
            $user[$k]['info']['holiday_days']=$db->employee->{$k}->holiday_days;
            $userinfo=$Table->getAttendanceUserName($db->employee->{$k}->user_id);
            $user[$k]['info']['username_ko']=$userinfo['last_name_kor']." ".$userinfo['first_name_kor'];
            $user[$k]['info']['username']=$userinfo['last_name_kanji']." ".$userinfo['first_name_kanji'];
            $user[$k]['info']['username_origin']=$db->employee->{$k}->employee_name;
            $user[$k]['info']['original_email']=$db->employee->{$k}->user_id;
            $user[$k]['info']['dbinfo']=$userinfo;
            $user[$k]['holiday']=$db->holiday->{$k};
            $user[$k]['work_memo']=$db->work_memo->{$k};
        }
        foreach($db->work_company as $k => $v){
            foreach($v as $k1 => $v1){
                $v1=(array) $v1;
                $v1['com_name']=$db->company->{$v1['com_id']}->com_name;
                $v1['start_time']=$db->company->{$v1['com_id']}->start_time;
                $v1['end_time']=$db->company->{$v1['com_id']}->end_time;
                $v1['lunch_time']=$db->company->{$v1['com_id']}->lunch_time;
                $v1['min_hour']=$db->company->{$v1['com_id']}->min_hour;
                $user[$k]['company'][]=$v1;
            }
        }
        foreach($db->work_record as $k => $v){
            $v = (array) $v;
            foreach($v as $k1 => $v1){
                $v1=(array)$v1;
                $v1['user_id']=$k;
                if(sizeof($user[$v1['user_id']]['company'])>0){
                    foreach($user[$v1['user_id']]['company'] as $company){
                        if($company['start_date']<=$k1 && $company['end_date']>=$k1){
                            $nowcom=$company;
                        }
                    }
                }
                foreach ($v1 as $k2 => $v2){
                    $v2= (array) $v2;
                    if($k2=='1'){
                        $v2['start_time']=$this->return_timestamp($nowcom['start_time']*100);
                        $v2['late_time']=$this->return_timestamp($nowcom['start_time']*100)-$this->return_timestamp($v2['time']);
                    }
                    if($k2=='2'){
                        $v2['end_time']=$this->return_timestamp($nowcom['end_time']*100);

                        if($v2['time']<$nowcom['start_time']*100){
                            $v2['late_time']=($this->return_timestamp(240000)+$this->return_timestamp($v2['time']))-$this->return_timestamp($nowcom['end_time']*100);
                        }else{
                            $v2['late_time']=$this->return_timestamp($v2['time'])-$this->return_timestamp($nowcom['end_time']*100);
                        }
                        $v2['lunch_time']=$this->return_timestamp($nowcom['lunch_time']*100);
                    }
                    $v2['com_id']=$nowcom['com_id'];
                    $v2['min_hour']=$nowcom['min_hour'];
                    $v1[$k2]=$v2;
                }

                $v2[$k1]=$v1;
                $work[$k1][]=$v1;

                $user[$k]['work_record'][$k1]=$v1; 

            }
        }


        $keys = array_keys($work);
        natsort($keys);
        foreach($keys as $k){
            $nwork[$k]=$work[$k];
        }
        $work=$nwork;

        $ret['user']=$user;
        $ret['work']=$work;
        $ret['db']=$db;
        return $ret;
    }



    function return_timestamp($str){
        if(strlen($str)==2){
            $s=substr($str,-2,2);
            $tot=$s;
        }
        if(strlen($str)==3){
            $s=substr($str,-2,2);
            $m=substr($str,-3,1)*60;
            $tot=$s+$m;
        }
        if(strlen($str)==4){
            $s=substr($str,-2,2);
            $m=substr($str,-4,2)*60;
            $tot=$s+$m;
        }
        if(strlen($str)==5){
            $s=substr($str,-2,2);
            $m=substr($str,-4,2)*60;
            $h=substr($str,-5,1)*60*60;
            $tot=$s+$m+$h;
        }
        if(strlen($str)==6){
            $s=substr($str,-2,2);
            $m=substr($str,-4,2)*60;
            $h=substr($str,-6,2)*60*60;
            $tot=$s+$m+$h;
        }
//        echo $str." [".$h."+".$m."+".$s."=".$tot."]<br/>";
        return $tot;
    }




    public function getConfig(){
        if(is_file($_SERVER['DOCUMENT_ROOT'].'/../config/autoload/local.php')){
            $config = require $_SERVER['DOCUMENT_ROOT'].'/../config/autoload/local.php';
        }else{
            $config = require $_SERVER['DOCUMENT_ROOT'].'/../config/autoload/global.php';
        }
    	return $config;
    }

    public function loginAction(){
        $vm= new ViewModel(array('route'=>$this->params()->fromRoute(),));
        $vm->loginCheck=$this->loginCheck();
        if(is_array($vm->loginCheck)){
            header("Content-Type: text/html; charset=UTF-8");
            echo "<script type='text/javascript'>alert('すでにログイン中です。');location.href='/';</script>";
            exit;
        }

        if($this->params()->fromPost('user_id')){
            $Table=new CommonTable();
            $loginCheck=$Table->loginExec($this->params()->fromPost());
            if($loginCheck==true){
                $this->redirect()->toUrl('/');
            }else{
                header("Content-Type: text/html; charset=UTF-8");
                echo "<script type='text/javascript'>alert('ＩＤとパスワードの組み合わせが間違っています。やり直してください。');history.go(-1);</script>";
                exit;
            }
        }
        return $vm;
    }
    public function loginCheck(){
        $Table=new CommonTable();
        return $Table->loginCheck();
    }
    public function loginRedirect(){
        $Table=new CommonTable();
        $da=$Table->loginCheck();
        if($da=='not_logged'){
            $this->redirect()->toUrl("/login");
        }
    }
    public function logoutAction(){
        $Table=new CommonTable();
        $loginCheck=$Table->logoutExec();
        $this->redirect()->toUrl('/');
    }

}
