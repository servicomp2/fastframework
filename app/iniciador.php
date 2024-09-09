<?php
session_start();
//Definir la zona horaria de la aplicacion
date_default_timezone_set('America/Caracas');
require_once 'config/config.php';

spl_autoload_register(function($clase){
    require_once 'librerias/'.$clase.'.php';
});