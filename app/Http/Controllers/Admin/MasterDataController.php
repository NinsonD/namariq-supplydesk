<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\MasterDataRequest;
use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\Category;
use App\Models\Material;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class MasterDataController extends Controller
{
    private const MODELS = [
        'branches' => Branch::class,
        'categories' => Category::class,
        'materials' => Material::class,
    ];

    public function index(Request $request): Response
    {
        $kind = $request->route('kind');
        $search = $request->validate(['search' => ['nullable', 'string', 'max:100']])['search'] ?? '';
        $query = self::MODELS[$kind]::query();

        if ($search !== '') {
            $query->where(function ($query) use ($search, $kind) {
                $query->whereLike('name', '%'.$search.'%');

                if ($kind !== 'categories') {
                    $query->orWhereLike('code', '%'.$search.'%');
                }
            });
        }

        if ($kind === 'materials') {
            $query->with('category:id,name,is_active');
        }

        if ($kind === 'branches') {
            $query->with('account:id,branch_id,name');
        }

        return Inertia::render('Admin/Master', [
            'kind' => $kind,
            'records' => $query->orderBy('name')->orderBy('id')->paginate(20)->withQueryString(),
            'filters' => ['search' => $search],
            'canManage' => $kind !== 'branches' || $request->user()->isSuperAdmin(),
            'categories' => $kind === 'materials' ? Category::orderBy('name')->get(['id', 'name']) : [],
            'units' => Material::UNITS,
        ]);
    }

    public function store(MasterDataRequest $request): RedirectResponse
    {
        $kind = $request->route('kind');
        $this->save($request, new (self::MODELS[$kind]), $kind);

        return back()->with('success', 'Record created.');
    }

    public function update(MasterDataRequest $request, int $id): RedirectResponse
    {
        $kind = $request->route('kind');
        $this->save($request, self::MODELS[$kind]::findOrFail($id), $kind);

        return back()->with('success', 'Record updated.');
    }

    private function save(MasterDataRequest $request, Model $model, string $kind): void
    {
        $data = $request->safe()->except('image');
        $newImage = null;

        if ($request->hasFile('image')) {
            $newImage = $request->file('image')->store('catalogue', 'local');

            if ($newImage === false) {
                throw ValidationException::withMessages(['image' => 'The image could not be stored. Try again.']);
            }

            $data['image_path'] = $newImage;
        }

        try {
            $oldImage = DB::transaction(function () use ($model, $data, $kind) {
                $exists = $model->exists;
                $record = $exists ? $model->newQuery()->lockForUpdate()->findOrFail($model->getKey()) : $model;
                $oldImage = $record instanceof Material ? $record->image_path : null;
                $before = Arr::only($record->getAttributes(), array_keys($data));
                $record->fill($data)->save();
                AuditLog::record($kind.($exists ? '.updated' : '.created'), $record, $before, $data);

                if ($record instanceof Branch && $record->wasChanged('is_active') && ! $record->is_active) {
                    $account = $record->account()->lockForUpdate()->first();

                    if ($account) {
                        Password::deleteToken($account);
                        $account->setRememberToken(Str::random(60));
                        $account->save();
                        DB::table('sessions')->where('user_id', $account->id)->delete();
                    }
                }

                return $oldImage;
            });
        } catch (Throwable $error) {
            if ($newImage) {
                Storage::disk('local')->delete($newImage);
            }

            throw $error;
        }

        if ($newImage && $oldImage) {
            Storage::disk('local')->delete($oldImage);
        }
    }
}
