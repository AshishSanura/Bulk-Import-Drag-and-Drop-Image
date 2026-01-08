<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use App\Jobs\ProcessBulkProducts;
use Exception;

class ProductImportController extends Controller
{
	public function index()
	{
		return view('import');
	}

	public function import(Request $request)
	{
		$validator = Validator::make($request->all(),
			rules: [
				'csv' => 'required|mimes:csv|max:10240',
			],
			messages: [
				'csv.required' => 'Please select a CSV file.',
				'csv.mimes'    => 'Only CSV files are allowed.',
				'csv.max'      => 'CSV file size must be less than 10MB.',
			]
		);
		if ($validator->fails()) {
			return response()->json([
				'status' => 'error',
				'errors' => $validator->errors()
			], 422);
		}
		try {
			if(!$request->hasFile('csv')) {
				return response()->json(['error'=>'CSV file missing'],400);
			}

			$file = $request->file('csv');
			$path = $file->store('csv_imports', 'public');

			ProcessBulkProducts::dispatch($path);

			return response()->json([
				'status'  => 'success',
				'message' => 'CSV uploaded successfully. Processing started.'
			]);
		} catch (Exception $e) {
			return response()->json([
				'status' => 'error',
				'message' => 'Something went wrong while importing CSV.'
			], 500);
		}
	}
}