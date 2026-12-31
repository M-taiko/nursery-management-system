<?php

namespace App\Providers;

use App\Models\Child;
use App\Models\ChildPhoto;
use App\Models\DailyEvaluation;
use App\Models\FeeInvoice;
use App\Models\BehaviorRecord;
use App\Policies\BehaviorRecordPolicy;
use App\Policies\ChildPhotoPolicy;
use App\Policies\ChildPolicy;
use App\Policies\DailyEvaluationPolicy;
use App\Policies\FeeInvoicePolicy;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    protected $policies = [
        Child::class => ChildPolicy::class,
        DailyEvaluation::class => DailyEvaluationPolicy::class,
        ChildPhoto::class => ChildPhotoPolicy::class,
        FeeInvoice::class => FeeInvoicePolicy::class,
        BehaviorRecord::class => BehaviorRecordPolicy::class,
    ];

    public function register(): void
    {
        $this->app->singleton(\App\Tenancy\TenantContext::class);
    }

    public function boot(): void
    {
        // One month before 31 December is 30 November, not 1 December: without this, month
        // lists, charts and billing periods repeat one month and skip another at month ends.
        Date::useMonthsOverflow(false);

        foreach ($this->policies as $model => $policy) {
            Gate::policy($model, $policy);
        }

        // Platform owners pass every gate; they still see only what they query.
        Gate::before(fn ($user, string $ability) => $user->is_super_admin ? true : null);

        Paginator::defaultView('pagination::zad');
        Paginator::defaultSimpleView('pagination::zad');
    }
}
