<?php
namespace Common\Controller;

use Zend\Mvc\Controller\AbstractActionController;
use Zend\View\Model\ViewModel;
use Zend\View\Model\JsonModel;
use Zend\Session\Container;

class ServiceController extends AbstractActionController
{

	public function loginCheck(){
		if($_SESSION['userInfo']['user_email']==''){
			$this->redirect()->toUrl("/user/loginstart?rurl=".$_SERVER['REQUEST_URI']);
		}
	}

	/* system / log */
	public function logAction(){
		$this->loginCheck();

		$tbl=$this->getServiceLocator()->get('CommonTable');
		$deftbl=$this->getServiceLocator()->get('DefaultTable');
		$config=$this->getServiceLocator()->get('config');
		$q=$this->params()->fromQuery();

		$translate = $this->getServiceLocator()->get('viewhelpermanager')->get('translate');
		$metaInfo=array();
		$this->layout()->setVariables($metaInfo);
		$this->layout()->pagename='main';

		$vm=new ViewModel();
		$vm->config=$config;
		$vm->myinfo=$myinfo;
		$qq=[];
		foreach($q as $qk=> $qv){
			$qv=strip_tags(stripslashes(str_replace("'","`",$qv)));
			$qq[$qk]=$qv;
		}
		$vm->q=$qq;
		$vm->range=$config['FORM_DATA']['SYSTEM_LOG_RANGE'];

		$vm->loglist=$tbl->getLoglist($q);
        $vm->loglist->setCurrentPageNumber((int) $this->params()->fromQuery('page', 1));
        $vm->loglist->setItemCountPerPage(15);

		$vars=array('config'=>$config,'myinfo'=>$myinfo);
		$vm->setTemplate("common/system/index.phtml");
		$this->layout()->setVariables($vars);

		return $vm;
	}


	public function pushlogAction(){
		$this->loginCheck();

		$tbl=$this->getServiceLocator()->get('CommonTable');
		$deftbl=$this->getServiceLocator()->get('DefaultTable');
		$config=$this->getServiceLocator()->get('config');
		$q=$this->params()->fromQuery();

		$translate = $this->getServiceLocator()->get('viewhelpermanager')->get('translate');
		$metaInfo=array();
		$this->layout()->setVariables($metaInfo);
		$this->layout()->pagename='main';

		$vm=new ViewModel();
		$vm->config=$config;
		$vm->myinfo=$myinfo;
		$qq=[];
		foreach($q as $qk=> $qv){
			$qv=strip_tags(stripslashes(str_replace("'","`",$qv)));
			$qq[$qk]=$qv;
		}
		$vm->q=$qq;
		$vm->range=$config['FORM_DATA']['SYSTEM_LOG_RANGE'];

		$vm->loglist=$tbl->getPushLoglist($q);
        $vm->loglist->setCurrentPageNumber((int) $this->params()->fromQuery('page', 1));
        $vm->loglist->setItemCountPerPage(30);

		$vars=array('config'=>$config,'myinfo'=>$myinfo);
		$vm->setTemplate("common/system/pushlog.phtml");
		$this->layout()->setVariables($vars);

		return $vm;
	}



    public function registerAction(){
        $vm=new ViewModel();
        $p=$this->params()->fromPost();
        $q=$this->params()->fromQuery();
        $vm->setTemplate("error/construction");
        return $vm;
    }

	/* system / consent */
	public function consentAction(){
		$this->loginCheck();

		$tbl=$this->getServiceLocator()->get('CommonTable');
		$deftbl=$this->getServiceLocator()->get('DefaultTable');
		$config=$this->getServiceLocator()->get('config');
		$q=$this->params()->fromQuery();

		$translate = $this->getServiceLocator()->get('viewhelpermanager')->get('translate');
		$metaInfo=array();
		$this->layout()->setVariables($metaInfo);
		$this->layout()->pagename='main';

		$vm=new ViewModel();
		$vm->config=$config;
		$vm->myinfo=$myinfo;
		$qq=[];
		foreach($q as $qk=> $qv){
			$qv=strip_tags(stripslashes(str_replace("'","`",$qv)));
			$qq[$qk]=$qv;
		}
		$vm->q=$qq;
//		echo "<pre>";print_r($config);exit;
		$vm->range=$config['FORM_DATA']['SYSTEM_ACCESS_RANGE'];

		$vm->loglist=$tbl->getConsentlist($q);
        $vm->loglist->setCurrentPageNumber((int) $this->params()->fromQuery('page', 1));
        $vm->loglist->setItemCountPerPage(15);

		$vars=array('config'=>$config,'myinfo'=>$myinfo);
		$vm->setTemplate("common/system/consent.phtml");
		$this->layout()->setVariables($vars);

		return $vm;
	}




	public function masterAction(){
		$tbl=$this->getServiceLocator()->get('CommonTable');
		$deftbl=$this->getServiceLocator()->get('DefaultTable');
		$pushtbl=$this->getServiceLocator()->get('PushTable');
		$config=$this->getServiceLocator()->get('config');
        $g=$this->params()->fromQuery();
        $p=$this->params()->fromPost();

        $holiday_type=$tbl->getHolidayType();

        $vm = new JsonModel();
        switch($p['action']){

            case "visa":
                $data=$tbl->getVisaMaster();
                if($data==false){
                    $vm->result=1;
                }else{
                    $vm->result=0;
                    $vm->data=$data;
                }
                break;
        }
        return $vm;
    }



	public function examapiAction(){
		$tbl=$this->getServiceLocator()->get('CommonTable');
		$deftbl=$this->getServiceLocator()->get('DefaultTable');
		$pushtbl=$this->getServiceLocator()->get('PushTable');
		$config=$this->getServiceLocator()->get('config');
        $g=$this->params()->fromQuery();
        $p=$this->params()->fromPost();

        $vm = new JsonModel();
        switch($p['action']){

            case "getexamlist":
                if($p['employee_idx']==''){
                    $vm->result='error';
                    $vm->resultcode='NOT employee_idx';
                    return $vm;
                }
                $res=$tbl->getExamList($p);
                if(is_array($res)){
	                $vm->result='0';
	                $vm->data=$res;
    	        }else{
    	        	$vm->result='1';
    	        	$vm->resultcode='NOT EXAM INFO';
    	        }
                break;


            case "getexamdata":
                if($p['test_id']==''){
                    $vm->result='error';
                    $vm->resultcode='NOT test_id';
                    return $vm;
                }
                $res=$tbl->getExamData($p);
                if(($res)){
	                $vm->result='0';
    	            $vm->data=$res;
    	        }else{
    	        	$vm->result='1';
    	        	$vm->resultcode='NOT EXAM INFO';
    	        }
                break;


            case "setexamresult":
                if($p['employee_idx']==''){
                    $vm->result='error';
                    $vm->resultcode='NOT employee_idx';
                    return $vm;
                }
                if($p['test_id']==''){
                    $vm->result='error';
                    $vm->resultcode='NOT test_id';
                    return $vm;
                }
                if($p['educated_date']=='' && $p['tested_date']==''){
                    $vm->result='error';
                    $vm->resultcode='NOT RESULT_DATE BOTH';
                    return $vm;
                }

                $res=$tbl->setExamResult($p);
                if(($res)){
	                $vm->result='0';
    	        }else{
    	        	$vm->result='1';
    	        	$vm->resultcode='NOT EXAM INFO';
    	        }
                break;


        }
        return $vm;
    }












	public function consentapiAction(){
		$tbl=$this->getServiceLocator()->get('CommonTable');
		$deftbl=$this->getServiceLocator()->get('DefaultTable');
		$pushtbl=$this->getServiceLocator()->get('PushTable');
		$config=$this->getServiceLocator()->get('config');
        $g=$this->params()->fromQuery();
        $p=$this->params()->fromPost();

        $holiday_type=$tbl->getHolidayType();

        $vm = new JsonModel();
        switch($p['action']){

            case "setecertificate":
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
	                if($p['kubun']=='2'){
		                if($p['from']==''){
		                    $vm->result='error';
		                    $vm->resultcode='NO from';
		                    return $vm;
		                }
		                if($p['to']==''){
		                    $vm->result='error';
		                    $vm->resultcode='NO to';
		                    return $vm;
		                }
		            }
	                if($p['wdate']==''){
	                    $vm->result='error';
	                    $vm->resultcode='NO wdate';
	                    return $vm;
	                }
	            }

                $res=$tbl->setecertificate($p);
                if($res['execute_status']=='ok'){
                    $vm->result='0';
                    $vm->row=$res['list'];
                }else{
                    $vm->result='error';
                    $vm->resultcode=$res['error_code'];
                    return $vm;
                }
                break;
            case "getecertificate":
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
                $res=$tbl->getecertificate($p);
                if($res['execute_status']=='ok'){
                    $vm->result='0';
                    $vm->row=$res['list'];
                }else{
                    $vm->result='error';
                    $vm->resultcode=$res['error_code'];
                    return $vm;
                }                
                break;
            case "getecertificatehistory":
                if($p['idx']==''){
                    $vm->result='error';
                    $vm->resultcode='NO id';
                    return $vm;
                }
                $res=$tbl->getecertificatehistory($p['idx']);
                $vm->result='0';
                $vm->row=$res;
                break;



            case "setConsentBadge":
                $tbl->tester_logger('setConsentBadge');
                if($p['consent_idx']==''){
                    $vm->result='error';
                    $vm->resultcode='NOT CONSENT IDX';
                    return $vm;
                }
                if($p['my_id']==''){
                    $vm->result='error';
                    $vm->resultcode='NOT USER ID';
                    return $vm;
                }

                $res=$tbl->setConsentBadge($p);
//                print_r($res);exit;
                if($res){
	                $vm->result='0';
    	        }else{
    	        	$vm->result='1';
    	        	$vm->resultcode='ERROR';
    	        }
                break;


            case "getConsentList":
                if($p['consent_id']==''){
                    $vm->result='error';
                    $vm->resultcode='NOT CONSENTER ID';
                    return $vm;
                }

                $res=$tbl->getApiConsentList($p);
//                print_r($res);exit;
                if(is_array($res)){
	                $vm->result='0';
    	            $vm->my_consent=$res['my_consent'];
    	            $vm->middle_consent=$res['middle_consent'];
    	            $vm->last_consent=$res['last_consent'];
    	        }else{
    	        	$vm->result='1';
    	        	$vm->resultcode='NOT CONSENT INFO';
    	        }
                break;



            case "getConsentHistory":
                if($p['consent_idx']==''){
                    $vm->result='error';
                    $vm->resultcode='NOT CONSENT IDX';
                    return $vm;
                }

                $res=$tbl->getApiConsentHistory($p);
//                print_r($res);exit;
                if(is_array($res)){
	                $vm->result='0';
    	            $vm->history=$res;
    	        }else{
    	        	$vm->result='1';
    	        	$vm->resultcode='NOT CONSENT INFO';
    	        }
                break;


            case "getConsenter":
                if($p['consent_idx']==''){
                    $vm->result='error';
                    $vm->resultcode='NOT CONSENT IDX';
                    return $vm;
                }

                $res=$tbl->getConsenterIdx($p);
//                print_r($res);exit;
                if(is_array($res)){
	                $vm->result='0';
    	            $vm->consenter=$res;
    	        }else{
    	        	$vm->result='1';
    	        	$vm->resultcode='NOT CONSENT INFO';
    	        }
                break;

            case "getConsentImage":
                if($p['consent_idx']==''){
                    $vm->result='error';
                    $vm->resultcode='NOT CONSENT IDX';
                    return $vm;
                }

                $res=$tbl->getConsenterImage($p);
//                print_r($res);exit;
                if($res){
	                $vm->result='0';
    	            $vm->image=$res;
    	        }else{
    	        	$vm->result='1';
    	        	$vm->resultcode='NOT CONSENT INFO';
    	        }
                break;


            case "registerConsent":
                $tbl->tester_logger('registerConsent');
                if($p['consent_id']==''){
                    $vm->result='error';
                    $vm->resultcode='NOT CONSENT IDX';
                    return $vm;
                }
                if($p['consent_type']==''){
                    $vm->result='error';
                    $vm->resultcode='NOT CONSENT TYPE';
                    return $vm;
                }
                if($p['consent_type']=='01'){
                	if($p['inside_column1']==''){
	                    $vm->result='error';
	                    $vm->resultcode='NOT inside_column1 (TYPE:01)';
	                    return $vm;
                	}
                }else if($p['consent_type']=='02'){
                	if($p['inside_column1']==''){
	                    $vm->result='error';
	                    $vm->resultcode='NOT inside_column1 (TYPE:02)';
	                    return $vm;
                	}
                	if($p['inside_column2']==''){
	                    $vm->result='error';
	                    $vm->resultcode='NOT inside_column2 (TYPE:02)';
	                    return $vm;
                	}
                	if($p['inside_column3']==''){
	                    $vm->result='error';
	                    $vm->resultcode='NOT inside_column3 (TYPE:02)';
	                    return $vm;
                	}
                	if($p['inside_column4']==''){
	                    $vm->result='error';
	                    $vm->resultcode='NOT inside_column4 (TYPE:02)';
	                    return $vm;
                	}
                }else if($p['consent_type']=='05'){
                	if($p['inside_column1']==''){
	                    $vm->result='error';
	                    $vm->resultcode='NOT inside_column1 (TYPE:YYYYMMDD)';
	                    return $vm;
                	}
                	if($p['inside_column3']==''){
	                    $vm->result='error';
	                    $vm->resultcode='NOT inside_column3 (TYPE:member info text)';
	                    return $vm;
                	}
                	// if($p['inside_column5']==''){
	                //     $vm->result='error';
	                //     $vm->resultcode='NOT inside_column5 (TYPE:base64_encoded image)';
	                //     return $vm;
                	// }
                }else if($p['consent_type']=='11'){
                	if($p['inside_column1']==''){
	                    $vm->result='error';
	                    $vm->resultcode='NOT inside_column1 (TYPE:YYYYMMDD)';
	                    return $vm;
                	}
                	if($p['inside_column3']==''){
	                    $vm->result='error';
	                    $vm->resultcode='NOT inside_column3 (TYPE:member info text)';
	                    return $vm;
                	}
                	if($p['inside_column5']==''){
	                    $vm->result='error';
	                    $vm->resultcode='NOT inside_column5 (TYPE:base64_encoded image)';
	                    return $vm;
                	}
                }

                $res=$tbl->registerConsentInfo($p);
//                print_r($res);exit;
                if($res){
                	if($res['data']['consent_status']=='6'){
		                $vm->result='0';
		                if($res['mid_consenter']['token']!=''){
		                	$params['token']=$res['mid_consenter']['token'];

							switch($res['data']['consent_type']){
								case"01":$title_head="勤怠報告";break;
								case"02":$title_head="休暇";break;
								case"03":$title_head="定期券購入";break;
								case"04":$title_head="図書購入";break;
								case"05":$title_head="社員情報修正";break;
							} $title_head.="の";
		                	$params['title']=$title_head."申請が変更されました。";

		                	switch($res['data']['consent_type']){
		                		case "01":$params['body']="【勤怠情報】".substr($res['data']['inside_column1'],0,4)."年".intval(substr($res['data']['inside_column1'],4,2))."月　申請者：".$res['mid_consenter']['consenter']."様";break;
		                		case "02":
		                			$htype=''; foreach($holiday_type as $h){
		                				if($h['holiday_code']==$res['data']['inside_column3']){
		                					$htype=$h['holiday_name'];
		                				}
		                			}
		                			$params['body']="【休暇申請】".$htype." 申請者：".$res['mid_consenter']['consenter']."様";break;
		                	}
		                	$params['push_type']='consent';
		                	$params['push_idx']=$res['data']['consent_idx'];
		                	$params['company_mail']=$res['mid_consenter']['company_mail'];
		                	$params['push_table']=$pushtbl;
		                	\Batch\Controller\IndexController::send_gcm_notify($params);
		                }
                	}else if($res['data']['consent_status']=='5'){
		                $vm->result='0';
		                if($res['mid_consenter']['token']!=''){
		                	$params['token']=$res['mid_consenter']['token'];

							switch($res['data']['consent_type']){
								case"01":$title_head="勤怠報告";break;
								case"02":$title_head="休暇";break;
								case"03":$title_head="定期券購入";break;
								case"04":$title_head="図書購入";break;
								case"05":$title_head="社員情報修正";break;
							} $title_head.="の";
		                	$params['title']=$title_head."申請が取消されました。";

		                	switch($res['data']['consent_type']){
		                		case "01":
		                			$params['body']="【勤怠情報】".substr($res['data']['inside_column1'],0,4)."年".intval(substr($res['data']['inside_column1'],4,2))."月　申請者：".$res['mid_consenter']['consenter']."様";break;
		                		case "02":
		                			$htype=''; foreach($holiday_type as $h){
		                				if($h['holiday_code']==$res['data']['inside_column3']){
		                					$htype=$h['holiday_name'];
		                				}
		                			}
		                			$params['body']="【休暇申請】".$htype." 申請者：".$res['mid_consenter']['consenter']."様";break;
		                	}
		                	$params['push_type']='consent';
		                	$params['push_idx']=$res['data']['consent_idx'];
		                	$params['company_mail']=$res['mid_consenter']['company_mail'];
		                	$params['push_table']=$pushtbl;
		                	\Batch\Controller\IndexController::send_gcm_notify($params);
		                }
		                if($res['last_consenter']['token']!=''){
		                	$params['token']=$res['last_consenter']['token'];

							switch($res['data']['consent_type']){
								case"01":$title_head="勤怠報告";break;
								case"02":$title_head="休暇";break;
								case"03":$title_head="定期券購入";break;
								case"04":$title_head="図書購入";break;
								case"05":$title_head="社員情報修正";break;
							} $title_head.="の";
		                	$params['title']=$title_head."申請が取消されました。";

		                	switch($res['data']['consent_type']){
		                		case "01":$params['body']="【勤怠情報】".substr($res['data']['inside_column1'],0,4)."年".intval(substr($res['data']['inside_column1'],4,2))."月　申請者：".$res['mid_consenter']['consenter']."様";break;
		                		case "02":
		                			$htype=''; foreach($holiday_type as $h){
		                				if($h['holiday_code']==$res['data']['inside_column3']){
		                					$htype=$h['holiday_name'];
		                				}
		                			}
		                			$params['body']="【休暇申請】".$htype." 申請者：".$res['mid_consenter']['consenter']."様";break;
		                	}
		                	$params['push_type']='consent';
		                	$params['push_idx']=$res['data']['consent_idx'];
		                	$params['company_mail']=$res['last_consenter']['company_mail'];
		                	$params['push_table']=$pushtbl;
		                	\Batch\Controller\IndexController::send_gcm_notify($params);
		                }

                	}else if($res['data']['consent_status']=='1' || $res['data']['consent_status']=='2'){
		                $vm->result='0';
		                if($res['mid_consenter']['token']!=''){
		                	$params['token']=$res['mid_consenter']['token'];

							switch($res['data']['consent_type']){
								case"01":$title_head="勤怠報告";break;
								case"02":$title_head="休暇";break;
								case"03":$title_head="定期券購入";break;
								case"04":$title_head="図書購入";break;
								case"05":$title_head="社員情報修正";break;
							} $title_head.="の";
		                	$params['title']=$title_head."承認依頼が届きました。";

		                	switch($res['data']['consent_type']){
		                		case "01":$params['body']="【勤怠情報】".substr($res['data']['inside_column1'],0,4)."年".intval(substr($res['data']['inside_column1'],4,2))."月　申請者：".$res['mid_consenter']['consenter']."様";break;
		                		case "02":
		                			$htype=''; foreach($holiday_type as $h){
		                				if($h['holiday_code']==$res['data']['inside_column3']){
		                					$htype=$h['holiday_name'];
		                				}
		                			}
		                			$params['body']="【休暇申請】".$htype." 申請者：".$res['mid_consenter']['consenter']."様";break;
		                	}
		                	$params['push_type']='consent';
		                	$params['push_idx']=$res['data']['consent_idx'];
		                	$params['company_mail']=$res['mid_consenter']['company_mail'];
		                	$params['push_table']=$pushtbl;
		                	\Batch\Controller\IndexController::send_gcm_notify($params);
		                }
                	}

    	            $vm->data=$res['data'];

    	        }else{
    	        	$vm->result='1';
    	        	$vm->resultcode='CALNT REGISTER CONSENT';
    	        }
            	break;

            case "setConsentSurrogate":
                $tbl->tester_logger('setConsentSurrogate');
                if($p['consent_idx']==''){
                    $vm->result='error';
                    $vm->resultcode='NOT CONSENT IDX';
                    return $vm;
                }
                if($p['my_id']==''){
                    $vm->result='error';
                    $vm->resultcode='NOT MY ID(executers email address)';
                    return $vm;
                }
                if($p['change_id']==''){
                    $vm->result='error';
                    $vm->resultcode='NOT CHANGE ID(mid consenter idx , only number)';
                    return $vm;
                }
                if($p['consent_comment']==''){
                    $vm->result='error';
                    $vm->resultcode='NOT COMMENT';
                    return $vm;
                }
                $res=$tbl->setConsentSurrogate($p);
                if($res){
                	if($res['inserter']['token']!=''){
	                	$params['token']=$res['inserter']['token'];

						switch($res['contents']['consent_type']){
							case"01":$title_head="勤怠報告";break;
							case"02":$title_head="休暇";break;
							case"03":$title_head="定期券購入";break;
							case"04":$title_head="図書購入";break;
							case"05":$title_head="社員情報修正";break;
						} $title_head.="の";
	                	$params['title']=$title_head."代理承認依頼が届きました。";

	                	switch($res['contents']['consent_type']){
	                		case "01":$params['body']="【勤怠情報】".substr($res['contents']['inside_column1'],0,4)."年".intval(substr($res['contents']['inside_column1'],4,2))."月 申請者：".$res['inserter']['consenter']."様 中間承認者：".$res['inserter']['mid_consenter']."様";break;
	                		case "02":
	                			$htype=''; foreach($holiday_type as $h){
	                				if($h['holiday_code']==$res['contents']['inside_column3']){
	                					$htype=$h['holiday_name'];
	                				}
	                			}
	                			$params['body']="【休暇申請】".$htype." 申請者：".$res['inserter']['consenter']."様 中間承認者：".$res['inserter']['mid_consenter']."様";break;
	                	}

	                	$params['push_type']='consent';
	                	$params['push_idx']=$p['consent_idx'];
	                	$params['company_mail']=$res['inserter']['company_mail'];
	                	$params['push_table']=$pushtbl;
	                	\Batch\Controller\IndexController::send_gcm_notify($params);
	                }
	                $vm->result='0';
	                $vm->data=$res['contents'];
	            }else{
                    $vm->result='error';
                    $vm->resultcode='CANT EXECUTED';
                    $vm->debugdata=$p;
                }



                break;

            case "setConsentStatus":
                $tbl->tester_logger('setConsentStatus');
                if($p['consent_idx']==''){
                    $vm->result='error';
                    $vm->resultcode='NOT CONSENT IDX';
                    return $vm;
                }
                if($p['consent_action']==''){
                    $vm->result='error';
                    $vm->resultcode='NOT CONSENT ACTION';
                    return $vm;
                }
                if($p['my_id']==''){
                    $vm->result='error';
                    $vm->resultcode='NOT MY ID(executers email address)';
                    return $vm;
                }


                $chks=$tbl->checkConsenterId($p);
                if($chks==''){
                    $vm->result='error';
                    $vm->resultcode='NO EXISTS EMPLOYEE_IDX FROM MY ID';
                    return $vm;
                }else{
                	$p['consenter_id']=$chks;
                }

                $p['last_consenter_selected']=$p['last_consenter_id'];

                if($p['consent_action']=='midok'){
	                $res=$tbl->setConsentMidOK($p);
	                if($res){
	                	if($res['inserter']['token']!=''){
		                	$params['token']=$res['inserter']['token'];

							switch($res['contents']['consent_type']){
								case"01":$title_head="勤怠報告";break;
								case"02":$title_head="休暇";break;
								case"03":$title_head="定期券購入";break;
								case"04":$title_head="図書購入";break;
								case"05":$title_head="社員情報修正";break;
							} $title_head.="の";
		                	$params['title']=$title_head."最終承認待ちの状態です。";

		                	switch($res['contents']['consent_type']){
		                		case "01":$params['body']="【勤怠情報】".substr($res['contents']['inside_column1'],0,4)."年".intval(substr($res['contents']['inside_column1'],4,2))."月 中間承認者：".$res['inserter']['mid_consenter']."様　最終承認者：".$res['inserter']['last_consenter']."様";break;
		                		case "02":
		                			$htype=''; foreach($holiday_type as $h){
		                				if($h['holiday_code']==$res['contents']['inside_column3']){
		                					$htype=$h['holiday_name'];
		                				}
		                			}
		                			$params['body']="【休暇申請】".$htype." 中間承認者：".$res['inserter']['mid_consenter']."様　最終承認者：".$res['inserter']['last_consenter']."様";break;
		                	}

		                	$params['push_type']='consent';
		                	$params['push_idx']=$p['consent_idx'];
		                	$params['company_mail']=$res['inserter']['company_mail'];
		                	$params['push_table']=$pushtbl;
		                	\Batch\Controller\IndexController::send_gcm_notify($params);
		                }
	                	if($res['last_consenter']['token']!=''){
		                	$params['token']=$res['last_consenter']['token'];

							switch($res['contents']['consent_type']){
								case"01":$title_head="勤怠報告";break;
								case"02":$title_head="休暇";break;
								case"03":$title_head="定期券購入";break;
								case"04":$title_head="図書購入";break;
								case"05":$title_head="社員情報修正";break;
							} $title_head.="の";
		                	$params['title']=$title_head."承認依頼が届きました。";

		                	switch($res['contents']['consent_type']){
		                		case "01":$params['body']="【勤怠情報】".substr($res['contents']['inside_column1'],0,4)."年".intval(substr($res['contents']['inside_column1'],4,2))."月 申請者：".$res['last_consenter']['consenter']."様 中間承認者：".$res['last_consenter']['mid_consenter']."様";break;
		                		case "02":
		                			$htype=''; foreach($holiday_type as $h){
		                				if($h['holiday_code']==$res['contents']['inside_column3']){
		                					$htype=$h['holiday_name'];
		                				}
		                			}
		                			$params['body']="【休暇申請】".$htype." 申請者：".$res['last_consenter']['consenter']."様 中間承認者：".$res['last_consenter']['mid_consenter']."様";break;
		                	}
		                	$params['push_type']='consent';
		                	$params['push_idx']=$p['consent_idx'];
		                	$params['company_mail']=$res['last_consenter']['company_mail'];
		                	$params['push_table']=$pushtbl;
		                	\Batch\Controller\IndexController::send_gcm_notify($params);
		                }
		                $vm->result='0';
		                $vm->data=$res['contents'];
		            }else{
	                    $vm->result='error';
	                    $vm->resultcode='CANT EXECUTED';
	                    $vm->debugdata=$p;
	                }
                }else if($p['consent_action']=='midno'){
                	$dbg=false;
	                $res=$tbl->setConsentMidNO($p);
	                /*Debug*/if($dbg==true){echo "1<br/>";}
	                if($res){
	                	if($res['inserter']['token']!=''){
		                	$params['token']=$res['inserter']['token'];

							switch($res['contents']['consent_type']){
								case"01":$title_head="勤怠報告";break;
								case"02":$title_head="休暇";break;
								case"03":$title_head="定期券購入";break;
								case"04":$title_head="図書購入";break;
								case"05":$title_head="社員情報修正";break;
							} $title_head.="の";
		                	$params['title']=$title_head."申請が却下されました。";

	                /*Debug*/if($dbg==true){echo "2<br/>";}
		                	switch($res['contents']['consent_type']){
		                		case "01":$params['body']="【勤怠情報】".substr($res['contents']['inside_column1'],0,4)."年".intval(substr($res['contents']['inside_column1'],4,2))."月 中間承認者：".$res['inserter']['mid_consenter']."様";break;
		                		case "02":
		                			$htype=''; foreach($holiday_type as $h){
		                				if($h['holiday_code']==$res['contents']['inside_column3']){
		                					$htype=$h['holiday_name'];
		                				}
		                			}
		                			$params['body']="【休暇申請】".$htype." 中間承認者：".$res['inserter']['mid_consenter']."様";break;
		                	}
	                /*Debug*/if($dbg==true){echo "3<br/>";}
		                	$params['push_type']='consent';
		                	$params['push_idx']=$p['consent_idx'];
		                	$params['company_mail']=$res['inserter']['company_mail'];
		                	$params['debug']=$dbg;
		                	$params['push_table']=$pushtbl;
		                	\Batch\Controller\IndexController::send_gcm_notify($params);
		                }
	                /*Debug*/if($dbg==true){echo "4<br/>";}
		                $vm->result='0';
		                $vm->data=$res['contents'];
		            }else{
	                /*Debug*/if($dbg==true){echo "5<br/>";}
	                    $vm->result='error';
	                    $vm->resultcode='CANT EXECUTED';
	                    $vm->debugdata=$p;
	                }
                }else if($p['consent_action']=='lastok'){
	                $res=$tbl->setConsentLastOK($p);
	                if($res){
	                	if($res['inserter']['token']!=''){
		                	$params['token']=$res['inserter']['token'];

							switch($res['contents']['consent_type']){
								case"01":$title_head="勤怠報告";break;
								case"02":$title_head="休暇";break;
								case"03":$title_head="定期券購入";break;
								case"04":$title_head="図書購入";break;
								case"05":$title_head="社員情報修正";break;
							} $title_head.="の";
		                	$params['title']=$title_head."申請が承認されました。";

		                	switch($res['contents']['consent_type']){
		                		case "01":$params['body']="【勤怠情報】".substr($res['contents']['inside_column1'],0,4)."年".intval(substr($res['contents']['inside_column1'],4,2))."月 中間承認者：".$res['inserter']['mid_consenter']."様　最終承認者：".$res['inserter']['last_consenter']."様";break;
		                		case "02":
		                			$htype=''; foreach($holiday_type as $h){
		                				if($h['holiday_code']==$res['contents']['inside_column3']){
		                					$htype=$h['holiday_name'];
		                				}
		                			}
		                			$midconname="中間承認者：".$res['inserter']['mid_consenter']."様　";		                			$params['body']="【休暇申請】".$htype." ".$midconname."最終承認者：".$res['inserter']['last_consenter']."様";break;
		                	}
		                	$params['push_type']='consent';
		                	$params['push_idx']=$p['consent_idx'];
		                	$params['company_mail']=$res['inserter']['company_mail'];
		                	$params['push_table']=$pushtbl;
		                	\Batch\Controller\IndexController::send_gcm_notify($params);
		                }
	                	if($res['mid_consenter']['token']!=''){
		                	$params['token']=$res['mid_consenter']['token'];

							switch($res['contents']['consent_type']){
								case"01":$title_head="勤怠報告";break;
								case"02":$title_head="休暇";break;
								case"03":$title_head="定期券購入";break;
								case"04":$title_head="図書購入";break;
								case"05":$title_head="社員情報修正";break;
							} $title_head.="の";
		                	$params['title']=$title_head."申請が承認されました。";

		                	switch($res['contents']['consent_type']){
		                		case "01":$params['body']="【勤怠情報】".substr($res['contents']['inside_column1'],0,4)."年".intval(substr($res['contents']['inside_column1'],4,2))."月 申請者：".$res['mid_consenter']['consenter']."様 中間承認者：".$res['mid_consenter']['mid_consenter']."様";break;
		                		case "02":
		                			$htype=''; foreach($holiday_type as $h){
		                				if($h['holiday_code']==$res['contents']['inside_column3']){
		                					$htype=$h['holiday_name'];
		                				}
		                			}
		                			$params['body']="【休暇申請】".$htype." 申請者：".$res['mid_consenter']['consenter']."様 最終承認者：".$res['mid_consenter']['last_consenter']."様";break;
		                	}
		                	$params['push_type']='consent';
		                	$params['push_idx']=$p['consent_idx'];
		                	$params['company_mail']=$res['mid_consenter']['company_mail'];
		                	$params['push_table']=$pushtbl;
		                	\Batch\Controller\IndexController::send_gcm_notify($params);
		                }
		                $vm->result='0';
		                $vm->data=$res['contents'];
		            }else{
	                    $vm->result='error';
	                    $vm->resultcode='CANT EXECUTED';
	                    $vm->debugdata=$p;
	                }
                }else if($p['consent_action']=='lastno'){
	                $res=$tbl->setConsentLastNO($p);
	                if($res){
	                	if($res['inserter']['token']!=''){
		                	$params['token']=$res['inserter']['token'];

							switch($res['contents']['consent_type']){
								case"01":$title_head="勤怠報告";break;
								case"02":$title_head="休暇";break;
								case"03":$title_head="定期券購入";break;
								case"04":$title_head="図書購入";break;
								case"05":$title_head="社員情報修正";break;
							} $title_head.="の";
		                	$params['title']=$title_head."申請が却下されました。";

		                	switch($res['contents']['consent_type']){
		                		case "01":$params['body']="【勤怠情報】".substr($res['contents']['inside_column1'],0,4)."年".intval(substr($res['contents']['inside_column1'],4,2))."月 中間承認者：".$res['inserter']['mid_consenter']."様　最終承認者：".$res['inserter']['last_consenter']."様";break;
		                		case "02":
		                			$htype=''; foreach($holiday_type as $h){
		                				if($h['holiday_code']==$res['contents']['inside_column3']){
		                					$htype=$h['holiday_name'];
		                				}
		                			}
		                			$params['body']="【休暇申請】".$htype." 中間承認者：".$res['inserter']['mid_consenter']."様　最終承認者：".$res['inserter']['last_consenter']."様";break;
		                	}
		                	$params['push_type']='consent';
		                	$params['push_idx']=$p['consent_idx'];
		                	$params['company_mail']=$res['inserter']['company_mail'];
		                	$params['push_table']=$pushtbl;
		                	\Batch\Controller\IndexController::send_gcm_notify($params);
		                }
	                	if($res['mid_consenter']['token']!=''){
		                	$params['token']=$res['mid_consenter']['token'];

							switch($res['contents']['consent_type']){
								case"01":$title_head="勤怠報告";break;
								case"02":$title_head="休暇";break;
								case"03":$title_head="定期券購入";break;
								case"04":$title_head="図書購入";break;
								case"05":$title_head="社員情報修正";break;
							} $title_head.="の";
		                	$params['title']=$title_head."申請が却下されました。";

		                	switch($res['contents']['consent_type']){
		                		case "01":$params['body']="【勤怠情報】".substr($res['contents']['inside_column1'],0,4)."年".intval(substr($res['contents']['inside_column1'],4,2))."月 申請者：".$res['mid_consenter']['consenter']."様 中間承認者：".$res['mid_consenter']['mid_consenter']."様";break;
		                		case "02":
		                			$htype=''; foreach($holiday_type as $h){
		                				if($h['holiday_code']==$res['contents']['inside_column3']){
		                					$htype=$h['holiday_name'];
		                				}
		                			}
		                			$params['body']="【休暇申請】".$htype." 申請者：".$res['mid_consenter']['consenter']."様 中間承認者：".$res['mid_consenter']['last_consenter']."様";break;
		                	}
		                	$params['push_type']='consent';
		                	$params['push_idx']=$p['consent_idx'];
		                	$params['company_mail']=$res['mid_consenter']['company_mail'];
		                	$params['push_table']=$pushtbl;
		                	\Batch\Controller\IndexController::send_gcm_notify($params);
		                }
		                $vm->result='0';
		                $vm->data=$res['contents'];
		            }else{
	                    $vm->result='error';
	                    $vm->resultcode='CANT EXECUTED';
	                    $vm->debugdata=$p;
	                }
                }else if($p['consent_action']=='lastcancel'){
	                $res=$tbl->setConsentLastCANCEL($p);
	                if($res){
	                	if($res['inserter']['token']!=''){
		                	$params['token']=$res['inserter']['token'];

							switch($res['contents']['consent_type']){
								case"01":$title_head="勤怠報告";break;
								case"02":$title_head="休暇";break;
								case"03":$title_head="定期券購入";break;
								case"04":$title_head="図書購入";break;
								case"05":$title_head="社員情報修正";break;
							} $title_head.="の";
		                	$params['title']=$title_head."承認が取消されました。";

		                	switch($res['contents']['consent_type']){
		                		case "01":$params['body']="【勤怠情報】".substr($res['contents']['inside_column1'],0,4)."年".intval(substr($res['contents']['inside_column1'],4,2))."月 中間承認者：".$res['inserter']['mid_consenter']."様　最終承認者：".$res['inserter']['last_consenter']."様";break;
		                		case "02":
		                			$htype=''; foreach($holiday_type as $h){
		                				if($h['holiday_code']==$res['contents']['inside_column3']){
		                					$htype=$h['holiday_name'];
		                				}
		                			}
		                			$params['body']="【休暇申請】".$htype." 中間承認者：".$res['inserter']['mid_consenter']."様　最終承認者：".$res['inserter']['last_consenter']."様";break;
		                	}
		                	$params['push_type']='consent';
		                	$params['push_idx']=$p['consent_idx'];
		                	$params['company_mail']=$res['inserter']['company_mail'];
		                	$params['push_table']=$pushtbl;
		                	\Batch\Controller\IndexController::send_gcm_notify($params);
		                }
	                	if($res['mid_consenter']['token']!=''){
		                	$params['token']=$res['mid_consenter']['token'];

							switch($res['contents']['consent_type']){
								case"01":$title_head="勤怠報告";break;
								case"02":$title_head="休暇";break;
								case"03":$title_head="定期券購入";break;
								case"04":$title_head="図書購入";break;
								case"05":$title_head="社員情報修正";break;
							} $title_head.="の";
		                	$params['title']=$title_head."承認が取消されました。";

		                	switch($res['contents']['consent_type']){
		                		case "01":$params['body']="【勤怠情報】".substr($res['contents']['inside_column1'],0,4)."年".intval(substr($res['contents']['inside_column1'],4,2))."月 申請者：".$res['mid_consenter']['consenter']."様 中間承認者：".$res['mid_consenter']['mid_consenter']."様";break;
		                		case "02":
		                			$htype=''; foreach($holiday_type as $h){
		                				if($h['holiday_code']==$res['contents']['inside_column3']){
		                					$htype=$h['holiday_name'];
		                				}
		                			}
		                			$params['body']="【休暇申請】".$htype." 申請者：".$res['mid_consenter']['consenter']."様 中間承認者：".$res['mid_consenter']['mid_consenter']."様";break;
		                	}
		                	$params['push_type']='consent';
		                	$params['push_idx']=$p['consent_idx'];
		                	$params['company_mail']=$res['mid_consenter']['company_mail'];
		                	$params['push_table']=$pushtbl;
		                	\Batch\Controller\IndexController::send_gcm_notify($params);
		                }
		                $vm->result='0';
		                $vm->data=$res['contents'];
		            }else{
	                    $vm->result='error';
	                    $vm->resultcode='CANT EXECUTED';
	                    $vm->debugdata=$p;
	                }

                }



                break;


            case "setConsentMidOK":
                if($p['consent_idx']==''){
                    $vm->result='error';
                    $vm->resultcode='NOT CONSENT IDX';
                    return $vm;
                }
                $res=$tbl->setConsentMidOK($p);
                if($res){
                	if($res['inserter']['token']!=''){
	                	$params['token']=$res['inserter']['token'];

						switch($res['contents']['consent_type']){
							case"01":$title_head="勤怠報告";break;
							case"02":$title_head="休暇";break;
							case"03":$title_head="定期券購入";break;
							case"04":$title_head="図書購入";break;
							case"05":$title_head="社員情報修正";break;
						} $title_head.="の";
	                	$params['title']=$title_head."最終承認待ちの状態です。";

	                	switch($res['contents']['consent_type']){
	                		case "01":$params['body']="【勤怠情報】".substr($res['contents']['inside_column1'],0,4)."年".intval(substr($res['contents']['inside_column1'],4,2))."月 中間承認者：".$res['inserter']['mid_consenter']."様　最終承認者：".$res['inserter']['last_consenter']."様";break;
	                		case "02":
	                			$htype=''; foreach($holiday_type as $h){
	                				if($h['holiday_code']==$res['contents']['inside_column3']){
	                					$htype=$h['holiday_name'];
	                				}
	                			}
	                			$params['body']="【休暇申請】".$htype." 中間承認者：".$res['inserter']['mid_consenter']."様　最終承認者：".$res['inserter']['last_consenter']."様";break;
	                	}

	                	$params['push_type']='consent';
	                	$params['push_idx']=$p['consent_idx'];
	                	$params['company_mail']=$res['inserter']['company_mail'];
	                	$params['push_table']=$pushtbl;
	                	\Batch\Controller\IndexController::send_gcm_notify($params);
	                }
                	if($res['last_consenter']['token']!=''){
	                	$params['token']=$res['last_consenter']['token'];

						switch($res['contents']['consent_type']){
							case"01":$title_head="勤怠報告";break;
							case"02":$title_head="休暇";break;
							case"03":$title_head="定期券購入";break;
							case"04":$title_head="図書購入";break;
							case"05":$title_head="社員情報修正";break;
						} $title_head.="の";
	                	$params['title']=$title_head."承認依頼が届きました。";

	                	switch($res['contents']['consent_type']){
	                		case "01":$params['body']="【勤怠情報】".substr($res['contents']['inside_column1'],0,4)."年".intval(substr($res['contents']['inside_column1'],4,2))."月 申請者：".$res['last_consenter']['consenter']."様 中間承認者：".$res['last_consenter']['mid_consenter']."様";break;
	                		case "02":
	                			$htype=''; foreach($holiday_type as $h){
	                				if($h['holiday_code']==$res['contents']['inside_column3']){
	                					$htype=$h['holiday_name'];
	                				}
	                			}
	                			$params['body']="【休暇申請】".$htype." 申請者：".$res['last_consenter']['consenter']."様 中間承認者：".$res['last_consenter']['mid_consenter']."様";break;
	                	}
	                	$params['push_type']='consent';
	                	$params['push_idx']=$p['consent_idx'];
	                	$params['company_mail']=$res['last_consenter']['company_mail'];
	                	$params['push_table']=$pushtbl;
	                	\Batch\Controller\IndexController::send_gcm_notify($params);
	                }
	                $vm->result='0';
    	        }else{
    	        	$vm->result='1';
    	        }
                $p['user_id']=$_SESSION['userInfo']['user_email'];
                $res=$tbl->setConsentBadge($p);
                break;
            case "setConsentMidNO":
                if($p['consent_idx']==''){
                    $vm->result='error';
                    $vm->resultcode='NOT CONSENT IDX';
                    return $vm;
                }
                $res=$tbl->setConsentMidNO($p);
                if($res){
                	if($res['inserter']['token']!=''){
	                	$params['token']=$res['inserter']['token'];

						switch($res['contents']['consent_type']){
							case"01":$title_head="勤怠報告";break;
							case"02":$title_head="休暇";break;
							case"03":$title_head="定期券購入";break;
							case"04":$title_head="図書購入";break;
							case"05":$title_head="社員情報修正";break;
						} $title_head.="の";
	                	$params['title']=$title_head."申請が却下されました。";

	                	switch($res['contents']['consent_type']){
	                		case "01":$params['body']="【勤怠情報】".substr($res['contents']['inside_column1'],0,4)."年".intval(substr($res['contents']['inside_column1'],4,2))."月 中間承認者：".$res['inserter']['mid_consenter']."様";break;
	                		case "02":
	                			$htype=''; foreach($holiday_type as $h){
	                				if($h['holiday_code']==$res['contents']['inside_column3']){
	                					$htype=$h['holiday_name'];
	                				}
	                			}
	                			$params['body']="【休暇申請】".$htype." 中間承認者：".$res['inserter']['mid_consenter']."様";break;
	                	}
	                	$params['push_type']='consent';
	                	$params['push_idx']=$p['consent_idx'];
	                	$params['company_mail']=$res['inserter']['company_mail'];
	                	$params['push_table']=$pushtbl;
	                	\Batch\Controller\IndexController::send_gcm_notify($params);
	                }

	                $vm->result='0';
    	        }else{
    	        	$vm->result='1';
    	        }
                $p['user_id']=$_SESSION['userInfo']['user_email'];
                $res=$tbl->setConsentBadge($p);
                break;
            case "setConsentLastOK":
                if($p['consent_idx']==''){
                    $vm->result='error';
                    $vm->resultcode='NOT CONSENT IDX';
                    return $vm;
                }
                $res=$tbl->setConsentLastOK($p);
                if($res){
                	if($res['inserter']['token']!=''){
	                	$params['token']=$res['inserter']['token'];

						switch($res['contents']['consent_type']){
							case"01":$title_head="勤怠報告";break;
							case"02":$title_head="休暇";break;
							case"03":$title_head="定期券購入";break;
							case"04":$title_head="図書購入";break;
							case"05":$title_head="社員情報修正";break;
						} $title_head.="の";
	                	$params['title']=$title_head."申請が承認されました。";

	                	switch($res['contents']['consent_type']){
	                		case "01":$params['body']="【勤怠情報】".substr($res['contents']['inside_column1'],0,4)."年".intval(substr($res['contents']['inside_column1'],4,2))."月 中間承認者：".$res['inserter']['mid_consenter']."様　最終承認者：".$res['inserter']['last_consenter']."様";break;
	                		case "02":
	                			$htype=''; foreach($holiday_type as $h){
	                				if($h['holiday_code']==$res['contents']['inside_column3']){
	                					$htype=$h['holiday_name'];
	                				}
	                			}
	                			$params['body']="【休暇申請】".$htype." 中間承認者：".$res['inserter']['mid_consenter']."様　最終承認者：".$res['inserter']['last_consenter']."様";break;
	                	}
	                	$params['push_type']='consent';
	                	$params['push_idx']=$p['consent_idx'];
	                	$params['company_mail']=$res['inserter']['company_mail'];
	                	$params['push_table']=$pushtbl;
	                	\Batch\Controller\IndexController::send_gcm_notify($params);
	                }
                	if($res['mid_consenter']['token']!=''){
	                	$params['token']=$res['mid_consenter']['token'];

						switch($res['contents']['consent_type']){
							case"01":$title_head="勤怠報告";break;
							case"02":$title_head="休暇";break;
							case"03":$title_head="定期券購入";break;
							case"04":$title_head="図書購入";break;
							case"05":$title_head="社員情報修正";break;
						} $title_head.="の";
	                	$params['title']=$title_head."申請が承認されました。";

	                	switch($res['contents']['consent_type']){
	                		case "01":$params['body']="【勤怠情報】".substr($res['contents']['inside_column1'],0,4)."年".intval(substr($res['contents']['inside_column1'],4,2))."月 申請者：".$res['mid_consenter']['consenter']."様 中間承認者：".$res['mid_consenter']['mid_consenter']."様";break;
	                		case "02":
	                			$htype=''; foreach($holiday_type as $h){
	                				if($h['holiday_code']==$res['contents']['inside_column3']){
	                					$htype=$h['holiday_name'];
	                				}
	                			}
	                			$params['body']="【休暇申請】".$htype." 申請者：".$res['mid_consenter']['consenter']."様 最終承認者：".$res['mid_consenter']['last_consenter']."様";break;
	                	}
	                	$params['push_type']='consent';
	                	$params['push_idx']=$p['consent_idx'];
	                	$params['company_mail']=$res['mid_consenter']['company_mail'];
	                	$params['push_table']=$pushtbl;
	                	\Batch\Controller\IndexController::send_gcm_notify($params);
	                }

	                $vm->result='0';
    	        }else{
    	        	$vm->result='1';
    	        }
                $p['user_id']=$_SESSION['userInfo']['user_email'];
                $res=$tbl->setConsentBadge($p);
                break;
            case "setConsentLastNO":
                if($p['consent_idx']==''){
                    $vm->result='error';
                    $vm->resultcode='NOT CONSENT IDX';
                    return $vm;
                }
                $res=$tbl->setConsentLastNO($p);
                if($res){
                	if($res['inserter']['token']!=''){
	                	$params['token']=$res['inserter']['token'];

						switch($res['contents']['consent_type']){
							case"01":$title_head="勤怠報告";break;
							case"02":$title_head="休暇";break;
							case"03":$title_head="定期券購入";break;
							case"04":$title_head="図書購入";break;
							case"05":$title_head="社員情報修正";break;
						} $title_head.="の";
	                	$params['title']=$title_head."申請が却下されました。";

	                	switch($res['contents']['consent_type']){
	                		case "01":$params['body']="【勤怠情報】".substr($res['contents']['inside_column1'],0,4)."年".intval(substr($res['contents']['inside_column1'],4,2))."月 中間承認者：".$res['inserter']['mid_consenter']."様　最終承認者：".$res['inserter']['last_consenter']."様";break;
	                		case "02":
	                			$htype=''; foreach($holiday_type as $h){
	                				if($h['holiday_code']==$res['contents']['inside_column3']){
	                					$htype=$h['holiday_name'];
	                				}
	                			}
	                			$params['body']="【休暇申請】".$htype." 中間承認者：".$res['inserter']['mid_consenter']."様　最終承認者：".$res['inserter']['last_consenter']."様";break;
	                	}
	                	$params['push_type']='consent';
	                	$params['push_idx']=$p['consent_idx'];
	                	$params['company_mail']=$res['inserter']['company_mail'];
	                	$params['push_table']=$pushtbl;
	                	\Batch\Controller\IndexController::send_gcm_notify($params);
	                }
                	if($res['mid_consenter']['token']!=''){
	                	$params['token']=$res['mid_consenter']['token'];

						switch($res['contents']['consent_type']){
							case"01":$title_head="勤怠報告";break;
							case"02":$title_head="休暇";break;
							case"03":$title_head="定期券購入";break;
							case"04":$title_head="図書購入";break;
							case"05":$title_head="社員情報修正";break;
						} $title_head.="の";
	                	$params['title']=$title_head."申請が却下されました。";

	                	switch($res['contents']['consent_type']){
	                		case "01":$params['body']="【勤怠情報】".substr($res['contents']['inside_column1'],0,4)."年".intval(substr($res['contents']['inside_column1'],4,2))."月 申請者：".$res['mid_consenter']['consenter']."様 中間承認者：".$res['mid_consenter']['mid_consenter']."様";break;
	                		case "02":
	                			$htype=''; foreach($holiday_type as $h){
	                				if($h['holiday_code']==$res['contents']['inside_column3']){
	                					$htype=$h['holiday_name'];
	                				}
	                			}
	                			$params['body']="【休暇申請】".$htype." 申請者：".$res['mid_consenter']['consenter']."様 中間承認者：".$res['mid_consenter']['last_consenter']."様";break;
	                	}
	                	$params['push_type']='consent';
	                	$params['push_idx']=$p['consent_idx'];
	                	$params['company_mail']=$res['mid_consenter']['company_mail'];
	                	$params['push_table']=$pushtbl;
	                	\Batch\Controller\IndexController::send_gcm_notify($params);
	                }

	                $vm->result='0';
    	        }else{
    	        	$vm->result='1';
    	        }
                $p['user_id']=$_SESSION['userInfo']['user_email'];
                $res=$tbl->setConsentBadge($p);
                break;
            case "setConsentLastCANCEL":
                if($p['consent_idx']==''){
                    $vm->result='error';
                    $vm->resultcode='NOT CONSENT IDX';
                    return $vm;
                }
                $res=$tbl->setConsentLastCANCEL($p);
                if($res){
                	if($res['inserter']['token']!=''){
	                	$params['token']=$res['inserter']['token'];

						switch($res['contents']['consent_type']){
							case"01":$title_head="勤怠報告";break;
							case"02":$title_head="休暇";break;
							case"03":$title_head="定期券購入";break;
							case"04":$title_head="図書購入";break;
							case"05":$title_head="社員情報修正";break;
						} $title_head.="の";
	                	$params['title']=$title_head."承認が取消されました。";

	                	switch($res['contents']['consent_type']){
	                		case "01":$params['body']="【勤怠情報】".substr($res['contents']['inside_column1'],0,4)."年".intval(substr($res['contents']['inside_column1'],4,2))."月 中間承認者：".$res['inserter']['mid_consenter']."様　最終承認者：".$res['inserter']['last_consenter']."様";break;
	                		case "02":
	                			$htype=''; foreach($holiday_type as $h){
	                				if($h['holiday_code']==$res['contents']['inside_column3']){
	                					$htype=$h['holiday_name'];
	                				}
	                			}
	                			$params['body']="【休暇申請】".$htype." 中間承認者：".$res['inserter']['mid_consenter']."様　最終承認者：".$res['inserter']['last_consenter']."様";break;
	                	}
	                	$params['push_type']='consent';
	                	$params['push_idx']=$p['consent_idx'];
	                	$params['company_mail']=$res['inserter']['company_mail'];
	                	$params['push_table']=$pushtbl;
	                	\Batch\Controller\IndexController::send_gcm_notify($params);
	                }
                	if($res['mid_consenter']['token']!=''){
	                	$params['token']=$res['mid_consenter']['token'];

						switch($res['contents']['consent_type']){
							case"01":$title_head="勤怠報告";break;
							case"02":$title_head="休暇";break;
							case"03":$title_head="定期券購入";break;
							case"04":$title_head="図書購入";break;
							case"05":$title_head="社員情報修正";break;
						} $title_head.="の";
	                	$params['title']=$title_head."承認が取消されました。";

	                	switch($res['contents']['consent_type']){
	                		case "01":$params['body']="【勤怠情報】".substr($res['contents']['inside_column1'],0,4)."年".intval(substr($res['contents']['inside_column1'],4,2))."月 申請者：".$res['mid_consenter']['consenter']."様 中間承認者：".$res['mid_consenter']['mid_consenter']."様";break;
	                		case "02":
	                			$htype=''; foreach($holiday_type as $h){
	                				if($h['holiday_code']==$res['contents']['inside_column3']){
	                					$htype=$h['holiday_name'];
	                				}
	                			}
	                			$params['body']="【休暇申請】".$htype." 申請者：".$res['mid_consenter']['consenter']."様 中間承認者：".$res['mid_consenter']['last_consenter']."様";break;
	                	}
	                	$params['push_type']='consent';
	                	$params['push_idx']=$p['consent_idx'];
	                	$params['company_mail']=$res['mid_consenter']['company_mail'];
	                	$params['push_table']=$pushtbl;
	                	\Batch\Controller\IndexController::send_gcm_notify($params);
	                }

	                $vm->result='0';
    	        }else{
    	        	$vm->result='1';
    	        }
                $p['user_id']=$_SESSION['userInfo']['user_email'];
                $res=$tbl->setConsentBadge($p);
                break;

        }
        return $vm;
    }




	/* system / many / detail */
	public function detailAction()
	{
		$realaction=explode("/",$_SERVER['REQUEST_URI']);
		for($i=0;$i<sizeof($realaction);$i++){
			if($realaction[$i]=='system'){
				$R_action=$realaction[$i+1];
			}
		}
		$vm=$this->forward()->dispatch('Common\Controller\Service', array(
		    'action' => $R_action.'detail',
		    'params' => array(
		        'id' => $id
		    )
		));
		return $vm;
	}

	public function consentdetailAction(){
		$this->loginCheck();

		$tbl=$this->getServiceLocator()->get('CommonTable');
		$deftbl=$this->getServiceLocator()->get('DefaultTable');
		$atttbl=$this->getServiceLocator()->get('AttendanceTable');
		$config=$this->getServiceLocator()->get('config');
		$q=$this->params()->fromQuery();

		$translate = $this->getServiceLocator()->get('viewhelpermanager')->get('translate');
		$metaInfo=array();
		$this->layout()->setVariables($metaInfo);
		$this->layout()->pagename='main';

		$vm=new ViewModel();
		$vm->config=$config;
		$vm->myinfo=$myinfo;
		$qq=[];
		foreach($q as $qk=> $qv){
			$qv=strip_tags(stripslashes(str_replace("'","`",$qv)));
			$qq[$qk]=$qv;
		}
		$vm->q=$qq;
		$vm->consent_idx=$vm->q['consent_idx'];
		$vm->range=$config['FORM_DATA']['SYSTEM_ACCESS_RANGE'];
		$vm->data=$tbl->getConsentinfo($vm->q['consent_idx']);
        $vm->consenter=$tbl->getConsenterIdx($vm->q);
        $vm->holiday_type=$tbl->getHolidayType();


		if($vm->data['consent_type']=='02'){
			$pe['start_date']=$vm->data['inside_column1'];
			$pe['end_date']=$vm->data['inside_column2'];
		    $peres=$tbl->calcAttandanceHolidays($pe);
		    $vm->data_holiday_days=$peres;
		}


		$vars=array('config'=>$config,'myinfo'=>$myinfo);
		$vm->setTemplate("common/system/consentdetail.phtml");
		$this->layout()->setVariables($vars);

		return $vm;
	}



















	public function testAction(){

	}
	public function testwriteAction(){

	}
	public function testviewAction(){

	}















	public function usercopyAction(){
		$tbl=$this->getServiceLocator()->get('CommonTable');
		$params['company_mail']=$this->params()->fromPost("company_mail");
		$params['new_mail']=$this->params()->fromPost("new_mail");
		$params['password']=$this->params()->fromPost("password");
		$tbl->usercopyFunc($params);
		exit;
		return true;
	}


	public function userdeleteAction(){
		$tbl=$this->getServiceLocator()->get('CommonTable');
		$params['company_mail']=$this->params()->fromPost("company_mail");
		$params['employee_idx']=$this->params()->fromPost("employee_idx");
		$tbl->userdeleteFunc($params);
		exit;
		return true;
	}


}
