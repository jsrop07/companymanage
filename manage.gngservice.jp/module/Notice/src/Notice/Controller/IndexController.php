<?php
namespace Notice\Controller;

use Zend\Mvc\Controller\AbstractActionController;
use Zend\View\Model\ViewModel;
use Notice\Model\NoticeTable;

class IndexController extends AbstractActionController
{

    public function indexAction(){
		$this->redirect()->toUrl("/notice/list");
    }

    public function anqueAction(){
        $vm=new ViewModel();
        $p=$this->params()->fromPost();
        $q=$this->params()->fromQuery();
        $vm->setTemplate("error/construction");
        return $vm;
    }

    public function chkperms(){
        $tbl=$this->getServiceLocator()->get('NoticeTable');
        $chkperms = $tbl->adminPermission($_SESSION['userInfo']['employee_idx']);
        if($chkperms->notice=='n'){
            echo "<script type='text/javascript'>alert('利用権限がありません。');history.go(-1);</script>";
            exit;
        }
    }

    public function listAction(){
        $vm=new ViewModel();
        $p=$this->params()->fromPost();
        $q=$this->params()->fromQuery();
        $tbl=$this->getServiceLocator()->get('NoticeTable');

        $this->chkperms();

        $pagenum=(int) $this->params()->fromQuery('page', 1);
        $pagecount=20;
        $vm->noticelist=$tbl->getNoticeList($q);
        $vm->noticelist->setCurrentPageNumber($pagenum);
        $vm->noticelist->setItemCountPerPage($pagecount);
        $vm->pagenum=$pagenum;
        $vm->pagecount=$pagecount;
        $vm->totalpagenum=$vm->noticelist->getTotalItemCount();
        return $vm;
    }

    public function registerAction(){
        $this->chkperms();

        $vm=new ViewModel();
        $p=$this->params()->fromPost();
        $q=$this->params()->fromQuery();
        $tbl=$this->getServiceLocator()->get('NoticeTable');

        if($p['notice_title']!=''){
            if($tbl->saveNotice($p)){
                header("Content-Type: text/html; charset=UTF-8");
                echo "<script type='text/javascript'>alert('登録しました。');location.href='/notice/list';</script>";
                exit;
            }
        }
        $vm->d=$tbl->getNoticeInfo($q['notice_no']);
		$restbl=$this->getServiceLocator()->get('ResourcesTable');
		$param['allload']='yes';
        $vm->memberList=$restbl->getEmployeeList($param);
        return $vm;
    }

    public function viewAction(){
        $this->chkperms();

        $vm=new ViewModel();
        $p=$this->params()->fromPost();
        $q=$this->params()->fromQuery();
        $tbl=$this->getServiceLocator()->get('NoticeTable');

        $vm->d=$tbl->getNoticeInfo($q['notice_no']);
        $restbl=$this->getServiceLocator()->get('ResourcesTable');
        $param['allload']='yes';
        $vm->memberList=$restbl->getEmployeeList($param);
        return $vm;
    }


}
