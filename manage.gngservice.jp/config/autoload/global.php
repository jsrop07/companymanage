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
        'api-server' => array(
            'wareki' => 'http://api.goms.jp/api/wareki',
        ),
        
        'salaryurl'=> array(
            'salaryurl' => 'https://managebeta.goms.jp/resources/salarydatadetail',
        ),

        'encryptionKey'=> "A1k4P2i9Xl0Z9nT7Rb2V8s4Jc6WqM8Yd",
        
        'smtp' => array(
            'name'              => 'gngs.co.jp',
            'host'              => 'smtp.mail.us-east-1.awsapps.com',
            'port' => 465,
            'fromemail' => 'biz-support@gngs.co.jp',
            'fromname' => 'GNGService',
            'connection_class' => 'login',
            'connection_config' => array(
                'username' => 'biz-support@gngs.co.jp',
                'password' => 'Rz3t4)wP',
                'ssl'=> 'ssl',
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
        'receipt_receive_mail_1' => 'master@gngs.co.jp',
        'receipt_receive_mail_2' => 'songjeho@gngs.co.jp',
        'application_manager_1'=>'master@gngs.co.jp',
        'application_manager_2'=>'ichijima@gngs.co.jp',
        'support_email'=>"master@gngs.co.jp",
        'support_email_name'=>"G&GService",
        'corp' => array(
            'name' =>"株式会社ジエンジサービス",
            'zipcode' =>"105-0014",
            'address1'=>"東京都港区芝2-22-15",
            'address2'=>"STKビル 1F",
            'tel'=>"03-6435-0349",
            'fax'=>"03-6435-0359",
        ),
        'push' => array(
                'android_key'=>"AAAAb_UCDIQ:APA91bE9jeG8uCP7-nMsXo4nLNXFmGz8Pt5YPFUajuG7_19vjQTPHW9FZyoF9gB3x-VsNNuN3uEfVh86oYEeku26EZg6hDJjkH44_eAOJYBbuDtm6oAmxAEr1YxkF1zCke-IKlCL5ayQ",
                'GCM_URL'=>'https://fcm.googleapis.com/fcm/send',
                'FCM_URL'=>'https://fcm.googleapis.com/v1/projects/{{FCM_PROJECT_ID}}/messages:send',
                'FCM_PROJECT_ID' => 'gngs-app-2020',
        ),
        'gngses'=>
                array(
                    'name'              => 'mail.gngs.co.jp',
                    'host'              => 'mail.gngs.co.jp',
                    'connection_config' => array(
                        'username' => 'goms@gngs.co.jp',
                        'password' => 'Gngservice1234!',
                        'ssl'      => 'tls',
                    ),
                    'connection_class'  => 'login',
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
                "5"=>"申請取り消し",
                "6"=>"申請変更",
                "7"=>"承認取り消し",
                "8"=>"取り消し承認中",
                "9"=>"承認取消却下",
            ),
        ),

        'VACATION_DEFINE' => array(
            '0to5'=>10, // 5ヶ月ika
            '6to17'=>11, // 6ヶ月から1年6か月
            '18to29'=>12, // 1年6ヶ月から2年6か月
            '30to41'=>14, // 2年6ヶ月から3年6か月
            '42to53'=>16, // 3年6ヶ月から4年6か月
            '54to65'=>18, // 4年6ヶ月から5年6か月
            '66over'=>20, // 5年6ヶ月から6年6か月
//            '78over'=>20, // 6年6ヶ月以上
//            '66to77'=>20, // 5年6ヶ月から6年6か月
//            '78over'=>20, // 6年6ヶ月以上
        ),
        'VACATION_REGISTER' => array(
            4=>10,
            5=>9,
            6=>8,
            7=>7,
            8=>6,
            9=>5,
            10=>4,
            11=>3,
            12=>2,
            1=>2,
            2=>1,
            3=>1
        ),

        'SNOOP_API' => true,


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
