<?php

namespace App\Http\Controllers;

use App\Models\Holiday;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** HK public holidays: superadmin / admin add & remove; other staff see only. */
class HolidayController extends Controller
{
    public function index(Request $request): View
    {
        $year = (int) ($request->query('year') ?: now()->year);
        $years = Holiday::query()->selectRaw('YEAR(date) y')->distinct()->orderBy('y')->pluck('y')
            ->push(now()->year)->push(now()->year + 1)->unique()->sort()->values();

        return view('holidays.index', [
            'holidays' => Holiday::with('creator')->whereYear('date', $year)->orderBy('date')->get(),
            'year' => $year,
            'years' => $years,
            'canManage' => $this->canManage($request),
            'next' => Holiday::whereDate('date', '>=', today())->orderBy('date')->first(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($this->canManage($request), 403);

        $data = $request->validate([
            'date' => ['required', 'date', Rule::unique('holidays', 'date')],
            'name' => ['required', 'string', 'max:255'],
        ], ['date.unique' => 'That date is already a holiday.']);

        Holiday::create($data + ['created_by' => $request->user()->id]);

        return redirect()->route('holidays.index', ['year' => substr($data['date'], 0, 4)])
            ->with('ok', 'Holiday added: '.$data['date'].' — '.$data['name'].'.');
    }

    public function destroy(Request $request, Holiday $holiday): RedirectResponse
    {
        abort_unless($this->canManage($request), 403);
        $holiday->delete();

        return back()->with('ok', 'Holiday removed.');
    }

    private function canManage(Request $request): bool
    {
        return $request->user()->isSuperadmin() || $request->user()->isAdmin();
    }
}
