<?php
namespace Batch\Controller;
 
use Zend\Mvc\Controller\AbstractActionController,
    Zend\Console\Request as ConsoleRequest;
use Event\Model\PushModule;

class IndexController extends AbstractActionController
{
 
    public function pushallAction()
    {
        $push_tbl=$this->getServiceLocator()->get('Batch\Model\PushTable');
		$event_tbl=$this->getServiceLocator()->get('EventTable');

        $request = $this->getRequest();
        if (!$request instanceof ConsoleRequest){
            throw new \RuntimeException('You can only use this action from a console!');
        }
		$mod = new PushModule();

/* cron setting 


//reserve push sender
*5 * * * * /usr/local/Cellar/php@5.6/5.6.40/bin/php /Users/drapiece/BackupServer/Sites/FUNNY/kr21.jp/new.kr21.jp/admin.kr21.jp/public/index.php push pushall


*/

        $list=$event_tbl->getYoyakuPushList();
        if(sizeof($list)>0){
	        foreach($list as $l){
//	        	$sendmessage['message']=$l['message'];
//	        	$l['message']=json_encode($sendmessage);

//				if($l['device']=='ios'){
//					$res=$mod->send_ios_notify($l['token'], $l['message']);
//				}else{
					$res=$mod->send_gcm_notify($l['token'], $l['message']);
//				}

				$l['push_result']=$res;
				$event_tbl->setYoyakuPushData($l);
	        }
	    }


        $list=$event_tbl->getKoteiPushList();
        if(sizeof($list)>0){
	        foreach($list as $l){
//	        	$sendmessage['message']=$l['message'];
//	        	$l['message']=json_encode($sendmessage);

//				if($l['device']=='ios'){
//					$res=$mod->send_ios_notify($l['token'], $l['message']);
//				}else{
					$res=$mod->send_gcm_notify($l['token'], $l['message']);
//				}
				$l['push_result']=$res;
				$event_tbl->setKoteiPushData($l);
	        }
	    }



    }
}
