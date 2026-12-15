<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\DiningTable;
use App\Models\MenuItem;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => config('maresia.admin_email')],
            [
                'name' => config('maresia.admin_name'),
                'password' => Hash::make(config('maresia.admin_password')),
            ]
        );

        for ($i = 1; $i <= 12; $i++) {
            DiningTable::updateOrCreate(
                ['number' => $i],
                [
                    'label' => sprintf('Mesa %02d', $i),
                    'is_active' => true,
                ]
            );
        }

        $catalog = [
            [
                'name' => 'Cervejas & Chopp',
                'sort_order' => 1,
                'items' => [
                    ['name' => 'Chopp Pilsen Caneca Gelada 400ml', 'description' => 'Chopp claro tirado na pressão', 'price' => 12.90],
                    ['name' => 'Cerveja Original 600ml', 'description' => 'Garrafa 600ml trincando', 'price' => 18.90],
                    ['name' => 'Cerveja Spaten 600ml', 'description' => 'Puro malte garrafa 600ml', 'price' => 19.50],
                    ['name' => 'Cerveja Heineken 600ml', 'description' => 'Garrafa 600ml', 'price' => 22.00],
                    ['name' => 'Long Neck Corona 330ml', 'description' => 'Acompanha fatia de limão', 'price' => 14.00],
                ],
            ],
            [
                'name' => 'Caipirinhas & Drinks',
                'sort_order' => 2,
                'items' => [
                    ['name' => 'Caipirinha Clássica de Limão', 'description' => 'Cachaça artesanal, limão taiti e açúcar', 'price' => 22.00],
                    ['name' => 'Caipifruta de Caju c/ Limão', 'description' => 'Vodka ou cachaça com caju fresco', 'price' => 26.00],
                    ['name' => 'Batida de Coco do Seu Maresia', 'description' => 'Receita especial cremosa da casa', 'price' => 24.00],
                    ['name' => 'Gin Tônica Tropical', 'description' => 'Gin, água tônica, laranja bahia e alecrim', 'price' => 29.00],
                ],
            ],
            [
                'name' => 'Porções & Petiscos',
                'sort_order' => 3,
                'items' => [
                    ['name' => 'Isca de Tilápia Crocante', 'description' => '500g acompanha molho tártaro da casa e limão', 'price' => 54.90],
                    ['name' => 'Camarão ao Alho e Óleo', 'description' => '400g de camarão salteado no alho crocante', 'price' => 68.90],
                    ['name' => 'Bolinho de Bacalhau (8 unid.)', 'description' => 'Crocante por fora e macio por dentro', 'price' => 42.00],
                    ['name' => 'Batata Frita Maresia', 'description' => 'Com cheddar cremoso e farofa de bacon', 'price' => 36.00],
                    ['name' => 'Calabresa Acebolada na Chapa', 'description' => 'Acompanha cesta de pão francês e vinagrete', 'price' => 38.00],
                    ['name' => 'Caldo de Feijão Completo', 'description' => 'Com torresmo crocante e cheiro-verde', 'price' => 21.00],
                ],
            ],
            [
                'name' => 'Sem Álcool',
                'sort_order' => 4,
                'items' => [
                    ['name' => 'Água de Coco Gelada', 'description' => 'Natural servida no copo 400ml', 'price' => 10.00],
                    ['name' => 'Refrigerante Lata 350ml', 'description' => 'Coca-Cola, Guaraná Antarctica ou Soda', 'price' => 8.00],
                    ['name' => 'Suco Natural Jarra 500ml', 'description' => 'Laranja, limão, maracujá ou abacaxi c/ hortelã', 'price' => 16.00],
                    ['name' => 'Água Mineral 500ml', 'description' => 'Com ou sem gás', 'price' => 6.00],
                ],
            ],
        ];

        foreach ($catalog as $catData) {
            $category = Category::updateOrCreate(
                ['name' => $catData['name']],
                [
                    'sort_order' => $catData['sort_order'],
                    'is_active' => true,
                ]
            );

            foreach ($catData['items'] as $itemData) {
                MenuItem::updateOrCreate(
                    [
                        'category_id' => $category->id,
                        'name' => $itemData['name'],
                    ],
                    [
                        'description' => $itemData['description'],
                        'price' => $itemData['price'],
                        'is_active' => true,
                    ]
                );
            }
        }
    }
}
