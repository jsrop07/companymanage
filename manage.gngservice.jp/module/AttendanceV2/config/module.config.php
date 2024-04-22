<?php

return array(
    'view_manager' => array(
        'display_not_found_reason' => true,
        'display_exceptions'       => true,
        'doctype'                  => 'HTML5',
        'not_found_template'       => 'error/404',
        'exception_template'       => 'error/index',
        'layout/myinfolayout'           => __DIR__ . '/../view/layout/myinfolayout.phtml',
        'template_map' => array(
        ),
        'template_path_stack' => array(
            __DIR__ . '/../view',
        ),
        'strategies' => array(
            'ViewJsonStrategy',
        ),
    ),

    'controllers' => array(
        'invokables' => array(
            'AttendanceV2\Controller\Index' => 'AttendanceV2\Controller\IndexController',
            'AttendanceV2\Controller\Vacation' => 'AttendanceV2\Controller\VacationController',
        )
    ),

    'router' => array(
        'routes' => array(
            'attendancev2' => array(
                'type' => 'Segment',
                'options' => array(
                    'route'    => '/attendance/v2',
                    'constraints' => array(
                    ),
                    'defaults' => array(
                        'controller' => 'AttendanceV2\Controller\Index',
                        'action'     => 'index',
                    ),
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'defaultconfig' => array(
                        'type'    => 'Segment',
                        'options' => array(
                            'route'    => '/:action[/:subaction]',
                            'constraints' => array(
                                'action' => '[a-zA-Z][a-zA-Z0-9_-]*',
                                'submenu' => '[a-zA-Z][a-zA-Z0-9_-]*',
                                'postnum' => '[0-9_-]*',
                            ),
                            'defaults' => array(
                                'controller' => 'AttendanceV2\Controller\Index',
                                'action'    => 'index',
                            ),
                        ),
                    ),
                ),
            ),
            'vacationv2' => array(
                'type' => 'Segment',
                'options' => array(
                    'route'    => '/vacation/v2',
                    'constraints' => array(
                    ),
                    'defaults' => array(
                        'controller' => 'AttendanceV2\Controller\Vacation',
                        'action'     => 'index',
                    ),
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'defaultconfig' => array(
                        'type'    => 'Segment',
                        'options' => array(
                            'route'    => '/:action[/:subaction]',
                            'constraints' => array(
                                'action' => '[a-zA-Z][a-zA-Z0-9_-]*',
                                'submenu' => '[a-zA-Z][a-zA-Z0-9_-]*',
                                'postnum' => '[0-9_-]*',
                            ),
                            'defaults' => array(
                                'controller' => 'AttendanceV2\Controller\Vacation',
                                'action'    => 'index',
                            ),
                        ),
                    ),
                ),
            ),
        ),
    ),
);