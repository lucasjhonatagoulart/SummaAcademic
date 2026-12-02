<?php
/*
 * CONFIGURAÇÃO DO PARQUE DE TI
 * Copie este arquivo para config.php (mesma pasta) e preencha com os dados do banco
 * criado no hPanel da Hostinger (Bancos de dados › Gerenciamento). O config.php não vai para o repositório.
 */
$CONFIG = [
    // Servidor MySQL: na Hostinger é sempre localhost
    'db_host' => 'localhost',
    // Nome do banco, algo como u123456789_ti
    'db_name' => 'u123456789_ti',
    // Usuário do MySQL, algo como u123456789_ti
    'db_user' => 'u123456789_ti',
    // Senha do usuário do banco (definida ao criar o banco no hPanel)
    'db_pass' => 'SUA_SENHA_AQUI',

    // Não altere: "mysql" na hospedagem.
    'db_driver' => 'mysql',

    // Fuso horário usado nos registros.
    'timezone' => 'America/Sao_Paulo',
];
