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

use Common\Model\PushModule;


class OrderTable {

    public function __construct()
    {
        $config=\Custom\Session\UserFunc::getConfig();
        $dbArr=$config['db'];
        $this->adapter = new Adapter($dbArr);
        $this->sql=new Sql($this->adapter);
        $this->config=$config;
    }


    public function getEstimateInfo($q){
        $qry=$this->sql->select("order_estimate")->where("email_link_security_key='".$q."'");
        $res=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        return $res;
    }

    public function setEstimateSignature($p){
        if($p['signature']=='text'){
            $data['email_signature']='t';
        }else{
            $data['email_signature']='f';
        }
        if($p['signature']=='text'){
            $data['email_signature_text']=$p['signature_text'];
        }
        if($p['signature']=='image'){
            if($_FILES['signature_file']['error']!='0'){
                header('Content-Type: text/html; charset=utf-8');
                $translate = $this->getServiceLocator()->get('viewhelpermanager')->get('translate');
                echo "<script type='text/javascript'>alert('正常なイメージをアップロードしてください。');history.go(-1);</script>";
                exit;
            }
            if(!strstr($_FILES['signature_file']['type'],'png') && !strstr($_FILES['signature_file']['type'],'gif')){
                header('Content-Type: text/html; charset=utf-8');
                $translate = $this->getServiceLocator()->get('viewhelpermanager')->get('translate');
                echo "<script type='text/javascript'>alert('PNGやGIFイメージをアップロードしてください。');history.go(-1);</script>";
                exit;
            }
            if(strstr($_FILES['signature_file']['type'],'png')){
                $ext='png';
            }else{
                $ext='gif';
            }
            move_uploaded_file($_FILES['signature_file']['tmp_name'], $_SERVER['DOCUMENT_ROOT'].'/../../manage.gngservice.jp/data/order/estimate/Estimate_'.$p['estimate_code'].'_signature.image');
            $data['email_signature_filename']='/data/order/estimate/Estimate_'.$p['estimate_code'].'_signature.image';
        }

        $data['estimate_status']='signed_signature';
        $data['email_signature_datetime']=date("Y-m-d H:i:s");

        $qry=$this->sql->update("order_estimate")->set($data)->where("idx='".$p['idx']."' and estimate_code='".$p['estimate_code']."'");
        $this->sql->prepareStatementForSqlObject($qry)->execute();
        @unlink($_SERVER['DOCUMENT_ROOT'].'/../../manage.gngservice.jp/data/order/estimate/Estimate_'.$p['estimate_code'].'.pdf');
        return true;
    }



    public function getOrderInfo($q){
        $qry=$this->sql->select("order_order")->where("email_link_security_key='".$q."'");
        $res=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        return $res;
    }

    public function setOrderSignature($p){
        if($p['signature']=='text'){
            $data['email_signature']='t';
        }else{
            $data['email_signature']='f';
        }
        if($p['signature']=='text'){
            $data['email_signature_text']=$p['signature_text'];
        }
        if($p['signature']=='image'){
            if($_FILES['signature_file']['error']!='0'){
                header('Content-Type: text/html; charset=utf-8');
                $translate = $this->getServiceLocator()->get('viewhelpermanager')->get('translate');
                echo "<script type='text/javascript'>alert('正常なイメージをアップロードしてください。');history.go(-1);</script>";
                exit;
            }
            if(!strstr($_FILES['signature_file']['type'],'png') && !strstr($_FILES['signature_file']['type'],'gif')){
                header('Content-Type: text/html; charset=utf-8');
                $translate = $this->getServiceLocator()->get('viewhelpermanager')->get('translate');
                echo "<script type='text/javascript'>alert('PNGやGIFイメージをアップロードしてください。');history.go(-1);</script>";
                exit;
            }
            if(strstr($_FILES['signature_file']['type'],'png')){
                $ext='png';
            }else{
                $ext='gif';
            }
            move_uploaded_file($_FILES['signature_file']['tmp_name'], $_SERVER['DOCUMENT_ROOT'].'/../../manage.gngservice.jp/data/order/order/Order_'.$p['order_code'].'_signature.image');
            $data['email_signature_filename']='/data/order/order/Order_'.$p['order_code'].'_signature.image';
        }
        $data['order_status']='signed_signature';
        $data['email_signature_datetime']=date("Y-m-d H:i:s");

        $qry=$this->sql->update("order_order")->set($data)->where("idx='".$p['idx']."' and order_code='".$p['order_code']."'");
        $this->sql->prepareStatementForSqlObject($qry)->execute();
        @unlink($_SERVER['DOCUMENT_ROOT'].'/../../manage.gngservice.jp/data/order/order/Order_'.$p['order_code'].'.pdf');
        return true;
    }

























    public function setDefaultUserEmail($g){
        $qry=$this->sql->select("user")->where("idx='".$g['idx']."'");
        $userdata=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        $qry=$this->sql->update("user")->set(array("email"=>$userdata['tel']))->where("idx='".$g['idx']."'");
        $this->sql->prepareStatementForSqlObject($qry)->execute();
    }

    public function getKatsukiDateList(){
        $qry=$this->sql->select("krapp_manage_table")->where("time_limit_text1>'".date("Ymd")."'")->order("user_email asc");
        $res=$this->sql->prepareStatementForSqlObject($qry)->execute();
        foreach($res as $r){
            $rets=$r;
            echo $r['id']." , ".$r['user_email']." , ".$r['time_limit_text1']."<br/>";
            $qry=$this->sql->select("user_special_study")->where("user_idx='".$r['user_email']."'")->order("end_date desc")->limit(1);
            $uss=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            print_r($uss);
            echo "<br/>";

            $return[]=$rets;
        }
        return $return;
    }


    public function search_zipcode_jp($p){
        $p['zipcode']=stripslashes(strip_tags($p['zipcode']));
        $qry=$this->sql->select("zipcode_jp")->where("zipcode='".$p['zipcode']."'");
        $rr=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        return $rr;
    }


    public function getUserFamilyInfo($data){
        $qry=$this->sql->select("user")->where("upper_user_idx='".$data['idx']."'");
        $res=$this->sql->prepareStatementForSqlObject($qry)->execute();
        return $res;
    }

    public function saveKatsukiStartData($p){
        for($i=1;$i<=15;$i++){
            $data['time_limit_text'.$i]=$p['time_limit_text'.$i];
        }
        for($i=1;$i<=4;$i++){
            $data['course_text'.$i]=$p['course_text'.$i];
        }
        $qry=$this->sql->update("krapp_manage_table")->set($data)->where("user_email='".$p['user_idx']."'");
        $this->sql->prepareStatementForSqlObject($qry)->execute();
        return true;
    }
    public function saveSendedMail($params,$transform){
        $qry=$this->sql->insert("user_receive_mail")
                ->values(array(
                        "user_idx"=>$params['userinfo']['idx'],
                        "email"=>$params['email'],
                        "mail_code"=>$params['mail_code'],
                        "title"=>$params['title'],
                        "content"=>$params['skin_template']
                    ));
        $this->sql->prepareStatementForSqlObject($qry)->execute();
    }


    public function getMailForm($mail_code){
        $qry=$this->sql->select("mailform")->where("mail_code='".$mail_code."'");
        return $this->sql->prepareStatementForSqlObject($qry)->execute()->current();
    }

    public function getUserMailLog($uc){
        $qry=$this->sql->select("user_receive_mail")->where("user_idx='".$uc['idx']."'")->order("wdate asc");
        return $this->sql->prepareStatementForSqlObject($qry)->execute();
    }


    public function setmailForm($p){
        $data=array(
            "title"=>$p['title'],
            "contents"=>$p['contents'],
            "edate"=>date("YmdHis")
        );
        $qry=$this->sql->update("mailform")->set($data)->where("mail_code='".$p['mail_code']."'");
        return $this->sql->prepareStatementForSqlObject($qry)->execute();
    }

    public function changeYuukoukikann($p){
        $data=array(
            "startdate"=>$p['yuukoukikann_start_date'],
            "enddate"=>$p['yuukoukikann_end_date']." 23:59:59",
        );
        $qry=$this->sql->update("user_plan_log")->set($data)->where("idx='".$p['yuukoukikann_idx']."'");
        $this->sql->prepareStatementForSqlObject($qry)->execute();

        $data=array(
            "start_date"=>$p['yuukoukikann_start_date'],
            "end_date"=>$p['yuukoukikann_end_date']." 23:59:59",
        );
        $qry=$this->sql->update("user_special_study")->set($data)->where("plan_log_idx='".$p['yuukoukikann_idx']."'");
        $this->sql->prepareStatementForSqlObject($qry)->execute();

        for($i=0;$i<sizeof($p['pidx']);$i++){
            $qry=$this->sql->select("user_special_kikan")
                ->where(array(
                    "user_idx"=>$p['user_idx'][$i],
                    "pidx"=>$p['pidx'][$i],
                    "cidx"=>$p['cidx'][$i],
                    "midx"=>$p['midx'][$i],
                    "lidx"=>$p['lidx'][$i],
                    ));
            $chk=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            if($chk['startdate']!=''){
                $qry=$this->sql->update("user_special_kikan")
                    ->set(array(
                        "startdate"=>new Expression("concat('".substr($p['startdate'][$i],0,10)." 00:00:00')"),
                        "enddate"=>new Expression("concat('".substr($p['enddate'][$i],0,10)." 23:59:59')")
                        ))
                    ->where(array(
                        "user_idx"=>$p['user_idx'][$i],
                        "pidx"=>$p['pidx'][$i],
                        "cidx"=>$p['cidx'][$i],
                        "midx"=>$p['midx'][$i],
                        "lidx"=>$p['lidx'][$i],
                        ));
                $this->sql->prepareStatementForSqlObject($qry)->execute();
            }else{
                $qry=$this->sql->insert("user_special_kikan")
                    ->values(array(
                        "user_idx"=>$p['user_idx'][$i],
                        "pidx"=>$p['pidx'][$i],
                        "cidx"=>$p['cidx'][$i],
                        "midx"=>$p['midx'][$i],
                        "lidx"=>$p['lidx'][$i],
                        "startdate"=>$p['startdate'][$i],
                        "enddate"=>$p['enddate'][$i],
                        "wdate"=>new Expression("now()"),
                        ));
                $this->sql->prepareStatementForSqlObject($qry)->execute();
            }
        }
        return true;
    }


    public function getMailFormData(){
        $qry=$this->sql->select("mailform")->order("mail_code asc");
        $ret=$this->sql->prepareStatementForSqlObject($qry)->execute();
        return $ret;
    }


    public function updateMemo($p){
        $qry=$this->sql->update("user")->set(array("memo"=>$p['val']))->where("idx='".$p['user_idx']."'");
        $ret=$this->sql->prepareStatementForSqlObject($qry)->execute();
        if($ret){
            return true;
        }else{
            return false;
        }
    }
    public function updatePaymentMemo($p){
        $qry=$this->sql->update("user_payment")->set(array("memo"=>$p['val']))->where("idx='".$p['idx']."'");
        $ret=$this->sql->prepareStatementForSqlObject($qry)->execute();
        if($ret){
            return true;
        }else{
            return false;
        }
    }
    public function updatePaymentDeliveryStatus($p){
        $qry=$this->sql->update("user_payment")->set(array("delivery_status"=>$p['val']))->where("idx='".$p['idx']."'");
        $ret=$this->sql->prepareStatementForSqlObject($qry)->execute();
        if($ret){
            return true;
        }else{
            return false;
        }
    }
    public function updatePaymentIncomeMemo($p){
        $qry=$this->sql->update("user_payment_income")->set(array("memo"=>$p['val']))->where("idx='".$p['idx']."'");
        $ret=$this->sql->prepareStatementForSqlObject($qry)->execute();
        if($ret){
            return true;
        }else{
            return false;
        }
    }

    /* 2017-01-19 - saveExamPoint - drapiece */
    public function saveExamPoint($p){
        $qry=$this->sql->select("point_data")->where("idx='".$p['idx']."'");
        $res=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        for($i=1;$i<=30;$i++){
            $diff=false;

            $data['m'.$i]=$p['m'.$i];
            if($p['m'.$i]==''){
                $data['m'.$i]=null;
            }
            if($p['m'.$i]!=$res['m'.$i]){
                $diff=true;
            }
            $data['p'.$i]=$p['p'.$i];
            if($p['p'.$i]==''){
                $data['p'.$i]=null;
            }
            if($p['p'.$i]!=$res['p'.$i]){
                $diff=true;
            }
            if($diff==true){
                $data['da'.$i]=new Expression("now()");
            }

            if($p['m'.$i]=='' && $p['p'.$i]==''){
                $data['da'.$i]='';
            }

        }
        $data['udate']=new Expression("now()");
        $qry=$this->sql->update("point_data")
                  ->set($data)
                  ->where("idx='".$p['idx']."'");
        return $this->sql->prepareStatementForSqlObject($qry)->execute();
    }

    /* 2017-01-19 - getTestPointSet - drapiece */
    public function getTestPointSet($p){
        $qry=$this->sql->select("point_data")->where("point_data.idx='".$p['idx']."'");
        $qry->join("point","point_data.exam_idx=point.idx",array('exam_name','exam_start_num','exam_end_num','main_start_num','main_end_num','pattern_start_num','pattern_end_num','exam_num_text','exam_start','exam_end','user_class'),"INNER");
        $res=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        return $res;
    }

    public function saveTestAddData($p){
        $exp=explode("|",$p['test_code']);
        $test_idx=$exp[0];
        $cidx=$exp[1];
        $qry=$this->sql->select("point_data")->where("exam_idx='".$test_idx."' and cidx='".$cidx."' and user_idx='".$p['user_idx']."'");
        $chk=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();

        $qry=$this->sql->select("user")->columns(array("user_class"=>"user_class"))->where("idx='".$p['user_idx']."'");
        $uinfo=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        $user_class=$uinfo['user_class'];
        if($chk['idx']==''){
            $qry=$this->sql->insert("point_data")
                        ->values(array(
                            "exam_idx"=>$test_idx,
                            "cidx"=>$cidx,
                            "user_idx"=>$p['user_idx'],
                            "user_class"=>$user_class,
                            "wdate"=>new Expression("now()"),
                            "udate"=>new Expression("now()"),
                          ));
            $this->sql->prepareStatementForSqlObject($qry)->execute();
        }
        return true;
    }

    /* 2017-01-18 - getTestList - drapiece */
    public function getTestList($p){
        $qry=$this->sql->select("user")->columns(array("user_class"=>"user_class","idx"=>"idx"))->where("idx='".$p['idx']."'");
        $userinfo=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();

        $qry=$this->sql->select("point")->columns(array("exam_name"=>"exam_name","idx"=>"idx","course_idxs"=>"course_idxs"))->where("delflg='n'");
        $res=$this->sql->prepareStatementForSqlObject($qry)->execute();
        foreach($res as $r){
          $courseinfo[]=$r;
        }


        $ci=0;
        foreach($courseinfo as $co){
          $return_course[]=$co;
          $cn=explode(",",$co['course_idxs']);

          $clist=null;
          for($i=0;$i<sizeof($cn);$i++){
            if($cn[$i]!=''){
              $qry=$this->sql->select("plan_course")->columns(array("cidx"=>"cidx"));
              $qry->join("plan","plan_course.pidx=plan.idx",array(),"INNER");
              $qry->join("course","plan_course.cidx=course.idx",array("course_name_short"=>"course_name_short","course_name"=>"course_name"),"INNER");
              $qry->join("user_plan","user_plan.plan=plan.plan_code",array(),"INNER");
              $qry->where("course.idx='".$cn[$i]."'");
              $qry->where("user_plan.user_idx='".$p['idx']."'");
              $qry->order("plan_course.seq asc");
              $courseres=$this->sql->prepareStatementForSqlObject($qry)->execute();

              /* 2017-01-05 - if special plan - drapiece */
              if($courseres->count()==0){
                $qry=$this->sql->select("plan_course")->columns(array("cidx"=>"cidx"));
                $qry->join("plan","plan_course.pidx=plan.idx",array(),"INNER");
                $qry->join("course","plan_course.cidx=course.idx",array("course_name_short"=>"course_name_short","course_name"=>"course_name"),"INNER");
                $qry->join("user_special_study","user_special_study.special_vals=plan.plan_code",array(),"INNER");
                $qry->where("course.idx='".$cn[$i]."'");
                $qry->where("user_special_study.user_idx='".$p['idx']."' and user_special_study.special_type='plan' and user_special_study.start_date<now() and user_special_study.end_date>now()");
                $qry->order("plan_course.seq asc");
                $courseres=$this->sql->prepareStatementForSqlObject($qry)->execute();
              }
              foreach($courseres as $cl){
                $qry=$this->sql->select("point_data")->where("cidx='".$cl['cidx']."' and user_idx='".$p['idx']."'");
                $res=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
                if($res['idx']!=''){
                    $cl['point_exists']='exists';
                }else{
                    $cl['point_exists']='not_exists';
                }

                $clist[]=$cl;
              }
            }
          }
          $return_course[$ci]['courseInfo']=$clist;
          $ci++;
        }
        return $return_course;
    }










    /* 2016-12-20 - cancelSpecialStudy - drapiece */
    public function cancelSpecialStudy($p){
        $qry=$this->sql->select("user_plan_log")->where("idx='".$p['idx']."' and user_idx='".$p['user_idx']."'");
        $res=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        $qry=$this->sql->select("user_special_study")->where("plan_log_idx='".$res['idx']."' and user_idx='".$res['user_idx']."'");
        $pres=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        if($pres['idx']!=''){
            //Delete
            $qry=$this->sql->delete("user_special_study")->where("idx='".$pres['idx']."'");
            $this->sql->prepareStatementForSqlObject($qry)->execute();

            //Log
            $qry=$this->sql->insert("user_plan_log")
                      ->values(array(
                            "user_idx"=>$res['user_idx'],
                            "log_type"=>$res['log_type']."_stop",
                            "class"=>$res['class'],
                            "plan"=>$res['plan'],
                            "course"=>$res['course'],
                            "app"=>$res['app'],
                            "wdate"=>new Expression("now()"),
                            "startdate"=>$res['startdate'],
                            "enddate"=>$res['enddate']
                        ));
            $this->sql->prepareStatementForSqlObject($qry)->execute();
        }
        return true;
    }




    /* 2019-02-18 - cancelFamilyPlan - drapiece */
    public function cancelFamilyPlan($p){
        $qry=$this->sql->select("user_payment_family_set")->where("sub_user_idx='".$p['user_idx']."'");
        $res=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        $qry=$this->sql->delete("user_payment_family_set")->where("sub_user_idx='".$p['user_idx']."' and user_idx='".$res['user_idx']."'");
        $pres=$this->sql->prepareStatementForSqlObject($qry)->execute();
        if($res['idx']!=''){
            return true;
        }else{
            return false;
        }
    }





    /* 2016-12-20 - saveSpecialStudy - drapiece */
    public function saveSpecialStudy($p,$arn=null){
        $data=array(
            "user_idx"=>$p['user_idx'],
            "log_type"=>$p['special_type'],
            "startdate"=>$p['special_start_date'],
            "enddate"=>$p['special_end_date']." 23:59:59",
            "wdate"=>new Expression("now()"),
        );

        switch($p['special_type']){
            case"plan":$data['plan']=$p['special_plan'];$data['class']=$p['special_class'];$p['special_vals']=$p['special_plan'];break;
            case"course":$data['course']=$p['special_course'];$data['class']=$p['special_class'];$p['special_vals']=$p['special_course'];break;
            case"app":$data['app']=$p['special_app'];$p['special_vals']=$p['special_app'];break;
        }


        $qry=$this->sql->insert("user_plan_log")
                  ->values($data);
        $this->sql->prepareStatementForSqlObject($qry)->execute();

        $log_idx=$this->adapter->getDriver()->getLastGeneratedValue();

        $qry=$this->sql->insert("user_special_study")
                    ->values(array(
                        "plan_log_idx"=>$log_idx,
                        "user_idx"=>$p['user_idx'],
                        "special_type"=>$p['special_type'],
                        "special_class"=>$p['special_class'],
                        "special_vals"=>$p['special_vals'],
                        "start_date"=>$p['special_start_date'],
                        "end_date"=>$p['special_end_date']." 23:59:59",
                      ));
        $this->sql->prepareStatementForSqlObject($qry)->execute();

        return true;
    }


    /* 2016-12-20 - saveSpecialStudy - drapiece */
    public function saveHonbanStudy($p,$arn=null){


//        print_r($p);
//        exit;

        $qry=$this->sql->select("user")->where("idx='".$p['user_idx']."'");
        $user_chk=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();

        if($user_chk['user_class']!=$p['original_class']){
            $qry=$this->sql->update("user")->set(array("user_class"=>$p['original_class']))->where("idx='".$p['user_idx']."'");
            $this->sql->prepareStatementForSqlObject($qry)->execute();
        }

        for($i=1;$i<20;$i++){
            if($p['honban_'.$i]!='' || $p['honban_past_'.$i]!=''){
                if($p['honban_past_'.$i]!=''){
                    if($p['honban_past_'.$i] != $p['honban_'.$i]){
                        $qry=$this->sql->insert("user_plan_log")
                             ->values(array(
                                    "user_idx"=>$p['user_idx'],
                                    "log_type"=>"stop",
                                    "plan"=>$p['honban_past_'.$i],
                                    "wdate"=>new Expression("now()"),
                                ));
                        $this->sql->prepareStatementForSqlObject($qry)->execute();
                        $qry=$this->sql->delete("user_plan")->where("user_idx='".$p['user_idx']."' and plan='".$p['honban_past_'.$i]."'");
                        $this->sql->prepareStatementForSqlObject($qry)->execute();
                    }
                }

                if($p['honban_'.$i]!=''){
                    if($p['honban_past_'.$i] != $p['honban_'.$i]){
                        $qry=$this->sql->insert("user_plan_log")
                             ->values(array(
                                    "user_idx"=>$p['user_idx'],
                                    "log_type"=>"main_plan",
                                    "plan"=>$p['honban_'.$i],
                                    "wdate"=>new Expression("now()"),
                                ));
                        $this->sql->prepareStatementForSqlObject($qry)->execute();
                        $qry=$this->sql->insert("user_plan")->values(array(
                            "user_idx"=>$p['user_idx'],
                            "plan"=>$p['honban_'.$i],
                            "wdate"=>new Expression("now()"),
                            "edate"=>new Expression("now()"),
                            "device_num"=>"3"
                        ));
                        $this->sql->prepareStatementForSqlObject($qry)->execute();
                    }
                }

            }
        }
        return true;
    }



    /* 2017-07-25 - add Special Startdate - drapiece */
    public function addStartdateToLecture($p,$arn){
        if(sizeof($arn)!=0){
            foreach($arn as $a){
                $qry=$this->sql->delete("user_special_kikan")
                        ->where(array("user_idx"=>$p['user_idx'],
                            "pidx"=>$a['pidx'],
                            "cidx"=>$a['cidx'],
                            "midx"=>$a['midx'],
                            "lidx"=>$a['lidx']));
                $this->sql->prepareStatementForSqlObject($qry)->execute();
            }
        }
        if($p['lecture_start']=='today_start'){
            if(sizeof($arn)!=0){
                foreach($arn as $a){
                    $qry=$this->sql->insert("user_special_kikan")
                            ->values(array(
                                "user_idx"=>$p['user_idx'],
                                "pidx"=>$a['pidx'],
                                "cidx"=>$a['cidx'],
                                "midx"=>$a['midx'],
                                "lidx"=>$a['lidx'],
                                "startdate"=>date("Y-m-d H:i:s",time()),
                                "enddate"=>date("Y-m-d H:i:s",$a['enddate']),
                                "wdate"=>new Expression("now()"),
                              ));
                    $this->sql->prepareStatementForSqlObject($qry)->execute();
                }
            }
        }else if($p['lecture_start']=='original_start'){
            if(sizeof($arn)!=0){
                foreach($arn as $a){
                    $qry=$this->sql->insert("user_special_kikan")
                            ->values(array(
                                "user_idx"=>$p['user_idx'],
                                "pidx"=>$a['pidx'],
                                "cidx"=>$a['cidx'],
                                "midx"=>$a['midx'],
                                "lidx"=>$a['lidx'],
                                "startdate"=>date("Y-m-d H:i:s",$a['new_startdate']),
                                "enddate"=>date("Y-m-d H:i:s",$a['new_enddate']),
                                "wdate"=>new Expression("now()"),
                              ));
                    $this->sql->prepareStatementForSqlObject($qry)->execute();
                }
            }
        }
    }


    /* 2016-12-16 - get all plan list - drapiece */
    public function getUserDefaultPlan($user_idx){
        $qry=$this->sql->select("user_plan")->where("user_idx='".$user_idx."'");
        return $this->sql->prepareStatementForSqlObject($qry)->execute();
    }
    /* 2019-02-16 - get family's plan list - drapiece */
    public function getUserFamilyPlan($user_idx){
        $qry=$this->sql->select("user_payment_family_set")->where("sub_user_idx='".$user_idx."'");
        $urow=$this->sql->prepareStatementForSqlObject($qry)->execute();
        foreach($urow as $ur){
            $qry=$this->sql->select("user_plan")->where("user_idx='".$ur['user_idx']."'");
            $qry->join("plan","user_plan.plan=plan.plan_code",array("plan_name"=>"plan_name"),"LEFT");
            $urrow=$this->sql->prepareStatementForSqlObject($qry)->execute();
            foreach($urrow as $urr){
                $urr['idx']=$ur['idx'];
                $urr['log_type']='app';
                $urr['share']='shared';
                $urreturn[]=$urr;
                unset($urr);
            }



            $qry=$this->sql->select("user_special_study")->where("user_idx='".$ur['user_idx']."' and start_date<now()");
            $qry->join("plan","user_special_study.special_vals=plan.plan_code",array("plan_name"=>"plan_name"),"LEFT");
            $checkres=$this->sql->prepareStatementForSqlObject($qry)->execute();
            foreach($checkres as $cr){
                $show=false;
                $jidoukousinn=false;
                if(strtotime($cr['end_date'])>=time()){
                    $show=true;
                }else if(strtotime($cr['end_date'])<time() && date("Y-m-d",strtotime($cr['end_date']))==date("Y-m-d")){
                    if($cr['payment_idx']!=''){
                       $qry=$this->sql->select("user_payment_auto")->where("start_pidx='".$cr['payment_idx']."'");
                       $payres=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
                        if($payres['idx']!='' && ($payres['executed_status']=='sended' || $payres['executed_status']=='')){
                            $show=true;
                            $jidoukousinn=true;
                        }
                    }
                }
                if($show==true){
                    $urr['idx']=$ur['idx'];
                    $urr['plan_name']=$cr['plan_name'];
                    $urr['plan']=$cr['special_vals'];
                    $urr['log_type']='app';
                    $urr['share']='shared';
                    $urr['wdate']=$cr['start_date'];
                    $urreturn[]=$urr;
                    unset($urr);
                }
            }








        }
        return $urreturn;
    }




    public function getNowPlanList(){
        $qry=$this->sql->select("plan");
        return $this->sql->prepareStatementForSqlObject($qry)->execute();
    }
    public function getNowCourseList(){
        $qry=$this->sql->select("course");
        return $this->sql->prepareStatementForSqlObject($qry)->execute();
    }
    public function getNowAppList(){
        $qry=$this->sql->select("app");
        return $this->sql->prepareStatementForSqlObject($qry)->execute();
    }

    /* 2016-12-15 - load user's info - drapiece */
    public function getUsersStatus($q){
        if($q['idx']==''){
            $idxs=substr($q['idxs'],0,strlen($q['idxs'])-1);
            $qry=$this->sql->select("user")
                      ->columns(array(
                            "name"=>new Expression("concat(fname_ascii,' ',lname_ascii)"),
                            "idx"=>"idx",
                        ))
                      ->where("idx in (".$idxs.")");
            $idxss=$this->sql->prepareStatementForSqlObject($qry)->execute();
            $uu=array();
            foreach($idxss as $idss){
                $qry=$this->sql->select("user_plan")->where("user_idx='".$idss['idx']."'");
                $qry->join("plan","plan.plan_code=user_plan.plan",array("plan_code"=>"plan_code","pidx"=>"idx"),"INNER");
                $rrr=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
                $idss['plan_code']=$rrr['plan_code'];

                $qry=$this->sql->select("plan_course")->where("pidx='".$rrr['pidx']."'");
                $qry->join("course","plan_course.cidx=course.idx",array("course_code"=>"course_code"),"INNER");
                $plans=$this->sql->prepareStatementForSqlObject($qry)->execute();
                $courses='';
                foreach($plans as $pl){
                    $courses.=$pl['course_code']." ";
                }
                $idss['course_code']=$courses;
                $uu[]=$idss;
            }
            return $uu;
        }else{
            $qry=$this->sql->select("user")
                      ->columns(array(
                            "name"=>new Expression("concat(fname_ascii,' ',lname_ascii)"),
                            "idx"=>"idx",
                        ))
                      ->where("idx in (".$q['idx'].")");
            $idxss=$this->sql->prepareStatementForSqlObject($qry)->execute();
            $uu=array();
            foreach($idxss as $idss){
                $qry=$this->sql->select("user_plan")->where("user_idx='".$idss['idx']."'");
                $qry->join("plan","plan.plan_code=user_plan.plan",array("plan_code"=>"plan_code","pidx"=>"idx"),"INNER");
                $rrr=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
                $idss['plan_code']=$rrr['plan_code'];

                $qry=$this->sql->select("plan_course")->where("pidx='".$rrr['pidx']."'");
                $qry->join("course","plan_course.cidx=course.idx",array("course_code"=>"course_code"),"INNER");
                $plans=$this->sql->prepareStatementForSqlObject($qry)->execute();
                $courses='';
                foreach($plans as $pl){
                    $courses.=$pl['course_code']." ";
                }
                $idss['course_code']=$courses;
                $uu[]=$idss;
            }

        }
        return $uu;
    }

    /* 2016-12-14 - user's plan log - drapiece */
    public function getUserPlanLog($p){
        $qry=$this->sql->select("user_plan_log")->where("user_idx='".$p['idx']."'");
        $res=$this->sql->prepareStatementForSqlObject($qry)->execute();
        foreach($res as $r){
            if($r['log_type']=='main_plan' || $r['log_type']=='plan' || $r['log_type']=='plan_stop'){
                $qry=$this->sql->select("plan")->where("plan_code='".$r['plan']."'");
                $plans=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
                $r['plan_name']=$plans['plan_name'];
                if(!$r['startdate']){
                    $r['startdate']=$plans['startdate'];
                    $r['enddate']=$plans['enddate'];
                }
            }else if($r['log_type']=='course' || $r['log_type']=='course_stop'){
                $qry=$this->sql->select("course")->where("course_code='".$r['course']."'");
                $course=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
                $r['plan_name']=$course['course_name'];
            }else if($r['log_type']=='app' || $r['log_type']=='app_stop'){
                $qry=$this->sql->select("app")->where("appcode='".$r['app']."'");
                $course=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
                $r['plan_name']=$course['app_name'];
            }
            $qry=$this->sql->select("user_special_study")->where("plan_log_idx='".$r['idx']."'");
            $res=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            if($res['idx']!=''){
                $r['exists_added']='y';
            }else{
                $r['exists_added']='n';
            }
            $rr[]=$r;
        }
        return $rr;
    }
    /* 2017-07-28 - drapiece */
    public function getUserPlanLogWithIdx($p){
        $qry=$this->sql->select("user_plan_log")->where("idx='".$p."'");
        $res=$this->sql->prepareStatementForSqlObject($qry)->execute();
        foreach($res as $r){
            if($r['log_type']=='main_plan' || $r['log_type']=='plan' || $r['log_type']=='plan_stop'){
                $qry=$this->sql->select("plan")->where("plan_code='".$r['plan']."'");
                $plans=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
                $r['plan_name']=$plans['plan_name'];
                if(!$r['startdate']){
                    $r['startdate']=$plans['startdate'];
                    $r['enddate']=$plans['enddate'];
                }
            }else if($r['log_type']=='course' || $r['log_type']=='course_stop'){
                $qry=$this->sql->select("course")->where("course_code='".$r['course']."'");
                $course=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
                $r['plan_name']=$course['course_name'];
            }else if($r['log_type']=='app' || $r['log_type']=='app_stop'){
                $qry=$this->sql->select("app")->where("appcode='".$r['app']."'");
                $course=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
                $r['plan_name']=$course['app_name'];
            }
            $qry=$this->sql->select("user_special_study")->where("plan_log_idx='".$r['idx']."'");
            $res=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            if($res['idx']!=''){
                $r['exists_added']='y';
            }else{
                $r['exists_added']='n';
            }
            $rr[]=$r;
        }
        return $r;
    }


    /* 2016-10-17 - 질문사항 가져오기 - drapiece */
    public function getQnaUserInfo($p){
        $uidx=$p['idx'];
        $qry=$this->sql->select("qna")->where("user_idx='".$uidx."'");
        $qry->join("qna_textbundle","qna.text=qna_textbundle.idx",array("text_name"=>"title"),"LEFT");
        $res=$this->sql->prepareStatementForSqlObject($qry)->execute();
        $i=0;
        foreach($res as $r){
            $ra[$i]=$r;
            $i++;
        }
        $return=$ra;

        return $return;
    }

    /* 2016-10-06 - 각종 시험정보 가져오기 - drapiece */
    public function getTestUserInfo($p){
        $uidx=$p['idx'];
        $qry=$this->sql->select("exam_answer")->where("user_idx='".$uidx."'");
        $qry->join("exam_data","exam_data.exam_id=exam_answer.exam_id",array("exam_title"=>"exam_title","exam_question"=>"exam_question"),"LEFT");
        $res=$this->sql->prepareStatementForSqlObject($qry)->execute();
        $i=0;
        foreach($res as $r){
            $ra[$i]=$r;
            $qry=$this->sql->select("exam_answer")->columns(array("cnt"=>new Expression("count(*)")))->where("exam_id='".$r['exam_id']."' and correct_nums>='".$r['correct_nums']."'");
            $cnt=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            $ra[$i]['score']=$cnt['cnt']-1;
            $i++;
        }
        $return['ksko']=$ra;


        $qry=$this->sql->select("point_data")->where("user_idx='".$uidx."'");
        $qry->join("point",
                    "point.idx=point_data.exam_idx",
                    array(
                        "exam_name"=>"exam_name",
                        "exam_start_num"=>"exam_start_num",
                        "main_start_num"=>"main_start_num",
                        "pattern_start_num"=>"pattern_start_num",
                        "exam_end_num"=>"exam_end_num",
                        "main_end_num"=>"main_end_num",
                        "pattern_end_num"=>"pattern_end_num",
                    ),
                    "LEFT");
        $qry->join("course","course.idx=point_data.cidx",array("course_name_short"=>"course_name_short"),"LEFT");
        $res=$this->sql->prepareStatementForSqlObject($qry)->execute();
        $i=0;
        foreach($res as $r){
            $rj[$i]=$r;
//            $qry=$this->sql->select("point_data")->where("exam_idx='".$r['exam_idx']."'")->order(new Expression("sum(IFNULL(m1,0)+IFNULL(m2,0)+IFNULL(m3,0)+IFNULL(m4,0)+IFNULL(m5,0)+IFNULL(m6,0)+IFNULL(m7,0)+IFNULL(m8,0)+IFNULL(m9,0)+IFNULL(m10,0)+IFNULL(m11,0)+IFNULL(m12,0)+IFNULL(m13,0)+IFNULL(m14,0)+IFNULL(m15,0)+IFNULL(m16,0)+IFNULL(m17,0)+IFNULL(m18,0)+IFNULL(m19,0)+IFNULL(m20,0)+IFNULL(m21,0)+IFNULL(m22,0)+IFNULL(m23,0)+IFNULL(m24,0)+IFNULL(m25,0)+IFNULL(m26,0)+IFNULL(m27,0)+IFNULL(m28,0)+IFNULL(m29,0)+IFNULL(m30,0)) desc"));
            $qry=$this->sql->select("point_data")->where("exam_idx='".$r['exam_idx']."'");
            $cnts=$this->sql->prepareStatementForSqlObject($qry)->execute();
            foreach($cnts as $c){
//                print_r($c);
            }
            $rj[$i]['score']=$cnt['cnt']-1;
            $i++;
        }
        $return['kj']=$rj;

        return $return;
    }


    /* 2016-10-03 - 단체 회원 등록기 - drapiece */
    public function addMemberCSV($p){
        $bcrypt = new Bcrypt();
        $i=0;
        $j=0;
        $rets=[];
        for($i=0;$i<sizeof($p['tel']);$i++){

            $qry=$this->sql->select("user")->where("tel='".$p['tel'][$i]."'");
            $chk=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();

            $pass = $bcrypt->create($p['password'][$i]);

            if($chk['idx']==''){
                $insert=false;
                foreach($p['register'] as $reg){
                    if($reg==$p['tel'][$i]){
                        $insert=true;
                    }
                }
                if($insert==true){
                    $qry=$this->sql->insert("user")
                        ->values(array(
                            "tel"=>$p['tel'][$i],
                            "email"=>$p['email'][$i],
                            "user_type"=>'direct',
                            "password"=>$pass,
                            "nickname"=>$p['nickname'][$i],
                            "sex"=>$p['sex'][$i],
                            "level"=>"1",
                            "profile_image"=>$pfname,
                            "mobile_number"=>$p['tel'][$i],
                            "email_receive_info"=>"y",
                            "wdate"=>new Expression("now()"),
                            "birth"=>$p['birth'][$i],
                            "fname_ascii"=>$p['fname_ascii'][$i],
                            "lname_ascii"=>$p['lname_ascii'][$i],
                            "fname_kanji"=>$p['fname_kanji'][$i],
                            "lname_kanji"=>$p['lname_kanji'][$i],
                            "fname_kana"=>$p['fname_kana'][$i],
                            "lname_kana"=>$p['lname_kana'][$i],
                            "job"=>$p['job'][$i],
                            "request_plan"=>$p['request_plan'][$i],
                            "user_class"=>$p['user_class'][$i],
                            "zipcode"=>$p['zipcode'][$i],
                            "zip_location"=>$p['zip_location'][$i],
                            "address1"=>$p['address1'][$i],
                            "address2"=>$p['address2'][$i],
                          ));
                    $res=$this->sql->prepareStatementForSqlObject($qry)->execute();
                    $idx=$this->adapter->getDriver()->getLastGeneratedValue();
                    $ppa[]=$idx;

                    $ap['plan']=$p['request_plan'][$i];
                    $ap['user_idx']=$idx;
                    $this->changeUserPlan($ap);
                    $r['tel']=$p['tel'][$i];
                    $r['idx']=$idx;
                    $r['plan']=$ap['plan'];
                    $r['class']=$p['user_class'][$i];
                    $r['password']=$p['password'][$i];
                    $r['email']=$p['email'][$i];
                    $r['fname_kanji']=$p['fname_kanji'][$i];
                    $r['lname_kanji']=$p['lname_kanji'][$i];

                    $rets[]=$r;
                    $j++;
                }
            }
        }


        /*자동으로 패밀리면 패밀리로 넣어준다.*/
        $resultSet = $this->adapter->query("update user as b,user as c set 
        b.user_type='family',
        b.upper_user_idx=c.idx
    where
        left(b.tel,1) in ('A','B','C','D','E','F','G','H','I','J')
        and left(b.tel,6)!='cancel'
        and c.tel=substring(b.tel,2,999)
        and b.upper_user_idx is null;", \Zend\Db\Adapter\Adapter::QUERY_MODE_EXECUTE);


        /*자동으로 패밀리면 패밀리로 넣어준다.*/
        $resultSet = $this->adapter->query("update user as b,user as c set 
        b.user_type='family',
        b.upper_user_idx=c.idx
    where
        right(b.tel,1) in ('A','B','C','D','E','F','G','H','I','J')
        and left(b.tel,6)!='cancel'
        and c.tel=substring(b.tel,1,length(b.tel)-1)
        and b.upper_user_idx is null;", \Zend\Db\Adapter\Adapter::QUERY_MODE_EXECUTE);


        for($i=0;$i<sizeof($ppa);$i++){
            $idx=$ppa[$i];
            $qry=$this->sql->select("user")->columns(array("upper_user_idx"=>"upper_user_idx"))->where("idx='".$idx."'");
            $uidx=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();

            if($uidx['upper_user_idx']!=''){
                $qry=$this->sql->insert("user_payment_family_set")->values(array("seq"=>"1","device"=>"3","user_idx"=>$uidx['upper_user_idx'],"sub_user_idx"=>$idx));
                $this->sql->prepareStatementForSqlObject($qry)->execute();
            }
        }

        $ret['cnt']=$j;
        $ret['writers']=$rets;
        return $ret;

    }


    public function addKatsukiCSV($p){
        $true_i=0;

        for($i=0;$i<sizeof($p['tel']);$i++){

            $qry=$this->sql->select("user")->where("tel='".$p['tel'][$i]."'");
            $chk=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            if($chk['idx']!=''){
                $insert=false;
                foreach($p['register'] as $reg){
                    if($reg==$p['tel'][$i]){
                        $insert=true;
                    }
                }
                if($insert==true){
                    $user_idx=$chk['idx'];
                    if($p['time_limit_text1'][$i]==''){$p['time_limit_text1'][$i]='0';}
                    if($p['time_limit_text2'][$i]==''){$p['time_limit_text2'][$i]='0';}
                    if($p['time_limit_text3'][$i]==''){$p['time_limit_text3'][$i]='0';}
                    if($p['time_limit_text4'][$i]==''){$p['time_limit_text4'][$i]='0';}
                    if($p['time_limit_text5'][$i]==''){$p['time_limit_text5'][$i]='0';}
                    if($p['time_limit_text6'][$i]==''){$p['time_limit_text6'][$i]='0';}
                    if($p['time_limit_text7'][$i]==''){$p['time_limit_text7'][$i]='0';}
                    if($p['time_limit_text8'][$i]==''){$p['time_limit_text8'][$i]='0';}
                    if($p['time_limit_text9'][$i]==''){$p['time_limit_text9'][$i]='0';}
                    if($p['time_limit_text10'][$i]==''){$p['time_limit_text10'][$i]='0';}
                    if($p['time_limit_text11'][$i]==''){$p['time_limit_text11'][$i]='0';}
                    if($p['time_limit_text12'][$i]==''){$p['time_limit_text12'][$i]='0';}
                    if($p['time_limit_text13'][$i]==''){$p['time_limit_text13'][$i]='0';}
                    if($p['time_limit_text14'][$i]==''){$p['time_limit_text14'][$i]='0';}
                    if($p['time_limit_text15'][$i]==''){$p['time_limit_text15'][$i]='0';}
                    $qry=$this->sql->update("krapp_manage_table")
                            ->set(array(
                                "time_limit_text1"=>$p['time_limit_text1'][$i],
                                "time_limit_text2"=>$p['time_limit_text2'][$i],
                                "time_limit_text3"=>$p['time_limit_text3'][$i],
                                "time_limit_text4"=>$p['time_limit_text4'][$i],
                                "time_limit_text5"=>$p['time_limit_text5'][$i],
                                "time_limit_text6"=>$p['time_limit_text6'][$i],
                                "time_limit_text7"=>$p['time_limit_text7'][$i],
                                "time_limit_text8"=>$p['time_limit_text8'][$i],
                                "time_limit_text9"=>$p['time_limit_text9'][$i],
                                "time_limit_text10"=>$p['time_limit_text10'][$i],
                                "time_limit_text11"=>$p['time_limit_text11'][$i],
                                "time_limit_text12"=>$p['time_limit_text12'][$i],
                                "time_limit_text13"=>$p['time_limit_text13'][$i],
                                "time_limit_text14"=>$p['time_limit_text14'][$i],
                                "time_limit_text15"=>$p['time_limit_text15'][$i],
                                "course_text1"=>$p['course_text1'][$i],
                                "course_text2"=>$p['course_text2'][$i],
                                "course_text3"=>$p['course_text3'][$i],
                                "course_text4"=>$p['course_text4'][$i],
                              ))
                        ->where("user_email='".$user_idx."'");
                    $this->sql->prepareStatementForSqlObject($qry)->execute();
                    $true_i++;
                }
            }
        }
        $ret['cnt']=$true_i;
        return $ret;
    }



    /* 2017-01-10 - Add Special Study - drapiece */
    public function addSpecialStudyCSV($p){
        $true_i=0;

        for($i=0;$i<sizeof($p['tel']);$i++){

            $qry=$this->sql->select("user")->where("tel='".$p['tel'][$i]."'");
            $chk=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            if($chk['idx']!=''){
                $insert=false;
                foreach($p['register'] as $reg){
                    if($reg==$p['tel'][$i]){
                        $insert=true;
                    }
                }
                if($insert==true){

                    $user_idx=$chk['idx'];
                    unset($pl); unset($co); unset($ap);
                    $pl[]=($p['plan1'][$i]!='')?$p['plan1'][$i]:null;
                    $pl[]=($p['plan2'][$i]!='')?$p['plan2'][$i]:null;
                    $pl = array_filter(array_map('trim',$pl));

                    foreach($pl as $insert_p){
                        $qry=$this->sql->insert("user_plan_log")
                                  ->values(array(
                                        "user_idx"=>$user_idx,
                                        "log_type"=>"plan",
                                        "class"=>$p['class'][$i],
                                        "plan"=>$insert_p,
                                        "wdate"=>new Expression("now()"),
                                        "startdate"=>date("Y-m-d",strtotime($p['startdate'][$i])),
                                        "enddate"=>date("Y-m-d 23:59:59",strtotime($p['enddate'][$i])),
                                    ));
                        $this->sql->prepareStatementForSqlObject($qry)->execute();
                        $log_idx=$this->adapter->getDriver()->getLastGeneratedValue();

                        $qry=$this->sql->insert("user_special_study")
                                    ->values(array(
                                        "plan_log_idx"=>$log_idx,
                                        "user_idx"=>$user_idx,
                                        "special_type"=>"plan",
                                        "special_class"=>$p['class'][$i],
                                        "special_vals"=>$insert_p,
                                        "start_date"=>date("Y-m-d",strtotime($p['startdate'][$i])),
                                        "end_date"=>date("Y-m-d 23:59:59",strtotime($p['enddate'][$i])),
                                      ));
                        $this->sql->prepareStatementForSqlObject($qry)->execute();
                    }

                    $co[]=($p['course1'][$i]!='')?$p['course1'][$i]:null;
                    $co[]=($p['course2'][$i]!='')?$p['course2'][$i]:null;
                    $co[]=($p['course3'][$i]!='')?$p['course3'][$i]:null;
                    $co[]=($p['course4'][$i]!='')?$p['course4'][$i]:null;
                    $co = array_filter(array_map('trim',$co));

                    foreach($co as $insert_c){
                        $qry=$this->sql->insert("user_plan_log")
                                  ->values(array(
                                        "user_idx"=>$user_idx,
                                        "log_type"=>"course",
                                        "class"=>$p['class'][$i],
                                        "course"=>$insert_c,
                                        "wdate"=>new Expression("now()"),
                                        "startdate"=>date("Y-m-d",strtotime($p['startdate'][$i])),
                                        "enddate"=>date("Y-m-d 23:59:59",strtotime($p['enddate'][$i])),
                                    ));
                        $this->sql->prepareStatementForSqlObject($qry)->execute();
                        $log_idx=$this->adapter->getDriver()->getLastGeneratedValue();

                        $qry=$this->sql->insert("user_special_study")
                                    ->values(array(
                                        "plan_log_idx"=>$log_idx,
                                        "user_idx"=>$user_idx,
                                        "special_type"=>"course",
                                        "special_class"=>$p['class'][$i],
                                        "special_vals"=>$insert_c,
                                        "start_date"=>date("Y-m-d",strtotime($p['startdate'][$i])),
                                        "end_date"=>date("Y-m-d 23:59:59",strtotime($p['enddate'][$i])),
                                      ));
                        $this->sql->prepareStatementForSqlObject($qry)->execute();
                    }

                    $ap[]=($p['app1'][$i]!='')?$p['app1'][$i]:null;
                    $ap[]=($p['app2'][$i]!='')?$p['app2'][$i]:null;
                    $ap[]=($p['app3'][$i]!='')?$p['app3'][$i]:null;
                    $ap[]=($p['app4'][$i]!='')?$p['app4'][$i]:null;
                    $ap[]=($p['app5'][$i]!='')?$p['app5'][$i]:null;
                    $ap = array_filter(array_map('trim',$ap));


                    foreach($ap as $insert_a){
                        $qry=$this->sql->insert("user_plan_log")
                                  ->values(array(
                                        "user_idx"=>$user_idx,
                                        "log_type"=>"app",
                                        "class"=>$p['class'][$i],
                                        "app"=>$insert_a,
                                        "wdate"=>new Expression("now()"),
                                        "startdate"=>date("Y-m-d",strtotime($p['startdate'][$i])),
                                        "enddate"=>date("Y-m-d 23:59:59",strtotime($p['enddate'][$i])),
                                    ));
                        $this->sql->prepareStatementForSqlObject($qry)->execute();
                        $log_idx=$this->adapter->getDriver()->getLastGeneratedValue();

                        $qry=$this->sql->insert("user_special_study")
                                    ->values(array(
                                        "plan_log_idx"=>$log_idx,
                                        "user_idx"=>$user_idx,
                                        "special_type"=>"app",
                                        "special_vals"=>$p['app'][$i],
                                        "special_vals"=>$insert_a,
                                        "start_date"=>date("Y-m-d",strtotime($p['startdate'][$i])),
                                        "end_date"=>date("Y-m-d 23:59:59",strtotime($p['enddate'][$i])),
                                      ));
                        $this->sql->prepareStatementForSqlObject($qry)->execute();
                    }
                    $true_i++;
                }
            }
        }
        $ret['cnt']=$true_i;
        return $ret;

    }



    /* 2016-10-03 - 회원 등록기 - drapiece */
    public function addmember($p){
        $qry=$this->sql->select("user")->where("tel='".$p['tel']."'");
        $chk=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();

        $bcrypt = new Bcrypt();
        $pass = $bcrypt->create($p['password']);

        if($_FILES['photo']['error']==0){
            @mkdir($this->config['server_domain']['client_folder'].'/user_photo');
            @move_uploaded_file($_FILES['photo']['tmp_name'],$this->config['server_domain']['client_folder'].'/user_photo/'.$ret['tel']);
            echo $this->config['server_domain']['client_folder'].'/user_photo/'.$ret['tel'];
            $pfname='/user_photo/'.$ret['tel'];
        }

        if($chk['idx']==''){
            $qry=$this->sql->insert("user")
                    ->values(array(
                            "tel"=>$p['tel'],
                            "email"=>$p['email'],
                            "user_type"=>'direct',
                            "password"=>$pass,
                            "nickname"=>$p['nickname'],
                            "sex"=>$p['sex'],
                            "level"=>"1",
                            "profile_image"=>$pfname,
                            "mobile_number"=>$p['tel'],
                            "email_receive_info"=>"y",
                            "wdate"=>new Expression("now()"),
                            "birth"=>$p['birthy']."-".$p['birthm']."-".$p['birthd'],
                            "fname_ascii"=>$p['fname_ascii'],
                            "lname_ascii"=>$p['lname_ascii'],
                            "fname_kanji"=>$p['fname_kanji'],
                            "lname_kanji"=>$p['lname_kanji'],
                            "fname_kana"=>$p['fname_kana'],
                            "lname_kana"=>$p['lname_kana'],
                            "job"=>$p['job'],
                            "profile_english"=>$p['profile_english'],
                            "profile_me"=>$p['profile_me'],
                            "kore1q1"=>$p['kore1q1'],
                            "kore1a1"=>$p['kore1a1'],
                            "kore1q2"=>$p['kore1q2'],
                            "kore1a2"=>$p['kore1a2'],
                            "kore1q3"=>$p['kore1q3'],
                            "kore1a3"=>$p['kore1a3'],
                            "kore1q4"=>$p['kore1q4'],
                            "kore1a4"=>$p['kore1a4'],
                            "kore1q5"=>$p['kore1q5'],
                            "kore1a5"=>$p['kore1a5'],
                            "kore2q1"=>$p['kore2q1'],
                            "kore2a1"=>$p['kore2a1'],
                            "kore2q2"=>$p['kore2q2'],
                            "kore2a2"=>$p['kore2a2'],
                            "kore2q3"=>$p['kore2q3'],
                            "kore2a3"=>$p['kore2a3'],
                            "kore2q4"=>$p['kore2q4'],
                            "kore2a4"=>$p['kore2a4'],
                            "kore2q5"=>$p['kore2q5'],
                            "kore2a5"=>$p['kore2a5'],
                            "kore3q1"=>$p['kore3q1'],
                            "kore3a1"=>$p['kore3a1'],
                            "kore3q2"=>$p['kore3q2'],
                            "kore3a2"=>$p['kore3a2'],
                            "kore3q3"=>$p['kore3q3'],
                            "kore3a3"=>$p['kore3a3'],
                            "kore3q4"=>$p['kore3q4'],
                            "kore3a4"=>$p['kore3a4'],
                            "kore3q5"=>$p['kore3q5'],
                            "kore3a5"=>$p['kore3a5'],
                            "moku1q1"=>$p['moku1q1'],
                            "moku1a1"=>$p['moku1a1'],
                            "moku1q2"=>$p['moku1q2'],
                            "moku1a2"=>$p['moku1a2'],
                            "moku1q3"=>$p['moku1q3'],
                            "moku1a3"=>$p['moku1a3'],
                            "moku1q4"=>$p['moku1q4'],
                            "moku1a4"=>$p['moku1a4'],
                            "moku1q5"=>$p['moku1q5'],
                            "moku1a5"=>$p['moku1a5'],
                            "moku2q1"=>$p['moku2q1'],
                            "moku2a1"=>$p['moku2a1'],
                            "moku2q2"=>$p['moku2q2'],
                            "moku2a2"=>$p['moku2a2'],
                            "moku2q3"=>$p['moku2q3'],
                            "moku2a3"=>$p['moku2a3'],
                            "moku2q4"=>$p['moku2q4'],
                            "moku2a4"=>$p['moku2a4'],
                            "moku2q5"=>$p['moku2q5'],
                            "moku2a5"=>$p['moku2a5'],
                            "request_plan"=>$p['plan'],
                            "user_class"=>$p['user_class'],
                      ));
            $res=$this->sql->prepareStatementForSqlObject($qry)->execute();
            $idx=$this->adapter->getDriver()->getLastGeneratedValue();

            $ap['plan']=$p['plan'];
            $ap['user_idx']=$idx;
            $this->changeUserPlan($ap);
            $sta['status']="OK";
            $sta['idx']=$idx;

            $resultSet = $this->adapter->query("update user as b,user as c set 
            b.user_type='family',
            b.upper_user_idx=c.idx
        where
            left(b.tel,1) in ('A','B','C','D','E','F','G','H','I','J')
            and left(b.tel,6)!='cancel'
            and c.tel=substring(b.tel,2,999)
            and b.upper_user_idx is null;", \Zend\Db\Adapter\Adapter::QUERY_MODE_EXECUTE);


            /*자동으로 패밀리면 패밀리로 넣어준다.*/
            $resultSet = $this->adapter->query("update user as b,user as c set 
            b.user_type='family',
            b.upper_user_idx=c.idx
        where
            right(b.tel,1) in ('A','B','C','D','E','F','G','H','I','J')
            and left(b.tel,6)!='cancel'
            and c.tel=substring(b.tel,1,length(b.tel)-1)
            and b.upper_user_idx is null;", \Zend\Db\Adapter\Adapter::QUERY_MODE_EXECUTE);


            $qry=$this->sql->select("user")->columns(array("upper_user_idx"=>"upper_user_idx"))->where("idx='".$idx."'");
            $uidx=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            if($uidx['upper_user_idx']!=''){
                $qry=$this->sql->insert("user_payment_family_set")->values(array("seq"=>"1","device"=>"3","user_idx"=>$uidx['upper_user_idx'],"sub_user_idx"=>$idx));
                $this->sql->prepareStatementForSqlObject($qry)->execute();
            }



        }else{
            $sta['idx']=$chk['idx'];
            $sta['status']="aleady";
        }
        return $sta;

    }

    /* 2016-09-20 - 유저 플랜 변경 - drapiece */
    public function changeUserPlan($p){

        //플랜의 존재 확인
        $qry=$this->sql->select("plan")->where("plan_code='".$p['plan']."'");
        $planinfo=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();

        $qry=$this->sql->select("user")->where("idx='".$p['user_idx']."'");
        $userinfo=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();

        //존재한다면
        if($planinfo['plan_name']!=''){
            //이용자 플랜정보에 플랜 정보 존재여부 확인
            $qry=$this->sql->select("user_plan")->where("user_idx='".$userinfo['idx']."'");
            $plan_check=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            //플랜에 정보가 이미 존재한다면
            if($plan_check['plan']!=''){
                //플랜정보 업데이트
                $qry=$this->sql->update("user_plan")
                           ->set(array("plan"=>$planinfo['plan_code']))
                           ->where("user_idx='".$plan_check['user_idx']."'");
                $this->sql->prepareStatementForSqlObject($qry)->execute();
            //플랜 정보가 없다면
            }else{
                //플랜정보 삽입
                $qry=$this->sql->insert("user_plan")
                           ->values(array(
                                "user_idx"=>$userinfo['idx'],
                                "plan"=>$p['plan'],
                                "wdate"=>new Expression("now()"),
                                "edate"=>new Expression("now()"),
                             ));
                $this->sql->prepareStatementForSqlObject($qry)->execute();

                //Log
                $qry=$this->sql->insert("user_plan_log")
                          ->values(array(
                                "user_idx"=>$userinfo['idx'],
                                "log_type"=>"main_plan",
                                "class"=>$p['user_class'],
                                "plan"=>$p['plan'],
                                "wdate"=>new Expression("now()"),
                            ));
                $this->sql->prepareStatementForSqlObject($qry)->execute();


            }


            //사용자의 코스를 모두 미사용으로 우선 설정
            $qry=$this->sql->update("user_game_status")->set(array("useflg"=>"n"))->where("user_idx='".$userinfo['idx']."'");
            $this->sql->prepareStatementForSqlObject($qry)->execute();

            //플랜에 속한 코스 리스트 가져오기
            $qry=$this->sql->select("plan_course")->where("pidx='".$planinfo['idx']."'");
            $qry->join("course","plan_course.cidx=course.idx",array("course_code"=>"course_code","course_name"=>"course_name"),"INNER");
            $courselist=$this->sql->prepareStatementForSqlObject($qry)->execute();
            //각 코스별 처리
            foreach($courselist as $cl){
                //이용자에게 적용되어 있는 코스정보를 확인하여
                $qry=$this->sql->select("user_game_status")->where("user_idx='".$userinfo['idx']."' and member_type='".$cl['course_code']."'");
                $checkres=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
                //만약 이미 코스정보가 존재하는 것이라면
                if($checkres['member_type']!=''){
                    //신규 정보로 업데이트 (스코어는 그대로 둔다)
                    $qry=$this->sql->update("user_game_status")
                                   ->set(array(
                                        "startdate"=>$cl['startdate'],
                                        "enddate"=>$cl['enddate'],
                                        "useflg"=>"y"
                                     ))
                                   ->where("user_idx='".$userinfo['idx']."' and member_type='".$cl['course_code']."'");
                    $this->sql->prepareStatementForSqlObject($qry)->execute();
                //존재하지 않다면 코스정보 넣어주기.
                }else{
                    $qry=$this->sql->insert("user_game_status")
                                   ->values(array(
                                        "user_idx"=>$userinfo['idx'],
                                        "member_type"=>$cl['course_code'],
                                        "class_type"=>$p['user_class'],
                                        "startdate"=>$cl['startdate'],
                                        "enddate"=>$cl['enddate'],
                                        "useflg"=>"y"
                                     ));
                    $this->sql->prepareStatementForSqlObject($qry)->execute();
                }
            }


        //플랜 삭제일 경우.
        }else{
            $qry=$this->sql->delete("user_plan")->where("user_idx='".$userinfo['idx']."'");
            $this->sql->prepareStatementForSqlObject($qry)->execute();
            $qry=$this->sql->update("user_game_status")->set(array("useflg"=>"n"))->where("user_idx='".$userinfo['idx']."'");
            $this->sql->prepareStatementForSqlObject($qry)->execute();


            $qry=$this->sql->insert("user_plan_log")
                           ->values(array(
                                "user_idx"=>$userinfo['idx'],
                                "log_type"=>"stop",
                                "plan"=>"",
                                "course"=>"",
                                "class"=>"",
                                "wdate"=>new Expression("now()"),
                             ));
            $this->sql->prepareStatementForSqlObject($qry)->execute();

        }
        
    }


    /* 2016-10-05 - 유저 클래스 변경 - drapiece */
    public function changeUserClass($p){

        $qry=$this->sql->select("user")->where("idx='".$p['user_idx']."'");
        $userinfo=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();

        if($userinfo['idx']!=''){
            $qry=$this->sql->update("user")->set(array("user_class"=>$p['user_class']))->where("idx='".$p['user_idx']."'");
            $this->sql->prepareStatementForSqlObject($qry)->execute();


            /* Plan Apply log - 2016-12-14 - drapiece */
            $qry=$this->sql->select("user_plan")->where("user_idx='".$p['user_idx']."'");
            $chk=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            if($chk['user_idx']!=''){
                $qry=$this->sql->insert("user_plan_log")
                               ->values(array(
                                    "user_idx"=>$userinfo['idx'],
                                    "log_type"=>"plan",
                                    "plan"=>$chk['plan'],
                                    "course"=>"",
                                    "class"=>$userinfo['user_class'],
                                    "wdate"=>new Expression("now()"),
                                 ));
                $this->sql->prepareStatementForSqlObject($qry)->execute();
            }

        }
    }


    public function getAppUserInfo($data){
        $qry=$this->sql->select("user_game_status")->where("user_idx='".$data['idx']."'");
        $ret=$this->sql->prepareStatementForSqlObject($qry)->execute();
        foreach($ret as $r){
            $k=$r['user_idx'].$r['member_type'].$r['class_type'];
            $rets[$k]=$r;
            $qry=$this->sql->select("user_total_record")->where("user_idx='".$data['idx']."' and course='".$r['member_type']."'")->order("user_total_record_id desc");
            $rets[$k]['user_total_record']=$this->sql->prepareStatementForSqlObject($qry)->execute();

            $qry=$this->sql->select("user_macaddr")->where("user_idx='".$data['idx']."' and course='".$r['member_type']."'")->order("wdate asc");
            $rets[$k]['user_macaddr']=$this->sql->prepareStatementForSqlObject($qry)->execute();
        }
        $qry=$this->sql->select("krapp_manage_table")->where("user_email='".$data['idx']."'");
        $kres=$this->sql->prepareStatementForSqlObject($qry)->execute();
        if($kres->count()==0){
            $this->krappdatainserter($data['idx']);
            $qry=$this->sql->select("krapp_manage_table")->where("user_email='".$data['idx']."'");
            $kres=$this->sql->prepareStatementForSqlObject($qry)->execute();
        }
        foreach($kres as $k){
            $krkr[]=$k;
        }
        $rets[$data['idx']."krapp"]['member_type']='KRAPP';
        $rets[$data['idx']."krapp"]['data']=$krkr;
        return $rets;
    }

    /* 2016-10-06 - 맥 어드레스 삭제 - drapiece */
    public function deleteUserMacaddr($p){
        $qry=$this->sql->select("user_macaddr")->where("user_idx='".$p['user_idx']."' and course='".$p['course']."' and mac_addr='".$p['macaddr']."'");
        $ret=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        if($ret['user_idx']!=''){
            $qry=$this->sql->delete("user_macaddr")->where("user_idx='".$p['user_idx']."' and course='".$p['course']."' and mac_addr='".$p['macaddr']."'");
            $this->sql->prepareStatementForSqlObject($qry)->execute();
        }
    }


    /* 2016-10-31 - delete kazuki app user id - drapiece */
    public function deleteUserKazumiID($p){
        $qry=$this->sql->update("krapp_manage_table")
                  ->set(array(
                        "IDFV"=>"0",
                        "device_id"=>"0",
                        "model"=>"0",
                        "install_date"=>"0",
                        "app_version"=>"0",
                    ))
                  ->where("id='".$p['id']."'");
        $ret=$this->sql->prepareStatementForSqlObject($qry)->execute();
    }



    public function savePaymentAddData($p){
        $pi=explode("|",$p['item_code']);
        $p['item_code']=$pi[0];
        $qry=$this->sql->insert("user_payment")
                  ->values(array(
                        "user_idx"=>$p['user_idx'],
                        "item_code"=>$p['item_code'],
                        "payment_success"=>"success",
                        "bill_type"=>$p['bill_type'],
                        "pay_date"=>strtotime($p['pay_date']),
                        "start_date"=>strtotime($p['start_date']." 00:00:00"),
                        "end_date"=>strtotime($p['end_date']." 23:59:59"),
                        "price"=>$p['price'],
                    ));
        $return['return']=$this->sql->prepareStatementForSqlObject($qry)->execute();


        $idx=$this->adapter->getDriver()->getLastGeneratedValue();


        if($p['bill_type']=='paid'){

            $qry=$this->sql->select("user")->where("idx='".$p['user_idx']."'");
            $aff_user=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            if($aff_user['inviter_user_idx']!=''){
                $affqry=$this->sql->select("affiliate_setting");
                $aff_res=$this->sql->prepareStatementForSqlObject($affqry)->execute()->current();
                $firstAffiliate=$aff_user['inviter_user_idx'];
                $qry=$this->sql->select("affiliate_user")
                        ->where("user_idx='".$firstAffiliate."'");
                $aff_user=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
                if($aff_user['level']!=''){
                    $percent=$aff_res[strtolower($aff_user['level'])."_1"];
                    $qry=$this->sql->insert("affiliate_bill_record")
                              ->values(array(
                                    "affiliate_idx"=>$firstAffiliate,
                                    "user_idx"=>$p['user_idx'],
                                    "payment_idx"=>$idx,
                                    "original_price"=>$p['price'],
                                    "apply_percent"=>$percent,
                                    "save_price"=>$p['price']/100*$percent,
                                    "wdate"=>new Expression("now()"),
                                ));
                    $this->sql->prepareStatementForSqlObject($qry)->execute();
                }

                $qry=$this->sql->select("user")->where("idx='".$firstAffiliate."'");
                $secondAffiliates=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
                if($secondAffiliates['inviter_user_idx']!=''){
                    $secondAffiliate=$secondAffiliates['inviter_user_idx'];
                    $qry=$this->sql->select("affiliate_user")
                            ->where("user_idx='".$secondAffiliate."'");
                    $aff_user=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
                    if($aff_user['level']!=''){
                        $percent=$aff_res[strtolower($aff_user['level'])."_2"];
                        $qry=$this->sql->insert("affiliate_bill_record")
                                  ->values(array(
                                        "affiliate_idx"=>$secondAffiliate,
                                        "user_idx"=>$p['user_idx'],
                                        "payment_idx"=>$idx,
                                        "original_price"=>$p['price'],
                                        "apply_percent"=>$percent,
                                        "save_price"=>$p['price']/100*$percent,
                                        "wdate"=>new Expression("now()"),
                                    ));
                        $this->sql->prepareStatementForSqlObject($qry)->execute();
                    }
                }
            }

        }








        return true;
    }
    public function getPayitemInfo(){
        $qry=$this->sql->select("master_payment_product")->where("sell_end>=unix_timestamp()")->order("seq asc");
        return $this->sql->prepareStatementForSqlObject($qry)->execute();
    }

    public function getWrittenCommunityList($g){
        $qry=$this->sql->select("community_board_list")->where("writer_idx='".$g['idx']."'");
        $qry->join("community_board","community_board.idx=community_board_list.board_idx",array("board_name"=>"board_name"),"LEFT");

        $paginatorAdapter = new DbSelect($qry,$this->adapter);
        $return = new Paginator($paginatorAdapter);
        return $return;
    }

    public function getSessionList($g){
        $qry=$this->sql->delete("session")->where("modified<'".(time()-60*60*24)."'");
        $this->sql->prepareStatementForSqlObject($qry)->execute();

        $qry=$this->sql->select("session")->where("session.user_idx!='' and modified>'".(time()-60*10)."'")->order("modified desc");

        $qry->join("user"
                  ,"session.user_idx=user.idx"
                  ,array(
                      "nickname"=>"nickname",
                      "ldate"=>"ldate",
                      "user_type"=>"user_type",
                      "sns_type"=>"sns_type",
                      "sns_id"=>"sns_id",
                      "email"=>"email"
                   )
                  ,"INNER");

        $qry->join("user_payment"
                  ,"session.user_idx=user_payment.user_idx and user_payment.start_date<=unix_timestamp() and user_payment.end_date>unix_timestamp()"
                  ,array(
                      "item_code"=>"item_code"
                   )
                  ,"LEFT");

        $g['user_type']=strip_tags(stripslashes($g['user_type']));
        $g['search_key']=strip_tags(stripslashes($g['search_key']));
        $g['search_val']=strip_tags(stripslashes($g['search_val']));
        if($g['user_type']!=''){
            switch($g['user_type']){
                case "free":$qry->where("user_payment.item_code is null");break;
                case "trial":$qry->where("left(user_payment.item_code,5)='trial'");break;
                case "pay":$qry->where("left(user_payment.item_code,3)='pay'");break;
            }
        }

        if($g['search_key']!=''){
            if($g['search_type']=='nickname'){
                $qry->where("user.nickname like '%".$g['search_key']."%'");
            }else{
                $qry->where("user.email like '%".$g['search_key']."%'");
            }
        }
        $qry->group("user_idx");
        $paginatorAdapter = new DbSelect($qry,$this->adapter);
        $return = new Paginator($paginatorAdapter);
        return $return;
    }

    public function getUserList($g,$ty=''){
        if($ty=='exit'){
            $tbl="user_withdraw";
        }else{
            $tbl="user";
        }


        $qry=$this->sql->select(array("a"=>$tbl))->order("idx desc");
        if($tbl=='user'){
            $qry->join("plan","a.request_plan=plan.plan_code",
                        array(
                            "plan_name"=>"plan_name",
                            "plan_name_short"=>"plan_name_short",
                            "plan_startdate"=>"startdate",
                            "plan_enddate"=>"enddate",
                            )
                        ,"LEFT");

            $qry->join("user_plan","a.idx=user_plan.user_idx",
                        array(
                            "user_plan"=>"plan",
                            )
                        ,"LEFT");
        }

        if($g['plan']!=''){
            if($g['plan']=='nasi'){
                $qry->where("user_plan.plan is null");
            }else{
                $qry->where("user_plan.plan='".$g['plan']."'");
            }
        }



        $g['user_type']=strip_tags(stripslashes($g['user_type']));
        $g['search_key']=strip_tags(stripslashes($g['search_key']));
        $g['search_val']=strip_tags(stripslashes($g['search_val']));
        if($g['user_type']!=''){
            switch($g['user_type']){
                case "free":$qry->where("user_payment.item_code is null");break;
                case "trial":$qry->where("user_payment.bill_type='trial'");break;
                case "pay":$qry->where("user_payment.bill_type in('paid','card') and payment_success='success'");break;
            }
        }
        if($g['invite_user']!=''){
            switch($g['invite_type']){
                case "idx":$qry->where("a.inviter_user_idx='".$g['invite_user']."'");break;
                case "email":
                    $qr2=$this->sql->select("user")->columns(array("idx"=>"idx"))->where("email='".$g['invite_user']."'");
                    $re2=$this->sql->prepareStatementForSqlObject($qr2)->execute()->current();
                    $qry->where("a.inviter_user_idx='".$re2['idx']."'");break;
                case "key":
                    $qr2=$this->sql->select("user")->columns(array("idx"=>"idx"))->where("d_url='".$g['invite_user']."'");
                    $re2=$this->sql->prepareStatementForSqlObject($qr2)->execute()->current();
                    $qry->where("a.inviter_user_idx='".$re2['idx']."'");break;
            }
        }

        if($g['fuvisible']=='n' || $g['fuvisible']==''){
            $qry->where("a.user_type!='test'");
        }else if($g['fuvisible']=='r'){
            $qry->where("a.user_type='test'");
        }


        if($g['search_key']!=''){
            if($g['search_type']=='nickname'){
                $qry->where("a.nickname like '%".$g['search_key']."%'");
            }else if($g['search_type']=='tel'){
                $qry->where("a.tel like '%".$g['search_key']."%'");
            }else if($g['search_type']=='name_kanji'){
                $g['search_key']=str_replace(" ","%",$g['search_key']);
                $g['search_key']=str_replace("　","%",$g['search_key']);
                $qry->where("concat(a.fname_kanji,'',a.lname_kanji) like '%".$g['search_key']."%'");
            }else if($g['search_type']=='name_kana'){
                $g['search_key']=str_replace(" ","%",$g['search_key']);
                $g['search_key']=str_replace("　","%",$g['search_key']);
                $qry->where("concat(a.fname_kana,'',a.lname_kana) like '%".$g['search_key']."%'");
            }else{
                $qry->where("a.email like '%".$g['search_key']."%'");
            }
        }



        $qry->group("idx");
        $paginatorAdapter = new DbSelect($qry,$this->adapter);
        $return = new Paginator($paginatorAdapter);
        return $return;
    }


    public function getUserTrackingList($g){
        $qry=$this->sql->select("user_payment")
                ->join("plan","plan.plan_code=user_payment.item_code",array("plan_name"=>"plan_name"),"LEFT")
                ->join("user","user.idx=user_payment.user_idx",array(
                    "idx"=>"idx",
                    "tel"=>"tel",
                    "email"=>"email",
                    "fname_kanji"=>"fname_kanji",
                    "lname_kanji"=>"lname_kanji",
                    "zipcode"=>"zipcode",
                    "address1"=>"address1",
                    "address2"=>"address2",
                    "hp"=>"hp",
                    "prev_plan"=>new Expression("(select item_code from user_payment where user_idx=user.idx order by pay_date desc limit 1,1)"),
                    "now_plan"=>new Expression("(select item_code from user_payment where user_idx=user.idx order by pay_date desc limit 1)"),
                  ));

        if($g['payment_success']!=''){
            $qry->where("payment_success='".$g['payment_success']."'");
        }
        if($g['search_val']!=''){
            if($g['search_key']=='email'){
                $qry->where("user.email='".$g['search_val']."'");
            }else if($g['search_key']=='nickname'){
                $qry->where("user.nickname='".$g['search_val']."'");
            }
        }

        $plan_codes='';
        for($i=0;$i<99;$i++){
            if($g['search_plan_'.$i]!=''){
                $plan_codes[]=$g['search_plan_'.$i];
            }
        }
        if(is_array($plan_codes)){
            $qry->where->in("user_payment.item_code",$plan_codes);
        }


        $rows=$this->sql->prepareStatementForSqlObject($qry)->execute();
        foreach($rows as $r){
            if($r['now_plan']!=''){
                $rr[]=$r;
            }
        }
        return $rr;
    }

    public function getUserTrackingHistoryList($g){
        $qry=$this->sql->select("user_payment_history")
                ->join("plan","plan.plan_code=user_payment_history.item_code",array("plan_name"=>"plan_name"),"LEFT")
                ->join("user","user.idx=user_payment_history.user_idx",array(
                    "idx"=>"idx",
                    "tel"=>"tel",
                    "email"=>"email",
                    "fname_kanji"=>"fname_kanji",
                    "lname_kanji"=>"lname_kanji",
                    "zipcode"=>"zipcode",
                    "address1"=>"address1",
                    "address2"=>"address2",
                    "hp"=>"hp",
                    "prev_plan"=>new Expression("(select item_code from user_payment_history where user_idx=user.idx order by pay_date desc limit 1,1)"),
                    "now_plan"=>new Expression("(select item_code from user_payment_history where user_idx=user.idx order by pay_date desc limit 1)"),
                  ));

        if($g['payment_success']!=''){
            $qry->where("payment_success='".$g['payment_success']."'");
        }
        if($g['search_val']!=''){
            if($g['search_key']=='email'){
                $qry->where("user.email='".$g['search_val']."'");
            }else if($g['search_key']=='nickname'){
                $qry->where("user.nickname='".$g['search_val']."'");
            }
        }

        $plan_codes='';
        for($i=0;$i<99;$i++){
            if($g['search_plan_'.$i]!=''){
                $plan_codes[]=$g['search_plan_'.$i];
            }
        }
        if(is_array($plan_codes)){
            $qry->where->in("user_payment_history.item_code",$plan_codes);
        }


        $rows=$this->sql->prepareStatementForSqlObject($qry)->execute();
        foreach($rows as $r){
            if($r['now_plan']!=''){
                $rr[]=$r;
            }
        }
        return $rr;
    }






    public function getAdminUserList(){
        $qry=$this->sql->select("admin_user")->order("wdate desc");
        $paginatorAdapter = new DbSelect($qry,$this->adapter);
        $return = new Paginator($paginatorAdapter);
        return $return;
    }
    public function getAdminUserInfo($g,$ty=''){
        $qry=$this->sql->select("admin_user")->where("user_id='".$g['user_id']."'");
        $ret=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        return $ret;
    }
    public function setAdminUserInfo($g,$p){
        $qry=$this->sql->select("admin_user")->where("user_id='".$g['user_id']."'");
        $ret=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        $data['level']=$p['level'];
        if($p['password']!=''){
            $bcrypt = new Bcrypt();
            $securePass = $bcrypt->create($p['password']);

            $data['user_pw']=$securePass;
        }
        $qry=$this->sql->update("admin_user")->set($data)->where("user_id='".$ret['user_id']."'");
        $res=$this->sql->prepareStatementForSqlObject($qry)->execute();
        return $res;
    }
    public function setAdminUserNew($g,$p){
        $qry=$this->sql->select("admin_user")->where("user_id='".$p['user_id']."'");
        $ret=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        if($ret['user_id']==''){
            $bcrypt = new Bcrypt();
            $securePass = $bcrypt->create($p['password']);
            
            $qry=$this->sql->insert("admin_user")->values(array("user_id"=>$p['user_id'],"level"=>$p['level'],"nickname"=>$p["nickname"],"user_pw"=>$securePass,"wdate"=>new Expression("now()")));
            $res=$this->sql->prepareStatementForSqlObject($qry)->execute();            
        }
        return $res;
    }


    public function getFamilyInfo($idx){
        if($ty=='exit'){
            $tbl="user_withdraw";
        }else{
            $tbl="user";
        }
        $qry=$this->sql->select("user")->where("idx='".$idx."'");
        $ret=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        if($ret['idx']==''){
            $qry=$this->sql->select("user_withdraw")->where("idx='".$idx."'");
            $ret=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            $rrr['idx']=$ret['idx'];
            $rrr['out_nickname']=$ret['nickname'];
        }else{
            $rrr['idx']=$ret['idx'];
            $rrr['tel']=$ret['tel'];
            $rrr['nickname']=$ret['nickname'];
            $rrr['fname_kanji']=$ret['fname_kanji'];
            $rrr['lname_kanji']=$ret['lname_kanji'];
            $rrr['fname_kana']=$ret['fname_kana'];
            $rrr['lname_kana']=$ret['lname_kana'];
        }
        return $rrr;
    }


    public function getUserInfo($g,$ty=''){
        if($ty=='exit'){
            $tbl="user_withdraw";
        }else{
            $tbl="user";
        }
        $qry=$this->sql->select($tbl)->where("idx='".$g['idx']."'");
        $ret=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        return $ret;
    }

    public function getkatsukiuserinfo($g,$ty=''){
        if($ty=='exit'){
            $tbl="user_withdraw";
        }else{
            $tbl="user";
        }
        $qry=$this->sql->select($tbl)->where("tel='".$g."'");
        $ret=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();


        $qry=$this->sql->select("user")->where("idx='".$ret['idx']."'");
        $ud=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        //플랜정보 - 시작일 종료일
        $qry=$this->sql->select("user_plan")->where("user_idx='".$ud['idx']."'");
        $qry->join("plan","user_plan.plan=plan.plan_code",array("pidx"=>"idx","startdate"=>"startdate","enddate"=>"enddate","delflg"=>"delflg"),"LEFT");
        $up=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        //종료일 성공이면
        if(strtotime($up['startdate'])<time() && strtotime($up['enddate'])>time()){
            //플랜에 속한 카즈키 앱의 정보 가져오기
            $qry=$this->sql->select("plan_app")->where("pidx='".$up['pidx']."' and appcode='KA'");
            $ua=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();

            //카즈키 앱이 사용가능하면
            if(strtotime($ua['startdate'])<time() && strtotime($ua['enddate'])>time()){
                $run=true;
            }
        }

        if($run!=true){
            /*Special Plan Check*/
            $qry=$this->sql->select("user_special_study")->where("user_idx='".$ud['idx']."' and special_type='plan' and start_date<now() and end_date>now()");
            $spres=$this->sql->prepareStatementForSqlObject($qry)->execute();
            foreach($spres as $sp){
                //종료일 성공이면
                if(strtotime($sp['start_date'])<time() && strtotime($sp['end_date'])>time()){
                    $qry=$this->sql->select("plan")->where("plan_code='".$sp['special_vals']."'");
                    $planinfo=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
                    //플랜에 속한 카즈키 앱의 정보 가져오기
                    $qry=$this->sql->select("plan_app")->where("pidx='".$planinfo['idx']."' and appcode='KA'");
                    $ua=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();

                    //카즈키 앱이 사용가능하면
                    if(strtotime($ua['startdate'])<time() && strtotime($ua['enddate'])>time()){
                        $run=true;
                        $sp_device=$sp['device'];
                    }
                }
            }
        }

        if($run!=true){
            /*Special Plan Check*/
            $qry=$this->sql->select("user_special_study")->where("user_idx='".$ud['idx']."' and special_type='app' and special_vals='KA' and start_date<now() and end_date>now()");
            $spres=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            if(strtotime($spres['start_date'])<time() && strtotime($spres['end_date'])>time()){
                $ua['startdate']=$spres['start_date'];
                $ua['enddate']=$spres['end_date'];
                $sp_device=$spres['device'];
                $run=true;
            }
        }

        if($run==true){
            return true;
        }else{
            return false;
        }
    }


    public function getUserInfoFromTel($g,$ty=''){
        if($ty=='exit'){
            $tbl="user_withdraw";
        }else{
            $tbl="user";
        }
        $qry=$this->sql->select($tbl)->where("tel='".$g."'");
        $ret=$this->sql->prepareStatementForSqlObject($qry)->execute();
        return $ret;
    }


    public function getUserInfoFromTelOne($g,$ty=''){
        if($ty=='exit'){
            $tbl="user_withdraw";
        }else{
            $tbl="user";
        }
        $qry=$this->sql->select($tbl)->where("tel='".$g."'");
        $ret=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        return $ret;
    }


    public function getUserInfoFromEmail($g,$ty=''){
        if($ty=='exit'){
            $tbl="user_withdraw";
        }else{
            $tbl="user";
        }
        $qry=$this->sql->select($tbl)->where("email='".$g."'");
        $ret=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        return $ret;
    }



    public function editUserInfo($p){
        if($ty=='exit'){
            $tbl="user_withdraw";
        }else{
            $tbl="user";
        }
        $qry=$this->sql->select($tbl)->where("idx='".$p['idx']."'");
        $ret=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();

        if($_FILES['photo']['error']==0){
            @mkdir($this->config['server_domain']['client_folder'].'/user_photo');
            @move_uploaded_file($_FILES['photo']['tmp_name'],$this->config['server_domain']['client_folder'].'/user_photo/'.$ret['tel']);
            echo $this->config['server_domain']['client_folder'].'/user_photo/'.$ret['tel'];
            $pfname='/user_photo/'.$ret['tel'];
        }



        $qry=$this->sql->update($tbl)
                ->set(array(
                        "email"=>$p['email'],
                        "nickname"=>$p['nickname'],
                        "birth"=>$p['birth_year']."-".$p['birth_month']."-".$p['birth_day'],
                        "fname_kana"=>$p['fname_kana'],
                        "lname_kana"=>$p['lname_kana'],
                        "fname_kanji"=>$p['fname_kanji'],
                        "lname_kanji"=>$p['lname_kanji'],
                        "fname_ascii"=>$p['fname_ascii'],
                        "lname_ascii"=>$p['lname_ascii'],
                        "zipcode"=>$p['zipcode1']."-".$p['zipcode2'],
                        "address1"=>$p['address1'],
                        "address2"=>$p['address2'],
                        "hp"=>$p['mobile_number_1']."-".$p['mobile_number_2']."-".$p['mobile_number_3'],

                        "job"=>$p['job'],
                        "sex"=>$p['sex'],
                  ))->where("idx='".$p['idx']."'");
        return $this->sql->prepareStatementForSqlObject($qry)->execute();
    }


    public function editUserID($p){
        if($ty=='exit'){
            $tbl="user_withdraw";
        }else{
            $tbl="user";
        }
        $qry=$this->sql->select($tbl)->where("tel='".$p['tel']."'");
        $ret=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        if($ret['idx']==''){
            $qry=$this->sql->update($tbl)
                    ->set(array(
                            "tel"=>$p['tel'],
                      ))->where("idx='".$p['idx']."'");
            $this->sql->prepareStatementForSqlObject($qry)->execute();
            $ret="OK";
        }else{
            $ret='EXISTS';
        }
        return $ret;
    }


    public function getUserPayInfo($g){
        $qry=$this->sql->select("user_payment")->where("user_idx='".$g['idx']."' and payment_success='success'")->order("idx asc");
        $qry->join("plan","plan.plan_code=user_payment.item_code",array("plan_name"=>"plan_name"),"LEFT");
        $ret=$this->sql->prepareStatementForSqlObject($qry)->execute();
        return $ret;
    }


    /* 2018-06-05 자동결제 정보 가져오기 by LIM */
    public function getUserAutoPayInfo($g){
        $qry=$this->sql->select("user_payment_auto")->where("user_idx='".$g['idx']."'")->order("idx asc");
        $qry->join("plan","plan.plan_code=user_payment_auto.item_code",array("plan_name"=>"plan_name"),"LEFT");
        $ret=$this->sql->prepareStatementForSqlObject($qry)->execute();
        return $ret;
    }



    public function myinfoChange($posts){
        $qry=$this->sql->update("admin_user")->where("idx='".$_SESSION['adminInfo']['user_idx']."'");

        $session = new Container('adminInfo');
        $session->offsetSet('user_nickname',$posts['nickname']);

        if($posts['password']!=''){

            $data['user_pw']=($posts['password']);
        }
        $qry->set($data);
        return $this->sql->prepareStatementForSqlObject($qry)->execute();
    }


    public function loginUser($posts){
        $qry=$this->sql->select("admin_user")->where("user_id='".$posts['user_email']."'");
        $ud=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();

            
        $bcrypt = new Bcrypt();
        if ($bcrypt->verify($posts['user_password'], $ud['user_pw'])) {

            $session = new Container('adminInfo');
            $session->offsetSet('user_idx',$ud['user_id']);
            $session->offsetSet('user_email',$ud['user_id']);
            $session->offsetSet('user_level',$ud['level']);
            $session->offsetSet('user_nickname',$ud['nickname']);

            $qry=$this->sql->update("admin_user")->set(array("ldate"=>new Expression("now()")))->where("user_id='".$ud['user_id']."'");
            $this->sql->prepareStatementForSqlObject($qry)->execute();
            $qry=$this->sql->update("session")->set(array("user_idx"=>$ud['user_id']))->where("id='".$_COOKIE['PHPSESSID']."'");
            $this->sql->prepareStatementForSqlObject($qry)->execute();
            return "ok";
        }else{
            return "メールまたはパスワードが一致しないか、存在しません。";
        }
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



    public function makeDURL($userinfo){
        $characters = "0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ";
        $randstring = '';
        for ($i = 0; $i < 10; $i++) {
            $randstring.=$characters[rand(0, strlen($characters))];
        }
        $qry=$this->sql->update("user")->set(array("d_url"=>$randstring,"d_url_wdate"=>new Expression("now()")))->where("idx='".$userinfo['idx']."'");
        $this->sql->prepareStatementForSqlObject($qry)->execute();
        return true;
    }


    public function getDURLInfo($userinfo){
        $qry=$this->sql->select("user")
                  ->columns(array(
                        "cnt"=>new Expression("count(user.idx)"),
                        "uriage"=>new Expression("(select sum(up.price) from user_payment as up where up.user_idx=user.idx and up.payment_success='success')"),
                    ))
                  ->where("user.inviter_user_idx='".$userinfo['idx']."'");
        $qry->group("user.idx");
        $rs=$this->sql->prepareStatementForSqlObject($qry)->execute();
        foreach($rs as $rx){
            $r['cnt']+=$rx['cnt'];
            $r['uriage']+=$rx['uriage'];
        }
        $qry=$this->sql->select("user")
                  ->columns(array(
                        "cnt2"=>new Expression("(select count(*) from user as under_user where under_user.inviter_user_idx=user.idx)"),
                        "uriage2"=>new Expression("(select sum(up2.price) from user_payment as up2 left join user as under_user on up2.user_idx=under_user.idx where under_user.inviter_user_idx=user.idx and up2.payment_success='success')"),

                    ))
                  ->where("inviter_user_idx='".$userinfo['idx']."'");
//        $qry->group("user.idx");
        $r2=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        $rr['step1']=$r;
        $rr['step2']=$r2;

        return $rr;
    }



    public function finduserInsertTempPW($userinfo,$temp_pw){
        $qry=$this->sql->select("user_signin_key")->where("email='".$userinfo['email']."'");
        $chk=$this->sql->prepareStatementForSqlObject($qry)->execute();
        if($chk->count()>0){
            $qry=$this->sql->update("user_signin_key")->set(array("password"=>$temp_pw))->where("email='".$userinfo['email']."'");
            $this->sql->prepareStatementForSqlObject($qry)->execute();
        }else{
            $qry=$this->sql->insert("user_signin_key")->values(array("email"=>$userinfo['email'],"password"=>$temp_pw));
            $this->sql->prepareStatementForSqlObject($qry)->execute();
        }
        return true;
    }

    public function saveUserJoinKey($params,$code){
        $qry=$this->sql->select('user_signin_key')->where('email="'.$params['email'].'"');
        $ret=$this->sql->prepareStatementForSqlObject($qry)->execute();
        if($ret->count()!=0){

            $qry=$this->sql->delete("user_signin_key")->where("email='".$params['email']."'");
            $this->sql->prepareStatementForSqlObject($qry)->execute();
        }

        $qry=$this->sql->insert("user_signin_key")->values(array(
                'email'=>$params['email'],
                'code'=>$code,
                'password'=>$params['password'],
            ));
        return $this->sql->prepareStatementForSqlObject($qry)->execute();
    }

    public function checkUserSignKey($key){
        $qry=$this->sql->select('user_signin_key')->where('code="'.$key.'"');
        return $this->sql->prepareStatementForSqlObject($qry)->execute()->current();
    }

    public function getSigninKey($email){
        $qry=$this->sql->select('user_signin_key')->where('email="'.$email.'"');
        return $this->sql->prepareStatementForSqlObject($qry)->execute()->current();
    }




    public function clearSession(){
        $qry=$this->sql->delete("session")->where("modified<'".(time()-60*10)."'");
        $this->sql->prepareStatementForSqlObject($qry)->execute();
    }


    public function userdeletedev(){
        header('Content-Type: text/html; charset=utf-8');
        if($_POST){
            if($_POST['act']=='execute'){
                $user_idx=$_POST['user_idx'];
                $qry=$this->sql->delete("user_total_record")->where("user_idx in (".$user_idx.")");
                $this->sql->prepareStatementForSqlObject($qry)->execute();

                $qry=$this->sql->delete("user_test_record")->where("user_idx in (".$user_idx.")");
                $this->sql->prepareStatementForSqlObject($qry)->execute();

                $qry=$this->sql->delete("user_training_record")->where("user_idx in (".$user_idx.")");
                $this->sql->prepareStatementForSqlObject($qry)->execute();

                $qry=$this->sql->delete("user_training_progress")->where("user_idx in (".$user_idx.")");
                $this->sql->prepareStatementForSqlObject($qry)->execute();

                $qry=$this->sql->delete("user_test_progress")->where("user_idx in (".$user_idx.")");
                $this->sql->prepareStatementForSqlObject($qry)->execute();

                $qry=$this->sql->delete("user_training_record")->where("user_idx in (".$user_idx.")");
                $this->sql->prepareStatementForSqlObject($qry)->execute();

                $qry=$this->sql->delete("user_payment_auto_delete")->where("user_idx in (".$user_idx.")");
                $this->sql->prepareStatementForSqlObject($qry)->execute();

                $qry=$this->sql->delete("user_payment_auto")->where("user_idx in (".$user_idx.")");
                $this->sql->prepareStatementForSqlObject($qry)->execute();

                $qry=$this->sql->delete("user_payment")->where("user_idx in (".$user_idx.")");
                $this->sql->prepareStatementForSqlObject($qry)->execute();

                $qry=$this->sql->delete("user_macaddr")->where("user_idx in (".$user_idx.")");
                $this->sql->prepareStatementForSqlObject($qry)->execute();

                $qry=$this->sql->delete("user_game_status")->where("user_idx in (".$user_idx.")");
                $this->sql->prepareStatementForSqlObject($qry)->execute();

                $qry=$this->sql->delete("user")->where("idx in (".$user_idx.")");
                $this->sql->prepareStatementForSqlObject($qry)->execute();

                $qry=$this->sql->delete("user_withdraw")->where("idx in (".$user_idx.")");
                $this->sql->prepareStatementForSqlObject($qry)->execute();

                $qry=$this->sql->delete("session")->where("user_idx in (".$user_idx.")");
                $this->sql->prepareStatementForSqlObject($qry)->execute();
                ?><script type='text/javascript'>alert("DELETED!");location.href='/user/userdeletedev';</script><?php
                exit;
            }
        }else{
            $qry=$this->sql->select("user")
                      ->columns(array(
                            "idx"=>"idx",
                            "email"=>"email",
                            "nickname"=>"nickname",
                            "wdate"=>"wdate",
                            "udate"=>"udate",
                            "ldate"=>"ldate",
                        ))
                      ->where("idx<1400 and email not in ('test@test.com')")->order("udate asc");
            $ret=$this->sql->prepareStatementForSqlObject($qry)->execute();
            ?><h3>검색된 리스트</h3>
            <table cellpadding='4' cellspacing='1' border='1'><?php
            foreach($ret as $k){
                ?><tr><?php
                    foreach($k as $v){
                        ?><td><?php echo $v?></td><?php
                    }
                ?></tr><?php
                $user_idx.=$k['idx'].",";
            }
            ?></table><?php
            $user_idx=substr($user_idx,0,strlen($user_idx)-1);
            ?><h3>삭제할 아이디를 확인하시고 아이디 삭제를 눌러주세요.</h3>
            <form method='post' action=''>
                <input type='hidden' name='act' value='execute'/>
                <textarea name='user_idx' style='font-size:16px;width:80%;height:200px;'><?php echo $user_idx?></textarea>
                <br/>
                <input type='submit' value='아이디 삭제' style='font-size:16px;'/>
            </form><br/><br/><br/><br/><br/><br/><?php
        }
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



    public function krappdatainserter($useridx){
        //회원정보
        $qry=$this->sql->select("user")->where("idx='".$useridx."'");
        $ud=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        //플랜정보 - 시작일 종료일
        $qry=$this->sql->select("user_plan")->where("user_idx='".$ud['idx']."'");
        $qry->join("plan","user_plan.plan=plan.plan_code",array("pidx"=>"idx","startdate"=>"startdate","enddate"=>"enddate","delflg"=>"delflg"),"LEFT");
        $up=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        //종료일 성공이면
        if(strtotime($up['startdate'])<time() && strtotime($up['enddate'])>time()){
            //플랜에 속한 카즈키 앱의 정보 가져오기
            $qry=$this->sql->select("plan_app")->where("pidx='".$up['pidx']."' and appcode='KA'");
            $ua=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();

            //카즈키 앱이 사용가능하면
            if(strtotime($ua['startdate'])<time() && strtotime($ua['enddate'])>time()){
                $run=true;
            }
        }

        if($run!=true){
            /*Special Plan Check*/
            $qry=$this->sql->select("user_special_study")->where("user_idx='".$ud['idx']."' and special_type='plan' and start_date<now() and end_date>now()");
            $spres=$this->sql->prepareStatementForSqlObject($qry)->execute();
            foreach($spres as $sp){
                //종료일 성공이면
                if(strtotime($sp['start_date'])<time() && strtotime($sp['end_date'])>time()){
                    $qry=$this->sql->select("plan")->where("plan_code='".$sp['special_vals']."'");
                    $planinfo=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
                    //플랜에 속한 카즈키 앱의 정보 가져오기
                    $qry=$this->sql->select("plan_app")->where("pidx='".$planinfo['idx']."' and appcode='KA'");
                    $ua=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();

                    //카즈키 앱이 사용가능하면
                    if(strtotime($ua['startdate'])<time() && strtotime($ua['enddate'])>time()){
                        $run=true;
                        $sp_device=$sp['device'];
                    }
                }
            }
        }

        if($run!=true){
            /*Special Plan Check*/
            $qry=$this->sql->select("user_special_study")->where("user_idx='".$ud['idx']."' and special_type='app' and special_vals='KA' and start_date<now() and end_date>now()");
            $spres=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            if(strtotime($spres['start_date'])<time() && strtotime($spres['end_date'])>time()){
                $ua['startdate']=$spres['start_date'];
                $ua['enddate']=$spres['end_date'];
                $sp_device=$spres['device'];
                $run=true;
            }
        }


        if($run==true){
            //카즈키 앱에서 돌릴 다른 코스들을 가져온다.
            $qry=$this->sql->select("plan_app")->where("pidx='".$up['pidx']."' and appcode!='KA'");
            $uaa=$this->sql->prepareStatementForSqlObject($qry)->execute();
            //각각의 코스별로 데이타 검증
            $CA=false; $CS=false; $FA=false; $FS=false;
            foreach($uaa as $u){
                if($u['appcode']=='CA'){ $CA=true; }
                if($u['appcode']=='CS'){ $CS=true; }
                if($u['appcode']=='FA'){ $FA=true; }
                if($u['appcode']=='FS'){ $FS=true; }
                if($u['appcode']=='1680'){ $CA=true; $CS=true; $FA=true; $FS=true; }
                if($u['appcode']=='6970'){ $CA=true; $CS=true; $FA=true; $FS=true; }
            }

            if($this->config['runca']=='A0A0'){
                $CA=true; $CS=false; $FA=false; $FS=false;
            }else if($this->config['runca']=='AAAA'){
                $CA=true; $CS=true; $FA=true; $FS=true;
            }else{
                $CA=true; $CS=false; $FA=true; $FS=false;
            }
            //제한기간은 카즈키앱에 설정된 기간으로
            $time_limit_text1='0';
            $time_limit_text2='0';
            $time_limit_text3='0';
            $time_limit_text4='0';
            $time_limit_text5='0';
            $time_limit_text6='0';
            $time_limit_text7='0';
            $time_limit_text8='0';
            $time_limit_text9='0';
            $time_limit_text10='0';
            $time_limit_text11='0';
            $time_limit_text12='0';
            $time_limit_text13='0';
            $time_limit_text14='0';
            $time_limit_text15='0';

            $limitdate=date("Ymd",strtotime($ua['enddate']));
            $qry=$this->sql->select("app")->where("appcode='KA'");
            $cres=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            if($cres['ka_time_limit_text5']=='y'){ $time_limit_text5 = $limitdate; }
            if($cres['ka_time_limit_text6']=='y'){ $time_limit_text6 = $limitdate; }
            if($cres['ka_time_limit_text7']=='y'){ $time_limit_text7 = $limitdate; }
            if($cres['ka_time_limit_text8']=='y'){ $time_limit_text8 = $limitdate; }
            if($cres['ka_time_limit_text9']=='y'){ $time_limit_text9 = $limitdate; }
            if($cres['ka_time_limit_text10']=='y'){ $time_limit_text10 = $limitdate; }
            if($cres['ka_time_limit_text11']=='y'){ $time_limit_text11 = $limitdate; }
            if($cres['ka_time_limit_text12']=='y'){ $time_limit_text12 = $limitdate; }
            if($cres['ka_time_limit_text13']=='y'){ $time_limit_text13 = $limitdate; }
            if($cres['ka_time_limit_text14']=='y'){ $time_limit_text14 = $limitdate; }
            if($cres['ka_time_limit_text15']=='y'){ $time_limit_text15 = $limitdate; }

            //사용할 수 있는 코스들은 기존에 선택한 코스앱
            if($CA==true && $CS==true && $FA==true && $FS==true){
                $course_text1="S";
                $course_text3="S";
                $course_text2="S";
                $course_text4="S";
            }else if($CA==true && $CS==true && $FA==false && $FS==true){
                $course_text1="S";
                $course_text3="S";
                $course_text2="S";
                $course_text4="S";
            }else if($CA==false && $CS==true && $FA==false && $FS==true){
                $course_text1="S";
                $course_text3="S";
                $course_text2="S";
                $course_text4="S";
            }else if($CA==true && $CS==true && $FA==true && $FS==false){
                $course_text1="S";
                $course_text3="S";
                $course_text2="A";
                $course_text4="A";
            }else if($CA==true && $CS==true && $FA==false && $FS==false){
                $course_text1="S";
                $course_text3="S";
                $course_text2="";
                $course_text4="";
            }else if($CA==true && $CS==false && $FA==true && $FS==false){
                $course_text1="A";
                $course_text3="A";
                $course_text2="A";
                $course_text4="A";
            }else if($CA==false && $CS==true && $FA==false && $FS==false){
                $course_text1="S";
                $course_text3="S";
                $course_text2="";
                $course_text4="";
            }else if($CA==true && $CS==false && $FA==false && $FS==false){
                $course_text1="A";
                $course_text3="A";
                $course_text2="";
                $course_text4="";
            }else if($CA==true && $CS==false && $FA==false && $FS==false){
                $ret['code']='error';
                $ret['msg']='not_origin_app';
            }else if($CA==true && $CS==false && $FA==true && $FS==true){
                $course_text1="A";
                $course_text3="A";
                $course_text2="S";
                $course_text4="S";
            }else if($CA==false && $CS==false && $FA==true && $FS==true){
                $course_text1="";
                $course_text3="";
                $course_text2="S";
                $course_text4="S";
            }else if($CA==false && $CS==false && $FA==true && $FS==false){
                $course_text1="";
                $course_text3="";
                $course_text2="A";
                $course_text4="A";
            }else if($CA==false && $CS==false && $FA==false && $FS==true){
                $course_text1="";
                $course_text3="";
                $course_text2="S";
                $course_text4="S";
            }

            if($course_text1!='' && $course_text3!='' || $course_text1!='' && $course_text3=='' || $course_text1=='' && $course_text3!=''){
                $time_limit_text1=$limitdate;
                $time_limit_text3=$limitdate;
            }else{
                $time_limit_text1='';
                $time_limit_text3='';
            }

            if($course_text2!='' && $course_text4!='' || $course_text2!='' && $course_text4=='' || $course_text2=='' && $course_text4!=''){
                $time_limit_text2=$limitdate;
                $time_limit_text4=$limitdate;
            }else{
                $time_limit_text2='';
                $time_limit_text4='';
            }

            if($ret['code']!='error'){
                $data=array(
                    "time_limit_text1"=>$time_limit_text1,
                    "time_limit_text2"=>$time_limit_text2,
                    "time_limit_text3"=>$time_limit_text3,
                    "time_limit_text4"=>$time_limit_text4,
                    "time_limit_text5"=>$time_limit_text5,
                    "time_limit_text6"=>$time_limit_text6,
                    "time_limit_text7"=>$time_limit_text7,
                    "time_limit_text8"=>$time_limit_text8,
                    "time_limit_text9"=>$time_limit_text9,
                    "time_limit_text10"=>$time_limit_text10,
                    "time_limit_text11"=>$time_limit_text11,
                    "time_limit_text12"=>$time_limit_text12,
                    "time_limit_text13"=>$time_limit_text13,
                    "time_limit_text14"=>$time_limit_text14,
                    "time_limit_text15"=>$time_limit_text15,
                    "course_text1"=>$course_text1,
                    "course_text2"=>$course_text2,
                    "course_text3"=>$course_text3,
                    "course_text4"=>$course_text4,
                    "user_id"=>"0",
                    "IDFV"=>"0",
                    "active"=>"0",
                    "model"=>"0",
                    "install_date"=>"0",
                    "app_version"=>"0",
                    "user_name"=>$ud['idx'],
                );
                $qry=$this->sql->select("krapp_manage_table")->where("user_email='".$ud['idx']."'");
                $krap=$this->sql->prepareStatementForSqlObject($qry)->execute();

                if($sp_device==''){
                    $sp_device=3;
                }
                if($krap->count()!=$sp_device){
                    for($i=$krap->count();$i<$sp_device;$i++){
                        $data["user_email"]=$ud['idx'];
                        $qry=$this->sql->insert("krapp_manage_table")->values($data);
                        $this->sql->prepareStatementForSqlObject($qry)->execute();
                    }
                }
                $qry=$this->sql->update("krapp_manage_table")->set($data)->where("user_email='".$ud['idx']."'");
//                $this->sql->prepareStatementForSqlObject($qry)->execute();
            }else{
                $ret='ok';
            }

        }else{
            $ret['code']='error';
            $ret['msg']='not_app';
        }
        return $ret;
    }
}