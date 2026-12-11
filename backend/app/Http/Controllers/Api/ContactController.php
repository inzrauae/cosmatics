<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Mail\NewContactMessage;
use App\Models\ContactMessage;
use App\Models\Setting;
use App\Models\Subscriber;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class ContactController extends Controller
{
    public function message(Request $request)
    {
        if (filled($request->input('website'))) abort(422);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:190'],
            'topic' => ['nullable', 'string', 'max:60'],
            'message' => ['required', 'string', 'max:3000'],
        ]);

        $msg = ContactMessage::create($data + ['ip' => $request->ip()]);

        try {
            if ($to = Setting::notifyEmail()) Mail::to($to)->send(new NewContactMessage($msg));
        } catch (\Throwable $e) {
            report($e);
        }

        return response()->json(['message' => 'Thanks! We\'ve received your message and will reply soon.'], 201);
    }

    public function subscribe(Request $request)
    {
        $data = $request->validate(['email' => ['required', 'email', 'max:190']]);
        Subscriber::firstOrCreate(['email' => strtolower($data['email'])], ['ip' => $request->ip()]);

        return response()->json(['message' => 'You\'re on the Glow List.'], 201);
    }
}
