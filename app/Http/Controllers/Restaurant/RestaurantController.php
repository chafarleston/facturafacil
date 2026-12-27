<?php

namespace App\Http\Controllers\Restaurant;

use App\Http\Controllers\Controller;
use App\Models\Floor;
use App\Models\RestaurantTable;
use App\Models\RestaurantOrder;
use App\Models\RestaurantOrderItem;
use App\Models\RestaurantKitchenBatch;
use App\Models\Product;
use App\Models\Category;
use App\Models\Company;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Serie;
use App\Models\CashRegister;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use App\Events\KitchenOrderUpdated;
use App\Services\PrintServerService;
use App\Services\PrintService;
use App\Services\KitchenBatchService;
use App\Services\InventoryService;
use App\Services\PaymentValidationService;
use App\Services\SunatCustomerStatusService;
use Barryvdh\DomPDF\Facade\Pdf;

class RestaurantController extends Controller
{
    // Clientes activos para el modal de cobro; sin la caché de 5 minutos del index.
    public function customers(): \Illuminate\Http\JsonResponse
    {
        $companyId = Company::mainCompanyId();

        $customers = Customer::where('company_id', $companyId)
            ->where('estado', 'ACTIVO')
            ->orderBy('nombre')
            ->get(['id', 'nombre', 'documento_tipo', 'documento_numero']);

        return response()->json(['customers' => $customers]);
    }

    public function index(Request $request, PrintServerService $printServer)
    {
        $companyId = $request->company_id ?? Company::first()->id;

        $cajaAbierta = CashRegister::where('company_id', $companyId)
            ->where('estado', 'ABIERTA')
            ->first();

        $floors = Floor::where('company_id', $companyId)
            ->active()
            ->ordered()
            ->with(['tables' => function($q) use ($companyId) {
                $q->excludeKiosko()->with(['orders' => function($oq) use ($companyId) {
                    $oq->whereNotIn('status', ['COMPLETED', 'CANCELLED'])
                       ->withCount('items');
                }]);
            }])
            ->get();

        $auxiliaryItems = \App\Models\AuxiliaryItem::where('company_id', $companyId)
            ->active()
            ->orderBy('name')
            ->get(['id', 'name']);

        $products = Cache::remember('restaurant_products_' . $companyId, 300, function() use ($companyId) {
            return Product::where('company_id', $companyId)
                ->where('estado', 'ACTIVO')
                ->orderBy('descripcion')
                ->get();
        });

        $categories = Cache::remember('restaurant_categories_' . $companyId, 300, function() use ($companyId) {
            return Category::where('company_id', $companyId)
                ->whereIn('estado', ['ACTIVO', 'ACT'])
                ->orderBy('nombre')
                ->get();
        });

        $customers = Cache::remember('restaurant_customers_' . $companyId, 300, function() use ($companyId) {
            return Customer::where('company_id', $companyId)
                ->where('estado', 'ACTIVO')
                ->get();
        });

        $series = Serie::where('company_id', $companyId)
            ->where('estado', 'ACTIVO')
            ->whereIn('tipo_documento', ['01', '03', 'NV'])
            ->get();

        $company = Company::find($companyId);
        $orderMode = $company->order_mode ?? 'kds';
        $printServerRunning = $printServer->isServerRunning();
        $igvPercent = $company ? $company->getActiveIgvPercent() : 18;

        $showProductImages = \App\Models\Setting::showProductImages('restaurant');
        $showCategoryImages = \App\Models\Setting::showCategoryImages('restaurant');
        $categoriesOnly = \App\Models\Setting::categoriesOnly('restaurant');
        $idleTimeout = \App\Models\Setting::restaurantIdleTimeout();

        return view('restaurant.index', compact('floors', 'products', 'categories', 'customers', 'series', 'companyId', 'orderMode', 'printServerRunning', 'igvPercent', 'cajaAbierta', 'showProductImages', 'showCategoryImages', 'categoriesOnly', 'idleTimeout', 'auxiliaryItems'));
    }

    public function modeIndex()
    {
        $company = Company::getMainCompany();
        $orderMode = $company->order_mode ?? 'kds';
        return view('restaurant.mode', compact('orderMode', 'company'));
    }

    public function toggleMode(Request $request)
    {
        $companyId = $request->company_id ?? Company::first()->id;
        $company = Company::findOrFail($companyId);
        $newMode = $company->order_mode === 'print' ? 'kds' : 'print';
        $company->update(['order_mode' => $newMode]);
        \App\Models\Company::clearCache();
        return back()->with('success', "Modo cambiado a " . ($newMode === 'print' ? 'Impresión 80mm' : 'KDS'));
    }

    public function openTable(Request $request, $tableId)
    {
        try {
            return DB::transaction(function () use ($tableId) {
                $table = RestaurantTable::lockForUpdate()->findOrFail($tableId);
                $userId = Auth::id();

                if ($table->locked_by
                    && !$table->isLockedBy((int) $userId)
                    && !$table->isLockExpired()) {
                    return response()->json([
                        'success' => false,
                        'requires_reload' => true,
                        'message' => 'La mesa fue tomada por otro usuario. Recargue la pantalla.'
                    ], 409);
                }

                $existingOrder = RestaurantOrder::where('table_id', $table->id)
                    ->whereNotIn('status', ['COMPLETED', 'CANCELLED'])
                    ->lockForUpdate()
                    ->first();

                if ($existingOrder) {
                    if (!$table->isLockedBy((int) $userId)) {
                        $table->lock((int) $userId);
                    }

                    return response()->json([
                        'success' => true,
                        'order_id' => $existingOrder->id,
                        'order_number' => $existingOrder->order_number,
                        'message' => 'Pedido existente cargado'
                    ]);
                }

                // Serializa la numeración por empresa para evitar números repetidos entre mozos.
                Company::where('id', $table->company_id)->lockForUpdate()->first();

                $order = RestaurantOrder::create([
                    'company_id' => $table->company_id,
                    'table_id' => $table->id,
                    'user_id' => Auth::id(),
                    'order_number' => RestaurantOrder::generateOrderNumber($table->company_id),
                    'status' => 'OPEN',
                ]);

                $table->update([
                    'status' => 'OCCUPIED',
                    'locked_by' => $userId,
                    'locked_at' => now(),
                ]);

                return response()->json([
                    'success' => true,
                    'order_id' => $order->id,
                    'order_number' => $order->order_number,
                ]);
            });
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ], 500);
        }
    }

    public function getOrder(Request $request, $orderId)
    {
        try {
            $order = RestaurantOrder::with(['items', 'table.floor', 'user'])
                ->where('company_id', Company::mainCompanyId())
                ->find($orderId);

            if (!$order) {
                return response()->json([
                    'success' => false,
                    'not_found' => true,
                    'message' => 'El pedido no existe o fue fusionado.',
                ], 404);
            }

            $activeItems = $order->items->where('kitchen_status', '!=', 'CANCELLED');
            $paidTotal = round($activeItems->whereNotNull('paid_invoice_id')->sum('total'), 2);
            $remainingTotal = round($activeItems->whereNull('paid_invoice_id')->sum('total'), 2);

            return response()->json([
                'success' => true,
                'order' => $order,
                'paid_total' => $paidTotal,
                'remaining_total' => $remainingTotal,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    public function getTableOrder($tableId)
    {
        $order = RestaurantOrder::where('company_id', Company::mainCompanyId())
            ->where('table_id', $tableId)
            ->whereNotIn('status', ['COMPLETED', 'CANCELLED'])
            ->latest('id')
            ->first();

        if (!$order) {
            return response()->json([
                'success' => false,
                'message' => 'La mesa no tiene un pedido activo.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'order' => [
                'id' => $order->id,
                'order_number' => $order->order_number,
                'updated_at' => $order->updated_at?->toJSON(),
            ],
        ]);
    }

    public function addItem(Request $request, $orderId)
    {
        try {
            $validated = $request->validate([
                'product_id' => 'required|exists:products,id',
                'quantity' => ['required', 'numeric', 'min:1', function ($attr, $value, $fail) {
                    if ((float) $value != floor((float) $value)) {
                        $fail('La cantidad debe ser un número entero (1, 2, 3...).');
                    }
                }],
                'notes' => 'nullable|string|max:500',
                'auxiliary_items' => 'nullable|array',
                'auxiliary_items.*' => 'integer|exists:auxiliary_items,id',
            ]);

            $product = Product::findOrFail($validated['product_id']);

            return DB::transaction(function () use ($request, $orderId, $product, $validated) {
            $order = RestaurantOrder::lockForUpdate()->findOrFail($orderId);

            $lockError = $this->tableLockError($order);
            if ($lockError) {
                return $lockError;
            }

            $versionError = $this->orderVersionError($request, $order);
            if ($versionError) {
                return $versionError;
            }

            if (in_array($order->status, ['CANCELLED', 'COMPLETED'], true)) {
                return response()->json([
                    'success' => false,
                    'message' => 'El pedido ya fue anulado o cerrado. Recargue la mesa.'
                ], 400);
            }

            $existingItem = RestaurantOrderItem::where('restaurant_order_id', $order->id)
                ->where('product_id', $product->id)
                ->where('kitchen_status', 'PENDING')
                ->whereNull('paid_invoice_id')
                ->where('notes', $validated['notes'] ?? null)
                ->where('auxiliary_items', json_encode($validated['auxiliary_items'] ?? null))
                ->first();

            if ($existingItem) {
                $existingItem->quantity += $validated['quantity'];
                $existingItem->total = $existingItem->quantity * $existingItem->unit_price;
                if (isset($validated['notes'])) {
                    $existingItem->notes = $validated['notes'];
                }
                $existingItem->save();
                $item = $existingItem;
            } else {
                $item = RestaurantOrderItem::create([
                    'restaurant_order_id' => $order->id,
                    'product_id' => $product->id,
                    'product_name' => $product->descripcion,
                    'quantity' => $validated['quantity'],
                    'unit_price' => $product->precio,
                    'total' => $product->precio * $validated['quantity'],
                    'kitchen_status' => 'PENDING',
                    'notes' => $validated['notes'] ?? null,
                    'auxiliary_items' => $validated['auxiliary_items'] ?? null,
                    'kds_destination' => $product->kds_destination ?? 'cocina',
                ]);
            }

            $this->updateOrderTotals($order);

            return response()->json([
                'success' => true,
                'item' => $item,
                'order_total' => $order->fresh()->total,
            ]);
            });
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
                'line' => $e->getLine(),
            ], 500);
        }
    }

    public function updateItem(Request $request, $itemId)
    {
        $validated = $request->validate([
            'quantity' => 'nullable|numeric|min:0.01',
            'quantity_delta' => 'nullable|integer',
            'notes' => 'nullable|string|max:500',
        ]);

        try {
            return DB::transaction(function () use ($request, $itemId, $validated) {
                $itemRef = RestaurantOrderItem::select('id', 'restaurant_order_id')->findOrFail($itemId);
                $order = RestaurantOrder::with('items')->lockForUpdate()->findOrFail($itemRef->restaurant_order_id);
                $item = RestaurantOrderItem::lockForUpdate()->findOrFail($itemId);

                $lockError = $this->tableLockError($order);
                if ($lockError) {
                    return $lockError;
                }

                $versionError = $this->orderVersionError($request, $order);
                if ($versionError) {
                    return $versionError;
                }

                if ($item->paid_invoice_id) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Este producto ya fue facturado y no se puede modificar.'
                    ], 400);
                }

                if (in_array($order->status, ['CANCELLED', 'COMPLETED'], true)) {
                    return response()->json([
                        'success' => false,
                        'message' => 'El pedido ya fue anulado o cerrado. Recargue la mesa.'
                    ], 400);
                }

                if (isset($validated['quantity_delta'])) {
                    $item->quantity += $validated['quantity_delta'];
                    if ($item->quantity < 1) {
                        $item->quantity = 1;
                    }
                } elseif (isset($validated['quantity'])) {
                    $item->quantity = $validated['quantity'];
                }

                if (array_key_exists('notes', $validated)) {
                    $item->notes = $validated['notes'];
                }

                $item->total = $item->quantity * $item->unit_price;
                $item->save();

                $this->updateOrderTotals($order);

                return response()->json(['success' => true, 'item' => $item]);
            });
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    public function removeItem(Request $request, $itemId)
    {
        try {
            return DB::transaction(function () use ($request, $itemId) {
                $itemRef = RestaurantOrderItem::select('id', 'restaurant_order_id')->findOrFail($itemId);
                $order = RestaurantOrder::with('items')->lockForUpdate()->findOrFail($itemRef->restaurant_order_id);
                $item = RestaurantOrderItem::lockForUpdate()->findOrFail($itemId);

                $lockError = $this->tableLockError($order);
                if ($lockError) {
                    return $lockError;
                }

                $versionError = $this->orderVersionError($request, $order);
                if ($versionError) {
                    return $versionError;
                }

                if ($item->paid_invoice_id) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Este producto ya fue facturado y no se puede eliminar.'
                    ], 400);
                }

                $batchId = $item->kitchen_batch_id;

                if (in_array($item->kitchen_status, ['SENT', 'READY', 'DELIVERED'])) {
                    $adminPassword = $request->input('admin_password');
                    if (!$adminPassword) {
                        return response()->json([
                            'success' => false,
                            'requires_admin' => true,
                            'message' => 'El producto ya está enviado a cocina. Requiere autorización de administrador o cajero.'
                        ]);
                    }

                    if (!$this->checkAuthorizedPassword($adminPassword)) {
                        return response()->json([
                            'success' => false,
                            'message' => 'Contraseña incorrecta'
                        ]);
                    }

                    $item->cancelled_from = $item->kitchen_status;
                    $item->cancelled_at = now();
                    $item->cancelled_by = auth()->id();
                    $item->kitchen_status = 'CANCELLED';
                    $item->save();

                    $company = Company::find($order->company_id);
                    if ($company && ($company->order_mode ?? 'kds') === 'print') {
                        try {
                            $printService = app(PrintService::class);
                            $order->load(['table', 'items']);
                            $printService->printCancelNotification($order, $item);
                        } catch (\Exception $e) {
                            \Log::error('Cancel print error: ' . $e->getMessage());
                        }
                    }
                } else {
                    $item->delete();
                }

                $this->updateOrderTotals($order);

                if ($batchId) {
                    $batch = RestaurantKitchenBatch::find($batchId);
                    if ($batch) {
                        app(KitchenBatchService::class)->cancelBatchIfEmpty($batch);
                    }
                }

                $activeItems = $order->items()->where('kitchen_status', '!=', 'CANCELLED')->count();
                if ($activeItems == 0) {
                    $order->update(['status' => 'CANCELLED']);

                    Log::info('Pedido cancelado por eliminación de todos los ítems', [
                        'order_id' => $order->id,
                        'order_number' => $order->order_number,
                        'user_id' => auth()->id(),
                    ]);

                    $order->kitchenBatches()->update([
                        'status' => RestaurantKitchenBatch::STATUS_CANCELLED,
                        'finished_at' => now(),
                    ]);

                    $this->releaseTableIfFree($order);
                } else {
                    app(KitchenBatchService::class)->syncOrderStatus($order);
                }

                event(new KitchenOrderUpdated($order->company_id, 'kitchen'));
                Cache::put('kitchen_updated_' . $order->company_id, now()->timestamp, 10);
                Cache::put('restaurant_updated_' . $order->company_id, now()->timestamp, 10);

                return response()->json(['success' => true]);
            });
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    public function sendToKitchen(Request $request, $orderId)
    {
        try {
            $result = DB::transaction(function () use ($request, $orderId) {
                $order = RestaurantOrder::with('items')->lockForUpdate()->findOrFail($orderId);

                $lockError = $this->tableLockError($order);
                if ($lockError) {
                    return $lockError;
                }

                $versionError = $this->orderVersionError($request, $order);
                if ($versionError) {
                    return $versionError;
                }

                if (in_array($order->status, ['CANCELLED', 'COMPLETED'], true)) {
                    return response()->json([
                        'success' => false,
                        'message' => 'El pedido ya fue anulado o cerrado. Recargue la mesa.'
                    ], 400);
                }

                $pendingItems = RestaurantOrderItem::where('restaurant_order_id', $order->id)
                    ->where('kitchen_status', 'PENDING')
                    ->whereNull('paid_invoice_id')
                    ->lockForUpdate()
                    ->get();

                if ($pendingItems->isEmpty()) {
                    return response()->json([
                        'success' => false,
                        'message' => 'No hay productos pendientes para enviar'
                    ]);
                }

                $batches = app(KitchenBatchService::class)
                    ->createFromItems($order, $pendingItems, auth()->id());

                if ($batches->isEmpty()) {
                    return response()->json([
                        'success' => false,
                        'requires_reload' => true,
                        'message' => 'El pedido ya fue enviado por otro usuario. Recargue la mesa.'
                    ], 409);
                }

                return [
                    'order' => $order,
                    'items' => $pendingItems,
                    'batches' => $batches,
                ];
            });

            if ($result instanceof \Illuminate\Http\JsonResponse) {
                return $result;
            }

            $order = $result['order'];
            $pendingItems = $result['items'];
            $batches = $result['batches'];

            Log::info('Pedido enviado a cocina', [
                'order_id' => $order->id,
                'order_number' => $order->order_number,
                'mode' => Company::orderMode(),
                'items' => $pendingItems->count(),
                'batches' => $batches->count(),
                'user_id' => auth()->id(),
            ]);

            event(new KitchenOrderUpdated($order->company_id, 'kitchen'));
            Cache::put('kitchen_updated_' . $order->company_id, now()->timestamp, 10);
            Cache::put('restaurant_updated_' . $order->company_id, now()->timestamp, 10);

            $company = Company::find($order->company_id);
            if ($company && ($company->order_mode ?? 'kds') === 'print') {
                try {
                    $printService = app(PrintService::class);
                    $printService->printKitchenOrder($order->fresh(['table.floor', 'user']), $pendingItems);
                } catch (\Exception $e) {
                    \Log::error('Print error: ' . $e->getMessage());
                }
            }

            return response()->json([
                'success' => true,
                'message' => 'Pedido enviado a cocina',
                'items_sent' => $pendingItems->count(),
                'batches' => $batches->map(fn ($batch) => [
                    'id' => $batch->id,
                    'batch_number' => $batch->batch_number,
                    'kds_destination' => $batch->kds_destination,
                ])->values(),
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    public function printKitchenTicket(Request $request, $orderId)
    {
        $order = RestaurantOrder::with(['items' => function($q) {
            $q->whereIn('kitchen_status', ['SENT'])->whereNull('paid_invoice_id');
        }, 'table', 'user'])->findOrFail($orderId);

        if ($order->items->isEmpty()) {
            return back()->with('error', 'No hay productos para imprimir');
        }

        $pdf = Pdf::loadView('restaurant.tickets.kitchen', compact('order'))
            ->setPaper([0, 0, 226.77, 1000], 'portrait')
            ->setOption('margin-top', 0)
            ->setOption('margin-right', 0)
            ->setOption('margin-bottom', 0)
            ->setOption('margin-left', 0)
            ->setOption('encoding', 'UTF-8');
        
        return $pdf->stream('ticket-cocina-' . $order->order_number . '.pdf');
    }

    public function printPrebill(Request $request, $orderId)
    {
$order = RestaurantOrder::with(['items', 'table.floor', 'user'])->findOrFail($orderId);
        $order->setRelation('items', $order->items
            ->where('kitchen_status', '!=', 'CANCELLED')
            ->whereNull('paid_invoice_id'));

        $company = Company::find($order->company_id) ?: Company::getMainCompany();

        $companyRecord = Company::find($order->company_id);
        if ($companyRecord && ($companyRecord->order_mode ?? 'kds') === 'print') {
            try {
                $printService = app(PrintService::class);
                $order->load(['table', 'items']);
                $printService->printPrebill($order);
            } catch (\Exception $e) {
                \Log::error('Prebill print error: ' . $e->getMessage());
            }
        }

        $pdf = Pdf::loadView('restaurant.tickets.prebill', compact('order', 'company'))
            ->setPaper([0, 0, 226.77, 1000], 'portrait')
            ->setOption('margin-top', 0)
            ->setOption('margin-right', 0)
            ->setOption('margin-bottom', 0)
            ->setOption('margin-left', 0)
            ->setOption('encoding', 'UTF-8');
        
        return $pdf->stream('precuenta-' . $order->order_number . '.pdf');
    }

    public function printPrebillTo(Request $request, $orderId, $printerKey)
    {
$order = RestaurantOrder::with(['items', 'table.floor', 'user'])->findOrFail($orderId);
        $order->setRelation('items', $order->items
            ->where('kitchen_status', '!=', 'CANCELLED')
            ->whereNull('paid_invoice_id'));

        try {
            $printService = app(PrintService::class);
            $order->load(['table', 'items']);
            $printService->printPrebill($order, $printerKey);
            return response()->json(['success' => true]);
        } catch (\Exception $e) {
            \Log::error('Prebill print error: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => $e->getMessage()]);
        }
    }

    public function restaurantStream(Request $request)
    {
        $companyId = $request->company_id ?? Company::first()->id;
        
        header('Content-Type: text/event-stream');
        header('Cache-Control: no-cache');
        header('Connection: keep-alive');
        header('X-Accel-Buffering: no');
        
        echo "retry: 2000\n";
        
        while (ob_get_level()) {
            ob_end_clean();
        }
        
        $lastChange = null;
        $lastCacheKey = 'restaurant_updated_' . $companyId;
        
        while (true) {
            if (connection_aborted()) break;
            
            $current = Cache::get($lastCacheKey);
            if ($current !== $lastChange) {
                $lastChange = $current;
                echo "data: updated\n\n";
                flush();
            }
            
            usleep(2000000);
        }
    }

    public function closeOrder(Request $request, $orderId)
    {
        if (auth()->user()->isMozo()) {
            return response()->json(['success' => false, 'message' => 'No tienes permiso para cerrar mesas'], 403);
        }

        return DB::transaction(function () use ($request, $orderId) {
        $order = RestaurantOrder::with('items')->lockForUpdate()->findOrFail($orderId);

        $versionError = $this->orderVersionError($request, $order);
        if ($versionError) {
            return $versionError;
        }

        if (in_array($order->status, ['CANCELLED', 'COMPLETED'], true)) {
            return response()->json([
                'success' => false,
                'message' => 'El pedido ya fue anulado o cerrado. Recargue la mesa.'
            ], 400);
        }

        $unpaidItems = $order->items()
            ->where('kitchen_status', '!=', 'CANCELLED')
            ->whereNull('paid_invoice_id')
            ->count();

        if ($unpaidItems > 0) {
            Log::warning('Intento de cerrar pedido con productos sin cobrar', [
                'order_id' => $order->id,
                'user_id' => auth()->id(),
                'unpaid_items' => $unpaidItems,
            ]);

            return response()->json([
                'success' => false,
                'message' => 'No se puede cerrar: hay productos sin cobrar. Use Cobrar.'
            ], 400);
        }

        $order->update(['status' => 'COMPLETED']);
        $this->releaseTableIfFree($order);

        Log::info('Pedido cerrado', [
            'order_id' => $order->id,
            'order_number' => $order->order_number,
            'user_id' => auth()->id(),
        ]);

        Cache::put('restaurant_updated_' . $order->company_id, now()->timestamp, 10);

        return response()->json([
            'success' => true,
            'message' => 'Mesa cerrada exitosamente'
        ]);
        });
    }

    public function moveTable(Request $request, $orderId)
    {
        try {
            return DB::transaction(function () use ($request, $orderId) {
                $order = RestaurantOrder::with('table')->lockForUpdate()->findOrFail($orderId);

                $lockError = $this->tableLockError($order);
                if ($lockError) {
                    return $lockError;
                }

                $versionError = $this->orderVersionError($request, $order);
                if ($versionError) {
                    return $versionError;
                }

                if (in_array($order->status, ['CANCELLED', 'COMPLETED'], true)) {
                    return response()->json([
                        'success' => false,
                        'message' => 'El pedido ya fue anulado o cerrado. Recargue la mesa.'
                    ], 400);
                }

                if ($order->order_type === 'kiosko') {
                    return response()->json([
                        'success' => false,
                        'message' => 'No se pueden mover pedidos de kiosko.'
                    ], 400);
                }

                if ($order->items()->whereNotNull('paid_invoice_id')->exists()) {
                    return response()->json([
                        'success' => false,
                        'message' => 'El pedido tiene items facturados. No se puede mover a otra mesa.'
                    ], 400);
                }

                $newTableId = $request->input('table_id');

                if (!$newTableId) {
                    return response()->json(['success' => false, 'message' => 'Seleccione una mesa destino']);
                }

                if ($order->table_id == $newTableId) {
                    return response()->json(['success' => false, 'message' => 'La mesa seleccionada es la misma']);
                }

                $newTable = RestaurantTable::lockForUpdate()->findOrFail($newTableId);
                $userId = (int) auth()->id();

                if ($newTable->locked_by
                    && !$newTable->isLockedBy($userId)
                    && !$newTable->isLockExpired()) {
                    return response()->json([
                        'success' => false,
                        'requires_reload' => true,
                        'message' => 'La mesa destino está en uso por otro usuario.'
                    ], 409);
                }

                $destinationOrder = RestaurantOrder::where('table_id', $newTable->id)
                    ->whereNotIn('status', ['COMPLETED', 'CANCELLED'])
                    ->lockForUpdate()
                    ->first();

                if ($destinationOrder) {
                    return response()->json(['success' => false, 'message' => 'La mesa destino ya tiene un pedido activo']);
                }

                $oldTable = $order->table;

                Log::info('Pedido movido de mesa', [
                    'order_id' => $order->id,
                    'order_number' => $order->order_number,
                    'user_id' => auth()->id(),
                    'old_table_id' => $oldTable?->id,
                    'new_table_id' => $newTable->id,
                ]);

                $order->update(['table_id' => $newTableId]);

                if ($oldTable) {
                    $otherOrders = RestaurantOrder::where('table_id', $oldTable->id)
                        ->where('id', '!=', $orderId)
                        ->whereNotIn('status', ['COMPLETED', 'CANCELLED'])
                        ->count();

                    if ($otherOrders == 0) {
                        $oldTable->update([
                            'status' => 'AVAILABLE',
                            'locked_by' => null,
                            'locked_at' => null,
                        ]);
                    }
                }

                $newTable->update([
                    'status' => 'OCCUPIED',
                    'locked_by' => $userId,
                    'locked_at' => now(),
                ]);

                event(new KitchenOrderUpdated($order->company_id, 'kitchen'));
                Cache::put('kitchen_updated_' . $order->company_id, now()->timestamp, 10);
                Cache::put('restaurant_updated_' . $order->company_id, now()->timestamp, 10);

                return response()->json([
                    'success' => true,
                    'message' => 'Pedido movido a ' . $newTable->name,
                    'old_table_id' => $oldTable?->id,
                    'new_table_id' => $newTable->id,
                ]);
            });
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => 'Error al mover: ' . $e->getMessage()], 500);
        }
    }

    public function mergeOrder(Request $request, $orderId)
    {
        if (!auth()->user() || !auth()->user()->hasPermission('manage_order_merge')) {
            return response()->json(['success' => false, 'message' => 'No tienes permiso para fusionar mesas'], 403);
        }

        try {
            return DB::transaction(function () use ($request, $orderId) {
                $order = RestaurantOrder::with('items', 'table')->lockForUpdate()->findOrFail($orderId);

                $lockError = $this->tableLockError($order);
                if ($lockError) {
                    return $lockError;
                }

                $versionError = $this->orderVersionError($request, $order);
                if ($versionError) {
                    return $versionError;
                }

                if (in_array($order->status, ['CANCELLED', 'COMPLETED'], true)) {
                    return response()->json([
                        'success' => false,
                        'message' => 'El pedido ya fue anulado o cerrado. Recargue la mesa.'
                    ], 400);
                }

                $newTableId = $request->input('table_id');

                if (!$newTableId) {
                    return response()->json(['success' => false, 'message' => 'Seleccione una mesa destino']);
                }

                if ($order->table_id == $newTableId) {
                    return response()->json(['success' => false, 'message' => 'La mesa seleccionada es la misma']);
                }

                $newTable = RestaurantTable::lockForUpdate()->findOrFail($newTableId);
                $userId = (int) auth()->id();

                if ($newTable->locked_by
                    && !$newTable->isLockedBy($userId)
                    && !$newTable->isLockExpired()) {
                    return response()->json([
                        'success' => false,
                        'requires_reload' => true,
                        'message' => 'La mesa destino está en uso por otro usuario.'
                    ], 409);
                }

                $destinoOrder = RestaurantOrder::where('table_id', $newTable->id)
                    ->whereNotIn('status', ['COMPLETED', 'CANCELLED'])
                    ->lockForUpdate()
                    ->first();

                if (!$destinoOrder) {
                    return response()->json(['success' => false, 'message' => 'La mesa destino no tiene un pedido activo para fusionar']);
                }

                $expectedDestinationId = $request->input('destination_order_id');
                $expectedDestinationUpdatedAt = $request->input('destination_order_updated_at');

                if ($expectedDestinationId && (int) $destinoOrder->id !== (int) $expectedDestinationId) {
                    return response()->json([
                        'success' => false,
                        'requires_reload' => true,
                        'message' => 'El pedido de la mesa destino cambió. Recargue antes de fusionar.',
                    ], 409);
                }

                if ($expectedDestinationUpdatedAt
                    && (string) $destinoOrder->updated_at?->toJSON() !== (string) $expectedDestinationUpdatedAt) {
                    return response()->json([
                        'success' => false,
                        'requires_reload' => true,
                        'message' => 'El pedido de la mesa destino fue modificado por otro usuario. Recargue antes de fusionar.',
                    ], 409);
                }

                if ($order->order_type === 'kiosko' || $destinoOrder->order_type === 'kiosko') {
                    return response()->json(['success' => false, 'message' => 'No se pueden fusionar pedidos de kiosko']);
                }

                $origenFacturado = $order->items()->whereNotNull('paid_invoice_id')->exists();
                $destinoFacturado = $destinoOrder->items()->whereNotNull('paid_invoice_id')->exists();
                if ($origenFacturado || $destinoFacturado) {
                    return response()->json([
                        'success' => false,
                        'message' => 'No se puede fusionar: hay productos ya facturados en los pedidos'
                    ], 400);
                }

                $oldTable = $order->table;

                Log::info('Pedido fusionado', [
                    'source_order_id' => $order->id,
                    'source_order_number' => $order->order_number,
                    'destination_order_id' => $destinoOrder->id,
                    'user_id' => auth()->id(),
                ]);

                $order->items()->update(['restaurant_order_id' => $destinoOrder->id]);

                foreach ($order->kitchenBatches()->get() as $batch) {
                    $nextNumber = (int) RestaurantKitchenBatch::where('restaurant_order_id', $destinoOrder->id)
                        ->where('kds_destination', $batch->kds_destination)
                        ->max('batch_number') + 1;

                    $batch->update([
                        'restaurant_order_id' => $destinoOrder->id,
                        'batch_number' => $nextNumber,
                    ]);
                }

                $this->updateOrderTotals($destinoOrder);
                app(KitchenBatchService::class)->syncOrderStatus($destinoOrder);

                $order->delete();

                if ($oldTable) {
                    $otherOrders = RestaurantOrder::where('table_id', $oldTable->id)
                        ->whereNotIn('status', ['COMPLETED', 'CANCELLED'])
                        ->count();
                    if ($otherOrders == 0) {
                        $oldTable->update([
                            'status' => 'AVAILABLE',
                            'locked_by' => null,
                            'locked_at' => null,
                        ]);
                    }
                }

                $newTable->update([
                    'status' => 'OCCUPIED',
                    'locked_by' => (int) auth()->id(),
                    'locked_at' => now(),
                ]);

                event(new KitchenOrderUpdated($destinoOrder->company_id, 'kitchen'));
                Cache::put('kitchen_updated_' . $destinoOrder->company_id, now()->timestamp, 10);
                Cache::put('restaurant_updated_' . $destinoOrder->company_id, now()->timestamp, 10);

                return response()->json([
                    'success' => true,
                    'message' => 'Pedidos fusionados en ' . $newTable->name,
                    'old_table_id' => $oldTable?->id,
                    'new_table_id' => $newTable->id,
                ]);
            });
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => 'Error al fusionar: ' . $e->getMessage()], 500);
        }
    }

    public function cancelOrder(Request $request, $orderId)
    {
        if (auth()->user()->isMozo()) {
            return response()->json(['success' => false, 'message' => 'No tienes permiso para anular pedidos'], 403);
        }
        
        return DB::transaction(function () use ($request, $orderId) {
        $order = RestaurantOrder::with('items')->lockForUpdate()->findOrFail($orderId);

        $versionError = $this->orderVersionError($request, $order);
        if ($versionError) {
            return $versionError;
        }

        $hasPaidItems = $order->items->whereNotNull('paid_invoice_id')->isNotEmpty();
        if ($hasPaidItems) {
            return response()->json([
                'success' => false,
                'message' => 'El pedido tiene items ya facturados. No se puede anular completamente. Elimine solo los items pendientes.'
            ], 400);
        }
        
        $kitchenItems = $order->items
            ->filter(fn ($item) => $item->kds_destination !== 'delivery')
            ->whereIn('kitchen_status', ['SENT', 'READY', 'DELIVERED']);
        $hasKitchenItems = $kitchenItems->isNotEmpty();

        $company = Company::find($order->company_id);
        $isPrintMode = $company && ($company->order_mode ?? 'kds') === 'print';

        if ($hasKitchenItems) {
            $adminPassword = $request->input('admin_password');
            if (!$adminPassword) {
                return response()->json([
                    'success' => false,
                    'requires_admin' => true,
                    'message' => 'El pedido tiene productos enviados a cocina. Requiere autorización de administrador o cajero.'
                ]);
            }

            if (!$this->checkAuthorizedPassword($adminPassword)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Contraseña incorrecta'
                ]);
            }
        }

        if ($isPrintMode && $hasKitchenItems) {
            try {
                $printService = app(PrintService::class);
                $printService->printCancelNotificationGrouped($order, $kitchenItems);
            } catch (\Exception $e) {
                \Log::error('Cancel print error: ' . $e->getMessage());
            }
        }

        $items = $order->items;
        foreach ($items as $item) {
            $item->cancelled_from = $item->kitchen_status;
            $item->cancelled_at = now();
            $item->cancelled_by = auth()->id();
            $item->kitchen_status = 'CANCELLED';
            $item->save();
        }
        $order->update(['status' => 'CANCELLED']);

        Log::info('Pedido anulado', [
            'order_id' => $order->id,
            'order_number' => $order->order_number,
            'user_id' => auth()->id(),
        ]);

        $order->kitchenBatches()->update([
            'status' => RestaurantKitchenBatch::STATUS_CANCELLED,
            'finished_at' => now(),
        ]);

        $this->releaseTableIfFree($order);

        event(new KitchenOrderUpdated($order->company_id, 'kitchen'));
            Cache::put('kitchen_updated_' . $order->company_id, now()->timestamp, 10);
            Cache::put('restaurant_updated_' . $order->company_id, now()->timestamp, 10);

        return response()->json(['success' => true]);
        });
    }

    public function getPollData(Request $request)
    {
        $companyId = Company::mainCompanyId();

        $currentOrderId = $request->input('order_id');
        $orders = RestaurantOrder::where('company_id', $companyId)
            ->whereNotIn('status', ['COMPLETED', 'CANCELLED'])
            ->select('id', 'table_id', 'order_number', 'status', 'notes', 'subtotal', 'igv', 'total', 'updated_at')
            ->get();

        // Solo el pedido abierto necesita sus ítems para calcular el version hash.
        if ($currentOrderId) {
            $currentOrder = $orders->first(
                fn ($order) => (string) $order->id === (string) $currentOrderId
            );

            if ($currentOrder) {
                $currentOrder->load('items');
            }
        }

        $orders = $orders->map(function ($order) use ($currentOrderId) {
            $isCurrent = $currentOrderId
                && (string) $order->id === (string) $currentOrderId
                && $order->relationLoaded('items');

            return [
                'id' => $order->id,
                'table_id' => $order->table_id,
                'order_number' => $order->order_number,
                'status' => $order->status,
                'updated_at' => $order->updated_at?->toJSON(),
                'version' => $isCurrent ? $order->version : null,
            ];
        });

        $locks = RestaurantTable::where('company_id', $companyId)
            ->whereNotNull('locked_by')
            ->with('lockedByUser:id,name')
            ->get()
            ->map(function ($table) {
                // No se escribe en el GET: los bloqueos vencidos se ignoran y se
                // reemplazan de forma transaccional al abrir o bloquear la mesa.
                if ($table->isLockExpired()) {
                    return null;
                }

                return [
                    'table_id' => $table->id,
                    'locked_by' => $table->locked_by,
                    'user_name' => $table->lockedByUser ? $table->lockedByUser->name : 'Usuario',
                ];
            })
            ->filter()
            ->values();

        return response()->json(['success' => true, 'orders' => $orders, 'locks' => $locks])
            ->header('Cache-Control', 'no-cache, must-revalidate, no-store, private')
            ->header('Pragma', 'no-cache');
    }

    public function kitchenIndex(Request $request)
    {
        $kds = $request->kds ?? 'cocina';
        $orderMode = Company::orderMode();
        return view('restaurant.kds', compact('kds', 'orderMode'));
    }

    public function getKitchenOrders(Request $request)
    {
        $companyId = $request->company_id ?? Company::mainCompanyId();
        $kds = $request->kds ?? 'cocina';

        $orders = RestaurantOrder::where('company_id', $companyId)
            ->whereNotIn('status', [RestaurantOrder::STATUS_COMPLETED, RestaurantOrder::STATUS_CANCELLED])
            ->whereHas('kitchenBatches', function ($q) use ($kds) {
                $q->where('kds_destination', $kds)
                    ->whereIn('status', [RestaurantKitchenBatch::STATUS_PENDING, RestaurantKitchenBatch::STATUS_PREPARING])
                    ->whereHas('items', function ($items) {
                        $items->whereIn('kitchen_status', ['SENT', 'READY']);
                    });
            })
            ->with([
                'kitchenBatches' => function ($q) use ($kds) {
                    $q->where('kds_destination', $kds)
                        ->whereIn('status', [RestaurantKitchenBatch::STATUS_PENDING, RestaurantKitchenBatch::STATUS_PREPARING])
                        ->with(['items' => function ($items) {
                            $items->whereIn('kitchen_status', ['SENT', 'READY', 'CANCELLED'])
                                ->select(
                                    'id',
                                    'restaurant_order_id',
                                    'kitchen_batch_id',
                                    'product_name',
                                    'parent_item_id',
                                    'is_disposable',
                                    'quantity',
                                    'unit_price',
                                    'kitchen_status',
                                    'notes',
                                    'auxiliary_items',
                                    'kds_destination',
                                    'sent_to_kitchen_at'
                                );
                        }])
                        ->orderBy('batch_number', 'desc');
                },
                'table' => function ($q) {
                    $q->select('id', 'name', 'floor_id');
                },
                'table.floor' => function ($q) {
                    $q->select('id', 'name');
                },
                'user' => function ($q) {
                    $q->select('id', 'name');
                },
            ])
            ->select('id', 'order_number', 'status', 'table_id', 'user_id', 'notes', 'created_at', 'order_type', 'sent_to_kitchen_at', 'preparing_started_at')
            ->orderBy('created_at', 'asc')
            ->get();

        $auxiliaryIds = $orders->flatMap(function ($order) {
            return $order->kitchenBatches->flatMap(function ($batch) {
                return $batch->items->flatMap(function ($item) {
                    return is_array($item->auxiliary_items) ? $item->auxiliary_items : [];
                });
            });
        })->unique()->values();

        $auxiliaryNames = $auxiliaryIds->isEmpty()
            ? collect()
            : \App\Models\AuxiliaryItem::whereIn('id', $auxiliaryIds)->pluck('name', 'id');

        $formattedOrders = $orders->map(function ($order) use ($auxiliaryNames) {
            $hasPreparing = $order->kitchenBatches->contains(
                fn ($batch) => $batch->status === RestaurantKitchenBatch::STATUS_PREPARING
            );

            return [
                'id' => $order->id,
                'order_number' => $order->order_number,
                'status' => $hasPreparing ? 'PREPARING' : 'SENT_TO_KITCHEN',
                'table_name' => $order->table ? $order->table->name : 'Mesa',
                'floor_name' => $order->table && $order->table->floor ? $order->table->floor->name : null,
                'user_name' => $order->user ? $order->user->name : null,
                'notes' => $order->notes,
                'created_at' => $order->created_at->toIso8601String(),
                'sent_to_kitchen_at' => $order->sent_to_kitchen_at?->toIso8601String(),
                'preparing_started_at' => $order->preparing_started_at?->toIso8601String(),
                'order_type' => $order->order_type ?? 'mozo',
                'batches' => $order->kitchenBatches->map(function ($batch) use ($auxiliaryNames) {
                    return [
                        'id' => $batch->id,
                        'batch_number' => $batch->batch_number,
                        'kds_destination' => $batch->kds_destination,
                        'status' => $batch->status,
                        'sent_at' => $batch->sent_at?->toIso8601String(),
                        'preparing_started_at' => $batch->preparing_started_at?->toIso8601String(),
                        'finished_at' => $batch->finished_at?->toIso8601String(),
                        'items' => $batch->items->map(function ($item) use ($auxiliaryNames) {
                            $auxNames = collect($item->auxiliary_items ?? [])
                                ->map(fn ($id) => $auxiliaryNames[$id] ?? null)
                                ->filter()
                                ->values()
                                ->toArray();

                            return [
                                'id' => $item->id,
                                'product_name' => $item->product_name,
                                'parent_item_id' => $item->parent_item_id,
                                'is_disposable' => (bool) $item->is_disposable,
                                'quantity' => $item->quantity,
                                'kitchen_status' => $item->kitchen_status,
                                'notes' => $item->notes,
                                'auxiliary_items' => $item->auxiliary_items,
                                'auxiliary_names' => $auxNames,
                                'sent_to_kitchen_at' => $item->sent_to_kitchen_at?->toIso8601String(),
                            ];
                        })->values(),
                    ];
                })->values(),
            ];
        });

        return response()->json(['success' => true, 'orders' => $formattedOrders, 'order_mode' => Company::orderMode()])
            ->header('Cache-Control', 'no-cache, must-revalidate, no-store, private')
            ->header('Pragma', 'no-cache');
    }

    public function kitchenHistory(Request $request)
    {
        $this->authorize('permission', 'view_kitchen');

        $request->validate([
            'from' => 'nullable|date',
            'to' => 'nullable|date',
        ]);

        $companyId = Company::mainCompanyId();

        $from = $request->filled('from')
            ? \Carbon\Carbon::parse($request->from)->startOfDay()
            : now()->startOfDay();

        $to = $request->filled('to')
            ? \Carbon\Carbon::parse($request->to)->endOfDay()
            : now()->endOfDay();

        if ($to->lt($from)) {
            [$from, $to] = [$to->copy()->startOfDay(), $from->copy()->endOfDay()];
        }

        $kdsFilter = $request->input('kds', 'all');
        if (!in_array($kdsFilter, ['all', 'cocina', 'cocina2', 'bar'], true)) {
            $kdsFilter = 'all';
        }

        $batches = RestaurantKitchenBatch::where('company_id', $companyId)
            ->where('status', RestaurantKitchenBatch::STATUS_DELIVERED)
            ->whereNotNull('finished_at')
            ->whereBetween('finished_at', [$from, $to])
            ->when($kdsFilter !== 'all', fn ($query) => $query->where('kds_destination', $kdsFilter))
            ->with(['order.table.floor', 'order'])
            ->withCount('items')
            ->orderByDesc('finished_at')
            ->get();

        $queueValues = $batches->pluck('queue_seconds')->filter(fn ($value) => !is_null($value));
        $prepValues = $batches->pluck('prep_seconds')->filter(fn ($value) => !is_null($value));
        $totalValues = $batches->pluck('total_seconds')->filter(fn ($value) => !is_null($value));

        $avgQueue = $queueValues->isNotEmpty() ? (int) round($queueValues->avg()) : null;
        $avgPrep = $prepValues->isNotEmpty() ? (int) round($prepValues->avg()) : null;
        $avgTotal = $totalValues->isNotEmpty() ? (int) round($totalValues->avg()) : null;

        $metrics = [
            'count' => $batches->count(),
            'avg_queue' => $avgQueue,
            'avg_prep' => $avgPrep,
            'avg_total' => $avgTotal,
            'queue_ratio' => ($avgTotal && $avgQueue !== null) ? (int) round($avgQueue / $avgTotal * 100) : null,
            'prep_ratio' => ($avgTotal && $avgPrep !== null) ? (int) round($avgPrep / $avgTotal * 100) : null,
        ];

        $daily = $batches
            ->groupBy(fn ($batch) => $batch->finished_at->format('Y-m-d'))
            ->map(function ($group, $date) {
                $queueValues = $group->pluck('queue_seconds')->filter(fn ($value) => !is_null($value));
                $prepValues = $group->pluck('prep_seconds')->filter(fn ($value) => !is_null($value));
                $totalValues = $group->pluck('total_seconds')->filter(fn ($value) => !is_null($value));

                return (object) [
                    'date' => $date,
                    'count' => $group->count(),
                    'avg_queue' => $queueValues->isNotEmpty() ? (int) round($queueValues->avg()) : null,
                    'avg_prep' => $prepValues->isNotEmpty() ? (int) round($prepValues->avg()) : null,
                    'avg_total' => $totalValues->isNotEmpty() ? (int) round($totalValues->avg()) : null,
                ];
            })
            ->sortKeysDesc()
            ->values();

        return view('restaurant.kitchen-history', compact('batches', 'metrics', 'from', 'to', 'kdsFilter', 'daily'));
    }

    public function markKitchenBatchPreparing($batchId)
    {
        if (Company::orderMode() === 'print') {
            return response()->json(['success' => false, 'message' => 'Modo Impresión activo — el KDS está inactivo'], 400);
        }

        try {
            $batch = RestaurantKitchenBatch::with('order')->findOrFail($batchId);

            if ($batch->status !== RestaurantKitchenBatch::STATUS_PENDING) {
                return response()->json(['success' => false, 'message' => 'El lote no está pendiente de preparación'], 400);
            }

            app(KitchenBatchService::class)->prepare($batch);

            event(new KitchenOrderUpdated($batch->company_id, 'kitchen'));
            Cache::put('kitchen_updated_' . $batch->company_id, now()->timestamp, 10);
            Cache::put('restaurant_updated_' . $batch->company_id, now()->timestamp, 10);

            return response()->json(['success' => true]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function deliverKitchenBatch($batchId)
    {
        if (Company::orderMode() === 'print') {
            return response()->json(['success' => false, 'message' => 'Modo Impresión activo — el KDS está inactivo'], 400);
        }

        try {
            $batch = RestaurantKitchenBatch::with('order')->findOrFail($batchId);

            if ($batch->status !== RestaurantKitchenBatch::STATUS_PREPARING) {
                return response()->json(['success' => false, 'message' => 'Primero debe marcar el lote en preparación'], 400);
            }

            app(KitchenBatchService::class)->deliver($batch);

            event(new KitchenOrderUpdated($batch->company_id, 'kitchen'));
            Cache::put('kitchen_updated_' . $batch->company_id, now()->timestamp, 10);
            Cache::put('restaurant_updated_' . $batch->company_id, now()->timestamp, 10);

            return response()->json(['success' => true]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function printKitchenBatch($batchId)
    {
        $batch = RestaurantKitchenBatch::with(['order.table.floor', 'order.user', 'items'])->findOrFail($batchId);
        $items = $batch->items->where('kitchen_status', '!=', 'CANCELLED');

        if ($items->isEmpty()) {
            return back()->with('error', 'No hay productos para imprimir');
        }

        $order = $batch->order;
        $order->setRelation('items', $items);

        $pdf = Pdf::loadView('restaurant.tickets.kitchen', compact('order'))
            ->setPaper([0, 0, 226.77, 1000], 'portrait')
            ->setOption('margin-top', 0)
            ->setOption('margin-right', 0)
            ->setOption('margin-bottom', 0)
            ->setOption('margin-left', 0)
            ->setOption('encoding', 'UTF-8');

        return $pdf->stream('ticket-cocina-' . $order->order_number . '-lote-' . $batch->batch_number . '.pdf');
    }

    function numberToWords($number)
    {
        $f = new \NumberFormatter("es", \NumberFormatter::SPELLOUT);
        return ucfirst($f->format($number));
    }

    public function chargeOrder(Request $request, $orderId)
    {
        if (auth()->user()->isMozo()) {
            return response()->json(['success' => false, 'message' => 'No tienes permiso para cobrar'], 403);
        }

        try {
            return DB::transaction(function () use ($request, $orderId) {
                $mainCompany = Company::getMainCompany();
                $companyId = $mainCompany->id;

                $order = RestaurantOrder::with('items')->lockForUpdate()->findOrFail($orderId);

                $versionError = $this->orderVersionError($request, $order);
                if ($versionError) {
                    return $versionError;
                }

                if (in_array($order->status, ['CANCELLED', 'COMPLETED'], true)) {
                    return response()->json([
                        'success' => false,
                        'message' => 'El pedido ya fue anulado o cerrado. Recargue la mesa.'
                    ], 400);
                }

                if ($order->status === 'OPEN') {
                    return response()->json([
                        'success' => false,
                        'message' => 'Debe enviar el pedido a cocina antes de cobrar'
                    ], 400);
                }

                $cajaAbierta = CashRegister::where('company_id', $companyId)
                    ->where('estado', 'ABIERTA')
                    ->lockForUpdate()
                    ->first();

                if (!$cajaAbierta) {
                    return response()->json([
                        'success' => false,
                        'message' => 'No hay caja abierta. Abra una caja antes de cobrar.'
                    ], 400);
                }

                // Reconsulta bloqueada: evita cobrar una vista vieja mientras otro mozo agrega.
                $order->load(['items' => function ($query) {
                    $query->where('kitchen_status', '!=', 'CANCELLED')
                        ->whereNull('paid_invoice_id')
                        ->lockForUpdate();
                }]);

                $items = $order->items;

                if ($items->isEmpty()) {
                    return response()->json([
                        'success' => false,
                        'message' => 'El pedido no tiene productos por cobrar'
                    ], 400);
                }

                $payments = $request->payments ?? [['method' => 'EFECTIVO', 'amount' => $items->sum('total')]];
                $this->assertPaymentsCoverTotal($payments, (float) $items->sum('total'));
                $this->assertVirtualPaymentsWithinTotal($payments, (float) $items->sum('total'));

                $customerId = $request->customer_id;
                $documentType = $request->document_type ?? 'NV';
                $reference = $request->reference ?? '';
                $soloConsumo = $request->boolean('solo_consumo');

                $customer = $customerId ? Customer::find($customerId) : null;
                if ($customerId && !$customer) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Cliente no encontrado'
                    ], 400);
                }

                $billingError = app(SunatCustomerStatusService::class)
                    ->billingValidationError($documentType, $customer);
                if ($billingError) {
                    return response()->json([
                        'success' => false,
                        'message' => $billingError
                    ], 422);
                }

                // Opción B: enviar automáticamente a cocina/bar los items pendientes antes de facturar
                $pendingToSend = $items->where('kitchen_status', 'PENDING');
                if ($pendingToSend->isNotEmpty()) {
                    app(KitchenBatchService::class)
                        ->createFromItems($order, $pendingToSend, auth()->id());

                    $company = Company::find($order->company_id);
                    if ($company && ($company->order_mode ?? 'kds') === 'print') {
                        try {
                            $printService = app(PrintService::class);
                            $printService->printKitchenOrder($order->fresh(['table.floor', 'user']), $pendingToSend);
                        } catch (\Exception $e) {
                            \Log::error('Auto-send print error: ' . $e->getMessage());
                        }
                    }

                    event(new KitchenOrderUpdated($order->company_id, 'kitchen'));
                    Cache::put('kitchen_updated_' . $order->company_id, now()->timestamp, 10);
                    Cache::put('restaurant_updated_' . $order->company_id, now()->timestamp, 10);
                }

                $result = $this->createInvoiceFromItems(
                    $order, $items, $customerId, $documentType, $payments,
                    $soloConsumo, $reference, $cajaAbierta, $mainCompany, $companyId
                );
                $invoice = $result['invoice'];

                // Marcar items como pagados
                RestaurantOrderItem::whereIn('id', $items->pluck('id'))
                    ->update(['paid_invoice_id' => $invoice->id]);

                $order->status = 'COMPLETED';
                $order->save();

                $this->releaseTableIfFree($order);

                event(new KitchenOrderUpdated($order->company_id, 'kitchen'));
                Cache::put('kitchen_updated_' . $order->company_id, now()->timestamp, 10);
                Cache::put('restaurant_updated_' . $order->company_id, now()->timestamp, 10);

                return response()->json([
                    'success' => true,
                    'invoice_id' => $invoice->id,
                    'full_number' => $result['full_number'],
                    'total' => $result['total'],
                    'document_type' => $result['document_type'],
                    'vuelto' => $result['vuelto'],
                    'sunat' => $result['sunat'] ?? null,
                ]);
            });
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
                'line' => $e->getLine(),
            ], 500);
        }
    }

    public function splitChargeOrder(Request $request, $orderId)
    {
        if (auth()->user()->isMozo()) {
            return response()->json(['success' => false, 'message' => 'No tienes permiso para cobrar'], 403);
        }

        try {
            return DB::transaction(function () use ($request, $orderId) {
                $mainCompany = Company::getMainCompany();
                $companyId = $mainCompany->id;

                $order = RestaurantOrder::with('items')->lockForUpdate()->findOrFail($orderId);

                $versionError = $this->orderVersionError($request, $order);
                if ($versionError) {
                    return $versionError;
                }

                if (in_array($order->status, ['CANCELLED', 'COMPLETED'], true)) {
                    return response()->json([
                        'success' => false,
                        'message' => 'El pedido ya fue anulado o cerrado. Recargue la mesa.'
                    ], 400);
                }

                if ($order->status === 'OPEN') {
                    return response()->json([
                        'success' => false,
                        'message' => 'Debe enviar el pedido a cocina antes de cobrar'
                    ], 400);
                }

                $cajaAbierta = CashRegister::where('company_id', $companyId)
                    ->where('estado', 'ABIERTA')
                    ->lockForUpdate()
                    ->first();

                if (!$cajaAbierta) {
                    return response()->json([
                        'success' => false,
                        'message' => 'No hay caja abierta. Abra una caja antes de cobrar.'
                    ], 400);
                }

                $order->load(['items' => function ($query) {
                    $query->where('kitchen_status', '!=', 'CANCELLED')
                        ->whereNull('paid_invoice_id')
                        ->lockForUpdate();
                }]);

                $availableItems = $order->items;

            if ($availableItems->isEmpty()) {
                return response()->json([
                    'success' => false,
                    'message' => 'El pedido no tiene productos por dividir'
                ], 400);
            }

            $splits = $request->splits ?? [];
            if (empty($splits)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Debe especificar al menos una división'
                ], 400);
            }

            $statusService = app(SunatCustomerStatusService::class);

            foreach ($splits as $split) {
                $customerId = $split['customer_id'] ?? null;
                $customer = $customerId ? Customer::find($customerId) : null;

                if ($customerId && !$customer) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Cliente no encontrado'
                    ], 400);
                }

                $billingError = $statusService->billingValidationError(
                    $split['document_type'] ?? 'NV',
                    $customer
                );

                if ($billingError) {
                    return response()->json([
                        'success' => false,
                        'message' => $billingError
                    ], 422);
                }
            }

            // Opción B: enviar automáticamente a cocina/bar los items pendientes antes de dividir/cobrar
            $pendingToSend = $availableItems->where('kitchen_status', 'PENDING');
            if ($pendingToSend->isNotEmpty()) {
                app(KitchenBatchService::class)
                    ->createFromItems($order, $pendingToSend, auth()->id());

                $company = Company::find($order->company_id);
                if ($company && ($company->order_mode ?? 'kds') === 'print') {
                    try {
                        $printService = app(PrintService::class);
                        $printService->printKitchenOrder($order->fresh(['table.floor', 'user']), $pendingToSend);
                    } catch (\Exception $e) {
                        \Log::error('Auto-send print error: ' . $e->getMessage());
                    }
                }

                event(new KitchenOrderUpdated($order->company_id, 'kitchen'));
                Cache::put('kitchen_updated_' . $order->company_id, now()->timestamp, 10);
                Cache::put('restaurant_updated_' . $order->company_id, now()->timestamp, 10);
            }

            $splits = $request->splits ?? [];
            if (empty($splits)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Debe especificar al menos una división'
                ], 400);
            }

            // A3: validar repartición exacta por item
            $requestedByItemId = [];
            foreach ($splits as $split) {
                foreach (($split['items'] ?? []) as $itemSel) {
                    $itemId = $itemSel['item_id'] ?? null;
                    if ($itemId === null) continue;
                    $requestedByItemId[$itemId] = ($requestedByItemId[$itemId] ?? 0) + (float) ($itemSel['quantity'] ?? 0);
                }
            }

            foreach ($availableItems as $item) {
                $requested = $requestedByItemId[$item->id] ?? 0;
                if ($requested > (float) $item->quantity + 0.001) {
                    return response()->json([
                        'success' => false,
                        'message' => "La división de '{$item->product_name}' excede lo disponible. Disponible: {$item->quantity}, solicitado: {$requested}"
                    ], 400);
                }
            }

            foreach ($splits as $split) {
                $totalSplit = 0;
                foreach (($split['items'] ?? []) as $itemSel) {
                    $origItem = $availableItems->firstWhere('id', $itemSel['item_id'] ?? null);
                    if (!$origItem) continue;
                    $qty = (float) ($itemSel['quantity'] ?? 0);
                    $totalSplit += $qty * (float) $origItem->unit_price;
                }
                $payments = $split['payments'] ?? [['method' => 'EFECTIVO', 'amount' => $totalSplit]];
                $this->assertPaymentsCoverTotal($payments, round($totalSplit, 2));
                $this->assertVirtualPaymentsWithinTotal($payments, round($totalSplit, 2));
            }

            $invoices = [];

            foreach ($splits as $split) {
                $customerId = $split['customer_id'] ?? null;
                $documentType = $split['document_type'] ?? 'NV';
                $soloConsumo = !empty($split['solo_consumo']);

                $splitItems = collect();
                foreach (($split['items'] ?? []) as $itemSel) {
                    $origItem = $availableItems->firstWhere('id', $itemSel['item_id']);
                    if (!$origItem) continue;
                    $qty = (float) ($itemSel['quantity'] ?? 0);
                    if ($qty <= 0) continue;

                    if (abs($qty - (float) $origItem->quantity) > 0.001) {
                        // A3: cantidad parcial → clon pagado + reducir original
                        $clone = $origItem->replicate();
                        $clone->quantity = $qty;
                        $clone->total = round($qty * (float) $origItem->unit_price, 2);
                        $clone->save();
                        $splitItems->push($clone);

                        $origItem->quantity = round((float) $origItem->quantity - $qty, 2);
                        $origItem->total = round((float) $origItem->quantity * (float) $origItem->unit_price, 2);
                        $origItem->save();
                    } else {
                        $splitItems->push($origItem);
                    }
                }

                if ($splitItems->isEmpty()) continue;

                $totalSplit = $splitItems->sum('total');
                $payments = $split['payments'] ?? [['method' => 'EFECTIVO', 'amount' => $totalSplit]];

                $result = $this->createInvoiceFromItems(
                    $order, $splitItems, $customerId, $documentType, $payments,
                    $soloConsumo, '', $cajaAbierta, $mainCompany, $companyId
                );
                $invoice = $result['invoice'];

                // Marcar items pagados
                RestaurantOrderItem::whereIn('id', $splitItems->pluck('id'))
                    ->update(['paid_invoice_id' => $invoice->id]);

                $invoices[] = [
                    'id' => $invoice->id,
                    'full_number' => $result['full_number'],
                    'total' => $result['total'],
                    'document_type' => $documentType,
                    'vuelto' => $result['vuelto'],
                    'sunat' => $result['sunat'] ?? null,
                ];
            }

            // A1: verificar si todos los items activos están pagados
            $order->load('items');
            $remainingItems = $order->items
                ->where('kitchen_status', '!=', 'CANCELLED')
                ->whereNull('paid_invoice_id');
            $remainingTotal = round($remainingItems->sum('total'), 2);

            $orderCompleted = false;
            if ($remainingItems->isEmpty()) {
                $order->status = 'COMPLETED';
                $order->save();
                $this->releaseTableIfFree($order);
                $orderCompleted = true;
            } else {
                $this->updateOrderTotals($order);
            }

            event(new KitchenOrderUpdated($order->company_id, 'kitchen'));
            Cache::put('kitchen_updated_' . $order->company_id, now()->timestamp, 10);
            Cache::put('restaurant_updated_' . $order->company_id, now()->timestamp, 10);

            return response()->json([
                'success' => true,
                'invoices' => $invoices,
                'remaining_total' => $remainingTotal,
                'order_completed' => $orderCompleted,
            ]);
            });
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
                'line' => $e->getLine(),
            ], 500);
        }
    }

    private function assertPaymentsCoverTotal($payments, float $total): void
    {
        $totalPagado = collect($payments)->sum(fn ($p) => (float) ($p['amount'] ?? 0));

        if ($totalPagado + 0.001 < $total) {
            throw new \Exception('El pago no cubre el total de la venta. Faltan S/ ' . number_format($total - $totalPagado, 2));
        }
    }

    private function assertVirtualPaymentsWithinTotal($payments, float $total): void
    {
        PaymentValidationService::assertVirtualPaymentsDoNotExceedPending($payments, $total);
    }

    private function createInvoiceFromItems($order, $items, $customerId, $documentType, $payments, $soloConsumo, $reference, $cajaAbierta, $mainCompany, $companyId)
    {
        $customer = $customerId ? Customer::find($customerId) : null;
        $billingError = app(SunatCustomerStatusService::class)
            ->billingValidationError($documentType, $customer);

        if ($billingError) {
            throw new \RuntimeException($billingError);
        }

        $serie = Serie::where('company_id', $companyId)
            ->where('tipo_documento', $documentType)
            ->where('estado', 'ACTIVO')
            ->lockForUpdate()
            ->first();

        if (!$serie) {
            $serieBase = match ($documentType) {
                'NV' => 'NV01',
                '01' => 'F001',
                default => 'B001',
            };

            $serie = Serie::create([
                'company_id' => $companyId,
                'tipo_documento' => $documentType,
                'serie' => $serieBase,
                'numero_actual' => 0,
                'estado' => 'ACTIVO',
            ]);
        }

        $nextNumber = $serie->getNextNumber();
        $total = round($items->sum('total'), 2);

        // Seguridad: si no hay pagos válidos, registrar EFECTIVO por el total
        if (empty($payments) || collect($payments)->sum('amount') <= 0) {
            $payments = [['method' => 'EFECTIVO', 'amount' => $total]];
        }

        $this->assertVirtualPaymentsWithinTotal($payments, $total);

        $totalPagado = collect($payments)->sum(fn ($p) => (float) ($p['amount'] ?? 0));
        if ($totalPagado + 0.001 < $total) {
            throw new \Exception('El pago no cubre el total de la venta. Faltan S/ ' . number_format($total - $totalPagado, 2));
        }
        $vuelto = max(0, $totalPagado - $total);

        // El vuelto solo se descuenta del EFECTIVO (efectivo neto = efectivo - vuelto)
        if ($vuelto > 0) {
            $restante = $vuelto;
            $nuevos = [];
            foreach ($payments as $p) {
                if (strtoupper($p['method']) === 'EFECTIVO') {
                    $restar = min((float) $p['amount'], $restante);
                    $nuevo = round((float) $p['amount'] - $restar, 2);
                    $restante -= $restar;
                    if ($nuevo > 0) {
                        $nuevos[] = ['method' => 'EFECTIVO', 'amount' => $nuevo];
                    }
                } else {
                    $nuevos[] = $p;
                }
            }
            if ($restante > 0.001) {
                throw new \Exception('El efectivo no cubre el vuelto de S/ ' . number_format($vuelto, 2));
            }
            $payments = $nuevos ?: [['method' => 'EFECTIVO', 'amount' => 0]];
        }

        $igvRate = $mainCompany ? $mainCompany->getIgvRate() : 0.18;
        $subtotal = $total / (1 + $igvRate);
        $igv = $total - $subtotal;

        $invoice = Invoice::create([
            'company_id' => $companyId,
            'customer_id' => $customerId ?: null,
            'tipo_documento' => $documentType,
            'serie' => $serie->serie,
            'numero' => $nextNumber,
            'full_number' => $serie->serie . '-' . str_pad($nextNumber, 8, '0', STR_PAD_LEFT),
            'fecha_emision' => now()->format('Y-m-d'),
            'hora_emision' => now()->format('H:i:s'),
            'fecha_vencimiento' => now()->format('Y-m-d'),
            'moneda' => 'PEN',
            'gravado' => round($subtotal, 2),
            'igv' => round($igv, 2),
            'total' => $total,
            'subtotal' => round($subtotal, 2),
            'total_letras' => $this->numberToWords($total) . ' SOLES',
            'metodo_pago' => collect($payments)->map(fn($p) => $p['method'] . '/' . $p['amount'])->implode(' + '),
            'referencia_pago' => $reference,
            'sunat_estado' => 'PENDIENTE',
        ]);

        $productIds = $items->pluck('product_id')->filter()->toArray();
        $products = Product::with('components.component')->whereIn('id', $productIds)->get()->keyBy('id');

        if ($soloConsumo) {
            InvoiceItem::create([
                'invoice_id' => $invoice->id,
                'product_id' => null,
                'codigo' => '90101801',
                'descripcion' => 'POR CONSUMO',
                'cantidad' => 1,
                'umedida' => 'NIU',
                'precio_unitario' => round($subtotal, 2),
                'precio_venta' => $total,
                'igv' => round($igv, 2),
                'tipo_afectacion' => '10',
                'igv_percent' => round($igvRate * 100, 2),
                'detalle_consumo' => $items->map(fn($item) => [
                    'product_name' => $item->product_name,
                    'quantity' => $item->quantity,
                    'total' => $item->total,
                ])->values()->toArray(),
            ]);
        } else {
            foreach ($items as $item) {
                $unitBase = $item->unit_price / (1 + $igvRate);
                $itemIgv = $item->unit_price - $unitBase;

                InvoiceItem::create([
                    'invoice_id' => $invoice->id,
                    'product_id' => $item->product_id,
                    'codigo' => $item->product_code ?? '',
                    'descripcion' => $item->product_name,
                    'cantidad' => $item->quantity,
                    'umedida' => 'NIU',
                    'precio_unitario' => round($unitBase, 2),
                    'precio_venta' => $item->unit_price * $item->quantity,
                    'igv' => round($itemIgv * $item->quantity, 2),
                    'tipo_afectacion' => '10',
                    'igv_percent' => round($igvRate * 100, 2),
                ]);
            }
        }

        // El stock se descuenta al cobrar, dentro de la transacción de la orden.
        $inventory = app(InventoryService::class);
        foreach ($items as $item) {
            $product = $products->get($item->product_id);
            if ($product) {
                if ($product->is_composite) {
                    foreach ($product->components as $component) {
                        if ($component->component) {
                            $inventory->sale(
                                $component->component,
                                (float) $component->quantity * (float) $item->quantity,
                                $invoice,
                                'Venta ' . $invoice->full_number . ' - ' . $product->descripcion
                            );
                        }
                    }
                } else {
                    $inventory->sale(
                        $product,
                        (float) $item->quantity,
                        $invoice,
                        'Venta ' . $invoice->full_number
                    );
                }
            }
        }

        $serie->increment('numero_actual');
        $fullNumber = $serie->serie . '-' . str_pad($nextNumber, 8, '0', STR_PAD_LEFT);

        $cajaAbierta->cantidad_ventas = ($cajaAbierta->cantidad_ventas ?? 0) + 1;
        $cajaAbierta->total_ventas = ($cajaAbierta->total_ventas ?? 0) + $total;

        foreach ($payments as $payment) {
            $paymentField = match($payment['method']) {
                'EFECTIVO' => 'ventas_efectivo',
                'TARJETA' => 'ventas_tarjeta',
                'YAPE' => 'ventas_yape',
                'PLIN' => 'ventas_plin',
                default => 'ventas_otro',
            };
            $cajaAbierta->$paymentField = ($cajaAbierta->$paymentField ?? 0) + $payment['amount'];
        }
        $cajaAbierta->save();

        // Envío inmediato: solo facturas (01) se envían al momento; boletas van al Resumen Diario (09:00)
        $sunatResult = null;
        if ($documentType === '01') {
            try {
                $sunatResult = (new \App\Services\GreenterService())->sendInvoice($invoice->fresh());
            } catch (\Exception $e) {
                \Log::error('Restaurante envío inmediato factura error: ' . $e->getMessage());
                $sunatResult = ['success' => false, 'code' => 'EXCEPTION', 'description' => $e->getMessage()];
            }
        }

        return [
            'invoice' => $invoice,
            'full_number' => $fullNumber,
            'total' => $total,
            'document_type' => $documentType,
            'vuelto' => $vuelto,
            'sunat' => $sunatResult,
        ];
    }

private function updateOrderTotals(RestaurantOrder $order)
    {
        $order->load('items');
        $items = $order->items
            ->where('kitchen_status', '!=', 'CANCELLED')
            ->whereNull('paid_invoice_id');
        $company = Company::find($order->company_id);
        $igvRate = $company ? $company->getIgvRate() : 0.18;
        
        $subtotal = $items->sum('total') / (1 + $igvRate);
        $igv = $items->sum('total') - $subtotal;
        $total = $items->sum('total');

        $order->update([
            'subtotal' => round($subtotal, 2),
            'igv' => round($igv, 2),
            'total' => round($total, 2),
        ]);
    }

    public function saveOrderNotes(Request $request, $orderId)
    {
        $validated = $request->validate([
            'notes' => 'nullable|string|max:1000',
        ]);

        try {
            return DB::transaction(function () use ($request, $orderId, $validated) {
                $order = RestaurantOrder::lockForUpdate()->findOrFail($orderId);

                $lockError = $this->tableLockError($order);
                if ($lockError) {
                    return $lockError;
                }

                $versionError = $this->orderVersionError($request, $order);
                if ($versionError) {
                    return $versionError;
                }

                $order->update(['notes' => $validated['notes'] ?? null]);

                return response()->json([
                    'success' => true,
                    'order' => $order->fresh(['items']),
                ]);
            });
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    public function lockTable(Request $request, $tableId)
    {
        try {
            return DB::transaction(function () use ($tableId) {
                $table = RestaurantTable::lockForUpdate()->findOrFail($tableId);
                $userId = Auth::id();

                if ($table->isLocked()
                    && !$table->isLockedBy((int) $userId)
                    && !$table->isLockExpired()) {
                    $lockedBy = $table->lockedByUser;
                    return response()->json([
                        'success' => false,
                        'requires_reload' => true,
                        'message' => 'Mesa en uso por ' . ($lockedBy ? $lockedBy->name : 'otro usuario'),
                    ], 409);
                }

                $table->lock((int) $userId);

                return response()->json([
                    'success' => true,
                    'locked_by' => $userId,
                ]);
            });
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    public function unlockTable(Request $request, $tableId)
    {
        try {
            return DB::transaction(function () use ($tableId) {
                $table = RestaurantTable::lockForUpdate()->findOrFail($tableId);
                $userId = Auth::id();

                if ($table->isLocked() && !$table->isLockedBy((int) $userId) && !auth()->user()->isAdmin()) {
                    return response()->json([
                        'success' => false,
                        'message' => 'No puedes desbloquear esta mesa',
                    ], 403);
                }

                $table->unlock();

                return response()->json(['success' => true]);
            });
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    public function unlockAllTables(Request $request)
    {
        try {
            $user = auth()->user();
            if (!$user->isAdmin() && $user->role !== 'cajero') {
                return response()->json([
                    'success' => false,
                    'message' => 'No tienes permiso para desbloquear mesas',
                ], 403);
            }

            $companyId = $request->company_id ?? Company::first()->id;
            RestaurantTable::where('company_id', $companyId)
                ->whereNotNull('locked_by')
                ->update(['locked_by' => null, 'locked_at' => null]);

            return response()->json(['success' => true, 'message' => 'Todas las mesas desbloqueadas']);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    public function kioskOrders(Request $request)
    {
        $companyId = $request->company_id ?? Company::first()->id;
        $orders = RestaurantOrder::where('company_id', $companyId)
            ->where('order_type', 'kiosko')
            ->whereIn('status', ['PENDING_PAYMENT', 'SENT_TO_KITCHEN', 'PREPARING', 'DELIVERED'])
            ->with('items')
            ->orderBy('created_at', 'desc')
            ->get();

        $auxiliaryIds = $orders->flatMap(function ($order) {
            return $order->items->flatMap(function ($item) {
                return is_array($item->auxiliary_items) ? $item->auxiliary_items : [];
            });
        })->filter()->unique()->values();

        $auxiliaryNames = \App\Models\AuxiliaryItem::namesByIds($auxiliaryIds->all());

        return view('restaurant.kiosk-orders', compact('orders', 'companyId', 'auxiliaryNames'));
    }

    public function kioskSendToKitchen($orderId)
    {
        if (auth()->user()->isMozo()) {
            return response()->json(['success' => false, 'message' => 'No tienes permiso'], 403);
        }

        try {
            $order = RestaurantOrder::with('items')->findOrFail($orderId);
            if ($order->status !== 'PENDING_PAYMENT') {
                return response()->json(['success' => false, 'message' => 'El pedido ya fue enviado a cocina']);
            }

            $batches = app(KitchenBatchService::class)
                ->createFromItems($order, $order->items, auth()->id());

            event(new \App\Events\KitchenOrderUpdated($order->company_id, 'kitchen'));
            Cache::put('kitchen_updated_' . $order->company_id, now()->timestamp, 10);
            Cache::put('restaurant_updated_' . $order->company_id, now()->timestamp, 10);

            $company = Company::find($order->company_id);
            if ($company && ($company->order_mode ?? 'kds') === 'print') {
                try {
                    $printService = app(\App\Services\PrintService::class);
                    $printService->printKitchenOrder($order->fresh(['table', 'user']), $order->items);
                } catch (\Exception $e) {
                    \Log::error('Kiosko kitchen print error: ' . $e->getMessage());
                }
            }

            return response()->json(['success' => true, 'message' => 'Pedido enviado a cocina']);
        } catch (\Exception $e) {
            \Log::error('Kiosko send error: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function chargeKioskOrder(Request $request, $orderId)
    {
        if (auth()->user()->isMozo()) {
            return response()->json(['success' => false, 'message' => 'No tienes permiso'], 403);
        }

        try {
            $order = RestaurantOrder::with('items')->findOrFail($orderId);
            if (!in_array($order->status, ['SENT_TO_KITCHEN', 'PREPARING', 'DELIVERED', 'READY'], true)) {
                return response()->json(['success' => false, 'message' => 'Debe enviar el pedido a cocina antes de cobrar']);
            }

            $request->merge(['document_type' => $request->document_type ?? 'NV']);
            $request->merge(['payments' => $request->payments ?? [['method' => 'EFECTIVO', 'amount' => $order->total]]]);

            $request->request->set('customer_id', $request->customer_id);
            $request->request->set('reference', 'KIOSKO-' . $order->order_number);

            $chargeResult = $this->chargeOrder($request, $orderId);

            if ($chargeResult instanceof \Illuminate\Http\JsonResponse) {
                $data = $chargeResult->getData(true);
                if ($data['success']) {
                    if (isset($data['invoice_id'])) {
                        \App\Models\Invoice::where('id', $data['invoice_id'])
                            ->update(['order_source' => 'kiosko']);
                    }
                    return response()->json(['success' => true, 'message' => 'Pedido cobrado'] + $data);
                }
                return $chargeResult;
            }

            return response()->json(['success' => false, 'message' => 'Error al procesar el cobro']);
        } catch (\Exception $e) {
            \Log::error('Kiosko charge error: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    private function orderVersionError(Request $request, RestaurantOrder $order): ?\Illuminate\Http\JsonResponse
    {
        $requested = $request->input('order_version');

        if (!$requested) {
            return null;
        }

        $order->load('items');
        $actual = $order->version;

        if (!$actual || !hash_equals($actual, (string) $requested)) {
            return response()->json([
                'success' => false,
                'requires_reload' => true,
                'message' => 'Otro usuario actualizó este pedido. Recargue la mesa antes de continuar.',
            ], 409);
        }

        return null;
    }

    private function tableLockError(RestaurantOrder $order): ?\Illuminate\Http\JsonResponse
    {
        if (!auth()->check() || !auth()->user()->isMozo()) {
            return null;
        }

        $order->loadMissing('table');

        if (!$order->table || !$order->table->locked_by) {
            return null;
        }

        if ($order->table->isLockedBy((int) auth()->id()) || $order->table->isLockExpired()) {
            return null;
        }

        return response()->json([
            'success' => false,
            'requires_reload' => true,
            'message' => 'La mesa fue tomada por ' . ($order->table->lockedByUser->name ?? 'otro usuario') . '. Recargue la pantalla.',
        ], 409);
    }

    private function releaseTableIfFree(RestaurantOrder $order): void
    {
        $order->loadMissing('table');

        if (!$order->table) {
            return;
        }

        $hasOtherOrder = RestaurantOrder::where('table_id', $order->table_id)
            ->where('id', '!=', $order->id)
            ->whereNotIn('status', ['COMPLETED', 'CANCELLED'])
            ->exists();

        if (!$hasOtherOrder) {
            $order->table->update([
                'status' => 'AVAILABLE',
                'locked_by' => null,
                'locked_at' => null,
            ]);
        }
    }

    private function checkAuthorizedPassword(?string $password): bool
    {
        $user = auth()->user();
        if (!$user || !$password) {
            return false;
        }
        if (!$user->hasPermission('authorize_cancel_orders')) {
            return false;
        }
        return Hash::check($password, $user->password);
    }
}

