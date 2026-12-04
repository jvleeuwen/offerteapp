<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\OrganisationCrudController;
use App\Http\Controllers\Admin\Traits\RestrictsToTenant;
use App\Http\Controllers\Admin\UserCrudController;
use App\Models\Traits\BelongsToOrganisation;
use App\Models\User;
use Backpack\CRUD\app\Http\Controllers\CrudController;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class TenantArchitectureTest extends TestCase
{
    use RefreshDatabase;

    /**
     * 1. Elk nieuw Model met 'organisation_id' MOET de BelongsToOrganisation trait gebruiken.
     */
    public function test_all_tenant_models_enforce_belongs_to_organisation_trait(): void
    {
        $excludedModels = [User::class];

        foreach (File::files(app_path('Models')) as $file) {
            $className = 'App\\Models\\' . $file->getFilenameWithoutExtension();

            if (!class_exists($className) || in_array($className, $excludedModels, true)) {
                continue;
            }

            $reflection = new \ReflectionClass($className);
            if ($reflection->isAbstract() || !$reflection->isSubclassOf(Model::class)) {
                continue;
            }

            /** @var Model $instance */
            $instance = $reflection->newInstance();

            if (Schema::hasColumn($instance->getTable(), 'organisation_id')) {
                $traits = class_uses_recursive($className);
                $this->assertArrayHasKey(
                    BelongsToOrganisation::class,
                    $traits,
                    "SECURITY LEAK: Model {$className} heeft een organisation_id kolom maar mist de BelongsToOrganisation trait!"
                );
            }
        }
    }

    /**
     * 2. Elke nieuwe Tenant CRUD Controller MOET de RestrictsToTenant trait gebruiken.
     */
    public function test_all_tenant_crud_controllers_enforce_restricts_to_tenant_trait(): void
    {
        $platformControllers = [
            OrganisationCrudController::class,
            UserCrudController::class,
        ];

        foreach (File::files(app_path('Http/Controllers/Admin')) as $file) {
            $className = 'App\\Http\\Controllers\\Admin\\' . $file->getFilenameWithoutExtension();

            if (!class_exists($className) || in_array($className, $platformControllers, true)) {
                continue;
            }

            $reflection = new \ReflectionClass($className);
            if ($reflection->isAbstract() || !$reflection->isSubclassOf(CrudController::class)) {
                continue;
            }

            $traits = class_uses_recursive($className);
            $this->assertArrayHasKey(
                RestrictsToTenant::class,
                $traits,
                "SECURITY LEAK: Controller {$className} mist de RestrictsToTenant trait om Platform Admins en tenantloze gebruikers te blokkeren!"
            );
        }
    }

    /**
     * 3. Elke FormRequest met relatie-IDs (customer_id, order_id, quote_id) MOET tenant-scoped validatie hebben.
     */
    public function test_all_form_requests_with_foreign_keys_enforce_tenant_scoping(): void
    {
        $scopedForeignKeys = ['customer_id', 'order_id', 'quote_id'];

        foreach (File::files(app_path('Http/Requests')) as $file) {
            $className = 'App\\Http\\Requests\\' . $file->getFilenameWithoutExtension();

            if (!class_exists($className)) {
                continue;
            }

            $reflection = new \ReflectionClass($className);
            if ($reflection->isAbstract() || !$reflection->isSubclassOf(FormRequest::class)) {
                continue;
            }

            /** @var FormRequest $requestInstance */
            $requestInstance = $reflection->newInstance();
            $rules = method_exists($requestInstance, 'rules') ? $requestInstance->rules() : [];
            $sourceCode = File::get($file->getPathname());

            foreach ($scopedForeignKeys as $foreignKey) {
                if (array_key_exists($foreignKey, $rules)) {
                    $this->assertStringContainsString(
                        'organisation_id',
                        $sourceCode,
                        "IDOR LEAK: {$className} valideert '{$foreignKey}' zonder te controleren op 'organisation_id'!"
                    );
                }
            }
        }
    }

    /**
     * 4. Alle portaal-routes (GET zonder verplichte parameters) MOETEN gasten weigeren (redirect naar login).
     */
    public function test_all_portal_get_routes_require_authentication(): void
    {
        $prefix = trim((string) config('backpack.base.route_prefix', 'portal'), '/');
        $publicAuthPaths = [
            $prefix . '/login',
            $prefix . '/register',
            $prefix . '/password/reset',
            $prefix . '/password/email',
        ];

        foreach (Route::getRoutes() as $route) {
            $uri = ltrim($route->uri(), '/');

            if (!str_starts_with($uri, $prefix . '/') || !in_array('GET', $route->methods(), true)) {
                continue;
            }

            if (in_array($uri, $publicAuthPaths, true) || str_contains($uri, '{')) {
                continue;
            }

            $response = $this->get('/' . $uri);
            $this->assertTrue(
                in_array($response->getStatusCode(), [302, 401, 403], true),
                "SECURITY LEAK: Portaalroute '/{$uri}' is toegankelijk zonder inloggen (status {$response->getStatusCode()})!"
            );
        }
    }
}
