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


use Dompdf\Dompdf;


class IndexController extends AbstractActionController
{
	public function loginCheck(){
		if($_SESSION['adminInfo']['user_email']==''){
			$this->redirect()->toUrl("/user/loginstart?rurl=".$_SERVER['REQUEST_URI']);
		}
	}


	public function indexAction(){
		$vm=new ViewModel();
		$this->redirect()->toUrl("/order/contract");
		return $vm;
	}


    public function orderAction(){
        $vm=new ViewModel();
        $p=$this->params()->fromPost();
        $q=$this->params()->fromQuery();
        $vm->setTemplate("order/order/write.phtml");
        return $vm;
    }

	public function apiAction(){
		$vm= new JsonModel();

		$r=$this->params()->fromRoute();
		$tbl=$this->getServiceLocator()->get('OrderTable');
		switch($r['subaction']){
			case 'base_corp_selecter':
				$return=$tbl->search_base_corp($this->params()->fromPost());
				break;
			case 'base_project_selecter':
				$return=$tbl->search_base_project($this->params()->fromPost());
				break;
			case 'base_corp_member_selecter':
				$return=$tbl->search_base_corp_member($this->params()->fromPost());
				break;
			case 'search_master_zipcode':
				$return=$tbl->search_master_zipcode($this->params()->fromPost());
				break;
		}
		$vm->return=$return;
		return $vm;
	}



	public function contractAction(){
		$config=$this->getServiceLocator()->get('config');
		$this->layout()->setVariables(array('config'=>$config));
		$tbl=$this->getServiceLocator()->get('OrderTable');
		$q=$this->params()->fromQuery();

		$metaInfo=array();
		$this->layout()->setVariables($metaInfo);
		$this->layout()->pagename='order';
		$vm=new ViewModel();
		$vm->config=$config;
		$qq=[];
		foreach($q as $qk=> $qv){
			$qv=strip_tags(stripslashes(str_replace("'","`",$qv)));
			$qq[$qk]=$qv;
		}
		$vm->q=$qq;

		if($qq['project_idx']!=''){
			$qa['idx']=$qq['project_idx'];
			$vm->projectdata=$tbl->getProjectInfo($qa);
		}

		$vm->orderlist=$tbl->getContractList($q);
        $vm->orderlist->setCurrentPageNumber((int) $this->params()->fromQuery('page', 1));
        $vm->orderlist->setItemCountPerPage(15);
        $vm->setTemplate("order/contract/list");
		return $vm;
	}


	public function contractwriteAction(){
		$config=$this->getServiceLocator()->get('config');
		$this->layout()->setVariables(array('config'=>$config));
		$tbl=$this->getServiceLocator()->get('OrderTable');
		$q=$this->params()->fromQuery();
		$p=$this->params()->fromPost();

		if($p['project_idx']!=''){
			$idx=$tbl->saveContractInfo($p);
			if(!$idx){
				header('Content-Type: text/html; charset=utf-8');
				echo "<script type='text/javascript'>alert('登録失敗しました。\\n\\n管理者に問い合わせしてください。');history.go(-1);</script>";
				exit;
			}else{
				header('Content-Type: text/html; charset=utf-8');
				echo "<script type='text/javascript'>alert('登録しました。');location.href='/order/contractview?idx=".$idx."';</script>";
				exit;
			}
		}
		$metaInfo=array();
		$this->layout()->setVariables($metaInfo);
		$this->layout()->pagename='order';

		$vm=new ViewModel();
		$vm->config=$config;
		$qq=[];
		foreach($q as $qk=> $qv){
			$qv=strip_tags(stripslashes(str_replace("'","`",$qv)));
			$qq[$qk]=$qv;
		}
		$vm->q=$qq;

		if($qq['idx']!=''){
			$vdata=$tbl->getContractInfo($q);
			$vm->data=$vdata;
		}

        $vm->setTemplate("order/contract/write");
		return $vm;
	}




	public function contractviewAction(){
		$config=$this->getServiceLocator()->get('config');
		$this->layout()->setVariables(array('config'=>$config));
		$tbl=$this->getServiceLocator()->get('OrderTable');
		$q=$this->params()->fromQuery();
		$p=$this->params()->fromPost();

		$metaInfo=array();
		$this->layout()->setVariables($metaInfo);
		$this->layout()->pagename='order';

		$vm=new ViewModel();
		$vm->config=$config;
		$qq=[];
		foreach($q as $qk=> $qv){
			$qv=strip_tags(stripslashes(str_replace("'","`",$qv)));
			$qq[$qk]=$qv;
		}
		$vm->q=$qq;

		$vdata=$tbl->getContractInfo($q);
		$vm->data=$vdata;
		$vm->estimatelist=$tbl->getEstimateList($vdata);
		$vm->orderlist=$tbl->getOrderList($vdata);


        $vm->setTemplate("order/contract/view");
		return $vm;
	}





	public function partnerAction(){
		$config=$this->getServiceLocator()->get('config');
		$this->layout()->setVariables(array('config'=>$config));
		$tbl=$this->getServiceLocator()->get('OrderTable');
		$q=$this->params()->fromQuery();

		$metaInfo=array();
		$this->layout()->setVariables($metaInfo);
		$this->layout()->pagename='order';
		$vm=new ViewModel();
		$vm->config=$config;
		$qq=[];
		foreach($q as $qk=> $qv){
			$qv=strip_tags(stripslashes(str_replace("'","`",$qv)));
			$qq[$qk]=$qv;
		}
		$vm->q=$qq;
		$vm->type=$qq['type'];
		$vm->search_key=$qq['search_key'];

		$vm->orderlist=$tbl->getPartnerList($q);
        $vm->orderlist->setCurrentPageNumber((int) $this->params()->fromQuery('page', 1));
        $vm->orderlist->setItemCountPerPage(15);
        $vm->setTemplate("order/partner/list");
		return $vm;
	}


	public function partnerwriteAction(){
		$config=$this->getServiceLocator()->get('config');
		$this->layout()->setVariables(array('config'=>$config));
		$tbl=$this->getServiceLocator()->get('OrderTable');
		$q=$this->params()->fromQuery();
		$p=$this->params()->fromPost();

		if($p['client_name']!=''){
			$idx=$tbl->savePartnerInfo($p);
			if(!$idx){
				header('Content-Type: text/html; charset=utf-8');
				echo "<script type='text/javascript'>alert('登録失敗しました。\\n\\n管理者に問い合わせしてください。');history.go(-1);</script>";
				exit;
			}else{
				header('Content-Type: text/html; charset=utf-8');
				echo "<script type='text/javascript'>alert('登録しました。');location.href='/order/partnerview?idx=".$idx."';</script>";
				exit;
			}
		}
		$metaInfo=array();
		$this->layout()->setVariables($metaInfo);
		$this->layout()->pagename='order';

		$vm=new ViewModel();
		$vm->config=$config;
		$qq=[];
		foreach($q as $qk=> $qv){
			$qv=strip_tags(stripslashes(str_replace("'","`",$qv)));
			$qq[$qk]=$qv;
		}
		$vm->q=$qq;

		if($qq['idx']!=''){
			$vdata=$tbl->getPartnerInfo($q);
			$vm->data=$vdata;
		}

        $vm->setTemplate("order/partner/write");
		return $vm;
	}


	public function partnerviewAction(){
		$config=$this->getServiceLocator()->get('config');
		$this->layout()->setVariables(array('config'=>$config));
		$tbl=$this->getServiceLocator()->get('OrderTable');
		$q=$this->params()->fromQuery();
		$p=$this->params()->fromPost();


		switch($p['act']){
			case 'contract_file_upload':
				$f=$this->params()->fromFILES();
				if($f['file']['error']=='0' && $f['file']['size']!=''){
					if(strstr(strtolower($f['file']['type']),'pdf')){
						@mkdir($_SERVER['DOCUMENT_ROOT'].'/../data/upload');
						@mkdir($_SERVER['DOCUMENT_ROOT'].'/../data/upload/order');
						@mkdir($_SERVER['DOCUMENT_ROOT'].'/../data/upload/order/contract_file');
						@mkdir($_SERVER['DOCUMENT_ROOT'].'/../data/upload/order/contract_file/'.$p['base_idx']);
						$basename="/upload/order/contract_file/".$p['base_idx']."/".$p['base_idx']."_".date("YmdHis").".pdf";
						$fname=$_SERVER['DOCUMENT_ROOT'].'/../data/'.$basename;
						$filename=$f['file']['name'];
						move_uploaded_file($f['file']['tmp_name'], $fname);
						if($tbl->saveContractFileInfo($p['base_idx'],$basename,$filename,$f['file']['size'])){
							echo '{"result":"upload_ok","filename":"'.$basename.'"}';
						}else{
							echo '{"result":"error_upload"}';
						}
					}else{
						echo '{"result":"error_type"}';
					}
				}else{
					echo '{"result":"error_upload"}';
				}
				exit;
				break;
			case 'delete_pdf_files':
				$orderinfo=$tbl->getBaseInfo($p);
				$finfo=explode("\n",$orderinfo['main']['contract_file_'.$p['idx_num']]);
				@unlink($_SERVER['DOCUMENT_ROOT'].'/../data/'.$finfo[0]);
				if($tbl->deletePdfFileInfo($p['base_idx'],$p['idx_num'])){
					echo '{"result":"delete_success"}';
				}else{
					echo '{"result":"error_anyway"}';
				}
				exit;
				break;
		}

		$metaInfo=array();
		$this->layout()->setVariables($metaInfo);
		$this->layout()->pagename='order';

		$vm=new ViewModel();
		$vm->config=$config;
		$qq=[];
		foreach($q as $qk=> $qv){
			$qv=strip_tags(stripslashes(str_replace("'","`",$qv)));
			$qq[$qk]=$qv;
		}
		$vm->q=$qq;

		$vm->data=$tbl->getPartnerInfo($q);
		if($vm->data['idx']==''){
			header('Content-Type: text/html; charset=utf-8');
			echo "<script type='text/javascript'>alert('契約情報が見付かれません。\\n\\n正常なリンクをクリックしてください。');history.go(-1);</script>";
			exit;
		}
		$vm->setTemplate("order/partner/view");
		return $vm;
	}

	public function partnermemberwriteAction(){
		$config=$this->getServiceLocator()->get('config');
		$this->layout()->setVariables(array('config'=>$config));
		$tbl=$this->getServiceLocator()->get('OrderTable');
		$q=$this->params()->fromQuery();
		$p=$this->params()->fromPost();

		if($p['member_name_kanji_sei']!=''){
			$idx=$tbl->savePartnerMemberInfo($p);
			if(!$idx){
				header('Content-Type: text/html; charset=utf-8');
				echo "<script type='text/javascript'>alert('登録失敗しました。\\n\\n管理者に問い合わせしてください。');history.go(-1);</script>";
				exit;
			}else{
				header('Content-Type: text/html; charset=utf-8');
				echo "<script type='text/javascript'>alert('登録しました。');location.href='/order/partnerview?idx=".$idx."';</script>";
				exit;
			}
		}
		$metaInfo=array();
		$this->layout()->setVariables($metaInfo);
		$this->layout()->pagename='order';

		$vm=new ViewModel();
		$vm->config=$config;
		$qq=[];
		foreach($q as $qk=> $qv){
			$qv=strip_tags(stripslashes(str_replace("'","`",$qv)));
			$qq[$qk]=$qv;
		}
		$vm->q=$qq;

		if($qq['idx']!=''){
			$vdata=$tbl->getPartnerMemberInfo($q);
			$vm->data=$vdata;
		}

        $vm->setTemplate("order/partner/partnermemberwrite");
		return $vm;
	}



	public function projectAction(){
		$config=$this->getServiceLocator()->get('config');
		$this->layout()->setVariables(array('config'=>$config));
		$tbl=$this->getServiceLocator()->get('OrderTable');
		$q=$this->params()->fromQuery();

		$metaInfo=array();
		$this->layout()->setVariables($metaInfo);
		$this->layout()->pagename='order';
		$vm=new ViewModel();
		$vm->config=$config;
		$qq=[];
		foreach($q as $qk=> $qv){
			$qv=strip_tags(stripslashes(str_replace("'","`",$qv)));
			$qq[$qk]=$qv;
		}
		$vm->q=$qq;

		if($qq['client_idx']!=''){
			$qa['idx']=$qq['client_idx'];
			$vm->clientdata=$tbl->getContractInfo($qa);
		}
		$vm->type=$qq['type'];
		$vm->search_key=$qq['search_key'];

		$vm->projectlist=$tbl->getProjectList($q);
        $vm->projectlist->setCurrentPageNumber((int) $this->params()->fromQuery('page', 1));
        $vm->projectlist->setItemCountPerPage(15);
        $vm->setTemplate("order/project/list");
		return $vm;
	}



	public function projectwriteAction(){
		$config=$this->getServiceLocator()->get('config');
		$this->layout()->setVariables(array('config'=>$config));
		$tbl=$this->getServiceLocator()->get('OrderTable');
		$q=$this->params()->fromQuery();
		$p=$this->params()->fromPost();

		if($p['client_idx']!=''){
			$idx=$tbl->saveProjectInfo($p);
			if(!$idx){
				header('Content-Type: text/html; charset=utf-8');
				echo "<script type='text/javascript'>alert('登録失敗しました。\\n\\n管理者に問い合わせしてください。');history.go(-1);</script>";
				exit;
			}else{
				header('Content-Type: text/html; charset=utf-8');
				echo "<script type='text/javascript'>alert('登録しました。');location.href='/order/projectview?idx=".$idx."';</script>";
				exit;
			}
		}
		$metaInfo=array();
		$this->layout()->setVariables($metaInfo);
		$this->layout()->pagename='order';

		$vm=new ViewModel();
		$vm->config=$config;
		$qq=[];
		foreach($q as $qk=> $qv){
			$qv=strip_tags(stripslashes(str_replace("'","`",$qv)));
			$qq[$qk]=$qv;
		}
		$vm->q=$qq;

		$vdata=$tbl->getProjectInfo($q);
		$vm->data=$vdata;

        $vm->setTemplate("order/project/write");
		return $vm;
	}




	public function projectviewAction(){
		$config=$this->getServiceLocator()->get('config');
		$this->layout()->setVariables(array('config'=>$config));
		$tbl=$this->getServiceLocator()->get('OrderTable');
		$q=$this->params()->fromQuery();
		$p=$this->params()->fromPost();

		$metaInfo=array();
		$this->layout()->setVariables($metaInfo);
		$this->layout()->pagename='order';

		$vm=new ViewModel();
		$vm->config=$config;
		$qq=[];
		foreach($q as $qk=> $qv){
			$qv=strip_tags(stripslashes(str_replace("'","`",$qv)));
			$qq[$qk]=$qv;
		}
		$vm->q=$qq;

		$vdata=$tbl->getProjectInfo($q);
		$vm->data=$vdata;

        $vm->setTemplate("order/project/view");
		return $vm;
	}



	public function estimatewriteAction(){
		$config=$this->getServiceLocator()->get('config');
		$this->layout()->setVariables(array('config'=>$config));
		$tbl=$this->getServiceLocator()->get('OrderTable');
		$q=$this->params()->fromQuery();
		$p=$this->params()->fromPost();


		$metaInfo=array();
		$this->layout()->setVariables($metaInfo);
		$this->layout()->pagename='order';

		$vm=new ViewModel();
		$vm->config=$config;
		$qq=[];
		foreach($q as $qk=> $qv){
			$qv=strip_tags(stripslashes(str_replace("'","`",$qv)));
			$qq[$qk]=$qv;
		}
		$vm->q=$qq;

		if($qq['contract_idx']!=''){
			$qq['order_idx']=$qq['contract_idx'];
			$vm->contractdata=$tbl->getContractInfo($qq);
			$vm->newestimateseq=$tbl->getEstimateSeq($qq);
			$qq['order_idx']=$vm->contractdata['project_idx'];
			$vm->projectdata=$tbl->getProjectInfo($qq);
			$qq['order_idx']=$vm->projectdata['client_idx'];
			$vm->clientdata=$tbl->getPartnerInfo($qq);
		}

		if($qq['idx']!=''){
			$vm->data=$tbl->getEstimateInfo($qq);
			$qq['idx']=$vm->data['contract_idx'];
			$vm->contractdata=$tbl->getContractInfo($qq);
			$vm->newestimateseq=$tbl->getEstimateSeq($qq);
			$qq['order_idx']=$vm->contractdata['project_idx'];
			$vm->projectdata=$tbl->getProjectInfo($qq);
			$qq['order_idx']=$vm->projectdata['client_idx'];
			$vm->clientdata=$tbl->getPartnerInfo($qq);
		}


		if($p['estimate_no']!=''){
			$idx=$tbl->saveEstimateInfo($p);
			if(!$idx){
				header('Content-Type: text/html; charset=utf-8');
				echo "<script type='text/javascript'>alert('登録失敗しました。\\n\\n管理者に問い合わせしてください。');history.go(-1);</script>";
				exit;
			}else{
				header('Content-Type: text/html; charset=utf-8');
				echo "<script type='text/javascript'>alert('登録しました。');location.href='/order/estimateview?idx=".$idx."';</script>";
				exit;
			}
		}

		if($vm->contractdata['idx']==''){
			header('Content-Type: text/html; charset=utf-8');
			echo "<script type='text/javascript'>alert('契約情報が見付かれません。\\n\\n正常なリンクをクリックしてください。');history.go(-1);</script>";
			exit;
		}
		$vm->setTemplate("order/estimate/write");
		return $vm;
	}


	public function estimateviewAction(){
		$config=$this->getServiceLocator()->get('config');
		$this->layout()->setVariables(array('config'=>$config));
		$tbl=$this->getServiceLocator()->get('OrderTable');
		$q=$this->params()->fromQuery();
		$p=$this->params()->fromPost();

		$metaInfo=array();
		$this->layout()->setVariables($metaInfo);
		$this->layout()->pagename='order';

		$vm=new ViewModel();
		$vm->config=$config;
		$qq=[];
		foreach($q as $qk=> $qv){
			$qv=strip_tags(stripslashes(str_replace("'","`",$qv)));
			$qq[$qk]=$qv;
		}
		$vm->q=$qq;

		$vdata=$tbl->getEstimateInfo($q);
		$vm->data=$vdata;

        $vm->setTemplate("order/estimate/view");
		return $vm;
	}

	public function estimatepdfAction(){
		$config=$this->getServiceLocator()->get('config');
		$this->layout()->setVariables(array('config'=>$config));
		$tbl=$this->getServiceLocator()->get('OrderTable');
		$q=$this->params()->fromQuery();

		$data=$tbl->getEstimateInfo($q);
		if($data['estimate_code']==''){
			exit;
		}
		$html=file_get_contents($_SERVER['DOCUMENT_ROOT'].'/../data/order_form/estimate.phtml');

		$data['default_price']=number_format($data['default_price']);
		$data['deduction_price']=number_format($data['deduction_price']);
		$data['excess_price']=number_format($data['excess_price']);

		$en=explode("_!_",$data['engineer_name']);
		$eds=explode("_!_",$data['engineer_date_start']);
		$ede=explode("_!_",$data['engineer_date_end']);
		$epr=explode("_!_",$data['engineer_price']);
		$epe=explode("_!_",$data['engineer_percent']);
		$etp=explode("_!_",$data['engineer_total_price']);

		$t1=explode("{{while_engineer_start}}",$html);
		$t2=explode("{{while_engineer_end}}",$t1[1]);
		$tx=$t2[0];
		$txxx=''; $tot=0;
		for($i=0;$i<10;$i++){
			if($en[$i]!=''){
				$tnew=$tx;
				$tnew=str_replace("{{engineer_name}}",$en[$i],$tnew);
				$tnew=str_replace("{{engineer_date_start}}",$eds[$i],$tnew);
				$tnew=str_replace("{{engineer_date_end}}",$ede[$i],$tnew);
				$tnew=str_replace("{{engineer_price}}","¥".number_format($epr[$i]),$tnew);
				$tnew=str_replace("{{engineer_percent}}",($epe[$i]),$tnew);
				$tnew=str_replace("{{engineer_total_price}}","¥".number_format($etp[$i]),$tnew);
				$txxx.=$tnew;
				$tot+=$etp[$i];
			}
			if($en[$i]=='' && $i<4){
				$tnew=$tx;
				$tnew=str_replace("{{engineer_name}}","",$tnew);
				$tnew=str_replace("{{engineer_date_start}}","",$tnew);
				$tnew=str_replace("{{engineer_date_end}}","",$tnew);
				$tnew=str_replace("{{engineer_price}}","",$tnew);
				$tnew=str_replace("{{engineer_percent}}","",$tnew);
				$tnew=str_replace("{{engineer_total_price}}","",$tnew);
				$txxx.=$tnew;
			}
		}
		$html=$t1[0].$txxx.$t2[1];
		$data['total_before_tax']=number_format($tot);
		$data['tax']=number_format($tot/10);
		$data['total_amount']=number_format($tot/10+$tot);

		$data['sender_kakunin_image']='';
		if($q['stamptest']=='yes'){
			echo "<body style='background-color:white;text-align:center;vertical-align:middle;'><img src='/order/estimatepdf?idx=".$q['idx']."&stamptestrun=yes'/>";exit;
		}

		if($data['client_type']=='B'){
			$data['receiver_name']=$config['corp']['name'];
			$data['receiver_type']="御中";

			$data['sender_name']=$data['partner_name'];
			$data['sender_address1']=$data['partner_address1'];
			$data['sender_address2']=$data['partner_address2'];
			$data['sender_tel']='';
			if($data['partner_tel']!='' || $data['partner_fax']!=''){
				$data['sender_tel']="TEL : ";
			}
			if($data['partner_tel']!=''){
				$data['sender_tel']=$data['partner_tel'];
			}
			$data['sender_fax']='';
			if($data['partner_fax']!=''){
				if($data['partner_tel']!=''){
					$data['sender_fax'].=" &nbsp; ";
				}
				$data['sender_fax'].="FAX : ".$data['partner_fax'];
			}
		}else{
			$data['receiver_name']=$data['partner_name'];
			if($data['client_type']=='BP'){
				$data['receiver_type']="御中";
			}else{
				$data['receiver_type']="様";
			}


			$data['sender_name']=$config['corp']['name'];
			$data['sender_address1']=$config['corp']['address1'];
			$data['sender_address2']=$config['corp']['address2'];
			if($config['corp']['tel']!='' || $config['corp']['fax']!=''){
				$data['sender_tel']="TEL : ";
			}
			if($config['corp']['tel']!=''){
				$data['sender_tel'].=$config['corp']['tel'];
			}
			if($config['corp']['fax']!=''){
				if($config['corp']['tel']!=''){
					$data['sender_fax'].=" &nbsp; ";
				}
				$data['sender_fax'].="FAX : ".$config['corp']['fax'];
			}

			$stamptest=$q['stamptestrun'];
			$adata=$this->make_stamp($config['corp']['name'],100,100,$stamptest);
			$image_data = 'data:image/png' . ';base64,' . base64_encode($adata['data']);
			$data['sender_kakunin_image']="<img style='position:absolute;right:-10px;top:60px;width:".($adata['page_width'])."px;height:".($adata['page_height'])."px;' src=\"".$image_data."\"/>";

		}



		if($data['email_signature']=='t'){
			$adata=$this->make_stamp($data['email_signature_text'],100,100);
			$image_data = 'data:image/png' . ';base64,' . base64_encode($adata['data']);
//			$data['kakunin_image']="<img style='position:absolute;right:0px;top:-10px;width:".($adata['page_width'])."px;height:".($adata['page_height'])."px;' src=\"".$image_data."\"/>";
		}else if($data['email_signature']=='f'){
			$filename=$_SERVER['DOCUMENT_ROOT'].'/..'.$data['email_signature_filename'];
			$this->make_imagetostamp($filename);
			$fileinfo=getimagesize($filename);
			$adata=file_get_contents($filename.".png");
			$max_width=80;
			if($max_width<=$fileinfo[0]){
				$fwidth=$max_width;
			}else{
				$fwidth=$fileinfo[0];
			}
			$fheight=$fileinfo[1]*($fwidth/$fileinfo[0]);
			$image_data = 'data:image/png' . ';base64,' . base64_encode($adata);
//			$data['kakunin_image']="<img style='position:absolute;right:0px;top:-".($fwidth-($fwidth/3))."px;width:".($fwidth)."px;height:".($fheight)."px;' src=\"".$image_data."\"/>";


		}

		$aecho='';
		foreach($data as $k => $v){
			if($k=='trust_charges'){
				$v=number_format($v);
			}
			if(strstr($html,"{{".$k."}}")){
				$html=str_replace("{{".$k."}}",nl2br($v),$html);
			}else{
				$aecho.= ($k.":".$v."<Br/>");
			}
		}

		$filename="Estimate"."_"."".$data['estimate_code'].".pdf";
		if(!is_file($_SERVER['DOCUMENT_ROOT'] . "/../data/order/estimate/".$filename) || $q['reb']=='yes'){
			$dompdf = new Dompdf();
			$dompdf->setOption("paperSize", "a4");
			$dompdf->set_option('defaultMediaType', 'all');
			$dompdf->set_option('isFontSubsettingEnabled', true);
			$dompdf->loadHtml($html, 'UTF-8');
			$dompdf->render();
			if(!is_dir($_SERVER['DOCUMENT_ROOT'] . "/../data/order")){
				mkdir($_SERVER['DOCUMENT_ROOT'] . "/../data/order");
			}
			if(!is_dir($_SERVER['DOCUMENT_ROOT'] . "/../data/order/estimate")){
				mkdir($_SERVER['DOCUMENT_ROOT'] . "/../data/order/estimate");
			}
			$f = fopen($_SERVER['DOCUMENT_ROOT'] . "/../data/order/estimate/".$filename ,'w+');
			fwrite($f, $dompdf->output( array("compress" => 0)));
			fclose($f);
		}


		$fileOpen = fopen($_SERVER['DOCUMENT_ROOT'] . "/../data/order/estimate/".$filename, "r");
		$contents='';
		if($fileOpen){
			while(!feof($fileOpen)){
			    $contents.= fgets($fileOpen);
			}
			fclose($fileOpen);
		}
		$contentsChange=($contents);
		$filename="見積書「株式会社ジエンジサービス」".$data['order_name']."(".$data['estimate_code'].").pdf";
		$viewModel = new ViewModel(array(
			'filename' => $filename,
			'contents' => $contentsChange,
		));

		header('Pragma: public');
		header('Expires: 0');
		header('Content-Type: application/pdf');
		header('Content-Description: File Transfer');
		header('Content-Disposition: inline; filename="'.$filename.'"');
		header('Content-Transfer-Encoding: binary');
		header('Cache-Control: must-revalidate, post-check=0, pre-check=0');
		header('Content-Length' . sizeof($contentsChange));
		ob_clean();
		flush();
		echo $contentsChange;

	}

	public function imagettftextSp($image, $size, $angle, $x, $y, $color, $font, $text, $spacing = 0){        
	    if ($spacing == 0){
	        imagettftext($image, $size, $angle, $x, $y, $color, $font, $text);
	    }else{
	        $temp_x = $x;
	        $temp_y = $y;
	        //to avoid special char problems
	        $char_array = preg_split('//u',$text, -1, PREG_SPLIT_NO_EMPTY);
	        foreach($char_array as $char) {
	        	if($char=='ー'){
	        		$nangle="270"; 
		            imagettftext($image, $size, $nangle, ($temp_x+(($size/5))), ($temp_y-($size+($size/5))), $color, $font, $char);
		            $bbox = imagettfbbox($size, 0, $font, $char);
		            $temp_x += cos(deg2rad($angle)) * ($spacing + ($size+($size/4)));
		            $temp_y -= sin(deg2rad($angle)) * ($spacing + ($size+($size/4)));
	            }else{
	            	$nangle=$angle;
		            imagettftext($image, $size, $nangle, $temp_x, $temp_y, $color, $font, $char);
		            $bbox = imagettfbbox($size, 0, $font, $char);
		            $temp_x += cos(deg2rad($angle)) * ($spacing + ($size+($size/4)));
		            $temp_y -= sin(deg2rad($angle)) * ($spacing + ($size+($size/4)));
	            }

//original      $temp_x += cos(deg2rad($angle)) * ($spacing + ($bbox[2] - $bbox[0]));
//	            $temp_y -= sin(deg2rad($angle)) * ($spacing + ($bbox[2] - $bbox[0]));
	        }
	    }
	}

	public function make_stamp($text,$letter_width,$letter_height,$stamptest=''){
		$char_array = preg_split('//u',$text, -1, PREG_SPLIT_NO_EMPTY);
		$len=sizeof($char_array);

		if($len>9 && $len<=12){
			$word_letter_num=4;

			$jagan=$letter_width/10;
			$line_height=$letter_width+($jagan*2);
			$outline=10;
			$page_width=(($letter_width+20)*$word_letter_num)+(($jagan+10)*$word_letter_num);
			$page_height=$page_width;
			$system_width=$page_width;
			$system_height=$page_height;

		}else if($len>6 && $len<=9){
			$word_letter_num=3;

			$jagan=$letter_width/10;
			$line_height=$letter_width+($jagan*2);
			$outline=10;
			$page_width=(($letter_width+20)*$word_letter_num)+(($jagan+10)*$word_letter_num);
			$page_height=$page_width;
			$system_width=$page_width;
			$system_height=$page_height;

		}else if($len>4 && $len<=6){
			$word_letter_num=3;

			$jagan=$letter_width/10;
			$line_height=$letter_width+($jagan*2);
			$outline=10;
			$page_width=(($letter_width+20)*$word_letter_num)+(($jagan+10)*$word_letter_num);
			$page_height=$page_width;
			$system_width=$page_width;
			$system_height=$page_height;

		}else if($len==4){
			$word_letter_num=2;

			$jagan=$letter_width/10;
			$line_height=$letter_width+($jagan*2);
			$outline=10;
			$page_width=(($letter_width+20)*$word_letter_num)+(($jagan+10)*$word_letter_num);
			$page_height=$page_width;
			$system_width=$page_width;
			$system_height=$page_height;

		}else if($len==3){
			$word_letter_num=3;

			$jagan=$letter_width/10;
			$line_height=$letter_width+($jagan*2);
			$outline=10;
			$page_width=(($letter_width+20)*$word_letter_num)+(($jagan+10)*$word_letter_num);
			$page_height=$page_width;
			$system_width=$page_width/2;
			$system_height=$page_height;

		}else if($len==2){
			$word_letter_num=2;

			$jagan=$letter_width/10;
			$line_height=$letter_width+($jagan*2);
			$outline=10;
			$page_width=(($letter_width+20)*$word_letter_num)+(($jagan+10)*$word_letter_num);
			$page_height=$page_width;
			$system_width=$page_width/2;
			$system_height=$page_height;

		}else if($len==1){
			$word_letter_num=1;

			$jagan=$letter_width/10;
			$line_height=$letter_width+($jagan*2);
			$outline=10;
			$page_width=(($letter_width+20)*$word_letter_num)+(($jagan+10)*$word_letter_num);
			$page_height=$page_width;
			$system_width=$page_width;
			$system_height=$page_height;
		}

		$im = imagecreatetruecolor($system_width, $system_height);
		$red = imagecolorallocate($im, 200, 0, 0);
		$black = imagecolorallocate($im, 0, 0, 0);
		$white = imagecolorallocate($im, 255, 255, 255);
		$font = $_SERVER['DOCUMENT_ROOT'].'/fonts/hkinsoukk.ttf';

		if($len>9 && $len<=12){
			if($char_array[10]==''){ $char_array[10]='　'; }
			if($char_array[11]==''){ $char_array[11]='　'; }
			$text1=$char_array[8].$char_array[4].$char_array[0];
			$this->imagettftextSp($im, $letter_width, 0, 0, $line_height, $red, $font, $text1, $jagan);
			$text2=$char_array[9].$char_array[5].$char_array[1];
			$this->imagettftextSp($im, $letter_width, 0, 0, $line_height*2+$jagan, $red, $font, $text2, $jagan);
			$text3=$char_array[10].$char_array[6].$char_array[2];
			$this->imagettftextSp($im, $letter_width, 0, 0, $line_height*3+$jagan*2, $red, $font, $text3, $jagan);
			$text4=$char_array[11].$char_array[7].$char_array[3];
			$this->imagettftextSp($im, $letter_width, 0, 0, $line_height*4+$jagan*3, $red, $font, $text4, $jagan);

			$im2 = imagecreatetruecolor($system_width, $system_height);
			imagecopyresized($im2, $im, 25, 20, 0, 0, $system_width, $system_height, $system_width-120, $system_height+20);
			$im=$im2;
			$return_width=75;
			$return_height=75;


		}else if($len>6 && $len<=9){
			if($char_array[7]==''){ $char_array[7]='　'; }
			if($char_array[8]==''){ $char_array[8]='　'; }
			$text1=$char_array[6].$char_array[3].$char_array[0];
			$this->imagettftextSp($im, $letter_width, 0, 0, $line_height, $red, $font, $text1, $jagan);
			$text2=$char_array[7].$char_array[4].$char_array[1];
			$this->imagettftextSp($im, $letter_width, 0, 0, $line_height*2+$jagan, $red, $font, $text2, $jagan);
			$text3=$char_array[8].$char_array[5].$char_array[2];
			$this->imagettftextSp($im, $letter_width, 0, 0, $line_height*3+$jagan*2, $red, $font, $text3, $jagan);

			$im2 = imagecreatetruecolor($system_width, $system_height);
			imagecopyresized($im2, $im, 15, 15, 0, 0, $system_width, $system_height, $system_width+15, $system_height+15);
			$im=$im2;
			$return_width=60;
			$return_height=60;

		}else if($len>4 && $len<=6){
			if($char_array[4]==''){ $char_array[4]='　'; }
			if($char_array[5]==''){ $char_array[5]='　'; }
			$text1=$char_array[3].$char_array[0];
			$this->imagettftextSp($im, $letter_width, 0, 0, $line_height, $red, $font, $text1, $jagan);
			$text2=$char_array[4].$char_array[1];
			$this->imagettftextSp($im, $letter_width, 0, 0, $line_height*2+$jagan, $red, $font, $text2, $jagan);
			$text3=$char_array[5].$char_array[2];
			$this->imagettftextSp($im, $letter_width, 0, 0, $line_height*3+$jagan*2, $red, $font, $text3, $jagan);

			$im2 = imagecreatetruecolor($system_width, $system_height);
			imagecopyresized($im2, $im, 15, 15, 0, 0, $system_width, $system_height, $system_width-130, $system_height+15);
			$im=$im2;
			$return_width=55;
			$return_height=55;

		}else if($len==4){
			if($char_array[3]==''){ $char_array[3]='　'; }
			$text1=$char_array[2].$char_array[0];
			$this->imagettftextSp($im, $letter_width, 0, 0, $line_height, $red, $font, $text1, $jagan);
			$text2=$char_array[3].$char_array[1];
			$this->imagettftextSp($im, $letter_width, 0, 0, $line_height*2+$jagan, $red, $font, $text2, $jagan);

			$im2 = imagecreatetruecolor($system_width, $system_height);
			imagecopyresized($im2, $im, 15, 15, 0, 0, $system_width, $system_height, $system_width+22, $system_height+22);
			$im=$im2;
			$return_width=50;
			$return_height=50;

		}else if($len==3){
			$text1=$char_array[0];
			$this->imagettftextSp($im, $letter_width, 0, 0, $line_height, $red, $font, $text1, $jagan);
			$text2=$char_array[1];
			$this->imagettftextSp($im, $letter_width, 0, 0, $line_height*2+$jagan, $red, $font, $text2, $jagan);
			$text3=$char_array[2];
			$this->imagettftextSp($im, $letter_width, 0, 0, $line_height*3+$jagan*2, $red, $font, $text3, $jagan);

			$im2 = imagecreatetruecolor($system_width, ($system_height-($system_height/3)));
			imagecopyresized($im2, $im, 15, 15, 0, 0, $system_width, ($system_height-($system_height/3)), $system_width-55, $system_height+35);
			$im=$im2;
			$return_width=30;
			$return_height=45;

		}else if($len==2){
			$text1=$char_array[0];
			$this->imagettftextSp($im, $letter_width, 0, 0, $line_height, $red, $font, $text1, $jagan);
			$text2=$char_array[1];
			$this->imagettftextSp($im, $letter_width, 0, 0, $line_height*2+$jagan, $red, $font, $text2, $jagan);

			$im2 = imagecreatetruecolor($system_width, ($system_height-($system_height/3)));
			imagecopyresized($im2, $im, 15, 15, 0, 0, $system_width, ($system_height-($system_height/3)), $system_width+30, $system_height+40);
			$im=$im2;

			$return_width=25;
			$return_height=40;

		}else if($len==1){
			$text1=$char_array[0];
			$this->imagettftextSp($im, $letter_width, 0, 0, $line_height, $red, $font, $text1, $jagan);

			$im2 = imagecreatetruecolor($system_width, ($system_height));
			imagecopyresized($im2, $im, 15, 15, 0, 0, $system_width, ($system_height), $system_width+30, $system_height+35);
			$im=$im2;

			$return_width=30;
			$return_height=30;
		}
		imagesetthickness($im, 20);
		imageline($im, 0, 0, 0, imagesy($im), $red);
		imageline($im, imagesx($im)-1, 0, imagesx($im)-1, imagesy($im), $red);
		imagesetthickness($im, 20);
		imageline($im, 0, 0, imagesx($im), 0, $red);
		imageline($im, 0, imagesy($im)-1, imagesx($im), imagesy($im)-1, $red);
		if($stamptest!='yes'){
			imagecolortransparent($im, $black);
		}

		ob_start();
		imagepng($im,$aim);
		imagedestroy($im);
		$adata = ob_get_contents(); // 記録結果を変数に代入
		ob_end_clean(); // 記録終了

		if($stamptest=='yes'){
			header('Content-Type: image/png');echo $adata;exit;
		}
		$ret['data']=$adata;
		$ret['page_width']=$return_width;
		$ret['page_height']=$return_height;
		return $ret;
	}

	public function make_imagetostamp($image){
		$finfo=getimagesize($image);
		if(strstr($finfo['mime'],'png')){
			$im=imagecreatefrompng($image);
		}else if(strstr($finfo['mime'],'gif')){
			$im=imagecreatefromgif($image);
		}

		$red = imagecolorallocate($im, 200, 0, 0);
		$black = imagecolorallocate($im, 0, 0, 0);
		$white = imagecolorallocate($im, 255, 255, 255);
		imagecolortransparent($im, $white);

		imagefilter($im, IMG_FILTER_COLORIZE, 200, 0, 0);

		imagepng($im,$image.".png");
		imagedestroy($im);
	}


	public function estimatepdfviewAction(){
		$config=$this->getServiceLocator()->get('config');
		$this->layout()->setVariables(array('config'=>$config));
		$tbl=$this->getServiceLocator()->get('OrderTable');
		$q=$this->params()->fromQuery();
		$p=$this->params()->fromPost();

		$metaInfo=array();
		$this->layout()->setVariables($metaInfo);
		$this->layout()->pagename='order';

		$vm=new ViewModel();
		$vm->config=$config;
		$qq=[];
		foreach($q as $qk=> $qv){
			$qv=strip_tags(stripslashes(str_replace("'","`",$qv)));
			$qq[$qk]=$qv;
		}
		$vm->q=$qq;
		$vdata=$tbl->getEstimateInfo($q);
		$vm->data=$vdata;

		if($p['email_title']!=''){
			$params['fromemail']=$p['sender_email'];
			$params['email']=$p['receiver_email'];
			$params['title']=$p['email_title'];
			$params['skin_template']=$p['email_contents'];
			if($this->sendEmailTEXT($params)){
				$tbl->setEstimateStatus($q['idx'],"mail_sended");
				header('Content-Type: text/html; charset=utf-8');
				echo "<script type='text/javascript'>alert('送信しました。');location.href='/order/estimateview?estimate_idx=".$q['idx']."';</script>";
				exit;
			}
		}
        $vm->setTemplate("order/estimate/pdfview");
		return $vm;
	}






	public function orderwriteAction(){
		$config=$this->getServiceLocator()->get('config');
		$this->layout()->setVariables(array('config'=>$config));
		$tbl=$this->getServiceLocator()->get('OrderTable');
		$q=$this->params()->fromQuery();
		$p=$this->params()->fromPost();


		$metaInfo=array();
		$this->layout()->setVariables($metaInfo);
		$this->layout()->pagename='order';

		$vm=new ViewModel();
		$vm->config=$config;
		$qq=[];
		foreach($q as $qk=> $qv){
			$qv=strip_tags(stripslashes(str_replace("'","`",$qv)));
			$qq[$qk]=$qv;
		}
		$vm->q=$qq;

		if($qq['contract_idx']!=''){
			$qq['order_idx']=$qq['contract_idx'];
			$vm->estimatedata=$tbl->getEstimateInfo($qq);
			$vm->contractdata=$tbl->getContractInfo($qq);
			$vm->neworderseq=$tbl->getOrderSeq($qq);
			$qq['order_idx']=$vm->contractdata['project_idx'];
			$vm->projectdata=$tbl->getProjectInfo($qq);
			$qq['order_idx']=$vm->projectdata['client_idx'];
			$vm->clientdata=$tbl->getPartnerInfo($qq);

		}

		if($qq['idx']!=''){
			$vm->data=$tbl->getOrderInfo($qq);
			$qq['idx']=$vm->data['contract_idx'];
			$vm->contractdata=$tbl->getContractInfo($qq);
			$vm->neworderseq=$tbl->getOrderSeq($qq);
			$qq['order_idx']=$vm->contractdata['project_idx'];
			$vm->projectdata=$tbl->getProjectInfo($qq);
			$qq['order_idx']=$vm->projectdata['client_idx'];
			$vm->clientdata=$tbl->getPartnerInfo($qq);
		}

		if($p['order_code']!=''){
			$idx=$tbl->saveOrderInfo($p);
			if(!$idx){
				header('Content-Type: text/html; charset=utf-8');
				echo "<script type='text/javascript'>alert('登録失敗しました。\\n\\n管理者に問い合わせしてください。');history.go(-1);</script>";
				exit;
			}else{
				header('Content-Type: text/html; charset=utf-8');
				echo "<script type='text/javascript'>alert('登録しました。');location.href='/order/orderview?idx=".$idx."';</script>";
				exit;
			}
		}
		
		if($vm->contractdata['idx']==''){
			header('Content-Type: text/html; charset=utf-8');
			echo "<script type='text/javascript'>alert('契約情報が見付かれません。\\n\\n正常なリンクをクリックしてください。');history.go(-1);</script>";
			exit;
		}
		$vm->setTemplate("order/order/write");
		return $vm;
	}


	public function orderpdfviewAction(){
		$config=$this->getServiceLocator()->get('config');
		$this->layout()->setVariables(array('config'=>$config));
		$tbl=$this->getServiceLocator()->get('OrderTable');
		$q=$this->params()->fromQuery();
		$p=$this->params()->fromPost();

		$metaInfo=array();
		$this->layout()->setVariables($metaInfo);
		$this->layout()->pagename='order';

		$vm=new ViewModel();
		$vm->config=$config;
		$qq=[];
		foreach($q as $qk=> $qv){
			$qv=strip_tags(stripslashes(str_replace("'","`",$qv)));
			$qq[$qk]=$qv;
		}
		$vm->q=$qq;
		$vdata=$tbl->getOrderInfo($q);
		$vm->data=$vdata;

		if($p['email_title']!=''){
			$params['fromemail']=$p['sender_email'];
			$params['email']=$p['receiver_email'];
			$params['title']=$p['email_title'];
			$params['skin_template']=$p['email_contents'];
			if($this->sendEmailTEXT($params)){
				$tbl->setOrderStatus($q['idx'],"mail_sended");
				header('Content-Type: text/html; charset=utf-8');
				echo "<script type='text/javascript'>alert('送信しました。');location.href='/order/orderview?order_idx=".$q['idx']."';</script>";
				exit;
			}
		}
        $vm->setTemplate("order/order/pdfview");
		return $vm;
	}

	public function orderpdfAction(){
		$config=$this->getServiceLocator()->get('config');
		$this->layout()->setVariables(array('config'=>$config));
		$tbl=$this->getServiceLocator()->get('OrderTable');
		$q=$this->params()->fromQuery();

		$data=$tbl->getOrderInfo($q);
		if($data['order_code']==''){
			exit;
		}
		$html=file_get_contents($_SERVER['DOCUMENT_ROOT'].'/../data/order_form/order.phtml');

		if($data['client_type']=='BP'){
			$data['partner_type']="御中";
		}else{
			$data['partner_type']="様";
		}

		$data['default_price']=number_format($data['default_price']);
		$data['deduction_price']=number_format($data['deduction_price']);
		$data['excess_price']=number_format($data['excess_price']);

		$en=explode("_!_",$data['engineer_name']);
		$eds=explode("_!_",$data['engineer_date_start']);
		$ede=explode("_!_",$data['engineer_date_end']);
		$epr=explode("_!_",$data['engineer_price']);
		$epe=explode("_!_",$data['engineer_percent']);
		$etp=explode("_!_",$data['engineer_total_price']);

		$t1=explode("{{while_engineer_start}}",$html);
		$t2=explode("{{while_engineer_end}}",$t1[1]);
		$tx=$t2[0];
		$txxx=''; $tot=0;
		for($i=0;$i<10;$i++){
			if($en[$i]!=''){
				$tnew=$tx;
				$tnew=str_replace("{{engineer_name}}",$en[$i],$tnew);
				$tnew=str_replace("{{engineer_date_start}}",$eds[$i],$tnew);
				$tnew=str_replace("{{engineer_date_end}}",$ede[$i],$tnew);
				$tnew=str_replace("{{engineer_price}}","¥".number_format($epr[$i]),$tnew);
				$tnew=str_replace("{{engineer_percent}}",($epe[$i]),$tnew);
				$tnew=str_replace("{{engineer_total_price}}","¥".number_format($etp[$i]),$tnew);
				$txxx.=$tnew;
				$tot+=$etp[$i];
			}
			if($en[$i]=='' && $i<4){
				$tnew=$tx;
				$tnew=str_replace("{{engineer_name}}","",$tnew);
				$tnew=str_replace("{{engineer_date_start}}","",$tnew);
				$tnew=str_replace("{{engineer_date_end}}","",$tnew);
				$tnew=str_replace("{{engineer_price}}","",$tnew);
				$tnew=str_replace("{{engineer_percent}}","",$tnew);
				$tnew=str_replace("{{engineer_total_price}}","",$tnew);
				$txxx.=$tnew;
			}
		}
		$html=str_replace("{{while_engineer_start}}".$tx."{{while_engineer_end}}",$txxx,$html);
//		$html=$t1[0].$txxx.$t2[1];
		$data['total_before_tax']=number_format($tot);
		$data['tax']=number_format($tot/10);
		$data['total_amount']=number_format($tot/10+$tot);

		$data['receiver_kakunin_image']='';
		$data['sender_kakunin_image']='';

		$data['sender_kakunin_image']='';
		if($q['stamptest']=='yes'){
			echo "<body style='background-color:white;text-align:center;vertical-align:middle;'><img src='/order/estimatepdf?idx=".$q['idx']."&stamptestrun=yes'/>";exit;
		}

		if($data['client_type']=='B'){
			$data['receiver_name']=$config['corp']['name'];
			$data['receiver_type']="御中";
			$data['receiver_address1']=$config['corp']['address1'];
			$data['receiver_address2']=$config['corp']['address2'];
			if($config['corp']['tel']!='' || $config['corp']['fax']!=''){
				$data['receiver_tel']="TEL : ";
			}
			if($config['corp']['tel']!=''){
				$data['receiver_tel'].=$config['corp']['tel'];
			}
			if($config['corp']['fax']!=''){
				if($config['corp']['tel']!=''){
					$data['receiver_fax'].=" &nbsp; ";
				}
				$data['receiver_fax'].="FAX : ".$config['corp']['fax'];
			}


			$data['sender_name']=$data['partner_name'];
			if($data['client_type']=='BP'){
				$data['sender_type']="御中";
			}else{
				$data['sender_type']="様";
			}
			$data['sender_address1']=$data['partner_address1'];
			$data['sender_address2']=$data['partner_address2'];
			$data['sender_tel']='';
			if($data['partner_tel']!='' || $data['partner_fax']!=''){
				$data['sender_tel']="TEL : ";
			}
			if($data['partner_tel']!=''){
				$data['sender_tel']=$data['partner_tel'];
			}
			$data['sender_fax']='';
			if($data['partner_fax']!=''){
				if($data['partner_tel']!=''){
					$data['sender_fax'].=" &nbsp; ";
				}
				$data['sender_fax'].="FAX : ".$data['partner_fax'];
			}

			$stamptest=$q['stamptestrun'];
			$adata=$this->make_stamp($config['corp']['name'],100,100,$stamptest);
			$image_data = 'data:image/png' . ';base64,' . base64_encode($adata['data']);
			$data['receiver_kakunin_image']="<img style='position:absolute;right:-10px;top:60px;width:".($adata['page_width'])."px;height:".($adata['page_height'])."px;' src=\"".$image_data."\"/>";

			if($data['email_signature']=='t'){
				$adata=$this->make_stamp($data['email_signature_text'],100,100);
				$image_data = 'data:image/png' . ';base64,' . base64_encode($adata['data']);
				$data['sender_kakunin_image']="<img style='position:absolute;right:0px;top:-10px;width:".($adata['page_width'])."px;height:".($adata['page_height'])."px;' src=\"".$image_data."\"/>";
			}else if($data['email_signature']=='f'){
				$filename=$_SERVER['DOCUMENT_ROOT'].'/..'.$data['email_signature_filename'];
				$this->make_imagetostamp($filename);
				$fileinfo=getimagesize($filename);
				$adata=file_get_contents($filename.".png");
				$max_width=80;
				if($max_width<=$fileinfo[0]){
					$fwidth=$max_width;
				}else{
					$fwidth=$fileinfo[0];
				}
				$fheight=$fileinfo[1]*($fwidth/$fileinfo[0]);
				$image_data = 'data:image/png' . ';base64,' . base64_encode($adata);
				$data['sender_kakunin_image']="<img style='position:absolute;right:0px;top:-".($fwidth-($fwidth/2))."px;width:".($fwidth)."px;height:".($fheight)."px;' src=\"".$image_data."\"/>";
			}

		}else{
			$data['receiver_name']=$data['partner_name'];
			if($data['client_type']=='BP'){
				$data['receiver_type']="御中";
			}else{
				$data['receiver_type']="様";
			}
			$data['receiver_address1']=$data['partner_address1'];
			$data['receiver_address2']=$data['partner_address2'];
			if($data['partner_tel']!='' || $data['partner_fax']!=''){
				$data['receiver_tel']="TEL : ";
			}
			if($data['partner_tel']!=''){
				$data['receiver_tel'].=$data['partner_tel'];
			}
			if($data['partner_fax']!=''){
				if($data['partner_tel']!=''){
					$data['receiver_fax'].=" &nbsp; ";
				}
				$data['receiver_fax'].="FAX : ".$data['partner_fax'];
			}


			$data['sender_name']=$config['corp']['name'];
			$data['sender_type']="御中";
			$data['sender_address1']=$config['corp']['address1'];
			$data['sender_address2']=$config['corp']['address2'];
			if($config['corp']['tel']!='' || $config['corp']['fax']!=''){
				$data['sender_tel']="TEL : ";
			}
			if($config['corp']['tel']!=''){
				$data['sender_tel'].=$config['corp']['tel'];
			}
			if($config['corp']['fax']!=''){
				if($config['corp']['tel']!=''){
					$data['sender_fax'].=" &nbsp; ";
				}
				$data['sender_fax'].="FAX : ".$config['corp']['fax'];
			}


			if($data['email_signature']=='t'){
				$adata=$this->make_stamp($data['email_signature_text'],100,100);
				$image_data = 'data:image/png' . ';base64,' . base64_encode($adata['data']);
				$data['receiver_kakunin_image']="<img style='position:absolute;right:0px;top:-10px;width:".($adata['page_width'])."px;height:".($adata['page_height'])."px;' src=\"".$image_data."\"/>";
			}else if($data['email_signature']=='f'){
				$filename=$_SERVER['DOCUMENT_ROOT'].'/..'.$data['email_signature_filename'];
				$this->make_imagetostamp($filename);
				$fileinfo=getimagesize($filename);
				$adata=file_get_contents($filename.".png");
				$max_width=80;
				if($max_width<=$fileinfo[0]){
					$fwidth=$max_width;
				}else{
					$fwidth=$fileinfo[0];
				}
				$fheight=$fileinfo[1]*($fwidth/$fileinfo[0]);
				$image_data = 'data:image/png' . ';base64,' . base64_encode($adata);
				$data['receiver_kakunin_image']="<img style='position:absolute;right:0px;top:-".($fwidth-($fwidth/2))."px;width:".($fwidth)."px;height:".($fheight)."px;' src=\"".$image_data."\"/>";
			}
			$stamptest=$q['stamptestrun'];
			$adata=$this->make_stamp($config['corp']['name'],100,100,$stamptest);
			$image_data = 'data:image/png' . ';base64,' . base64_encode($adata['data']);
			$data['sender_kakunin_image']="<img style='position:absolute;right:-10px;top:60px;width:".($adata['page_width'])."px;height:".($adata['page_height'])."px;' src=\"".$image_data."\"/>";
		}

		$aecho='';
		foreach($data as $k => $v){
			if($k=='trust_charges'){
				$v=number_format($v);
			}
			if(strstr($html,"{{".$k."}}")){
				$html=str_replace("{{".$k."}}",nl2br($v),$html);
			}else{
				$aecho.= ($k.":".$v."<Br/>");
			}
		}

		$filename="Order"."_"."".$data['order_code'].".pdf";
//		if(!is_file($_SERVER['DOCUMENT_ROOT'] . "/../data/order/order/".$filename)){
			$dompdf = new Dompdf();
			$dompdf->set_option('defaultMediaType', 'all');
			$dompdf->set_option('isFontSubsettingEnabled', true);
			$dompdf->loadHtml($html, 'UTF-8');
			$dompdf->render();
			if(!is_dir($_SERVER['DOCUMENT_ROOT'] . "/../data/order")){
				mkdir($_SERVER['DOCUMENT_ROOT'] . "/../data/order");
			}
			if(!is_dir($_SERVER['DOCUMENT_ROOT'] . "/../data/order/order")){
				mkdir($_SERVER['DOCUMENT_ROOT'] . "/../data/order/order");
			}
			$f = fopen($_SERVER['DOCUMENT_ROOT'] . "/../data/order/order/".$filename ,'w+');
			fwrite($f, $dompdf->output( array("compress" => 0)));
			fclose($f);
//		}


		$fileOpen = fopen($_SERVER['DOCUMENT_ROOT'] . "/../data/order/order/".$filename, "r");
		$contents='';
		if($fileOpen){
			while(!feof($fileOpen)){
			    $contents.= fgets($fileOpen);
			}
			fclose($fileOpen);
		}
		$contentsChange=($contents);
		$filename="注文書「株式会社ジエンジサービス」".$data['order_name']."(".$data['order_code'].").pdf";
		$viewModel = new ViewModel(array(
			'filename' => $filename,
			'contents' => $contentsChange,
		));

		header('Pragma: public');
		header('Expires: 0');
		header('Content-Type: application/pdf');
		header('Content-Description: File Transfer');
		header('Content-Disposition: inline; filename="'.$filename.'"');
		header('Content-Transfer-Encoding: binary');
		header('Cache-Control: must-revalidate, post-check=0, pre-check=0');
		header('Content-Length' . sizeof($contentsChange));
		ob_clean();
		flush();
		echo $contentsChange;

	}

	public function orderviewAction(){
		$config=$this->getServiceLocator()->get('config');
		$this->layout()->setVariables(array('config'=>$config));
		$tbl=$this->getServiceLocator()->get('OrderTable');
		$q=$this->params()->fromQuery();
		$p=$this->params()->fromPost();

		$metaInfo=array();
		$this->layout()->setVariables($metaInfo);
		$this->layout()->pagename='order';

		$vm=new ViewModel();
		$vm->config=$config;
		$qq=[];
		foreach($q as $qk=> $qv){
			$qv=strip_tags(stripslashes(str_replace("'","`",$qv)));
			$qq[$qk]=$qv;
		}
		$vm->q=$qq;

		$vdata=$tbl->getOrderInfo($q);
		$vm->data=$vdata;

        $vm->setTemplate("order/order/view");
		return $vm;
	}





















	public function sendEmailTEXT($params,$fake=''){
		$config=$this->getServiceLocator()->get('config');
		$this->layout()->setVariables(array('config'=>$config));

		mb_internal_encoding ("ISO-2022-JP"); 
		$content = $params['skin_template'];
		$bodyPart = new \Zend\Mime\Message();


		if($params['fromemail']==''){
            $params['fromemail']=$config['support_email'];
		}
        $params['fromemail']=$config['support_email'];
		if($params['fromname']==''){
			$params['fromname']='G&GService Management System';
		}else{
			$params['fromname']=mb_encode_mimeheader($params['fromname']);
		}

		$charset = "UTF-8";
		$headers['MIME-Version']		= "1.0";
		$headers['Content-Type']		= "text/plain; charset=".$charset;
		$headers['Content-Transfer-Encoding'] = "base64";

		$body= base64_encode($content);

		$mail = new \Zend\Mail\Message();
		$mail->setBody($body);
		$mail->setFrom($params['fromemail'],$params['fromname']);
		$mail->setTo($params['email'],'');
		$mail->setSubject("=?iso-2022-jp?B?".base64_encode(mb_convert_encoding($params['title'],"JIS","UTF-8"))."?=");

		foreach($headers as $k => $v){
			$mail->getHeaders()->addHeaderLine($k,$v);
		}

		$smtpOptions = new \Zend\Mail\Transport\SmtpOptions();
		// Setup SMTP transport using LOGIN authentication
		$transport = new SmtpTransport();
		$options   = new SmtpOptions(array(
		    'name'              => 'mail.gngs.co.jp',
		    'host'              => 'mail.gngs.co.jp',
		    'port'				=> '587',
		    'connection_class'  => 'login',
		    'connection_config' => array(
		        'username' => 'goms@gngs.co.jp',
		        'password' => 'Gngservice1234!',
		    ),
		));
		$transport = new \Zend\Mail\Transport\Smtp($options);
		$transport->send($mail);
//		echo "<pre>";print_r($transport);exit;
		return $transport;
	}




























































	public function ordersAction(){
		$config=$this->getServiceLocator()->get('config');
		$this->layout()->setVariables(array('config'=>$config));
		$tbl=$this->getServiceLocator()->get('OrderTable');
		$q=$this->params()->fromQuery();

		$metaInfo=array();
		$this->layout()->setVariables($metaInfo);
		$this->layout()->pagename='order';
		$vm=new ViewModel();
		$vm->config=$config;
		$qq=[];
		foreach($q as $qk=> $qv){
			$qv=strip_tags(stripslashes(str_replace("'","`",$qv)));
			$qq[$qk]=$qv;
		}
		$vm->q=$qq;

		$vm->orderlist=$tbl->getOrderList($q);
        $vm->orderlist->setCurrentPageNumber((int) $this->params()->fromQuery('page', 1));
        $vm->orderlist->setItemCountPerPage(15);
        $vm->setTemplate("order/index/order");
		return $vm;
	}









	public function estimateAction(){
		$config=$this->getServiceLocator()->get('config');
		$this->layout()->setVariables(array('config'=>$config));
		$tbl=$this->getServiceLocator()->get('OrderTable');
		$q=$this->params()->fromQuery();
		$p=$this->params()->fromPost();


		$metaInfo=array();
		$this->layout()->setVariables($metaInfo);
		$this->layout()->pagename='order';

		$vm=new ViewModel();
		$vm->config=$config;
		$qq=[];
		foreach($q as $qk=> $qv){
			$qv=strip_tags(stripslashes(str_replace("'","`",$qv)));
			$qq[$qk]=$qv;
		}
		$vm->q=$qq;

		$vm->data=$tbl->getOrderInfo($q);
		if($vm->data['main']['idx']==''){
			header('Content-Type: text/html; charset=utf-8');
			echo "<script type='text/javascript'>alert('契約情報が見付かれません。\\n\\n正常なリンクをクリックしてください。');history.go(-1);</script>";
			exit;
		}
		$vm->setTemplate("order/estimate/view");
		return $vm;
	}











	public function orderwritedetailAction(){
		$config=$this->getServiceLocator()->get('config');
		$this->layout()->setVariables(array('config'=>$config));
		$tbl=$this->getServiceLocator()->get('OrderTable');
		$q=$this->params()->fromQuery();
		$p=$this->params()->fromPost();

		if($p['manager_name_kanji_sei']!=''){
			$idx=$tbl->saveOrderContractInformation($p);
			if(!$idx){
				header('Content-Type: text/html; charset=utf-8');
				echo "<script type='text/javascript'>alert('登録失敗しました。\\n\\n管理者に問い合わせしてください。');history.go(-1);</script>";
				exit;
			}else{
				header('Content-Type: text/html; charset=utf-8');
				echo "<script type='text/javascript'>alert('登録しました。');location.href='/order/masterbpview?idx=".$idx."';</script>";
				exit;
			}
		}
		$metaInfo=array();
		$this->layout()->setVariables($metaInfo);
		$this->layout()->pagename='order';

		$vm=new ViewModel();
		$vm->config=$config;
		$qq=[];
		foreach($q as $qk=> $qv){
			$qv=strip_tags(stripslashes(str_replace("'","`",$qv)));
			$qq[$qk]=$qv;
		}
		$vm->q=$qq;

		$vdata=$tbl->getBaseContractInfo($q);
		$vm->data=$vdata;

        $vm->setTemplate("order/index/writequot");

		return $vm;
	}


























	public function masterwritereviewAction(){
		$config=$this->getServiceLocator()->get('config');
		$this->layout()->setVariables(array('config'=>$config));
		$tbl=$this->getServiceLocator()->get('OrderTable');
		$q=$this->params()->fromQuery();
		$p=$this->params()->fromPost();

		if($p['review_contract_name']!=''){
			$idx=$tbl->saveOrderReviewInformation($p);
			if(!$idx){
				header('Content-Type: text/html; charset=utf-8');
				echo "<script type='text/javascript'>alert('登録失敗しました。\\n\\n管理者に問い合わせしてください。');history.go(-1);</script>";
				exit;
			}else{
				header('Content-Type: text/html; charset=utf-8');
				echo "<script type='text/javascript'>alert('登録しました。');location.href='/order/masterbpview?idx=".$idx."';</script>";
				exit;
			}
		}
		$metaInfo=array();
		$this->layout()->setVariables($metaInfo);
		$this->layout()->pagename='order';

		$vm=new ViewModel();
		$vm->config=$config;
		$qq=[];
		foreach($q as $qk=> $qv){
			$qv=strip_tags(stripslashes(str_replace("'","`",$qv)));
			$qq[$qk]=$qv;
		}
		$vm->q=$qq;

		$vdata=$tbl->getBaseReviewInfo($q);
		$vm->data=$vdata;
        $vm->setTemplate("order/masterbp/writereview");
		return $vm;
	}



	public function masterwritebaseAction(){
		$config=$this->getServiceLocator()->get('config');
		$this->layout()->setVariables(array('config'=>$config));
		$tbl=$this->getServiceLocator()->get('OrderTable');
		$q=$this->params()->fromQuery();
		$p=$this->params()->fromPost();

		if($p['employeer_category']!=''){
			$idx=$tbl->saveOrderDefaultInformation($p);
			if(!$idx){
				header('Content-Type: text/html; charset=utf-8');
				echo "<script type='text/javascript'>alert('登録失敗しました。\\n\\n管理者に問い合わせしてください。');history.go(-1);</script>";
				exit;
			}else{
				header('Content-Type: text/html; charset=utf-8');
				echo "<script type='text/javascript'>alert('登録しました。');location.href='/order/masterbpview?idx=".$idx."';</script>";
				exit;
			}
		}

		$metaInfo=array();
		$this->layout()->setVariables($metaInfo);
		$this->layout()->pagename='order';

		$vm=new ViewModel();
		$vm->config=$config;
		$qq=[];
		foreach($q as $qk=> $qv){
			$qv=strip_tags(stripslashes(str_replace("'","`",$qv)));
			$qq[$qk]=$qv;
		}
		$vm->q=$qq;

		$vdata=$tbl->getBaseInfo($q);
		$vm->data=$vdata;
        $vm->setTemplate("order/masterbp/writebase");
		return $vm;
	}





	public function masterbpAction(){
		$config=$this->getServiceLocator()->get('config');
		$this->layout()->setVariables(array('config'=>$config));
		$tbl=$this->getServiceLocator()->get('OrderTable');
		$q=$this->params()->fromQuery();

		$metaInfo=array();
		$this->layout()->setVariables($metaInfo);
		$this->layout()->pagename='order';
		$vm=new ViewModel();
		$vm->config=$config;
		$qq=[];
		foreach($q as $qk=> $qv){
			$qv=strip_tags(stripslashes(str_replace("'","`",$qv)));
			$qq[$qk]=$qv;
		}
		$vm->q=$qq;
		$vm->orderlist=$tbl->getBaseList($q);
        $vm->orderlist->setCurrentPageNumber((int) $this->params()->fromQuery('page', 1));
        $vm->orderlist->setItemCountPerPage(15);

        $vm->setTemplate("order/masterbp/index");

		return $vm;
	}



	public function masterbpviewAction(){
		$config=$this->getServiceLocator()->get('config');
		$this->layout()->setVariables(array('config'=>$config));
		$tbl=$this->getServiceLocator()->get('OrderTable');
		$q=$this->params()->fromQuery();
		$p=$this->params()->fromPost();


		switch($p['act']){
			case 'contract_file_upload':
				$f=$this->params()->fromFILES();
				if($f['file']['error']=='0' && $f['file']['size']!=''){
					if(strstr(strtolower($f['file']['type']),'pdf')){
						@mkdir($_SERVER['DOCUMENT_ROOT'].'/../data/upload');
						@mkdir($_SERVER['DOCUMENT_ROOT'].'/../data/upload/order');
						@mkdir($_SERVER['DOCUMENT_ROOT'].'/../data/upload/order/contract_file');
						@mkdir($_SERVER['DOCUMENT_ROOT'].'/../data/upload/order/contract_file/'.$p['base_idx']);
						$basename="/upload/order/contract_file/".$p['base_idx']."/".$p['base_idx']."_".date("YmdHis").".pdf";
						$fname=$_SERVER['DOCUMENT_ROOT'].'/../data/'.$basename;
						$filename=$f['file']['name'];
						move_uploaded_file($f['file']['tmp_name'], $fname);
						if($tbl->saveContractFileInfo($p['base_idx'],$basename,$filename,$f['file']['size'])){
							echo '{"result":"upload_ok","filename":"'.$basename.'"}';
						}else{
							echo '{"result":"error_upload"}';
						}
					}else{
						echo '{"result":"error_type"}';
					}
				}else{
					echo '{"result":"error_upload"}';
				}
				exit;
				break;
			case 'delete_pdf_files':
				$orderinfo=$tbl->getBaseInfo($p);
				$finfo=explode("\n",$orderinfo['main']['contract_file_'.$p['idx_num']]);
				@unlink($_SERVER['DOCUMENT_ROOT'].'/../data/'.$finfo[0]);
				if($tbl->deletePdfFileInfo($p['base_idx'],$p['idx_num'])){
					echo '{"result":"delete_success"}';
				}else{
					echo '{"result":"error_anyway"}';
				}
				exit;
				break;
		}

		$metaInfo=array();
		$this->layout()->setVariables($metaInfo);
		$this->layout()->pagename='order';

		$vm=new ViewModel();
		$vm->config=$config;
		$qq=[];
		foreach($q as $qk=> $qv){
			$qv=strip_tags(stripslashes(str_replace("'","`",$qv)));
			$qq[$qk]=$qv;
		}
		$vm->q=$qq;

		$vm->data=$tbl->getBaseInfo($q);
		if($vm->data['main']['idx']==''){
			header('Content-Type: text/html; charset=utf-8');
			echo "<script type='text/javascript'>alert('契約情報が見付かれません。\\n\\n正常なリンクをクリックしてください。');history.go(-1);</script>";
			exit;
		}

		$vm->setTemplate("order/masterbp/view");
		return $vm;
	}

}