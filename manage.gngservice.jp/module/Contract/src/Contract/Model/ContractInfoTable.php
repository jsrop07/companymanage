<?php
namespace Contract\Model;

use Zend\Db\TableGateway\TableGateway;

class ContractInfoTable
{
    /**
     * @var TableGateway
     */
    protected $tableGateway;

    public function __construct(TableGateway $tableGateway)
    {
        $this->tableGateway = $tableGateway;
    }

    /**
     * すべての契約情報取得
     *
     * @return \Zend\Db\ResultSet\ResultSetInterface
     */
    public function findAll()
    {
        $result = $this->tableGateway->select(array(
            'delete_flg' => '0'
        ));
        return $result;
    }

    /**
     * 契約情報1件取得
     *
     * @param string $no 契約番号
     * @param string $date 契約開始日(YYYYMMDD)
     * @throws \Exception 存在しない場合
     * @return array
     */
    public function find($no, $date)
    {
        /**
         * @var \Zend\Db\ResultSet\ResultSetInterface $rows
         */
        $rows = $this->tableGateway->select(array(
            'contract_no'         => $no,
            'contract_start_date' => $date,
            'delete_flg'          => '0'
        ));

        $row = $rows->current();

        if (! $row) {
            throw new \Exception("not find contract_no : $no");
        }
        return $row;
    }

    /**
     * 登録
     * @param ContractInfo $contractInfo 契約情報
     * @return int 影響行数
     */
    public function insert(ContractInfo $contractInfo)
    {
        $set = array(
            'contract_no'         => $contractInfo->contract_no,
            'contractor_id'       => $contractInfo->contractor_id,
            'subcontractor_id'    => $contractInfo->subcontractor_id,
            'contract_start_date' => $contractInfo->contract_start_date,
            'contract_end_date'   => $contractInfo->contract_end_date,
            'contract_name'       => $contractInfo->contract_name,
            'reg_username'        => __CLASS__,
            'reg_datetime'        => date('Y-m-d H:i:s'),
            'upd_username'        => __CLASS__,
            'upd_datetime'        => date('Y-m-d H:i:s'),
            'delete_flg'          => '0',
        );
        $this->tableGateway->insert($set);
    }

    /**
     * 更新
     * @param ContractInfo $contractInfo 契約情報
     * @return int 影響行数
     */
    public function update(ContractInfo $contractInfo) {
        $set = array(
            'contract_no'         => $contractInfo->contract_no,
            'contractor_id'       => $contractInfo->contractor_id,
            'subcontractor_id'    => $contractInfo->subcontractor_id,
            'contract_start_date' => $contractInfo->contract_start_date,
            'contract_end_date'   => $contractInfo->contract_end_date,
            'contract_name'       => $contractInfo->contract_name,
            'upd_username'        => __CLASS__,
            'upd_datetime'        => date('Y-m-d H:i:s'),
        );

        $where = array(
            'contract_no'         => $contractInfo->contract_no,
            'contract_start_date' => $contractInfo->contract_start_date,
            'delete_flg'          => '0'
        );

        return $this->tableGateway->update($set, $where);
    }

    /**
     * 契約情報削除
     * @param string $no 契約番号
     * @param string $date 契約開始日(YYYYMMDD)
     * @return int 影響行数
     */
    public function logicalDelete($no, $date)
    {
        // 論理削除
        $set = array(
            'delete_flg' => '1'
        );

        $where = array(
            'contract_no'         => $no,
            'contract_start_date' => $date,
            'delete_flg'          => '0'
        );

        return $this->tableGateway->update($set, $where);
    }
}