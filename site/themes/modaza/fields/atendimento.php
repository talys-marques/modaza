<?php
/** Atendimento ao cliente (/atendimento-ao-cliente/): canais, formulário, garantia e perguntas. */
return [
    'label' => 'Atendimento ao cliente',
    'order' => 42,
    'schema' => 'ContactPage',
    'description' => 'Canais de contato, formulário e perguntas frequentes. O WhatsApp, o e-mail, os assuntos do formulário e as perguntas vêm de "Contatos, revendas e rodapé".',
    'fields' => [
        'lead' => Field::textarea('Texto de abertura'),
        'formulario' => modaza_campo_secao('Formulário', true),
        'garantia' => modaza_campo_secao('Chamada para a garantia', true),
        'faq' => modaza_campo_secao('Perguntas frequentes', true),
    ],
];
