<?php

/*
 | Palavras que nunca podem ser slug de loja, porque pertencem ao próprio sistema.
 | Toda rota nova na raiz do domínio precisa entrar aqui.
 */
return [
    'painel-dev', 'admin', 'administrator', 'login', 'logout', 'register', 'cadastro',
    'recuperar-senha', 'reset-password', 'dashboard', 'painel', 'cozinha', 'balcao',
    'entregador', 'delivery', 'api', 'webhooks', 'privacidade', 'termos', 'denuncia',
    'planos', 'assinatura', 'checkout', 'storage', 'assets', 'build', 'livewire', 'sanctum',
    // Rotas do próprio sistema, além da lista da T001
    'loja-indisponivel', 'up', 'guia-visual', 'entrar', 'sair', 'criar-loja', 'criar-conta', 'primeiro-acesso',
    'descadastrar-marketing', 'preferencias-cookies',
];
