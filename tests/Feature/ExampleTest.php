<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_the_application_returns_a_successful_response(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200)
            ->assertSee('Freelance Marketplace')
            ->assertSee('https://drive.google.com/drive/folders/18eDl1MtI71AchsBPnxOGnOsh6fNG6aGz?usp=drive_link');
    }
}
