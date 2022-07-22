<?php
namespace Contract;

use Contract\Model\ContractInfo;
use Contract\Model\ContractInfoTable;
use Zend\Db\ResultSet\ResultSet;
use Zend\Db\TableGateway\TableGateway;
use Zend\ModuleManager\Feature\AutoloaderProviderInterface;
use Zend\ModuleManager\Feature\ConfigProviderInterface;
use Zend\ModuleManager\Feature\ServiceProviderInterface;

class Module implements AutoloaderProviderInterface, ConfigProviderInterface, ServiceProviderInterface
{
    public function getConfig()
    {
        return include __DIR__ . '/config/module.config.php';
    }

    public function getAutoloaderConfig()
    {
        return array(
            'Zend\Loader\StandardAutoloader' => array(
                'namespaces' => array(
                    __NAMESPACE__ => __DIR__ . '/src/' . __NAMESPACE__
                )
            )
            // 'Zend\Loader\ClassMapAutoloader' => array(
            // __DIR__ . '/autoload_classmap.php',
            // ),
        );
    }

    public function getServiceConfig()
    {
        return array(
            'factories' => array(
                'Contract\Model\ContractInfoTable' => function ($sm) {
                    $tableGateway = $sm->get('ContractInfoTableGateway');
                    $table = new ContractInfoTable($tableGateway);
                    return $table;
                },
                'ContractInfoTableGateway' => function ($sm) {
                    $dbAdapter = $sm->get('Zend\Db\Adapter\Adapter');
                    $resultSetPrototype = new ResultSet();
                    $resultSetPrototype->setArrayObjectPrototype(new ContractInfo());
                    return new TableGateway('t_contract_info', $dbAdapter, null, $resultSetPrototype);
                }
            )
        );
    }
}
