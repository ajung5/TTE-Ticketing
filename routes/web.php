<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\AdminSurveyController;
use App\Http\Controllers\AdminTicketReportController;
use App\Http\Controllers\AdminTicketTransferController;
use App\Http\Controllers\ApplicantNotificationController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LeaderDashboardController;
use App\Http\Controllers\LeaderManagementController;
use App\Http\Controllers\PublicGuideController;
use App\Http\Controllers\PublicSurveyController;
use App\Http\Controllers\PublicTicketController;
use App\Http\Controllers\PublicTrackingController;
use App\Http\Controllers\TicketController;
use App\Http\Controllers\TicketResetResendController;
use App\Http\Controllers\VerifierManagementController;
use App\Http\Controllers\WaTemplateController;
use App\Services\ServiceGuide;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', function (Request $request) {
    return redirect()->route($request->user() !== null ? 'dashboard' : 'public.form');
});
// Theme preference belongs to the current web session (guest or authenticated).
Route::post('/preferensi-tema', function (Request $request) {
    $data = $request->validate(['theme' => ['required', 'string', 'in:light,dark']]);
    $request->session()->put('tte.theme', $data['theme']);

    return response()
        ->json(['theme' => $data['theme']])
        ->header('Cache-Control', 'no-store, private');
})->name('theme.update');
// Public guides are static and require no ticket or applicant identity.
Route::get('/panduan/{guide}', PublicGuideController::class)
    ->whereIn('guide', array_keys(ServiceGuide::FILES))
    ->name('public.guide.show');
Route::get('/tracking', [PublicTrackingController::class, 'show'])->name('public.tracking');
Route::post('/tracking', [PublicTrackingController::class, 'search'])
    ->middleware('throttle:tte-tracking')
    ->name('public.tracking.search');
Route::get('/permohonan', [PublicTicketController::class, 'create'])->name('public.form');
Route::post('/permohonan', [PublicTicketController::class, 'store'])
    ->middleware('throttle:5,10')
    ->name('public.submit');
Route::post('/permohonan/cek-nik', [PublicTicketController::class, 'lookupNik'])
    ->middleware('throttle:tte-nik-lookup')
    ->name('public.lookup-nik');
Route::get('/permohonan/berhasil', [PublicTicketController::class, 'success'])->name(
    'public.success',
);
// Signed URL 30 hari. Survei publik hanya melalui tautan dari notifikasi selesai.
Route::get('/survei/terima-kasih', [PublicSurveyController::class, 'thanks'])->name(
    'public.survey.thanks',
);
Route::get('/survei/{ticket}', [PublicSurveyController::class, 'show'])
    ->middleware(['signed', 'throttle:tte-survey-view'])
    ->name('public.survey.show');
Route::post('/survei/{ticket}', [PublicSurveyController::class, 'store'])
    ->middleware(['signed', 'throttle:tte-survey-submit'])
    ->name('public.survey.store');
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'form'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:6,1')
        ->name('login.submit');
    Route::get('/lupa-password', [AuthController::class, 'forgotForm'])->name('password.request');
    Route::post('/lupa-password', [AuthController::class, 'sendResetEmail'])
        ->middleware('throttle:tte-password-email')
        ->name('password.email');
    Route::get('/reset-password/{token}', [AuthController::class, 'resetForm'])->name(
        'password.reset',
    );
    Route::post('/reset-password', [AuthController::class, 'reset'])
        ->middleware('throttle:6,1')
        ->name('password.update');
});
Route::middleware('auth')->group(function () {
    Route::get('/pimpinan/dashboard', [LeaderDashboardController::class, 'index'])->name(
        'leader.dashboard',
    );
    Route::post('/tickets/{ticket}/applicant-notifications/{notification}/retry', [
        ApplicantNotificationController::class,
        'retry',
    ])
        ->middleware('throttle:6,1')
        ->name('tickets.applicant-notifications.retry');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/profile', [AuthController::class, 'profile'])->name('profile');
    Route::patch('/profile', [AuthController::class, 'updateProfile'])
        ->middleware('throttle:10,1')
        ->name('profile.update');
    Route::post('/profile/password', [AuthController::class, 'changePassword'])
        ->middleware('throttle:6,1')
        ->name('profile.password');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/tickets', [TicketController::class, 'index'])->name('tickets.index');
    Route::get('/tickets/{ticket}', [TicketController::class, 'show'])->name('tickets.show');
    Route::get('/tickets/{ticket}/signature', [TicketController::class, 'signature'])->name(
        'tickets.signature',
    );
    Route::post('/tickets/{ticket}/claim', [TicketController::class, 'claim'])->name(
        'tickets.claim',
    );
    Route::post('/tickets/{ticket}/release', [TicketController::class, 'release'])->name(
        'tickets.release',
    );
    Route::post('/tickets/{ticket}/verify-whatsapp', [
        TicketController::class,
        'verifyWhatsApp',
    ])->name('tickets.verify-whatsapp');
    Route::post('/tickets/{ticket}/whatsapp-fonnte', [TicketController::class, 'queueFonnte'])
        ->middleware('throttle:10,1')
        ->name('tickets.whatsapp.fonnte');
    Route::post('/tickets/{ticket}/whatsapp-layanan', [
        TicketController::class,
        'openServiceWhatsApp',
    ])->name('tickets.whatsapp.service');
    Route::post('/tickets/{ticket}/whatsapp-layanan-confirm', [
        TicketController::class,
        'confirmServiceWhatsApp',
    ])->name('tickets.whatsapp.service.confirm');
    Route::prefix('/tickets/{ticket}/ams-links')
        ->name('tickets.ams-links.')
        ->controller(TicketResetResendController::class)
        ->group(function () {
            Route::post('/', 'store')->middleware('throttle:10,1')->name('store');
            Route::post('/{resend}/whatsapp', 'openWhatsApp')
                ->middleware('throttle:20,1')
                ->name('whatsapp');
            Route::post('/{resend}/confirm', 'confirmWhatsApp')
                ->middleware('throttle:20,1')
                ->name('confirm');
        });

    // Keep previous forms and bookmarks working for reset-passphrase resends.
    Route::post('/tickets/{ticket}/reset-resends', [TicketResetResendController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('tickets.reset-resends.store');
    Route::post('/tickets/{ticket}/reset-resends/{resend}/whatsapp', [
        TicketResetResendController::class,
        'openWhatsApp',
    ])
        ->middleware('throttle:20,1')
        ->name('tickets.reset-resends.whatsapp');
    Route::post('/tickets/{ticket}/reset-resends/{resend}/confirm', [
        TicketResetResendController::class,
        'confirmWhatsApp',
    ])
        ->middleware('throttle:20,1')
        ->name('tickets.reset-resends.confirm');
    Route::post('/tickets/{ticket}/return-for-correction', [
        TicketController::class,
        'returnForCorrection',
    ])->name('tickets.return-for-correction');
    Route::patch('/tickets/{ticket}/email', [TicketController::class, 'updateEmail'])
        ->middleware('throttle:8,10')
        ->name('tickets.email.update');
    Route::post('/tickets/{ticket}/note', [TicketController::class, 'note'])->name('tickets.note');
    Route::post('/tickets/{ticket}/complete', [TicketController::class, 'complete'])->name(
        'tickets.complete',
    );
    Route::post('/tickets/{ticket}/whatsapp', [TicketController::class, 'openWhatsApp'])->name(
        'tickets.whatsapp',
    );
    Route::post('/tickets/{ticket}/whatsapp-confirm', [
        TicketController::class,
        'confirmWhatsApp',
    ])->name('tickets.whatsapp.confirm');
    Route::get('/admin/pengalihan-tiket', [AdminTicketTransferController::class, 'index'])->name(
        'admin.transfers.index',
    );
    Route::post('/admin/pengalihan-tiket/{ticket}', [
        AdminTicketTransferController::class,
        'transfer',
    ])
        ->middleware('throttle:10,1')
        ->name('admin.transfers.store');
    Route::get('/admin/dashboard', [\App\Http\Controllers\AdminOverviewController::class, 'index'])->name('admin.overview');
    Route::get('/admin', [AdminController::class, 'dashboard'])->name('admin.dashboard');
    Route::get('/admin/monitoring', [\App\Http\Controllers\AdminMonitoringController::class, 'index'])
        ->middleware('throttle:60,1')->name('admin.monitoring.index');
    Route::post('/admin/monitoring/export', [\App\Http\Controllers\AdminMonitoringController::class, 'export'])
        ->middleware('throttle:5,1')->name('admin.monitoring.export');
    Route::get('/admin/survei', [AdminSurveyController::class, 'index'])->name(
        'admin.surveys.index',
    );
    Route::post('/admin/survei/export', [AdminSurveyController::class, 'export'])
        ->middleware('throttle:5,1')
        ->name('admin.surveys.export');
    Route::get('/admin/laporan-tiket', [AdminTicketReportController::class, 'index'])->name(
        'admin.reports.tickets.index',
    );
    Route::get('/admin/laporan-tiket/csv', [AdminTicketReportController::class, 'csv'])
        ->middleware('throttle:10,1')
        ->name('admin.reports.tickets.csv');
    Route::get('/admin/otomatisasi', [\App\Http\Controllers\TicketAutomationController::class, 'index'])->name('admin.automation.index');
    Route::put('/admin/otomatisasi', [\App\Http\Controllers\TicketAutomationController::class, 'update'])->middleware('throttle:10,1')->name('admin.automation.update');
    Route::post('/admin/wa-templates/{template}/test', [WaTemplateController::class, 'testSend'])->middleware('throttle:3,5')->name('admin.templates.test');
    Route::get('/admin/wa-templates', [WaTemplateController::class, 'index'])->name(
        'admin.templates.index',
    );
    Route::put('/admin/wa-templates/{template}', [WaTemplateController::class, 'update'])->name(
        'admin.templates.update',
    );
    Route::get('/admin/pimpinan', [LeaderManagementController::class, 'index'])->name(
        'admin.leaders.index',
    );
    Route::post('/admin/pimpinan', [LeaderManagementController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('admin.leaders.store');
    Route::put('/admin/pimpinan/{leader}', [LeaderManagementController::class, 'update'])
        ->middleware('throttle:20,1')
        ->name('admin.leaders.update');
    Route::get('/admin/verifiers', [VerifierManagementController::class, 'index'])->name(
        'admin.verifiers.index',
    );
    Route::post('/admin/verifiers', [VerifierManagementController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('admin.verifiers.store');
    Route::put('/admin/verifiers/{verifier}', [VerifierManagementController::class, 'update'])
        ->middleware('throttle:20,1')
        ->name('admin.verifiers.update');
    Route::delete('/admin/verifiers/{verifier}', [VerifierManagementController::class, 'destroy'])
        ->middleware('throttle:10,1')
        ->name('admin.verifiers.destroy');
    Route::post('/admin/verifiers/{user}/password-reset', [AdminController::class, 'sendResetLink'])
        ->middleware('throttle:10,1')
        ->name('admin.password-reset');
});
