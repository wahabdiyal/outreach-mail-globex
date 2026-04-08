<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\ApiToken;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;

class SettingsController extends Controller
{
    public function general()
    {
        return view('settings.general');
    }
    
    public function updateGeneral(Request $request)
    {
        $user = Auth::user();
        
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users,email,' . $user->id,
            'timezone' => 'required|timezone',
            'language' => 'required|in:en,es,fr,de,it,pt',
        ]);
        
        $user->update($validated);
        
        return back()->with('success', 'General settings updated successfully!');
    }
    
    public function email()
    {
        return view('settings.email');
    }
    
    public function updateEmail(Request $request)
    {
        $validated = $request->validate([
            'mail_from_name' => 'required|string|max:255',
            'mail_from_address' => 'required|email',
            'daily_email_limit' => 'required|integer|min:1|max:10000',
            'emails_per_minute' => 'required|integer|min:1|max:100',
            'followup_days' => 'required|array',
            'followup_days.*' => 'integer|min:1|max:30',
            'auto_verify_high_confidence' => 'boolean',
        ]);
        
        $settings = Auth::user()->settings ?? [];
        $settings['email'] = $validated;
        Auth::user()->update(['settings' => $settings]);
        
        return back()->with('success', 'Email settings updated successfully!');
    }
    
    public function limits()
    {
        return view('settings.limits');
    }
    
    public function updateLimits(Request $request)
    {
        $validated = $request->validate([
            'daily_campaign_limit' => 'required|integer|min:1|max:100',
            'daily_email_limit' => 'required|integer|min:1|max:10000',
            'max_bloggers_per_campaign' => 'required|integer|min:1|max:10000',
            'max_followups_per_email' => 'required|integer|min:0|max:10',
            'email_cooldown_minutes' => 'required|integer|min:0|max:1440',
            'blogger_cooldown_days' => 'required|integer|min:1|max:365',
        ]);
        
        $settings = Auth::user()->settings ?? [];
        $settings['limits'] = $validated;
        Auth::user()->update(['settings' => $settings]);
        
        return back()->with('success', 'Limits updated successfully!');
    }
    
    public function users(Request $request)
    {
        $this->authorize('manage_users');
        
        $query = User::query();
        
        if ($request->has('search')) {
            $query->where('name', 'like', '%' . $request->search . '%')
                  ->orWhere('email', 'like', '%' . $request->search . '%');
        }
        
        $users = $query->latest()->paginate(20);
        
        return view('settings.users', compact('users'));
    }
    
    public function showUser(User $user)
    {
        $this->authorize('manage_users');
        
        return view('settings.user-show', compact('user'));
    }
    
    public function updateUser(Request $request, User $user)
    {
        $this->authorize('manage_users');
        
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users,email,' . $user->id,
            'is_active' => 'boolean',
            'roles' => 'array',
            'roles.*' => 'string|exists:roles,name',
        ]);
        
        $user->update([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'is_active' => $request->has('is_active'),
        ]);
        
        if (isset($validated['roles'])) {
            $user->syncRoles($validated['roles']);
        }
        
        return back()->with('success', 'User updated successfully!');
    }
    
    public function deleteUser(User $user)
    {
        $this->authorize('manage_users');
        
        if ($user->id === Auth::id()) {
            return back()->with('error', 'You cannot delete your own account.');
        }
        
        $user->delete();
        
        return redirect()->route('settings.users')
            ->with('success', 'User deleted successfully!');
    }
    
    public function api()
    {
        $tokens = ApiToken::where('user_id', Auth::id())->latest()->get();
        
        return view('settings.api', compact('tokens'));
    }
    
    public function generateApiKey(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'abilities' => 'array',
            'expires_at' => 'nullable|date|after:now',
        ]);
        
        $token = ApiToken::create([
            'user_id' => Auth::id(),
            'name' => $validated['name'],
            'token' => hash('sha256', $plainTextToken = \Str::random(40)),
            'abilities' => $validated['abilities'] ?? ['*'],
            'expires_at' => $validated['expires_at'] ?? null,
        ]);
        
        return back()->with([
            'success' => 'API key generated successfully!',
            'plain_token' => $plainTextToken,
        ]);
    }
    
    public function revokeApiKey(ApiToken $token)
    {
        $this->authorize('delete', $token);
        
        $token->delete();
        
        return back()->with('success', 'API key revoked successfully!');
    }
    
    public function profile()
    {
        return view('settings.profile');
    }
    
    public function updateProfile(Request $request)
    {
        $user = Auth::user();
        
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users,email,' . $user->id,
            'current_password' => 'required_with:password|current_password',
            'password' => ['nullable', 'confirmed', Rules\Password::defaults()],
        ]);
        
        $user->update([
            'name' => $validated['name'],
            'email' => $validated['email'],
        ]);
        
        if ($request->filled('password')) {
            $user->update([
                'password' => Hash::make($validated['password']),
            ]);
        }
        
        return back()->with('success', 'Profile updated successfully!');
    }
}