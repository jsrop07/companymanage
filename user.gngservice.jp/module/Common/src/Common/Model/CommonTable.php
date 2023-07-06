<?php
namespace Common\Model;

use Zend\Db\Adapter\Adapter;
use Zend\Db\ResultSet\ResultSet;
use Zend\Db\TableGateway\AbstractTableGateway;
use Zend\Db\TableGateway\TableGateway;
use Zend\Db\Sql\Select;
use Zend\Db\Sql\Insert;
use Zend\Db\Sql\Sql;
use Zend\Authentication\AuthenticationService;
use Zend\Db\Sql\Predicate\Expression;
use Zend\Paginator\Adapter\DbSelect;
use Zend\Paginator\Paginator;
use Zend\Session\Container;

use User\Model\DefaultTable;

class CommonTable {

    public function __construct()
    {
        $config=\Custom\Session\UserFunc::getConfig();
        $dbArr=$config['db'];
        $adapter = new Adapter($dbArr);
        $this->config=$config;
        $this->adapter = $adapter;
        $this->sql = new Sql($this->adapter);
    }

    public function getApplicationInfo($idx,$pw='',$md5pw=''){
        $qry=$this->sql->select("application_data")->where("idx='".$idx."'");
        $res=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        if($pw=='' && $md5pw!=''){
            if(md5($res['password'])==$md5pw){
                return $res;
            }else{
                return false;
            }
        }else{
            if($res['password']==$pw){
                return $res;
            }else{
                return false;
            }
        }
    }
    public function setApplicationDownloadDate($idx){
        $qry=$this->sql->update("application_data")->set(array("download_lasttime"=>date("Y-m-d H:i:s"),"download_cnt"=>new Expression("download_cnt+1")))->where("idx='".$idx."'");
        return $this->sql->prepareStatementForSqlObject($qry)->execute();
    }











    public function getImageInfo($img_no){
        $qry=$this->sql->select("image_hosting_server")
                  ->where("idx='".$img_no."'");
        return $this->sql->prepareStatementForSqlObject($qry)->execute()->current();
    }































    public function savePaymentHistoryLog($idx){
        $qry=$this->sql->select("user_payment")->where("idx='".$idx."'");
        $data=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        $sq=array(
            "pidx"=>$data['idx'],
            "user_idx"=>$data['user_idx'],
            "item_code"=>$data['item_code'],
            "item_type"=>$data['item_type'],
            "product_code"=>$data['product_code'],
            "user_type"=>$data['user_type'],
            "shoukai"=>$data['shoukai'],
            "payment_success"=>$data['payment_success'],
            "bill_type"=>$data['bill_type'],
            "pay_times"=>$data['pay_times'],
            "pay_date"=>time(),
            "start_date"=>$data['start_date'],
            "end_date"=>$data['end_date'],
            "price"=>$data['price'],
            "orderID"=>$data['orderID'],
            "family_plan"=>$data['family_plan'],
            "memo"=>$data['memo'],
        );
        $qry=$this->sql->insert("user_payment_history")->values($sq);
        $this->sql->prepareStatementForSqlObject($qry)->execute();
    }



    public function saveJNBincomedata($p){
        $qry=$this->sql->select("jnb_income_account")->where("shop_no='".$p['shop_no']."' and account_no='".$p['account_no']."'");
        $chk=$this->sql->prepareStatementForSqlObject($qry)->execute($qry)->current();
        if($chk['shop_no']!=''){
            $qry=$this->sql->update("jnb_income_account")->set(array(
                "pidx"=>null,
                "income_price"=>null,
                "income_name"=>null,
                "income_user_idx"=>null,
            ))->where("shop_no='".$p['shop_no']."' and account_no='".$p['account_no']."'");
            $this->sql->prepareStatementForSqlObject($qry)->execute();

        }
        return true;
    }

    public function getJNBaccountList(){
        $qry=$this->sql->select("jnb_income_account")->order("shop_no asc,account_no asc");
        if($g['payment_success']!=''){
            if($g['payment_success']=='idle'){
                $qry->where("income_user_idx=''");
            }
            if($g['payment_success']=='using'){
                $qry->where("income_user_idx!=''");
            }
        }
        $paginatorAdapter = new DbSelect($qry,$this->adapter);
        $return = new Paginator($paginatorAdapter);
        return $return;
    }


    public function getJNBaccountInfo($q){
        $shop_no=substr($q['idx'],0,3);
        $account_no=substr($q['idx'],3,7);
        $qry=$this->sql->select("jnb_income_account")->where("shop_no='".$shop_no."' and account_no='".$account_no."'");
        $data=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        if($data['pidx']!=''){
            $qry=$this->sql->select("user_payment_income")->where("idx='".$data['pidx']."'");
            $userpaymentdata=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();

            $qry=$this->sql->select("user")->where("idx='".$userpaymentdata['user_idx']."'");
            $userdata=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            $data['payment']=$userpaymentdata;
            $data['user']=$userdata;
        }
        return $data;
    }




    public function checkJNBaccount($arr){
        $qry=$this->sql->select("jnb_income_account")->where("shop_no='".$arr['shop_no']."' and account_no='".$arr['account_no']."'");
        $res=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        if($res['shop_no']!=''){
            return "exists";
        }else{
            return "not_exists";
        }
    }

    public function checkJNBaccountInfo($arr){
        $qry=$this->sql->select("jnb_income_account")->where("shop_no='".$arr['shop_no']."' and account_no='".$arr['account_no']."'");
        $res=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        if($res['shop_no']!=''){
            return $res;
        }else{
            return false;
        }
    }


    public function saveJNBaccount($p){
        for($i=0;$i<sizeof($p['upload']);$i++){
            $key=array_search($p['upload'][$i],$p['idx']);
            $qry=$this->sql->select("jnb_income_account")->where("shop_no='".$p['shop_no'][$key]."' and account_no='".$p['account_no'][$key]."'");
            $chk=$this->sql->prepareStatementForSqlObject($qry)->execute($qry)->current();
            if($chk['shop_no']!=''){
                $qry=$this->sql->update("jnb_income_account")->set(array(
                    "account_name"=>$p['account_name'][$key],
                    "operating_no"=>$p['operating_no'][$key],
                    "updatedate"=>$p['updatedate'][$key],
                    "expirydate"=>$p['expirydate'][$key],
                    "nowstatus"=>$p['nowstatus'][$key]
                ))->where("shop_no='".$p['shop_no'][$key]."' and account_no='".$p['account_no'][$key]."'");
            }else{
                $qry=$this->sql->insert("jnb_income_account")->values(array(
                    "shop_no"=>$p['shop_no'][$key],
                    "account_no"=>$p['account_no'][$key],
                    "operating_name"=>$p['operating_name'][$key],
                    "setdate"=>$p['setdate'][$key],
                    "account_name"=>$p['account_name'][$key],
                    "operating_no"=>$p['operating_no'][$key],
                    "updatedate"=>$p['updatedate'][$key],
                    "expirydate"=>$p['expirydate'][$key],
                    "nowstatus"=>$p['nowstatus'][$key]
                ));
            }
            $this->sql->prepareStatementForSqlObject($qry)->execute();
        }
        return true;
    }






    public function setPaymentAutoPrice($p){
        $qry=$this->sql->update("user_payment_auto")->set(array("next_paydate"=>$p['next_paydate'],"Price"=>$p['Price']))->where("idx='".$p['idx']."'");
        return $this->sql->prepareStatementForSqlObject($qry)->execute();
    }

    public function getuserinfoWithIdx($idx){
        $qry=$this->sql->select("user")->where("idx='".$idx."'");
        return $this->sql->prepareStatementForSqlObject($qry)->execute()->current();
    }


    public function getPlanlist(){
        $qry=$this->sql->select("plan")->order("seq asc");
        return $this->sql->prepareStatementForSqlObject($qry)->execute();
    }


    public function cancelPaymentIncome($idx){

        $qry=$this->sql->update("jnb_income_account")->set(array("income_user_idx"=>null,"income_price"=>null,"pidx"=>null,"updatedate"=>new Expression("now()")))->where("pidx='".$idx."'");
        $this->sql->prepareStatementForSqlObject($qry)->execute();

        $qry=$this->sql->update("user_payment_income")->set(array("payment_success"=>"cancel"))->where("idx='".$idx."'");
        return $this->sql->prepareStatementForSqlObject($qry)->execute();
    }

    public function changePaymentIncome($idx){
        $qry=$this->sql->select("user_payment_income")->where("user_payment_income.idx='".$idx."'");
        $qry->join("user","user.idx=user_payment_income.user_idx",array("email"=>"email","nickname"=>"nickname","fname_kanji"=>"fname_kanji","lname_kanji"=>"lname_kanji","fname_kana"=>"fname_kana","lname_kana"=>"lname_kana","sns_type"=>"sns_type","sns_id"=>"sns_id"),"LEFT");
        $qry->join("plan","user_payment_income.item_code=plan.plan_code",array("plan_name"=>"plan_name","plan_idx"=>"idx"),"LEFT");
        $data=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        $family=explode(",",$data['tanmatsu']);

        $qry=$this->sql->select("offline_product")->where("idx='".$data['offline_id']."'");
        $offline_product=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();


        /* 20190424 - 만약 오프라인 판매 페이지에 추가 기간이 설정되어 있을 경우 - drapiece */
        if($offline_product['end_dates_m']!='0' || $offline_product['end_dates_d']!='0'){
            if($offline_product['end_dates_m']!=1){
                $monthstime = strtotime(date("Y-m-d",strtotime("+".$offline_product['end_dates_m']." months")));
            }else{
                $monthstime = strtotime(date("Y-m-d",strtotime("+".$offline_product['end_dates_m']." month")));
            }
            $total_dates=$monthstime+($offline_product['end_dates_d']*60*60*24);
            $offline_product['start_date']=date("Y-m-d H:i:s");
            $offline_product['end_date']=date("Y-m-d H:i:s",$total_dates);
            $offline_product['startdate']=date("Y-m-d H:i:s");
            $offline_product['enddate']=date("Y-m-d H:i:s",$total_dates);
            $data['start_date']=$offline_product['start_date'];
            $data['end_date']=$offline_product['end_date'];
        }



        $upd_data=array(
            "user_idx"=>$data['user_idx'],
            "item_code"=>$data['item_code'],
            "item_type"=>$data['item_type'],
            "payment_success"=>"success",
            "product_code"=>$data['product_code'],
            "user_type"=>$data['user_type'],
            "shoukai"=>$data['shoukai'],
            "memo"=>$data['memo'],
            "bill_type"=>"income",
            "pay_date"=>time(),
            "start_date"=>time(),
            "end_date"=>strtotime(date("Y-m-d 23:59:59",time()+60*60*24*30*$data['total_month'])),
            "family_plan"=>sizeof($family),
            "price"=>$data['price'],
            "orderID"=>$data['orderID'],
            "autoPayment"=>"n",
            "sended_mail"=>"y",
        );

        if($data['start_date']!='' && $data['end_date']!=''){
            $upd_data['start_date']=strtotime(date("Y-m-d",strtotime($data['start_date'])));
            $upd_data['end_date']=strtotime(date("Y-m-d 23:59:59",strtotime($data['end_date'])));
        }


        $qry=$this->sql->insert("user_payment")
                ->values($upd_data);
        $this->sql->prepareStatementForSqlObject($qry)->execute();
        $payment_idx=$this->adapter->getDriver()->getLastGeneratedValue();
        /* 정산용 데이타 등록 */
        $this->savePaymentHistoryLog($payment_idx);




        if($data['offline_id']!=''){

            $config=$this->config;
            $plan1=$offline_product['OM_plan1'];
            $plan2=$offline_product['OM_plan2'];
            $plan3=$offline_product['OM_plan3'];

            $mail=$data['email'];
            $sei=$data['fname_kanji'];
            $mei=$data['lname_kanji'];
            $headers = ["Authorization: Bearer ".$config['OM_apikey'],"Content-type: application/json"];

            if($plan1!=''){
                $post=["plan"=>$plan1,"add"=>["mail"=>$mail,"sei"=>$sei,"mei"=>$mei,"form_id"=>$data['item_code']]];
                $curlsession = curl_init (); 
                curl_setopt ($curlsession, CURLOPT_URL,             $config['OM_apiurl']); 
                curl_setopt ($curlsession, CURLOPT_HTTPHEADER, $headers);
                curl_setopt ($curlsession, CURLOPT_CUSTOMREQUEST, 'POST');
                curl_setopt ($curlsession, CURLOPT_POSTFIELDS, json_encode($post));
                curl_setopt ($curlsession, CURLOPT_TIMEOUT,         20); 
                curl_setopt ($curlsession, CURLOPT_RETURNTRANSFER,         true); 
                $buffer = curl_exec ($curlsession); 
                curl_close($curlsession); 
            }
            if($plan2!=''){
                $post=["plan"=>$plan2,"add"=>["mail"=>$mail,"sei"=>$sei,"mei"=>$mei,"form_id"=>$data['item_code']]];
                $curlsession = curl_init (); 
                curl_setopt ($curlsession, CURLOPT_URL,             $config['OM_apiurl']); 
                curl_setopt ($curlsession, CURLOPT_HTTPHEADER, $headers);
                curl_setopt ($curlsession, CURLOPT_CUSTOMREQUEST, 'POST');
                curl_setopt ($curlsession, CURLOPT_POSTFIELDS, json_encode($post));
                curl_setopt ($curlsession, CURLOPT_TIMEOUT,         20); 
                curl_setopt ($curlsession, CURLOPT_RETURNTRANSFER,         true); 
                $buffer = curl_exec ($curlsession); 
                curl_close($curlsession); 
            }
            if($plan3!=''){
                $post=["plan"=>$plan3,"add"=>["mail"=>$mail,"sei"=>$sei,"mei"=>$mei,"form_id"=>$data['item_code']]];
                $curlsession = curl_init (); 
                curl_setopt ($curlsession, CURLOPT_URL,             $config['OM_apiurl']); 
                curl_setopt ($curlsession, CURLOPT_HTTPHEADER, $headers);
                curl_setopt ($curlsession, CURLOPT_CUSTOMREQUEST, 'POST');
                curl_setopt ($curlsession, CURLOPT_POSTFIELDS, json_encode($post));
                curl_setopt ($curlsession, CURLOPT_TIMEOUT,         20); 
                curl_setopt ($curlsession, CURLOPT_RETURNTRANSFER,         true); 
                $buffer = curl_exec ($curlsession); 
                curl_close($curlsession); 
            }

        }


        for($i=0;$i<sizeof($family);$i++){
            $pdevice=$family[$i];
            unset($insert_data);
            $insert_data=array(
                            "pidx"=>$payment_idx,
                            "device"=>$pdevice,
                            "seq"=>($i+1),
                            "wdate"=>new Expression("now()"),
                        );
            if($i==0){
                $insert_data['user_idx']=$data['user_idx'];
                $insert_data['edate']=new Expression("now()");
            }

            $qry=$this->sql->insert("user_payment_family_set")
                      ->values($insert_data);
            $this->sql->prepareStatementForSqlObject($qry)->execute();
        }

        if($data['item_type']=='personallight'){
            $qry=$this->sql->select("plan_app")
                    ->join("plan","plan_app.pidx=plan.idx",array(),"INNER")
                    ->where("plan.plan_code='".$data['item_code']."'");

            $planappinforow=$this->sql->prepareStatementForSqlObject($qry)->execute();
            foreach($planappinforow as $plrow){
                $planappinfo[]=$plrow;
            }

            foreach($planappinfo as $pai){
                if($pai['appcode']!='KA'){

                    $upd_data=array(
                        "user_idx"=>$data['user_idx'],
                        "log_type"=>"app",
                        "app"=>$pai['appcode'],
                        "wdate"=>new Expression("now()"),
                        "startdate"=>date("Y-m-d H:i:s",time()),
                        "enddate"=>date("Y-m-d 23:59:59",time()+60*60*24*30*$data['total_month']),
                        "payment_idx"=>$payment_idx
                      );
                    if($data['start_date']!='' && $data['end_date']!=''){
                        $upd_data['startdate']=(date("Y-m-d",strtotime($data['start_date'])));
                        $upd_data['enddate']=(date("Y-m-d 23:59:59",strtotime($data['end_date'])));
                    }

                    $qry=$this->sql->insert("user_plan_log")
                            ->values($upd_data);
                    $this->sql->prepareStatementForSqlObject($qry)->execute();
                    $log_idx=$this->adapter->getDriver()->getLastGeneratedValue();
                    $upd_data=array(
                        "user_idx"=>$data['user_idx'],
                        "plan_log_idx"=>$log_idx,
                        "special_type"=>"app",
                        "special_class"=>(($offline_product['user_class']=='2')?"0":"1"),
                        "special_vals"=>$pai['appcode'],
                        "device"=>$family[0],
                        "start_date"=>date("Y-m-d H:i:s",time()),
                        "end_date"=>date("Y-m-d 23:59:59",time()+60*60*24*30*$data['total_month']),
                        "payment_idx"=>$payment_idx
                      );
                    if($data['start_date']!='' && $data['end_date']!=''){
                        $upd_data['start_date']=(date("Y-m-d",strtotime($data['start_date'])));
                        $upd_data['end_date']=(date("Y-m-d 23:59:59",strtotime($data['end_date'])));
                    }
                    $qry=$this->sql->insert("user_special_study")
                            ->values($upd_data);
                    $this->sql->prepareStatementForSqlObject($qry)->execute();
                }
            }

        }else{
            $upd_data=array(
                "user_idx"=>$data['user_idx'],
                "log_type"=>"plan",
                "plan"=>$data['item_code'],
                "wdate"=>new Expression("now()"),
                "startdate"=>date("Y-m-d H:i:s",time()),
                "enddate"=>date("Y-m-d 23:59:59",time()+60*60*24*30*$data['total_month']),
                "payment_idx"=>$payment_idx
              );
            if($data['start_date']!='' && $data['end_date']!=''){
                $upd_data['startdate']=(date("Y-m-d",strtotime($data['start_date'])));
                $upd_data['enddate']=(date("Y-m-d 23:59:59",strtotime($data['end_date'])));
            }
            $qry=$this->sql->insert("user_plan_log")
                    ->values($upd_data);
            $this->sql->prepareStatementForSqlObject($qry)->execute();
            $log_idx=$this->adapter->getDriver()->getLastGeneratedValue();
            $upd_data=array(
                "plan_log_idx"=>$log_idx,
                "user_idx"=>$data['user_idx'],
                "special_type"=>"plan",
                "special_class"=>(($offline_product['user_class']=='2')?"0":"1"),
                "special_vals"=>$data['item_code'],
                "device"=>$family[0],
                "start_date"=>date("Y-m-d H:i:s",time()),
                "end_date"=>date("Y-m-d 23:59:59",time()+60*60*24*30*$data['total_month']),
                "payment_idx"=>$payment_idx
              );
            if($data['start_date']!='' && $data['end_date']!=''){
                $upd_data['start_date']=(date("Y-m-d",strtotime($data['start_date'])));
                $upd_data['end_date']=(date("Y-m-d 23:59:59",strtotime($data['end_date'])));
            }

            $qry=$this->sql->insert("user_special_study")
                    ->values($upd_data);
            $this->sql->prepareStatementForSqlObject($qry)->execute();

        }

        $qry=$this->sql->update("user_payment_income")->set(array("start_date"=>$data['start_date'],"end_date"=>$data['end_date'],"payment_success"=>"success"))->where("idx='".$idx."'");
        return $this->sql->prepareStatementForSqlObject($qry)->execute();
    }

    public function getPaymentIncomeInfo($g){
        $qry=$this->sql->select("user_payment_income")->where("user_payment_income.idx='".$g['idx']."'");
        $qry->join("user","user.idx=user_payment_income.user_idx",array("email"=>"email","nickname"=>"nickname","fname_kanji"=>"fname_kanji","lname_kanji"=>"lname_kanji","fname_kana"=>"fname_kana","lname_kana"=>"lname_kana","sns_type"=>"sns_type","sns_id"=>"sns_id"),"LEFT");
        $qry->join("plan","user_payment_income.item_code=plan.plan_code",array("plan_name"=>"plan_name","plan_idx"=>"idx"),"LEFT");
        $qry->join("user_withdraw","user_withdraw.idx=user_payment_income.user_idx",array("withdraw_email"=>"email","withdraw_nickname"=>"nickname","withdraw_sns_type"=>"sns_type","withdraw_sns_id"=>"sns_id"),"LEFT");

        $qry->join("offline_product","offline_product.idx=user_payment_income.offline_id",array("user_class"=>"user_class","open_interval"=>"open_interval","sendmailform"=>"sendmailform"),"LEFT");

        if($g['payment_success']!=''){
            $qry->where("payment_success='".$g['payment_success']."'");
        }
        if($g['search_val']!=''){
            $qry->where("user.email like '%".$g['search_val']."%' or user.nickname like '%".$g['search_val']."%' or concat(user.fname_kanji,user.lname_kanji) like '%".str_replace(" ","",str_replace("　","",$g['search_val']))."%'");
        }

        return $this->sql->prepareStatementForSqlObject($qry)->execute()->current();

    }


    public function getPaymentIncomeList($g){
        $qry=$this->sql->select("user_payment_income")->order("udate desc");

        $qry->join("user","user.idx=user_payment_income.user_idx",array("tel"=>"tel","hp"=>"hp","email"=>"email","nickname"=>"nickname","fname_kanji"=>"fname_kanji","lname_kanji"=>"lname_kanji","fname_kana"=>"fname_kana","lname_kana"=>"lname_kana","sns_type"=>"sns_type","sns_id"=>"sns_id"),"LEFT");
        $qry->join("plan","user_payment_income.item_code=plan.plan_code",array("plan_name"=>"plan_name","plan_idx"=>"idx"),"LEFT");
        $qry->join("user_withdraw","user_withdraw.idx=user_payment_income.user_idx",array("withdraw_email"=>"email","withdraw_nickname"=>"nickname","withdraw_user_type"=>"user_type","withdraw_sns_type"=>"sns_type","withdraw_sns_id"=>"sns_id"),"LEFT");

        $qry->join("jnb_income_account","user_payment_income.bank_shop_no=jnb_income_account.shop_no and user_payment_income.bank_account_no=jnb_income_account.account_no",array("bank_account_name"=>"account_name"),"LEFT");

        if($g['payment_success']!=''){
            $qry->where("payment_success='".$g['payment_success']."'");
        }
        if($g['search_val']!=''){
            $qry->where("user.email like '%".$g['search_val']."%' or user.nickname like '%".$g['search_val']."%' or concat(user.fname_kanji,user.lname_kanji) like '%".str_replace(" ","",str_replace("　","",$g['search_val']))."%'");
        }

        if($g['act']=='csv'){
            return $this->sql->prepareStatementForSqlObject($qry)->execute();
        }else{
            $paginatorAdapter = new DbSelect($qry,$this->adapter);
            $return = new Paginator($paginatorAdapter);
            return $return;
        }

    }



    /* 2016-10-14 - Sendmail - drapiece */
    public function qnasendmail($p){
        foreach($p['checks'] as $c){
            unset($ret);
            $tbl="qna";
            $qry=$this->sql->select("qna")->where("qna.idx='".$c."'");
            $qry->join("user","user.idx=".$tbl.".user_idx",array("email"=>"email","fname_kanji"=>"fname_kanji","lname_kanji"=>"lname_kanji","user_email"=>"email","nickname"=>"nickname","user_type"=>"user_type","sns_type"=>"sns_type","sns_id"=>"sns_id"),"LEFT");
            $qry->join(array("nuser"=>"user"),"nuser.tel=".$tbl.".student_id",array("nemail"=>"email","nuser_class"=>"user_class","nfname_kanji"=>"fname_kanji","nlname_kanji"=>"lname_kanji","nuser_email"=>"email","nnickname"=>"nickname","nuser_type"=>"user_type","nsns_type"=>"sns_type","nsns_id"=>"sns_id"),"LEFT");

            $chk=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            if($chk['email']==''){
                $chk['email']=$chk['nemail'];
            }
            $email=$chk['email'];
            if($chk['lname_kanji']==''){$chk['lname_kanji']=$chk['nlname_kanji'];}
            if($chk['fname_kanji']==''){$chk['fname_kanji']=$chk['nfname_kanji'];}
            $ret['email']=$email;
            $txt = $chk["lname_kanji"]. " " .$chk["fname_kanji"]." 様\n";
            $txt .= "\n\n";
            $txt .= "Q&Aへ質問の登録ありがとうございます。\n";
            $txt .= "\n";
            $txt .= "せっかく登録いただいたのですが、あなたがQ&Aに登録した次の質問の意味が理解できませんでした。\n";
            $txt .= "申し訳ありませんがわかりやすく登録し直してください。\n" ;
            $txt .= "\n\n";
            $txt .= "№：" .$chk['item_no'] ."\n";
            $txt .= "質問内容：" .$chk["question"] ."\n";
            $txt .= "\n\n\n\n";
            $txt .= "■□■□■□■□■□■□■□■□■□■□■□■□■□\n";
            $txt .= "【スマートイングリッシュ運営事務局】\n";
            $txt .= "\n";
            $txt .= "運営会社：\n";
            $txt .= "ヒルズコンサルティング株式会社\n";
            $txt .= "東京都港区赤坂1-4-14 ダイヤモンドビル赤坂5階\n";
            $txt .= "\n";
            $txt .= "お問い合わせ：http://kr21.jp/smart-english/member/support/";
            $txt .= "※ご利用には、会員サイトへのログインが必要です。";
            $txt .= "■□■□■□■□■□■□■□■□■□■□■□■□■□\n";
            $txt=nl2br($txt);
            $ret['receiver']=$chk['lname_kanji']." ".$chk['fname_kanji'];
            $ret['question']=$chk['question'];
            $ret['item_no']=$chk['item_no'];
            $ret['text']=$txt;
            $ret['subject']="【Smart English】" ."Q&Aの質問について確認";
            $ret['from']="stsend@kr21.jp";
            $ret['fromname']="SmartEnglish事務局";
            $ret['fromname']="SmartEnglish";
            $return[]=$ret;
        }

        return $return;
    }


    /* 2016-10-13 - Load Teacher List - drapiece */
    public function getTeacherList(){
        $qry=$this->sql->select("admin_user")->where("level='3'");
        $ann=$this->sql->prepareStatementForSqlObject($qry)->execute();
        return $ann;
    }

    /* 2016-10-13 - Save Annai - drapiece */
    public function getAnnai(){
        $qry=$this->sql->select("config_text")->where("key_name='html_qna_top'");
        $ann=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        $an['html_qna_top']=$ann['val'];

        $qry=$this->sql->select("config_text")->where("key_name='html_question_top'");
        $ann=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        $an['html_question_top']=$ann['val'];

        return $an;
    }

    /* 2016-10-13 - Save Annai - drapiece */
    public function saveAnnai($p){
        $qry=$this->sql->select("config_text")->where("key_name='html_qna_top'");
        $chk=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        if($chk['val']==''){
            $qry=$this->sql->insert("config_text")->values(array("key_name"=>"html_qna_top","val"=>$p['html_qna_top']));
        }else{
            $qry=$this->sql->update("config_text")->set(array("val"=>$p['html_qna_top']))->where("key_name='html_qna_top'");
        }
        $chk=$this->sql->prepareStatementForSqlObject($qry)->execute();


        $qry=$this->sql->select("config_text")->where("key_name='html_question_top'");
        $chk=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        if($chk['val']==''){
            $qry=$this->sql->insert("config_text")->values(array("key_name"=>"html_question_top","val"=>$p['html_question_top']));
        }else{
            $qry=$this->sql->update("config_text")->set(array("val"=>$p['html_question_top']))->where("key_name='html_question_top'");
        }
        $chk=$this->sql->prepareStatementForSqlObject($qry)->execute();
        return true;
    }


    /* 2016-10-13 - Taba Seq Change - drapiece */
    public function setTabaChangeSeq($p){
        $qry=$this->sql->select("qna_textbundle")->where("idx='".$p['ldx']."'");
        $now_data=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();

        if($p['how']=='up'){
            $qry=$this->sql->select("qna_textbundle")->where("seq<'".$now_data['seq']."'")->order("seq desc")->limit(1);
        }else{
            $qry=$this->sql->select("qna_textbundle")->where("seq>'".$now_data['seq']."'")->order("seq asc")->limit(1);
        }
        $new_data=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();

        if($new_data['idx']!=''){
            $qry=$this->sql->update("qna_textbundle")->set(array("seq"=>$new_data['seq']))->where("idx='".$now_data['idx']."'");
            $this->sql->prepareStatementForSqlObject($qry)->execute();
            $qry=$this->sql->update("qna_textbundle")->set(array("seq"=>$now_data['seq']))->where("idx='".$new_data['idx']."'");
            $this->sql->prepareStatementForSqlObject($qry)->execute();
            return 'ok';
        }else{
            return 'limit';
        }
    }

    /* 2016-10-13 - TEXT SAVE from CSV - drapiece */
    public function saveTextFromCSV($p){
        $idx=$p['idx'];
        foreach($p['chks'] as $n2){
            $n=array_search($n2,$p['nos']);
            $phrase_no=$p['phrase_no'][$n];
            $japanese=$p['japanese'][$n];
            $english=$p['english'][$n];
            $qry=$this->sql->insert("qna_text")
                        ->values(array(
                            "text_no"=>$idx,
                            "phrase_no"=>$phrase_no,
                            "japanese"=>$japanese,
                            "english"=>$english,
                          ));
            $this->sql->prepareStatementForSqlObject($qry)->execute();
        }
        $qry=$this->sql->update("qna_textbundle")->set(array("edate"=>new Expression("now()")))->where("idx='".$p['idx']."'");
        $this->sql->prepareStatementForSqlObject($qry)->execute();
        return true;
    }

    /* 2016-10-13 - QNA Check TEXT EXISTS - drapiece */
    public function checkTextExists($text_no,$phrase_no,$japanese,$english){
        $qry=$this->sql->select("qna_text")->where("text_no='".$text_no."' and phrase_no='".$phrase_no."'");
        $chk=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        if($chk['japanese']!=''){
            return false;
        }else{
            return true;
        }
    }

    /* 2016-10-12 - QNA Info - drapiece */
    public function getTextList($g,$types=''){
        $tbl="qna_text";
        $qry=$this->sql->select($tbl)->where("text_no='".$g['idx']."'")->order("phrase_no asc");

        if($types=='all'){
            return $this->sql->prepareStatementForSqlObject($qry)->execute();
        }else{
            $paginatorAdapter = new DbSelect($qry,$this->adapter);
            $return = new Paginator($paginatorAdapter);
            return $return;
        }
    }

    /* 2018-11-27 - QNA CSV download List - drapiece */
    public function getQNACSVList($sd,$ed){
        $qry=$this->sql->select("qna")->order("idx desc");
        if($sd!=''){
            $qry->where("add_date>='".$sd." 00:00:00'");
        }
        if($ed!=''){
            $qry->where("add_date<='".$ed." 23:59:59'");
        }

        $qry->join("qna_textbundle","qna_textbundle.idx=qna.text",array("bundle_title"=>"title"),"LEFT");

        $ret=$this->sql->prepareStatementForSqlObject($qry)->execute();
        foreach($ret as $r){
            $rr[]=$r;
        }
        return $rr;
    }


    /* 2016-10-12 - QNA WRITE - drapiece */
    public function setTextBundle($p){
        $tbl="qna_textbundle";
        $inserter=false;

        if($p['idx']!=''){
            $qry=$this->sql->select($tbl)->where("idx='".$p['idx']."'");
            $res=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            if($res['idx']!=''){
                $qry=$this->sql->update($tbl)->set(array("title"=>$p['title']))->where("idx='".$p['idx']."'");
                $inserter=true;
            }
        }

        if($inserter==false){
            $qry=$this->sql->select($tbl)->columns(array("seq"=>"seq"))->order("seq desc")->limit(1);
            $seqs=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            $seq=$seqs['seq']+1;
            $qry=$this->sql->insert($tbl)->values(array("title"=>$p['title'],"seq"=>$seq,"wdate"=>new Expression("now()")));
        }

        $this->sql->prepareStatementForSqlObject($qry)->execute();
        return true;
    }

    /* 2016-10-12 - QNA Info - drapiece */
    public function getTextBundleInfo($g){
        $tbl="qna_textbundle";
        $qry=$this->sql->select($tbl)->where("idx='".$g['idx']."'");
        return $this->sql->prepareStatementForSqlObject($qry)->execute()->current();
    }





    /* 2016-10-12 - QNA Info - drapiece */
    public function deleteTextBundleInfo($g){
        $qry=$this->sql->delete("qna_textbundle")->where("idx='".$g['idx']."'");
        $this->sql->prepareStatementForSqlObject($qry)->execute();
        $qry=$this->sql->delete("qna_text")->where("text_no='".$g['idx']."'");
        $this->sql->prepareStatementForSqlObject($qry)->execute();
        return true;
    }


    /* 2016-10-11 - QNA LIST - drapiece */
    public function getTextBundleList(){
        $tbl="qna_textbundle";
        $qry=$this->sql->select($tbl)
            ->columns(array(
                "idx"=>"idx",
                "seq"=>"seq",
                "title"=>"title",
                "wdate"=>"wdate",
                "edate"=>"edate",
                "cnt"=>new Expression("(select count(*) from qna_text where qna_text.text_no=qna_textbundle.idx)"),
              ))
            ->order("seq asc");
        return $this->sql->prepareStatementForSqlObject($qry)->execute();
    }


    /* 2016-10-11 - QNA LIST - drapiece */
    public function getQNAList($g){
        $tbl="qna";
        $qry=$this->sql->select($tbl)->order("idx desc");

        $qry->join("user","user.idx=".$tbl.".user_idx",array("email"=>"email","user_class"=>"user_class","fname_kanji"=>"fname_kanji","lname_kanji"=>"lname_kanji","user_email"=>"email","nickname"=>"nickname","user_type"=>"user_type","sns_type"=>"sns_type","sns_id"=>"sns_id"),"LEFT");

        $qry->join("qna_textbundle","qna_textbundle.idx=qna.text",array("bundle_title"=>"title"),"LEFT");

        if($g['answer']=='only'){
            $qry->where("answer='' or answer is null");
        }
        if($g['start_date']!=''){
            $qry->where("add_date>='".$g['start_date']."'");
        }
        if($g['end_date']!=''){
            $qry->where("add_date<='".$g['end_date']."'");
        }
//        echo $qry->getSqlString();
        $paginatorAdapter = new DbSelect($qry,$this->adapter);
        $return = new Paginator($paginatorAdapter);
        return $return;
    }


    /* 2016-10-14 - QNA ANSWER 登録 - drapiece */
    public function saveQuestionAnswer($p){
        for($i=0;$i<sizeof($p['changed']);$i++){
            $idx=$p['idx'][$i];
            $changed=$p['changed'][$i];
            $see=$p['see'][$i];
            $teacher=$p['teacher'][$i];
            $upd_date=$p['upd_date'][$i];
            $answer=$p['answer'][$i];

            if($changed=='y'){
                $qry=$this->sql->update("qna")
                          ->set(array(
                                "upd_date"=>$upd_date,
                                "answer"=>$answer,
                                "teacher_id"=>$teacher,
                                "teacher_see"=>$see
                            ))->where("idx='".$idx."'");
                $this->sql->prepareStatementForSqlObject($qry)->execute();
            }
        }
        return true;
    }


    /* 어필리에이트 회원 등록처리 및 클래스 수정 */
    public function setAffiliateRegisterInfo($p){
        $qry=$this->sql->select("affiliate_user")->where("idx='".$p['idx']."'");
        $res=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        $qry=$this->sql->update("affiliate_user")
                       ->set(array(
                            "level"=>$p['level'],
                            "executed"=>$p['status'],
                            "executed_date"=>new Expression("now()"),
                        ))
                       ->where("idx='".$p['idx']."'");
        $this->sql->prepareStatementForSqlObject($qry)->execute();
        return true;
    }


    /* 어필리에이트 - 회원 등록정보 가져오기 */
    public function getAffiliateRegisterInfo($g){
        $qry=$this->sql->select("affiliate_user")->where("affiliate_user.idx='".$g['idx']."'");
        $qry->join("user","user.idx=affiliate_user.user_idx",array("user_nickname"=>"nickname","user_email"=>"email"),"LEFT");
        return $this->sql->prepareStatementForSqlObject($qry)->execute()->current();
    }


    /* 어필리에이트 - 등록 신청 리스트 가져오기 */
    public function getAffiliateAppliedList($g){
        $tbl="affiliate_user";
        $qry=$this->sql->select($tbl)->order("idx desc");
        $qry->join("user","user.idx=".$tbl.".user_idx",array("user_email"=>"email","nickname"=>"nickname","user_type"=>"user_type","sns_type"=>"sns_type","sns_id"=>"sns_id"),"LEFT");
        $qry->where("executed_date is null");
        if($g['payment_success']!=''){
            $qry->where("payment_success='".$g['payment_success']."'");
        }
        if($g['search_val']!=''){
            $qry->where("user.email like '%".$g['search_val']."%' or user.nickname like '%".$g['search_val']."%' or concat(user.fname_kanji,user.lname_kanji) like '%".str_replace(" ","",str_replace("　","",$g['search_val']))."%'");
        }

        $paginatorAdapter = new DbSelect($qry,$this->adapter);
        $return = new Paginator($paginatorAdapter);
        return $return;
    }


    /* 어필리에이트 - 등록된 회원 리스트 가져오기 */
    public function getAffiliateAppliedUserList($g){
        $tbl="affiliate_user";
        $qry=$this->sql->select($tbl)->order("idx desc");
        $qry->join("user","user.idx=".$tbl.".user_idx",array("user_email"=>"email","nickname"=>"nickname","user_type"=>"user_type","sns_type"=>"sns_type","sns_id"=>"sns_id"),"LEFT");
        $qry->where("executed_date is not null");
        if($g['payment_success']!=''){
            $qry->where("payment_success='".$g['payment_success']."'");
        }
        if($g['search_val']!=''){
            $qry->where("user.email like '%".$g['search_val']."%' or user.nickname like '%".$g['search_val']."%' or concat(user.fname_kanji,user.lname_kanji) like '%".str_replace(" ","",str_replace("　","",$g['search_val']))."%'");
        }

        $paginatorAdapter = new DbSelect($qry,$this->adapter);
        $return = new Paginator($paginatorAdapter);
        return $return;
    }



    /* 어필리에이트 - 입금신청 내용 가져오기 */
    public function getAffiliateIncomeInfo($g){
        $qry=$this->sql->select("affiliate_billing_list")->where("idx='".$g['idx']."'");
        return $this->sql->prepareStatementForSqlObject($qry)->execute()->current();
    }


    /* 어필리에이트 - 입금신청 리스트 가져오기 */
    public function getAffiliateIncomeList(){
        $tbl="affiliate_billing_list";
        $qry=$this->sql->select($tbl)->order("idx desc");
        $qry->join("user","user.idx=".$tbl.".user_idx",array("email"=>"email","nickname"=>"nickname","user_type"=>"user_type","sns_type"=>"sns_type","sns_id"=>"sns_id"),"LEFT");
        if($g['payment_success']!=''){
            $qry->where("payment_success='".$g['payment_success']."'");
        }

        if($g['start_date']!='' && $g['end_date']!=''){
            $qry->where("wdate>='".$g['start_date']."' and wdate<='".$g['end_date']."'");
        }

        if($g['search_val']!=''){
            $qry->where("user.email like '%".$g['search_val']."%' or user.nickname like '%".$g['search_val']."%' or concat(user.fname_kanji,user.lname_kanji) like '%".str_replace(" ","",str_replace("　","",$g['search_val']))."%'");
        }

        $paginatorAdapter = new DbSelect($qry,$this->adapter);
        $return = new Paginator($paginatorAdapter);
        return $return;
    }




    /* 어필리에이트 - 입금신청 처리하기 / 개별 버전 */
    public function ExecuteAffiliateIncome($p){
        $tbl="affiliate_billing_list";
        $qry=$this->sql->select($tbl)->order("idx desc");
        $qry->join("user","user.idx=".$tbl.".user_idx",array("email"=>"email","nickname"=>"nickname","user_type"=>"user_type","sns_type"=>"sns_type","sns_id"=>"sns_id"),"LEFT");
        $qry->where("affiliate_billing_list.idx='".$p['idx']."'");

        $res=$this->sql->prepareStatementForSqlObject($qry)->execute();

        foreach($res as $k){
            $qry=$this->sql->update("affiliate_billing_list")
                      ->set(array(
                            "executed"=>$p['executed'],
                            "executed_date"=>new Expression("now()"),
                        ))
                      ->where("idx='".$k['idx']."'");
            $this->sql->prepareStatementForSqlObject($qry)->execute();
            $kr[]=$k;
        }

        return $kr;
    }





    /* 어필리에이트 - 입금신청 처리하기 / 리스트 버전 */
    public function ExecuteAffiliateIncomeList($p){
        $tbl="affiliate_billing_list";
        $qry=$this->sql->select($tbl)->order("idx desc");
        $qry->join("user","user.idx=".$tbl.".user_idx",array("email"=>"email","nickname"=>"nickname","user_type"=>"user_type","sns_type"=>"sns_type","sns_id"=>"sns_id"),"LEFT");

        if($p['executed_start_date']!='' && $p['executed_end_date']!=''){
            $qry->where("wdate>='".$p['executed_start_date']."' and wdate<='".$p['executed_end_date']."'");
        }

        if($p['execute_executed']==''){
            $qry->where("executed='r'");
        }

        if($g['search_val']!=''){
            $qry->where("user.email like '%".$g['search_val']."%' or user.nickname like '%".$g['search_val']."%' or concat(user.fname_kanji,user.lname_kanji) like '%".str_replace(" ","",str_replace("　","",$g['search_val']))."%'");
        }

        $res=$this->sql->prepareStatementForSqlObject($qry)->execute();
        foreach($res as $k){
            $qry=$this->sql->update("affiliate_billing_list")
                      ->set(array(
                            "executed"=>$p['executed'],
                            "executed_date"=>new Expression("now()"),
                        ))
                      ->where("idx='".$k['idx']."'");
            $this->sql->prepareStatementForSqlObject($qry)->execute();
            $kr[]=$k;
        }

        return $kr;
    }




    /* 어필리에이트 - 입금신청 리스트 가져오기 / 미처리내용만 */
    public function getAffiliateIncomeListWithNotExecuted(){
        $tbl="affiliate_billing_list";
        $qry=$this->sql->select($tbl)->order("idx desc");
        $qry->where("executed_date is null");
        $qry->join("user","user.idx=".$tbl.".user_idx",array("email"=>"email","nickname"=>"nickname","user_type"=>"user_type","sns_type"=>"sns_type","sns_id"=>"sns_id"),"LEFT");
        if($g['payment_success']!=''){
            $qry->where("payment_success='".$g['payment_success']."'");
        }

        if($g['start_date']!='' && $g['end_date']!=''){
            $qry->where("wdate>='".$g['start_date']."' and wdate<='".$g['end_date']."'");
        }

        if($g['search_val']!=''){
            $qry->where("user.email like '%".$g['search_val']."%' or user.nickname like '%".$g['search_val']."%' or concat(user.fname_kanji,user.lname_kanji) like '%".str_replace(" ","",str_replace("　","",$g['search_val']))."%'");
        }

        $paginatorAdapter = new DbSelect($qry,$this->adapter);
        $return = new Paginator($paginatorAdapter);
        return $return;
    }




    /* 어필리에이트 - 입금신청 리스트 가져오기 / 처리된내용만 */
    public function getAffiliateIncomeListWithExecuted(){
        $tbl="affiliate_billing_list";
        $qry=$this->sql->select($tbl)->order("idx desc");
        $qry->where("executed_date is not null");
        $qry->join("user","user.idx=".$tbl.".user_idx",array("email"=>"email","nickname"=>"nickname","user_type"=>"user_type","sns_type"=>"sns_type","sns_id"=>"sns_id"),"LEFT");
        if($g['payment_success']!=''){
            $qry->where("payment_success='".$g['payment_success']."'");
        }

        if($g['start_date']!='' && $g['end_date']!=''){
            $qry->where("wdate>='".$g['start_date']."' and wdate<='".$g['end_date']."'");
        }

        if($g['search_val']!=''){
            $qry->where("user.email like '%".$g['search_val']."%' or user.nickname like '%".$g['search_val']."%' or concat(user.fname_kanji,user.lname_kanji) like '%".str_replace(" ","",str_replace("　","",$g['search_val']))."%'");
        }

        $paginatorAdapter = new DbSelect($qry,$this->adapter);
        $return = new Paginator($paginatorAdapter);
        return $return;
    }




    /* 어필리에이트 - 설정 정보 가져오기*/
    public function getAffiliateSetting(){
        $qry=$this->sql->select("affiliate_setting");
        $r=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        if($r['affiliate_percent']==null){
            $qry=$this->sql->insert("affiliate_setting")->values(array("sitename"=>$_SERVER['HTTP_HOST'],"affiliate_percent"=>"10"));
            $this->sql->prepareStatementForSqlObject($qry)->execute();

            $qry=$this->sql->select("affiliate_setting");
            $r=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        }
        return $r;
    }



    /* 어필리에이트 - 설정 정보 수정하기 */
    public function setAffiliateSetting($p){
        $qry=$this->sql->update("affiliate_setting")
                ->set(array(
                    "affiliate_percent"=>$p['affiliate_percent'],
                    "s_1"=>$p['affiliate_percent_S_1'],
                    "s_2"=>$p['affiliate_percent_S_2'],
                    "a_1"=>$p['affiliate_percent_A_1'],
                    "a_2"=>$p['affiliate_percent_A_2'],
                    "b_1"=>$p['affiliate_percent_B_1'],
                    "b_2"=>$p['affiliate_percent_B_2'],
                    "c_1"=>$p['affiliate_percent_C_1'],
                    "c_2"=>$p['affiliate_percent_C_2'],
                    "d_1"=>$p['affiliate_percent_D_1'],
                    "d_2"=>$p['affiliate_percent_D_2'],
                    "e_1"=>$p['affiliate_percent_E_1'],
                    "e_2"=>$p['affiliate_percent_E_2'],
                    "f_1"=>$p['affiliate_percent_F_1'],
                    "f_2"=>$p['affiliate_percent_F_2'],
                    "min_apply_price"=>$p['min_apply_price'],
                    "min_income_price"=>$p['min_income_price'],
                    "free_affiliate_user_added_paid"=>$p['free_affiliate_user_added_paid'],
                    "free_affiliate_user_added_free"=>$p['free_affiliate_user_added_free'],
                ));
        return $this->sql->prepareStatementForSqlObject($qry)->execute();
    }












    public function deleteAutoPayment($config,$idx){
        $qry=$this->sql->select("user_payment_auto")->where("idx='".$idx."'");
        $info=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();

        if($info['gmo_MemberID']!=''){
            //GMO DELETE
            $qry=$this->sql->select("user_payment_auto_delete")->where("idx='".$idx."'");
            if($this->sql->prepareStatementForSqlObject($qry)->execute()->count()==0){
                $qry="insert into user_payment_auto_delete select *,now() from user_payment_auto where idx='".$idx."'";
                $resultSet = $this->adapter->query($qry, \Zend\Db\Adapter\Adapter::QUERY_MODE_EXECUTE);
            }
            $qry=$this->sql->delete("user_payment_auto")->where("idx='".$idx."'");
            $res=$this->sql->prepareStatementForSqlObject($qry)->execute();

            return "DELETED";


        }else if($info['another_TransactionId']!=''){
            //ANOTHER DELETE
            $url = 'https://credit.alij.ne.jp/service/gateway/cancel.htm';

            $service='info_another_auto';
            $fields = array(
             'SiteId'=>urlencode($config[$service]['SiteId']),
             'SitePass'=>urlencode($config[$service]['SitePass']),
             'CustomerId'=>urlencode("IE_".$info['user_idx']),
             'CustomerPass'=>urlencode("IE_".$info['user_idx'])
             );
            //url-ify the data for the POST
            $counter = 0;
            $fields_string='';
            foreach($fields as $key=>$value) { 
                if ($counter > 0) {
                    $fields_string .= '&';
                }
                $fields_string .= $key.'='.$value; 
                $counter++;
            }
            rtrim($fields_string,'&');
            $ch = curl_init($url);
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_POST,1);
            curl_setopt($ch, CURLOPT_POSTFIELDS,$fields_string);
            curl_setopt($ch, CURLOPT_FOLLOWLOCATION  ,1);
            curl_setopt($ch, CURLOPT_HEADER      ,0);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER  ,1);
            $result = curl_exec($ch);
            if(curl_exec($ch) === false) {
                echo 'Curl error: ' . curl_error($ch);
            }
            curl_close($ch);

            $exx=explode("&",$result);
            for($i=0;$i<sizeof($exx);$i++){
                $exa=explode("=",$exx[$i]);
                $results[$exa[0]]=$exa[1];
            }


            $qry=$this->sql->delete("user_payment_auto_delete")->where("idx='".$idx."'");
            $res=$this->sql->prepareStatementForSqlObject($qry)->execute();
            if($results['state']=='1' && strstr($results['msg'],"OK")){
                $qry=$this->sql->select("user_payment_auto_delete")->where("idx='".$idx."'");
                if($this->sql->prepareStatementForSqlObject($qry)->execute()->count()==0){
                    $qry="insert into user_payment_auto_delete select *,now() from user_payment_auto where idx='".$idx."'";
                    $resultSet = $this->adapter->query($qry, \Zend\Db\Adapter\Adapter::QUERY_MODE_EXECUTE);
                }
                $qry=$this->sql->delete("user_payment_auto")->where("idx='".$idx."'");
                $res=$this->sql->prepareStatementForSqlObject($qry)->execute();
                return "DELETED";
            }else if($results['state']=='2' && strstr($results['msg'],'CUSTOMER ID DOESNT EXIST')){
                if($this->sql->prepareStatementForSqlObject($qry)->execute()->count()==0){
                    $qry="insert into user_payment_auto_delete select *,now() from user_payment_auto where idx='".$idx."'";
                    $resultSet = $this->adapter->query($qry, \Zend\Db\Adapter\Adapter::QUERY_MODE_EXECUTE);
                }
                $qry=$this->sql->delete("user_payment_auto")->where("idx='".$idx."'");
                $res=$this->sql->prepareStatementForSqlObject($qry)->execute();
                return "NOT_EXISTS";
            }else if($results['state']=='2' && strstr($results['msg'],'HAS ALREADY BEEN PROCESSED')){
                $qry=$this->sql->select("user_payment_auto_delete")->where("idx='".$idx."'");
                if($this->sql->prepareStatementForSqlObject($qry)->execute()->count()==0){
                    $qry="insert into user_payment_auto_delete select *,now() from user_payment_auto where idx='".$idx."'";
                    $resultSet = $this->adapter->query($qry, \Zend\Db\Adapter\Adapter::QUERY_MODE_EXECUTE);
                }
                $qry=$this->sql->delete("user_payment_auto")->where("idx='".$idx."'");
                $res=$this->sql->prepareStatementForSqlObject($qry)->execute();
                return "DELETED";
            }
        }

        return $res;
    }


    public function getPaymentAutoList($g,$type=''){
        if($type==''){
            $tbl="user_payment_auto";
        }else{
            $tbl="user_payment_auto_delete";
        }
        $qry=$this->sql->select($tbl);
        $qry->join("user","user.idx=".$tbl.".user_idx",array("email"=>"email","nickname"=>"nickname","fname_kanji"=>"fname_kanji","lname_kanji"=>"lname_kanji","fname_kana"=>"fname_kana","lname_kana"=>"lname_kana","user_type"=>"user_type","sns_type"=>"sns_type","sns_id"=>"sns_id"),"LEFT");
        $qry->join("plan",$tbl.".item_code=plan.plan_code",array("plan_name"=>"plan_name","plan_idx"=>"idx"),"LEFT");
        $qry->join("user_withdraw","user_withdraw.idx=".$tbl.".user_idx",array("withdraw_email"=>"email","withdraw_nickname"=>"nickname","withdraw_user_type"=>"user_type","withdraw_sns_type"=>"sns_type","withdraw_sns_id"=>"sns_id"),"LEFT");

        if($g['payment_success']!=''){
            $qry->where("payment_success='".$g['payment_success']."'");
        }
        if($g['search_val']!=''){
            $qry->where("user.email like '%".$g['search_val']."%' or user.nickname like '%".$g['search_val']."%' or concat(user.fname_kanji,user.lname_kanji) like '%".str_replace(" ","",str_replace("　","",$g['search_val']))."%'");
        }
        $qry->order("next_paydate desc, idx desc");
        $paginatorAdapter = new DbSelect($qry,$this->adapter);
        $return = new Paginator($paginatorAdapter);
        return $return;
    }
    public function getPaymentAutoInfo($g){
        if($g['idx']==''){
            if($g['orderid']!=''){
                $qry=$this->sql->select("user_payment_auto")->where("user_payment_auto.orderID='".$g['orderid']."' order by idx desc limit 1");
                $rrr=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
                $g['idx']=$rrr['idx'];
            }
        }
        $qry=$this->sql->select("user_payment_auto")->where("user_payment_auto.idx='".$g['idx']."'");
        $qry->join("user","user.idx=user_payment_auto.user_idx",array("email"=>"email","nickname"=>"nickname","fname_kanji"=>"fname_kanji","lname_kanji"=>"lname_kanji","fname_kana"=>"fname_kana","lname_kana"=>"lname_kana","user_type"=>"user_type","sns_type"=>"sns_type","sns_id"=>"sns_id"),"LEFT");
        $qry->join("plan","user_payment_auto.item_code=plan.plan_code",array("plan_name"=>"plan_name","plan_idx"=>"idx"),"LEFT");
        $qry->join("user_withdraw","user_withdraw.idx=user_payment_auto.user_idx",array("withdraw_email"=>"email","withdraw_nickname"=>"nickname","withdraw_user_type"=>"user_type","withdraw_sns_type"=>"sns_type","withdraw_sns_id"=>"sns_id"),"LEFT");

        if($g['payment_success']!=''){
            $qry->where("payment_success='".$g['payment_success']."'");
        }
        if($g['search_val']!=''){
            $qry->where("user.email like '%".$g['search_val']."%' or user.nickname like '%".$g['search_val']."%' or concat(user.fname_kanji,user.lname_kanji) like '%".str_replace(" ","",str_replace("　","",$g['search_val']))."%'");
        }

        $return=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();

        if($return['idx']==''){
            $qry=$this->sql->select("user_payment_auto_delete")->where("user_payment_auto_delete.idx='".$g['idx']."'");
            $qry->join("user","user.idx=user_payment_auto_delete.user_idx",array("email"=>"email","nickname"=>"nickname","fname_kanji"=>"fname_kanji","lname_kanji"=>"lname_kanji","fname_kana"=>"fname_kana","lname_kana"=>"lname_kana","user_type"=>"user_type","sns_type"=>"sns_type","sns_id"=>"sns_id"),"LEFT");
            $qry->join("plan","user_payment_auto_delete.item_code=plan.plan_code",array("plan_name"=>"plan_name","plan_idx"=>"idx"),"LEFT");
            $qry->join("user_withdraw","user_withdraw.idx=user_payment_auto_delete.user_idx",array("withdraw_email"=>"email","withdraw_nickname"=>"nickname","withdraw_user_type"=>"user_type","withdraw_sns_type"=>"sns_type","withdraw_sns_id"=>"sns_id"),"LEFT");

            if($g['payment_success']!=''){
                $qry->where("payment_success='".$g['payment_success']."'");
            }
            if($g['search_val']!=''){
                $qry->where("user.email like '%".$g['search_val']."%' or user.nickname like '%".$g['search_val']."%' or concat(user.fname_kanji,user.lname_kanji) like '%".str_replace(" ","",str_replace("　","",$g['search_val']))."%'");
            }
            $return=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();

        }

        if($return['executed_status']=='success'){
            $nowauto=substr($return['OrderID'],0,20);
            $qry=$this->sql->select("user_payment_auto")->where("user_idx='".$return['user_idx']."' and OrderID>'".$nowauto."' and OrderID!='".$return['OrderID']."' order by OrderID asc limit 1");
            $res=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            if($res['idx']==''){
                $qry=$this->sql->select("user_payment_auto_delete")->where("user_idx='".$return['user_idx']."' and OrderID>'".$nowauto."' and OrderID!='".$return['OrderID']."' order by OrderID asc limit 1");
                $res=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
                $return['next_autopay_delete']='delete';
            }
            $return['next_autopay_idx']=$res['idx'];
            $return['next_autopay_date']=substr($res['next_paydate'],0,10);
            $return['next_autopay_orderid']=$res['OrderID'];
            $return['next_autopay_price']=$res['Price'];

            $qry=$this->sql->select("user_payment")->where("orderID='".$return['OrderID']."'");
            $paymentdata=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            $return['success_payment_idx']=$paymentdata['idx'];

        }

        return $return;
    }


    public function getPaymentFailedList($g){
        $qry=$this->sql->select("user_payment_checker")->order("idx desc");
        $qry->join("user","user.idx=user_payment_checker.user_idx",array("email"=>"email","nickname"=>"nickname","fname_kanji"=>"fname_kanji","lname_kanji"=>"lname_kanji","fname_kana"=>"fname_kana","lname_kana"=>"lname_kana","user_type"=>"user_type","sns_type"=>"sns_type","sns_id"=>"sns_id"),"LEFT");
        $qry->join("plan","user_payment_checker.item_code=plan.plan_code",array("plan_name"=>"plan_name","plan_idx"=>"idx"),"LEFT");
        $qry->join("user_withdraw","user_withdraw.idx=user_payment_checker.user_idx",array("withdraw_email"=>"email","withdraw_nickname"=>"nickname","withdraw_user_type"=>"user_type","withdraw_sns_type"=>"sns_type","withdraw_sns_id"=>"sns_id"),"LEFT");

        if($g['payment_success']!=''){
            $qry->where("payment_success='".$g['payment_success']."'");
        }
        if($g['search_val']!=''){
            $qry->where("user.email like '%".$g['search_val']."%' or user.nickname like '%".$g['search_val']."%' or concat(user.fname_kanji,user.lname_kanji) like '%".str_replace(" ","",str_replace("　","",$g['search_val']))."%'");
        }

        $paginatorAdapter = new DbSelect($qry,$this->adapter);
        $return = new Paginator($paginatorAdapter);
        return $return;
    }
    public function getPaymentFailedInfo($g){
        $qry=$this->sql->select("user_payment_checker")->where("user_payment_checker.idx='".$g['idx']."'");
        $qry->join("user","user.idx=user_payment_checker.user_idx",array("email"=>"email","nickname"=>"nickname","fname_kanji"=>"fname_kanji","lname_kanji"=>"lname_kanji","fname_kana"=>"fname_kana","lname_kana"=>"lname_kana","user_type"=>"user_type","sns_type"=>"sns_type","sns_id"=>"sns_id"),"LEFT");
        $qry->join("plan","user_payment_checker.item_code=plan.plan_code",array("plan_name"=>"plan_name","plan_idx"=>"idx"),"LEFT");
        $qry->join("user_withdraw","user_withdraw.idx=user_payment_checker.user_idx",array("withdraw_email"=>"email","withdraw_nickname"=>"nickname","withdraw_user_type"=>"user_type","withdraw_sns_type"=>"sns_type","withdraw_sns_id"=>"sns_id"),"LEFT");

        if($g['payment_success']!=''){
            $qry->where("payment_success='".$g['payment_success']."'");
        }
        if($g['search_val']!=''){
            $qry->where("user.email like '%".$g['search_val']."%' or user.nickname like '%".$g['search_val']."%' or concat(user.fname_kanji,user.lname_kanji) like '%".str_replace(" ","",str_replace("　","",$g['search_val']))."%'");
        }
        return $this->sql->prepareStatementForSqlObject($qry)->execute()->current();
    }


    public function getPaymentList($g){
        $qry=$this->sql->select("user_payment")->order("idx desc");
        $qry->join("user","user.idx=user_payment.user_idx",array("zipcode"=>"zipcode","address1"=>"address1","address2"=>"address2","tel"=>"tel","email"=>"email","nickname"=>"nickname","fname_kanji"=>"fname_kanji","lname_kanji"=>"lname_kanji","fname_kana"=>"fname_kana","lname_kana"=>"lname_kana","sns_type"=>"sns_type","sns_id"=>"sns_id"),"LEFT");
        $qry->join("plan","user_payment.item_code=plan.plan_code",array("plan_name"=>"plan_name","plan_idx"=>"idx"),"LEFT");
        $qry->join("user_withdraw","user_withdraw.idx=user_payment.user_idx",array("withdraw_email"=>"email","withdraw_nickname"=>"nickname","withdraw_user_type"=>"user_type","withdraw_sns_type"=>"sns_type","withdraw_sns_id"=>"sns_id"),"LEFT");

        if($g['payment_success']!=''){
            $qry->where("payment_success='".$g['payment_success']."'");
        }
        if($g['search_val']!=''){
            $qry->where("user.email like '%".$g['search_val']."%' or user.nickname like '%".$g['search_val']."%' or concat(user.fname_kanji,user.lname_kanji) like '%".str_replace(" ","",str_replace("　","",$g['search_val']))."%'");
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



        $paginatorAdapter = new DbSelect($qry,$this->adapter);
        $return = new Paginator($paginatorAdapter);
        return $return;
    }

    public function getPaymentHistoryList($g){
        $qry=$this->sql->select("user_payment_history")->order("pay_date desc")->order("idx asc");
        $qry->join("user","user.idx=user_payment_history.user_idx",array("zipcode"=>"zipcode","address1"=>"address1","address2"=>"address2","tel"=>"tel","email"=>"email","nickname"=>"nickname","fname_kanji"=>"fname_kanji","lname_kanji"=>"lname_kanji","fname_kana"=>"fname_kana","lname_kana"=>"lname_kana","user_user_type"=>"user_type","sns_type"=>"sns_type","sns_id"=>"sns_id"),"LEFT");
        $qry->join("plan","user_payment_history.item_code=plan.plan_code",array("plan_name"=>"plan_name","plan_idx"=>"idx"),"LEFT");
        $qry->join("user_withdraw","user_withdraw.idx=user_payment_history.user_idx",array("withdraw_email"=>"email","withdraw_nickname"=>"nickname","withdraw_user_type"=>"user_type","withdraw_sns_type"=>"sns_type","withdraw_sns_id"=>"sns_id"),"LEFT");

        if($g['payment_success']!=''){
            $qry->where("payment_success='".$g['payment_success']."'");
        }
        if($g['search_val']!=''){
            $qry->where("user.email like '%".$g['search_val']."%' or user.nickname like '%".$g['search_val']."%' or concat(user.fname_kanji,user.lname_kanji) like '%".str_replace(" ","",str_replace("　","",$g['search_val']))."%'");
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

        $paginatorAdapter = new DbSelect($qry,$this->adapter);
        $return = new Paginator($paginatorAdapter);
        return $return;
    }


    public function getPaymentHistoryDelete($idx){
        $qry=$this->sql->delete("user_payment_history")->where("idx='".$idx."'");
        return $this->sql->prepareStatementForSqlObject($qry)->execute();
    }


    public function getPaymentInfoFromOrderID($orderid){
        $qry=$this->sql->select("user_payment")->where("user_payment.orderID='".$orderid."'");
        $qry->join("user","user.idx=user_payment.user_idx",array("email"=>"email","nickname"=>"nickname","fname_kanji"=>"fname_kanji","lname_kanji"=>"lname_kanji","fname_kana"=>"fname_kana","lname_kana"=>"lname_kana","user_user_type"=>"user_type","sns_type"=>"sns_type","sns_id"=>"sns_id"),"LEFT");
        $qry->join("plan","user_payment.item_code=plan.plan_code",array("plan_name"=>"plan_name","plan_idx"=>"idx"),"LEFT");
        $qry->join("user_withdraw","user_withdraw.idx=user_payment.user_idx",array("withdraw_email"=>"email","withdraw_nickname"=>"nickname","withdraw_user_type"=>"user_type","withdraw_sns_type"=>"sns_type","withdraw_sns_id"=>"sns_id"),"LEFT");

        if($g['payment_success']!=''){
            $qry->where("payment_success='".$g['payment_success']."'");
        }
        if($g['search_val']!=''){
            $qry->where("user.email like '%".$g['search_val']."%' or user.nickname like '%".$g['search_val']."%' or concat(user.fname_kanji,user.lname_kanji) like '%".str_replace(" ","",str_replace("　","",$g['search_val']))."%'");
        }
        return $this->sql->prepareStatementForSqlObject($qry)->execute()->current();
    }

    public function getPaymentInfo($g){
        $qry=$this->sql->select("user_payment")->where("user_payment.idx='".$g['idx']."'");
        $qry->join("user","user.idx=user_payment.user_idx",array("email"=>"email","nickname"=>"nickname","fname_kanji"=>"fname_kanji","lname_kanji"=>"lname_kanji","fname_kana"=>"fname_kana","lname_kana"=>"lname_kana","user_user_type"=>"user_type","sns_type"=>"sns_type","sns_id"=>"sns_id","zipcode"=>"zipcode","address1"=>"address1","address2"=>"address2","hp"=>"hp"),"LEFT");
        $qry->join("plan","user_payment.item_code=plan.plan_code",array("plan_name"=>"plan_name","plan_idx"=>"idx"),"LEFT");
        $qry->join("user_withdraw","user_withdraw.idx=user_payment.user_idx",array("withdraw_email"=>"email","withdraw_nickname"=>"nickname","withdraw_user_type"=>"user_type","withdraw_sns_type"=>"sns_type","withdraw_sns_id"=>"sns_id"),"LEFT");

        if($g['payment_success']!=''){
            $qry->where("payment_success='".$g['payment_success']."'");
        }
        if($g['search_val']!=''){
            $qry->where("user.email like '%".$g['search_val']."%' or user.nickname like '%".$g['search_val']."%' or concat(user.fname_kanji,user.lname_kanji) like '%".str_replace(" ","",str_replace("　","",$g['search_val']))."%'");
        }

        $res=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();

        $qry=$this->sql->select("user_payment_auto")->where("cancel_upper_idx='".$res['idx']."'");
        $chk_auto=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        if($chk_auto['idx']!=''){
            $res['cancel_autopay_exists']='y';
            $res['cancel_autopay_idx']=$chk_auto['idx'];
        }
        return $res;

    }

    public function getPaymentHistoryInfo($g){
        $qry=$this->sql->select("user_payment_history")->where("user_payment_history.idx='".$g['idx']."'");
        $qry->join("user","user.idx=user_payment_history.user_idx",array("email"=>"email","nickname"=>"nickname","fname_kanji"=>"fname_kanji","lname_kanji"=>"lname_kanji","fname_kana"=>"fname_kana","lname_kana"=>"lname_kana","user_user_type"=>"user_type","sns_type"=>"sns_type","sns_id"=>"sns_id","zipcode"=>"zipcode","address1"=>"address1","address2"=>"address2","hp"=>"hp"),"LEFT");
        $qry->join("plan","user_payment_history.item_code=plan.plan_code",array("plan_name"=>"plan_name","plan_idx"=>"idx"),"LEFT");
        $qry->join("user_withdraw","user_withdraw.idx=user_payment_history.user_idx",array("withdraw_email"=>"email","withdraw_nickname"=>"nickname","withdraw_user_type"=>"user_type","withdraw_sns_type"=>"sns_type","withdraw_sns_id"=>"sns_id"),"LEFT");

        if($g['payment_success']!=''){
            $qry->where("payment_success='".$g['payment_success']."'");
        }
        if($g['search_val']!=''){
            $qry->where("user.email like '%".$g['search_val']."%' or user.nickname like '%".$g['search_val']."%' or concat(user.fname_kanji,user.lname_kanji) like '%".str_replace(" ","",str_replace("　","",$g['search_val']))."%'");
        }

        return $this->sql->prepareStatementForSqlObject($qry)->execute()->current();
    }


    /* 결제정보 취소 - drapiece - 2016-07-06 */
    public function cancelPayment($idx){
        $qry=$this->sql->select("user_payment")->where("idx='".$idx."'");
        $res=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();


        if($res['another_TransactionId']!='' && $res['price']!=0){

            $config=$this->config;

            $dates=$res['end_date']-$res['start_date'];
            $years=$dates/(60*60*24*365);

            if($years==1){
                $service='info_another_auto';
            }else if($years==2){
                $service='info_another_2year';
            }else{
                $service='info_another_one';
            }


            $url = 'https://credit.alij.ne.jp/service/credit/cancel.html';
            $fields = array(
                'SiteId'=>urlencode($config[$service]['SiteId']),
                'SitePass'=>urlencode($config[$service]['SitePass']),
                'TransactionId'=>urlencode($res['another_TransactionId']),
                'CustomerId'=>urlencode("KR_".$res['user_idx']),
                'CustomerPass'=>urlencode("KR_".$res['user_idx']),
            );
            //url-ify the data for the POST
            $counter = 0;
            $fields_string='';
            foreach($fields as $key=>$value) {
                if ($counter > 0) {
                    $fields_string .= '&';
                }
                $fields_string .= $key.'='.$value;
                $counter++;
            }
            rtrim($fields_string,'&');

            $ch = curl_init($url);
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_POST,1);
            curl_setopt($ch, CURLOPT_POSTFIELDS,$fields_string);
            curl_setopt($ch, CURLOPT_FOLLOWLOCATION  ,1);
            curl_setopt($ch, CURLOPT_HEADER      ,0);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER  ,1);
            $result = curl_exec($ch);
            if(curl_exec($ch) === false) {
                echo 'Curl error: ' . curl_error($ch);
            }
            curl_close($ch);
            $exx=explode("&",$result);
            for($i=0;$i<sizeof($exx);$i++){
                $exa=explode("=",$exx[$i]);
                $results[$exa[0]]=$exa[1];
            }
        }
        if($res['price']==0){
            $res['payment_success']=='success';
        }




        if($res['payment_success']=='success'){
            $qry=$this->sql->update("user_payment")->set(array("payment_success"=>"cancel"))->where("idx='".$idx."'");
            $this->sql->prepareStatementForSqlObject($qry)->execute();
            $qry=$this->sql->delete("user_plan_log")->where("payment_idx='".$idx."'");
            $this->sql->prepareStatementForSqlObject($qry)->execute();
            $qry=$this->sql->delete("user_special_study")->where("payment_idx='".$idx."'");
            $this->sql->prepareStatementForSqlObject($qry)->execute();
        }

        $this->savePaymentHistoryLog($idx);

    }


    public function cancelAutoPayment($idx){
        $qry=$this->sql->select("user_payment")->where("idx='".$idx."'");
        $res=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();

        $qry=$this->sql->select("user_payment_auto")->where("orderID='".$res['orderID']."'");
        $auto_res=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
        unset($auto_res['idx']);
        $auto_res['payment_type']='cancel';
        $nowmonth=date("m",strtotime($auto_res['next_paydate']));
        if((intval($nowmonth)+1)<=12){
            $newmonth=substr("0".(intval($nowmonth)+1),-2,2);
        }else{
            $newmonth="01";
        }
        $newpaymentdate=date("Y-",strtotime($auto_res['next_paydate'])).$newmonth."-10 00:00:00";
        $auto_res['next_paydate']=$newpaymentdate;
        unset($auto_res['next_paydate_2']);
        unset($auto_res['executed_time']);
        unset($auto_res['executed_status']);
        unset($auto_res['executed_result']);
        $auto_res['wdate']=date("Y-m-d H:i:s");
        $auto_res['cancel_upper_idx']=$res['idx'];

        $qry=$this->sql->insert("user_payment_auto")->values($auto_res);
        $this->sql->prepareStatementForSqlObject($qry)->execute();

        return $this->adapter->getDriver()->getLastGeneratedValue();
    }





    public function getProductList(){
        $qry=$this->sql->select("master_payment_product")->where("del_yn='n'")->order("seq asc");
        return $this->sql->prepareStatementForSqlObject($qry)->execute();
    }
    public function getProduct($item_code){
        $qry=$this->sql->select("master_payment_product")->where("del_yn='n' and item_code='".$item_code."'");
        return $this->sql->prepareStatementForSqlObject($qry)->execute()->current();
    }
    public function setProduct($post){
        $data=array(
            "item_name"=>$post['item_name'],
            "item_price"=>$post['item_price'],
            "item_image"=>$post['item_image'],
            "item_service_date"=>$post['item_service_date_num'].$post['item_service_date_type'],
            "sell_start"=>strtotime($post['sell_start']),
            "sell_end"=>strtotime($post['sell_end']),
            "seq"=>$post['seq']
        );

        if($post['wdate']==''){
            $data['wdate']=new Expression("now()");
            $data['item_code']=$post['item_code'];
            $qry=$this->sql->select("master_payment_product")->where("item_code='".$post['item_code']."'");
            $chk=$this->sql->prepareStatementForSqlObject($qry)->execute();
            if($chk->count()>0){
                header('Content-Type: text/html; charset=utf-8');
                echo"<script type='text/javascript'>alert('既に登録したitem_codeです。\\n他のコードを入力してください。');history.go(-1);</script>";
                exit;
            }
            $qry=$this->sql->insert("master_payment_product")->values($data);
        }else{
            $qry=$this->sql->update("master_payment_product")->set($data)->where("item_code='".$post['item_code']."'");
        }
        return $this->sql->prepareStatementForSqlObject($qry)->execute();
    }
    public function removeproduct($item_code){
        $qry=$this->sql->update("master_payment_product")->set(array("del_yn"=>"y"))->where("item_code='".$item_code."'");
        return $this->sql->prepareStatementForSqlObject($qry)->execute();
    }



    public function getHelpList(){
        $qry=$this->sql->select("master_help")->where("del_yn='n'")->order("seq desc");
        $paginatorAdapter = new DbSelect(
            $qry,
            $this->adapter
        );
        $return = new Paginator($paginatorAdapter);
        return $return;
    }
    public function getHelp($idx){
        $qry=$this->sql->select("master_help")->where("idx='".$idx."'");
        return $this->sql->prepareStatementForSqlObject($qry)->execute()->current();
    }
    public function removeHelp($idx){
        $qry=$this->sql->delete("master_help")->where("idx='".$idx."'");
        return $this->sql->prepareStatementForSqlObject($qry)->execute();
    }
    public function setHelp($post){
        $arr['posts']['comment']=$post['content'];
        $arr=$this->findTempImageChecker($arr,$communityInfo);
        $post['content']=$arr['posts']['comment'];

        if($post['seq']==''){
            $qry=$this->sql->select("master_help")->columns(array("seq"=>"seq"))->order("seq desc")->limit(1);
            $seqs=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
            $post['seq']=$seqs['seq']+1;
        }
        if($post['idx']==''){
            $qry=$this->sql->insert("master_help")
                      ->values(array(
                            "title"=>$post['title'],
                            "seq"=>$post['seq'],
                            "content"=>$post['content'],
                            "writer"=>$_SESSION['adminInfo']['user_idx'],
                            "wdate"=>new Expression("now()"),
                            "use_html"=>$post['use_html']
                        ));
        }else{
            $qry=$this->sql->update("master_help")
                      ->set(array(
                            "title"=>$post['title'],
                            "seq"=>$post['seq'],
                            "content"=>$post['content'],
                            "writer"=>$_SESSION['adminInfo']['user_idx'],
                            "wdate"=>new Expression("now()"),
                            "use_html"=>$post['use_html']
                        ))
                      ->where("idx='".$post['idx']."'");
        }
        return $this->sql->prepareStatementForSqlObject($qry)->execute();
    }





    public function getNoticeList(){
        $qry=$this->sql->select("master_notice")->where("del_yn='n'")->order("idx desc");
        $paginatorAdapter = new DbSelect(
            $qry,
            $this->adapter
        );
        $return = new Paginator($paginatorAdapter);
        return $return;
    }
    public function getNotice($idx){
        $qry=$this->sql->select("master_notice")->where("idx='".$idx."'");
        return $this->sql->prepareStatementForSqlObject($qry)->execute()->current();
    }
    public function removeNotice($idx){
        $qry=$this->sql->delete("master_notice")->where("idx='".$idx."'");
        return $this->sql->prepareStatementForSqlObject($qry)->execute();
    }
    public function setNotice($post){
        if($post['idx']==''){
            $qry=$this->sql->insert("master_notice")
                      ->values(array(
                            "title"=>$post['title'],
                            "content"=>$post['content'],
                            "writer"=>$_SESSION['adminInfo']['user_idx'],
                            "wdate"=>new Expression("now()"),
                            "use_html"=>$post['use_html']
                        ));
        }else{
            $qry=$this->sql->update("master_notice")
                      ->set(array(
                            "title"=>$post['title'],
                            "content"=>$post['content'],
                            "writer"=>$_SESSION['adminInfo']['user_idx'],
                            "wdate"=>new Expression("now()"),
                            "use_html"=>$post['use_html']
                        ))
                      ->where("idx='".$post['idx']."'");
        }
        return $this->sql->prepareStatementForSqlObject($qry)->execute();
    }









    /*에디터의 이미지 저장 -> 회원사이트 서버로도 전송 추가*/
    public function findTempImageChecker($arr,$communityInfo){
      $img=explode('src="',$arr['posts']['comment']);
      for($i=1;$i<sizeof($img);$i++){
        $img2=explode('"',$img[$i]);
        $img_url=$img2[0];
        if(strstr($img_url,"/i/")){
          $img_url_k=explode("/",$img_url);
          $fileName=$img_url_k[sizeof($img_url_k)-1];
          if(is_file($_SERVER['DOCUMENT_ROOT']."/../data/upload_temp/".$fileName)){
            $img_no=$this->saveTempImage($arr,$fileName,$communityInfo);
            $new_filename="/i/".$img_no;
            $arr['posts']['comment']=str_replace($img_url,$new_filename,$arr['posts']['comment']);
            $new_filename="/../data/upload/".date("Y")."/".date("m")."/".date("d")."/".$img_no;
            @mkdir($_SERVER['DOCUMENT_ROOT']."/../data/upload/".date("Y"));
            @mkdir($_SERVER['DOCUMENT_ROOT']."/../data/upload/".date("Y")."/".date("m"));
            @mkdir($_SERVER['DOCUMENT_ROOT']."/../data/upload/".date("Y")."/".date("m")."/".date("d"));
            copy($_SERVER['DOCUMENT_ROOT']."/../data/upload_temp/".$fileName,$_SERVER['DOCUMENT_ROOT'].$new_filename);


            $config=\Common\Controller\IndexController::getConfig();

            $ftp_connect['folder']=$config['client_server']['folder'];
            $fconn = ftp_connect($config['client_server']['ip']);
            ftp_login($fconn,$config['client_server']['user_id'], $config['client_server']['password']);
            ftp_pasv($fconn, true);
            @ftp_mkdir($fconn,$ftp_connect['folder']."/../data/upload/".date("Y"));
            @ftp_chmod($fconn,0777,$ftp_connect['folder']."/../data/upload/".date("Y"));
            @ftp_mkdir($fconn,$ftp_connect['folder']."/../data/upload/".date("Y")."/".date("m"));
            @ftp_chmod($fconn,0777,$ftp_connect['folder']."/../data/upload/".date("Y")."/".date("m"));
            @ftp_mkdir($fconn,$ftp_connect['folder']."/../data/upload/".date("Y")."/".date("m")."/".date("d"));
            @ftp_chmod($fconn,0777,$ftp_connect['folder']."/../data/upload/".date("Y")."/".date("m")."/".date("d"));
            $ftp_upload=true;
            if(!ftp_put($fconn, $ftp_connect['folder'].$new_filename, $_SERVER['DOCUMENT_ROOT'].$new_filename, FTP_BINARY)){
                $ftp_upload=false;
            }else{
                @ftp_chmod($fconn,0777,$ftp_connect['folder'].$new_filename);
            }
            ftp_close($fconn);

            if($ftp_upload==false){
                $ftp_connect['folder']=$config['client_server']['folder'];
                $fconn = ssh2_connect($config['client_server']['ip'],22);
                ssh2_auth_password($fconn,$config['client_server']['user_id'], $config['client_server']['password']);
                $sftp = ssh2_sftp($fconn);
                @ssh2_sftp_mkdir($sftp,$ftp_connect['folder']."/../data/upload/".date("Y"));
                @ssh2_sftp_chmod($sftp,$ftp_connect['folder']."/../data/upload/".date("Y"),0777);
                @ssh2_sftp_mkdir($sftp,$ftp_connect['folder']."/../data/upload/".date("Y")."/".date("m"));
                @ssh2_sftp_chmod($sftp,$ftp_connect['folder']."/../data/upload/".date("Y")."/".date("m"),0777);
                @ssh2_sftp_mkdir($sftp,$ftp_connect['folder']."/../data/upload/".date("Y")."/".date("m")."/".date("d"));
                @ssh2_sftp_chmod($sftp,$ftp_connect['folder']."/../data/upload/".date("Y")."/".date("m")."/".date("d"),0777);
                $sftp_upload=true;
                if(!@ssh2_scp_send($sftp, $_SERVER['DOCUMENT_ROOT'].$new_filename, $ftp_connect['folder'].$new_filename, 0777)){
                    $sftp_upload=false;
                }
            }

            unlink($_SERVER['DOCUMENT_ROOT']."/../data/upload_temp/".$fileName);

            $this->makeThumbNail(
                  $_SERVER['DOCUMENT_ROOT'].$new_filename,
                  $_SERVER['DOCUMENT_ROOT'].$new_filename."_thumb",
                  200,200
            );
          }
        }
      }
      return $arr;
    }
    public function checkTempImageChecker($img_url,$communityInfo){
      if(strstr($img_url,"/upload_temp/")){
        $img_url_k=explode("/",$img_url);
        $fileName=$img_url_k[sizeof($img_url_k)-1];
        if(is_file($_SERVER['DOCUMENT_ROOT']."/upload_temp/".$fileName)){
          $img_no=$this->saveTempImage($arr,$fileName,$communityInfo);
          @mkdir($_SERVER['DOCUMENT_ROOT']."/upload/".date("Y"));
          @mkdir($_SERVER['DOCUMENT_ROOT']."/upload/".date("Y")."/".date("m"));
          @mkdir($_SERVER['DOCUMENT_ROOT']."/upload/".date("Y")."/".date("m")."/".date("d"));
          copy($_SERVER['DOCUMENT_ROOT']."/upload_temp/".$fileName,$_SERVER['DOCUMENT_ROOT']."/upload/".date("Y")."/".date("m")."/".date("d")."/".$img_no);
          unlink($_SERVER['DOCUMENT_ROOT']."/upload_temp/".$fileName);

          $this->makeThumbNail(
                $_SERVER['DOCUMENT_ROOT']."/upload/".date("Y")."/".date("m")."/".date("d")."/".$img_no,
                $_SERVER['DOCUMENT_ROOT']."/upload/".date("Y")."/".date("m")."/".date("d")."/".$img_no."_thumb",
                200,200
          );
        }
      }
      return $img_no;
    }

    public function directTempImageChecker($imgarr,$communityInfo){
      $img_no=$this->saveTempImage(array('post'=>''),$imgarr['name'],$communityInfo);
      @mkdir($_SERVER['DOCUMENT_ROOT']."/upload/".date("Y"));
      @mkdir($_SERVER['DOCUMENT_ROOT']."/upload/".date("Y")."/".date("m"));
      @mkdir($_SERVER['DOCUMENT_ROOT']."/upload/".date("Y")."/".date("m")."/".date("d"));
      copy($imgarr['tmp_name'],$_SERVER['DOCUMENT_ROOT']."/upload/".date("Y")."/".date("m")."/".date("d")."/".$img_no);
      unlink($imgarr['tmp_name']);
      $this->makeThumbNail(
            $_SERVER['DOCUMENT_ROOT']."/upload/".date("Y")."/".date("m")."/".date("d")."/".$img_no,
            $_SERVER['DOCUMENT_ROOT']."/upload/".date("Y")."/".date("m")."/".date("d")."/".$img_no."_thumb",
            200,200
      );
      return $img_no;
    }

    public function makeThumbNail($imgUrl,$thumbUrl,$Wwidth,$Wheight){
      $imgInfo=getimagesize($imgUrl);
      if($imgInfo[0]<$imgInfo[1]){
        $width=$imgInfo[0];
      }else{
        $width=$imgInfo[1];
      }
      $dst_x = 0;   // X-coordinate of destination point
      $dst_y = 0;   // Y-coordinate of destination point
      $src_x = 0; // Crop Start X position in original image
      $src_y = 0; // Crop Srart Y position in original image
      $dst_w = $Wwidth; // Thumb width
      $dst_h = $Wheight; // Thumb height
      $src_w = $width; // $src_x + $dst_w Crop end X position in original image
      $src_h = $width; // $src_y + $dst_h Crop end Y position in original image

      $dst_image = imagecreatetruecolor($dst_w, $dst_h);
      switch($imgInfo['mime']){
        case"image/jpg":
        case"image/jpeg":$src_image = imagecreatefromjpeg($imgUrl);break;
        case"image/gif":$src_image = imagecreatefromgif($imgUrl);break;
        case"image/png":$src_image = imagecreatefrompng($imgUrl);break;
      }
      imagecopyresampled($dst_image, $src_image, $dst_x, $dst_y, $src_x, $src_y, $dst_w, $dst_h, $src_w, $src_h);
      switch($imgInfo['mime']){
        case"image/jpg":
        case"image/jpeg":imagejpeg($dst_image, $thumbUrl);break;
        case"image/gif":imagegif($dst_image, $thumbUrl);break;
        case"image/png":imagepng($dst_image, $thumbUrl);break;
      }
    }
    public function saveTempImage($arr,$fileName,$communityInfo){
      $qry=$this->sql->insert("image_hosting_server")
               ->values(array(
                    "community_idx"=>$communityInfo['idx'],
                    "board_idx"=>$arr['boardInfo']['idx'],
                    "post_idx"=>$arr['posts']['idx'],
                    "filename"=>$fileName,
                    "writer_idx"=>$_SESSION['userInfo']['user_idx'],
                    "wdate"=>new Expression("now()")
                 ));
      $this->sql->prepareStatementForSqlObject($qry)->execute();
      return $this->adapter->getDriver()->getLastGeneratedValue();
    }

    public function getImageUrl($img_no,$communityInfo){
      $qry=$this->sql->select("image_hosting_server")
                ->where("idx='".$img_no."' and community_idx='".$communityInfo['idx']."'");
      $r=$this->sql->prepareStatementForSqlObject($qry)->execute()->current();
      return "/i".$r['idx'];
    }

    public function getMailForm($mail_code){
        $qry=$this->sql->select("mailform")->where("mail_code='".$mail_code."'");
        return $this->sql->prepareStatementForSqlObject($qry)->execute()->current();
    }









    public function getServerStatus(){
        $r=shell_exec("df -h");
        $r=str_replace("Mounted on","Mounted_on",$r);
        $r=str_replace("ap ","ap",$r);
        $r2=explode("\n",$r);
        for($i=0;$i<sizeof($r2);$i++){
            $rxx='';
            if($r2[$i]!=''){
                $rxx=explode(" ",$r2[$i]);
                $k=0;
                for($j=0;$j<sizeof($rxx);$j++){
                    if($rxx[$j]!=''){
                        $rx2[$k]=$rxx[$j];
                        $k++;
                    }
                }
                $newA[]=$rx2;
            }
        }
        for($i=0;$i<sizeof($newA[0]);$i++){
            switch($newA[0][$i]){
                case "Filesystem":$Filesystem=$i;break;
                case "Size":$Size=$i;break;
                case "Used":$Used=$i;break;
                case "Avail":$Avail=$i;break;
                case "Capacity":$Capacity=$i;break;
                case "Use%":$Capacity=$i;break;
            }
        }
        $j=0;
        for($i=1;$i<sizeof($newA);$i++){
            if(strstr($newA[$i][$Size],'G')){
                $newB[$j]['Filesystem']=$newA[$i][$Filesystem];
                $newB[$j]['Size']=$newA[$i][$Size];
                $newB[$j]['Used']=$newA[$i][$Used];
                $newB[$j]['Avail']=$newA[$i][$Avail];
                $newB[$j]['Capacity']=$newA[$i][$Capacity];
                $j++;
            }
        }

        $ret['total_hdd']=$newB;

        $config=\Common\Controller\IndexController::getConfig();
        $dbArr=$config['db'];
        if($dbArr['host']!=''){
            $db=@mysql_connect($dbArr['host'],$dbArr['username'],$dbArr['password']);
            @mysql_select_db((!$dbArr['dbname'])?$dbArr['database']:$dbArr['dbname']);
            $qry=@mysql_query("show tables");
            $res=@mysql_num_rows($qry);
            if($res>1){
                $ret['db_chk']='yes';
            }else{
                $ret['db_chk']='no';
            }
        }else{
            $ret['db_chk']='';
        }
        return $ret;

    }



}