<?php
/**
 * Zend Framework (http://framework.zend.com/)
 *
 * @link      http://github.com/zendframework/ZendSkeletonApplication for the canonical source repository
 * @copyright Copyright (c) 2005-2015 Zend Technologies USA Inc. (http://www.zend.com)
 * @license   http://framework.zend.com/license/new-bsd New BSD License
 */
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
                'case' => array(
                    'type' => 'Zend\Mvc\Router\Http\Segment',
                    'options' => array(
                        'route'    => '/case[/:action]',
                        'constraints' => array(
                        ),
                        'defaults' => array(
                            'controller' => 'Common\Controller\Index',
                            'action'     => 'case',
                        ),
                    ),
                ),
                'application' => array(
                    'type' => 'Zend\Mvc\Router\Http\Segment',
                    'options' => array(
                        'route'    => '/application[/:action]',
                        'constraints' => array(
                        ),
                        'defaults' => array(
                            'controller' => 'Common\Controller\Index',
                            'action'     => 'application',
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
                'Fansite\Controller\Index' => 'Fansite\Controller\IndexController',
                'Common\Controller\Index' => 'Common\Controller\IndexController',
                'Common\Controller\Notice' => 'Common\Controller\NoticeController',
                'Common\Controller\Shop' => 'Common\Controller\ShopController',
                'Common\Controller\Affiliate' => 'Common\Controller\AffiliateController',
                'Common\Controller\User' => 'Common\Controller\UserController',
                'Common\Controller\Community' => 'Common\Controller\CommunityController',
                'Common\Controller\Counter' => 'Common\Controller\CounterController',
                'Common\Controller\Exam' => 'Common\Controller\ExamController',
                'Common\Controller\Qna' => 'Common\Controller\QnaController',

            ),
        ),
        'view_manager' => array(
            'display_not_found_reason' => true,
            'display_exceptions'       => true,
            'doctype'                  => 'HTML5',
            'not_found_template'       => 'error/404',
            'exception_template'       => 'error/index',
            'template_map' => array(
                'layout/layout2'           => __DIR__ . '/../view/layout/layout.phtml',
                'layout/goms'           => __DIR__ . '/../view/layout/goms.phtml',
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
