<?php

return [
    'between' => ['numeric' => 'O campo :attribute precisa ficar entre :min e :max.'],
    'boolean' => 'O campo :attribute é inválido.',
    'decimal' => 'Use no máximo duas casas decimais em :attribute.',
    'in' => 'Escolha uma opção válida.',
    'integer' => 'O campo :attribute precisa ser um número inteiro.',
    'numeric' => 'O campo :attribute precisa ser um número.',
    'url' => 'Informe um endereço completo, começando por http:// ou https://.',
    'accepted' => 'É preciso aceitar os Termos de Uso e a Política de Privacidade.',
    'after' => 'Informe uma :attribute válida.',
    'before_or_equal' => 'É preciso ter 18 anos ou mais para criar uma loja.',
    'date' => 'Informe uma data válida.',
    'email' => 'Informe um e-mail válido.',
    'max' => ['string' => 'O campo :attribute aceita no máximo :max caracteres.'],
    'min' => ['string' => 'O campo :attribute precisa de pelo menos :min caracteres.'],
    'password' => [
        'mixed' => 'A senha precisa ter letra maiúscula e minúscula.',
        'numbers' => 'A senha precisa ter pelo menos um número.',
    ],
    'regex' => 'Informe um :attribute válido, com DDD.',
    'required' => 'Preencha o campo :attribute.',
    'string' => 'O campo :attribute é inválido.',
    'unique' => 'Este :attribute já está em uso.',
    'attributes' => [
        'name' => 'nome', 'price_monthly' => 'valor mensal', 'billing_cycle_days' => 'ciclo em dias',
        'trial_days' => 'dias de teste', 'max_products' => 'limite de produtos', 'description' => 'descrição',
        'evolution_url' => 'endereço da Evolution API', 'n8n_webhook_url' => 'endereço do n8n', 'email' => 'e-mail', 'phone' => 'telefone', 'birth_date' => 'data de nascimento',
        'password' => 'senha', 'store_name' => 'nome da loja', 'slug' => 'endereço da loja',
    ],
];
