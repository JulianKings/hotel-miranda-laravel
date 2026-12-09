<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Contact;
use App\Mail\MailableContact;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class ContactController extends Controller
{
    public function index() {
        return view('hotel.contact-page', ['photoUrl' => $this->photoUrl()]);
    }

    /**
     * A random hotel photo from Unsplash, shared by every visitor for ten minutes (the demo API key allows 50 calls an
     * hour); the local one when there's no key or Unsplash doesn't answer.
     */
    private function photoUrl(): string
    {
        $fallback = asset('assets/hotel.png');
        $key = config('services.unsplash.key');
        if (!$key) {
            return $fallback;
        }

        return Cache::remember('contact.photo', now()->addMinutes(10), function () use ($key, $fallback) {
            try {
                $response = Http::timeout(4)
                    ->withHeaders(['Authorization' => 'Client-ID '.$key])
                    ->get('https://api.unsplash.com/photos/random', ['query' => 'luxurious hotel']);
                $url = $response->successful() ? $response->json('urls.regular') : null;
                return is_string($url) && str_starts_with($url, 'https://') ? $url : $fallback;
            } catch (\Throwable $e) {
                Log::warning('Unsplash photo unavailable: '.$e->getMessage());
                return $fallback;
            }
        });
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'regex:/^(\+\d{1,2}\s?)?\(?\d{3}\)?[\s.-]?\d{3}[\s.-]?\d{3}$/i', 'string', 'max:30'],
            'email' => ['required', 'email:rfc,dns', 'string', 'max:100'],
            'subject' => ['required', 'string', 'max:500'],
            'message' => ['required', 'string', 'max:5000']
        ]);

        $contact = Contact::create([
            'customer_name' => $request->input('name'),
            'customer_mail' => $request->input('email'),
            'customer_phone' => $request->input('phone'),
            'date' => now(),
            'status' => 'active',
            'subject' => $request->input('subject'),
            'comment' => $request->input('message')
        ]);

        Mail::to($contact->customer_mail)->send(new MailableContact());

        toastify()->success('Contact form sent succesfully!', ['position' => 'center', 'duration' => 8000]);

        return redirect(route('hotel.index', absolute: false));
    }
}
