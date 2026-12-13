<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class DomainSearchController extends Controller
{
    private const MARKUP_USD = 3.00;

    private const BASE_TLD_PRICES_USD = [
        'com' => 12.00,
        'net' => 13.00,
        'org' => 12.00,
        'info' => 15.00,
        'biz' => 16.00,
        'co' => 25.00,
        'io' => 39.00,
        'ai' => 69.00,
        'dev' => 14.00,
        'app' => 15.00,
        'tech' => 15.00,
        'africa' => 20.00,
        'co.ke' => 15.00,
        'or.ke' => 15.00,
        'ke' => 25.00,
        'co.ug' => 25.00,
        'or.ug' => 25.00,
        'ug' => 25.00,
    ];

    public function check(Request $request): JsonResponse
    {
        $raw = strtolower(trim((string) $request->query('domain', '')));
        $raw = preg_replace('#^https?://#', '', $raw);
        $raw = preg_replace('#^www\.#', '', $raw);
        $raw = explode('/', $raw)[0];
        $raw = trim($raw, ". \t\n\r\0\x0B");

        if ($raw === '') {
            return response()->json(['error' => 'Please enter a domain name to search.'], 422);
        }

        if (!str_contains($raw, '.')) {
            $raw .= '.com';
        }

        if (!preg_match('/^(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,}$/', $raw)) {
            return response()->json(['error' => 'Please enter a valid domain name (e.g. mybrand.com).'], 422);
        }

        $apiKey = config('services.whoisxml.key');
        if (empty($apiKey)) {
            return response()->json(['error' => 'Domain search API key is not configured.'], 500);
        }

        try {
            $http = Http::timeout(12);
            if (app()->environment('local')) {
                $http = $http->withoutVerifying();
            }

            $response = $http->get('https://domain-availability.whoisxmlapi.com/api/v1', [
                'apiKey' => $apiKey,
                'domainName' => $raw,
                'credits' => 'DA',
            ]);

            if (!$response->successful()) {
                return response()->json(['error' => 'Unable to check domain availability right now. Please try again.'], 502);
            }

            $data = $response->json();
            $info = $data['DomainInfo'] ?? [];
            $availability = strtoupper((string) ($info['domainAvailability'] ?? 'UNKNOWN'));
            $domainName = $info['domainName'] ?? $raw;
            $available = $availability === 'AVAILABLE';

            $pricing = self::pricingForDomain($domainName, $info);
            $finalPrice = $available ? $pricing['total_price_usd'] : null;

            return response()->json([
                'domain' => $domainName,
                'available' => $available,
                'availability' => $availability,
                'base_price_usd' => $available ? $pricing['base_price_usd'] : null,
                'markup_usd' => $available ? $pricing['markup_usd'] : null,
                'price_usd' => $finalPrice,
                'price_formatted' => $available ? $pricing['price_formatted'] : null,
            ]);
        } catch (\Throwable $e) {
            return response()->json(['error' => 'Domain lookup failed: ' . $e->getMessage()], 500);
        }
    }

    public static function pricingForDomain(string $domainName, array $info = []): array
    {
        $basePrice = self::resolveBasePrice($domainName, $info);
        $totalPrice = round($basePrice + self::MARKUP_USD, 2);

        return [
            'base_price_usd' => $basePrice,
            'markup_usd' => self::MARKUP_USD,
            'total_price_usd' => $totalPrice,
            'price_formatted' => '$' . number_format($totalPrice, 2) . ' / yr',
        ];
    }

    private static function resolveBasePrice(string $domainName, array $info = []): float
    {
        if (isset($info['price']) && is_numeric($info['price'])) {
            return (float) $info['price'];
        }

        $parts = explode('.', $domainName);
        if (count($parts) >= 3) {
            $twoLevelTld = $parts[count($parts) - 2] . '.' . $parts[count($parts) - 1];
            if (isset(self::BASE_TLD_PRICES_USD[$twoLevelTld])) {
                return self::BASE_TLD_PRICES_USD[$twoLevelTld];
            }
        }

        $tld = end($parts);
        return self::BASE_TLD_PRICES_USD[$tld] ?? 15.00;
    }
}
