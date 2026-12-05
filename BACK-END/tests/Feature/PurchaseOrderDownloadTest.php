<?php

use App\Models\RepairPurchaseOrder;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;

beforeEach(function () {
    config(['app.key' => 'base64:'.base64_encode(random_bytes(32))]);
    Storage::fake('local');
    Storage::fake('public');

    Route::bind('purchaseOrder', fn ($id) => new RepairPurchaseOrder([
        'file_path' => "repair-purchase-orders/{$id}.pdf",
        'original_file_name' => 'order.pdf',
    ]));
});

test('a signed link downloads private and legacy purchase orders', function (string $disk) {
    Storage::disk($disk)->put('repair-purchase-orders/1.pdf', 'purchase order');
    $link = URL::temporarySignedRoute('purchase-orders.download', now()->addMinutes(10), [
        'purchaseOrder' => 1,
    ], absolute: false);

    $this->get($link)->assertDownload('order.pdf')->assertStreamedContent('purchase order');
})->with(['local', 'public']);

test('purchase order downloads reject missing and expired signatures', function () {
    Storage::disk('local')->put('repair-purchase-orders/1.pdf', 'purchase order');

    $this->get('/api/purchase-orders/1/download')->assertForbidden();

    $link = URL::temporarySignedRoute('purchase-orders.download', now()->subMinute(), [
        'purchaseOrder' => 1,
    ], absolute: false);
    $this->get($link)->assertForbidden();
});
