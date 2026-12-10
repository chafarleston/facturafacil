<?php

namespace Tests\Unit;

use App\Services\SystemMapService;
use Tests\TestCase;

class SystemMapServiceTest extends TestCase
{
    public function test_builds_the_system_map_from_curated_and_real_data(): void
    {
        $map = (new SystemMapService())->build();

        $this->assertNotEmpty($map['modules']);
        $this->assertNotEmpty($map['routes']);
        $this->assertNotEmpty($map['classes']);
        $this->assertNotEmpty($map['views']);
        $this->assertNotEmpty($map['flows']);
        $this->assertNotEmpty($map['nodes']);
        $this->assertNotEmpty($map['edges']);

        $moduleIds = array_column($map['modules'], 'id');
        $this->assertContains('pos', $moduleIds);
        $this->assertContains('restaurant', $moduleIds);
        $this->assertContains('sunat', $moduleIds);

        $nodeIds = array_column($map['nodes'], 'id');
        $this->assertContains('controller:PosController', $nodeIds);
        $this->assertContains('service:GreenterService', $nodeIds);
        $this->assertContains('model:Invoice', $nodeIds);

        $routeNames = array_column($map['routes'], 'name');
        $this->assertContains('pos.store', $routeNames);
        $this->assertContains('system-map.index', $routeNames);

        $flowIds = array_column($map['flows'], 'id');
        $this->assertContains('pos-factura', $flowIds);
        $this->assertContains('restaurant-kitchen', $flowIds);
    }
}
