<?php
namespace Contract\Controller;

use Zend\Mvc\Controller\AbstractActionController;
use Zend\View\Model\ViewModel;
use Contract\Model\ContractInfoTable;
use Contract\Form\ContractInfoForm;
use Contract\Model\ContractInfo;

/**
 * 契約情報
 */
class ContractController extends AbstractActionController
{

    /**
     *
     * @var ContractInfoTable
     */
    protected $contractInfoTable;

    /**
     * 一覧
     *
     * {@inheritdoc}
     * @see \Zend\Mvc\Controller\AbstractActionController::indexAction()
     */
    public function indexAction()
    {
        return new ViewModel(array(
            'contracts' => $this->getContractInfoTable()->findAll()
        ));
    }

    /**
     * 追加
     *
     * @return \Zend\View\Model\ViewModel
     */
    public function addAction()
    {
        $form = new ContractInfoForm();
        $form->get('submit')->setValue('登録');

        $request = $this->getRequest();
        if ($request->isPost()) {
            $contractInfo = new ContractInfo();
            $form->setInputFilter($contractInfo->getInputFilter());
            $form->setData($request->getPost());

            if ($form->isValid()) {
                $contractInfo->exchangeArray($form->getData());
                $this->getContractInfoTable()->insert($contractInfo);

                // 契約情報リストに戻る
                return $this->redirect()->toRoute('contract');
            }
        }
        return array('form' => $form);
    }

    /**
     * 修正
     *
     * @return \Zend\View\Model\ViewModel
     */
    public function editAction()
    {
        return new ViewModel();
    }

    /**
     * 削除
     *
     * @return \Zend\View\Model\ViewModel
     */
    public function deleteAction()
    {
        return new ViewModel();
    }

    /**
     *
     * @return object|array
     */
    public function getContractInfoTable()
    {
        if (! $this->contractInfoTable) {
            $serviceLocator = $this->getServiceLocator();
            $this->contractInfoTable = $serviceLocator->get('Contract\Model\ContractInfoTable');
        }
        return $this->contractInfoTable;
    }
}
