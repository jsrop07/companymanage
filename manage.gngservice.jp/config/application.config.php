<?php
return array(
    'modules' => array(
        'Common',
        'Batch',
        'Resources',
        'Attendance',
        'AttendanceV2',
        'User',
        'Order',
        'Notice',
        'Master',
        'Benefits',
        'Optionalservice',
    ),
    'module_listener_options' => array(
        'module_paths' => array(
            './module',
            './vendor',
        ),
        'config_glob_paths' => array(
            'config/autoload/{,*.}{global,local}.php',
        ),
    ),
);
