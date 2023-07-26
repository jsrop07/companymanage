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


	public function getconfig(){
		$config = require_once ($_SERVER['DOCUMENT_ROOT'].'/../config/autoload/global.php');

		return $config;
	}



}

