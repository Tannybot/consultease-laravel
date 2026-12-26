<?php

namespace Tests;

use Illuminate\Contracts\Console\Kernel;

trait CreatesApplication
{
    /**
     * Creates the application.
     *
     * @return \Illuminate\Foundation\Application
     */
    public function createApplication()
    {
        $app = require __DIR__.'/../bootstrap/app.php';

        $app->make(Kernel::class)->bootstrap();

        // Pin the resolved configuration too, even when a local .env sets DATABASE_URL.
        $app['config']->set([
            'app.key' => 'base64:'.base64_encode(random_bytes(32)),
            'database.default' => 'sqlite',
            'database.connections.sqlite.url' => null,
            'database.connections.sqlite.database' => ':memory:',
            'database.connections.sqlite.foreign_key_constraints' => true,
            'session.driver' => 'array',
            'app.debug' => false,
            'college.support' => true,
            'college.dean' => null,
            'services.google.client_id' => 'test',
            'services.google.client_secret' => bin2hex(random_bytes(16)),
            'services.google.redirect' => 'http://localhost/auth/google/callback',
            'services.emailjs' => ['user_id' => null, 'service_id' => null, 'template_id' => null],
            'mail.default' => 'array',
            'cors.allowed_origins' => [],
            'cache.default' => 'array',
        ]);

        return $app;
    }
}
