<?php

use App\Http\Controllers\AclController;
use App\Http\Controllers\AfdrachtenController;
use App\Http\Controllers\DeclaratiesController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\EvenementReserveringController;
use App\Http\Controllers\FinancieleSamenvattingController;
use App\Http\Controllers\ImpersonateController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\MeetingController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\KledingController;
use App\Http\Controllers\LeadController;
use App\Http\Controllers\LidmaatschapAfdrachtController;
use App\Http\Controllers\MemberController;
use App\Http\Controllers\MembershipBillingController;
use App\Http\Controllers\MembershipTypeController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ReserveringController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login')->middleware('guest');
Route::post('/login', [LoginController::class, 'login'])->middleware('guest');
Route::post('/logout', [LoginController::class, 'logout'])->name('logout')->middleware('auth');

Route::middleware('auth')->group(function () {
    Route::get('/', fn () => redirect()->route('dashboard'));
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Toegang per module via de ACL (Beheer -> Toegangsrechten); acl:inzien,beheren
    // vereist "inzien" voor GET en "beheren" voor wijzigingen.
    Route::middleware('role:admin,bestuur,sponsorcommissie')->group(function () {
        Route::resource('membership-types', MembershipTypeController::class)->except('show')
            ->middleware('acl:membership_types.view,membership_types.manage');

        Route::middleware('acl:members.view,members.manage')->group(function () {
            Route::resource('members', MemberController::class);
            Route::patch('members/{member}/membership-type', [MemberController::class, 'updateMembershipType'])->name('members.membership-type');
            Route::patch('members/{member}/prive-adres', [MemberController::class, 'updatePriveAdres'])->name('members.prive-adres');
            Route::patch('members/{member}/kledingmaat', [MemberController::class, 'updateKledingmaat'])->name('members.kledingmaat');
            Route::patch('members/{member}/membership-start', [MemberController::class, 'updateMembershipStart'])->name('members.membership-start');
            Route::get('members-export', [MemberController::class, 'export'])->name('members.export');
            Route::get('members-routelijst', [MemberController::class, 'routelijst'])->name('members.routelijst');
            Route::patch('members/{member}/bezorger', [MemberController::class, 'updateBezorger'])->name('members.bezorger');
            Route::post('members-import', [MemberController::class, 'import'])->name('members.import');
        });

        Route::resource('products', ProductController::class)->middleware('acl:products.manage');

        Route::middleware('acl:events.view,events.manage')->group(function () {
            Route::resource('events', EventController::class);
            Route::patch('event-tasks/{task}/status', [EventController::class, 'updateTaskStatus'])->name('event-tasks.status');
            Route::patch('event-tasks/{task}/priority', [EventController::class, 'updateTaskPriority'])->name('event-tasks.priority');
            Route::post('event-costs/{cost}/receipt', [EventController::class, 'uploadReceipt'])->name('event-costs.receipt');
            Route::delete('event-costs/{cost}/receipt', [EventController::class, 'deleteReceipt'])->name('event-costs.receipt.delete');
            Route::post('events/{event}/mail-declaratie', [EventController::class, 'mailDeclaratie'])->name('events.mail-declaratie');
            Route::get('events/{event}/programma-pdf', [EventController::class, 'programmaPdf'])->name('events.programma-pdf');
            Route::patch('events/{event}/programma-volgorde', [EventController::class, 'updateProgrammaVolgorde'])->name('events.programma-volgorde');
        });

        Route::middleware('acl:kleding.view,kleding.manage')->group(function () {
            Route::put('kleding-voorraad', [KledingController::class, 'updateVoorraad'])->name('kleding.voorraad');
            Route::resource('kleding', KledingController::class)
                ->except('show')
                ->parameters(['kleding' => 'artikel']);
        });

        Route::resource('meetings', MeetingController::class);
        Route::post('meetings/{meeting}/notes', [MeetingController::class, 'saveNote'])->name('meetings.notes.save');
        Route::delete('meetings/{meeting}/notes', [MeetingController::class, 'deleteNote'])->name('meetings.notes.delete');
        Route::post('meetings/{meeting}/tasks', [MeetingController::class, 'storeTask'])->name('meetings.tasks.store');

        Route::middleware('acl:membership_billing')->group(function () {
            Route::get('membership-billing', [MembershipBillingController::class, 'index'])->name('membership-billing.index');
            Route::post('membership-billing', [MembershipBillingController::class, 'store'])->name('membership-billing.store');
        });

        Route::middleware('acl:financieel.view,financieel.manage')->group(function () {
            // Expliciete parameternamen: Laravel's Engelse enkelvoudsregels maken anders {afdrachten} / {declaraty}
            Route::resource('afdrachten', AfdrachtenController::class)->except('show')->parameters(['afdrachten' => 'afdracht']);
            Route::patch('afdrachten/{afdracht}/status', [AfdrachtenController::class, 'updateStatus'])->name('afdrachten.status');

            Route::get('samenvatting', [FinancieleSamenvattingController::class, 'index'])->name('samenvatting.index');

            Route::resource('reserveringen', ReserveringController::class)->only(['index', 'store', 'update', 'destroy'])
                ->parameters(['reserveringen' => 'reservering']);
            Route::resource('evenement-reserveringen', EvenementReserveringController::class)->only(['index', 'store', 'update', 'destroy'])
                ->parameters(['evenement-reserveringen' => 'evenement_reservering']);

            Route::resource('declaraties', DeclaratiesController::class)->except('show')->parameters(['declaraties' => 'declaratie']);
            Route::patch('declaraties/{declaratie}/status', [DeclaratiesController::class, 'updateStatus'])->name('declaraties.status');
            Route::get('declaraties/{declaratie}/download', [DeclaratiesController::class, 'download'])->name('declaraties.download');
        });

        // Rechten per soort (sponsorcommissie / financieel) worden in de controller gecontroleerd
        Route::get('sponsorcommissie', [LidmaatschapAfdrachtController::class, 'sponsorcommissie'])->name('sponsorcommissie.index');
        Route::post('lidmaatschap-afdrachten/{soort}/markeer-alles', [LidmaatschapAfdrachtController::class, 'markeerAlles'])
            ->whereIn('soort', ['sponsorcommissie', 'bonboys'])->name('lidmaatschap-afdrachten.markeer-alles');
        Route::delete('lidmaatschap-afdrachten/{soort}/jaar', [LidmaatschapAfdrachtController::class, 'jaarOngedaan'])
            ->whereIn('soort', ['sponsorcommissie', 'bonboys'])->name('lidmaatschap-afdrachten.jaar-ongedaan');
        Route::put('lidmaatschap-afdrachten/{soort}/bestemming', [LidmaatschapAfdrachtController::class, 'bestemming'])
            ->whereIn('soort', ['sponsorcommissie', 'bonboys'])->name('lidmaatschap-afdrachten.bestemming');
        Route::post('lidmaatschap-afdrachten/{soort}/vrijgave', [LidmaatschapAfdrachtController::class, 'vrijgeven'])
            ->whereIn('soort', ['sponsorcommissie'])->name('lidmaatschap-afdrachten.vrijgeven');
        Route::delete('lidmaatschap-afdrachten/{soort}/vrijgave', [LidmaatschapAfdrachtController::class, 'vrijgaveIntrekken'])
            ->whereIn('soort', ['sponsorcommissie'])->name('lidmaatschap-afdrachten.vrijgave-intrekken');
        Route::get('lidmaatschap-afdrachten/{soort}/{jaar}/leden-pdf', [LidmaatschapAfdrachtController::class, 'ledenPdf'])
            ->whereIn('soort', ['sponsorcommissie', 'bonboys'])->whereNumber('jaar')->name('lidmaatschap-afdrachten.leden-pdf');

        Route::resource('invoices', InvoiceController::class);
        Route::patch('invoices/{invoice}/mark-paid', [InvoiceController::class, 'markPaid'])->name('invoices.mark-paid');
        Route::get('invoices/{invoice}/pdf', [InvoiceController::class, 'pdf'])->name('invoices.pdf');
        Route::post('invoices/{invoice}/send', [InvoiceController::class, 'send'])->name('invoices.send');
        Route::post('invoices-verzenden', [InvoiceController::class, 'sendBulk'])->name('invoices.send-bulk');

        Route::patch('invoices/{invoice}/mark-sent', [InvoiceController::class, 'markSent'])
            ->name('invoices.mark-sent')
            ->middleware('role:admin');

        // Leads
        Route::middleware('acl:leads.view,leads.manage')->group(function () {
            Route::resource('leads', LeadController::class);
            Route::get('leads/{lead}/convert',  [LeadController::class, 'convertForm'])->name('leads.convert-form');
            Route::post('leads/{lead}/convert', [LeadController::class, 'convert'])->name('leads.convert');
            Route::patch('leads/{lead}/status', [LeadController::class, 'updateStatus'])->name('leads.status');
            Route::patch('leads/{lead}/priority', [LeadController::class, 'updatePriority'])->name('leads.priority');
        });
    });

    Route::middleware('role:admin')->group(function () {
        Route::resource('users', UserController::class)->except('show');
        Route::post('users/{user}/send-welcome', [UserController::class, 'sendWelcome'])->name('users.send-welcome');
        Route::post('users/{user}/impersonate', [ImpersonateController::class, 'start'])->name('users.impersonate');
        Route::get('settings',  [SettingController::class, 'edit'])->name('settings.edit');
        Route::put('settings',  [SettingController::class, 'update'])->name('settings.update');
        Route::get('acl',  [AclController::class, 'edit'])->name('acl.edit');
        Route::put('acl',  [AclController::class, 'update'])->name('acl.update');
    });

    Route::middleware('acl:tasks.view,tasks.manage')->group(function () {
        Route::resource('tasks', TaskController::class)->except('show');
        Route::patch('tasks/{task}/status', [TaskController::class, 'updateStatus'])->name('tasks.status');
        Route::patch('tasks/{task}/priority', [TaskController::class, 'updatePriority'])->name('tasks.priority');
    });

    Route::post('impersonate/stop', [ImpersonateController::class, 'stop'])->name('impersonate.stop')->middleware('auth');

    Route::get('handleiding', fn () => view('handleiding'))->name('handleiding');
});
