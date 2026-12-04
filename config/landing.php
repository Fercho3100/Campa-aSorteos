<?php

/*
 * Opciones de diseño de la landing que ofrece el panel. Las plantillas viven en
 * resources/views/landing/templates/{clave}/ (ver App\Landing\TemplateRegistry).
 */
return [
    // Pares tipográficos (Bunny Fonts: compatible con GDPR, sin rastreo). heading / body.
    'fonts' => [
        'moderna' => ['label' => 'Moderna (Poppins + Inter)', 'heading' => 'Poppins', 'body' => 'Inter', 'family' => 'poppins:600,700,800|inter:400,500,600'],
        'divertida' => ['label' => 'Divertida (Baloo 2 + Nunito)', 'heading' => 'Baloo 2', 'body' => 'Nunito', 'family' => 'baloo-2:600,700,800|nunito:400,600,700'],
        'elegante' => ['label' => 'Elegante (Playfair Display + Lato)', 'heading' => 'Playfair Display', 'body' => 'Lato', 'family' => 'playfair-display:600,700,800|lato:400,700'],
        'fresca' => ['label' => 'Fresca (DM Sans)', 'heading' => 'DM Sans', 'body' => 'DM Sans', 'family' => 'dm-sans:400,500,700'],
        'impacto' => ['label' => 'Impacto (Archivo Black + Archivo)', 'heading' => 'Archivo Black', 'body' => 'Archivo', 'family' => 'archivo-black:400|archivo:400,500,700'],
        'natural' => ['label' => 'Natural (Poppins + Quicksand)', 'heading' => 'Poppins', 'body' => 'Quicksand', 'family' => 'poppins:600,700,800|quicksand:500,600,700'],
        'amigable' => ['label' => 'Amigable (Fredoka + Nunito)', 'heading' => 'Fredoka', 'body' => 'Nunito', 'family' => 'fredoka:500,600,700|nunito:400,600,700'],
    ],

    // Redondeo de tarjetas y botones.
    'radius' => [
        'recto' => ['label' => 'Recto', 'value' => '0px'],
        'suave' => ['label' => 'Suave', 'value' => '10px'],
        'redondeado' => ['label' => 'Redondeado', 'value' => '18px'],
        'pildora' => ['label' => 'Muy redondeado', 'value' => '28px'],
    ],
];
