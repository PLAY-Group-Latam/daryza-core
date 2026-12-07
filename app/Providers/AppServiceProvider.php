<?php

namespace App\Providers;

use App\Listeners\Security\AuthEventSubscriber;
use App\Models\Blogs\Blog;
use App\Models\Distributors\Distributor;
use App\Models\Distributors\MapPinSetting;
use App\Models\Products\Brand;
use App\Models\Products\BusinessLine;
use App\Models\Products\DynamicCategory;
// 1. Importamos los nuevos modelos y observers de Distribuidores
use App\Models\Products\Product;
use App\Models\Products\ProductCategory;
use App\Models\Products\ProductPack;
use App\Models\Products\ProductVariant;
use App\Models\User;
use App\Observers\Api\BlogObserver;
use App\Observers\Api\Distributors\DistributorObserver;
use App\Observers\Api\Distributors\MapPinSettingObserver;
use App\Observers\Api\FilterProduct\BrandObserver;
use App\Observers\Api\FilterProduct\BusinessLineObserver;
use App\Observers\Api\FilterProduct\DynamicCategoryObserver;
use App\Observers\Api\FilterProduct\ProductCategoryObserver as ApiProductCategoryObserver;
use App\Observers\Api\NavigationObserver;
use App\Observers\Api\Products\InventoryLowStockObserver;
use App\Observers\Api\Products\PackLowStockObserver;
use App\Observers\Web\Product\ProductCategoryObserver;
use App\Observers\Web\Product\ProductObserver;
use App\Observers\Web\Product\ProductPackObserver;
use App\Observers\Web\Product\ProductVariantObserver;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if (config('app.env') === 'production') {
            URL::forceScheme('https');
        }

        // REQ-02 IAM-07: un único Gate para todo el admin. Hoy deja pasar a cualquier usuario activo;
        // cuando haya roles, solo cambia esta función.
        Gate::define('admin.access', fn (User $user) => (bool) $user->is_active);

        // REQ-02 IAM-05: política de contraseñas para todo el admin.
        Password::defaults(fn () => Password::min(12)
            ->letters()
            ->mixedCase()
            ->numbers()
            ->uncompromised());

        // REQ-02 IAM-12: 5 envíos por minuto por IP en cada formulario público.
        RateLimiter::for('public-forms', fn (Request $request) => Limit::perMinute(5)
            ->by($request->route()?->uri().'|'.$request->ip())
            ->response(fn () => response()->json([
                'success' => false,
                'message' => 'Has enviado demasiados formularios. Espera un minuto e inténtalo de nuevo.',
            ], 429)));

        // REQ-02 IAM-03 / IAM-09: auditoría de accesos y marca de MFA superado.
        Event::subscribe(AuthEventSubscriber::class);

        Product::observe(ProductObserver::class);
        ProductPack::observe(ProductPackObserver::class);
        ProductCategory::observe(ProductCategoryObserver::class);
        ProductVariant::observe(ProductVariantObserver::class);

        // Observers para la API de filtros de productos CACHE
        ProductCategory::observe(ApiProductCategoryObserver::class);
        DynamicCategory::observe(DynamicCategoryObserver::class);
        BusinessLine::observe(BusinessLineObserver::class);
        Brand::observe(BrandObserver::class);
        Product::observe(NavigationObserver::class);
        ProductCategory::observe(NavigationObserver::class);
        ProductPack::observe(NavigationObserver::class);
        ProductVariant::observe(NavigationObserver::class);
        DynamicCategory::observe(NavigationObserver::class);
        ProductVariant::observe(InventoryLowStockObserver::class);
        ProductPack::observe(PackLowStockObserver::class);

        // 2. Registramos los observers de Distribuidores para la caché de Redis
        Distributor::observe(DistributorObserver::class);
        MapPinSetting::observe(MapPinSettingObserver::class);

        // Blogs para la caché de Redis
        Blog::observe(BlogObserver::class);
    }
}
