<?php

namespace App\Http\Controllers;

use Inertia\Inertia;
use Inertia\Response;

/** Lightweight lifestyle tools (client-side). */
class UtilityController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Apps/Index', [
            'items' => [
                ['key' => 'calculator', 'title' => 'ক্যালকুলেটর', 'hint' => 'দ্রুত হিসাব', 'route' => 'apps.calculator'],
                ['key' => 'age', 'title' => 'বয়স হিসাব', 'hint' => 'জন্ম তারিখ থেকে বয়স', 'route' => 'apps.age'],
                ['key' => 'notes', 'title' => 'নোট ও সময়সূচি', 'hint' => 'কাজের নোট + রিমাইন্ডার', 'route' => 'apps.notes'],
                ['key' => 'puzzles', 'title' => 'পাজল গেম', 'hint' => 'লেভেলসহ মেমোরি গেম', 'route' => 'apps.puzzles'],
                ['key' => 'social', 'title' => 'সোশ্যাল লিংক', 'hint' => 'আমাদের পেজগুলো', 'route' => 'apps.social'],
                ['key' => 'share', 'title' => 'কুইক শেয়ার', 'hint' => 'WhatsApp ও অন্যান্য', 'route' => 'apps.share'],
            ],
        ]);
    }

    public function calculator(): Response
    {
        return Inertia::render('Apps/Calculator');
    }

    public function age(): Response
    {
        return Inertia::render('Apps/Age');
    }

    public function notes(): Response
    {
        return Inertia::render('Apps/Notes');
    }

    public function puzzles(): Response
    {
        return Inertia::render('Apps/Puzzles');
    }

    public function social(): Response
    {
        return Inertia::render('Apps/Social', [
            'links' => $this->socialLinks(),
        ]);
    }

    public function share(): Response
    {
        return Inertia::render('Apps/Share', [
            'share' => [
                'url' => (string) config('social.website'),
                'text' => (string) config('social.share_text'),
                'whatsapp' => (string) config('social.whatsapp'),
            ],
        ]);
    }

    /** @return list<array{key:string,label:string,url:string}> */
    private function socialLinks(): array
    {
        $map = [
            'facebook' => 'Facebook',
            'youtube' => 'YouTube',
            'instagram' => 'Instagram',
            'tiktok' => 'TikTok',
            'whatsapp' => 'WhatsApp',
            'website' => 'ওয়েবসাইট',
        ];

        $out = [];
        foreach ($map as $key => $label) {
            $url = trim((string) config("social.{$key}"));
            if ($url === '') {
                continue;
            }
            if ($key === 'whatsapp' && ! str_starts_with($url, 'http')) {
                $digits = preg_replace('/\D+/', '', $url) ?: '';
                if ($digits === '') {
                    continue;
                }
                $url = 'https://wa.me/'.$digits;
            }
            $out[] = ['key' => $key, 'label' => $label, 'url' => $url];
        }

        return $out;
    }
}
