<?php

namespace App\Http\Controllers;

use App\Models\Incident;
use App\Models\Investigation;
use Inertia\Inertia;
use Inertia\Response;

class IncidentController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Incidents/Index', [
            'demo' => config()->boolean('room.demo'),
            'incidents' => Incident::query()->orderBy('id')->get()
                ->map(fn (Incident $incident): array => $incident->only('id', 'title', 'service', 'alert')),
            'investigations' => Investigation::query()->with('incident')->latest('id')->limit(10)->get()
                ->map(fn (Investigation $investigation): array => [
                    'id' => $investigation->id,
                    'title' => $investigation->incident->title,
                    'status' => $investigation->status->value,
                    'created_at' => $investigation->created_at->toIso8601String(),
                ]),
        ]);
    }
}
