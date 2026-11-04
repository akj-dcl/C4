<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Channel;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Spatie\Permission\Models\Role;

class ChannelController extends Controller
{
    public function index(Request $request)
    {
        $channels = Channel::with('roles')->when($request->search, function ($query, $search) {
                $query->where('name', 'like', "%{$search}%")
                      ->orWhere('description', 'like', "%{$search}%");
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $roles = Role::all();

        return Inertia::render('admin/datamaster/channel/Index', [
            'channelsData' => $channels,
            'roles' => $roles,
            'filters' => $request->only(['search'])
        ]);
    }

    public function create()
    {
        $roles = Role::all();
        return Inertia::render('admin/datamaster/channel/Create', [
            'roles' => $roles
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255|unique:channels,name',
            'description' => 'nullable|string',
            'color' => 'required|string|max:7', 
            'roles' => 'nullable|array',
            'roles.*' => 'exists:roles,id'
        ]);

        $channel = Channel::create([
            'name' => $request->name,
            'slug' => Str::slug($request->name),
            'description' => $request->description,
            'color' => $request->color,
        ]);

        if ($request->has('roles')) {
            $channel->roles()->sync($request->roles);
        }

        return redirect()->route('channels.index')->with('success', 'Saluran berhasil dibuat.');
    }

    public function edit(Channel $channel)
    {
        $channel->load('roles');
        $roles = Role::all();
        return Inertia::render('admin/datamaster/channel/Edit', [
            'channel' => $channel,
            'roles' => $roles
        ]);
    }

    public function update(Request $request, Channel $channel)
    {
        $request->validate([
            'name' => 'required|string|max:255|unique:channels,name,' . $channel->id,
            'description' => 'nullable|string',
            'color' => 'required|string|max:7',
            'roles' => 'nullable|array',
            'roles.*' => 'exists:roles,id'
        ]);

        $channel->update([
            'name' => $request->name,
            'slug' => Str::slug($request->name),
            'description' => $request->description,
            'color' => $request->color,
        ]);

        if ($request->has('roles')) {
            $channel->roles()->sync($request->roles);
        } else {
            $channel->roles()->sync([]);
        }

        return redirect()->route('channels.index')->with('success', 'Saluran berhasil diperbarui.');
    }

    public function destroy(Channel $channel)
    {
        $channel->delete();

        return redirect()->route('channels.index')->with('success', 'Saluran berhasil dihapus.');
    }
}
