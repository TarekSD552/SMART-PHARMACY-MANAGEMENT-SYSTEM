<?php

if (!is_dir('/tmp/views')) {
    mkdir('/tmp/views', 0777, true);
}

putenv('VIEW_COMPILED_PATH=/tmp/views');
$_ENV['VIEW_COMPILED_PATH'] = '/tmp/views';
$_SERVER['HTTPS'] = 'on';
$_SERVER['HTTP_X_FORWARDED_PROTO'] = 'https';
$_SERVER['HTTP_HOST'] = 'smart-pharmacy-management-system-blue.vercel.app';

require __DIR__.'/../public/index.php';
