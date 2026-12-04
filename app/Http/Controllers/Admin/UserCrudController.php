<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\UserRequest;
use App\Models\Organisation;
use App\Models\User;
use Backpack\CRUD\app\Http\Controllers\CrudController;
use Backpack\CRUD\app\Library\CrudPanel\CrudPanelFacade as CRUD;

class UserCrudController extends CrudController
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

    public function setup(): void
    {
        CRUD::setModel(User::class);
        CRUD::setRoute(config('backpack.base.route_prefix') . '/user');
        CRUD::setEntityNameStrings('gebruiker', 'gebruikers');

        /** @var User|null $user */
        $user = backpack_user();

        if (!$user || (!$user->isPlatformAdmin() && !$user->isOrganisationAdmin())) {
            CRUD::denyAccess(['list', 'create', 'update', 'delete', 'show']);
            return;
        }

        if ($user->isOrganisationAdmin()) {
            $this->crud->addClause('where', 'organisation_id', $user->organisation_id);
            $this->crud->addClause('where', 'is_platform_admin', false);
        }
    }

    protected function setupListOperation(): void
    {
        /** @var User $user */
        $user = backpack_user();

        CRUD::column('name')->label('Naam');
        CRUD::column('email')->label('E-mail');

        if ($user->isPlatformAdmin()) {
            CRUD::column('organisation_id')
                ->label('Organisatie')
                ->type('select')
                ->entity('organisation')
                ->attribute('name')
                ->model(Organisation::class);
            CRUD::column('is_platform_admin')->type('boolean')->label('Platformbeheerder');
        }

        CRUD::column('is_organisation_admin')->type('boolean')->label('Organisatiebeheerder');
    }

    protected function setupCreateOperation(): void
    {
        CRUD::setValidation(UserRequest::class);

        /** @var User $user */
        $user = backpack_user();

        if ($user->isPlatformAdmin()) {
            CRUD::field('organisation_id')
                ->label('Organisatie')
                ->type('select')
                ->entity('organisation')
                ->model(Organisation::class)
                ->attribute('name')
                ->allows_null(true);
        }

        CRUD::field('name')->label('Naam');
        CRUD::field('email')->label('E-mail')->type('email');
        CRUD::field('password')->label('Wachtwoord')->type('password');

        if ($user->isPlatformAdmin()) {
            CRUD::field('is_platform_admin')->label('Platformbeheerder')->type('checkbox');
        }

        CRUD::field('is_organisation_admin')->label('Organisatiebeheerder (mag gebruikers binnen organisatie beheren)')->type('checkbox');
    }

    protected function setupUpdateOperation(): void
    {
        $this->setupCreateOperation();
    }

    public function store()
    {
        /** @var User $user */
        $user = backpack_user();

        if ($user->isOrganisationAdmin()) {
            $this->crud->getRequest()->merge([
                'organisation_id'   => $user->organisation_id,
                'is_platform_admin' => false,
            ]);
        }

        return $this->traitStore();
    }

    public function update()
    {
        /** @var User $user */
        $user = backpack_user();

        if ($user->isOrganisationAdmin()) {
            /** @var User $target */
            $target = $this->crud->getCurrentEntry();
            if ((int) $target->organisation_id !== (int) $user->organisation_id || $target->isPlatformAdmin()) {
                abort(403);
            }

            $this->crud->getRequest()->merge([
                'organisation_id'   => $user->organisation_id,
                'is_platform_admin' => false,
            ]);
        }

        return $this->traitUpdate();
    }
}
