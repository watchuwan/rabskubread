<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Setting;
use Carbon\Carbon;

class PageController extends Controller
{
    public function about()
    {
        $settings = Setting::pluck('value', 'key')->toArray();

        $stats = [
            'customers' => Customer::count(),
            'products' => Product::visible()->count(),
            'days' => Carbon::parse($settings['business_start_date'] ?? '2024-01-01')->diffInDays(now()),
        ];

        return view('customer.pages.about', compact('settings', 'stats'));
    }
    
    public function contact()
    {
        $settings = Setting::pluck('value', 'key')->toArray();
        $mapsEmbedUrl = self::googleMapsEmbedUrl($settings['contact_maps_embed'] ?? null);

        return view('customer.pages.contact', compact('settings', 'mapsEmbedUrl'));
    }

    /**
     * Take the admin-provided Maps embed (an <iframe> snippet or a bare URL) and
     * return only its src when it points to Google Maps. Anything else is dropped,
     * so no arbitrary HTML from settings is ever rendered.
     */
    public static function googleMapsEmbedUrl(?string $embed): ?string
    {
        $embed = trim((string) $embed);

        if ($embed === '') {
            return null;
        }

        if (preg_match('/<iframe\b[^>]*\bsrc\s*=\s*(["\'])(.*?)\1/is', $embed, $m)) {
            $src = html_entity_decode($m[2], ENT_QUOTES | ENT_HTML5);
        } else {
            $src = $embed;
        }

        return preg_match('#^https://www\.google\.com/maps/[^\s"\'<>]*$#i', $src) ? $src : null;
    }
    
    public function terms()
    {
        $settings = Setting::pluck('value', 'key')->toArray();

        return view('customer.pages.terms', compact('settings'));
    }

    public function privacy()
    {
        $settings = Setting::pluck('value', 'key')->toArray();

        return view('customer.pages.privacy', compact('settings'));
    }

    public function faq()
    {
        $settings = Setting::pluck('value', 'key')->toArray();
        return view('customer.pages.faq', compact('settings'));
    }
}
