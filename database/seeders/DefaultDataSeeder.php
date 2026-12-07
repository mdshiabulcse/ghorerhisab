<?php

namespace Database\Seeders;

use App\Enums\Direction;
use App\Enums\RelationGroup;
use App\Enums\TransactionType;
use App\Models\Category;
use App\Models\Purpose;
use App\Models\RelationType;
use Illuminate\Database\Seeder;

/** System defaults (user_id = null), visible to every user. Safe to run again. */
class DefaultDataSeeder extends Seeder
{
    public function run(): void
    {
        $relations = [
            ['বাবা', RelationGroup::Family],
            ['মা', RelationGroup::Family],
            ['স্ত্রী', RelationGroup::Family],
            ['ভাই', RelationGroup::Family],
            ['বোন', RelationGroup::Family],
            ['সন্তান', RelationGroup::Family],
            ['বন্ধু', RelationGroup::Friend],
            ['প্রতিষ্ঠান', RelationGroup::Organization],
            ['অন্যান্য', RelationGroup::Other],
        ];

        foreach ($relations as $i => [$name, $group]) {
            RelationType::withoutGlobalScopes()->updateOrCreate(
                ['user_id' => null, 'name' => $name],
                ['group' => $group, 'sort_order' => $i + 1],
            );
        }

        $categories = [
            ['ব্যবসা', Direction::In, TransactionType::Income, 'briefcase'],
            ['বেতন', Direction::In, TransactionType::Income, 'banknote'],
            ['পরিবার থেকে', Direction::In, TransactionType::Income, 'users'],
            ['ধার নেওয়া', Direction::In, TransactionType::LoanTaken, 'hand-coins'],
            ['ধার ফেরত পেলাম', Direction::In, TransactionType::LoanReceive, 'undo-2'],
            ['অন্যান্য', Direction::In, TransactionType::Income, 'circle-plus'],
            ['বাজার', Direction::Out, TransactionType::Expense, 'shopping-basket'],
            ['বিল', Direction::Out, TransactionType::Expense, 'receipt'],
            ['যাতায়াত', Direction::Out, TransactionType::Expense, 'bus'],
            ['চিকিৎসা', Direction::Out, TransactionType::Expense, 'stethoscope'],
            ['শিক্ষা', Direction::Out, TransactionType::Expense, 'graduation-cap'],
            ['পরিবারকে', Direction::Out, TransactionType::Transfer, 'house'],
            ['ধার দিলাম', Direction::Out, TransactionType::LoanGiven, 'hand-coins'],
            ['ধার শোধ', Direction::Out, TransactionType::LoanRepay, 'undo-2'],
            ['DPS কিস্তি', Direction::Out, TransactionType::Dps, 'piggy-bank'],
        ];

        foreach ($categories as $i => [$name, $direction, $type, $icon]) {
            Category::withoutGlobalScopes()->updateOrCreate(
                ['user_id' => null, 'name' => $name, 'direction' => $direction],
                ['txn_type' => $type, 'icon' => $icon, 'sort_order' => $i + 1],
            );
        }

        foreach (['ওষুধ', 'মাসিক খরচ', 'সংসার খরচ', 'পড়াশোনা', 'শপিং'] as $i => $name) {
            Purpose::withoutGlobalScopes()->updateOrCreate(['user_id' => null, 'name' => $name], ['sort_order' => $i + 1]);
        }
    }
}
