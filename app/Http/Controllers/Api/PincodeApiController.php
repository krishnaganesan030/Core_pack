<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class PincodeApiController extends Controller
{
    /**
     * Curated offline dictionary for fast fallback and high reliability.
     *
     * @var array<string, array{city: string, district: string, state: string, country: string, area: string, areas: list<string>}>
     */
    private const FALLBACK_PINCODES = [
        // Bangalore / Karnataka
        '560001' => ['city' => 'Bangalore', 'district' => 'Bangalore', 'state' => 'Karnataka', 'country' => 'India', 'area' => 'MG Road', 'areas' => ['MG Road', 'Bangalore G.P.O.', 'Raj Bhavan']],
        '560002' => ['city' => 'Bangalore', 'district' => 'Bangalore', 'state' => 'Karnataka', 'country' => 'India', 'area' => 'City Market', 'areas' => ['City Market', 'Kalasipalyam']],
        '560004' => ['city' => 'Bangalore', 'district' => 'Bangalore', 'state' => 'Karnataka', 'country' => 'India', 'area' => 'Basavanagudi', 'areas' => ['Basavanagudi', 'Gandhi Bazaar']],
        '560011' => ['city' => 'Bangalore', 'district' => 'Bangalore', 'state' => 'Karnataka', 'country' => 'India', 'area' => 'Jayanagar', 'areas' => ['Jayanagar', 'Madhavan Park']],
        '560025' => ['city' => 'Bangalore', 'district' => 'Bangalore', 'state' => 'Karnataka', 'country' => 'India', 'area' => 'Richmond Town', 'areas' => ['Richmond Town', 'Museum Road']],
        '560034' => ['city' => 'Bangalore', 'district' => 'Bangalore', 'state' => 'Karnataka', 'country' => 'India', 'area' => 'Koramangala', 'areas' => ['Koramangala', 'St. John\'s Medical College']],
        '560037' => ['city' => 'Bangalore', 'district' => 'Bangalore', 'state' => 'Karnataka', 'country' => 'India', 'area' => 'Marathahalli', 'areas' => ['Marathahalli', 'HAL']],
        '560038' => ['city' => 'Bangalore', 'district' => 'Bangalore', 'state' => 'Karnataka', 'country' => 'India', 'area' => 'Indiranagar', 'areas' => ['Indiranagar', 'Defense Colony']],
        '560066' => ['city' => 'Bangalore', 'district' => 'Bangalore', 'state' => 'Karnataka', 'country' => 'India', 'area' => 'Whitefield', 'areas' => ['Whitefield', 'EPIP']],
        '560068' => ['city' => 'Bangalore', 'district' => 'Bangalore', 'state' => 'Karnataka', 'country' => 'India', 'area' => 'Bommanahalli', 'areas' => ['Bommanahalli', 'Madivala']],
        '560076' => ['city' => 'Bangalore', 'district' => 'Bangalore', 'state' => 'Karnataka', 'country' => 'India', 'area' => 'Bannerghatta Road', 'areas' => ['Bannerghatta Road', 'Bilekahalli', 'Arakere']],
        '560095' => ['city' => 'Bangalore', 'district' => 'Bangalore', 'state' => 'Karnataka', 'country' => 'India', 'area' => 'Koramangala 6th Block', 'areas' => ['Koramangala 6th Block']],
        '560100' => ['city' => 'Bangalore', 'district' => 'Bangalore', 'state' => 'Karnataka', 'country' => 'India', 'area' => 'Electronic City', 'areas' => ['Electronic City', 'Konappana Agrahara']],
        '560102' => ['city' => 'Bangalore', 'district' => 'Bangalore', 'state' => 'Karnataka', 'country' => 'India', 'area' => 'HSR Layout', 'areas' => ['HSR Layout', 'Agara']],
        '560103' => ['city' => 'Bangalore', 'district' => 'Bangalore', 'state' => 'Karnataka', 'country' => 'India', 'area' => 'Bellandur', 'areas' => ['Bellandur', 'Devarabisanahalli']],

        // Chennai / Tamil Nadu
        '600001' => ['city' => 'Chennai', 'district' => 'Chennai', 'state' => 'Tamil Nadu', 'country' => 'India', 'area' => 'George Town', 'areas' => ['George Town', 'Chennai G.P.O.']],
        '600002' => ['city' => 'Chennai', 'district' => 'Chennai', 'state' => 'Tamil Nadu', 'country' => 'India', 'area' => 'Anna Salai', 'areas' => ['Anna Salai', 'Mount Road']],
        '600004' => ['city' => 'Chennai', 'district' => 'Chennai', 'state' => 'Tamil Nadu', 'country' => 'India', 'area' => 'Mylapore', 'areas' => ['Mylapore', 'Luz']],
        '600006' => ['city' => 'Chennai', 'district' => 'Chennai', 'state' => 'Tamil Nadu', 'country' => 'India', 'area' => 'Nungambakkam', 'areas' => ['Nungambakkam', 'Greams Road']],
        '600017' => ['city' => 'Chennai', 'district' => 'Chennai', 'state' => 'Tamil Nadu', 'country' => 'India', 'area' => 'T. Nagar', 'areas' => ['T. Nagar', 'Thyagaraya Nagar']],
        '600018' => ['city' => 'Chennai', 'district' => 'Chennai', 'state' => 'Tamil Nadu', 'country' => 'India', 'area' => 'Teynampet', 'areas' => ['Teynampet', 'Eldams Road']],
        '600020' => ['city' => 'Chennai', 'district' => 'Chennai', 'state' => 'Tamil Nadu', 'country' => 'India', 'area' => 'Adyar', 'areas' => ['Adyar', 'Kasturba Nagar']],
        '600028' => ['city' => 'Chennai', 'district' => 'Chennai', 'state' => 'Tamil Nadu', 'country' => 'India', 'area' => 'R.A. Puram', 'areas' => ['R.A. Puram', 'Mandaveli']],
        '600040' => ['city' => 'Chennai', 'district' => 'Chennai', 'state' => 'Tamil Nadu', 'country' => 'India', 'area' => 'Anna Nagar', 'areas' => ['Anna Nagar', 'Anna Nagar West']],
        '600042' => ['city' => 'Chennai', 'district' => 'Chennai', 'state' => 'Tamil Nadu', 'country' => 'India', 'area' => 'Velacheri', 'areas' => ['Velacheri', 'Velachery East']],
        '600096' => ['city' => 'Chennai', 'district' => 'Chennai', 'state' => 'Tamil Nadu', 'country' => 'India', 'area' => 'Perungudi', 'areas' => ['Perungudi', 'OMR']],
        '600100' => ['city' => 'Chennai', 'district' => 'Kanchipuram', 'state' => 'Tamil Nadu', 'country' => 'India', 'area' => 'Medavakkam', 'areas' => ['Medavakkam']],

        // Mumbai / Maharashtra
        '400001' => ['city' => 'Mumbai', 'district' => 'Mumbai', 'state' => 'Maharashtra', 'country' => 'India', 'area' => 'Fort', 'areas' => ['Fort', 'Mumbai G.P.O.', 'Stock Exchange']],
        '400002' => ['city' => 'Mumbai', 'district' => 'Mumbai', 'state' => 'Maharashtra', 'country' => 'India', 'area' => 'Kalbadevi', 'areas' => ['Kalbadevi', 'Marine Lines']],
        '400005' => ['city' => 'Mumbai', 'district' => 'Mumbai', 'state' => 'Maharashtra', 'country' => 'India', 'area' => 'Colaba', 'areas' => ['Colaba', 'Cuffe Parade']],
        '400020' => ['city' => 'Mumbai', 'district' => 'Mumbai', 'state' => 'Maharashtra', 'country' => 'India', 'area' => 'Churchgate', 'areas' => ['Churchgate', 'Nariman Point']],
        '400050' => ['city' => 'Mumbai', 'district' => 'Mumbai Suburban', 'state' => 'Maharashtra', 'country' => 'India', 'area' => 'Bandra West', 'areas' => ['Bandra West', 'Pali Hill']],
        '400053' => ['city' => 'Mumbai', 'district' => 'Mumbai Suburban', 'state' => 'Maharashtra', 'country' => 'India', 'area' => 'Andheri West', 'areas' => ['Andheri West', 'Lokhandwala']],
        '400069' => ['city' => 'Mumbai', 'district' => 'Mumbai Suburban', 'state' => 'Maharashtra', 'country' => 'India', 'area' => 'Andheri East', 'areas' => ['Andheri East', 'MIDC']],
        '400076' => ['city' => 'Mumbai', 'district' => 'Mumbai Suburban', 'state' => 'Maharashtra', 'country' => 'India', 'area' => 'Powai', 'areas' => ['Powai', 'IIT Bombay']],
        '411001' => ['city' => 'Pune', 'district' => 'Pune', 'state' => 'Maharashtra', 'country' => 'India', 'area' => 'Pune Station', 'areas' => ['Pune Station', 'Camp']],
        '411014' => ['city' => 'Pune', 'district' => 'Pune', 'state' => 'Maharashtra', 'country' => 'India', 'area' => 'Viman Nagar', 'areas' => ['Viman Nagar']],

        // Delhi / NCR
        '110001' => ['city' => 'New Delhi', 'district' => 'Central Delhi', 'state' => 'Delhi', 'country' => 'India', 'area' => 'Connaught Place', 'areas' => ['Connaught Place', 'Janpath']],
        '110016' => ['city' => 'New Delhi', 'district' => 'South Delhi', 'state' => 'Delhi', 'country' => 'India', 'area' => 'Hauz Khas', 'areas' => ['Hauz Khas', 'Green Park']],
        '110019' => ['city' => 'New Delhi', 'district' => 'South East Delhi', 'state' => 'Delhi', 'country' => 'India', 'area' => 'Nehru Place', 'areas' => ['Nehru Place', 'Kalkaji']],
        '110020' => ['city' => 'New Delhi', 'district' => 'South Delhi', 'state' => 'Delhi', 'country' => 'India', 'area' => 'Okhla', 'areas' => ['Okhla Industrial Area']],
        '122001' => ['city' => 'Gurugram', 'district' => 'Gurugram', 'state' => 'Haryana', 'country' => 'India', 'area' => 'Old Gurugram', 'areas' => ['Gurugram']],
        '122002' => ['city' => 'Gurugram', 'district' => 'Gurugram', 'state' => 'Haryana', 'country' => 'India', 'area' => 'DLF Phase 1', 'areas' => ['DLF Phase 1', 'Sikanderpur']],
        '201301' => ['city' => 'Noida', 'district' => 'Gautam Buddha Nagar', 'state' => 'Uttar Pradesh', 'country' => 'India', 'area' => 'Sector 1-10', 'areas' => ['Sector 16', 'Sector 18']],

        // Hyderabad / Telangana
        '500001' => ['city' => 'Hyderabad', 'district' => 'Hyderabad', 'state' => 'Telangana', 'country' => 'India', 'area' => 'Hyderabad G.P.O.', 'areas' => ['Hyderabad G.P.O.', 'Abids']],
        '500034' => ['city' => 'Hyderabad', 'district' => 'Hyderabad', 'state' => 'Telangana', 'country' => 'India', 'area' => 'Banjara Hills', 'areas' => ['Banjara Hills']],
        '500081' => ['city' => 'Hyderabad', 'district' => 'Ranga Reddy', 'state' => 'Telangana', 'country' => 'India', 'area' => 'Madhapur', 'areas' => ['Madhapur', 'Hitech City']],

        // Kolkata / West Bengal
        '700001' => ['city' => 'Kolkata', 'district' => 'Kolkata', 'state' => 'West Bengal', 'country' => 'India', 'area' => 'B.B.D. Bagh', 'areas' => ['B.B.D. Bagh', 'Kolkata G.P.O.']],
        '700016' => ['city' => 'Kolkata', 'district' => 'Kolkata', 'state' => 'West Bengal', 'country' => 'India', 'area' => 'Park Street', 'areas' => ['Park Street', 'Russell Street']],
        '700091' => ['city' => 'Kolkata', 'district' => 'North 24 Parganas', 'state' => 'West Bengal', 'country' => 'India', 'area' => 'Salt Lake', 'areas' => ['Salt Lake Sector 5']],
    ];

    /**
     * Resolve city, state, district and area by postal pincode.
     */
    public function show(Request $request, ?string $code = null): JsonResponse
    {
        $rawCode = (string) ($code ?? $request->query('code') ?? $request->query('pincode') ?? '');
        $pincode = preg_replace('/\D/', '', trim($rawCode));

        if (strlen($pincode) !== 6) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid pincode format. Indian postal codes must be exactly 6 digits.',
                'pincode' => $rawCode,
            ], 400);
        }

        $cacheKey = "pincode_lookup_{$pincode}";
        $data = Cache::remember($cacheKey, now()->addDays(30), function () use ($pincode): ?array {
            return $this->resolvePincode($pincode);
        });

        if (! $data) {
            return response()->json([
                'success' => false,
                'message' => "No address details found for pincode {$pincode}.",
                'pincode' => $pincode,
            ], 404);
        }

        return response()->json($data, 200);
    }

    /**
     * Resolve postal information from external India Post service with local fallback.
     *
     * @return array{pincode: string, city: string, district: string, state: string, country: string, area: string, areas: list<string>}|null
     */
    private function resolvePincode(string $pincode): ?array
    {
        // 1. Try Live Postal Pincode API
        try {
            $response = Http::timeout(6)
                ->withHeaders([
                    'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36',
                    'Accept' => 'application/json',
                ])
                ->get("https://api.postalpincode.in/pincode/{$pincode}");

            if ($response->successful()) {
                $body = $response->json();
                if (is_array($body) && isset($body[0]['Status']) && $body[0]['Status'] === 'Success' && ! empty($body[0]['PostOffice'])) {
                    $offices = (array) $body[0]['PostOffice'];

                    $allAreas = [];
                    foreach ($offices as $office) {
                        if (! empty($office['Name'])) {
                            $allAreas[] = trim((string) $office['Name']);
                        }
                    }
                    $allAreas = array_values(array_unique(array_filter($allAreas)));

                    // Prefer Head Post Office, then Delivery Sub Post Office, then Delivery office, otherwise first
                    $primary = $offices[0];
                    foreach ($offices as $office) {
                        if (($office['BranchType'] ?? '') === 'Head Post Office') {
                            $primary = $office;
                            break;
                        }
                    }
                    if (($primary['BranchType'] ?? '') !== 'Head Post Office') {
                        foreach ($offices as $office) {
                            if (($office['DeliveryStatus'] ?? '') === 'Delivery') {
                                $primary = $office;
                                break;
                            }
                        }
                    }

                    $city = trim((string) ($primary['District'] ?? $primary['Division'] ?? $primary['Block'] ?? ''));
                    $district = trim((string) ($primary['District'] ?? $city));
                    $state = trim((string) ($primary['State'] ?? ''));
                    $country = trim((string) ($primary['Country'] ?? 'India'));
                    $area = trim((string) ($primary['Name'] ?? ($allAreas[0] ?? $city)));

                    return [
                        'pincode' => $pincode,
                        'city' => $city,
                        'district' => $district,
                        'state' => $state,
                        'country' => $country,
                        'area' => $area,
                        'areas' => $allAreas,
                    ];
                }
            }
        } catch (Throwable $e) {
            Log::info("Pincode API online lookup failed for {$pincode}: ".$e->getMessage());
        }

        // 2. Offline Curated Fallback
        if (isset(self::FALLBACK_PINCODES[$pincode])) {
            $fallback = self::FALLBACK_PINCODES[$pincode];

            return [
                'pincode' => $pincode,
                'city' => $fallback['city'],
                'district' => $fallback['district'],
                'state' => $fallback['state'],
                'country' => $fallback['country'],
                'area' => $fallback['area'],
                'areas' => $fallback['areas'],
            ];
        }

        return null;
    }
}
