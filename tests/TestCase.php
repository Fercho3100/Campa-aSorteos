<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Mail;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Cada premio dispara un correo con PDF (dompdf, ~0.3 s). Por defecto no se envía en
        // los tests; WinnerNotificationsTest verifica el contenido real del correo y del PDF.
        Mail::fake();
    }
}
