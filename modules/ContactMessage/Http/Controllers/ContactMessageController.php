<?php

namespace Modules\ContactMessage\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Modules\ContactMessage\Models\Comment;

class ContactMessageController extends Controller
{
    public function store(Request $request)
    {
        $validated = $request->validate([
            'full_name' => 'required|string|min:3|max:120',
            'email' => 'required|email|max:80',
            'phone_number' => 'required|min:10|max:20',
            'message' => 'required|string|min:3|max:500',
        ], [
            'full_name.required' => 'Please enter your name',
            'full_name.min' => 'Name must be at least 3 characters',
            'email.required' => 'Please enter your email address',
            'email.email' => 'Please enter a valid email address',
            'phone_number.required' => 'Please enter your phone number',
            'phone_number.min' => 'Please enter a valid phone number',
            'message.required' => 'Please enter your message',
            'message.min' => 'Message must be at least 3 characters',
        ]);

        Comment::create($validated);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Thank you for your message. We will get back to you soon.',
        ]);

        return back();
    }

    public function index(Request $request)
    {
        $messages = Comment::query()
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = $request->input('search');
                $query->where(function ($q) use ($search) {
                    $q->where('email', 'like', "%{$search}%")
                        ->orWhere('full_name', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->paginate(150)
            ->withQueryString();

        return Inertia::render('app/contact-messages/Index', [
            'messages' => $messages,
            'filters' => $request->only('search'),
            'count_messages' => Comment::count(),
        ]);
    }

    public function edit(Comment $message)
    {
        return Inertia::render('app/contact-messages/Edit', [
            'message' => $message,
        ]);
    }

    public function destroy(Request $request, Comment $message)
    {
        $message->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'message deleted successfully']);

        return redirect()->route('contact-messages.index');
    }
}
