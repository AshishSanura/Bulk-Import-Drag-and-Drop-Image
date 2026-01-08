<?php

namespace Tests\Unit;

use Tests\TestCase;
use App\Models\Product;

class CsvImportTest extends TestCase
{
	public function test_product_upsert_from_csv_without_job()
	{
		$csvPath = storage_path('app/products_test.csv');
		$file = fopen($csvPath, 'w');
		fputcsv($file, ['sku', 'name', 'description', 'price']);

		for ($i = 1; $i <= 10; $i++) {
			fputcsv($file, [
				"SKU{$i}",
				"Product {$i}",
				"This is the description for Product {$i}",
				rand(100, 1000)
			]);
		}
		fclose($file);

		$file = fopen($csvPath, 'r');
		fgetcsv($file); 
		while (($row = fgetcsv($file)) !== false) {
			[$sku, $name, $description, $price] = $row;
			Product::updateOrCreate(
				['sku' => $sku],
				[
					'name'        => $name,
					'description' => $description,
					'price'       => $price,
				]
			);
		}
		fclose($file);

		$this->assertDatabaseCount('products', 10);

		$this->assertDatabaseHas('products', [
			'sku' => 'SKU1',
			'name' => 'Product 1',
			'description' => 'This is the description for Product 1'
		]);

		$this->assertDatabaseHas('products', [
			'sku' => 'SKU10',
			'name' => 'Product 10',
			'description' => 'This is the description for Product 10',
		]);
	}
}