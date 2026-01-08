<?php

namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\SerializesModels;
use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Support\Facades\Cache;
use Intervention\Image\ImageManager;
use Intervention\Image\Drivers\Gd\Driver;
use Exception;

class ProcessBulkProducts implements ShouldQueue
{
	use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;
	protected $filePath;
	protected $batchSize = 500;

	public int $timeout = 120;
	public int $tries   = 3;

	public function __construct($filePath)
	{
		$this->filePath = $filePath;
	}

	public function handle(): void
	{
		$summary = ['total'=>0,'imported'=>0,'updated'=>0,'invalid'=>0,'duplicates'=>0,'completed'  => false];

		try {
			$fullPath = storage_path('app/public/'.$this->filePath);

			if (!file_exists($fullPath)) {
				throw new Exception('CSV file not found');
			}

			$handle = fopen($fullPath,'r');
			$header = fgetcsv($handle);

			if (!$header) {
				throw new Exception('Invalid CSV header');
			}
			
			$sku_list = [];
			$batch = [];

			while(($row = fgetcsv($handle)) !== false){
				$batch[] = $row;
				if(count($batch) >= $this->batchSize){
					$this->processBatch($batch, $summary, $header, $sku_list);
					$batch = [];
				}
			}

			if (!empty($batch)) {
				$this->processBatch($batch, $summary, $header, $sku_list);
			}

			fclose($handle);
			$summary['completed'] = true;

		} catch(Exception $e){
			$summary['error'] = "CSV Import Failed: ".$e->getMessage();
		}
		Cache::put('csv_import_summary', $summary, 3600);
	}

	private function processBatch(array $batch, array &$summary, array $header, array &$sku_list)
	{
		$manager = new ImageManager(new Driver());

		foreach($batch as $row)
		{
			$summary['total']++;

			if (count($header) !== count($row)) {
				$summary['invalid']++;
				continue;
			}

			$data = array_combine($header, $row);

			$sku  = $data['sku'] ?? null;
			$name = $data['name'] ?? null;
			$description = $data['description'] ?? null;
			$price = $data['price'] ?? null;

			if ($sku === '') {
				$summary['error'] = "Import stopped SKU field is required: SKU missing at row {$summary['total']}";
				Cache::put('csv_import_summary', $summary, 3600);
				throw new Exception($summary['error']);
			}

			if(!$name || !$description || !$price){
				$summary['invalid']++;
			}

			if(in_array($name, $sku_list)){
				$summary['duplicates']++;
			}

			$sku_list[] = $name;
			$product = Product::updateOrCreate(
				['sku'=>$sku],
				[
					'name'=>$data['name'] ?? null,
					'description'=>$data['description'] ?? null,
					'price'=>$data['price'] !== '' && is_numeric($data['price']) ? $data['price'] : null
				]
			);

			$product->wasRecentlyCreated ? $summary['imported']++ : $summary['updated']++;

			if (!empty($data['images'])) {

				$images = array_map('trim', explode(',', $data['images']));
				$primaryImageSet = false;

				foreach ($images as $img) {

					$originalPath = storage_path('app/public/products/' . $img);

					if (!file_exists($originalPath)) {
						continue;
					}

					ProductImage::updateOrCreate(
						[
							'product_id' => $product->id,
							'filename'   => $img,
							'variant'    => 'original'
						],
						['variant' => 'original']
					);

					$image = $manager->read($originalPath);

					foreach ([256, 512, 1024] as $size) {

						$variantPath = storage_path("app/public/products/{$size}_{$img}");

						if (!file_exists($variantPath)) {
							$image
								->resize($size, $size, function ($constraint) {
									$constraint->aspectRatio();
									$constraint->upsize();
								})
								->save($variantPath);
						}

						ProductImage::updateOrCreate(
							[
								'product_id' => $product->id,
								'filename'   => $img,
								'variant'    => $size
							],
							['variant' => $size]
						);
					}

					unset($image);

					if (!$primaryImageSet) {
						$product->update(['primary_image' => $img]);
						$primaryImageSet = true;
					}
				}
			}
		}
		Cache::put('csv_import_summary', $summary, 3600);
	}
}