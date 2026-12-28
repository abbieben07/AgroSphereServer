<?php

namespace App\Providers;

use App\Models\Activity;
use App\Models\Agriculture;
use App\Models\Auditor;
use App\Models\Authorization;
use App\Models\Bill;
use App\Models\Boat;
use App\Models\Boiler;
use App\Models\Broker;
use App\Models\Burning;
use App\Models\Catalog;
use App\Models\Cement;
use App\Models\Certificate;
use App\Models\Combustor;
use App\Models\Company;
use App\Models\Cooking;
use App\Models\Credit;
use App\Models\Effluent;
use App\Models\Entry;
use App\Models\Extinguisher;
use App\Models\Factor;
use App\Models\Fee;
use App\Models\Furnace;
use App\Models\Gas;
use App\Models\Generator;
use App\Models\Grid;
use App\Models\Invite;
use App\Models\Kiln;
use App\Models\Media;
use App\Models\Message;
use App\Models\Methodology;
use App\Models\Offer;
use App\Models\Partner;
use App\Models\Project;
use App\Models\Refinery;
use App\Models\Sale;
use App\Models\Sector;
use App\Models\Segment;
use App\Models\Site;
use App\Models\Ticket;
use App\Models\Trade;
use App\Models\Transaction;
use App\Models\User;
use App\Models\Waste;
use App\Models\Water;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\Support\Providers\RouteServiceProvider as ServiceProvider;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;

class RouteServiceProvider extends ServiceProvider
{
    public const HOME = "/";

    /**
     * The controller namespace for the application.
     *
     * When present, controller route declarations will automatically be prefixed with this namespace.
     *
     * @var string|null
     */
    // protected $namespace = "App\\Http\\Controllers";

    /**
     * Define your route model bindings, pattern filters, etc.
     *
     * @return void
     */
    public function boot()
    {
        parent::boot();

        $this->configureRateLimiting();

        Route::model("media", Media::class);

        Route::model("user", User::class);
        Route::model("notification", DatabaseNotification::class);
        Route::model("invite", Invite::class);
        Route::model("company", Company::class);
        Route::model("auditor", Auditor::class);
        Route::model("broker", Broker::class);
        Route::model("sector", Sector::class);
        Route::model("segment", Segment::class);
        Route::model("fee", Fee::class);

        Route::model("certificate", Certificate::class);
        Route::model("bill", Bill::class);
        Route::model("transaction", Transaction::class);
        Route::model("factor", Factor::class);
        Route::model("ticket", Ticket::class);
        Route::model("message", Message::class);

        Route::model("activity", Activity::class);

        Route::model("catalog", Catalog::class);
        Route::model("entry", Entry::class);
        Route::model("boat", Boat::class);
        Route::model("gas", Gas::class);
        Route::model("extinguisher", Extinguisher::class);
        Route::model("agriculture", Agriculture::class);
        Route::model("burning", Burning::class);
        Route::model("boiler", Boiler::class);
        Route::model("combustor", Combustor::class);
        Route::model("cooking", Cooking::class);
        Route::model("furnace", Furnace::class);
        Route::model("kiln", Kiln::class);
        Route::model("effluent", Effluent::class);
        Route::model("waste", Waste::class);
        Route::model("generator", Generator::class);
        Route::model("water", Water::class);
        Route::model("grid", Grid::class);
        Route::model("cement", Cement::class);
        Route::model("refinery", Refinery::class);

        // Coefficient and Constant models have been removed
        Route::model("factor", Factor::class);

        Route::model("project", Project::class);
        Route::model("site", Site::class);
        Route::model("methodology", Methodology::class);
        Route::model("partner", Partner::class);
        Route::model("authorization", Authorization::class);

        Route::model("notification", DatabaseNotification::class);

        Route::model("sale", Sale::class);
        Route::model("trade", Trade::class);
        Route::model("offer", Offer::class);
        Route::model("credit", Credit::class);
    }

    public function register()
    {
        parent::register();
    }

    /**
     * Configure the rate limiters for the application.
     *
     * @return void
     */
    protected function configureRateLimiting()
    {
        $rate = $this->app->environment("docs") ? 1000 : 60;
        RateLimiter::for("api", fn (Request $request) => Limit::perMinute($rate)->by(optional($request->user())->id ?: $request->ip()));
    }
}
