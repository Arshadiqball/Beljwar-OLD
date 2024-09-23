<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\HearAboutUs;

class HearAboutUsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $data = [
            ['name' => 'Google'],
            ['name' => 'Facebook'],
            ['name' => 'Twitter'],
            ['name' => 'Instagram'],
            ['name' => 'Friend'],
            ['name' => 'Family'],
            ['name' => 'Colleague'],
            ['name' => 'TV'],
            ['name' => 'Radio'],
            ['name' => 'Newspaper'],
            ['name' => 'Magazine'],
            ['name' => 'Billboard'],
            ['name' => 'Conference'],
            ['name' => 'Workshop'],
            ['name' => 'Trade Show'],
            ['name' => 'Exhibition'],
            ['name' => 'Website'],
            ['name' => 'Newsletter'],
            ['name' => 'Email Campaign'],
            ['name' => 'Other'],
        ];

        // Insert data into the hear_about_us table
        foreach ($data as $item) {
            HearAboutUs::create($item);
        }
    }
}
