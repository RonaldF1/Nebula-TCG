<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Las pruebas no deben depender de que `npm run build` se haya
        // ejecutado antes. Sin esto, cualquier vista con @vite(...)
        // (home, catalogo/*, carrito/*) rompe en CI con "Vite manifest
        // not found" aunque la funcionalidad esté perfectamente bien.
        $this->withoutVite();
    }
}
