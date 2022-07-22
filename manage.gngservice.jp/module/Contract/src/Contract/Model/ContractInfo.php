<?php
namespace Contract\Model;

use Zend\InputFilter\InputFilter;
use Zend\InputFilter\InputFilterAwareInterface;
use Zend\InputFilter\InputFilterInterface;

class ContractInfo implements InputFilterAwareInterface
{
    /**
     *
     * @var InputFilter
     */
    protected $inputFilter;

    /**
     * 契約番号
     * @var string
     */
    public $contract_no;
    /**
     * 委託元
     * @var string
     */
    public $contractor_id;
    /**
     * 委託先
     * @var string
     */
    public $subcontractor_id;
    /**
     * 契約開始日
     * @var string
     */
    public $contract_start_date;
    /**
     * 契約終了日
     * @var string
     */
    public $contract_end_date;
    /**
     * 契約名
     * @var string
     */
    public $contract_name;

    public function exchangeArray(array $data) {
        $this->contract_no          = $data['contract_no'];
        $this->contractor_id        = $data['contractor_id'];
        $this->subcontractor_id     = $data['subcontractor_id'];
        $this->contract_start_date  = $data['contract_start_date'];
        $this->contract_end_date    = $data['contract_end_date'];
        $this->contract_name        = $data['contract_name'];
    }

    public function setInputFilter(InputFilterInterface $inputFilter)
    {
        throw new \Exception("Not used");
    }

    public function getInputFilter()
    {
        if (!$this->inputFilter) {
            $inputFilter = new InputFilter();

            // 契約番号
            $inputFilter->add(array(
                'name'     => 'contract_no',
                'required' => true,
            ));
            // 契約名
            $inputFilter->add(array(
                'name'     => 'contract_name',
                'required' => true,
            ));
            // 契約開始日
            $inputFilter->add(array(
                'name'     => 'contract_start_date',
                'required' => true,
            ));
            // 契約終了日
            $inputFilter->add(array(
                'name'     => 'contract_end_date',
                'required' => true,
            ));
            // 委託元
            $inputFilter->add(array(
                'name'     => 'contractor_id',
                'required' => true,
            ));
            // 委託先
            $inputFilter->add(array(
                'name'     => 'subcontractor_id',
                'required' => true,
            ));

            $this->inputFilter = $inputFilter;
        }

        return $this->inputFilter;
    }


}