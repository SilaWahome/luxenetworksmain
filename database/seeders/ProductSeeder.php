<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    /**
     * Seed initial hardware and tech products into shop_products.
     */
    public function run(): void
    {
        $first = Product::find(1);
        if ($first && str_contains($first->name, 'Test')) {
            $first->update([
                'name' => 'Ray-Ban Meta Smart Glasses (Wayfarer - Matte Black)',
                'description' => 'Capture photos & 1080p video, livestream to Instagram/Facebook, listen to open-ear audio, and chat with Meta AI hands-free. Ultra-lightweight with UV protection.',
                'cost_price' => 38000.00,
                'selling_price' => 45000.00,
                'stock' => 8,
            ]);
        }

        $products = [
            [
                'name' => 'MikroTik hEX S Gigabit Router (RB760iGS)',
                'description' => '5x Gigabit Ethernet ports, 1x SFP 1.25Gbps cage, Dual-Core 880MHz CPU, 256MB RAM, IPsec hardware acceleration. The ultimate compact router for ISP, hotspot, and office networks.',
                'cost_price' => 7800.00,
                'selling_price' => 9500.00,
                'stock' => 25,
            ],
            [
                'name' => 'MikroTik hAP ax² Dual-Band WiFi 6 Router (C52iG-5HaxD2HaxD-TC)',
                'description' => 'Next-gen WiFi 6 (802.11ax) speed with 5x Gigabit Ethernet ports, Quad-Core 864MHz ARM CPU, 1GB RAM, and PoE support. Super-fast wireless coverage with WPA3 security.',
                'cost_price' => 12500.00,
                'selling_price' => 14800.00,
                'stock' => 18,
            ],
            [
                'name' => 'Ubiquiti UniFi U6-Pro WiFi 6 Indoor Access Point',
                'description' => 'Enterprise-grade ceiling/wall AP featuring dual-band WiFi 6, 5.3 Gbps over-the-air throughput, and 300+ concurrent client capacity with seamless roaming.',
                'cost_price' => 21000.00,
                'selling_price' => 24500.00,
                'stock' => 12,
            ],
            [
                'name' => 'MikroTik CRS326-24G-2S+RM 24-Port Gigabit Switch',
                'description' => '24x Gigabit RJ45 ports and 2x 10G SFP+ cages in a 1U rackmount chassis. Dual-boot SwOS/RouterOS for wire-speed Layer 2 switching and Layer 3 routing.',
                'cost_price' => 24000.00,
                'selling_price' => 28000.00,
                'stock' => 10,
            ],
            [
                'name' => 'Cat6 UTP Pure Copper Solid LAN Cable (305m Drum Roll)',
                'description' => 'High-performance 23AWG 100% solid copper 550MHz Category 6 cable. Fluke-test passed, ideal for gigabit CCTV, PoE access points, and structured data cabling.',
                'cost_price' => 9800.00,
                'selling_price' => 12500.00,
                'stock' => 30,
            ],
            // WebApp & Software Development Packages (UGX 500,000 to UGX 1,500,000 | KES 16,667 to KES 50,000)
            [
                'name' => 'Corporate & Business Website Package',
                'description' => 'Custom modern UI/UX design matching your brand, Google SEO optimization, WhatsApp chat integration, lead capture forms, Free SSL & custom company emails.',
                'cost_price' => 12000.00,
                'selling_price' => 16667.00, // UGX 500,000
                'stock' => 99,
            ],
            [
                'name' => 'E-Commerce Online Store WebApp Package',
                'description' => 'Full online store with automated M-Pesa (Paystack) & MTN/Airtel Mobile Money (ioTec) checkout, product catalog, inventory management, and Admin sales dashboard.',
                'cost_price' => 20000.00,
                'selling_price' => 30000.00, // UGX 900,000
                'stock' => 99,
            ],
            [
                'name' => 'Custom WebApp / SaaS & Portal Package',
                'description' => 'Scalable custom web application, POS, or multi-tenant SaaS portal built with Laravel/React/Node.js, role-based dashboards, automated billing & APIs.',
                'cost_price' => 28000.00,
                'selling_price' => 40000.00, // UGX 1,200,000
                'stock' => 99,
            ],
            [
                'name' => 'Enterprise Full-Stack Web & Mobile App Suite',
                'description' => 'Complete enterprise software system with Android/iOS mobile app + cloud backend, payment gateway integration, analytics & dedicated engineering support.',
                'cost_price' => 35000.00,
                'selling_price' => 50000.00, // UGX 1,500,000
                'stock' => 99,
            ],
        ];

        foreach ($products as $item) {
            Product::updateOrCreate(
                ['name' => $item['name']],
                $item
            );
        }
    }
}
