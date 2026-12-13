<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Str;

class TicketController extends Controller
{
    public function create()
    {
        return view('tickets.create', [
            'user' => auth()->user(),
        ]);
    }

    public function confirm(Request $request)
    {
        $validated = $request->validate([
             'name' => ['required', 'string', 'max:255'],
             'email' => ['required', 'email', 'max:255'],
             'phone' => ['required', 'string', 'max:30'],

             'flight' => ['required', 'array'],
             'flight.number' => ['nullable', 'string', 'max:50'],
             'flight.origin' => ['required', 'string', 'max:100'],
             'flight.destination' => ['required', 'string', 'max:100'],
             'flight.date' => ['required', 'string', 'max:50'],
             'flight.departure' => ['nullable', 'string', 'max:50'],
             'flight.arrival' => ['nullable', 'string', 'max:50'],
             'flight.price' => ['nullable', 'numeric', 'min:0'],
             'flight.currency' => ['nullable', 'string', 'max:10'],
        ]);

        $flight = $validated['flight'];

        return view('tickets.show', [
           'user' => auth()->user(),

           'passenger' => [
           'name' => $validated['name'],
           'email' => $validated['email'],
           'phone' => $validated['phone'],
            ],

           'flight' => $flight,
           'ticketNumber' => 'AC-' . strtoupper(Str::random(8)),
         ]);
    }
}
