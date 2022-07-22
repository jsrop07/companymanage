<?php
return array(
    'controllers' => array(
        'invokables' => array(
            'Benefits\Controller\Index' => 'Benefits\Controller\IndexController'
        )
    ),
    'view_manager' => array(
        'template_path_stack' => array(
            'benefits' => __DIR__ . '/../view'
        )
    ),
    // ルーティング情報
    'router' => array(
        'routes' => array(
            'benefits' => array(
                'type' => 'segment',
                'options' => array(
                    'route' => '/benefits[/:action][/:notice_no]',
                    'constraints' => array(
                        'action'              => '[a-zA-Z][a-zA-Z0-9_-]*',
                        // 契約番号(TODO形式)
                        'contract_no'         => '[0-9]+',
                        // 契約開始日(YYYYMMDD)
                        'contract_start_date' => '([12]\d{3}(0[1-9]|1[0-2])(0[1-9]|[12]\d|3[01]))',
                    ),
                    'defaults' => array(
                        'controller' => 'Benefits\Controller\Index',
                        'action' => 'index'
                    )
                )
            )
        )
    ),
);