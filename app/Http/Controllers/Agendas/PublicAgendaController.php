<?php

namespace App\Http\Controllers\Agendas;

use App\Http\Controllers\Controller;
use App\Http\Requests\Agendas\PublicAgendaIndexRequest;
use App\Models\Agenda;
use App\Services\Agendas\AgendaCalendarQuery;
use Illuminate\Contracts\View\View;

class PublicAgendaController extends Controller
{
    public function index(PublicAgendaIndexRequest $request, AgendaCalendarQuery $query): View
    {
        return view('public.agendas', $query->execute($request->validated()));
    }

    public function show(int $agenda): View
    {
        $record = Agenda::published()->select(Agenda::PUBLIC_COLUMNS)->findOrFail($agenda);

        return view('public.agenda', ['agenda' => $record]);
    }
}
