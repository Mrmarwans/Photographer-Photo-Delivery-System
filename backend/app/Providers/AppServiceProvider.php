<?php

namespace App\Providers;

use App\Models\Customer;
use App\Models\Gallery;
use App\Models\Photo;
use App\Models\Project;
use App\Policies\CustomerPolicy;
use App\Policies\GalleryPolicy;
use App\Policies\PhotoPolicy;
use App\Policies\ProjectPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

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
        Gate::policy(Customer::class, CustomerPolicy::class);
        Gate::policy(Project::class, ProjectPolicy::class);
        Gate::policy(Gallery::class, GalleryPolicy::class);
        Gate::policy(Photo::class, PhotoPolicy::class);
    }
}
