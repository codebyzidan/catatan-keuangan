<?php

namespace Database\Seeders;

use App\Models\Account;
use App\Models\Category;
use App\Models\User;
use Illuminate\Database\Seeder;

class FinanceDefaultsSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::query()->orderBy('id')->first();

        if ($user) {
            $this->seedFor($user);
        }
    }

    /**
     * Siapkan akun "Tunai" dan kategori bawaan untuk satu pengguna.
     */
    public function seedFor(User $user): void
    {
        $user->accounts()->firstOrCreate(
            ['name' => 'Tunai'],
            [
                'type' => Account::TYPE_CASH,
                'initial_balance' => 0,
                'color' => '#24406B',
                'icon' => 'wallet',
                'is_active' => true,
                'sort_order' => 0,
            ]
        );

        $sort = 0;

        foreach ($this->expenseCategories() as $root) {
            $parent = $this->createCategory($user, Category::TYPE_EXPENSE, $root['name'], null, $root['icon'], $root['color'], $sort++);

            foreach ($root['children'] as $childName) {
                $this->createCategory($user, Category::TYPE_EXPENSE, $childName, $parent->id, $root['icon'], $root['color'], $sort++);
            }
        }

        foreach ($this->incomeCategories() as $income) {
            $this->createCategory($user, Category::TYPE_INCOME, $income['name'], null, $income['icon'], $income['color'], $sort++);
        }
    }

    private function createCategory(
        User $user,
        string $type,
        string $name,
        ?int $parentId,
        string $icon,
        string $color,
        int $sortOrder,
    ): Category {
        return $user->categories()->firstOrCreate(
            [
                'type' => $type,
                'name' => $name,
                'parent_id' => $parentId,
            ],
            [
                'icon' => $icon,
                'color' => $color,
                'is_active' => true,
                'sort_order' => $sortOrder,
            ]
        );
    }

    /**
     * @return array<int, array{name: string, icon: string, color: string, children: array<int, string>}>
     */
    private function expenseCategories(): array
    {
        return [
            ['name' => 'Makan & Minum', 'icon' => 'banknotes', 'color' => '#B45309', 'children' => ['Makan di luar', 'Belanja bulanan']],
            ['name' => 'Transportasi', 'icon' => 'arrow-right', 'color' => '#335286', 'children' => ['BBM', 'Transportasi online']],
            ['name' => 'Tagihan & Utilitas', 'icon' => 'document-text', 'color' => '#24406B', 'children' => ['Listrik', 'Internet', 'Langganan']],
            ['name' => 'Kesehatan', 'icon' => 'information-circle', 'color' => '#15803D', 'children' => []],
            ['name' => 'Pendidikan', 'icon' => 'document-text', 'color' => '#4A6DA6', 'children' => []],
            ['name' => 'Hiburan', 'icon' => 'chart-pie', 'color' => '#0F766E', 'children' => []],
            ['name' => 'Lain-lain', 'icon' => 'inbox', 'color' => '#64748B', 'children' => []],
        ];
    }

    /**
     * @return array<int, array{name: string, icon: string, color: string}>
     */
    private function incomeCategories(): array
    {
        return [
            ['name' => 'Gaji', 'icon' => 'banknotes', 'color' => '#15803D'],
            ['name' => 'Bonus', 'icon' => 'chart-bar', 'color' => '#0F766E'],
            ['name' => 'Bunga', 'icon' => 'chart-pie', 'color' => '#335286'],
            ['name' => 'Pemasukan lain', 'icon' => 'inbox', 'color' => '#64748B'],
        ];
    }
}
