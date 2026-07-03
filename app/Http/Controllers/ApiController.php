<?php

namespace App\Http\Controllers;

use App\Models\CashBook;
use App\Models\FoodItem;
use App\Models\FoodItemAttribute;
use App\Models\PaymentMethod;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Setting;
use App\Models\User;
use Carbon\Carbon;
use dacoto\EnvSet\Facades\EnvSet;
use Illuminate\Http\Request;

class ApiController extends Controller
{
    /**
     * Provides default settings for all controllers
     * extended by controller
     *
     * @return object
     */
    protected function master(): object
    {
        return Setting::find(1);
    }

    /**
     * System configuration
     *
     * @param \Illuminate\Http\Request $request The request
     *
     * @return mixed
     */
    public function protection(Request $request)
    {
        EnvSet::setKey(strtoupper('app_pack'), $request->package_hash ?? null);
        EnvSet::save();
        return redirect('/admin?message=Application_configuration_saved_successfully');
    }

    /**
     * DataTable sorting for common resources
     *
     * @param mixed $request
     *
     * @return array
     */
    protected function sort($request): array
    {
        return $request->get('sort', json_decode(
            json_encode(['order' => 'asc', 'column' => 'created_at']),
            true,
            512,
            JSON_THROW_ON_ERROR
        ));
    }

    /**
     * Generate pagination for common dataTables
     *
     * @param \Illuminate\Database\Eloquent\Collection $items
     *
     * @return array
     */
    protected function pagination($items): array
    {
        return [
            'currentPage' => $items->currentPage(),
            'perPage' => $items->perPage(),
            'total' => $items->total(),
            'totalPages' => $items->lastPage(),
        ];
    }

    protected function channelConfigs($user)
    {
        return $this->master()->getNotificationConfig($user);
    }

    protected function getUsers($admin = false)
    {
        return User::where('role_id', 1)->where('status', true)->get();
    }

    protected function getOrderTakers()
    {
        return User::where('role_id', 2)->where('status', true)->get();
    }

    protected function paymentMethods()
    {
        return PaymentMethod::get();
    }

    protected function getChefs()
    {
        return User::where('role_id', 3)->where('status', true)->get();
    }

    protected function getBillers($admin = false)
    {
        return User::where('role_id', 4)->where('status', true)->get();
    }

    protected function activeRegister()
    {
        return CashBook::where('user_id', auth()->user()->id)->where('closed', false)->first();
    }

    protected function activeRegisterIdentityForDigitalMenu()
    {
        $cashBook = CashBook::where('closed', false)->latest()->first();
        return $cashBook->id ?? null;
    }

    protected function getActiveRegisterIdentity()
    {
        return $this->activeRegister() ? $this->activeRegister()->id : null;
    }

    protected function getCurrentUserCashbook()
    {
        return $this->activeRegister() ? $this->activeRegister()->uuid : null;
    }

    protected function calculateAmountFromModel($modelClass, $key, $duration = 'year', $isLast = false, $forExpenses = false)
    {
        return $modelClass::duration($duration, $isLast, $forExpenses)->sum($key);
    }

    protected function generateChartFromModel($modelClass, $key = "payable_after_all", $duration = 'year', $isLast = false)
    {
        $totalAmounts = $modelClass::duration($duration, $isLast)
            ->selectRaw("SUM($key) as $key, MONTH(created_at) as month")
            ->groupBy('month')
            ->pluck($key, 'month')
            ->toArray();

        $graph = [];
        for ($month = 1; $month <= 12; $month++) {
            $graph[] = $totalAmounts[$month] ?? 0;
        }
        return $graph;
    }

    protected function getCurrentTimpstamp()
    {
        return Carbon::now();
    }

    protected function getTrackingIdentity()
    {
        $last = Sale::latest()->first();
        if (!$last) {
            $key = 1;
        } else {
            $key = $last->id;
        }
        return Date('Y') . Date('m') . '000' + $key;
    }


    protected function handleRequestWithOrderType($request)
    {
        $validated = $request->validated();
        // Handle order type specific data
        switch ($validated['order_type']) {
            case 'dining':
                $validated['pickup_point_id'] = null;
                $validated['shipping_address'] = null;
                break;
            case 'pickup':
                $validated['table_id'] = null;
                $validated['shipping_address'] = null;
                break;
            case 'dilivery':
                $validated['table_id'] = null;
                $validated['pickup_point_id'] = null;
                break;
        }
        return $validated;
    }

    protected function createSaleItemRecords(Sale $sale, $items)
    {
        foreach ($items as $item) {
            if ($item['food_item_id']) { // If it's a variant
                $attribute = FoodItemAttribute::findOrFail($item['id']);
                $product = FoodItem::findOrFail($item['food_item_id']);
                SaleItem::create([
                    'sale_id' => $sale->id,
                    'item_data' => $attribute,
                    'item_name' => $item['name'],
                    'quantity' => $item['qty'],
                    'price' => $item['price'],
                    'total_amount' => (int) $item['sub_total'],
                    'food_item_id' => $item['food_item_id'],
                    'food_item_attribute_id' => $item['id'],
                    'food_category_id' => $product->food_category_id,
                ]);
            } else { // If it's a regular food item
                $product = FoodItem::findOrFail($item['id']);
                SaleItem::create([
                    'sale_id' => $sale->id,
                    'item_data' => $product,
                    'item_name' => $item['name'],
                    'quantity' => $item['qty'],
                    'price' => $item['price'],
                    'total_amount' => (int) $item['sub_total'],
                    'food_item_attribute_id' => null,
                    'food_item_id' => $item['id'],
                    'food_category_id' => $product->food_category_id,
                ]);
            }
        }
    }
}
