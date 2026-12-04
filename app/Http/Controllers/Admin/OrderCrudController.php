<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Admin\Traits\RestrictsToTenant;
use App\Http\Requests\OrderRequest;
use App\Models\Customer;
use App\Models\MileageLog;
use App\Models\Order;
use App\Services\DistanceCalculator;
use App\Services\LineItemSyncService;
use Backpack\CRUD\app\Http\Controllers\CrudController;
use Backpack\CRUD\app\Library\CrudPanel\CrudPanelFacade as CRUD;

class OrderCrudController extends CrudController
{
    use \Backpack\CRUD\app\Http\Controllers\Operations\ListOperation;
    use \Backpack\CRUD\app\Http\Controllers\Operations\CreateOperation {
        store as traitStore;
    }
    use \Backpack\CRUD\app\Http\Controllers\Operations\UpdateOperation {
        update as traitUpdate;
    }
    use \Backpack\CRUD\app\Http\Controllers\Operations\DeleteOperation;
    use \Backpack\CRUD\app\Http\Controllers\Operations\ShowOperation;
    use RestrictsToTenant;

    public function setup(): void
    {
        CRUD::setModel(Order::class);
        CRUD::setRoute(config('backpack.base.route_prefix') . '/order');
        CRUD::setEntityNameStrings('order', 'orders');
        $this->denyAccessIfNotTenantUser();
    }

    protected function setupListOperation(): void
    {
        CRUD::column('order_number')->label('Ordernummer');
        CRUD::column('customer_id')
            ->label('Klant')
            ->type('select')
            ->entity('customer')
            ->attribute('company_name')
            ->model(Customer::class);
        CRUD::column('order_date')->type('date')->label('Datum');
        CRUD::column('payment_method')->type('select_from_array')->label('Betaalwijze')->options(PaymentMethod::options());
        CRUD::column('payment_status')->type('select_from_array')->label('Status')->options(PaymentStatus::options());
        CRUD::column('total')->type('number')->prefix('€ ')->decimals(2)->label('Totaal');
    }

    protected function setupCreateOperation(): void
    {
        CRUD::setValidation(OrderRequest::class);

        CRUD::field('customer_id')
            ->label('Klant (optioneel voor directe behandeling op locatie)')
            ->type('select')
            ->entity('customer')
            ->model(Customer::class)
            ->attribute('company_name')
            ->allows_null(true);

        CRUD::field('order_number')
            ->label('Ordernummer')
            ->default(Order::generateOrderNumber())
            ->attributes(['readonly' => 'readonly']);

        CRUD::field('order_date')->label('Orderdatum')->type('date')->default(date('Y-m-d'));

        CRUD::field('payment_method')
            ->label('Betaalmethode')
            ->type('select_from_array')
            ->options(PaymentMethod::options())
            ->default(PaymentMethod::Tikkie->value)
            ->wrapper(['class' => 'form-group col-md-6']);

        CRUD::field('payment_status')
            ->label('Betaalstatus')
            ->type('select_from_array')
            ->options(PaymentStatus::options())
            ->default(PaymentStatus::Paid->value)
            ->wrapper(['class' => 'form-group col-md-6']);

        CRUD::field('items')
            ->label('Behandelingen / Producten')
            ->type('quote_items');

        CRUD::field('notes')->label('Opmerkingen')->type('textarea');
        CRUD::field('mileage')
            ->label('Kilometerregistratie')
            ->type('order_mileage');
    }

    protected function setupUpdateOperation(): void
    {
        $this->setupCreateOperation();
        CRUD::modifyField('order_number', [
            'default'    => null,
            'attributes' => ['readonly' => 'readonly'],
        ]);
    }

    public function store(LineItemSyncService $lineItemSync)
    {
        request()->merge([
            'order_number' => Order::generateOrderNumber((int) backpack_user()->organisation_id),
        ]);

        $response = $this->traitStore();
        $lineItemSync->sync($this->crud->entry, (array) request()->input('items', []));

        if (request()->has('mileage_enabled')) {
            $this->syncOrderMileage($this->crud->entry);
        } else {
            $this->crud->entry->createAutomaticMileageIfEnabled();
        }

        return $response;
    }

    public function update(LineItemSyncService $lineItemSync)
    {
        $response = $this->traitUpdate();
        $lineItemSync->sync($this->crud->entry, (array) request()->input('items', []));
        $this->syncOrderMileage($this->crud->entry);

        return $response;
    }

    protected function syncOrderMileage(Order $order): void
    {
        if (!request()->boolean('mileage_enabled')) {
            $order->mileageLog()->delete();
            return;
        }

        $fromAddress = (string) request()->input('mileage_from_address');
        $toAddress = (string) request()->input('mileage_to_address');
        $isRoundTrip = request()->boolean('mileage_round_trip', true);
        $km = request()->input('mileage_distance_km');
        $defaultRate = $order->organisation ? $order->organisation->mileage_rate : 0.23;
        $rate = (float) request()->input('mileage_rate_per_km', $defaultRate);

        if (($km === null || $km === '') && $fromAddress && $toAddress) {
            $km = DistanceCalculator::calculateKm($fromAddress, $toAddress, $isRoundTrip) ?? 0;
        }

        MileageLog::updateOrCreate(
            ['order_id' => $order->id],
            [
                'organisation_id' => $order->organisation_id,
                'customer_id'     => $order->customer_id,
                'trip_date'       => $order->order_date->toDateString(),
                'from_address'    => $fromAddress,
                'to_address'      => $toAddress,
                'is_round_trip'   => $isRoundTrip,
                'distance_km'     => (float) ($km ?? 0),
                'rate_per_km'     => $rate,
                'notes'           => 'Rit bij order ' . $order->order_number,
            ]
        );
    }
}
