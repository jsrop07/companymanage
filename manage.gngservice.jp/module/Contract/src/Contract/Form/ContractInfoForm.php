<?php
namespace Contract\Form;

use Zend\Form\Form;
use Zend\Form\Element\Submit;
use Zend\Form\Element\Text;

class ContractInfoForm extends Form
{

    public function __construct($name = null)
    {
        parent::__construct('contractinfo');


        // 契約番号
        $this->add((new Text('contract_no'))
            ->setAttribute('class', 'form-control')
            ->setAttribute('placeholder', '契約番号'));
        // 契約名
        $this->add((new Text('contract_name'))
            ->setAttribute('class', 'form-control')
            ->setAttribute('placeholder', '契約名'));
        // 契約開始日
        $this->add((new Text('contract_start_date'))
            ->setAttribute('class', 'form-control')
            ->setAttribute('placeholder', '契約開始日'));
        // 契約終了日
        $this->add((new Text('contract_end_date'))
            ->setAttribute('class', 'form-control')
            ->setAttribute('placeholder', '契約終了日'));
        // 委託元
        $this->add((new Text('contractor_id'))
            ->setAttribute('class', 'form-control')
            ->setAttribute('placeholder', '委託元'));
        // 委託先
        $this->add((new Text('subcontractor_id'))
            ->setAttribute('class', 'form-control')
            ->setAttribute('placeholder', '委託先'));
        // 登録
        $this->add((new Submit('submit')));
    }
}