<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class ClassifyController extends Controller
{
    public function classify(Request $request)
    {
        try {
            $name = $request->query('name');

            if ($name === null || $name === '') {
                return response()->json([
                    "status" => "error",
                    "message" => "Name query parameter is required"
                ], 400);
            }

            if (!is_string($name)) {
                return response()->json([
                    "status" => "error",
                    "message" => "Name must be a string"
                ], 422);
            }

            $name = trim($name);

            $response = Http::timeout(3)
                ->get('https://api.genderize.io', [
                    'name' => $name
                ]);

            if (!$response->successful()) {
                return response()->json([
                    "status" => "error",
                    "message" => "External API error"
                ], 502);
            }

            $data = $response->json();

            $gender = $data['gender'] ?? null;
            $probability = $data['probability'] ?? 0;
            $count = $data['count'] ?? 0;

            if ($gender === null || $count == 0) {
                return response()->json([
                    "status" => "error",
                    "message" => "No prediction available for the provided name"
                ], 200);
            }

            $sample_size = $count;

            $is_confident = ($probability >= 0.7 && $sample_size >= 100);

            $processed_at = now()->utc()->toISOString();

            return response()->json([
                "status" => "success",
                "data" => [
                    "name" => $name,
                    "gender" => $gender,
                    "probability" => $probability,
                    "sample_size" => $sample_size,
                    "is_confident" => $is_confident,
                    "processed_at" => $processed_at
                ]
            ], 200);

        } catch (\Exception $e) {

            return response()->json([
                "status" => "error",
                "message" => "Internal server error"
            ], 500);
        }
    }
}