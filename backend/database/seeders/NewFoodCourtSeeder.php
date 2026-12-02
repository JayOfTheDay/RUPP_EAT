<?php

namespace Database\Seeders;

use App\Models\Building;
use App\Models\ProductCategory;
use App\Models\Role;
use App\Models\Store;
use App\Models\StoreApplication;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

/**
 * The New Food Court (between Building C and the football field) and its 10 brand stores:
 * the only stores on RUPP Eat.
 *
 * Logos/banners: database/data/brands (see brands.json for each logo's source).
 * Real logos are brand trademarks used to identify the stores; replace the 4
 * name badges with official logos from the dashboard (Store profile -> Logo).
 * Menus and prices are SAMPLE data for the demo; store owners edit them.
 */
class NewFoodCourtSeeder extends Seeder
{
    private function img(string $id): string
    {
        return "https://images.unsplash.com/photo-$id?w=800&q=70&auto=format&fit=crop";
    }

    public function run(): void
    {
        $court = Building::where('code', 'FC')->firstOrFail();
        $cat = ProductCategory::pluck('id', 'slug');
        $ownerRole = Role::idFor('store_owner');

        // Copy brand images to the public disk (served at /storage/brands/...)
        Storage::disk('public')->makeDirectory('brands');
        foreach (File::files(database_path('data/brands')) as $file) {
            if (in_array($file->getExtension(), ['png', 'jpg'], true)) {
                Storage::disk('public')->put('brands/'.$file->getFilename(), File::get($file->getPathname()));
            }
        }

        $stores = [
            ['mugiya-udon', 'Mugiya Udon Noodle', 'Japanese udon noodles in rich broth, made fresh every day.', '10:00', '20:00', [
                ['Kake Udon', 'noodles', 3.50, '1618841557871-b4664fbf0cb3', 'Classic udon in hot dashi broth with spring onion.'],
                ['Curry Udon', 'noodles', 4.50, '1559847844-5315695dadae', 'Thick udon in Japanese curry sauce.'],
                ['Chicken Katsu Udon', 'noodles', 5.20, '1569050467447-ce54b3bbc37d', 'Udon with crispy chicken katsu.'],
                ['Yaki Udon', 'noodles', 4.50, '1585032226651-759b368d7246', 'Stir-fried udon with vegetables.'],
            ]],
            ['potato-corner', 'Potato Corner', 'Flavored fries: cheese, BBQ, sour cream, chili barbecue.', '09:00', '20:00', [
                ['Flavored Fries (Regular)', 'snacks', 1.80, '1630384060421-cb20d0e0649d', 'Choose cheese, BBQ, sour cream or chili BBQ.'],
                ['Flavored Fries (Large)', 'snacks', 2.80, '1573080496219-bb080dd4f877', 'Bigger share for two.'],
                ['Flavored Fries (Mega)', 'snacks', 3.80, '1541592106381-b31e9677c0e5', 'For the whole study group.'],
                ['Fries & Iced Tea Combo', 'snacks', 2.80, '1556679343-c7306c1976bc', 'Regular fries with iced lemon tea.'],
            ]],
            ['day-one', 'Day One', 'Milk tea × coffee — start your day right.', '07:00', '19:00', [
                ['Day One Signature Milk Tea', 'drinks', 1.75, '1558857563-b371033873b8', 'Black milk tea with brown sugar pearls.'],
                ['Iced Coffee Milk Tea', 'drinks', 2.00, '1553787499-6f9133860278', 'Half coffee, half milk tea.'],
                ['Iced Latte', 'coffee', 1.90, '1517701604599-bb29b565090c', 'Espresso with fresh milk.'],
                ['Iced Khmer Coffee', 'coffee', 1.50, '1461023058943-07fcbe16d735', 'Strong coffee with condensed milk.'],
                ['Fresh Lemon Tea', 'drinks', 1.25, '1556881286-fc6915169721', 'Iced lemon tea with mint.'],
            ]],
            ['chatime', 'Chatime', 'Taiwanese bubble tea: pearl milk tea, roasted milk tea, fruit teas.', '08:00', '20:00', [
                ['Pearl Milk Tea', 'drinks', 2.40, '1558857563-b371033873b8', 'Chatime classic with tapioca pearls.'],
                ['Roasted Milk Tea with Grass Jelly', 'drinks', 2.70, '1553787499-6f9133860278', 'Roasted oolong milk tea, grass jelly.'],
                ['Chocolate Milk Tea with Cream', 'drinks', 2.80, '1627998792088-f8016b438988', 'Cocoa milk tea topped with cream.'],
                ['Lemon Green Tea', 'drinks', 2.30, '1556881286-fc6915169721', 'Jasmine green tea with fresh lemon.'],
            ]],
            ['mixue', 'Mixue', 'Ice cream & tea — soft-serve cones, sundaes and fresh lemonade.', '08:00', '21:00', [
                ['Ice Cream Cone', 'desserts', 0.60, '1623595119708-26b1f7300075', 'Fresh soft-serve vanilla cone.'],
                ['Chocolate Sundae', 'desserts', 1.20, '1563805042-7684c019e1cb', 'Soft-serve with chocolate sauce.'],
                ['Fresh Lemonade', 'drinks', 0.80, '1556881286-fc6915169721', 'Freshly squeezed, big cup.'],
                ['Pearl Milk Tea', 'drinks', 1.20, '1558857563-b371033873b8', 'Milk tea with tapioca pearls.'],
                ['Oreo Milkshake', 'drinks', 1.50, '1572490122747-3968b75cc699', 'Vanilla ice cream blended with Oreo.'],
            ]],
            ['agit-bunsik', 'Agit Bunsik', 'Korean street food: tteokbokki, ramyeon, fried chicken.', '10:00', '20:00', [
                ['Tteokbokki', 'snacks', 3.50, '1580651315530-69c8e0026377', 'Spicy rice cakes with fish cake and egg.'],
                ['Shin Ramyeon', 'noodles', 3.00, '1612929633738-8fe44f7ec841', 'Spicy Korean ramyeon.'],
                ['Korean Fried Chicken', 'snacks', 4.50, '1626645738196-c2a7c87a8f58', 'Crispy fried chicken, sweet-spicy glaze.'],
                ['Bibimbap', 'rice-dishes', 3.80, '1590301157890-4810ed352733', 'Rice with vegetables, egg and gochujang.'],
                ['Mandu (Dumplings)', 'snacks', 2.80, '1534422298391-e4f8c172dddb', 'Steamed Korean dumplings.'],
            ]],
            ['louisa-coffee', 'Louisa Coffee', 'Taiwanese specialty coffee house.', '07:00', '19:00', [
                ['Iced Americano', 'coffee', 2.20, '1461023058943-07fcbe16d735', 'Double espresso over ice.'],
                ['Café Latte', 'coffee', 2.80, '1541167760496-1628856ab772', 'Espresso with silky steamed milk.'],
                ['Cappuccino', 'coffee', 2.80, '1495474472287-4d71bcdd2085', 'Espresso with thick milk foam.'],
                ['Iced Latte', 'coffee', 3.00, '1517701604599-bb29b565090c', 'Espresso, fresh milk and ice.'],
                ['Iced Mocha', 'coffee', 3.20, '1627998792088-f8016b438988', 'Espresso, chocolate and cream.'],
            ]],
            ['snow-yogurt', 'Snow Yogurt', 'Healthy choice: frozen yogurt, Snow Twist and yogurt drinks.', '09:00', '20:00', [
                ['Original Frozen Yogurt', 'desserts', 2.00, '1570197788417-0e82375c9371', 'Tangy frozen yogurt cup.'],
                ['Snow Twist Oreo', 'desserts', 2.50, '1576506295286-5cda18df43e7', 'Frozen yogurt twisted with Oreo.'],
                ['Berry Yogurt Smoothie', 'drinks', 2.20, '1600718374662-0483d2b9da44', 'Blended yogurt with mixed berries.'],
                ['Strawberry Yogurt Cup', 'healthy', 1.80, '1488477181946-6428a0291777', 'Yogurt with fresh strawberries.'],
                ['Yogurt Popsicle', 'desserts', 1.00, '1505394033641-40c6ad1178d7', 'Raspberry yogurt ice pop.'],
            ]],
            ['wee-convenience', 'Wee Convenience Store', 'New life style at RUPP: hot snacks, drinks and daily needs.', '06:30', '21:00', [
                ['Crispy Fried Chicken', 'snacks', 1.50, '1626645738196-c2a7c87a8f58', 'Hot from the warming showcase.'],
                ['Corn Dog', 'snacks', 1.00, null, 'Crispy battered sausage on a stick.'],
                ['Grilled Sausage Skewer', 'snacks', 0.80, null, 'Juicy sausages from the hot showcase.'],
                ['Meatball Skewer', 'snacks', 0.75, null, 'Fish and beef balls on a stick.'],
                ['Steamed Bun', 'snacks', 0.80, null, 'Soft bun, pork or custard filling.'],
                ['Iced Lemon Tea', 'drinks', 0.75, '1556679343-c7306c1976bc', 'Cold bottled lemon tea.'],
            ]],
            ['yangguofu-malatang', 'Yangguofu Malatang', 'Malatang: pick your ingredients, cooked in mala or tomato broth.', '10:00', '21:00', [
                ['Classic Malatang Bowl', 'noodles', 4.50, '1617093727343-374698b1b08d', 'Mala broth with your choice of vegetables, tofu and noodles.'],
                ['Spicy Mala Noodles', 'noodles', 4.00, '1612929633738-8fe44f7ec841', 'Extra-spicy mala noodles.'],
                ['Tomato Broth Malatang', 'noodles', 4.80, '1569718212165-3a8278d5f624', 'Mild tomato soup with egg and noodles.'],
                ['Pork Dumplings (8 pcs)', 'snacks', 2.50, '1534422298391-e4f8c172dddb', 'Handmade dumplings.'],
            ]],
        ];

        // Layout in metres from the food court centre: x = along the road (east +), y = away from the road (north +).
        // Every stall stays well inside the court footprint (40 m x 24 m, see rupp_campus_osm.json "FC").
        // Confirmed on site: Wee (right) and Mugiya Udon (left) side by side in the front row facing the road,
        // Louisa Coffee at the back. The other stalls' positions are estimates.
        $layout = [
            'wee-convenience' => [7, -7, 'Front row, facing the road'],
            'mugiya-udon' => [-2, -7, 'Front row, facing the road (next to Wee)'],
            'yangguofu-malatang' => [-11, -7, 'Front row, west end'],
            'potato-corner' => [-11, 0, 'Middle row'],
            'day-one' => [-3.5, 0, 'Middle row'],
            'chatime' => [3.5, 0, 'Middle row'],
            'mixue' => [11, 0, 'Middle row'],
            'agit-bunsik' => [-8.5, 7, 'Back row'],
            'louisa-coffee' => [0, 7, 'Back row'],
            'snow-yogurt' => [8.5, 7, 'Back row'],
        ];
        // Metres -> degrees, rotated ~8° to follow the campus grid (same as the court footprint)
        $angle = deg2rad(8);
        $offset = function (float $x, float $y) use ($angle): array {
            $rx = $x * cos($angle) - $y * sin($angle);
            $ry = $x * sin($angle) + $y * cos($angle);

            return [$ry / 110600, $rx / 109000];
        };

        foreach ($stores as $i => [$slug, $name, $description, $open, $close, $menu]) {
            [$x, $y, $row] = $layout[$slug];
            [$dLat, $dLng] = $offset($x, $y);
            $owner = User::updateOrCreate(['email' => "owner.$slug@rupp.edu.kh"], [
                'role_id' => $ownerRole,
                'name' => "$name Manager",
                'phone' => sprintf('012 777 %03d', 101 + $i),
                'password' => UserSeeder::PASSWORD,
                'status' => 'active',
                'email_verified_at' => now(),
            ]);

            $store = Store::updateOrCreate(['slug' => $slug], [
                'owner_id' => $owner->id,
                'building_id' => $court->id,
                'name' => $name,
                'description' => $description,
                'location_note' => $row,
                'latitude' => round($court->latitude + $dLat, 7),
                'longitude' => round($court->longitude + $dLng, 7),
                'phone' => sprintf('012 888 %03d', 101 + $i),
                'opening_time' => $open,
                'closing_time' => $close,
                'status' => 'active',
                'is_open' => true,
                'is_featured' => in_array($slug, ['potato-corner', 'chatime', 'mixue'], true),
                'logo_path' => "brands/$slug-logo.png",
                'cover_path' => "brands/$slug-cover.jpg",
            ]);

            foreach ($menu as [$product, $category, $price, $image, $desc]) {
                $store->products()->updateOrCreate(['name' => $product], [
                    'category_id' => $cat[$category] ?? null,
                    'price' => $price,
                    'image_path' => $image ? $this->img($image) : null,
                    'description' => $desc,
                    'stock_quantity' => null,
                    'is_available' => true,
                ]);
            }
        }

        // A pending application from a stall that wants to join the court (admin: Stores -> Applications).
        StoreApplication::updateOrCreate(['applicant_email' => 'newstore@gmail.com'], [
            'applicant_name' => 'Nhem Sokha',
            'applicant_phone' => '097 444 5566',
            'store_name' => 'Num Pang Corner',
            'description' => 'Khmer baguette sandwiches (num pang) and sugarcane juice.',
            'building_id' => $court->id,
            'location_note' => 'New Food Court',
            'status' => 'pending',
        ]);
    }
}
