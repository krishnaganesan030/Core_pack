<?php

use App\Http\Controllers\Admin\AdminThemeController;
use App\Http\Controllers\Admin\OrderInvoiceController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/admin');

Route::middleware(['auth'])->prefix('admin')->name('admin.')->group(function (): void {
    Route::post('/theme/switch', [AdminThemeController::class, 'switch'])->name('theme.switch');
});

Route::middleware(['auth'])->prefix('admin/orders')->name('admin.orders.')->group(function (): void {
    Route::get('/invoices/download', [OrderInvoiceController::class, 'downloadSelected'])->name('invoices.download-selected');
    Route::get('/{order}/invoice', [OrderInvoiceController::class, 'download'])->name('invoice.download');
});
Route::get("/admin/media-upload-report/{filename}", function (string $filename) { $safe = basename($filename); $path = "media-upload-reports/".$safe; abort_unless(Illuminate\Support\Facades\Storage::disk("local")->exists($path), 404); return Illuminate\Support\Facades\Storage::disk("local")->download($path, $safe); })->middleware(["web", "auth"])->name("media-upload-report.download");
