<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Room;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class UserController extends Controller
{
    /**
     * Display all users (excluding Super Admin).
     * ONLY SUPER ADMIN CAN ACCESS.
     */
    public function index(Request $request): View
    {
        if (! Auth::user()->isSuper()) {
            abort(403, 'Only Super Admin can manage users.');
        }

        $query = User::where('is_super', false)->orderBy('name');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $users = $query->paginate(15)->withQueryString();

        return view('admin.users.index', compact('users'));
    }

    /**
     * Show the form to create a new user.
     */
    public function create(): View
    {
        if (! Auth::user()->isSuper()) {
            abort(403, 'Only Super Admin can create users.');
        }

        $rooms = Room::where('is_active', true)->orderBy('name')->get();

        return view('admin.users.create', ['user' => null, 'rooms' => $rooms]);
    }

    /**
     * Store a newly created user.
     */
    public function store(Request $request): RedirectResponse
    {
        if (! Auth::user()->isSuper()) {
            abort(403, 'Only Super Admin can create users.');
        }

        $validated = $request->validate([
            'name'             => ['required', 'string', 'max:255'],
            'email'            => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone'            => ['required', 'regex:/^(?:\+?6?01)[0-46-9]-?[0-9]{7,8}$/'],
            'office_no'        => ['nullable', 'string', 'max:50'],
            'password'         => ['required', 'string', 'min:8'],
            'description'      => ['nullable', 'string'],
            'is_admin'         => ['boolean'],
            'is_active'        => ['nullable', 'boolean'],
            'assigned_rooms'   => ['nullable', 'array'],
            'assigned_rooms.*' => ['exists:rooms,id'],
        ]);

        User::create([
            'name'           => $validated['name'],
            'email'          => $validated['email'],
            'phone'          => $validated['phone'],
            'office_no'      => $validated['office_no'] ?? null,
            'password'       => Hash::make($validated['password']),
            'description'    => $validated['description'] ?? null,
            'is_admin'       => $request->boolean('is_admin', false),
            'is_active'      => $request->has('is_active') ? $request->boolean('is_active') : true,
            'assigned_rooms' => $validated['assigned_rooms'] ?? null,
        ]);

        return redirect()->route('admin.users.index')
            ->with('success', 'User created successfully.');
    }

    /**
     * Show the form for editing the specified user.
     */
    public function edit(User $user): View
    {
        if (! Auth::user()->isSuper()) {
            abort(403, 'Only Super Admin can edit users.');
        }

        $rooms = Room::where('is_active', true)->orderBy('name')->get();

        return view('admin.users.edit', compact('user', 'rooms'));
    }

    /**
     * Update the specified user in storage.
     */
    public function update(Request $request, User $user): RedirectResponse
    {
        if (! Auth::user()->isSuper()) {
            abort(403, 'Only Super Admin can update users.');
        }

        $validated = $request->validate([
            'name'             => ['required', 'string', 'max:255'],
            'email'            => ['required', 'email', 'max:255', 'unique:users,email,' . $user->id],
            'phone'            => ['required', 'regex:/^(?:\+?6?01)[0-46-9]-?[0-9]{7,8}$/'],
            'office_no'        => ['nullable', 'string', 'max:50'],
            'password'         => ['nullable', 'string', 'min:8'],
            'description'      => ['nullable', 'string'],
            'is_admin'         => ['boolean'],
            'is_active'        => ['nullable', 'boolean'],
            'assigned_rooms'   => ['nullable', 'array'],
            'assigned_rooms.*' => ['exists:rooms,id'],
        ]);

        $data = [
            'name'           => $validated['name'],
            'email'          => $validated['email'],
            'phone'          => $validated['phone'],
            'office_no'      => $validated['office_no'] ?? null,
            'description'    => $validated['description'] ?? null,
            'is_admin'       => $request->boolean('is_admin', false),
            'is_active'      => $request->has('is_active') ? $request->boolean('is_active') : $user->is_active,
            'assigned_rooms' => $validated['assigned_rooms'] ?? null,
        ];

        if (! empty($validated['password'])) {
            $data['password'] = Hash::make($validated['password']);
        }

        $user->update($data);

        return redirect()->route('admin.users.index')
            ->with('success', 'User updated successfully.');
    }

    /**
     * Remove the specified user from storage.
     */
    public function destroy(User $user): RedirectResponse
    {
        if (! Auth::user()->isSuper()) {
            abort(403, 'Only Super Admin can delete users.');
        }

        if ($user->id === Auth::id()) {
            return back()->with('error', 'You cannot delete your own account.');
        }

        $user->delete();

        return redirect()->route('admin.users.index')
            ->with('success', 'User deleted successfully.');
    }

    /**
     * Export users list to formatted Excel (.xls) file (Super Admin only).
     */
    public function export()
    {
        if (! Auth::user()->isSuper()) {
            abort(403, 'Only Super Admin can export users.');
        }

        $users = User::where('is_super', false)->orderBy('name')->get();
        $fileName = 'users_list_' . now()->format('Y-m-d_His') . '.xls';
        $exportedAt = now()->format('d M Y, g:i A');

        $html = '
        <html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40">
        <head>
            <meta http-equiv="Content-Type" content="text/html; charset=utf-8">
            <style>
                body { font-family: Calibri, Arial, sans-serif; font-size: 11pt; }
                .title { font-size: 16pt; font-weight: bold; color: #4c1d95; }
                .subtitle { font-size: 10pt; color: #475569; }
                table { border-collapse: collapse; }
                th {
                    background-color: #5b21b6;
                    color: #ffffff;
                    font-weight: bold;
                    text-align: left;
                    padding: 8px 12px;
                    border: 1px solid #4c1d95;
                    white-space: nowrap;
                }
                td {
                    padding: 6px 12px;
                    border: 1px solid #cbd5e1;
                    vertical-align: middle;
                    white-space: nowrap;
                }
                .alt { background-color: #f8fafc; }
                .center { text-align: center; }
            </style>
        </head>
        <body>
            <table>
                <tr><td colspan="10" class="title" style="border:none; padding: 10px 4px 2px 4px;">MYBOOKING HPD - SENARAI PENGGUNA</td></tr>
                <tr><td colspan="10" class="subtitle" style="border:none; padding: 2px 4px 12px 4px;">Hospital Port Dickson | Jumlah Pengguna: ' . $users->count() . ' | Tarikh Export: ' . e($exportedAt) . '</td></tr>
                <tr><td colspan="10" style="border:none; height:10px;"></td></tr>
                <tr>
                    <th style="width:55px; text-align:center;">ID</th>
                    <th style="width:200px;">Name</th>
                    <th style="width:230px;">Email</th>
                    <th style="width:130px;">Phone</th>
                    <th style="width:110px; text-align:center;">Extension No</th>
                    <th style="width:220px;">Unit / Department</th>
                    <th style="width:120px; text-align:center;">Role</th>
                    <th style="width:100px; text-align:center;">Status</th>
                    <th style="width:150px; text-align:center;">Assigned Room IDs</th>
                    <th style="width:190px; text-align:center;">Registered At</th>
                </tr>';

        foreach ($users as $index => $user) {
            $rowClass = $index % 2 === 1 ? ' class="alt"' : '';

            $role = 'User';
            if ($user->isSuper()) {
                $role = 'Super Admin';
            } elseif ($user->isAdmin()) {
                $role = 'Admin PIC';
            }

            $assignedRooms = is_array($user->assigned_rooms)
                ? implode(', ', $user->assigned_rooms)
                : ($user->assigned_rooms ?? '-');

            $registeredAt = $user->created_at ? $user->created_at->format('d/m/Y, g:i A') : '-';

            $html .= '<tr' . $rowClass . '>
                <td class="center">' . e($user->id) . '</td>
                <td>' . e($user->name) . '</td>
                <td>' . e($user->email) . '</td>
                <td style="mso-number-format:\'@\';">' . e($user->phone ?? '-') . '</td>
                <td class="center" style="mso-number-format:\'@\';">' . e($user->office_no ?? '-') . '</td>
                <td>' . e($user->description ?? '-') . '</td>
                <td class="center">' . e($role) . '</td>
                <td class="center">' . e($user->is_active ? 'Active' : 'Inactive') . '</td>
                <td class="center" style="mso-number-format:\'@\';">' . e($assignedRooms ?: '-') . '</td>
                <td class="center" style="mso-number-format:\'@\';">' . e($registeredAt) . '</td>
            </tr>';
        }

        $html .= '</table></body></html>';

        return response($html, 200, [
            'Content-Type'        => 'application/vnd.ms-excel; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $fileName . '"',
            'Pragma'              => 'no-cache',
            'Expires'             => '0',
        ]);
    }
}