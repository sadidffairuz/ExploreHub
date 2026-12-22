<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Destination;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class BookingController extends Controller
{
    /**
     * GET /api/bookings
     * Menampilkan daftar booking.
     */
    public function index(): JsonResponse
    {
        $bookings = Booking::with(['destination', 'user'])
            ->latest()
            ->paginate(20);

        return response()->json([
            'success' => true,
            'message' => 'Daftar booking berhasil diambil.',
            'data' => $bookings,
        ]);
    }

    /**
     * POST /api/bookings
     * Membuat booking baru.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'destination_id' => [
                'nullable',
                'integer',
                'exists:destinations,id',
            ],
            'destination_name' => ['required', 'string', 'max:255'],
            'activity' => ['nullable', 'string', 'max:255'],
            'travel_date' => ['required', 'date', 'after_or_equal:today'],
            'participant_count' => ['required', 'integer', 'min:1', 'max:100'],
            'customer_name' => ['required', 'string', 'max:255'],
            'customer_phone' => ['required', 'string', 'max:30'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        // Membuat kode referensi unik
        do {
            $referenceCode = 'EH-' . strtoupper(Str::random(10));
        } while (
            Booking::where('reference_code', $referenceCode)->exists()
        );

        $booking = Booking::create([
            ...$validated,
            'reference_code' => $referenceCode,
            'user_id' => $request->user()?->id,
            'status' => 'pending',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Pemesanan berhasil dibuat.',
            'data' => $booking->load('destination'),
        ], 201);
    }

    /**
     * GET /api/bookings/{booking}
     * Melihat detail booking.
     */
    public function show(Booking $booking): JsonResponse
    {
        $booking->load(['destination', 'user']);

        return response()->json([
            'success' => true,
            'message' => 'Detail booking berhasil diambil.',
            'data' => $booking,
        ]);
    }

    /**
     * PATCH /api/bookings/{booking}/status
     * Mengubah status booking.
     */
    public function updateStatus(
        Request $request,
        Booking $booking
    ): JsonResponse {
        $validated = $request->validate([
            'status' => [
                'required',
                Rule::in(['pending', 'confirmed', 'cancelled']),
            ],
        ]);

        $booking->update([
            'status' => $validated['status'],
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Status booking berhasil diperbarui.',
            'data' => $booking->fresh(),
        ]);
    }
}
