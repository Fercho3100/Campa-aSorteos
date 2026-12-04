<?php

// Plantilla "Fiesta": promo de consumo masivo (snacks, tortillas, refrescos). Bloques de
// color audaces, insignias tipo sticker, bordes ondulados y confeti. Todo sale de los
// tokens del tema: la marca puede cambiar colores y sigue viéndose bien.
return [
    'name' => 'Fiesta',
    'description' => 'Vibrante y enérgica, para consumo masivo: colores audaces, stickers, confeti y una ruleta para revelar el premio.',
    'theme' => [
        'primary_color' => '#d7261e',
        'secondary_color' => '#ffc928',
        'background_color' => '#fff7e8',
        'text_color' => '#24140c',
        'font_pair' => 'impacto',
        'radius' => 'redondeado',
    ],
    'blocks' => [
        ['type' => 'hero', 'data' => [
            'title' => '{campaign}',
            'subtitle' => 'Comprá tus productos {brand}, {accion} y girá la ruleta. ¡Hay premios todos los días!',
        ]],
        ['type' => 'how_it_works', 'data' => [
            'title' => 'Así de fácil',
            'steps' => [
                'Comprá cualquier producto participante.',
                '{Accion} en esta página.',
                'Girá la ruleta y descubrí al instante si ganaste.',
            ],
        ]],
        ['type' => 'participate', 'data' => []],
        ['type' => 'prizes', 'data' => [
            'title' => 'Premios para todos los gustos',
            'text' => 'Cada {fuente} es una oportunidad nueva. Entre más comprás, más chances tenés.',
        ]],
        ['type' => 'countdown', 'data' => ['title' => '¡Que no se te pase! La promo termina en', 'target' => 'end']],
        ['type' => 'cta', 'data' => [
            'text' => '¿Ya compraste? {Accion} y girá la ruleta.',
            'button_label' => '¡A jugar!',
        ]],
        ['type' => 'faq', 'data' => ['title' => 'Preguntas frecuentes']],
    ],
    'game' => 'ruleta',
    'sectionClass' => 'fi-section fi-wide',
];
