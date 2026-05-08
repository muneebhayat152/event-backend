<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Event;
use Illuminate\Support\Facades\Auth;

class EventController extends Controller
{
    // Get All Events
    public function index()
    {
        $user = Auth::guard('sanctum')->user();
        $eventsQuery = Event::query();

        if (!$user || !$user->isAdmin()) {
            $eventsQuery->where('status', 'approved');
        }

        $events = $eventsQuery->latest()->paginate(10);

        return response()->json([
            'message' => 'All events fetched successfully',
            'data' => $events
        ]);
    }

    // Get Single Event
    public function show(int $id)
    {
        $user = Auth::guard('sanctum')->user();
        $eventQuery = Event::query();

        if (!$user || !$user->isAdmin()) {
            $eventQuery->where('status', 'approved');
        }

        $event = $eventQuery->find($id);

        if (!$event) {
            return response()->json([
                'message' => 'Event not found'
            ], 404);
        }

        return response()->json([
            'message' => 'Event fetched successfully',
            'data' => $event
        ]);
    }

    // 🔍 SEARCH EVENTS
    public function search(Request $request)
    {
        $query = $request->query('q');
        $user = Auth::guard('sanctum')->user();

        $eventsQuery = Event::query();
        if (!$user || !$user->isAdmin()) {
            $eventsQuery->where('status', 'approved');
        }

        $events = $eventsQuery
            ->where(function ($builder) use ($query) {
                $builder->where('title', 'LIKE', "%$query%")
                    ->orWhere('category', 'LIKE', "%$query%")
                    ->orWhere('location', 'LIKE', "%$query%");
            })
            ->get();

        return response()->json([
            'message' => 'Search results',
            'data' => $events
        ]);
    }

    // 🎯 FILTER BY CATEGORY
    public function filterByCategory(string $category)
    {
        $user = Auth::guard('sanctum')->user();
        $eventsQuery = Event::query();

        if (!$user || !$user->isAdmin()) {
            $eventsQuery->where('status', 'approved');
        }

        $events = $eventsQuery->where('category', $category)
            ->get();

        return response()->json([
            'message' => 'Filtered events',
            'data' => $events
        ]);
    }

    // 📅 UPCOMING EVENTS
    public function upcoming()
    {
        $user = Auth::guard('sanctum')->user();
        $eventsQuery = Event::query();

        if (!$user || !$user->isAdmin()) {
            $eventsQuery->where('status', 'approved');
        }

        $events = $eventsQuery->where('event_date', '>=', now()->toDateString())
            ->orderBy('event_date', 'asc')
            ->get();

        return response()->json([
            'message' => 'Upcoming events',
            'data' => $events
        ]);
    }

    // ✅ Store Event (IMAGE REMOVED)
    public function store(Request $request)
    {
        $request->validate([
            'title' => 'required',
            'description' => 'required',
            'category' => 'required',
            'location' => 'required',
            'event_date' => 'required|date',
            'event_time' => 'required',
            'total_seats' => 'required|integer|min:1',
        ]);

        $creator = $request->user();
        $status = $creator && $creator->isSuperAdmin() ? 'approved' : 'pending_super_admin';
        $approvedBy = $status === 'approved' ? $creator->id : null;

        $event = Event::create([
            'title' => $request->title,
            'description' => $request->description,
            'category' => $request->category,
            'location' => $request->location,
            'event_date' => $request->event_date,
            'event_time' => $request->event_time,
            'total_seats' => $request->total_seats,
            'available_seats' => $request->total_seats,
            'status' => $status,
            'approved_by' => $approvedBy,
        ]);

        return response()->json([
            'message' => 'Event created successfully',
            'data' => $event
        ]);
    }

    // ✅ Update Event (IMAGE REMOVED)
    public function update(Request $request, int $id)
    {
        $event = Event::find($id);

        if (!$event) {
            return response()->json([
                'message' => 'Event not found'
            ], 404);
        }

        $validated = $request->validate([
            'title' => 'sometimes|required|string',
            'description' => 'sometimes|required|string',
            'category' => 'sometimes|required|string',
            'location' => 'sometimes|required|string',
            'event_date' => 'sometimes|required|date',
            'event_time' => 'sometimes|required',
            'total_seats' => 'sometimes|required|integer|min:1',
            'available_seats' => 'sometimes|required|integer|min:0',
        ]);

        $event->update($validated);

        return response()->json([
            'message' => 'Event updated successfully',
            'data' => $event
        ]);
    }

    // Delete Event
    public function destroy(int $id)
    {
        $event = Event::find($id);

        if (!$event) {
            return response()->json([
                'message' => 'Event not found'
            ], 404);
        }

        $event->delete();

        return response()->json([
            'message' => 'Event deleted successfully'
        ]);
    }
}