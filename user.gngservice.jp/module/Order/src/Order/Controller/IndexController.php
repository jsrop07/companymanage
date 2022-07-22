<?php
namespace Order\Controller;

use Zend\Mvc\Controller\Plugin\Layout;
use Zend\Mvc\Controller\AbstractActionController;
use Order\Model;
use Zend\Mvc\MvcEvent;
use Zend\View\Model\ViewModel;
use Zend\View\Model\JsonModel;

use Zend\Mail;
use Zend\Mime\Message as MimeMessage;
use Zend\Mime\Part as MimePart;
use Zend\Mail\Transport\Smtp as SmtpTransport;
use Zend\Mail\Transport\SmtpOptions;


use DOMPDFModule\View\Model\PdfModel;


class IndexController extends AbstractActionController
{
	public function loginCheck(){
		if($_SESSION['adminInfo']['user_email']==''){
			$this->redirect()->toUrl("/user/loginstart?rurl=".$_SERVER['REQUEST_URI']);
		}
	}





	public function estimateviewAction(){
		$config=$this->getServiceLocator()->get('config');
		$this->layout()->setVariables(array('config'=>$config));
		$tbl=$this->getServiceLocator()->get('OrderTable');
		$q=$this->params()->fromQuery();
		$p=$this->params()->fromPost();
		$r=$this->params()->fromRoute();
		$vm=new ViewModel();
		$vm->config=$config;
		$sec_key=$r['subaction'];
		$data=$tbl->getEstimateInfo($sec_key);
		$vm->data=$data;
		if($data['idx']=='' || $data['email_signature']!='n' && strtotime($data['email_signature_datetime'])+120<time()){
			header('Content-Type: text/html; charset=utf-8');
			$translate = $this->getServiceLocator()->get('viewhelpermanager')->get('translate');
//			echo "<script type='text/javascript'>alert('正常なリンクではございません。もう一度確認してください。');history.go(-1);</script>";
//			exit;
		}
		if($p['estimate_code']!=''){
			$data=$tbl->getEstimateInfo($sec_key);
			if($data['email_signature']!='n'){
				header('Content-Type: text/html; charset=utf-8');
				$translate = $this->getServiceLocator()->get('viewhelpermanager')->get('translate');
				echo "<script type='text/javascript'>alert('すでに処理された見積です。');history.go(-1);</script>";
				exit;
			}
			if($p['signature']=='text' && $p['signature_text']==''){
				header('Content-Type: text/html; charset=utf-8');
				$translate = $this->getServiceLocator()->get('viewhelpermanager')->get('translate');
				echo "<script type='text/javascript'>alert('仮想印鑑を作る文字を入力してください。');history.go(-1);</script>";
				exit;
			}
			if($p['signature']=='image' && $_FILES['signature_file']==''){
				header('Content-Type: text/html; charset=utf-8');
				$translate = $this->getServiceLocator()->get('viewhelpermanager')->get('translate');
				echo "<script type='text/javascript'>alert('印鑑イメージを選択してください。');history.go(-1);</script>";
				exit;
			}
			$res=$tbl->setEstimateSignature($p);
			if($res){
				header('Content-Type: text/html; charset=utf-8');
				$translate = $this->getServiceLocator()->get('viewhelpermanager')->get('translate');
				echo "<script type='text/javascript'>alert('署名ありがとうございます！');location.href='/order/estimateview/".$sec_key."';</script>";
				exit;
			}

		}
		$vm->setTemplate("order/estimate/pdfview");
		return $vm;

	}




	public function orderviewAction(){
		$config=$this->getServiceLocator()->get('config');
		$this->layout()->setVariables(array('config'=>$config));
		$tbl=$this->getServiceLocator()->get('OrderTable');
		$q=$this->params()->fromQuery();
		$p=$this->params()->fromPost();
		$r=$this->params()->fromRoute();
		$vm=new ViewModel();
		$vm->config=$config;
		$sec_key=$r['subaction'];
		$data=$tbl->getOrderInfo($sec_key);
		$vm->data=$data;
		if($data['idx']=='' || $data['email_signature']!='n' && strtotime($data['email_signature_datetime'])+120<time()){
			header('Content-Type: text/html; charset=utf-8');
			$translate = $this->getServiceLocator()->get('viewhelpermanager')->get('translate');
			echo "<script type='text/javascript'>alert('正常なリンクではございません。もう一度確認してください。');history.go(-1);</script>";
			exit;
		}
		if($p['order_code']!=''){
			$data=$tbl->getOrderInfo($sec_key);
			if($data['email_signature']!='n'){
				header('Content-Type: text/html; charset=utf-8');
				$translate = $this->getServiceLocator()->get('viewhelpermanager')->get('translate');
				echo "<script type='text/javascript'>alert('すでに処理された見積です。');history.go(-1);</script>";
				exit;
			}
			if($p['signature']=='text' && $p['signature_text']==''){
				header('Content-Type: text/html; charset=utf-8');
				$translate = $this->getServiceLocator()->get('viewhelpermanager')->get('translate');
				echo "<script type='text/javascript'>alert('仮想印鑑を作る文字を入力してください。');history.go(-1);</script>";
				exit;
			}
			if($p['signature']=='image' && $_FILES['signature_file']==''){
				header('Content-Type: text/html; charset=utf-8');
				$translate = $this->getServiceLocator()->get('viewhelpermanager')->get('translate');
				echo "<script type='text/javascript'>alert('印鑑イメージを選択してください。');history.go(-1);</script>";
				exit;
			}
			$res=$tbl->setOrderSignature($p);
			if($res){
				header('Content-Type: text/html; charset=utf-8');
				$translate = $this->getServiceLocator()->get('viewhelpermanager')->get('translate');
				echo "<script type='text/javascript'>alert('署名ありがとうございます！');location.href='/order/orderview/".$sec_key."';</script>";
				exit;
			}

		}
		$vm->setTemplate("order/order/pdfview");
		return $vm;

	}



















	public function mailformAction(){
		$this->loginCheck();
		$config=$this->getServiceLocator()->get('config');
		$this->layout()->setVariables(array('config'=>$config));
		$tbl=$this->getServiceLocator()->get('DefaultTable');
		if($this->params()->fromPost("mail_code")!=''){
			if($tbl->setmailForm($this->params()->fromPost())){
				header('Content-Type: text/html; charset=utf-8');
				$translate = $this->getServiceLocator()->get('viewhelpermanager')->get('translate');
				echo "<script type='text/javascript'>alert('保存しました。');location.href='/user/mailform';</script>";
				exit;
			}
		}
		$vModel=new ViewModel();
		$vModel->config=$config;
		$vModel->data=$tbl->getMailFormData();
		return $vModel;

	}



	public function katsukidatesetAction(){
		$this->loginCheck();
		$config=$this->getServiceLocator()->get('config');
		$this->layout()->setVariables(array('config'=>$config));
		$tbl=$this->getServiceLocator()->get('DefaultTable');
		$study_tbl=$this->getServiceLocator()->get('StudyTable');

		$data=$tbl->getKatsukiDateList();
		foreach($data as $d){
//			print_r($d);
//			echo "idx : ".$d['id']." , user_idx : ".$d['user_email']." , settime : ".$d['time_limit_text1'];
//			echo "<br/>";
		}

		exit;
	}



	/* 2017-10-24 - specialRegisterCSV - drapiece */
	public function katsukiregistercsvAction(){
		header('Access-Control-Allow-Origin: *');

		$this->loginCheck();
		$config=$this->getServiceLocator()->get('config');
		$this->layout()->setVariables(array('config'=>$config));
		$tbl=$this->getServiceLocator()->get('DefaultTable');
		$study_tbl=$this->getServiceLocator()->get('StudyTable');
		$vModel=new ViewModel();
		$vModel->config=$config;
		$translate = $this->getServiceLocator()->get('viewhelpermanager')->get('translate');
		$metaInfo=array(
			"title"=>("Smart English"),
			"description"=>$translate(""),
			"keywords"=>("Smart English")
		);
		$vModel->planinfo=$study_tbl->getPlanList();
        $vModel->planinfo->setCurrentPageNumber(0);
        $vModel->planinfo->setItemCountPerPage(9999999);

		$p=$this->params()->fromPost();
		if($_FILES['csvfile']){

			if($_FILES['csvfile']['error']=='0'){
				header('Content-Type: text/html; charset=utf-8');
				$file=file_get_contents($_FILES['csvfile']['tmp_name']);
				$con=mb_detect_encoding($file, "SJIS, JIS, EUC-JP, UTF-8");
				$file=iconv($con,"UTF-8",$file);

				$r=explode("\n",$file);
				$k=0;

				for($i=0;$i<sizeof($r);$i++){
					$c=explode(",",$r[$i]);
					$c[0]=str_replace("\r","",$c[0]);
					if($c[0]!=''){
						if(!strstr($c[0],"電話")){
							$chkTel=$tbl->getUserInfoFromTelOne($c[0]);
							$chkEmail=$tbl->getUserInfoFromEmail($c[1]);
							$status='';
							if($chkTel['idx']!=''){
								$status="exists_tel";
							}
							if($chkEmail['idx']!=''){
								$status="exists_email";
							}
							$n['status']=$status;

							$n['tel']=$c[0];
							$n['time_limit_text1']=(($c[1]=='')?"0":$c[1]);
							$n['time_limit_text2']=(($c[2]=='')?"0":$c[2]);
							$n['time_limit_text3']=(($c[3]=='')?"0":$c[3]);
							$n['time_limit_text4']=(($c[4]=='')?"0":$c[4]);
							$n['time_limit_text5']=(($c[5]=='')?"0":$c[5]);
							$n['time_limit_text6']=(($c[6]=='')?"0":$c[6]);
							$n['time_limit_text7']=(($c[7]=='')?"0":$c[7]);
							$n['time_limit_text8']=(($c[8]=='')?"0":$c[8]);
							$n['time_limit_text9']=(($c[9]=='')?"0":$c[9]);
							$n['time_limit_text10']=(($c[10]=='')?"0":$c[10]);
							$n['time_limit_text11']=(($c[11]=='')?"0":$c[11]);
							$n['time_limit_text12']=(($c[12]=='')?"0":$c[12]);
							$n['time_limit_text13']=(($c[13]=='')?"0":$c[13]);
							$n['time_limit_text14']=(($c[14]=='')?"0":$c[14]);
							$n['time_limit_text15']=(($c[15]=='')?"0":$c[15]);
							$n['course_text1']=$c[16];
							$n['course_text2']=$c[17];
							$n['course_text3']=$c[18];
							$n['course_text4']=$c[19];
							$k++;
							$new[$k]=$n;
						}
					}
				}
				if(sizeof($new)<1){
					header('Content-Type: text/html; charset=utf-8');
					$translate = $this->getServiceLocator()->get('viewhelpermanager')->get('translate');
					echo "<script type='text/javascript'>alert('正常的なCSVファイルをアップロードしてください。');history.go(-1);</script>";
					exit;
				}
			}else{
				header('Content-Type: text/html; charset=utf-8');
				$translate = $this->getServiceLocator()->get('viewhelpermanager')->get('translate');
				echo "<script type='text/javascript'>alert('ファイルを選択してください。');history.go(-1);</script>";
				exit;
			}

			$vModel->csvlist=$new;
			$vModel->setTemplate("user/index/add_katsuki_register_csv.phtml");

		}

		if($p['act']=='csv'){
			/* 2017-07-25 - save Special Start Date - drapiece */
			for($i=0;$i<sizeof($p['tel']);$i++){
			    $chk=$tbl->getUserInfoFromTelOne($p['tel'][$i]);
			    if($chk['idx']!=''){
			        $insert=false;
			        foreach($p['register'] as $reg){
			            if($reg==$p['tel'][$i]){
			                $insert=true;
			            }
			        }
			        if($insert==true){
			        	$tbl->krappdatainserter($chk['idx']);
			        }
			    }
			}
			/* end 2017-07-25 - save Special Start Date - drapiece */



			$result=$tbl->addKatsukiCSV($p);
			$r=$result['cnt'];
			header('Content-Type: text/html; charset=utf-8');
			$translate = $this->getServiceLocator()->get('viewhelpermanager')->get('translate');
			echo "<script type='text/javascript'>alert('".$r."人の情報を登録しました。');location.href='/user/list';</script>";
			exit;


		}
		if($p['act']=='oneregister'){
			$r=$tbl->addMember($p);
			if($r['status']=='OK'){
				header('Content-Type: text/html; charset=utf-8');
				$translate = $this->getServiceLocator()->get('viewhelpermanager')->get('translate');
				echo "<script type='text/javascript'>alert('登録しました。');location.href='/user/info?idx=".$r['idx']."';</script>";
				exit;
			}else{
				switch($r['status']){
					case "aleady":
						header('Content-Type: text/html; charset=utf-8');
						$translate = $this->getServiceLocator()->get('viewhelpermanager')->get('translate');
						echo "<script type='text/javascript'>alert('すでに登録されました。');history.go(-1);</script>";
						break;
					case "error":
						header('Content-Type: text/html; charset=utf-8');
						$translate = $this->getServiceLocator()->get('viewhelpermanager')->get('translate');
						echo "<script type='text/javascript'>alert('エラーが発生しました。');history.go(-1);</script>";
						break;
				}
			}
		}

		return $vModel;
	}




	/* 2017-01-10 - specialRegisterCSV - drapiece */
	public function specialregistercsvAction(){
		$this->loginCheck();
		$config=$this->getServiceLocator()->get('config');
		$this->layout()->setVariables(array('config'=>$config));
		$tbl=$this->getServiceLocator()->get('DefaultTable');
		$study_tbl=$this->getServiceLocator()->get('StudyTable');
		$vModel=new ViewModel();
		$vModel->config=$config;
		$translate = $this->getServiceLocator()->get('viewhelpermanager')->get('translate');
		$metaInfo=array(
			"title"=>("Smart English"),
			"description"=>$translate(""),
			"keywords"=>("Smart English")
		);
		$vModel->planinfo=$study_tbl->getPlanList();
		$p=$this->params()->fromPost();
		if($_FILES['csvfile']){

			if($_FILES['csvfile']['error']=='0'){
				header('Content-Type: text/html; charset=utf-8');
				$file=file_get_contents($_FILES['csvfile']['tmp_name']);
				$con=mb_detect_encoding($file, "SJIS, JIS, EUC-JP, UTF-8");
				$file=iconv($con,"UTF-8",$file);

				$r=explode("\n",$file);
				$k=0;

				for($i=0;$i<sizeof($r);$i++){
					$c=explode(",",$r[$i]);
					$c[0]=str_replace("\r","",$c[0]);
					if($c[0]!=''){
						if(!strstr($c[0],"電話")){
							$chkTel=$tbl->getUserInfoFromTelOne($c[0]);
							$chkEmail=$tbl->getUserInfoFromEmail($c[1]);
							$status='';
							if($chkTel['idx']!=''){
								$status="exists_tel";
							}
							if($chkEmail['idx']!=''){
								$status="exists_email";
							}
							$n['status']=$status;

							$n['tel']=$c[0];
							$n['startdate']=$c[1];
							$n['enddate']=$c[2];
							$n['class']=$c[3];
							$n['plan1']=$c[4];
							$n['plan2']=$c[5];
							$n['course1']=$c[6];
							$n['course2']=$c[7];
							$n['course3']=$c[8];
							$n['course4']=$c[9];
							$n['app1']=$c[10];
							$n['app2']=$c[11];
							$n['app3']=$c[12];
							$n['app4']=$c[13];
							$n['app5']=$c[14];
							$k++;
							$new[$k]=$n;
						}
					}
				}
				if(sizeof($new)<1){
					header('Content-Type: text/html; charset=utf-8');
					$translate = $this->getServiceLocator()->get('viewhelpermanager')->get('translate');
					echo "<script type='text/javascript'>alert('正常的なCSVファイルをアップロードしてください。');history.go(-1);</script>";
					exit;
				}
			}else{
				header('Content-Type: text/html; charset=utf-8');
				$translate = $this->getServiceLocator()->get('viewhelpermanager')->get('translate');
				echo "<script type='text/javascript'>alert('ファイルを選択してください。');history.go(-1);</script>";
				exit;
			}

			$vModel->csvlist=$new;
			$vModel->setTemplate("user/index/add_special_register_csv.phtml");

		}

		if($p['act']=='csv'){
			set_time_limit(0);

			/* 2017-07-25 - save Special Start Date - drapiece */
			for($i=0;$i<sizeof($p['tel']);$i++){
			    $chk=$tbl->getUserInfoFromTelOne($p['tel'][$i]);
			    if($chk['idx']!=''){
			        $insert=false;
			        foreach($p['register'] as $reg){
			            if($reg==$p['tel'][$i]){
			                $insert=true;
			            }
			        }
			        if($insert==true){
			            unset($pl); unset($co); unset($ap);
			            $pl[]=($p['plan1'][$i]!='')?$p['plan1'][$i]:null;
			            $pl[]=($p['plan2'][$i]!='')?$p['plan2'][$i]:null;
			            $pl = array_filter(array_map('trim',$pl));
			            $co[]=($p['course1'][$i]!='')?$p['course1'][$i]:null;
			            $co[]=($p['course2'][$i]!='')?$p['course2'][$i]:null;
			            $co[]=($p['course3'][$i]!='')?$p['course3'][$i]:null;
			            $co[]=($p['course4'][$i]!='')?$p['course4'][$i]:null;
			            $co = array_filter(array_map('trim',$co));

			            foreach($pl as $ppl){
			            	$rets['user_idx']=$chk['idx'];
							$rets['vals']=$ppl;
							$rets['class']=$p['class'][$i]; // 1 , 0
							$rets['special_type']="plan"; // plan , course
							$rets['lecture_start']=$p['lecture_start']; // original_start , today_start
							$this->addSpecialStartdate($rets);
			            }
			            foreach($co as $col){
			            	$rets['user_idx']=$chk['idx'];
							$rets['vals']=$col;
							$rets['class']=$p['class'][$i]; // 1 , 0
							$rets['special_type']="course"; // plan , course
							$rets['lecture_start']=$p['lecture_start']; // original_start , today_start
							$this->addSpecialStartdate($rets);
			            }
			        }
			    }
			}
			/* end 2017-07-25 - save Special Start Date - drapiece */




			$result=$tbl->addSpecialStudyCSV($p);
			$r=$result['cnt'];
			header('Content-Type: text/html; charset=utf-8');
			$translate = $this->getServiceLocator()->get('viewhelpermanager')->get('translate');
			echo "<script type='text/javascript'>alert('".$r."人の情報を登録しました。');location.href='/user/list';</script>";
			exit;


		}
		if($p['act']=='oneregister'){
			$r=$tbl->addMember($p);
			if($r['status']=='OK'){
				header('Content-Type: text/html; charset=utf-8');
				$translate = $this->getServiceLocator()->get('viewhelpermanager')->get('translate');
				echo "<script type='text/javascript'>alert('登録しました。');location.href='/user/info?idx=".$r['idx']."';</script>";
				exit;
			}else{
				switch($r['status']){
					case "aleady":
						header('Content-Type: text/html; charset=utf-8');
						$translate = $this->getServiceLocator()->get('viewhelpermanager')->get('translate');
						echo "<script type='text/javascript'>alert('すでに登録されました。');history.go(-1);</script>";
						break;
					case "error":
						header('Content-Type: text/html; charset=utf-8');
						$translate = $this->getServiceLocator()->get('viewhelpermanager')->get('translate');
						echo "<script type='text/javascript'>alert('エラーが発生しました。');history.go(-1);</script>";
						break;
				}
			}
		}

		return $vModel;
	}


	/* 2016-10-18 - PDF download - drapiece */
	public function completeAction(){
		set_time_limit(0);
		ini_set('max_execution_time', 1000000);
		$pdf = new PdfModel();

		$this->layout("layout/none_layout");
		$pdf->setTemplate("user/index/complete.phtml");

		$pdf->setOption('filename', 'certificate.pdf');
		$pdf->setOption('paperSize', 'a4');
		$pdf->setOption('paperOrientation', 'landscape');
		$tbl=$this->getServiceLocator()->get('DefaultTable');

		$q=$this->params()->fromQuery();
		$datas=$tbl->getUsersStatus($q);
		foreach($datas as $da){
			$das[]=$da;
		}
		foreach($das as $da){
			$r=array(
				'name'=>$da['name'],
				'class'=>$da['plan_code'],
				'course'=>$da['course_code'],
				'date'=>date("F d, Y "),
			);
			$datae[]=$r;
		}
		$pdf->setVariables(array(
			'var' => $datae,
		));
		return $pdf;
	}

	/* 2016-10-18 - PDF download preview - drapiece */
	public function completeformAction(){
		$vModel=new ViewModel();
		$this->layout("layout/none_layout");
		$vModel->setTemplate("user/index/complete.phtml");
         $vModel->setVariables(array(
             'var' => array(
             	'name'=>'Lim Hyeon-Seok',
             	'class'=>'1680',
             	'course'=>'FA',
             	'date'=>'Sep 17, 2016',
             ),
         ));
		return $vModel;
	}




	public function indexAction(){
		$config=$this->getServiceLocator()->get('config');
		$this->layout()->setVariables(array('config'=>$config));
		$tbl=$this->getServiceLocator()->get('DefaultTable');
		$vModel=new ViewModel();
		$translate = $this->getServiceLocator()->get('viewhelpermanager')->get('translate');
		$metaInfo=array(
			"title"=>("Smart English"),
			"description"=>$translate(""),
			"keywords"=>("Smart English")
		);
		$this->layout()->setVariables($metaInfo);
		return $vModel;
	}

	public function sessionAction(){
		$config=$this->getServiceLocator()->get('config');
		$this->layout()->setVariables(array('config'=>$config));
		$tbl=$this->getServiceLocator()->get('DefaultTable');
		$vModel=new ViewModel();
		$translate = $this->getServiceLocator()->get('viewhelpermanager')->get('translate');
		$metaInfo=array(
			"title"=>("Smart English"),
			"description"=>$translate(""),
			"keywords"=>("Smart English")
		);
		$g=$this->params()->fromQuery();
		$vModel->search=$g;
		$list=$tbl->getSessionList($g);
        $list->setCurrentPageNumber((int) $this->params()->fromQuery('page', 1));
        $list->setItemCountPerPage(15);
        $vModel->data=$list;

		$this->layout()->setVariables($metaInfo);
		return $vModel;
	}

	public function addmemberAction(){
		$this->loginCheck();
		$config=$this->getServiceLocator()->get('config');
		$this->layout()->setVariables(array('config'=>$config));
		$tbl=$this->getServiceLocator()->get('DefaultTable');
		$study_tbl=$this->getServiceLocator()->get('StudyTable');
		$vModel=new ViewModel();
		$vModel->config=$config;
		$translate = $this->getServiceLocator()->get('viewhelpermanager')->get('translate');
		$metaInfo=array(
			"title"=>("Smart English"),
			"description"=>$translate(""),
			"keywords"=>("Smart English")
		);
		$vModel->planinfo=$study_tbl->getPlanList();
		$p=$this->params()->fromPost();
		if($_FILES['csvfile']){

			if($_FILES['csvfile']['error']=='0'){
				header('Content-Type: text/html; charset=utf-8');
				$file=file_get_contents($_FILES['csvfile']['tmp_name']);
				$con=mb_detect_encoding($file, "SJIS, JIS, EUC-JP, UTF-8");
				$file=iconv($con,"UTF-8",$file);

				$r=explode("\n",$file);
				$k=0;

				for($i=0;$i<sizeof($r);$i++){
					$c=explode(",",$r[$i]);
					$c[0]=str_replace("\r","",$c[0]);
					if($c[0]!=''){
						if(!strstr($c[0],"電話")){
							$chkTel=$tbl->getUserInfoFromTelOne($c[0]);
							$chkEmail=$tbl->getUserInfoFromEmail($c[1]);
							$status='';
							if($chkTel['idx']!=''){
								$status="exists_tel";
							}
							if($chkEmail['idx']!=''){
								$status="exists_email";
							}
							$n['status']=$status;

							$n['tel']=$c[0];
							$n['email']=$c[1];
							$n['password']=$c[2];
							$n['nickname']=$c[3];
							$n['request_plan']=$c[4];
							$n['user_class']=$c[5];
							$n['sex']=$c[6];
							$n['birth']=$c[7];
							$n['fname_kanji']=$c[8];
							$n['lname_kanji']=$c[9];
							$n['fname_kana']=$c[10];
							$n['lname_kana']=$c[11];
							$n['fname_ascii']=$c[12];
							$n['lname_ascii']=$c[13];
							$n['job']=$c[14];
							$n['zipcode']=$c[15];
							$n['address1']=$c[16];
							$n['address2']=$c[17];
							$k++;
							$new[$k]=$n;
						}
					}
				}
				if(sizeof($new)<1){
					header('Content-Type: text/html; charset=utf-8');
					$translate = $this->getServiceLocator()->get('viewhelpermanager')->get('translate');
					echo "<script type='text/javascript'>alert('正常的なCSVファイルをアップロードしてください。');history.go(-1);</script>";
					exit;
				}
			}else{
				header('Content-Type: text/html; charset=utf-8');
				$translate = $this->getServiceLocator()->get('viewhelpermanager')->get('translate');
				echo "<script type='text/javascript'>alert('ファイルを選択してください。');history.go(-1);</script>";
				exit;
			}

			$vModel->csvlist=$new;
			$vModel->setTemplate("user/index/addmember_csv.phtml");

		}

		/* 20190327 追加　OP専用CSVファイルを分析して登録 */
		if($_FILES['opcsvfile']){

			if($_FILES['opcsvfile']['error']=='0'){
				header('Content-Type: text/html; charset=utf-8');
				$file=file_get_contents($_FILES['opcsvfile']['tmp_name']);
				$con=mb_detect_encoding($file, "SJIS-win, SJIS, JIS, EUC-JP, UTF-8");
				$file=mb_convert_encoding($file, 'UTF-8',$con);

				$r=explode("\r",$file);
				$k=0;

				/* CSV 分析 */
				$c=explode(",",$r[0]);
				$i=0;
				foreach($c as $cn){
					$acn[]=str_replace('"',"",$cn);
					$i++;
				}
//echo "<pre>";
//print_r($acn);
				$ret['tel']=array_search('電話番号',$acn);
				$ret['email']=array_search('メールアドレス',$acn);
				$ret['fname_kanji']=array_search('姓',$acn);
				$ret['lname_kanji']=array_search('名',$acn);
				$ret['zipcode']=array_search('郵便番号',$acn);
				$ret['address1_1']=array_search('都道府県',$acn);
				$ret['address1_2']=array_search('住所',$acn);
				$ret['address2']=array_search('建物名',$acn);
				$ret['memo']=array_search('メモ',$acn);
				$ret['result']=array_search('決済結果',$acn);
				$ret['op_code']=array_search('商品コード',$acn);
//print_r($ret);
//echo "</pre>";
//exit;
				$planlis=$tbl->getNowPlanList();
				foreach($planlis as $pli){
					$planlist[]=$pli;
				}

				for($i=0;$i<sizeof($r);$i++){
					$exp=explode("0円",$r[$i]);
					$expo='';
					for($expi=0;$expi<sizeof($exp);$expi++){
						$exx=explode('"',$exp[$expi]);
						$exx[sizeof($exx)-1]=str_replace(",","",$exx[sizeof($exx)-1]);
						$exxo='';
						for($exxi=0;$exxi<sizeof($exx);$exxi++){
							$exxo.=$exx[$exxi].'"';
						}
						$exp[$expi]=$exxo;

						$expo.=$exp[$expi]."0円";
						$expo=str_replace('"0円',"0円",$expo);
						$expo=str_replace("\n","",$expo);
					}
					$r[$i]=$expo;
					if(mb_substr($r[$i],-2,2,'UTF-8')=='0円'){
						$r[$i]=mb_substr($r[$i],0,-2,'UTF-8');
					}
					$c=explode(",",$r[$i]);
//print_r($c);
					$c[0]=str_replace("\r","",$c[0]);
					for($ix=0;$ix<sizeof($c);$ix++){
						if(substr($c[$ix],0,1)=='"'){
							$c[$ix]=substr($c[$ix],1,999);
						}
						if(substr($c[$ix],-1,1)=='"'){
							$c[$ix]=substr($c[$ix],0,strlen($c[$ix])-1);
						}
					}
					if($c[4]!=''){
						if($c[$ret['result']]=='OK'){
							if(!strstr($c[0],"メモ")){
								$chkTel=$tbl->getUserInfoFromTelOne($c[0]);
								$chkEmail=$tbl->getUserInfoFromEmail($c[1]);
								$status='';
								if($chkTel['idx']!=''){
									$status="exists_tel";
								}
								if($chkEmail['idx']!=''){
									$status="exists_email";
								}
								$n['status']=$status;

								$n['tel']=$c[$ret['tel']];
								$n['email']=$c[$ret['email']];
								$pw=explode("@",$n['email']);
								if($pw[0]==''){
									$pw[0]=$n['tel'];
								}
								$n['password']=$pw[0];
								$n['nickname']="ユーザー";

								unset($opchk);
								$opchk['plan_code']=null;
								foreach($planlist as $pli){
									$planexp=explode(",",$pli['op_code']);
									foreach($planexp as $pe){
										if($c[$ret['op_code']]==$pe){
											$opchk['plan_code']=$pli['plan_code'];
										}
									}
								}
								
								$n['request_plan']=$opchk['plan_code'];
								$n['user_class']='';
								$n['sex']='';
								$n['birth']='';
								$n['fname_kanji']=$c[$ret['fname_kanji']];
								$n['lname_kanji']=$c[$ret['lname_kanji']];
								$n['fname_kana']='';
								$n['lname_kana']='';
								$n['fname_ascii']='';
								$n['lname_ascii']='';
								$n['job']='';
								$n['zipcode']=$c[$ret['zipcode']];
								$n['address1']=$c[$ret['address1_1']]."".$c[$ret['address1_2']];
								$n['address2']=$c[$ret['address2']];
								$k++;
								$new[$k]=$n;
							}
						}
					}
				}
				if(sizeof($new)<1){
					header('Content-Type: text/html; charset=utf-8');
					$translate = $this->getServiceLocator()->get('viewhelpermanager')->get('translate');
					echo "<script type='text/javascript'>alert('正常的なCSVファイルをアップロードしてください。');history.go(-1);</script>";
					exit;
				}
			}else{
				header('Content-Type: text/html; charset=utf-8');
				$translate = $this->getServiceLocator()->get('viewhelpermanager')->get('translate');
				echo "<script type='text/javascript'>alert('ファイルを選択してください。');history.go(-1);</script>";
				exit;
			}
//echo "</pre>";
//exit;
			$vModel->csvlist=$new;
			$vModel->setTemplate("user/index/addmember_opcsv.phtml");

		}



		if($p['act']=='csv'){
			set_time_limit(0);
			$result=$tbl->addMemberCSV($p);

			/* 2017-07-25 - save Special Start Date - drapiece */
			foreach($result['writers'] as $rere){
				if($rere['plan']!=''){
	            	$rets['user_idx']=$rere['idx'];
					$rets['vals']=$rere['plan'];
					if($rere['class']==2){ $rere['class']='0'; }
					$rets['class']=$rere['class']; // 1 , 0
					$rets['special_type']="plan"; // plan , course
					$rets['lecture_start']=$p['lecture_start']; // original_start , today_start
					$this->addSpecialStartdate($rets);
				}
            }
			/* end 2017-07-25 - save Special Start Date - drapiece */

			$r=$result['cnt'];
			if($p['sendmail']=='normal'){
				$mail_code='register_ok';
			}else if($p['sendmail']=='family'){
				$mail_code='register_family';
			}
			if($p['sendmail']=='normal' || $p['sendmail']=='family'){
				$mailform=$tbl->getMailForm($mail_code);
				foreach($result['writers'] as $r2){
					$mail_title=$translate($mailform['title']);
					$params=array(
						'mail_code'=>$mail_code,
						'email'=>$r2['email'],
						'title'=>$mail_title,
						'fromemail'=>$mailform['sendermail'],
						'fromname'=>$mailform['sendername'],
						'userinfo'=>$r2,
					);
					$params['USER_ID']=$r2['tel'];
					$params['USER_NAME']=$r2['fname_kanji']." ".$r2['lname_kanji'];
					$params['PASSWORD']=$r2['password'];
					$params['skin_template']=$mailform['contents'];

					$Result=$this->sendEmailTEXT($params);

				}
			}
			header('Content-Type: text/html; charset=utf-8');
			$translate = $this->getServiceLocator()->get('viewhelpermanager')->get('translate');
			echo "<script type='text/javascript'>alert('".$r."人の情報を登録しました。');location.href='/user/list';</script>";
			exit;


		}
		if($p['act']=='oneregister'){
			$r=$tbl->addmember($p);

			if($r['status']=='OK'){
				/* 2017-07-25 - save Special Start Date - drapiece */
	            if($p['lecture_start']=='original_start' || $p['lecture_start']=='today_start'){
					$rets['user_idx']=$r['idx'];
					$rets['vals']=$p['plan'];
					$rets['class']=$p['class'][$i]; // 1 , 0
					$rets['special_type']="plan"; // plan , course
					$rets['lecture_start']=$p['lecture_start']; // original_start , today_start
					$this->addSpecialStartdate($rets);
	            }
				/* end 2017-07-25 - save Special Start Date - drapiece */

				header('Content-Type: text/html; charset=utf-8');
				$translate = $this->getServiceLocator()->get('viewhelpermanager')->get('translate');
				echo "<script type='text/javascript'>alert('登録しました。');location.href='/user/info?idx=".$r['idx']."';</script>";
				exit;
			}else{
				switch($r['status']){
					case "aleady":
						/* 2017-07-25 - save Special Start Date - drapiece */
						if($p['lecture_start']=='original_start' || $p['lecture_start']=='today_start'){
							$rets['user_idx']=$r['idx'];
							$rets['vals']=$p['plan'];
							$rets['class']=$p['class'][$i]; // 1 , 0
							$rets['special_type']="plan"; // plan , course
							$rets['lecture_start']=$p['lecture_start']; // original_start , today_start
							$this->addSpecialStartdate($rets);
						}
						/* end 2017-07-25 - save Special Start Date - drapiece */

						header('Content-Type: text/html; charset=utf-8');
						$translate = $this->getServiceLocator()->get('viewhelpermanager')->get('translate');
						echo "<script type='text/javascript'>alert('すでに登録されました。');history.go(-1);</script>";
						break;
					case "error":
						header('Content-Type: text/html; charset=utf-8');
						$translate = $this->getServiceLocator()->get('viewhelpermanager')->get('translate');
						echo "<script type='text/javascript'>alert('エラーが発生しました。');history.go(-1);</script>";
						break;
				}
			}
		}

		return $vModel;
	}



	public function sendmailAction(){
		$config=$this->getServiceLocator()->get('config');
		$this->layout()->setVariables(array('config'=>$config));
		$tbl=$this->getServiceLocator()->get('DefaultTable');
		$p=$this->params()->fromPost();

		$mailform=$tbl->getMailForm($p['mail_code']);
		$mail_title=$mailform['title'];

		$userinfo=$tbl->getUserInfoFromTelOne($p['USER_ID']);

		$params=array(
			'mail_code'=>$p['mail_code'],
			'email'=>$userinfo['email'],
			'title'=>$mail_title,
			'fromemail'=>$mailform['sendermail'],
			'fromname'=>$mailform['sendername'],
			'userinfo'=>$userinfo,
		);
		$params['USER_ID']=$p['USER_ID'];
		$params['USER_NAME']=$p['USER_NAME'];
		$params['PASSWORD']=$p['PASSWORD'];
		$params['password']=$p['PASSWORD'];
		$params['skin_template']=$mailform['contents'];

		$Result=$this->sendEmailTEXT($params);

		header('Content-Type: text/html; charset=utf-8');
		$translate = $this->getServiceLocator()->get('viewhelpermanager')->get('translate');
		echo "<script type='text/javascript'>alert('メールを送信しました。');location.href='/user/info?idx=".$userinfo['idx']."';</script>";
		exit;

	}



	public function listAction(){
		$this->loginCheck();
		$config=$this->getServiceLocator()->get('config');
		$this->layout()->setVariables(array('config'=>$config));
		$tbl=$this->getServiceLocator()->get('DefaultTable');
		$study_tbl=$this->getServiceLocator()->get('StudyTable');
		$vModel=new ViewModel();
		$translate = $this->getServiceLocator()->get('viewhelpermanager')->get('translate');
		$metaInfo=array(
			"title"=>("Smart English"),
			"description"=>$translate(""),
			"keywords"=>("Smart English")
		);
		$g=$this->params()->fromQuery();
		$vModel->search=$g;
		$page=(int) $this->params()->fromQuery('page', 1);

		if($g['limits']==''){
			$g['limits']=15;
		}
		$PPN=$g['limits'];
        $g['invite_user']=str_replace("http://","",str_replace("https://","",str_replace("kr21.jp/","",str_replace("www.","",$g['invite_user']))));

		$list=$tbl->getUserList($g);
        $list->setCurrentPageNumber($page);
        $list->setItemCountPerPage($PPN);
        $vModel->pageInfo = $list->getPages();

        $vModel->plan=$g['plan'];

        $vModel->plan_list=$study_tbl->getPlanList();



        $vModel->invite_user=$g['invite_user'];
        $vModel->invite_type=$g['invite_type'];

        $vModel->fuvisible=$g['fuvisible'];
        $vModel->limits=$g['limits'];
        $vModel->uriage_date=$g['uriage_date'];

        $vModel->data=$list;
        $vModel->page=$page;
        $vModel->PagePerNum=$PPN;

		$this->layout()->setVariables($metaInfo);
		return $vModel;
	}

	public function csvdownloadAction(){
		$this->loginCheck();
		$config=$this->getServiceLocator()->get('config');
		$this->layout()->setVariables(array('config'=>$config));
		$tbl=$this->getServiceLocator()->get('DefaultTable');

		$g=$this->params()->fromQuery();
		$page=(int) $this->params()->fromQuery('page', 1);

		if($g['limits']==''){
			$g['limits']=15;
		}
		$PPN=$g['limits'];
        $g['invite_user']=str_replace("http://","",str_replace("https://","",str_replace("kr21.jp/","",str_replace("www.","",$g['invite_user']))));

		$list=$tbl->getUserList($g);
        $list->setCurrentPageNumber(0);
        $list->setItemCountPerPage(9999999);

		mb_http_output("SJIS");
		header('Content-Type: text/html; charset=SJIS');
		header("Content-Type: application/octet-stream");
		header("Pragma: no-cache");
		header("Expires: 0");
		if($g['start_date']!='' && $g['end_date']!=''){
			$dates=$g['start_date']."-".$g['end_date'];
		}else{
			$dates="全体";
		}
		header("Content-Disposition: attachment; filename=入金申請-".$dates.".csv");
		$data.= "電話番号(生徒ID),";
		$data.= "メールアドレス,";
		$data.= "パスワード,";
		$data.= "ニックネーム,";
		$data.= "プラン,";
		$data.= "クラス,";
		$data.= "性別,";
		$data.= "お誕生日,";
		$data.= "漢字姓,";
		$data.= "漢字名,";
		$data.= "カナ姓,";
		$data.= "カナ名,";
		$data.= "英語姓,";
		$data.= "英語名,";
		$data.= "職業,";
		$data.= "最後のログイン日,";
		$data.= "\n";


		foreach($list as $k){
			$k= (array) $k;
			$data.= '"'.$k['tel'].'",';
			$data.= '"'.$k['email'].'",';
			$data.= '"",';
			$data.= '"'.$k['nickname'].'",';
			$data.= '"'.$k['plan_name'].'",';


			if($k['user_class']=='1'){ $k['user_class']='ライブ'; }
			if($k['user_class']=='2'){ $k['user_class']='ウェブ'; }
			$data.= '"'.$k['user_class'].'",';

			if($k['sex']=='f'){ $k['sex']='女性'; }
			if($k['sex']=='m'){ $k['sex']='男性'; }
			$data.= '"'.$k['sex'].'",';
			$data.= '"'.$k['birth'].'",';

			$data.= '"'.$k['fname_kanji'].'",';
			$data.= '"'.$k['lname_kanji'].'",';
			$data.= '"'.$k['fname_kana'].'",';
			$data.= '"'.$k['lname_kana'].'",';
			$data.= '"'.$k['fname_ascii'].'",';
			$data.= '"'.$k['lname_ascii'].'",';

			$data.= '"'.$k['job'].'",';
			$data.= '"'.$k['ldate'].'",';

			$data.= "\n";
		}
		echo mb_convert_encoding($data, "SJIS");
		exit;




		$this->layout()->setVariables($metaInfo);
		return $vModel;
	}

	public function infoAction(){
		$this->loginCheck();
		$config=$this->getServiceLocator()->get('config');
		$this->layout()->setVariables(array('config'=>$config));
		$tbl=$this->getServiceLocator()->get('DefaultTable');
		$vModel=new ViewModel();
		$translate = $this->getServiceLocator()->get('viewhelpermanager')->get('translate');
		$metaInfo=array(
			"title"=>("Smart English"),
			"description"=>$translate(""),
			"keywords"=>("Smart English")
		);
		$g=$this->params()->fromQuery();
		$vModel->search=$g;
		$vModel->config=$config;
		$data=$tbl->getUserInfo($g);
		$vModel->userinfo=$data;

		if($vModel->userinfo['upper_user_idx']!=''){
			$vModel->familyinfo=$tbl->getFamilyInfo($vModel->userinfo['upper_user_idx']);
		}

		$paydata=$tbl->getUserPayInfo($g);
		$vModel->payinfo=$paydata;

		$autopaydata=$tbl->getUserAutoPayInfo($g);
		$vModel->autopayinfo=$autopaydata;


		$vModel->pay_item=$tbl->getPayitemInfo();

		$page=(int) $this->params()->fromQuery('page', 1);
		$PPN=10;
		$commdata=$tbl->getWrittenCommunityList($g);
		$commdata->setCurrentPageNumber($page);
		$commdata->setItemCountPerPage($PPN);

		$vModel->commdatapageInfo = $commdata->getPages();
		$vModel->commdata=$commdata;

		$chk_sended=$tbl->getSigninKey($data['email']);
		$vModel->imsi=$chk_sended;

		$vModel->d_url=$tbl->getDURLInfo($data);

		if($vModel->userinfo['inviter_user_idx']!=''){
			$vModel->durluserinfo=$tbl->getFamilyInfo($vModel->userinfo['inviter_user_idx']);
		}

		$vModel->appinfo=$tbl->getAppUserInfo($data);
		$vModel->testinfo=$tbl->getTestUserInfo($data);
		$vModel->testlist=$tbl->getTestList($data);

		$vModel->qnainfo=$tbl->getQnaUserInfo($data);
		$vModel->mailog=$tbl->getUserMailLog($data);

		$vModel->mailform=$tbl->getMailFormData();

		$vModel->planlog=$tbl->getUserPlanLog($data);

		$vModel->user_plan=$tbl->getUserDefaultPlan($data['idx']);
		$vModel->family_plan=$tbl->getUserFamilyPlan($data['idx']);

		$vModel->special_plan=$tbl->getNowPlanList();
		$vModel->special_course=$tbl->getNowCourseList();
		$vModel->special_app=$tbl->getNowAppList();

		$vModel->familylist=$tbl->getUserFamilyInfo($data);

		$this->layout()->setVariables($metaInfo);
		return $vModel;
	}


	public function editAction(){
		$config=$this->getServiceLocator()->get('config');
		$this->layout()->setVariables(array('config'=>$config));
		$tbl=$this->getServiceLocator()->get('DefaultTable');
		$vModel=new ViewModel();
		$translate = $this->getServiceLocator()->get('viewhelpermanager')->get('translate');
		$metaInfo=array(
			"title"=>("Smart English"),
			"description"=>$translate(""),
			"keywords"=>("Smart English")
		);
		$g=$this->params()->fromQuery();
		$p=$this->params()->fromPost();
		$vModel->search=$g;
		$vModel->config=$config;

		if($p['idx']!='' && $p['email']!=''){
			$tbl->editUserInfo($p);
			header('Content-Type: text/html; charset=utf-8');
			$translate = $this->getServiceLocator()->get('viewhelpermanager')->get('translate');
			echo "<script type='text/javascript'>alert('修正しました。');location.href='/user/info?idx=".$g['idx']."';</script>";
			exit;
		}

        $vModel->userinfo=$tbl->getUserInfo($g);
		$this->layout()->setVariables($metaInfo);
		return $vModel;
	}


	public function editidAction(){
		$config=$this->getServiceLocator()->get('config');
		$this->layout()->setVariables(array('config'=>$config));
		$tbl=$this->getServiceLocator()->get('DefaultTable');
		$vModel=new ViewModel();
		$translate = $this->getServiceLocator()->get('viewhelpermanager')->get('translate');
		$metaInfo=array(
			"title"=>("Smart English"),
			"description"=>$translate(""),
			"keywords"=>("Smart English")
		);
		$g=$this->params()->fromQuery();
		$p=$this->params()->fromPost();
		$vModel->search=$g;
		$vModel->config=$config;

		if($p['idx']!='' && $p['tel']!=''){
			$return=$tbl->editUserID($p);
			if($return=='OK'){
				header('Content-Type: text/html; charset=utf-8');
				$translate = $this->getServiceLocator()->get('viewhelpermanager')->get('translate');
				echo "<script type='text/javascript'>alert('変更しました。');location.href='/user/info?idx=".$g['idx']."';</script>";
				exit;
			}else{
				header('Content-Type: text/html; charset=utf-8');
				$translate = $this->getServiceLocator()->get('viewhelpermanager')->get('translate');
				echo "<script type='text/javascript'>alert('すでに登録された受講生番号です。');history.go(-1);</script>";
				exit;
			}
		}

        $vModel->userinfo=$tbl->getUserInfo($g);
		$this->layout()->setVariables($metaInfo);
		return $vModel;
	}



	public function withdrawselectAction(){
		$config=$this->getServiceLocator()->get('config');
		$this->layout()->setVariables(array('config'=>$config));
		$tbl=$this->getServiceLocator()->get('DefaultTable');
		$vModel=new ViewModel();
		$translate = $this->getServiceLocator()->get('viewhelpermanager')->get('translate');
		$metaInfo=array(
			"title"=>("Smart English"),
			"description"=>$translate(""),
			"keywords"=>("Smart English")
		);
		$g=$this->params()->fromQuery();
		$p=$this->params()->fromPost();
		$vModel->search=$g;
		$vModel->config=$config;

		if($p['idx']!='' && $p['tel']!=''){
			$return=$tbl->withdrawID($p);
			if($return=='OK'){
				header('Content-Type: text/html; charset=utf-8');
				$translate = $this->getServiceLocator()->get('viewhelpermanager')->get('translate');
				echo "<script type='text/javascript'>alert('変更しました。');location.href='/user/info?idx=".$g['idx']."';</script>";
				exit;
			}else{
				header('Content-Type: text/html; charset=utf-8');
				$translate = $this->getServiceLocator()->get('viewhelpermanager')->get('translate');
				echo "<script type='text/javascript'>alert('すでに登録された受講生番号です。');history.go(-1);</script>";
				exit;
			}
		}

        $vModel->userinfo=$tbl->getUserInfo($g);
		$this->layout()->setVariables($metaInfo);
		return $vModel;
	}




	public function urlcreateAction(){
		$tbl=$this->getServiceLocator()->get('DefaultTable');
		if($this->params()->fromQuery("idx")!=''){
			$g=$this->params()->fromQuery();
			$ret=$tbl->getUserInfo($g);
			if($ret['idx']!=''){
				if($ret['d_url']==''){
					$tbl->makeDURL($ret);
				}
			}
		}
		header('Content-Type: text/html; charset=utf-8');
		$translate = $this->getServiceLocator()->get('viewhelpermanager')->get('translate');
		echo "<script type='text/javascript'>alert('URLを発行しました。');location.href='/user/info?idx=".$ret['idx']."';</script>";
		exit;
	}

	public function passwordresetAction(){
		$config=$this->getServiceLocator()->get('config');
		$this->layout()->setVariables(array('config'=>$config));
		$tbl=$this->getServiceLocator()->get('DefaultTable');
		$vModel=new ViewModel();
		$translate = $this->getServiceLocator()->get('viewhelpermanager')->get('translate');
		$metaInfo=array(
			"title"=>("Smart English"),
			"description"=>$translate(""),
			"keywords"=>("Smart English")
		);
		$idx=$this->params()->fromQuery("idx");
		$act=$this->params()->fromQuery("act");
		$g=$this->params()->fromQuery();
		$ret=$tbl->getUserInfo($g);
        $vModel->userinfo=$ret;
		$this->layout()->setVariables($metaInfo);

		$chk_sended=$tbl->getSigninKey($ret['email']);
		if($chk_sended['password']==''){
			if($ret['email']!=''){
				$Temp_PW=$this->generateRandomString(8,'eng');
				$ret_insert_temp=$tbl->finduserInsertTempPW($ret,$Temp_PW);
				$mail_code='admin_reset_password';
				$mailform=$tbl->getMailForm($mail_code);
				$mail_title=$translate($mailform['title']);
				$params=array(
					'mail_code'=>$mail_code,
					'email'=>$ret['email'],
					'title'=>$mail_title,
					'fromemail'=>$mailform['sendermail'],
					'fromname'=>$mailform['sendername'],
					'userinfo'=>$ret,
				);
				$params['USER_ID']=$ret['tel'];
				$params['PASSWORD']=$Temp_PW;
				$params['password']=$Temp_PW;
				$params['skin_template']=$mailform['contents'];

				$Result=$this->sendEmailTEXT($params);


				if($Result['transport']){
					$saveCode=$tbl->saveUserJoinKey($params,$Result['code']);
				}else{
					echo "ERROR";
				}
				header('Content-Type: text/html; charset=utf-8');
				$translate = $this->getServiceLocator()->get('viewhelpermanager')->get('translate');
				echo "<script type='text/javascript'>alert('仮パスワードが発行されました。\\n受講生に仮パスワード発行関連メールを送信しました。\\nこのパスワードは使い捨てなので、管理者が使用しないでください。');location.href='/user/info?idx=".$ret['idx']."';</script>";
				exit;

			}
		}
		$chk_sended=$tbl->getSigninKey($ret['email']);
		$vModel->imsi=$chk_sended;
		return $vModel;
	}


	public function passwordresetadminAction(){
		$config=$this->getServiceLocator()->get('config');
		$this->layout()->setVariables(array('config'=>$config));
		$tbl=$this->getServiceLocator()->get('DefaultTable');
		$vModel=new ViewModel();
		$translate = $this->getServiceLocator()->get('viewhelpermanager')->get('translate');
		$metaInfo=array(
			"title"=>("Smart English"),
			"description"=>$translate(""),
			"keywords"=>("Smart English")
		);
		$idx=$this->params()->fromQuery("idx");
		$act=$this->params()->fromQuery("act");
		$g=$this->params()->fromQuery();
		$ret=$tbl->getUserInfo($g);
        $vModel->userinfo=$ret;
		$this->layout()->setVariables($metaInfo);

		if($ret['email']==''){
			$tbl->setDefaultUserEmail($g);
			$ret=$tbl->getUserInfo($g);
	        $vModel->userinfo=$ret;
		}
		$chk_sended=$tbl->getSigninKey($ret['email']);
		if($chk_sended['password']==''){
			$Temp_PW=$this->generateRandomString(8,'eng');
			$ret_insert_temp=$tbl->finduserInsertTempPW($ret,$Temp_PW);

			if($Result['transport']){
				$saveCode=$tbl->saveUserJoinKey($params,$Result['code']);
			}else{
				echo "ERROR";
			}
		}
		$chk_sended=$tbl->getSigninKey($ret['email']);
		$vModel->imsi=$chk_sended;
		$vModel->setTemplate("user/index/password_reset.phtml");
		return $vModel;
	}


	public function exitmemberAction(){
		$config=$this->getServiceLocator()->get('config');
		$this->layout()->setVariables(array('config'=>$config));
		$tbl=$this->getServiceLocator()->get('DefaultTable');
		$vModel=new ViewModel();
		$translate = $this->getServiceLocator()->get('viewhelpermanager')->get('translate');
		$metaInfo=array(
			"title"=>("Smart English"),
			"description"=>$translate(""),
			"keywords"=>("Smart English")
		);
		$g=$this->params()->fromQuery();
		$vModel->search=$g;
		$list=$tbl->getUserList($g,'exit');
        $list->setCurrentPageNumber((int) $this->params()->fromQuery('page', 1));
        $list->setItemCountPerPage(15);
        $vModel->data=$list;

		$this->layout()->setVariables($metaInfo);
		return $vModel;
	}
	public function exitmemberinfoAction(){
		$config=$this->getServiceLocator()->get('config');
		$this->layout()->setVariables(array('config'=>$config));
		$tbl=$this->getServiceLocator()->get('DefaultTable');
		$vModel=new ViewModel();
		$translate = $this->getServiceLocator()->get('viewhelpermanager')->get('translate');
		$metaInfo=array(
			"title"=>("Smart English"),
			"description"=>$translate(""),
			"keywords"=>("Smart English")
		);
		$g=$this->params()->fromQuery();
		$vModel->search=$g;
		$data=$tbl->getUserInfo($g,'exit');
        $vModel->userinfo=$data;

		$paydata=$tbl->getUserPayInfo($g,'exit');
        $vModel->payinfo=$paydata;

		$this->layout()->setVariables($metaInfo);
		return $vModel;
	}


	public function addSpecialStartdate($p){
		$studytbl=$this->getServiceLocator()->get('StudyTable');
		if($p['special_type']=='plan'){
			$list=$studytbl->getPlanCourseListfromCode($p['vals']);
		}else if($p['special_type']=='course'){
			$list[0]['pidx']='';
			$list[0]['cidx']=$studytbl->getCourseIdxFromCode($p['vals']);
		}
        $arrr=[];
		foreach($list as $l){
		    foreach($studytbl->getCourseMenuList($l['cidx'],$p['class']) as $subs){
		        foreach($studytbl->getSubInLectureList($subs['idx']) as $lecs){
		            $arr['pidx']=$l['pidx'];
		            $arr['cidx']=$l['cidx'];
		            $arr['midx']=$subs['idx'];
		            $arr['lidx']=$lecs['idx'];
		            $arr['startdate']=strtotime($lecs['startdate']);
		            $arr['enddate']=strtotime($lecs['enddate']);
		            $arr['title']=$lecs['title'];
		            $arrr[]=$arr;
		        }
		        $arrr=$this->sortArrayByKey( $arrr, 'startdate' );
		    }
		}

        $minus_time=0;
        $i=0;
        if($p['special_start_date']==''){$p['special_start_date']=date("Y-m-d H:i:s");}
        foreach($arrr as $ar){
            $his=date("H:i:s",$ar['startdate']);
            if($minus_time==0){
                $minus_time=strtotime($p['special_start_date'])-$ar['startdate'];
            }
            if($i==0){
                $newstr=strtotime(date("Y-m-d H:i:s",$ar['startdate']+$minus_time));
            }else{
                $newstr=strtotime(date("Y-m-d ",$ar['startdate']+$minus_time).$his);
            }
            $newend=strtotime(date("Y-m-d ",$ar['enddate']+$minus_time).$his);
            $ar['new_startdate']=$newstr;
            $ar['new_enddate']=$newend;
            $arnn[]=$ar;
            $i++;
        }

		$tbl=$this->getServiceLocator()->get('DefaultTable');
		$tbl->addStartdateToLecture($p,$arnn);
	}


	public function apiAction(){
		$tbl=$this->getServiceLocator()->get('DefaultTable');
		switch($this->params()->fromRoute("subaction")){
			case"search_zipcode_jp":
				$return=$tbl->search_zipcode_jp($this->params()->fromPost());
				break;

			case"exists_check_user":
				if($tbl->getuserinfo($this->params()->fromPost('email'))->count()>0){
					$return="exists";
				}else{
					$return="not_exists";
				}
				break;
			case"exists_check_katsuki":
				if($tbl->getkatsukiuserinfo($this->params()->fromPost('email'))){
					$return="exists";
				}else{
					$return="not_exists";
				}
				break;
			case"exists_check_user_email":
			case"exists_check_user_from_email":
				if($tbl->getUserInfoFromEmail($this->params()->fromPost('email'))->count()>0){
					$return="exists";
				}else{
					$return="not_exists";
				}
				break;
			case"exists_check_user_from_tel":
				if($tbl->getUserInfoFromTel($this->params()->fromPost('email'))->count()>0){
					$return="exists";
				}else{
					$return="not_exists";
				}
				break;
			case"exists_check_sns_user":
				$return=$tbl->getUserInfowithSNS($this->params()->fromPost());
				break;
			case"joinstart_sns_user":
				$return=$tbl->joinStartSns($this->params()->fromPost());
				break;
			case"login_sns_user":
				$return=$tbl->LoginSNS($this->params()->fromPost());
				break;
			case"change_app_alarm":
				$return=$tbl->change_app_alarm($this->params()->fromPost());
				break;
			case"savePaymentAddData":
				$return=$tbl->savePaymentAddData($this->params()->fromPost());
				break;
			case"changeUserPlan":
				$return=$tbl->changeUserPlan($this->params()->fromPost());
				break;
			case"changeUserClass":
				$return=$tbl->changeUserClass($this->params()->fromPost());
				break;
			case"deleteUserMacaddr":
				$return=$tbl->deleteUserMacaddr($this->params()->fromPost());
				break;
			case"deleteUserKazumiID":
				$return=$tbl->deleteUserKazumiID($this->params()->fromPost());
				break;
			case"saveSpecialStudy":
				/* 2017-07-25 - save Special Start Date Modular - drapiece */
				if($p['special_type']=='plan' || $p['special_type']=='course'){
					if($p['special_type']=='plan'){
						$p['vals']=$p['special_plan'];
					}
					if($p['special_type']=='course'){
						$p['vals']=$p['special_course'];
					}
					$p['class']=$p['class']; // 1 , 0
					$p['special_type']=$p['special_type']; // plan , course
					$p['vals']=$p['vals']; // plan_code or course_code to character
					$p['user_idx']=$p['user_idx'];
					$p['lecture_start']=$p['lecture_start']; // original_start , today_start
					$this->addSpecialStartdate($p);
				}
				/* end 2017-07-25 - save Special Start Date Modular - drapiece */
					$return=$tbl->saveSpecialStudy($this->params()->fromPost());
				break;

			case"saveHonbanStudy":
				/* 2018-12-17 save honnban - drapiece */
					$return=$tbl->saveHonbanStudy($this->params()->fromPost());
				break;


			case"cancelSpecialStudy":
				$return=$tbl->cancelSpecialStudy($this->params()->fromPost());
				break;
			case"cancelFamilyPlan":
				$return=$tbl->cancelFamilyPlan($this->params()->fromPost());
				break;
			case"saveTestAddData":
				$return=$tbl->saveTestAddData($this->params()->fromPost());
				break;
			case"saveKatsukiStartData":
				$return=$tbl->saveKatsukiStartData($this->params()->fromPost());
				break;
			case"getTestPointSet":
				$return=$tbl->getTestPointSet($this->params()->fromPost());
				break;
			case"updatememo":
				$return=$tbl->updateMemo($this->params()->fromPost());
				break;
			case"updatepaymentmemo":
				$return=$tbl->updatePaymentMemo($this->params()->fromPost());
				break;
			case"updatepaymentincomememo":
				$return=$tbl->updatePaymentIncomeMemo($this->params()->fromPost());
				break;
			case"updatepaymentdeliverystatus":
				$return=$tbl->updatePaymentDeliveryStatus($this->params()->fromPost());
				break;

			case"getKannkaku":
				$p=$this->params()->fromPost();
				$log=$tbl->getUserPlanLogWithIdx($p['planlog_idx']);
				$studytbl=$this->getServiceLocator()->get('StudyTable');

				$p['special_type']=$log['log_type'];
				$p['class']=$log['class'];
				if($log['log_type']=='course'){
					$p['course']=$log['course'];
				}else if($log['log_type']=='plan'){
					$p['plan']=$log['plan'];
				}
				if($p['special_type']=='plan'){
					$list=$studytbl->getPlanCourseListfromCode($p['plan']);
				}else if($p['special_type']=='course'){
					$list[0]['pidx']='';
					$list[0]['cidx']=$studytbl->getCourseIdxFromCode($p['course']);
				}
				$aiai='';
				foreach($list as $l){
					foreach($studytbl->getCourseMenuList($l['cidx'],$p['class']) as $subs){
						$arrr=[];
						foreach($studytbl->getSubInLectureList($subs['idx']) as $lecs){
							unset($arr);
						    $arr['pidx']=$l['pidx'];
						    $arr['cidx']=$l['cidx'];
						    $arr['midx']=$subs['idx'];
						    $arr['lidx']=$lecs['idx'];
						    $arr['user_idx']=$log['user_idx'];

						    $getones=$studytbl->getKannkakuOne($arr);
						    if($getones['startdate']!=''){
						    	$arr['startdate']=strtotime($getones['startdate']);
						    	$arr['enddate']=strtotime($getones['enddate']);
						    }else{
							    $arr['startdate']=strtotime($lecs['startdate']);
							    $arr['enddate']=strtotime($lecs['enddate']);
							}
						    $arr['title']=$lecs['title'];
						    $arrr[]=$arr;
						}
						$arrr=$this->sortArrayByKey( $arrr, 'startdate' );
						$minus_time=0;
						echo "<table style='width:100%;border:1px solid #aaaaaa;background-color:#aaaaaa;' cellpadding='3' cellspacing='1'>";
						echo "<tr><td colspan='3'>".$subs['sub_name']."</td></tr>";
						foreach($arrr as $ar){
							echo "<tr style='border:1px solid #aaaaaa;'>
									<input type='hidden' name='pidx[]' value='".$ar['pidx']."'/>
									<input type='hidden' name='cidx[]' value='".$ar['cidx']."'/>
									<input type='hidden' name='midx[]' value='".$ar['midx']."'/>
									<input type='hidden' name='lidx[]' value='".$ar['lidx']."'/>
									<input type='hidden' name='user_idx[]' value='".$ar['user_idx']."'/>
									<td class='title' style='width:50%;background-color:white;'><p style='overflow:hidden;line-height:1.25em;height:1.25em;'>".$ar['title']."</p></td>";
						    $his=date("H:i:s",$ar['startdate']);
						    if($minus_time==0){
						        $minus_time=strtotime($p['startdate'])-$ar['startdate'];
						    }
//						    $newstr=strtotime(date("Y-m-d ",$ar['startdate']+$minus_time).$his);
//						    $newend=strtotime(date("Y-m-d ",$ar['enddate']+$minus_time).$his);
						    echo "<td style='background-color:white;text-align:right;'><input type='text' name='startdate[]' style='width:100px;' value='".date("Y-m-d",$ar['startdate'])."'/></td>";
						    echo "<td style='background-color:white;text-align:right;'><input type='text' name='enddate[]' style='width:100px;' value='".date("Y-m-d",$ar['enddate'])."'/></td></tr>";
						}
						echo "</table>";
						$aiai++;
					}
				}
				if($aiai==''){
					echo "<p class='text-center' style='margin-top:50px;'>登録されたデータがありません。<br/><br/>本講座で登録された受講生はデータが表示されません。</p>";
				}
			    exit;
				break;

			case"calcSpecialSchejule":
				$p=$this->params()->fromPost();
				$studytbl=$this->getServiceLocator()->get('StudyTable');
				if($p['special_type']=='plan'){
					$list=$studytbl->getPlanCourseListfromCode($p['plan']);
				}else if($p['special_type']=='course'){
					$list[0]['pidx']='';
					$list[0]['cidx']=$studytbl->getCourseIdxFromCode($p['course']);
				}
				foreach($list as $l){
					foreach($studytbl->getCourseMenuList($l['cidx'],$p['class']) as $subs){
						$arrr=[];
						foreach($studytbl->getSubInLectureList($subs['idx']) as $lecs){
						    $arr['pidx']=$l['pidx'];
						    $arr['cidx']=$l['cidx'];
						    $arr['midx']=$subs['idx'];
						    $arr['lidx']=$lecs['idx'];
						    $arr['startdate']=strtotime($lecs['startdate']);
						    $arr['enddate']=strtotime($lecs['enddate']);
						    $arr['title']=$lecs['title'];
						    $arrr[]=$arr;
						}
						$arrr=$this->sortArrayByKey( $arrr, 'startdate' );
						$minus_time=0;
						echo "<table style='width:100%;border:1px solid #aaaaaa;background-color:#aaaaaa;' cellpadding='3' cellspacing='1'>";
						echo "<tr><td colspan='3'>".$subs['sub_name']."</td></tr>";
						foreach($arrr as $ar){
							echo "<tr style='border:1px solid #aaaaaa;'><td class='title' style='width:50%;background-color:white;'><p style='overflow:hidden;line-height:1.25em;height:1.25em;'>".$ar['title']."</p></td>";
						    $his=date("H:i:s",$ar['startdate']);
						    if($minus_time==0){
						        $minus_time=strtotime($p['startdate'])-$ar['startdate'];
						    }
						    $newstr=strtotime(date("Y-m-d ",$ar['startdate']+$minus_time).$his);
						    $newend=strtotime(date("Y-m-d ",$ar['enddate']+$minus_time).$his);
						    echo "<td style='background-color:white;text-align:right;'>".date("Y-m-d",$newstr)."</td>";
						    echo "<td style='background-color:white;text-align:right;'>".date("Y-m-d",$newend)."</td></tr>";
						}
						echo "</table>";
					}
				}
			    exit;
				break;

			case"changeYuukoukikann":
				$p=$this->params()->fromPost();
				$return=$tbl->changeYuukoukikann($p);
				if($return){
					header('Content-Type: text/html; charset=utf-8');
					$translate = $this->getServiceLocator()->get('viewhelpermanager')->get('translate');
					echo "<script type='text/javascript'>alert('修正しました。');location.href='".$_SERVER['HTTP_REFERER']."';</script>";
					exit;
				}

			case"saveExamPoint":
				$return=$tbl->saveExamPoint($this->params()->fromPost());
				if($return){
					header('Content-Type: text/html; charset=utf-8');
					$translate = $this->getServiceLocator()->get('viewhelpermanager')->get('translate');
					echo "<script type='text/javascript'>alert('修正しました。');location.href='".$_SERVER['HTTP_REFERER']."';</script>";
					exit;
				}
				break;

		}

		$viewModel = new JsonModel(array(
			'return'=>$return,
		));
		return $viewModel;
	}

	public function getUserInfowithEmail($email){
		return $this->getServiceLocator()->get('DefaultTable')->getuserinfo($email);
	}
	public function getUserInfowithIdx($idx){
		return $this->getServiceLocator()->get('DefaultTable')->getuserinfoWithIdx($idx);
	}


	public function myinfoAction(){
		$this->loginCheck();
		$tbl=$this->getServiceLocator()->get('DefaultTable');
		$config=$this->getServiceLocator()->get('config');

		if($_SESSION['adminInfo']['user_email']!=''){
			$subtbl=$this->getServiceLocator()->get('SubFanclubTable');
		}

		$this->layout()->setVariables(array('config'=>$config,'messagecnt'=>$messagecnt));
		$vModel=new ViewModel();
		$vModel->config=$config;
		$userInfo=$tbl->getuserinfoWithIdx();
		if($userInfo){
			if($this->params()->fromPost()){
				$ret=$tbl->myinfoChange($this->params()->fromPost());
				if($ret){
					$vModel->msg="changed";
					$userInfo=$tbl->getuserinfoWithIdx();
				}
			}

			$vModel->userinfo=$userInfo->current();


		}
		$translate = $this->getServiceLocator()->get('viewhelpermanager')->get('translate');
		$metaInfo=array(
			"title"=>$translate("Myinfo")." - ".$translate("Smart English"),
			"description"=>$translate("Myinfo - Smart English"),
			"keywords"=>$translate("Myinfo").",".$translate("Smart English")
		);
		$this->layout()->setVariables($metaInfo);
		return $vModel;
	}

	public function logoutAction(){
		$config=$this->getServiceLocator()->get('config');
		$this->layout()->setVariables(array('config'=>$config));
		$tbl=$this->getServiceLocator()->get('DefaultTable');
		$vModel=new ViewModel();
		if($tbl->logoutUser()){
			
		}
		$translate = $this->getServiceLocator()->get('viewhelpermanager')->get('translate');
		$metaInfo=array(
			"title"=>$translate("Logout")." - ".$translate("Smart English"),
			"description"=>$translate(""),
			"keywords"=>$translate("Logout").",".$translate("Smart English")
		);
		$this->layout()->setVariables($metaInfo);
		return $vModel;
	}

	public function loginAction(){

		$config=$this->getServiceLocator()->get('config');
		$this->layout()->setVariables(array('config'=>$config));
		$tbl=$this->getServiceLocator()->get('DefaultTable');
		$vModel=new ViewModel();
		if($_SESSION['adminInfo']['user_email']==''){
			$ret=$tbl->loginUser($this->params()->fromPost());
			if($ret=='ok'){
				if($this->params()->fromQuery("rurl")!=''){
					$rurl=$this->params()->fromQuery("rurl");
				}

				if($this->params()->fromPost("rurl")!=''){
					$rurl=$this->params()->fromPost("rurl");
				}

				if($rurl!=''){
					$rurl=str_replace("andands;","&",str_replace("andquestion;","?",str_replace("andcolon;",":",str_replace("andslash;","/",$rurl))));
					$this->redirect()->toUrl($rurl);
				}else{
					$this->redirect()->toUrl("/");
				}
			}else if($ret=='temp_ok'){
				$this->redirect()->toUrl("/user/myinfo?login=only1count");
			}else{
				header('Content-Type: text/html; charset=utf-8');
				$translate = $this->getServiceLocator()->get('viewhelpermanager')->get('translate');
				echo "<script type='text/javascript'>alert('".$translate($ret)."');location.href='/';</script>";
				exit;
			}
		}else{
			$this->redirect()->toUrl("/");
		}
		return $vModel;
	}

	public function loginstartAction(){

		$vModel=new ViewModel();
		if($_SESSION['adminInfo']['user_email']==''){
			$translate = $this->getServiceLocator()->get('viewhelpermanager')->get('translate');
			$metaInfo=array(
				"title"=>$translate("Login"),
				"description"=>$translate("The login page of the iFanclub. Please log in here."),
				"keywords"=>$translate("ifanclub,Login,Login page,Internet Fanclub")
			);
			$this->layout()->setVariables($metaInfo);

			$config=$this->getServiceLocator()->get('config');
			$this->layout()->setVariables(array('config'=>$config));
			if($_SESSION['adminInfo']['user_email']!=''){
				$this->redirect()->toUrl($_SERVER['HTTP_REFERER']);
			}
			$vModel->config=$config;
			$vModel->rurl=$this->params()->fromQuery("rurl");
		}else{
			$this->redirect()->toUrl("/");
		}
			return $vModel;
	}




	private function generateRandomString($num,$type='all'){
		if($type=='all'){
			$characters = "0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ";
		}else if($type=='eng'){
			$characters = "ABCDEFGHIJKLMNOPQRSTUVWXYZ";
		}else if($type=='int'){
			$characters = "012345678901234567890123456789";
		}
		$randstring = '';
		for ($i = 0; $i < $num; $i++) {
			$randstring.=$characters[rand(0, strlen($characters))];
		}
		return $randstring;
	}




	public function sendEmailTEXT($params,$fake=''){
		$config=$this->getServiceLocator()->get('config');
		$this->layout()->setVariables(array('config'=>$config));
		if($params['code']==''){
			$code=$this->generateRandomString(32);
		}else{
			$code=$params['code'];
		}
		$skin=$params['skin_template'];
		foreach($params as $key => $val){
			$skin=str_replace("{{".$key."}}",$val,$skin);
		}



		if(strstr($params['email'],".ne.jp")){
			mb_internal_encoding ("ISO-2022-JP"); 
			$content = $skin;
			$bodyPart = new \Zend\Mime\Message();
			$bodyMessage    = new \Zend\Mime\Part(mb_convert_encoding('', 'ISO-2022-JP'));
			$bodyMessage->type = "text/plain";
			$bodyMessage->type='text';
			$bodyMessage->charset='ISO-2022-JP';
			$bodyMessage->encoding='7bit';

			$body = new MimeMessage();
			$eNpart = new \Zend\Mime\Part(mb_convert_encoding($content, 'ISO-2022-JP'));
			$eNpart->type='text/plain';
			$eNpart->charset='ISO-2022-JP';
			$eNpart->encoding='7bit';
			$body->setParts(array($bodyMessage,$eNpart));
			ini_set('SMTP','localhost');
			ini_set('smtp_port',25);

			if($params['fromemail']==''){
				$params['fromemail']='support@kr21.jp';
			}
			if($params['fromname']==''){
				$params['fromname']='Smart-English';
			}

			$mail = new \Zend\Mail\Message();
			$mail->setBody($body);
			$mail->setFrom($params['fromemail'],$params['fromname']);
			$mail->setTo($params['email'],'');
			$mail->setSubject($params['title']);
//			$mail->setSubject(mb_encode_mimeheader($params['title'], 'ISO-2022-JP'));

		}else{
			mb_internal_encoding ("ISO-2022-JP"); 
			$content = $skin;
			$bodyPart = new \Zend\Mime\Message();
			$bodyMessage    = new \Zend\Mime\Part($content);
			$bodyMessage->type='text/plain';
			$bodyMessage->charset='ISO-2022-JP';
			$bodyMessage->encoding='7bit';
			$body = new MimeMessage();
			$body->setParts(array($bodyMessage));


			ini_set('SMTP','localhost');
			ini_set('smtp_port',25);

			if($params['fromemail']==''){
				$params['fromemail']='support@kr21.jp';
			}
			if($params['fromname']==''){
				$params['fromname']='Smart-English';
			}

			$mail = new \Zend\Mail\Message();
			$mail->setBody($body);
			$mail->setFrom($params['fromemail'],$params['fromname']);
			$mail->setTo($params['email'],'');
			$mail->setSubject($params['title']);
//			$mail->setSubject(mb_encode_mimeheader($params['title'], 'ISO-2022-JP'));
//			$mail->setEncoding('ISO-2022-JP');
		}


//		$transport = new \Zend\Mail\Transport\Sendmail();
		if($fake!='fake'){
			$transport = new SmtpTransport();
			$options   = new SmtpOptions(array(
			    'name'              => 'localhost',
			    'host'              => '127.0.0.1',
			));
			$transport->setOptions($options);
			$transport->send($mail);
		}

		$tbl=$this->getServiceLocator()->get('DefaultTable');
		$params['skin_template']=$skin;
		$tbl->saveSendedMail($params,$transport);

		$ret['transport']=$transport;
		$ret['code']=$code;
		return $ret;
	}





	public function sendPasswordEmail($params,$fake=''){
		$config=$this->getServiceLocator()->get('config');
		$this->layout()->setVariables(array('config'=>$config));
		$this->renderer = $this->getServiceLocator()->get('ViewRenderer');  
		if($params['code']==''){
			$code=$this->generateRandomString(32);
		}else{
			$code=$params['code'];
		}
		$viewModel  = new ViewModel();
		if($params['skin_template']!=''){
			$viewModel->setTemplate($params['skin_template']);
		}else{
			$viewModel->setTemplate('user/index/signin_email.phtml');
		}
		$viewModel->setVariables(array(
			'email'  => $params['email'],
			'tel'	   => $params['tel'],
			'nickname' => $params['nickname'],
			'sex' => $params['sex'],
			'password' => $params['password'],
			'code'     => $code,
			'userinfo' => $params['userinfo'],
			'planinfo' => $params['planinfo'],
			'posts'	   => $params,
		));
		$content = $this->renderer->render($viewModel);
		$bodyPart = new \Zend\Mime\Message();
		$bodyMessage    = new \Zend\Mime\Part($content);
		$bodyMessage->type = "text/html";
		$body = new MimeMessage();
		$body->setParts(array($bodyMessage,));


		ini_set('SMTP','localhost');
		ini_set('smtp_port',25);

		if($params['fromemail']==''){
			$params['fromemail']='webmaster@kr21.jp';
		}
		if($params['fromname']==''){
			$params['fromname']='Smart-English';
		}


		$mail = new \Zend\Mail\Message();
		$mail->setBody($body);
		$mail->setFrom($params['fromemail'],$params['fromname']);
		$mail->setTo($params['email'],'');
		$mail->setSubject($params['title']);


//		$transport = new \Zend\Mail\Transport\Sendmail();
		if($fake!='fake'){
			$transport = new SmtpTransport();
			$options   = new SmtpOptions(array(
			    'name'              => 'localhost',
			    'host'              => '127.0.0.1',
			));
			$transport->setOptions($options);
			$transport->send($mail);
		}


		$ret['transport']=$transport;
		$ret['code']=$code;
		return $ret;
	}






	public function userdeletedevAction(){
		$this->loginCheck();
		$tbl=$this->getServiceLocator()->get('DefaultTable');
		$config=$this->getServiceLocator()->get('config');

		if($_SESSION['adminInfo']['user_email']=='drapiece@gmail.com'){
			$tbl->userdeletedev();
		}


		exit;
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