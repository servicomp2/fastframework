<?php
//Mapear URL controlador/metodo/parametro
class Core
{
    protected $controladorActual = 'login';
    protected $metodoActual = 'index';
    protected $parametros = [];

    public function __construct()
    {
        $url = $this->getUrl();
            //controlador
        if(!isset($url[0]))
        {
            $url[0] = $this->controladorActual;
            header('Location: http://'.$_SERVER['HTTP_HOST'].$_SERVER['REQUEST_URI'].$url[0]);
        }
        
        if(file_exists('../app/controladores/'.ucwords($url[0]).'.php'))
        {
            $this->controladorActual = ucwords($url[0]);
            unset($url[0]);
        }else{
            $this->controladorActual = 'E404';
            unset($url[0]);
        }

        require_once '../app/controladores/'.$this->controladorActual.'.php';
        $this->controladorActual = new $this->controladorActual;

        //metodo
        if(isset($url[1]))
        {
            if(method_exists($this->controladorActual, $url[1]))
            {
                $this->metodoActual = $url[1];
                unset($url[1]);
                
                $metodo = $this->metodoActual;
                //echo $this->controladorActual->$metodo();
            }else{
                die('<br>Error 404: Método <strong><em>'.strtoupper($url[1]).'</em></strong> no disponible');
            }
        }else{
            $metodo = $this->metodoActual;
        }

        //parametros
        $this->parametros = $url ? array_values($url) : [];
        if(count($this->parametros) > 0){
            call_user_func_array([$this->controladorActual, $this->metodoActual], $this->parametros);
        }else{
            echo $this->controladorActual->$metodo();
        }
        
    }

    public function getUrl()
    {
        if(isset($_GET['url']))
        {
            $url = rtrim($_GET['url'],'/');
            $url = filter_var($url, FILTER_SANITIZE_URL);
            $url = explode('/', $url);
            return $url;
        }
    }

}  