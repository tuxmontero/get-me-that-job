<?php

use Illuminate\Support\Facades\Redis;

it('reports a healthy application', function (): void {
    Redis::shouldReceive('connection')->once()->andReturnSelf();
    Redis::shouldReceive('ping')->once()->andReturnTrue();

    $this->artisan('app:health')->assertSuccessful();
});
