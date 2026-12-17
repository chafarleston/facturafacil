<?php

namespace Tests\Feature;

use App\Services\ProductLabelService;
use Tests\TestCase;

class ProductLabelPdfTest extends TestCase
{
    private function product(int $id = 10): object
    {
        return (object) [
            'id' => $id,
            'codigo' => 'PROD' . str_pad((string) $id, 5, '0', STR_PAD_LEFT),
            'codigo_barras' => '7501234567968',
            'descripcion' => 'Piña Jarra',
            'precio' => 12.5,
        ];
    }

    private function contarPaginas(string $pdf): int
    {
        preg_match_all('/\/Type\s*\/Page\b/', $pdf, $matches);

        return count($matches[0]);
    }

    public function test_genera_pdf_en_rollo_de_una_y_dos_columnas(): void
    {
        $service = new ProductLabelService();
        $products = collect([$this->product()]);

        $rollOne = $service->generatePdf($products, [10 => 2], '50x25', ProductLabelService::MODE_ROLL_1);
        $this->assertSame(2, $rollOne['labels_count']);
        $this->assertStringStartsWith('%PDF', $rollOne['pdf']);
        $this->assertSame(2, $this->contarPaginas($rollOne['pdf']));

        $rollTwo = $service->generatePdf($products, [10 => 2], '50x25', ProductLabelService::MODE_ROLL_2);
        $this->assertSame(2, $rollTwo['labels_count']);
        $this->assertStringStartsWith('%PDF', $rollTwo['pdf']);
        $this->assertSame(1, $this->contarPaginas($rollTwo['pdf']));
    }

    public function test_genera_pdf_en_hoja_a4(): void
    {
        $service = new ProductLabelService();

        $result = $service->generatePdf(
            collect([$this->product(10), $this->product(11)]),
            [10 => 2, 11 => 1],
            '50x25',
            ProductLabelService::MODE_A4
        );

        $this->assertSame(3, $result['labels_count']);
        $this->assertStringStartsWith('%PDF', $result['pdf']);
        $this->assertSame(1, $this->contarPaginas($result['pdf']));
    }

    public function test_genera_pdf_con_modo_edicion_y_texto_extra(): void
    {
        $service = new ProductLabelService();

        $result = $service->generatePdf(
            collect([$this->product()]),
            [10 => 1],
            '50x25',
            ProductLabelService::MODE_ROLL_1,
            [
                'escala_texto' => 1.25,
                'escala_codigo' => 1.25,
                'texto_extra' => 'OFERTA',
            ]
        );

        $this->assertSame(1, $result['labels_count']);
        $this->assertStringStartsWith('%PDF', $result['pdf']);
        $this->assertSame(1, $this->contarPaginas($result['pdf']));
    }

    public function test_genera_pdf_con_diseno_personalizado_del_editor_grafico(): void
    {
        $service = new ProductLabelService();
        $layout = $service->defaultLayout($service->getSize('50x25'));
        $layout['descripcion']['font_size'] = 9;
        $layout['precio']['y'] = 16;
        $layout['extra'] = array_merge($layout['extra'], [
            'visible' => true,
            'text' => 'OFERTA',
            'y' => 10,
            'h' => 4,
        ]);

        $result = $service->generatePdf(
            collect([$this->product()]),
            [10 => 2],
            '50x25',
            ProductLabelService::MODE_ROLL_1,
            [],
            $layout
        );

        $this->assertSame(2, $result['labels_count']);
        $this->assertStringStartsWith('%PDF', $result['pdf']);
        $this->assertSame(2, $this->contarPaginas($result['pdf']));
    }

    public function test_rechaza_rollo_de_dos_columnas_con_medida_incompatible(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        (new ProductLabelService())->generatePdf(
            collect([$this->product()]),
            [10 => 1],
            '57x32',
            ProductLabelService::MODE_ROLL_2
        );
    }

    public function test_rechaza_mas_de_dos_mil_etiquetas(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $products = collect([$this->product(10), $this->product(11), $this->product(12), $this->product(13), $this->product(14)]);
        $copies = [10 => 500, 11 => 500, 12 => 500, 13 => 500, 14 => 1];

        (new ProductLabelService())->generatePdf($products, $copies, '50x25', ProductLabelService::MODE_ROLL_1);
    }
}
