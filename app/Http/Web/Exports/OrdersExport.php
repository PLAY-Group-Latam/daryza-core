<?php

namespace App\Http\Web\Exports;

use App\Models\Orders\Order;
use App\Models\Products\Attribute;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Events\AfterSheet;

class OrdersExport implements FromCollection, WithHeadings, ShouldAutoSize, WithEvents
{
    public function __construct(private readonly array $filters = []) {}

    public function collection()
    {
        $query = Order::query()
            ->with([
                'items.variant.attributes.attribute',
                'items.product.categories.parent',
                'payments',
            ])
            ->orderByDesc('created_at');

        $state = $this->filters['state'] ?? null;
        if (!empty($state)) {
            $query->where('state', $state);
        }

        $search = $this->filters['search'] ?? null;
        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('code', 'like', "%{$search}%")
                    ->orWhere('customer_first_name', 'like', "%{$search}%")
                    ->orWhere('customer_last_name', 'like', "%{$search}%")
                    ->orWhereRaw("TRIM(customer_first_name || ' ' || customer_last_name) ILIKE ?", ["%{$search}%"]);
            });
        }

        $rows = new Collection();

        $variantColumns = $this->variantColumns();

        $query->get()->each(function (Order $order) use (&$rows, $variantColumns) {
            $latestPayment   = $order->payments->sortByDesc('created_at')->first();
            $placedAt        = $order->placed_at ?? $order->created_at;
            $customerName    = trim((string) $order->customer_first_name . ' ' . (string) $order->customer_last_name);
            $paymentMethod   = $this->mapPaymentMethodForExport((string) $order->payment_method_type, $latestPayment?->toArray() ?? []);
            $paymentStatus   = $this->resolvePaymentStatus($order, $latestPayment?->status);
            $orderStatus     = $this->resolveOrderStatus($order->state);
            $shippingAddress = $this->buildShippingAddress($order);

            foreach ($order->items as $item) {
                $productName   = trim((string) ($item->product_name ?? ''));
                $variantValues = $this->buildVariantAttributesMap($item->variant);

                [$categoryName, $subcategoryName] = $this->resolveCategoryColumns($item->product);

                // Subtotal del ítem = cantidad × precio unitario (no el subtotal de la orden)
                $lineSubtotal = round((float) $item->unit_price * (int) $item->quantity, 2);

                $row = [
                    (string) $order->code,
                    $placedAt ? $placedAt->format('d/m/Y H:i') : '',
                    $customerName,
                    (string) $order->customer_mobile_phone,
                    (string) $order->customer_email,
                    (string) $order->customer_document_type,
                    (string) $order->customer_document_number,
                    (string) $order->department_name,
                    (string) $order->province_name,
                    (string) $order->district_name,
                    $paymentMethod,
                    $paymentStatus,
                    $orderStatus,
                    $item->variant_sku ?? '',
                    $item->variant?->sku_supplier ?? '',
                    $productName,
                ];

                foreach ($variantColumns as $column) {
                    $row[] = $variantValues[$column] ?? '';
                }

                $row[] = $categoryName;
                $row[] = $subcategoryName;
                $row[] = (int) $item->quantity;
                $row[] = (float) $item->unit_price;
                $row[] = $lineSubtotal;
                $row[] = (float) $order->discount_total;
                $row[] = (float) $order->delivery_cost;
                $row[] = (float) $order->total;
                $row[] = $shippingAddress;
                $row[] = (string) $order->billing_ruc;
                $row[] = (string) $order->billing_social_reason;

                $rows->push($row);
            }
        });

        return $rows;
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $sheet->getStyle('A1:' . $sheet->getHighestColumn() . $sheet->getHighestRow())
                    ->getAlignment()
                    ->setWrapText(true);
            },
        ];
    }

    public function headings(): array
    {
        $headings = [
            'num_orden',
            'fecha_pedido',
            'cliente',
            'telefono',
            'email',
            'tipo_documento',
            'numero_documento',
            'departamento',
            'provincia',
            'distrito',
            'metodo_pago',
            'estado_de_pago',
            'estado_de_pedido',
            'sku_daryza',
            'sku_proveedor',
            'producto',
        ];

        foreach ($this->variantColumns() as $column) {
            $headings[] = $column;
        }

        return array_merge($headings, [
            'categoria',
            'subcategoria',
            'cantidad',
            'costo_unidad',
            'subtotal',
            'descuento',
            'costo_de_envio',
            'total',
            'direccion_de_envio',
            'ruc_facturacion',
            'razon_social_facturacion',
        ]);
    }

    /**
     * Columnas dinámicas para las variantes del producto, una por cada atributo
     * marcado como variante (ej: Color, Presentación, Aroma, Talla).
     */
    private function variantColumns(): array
    {
        return Attribute::query()
            ->where('is_variant', true)
            ->orderBy('name')
            ->pluck('name')
            ->map(fn ($name) => trim((string) $name))
            ->filter(fn ($name) => $name !== '')
            ->values()
            ->all();
    }

    /**
     * Mapa atributo => valor para las variantes de un ítem.
     */
    private function buildVariantAttributesMap($variant): array
    {
        $map = [];

        foreach ($variant?->attributes ?? [] as $attributeValue) {
            $name  = trim((string) data_get($attributeValue, 'attribute.name'));
            $value = trim((string) data_get($attributeValue, 'value'));

            if ($name === '' && $value === '') {
                continue;
            }

            // Traducir / mapear códigos HEX a nombre de color si es un HEX
            if (str_starts_with($value, '#')) {
                $value = $this->convertHexToColorName($value);
            }

            $map[$name] = $value;
        }

        return $map;
    }

    /**
     * Categoría (raíz) y subcategoría (hija) asociadas al producto del ítem.
     * Si el producto solo está en una subcategoría, la categoría sale de su padre.
     */
    private function resolveCategoryColumns($product): array
    {
        $categories = collect($product?->categories ?? []);

        $subs  = $categories->filter(fn($c) => $c->parent_id !== null);
        $roots = $categories->filter(fn($c) => $c->parent_id === null)
            ->concat($subs->map(fn($c) => $c->parent)->filter());

        return [
            $roots->pluck('name')->unique()->implode(', '),
            $subs->pluck('name')->unique()->implode(', '),
        ];
    }

    private function buildShippingAddress(Order $order): string
    {
        $segments = array_filter([
            trim((string) $order->shipping_address_line),
            trim((string) $order->shipping_number),
            trim((string) $order->shipping_floor_apartment),
            trim((string) $order->shipping_reference),
        ], fn($value) => $value !== '');

        return implode(', ', $segments);
    }

    private function resolveOrderStatus(?string $state): string
    {
        return match ($state) {
            'pending_payment' => 'Pendiente de pago',
            'payment_received' => 'Pago recibido',
            'payment_failed' => 'Pago no exitoso',
            'preparing' => 'En preparación',
            'in_delivery' => 'En envío',
            'delivered' => 'Entregado',
            'delivery_failed' => 'Entrega fallida',
            'cancelled' => 'Cancelado',
            'refunded' => 'Reembolsado',
            default => (string) $state,
        };
    }

    private function resolvePaymentStatus(Order $order, ?string $paymentStatus): string
    {
        if (in_array($order->state, ['payment_received', 'preparing', 'in_delivery', 'delivered'], true)) {
            return 'Aprobado';
        }

        if ($order->state === 'cancelled') {
            return 'Cancelado';
        }

        return match ($paymentStatus) {
            'approved', 'paid' => 'Aprobado',
            'rejected' => 'Rechazado',
            'failed' => 'Fallido',
            'pending' => 'Pendiente',
            'refunded' => 'Reembolsado',
            default => 'Aprobado',
        };
    }

    /**
     * Mapea códigos HEX comunes a nombres en texto.
     */
    private function convertHexToColorName(string $hex): string
    {
        $hexUpper = strtoupper($hex);

        $colorMap = [
            '#0000FF' => 'Azul',
            '#FFA500' => 'Naranja',
            '#000000' => 'Negro',
            '#FFFFFF' => 'Blanco',
            '#FF0000' => 'Rojo',
            '#008000' => 'Verde',
            '#FFFF00' => 'Amarillo',
            '#800080' => 'Morado',
            '#808080' => 'Gris',
        ];

        return $colorMap[$hexUpper] ?? $hex;
    }

    private function mapPaymentMethodForExport(string $method, array $latestPayment): string
    {
        if ($method === 'bank_transfer') {
            return 'Transferencia bancaria o QR';
        }

        if ($method !== 'niubiz') {
            return $method;
        }

        $gatewayBrand = strtolower((string) ($latestPayment['gateway_brand'] ?? ''));

        $payload = $latestPayment['gateway_payload'] ?? [];
        if (is_string($payload)) {
            $payload = json_decode($payload, true) ?: [];
        }
        $yapeId = trim((string) data_get($payload, 'dataMap.YAPE_ID', ''));

        if (str_contains($gatewayBrand, 'yape') || $yapeId !== '') {
            return 'Tarjeta de Crédito/Débito';
        }

        return 'Tarjeta de Crédito/Débito';
    }

}
