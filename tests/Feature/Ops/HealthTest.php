<?php

declare(strict_types=1);

use Tests\TestCase;

it('/up menjawab 200 bila database terjangkau (FR-034)', function (): void {
    /** @var TestCase $this */
    $this->get('http://tiaraaksara.sch.id/up')->assertOk();
});

it('/up menjawab 500 bila database tidak terjangkau', function (): void {
    config([
        'app.debug' => false,
        'database.default' => 'putus',
        'database.connections.putus' => [
            'driver' => 'mariadb',
            'host' => '127.0.0.1',
            'port' => 1,
            'database' => 'tidak_ada',
            'username' => 'tidak_ada',
            'password' => '',
        ],
    ]);

    /** @var TestCase $this */
    $this->get('http://tiaraaksara.sch.id/up')->assertStatus(500);
});
