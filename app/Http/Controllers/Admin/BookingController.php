<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class BookingController extends Controller
{
    /**
     * Display a listing of bookings for approval (filtered by assigned rooms for regular admins).
     */
    public function index(Request $request): View
    {
        $user = Auth::user();
        $status = $request->query('status', 'all');

        $baseQuery = Booking::with(['room', 'user']);

        // Jika bukan Super Admin, tapis ikut bilik yang ditugaskan sahaja (PIC)
        if (! $user->isSuper() && ! empty($user->assigned_rooms)) {
            $baseQuery->whereIn('room_id', $user->assigned_rooms);
        }

        // Kiraan untuk kad statistik & tab badge
        $pendingCount  = (clone $baseQuery)->where('status', 'pending')->count();
        $approvedCount = (clone $baseQuery)->where('status', 'approved')->count();
        $rejectedCount = (clone $baseQuery)->where('status', 'rejected')->count();

        $query = (clone $baseQuery)->orderByDesc('created_at');

        // Filter ikut status (contoh: pending, approved, rejected)
        if ($status !== 'all') {
            $query->where('status', $status);
        }

        // Carian nama bilik / pemohon / purpose
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('purpose', 'like', "%{$search}%")
                  ->orWhereHas('room', fn ($r) => $r->where('name', 'like', "%{$search}%"))
                  ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$search}%"));
            });
        }

        $bookings = $query->paginate(15)->withQueryString();

        return view('admin.bookings.index', compact(
            'bookings',
            'status',
            'pendingCount',
            'approvedCount',
            'rejectedCount'
        ));
    }

    /**
     * Approve or reject a booking request.
     */
    public function updateStatus(Request $request, Booking $booking): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:approved,rejected,pending,cancelled'],
            'notes'  => ['nullable', 'string', 'max:500'],
        ]);

        $booking->update([
            'status' => $validated['status'],
            'notes'  => $validated['notes'] ?? $booking->notes,
        ]);

        return back()->with('success', 'Booking status updated to ' . ucfirst($validated['status']) . '.');
    }

    /**
     * Export booking history to formatted Excel (.xls) file.
     */
    public function export(Request $request)
    {
        $user = Auth::user();

        $query = Booking::with(['room', 'user'])
            ->orderByDesc('created_at');

        // Jika bukan Super Admin, tapis ikut bilik yang ditugaskan sahaja (PIC)
        if (! $user->isSuper() && ! empty($user->assigned_rooms)) {
            $query->whereIn('room_id', $user->assigned_rooms);
        }

        // Ikut filter status jika ada di URL
        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        // Ikut carian jika ada
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('purpose', 'like', "%{$search}%")
                  ->orWhereHas('room', fn ($r) => $r->where('name', 'like', "%{$search}%"))
                  ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$search}%"));
            });
        }

        $bookings = $query->get();
        $fileName = 'booking_history_' . now()->format('Y-m-d_His') . '.xls';
        $exportedAt = now()->format('d M Y, g:i A');
        $statusLabel = $request->filled('status') && $request->status !== 'all'
            ? strtoupper($request->status)
            : 'ALL STATUSES';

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
                <tr><td colspan="15" class="title" style="border:none; padding: 10px 4px 2px 4px;">MYBOOKING HPD - SENARAI TEMPAHAN BILIK</td></tr>
                <tr><td colspan="15" class="subtitle" style="border:none; padding: 2px 4px 12px 4px;">Hospital Port Dickson | Status: ' . e($statusLabel) . ' | Tarikh Export: ' . e($exportedAt) . '</td></tr>
                <tr><td colspan="15" style="border:none; height:10px;"></td></tr>
                <tr>
                    <th style="width:55px; text-align:center;">ID</th>
                    <th style="width:180px;">Room Name</th>
                    <th style="width:140px;">Building</th>
                    <th style="width:180px;">Booked By</th>
                    <th style="width:210px;">Email</th>
                    <th style="width:120px;">Phone</th>
                    <th style="width:100px; text-align:center;">Ext No</th>
                    <th style="width:200px;">Unit / Department</th>
                    <th style="width:120px; text-align:center;">Date</th>
                    <th style="width:100px; text-align:center;">Start Time</th>
                    <th style="width:100px; text-align:center;">End Time</th>
                    <th style="width:240px;">Purpose</th>
                    <th style="width:110px; text-align:center;">Status</th>
                    <th style="width:220px;">Admin Notes</th>
                    <th style="width:170px; text-align:center;">Created At</th>
                </tr>';

        foreach ($bookings as $index => $booking) {
            $rowClass = $index % 2 === 1 ? ' class="alt"' : '';
            $date = $booking->start_time ? $booking->start_time->format('d/m/Y') : '-';
            $startTime = $booking->start_time ? $booking->start_time->format('g:i A') : '-';
            $endTime = $booking->end_time ? $booking->end_time->format('g:i A') : '-';
            $createdAt = $booking->created_at ? $booking->created_at->format('d/m/Y, g:i A') : '-';

            $html .= '<tr' . $rowClass . '>
                <td class="center">' . e($booking->id) . '</td>
                <td>' . e($booking->room->name ?? '-') . '</td>
                <td>' . e($booking->room->building ?? '-') . '</td>
                <td>' . e($booking->user->name ?? '-') . '</td>
                <td>' . e($booking->user->email ?? '-') . '</td>
                <td style="mso-number-format:\'@\';">' . e($booking->user->phone ?? '-') . '</td>
                <td class="center" style="mso-number-format:\'@\';">' . e($booking->user->office_no ?? '-') . '</td>
                <td>' . e($booking->user->description ?? '-') . '</td>
                <td class="center" style="mso-number-format:\'@\';">' . e($date) . '</td>
                <td class="center" style="mso-number-format:\'@\';">' . e($startTime) . '</td>
                <td class="center" style="mso-number-format:\'@\';">' . e($endTime) . '</td>
                <td>' . e($booking->purpose ?? '-') . '</td>
                <td class="center"><b>' . e(strtoupper($booking->status)) . '</b></td>
                <td>' . e($booking->notes ?? '-') . '</td>
                <td class="center" style="mso-number-format:\'@\';">' . e($createdAt) . '</td>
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