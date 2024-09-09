<?php
class Login extends Controlador
{
    private $loginModel;

    public function __construct()
    {
        //echo 'Controlador login cargado';
        $this->loginModel = $this->modelo('LoginModel');
    }

    public function index()
    {

    }
}