<?php

declare(strict_types=1);

namespace Modules\AddonKit\Http\Controllers;

use App\Contracts\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Modules\AddonKit\Events\ExampleRecordCreated;
use Modules\AddonKit\Models\ExampleRecord;

final class ExampleRecordController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', ExampleRecord::class);

        /** @var User $user */
        $user = $request->user();

        return view('addon-kit::index', [
            'records' => ExampleRecord::query()
                ->where('user_id', $user->id)
                ->latest()
                ->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', ExampleRecord::class);

        /** @var User $user */
        $user = $request->user();
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:100'],
        ]);

        $record = ExampleRecord::query()->create([
            'user_id' => $user->id,
            'title'   => $validated['title'],
        ]);

        event(new ExampleRecordCreated($record));

        return to_route('addon-kit.examples.index');
    }

    public function destroy(ExampleRecord $record): RedirectResponse
    {
        Gate::authorize('delete', $record);
        $record->delete();

        return to_route('addon-kit.examples.index');
    }
}
