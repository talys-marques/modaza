<?php
/** Atendimento ao cliente (/atendimento-ao-cliente/): canais, formulário, garantia e perguntas. */

// Formulário: título da seção + os campos (desenhados por partials/formulario.php, enviados por assets/script.js)
$formulario = modaza_campo_secao('Formulário', true);
$formulario['fields'] += [
    'campos' => Field::list('Campos do formulário', 'Campo', [
        'rotulo' => Field::text('Rótulo', 'O nome que aparece acima do campo. Ex.: Telefone ou WhatsApp. No campo oculto, só identifica o campo aqui no painel.'),
        'tipo' => Field::select('Tipo', [
            'texto' => 'Texto (uma linha)',
            'email' => 'E-mail',
            'telefone' => 'Telefone',
            'texto_longo' => 'Texto longo (mensagem)',
            'lista' => 'Lista de opções',
            'caixa' => 'Caixa de marcar',
            'oculto' => 'Oculto (não aparece; envia o valor fixo à Emarsys)',
        ], 'O primeiro campo de e-mail é o e-mail do contato na Emarsys. O oculto precisa do ID do campo na Emarsys e não entra no e-mail.'),
        'emarsys' => Field::text('ID do campo na Emarsys', 'Passado pelo time de CRM. Ex.: inp_1. Vazio: o campo não vai para a Emarsys (só entra no e-mail, quando não há ID do formulário).'),
        'obrigatorio' => Field::select('Obrigatório', ['' => 'Não', 'sim' => 'Sim'], 'Sim: o formulário só envia com o campo preenchido (na caixa de marcar, marcada).'),
        'opcoes' => Field::textarea('Opções da lista', 'Só para "Lista de opções". Uma por linha. Ex.: Dúvida. Se a Emarsys pedir um código para a opção, escreva Texto | código. Ex.: Dúvida | 1'),
        'valor' => Field::text('Valor fixo', 'Oculto: o valor enviado sempre. Ex.: Site Modaza. Caixa de marcar: o valor enviado quando marcada (vazio: Sim).'),
        'exemplo' => Field::text('Texto de exemplo dentro do campo', 'Some quando a pessoa digita. Ex.: Se for sobre um produto, informe o nome ou o código (SKU). Na lista de opções, troca o "Selecione".'),
        'largura' => Field::select('Largura', ['' => 'Linha inteira', 'meia' => 'Meia linha'], 'Dois campos seguidos de meia linha ficam lado a lado (no celular, um embaixo do outro).'),
    ], 'rotulo', 'Na ordem em que aparecem. Use as setas para mudar a ordem; campos ocultos podem ficar em qualquer posição.'),
    'emarsys_form' => Field::text('ID do formulário na Emarsys', 'Preenchido pelo time de CRM. Ex.: 1520. Vazio: o formulário abre um e-mail para o endereço de contato de "Contatos, revendas e rodapé", com todos os campos preenchidos.'),
];

return [
    'label' => 'Atendimento ao cliente',
    'order' => 42,
    'schema' => 'ContactPage',
    'description' => 'Canais de contato, formulário (campos e envio para a Emarsys) e perguntas frequentes. O WhatsApp, o e-mail e as perguntas vêm de "Contatos, revendas e rodapé".',
    'fields' => [
        'lead' => Field::textarea('Texto de abertura'),
        'formulario' => $formulario,
        'garantia' => modaza_campo_secao('Chamada para a garantia', true),
        'faq' => modaza_campo_secao('Perguntas frequentes', true),
    ],
];
