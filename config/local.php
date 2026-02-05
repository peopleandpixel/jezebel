<?php

return array (
  'template' => 
  array (
    'path' => '/home/jens/PhpstormProjects/jezebel/config/../templates',
    'temp' => '/home/jens/PhpstormProjects/jezebel/config/../tmp/templates',
    'auto_refresh' => true,
  ),
  'db' => 
  array (
    'driver' => 'sqlite',
    'database' => '/home/jens/PhpstormProjects/jezebel/config/../var/database.sqlite',
  ),
  'app' => 
  array (
    'env' => 'development',
    'debug' => true,
    'wizard_completed' => true,
  ),
  'asterisk' => 
  array (
    'ami' => 
    array (
      'host' => '192.168.1.253',
      'port' => '5038',
      'username' => 'admin',
      'secret' => 'admin',
      'timeout' => 10,
      'ws_port' => 8081,
    ),
    'cdr_db' => 
    array (
      'driver' => 'mysql',
      'host' => '192.168.1.8',
      'database' => 'asterisk',
      'username' => 'asterisk',
      'password' => 'asterisk',
    ),
    'ari' => 
    array (
      'host' => '192.168.1.253',
      'port' => '8088',
      'username' => 'admin',
      'password' => 'admin',
      'app_name' => 'jezebel',
    ),
    'config_path' => '/etc/asterisk/',
  ),
  'geoip' => 
  array (
    'database_path' => '/home/jens/PhpstormProjects/jezebel/config/../db/geoip/GeoLite2-City.mmdb',
    'license_key' => '',
    'update_url' => 'https://download.maxmind.com/app/geoip_download?edition_id=GeoLite2-City&suffix=tar.gz&license_key=',
  ),
  'cache' => 
  array (
    'driver' => 'file',
    'path' => '/home/jens/PhpstormProjects/jezebel/config/../tmp/cache',
    'redis' => 
    array (
      'host' => '127.0.0.1',
      'port' => 6379,
      'password' => NULL,
      'database' => 0,
    ),
  ),
);
