<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;

class MessageController extends Controller
{
    public function index()
    {
        return view('admin.messages.index', ['messages' => ContactMessage::latest()->paginate(30)]);
    }

    public function show(ContactMessage $message)
    {
        $message->update(['is_read' => true]);
        $wa = $message->phone ? preg_replace('/^0/', '94', preg_replace('/\D/', '', $message->phone)) : null;

        return view('admin.messages.show', ['msg' => $message, 'wa' => $wa]);
    }

    public function destroy(ContactMessage $message)
    {
        $message->delete();

        return redirect()->route('admin.messages.index')->with('ok', 'Message deleted.');
    }
}
