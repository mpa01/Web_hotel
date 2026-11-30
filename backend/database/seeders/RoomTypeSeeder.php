<?php

namespace Database\Seeders;

use App\Models\Amenity;
use App\Models\RoomType;
use Illuminate\Database\Seeder;

/**
 * Los 5 tipos de habitación, pensados sobre todo para parejas
 * (36 de las 40 habitaciones son dobles) sin dejar fuera a las familias.
 * Los precios son de ejemplo y se cambian desde el panel de administración.
 */
class RoomTypeSeeder extends Seeder
{
    public function run(): void
    {
        $common = ['wifi', 'breakfast', 'air_conditioning', 'smart_tv', 'safe', 'beach_kit'];

        $types = [
            [
                'slug' => 'doble-brisa', 'capacity' => 2, 'size_m2' => 22, 'base_price' => 110, 'sort_order' => 1,
                'amenities' => $common,
                'es' => ['Doble Brisa', 'Luminosa y tranquila, a pocos pasos de la arena.',
                    'Habitación doble en tonos arena con baño de ducha de lluvia y ventanal al jardín. Todo lo que necesita una escapada en pareja, sin complicaciones.',
                    'Cama de matrimonio (160 cm)'],
                'en' => ['Breeze Double', 'Bright and peaceful, a few steps from the sand.',
                    'A sand-toned double room with a rain shower and a large window onto the garden. Everything a couple\'s getaway needs, nothing it doesn\'t.',
                    'Double bed (160 cm)'],
                'de' => ['Doppelzimmer Brise', 'Hell und ruhig, nur wenige Schritte vom Sand entfernt.',
                    'Doppelzimmer in Sandtönen mit Regendusche und großem Fenster zum Garten. Alles, was ein Kurzurlaub zu zweit braucht.',
                    'Doppelbett (160 cm)'],
            ],
            [
                'slug' => 'doble-vista-mar', 'capacity' => 2, 'size_m2' => 24, 'base_price' => 145, 'sort_order' => 2,
                'amenities' => [...$common, 'sea_view', 'balcony', 'minibar'],
                'es' => ['Doble Vista Mar', 'Despierta con el mar frente a tu ventana.',
                    'Habitación doble con balcón y vistas directas al mar. Desayuna mirando el horizonte y termina el día con la luz del atardecer.',
                    'Cama king size (180 cm)'],
                'en' => ['Sea View Double', 'Wake up with the sea right outside your window.',
                    'A double room with a balcony and direct sea views. Have breakfast facing the horizon and end the day in the sunset light.',
                    'King-size bed (180 cm)'],
                'de' => ['Doppelzimmer Meerblick', 'Wachen Sie mit dem Meer vor dem Fenster auf.',
                    'Doppelzimmer mit Balkon und direktem Meerblick. Frühstücken Sie mit Blick auf den Horizont und genießen Sie das Abendlicht.',
                    'Kingsize-Bett (180 cm)'],
            ],
            [
                'slug' => 'junior-suite-terraza', 'capacity' => 2, 'size_m2' => 34, 'base_price' => 195, 'sort_order' => 3,
                'amenities' => [...$common, 'sea_view', 'terrace', 'minibar', 'coffee_machine', 'bathrobe'],
                'es' => ['Junior Suite Terraza', 'Más espacio y una terraza privada para dos.',
                    'Suite con zona de estar y terraza privada con tumbonas frente al mar. Perfecta para estancias largas o celebraciones especiales.',
                    'Cama king size (180 cm)'],
                'en' => ['Junior Suite with Terrace', 'More space and a private terrace for two.',
                    'A suite with a lounge area and a private sea-facing terrace with sun loungers. Perfect for longer stays or special occasions.',
                    'King-size bed (180 cm)'],
                'de' => ['Junior-Suite mit Terrasse', 'Mehr Platz und eine private Terrasse für zwei.',
                    'Suite mit Sitzbereich und privater Terrasse mit Sonnenliegen zum Meer. Ideal für längere Aufenthalte oder besondere Anlässe.',
                    'Kingsize-Bett (180 cm)'],
            ],
            [
                'slug' => 'suite-atardecer', 'capacity' => 2, 'size_m2' => 45, 'base_price' => 260, 'sort_order' => 4,
                'amenities' => [...$common, 'sea_view', 'terrace', 'jacuzzi', 'minibar', 'coffee_machine', 'bathrobe', 'welcome_cava'],
                'es' => ['Suite Atardecer', 'Jacuzzi exterior y la mejor puesta de sol del hotel.',
                    'Nuestra suite más especial, en la última planta: terraza con jacuzzi exterior orientada al oeste, cava de bienvenida y salón independiente.',
                    'Cama king size (200 cm)'],
                'en' => ['Sunset Suite', 'An outdoor hot tub and the best sunset in the hotel.',
                    'Our most special suite, on the top floor: a west-facing terrace with an outdoor hot tub, welcome cava and a separate lounge.',
                    'King-size bed (200 cm)'],
                'de' => ['Sonnenuntergang-Suite', 'Whirlpool im Freien und der schönste Sonnenuntergang des Hotels.',
                    'Unsere besondere Suite im obersten Stock: Westterrasse mit Whirlpool im Freien, Willkommens-Cava und separatem Wohnbereich.',
                    'Kingsize-Bett (200 cm)'],
            ],
            [
                'slug' => 'familiar-palmeras', 'capacity' => 4, 'size_m2' => 40, 'base_price' => 210, 'sort_order' => 5,
                'amenities' => [...$common, 'balcony', 'minibar', 'sofa_bed', 'kids_kit'],
                'es' => ['Familiar Palmeras', 'Espacio para cuatro, junto a la piscina y el jardín.',
                    'Habitación amplia con dormitorio principal y sofá cama en la zona de estar, en las plantas bajas junto al jardín de palmeras.',
                    'Cama de matrimonio y sofá cama doble'],
                'en' => ['Palm Family Room', 'Room for four, next to the pool and garden.',
                    'A spacious room with a main bedroom and a sofa bed in the lounge area, on the lower floors beside the palm garden.',
                    'Double bed and double sofa bed'],
                'de' => ['Familienzimmer Palmen', 'Platz für vier, direkt am Pool und Garten.',
                    'Geräumiges Zimmer mit Schlafbereich und Schlafsofa im Wohnbereich, in den unteren Etagen am Palmengarten.',
                    'Doppelbett und Doppel-Schlafsofa'],
            ],
        ];

        $amenityIds = Amenity::query()->pluck('id', 'code');

        foreach ($types as $data) {
            $type = RoomType::create([
                'slug' => $data['slug'],
                'capacity' => $data['capacity'],
                'size_m2' => $data['size_m2'],
                'base_price' => $data['base_price'],
                'sort_order' => $data['sort_order'],
                'is_active' => true,
            ]);

            foreach (['es', 'en', 'de'] as $locale) {
                [$name, $short, $description, $bed] = $data[$locale];
                $type->translations()->create([
                    'locale' => $locale,
                    'name' => $name,
                    'short_description' => $short,
                    'description' => $description,
                    'bed_description' => $bed,
                ]);
            }

            $type->amenities()->attach(
                collect($data['amenities'])->map(fn (string $code) => $amenityIds[$code])->all()
            );

            // Ilustraciones incluidas en frontend/public/images/rooms.
            $type->images()->createMany([
                ['path' => "images/rooms/{$data['slug']}.svg", 'is_cover' => true, 'sort_order' => 0],
                ['path' => "images/rooms/{$data['slug']}-detalle.svg", 'is_cover' => false, 'sort_order' => 1],
            ]);
        }
    }
}
