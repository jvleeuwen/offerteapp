<?php

namespace Database\Seeders;

use App\Models\Organisation;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

class OrganisationSeeder extends Seeder
{
    public function run(): void
    {
        Storage::disk('public')->makeDirectory('logos');

        $organisations = array(
            array(
                'name' => 'Van Leeuwen Web & App Development',
                'prefix' => 'VLW-',
                'logo_file' => 'logos/vlw-logo.png',
                'logo_initials' => 'VLW',
                'primary_rgb' => array(30, 41, 59),      // #1e293b
                'secondary_rgb' => array(59, 130, 246),  // #3b82f6
                'primary_color' => '#1e293b',
                'secondary_color' => '#3b82f6',
                'kvk_number' => '81234567',
                'btw_number' => 'NL001234567B01',
                'btw_exempt' => false,
                'auto_calculate_mileage' => true,
                'mileage_rate' => 0.230,
                'address' => 'Kerkewijk 45',
                'postal_code' => '3901 EC',
                'city' => 'Veenendaal',
                'email' => 'info@vanleeuwen-dev.nl',
                'phone' => '0318-123456',
                'quote_footer' => 'Betaling binnen 14 dagen na factuurdatum onder vermelding van het offertenummer.',
            ),
            array(
                'name' => 'De Veluwe Installatietechniek',
                'prefix' => 'DVI-',
                'logo_file' => 'logos/dvi-logo.png',
                'logo_initials' => 'DVI',
                'primary_rgb' => array(6, 78, 59),       // #064e3b
                'secondary_rgb' => array(16, 185, 129),  // #10b981
                'primary_color' => '#064e3b',
                'secondary_color' => '#10b981',
                'kvk_number' => '87654321',
                'btw_number' => 'NL009876543B02',
                'btw_exempt' => false,
                'auto_calculate_mileage' => true,
                'mileage_rate' => 0.230,
                'address' => 'Industrieweg 12',
                'postal_code' => '6717 LJ',
                'city' => 'Ede',
                'email' => 'administratie@develuwe-installatie.nl',
                'phone' => '0318-654321',
                'quote_footer' => 'Op al onze offertes zijn onze algemene voorwaarden van toepassing. Bij onderaanneming geldt BTW verlegd.',
            ),
            array(
                'name' => 'Studio Gelderland Coaching & Advies',
                'prefix' => 'SGC-',
                'logo_file' => 'logos/sgc-logo.png',
                'logo_initials' => 'SGC',
                'primary_rgb' => array(76, 29, 149),     // #4c1d95
                'secondary_rgb' => array(139, 92, 246),  // #8b5cf6
                'primary_color' => '#4c1d95',
                'secondary_color' => '#8b5cf6',
                'kvk_number' => '91234567',
                'btw_number' => null,
                'btw_exempt' => true,
                'auto_calculate_mileage' => true,
                'mileage_rate' => 0.230,
                'address' => 'Verlaat 22',
                'postal_code' => '3901 RG',
                'city' => 'Veenendaal',
                'email' => 'hallo@studiogelderland.nl',
                'phone' => '06-87654321',
                'quote_footer' => 'Factuur vrijgesteld van OB o.g.v. artikel 25 Wet OB (Kleineondernemersregeling).',
            ),
        );

        foreach ($organisations as $orgData) {
            $img = imagecreatetruecolor(240, 80);
            $bg = imagecolorallocate($img, ...$orgData['primary_rgb']);
            $accent = imagecolorallocate($img, ...$orgData['secondary_rgb']);
            $white = imagecolorallocate($img, 255, 255, 255);

            imagefill($img, 0, 0, $bg);
            imagefilledellipse($img, 45, 40, 48, 48, $accent);
            imagestring($img, 5, 32, 32, $orgData['logo_initials'], $white);
            imagestring($img, 5, 85, 32, $orgData['prefix'] . 'APP', $white);

            ob_start();
            imagepng($img);
            $pngData = ob_get_clean();
            imagedestroy($img);

            Storage::disk('public')->put($orgData['logo_file'], $pngData);

            Organisation::updateOrCreate(
                array('name' => $orgData['name']),
                array(
                    'prefix' => $orgData['prefix'],
                    'logo' => $orgData['logo_file'],
                    'primary_color' => $orgData['primary_color'],
                    'secondary_color' => $orgData['secondary_color'],
                    'kvk_number' => $orgData['kvk_number'],
                    'btw_number' => $orgData['btw_number'],
                    'btw_exempt' => $orgData['btw_exempt'],
                    'auto_calculate_mileage' => $orgData['auto_calculate_mileage'],
                    'mileage_rate' => $orgData['mileage_rate'],
                    'address' => $orgData['address'],
                    'postal_code' => $orgData['postal_code'],
                    'city' => $orgData['city'],
                    'email' => $orgData['email'],
                    'phone' => $orgData['phone'],
                    'quote_footer' => $orgData['quote_footer'],
                )
            );
        }
    }
}
