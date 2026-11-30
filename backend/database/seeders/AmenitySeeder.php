<?php

namespace Database\Seeders;

use App\Models\Amenity;
use Illuminate\Database\Seeder;

/**
 * Servicios que pueden incluir las habitaciones, en español, inglés y alemán.
 */
class AmenitySeeder extends Seeder
{
    /** [código, icono, es, en, de] */
    private const AMENITIES = [
        ['wifi', 'wifi', 'Wi-Fi gratuito', 'Free Wi-Fi', 'Kostenloses WLAN'],
        ['breakfast', 'coffee', 'Desayuno incluido', 'Breakfast included', 'Frühstück inklusive'],
        ['air_conditioning', 'snowflake', 'Aire acondicionado', 'Air conditioning', 'Klimaanlage'],
        ['smart_tv', 'tv', 'Smart TV', 'Smart TV', 'Smart-TV'],
        ['safe', 'lock', 'Caja fuerte', 'In-room safe', 'Zimmersafe'],
        ['minibar', 'wine', 'Minibar', 'Minibar', 'Minibar'],
        ['sea_view', 'waves', 'Vistas al mar', 'Sea view', 'Meerblick'],
        ['balcony', 'sun', 'Balcón', 'Balcony', 'Balkon'],
        ['terrace', 'armchair', 'Terraza privada', 'Private terrace', 'Private Terrasse'],
        ['jacuzzi', 'bath', 'Jacuzzi exterior', 'Outdoor hot tub', 'Whirlpool im Freien'],
        ['coffee_machine', 'cup-soda', 'Cafetera de cápsulas', 'Capsule coffee machine', 'Kapselkaffeemaschine'],
        ['bathrobe', 'shirt', 'Albornoz y zapatillas', 'Bathrobe and slippers', 'Bademantel und Hausschuhe'],
        ['welcome_cava', 'wine', 'Cava de bienvenida', 'Welcome cava', 'Willkommens-Cava'],
        ['beach_kit', 'umbrella', 'Kit de playa (toallas y sombrilla)', 'Beach kit (towels and umbrella)', 'Strandset (Handtücher und Sonnenschirm)'],
        ['sofa_bed', 'sofa', 'Sofá cama', 'Sofa bed', 'Schlafsofa'],
        ['kids_kit', 'baby', 'Kit de bienvenida infantil', 'Kids welcome kit', 'Willkommensset für Kinder'],
    ];

    public function run(): void
    {
        foreach (self::AMENITIES as [$code, $icon, $es, $en, $de]) {
            $amenity = Amenity::create(['code' => $code, 'icon' => $icon]);

            $amenity->translations()->createMany([
                ['locale' => 'es', 'name' => $es],
                ['locale' => 'en', 'name' => $en],
                ['locale' => 'de', 'name' => $de],
            ]);
        }
    }
}
