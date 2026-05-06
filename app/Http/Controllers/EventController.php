<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Event;

class EventController extends Controller
{
    // Get All Events
    public function index()
    {
        $events = Event::latest()->paginate(10);

        return response()->json([
            'message' => 'All events fetched successfully',
            'data' => $events
        ]);
    }

    // Get Single Event
    public function show(int $id)
    {
        $event = Event::find($id);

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

        $events = Event::where('title', 'LIKE', "%$query%")
            ->orWhere('category', 'LIKE', "%$query%")
            ->orWhere('location', 'LIKE', "%$query%")
            ->get();

        return response()->json([
            'message' => 'Search results',
            'data' => $events
        ]);
    }

    // 🎯 FILTER BY CATEGORY
    public function filterByCategory(string $category)
    {
        $events = Event::where('category', $category)->get();

        return response()->json([
            'message' => 'Filtered events',
            'data' => $events
        ]);
    }

    // 📅 UPCOMING EVENTS
    public function upcoming()
    {
        $events = Event::where('event_date', '>=', now()->toDateString())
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
            'total_seats' => 'required|integer'
        ]);

        $event = Event::create([
            'title' => $request->title,
            'description' => $request->description,
            'category' => $request->category,
            'location' => $request->location,
            'event_date' => $request->event_date,
            'event_time' => $request->event_time,
            'total_seats' => $request->total_seats,
            'available_seats' => $request->total_seats,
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

        $event->update($request->all());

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