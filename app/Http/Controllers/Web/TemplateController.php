<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\EmailTemplate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class TemplateController extends Controller
{
    public function index(Request $request)
    {
        $query = EmailTemplate::where('user_id', Auth::id())
            ->orWhere('is_default', true);
        
        if ($request->has('type')) {
            $query->where('type', $request->type);
        }
        
        if ($request->has('language')) {
            $query->where('language', $request->language);
        }
        
        $templates = $query->latest()->paginate(20);
        
        foreach ($templates as $template) {
            $template->performance_color = $this->getPerformanceColor($template->reply_rate);
        }
        
        return view('templates.index', compact('templates'));
    }
    
    public function create()
    {
        
        return view('templates.create');
    }
    
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'subject' => 'required|string|max:255',
            'body' => 'required|string',
            'type' => 'required|in:initial,followup,response,negotiation,confirmation',
            'language' => 'required|in:en,es,fr,de,it,pt',
            'variables' => 'nullable|array',
            'is_active' => 'boolean',
            'is_default' => 'boolean',
        ]);
        
        $validated['user_id'] = Auth::id();
        $validated['variables'] = $request->variables ?? [];
        $validated['is_active'] = $request->has('is_active');
        $validated['is_default'] = $request->has('is_default');
        
        EmailTemplate::create($validated);
        
        return redirect()->route('templates.index')
            ->with('success', 'Template created successfully!');
    }
    
    public function show(EmailTemplate $template)
    {
        $this->authorize('view', $template);
        
        $template->load(['campaigns', 'followupCampaigns', 'sentEmails']);
        
        return view('templates.show', compact('template'));
    }
    
    public function edit(EmailTemplate $template)
    {
        $this->authorize('update', $template);
        
        return view('templates.edit', compact('template'));
    }
    
    public function update(Request $request, EmailTemplate $template)
    {
        $this->authorize('update', $template);
        
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'subject' => 'required|string|max:255',
            'body' => 'required|string',
            'type' => 'required|in:initial,followup,response,negotiation,confirmation',
            'language' => 'required|in:en,es,fr,de,it,pt',
            'variables' => 'nullable|array',
            'is_active' => 'boolean',
        ]);
        
        $validated['variables'] = $request->variables ?? [];
        $validated['is_active'] = $request->has('is_active');
        
        $template->update($validated);
        
        return redirect()->route('templates.show', $template)
            ->with('success', 'Template updated successfully!');
    }
    
    public function destroy(EmailTemplate $template)
    {
        $this->authorize('delete', $template);
        
        if ($template->is_default) {
            return back()->with('error', 'Default templates cannot be deleted.');
        }
        
        if ($template->campaigns()->exists() || $template->sentEmails()->exists()) {
            return back()->with('error', 'Template cannot be deleted as it is being used in campaigns or emails.');
        }
        
        $template->delete();
        
        return redirect()->route('templates.index')
            ->with('success', 'Template deleted successfully!');
    }
    
    public function sendTest(Request $request, EmailTemplate $template)
    {
        $this->authorize('use', $template);
        
        $request->validate([
            'test_email' => 'required|email',
        ]);
        
        // Render template with test data
        $rendered = $template->render([
            'blogger_name' => 'Test Blogger',
            'website' => 'example.com',
            'niche' => 'Technology',
            'company_name' => config('app.name'),
            'unsubscribe_link' => '#',
        ]);
        
        // Send test email
        \Mail::raw($rendered['body'], function($message) use ($request, $rendered) {
            $message->to($request->test_email)
                    ->subject('[TEST] ' . $rendered['subject']);
        });
        
        return back()->with('success', 'Test email sent successfully!');
    }
    
    public function duplicate(EmailTemplate $template)
    {
        $this->authorize('use', $template);
        
        $newTemplate = $template->replicate();
        $newTemplate->name = $template->name . ' (Copy)';
        $newTemplate->is_default = false;
        $newTemplate->user_id = Auth::id();
        $newTemplate->save();
        
        return redirect()->route('templates.edit', $newTemplate)
            ->with('success', 'Template duplicated successfully!');
    }
    
    public function categories()
    {
        $categories = EmailTemplate::where('user_id', Auth::id())
            ->orWhere('is_default', true)
            ->select('type', 'language', \DB::raw('count(*) as count'))
            ->groupBy('type', 'language')
            ->get()
            ->groupBy('type');
        
        return view('templates.categories', compact('categories'));
    }
    
    private function getPerformanceColor($rate)
    {
        if ($rate >= 20) return 'success';
        if ($rate >= 10) return 'warning';
        return 'danger';
    }
}