<?php

class Controlador
{
    //modelos
    public function modelo($modelo)
    {
        require_once '../app/modelos/'.$modelo.'.php';
        return new $modelo();
    }

    public function vista($vista, $datos = [])
    {
        $ruta = '../app/vistas/'.$vista.'.php';
        if(count($datos) > 0)
        {
            extract($datos, EXTR_PREFIX_SAME, 'acg_');
        }
        if(file_exists($ruta))
        {
            require_once '../app/vistas/'.$vista.'.php';
        }else{
            die('Error 404: La vista no existe');
        }
        
    }
}