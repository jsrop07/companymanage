<?php

$_SERVER['SITE_URL']=$_SERVER['HTTP_HOST'];

return array(
        'db' => array(
                'driver'         => 'Pdo',
                'dsn'            => 'mysql:dbname=gngservice_goms;host=54.178.54.67',
                'username' => 'root',
                'password' => 'wldpswl1234',
                'dbname' => 'gngservice_goms',
                'host' => '54.178.54.67',
                'driver_options' => array(
                    PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4",
                    'buffer_results' => true,
                ),
        ),
        'service_manager' => array(
                'factories' => array(
                        'Zend\Db\Adapter\Adapter'
                        => 'Zend\Db\Adapter\AdapterServiceFactory',
                ),
                'invokables' => array(
                        'Zend\Authentication\AuthenticationService' => 'Zend\Authentication\AuthenticationService',
                ),
        ),
        'session' => array(
                'remember_me_seconds' => 2419200,
                'use_cookies'       => true,
                'cookie_httponly'   => false,
                'cookie_lifetime'   => 2419200,
                'gc_maxlifetime'    => 2419200,
                'cookie_domain' => '.gngservice.jp',
        ),

        'server_domain' => array(
                'client_domain' => 'user.gngservice.jp',
                'client_folder' => $_SERVER['DOCUMENT_ROOT'].'/../../user.gngservice.jp/',
                'admin_domain' => 'manage.gngservice.jp',
        ),

        'support_email'=>"master@gngservice.jp",
        'support_email_name'=>"G&GService",

        'push' => array(
                'android_key'=>"AAAAtZ17AwI:APA91bElp2VD_oXTYrx7S8sIK_isLuV6xt6TgK94XeKXrt96hwm4H7uNG5MHv5RSDxwjozVW4AfbCNOTFf9I-W9yMFmQg_J4-zPP5Guh_eeWvB52s8IfUPafbomgTJU1ymXcFxQCdTih",
                'GCM_URL'=>'https://fcm.googleapis.com/fcm/send',
        ),


        'FORM_DATA' => array(
            // /system/log
            'SYSTEM_LOG_RANGE'=>array(
                "1"=>"INFO",
                "2"=>"WARNING",
                "3"=>"ERROR",
                "4"=>"NOTICE",
            ),

            // /system/access
            'SYSTEM_ACCESS_RANGE'=>array(
                "1"=>"中間承認待ち",
                "2"=>"最終承認待ち",
                "3"=>"承認済み",
                "4"=>"却下",
                "5"=>"キャンセル",
                "6"=>"休暇申請",
                "7"=>"稼働報告",
                "8"=>"交通費報告",
            ),
        ),


        'MSG' => array(
            /* 00001 ~ 00020 about login */
            'ERR00001'=>"存在しないメールアドレスです。",
            'ERR00002'=>"パスワードが違います。",
            'ERR00003'=>"アカウントがロックされました。",
            'ERR00004'=>"仮パスワードの状態です。<br/>新しいパスワードを設定してください。",

            'ERR00011'=>"メールアドレスを入力してください。",
            'ERR00012'=>"パスワードを入力してください。",
            'ERR00021'=>"入力したパスワードが一致していません。",
            'ERR00022'=>"パスワードは数字、英文字、記号を含めた８桁以上で設定してください。",
            'ERR00023'=>"パスワードを入力してください。",

            'ERR00101'=>"登録を失敗しました。もう一度指導してください。",

            /* 0001 ~ 0010 about singin */
            'LIST0001'=>"「重要」　G&GService 社員登録メール認証",


            /* 0001 ~ 0010 about singin */
            'MSG0001'=>"以下の認証コードを会員登録ページに入力してください。\n\n認証コード： {{NINNSHOU_CODE}}",

        ),
);
