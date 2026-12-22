<?php

namespace App\Http\Controllers;

use App\Models\Setting;

class LegalController extends Controller
{
    public function privacy()
    {
        return view('privacy', $this->contact());
    }

    public function deletion()
    {
        return view('data-deletion', $this->contact());
    }

    private function contact(): array
    {
        return [
            'owner' => Setting::get('business_name', config('app.name')),
            'email' => Setting::get('contact_email'),
        ];
    }
}
