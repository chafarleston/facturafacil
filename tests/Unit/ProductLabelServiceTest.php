<?php

namespace Tests\Unit;

use App\Services\ProductLabelService;
use PHPUnit\Framework\TestCase;

class ProductLabelServiceTest extends TestCase
{
    public function test_incluye_las_medidas_estandar_solicitadas(): void
    {
        $sizes = (new ProductLabelService())->sizes();

        foreach (['32x25', '33x19', '50x25', '50x30', '57x32', '58x40', '60x40', '100x50'] as $key) {
            $this->assertArrayHasKey($key, $sizes);
        }
    }

    public function test_rollo_de_dos_columnas_solo_admite_etiquetas_de_hasta_50_mm(): void
    {
        $service = new ProductLabelService();

        $this->assertTrue($service->supportsTwoColumns($service->getSize('50x25')));
        $this->assertTrue($service->supportsTwoColumns($service->getSize('32x25')));
        $this->assertFalse($service->supportsTwoColumns($service->getSize('57x32')));
        $this->assertFalse($service->supportsTwoColumns($service->getSize('100x50')));

        $this->expectException(\InvalidArgumentException::class);
        $service->validateConfiguration(ProductLabelService::MODE_ROLL_2, '57x32');
    }

    public function test_genera_codigo_de_barras_y_respeta_copias_por_producto(): void
    {
        $service = new ProductLabelService();
        $product = (object) [
            'id' => 10,
            'codigo' => 'PROD00010',
            'codigo_barras' => '7501234567968',
            'descripcion' => 'Piña Jarra',
            'precio' => 12.5,
        ];

        $labels = $service->buildLabels(collect([$product]), [10 => 3], $service->getSize('50x25'));

        $this->assertCount(3, $labels);
        $this->assertSame('S/ 12.50', $labels[0]['precio']);
        $this->assertSame('7501234567968', $labels[0]['barcode_text']);
        $this->assertStringStartsWith('data:image/png;base64,', $labels[0]['barcode_image']);
        $this->assertStringContainsString('Piña', $labels[0]['descripcion']);
    }

    public function test_usa_codigo_interno_si_no_hay_codigo_de_barras(): void
    {
        $service = new ProductLabelService();
        $product = (object) [
            'id' => 11,
            'codigo' => 'PROD00011',
            'codigo_barras' => null,
            'descripcion' => 'Producto de prueba',
            'precio' => 5,
        ];

        $labels = $service->buildLabels(collect([$product]), [], $service->getSize('50x25'));

        $this->assertSame('PROD00011', $labels[0]['barcode_text']);
        $this->assertNotNull($labels[0]['barcode_image']);
    }

    public function test_recorta_descripcion_larga_al_maximo_de_lineas(): void
    {
        $service = new ProductLabelService();
        $size = $service->getSize('33x19');

        $description = $service->fitDescription('Producto con una descripción extremadamente larga que no cabe en una etiqueta pequeña', $size);
        $lines = explode("\n", $description);

        $this->assertLessThanOrEqual($size['desc_lines'], count($lines));
        $this->assertStringEndsWith('…', $description);
        $this->assertTrue(mb_check_encoding($description, 'UTF-8'));
    }
}
