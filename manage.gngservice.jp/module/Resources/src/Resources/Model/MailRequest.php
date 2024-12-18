<?php

namespace Resources\Model;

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
use Zend\Mime as Mimes;
use Zend\Mail\Transport\Smtp as SmtpTransport;
use Zend\Mail\Transport\SmtpOptions;


class MailRequest extends AbstractActionController
{

	public function __construct()
	{
        $this->config=$this->getConfig();
        $dbArr=$this->config['db'];

		$this->SPEEDCHK=[];
		$this->query_start='';
	}


    public function mailsender($params) {
        // 메일 제목 및 발신자 설정
        $mail_title = $params['title'];
        $smtpConfig = $params['config']['smtp'];
    
        // 발신자 이메일 및 SMTP 인증 정보 설정
        $smtpConfig['connection_config']['username'] = $params['managerEmail'];
        $smtpConfig['connection_config']['password'] = $params['smtp_password'];
        $smtpConfig['fromemail'] = $params['managerEmail'];
    
        // 메일 본문 설정
        $bodyMessage = new \Zend\Mime\Part(
            mb_convert_encoding($params['content'], 'ISO-2022-JP-MS', 'UTF-8')
        );
        $bodyMessage->charset = 'ISO-2022-JP';
        $bodyMessage->type = "text/plain";
    
        $bodyParts = [$bodyMessage];
        if (!empty($params['attachment'])) {
            $attachmentPath = $params['attachment'];
        
            // 절대 경로로 변환 (서버의 실제 경로로)
            $absolutePath = realpath($_SERVER['DOCUMENT_ROOT'] . $attachmentPath);
        
            // 파일이 존재하는지 확인
            if (file_exists($absolutePath)) {
                // 로컬 파일을 첨부파일로 추가
                $attachment = new \Zend\Mime\Part(fopen($absolutePath, 'r'));
                $attachment->type = mime_content_type($absolutePath);
                $attachment->disposition = \Zend\Mime\Mime::DISPOSITION_ATTACHMENT;
                $attachment->encoding = \Zend\Mime\Mime::ENCODING_BASE64;
        
                // 파일 이름을 ISO-2022-JP로 인코딩하여 첨부파일 이름 설정
                $filename = basename($absolutePath);
                $encodedFilename = "=?ISO-2022-JP?B?" . base64_encode(mb_convert_encoding($filename, "ISO-2022-JP", "UTF-8")) . "?=";
                
                // 인코딩된 파일명을 첨부파일에 설정
                $attachment->filename = $encodedFilename;
                
                $bodyParts[] = $attachment;
            } else {
                throw new \Exception("Attachment file not found: $absolutePath");
            }
        }
        
        
    
        // 본문 및 첨부파일 결합
        $body = new \Zend\Mime\Message();
        $body->setParts($bodyParts);
    
        // 메일 객체 생성 및 설정
        $mail = new \Zend\Mail\Message();
        $mail->setEncoding('ISO-2022-JP');
        $mail->setBody($body);
        $mail->setFrom($smtpConfig['fromemail'], $smtpConfig['fromname'] ?? 'Sender');
    
        // 수신자 설정 (단일 또는 다중 이메일)
        if (is_array($params['email'])) {
            foreach ($params['email'] as $recipient) {
                $mail->addTo($recipient);
            }
        } else {
            $mail->setTo($params['email']);
        }
    
        // 제목 설정 (ISO-2022-JP 인코딩)
        $encodedTitle = "=?ISO-2022-JP?B?" . base64_encode(mb_convert_encoding($mail_title, "JIS", "UTF-8")) . "?=";
        $mail->setSubject($encodedTitle);
    
        unset($smtpConfig['fromname'], $smtpConfig['fromemail']);
        $transport = new \Zend\Mail\Transport\Smtp();
        $options = new \Zend\Mail\Transport\SmtpOptions($smtpConfig);
        $transport->setOptions($options);
    
        // 메일 전송
        try {
            $transport->send($mail);
            $result = [
                "status" => "success",
                "message" => "mail is successfully sent!"
            ];
        } catch (\Exception $e) {
            $result = [
                "status" => "fail",
                "exception" => $e->getMessage()
            ];
        }
    
        return $result;
    }

    public function mailiraisender($params) {
        $mail_title = $params['title'];
    
        $params['config']['smtp']['connection_config']['username'] = $params['managerEmail'];
        $params['config']['smtp']['connection_config']['password'] = $params['smtp_password'];
        $params['config']['smtp']['fromemail'] = $params['managerEmail'];
    
        $params = array(
            'config' => $params['config'],
            'email' => $params['email'],
            'name' => $params['name'],
            'title' => $mail_title,
            'fromemail' => $params['config']['smtp']['fromemail'],
            'fromname' => $params['config']['smtp']['fromname'],
            'content' => $params['content'],
        );

        // 메시지 내용 준비
        $viewModel = new ViewModel();
        $viewModel->setVariables(array(
            'content' => $params['content'],
        ));
    
        $bodyPart = new \Zend\Mime\Message();
        $bodyMessage = new \Zend\Mime\Part(mb_convert_encoding($params['content'], 'ISO-2022-JP-MS', 'UTF-8'));
        $bodyMessage->charset = 'ISO-2022-JP';
        $bodyMessage->type = "text/plain";
    
        mb_language("Japanese");
        mb_internal_encoding("ISO-2022-JP");
        $body = new MimeMessage();
        $body->setParts(array($bodyMessage));
    
        // 메일 객체 생성
        $mail = new Mail\Message();
        $mail->setEncoding('ASCII');
        $mail->setBody($body);
        $mail->setFrom($params['fromemail'], $params['fromname']);
    
        // 이메일 주소 배열을 받기
        if (is_array($params['email'])) {
            foreach ($params['email'] as $email) {
                $mail->addTo($email); // 여러 이메일을 추가
            }
        } else {
            $mail->setTo($params['email']);
        }
    
        // 제목 처리
        $mail->setSubject("=?iso-2022-jp?B?" . base64_encode(mb_convert_encoding($params['title'], "JIS", "UTF-8")) . "?=");
    
        // SMTP 전송 옵션 설정
        $transport = new SmtpTransport();
        unset($params['config']['smtp']['fromname']);
        unset($params['config']['smtp']['fromemail']);
        $options = new SmtpOptions($params['config']['smtp']);
        $transport->setOptions($options);
    
        try {
            $transport->send($mail);
        } catch (\Exception $e) {
            $result["exception"] = $e->getMessage();
            $result["status"] = "fail";
            return $result;
        }
    
        $ret['transport'] = $transport;
        return $ret;
    }
    
    
    

    public function getConfig(){
        if(isset($_SERVER['DOCUMENT_ROOT']) && $_SERVER['DOCUMENT_ROOT']!=''){
            $droot = $_SERVER['DOCUMENT_ROOT'];
        }else{
            $droot = "abc";
        }
        if(is_file($droot.'/../config/autoload/local.php')){
            $config = require $droot.'/../config/autoload/local.php';
        }else{
            $config = require $droot.'/../config/autoload/global.php';
        }
        return $config;
    }
}

