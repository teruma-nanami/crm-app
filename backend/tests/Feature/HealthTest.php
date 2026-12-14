<?php

namespace Tests\Feature;

use Tests\TestCase;

class HealthTest extends TestCase
{
    public function test_ヘルスチェックが200を返す(): void
    {
        $this->get('/up')->assertOk();
    }
}
