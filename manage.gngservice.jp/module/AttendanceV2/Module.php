<?php
namespace AttendanceV2;

use Zend\ModuleManager\Feature\ConfigProviderInterface;
use Adminsitrator\Model;
use Zend\Mvc\MvcEvent;

use AttendanceV2\Model\AttendanceTable;
use AttendanceV2\Model\VacationTable;
use Master\Model\MasterTable;

use Zend\ModuleManager\Feature\AutoloaderProviderInterface;
use Zend\Mvc\ModuleRouteListener;
use Zend\Db\ResultSet\ResultSet;
use Zend\Db\TableGateway\TableGateway;

date_default_timezone_set('Asia/Seoul');

class Module implements AutoloaderProviderInterface, ConfigProviderInterface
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
                    __NAMESPACE__ => __DIR__ . '/src/' . __NAMESPACE__,
                    'Custom'=>__DIR__.'/../../Custom/',
                    'Library' => __DIR__.'/../../lib/',
                ),
            ),
        );
    }

    public function getServiceConfig()
    {
     return array(
         'factories' => array(
             'AttendanceTable2' =>  function($sm){
                $dbAdapter = $sm->get('Zend\Db\Adapter\Adapter');
                $table = new AttendanceTable($dbAdapter);
                return $table;
             },
             'MasterTable' =>  function($sm){
                $dbAdapter = $sm->get('Zend\Db\Adapter\Adapter');
                $table = new MasterTable($dbAdapter);
                return $table;
             },
             'VacationTable' =>  function($sm){
                $dbAdapter = $sm->get('Zend\Db\Adapter\Adapter');
                $table = new VacationTable($dbAdapter);
                return $table;
             },
         ),
     );
    }
}