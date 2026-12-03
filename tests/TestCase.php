<?php

namespace Tests;

use App\Support\Formules;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Http;

abstract class TestCase extends BaseTestCase
{
    use CreatesApplication;

    protected function setUp(): void
    {
        parent::setUp();

        // Aucun test ne doit joindre la vraie application Focus Rent : sans
        // Http::fake(), FocusRentApi échoue et la vitrine affiche les
        // formules de secours des fichiers de langue.
        Http::preventStrayRequests();
        Formules::reinitialiser();
    }
}
