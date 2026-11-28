<?php

namespace Tests\Feature;

use App\Models\Item;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StockAdjustmentTest extends TestCase
{
    use RefreshDatabase;

    private function createSampleItem(int $quantity = 20): Item
    {
        return Item::forceCreate([
            'name'     => 'Kertas A4 80gsm',
            'sku'      => 'SKU-' . uniqid(),
            'quantity' => $quantity,
            'price'    => 55000.00,
        ]);
    }

    public function test_penyesuaian_keluar_melebihi_stok_ditolak_422(): void
    {
        $item = $this->createSampleItem(10);

        $response = $this->postJson('/api/stock-adjustments', [
            'item_id'        => $item->id,
            'reference_code' => 'ADJ-ERR-001',
            'type'           => 'out',
            'quantity'       => 15,
            'reason'         => 'Koreksi Opname',
            'notes'          => 'Pengurangan melebihi sisa stok gudang.',
        ]);

        $response->assertStatus(422)
                 ->assertJsonValidationErrors(['quantity']);

        $this->assertDatabaseHas('items', [
            'id'       => $item->id,
            'quantity' => 10,
        ]);
    }

    public function test_barang_rusak_atau_hilang_minimal_10_unit_wajib_notes_15_karakter(): void
    {
        $item = $this->createSampleItem(50);

        $failResponse = $this->postJson('/api/stock-adjustments', [
            'item_id'        => $item->id,
            'reference_code' => 'ADJ-ERR-002',
            'type'           => 'out',
            'quantity'       => 10,
            'reason'         => 'Barang Rusak',
            'notes'          => 'Basah',
        ]);

        $failResponse->assertStatus(422)
                     ->assertJsonValidationErrors(['notes']);

        $this->assertDatabaseHas('items', [
            'id'       => $item->id,
            'quantity' => 50,
        ]);
    }

    public function test_penyesuaian_valid_memperbarui_stok_dan_menolak_duplikat_reference_code(): void
    {
        $item = $this->createSampleItem(20);

        $successResponse = $this->postJson('/api/stock-adjustments', [
            'item_id'        => $item->id,
            'reference_code' => 'ADJ-OK-001',
            'type'           => 'out',
            'quantity'       => 12,
            'reason'         => 'Barang Hilang',
            'notes'          => 'Selisih 12 rim saat audit rak utama tanggal 28 November.',
        ]);

        $successResponse->assertStatus(201);

        $this->assertDatabaseHas('items', [
            'id'       => $item->id,
            'quantity' => 8,
        ]);

        $this->assertDatabaseHas('stock_adjustments', [
            'item_id'        => $item->id,
            'reference_code' => 'ADJ-OK-001',
            'quantity'       => 12,
        ]);

        $duplicateResponse = $this->postJson('/api/stock-adjustments', [
            'item_id'        => $item->id,
            'reference_code' => 'ADJ-OK-001',
            'type'           => 'in',
            'quantity'       => 5,
            'reason'         => 'Retur Supplier',
            'notes'          => 'Pengembalian barang.',
        ]);

        $duplicateResponse->assertStatus(422)
                          ->assertJsonValidationErrors(['reference_code']);
    }
}