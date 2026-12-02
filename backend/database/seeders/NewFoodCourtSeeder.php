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
 * Menus: real item names and prices from each brand's own listings, checked Dec 2026:
 *   Snow Yogurt   - foodpanda "Snow Yogurt (RUPP)" (the campus branch)
 *   Potato Corner - foodpanda (Chip Mong 271), regular prices
 *   Day One       - foodpanda (Midtown Mall), regular prices
 *   Chatime       - foodpanda (AEON Mall Phnom Penh), regular size
 *   Mixue         - foodpanda (Olympic); cone price from a local food review
 *   Louisa Coffee - foodpanda (Champuvoin) and the Louisa Cambodia Facebook page
 *   Mugiya Udon   - Facebook page and foodpanda (60M Mall); in-store (poster) prices
 *   Yangguofu     - Facebook page (sets from $4.99, free jasmine rice)
 * Agit Bunsik and Wee publish no price list: their items are real but prices are ESTIMATES.
 * Campus stall prices can differ slightly from the delivery apps; store owners edit them.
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

        // Photos (Unsplash) reused across similar items; null shows the app's placeholder.
        $p = [
            'milktea' => '1558857563-b371033873b8', 'coffeemilk' => '1553787499-6f9133860278', 'latte' => '1517701604599-bb29b565090c',
            'americano' => '1461023058943-07fcbe16d735', 'lemontea' => '1556881286-fc6915169721', 'choc' => '1627998792088-f8016b438988',
            'cone' => '1623595119708-26b1f7300075', 'sundae' => '1563805042-7684c019e1cb', 'shake' => '1572490122747-3968b75cc699',
            'fries' => '1630384060421-cb20d0e0649d', 'fries2' => '1573080496219-bb080dd4f877', 'fries3' => '1541592106381-b31e9677c0e5',
            'icedtea' => '1556679343-c7306c1976bc', 'chicken' => '1626645738196-c2a7c87a8f58', 'udon' => '1618841557871-b4664fbf0cb3',
            'curryudon' => '1559847844-5315695dadae', 'katsu' => '1569050467447-ce54b3bbc37d', 'yakiudon' => '1585032226651-759b368d7246',
            'tteok' => '1580651315530-69c8e0026377', 'ramyeon' => '1612929633738-8fe44f7ec841', 'rice' => '1590301157890-4810ed352733',
            'dumpling' => '1534422298391-e4f8c172dddb', 'cappuccino' => '1495474472287-4d71bcdd2085', 'cafelatte' => '1541167760496-1628856ab772',
            'froyo' => '1570197788417-0e82375c9371', 'twist' => '1576506295286-5cda18df43e7', 'smoothie' => '1600718374662-0483d2b9da44',
            'yogurt' => '1488477181946-6428a0291777', 'popsicle' => '1505394033641-40c6ad1178d7', 'mala' => '1617093727343-374698b1b08d',
            'tomato' => '1569718212165-3a8278d5f624',
        ];

        // Menus: real item names and prices researched in Dec 2026 (see the class docblock for sources).
        // Rows: [name, category slug, price USD, photo key|null, description]
        $stores = [
            ['mugiya-udon', 'Mugiya Udon Noodle', 'Japanese udon, mini donburi, set meals and sushi tacos.', '10:00', '20:00', [
                ['Niku Tama Udon', 'noodles', 6.00, 'udon', 'Udon with seasoned beef and a soft-poached egg.'],
                ['Tonkatsu Udon', 'noodles', 5.50, 'katsu', 'Udon soup with a crispy breaded pork cutlet.'],
                ['Chicken Katsu Udon', 'noodles', 5.00, 'katsu', 'Udon soup with crispy chicken katsu.'],
                ['Tempura Udon', 'noodles', 5.50, 'udon', 'Udon soup topped with shrimp tempura.'],
                ['Kimchi Udon', 'noodles', 5.50, 'udon', 'Spicy udon with Korean kimchi.'],
                ['Yakiniku Udon', 'noodles', 5.50, 'udon', 'Udon with grilled yakiniku beef.'],
                ['Curry Udon', 'noodles', 5.50, 'curryudon', 'Thick udon in Japanese curry sauce.'],
                ['Kake Udon', 'noodles', 3.60, 'udon', 'Classic udon in hot dashi broth.'],
                ['Yaki Udon', 'noodles', 5.00, 'yakiudon', 'Stir-fried udon with vegetables.'],
                ['Hiyashi Udon', 'noodles', 4.60, 'udon', 'Chilled udon with dipping sauce.'],
                ['Nabe Kazoku (Family Hot Pot)', 'noodles', 9.20, null, 'Udon hot pot to share; pick miso, ramen, suki or sukiyaki soup.'],
                ['Khmer-Japanese Rice', 'rice-dishes', 3.90, 'rice', 'Grilled meat on rice with egg, Khmer-Japanese style.'],
                ['Mini Tempura Don', 'rice-dishes', 3.50, 'rice', 'Small rice bowl with tempura.'],
                ['Mini Gyu Don', 'rice-dishes', 3.60, 'rice', 'Small beef rice bowl.'],
                ['Mini Chicken Teriyaki Don', 'rice-dishes', 2.20, 'rice', 'Small rice bowl with teriyaki chicken.'],
                ['Mini Spicy Chicken Don', 'rice-dishes', 2.20, 'rice', 'Small rice bowl with spicy chicken.'],
                ['Mini Oyako Don', 'rice-dishes', 2.20, 'rice', 'Chicken and egg on rice.'],
                ['Mini Katsu Don', 'rice-dishes', 2.20, 'katsu', 'Pork cutlet and egg on rice.'],
                ['Mini Chicken Katsu Curry Don', 'rice-dishes', 2.20, 'curryudon', 'Chicken katsu with curry on rice.'],
                ['Mini Kakiage Don', 'rice-dishes', 2.20, 'rice', 'Mixed vegetable tempura on rice.'],
                ['Mini Tamago Don', 'rice-dishes', 1.50, 'rice', 'Japanese egg on rice.'],
                ['Cow Tongue Rice', 'rice-dishes', 2.60, 'rice', 'Sliced beef tongue on rice.'],
                ['Chicken Katsu Set', 'rice-dishes', 5.50, 'katsu', 'Chicken katsu with rice, miso soup and sides.'],
                ['Tonkatsu Set', 'rice-dishes', 5.50, 'katsu', 'Pork cutlet with rice, miso soup and sides.'],
                ['Karaage Set', 'rice-dishes', 5.50, 'chicken', 'Japanese fried chicken with rice and miso soup.'],
                ['Chicken Wing Set', 'rice-dishes', 5.50, 'chicken', 'Fried chicken wings with rice and miso soup.'],
                ['Buta Shogayaki Set', 'rice-dishes', 5.50, null, 'Ginger pork with rice and miso soup.'],
                ['Katsu Jyu', 'rice-dishes', 5.50, 'katsu', 'Pork katsu and egg over rice in a box.'],
                ['Self Love Set', 'rice-dishes', 6.99, null, 'Set meal for one (udon, rice bowl and sides).'],
                ['Quail Egg Sushi Taco', 'snacks', 2.80, null, 'Crispy nori taco with sushi rice and quail egg.'],
                ['California Sushi Taco', 'snacks', 3.50, null, 'Crab, avocado and roe in a crispy nori taco.'],
                ['Spicy Tuna Sushi Taco', 'snacks', 3.80, null, 'Spicy tuna in a crispy nori taco.'],
                ['Chicken Teriyaki Sushi Taco', 'snacks', 3.80, null, 'Teriyaki chicken in a crispy nori taco.'],
                ['Shrimp Sushi Taco', 'snacks', 4.50, null, 'Shrimp tempura in a crispy nori taco.'],
                ['Salmon Sushi Taco', 'snacks', 4.80, null, 'Salmon in a crispy nori taco.'],
                ['Shrimp Tempura (2 pcs)', 'snacks', 2.00, null, 'Crispy shrimp tempura.'],
                ['Tori Karaage', 'snacks', 1.20, 'chicken', 'Japanese fried chicken pieces.'],
                ['Ebi Fry', 'snacks', 2.00, null, 'Breaded fried shrimp.'],
                ['Onigiri', 'snacks', 2.00, null, 'Japanese rice ball.'],
                ['Miso Soup', 'snacks', 1.00, null, 'Bowl of miso soup.'],
                ['Steamed Rice', 'rice-dishes', 0.80, 'rice', 'Bowl of Japanese rice.'],
            ]],
            ['potato-corner', 'Potato Corner', 'Flavored fries, chicken wings, nuggets and party boxes.', '09:00', '20:00', [
                ['Flavored Fries', 'snacks', 2.20, 'fries', 'Cheese, BBQ, sour cream or chili BBQ flavor.'],
                ['Chicken Nuggets', 'snacks', 4.00, 'chicken', 'Crispy chicken nuggets with dip.'],
                ['Nuggets (5 pcs)', 'snacks', 3.30, 'chicken', 'Five crispy chicken nuggets.'],
                ['Chicken Wings (3 pcs)', 'snacks', 4.40, 'chicken', 'Three flavored chicken wings.'],
                ['Chicken Wings (4 pcs)', 'snacks', 5.90, 'chicken', 'Four flavored chicken wings.'],
                ['Chicken Wings (5 pcs)', 'snacks', 6.80, 'chicken', 'Five flavored chicken wings.'],
                ['Chicken Wings (6 + 2 free)', 'snacks', 8.80, 'chicken', 'Eight wings for the price of six.'],
                ['Smoked Chicken Sausage', 'snacks', 2.70, null, 'Smoked chicken sausage bites.'],
                ['Super Fries & Chicken Nuggets', 'snacks', 5.20, 'fries2', 'Flavored fries with 4 nuggets.'],
                ['Super Smoked Chicken Sausage', 'snacks', 5.20, 'fries2', 'Flavored fries with 8 sausage bites.'],
                ['Party Box 1: Nuggets & Chicken Pops', 'snacks', 7.30, 'fries3', '6 nuggets and 9 chicken pops.'],
                ['Party Box 2: Large Fries, Nuggets & Chicken', 'snacks', 9.00, 'fries3', 'Large fries, 6 nuggets and 9 chicken pops.'],
                ['Party Box 4: Jumbo Fries, Nuggets & Chicken Pops', 'snacks', 9.60, 'fries3', 'Jumbo fries, 6 nuggets and 9 chicken pops.'],
                ['Party Box 5: Nuggets, Chicken Pops & Sausage', 'snacks', 9.00, 'fries3', '6 nuggets, 9 chicken pops and 16 sausage bites.'],
                ['Cheese Sauce', 'snacks', 0.50, null, 'Extra cheese dip.'],
                ['Coke', 'drinks', 1.20, null, 'Soft drink.'],
                ['Sprite', 'drinks', 1.20, null, 'Soft drink.'],
                ['Fanta', 'drinks', 1.20, null, 'Soft drink.'],
                ['Lime Soda', 'drinks', 2.00, 'lemontea', 'Fresh lime with soda.'],
                ['Mineral Water', 'drinks', 0.60, null, 'Bottled water.'],
            ]],
            ['day-one', 'Day One', 'Modern milk tea × coffee: fresh-milk teas, perfume lemon teas and fruit teas.', '07:00', '19:00', [
                ['Premium Black Modern Milk Tea', 'drinks', 3.30, 'milktea', 'Premium black tea with fresh milk.'],
                ['Premium Jasmine Modern Milk Tea', 'drinks', 3.60, 'milktea', 'Premium jasmine green tea with fresh milk.'],
                ['Premium White Peach Oolong Modern Milk Tea', 'drinks', 3.30, 'milktea', 'White peach oolong with fresh milk.'],
                ['Premium Gardenia Flower Modern Milk Tea', 'drinks', 3.30, 'milktea', 'Gardenia green tea with fresh milk.'],
                ['Premium Matcha Cheese Jasmine Modern Milk Tea', 'drinks', 4.20, 'milktea', 'Jasmine milk tea with matcha cheese foam (16 oz).'],
                ['Premium Jasmine Matcha', 'drinks', 3.80, null, 'Jasmine green tea with matcha cheese foam (16 oz).'],
                ['Brown Sugar Bubble Modern Fresh Milk Tea', 'drinks', 3.50, 'milktea', 'Brown sugar boba, fresh milk and tea.'],
                ['Matcha Light Milk Tea', 'drinks', 3.80, null, 'Light matcha milk tea (16 oz).'],
                ['Strawberry Matcha', 'drinks', 4.20, null, 'Strawberry and matcha with milk (16 oz).'],
                ['Phnom Penh Classic Milk Coffee', 'coffee', 2.80, 'coffeemilk', 'Khmer-style milk coffee (16 oz).'],
                ['Americano', 'coffee', 2.20, 'americano', 'Espresso and water (16 oz).'],
                ['Café Latte', 'coffee', 2.60, 'latte', 'Espresso with milk (16 oz).'],
                ['Sea Salt Latte', 'coffee', 3.00, 'latte', 'Latte with sea salt cream (16 oz).'],
                ['Jasmine Coffee Latte', 'coffee', 3.50, 'latte', 'Espresso with jasmine-infused milk.'],
                ['Jasmine Espresso', 'coffee', 3.20, 'americano', 'Jasmine tea topped with a shot of espresso.'],
                ['Lemon Tea', 'drinks', 3.20, 'lemontea', 'Iced lemon tea (22 oz).'],
                ['Perfume Lemon Black Tea', 'drinks', 3.60, 'lemontea', 'Black tea with perfume lemon (22 oz).'],
                ['Rose White Peach Oolong Lemon Tea', 'drinks', 3.60, 'lemontea', 'Rose and white peach oolong with lemon (22 oz).'],
                ['Guava Perfume Lemon Tea', 'drinks', 3.85, 'lemontea', 'Guava with perfume lemon tea (22 oz).'],
                ['Orange Perfume Lemon Tea', 'drinks', 4.20, 'lemontea', 'Orange with perfume lemon tea (22 oz).'],
                ['Red Grape Perfume Lemon Tea', 'drinks', 3.85, 'lemontea', 'Red grape with perfume lemon tea (22 oz).'],
                ['Pomelo Fruit Tea', 'drinks', 3.40, 'icedtea', 'Pomelo with green tea.'],
                ['Green Grape Fruit Tea', 'drinks', 3.40, 'icedtea', 'Green grape with green tea.'],
                ['Orange Fruit Tea', 'drinks', 3.40, 'icedtea', 'Fresh orange with green tea.'],
                ['Green Grape Slushie', 'drinks', 3.90, 'smoothie', 'Green grape slush with green tea.'],
                ['Red Grape Slushie', 'drinks', 3.90, 'smoothie', 'Red grape slush with jasmine green tea.'],
            ]],
            ['chatime', 'Chatime', 'Taiwanese bubble tea: milk teas, fruit teas, mousse and QQ jelly drinks.', '08:00', '20:00', [
                ['Chatime Milk Tea', 'drinks', 2.30, 'milktea', 'The iconic Chatime milk tea (R).'],
                ['Chatime Pearl Milk Tea', 'drinks', 2.80, 'milktea', 'Signature milk tea with pearls.'],
                ['Brown Sugar Pearl Milk Tea', 'drinks', 2.90, 'milktea', 'Brown sugar milk tea with pearls.'],
                ['Roasted Pearl Milk Tea', 'drinks', 3.00, 'milktea', 'Roasted tea milk tea with pearls.'],
                ['Brown Sugar Milk Tea', 'drinks', 2.40, 'milktea', 'Fresh milk tea with brown sugar.'],
                ['Hazelnut Milk Tea', 'drinks', 2.60, 'milktea', 'Milk tea with a hint of hazelnut.'],
                ['Caramel Milk Tea', 'drinks', 2.60, 'milktea', 'Milk tea with caramel.'],
                ['Chocolate Hazelnut Milk Tea', 'drinks', 2.80, 'choc', 'Chocolate and hazelnut milk tea.'],
                ['Chocolate Milk Tea', 'drinks', 2.30, 'choc', 'Chocolate milk tea.'],
                ['Oolong Milk Tea', 'drinks', 2.50, 'milktea', 'Toasty oolong milk tea.'],
                ['Roasted Milk Tea', 'drinks', 2.50, 'milktea', 'Milk tea with roasted tea flavor.'],
                ['Matcha Milk Tea', 'drinks', 2.30, null, 'Japanese matcha with milk.'],
                ['Grass Jelly Black Tea', 'drinks', 2.50, 'icedtea', 'Black tea with grass jelly.'],
                ['Milky Taro Delight', 'drinks', 3.00, 'shake', 'Taro milk tea with whipped cream.'],
                ['Pudding Taro Delight', 'drinks', 3.50, 'shake', 'Taro milk tea with pudding.'],
                ['Oreo Chocolate Delight', 'drinks', 2.70, 'shake', 'Chocolate smoothie blended with Oreo.'],
                ['Oreo Hazelnut Delight', 'drinks', 2.90, 'shake', 'Hazelnut smoothie blended with Oreo.'],
                ['Matcha Red Bean Smoothie', 'drinks', 2.90, 'smoothie', 'Matcha smoothie with red bean.'],
                ['Mango Smoothie', 'drinks', 2.40, 'smoothie', 'Mango blended with milk.'],
                ['Passion Fruit Smoothie', 'drinks', 2.40, 'smoothie', 'Passion fruit smoothie.'],
                ['Brown Sugar Latte', 'drinks', 2.40, 'milktea', 'Fresh milk with brown sugar.'],
                ['Matcha Latte', 'drinks', 2.40, null, 'Matcha with fresh milk.'],
                ['Roasted Tea Latte', 'drinks', 2.70, 'milktea', 'Roasted tea with fresh milk.'],
                ['Peach Green Tea', 'drinks', 2.30, 'icedtea', 'Green tea with ripe peach.'],
                ['Mango Green Tea', 'drinks', 2.30, 'icedtea', 'Green tea with mango.'],
                ['Lychee Green Tea', 'drinks', 2.40, 'icedtea', 'Green tea with lychee.'],
                ['Passion Fruit Black Tea', 'drinks', 2.30, 'icedtea', 'Black tea with passion fruit.'],
                ['Honey Black Tea', 'drinks', 2.20, 'icedtea', 'Black tea sweetened with honey.'],
                ['Passion Fruit QQ Jelly', 'drinks', 2.60, 'icedtea', 'Passion fruit juice with QQ jelly.'],
                ['Lychee QQ Jelly', 'drinks', 2.80, 'icedtea', 'Lychee juice with QQ jelly.'],
                ['Mango Mousse', 'drinks', 2.70, 'smoothie', 'Mango drink with mousse foam.'],
                ['Chocolate Mousse', 'drinks', 2.70, 'choc', 'Chocolate drink with mousse foam.'],
                ['Chatime Iced Americano', 'coffee', 2.30, 'americano', 'Iced Americano.'],
                ['Chatime Iced Latte', 'coffee', 2.60, 'latte', 'Iced latte.'],
                ['Brown Sugar Coffee Milk Tea', 'coffee', 2.90, 'coffeemilk', 'Brown sugar milk tea with a shot of espresso.'],
                ['Hazelnut Coffee Milk Tea', 'coffee', 3.00, 'coffeemilk', 'Milk tea with hazelnut and espresso.'],
            ]],
            ['mixue', 'Mixue', 'Ice cream & tea: sundaes, fruit teas and milk teas at low prices.', '08:00', '21:00', [
                ['Ice Cream Cone', 'desserts', 0.50, 'cone', 'Soft-serve vanilla cone.'],
                ['B3 Chocolate Sundae', 'desserts', 1.57, 'sundae', 'Vanilla ice cream with chocolate sauce.'],
                ['B4 Strawberry Sundae', 'desserts', 1.57, 'sundae', 'Vanilla ice cream with strawberry sauce.'],
                ['B5 Boba Sundae', 'desserts', 1.57, 'sundae', 'Ice cream with chewy boba pearls.'],
                ['B6 Oreo Sundae', 'desserts', 1.57, 'sundae', 'Ice cream with crushed Oreo and chocolate sauce.'],
                ['B2 Orange Sundae', 'desserts', 1.57, 'sundae', 'Ice cream with orange sauce.'],
                ['B7 Yellow Peach Sundae', 'desserts', 1.57, 'sundae', 'Ice cream with yellow peach.'],
                ['B8 Peach Sundae', 'desserts', 1.57, 'sundae', 'Ice cream with peach.'],
                ['B10 Chocolate Sundae Cup', 'desserts', 1.10, 'sundae', 'Chocolate sundae in a takeaway cup.'],
                ['B11 Strawberry Sundae Cup', 'desserts', 1.10, 'sundae', 'Strawberry sundae in a takeaway cup.'],
                ['B12 Boba Sundae Cup', 'desserts', 1.10, 'sundae', 'Boba sundae in a takeaway cup.'],
                ['A2 Peach Popping Boba', 'drinks', 1.57, 'icedtea', 'Peach fruit tea with popping boba.'],
                ['A3 Yellow Peach Black Tea', 'drinks', 1.41, 'icedtea', 'Black tea with yellow peach.'],
                ['A4 Strawberry Peach Tea', 'drinks', 1.57, 'icedtea', 'Strawberry and peach fruit tea.'],
                ['A5 Orange Fruit Tea', 'drinks', 0.94, 'icedtea', 'Orange fruit tea.'],
                ['A6 Original Green Tea', 'drinks', 0.79, 'icedtea', 'Jasmine green tea.'],
                ['A7 Original Black Tea', 'drinks', 0.79, 'icedtea', 'Classic black tea.'],
                ['C1 Pearl Milk Tea', 'drinks', 1.57, 'milktea', 'Milk tea with tapioca pearls.'],
                ['C2 Coconut Milk Tea', 'drinks', 1.57, 'milktea', 'Milk tea with coconut.'],
                ['C3 2 Toppings Milk Tea', 'drinks', 1.57, 'milktea', 'Milk tea with two toppings of your choice.'],
                ['C4 Boba Milk Tea', 'drinks', 1.72, 'milktea', 'Milk tea with boba.'],
                ['C5 Chocolate Milk Tea', 'drinks', 1.72, 'choc', 'Chocolate milk tea.'],
                ['C6 Oreo Cocoa Milk Tea', 'drinks', 1.72, 'shake', 'Cocoa milk tea with Oreo.'],
                ['D1 Jasmine Green Milk', 'drinks', 1.10, 'milktea', 'Jasmine green tea with milk.'],
                ['D2 Strawberry Fruit Milk', 'drinks', 1.10, 'shake', 'Milk with strawberry.'],
                ['D3 Yellow Peach Fruit Milk', 'drinks', 1.10, 'shake', 'Milk with yellow peach.'],
                ['D4 Brown Sugar Pearl Milk', 'drinks', 1.25, 'milktea', 'Brown sugar milk with pearls.'],
                ['Matcha Milk', 'drinks', 1.75, null, 'Matcha with milk.'],
            ]],
            ['agit-bunsik', 'Agit Bunsik', 'Korean street food: tteokbokki, kimbap, ramyeon and fried chicken.', '10:00', '20:00', [
                // Items seen in review videos; Agit has no online price list yet, so prices are estimates.
                ['Tteokbokki', 'snacks', 3.50, 'tteok', 'Spicy rice cakes with fish cake.'],
                ['Kimbap', 'rice-dishes', 2.50, null, 'Korean rice roll with vegetables.'],
                ['Korean Fried Chicken', 'snacks', 4.50, 'chicken', 'Crispy fried chicken.'],
                ['Ramyeon', 'noodles', 3.00, 'ramyeon', 'Spicy Korean ramyeon.'],
                ['Steamed Rice', 'rice-dishes', 0.50, 'rice', 'Bowl of rice.'],
            ]],
            ['louisa-coffee', 'Louisa Coffee', 'Taiwanese specialty coffee, coconut drinks, wrapanini, sandwiches and burgers.', '07:00', '19:00', [
                ['Golden Milk Coffee', 'coffee', 2.13, 'coffeemilk', 'Creamy, sweet milk coffee.'],
                ['Coconut Latte Cream', 'coffee', 2.50, 'latte', 'Fresh coconut water, espresso and soft cream.'],
                ['Coconut Matcha Cream', 'drinks', 2.50, null, 'Fresh coconut water, matcha and cream.'],
                ['Coconut Americano', 'coffee', 2.25, 'americano', 'Espresso over fresh coconut water.'],
                ['Watermelon Americano', 'coffee', 2.25, 'americano', 'Americano with watermelon.'],
                ['Passion Soda Americano', 'coffee', 2.75, 'americano', 'Passion fruit soda with Americano.'],
                ['Tiramisu Latte', 'coffee', 3.00, 'latte', 'Dessert-style tiramisu latte.'],
                ['Matcha Tiramisu Latte', 'coffee', 3.00, null, 'Matcha tiramisu latte.'],
                ['Palm Sugar Latte', 'coffee', 3.00, 'latte', 'Latte sweetened with palm sugar.'],
                ['Iced Specialty Americano', 'coffee', 2.38, 'americano', 'Taiwan specialty beans, iced.'],
                ['Iced Specialty Coffee Latte', 'coffee', 2.63, 'latte', 'Taiwan specialty beans with milk.'],
                ['Iced Americano', 'coffee', 1.75, 'americano', 'Classic iced Americano.'],
                ['Iced Coffee Latte', 'coffee', 2.00, 'latte', 'Classic iced latte.'],
                ['Iced Cappuccino', 'coffee', 2.00, 'cappuccino', 'Frothy iced cappuccino.'],
                ['Hot Latte', 'coffee', 2.00, 'cafelatte', 'Hot latte.'],
                ['Hot Cappuccino', 'coffee', 2.00, 'cappuccino', 'Hot cappuccino.'],
                ['Iced Matcha Latte', 'drinks', 2.00, null, 'Matcha with milk over ice.'],
                ['Iced Green Tea Latte', 'drinks', 2.13, null, 'Green tea latte over ice.'],
                ['Iced Chocolate', 'drinks', 2.00, 'choc', 'Chilled cocoa.'],
                ['Iced British Fresh Milk Tea (L)', 'drinks', 2.50, 'milktea', 'British tea with fresh milk.'],
                ['Iced Brown Sugar Milk Tea (L)', 'drinks', 2.50, 'milktea', 'Milk tea with brown sugar.'],
                ['Louisa Iced Black Tea (L)', 'drinks', 1.75, 'icedtea', 'Iced black tea.'],
                ['Louisa Iced Green Tea (L)', 'drinks', 1.75, 'icedtea', 'Iced green tea.'],
                ['Mixed Berry Tea', 'drinks', 2.50, 'icedtea', 'Mixed berry fruit tea.'],
                ['Fresh Passion', 'drinks', 2.13, 'icedtea', 'Passion fruit drink.'],
                ['Watermelon Juice', 'drinks', 1.75, null, 'Fresh watermelon juice.'],
                ['Lychee Soda', 'drinks', 2.50, 'lemontea', 'Lychee soda.'],
                ['Strawberry Soda', 'drinks', 2.50, 'lemontea', 'Strawberry soda.'],
                ['Coffee Frappe', 'drinks', 3.00, 'shake', 'Blended iced coffee.'],
                ['Mocha Chip Creme', 'drinks', 3.00, 'shake', 'Blended mocha with chocolate chips.'],
                ['Mango Passion Smoothie', 'drinks', 3.00, 'smoothie', 'Mango, passion fruit and yogurt.'],
                ['Chicken BBQ Whole Wheat Sandwich', 'sandwiches-burgers', 2.50, null, 'BBQ chicken on whole wheat bread.'],
                ['Tuna Whole Wheat Sandwich', 'sandwiches-burgers', 2.50, null, 'Tuna on whole wheat bread.'],
                ['Ham Whole Wheat Sandwich', 'sandwiches-burgers', 2.50, null, 'Ham on whole wheat bread.'],
                ['Mexico Chili Pork Burger', 'sandwiches-burgers', 2.50, null, 'Spicy chili pork burger.'],
                ['Red Wine Beef Burger', 'sandwiches-burgers', 4.00, null, 'Beef burger with red wine sauce.'],
                ['Mexico Chili Pork Wrapanini', 'sandwiches-burgers', 3.00, null, 'Grilled wrap with spicy pork.'],
                ['Bacon Egg Wrapanini', 'breakfast', 3.00, null, 'Bacon, egg and cheese grilled wrap.'],
                ['Ham Cheese Wrapanini', 'sandwiches-burgers', 3.00, null, 'Ham and cheese grilled wrap.'],
                ['Tuna Corn Wrapanini', 'sandwiches-burgers', 3.00, null, 'Tuna and sweet corn grilled wrap.'],
                ['Peanut Butter Sweet Wrapanini', 'breakfast', 2.00, null, 'Grilled wrap with peanut butter.'],
                ['Chocolate Sweet Wrapanini', 'breakfast', 2.00, null, 'Grilled wrap with chocolate.'],
                ['Matcha Jam Roasted Toast', 'breakfast', 1.50, null, 'Toast with matcha jam.'],
            ]],
            ['snow-yogurt', 'Snow Yogurt', 'Fresh yogurt drinks, Snow Twist frozen yogurt and yogurt smoothies.', '09:00', '20:00', [
                ['Blueberry Fresh Yogurt', 'healthy', 2.05, 'yogurt', 'Fresh yogurt with blueberry.'],
                ['Cherry Fresh Yogurt', 'healthy', 2.05, 'yogurt', 'Fresh yogurt with cherry.'],
                ['Honeydew Fresh Yogurt', 'healthy', 2.05, 'yogurt', 'Fresh yogurt with honeydew melon.'],
                ['Lychee Fresh Yogurt', 'healthy', 2.05, 'yogurt', 'Fresh yogurt with lychee.'],
                ['Lemon Fresh Yogurt', 'healthy', 2.05, 'yogurt', 'Fresh yogurt with lemon.'],
                ['Strawberry Snow Twist', 'desserts', 3.45, 'twist', 'Frozen yogurt twisted with strawberry.'],
                ['Oreo Snow Twist', 'desserts', 3.45, 'twist', 'Frozen yogurt twisted with Oreo.'],
                ['Nut Honey Snow Twist', 'desserts', 3.45, 'froyo', 'Frozen yogurt with nuts and honey.'],
                ['Green Tea Bean Snow Twist', 'desserts', 3.45, 'froyo', 'Frozen yogurt with green tea and red bean.'],
                ['Soursop Snow Twist', 'desserts', 3.45, 'froyo', 'Frozen yogurt with soursop.'],
                ['Strawberry Yogurt Smoothie', 'drinks', 3.80, 'smoothie', 'Strawberries blended with yogurt.'],
                ['Kiwi Yogurt Smoothie', 'drinks', 3.80, 'smoothie', 'Kiwi blended with yogurt.'],
                ['Apple Yogurt Smoothie', 'drinks', 3.80, 'smoothie', 'Apple blended with yogurt.'],
                ['Carrot Yogurt Smoothie', 'drinks', 3.80, 'smoothie', 'Carrot blended with yogurt.'],
                ['Beet Yogurt Smoothie', 'drinks', 3.80, 'smoothie', 'Beetroot blended with yogurt.'],
            ]],
            ['wee-convenience', 'Wee Convenience Store', 'Campus convenience store: hot snacks, drinks and daily needs.', '06:30', '21:00', [
                // Wee has no online menu; kimchi and Noem Nuon fried banana are confirmed by the suppliers' posts.
                // Everything here is typical convenience-store stock with estimated prices.
                ['Noem Nuon Fried Banana', 'snacks', 1.00, null, 'Crispy Khmer fried banana chips (Noem Nuon).'],
                ['Kimchi (jar)', 'snacks', 2.50, null, 'Locally made kimchi.'],
                ['Crispy Fried Chicken', 'snacks', 1.50, 'chicken', 'Hot from the warming showcase.'],
                ['Corn Dog', 'snacks', 1.00, null, 'Crispy battered sausage on a stick.'],
                ['Grilled Sausage Skewer', 'snacks', 0.80, null, 'Juicy sausages from the hot showcase.'],
                ['Steamed Bun', 'snacks', 0.80, 'dumpling', 'Soft bun, pork or custard filling.'],
                ['Iced Lemon Tea', 'drinks', 0.75, 'icedtea', 'Cold bottled lemon tea.'],
                ['Mineral Water', 'drinks', 0.50, null, 'Bottled water.'],
            ]],
            ['yangguofu-malatang', 'Yangguofu Malatang', 'Malatang sets in herbal broths, served with free jasmine rice.', '10:00', '21:00', [
                ['Meatball Set · Herbal Hot & Sour Golden Soup', 'noodles', 4.99, 'mala', '3 kinds of meatballs, bacon, greens, bean sprouts and noodles.'],
                ['Meatball Set · Hot & Sour Tomato Soup', 'noodles', 4.99, 'tomato', '3 kinds of meatballs, bacon, greens, bean sprouts and noodles.'],
                ['Meatball Set · Herbal Mushroom Soup', 'noodles', 4.99, 'mala', '3 kinds of meatballs, bacon, greens, bean sprouts and noodles.'],
                ['Meatball Set · Classic Herbal Bone Broth', 'noodles', 4.99, 'mala', '3 kinds of meatballs, bacon, greens, bean sprouts and noodles.'],
                ['Meatball Set · Stone-Ground Spicy Mala Mix (dry)', 'noodles', 4.99, 'ramyeon', 'Dry mala mix with meatballs, bacon, greens and noodles.'],
                ['Meatball Set · Herbal Mala Dry Pot', 'noodles', 4.99, 'ramyeon', 'Stir-fried mala dry pot with meatballs and vegetables.'],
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

            // Hide items from older seeds that are no longer on the menu (kept for order history).
            $store->products()->whereNotIn('name', array_column($menu, 0))->update(['is_available' => false]);

            foreach ($menu as [$product, $category, $price, $image, $desc]) {
                $store->products()->updateOrCreate(['name' => $product], [
                    'category_id' => $cat[$category] ?? null,
                    'price' => $price,
                    'image_path' => $image ? $this->img($p[$image]) : null,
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
