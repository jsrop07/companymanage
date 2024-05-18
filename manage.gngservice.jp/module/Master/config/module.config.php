<?php
return array(
    'controllers' => array(
        'invokables' => array(
            'Master\Controller\Index' => 'Master\Controller\IndexController'
        )
    ),
    'view_manager' => array(
        'template_path_stack' => array(
            'master' => __DIR__ . '/../view'
        )
    ),
    // ルーティング情報
    'router' => array(
        'routes' => array(
            'master' => array(
                'type' => 'segment',
                'options' => array(
                    'route' => '/master[/:action]',
                    'constraints' => array(
                        'action'              => '[a-zA-Z][a-zA-Z0-9_-]*',
                    ),
                    'defaults' => array(
                        'controller' => 'Master\Controller\Index',
                        'action' => 'index'
                    )
                )
            ),
            'salarymaster' => array(
                'type' => 'segment',
                'options' => array(
                    'route' => '/salarymaster[/:action]',
                    'constraints' => array(
                        'action'              => '[a-zA-Z][a-zA-Z0-9_-]*',
                    ),
                    'defaults' => array(
                        'controller' => 'Master\Controller\Index',
                        'action' => 'index'
                    )
                )
            )
        )
    ),
);