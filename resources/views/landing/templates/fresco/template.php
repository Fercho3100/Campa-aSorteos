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
            'subtitle' => 'Comprá tu producto favorito de {brand}, {accion} y raspá la tarjeta: al instante sabés si ganaste.',
        ]],
        ['type' => 'countdown', 'data' => ['title' => 'La promo cierra en', 'target' => 'end']],
        ['type' => 'participate', 'data' => []],
        ['type' => 'how_it_works', 'data' => [
            'title' => 'Participar es así de fácil',
            'steps' => [
                'Elegí cualquier producto participante de {brand}.',
                'Registrate una sola vez y {accion}.',
                'Raspá la tarjeta y mirá al instante si ganaste.',
            ],
        ]],
        ['type' => 'prizes', 'data' => [
            'title' => 'Premios que refrescan',
            'text' => 'Hay premios todos los días. Entre más veces participés, más oportunidades tenés.',
        ]],
        ['type' => 'cta', 'data' => [
            'text' => '¿Hiciste otra compra? Cada {fuente} es una nueva oportunidad de ganar.',
            'button_label' => 'Volver a participar',
        ]],
        ['type' => 'faq', 'data' => ['title' => 'Preguntas frecuentes']],
    ],
    'game' => 'raspadita',
    'sectionClass' => 'fr-wide',
];
