<?php

    return array(
        'router' => array(
            'routes' => array(
                'home' => array(
                    'type' => 'Zend\Mvc\Router\Http\Literal',
                    'options' => array(
                        'route'    => '/',
                        'defaults' => array(
                            'controller' => 'Common\Controller\Index',
                            'action'     => 'index',
                        ),
                    ),
                ),
                'ImgHostF' => array(
                    'type' => 'Zend\Mvc\Router\Http\Segment',
                    'options' => array(
                        'route'    => '/i[/:temp_file][/:img_no[/:subaction]]',
                        'constraints' => array(
                            'temp_file' => '[0-9a-zA-Z._-]{23,30}',
                            'img_no' => '[0-9]{1,10}',
                        ),
                        'defaults' => array(
                            'controller' => 'Common\Controller\Index',
                            'action'     => 'imghost',
                        ),
                    ),
                ),
                'Residentcard' => array(
                    'type' => 'Zend\Mvc\Router\Http\Segment',
                    'options' => array(
                        'route'    => '/residentcard/:subaction',
                        'constraints' => array(
                        ),
                        'defaults' => array(
                            'controller' => 'Common\Controller\Index',
                            'action'     => 'residentcard',
                        ),
                    ),
                ),
                'system' => array(
                    'type' => 'Zend\Mvc\Router\Http\Segment',
                    'options' => array(
                        'route'    => '/system/:action',
                        'constraints' => array(
                        ),
                        'defaults' => array(
                            'controller' => 'Common\Controller\Service',
                        ),
                    ),
                    'may_terminate' => true,
                    'child_routes' => array(
                        'details' => array(
                            'type' => 'Segment',
                            'options' => array(
                                'route' => '/detail',
                                'defaults' => array(
                                    'controller' => 'Common\Controller\Service',
                                    'action' => 'detail',
                                ),
                            ),
                        ),
                    ),
                ),
                'members' => array(
                    'type' => 'Zend\Mvc\Router\Http\Segment',
                    'options' => array(
                        'route'    => '/members/:action',
                        'constraints' => array(
                        ),
                        'defaults' => array(
                            'controller' => 'Common\Controller\Members',
                        ),
                    ),
                    'may_terminate' => true,
                    'child_routes' => array(
                        'details' => array(
                            'type' => 'Segment',
                            'options' => array(
                                'route' => '/detail',
                                'defaults' => array(
                                    'controller' => 'Common\Controller\Members',
                                    'action' => 'detail',
                                ),
                            ),
                        ),
                    ),
                ),
                'attendance' => array(
                    'type' => 'Zend\Mvc\Router\Http\Segment',
                    'options' => array(
                        'route'    => '/attendance[/:action]',
                        'constraints' => array(
                        ),
                        'defaults' => array(
                            'controller' => 'Common\Controller\Attendance',
                        ),
                    ),
                    'may_terminate' => true,
                ),


            ),
        ),
        'service_manager' => array(
            'abstract_factories' => array(
                'Zend\Cache\Service\StorageCacheAbstractServiceFactory',
                'Zend\Log\LoggerAbstractServiceFactory',
            ),
            'aliases' => array(
                'translator' => 'MvcTranslator',
            ),
        ),
        'translator' => array(
            'locale' => 'en_US',
            'translation_file_patterns' => array(
                array(
                    'type'     => 'gettext',
                    'base_dir' => __DIR__ . '/../language',
                    'pattern'  => '%s.mo',
                ),
            ),
        ),
        'controllers' => array(
            'invokables' => array(
            'Common\Controller\Index' => 'Common\Controller\IndexController',
            'Common\Controller\Service' => 'Common\Controller\ServiceController',
            'Common\Controller\Attendance' => 'Common\Controller\AttendanceController',
            'Common\Controller\Members' => 'Common\Controller\MembersController',

            ),
        ),
        'view_manager' => array(
            'display_not_found_reason' => true,
            'display_exceptions'       => true,
            'doctype'                  => 'HTML5',
            'not_found_template'       => 'error/404',
            'exception_template'       => 'error/index',
            'construction'             => 'error/construction',
            'template_map' => array(
                // 'layout/layout2'           => __DIR__ . '/../view/layout/layout.phtml',
                'layout/nolayout'           => __DIR__ . '/../view/layout/nolayout.phtml',
                'layout/pagination'           => __DIR__ . '/../view/layout/pagination.phtml',
            ),
            'template_path_stack' => array(
                __DIR__ . '/../view',
            ),
            'strategies' => array(
                'ViewJsonStrategy',
            ),
        ),
        // Placeholder for console routes
        'console' => array(
            'router' => array(
                'routes' => array(
                ),
            ),
        ),
    );
