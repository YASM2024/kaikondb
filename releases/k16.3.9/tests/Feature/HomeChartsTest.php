<?php

namespace Tests\Feature;

use Tests\Support\IsolatedDatabase;
use Tests\TestCase;

class HomeChartsTest extends TestCase
{
    public function test_home_loads_chart_library_once_for_visible_charts(): void
    {
        IsolatedDatabase::boot($this);
        $this->withoutVite();
        url()->forceRootUrl('http://localhost');
        $response = $this->get('/')->assertOk();
        $this->assertSame(1, substr_count($response->getContent(), 'chart.min.js'));
        foreach (['LITERATURES' => 'literatures', 'INVENTORY' => 'species'] as $flag => $key) {
            $this->assertSame(config('kaikon.'.$flag) == 1,
                str_contains($response->getContent(), 'id="mychart-pie-'.$key.'"'));
        }
        $this->getJson('/chart')->assertOk()->assertJsonStructure(['literatures', 'species']);
    }
}
