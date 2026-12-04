<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Admin\Traits\RestrictsToTenant;
use App\Http\Requests\OrderRequest;
use App\Models\Customer;
use App\Models\Order;
use App\Services\LineItemSyncService;
use App\Services\OrderMileageService;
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
        CRUD::column('payment_method')
            ->label('Betaalwijze')
            ->type('closure')
            ->function(fn ($entry) => $entry->payment_method->label());
        CRUD::column('payment_status')
            ->label('Status')
            ->type('closure')
            ->function(fn ($entry) => $entry->payment_status->label());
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

    public function store(LineItemSyncService $lineItemSync, OrderMileageService $mileageService)
    {
        request()->merge([
            'order_number' => Order::generateOrderNumber((int) backpack_user()->organisation_id),
        ]);

        $response = $this->traitStore();
        $lineItemSync->sync($this->crud->entry, (array) request()->input('items', []));

        if (request()->has('mileage_enabled')) {
            $mileageService->syncFromRequest($this->crud->entry, request()->all());
        } else {
            $this->crud->entry->createAutomaticMileageIfEnabled();
        }

        return $response;
    }

    public function update(LineItemSyncService $lineItemSync, OrderMileageService $mileageService)
    {
        $response = $this->traitUpdate();
        $lineItemSync->sync($this->crud->entry, (array) request()->input('items', []));
        $mileageService->syncFromRequest($this->crud->entry, request()->all());

        return $response;
    }
}
