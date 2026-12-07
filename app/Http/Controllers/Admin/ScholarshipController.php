<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ScholarshipRequest;
use App\Models\Scholarship;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ScholarshipController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->query('status');
        $query = Scholarship::query()->latest('id');
        if (in_array($status, [Scholarship::STATUS_PENDING, Scholarship::STATUS_APPROVED, Scholarship::STATUS_REJECTED], true)) {
            $query->where('status', $status);
        }

        return view('admin.scholarships.index', ['scholarships' => $query->paginate(20)->withQueryString(), 'status' => $status]);
    }

    public function create()
    {
        return view('admin.scholarships.form', ['scholarship' => new Scholarship(['level' => 'master'])]);
    }

    public function store(ScholarshipRequest $request): RedirectResponse
    {
        $scholarship = new Scholarship($request->payload());
        $scholarship->status = Scholarship::STATUS_APPROVED; // admin entries are trusted
        $scholarship->submitted_by = $request->user()->id;
        $scholarship->save();

        return redirect()->route('admin.scholarships.index')->with('status', __('Saved.'));
    }

    public function edit(Scholarship $scholarship)
    {
        return view('admin.scholarships.form', compact('scholarship'));
    }

    public function update(ScholarshipRequest $request, Scholarship $scholarship): RedirectResponse
    {
        $scholarship->update($request->payload());

        return redirect()->route('admin.scholarships.index')->with('status', __('Saved.'));
    }

    public function destroy(Scholarship $scholarship): RedirectResponse
    {
        $scholarship->delete();

        return redirect()->route('admin.scholarships.index')->with('status', __('Deleted.'));
    }

    public function setStatus(Request $request, Scholarship $scholarship): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', 'in:approved,rejected,pending']]);
        $scholarship->status = $data['status'];
        $scholarship->save();

        return back()->with('status', __('Saved.'));
    }
}
