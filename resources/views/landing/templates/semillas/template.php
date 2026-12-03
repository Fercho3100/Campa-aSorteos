<?php

// Plantilla "Semillas": hecha a la medida de Semillas Saludables (semillassaludables.com).
// Verde de la marca, franja amarilla con textura, ola entre secciones, botones tipo píldora,
// Poppins + Quicksand y un tarro de maní ilustrado. Sirve para snacks, frutos secos y alimentos.
return [
    'name' => 'Semillas',
    'description' => 'A la medida de Semillas Saludables: verde y amarillo, ola, tarro de maní ilustrado. Ideal para snacks y frutos secos.',
    'theme' => [
        'primary_color' => '#009844',
        'secondary_color' => '#ffb200',
        'background_color' => '#f7f1e8',
        'text_color' => '#282932',
        'font_pair' => 'natural',
        'radius' => 'pildora',
    ],
    'blocks' => [
        ['type' => 'hero', 'data' => [
            'title' => '{campaign}',
            'subtitle' => 'Sabor, frescura y premios en cada bocadito.',
        ]],
        ['type' => 'countdown', 'data' => ['title' => 'La promo cierra en', 'target' => 'end']],
        ['type' => 'how_it_works', 'data' => [
            'title' => 'Participar es así de fácil',
            'steps' => [
                'Comprá tu maní, mix o fruto seco favorito de {brand}.',
                'Registrate una sola vez y {accion}.',
                'Girá la tómbola y mirá al instante si ganaste.',
            ],
        ]],
        ['type' => 'participate', 'data' => []],
        ['type' => 'prizes', 'data' => [
            'title' => 'Premios que dan energía',
            'text' => 'Hay premios todos los días. Entre más veces participés, más oportunidades tenés.',
        ]],
        ['type' => 'text', 'data' => [
            'title' => 'Sabor auténtico, hecho en Costa Rica',
            'body' => '{brand} escoge los mejores granos, los tuesta con cuidado y los empaca para que lleguen frescos a tus manos.',
        ]],
        ['type' => 'cta', 'data' => [
            'text' => '¿Otro bocadito? Cada {fuente} es una nueva oportunidad de ganar.',
            'button_label' => 'Volver a participar',
        ]],
        ['type' => 'faq', 'data' => ['title' => 'Preguntas frecuentes']],
    ],
    'game' => 'tombola',
];
