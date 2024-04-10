<?php

namespace Custom;

use Zend\Mvc\Controller\AbstractActionController;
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

use Zend\View\Model\ViewModel;
use Zend\View\Model\JsonModel;
use Zend\Mvc\Controller\ActionController;

use Zend\Mail;
use Zend\Mime\Message as MimeMessage;
use Zend\Mime\Part as MimePart;
use Zend\Mail\Transport\Smtp as SmtpTransport;
use Zend\Mail\Transport\SmtpOptions;


class MailSender extends AbstractActionController
{

	public function __construct()
	{
        $this->config=\Custom\Session\UserFunc::getConfig();
        $dbArr=$this->config['db'];

		$this->SPEEDCHK=[];
		$this->query_start='';
	}



	public function mailsender($params){
		$mail_title=$params['title'];

		foreach($params as $key => $pa){
			$params['content']=str_replace("{{".$key."}}",$pa,$params['content']);
			$mail_title=str_replace("{{".$key."}}",$pa,$mail_title);
		}


		$params=array(
			'email'=>$params['to'],
			'title'=>$mail_title,
			'fromemail'=>'biz-support@gngs.co.jp',
			'content'=>$params['content'],
		);

		$this->layout()->setVariables(array('config'=>$config));

		mb_internal_encoding ("ISO-2022-JP"); 
		$content = $skin;
		$bodyPart = new \Zend\Mime\Message();
		$bodyMessage    = new \Zend\Mime\Part($params['content']);
		$bodyMessage->type='text/plain';
		$bodyMessage->charset='UTF-8';
		$body = new MimeMessage();
		$body->setParts(array($bodyMessage));

		$mail = new \Zend\Mail\Message();
		$mail->setBody($body);

		$mail->setFrom($params['fromemail'],$params['fromname']);
		$mail->setTo($params['email'],'');
		$mail->setSubject($params['title']);
//		$transport = new \Zend\Mail\Transport\Sendmail();
		$transport = new SmtpTransport();
		$options   = new SmtpOptions(array(
			'name'              => 'gngs.co.jp',
			'host'              => 'smtp.mail.us-east-1.awsapps.com',
			'port' => 465,
			'connection_class' => 'login',
			'connection_config' => array(
				'username' => 'biz-support@gngs.co.jp',
				'password' => 'GngService12321!',
				'ssl'=> 'ssl',
			),
		));
		$transport->setOptions($options);
		$transport->send($mail);

		return $transport;


	}



	public function mailsender2024($params){
		$mail_title=$params['title'];
		if(!isset($params['email'])){
			$params['email']='biz-support@gngs.co.jp';
		}
		if(!isset($params['name'])){
			$params['name']='Member';
		}

		$params=array(
			'config'=>$params['config'],
			'email'=>$params['email'],
			'name'=>$params['name'],
			'title'=>$mail_title,
			'fromemail'=>$params['config']['smtp']['fromemail'],
			'fromname'=>$params['config']['smtp']['fromname'],
			'content'=>$params['content'],
			'attachment'=>$params['attachment'],
			'receiver_cc1'=>$params['receiver_cc1'],
			'receiver_cc2'=>$params['receiver_cc2'],
			'receiver_cc3'=>$params['receiver_cc3'],
			'receiver_cc4'=>$params['receiver_cc4'],
			'receiver_cc5'=>$params['receiver_cc5'],
			'receiver_bcc1'=>$params['receiver_bcc1'],
			'receiver_bcc2'=>$params['receiver_bcc2'],
			'receiver_bcc3'=>$params['receiver_bcc3'],
		);

		$viewModel  = new ViewModel();
		$viewModel->setVariables(array(
			'content'  => $params['content'],
		));
		$bodyPart = new \Zend\Mime\Message();
		$bodyMessage    = new \Zend\Mime\Part(mb_convert_encoding($params['content'], 'ISO-2022-JP-MS','UTF-8'));
		$bodyMessage->charset='ISO-2022-JP';
		$bodyMessage->type = "text/plain";

		mb_language("Japanese");
		mb_internal_encoding ("ISO-2022-JP"); 
		$body = new MimeMessage();

		if($params['attachment']!=''){
			$fileContents = fopen($params['attachment'], 'r');
			$attachment = new MimePart($fileContents);
			$expfilename = explode("/",$params['attachment']);

			$attachment->type = 'application/stream';
			$attachment->filename = '=?ISO-2022-JP?B?'.base64_encode(mb_convert_encoding($expfilename[sizeof($expfilename)-1], 'ISO-2022-JP','UTF-8')).'?=';

	        $attachment->encoding    = \Zend\Mime\Mime::ENCODING_BASE64;
	        $attachment->disposition = \Zend\Mime\Mime::DISPOSITION_ATTACHMENT;
			$body->setParts(array($bodyMessage,$attachment));
		}else{
			$body->setParts(array($bodyMessage,));
		}


		$mail = new Mail\Message();
		$mail->setEncoding('ASCII');
		$mail->setBody($body);
		$mail->setFrom($params['fromemail'],$params['fromname']);
		$mail->setTo($params['email'],'');

		if($params['receiver_cc1']!=''){
			$mail->addCc($params['receiver_cc1']);
		}
		if($params['receiver_cc2']!=''){
			$mail->addCc($params['receiver_cc2']);
		}
		if($params['receiver_cc3']!=''){
			$mail->addCc($params['receiver_cc3']);
		}
		if($params['receiver_cc4']!=''){
			$mail->addCc($params['receiver_cc4']);
		}
		if($params['receiver_cc5']!=''){
			$mail->addCc($params['receiver_cc5']);
		}
		if($params['receiver_bcc1']!=''){
			$mail->addBcc($params['receiver_bcc1']);
		}
		if($params['receiver_bcc2']!=''){
			$mail->addBcc($params['receiver_bcc2']);
		}
		if($params['receiver_bcc3']!=''){
			$mail->addBcc($params['receiver_bcc3']);
		}


		$mail->setSubject("=?iso-2022-jp?B?".base64_encode(mb_convert_encoding($params['title'],"JIS","UTF-8"))."?=");

		$transport = new SmtpTransport();
		unset($params['config']['smtp']['fromname']);
		unset($params['config']['smtp']['fromemail']);
		$options   = new SmtpOptions($params['config']['smtp']);
		$transport->setOptions($options);
		$transport->send($mail);

		$ret['transport']=$transport;
		return $ret;
	}


	public function getconfig(){
		$config = require_once ($_SERVER['DOCUMENT_ROOT'].'/../config/autoload/global.php');

		return $config;
	}



}

