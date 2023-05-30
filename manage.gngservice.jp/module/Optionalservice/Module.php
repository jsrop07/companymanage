<?php

namespace Optionalservice;

use Zend\Mvc\ModuleRouteListener;
use Zend\Mvc\MvcEvent;
use Zend\Session\Container;

use Optionalservice\Model\OptionalserviceTable;
use Batch\Model\PushTable;



class Module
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
                ),
            ),
        );
    }

    public function getServiceConfig()
    {
     return array(
         'factories' => array(
            'OptionalserviceTable' =>  function($sm){
                $dbAdapter = $sm->get('Zend\Db\Adapter\Adapter');
                $table = new OptionalserviceTable($dbAdapter);
                return $table;
             },
         ),
     );
    }
}
