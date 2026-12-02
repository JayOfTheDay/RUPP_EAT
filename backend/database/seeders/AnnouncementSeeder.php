<?php

namespace Database\Seeders;

use App\Models\Announcement;
use App\Models\Store;
use App\Models\User;
use Illuminate\Database\Seeder;

class AnnouncementSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('email', 'admin@rupp.edu.kh')->value('id');

        $items = [
            ['Welcome to RUPP Eat!', 'Order from campus stores and get food delivered straight to your classroom, or skip the queue with self-pickup.', 'announcement', 'all', null, '1414235077428-338989a2e8c0'],
            ['Free delivery over $10', 'Orders of $10 or more get free classroom delivery anywhere on campus.', 'promotion', 'customers', null, '1504674900247-0877df9cc836'],
            ['Morning coffee at Louisa', 'Louisa Coffee opens at 7 AM in the New Food Court. Grab a coffee before your first class!', 'promotion', 'customers', 'louisa-coffee', '1495474472287-4d71bcdd2085'],
            ['New Food Court now open!', 'Mugiya Udon, Potato Corner, Day One, Chatime, Mixue, Agit Bunsik, Louisa Coffee, Snow Yogurt, Wee Convenience Store and Yangguofu Malatang — between Building C and the football field.', 'promotion', 'customers', null, '1558857563-b371033873b8'],
            ['Driver reminder', 'Please confirm pickup in the app before leaving the store, and use the classroom details to find the customer.', 'announcement', 'drivers', null, null],
        ];

        foreach ($items as [$title, $body, $type, $audience, $storeSlug, $img]) {
            Announcement::updateOrCreate(['title' => $title], [
                'body' => $body,
                'type' => $type,
                'audience' => $audience,
                'store_id' => $storeSlug ? Store::where('slug', $storeSlug)->value('id') : null,
                'image_path' => $img ? "https://images.unsplash.com/photo-$img?w=1000&q=70&auto=format&fit=crop" : null,
                'is_active' => true,
                'created_by' => $admin,
            ]);
        }
    }
}
