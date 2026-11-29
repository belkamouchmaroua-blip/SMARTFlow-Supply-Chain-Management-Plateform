<?php

namespace Database\Seeders;

use App\Models\AiInsight;
use App\Models\Customer;
use App\Models\DemandForecast;
use App\Models\Inventory;
use App\Models\MaterialRequirement;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\SalesOrder;
use App\Models\Shipment;
use App\Models\Supplier;
use App\Models\Warehouse;
use App\Models\WorkOrder;
use Illuminate\Database\Seeder;

class SmartFlowSeeder extends Seeder
{
    /**
     * Seed a realistic, connected operating scenario for the demo workspace.
     */
    public function run(): void
    {
        if (Product::count() > 0) {
            return;
        }

        mt_srand(20261129);

        $products = $this->seedProducts();
        $customers = $this->seedCustomers();
        $suppliers = $this->seedSuppliers();
        $warehouses = $this->seedWarehouses();
        $orders = $this->seedSalesOrders($products, $customers);

        $this->seedPurchaseOrders($products, $suppliers);
        $this->seedInventory($products, $warehouses);
        $this->seedForecasts($products);
        $this->seedMaterialRequirements($products);
        $this->seedWorkOrders($products);
        $this->seedShipments($orders, $warehouses);
        $this->seedInsights();
    }

    /**
     * @return array<int, Product>
     */
    private function seedProducts(): array
    {
        $rows = [
            ['Aluminum Enclosure A2', 'Components', 18.50, 32.00, 12, 400, 150],
            ['Control Board Rev C', 'Electronics', 42.00, 76.50, 21, 250, 100],
            ['Servo Motor SM-200', 'Motors', 128.00, 215.00, 30, 120, 50],
            ['Industrial Sensor IS-10', 'Electronics', 24.00, 45.00, 14, 500, 200],
            ['Steel Bracket B12', 'Components', 6.80, 12.50, 9, 900, 350],
            ['Wiring Harness W4', 'Components', 11.20, 21.00, 10, 600, 220],
            ['Hydraulic Pump HP-5', 'Mechanical', 310.00, 515.00, 35, 60, 25],
            ['Display Panel D7', 'Electronics', 88.00, 149.00, 18, 180, 70],
            ['Bearing Set BR-3', 'Mechanical', 14.50, 27.00, 16, 700, 260],
            ['Power Supply PS-24', 'Electronics', 56.00, 98.00, 20, 300, 120],
            ['Conveyor Belt CB-8', 'Mechanical', 175.00, 295.00, 28, 90, 40],
            ['Assembly Kit AK-1', 'Finished Goods', 210.00, 389.00, 7, 150, 60],
        ];

        $products = [];

        foreach ($rows as $index => $row) {
            $products[] = Product::create([
                'sku' => sprintf('SF-%04d', 1001 + $index),
                'name' => $row[0],
                'category' => $row[1],
                'description' => 'Qualified for SmartFlow production lines, '.
                    'batch traceable and inspected before dispatch.',
                'unit' => 'pcs',
                'standard_cost' => $row[2],
                'selling_price' => $row[3],
                'lead_time_days' => $row[4],
                'reorder_point' => $row[5],
                'safety_stock' => $row[6],
                'status' => 'active',
            ]);
        }

        return $products;
    }

    /**
     * @return array<int, Customer>
     */
    private function seedCustomers(): array
    {
        $rows = [
            ['Northwind Manufacturing', 'Nora Fischer', 'nora@northwind.example', 'Germany'],
            ['Atlas Robotics', 'Marcus Lee', 'marcus@atlasrobotics.example', 'United States'],
            ['Kansai Precision', 'Hiro Tanaka', 'hiro@kansai.example', 'Japan'],
            ['Meridian Energy', 'Amara Okafor', 'amara@meridian.example', 'United Kingdom'],
            ['Vertex Automation', 'Sofia Rossi', 'sofia@vertex.example', 'Italy'],
            ['Polaris Medical', 'Erik Lund', 'erik@polaris.example', 'Sweden'],
            ['Summit Aerospace', 'Priya Nair', 'priya@summit.example', 'India'],
            ['Bluewater Logistics', 'Diego Silva', 'diego@bluewater.example', 'Brazil'],
        ];

        $customers = [];

        foreach ($rows as $index => $row) {
            $customers[] = Customer::create([
                'code' => 'CUST-'.(100 + $index),
                'name' => $row[0],
                'contact_name' => $row[1],
                'email' => $row[2],
                'region' => $row[3],
                'payment_terms' => $index % 3 === 0 ? 'Net 45' : 'Net 30',
                'status' => 'active',
            ]);
        }

        return $customers;
    }

    /**
     * @return array<int, Supplier>
     */
    private function seedSuppliers(): array
    {
        $rows = [
            ['Apex Components', 'Jonas Weber', 'jonas@apex.example', 'Germany', 4.8, 12],
            ['Silverline Electronics', 'Mei Chen', 'mei@silverline.example', 'Taiwan', 4.6, 18],
            ['Orient Motion', 'Kenji Sato', 'kenji@orientmotion.example', 'Japan', 4.9, 24],
            ['Copperfield Metals', 'Laura Hayes', 'laura@copperfield.example', 'United States', 4.3, 15],
            ['Nordic Hydraulics', 'Olav Berg', 'olav@nordic.example', 'Norway', 4.5, 28],
            ['Prime Polymers', 'Ravi Shah', 'ravi@primepolymers.example', 'India', 4.1, 20],
        ];

        $suppliers = [];

        foreach ($rows as $index => $row) {
            $suppliers[] = Supplier::create([
                'code' => 'SUP-'.(200 + $index),
                'name' => $row[0],
                'contact_name' => $row[1],
                'email' => $row[2],
                'region' => $row[3],
                'rating' => $row[4],
                'lead_time_days' => $row[5],
                'status' => 'active',
            ]);
        }

        return $suppliers;
    }

    /**
     * @return array<int, Warehouse>
     */
    private function seedWarehouses(): array
    {
        $rows = [
            ['WH-01', 'Berlin Central', 'Berlin, DE', 48000, 'Lena Hoffmann'],
            ['WH-02', 'Ohio Distribution', 'Columbus, US', 62000, 'Daniel Brooks'],
            ['WH-03', 'Osaka Depot', 'Osaka, JP', 35000, 'Yuki Mori'],
            ['WH-04', 'Singapore Hub', 'Singapore, SG', 41000, 'Wei Lim'],
        ];

        $warehouses = [];

        foreach ($rows as $row) {
            $warehouses[] = Warehouse::create([
                'code' => $row[0],
                'name' => $row[1],
                'location' => $row[2],
                'capacity' => $row[3],
                'manager' => $row[4],
            ]);
        }

        return $warehouses;
    }

    /**
     * @param  array<int, Product>  $products
     * @param  array<int, Customer>  $customers
     * @return array<int, SalesOrder>
     */
    private function seedSalesOrders(array $products, array $customers): array
    {
        $statuses = [
            'completed', 'completed', 'completed', 'completed', 'completed',
            'shipped', 'shipped', 'shipped',
            'processing', 'processing', 'processing', 'processing',
            'confirmed', 'confirmed', 'pending', 'pending',
        ];

        $orders = [];

        foreach ($statuses as $index => $status) {
            $customer = $customers[mt_rand(0, count($customers) - 1)];
            $orderDate = now()->subDays(mt_rand(2, 110))->startOfDay();
            $numberOfLines = mt_rand(1, 3);
            $lines = [];
            $total = 0;

            for ($line = 0; $line < $numberOfLines; $line++) {
                $product = $products[mt_rand(0, count($products) - 1)];
                $quantity = mt_rand(2, 18) * 10;
                $unitPrice = (float) $product->selling_price;
                $delivered = in_array($status, ['completed', 'shipped'], true)
                    ? $quantity
                    : ($status === 'processing' ? intdiv($quantity, 2) : 0);

                $lines[] = [
                    'product_id' => $product->id,
                    'quantity' => $quantity,
                    'unit_price' => $unitPrice,
                    'delivered_quantity' => $delivered,
                ];

                $total += $quantity * $unitPrice;
            }

            $order = SalesOrder::create([
                'order_number' => 'SO-2026-'.(1042 + $index),
                'customer_id' => $customer->id,
                'order_date' => $orderDate,
                'required_date' => (clone $orderDate)->addDays(mt_rand(14, 35)),
                'status' => $status,
                'priority' => $index % 5 === 0 ? 'high' : 'normal',
                'total_amount' => round($total, 2),
                'notes' => $index % 4 === 0
                    ? 'Customer requested consolidated packaging to reduce freight cost.'
                    : null,
            ]);

            $order->items()->createMany($lines);
            $orders[] = $order;
        }

        return $orders;
    }

    /**
     * @param  array<int, Product>  $products
     * @param  array<int, Supplier>  $suppliers
     */
    private function seedPurchaseOrders(array $products, array $suppliers): void
    {
        $statuses = [
            'received', 'received', 'received', 'received',
            'in_transit', 'in_transit', 'in_transit',
            'confirmed', 'confirmed', 'pending', 'pending',
        ];

        foreach ($statuses as $index => $status) {
            $supplier = $suppliers[mt_rand(0, count($suppliers) - 1)];
            $orderDate = now()->subDays(mt_rand(5, 75))->startOfDay();
            $lines = [];
            $total = 0;

            for ($line = 0; $line < mt_rand(1, 3); $line++) {
                $product = $products[mt_rand(0, count($products) - 1)];
                $quantity = mt_rand(2, 12) * 50;
                $unitPrice = round((float) $product->standard_cost * (0.94 + mt_rand(0, 12) / 100), 2);
                $received = $status === 'received'
                    ? $quantity
                    : ($status === 'in_transit' ? intdiv($quantity, 3) : 0);

                $lines[] = [
                    'product_id' => $product->id,
                    'quantity' => $quantity,
                    'unit_price' => $unitPrice,
                    'received_quantity' => $received,
                ];

                $total += $quantity * $unitPrice;
            }

            $purchaseOrder = PurchaseOrder::create([
                'po_number' => 'PO-2026-'.(310 + $index),
                'supplier_id' => $supplier->id,
                'order_date' => $orderDate,
                'expected_date' => (clone $orderDate)->addDays(mt_rand(8, 30)),
                'status' => $status,
                'total_amount' => round($total, 2),
                'notes' => null,
            ]);

            $purchaseOrder->items()->createMany($lines);
        }
    }

    /**
     * @param  array<int, Product>  $products
     * @param  array<int, Warehouse>  $warehouses
     */
    private function seedInventory(array $products, array $warehouses): void
    {
        foreach ($products as $index => $product) {
            foreach (array_slice($warehouses, 0, 3) as $warehouseIndex => $warehouse) {
                $base = (int) $product->reorder_point;
                $onHand = ($index + $warehouseIndex) % 5 === 0
                    ? intdiv($base, 3)
                    : $base + mt_rand(-10, 180);

                Inventory::create([
                    'product_id' => $product->id,
                    'warehouse_id' => $warehouse->id,
                    'quantity_on_hand' => max(10, $onHand),
                    'quantity_reserved' => mt_rand(5, 60),
                    'quantity_in_transit' => mt_rand(0, 120),
                    'last_counted_at' => now()->subDays(mt_rand(1, 14))->startOfDay(),
                ]);
            }
        }
    }

    /**
     * @param  array<int, Product>  $products
     */
    private function seedForecasts(array $products): void
    {
        $models = ['Prophet', 'XGBoost', 'LSTM Ensemble', 'ARIMA'];
        $start = now()->startOfMonth()->subMonths(6);

        foreach ($products as $productIndex => $product) {
            $demandBase = max(60, intdiv((int) $product->reorder_point, 2));

            for ($month = 0; $month < 12; $month++) {
                $period = (clone $start)->addMonthsNoOverflow($month)->format('Y-m');
                $season = 1 + 0.14 * sin(($month + $productIndex) * 0.72);
                $growth = 1 + ($month * 0.012);
                $forecast = max(20, (int) round($demandBase * $season * $growth));
                $actual = $month < 6
                    ? max(10, (int) round($forecast * (0.91 + mt_rand(0, 17) / 100)))
                    : null;

                DemandForecast::create([
                    'product_id' => $product->id,
                    'period' => $period,
                    'forecasted_demand' => $forecast,
                    'actual_demand' => $actual,
                    'model' => $models[($productIndex + $month) % count($models)],
                    'confidence' => 82 + mt_rand(0, 14) + mt_rand(0, 9) / 10,
                    'trend' => $month > 5 ? 'rising' : ($month % 3 === 0 ? 'stable' : 'rising'),
                ]);
            }
        }
    }

    /**
     * @param  array<int, Product>  $products
     */
    private function seedMaterialRequirements(array $products): void
    {
        foreach (array_slice($products, 0, 14) as $index => $product) {
            $gross = mt_rand(3, 14) * 100;
            $onHand = mt_rand(0, 8) * 100;
            $scheduled = $index % 3 === 0 ? mt_rand(1, 4) * 100 : 0;
            $net = max(0, $gross - $onHand - $scheduled);

            MaterialRequirement::create([
                'product_id' => $product->id,
                'source' => $index % 2 === 0 ? 'Work order WO-2026-'.(820 + $index) : 'Sales forecast',
                'gross_requirement' => $gross,
                'on_hand' => $onHand,
                'scheduled_receipts' => $scheduled,
                'net_requirement' => $net,
                'planned_order_qty' => (int) (ceil($net / 100) * 100),
                'needed_by' => now()->addDays(3 + $index * 2)->startOfDay(),
                'status' => $net === 0 ? 'covered' : ($net > 400 ? 'shortage' : 'planned'),
            ]);
        }
    }

    /**
     * @param  array<int, Product>  $products
     */
    private function seedWorkOrders(array $products): void
    {
        $statuses = [
            'in_progress', 'in_progress', 'in_progress', 'in_progress',
            'scheduled', 'scheduled', 'scheduled',
            'completed', 'completed', 'completed',
            'delayed', 'paused',
        ];
        $supervisors = ['A. Hoffmann', 'M. Chen', 'S. Rossi', 'D. Brooks'];
        $lines = ['Line A-1', 'Line A-2', 'Line B-1', 'Line B-2', 'Line C-1'];

        foreach ($statuses as $index => $status) {
            $product = $products[mt_rand(0, count($products) - 1)];
            $quantity = mt_rand(3, 16) * 50;
            $progress = match ($status) {
                'completed' => 1,
                'in_progress' => 0.25 + mt_rand(10, 65) / 100,
                'delayed' => 0.4,
                'paused' => 0.15,
                default => 0,
            };

            WorkOrder::create([
                'work_order_number' => 'WO-2026-'.(820 + $index),
                'product_id' => $product->id,
                'quantity' => $quantity,
                'completed_quantity' => (int) round($quantity * min(1, $progress)),
                'start_date' => now()->subDays(mt_rand(0, 12))->startOfDay(),
                'due_date' => now()->addDays(mt_rand(2, 24))->startOfDay(),
                'status' => $status,
                'priority' => $index % 4 === 0 ? 'urgent' : 'normal',
                'production_line' => $lines[$index % count($lines)],
                'supervisor' => $supervisors[$index % count($supervisors)],
                'notes' => $status === 'delayed'
                    ? 'Waiting on supplier confirmation for a critical component.'
                    : null,
            ]);
        }
    }

    /**
     * @param  array<int, SalesOrder>  $orders
     * @param  array<int, Warehouse>  $warehouses
     */
    private function seedShipments(array $orders, array $warehouses): void
    {
        $carriers = ['DHL Express', 'FedEx Freight', 'UPS Supply Chain', 'Maersk Logistics'];
        $statuses = ['delivered', 'delivered', 'delivered', 'delivered', 'in_transit', 'in_transit', 'in_transit', 'packaging', 'packaging', 'delayed'];
        $destinations = ['Berlin, DE', 'Columbus, US', 'Osaka, JP', 'Singapore, SG', 'Rotterdam, NL', 'Austin, US'];

        foreach ($statuses as $index => $status) {
            $order = $orders[$index % count($orders)] ?? $orders[0];
            $origin = $warehouses[$index % count($warehouses)]->location;

            Shipment::create([
                'shipment_number' => 'SHP-2026-'.(720 + $index),
                'sales_order_id' => $order->id,
                'carrier' => $carriers[$index % count($carriers)],
                'origin' => $origin,
                'destination' => $destinations[$index % count($destinations)],
                'status' => $status,
                'dispatched_at' => $status === 'packaging' ? null : now()->subDays(mt_rand(1, 20)),
                'eta' => now()->addDays($status === 'delivered' ? -mt_rand(1, 8) : mt_rand(1, 12))->startOfDay(),
                'tracking_number' => 'SF'.mt_rand(10000000, 99999999),
                'freight_cost' => mt_rand(180, 2400) + mt_rand(0, 99) / 100,
            ]);
        }
    }

    private function seedInsights(): void
    {
        $rows = [
            ['risk', 'Servo motor stockout risk in 9 days', 'Forecasted demand for Servo Motor SM-200 exceeds available stock across Berlin and Osaka. Release purchase order PO-2026-318 early to avoid a production stop.', 'Inventory', '$18,400 at risk', 94, 'high'],
            ['opportunity', 'Consolidate two Ohio shipments', 'Orders SO-2026-1051 and SO-2026-1054 share a destination corridor. Combining them saves an estimated $1,260 in freight.', 'Distribution', '$1,260 savings', 91, 'medium'],
            ['efficiency', 'Line B-1 changeover optimization', 'Sequencing work orders by component family reduces projected changeover time by 2.4 hours per shift.', 'Production', '2.4 h / shift', 88, 'medium'],
            ['risk', 'Supplier lead time drift detected', 'Silverline Electronics delivery variability increased 18% over the last 6 weeks. Safety stock should be raised for all electronics components.', 'Procurement', '18% variability', 86, 'high'],
            ['opportunity', 'Demand uptrend for Assembly Kit AK-1', 'The ensemble forecast predicts 23% higher demand next quarter. Increasing the planned order quantity now protects service levels.', 'Forecasting', '+23% demand', 89, 'medium'],
            ['efficiency', 'Excess safety stock on Bearing Set BR-3', 'Current safety stock exceeds the optimized level by 310 units. Rebalancing frees working capital without affecting service level.', 'Inventory', '$4,495 freed', 83, 'low'],
            ['risk', 'Late order exposure this week', 'Three confirmed orders have required dates inside the procurement lead time window. Expedited material allocation is recommended.', 'Orders', '3 orders', 92, 'high'],
            ['opportunity', 'Alternative supplier qualified', 'Copperfield Metals can supply Steel Bracket B12 at 6% lower cost with comparable quality scores. A trial order is advised.', 'Procurement', '6% cost cut', 80, 'low'],
            ['efficiency', 'Forecast model recalibration', 'LSTM Ensemble outperformed Prophet by 4.1% MAPE this month. Reweighting the ensemble improves overall forecast accuracy.', 'Forecasting', '+4.1% accuracy', 95, 'medium'],
        ];

        foreach ($rows as $index => $row) {
            AiInsight::create([
                'type' => $row[0],
                'title' => $row[1],
                'description' => $row[2],
                'module' => $row[3],
                'impact' => $row[4],
                'confidence' => $row[5],
                'severity' => $row[6],
                'status' => $index === 8 ? 'acknowledged' : 'open',
                'actionable' => true,
                'created_at' => now()->subHours($index * 7 + 2),
            ]);
        }
    }
}
