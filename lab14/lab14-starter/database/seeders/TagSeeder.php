<?php

namespace Database\Seeders;

use App\Models\Tag;
use Illuminate\Database\Seeder;

class TagSeeder extends Seeder
{
    public function run(): void
    {
        $data = require __DIR__.'/data/seed_data.php';

        foreach ($data['tags'] as $name) {
            Tag::create(['name' => $name]);
        }
    }
}
