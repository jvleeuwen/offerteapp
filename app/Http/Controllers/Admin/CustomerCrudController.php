<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\CustomerRequest;
use App\Models\Customer;
use App\Models\Organisation;
use Backpack\CRUD\app\Http\Controllers\CrudController;
use Backpack\CRUD\app\Library\CrudPanel\CrudPanelFacade as CRUD;

class CustomerCrudController extends CrudController
{
    use \Backpack\CRUD\app\Http\Controllers\Operations\ListOperation;
    use \Backpack\CRUD\app\Http\Controllers\Operations\CreateOperation;
    use \Backpack\CRUD\app\Http\Controllers\Operations\UpdateOperation;
    use \Backpack\CRUD\app\Http\Controllers\Operations\DeleteOperation;
    use \Backpack\CRUD\app\Http\Controllers\Operations\ShowOperation;

    public function setup(): void
    {
        CRUD::setModel(Customer::class);
        CRUD::setRoute(config('backpack.base.route_prefix') . '/customer');
        CRUD::setEntityNameStrings('customer', 'customers');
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

        CRUD::column('company_name')->label('Bedrijfsnaam / Naam');
        CRUD::column('contact_name')->label('Contactpersoon');
        CRUD::column('email')->label('E-mail');
        CRUD::column('phone')->label('Telefoon');
        CRUD::column('address')->label('Adres');
        CRUD::column('postal_code')->label('Postcode');
        CRUD::column('city')->label('Plaats');
        CRUD::column('btw_number')->label('BTW-nummer');
    }

    protected function setupCreateOperation(): void
    {
        CRUD::setValidation(CustomerRequest::class);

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

        CRUD::field('company_name')->label('Bedrijfsnaam / Naam');
        CRUD::field('contact_name')->label('Contactpersoon');
        CRUD::field('email')->label('E-mail')->type('email');
        CRUD::field('phone')->label('Telefoonnummer');
        CRUD::field('address')->label('Adres');
        CRUD::field('postal_code')->label('Postcode');
        CRUD::field('city')->label('Plaats');
        CRUD::field('btw_number')->label('BTW-nummer');
    }

    protected function setupUpdateOperation(): void
    {
        $this->setupCreateOperation();
    }

    protected function setupShowOperation(): void
    {
        $this->setupListOperation();
    }
}
