<?php

namespace Core;

if(!defined('C8L6K7E')){
    header("Location: /");
    die("Erro: Página não encontrada<br>");
}

/**
 * Configurações básicas do site.
 *
 * @author Cesar <cesar@celke.com.br>
 */

abstract class Config
{
    /**
     * Possui as constantes com as configurações.
     * Configurações de endereço do projeto.
     * Página principal do projeto.
     * Credenciais de acesso ao banco de dados
     * E-mail do administrador.
     * 
     * @return void
     */
    protected function configAdm(): void
    {
        $url = rtrim(getenv('APP_URL') ?: 'http://localhost:8000', '/') . '/';
        define('URL', $url);
        define('URLADM', $url);

        define('CONTROLLER', 'Login');
        define('METODO', 'index');
        define('CONTROLLERERRO', 'Login');

        define('HOST', getenv('DB_HOST') ?: '127.0.0.1');
        define('USER', getenv('DB_USER') ?: 'root');
        define('PASS', getenv('DB_PASSWORD') ?: '');
        define('DBNAME', getenv('DB_NAME') ?: 'celke');
        define('PORT', (int) (getenv('DB_PORT') ?: 3306));

        define('EMAILADM', getenv('ADMIN_EMAIL') ?: 'admin@example.com');
        define('ALLOWREGISTER', getenv('ALLOW_REGISTRATION') === 'true');
    }
}
