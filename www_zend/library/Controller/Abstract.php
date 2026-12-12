<?php

class Controller_Abstract extends Zend_Controller_Action
{

    public function init()
    {
		$acl = Zend_Registry::getInstance()->get('acl');
		$action = $this->getRequest()->getActionName();
		$controller = $this->getRequest()->getControllerName();
		if($acl->isAllowed(null,$controller,$action)){
			return true;
		}
		//Si el usuario no está autenticado, redireccionarlo al login
		if(!Zend_Auth::getInstance()->hasIdentity()){
			// Las barras codificadas en la ruta pueden causar un 404 antes de llegar a Zend.
			$request = $this->getRequest();
			$redirect = $request->getPathInfo();
			$query = http_build_query($request->getQuery(), '', '&');
			if ($query !== '') {
				$redirect .= '?' . $query;
			}
			$this->_helper->redirector->gotoUrlAndExit('/index/login?redirect=' . rawurlencode($redirect));
		}
		//Si el usuario tiene identidad (hizo sesión), se verifica su rol
		$usuario = new Zend_Session_Namespace('usuario');
		if($acl->isAllowed($usuario->rol,$controller,$action)){
			return true;
		}//else:lo de abajo. Cuando el usuario registrado y habiendo inciado sesión intententa ingresar
		// a zona donde no tiene permiso
		$this->_helper->redirector->gotoSimpleAndExit('permiso', 'error');
    }
}

