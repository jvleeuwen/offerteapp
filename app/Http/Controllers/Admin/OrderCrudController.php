<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\OrderRequest;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Organisation;
use Backpack\CRUD\app\Http\Controllers\CrudController;
use Backpack\CRUD\app\Library\CrudPanel\CrudPanelFacade as CRUD;

class OrderCrudController extends CrudController
{
    use \Backpack\CRUD\app\Http\Controllers\Operations\ListOperation;
    use \Backpack\CRUD\app\Http\Controllers\Operations\CreateOperation { store as traitStore; }
    use \Backpack\CRUD\app\Http\Controllers\Operations\UpdateOperation { update as traitUpdate; }
    use \Backpack\CRUD\app\Http\Controllers\Operations\DeleteOperation;
    use \Backpack\CRUD\app\Http\Controllers\Operations\ShowOperation;

    public function setup(): void
    {
        CRUD::setModel(Order::class);
        CRUD::setRoute(config('backpack.base.route_prefix') . '/order');
        CRUD::setEntityNameStrings('order', 'orders');
    }

    protected function setupListOperation(): void
    {
        if (backpack_user()->is_super_admin) {
            CRUD::column('organisation_id')
                ->label('Organisatie')
                ->type('select')
                ->entity('organisation')
                ->attribute('name')
                ->model(Organisation::class);
        }

        CRUD::column('order_number')->label('Ordernummer');
        CRUD::column('customer_id')
            ->label('Klant')
            ->type('select')
            ->entity('customer')
            ->attribute('company_name')
            ->model(Customer::class);
        CRUD::column('order_date')->type('date')->label('Datum');
        CRUD::column('payment_method')->type('select_from_array')->label('Betaalwijze')->options([
            'tikkie'      => 'Tikkie',
            'pin'         => 'Pin',
            'contant'     => 'Contant',
            'overboeking' => 'Overboeking',
        ]);
        CRUD::column('payment_status')->type('select_from_array')->label('Status')->options([
            'paid' => 'Betaald',
            'open' => 'Openstaand',
        ]);
        CRUD::column('total')->type('number')->prefix('€ ')->decimals(2)->label('Totaal');
    }

    protected function setupCreateOperation(): void
    {
        CRUD::setValidation(OrderRequest::class);

        if (backpack_user()->is_super_admin) {
            CRUD::field('organisation_id')
                ->label('Organisatie')
                ->type('select')
                ->entity('organisation')
                ->model(Organisation::class)
                ->attribute('name');
        }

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
            ->options([
                'tikkie'      => 'Tikkie',
                'pin'         => 'Pin',
                'contant'     => 'Contant',
                'overboeking' => 'Overboeking',
            ])
            ->default('tikkie')
            ->wrapper(['class' => 'form-group col-md-6']);

        CRUD::field('payment_status')
            ->label('Betaalstatus')
            ->type('select_from_array')
            ->options([
                'paid' => 'Betaald',
                'open' => 'Openstaand',
            ])
            ->default('paid')
            ->wrapper(['class' => 'form-group col-md-6']);

        CRUD::field('items')
            ->label('Behandelingen / Producten')
            ->type('quote_items');

        CRUD::field('notes')->label('Opmerkingen')->type('textarea');
    }

    protected function setupUpdateOperation(): void
    {
        $this->setupCreateOperation();
        CRUD::modifyField('order_number', [
            'default'    => null,
            'attributes' => ['readonly' => 'readonly'],
        ]);
    }

    public function store()
    {
        $orgId = request()->input('organisation_id') ?? backpack_user()->organisation_id;
        request()->merge([
            'order_number' => Order::generateOrderNumber((int) $orgId),
        ]);

        $response = $this->traitStore();
        $this->syncOrderItems($this->crud->entry);
        return $response;
    }

    public function update()
    {
        $response = $this->traitUpdate();
        $this->syncOrderItems($this->crud->entry);
        return $response;
    }

    protected function syncOrderItems(Order $order): void
    {
        $isBtwExempt = (bool) $order->organisation?->btw_exempt;
        $items = request()->input('items', []);
        $order->items()->delete();

        foreach ($items as $item) {
            if (!empty($item['description'])) {
                $order->items()->create([
                    'product_id'     => $item['product_id'] ?: null,
                    'description'    => $item['description'],
                    'quantity'       => $item['quantity'] ?? 1,
                    'unit_price'     => $item['unit_price'] ?? 0,
                    'btw_percentage' => $isBtwExempt ? 0 : ($item['btw_percentage'] ?? 21),
                ]);
            }
        }

        $order->recalculateTotals();
    }
}
