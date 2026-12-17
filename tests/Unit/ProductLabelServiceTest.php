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

    public function test_modo_edicion_agranda_texto_codigo_y_agrega_texto_extra(): void
    {
        $service = new ProductLabelService();
        $size = $service->getSize('50x25');

        $edited = $service->resolveEdition($size, [
            'escala_texto' => 1.5,
            'escala_codigo' => 1.5,
            'texto_extra' => '  OFERTA   ESPECIAL  ',
        ]);

        $this->assertGreaterThan($size['desc_pt'], $edited['desc_pt']);
        $this->assertGreaterThan($size['price_pt'], $edited['price_pt']);
        $this->assertGreaterThan($size['barcode_height'], $edited['barcode_height']);
        $this->assertSame('OFERTA ESPECIAL', $edited['extra_text']);
        $this->assertGreaterThanOrEqual(1, $edited['desc_lines']);
        $this->assertGreaterThanOrEqual(3.5, $edited['extra_pt']);
    }

    public function test_modo_edicion_limita_escalas_y_conserva_texto_largo_en_una_linea(): void
    {
        $service = new ProductLabelService();
        $size = $service->getSize('33x19');

        $edited = $service->resolveEdition($size, [
            'escala_texto' => 9,
            'escala_codigo' => 9,
            'texto_extra' => str_repeat('Texto extra muy largo ', 10),
        ]);

        $this->assertSame(round($size['desc_pt'] * 1.5, 2), $edited['desc_pt']);
        $this->assertStringEndsWith('…', $edited['extra_text']);
        $this->assertStringNotContainsString("\n", $edited['extra_text']);
    }

    public function test_layout_por_defecto_y_normalizacion_limitan_elementos_a_la_etiqueta(): void
    {
        $service = new ProductLabelService();
        $size = $service->getSize('50x25');
        $default = $service->defaultLayout($size);

        foreach (['descripcion', 'precio', 'codigo', 'extra'] as $key) {
            $this->assertArrayHasKey($key, $default);
        }

        $layout = $service->normalizeLayout([
            'descripcion' => ['x' => -5, 'y' => 99, 'w' => 999, 'h' => 1, 'font_size' => 99],
            'codigo' => ['x' => 48, 'y' => 24, 'w' => 1, 'h' => 1, 'font_size' => 1],
            'extra' => ['visible' => true, 'text' => '  OFERTA   ESPECIAL  '],
        ], $size);

        $this->assertGreaterThanOrEqual(0, $layout['descripcion']['x']);
        $this->assertLessThanOrEqual($size['width'], $layout['descripcion']['x'] + $layout['descripcion']['w']);
        $this->assertLessThanOrEqual($size['height'], $layout['descripcion']['y'] + $layout['descripcion']['h']);
        $this->assertSame(30.0, $layout['descripcion']['font_size']);
        $this->assertGreaterThanOrEqual(8.0, $layout['codigo']['w']);
        $this->assertGreaterThanOrEqual(4.0, $layout['codigo']['h']);
        $this->assertTrue($layout['extra']['visible']);
        $this->assertSame('OFERTA ESPECIAL', $layout['extra']['text']);
    }

    public function test_ajusta_texto_a_la_caja_del_editor_grafico(): void
    {
        $service = new ProductLabelService();
        $box = ['x' => 0, 'y' => 0, 'w' => 20, 'h' => 6, 'font_size' => 7];
        $fitted = $service->fitTextInBox(str_repeat('Texto muy largo para la caja ', 5), $box);
        $lines = explode("\n", $fitted);

        $this->assertStringEndsWith('…', $fitted);
        $this->assertLessThanOrEqual(2, count($lines));
        $this->assertTrue(mb_check_encoding($fitted, 'UTF-8'));
    }
}
