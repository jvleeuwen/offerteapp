<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\UserRequest;
use Backpack\CRUD\app\Http\Controllers\CrudController;
use Backpack\CRUD\app\Library\CrudPanel\CrudPanelFacade as CRUD;

class UserCrudController extends CrudController
{
    use \Backpack\CRUD\app\Http\Controllers\Operations\ListOperation;
    use \Backpack\CRUD\app\Http\Controllers\Operations\CreateOperation;
    use \Backpack\CRUD\app\Http\Controllers\Operations\UpdateOperation;
    use \Backpack\CRUD\app\Http\Controllers\Operations\DeleteOperation;
    use \Backpack\CRUD\app\Http\Controllers\Operations\ShowOperation;

    public function setup(): void
    {
        CRUD::setModel(\App\Models\User::class);
        CRUD::setRoute(config('backpack.base.route_prefix') . '/user');
        CRUD::setEntityNameStrings('gebruiker', 'gebruikers');

        /** @var \App\Models\User|null $user */
        $user = backpack_user();

        if (!$user || !$user->isPlatformAdmin()) {
            CRUD::denyAccess(['list', 'create', 'update', 'delete', 'show']);
        }
    }

    protected function setupListOperation(): void
    {
        CRUD::column('name')->label('Naam');
        CRUD::column('email')->label('E-mail');
        CRUD::column('organisation_id')
            ->label('Organisatie')
            ->type('select')
            ->entity('organisation')
            ->attribute('name')
            ->model(\App\Models\Organisation::class);
        CRUD::column('is_platform_admin')->type('boolean')->label('Platformbeheerder');
    }

    protected function setupCreateOperation(): void
    {
        CRUD::setValidation(UserRequest::class);

        CRUD::field('organisation_id')
            ->label('Organisatie')
            ->type('select')
            ->entity('organisation')
            ->model(\App\Models\Organisation::class)
            ->attribute('name');
        CRUD::field('name')->label('Naam');
        CRUD::field('email')->label('E-mail')->type('email');
        CRUD::field('password')->label('Wachtwoord')->type('password');
        CRUD::field('is_platform_admin')->label('Platformbeheerder')->type('checkbox');
    }

    protected function setupUpdateOperation(): void
    {
        $this->setupCreateOperation();
    }
}
