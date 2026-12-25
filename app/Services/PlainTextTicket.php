<?PHP
namespace App\Services;

class PlainTextTicket
{
    private $text = '';
    private $format = 'text';
    private $width = 48;
    
    public function __construct(string $format = 'text', int $width = 48)
    {
        $this->format = $format;
        $this->width = max(20, min(64, $width));
    }

    public static function widthForPaper(string $paperSize = '80mm'): int
    {
        return $paperSize === '58mm' ? 32 : 48;
    }
    
    public function center(string $text, string $char = ' '): void
    {
        $len = strlen($this->clean($text));
        $total = $this->width - $len;
        if ($total < 0) $total = 0;
        $left = intval($total / 2);
        $right = $total - $left;
        $this->text .= str_repeat($char, $left) . $text . str_repeat($char, $right) . "\n";
    }
    
    public function centerWrapped(string $text, string $char = ' '): void
    {
        foreach (explode("\n", wordwrap($text, $this->width, "\n", false)) as $line) {
            $this->center(trim($line), $char);
        }
    }

    public function left(string $text): void
    {
        $this->text .= $text . "\n";
    }
    
    public function right(string $text): void
    {
        $clean = $this->clean($text);
        $pad = $this->width - strlen($clean);
        if ($pad < 0) $pad = 0;
        $this->text .= str_repeat(' ', $pad) . $text . "\n";
    }
    
    public function twoColumns(string $left, string $right, string $glue = ' '): void
    {
        $cleanL = $this->clean($left);
        $cleanR = $this->clean($right);
        $dots = $this->width - strlen($cleanL) - strlen($cleanR);
        if ($dots < 1) $dots = 1;
        $this->text .= $left . str_repeat($glue, $dots) . $right . "\n";
    }
    
    public function itemLine(string $qty, string $name, string $total): void
    {
        $line = $qty . ' ' . $name;
        $clean = $this->clean($line);
        $pad = $this->width - strlen($clean) - strlen($this->clean($total));
        if ($pad < 0) { $line = substr($line, 0, $pad - 3) . '...'; $pad = 1; }
        $this->text .= $line . str_repeat(' ', $pad) . $total . "\n";
    }
    
    public function separator(string $char = '-'): void
    {
        $this->text .= str_repeat($char, $this->width) . "\n";
    }
    
    public function blank(): void
    {
        $this->text .= "\n";
    }
    
    public function text(string $text): void
    {
        $this->left($text);
    }

    public function textWrapped(string $text): void
    {
        foreach (explode("\n", wordwrap($text, $this->width, "\n", false)) as $line) {
            $this->left($line);
        }
    }
    
    public function getText(): string
    {
        return $this->text;
    }
    
    public function getEscPos(string $fontSize = 'normal'): string
    {
        $lines = explode("\n", $this->text);
        $out = "\x1B\x40"; // INIT
        // ESC !: normal o doble altura para comandas
        $out .= $fontSize === 'large' ? "\x1B\x21\x10" : "\x1B\x21\x00";

        // Mediana: +25% de interlineado (aproximación ESC/POS)
        if ($fontSize === 'medium') {
            $out .= "\x1B\x33\x26"; // ESC 3 38: separación vertical ampliada
        } elseif ($fontSize === 'large') {
            $out .= "\x1B\x33\x3C"; // ESC 3 60: espacio para doble altura
        } else {
            $out .= "\x1B\x32"; // interlineado por defecto
        }

        $out .= "\x1B\x74\x02"; // CP850
        foreach ($lines as $line) {
            $trimmed = rtrim($line, " \t\r\n");
            $encoded = $this->utf8ToCp850($trimmed);
            $out .= $encoded . "\x0A";
        }
        $out .= "\x1B\x64\x05"; // FEED 5
        $out .= "\x1D\x56\x00"; // CUT
        return $out;
    }
    
    private function utf8ToCp850(string $text): string
    {
        $map = [
            'á' => "\xA0", 'é' => "\x82", 'í' => "\xA1", 'ó' => "\xA2", 'ú' => "\xA3",
            'Á' => "\xB5", 'É' => "\x90", 'Í' => "\xD6", 'Ó' => "\xE0", 'Ú' => "\xE9",
            'ñ' => "\xA4", 'Ñ' => "\xA5", 'ü' => "\x81", 'Ü' => "\x9A",
            '¡' => "\xA6", '¿' => "\xA8",
            '°' => "\xF8", '¬' => "\xAA",
        ];
        return strtr($text, $map);
    }
    
    protected function clean(string $text): string
    {
        $clean = strtr($text, [
            'á'=>'a','é'=>'e','í'=>'i','ó'=>'o','ú'=>'u',
            'Á'=>'A','É'=>'E','Í'=>'I','Ó'=>'O','Ú'=>'U',
            'ñ'=>'n','Ñ'=>'N','ü'=>'u','Ü'=>'U',
        ]);
        return $clean;
    }
    
    protected function buildQR(): string
    {
        return '';
    }
    
    public function setQR(string $data): void
    {
    }
    
    public static function kitchenTicket($order, string $format = 'text', string $dest = 'cocina', int $width = 48, string $fontSize = 'normal'): string
    {
        $t = new self($format, $width);
        $t->buildKitchenHeader($order, $dest);
        if (($order->delivery_type ?? 'local') === 'web') {
            if ($order->delivery_zone) {
                $t->textWrapped('Zona: ' . $order->delivery_zone);
            }
            $t->textWrapped('Cliente: ' . ($order->customer_name ?? ''));
            $t->textWrapped('Direccion: ' . ($order->delivery_address ?? ''));
            if ($order->delivery_reference) {
                $t->textWrapped('Referencia: ' . $order->delivery_reference);
            }
            $t->textWrapped('Contacto: ' . ($order->contact_number ?? ''));
        }
        $t->separator();
        $t->itemLine('CANT.', 'DESCRIPCIÓN', '');
        $items = $order->items ?? $order->pendingItems ?? [];
        foreach ($items as $item) {
            if ($item->kitchen_status === 'CANCELLED') continue;
            $t->itemLine(number_format($item->quantity, $item->quantity == intval($item->quantity) ? 0 : 2), $item->product_name, '');
            if ($item->notes) $t->text('    Nota: ' . $item->notes);
            if ($item->auxiliary_items) {
                $names = \App\Models\AuxiliaryItem::whereIn('id', $item->auxiliary_items)->pluck('name')->toArray();
                if ($names) $t->text('    + ' . implode(', ', $names));
            }
        }
        $t->separator();
        $t->text('Hora: ' . now()->format('H:i:s'));
        return $format === 'escpos' ? $t->getEscPos($fontSize) : $t->getText();
    }
    
    public static function prebillTicket($order, string $format = 'text', int $width = 48): string
    {
        $company = \App\Models\Company::find($order->company_id);
        $t = new self($format, $width);
        $t->buildPrebillHeader($order, $company);
        $t->separator();
        foreach ($order->items as $item) {
            if ($item->kitchen_status === 'CANCELLED') continue;
            if ($item->paid_invoice_id) continue;
            $totalItem = $item->unit_price * $item->quantity;
            $t->itemLine(number_format($item->quantity, 0), $item->product_name, 'S/ ' . number_format($totalItem, 2));
        }
        $t->separator();
        $t->twoColumns('SUBTOTAL:', 'S/ ' . number_format($order->subtotal ?? $order->total, 2));
        $igvPercent = $order->igvPercent
            ?? ($company?->getActiveIgvPercent() ?? 18);
        $t->twoColumns('IGV (' . $igvPercent . '%):', 'S/ ' . number_format($order->igv ?? 0, 2));
        $t->twoColumns('TOTAL:', 'S/ ' . number_format($order->total, 2));
        $t->separator();
        $t->centerWrapped('Esto no es un comprobante de venta, si desea pedir boleta o factura escriba sus datos.');
        $t->blank();
        $t->center('Gracias por su visita');
        return $format === 'escpos' ? $t->getEscPos() : $t->getText();
    }
    
    public static function invoiceTicket($invoice, string $format = 'text'): string
    {
        return ''; // Use Greenter PDF instead
    }
    
    public static function cancelNotification($order, $item, string $format = 'text', string $dest = 'cocina', int $width = 48): string
    {
        $t = new self($format, $width);
        $t->center('*** ANULACIÓN ' . self::destLabel($dest) . ' ***', '*');
        $t->blank();
        $t->text('Pedido: ' . $order->order_number);
        $t->text('Producto: ' . $item->product_name);
        $t->text('Cantidad: ' . $item->quantity);
        $t->text('Anulado por: ' . ($item->cancelledBy->name ?? 'Usuario'));
        $t->blank();
        $t->separator();
        return $format === 'escpos' ? $t->getEscPos() : $t->getText();
    }
    
    public static function cancelNotificationGrouped($order, string $format = 'text', string $dest = 'cocina', int $width = 48): string
    {
        $t = new self($format, $width);
        $t->buildCancelHeader($order, $dest);
        $items = $order->items->where('kds_destination', $dest);
        $firstItem = $items->first();
        if ($firstItem && $firstItem->cancelledBy) {
            $t->text('Anulado por: ' . $firstItem->cancelledBy->name);
        }
        $t->separator();
        $t->itemLine('CANT.', 'DESCRIPCIÓN', '');
        foreach ($items as $item) {
            $t->itemLine(number_format($item->quantity, 0), $item->product_name, '');
        }
        return $format === 'escpos' ? $t->getEscPos() : $t->getText();
    }
    
    protected function buildCancelHeader($order, string $dest = 'cocina'): void
    {
        $this->center('*** ANULACIÓN ' . self::destLabel($dest) . ' ***', '*');
        $this->blank();
        $this->text('Pedido: ' . $order->order_number);
        if ($order->order_type === 'kiosko') {
            $this->text('Autoservicio');
        } elseif ($order->table) {
            $this->text('Mesa: ' . $order->table->name);
        }
        $this->text('Hora: ' . now()->format('H:i:s'));
    }
    
    public static function cashRegisterSummary($cashregister, array $data, string $format = 'text', int $width = 48, string $title = 'CIERRE DE CAJA'): string
    {
        $t = new self($format, $width);
        $t->center('*** ' . strtoupper($title) . ' ***', '*');
        $t->blank();
        $t->text('Caja #' . $cashregister->id);
        $t->text('Apertura: ' . ($cashregister->fecha_apertura ? $cashregister->fecha_apertura->format('d/m H:i') : ''));
        $t->text((str_contains(strtoupper($title), 'PRECUADRE') ? 'Precuadre: ' : 'Cierre: ') . now()->format('d/m H:i'));
        $t->separator();
        $t->center('RESUMEN POR DOCUMENTO');
        $facturas = $data['facturas'] ?? collect();
        $boletas = $data['boletas'] ?? collect();
        $nvs = $data['nvs'] ?? collect();
        if ($facturas->count() > 0) $t->twoColumns('Facturas:', $facturas->count() . ' und - S/ ' . number_format($facturas->sum('total'), 2));
        if ($boletas->count() > 0) $t->twoColumns('Boletas:', $boletas->count() . ' und - S/ ' . number_format($boletas->sum('total'), 2));
        if ($nvs->count() > 0) $t->twoColumns('Notas Venta:', $nvs->count() . ' und - S/ ' . number_format($nvs->sum('total'), 2));
        $t->separator();
        $t->twoColumns('Total Ventas:', 'S/ ' . number_format($data['total_ventas'] ?? 0, 2));
        $t->separator();
        $t->center('POR METODO DE PAGO');
        foreach (['efectivo','tarjeta','yape','plin','otro'] as $met) {
            $label = ucfirst($met);
            $amount = $data[$met] ?? 0;
            if ($amount > 0) $t->twoColumns($label . ':', 'S/ ' . number_format($amount, 2));
        }
        $t->separator();

        $ventas = $data['ventas'] ?? collect();
        $rc = $data['reportConfig'] ?? null;
        $mostrarComprobantes = $rc === null || $rc->mostrar_lista_comprobantes;
        $mostrarProductos = $rc === null || $rc->mostrar_productos_vendidos;
        $mostrarLineas = $rc === null || $rc->mostrar_lineas_eliminadas;

        if ($mostrarComprobantes && $ventas->count() > 0) {
            $t->center('COMPROBANTES');
            foreach ($ventas as $venta) {
                $full = $venta->full_number ?? '';
                $cliente = $venta->customer->nombre ?? 'Clientes Varios';
                $pago = $venta->metodo_pago ?? 'EFECTIVO';
                $t->text($full . ' - S/ ' . number_format($venta->total, 2));
                $t->text('  ' . $cliente . ' (' . $pago . ')');
            }
            $t->separator();
        }

        $categorias = $data['categoriasVentas'] ?? [];
        if (count($categorias) > 0) {
            $t->center('POR CATEGORIA');
            foreach ($categorias as $cat => $d) {
                $t->twoColumns($d['cantidad'] . 'x ' . $cat, 'S/ ' . number_format($d['total'], 2));
            }
            $t->separator();
        }

        $productos = $data['productosVendidos'] ?? [];
        if ($mostrarProductos && count($productos) > 0) {
            $t->center('PRODUCTOS VENDIDOS');
            foreach ($productos as $prod => $d) {
                $t->twoColumns($d['cantidad'] . 'x ' . $prod, 'S/ ' . number_format($d['total'], 2));
            }
            $t->separator();
        }

        $lineas = $data['lineasEliminadas'] ?? collect();
        if ($mostrarLineas && $lineas->count() > 0) {
            $t->center('LINEAS ELIMINADAS');
            foreach ($lineas as $item) {
                $t->text('x' . number_format($item->quantity, 0) . ' - ' . $item->product_name);
            }
            $t->separator();
        }

        $t->text('Monto apertura: S/ ' . number_format($cashregister->monto_apertura ?? 0, 2));
        $t->text('Monto cierre: S/ ' . number_format($cashregister->monto_cierre ?? 0, 2));
        $t->separator();
        $t->center('INGRESOS Y GASTOS');
        $t->twoColumns('Ingresos:', 'S/ ' . number_format($data['totalIngresos'] ?? 0, 2));
        $t->twoColumns('Egresos:', 'S/ ' . number_format($data['totalEgresos'] ?? 0, 2));
        $saldoFinal = (float) ($data['saldoFinalEfectivo'] ?? 0);
        $t->twoColumns('SALDO FINAL EFECTIVO:', (($saldoFinal >= 0) ? '' : '-') . 'S/ ' . number_format(abs($saldoFinal), 2));
        $movimientos = $data['movimientos'] ?? collect();
        if ($movimientos->count() > 0) {
            $t->center('MOVIMIENTOS');
            foreach ($movimientos as $mov) {
                $t->text(($mov->tipo === 'INGRESO' ? 'I ' : 'E ') . $mov->motivo . ' - S/ ' . number_format($mov->monto, 2));
            }
        }

        $diferenciaPagos = (float) ($data['diferenciaPagos'] ?? 0);
        if ($diferenciaPagos > 0.009) {
            $t->separator();
            $t->center('PAGOS INCOMPLETOS: FALTAN S/ ' . number_format($diferenciaPagos, 2));
        }
        return $format === 'escpos' ? $t->getEscPos() : $t->getText();
    }

    public static function autoPedidoTicket($order, string $format = 'text', int $width = 48): string
    {
        $t = new self($format, $width);
        $t->center('*** AUTO PEDIDO ***', '*');
        $t->center('Realcomputer POS');
        $t->blank();
        $t->center($order->order_number, ' ');

        if (($order->delivery_type ?? 'local') === 'web') {
            $t->blank();
            $t->center('*** DELIVERY ***', '*');
            if ($order->delivery_zone) {
                $t->textWrapped('Zona: ' . $order->delivery_zone);
            }
            $t->textWrapped('Cliente: ' . ($order->customer_name ?? ''));
            $t->textWrapped('Direccion: ' . ($order->delivery_address ?? ''));
            if ($order->delivery_reference) {
                $t->textWrapped('Referencia: ' . $order->delivery_reference);
            }
            $t->textWrapped('Contacto: ' . ($order->contact_number ?? ''));
        }

        $items = collect($order->items);
        $auxiliaryNames = \App\Models\AuxiliaryItem::namesByIds(
            $items->flatMap(fn ($item) => is_array($item->auxiliary_items) ? $item->auxiliary_items : [])->all()
        );

        $t->separator();
        foreach ($items as $item) {
            if ($item->kds_destination === 'delivery') {
                continue;
            }
            $t->itemLine(number_format($item->quantity, 0), $item->product_name, 'S/ ' . number_format($item->total, 2));

            $names = collect($item->auxiliary_items ?? [])
                ->map(fn ($id) => $auxiliaryNames[$id] ?? null)
                ->filter()
                ->values();

            if ($names->isNotEmpty()) {
                $t->text('    + ' . $names->implode(', '));
            }
        }
        $t->separator();
        if ($order->delivery_fee > 0) {
            $t->twoColumns('Envio:', 'S/ ' . number_format($order->delivery_fee, 2));
        }
        $t->twoColumns('TOTAL:', 'S/ ' . number_format($order->total, 2));
        $t->blank();
        $t->center('Pase a Caja para pagar');
        $t->center('Gracias por su pedido!');
        $t->blank();
        $t->text('Fecha: ' . now()->format('d/m/Y H:i'));
        return $format === 'escpos' ? $t->getEscPos() : $t->getText();
    }

    protected static function destLabel(string $dest): string
    {
        return match($dest) { 'cocina2' => 'COCINA 2', 'bar' => 'BAR', default => 'COCINA' };
    }

    protected function buildKitchenHeader($order, string $dest = 'cocina'): void
    {
        $this->center('*** ' . self::destLabel($dest) . ' ***', '*');
        $this->blank();
        $this->text('Pedido: ' . $order->order_number);
        if ($order->order_type === 'kiosko') {
            $this->text('Autoservicio');
        } elseif ($order->table) {
            $this->text('Mesa: ' . $order->table->name);
        }
        if ($order->user) $this->text('Mozo: ' . $order->user->name);
        $this->text('Hora: ' . now()->format('H:i:s'));
    }
    
    protected function buildPrebillHeader($order, $company = null): void
    {
        $company = $company ?: \App\Models\Company::find($order->company_id);
        if ($company) {
            $nombre = $company->nombre_comercial ?: $company->razon_social;
            if ($nombre) $this->centerWrapped($nombre);
            if ($company->ruc) $this->center('RUC: ' . $company->ruc);
            if ($company->direccion) $this->centerWrapped($company->direccion);
            if ($company->telefono) $this->center('Tel: ' . $company->telefono);
            if ($company->email) $this->centerWrapped($company->email);
            $this->separator();
        }
        $this->center('*** PRECUENTA ***', '*');
        $this->blank();
        $this->text('Pedido: ' . $order->order_number);
        if ($order->order_type === 'kiosko') {
            $this->text('Autoservicio');
        } elseif ($order->table) {
            $this->text('Mesa: ' . $order->table->name);
        }
        $this->text('Hora: ' . now()->format('H:i:s'));
    }
}
