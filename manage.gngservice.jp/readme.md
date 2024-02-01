
# init
php composer.phar install

# add hosts
127.0.0.1    local.manage.gngservice.jp

# built in server on
php -S 127.0.0.1:8080 -t public

# open urls
local.manage.gngservice.jp

# page list
## loginPart 20240201 Edit
loginController-> user/controller/indexcontroller/217 login layout
loginPhtml->  \module\User\view\user\index\loginstart.phtml
loginLayout-> \module\Optionalservice\view\layout\loginlayout.phtml 

## gngsiteadmin/system/log Not yet
breadcrumb (optional->index, pushlog/ notice->list, register/ res)
\module\Optionalservice\view\common\system\index.phtml
