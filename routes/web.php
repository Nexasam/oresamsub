<?php

use App\Http\Controllers\AddonController;
use App\Http\Controllers\AdminMaintenanceController;
use App\Http\Controllers\ApiAccessController;
use App\Http\Controllers\AffiliateFinanceController;
use App\Http\Controllers\Api\v1\VendorUsersApi\WhatsappWebhookController;
use App\Http\Controllers\AutomationProductPlanController;
use App\Http\Controllers\AdminSettingsController;
use App\Http\Controllers\AirtimeController;
use App\Http\Controllers\AnnouncementsController;
use App\Http\Controllers\AutomationController;
use App\Http\Controllers\AutomationWalletFundingController;
use App\Http\Controllers\AutomationKeyController;
use App\Http\Controllers\AirtimeToCashController;
use App\Http\Controllers\BulkDataPlanController;
use App\Http\Controllers\BonusController;
use App\Http\Controllers\BusinessProfitController;
use App\Http\Controllers\CableSubscriptionController;
use App\Http\Controllers\CommissionsController;
use App\Http\Controllers\CouponCodesController;
use App\Http\Controllers\CrystalPayController;
use App\Http\Controllers\DailyCustomerFollowupController;
use App\Http\Controllers\DataController;
use App\Http\Controllers\DynamicAccountsController;
use App\Http\Controllers\ElectricitySubscriptionController;
use App\Http\Controllers\InertiaDashboardController;
use App\Http\Controllers\InertiaLoginController;
use App\Http\Controllers\MarkNetworkRestoredNoticeSeenController;
use App\Http\Controllers\MarketersController;
use App\Http\Controllers\MarketingGuideController;
use App\Http\Controllers\MobilePreviewDownloadController;
use App\Http\Controllers\MultilanguageController;
use App\Http\Controllers\NetworkController;
use App\Http\Controllers\PlanProfitSettingsController;
use App\Http\Controllers\PriceChangeController;
use App\Http\Controllers\PrivacyController;
use App\Http\Controllers\ProductCategoryController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProductPlanCategoryController;
use App\Http\Controllers\ProductPlanController;
use App\Http\Controllers\ProductPlanCustomPricingController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\QuickToolController;
use App\Http\Controllers\ReprocessTransactionController;
use App\Http\Controllers\ResellerPlanController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\AccountOfficerController;
use App\Http\Controllers\Admin\StandaloneWebsiteController;
use App\Http\Controllers\Admin\StandaloneFeatureController;
use App\Http\Controllers\Admin\AirtelGiftingPlanImportController;
use App\Http\Controllers\Admin\AirtelSmePlanImportController;
use App\Http\Controllers\Admin\MarketingLeadController;
use App\Http\Controllers\Admin\MobilePushCampaignController;
use App\Http\Controllers\Admin\UssdGatewayController;
use App\Http\Controllers\Admin\WhatsappMessageController;
use App\Http\Controllers\Admin\SalesReportController;
use App\Http\Controllers\Template2Controller;
use App\Http\Controllers\TelecomAbodePlansController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\UniqueProductPlansController;
use App\Http\Controllers\UserApiAccessController;
use App\Http\Controllers\UserAutomationController;
use App\Http\Controllers\UserDashboardController;
use App\Http\Controllers\UsersController;
use App\Http\Controllers\UserSettingsController;
use App\Http\Controllers\UserVerificationController;
use App\Http\Controllers\VirtualAccountsController;
use App\Http\Controllers\WalletFundingPromoController;
use App\Http\Controllers\WalletLogsController;
use App\Http\Controllers\WalletsController;
use App\Http\Middleware\RoleAssess;
use App\Http\Services\PlansProfitSettingsService;
use App\Http\Services\UniqueProductPlansService;
use App\Models\AdminColorSetting;
use App\Models\LandingPagesSetting;
use App\Models\PlanProfitSetting;
use App\Models\ProductPlan;
use App\Models\SiteImage;
use App\Models\SiteTemplate;
use App\Models\Transaction;
use App\Models\UniqueProductPlan;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Session;
use Inertia\Inertia;
use Rap2hpoutre\LaravelLogViewer\LogViewerController;
use App\Http\Controllers\Api\v1\VendorUsersApi\MegaWhatsappWebhookController;
use App\Http\Controllers\AirtelPaymentOptionsResearchController;
use App\Http\Controllers\GloAuthResearchController;

Route::middleware(['auth', 'verified', 'standalone_admin'])->prefix('admin/standalones')->name('admin.standalones.')->group(function () {
    Route::get('/', [StandaloneWebsiteController::class, 'index'])->name('index');
    Route::get('/create', [StandaloneWebsiteController::class, 'create'])->name('create');
    Route::post('/', [StandaloneWebsiteController::class, 'store'])->name('store');
    Route::get('/features', [StandaloneFeatureController::class, 'index'])->name('features.index');
    Route::post('/features', [StandaloneFeatureController::class, 'store'])->name('features.store');
    Route::put('/features/{feature}', [StandaloneFeatureController::class, 'update'])->name('features.update');
    Route::get('/{standaloneWebsite}/credentials', [StandaloneWebsiteController::class, 'credentials'])->name('credentials');
    Route::get('/{standaloneWebsite}', [StandaloneWebsiteController::class, 'show'])->name('show');
    Route::put('/{standaloneWebsite}/status', [StandaloneWebsiteController::class, 'status'])->name('status');
    Route::put('/{standaloneWebsite}/price-level', [StandaloneWebsiteController::class, 'priceLevel'])->name('price-level');
    Route::post('/{standaloneWebsite}/rotate-api-token', [StandaloneWebsiteController::class, 'rotateApiToken'])->name('rotate-api-token');
});


   
//test ui
Route::get('/testui', function () {
    return view('welcome2');
})->name('testui');

if (app()->environment('local')) {
    Route::get('/api-research/airtel/payment-options', [AirtelPaymentOptionsResearchController::class, 'index']);
    Route::post('/api-research/airtel/payment-options', [AirtelPaymentOptionsResearchController::class, 'send'])
        ->middleware('throttle:10,1');
    Route::post('/api-research/airtel/purchase', [AirtelPaymentOptionsResearchController::class, 'purchase'])
        ->middleware('throttle:2,1');
    Route::get('/api-research/glo/auth-refresh', [GloAuthResearchController::class, 'index']);
    Route::post('/api-research/glo/auth-refresh', [GloAuthResearchController::class, 'probe'])
        ->middleware('throttle:3,1');
}


/////////////////LATER: FILAMENT IS THE NEW ADMIN UI 
/////NEW ADMIN UI 


// Inertia routes
Route::get('/login', [InertiaLoginController::class, 'create'])->name('login');
Route::post('/login', [InertiaLoginController::class, 'store'])->name('inertia.login.store');
Route::view('/privacy-policy', 'legal.privacy')->name('privacy.policy');
Route::view('/terms', 'legal.terms')->name('terms');
Route::view('/account-deletion', 'legal.account-deletion')->name('account.deletion');
Route::view('/developers', 'developers.index')->name('developers.index');
Route::get('/whatsapp/update-config/{phone_number_id}/{token}', [WhatsappWebhookController::class, 'updateConfig'])
    ->name('whatsapp.config');
Route::get('/whatsapp/ore/update-config/{phone_number_id}/{token}', [WhatsappWebhookController::class, 'updateOreConfig'])
    ->name('whatsapp.ore.config');




// WE ARE REVAMPING
// WE ARE REVAMPING
// WE ARE REVAMPING
// WE ARE REVAMPING
// WE ARE REVAMPING
// WE ARE REVAMPING
// WE ARE REVAMPING
// WE ARE REVAMPING
// WE ARE REVAMPING
// WE ARE REVAMPING
// WE ARE REVAMPING



// STRICTLY FOR MEGA-SUB - WE'LL TRANSFER LATER:

Route::post(
    '/whatsapp/webhook',
    [MegaWhatsappWebhookController::class, 'webhook']
);




Route::get('oresamsub/newlanding', fn () => view('oresamsub.landing.new'))->name('ore.landing');
Route::get('oresamsub/register', fn () => view('oresamsub.auth.register'))->name('ore.register');
            
Route::middleware(['set_locale'])->group(function () {


            Route::get('/dashboard', [UserDashboardController::class, 'index'])
            ->middleware('auth')
            ->name('dashboard');  #checked

            Route::post('/dashboard/network-restored-notices/seen', MarkNetworkRestoredNoticeSeenController::class)
            ->middleware('auth')
            ->name('dashboard.network_restored_notices.seen');

            Route::get('/mobile-preview/android/download', MobilePreviewDownloadController::class)
                ->middleware(['auth', 'verified', 'throttle:10,1'])
                ->name('mobile.preview.android.download');

            Route::post('/bonuses/transfer-to-main-wallet', [BonusController::class, 'convertWallet'])
                ->middleware(['auth', 'verified'])
                ->name('bonuses.convert');

            Route::get('/pricing', [InertiaDashboardController::class, 'pricing'])
                ->middleware(['auth', 'verified'])
                ->name('inertia.pricing.index');

            Route::get('set_pin', fn () => Inertia::render('SetPin'))
                ->middleware(['auth', 'verified'])
                ->name('ore.set_pin');
           
            Route::middleware(['auth','verified','admin'])->get('/profit', BusinessProfitController::class)->name('admin.profit.index');


            // ORESAMSUB WEBPWA V1: ROUTES (wrapped in auth middleware)
            Route::middleware(['auth','set_transaction_pin'])->group(function () {

                Route::get('/user/top-favorite-data', [ProductPlanController::class, 'topFavoriteData'])->name('user.favorite_data');


                Route::post('/transactions/buy-again', [TransactionController::class, 'buyAgain'])
                ->name('transactions.buyAgain');
                
                //   INERTIAJS
                Route::get('/data', [InertiaDashboardController::class, 'data'])->name('inertia.data.index');   
                Route::get('/airtime', [InertiaDashboardController::class, 'airtime'])->name('inertia.airtime.index');   
                Route::get('/airtime-to-cash', [AirtimeToCashController::class, 'index'])->name('airtime-to-cash.index');
                Route::post('/airtime-to-cash', [AirtimeToCashController::class, 'store'])->name('airtime-to-cash.store');
                Route::get('/cable', [InertiaDashboardController::class, 'cable'])->name('inertia.cable.index');   
                Route::get('/electricity', [InertiaDashboardController::class, 'electricity'])->name('inertia.electricity.index');   
                Route::get('/virtual-accounts', [InertiaDashboardController::class, 'virtual_accounts'])->name('inertia.virtual_accounts.index');   
                Route::get('/transactions', [InertiaDashboardController::class, 'transactions'])->name('inertia.transactions.index');   
        
                Route::get('oresamsub/airtime', function () {
                    $data['networks'] = App\Models\Network::get();
                    return view('oresamsub.pages.airtime')->with($data);
                })->name('ore.airtime');

                Route::get('oresamsub/transactions', function () {
                    $data['transactions'] = App\Models\Transaction::with(relations: 'product_plan')->where('user_id',auth()->id())->limit(200)->latest()->get();
                    return view('oresamsub.pages.transactions')->with($data);
                })->name('ore.transactions');

                Route::post('oresamsub/airtime/submit', fn () => view('oresamsub.pages.airtime.submit'))->name('ore.airtime.submit');

                Route::get('oresamsub/data', function () {
                    $data['networks'] = App\Models\Network::get();
                    return view('oresamsub.pages.data')->with($data);
                })->name('ore.data');


                Route::get('oresamsub/datav2', function () {
                    $data['networks'] = App\Models\Network::get();
                    return view('oresamsub.pages.datav2')->with($data);
                })->name('ore.datav2');

                Route::post('oresamsub/data/submit', fn () => view('oresamsub.pages.data.submit'))->name('ore.data.submit');

                Route::get('oresamsub/cable', function () {
                    $product = App\Models\Product::select('id')->where('slug', 'cable_subscription')->first();
                    $product_plan_categories = App\Models\ProductPlanCategory::select('id','product_plan_category_name')->where('product_id', $product->id)->get();
                    $data['product'] = $product;
                    $data['product_plan_categories'] = $product_plan_categories;
                    return view('oresamsub.pages.cable')->with($data);
                })->name('ore.cable');

                Route::get('oresamsub/install-app', function () {
                    return view('oresamsub.pages.install_app');
                })->name('ore.install_app');

                Route::get('oresamsub/electricity', function () {
                    $product = App\Models\Product::select('id')->where('slug', 'utility_bills')->first();
                    $product_plan_categories = App\Models\ProductPlanCategory::select('id','product_plan_category_name')->where('product_id', $product->id)->get();
                    $data['product'] = $product;
                    $data['product_plan_categories'] = $product_plan_categories;
                    return view('oresamsub.pages.electricity')->with($data);
                })->name('ore.electricity');

                Route::get('oresamsub/virtual-accts', function () {
                    $virtualccts = App\Models\UserVirtualAccount::select('id','bank_name','account_name','account_number')
                        ->xixapay()
                        ->where('user_id',auth()->id())
                        ->get();
                    $data['virtualccts'] = $virtualccts;
                    // dd($data);
                    return view('oresamsub.pages.virtual_accounts')->with($data);
                })->name('ore.virtual_accounts');


                ///STRICTLY MARKETERS 
                 Route::middleware(['marketer'])->group(function () {
                    Route::get('/marketer/dashboard', [MarketersController::class, 'index'])->name('marketer.dashboard');
                    Route::get('/marketer/stats', [MarketersController::class, 'stats'])->name('marketer.stats'); // AJAX
                    Route::get('/marketing/customer-conversion-guide.pdf', [MarketingGuideController::class, 'download'])
                        ->name('marketing.customer-conversion-guide');
                });


             
            });

            //privacy controller
            Route::get('privacy/index', [PrivacyController::class, 'index']);


            // migration tools
            // Route::get('migrate_users', [MigrationController::class, 'migrate_users']);
            // Route::get('migrate_accounts', [MigrationController::class, 'migrate_accounts']);


            Route::get('logs', [LogViewerController::class, 'index']);

            //language transslation: yoruba, igbo, hausa

            Route::get('/lang/{locale}', function ($locale) {
                // Sanitize and validate locale
                $supportedLocales = ['en', 'yo', 'ig', 'ha'];

                if (in_array($locale, $supportedLocales)) {
                    Session::put('locale', $locale);
                    App::setLocale($locale); // Optional: Immediate effect in this request
                } else {
                    abort(400, 'Unsupported language');
                }

                return redirect()->back();
            })->name('lang.switch');

 


            //clear browser cache
            Route::get('/clear-cache', function() {
                Artisan::call('cache:clear');
                return redirect()->route('login');
            })->name('artisan.clear_cache');



            Route::get('/unique-plans', function (): array {
                //fetch unique plans: network, size, validity
                $productplans = ProductPlan::all();


                $checkunique = UniqueProductPlan::latest()->first();
                $lastkey = $checkunique->api_id ?? 0;
                $nextcount = $lastkey + 5;

                foreach($productplans as $key=>$productplan){
                    $size = $productplan->data_size_in_mb;
                    $validity = $productplan->validity_in_days;
                    $network_id = $productplan->product_plan_category->network->id ?? 'nil';
                    $network_name = $productplan->product_plan_category->network->network_name ?? 'nil';
                    $product_slug = $productplan->product_plan_category->product->slug;
                    $product_id = $productplan->product_plan_category->product->id;
                    $cost_price = $productplan->cost_price;
                    $is_social = $productplan->is_social;
                    if($product_slug == 'data'){
                   
                        $checkunique_plan = UniqueProductPlan::where('network_id',$network_id)
                        ->where('product_id',$product_id)
                        ->where('validity_in_days',$validity)
                        ->where('data_size_in_mb',$size)
                        ->where('is_social',$is_social)
                        ->first(); 

                        if(! $checkunique_plan){
                            $dataup['api_id'] = $nextcount;
                            $dataup['product_plan_name'] = $productplan->product_plan_name;
                            $dataup['data_size_in_mb'] = $size;
                            $dataup['validity_in_days'] = $validity;
                            $dataup['network_id'] = $network_id;
                            $dataup['product_id'] = $product_id;
                            $dataup['cost_price'] = $productplan->cost_price;
                            $dataup['price_1'] = $productplan->cost_price + 100;
                            $dataup['price_2'] = $productplan->cost_price + 95;
                            $dataup['price_3'] = $productplan->cost_price + 90;
                            $dataup['price_4'] = $productplan->cost_price + 85;
                            $dataup['price_5'] = $productplan->cost_price + 80;
                            $dataup['price_6'] = $productplan->cost_price + 75;
                            $dataup['price_7'] = $productplan->cost_price + 70;
                            $dataup['price_8'] = $productplan->cost_price + 65;
                            $dataup['price_9'] = $productplan->cost_price + 60;
                            $dataup['price_10'] = $productplan->cost_price + 55;
                            $dataup['price_11'] = $productplan->cost_price + 50;
                            $dataup['price_12'] = $productplan->cost_price + 45;
                            UniqueProductPlan::create($dataup);
                    
                        }else{

                            //exists..UPDATE
                            if($cost_price > $checkunique_plan->cost_price){
                               
                            }else{
                                $cost_price = $checkunique_plan->cost_price;
                            }

                            $dataupp['cost_price'] = $cost_price;
                            $dataupp['price_1'] = $cost_price + 100;
                            $dataupp['price_2'] = $cost_price + 95;
                            $dataupp['price_3'] = $cost_price + 90;
                            $dataupp['price_4'] = $cost_price + 85;
                            $dataupp['price_5'] = $cost_price + 80;
                            $dataupp['price_6'] = $cost_price + 75;
                            $dataupp['price_7'] = $cost_price + 70;
                            $dataupp['price_8'] = $cost_price + 65;
                            $dataupp['price_9'] = $cost_price + 60;
                            $dataupp['price_10'] = $cost_price + 55;
                            $dataupp['price_11'] = $cost_price + 50;
                            $dataupp['price_12'] = $cost_price + 45;
                            UniqueProductPlan::where('id',$checkunique_plan->id)->update($dataupp);

                        
                        }
                    }

                    $nextcount++;
                }


                return [
                    'message' => 'success'
                ];
                // return $dataup;
                // dd('test');
            });

            Route::get('/plans-profit-settings', function (): array {
                //fetch unique plans: network, size, validity
                $productplans = ProductPlan::all();

                foreach($productplans as $key=>$productplan){
                    $size = $productplan->data_size_in_mb;
                    $validity = $productplan->validity_in_days;
                    $network_id = $productplan->product_plan_category->network->id ?? 'nil';
                    $network_name = $productplan->product_plan_category->network->network_name ?? 'nil';
                    $product_slug = $productplan->product_plan_category->product->slug;
                    $product_id = $productplan->product_plan_category->product->id;
                    $cost_price = $productplan->cost_price;
                    $is_social = $productplan->is_social;
                    if($product_slug == 'data'){
                   
                        $profit_setting = PlanProfitSetting::where('network_id',$network_id)
                        ->where('product_id',$product_id)
                        ->where('validity_in_days',$validity)
                        ->where('data_size_in_mb',$size)
                        // ->where('is_social',$is_social)
                        ->first(); 

                        if(! $profit_setting){
                            // $dataup['api_id'] = $nextcount;
                            $dataup['data_size_in_mb'] = $size;
                            $dataup['validity_in_days'] = $validity;
                            $dataup['network_id'] = $network_id;
                            $dataup['product_id'] = $product_id;
                            $dataup['lowest_cost_price'] = $productplan->cost_price;
                            $dataup['profit_1'] = 100;
                            $dataup['profit_2'] = 75;
                            $dataup['profit_3'] = 50;
                            $dataup['profit_4'] = 40;
                            $dataup['profit_5'] = 30;
                            $dataup['profit_6'] = 25;
                            $dataup['profit_7'] = 20;
                            $dataup['profit_8'] = 15;
                            $dataup['profit_9'] = 14;
                            $dataup['profit_10'] = 10;
                            $dataup['profit_11'] = 7;
                            $dataup['profit_12'] = 5;
                            PlanProfitSetting::create($dataup);
                    
                        }
                    }

                    // $nextcount++;
                }


                return [
                    'message' => 'success'
                ];
                // return $dataup;
                // dd('test');
            });

            Route::get('/populate-user-token', function (): array {
                $users = User::all();
                foreach($users as $user){
                    $token = hash('sha1', $user->id . Illuminate\Support\Str::random(40) . time());
                    if($user->api_token == NULL){
                        $user->update([
                            'api_token' => $token
                        ]);
                    }
                    
                }
                return [
                    'completed' => 1
                ];
            });

            Route::get('/populate-plans-api-id', function (): array {
                return DB::transaction(function (): array {
                    $lastApiId = ProductPlan::query()
                        ->whereNotNull('api_id')
                        ->where('api_id', '!=', '')
                        ->lockForUpdate()
                        ->pluck('api_id')
                        ->filter(fn ($apiId): bool => ctype_digit((string) $apiId))
                        ->map(fn ($apiId): int => (int) $apiId)
                        ->max();

                    $nextapiid = ((int) $lastApiId) + 1;

                    $updated = 0;

                    ProductPlan::query()
                        ->where(fn ($query) => $query->whereNull('api_id')->orWhere('api_id', ''))
                        ->lockForUpdate()
                        ->orderBy('created_at')
                        ->orderBy('id')
                        ->get()
                        ->each(function (ProductPlan $plan) use (&$nextapiid, &$updated): void {
                        while (ProductPlan::query()->where('api_id', (string) $nextapiid)->exists()) {
                            $nextapiid++;
                        }

                        $plan->update([
                            'api_id' => (string) $nextapiid,
                        ]);

                        $updated++;
                        $nextapiid++;
                    });

                    return [
                        'completed' => 1,
                        'updated' => $updated,
                        'next_api_id' => $nextapiid,
                    ];
                });
            });

            

            Route::get('/getsp', function (): array {
                $getsp = (new PlansProfitSettingsService())->getSellingPriceForCustomer();
                return $getsp;
            });

            Route::get('/update-product-plans', function (): array {
                $updat = (new UniqueProductPlansService())->updateUniqueIdsInProductPlan();
                return $updat;
            });

            Route::get('/test', function (): array {
    
              dd('test');
                
            });



            Route::get('/delete_user_account', function () {
                return view('auth.delete_account');
            })->name('account.deactivate');

            //NEW LANDING
            Route::get('/', function () {
                $data = [];

                SiteImage::query()->get()->each(function (SiteImage $image) use (&$data) {
                    $data[$image->image_category] = $image->image_name;
                });

                LandingPagesSetting::query()->get()->each(function (LandingPagesSetting $setting) use (&$data) {
                    $data[$setting->field_name] = $setting->field_details;
                });

                AdminColorSetting::query()->get()->each(function (AdminColorSetting $color) use (&$data) {
                    $data[$color->color_name] = $color->color_value;
                });

                $purchaseCounts = Transaction::query()
                    ->selectRaw('product_plan_id, COUNT(*) as purchase_count')
                    ->where('status', 1)
                    ->whereNotNull('product_plan_id')
                    ->groupBy('product_plan_id');

                $data['featured_plans'] = ProductPlan::query()
                    ->joinSub($purchaseCounts, 'purchase_counts', function ($join) {
                        $join->on('product_plans.id', '=', 'purchase_counts.product_plan_id');
                    })
                    ->with(['product_plan_category.product', 'product_plan_category.network'])
                    ->select('product_plans.*')
                    ->addSelect('purchase_counts.purchase_count')
                    ->where('visibility', '1')
                    ->whereHas('product_plan_category.product', function ($query) {
                        $query->where('slug', 'data');
                    })
                    ->orderByDesc('purchase_counts.purchase_count')
                    ->limit(10)
                    ->get();

                return view('landing.new', $data);
            })->name('landing.new');

            Route::get('/landing-old', function () {
          
                //get template name:
                $data = [];
                    $site_images_data = SiteImage::get();
                    if(count($site_images_data) > 0){
                        foreach($site_images_data as $site_image){
                            $data[$site_image->image_category] = $site_image->image_name;
                        }
                    }
                             
                
                    $landing_data = LandingPagesSetting::get();
                    // dd($landing_data);
                    foreach($landing_data as $landing_component){
                        $data[$landing_component->field_name] = $landing_component->field_details;
                    }
                
                    // dd($data);
                    $site_colors = AdminColorSetting::get();
                    foreach($site_colors as $site_color){
                        if($site_color->color_name == 'site_landing_analytics_color'){
                            $data['site_landing_analytics_color_r'] = explode(', ',$site_color->color_value)[0];
                            $data['site_landing_analytics_color_g'] = explode(', ',$site_color->color_value)[1];
                            $data['site_landing_analytics_color_b'] = explode(', ',$site_color->color_value)[2];
                        }else if($site_color->color_name == 'admin_site_color'){
                            $data['admin_site_color_r'] = explode(', ',$site_color->color_value)[0];
                            $data['admin_site_color_g'] = explode(', ',$site_color->color_value)[1];
                            $data['admin_site_color_b'] = explode(', ',$site_color->color_value)[2];
                        }else if($site_color->color_name == 'site_landing_review_color'){
                            $data['site_landing_review_color_r'] = explode(', ',$site_color->color_value)[0];
                            $data['site_landing_review_color_g'] = explode(', ',$site_color->color_value)[1];
                            $data['site_landing_review_color_b'] = explode(', ',$site_color->color_value)[2];
                        }     
                        else{
                            $data[$site_color->color_name] = $site_color->color_value;
                        }
                    }
                
                    // dd($data);
                    $product_plans = ProductPlan::get();
                    $data['product_plans'] = $product_plans;
                    


                    $template = SiteTemplate::first();
                    if(!$template || $template->template_name == 'template_1'){
                        return view('landing.index')->with($data);
                    }else{
                        //this is template 2 
                        return view('template2.index')->with($data);
                    }
            
                // dd($data);
            });

            Route::get('/access_denied', function () {
                return 'You are not authorized... <a href="'.route('login').'">Return back</a>';
            })->name('access_denied');


            Route::get('users/delete_user_account', [UsersController::class, 'delete_user_account'])->name('user.delete_user_account.index');
            Route::post('users/delete_user_account_action', [UsersController::class, 'delete_user_account_action'])->name('user.delete_user_account.action');
           
            Route::get('users_listing/{category}', [QuickToolController::class, 'users_listing'])->name('quicktool.users_listing');
            Route::get('users_listing_date/{date}', [QuickToolController::class, 'users_listing_date'])->name('quicktool.users_listing_date');


            // ADMIN STARTS HERE
            // ADMIN STARTS HERE
            // ADMIN STARTS HERE
            // ADMIN STARTS HERE
            // ADMIN STARTS HERE
            // ADMIN STARTS HERE
            // ADMIN STARTS HERE
            // ADMIN STARTS HERE
            // ADMIN STARTS HERE
            // Route::get('admin/users/create_user', function () {
            //     return view('admin.create_user');
            // })->name('admin.users.create');
            // // Route::get('/admin/users', function () {
            // //     return view('users');
            // // })->middleware(['auth', 'verified'])->name('admin.users');


            // Route::middleware(['auth', 'twofactor'])->group(function () {
            //     Route::get('verify/resend', [UserTwoFactorController::class, 'resend'])->name('verify.resend');
            //     Route::resource('verify', UserTwoFactorController::class)->only(['index', 'store']);
            // });

      

            //this will be adjusted later
            Route::get('product_plans/fetch_public_product_plans', [ProductPlanController::class, 'fetch_public_product_plans'])->name('fetch_public_product_plans');

            

            // COMMISSIONS
            Route::middleware(['auth','verified'])->get('commissions/index', [CommissionsController::class, 'index'])->name('commissions.index');
            Route::middleware(['auth','verified'])->get('commissions/fetch_commissions', [CommissionsController::class, 'fetch_commissions'])->name('user.commissions.fetch_commissions');

            Route::middleware(['auth','verified'])->get('admin/wallet_creditings/index', [WalletsController::class, 'wallet_creditings'])->name('wallet_creditings.index');

            // routes/web.php or routes/api.php
            Route::post('/commissions/transfer-to-wallet', [CommissionsController::class, 'transferToWallet'])
            ->name('commissions.transfer')
            ->middleware('auth');


              // COUPON CODES
              Route::middleware(['auth','verified','admin'])->get('coupon_codes/index', [CouponCodesController::class, 'index'])->name('admin.coupon_codes.index');
              Route::middleware(['auth','verified','admin'])->post('coupon_codes/store', [CouponCodesController::class, 'store'])->name('admin.coupon_codes.store');

             // TRANSLATION SETTINGS
             Route::middleware(['auth','verified','admin'])->get('translations/index', [MultilanguageController::class, 'index'])->name('admin.translations.index');
             Route::middleware(['auth','verified','admin'])->post('translations/store', [MultilanguageController::class, 'store'])->name('admin.translations.store');
             Route::middleware(['auth','verified','admin'])->post('translations/store_ajax', [MultilanguageController::class, 'store_ajax'])->name('admin.translations.store_ajax');
             Route::middleware(['auth','verified','admin'])->get('multilanguage/translation', [MultilanguageController::class, 'translation'])->name('multilanguage.translation');


             //customer follow up feature
             Route::middleware(['auth','verified','permission.any:followups.view_all,followups.view_assigned'])->get('admin/daily_customer_followup/index', [DailyCustomerFollowupController::class, 'index'])->name('admin.daily_customer_followup.index');
             Route::middleware(['auth','verified','permission:followups.log_call'])->post('admin/daily_customer_followup/{customer}/calls', [DailyCustomerFollowupController::class, 'storeCall'])->name('admin.daily_customer_followup.calls.store');
             Route::middleware(['auth','verified','super_admin'])->prefix('admin/account-officers')->group(function () {
                 Route::get('/', [AccountOfficerController::class, 'index'])->name('admin.account_officers.index');
                 Route::post('/', [AccountOfficerController::class, 'store'])->name('admin.account_officers.store');
                 Route::put('/', [AccountOfficerController::class, 'update'])->name('admin.account_officers.update');
                 Route::post('/allocate', [AccountOfficerController::class, 'allocate'])->name('admin.account_officers.allocate');
                 Route::post('/{profile}/redistribute', [AccountOfficerController::class, 'redistribute'])->name('admin.account_officers.redistribute');
             });


             // funding promo
             Route::middleware(['auth','verified','admin'])->get('wallet_funding_promo/index', [WalletFundingPromoController::class, 'index'])->name('admin.wallet_funding_promo.index');
             Route::middleware(['auth','verified','admin'])->post('wallet_funding_promo/store', [WalletFundingPromoController::class, 'store'])->name('admin.wallet_funding_promo.store');
             Route::middleware(['auth','verified','admin'])->get('user_wallet_funding_promo/index', [WalletFundingPromoController::class, 'index_user'])->name('admin.user_wallet_funding_promo.index');
             Route::middleware(['auth','verified','admin'])->post('user_wallet_funding_promo/store', [WalletFundingPromoController::class, 'store_user'])->name('admin.user_wallet_funding_promo.index_store');
             Route::middleware(['auth','verified','admin'])->post('user_wallet_funding_promo/update/{id}', [WalletFundingPromoController::class, 'update_user'])->name('admin.user_wallet_funding_promo.update_user');
             Route::middleware(['auth','verified','admin'])->get('admin/bonuses', [BonusController::class, 'index'])->name('admin.bonuses.index');
             Route::middleware(['auth','verified','admin'])->post('admin/bonuses', [BonusController::class, 'store'])->name('admin.bonuses.store');
             Route::middleware(['auth','verified','admin'])->put('admin/bonuses/{bonus}', [BonusController::class, 'update'])->name('admin.bonuses.update');
             Route::middleware(['auth','verified','admin'])->patch('admin/bonuses/{bonus}/toggle', [BonusController::class, 'toggle'])->name('admin.bonuses.toggle');
             Route::middleware(['auth','verified','admin'])->delete('admin/bonuses/{bonus}', [BonusController::class, 'destroy'])->name('admin.bonuses.destroy');
             Route::middleware(['auth','verified','admin'])->post('admin/bonus-logs/{log}/override', [BonusController::class, 'override'])->name('admin.bonus-logs.override');
             Route::middleware(['auth','verified','admin'])->get('admin/refunded-transactions-since-april', function () {
                 $from = now()->startOfYear()->addMonths(3)->startOfDay();
                 $to = now();
                 $transactions = Transaction::query()
                     ->with(['user:id,username,first_name,last_name,email,phone_number', 'product_plan:id,product_plan_name'])
                     ->where('status', '2')
                     ->whereBetween('updated_at', [$from, $to])
                     ->orderByDesc('updated_at')
                     ->get();
                 $refundedAmount = fn (Transaction $transaction): float => round(
                     is_numeric($transaction->discounted_amount) && (float) $transaction->discounted_amount > 0
                         ? (float) $transaction->discounted_amount
                         : (float) $transaction->amount,
                     2
                 );

                 $customers = $transactions->groupBy('user_id')->map(function ($items) use ($refundedAmount) {
                     $user = $items->first()->user;

                     return [
                         'customer_id' => $items->first()->user_id,
                         'username' => $user?->username,
                         'name' => trim(($user?->first_name ?? '').' '.($user?->last_name ?? '')),
                         'email' => $user?->email,
                         'phone_number' => $user?->phone_number,
                         'refunded_transactions' => $items->count(),
                         'total_refunded' => round($items->sum($refundedAmount), 2),
                         'affected_product_plan_ids' => $items->pluck('product_plan_id')->filter()->unique()->values(),
                     ];
                 })->values();

                 $productPlans = $transactions->groupBy('product_plan_id')->map(function ($items) use ($refundedAmount) {
                     $plan = $items->first()->product_plan;

                     return [
                         'product_plan_id' => $items->first()->product_plan_id,
                         'product_plan_name' => $plan?->product_plan_name,
                         'refunded_transactions' => $items->count(),
                         'affected_customers' => $items->pluck('user_id')->unique()->count(),
                         'total_refunded' => round($items->sum($refundedAmount), 2),
                     ];
                 })->values();

                 return response()->json([
                     'period' => ['from' => $from->toIso8601String(), 'to' => $to->toIso8601String()],
                     'summary' => [
                         'refunded_transactions' => $transactions->count(),
                         'affected_customers' => $customers->count(),
                         'affected_product_plans' => $productPlans->count(),
                         'total_refunded' => round($transactions->sum($refundedAmount), 2),
                     ],
                     'customers' => $customers,
                     'product_plans' => $productPlans,
                     'transactions' => $transactions->map(fn (Transaction $transaction) => [
                         'transaction_id' => $transaction->id,
                         'refunded_at' => $transaction->updated_at,
                         'refund_reason' => $transaction->refund_reason,
                         'category' => $transaction->transaction_category,
                         'refunded_amount' => $refundedAmount($transaction),
                         'customer_id' => $transaction->user_id,
                         'username' => $transaction->user?->username,
                         'customer_email' => $transaction->user?->email,
                         'customer_phone' => $transaction->user?->phone_number,
                         'product_plan_id' => $transaction->product_plan_id,
                         'product_plan_name' => $transaction->product_plan?->product_plan_name,
                     ])->values(),
                 ]);
             })->name('admin.refunded-transactions-since-april');
             Route::middleware(['auth','verified','admin'])->get('admin/affiliate-finance', [AffiliateFinanceController::class, 'index'])->name('admin.affiliate-finance.index');
             Route::middleware(['auth','verified','admin'])->post('admin/affiliate-finance/wallet-setting', [AffiliateFinanceController::class, 'saveWalletSetting'])->name('admin.affiliate-finance.wallet.save');
             Route::middleware(['auth','verified','admin'])->post('admin/affiliate-finance/upline-bonus', [AffiliateFinanceController::class, 'saveUplineBonus'])->name('admin.affiliate-finance.upline.save');
              
             //product plan custom pricing
             Route::middleware(['auth','verified','admin'])->get('product_plan_custom_pricing/index', [ProductPlanCustomPricingController::class, 'index'])->name('admin.product_plan_custom_pricing.index');
             Route::middleware(['auth','verified','admin'])->post('product_plan_custom_pricing/store', [ProductPlanCustomPricingController::class, 'store'])->name('admin.product_plan_custom_pricing.store');
             Route::middleware(['auth','verified','admin'])->put(
                '/product-plan-custom-pricing/{id}',
                [ProductPlanCustomPricingController::class, 'update']
            )->name('admin.product_plan_custom_pricing.update');

            Route::middleware(['auth','verified','admin'])->post(
                '/product-plans/{id}/duplicate',
                [ProductPlanController::class, 'duplicate']
            )->name('admin.product_plans.duplicate');
            Route::middleware(['auth','verified','admin'])->post(
                '/product-plans/populate-missing-api-ids',
                [ProductPlanController::class, 'populateMissingApiIds']
            )->name('admin.product_plans.populate_missing_api_ids');

            //ANNOUNCEMENT
            Route::middleware(['auth','verified','admin'])->get('announcements/index', [AnnouncementsController::class, 'index'])->name('admin.announcements.index');
            Route::middleware(['auth','verified','admin'])->post('announcements/store', [AnnouncementsController::class, 'store'])->name('admin.announcements.store');
            Route::middleware(['auth','verified','admin'])->post('announcements/update/{id}', [AnnouncementsController::class, 'update'])->name('admin.announcements.update');
            Route::middleware(['auth','verified','admin'])->post('announcements/network-issue-alert', [AnnouncementsController::class, 'updateNetworkIssueAlert'])->name('admin.announcements.network_issue_alert.update');

            Route::middleware(['auth','verified','admin'])->prefix('admin/mobile-push-campaigns')->name('admin.mobile_push_campaigns.')->group(function () {
                Route::get('/', [MobilePushCampaignController::class, 'index'])->name('index');
                Route::post('/', [MobilePushCampaignController::class, 'store'])->name('store');
            });

            Route::middleware(['auth','verified','admin'])->prefix('admin/ussd-gateway')->name('admin.ussd_gateway.')->group(function () {
                Route::get('/', [UssdGatewayController::class, 'index'])->name('index');
                Route::post('/devices', [UssdGatewayController::class, 'storeDevice'])->name('devices.store');
                Route::put('/devices/{device}', [UssdGatewayController::class, 'updateDevice'])->name('devices.update');
                Route::post('/devices/{device}/rotate-token', [UssdGatewayController::class, 'rotateToken'])->name('devices.rotate_token');
                Route::patch('/devices/{device}/toggle', [UssdGatewayController::class, 'toggleDevice'])->name('devices.toggle');
                Route::post('/devices/{device}/reset-pairing', [UssdGatewayController::class, 'resetPairing'])->name('devices.reset_pairing');
                Route::post('/batches', [UssdGatewayController::class, 'storeBatch'])->name('batches.store');
                Route::patch('/batches/{batch}/toggle', [UssdGatewayController::class, 'toggleBatch'])->name('batches.toggle');
                Route::post('/attempts/{attempt}/review', [UssdGatewayController::class, 'reviewAttempt'])->name('attempts.review');
            });
            Route::middleware(['auth','verified','admin'])->prefix('admin/sms-gateway')->name('admin.sms_gateway.')->group(function () {
                Route::get('/', [\App\Http\Controllers\Admin\SmsGatewayController::class, 'index'])->name('index');
                Route::post('/devices', [\App\Http\Controllers\Admin\SmsGatewayController::class, 'storeDevice'])->name('devices.store');
                Route::patch('/devices/{device}/toggle', [\App\Http\Controllers\Admin\SmsGatewayController::class, 'toggleDevice'])->name('devices.toggle');
                Route::post('/senders', [\App\Http\Controllers\Admin\SmsGatewayController::class, 'storeSender'])->name('senders.store');
                Route::patch('/senders/{sender}/review', [\App\Http\Controllers\Admin\SmsGatewayController::class, 'reviewSender'])->name('senders.review');
                Route::post('/templates', [\App\Http\Controllers\Admin\SmsGatewayController::class, 'storeTemplate'])->name('templates.store');
            });

            Route::middleware(['auth','verified','admin'])->prefix('admin/whatsapp-messages')->name('admin.whatsapp_messages.')->group(function () {
                Route::get('/', [WhatsappMessageController::class, 'index'])->name('index');
                Route::post('/', [WhatsappMessageController::class, 'store'])->middleware('throttle:20,1')->name('store');
                Route::post('/transactions/{transaction}/alert', [WhatsappMessageController::class, 'sendTransactionAlert'])
                    ->middleware('throttle:20,1')
                    ->name('transactions.alert');
            });

            Route::middleware(['auth','verified','admin'])->prefix('admin/marketing-leads')->name('admin.marketing_leads.')->group(function () {
                Route::get('/', [MarketingLeadController::class, 'index'])->name('index');
                Route::post('/upload', [MarketingLeadController::class, 'upload'])->name('upload');
                Route::post('/import-default', [MarketingLeadController::class, 'importDefault'])->name('import_default');
                Route::post('/run-command', [MarketingLeadController::class, 'runCommand'])->name('run_command');
                Route::post('/{marketingLead}/call-logs', [MarketingLeadController::class, 'logCall'])->name('call_logs.store');
            });
            


            //IMPERSONATION
            Route::middleware(['auth','verified','admin'])->get('admin/impersonate/{id}', [UsersController::class, 'impersonate'])->name('admin.impersonate');
            Route::middleware(['auth','verified'])->get('exit_impersonate', [UsersController::class, 'exit_impersonate'])->name('admin.exit_impersonate');

            

            Route::middleware(['auth','verified','admin'])->get('product_plans/changemegasubprice', [PriceChangeController::class, 'changeMegasubPrice'])->name('changeMegasubPrice');

            Route::middleware(['auth','verified','admin'])->get('admin/users', [UsersController::class, 'index'])->name('admin.users.index'); #check
            Route::middleware(['auth','verified','admin'])->get('admin/users/create', [UsersController::class, 'create'])->name('admin.users.create');
            Route::middleware(['auth','verified','admin'])->get('admin/users/{id}/manage_user', [UsersController::class, 'manage_user'])->name('admin.users.manage_user');
            Route::middleware(['auth','verified','admin'])->post('admin/users/fund_user_wallet', [UsersController::class, 'fund_user_wallet'])->name('admin.users.fund_user_wallet');
            Route::middleware(['auth','verified','admin'])->post('admin/users/reset_2fa', [UsersController::class, 'reset_2fa'])->name('admin.users.reset_2fa');
            Route::middleware(['auth','verified','admin'])->post('admin/users/update_user_plan', [UsersController::class, 'update_user_plan'])->name('admin.users.update_user_plan');
            Route::middleware(['auth','verified','admin'])->post('admin/users/update_user_info', [UsersController::class, 'update_user_info'])->name('admin.users.update_user_info');
            Route::middleware(['auth','verified','admin'])->post('/users/toggle-provider-switch-feature', [UsersController::class, 'toggleProviderSwitchFeature'])
            ->name('admin.users.toggle_provider_switch_feature');


            //user automation management
            // Route::get(
            //     '/admin/provider-automation-management',
            //     [UserAutomationController::class, 'index']
            // )->name('admin.provider_automation_management');
        
            // Route::post(
            //     '/admin/provider-automation-management/update',
            //     [UserAutomationController::class, 'update']
            // )->name('admin.provider_automation_management.update');

            // Route::post('/admin/provider-automation/update-single', [
            //     UserAutomationController::class,
            //     'updateSingle'
            // ])->name('admin.provider_automation.update.single');

            Route::middleware(['auth','verified','admin'])->get('/admin/user-automations', [UserAutomationController::class, 'index'])
                ->name('admin.user_automations.index');

            Route::middleware(['auth','verified','admin'])->post('/admin/user-automations/sync', [UserAutomationController::class, 'sync'])
                ->name('admin.user_automations.sync');

            Route::middleware(['auth','verified','admin'])->get('/admin/user-automations/{user}', [UserAutomationController::class, 'getUserAutomations']);

            Route::middleware(['auth','verified','admin'])->post('/admin/user-automations/update', [UserAutomationController::class, 'update'])
                ->name('admin.user_automations.update');
            
            Route::middleware(['auth','verified','user'])->get('/api-access', [AutomationKeyController::class, 'customerIndex'])
            ->name('user.api_access.index');

            //i thihnk thhis is signed right
            Route::get('/automation/edit', [AutomationKeyController::class, 'editPage'])
            ->name('automation.key.edit.page');

            Route::post('/automation/update', [AutomationKeyController::class, 'update'])
            ->name('automation.key.update');

            Route::post('/automation/request-key-edit', [AutomationKeyController::class, 'requestEditLink'])
            ->name('automation.request_key_edit');

            
            // Route::get('/automation/key/edit', [UserAutomationController::class, 'editKeyPage'])
            //     ->name('automation.edit_key');

            // Route::post('/automation/key/save', [UserAutomationController::class, 'saveKey'])
            //     ->name('automation.save_key');



            Route::middleware(['auth','verified','admin'])->post('admin/users/store', [UsersController::class, 'store'])->name('admin.users.store');
            Route::middleware(['auth','verified','admin'])->get('admin/users/fetch_users', [UsersController::class, 'fetch_users'])->name('admin.users.fetch_users');
            Route::middleware(['auth','verified','admin'])->get('admin/users/toggle_verification_status', [UsersController::class, 'toggle_verification_status'])->name('admin.users.toggle_verification_status');

            Route::middleware(['auth','verified','admin'])->get('admin/networks', [NetworkController::class, 'index'])->name('admin.networks.index');

            Route::middleware(['auth','verified','admin'])->get('admin/reseller_plans', [ResellerPlanController::class, 'index'])->name('admin.reseller_plans.index');
            Route::middleware(['auth','verified','admin'])->post('admin/reseller_plans/update_name', [ResellerPlanController::class, 'update_name'])->name('admin.reseller_plans.update_name');

            Route::middleware(['auth','verified','super_admin'])->get('admin/roles', [RoleController::class, 'index'])->name('admin.roles.index');
            Route::middleware(['auth','verified','super_admin'])->get('admin/roles/{role_id}/permission', [RoleController::class, 'permissions'])->name('admin.roles.permissions');
            Route::middleware(['auth','verified','super_admin'])->post('admin/roles/{role_id}/permission/update', [RoleController::class, 'update_permissions'])->name('admin.roles.permissions.update');
            Route::middleware(['auth','verified','super_admin'])->post('admin/roles/{role_id}/users', [RoleController::class, 'updateUsers'])->name('admin.roles.users.update');


            Route::middleware(['auth','verified','admin'])->get('admin/addons', [AddonController::class, 'index'])->name('admin.addons.index');

            Route::middleware(['auth','verified','admin'])->get('admin/automations/{slug}/view', [AutomationController::class, 'dashboard'])->name('admin.automation.dashboard_view');
            Route::middleware(['auth','verified','admin'])->get('admin/automations/create', [AutomationController::class, 'create'])->name('admin.automation.create');
            Route::middleware(['auth','verified','admin'])->get('admin/automations/index', [AutomationController::class, 'index'])->name('admin.automation.index');
            Route::middleware(['auth','verified','admin'])->get('admin/telecom-abode/plans', TelecomAbodePlansController::class)->name('admin.telecom-abode.plans');
            Route::middleware(['auth','verified','admin'])->post('admin/automations/store', [AutomationController::class, 'store'])->name('admin.automation.store');
            Route::middleware(['auth','verified','admin'])->post('admin/automations/storev2', [AutomationController::class, 'storev2'])->name('admin.automation.storev2');
            Route::middleware(['auth','verified','admin'])->post('admin/automations/update', [AutomationController::class, 'update'])->name('admin.automation.update');
            Route::middleware(['auth','verified','admin'])->prefix('admin/automation-funding')->name('admin.automation-funding.')->group(function () {
                Route::get('/', [AutomationWalletFundingController::class, 'index'])->name('index');
                Route::post('/refresh-merchant-balance', [AutomationWalletFundingController::class, 'refreshMerchantBalance'])->name('refresh-merchant-balance');
                Route::get('/automations/{automation}/manage', [AutomationWalletFundingController::class, 'manage'])->name('manage');
                Route::post('/automations/{automation}/configure', [AutomationWalletFundingController::class, 'configure'])->name('configure');
                Route::post('/{funding}/create-customer', [AutomationWalletFundingController::class, 'createCustomer'])->name('create-customer');
                Route::post('/{funding}/save-bank-info', [AutomationWalletFundingController::class, 'saveBankInfo'])->name('save-bank-info');
                Route::post('/{funding}/refresh-balance', [AutomationWalletFundingController::class, 'refreshBalance'])->name('refresh-balance');
                Route::post('/{funding}/correct-balance', [AutomationWalletFundingController::class, 'correctBalance'])->name('correct-balance');
                Route::post('/{funding}/toggle', [AutomationWalletFundingController::class, 'toggle'])->name('toggle');
                Route::post('/{funding}/toggle-active', [AutomationWalletFundingController::class, 'toggleActive'])->name('toggle-active');
                Route::post('/{funding}/fund', [AutomationWalletFundingController::class, 'fund'])->name('fund');
            });
            // Route::middleware(['auth','verified','admin'])->get('admin/automations/ogdams/view', [AutomationController::class, 'dashboard'])->name('admin.automation.ogdams.dashboard_view');


            Route::middleware(['auth','verified','admin'])->get('admin/products', [ProductController::class, 'index'])->name('admin.products.index');
            Route::middleware(['auth','verified','admin'])->post('admin/products/store', [ProductController::class, 'store'])->name('admin.products.store');
            Route::middleware(['auth','verified','admin'])->post('admin/products/update', [ProductController::class, 'update'])->name('admin.products.update');



            Route::middleware(['auth','verified','admin'])->get('admin/toggle_plan_category_visibility', [ProductPlanCategoryController::class, 'toggle_plan_category_visibility'])->name('admin.product_plan_categories.toggle_plan_category_visibility');
            Route::middleware(['auth','verified','admin'])->get('admin/toggle_hot_sales', [ProductPlanCategoryController::class, 'toggle_hot_sales'])->name('admin.product_plan_categories.toggle_hot_sales');
            Route::middleware(['auth','verified','admin'])->get('admin/product_plan_categories', [ProductPlanCategoryController::class, 'index'])->name('admin.product_plan_categories.index');
            Route::middleware(['auth','verified','admin'])->get('admin/product_plan_categories/view/{id}', [ProductPlanCategoryController::class, 'view_details'])->name('admin.product_plan_categories.view_details');
            Route::middleware(['auth','verified','admin'])->get('admin/product_plan_categories/view_by_automation/{id}/{automation_id}', [ProductPlanCategoryController::class, 'view_details_by_automation'])->name('admin.product_plan_categories.view_details_by_automation');
            Route::middleware(['auth','verified','admin'])->post('admin/product_plan_categories/update', [ProductPlanCategoryController::class, 'update_details'])->name('admin.product_plan_categories.update_details');
            Route::middleware(['auth','verified','admin'])->post('admin/product_plan_categories/update_plan_prices', [ProductPlanCategoryController::class, 'update_plan_prices'])->name('admin.product_plan_categories.update_plan_prices');

            Route::middleware(['auth','verified','admin'])->get('admin/product_plan_categories/admin_fetch_product_plan_categories', [ProductPlanCategoryController::class, 'admin_fetch_product_plan_categories'])->name('admin.product_plan_categories.admin_fetch_product_plan_categories');
            Route::middleware(['auth','verified','admin'])->post('admin/product_plan_categories/store', [ProductPlanCategoryController::class, 'store'])->name('admin.product_plan_categories.store');
            Route::middleware(['auth','verified','admin'])->post('admin/product_plan_categories/store_plan', [ProductPlanCategoryController::class, 'store_plan'])->name('admin.product_plan_categories.store_plan');
            Route::middleware(['auth','verified','admin'])->get('admin/product_plan_categories/update_automation', [ProductPlanCategoryController::class, 'updateAutomation'])->name('admin.product_plan_categories.update_automation');


            Route::middleware(['auth','verified','admin'])->get('admin/bulk_data_plans/{product_plan_category_id}', [BulkDataPlanController::class, 'index'])->name('admin.bulk_data_plans.index');
            Route::middleware(['auth','verified','admin'])->post('admin/bulk_data_plans/store', [BulkDataPlanController::class, 'store'])->name('admin.bulk_data_plans.store');


            //reprocess txn manually
            Route::middleware(['auth','verified','admin'])->post('transactions/reprocess_transaction', [ReprocessTransactionController::class, 'reprocess_transaction'])->name('transactions.reprocess_transaction');



            //wallet logs
            Route::middleware(['auth','verified','admin'])->get('admin/walletlogs/index', [WalletLogsController::class, 'index'])->name('admin.wallet_logs.index');
            Route::middleware(['auth','verified','admin'])->get('admin/walletlogs/admin_fetch_wallet_logs', [WalletLogsController::class, 'admin_fetch_wallet_logs'])->name('admin.wallet_logs.admin_fetch_wallet_logs');
            // Route::middleware(['auth','verified','admin'])->get('admin/transactions/index', [TransactionController::class, 'admin_all_transactions'])->name('admin.transactions.index');


            Route::middleware(['auth','verified','admin'])->post('transactions/lock_for_manual_processing', [TransactionController::class, 'lock_for_manual_processing'])->name('transactions.lock_for_manual_processing');
            Route::middleware(['auth','verified','admin'])->post('transactions/transaction_refund', [TransactionController::class, 'transaction_refund'])->name('transactions.transaction_refund');
            Route::middleware(['auth','verified','admin'])->post('transactions/fix_transaction_status', [TransactionController::class, 'fix_transaction_status'])->name('transactions.fix_transaction_status');
            Route::middleware(['auth','verified','admin'])->post('transactions/manually_mark_transaction_as_successful', [TransactionController::class, 'manually_mark_transaction_as_successful'])->name('transactions.manually_mark_transaction_as_successful');
            Route::middleware(['auth','verified','admin'])->get('admin/transactions/admin_fetch_transactions', [TransactionController::class, 'admin_fetch_transactions'])->name('admin.transactions.admin_fetch_transactions');
            Route::middleware(['auth','verified','admin'])->get('admin/transactions/index', [TransactionController::class, 'admin_all_transactions'])->name('admin.transactions.index');
            Route::middleware(['auth','verified','admin'])->get('admin/reports/sales', SalesReportController::class)->name('admin.reports.sales');
            Route::middleware(['auth','verified','admin'])->get('admin/reports/sales/v2', SalesReportController::class)->name('admin.reports.sales.v2');
            Route::middleware(['auth','verified','admin'])->get('admin/airtime-to-cash', [AirtimeToCashController::class, 'adminIndex'])->name('admin.airtime-to-cash.index');
            Route::middleware(['auth','verified','admin'])->put('admin/airtime-to-cash/{airtimeToCashRequest}', [AirtimeToCashController::class, 'adminUpdate'])->name('admin.airtime-to-cash.update');
            Route::middleware(['auth','verified','admin'])->post('admin/airtime-to-cash/settings', [AirtimeToCashController::class, 'adminSettings'])->name('admin.airtime-to-cash.settings');
            Route::middleware(['auth','verified','user'])->get('user/transactions/user_fetch_transactions', [TransactionController::class, 'user_fetch_transactions'])->name('user.transactions.user_fetch_transactions');
            Route::middleware(['auth','verified','user'])->get('user/transactions/index', [TransactionController::class, 'user_all_transactions'])->name('user.transactions.index');



            Route::middleware(['auth','verified','admin'])->post('/unique_plans/{id}/quick_update', [UniqueProductPlansController::class, 'unique_plans_quick_update'])->name('unique_plans.quick_update');
            Route::middleware(['auth','verified','admin'])->post('/unique_plans_automation/{id}/quick_update', [UniqueProductPlansController::class, 'unique_plan_automation_quick_update'])->name('unique_plans_automation.quick_update');

            Route::middleware(['auth','verified','admin'])->post('admin/save_unique_plan_pricing', [UniqueProductPlansController::class, 'save_unique_plan_pricing'])->name('admin.save_unique_plan_pricing');
            Route::middleware(['auth','verified','admin'])->get('admin/unique_product_plans/index', [UniqueProductPlansController::class, 'index'])->name('admin.unique_product_plans.index');
            Route::middleware(['auth','verified','admin'])->get('admin/unique_product_plans/fetch', [UniqueProductPlansController::class, 'fetch'])->name('admin.unique_product_plans.admin_fetch_unique_product_plans');

            Route::middleware(['auth','verified','admin'])->post('admin/save_plan_profit_settings', [PlanProfitSettingsController::class, 'save_plan_profit_setting'])->name('admin.save_plan_profit_setting');
            Route::middleware(['auth','verified','admin'])->get('admin/plan_profit_settings/index', [PlanProfitSettingsController::class, 'index'])->name('admin.plan_profit_settings.index');
            Route::middleware(['auth','verified','admin'])->get('admin/plan_profit_settings/fetch', [PlanProfitSettingsController::class, 'fetch'])->name('admin.plan_profit_settings.fetch');



            Route::middleware(['auth','verified','admin'])->get('/product-plans', [ProductPlanController::class, 'indexUser'])
            ->name('product_plans.index');
    
            Route::middleware(['auth','verified','admin'])->post('/product-plans/favourite', [ProductPlanController::class, 'addFavourite'])
                ->name('product_plans.favourite.store');

            
            Route::middleware(['auth','verified','admin'])->put(
                '/product-plans/{plan}/selling-prices',
                [ProductPlanController::class, 'updateSellingPrices']
            )->name('admin.product_plans.update_selling_prices');


            Route::middleware(['auth','verified','admin'])->get('admin/product_plans', [ProductPlanController::class, 'index'])->name('admin.product_plans.index');
            Route::middleware(['auth','verified','admin'])->get('admin/product_plans2', [ProductPlanController::class, 'index2'])->name('admin.product_plans.index2');
            Route::middleware(['auth','verified','admin'])->get('admin/product-plans/airtel-gifting-import', [AirtelGiftingPlanImportController::class, 'index'])->name('admin.product_plans.airtel_gifting_import');
            Route::middleware(['auth','verified','admin'])->post('admin/product-plans/airtel-gifting-import/preview', [AirtelGiftingPlanImportController::class, 'preview'])->name('admin.product_plans.airtel_gifting_import.preview');
            Route::middleware(['auth','verified','admin'])->post('admin/product-plans/airtel-gifting-import/apply', [AirtelGiftingPlanImportController::class, 'apply'])->name('admin.product_plans.airtel_gifting_import.apply');
            Route::middleware(['auth','verified','admin'])->post('admin/product-plans/airtel-gifting-import/stale-preview', [AirtelGiftingPlanImportController::class, 'stalePreview'])->name('admin.product_plans.airtel_gifting_import.stale_preview');
            Route::middleware(['auth','verified','admin'])->delete('admin/product-plans/airtel-gifting-import/stale-delete', [AirtelGiftingPlanImportController::class, 'staleDelete'])->name('admin.product_plans.airtel_gifting_import.stale_delete');
            Route::middleware(['auth','verified','admin'])->get('admin/product-plans/airtel-sme-import', [AirtelSmePlanImportController::class, 'index'])->name('admin.product_plans.airtel_sme_import');
            Route::middleware(['auth','verified','admin'])->post('admin/product-plans/airtel-sme-import/preview', [AirtelSmePlanImportController::class, 'preview'])->name('admin.product_plans.airtel_sme_import.preview');
            Route::middleware(['auth','verified','admin'])->post('admin/product-plans/airtel-sme-import/apply', [AirtelSmePlanImportController::class, 'apply'])->name('admin.product_plans.airtel_sme_import.apply');
            Route::middleware(['auth','verified','admin'])->get('admin/product_plans/product_plan_details/{id}', [ProductPlanController::class, 'product_plan_details'])->name('admin.product_plans.product_plan_details');
            Route::middleware(['auth','verified','admin'])->post('admin/product_plans/store', [ProductPlanController::class, 'store'])->name('admin.product_plans.store');
            Route::middleware(['auth','verified','admin'])->post('admin/product_plans/update', [ProductPlanController::class, 'update'])->name('admin.product_plans.update');
            // admin.automation-product-plans.store

            Route::middleware(['auth','verified','admin'])->post('/admin/automation-product-plans', [AutomationProductPlanController::class, 'store'])
            ->name('admin.automation-product-plans.store');
            Route::middleware(['auth','verified','admin'])->get('/admin/product-plans/{id}/manage', [ProductPlanController::class, 'manage'])
            ->name('admin.product_plans.manage');
            Route::middleware(['auth','verified','admin'])->get('/admin/product-plans/most-purchased-pricing.pdf', [ProductPlanController::class, 'mostPurchasedPricingPdf'])
            ->name('admin.product_plans.most_purchased_pricing_pdf');
            Route::put('/admin/automation-product-plans/{id}', [AutomationProductPlanController::class, 'update'])
             ->name('admin.automation-product-plans.update');

            Route::middleware(['auth','verified','admin'])->post('admin/product-plans/update_plan2', [ProductPlanController::class, 'update_plan2'])->name('admin.product_plans.update_plan2');
            Route::middleware(['auth','verified','admin'])->put('admin/product-plans-new/{id}', [ProductPlanController::class, 'update_product_plan_new'])->name('admin.product_plans.update_product_plan_new');
            Route::middleware(['auth','verified','admin'])->get('admin/product_plans/fetch_product_plans', [ProductPlanController::class, 'admin_fetch_product_plans'])->name('admin.product_plans.admin_fetch_product_plans');
            Route::middleware(['auth','verified','admin'])->get('admin/toggle_product_visibility', [ProductPlanController::class, 'toggle_product_visibility'])->name('admin.product_plans.toggle_product_visibility');
            Route::middleware(['auth','verified','admin'])->get('admin/toggle_product_public_visibility', [ProductPlanController::class, 'toggle_product_public_visibility'])->name('admin.product_plans.toggle_product_public_visibility');

            Route::middleware(['auth','verified','admin'])->get('admin/product_categories', [ProductCategoryController::class, 'index'])->name('admin.product_categories.index');

            Route::middleware(['auth','verified','super_admin'])->post('admin/settings/emails_to_notify_failed_transactions', [AdminSettingsController::class, 'emails_to_notify_failed_transactions'])->name('admin.settings.emails_to_notify_failed_transactions');
            Route::middleware(['auth','verified','super_admin'])->post('admin/settings/admin-email-notifications', [AdminSettingsController::class, 'updateAdminEmailNotificationPreferences'])->name('admin.settings.admin_email_notifications');
            Route::middleware(['auth','verified','admin'])->get('admin/settings/remove_logo', [AdminSettingsController::class, 'remove_logo'])->name('admin.settings.remove_logo');
            Route::middleware(['auth','verified','admin'])->get('admin/maintenance', [AdminMaintenanceController::class, 'index'])->name('admin.maintenance.index');
            Route::middleware(['auth','verified','admin'])->post('admin/maintenance/run', [AdminMaintenanceController::class, 'run'])->name('admin.maintenance.run');
            Route::middleware(['auth','verified','admin'])->get('admin/settings', [AdminSettingsController::class, 'index'])->name('admin.settings.index');
            Route::middleware(['auth','verified','admin'])->post('admin/update_webhook_suffix_string', [AdminSettingsController::class, 'update_webhook_suffix_string'])->name('admin.settings.update_webhook_suffix_string');
            Route::middleware(['auth','verified','admin'])->post('admin/manage_automations_keys', [AdminSettingsController::class, 'manage_automations_keys'])->name('admin.settings.manage_automations_keys');
            Route::middleware(['auth','verified','admin'])->post('admin/update_funding_options', [AdminSettingsController::class, 'update_funding_options'])->name('admin.settings.update_funding_options'); //
            Route::middleware(['auth','verified','admin'])->post('admin/settings/update', [AdminSettingsController::class, 'update_settings'])->name('admin.settings.update'); //
            Route::middleware(['auth','verified','admin'])->post('admin/settings/update_api_key', [AdminSettingsController::class, 'update_api_key'])->name('admin.settings.update_api_key'); //
            Route::middleware(['auth','verified','admin'])->post('admin/settings/update_purchase_limit_settings', [AdminSettingsController::class, 'update_purchase_limit_settings'])->name('admin.settings.update_purchase_limit_settings'); //
            Route::middleware(['auth','verified','admin'])->post('admin/add_funding_option_bank_code', [AdminSettingsController::class, 'add_funding_option_bank_code'])->name('admin.settings.add_funding_option_bank_code'); //
            Route::middleware(['auth','verified','admin'])->post('admin/update_site_logo', [AdminSettingsController::class, 'manage_site_logo'])->name('admin.settings.manage_site_logo');
            Route::middleware(['auth','verified','admin'])->post('admin/update_site_images', [AdminSettingsController::class, 'manage_site_images'])->name('admin.settings.manage_site_images');
            Route::middleware(['auth','verified','admin'])->post('admin/update_site_color', [AdminSettingsController::class, 'manage_site_colors'])->name('admin.settings.manage_site_colors');
            Route::middleware(['auth','verified','admin'])->post('admin/manage_global_user_2fa', [AdminSettingsController::class, 'manage_global_user_2fa'])->name('admin.settings.manage_global_user_2fa');
            Route::middleware(['auth','verified','admin'])->post('admin/referral_settings', [AdminSettingsController::class, 'manage_referral_settings'])->name('admin.settings.referral_settings');
            Route::middleware(['auth','verified','admin'])->post('admin/landing_page_settings', [AdminSettingsController::class, 'manage_landing_page_settings'])->name('admin.settings.manage_landing_page_settings');
            Route::middleware(['auth','verified','admin'])->post('admin/settings/update_user_authentication_dashboard', [AdminSettingsController::class, 'update_user_authentication_dashboard'])->name('admin.settings.update_user_authentication_dashboard');

            Route::middleware(['auth','verified','admin'])->get('admin/profile/index', [UsersController::class, 'admin_manage_profile'])->name('admin.manage_profile.index');

            Route::middleware(['auth','verified','admin'])->get('admin/wallet/crediting_details/{id}', [WalletsController::class, 'wallet_crediting_details'])->name('admin.wallet.crediting_details');
            Route::middleware(['auth','verified','admin'])->post('admin/wallet/complete_pending_wallet_crediting/', [WalletsController::class, 'complete_pending_wallet_crediting'])->name('admin.wallet.complete_pending_wallet_crediting');


            Route::middleware(['auth','verified'])->get('user/settings/api_docs', [UsersController::class, 'api_docs'])->name('user.api.docs');
            Route::middleware(['auth','verified'])->group(function () {
                Route::get('user/api-access', [ApiAccessController::class, 'show'])->name('user.api-access.show');
                Route::post('user/api-access/rotate', [ApiAccessController::class, 'rotate'])
                    ->middleware('throttle:5,1')
                    ->name('user.api-access.rotate');
            });
            Route::middleware(['auth','verified','user'])->get('user/profile/index', [UsersController::class, 'manage_profile'])->name('user.manage_profile.index');
            Route::middleware(['auth','verified','user'])->get('user/generate_user_bulk_data_wallets', [UsersController::class, 'generate_user_bulk_data_wallets'])->name('user.generate_user_bulk_data_wallets');
            Route::middleware(['auth','verified','user'])->get('user/settings', [UserSettingsController::class, 'index'])->name('user.settings.index');
            Route::middleware(['auth','verified','user'])->post('user/settings/update_default_wallet', [UserSettingsController::class, 'update_default_wallet'])->name('user.settings.update_default_wallet');
            Route::middleware(['auth','verified','user'])->post('user/settings/update_profile', [UserSettingsController::class, 'update_profile'])->name('user.settings.update_profile');
            Route::middleware(['auth','verified','user'])->post('user/settings/update_password', [UserSettingsController::class, 'update_password'])->name('user.settings.update_password');
            Route::middleware(['auth','verified','user'])->post('user/settings/update_pin', [UserSettingsController::class, 'update_pin'])->name('user.settings.update_pin');
            Route::middleware(['auth','verified','user'])->post('user/settings/update_2fa', [UserSettingsController::class, 'update_2fa'])->name('user.settings.update_2fa');
            Route::middleware(['auth','verified'])->get('user/settings/set_pin', [UserSettingsController::class, 'set_pin'])->name('user.settings.set_pin');
            Route::middleware(['auth','verified','user'])->post('user/settings/store_set_pin', [UserSettingsController::class, 'store_set_pin'])->name('user.settings.store_set_pin');


            //VERIFICATIONS
            Route::middleware(['auth','verified'])->get('user/verifications/index', [UserVerificationController::class, 'index'])->name('user.verification.index');
            Route::middleware(['auth','verified'])->post('user/verifications/store', [UserVerificationController::class, 'store'])->name('user.verification.store');
            
            Route::middleware(['auth','verified'])->post('user/virtual_accounts/generate', [VirtualAccountsController::class, 'generate'])->name('user.virtual_accounts.generate');
            Route::middleware(['auth','verified'])->get('user/dynamic_accounts/index', [DynamicAccountsController::class, 'index'])->name('user.dynamic_accounts.index');
            Route::middleware(['auth','verified'])->post('user/dynamic_accounts/generate', [DynamicAccountsController::class, 'generate_dynamic_account'])->name('user.dynamic_accounts.generate');
               

            Route::middleware(['auth','verified','user'])->get('user/data/buy_bulk_data/bulk_data_wallet/{data_wallet_id}', [DataController::class, 'buy_bulk_data'])->name('user.data.buy_bulk_data.bulk_data_wallet');
            Route::middleware(['auth','verified','user'])->get('user/data/buy_bulk_data', [DataController::class, 'buy_bulk_data'])->name('user.data.buy_bulk_data');
           
            //handle former implementation but remove later
            Route::middleware(['auth','verified','user'])->get('user/data/buy_data_action', [DataController::class, 'buy_data_action'])->name('user.data.buy_data_action');
            
            Route::middleware(['auth','verified','user'])->post('user/data/buy_bulk_data_action', [DataController::class, 'buy_bulk_data_action'])->name('user.data.buy_bulk_data_action');
            Route::middleware(['auth','verified','user'])->post('user/data/fetch_bulk_data_plans', [DataController::class, 'fetch_bulk_data_plans'])->name('user.data.fetch_bulk_data_plans');
            Route::middleware(['auth','verified','user'])->get('user/data/fetch_bulk_data_plan_details', [DataController::class, 'fetch_bulk_data_plan_details'])->name('user.data.fetch_bulk_data_plan_details');

            //available to both user and admin: first 4 majorely for users
            Route::middleware(['auth','verified'])->get('transactions/fetch_airtime_transactions', [AirtimeController::class, 'fetch_airtime_transactions'])->name('transactions.fetch_airtime_transactions');
            Route::middleware(['auth','verified'])->get('transactions/fetch_data_transactions', [DataController::class, 'fetch_data_transactions'])->name('transactions.fetch_data_transactions');
            Route::middleware(['auth','verified'])->get('transactions/fetch_data_wallet_transactions', [DataController::class, 'fetch_data_wallet_transactions'])->name('transactions.fetch_data_wallet_transactions');
            Route::middleware(['auth','verified'])->get('transactions/fetch_cable_transactions', [CableSubscriptionController::class, 'fetch_cable_transactions'])->name('transactions.fetch_cable_transactions');
            Route::middleware(['auth','verified'])->get('transactions/fetch_electricity_transactions', [ElectricitySubscriptionController::class, 'fetch_electricity_transactions'])->name('transactions.fetch_electricity_transactions');
            Route::middleware(['auth','verified'])->get('transactions/details/{id}', [TransactionController::class, 'transaction_details'])->name('transactions.transaction_details');

            //CABLE TV: user.cabletv.buy_cable_subscription

            //ELECTRICITY: electricity

            //ELECTRICITY

            //EXEMPTED SO THEY ARE ACCESSIBLE BY BOTH USER AND ADMIN
            Route::middleware(['auth','verified','set_transaction_pin'])->get('user/data/buy_data_single', [DataController::class, 'buy_data_v2'])->name('user.data.buy_data2');
            Route::middleware(['auth','verified','set_transaction_pin'])->get('user/data/buy_data', [DataController::class, 'buy_data'])->name('user.data.buy_data'); //single/bulk
            Route::middleware(['auth','verified','set_transaction_pin'])->post('user/data/store2', [DataController::class, 'buy_data_action'])->name('user.data.buy_data_action2');
            Route::middleware(['auth','verified','set_transaction_pin'])->post('user/data/buy_again_store2', [DataController::class, 'buy_again_data_action'])->name('user.data.buy_again_data_action');
           
            Route::middleware(['auth','verified','set_transaction_pin'])->get('user/data/fetch_product_plan_categories', [DataController::class, 'fetch_product_plan_categories'])->name('user.fetch_product_plan_categories'); //TODO: you can add this to a helper controller later
            Route::middleware(['auth','verified','set_transaction_pin'])->get('user/data/fetch_product_plans', [DataController::class, 'fetch_product_plans'])->name('user.fetch_product_plans'); //TODO: you can add this to a helper controller later
            Route::middleware(['auth','verified','set_transaction_pin'])->post('user/data/fetch_data_plans_by_phone_number', [DataController::class, 'fetch_data_plans_by_phone_number'])->name('user.data.fetch_data_plans_by_phone_number'); //TODO: you can add this to a helper controller later


            Route::middleware(['auth','verified','set_transaction_pin'])->get('user/electricity/buy_electricity', [ElectricitySubscriptionController::class, 'buy_electricity_subscription'])->name('user.electricity.buy_electricity_subscription');
            Route::middleware(['auth','verified','set_transaction_pin'])->get('user/electricity/store', [ElectricitySubscriptionController::class, 'buy_electricity_subscription_action'])->name('user.electricity.buy_electricity_subscription_action');
            Route::middleware(['auth','verified','set_transaction_pin'])->get('user/electricity/buy_electricity_subscription_by_plan_category/{id}', [ElectricitySubscriptionController::class, 'buy_electricity_subscription_by_plan_category'])->name('user.electricity.buy_electricity_subscription_by_plan_category');
            Route::middleware(['auth','verified','set_transaction_pin'])->get('user/electricity/validate_metre_number', [ElectricitySubscriptionController::class, 'validate_metre_number'])->name('user.electricity.validate_metre_number');

            Route::middleware(['auth','verified','set_transaction_pin'])->get('user/cable_subscription/buy_cable_subscription', [CableSubscriptionController::class, 'buy_cable_subscription'])->name('user.cable_subscription.buy_cable_subscription');
            Route::middleware(['auth','verified','set_transaction_pin'])->get('user/cable_subscription/store', [CableSubscriptionController::class, 'buy_cable_subscription_action'])->name('user.cable_subscription.buy_cable_subscription_action');
            Route::middleware(['auth','verified','set_transaction_pin'])->get('user/cable_subscription/buy_cable_subscription_by_plan_category/{id}', [CableSubscriptionController::class, 'buy_cable_subscription_by_plan_category'])->name('user.cable_subscription.buy_cable_subscription_by_plan_category');
            Route::middleware(['auth','verified','set_transaction_pin'])->get('user/cable_subscription/validate_smart_card_number', [CableSubscriptionController::class, 'validate_smart_card_number'])->name('user.cable_subscription.validate_smart_card_number');


            Route::middleware(['auth','verified','set_transaction_pin'])->get('user/airtime/buy_airtime_v2', [AirtimeController::class, 'buy_airtime_v2'])->name('user.airtime.buy_artime2');
            Route::middleware(['auth','verified','set_transaction_pin'])->get('user/airtime/buy_airtime', [AirtimeController::class, 'buy_airtime'])->name('user.airtime.buy_airtime');

            //new
            Route::middleware(['auth','verified','set_transaction_pin'])->post('user/airtime/store2', [AirtimeController::class, 'buy_airtime_action'])->name('user.airtime.buy_airtime_action2');
           
            //former... pls discard as soon as possible
            Route::middleware(['auth','verified','set_transaction_pin'])->get('user/airtime/store', [AirtimeController::class, 'buy_airtime_action'])->name('user.airtime.buy_airtime_action');
           
            Route::middleware(['auth','verified','set_transaction_pin'])->get('user/airtime/buy_airtime_by_plan_category/{id}', [AirtimeController::class, 'buy_airtime_by_plan_category'])->name('user.airtime.buy_airtime_by_plan_category');
            Route::middleware(['auth','verified','set_transaction_pin'])->get('user/airtime/fetch_single_airtime_plan', [AirtimeController::class, 'fetch_single_airtime_plan'])->name('user.airtime.fetch_single_airtime_plan');

            //EXEMPTED SO THEY ARE ACCESSIBLE BY BOTH USER AND ADMIN


            Route::middleware(['auth','verified','user','set_transaction_pin'])->get('user/data/buy_data_by_plan_category/{id}', [DataController::class, 'buy_data_by_plan_category'])->name('user.data.buy_data_by_plan_category');
            Route::middleware(['auth','verified','user','set_transaction_pin'])->get('user/data/get_single_bulk_data_wallet/{plan_id}', [DataController::class, 'get_single_bulk_data_wallet'])->name('user.data.get_single_bulk_data_wallet');

            Route::middleware(['auth','verified','user','set_transaction_pin'])->get('user/generate_dynamic_account', [CrystalPayController::class, 'generate_dynamic_account'])->name('user.crystalpay.generate_dynamic_account');
            Route::middleware(['auth','verified','user','set_transaction_pin'])->post('user/generate_virtual_account', [CrystalPayController::class, 'generate_virtual_account'])->name('user.crystalpay.generate_virtual_account');


            
            Route::middleware(['auth','verified','set_transaction_pin'])->get('admin/wallet/total_balances', [WalletsController::class, 'admin_total_balances'])->name('admin.wallet.total_balances');
            Route::middleware(['auth','verified','user','set_transaction_pin'])->get('user/monnify_verifications', [WalletsController::class, 'monnify_verifications'])->name('user.wallet.monnify.verifications');
            Route::middleware(['auth','verified','user','set_transaction_pin'])->post('user/verify_monnify_account_via_nin', [WalletsController::class, 'verify_monnify_account_via_nin'])->name('user.wallets.verify_monnify_account_via_nin');
            Route::middleware(['auth','verified','user','set_transaction_pin'])->post('user/verify_monnify_account_via_bvn', [WalletsController::class, 'verify_monnify_account_via_bvn'])->name('user.wallets.verify_monnify_account_via_bvn');
            Route::middleware(['auth','verified','user','set_transaction_pin'])->post('user/generate_monnify_virtual_accounts', [WalletsController::class, 'generate_monnify_virtual_accounts'])->name('user.wallets.generate_monnify_virtual_accounts');

            Route::middleware(['auth','verified','set_transaction_pin'])->get('user/wallet/index', [WalletsController::class, 'index'])->name('user.wallet.index');
            Route::middleware(['auth','verified'])->post('user/wallet/generate_virtual_account', [WalletsController::class, 'generate_virtual_account'])->name('user.wallet.generate_virtual_account');


            Route::middleware(['auth','verified','user'])->get('user/wallet/fund_wallet', [WalletsController::class, 'fund_wallet'])->name('user.wallet.fund_wallet');
            Route::middleware(['auth','verified'])->get('transactions/fetch_crystal_pay_funding_transactions', [WalletsController::class, 'fetch_crystal_pay_funding_transactions'])->name('transactions.fetch_crystal_pay_funding_transactions');
            // Route::middleware(['auth','verified'])->get('transactions/fetch_crystal_pay_pending_transactions', [WalletsController::class, 'fetch_crystal_pay_pending_transactions'])->name('transactions.fetch_crystal_pay_pending_transactions');
            Route::middleware(['auth','verified'])->get('transactions/pending_funding_transactions', [WalletsController::class, 'pending_funding_transactions'])->name('admin.transactions.pending_funding_transactions');

            //ADMIN ENDS HERE
            //ADMIN ENDS HERE
            //ADMIN ENDS HERE
            //ADMIN ENDS HERE
            //ADMIN ENDS HERE
            //ADMIN ENDS HERE
            //ADMIN ENDS HERE
            //ADMIN ENDS HERE
            //ADMIN ENDS HERE
            //ADMIN ENDS HERE



            Route::middleware('auth')->group(function () {
                Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
                Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
                Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
            });

            require __DIR__.'/auth.php';



          
            //////////////////////////////MOST LIKELY REDUNDANT CODES:
            //////////////////////////////MOST LIKELY REDUNDANT CODES:
            //////////////////////////////MOST LIKELY REDUNDANT CODES:
            //////////////////////////////MOST LIKELY REDUNDANT CODES:
            //////////////////////////////MOST LIKELY REDUNDANT CODES:
            //////////////////////////////MOST LIKELY REDUNDANT CODES:
            //////////////////////////////MOST LIKELY REDUNDANT CODES:
            // NEW TEMPLATE START: temporal routes
            Route::get('template2', [Template2Controller::class, 'index'])->name('template2.index');
            Route::get('template2/login', [Template2Controller::class, 'login'])->name('template2.login');
            Route::get('template2/signup', [Template2Controller::class, 'signup'])->name('template2.signup');
            Route::get('template2/forgot-password', [Template2Controller::class, 'forgot_password'])->name('template2.forgot_password');
            Route::get('template2/dashboard', [Template2Controller::class, 'dashboard'])->name('template2.dashboard');
            Route::get('template2/buy_data', [Template2Controller::class, 'buy_data'])->name('template2.buy_data');
            Route::get('template2/buy_airtime', [Template2Controller::class, 'buy_airtime'])->name('template2.buy_airtime');
            Route::get('template2/buy_cable', [Template2Controller::class, 'buy_cable'])->name('template2.buy_cable');
            Route::get('template2/buy_electricity', [Template2Controller::class, 'buy_electricity'])->name('template2.buy_electricity');
            Route::get('template2/api_docs', [Template2Controller::class, 'api_docs'])->name('template2.api_docs');
            // NEW TEMPLATE END




});
