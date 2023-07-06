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
            'Attendance\Controller\Vacation' => 'Attendance\Controller\VacationController',
            'Attendance\Controller\Index' => 'Attendance\Controller\IndexController',
        )
    ),

    'router' => array(
        'routes' => array(
            'application' => array(
                'type' => 'Segment',
                'options' => array(
                    'route'    => '/application',
                    'constraints' => array(
                    ),
                    'defaults' => array(
                        'controller' => 'Attendance\Controller\Index',
                        'action'     => 'application',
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
                                'controller' => 'Attendance\Controller\Index',
                                'action'    => 'application',
                            ),
                        ),
                    ),
                ),
            ),
            'attendance' => array(
                'type' => 'Segment',
                'options' => array(
                    'route'    => '/attendance',
                    'constraints' => array(
                    ),
                    'defaults' => array(
                        'controller' => 'Attendance\Controller\Index',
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
                                'controller' => 'Attendance\Controller\Index',
                                'action'    => 'index',
                            ),
                        ),
                    ),
                ),
            ),
            'vacation' => array(
                'type' => 'Segment',
                'options' => array(
                    'route'    => '/vacation',
                    'constraints' => array(
                    ),
                    'defaults' => array(
                        'controller' => 'Attendance\Controller\Vacation',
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
                                'controller' => 'Attendance\Controller\Vacation',
                                'action'    => 'index',
                            ),
                        ),
                    ),
                ),
            ),
        ),
    ),
);