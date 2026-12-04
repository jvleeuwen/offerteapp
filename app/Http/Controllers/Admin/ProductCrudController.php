<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\ProductRequest;
use App\Models\Organisation;
use App\Models\Product;
use Backpack\CRUD\app\Http\Controllers\CrudController;
use Backpack\CRUD\app\Library\CrudPanel\CrudPanelFacade as CRUD;

class ProductCrudController extends CrudController
{
    use \Backpack\CRUD\app\Http\Controllers\Operations\ListOperation;
    use \Backpack\CRUD\app\Http\Controllers\Operations\CreateOperation;
    use \Backpack\CRUD\app\Http\Controllers\Operations\UpdateOperation;
    use \Backpack\CRUD\app\Http\Controllers\Operations\DeleteOperation;
    use \Backpack\CRUD\app\Http\Controllers\Operations\ShowOperation;

    public function setup(): void
    {
        CRUD::setModel(Product::class);
        CRUD::setRoute(config('backpack.base.route_prefix') . '/product');
        CRUD::setEntityNameStrings('product', 'products');
        if (backpack_user()->isPlatformAdmin() || !backpack_user()->organisation_id) {
            CRUD::denyAccess(['list', 'create', 'update', 'delete', 'show']);
        }
    }

    protected function setupListOperation(): void
    {
        /** @var \App\Models\User|null $user */
        $user = backpack_user();

        if ($user?->isPlatformAdmin()) {
            CRUD::column('organisation_id')
                ->label('Organisatie')
                ->type('select')
                ->entity('organisation')
                ->attribute('name')
                ->model(Organisation::class);
        }

        CRUD::column('name')->label('Naam');
        CRUD::column('unit_price')
            ->label('Prijs (excl. BTW)')
            ->type('closure')
            ->function(function ($entry) {
                return $entry->unit_price !== null
                    ? '€ ' . number_format($entry->unit_price, 2, ',', '.')
                    : 'Prijs bij offerte invullen';
            });
        CRUD::column('btw_percentage')->label('BTW %')->suffix('%');
    }

    protected function setupCreateOperation(): void
    {
        CRUD::setValidation(ProductRequest::class);

        /** @var \App\Models\User|null $user */
        $user = backpack_user();

        if ($user?->isPlatformAdmin()) {
            CRUD::field('organisation_id')
                ->label('Organisatie')
                ->type('select')
                ->entity('organisation')
                ->model(Organisation::class)
                ->attribute('name');
        }

        CRUD::field('name')->label('Naam');
        CRUD::field('description')->label('Omschrijving')->type('textarea');

        CRUD::field('unit_price')
            ->label('Prijs per eenheid (excl. BTW)')
            ->type('number')
            ->attributes(['step' => '0.01', 'placeholder' => 'Laat leeg om prijs bij offerte in te vullen']);

        CRUD::field('btw_percentage')
            ->label('BTW percentage')
            ->type('select_from_array')
            ->options([
                21 => '21% (Hoog tarief)',
                9  => '9% (Laag tarief)',
                0  => '0% (Vrijgesteld / Verlegd)',
            ])
            ->default(21);
    }

    protected function setupUpdateOperation(): void
    {
        $this->setupCreateOperation();
    }
}
