<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Store;
use App\Services\AccessService;
use App\Services\CommerceService;
use App\Services\EntitlementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CatalogTransferController extends Controller
{
    public function export(Request $request, Store $store): StreamedResponse
    {
        app(AccessService::class)->store($request->user(), $store, 'catalog');
        app(AccessService::class)->audit($store, 'catalog.exported', (string) $store->id);

        return response()->streamDownload(function () use ($store) {
            $file = fopen('php://output', 'w');
            fputcsv($file, ['name', 'slug', 'sku', 'price_minor', 'weight_grams', 'stock', 'description']);
            foreach (ProductVariant::where('store_id', $store->id)->where('active', true)->with('product')->lazyById(100) as $v) {
                if (! $v->product) {
                    continue;
                }
                $row = [$v->product->name, $v->product->slug, $v->sku, $v->price_minor, $v->weight_grams, $v->on_hand, $v->product->description];
                fputcsv($file, array_map(fn ($value) => is_string($value) && preg_match('/^[=+@\-\t\r]/', $value) ? "'".$value : $value, $row));
            }
            fclose($file);
        }, 'catalog.csv', ['Content-Type' => 'text/csv', 'Cache-Control' => 'no-store']);
    }

    public function import(Request $request, Store $store): RedirectResponse
    {
        app(AccessService::class)->store($request->user(), $store, 'catalog');
        $request->validate(['file' => 'required|file|mimes:csv,txt|max:2048', 'dry_run' => 'required|boolean']);
        $handle = fopen($request->file('file')->getRealPath(), 'r');
        $header = fgetcsv($handle);
        $expected = ['name', 'slug', 'sku', 'price_minor', 'weight_grams', 'stock', 'description'];
        if ($header !== $expected) {
            fclose($handle);
            throw ValidationException::withMessages(['file' => 'CSV headers must be: '.implode(', ', $expected)]);
        }
        $rows = [];
        $seenSkus = [];
        $seenSlugs = [];
        $errors = [];
        $line = 1;
        while (($row = fgetcsv($handle)) !== false) {
            $line++;
            if ($line > 501) {
                $errors['file'] = 'Import at most 500 products per file.';
                break;
            }
            if (count($row) !== count($header)) {
                $errors['row_'.$line] = "Row {$line}: wrong column count.";

                continue;
            }
            $data = array_combine($header, $row);
            $validator = validator($data, ['name' => 'required|string|max:200', 'slug' => 'required|alpha_dash|max:150', 'sku' => 'required|string|max:120', 'price_minor' => 'required|integer|min:0|max:100000000', 'weight_grams' => 'nullable|integer|min:1|max:10000000', 'stock' => 'required|integer|min:0|max:1000000', 'description' => 'nullable|string|max:30000']);
            if ($validator->fails()) {
                $errors['row_'.$line] = "Row {$line}: ".implode(' ', $validator->errors()->all());

                continue;
            }
            if (isset($seenSkus[$data['sku']]) || isset($seenSlugs[$data['slug']])) {
                $errors['row_'.$line] = "Row {$line}: duplicate SKU or slug in file.";

                continue;
            }
            $seenSkus[$data['sku']] = true;
            $seenSlugs[$data['slug']] = true;
            $rows[] = $data;
        }
        fclose($handle);
        if (! $rows && ! $errors) {
            $errors['file'] = 'The file has no products.';
        }
        if ($errors) {
            throw ValidationException::withMessages($errors);
        }
        DB::transaction(function () use ($rows, $store, $request) {
            Store::whereKey($store->id)->lockForUpdate()->firstOrFail();
            app(EntitlementService::class)->check($store, 'products', $store->products()->count() + count($rows) - 1);
            foreach ($rows as $row) {
                if (ProductVariant::where('store_id', $store->id)->where('sku', $row['sku'])->exists() || Product::withTrashed()->where('store_id', $store->id)->where('slug', $row['slug'])->exists()) {
                    throw ValidationException::withMessages(['file' => 'Import uses create-only duplicate policy. Existing SKU or slug: '.$row['sku']]);
                }
            }
            if ($request->boolean('dry_run')) {
                return;
            }
            foreach ($rows as $row) {
                $product = $store->products()->create(['name' => $row['name'], 'slug' => $row['slug'], 'description' => $row['description'], 'type' => 'physical', 'status' => 'draft']);
                $variant = $product->variants()->create(['store_id' => $store->id, 'sku' => $row['sku'], 'name' => 'Default', 'price_minor' => (int) $row['price_minor'], 'weight_grams' => $row['weight_grams'] ?: null]);
                if ($row['stock'] > 0) {
                    app(CommerceService::class)->adjust($variant, (int) $row['stock'], 'CSV import opening stock', $request->user()->id);
                }
            }
            app(AccessService::class)->audit($store, 'catalog.imported', (string) count($rows));
        }, 3);

        return back()->with('success', $request->boolean('dry_run') ? count($rows).' products validated. No changes made.' : count($rows).' draft products imported.');
    }
}
