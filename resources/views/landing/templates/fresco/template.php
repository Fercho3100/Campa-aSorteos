<?php

// Plantilla "Fresco": luminosa, natural y aireada. Degradados suaves, formas orgánicas,
// botones tipo píldora y mucho espacio en blanco. Pensada para bebidas, lácteos,
// productos saludables y cuidado personal.
return [
    'name' => 'Fresco',
    'description' => 'Luminosa y natural: degradados suaves, formas orgánicas y mucho aire. Ideal para bebidas, lácteos y productos saludables.',
    'theme' => [
        'primary_color' => '#0f766e',
        'secondary_color' => '#c8f2e4',
        'background_color' => '#f6fbf9',
        'text_color' => '#10302a',
        'font_pair' => 'fresca',
        'radius' => 'pildora',
    ],
    'blocks' => [
        ['type' => 'hero', 'data' => [
            'title' => '{campaign}',
            'subtitle' => 'Cada empaque de {brand} trae un código. Ingresalo, raspá la tarjeta y descubrí al instante si ganaste.',
        ]],
        ['type' => 'countdown', 'data' => ['title' => 'La promo cierra en', 'target' => 'end']],
        ['type' => 'how_it_works', 'data' => [
            'title' => 'Participar es así de fácil',
            'steps' => [
                'Comprá tu producto favorito de {brand}.',
                'Registrate una sola vez y escribí el código del empaque.',
                'Raspá la tarjeta y mirá al instante si ganaste.',
            ],
        ]],
        ['type' => 'participate', 'data' => []],
        ['type' => 'prizes', 'data' => [
            'title' => 'Premios que refrescan',
            'text' => 'Hay premios todos los días. Entre más códigos ingresés, más oportunidades tenés.',
        ]],
        ['type' => 'cta', 'data' => [
            'text' => '¿Tenés otro empaque a mano? Cada código es una nueva oportunidad.',
            'button_label' => 'Ingresar otro código',
        ]],
        ['type' => 'faq', 'data' => ['title' => 'Preguntas frecuentes']],
    ],
    'game' => 'raspadita',
];
