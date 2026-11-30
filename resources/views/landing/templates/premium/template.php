<?php

// Plantilla "Premium": elegante y de alto contraste. Fondo oscuro profundo, acentos
// dorados, titulares serif y detalles finos (filetes, marcos, brillo discreto). Pensada
// para marcas premium y premios grandes (carro, viaje, electrónica, café, licores…).
return [
    'name' => 'Premium',
    'description' => 'Elegante y exclusiva: fondo oscuro, acentos dorados y titulares serif. Ideal para premios grandes y marcas de lujo.',
    'theme' => [
        'primary_color' => '#c6a15b',
        'secondary_color' => '#efe3c8',
        'background_color' => '#0e0d0b',
        'text_color' => '#f4efe6',
        'font_pair' => 'elegante',
        'radius' => 'recto',
    ],
    'blocks' => [
        ['type' => 'hero', 'data' => [
            'title' => '{campaign}',
            'subtitle' => 'Cada compra es una invitación. Ingresá tu código y descubrí al instante si el gran premio es tuyo.',
        ]],
        ['type' => 'countdown', 'data' => ['title' => 'La promoción cierra en', 'target' => 'end']],
        ['type' => 'prizes', 'data' => [
            'title' => 'Premios a la altura',
            'text' => 'Una selección pensada para celebrar en grande.',
        ]],
        ['type' => 'how_it_works', 'data' => [
            'title' => 'Tres pasos, un gran momento',
            'steps' => [
                'Comprá tu producto {brand} participante.',
                'Ingresá el código impreso en el empaque.',
                'Girá la tómbola y descubrí tu premio al instante.',
            ],
        ]],
        ['type' => 'participate', 'data' => []],
        ['type' => 'faq', 'data' => ['title' => 'Preguntas frecuentes']],
        ['type' => 'cta', 'data' => [
            'text' => 'El próximo ganador puede ser vos.',
            'button_label' => 'Participar ahora',
        ]],
    ],
    'game' => 'tombola',
];
