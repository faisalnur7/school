<?php

namespace Database\Seeders;

use App\Models\DisabilityType;
use App\Models\DropoutReason;
use App\Models\EthnicGroup;
use App\Models\IncomeRange;
use App\Models\Shift;
use App\Models\StipendProgramme;
use App\Models\Version;
use Illuminate\Database\Seeder;

/** Default items for the BANBEIS lists. Safe to run again: matches on the English name. */
class BanbeisLookupSeeder extends Seeder
{
    private const DEFAULTS = [
        EthnicGroup::class => [
            'Chakma' => 'চাকমা', 'Marma' => 'মারমা', 'Tripura' => 'ত্রিপুরা', 'Garo' => 'গারো',
            'Santal' => 'সাঁওতাল', 'Manipuri' => 'মণিপুরি', 'Khasi' => 'খাসি', 'Hajong' => 'হাজং',
            'Tanchangya' => 'তঞ্চঙ্গ্যা', 'Mro' => 'ম্রো', 'Rakhain' => 'রাখাইন', 'Oraon' => 'ওঁরাও',
            'Other' => 'অন্যান্য',
        ],
        DisabilityType::class => [
            'Physical' => 'শারীরিক', 'Visual' => 'দৃষ্টি', 'Hearing' => 'শ্রবণ', 'Speech' => 'বাক',
            'Intellectual' => 'বুদ্ধিবৃত্তিক', 'Autism' => 'অটিজম', 'Cerebral palsy' => 'সেরিব্রাল পালসি',
            'Multiple' => 'বহুমাত্রিক', 'Other' => 'অন্যান্য',
        ],
        Shift::class => ['Morning' => 'প্রভাতি', 'Day' => 'দিবা'],
        Version::class => ['Bangla' => 'বাংলা', 'English' => 'ইংরেজি'],
        StipendProgramme::class => [
            'Government secondary stipend (HSP)' => 'সরকারি মাধ্যমিক উপবৃত্তি (HSP)',
            'Harmonized Stipend Programme' => 'হারমোনাইজড উপবৃত্তি কর্মসূচি',
            "School's own" => 'বিদ্যালয়ের নিজস্ব',
            'Other' => 'অন্যান্য',
        ],
        DropoutReason::class => [
            'Poverty' => 'দারিদ্র্য', 'Marriage' => 'বাল্যবিবাহ', 'Work' => 'কাজে যোগদান',
            'Migration' => 'স্থানান্তর', 'Disaster' => 'দুর্যোগ', 'Other' => 'অন্যান্য',
        ],
        IncomeRange::class => [
            'Below 10,000' => '১০,০০০ এর নিচে',
            '10,000–20,000' => '১০,০০০–২০,০০০',
            '20,000–30,000' => '২০,০০০–৩০,০০০',
            '30,000–50,000' => '৩০,০০০–৫০,০০০',
            'Above 50,000' => '৫০,০০০ এর বেশি',
        ],
    ];

    public function run(): void
    {
        foreach (self::DEFAULTS as $model => $items) {
            $order = 0;
            foreach ($items as $name => $bnName) {
                $order += 10;
                $model::query()->firstOrCreate(['name' => $name], ['bn_name' => $bnName, 'sort_order' => $order, 'status' => 'active']);
            }
        }
    }
}
