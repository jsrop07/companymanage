<?php
return array(
    'controllers' => array(
        'invokables' => array(
            'Contract\Controller\Contract' => 'Contract\Controller\ContractController'
        )
    ),
    'view_manager' => array(
        'template_path_stack' => array(
            'contract' => __DIR__ . '/../view'
        )
    ),
    // ルーティング情報
    'router' => array(
        'routes' => array(
            'contract' => array(
                'type' => 'segment',
                'options' => array(
                    'route' => '/contract[/:action][/:contract_no/:contract_start_date]',
                    'constraints' => array(
                        'action'              => '[a-zA-Z][a-zA-Z0-9_-]*',
                        // 契約番号(TODO形式)
                        'contract_no'         => '[0-9]+',
                        // 契約開始日(YYYYMMDD)
                        'contract_start_date' => '([12]\d{3}(0[1-9]|1[0-2])(0[1-9]|[12]\d|3[01]))',
                    ),
                    'defaults' => array(
                        'controller' => 'Contract\Controller\Contract',
                        'action' => 'index'
                    )
                )
            )
        )
    ),
);