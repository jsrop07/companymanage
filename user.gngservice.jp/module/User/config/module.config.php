<?php
// Filename: /module/Blog/config/module.config.php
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
            'User\Controller\Index' => 'User\Controller\IndexController',
            'User\Controller\Admin' => 'User\Controller\AdminController',
        )
    ),

    // This lines opens the configuration for the RouteManager
    'router' => array(
        // Open configuration for all possible routes
        'routes' => array(
            // Define a new route called "post"
            'logexec' => array(
                // Define the routes type to be "Zend\Mvc\Router\Http\Literal", which is basically just a string
                'type' => 'Segment',
                // Configure the route itself
                'options' => array(
                    // Listen to "/blog" as uri
                    'route'    => '/user',
                    'constraints' => array(
                    ),
                    // Define default controller and action to be called when this route is matched
                    'defaults' => array(
                        'controller' => 'User\Controller\Index',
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
                                'controller' => 'User\Controller\Index',
                                'action'    => 'index',
                            ),
                        ),
                    ),
                ),
            ),

            'admin' => array(
                'type' => 'Segment',
                'options' => array(
                    'route'    => '/admin',
                    'constraints' => array(
                    ),
                    'defaults' => array(
                        'controller' => 'User\Controller\Admin',
                        'action'     => 'index',
                    ),
                ),
                'may_terminate' => true,
                'child_routes' => array(
                    'defaultconfig' => array(
                        'type'    => 'Segment',
                        'options' => array(
                            'route'    => '/:action',
                            'constraints' => array(
                                'action' => '[a-zA-Z][a-zA-Z0-9_-]*',
                            ),
                            'defaults' => array(
                                'controller' => 'User\Controller\Admin',
                            ),
                        ),
                    ),
                ),
            ),
        ),
    ),
);