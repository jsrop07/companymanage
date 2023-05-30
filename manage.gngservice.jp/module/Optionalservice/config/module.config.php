<?php

    return array(
        'router' => array(
            'routes' => array(
                'Optionalservice' => array(
                    'type' => 'Zend\Mvc\Router\Http\Segment',
                    'options' => array(
                        'route'    => '/optionalservice/:subaction',
                        'constraints' => array(
                        ),
                        'defaults' => array(
                            'controller' => 'Optionalservice\Controller\Index',
                            'action'     => 'api',
                        ),
                    ),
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
            'Optionalservice\Controller\Index' => 'Optionalservice\Controller\IndexController',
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
                'layout/layout2'           => __DIR__ . '/../view/layout/layout.phtml',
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
