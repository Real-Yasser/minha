<?php

namespace App\Http\Controllers;

use App\Models\Application;
use App\Models\ChecklistItem;
use App\Models\Scholarship;
use App\Services\DeadlineReminders;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ApplicationController extends Controller
{
    /** Starter checklist, stored in the language the student uses when tracking. */
    private const DEFAULT_ITEMS = [
        'en' => ['Passport copy', 'Degree certificate', 'Transcript', 'CV', 'Motivation letter', 'Recommendation letters', 'English language proof'],
        'ar' => ['نسخة جواز السفر', 'شهادة التخرج', 'كشف العلامات', 'السيرة الذاتية', 'رسالة الدافع', 'رسائل التوصية', 'إثبات اللغة الإنجليزية'],
    ];

    public function index(Request $request)
    {
        $user = $request->user();
        DeadlineReminders::sync($user);

        $applications = $user->applications()
            ->with(['scholarship', 'checklistItems'])
            ->get()
            ->sortBy(fn ($a) => $a->scholarship->deadline?->timestamp ?? PHP_INT_MAX);

        return view('applications.index', [
            'columns' => collect(Application::STATUSES)->mapWithKeys(fn ($s) => [$s => $applications->where('status', $s)]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate(['scholarship_id' => ['required', 'integer']]);
        $scholarship = Scholarship::approved()->findOrFail($data['scholarship_id']);

        $existing = $request->user()->applications()->where('scholarship_id', $scholarship->id)->first();
        if ($existing) {
            return redirect()->route('applications.show', $existing)->with('status', __('You are already tracking this scholarship.'));
        }

        $application = new Application(['status' => 'planned']);
        $application->user_id = $request->user()->id;
        $application->scholarship_id = $scholarship->id;
        $application->save();

        $items = self::DEFAULT_ITEMS[app()->getLocale()] ?? self::DEFAULT_ITEMS['en'];
        foreach ($items as $i => $label) {
            $item = new ChecklistItem(['label' => $label, 'position' => $i]);
            $item->application_id = $application->id;
            $item->save();
        }

        return redirect()->route('applications.show', $application)->with('status', __('Added to your applications.'));
    }

    public function show(Application $application)
    {
        $this->authorize('manage', $application);
        $application->load(['scholarship.deadlines', 'checklistItems']);

        return view('applications.show', compact('application'));
    }

    public function print(Application $application)
    {
        $this->authorize('manage', $application);
        $application->load(['scholarship', 'checklistItems']);
        $url = $application->scholarship->source_url;
        $qr = (new \Endroid\QrCode\Writer\SvgWriter())->write(new \Endroid\QrCode\QrCode(data: $url, margin: 0))->getString();
        $qr = preg_replace('/<\?xml[^>]*\?>\s*/', '', $qr);

        return view('applications.print', compact('application', 'qr'));
    }

    public function update(Request $request, Application $application): RedirectResponse
    {
        $this->authorize('manage', $application);
        $data = $request->validate([
            'status' => ['required', Rule::in(Application::STATUSES)],
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);
        $application->update($data);

        return back()->with('status', __('Saved.'));
    }

    public function destroy(Application $application): RedirectResponse
    {
        $this->authorize('manage', $application);
        $application->delete();

        return redirect()->route('applications.index')->with('status', __('Deleted.'));
    }

    public function addItem(Request $request, Application $application): RedirectResponse
    {
        $this->authorize('manage', $application);
        $data = $request->validate(['label' => ['required', 'string', 'max:150']]);

        $item = new ChecklistItem(['label' => $data['label'], 'position' => ($application->checklistItems()->max('position') ?? -1) + 1]);
        $item->application_id = $application->id;
        $item->save();

        return back()->with('status', __('Saved.'));
    }

    public function toggleItem(Application $application, ChecklistItem $item): RedirectResponse
    {
        $this->authorize('manage', $application);
        abort_unless($item->application_id === $application->id, 404);
        $item->update(['done' => ! $item->done]);

        return back();
    }

    public function deleteItem(Application $application, ChecklistItem $item): RedirectResponse
    {
        $this->authorize('manage', $application);
        abort_unless($item->application_id === $application->id, 404);
        $item->delete();

        return back();
    }
}
