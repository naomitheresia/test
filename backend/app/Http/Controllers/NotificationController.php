<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $notifications = [];

        if ($user->role === 'admin') {
            // Notifikasi untuk Admin
            $pendingBookings = Booking::where('status', 'pending')
                ->with(['user', 'room'])
                ->orderBy('created_at', 'desc')
                ->get();

            foreach ($pendingBookings as $booking) {
                $notifications[] = [
                    'id' => $booking->id,
                    'type' => 'pending_booking',
                    'title' => 'Peminjaman Baru',
                    'message' => "{$booking->user->name} mengajukan peminjaman {$booking->room->name}",
                    'time' => $booking->created_at->diffForHumans(),
                    'link' => '/admin/bookings',
                    'read' => false
                ];
            }

            $todayBookings = Booking::where('status', 'approved')
                ->whereDate('start_time', today())
                ->with(['user', 'room'])
                ->get();

            foreach ($todayBookings as $booking) {
                $notifications[] = [
                    'id' => 'today-' . $booking->id,
                    'type' => 'today_booking',
                    'title' => 'Peminjaman Hari Ini',
                    'message' => "{$booking->room->name} digunakan oleh {$booking->user->name}",
                    'time' => $booking->start_time->format('H:i'),
                    'link' => '/admin/bookings',
                    'read' => false
                ];
            }
        } else {
            // Notifikasi untuk User
            $userBookings = Booking::where('user_id', $user->id)
                ->with('room')
                ->orderBy('created_at', 'desc')
                ->limit(10)
                ->get();

            foreach ($userBookings as $booking) {
                if ($booking->status === 'approved') {
                    $notifications[] = [
                        'id' => $booking->id,
                        'type' => 'approved',
                        'title' => 'Peminjaman Disetujui',
                        'message' => "Peminjaman {$booking->room->name} telah disetujui",
                        'time' => $booking->updated_at->diffForHumans(),
                        'link' => '/my-bookings',
                        'read' => false
                    ];
                } elseif ($booking->status === 'rejected') {
                    $notifications[] = [
                        'id' => $booking->id,
                        'type' => 'rejected',
                        'title' => 'Peminjaman Ditolak',
                        'message' => "Peminjaman {$booking->room->name} ditolak",
                        'time' => $booking->updated_at->diffForHumans(),
                        'link' => '/my-bookings',
                        'read' => false
                    ];
                }
            }
        }

        return response()->json([
            'data' => $notifications,
            'unread_count' => count($notifications)
        ]);
    }
}
