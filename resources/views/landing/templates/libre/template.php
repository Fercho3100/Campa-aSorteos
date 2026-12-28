<?php

// Plantilla "Libre": base limpia para armar la landing desde cero. Todo se define con
// los colores, la tipografía y los bloques que elija la marca.
return [
    'name' => 'Libre (desde cero)',
    'description' => 'Base limpia y neutra: elegís colores, tipografía y armás las secciones a tu gusto.',
    'theme' => [
        'primary_color' => '#2563eb',
        'secondary_color' => '#e0e7ff',
        'background_color' => '#f8fafc',
        'text_color' => '#0f172a',
        'font_pair' => 'fresca',
        'radius' => 'redondeado',
    ],
    'blocks' => [
        ['type' => 'hero', 'data' => ['title' => '{campaign}', 'subtitle' => 'Comprá, {accion} y descubrí al instante si ganaste.']],
        ['type' => 'participate', 'data' => []],
        ['type' => 'prizes', 'data' => ['title' => 'Premios']],
    ],
    'game' => 'tombola',
];
