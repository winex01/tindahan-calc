<?php

namespace Database\Seeders;

use App\Models\User;
use Database\Factories\CategoryFactory;
use Database\Factories\CustomerFactory;
use Database\Factories\ProductFactory;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::factory()->create([
            'name' => 'Admin',
            'email' => 'admin@admin.com',
        ]);

        $categories = CategoryFactory::new()->count(6)->create();
        ProductFactory::new()->count(30)->recycle($categories)->create();
        CustomerFactory::new()->count(10)->create();
    }
}
